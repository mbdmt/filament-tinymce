# Filament TinyMCE

適用 **Filament 5** 的 **TinyMCE 8** 編輯器欄位與 Infolist 顯示元件。

- 圖片上傳使用 Filament 內建的附件機制（Livewire 上傳，受後台登入保護）
- 選配：圖片對話框內直接開啟 [Sanchaya](https://github.com/dp-0/filament-sanchaya) 媒體庫選圖
- `TinymceEntry` 用獨立 iframe 顯示內文，樣式與編輯器一致
- 工具列 profile、英文與繁體中文介面
- 額外的 TinyMCE 外掛：響應式影片比例、區塊間插入新行、快速插入 iframe、HTML 範本
- 選用：儲存時在伺服器端過濾 HTML

[English](README.md)

> 套件不包含 TinyMCE，預設從 jsDelivr CDN 載入，也可以改成自架。
> TinyMCE 的授權是 GPL-2.0-or-later 或商業授權，請見[授權](#授權)。

## 安裝

```bash
composer require mbdmt/filament-tinymce
php artisan filament:assets
```

需要修改設定時，發佈設定檔：

```bash
php artisan vendor:publish --tag=filament-tinymce-config
```

## 使用

```php
use Mbdmt\FilamentTinymce\Forms\Components\TinymceEditor;

TinymceEditor::make('content')
    ->required()
    ->columnSpanFull();
```

### Profile（工具列組合）

定義在 `config/filament-tinymce.php`（`minimal`、`simple`、`default`、`full`），也可以自己新增。

```php
TinymceEditor::make('content')->profile('full');
TinymceEditor::make('excerpt')->minimal();

TinymceEditor::make('content')
    ->plugins('link lists table')               // 覆蓋 profile 的設定
    ->toolbar('bold italic | bullist | link table')
    ->menubar(true)
    ->minHeight(500)
    ->maxHeight(900)
    ->toolbarSticky(true, offset: 64)
    ->contentCss(['/css/site.css'])             // 編輯區套用網站本身的樣式
    ->options(['branding' => false]);           // 任何 TinyMCE 原生選項
```

### 圖片上傳

使用 Filament 的附件機制，和 Filament 內建 `RichEditor` 相同：

```php
TinymceEditor::make('content')
    ->fileAttachmentsDisk('s3')
    ->fileAttachmentsDirectory('posts')
    ->fileAttachmentsVisibility('public')
    ->fileAttachmentsMaxSize(4096)                       // KB
    ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']);

TinymceEditor::make('content')->fileAttachments(false);  // 關閉上傳
```

預設值在設定檔的 `uploads`：JPEG / PNG / GIF / WebP（不含 SVG）、上限 4 MB、存到預設磁碟的 `tinymce/`，檔名為隨機名稱。

### 媒體庫（選配）

有安裝 [`dp0/filament-sanchaya`](https://github.com/dp-0/filament-sanchaya)（1.1.3 以上的 1.x 版）時，TinyMCE 的圖片／媒體對話框會出現「瀏覽」按鈕，開啟 Sanchaya 媒體庫選圖，不需要額外設定。

```php
TinymceEditor::make('content')
    ->mediaDirectory('posts')   // 只顯示並上傳到這個 Sanchaya 目錄
    ->mediaDisk('s3')           // Sanchaya 的選圖欄位只接受同一個磁碟的檔案
    ->mediaLibrary(false);      // 這個欄位不使用媒體庫
```

要改用自己繼承的 SanchayaPicker，設定 `media_library.picker`。

### 查看頁元件（Infolist）

```php
use Mbdmt\FilamentTinymce\Infolists\Components\TinymceEntry;

TinymceEntry::make('content')->profile('default');
```

內文放在 iframe 裡，載入和編輯器相同的 content CSS，所以外觀一致，也不會影響後台樣式；高度會自動依內容調整。

預設嵌入的影片可以播放，但內文本身無法執行腳本：顯示前會先過濾 HTML，移除腳本、事件屬性與 `javascript:` 網址，iframe 只保留 `entry.embed_hosts` 裡的網站（預設 YouTube、youtube-nocookie、Vimeo）。`<video>`、`<audio>` 一律可以播放。存檔的內容不會被改動。

```php
TinymceEntry::make('content')->embedHosts(['youtube.com', 'player.vimeo.com', 'www.facebook.com']);
TinymceEntry::make('content')->allowEmbeds(false);   // 原樣顯示、全部不能執行（嵌入影片無法播放）
TinymceEntry::make('content')->allowScripts();       // 原樣顯示並允許腳本，只在信任所有編輯者時使用
```

### 過濾 HTML

TinyMCE 只在瀏覽器端過濾 HTML，直接送請求就能繞過。要在伺服器端儲存時過濾：

```php
TinymceEditor::make('content')->sanitizeHtml();   // Filament 內建過濾器：移除 script、事件屬性與 iframe

TinymceEditor::make('content')->sanitizeHtmlUsing(fn (string $html): string => Purifier::clean($html));
```

前台輸出內文時，也請再做一次跳脫或過濾。

## 內附的 TinyMCE 外掛

會自動載入，在 profile 的 `plugins` 和 `toolbar` 加上名稱即可使用。

| 外掛 | 工具列名稱 | 功能 |
|---|---|---|
| `mediaratio` | `mediaratio` 與浮動工具列 | 點選影片後選擇比例（16:9、4:3、1:1、21:9 或無），使用 Bootstrap 的 `<div class="ratio ratio-16x9">`。不會重複包外框、換比例只改 class、自動清除空外框、每次操作都可復原。選項：`mediaratio_ratios`、`mediaratio_default`（例如 `'16x9'` 讓新插入的影片自動套用）。 |
| `newline` | `newline` | 游標卡在相鄰區塊之間時，在目前區塊上方／下方插入空白段落。Alt+Enter／Alt+Shift+Enter。 |
| `custom_iframe` | `custom_iframe` | 快速插入 iframe，YouTube 網址自動轉成嵌入網址，只接受 http(s)。自適應比例使用和 `mediaratio` 相同的 `.ratio` 外框，之後可以再換比例。 |
| `customtemplate` | `customtemplate` | 從設定檔的 `templates` 插入 HTML 範本，附即時預覽。 |

前台使用 `mediaratio` 時，需要 Bootstrap 5 或以下 CSS：

```css
.ratio { position: relative; width: 100%; }
.ratio::before { display: block; padding-top: var(--bs-aspect-ratio); content: ""; }
.ratio > * { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
.ratio-1x1 { --bs-aspect-ratio: 100%; } .ratio-4x3 { --bs-aspect-ratio: 75%; }
.ratio-16x9 { --bs-aspect-ratio: 56.25%; } .ratio-21x9 { --bs-aspect-ratio: 42.857143%; }
```

### 範本

```php
// config/filament-tinymce.php
'templates' => [
    ['title' => '圖文', 'description' => '左圖右文', 'view' => 'filament-tinymce::templates.image-text'],
    ['title' => '提示', 'content' => '<div class="alert alert-info">…</div>'],
    ['title' => '外部檔案', 'url' => '/templates/promo.html'],
],
```

內附的範例（`image-text`、`feature-cards`、`quote`）使用 Bootstrap 5 的 class，預覽時請在 `content_css` 加入 Bootstrap。

## 自架 TinyMCE

```bash
npm install tinymce@8
cp -r node_modules/tinymce public/vendor/tinymce
```

```dotenv
FILAMENT_TINYMCE_URL=/vendor/tinymce/tinymce.min.js
```

語言包預設從 jsDelivr 的 `tinymce-i18n` 載入，要自架的話修改設定檔的 `languages`。

## 語系

編輯器跟隨 `app()->getLocale()`。設定檔已對應 `zh_TW`、`zh_CN`、`ja`，可在 `languages` 新增。套件本身的訊息提供英文與繁體中文，可用 `--tag=filament-tinymce-translations` 發佈後修改。

## 安全性

- 上傳走 Livewire 暫存上傳與 Filament 驗證，沒有額外開放的上傳路由。
- 預設不接受 SVG（SVG 可以夾帶腳本）。
- `TinymceEntry` 顯示前會先過濾 HTML（移除腳本與事件屬性，iframe 只保留 `entry.embed_hosts` 的網站），嵌入影片可以播放，但內文本身無法執行腳本。`->allowScripts()` 會原樣顯示，只給完全信任的編輯者使用。
- TinyMCE 的 `sandbox_iframes` 預設開啟。
- 編輯者不完全可信時，請使用 `->sanitizeHtml()`，並在前台輸出時跳脫。

## 測試

```bash
composer install
composer test
```

## 授權

本套件採用 MIT 授權，不包含 TinyMCE。TinyMCE 由 Tiny Technologies, Inc. 以 GPL-2.0-or-later 或商業授權提供，預設 `license_key` 為 `'gpl'`，請確認你的使用方式符合授權。TinyMCE 是 Tiny Technologies, Inc. 的商標，本套件與 Tiny Technologies 無關，也未獲其背書。

第三方聲明與致謝：[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md)。profile 的設計參考自 [amidesfahani/filament-tinyeditor](https://github.com/amidesfahani/filament-tinyeditor)。

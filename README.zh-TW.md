# Filament TinyMCE

適用 **Filament 5** 的 **TinyMCE 8** 編輯器欄位與 Infolist 顯示元件。

- 圖片上傳使用 Filament 內建的附件機制（Livewire 上傳，受後台登入保護）
- 選配：圖片對話框內直接開啟 [Sanchaya](https://github.com/dp-0/filament-sanchaya) 媒體庫選圖
- `TinymceEntry` 用獨立 iframe 顯示內文，樣式與編輯器一致
- 工具列 profile、英文與繁體中文介面
- 額外的 TinyMCE 外掛：響應式影片比例、區塊間插入新行、快速插入 iframe、HTML 範本
- 選用：儲存時在伺服器端過濾 HTML

[English](https://github.com/mbdmt/filament-tinymce/blob/main/README.md)

> 套件不包含 TinyMCE，預設從 jsDelivr CDN 載入，也可以改成自架。
> TinyMCE 的授權是 GPL-2.0-or-later 或商業授權，請見[授權](https://github.com/mbdmt/filament-tinymce/blob/main/README.zh-TW.md#授權)。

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

**版本需求**：如果專案已經裝了較舊的 Sanchaya，Composer 會拒絕安裝本套件，並顯示與 `dp0/filament-sanchaya` 衝突。加上 `-W` 讓 Composer 同時升級 Sanchaya：

```bash
composer require mbdmt/filament-tinymce -W
```

**安全提醒**：Sanchaya 預設接受所有檔案類型，而且存檔時沿用上傳者給的副檔名。如果磁碟跟網站同網域（例如 `public`），上傳的 `.html` 或 `.svg` 可能以你網站的身分執行程式。請在 `config/filament-sanchaya.php` 限制允許的類型：

```php
'file' => [
    // ...
    'accepted_file_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'],
],
```

Sanchaya 會依檔案實際內容比對這份清單，但不會檢查副檔名是否相符（PNG 檔命名成 `x.html` 仍會通過）。要完整防護，請另外拒絕副檔名與類型不符的檔案，例如在 Sanchaya 檔案模型的 `creating` 事件中，用 `Symfony\Component\Mime\MimeTypes::getDefault()->getExtensions($mimeType)` 比對。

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

範本會出現在工具列的 `customtemplate` 按鈕（`full` profile 已包含）。每個範本要有 `title`，以及 `view`、`content`、`url` 三者之一：

```php
// config/filament-tinymce.php
'templates' => [
    ['title' => '活動宣傳', 'description' => '左圖右文', 'view' => 'tinymce-templates.promo'],
    ['title' => '提示', 'content' => '<div class="alert alert-info">…</div>'],
    ['title' => '外部檔案', 'url' => '/templates/promo.html'],
],
```

**自己的範本不需要發佈任何檔案。** 範本就是一般的 Blade 畫面，放在專案的任何位置，用名稱指定即可。上例對應的檔案是 `resources/views/tinymce-templates/promo.blade.php`：

```blade
<div class="row">
    <div class="col-md-6"><img src="https://placehold.co/600x400" class="img-fluid" alt=""></div>
    <div class="col-md-6"><h3>標題</h3><p>內容文字</p></div>
</div>
```

**內附範例**：`filament-tinymce::templates.image-text`、`.feature-cards`、`.quote` 可以直接列進設定。它們使用 Bootstrap 5 的 class，預覽時請在 `content_css` 加入 Bootstrap。要修改的話，只發佈範本：

```bash
php artisan vendor:publish --tag=filament-tinymce-templates
```

檔案會複製到 `resources/views/vendor/filament-tinymce/templates/`，並以相同名稱取代內附的版本。

> 除非真的要修改編輯器本身，否則不要用 `--tag=filament-tinymce-views`：它會連編輯器和查看頁元件的畫面一起複製，複製出來的檔案之後不會隨套件更新取得修正。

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

第三方聲明與致謝：[THIRD-PARTY-NOTICES.md](https://github.com/mbdmt/filament-tinymce/blob/main/THIRD-PARTY-NOTICES.md)。profile 的設計參考自 [amidesfahani/filament-tinyeditor](https://github.com/amidesfahani/filament-tinyeditor)。

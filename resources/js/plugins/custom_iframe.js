/**
 * TinyMCE 8 plugin: custom_iframe
 *
 * Quick dialog to embed a web page or video in an iframe. YouTube watch / share /
 * shorts links are converted to embed URLs automatically.
 *
 * Toolbar: custom_iframe
 *
 * Part of mbdmt/filament-tinymce (MIT).
 */
(function () {
    'use strict'

    const zhTW = {
        'Quick insert iframe': '快速插入 Iframe',
        'Insert iframe': '插入 Iframe',
        'Video or web page URL': '影片／網頁網址 (URL)',
        'Aspect ratio': '顯示比例',
        '16:9 (responsive)': '16:9（自適應寬度）',
        '4:3 (responsive)': '4:3（自適應寬度）',
        '1:1 (responsive)': '1:1（自適應寬度）',
        '21:9 (responsive)': '21:9（自適應寬度）',
        'Fixed size': '固定大小',
        'Width (fixed size)': '寬度（固定大小時有效）',
        'Height (fixed size)': '高度（固定大小時有效）',
        'Please enter a valid http(s) URL.': '請輸入有效的 http(s) 網址。',
    }

    // Self-hosted packs use "zh_TW", tinymce-i18n (CDN) uses "zh-TW".
    tinymce.addI18n('zh_TW', zhTW)
    tinymce.addI18n('zh-TW', zhTW)

    // Responsive sizes use the same wrapper as the mediaratio plugin (Bootstrap 5 .ratio),
    // so a video inserted here can be switched with mediaratio's context toolbar later.
    const RATIOS = ['16x9', '4x3', '1x1', '21x9']

    const EDITOR_CSS = [
        '.ratio{position:relative;width:100%}',
        '.ratio::before{display:block;padding-top:var(--bs-aspect-ratio);content:""}',
        '.ratio>*{position:absolute;top:0;left:0;width:100%;height:100%}',
        '.ratio-1x1{--bs-aspect-ratio:100%}',
        '.ratio-4x3{--bs-aspect-ratio:75%}',
        '.ratio-16x9{--bs-aspect-ratio:56.25%}',
        '.ratio-21x9{--bs-aspect-ratio:42.857143%}',
        '.ratio>.mce-preview-object>iframe,.ratio>.mce-preview-object>video{width:100%;height:100%}',
    ].join('')

    const YOUTUBE = /(?:https?:\/\/)?(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|v\/|shorts\/)|youtu\.be\/)([\w-]{11})/

    /** Returns a safe http(s) URL, or null. */
    function normalizeUrl(input) {
        const value = (input || '').trim()
        const youtube = value.match(YOUTUBE)

        if (youtube) {
            const time = value.match(/[?&](?:t|start)=(?:(\d+)m)?(\d+)s?/)
            const seconds = time ? parseInt(time[1] || '0', 10) * 60 + parseInt(time[2] || '0', 10) : 0

            return `https://www.youtube.com/embed/${youtube[1]}${seconds ? `?start=${seconds}` : ''}`
        }

        try {
            const url = new URL(value)

            return ['http:', 'https:'].includes(url.protocol) ? url.href : null
        } catch (error) {
            return null
        }
    }

    function toPixels(value, fallback) {
        const number = parseInt(value, 10)

        return Number.isFinite(number) && number > 0 && number <= 4000 ? String(number) : fallback
    }

    tinymce.PluginManager.add('custom_iframe', function (editor) {
        // Show .ratio wrappers in the editor even without Bootstrap in content_css.
        editor.on('init', () => editor.dom.addStyle(EDITOR_CSS))

        function openDialog() {
            editor.windowManager.open({
                title: 'Insert iframe',
                size: 'normal',
                body: {
                    type: 'panel',
                    items: [
                        { type: 'input', name: 'url', label: 'Video or web page URL', placeholder: 'https://' },
                        {
                            type: 'listbox',
                            name: 'ratio',
                            label: 'Aspect ratio',
                            items: [
                                ...RATIOS.map((value) => ({ text: `${value.replace('x', ':')} (responsive)`, value })),
                                { text: 'Fixed size', value: 'fixed' },
                            ],
                        },
                        {
                            type: 'grid',
                            columns: 2,
                            items: [
                                { type: 'input', name: 'width', label: 'Width (fixed size)' },
                                { type: 'input', name: 'height', label: 'Height (fixed size)' },
                            ],
                        },
                    ],
                },
                buttons: [
                    { type: 'cancel', text: 'Cancel' },
                    { type: 'submit', text: 'Insert', primary: true },
                ],
                initialData: { url: '', ratio: '16x9', width: '560', height: '315' },
                onSubmit(api) {
                    const data = api.getData()
                    const src = normalizeUrl(data.url)

                    if (! src) {
                        editor.windowManager.alert(editor.translate('Please enter a valid http(s) URL.'))

                        return
                    }

                    const attributes = {
                        src,
                        title: 'Embedded content',
                        frameborder: '0',
                        allow: 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
                        referrerpolicy: 'strict-origin-when-cross-origin',
                        allowfullscreen: 'allowfullscreen',
                    }

                    // createHTML escapes attribute values.
                    if (data.ratio === 'fixed') {
                        attributes.width = toPixels(data.width, '560')
                        attributes.height = toPixels(data.height, '315')

                        editor.insertContent(editor.dom.createHTML('iframe', attributes))
                    } else {
                        const ratio = RATIOS.includes(data.ratio) ? data.ratio : '16x9'
                        const iframe = editor.dom.createHTML('iframe', attributes)

                        editor.insertContent(editor.dom.createHTML('div', { class: `ratio ratio-${ratio}` }, iframe))
                    }

                    api.close()
                },
            })
        }

        editor.ui.registry.addButton('custom_iframe', {
            icon: 'embed-page',
            tooltip: 'Quick insert iframe',
            onAction: openDialog,
        })

        editor.ui.registry.addMenuItem('custom_iframe', {
            icon: 'embed-page',
            text: 'Quick insert iframe',
            onAction: openDialog,
        })

        return {
            getMetadata: () => ({
                name: 'Custom iframe (filament-tinymce)',
                url: 'https://github.com/mbdmt/filament-tinymce',
            }),
        }
    })
})()

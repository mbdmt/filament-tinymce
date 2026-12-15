/**
 * TinyMCE 8 plugin: customtemplate
 *
 * Inserts predefined HTML templates with a live preview that uses the editor's
 * content CSS.
 *
 * Option `customtemplate_templates`: array of { title, description?, content? | url? }
 * (filament-tinymce fills it from the `templates` config, rendering Blade views to `content`).
 *
 * Toolbar / menu: customtemplate
 *
 * Part of mbdmt/filament-tinymce (MIT).
 */
(function () {
    'use strict'

    const zhTW = {
        'Insert template': '插入範本',
        'Insert template...': '插入範本...',
        'Select template': '選擇範本',
        'Preview': '預覽',
        'Loading template...': '載入範本中...',
        'No templates defined.': '尚未設定任何範本。',
        'The template could not be loaded.': '無法載入範本，請檢查網址或網路狀態。',
    }

    // Self-hosted packs use "zh_TW", tinymce-i18n (CDN) uses "zh-TW".
    tinymce.addI18n('zh_TW', zhTW)
    tinymce.addI18n('zh-TW', zhTW)

    tinymce.PluginManager.add('customtemplate', function (editor) {
        editor.options.register('customtemplate_templates', { processor: 'array', default: [] })

        const getTemplates = () => (editor.options.get('customtemplate_templates') || []).filter((t) => t && t.title)

        function fetchContent(template) {
            if (! template) {
                return Promise.resolve('')
            }

            if (typeof template.content === 'string') {
                return Promise.resolve(template.content)
            }

            if (! template.url) {
                return Promise.resolve('')
            }

            return fetch(editor.documentBaseURI.toAbsolute(template.url), { credentials: 'same-origin' }).then((response) => {
                if (! response.ok) {
                    throw new Error(`HTTP ${response.status}`)
                }

                return response.text()
            })
        }

        /** Preview document with the same stylesheets as the editor content. */
        function previewDocument(html) {
            const links = (editor.contentCSS || [])
                .map((url) => `<link rel="stylesheet" href="${editor.dom.encode(editor.documentBaseURI.toAbsolute(url))}">`)
                .join('')
            const style = editor.options.get('content_style')

            return '<!DOCTYPE html><html><head><meta charset="utf-8">' + links +
                (style ? `<style>${style}</style>` : '') +
                '<script>document.addEventListener("click", (e) => e.preventDefault(), true)<\/script>' +
                '</head><body class="mce-content-body" style="margin: 1rem">' + (html || '') + '</body></html>'
        }

        function errorDocument() {
            return previewDocument(`<p style="color: #b91c1c">${editor.dom.encode(editor.translate('The template could not be loaded.'))}</p>`)
        }

        function openDialog() {
            const templates = getTemplates()

            if (! templates.length) {
                editor.notificationManager.open({ text: editor.translate('No templates defined.'), type: 'info', timeout: 3000 })

                return
            }

            const find = (title) => templates.find((t) => t.title === title) || templates[0]
            // The description is shown in the option text: "Title — description"
            const optionText = (t) => (t.description ? `${t.title} — ${t.description}` : t.title)

            function showPreview(api, template) {
                api.block(editor.translate('Loading template...'))

                fetchContent(template)
                    .then((html) => api.setData({ preview: previewDocument(html) }))
                    .catch(() => api.setData({ preview: errorDocument() }))
                    .finally(() => api.unblock())
            }

            const first = templates[0]

            const api = editor.windowManager.open({
                title: 'Insert template',
                size: 'large',
                body: {
                    type: 'panel',
                    items: [
                        {
                            type: 'listbox',
                            name: 'template',
                            label: 'Select template',
                            items: templates.map((t) => ({ text: optionText(t), value: t.title })),
                        },
                        { type: 'iframe', name: 'preview', label: 'Preview', sandboxed: false },
                    ],
                },
                initialData: { template: first.title, preview: '' },
                buttons: [
                    { type: 'cancel', text: 'Cancel' },
                    { type: 'submit', text: 'Insert template', primary: true },
                ],
                onChange(dialogApi, details) {
                    if (details.name !== 'template') {
                        return
                    }

                    showPreview(dialogApi, find(dialogApi.getData().template))
                },
                onSubmit(dialogApi) {
                    fetchContent(find(dialogApi.getData().template))
                        .then((html) => {
                            editor.insertContent(html)
                            dialogApi.close()
                        })
                        .catch(() => dialogApi.setData({ preview: errorDocument() }))
                },
            })

            showPreview(api, first)
        }

        editor.addCommand('mceCustomTemplate', openDialog)

        editor.ui.registry.addButton('customtemplate', {
            icon: 'template',
            tooltip: 'Insert template',
            onAction: openDialog,
        })

        editor.ui.registry.addMenuItem('customtemplate', {
            icon: 'template',
            text: 'Insert template...',
            onAction: openDialog,
        })

        return {
            getMetadata: () => ({
                name: 'Custom template (filament-tinymce)',
                url: 'https://github.com/mbdmt/filament-tinymce',
            }),
        }
    })
})()

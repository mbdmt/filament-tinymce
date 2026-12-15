/**
 * TinyMCE 8 plugin: mediaratio
 *
 * Responsive aspect ratio for embedded media (iframe / video), using the Bootstrap 5
 * markup: <div class="ratio ratio-16x9"><iframe ...></iframe></div>
 *
 * Works alongside TinyMCE's own "media" plugin: insert the video as usual, click it,
 * and pick a ratio in the context toolbar that appears.
 *
 * - Choosing a ratio sets it: the media never gets more than one wrapper, switching
 *   ratios only changes the class, choosing the same ratio again changes nothing.
 * - "No ratio" removes the wrapper. Empty wrappers left behind are removed on save.
 * - Every change is a single undo step.
 *
 * Options:
 *   mediaratio_ratios   ['16x9', '4x3', '1x1', '21x9']  ratios offered (Bootstrap ships these four)
 *   mediaratio_default  ''                               e.g. '16x9' to wrap newly inserted media
 *
 * Toolbar: mediaratio (menu button). Context toolbar appears automatically on media.
 *
 * Part of mbdmt/filament-tinymce (MIT). Written from scratch; not derived from TinyMCE's media plugin.
 */
(function () {
    'use strict'

    const zhTW = {
        'Aspect ratio': '影片比例',
        'No ratio': '無比例',
        'Responsive video aspect ratio': '響應式影片比例',
    }

    // Self-hosted packs use "zh_TW", tinymce-i18n (CDN) uses "zh-TW".
    tinymce.addI18n('zh_TW', zhTW)
    tinymce.addI18n('zh-TW', zhTW)

    const MEDIA_SELECTOR = 'iframe, video, embed, object, span.mce-preview-object, img.mce-object'

    // Same rules as Bootstrap 5's .ratio helper, so the editor shows the ratio even
    // when Bootstrap is not part of content_css.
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

    tinymce.PluginManager.add('mediaratio', function (editor) {
        editor.options.register('mediaratio_ratios', {
            processor: 'array',
            default: ['16x9', '4x3', '1x1', '21x9'],
        })
        editor.options.register('mediaratio_default', { processor: 'string', default: '' })

        const isRatioValue = (value) => /^\d+x\d+$/.test(value)
        const ratios = () => editor.options.get('mediaratio_ratios').filter(isRatioValue)
        const label = (value) => value.replace('x', ':')

        const isWrapper = (node) =>
            node && node.nodeType === 1 && node.nodeName === 'DIV' && node.classList.contains('ratio')

        /** The media element for a node (TinyMCE shows iframes as span.mce-preview-object). */
        function getMedia(node) {
            if (! node || node.nodeType !== 1) {
                return null
            }

            const preview = node.closest('span.mce-preview-object')

            if (preview && editor.getBody().contains(preview)) {
                return preview
            }

            return node.matches(MEDIA_SELECTOR) ? node : null
        }

        const getWrapper = (media) => (media && isWrapper(media.parentElement) ? media.parentElement : null)

        /** '16x9', '' (no wrapper) or 'custom' (a .ratio wrapper without a known class). */
        function currentRatio(media) {
            const wrapper = getWrapper(media)

            if (! wrapper) {
                return ''
            }

            const match = [...wrapper.classList].find((name) => /^ratio-\d+x\d+$/.test(name))

            return match ? match.slice('ratio-'.length) : 'custom'
        }

        /** Move media out of an inline parent (<p>) so a block wrapper is valid HTML. */
        function liftFromParagraph(media) {
            const parent = media.parentElement

            if (parent && parent.nodeName === 'P' && parent !== editor.getBody()) {
                editor.dom.split(parent, media)
            }
        }

        /**
         * Remove inline sizing (e.g. style="width: 100%; aspect-ratio: 16/9") so the wrapper
         * is the only thing that decides the ratio. For media shown as a preview <span>, TinyMCE
         * keeps style / width / height on the span and copies them back to the iframe on save.
         */
        function clearInlineSizing(media) {
            editor.dom.setStyles(media, { 'aspect-ratio': '', width: '', height: '' })

            if (! (media.getAttribute('style') || '').trim()) {
                editor.dom.setAttrib(media, 'style', null)
            }
        }

        function setRatio(value) {
            const media = getMedia(editor.selection.getNode())

            if (! media || (value && ! isRatioValue(value)) || currentRatio(media) === value) {
                return
            }

            editor.undoManager.transact(() => {
                const wrapper = getWrapper(media)

                if (! value) {
                    if (wrapper) {
                        editor.dom.remove(wrapper, true) // keep the media, drop the wrapper
                    }

                    return
                }

                clearInlineSizing(media)

                if (wrapper) {
                    ;[...wrapper.classList]
                        .filter((name) => name.startsWith('ratio-'))
                        .forEach((name) => wrapper.classList.remove(name))
                    wrapper.classList.add('ratio-' + value)

                    return
                }

                liftFromParagraph(media)

                const created = editor.dom.create('div', { class: 'ratio ratio-' + value })
                media.parentNode.insertBefore(created, media)
                created.appendChild(media)
            })

            editor.selection.select(media)
            editor.nodeChanged()
            editor.dispatch('change')
        }

        /** Remove .ratio wrappers that no longer contain media. */
        function removeEmptyWrappers(root) {
            root.querySelectorAll('div.ratio').forEach((wrapper) => {
                if (! wrapper.querySelector(MEDIA_SELECTOR)) {
                    wrapper.remove()
                }
            })
        }

        /** Wrap a single newly inserted media element with the default ratio. */
        function wrapInsertedMedia(html, value) {
            const template = document.createElement('template')
            template.innerHTML = html.trim()

            let nodes = [...template.content.childNodes].filter((n) => ! (n.nodeType === 3 && ! n.textContent.trim()))

            // <p><iframe></iframe></p> → <iframe></iframe>
            if (nodes.length === 1 && nodes[0].nodeName === 'P' && nodes[0].children.length === 1) {
                nodes = [nodes[0].children[0]]
            }

            if (nodes.length !== 1 || ! nodes[0].matches?.('iframe, video')) {
                return html
            }

            return `<div class="ratio ratio-${value}">${nodes[0].outerHTML}</div>`
        }

        editor.on('init', () => editor.dom.addStyle(EDITOR_CSS))

        editor.on('BeforeSetContent', (event) => {
            const value = editor.options.get('mediaratio_default')

            if (event.selection && value && isRatioValue(value) && typeof event.content === 'string') {
                event.content = wrapInsertedMedia(event.content, value)
            }
        })

        // Saved HTML never contains empty wrappers.
        editor.on('PreProcess', (event) => removeEmptyWrappers(event.node))

        // Clean up right away when media is deleted.
        editor.on('keyup', (event) => {
            if (event.key === 'Backspace' || event.key === 'Delete') {
                removeEmptyWrappers(editor.getBody())
            }
        })

        const selectedRatio = () => currentRatio(getMedia(editor.selection.getNode()))

        function bindActive(api, value) {
            const update = () => api.setActive(selectedRatio() === value)
            editor.on('NodeChange', update)
            update()

            return () => editor.off('NodeChange', update)
        }

        ratios().forEach((value) => {
            editor.ui.registry.addToggleButton('mediaratio_' + value, {
                text: label(value),
                tooltip: editor.translate('Aspect ratio') + ' ' + label(value),
                onAction: () => setRatio(value),
                onSetup: (api) => bindActive(api, value),
            })
        })

        editor.ui.registry.addToggleButton('mediaratio_none', {
            text: 'No ratio',
            onAction: () => setRatio(''),
            onSetup: (api) => bindActive(api, ''),
        })

        editor.ui.registry.addContextToolbar('mediaratio', {
            predicate: (node) => getMedia(node) !== null,
            items: ratios().map((value) => 'mediaratio_' + value).join(' ') + ' | mediaratio_none',
            position: 'node',
            scope: 'node',
        })

        editor.ui.registry.addMenuButton('mediaratio', {
            icon: 'embed',
            tooltip: 'Responsive video aspect ratio',
            fetch: (callback) =>
                callback([
                    ...ratios().map((value) => ({
                        type: 'togglemenuitem',
                        text: label(value),
                        active: selectedRatio() === value,
                        onAction: () => setRatio(value),
                    })),
                    { type: 'separator' },
                    { type: 'togglemenuitem', text: 'No ratio', active: selectedRatio() === '', onAction: () => setRatio('') },
                ]),
            onSetup: (api) => {
                const update = () => api.setEnabled(getMedia(editor.selection.getNode()) !== null)
                editor.on('NodeChange', update)
                update()

                return () => editor.off('NodeChange', update)
            },
        })

        return {
            getMetadata: () => ({
                name: 'Media ratio (filament-tinymce)',
                url: 'https://github.com/mbdmt/filament-tinymce',
            }),
        }
    })
})()

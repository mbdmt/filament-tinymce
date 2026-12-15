/**
 * TinyMCE 8 plugin: newline
 *
 * Inserts an empty paragraph above or below the current top-level block. Useful when the
 * caret is "stuck" between adjacent blocks such as Bootstrap rows, tables or embeds.
 *
 * Toolbar: newline   Shortcuts: Alt+Enter (below), Alt+Shift+Enter (above)
 *
 * Part of mbdmt/filament-tinymce (MIT).
 */
(function () {
    'use strict'

    const zhTW = {
        'New line': '新行',
        'Insert above': '上方插入',
        'Insert below': '下方插入',
        'Insert an empty line above or below the current block': '在目前區塊上方或下方插入空白行',
        'Insert new line below current block': '在目前區塊下方插入新行',
        'Insert new line above current block': '在目前區塊上方插入新行',
    }

    // Self-hosted packs use "zh_TW", tinymce-i18n (CDN) uses "zh-TW".
    tinymce.addI18n('zh_TW', zhTW)
    tinymce.addI18n('zh-TW', zhTW)

    tinymce.PluginManager.add('newline', function (editor) {
        function insertParagraph(above) {
            const body = editor.getBody()
            let node = editor.selection.getNode()
            const paragraph = editor.dom.create('p', {}, '<br data-mce-bogus="1">')

            if (! node || node === body) {
                if (above && body.firstChild) {
                    body.insertBefore(paragraph, body.firstChild)
                } else {
                    body.appendChild(paragraph)
                }
            } else {
                // Walk up to the top-level block (direct child of <body>).
                while (node.parentNode && node.parentNode !== body) {
                    node = node.parentNode
                }

                if (above) {
                    node.parentNode.insertBefore(paragraph, node)
                } else {
                    editor.dom.insertAfter(paragraph, node)
                }
            }

            editor.undoManager.add()
            editor.selection.setCursorLocation(paragraph, 0)
            editor.focus()
            editor.nodeChanged()
            editor.dispatch('change')
        }

        editor.addShortcut('alt+13', 'Insert new line below current block', () => insertParagraph(false))
        editor.addShortcut('alt+shift+13', 'Insert new line above current block', () => insertParagraph(true))

        editor.ui.registry.addMenuButton('newline', {
            text: 'New line',
            tooltip: 'Insert an empty line above or below the current block',
            fetch: (callback) =>
                callback([
                    { type: 'menuitem', text: 'Insert above', onAction: () => insertParagraph(true) },
                    { type: 'menuitem', text: 'Insert below', onAction: () => insertParagraph(false) },
                ]),
        })

        return {
            getMetadata: () => ({
                name: 'Newline (filament-tinymce)',
                url: 'https://github.com/mbdmt/filament-tinymce',
            }),
        }
    })
})()

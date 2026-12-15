/**
 * mbdmt/filament-tinymce — Alpine component for the TinymceEditor field.
 *
 * Loaded on demand by Filament (x-load). Plain ES module, no build step.
 */

const shared = (window.__filamentTinymce ??= {
    scriptPromise: null,
    focusTrapPatched: false,
})

/** Load TinyMCE once per page (CDN or self-hosted URL from the config). */
function loadTinymce(src) {
    if (window.tinymce) {
        return Promise.resolve(window.tinymce)
    }

    if (shared.scriptPromise) {
        return shared.scriptPromise
    }

    shared.scriptPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script')
        script.src = src
        script.referrerPolicy = 'origin'
        script.onload = () =>
            window.tinymce
                ? resolve(window.tinymce)
                : reject(new Error(`TinyMCE loaded from ${src} but window.tinymce is missing.`))
        script.onerror = () => {
            shared.scriptPromise = null
            reject(new Error(`Failed to load TinyMCE from ${src}.`))
        }
        document.head.appendChild(script)
    })

    return shared.scriptPromise
}

/**
 * TinyMCE dialogs live outside Filament modals. Stop the modal focus trap from
 * stealing focus back, so their inputs can be typed into.
 */
function patchFocusTrap() {
    if (shared.focusTrapPatched) {
        return
    }

    shared.focusTrapPatched = true

    const bypass = (event) => {
        if (event.target?.closest?.('.tox-tinymce-aux, .tox-dialog, .tox-dialog-wrap')) {
            event.stopImmediatePropagation()
        }
    }

    window.addEventListener('focusin', bypass, true)
    document.addEventListener('focusin', bypass, true)
}

const MIME_EXTENSIONS = {
    'image/jpeg': ['jpeg', 'jpg', 'jpe', 'jfif'],
    'image/png': ['png'],
    'image/gif': ['gif'],
    'image/webp': ['webp'],
    'image/avif': ['avif'],
    'image/bmp': ['bmp'],
}

export default function filamentTinymceEditor({
    state,
    statePath,
    key,
    scriptUrl,
    options,
    uploads,
    hasMediaLibrary,
    isDisabled,
    translations,
}) {
    return {
        state,

        editor: null,

        isDisabled,

        pickerCallback: null,

        observer: null,

        dialogWatcher: null,

        init() {
            patchFocusTrap()

            loadTinymce(scriptUrl)
                .then(() => this.$nextTick(() => this.initEditor()))
                .catch((error) => console.error('[filament-tinymce]', error))

            // Follow disabled / read-only changes made by Livewire.
            this.observer = new MutationObserver(() => {
                const disabled = this.$el.dataset.disabled === 'true'

                if (disabled === this.isDisabled) {
                    return
                }

                this.isDisabled = disabled
                this.editor?.mode.set(disabled ? 'readonly' : 'design')
            })

            this.observer.observe(this.$el, {
                attributes: true,
                attributeFilter: ['data-disabled'],
            })
        },

        initEditor() {
            if (! window.tinymce || this.editor || ! this.$refs.editor) {
                return
            }

            const config = { ...options, target: this.$refs.editor }

            if (document.documentElement.classList.contains('dark')) {
                config.skin ??= 'oxide-dark'

                // TinyMCE's own content CSS has a dark variant; custom stylesheets are left as they are.
                if (Array.isArray(config.content_css)) {
                    config.content_css = config.content_css.map((css) => (css === 'default' ? 'dark' : css))
                } else {
                    config.content_css ??= 'dark'
                }
            }

            if (this.$el.closest('.fi-modal')) {
                config.ui_mode = 'split'
            }

            if (this.isDisabled) {
                config.readonly = true
            }

            if (uploads.enabled) {
                config.automatic_uploads = true
                config.images_upload_handler = (blobInfo, progress) => this.uploadImage(blobInfo, progress)

                const extensions = (uploads.acceptedFileTypes ?? []).flatMap((type) => MIME_EXTENSIONS[type] ?? [])

                if (extensions.length) {
                    config.images_file_types = extensions.join(',')
                }
            } else {
                config.automatic_uploads = false
                config.paste_data_images = false
            }

            if (hasMediaLibrary) {
                config.file_picker_types = 'image media'
                config.file_picker_callback = (callback) => this.openMediaLibrary(callback)
            }

            config.setup = (editor) => {
                this.editor = editor

                editor.on('init', () => {
                    editor.setContent(this.state ?? '')
                    editor.undoManager.clear()
                })

                editor.on('change input undo redo', () => {
                    this.state = editor.getContent()
                })
            }

            window.tinymce.init(config).catch((error) => console.error('[filament-tinymce]', error))

            // Update the editor when the state is changed elsewhere (e.g. form fill / reset).
            this.$watch('state', (value) => {
                if (! this.editor || this.editor.removed || this.editor.hasFocus()) {
                    return
                }

                if (this.editor.getContent() !== (value ?? '')) {
                    this.editor.setContent(value ?? '')
                }
            })
        },

        /** Upload through Filament's file attachments (Livewire temporary upload). */
        async uploadImage(blobInfo, progress) {
            const blob = blobInfo.blob()
            const accepted = uploads.acceptedFileTypes ?? []

            if (accepted.length && ! accepted.includes(blob.type)) {
                throw translations.file_type
            }

            if (uploads.maxSize && blob.size > uploads.maxSize * 1024) {
                throw translations.max_size.replace(':max', Math.round((uploads.maxSize / 1024) * 10) / 10)
            }

            const file = new File([blob], blobInfo.filename(), { type: blob.type })

            await new Promise((resolve, reject) =>
                this.$wire.upload(
                    `componentFileAttachments.${statePath}`,
                    file,
                    resolve,
                    () => reject(translations.upload_failed),
                    (event) => progress?.(event.detail.progress),
                ),
            )

            const url = await this.$wire.callSchemaComponentMethod(key, 'saveUploadedFileAttachmentAndGetUrl')

            if (! url) {
                throw translations.upload_failed
            }

            return url
        },

        openMediaLibrary(callback) {
            this.pickerCallback = callback

            const trigger = this.$refs.mediaLibraryTrigger?.querySelector('button, [role="button"], a')

            if (! trigger) {
                console.error('[filament-tinymce] Media library action is not available.')

                return
            }

            this.lowerTinymceDialogs()
            trigger.click()
        },

        /**
         * While the media library modal is open, put TinyMCE's dialogs (z-index ~1300) under
         * Filament modals. This works even when the modal sits inside another stacking context
         * (e.g. an edit modal of a relation manager). Restored once the media library closes.
         */
        lowerTinymceDialogs() {
            const body = document.body
            const isOpen = () => document.querySelector('.fi-modal.fi-modal-open .fi-tinymce-media-library') !== null
            const startedAt = Date.now()
            let hasOpened = false

            body.classList.add('fi-tinymce-media-library-open')
            clearInterval(this.dialogWatcher)

            this.dialogWatcher = setInterval(() => {
                hasOpened ||= isOpen()

                const closed = hasOpened && ! isOpen()
                const neverOpened = ! hasOpened && Date.now() - startedAt > 10_000
                const tooLong = Date.now() - startedAt > 10 * 60_000

                if (closed || neverOpened || tooLong) {
                    this.restoreTinymceDialogs()
                }
            }, 300)
        },

        restoreTinymceDialogs() {
            clearInterval(this.dialogWatcher)
            this.dialogWatcher = null
            document.body.classList.remove('fi-tinymce-media-library-open')
        },

        /** Sent by the media library action: { statePath, url, alt }. */
        onMediaSelected(detail) {
            const data = Array.isArray(detail) ? detail[0] : detail

            if (! data || data.statePath !== statePath || ! this.pickerCallback) {
                return
            }

            if (data.url) {
                this.pickerCallback(data.url, { alt: data.alt ?? '', title: data.alt ?? '' })
            }

            this.pickerCallback = null
            this.restoreTinymceDialogs()
        },

        destroy() {
            this.observer?.disconnect()

            if (this.dialogWatcher) {
                this.restoreTinymceDialogs()
            }

            if (this.editor && ! this.editor.removed) {
                this.editor.destroy()
            }

            this.editor = null
        },
    }
}

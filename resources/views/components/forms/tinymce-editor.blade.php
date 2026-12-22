@props([
    'id',
    'name',
    'value' => '',
    'rows' => 6,
    'height' => 360,
    'placeholder' => '',
    'required' => false,
    'error' => null,
    'helper' => null,
])

@php
    $fieldName = $error ?: $name;
    $baseClasses =
        'w-full rounded-lg border bg-onyx px-4 py-3 text-champagne placeholder:text-smoke focus:border-gold/30 focus:outline-none focus:ring-2 focus:ring-gold/15';
    $stateClasses = $errors->has($fieldName) ? 'border-red-400/60' : 'border-black/8';
    $helperId = $helper ? $id . '-help' : null;
    $clientErrorId = $required ? $id . '-client-error' : null;
    $errorId = $errors->has($fieldName) ? $id . '-error' : null;
    $describedBy = trim(
        implode(' ', array_filter([$helperId, $clientErrorId, $errorId, $attributes->get('aria-describedby')])),
    );
@endphp

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-lite.min.css') }}">
        <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
        <script src="{{ asset('vendor/summernote/summernote-lite.min.js') }}"></script>

        <style>
            .note-editor.note-frame {
                border: 1px solid rgb(0 0 0 / 0.1);
                border-radius: 1rem;
                overflow: hidden;
            }

            .note-editor.note-frame {
                background: #fbfaf7;
                transition: border-color 0.15s, box-shadow 0.15s;
            }

            .note-editor.note-frame:focus-within {
                border-color: rgb(199 161 90 / 0.55);
                box-shadow: 0 0 0 3px rgb(199 161 90 / 0.16);
            }

            .note-editor.note-frame .note-toolbar {
                padding: 0.6rem 0.75rem 0.35rem;
                border-bottom: 1px solid rgb(0 0 0 / 0.07);
                background: #fff;
            }

            .note-editor.note-frame .note-toolbar .note-btn-group {
                margin-bottom: 0.25rem;
            }

            .note-editor.note-frame .note-statusbar {
                border-top: 1px solid rgb(0 0 0 / 0.06);
                background: #f4f1ea;
            }

            .note-editor.note-frame .note-editing-area .note-editable {
                padding: 1.5rem 2rem 2rem;
                background: #fbfaf7;
                color: #27272a;
                font-family: "Segoe UI", system-ui, sans-serif;
                font-size: 16px;
                line-height: 1.6;
                overflow-wrap: anywhere;
            }

            .note-editor .note-placeholder {
                padding: 1.5rem 2rem;
                color: #a1a1aa;
                font-size: 16px;
            }

            .note-editor .note-editable p {
                margin: 0 0 0.5em;
            }

            .note-editor .note-editable h1,
            .note-editor .note-editable h2,
            .note-editor .note-editable h3,
            .note-editor .note-editable h4 {
                margin: 1.5em 0 0.55em;
                color: #111;
                font-weight: 700;
                line-height: 1.3;
                letter-spacing: -0.01em;
            }

            .note-editor .note-editable h1 {
                font-size: 1.9rem;
            }

            .note-editor .note-editable h2 {
                font-size: 1.55rem;
            }

            .note-editor .note-editable h3 {
                font-size: 1.25rem;
            }

            .note-editor .note-editable h4 {
                font-size: 1.1rem;
            }

            .note-editor .note-editable ul,
            .note-editor .note-editable ol {
                margin: 0 0 1.15em;
                padding-left: 1.6rem;
            }

            .note-editor .note-editable ul {
                list-style: disc;
            }

            .note-editor .note-editable ol {
                list-style: decimal;
            }

            .note-editor .note-editable li {
                margin: 0.3em 0;
            }

            .note-editor .note-editable hr {
                margin: 2em 0;
                border: 0;
                border-top: 1px solid #e4e4e7;
            }

            .note-editor .note-editable pre {
                margin: 0 0 1.15em;
                padding: 1rem;
                overflow: auto;
                border-radius: 0.6rem;
                background: #1c1712;
                color: #f8fafc;
                font-size: 0.9em;
            }

            .note-editor .note-editable img {
                display: block;
                margin: 1.25em auto;
                border-radius: 0.6rem;
            }

            .note-editor .note-editable a {
                color: #9a7a35;
            }

            .note-editor .note-editable blockquote {
                border-left: 4px solid #c7a15a;
                margin: 1.4em 0;
                padding: 0.3em 0 0.3em 1.1rem;
                color: #52525b;
                font-style: italic;
            }

            .note-editor .note-editable img {
                max-width: 100%;
                height: auto;
            }

            .note-editor .note-editable table {
                width: 100%;
                border-collapse: collapse;
            }

            .note-editor .note-editable th,
            .note-editor .note-editable td {
                border: 1px solid rgb(0 0 0 / 0.15);
                padding: 0.75rem;
                vertical-align: top;
            }

            .note-editor.note-frame.fullscreen {
                z-index: 70;
                inset: 0;
                height: 100dvh !important;
                border: 0;
                border-radius: 0;
                background: #f1eee7;
            }

            /* Fullscreen = writing mode: keep the text column readable instead of edge to edge. */
            .note-editor.note-frame.fullscreen .note-editing-area .note-editable {
                padding-inline: max(2rem, calc((100% - 52rem) / 2));
                padding-top: 2rem;
                padding-bottom: 4rem;
            }

            .note-editor.note-frame.fullscreen .note-placeholder {
                padding-inline: max(2rem, calc((100% - 52rem) / 2));
                padding-top: 2rem;
            }

            .note-modal-backdrop {
                z-index: 80 !important;
            }

            .note-modal {
                z-index: 81 !important;
            }

            /* position:fixed is relative to any ancestor with transform/filter (e.g. the page's slide-in
               animations), so neutralise those on every wrapper while fullscreen is active. */
            body:has(.note-editor.fullscreen) :has(.note-editor.fullscreen) {
                transform: none !important;
                animation: none !important;
                filter: none !important;
                backdrop-filter: none !important;
                perspective: none !important;
                contain: none !important;
                will-change: auto !important;
            }

            body:has(.note-editor.fullscreen) {
                overflow: hidden !important;
            }

            .sg-upload-status {
                display: flex;
                align-items: center;
                gap: 0.6rem;
                padding: 0.6rem 1rem;
                border-top: 1px solid rgb(0 0 0 / 0.06);
                background: #fff7e6;
                color: #7a5a16;
                font: 600 0.8rem/1.3 "Segoe UI", sans-serif;
            }

            .sg-upload-status[hidden] {
                display: none;
            }

            .sg-upload-status.is-error {
                background: #fef2f2;
                color: #b91c1c;
            }

            .sg-upload-status__spinner {
                width: 0.9rem;
                height: 0.9rem;
                flex: none;
                border: 2px solid currentColor;
                border-right-color: transparent;
                border-radius: 50%;
                animation: sg-spin 0.7s linear infinite;
            }

            .sg-upload-status.is-error .sg-upload-status__spinner {
                display: none;
            }

            @keyframes sg-spin {
                to {
                    transform: rotate(360deg);
                }
            }

            .sg-preview {
                position: fixed;
                inset: 0;
                z-index: 90;
                display: none;
                align-items: center;
                justify-content: center;
                padding: 1.5rem;
                background: rgb(12 10 8 / 0.65);
                backdrop-filter: blur(6px);
            }

            .sg-preview.is-open {
                display: flex;
            }

            .sg-preview__panel {
                display: flex;
                flex-direction: column;
                width: min(1120px, 100%);
                height: min(900px, 100%);
                overflow: hidden;
                border-radius: 1.25rem;
                background: #f4f1ea;
                box-shadow: 0 30px 80px rgb(0 0 0 / 0.45);
            }

            .sg-preview__bar {
                display: flex;
                align-items: center;
                gap: 1rem;
                padding: 0.85rem 1.25rem;
                border-bottom: 1px solid rgb(0 0 0 / 0.08);
                background: #fff;
            }

            .sg-preview__title {
                flex: 1;
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                font: 600 0.8rem/1 "Segoe UI", sans-serif;
                letter-spacing: 0.12em;
                text-transform: uppercase;
                color: #1c1712;
            }

            .sg-preview__title small {
                margin-left: 0.5rem;
                font-weight: 500;
                letter-spacing: 0.04em;
                text-transform: none;
                color: #8a8277;
            }

            .sg-preview__devices {
                display: inline-flex;
                padding: 0.2rem;
                border-radius: 999px;
                background: #ece8df;
            }

            .sg-preview__devices button,
            .sg-preview__close {
                cursor: pointer;
                border: 0;
                font: 600 0.75rem/1 "Segoe UI", sans-serif;
            }

            .sg-preview__devices button {
                padding: 0.5rem 0.95rem;
                border-radius: 999px;
                background: transparent;
                color: #6b645a;
                transition: background 0.15s, color 0.15s;
            }

            .sg-preview__devices button.is-active {
                background: #1c1712;
                color: #fff;
            }

            .sg-preview__close {
                padding: 0.55rem 1rem;
                border-radius: 999px;
                background: #ece8df;
                color: #1c1712;
            }

            .sg-preview__close:hover {
                background: #e0dbcf;
            }

            .sg-preview__stage {
                display: flex;
                flex: 1;
                justify-content: center;
                min-height: 0;
                padding: 1.25rem;
                overflow: auto;
            }

            .sg-preview__frame {
                width: 100%;
                height: 100%;
                min-height: 0;
                transition: width 0.25s ease;
            }

            .sg-preview.is-mobile .sg-preview__frame {
                width: 390px;
                max-width: 100%;
            }

            .sg-preview__frame iframe {
                width: 100%;
                height: 100%;
                border: 0;
                border-radius: 0.9rem;
                background: #fff;
                box-shadow: 0 8px 30px rgb(0 0 0 / 0.12);
            }

            .note-editor.note-frame.sg-editor-invalid {
                border-color: rgb(248 113 113 / 0.6);
                box-shadow: 0 0 0 1px rgb(248 113 113 / 0.2);
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const textareas = document.querySelectorAll('textarea[data-editor]');
                const uploadUrl = @js(route('tinymce.images.store'));

                if (!textareas.length || typeof window.jQuery === 'undefined' || !window.jQuery.fn.summernote) {
                    return;
                }

                const $ = window.jQuery;

                const uploadImage = async (file, csrfToken) => {
                    const formData = new FormData();
                    formData.append('image', file, file.name || 'editor-image');

                    const response = await fetch(uploadUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    }).catch(() => null);

                    if (!response) {
                        throw new Error('Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.');
                    }

                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok || typeof payload.location !== 'string') {
                        const byStatus = {
                            401: 'Sesi login berakhir. Silakan login ulang.',
                            403: 'Kamu tidak punya izin untuk mengunggah gambar.',
                            413: 'Ukuran file terlalu besar untuk server.',
                            419: 'Sesi halaman habis. Muat ulang halaman (F5) lalu coba lagi.',
                            429: 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
                        };

                        throw new Error(
                            payload?.errors?.image?.[0] ||
                            byStatus[response.status] ||
                            payload?.message ||
                            `Upload gambar gagal (HTTP ${response.status}).`
                        );
                    }

                    return payload.location;
                };

                let uploadStatusTimer = null;

                const showUploadStatus = (textarea, message, isError = false, hideAfter = 0) => {
                    const root = $(textarea).next('.note-editor');
                    let status = root.find('.sg-upload-status');

                    if (!status.length) {
                        status = $(
                            '<div class="sg-upload-status" role="status" hidden><span class="sg-upload-status__spinner"></span><span class="sg-upload-status__text"></span></div>'
                        );
                        const statusbar = root.find('.note-statusbar');
                        statusbar.length ? status.insertBefore(statusbar) : status.appendTo(root);
                    }

                    window.clearTimeout(uploadStatusTimer);
                    status.toggleClass('is-error', isError).prop('hidden', message === '');
                    status.find('.sg-upload-status__text').text(message);

                    if (hideAfter > 0) {
                        uploadStatusTimer = window.setTimeout(() => status.prop('hidden', true), hideAfter);
                    }
                };

                const setClientError = (textarea, message = '') => {
                    const clientErrorElement = document.getElementById(`${textarea.id}-client-error`);

                    if (clientErrorElement) {
                        clientErrorElement.textContent = message;
                        clientErrorElement.classList.toggle('hidden', message === '');
                    }

                    $(textarea).next('.note-editor').toggleClass('sg-editor-invalid', message !== '');
                };

                const previewDocument = (html) => `<!doctype html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; padding: 2.5rem 1.5rem 4rem; background: #fff; color: #27272a;
        font: 17px/1.85 "Segoe UI", system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    article { max-width: 44rem; margin: 0 auto; overflow-wrap: anywhere; }
    p { margin: 0 0 1.3em; }
    h1, h2, h3, h4 { margin: 1.8em 0 0.6em; color: #111; line-height: 1.3; letter-spacing: -0.01em; }
    h1 { font-size: 2rem; } h2 { font-size: 1.6rem; } h3 { font-size: 1.3rem; } h4 { font-size: 1.1rem; }
    a { color: #9a7a35; text-underline-offset: 3px; }
    img, video, iframe { display: block; max-width: 100%; height: auto; margin: 1.6em auto; border-radius: 0.75rem; }
    iframe { width: 100%; aspect-ratio: 16 / 9; border: 0; }
    blockquote { margin: 1.8em 0; padding: 0.4em 0 0.4em 1.25rem; border-left: 4px solid #c7a15a;
        color: #52525b; font-style: italic; }
    ul, ol { margin: 0 0 1.3em; padding-left: 1.5rem; } li { margin: 0.35em 0; }
    hr { margin: 2.2em 0; border: 0; border-top: 1px solid #e4e4e7; }
    table { width: 100%; margin: 1.6em 0; border-collapse: collapse; font-size: 0.95em; }
    th, td { padding: 0.7rem 0.85rem; border: 1px solid #e4e4e7; text-align: left; vertical-align: top; }
    th { background: #f7f5f0; }
    pre, code { font-family: ui-monospace, Consolas, monospace; font-size: 0.9em; }
    pre { overflow: auto; padding: 1rem; border-radius: 0.6rem; background: #1c1712; color: #f8fafc; }
    code { padding: 0.1em 0.35em; border-radius: 0.3rem; background: #f4f1ea; }
    pre code { padding: 0; background: none; }
    .empty { color: #a1a1aa; text-align: center; padding-top: 4rem; }
</style><\/head><body><article>${html || '<p class="empty">Belum ada konten untuk di-preview.</p>'}</article><\/body><\/html>`;

                let previewModal = null;

                const openPreview = (html, label) => {
                    if (!previewModal) {
                        previewModal = document.createElement('div');
                        previewModal.className = 'sg-preview';
                        previewModal.setAttribute('role', 'dialog');
                        previewModal.setAttribute('aria-modal', 'true');
                        previewModal.innerHTML = `
                            <div class="sg-preview__panel">
                                <div class="sg-preview__bar">
                                    <div class="sg-preview__title">Preview<small></small></div>
                                    <div class="sg-preview__devices">
                                        <button type="button" data-device="desktop" class="is-active">Desktop</button>
                                        <button type="button" data-device="mobile">Mobile</button>
                                    </div>
                                    <button type="button" class="sg-preview__close">Tutup &times;</button>
                                </div>
                                <div class="sg-preview__stage">
                                    <div class="sg-preview__frame">
                                        <iframe title="Preview konten" sandbox></iframe>
                                    </div>
                                </div>
                            </div>`;
                        document.body.appendChild(previewModal);

                        const close = () => previewModal.classList.remove('is-open');

                        previewModal.addEventListener('click', (event) => {
                            if (event.target === previewModal || event.target.closest('.sg-preview__close')) {
                                close();
                            }

                            const device = event.target.closest('[data-device]');

                            if (device) {
                                previewModal.classList.toggle('is-mobile', device.dataset.device === 'mobile');
                                previewModal.querySelectorAll('[data-device]').forEach((button) => {
                                    button.classList.toggle('is-active', button === device);
                                });
                            }
                        });

                        document.addEventListener('keydown', (event) => {
                            if (event.key === 'Escape' && previewModal.classList.contains('is-open')) {
                                close();
                            }
                        });
                    }

                    previewModal.querySelector('.sg-preview__title small').textContent = label ? `· ${label}` : '';
                    previewModal.querySelector('iframe').srcdoc = previewDocument(html);
                    previewModal.classList.add('is-open');
                };

                const previewButton = (context) => $.summernote.ui.button({
                    contents: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>',
                    tooltip: 'Preview',
                    click: () => {
                        const field = context.layoutInfo.note[0];
                        const label = document.querySelector(`label[for="${field.id}"]`)?.textContent
                            ?.replace('*', '').trim() || '';
                        const html = String(context.invoke('code') || '').trim();

                        openPreview(context.invoke('isEmpty') ? '' : html, label);
                    },
                }).render();

                textareas.forEach((textarea) => {
                    if (!textarea.id || $(textarea).next('.note-editor').length) {
                        return;
                    }

                    const csrfToken = textarea.closest('form')?.querySelector('input[name="_token"]')?.value || '';

                    $(textarea).summernote({
                        height: Number(textarea.dataset.editorHeight || 360),
                        placeholder: textarea.dataset.editorPlaceholder || '',
                        dialogsInBody: true,
                        buttons: {
                            preview: previewButton
                        },
                        toolbar: [
                            ['history', ['undo', 'redo']],
                            ['style', ['style']],
                            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                            ['fontname', ['fontname']],
                            ['fontsize', ['fontsize']],
                            ['color', ['color']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['table', ['table']],
                            ['insert', ['link', 'picture', 'video', 'hr']],
                            ['view', ['preview', 'fullscreen', 'codeview']],
                        ],
                        callbacks: {
                            onImageUpload: async (files) => {
                                if (!csrfToken) {
                                    showUploadStatus(textarea,
                                        'Token keamanan form tidak ditemukan. Muat ulang halaman (F5).', true, 8000);
                                    return;
                                }

                                const list = Array.from(files);
                                let failed = false;

                                for (const [index, file] of list.entries()) {
                                    showUploadStatus(textarea, list.length > 1 ?
                                        `Mengunggah gambar ${index + 1} dari ${list.length}…` :
                                        'Mengunggah gambar…');

                                    try {
                                        const url = await uploadImage(file, csrfToken);

                                        await new Promise((resolve) => {
                                            $(textarea).summernote('insertImage', url, ($img) => {
                                                $img.attr('alt', file.name || '');
                                            }).always(resolve);
                                        });
                                    } catch (error) {
                                        failed = true;
                                        showUploadStatus(textarea, error instanceof Error ? error.message :
                                            'Upload gambar gagal.', true, 9000);
                                        break;
                                    }
                                }

                                if (!failed) {
                                    showUploadStatus(textarea, '');
                                }
                            },
                            onChange: () => setClientError(textarea),
                        },
                    });
                });

                document.querySelectorAll('form').forEach((form) => {
                    form.addEventListener('submit', (event) => {
                        const editorTextareas = form.querySelectorAll('textarea[data-editor]');

                        for (const textarea of editorTextareas) {
                            if (!$(textarea).next('.note-editor').length) {
                                continue;
                            }

                            const html = String($(textarea).summernote('code') || '').trim();
                            textarea.value = $(textarea).summernote('isEmpty') ? '' : html;

                            if (textarea.dataset.editorRequired !== 'true') {
                                continue;
                            }

                            const holder = document.createElement('div');
                            holder.innerHTML = html;

                            const text = (holder.textContent || '').replace(/\u00a0/g, ' ').trim();
                            const hasRichContent = /<(img|table|video|iframe|embed|object|audio)\b/i.test(html);
                            const isEmpty = text === '' && !hasRichContent;

                            setClientError(textarea, isEmpty ? 'Field ini wajib diisi.' : '');

                            if (isEmpty) {
                                event.preventDefault();
                                $(textarea).summernote('focus');
                                break;
                            }
                        }
                    });
                });
            });
        </script>
    @endpush
@endonce

<div class="space-y-2">
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" data-editor
        data-editor-height="{{ $height }}" data-editor-placeholder="{{ $placeholder }}"
        data-editor-required="{{ $required ? 'true' : 'false' }}"
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($required) aria-required="true" @endif
        {{ $attributes->merge(['class' => $baseClasses . ' ' . $stateClasses]) }}>{{ $value }}</textarea>

    @if ($helper)
        <p id="{{ $helperId }}" class="text-xs text-smoke">{{ $helper }}</p>
    @endif

    @if ($required)
        <p id="{{ $clientErrorId }}" class="hidden text-sm text-red-700"></p>
    @endif

    @error($fieldName)
        <p id="{{ $errorId }}" class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>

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
                border: 1px solid rgb(255 255 255 / 0.12);
                border-radius: 1rem;
                overflow: hidden;
            }

            .note-editor.note-frame {
                background: #17140f;
                transition: border-color 0.15s, box-shadow 0.15s;
            }

            .note-editor.note-frame:focus-within {
                border-color: rgb(199 161 90 / 0.55);
                box-shadow: 0 0 0 3px rgb(199 161 90 / 0.16);
            }

            .note-editor.note-frame .note-toolbar {
                padding: 0.6rem 0.75rem 0.35rem;
                border-bottom: 1px solid rgb(255 255 255 / 0.08);
                background: #221d16;
            }

            .note-editor.note-frame .note-toolbar .note-btn-group {
                margin-bottom: 0.25rem;
            }

            .note-editor.note-frame .note-statusbar {
                border-top: 1px solid rgb(255 255 255 / 0.08);
                background: #221d16;
            }

            .note-editor.note-frame .note-editing-area .note-editable {
                padding: 1.5rem 2rem 2rem;
                background: #17140f;
                color: #e7e2d8;
                font-family: "Segoe UI", system-ui, sans-serif;
                font-size: 16px;
                line-height: 1.6;
                overflow-wrap: anywhere;
            }

            .note-editor .note-placeholder {
                padding: 1.5rem 2rem;
                color: #8a8277;
                font-size: 16px;
            }

            /* Tema gelap hanya lewat CSS: warna tidak pernah ikut tersimpan di isi artikel. */
            .note-editor.note-frame .note-toolbar .note-btn {
                background: transparent;
                border-color: transparent;
                color: #e7e2d8;
            }

            .note-editor.note-frame .note-toolbar .note-btn:hover,
            .note-editor.note-frame .note-toolbar .note-btn.active,
            .note-editor.note-frame .note-toolbar .note-btn:focus {
                background: rgb(255 255 255 / 0.12);
                color: #fff;
            }

            /* Dropdown dan popover bawaan Summernote putih, jadi harus ikut digelapkan. */
            .note-editor .note-dropdown-menu,
            .note-popover.popover {
                border: 1px solid rgb(255 255 255 / 0.14);
                background: #221d16;
                color: #e7e2d8;
                box-shadow: 0 12px 32px rgb(0 0 0 / 0.45);
            }

            .note-editor .note-dropdown-menu .note-dropdown-item,
            .note-editor .note-dropdown-menu .note-dropdown-item :is(h1, h2, h3, h4, h5, h6, p) {
                color: #e7e2d8;
            }

            .note-editor .note-dropdown-menu .note-dropdown-item:hover {
                background: rgb(255 255 255 / 0.1);
            }

            .note-editor .note-dropdown-menu .note-dropdown-item :is(pre, blockquote) {
                border-color: rgb(255 255 255 / 0.18);
                background: transparent;
                color: #e7e2d8;
            }

            .note-popover .popover-content .note-btn {
                background: transparent;
                border-color: transparent;
                color: #e7e2d8;
            }

            .note-popover .popover-content .note-btn:hover,
            .note-popover .popover-content .note-btn.active {
                background: rgb(255 255 255 / 0.12);
                color: #fff;
            }

            .note-popover .popover-content a {
                color: #d4b06a;
            }

            .note-popover.bottom .popover-arrow::after {
                border-bottom-color: #221d16;
            }

            /* Kotak pemilih ukuran tabel memakai gambar berlatar putih. */
            .note-editor .note-dimension-picker-unhighlighted,
            .note-popover .note-dimension-picker-unhighlighted {
                filter: invert(0.85);
            }

            .note-editor .note-editable p {
                margin: 0 0 0.5em;
            }

            .note-editor .note-editable h1,
            .note-editor .note-editable h2,
            .note-editor .note-editable h3,
            .note-editor .note-editable h4 {
                margin: 1.5em 0 0.55em;
                color: #fff;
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
                border-top: 1px solid rgb(255 255 255 / 0.18);
            }

            .note-editor .note-editable pre {
                margin: 0 0 1.15em;
                padding: 1rem;
                overflow: auto;
                border-radius: 0.6rem;
                background: #0d0b08;
                color: #f8fafc;
                font-size: 0.9em;
            }

            .note-editor .note-editable img {
                display: block;
                margin: 1.25em auto;
                border-radius: 0.6rem;
            }

            .note-editor.note-frame .note-editing-area .note-editable a {
                color: #d4b06a;
            }

            .note-editor .note-editable blockquote {
                border-left: 4px solid #c7a15a;
                margin: 1.4em 0;
                padding: 0.3em 0 0.3em 1.1rem;
                color: #b8b0a2;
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
                border: 1px solid rgb(255 255 255 / 0.18);
                padding: 0.75rem;
                vertical-align: top;
            }

            .note-editor.note-frame.fullscreen {
                z-index: 70;
                inset: 0;
                height: 100dvh !important;
                border: 0;
                border-radius: 0;
                background: #100e0a;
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

                // Teks yang di-copy dari web, Word, atau Google Docs membawa gaya inline (color: rgb(0, 0, 0),
                // font-family, background putih, dst.) yang ikut tersimpan ke database dan bikin teks
                // hitam / tidak mengikuti tema tampilan. Bersihkan saat paste, struktur tetap dipertahankan.
                const PASTE_ALLOWED_ATTRIBUTES = {
                    a: ['href', 'title'],
                    img: ['src', 'alt', 'title'],
                    td: ['colspan', 'rowspan'],
                    th: ['colspan', 'rowspan'],
                };

                const PASTE_BLOCK_TAGS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'td', 'th', 'blockquote'];

                const cleanPastedHtml = (html) => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    doc.querySelectorAll('script, style, meta, link, title, noscript, iframe, object, embed, xml, o\\:p')
                        .forEach((node) => node.remove());

                    const comments = [];
                    const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_COMMENT);

                    while (walker.nextNode()) {
                        comments.push(walker.currentNode);
                    }

                    comments.forEach((comment) => comment.remove());

                    // Google Docs membungkus semua isi dengan <b style="font-weight:normal">; buang pembungkusnya.
                    doc.body.querySelectorAll('b[id^="docs-internal-guid"]').forEach((node) => node.replaceWith(...node.childNodes));

                    // Tebal/miring/garis bawah yang dinyatakan lewat style diubah jadi tag semantik sebelum style dibuang.
                    doc.body.querySelectorAll('span').forEach((node) => {
                        const weight = node.style.fontWeight;
                        const bold = weight === 'bold' || weight === 'bolder' || Number.parseInt(weight, 10) >= 600;
                        const italic = node.style.fontStyle === 'italic';
                        const underline = (node.style.textDecorationLine || node.style.textDecoration || '').includes('underline');
                        let wrapped = Array.from(node.childNodes);

                        [[bold, 'strong'], [italic, 'em'], [underline, 'u']].forEach(([enabled, tag]) => {
                            if (!enabled || wrapped.length === 0) {
                                return;
                            }

                            const element = doc.createElement(tag);
                            element.append(...wrapped);
                            wrapped = [element];
                        });

                        node.replaceWith(...wrapped);
                    });

                    doc.body.querySelectorAll('*').forEach((node) => {
                        const tag = node.tagName.toLowerCase();
                        const allowed = PASTE_ALLOWED_ATTRIBUTES[tag] || [];
                        const align = PASTE_BLOCK_TAGS.includes(tag) ? node.style.textAlign : '';

                        Array.from(node.attributes).forEach((attribute) => {
                            if (!allowed.includes(attribute.name)) {
                                node.removeAttribute(attribute.name);
                            }
                        });

                        // Perataan teks (rata kanan/tengah/justify) adalah format yang disengaja, jadi tetap dipertahankan.
                        if (['left', 'right', 'center', 'justify'].includes(align)) {
                            node.style.textAlign = align;
                        }

                        if (tag === 'a' && /^\s*javascript:/i.test(node.getAttribute('href') || '')) {
                            node.removeAttribute('href');
                        }
                    });

                    doc.body.querySelectorAll('font').forEach((node) => node.replaceWith(...node.childNodes));

                    doc.body.querySelectorAll('p, div').forEach((node) => {
                        const isBlank = (node.textContent || '').replace(/[\s\u00a0]+/g, '') === '';

                        if (isBlank && !node.querySelector('img, br, table, hr, video')) {
                            node.remove();
                        }
                    });

                    // Blok kode (ChatGPT, dll.) dibungkus div bertingkat + span penyorot sintaks; sisakan teksnya saja.
                    doc.body.querySelectorAll('pre').forEach((pre) => {
                        const code = doc.createElement('code');
                        code.textContent = pre.textContent;
                        pre.replaceChildren(code);
                    });

                    // <li><p>teks</p></li> (ChatGPT) cukup <li>teks</li>.
                    doc.body.querySelectorAll('li').forEach((item) => {
                        const children = Array.from(item.children);
                        const paragraphs = children.filter((child) => child.tagName === 'P');
                        const nestedLists = children.filter((child) => ['UL', 'OL'].includes(child.tagName));

                        if (paragraphs.length === 1 && children.length === paragraphs.length + nestedLists.length) {
                            paragraphs[0].replaceWith(...paragraphs[0].childNodes);
                        }
                    });

                    // Pembungkus <div> yang hanya berisi blok lain (mis. pembungkus tabel) tidak berguna.
                    Array.from(doc.body.querySelectorAll('div')).reverse().forEach((node) => {
                        if (node.querySelector(':scope > p, :scope > ul, :scope > ol, :scope > table, :scope > pre, :scope > hr, :scope > blockquote, :scope > h1, :scope > h2, :scope > h3, :scope > h4, :scope > h5, :scope > h6, :scope > div')) {
                            node.replaceWith(...node.childNodes);
                        }
                    });

                    // Spasi/baris baru antar-tag blok (di dalam ul, table, dll.) dibuang; kalau dibiarkan,
                    // editor membungkusnya menjadi paragraf kosong yang merusak struktur daftar dan tabel.
                    const BLOCKS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'pre', 'hr', 'blockquote'];
                    const STRUCTURAL = ['ul', 'ol', 'table', 'thead', 'tbody', 'tfoot', 'tr'];
                    const isBlock = (node) => node && node.nodeType === 1 && BLOCKS.includes(node.tagName.toLowerCase());
                    const textNodes = [];
                    const textWalker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT);

                    while (textWalker.nextNode()) {
                        textNodes.push(textWalker.currentNode);
                    }

                    textNodes.forEach((textNode) => {
                        if (textNode.parentElement?.closest('pre')) {
                            return;
                        }

                        const parentTag = textNode.parentElement?.tagName.toLowerCase();

                        if (/^[\s\u00a0]*$/.test(textNode.nodeValue)
                            && (STRUCTURAL.includes(parentTag) || isBlock(textNode.previousSibling) || isBlock(textNode.nextSibling)
                                || !textNode.previousSibling || !textNode.nextSibling)) {
                            textNode.remove();

                            return;
                        }

                        // Word memotong kalimat dengan baris baru di tengah paragraf; jadikan spasi biasa supaya
                        // teks tidak patah jika ditampilkan dengan white-space: pre-line/pre-wrap.
                        textNode.nodeValue = textNode.nodeValue.replace(/\s*\n\s*/g, ' ');
                    });

                    // Spasi di awal/akhir tiap blok tidak berguna.
                    doc.body.querySelectorAll(BLOCKS.join(',')).forEach((block) => {
                        if (block.tagName === 'PRE') {
                            return;
                        }

                        if (block.firstChild?.nodeType === 3) {
                            block.firstChild.nodeValue = block.firstChild.nodeValue.replace(/^\s+/, '');
                        }

                        if (block.lastChild?.nodeType === 3) {
                            block.lastChild.nodeValue = block.lastChild.nodeValue.replace(/\s+$/, '');
                        }
                    });

                    return doc.body.innerHTML.trim();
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
                            onPaste: (event) => {
                                const clipboard = (event.originalEvent || event).clipboardData;
                                const html = clipboard?.getData('text/html');

                                // Teks polos dan gambar ditangani Summernote/browser seperti biasa.
                                if (!html || clipboard.files?.length) {
                                    return;
                                }

                                event.preventDefault();
                                $(textarea).summernote('pasteHTML', cleanPastedHtml(html));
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

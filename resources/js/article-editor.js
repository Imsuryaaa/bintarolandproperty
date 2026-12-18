// Editor isi artikel (admin) — Trix
// Dimuat hanya di halaman form artikel lewat @vite('resources/js/article-editor.js').

import Trix from 'trix';
import 'trix/dist/trix.css';

// H1 dipakai untuk judul artikel, jadi tombol "judul" di editor menghasilkan <h2>,
// dan ditambah tombol sub-judul <h3>.
Trix.config.blockAttributes.heading1.tagName = 'h2';
Trix.config.blockAttributes.heading3 = {
    tagName: 'h3',
    terminal: true,
    breakOnReturn: true,
    group: false,
};

Object.assign(Trix.config.lang, {
    bold: 'Tebal',
    italic: 'Miring',
    strike: 'Coret',
    link: 'Tautan',
    heading1: 'Judul bagian (H2)',
    quote: 'Kutipan',
    code: 'Kode',
    bullets: 'Daftar poin',
    numbers: 'Daftar bernomor',
    outdent: 'Kurangi indentasi',
    indent: 'Tambah indentasi',
    attachFiles: 'Sisipkan gambar',
    undo: 'Urungkan',
    redo: 'Ulangi',
    urlPlaceholder: 'Tempel alamat tautan…',
    unlink: 'Hapus tautan',
});

document.addEventListener('trix-initialize', (event) => {
    const toolbar = event.target.toolbarElement;
    const headingButton = toolbar.querySelector('[data-trix-attribute="heading1"]');
    if (!headingButton || toolbar.querySelector('[data-trix-attribute="heading3"]')) return;

    const subheading = document.createElement('button');
    subheading.type = 'button';
    subheading.className = 'trix-button trix-button--text';
    subheading.dataset.trixAttribute = 'heading3';
    subheading.title = 'Sub-judul (H3)';
    subheading.tabIndex = -1;
    subheading.textContent = 'H3';
    headingButton.after(subheading);

    // Tombol kode tidak relevan untuk artikel properti
    toolbar.querySelector('[data-trix-attribute="code"]')?.remove();
});

// Hanya gambar yang boleh disisipkan
document.addEventListener('trix-file-accept', (event) => {
    if (!event.file.type.startsWith('image/')) {
        event.preventDefault();
        alert('Hanya file gambar (JPG, PNG, WebP) yang bisa disisipkan.');
    }
});

// Unggah gambar ke server begitu disisipkan ke editor
document.addEventListener('trix-attachment-add', (event) => {
    const attachment = event.attachment;
    if (!attachment.file) return;

    const uploadUrl = event.target.dataset.uploadUrl;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    const data = new FormData();
    data.append('file', attachment.file);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', uploadUrl, true);
    xhr.setRequestHeader('X-CSRF-TOKEN', token);
    xhr.setRequestHeader('Accept', 'application/json');

    xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) attachment.setUploadProgress((e.loaded / e.total) * 100);
    });

    xhr.addEventListener('load', () => {
        if (xhr.status >= 200 && xhr.status < 300) {
            const { url } = JSON.parse(xhr.responseText);
            attachment.setAttributes({ url });
        } else {
            attachment.remove();
            alert('Gambar gagal diunggah. Pastikan ukurannya di bawah 10 MB.');
        }
    });

    xhr.addEventListener('error', () => {
        attachment.remove();
        alert('Gambar gagal diunggah. Periksa koneksi lalu coba lagi.');
    });

    xhr.send(data);
});

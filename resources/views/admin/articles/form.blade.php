@extends('layouts.admin')

@php
    $isNew = ! $article->exists;
    $input = 'bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-amber-500 focus:border-amber-500 block w-full p-2.5 dark:bg-gray-800 dark:border-gray-700 dark:placeholder-gray-500 dark:text-white';
    $label = 'block mb-1.5 text-sm font-medium text-gray-900 dark:text-white';
    $hint  = 'mt-1.5 text-xs text-gray-500 dark:text-gray-400';
    $card  = 'bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800';
    $cardTitle = 'text-sm font-semibold text-gray-900 dark:text-white';
    $groupLabels = \App\Models\Category::GROUP_LABELS;
    $publishedAt = old('published_at', $article->published_at_local?->format('Y-m-d\TH:i'));
@endphp

@section('title', $isNew ? 'Tulis Artikel' : 'Edit Artikel')
@section('page-title', $isNew ? 'Tulis Artikel' : 'Edit Artikel')

@push('head')
    @vite('resources/js/article-editor.js')
    <style>
        trix-editor.article-editor { min-height: 420px; max-height: 70vh; overflow-y: auto; line-height: 1.7; }
        trix-editor.article-editor h2 { font-size: 1.375rem; font-weight: 700; margin: 1.25em 0 .5em; line-height: 1.3; }
        trix-editor.article-editor h3 { font-size: 1.125rem; font-weight: 600; margin: 1em 0 .4em; line-height: 1.35; }
        trix-editor.article-editor ul { list-style: disc; padding-left: 1.5em; }
        trix-editor.article-editor ol { list-style: decimal; padding-left: 1.5em; }
        trix-editor.article-editor blockquote { border-left: 3px solid #f59e0b; padding-left: 1em; color: #6b7280; }
        trix-editor.article-editor a { color: #d97706; text-decoration: underline; }
        trix-toolbar .trix-button--text { font-size: .75rem; font-weight: 700; padding: 0 .6em; }
        trix-toolbar .trix-button-group { border-color: #d1d5db; }
        .dark trix-toolbar .trix-button-group { border-color: #374151; }
        .dark trix-toolbar .trix-button { background: #1f2937; color: #e5e7eb; border-color: #374151; }
        .dark trix-toolbar .trix-button.trix-active { background: #374151; }
        .dark trix-toolbar .trix-button--icon::before { filter: invert(1); }
        .dark trix-toolbar .trix-dialog { background: #111827; border-color: #374151; }
    </style>
@endpush

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.articles.index') }}" class="text-amber-600 hover:text-amber-700 font-medium text-sm inline-flex items-center gap-1">
        &larr; Kembali ke Daftar Artikel
    </a>
    @if(! $isNew && $article->isPublished())
        <a href="{{ route('articles.show', $article) }}" target="_blank" rel="noopener"
           class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white inline-flex items-center gap-1.5">
            Lihat artikel
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        </a>
    @endif
</div>

@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $isNew ? route('admin.articles.store') : route('admin.articles.update', $article) }}"
      method="POST" enctype="multipart/form-data"
      class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
    @csrf
    @unless($isNew) @method('PUT') @endunless

    {{-- ── Kolom utama ─────────────────────────────── --}}
    <div class="xl:col-span-2 space-y-5"
         x-data="{
            title: @js(old('title', $article->title ?? '')),
            slug: @js(old('slug', $article->slug ?? '')),
            slugTouched: {{ $isNew ? 'false' : 'true' }},
            slugify(text) {
                return text.toString().normalize('NFKD').replace(/[̀-ͯ]/g, '')
                    .toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s-]+/g, '-').replace(/^-+|-+$/g, '');
            },
         }"
         x-effect="if (! slugTouched) slug = slugify(title)">

        <section class="{{ $card }} p-5 space-y-5">
            <div>
                <label for="title" class="{{ $label }}">Judul</label>
                <input type="text" id="title" name="title" x-model="title" maxlength="200" required
                       class="{{ $input }} !text-lg font-semibold" placeholder="Contoh: Harga Rumah Botanica Bellisa 2026 per Tipe Unit">
            </div>
            <div>
                <label for="slug" class="{{ $label }}">Alamat (slug)</label>
                <div class="flex rounded-lg overflow-hidden border border-gray-300 dark:border-gray-700 focus-within:ring-1 focus-within:ring-amber-500 focus-within:border-amber-500">
                    <span class="px-3 flex items-center text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 border-r border-gray-300 dark:border-gray-700 whitespace-nowrap">/artikel/</span>
                    <input type="text" id="slug" name="slug" x-model="slug" @input="slugTouched = true" maxlength="200"
                           class="flex-1 min-w-0 border-0 bg-gray-50 dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:ring-0 p-2.5">
                </div>
                <p class="{{ $hint }}">Terisi otomatis dari judul. Hindari mengubahnya setelah artikel terbit.</p>
            </div>
        </section>

        <section class="{{ $card }} p-5">
            <label for="body" class="{{ $label }}">Isi artikel</label>
            <input id="body" type="hidden" name="body" value="{{ old('body', $article->body) }}">
            <trix-editor input="body"
                         data-upload-url="{{ route('admin.articles.upload-image') }}"
                         class="article-editor {{ $input }} !p-4 !bg-white dark:!bg-gray-900"
                         placeholder="Mulai menulis…"></trix-editor>
            <p class="{{ $hint }}">
                Pakai <strong>H2</strong> (tombol T) untuk judul bagian dan <strong>H3</strong> untuk sub-judul. Gambar bisa diseret langsung ke editor.
                Sebut dan tautkan proyek yang dibahas, misalnya ke halaman <span class="font-mono">/kategori/…</span>.
            </p>
        </section>

        <section class="{{ $card }} p-5" x-data="{ value: @js(old('excerpt', $article->excerpt ?? '')) }">
            <label for="excerpt" class="{{ $label }}">Ringkasan</label>
            <textarea id="excerpt" name="excerpt" rows="3" maxlength="300" x-model="value" class="{{ $input }}"
                      placeholder="1–2 kalimat yang tampil di daftar artikel. Kosongkan untuk memakai awal isi artikel."></textarea>
            <p class="{{ $hint }}"><span x-text="value.length" class="tabular-nums"></span>/300 karakter</p>
        </section>
    </div>

    {{-- ── Kolom samping ───────────────────────────── --}}
    <div class="space-y-5 xl:sticky xl:top-20">

        {{-- Terbitkan --}}
        <section class="{{ $card }} p-5 space-y-4">
            <h3 class="{{ $cardTitle }}">Status</h3>
            <div>
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="{{ $input }}">
                    <option value="draft" @selected(old('status', $article->status) === 'draft')>Draf (belum tampil)</option>
                    <option value="published" @selected(old('status', $article->status) === 'published')>Terbit</option>
                </select>
            </div>
            <div>
                <label for="published_at" class="{{ $label }}">Tanggal terbit</label>
                <input type="datetime-local" id="published_at" name="published_at" value="{{ $publishedAt }}" class="{{ $input }}">
                <p class="{{ $hint }}">Kosongkan untuk terbit saat disimpan. Tanggal ke depan = terjadwal.</p>
            </div>
            <div class="flex items-center justify-between gap-3 pt-1">
                @unless($isNew)
                    <button type="submit" form="delete-article" class="text-sm font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                @else
                    <span></span>
                @endunless
                <button type="submit" class="text-white bg-amber-600 hover:bg-amber-700 focus:ring-4 focus:outline-none focus:ring-amber-300 font-medium rounded-lg text-sm px-5 py-2.5 dark:focus:ring-amber-800">
                    Simpan
                </button>
            </div>
        </section>

        {{-- Gambar sampul --}}
        <section class="{{ $card }} p-5"
                 x-data="{ preview: @js($article->cover_url), remove: false }">
            <h3 class="{{ $cardTitle }} mb-3">Gambar sampul</h3>
            <div class="aspect-[16/9] rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 mb-3 flex items-center justify-center">
                <template x-if="preview && ! remove">
                    <img :src="preview" alt="" class="w-full h-full object-cover">
                </template>
                <template x-if="! preview || remove">
                    <span class="text-xs text-gray-400">Belum ada gambar</span>
                </template>
            </div>
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
                   @change="if ($event.target.files[0]) { preview = URL.createObjectURL($event.target.files[0]); remove = false }"
                   class="block w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 dark:file:bg-amber-900/30 dark:file:text-amber-400">
            <p class="{{ $hint }}">Rasio 16:9 disarankan, maks. 10 MB. Otomatis dikonversi ke WebP.</p>
            @if($article->cover_url)
                <label class="mt-3 flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input type="checkbox" name="remove_cover" value="1" x-model="remove" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    Hapus gambar sampul
                </label>
            @endif
        </section>

        {{-- Proyek terkait --}}
        <section class="{{ $card }} p-5" x-data="{ q: '' }">
            <h3 class="{{ $cardTitle }}">Proyek / area yang dibahas</h3>
            <p class="{{ $hint }} !mt-1 mb-3">Artikel tampil di halaman proyek yang dipilih, dan unitnya tampil di bawah artikel.</p>
            <input type="search" x-model="q" placeholder="Cari…" class="{{ $input }} !py-2 mb-3">
            <div class="max-h-72 overflow-y-auto space-y-4 pr-1">
                @foreach($groupLabels as $groupKey => $groupLabel)
                    @continue(! isset($categoryGroups[$groupKey]))
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5">{{ $groupLabel }}</p>
                        @foreach($categoryGroups[$groupKey] as $cat)
                            <label class="flex items-center gap-2 py-1 text-sm text-gray-700 dark:text-gray-300"
                                   x-show="! q || @js(strtolower($cat->name)).includes(q.toLowerCase())">
                                <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                                       @checked(in_array($cat->id, old('categories', $selectedCategories)))
                                       class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                                {{ $cat->name }}
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        {{-- SEO --}}
        <section class="{{ $card }} p-5 space-y-4">
            <h3 class="{{ $cardTitle }}">Tampilan di Google</h3>
            <div x-data="{ value: @js(old('meta_title', $article->meta_title ?? '')) }">
                <label for="meta_title" class="{{ $label }}">Judul SEO</label>
                <input type="text" id="meta_title" name="meta_title" x-model="value" maxlength="120" class="{{ $input }}"
                       placeholder="Kosongkan = judul artikel">
                <p class="{{ $hint }}"><span x-text="value.length" class="tabular-nums" :class="value.length > 60 ? 'text-amber-600 font-medium' : ''"></span>/60 disarankan</p>
            </div>
            <div x-data="{ value: @js(old('meta_description', $article->meta_description ?? '')) }">
                <label for="meta_description" class="{{ $label }}">Deskripsi SEO</label>
                <textarea id="meta_description" name="meta_description" rows="3" x-model="value" maxlength="300" class="{{ $input }}"
                          placeholder="Kosongkan = ringkasan"></textarea>
                <p class="{{ $hint }}"><span x-text="value.length" class="tabular-nums" :class="value.length > 155 ? 'text-amber-600 font-medium' : ''"></span>/155 disarankan</p>
            </div>
        </section>
    </div>
</form>

@unless($isNew)
    <form id="delete-article" action="{{ route('admin.articles.destroy', $article) }}" method="POST"
          onsubmit="return confirm('Hapus artikel ini? Tindakan ini tidak bisa dibatalkan.');">
        @csrf
        @method('DELETE')
    </form>
@endunless
@endsection

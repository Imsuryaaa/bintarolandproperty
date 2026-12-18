@extends('layouts.admin')

@section('title', 'Edit Halaman ' . $category->name)
@section('page-title', 'Edit Halaman Proyek')

@php
    $input = 'bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-amber-500 focus:border-amber-500 block w-full p-2.5 dark:bg-gray-800 dark:border-gray-700 dark:placeholder-gray-500 dark:text-white';
    $label = 'block mb-1.5 text-sm font-medium text-gray-900 dark:text-white';
    $hint  = 'mt-1.5 text-xs text-gray-500 dark:text-gray-400';
    $card  = 'bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800';
    $cardHead = 'px-5 py-4 border-b border-gray-200 dark:border-gray-800';
    $cardTitle = 'text-sm font-semibold text-gray-900 dark:text-white';
    $cardDesc = 'text-xs text-gray-500 dark:text-gray-400 mt-0.5';
    $btnGhost = 'inline-flex items-center gap-1.5 text-sm font-medium text-amber-600 dark:text-amber-500 hover:text-amber-700';
    $btnRemove = 'flex-shrink-0 p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors';
@endphp

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.project-pages.index') }}" class="text-amber-600 hover:text-amber-700 font-medium text-sm inline-flex items-center gap-1">
        &larr; Kembali ke Daftar Halaman
    </a>
    <a href="{{ route('category.show', $category) }}" target="_blank" rel="noopener"
       class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white inline-flex items-center gap-1.5">
        Lihat halaman
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
    </a>
</div>

<div class="mb-6">
    <h2 class="text-xl font-bold text-gray-800 dark:text-gray-200">{{ $category->name }}</h2>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        {{ \App\Models\Category::GROUP_LABELS[$category->group_type] ?? '' }} · <span class="font-mono text-xs">/kategori/{{ $category->slug }}</span>
    </p>
</div>

@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 text-sm">
        Ada isian yang belum sesuai. Periksa kolom bertanda merah di bawah.
    </div>
@endif

<form action="{{ route('admin.project-pages.update', $category) }}" method="POST" class="max-w-4xl space-y-5 pb-24">
    @csrf
    @method('PUT')

    {{-- ── SEO ─────────────────────────────────────── --}}
    <section class="{{ $card }}">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Tampilan di hasil pencarian Google</h3>
            <p class="{{ $cardDesc }}">Kosongkan untuk memakai teks otomatis.</p>
        </div>
        <div class="p-5 space-y-5">
            <div x-data="{ value: @js(old('meta_title', $category->meta_title ?? '')) }">
                <label for="meta_title" class="{{ $label }}">Judul halaman (title)</label>
                <input type="text" id="meta_title" name="meta_title" x-model="value" maxlength="120"
                       class="{{ $input }}" placeholder="{{ $category->getEffectiveMetaTitle() }}">
                <p class="{{ $hint }}">
                    <span x-text="value.length" class="tabular-nums" :class="value.length > 60 ? 'text-amber-600 font-medium' : ''"></span>/60 karakter disarankan. Sebutkan nama proyek di awal.
                </p>
                @error('meta_title') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div x-data="{ value: @js(old('meta_description', $category->meta_description ?? '')) }">
                <label for="meta_description" class="{{ $label }}">Deskripsi singkat (meta description)</label>
                <textarea id="meta_description" name="meta_description" rows="2" x-model="value" maxlength="300"
                          class="{{ $input }}" placeholder="Contoh: Rumah baru di {{ $category->name }}, harga mulai … Lihat tipe unit, akses lokasi, dan tanya stok langsung ke agen."></textarea>
                <p class="{{ $hint }}">
                    <span x-text="value.length" class="tabular-nums" :class="value.length > 155 ? 'text-amber-600 font-medium' : ''"></span>/155 karakter disarankan. Jika kosong, harga mulai & jumlah unit diisi otomatis.
                </p>
                @error('meta_description') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- ── Bagian atas ─────────────────────────────── --}}
    <section class="{{ $card }}">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Bagian atas halaman</h3>
            <p class="{{ $cardDesc }}">Harga mulai dan jumlah unit dihitung otomatis dari listing.</p>
        </div>
        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="md:col-span-2">
                <label for="tagline" class="{{ $label }}">Kalimat pembuka</label>
                <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $category->tagline) }}" maxlength="200"
                       class="{{ $input }}" placeholder="Satu kalimat yang menjelaskan proyek ini">
                @error('tagline') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="developer" class="{{ $label }}">Developer</label>
                <input type="text" id="developer" name="developer" value="{{ old('developer', $category->developer) }}" maxlength="120"
                       class="{{ $input }}" placeholder="Opsional">
                @error('developer') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- ── Deskripsi ───────────────────────────────── --}}
    <section class="{{ $card }}">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Tentang {{ $category->name }}</h3>
            <p class="{{ $cardDesc }}">Tulis dengan kata-kata sendiri, jangan menyalin dari brosur atau website developer. Pisahkan paragraf dengan baris kosong.</p>
        </div>
        <div class="p-5">
            <textarea id="description" name="description" rows="9" class="{{ $input }} leading-relaxed"
                      placeholder="Siapa yang cocok tinggal di sini, karakter lingkungannya, kelebihan dibanding cluster sekitar, dan hal yang biasanya ditanyakan pembeli.">{{ old('description', $category->description) }}</textarea>
            @error('description') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </section>

    {{-- ── Lokasi & akses ──────────────────────────── --}}
    <section class="{{ $card }}"
             x-data="{ rows: @js(array_values(old('access_points', $category->access_points ?? []))) }"
             x-init="if (! rows.length) rows.push({ place: '', time: '' })">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Lokasi & akses</h3>
            <p class="{{ $cardDesc }}">Tempat penting terdekat beserta perkiraan waktu tempuh.</p>
        </div>
        <div class="p-5 space-y-5">
            <div>
                <label for="map_query" class="{{ $label }}">Lokasi untuk peta</label>
                <input type="text" id="map_query" name="map_query" value="{{ old('map_query', $category->map_query) }}" maxlength="200"
                       class="{{ $input }}" placeholder="Nama tempat seperti dicari di Google Maps, mis. {{ $category->name }} Bintaro">
                <p class="{{ $hint }}">Kosongkan jika tidak ingin menampilkan peta.</p>
                @error('map_query') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="{{ $label }}">Akses terdekat</span>
                <div class="space-y-2">
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="flex items-center gap-2">
                            <input type="text" :name="`access_points[${i}][place]`" x-model="row.place" maxlength="100"
                                   class="{{ $input }}" placeholder="Tempat, mis. Gerbang Tol Parigi">
                            <input type="text" :name="`access_points[${i}][time]`" x-model="row.time" maxlength="50"
                                   class="{{ $input }} !w-40" placeholder="5 menit">
                            <button type="button" @click="rows.splice(i, 1)" class="{{ $btnRemove }}" aria-label="Hapus baris">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="rows.push({ place: '', time: '' })" class="{{ $btnGhost }} mt-3">+ Tambah baris</button>
            </div>
        </div>
    </section>

    {{-- ── Fasilitas ───────────────────────────────── --}}
    <section class="{{ $card }}"
             x-data="{ rows: @js(array_values(old('facilities', $category->facilities ?? []))) }"
             x-init="if (! rows.length) rows.push('')">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Fasilitas</h3>
            <p class="{{ $cardDesc }}">Satu fasilitas per baris.</p>
        </div>
        <div class="p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                <template x-for="(row, i) in rows" :key="i">
                    <div class="flex items-center gap-2">
                        <input type="text" :name="`facilities[${i}]`" x-model="rows[i]" maxlength="100"
                               class="{{ $input }}" placeholder="mis. Keamanan 24 jam">
                        <button type="button" @click="rows.splice(i, 1)" class="{{ $btnRemove }}" aria-label="Hapus baris">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </template>
            </div>
            <button type="button" @click="rows.push('')" class="{{ $btnGhost }} mt-3">+ Tambah fasilitas</button>
        </div>
    </section>

    {{-- ── FAQ ─────────────────────────────────────── --}}
    <section class="{{ $card }}"
             x-data="{ rows: @js(array_values(old('faqs', $category->faqs ?? []))) }"
             x-init="if (! rows.length) rows.push({ question: '', answer: '' })">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Pertanyaan yang sering ditanyakan</h3>
            <p class="{{ $cardDesc }}">Ambil dari pertanyaan yang benar-benar sering masuk lewat WhatsApp. Bisa tampil langsung di hasil Google.</p>
        </div>
        <div class="p-5">
            <div class="space-y-4">
                <template x-for="(row, i) in rows" :key="i">
                    <div class="flex items-start gap-2">
                        <div class="flex-1 space-y-2">
                            <input type="text" :name="`faqs[${i}][question]`" x-model="row.question" maxlength="200"
                                   class="{{ $input }} font-medium" placeholder="Pertanyaan, mis. Apakah bisa KPR?">
                            <textarea :name="`faqs[${i}][answer]`" x-model="row.answer" rows="2" maxlength="1500"
                                      class="{{ $input }}" placeholder="Jawaban"></textarea>
                        </div>
                        <button type="button" @click="rows.splice(i, 1)" class="{{ $btnRemove }} mt-1" aria-label="Hapus pertanyaan">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </template>
            </div>
            <button type="button" @click="rows.push({ question: '', answer: '' })" class="{{ $btnGhost }} mt-3">+ Tambah pertanyaan</button>
        </div>
    </section>

    {{-- ── Strip promo ─────────────────────────────── --}}
    <section class="{{ $card }}">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Strip promo</h3>
            <p class="{{ $cardDesc }}">Tampil di bawah bagian atas halaman. Kosongkan judul untuk menyembunyikan. Hanya isi promo yang benar-benar berlaku.</p>
        </div>
        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label for="banner_badge" class="{{ $label }}">Label</label>
                <input type="text" id="banner_badge" name="banner_badge" value="{{ old('banner_badge', $category->banner_badge) }}" maxlength="40"
                       class="{{ $input }}" placeholder="mis. Promo Desember">
                @error('banner_badge') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="banner_headline" class="{{ $label }}">Judul promo</label>
                <input type="text" id="banner_headline" name="banner_headline" value="{{ old('banner_headline', $category->banner_headline) }}" maxlength="120"
                       class="{{ $input }}" placeholder="mis. Free BPHTB untuk unit tertentu">
                @error('banner_headline') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-3">
                <label for="banner_subtext" class="{{ $label }}">Keterangan</label>
                <input type="text" id="banner_subtext" name="banner_subtext" value="{{ old('banner_subtext', $category->banner_subtext) }}" maxlength="200"
                       class="{{ $input }}" placeholder="Syarat singkat atau batas waktu promo">
                @error('banner_subtext') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- ── Pesan WhatsApp ──────────────────────────── --}}
    <section class="{{ $card }}">
        <div class="{{ $cardHead }}">
            <h3 class="{{ $cardTitle }}">Pesan WhatsApp otomatis</h3>
            <p class="{{ $cardDesc }}">Teks yang sudah terisi saat pengunjung menekan tombol WhatsApp di halaman ini.</p>
        </div>
        <div class="p-5">
            <textarea id="wa_message_template" name="wa_message_template" rows="2" maxlength="500" class="{{ $input }}"
                      placeholder="{{ $category->getWhatsappMessage() }}">{{ old('wa_message_template', $category->wa_message_template) }}</textarea>
            <p class="{{ $hint }}">Tulis <span class="font-mono">{category_name}</span> untuk menyisipkan nama proyek. Kosongkan untuk memakai pesan bawaan.</p>
            @error('wa_message_template') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </section>

    {{-- ── Simpan ──────────────────────────────────── --}}
    <div class="fixed bottom-0 left-0 right-0 lg:left-60 z-20 bg-white/95 dark:bg-gray-900/95 backdrop-blur border-t border-gray-200 dark:border-gray-800 px-4 lg:px-6 py-3">
        <div class="max-w-4xl flex items-center justify-end gap-3">
            <a href="{{ route('admin.project-pages.index') }}" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">Batal</a>
            <button type="submit" class="text-white bg-amber-600 hover:bg-amber-700 focus:ring-4 focus:outline-none focus:ring-amber-300 font-medium rounded-lg text-sm px-5 py-2.5 dark:focus:ring-amber-800">
                Simpan Halaman
            </button>
        </div>
    </div>
</form>
@endsection

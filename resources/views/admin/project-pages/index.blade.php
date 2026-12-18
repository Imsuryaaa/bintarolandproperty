@extends('layouts.admin')

@section('title', 'Halaman Proyek')
@section('page-title', 'Halaman Proyek & Area')

@php
    $statusMeta = [
        'lengkap'  => ['label' => 'Lengkap',     'pill' => 'bg-green-50 text-green-700 ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20', 'bar' => 'bg-green-500', 'button' => 'Edit'],
        'sebagian' => ['label' => 'Sebagian',    'pill' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20', 'bar' => 'bg-amber-500', 'button' => 'Lanjutkan'],
        'kosong'   => ['label' => 'Belum diisi', 'pill' => 'bg-gray-100 text-gray-600 ring-gray-500/20 dark:bg-gray-800 dark:text-gray-400 dark:ring-gray-600/30', 'bar' => 'bg-gray-300', 'button' => 'Mulai isi'],
    ];

    // Data ringkas untuk filter Alpine (pencarian nama & status)
    $rowsForFilter = $groups->map(fn ($pages) => $pages->map(fn ($c) => [
        'n' => strtolower($c->name),
        's' => $completeness[$c->id]['status'],
    ])->values());

    $filters = [
        'semua'    => ['label' => 'Semua',       'count' => $summary['total']],
        'kosong'   => ['label' => 'Belum diisi', 'count' => $summary['kosong']],
        'sebagian' => ['label' => 'Sebagian',    'count' => $summary['sebagian']],
        'lengkap'  => ['label' => 'Lengkap',     'count' => $summary['lengkap']],
    ];
@endphp

@section('content')
<div x-data="{
        q: '',
        status: 'semua',
        groups: @js($rowsForFilter),
        match(name, status) {
            return (this.status === 'semua' || this.status === status)
                && (this.q === '' || name.includes(this.q.toLowerCase().trim()));
        },
        groupVisible(key) {
            return (this.groups[key] || []).some(r => this.match(r.n, r.s));
        },
        get anyVisible() {
            return Object.keys(this.groups).some(k => this.groupVisible(k));
        },
     }">

    {{-- ── Judul ─────────────────────────────────────── --}}
    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Halaman Proyek & Area</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-3xl">
            Isi deskripsi, akses lokasi, fasilitas, dan FAQ untuk tiap halaman <span class="font-mono text-xs">/kategori/…</span>.
            Bagian yang kosong tidak tampil di website. Halaman diurutkan dari listing terbanyak.
        </p>
    </div>

    {{-- ── Ringkasan ─────────────────────────────────── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4 mb-6">
        <div class="col-span-2 lg:col-span-1 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Progres keseluruhan</p>
            <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summary['percent'] }}<span class="text-lg text-gray-400 font-semibold">%</span></p>
            <div class="mt-3 h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-amber-400" style="width: {{ $summary['percent'] }}%"></div>
            </div>
        </div>

        @foreach(['lengkap' => 'Sudah lengkap', 'sebagian' => 'Terisi sebagian', 'kosong' => 'Belum diisi'] as $key => $caption)
            <button type="button" @click="status = (status === '{{ $key }}' ? 'semua' : '{{ $key }}')"
                    class="text-left rounded-xl border bg-white dark:bg-gray-900 p-5 transition-all hover:shadow-md hover:-translate-y-0.5"
                    :class="status === '{{ $key }}' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-gray-200 dark:border-gray-800'">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full {{ $statusMeta[$key]['bar'] }}"></span>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $caption }}</p>
                </div>
                <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summary[$key] }}</p>
                <p class="mt-1 text-xs text-gray-400">dari {{ $summary['total'] }} halaman</p>
            </button>
        @endforeach
    </div>

    {{-- ── Pencarian & filter ────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
        <div class="relative sm:w-72">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
            <input type="search" x-model="q" placeholder="Cari proyek atau area…"
                   class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white placeholder-gray-400 focus:ring-amber-500 focus:border-amber-500">
        </div>
        <div class="flex flex-wrap gap-1 p-1 rounded-lg bg-gray-100 dark:bg-gray-800/70 sm:ml-auto">
            @foreach($filters as $key => $filter)
                <button type="button" @click="status = '{{ $key }}'"
                        class="px-3 py-1.5 text-xs font-medium rounded-md transition-colors"
                        :class="status === '{{ $key }}'
                            ? 'bg-white dark:bg-gray-900 text-gray-900 dark:text-white shadow-sm'
                            : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'">
                    {{ $filter['label'] }}
                    <span class="ml-1 tabular-nums text-gray-400">{{ $filter['count'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- ── Daftar per grup ───────────────────────────── --}}
    <div class="space-y-6">
        @foreach($groupLabels as $groupKey => $groupLabel)
            @continue(! isset($groups[$groupKey]))
            @php
                $pages = $groups[$groupKey];
                $groupDone = $pages->filter(fn ($c) => $completeness[$c->id]['status'] === 'lengkap')->count();
            @endphp

            <section x-show="groupVisible('{{ $groupKey }}')"
                     class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden">
                <header class="flex items-center justify-between gap-4 px-5 py-3.5 border-b border-gray-200 dark:border-gray-800">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $groupLabel }}</h3>
                        <span class="text-xs text-gray-400 tabular-nums">{{ $pages->count() }} halaman</span>
                    </div>
                    <span class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">{{ $groupDone }} lengkap</span>
                </header>

                {{-- Judul kolom (desktop) --}}
                <div class="hidden md:grid md:grid-cols-[minmax(0,1.5fr)_7rem_minmax(0,2fr)_11rem] gap-6 px-5 py-2.5 text-[11px] font-medium uppercase tracking-wider text-gray-400 bg-gray-50/60 dark:bg-gray-800/30">
                    <span>Halaman</span>
                    <span>Listing</span>
                    <span>Kelengkapan konten</span>
                    <span class="text-right">Aksi</span>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($pages as $category)
                        @php
                            $c = $completeness[$category->id];
                            $meta = $statusMeta[$c['status']];
                            $missing = array_keys(array_filter($c['items'], fn ($done) => ! $done));
                        @endphp
                        <li x-show="match(@js(strtolower($category->name)), '{{ $c['status'] }}')"
                            class="grid grid-cols-1 md:grid-cols-[minmax(0,1.5fr)_7rem_minmax(0,2fr)_11rem] gap-3 md:gap-6 items-center px-5 py-4 hover:bg-gray-50 dark:hover:bg-gray-800/40 transition-colors">

                            {{-- Nama --}}
                            <div class="min-w-0">
                                <a href="{{ route('admin.project-pages.edit', $category) }}"
                                   class="block font-medium text-gray-900 dark:text-white hover:text-amber-600 dark:hover:text-amber-400 truncate">{{ $category->name }}</a>
                                <p class="font-mono text-[11px] text-gray-400 truncate mt-0.5">/kategori/{{ $category->slug }}</p>
                            </div>

                            {{-- Listing --}}
                            <div>
                                @if($category->properties_count > 0)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 tabular-nums">
                                        {{ $category->properties_count }} listing
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">Belum ada</span>
                                @endif
                            </div>

                            {{-- Kelengkapan --}}
                            <div class="min-w-0">
                                <div class="flex items-center gap-3">
                                    <div class="flex flex-1 gap-1" aria-label="{{ $c['filled'] }} dari {{ $c['total'] }} bagian terisi">
                                        @foreach($c['items'] as $label => $done)
                                            <span title="{{ $label }}{{ $done ? ' — sudah diisi' : ' — belum diisi' }}"
                                                  class="h-1.5 flex-1 rounded-full {{ $done ? $meta['bar'] : 'bg-gray-200 dark:bg-gray-700' }}"></span>
                                        @endforeach
                                    </div>
                                    <span class="text-xs font-medium tabular-nums text-gray-500 dark:text-gray-400 w-7 text-right">{{ $c['filled'] }}/{{ $c['total'] }}</span>
                                </div>
                                <div class="flex items-center gap-2 mt-2 min-w-0">
                                    <span class="flex-shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium ring-1 ring-inset {{ $meta['pill'] }}">{{ $meta['label'] }}</span>
                                    <p class="text-xs text-gray-400 truncate" title="{{ $missing ? 'Belum diisi: ' . implode(', ', $missing) : '' }}">
                                        @if(! $missing)
                                            Semua bagian sudah terisi
                                        @elseif(count($missing) === $c['total'])
                                            Mulai dari Judul SEO dan Tentang proyek
                                        @else
                                            Kurang: {{ implode(', ', $missing) }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            {{-- Aksi --}}
                            <div class="flex items-center md:justify-end gap-2">
                                <a href="{{ route('category.show', $category) }}" target="_blank" rel="noopener"
                                   title="Lihat halaman di website"
                                   class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    <span class="sr-only">Lihat</span>
                                </a>
                                <a href="{{ route('admin.project-pages.edit', $category) }}"
                                   class="inline-flex items-center justify-center h-9 px-4 rounded-lg text-sm font-medium transition-colors min-w-[6.5rem]
                                          {{ $c['status'] === 'lengkap'
                                              ? 'border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800'
                                              : 'bg-amber-600 hover:bg-amber-700 text-white' }}">
                                    {{ $meta['button'] }}
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <div x-show="! anyVisible" x-cloak
             class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 py-14 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada halaman yang cocok.</p>
            <button type="button" @click="q = ''; status = 'semua'" class="mt-2 text-sm font-medium text-amber-600 hover:text-amber-700">Tampilkan semua</button>
        </div>
    </div>
</div>
@endsection

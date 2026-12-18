@extends('layouts.admin')

@section('title', 'Kelola Properti')
@section('page-title', 'Kelola Properti')

@php
    $lastAdded = $properties->first()?->created_at;

    $cards = [
        ['key' => 'semua',   'label' => 'Total properti',     'value' => $stats['total'],   'dot' => 'bg-gray-400', 'sub' => '+' . $stats['new_month'] . ' dalam 30 hari'],
        ['key' => 'dijual',  'label' => 'Dijual',             'value' => $stats['dijual'],  'dot' => 'bg-cyan-500', 'sub' => 'listing jual'],
        ['key' => 'disewa',  'label' => 'Disewa',             'value' => $stats['disewa'],  'dot' => 'bg-orange-500', 'sub' => 'listing sewa'],
        ['key' => 'hotsale', 'label' => 'Hotsale',            'value' => $stats['hotsale'], 'dot' => 'bg-amber-500', 'sub' => 'tampil di beranda'],
        ['key' => 'turun',   'label' => 'Turun harga',        'value' => $stats['turun'],   'dot' => 'bg-green-500', 'sub' => \App\Models\Property::PRICE_DROP_DAYS . ' hari terakhir'],
    ];

    $filters = [
        'semua'   => ['label' => 'Semua',       'count' => $stats['total']],
        'dijual'  => ['label' => 'Dijual',      'count' => $stats['dijual']],
        'disewa'  => ['label' => 'Disewa',      'count' => $stats['disewa']],
        'hotsale' => ['label' => 'Hotsale',     'count' => $stats['hotsale']],
        'turun'   => ['label' => 'Turun harga', 'count' => $stats['turun']],
        'cek'     => ['label' => 'Perlu dicek', 'count' => $stats['cek']],
    ];

@endphp

@section('content')

{{-- ── Judul ─────────────────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Daftar Properti</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            {{ number_format($stats['total'], 0, ',', '.') }} listing
            @if($lastAdded)
                · terakhir ditambahkan {{ $lastAdded->diffForHumans() }}
            @endif
        </p>
    </div>
    <a href="{{ route('admin.properties.create') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors whitespace-nowrap">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Tambah Properti
    </a>
</div>

{{-- ── Ringkasan ─────────────────────────────────────── --}}
<div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 mb-5">
    @foreach($cards as $card)
        <button type="button" data-filter-card="{{ $card['key'] }}"
                class="pt-card text-left rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 transition-all hover:shadow-md hover:-translate-y-0.5 {{ $loop->first ? 'col-span-2 sm:col-span-1' : '' }}">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full {{ $card['dot'] }}"></span>
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</span>
            </div>
            <p class="mt-2 text-2xl font-bold tabular-nums text-gray-900 dark:text-white" data-stat="{{ $card['key'] === 'semua' ? 'total' : $card['key'] }}">{{ number_format($card['value'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-gray-400">{{ $card['sub'] }}</p>
        </button>
    @endforeach
</div>

{{-- ── Peringatan data ───────────────────────────────── --}}
    <div id="ptCheckBanner" class="{{ $stats['cek'] > 0 ? 'flex' : 'hidden' }} flex-col sm:flex-row sm:items-center gap-3 mb-5 px-4 py-3 rounded-xl border border-amber-200 dark:border-amber-900/60 bg-amber-50 dark:bg-amber-900/15">
        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        <p class="text-sm text-amber-900 dark:text-amber-200 flex-1">
            <strong><span data-stat="cek">{{ $stats['cek'] }}</span> listing perlu dicek</strong>, kemungkinan salah input: harga tidak wajar, judul tidak cocok dengan tipe iklan, atau belum ada foto. Data ini ikut tampil di website.
        </p>
        <button type="button" data-filter-card="cek"
                class="self-start sm:self-auto text-sm font-semibold text-amber-700 dark:text-amber-400 hover:text-amber-800 whitespace-nowrap">
            Tampilkan &rarr;
        </button>
    </div>

{{-- ── Tabel ─────────────────────────────────────────── --}}
<div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">

    {{-- Toolbar --}}
    <div class="flex flex-col lg:flex-row lg:items-center gap-3 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
        <div class="flex flex-wrap gap-1 p-1 rounded-lg bg-gray-100 dark:bg-gray-800/70 w-fit">
            @foreach($filters as $key => $filter)
                <button type="button" data-filter="{{ $key }}"
                        class="pt-chip px-3 py-1.5 text-xs font-medium rounded-md transition-colors text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">
                    {{ $filter['label'] }}
                    <span class="ml-1 tabular-nums {{ $key === 'cek' ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }}" data-stat="{{ $key === 'semua' ? 'total' : $key }}">{{ $filter['count'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2 lg:ml-auto">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                <input type="search" id="ptSearch" placeholder="Cari kode, judul, atau lokasi…"
                       class="w-full sm:w-64 pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white placeholder-gray-400 focus:ring-amber-500 focus:border-amber-500">
            </div>
            <select id="ptSort" aria-label="Urutkan"
                    class="py-2 pl-3 pr-8 text-sm rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 focus:ring-amber-500 focus:border-amber-500">
                <option value="newest">Terbaru</option>
                <option value="oldest">Terlama</option>
                <option value="price_desc">Harga tertinggi</option>
                <option value="price_asc">Harga terendah</option>
                <option value="code">Kode A–Z</option>
            </select>
        </div>
    </div>

    <table id="ptTable" class="w-full text-sm">
        <thead class="bg-gray-50/70 dark:bg-gray-800/30 border-b border-gray-100 dark:border-gray-800">
            <tr class="text-left text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                <th class="px-4 py-2.5">Properti</th>
                <th class="px-4 py-2.5 whitespace-nowrap">Harga</th>
                <th class="px-4 py-2.5">Tipe</th>
                <th class="px-4 py-2.5">Spesifikasi</th>
                <th class="px-4 py-2.5 hidden xl:table-cell">Kategori</th>
                <th class="px-4 py-2.5">Status</th>
                <th class="px-4 py-2.5 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody id="ptBody" class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($properties as $property)
                @include('admin.properties._row', ['property' => $property, 'rowIssues' => $issues[$property->id]])
            @endforeach
        </tbody>
    </table>

    <div id="ptEmpty" class="hidden py-14 text-center">
        <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada properti yang cocok.</p>
        <button type="button" id="ptReset" class="mt-2 text-sm font-medium text-amber-600 hover:text-amber-700">Tampilkan semua</button>
    </div>

    {{-- Footer --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 border-t border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
            <p id="ptInfo"></p>
            <select id="ptPerPage" aria-label="Baris per halaman"
                    class="py-1 pl-2 pr-7 text-xs rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 focus:ring-amber-500 focus:border-amber-500">
                <option value="15" selected>15 / halaman</option>
                <option value="30">30 / halaman</option>
                <option value="50">50 / halaman</option>
                <option value="-1">Semua</option>
            </select>
        </div>
        <div id="ptPagination" class="flex items-center flex-wrap gap-1"></div>
    </div>
</div>


{{-- ── Perbaikan cepat (tanpa reload) ────────────────── --}}
<dialog id="qeDialog" class="w-[calc(100%-2rem)] max-w-lg p-0 rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 shadow-2xl">
    <form id="qeForm" method="dialog" novalidate>
        <div class="flex items-start justify-between gap-4 px-5 pt-5">
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Perbaiki cepat</p>
                <h3 class="text-base font-semibold mt-0.5"><span id="qeCode" class="font-mono"></span></h3>
            </div>
            <button type="button" data-qe-close class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="px-5 py-4 space-y-4">
            <div id="qeIssues" class="hidden rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-900/60 px-3 py-2.5">
                <p class="text-xs font-semibold text-red-700 dark:text-red-400 mb-1">Yang perlu dicek</p>
                <ul id="qeIssueList" class="text-xs text-red-700/90 dark:text-red-300/90 list-disc pl-4 space-y-0.5"></ul>
            </div>

            <div>
                <label for="qeTitle" class="block mb-1.5 text-sm font-medium">Judul</label>
                <input type="text" id="qeTitle" name="title" maxlength="255" required
                       class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 focus:ring-amber-500 focus:border-amber-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <span class="block mb-1.5 text-sm font-medium">Tipe iklan</span>
                    <div class="grid grid-cols-2 p-1 rounded-lg bg-gray-100 dark:bg-gray-800">
                        <label class="qe-seg"><input type="radio" name="listing_type" value="dijual" class="sr-only"><span>Jual</span></label>
                        <label class="qe-seg"><input type="radio" name="listing_type" value="disewa" class="sr-only"><span>Sewa</span></label>
                    </div>
                </div>
                <div id="qeRentWrap">
                    <label for="qeRent" class="block mb-1.5 text-sm font-medium">Periode sewa</label>
                    <select id="qeRent" name="rent_period" class="w-full py-2 pl-3 pr-8 text-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 focus:ring-amber-500 focus:border-amber-500">
                        <option value="tahun">Per tahun</option>
                        <option value="bulan">Per bulan</option>
                        <option value="hari">Per hari</option>
                    </select>
                </div>
                <div id="qePriceTypeWrap">
                    <label for="qePriceType" class="block mb-1.5 text-sm font-medium">Jenis harga</label>
                    <select id="qePriceType" name="price_type" class="w-full py-2 pl-3 pr-8 text-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 focus:ring-amber-500 focus:border-amber-500">
                        <option value="total">Harga total</option>
                        <option value="per_m2">Per m²</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="qePriceValue" class="block mb-1.5 text-sm font-medium">Harga</label>
                <div class="flex">
                    <input type="text" id="qePriceValue" name="price_value" inputmode="decimal" autocomplete="off" placeholder="3,5"
                           class="flex-1 min-w-0 px-3 py-2 text-sm rounded-l-lg border border-r-0 border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 focus:ring-amber-500 focus:border-amber-500">
                    <select id="qePriceUnit" name="price_unit" class="py-2 pl-3 pr-8 text-sm font-medium rounded-r-lg border border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 focus:ring-amber-500 focus:border-amber-500">
                        <option>Ribu</option><option>Juta</option><option>Miliar</option><option>Triliun</option>
                    </select>
                </div>
                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">= <span id="qePricePreview" class="font-medium tabular-nums text-gray-700 dark:text-gray-200"></span></p>
            </div>

            <label id="qeDropWrap" class="hidden items-start gap-2 rounded-lg border border-green-200 dark:border-green-900/60 bg-green-50 dark:bg-green-900/15 p-3 text-sm cursor-pointer">
                <input type="checkbox" id="qeDrop" name="mark_price_drop" value="1" class="mt-0.5 rounded border-gray-300 text-green-600 focus:ring-green-500">
                <span>
                    <span class="font-medium text-green-800 dark:text-green-300">Tampilkan sebagai Turun Harga</span>
                    <span id="qeDropText" class="block text-xs text-gray-600 dark:text-gray-400 mt-0.5"></span>
                </span>
            </label>

            <p id="qeError" class="hidden text-sm text-red-600 dark:text-red-400"></p>
        </div>

        <div class="flex items-center justify-between gap-3 px-5 py-4 border-t border-gray-100 dark:border-gray-800">
            <a id="qeFullEdit" href="#" class="text-sm font-medium text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white">Edit lengkap &rarr;</a>
            <div class="flex items-center gap-2">
                <button type="button" data-qe-close class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">Batal</button>
                <button type="submit" id="qeSave" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 disabled:opacity-60 rounded-lg">Simpan</button>
            </div>
        </div>
    </form>
</dialog>

{{-- Notifikasi kecil --}}
<div id="ptToast" class="pointer-events-none fixed bottom-5 left-1/2 -translate-x-1/2 z-[60] opacity-0 translate-y-2 transition-all duration-300 px-4 py-2.5 rounded-lg bg-gray-900 dark:bg-white text-white dark:text-gray-900 text-sm font-medium shadow-lg"></div>

<style>
    .pt-chip.is-active { background: #fff; color: #111827; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
    .dark .pt-chip.is-active { background: #111827; color: #fff; }
    .pt-card.is-active { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,.15); }

    #qeDialog::backdrop { background: rgba(3, 7, 18, .55); backdrop-filter: blur(2px); }
    .qe-seg { display: block; cursor: pointer; }
    .qe-seg span { display: block; text-align: center; padding: .375rem 0; font-size: .875rem; font-weight: 500; border-radius: .375rem; color: #6b7280; transition: all .15s; }
    .qe-seg input:checked + span { background: #fff; color: #111827; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    .dark .qe-seg input:checked + span { background: #111827; color: #fff; }
    .qe-seg input:focus-visible + span { outline: 2px solid #f59e0b; outline-offset: 1px; }
    tr.ct-row.is-highlight > td { animation: pt-highlight 2.4s ease-out; }
    @keyframes pt-highlight { 0%, 40% { background: rgba(245, 158, 11, .18); } 100% { background: transparent; } }
    tr.ct-row.is-resolved > td { background: rgba(34, 197, 94, .10); transition: background .3s; }

    .ct-page-btn {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 2rem; height: 2rem; padding: 0 .5rem;
        border: 1px solid #e5e7eb; border-radius: .5rem;
        font-size: .75rem; font-weight: 500; color: #6b7280; background: #fff;
        cursor: pointer; transition: all .15s; user-select: none;
    }
    .ct-page-btn:hover:not(.active):not(.disabled) { background: #fffbeb; color: #d97706; border-color: #fcd34d; }
    .ct-page-btn.active { background: #f59e0b; color: #fff; border-color: #f59e0b; }
    .ct-page-btn.disabled { opacity: .4; cursor: default; pointer-events: none; }
    .dark .ct-page-btn { background: #111827; border-color: #374151; color: #9ca3af; }
    .dark .ct-page-btn:hover:not(.active):not(.disabled) { background: #1f2937; color: #fcd34d; }
    .dark .ct-page-btn.active { background: #f59e0b; color: #fff; border-color: #f59e0b; }

    /* Layar kecil: tiap baris tampil sebagai kartu */
    @media (max-width: 767px) {
        #ptTable thead { display: none; }
        #ptTable tr.ct-row {
            display: grid; grid-template-columns: minmax(0, 1fr) auto;
            gap: .75rem 1rem; padding: 1rem;
        }
        #ptTable tr.ct-row > td { padding: 0; }
        #ptTable .cell-prop { grid-column: 1 / -1; }
        #ptTable .cell-price { grid-column: 1; }
        #ptTable .cell-type { grid-column: 2; text-align: right; }
        #ptTable .cell-spec { grid-column: 1; }
        #ptTable .cell-status { grid-column: 2; display: flex; justify-content: flex-end; align-items: flex-start; }
        #ptTable .cell-actions { grid-column: 1 / -1; padding-top: .5rem; border-top: 1px dashed rgba(156,163,175,.3); }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var STORAGE_KEY = 'admin.properties.list';
    var DROP_DAYS   = {{ \App\Models\Property::PRICE_DROP_DAYS }};
    var highlightId = @json(session('highlight_property'));
    var csrf        = document.querySelector('meta[name="csrf-token"]').content;

    var body      = document.getElementById('ptBody');
    var searchEl  = document.getElementById('ptSearch');
    var sortEl    = document.getElementById('ptSort');
    var perPageEl = document.getElementById('ptPerPage');
    var infoEl    = document.getElementById('ptInfo');
    var pagEl     = document.getElementById('ptPagination');
    var emptyEl   = document.getElementById('ptEmpty');
    var bannerEl  = document.getElementById('ptCheckBanner');
    var toastEl   = document.getElementById('ptToast');

    // ── State daftar, diingat per tab browser (kembali dari edit = filter tetap) ──
    var state = { filter: 'semua', q: '', sort: 'newest', page: 1, perPage: 15 };
    try { Object.assign(state, JSON.parse(sessionStorage.getItem(STORAGE_KEY)) || {}); } catch (e) {}
    searchEl.value  = state.q;
    sortEl.value    = state.sort;
    perPageEl.value = String(state.perPage);

    var filtered = [];
    var sorters = {
        newest:     function (a, b) { return b.dataset.created - a.dataset.created; },
        oldest:     function (a, b) { return a.dataset.created - b.dataset.created; },
        price_desc: function (a, b) { return b.dataset.price - a.dataset.price; },
        price_asc:  function (a, b) { return a.dataset.price - b.dataset.price; },
        code:       function (a, b) { return a.dataset.code.localeCompare(b.dataset.code, 'id', { numeric: true }); }
    };

    function allRows() { return Array.from(body.querySelectorAll('.ct-row')); }

    function apply(keepPage) {
        var q = state.q.trim().toLowerCase();
        filtered = allRows().filter(function (r) {
            var tagOk = state.filter === 'semua' || (' ' + r.dataset.tags + ' ').indexOf(' ' + state.filter + ' ') !== -1;
            return tagOk && (q === '' || r.dataset.search.indexOf(q) !== -1);
        });
        filtered.sort(sorters[state.sort] || sorters.newest);
        filtered.forEach(function (r) { body.appendChild(r); });
        if (!keepPage) state.page = 1;
        render();
    }

    function pageSize() { return state.perPage < 0 ? Math.max(filtered.length, 1) : state.perPage; }

    function render() {
        var total = filtered.length;
        var pp    = pageSize();
        var pages = Math.max(1, Math.ceil(total / pp));
        if (state.page > pages) state.page = pages;
        var start = (state.page - 1) * pp;
        var end   = Math.min(start + pp, total);

        allRows().forEach(function (r) { r.style.display = 'none'; });
        for (var i = start; i < end; i++) filtered[i].style.display = '';

        emptyEl.classList.toggle('hidden', total !== 0);
        infoEl.textContent = total === 0 ? '0 properti' : (start + 1) + '–' + end + ' dari ' + total + ' properti';

        document.querySelectorAll('[data-filter]').forEach(function (b) {
            b.classList.toggle('is-active', b.dataset.filter === state.filter);
        });
        document.querySelectorAll('.pt-card[data-filter-card]').forEach(function (b) {
            b.classList.toggle('is-active', b.dataset.filterCard === state.filter && state.filter !== 'semua');
        });

        pagEl.innerHTML = '';
        if (pages > 1) {
            addBtn('‹', state.page - 1, state.page <= 1);
            for (var p = 1; p <= pages; p++) {
                if (pages > 7 && p > 2 && p < pages - 1 && Math.abs(p - state.page) > 1) {
                    if (p === 3 || p === pages - 2) addBtn('…', 0, true);
                    continue;
                }
                addBtn(p, p, false, p === state.page);
            }
            addBtn('›', state.page + 1, state.page >= pages);
        }

        try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) {}
    }

    function addBtn(label, target, disabled, active) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ct-page-btn' + (active ? ' active' : '') + (disabled ? ' disabled' : '');
        btn.textContent = label;
        if (!disabled) btn.addEventListener('click', function () {
            state.page = target;
            render();
            window.scrollTo({ top: body.closest('.rounded-xl').offsetTop - 80, behavior: 'smooth' });
        });
        pagEl.appendChild(btn);
    }

    function setFilter(key) { state.filter = key; apply(); }

    function highlight(row) {
        row.classList.remove('is-highlight');
        void row.offsetWidth; // ulangi animasi
        row.classList.add('is-highlight');
    }

    function toast(message) {
        toastEl.textContent = message;
        toastEl.classList.remove('opacity-0', 'translate-y-2');
        clearTimeout(toast.timer);
        toast.timer = setTimeout(function () { toastEl.classList.add('opacity-0', 'translate-y-2'); }, 3000);
    }

    document.querySelectorAll('[data-filter]').forEach(function (b) {
        b.addEventListener('click', function () { setFilter(b.dataset.filter); });
    });
    document.querySelectorAll('[data-filter-card]').forEach(function (b) {
        b.addEventListener('click', function () {
            var key = b.dataset.filterCard;
            setFilter(state.filter === key && key !== 'cek' ? 'semua' : key);
        });
    });
    searchEl.addEventListener('input', function () { state.q = this.value; apply(); });
    sortEl.addEventListener('change', function () { state.sort = this.value; apply(); });
    perPageEl.addEventListener('change', function () { state.perPage = parseInt(this.value, 10); state.page = 1; render(); });
    document.getElementById('ptReset').addEventListener('click', function () {
        state.filter = 'semua'; state.q = ''; searchEl.value = ''; apply();
    });

    apply(true);

    // Kembali dari halaman edit: buka halaman tempat baris itu berada & sorot
    if (highlightId) {
        var idx = filtered.findIndex(function (r) { return r.dataset.id === String(highlightId); });
        if (idx >= 0) {
            state.page = Math.floor(idx / pageSize()) + 1;
            render();
            var row = filtered[idx];
            row.scrollIntoView({ block: 'center' });
            highlight(row);
        } else if (state.filter !== 'semua') {
            toast('Properti yang diedit tidak lagi masuk filter ini.');
        }
    }

    // ── Perbaikan cepat ──────────────────────────────────────────────────────
    var UNITS = { Ribu: 1e3, Juta: 1e6, Miliar: 1e9, Triliun: 1e12 };
    var dialog = document.getElementById('qeDialog');
    var form   = document.getElementById('qeForm');
    var el = {
        code: document.getElementById('qeCode'),
        issues: document.getElementById('qeIssues'),
        issueList: document.getElementById('qeIssueList'),
        title: document.getElementById('qeTitle'),
        rentWrap: document.getElementById('qeRentWrap'),
        rent: document.getElementById('qeRent'),
        priceTypeWrap: document.getElementById('qePriceTypeWrap'),
        priceType: document.getElementById('qePriceType'),
        priceValue: document.getElementById('qePriceValue'),
        priceUnit: document.getElementById('qePriceUnit'),
        preview: document.getElementById('qePricePreview'),
        dropWrap: document.getElementById('qeDropWrap'),
        drop: document.getElementById('qeDrop'),
        dropText: document.getElementById('qeDropText'),
        error: document.getElementById('qeError'),
        save: document.getElementById('qeSave'),
        fullEdit: document.getElementById('qeFullEdit')
    };
    var currentRow = null;
    var data = null;

    function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

    function splitPrice(price) {
        var unit = price >= 1e12 ? 'Triliun' : price >= 1e9 ? 'Miliar' : price >= 1e6 ? 'Juta' : 'Ribu';
        var value = +(price / UNITS[unit]).toFixed(2);
        return [String(value).replace('.', ','), unit];
    }

    function typedPrice() {
        var v = parseFloat((el.priceValue.value || '').replace(',', '.'));
        return isNaN(v) ? 0 : v * UNITS[el.priceUnit.value];
    }

    function listingType() { return form.querySelector('input[name="listing_type"]:checked').value; }

    function refresh() {
        var listing = listingType();
        var hasPriceType = data.property_type === 'tanah' || data.property_type === 'ruko';
        el.rentWrap.classList.toggle('hidden', listing !== 'disewa');
        el.priceTypeWrap.classList.toggle('hidden', !hasPriceType);

        var price = typedPrice();
        el.preview.textContent = price > 0
            ? rupiah(price) + (listing === 'disewa' ? ' per ' + el.rent.value : (el.priceType.value === 'per_m2' && hasPriceType ? ' per m²' : ''))
            : '—';

        var comparable = listing === data.listing_type && (!hasPriceType || el.priceType.value === data.price_type);
        var dropped = comparable && price > 0 && price < data.price;
        el.dropWrap.classList.toggle('hidden', !dropped);
        el.dropWrap.classList.toggle('flex', dropped);
        if (!dropped) el.drop.checked = false;
        if (dropped) {
            var pct = Math.max(1, Math.round((1 - price / data.price) * 100));
            el.dropText.textContent = 'Dari ' + rupiah(data.price) + ', turun ' + pct + '%. Label tampil ' + DROP_DAYS
                + ' hari dan properti naik ke urutan terbaru. Biarkan tidak dicentang jika ini koreksi salah ketik.';
        }
    }

    function openQuick(row) {
        currentRow = row;
        data = JSON.parse(row.dataset.quick);

        el.code.textContent = data.code;
        el.title.value = data.title;
        form.querySelector('input[name="listing_type"][value="' + data.listing_type + '"]').checked = true;
        el.rent.value = data.rent_period || 'tahun';
        el.priceType.value = data.price_type || 'total';
        var split = splitPrice(data.price);
        el.priceValue.value = split[0];
        el.priceUnit.value = split[1];

        el.issueList.innerHTML = '';
        (data.issues || []).forEach(function (text) {
            var li = document.createElement('li');
            li.textContent = text;
            el.issueList.appendChild(li);
        });
        el.issues.classList.toggle('hidden', !(data.issues || []).length);

        el.fullEdit.href = row.querySelector('a[href*="/edit"]').href;
        el.error.classList.add('hidden');
        el.save.disabled = false;
        el.save.textContent = 'Simpan';
        refresh();
        // Listing yang ditandai biasanya salah ketik: centang turun harga tidak otomatis aktif
        el.drop.checked = !(data.issues || []).length && !el.dropWrap.classList.contains('hidden');

        dialog.showModal();
        el.priceValue.focus();
        el.priceValue.select();
    }

    body.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-quick-edit]');
        if (btn) openQuick(btn.closest('.ct-row'));
    });

    el.priceValue.addEventListener('input', function () {
        var v = this.value.replace(/[^0-9,]/g, '');
        var parts = v.split(',');
        if (parts.length > 2) v = parts[0] + ',' + parts.slice(1).join('');
        this.value = v;
        refresh();
    });
    [el.priceUnit, el.rent, el.priceType].forEach(function (x) { x.addEventListener('change', refresh); });
    form.querySelectorAll('input[name="listing_type"]').forEach(function (x) { x.addEventListener('change', refresh); });

    dialog.querySelectorAll('[data-qe-close]').forEach(function (b) {
        b.addEventListener('click', function () { dialog.close(); });
    });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        el.error.classList.add('hidden');
        el.save.disabled = true;
        el.save.textContent = 'Menyimpan…';

        var fd = new FormData(form);
        fd.append('_method', 'PATCH');

        fetch(data.url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd
        })
        .then(function (res) {
            return res.json().then(function (json) { return { ok: res.ok, status: res.status, json: json }; });
        })
        .then(function (r) {
            if (!r.ok) {
                var msg = r.json.errors
                    ? Object.values(r.json.errors).map(function (m) { return m[0]; }).join(' ')
                    : (r.status === 419 ? 'Sesi habis. Muat ulang halaman lalu coba lagi.' : 'Gagal menyimpan. Coba lagi.');
                throw new Error(msg);
            }

            var holder = document.createElement('tbody');
            holder.innerHTML = r.json.row.trim();
            var newRow = holder.querySelector('tr');
            currentRow.replaceWith(newRow);

            Object.keys(r.json.stats).forEach(function (key) {
                document.querySelectorAll('[data-stat="' + key + '"]').forEach(function (n) {
                    n.textContent = Number(r.json.stats[key]).toLocaleString('id-ID');
                });
            });
            bannerEl.classList.toggle('hidden', r.json.stats.cek === 0);
            bannerEl.classList.toggle('flex', r.json.stats.cek > 0);

            dialog.close();
            toast(r.json.message + (r.json.resolved && state.filter === 'cek' ? ' Sudah tidak perlu dicek.' : ''));

            if (r.json.resolved && state.filter === 'cek') {
                // Tampilkan sebentar sebagai "beres", lalu keluarkan dari daftar
                newRow.classList.add('is-resolved');
                setTimeout(function () { apply(true); }, 1400);
            } else {
                apply(true);
                highlight(newRow);
            }
        })
        .catch(function (err) {
            el.error.textContent = err.message;
            el.error.classList.remove('hidden');
            el.save.disabled = false;
            el.save.textContent = 'Simpan';
        });
    });
});
</script>

@endsection

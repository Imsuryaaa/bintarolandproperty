@extends('layouts.app')

@section('title', $metaTitle)
@section('meta_description', $metaDescription)

{{-- Sembunyikan WA button global — kita pakai sticky-wa-btn yang kontekstual --}}
@section('hide_global_wa', true)

@section('content')

{{-- ══════════════════════════════════════════════════════════
     HERO BANNER — SEO H1 + Breadcrumb
══════════════════════════════════════════════════════════ --}}
<section class="relative pt-[68px] overflow-hidden min-h-[400px] flex items-center">

    {{-- Background photo + dark overlay (works in both light & dark mode) --}}
    <div class="absolute inset-0">
        {{-- Background image --}}
        <img
            src="{{ asset('unsplash_image/Halaman_Semua_Properti/a.webp') }}"
            alt="Katalog Properti Bintaro"
            class="absolute inset-0 w-full h-full object-cover object-center"
            loading="eager"
            fetchpriority="high"
        />
        {{-- Dark overlay gradient for text readability --}}
        <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/60 to-black/30"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-black/20"></div>
        {{-- Brand color accent --}}
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(234,179,8,0.10)_0%,_transparent_60%)]"></div>
    </div>

    <div class="relative z-10 container-main py-12 lg:py-16">

        {{-- Breadcrumb (Structured data friendly) --}}
        <nav class="flex items-center gap-2 text-xs text-gray-400 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-400 transition-colors flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Beranda
            </a>
            <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span class="text-gray-400">Kategori</span>
            <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span class="text-gray-200 font-medium">{{ $category->name }}</span>
        </nav>

        <div class="max-w-3xl">
            <div class="flex items-center gap-2 mb-4">
                <span class="inline-block w-8 h-px bg-brand-400"></span>
                <p class="text-brand-300 text-xs font-semibold tracking-[0.18em] uppercase">
                    {{ $category->group_type === 'primary' ? 'Primary Bintaro Jaya' : ($category->group_type === 'secondary' ? 'Secondary Bintaro Jaya' : 'Diluar Bintaro') }}
                </p>
            </div>

            {{-- H1 — SEO Critical --}}
            <h1 class="font-serif text-4xl lg:text-5xl font-extrabold text-white leading-tight mb-4">
                Properti di
                <span class="bg-clip-text text-transparent bg-gradient-to-r from-brand-400 to-amber-400">
                    {{ $category->name }}
                </span>
            </h1>

            <p class="text-gray-300 text-base leading-relaxed mb-6 max-w-xl">
                Temukan pilihan properti terbaik di kawasan <strong class="text-white">{{ $category->name }}</strong>.
                <span class="text-brand-300 font-semibold">{{ number_format($totalCount) }} properti</span>
                tersedia — hubungi kami untuk info harga & promo terkini.
            </p>

            {{-- Quick CTA in hero --}}
            <a href="{{ $waUrl }}"
               target="_blank" rel="noopener noreferrer"
               id="hero-wa-btn"
               onclick="handleWaClick(event, '{{ addslashes($category->name) }}')"
               class="inline-flex items-center gap-2.5 px-6 py-3.5 bg-[#25D366] hover:bg-[#20ba5a] active:bg-[#1aa64f] text-white font-bold rounded-full shadow-lg hover:shadow-xl transition-all duration-200 hover:scale-105">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Tanya Harga & Stok
            </a>
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     BANNER PROMOSI — Copywriting Penawaran (dari DB / default)
══════════════════════════════════════════════════════════ --}}
@if($category->banner_headline)
<div class="bg-gradient-to-r from-brand-600 via-brand-500 to-amber-500 text-white">
    <div class="container-main py-4 px-4">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3">
                @if($category->banner_badge)
                    <span class="bg-white/20 backdrop-blur-sm text-white text-xs font-bold px-3 py-1 rounded-full border border-white/30 whitespace-nowrap animate-pulse">
                        {{ $category->banner_badge }}
                    </span>
                @endif
                <div>
                    <p class="font-bold text-base leading-tight">{{ $category->banner_headline }}</p>
                    @if($category->banner_subtext)
                        <p class="text-white/80 text-sm">{{ $category->banner_subtext }}</p>
                    @endif
                </div>
            </div>
            <a href="{{ $waUrl }}"
               target="_blank" rel="noopener noreferrer"
               onclick="handleWaClick(event, '{{ addslashes($category->name) }}_banner')"
               class="flex-shrink-0 bg-white text-brand-600 font-bold px-4 py-2 rounded-full text-sm hover:bg-brand-50 transition-colors whitespace-nowrap">
                Klaim Sekarang →
            </a>
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════
     FILTER / SORT BAR
══════════════════════════════════════════════════════════ --}}
<div class="sticky top-[68px] z-30 bg-white/95 dark:bg-charcoal-950/95 backdrop-blur-md border-b border-gray-200 dark:border-charcoal-800 shadow-sm">
    <div class="container-main py-3">
        <form action="{{ route('category.show', $category->slug) }}" method="GET"
              class="flex flex-wrap items-center gap-3">

            {{-- Sort --}}
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-charcoal-300">
                <label class="font-medium whitespace-nowrap">Urutkan:</label>
                <select name="sort" onchange="this.form.submit()"
                        class="field-select text-sm cursor-pointer py-1.5">
                    <option value="latest"     {{ $sort === 'latest'     ? 'selected' : '' }}>📅 Terbaru</option>
                    <option value="price_low"  {{ $sort === 'price_low'  ? 'selected' : '' }}>💰 Harga Terendah</option>
                    <option value="price_high" {{ $sort === 'price_high' ? 'selected' : '' }}>💎 Harga Tertinggi</option>
                </select>
            </div>

            {{-- Result count --}}
            <p class="text-sm text-gray-500 dark:text-charcoal-400 ml-auto">
                <span class="text-brand-600 dark:text-brand-400 font-semibold">{{ number_format($totalCount) }}</span> properti ditemukan
            </p>
        </form>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     PROPERTIES GRID — SSR (Googlebot readable)
══════════════════════════════════════════════════════════ --}}
<section class="py-10 lg:py-14 bg-white dark:bg-charcoal-950">
    <div class="container-main">

        @if($properties->count() > 0)
            <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-5">
                @foreach($properties as $property)
                    @include('components.property-card', ['property' => $property])
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="mt-10">
                {{ $properties->links('components.pagination') }}
            </div>

        @else
            <div class="text-center py-24 rounded-2xl border border-dashed border-gray-200 dark:border-charcoal-800">
                <div class="w-20 h-20 rounded-full bg-gray-100 dark:bg-charcoal-900 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-9 h-9 text-gray-300 dark:text-charcoal-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Belum ada properti untuk kategori ini</h3>
                <p class="text-gray-400 dark:text-charcoal-500 text-sm mb-6 max-w-sm mx-auto">
                    Hubungi kami — kami mungkin memiliki listing yang belum dipublikasikan.
                </p>
                <a href="{{ $waUrl }}"
                   target="_blank" rel="noopener noreferrer"
                   onclick="handleWaClick(event, '{{ addslashes($category->name) }}_empty')"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-[#25D366] hover:bg-[#20ba5a] text-white font-bold rounded-full transition-colors">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Tanya Ketersediaan
                </a>
            </div>
        @endif

    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     STICKY WA BUTTON — Konversi Utama
══════════════════════════════════════════════════════════ --}}
@include('components.sticky-wa-btn', [
    'waUrl'        => $waUrl,
    'waMessage'    => $waMessage,
    'categoryName' => $category->name,
])

@endsection

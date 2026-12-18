@extends('layouts.app')

@section('page_type', 'halaman_proyek')

@section('title', $metaTitle)
@section('meta_description', $metaDescription)
@if($heroPhoto)
    @section('og_image', $heroPhoto->url)
@endif

{{-- Sembunyikan WA button global — kita pakai sticky-wa-btn yang kontekstual --}}
@section('hide_global_wa', true)

@php
    $groupLabel   = \App\Models\Category::GROUP_LABELS[$category->group_type] ?? 'Kategori';
    $paragraphs   = $category->descriptionParagraphs();
    $accessPoints = $category->access_points ?? [];
    $facilities   = $category->facilities ?? [];
    $faqs         = $category->faqs ?? [];
    $hasAbout     = $paragraphs || $facilities || $accessPoints || $category->map_query;

    $facts = [];
    if ($saleStats->price_from) {
        $facts[] = ['label' => 'Harga mulai', 'value' => \App\Models\Property::shortPrice((float) $saleStats->price_from)];
    }
    if ($saleStats->unit_count > 0) {
        $facts[] = ['label' => 'Unit dijual', 'value' => $saleStats->unit_count];
    }
    if ($saleStats->land_min) {
        $facts[] = ['label' => 'Luas tanah', 'value' => $saleStats->land_min == $saleStats->land_max
            ? "{$saleStats->land_min} m²"
            : "{$saleStats->land_min}–{$saleStats->land_max} m²"];
    }
    if ($category->developer) {
        $facts[] = ['label' => 'Developer', 'value' => $category->developer];
    }
@endphp

@section('head')
{{-- Schema disusun sebagai array PHP: di Laravel 12 kata kunci context berawalan @ di template dibaca sebagai directive Blade --}}
@php
    $schemaBreadcrumb = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $category->name, 'item' => route('category.show', $category)],
        ],
    ];
    $schemaFaq = $faqs ? [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
        ], $faqs),
    ] : null;
@endphp
<script type="application/ld+json">{!! json_encode($schemaBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@if($schemaFaq)
<script type="application/ld+json">{!! json_encode($schemaFaq, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
@endsection

@section('content')

{{-- ══════════════════════════════════════════════════════════
     HERO — H1, ringkasan otomatis dari listing, CTA
══════════════════════════════════════════════════════════ --}}
<section class="relative pt-[68px] overflow-hidden min-h-[440px] flex items-center">
    <div class="absolute inset-0">
        <img src="{{ $heroPhoto?->url ?? asset('unsplash_image/Halaman_Semua_Properti/a.webp') }}"
             alt="{{ $category->name }}"
             class="absolute inset-0 w-full h-full object-cover object-center"
             loading="eager"
             fetchpriority="high">
        <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/65 to-black/30"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/20"></div>
    </div>

    <div class="relative z-10 container-main py-12 lg:py-16">

        <nav class="flex items-center gap-2 text-xs text-gray-400 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-400 transition-colors">Beranda</a>
            <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span>{{ $groupLabel }}</span>
            <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span class="text-gray-200 font-medium">{{ $category->name }}</span>
        </nav>

        <div class="max-w-3xl">
            <div class="flex items-center gap-2 mb-4">
                <span class="inline-block w-8 h-px bg-brand-400"></span>
                <p class="text-brand-300 text-xs font-semibold tracking-[0.18em] uppercase">{{ $groupLabel }}</p>
            </div>

            <h1 class="font-serif text-4xl lg:text-5xl font-extrabold text-white leading-tight mb-4">
                Properti di <span class="text-brand-400">{{ $category->name }}</span>
            </h1>

            <p class="text-gray-300 text-base leading-relaxed mb-7 max-w-xl">
                @if($category->tagline)
                    {{ $category->tagline }}
                @else
                    {{ number_format($totalCount) }} properti tersedia di {{ $category->name }}. Hubungi kami untuk info harga dan promo terkini.
                @endif
            </p>

            @if($facts)
                <dl class="flex flex-wrap gap-x-8 gap-y-4 mb-8">
                    @foreach($facts as $fact)
                        <div>
                            <dt class="text-xs text-gray-400">{{ $fact['label'] }}</dt>
                            <dd class="text-white font-semibold text-lg mt-0.5">{{ $fact['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ $waUrl }}"
                   target="_blank" rel="noopener noreferrer"
                   data-lead-source="proyek_hero"
                   class="inline-flex items-center gap-2.5 px-6 py-3.5 bg-[#25D366] hover:bg-[#20ba5a] active:bg-[#1aa64f] text-white font-bold rounded-full shadow-lg transition-all duration-200 hover:scale-105">
                    <x-icon-wa />
                    Tanya Harga & Stok
                </a>
                @if($totalCount > 0)
                    <a href="#unit" class="px-6 py-3.5 text-white/90 hover:text-white font-medium rounded-full border border-white/30 hover:border-white/60 transition-colors">
                        Lihat {{ $totalCount }} unit
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     STRIP PROMO — tampil hanya jika judul promo diisi di admin
══════════════════════════════════════════════════════════ --}}
@if($category->banner_headline)
<div class="bg-gradient-to-r from-brand-600 via-brand-500 to-amber-500 text-white">
    <div class="container-main py-4">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3">
                @if($category->banner_badge)
                    <span class="bg-white/20 text-white text-xs font-bold px-3 py-1 rounded-full border border-white/30 whitespace-nowrap">
                        {{ $category->banner_badge }}
                    </span>
                @endif
                <div>
                    <p class="font-bold text-base leading-tight">{{ $category->banner_headline }}</p>
                    @if($category->banner_subtext)
                        <p class="text-white/85 text-sm">{{ $category->banner_subtext }}</p>
                    @endif
                </div>
            </div>
            <a href="{{ $waUrl }}"
               target="_blank" rel="noopener noreferrer"
               data-lead-source="proyek_promo"
               class="flex-shrink-0 bg-white text-brand-700 font-bold px-4 py-2 rounded-full text-sm hover:bg-brand-50 transition-colors whitespace-nowrap">
                Tanyakan promo
            </a>
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════
     DAFTAR UNIT
══════════════════════════════════════════════════════════ --}}
<section id="unit" class="py-10 lg:py-14 bg-white dark:bg-charcoal-950 scroll-mt-20">
    <div class="container-main">

        <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
            <div>
                <p class="section-label mb-1.5">{{ number_format($totalCount) }} properti</p>
                <h2 class="text-2xl lg:text-3xl font-serif font-bold text-gray-900 dark:text-white">Unit di {{ $category->name }}</h2>
            </div>
            @if($totalCount > 1)
                <form action="{{ route('category.show', $category->slug) }}#unit" method="GET" class="flex items-center gap-2 text-sm text-gray-600 dark:text-charcoal-300">
                    <label for="sort" class="font-medium whitespace-nowrap">Urutkan</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="field-select text-sm py-1.5 w-auto">
                        <option value="latest"     @selected($sort === 'latest')>Terbaru</option>
                        <option value="price_low"  @selected($sort === 'price_low')>Harga terendah</option>
                        <option value="price_high" @selected($sort === 'price_high')>Harga tertinggi</option>
                    </select>
                </form>
            @endif
        </div>

        @if($properties->count() > 0)
            <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-5">
                @foreach($properties as $property)
                    @include('components.property-card', ['property' => $property])
                @endforeach
            </div>

            <div class="mt-10">
                {{ $properties->links('components.pagination') }}
            </div>
        @else
            <div class="text-center py-20 rounded-lg border border-dashed border-gray-200 dark:border-charcoal-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Belum ada listing yang dipublikasikan</h3>
                <p class="text-gray-500 dark:text-charcoal-400 text-sm mb-6 max-w-sm mx-auto">
                    Tanyakan langsung ke agen kami, mungkin ada unit yang belum kami tampilkan.
                </p>
                <a href="{{ $waUrl }}"
                   target="_blank" rel="noopener noreferrer"
                   data-lead-source="proyek_kosong"
                   class="btn-wa px-6 py-3">
                    <x-icon-wa />
                    Tanya Ketersediaan
                </a>
            </div>
        @endif
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     TENTANG PROYEK — deskripsi, fasilitas, akses, peta
══════════════════════════════════════════════════════════ --}}
@if($hasAbout)
<section class="py-12 lg:py-16 bg-gray-50 dark:bg-charcoal-900/50 border-t border-gray-200 dark:border-charcoal-800">
    <div class="container-main grid grid-cols-1 lg:grid-cols-3 gap-10 lg:gap-12">

        <div class="lg:col-span-2">
            <h2 class="text-2xl lg:text-3xl font-serif font-bold text-gray-900 dark:text-white mb-5">Tentang {{ $category->name }}</h2>

            @if($paragraphs)
                <div class="space-y-4 text-gray-700 dark:text-charcoal-200 leading-relaxed">
                    @foreach($paragraphs as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>
            @endif

            @if($facilities)
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mt-10 mb-4">Fasilitas</h3>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5">
                    @foreach($facilities as $facility)
                        <li class="flex items-start gap-2.5 text-sm text-gray-700 dark:text-charcoal-200">
                            <svg class="w-4 h-4 mt-0.5 text-brand-500 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            {{ $facility }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if($accessPoints || $category->map_query)
            <aside class="lg:col-span-1">
                <div class="bg-white dark:bg-charcoal-900 border border-gray-200 dark:border-charcoal-800 rounded-lg overflow-hidden">
                    <div class="p-5">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mb-3">Lokasi & akses</h3>
                        @if($accessPoints)
                            <ul class="divide-y divide-gray-100 dark:divide-charcoal-800 text-sm">
                                @foreach($accessPoints as $point)
                                    <li class="flex items-baseline justify-between gap-4 py-2.5">
                                        <span class="text-gray-700 dark:text-charcoal-200">{{ $point['place'] }}</span>
                                        @if($point['time'])
                                            <span class="font-medium text-gray-900 dark:text-white whitespace-nowrap">{{ $point['time'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    @if($category->map_query)
                        <iframe src="https://www.google.com/maps?q={{ urlencode($category->map_query) }}&output=embed"
                                title="Peta lokasi {{ $category->name }}"
                                class="w-full h-64 border-0 border-t border-gray-100 dark:border-charcoal-800"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"></iframe>
                    @endif
                </div>
            </aside>
        @endif
    </div>
</section>
@endif

{{-- ══════════════════════════════════════════════════════════
     FAQ
══════════════════════════════════════════════════════════ --}}
@if($faqs)
<section class="py-12 lg:py-16 bg-white dark:bg-charcoal-950 border-t border-gray-200 dark:border-charcoal-800">
    <div class="container-main max-w-3xl">
        <h2 class="text-2xl lg:text-3xl font-serif font-bold text-gray-900 dark:text-white mb-6">Pertanyaan seputar {{ $category->name }}</h2>
        <div class="divide-y divide-gray-200 dark:divide-charcoal-800 border-y border-gray-200 dark:border-charcoal-800">
            @foreach($faqs as $faq)
                <details class="group py-4" @if($loop->first) open @endif>
                    <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-semibold text-gray-900 dark:text-white [&::-webkit-details-marker]:hidden">
                        {{ $faq['question'] }}
                        <svg class="w-5 h-5 flex-shrink-0 text-gray-400 transition-transform duration-200 group-open:rotate-45" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
                    </summary>
                    <p class="mt-3 text-sm text-gray-600 dark:text-charcoal-300 leading-relaxed">{!! nl2br(e($faq['answer'])) !!}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ══════════════════════════════════════════════════════════
     ARTIKEL TERKAIT
══════════════════════════════════════════════════════════ --}}
@if($articles->isNotEmpty())
<section class="py-12 lg:py-16 bg-gray-50 dark:bg-charcoal-900/50 border-t border-gray-200 dark:border-charcoal-800">
    <div class="container-main">
        <h2 class="text-2xl lg:text-3xl font-serif font-bold text-gray-900 dark:text-white mb-6">Artikel tentang {{ $category->name }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($articles as $article)
                <x-article-card :article="$article" />
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ══════════════════════════════════════════════════════════
     CTA PENUTUP
══════════════════════════════════════════════════════════ --}}
<section class="py-14 bg-charcoal-950 text-center">
    <div class="container-main max-w-2xl">
        <h2 class="font-serif text-2xl lg:text-3xl font-bold text-white mb-3">Tertarik dengan {{ $category->name }}?</h2>
        <p class="text-gray-400 text-sm leading-relaxed mb-7">
            Kami bantu cek ketersediaan unit, harga terbaru, dan atur jadwal survey.
        </p>
        <a href="{{ $waUrl }}"
           target="_blank" rel="noopener noreferrer"
           data-lead-source="proyek_cta_bawah"
           class="btn-wa px-8 py-3 text-base">
            <x-icon-wa />
            Chat via WhatsApp
        </a>
    </div>
</section>

@include('components.sticky-wa-btn', [
    'waUrl'        => $waUrl,
    'waMessage'    => $waMessage,
    'categoryName' => $category->name,
])

@endsection

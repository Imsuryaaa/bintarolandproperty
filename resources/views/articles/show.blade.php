@extends('layouts.app')

@section('page_type', 'artikel')

@section('title', $article->effective_meta_title)
@section('meta_description', $article->effective_meta_description)

@section('og_type', 'article')
@if($article->cover_url)
    @section('og_image', $article->cover_url)
@endif

@section('head')
    <meta property="article:published_time" content="{{ $article->published_at->toAtomString() }}">

    {{-- Schema disusun sebagai array PHP: di Laravel 12 kata kunci context berawalan @ di template dibaca sebagai directive Blade --}}
    @php
        $schemaArticle = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $article->title,
            'description' => $article->effective_meta_description,
            'image' => $article->cover_url,
            'datePublished' => $article->published_at->toAtomString(),
            'dateModified' => $article->updated_at->toAtomString(),
            'author' => $article->author
                ? ['@type' => 'Person', 'name' => $article->author->name]
                : ['@type' => 'Organization', 'name' => 'Bintaro Land Property'],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Bintaro Land Property',
                'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo.jpg')],
            ],
            'mainEntityOfPage' => route('articles.show', $article),
        ]);
        $schemaBreadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => route('articles.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => route('articles.show', $article)],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schemaArticle, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($schemaBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection

@section('content')

<article class="pt-[68px] bg-white dark:bg-charcoal-950">

    {{-- ── Judul ───────────────────────────────────── --}}
    <header class="container-main max-w-3xl pt-10 lg:pt-14 pb-8">
        <nav class="flex items-center gap-2 text-xs text-gray-500 dark:text-charcoal-400 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-600 dark:hover:text-brand-400 transition-colors">Beranda</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('articles.index') }}" class="hover:text-brand-600 dark:hover:text-brand-400 transition-colors">Artikel</a>
        </nav>

        <h1 class="font-serif text-3xl sm:text-4xl lg:text-[2.75rem] font-bold leading-tight text-gray-900 dark:text-white mb-5">
            {{ $article->title }}
        </h1>

        <p class="text-sm text-gray-500 dark:text-charcoal-400">
            @if($article->author)
                <span class="text-gray-700 dark:text-charcoal-200 font-medium">{{ $article->author->name }}</span>
                <span class="mx-1.5">·</span>
            @endif
            <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at_local->translatedFormat('j F Y') }}</time>
            <span class="mx-1.5">·</span>{{ $article->reading_minutes }} menit baca
        </p>
    </header>

    @if($article->cover_url)
        <div class="container-main max-w-4xl mb-10">
            <img src="{{ $article->cover_url }}" alt="{{ $article->title }}"
                 class="w-full aspect-[16/9] object-cover rounded-lg" fetchpriority="high">
        </div>
    @endif

    {{-- ── Isi ─────────────────────────────────────── --}}
    <div class="container-main max-w-3xl pb-12">
        <div class="article-body">
            {!! $article->body !!}
        </div>

        {{-- Proyek yang dibahas --}}
        @if($projects->isNotEmpty())
            <aside class="mt-12 border border-gray-200 dark:border-charcoal-800 rounded-lg overflow-hidden">
                <h2 class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-charcoal-400 bg-gray-50 dark:bg-charcoal-900 border-b border-gray-200 dark:border-charcoal-800">
                    Proyek yang dibahas
                </h2>
                <ul class="divide-y divide-gray-100 dark:divide-charcoal-800">
                    @foreach($projects as $project)
                        <li>
                            <a href="{{ route('category.show', $project->category) }}"
                               class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-gray-50 dark:hover:bg-charcoal-900 transition-colors group">
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-400">{{ $project->category->name }}</p>
                                    @if($project->price_from)
                                        <p class="text-sm text-gray-500 dark:text-charcoal-400 mt-0.5">
                                            Mulai {{ \App\Models\Property::shortPrice($project->price_from) }} · {{ $project->unit_count }} unit dijual
                                        </p>
                                    @endif
                                </div>
                                <svg class="w-5 h-5 text-gray-400 group-hover:text-brand-500 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif

        {{-- CTA --}}
        <div class="mt-8 rounded-lg bg-charcoal-950 dark:bg-charcoal-900 px-6 py-7 sm:flex sm:items-center sm:justify-between gap-6">
            <div class="mb-5 sm:mb-0">
                <p class="font-serif text-xl font-bold text-white">
                    {{ $firstProject ? "Tertarik dengan {$firstProject->name}?" : 'Sedang mencari rumah di Bintaro?' }}
                </p>
                <p class="text-sm text-gray-400 mt-1">Tanyakan stok, harga terbaru, atau jadwal survey ke agen kami.</p>
            </div>
            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
               data-lead-source="artikel_cta"
               class="btn-wa px-6 py-3 flex-shrink-0">
                <x-icon-wa />
                Chat via WhatsApp
            </a>
        </div>
    </div>
</article>

{{-- ── Unit dari proyek yang dibahas ───────────────── --}}
@if($properties->isNotEmpty())
<section class="py-12 bg-gray-50 dark:bg-charcoal-900/50 border-t border-gray-200 dark:border-charcoal-800">
    <div class="container-main">
        <div class="flex items-end justify-between gap-4 mb-6">
            <h2 class="text-xl lg:text-2xl font-serif font-bold text-gray-900 dark:text-white">Unit yang tersedia</h2>
            @if($firstProject)
                <a href="{{ route('category.show', $firstProject) }}" class="text-sm text-brand-600 dark:text-brand-400 hover:underline whitespace-nowrap">Lihat semua</a>
            @endif
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            @foreach($properties as $property)
                @include('components.property-card', ['property' => $property])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ── Artikel lainnya ─────────────────────────────── --}}
@if($related->isNotEmpty())
<section class="py-12 bg-white dark:bg-charcoal-950 border-t border-gray-200 dark:border-charcoal-800">
    <div class="container-main">
        <h2 class="text-xl lg:text-2xl font-serif font-bold text-gray-900 dark:text-white mb-6">Artikel lainnya</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($related as $item)
                <x-article-card :article="$item" />
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection

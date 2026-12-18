@extends('layouts.app')

@section('page_type', 'daftar_artikel')

@section('title', 'Artikel & Panduan Properti Bintaro | Bintaro Land Property')
@section('meta_description', 'Panduan harga, perbandingan cluster, akses lokasi, dan tips membeli rumah di Bintaro Jaya dan sekitarnya dari tim Bintaro Land Property.')

@section('content')

<section class="pt-[68px] bg-gray-50 dark:bg-charcoal-900/50 border-b border-gray-200 dark:border-charcoal-800">
    <div class="container-main py-12 lg:py-16">
        <nav class="flex items-center gap-2 text-xs text-gray-500 dark:text-charcoal-400 mb-5" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-600 dark:hover:text-brand-400 transition-colors">Beranda</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <span class="text-gray-700 dark:text-charcoal-200 font-medium">Artikel</span>
        </nav>
        <h1 class="font-serif text-3xl lg:text-4xl font-bold text-gray-900 dark:text-white mb-3">Artikel & Panduan Properti</h1>
        <p class="text-gray-600 dark:text-charcoal-300 max-w-2xl leading-relaxed">
            Harga, perbandingan cluster, akses lokasi, dan hal-hal yang perlu diketahui sebelum membeli rumah di Bintaro dan sekitarnya.
        </p>
    </div>
</section>

<section class="py-10 lg:py-14 bg-white dark:bg-charcoal-950">
    <div class="container-main">
        @if($articles->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($articles as $article)
                    <x-article-card :article="$article" />
                @endforeach
            </div>

            <div class="mt-10">
                {{ $articles->links('components.pagination') }}
            </div>
        @else
            <p class="text-center text-gray-500 dark:text-charcoal-400 py-20">Belum ada artikel yang diterbitkan.</p>
        @endif
    </div>
</section>

@endsection

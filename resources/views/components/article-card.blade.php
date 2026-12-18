@props(['article'])

<article class="group flex flex-col bg-white dark:bg-charcoal-900 border border-gray-200 dark:border-charcoal-800 rounded-lg overflow-hidden hover:shadow-card-hover transition-shadow duration-300">
    <a href="{{ route('articles.show', $article) }}" class="block aspect-[16/9] bg-gray-100 dark:bg-charcoal-800 overflow-hidden">
        @if($article->cover_url)
            <img src="{{ $article->cover_url }}" alt="{{ $article->title }}" loading="lazy" decoding="async"
                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
        @endif
    </a>
    <div class="flex flex-col flex-1 p-5">
        <p class="text-xs text-gray-500 dark:text-charcoal-400 mb-2">
            <time datetime="{{ $article->published_at?->toAtomString() }}">{{ $article->published_at_local?->translatedFormat('j F Y') }}</time>
            <span class="mx-1.5">·</span>{{ $article->reading_minutes }} menit baca
        </p>
        <h3 class="font-serif text-lg font-bold leading-snug text-gray-900 dark:text-white mb-2">
            <a href="{{ route('articles.show', $article) }}" class="hover:text-brand-600 dark:hover:text-brand-400 transition-colors">{{ $article->title }}</a>
        </h3>
        <p class="text-sm text-gray-600 dark:text-charcoal-300 leading-relaxed line-clamp-3">{{ $article->summary }}</p>
    </div>
</article>

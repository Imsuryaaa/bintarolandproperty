<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

    {{-- ── Halaman Statis ──────────────────────────────── --}}

    <url>
        <loc>{{ url('/') }}</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>

    <url>
        <loc>{{ url('/tentang-kami') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>

    <url>
        <loc>{{ url('/simulasi-kpr') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>

    <url>
        <loc>{{ url('/properti') }}</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    <url>
        <loc>{{ url('/hotsale') }}</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    {{-- ── Halaman Area ─────────────────────────────────── --}}

    @foreach(['rumah-primary-bintaro-jaya', 'rumah-bintaro', 'rumah-diluar-bintaro'] as $area)
    <url>
        <loc>{{ route('area.show', $area) }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

    {{-- ── Katalog Tematik (Google Ads Landing Pages) ─────── --}}
    {{-- Priority 0.95 — halaman utama untuk konversi Google Ads --}}

    @foreach($temas as $tema)
    <url>
        <loc>{{ url('/katalog/' . $tema) }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.95</priority>
    </url>
    @endforeach

    {{-- ── Halaman Kategori Per Kluster ────────────────────── --}}
    {{-- Priority 0.85 — landing page per kluster properti --}}

    @foreach($categories as $category)
    <url>
        <loc>{{ url('/kategori/' . $category->slug) }}</loc>
        <lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.85</priority>
    </url>
    @endforeach

    {{-- ── Artikel ─────────────────────────────────────── --}}

    @if($articles->isNotEmpty())
    <url>
        <loc>{{ route('articles.index') }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    @endif

    @foreach($articles as $article)
    <url>
        <loc>{{ route('articles.show', $article->slug) }}</loc>
        <lastmod>{{ $article->updated_at->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach

    {{-- ── Halaman Properti Dinamis ─────────────────────── --}}

    @foreach($properties as $property)
    <url>
        <loc>{{ url('/properti/' . $property->slug) }}</loc>
        <lastmod>{{ $property->updated_at->toAtomString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

</urlset>


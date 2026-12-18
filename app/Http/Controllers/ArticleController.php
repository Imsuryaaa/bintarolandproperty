<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Property;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::published()
            ->latest('published_at')
            ->paginate(9);

        return view('articles.index', compact('articles'));
    }

    public function show(Article $article): View
    {
        abort_unless($article->isPublished(), 404);

        $article->load(['author:id,name', 'categories']);
        $categoryIds = $article->categories->pluck('id');

        // Ringkasan tiap proyek yang dibahas: harga mulai & jumlah unit dijual
        $projects = $article->categories->map(function ($category) {
            $stats = Property::byCategory($category->slug)
                ->where('listing_type', 'dijual')
                ->selectRaw("COUNT(*) as unit_count,
                    MIN(CASE WHEN price_type = 'total' AND price > 0 THEN price END) as price_from")
                ->first();

            return (object) [
                'category'   => $category,
                'unit_count' => (int) $stats->unit_count,
                'price_from' => $stats->price_from ? (float) $stats->price_from : null,
            ];
        });

        $properties = $categoryIds->isEmpty()
            ? collect()
            : Property::whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
                ->with(['categories', 'photos'])
                ->newestFirst()
                ->take(4)
                ->get();

        // Artikel lain yang membahas proyek yang sama, dilengkapi artikel terbaru
        $related = Article::published()
            ->where('id', '!=', $article->id)
            ->when($categoryIds->isNotEmpty(), fn ($q) => $q->orderByRaw(
                'EXISTS (SELECT 1 FROM article_category ac WHERE ac.article_id = articles.id AND ac.category_id IN ('
                    . implode(',', array_fill(0, $categoryIds->count(), '?')) . ')) DESC',
                $categoryIds->all()
            ))
            ->latest('published_at')
            ->take(3)
            ->get();

        // CTA & "lihat semua" hanya menyebut proyek bila artikel fokus ke satu proyek
        $firstProject = $article->categories->count() === 1 ? $article->categories->first() : null;
        $waMessage = $firstProject
            ? "Halo Bintaro Land Property, saya baru membaca artikel \"{$article->title}\" dan ingin tanya soal {$firstProject->name}."
            : "Halo Bintaro Land Property, saya baru membaca artikel \"{$article->title}\" dan ingin konsultasi properti.";
        $waUrl = 'https://wa.me/' . env('WHATSAPP_NUMBER', '6281234567890') . '?text=' . urlencode($waMessage);

        return view('articles.show', compact('article', 'projects', 'properties', 'related', 'waUrl', 'firstProject'));
    }
}

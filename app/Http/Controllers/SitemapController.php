<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Property;
use App\Models\Category;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        // Semua properti (slug + updated_at)
        $properties = Property::select('slug', 'updated_at')
            ->orderByDesc('updated_at')
            ->get();

        // Semua kategori untuk landing page per kluster
        $categories = Category::select('slug', 'updated_at')
            ->whereNotNull('parent_id') // Sub-categories only (not parent groups)
            ->orderBy('name')
            ->get();

        // Halaman katalog tematik (static list dari KatalogController)
        $temas = array_keys(KatalogController::getThemes());

        $articles = Article::published()
            ->select('slug', 'updated_at')
            ->latest('published_at')
            ->get();

        $content = view('sitemap', compact('properties', 'categories', 'temas', 'articles'))->render();

        return response($content, 200)
            ->header('Content-Type', 'application/xml');
    }
}


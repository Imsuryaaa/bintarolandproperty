<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Support\ArticleHtml;
use App\Support\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArticleAdminController extends Controller
{
    private const COVER_DIR   = 'images/articles/covers';
    private const CONTENT_DIR = 'images/articles/content';

    public function index()
    {
        $articles = Article::with(['categories:id,name', 'author:id,name'])
            ->orderByRaw('published_at IS NULL DESC')
            ->latest('published_at')
            ->latest('updated_at')
            ->paginate(20);

        return view('admin.articles.index', compact('articles'));
    }

    public function create()
    {
        return view('admin.articles.form', [
            'article'            => new Article(['status' => Article::STATUS_DRAFT]),
            'categoryGroups'     => $this->categoryGroups(),
            'selectedCategories' => [],
        ]);
    }

    public function store(Request $request)
    {
        $article = new Article();
        $this->save($request, $article);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', $article->status === Article::STATUS_PUBLISHED
                ? 'Artikel diterbitkan.'
                : 'Draf artikel disimpan.');
    }

    public function edit(Article $article)
    {
        return view('admin.articles.form', [
            'article'            => $article,
            'categoryGroups'     => $this->categoryGroups(),
            'selectedCategories' => $article->categories()->pluck('categories.id')->all(),
        ]);
    }

    public function update(Request $request, Article $article)
    {
        $this->save($request, $article);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'Artikel disimpan.');
    }

    public function destroy(Article $article)
    {
        $this->deleteCover($article);
        $article->delete();
        Cache::forget('site.has_articles');

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Artikel dihapus.');
    }

    /**
     * Upload gambar dari editor (Trix). Mengembalikan URL publik gambar.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $filename = ImageUploader::storeAsWebp($request->file('file'), public_path(self::CONTENT_DIR), 1200);

        // Path relatif agar isi artikel tetap valid jika domain berubah
        return response()->json(['url' => '/' . self::CONTENT_DIR . '/' . $filename]);
    }

    /* ─── Helpers ─────────────────────────────────────────────── */

    private function save(Request $request, Article $article): void
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:200',
            'slug'             => ['nullable', 'string', 'max:200', 'alpha_dash'],
            'excerpt'          => 'nullable|string|max:300',
            'body'             => 'required|string',
            'cover'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'remove_cover'     => 'nullable|boolean',
            'meta_title'       => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:300',
            'status'           => ['required', Rule::in([Article::STATUS_DRAFT, Article::STATUS_PUBLISHED])],
            'published_at'     => 'nullable|date',
            'categories'       => 'nullable|array',
            'categories.*'     => 'integer|exists:categories,id',
        ], [
            'body.required' => 'Isi artikel masih kosong.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, dan tanda hubung.',
        ]);

        $body = ArticleHtml::clean($validated['body']);
        if (Article::plainText($body) === '') {
            throw ValidationException::withMessages(['body' => 'Isi artikel masih kosong.']);
        }

        $article->fill([
            'title'            => $validated['title'],
            'slug'             => $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title'], $article->id),
            'excerpt'          => $validated['excerpt'] ?? null,
            'body'             => $body,
            'meta_title'       => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'status'           => $validated['status'],
            // Input form dalam WIB, disimpan dalam zona waktu aplikasi
            'published_at'     => isset($validated['published_at'])
                ? Carbon::parse($validated['published_at'], Article::LOCAL_TIMEZONE)->timezone(config('app.timezone'))
                : null,
        ]);

        // Terbit tanpa tanggal → terbit sekarang
        if ($article->status === Article::STATUS_PUBLISHED && ! $article->published_at) {
            $article->published_at = now();
        }

        if (! $article->exists) {
            $article->admin_id = session('admin_id');
        }

        if ($request->boolean('remove_cover')) {
            $this->deleteCover($article);
            $article->cover_image = null;
        }

        if ($request->hasFile('cover')) {
            $this->deleteCover($article);
            $filename = ImageUploader::storeAsWebp($request->file('cover'), public_path(self::COVER_DIR), 1600);
            $article->cover_image = 'covers/' . $filename;
        }

        $article->save();
        $article->categories()->sync($validated['categories'] ?? []);

        Cache::forget('site.has_articles');
    }

    private function deleteCover(Article $article): void
    {
        if ($article->cover_image) {
            File::delete(public_path('images/articles/' . $article->cover_image));
        }
    }

    private function uniqueSlug(string $source, ?int $ignoreId): string
    {
        $base = Str::slug($source) ?: 'artikel';
        $slug = $base;
        $i = 2;

        while (Article::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function categoryGroups()
    {
        return Category::whereNotNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'name', 'group_type'])
            ->groupBy('group_type');
    }
}

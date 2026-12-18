<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

/**
 * Kelola konten halaman proyek / area (/kategori/{slug}).
 */
class ProjectPageController extends Controller
{
    public function index()
    {
        // Proyek dengan listing terbanyak di atas: paling bernilai untuk diisi lebih dulu
        $pages = Category::whereNotNull('parent_id')
            ->withCount('properties')
            ->orderByDesc('properties_count')
            ->orderBy('name')
            ->get();

        $completeness = $pages->mapWithKeys(fn ($c) => [$c->id => $c->contentCompleteness()]);

        $summary = [
            'total'    => $pages->count(),
            'lengkap'  => $completeness->where('status', 'lengkap')->count(),
            'sebagian' => $completeness->where('status', 'sebagian')->count(),
            'kosong'   => $completeness->where('status', 'kosong')->count(),
            'percent'  => $pages->isEmpty() ? 0 : (int) round(
                $completeness->sum('filled') / max(1, $completeness->sum('total')) * 100
            ),
        ];

        return view('admin.project-pages.index', [
            'groups'       => $pages->groupBy('group_type'),
            'groupLabels'  => Category::GROUP_LABELS,
            'completeness' => $completeness,
            'summary'      => $summary,
        ]);
    }

    public function edit(Category $category)
    {
        return view('admin.project-pages.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'meta_title'             => 'nullable|string|max:120',
            'meta_description'       => 'nullable|string|max:300',
            'tagline'                => 'nullable|string|max:200',
            'developer'              => 'nullable|string|max:120',
            'description'            => 'nullable|string|max:10000',
            'banner_badge'           => 'nullable|string|max:40',
            'banner_headline'        => 'nullable|string|max:120',
            'banner_subtext'         => 'nullable|string|max:200',
            'wa_message_template'    => 'nullable|string|max:500',
            'map_query'              => 'nullable|string|max:200',
            'access_points'          => 'nullable|array|max:20',
            'access_points.*.place'  => 'nullable|string|max:100',
            'access_points.*.time'   => 'nullable|string|max:50',
            'facilities'             => 'nullable|array|max:30',
            'facilities.*'           => 'nullable|string|max:100',
            'faqs'                   => 'nullable|array|max:20',
            'faqs.*.question'        => 'nullable|string|max:200',
            'faqs.*.answer'          => 'nullable|string|max:1500',
        ]);

        // Baris kosong dari form dibuang; daftar kosong disimpan sebagai null.
        $validated['access_points'] = $this->cleanRows($validated['access_points'] ?? [], ['place', 'time'], 'place');
        $validated['faqs']          = $this->cleanRows($validated['faqs'] ?? [], ['question', 'answer'], 'question', 'answer');

        $facilities = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $validated['facilities'] ?? []
        )));
        $validated['facilities'] = $facilities ?: null;

        $category->update($validated);

        return redirect()
            ->route('admin.project-pages.edit', $category)
            ->with('success', "Halaman {$category->name} berhasil disimpan.");
    }

    /**
     * Rapikan baris repeater: trim tiap kolom, buang baris yang kolom wajibnya kosong.
     */
    private function cleanRows(array $rows, array $keys, string ...$required): ?array
    {
        $clean = [];

        foreach ($rows as $row) {
            $item = [];
            foreach ($keys as $key) {
                $item[$key] = trim((string) ($row[$key] ?? ''));
            }

            foreach ($required as $key) {
                if ($item[$key] === '') {
                    continue 2;
                }
            }

            $clean[] = $item;
        }

        return $clean ?: null;
    }
}

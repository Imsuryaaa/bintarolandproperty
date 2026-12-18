<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Condition;
use App\Models\Property;
use App\Models\PropertyPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use App\Support\ImageUploader;

class PropertyAdminController extends Controller
{
    public function index(Request $request)
    {
        $properties = Property::with(['categories', 'photos'])->latest()->get();
        $issues = $properties->mapWithKeys(fn ($p) => [$p->id => $p->dataIssues()]);
        $stats = $this->listStats($properties, $issues);

        return view('admin.properties.index', compact('properties', 'issues', 'stats'));
    }

    /**
     * Perbaikan cepat dari daftar properti (tanpa reload): judul, tipe iklan, harga.
     * Mengembalikan baris yang sudah dirender ulang + statistik terbaru.
     */
    public function quickUpdate(Request $request, Property $property): JsonResponse
    {
        $request->merge(['price' => $this->parsePrice($request->price_value, $request->price_unit)]);

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'listing_type'     => 'required|string|in:dijual,disewa',
            'rent_period'      => 'nullable|string|in:tahun,bulan,hari',
            'price_type'       => 'nullable|string|in:total,per_m2',
            'price_value'      => 'required',
            'price_unit'       => 'required|string|in:Ribu,Juta,Miliar,Triliun',
            'price'            => 'required|numeric|min:1',
            'mark_price_drop'  => 'nullable|boolean',
        ], [
            'price.min' => 'Harga belum diisi.',
        ]);

        $listingType = $validated['listing_type'];
        $priceType   = in_array($property->property_type, ['tanah', 'ruko']) ? ($validated['price_type'] ?? 'total') : 'total';

        $this->applyPriceRules($request, $property, $listingType, $priceType, (float) $validated['price']);

        $property->fill([
            'title'        => $validated['title'],
            'slug'         => $property->title !== $validated['title']
                ? $this->generateUniqueSlug($validated['title'], $property->id)
                : $property->slug,
            'listing_type' => $listingType,
            'rent_period'  => $listingType === 'disewa' ? ($validated['rent_period'] ?? 'tahun') : null,
            'price_type'   => $priceType,
            'price'        => $validated['price'],
        ])->save();

        $property->load(['categories', 'photos']);
        $all = Property::with('photos')->get();

        return response()->json([
            'message' => $property->wasChanged('price_dropped_at') && $property->price_dropped_at
                ? "{$property->property_code} disimpan dan tampil sebagai Turun Harga."
                : "{$property->property_code} disimpan.",
            'resolved' => $property->dataIssues() === [],
            'row'      => view('admin.properties._row', ['property' => $property])->render(),
            'stats'    => $this->listStats($all, $all->mapWithKeys(fn ($p) => [$p->id => $p->dataIssues()])),
        ]);
    }

    /**
     * Angka ringkasan untuk kartu & filter di daftar properti.
     */
    private function listStats($properties, $issues): array
    {
        return [
            'total'     => $properties->count(),
            'new_month' => $properties->where('created_at', '>=', now()->subDays(30))->count(),
            'dijual'    => $properties->where('listing_type', '!=', 'disewa')->count(),
            'disewa'    => $properties->where('listing_type', 'disewa')->count(),
            'hotsale'   => $properties->where('is_featured', true)->count(),
            'turun'     => $properties->filter(fn ($p) => $p->has_recent_price_drop)->count(),
            'cek'       => $issues->filter()->count(),
        ];
    }

    /**
     * Ubah input "7,5" + "Miliar" menjadi angka rupiah.
     */
    private function parsePrice($value, $unit): float
    {
        $multiplier = match ($unit) {
            'Ribu'    => 1_000,
            'Juta'    => 1_000_000,
            'Miliar'  => 1_000_000_000,
            'Triliun' => 1_000_000_000_000,
            default   => 1,
        };

        return (float) str_replace(',', '.', (string) $value) * $multiplier;
    }

    /**
     * Turun harga: hanya dicatat jika harga sebanding (jenis listing & jenis harga sama)
     * dan admin mencentang "Tampilkan sebagai Turun Harga". Lihat Property::applyPriceChange().
     */
    private function applyPriceRules(Request $request, Property $property, string $listingType, string $priceType, float $newPrice): void
    {
        if ($request->boolean('clear_price_drop')
            || $listingType !== ($property->listing_type ?? 'dijual')
            || $priceType !== ($property->price_type ?? 'total')) {
            $property->clearPriceDrop();
            return;
        }

        $property->applyPriceChange($newPrice, $request->boolean('mark_price_drop'));
    }

    public function create()
    {
        $parentCategories = Category::whereNull('parent_id')->with('children')->get();
        // $conditions = Condition::orderBy('name')->get(); // Removed as per request to remove duplicate condition section

        return view('admin.properties.form', compact('parentCategories'));
    }

    public function store(Request $request)
    {
        // 1. Normalize property code: uppercase + hapus semua spasi
        //    Contoh: "sp 001" → "SP001", "Spl0300" → "SPL0300"
        $normalizedCode = strtoupper(preg_replace('/\s+/', '', trim($request->property_code ?? '')));
        $request->merge(['property_code' => $normalizedCode]);

        // 2. Check duplicate — bandingkan secara case-insensitive & tanpa spasi
        $existing = Property::with('photos')
            ->whereRaw('UPPER(REPLACE(property_code, " ", "")) = ?', [$normalizedCode])
            ->first();
        if ($existing) {
            return back()->withInput()->with([
                'duplicate_error'    => true,
                'duplicate_property' => $existing
            ]);
        }

        // 3. Parse price (convert comma to dot, multiply by unit)
        $priceVal = (float) str_replace(',', '.', $request->price_value);
        $multiplier = 1;
        switch ($request->price_unit) {
            case 'Ribu': $multiplier = 1000; break;
            case 'Juta': $multiplier = 1000000; break;
            case 'Miliar': $multiplier = 1000000000; break;
            case 'Triliun': $multiplier = 1000000000000; break;
        }
        $request->merge(['price' => $priceVal * $multiplier]);

        $validated = $request->validate([
            'property_code'     => 'required|string|max:50',
            'property_type'     => 'required|string|in:' . implode(',', array_keys(\App\Models\Property::TYPES)),
            'listing_type'      => 'nullable|string|in:dijual,disewa',
            'rent_period'       => 'nullable|string|in:tahun,bulan,hari',
            'price_type'        => 'nullable|string|in:total,per_m2',
            'property_condition'=> 'required|string|in:' . implode(',', array_keys(\App\Models\Property::CONDITIONS)),
            'title'             => 'required|string|max:255',
            'description'  => 'required|string',
            'price'        => 'required|numeric|min:0',
            'bedrooms'     => 'nullable|integer|min:0',
            'bathrooms'    => 'nullable|integer|min:0',
            'floors'       => 'nullable|integer|min:1',
            'garages'      => 'nullable|integer|min:0',
            'carports'     => 'nullable|integer|min:0',
            'land_area'    => 'nullable|integer|min:0',
            'build_area'   => 'nullable|integer|min:0',
            'province'     => 'required|string|max:255',
            'city'         => 'required|string|max:255',
            'district'     => 'required|string|max:255',
            'complex_name' => 'nullable|string|max:255',
            'street_name'  => 'nullable|string|max:255',
            'is_featured'  => 'nullable|boolean',
            'catalog_themes'   => 'nullable|array',
            'catalog_themes.*' => 'string|in:' . implode(',', array_keys(\App\Models\Property::CATALOG_THEMES)),
            'photos'       => 'nullable|array|max:20',
            'photos.*'     => 'image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'category_id'  => 'required|exists:categories,id',
        ]);

        $property = Property::create([
            'property_code'      => $normalizedCode,
            'property_type'      => $validated['property_type'],
            'listing_type'       => $validated['listing_type'] ?? 'dijual',
            'rent_period'        => $validated['listing_type'] === 'disewa' ? ($validated['rent_period'] ?? 'tahun') : null,
            'price_type'         => in_array($validated['property_type'], ['tanah', 'ruko']) ? ($validated['price_type'] ?? 'total') : 'total',
            'property_condition' => $validated['property_condition'],
            'title'              => $validated['title'],
            'slug'               => $this->generateUniqueSlug($validated['title']),
            'description' => $validated['description'],
            'price'       => $validated['price'],
            'bedrooms'    => $validated['bedrooms'] ?? 0,
            'bathrooms'   => $validated['bathrooms'] ?? 0,
            'floors'      => $validated['floors'] ?? 1,
            'garages'     => $validated['garages'] ?? 0,
            'carports'    => $validated['carports'] ?? 0,
            'land_area'   => $validated['land_area'] ?? 0,
            'build_area'  => $validated['build_area'] ?? 0,
            'province'    => $validated['province'],
            'city'        => $validated['city'],
            'district'    => $validated['district'],
            'complex_name'=> $validated['complex_name'] ?? null,
            'street_name' => $validated['street_name'] ?? null,
            'is_featured'        => $request->boolean('is_featured'),
            'catalog_themes'     => $request->input('catalog_themes', []),
        ]);

        // Save multiple photos
        if ($request->hasFile('photos')) {
            $this->storePhotos($property, $request->file('photos'));
        }

        if (!empty($validated['category_id'])) {
            $property->categories()->sync([$validated['category_id']]);
        }

        return redirect()->route('admin.properties.index')
            ->with('success', 'Properti berhasil ditambahkan.');
    }

    public function edit(Property $property)
    {
        $parentCategories = Category::whereNull('parent_id')->with('children')->get();
        $property->load(['categories', 'photos']);

        return view('admin.properties.form', compact('property', 'parentCategories'));
    }

    public function update(Request $request, Property $property)
    {
        // 1. Normalize property code: uppercase + hapus semua spasi
        $normalizedCode = strtoupper(preg_replace('/\s+/', '', trim($request->property_code ?? '')));
        $request->merge(['property_code' => $normalizedCode]);

        // 2. Check duplicate — case-insensitive & tanpa spasi, kecuali diri sendiri
        $existing = Property::with('photos')
            ->whereRaw('UPPER(REPLACE(property_code, " ", "")) = ?', [$normalizedCode])
            ->where('id', '!=', $property->id)
            ->first();
        if ($existing) {
            return back()->withInput()->with([
                'duplicate_error'    => true,
                'duplicate_property' => $existing
            ]);
        }

        // 2. Parse price ("7,5" + "Miliar" → 7.500.000.000)
        $request->merge(['price' => $this->parsePrice($request->price_value, $request->price_unit)]);

        $validated = $request->validate([
            'property_code'     => 'required|string|max:50',
            'property_type'     => 'required|string|in:' . implode(',', array_keys(\App\Models\Property::TYPES)),
            'listing_type'      => 'nullable|string|in:dijual,disewa',
            'rent_period'       => 'nullable|string|in:tahun,bulan,hari',
            'price_type'        => 'nullable|string|in:total,per_m2',
            'property_condition'=> 'required|string|in:' . implode(',', array_keys(\App\Models\Property::CONDITIONS)),
            'title'             => 'required|string|max:255',
            'description'  => 'required|string',
            'price'        => 'required|numeric|min:0',
            'bedrooms'     => 'nullable|integer|min:0',
            'bathrooms'    => 'nullable|integer|min:0',
            'floors'       => 'nullable|integer|min:1',
            'garages'      => 'nullable|integer|min:0',
            'carports'     => 'nullable|integer|min:0',
            'land_area'    => 'nullable|integer|min:0',
            'build_area'   => 'nullable|integer|min:0',
            'province'     => 'required|string|max:255',
            'city'         => 'required|string|max:255',
            'district'     => 'required|string|max:255',
            'complex_name' => 'nullable|string|max:255',
            'street_name'  => 'nullable|string|max:255',
            'is_featured'  => 'nullable|boolean',
            'catalog_themes'   => 'nullable|array',
            'catalog_themes.*' => 'string|in:' . implode(',', array_keys(\App\Models\Property::CATALOG_THEMES)),
            'photos'       => 'nullable|array|max:20',
            'photos.*'     => 'image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'delete_photos' => 'nullable|array',
            'delete_photos.*' => 'exists:property_photos,id',
            'photo_order'  => 'nullable|string',   // JSON: "[1,3,2]"
            'category_id'  => 'required|exists:categories,id',
            'mark_price_drop'  => 'nullable|boolean',
            'clear_price_drop' => 'nullable|boolean',
        ]);

        // Delete individually-removed photos
        if (!empty($validated['delete_photos'])) {
            $toDelete = PropertyPhoto::whereIn('id', $validated['delete_photos'])
                ->where('property_id', $property->id)
                ->get();
            foreach ($toDelete as $photo) {
                $this->deletePhotoFile($photo->file_path);
                $photo->delete();
            }
        }

        // Add new uploaded photos
        if ($request->hasFile('photos')) {
            $existingCount = $property->photos()->count();
            $this->storePhotos($property, $request->file('photos'), $existingCount);
        }

        // Re-apply sort order from drag-and-drop
        if (!empty($validated['photo_order'])) {
            $order = json_decode($validated['photo_order'], true);
            if (is_array($order)) {
                foreach ($order as $position => $photoId) {
                    PropertyPhoto::where('id', $photoId)
                        ->where('property_id', $property->id)
                        ->update(['sort_order' => $position]);
                }
            }
        }

        // Check if property_code changed, rename folder if necessary (optional but good practice)
        if ($property->property_code !== $validated['property_code']) {
            $oldDir = public_path('images/properties/' . $property->property_code);
            $newDir = public_path('images/properties/' . $validated['property_code']);
            if (is_dir($oldDir) && !is_dir($newDir)) {
                rename($oldDir, $newDir);
                File::deleteDirectory(public_path('images/thumbs/' . $property->property_code));
                // Also update DB file paths
                foreach ($property->photos as $photo) {
                    $newPath = str_replace($property->property_code . '/', $validated['property_code'] . '/', $photo->file_path);
                    $photo->update(['file_path' => $newPath]);
                }
            }
        }

        $slug = $property->title !== $validated['title']
            ? $this->generateUniqueSlug($validated['title'], $property->id)
            : $property->slug;

        $listingType = $validated['listing_type'] ?? 'dijual';
        $priceType   = in_array($validated['property_type'], ['tanah', 'ruko']) ? ($validated['price_type'] ?? 'total') : 'total';

        $this->applyPriceRules($request, $property, $listingType, $priceType, (float) $validated['price']);

        $property->update([
            'property_code'      => $normalizedCode,
            'property_type'      => $validated['property_type'],
            'listing_type'       => $listingType,
            'rent_period'        => $listingType === 'disewa' ? ($validated['rent_period'] ?? 'tahun') : null,
            'price_type'         => $priceType,
            'property_condition' => $validated['property_condition'],
            'title'              => $validated['title'],
            'slug'        => $slug,
            'description' => $validated['description'],
            'price'       => $validated['price'],
            'bedrooms'    => $validated['bedrooms'] ?? 0,
            'bathrooms'   => $validated['bathrooms'] ?? 0,
            'floors'      => $validated['floors'] ?? 1,
            'garages'     => $validated['garages'] ?? 0,
            'carports'    => $validated['carports'] ?? 0,
            'land_area'   => $validated['land_area'] ?? 0,
            'build_area'  => $validated['build_area'] ?? 0,
            'province'    => $validated['province'],
            'city'        => $validated['city'],
            'district'    => $validated['district'],
            'complex_name'   => $validated['complex_name'] ?? null,
            'street_name'    => $validated['street_name'] ?? null,
            'is_featured'    => $request->boolean('is_featured'),
            'catalog_themes' => $request->input('catalog_themes', []),
        ]);

        $property->categories()->sync([$validated['category_id']]);

        return redirect()->route('admin.properties.index')
            ->with('highlight_property', $property->id)
            ->with('success', $property->wasChanged('price_dropped_at') && $property->price_dropped_at
                ? 'Properti diperbarui dan ditampilkan sebagai Turun Harga selama ' . Property::PRICE_DROP_DAYS . ' hari.'
                : 'Properti berhasil diperbarui.');
    }

    /**
     * Reorder photos via AJAX.
     */
    public function reorderPhotos(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer|exists:property_photos,id',
        ]);

        foreach ($request->order as $position => $photoId) {
            PropertyPhoto::where('id', $photoId)
                ->where('property_id', $property->id)
                ->update(['sort_order' => $position]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Delete a single photo via AJAX.
     */
    public function destroyPhoto(Property $property, PropertyPhoto $photo): JsonResponse
    {
        if ($photo->property_id !== $property->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $this->deletePhotoFile($photo->file_path);
        $photo->delete();

        return response()->json(['success' => true]);
    }

    public function destroy(Property $property)
    {
        File::deleteDirectory(public_path('images/thumbs/' . $property->property_code));
        $dirPath = public_path('images/properties/' . $property->property_code);
        if (File::exists($dirPath)) {
            File::deleteDirectory($dirPath);
        }
        
        $property->photos()->delete();

        $property->categories()->detach();
        $property->conditions()->detach();
        $property->delete();

        return redirect()->route('admin.properties.index')
            ->with('success', 'Properti berhasil dihapus.');
    }

    /* ─── Helpers ─────────────────────────────────────────────── */

    /**
     * Simpan foto properti sebagai WebP di public/images/properties/{kode}.
     */
    private function savePhoto($file, string $propertyCode): string
    {
        $filename = ImageUploader::storeAsWebp($file, public_path('images/properties/' . $propertyCode));

        return $propertyCode . '/' . $filename;
    }

    private function storePhotos(Property $property, array $files, int $startOrder = 0): void
    {
        foreach ($files as $i => $file) {
            $filename = $this->savePhoto($file, $property->property_code);
            PropertyPhoto::create([
                'property_id' => $property->id,
                'file_path'   => $filename,
                'sort_order'  => $startOrder + $i,
            ]);
        }
    }

    private function deletePhotoFile(string $filePath): void
    {
        File::delete([
            public_path('images/properties/' . $filePath),
            public_path('images/thumbs/' . PropertyPhoto::thumbPath($filePath)),
        ]);
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $count = 1;

        while (Property::where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = "{$originalSlug}-{$count}";
            $count++;
        }

        return $slug;
    }
}

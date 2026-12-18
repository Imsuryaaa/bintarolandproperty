{{--
    Satu baris di daftar properti admin.
    Dipakai oleh index.blade.php dan oleh respons "perbaikan cepat" (PropertyAdminController::quickUpdate)
    sehingga baris bisa dirender ulang tanpa memuat ulang halaman.
--}}
@php
    $rowIssues = $rowIssues ?? $property->dataIssues();
    $conditionLabels = collect(\App\Models\Property::CONDITIONS)->map(fn ($c) => $c['label']);
    $icon = [
        'bed'   => 'M4 10V7a2 2 0 012-2h12a2 2 0 012 2v3M4 10h16v5a1 1 0 01-1 1H5a1 1 0 01-1-1v-5zM6 16v2M18 16v2',
        'bath'  => 'M4 12h16M4 12a2 2 0 00-2 2v2a2 2 0 002 2h16a2 2 0 002-2v-2a2 2 0 00-2-2M8 18v2M16 18v2M7 12V8a2 2 0 012-2h1',
        'land'  => 'M4 8V4m0 0h4M4 4l5 5m11-2V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4',
        'build' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    ];
    $isRent = ($property->listing_type ?? 'dijual') === 'disewa';
    $hasDrop = $property->has_recent_price_drop;
    $priceUnit = $isRent && $property->rent_period
        ? ' /' . $property->rent_period
        : (($property->price_type ?? 'total') === 'per_m2' ? ' /m²' : '');
    $tags = array_filter([
        $isRent ? 'disewa' : 'dijual',
        $property->is_featured ? 'hotsale' : null,
        $hasDrop ? 'turun' : null,
        $rowIssues ? 'cek' : null,
    ]);
@endphp
<tr class="ct-row hover:bg-gray-50 dark:hover:bg-gray-800/40 transition-colors"
    data-id="{{ $property->id }}"
    data-quick="{{ json_encode([
        'code'          => $property->property_code,
        'title'         => $property->title,
        'property_type' => $property->property_type,
        'listing_type'  => $property->listing_type ?? 'dijual',
        'rent_period'   => $property->rent_period ?? 'tahun',
        'price_type'    => $property->price_type ?? 'total',
        'price'         => (float) $property->price,
        'issues'        => $rowIssues,
        'url'           => route('admin.properties.quick-update', $property),
    ]) }}"
    data-tags="{{ implode(' ', $tags) }}"
    data-price="{{ (float) $property->price }}"
    data-created="{{ $property->created_at?->timestamp ?? 0 }}"
    data-code="{{ $property->property_code }}"
    data-search="{{ strtolower($property->property_code . ' ' . $property->title . ' ' . $property->full_location . ' ' . $property->categories->pluck('name')->join(' ')) }}">

    {{-- Properti --}}
    <td class="cell-prop px-4 py-3">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ $property->thumb_url }}" alt="" width="56" height="56" loading="lazy" decoding="async"
                 class="w-14 h-14 rounded-lg object-cover flex-shrink-0 bg-gray-100 dark:bg-gray-800"
                 onerror="this.style.visibility='hidden'">
            <div class="min-w-0">
                <a href="{{ route('admin.properties.edit', $property) }}"
                   class="block font-medium text-gray-900 dark:text-white hover:text-amber-600 dark:hover:text-amber-400 line-clamp-1"
                   title="{{ $property->title }}">{{ $property->title }}</a>
                <div class="flex items-center gap-2 mt-1 min-w-0">
                    <span class="flex-shrink-0 font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $property->property_code }}</span>
                    <span class="text-xs text-gray-400 truncate">{{ $property->district ?: $property->city }}</span>
                </div>
            </div>
        </div>
    </td>

    {{-- Harga --}}
    <td class="cell-price px-4 py-3 whitespace-nowrap">
        <p class="font-semibold text-gray-900 dark:text-white tabular-nums">
            {{ \App\Models\Property::shortPrice((float) $property->price) }}<span class="text-xs font-normal text-gray-400">{{ $priceUnit }}</span>
        </p>
        @if($hasDrop)
            <p class="text-xs text-gray-400 line-through tabular-nums">{{ \App\Models\Property::shortPrice((float) $property->previous_price) }}</p>
        @else
            <p class="text-xs text-gray-400 tabular-nums">{{ $property->formatted_price }}</p>
        @endif
    </td>

    {{-- Tipe --}}
    <td class="cell-type px-4 py-3 whitespace-nowrap">
        @if($isRent)
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-600/20 dark:bg-orange-500/10 dark:text-orange-400 dark:ring-orange-500/20">Sewa</span>
        @else
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-cyan-50 text-cyan-700 ring-1 ring-inset ring-cyan-600/20 dark:bg-cyan-500/10 dark:text-cyan-400 dark:ring-cyan-500/20">Jual</span>
        @endif
        <p class="text-xs text-gray-400 mt-1">{{ \App\Models\Property::TYPES[$property->property_type]['label'] ?? ucfirst($property->property_type) }} · {{ $conditionLabels[$property->property_condition] ?? '' }}</p>
    </td>

    {{-- Spesifikasi --}}
    <td class="cell-spec px-4 py-3 whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">
        <div class="flex items-center gap-3">
            @if($property->bedrooms > 0)
                <span class="inline-flex items-center gap-1" title="Kamar tidur"><svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bed'] }}"/></svg>{{ $property->bedrooms }}</span>
            @endif
            @if($property->bathrooms > 0)
                <span class="inline-flex items-center gap-1" title="Kamar mandi"><svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bath'] }}"/></svg>{{ $property->bathrooms }}</span>
            @endif
        </div>
        <div class="flex items-center gap-3 mt-1">
            @if($property->land_area > 0)
                <span class="inline-flex items-center gap-1" title="Luas tanah"><svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['land'] }}"/></svg>LT {{ number_format($property->land_area, 0, ',', '.') }}</span>
            @endif
            @if($property->build_area > 0)
                <span class="inline-flex items-center gap-1" title="Luas bangunan"><svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['build'] }}"/></svg>LB {{ number_format($property->build_area, 0, ',', '.') }}</span>
            @endif
        </div>
    </td>

    {{-- Kategori --}}
    <td class="cell-cat px-4 py-3 hidden xl:table-cell">
        <div class="flex flex-wrap gap-1 max-w-[11rem]">
            @foreach($property->categories as $cat)
                <span class="inline-block px-2 py-0.5 text-xs rounded-md bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $cat->name }}</span>
            @endforeach
        </div>
    </td>

    {{-- Status --}}
    <td class="cell-status px-4 py-3">
        <div class="flex flex-wrap gap-1 max-w-[10rem]">
            @if($property->is_featured)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20">Hotsale</span>
            @endif
            @if($hasDrop)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20">Turun {{ $property->price_drop_percent }}%</span>
            @endif
            @if($rowIssues)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/20 cursor-help"
                      title="{{ implode("\n", $rowIssues) }}">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/></svg>
                    Perlu dicek
                </span>
            @endif
            @if(! $property->is_featured && ! $hasDrop && ! $rowIssues)
                <span class="text-xs text-gray-300 dark:text-gray-600">—</span>
            @endif
        </div>
        @if($rowIssues)
            <p class="text-[11px] text-red-600/80 dark:text-red-400/80 mt-1 max-w-[12rem] leading-snug">{{ $rowIssues[0] }}{{ count($rowIssues) > 1 ? ' +' . (count($rowIssues) - 1) : '' }}</p>
        @endif
    </td>

    {{-- Aksi --}}
    <td class="cell-actions px-4 py-3">
        <div class="flex items-center justify-end gap-1.5">
            <a href="{{ route('property.show', $property) }}" target="_blank" rel="noopener" title="Lihat di website"
               class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span class="sr-only">Lihat</span>
            </a>
            <button type="button" data-quick-edit title="Perbaiki cepat: judul, tipe iklan, harga"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border transition-colors
                           {{ $rowIssues
                               ? 'border-red-300 text-red-600 bg-red-50 hover:bg-red-100 dark:border-red-800 dark:text-red-400 dark:bg-red-900/20 dark:hover:bg-red-900/40'
                               : 'border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span class="sr-only">Perbaiki cepat</span>
            </button>
            <a href="{{ route('admin.properties.edit', $property) }}" title="Edit lengkap (foto, deskripsi, lokasi)"
               class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-500 hover:bg-amber-600 text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span class="sr-only">Edit</span>
            </a>
            <form method="POST" action="{{ route('admin.properties.destroy', $property) }}"
                  onsubmit="return confirm('Hapus properti {{ $property->property_code }}? Foto ikut terhapus dan tidak bisa dikembalikan.')">
                @csrf
                @method('DELETE')
                <button type="submit" title="Hapus"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-400 hover:text-red-600 hover:border-red-300 hover:bg-red-50 dark:hover:text-red-400 dark:hover:border-red-800 dark:hover:bg-red-900/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span class="sr-only">Hapus</span>
                </button>
            </form>
        </div>
    </td>
</tr>

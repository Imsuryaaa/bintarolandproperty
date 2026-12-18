@extends('layouts.admin')

@section('title', 'Artikel')
@section('page-title', 'Artikel')

@section('content')
<div class="mb-6 flex flex-wrap justify-between items-start gap-4">
    <div>
        <h2 class="text-xl font-bold text-gray-800 dark:text-gray-200">Artikel</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-2xl">
            Tulis artikel yang menjawab pertanyaan calon pembeli, lalu tautkan ke proyek yang dibahas.
        </p>
    </div>
    <a href="{{ route('admin.articles.create') }}" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
        + Tulis Artikel
    </a>
</div>

<div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
    <div class="overflow-x-auto w-full">
        <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
            <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-400">
                <tr>
                    <th scope="col" class="px-5 py-3">Judul</th>
                    <th scope="col" class="px-5 py-3">Status</th>
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Tanggal terbit</th>
                    <th scope="col" class="px-5 py-3">Proyek dibahas</th>
                    <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($articles as $article)
                    <tr class="border-b last:border-0 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-5 py-4">
                            <a href="{{ route('admin.articles.edit', $article) }}" class="font-medium text-gray-900 dark:text-white hover:text-amber-600">{{ $article->title }}</a>
                            @if($article->author)
                                <p class="text-xs text-gray-400 mt-0.5">{{ $article->author->name }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if($article->isPublished())
                                <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-green-900 dark:text-green-300">Terbit</span>
                            @elseif($article->status === 'published')
                                <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-blue-900 dark:text-blue-300">Terjadwal</span>
                            @else
                                <span class="bg-gray-100 text-gray-700 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-gray-800 dark:text-gray-300">Draf</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            {{ $article->published_at_local?->translatedFormat('j M Y, H:i') ?? '—' }}
                        </td>
                        <td class="px-5 py-4">
                            {{ $article->categories->pluck('name')->join(', ') ?: '—' }}
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            @if($article->isPublished())
                                <a href="{{ route('articles.show', $article) }}" target="_blank" rel="noopener" class="font-medium text-gray-500 dark:text-gray-400 hover:underline mr-3">Lihat</a>
                            @endif
                            <a href="{{ route('admin.articles.edit', $article) }}" class="font-medium text-amber-600 dark:text-amber-500 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-gray-500 dark:text-gray-400">
                            Belum ada artikel.
                            <a href="{{ route('admin.articles.create') }}" class="text-amber-600 hover:underline font-medium">Tulis artikel pertama</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($articles->hasPages())
    <div class="mt-5">{{ $articles->links() }}</div>
@endif
@endsection

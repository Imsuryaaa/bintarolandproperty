<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $page = request()->integer('page');
        $pageSuffix = $page > 1 ? " – Halaman {$page}" : '';
        $defaultDescription = 'Agen properti di Bintaro Jaya dan sekitarnya. Rumah dijual dan disewakan, kavling, ruko, dan proyek baru, dengan foto lengkap dan konsultasi via WhatsApp.';
        // Halaman 2+ dari daftar berpaginasi punya canonical sendiri agar listing di halaman belakang tetap terindeks
        $canonical = url()->current() . ($page > 1 ? '?page=' . $page : '');
    @endphp
    <title>@yield('title', 'Jual Rumah di Bintaro & Sekitarnya | Bintaro Land Property'){{ $pageSuffix }}</title>
    <meta name="description" content="@yield('meta_description', $defaultDescription)">
    <link rel="canonical" href="{{ $canonical }}">

    {{-- Open Graph: tampilan link saat dibagikan di WhatsApp, Facebook, dll. --}}
    <meta property="og:site_name" content="Bintaro Land Property">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'Jual Rumah di Bintaro & Sekitarnya | Bintaro Land Property'){{ $pageSuffix }}">
    <meta property="og:description" content="@yield('meta_description', $defaultDescription)">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="@yield('og_image', asset('unsplash_image/HalamanHome/Properti_Bintaro.webp'))">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Google Search Console Verification -->
    <meta name="google-site-verification" content="VtsXhjyPKKGZ1q3G9lRxUMKUARZDgZTHqefOjV-lOvY" />

    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">

    <!-- Google Fonts: preconnect first, then non-blocking stylesheet -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"></noscript>

    <!-- Dark mode: must run BEFORE stylesheets to prevent flash -->
    <script>
        (function () {
            var s = localStorage.getItem('theme');
            if (s === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>

    <!-- Preload hero image so LCP starts as early as possible -->
    <link rel="preload" as="image"
          href="{{ asset('unsplash_image/HalamanHome/Properti_Bintaro.webp') }}"
          type="image/webp"
          fetchpriority="high">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{--
        GA4 & Google Ads — diatur lewat .env:
          GOOGLE_GA4_ID             G-XXXXXXXXXX
          GOOGLE_ADS_ID             AW-XXXXXXXXX           (opsional)
          GOOGLE_ADS_CONVERSION_ID  AW-XXXXXXXXX/YYYYYYY   (opsional)
        Event lead dikirim oleh script pelacak di bawah <body>.
    --}}
    @if(env('GOOGLE_GA4_ID'))
    <!-- Google tag (gtag.js) — GA4 + Google Ads -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ env('GOOGLE_GA4_ID') }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ env("GOOGLE_GA4_ID") }}');
        @if(env('GOOGLE_ADS_ID'))
        gtag('config', '{{ env("GOOGLE_ADS_ID") }}');
        @endif
    </script>
    @else
    {{-- Placeholder gtag untuk dev environment — agar tidak error --}}
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
    </script>
    @endif

    {{-- Slot untuk head scripts tambahan dari halaman tertentu --}}
    @yield('head')
</head>
<body class="min-h-screen pb-16 xl:pb-0 overflow-x-hidden w-full">

    @include('partials.navbar')

    <main class="flex-1 w-full">
        @yield('content')
    </main>

    @include('partials.footer')

    {{--
        WhatsApp Floating Button — Global (Desktop: pojok kanan bawah)
        ================================================================
        Pada halaman Katalog, ini digantikan oleh component sticky-wa-btn
        yang memiliki pesan dinamis per kluster.
        Di sini hanya tampil di halaman NON-katalog.
    --}}
    @if(!View::hasSection('hide_global_wa'))
    <a href="https://wa.me/{{ env('WHATSAPP_NUMBER', '6281234567890') }}?text={{ urlencode('Halo Bintaro Land Property, saya ingin informasi properti.') }}"
       target="_blank" rel="noopener noreferrer"
       data-lead-source="tombol_melayang"
       class="hidden xl:flex fixed bottom-6 right-5 z-50 items-center gap-2 px-4 py-3 bg-[#25D366] hover:bg-[#1ebe5d] text-white text-sm font-semibold rounded-full shadow-lg hover:shadow-xl transition-all duration-200 group"
       aria-label="Chat WhatsApp">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
        <span class="hidden sm:inline">WhatsApp</span>
    </a>
    @endif

    {{--
        Pelacak lead
        ════════════
        Setiap klik ke WhatsApp agen (wa.me/<nomor>) atau telepon (tel:) dikirim ke GA4
        sebagai event "wa_click" / "phone_click". Asal tombol dibaca dari atribut
        data-lead-source pada link; jenis halaman dari @section('page_type').
        Link "bagikan via WA" (wa.me/?text=...) sengaja tidak dihitung.
    --}}
    <script>
        document.addEventListener('click', function (event) {
            var link = event.target.closest('a[href]');
            if (!link || typeof gtag !== 'function') return;

            var href = link.getAttribute('href');
            var channel = null;
            if (/^tel:/i.test(href)) channel = 'phone';
            else if (/wa\.me\/\d/.test(href) || /whatsapp\.com\/send\?phone=\d/.test(href)) channel = 'whatsapp';
            if (!channel) return;

            var params = {
                lead_source: link.dataset.leadSource || 'lainnya',
                page_type: '@yield('page_type', 'lainnya')',
            };

            gtag('event', channel === 'whatsapp' ? 'wa_click' : 'phone_click', params);

            @if(env('GOOGLE_ADS_CONVERSION_ID'))
            gtag('event', 'conversion', { send_to: @json(env('GOOGLE_ADS_CONVERSION_ID')) });
            @endif
        });
    </script>

</body>
</html>


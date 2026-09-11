{{--
    Sticky WhatsApp CTA Button Component
    =====================================
    Digunakan di halaman Katalog Tematik & Kategori sebagai konversi utama.

    Props:
      $waUrl         — Full WhatsApp URL termasuk pre-filled message
      $waMessage     — Teks pesan (untuk display tooltip)
      $categoryName  — Nama kategori/tema (untuk gtag event label)
      $gaEventLabel  — Optional override untuk Google Ads event label
--}}

@php
    $gaLabel = $gaEventLabel ?? ($categoryName ?? 'katalog');
@endphp

{{-- ── Sticky WhatsApp CTA (Mobile & Desktop) ─────────────────────────────── --}}
<a id="sticky-wa-btn"
   href="{{ $waUrl }}"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Hubungi via WhatsApp — {{ $categoryName ?? 'Bintaro Land Property' }}"
   onclick="handleWaClick(event, '{{ addslashes($gaLabel) }}')"
   class="fixed bottom-24 right-4 xl:bottom-8 xl:right-6 z-50 flex items-center gap-0 xl:gap-2.5
          bg-[#25D366] hover:bg-[#20ba5a] active:bg-[#1aa64f]
          text-white font-bold rounded-full shadow-2xl
          transition-all duration-300 ease-out
          hover:scale-105 active:scale-95
          group overflow-hidden
          px-4 py-3.5 xl:px-5 xl:py-3.5
          wa-sticky-pulse">

    {{-- WhatsApp Icon --}}
    <svg class="w-6 h-6 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
    </svg>

    {{-- Text Label (expands on hover desktop, always visible mobile) --}}
    <span class="text-sm leading-tight max-w-0 xl:max-w-0 group-hover:xl:max-w-[200px] overflow-hidden whitespace-nowrap transition-all duration-300 ease-out ml-0 xl:ml-0 group-hover:xl:ml-2.5">
        Tanya via WhatsApp
    </span>
</a>

{{-- Pulse ring animation --}}
<style>
.wa-sticky-pulse {
    box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7);
    animation: wa-pulse 2.5s ease-out infinite;
}
.wa-sticky-pulse:hover {
    animation: none;
    box-shadow: 0 20px 40px -8px rgba(37, 211, 102, 0.5);
}
@keyframes wa-pulse {
    0%   { box-shadow: 0 0 0 0   rgba(37, 211, 102, 0.6); }
    60%  { box-shadow: 0 0 0 14px rgba(37, 211, 102, 0);   }
    100% { box-shadow: 0 0 0 0   rgba(37, 211, 102, 0);   }
}
</style>

<script>
/**
 * handleWaClick — Google Ads Conversion Tracking + Analytics Event
 *
 * Fires gtag 'wa_click_katalog' event on every WhatsApp button click.
 * Google Ads Bot AI uses this to optimize towards users who click WA
 * (conversion action must be set up in Google Ads → Conversions first).
 */
function handleWaClick(e, label) {
    // 1. Google Ads Conversion Event Snippet
    if (typeof gtag === 'function') {
        gtag('event', 'conversion', {
            'send_to': '{{ env("GOOGLE_ADS_CONVERSION_ID", "AW-XXXXXXXXX/YYYYYYYYYYY") }}',
            'event_category': 'WhatsApp',
            'event_label': label,
            'value': 1.0,
        });

        // 2. GA4 custom event for audience building
        gtag('event', 'wa_click_katalog', {
            'event_category': 'lead',
            'event_label': label,
            'category_name': label,
        });
    }

    // Allow navigation to proceed after a brief delay to ensure gtag fires
    // (non-blocking: gtag beacon is fire-and-forget)
}
</script>

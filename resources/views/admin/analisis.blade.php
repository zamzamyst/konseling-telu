{{-- Laporan Looker Studio untuk analisis lanjutan; URL dari LOOKER_EMBED_URL, disaring App\Support\Looker --}}
<x-layouts.app title="Analisis Lanjutan" role="admin" active="analisis">
    <x-page-header title="Analisis Lanjutan" subtitle="Laporan interaktif dari Looker Studio, memakai data agregat yang sama dengan dashboard.">
        @if ($buka)
            <x-button variant="secondary" :href="$buka" target="_blank" rel="noopener noreferrer" arrow>Buka di Looker Studio</x-button>
        @endif
    </x-page-header>

    @if (! $url)
        <x-note tone="info">Laporan Looker Studio belum disambungkan. Isi LOOKER_EMBED_URL di berkas .env dengan URL embed dari Looker Studio (File → Sematkan laporan), lalu muat ulang halaman ini.</x-note>
    @else
        <div class="glass overflow-hidden rounded-lg p-1.5">
            <iframe src="{{ $url }}" title="Laporan Looker Studio" loading="lazy" allowfullscreen
                sandbox="allow-storage-access-by-user-activation allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                class="block h-[70vh] min-h-[480px] w-full rounded-md border-0 bg-surface"></iframe>
        </div>
        <x-note tone="primary" icon="lock">Laporan ini dikelola di Looker Studio. Jika muncul permintaan masuk atau pesan tanpa izin, akun Google Anda belum didaftarkan sebagai penonton laporan.</x-note>
    @endif
</x-layouts.app>

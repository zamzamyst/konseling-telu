{{-- Figma: Konselor / Lihat Laporan (19:1694) — laporan terkirim, baca saja (FR-15) --}}
<x-layouts.app title="Lihat Laporan" role="konselor" active="riwayat">
    <x-page-header title="Laporan Hasil Konseling" subtitle="Laporan yang sudah dikirim ke admin tidak dapat diubah.">
        <x-slot:breadcrumb><x-back :href="route('konselor.riwayat')" /></x-slot:breadcrumb>
        <x-report-status :status="$r['status']" class="self-end" />
    </x-page-header>

    <x-info-strip :items="['Mahasiswa' => $r['mahasiswa'], 'NIM' => $r['nim'], 'Waktu sesi' => $r['waktu_sesi'], 'Lokasi' => $laporan->registrasi->lokasi()]" />

    <x-card>
        <x-report-fields :report="$r" />
    </x-card>
</x-layouts.app>

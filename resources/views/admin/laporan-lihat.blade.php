<x-layouts.app title="Laporan Konseling" role="admin" active="laporan">
    <x-page-header title="Laporan Hasil Konseling" :subtitle="'Dikirim konselor pada '.($r['tanggal_kirim'] ?? '—').'.'">
        <x-slot:breadcrumb><x-back :href="route('admin.laporan')" /></x-slot:breadcrumb>
        <x-button variant="secondary" :href="route('admin.laporan.pdf', $laporan)" class="self-end"><x-icon name="download" class="size-4" />Unduh PDF</x-button>
    </x-page-header>

    <x-info-strip :items="['Mahasiswa' => $r['mahasiswa'].' · '.$r['nim'], 'Konselor' => $r['konselor'], 'Waktu sesi' => $r['waktu_sesi'], 'Lokasi' => $laporan->registrasi->lokasi()]" />

    <x-card>
        <x-report-fields :report="$r" />
    </x-card>
</x-layouts.app>

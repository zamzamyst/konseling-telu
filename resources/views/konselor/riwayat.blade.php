{{-- Figma: Konselor / Riwayat Laporan (10:804) --}}
@php
    $terkirim = $semua->filter->terkirim()->count();
    $tabs = ['' => 'Semua ('.$semua->count().')', 'Draf' => 'Draf ('.($semua->count() - $terkirim).')', 'Terkirim' => 'Terkirim ('.$terkirim.')'];
@endphp
<x-layouts.app title="Riwayat Laporan" role="konselor" active="riwayat">
    <x-page-header title="Riwayat Laporan" subtitle="Pantau status laporan yang sudah Anda buat." />

    <x-filter-tabs :items="$tabs" :active="$tab" route="konselor.riwayat" />

    <x-table>
        <x-slot:head>
            <th>Mahasiswa</th><th>Tanggal sesi</th><th>Kategori</th><th>Urgensi</th><th>Status</th><th>Diperbarui</th><th class="text-right">Aksi</th>
        </x-slot:head>
        @forelse ($daftar as $l)
            <tr>
                <td><x-person :name="$l->registrasi->mahasiswa->nama" :meta="$l->registrasi->mahasiswa->nim" /></td>
                <td>{{ $l->registrasi->slot->mulai->translatedFormat('j M Y') }}</td>
                <td>{{ $l->kategoriKeluhan->nama }}</td>
                <td><x-urgency-badge :level="$l->tingkatUrgensi->nama" /></td>
                <td><x-report-status :status="$l->terkirim() ? 'Diajukan' : 'Draf'" /></td>
                <td>{{ $l->updated_at->translatedFormat('j M Y') }}</td>
                <td class="text-right">
                    @if (! $l->terkirim())
                        <x-button variant="secondary" :href="route('konselor.laporan', $l->registrasi)">Lanjutkan</x-button>
                    @else
                        <x-button variant="ghost" :href="route('konselor.laporan.lihat', $l->registrasi)">Lihat</x-button>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-text-secondary">Belum ada laporan pada kategori ini.</td></tr>
        @endforelse
    </x-table>
    {{ $daftar->links() }}
</x-layouts.app>

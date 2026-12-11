{{-- Figma: Konselor / Jadwal Sesi (10:523) --}}
<x-layouts.app title="Jadwal Sesi" role="konselor" active="jadwal">
    <x-page-header title="Jadwal Sesi" subtitle="Sesi konseling Anda dan laporan yang perlu diisi setelah sesi selesai." />

    <section class="flex flex-col gap-3">
        <h2 class="flex items-center gap-3 text-xl font-bold tracking-tight">Perlu dilaporkan <x-badge tone="primary">{{ $perlu->count() }}</x-badge></h2>
        <x-table>
            <x-slot:head>
                <th>Mahasiswa</th><th>Waktu sesi</th><th>Layanan</th><th>Status laporan</th><th class="text-right">Aksi</th>
            </x-slot:head>
            @forelse ($perlu as $r)
                <tr>
                    <td><x-person :name="$r->mahasiswa->nama" :meta="$r->mahasiswa->nim" /></td>
                    <td>{{ $r->slot->mulai->translatedFormat('l, j M Y · H.i') }}–{{ $r->slot->selesai->format('H.i') }}</td>
                    <td>{{ $r->jenisLayanan->nama }}</td>
                    <td>
                        @if ($r->laporan)
                            <x-report-status :status="$r->laporan->status()" />
                        @else
                            <x-badge tone="warning">Belum dilaporkan</x-badge>
                        @endif
                    </td>
                    <td class="text-right">
                        @if ($r->laporan)
                            <x-button variant="secondary" :href="route('konselor.laporan', $r)">{{ $r->laporan->status() === 'Revisi' ? 'Perbaiki' : 'Lanjutkan Draf' }}</x-button>
                        @else
                            <x-button :href="route('konselor.laporan', $r)">Isi Laporan</x-button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-text-secondary">Semua sesi sudah dilaporkan.</td></tr>
            @endforelse
        </x-table>
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="text-xl font-bold tracking-tight">Sesi mendatang</h2>
        <x-table>
            <x-slot:head>
                <th>Mahasiswa</th><th>Waktu sesi</th><th>Layanan</th><th>Status</th><th class="text-right">Lokasi</th>
            </x-slot:head>
            @forelse ($mendatang as $r)
                <tr>
                    <td><x-person :name="$r->mahasiswa->nama" :meta="$r->mahasiswa->nim" /></td>
                    <td>{{ $r->slot->mulai->translatedFormat('l, j M Y · H.i') }}–{{ $r->slot->selesai->format('H.i') }}</td>
                    <td>{{ $r->jenisLayanan->nama }}</td>
                    <td><x-badge tone="info">Terjadwal</x-badge></td>
                    <td class="text-right">{{ $r->lokasi() }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-text-secondary">Belum ada sesi mendatang.</td></tr>
            @endforelse
        </x-table>
    </section>

    <x-note tone="info">Laporan diisi setelah sesi onsite selesai, lalu diajukan ke admin untuk ditinjau.</x-note>
</x-layouts.app>

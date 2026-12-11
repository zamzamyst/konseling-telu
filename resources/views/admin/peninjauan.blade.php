{{-- Figma: Admin / Peninjauan Laporan (19:968) — antrean laporan (FR-07) --}}
<x-layouts.app title="Peninjauan Laporan" role="admin" active="peninjauan">
    <x-page-header title="Peninjauan Laporan" subtitle="Tinjau laporan yang diajukan konselor, lalu setujui atau kembalikan untuk revisi." />

    <x-filter-tabs route="admin.peninjauan" :active="$status" :items="[
        'Diajukan' => 'Menunggu ditinjau ('.$jumlah['Diajukan'].')', 'Revisi' => 'Revisi ('.$jumlah['Revisi'].')', 'Disetujui' => 'Disetujui ('.$jumlah['Disetujui'].')',
    ]" />

    <x-table>
        <x-slot:head>
            <th>Mahasiswa</th><th>Konselor</th><th>Tanggal sesi</th><th>Kategori</th><th>Urgensi</th><th>{{ ['Diajukan' => 'Diajukan', 'Revisi' => 'Dikembalikan', 'Disetujui' => 'Disetujui'][$status] }}</th><th class="text-right">Aksi</th>
        </x-slot:head>
        @forelse ($daftar as $l)
            <tr>
                <td><x-person :name="$l->registrasi->mahasiswa->nama" :meta="$l->registrasi->mahasiswa->nim" /></td>
                <td>{{ $l->registrasi->slot->konselor->pengguna->nama }}</td>
                <td>{{ $l->registrasi->slot->mulai->translatedFormat('j M Y') }}</td>
                <td>{{ $l->kategoriKeluhan->nama }}</td>
                <td><x-urgency-badge :level="$l->tingkatUrgensi->nama" /></td>
                <td>{{ ($status === 'Disetujui' ? $l->disetujui_pada : $l->waktuStatus($status))?->translatedFormat('j M Y') ?? '—' }}</td>
                <td class="text-right">
                    <div class="inline-flex flex-wrap justify-end gap-2">
                        <x-button :variant="$status === 'Diajukan' ? 'primary' : 'ghost'" :href="route('admin.peninjauan.tinjau', $l)">{{ $status === 'Diajukan' ? 'Tinjau' : 'Lihat' }}</x-button>
                        @if ($status === 'Disetujui')
                            <x-button variant="secondary" :href="route('admin.peninjauan.pdf', $l)"><x-icon name="download" class="size-4" />Unduh PDF</x-button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-text-secondary">Tidak ada laporan pada kategori ini.</td></tr>
        @endforelse
    </x-table>
    {{ $daftar->links() }}

    @if ($status === 'Diajukan')
        <x-note tone="info">Laporan diurutkan dari yang paling lama diajukan. Laporan berurgensi tinggi sebaiknya ditinjau lebih dulu.</x-note>
    @endif
</x-layouts.app>

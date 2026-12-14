<x-layouts.app title="Permintaan Hasil" role="admin" active="permintaan">
    <x-page-header title="Permintaan Hasil" subtitle="Mahasiswa yang meminta hasil konselingnya. Unduh PDF, lalu kirim lewat jalur pribadi (misalnya WhatsApp)." />

    <x-table>
        <x-slot:head>
            <th>Mahasiswa</th><th>Konselor</th><th>Tanggal sesi</th><th>Diajukan</th><th class="text-right">Aksi</th>
        </x-slot:head>
        @forelse ($daftar as $p)
            @php $reg = $p->registrasi; @endphp
            <tr>
                <td><x-person :name="$reg->mahasiswa->nama" :meta="$reg->mahasiswa->nim" /></td>
                <td>{{ preg_replace('/,.*$/', '', $reg->slot->konselor->pengguna->nama) }}</td>
                <td>{{ $reg->slot->mulai->translatedFormat('j M Y') }}</td>
                <td>{{ $p->diajukan_pada->translatedFormat('j M Y, H.i') }}</td>
                <td class="text-right">
                    <div class="inline-flex flex-wrap justify-end gap-2">
                        <x-button variant="ghost" :href="route('admin.permintaan.lihat', $p)">Lihat Riwayat</x-button>
                        @if ($reg->laporan?->terkirim())
                            <x-button variant="secondary" :href="route('admin.laporan.pdf', $reg->laporan)"><x-icon name="download" class="size-4" />Unduh PDF</x-button>
                        @else
                            <x-button disabled title="Konselor belum mengirim laporan">Unduh PDF</x-button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-text-secondary">Belum ada permintaan.</td></tr>
        @endforelse
    </x-table>
    {{ $daftar->links() }}

    <x-note tone="info">Tombol Unduh PDF aktif setelah konselor mengirim laporan sesi tersebut.</x-note>
</x-layouts.app>

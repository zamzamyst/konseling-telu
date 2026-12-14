{{-- Figma: Admin / Master Data (19:1260) — FR-12. Nilai dinonaktifkan, tidak dihapus --}}
<x-layouts.app title="Master Data" role="admin" active="master">
    <x-page-header title="Master Data" subtitle="Kelola pilihan yang dipakai di formulir registrasi dan laporan. Nilai yang sudah dipakai hanya dapat dinonaktifkan." />

    <x-filter-tabs route="admin.master" param="tabel" :active="$tabel" :items="$tabs" />

    <div class="grid grid-cols-1 items-start gap-6 2xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="flex flex-col gap-4">
            <x-table>
                <x-slot:head>
                    <th>Nilai</th><th>Dipakai di laporan</th><th>Status</th><th class="text-right">Aksi</th>
                </x-slot:head>
                @foreach ($nilai as $n)
                    <tr>
                        <td class="font-semibold">{{ $n->nama }}</td>
                        <td>{{ $n->dipakai }} laporan</td>
                        <td><x-badge :tone="$n->aktif ? 'success' : 'neutral'">{{ $n->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                        <td class="text-right text-[13px] font-semibold">
                            @if ($bisaDiubah)
                                <form method="post" action="{{ route('admin.master.status', [$tabel, $n->id]) }}" class="inline-flex items-center gap-3">
                                    @csrf
                                    @if ($n->aktif)
                                        <a href="{{ route('admin.master', ['tabel' => $tabel, 'edit' => $n->id]) }}#tambah-nilai" class="-my-3 inline-block py-3 leading-5 text-primary">Edit</a>
                                        <button type="submit" class="-my-3 py-3 text-text-secondary">Nonaktifkan</button>
                                    @else
                                        <button type="submit" class="-my-3 inline-block py-3 leading-5 text-primary">Aktifkan</button>
                                    @endif
                                </form>
                            @else
                                <span class="text-xs font-normal text-text-disabled">Dipakai alur sistem</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
            {{ $nilai->links() }}
            @if (in_array($tabel, ['kategori_keluhan', 'jenis_layanan'], true))
                <x-note tone="warning">Nilai awal kategori keluhan dan jenis layanan masih sementara dan akan ditinjau mitra saat UAT.</x-note>
            @endif
        </div>

        @if ($bisaDiubah)
            <x-card id="tambah-nilai" class="flex flex-col gap-4">
                <h2 class="text-xl font-bold tracking-tight">{{ $edit ? 'Edit' : 'Tambah' }} {{ strtolower($label) }}</h2>
                <form method="post" action="{{ route('admin.master.simpan', [$tabel, $edit?->id]) }}" class="flex flex-col gap-4">
                    @csrf
                    <x-field label="Nama nilai" name="nama" required maxlength="50" placeholder="Contoh: Keuangan" :value="old('nama', $edit?->nama)" hint="Nama harus unik dalam kategori ini." />
                    <x-note tone="info">Nilai aktif langsung muncul sebagai pilihan di formulir.</x-note>
                    <div class="grid grid-cols-2 gap-3">
                        <x-button variant="ghost" :href="route('admin.master', ['tabel' => $tabel])">Batal</x-button>
                        <x-button type="submit">Simpan</x-button>
                    </div>
                </form>
            </x-card>
        @else
            <x-note tone="info">{{ $label }} menentukan alur dan tampilan sistem, sehingga tidak dapat diubah dari halaman ini.</x-note>
        @endif
    </div>
</x-layouts.app>

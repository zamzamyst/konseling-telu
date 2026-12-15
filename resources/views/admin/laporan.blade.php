{{-- Laporan yang sudah dikirim konselor; tanpa persetujuan admin --}}
<x-layouts.app title="Laporan Konseling" role="admin" active="laporan">
    <x-page-header title="Laporan Konseling" subtitle="Laporan yang dikirim konselor. Pilih konselor untuk melihat laporannya saja." />

    <form method="get" action="{{ route('admin.laporan') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-field type="search" label="Cari mahasiswa" name="cari" :value="$filter['cari'] ?? ''" placeholder="Nama atau NIM" maxlength="100" onchange="this.form.submit()" class="sm:col-span-2 xl:col-span-4" />
        <x-field type="select" label="Konselor" name="konselor" :value="$filter['konselor'] ?? ''" onchange="this.form.submit()"
            :options="['' => 'Semua konselor'] + $konselorList->mapWithKeys(fn ($k) => [$k->id => $k->pengguna->nama])->all()" />
        <x-field type="select" label="Urutkan" name="urut" :value="$urut" onchange="this.form.submit()"
            :options="['kirim_baru' => 'Terakhir dikirim', 'kirim_lama' => 'Paling lama dikirim', 'sesi_baru' => 'Tanggal sesi terbaru', 'sesi_lama' => 'Tanggal sesi terlama']" />
        <x-field label="Sesi dari tanggal" name="dari" type="date" :value="$filter['dari'] ?? ''" onchange="this.form.submit()" />
        <x-field label="Sampai tanggal" name="sampai" type="date" :value="$filter['sampai'] ?? ''" onchange="this.form.submit()" />
        <noscript><x-button type="submit" variant="secondary">Terapkan</x-button></noscript>
    </form>

    <form id="zip" method="post" action="{{ route('admin.laporan.zip') }}" data-download class="flex flex-wrap items-center justify-between gap-3">
        @csrf
        <label class="flex h-11 cursor-pointer items-center gap-3 text-sm font-semibold">
            <input type="checkbox" data-pilih-semua class="size-5 accent-primary">Pilih semua di halaman ini
        </label>
        <x-button type="submit" variant="secondary" data-unduh-zip><x-icon name="download" class="size-4" />Unduh ZIP</x-button>
    </form>

    <x-table>
        <x-slot:head>
            <th><span class="sr-only">Pilih</span></th><th>Mahasiswa</th><th>Konselor</th><th>Tanggal sesi</th><th>Kategori</th><th>Urgensi</th><th>Dikirim</th><th class="text-right">Aksi</th>
        </x-slot:head>
        @forelse ($daftar as $l)
            <tr>
                <td><input type="checkbox" name="laporan[]" value="{{ $l->id }}" form="zip" data-pilih class="size-5 accent-primary" aria-label="Pilih laporan {{ $l->registrasi->mahasiswa->nama }}"></td>
                <td><x-person :name="$l->registrasi->mahasiswa->nama" :meta="$l->registrasi->mahasiswa->nim" /></td>
                <td>{{ $l->registrasi->slot->konselor->pengguna->nama }}</td>
                <td>{{ $l->registrasi->slot->mulai->translatedFormat('j M Y') }}</td>
                <td>{{ $l->kategoriKeluhan->nama }}</td>
                <td><x-urgency-badge :level="$l->tingkatUrgensi->nama" /></td>
                <td>{{ $l->waktuStatus('Diajukan')?->translatedFormat('j M Y, H.i') ?? '—' }}</td>
                <td class="text-right">
                    <div class="inline-flex gap-2">
                        <x-button variant="ghost" :href="route('admin.laporan.lihat', $l)">Lihat</x-button>
                        <x-button variant="secondary" :href="route('admin.laporan.pdf', $l)" aria-label="Unduh PDF laporan {{ $l->registrasi->mahasiswa->nama }}"><x-icon name="download" class="size-4" />PDF</x-button>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-text-secondary">Tidak ada laporan yang cocok dengan pencarian atau filter ini.</td></tr>
        @endforelse
    </x-table>
    {{ $daftar->links() }}
</x-layouts.app>

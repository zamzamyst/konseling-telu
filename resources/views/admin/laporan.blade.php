{{-- Laporan yang sudah dikirim konselor; tanpa persetujuan admin --}}
<x-layouts.app title="Laporan Konseling" role="admin" active="laporan">
    <x-page-header title="Laporan Konseling" subtitle="Laporan yang dikirim konselor. Pilih konselor untuk melihat laporannya saja." />

    <form method="get" action="{{ route('admin.laporan') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-field type="select" label="Konselor" name="konselor" :value="$filter['konselor'] ?? ''" onchange="this.form.submit()"
            :options="['' => 'Semua konselor'] + $konselorList->mapWithKeys(fn ($k) => [$k->id => $k->pengguna->nama])->all()" />
        <x-field type="select" label="Urutkan" name="urut" :value="$urut" onchange="this.form.submit()"
            :options="['kirim_baru' => 'Terakhir dikirim', 'kirim_lama' => 'Paling lama dikirim', 'sesi_baru' => 'Tanggal sesi terbaru', 'sesi_lama' => 'Tanggal sesi terlama']" />
        <x-field label="Sesi dari tanggal" name="dari" type="date" :value="$filter['dari'] ?? ''" onchange="this.form.submit()" />
        <x-field label="Sampai tanggal" name="sampai" type="date" :value="$filter['sampai'] ?? ''" onchange="this.form.submit()" />
        <noscript><x-button type="submit" variant="secondary">Terapkan</x-button></noscript>
    </form>

    <x-table>
        <x-slot:head>
            <th>Mahasiswa</th><th>Konselor</th><th>Tanggal sesi</th><th>Kategori</th><th>Urgensi</th><th>Dikirim</th><th class="text-right">Aksi</th>
        </x-slot:head>
        @forelse ($daftar as $l)
            <tr>
                <td><x-person :name="$l->registrasi->mahasiswa->nama" :meta="$l->registrasi->mahasiswa->nim" /></td>
                <td>{{ $l->registrasi->slot->konselor->pengguna->nama }}</td>
                <td>{{ $l->registrasi->slot->mulai->translatedFormat('j M Y') }}</td>
                <td>{{ $l->kategoriKeluhan->nama }}</td>
                <td><x-urgency-badge :level="$l->tingkatUrgensi->nama" /></td>
                <td>{{ $l->waktuStatus('Diajukan')?->translatedFormat('j M Y, H.i') ?? '—' }}</td>
                <td class="text-right"><x-button variant="ghost" :href="route('admin.laporan.lihat', $l)">Lihat</x-button></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-text-secondary">Tidak ada laporan yang cocok.</td></tr>
        @endforelse
    </x-table>
    {{ $daftar->links() }}
</x-layouts.app>

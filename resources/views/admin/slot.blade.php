{{-- Figma: Admin / Kelola Jadwal & Slot (11:826) --}}
@php
    $konselorOpsi = $konselorList->where('aktif', true)->mapWithKeys(fn ($k) => [$k->id => $k->pengguna->nama])->all();
    $jam = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
    $filter = ['konselor' => request('konselor'), 'minggu' => $minggu->toDateString()];
@endphp
<x-layouts.app title="Kelola Slot Jadwal" role="admin" active="slot">
    <x-page-header title="Kelola Slot Jadwal" subtitle="Buat slot konseling untuk setiap konselor. Slot yang sudah terisi tidak dapat diubah.">
        <x-button href="#tambah-slot">Tambah Slot</x-button>
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="flex flex-col gap-4">
            <form method="get" action="{{ route('admin.slot') }}" class="grid gap-4 sm:grid-cols-2">
                <x-field type="select" label="Konselor" name="konselor" :value="request('konselor', '')" onchange="this.form.submit()"
                    :options="['' => 'Semua konselor'] + $konselorList->mapWithKeys(fn ($k) => [$k->id => $k->pengguna->nama])->all()" />
                <x-field type="select" label="Minggu" name="minggu" :value="$minggu->toDateString()" onchange="this.form.submit()" :options="$mingguList->all()" />
                <noscript><x-button type="submit" variant="secondary">Terapkan</x-button></noscript>
            </form>
            <x-table>
                <x-slot:head>
                    <th>Konselor</th><th>Tanggal</th><th>Waktu</th><th>Status</th><th>Pendaftar</th><th class="text-right">Aksi</th>
                </x-slot:head>
                @forelse ($slots as $s)
                    @php $status = $s->registrasiAktif ? ['info', 'Terisi'] : ($s->aktif ? ['success', 'Tersedia'] : ['neutral', 'Nonaktif']); @endphp
                    <tr>
                        <td>{{ preg_replace('/,.*$/', '', $s->konselor->pengguna->nama) }}</td>
                        <td>{{ $s->mulai->translatedFormat('D, j M') }}</td>
                        <td>{{ $s->mulai->format('H.i') }}–{{ $s->selesai->format('H.i') }}</td>
                        <td><x-badge :tone="$status[0]">{{ $status[1] }}</x-badge></td>
                        <td>{{ $s->registrasiAktif?->mahasiswa->nama ?? '—' }}</td>
                        <td class="text-right text-[13px] font-semibold">
                            @if ($s->registrasiAktif)
                                <span class="text-xs font-normal text-text-disabled">Tidak dapat diubah</span>
                            @else
                                <form method="post" action="{{ route('admin.slot.status', $s) }}" class="inline-flex items-center gap-3">
                                    @csrf
                                    @if ($s->aktif)
                                        <a href="{{ route('admin.slot', [...$filter, 'edit' => $s->id]) }}#tambah-slot" class="-my-3 inline-block py-3 leading-5 text-primary">Ubah</a>
                                        <button type="submit" class="-my-3 py-3 text-text-secondary">Nonaktifkan</button>
                                    @else
                                        <button type="submit" class="-my-3 inline-block py-3 leading-5 text-primary">Aktifkan</button>
                                    @endif
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-text-secondary">Tidak ada slot pada minggu ini.</td></tr>
                @endforelse
            </x-table>
            {{ $slots->links() }}
        </div>

        <x-card id="tambah-slot" class="flex flex-col gap-4">
            <h2 class="text-xl font-bold tracking-tight">{{ $edit ? 'Ubah slot' : 'Tambah slot' }}</h2>
            <form method="post" action="{{ route('admin.slot.simpan', $edit) }}" class="flex flex-col gap-4">
                @csrf
                <x-field type="select" label="Konselor" name="konselor_id" required :options="$konselorOpsi" :value="old('konselor_id', $edit?->konselor_id)" placeholder="Pilih konselor" />
                <x-field label="Tanggal" name="tanggal" type="date" required :min="now()->toDateString()" :value="old('tanggal', $edit?->mulai->toDateString())" />
                <div class="grid grid-cols-2 gap-3">
                    <x-field type="select" label="Jam mulai" name="jam_mulai" required :options="array_combine($jam, str_replace(':', '.', $jam))" :value="old('jam_mulai', $edit?->mulai->format('H:i') ?? '09:00')" />
                    <x-field type="select" label="Jam selesai" name="jam_selesai" required :options="array_combine($jam, str_replace(':', '.', $jam))" :value="old('jam_selesai', $edit?->selesai->format('H:i') ?? '10:00')" />
                </div>
                <x-field type="select" label="Lokasi" name="lokasi" required :value="old('lokasi', $edit?->lokasi)" :options="['Onsite, Ruang Konseling']" />
                <x-note tone="info">Sistem menolak slot yang bertabrakan dengan slot lain milik konselor yang sama.</x-note>
                <div class="grid grid-cols-2 gap-3">
                    <x-button variant="ghost" :href="route('admin.slot', $filter)">Batal</x-button>
                    <x-button type="submit">Simpan Slot</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>

{{-- Figma: Admin / Kelola Jadwal & Slot (11:826) --}}
<x-layouts.app title="Kelola Slot Jadwal" role="admin" active="slot">
    <x-page-header title="Kelola Slot Jadwal" subtitle="Buat slot konseling untuk setiap konselor. Slot yang sudah terisi tidak dapat diubah.">
        <x-button :href="route('admin.slot.baru')">Tambah Slot</x-button>
    </x-page-header>

        <div class="flex min-w-0 flex-col gap-4">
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
                        <td>{{ $s->konselor->pengguna->nama }}</td>
                        <td><span class="md:hidden">{{ $s->mulai->translatedFormat('D, j M') }}</span><span class="hidden md:inline">{{ $s->mulai->translatedFormat('l, j M') }}</span></td>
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
                                        <a href="{{ route('admin.slot.ubah', $s) }}" class="-my-3 inline-block py-3 leading-5 text-primary">Edit</a>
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
</x-layouts.app>

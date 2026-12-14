{{-- Figma: Mahasiswa / Riwayat Konseling (8:232) + state Batalkan Sesi (9:581) --}}
@php
    $statusBadge = ['terjadwal' => ['info', 'Terjadwal'], 'selesai' => ['success', 'Selesai'], 'dibatalkan' => ['neutral', 'Dibatalkan']];
    $hitung = fn ($s) => $semua->filter(fn ($r) => $r->statusSesi() === $s)->count();
    $tabs = [null => 'Semua ('.$semua->count().')', 'terjadwal' => 'Mendatang ('.$hitung('terjadwal').')', 'selesai' => 'Selesai ('.$hitung('selesai').')', 'dibatalkan' => 'Dibatalkan ('.$hitung('dibatalkan').')'];
@endphp
<x-layouts.app title="Riwayat Konseling" role="mahasiswa" active="riwayat">
    <x-page-header title="Riwayat Konseling" subtitle="Semua sesi Anda. Hasil konseling bisa diminta ke admin setelah laporannya selesai diproses." />

    <x-filter-tabs :items="$tabs" :active="$tab" route="mahasiswa.riwayat" param="status" />

    <x-table>
        <x-slot:head>
            <th>Tanggal sesi</th><th>Konselor</th><th>Layanan</th><th>Lokasi</th><th>Status sesi</th><th class="text-right">Aksi</th>
        </x-slot:head>
        @forelse ($daftar as $r)
            @php $status = $r->statusSesi(); @endphp
            <tr>
                <td><x-person :name="$r->slot->mulai->translatedFormat('l, j M Y')" :meta="$r->slot->mulai->format('H.i').'–'.$r->slot->selesai->format('H.i').' WIB'" /></td>
                <td>{{ $r->slot->konselor->pengguna->nama }}</td>
                <td>{{ $r->jenisLayanan->nama }}</td>
                <td><x-lokasi :sesi="$r" /></td>
                <td><x-badge :tone="$statusBadge[$status][0]">{{ $statusBadge[$status][1] }}</x-badge></td>
                <td class="text-right">
                    @if ($status === 'terjadwal')
                        <div class="inline-flex flex-col items-end gap-1.5">
                            <div class="inline-flex flex-wrap justify-end gap-2">
                                <x-button variant="ghost" :href="route('mahasiswa.sesi', $r)">Lihat</x-button>
                                @if ($r->bisaDibatalkan())
                                    <x-button variant="ghost" :href="route('mahasiswa.riwayat', ['batal' => $r->id])">Batalkan</x-button>
                                @endif
                            </div>
                            @if ($r->bisaDibatalkan())
                                <span class="text-[11px] text-text-secondary">Batas: {{ $r->batasPembatalan()->translatedFormat('j M Y, H.i') }}</span>
                            @endif
                        </div>
                    @elseif ($status === 'selesai' && ! $r->laporan?->terkirim())
                        <div class="inline-flex flex-col items-end gap-1.5">
                            <x-badge tone="warning">Hasil sedang diproses</x-badge>
                            <span class="text-[11px] text-text-secondary">Bisa diminta setelah laporan selesai</span>
                        </div>
                    @elseif ($status === 'selesai' && $r->permintaanHasil)
                        <div class="inline-flex flex-col items-end gap-1.5">
                            <x-badge tone="success">Permintaan terkirim</x-badge>
                            <span class="text-[11px] text-text-secondary">{{ $r->permintaanHasil->diajukan_pada->translatedFormat('j M Y, H.i') }}</span>
                        </div>
                    @elseif ($status === 'selesai')
                        <form method="post" action="{{ route('mahasiswa.minta', $r) }}">
                            @csrf
                            <x-button type="submit" variant="secondary">Minta Hasil Konseling</x-button>
                        </form>
                    @else
                        <span class="text-text-disabled">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-text-secondary">Belum ada sesi pada kategori ini.</td></tr>
        @endforelse
    </x-table>
    {{ $daftar->links() }}

    <div class="flex flex-col gap-2">
        <x-note tone="info">Pembatalan paling lambat sehari sebelum sesi, sebelum pukul 00.00. Contoh: sesi hari Rabu dapat dibatalkan sampai Selasa pukul 23.59. Slot yang dibatalkan akan dibuka kembali untuk mahasiswa lain.</x-note>
        <x-note tone="primary">Hasil konseling bersifat rahasia. Setelah Anda mengajukan permintaan, admin mengirimkannya lewat jalur pribadi.</x-note>
    </div>

    <x-slot:modal>
        @if ($batal)
            <x-modal title="Batalkan sesi ini?" class="[&>h2]:ml-16 [&>p]:ml-16">
                <x-slot:icon>
                    <span class="float-left mr-4 flex size-12 items-center justify-center rounded-full bg-warning-subtle text-warning"><x-icon name="alert" class="size-6" /></span>
                </x-slot:icon>
                <p class="mt-1 text-sm leading-[21px] text-text-secondary">Slot akan dibuka kembali untuk mahasiswa lain. Pembatalan tidak dapat diurungkan.</p>
                <dl class="clear-both mt-4 divide-y divide-border">
                    @foreach ([
                        'Tanggal' => $batal->slot->mulai->translatedFormat('l, j M Y'),
                        'Waktu' => $batal->slot->mulai->format('H.i').'–'.$batal->slot->selesai->format('H.i').' WIB',
                        'Konselor' => $batal->slot->konselor->pengguna->nama,
                    ] as $term => $value)
                        <div class="flex justify-between gap-4 py-2.5 text-[13px]">
                            <dt class="text-text-secondary">{{ $term }}</dt>
                            <dd class="text-right font-semibold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <form method="post" action="{{ route('mahasiswa.batalkan', $batal) }}" class="mt-4 flex justify-end gap-3">
                    @csrf
                    <x-button variant="ghost" :href="route('mahasiswa.riwayat')">Kembali</x-button>
                    <x-button type="submit">Ya, Batalkan</x-button>
                </form>
            </x-modal>
        @endif
    </x-slot:modal>
</x-layouts.app>

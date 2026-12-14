@php
    $terkirim = (bool) $r->laporan?->terkirim();
    $waktu = fn ($t) => $t?->translatedFormat('j M Y, H.i');
    // [judul, keterangan, sudah terjadi]
    $tahap = [
        ['Mendaftar sesi', $waktu($r->created_at), true],
        ['Jadwal sesi', $waktu($r->slot->mulai), $r->slot->mulai->isPast()],
        ['Laporan dikirim konselor', $terkirim ? ($waktu($r->laporan->waktuStatus('Diajukan')) ?? 'Sudah dikirim') : 'Belum dikirim', $terkirim],
        ['Meminta hasil', $waktu($permintaan->diajukan_pada), true],
    ];
@endphp
<x-layouts.app title="Riwayat Konseling" role="admin" active="permintaan">
    <x-page-header title="Riwayat Konseling" :subtitle="$terkirim ? 'Laporan sudah tersedia. Unduh PDF lalu kirim ke mahasiswa.' : 'PDF bisa diunduh setelah konselor mengirim laporan sesi ini.'">
        <x-slot:breadcrumb><x-back :href="route('admin.permintaan')" /></x-slot:breadcrumb>
        @if ($terkirim)
            <x-button :href="route('admin.laporan.pdf', $r->laporan)" class="self-end"><x-icon name="download" class="size-4" />Unduh PDF</x-button>
        @else
            <x-button disabled class="self-end">Unduh PDF</x-button>
        @endif
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-card class="flex items-center gap-4">
                <x-avatar :initials="$r->mahasiswa->inisial()" tone="dark" />
                <div class="min-w-0">
                    <h2 class="text-xl font-bold tracking-tight">{{ $r->mahasiswa->nama }}</h2>
                    <p class="text-sm text-text-secondary">NIM {{ $r->mahasiswa->nim }}</p>
                    <p class="text-sm break-words text-text-secondary">{{ $r->mahasiswa->email }}</p>
                </div>
            </x-card>

            <x-card class="flex flex-col gap-2">
                <h2 class="text-sm font-medium text-text-secondary">Detail sesi</h2>
                <dl class="divide-y divide-border">
                    @foreach ([
                        'Tanggal' => $r->slot->mulai->translatedFormat('l, j F Y'),
                        'Jam' => $r->slot->mulai->format('H.i').'–'.$r->slot->selesai->format('H.i').' WIB',
                        'Konselor' => $r->slot->konselor->pengguna->nama,
                        'Jenis layanan' => $r->jenisLayanan->nama,
                        'Lokasi' => $r->lokasi(),
                    ] as $term => $value)
                        <div class="grid gap-1 py-3 text-sm sm:grid-cols-[160px_1fr] sm:gap-4">
                            <dt class="text-text-secondary">{{ $term }}</dt>
                            <dd class="font-semibold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>
        </div>

        <x-card tone="solid" class="flex flex-col gap-4">
            <h2 class="text-sm font-medium text-text-secondary">Perjalanan sesi</h2>
            <ol class="flex flex-col">
                @foreach ($tahap as [$judul, $ket, $selesai])
                    <li class="relative flex gap-3 pb-5 last:pb-0 [&:not(:last-child)]:before:absolute [&:not(:last-child)]:before:top-7 [&:not(:last-child)]:before:bottom-1 [&:not(:last-child)]:before:left-[11px] [&:not(:last-child)]:before:w-px [&:not(:last-child)]:before:bg-border-strong">
                        <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full', 'bg-primary text-text-on-primary' => $selesai, 'bg-surface-muted ring-1 ring-inset ring-border-strong' => ! $selesai])>
                            @if ($selesai)<x-icon name="check" class="size-3.5" />@endif
                        </span>
                        <span class="flex flex-col">
                            <span class="text-[13px] font-semibold">{{ $judul }}</span>
                            <span class="text-xs text-text-secondary">{{ $ket }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </x-card>
    </div>
</x-layouts.app>

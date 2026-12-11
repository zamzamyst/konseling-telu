{{-- Figma: Mahasiswa / Beranda (8:118) --}}
<x-layouts.app title="Beranda" role="mahasiswa" active="beranda">
    <x-page-header :title="'Halo, '.strtok($user->nama, ' ')" subtitle="Kelola jadwal konseling dan lihat hasilnya di sini.">
        <x-button :href="route('mahasiswa.registrasi')" arrow>Daftar konseling</x-button>
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
        @if ($sesi)
            @php
                $mulai = $sesi->slot->mulai;
                $hari = (int) now()->startOfDay()->diffInDays($mulai->copy()->startOfDay());
            @endphp
            <x-card tone="dark" class="relative flex min-w-0 flex-col gap-7 overflow-hidden sm:p-9">
                <span aria-hidden="true" class="pointer-events-none absolute -right-6 -bottom-10 text-[180px] leading-none font-light tracking-tighter text-white/[.06] select-none">{{ $mulai->format('d') }}</span>
                <div class="relative flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-sm font-medium text-text-on-primary/75">Sesi terdekat</h2>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/12 px-3 py-1 text-xs font-semibold ring-1 ring-inset ring-white/20">
                        <span class="size-[7px] animate-pulse-dot rounded-full bg-success-subtle"></span>Terjadwal, {{ $hari === 0 ? 'hari ini' : ($hari === 1 ? 'besok' : $hari.' hari lagi') }}
                    </span>
                </div>

                <div class="relative flex flex-wrap items-end gap-x-8 gap-y-4">
                    <div class="flex items-end gap-4">
                        <span class="text-[64px] leading-[.8] font-bold tracking-tighter tabular-nums">{{ $mulai->format('j') }}</span>
                        <span class="flex flex-col pb-1">
                            <b class="text-2xl font-bold tracking-tight">{{ $mulai->translatedFormat('F Y') }}</b>
                            <small class="text-sm text-text-on-primary/75">{{ $mulai->translatedFormat('l') }}</small>
                        </span>
                    </div>
                    <div class="flex flex-col pb-1 sm:border-l sm:border-white/20 sm:pl-8">
                        <b class="text-2xl font-bold tracking-tight tabular-nums">{{ $mulai->format('H.i') }}–{{ $sesi->slot->selesai->format('H.i') }} WIB</b>
                        <small class="text-sm text-text-on-primary/75">{{ $sesi->lokasi() }}</small>
                    </div>
                </div>

                <div class="relative flex items-center gap-3 rounded-lg bg-white/10 p-3.5 ring-1 ring-inset ring-white/15">
                    <x-avatar :initials="$sesi->slot->konselor->pengguna->inisial()" tone="glass" />
                    <span class="flex min-w-0 flex-col gap-0.5">
                        <b class="truncate text-[13px]">{{ $sesi->slot->konselor->pengguna->nama }}</b>
                        <small class="text-xs text-text-on-primary/75">Konselor, layanan {{ $sesi->jenisLayanan->nama }}</small>
                    </span>
                </div>

                <div class="relative flex flex-wrap items-center justify-between gap-4">
                    @if ($sesi->bisaDibatalkan())
                        <p class="max-w-[46ch] text-xs leading-relaxed text-text-on-primary/75">Bisa dibatalkan sampai {{ $sesi->batasPembatalan()->translatedFormat('l, j F \p\u\k\u\l H.i') }} WIB (12 jam sebelum sesi).</p>
                    @endif
                    <div class="ml-auto flex flex-wrap gap-3">
                        @if ($sesi->bisaDibatalkan())
                            <x-button variant="outline-light" :href="route('mahasiswa.riwayat', ['batal' => $sesi->id])">Batalkan sesi</x-button>
                        @endif
                        <x-button variant="light" :href="route('mahasiswa.riwayat')" arrow>Lihat riwayat</x-button>
                    </div>
                </div>
            </x-card>
        @else
            <x-card tone="dark" class="relative flex min-w-0 flex-col items-start gap-4 overflow-hidden sm:p-9">
                <x-icon name="calendar-plus" class="pointer-events-none absolute -right-6 -bottom-8 size-48 text-white/[.07]" />
                <h2 class="relative text-sm font-medium text-text-on-primary/75">Sesi terdekat</h2>
                <p class="relative max-w-[18ch] text-[28px] leading-[1.1] font-bold tracking-tight sm:text-[32px]">Belum ada sesi terjadwal.</p>
                <p class="relative max-w-[52ch] text-sm leading-relaxed text-text-on-primary/75">Kalau ada yang ingin dibicarakan, pilih konselor dan jam yang masih kosong. Pendaftaran hanya butuh satu menit.</p>
                <x-button variant="light" :href="route('mahasiswa.registrasi')" arrow class="relative mt-2">Pilih jadwal</x-button>
            </x-card>
        @endif

        <div class="flex flex-col gap-5">
            <x-card class="flex flex-col gap-4">
                <h2 class="text-sm font-medium text-text-secondary">Hasil konseling terbaru</h2>
                @if ($hasil)
                    <div class="flex items-start gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-primary-subtle text-primary"><x-icon name="file-check" /></span>
                        <x-person :name="$hasil->kategoriKeluhan->nama" :meta="$hasil->registrasi->slot->mulai->translatedFormat('j M Y').', '.$hasil->registrasi->slot->konselor->pengguna->nama" />
                        <x-badge tone="success" class="ml-auto">Tersedia</x-badge>
                    </div>
                    <x-button variant="secondary" :href="route('mahasiswa.hasil', $hasil)" arrow class="w-full">Lihat hasil</x-button>
                @else
                    <p class="text-[13px] leading-relaxed text-text-secondary">Belum ada hasil. Hasil muncul di sini setelah laporan konselor disetujui admin.</p>
                @endif
            </x-card>

            <x-card class="flex flex-col gap-4">
                <h2 class="text-sm font-medium text-text-secondary">Alur konseling</h2>
                <ol class="flex flex-col">
                    @foreach ([
                        ['Daftar jadwal', 'Pilih konselor dan slot yang tersedia.'],
                        ['Ikuti sesi', 'Datang ke Ruang Konseling sesuai jadwal.'],
                        ['Unduh hasil', 'Hasil tersedia setelah laporan disetujui admin.'],
                    ] as $i => [$step, $desc])
                        <li class="relative flex gap-3 pb-5 last:pb-0 [&:not(:last-child)]:before:absolute [&:not(:last-child)]:before:top-8 [&:not(:last-child)]:before:bottom-1 [&:not(:last-child)]:before:left-[15px] [&:not(:last-child)]:before:w-px [&:not(:last-child)]:before:bg-linear-to-b [&:not(:last-child)]:before:from-primary/50 [&:not(:last-child)]:before:to-transparent">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-semibold text-text-on-primary">{{ $i + 1 }}</span>
                            <span class="flex flex-col pt-1">
                                <span class="text-[13px] font-semibold">{{ $step }}</span>
                                <span class="text-xs text-text-secondary">{{ $desc }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>
    </div>
</x-layouts.app>

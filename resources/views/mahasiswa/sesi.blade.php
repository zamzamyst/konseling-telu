<x-layouts.app title="Detail Sesi" role="mahasiswa" active="riwayat">
    <x-page-header title="Detail Sesi" subtitle="Rincian registrasi sesi konseling Anda.">
        <x-slot:breadcrumb><x-back :href="route('mahasiswa.riwayat')" /></x-slot:breadcrumb>
    </x-page-header>

    <x-card class="flex max-w-[720px] flex-col gap-4">
        <dl class="divide-y divide-border">
            @foreach ([
                'Tanggal' => $sesi->slot->mulai->translatedFormat('l, j F Y'),
                'Jam' => $sesi->slot->mulai->format('H.i').'–'.$sesi->slot->selesai->format('H.i').' WIB',
                'Konselor' => $sesi->slot->konselor->pengguna->nama,
                'Jenis layanan' => $sesi->jenisLayanan->nama,
                'Didaftarkan' => $sesi->created_at->translatedFormat('j M Y, H.i'),
                'Lokasi' => null,
            ] as $term => $value)
                <div class="grid gap-1 py-3 text-sm sm:grid-cols-[160px_1fr] sm:items-center sm:gap-4">
                    <dt class="text-text-secondary">{{ $term }}</dt>
                    <dd class="font-semibold">@if ($term === 'Lokasi')<x-lokasi :sesi="$sesi" />@else{{ $value }}@endif</dd>
                </div>
            @endforeach
        </dl>
        @if ($sesi->bisaDibatalkan())
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-text-secondary">Bisa dibatalkan sampai {{ $sesi->batasPembatalan()->translatedFormat('l, j M Y, H.i') }} WIB.</p>
                <x-button variant="ghost" :href="route('mahasiswa.riwayat', ['batal' => $sesi->id])">Batalkan sesi</x-button>
            </div>
        @endif
    </x-card>
</x-layouts.app>

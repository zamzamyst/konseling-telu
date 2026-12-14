<x-layouts.app title="Detail Permintaan" role="admin" active="permintaan">
    <x-page-header title="Detail Permintaan Hasil" :subtitle="'Diajukan mahasiswa pada '.$permintaan->diajukan_pada->translatedFormat('j M Y, H.i').'.'">
        <x-slot:breadcrumb><x-back :href="route('admin.permintaan')" /></x-slot:breadcrumb>
        @if ($r->laporan?->terkirim())
            <x-button variant="secondary" :href="route('admin.laporan.pdf', $r->laporan)" class="self-end"><x-icon name="download" class="size-4" />Unduh PDF</x-button>
        @else
            <x-button disabled class="self-end">Unduh PDF</x-button>
        @endif
    </x-page-header>

    <x-card>
        <dl class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                'Mahasiswa' => $r->mahasiswa->nama, 'NIM' => $r->mahasiswa->nim, 'Email' => $r->mahasiswa->email,
                'Konselor' => $r->slot->konselor->pengguna->nama,
                'Waktu sesi' => $r->slot->mulai->translatedFormat('l, j M Y · H.i').'–'.$r->slot->selesai->format('H.i'),
                'Jenis layanan' => $r->jenisLayanan->nama, 'Lokasi' => $r->lokasi(),
                'Didaftarkan' => $r->created_at->translatedFormat('j M Y, H.i'),
                'Laporan' => $r->laporan?->terkirim() ? 'Terkirim '.$r->laporan->waktuStatus('Diajukan')?->translatedFormat('j M Y') : 'Belum dikirim konselor',
            ] as $term => $value)
                <div class="flex flex-col gap-1.5">
                    <dt class="text-xs text-text-secondary">{{ $term }}</dt>
                    <dd class="text-sm font-semibold break-words">{{ $value ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </x-card>
</x-layouts.app>

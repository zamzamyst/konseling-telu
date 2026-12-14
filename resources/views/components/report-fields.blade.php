{{-- Isi laporan SOAP versi baca saja. $internal=false menyembunyikan tingkat urgensi (untuk mahasiswa) --}}
@props(['report', 'internal' => true, 'ringkasan' => true])
<div class="flex flex-col gap-6">
    @if ($ringkasan)
    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (array_filter([
            'Tanggal laporan' => $report['tanggal_laporan'],
            'Jenis layanan' => $report['jenis_layanan'],
            'Kategori keluhan' => $report['kategori_keluhan'],
            'Tingkat urgensi' => $internal ? $report['tingkat_urgensi'] : null,
        ]) as $term => $value)
            <div class="flex flex-col gap-2">
                <dt class="text-xs text-text-secondary">{{ $term }}</dt>
                <dd class="text-sm font-semibold">
                    @if ($term === 'Tingkat urgensi')
                        <x-urgency-badge :level="$value" />
                    @else
                        {{ $value }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
    @endif
    @foreach ([
        'Keluhan utama' => ['keluhan_utama', 'Subjective'],
        'Hasil observasi' => ['hasil_observasi', 'Objective'],
        'Rencana tindak lanjut' => ['rencana_tindak_lanjut', 'Plan'],
    ] as $label => [$key, $soap])
        <section class="flex flex-col gap-2">
            <h3 class="text-[13px] font-semibold leading-4">{{ $label }} <span class="font-normal text-text-secondary">· {{ $soap }}</span></h3>
            <p class="max-w-[75ch] whitespace-pre-line rounded-lg bg-surface/80 px-4 py-3.5 text-sm leading-[1.65] ring-1 ring-inset ring-white">{{ $report[$key] ?: '—' }}</p>
        </section>
    @endforeach
</div>

{{-- Dashboard layanan (khusus admin). Semua angka agregat: tanpa nama, NIM, atau isi keluhan mahasiswa --}}
@php
    use App\Support\Statistik;
    $ada = $s['terlaksana'] + array_sum($s['kategori']) > 0;
    $maksBulan = max(1, ...$s['sesi']);
@endphp
<x-layouts.app title="Dashboard" role="admin" active="dashboard">
    <x-page-header title="Dashboard"
        :subtitle="'Gambaran pemakaian layanan dan kebutuhan mahasiswa. Periode '.$dari->translatedFormat('F Y').' – '.$sampai->translatedFormat('F Y').'.'" />

    <x-filter-tabs :items="Statistik::RENTANG" :active="$rentang" route="admin.dashboard" param="rentang" />

    @if (! $ada)
        <x-note tone="info">Belum ada sesi, slot, atau laporan pada periode ini. Pilih rentang yang lebih panjang.</x-note>
    @else
        <x-card class="flex flex-col gap-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold tracking-tight">Sesi terlaksana per bulan</h2>
                    <p class="mt-1 text-[13px] text-text-secondary">Sesi aktif yang waktunya sudah lewat, dihitung dari tanggal sesi.</p>
                </div>
                <p class="flex items-baseline gap-2"><span data-count="{{ $s['terlaksana'] }}" class="text-4xl leading-none font-bold tracking-tighter tabular-nums">{{ $s['terlaksana'] }}</span><small class="text-sm text-text-secondary">sesi</small></p>
            </div>
            <div>
                <ol class="flex h-56 items-end gap-1 border-b border-border sm:gap-3" aria-label="Grafik sesi terlaksana per bulan">
                    @foreach ($s['bulan'] as $i => $b)
                        <li class="flex h-full min-w-0 flex-1 flex-col items-center justify-end" aria-label="{{ $b->translatedFormat('F Y') }}: {{ $s['sesi'][$i] }} sesi">
                            @if ($s['sesi'][$i] > 0)<small class="mb-0.5 text-center text-[10px] font-semibold tabular-nums sm:text-[11px]">{{ $s['sesi'][$i] }}</small>@endif
                            <span class="block w-full max-w-10 rounded-t-sm bg-primary" style="height: {{ round($s['sesi'][$i] / $maksBulan * 85, 1) }}%"></span>
                        </li>
                    @endforeach
                </ol>
                <ol class="flex gap-1 pt-2 text-center text-[10px] text-text-secondary sm:gap-3 sm:text-[11px]" aria-hidden="true">
                    @foreach ($s['bulan'] as $i => $b)
                        <li class="min-w-0 flex-1">{{ $b->translatedFormat('M') }}@if ($i === 0 || $b->month === 1)<br>{{ $b->year }}@endif</li>
                    @endforeach
                </ol>
            </div>
        </x-card>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-card class="flex flex-col gap-4">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Kategori keluhan</h2>
                <p class="mt-1 text-[13px] text-text-secondary">Topik yang paling sering dibawa mahasiswa. Kelompok kurang dari {{ Statistik::BATAS_KELOMPOK }} laporan digabung ke "Lainnya".</p>
            </div>
            @if ($s['kategori']) <x-bar-list :items="$s['kategori']" unit="laporan" /> @else <p class="text-[13px] text-text-secondary">Belum ada laporan.</p> @endif
        </x-card>
        <x-card class="flex flex-col gap-4">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Hari paling diminati</h2>
                <p class="mt-1 text-[13px] text-text-secondary">Jumlah pendaftaran aktif menurut hari sesi, termasuk sesi yang akan datang.</p>
            </div>
            @if (array_sum($s['hari'])) <x-bar-list :items="$s['hari']" unit="sesi" /> @else <p class="text-[13px] text-text-secondary">Belum ada pendaftaran.</p> @endif
        </x-card>
        </div>

        <x-note tone="primary" icon="lock">Dashboard hanya memuat angka gabungan. Nama, NIM, dan isi keluhan mahasiswa tidak ditampilkan di sini.</x-note>
    @endif
</x-layouts.app>

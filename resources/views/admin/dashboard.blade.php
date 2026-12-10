{{-- Dashboard layanan (khusus admin). Semua angka agregat: tanpa nama, NIM, atau isi keluhan mahasiswa --}}
@php
    use App\Support\Statistik;
    $persen = fn (?float $v) => $v === null ? '—' : number_format($v * 100, 0, ',', '.').'%';
    $ada = $s['terlaksana'] + $s['dibatalkan'] + $s['jumlahLaporan'] + $s['slot'] > 0;
    $maksBulan = max(1, ...$s['sesi'], ...$s['laporan']);
    $maksPanas = max(1, ...array_merge([0], ...array_map('array_values', $s['panas'] ?: [[]])));
    $hari = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];
@endphp
<x-layouts.app title="Dashboard" role="admin" active="dashboard">
    <x-page-header title="Dashboard"
        :subtitle="'Gambaran pemakaian layanan, kebutuhan mahasiswa, dan kecepatan peninjauan. Periode '.$dari->translatedFormat('F Y').' – '.$sampai->translatedFormat('F Y').'.'" />

    <x-filter-tabs :items="Statistik::RENTANG" :active="$rentang" route="admin.dashboard" param="rentang" />

    @if (! $ada)
        <x-note tone="info">Belum ada sesi, slot, atau laporan pada periode ini. Pilih rentang yang lebih panjang.</x-note>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <x-card tone="dark" class="flex flex-col gap-3">
                <h2 class="text-sm font-medium text-text-on-primary/75">Sesi terlaksana</h2>
                <p class="flex items-baseline gap-2"><span data-count="{{ $s['terlaksana'] }}" class="text-5xl leading-none font-bold tracking-tighter tabular-nums">{{ $s['terlaksana'] }}</span><small class="text-sm text-text-on-primary/75">sesi</small></p>
                <p class="text-[13px] leading-relaxed text-text-on-primary/75">Sesi aktif yang waktunya sudah lewat.</p>
            </x-card>
            <x-card class="flex flex-col gap-3">
                <h2 class="text-sm font-medium text-text-secondary">Slot terpakai</h2>
                <p class="text-5xl leading-none font-bold tracking-tighter tabular-nums">{{ $persen($s['utilisasi']) }}</p>
                <p class="text-[13px] leading-relaxed text-text-secondary">{{ $s['terisi'] }} dari {{ $s['slot'] }} slot yang sudah lewat terisi mahasiswa.</p>
            </x-card>
            <x-card class="flex flex-col gap-3">
                <h2 class="text-sm font-medium text-text-secondary">Pembatalan</h2>
                <p class="text-5xl leading-none font-bold tracking-tighter tabular-nums">{{ $persen($s['pembatalan']) }}</p>
                <p class="text-[13px] leading-relaxed text-text-secondary">{{ $s['dibatalkan'] }} pendaftaran dibatalkan mahasiswa.</p>
            </x-card>
            <x-card class="flex flex-col gap-3">
                <h2 class="text-sm font-medium text-text-secondary">Waktu tinjau</h2>
                <p class="flex items-baseline gap-2"><span class="text-5xl leading-none font-bold tracking-tighter tabular-nums">{{ $s['hariTinjau'] === null ? '—' : number_format($s['hariTinjau'], 1, ',', '.') }}</span><small class="text-sm text-text-secondary">hari</small></p>
                <p class="text-[13px] leading-relaxed text-text-secondary">
                    @if ($s['jumlahTinjau'] > 0) Rata-rata dari diajukan sampai disetujui ({{ $s['jumlahTinjau'] }} laporan). @else Belum ada laporan disetujui pada periode ini. @endif
                    Dikembalikan untuk revisi: {{ $persen($s['tingkatRevisi']) }}.
                </p>
            </x-card>
        </div>

        <x-card class="flex flex-col gap-4">
            <div>
                <h2 class="text-xl font-bold tracking-tight">Sesi dan laporan per bulan</h2>
                <p class="mt-1 text-[13px] text-text-secondary">Dihitung dari tanggal sesi. Laporan dibuat konselor setelah sesi, sehingga bulan terakhir bisa lebih rendah.</p>
            </div>
            <div>
                <ol class="flex h-56 items-end gap-1 border-b border-border sm:gap-3" aria-label="Grafik sesi terlaksana dan laporan per bulan">
                    @foreach ($s['bulan'] as $i => $b)
                        <li class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" aria-label="{{ $b->translatedFormat('F Y') }}: {{ $s['sesi'][$i] }} sesi, {{ $s['laporan'][$i] }} laporan">
                            <div class="flex h-full w-full items-end justify-center gap-0.5 sm:gap-1">
                                @foreach ([[$s['sesi'][$i], 'bg-primary'], [$s['laporan'][$i], 'bg-primary-border']] as [$v, $warna])
                                    <span class="flex h-full w-full max-w-6 flex-col justify-end">
                                        @if ($v > 0)<small class="mb-0.5 text-center text-[10px] font-semibold tabular-nums sm:text-[11px]">{{ $v }}</small>@endif
                                        <span class="block rounded-t-sm {{ $warna }}" style="height: {{ round($v / $maksBulan * 85, 1) }}%"></span>
                                    </span>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ol>
                <ol class="flex gap-1 pt-2 text-center text-[10px] text-text-secondary sm:gap-3 sm:text-[11px]" aria-hidden="true">
                    @foreach ($s['bulan'] as $i => $b)
                        <li class="min-w-0 flex-1">{{ $b->translatedFormat('M') }}@if ($i === 0 || $b->month === 1)<br>{{ $b->year }}@endif</li>
                    @endforeach
                </ol>
            </div>
            <ul class="flex flex-wrap gap-x-5 gap-y-2 text-xs text-text-secondary">
                <li class="flex items-center gap-2"><span class="h-3 w-5 rounded-full bg-primary"></span>Sesi terlaksana</li>
                <li class="flex items-center gap-2"><span class="h-3 w-5 rounded-full bg-primary-border"></span>Laporan</li>
            </ul>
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
                    <h2 class="text-xl font-bold tracking-tight">Tingkat urgensi</h2>
                    <p class="mt-1 text-[13px] text-text-secondary">Seberapa berat kasus yang dilaporkan konselor.</p>
                </div>
                @if ($s['urgensi']) <x-bar-list :items="$s['urgensi']" unit="laporan" :colors="['Rendah' => 'bg-info', 'Sedang' => 'bg-warning', 'Tinggi' => 'bg-danger']" /> @else <p class="text-[13px] text-text-secondary">Belum ada laporan.</p> @endif
            </x-card>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-card class="flex flex-col gap-4">
                <div>
                    <h2 class="text-xl font-bold tracking-tight">Slot terpakai per konselor</h2>
                    <p class="mt-1 text-[13px] text-text-secondary">Perbandingan slot yang terisi dengan slot yang dibuka. Ini gambaran beban kerja, bukan penilaian kinerja.</p>
                </div>
                @if ($s['konselor'])
                    <x-bar-list :rows="array_map(fn ($k) => [$k['nama'], $k['terisi'], $k['slot']], $s['konselor'])" />
                @else
                    <p class="text-[13px] text-text-secondary">Belum ada slot yang sudah lewat.</p>
                @endif
            </x-card>
            <x-card class="flex min-w-0 flex-col gap-4">
                <div>
                    <h2 class="text-xl font-bold tracking-tight">Hari dan jam paling diminati</h2>
                    <p class="mt-1 text-[13px] text-text-secondary">Jumlah sesi aktif menurut hari dan jam mulai. Warna pekat berarti ramai.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[22rem] border-separate border-spacing-1 text-center text-[11px]" aria-label="Jumlah sesi per hari dan jam">
                        <thead><tr><th></th>@foreach (range(8, 17) as $j)<th scope="col" class="font-medium text-text-secondary">{{ sprintf('%02d', $j) }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($hari as $no => $nama)
                                <tr>
                                    <th scope="row" class="pr-1 text-left font-medium text-text-secondary">{{ $nama }}</th>
                                    @foreach (range(8, 17) as $j)
                                        @php $n = $s['panas'][$no][$j] ?? 0; @endphp
                                        <td title="{{ $nama }}, {{ sprintf('%02d', $j) }}.00: {{ $n }} sesi" @class(['h-8 rounded-sm tabular-nums', 'bg-surface-muted' => $n === 0, 'font-semibold' => $n > 0, 'text-text-on-primary' => $n / $maksPanas > .5])
                                            @if ($n > 0) style="background: color-mix(in srgb, var(--color-primary) {{ round(15 + 85 * $n / $maksPanas) }}%, transparent)" @endif>{{ $n ?: '' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <x-note tone="primary" icon="lock">Dashboard hanya memuat angka gabungan. Nama, NIM, dan isi keluhan mahasiswa tidak ditampilkan di sini.</x-note>
    @endif
</x-layouts.app>

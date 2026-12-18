{{-- Batang mendatar tanpa library. items: [label => jumlah]; warna: [label => kelas bg] opsional; rows: [[label, terisi, total]] untuk mode utilisasi --}}
@props(['items' => [], 'unit' => '', 'colors' => [], 'rows' => null])
@php
    $rows ??= collect($items)->map(fn ($n, $label) => [$label, $n, null])->values()->all();
    $maks = max(1, ...array_map(fn ($r) => $r[2] ?? $r[1], $rows ?: [[null, 0, null]]));
    $total = array_sum(array_column($rows, 1));
@endphp
<ul {{ $attributes->class('flex flex-col gap-3') }}>
    @foreach ($rows as [$label, $n, $dari])
        @php $lebar = $dari !== null ? ($dari > 0 ? $n / $dari : 0) : $n / $maks; @endphp
        <li class="grid grid-cols-[minmax(0,8.5rem)_minmax(0,1fr)] items-center gap-x-3 gap-y-1 text-[13px] sm:grid-cols-[minmax(0,8.5rem)_minmax(4rem,1fr)_auto]">
            <span class="truncate text-text-secondary" title="{{ $label }}">{{ $label }}</span>
            <span class="h-2.5 overflow-hidden rounded-full bg-surface-muted"><span class="block h-full rounded-full {{ $colors[$label] ?? 'bg-primary' }}" style="width: {{ round($lebar * 100, 1) }}%"></span></span>
            <b class="col-start-2 font-semibold tabular-nums sm:col-start-auto sm:text-right">
                @if ($dari !== null)
                    {{ round($lebar * 100) }}%<small class="font-normal text-text-secondary"> · {{ $n }} dari {{ $dari }} slot</small>
                @else
                    {{ number_format($n, 0, ',', '.') }}{{ $unit !== '' ? ' '.$unit : '' }}<small class="font-normal text-text-secondary"> · {{ $total > 0 ? round($n / $total * 100) : 0 }}%</small>
                @endif
            </b>
        </li>
    @endforeach
</ul>

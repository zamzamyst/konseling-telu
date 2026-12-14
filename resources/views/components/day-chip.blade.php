{{-- state: null (bisa dipilih) | terdaftar (hari sesi Anda) | tutup (minggu yang sudah terisi) --}}
@props(['day', 'date', 'month', 'selected' => false, 'href' => '#', 'state' => null])
@php $tag = $state ? 'div' : 'a'; @endphp
<{{ $tag }} @if (! $state) href="{{ $href }}" @else aria-disabled="true" @endif @if ($selected) aria-current="date" @endif {{ $attributes->class([
    'flex flex-1 flex-col items-center gap-0.5 rounded-lg py-3 text-xs font-medium transition-[transform,background-color] duration-200 ease-spring',
    'bg-primary text-text-on-primary shadow-primary' => $selected,
    'bg-surface/70 text-text-secondary ring-1 ring-inset ring-border hover:-translate-y-0.5 hover:bg-surface' => ! $selected && ! $state,
    'bg-success-subtle text-success ring-2 ring-inset ring-success/50' => $state === 'terdaftar',
    'cursor-not-allowed bg-surface-muted text-text-disabled' => $state === 'tutup',
]) }}>
    <span>{{ $day }}</span>
    <span @class(['text-2xl font-bold leading-7 tracking-tight', 'text-text' => ! $selected && ! $state])>{{ $date }}</span>
    <span>{{ $month }}</span>
    @if ($state === 'terdaftar')<span class="sr-only">Sesi Anda</span>@endif
</{{ $tag }}>

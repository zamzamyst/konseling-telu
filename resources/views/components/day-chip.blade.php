{{-- Kotak tanggal kalender. state: null (bisa dipilih) | terdaftar (hari sesi Anda) | tutup (tanpa slot atau minggu sudah terisi) --}}
@props(['date', 'label', 'selected' => false, 'href' => '#', 'state' => null, 'note' => null])
@php $tag = $state ? 'div' : 'a'; @endphp
<{{ $tag }} @if (! $state) href="{{ $href }}" aria-label="{{ $label }}" @else aria-disabled="true" @endif @if ($selected) aria-current="date" @endif {{ $attributes->class([
    'flex h-13 border flex-col items-center justify-center rounded-lg text-lg font-bold leading-none transition-[transform,background-color] duration-200 ease-spring',
    'border-primary bg-primary text-text-on-primary shadow-primary' => $selected,
    'border-border-strong bg-surface text-text hover:-translate-y-0.5 hover:border-primary-border hover:bg-primary-subtle' => ! $selected && ! $state,
    'border-success/50 bg-success-subtle text-success ring-1 ring-inset ring-success/50' => $state === 'terdaftar',
    'hatch cursor-not-allowed border-border bg-surface/30 text-text-disabled' => $state === 'tutup',
]) }}>
    <span>{{ $date }}</span>
    @if ($note)<span class="mt-1 text-[10px] font-semibold">{{ $note }}</span>@endif
    @if ($state === 'terdaftar')<span class="sr-only">Sesi Anda</span>@endif
</{{ $tag }}>

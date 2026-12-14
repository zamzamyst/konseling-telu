{{-- Komponen "Slot" di Figma; diberi nama lain agar tidak bentrok dengan $slot Blade.
     value: id slot, dikirim sebagai tombol submit form tahan (reservasi sementara). status ditahan = sedang dipilih mahasiswa lain --}}
@props(['time', 'status' => 'tersedia', 'href' => null, 'value' => null])
@php
    $label = ['tersedia' => 'Tersedia', 'dipilih' => 'Dipilih', 'terisi' => 'Terisi', 'ditahan' => 'Sedang dipilih', 'tutup' => 'Tidak bisa'][$status];
    $bisaDipilih = in_array($status, ['tersedia', 'dipilih'], true);
    $tag = ! $bisaDipilih ? 'div' : ($value !== null ? 'button' : ($href ? 'a' : 'div'));
@endphp
<{{ $tag }} @if ($tag === 'a') href="{{ $href }}" @elseif ($tag === 'button') type="submit" name="slot_jadwal_id" value="{{ $value }}" @endif @if ($status === 'dipilih') aria-current="true" @endif {{ $attributes->class([
    'flex flex-col items-center gap-0.5 rounded-full px-3 py-2.5 text-center transition-[transform,background-color,box-shadow] duration-200 ease-spring',
    'bg-surface/80 ring-1 ring-inset ring-border hover:-translate-y-0.5 hover:bg-surface hover:ring-primary-border' => $status === 'tersedia',
    'bg-primary text-text-on-primary shadow-primary' => $status === 'dipilih',
    'hatch bg-surface/30 ring-1 ring-inset ring-border' => $status === 'terisi',
    'cursor-not-allowed bg-warning-subtle/70 ring-1 ring-inset ring-warning/30' => $status === 'ditahan',
    'cursor-not-allowed bg-surface-muted' => $status === 'tutup',
]) }}>
    <span @class([
        'text-[15px] font-semibold leading-[18px] tabular-nums',
        'text-text' => $status === 'tersedia',
        'text-text-disabled line-through' => $status === 'terisi',
        'text-warning' => $status === 'ditahan',
        'text-text-disabled' => $status === 'tutup',
    ])>{{ $time }}</span>
    <span @class([
        'text-[11px]',
        'text-success' => $status === 'tersedia',
        'text-text-on-primary/80' => $status === 'dipilih',
        'text-text-disabled' => $status === 'terisi',
        'text-warning' => $status === 'ditahan',
        'text-text-disabled' => $status === 'tutup',
    ])>{{ $label }}</span>
</{{ $tag }}>

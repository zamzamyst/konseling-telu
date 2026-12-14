{{-- Lokasi sesi; sesi daring yang belum lewat menampilkan tombol ke ruang Microsoft Teams (tab baru) --}}
@props(['sesi'])
@if ($sesi->daring() && $sesi->statusSesi() === 'terjadwal')
    <a href="{{ route('mahasiswa.rapat', $sesi) }}" target="_blank" rel="noopener"
        class="inline-flex items-center gap-1.5 rounded-full bg-primary-subtle px-3 py-1 text-xs font-semibold text-primary ring-1 ring-inset ring-primary-border hover:bg-surface">
        Link Ms. Teams<x-icon name="external-link" class="size-3.5" />
    </a>
@else
    {{ $sesi->lokasi() }}
@endif

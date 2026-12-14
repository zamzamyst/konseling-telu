{{-- Lokasi sesi; sesi daring yang belum lewat menampilkan tombol ke ruang Microsoft Teams (tab baru) --}}
@props(['sesi'])
@if ($sesi->daring() && $sesi->statusSesi() === 'terjadwal')
    <x-button variant="secondary" :href="route('mahasiswa.rapat', $sesi)" target="_blank" rel="noopener">
        Link Ms. Teams<x-icon name="external-link" class="size-4" />
    </x-button>
@else
    {{ $sesi->lokasi() }}
@endif

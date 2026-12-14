{{-- Status laporan: Draf → Terkirim (nilai tersimpan "Diajukan"). Revisi/Disetujui hanya muncul di riwayat lama --}}
@props(['status'])
<x-badge {{ $attributes }} :tone="['Draf' => 'neutral', 'Diajukan' => 'info', 'Revisi' => 'warning', 'Disetujui' => 'success'][$status]">{{ $status === 'Diajukan' ? 'Terkirim' : $status }}</x-badge>

@php
    $konselorOpsi = $konselorList->where('aktif', true)->mapWithKeys(fn ($k) => [$k->id => $k->pengguna->nama])->all();
    $jam = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
    $judul = $edit ? 'Edit Slot' : 'Tambah Slot';
@endphp
<x-layouts.app :title="$judul" role="admin" active="slot">
    <x-page-header :title="$judul" subtitle="Slot hanya untuk hari kerja (Senin–Jumat).">
        <x-slot:breadcrumb><x-back :href="route('admin.slot')" /></x-slot:breadcrumb>
    </x-page-header>

    <x-card class="flex max-w-[720px] flex-col gap-4">
        <form method="post" action="{{ route('admin.slot.simpan', $edit) }}" class="flex flex-col gap-4">
            @csrf
            <x-field type="select" label="Konselor" name="konselor_id" required :options="$konselorOpsi" :value="old('konselor_id', $edit?->konselor_id)" placeholder="Pilih konselor" />
            <x-field label="Tanggal" name="tanggal" type="date" required :min="now()->toDateString()" :value="old('tanggal', $edit?->mulai->toDateString())" />
            <div class="grid grid-cols-2 gap-3">
                <x-field type="select" label="Jam mulai" name="jam_mulai" required :options="array_combine($jam, str_replace(':', '.', $jam))" :value="old('jam_mulai', $edit?->mulai->format('H:i') ?? '09:00')" />
                <x-field type="select" label="Jam selesai" name="jam_selesai" required :options="array_combine($jam, str_replace(':', '.', $jam))" :value="old('jam_selesai', $edit?->selesai->format('H:i') ?? '10:00')" />
            </div>
            <x-field type="select" label="Lokasi" name="lokasi" required :value="old('lokasi', $edit?->lokasi)" :options="['Onsite, Ruang Konseling']" />
            <x-note tone="info">Sistem menolak slot yang bertabrakan dengan slot lain milik konselor yang sama.</x-note>
            <div class="grid grid-cols-2 gap-3">
                <x-button variant="ghost" :href="route('admin.slot')">Batal</x-button>
                <x-button type="submit">Simpan Slot</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>

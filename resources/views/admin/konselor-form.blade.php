@php $judul = $edit ? 'Ubah Konselor' : 'Tambah Konselor'; @endphp
<x-layouts.app :title="$judul" role="admin" active="konselor">
    <x-page-header :title="$judul" subtitle="Konselor masuk lewat SSO Microsoft dengan email kampus yang didaftarkan.">
        <x-slot:breadcrumb><x-back :href="route('admin.konselor')" /></x-slot:breadcrumb>
    </x-page-header>

    <x-card class="flex max-w-[720px] flex-col gap-4">
        <form method="post" action="{{ route('admin.konselor.simpan', $edit) }}" class="flex flex-col gap-4">
            @csrf
            <x-field label="Email kampus" name="email" type="email" required placeholder="nama@telkomuniversity.ac.id"
                :value="old('email', $edit?->pengguna->email)" hint="Harus email pegawai Telkom University." />
            <x-field label="Nama lengkap" name="nama" required placeholder="Nama dan gelar" :value="old('nama', $edit?->pengguna->nama)" />
            @php $dipilih = collect(old('spesialisasi', $edit?->kategoriKeluhan->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id); @endphp
            <fieldset class="flex min-w-0 flex-col gap-2">
                <legend class="mb-2 text-[13px] font-semibold leading-4">Spesialisasi</legend>
                <p class="-mt-1 text-xs text-text-secondary">Kategori keluhan yang ditangani. Saat mengisi laporan, konselor memilih salah satunya.</p>
                <div class="flex max-h-64 flex-col gap-1 overflow-y-auto rounded-lg bg-surface/70 p-2 ring-1 ring-inset ring-border">
                    @foreach ($kategoriList->sortBy(fn ($nama, $id) => ! $dipilih->contains($id)) as $id => $nama)
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-2 text-sm hover:bg-surface">
                            <input type="checkbox" name="spesialisasi[]" value="{{ $id }}" @checked($dipilih->contains($id)) class="size-[18px] shrink-0 accent-primary">{{ $nama }}
                        </label>
                    @endforeach
                </div>
                @error('spesialisasi.*')<p class="text-xs text-danger">{{ $message }}</p>@enderror
            </fieldset>
            <x-note tone="info" icon="lock">Konselor masuk lewat SSO Microsoft dengan email ini. Tidak perlu membuat kata sandi.</x-note>
            <div class="grid grid-cols-2 gap-3">
                <x-button variant="ghost" :href="route('admin.konselor')">Batal</x-button>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>

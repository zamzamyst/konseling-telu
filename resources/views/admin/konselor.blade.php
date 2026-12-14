{{-- Figma: Admin / Kelola Konselor (11:1057) --}}
<x-layouts.app title="Kelola Konselor" role="admin" active="konselor">
    <x-page-header title="Kelola Konselor" subtitle="Daftarkan email kampus konselor agar dapat masuk sebagai konselor melalui SSO Microsoft.">
        <x-button href="#tambah-konselor">Tambah Konselor</x-button>
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="flex min-w-0 flex-col gap-4">
        <x-table>
            <x-slot:head>
                <th>Konselor</th><th>Spesialisasi</th><th>Slot aktif</th><th>Status</th><th class="text-right">Aksi</th>
            </x-slot:head>
            @foreach ($daftar as $k)
                <tr>
                    <td><x-person :name="$k->pengguna->nama" :meta="$k->pengguna->email" /></td>
                    <td>{{ $k->kategoriKeluhan->pluck('nama')->join(', ') ?: '—' }}</td>
                    <td>{{ $k->slot_aktif }}</td>
                    <td><x-badge :tone="$k->aktif ? 'success' : 'neutral'">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                    <td class="text-right text-[13px] font-semibold">
                        <form method="post" action="{{ route('admin.konselor.status', $k) }}" class="inline-flex items-center gap-3">
                            @csrf
                            @if ($k->aktif)
                                <a href="{{ route('admin.konselor', ['edit' => $k->id]) }}#tambah-konselor" class="-my-3 inline-block py-3 leading-5 text-primary">Ubah</a>
                                <button type="submit" class="-my-3 py-3 text-text-secondary">Nonaktifkan</button>
                            @else
                                <button type="submit" class="-my-3 inline-block py-3 leading-5 text-primary">Aktifkan</button>
                            @endif
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
        {{ $daftar->links() }}
        </div>

        <x-card id="tambah-konselor" class="flex flex-col gap-4">
            <h2 class="text-xl font-bold tracking-tight">{{ $edit ? 'Ubah konselor' : 'Tambah konselor' }}</h2>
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
    </div>
</x-layouts.app>

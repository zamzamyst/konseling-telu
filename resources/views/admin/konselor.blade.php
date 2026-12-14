{{-- Figma: Admin / Kelola Konselor (11:1057) --}}
<x-layouts.app title="Kelola Konselor" role="admin" active="konselor">
    <x-page-header title="Kelola Konselor" subtitle="Daftarkan email kampus konselor agar dapat masuk sebagai konselor melalui SSO Microsoft.">
        <x-button :href="route('admin.konselor.baru')">Tambah Konselor</x-button>
    </x-page-header>

        <div class="flex min-w-0 flex-col gap-4">
        <x-table>
            <x-slot:head>
                <th>Konselor</th><th>Spesialisasi</th><th>Slot aktif</th><th>Status</th><th class="text-right">Aksi</th>
            </x-slot:head>
            @foreach ($daftar as $k)
                <tr>
                    <td><x-person :name="$k->pengguna->nama" :meta="$k->pengguna->email" /></td>
                    <td class="min-w-60 whitespace-normal!">
                    @if ($k->kategoriKeluhan->isEmpty())
                        —
                    @else
                        <ul class="list-disc space-y-1 pl-4 text-left">
                            @foreach ($k->kategoriKeluhan as $kategori)<li>{{ $kategori->nama }}</li>@endforeach
                        </ul>
                    @endif
                </td>
                    <td>{{ $k->slot_aktif }}</td>
                    <td><x-badge :tone="$k->aktif ? 'success' : 'neutral'">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                    <td class="text-right text-[13px] font-semibold">
                        <form method="post" action="{{ route('admin.konselor.status', $k) }}" class="inline-flex items-center gap-3">
                            @csrf
                            @if ($k->aktif)
                                <a href="{{ route('admin.konselor.ubah', $k) }}" class="-my-3 inline-block py-3 leading-5 text-primary">Edit</a>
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
</x-layouts.app>

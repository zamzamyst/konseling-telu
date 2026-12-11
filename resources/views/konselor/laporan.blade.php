{{-- Figma: Konselor / Formulir Laporan (10:668) + state Revisi (19:1841). Field mengikuti kamus data SOAP (PRD §8) --}}
@php
    $revisi = $laporan?->status() === 'Revisi';
    $v = fn ($field, $default = null) => old($field, $laporan?->{$field} ?? $default);
    $slot = $registrasi->slot;
@endphp
<x-layouts.app title="Formulir Laporan" role="konselor" :active="$revisi ? 'riwayat' : 'jadwal'">
    <x-page-header title="Formulir Laporan Hasil Konseling" subtitle="Kolom bertanda * wajib diisi sebelum laporan diajukan ke admin.">
        <x-slot:breadcrumb>
            <nav aria-label="Breadcrumb" class="mb-6 text-[13px] text-text-secondary">
                @if ($revisi)
                    <a href="{{ route('konselor.riwayat') }}" class="-my-3 inline-block py-3 leading-5 text-primary">Riwayat Laporan</a> <span class="mx-1">/</span> Perbaiki Laporan
                @else
                    <a href="{{ route('konselor.jadwal') }}" class="-my-3 inline-block py-3 leading-5 text-primary">Jadwal Sesi</a> <span class="mx-1">/</span> Formulir Laporan
                @endif
            </nav>
        </x-slot:breadcrumb>
        <x-report-status :status="$laporan?->status() ?? 'Draf'" class="self-end" />
    </x-page-header>

    <x-info-strip :items="[
        'Mahasiswa' => $registrasi->mahasiswa->nama, 'NIM' => $registrasi->mahasiswa->nim,
        'Waktu sesi' => $slot->mulai->translatedFormat('l, j M Y · H.i'), 'Jenis sesi' => 'Onsite',
    ]" />

    @if ($revisi)
        <x-note tone="warning" class="text-[13px]">
            <p class="font-semibold">Catatan admin · {{ $laporan->waktuStatus('Revisi')?->translatedFormat('j M Y') }}</p>
            <p>"{{ $laporan->catatan_revisi }}"</p>
        </x-note>
    @endif

    <x-card>
        <form class="flex flex-col gap-5" action="{{ route('konselor.laporan.simpan', $registrasi) }}" method="post">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-field label="Tanggal laporan" name="tanggal_laporan" type="date" required :min="$slot->mulai->toDateString()" :max="now()->toDateString()"
                    :value="old('tanggal_laporan', $laporan?->tanggal_laporan?->toDateString() ?? now()->toDateString())" />
                {{-- Jenis layanan sudah dipilih mahasiswa saat registrasi; kategori dipilih dari spesialisasi konselor --}}
                <div class="flex flex-col gap-2">
                    <span class="text-[13px] font-semibold leading-4">Jenis layanan</span>
                    <span class="flex h-11 items-center rounded-full bg-surface-muted px-4 text-sm">{{ $registrasi->jenisLayanan->nama }}</span>
                </div>
                <x-field type="select" label="Kategori keluhan" name="kategori_keluhan_id" required :options="$kategori"
                    :value="$v('kategori_keluhan_id', count($kategori) === 1 ? array_key_first($kategori) : null)" placeholder="Pilih spesialisasi Anda" />
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-[13px] font-semibold leading-4">Tingkat urgensi<span class="ml-1 text-primary" aria-hidden="true">*</span></legend>
                    <div class="grid grid-cols-3 gap-1 rounded-full bg-surface/85 p-1 ring-1 ring-inset ring-border-strong">
                        @foreach ($urgensi as $id => $level)
                            <label class="cursor-pointer rounded-full py-3 text-center lg:py-2.5 text-sm text-text-secondary transition-[transform,background-color,color] duration-200 ease-spring hover:text-text active:scale-[.97] has-checked:bg-primary has-checked:font-semibold has-checked:text-text-on-primary has-checked:shadow-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary">
                                <input type="radio" name="tingkat_urgensi_id" value="{{ $id }}" class="sr-only" required @checked((string) $v('tingkat_urgensi_id') === (string) $id)>{{ $level }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>

            <x-field type="textarea" label="Keluhan utama" name="keluhan_utama" required maxlength="1000" rows="3"
                hint="Apa yang disampaikan mahasiswa (Subjective). Maks. 1.000 karakter." :value="$v('keluhan_utama')" />
            <x-field type="textarea" label="Hasil observasi" name="hasil_observasi" maxlength="1000" rows="3"
                hint="Pengamatan konselor selama sesi (Objective). Opsional. Maks. 1.000 karakter." :value="$v('hasil_observasi')" />
            <x-field type="textarea" label="Rencana tindak lanjut" name="rencana_tindak_lanjut" required maxlength="1000" rows="3"
                hint="Langkah berikutnya (Plan). Maks. 1.000 karakter." :value="$v('rencana_tindak_lanjut')"
                :class="$revisi ? '[&_textarea]:border-2 [&_textarea]:border-warning' : ''" />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="flex items-center gap-1.5 text-xs text-text-secondary">
                    @if ($laporan)
                        <x-icon name="check" class="size-4 text-success" />Terakhir disimpan {{ $laporan->updated_at->translatedFormat('j M Y, H.i') }}
                    @endif
                </p>
                <div class="flex gap-3">
                    <x-button variant="secondary" type="submit" name="aksi" value="draf">Simpan Draf</x-button>
                    <x-button type="submit" name="aksi" value="ajukan">{{ $revisi ? 'Ajukan Ulang' : 'Ajukan ke Admin' }}</x-button>
                </div>
            </div>
        </form>
    </x-card>
</x-layouts.app>

{{-- Figma: Mahasiswa / Registrasi Konseling (4:2) + state Konfirmasi (9:207), Berhasil (9:315), Slot Sudah Diambil (9:410) --}}
@php
    $summary = $dipilih ? [
        'Konselor' => $konselor->pengguna->nama,
        'Jenis layanan' => $layanan->nama,
        'Tanggal' => $dipilih->mulai->translatedFormat('l, j M Y'),
        'Waktu' => $dipilih->mulai->format('H.i').'–'.$dipilih->selesai->format('H.i').' WIB',
        'Lokasi' => $layanan->nama === 'Daring' ? 'Microsoft Teams' : preg_replace('/^Onsite,\s*/', '', $dipilih->lokasi),
    ] : [];
@endphp
<x-layouts.app title="Registrasi Konseling" role="mahasiswa" active="registrasi">
    <x-page-header title="Registrasi Konseling" subtitle="Pilih konselor dan jadwal yang tersedia. Satu slot hanya dapat digunakan oleh satu mahasiswa." />

    {{-- Satu kotak per sesi terdaftar; jarak antarkotak sama dengan jarak ke langkah 1 --}}
    <div class="flex flex-col gap-3">
    @foreach ($sesiSaya as $s)
        <x-note tone="warning" icon="warning" class="text-[13px]">{{ $s->keteranganMinggu() }}</x-note>
    @endforeach

    <x-card class="flex flex-col gap-5">
            <h2 class="flex items-center gap-3 text-[15px] font-semibold">
                <span class="flex size-8 items-center justify-center rounded-full bg-primary text-sm text-text-on-primary">1</span>
                Pilih konselor dan jenis layanan
            </h2>
            <form method="get" action="{{ route('mahasiswa.registrasi') }}" class="grid gap-4 sm:grid-cols-2">
                <x-field type="select" label="Konselor" name="konselor" required :value="$konselor?->id" onchange="this.form.submit()"
                    :options="$konselorList->mapWithKeys(fn ($k) => [$k->id => $k->pengguna->nama])->all()"
                    :hint="$konselor?->kategoriKeluhan->isNotEmpty() ? 'Spesialisasi: '.$konselor->kategoriKeluhan->pluck('nama')->join(', ') : null" />
                <x-field type="select" label="Jenis layanan" name="layanan" required :value="$layanan?->id" onchange="this.form.submit()"
                    :options="$layananList->pluck('nama', 'id')->all()" />
                <noscript><x-button type="submit" variant="secondary">Terapkan</x-button></noscript>
            </form>

    </x-card>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="flex min-w-0 flex-col gap-6">
        <x-card class="flex flex-col gap-5">
            <h2 class="flex items-center gap-3 text-[15px] font-semibold">
                <span class="flex size-8 items-center justify-center rounded-full bg-primary text-sm text-text-on-primary">2</span>
                Pilih tanggal
            </h2>
            @if ($days->isEmpty())
                <x-note>Konselor ini belum memiliki slot yang tersedia. Pilih konselor lain.</x-note>
            @else
                {{-- Kalender: satu bulan tampil, kolom Senin–Jumat, mulai dari minggu berjalan. Tanpa JS semua bulan tampil --}}
                @php
                    $perBulan = $days->merge($tanggalSaya)->unique()->sort()->groupBy(fn ($d) => substr($d, 0, 7));
                    $bulanAktif = substr($tanggal ?? $perBulan->first()->first(), 0, 7);
                    $libur = ['12-25', '01-01']; // shortcut: hanya libur tanggal tetap; pakai tabel hari libur bila perlu
                @endphp
                <div data-kalender class="rounded-lg border border-border bg-surface p-3 font-kalender sm:p-4">
                    @foreach ($perBulan as $kunci => $tanggalBulan)
                        @php
                            $bulan = \Illuminate\Support\Carbon::parse($kunci.'-01');
                            $senin = $bulan->copy()->startOfWeek()->max(now()->startOfWeek());
                            $akhir = \Illuminate\Support\Carbon::parse($tanggalBulan->last());
                        @endphp
                        <section data-bulan @if ($kunci === $bulanAktif) data-aktif @endif>
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <button type="button" data-geser="-1" aria-label="Bulan sebelumnya" @disabled($loop->first) class="flex size-10 items-center justify-center rounded-full border border-border text-primary hover:bg-primary-subtle disabled:opacity-35 disabled:hover:bg-transparent"><x-icon name="chevron-down" class="size-5 rotate-90" /></button>
                                <h3 class="text-xl font-extrabold tracking-tight">{{ $bulan->translatedFormat('F Y') }}</h3>
                                <button type="button" data-geser="1" aria-label="Bulan berikutnya" @disabled($loop->last) class="flex size-10 items-center justify-center rounded-full border border-border text-primary hover:bg-primary-subtle disabled:opacity-35 disabled:hover:bg-transparent"><x-icon name="chevron-down" class="size-5 -rotate-90" /></button>
                            </div>
                            <div class="mb-2 grid grid-cols-5 gap-2 border-b border-border pb-2 text-center text-xs font-semibold text-text-secondary">
                                {{-- Nama lengkap di layar lebar, singkatan di ponsel --}}
                                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari)<span><span class="sm:hidden">{{ substr($hari, 0, 3) }}</span><span class="hidden sm:inline">{{ $hari }}</span></span>@endforeach
                            </div>
                            <div class="grid grid-cols-5 gap-2">
                                @for (; $senin->lte($akhir); $senin->addWeek())
                                    @for ($i = 0; $i < 5; $i++)
                                        @php $d = $senin->copy()->addDays($i); $day = $d->toDateString(); @endphp
                                        @if ($d->isSameMonth($bulan))
                                            <x-day-chip :date="$d->day" :label="$d->translatedFormat('l, j F Y')" :selected="$day === $tanggal"
                                                :state="$tanggalSaya->contains($day) ? 'terdaftar' : ($bebas->contains($day) ? null : 'tutup')"
                                                :note="in_array($d->format('m-d'), $libur, true) ? 'Libur' : null"
                                                :href="route('mahasiswa.registrasi', [...$query, 'tanggal' => $day])" />
                                        @else
                                            <span aria-hidden="true"></span>
                                        @endif
                                    @endfor
                                @endfor
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card class="flex flex-col gap-5">
            <h2 class="flex items-center gap-3 text-[15px] font-semibold">
                <span class="flex size-8 items-center justify-center rounded-full bg-primary text-sm text-text-on-primary">3</span>
                Pilih sesi
            </h2>
            @if ($slots->isEmpty())
                <x-note>Belum ada sesi yang bisa dipilih.</x-note>
            @else
                {{-- Memilih slot = POST tahan: slot dikunci sementara untuk Anda agar tidak diambil mahasiswa lain --}}
                <form method="post" action="{{ route('mahasiswa.tahan') }}" data-keep-scroll class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @csrf
                    @foreach ($query as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    @foreach ($slots as $slot)
                        <x-time-slot :time="$slot->mulai->format('H.i')" :value="$slot->id"
                            :status="$slot->registrasiAktif ? 'terisi' : ($dipilih?->id === $slot->id ? 'dipilih' : ($slot->ditahanOrangLain(auth()->id()) ? 'ditahan' : 'tersedia'))" />
                    @endforeach
                </form>
            @endif
        </x-card>

        <x-card aria-label="Keterangan sesi">
            <ul class="flex flex-wrap gap-x-5 gap-y-2 text-xs text-text-secondary">
                <li class="flex items-center gap-2"><span class="h-3 w-5 rounded-full bg-surface ring-1 ring-inset ring-border-strong"></span>Tersedia</li>
                <li class="flex items-center gap-2"><span class="h-3 w-5 rounded-full bg-primary"></span>Dipilih</li>
                <li class="flex items-center gap-2"><span class="h-3 w-5 rounded-full bg-warning-subtle ring-1 ring-inset ring-warning/30"></span>Sedang dipilih mahasiswa lain</li>
                <li class="flex items-center gap-2"><span class="hatch h-3 w-5 rounded-full ring-1 ring-inset ring-border"></span>Terisi / Tidak dapat dipilih</li>
                <li class="flex items-center gap-2"><span class="h-3 w-5 rounded-full bg-success-subtle ring-1 ring-inset ring-success/50"></span>Jadwal terdaftar</li>
            </ul>
        </x-card>
        </div>

        <x-card tone="ivory" class="flex flex-col gap-1 lg:sticky! lg:top-8">
            <h2 class="mb-1 text-xl font-bold tracking-tight">Ringkasan</h2>
            @if ($dipilih)
                <dl class="divide-y divide-text/10">
                    @foreach ($summary as $term => $value)
                        <div class="flex justify-between gap-4 py-2.5 text-[13px]">
                            <dt class="text-text-secondary">{{ $term }}</dt>
                            <dd class="text-right font-semibold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="py-2 text-[13px] text-text-secondary">Pilih slot waktu untuk melihat ringkasan.</p>
            @endif
            @if ($dipilih)
                <x-note tone="info" icon="lock" class="my-3">Slot ini dikunci untuk Anda sampai pukul {{ $dipilih->ditahan_sampai->format('H.i') }} WIB. Konfirmasi sebelum waktu itu, atau batalkan pilihan agar slot terbuka kembali untuk mahasiswa lain.</x-note>
            @else
                <x-note tone="info" icon="lock" class="my-3">Saat Anda memilih slot, slot itu dikunci untuk Anda selama {{ \App\Models\SlotJadwal::TAHAN_MENIT }} menit sampai Anda konfirmasi atau membatalkan pilihan.</x-note>
            @endif
            <x-button :href="$dipilih ? route('mahasiswa.registrasi', [...$query, 'slot' => $dipilih->id, 'konfirmasi' => 1]) : null" :disabled="! $dipilih" class="w-full">Konfirmasi registrasi</x-button>
            @if ($dipilih)
                <form method="post" action="{{ route('mahasiswa.lepas') }}" data-keep-scroll class="mt-3">
                    @csrf
                    @foreach ($query as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <x-button type="submit" variant="ghost" class="w-full">Batalkan pilihan</x-button>
                </form>
            @endif
            <p class="mt-2 text-center text-xs text-text-secondary">Satu sesi per minggu. Pembatalan paling lambat sehari sebelum sesi, sebelum pukul 00.00.</p>
        </x-card>
    </div>

    <x-slot:modal>
        @if ($modal === 'konfirmasi')
            <x-modal title="Konfirmasi registrasi" subtitle="Pastikan detail berikut sudah benar sebelum jadwal dikunci.">
                <dl class="mt-4 divide-y divide-text/10">
                    @foreach ($summary as $term => $value)
                        <div class="flex justify-between gap-4 py-2.5 text-[13px]">
                            <dt class="text-text-secondary">{{ $term }}</dt>
                            <dd class="text-right font-semibold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <x-note tone="warning" class="mt-4">Pembatalan dapat dilakukan paling lambat {{ \App\Models\Registrasi::batasUntuk($dipilih->mulai)->translatedFormat('l, j M Y \p\u\k\u\l H.i') }} WIB (sehari sebelum sesi).</x-note>
                <form method="post" action="{{ route('mahasiswa.daftar') }}" class="mt-4 flex justify-end gap-3">
                    @csrf
                    <input type="hidden" name="slot_jadwal_id" value="{{ $dipilih->id }}">
                    <input type="hidden" name="jenis_layanan_id" value="{{ $layanan->id }}">
                    <input type="hidden" name="konselor" value="{{ $konselor->id }}">
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <x-button variant="ghost" :href="route('mahasiswa.registrasi', [...$query, 'slot' => $dipilih->id])">Kembali</x-button>
                    <x-button type="submit">Ya, Daftarkan</x-button>
                </form>
            </x-modal>
        @elseif ($modal === 'berhasil')
            <x-modal title="Registrasi berhasil" class="max-w-[440px] text-center">
                <x-slot:icon>
                    <span class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-success-subtle text-success"><x-icon name="check" class="size-6" /></span>
                </x-slot:icon>
                <p class="mt-1 text-sm leading-[21px] text-text-secondary">Sesi Anda pada {{ $berhasil->slot->mulai->translatedFormat('l, j M Y \p\u\k\u\l H.i') }} WIB bersama {{ $berhasil->slot->konselor->pengguna->nama }} sudah terjadwal.</p>
                <x-note tone="info" class="mt-4 text-left">Ringkasan jadwal juga dikirim ke email kampus Anda.</x-note>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <x-button variant="ghost" :href="route('mahasiswa.beranda')">Ke Beranda</x-button>
                    <x-button :href="route('mahasiswa.riwayat')">Lihat Riwayat</x-button>
                </div>
            </x-modal>
        @elseif ($modal === 'diambil')
            <x-modal title="Slot sudah diambil" class="max-w-[440px] text-center">
                <x-slot:icon>
                    <span class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-warning-subtle text-warning"><x-icon name="alert" class="size-6" /></span>
                </x-slot:icon>
                <p class="mt-1 text-sm leading-[21px] text-text-secondary">Slot yang Anda pilih baru saja diambil mahasiswa lain. Jadwal Anda belum terdaftar, silakan pilih slot lain.</p>
                <x-button :href="route('mahasiswa.registrasi', $query)" class="mt-4 w-full">Pilih Slot Lain</x-button>
            </x-modal>
        @endif
    </x-slot:modal>
</x-layouts.app>

{{-- Halaman masuk: hero di kiri, formulir kaca di kanan --}}
@props(['title'])
@php
    $chips = ['Rahasia terjaga', 'Jadwal pasti', 'Satu slot satu mahasiswa', 'Konselor profesional', 'Hasil dikirim admin', 'Batal hingga 2 hari sebelumnya', 'Akademik', 'Karier', 'Pribadi', 'Sosial'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Layanan Konseling Telkom University</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="overflow-x-hidden">
    <p aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-6 bg-linear-to-b from-white/95 to-white/15 bg-clip-text text-center text-[19vw] leading-none font-light tracking-tighter text-transparent select-none lg:top-2 lg:text-[15vw]">KONSELING</p>

    <div class="relative mx-auto flex min-h-screen max-w-[1240px] flex-col px-4 py-5 sm:px-8">
        <header class="glass flex animate-fade items-center justify-between rounded-full py-2 pr-2 pl-3">
            <x-brand />
            <span class="hidden items-center gap-2 rounded-full bg-primary-subtle px-4 py-2 text-xs font-semibold text-primary sm:inline-flex">
                <x-icon name="users" class="size-4" />Khusus civitas Telkom University
            </span>
        </header>

        <div class="grid flex-1 items-center gap-10 py-10 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-14 lg:py-14">
            <section class="relative flex min-w-0 flex-col gap-6" data-stagger>
                <span class="glass w-fit rounded-full px-4 py-2 text-xs font-semibold text-primary">Layanan Konseling Mahasiswa</span>
                <p class="max-w-[14ch] text-[40px] leading-[1.02] font-bold tracking-tight sm:text-[56px] xl:text-[64px]">
                    Ruang aman untuk <span class="bg-linear-90 from-primary to-primary-hover bg-clip-text text-transparent">bercerita.</span>
                </p>
                <p class="max-w-[46ch] text-base leading-relaxed text-text-secondary">Daftar sesi konseling dengan jadwal yang pasti, dan pantau riwayatnya dalam satu tempat. Semua yang Anda ceritakan tetap rahasia.</p>

                <div class="relative mt-4 hidden h-[230px] sm:block" aria-hidden="true">
                    <div class="panel-dark absolute top-4 left-0 w-[340px] rounded-lg p-5">
                        <div class="flex justify-between text-xs text-text-on-primary/70"><span>Pengingat sesi</span><span>09.41</span></div>
                        <div class="mt-4 flex items-start gap-3 rounded-lg bg-white/12 p-3 ring-1 ring-inset ring-white/15">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/15"><x-icon name="calendar" class="size-[18px]" /></span>
                            <span class="flex flex-col gap-0.5">
                                <b class="text-sm">Sesi Anda besok, 09.00</b>
                                <small class="text-xs text-text-on-primary/75">Ruang Konseling, bersama konselor pilihan Anda.</small>
                            </span>
                        </div>
                        <div class="mt-3 flex items-center gap-2 text-xs text-text-on-primary/75"><span class="size-[7px] animate-pulse-dot rounded-full bg-success-subtle"></span>Slot terkunci untuk Anda</div>
                    </div>
                    <div class="glass-strong absolute top-0 left-[300px] flex animate-float items-center gap-2 rounded-full px-4 py-2.5 text-xs font-semibold"><x-icon name="lock" class="size-4 text-primary" />Rahasia terjaga</div>
                    <div class="glass-strong absolute bottom-2 left-[250px] flex animate-float items-center gap-2 rounded-full px-4 py-2.5 text-xs font-semibold [animation-delay:-3s]"><x-icon name="file-check" class="size-4 text-primary" />Hasil dikirim admin</div>
                </div>
            </section>

            <section class="glass-strong w-full min-w-0 animate-pop rounded-lg p-6 sm:p-9 lg:max-w-[460px] lg:justify-self-end">
                {{ $slot }}
            </section>
        </div>

        <div class="relative -mx-4 overflow-hidden py-3 [mask-image:linear-gradient(90deg,transparent,#000_10%,#000_90%,transparent)] sm:-mx-8" aria-hidden="true">
            <div class="flex w-max animate-marquee gap-2.5 hover:[animation-play-state:paused]">
                @foreach ([...$chips, ...$chips] as $chip)
                    <span class="glass shrink-0 rounded-full px-4 py-2 text-xs font-medium text-text-secondary">{{ $chip }}</span>
                @endforeach
            </div>
        </div>
        <p class="pt-3 text-center text-xs text-text-secondary">© {{ now()->year }} Layanan Konseling Telkom University</p>
    </div>
</body>
</html>

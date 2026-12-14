{{-- Kerangka halaman setelah login: sidebar kaca melayang (desktop) / bilah atas + menu geser (ponsel) + area kerja --}}
@props(['title', 'role', 'active'])
@php
    $menus = [
        'mahasiswa' => [
            'beranda' => ['Beranda', 'home', 'mahasiswa.beranda', 'Beranda'],
            'registrasi' => ['Registrasi Konseling', 'calendar-plus', 'mahasiswa.registrasi', 'Registrasi'],
            'riwayat' => ['Riwayat Konseling', 'history', 'mahasiswa.riwayat', 'Riwayat'],
        ],
        'konselor' => [
            'jadwal' => ['Jadwal Sesi', 'calendar', 'konselor.jadwal', 'Jadwal'],
            'riwayat' => ['Riwayat Laporan', 'clipboard-list', 'konselor.riwayat', 'Laporan'],
        ],
        'admin' => [
            'dashboard' => ['Dashboard', 'chart', 'admin.dashboard', 'Dasbor'],
            'analisis' => ['Analisis Lanjutan', 'trending-up', 'admin.analisis', 'Analisis'],
            'laporan' => ['Laporan Konseling', 'file-check', 'admin.laporan', 'Laporan'],
            'permintaan' => ['Permintaan Hasil', 'download', 'admin.permintaan', 'Permintaan'],
            'slot' => ['Kelola Slot Jadwal', 'calendar', 'admin.slot', 'Slot'],
            'konselor' => ['Kelola Konselor', 'users', 'admin.konselor', 'Konselor'],
            // Elemen ke-5: nama grup dropdown di sidebar desktop
            'master' => ['Master Data', 'clipboard-list', 'admin.master', 'Master', 'Pengaturan'],
            'audit' => ['Audit Log', 'history', 'admin.audit', 'Audit', 'Pengaturan'],
        ],
    ];
    $user = auth()->user();
    [$userName, $userMeta, $initials] = [$user->nama, $user->keterangan(), $user->inisial()];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Layanan Konseling Telkom University</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="lg:flex">
    <a href="#konten" class="fixed -left-[9999px] top-4 z-[60] rounded-full bg-primary px-4 py-3 text-text-on-primary focus:left-4">Lewati ke konten</a>

    {{-- Ponsel & tablet: bilah atas kompak + menu bawah. Desktop (lg): sidebar kaca melayang --}}
    <aside class="sticky top-0 z-30 p-3 [view-transition-name:sidebar] lg:h-screen lg:w-72 lg:shrink-0 lg:p-4">
        <div class="glass-strong flex flex-col rounded-lg lg:glass lg:h-full lg:p-4">
            <div class="flex items-center gap-3 px-3 py-2 lg:px-2 lg:pt-2 lg:pb-1">
                <a href="{{ route(reset($menus[$role])[2]) }}" class="rounded-lg py-0.5"><x-brand /></a>
                <details data-popover class="relative ml-auto lg:hidden">
                    <summary aria-label="Menu akun" class="flex size-11 cursor-pointer list-none items-center justify-center rounded-full [&::-webkit-details-marker]:hidden">
                        <x-avatar :initials="$initials" size="sm" tone="dark" />
                    </summary>
                    <div class="glass-strong absolute top-[calc(100%+0.5rem)] right-0 z-50 flex w-60 flex-col gap-1 rounded-lg p-2 shadow-float">
                        <p class="px-3 py-1.5 text-xs text-text-secondary"><b class="block truncate text-[13px] text-text">{{ $userName }}</b>{{ $userMeta }}</p>
                        <form method="post" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit" class="flex h-11 w-full items-center gap-3 rounded-full px-3 text-sm font-semibold text-primary hover:bg-surface/70">
                                <x-icon name="log-out" class="size-[18px]" />Keluar
                            </button>
                        </form>
                    </div>
                </details>
            </div>

            <nav aria-label="Menu utama" class="hidden lg:mt-8 lg:flex lg:flex-col lg:gap-1">
                @foreach (collect($menus[$role])->groupBy(fn ($m) => $m[4] ?? '', true) as $grup => $items)
                    @if ($grup === '')
                        @foreach ($items as $key => [$label, $icon, $routeName])
                            <x-nav-item :href="route($routeName)" :icon="$icon" :active="$key === $active">{{ $label }}</x-nav-item>
                        @endforeach
                    @else
                        <details class="group/grup mt-3" @if ($items->has($active)) open @endif>
                            <summary class="flex h-11 cursor-pointer list-none items-center gap-3 rounded-full px-4 text-xs font-semibold tracking-[.08em] text-text-secondary uppercase transition-colors hover:bg-surface/70 hover:text-text [&::-webkit-details-marker]:hidden">
                                <x-icon name="settings" class="size-[18px]" />{{ $grup }}
                                <x-icon name="chevron-down" class="ml-auto size-4 transition-transform duration-200 group-open/grup:rotate-180" />
                            </summary>
                            <div class="mt-1 flex flex-col gap-1 pl-4">
                                @foreach ($items as $key => [$label, $icon, $routeName])
                                    <x-nav-item :href="route($routeName)" :icon="$icon" :active="$key === $active">{{ $label }}</x-nav-item>
                                @endforeach
                            </div>
                        </details>
                    @endif
                @endforeach
            </nav>

            <div class="mt-auto hidden flex-col gap-2 lg:flex">
                <div class="panel-dark flex items-center gap-3 rounded-lg p-3">
                    <x-avatar :initials="$initials" size="sm" tone="glass" />
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-semibold">{{ $userName }}</p>
                        <p class="truncate text-xs text-text-on-primary/75">{{ $userMeta }}</p>
                    </div>
                </div>
                <form method="post" action="{{ route('keluar') }}">
                    @csrf
                    <button type="submit" class="flex h-11 w-full items-center gap-3 rounded-full px-4 text-sm text-text-secondary transition-colors hover:bg-surface/70 hover:text-text">
                        <x-icon name="log-out" class="size-[18px]" />Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Menu bergrup (Pengaturan) jadi satu tombol berisi popup di bilah bawah; lebih dari 6 tombol: bilah digeser mendatar --}}
    @php
        $bawah = collect($menus[$role])->groupBy(fn ($m) => $m[4] ?? '', true);
        $tombol = $bawah->get('', collect())->count() + $bawah->except('')->count();
        $geser = $tombol > 6;
        $kelasTab = fn (bool $aktif) => \Illuminate\Support\Arr::toCssClasses([
            'flex min-h-12 flex-1 flex-col items-center justify-center gap-0.5 rounded-lg px-0.5 text-[11px] leading-tight tracking-tight transition-colors active:bg-primary-subtle',
            $geser ? 'min-w-[4.5rem] shrink-0' : 'min-w-0',
            'font-semibold text-primary' => $aktif,
            'text-text-secondary' => ! $aktif,
        ]);
        $kelasIkon = fn (bool $aktif) => \Illuminate\Support\Arr::toCssClasses(['flex h-7 w-full max-w-12 items-center justify-center rounded-full', 'bg-primary text-text-on-primary shadow-primary' => $aktif]);
    @endphp
    <nav aria-label="Menu utama" @if ($geser) data-nav-scroll @endif @class([
        'glass-strong fixed inset-x-0 bottom-0 z-40 flex gap-1 rounded-t-lg px-2 pt-1.5 pb-[max(0.375rem,env(safe-area-inset-bottom))] lg:hidden',
        'justify-around' => ! $geser,
        'overflow-x-auto overscroll-x-contain [scrollbar-width:none] sm:justify-around' => $geser,
    ])>
        @foreach ($bawah->get('', collect()) as $key => [$label, $icon, $routeName, $short])
            <a href="{{ route($routeName) }}" @if ($key === $active) aria-current="page" @endif class="{{ $kelasTab($key === $active) }}">
                <span class="{{ $kelasIkon($key === $active) }}"><x-icon :name="$icon" class="size-[18px]" /></span>
                <span class="max-w-full truncate">{{ $short }}</span>
            </a>
        @endforeach
        @foreach ($bawah->except('') as $grup => $items)
            @php $aktifGrup = $items->has($active); @endphp
            <details data-popover class="group/pop relative flex flex-1">
                <summary class="{{ $kelasTab($aktifGrup) }} cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                    <span class="{{ $kelasIkon($aktifGrup) }}"><x-icon name="settings" class="size-[18px]" /></span>
                    <span class="max-w-full truncate">{{ $grup }}</span>
                </summary>
                <div class="glass-strong absolute right-0 bottom-[calc(100%+0.75rem)] flex w-52 flex-col gap-1 rounded-lg p-2 shadow-float">
                    @foreach ($items as $key => [$label, $icon, $routeName])
                        <x-nav-item :href="route($routeName)" :icon="$icon" :active="$key === $active">{{ $label }}</x-nav-item>
                    @endforeach
                </div>
            </details>
        @endforeach
    </nav>

    <main id="konten" class="min-w-0 flex-1">
        <div class="mx-auto flex max-w-[1180px] flex-col gap-6 px-4 pt-3 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:gap-8 sm:px-8 lg:px-10 lg:py-12" data-stagger>
            @if (session('status'))
                <x-note tone="success" role="status" data-autohide class="text-[13px]">{{ session('status') }}</x-note>
            @endif
            @if ($errors->any())
                <x-note tone="danger" role="alert" class="text-[13px]">{{ $errors->first() }}</x-note>
            @endif
            {{ $slot }}
        </div>
    </main>
    {{ $modal ?? '' }}
</body>
</html>

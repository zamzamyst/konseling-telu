{{-- Simulasi ruang tunggu rapat daring (demo): bukan halaman atau tautan Microsoft Teams asli --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simulasi rapat Microsoft Teams · Layanan Konseling</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#1f1f1f] p-4">
    <main class="flex w-full max-w-[460px] flex-col items-center gap-5 rounded-lg bg-surface p-7 text-center">
        <p class="rounded-full bg-warning-subtle px-3 py-1 text-xs font-semibold text-warning">Simulasi · bukan tautan Microsoft Teams asli</p>
        <h1 class="text-2xl font-bold tracking-tight">Sesi konseling daring</h1>
        <p class="text-sm text-text-secondary">{{ $sesi->slot->mulai->translatedFormat('l, j F Y') }} · {{ $sesi->slot->mulai->format('H.i') }}–{{ $sesi->slot->selesai->format('H.i') }} WIB<br>bersama {{ $sesi->slot->konselor->pengguna->nama }}</p>
        <div class="flex aspect-video w-full items-center justify-center rounded-lg bg-[#2b2b2b]">
            <x-avatar :initials="auth()->user()->inisial()" tone="dark" />
        </div>
        <details class="group w-full">
            <summary class="flex h-11 cursor-pointer list-none items-center justify-center rounded-full bg-primary text-sm font-semibold text-text-on-primary group-open:hidden [&::-webkit-details-marker]:hidden">Gabung sekarang</summary>
            <p role="status" class="rounded-lg bg-surface-muted p-3 text-sm">Menunggu konselor mengizinkan Anda masuk…</p>
        </details>
    </main>
</body>
</html>

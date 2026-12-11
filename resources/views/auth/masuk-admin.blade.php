{{-- Figma: Umum / Masuk Admin (6:148). Admin kini masuk lewat SSO Microsoft seperti mahasiswa dan konselor --}}
<x-layouts.auth title="Masuk Admin">
    <form action="{{ route('masuk.sso') }}" method="get" class="flex flex-col gap-6">
        <input type="hidden" name="peran" value="admin">
        <div class="flex flex-col gap-2">
            <h1 class="text-[32px] leading-none font-bold tracking-tight">Masuk admin</h1>
            <p class="text-sm text-text-secondary">Khusus petugas admin Layanan Konseling. Masuk dengan akun Microsoft kampus.</p>
        </div>
        <x-button type="submit" arrow class="w-full">Masuk dengan akun Microsoft</x-button>
        <x-note>Akun admin harus terdaftar sebagai petugas Layanan Konseling.</x-note>
        <a href="{{ route('masuk') }}" class="self-stretch border-t border-border pt-5 pb-3 text-[13px] font-semibold text-text-secondary hover:text-primary">&larr; Kembali ke halaman masuk</a>
    </form>
</x-layouts.auth>

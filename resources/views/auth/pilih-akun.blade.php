{{-- Baru (belum ada di Figma): pilih akun demo mahasiswa/konselor sebelum login demo; kolom = pengenal akun (nim/email) --}}
<x-layouts.auth title="Pilih Akun Demo">
    <form action="{{ route('masuk.sso') }}" method="get" class="flex flex-col gap-6">
        <input type="hidden" name="peran" value="{{ $peran }}">
        <div class="flex flex-col gap-2">
            <h1 class="text-[32px] leading-none font-bold tracking-tight">Pilih akun</h1>
            <p class="text-sm text-text-secondary">Login demo: pilih akun {{ $peran }} yang ingin dipakai.</p>
        </div>

        <fieldset class="flex min-w-0 flex-col gap-3">
            <legend class="sr-only">Akun {{ $peran }}</legend>
            @foreach ($akun as $i => $user)
                <label class="group flex cursor-pointer items-center gap-4 rounded-lg bg-surface-muted/80 p-4 ring-1 ring-inset ring-transparent transition-[transform,background-color,box-shadow] duration-200 ease-spring hover:bg-surface hover:ring-border-strong active:scale-[.98] has-checked:bg-primary-subtle has-checked:ring-2 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary">
                    <x-avatar :initials="$user->inisial()" class="size-11 group-has-checked:bg-primary group-has-checked:text-text-on-primary" />
                    <span class="flex min-w-0 flex-1 flex-col gap-1">
                        <span class="truncate text-[15px] font-semibold group-has-checked:text-primary">{{ $user->nama }}</span>
                        <span class="truncate text-xs text-text-secondary">{{ match ($peran) { 'mahasiswa' => 'NIM '.$user->nim, 'konselor' => $user->konselor?->kategoriKeluhan->pluck('nama')->join(', '), default => $user->email } }}</span>
                    </span>
                    <input type="radio" name="akun" value="{{ $user->$kolom }}" @checked($i === 0) required class="size-[18px] shrink-0 accent-primary">
                </label>
            @endforeach
        </fieldset>

        <x-button type="submit" arrow class="w-full">Masuk sebagai akun ini</x-button>

        <a href="{{ route($peran === 'admin' ? 'admin.masuk' : 'masuk') }}" class="self-stretch border-t border-border pt-5 pb-3 text-[13px] font-semibold text-text-secondary hover:text-primary">&larr; Kembali ke halaman masuk</a>
    </form>
</x-layouts.auth>

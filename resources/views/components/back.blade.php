@props(['href'])
<a href="{{ $href }}" {{ $attributes->class('mb-4 inline-flex h-11 w-fit items-center gap-2 rounded-full bg-surface/60 pr-5 pl-4 text-sm font-semibold text-text-secondary ring-1 ring-inset ring-border-strong transition-colors hover:bg-surface hover:text-text') }}>
    <x-icon name="arrow-left" class="size-4" />Kembali
</a>

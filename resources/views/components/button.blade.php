{{-- Tombol pil. variant: primary|secondary|ghost|light|outline-light (dua terakhir untuk di atas panel gelap). arrow: lingkaran panah untuk aksi "maju" --}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'disabled' => false, 'arrow' => false])
@php
    $variant = $disabled ? 'disabled' : $variant;
    $classes = 'group relative inline-flex h-11 items-center justify-center gap-2 whitespace-nowrap rounded-full text-sm font-semibold leading-none transition-[transform,background-color,color,box-shadow] duration-200 ease-spring active:scale-[.97] '
        .($arrow ? 'pl-5 pr-1.5 ' : 'px-5 ')
        .match ($variant) {
            'primary' => 'bg-primary text-text-on-primary shadow-primary hover:bg-primary-hover hover:shadow-primary-strong',
            'secondary' => 'bg-primary-subtle text-primary ring-1 ring-inset ring-primary-border hover:bg-surface',
            'ghost' => 'bg-surface/60 text-text-secondary ring-1 ring-inset ring-border-strong hover:bg-surface hover:text-text',
            'danger' => 'bg-danger text-white hover:brightness-90',
            'light' => 'bg-surface text-primary shadow-float hover:bg-primary-subtle',
            'outline-light' => 'text-text-on-primary/85 ring-1 ring-inset ring-white/30 hover:bg-white/10 hover:text-text-on-primary',
            'disabled' => 'cursor-not-allowed bg-surface-muted text-text-disabled active:scale-100',
        };
    $arrowTone = in_array($variant, ['primary'], true) ? 'bg-surface text-primary' : 'bg-primary text-text-on-primary';
@endphp
@if ($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>
@endif
    {{ $slot }}
    @if ($arrow)
        <span aria-hidden="true" class="ml-1 flex size-8 items-center justify-center rounded-full transition-transform duration-300 ease-spring group-hover:translate-x-0.5 group-hover:-rotate-45 {{ $arrowTone }}">
            <svg viewBox="0 0 16 16" fill="none" class="size-4"><path d="M3 8h10m0 0L9 4m4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
    @endif
@if ($href && ! $disabled)
    </a>
@else
    </button>
@endif

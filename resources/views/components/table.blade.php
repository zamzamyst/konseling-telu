<div {{ $attributes->class('glass overflow-x-auto rounded-lg') }}>
    <table class="table-reflow w-full text-left text-sm [&_td]:px-4 [&_td]:py-4 [&_td]:whitespace-nowrap [&_td]:align-middle [&_th]:whitespace-nowrap [&_th]:px-4 [&_th]:pt-4 [&_th]:pb-3 [&_th]:font-semibold">
        <thead class="border-b border-border/80 text-xs text-text-secondary">
            <tr>{{ $head }}</tr>
        </thead>
        <tbody class="divide-y divide-border/70 [&>tr]:transition-colors [&>tr:hover]:bg-surface/70">
            {{ $slot }}
        </tbody>
    </table>
</div>

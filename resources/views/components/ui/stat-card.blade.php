@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'activity',
    'tone' => 'neutral',
])

@php
    $iconClass = match ($tone) {
        'emerald' => 'text-emerald-700 bg-emerald-50 border-emerald-200/70',
        'amber' => 'text-amber-700 bg-amber-50 border-amber-200/70',
        'rose' => 'text-rose-700 bg-rose-50 border-rose-200/70',
        default => 'text-stone-700 bg-stone-100 border-stone-200/70',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-stone-200 bg-white p-5 transition hover:border-stone-300']) }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">{{ $label }}</p>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg border {{ $iconClass }}">
            <i data-lucide="{{ $icon }}" class="h-3.5 w-3.5"></i>
        </span>
    </div>
    <p class="mt-2.5 tabular-nums text-2xl font-bold tracking-tight text-stone-950">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-stone-500">{{ $hint }}</p>
    @endif
</div>

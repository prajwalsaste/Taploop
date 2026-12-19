@props([
    'icon' => 'sparkles',
    'title' => 'Nothing here yet',
    'description' => 'Get started by creating your first entry.',
])

<div {{ $attributes->merge(['class' => 'rounded-3xl border border-dashed border-stone-300 bg-white p-10 text-center']) }}>
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
        <i data-lucide="{{ $icon }}" class="h-6 w-6"></i>
    </span>
    <h3 class="mt-4 text-base font-bold text-stone-900">{{ $title }}</h3>
    <p class="mx-auto mt-1 max-w-sm text-sm text-stone-500">{{ $description }}</p>
    @if (isset($action))
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>

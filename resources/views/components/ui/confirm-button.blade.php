@props([
    'message' => 'Are you sure you want to perform this action?',
    'buttonClass' => 'rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-50',
])

<button
    type="submit"
    onclick="return confirm(@js($message))"
    {{ $attributes->merge(['class' => $buttonClass]) }}
>
    {{ $slot }}
</button>

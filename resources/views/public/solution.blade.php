@extends('layouts.app')

@section('title', $data['badge'] . ' — TapLoop Solutions')

@section('body')
<div class="min-h-screen bg-[#F7F8F6] text-[#17221D]">
    <header class="border-b border-[#E4E9E5] bg-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#123C32] text-white">
                    <i data-lucide="stamp" class="h-4 w-4"></i>
                </span>
                <span class="text-base font-extrabold text-[#17221D]">TapLoop</span>
            </a>
            <div class="hidden items-center gap-4 text-xs font-semibold text-[#66736D] md:flex">
                @foreach ($allIndustries as $slug)
                    <a href="{{ route('solutions.show', $slug) }}" class="capitalize {{ $slug === $industry ? 'text-[#123C32] underline underline-offset-4' : 'hover:text-[#17221D]' }}">{{ $slug }}</a>
                @endforeach
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-[#17221D] hover:bg-stone-100">Login</a>
                <a href="{{ route('register.business') }}" class="tl-btn-primary py-2 text-xs">Start Trial</a>
            </div>
        </div>
    </header>

    <section class="border-b border-[#E4E9E5] bg-white py-14 sm:py-20">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
            <div class="lg:col-span-6">
                <span class="text-xs font-semibold uppercase tracking-widest text-[#176B54]">{{ $data['badge'] }}</span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-[#17221D] sm:text-4xl">{{ $data['title'] }}</h1>
                <p class="mt-4 text-base leading-relaxed text-[#66736D]">{{ $data['subtitle'] }}</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register.business') }}" class="tl-btn-primary">Launch {{ ucfirst($industry) }} Workspace</a>
                    @if (!empty($data['sample_slug']))
                        <a href="{{ route('public.business', $data['sample_slug']) }}" class="tl-btn-secondary">Preview Sample Page</a>
                    @endif
                </div>
            </div>
            <div class="overflow-hidden rounded-xl border border-[#E4E9E5] lg:col-span-6">
                <img src="{{ $data['image'] }}" alt="{{ $data['badge'] }}" class="h-72 w-full object-cover sm:h-96">
            </div>
        </div>
    </section>

    <section class="py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-xl font-extrabold text-[#17221D]">Key Operational Workflows</h2>
            <div class="mt-6 grid gap-5 md:grid-cols-3">
                @foreach ($data['workflows'] as $wf)
                    <div class="tl-card p-6">
                        <h3 class="text-base font-bold text-[#17221D]">{{ $wf['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#66736D]">{{ $wf['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection

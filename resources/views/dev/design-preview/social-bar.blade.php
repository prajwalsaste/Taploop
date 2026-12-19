@php
    $gUrl = $googleReviewUrl ?? null;
    $socialList = $socials ?? [];
@endphp

@if ($gUrl)
    <a href="{{ $gUrl }}" target="_blank" rel="noopener noreferrer"
       class="mt-3 flex h-[50px] items-center justify-between border-y px-1 text-[14px] font-medium transition hover:opacity-80 active:scale-[0.99]"
       style="border-color: var(--dp-border);">
        <span class="flex items-center gap-3">
            <svg viewBox="0 0 24 24" class="h-[18px] w-[18px] shrink-0" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.11-2.96l-3.88-3.05c-1.09.73-2.5 1.16-4.23 1.16-3.25 0-6.01-2.19-7-5.14H1.01v3.14C3.03 21.17 7.21 24 12 24Z"/>
                <path fill="#FBBC05" d="M5 14.01c-.25-.73-.39-1.52-.39-2.33s.14-1.6.39-2.33V6.21H1.01C.37 7.49 0 8.95 0 11.68s.37 4.19 1.01 5.47l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.79 0 3.4.61 4.67 1.82l3.49-3.49C18.07 1.19 15.29 0 12 0 7.21 0 3.03 2.83 1.01 6.21l3.99 3.14c.99-2.95 3.75-4.6 7-4.6Z"/>
            </svg>
            <span>Review us on Google</span>
        </span>
        <i data-lucide="arrow-up-right" class="h-[18px] w-[18px] opacity-60"></i>
    </a>
@endif

@if (!empty($socialList))
    <div class="mt-3.5 flex flex-wrap items-center justify-center gap-3">
        @if (!empty($socialList['instagram']))
            <a href="{{ $socialList['instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"
               class="flex h-11 w-11 items-center justify-center rounded-full border transition hover:scale-105 active:scale-95" style="border-color: var(--dp-border);">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                </svg>
            </a>
        @endif
        @if (!empty($socialList['facebook']))
            <a href="{{ $socialList['facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
               class="flex h-11 w-11 items-center justify-center rounded-full border text-[#1877F2] transition hover:scale-105 active:scale-95" style="border-color: var(--dp-border);">
                <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current" aria-hidden="true">
                    <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                </svg>
            </a>
        @endif
        @if (!empty($socialList['whatsapp']))
            <a href="{{ $socialList['whatsapp'] }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"
               class="flex h-11 w-11 items-center justify-center rounded-full border text-[#25D366] transition hover:scale-105 active:scale-95" style="border-color: var(--dp-border);">
                <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current" aria-hidden="true">
                    <path d="M12.031 0C5.397 0 .006 5.392.006 12.025c0 2.12.554 4.19 1.606 6.013L0 24l6.103-1.6a11.98 11.98 0 0 0 5.928 1.518h.005c6.633 0 12.024-5.392 12.024-12.025C24.06 5.392 18.664 0 12.031 0zm6.988 17.07c-.296.834-1.719 1.594-2.387 1.691-.623.091-1.414.13-2.28-.143-.525-.167-1.198-.39-2.062-.763-3.627-1.565-5.995-5.21-6.176-5.451-.18-.241-1.474-1.96-1.474-3.739 0-1.778.932-2.653 1.263-3.014.331-.362.723-.452.964-.452.241 0 .482.002.693.013.222.011.52-.084.814.622.296.716 1.008 2.463 1.097 2.644.089.18.149.391.03.631-.12.241-.18.391-.361.602-.18.21-.38.47-.542.631-.181.181-.37.377-.159.739.21.362.936 1.545 2.011 2.502 1.382 1.23 2.548 1.613 2.91 1.793.362.181.573.151.784-.09.211-.242.904-1.055 1.145-1.417.24-.361.482-.301.813-.181.331.12 2.106.993 2.467 1.174.362.181.603.271.693.422.09.151.09.874-.206 1.708z"/>
                </svg>
            </a>
        @endif
        @if (!empty($socialList['youtube']))
            <a href="{{ $socialList['youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube"
               class="flex h-11 w-11 items-center justify-center rounded-full border text-[#FF0000] transition hover:scale-105 active:scale-95" style="border-color: var(--dp-border);">
                <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current" aria-hidden="true">
                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                </svg>
            </a>
        @endif
        @if (!empty($socialList['website']))
            <a href="{{ $socialList['website'] }}" target="_blank" rel="noopener noreferrer" aria-label="Website"
               class="flex h-11 w-11 items-center justify-center rounded-full border transition hover:scale-105 active:scale-95" style="border-color: var(--dp-border);">
                <i data-lucide="globe" class="h-5 w-5"></i>
            </a>
        @endif
    </div>
@endif

<p class="mt-3 text-center text-[10.5px] font-medium tracking-[0.06em]" style="color: var(--dp-muted);">
    Powered by TapLoop
</p>

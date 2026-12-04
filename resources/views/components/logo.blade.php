@props(['tone' => 'dark', 'tagline' => true])

@php
    $isLight = $tone === 'light';

    $ink = $isLight ? '#ffffff' : '#0a0a0a';
    $muted = $isLight ? '#8f8f8f' : '#737373';
    $markBg = $isLight ? '#ffffff' : '#0a0a0a';
    $markInk = $isLight ? '#0a0a0a' : '#ffffff';
@endphp

<div {{ $attributes->merge(['class' => 'brand-lockup']) }}>
    <svg width="38"
         height="38"
         viewBox="0 0 38 38"
         fill="none"
         aria-hidden="true"
         class="brand-mark">
        <rect width="38" height="38" rx="9" fill="{{ $markBg }}"/>

        <path d="M10.5 17.6 19 10.5l8.5 7.1V27a1.5 1.5 0 0 1-1.5 1.5h-4.6v-6.2h-4.8v6.2H12A1.5 1.5 0 0 1 10.5 27V17.6Z"
              stroke="{{ $markInk }}"
              stroke-width="1.7"
              stroke-linejoin="round"/>
    </svg>

    <span class="brand-text">
        <span class="brand-name" style="color: {{ $ink }};">Kosanku</span>

        @if($tagline)
            <span class="brand-tagline" style="color: {{ $muted }};">
                Manajemen Kos
            </span>
        @endif
    </span>
</div>

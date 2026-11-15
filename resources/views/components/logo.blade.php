@props(['class' => 'brand-mark'])

<svg
    {{ $attributes->merge([
        'class' => $class,
        'viewBox' => '0 0 24 24',
        'fill' => 'none',
        'aria-hidden' => 'true',
        'focusable' => 'false',
    ]) }}
>
    <path d="M6 19v-5.5A2.5 2.5 0 0 1 8.5 11h7a2.5 2.5 0 0 0 2.5-2.5V5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
    <circle cx="6" cy="19" r="2" fill="currentColor"/>
    <circle cx="18" cy="5" r="2" fill="currentColor"/>
    <circle cx="12" cy="11" r="1.4" fill="currentColor"/>
</svg>

@props(['variant' => 'secondary', 'size' => null, 'href' => null, 'icon' => null, 'iconAfter' => null, 'type' => 'button'])

@php
    $classes = array_filter([
        'button',
        'button-'.$variant,
        $size ? 'button-'.$size : null,
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" :size="16" />
        @endif
        {{ $slot }}
        @if ($iconAfter)
            <x-icon :name="$iconAfter" :size="16" class="button-arrow" />
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" :size="16" />
        @endif
        {{ $slot }}
        @if ($iconAfter)
            <x-icon :name="$iconAfter" :size="16" class="button-arrow" />
        @endif
    </button>
@endif

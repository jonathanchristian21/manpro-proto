@props(['eyebrow' => null, 'title', 'description' => null, 'headingId' => null])

<div class="section-intro">
    <div>
        @if ($eyebrow)
            <span class="eyebrow">{{ $eyebrow }}</span>
        @endif
        <h2 @if ($headingId) id="{{ $headingId }}" @endif class="section-title">{{ $title }}</h2>
        @if ($description)
            <p class="section-description">{{ $description }}</p>
        @endif
    </div>
    @isset($aside)
        {{ $aside }}
    @endisset
</div>

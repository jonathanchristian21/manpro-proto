@props(['eyebrow', 'title', 'subtitle' => null])

<section class="page-hero">
    <div class="page-shell">
        <div class="page-hero__grid">
            <div>
                <span class="eyebrow">{{ $eyebrow }}</span>
                <h1 class="page-hero__title">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="page-hero__subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($aside)
                <div class="page-hero__aside">
                    {{ $aside }}
                </div>
            @endisset
        </div>
    </div>
</section>

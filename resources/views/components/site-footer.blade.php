@props(['footer', 'university'])

<footer class="site-footer">
    <div class="page-shell">
        <div class="site-footer__main">
            <div class="site-footer__brand">
                <a href="{{ route('overview') }}" class="site-brand" aria-label="Pathway — return to overview">
                    <x-logo class="brand-mark" />
                    <span class="brand-wordmark">Pathway</span>
                </a>
                <p class="site-footer__tagline">{{ $footer['tagline'] }}</p>
                <p class="site-footer__meta">
                    {{ $footer['project'] }}<br>
                    {{ $university['name'] }} · {{ $university['city'] }}
                </p>
            </div>

            <nav class="site-footer__nav" aria-label="Footer">
                <div>
                    <p class="site-footer__heading">Explore</p>
                    <div class="site-footer__links">
                        @foreach (array_slice($footer['links'], 0, 3) as $link)
                            <a href="{{ route($link['route']) }}" class="site-footer__link">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="site-footer__heading">Plan</p>
                    <div class="site-footer__links">
                        @foreach (array_slice($footer['links'], 3) as $link)
                            <a href="{{ route($link['route']) }}" class="site-footer__link">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            </nav>
        </div>

        <div class="site-footer__bottom">
            <p>© {{ date('Y') }} Pathway. Academic planning for {{ $university['cohort'] }}.</p>
        </div>
    </div>
</footer>

@props(['student', 'academicYear', 'university'])

@php
    $links = [
        ['label' => 'Overview', 'route' => 'overview'],
        ['label' => 'Profile', 'route' => 'profile'],
        ['label' => 'Recommendations', 'route' => 'recommendations'],
        ['label' => 'Pathways', 'route' => 'pathways'],
        // Insights is temporarily hidden until it is needed again.
        // ['label' => 'Insights', 'route' => 'insights'],
        ['label' => 'Study Plan', 'route' => 'study-plan'],
    ];
@endphp

<header class="site-header" data-site-header>
    <div class="page-shell site-header__inner">
        <a href="{{ route('overview') }}" class="site-brand" aria-label="Pathway · return to overview">
            <x-logo class="brand-mark" />
            <span class="brand-wordmark">Pathway</span>
            <span class="brand-divider" aria-hidden="true"></span>
            <span class="university-label">{{ $university['short_name'] }}</span>
        </a>

        <nav class="desktop-nav" aria-label="Primary">
            <ul class="nav-list">
                @foreach ($links as $link)
                    <li>
                        <a
                            href="{{ route($link['route']) }}"
                            class="nav-link"
                            @if (request()->routeIs($link['route'])) aria-current="page" @endif
                        >
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="header-actions">
            <span class="year-chip">
                <span class="year-chip__dot" aria-hidden="true"></span>
                {{ $academicYear['short'] }}
            </span>
            <button
                type="button"
                class="theme-toggle"
                aria-label="Switch to dark theme"
                aria-pressed="false"
                title="Switch to dark theme"
                data-theme-toggle
            >
                <x-icon name="moon" :size="17" class="theme-toggle__icon theme-toggle__icon--light" />
                <x-icon name="sun" :size="17" class="theme-toggle__icon theme-toggle__icon--dark" />
            </button>
            <a href="{{ route('profile') }}" class="avatar" aria-label="Open {{ $student['name'] }}'s academic profile">
                {{ $student['initials'] }}
            </a>
            <button
                type="button"
                class="menu-toggle"
                aria-expanded="false"
                aria-controls="mobile-navigation"
                aria-label="Open navigation menu"
                data-menu-toggle
            >
                <x-icon name="menu" :size="18" />
            </button>
        </div>
    </div>

    <span class="header-scroll-progress" data-scroll-progress aria-hidden="true"><span></span></span>

    <div class="mobile-nav" id="mobile-navigation" hidden data-mobile-nav>
        <div class="page-shell mobile-nav__inner">
            <nav aria-label="Mobile">
                <div class="mobile-nav__links">
                    @foreach ($links as $link)
                        <a
                            href="{{ route($link['route']) }}"
                            class="mobile-nav__link"
                            @if (request()->routeIs($link['route'])) aria-current="page" @endif
                        >
                            {{ $link['label'] }}
                            <x-icon :name="request()->routeIs($link['route']) ? 'check' : 'chevron-right'" :size="16" />
                        </a>
                    @endforeach
                </div>
            </nav>
            <div class="mobile-nav__meta">
                <span class="mobile-nav__student">
                    <span class="avatar" aria-hidden="true">{{ $student['initials'] }}</span>
                    {{ $student['first_name'] }} · {{ $student['program'] }}
                </span>
                <span class="tag">{{ $academicYear['short'] }}</span>
            </div>
        </div>
    </div>
</header>

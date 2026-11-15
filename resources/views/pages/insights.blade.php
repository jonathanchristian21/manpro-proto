@extends('layouts.app')

@section('title', 'Academic Insights')
    @section('meta_description', 'Course combinations across BIS cohorts, 2022–2026.')

@section('content')
    <x-page-hero
        eyebrow="Academic insights"
        title="Patterns are useful when their limits are visible."
        subtitle="An illustrative reading of course combinations across Business Information System cohorts from 2022 to 2026."
    >
        <x-slot:aside>
            <div class="insights-hero__scope" aria-label="Dataset scope">
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['period'] }}</strong>
                    Period
                </div>
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['cohorts'] }}</strong>
                    Cohorts
                </div>
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['journeys'] }}</strong>
                    Journeys
                </div>
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['records'] }}</strong>
                    Records
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <div class="page-shell insights-body">
        <article class="insight-section" aria-labelledby="insight-combinations-title">
            <div class="insight-section__grid">
                <div class="insight-section__intro">
                    <p class="insight-index">Course combinations</p>
                    <h2 class="insight-section__title" id="insight-combinations-title">Courses that travel together.</h2>
                    <p class="insight-section__description">
                        These pairings appeared most often in the illustrative sample. They describe co-occurrence, not
                        a requirement or a guarantee of a better outcome.
                    </p>
                </div>

                <div class="insight-section__visual">
                    <div class="insight-bars">
                        @foreach ($insights['combinations'] as $combination)
                            <div class="insight-bar">
                                <div class="insight-bar__top">
                                    <span class="insight-bar__label">{{ $combination['label'] }}</span>
                                    <span class="insight-bar__value">{{ $combination['value'] }}%</span>
                                </div>
                                <div class="insight-bar__track" aria-hidden="true">
                                    <span class="insight-bar__fill" style="--bar-value: {{ $combination['value'] }}%"></span>
                                </div>
                                <p class="insight-bar__note">{{ $combination['note'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="insight-footnote">
                        Share of the 2022–2026 BIS sample that took both courses within the same academic year.
                    </p>
                </div>
            </div>
        </article>
    </div>
@endsection

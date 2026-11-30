@extends('layouts.app')

@section('title', 'Academic Insights')
@section('meta_description', 'A database view of faculties, study programs, courses, and curriculum placements.')

@section('content')
    <x-page-hero
        title="A curriculum database, read at a glance."
        subtitle="These numbers come directly from the faculties, study programs, courses, curricula, and curriculum placements stored in the application."
    >
        <x-slot:aside>
            <div class="insights-hero__scope" aria-label="Dataset scope">
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['faculties'] }}</strong>
                    Faculties
                </div>
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['programs'] }}</strong>
                    Programs
                </div>
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['courses'] }}</strong>
                    Courses
                </div>
                <div class="insights-scope__item">
                    <strong>{{ $insights['scope']['curricula'] }}</strong>
                    Curricula
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <div class="page-shell insights-body">
        <article class="insight-section" aria-labelledby="insight-combinations-title">
            <div class="insight-section__grid">
                <div class="insight-section__intro">
                    <h2 class="insight-section__title" id="insight-combinations-title">Courses shared across programs.</h2>
                    <p class="insight-section__description">
                        These courses appear in the most curricula. A shared course can serve several study programs,
                        but the curriculum still decides whether it is mandatory or elective for each program.
                    </p>
                </div>

                <div class="insight-section__visual">
                    <div class="insight-bars">
                        @forelse ($insights['combinations'] as $combination)
                            <div class="insight-bar">
                                <div class="insight-bar__top">
                                    <span class="insight-bar__label">{{ $combination['label'] }}</span>
                                    <span class="insight-bar__value">{{ $combination['value'] }}%</span>
                                </div>
                                <div class="insight-bar__track" aria-hidden="true">
                                    <span class="insight-bar__fill" style="--bar-value: {{ $combination['value'] }}%"></span>
                                </div>
                                <p class="insight-bar__note">{{ $combination['code'] }} · {{ $combination['note'] }}</p>
                            </div>
                        @empty
                            <p class="body-copy">No course is attached to a curriculum yet.</p>
                        @endforelse
                    </div>
                    <p class="insight-footnote">
                        Bar length is relative to the most widely shared course in the database. Notes show the number of curricula that include the course.
                    </p>
                </div>
            </div>
        </article>

        <article class="insight-section" aria-labelledby="insight-composition-title">
            <div class="insight-section__grid">
                <div class="insight-section__intro">
                    <h2 class="insight-section__title" id="insight-composition-title">Mandatory versus elective placements.</h2>
                    <p class="insight-section__description">
                        Every curriculum placement is classified as either a mandatory course or an elective. The split below
                        counts placements, not unique courses, so a course can appear in both groups across different programs.
                    </p>
                </div>

                <div class="insight-section__visual">
                    <div class="insight-bars">
                        <div class="insight-bar">
                            <div class="insight-bar__top">
                                <span class="insight-bar__label">Mandatory</span>
                                <span class="insight-bar__value">{{ $insights['composition']['mandatory_percent'] }}%</span>
                            </div>
                            <div class="insight-bar__track" aria-hidden="true">
                                <span class="insight-bar__fill" style="--bar-value: {{ $insights['composition']['mandatory_percent'] }}%"></span>
                            </div>
                            <p class="insight-bar__note">{{ number_format($insights['composition']['mandatory']) }} placements</p>
                        </div>
                        <div class="insight-bar">
                            <div class="insight-bar__top">
                                <span class="insight-bar__label">Elective</span>
                                <span class="insight-bar__value">{{ $insights['composition']['elective_percent'] }}%</span>
                            </div>
                            <div class="insight-bar__track" aria-hidden="true">
                                <span class="insight-bar__fill" style="--bar-value: {{ $insights['composition']['elective_percent'] }}%"></span>
                            </div>
                            <p class="insight-bar__note">{{ number_format($insights['composition']['elective']) }} placements</p>
                        </div>
                    </div>
                    <p class="insight-footnote">
                        {{ number_format($insights['scope']['placements']) }} curriculum placements in total.
                    </p>
                </div>
            </div>
        </article>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Course Pathways')
@section('meta_description', 'A curriculum map of your study program, grouped by recommended semester with mandatory and elective filters.')

@section('body_class', 'page-pathways')

@section('content')
    @php
        $semesters = $pathways['semesters'];
        $nodes = collect($pathways['nodes']);
        $semesterIndexes = collect($semesters)->pluck('number')->flip();
        $columnWidth = 190;
        $nodeOffset = 20;
        $nodeWidth = 158;
        $nodeHeight = 62;
        $laneHeight = 82;
        $nodeTop = 96;
        $canvasWidth = count($semesters) * $columnWidth;
        $maxLane = max(0, (int) $nodes->max('lane'));
        $canvasHeight = $nodeTop + (($maxLane + 1) * $laneHeight) + 20;
        $nodeCountBySemester = $nodes->countBy('semester');
        $counts = $pathways['counts'];
    @endphp

    <x-page-hero
        title="See how the curriculum sequences your courses."
        subtitle="Every course in your program's active curriculum, grouped by the semester the curriculum recommends. Select a course to see its category and the recommendation link."
    >
        <x-slot:aside>
            <div class="pathway-hero__aside">
                <div class="pathway-hero__stat">
                    <strong>{{ $counts['courses'] }}</strong>
                    courses mapped
                </div>
                <div class="pathway-hero__stat">
                    <strong>{{ $counts['semesters'] }}</strong>
                    semesters used
                </div>
                <div class="pathway-hero__stat">
                    <strong>{{ $counts['mandatory'] }}</strong>
                    mandatory · {{ $counts['elective'] }} elective
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <section class="pathways-body" aria-labelledby="pathway-explorer-title">
        <div class="page-shell">
            <div class="pathway-toolbar">
                <div class="filter-bar" role="group" aria-label="Filter pathway by category">
                    @foreach ($pathways['filters'] as $filter)
                        <button
                            type="button"
                            class="filter-button"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            data-pathway-filter="{{ $filter['key'] }}"
                        >
                            {{ $filter['label'] }}
                        </button>
                    @endforeach
                </div>
                <div class="pathway-toolbar__meta">
                    <span data-pathway-count>Showing all {{ $nodes->count() }} courses</span>
                    <span aria-hidden="true">·</span>
                    <span>Recommended semester order</span>
                </div>
            </div>

            <div class="pathway-explorer" aria-labelledby="pathway-explorer-title">
                <div class="pathway-explorer__top">
                    <h2 class="pathway-explorer__label" id="pathway-explorer-title">{{ $pathways['label'] }}</h2>
                    <span class="pathway-explorer__hint">
                        <x-icon name="mouse-pointer" :size="12" />
                        Select a course to see its curriculum context
                    </span>
                </div>

                <div class="pathway-canvas-frame" data-pathway-scroll-frame>
                    <div class="pathway-canvas-scroll scroll-x" data-pathway-scroll>
                        <div
                            class="pathway-canvas"
                            data-pathway-canvas
                            style="--pathway-canvas-width: {{ $canvasWidth }}px; --pathway-canvas-height: {{ $canvasHeight }}px;"
                        >
                            @foreach ($semesters as $semester)
                                @php
                                    $index = $loop->index;
                                    $count = $nodeCountBySemester[$semester['number']] ?? 0;
                                @endphp
                                <div
                                    @class([
                                        'pathway-semester',
                                        'is-current' => (int) $semester['number'] === (int) $student['semester'],
                                    ])
                                    style="--semester: {{ $index }}"
                                    aria-hidden="true"
                                >
                                    <div class="pathway-semester__head">
                                        <span class="pathway-semester__label">{{ $semester['label'] }}</span>
                                        <span class="pathway-semester__sks">{{ $count }} {{ $count === 1 ? 'course' : 'courses' }}</span>
                                    </div>
                                    <span class="pathway-semester__meta">{{ $semester['term'] }}</span>
                                </div>
                            @endforeach

                            @foreach ($nodes as $node)
                                @php
                                    $semesterIndex = $semesterIndexes[$node['semester']];
                                @endphp
                                <button
                                    type="button"
                                    @class([
                                        'pathway-node',
                                        'is-completed' => $node['completed'],
                                    ])
                                    style="--semester: {{ $semesterIndex }}; --lane: {{ $node['lane'] }};"
                                    data-pathway-node
                                    data-node-id="{{ $node['id'] }}"
                                    data-categories="{{ implode(' ', $node['categories']) }}"
                                    data-semester="{{ $node['semester'] }}"
                                    data-completed="{{ $node['completed'] ? 'true' : 'false' }}"
                                    aria-pressed="false"
                                    aria-label="{{ $node['name'] }}, semester {{ $node['semester'] }}, {{ $node['category_label'] }}{{ $node['completed'] ? ', completed' : '' }}"
                                >
                                    <span class="pathway-node__name">{{ $node['name'] }}</span>
                                    @if ($node['completed'])
                                        <span class="pathway-node__status" aria-hidden="true" title="Completed">
                                            <x-icon name="check" :size="11" />
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pathway-legend">
                    <span class="pathway-legend__item">
                        <span class="tag">Mandatory</span>
                    </span>
                    <span class="pathway-legend__item">
                        <span class="tag">Elective</span>
                    </span>
                    <span class="pathway-legend__item">
                        <span class="pathway-legend__swatch pathway-legend__swatch--completed" aria-hidden="true"></span>
                        <span>Completed</span>
                    </span>
                    <span class="pathway-scroll-hint" data-pathway-scroll-hint>
                        <x-icon name="arrow-right" :size="13" />
                        Scroll for later semesters
                    </span>
                </div>
            </div>

            <div class="pathway-lower">
                <div class="pathway-detail" data-pathway-detail aria-live="polite">
                    <div class="pathway-detail__top">
                        <div>
                            <p class="pathway-detail__eyebrow">Selected course</p>
                            <h2 class="pathway-detail__title" data-detail-title>Select a course</h2>
                            <p class="pathway-detail__description" data-detail-description>Click a course in the map to see its curriculum context.</p>
                        </div>
                        <span class="tag tag-accent" data-detail-semester hidden></span>
                    </div>

                    <div class="pathway-detail__next">
                        <p class="pathway-detail__next-label">Course category</p>
                        <div class="pathway-detail__next-list" data-detail-next>
                            <span class="tag">Select a course to see its category.</span>
                        </div>
                    </div>

                    <a
                        href="{{ route('recommendations') }}"
                        class="pathway-detail__link"
                        data-detail-link
                        aria-disabled="true"
                        tabindex="-1"
                    >
                        View related recommendations
                        <x-icon name="arrow-up-right" :size="14" />
                    </a>
                </div>

                <aside class="pathway-reading" aria-labelledby="pathway-reading-title">
                    <h2 class="pathway-reading__title" id="pathway-reading-title">How to read this map</h2>
                    <p class="pathway-reading__copy">
                        Each column is a semester. Courses are placed where the curriculum recommends them.
                    </p>
                    <div class="pathway-reading__list">
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            A node is a course placement in the recommended semester.
                        </span>
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            Select a course to see whether it is mandatory or elective.
                        </span>
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            Filtering dims courses outside the chosen category.
                        </span>
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            The map shows the active curriculum for {{ $pathways['program'] }}.
                        </span>
                    </div>
                    <div class="info-note" style="margin-top: 1rem;">
                        <x-icon name="info" :size="14" />
                        <span>{{ $counts['courses'] }} courses across {{ $counts['semesters'] }} curriculum semesters. Prerequisite relations are not stored in the curriculum database.</span>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@push('page-data')
    <x-json-data :data="[
        'pathways' => $pathways,
        'recommendationIds' => $recommendationIds,
        'routes' => [
            'recommendations' => route('recommendations'),
        ],
    ]" />
@endpush

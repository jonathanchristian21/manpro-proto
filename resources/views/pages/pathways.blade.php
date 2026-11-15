@extends('layouts.app')

@section('title', 'Course Pathways')
@section('meta_description', 'A complete BIS 2024 curriculum map of all 47 courses across eight semesters, with prerequisites, filters, and node details.')

@section('content')
    @php
        $semesters = $pathways['semesters'];
        $nodes = collect($pathways['nodes']);
        $semesterIndexes = collect($semesters)->pluck('number')->flip();
        $columnWidth = 190;
        $nodeOffset = 20;
        $nodeWidth = 158;
        $nodeHeight = 64;
        $laneHeight = 82;
        $nodeTop = 96;
        $canvasWidth = count($semesters) * $columnWidth;
        $maxLane = $nodes->max('lane');
        $canvasHeight = $nodeTop + (($maxLane + 1) * $laneHeight) + 20;
        $laneGap = $laneHeight - $nodeHeight;
        $channelInset = 8;
        $cornerRadius = 8;

        $positions = [];
        foreach ($nodes as $node) {
            $semesterIndex = $semesterIndexes[$node['semester']];
            $left = ($semesterIndex * $columnWidth) + $nodeOffset;
            $top = $nodeTop + ($node['lane'] * $laneHeight);

            $positions[$node['id']] = [
                'left' => $left,
                'right' => $left + $nodeWidth,
                'top' => $top,
                'bottom' => $top + $nodeHeight,
                'centerY' => $top + ($nodeHeight / 2),
                'semester' => $node['semester'],
                'lane' => $node['lane'],
            ];
        }

        $roundedPath = function (array $points) use ($cornerRadius): string {
            $filtered = [];
            foreach ($points as $point) {
                $last = end($filtered);

                if ($last === false || $last[0] !== $point[0] || $last[1] !== $point[1]) {
                    $filtered[] = $point;
                }
            }

            if (count($filtered) < 2) {
                return '';
            }

            $path = 'M '.$filtered[0][0].' '.$filtered[0][1];

            for ($index = 1; $index < count($filtered) - 1; $index++) {
                [$previousX, $previousY] = $filtered[$index - 1];
                [$currentX, $currentY] = $filtered[$index];
                [$nextX, $nextY] = $filtered[$index + 1];

                $incomingLength = abs($currentX - $previousX) + abs($currentY - $previousY);
                $outgoingLength = abs($nextX - $currentX) + abs($nextY - $currentY);
                $radius = min($cornerRadius, $incomingLength / 2, $outgoingLength / 2);

                $entryX = $currentX + (($previousX - $currentX) <=> 0) * $radius;
                $entryY = $currentY + (($previousY - $currentY) <=> 0) * $radius;
                $exitX = $currentX + (($nextX - $currentX) <=> 0) * $radius;
                $exitY = $currentY + (($nextY - $currentY) <=> 0) * $radius;

                $path .= ' L '.$entryX.' '.$entryY;
                $path .= ' Q '.$currentX.' '.$currentY.' '.$exitX.' '.$exitY;
            }

            $last = end($filtered);
            $path .= ' L '.$last[0].' '.$last[1];

            return $path;
        };

        $connectionPaths = [];
        foreach ($pathways['connections'] as $connection) {
            if (! isset($positions[$connection['from']], $positions[$connection['to']])) {
                continue;
            }

            $from = $positions[$connection['from']];
            $to = $positions[$connection['to']];
            $semesterSpan = $to['semester'] - $from['semester'];

            if ($semesterSpan === 1 && $from['centerY'] === $to['centerY']) {
                $points = [
                    [$from['right'], $from['centerY']],
                    [$to['left'], $to['centerY']],
                ];
            } elseif ($semesterSpan === 1) {
                $midX = ($from['right'] + $to['left']) / 2;
                $points = [
                    [$from['right'], $from['centerY']],
                    [$midX, $from['centerY']],
                    [$midX, $to['centerY']],
                    [$to['left'], $to['centerY']],
                ];
            } else {
                if ($from['lane'] === $to['lane']) {
                    $corridorY = $from['lane'] < 2
                        ? $from['bottom'] + ($laneGap / 2)
                        : $from['top'] - ($laneGap / 2);
                } else {
                    $corridorY = $from['lane'] < $to['lane']
                        ? $from['bottom'] + ($laneGap / 2)
                        : $from['top'] - ($laneGap / 2);
                }

                $channelFromX = $from['right'] + $channelInset;
                $channelToX = $to['left'] - $channelInset;

                $points = [
                    [$from['right'], $from['centerY']],
                    [$channelFromX, $from['centerY']],
                    [$channelFromX, $corridorY],
                    [$channelToX, $corridorY],
                    [$channelToX, $to['centerY']],
                    [$to['left'], $to['centerY']],
                ];
            }

            $connectionPaths[] = [
                'from' => $connection['from'],
                'to' => $connection['to'],
                'type' => $connection['type'],
                'path' => $roundedPath($points),
            ];
        }

        $selectedId = $selectedNode['id'];
        $nodeCountBySemester = $nodes->countBy('semester');
        $courseCatalog = collect($courseCatalog);
        $semesterSks = $nodes
            ->groupBy('semester')
            ->map(fn ($semesterNodes): int => $semesterNodes->sum(
                fn (array $node): int => (int) ($courseCatalog[$node['code']]['sks'] ?? 0)
            ));
    @endphp

    <x-page-hero
        eyebrow="Course pathways"
        title="See how one course opens the next."
        subtitle="A connected map of the full BIS 2024 curriculum across eight semesters. Lines mark prerequisite relationships only. Select any course to trace what it builds on and what it unlocks."
    >
        <x-slot:aside>
            <div class="pathway-hero__aside">
                <div class="pathway-hero__stat">
                    <strong>{{ $nodes->count() }}</strong>
                    courses mapped
                </div>
                <div class="pathway-hero__stat">
                    <strong>{{ count($connectionPaths) }}</strong>
                    connections
                </div>
                <div class="pathway-hero__stat">
                    <strong>{{ count($semesters) }}</strong>
                    semesters
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <section class="pathways-body" aria-labelledby="pathway-explorer-title">
        <div class="page-shell">
            <div class="pathway-toolbar">
                <div class="filter-bar" role="group" aria-label="Filter pathway by track">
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
                    <span>Completed, current, and planned courses · eight semesters</span>
                </div>
            </div>

            <div class="pathway-explorer" aria-labelledby="pathway-explorer-title">
                <div class="pathway-explorer__top">
                    <h2 class="pathway-explorer__label" id="pathway-explorer-title">BIS 2024 · full eight-semester curriculum</h2>
                    <span class="pathway-explorer__hint">
                        <x-icon name="mouse-pointer" :size="12" />
                        Select a course to trace its connections
                    </span>
                </div>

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
                                $sks = $semesterSks[$semester['number']] ?? 0;
                            @endphp
                            <div
                                class="pathway-semester"
                                style="--semester: {{ $index }}"
                                aria-hidden="true"
                            >
                                <span class="pathway-semester__label">{{ $semester['label'] }}</span>
                                <span class="pathway-semester__term">{{ $semester['term'] }}</span>
                                <span class="pathway-semester__count">{{ $count }} {{ $count === 1 ? 'course' : 'courses' }} · {{ $sks }} SKS</span>
                            </div>
                        @endforeach

                        <svg
                            class="pathway-connectors"
                            viewBox="0 0 {{ $canvasWidth }} {{ $canvasHeight }}"
                            width="{{ $canvasWidth }}"
                            height="{{ $canvasHeight }}"
                            aria-hidden="true"
                            focusable="false"
                        >
                            <g class="pathway-connections" data-pathway-connections>
                                @foreach ($connectionPaths as $connection)
                                    <path
                                        d="{{ $connection['path'] }}"
                                        data-connection-from="{{ $connection['from'] }}"
                                        data-connection-to="{{ $connection['to'] }}"
                                        @class([
                                            'is-prerequisite' => $connection['type'] === 'prerequisite',
                                            'is-active' => $connection['from'] === $selectedId || $connection['to'] === $selectedId,
                                        ])
                                    />
                                @endforeach
                            </g>
                        </svg>

                        @foreach ($nodes as $node)
                            @php
                                $semesterIndex = $semesterIndexes[$node['semester']];
                            @endphp
                            <button
                                type="button"
                                class="pathway-node {{ $node['id'] === $selectedId ? 'is-selected' : '' }}"
                                style="--semester: {{ $semesterIndex }}; --lane: {{ $node['lane'] }};"
                                data-pathway-node
                                data-node-id="{{ $node['id'] }}"
                                data-categories="{{ implode(' ', $node['categories']) }}"
                                data-semester="{{ $node['semester'] }}"
                                aria-pressed="{{ $node['id'] === $selectedId ? 'true' : 'false' }}"
                                aria-label="{{ $node['name'] }}, {{ $node['code'] }}, semester {{ $node['semester'] }}"
                            >
                                <span class="pathway-node__meta">
                                    <span>{{ $node['code'] }}</span>
                                </span>
                                <span class="pathway-node__name">{{ $node['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="pathway-legend">
                    <span class="pathway-legend__item">
                        <span class="pathway-legend__line pathway-legend__line--dashed" aria-hidden="true"></span>
                        Prerequisite
                    </span>
                    <span class="pathway-legend__item">
                        <span class="pathway-legend__line pathway-legend__line--accent" aria-hidden="true"></span>
                        Selected connections
                    </span>
                </div>
            </div>

            <div class="pathway-lower">
                <div class="pathway-detail" data-pathway-detail aria-live="polite">
                    <div class="pathway-detail__top">
                        <div>
                            <p class="pathway-detail__eyebrow">Selected course · <span data-detail-code>{{ $selectedNode['code'] }}</span></p>
                            <h2 class="pathway-detail__title" data-detail-title>{{ $selectedNode['name'] }}</h2>
                            <p class="pathway-detail__description" data-detail-description>{{ $selectedNode['description'] }}</p>
                        </div>
                        <span class="tag tag-accent" data-detail-semester>Semester {{ $selectedNode['semester'] }}</span>
                    </div>

                    <div class="pathway-detail__next">
                        <p class="pathway-detail__next-label">Opens into</p>
                        <div class="pathway-detail__next-list" data-detail-next>
                            @forelse ($selectedNode['next_courses'] as $nextCourse)
                                <span class="tag">{{ $nextCourse }}</span>
                            @empty
                                <span class="tag">No mapped next course</span>
                            @endforelse
                        </div>
                    </div>

                    <a
                        href="{{ route('recommendations') }}#{{ $selectedNode['code'] }}"
                        class="pathway-detail__link"
                        data-detail-link
                    >
                        View related recommendations
                        <x-icon name="arrow-up-right" :size="14" />
                    </a>
                </div>

                <aside class="pathway-reading" aria-labelledby="pathway-reading-title">
                    <h2 class="pathway-reading__title" id="pathway-reading-title">How to read this map</h2>
                    <p class="pathway-reading__copy">
                        Each column is a semester. Lines mark prerequisite relationships only.
                    </p>
                    <div class="pathway-reading__list">
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            A line shows which course must be completed before another.
                        </span>
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            Selecting a course highlights its prerequisite connections.
                        </span>
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            Filtering dims courses outside the chosen concentration.
                        </span>
                        <span class="pathway-reading__item">
                            <span class="pathway-reading__mark" aria-hidden="true"></span>
                            The map shows the full eight-semester curriculum for BIS 2024.
                        </span>
                    </div>
                    <div class="info-note" style="margin-top: 1rem;">
                        <x-icon name="info" :size="14" />
                        <span>All 47 courses across eight semesters are shown.</span>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@push('page-data')
    <x-json-data :data="[
        'pathways' => $pathways,
        'recommendationCodes' => $recommendationCodes,
        'routes' => [
            'recommendations' => route('recommendations'),
        ],
    ]" />
@endpush

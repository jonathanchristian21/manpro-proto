@props(['label', 'value', 'unit' => null, 'note' => null, 'progress' => null])

<div class="academic-metric">
    <p class="academic-metric__label">{{ $label }}</p>
    <p class="academic-metric__value">
        {{ $value }}
        @if ($unit)
            <span class="academic-metric__unit">{{ $unit }}</span>
        @endif
    </p>
    @if ($note)
        <p class="academic-metric__note">{{ $note }}</p>
    @endif
    @if ($progress !== null)
        <div class="academic-metric__track" aria-hidden="true">
            <span class="academic-metric__fill" style="--metric-progress: {{ $progress }}%"></span>
        </div>
    @endif
</div>

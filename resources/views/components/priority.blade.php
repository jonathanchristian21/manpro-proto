@props(['priority'])

<span class="priority priority-{{ strtolower($priority) }}">
    <span class="priority__dot" aria-hidden="true"></span>
    {{ $priority }} priority
</span>

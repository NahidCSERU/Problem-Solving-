@php($percent = max(0, min(100, (int) ($percent ?? 0))))

<div class="progress progress-thin" role="progressbar"
     aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"
     aria-label="Learning progress">
    <div class="progress-bar {{ $percent >= 100 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $percent }}%"></div>
</div>

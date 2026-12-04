@props([
    'icon' => 'bi-graph-up',
    'label' => '',
    'value' => '',
    'meta' => null,
    'tone' => 'primary',
    'col' => 'col-xl-3 col-md-6 mb-4',
])

<div class="{{ $col }}">
    <div {{ $attributes->merge(['class' => 'stat-card tone-'.$tone]) }}>
        <span class="stat-card-icon" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>

        <div class="stat-card-body">
            <span class="stat-card-label">{{ $label }}</span>
            <span class="stat-card-value">{{ $value }}</span>

            @if($meta)
                <span class="stat-card-meta">{{ $meta }}</span>
            @endif
        </div>
    </div>
</div>

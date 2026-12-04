@props([
    'title' => '',
    'subtitle' => null,
    'icon' => null,
])

<div {{ $attributes->merge(['class' => 'card-header']) }}>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
            <h6 class="m-0">
                @if($icon)
                    <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>
                @endif
                {{ $title }}
            </h6>

            @if($subtitle)
                <small>{{ $subtitle }}</small>
            @endif
        </div>

        @if(trim($slot) !== '')
            <div class="card-actions">
                {{ $slot }}
            </div>
        @endif
    </div>
</div>

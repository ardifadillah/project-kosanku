@php
    $items = $items ?? [];
    $datasetLabel = $datasetLabel ?? 'Total';

    $labels = collect($items)->pluck('label')->values()->all();
    $values = collect($items)->map(fn ($item) => (float) ($item['value'] ?? 0))->values()->all();
    $displays = collect($items)->map(fn ($item) => (string) ($item['display'] ?? $item['value'] ?? 0))->values()->all();
    $colors = collect($items)->pluck('color')->values()->all();

    $total = array_sum($values);

    $chart = [
        'labels' => $labels,
        'values' => $values,
        'displays' => $displays,
        'colors' => $colors,
        'datasetLabel' => $datasetLabel,
    ];
@endphp

<div class="chart-doughnut">
    @if($total > 0)
        <canvas data-chart-type="doughnut"
                data-chart="{{ json_encode($chart) }}"
                role="img"
                aria-label="Grafik donat: {{ $datasetLabel }}"></canvas>
    @else
        <div class="chart-empty" role="status">
            <i class="bi bi-pie-chart" aria-hidden="true"></i>
            <strong>Belum ada data untuk ditampilkan</strong>
            <span>Jumlah seluruh komponen masih nol.</span>
        </div>
    @endif
</div>

@if($total > 0)
    <p class="chart-note">
        Total {{ number_format($total, 0, ',', '.') }} {{ strtolower($datasetLabel) }}.
    </p>
@endif

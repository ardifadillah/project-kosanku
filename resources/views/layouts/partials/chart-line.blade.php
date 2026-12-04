@php
    $items = $items ?? [];

    $lineColor = $lineColor ?? '#2563EB';
    $datasetLabel = $datasetLabel ?? 'Total';

    $labels = collect($items)->pluck('label')->values()->all();
    $values = collect($items)->map(fn ($item) => (float) ($item['value'] ?? 0))->values()->all();
    $displays = collect($items)->map(fn ($item) => (string) ($item['display'] ?? $item['value'] ?? 0))->values()->all();

    $hasValues = collect($values)->contains(fn ($value) => $value > 0);

    $chart = [
        'labels' => $labels,
        'values' => $values,
        'displays' => $displays,
        'lineColor' => $lineColor,
        'datasetLabel' => $datasetLabel,
    ];
@endphp

<div class="chart-line">
    @if($hasValues)
        <canvas data-chart-type="line"
                data-chart="{{ json_encode($chart) }}"
                role="img"
                aria-label="Grafik garis: {{ $datasetLabel }}"></canvas>
    @else
        <div class="chart-empty" role="status">
            <i class="bi bi-graph-up" aria-hidden="true"></i>
            <strong>Belum ada data untuk ditampilkan</strong>
            <span>Semua periode pada grafik ini bernilai nol.</span>
        </div>
    @endif
</div>

@if($hasValues)
    <p class="chart-note">
        Titik abu-abu menandakan periode tanpa transaksi (nilai nol).
    </p>
@endif

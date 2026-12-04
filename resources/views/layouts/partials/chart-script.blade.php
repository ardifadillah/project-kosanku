(function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    const compact = new Intl.NumberFormat('id-ID', {
        notation: 'compact',
        maximumFractionDigits: 1,
    });

    const fallbackColors = ['#2563EB', '#94A3B8', '#F59E0B', '#0EA5E9', '#16A34A'];

    function hexToRgba(hex, alpha) {
        const value = String(hex || '').replace('#', '');

        if (! /^[0-9a-f]{6}$/i.test(value)) {
            return 'rgba(37, 99, 235, ' + alpha + ')';
        }

        const r = parseInt(value.substring(0, 2), 16);
        const g = parseInt(value.substring(2, 4), 16);
        const b = parseInt(value.substring(4, 6), 16);

        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
    }

    function colorAt(color, index) {
        return /^#[0-9a-f]{6}$/i.test(String(color || ''))
            ? color
            : fallbackColors[index % fallbackColors.length];
    }

    function buildLineChart(canvas, data) {
        const labels = data.labels || [];
        const values = (data.values || []).map(function (value) {
            return Number(value) || 0;
        });
        const displays = data.displays || [];
        const lineColor = data.lineColor || '#2563EB';

        const ctx = canvas.getContext('2d');

        // Area di bawah garis memakai gradasi warna garis yang memudar.
        const gradient = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 320);
        gradient.addColorStop(0, hexToRgba(lineColor, 0.22));
        gradient.addColorStop(1, hexToRgba(lineColor, 0));

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: data.datasetLabel || 'Total',
                    data: values,
                    borderColor: lineColor,
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHitRadius: 18,
                    pointBackgroundColor: values.map(function (value) {
                        return value > 0 ? lineColor : '#CBD5E1';
                    }),
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'nearest',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: '#172033',
                        padding: 10,
                        displayColors: false,
                        callbacks: {
                            label: function (context) {
                                const index = context.dataIndex;

                                if ((values[index] || 0) <= 0) {
                                    return (labels[index] || '') + ': belum ada data';
                                }

                                return (labels[index] || '') + ': ' +
                                    (displays[index] || compact.format(values[index]));
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false,
                        },
                        ticks: {
                            color: '#64748B',
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 11,
                                weight: '600',
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#E2E8F0',
                            drawBorder: false,
                        },
                        ticks: {
                            color: '#64748B',
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 11,
                            },
                            callback: function (value) {
                                return compact.format(value);
                            },
                        },
                    },
                },
            },
        });
    }

    function buildDoughnutChart(canvas, data) {
        const labels = data.labels || [];
        const values = (data.values || []).map(function (value) {
            return Number(value) || 0;
        });
        const displays = data.displays || [];
        const colors = (data.colors || []).map(colorAt);

        new Chart(canvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: data.datasetLabel || 'Total',
                    data: values,
                    backgroundColor: colors.length ? colors : fallbackColors,
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 14,
                            color: '#475569',
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 12,
                                weight: '600',
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#172033',
                        padding: 10,
                        callbacks: {
                            label: function (context) {
                                const index = context.dataIndex;
                                const total = values.reduce(function (carry, value) {
                                    return carry + value;
                                }, 0);
                                const percent = total > 0
                                    ? Math.round((values[index] / total) * 100)
                                    : 0;

                                return ' ' + (labels[index] || '') + ': ' +
                                    (displays[index] || values[index]) + ' (' + percent + '%)';
                            },
                        },
                    },
                },
            },
        });
    }

    document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
        let data;

        try {
            data = JSON.parse(canvas.dataset.chart || '{}');
        } catch (error) {
            return;
        }

        const type = canvas.dataset.chartType || 'line';

        if (type === 'doughnut' || type === 'pie') {
            buildDoughnutChart(canvas, data);

            return;
        }

        buildLineChart(canvas, data);
    });
})();

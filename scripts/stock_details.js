document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('stockChart');
    if (!canvas) {
        return;
    }
    if (typeof Chart === 'undefined') {
        canvas.parentElement.innerHTML = '<p class="chart-message">The chart library could not load. Check your connection and refresh.</p>';
        return;
    }

    var chartData;
    try {
        chartData = JSON.parse(canvas.dataset.chart);
    } catch (error) {
        canvas.parentElement.innerHTML = '<p class="chart-message">Chart data could not be read. Refresh the page and try again.</p>';
        return;
    }

    if (!Array.isArray(chartData.dates) || chartData.dates.length === 0 || !Array.isArray(chartData.prices)) {
        canvas.parentElement.innerHTML = '<p class="chart-message">No price history is available for this period.</p>';
        return;
    }

    var isNegative = Number(chartData.changePercent) < 0;
    var stroke = isNegative ? '#f47773' : '#51c9a5';
    var fill = isNegative ? 'rgba(244, 119, 115, 0.12)' : 'rgba(81, 201, 165, 0.12)';
    var points = chartData.dates.map(function (date, index) {
        return {x: date, y: Number(chartData.prices[index])};
    });

    new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: chartData.dates,
            datasets: [{
                label: chartData.symbol + ' close',
                data: points,
                borderColor: stroke,
                backgroundColor: fill,
                borderWidth: 2,
                fill: true,
                tension: 0.18,
                pointRadius: chartData.dates.length > 60 ? 0 : 2,
                pointHoverRadius: 5,
                pointBackgroundColor: stroke,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {mode: 'index', intersect: false},
            plugins: {
                legend: {display: false},
                tooltip: {
                    displayColors: false,
                    callbacks: {
                        title: function (items) {
                            return items.length ? items[0].label : '';
                        },
                        label: function (context) {
                            var row = chartData.additionalStats[context.dataIndex] || {};
                            return [
                                'Close  ' + formatPrice(row.close),
                                'Open  ' + formatPrice(row.open),
                                'High  ' + formatPrice(row.high),
                                'Low  ' + formatPrice(row.low),
                                'Volume  ' + formatVolume(row.volume),
                            ];
                        },
                    },
                },
            },
            scales: {
                x: {
                    type: 'category',
                    grid: {display: false},
                    ticks: {
                        color: '#9da8b8',
                        maxTicksLimit: Number(chartData.ticks) || 8,
                        maxRotation: 0,
                        callback: function (value) {
                            var raw = this.getLabelForValue(value);
                            return formatDateLabel(raw, chartData.timeFrame);
                        },
                    },
                    border: {display: false},
                },
                y: {
                    position: 'right',
                    grid: {color: 'rgba(157, 168, 184, 0.12)'},
                    ticks: {
                        color: '#9da8b8',
                        maxTicksLimit: 6,
                        callback: function (value) { return formatPrice(value); },
                    },
                    border: {display: false},
                },
            },
        },
    });
});

function formatPrice(value) {
    if (value === null || value === undefined || value === '') return 'Unavailable';
    var number = Number(value);
    return Number.isFinite(number) ? number.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) : 'Unavailable';
}

function formatVolume(value) {
    var number = Number(value);
    return value === null || !Number.isFinite(number) ? 'Unavailable' : number.toLocaleString();
}

function formatDateLabel(value, period) {
    if (!value) return '';
    var parts = value.split(/[- :]/);
    if (period === '1D' && parts.length >= 5) {
        var hour = Number(parts[3]);
        var minute = parts[4];
        var suffix = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12 || 12;
        return hour + (minute === '00' ? '' : ':' + minute) + suffix;
    }
    if (parts.length >= 3) return Number(parts[1]) + '/' + Number(parts[2]);
    if (parts.length === 2) {
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        var monthName = months[Number(parts[1]) - 1];
        return monthName ? monthName + ' ' + parts[0] : value;
    }
    return value;
}

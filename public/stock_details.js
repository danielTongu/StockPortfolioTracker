/** Load chart data after page content and the Chart.js library are available. */
document.addEventListener('DOMContentLoaded', function () {
    const constants = window.STOCK_TICKER_CONSTANTS;
    const canvas = document.getElementById('stockChart');
    if (canvas) {
        if (typeof Chart === 'undefined') {
            showChartMessage(canvas, 'The chart library could not load. Check your connection and refresh.');
        } else {
            let chartData = null;
            try {
                chartData = JSON.parse(canvas.dataset.chart);
            } catch (error) {
                showChartMessage(canvas, 'Chart data could not be read. Refresh the page and try again.');
            }

            if (chartData !== null) {
                if (!Array.isArray(chartData.dates) || chartData.dates.length === 0 || !Array.isArray(chartData.prices)) {
                    showChartMessage(canvas, 'No price history is available for this period.');
                } else {
                    renderStockChart(canvas, chartData, constants);
                }
            }
        }
    }
});

/** Build the price chart and its tooltip and axis callbacks. */
function renderStockChart(canvas, chartData, constants) {
    const theme = getChartTheme();
    const stroke = Number(chartData.changePercent) < 0 ? theme.decrease : theme.increase;
    const points = chartData.dates.map(function (date, index) {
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
                backgroundColor: colorWithOpacity(stroke, constants.chart.fillOpacity),
                borderWidth: constants.chart.borderWidth,
                fill: true,
                tension: constants.chart.lineTension,
                pointRadius: chartData.dates.length > constants.chart.pointLimit
                    ? constants.chart.hiddenPointRadius
                    : constants.chart.pointRadius,
                pointHoverRadius: constants.chart.hoverPointRadius,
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
                    backgroundColor: theme.header,
                    borderColor: stroke,
                    borderWidth: constants.chart.tooltipBorderWidth,
                    displayColors: false,
                    titleColor: theme.text,
                    bodyColor: theme.text,
                    callbacks: {
                        title: function (items) {
                            return items.length ? items[0].label : '';
                        },
                        label: function (context) {
                            const row = chartData.additionalStats[context.dataIndex] || {};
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
                        color: theme.muted,
                        maxTicksLimit: constants.chart.xTicksByPeriod[chartData.timeFrame]
                            || constants.chart.defaultXTicks,
                        maxRotation: constants.chart.axisMaxRotation,
                        callback: function (value) {
                            const raw = this.getLabelForValue(value);
                            return formatDateLabel(raw, chartData.timeFrame, chartData.intradayTimeFrame);
                        },
                    },
                    border: {display: false},
                },
                y: {
                    position: 'right',
                    grid: {color: colorWithOpacity(theme.text, constants.chart.gridOpacity)},
                    ticks: {
                        color: theme.muted,
                        maxTicksLimit: constants.chart.yTickLimit,
                        callback: function (value) {
                            return formatPrice(value);
                        },
                    },
                    border: {display: false},
                },
            },
        },
    });
}

/** Replace an unavailable chart with a readable status message. */
function showChartMessage(canvas, message) {
    const messageElement = document.createElement('p');
    messageElement.className = 'chart-message';
    messageElement.textContent = message;
    canvas.parentElement.replaceChildren(messageElement);
}

/** Format a price value or return the shared unavailable label. */
function formatPrice(value) {
    if (value === null || value === undefined || value === '') {
        return 'Unavailable';
    }
    const number = Number(value);
    const digits = window.STOCK_TICKER_CONSTANTS.formatting.priceFractionDigits;
    return Number.isFinite(number)
        ? number.toLocaleString(undefined, {minimumFractionDigits: digits, maximumFractionDigits: digits})
        : 'Unavailable';
}

/** Format a volume count or return the shared unavailable label. */
function formatVolume(value) {
    const number = Number(value);
    return value === null || !Number.isFinite(number)
        ? 'Unavailable'
        : number.toLocaleString();
}

/** Format ISO date labels without relying on browser-specific date parsing. */
function formatDateLabel(value, period, intradayPeriod) {
    if (!value) {
        return '';
    }

    const constants = window.STOCK_TICKER_CONSTANTS;
    const indexes = constants.formatting.dateParts;
    const parts = value.split(/[- :]/);

    if (period === intradayPeriod && parts.length >= indexes.timeMinimum) {
        let hour = Number(parts[indexes.hour]);
        const minute = parts[indexes.minute];
        const suffix = hour >= constants.formatting.noonHour ? 'PM' : 'AM';
        hour = hour % constants.formatting.hoursPerClock || constants.formatting.hoursPerClock;
        return hour + (minute === constants.formatting.startOfHour ? '' : ':' + minute) + suffix;
    }

    if (parts.length >= indexes.dateMinimum) {
        return Number(parts[indexes.month]) + '/' + Number(parts[indexes.day]);
    }

    if (parts.length === indexes.yearMonthMinimum) {
        const monthName = constants.formatting.months[Number(parts[indexes.month]) - constants.formatting.firstMonthIndex];
        return monthName ? monthName + ' ' + parts[0] : value;
    }

    return value;
}

/** Read chart colors from the page's CSS theme variables. */
function getChartTheme() {
    const styles = getComputedStyle(document.documentElement);
    return {
        increase: styles.getPropertyValue('--increase-color').trim(),
        decrease: styles.getPropertyValue('--decrease-color').trim(),
        header: styles.getPropertyValue('--header-bg').trim(),
        text: styles.getPropertyValue('--text-color').trim(),
        muted: styles.getPropertyValue('--secondary-text-color').trim(),
    };
}

/** Convert a short or full hex color into an rgba color string. */
function colorWithOpacity(color, opacity) {
    const formatting = window.STOCK_TICKER_CONSTANTS.formatting;
    let value = color.replace('#', '');
    if (value.length === formatting.shortHexLength) {
        value = value.split('').map(function (digit) {
            return digit + digit;
        }).join('');
    }
    const pairLength = formatting.hexPairLength;
    const red = parseInt(value.slice(0, pairLength), formatting.hexRadix);
    const green = parseInt(value.slice(pairLength, pairLength * formatting.hexPairCount), formatting.hexRadix);
    const blue = parseInt(value.slice(pairLength * formatting.hexPairCount), formatting.hexRadix);
    return 'rgba(' + red + ', ' + green + ', ' + blue + ', ' + opacity + ')';
}

import { dashboardReferenceChart } from './dashboard-reference-charts.js';

const day = 86400000;
const reportingDate = Date.UTC(2026, 10, 22);
const intervals = { week: [7, 1], month: [6, 5], quarter: [13, 7] };
const dateLabel = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
const wholeDollars = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });
const dollars = value => wholeDollars.format(value);
const axisDollars = value => value >= 1000 ? `$${Number((value / 1000).toFixed(1))}k` : dollars(value);
const compactDates = () => [
    { breakpoint: 1100, options: { xaxis: { tickAmount: 5 } } },
    { breakpoint: 575, options: { xaxis: { tickAmount: 3 } } },
    { breakpoint: 380, options: { xaxis: { tickAmount: 2 } } }
];

function categories(period) {
    const [count, span] = intervals[period] || intervals.week;
    return Array.from({ length: count }, (_, index) => dateLabel.format(reportingDate - (count - index - 1) * span * day));
}

function points(week, period, aggregate = true) {
    const [count, span] = intervals[period] || intervals.week;
    if (span === 1) return week;
    const average = week.reduce((sum, value) => sum + value, 0) / week.length;
    const range = Math.max(...week) - Math.min(...week);
    return Array.from({ length: count }, (_, index) => {
        const offset = ((index * 17 + week.length * 3 + span) % 11 - 5) / 10;
        return Math.round(Math.max(0, average + range * offset) * (aggregate ? span : 1));
    });
}

function mixed(labels, series, colors, { axis, value, secondary } = {}) {
    const options = {
        chart: { type: 'line' },
        series,
        colors,
        plotOptions: { bar: { columnWidth: '54%', borderRadius: 4 } },
        stroke: { curve: 'smooth', width: series.map(item => item.type === 'column' ? 0 : 3) },
        fill: { opacity: series.map(item => ({ area: .18, column: .83 })[item.type] || 1) },
        xaxis: { categories: labels },
        responsive: compactDates(),
        tooltip: { shared: true, intersect: false }
    };
    if (axis) options.yaxis = [
        { min: 0, labels: { formatter: axis } },
        { min: 0, opposite: true, labels: { formatter: number => Number(number.toFixed(0)).toLocaleString('en-US') } }
    ];
    if (value) options.tooltip.y = [
        { formatter: value },
        { formatter: number => `${number.toLocaleString('en-US')} ${secondary}` }
    ];
    return options;
}

function horizontalBars(name, data, chartColors, formatter, tooltipFormatter) {
    const format = formatter || (value => value.toLocaleString('en-US'));
    return {
        chart: { type: 'bar', toolbar: { show: false } },
        series: [{ name, data: data.map(([x, y]) => ({ x, y })) }],
        colors: chartColors,
        plotOptions: { bar: { horizontal: true, distributed: true, barHeight: '46%', borderRadius: 4 } },
        legend: { show: false },
        xaxis: { labels: { formatter: format } },
        tooltip: { y: { formatter: tooltipFormatter || format } }
    };
}

function donut(labels, series, chartColors, surface, formatter, legend = true) {
    return {
        chart: { type: 'donut', toolbar: { show: false } },
        labels,
        series,
        colors: chartColors,
        stroke: { width: 3, colors: [surface] },
        plotOptions: { pie: { donut: { size: '72%' } } },
        legend: { show: legend, position: 'bottom' },
        tooltip: { y: { formatter } }
    };
}

function sparkline(element, colors) {
    const data = element.dataset.exampleSpark.split(',').map(Number);
    return {
        chart: { type: 'area', sparkline: { enabled: true }, toolbar: { show: false } },
        series: [{ name: 'Daily value', data }],
        colors: [colors[element.dataset.exampleTone] || colors.blue],
        stroke: { curve: 'smooth', width: 2 },
        fill: { type: 'gradient', gradient: { opacityFrom: .27, opacityTo: .04, stops: [0, 100] } },
        tooltip: { enabled: false }
    };
}

const salesByPeriod = {
    week: [[18500, 14200, 11250, 16900, 18400, 17800, 16450], [3, 2, 2, 4, 2, 4, 4]],
    month: [[22500, 29800, 35250, 39900, 64150, 81000], [5, 6, 7, 8, 10, 16]],
    quarter: [[63000, 83700, 68200, 75900, 91800, 44950, 27100, 35700, 43600, 48250, 49900, 66900, 113500], [13, 16, 14, 18, 18, 10, 8, 7, 8, 9, 10, 12, 21]]
};

const sourceTotals = {
    week: [14, 9, 13, 5],
    month: [51, 36, 48, 10],
    quarter: [166, 149, 155, 31]
};

const date = (month, dayOfMonth) => Date.UTC(2026, month - 1, dayOfMonth);

const charts = {
    'crm-pipeline': (_, c) => horizontalBars('Open value', [
        ['Discovery', 62000], ['Proposal', 138000], ['Negotiation', 147000], ['Contract', 81000]
    ], [c.teal, c.blue, c.purple, c.green], axisDollars, dollars),
    'crm-leads': (period, c) => mixed(categories(period), [
        { name: 'Qualified leads', type: 'column', data: points([5, 7, 8, 11, 9, 10, 14], period) },
        { name: 'Completed follow-ups', type: 'line', data: points([7, 10, 6, 12, 14, 12, 16], period) }
    ], [c.blue, c.teal]),
    'project-schedule': (_, c) => ({
        chart: { type: 'rangeBar' },
        series: [
            { name: 'Portal', data: [{ x: 'Portal pilot', y: [date(11, 13), date(11, 23)] }] },
            { name: 'Returns', data: [{ x: 'Returns QA', y: [date(11, 17), date(11, 29)] }] },
            { name: 'Stock alerts', data: [{ x: 'Stock alerts', y: [date(11, 21), date(12, 4)] }] },
            { name: 'Billing', data: [{ x: 'Billing export', y: [date(11, 27), date(12, 12)] }] }
        ],
        colors: [c.blue, c.orange, c.teal, c.purple],
        plotOptions: { bar: { horizontal: true, barHeight: '52%', rangeBarGroupRows: true, borderRadius: 5 } },
        xaxis: { type: 'datetime', labels: { datetimeUTC: true, format: 'MMM dd' } },
        legend: { show: false },
        tooltip: { x: { format: 'MMM dd' } }
    }),
    'project-pace': (period, c) => mixed(categories(period), [
        { name: 'Opened', type: 'column', data: points([5, 7, 4, 6, 8, 7, 8], period) },
        { name: 'Completed', type: 'column', data: points([4, 6, 6, 7, 7, 9, 10], period) },
        { name: 'Work remaining', type: 'line', data: points([24, 25, 23, 22, 23, 21, 19], period, false) }
    ], [c.purple, c.teal, c.blue]),
    'hr-attendance': (period, c) => {
        const onSite = points([78, 82, 89, 94, 91, 84, 86], period, false);
        const remote = points([49, 47, 43, 44, 46, 48, 46], period, false);
        return {
            chart: { type: 'bar', stacked: true },
            series: [
                { name: 'On-site', data: onSite },
                { name: 'Remote', data: remote },
                { name: 'Out of office', data: onSite.map((value, index) => 147 - value - remote[index]) }
            ],
            colors: [c.blue, c.teal, c.orange],
            plotOptions: { bar: { columnWidth: '51%', borderRadius: 4 } },
            xaxis: { categories: categories(period) },
            responsive: compactDates(),
            yaxis: { min: 0, max: 160, tickAmount: 4 },
            tooltip: { shared: true, intersect: false }
        };
    },
    'learning-activity': (period, c) => mixed(categories(period), [
        { name: 'Enrollments', type: 'area', data: points([6, 5, 11, 10, 12, 9, 14], period) },
        { name: 'Completions', type: 'line', data: points([2, 3, 3, 5, 4, 5, 6], period) }
    ], [c.purple, c.teal]),
    'sales-performance': (period, c) => {
        const [revenue, deals] = salesByPeriod[period] || salesByPeriod.week;
        return mixed(categories(period), [
            { name: 'Booked revenue', type: 'column', data: revenue },
            { name: 'Closed deals', type: 'line', data: deals }
        ], [c.blue, c.teal], { axis: axisDollars, value: dollars, secondary: 'deals' });
    },
    'sales-territory': (_, c) => horizontalBars('Booked revenue', [
        ['East', 128000], ['Central', 107000], ['West', 94000], ['International', 55950]
    ], [c.blue, c.teal, c.purple, c.orange], axisDollars, dollars),
    'jobs-sources': (period, c) => {
        const totals = sourceTotals[period] || sourceTotals.week;
        const sources = ['Referrals', 'Careers site', 'Job boards', 'Agencies'];
        return horizontalBars('Applications', sources.map((name, index) => [name, totals[index]]), [c.blue, c.teal, c.purple, c.orange]);
    },
    'medical-appointments': (period, c) => mixed(categories(period), [
        { name: 'Completed', type: 'column', data: points([59, 62, 69, 65, 72, 52, 52], period) },
        { name: 'Rescheduled', type: 'line', data: points([4, 3, 4, 8, 3, 5, 7], period) },
        { name: 'Missed', type: 'line', data: points([1, 0, 2, 1, 1, 2, 2], period) }
    ], [c.teal, c.blue, c.orange]),
    'medical-mix': (_, c) => donut(
        ['Primary care', 'Diagnostics', 'Rehabilitation', 'Preventive care'], [34, 20, 12, 10],
        [c.teal, c.blue, c.purple, c.green], c.surface, value => `${value} visits`
    ),
    'pos-trading': (_, c) => mixed(['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00'], [
        { name: 'Net sales', type: 'column', data: [513, 938, 1226, 1625, 1510, 1315, 1299] },
        { name: 'Transactions', type: 'line', data: [18, 30, 42, 55, 50, 47, 44] }
    ], [c.blue, c.purple], { axis: axisDollars, value: dollars, secondary: 'transactions' }),
    'pos-tender': (_, c) => donut(
        ['Card', 'Cash', 'Digital wallet'], [5480, 1686, 1260],
        [c.blue, c.green, c.purple], c.surface, dollars, false
    )
};

export function dashboardExampleChart(element, period, colors) {
    if (element.dataset.exampleSpark) return sparkline(element, colors);
    const resolveChart = charts[element.dataset.dashboardExampleChart];
    return resolveChart ? resolveChart(period, colors) : dashboardReferenceChart(element, period, colors);
}

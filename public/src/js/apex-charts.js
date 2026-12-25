import { $ } from './dom.js';
import { mountDashboardApex } from './dashboard-apex.js';
import { trendChart } from './dashboard-chart-settings.js';

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const months = ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'];
const quarters = ['Q1', 'Q2', 'Q3', 'Q4'];
const dollar = new Intl.NumberFormat('en-US', {style: 'currency', currency: 'USD', maximumFractionDigits: 0});
const series = (name, type, tone, data) => ({name, type, tone, data});
const date = day => Date.UTC(2026, 10, day);

function shareChart(type, colors, entries) {
    return {
        chart: {type},
        labels: entries.map(([name]) => name),
        series: entries.map(([, value]) => value),
        colors: entries.map(([,, tone]) => colors[tone]),
        stroke: {width: 2, colors: [colors.surface]},
        legend: {horizontalAlign: 'center'}
    };
}

const examples = {
    mixed: colors => trendChart(months, [
        series('Revenue', 'column', 'blue', [31800, 36200, 33500, 44400, 49200, 58400]),
        series('Closed deals', 'line', 'teal', [21, 26, 24, 29, 38, 43])
    ], colors, {unit: 'money', secondary: {unit: 'number', tone: 'teal'}, zoom: false}),
    area: colors => {
        const chart = trendChart(weekdays, [series('Tickets', 'area', 'blue', [28, 45, 39, 54, 47, 31, 24])], colors, {zoom: false});
        chart.stroke.curve = 'straight';
        chart.yaxis.min = 0;
        return chart;
    },
    'smooth-area': colors => {
        const chart = trendChart(months, [
            series('Desktop', 'area', 'teal', [1200, 1600, 1450, 1880, 1990, 2260]),
            series('Mobile', 'area', 'blue', [930, 1150, 1310, 1270, 1560, 1780])
        ], colors, {zoom: false});
        chart.yaxis.min = 0;
        return chart;
    },
    step: colors => {
        const chart = trendChart(months, [series('Seats', 'line', 'blue', [20, 20, 32, 32, 45, 56])], colors, {zoom: false});
        chart.stroke.curve = 'stepline';
        chart.markers.size = 3;
        return chart;
    },
    columns: colors => trendChart(quarters, [
        series('Online', 'column', 'blue', [186, 230, 219, 289]),
        series('Retail', 'column', 'teal', [105, 122, 148, 170]),
        series('Partners', 'column', 'purple', [54, 67, 82, 105])
    ], colors, {zoom: false}),
    stacked: colors => trendChart(['Billing', 'Account', 'Delivery', 'Product'], [
        series('Resolved', 'column', 'blue', [51, 64, 45, 38]),
        series('Pending', 'column', 'orange', [12, 9, 17, 11])
    ], colors, {stacked: true, zoom: false}),
    bar: colors => ({
        chart: {type: 'bar'},
        series: [{name: 'First reply', data: [
            {x: 'Billing', y: 22}, {x: 'Support', y: 16}, {x: 'Operations', y: 34}, {x: 'Sales', y: 27}
        ]}],
        colors: [colors.blue],
        grid: {padding: {top: 14, right: 10}},
        plotOptions: {bar: {horizontal: true, borderRadius: 4, barHeight: '52%'}},
        xaxis: {axisTicks: {show: false}, axisBorder: {show: false}, labels: {formatter: value => value + ' min'}},
        tooltip: {y: {formatter: value => value + ' min'}}
    }),
    bubble: colors => ({
        chart: {type: 'bubble'},
        series: [
            {name: 'Search', data: [[720, 3.1, 18], [1180, 4.1, 30], [1840, 5.4, 52], [2350, 6.2, 69]]},
            {name: 'Social', data: [[540, 2.1, 11], [900, 2.9, 19], [1490, 3.6, 34], [2180, 4.6, 46]]}
        ],
        colors: [colors.blue, colors.teal],
        plotOptions: {bubble: {minBubbleRadius: 5, maxBubbleRadius: 21}},
        fill: {opacity: .65},
        xaxis: {min: 0, max: 2700, tickAmount: 3, labels: {formatter: value => dollar.format(value)}},
        yaxis: {min: 0, max: 8, tickAmount: 4, labels: {formatter: value => value + '%'}},
        tooltip: {y: {formatter: value => value + '% conversion'}, z: {title: 'Orders: '}}
    }),
    candlestick: colors => ({
        chart: {
            type: 'candlestick',
            zoom: {enabled: true, type: 'x', allowMouseWheelZoom: false},
            toolbar: {tools: {zoom: true, zoomin: true, zoomout: true, pan: true, reset: true}}
        },
        series: [{name: 'Sample asset', data: [
            [2, 104, 109, 102, 107], [3, 107, 111, 105, 106], [4, 106, 112, 104, 111], [5, 111, 114, 108, 109],
            [6, 109, 116, 108, 114], [9, 114, 118, 110, 117], [10, 117, 120, 113, 115], [11, 115, 119, 112, 118],
            [12, 118, 123, 115, 122], [13, 122, 125, 119, 120], [16, 120, 124, 117, 123], [17, 123, 128, 121, 126]
        ].map(([day, ...prices]) => ({x: date(day), y: prices}))}],
        plotOptions: {candlestick: {colors: {upward: colors.green, downward: colors.pink}, wick: {useFillColor: true}}},
        grid: {padding: {top: 15, right: 12}},
        xaxis: {type: 'datetime', labels: {datetimeUTC: true, format: 'MMM d'}},
        yaxis: {tickAmount: 4, labels: {formatter: value => dollar.format(value)}},
        tooltip: {x: {format: 'MMM d'}}
    }),
    range: colors => ({
        chart: {type: 'rangeBar'},
        series: [{name: 'Planned', data: [
            {x: 'Design', y: [date(2), date(8)]},
            {x: 'Development', y: [date(6), date(17)]},
            {x: 'Testing', y: [date(13), date(22)]},
            {x: 'Release', y: [date(22), date(26)]}
        ]}],
        colors: [colors.blue],
        grid: {padding: {top: 14, right: 10}},
        plotOptions: {bar: {horizontal: true, barHeight: '48%', borderRadius: 4}},
        xaxis: {type: 'datetime', labels: {datetimeUTC: true, format: 'MMM d'}},
        tooltip: {x: {format: 'MMM d'}}
    }),
    pie: colors => shareChart('pie', colors, [
        ['Email', 41, 'blue'], ['Chat', 32, 'teal'], ['Portal', 18, 'purple'], ['Phone', 9, 'orange']
    ]),
    donut: colors => ({
        ...shareChart('donut', colors, [['Starter', 184, 'blue'], ['Team', 97, 'teal'], ['Operations', 39, 'purple']]),
        plotOptions: {pie: {donut: {size: '72%', labels: {
            show: true,
            name: {color: colors.muted, fontSize: '11px'},
            value: {color: colors.ink, fontSize: '20px'},
            total: {show: true, label: 'Subscriptions', color: colors.muted, fontSize: '11px'}
        }}}}
    }),
    radar: colors => ({
        chart: {type: 'radar'},
        series: [
            {name: 'This quarter', data: [86, 92, 76, 81, 88]},
            {name: 'Last quarter', data: [75, 85, 68, 73, 77]}
        ],
        colors: [colors.blue, colors.teal],
        stroke: {width: 2},
        fill: {opacity: .15},
        markers: {size: 3, hover: {size: 5}},
        plotOptions: {radar: {polygons: {strokeColors: colors.stroke, connectorColors: colors.stroke}}},
        xaxis: {categories: ['Speed', 'Accuracy', 'Coverage', 'Recovery', 'Quality']},
        yaxis: {min: 0, max: 100, tickAmount: 4, labels: {show: false}},
        legend: {horizontalAlign: 'center'}
    }),
    radial: colors => ({
        chart: {type: 'radialBar'},
        labels: ['Activation', 'Onboarding', 'Retention'],
        series: [87, 72, 64],
        colors: [colors.blue, colors.teal, colors.purple],
        stroke: {lineCap: 'round'},
        plotOptions: {radialBar: {
            startAngle: -135, endAngle: 135,
            hollow: {size: '38%'},
            track: {background: colors.stroke},
            dataLabels: {
                name: {fontSize: '11px', color: colors.muted},
                value: {fontSize: '18px', color: colors.ink},
                total: {show: true, label: 'Average', color: colors.muted}
            }
        }},
        legend: {show: true, horizontalAlign: 'center'}
    }),
    heatmap: colors => ({
        chart: {type: 'heatmap'},
        series: [
            ['Fri', 12, 22, 27, 18, 10], ['Thu', 18, 35, 46, 37, 14], ['Wed', 16, 31, 43, 35, 16],
            ['Tue', 21, 44, 53, 38, 20], ['Mon', 23, 39, 49, 40, 19]
        ].map(([name, ...values]) => ({
            name, data: ['08:00', '10:00', '12:00', '14:00', '16:00'].map((x, index) => ({x, y: values[index]}))
        })),
        colors: [colors.blue],
        grid: {padding: {top: 14, right: 10}},
        plotOptions: {heatmap: {radius: 3, shadeIntensity: .65, colorScale: {min: 0, max: 55}}},
        stroke: {width: 2, colors: [colors.surface]},
        tooltip: {y: {formatter: value => value + ' requests'}}
    })
};

export function initApexChartExamples(ApexCharts) {
    const gallery = $('[data-apex-gallery]');
    if (!gallery || !ApexCharts) return;
    const render = mountDashboardApex(gallery, ApexCharts, '[data-apex-chart]',
        (element, _, colors) => examples[element.dataset.apexChart](colors));
    render();
    document.addEventListener('ah:appearance', () => render());
}

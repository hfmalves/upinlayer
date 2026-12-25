import { dashboardReport, periods } from '../data/dashboard.mjs';
import { trendChart } from './dashboard-chart-settings.js';

const day = 86400000;
const reportEnd = Date.UTC(2026, 10, 22, 17);
const compactNumber = new Intl.NumberFormat('en-US', { notation:'compact', maximumFractionDigits:1 });
const price = new Intl.NumberFormat('en-US', { style:'currency', currency:'USD' });
const money = value => '$' + compactNumber.format(value);
const percent = value => Number(value.toFixed(1)) + '%';
const eth = value => Number(value.toFixed(1)) + ' ETH';

function dailyValues(week, baseline) {
    const previous = Array.from({ length:83 }, (_, index) => {
        const trend = baseline + (week[0] - baseline) * index / 83;
        const swing = Math.sin(index * .93) * (Math.max(...week) - Math.min(...week)) * .28;
        return Math.max(0,trend + swing);
    });
    return [...previous, ...week];
}

const history = {
    portfolio:dailyValues([117180, 122206, 119210, 124320, 121380, 126890, 128420],94200),
    deposits:dailyValues([115810, 115810, 115810, 116810, 116810, 116810, 120060],91750),
    trading:dailyValues([8.4, 9.6, 11.2, 9.8, 10.5, 15.3, 17.6],7.2),
    nftSales:dailyValues([16, 20, 22, 17, 14, 28, 29],14),
    app:dailyValues([1750, 1880, 1790, 2010, 1930, 2480, 2800],1270),
    web:dailyValues([760, 840, 880, 930, 870, 1100, 1170],690),
    rss:dailyValues([890, 980, 930, 960, 1000, 1220, 1230],710),
    attendance:dailyValues([92.9, 94.2, 95.1, 94.7, 96.1, 95, 94.2],91.8),
    organic:dailyValues([22800, 24400, 26200, 28100, 29800, 33800, 39500],17500),
    paid:dailyValues([10400, 11100, 12200, 12400, 10800, 10900, 11600],7300),
    interactions:dailyValues([1940, 2050, 2500, 2680, 2720, 2980, 3330],1320)
};

function timeSeries(period, key, method) {
    const [, length] = periods[period];
    const { labels } = dashboardReport(period);
    const bucketSize = length / labels.length;
    const values = history[key].slice(-length);
    return labels.map((_, index) => {
        const bucket = values.slice(index * bucketSize, (index + 1) * bucketSize);
        const total = bucket.reduce((sum, value) => sum + value, 0);
        if (method === 'last') return bucket.at(-1);
        if (method === 'mean') return Number((total / bucket.length).toFixed(1));
        return Math.round(total * 10) / 10;
    });
}

const series = (period, name, key, tone, type, method, dashed = false) => ({
    name, tone, type, dashed, data:timeSeries(period,key,method)
});

function donut(colors, items, centerLabel) {
    return {
        chart:{ type:'donut' }, series:items.map(([,share]) => share), labels:items.map(([label]) => label),
        colors:items.map(([,,tone]) => colors[tone]), stroke:{ width:2, colors:[colors.surface] },
        legend:{ show:false }, tooltip:{ y:{ formatter:percent } },
        plotOptions:{ pie:{ donut:{ size:'73%', labels:{
            show:true,
            name:{ show:true, color:colors.muted, fontSize:'12px', offsetY:-4 },
            value:{ show:true, color:colors.ink, fontSize:'19px', fontWeight:700, offsetY:3, formatter:value => percent(Number(value)) },
            total:{ show:true, label:centerLabel, color:colors.muted, fontSize:'12px', formatter:() => '100%' }
        } } } }
    };
}

function stockCandles(period, colors) {
    const [, length] = periods[period];
    const windowStart = reportEnd - (length - 1) * day;
    const points = [];
    for (let date = windowStart; date <= reportEnd; date += day) {
        const weekday = new Date(date).getUTCDay();
        if (weekday === 0 || weekday === 6) continue;
        const offset = (reportEnd - date) / day;
        const close = 107 - offset * .24 + Math.sin(offset * .63) * 3.6;
        const open = close + Math.cos(offset * 1.3) * 2.5;
        const candle = [open, Math.max(open,close) + 1.6, Math.min(open,close) - 1, close];
        points.push({ x:date, y:candle.map(value => Number(value.toFixed(2))) });
    }
    points.at(-1).y = [105.22, 109.54, 104.80, 106.42];
    return {
        chart:{ type:'candlestick', zoom:{ enabled:true, type:'x' }, toolbar:{ tools:{ zoom:true, zoomin:true, zoomout:true, reset:true } } },
        series:[{ name:'NLE price', data:points }],
        plotOptions:{ candlestick:{ colors:{ upward:colors.green, downward:colors.pink }, wick:{ useFillColor:true } } },
        grid:{ padding:{ top:14, right:8, left:6 } },
        xaxis:{ type:'datetime', labels:{ format:'MMM d', hideOverlappingLabels:true }, axisBorder:{ show:false }, axisTicks:{ show:false } },
        yaxis:{ tickAmount:4, labels:{ formatter:value => money(value) }, tooltip:{ enabled:true } },
        legend:{ show:false }, tooltip:{ y:{ formatter:value => price.format(value) } }
    };
}

const definitions = {
    'crypto-portfolio': (period, colors, labels) => trendChart(labels,[
        series(period,'Portfolio value','portfolio','blue','area','last'),
        series(period,'Amount invested','deposits','teal','line','last',true)
    ],colors,{ unit:'money' }),
    'crypto-allocation': (_, colors) => donut(colors,[['Bitcoin',46,'blue'],['Ethereum',27,'purple'],['Solana',17,'teal'],['Cash equivalents',10,'orange']],'Portfolio'),
    'nft-activity': (period, colors, labels) => {
        const chart = trendChart(labels,[
            series(period,'Trading volume','trading','purple','column'),
            series(period,'Completed sales','nftSales','teal','line')
        ],colors,{ secondary:{ unit:'number', tone:'teal' } });
        chart.yaxis[0].labels.formatter = eth;
        chart.tooltip.y.formatter = (value,{seriesIndex}) => seriesIndex === 0 ? eth(value) : Math.round(value) + ' sales';
        return chart;
    },
    'nft-collectors': (_, colors) => donut(colors,[['First-time',38,'purple'],['Returning',45,'teal'],['High-frequency',17,'orange']],'Collectors'),
    'stocks-price': stockCandles,
    'stocks-sectors': (_, colors) => ({
        chart:{ type:'bar', toolbar:{ show:false } }, series:[{ name:'Market value', data:[86400, 64000, 58800, 39480] }],
        colors:[colors.blue,colors.purple,colors.teal,colors.orange],
        plotOptions:{ bar:{ horizontal:true, distributed:true, borderRadius:4, barHeight:'48%' } },
        xaxis:{ categories:['Utilities','Technology','Industrials','Consumer'], labels:{ formatter:money }, axisTicks:{ show:false }, axisBorder:{ show:false }, tickAmount:4 },
        yaxis:{ labels:{ maxWidth:86 } }, grid:{ padding:{ top:-10, bottom:-4, right:8 } },
        legend:{ show:false }, tooltip:{ y:{ formatter:money } }
    }),
    'podcast-playback': (period, colors, labels) => trendChart(labels,[
        series(period,'App','app','purple','area'), series(period,'Web','web','teal','area'), series(period,'RSS','rss','blue','area')
    ],colors,{ stacked:true }),
    'podcast-retention': (_, colors) => ({
        chart:{ type:'area', toolbar:{ show:false } }, series:[{ name:'Listeners remaining', data:[100, 88, 83, 81, 78, 76] }],
        colors:[colors.purple], stroke:{ curve:'straight', width:2.5 }, markers:{ size:3, strokeWidth:0 },
        fill:{ type:'gradient', gradient:{ shadeIntensity:0, opacityFrom:.28, opacityTo:.035, stops:[0,100] } },
        xaxis:{ categories:['Intro','8 min','16 min','24 min','32 min','Credits'], labels:{ rotate:0, hideOverlappingLabels:true }, axisBorder:{ show:false }, axisTicks:{ show:false } },
        yaxis:{ min:0, max:100, tickAmount:4, labels:{ formatter:percent } }, grid:{ padding:{ top:0, right:9 } },
        legend:{ show:false }, tooltip:{ y:{ formatter:percent } }
    }),
    'school-attendance': (period, colors, labels) => trendChart(labels,[
        series(period,'Attendance','attendance','blue','area','mean'),
        { name:'School target', tone:'orange', type:'line', dashed:true, data:labels.map(() => 95) }
    ],colors,{ unit:'percent', yaxis:{ min:89, max:100, tickAmount:4, labels:{ formatter:percent } } }),
    'social-channels': (_, colors) => donut(colors,[['Instagram',42,'pink'],['YouTube',29,'orange'],['LinkedIn',21,'blue'],['Threads',8,'teal']],'Reach'),
    'social-engagement': (period, colors, labels) => {
        const chart = trendChart(labels,[
            series(period,'Organic reach','organic','blue','column'),
            series(period,'Paid reach','paid','purple','column'),
            series(period,'Interactions','interactions','teal','line')
        ],colors);
        chart.yaxis = [
            { seriesName:['Organic reach','Paid reach'], min:0, tickAmount:4, labels:{ formatter:value => compactNumber.format(value) } },
            { seriesName:'Interactions', min:0, opposite:true, tickAmount:4, labels:{ formatter:value => compactNumber.format(value), style:{ colors:colors.muted } } }
        ];
        return chart;
    }
};

export function dashboardReferenceChart(element, requested, colors) {
    const key = element.dataset.dashboardExampleChart;
    if (!Object.hasOwn(definitions,key)) return;
    const period = Object.hasOwn(periods,requested) ? requested : 'week';
    return definitions[key](period,colors,dashboardReport(period).labels);
}

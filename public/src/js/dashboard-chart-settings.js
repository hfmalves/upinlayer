import { adChannelResults, analyticsMetrics, commerceChannelResults, displayValue, marketVisits, periods, regions, split, supportQueues } from '../data/dashboard.mjs';
import { projectWindows, topicShares } from '../data/analytics-cards.mjs';

const sparkTones = {
    ...Object.fromEntries(analyticsMetrics.map(({key,tone}) => [key,tone])),
    spend:'blue', impressions:'purple', adRevenue:'teal', roas:'orange', opened:'blue', closed:'green',
    netSales:'blue', orders:'blue', averageOrder:'teal', refundRate:'orange', income:'green', expense:'pink',
    transit:'blue', delayed:'orange', shipped:'purple', response:'teal', sla:'green', onTimeRate:'green',
    gross:'blue', returns:'pink', refunds:'orange', cashChange:'blue', rated:'purple'
};
const sparkUnits = {
    ...Object.fromEntries(analyticsMetrics.map(({key,unit}) => [key,unit])),
    spend:'money', adRevenue:'money', roas:'multiple', netSales:'money', income:'money', expense:'money',
    averageOrder:'currency', refundRate:'percent', gross:'money', returns:'money', cashChange:'money',
    transit:'minutes', response:'minutes', sla:'percent', onTimeRate:'percent'
};

const chartDefinitions = {
    earningsTrend:{unit:'money', series:[['This period','earnings','blue'],['Previous period','earnings','comparison',true]]},
    salesTrend:{unit:'money', series:[['This period','sales','green'],['Previous period','sales','comparison',true]]},
    netSalesTrend:{unit:'money', series:[['This period','netSales','blue'],['Previous period','netSales','comparison',true]]},
    adsTrend:{unit:'money', series:[['Attributed revenue','adRevenue','teal'],['Ad spend','spend','purple']]},
    ticketFlow:{type:'bar',series:[['Received','opened','blue'],['Resolved','closed','green']]},
    salesReturns:{type:'bar',unit:'money',mixed:true,secondary:{unit:'money',tone:'pink'},series:[['Gross sales','gross','blue'],['Refund value','returns','pink']]},
    cashFlow:{unit:'money',series:[['Income','income','green'],['Expenses','expense','pink']]},
    cardTransactions:{type:'bar',series:[['This period','transactions','blue'],['Previous period','transactions','comparison',true]]},
    cardVisits:{type:'bar',series:[['Visits','visits','blue']]},
    cardOrganic:{series:[['This period','organicVisits','teal'],['Previous period','organicVisits','comparison',true]]},
    delayCauses:{type:'bar',stacked:true,series:[['Weather','weather','blue'],['Warehouse','hub','orange'],['Carrier','carrier','teal']]},
    countryPerformance:{type:'bar',unit:'money',mixed:true,category:regions,secondary:{unit:'number',tone:'teal'},series:[
        ['Sales','sales','blue'],['Current visits','visits','teal'],['Previous visits','visits','purple',true]
    ]},
    analyticsTraffic:{type:'bar',mixed:true,secondary:{unit:'number',tone:'purple'},series:[
        ['Visits','visits','blue'],['Likes','likes','purple']
    ]},
    queueService:{type:'bar',mixed:true,category:supportQueues,series:[
        ['Received','opened','blue'],['Resolved','closed','green'],['First reply within SLA','withinSla','purple']
    ]},
    deliveryTrend:{type:'bar',mixed:true,series:[['Delivered','shipped','blue'],['On-time','onTime','green'],['Exceptions','delayed','orange']]},
    widgetResponse:{unit:'minutes',series:[['First response','response','teal'],['Previous period','response','comparison',true]]}
};

const numbers = new Intl.NumberFormat('en-US',{ notation:'compact', maximumFractionDigits:1 });

function axisLabel(unit) {
    if (unit === 'percent') return value => Math.round(value) + '%';
    if (unit === 'minutes') return value => Math.round(value) + ' min';
    if (unit === 'money') return value => (value < 0 ? '−$' : '$') + numbers.format(Math.abs(value));
    return value => numbers.format(value);
}

const chartGradient = { type:'vertical', shadeIntensity:0, opacityFrom:.22, opacityTo:.035, stops:[0,100] };
const axisOptions = (unit, colors, min, max) => ({
    min, max, tickAmount:4, forceNiceScale:true,
    labels:{formatter:axisLabel(unit), style:{colors:colors.muted,fontSize:'11px'}}
});

export function trendChart(labels, series, colors, options = {}) {
    const { unit = 'number', secondary, stacked = false, zoom = true, yaxis, tickAmount } = options;
    const bars = series.some(({type}) => type === 'column');
    const allBars = series.every(({type}) => type === 'column');
    const area = series.some(({type}) => type === 'area');
    const baseAxis = axisOptions(unit,colors,bars ? 0 : undefined);
    const scale = secondary ? [
        { ...baseAxis, seriesName:[series[0].name], showAlways:true },
        { ...axisOptions(secondary.unit,colors,0), seriesName:series.slice(1).map(({name}) => name), opposite:true, showAlways:true,
            labels:{...baseAxis.labels,formatter:axisLabel(secondary.unit), style:{...baseAxis.labels.style,colors:colors[secondary.tone]}} }
    ] : baseAxis;
    return {
        series,
        chart:{
            type:allBars ? 'bar' : 'line', stacked,
            zoom:{enabled:zoom,type:'x'}, toolbar:{tools:{zoom:zoom,zoomin:zoom,zoomout:zoom,reset:zoom}}
        },
        colors:series.map(({tone}) => colors[tone]),
        grid:{ padding:{top:14,right:zoom ? 23 : 12,left:zoom ? 13 : 4,bottom:0} },
        xaxis:{ categories:labels, tickAmount, tickPlacement:zoom ? 'on' : 'between', labels:{rotate:0,trim:false,hideOverlappingLabels:true},
            axisTicks:{show:false},axisBorder:{show:false},tooltip:{enabled:false} },
        ...(zoom && tickAmount === undefined && {responsive:[
            {breakpoint:520,options:{xaxis:{tickAmount:3}}},
            {breakpoint:360,options:{xaxis:{tickAmount:2}}}
        ]}),
        yaxis:yaxis ?? scale,
        fill:{ type:series.map(({type}) => type === 'area' ? 'gradient' : 'solid'), opacity:series.map(({type}) => type === 'column' ? .82 : 1), gradient:chartGradient },
        stroke:{curve:area ? 'smooth' : 'straight', lineCap:'round', width:series.map(({type}) => type === 'column' ? 0 : 2.5),
            dashArray:series.map(({dashed}) => dashed ? 5 : 0)},
        markers:{size:series.map(({type}) => type === 'line' && bars ? 3 : 0),strokeWidth:0,hover:{sizeOffset:3}},
        plotOptions:{bar:{columnWidth:stacked ? '49%' : '51%',borderRadius:4,borderRadiusWhenStacked:'last'}},
        legend:{show:series.length > 1},
        tooltip:{shared:true,y:{formatter:(value,{seriesIndex = 0} = {}) => displayValue(value,seriesIndex > 0 && secondary ? secondary.unit : unit)}}
    };
}

function donutChart(values, colors, label, unit = 'money', legend = true) {
    const sum = values.reduce((total,[,value]) => total + value,0);
    return {
        series:values.map(([,value]) => value), labels:values.map(([name]) => name),
        chart:{type:'donut'}, colors:values.map(([,,tone]) => colors[tone]),
        legend:{show:legend,position:'bottom',horizontalAlign:'center'},
        stroke:{width:2,colors:[colors.surface]}, plotOptions:{pie:{donut:{size:'71%',labels:{
            show:true, name:{color:colors.muted,fontSize:'11px',offsetY:-7},
            value:{color:colors.ink,fontSize:'19px',fontWeight:700,offsetY:3,formatter:value => displayValue(Number(value),unit)},
            total:{show:true,showAlways:true,label,color:colors.muted,fontSize:'11px',formatter:() => displayValue(sum,unit)}
        }}}},
        tooltip:{y:{formatter:value => displayValue(value,unit)}}
    };
}

function shipmentRate(report, colors) {
    const shipped = report.series('shipped');
    const data = report.series('onTime').map((value,index) => 100 * value / shipped[index]);
    const start = Math.floor(Math.min(95,...data) / 5) * 5;
    return trendChart(report.labels,[
        {name:'On-time rate',type:'area',tone:'teal',data},
        {name:'95% target',type:'line',tone:'orange',dashed:true,data:data.map(() => 95)}
    ],colors,{unit:'percent',yaxis:axisOptions('percent',colors,start,100)});
}

function netCash(report, colors) {
    const expenses = report.series('expense');
    let cumulative = 0;
    const data = report.series('income').map((income,index) => {
        cumulative += income - expenses[index];
        return cumulative;
    });
    return trendChart(report.labels,[{ name:'Cumulative net cash',type:'area',tone:'teal',data }],colors,{unit:'money'});
}

function orderChannels(report, colors) {
    const values = commerceChannelResults(report);
    return {
        series:[{ name:'Orders',data:values.map(({name,orders}) => ({x:name,y:orders})) }],
        chart:{type:'bar'}, colors:values.map(({tone}) => colors[tone]),
        plotOptions:{bar:{horizontal:true,barHeight:'48%',borderRadius:5,distributed:true}},
        grid:{ padding:{top:14,right:10,left:4,bottom:0} }, legend:{show:false},
        xaxis:{axisTicks:{show:false},axisBorder:{show:false}}, tooltip:{y:{formatter:value => displayValue(value)}}
    };
}

function slaChart(report, colors) {
    return {
        series:[report.summary.sla], labels:['Within SLA'],
        chart:{type:'radialBar'}, colors:[colors.teal], stroke:{lineCap:'round'},
        plotOptions:{radialBar:{startAngle:-122,endAngle:122,track:{background:colors.stroke,strokeWidth:'95%'},
            hollow:{size:'69%'},dataLabels:{
                name:{fontSize:'11px',color:colors.muted,offsetY:22},
                value:{fontSize:'25px',fontWeight:750,color:colors.ink,offsetY:-16,formatter:value => displayValue(value,'percent')}
            }
        }}
    };
}

function orderOverview(report, colors) {
    const metrics = [
        ['Orders','orders','number','comparison','column'],
        ['Net sales','netSales','money','blue','area'],
        ['Average order value','averageOrder','currency','teal','area'],
        ['Refund value','returns','money','purple','area']
    ];
    const raw = metrics.map(([,key]) => report.series(key));
    const series = metrics.map(([name,key,,tone,type],index) => {
        const previous = report.series(key,true);
        const average = previous.reduce((total,value) => total + value,0) / previous.length;
        return { name,tone,type,data:raw[index].map(value => Math.round(1000 * value / average) / 10) };
    });
    const ceiling = 25 * Math.ceil(Math.max(100,...series.flatMap(({data}) => data)) / 25);
    const chart = trendChart(report.labels,series,colors,{
        yaxis:{ ...axisOptions('number',colors,0,ceiling),tickAmount:ceiling / 25,forceNiceScale:false }
    });
    chart.chart.toolbar.export = { csv:{filename:'order-overview-index',headerCategory:'Reporting interval'} };
    chart.fill.opacity = [.15,1,1,1];
    chart.fill.gradient = { ...chartGradient, opacityFrom:[.15,.38,.31,.34], opacityTo:[.15,.045,.035,.04] };
    chart.plotOptions.bar.columnWidth = '42%';
    chart.annotations = { yaxis:[{ y:100, borderColor:colors.muted, strokeDashArray:5 }] };
    chart.tooltip.y.formatter = (value,{seriesIndex,dataPointIndex}) =>
        `${displayValue(raw[seriesIndex][dataPointIndex],metrics[seriesIndex][2])} · ${Math.round(value)} index`;
    return chart;
}

function visitBalance(report, colors) {
    const current = split(marketVisits(false),report.summary.visits);
    const previous = split(marketVisits(true),report.previous.visits);
    const maximum = Math.max(...current.map(({value}) => value),...previous.map(({value}) => value));
    const magnitude = 10 ** Math.floor(Math.log10(maximum / 2));
    const step = [1,2,2.5,5,10].map(value => value * magnitude).find(value => value * 2 >= maximum);
    const bound = step * 2;
    return {
        chart:{type:'bar',stacked:true},
        series:[
            { name:'Previous period',data:previous.map(({value}) => -value) },
            { name:'This period',data:current.map(({value}) => value) }
        ],
        colors:[colors.purple,colors.blue], fill:{opacity:.84}, stroke:{width:0},
        plotOptions:{bar:{horizontal:true,barHeight:'53%',borderRadius:4,borderRadiusApplication:'end'}},
        xaxis:{
            categories:current.map(item => item.short || item.name), min:-bound, max:bound, tickAmount:4,
            axisTicks:{show:false},axisBorder:{show:false},labels:{formatter:value => numbers.format(Math.abs(value))}
        },
        grid:{ xaxis:{lines:{show:true}}, yaxis:{lines:{show:false}}, padding:{top:12,left:1,right:14,bottom:0} },
        annotations:{xaxis:[{ x:0,borderColor:colors.muted,strokeDashArray:0 }]},
        tooltip:{shared:false, y:{formatter:value => `${displayValue(Math.abs(value))} visits`}}
    };
}

const performanceGoals = [
    ['Earnings','earnings',3700,'money'], ['Sales','sales',92000,'money'], ['Visits','visits',11000,'number'],
    ['Likes','likes',160,'number'], ['Orders','orders',42,'number'], ['Ad revenue','adRevenue',1700,'money']
];

function performanceRadar(report, colors) {
    const [,days] = periods[report.period];
    const actual = performanceGoals.map(([,key]) => report.summary[key]);
    const targets = performanceGoals.map(([,,dailyGoal]) => dailyGoal * days);
    const rate = actual.map((value,index) => Math.round(100 * value / targets[index]));
    const upperBound = 25 * Math.ceil(Math.max(100,...rate) / 25);
    return {
        chart:{type:'radar',toolbar:{show:false}},
        series:[{name:'This period',data:rate},{name:'Goal',data:targets.map(() => 100)}],
        colors:[colors.blue,colors.teal], fill:{opacity:[.24,.035]},
        stroke:{width:2, dashArray:[0,4]}, markers:{size:2.5,strokeWidth:0},
        plotOptions:{radar:{size:95,polygons:{strokeColors:colors.stroke,connectorColors:colors.stroke}}},
        xaxis:{categories:performanceGoals.map(([label]) => label),labels:{
            style:{fontSize:'12px',fontWeight:650,colors:performanceGoals.map(() => colors.ink)},
            formatter:label => label === 'Ad revenue' ? 'Ad rev.' : label
        }},
        yaxis:{show:false,min:0,max:upperBound,tickAmount:upperBound / 25},
        responsive:[{breakpoint:380,options:{plotOptions:{radar:{size:83}}}}],
        legend:{horizontalAlign:'center'},
        tooltip:{x:{formatter:(label,{dataPointIndex} = {}) => performanceGoals[dataPointIndex]?.[0] || label},y:{formatter:(value,{seriesIndex,dataPointIndex}) => {
            const amount = (seriesIndex === 0 ? actual : targets)[dataPointIndex];
            return `${value}% of goal · ${displayValue(amount,performanceGoals[dataPointIndex][3])}`;
        }}}
    };
}

function miniTrend(report, colors, key, label, kind, tone, unit) {
    const bars = kind === 'bar';
    const data = report.series(key);
    if (!data.every(Number.isFinite)) return;
    return {
        chart:{type:kind,sparkline:{enabled:true}}, series:[{name:label,data}], colors:[colors[tone]],
        xaxis:{categories:report.labels,crosshairs:{show:false},labels:{show:false}},
        ...(bars ? {
            fill:{opacity:.85}, plotOptions:{bar:{columnWidth:'49%',borderRadius:4,borderRadiusApplication:'end'}}, yaxis:{show:false,min:0,labels:{show:false}}
        } : {
            fill:{type:'gradient',gradient:{...chartGradient,opacityFrom:.30}}, stroke:{curve:'smooth',width:2.5,lineCap:'round'},
            markers:{size:0,discrete:[{seriesIndex:0,dataPointIndex:data.length - 1,fillColor:colors[tone],strokeColor:colors.surface,size:4}]}
        }),
        grid:{padding:{top:7,right:6,left:6,bottom:2}},
        tooltip:{y:{formatter:value => displayValue(value,unit)}}
    };
}

function cardGauge(value, label, tone, colors, sweep) {
    return {
        chart:{type:'radialBar'}, series:[Math.min(value,100)], labels:[label], colors:[colors[tone]], stroke:{lineCap:'round'},
        plotOptions:{radialBar:{
            startAngle:-sweep, endAngle:sweep, hollow:{size:'68%'},
            track:{background:colors.stroke,strokeWidth:'95%'},
            dataLabels:{
                name:{fontSize:'13px',color:colors.muted,offsetY:22},
                value:{fontSize:'30px',fontWeight:750,color:colors.ink,offsetY:-15,formatter:() => displayValue(value,'percent')}
            }
        }}
    };
}

function horizontalRank(items, colors, metric, unit) {
    return {
        chart:{type:'bar',toolbar:{show:false}},
        series:[{name:metric,data:items.map(([label,value]) => ({x:label,y:value}))}],
        colors:items.map(([,,tone]) => colors[tone]), legend:{show:false},
        plotOptions:{bar:{horizontal:true,barHeight:'50%',borderRadius:5,distributed:true}},
        xaxis:{min:0,axisTicks:{show:false},axisBorder:{show:false},labels:{formatter:axisLabel(unit)}},
        yaxis:{labels:{maxWidth:155,style:{fontSize:'11px'}}},
        grid:{padding:{top:0,left:3,right:12,bottom:0}},
        tooltip:{y:{formatter:value => displayValue(value,unit)}}
    };
}

function projectTimelineChart(_report, colors) {
    return {
        chart:{type:'rangeBar',toolbar:{show:false}},
        series:[{name:'Scheduled work',data:projectWindows.map(([label,start,end,tone]) => ({
            x:label,y:[Date.parse(start),Date.parse(end)],fillColor:colors[tone]
        }))}],
        xaxis:{type:'datetime',axisTicks:{show:false},axisBorder:{show:false},labels:{format:'dd MMM',hideOverlappingLabels:true}},
        yaxis:{labels:{maxWidth:155,style:{fontSize:'11px'}}},
        plotOptions:{bar:{horizontal:true,barHeight:'45%',borderRadius:4}},
        grid:{padding:{top:0,left:3,right:12,bottom:0}},
        tooltip:{x:{format:'dd MMM yyyy'}}
    };
}

const specialCharts = {
    commerceOrderOverview:orderOverview,
    commerceCheckout:orderChannels,
    analyticsVisitBalance:visitBalance,
    analyticsPerformanceRadar:performanceRadar,
    analyticsVisitBars:(report,colors) => miniTrend(report,colors,'visits','Visits','bar','blue'),
    statisticsImpressions:(report,colors) => miniTrend(report,colors,'impressions','Ad impressions','bar','purple'),
    analyticsEngagementLine:(report,colors) => miniTrend(report,colors,'likes','Likes','area','teal'),
    supportSla:slaChart,
    accountingBalance:netCash,
    logisticsTime:shipmentRate,
    advertisingMix:(report,colors) => donutChart(adChannelResults(report).map(({name,revenue,tone}) => [name,revenue,tone]),colors,'Ad revenue'),
    expenseMix:(report,colors) => donutChart([
        ['Payroll',report.summary.payroll,'blue'], ['Workspace',report.summary.workspace,'purple'],
        ['Infrastructure',report.summary.infrastructure,'teal'], ['Overhead',report.summary.overhead,'orange']
    ],colors,'Total expenses','money',false),
    cardServiceGauge:(report,colors) => cardGauge(report.summary.sla,'Within SLA','teal',colors,123),
    cardSalesGoal:(report,colors) => cardGauge(report.summary.salesPacing,'Sales target','blue',colors,166),
    cardAcquisition:(report,colors) => horizontalRank(
        adChannelResults(report).map(({name,revenue,tone}) => [name,revenue,tone]),colors,'Attributed revenue','money'
    ),
    cardTopics:(_report,colors) => horizontalRank(topicShares,colors,'View share','percent'),
    cardMarketSales:(report,colors) => horizontalRank(
        split(regions,report.summary.sales).map(({name,value,tone}) => [name,value,tone]),colors,'Sales','money'
    ),
    cardProjectTimeline:projectTimelineChart,
    cardExceptions:(report,colors) => donutChart([
        ['Weather',report.summary.weather,'blue'], ['Warehouse',report.summary.hub,'orange'], ['Carrier',report.summary.carrier,'teal']
    ],colors,'Total exceptions','number',false),
    widgetChannels:(report,colors) => donutChart(commerceChannelResults(report).map(({name,value,tone}) => [name,value,tone]),colors,'Net sales')
};

function sparkChart(slot, report, colors) {
    const key = slot.dataset.dashboardChart;
    if (!Object.hasOwn(report.summary,key)) return;
    const comparison = slot.closest('[data-comparison-tone]');
    if (comparison) {
        return miniTrend(report,colors,key,slot.getAttribute('aria-label'),'bar',comparison.dataset.comparisonTone,sparkUnits[key]);
    }
    const tone = slot.closest('.ah-dashboard-sales-hero') ? 'hero' : sparkTones[key] || 'blue';
    const data = report.series(key);
    if (!data.every(Number.isFinite)) return;
    return {
        chart:{type:'area',sparkline:{enabled:true}}, series:[{name:slot.getAttribute('aria-label'),data}],
        colors:[colors[tone]],
        grid:{padding:{top:4,right:0,left:0,bottom:0}},
        xaxis:{categories:report.labels,crosshairs:{show:false}},stroke:{curve:'smooth',width:2.25,lineCap:'round'},
        fill:{type:'gradient',gradient:chartGradient},
        tooltip:{fixed:{enabled:false},y:{formatter:value => displayValue(value,sparkUnits[key])}}
    };
}

export function dashboardChartSettings(slot, report, colors) {
    const name = slot.dataset.dashboardChart;
    if (Object.hasOwn(specialCharts,name)) return specialCharts[name](report,colors);
    if (slot.parentElement.classList.contains('ah-dashboard-spark')) return sparkChart(slot,report,colors);
    const spec = chartDefinitions[name];
    if (!spec) return;
    const bars = spec.type === 'bar';
    const labels = spec.category?.map(item => item.short || item.name) ?? report.labels;
    const series = spec.series.map(([name,key,tone,earlier],index) => {
        const type = bars && (!spec.mixed || index === 0) ? 'column' : !bars && index === 0 ? 'area' : 'line';
        const categories = spec.category === regions && key === 'visits' ? marketVisits(earlier) : spec.category;
        const data = categories ? split(categories,(earlier ? report.previous : report.summary)[key]).map(item => item.value) : report.series(key,earlier);
        return {name,type,tone,data,dashed:earlier};
    });
    const chart = trendChart(labels,series,colors,{...spec,zoom:!spec.category});
    if (name === 'countryPerformance') {
        const abbreviations = new Map(regions.map(item => [item.short || item.name,item.short || item.code.toUpperCase()]));
        chart.legend.clusterGroupedSeries = false;
        chart.legend.itemMargin = {horizontal:3,vertical:3};
        chart.xaxis.labels.formatter = label => slot.clientWidth < 520 ? abbreviations.get(label) || label : label;
        chart.tooltip.x = {formatter:(label,{dataPointIndex} = {}) => regions[dataPointIndex]?.name || label};
    }
    return chart;
}

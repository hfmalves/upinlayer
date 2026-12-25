import { $$ } from './dom.js';
import { chartColors } from './dashboard-apex.js';
import { initDashboard } from './dashboard.js';
import { initApexChartExamples } from './apex-charts.js';

const days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
const months = ['Jun','Jul','Aug','Sep','Oct','Nov'];
const units = ['Commerce','Support','Accounting','Logistics'];
const series = (label,data,tone,options = {}) => ({ label,data,tone,...options });
const overlay = (label,data,tone,options = {}) => series(label,data,tone,{ type:'line',order:-1,pointRadius:3,...options });
const definitions = {
    mixed: ['bar',months,[
        series('Gross sales',[52,66,61,78,84,95],'blue'),overlay('Net sales',[40,54,49,63,68,78],'green'),
        overlay('Sales goal',[49,53,59,66,73,80],'purple',{ borderDash:[5,5] })
    ]],
    'mixed-stacked': ['bar',days,[
        series('Email tickets',[31,25,34,22,27,33,29],'blue'),series('Chat tickets',[13,17,12,23,15,19,16],'teal'),
        overlay('Resolved',[38,34,44,40,41,45,38],'purple',{ stack:'resolved' }),
        overlay('SLA target',[40,40,40,40,40,40,40],'orange',{ borderDash:[5,5],stack:'target' })
    ],'stacked'],
    'mixed-dual': ['bar',days,[
        series('Ad spend',[420,481,440,515,498,464,555],'blue'),
        overlay('Paid orders',[22,28,25,33,32,26,38],'teal',{ yAxisID:'orders' }),
        overlay('Order goal',[26,26,28,30,30,32,34],'purple',{ yAxisID:'orders',borderDash:[5,5] })
    ],'dual'],
    trend: ['line',months,[series('New accounts',[54,67,63,91,97,126],'blue')]],
    area: ['line',days,[series('Ticket arrivals',[21,32,38,33,46,35,29],'blue',{ fill:true })]],
    bars: ['bar',units,[series('Revenue',[35,26,28,31],'blue')]],
    horizontal: ['bar',['Billing','Workspace','Delivery','Access'],[series('Average response in minutes',[35,24,29,19],'teal')],'horizontal'],
    logistics: ['bar',days,[
        series('Weather',[3,2,1,4,2,2,1],'purple'),series('Hub capacity',[2,3,4,2,5,3,2],'blue'),
        series('Carrier',[1,2,1,2,1,2,3],'orange')
    ],'stacked'],
    channels: ['doughnut',['Direct web','Marketplace','Partner','Retail'],[
        series('Revenue share',[48,25,19,8],['blue','purple','teal','orange'])
    ]],
    radial: ['doughnut',['On time','Outside target'],[series('Deliveries',[96,4],['green','comparison'])],'radial'],
    polar: ['polarArea',units,[series('Sample score',[74,88,64,81],['blue','purple','teal','orange'])]],
    radar: ['radar',['Speed','Accuracy','Capacity','Coverage','Recovery'],[
        series('This cycle',[77,93,82,86,78],'teal',{ fill:true }),
        series('Previous cycle',[65,87,75,74,68],'purple',{ fill:true })
    ]],
    scatter: ['scatter',[],[
        series('Orders',[[22,34],[47,46],[35,38],[67,65],[86,72],[97,88],[51,56],[74,63]].map(([x,y]) => ({x,y})),'blue',{ pointRadius:5 })
    ]],
    spark: ['line',days,[series('Checkouts',[12,25,16,29,23,43,51],'blue',{ fill:true })],'spark']
};

const radialLabel = {
    id:'radialLabel',
    afterDraw(chart) {
        const { left,right,top,bottom } = chart.chartArea;
        const ctx = chart.ctx;
        ctx.save();
        ctx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--ah-ink');
        ctx.font = 'bold 24px ' + getComputedStyle(document.body).fontFamily;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('96%',(left + right) / 2,(top + bottom) / 2);
        ctx.restore();
    }
};

function configuration(name,colors,quiet) {
    const [type,labels,source,setting] = definitions[name];
    const round = ['doughnut','polarArea','radar'].includes(type);
    const spark = setting === 'spark';
    const stacked = setting === 'stacked';
    const radial = setting === 'radial';
    const mixed = source.some(item => item.type === 'line');
    const axis = { ticks:{ color:colors.muted, maxTicksLimit:6 }, border:{ display:false } };
    const wheel = { ticks:{ display:false }, grid:{ color:colors.stroke }, angleLines:{ color:colors.stroke },
        pointLabels:{ color:colors.muted }, suggestedMin:0 };
    const datasets = source.map(({ tone,...item }) => {
        const color = Array.isArray(tone) ? tone.map(key => colors[key]) : colors[tone];
        const column = type === 'bar' && item.type !== 'line';
        return {
            ...item, borderColor:color, backgroundColor:item.fill ? color + '38' : mixed && column ? color + 'b5' : color,
            borderWidth:round && type !== 'radar' || column ? 0 : 2.4,
            borderRadius:3, tension:.28, pointRadius:spark ? 0 : item.pointRadius ?? 2, pointHoverRadius:5
        };
    });
    return {
        type,data:{ labels:[...labels],datasets },
        options:{
            maintainAspectRatio:false,color:colors.muted,animation:quiet ? false : { duration:260 },
            indexAxis:setting === 'horizontal' ? 'y' : 'x',
            ...(radial && { circumference:270,rotation:-135,cutout:'76%' }),
            plugins:{ legend:{ display:!spark && !radial && (round || datasets.length > 1), position:'bottom',
                labels:{ color:colors.muted,usePointStyle:true,boxWidth:7,boxHeight:7,
                    sort:(left,right) => (left.datasetIndex ?? left.index) - (right.datasetIndex ?? right.index) } } },
            scales:round ? (type === 'doughnut' ? {} : { r:wheel }) : {
                x:{ ...axis,display:!spark,stacked,grid:{ display:setting === 'horizontal',color:colors.stroke } },
                y:{ ...axis,display:!spark,stacked,beginAtZero:true,grid:{ display:setting !== 'horizontal',color:colors.stroke } },
                ...(setting === 'dual' && { orders:{ ...axis,position:'right',beginAtZero:true,grid:{ display:false } } })
            }
        },
        plugins:radial ? [radialLabel] : []
    };
}

export function initCharts() {
    const Chart = window.Chart;
    if (Chart) Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    initDashboard(window.ApexCharts);
    initApexChartExamples(window.ApexCharts);
    if (!Chart) return;
    const quiet = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const entries = new Map();
    const colors = chartColors();
    for (const canvas of $$('[data-chart]')) {
        const name = canvas.dataset.chart;
        if (definitions[name]) entries.set(canvas,new Chart(canvas,configuration(name,colors,quiet)));
    }
    document.addEventListener('ah:appearance',() => {
        const colors = chartColors();
        for (const [canvas,instance] of entries) {
            const { data,options } = configuration(canvas.dataset.chart,colors,quiet);
            instance.data = data;
            instance.options = options;
            instance.update('none');
        }
    });
}

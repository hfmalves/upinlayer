import { campaigns } from './operations.mjs';

export const periods = { week: ['Last 7 days', 7], month: ['Last 30 days', 30], quarter: ['Last 90 days', 90] };
export const tones = { blue: '#007bff', green: '#098325', orange: '#e17011', purple: '#6f42c1', teal: '#078779', pink: '#c04f79' };
export const analyticsMetrics = [
    { key: 'earnings', label: 'Earnings', total: 22500, shape: [25,75,85,170,125,95,190], tone: 'blue', icon: 'graph-up', unit: 'money', id: 'Earnings-lineChart' },
    { key: 'sales', label: 'Sales', total: 600000, shape: [350,290,395,320,425,280,365], tone: 'green', icon: 'cart', unit: 'money', id: 'Sales-lineChart' },
    { key: 'visits', label: 'Visits', total: 54200, shape: [3,20,13,25,14,29,32], tone: 'orange', icon: 'activity', unit: 'number', id: 'Visits-lineChart' },
    { key: 'likes', label: 'Likes', total: 1320, shape: [120,145,200,280,320,240,290], tone: 'purple', icon: 'hand-thumbs-up', unit: 'number', id: 'Likes-lineChart' }
];

const reportEnd = Date.UTC(2026, 10, 22);
const day = 86400000;
const formatter = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
const count = new Intl.NumberFormat('en-US');
const dollars = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });
const cents = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
export const displayValue = (value, unit = 'number') => ({
    number: () => count.format(value), money: () => dollars.format(value), currency: () => cents.format(value),
    percent: () => value.toFixed(1) + '%', rating: () => value.toFixed(1) + '/5', multiple: () => value.toFixed(2) + '×',
    minutes: () => Math.round(value) + ' min'
})[unit]();

export function reportChange({ summary, previous }, key, unit) {
    const amount = summary[key] - previous[key];
    const value = unit === 'percent' ? amount : 100 * amount / previous[key];
    const display = value.toFixed(1);
    const unchanged = Number(display) === 0;
    return {
        value, unchanged,
        label: (unchanged ? '' : value < 0 ? '−' : '+') + Math.abs(Number(display)).toFixed(1) + (unit === 'percent' ? ' pp' : '%')
    };
}

const weight = (index, seed) => 0.65 + ((index * 19 + seed * 43 + index % (4 + seed) * 29) % 77) / 100;

function distribute(total, weights) {
    let accumulated = 0;
    let previous = 0;
    const sum = weights.reduce((total, weight) => total + weight, 0);
    return weights.map(weight => {
        accumulated += weight;
        const next = Math.round(total * accumulated / sum);
        const allocation = next - previous;
        previous = next;
        return allocation;
    });
}

const originalSparks = Object.fromEntries(analyticsMetrics.map(item => [item.key, distribute(item.total, item.shape)]));

const history = Array.from({ length: 180 }, (_, index) => {
    const date = reportEnd - (179 - index) * day;
    const sample = (average, seed) => Math.round(average * weight(index, seed));
    const n = index - 173;
    const analytics = Object.fromEntries(analyticsMetrics.map((item, seed) => [item.key,
        n >= 0 ? originalSparks[item.key][n] : sample(item.total / 7 * (0.79 + index / 1500), seed + 1)
    ]));
    const orders = sample(40, 2);
    const refunds = Math.round(orders / (28 + index % 26));
    const mobileVisits = Math.round(analytics.visits * (.60 + index % 7 * .015));
    const organicVisits = Math.round(analytics.visits * (.46 + index % 5 * .025));
    const shipped = sample(61, 8);
    const weather = index % 9 % 2;
    const hub = (index % 9 + 1) % 3;
    const carrier = index % 4;
    const delayed = weather + hub + carrier;
    const opened = sample(44, 4);
    const closed = sample(37, 5);
    return {
        date, ...analytics, orders, refunds, mobileVisits, organicVisits, newCustomers: sample(17, 17), transactions: orders + refunds,
        gross: orders * (61 + index % 11), returns: refunds * (47 + index % 16),
        spend: sample(310, 7), adRevenue: sample(1350, 10), clicks: sample(405, 9), impressions: sample(13600, 12), adOrders: sample(24, 13), budget: 370,
        income: sample(2350, 2), payroll: sample(570, 6), workspace: sample(240, 7), infrastructure: sample(205, 8), overhead: sample(150, 9),
        shipped, delayed, onTime: shipped - delayed, transit: sample(21, 15), weather, hub, carrier,
        opened, closed, response: sample(34, 8), rated: sample(24, 9), satisfaction: 4.1 + index % 9 / 10,
        withinSla: Math.round(opened * (0.88 + index % 10 / 100))
    };
}).map(row => ({ ...row, netSales: row.gross - row.returns, expense: row.payroll + row.workspace + row.infrastructure + row.overhead }));

export const total = (rows, key) => rows.reduce((sum, row) => sum + row[key], 0);
const mean = (rows, key) => total(rows, key) / rows.length;

function summarize(rows) {
    const keys = Object.keys(rows[0]).filter(key => key !== 'date');
    const netSales = total(rows, 'netSales');
    const salesTarget = 2800 * rows.length;
    const mobileShare = 100 * total(rows, 'mobileVisits') / total(rows, 'visits');
    return {
        ...Object.fromEntries(keys.map(key => [key, total(rows, key)])),
        desktopVisits: total(rows, 'visits') - total(rows, 'mobileVisits'), mobileShare, desktopShare: 100 - mobileShare,
        averageOrder: netSales / total(rows, 'orders'), refundRate: 100 * total(rows, 'refunds') / total(rows, 'orders'),
        salesTarget, salesPacing: 100 * netSales / salesTarget,
        response: mean(rows, 'response'), satisfaction: rows.reduce((sum,row) => sum + row.satisfaction * row.rated,0) / total(rows,'rated'),
        sla: 100 * total(rows, 'withinSla') / total(rows, 'opened'),
        onTimeRate: 100 * total(rows, 'onTime') / total(rows, 'shipped'),
        cashChange: total(rows, 'income') - total(rows, 'expense'),
        roas: total(rows, 'adRevenue') / total(rows, 'spend'), cpc: total(rows, 'spend') / total(rows, 'clicks'),
        ctr: 100 * total(rows, 'clicks') / total(rows, 'impressions'), pacing: 100 * total(rows, 'spend') / total(rows, 'budget')
    };
}

export function dashboardReport(period) {
    const selected = Object.hasOwn(periods,period) ? period : 'week';
    const [, length] = periods[selected];
    const bucketSize = length === 7 ? 1 : length === 30 ? 5 : 10;
    const rows = history.slice(-length);
    const previous = history.slice(-length * 2, -length);
    const ratios = { averageOrder:['netSales','orders',1], refundRate:['refunds','orders',100], roas:['adRevenue','spend',1] };
    function amount(rows,key) {
        if (key === 'response') return mean(rows,key);
        if (key === 'cashChange') return total(rows,'income') - total(rows,'expense');
        const ratio = ratios[key];
        if (!ratio) return total(rows,key);
        const [numerator,denominator,multiplier] = ratio;
        return multiplier * total(rows,numerator) / total(rows,denominator);
    }
    const buckets = (rows, key) => Array.from({ length: length / bucketSize }, (_, index) =>
        amount(rows.slice(index * bucketSize, (index + 1) * bucketSize), key));
    return {
        period: selected,
        summary: summarize(rows), previous: summarize(previous),
        range: formatter.formatRange(rows[0].date, rows.at(-1).date) + ' 2026',
        labels: rows.filter((_, index) => index % bucketSize === 0).map(row => formatter.format(row.date)),
        series: (key, earlier = false) => buckets(earlier ? previous : rows, key)
    };
}

export const regions = [
    { name:'Egypt',code:'eg',weight:34,visits:31,previousVisits:32,tone:'blue' },
    { name:'Saudi Arabia',code:'sa',weight:24,visits:19,previousVisits:21,tone:'green' },
    { name:'United Arab Emirates',short:'UAE',code:'ae',weight:17,visits:20,previousVisits:11,tone:'orange' },
    { name:'Palestine',code:'ps',weight:11,visits:9,previousVisits:13,tone:'purple' },
    { name:'Syria',code:'sy',weight:8,visits:12,previousVisits:10,tone:'teal' },
    { name:'Tunisia',code:'tn',weight:6,visits:9,previousVisits:13,tone:'pink' }
];
export const commerceChannels = [
    { name: 'Direct web', weight: 48, orderWeight:44, tone: 'blue' }, { name: 'Marketplace', weight: 25, orderWeight:28, tone: 'purple' },
    { name: 'Partner', weight: 19, orderWeight:16, tone: 'teal' }, { name: 'Retail', weight: 8, orderWeight:12, tone: 'orange' }
];
export const commerceChannelResults = report => {
    const sales = split(commerceChannels,report.summary.netSales);
    const orders = distribute(report.summary.orders,commerceChannels.map(item => item.orderWeight));
    return sales.map((item,index) => ({ ...item, share:item.value / report.summary.netSales * 100, orders:orders[index] }));
};
export const supportQueues = [
    { name: 'Workspace', weight: 47, tone: 'blue' }, { name: 'Billing', weight: 31, tone: 'purple' }, { name: 'Logistics', weight: 22, tone: 'teal' }
];
const campaignMix = {
    refresh:        { weight:21, returnWeight:27, reachWeight:15, orderWeight:24, tone:'blue' },
    arrivals:       { weight:17, returnWeight:20, reachWeight:15, orderWeight:20, tone:'purple' },
    trial:          { weight:11, returnWeight:9,  reachWeight:17, orderWeight:8,  tone:'teal' },
    'desk-search':    { weight:19, returnWeight:19, reachWeight:12, orderWeight:17, tone:'purple' },
    'team-kits':      { weight:9,  returnWeight:10, reachWeight:9,  orderWeight:11, tone:'blue' },
    'cart-return':    { weight:5,  returnWeight:8,  reachWeight:8,  orderWeight:9,  tone:'teal' },
    'studio-stories': { weight:11, returnWeight:5,  reachWeight:17, orderWeight:8,  tone:'orange' },
    'partner-bundles':{ weight:7,  returnWeight:2,  reachWeight:7,  orderWeight:3,  tone:'orange' }
};
const adCampaigns = campaigns.filter(item => item.id in campaignMix).map(({id,name,channel,status}) =>
    ({ id, name, channel, status, ...campaignMix[id] }));
export const adCampaignResults = report => {
    const weights = { adRevenue:'returnWeight', impressions:'reachWeight', adOrders:'orderWeight' };
    const series = ['spend','impressions','clicks','adOrders','adRevenue'].map(key => distribute(report.summary[key],
        adCampaigns.map(campaign => campaign[weights[key] || 'weight'])));
    return adCampaigns.map((campaign, index) => {
        const [spend, impressions, clicks, orders, revenue] = series.map(values => values[index]);
        return { ...campaign, spend, impressions, clicks, orders, revenue, roas: revenue / spend };
    });
};
export const adChannels = [...new Set(adCampaigns.map(item => item.channel))];
export const adChannelResults = report => {
    const results = adCampaignResults(report);
    return adChannels.map(name => {
        const rows = results.filter(item => item.channel === name);
        const orders = total(rows,'orders');
        const spend = total(rows,'spend');
        return { name, tone:rows[0].tone, orders, spend, revenue:total(rows,'revenue'), cpa:spend / orders };
    }).sort((a,b) => a.cpa - b.cpa);
};
export const split = (rows, amount) => {
    const values = distribute(amount, rows.map(row => row.weight));
    return rows.map((row, index) => ({ ...row, value: values[index] }));
};

export const marketVisits = earlier => regions.map(region => ({
    ...region,weight:earlier ? region.previousVisits : region.visits
}));

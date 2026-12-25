import { dashboardReport } from './dashboard.mjs';
import { cairoLandmarks } from './cairo-map.mjs';

export const heatMetrics = { sessions:'Sessions', checkouts:'Checkouts', repeat:'Returning visitors' };
export const hotspots = cairoLandmarks;

const sampleOffsets = [[0,0,.35],[.0027,-.00165,.18],[-.0021,.0017,.19],[.0017,.00285,.16],[-.0029,-.00195,.12]];
export const heatStops = [
    [0,71,91,132], [.26,86,108,157], [.47,119,95,155],
    [.66,168,95,140], [.82,197,102,100], [1,214,125,74]
];
export const mapViews = {
    density:['Density','See where nearby observations overlap.'],
    area:['Area','See the bounds of the sample Cairo study area.'],
    points:['Points','Select a named location to inspect its total.'],
    circles:['Circles','Larger circles represent higher totals at each site.']
};
export const studyArea = [[30.005,31.197],[30.077,31.179],[30.103,31.323],[30.019,31.338]];

export function heatDataset(period, metric) {
    const report = dashboardReport(period);
    const index = Object.keys(heatMetrics).indexOf(metric);
    const total = Math.round(report.summary.visits * [0.112,0.008,0.047][index]);
    let weight = 0;
    let assigned = 0;
    const sites = hotspots.map(item => {
        weight += item.weights[index];
        const accumulated = Math.round(weight * total / 100);
        const count = accumulated - assigned;
        assigned = accumulated;
        return { ...item, count };
    });
    const points = sites.flatMap(({coordinates,count}) => sampleOffsets.map(([dy,dx,share]) =>
        ({ coordinates:[coordinates[0] + dy,coordinates[1] + dx],weight:count * share })));
    return { total, sites, points };
}

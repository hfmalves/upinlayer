import { cairoBounds, cairoLandmarks } from './cairo-map.mjs';

export const mapExamples = [
    ['markers','Markers & popups','geo-alt','Filter the sample facilities and open a marker to see its details.'],
    ['clusters','Marker clustering','diagram-3','Zoom in or select a cluster to explore the points it contains.'],
    ['heatmap','Heatmap','fire','Adjust how weighted demand points spread and overlap.'],
    ['geojson','GeoJSON regions','pentagon','Compare fictional service zones on an interactive choropleth.'],
    ['routes','Routes & lines','sign-turn-right','Follow a sample route drawn as straight segments between stops.'],
    ['radius','Radius explorer','bullseye','Move the center or change the distance to find facilities nearby.'],
    ['center','Map center & zoom','crosshair','Choose a landmark and set the zoom level.'],
    ['bounds','Fit bounds','bounding-box','Frame a selected area so its boundary fits inside the map.']
];

export const siteTypes = { hub:'Hub', pickup:'Pickup point', service:'Service desk' };
export const sites = [
    ['Downtown hub','hub',30.0444,31.2357,84], ['Zamalek pickup','pickup',30.0615,31.2182,42],
    ['Ramses Square desk','service',30.0621,31.2479,62], ['Garden City pickup','pickup',30.0360,31.2310,56],
    ['Giza desk','service',29.9871,31.2118,39], ['Dokki hub','hub',30.0385,31.2117,75],
    ['Agouza desk','service',30.0540,31.2163,31], ['Abbassia hub','hub',30.0708,31.2833,68],
    ['Nasr City desk','service',30.0552,31.3454,34], ['Mohandessin pickup','pickup',30.0578,31.2014,38],
    ['Mokattam pickup','pickup',30.0150,31.2859,45], ['Heliopolis hub','hub',30.0925,31.3221,58],
    ['Shubra pickup','pickup',30.1035,31.2441,46], ['Maadi desk','service',29.9603,31.2566,23]
].map(([name,type,lat,lng,orders], id) => ({id,name,type,coordinates:[lat,lng],orders}));

export const demand = cairoLandmarks.flatMap(({coordinates:[lat,lng]}, index) =>
    Array.from({length:24}, (_, i) => {
        const angle = (i * 137.508 + index * 29) * Math.PI / 180;
        const offset = Math.sqrt((i + 1) / 24);
        return {
            coordinates:[lat + Math.sin(angle) * .0065 * offset, lng + Math.cos(angle) * .0085 * offset],
            weight:4 + (i * 7 + index * 11) % 24
        };
    }));

const zoneRecords = [
    ['West Bank',[29.982,31.176],[30.070,31.226],142,88],
    ['Downtown',[30.021,31.226],[30.071,31.272],238,91],
    ['Shubra corridor',[30.071,31.226],[30.109,31.281],198,95],
    ['Heliopolis & Nasr City',[30.040,31.281],[30.107,31.354],164,97],
    ['South Cairo',[29.955,31.225],[30.021,31.320],112,99]
];

export const zones = {
    type:'FeatureCollection',
    features:zoneRecords.map(([name,[south,west],[north,east],orders,onTime]) => ({
        type:'Feature',
        properties:{name,orders,onTime},
        geometry:{type:'Polygon', coordinates:[[[west,south],[east,south],[east,north],[west,north],[west,south]]]}
    }))
};

export const routeStops = [5,9,0,1,2,3].map(id => sites[id]);
export const landmarks = cairoLandmarks;
export const boundsExamples = [
    ['Central Cairo',cairoBounds], ['Downtown & Zamalek',[[30.030,31.205],[30.078,31.260]]],
    ['Heliopolis & Nasr City',[[30.041,31.290],[30.107,31.358]]]
];

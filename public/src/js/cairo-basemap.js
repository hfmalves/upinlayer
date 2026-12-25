import { cairoLandmarks, mapZoom } from '../data/cairo-map.mjs';
import worldLand from '../../assets/data/ne_110m_land.geojson';
import cairoContext from '../../assets/data/ne_10m_cairo_context.geojson';

const streetTiles = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const streetAttribution = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

export function addCairoBasemap(L,map,{sampleLabels = false} = {}) {
    const regionalBounds = L.latLngBounds([25,26.9],[33.3,35.5]);
    const landStyle = {
        pane:'cairoWorld', interactive:false, weight:1, color:'var(--leaflet-coast)',
        fillColor:'var(--leaflet-land)', fillOpacity:1
    };
    map.createPane('cairoWorld').style.zIndex = 250;
    map.createPane('cairoRegion').style.zIndex = 251;
    map.createPane('cairoRivers').style.zIndex = 360;
    const streets = map.createPane('cairoStreets');
    streets.style.zIndex = 370;
    const labelPane = map.createPane('cairoLabels');
    labelPane.style.zIndex = sampleLabels ? 460 : 375;
    map.createPane('streetTiles').style.zIndex = 380;
    map.attributionControl.setPrefix(false);
    L.tileLayer(streetTiles,{
        pane:'streetTiles', minZoom:mapZoom.min, maxZoom:mapZoom.max, maxNativeZoom:19,
        attribution:streetAttribution, referrerPolicy:'strict-origin-when-cross-origin'
    }).addTo(map);
    L.geoJSON(worldLand,{style:landStyle}).addTo(map);
    const subset = kind => cairoContext.features.filter(feature => feature.properties.kind === kind);
    const regional = L.layerGroup([
        L.rectangle(regionalBounds,{
            pane:'cairoWorld', interactive:false, stroke:false, fillColor:'var(--leaflet-water)',fillOpacity:1
        }),
        L.geoJSON(subset('land'),{style:{...landStyle,pane:'cairoRegion'}})
    ]);
    const river = L.geoJSON(subset('river'),{
        pane:'cairoRivers', interactive:false, style:{color:'var(--leaflet-river)',opacity:.9}
    }).addTo(map);
    L.geoJSON(subset('road'),{
        pane:'cairoStreets', interactive:false, style:{color:'var(--leaflet-road)',weight:2.1,opacity:.92}
    }).addTo(map);
    const labels = L.layerGroup(cairoLandmarks.map(({name,coordinates}) => {
        const label = document.createElement('span');
        label.textContent = name;
        return L.marker(coordinates,{
            pane:'cairoLabels', keyboard:false, interactive:false,
            icon:L.divIcon({className:'ah-cairo-place-label',html:label,iconSize:[0,0]})
        });
    }));

    function update() {
        const zoom = map.getZoom();
        streets.hidden = zoom < 9;
        labelPane.hidden = zoom < 11;
        river.setStyle({weight:Math.min(22,Math.max(1.5,2 ** (zoom - 9)))});
        const inRegion = zoom >= 6 && map.getBounds().intersects(regionalBounds);
        if (inRegion && !map.hasLayer(regional)) regional.addTo(map);
        else if (!inRegion && map.hasLayer(regional)) map.removeLayer(regional);
    }
    map.on('moveend',update);
    update();
    return labels;
}

import { $, $$, handle } from './dom.js';
import { heatDataset, heatMetrics, mapViews, studyArea } from '../data/heatmap.mjs';
import { cairoBounds, cairoName, mapZoom } from '../data/cairo-map.mjs';
import { addCairoBasemap } from './cairo-basemap.js';
import { densityLayer } from './leaflet-layers.js';
import { bindMapLocation } from './leaflet-location.js';
import { displayValue } from '../data/dashboard.mjs';
import { heatSiteList } from '../markup/heat-map.mjs';

const localPeriodKeys = ['week','month','quarter'];
const metricKeys = Object.keys(heatMetrics);

function setupMap(root,L) {
    const element = $('[data-heatmap-map]',root);
    const map = L.map(element,{ scrollWheelZoom:false,zoomSnap:.25,zoomDelta:.75,zoomAnimation:false,
        minZoom:mapZoom.min,maxZoom:mapZoom.max,worldCopyJump:true });
    const overview = () => map.fitBounds(cairoBounds,{ padding:[22,22],animate:false });
    overview();
    L.control.scale({ imperial:false,maxWidth:95 }).addTo(map);
    map.createPane('visitorDensity').style.zIndex = 450;
    const labels = addCairoBasemap(L,map,{sampleLabels:true});
    bindMapLocation(L,map,$('[data-heatmap-locate]',root),$('[data-heatmap-location-status]',root));
    const heat = densityLayer(L);
    const markers = L.layerGroup();
    const circles = L.layerGroup();
    const area = L.polygon(studyArea,{interactive:false,color:'#a36dc5',fillColor:'#9662b5',fillOpacity:.22,weight:2,dashArray:'5 6',className:'ah-study-area'});
    const views = {density:heat,area,points:markers,circles};
    const viewControls = $$('[data-map-view]',root);
    const choices = { labels,heat,markers };
    const controls = {
        metric:$('[data-heatmap-metric]',root),radius:$('[data-heatmap-radius]',root),intensity:$('[data-heatmap-intensity]',root)
    };
    const sliders = [controls.radius,controls.intensity];
    const toggles = $$('[data-heatmap-toggle]',root);
    const standalonePeriod = $('[data-heatmap-period]',root);
    const dashboardPeriod = $('[data-report-period]');
    let results;
    const popup = L.popup({ closeButton:true, autoPan:true });
    function popupSite(site) {
        const content = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = site.name;
        const value = displayValue(site.count) + ' sample ' + heatMetrics[metricKeys[controls.metric.selectedIndex]].toLowerCase();
        content.append(title,document.createElement('br'),document.createTextNode(value));
        popup.setLatLng(site.coordinates).setContent(content).openOn(map);
    }
    function updateControls() {
        $('[data-heatmap-radius-label]',root).textContent = controls.radius.value + ' px';
        $('[data-heatmap-intensity-label]',root).textContent = controls.intensity.value + '%';
        heat.setData(results.points,Number(controls.radius.value),Number(controls.intensity.value) / 100);
    }
    function setLayers() {
        toggles.forEach(toggle => {
            const layer = choices[toggle.dataset.heatmapToggle];
            if (toggle.checked) layer.addTo(map);
            else layer.remove();
        });
    }
    function showView() {
        if (!viewControls.length) return;
        const view = viewControls.find(input => input.checked).value;
        for (const [name,layer] of Object.entries(views)) {
            if (name === view) layer.addTo(map);
            else layer.remove();
        }
        $('[data-map-view-description]',root).textContent = mapViews[view][1];
        $('[data-density-legend]',root).hidden = view !== 'density';
        $$('[data-density-control]',root).forEach(control => {control.hidden = view !== 'density';});
        element.setAttribute('aria-label',mapViews[view][0] + ' view of visitor activity in ' + cairoName);
        map.closePopup();
    }
    function data() {
        const period = standalonePeriod ? localPeriodKeys[standalonePeriod.selectedIndex] : dashboardPeriod?.value;
        const metric = metricKeys[controls.metric.selectedIndex];
        results = heatDataset(period,metric);
        $('[data-heatmap-total]',root).textContent = displayValue(results.total);
        $('[data-heatmap-total-label]',root).textContent = 'Sample ' + heatMetrics[metric].toLowerCase();
        $('[data-heatmap-sites]',root).innerHTML = heatSiteList(results.sites,standalonePeriod ? results.sites.length : 4);
        markers.clearLayers();
        circles.clearLayers();
        const peak = Math.max(...results.sites.map(site => site.count),1);
        for (const site of results.sites) {
            L.marker(site.coordinates,{ title:site.name,alt:site.name,icon:L.divIcon({ className:'ah-heatmap-marker',iconSize:[13,13] }) })
                .on('click',() => popupSite(site)).addTo(markers);
            L.circle(site.coordinates,{
                radius:Math.round(210 * Math.sqrt(site.count/peak)),color:'#b87c51',fillColor:'#ce8c5d',
                fillOpacity:.30,weight:2,className:'ah-map-sample-circle'
            }).on('click',() => popupSite(site)).addTo(circles);
        }
        map.closePopup();
        updateControls();
    }
    sliders.forEach(input => input.addEventListener('input',updateControls));
    toggles.forEach(toggle => toggle.addEventListener('change',setLayers));
    viewControls.forEach(input => input.addEventListener('change',showView));
    const periods = standalonePeriod || dashboardPeriod;
    periods?.addEventListener('change',data);
    controls.metric.addEventListener('change',data);
    $('[data-heatmap-reset]',root).addEventListener('click',() => {
        controls.metric.selectedIndex = 0;
        sliders.forEach(input => { input.value = input.defaultValue; });
        toggles.forEach(toggle => { toggle.checked = toggle.defaultChecked; });
        if (standalonePeriod) standalonePeriod.selectedIndex = 0;
        if (viewControls.length) viewControls[0].checked = true;
        setLayers();
        showView();
        data();
        overview();
    });
    handle(root,'click','[data-heatmap-site]',button => {
        const site = results.sites.find(item => item.id === button.dataset.heatmapSite);
        map.setView(site.coordinates,Math.max(16.25,map.getZoom()),{ animate:false });
        popupSite(site);
    });
    const size = new ResizeObserver(() => map.invalidateSize());
    size.observe(element);
    setLayers();
    showView();
    data();
}

if (window.L) $$('[data-heatmap]').forEach(root => setupMap(root,window.L));

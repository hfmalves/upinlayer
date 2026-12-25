import { $, $$, lowered } from './dom.js';
import { addCairoBasemap } from './cairo-basemap.js';
import { densityLayer } from './leaflet-layers.js';
import { bindMapLocation } from './leaflet-location.js';
import { cairoBounds, cairoName, mapZoom } from '../data/cairo-map.mjs';
import { boundsExamples, demand, landmarks, mapExamples, routeStops, sites, siteTypes, zones } from '../data/leaflet-examples.mjs';
import { escape } from '../markup/ui.mjs';

const byKey = new Map(mapExamples.map(example => [example[0], example]));
const popup = (title, description) => `<strong>${escape(title)}</strong><p>${escape(description)}</p>`;

function markerFor(L, site) {
    const type = siteTypes[site.type];
    return L.marker(site.coordinates, {
        title:site.name, alt:site.name,
        icon:L.divIcon({className:'ah-leaflet-marker ah-leaflet-marker-' + site.type, iconSize:[20,20]})
    }).bindPopup(popup(site.name, `${type} · ${site.orders} sample orders`));
}

function renderResults(summary, list, count, rows, active = -1) {
    const focused = document.activeElement;
    const restore = focused && list.contains(focused) ? focused.dataset.leafletItem : undefined;
    summary.textContent = count;
    list.innerHTML = rows.map(([id, name, meta]) => `<li>
      <button class="btn ah-leaflet-result" type="button" data-leaflet-item="${id}"${id === active ? ' aria-current="true"' : ''}>
        <strong>${escape(name)}</strong><small>${escape(meta)}</small>
      </button></li>`).join('');
    if (restore !== undefined) $(`[data-leaflet-item="${restore}"]`, list)?.focus({preventScroll:true});
}

function markers({L,map,layer,control,listen,summary,list}) {
    const points = new Map(sites.map(site => [site.id,markerFor(L,site)]));
    function update() {
        const type = control('type').value;
        const search = lowered(control('search').value);
        const visible = sites.filter(site => (type === 'all' || site.type === type) && lowered(site.name).includes(search));
        layer.clearLayers();
        for (const site of visible) layer.addLayer(points.get(site.id));
        renderResults(summary,list,visible.length ? `${visible.length} of ${sites.length} facilities` : 'No matching facilities',
            visible.map(site => [site.id,site.name,siteTypes[site.type]]));
    }
    listen(control('search'),'input',update);
    listen(control('type'),'change',update);
    listen(list,'click',event => {
        const button = event.target.closest('[data-leaflet-item]');
        if (!button) return;
        const marker = points.get(Number(button.dataset.leafletItem));
        map.panTo(marker.getLatLng(), {animate:false});
        marker.openPopup();
    });
    update();
}

function clusters({L,layer,control,listen}) {
    function update() {
        layer.clearLayers();
        const group = L.markerClusterGroup({
            maxClusterRadius:Number(control('cluster-size').value),
            showCoverageOnHover:false,
            iconCreateFunction:cluster => {
                const count = cluster.getChildCount();
                return L.divIcon({
                    className:'ah-leaflet-cluster', iconSize:[38,38],
                    html:`<span aria-label="${count} sample points">${count}</span>`
                });
            }
        });
        group.addLayers(demand.map(({coordinates,weight}) => L.marker(coordinates,{
            title:`${weight} sample orders`,
            icon:L.divIcon({className:'ah-leaflet-demand-point', iconSize:[12,12]})
        }).bindPopup(popup('Demand point',`${weight} sample orders`))));
        layer.addLayer(group);
    }
    listen(control('cluster-size'),'change',update);
    update();
}

function heatmap({L,layer,control,listen,readout}) {
    const density = densityLayer(L).addTo(layer);
    function update() {
        const radius = Number(control('heat-radius').value);
        const intensity = Number(control('heat-intensity').value);
        readout('heat-radius').textContent = radius + ' px';
        readout('heat-intensity').textContent = intensity + '%';
        // These points are denser than the existing dashboard heatmap sample.
        density.setData(demand,radius,intensity / 225);
    }
    listen(control('heat-radius'),'input',update);
    listen(control('heat-intensity'),'input',update);
    update();
}

function geojson({L,layer,control,listen,summary,list}) {
    const polygons = [];
    const collection = L.geoJSON(zones,{
        onEachFeature(feature,polygon) {
            const {name,orders,onTime} = feature.properties;
            polygon.bindTooltip(name);
            polygon.bindPopup(popup(name,`${orders} orders · ${onTime}% on time`));
            polygons.push(polygon);
        }
    }).addTo(layer);
    function update() {
        const metric = control('metric').value;
        const values = zones.features.map(feature => feature.properties[metric]);
        const low = Math.min(...values);
        const range = Math.max(...values) - low;
        collection.setStyle(feature => ({
            color:'var(--ah-brand-strong)', weight:2, fillColor:'var(--ah-brand)',
            fillOpacity:.18 + .54 * (feature.properties[metric] - low) / range
        }));
        renderResults(summary,list,`${values.length} sample zones`,zones.features.map(({properties},index) =>
            [index,properties.name,metric === 'orders' ? properties.orders + ' orders' : properties.onTime + '% on time']));
    }
    listen(control('metric'),'change',update);
    listen(list,'click',event => {
        const button = event.target.closest('[data-leaflet-item]');
        if (button) polygons[Number(button.dataset.leafletItem)].openPopup();
    });
    update();
}

function routes({L,layer,action,listen,summary,list,fit}) {
    const coordinates = routeStops.map(stop => stop.coordinates);
    L.polyline(coordinates,{color:'var(--ah-brand)',weight:4,dashArray:'7 7',opacity:.6}).addTo(layer);
    const progress = L.polyline([], {color:'var(--ah-brand-strong)',weight:5}).addTo(layer);
    const stops = routeStops.map((site,index) => L.marker(site.coordinates,{
        title:site.name,alt:site.name,
        icon:L.divIcon({className:'ah-leaflet-route-marker',iconSize:[24,24],html:String(index + 1)})
    }).addTo(layer).bindPopup(popup(site.name,`Route stop ${index + 1}`)));
    const play = action('play');
    const next = action('next');
    let selected = 0;
    let timer;

    function setPlayback() {
        $('span',play).textContent = timer ? 'Pause' : selected === stops.length - 1 ? 'Replay' : 'Play';
        $('i',play).className = timer ? 'bi bi-pause-fill' : 'bi bi-play-fill';
        next.disabled = selected === stops.length - 1;
    }
    function stop() {
        clearInterval(timer);
        timer = undefined;
        setPlayback();
    }
    function selectStop(index,showPopup = false) {
        selected = index;
        progress.setLatLngs(coordinates.slice(0,index + 1));
        if (showPopup) stops[index].openPopup();
        renderResults(summary,list,`Stop ${index + 1} of ${stops.length}`,
            routeStops.map(({name},i) => [i,name,`Stop ${i + 1}`]),index);
        setPlayback();
    }
    const advance = () => {
        selectStop(selected + 1,true);
        if (selected === stops.length - 1) stop();
    };
    listen(play,'click',() => {
        if (timer) return stop();
        if (selected === stops.length - 1) selectStop(0,true);
        timer = setInterval(advance,1100);
        setPlayback();
    });
    listen(next,'click',() => { stop(); advance(); });
    listen(list,'click',event => {
        const button = event.target.closest('[data-leaflet-item]');
        if (button) { stop(); selectStop(Number(button.dataset.leafletItem),true); }
    });
    stops.forEach((marker,index) => marker.on('click',() => { stop(); selectStop(index); }));
    selectStop(0);
    return {reset:() => fit(coordinates), dispose:stop};
}

function radius({L,map,layer,control,listen,summary,list,readout,fit}) {
    const centerControl = control('radius-center');
    const center = L.marker(landmarks[0].coordinates,{
        draggable:true, alt:'Radius center', title:'Radius center', zIndexOffset:500,
        icon:L.divIcon({className:'ah-leaflet-radius-center',iconSize:[22,22]})
    }).addTo(layer);
    const circle = L.circle(center.getLatLng(),{
        color:'var(--ah-brand-strong)',fillColor:'var(--ah-brand)',fillOpacity:.18,weight:2,interactive:false
    }).addTo(layer);
    const points = sites.map(site => markerFor(L,site).addTo(layer));
    function update() {
        const location = center.getLatLng();
        const distance = Number(control('distance').value);
        circle.setLatLng(location).setRadius(distance);
        readout('distance').textContent = distance + ' m';
        const inside = sites.map(site => [site,location.distanceTo(site.coordinates)]).filter(([,meters]) => meters <= distance);
        const nearby = new Set(inside.map(([site]) => site.id));
        points.forEach((marker,id) => marker.setOpacity(nearby.has(id) ? 1 : .32));
        inside.sort((a,b) => a[1] - b[1]);
        renderResults(summary,list,`${inside.length} facilit${inside.length === 1 ? 'y' : 'ies'} in range`,
            inside.map(([site,meters]) => [site.id,site.name,`${Math.round(meters)} m away`]));
    }
    const move = ({latlng}) => {
        center.setLatLng(latlng);
        centerControl.value = 'custom';
        update();
    };
    listen(centerControl,'change',() => {
        if (centerControl.value === 'custom') return;
        center.setLatLng(landmarks[Number(centerControl.value)].coordinates);
        update();
        fit(circle.getBounds());
    });
    listen(control('distance'),'input',update);
    listen(list,'click',event => {
        const button = event.target.closest('[data-leaflet-item]');
        if (button) points[Number(button.dataset.leafletItem)].openPopup();
    });
    center.on('drag',() => circle.setLatLng(center.getLatLng()));
    center.on('dragend',() => move({latlng:center.getLatLng()}));
    map.on('click',move);
    centerControl.value = '0';
    update();
    return {reset:() => fit(circle.getBounds()),dispose:() => map.off('click',move)};
}

function center({L,map,layer,control,listen,readout}) {
    const place = () => landmarks[Number(control('landmark').value)];
    const zoom = control('zoom');
    const marker = L.marker(place().coordinates,{
        icon:L.divIcon({className:'ah-leaflet-marker',iconSize:[20,20]})
    }).addTo(layer);
    function view() {
        const {name,coordinates} = place();
        marker.setLatLng(coordinates).bindPopup(popup(name,'Selected map center'));
        map.setView(coordinates,Number(zoom.value),{animate:false});
    }
    const updateZoom = () => {
        const value = map.getZoom();
        zoom.value = value;
        readout('zoom').textContent = value;
    };
    listen(control('landmark'),'change',view);
    listen(zoom,'input',view);
    map.on('zoomend',updateZoom);
    view();
    updateZoom();
    return {reset:view,dispose:() => map.off('zoomend',updateZoom)};
}

function bounds({L,layer,control,action,listen,fit}) {
    const area = () => boundsExamples[Number(control('area').value)];
    const rectangle = L.rectangle(area()[1],{
        color:'var(--ah-brand-strong)',fillColor:'var(--ah-brand)',fillOpacity:.2,weight:2
    }).addTo(layer);
    function update() {
        const [name,coordinates] = area();
        rectangle.setBounds(coordinates).bindTooltip(name);
        fit(coordinates);
    }
    listen(control('area'),'change',update);
    listen(action('fit'),'click',update);
    return {reset:update};
}

const modes = {markers,clusters,heatmap,geojson,routes,radius,center,bounds};

function setup(gallery,L) {
    const element = $('[data-leaflet-map]',gallery);
    const map = L.map(element,{
        scrollWheelZoom:false, zoomSnap:.25, zoomDelta:.75, zoomAnimation:false,
        minZoom:mapZoom.min, maxZoom:mapZoom.max, worldCopyJump:true
    });
    const fit = (area = cairoBounds) => map.fitBounds(area,{padding:[24,24],animate:false,maxZoom:17});
    const resetView = () => fit();
    fit();
    L.control.scale({imperial:false,maxWidth:90}).addTo(map);
    map.createPane('visitorDensity').style.zIndex = 450;
    addCairoBasemap(L,map).addTo(map);
    bindMapLocation(L,map,$('[data-leaflet-action="locate"]',gallery),$('[data-leaflet-location-status]',gallery));
    const layer = L.layerGroup().addTo(map);
    const position = $('[data-leaflet-position]',gallery);
    const picker = $('[data-leaflet-setting="example"]',gallery);
    const updatePosition = () => {
        const {lat,lng} = map.getCenter();
        position.textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)} · Zoom ${map.getZoom()}`;
    };
    map.on('moveend zoomend',updatePosition);
    let activeKey;
    let controller;
    let configuration;

    function show() {
        const requested = location.hash.slice(1);
        const key = byKey.has(requested) ? requested : 'markers';
        if (key === activeKey) return;
        controller?.abort();
        configuration?.dispose?.();
        map.closePopup();
        layer.clearLayers();
        fit();
        activeKey = key;
        controller = new AbortController();
        const [,title,,description] = byKey.get(key);
        picker.value = key;
        $('[data-leaflet-title]',gallery).textContent = title;
        $('[data-leaflet-description]',gallery).textContent = description;
        element.setAttribute('aria-label',title + ' in ' + cairoName);
        for (const link of $$('[data-leaflet-example]',gallery)) {
            if (link.dataset.leafletExample === key) link.setAttribute('aria-current','true');
            else link.removeAttribute('aria-current');
        }
        for (const controls of $$('[data-leaflet-controls]',gallery)) controls.hidden = controls.dataset.leafletControls !== key;
        const pane = $(`[data-leaflet-controls="${key}"]`,gallery);
        configuration = modes[key]({
            L,map,layer,fit,
            listen:(target,event,callback) => target.addEventListener(event,callback,{signal:controller.signal}),
            control:name => $(`[data-leaflet-setting="${name}"]`,pane),
            readout:name => $(`[data-leaflet-value="${name}"]`,pane),
            action:name => $(`[data-leaflet-action="${name}"]`,pane),
            summary:$('[data-leaflet-summary]',pane),list:$('[data-leaflet-results]',pane)
        });
        if (key === 'bounds') configuration.reset();
        updatePosition();
    }

    picker.addEventListener('change',() => { location.hash = picker.value; });
    $('[data-leaflet-action="reset"]',gallery).addEventListener('click',() => {
        map.closePopup();
        (configuration?.reset || resetView)();
    });
    window.addEventListener('hashchange',show);
    new ResizeObserver(() => map.invalidateSize()).observe(element);
    show();
}

const gallery = $('[data-leaflet-gallery]');
if (gallery && window.L) setup(gallery,window.L);

export function bindMapLocation(L,map,button,status) {
    const pane = map.createPane('currentLocation');
    pane.style.zIndex = 605;
    const locationLayer = L.layerGroup().addTo(map);
    button.addEventListener('click',() => {
        button.disabled = true;
        status.textContent = 'Finding your location…';
        map.locate({setView:false,timeout:10000,maximumAge:30000});
    });
    map.on('locationfound',({latlng,accuracy}) => {
        const options = {pane:'currentLocation',color:'var(--ah-brand-strong)',fillColor:'var(--ah-brand)',weight:2};
        locationLayer.clearLayers();
        L.circle(latlng,{...options,radius:accuracy,fillOpacity:.13,interactive:false}).addTo(locationLayer);
        const point = L.circleMarker(latlng,{...options,radius:7,fillOpacity:1})
            .bindPopup('Your current location',{autoPan:false}).addTo(locationLayer);
        map.setView(latlng,Math.max(16,map.getZoom()),{animate:false});
        point.openPopup();
        status.textContent = 'Current location marked on the map.';
        button.disabled = false;
    });
    map.on('locationerror',event => {
        status.textContent = event.code === 1
            ? 'Location permission was denied. You can still explore Cairo.'
            : 'Your location is unavailable. You can still explore Cairo.';
        button.disabled = false;
    });
}

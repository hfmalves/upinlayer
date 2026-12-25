import { heatDataset, heatMetrics, heatStops, hotspots, mapViews } from '../data/heatmap.mjs';
import { cairoName } from '../data/cairo-map.mjs';
import { displayValue } from '../data/dashboard.mjs';
import { escape, icon, select } from './ui.mjs';

export function heatSiteList(sites, max = sites.length) {
    return `<ol class="ah-heatmap-sites">
  ${[...sites]
    .sort((a, b) => b.count - a.count)
    .slice(0, max)
    .map(
      (site, index) =>
        `<li><button type="button" class="btn btn-link" data-heatmap-site="${site.id}">
          <span class="ah-heatmap-site-index">${index + 1}</span><span>${escape(site.name)}</span>
          <strong>${displayValue(site.count)}</strong></button></li>`
    )
    .join('')}
</ol>`;
}

export function heatMap({ playground = false } = {}) {
    const sample = heatDataset('week','sessions');
    const gradient = heatStops.map(([stop,r,g,b]) => `rgb(${r} ${g} ${b}) ${stop * 100}%`).join(',');
    return `<div
  class="ah-heatmap${playground ? ' ah-heatmap-playground' : ''}"
  data-heatmap
  data-heatmap-mode="${playground ? 'playground' : 'dashboard'}"
>
  <div class="ah-heatmap-frame">
    ${
      playground
        ? `<fieldset class="ah-map-view"><legend>Map view</legend><div class="btn-group">
          ${Object.entries(mapViews)
            .map(
              ([key, [label]]) =>
                `<input class="btn-check" type="radio" name="map-view" id="map-view-${key}" value="${key}" data-map-view${key === 'density' ? ' checked' : ''}><label class="btn btn-outline-primary btn-sm" for="map-view-${key}">${label}</label>`
            )
            .join('')}
          </div></fieldset><p class="ah-map-view-description" data-map-view-description aria-live="polite">${mapViews.density[1]}</p>`
        : ''
    }
    <div
      class="ah-heatmap-map ah-cairo-map"
      data-heatmap-map
      role="region"
      aria-label="Visitor activity map of ${cairoName}"
      dir="ltr"
    ></div>
    <div class="ah-heatmap-caption">
      <div class="ah-heatmap-legend" data-density-legend aria-label="Density from lower to higher">
        <span>Lower density</span>
        <i aria-hidden="true" style="--heat-gradient:linear-gradient(to right,${gradient})"></i
        ><span>Higher density</span>
      </div>
      <small>Offline basemap from <a href="https://www.naturalearthdata.com/">Natural Earth</a></small>
    </div>
    <p class="ah-map-location-status" data-heatmap-location-status role="status"></p>
  </div>
  <div class="ah-heatmap-settings">
    <div class="ah-heatmap-heading">
      <div>
        <strong data-heatmap-total>${displayValue(sample.total)}</strong
        ><span data-heatmap-total-label>Sample sessions</span>
      </div>
      <div class="ah-actions">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-heatmap-locate>
          ${icon('geo-alt')} My location
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-heatmap-reset>
          ${icon('crosshair')} Reset
        </button>
      </div>
    </div>
    <div class="ah-heatmap-controls">
      ${select('Activity', 'activity', Object.values(heatMetrics), 'data-heatmap-metric')}
      ${playground ? select('Period', 'mapPeriod', ['Last 7 days', 'Last 30 days', 'Last 90 days'], 'data-heatmap-period') : ''}
      <label class="ah-field" data-density-control>
        <span>Radius <output data-heatmap-radius-label>38 px</output></span>
        <input class="form-range" type="range" min="16" max="65" value="38" data-heatmap-radius />
      </label>
      <label class="ah-field" data-density-control>
        <span>Intensity <output data-heatmap-intensity-label>85%</output></span>
        <input class="form-range" type="range" min="20" max="140" value="85" data-heatmap-intensity />
      </label>
      <fieldset class="ah-heatmap-layers">
        <legend>Layers</legend>
        ${playground ? '' : '<label class="form-check"><input class="form-check-input" type="checkbox" data-heatmap-toggle="heat" checked> Density</label>'}
        <label class="form-check"
          ><input class="form-check-input" type="checkbox" data-heatmap-toggle="labels" /> Sample place
          labels</label
        >
        ${playground ? '' : '<label class="form-check"><input class="form-check-input" type="checkbox" data-heatmap-toggle="markers"> Sample locations</label>'}
      </fieldset>
    </div>
    <div class="ah-heatmap-ranking">
      <h3>Top locations</h3>
      <div data-heatmap-sites>${heatSiteList(sample.sites, playground ? hotspots.length : 4)}</div>
    </div>
  </div>
</div>`;
}

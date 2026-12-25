import { tones } from '../data/dashboard.mjs';
import { $$ } from './dom.js';

export function chartColors(root = document.documentElement) {
    const css = getComputedStyle(root);
    const properties = {
        ...Object.fromEntries(Object.keys(tones).map(name => [name, '--dash-' + name])),
        surface:'--ah-surface', stroke:'--ah-stroke', muted:'--ah-muted', ink:'--ah-ink'
    };
    return {
        ...Object.fromEntries(Object.entries(properties).map(([name,property]) => [name,css.getPropertyValue(property).trim() || tones[name]])),
        comparison:document.documentElement.dataset.bsTheme === 'dark' ? '#aebbd0' : '#64758d',
        hero:'#f2f4f7'
    };
}

function useAsButton(control, label, activate = () => control.click()) {
    control.setAttribute('role','button');
    control.setAttribute('aria-label',label);
    control.tabIndex = 0;
    control.addEventListener('keydown',event => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        activate();
    });
}

function makeToolbarAccessible(element) {
    const toolbar = element.querySelector('.apexcharts-toolbar');
    if (!toolbar || toolbar.hasAttribute('aria-label')) return;
    toolbar.setAttribute('role','group');
    toolbar.setAttribute('aria-label','Chart controls');
    toolbar.querySelectorAll('[title]').forEach(control => useAsButton(control,control.title));
    const toggle = toolbar.querySelector('.apexcharts-menu-icon');
    const menu = toolbar.querySelector('.apexcharts-menu');
    if (!toggle || !menu) return;
    const update = () => {
        const expanded = menu.classList.contains('apexcharts-menu-open');
        toggle.setAttribute('aria-expanded',String(expanded));
        menu.inert = !expanded;
    };
    const observer = new MutationObserver(update);
    observer.observe(menu,{ attributes:true, attributeFilter:['class'] });
    toolbar.addEventListener('keydown',event => {
        if (event.key !== 'Escape' || menu.inert) return;
        event.preventDefault();
        toggle.click();
        toggle.focus();
    });
    update();
}

function makeChartAccessible(element) {
    makeToolbarAccessible(element);
    for (const item of element.querySelectorAll('.apexcharts-legend-series:not(.apexcharts-no-click)')) {
        const text = item.querySelector('.apexcharts-legend-text');
        if (!text) continue;
        const series = item.getAttribute('rel');
        item.setAttribute('aria-pressed',String(!item.classList.contains('apexcharts-inactive-legend')));
        if (!item.hasAttribute('role')) useAsButton(item,text.textContent,() => {
            element.dataset.focusedSeries = series;
            text.click();
        });
        if (element.dataset.focusedSeries === series) {
            delete element.dataset.focusedSeries;
            item.focus({preventScroll:true});
        }
    }
}

function themeOptions(element, options, colors) {
    const mode = document.documentElement.dataset.bsTheme === 'dark' ? 'dark' : 'light';
    const chart = options.chart || {};
    const compact = chart.sparkline?.enabled || ['donut','pie','radialBar'].includes(chart.type);
    const events = chart.events || {};
    return {
        ...options,
        theme:{ mode, ...options.theme },
        chart:{
            type:'line', width:'100%', height:'100%', parentHeightOffset:0,
            background:'transparent', foreColor:colors.muted, fontFamily:getComputedStyle(element).fontFamily,
            redrawOnWindowResize:true, redrawOnParentResize:true,
            animations:{enabled:false}, zoom:{enabled:false},
            ...chart,
            toolbar:{
                show:!compact, offsetX:0, offsetY:0,
                ...chart.toolbar,
                tools:{ download:true, selection:false, zoom:false, zoomin:false, zoomout:false, pan:false, reset:false,
                    ...chart.toolbar?.tools }
            },
            events:{
                ...events,
                mounted:(...args) => { makeChartAccessible(element); events.mounted?.(...args); },
                updated:(...args) => { makeChartAccessible(element); events.updated?.(...args); }
            }
        },
        grid:{ borderColor:colors.stroke, strokeDashArray:3, ...options.grid },
        dataLabels:{ enabled:false, ...options.dataLabels },
        legend:{
            horizontalAlign:'left', position:'bottom', fontSize:'12px', labels:{colors:colors.muted},
            itemMargin:{ horizontal:9, vertical:3 }, markers:{ size:5, strokeWidth:0, offsetX:-2 },
            ...options.legend
        },
        tooltip:{ theme:mode, intersect:false, ...options.tooltip }
    };
}

export function mountDashboardApex(root, ApexCharts, selector, getOptions) {
    if (!ApexCharts) return () => {};
    const slots = $$(selector,root);
    const charts = new Map();
    let frame = 0;

    return input => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            const colors = chartColors(root);
            for (const slot of slots) {
                if (slot.parentElement.hidden) continue;
                const settings = getOptions(slot,input,colors);
                if (!settings) continue;
                const options = themeOptions(slot,settings,colors);
                const current = charts.get(slot);
                if (!current) {
                    const chart = new ApexCharts(slot,options);
                    charts.set(slot,{ chart, pending:chart.render() });
                } else {
                    current.pending = current.pending.then(() => current.chart.updateOptions(options,false,false,false));
                }
            }
        });
    };
}

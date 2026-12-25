// Charts of the dashboards: <div data-dash-chart='{"kind": "donut", ...}'> (see app/Views/dashboard/cards/chart.php).
(() => {
    const slots = [...document.querySelectorAll('[data-dash-chart]')];
    if (!slots.length || !window.ApexCharts) return;
    let charts = [];

    function options(slot) {
        const data = JSON.parse(slot.dataset.dashChart);
        const css = getComputedStyle(slot);
        const color = name => css.getPropertyValue(name).trim();
        const tone = name => color(name === 'grey' ? '--ah-muted' : `--dash-${name}`) || '#64758d';
        const dark = document.documentElement.dataset.bsTheme === 'dark';
        const common = {
            chart: { background: 'transparent', fontFamily: css.fontFamily, toolbar: { show: false }, animations: { enabled: false } },
            theme: { mode: dark ? 'dark' : 'light' },
            dataLabels: { enabled: false },
            legend: { show: false },
        };
        if (data.kind === 'donut') {
            return {
                ...common,
                chart: { ...common.chart, type: 'donut', height: 190 },
                series: data.series[0].data,
                labels: data.labels,
                colors: data.tones.map(tone),
                stroke: { width: 3, colors: [color('--ah-surface')] },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '74%',
                            labels: {
                                show: true,
                                value: { fontSize: '26px', fontWeight: 700, color: color('--ah-ink'), offsetY: data.text ? 2 : -6 },
                                total: {
                                    show: true,
                                    showAlways: true,
                                    label: data.text,
                                    fontSize: '12px',
                                    color: color('--ah-muted'),
                                    formatter: () => String(data.total),
                                },
                            },
                        },
                    },
                },
            };
        }
        return {
            ...common,
            chart: { ...common.chart, type: 'bar', height: 250, stacked: data.series.length > 1 },
            series: data.series.map(({ name, data: values }) => ({ name, data: values })),
            colors: data.series.map(line => tone(line.tone)),
            legend: { show: data.series.length > 1, position: 'top', horizontalAlign: 'left', labels: { colors: color('--ah-muted') } },
            plotOptions: { bar: { borderRadius: 5, columnWidth: '52%', distributed: data.tones.length > 0 } },
            ...(data.tones.length ? { colors: data.tones.map(tone) } : {}),
            grid: { borderColor: color('--ah-stroke'), strokeDashArray: 4 },
            xaxis: {
                categories: data.labels,
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { hideOverlappingLabels: true, rotate: 0, style: { colors: color('--ah-muted') } },
            },
            yaxis: { forceNiceScale: true, labels: { formatter: value => String(Math.round(value)), style: { colors: color('--ah-muted') } } },
        };
    }

    function render() {
        charts.forEach(chart => chart.destroy());
        charts = slots.map(slot => {
            const chart = new ApexCharts(slot, options(slot));
            chart.render();
            return chart;
        });
    }
    render();
    // Colours come from the theme, so redraw when the theme or palette changes.
    new MutationObserver(render).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-bs-theme', 'data-palette', 'data-primary'],
    });
})();

(() => {
    const slots = [...document.querySelectorAll('[data-usage-chart]')];
    if (!slots.length || !window.ApexCharts) return;
    const tones = {
        ok: ['--ah-brand', '#315bc4'],
        near: ['--dash-orange', '#d9822b'],
        reached: ['--bs-danger', '#dc3545'],
    };
    let charts = [];
    const render = () => {
        charts.forEach(chart => chart.destroy());
        const css = getComputedStyle(document.documentElement);
        const color = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
        charts = slots.map(slot => {
            const chart = new ApexCharts(slot, {
                chart: {
                    type: 'radialBar',
                    height: 210,
                    background: 'transparent',
                    fontFamily: getComputedStyle(slot).fontFamily,
                    animations: { enabled: false },
                },
                series: [Math.min(Number(slot.dataset.percent), 100)],
                labels: [slot.dataset.label],
                colors: [color(...tones[slot.dataset.state])],
                stroke: { lineCap: 'round' },
                plotOptions: {
                    radialBar: {
                        startAngle: -122,
                        endAngle: 122,
                        hollow: { size: '68%' },
                        track: { background: color('--ah-stroke', '#dfe5ee'), strokeWidth: '95%' },
                        dataLabels: {
                            name: { fontSize: '13px', color: color('--ah-muted', '#64758d'), offsetY: 22 },
                            value: {
                                fontSize: '28px',
                                fontWeight: 700,
                                color: color('--ah-ink', '#1c2a44'),
                                offsetY: -15,
                                formatter: () => slot.dataset.display,
                            },
                        },
                    },
                },
            });
            chart.render();
            return chart;
        });
    };
    render();
    // Colours come from the theme, so redraw when the theme or palette changes.
    new MutationObserver(render).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-bs-theme', 'data-palette', 'data-primary'],
    });
})();

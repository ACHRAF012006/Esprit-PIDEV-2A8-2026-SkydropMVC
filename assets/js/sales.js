// S2 Mili. The controller supplies aggregated values, including zero-sale days.
(() => {
    const form = document.querySelector('#salesFilters');
    if (!form) return;
    const {from, to, product, minimum, period} = form.elements;
    const error = form.querySelector('[data-range-error]');
    const day = 86400000;
    form.addEventListener('submit', event => {
        const elapsed = to.valueAsNumber - from.valueAsNumber;
        error.textContent = '';
        if (!Number.isFinite(elapsed) || elapsed < 0 || elapsed >= 366 * day || to.value > to.max || from.value < '1000-01-01') {
            error.textContent = error.dataset.rangeError;
        } else if (product.selectedIndex < 0) {
            error.textContent = 'Choose a product from your shop.';
        } else if (minimum.value && !/^[0-9]{1,7}(\.[0-9]{1,3})?$/.test(minimum.value)) {
            error.textContent = minimum.dataset.amountError;
        }
        if (error.textContent) event.preventDefault();
    });
    [from, to].forEach(field => field.addEventListener('input', () => { period.value = ''; }));
    form.querySelectorAll('[data-days], [data-period]').forEach(button => button.addEventListener('click', () => {
        period.value = button.dataset.period || '';
        to.value = to.max;
        if (period.value) from.value = button.dataset.start;
        else from.valueAsNumber = to.valueAsNumber - (Number(button.dataset.days) - 1) * day;
        form.requestSubmit();
    }));

    const data = JSON.parse(document.querySelector('[data-sales]').dataset.sales);
    const dates = Object.keys(data.daily);
    const daily = Object.values(data.daily);
    function plot(canvas, control, trend) {
        let chart;
        function render() {
            const key = control.value;
            const labels = trend ? dates : key === 'hours'
                ? data.hours.map((_, i) => String(i).padStart(2, '0') + ':00')
                : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
            const values = trend ? daily.map(row => row[key]) : data[key];
            const color = getComputedStyle(canvas).getPropertyValue('--ds-muted').trim();
            const grid = getComputedStyle(canvas).getPropertyValue('--ds-border').trim();
            const amount = key === 'revenue';
            if (chart) chart.destroy();
            chart = new Chart(canvas, {
                type: 'bar',
                data: {labels, datasets: [{
                    label: trend ? control.selectedOptions[0].text : 'Orders',
                    data: values, backgroundColor: trend ? '#0b9988' : '#6289d0',
                    borderRadius: 4, maxBarThickness: 38
                }]},
                options: {
                    responsive: true, maintainAspectRatio: false, animation: false,
                    interaction: {mode: 'index', intersect: false},
                    plugins: {legend: {display: false}, tooltip: {callbacks: {
                        label: ctx => amount ? ctx.parsed.y.toFixed(3) + ' TND' : ctx.parsed.y + ' ' + ctx.dataset.label.toLowerCase()
                    }}},
                    scales: {
                        x: {ticks: {color, maxTicksLimit: 6, maxRotation: 0}, grid: {display: false}},
                        y: {beginAtZero: true, suggestedMax: 1, ticks: {color, precision: amount ? 3 : 0}, grid: {color: grid}}
                    }
                }
            });
        }
        control.addEventListener('change', render);
        new MutationObserver(render).observe(document.documentElement, {attributes: true, attributeFilter: ['data-theme']});
        render();
    }
    plot(document.querySelector('#salesTrend'), document.querySelector('#salesMetric'), true);
    plot(document.querySelector('#salesPeak'), document.querySelector('#salesInterval'), false);
})();

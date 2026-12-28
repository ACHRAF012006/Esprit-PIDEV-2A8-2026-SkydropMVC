// S2 Mili. Build QR codes locally so shop links never go to another service.
(() => {
    const recommendation = document.querySelector('[data-suggested-plan]');
    if (recommendation) recommendation.addEventListener('click', () => {
        const plan = document.querySelector('#plan_id');
        plan.value = recommendation.dataset.suggestedPlan;
        plan.dispatchEvent(new Event('change', {bubbles: true}));
        plan.focus();
    });

    const qrDialog = document.querySelector('#shopQr');
    document.querySelectorAll('.shop-dialog [data-close]').forEach(button => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
    document.querySelectorAll('[data-shop-qr]').forEach(button => {
        button.addEventListener('click', () => {
            const url = new URL(button.dataset.shopQr, location.origin);
            const qr = qrcode(0, 'M');
            qr.addData(url.href);
            qr.make();
            const canvas = qrDialog.querySelector('canvas');
            const size = qr.getModuleCount();
            // Four clear modules on all sides, with integer pixels for printing.
            const scale = 12;
            canvas.width = canvas.height = (size + 8) * scale;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#03213d';
            for (let y = 0; y < size; y++) {
                for (let x = 0; x < size; x++) {
                    if (qr.isDark(y, x)) ctx.fillRect((x + 4) * scale, (y + 4) * scale, scale, scale);
                }
            }
            qrDialog.querySelector('h2').textContent = button.dataset.name;
            qrDialog.querySelector('[data-local]').hidden = !['127.0.0.1', 'localhost', '[::1]'].includes(url.hostname);
            const link = qrDialog.querySelector('[data-shop-link]');
            link.href = link.textContent = url.href;
            const download = qrDialog.querySelector('[download]');
            download.href = canvas.toDataURL();
            download.download = 'skydrop-shop-' + url.searchParams.get('id') + '.png';
            qrDialog.showModal();
        });
    });

    const compare = document.querySelector('#compareShops');
    if (!compare) return;
    const boxes = [...document.querySelectorAll('[data-compare]')];
    const selected = () => boxes.filter(box => box.checked);
    function update() {
        const count = selected().length;
        boxes.forEach(box => { box.disabled = !box.checked && count >= 3; });
        compare.disabled = count < 2;
        compare.textContent = 'Compare (' + count + '/3)';
        compare.classList.toggle('compare-ready', count >= 2);
    }
    boxes.forEach(box => box.addEventListener('change', update));
    window.addEventListener('pageshow', update);
    compare.addEventListener('click', () => {
        const grid = document.querySelector('#comparisonGrid');
        grid.replaceChildren(...selected().map(box =>
            box.closest('.shop-card').querySelector('template').content.cloneNode(true)));
        document.querySelector('#comparison').showModal();
    });
})();

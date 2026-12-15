/*
 * S1 - Coupon form (views/admin/coupon-form.php): the value field follows the chosen coupon type.
 *   percentage     -> value required, 1 to 100, unit "%"
 *   fixed amount   -> value required, more than 0, unit "TND"
 *   free delivery  -> no value: the field is hidden and emptied (the server ignores it too)
 * The rules are data- attributes read by forms.js, so the messages are the same as the server's.
 */
(function () {
    'use strict';

    function update(select) {
        var box = document.querySelector('[data-coupon-value]');
        if (!box) { return; }
        var input = box.querySelector('input');
        var unit = box.querySelector('[data-coupon-unit]');
        var option = select.options[select.selectedIndex];
        var kind = option ? option.getAttribute('data-kind') : '';

        delete input.dataset.max;
        input.dataset.min = '0.001';
        if (kind === 'free_delivery') {
            box.hidden = true;
            input.value = '';
            input.disabled = true;
            delete input.dataset.required;
            return;
        }
        box.hidden = false;
        input.disabled = false;
        if (kind === 'percent') {
            input.dataset.required = '';
            input.dataset.min = '1';
            input.dataset.max = '100';
            unit.textContent = '(%)';
        } else if (kind === 'fixed') {
            input.dataset.required = '';
            unit.textContent = '(TND)';
        } else {
            delete input.dataset.required;
            unit.textContent = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var select = document.querySelector('[data-coupon-type]');
        if (!select) { return; }
        update(select);
        select.addEventListener('change', function () { update(select); });
    });
}());

document.addEventListener('DOMContentLoaded', function () {
    const generator = document.getElementById('coupon-draft');
    if (!generator) return;
    const form = document.querySelector('[data-coupon-type]').form;
    const status = generator.querySelector('[role="status"]');
    const download = generator.querySelector('a');
    const button = generator.querySelector('button');

    generator.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (button.disabled) return;
        const body = new FormData(generator);
        button.disabled = true;
        form.inert = true;
        download.hidden = true;
        status.textContent = 'Generating coupon…';
        try {
            const response = await fetch(generator.action, {method: 'POST', body});
            const draft = await response.json();
            if (!response.ok) {
                status.textContent = draft.error || 'Generation failed. Try again.';
                return;
            }
            const select = form.elements.type_id;
            if (!Array.from(select.options).some(option => option.value === String(draft.type_id))) {
                status.textContent = 'Coupon types changed. Reload the page.';
                return;
            }
            for (const key of ['type_id', 'code', 'value', 'min_order', 'starts_at', 'ends_at', 'max_uses', 'per_user_limit']) {
                form.elements[key].value = draft[key] ?? '';
            }
            select.dispatchEvent(new Event('change', {bubbles: true}));
            download.href = 'data:application/json;charset=utf-8,' + encodeURIComponent(JSON.stringify(draft, null, 2));
            download.hidden = false;
            status.textContent = 'Review the terms below, then click Add the coupon to save.';
        } catch {
            status.textContent = 'Could not load a draft. Refresh the page or enter the coupon manually.';
        } finally {
            button.disabled = false;
            form.inert = false;
        }
    });
});

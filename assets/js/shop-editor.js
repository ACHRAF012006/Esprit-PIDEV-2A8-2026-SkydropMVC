// My shop. The persisted storefront and the separate renewal form always show the saved plan.
(() => {
    const form = document.querySelector('[data-shop-hours]');
    const preview = form.querySelector('.shop-preview');
    const plan = form.elements.plan_id;
    const choices = document.querySelectorAll('[data-plan-choice]');
    const current = document.querySelector('.shop-plan.is-current [data-plan-choice]');
    const note = document.querySelector('.shop-choice-note');

    function showPlan() {
        const name = plan.selectedOptions[0]?.dataset.name;
        choices.forEach(button => {
            const selected = button.dataset.planChoice === plan.value;
            button.setAttribute('aria-pressed', String(selected));
            button.querySelector('span').textContent = (selected ? 'Selected · ' : 'Select ') + button.dataset.name;
        });
        const tier = preview.querySelector('.shop-tier');
        tier.dataset.tier = name || '';
        tier.querySelector('span').textContent = name || 'Choose a plan';
        note.textContent = name && plan.value !== current?.dataset.planChoice
            ? name + ' selected. Save your shop to apply this plan.' : '';
    }

    choices.forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => {
            plan.value = button.dataset.planChoice;
            plan.dispatchEvent(new Event('change', {bubbles: true}));
        });
    });
    plan.addEventListener('change', showPlan);
    showPlan();

    const logo = preview.querySelector('[data-preview-logo]');
    const cover = preview.querySelector('[data-preview-cover]');
    const remove = form.elements.remove_cover;
    const day = preview.querySelector('[data-preview-day]');
    const row = form.querySelector('[data-hours-day="' + day.dataset.previewDay + '"]');

    function showDetails() {
        const name = form.elements.namedItem('name').value.trim() || 'Your shop';
        preview.querySelector('[data-preview-name]').textContent = name;
        if (!logo.querySelector('img')) logo.textContent = name.charAt(0).toUpperCase();
        preview.querySelector('[data-preview-address]').textContent = form.elements.address.value.trim() || 'Shop address';
        const opens = row.querySelector('[data-hours-opens]').value;
        const closes = row.querySelector('[data-hours-closes]').value;
        if (!row.querySelector('[data-hours-open]').checked) day.textContent = 'Closed today';
        else day.textContent = opens && closes && opens < closes ? 'Today ' + opens + ' to ' + closes : 'Check today’s hours';
    }
    form.addEventListener('input', showDetails);
    form.addEventListener('change', showDetails);
    form.addEventListener('click', event => {
        if (event.target.closest('[data-copy-hours]')) showDetails();
    });

    // Data URLs work within the site's image policy. Ignore reads from a previous file selection.
    function showImage(input, target) {
        const file = input.files[0];
        const fallback = target === cover && remove?.checked ? target.dataset.fallback : target.dataset.original;
        function draw(src) {
            target.replaceChildren();
            if (src) {
                const img = new Image();
                img.alt = '';
                img.onerror = () => {
                    if (file === input.files[0] && img.parentNode === target) draw(src === fallback ? '' : fallback);
                };
                img.src = src;
                target.append(img);
            }
            showDetails();
        }
        if (!file || file.size > Number(input.dataset.maxBytes) || !input.dataset.types.split(',').includes(file.type)) {
            draw(fallback);
            return;
        }
        const reader = new FileReader();
        reader.onload = () => { if (file === input.files[0]) draw(reader.result); };
        reader.onerror = () => { if (file === input.files[0]) draw(fallback); };
        reader.readAsDataURL(file);
    }
    form.elements.logo.addEventListener('change', () => showImage(form.elements.logo, logo));
    form.elements.cover.addEventListener('change', () => {
        if (remove && form.elements.cover.files.length) remove.checked = false;
        showImage(form.elements.cover, cover);
    });
    remove?.addEventListener('change', () => {
        if (remove.checked) form.elements.cover.value = '';
        form.elements.cover.dispatchEvent(new Event('change', {bubbles: true}));
    });
    showImage(form.elements.logo, logo);
    showImage(form.elements.cover, cover);
    preview.hidden = false;
})();

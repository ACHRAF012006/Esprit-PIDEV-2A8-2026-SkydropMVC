{
    const form = document.getElementById('payment');
    const card = document.getElementById('cardBox');
    const cash = document.getElementById('cashBox');
    const amount = document.getElementById('cashAmount');
    const exact = document.getElementById('exactCash');
    const info = document.getElementById('cashInfo');
    const subtotal = Number(form.dataset.subtotal);

    function updatePayment() {
        const method = form.elements.payment.value;
        const selected = method === 'now' || method === 'pickup';
        document.getElementById('placeOrder').disabled = !selected;
        document.getElementById('paymentHint').hidden = selected;
        card.hidden = card.disabled = method !== 'now';
        cash.hidden = cash.disabled = method !== 'pickup';
        amount.disabled = exact.checked;
        if (form.elements.coupon_code?.value.trim()) {
            info.textContent = 'The final amount will include your coupon discount.';
        } else if (exact.checked || !amount.value) {
            info.textContent = 'Amount due: ' + (subtotal / 1000).toFixed(3) + ' TND';
        } else {
            const change = Math.round(amount.valueAsNumber * 1000) - subtotal;
            info.textContent = (change < 0 ? 'Still needed: ' : 'Change: ') + (Math.abs(change) / 1000).toFixed(3) + ' TND';
        }
    }
    form.addEventListener('submit', function (event) {
        if (!form.elements.payment.value) {
            event.preventDefault();
            return;
        }
        if (card.disabled) return;

        const name = document.getElementById('cardName');
        const number = document.getElementById('cardNumber');
        const expiry = document.getElementById('cardExpiry');
        const brand = document.getElementById('testCard');

        name.setCustomValidity(name.value.trim() ? '' : 'Enter a name.');
        const digits = number.value.replaceAll(' ', '');
        brand.value = '';
        if (digits === '4242424242424242') brand.value = 'visa';
        if (digits === '5555555555554444') brand.value = 'mastercard';
        number.setCustomValidity(brand.value ? '' : 'Use one of the two test numbers shown.');

        const [month, year] = expiry.value.split('/');
        expiry.setCustomValidity('');
        if (expiry.validity.valid && new Date(2000 + Number(year), Number(month), 1) <= new Date()) {
            expiry.setCustomValidity('This card has expired.');
        }
        for (const field of card.querySelectorAll('input')) {
            if (!field.reportValidity()) {
                event.preventDefault();
                return;
            }
        }
    });
    form.addEventListener('input', updatePayment);
    window.addEventListener('pageshow', updatePayment);
    updatePayment();
}

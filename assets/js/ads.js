/*
 * S5 Karim - Ad form (views/owner/ad-form.php), loaded after forms.js.
 * 1. Preview: last day (first day + duration - 1) and price (duration x the price per day of the chosen placement).
 *    Only a preview: OwnerAdController computes both again from the database.
 * 2. The rules that forms.js has no attribute for, with the same messages as the server:
 *    the first day is between today (data-today, the server's date) and data-last-start,
 *    and the image is a JPG, PNG or WEBP file of at most data-max-image bytes.
 */
(function () {
    'use strict';

    var DAY = 86400000;
    var TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** "2026-12-01" -> milliseconds (UTC, so that summer time never changes the number of days), or NaN. */
    function parse(text) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text || '');
        return m ? Date.UTC(+m[1], +m[2] - 1, +m[3]) : NaN;
    }

    /** Milliseconds (UTC) -> "2026-12-01". */
    function format(ms) {
        return new Date(ms).toISOString().slice(0, 10);
    }

    function preview(form) {
        var select = form.querySelector('#placement_id');
        var option = select.options[select.selectedIndex];
        var price = option ? parseFloat(option.getAttribute('data-price')) : NaN;
        var days = parseInt(form.querySelector('#duration_days').value, 10);
        var start = parse(form.querySelector('#starts_at').value);
        var out = form.querySelector('#adPricePreview');
        if (isNaN(price) || isNaN(days)) {
            out.textContent = 'Choose a placement and a duration to see the price.';
            return;
        }
        var text = days + ' days x ' + price.toFixed(3) + ' TND = ' + (days * price).toFixed(3) + ' TND';
        if (!isNaN(start)) {
            text += ', from ' + format(start) + ' to ' + format(start + (days - 1) * DAY);
        }
        out.textContent = text;
    }

    /** The message of the rule broken by a field, or ''. */
    function rule(field, form) {
        if (field.id === 'starts_at') {
            var value = field.value.trim();
            if (value !== '' && value < form.dataset.today) {
                return 'The start must be today or later.';
            }
            if (value !== '' && value > form.dataset.lastStart) {
                return 'The start must be within the next ' + form.dataset.maxStartDays + ' days.';
            }
        }
        if (field.id === 'image' && field.files && field.files.length === 1) {
            var file = field.files[0];
            if (file.size > +form.dataset.maxImage) {
                return 'The image must be 2 MB or less.';
            }
            if (TYPES.indexOf(file.type) === -1) {
                return 'Choose a JPG, PNG or WEBP image.';
            }
        }
        return '';
    }

    /** Same look and place as the messages of forms.js. */
    function show(field, message) {
        var id = field.id + '-ads-error';
        var box = document.getElementById(id);
        if (!message) {
            if (box) {
                box.remove();
                field.removeAttribute('aria-invalid');
            }
            return;
        }
        if (!box) {
            box = document.createElement('p');
            box.className = 'ds-field-error';
            box.id = id;
            box.setAttribute('role', 'alert');
            field.parentNode.insertBefore(box, field.nextSibling);
        }
        box.textContent = message;
        field.setAttribute('aria-invalid', 'true');
        var server = field.parentNode.querySelector('.text-red-500');
        if (server) { server.hidden = true; }
    }

    /** Checks the first day and the image; returns the first wrong field. A field forms.js already marks keeps its message. */
    function checkAll(form) {
        var first = null;
        ['starts_at', 'image'].forEach(function (id) {
            var field = form.querySelector('#' + id);
            if (document.getElementById(id + '-client-error')) {
                show(field, '');
                field.setAttribute('aria-invalid', 'true'); // still wrong: forms.js shows its own message
                return;
            }
            var message = rule(field, form);
            show(field, message);
            if (message && !first) { first = field; }
        });
        return first;
    }

    function enhance(form) {
        var tried = false;
        preview(form);
        form.addEventListener('input', function () { preview(form); if (tried) { checkAll(form); } });
        form.addEventListener('change', function () { preview(form); if (tried) { checkAll(form); } });
        // forms.js runs first: when it finds an error it stops the event, so this only runs on an otherwise valid form.
        form.addEventListener('submit', function (event) {
            tried = true;
            var first = checkAll(form);
            if (first) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); } else { fn(); }
    }

    ready(function () {
        document.querySelectorAll('form[data-ad-form]').forEach(enhance);
    });
})();

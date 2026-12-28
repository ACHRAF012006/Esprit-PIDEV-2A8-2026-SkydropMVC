/*
 * S2 Mili - Shops and plan tiers.
 * 1. Front shop page: draws the small Leaflet map in #shopMap from its data-lat / data-lng / data-name.
 *    When Leaflet (window.L) is not on the page, the text and the OpenStreetMap link inside #shopMap stay.
 * 2. Front shop list, "Shops near me" (button[data-near-me]): asks the browser for the customer's position and sends
 *    it in the search form (lat, lng). The server checks it again and computes the distances (ShopController::index).
 * 3. Owner shop form, hours of the week (fieldset[data-hours-table]): the times of a day that is not ticked are
 *    disabled, "Use Monday's hours" copies Monday to every ticked day, and each ticked day needs both times with the
 *    closing after the opening; at least one day is ticked. Messages and pattern come from OwnerShopController
 *    through data- attributes, so PHP and JavaScript say the same thing.
<<<<<<< HEAD
 * 4. Owner shop form, logo (input[data-shop-logo]): 2 MB or less and a JPG / PNG / WEBP type, with the messages
=======
 * 4. Owner shop form, logo and cover (input[data-shop-image]): 2 MB or less and a JPG / PNG / WEBP type, with the messages
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
 *    and limits written by the view from OwnerShopController (data-max-bytes, data-types, data-*-message).
 *    forms.js checks "required". The server reads the real type from the file content again.
 */
(function () {
    'use strict';

    function drawMap() {
        var box = document.getElementById('shopMap');
        if (!box || typeof window.L === 'undefined') { return; }
        var lat = parseFloat(box.dataset.lat);
        var lng = parseFloat(box.dataset.lng);
        if (isNaN(lat) || isNaN(lng)) { return; }
        box.innerHTML = '';
        var map = window.L.map(box, { scrollWheelZoom: false }).setView([lat, lng], 16);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
<<<<<<< HEAD
        window.L.marker([lat, lng]).addTo(map).bindPopup(box.dataset.name || '');
=======
        var pin = window.L.divIcon({
            className: 'shop-map-pin',
            html: '<i class="bi bi-geo-alt-fill" aria-hidden="true"></i>',
            iconSize: [32, 32], iconAnchor: [16, 32], popupAnchor: [0, -32]
        });
        var label = document.createElement('span');
        label.textContent = box.dataset.name || '';
        window.L.marker([lat, lng], {icon: pin, title: label.textContent}).addTo(map).bindPopup(label);
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    }

    /** Shows (or removes, when message is '') a message box with the shared look of forms.js, after `anchor`. */
    function message(id, anchor, text) {
        var box = document.getElementById(id);
        if (!text) {
            if (box) { box.remove(); }
            return;
        }
        if (!box) {
            box = document.createElement('p');
            box.className = 'ds-field-error';
            box.id = id;
            box.setAttribute('role', 'alert');
            anchor.parentNode.insertBefore(box, anchor.nextSibling);
        }
        box.textContent = text;
    }

    // ---------------------------------------------------------------------------------------------
    // 2. Shops near me
    // ---------------------------------------------------------------------------------------------

    function nearMe(button) {
        var form = document.getElementById(button.dataset.form);
        var status = document.getElementById(button.dataset.status);
        if (!form || !status || !navigator.geolocation) { return; }
        button.hidden = false; // the button is hidden until JavaScript knows the browser can give a position
        var label = button.textContent;
        button.addEventListener('click', function () {
            button.disabled = true;
            button.textContent = 'Finding your position…';
            status.textContent = '';
            navigator.geolocation.getCurrentPosition(function (position) {
                form.querySelector('[name="lat"]').value = position.coords.latitude.toFixed(6);
                form.querySelector('[name="lng"]').value = position.coords.longitude.toFixed(6);
                form.submit();
            }, function () {
                button.disabled = false;
                button.textContent = label;
                status.textContent = button.dataset.deniedMessage;
            }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
        });
    }

    // ---------------------------------------------------------------------------------------------
    // 3. Hours of the week
    // ---------------------------------------------------------------------------------------------

    function rowsOf(table) {
        return Array.prototype.map.call(table.querySelectorAll('[data-hours-day]'), function (row) {
            return {
                row: row,
                day: row.dataset.hoursDay,
                open: row.querySelector('[data-hours-open]'),
                opens: row.querySelector('[data-hours-opens]'),
                closes: row.querySelector('[data-hours-closes]')
            };
        });
    }

    /** '' when the day is fine (or closed), otherwise the message, as OwnerShopController::checkHours(). */
    function dayError(table, r) {
        if (!r.open.checked) { return ''; }
        var opens = r.opens.value.trim();
        var closes = r.closes.value.trim();
        if (opens === '' || closes === '') { return table.dataset.requiredMessage; }
        var pattern = new RegExp(table.dataset.timePattern);
        if (!pattern.test(opens) || !pattern.test(closes)) { return table.dataset.timeMessage; }
        return closes.slice(0, 5) > opens.slice(0, 5) ? '' : table.dataset.hoursMessage;
    }

    /** Shows every message of the table; true when it is valid. */
    function showHours(table) {
        var rows = rowsOf(table);
        var valid = true;
        var anyOpen = false;
        rows.forEach(function (r) {
            var text = dayError(table, r);
            anyOpen = anyOpen || r.open.checked;
            [r.opens, r.closes].forEach(function (input) {
                input.classList.toggle('is-invalid', text !== '');
                if (text) { input.setAttribute('aria-invalid', 'true'); } else { input.removeAttribute('aria-invalid'); }
            });
            message('hours_' + r.day + '-hours-error', r.row.lastElementChild, text);
            var server = document.getElementById('hours_' + r.day + '-error');
            if (server) { server.hidden = true; }
            valid = valid && text === '';
        });
        var list = table.querySelector('[data-hours-day]').parentNode;
        message('hours-days-error', list, anyOpen ? '' : table.dataset.noDayMessage);
        var serverDays = document.getElementById('hours-error');
        if (serverDays) { serverDays.hidden = true; }
        return valid && anyOpen;
    }

    function hoursTable(table) {
        var tried = false;
        var rows = rowsOf(table);
        // A day that is not ticked is closed: its times are disabled (and so not sent).
        rows.forEach(function (r) {
            r.open.addEventListener('change', function () {
                r.opens.disabled = !r.open.checked;
                r.closes.disabled = !r.open.checked;
                if (r.open.checked && r.opens.value === '' && r.closes.value === '') {
                    r.opens.value = rows[0].opens.value;
                    r.closes.value = rows[0].closes.value;
                }
                if (tried) { showHours(table); }
            });
        });
        var copy = table.querySelector('[data-copy-hours]');
        if (copy) {
            copy.addEventListener('click', function () {
                rows.forEach(function (r) {
                    if (r.open.checked && r !== rows[0]) {
                        r.opens.value = rows[0].opens.value;
                        r.closes.value = rows[0].closes.value;
                    }
                });
                if (tried) { showHours(table); }
            });
        }
        // Capture phase: runs before forms.js, which may stop the event when another field is wrong.
        document.addEventListener('submit', function (event) {
            if (event.target !== table.form) { return; }
            tried = true;
            if (!showHours(table)) { event.preventDefault(); }
        }, true);
        table.addEventListener('input', function () { if (tried) { showHours(table); } });
    }

    // ---------------------------------------------------------------------------------------------
<<<<<<< HEAD
    // 4. Logo
    // ---------------------------------------------------------------------------------------------

    /** '' when the chosen logo is fine (or no file is chosen: forms.js handles "required"), otherwise the message. */
    function logoError(input) {
=======
    // 4. Logo and cover
    // ---------------------------------------------------------------------------------------------

    /** '' when the chosen image is fine (or no file is chosen: forms.js handles "required"), otherwise the message. */
    function imageError(input) {
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
        var file = input.files && input.files[0];
        if (!file) { return ''; }
        if (file.size > parseInt(input.dataset.maxBytes, 10)) { return input.dataset.sizeMessage; }
        return input.dataset.types.split(',').indexOf(file.type) === -1 ? input.dataset.typeMessage : '';
    }

<<<<<<< HEAD
    function showLogo(input, text) {
        message('logo-file-error', input, text);
        var server = document.getElementById('logo-error');
        if (server && text) { server.hidden = true; }
    }

    function logoRule(input) {
        // Capture phase, like the hours rule: runs before forms.js.
        document.addEventListener('submit', function (event) {
            if (event.target !== input.form) { return; }
            var text = logoError(input);
            showLogo(input, text);
            if (text) { event.preventDefault(); }
        }, true);
        input.addEventListener('change', function () { showLogo(input, logoError(input)); });
=======
    function showImageError(input, text) {
        message(input.id + '-file-error', input, text);
        var server = document.getElementById(input.id + '-error');
        if (server && text) { server.hidden = true; }
    }

    function imageRule(input) {
        // Capture phase, like the hours rule: runs before forms.js.
        document.addEventListener('submit', function (event) {
            if (event.target !== input.form) { return; }
            var text = imageError(input);
            showImageError(input, text);
            if (text) { event.preventDefault(); }
        }, true);
        input.addEventListener('change', function () { showImageError(input, imageError(input)); });
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    }

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); } else { fn(); }
    }

    ready(function () {
        drawMap();
        document.querySelectorAll('button[data-near-me]').forEach(nearMe);
        document.querySelectorAll('fieldset[data-hours-table]').forEach(hoursTable);
<<<<<<< HEAD
        document.querySelectorAll('input[data-shop-logo]').forEach(logoRule);
=======
        document.querySelectorAll('input[data-shop-image]').forEach(imageRule);
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    });
})();

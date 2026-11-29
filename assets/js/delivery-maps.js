/*
 * S6 Hedi - the maps of the delivery part (Leaflet, OpenStreetMap tiles). The positions are a simulation.
 *
 * <div data-map-picker data-lat-input="base_lat" data-lng-input="base_lng"></div>
 *   A click on the map moves the marker and writes the position into the two fields (ids base_lat, base_lng).
 *   Typing in the fields moves the marker. Without Leaflet the map stays hidden and the two fields still work.
 */
(function () {
    'use strict';

    var TUNIS = [36.8065, 10.1815];

    function number(input) {
        var n = parseFloat(input.value);
        return isNaN(n) ? null : n;
    }

    function picker(box) {
        var latInput = document.getElementById(box.dataset.latInput);
        var lngInput = document.getElementById(box.dataset.lngInput);
        if (!latInput || !lngInput) { return; }

        var start = number(latInput) !== null && number(lngInput) !== null ? [number(latInput), number(lngInput)] : TUNIS;
        box.hidden = false;
        var map = window.L.map(box).setView(start, 12);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        // A circle marker is drawn by Leaflet itself (no image file needed).
        var marker = window.L.circleMarker(start, { radius: 9, weight: 3 }).addTo(map);
        // The page layout can still change size after the map is created: redraw the map when its box changes.
        if (window.ResizeObserver) {
            new ResizeObserver(function () { map.invalidateSize(); map.panTo(marker.getLatLng()); }).observe(box);
        }

        map.on('click', function (event) {
            marker.setLatLng(event.latlng);
            latInput.value = event.latlng.lat.toFixed(6);
            lngInput.value = event.latlng.lng.toFixed(6);
            // Tell forms.js that the values changed (the error under a field disappears).
            latInput.dispatchEvent(new Event('change', { bubbles: true }));
            lngInput.dispatchEvent(new Event('change', { bubbles: true }));
        });

        function fromFields() {
            var lat = number(latInput);
            var lng = number(lngInput);
            if (lat !== null && lng !== null && Math.abs(lat) <= 90 && Math.abs(lng) <= 180) {
                marker.setLatLng([lat, lng]);
                map.panTo([lat, lng]);
            }
        }
        latInput.addEventListener('input', fromFields);
        lngInput.addEventListener('input', fromFields);
    }

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); } else { fn(); }
    }

    ready(function () {
        var boxes = document.querySelectorAll('[data-map-picker]');
        if (!window.L) {
            // Leaflet is not loaded: keep only the two fields.
            boxes.forEach(function (box) { box.hidden = true; });
            return;
        }
        boxes.forEach(picker);
    });
})();
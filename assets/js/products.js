/**
 * S3 Islem - Products (front office). No inline script anywhere (Content-Security-Policy): everything is here.
 *  - [data-autosubmit]: the field sends its form as soon as it changes ("Sort by", the category choices).
 *  - [data-gallery]: a thumbnail shows its photo in the big picture box of the product page.
 *  - [data-scroll-row]: the arrows of a row of suggested products scroll it by one screen; they hide at the ends.
 * Without JavaScript the buttons still work, the first photo is shown and the rows scroll with the mouse or the finger.
 */
(function () {
    'use strict';

    document.addEventListener('change', function (event) {
        var field = event.target.closest('[data-autosubmit]');
        if (field && field.form) {
            if (typeof field.form.requestSubmit === 'function') {
                field.form.requestSubmit();
            } else {
                field.form.submit();
            }
        }
    });

    document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
        var main = gallery.querySelector('[data-gallery-main]');
        var thumbs = gallery.querySelectorAll('[data-gallery-src]');
        thumbs.forEach(function (thumb) {
            var show = function () {
                main.src = thumb.dataset.gallerySrc;
                thumbs.forEach(function (other) {
                    other.classList.toggle('is-active', other === thumb);
                    other.setAttribute('aria-pressed', other === thumb ? 'true' : 'false');
                });
            };
            thumb.addEventListener('click', show);
            thumb.addEventListener('mouseenter', show); // like a shop page: hovering a thumbnail shows it
        });
    });

    document.querySelectorAll('[data-scroll-row]').forEach(function (row) {
        var track = row.querySelector('.pr-row-track');
        var prev = row.querySelector('.pr-row-prev');
        var next = row.querySelector('.pr-row-next');
        var update = function () {
            prev.hidden = track.scrollLeft <= 4;
            next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        };
        row.querySelectorAll('[data-scroll-by]').forEach(function (button) {
            button.addEventListener('click', function () {
                track.scrollBy({ left: Number(button.dataset.scrollBy) * track.clientWidth * 0.9, behavior: 'smooth' });
            });
        });
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });
}());

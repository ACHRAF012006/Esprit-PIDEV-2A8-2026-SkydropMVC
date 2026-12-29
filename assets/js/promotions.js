// Durations come from MySQL. The customer's time zone does not affect the clock.
const flashClocks = document.querySelectorAll('[data-countdown]');
const flashStart = Date.now();
function updateFlashClocks() {
    const elapsed = Math.floor((Date.now() - flashStart) / 1000);
    for (const clock of flashClocks) {
        const seconds = Number(clock.dataset.countdown) - elapsed;
        if (seconds <= 0) {
            location.reload();
            return;
        }
        const h = Math.floor(seconds / 3600);
        const m = Math.floor(seconds / 60) % 60;
        const s = seconds % 60;
        clock.textContent = [h, m, s].map(n => String(n).padStart(2, '0')).join(' : ');
    }
}
if (flashClocks.length) {
    updateFlashClocks();
    setInterval(updateFlashClocks, 1000);
}

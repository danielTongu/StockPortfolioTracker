/** Enable delegated click and keyboard navigation for watchlist cards. */
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('stocks-grid');
    if (grid) {
        // Delegate events so card actions keep working without per-card listeners.
        /** Navigate to the add form for an empty slot. */
        function openSlot(slot) {
            window.location.href = 'index.php?action=add&slot=' + encodeURIComponent(slot.dataset.slotId);
        }

        grid.addEventListener('click', function (event) {
            const slot = event.target.closest('#stocks-grid > li[data-slot-id]');
            if (slot) {
                const button = event.target.closest('button');
                if (button) {
                    if (button.classList.contains('replace-stock')) {
                        window.location.href = 'index.php?action=add&slot=' + encodeURIComponent(button.dataset.slot);
                    }
                } else if (!event.target.closest('.stock-card-link')) {
                    if (slot.hasAttribute('data-symbol')) {
                        const detailsLink = slot.querySelector('.stock-card-link');
                        if (detailsLink) {
                            window.location.href = detailsLink.href;
                        }
                    } else {
                        openSlot(slot);
                    }
                }
            }
        });

        grid.addEventListener('keydown', function (event) {
            const slot = event.target.closest('#stocks-grid > li[data-slot-id]');
            if (slot && event.target === slot) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openSlot(slot);
                }
            }
        });
    }
});

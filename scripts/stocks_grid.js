document.addEventListener('DOMContentLoaded', function () {
    var grid = document.getElementById('stocks-grid');
    if (!grid) return;

    function openSlot(slot) {
        if (slot.hasAttribute('data-symbol')) {
            var symbol = slot.getAttribute('data-symbol');
            window.location.href = 'index.php?action=view&symbol=' + encodeURIComponent(symbol) + '&timeFrame=5D';
        } else {
            window.location.href = 'index.php?action=add&slot=' + encodeURIComponent(slot.dataset.slotId);
        }
    }

    grid.addEventListener('click', function (event) {
        var slot = event.target.closest('#stocks-grid > li[data-slot-id]');
        if (!slot) return;

        var button = event.target.closest('button');
        if (button) {
            if (button.classList.contains('replace-stock')) {
                window.location.href = 'index.php?action=add&slot=' + encodeURIComponent(button.dataset.slot);
            } else if (button.classList.contains('remove-stock')) {
                window.location.href = 'index.php?action=remove&slot=' + encodeURIComponent(button.dataset.slot);
            }
            return;
        }

        // Filled cards use a native link covering the whole slot.
        if (slot.hasAttribute('data-symbol')) return;
        openSlot(slot);
    });

    grid.addEventListener('keydown', function (event) {
        var slot = event.target.closest('#stocks-grid > li[data-slot-id]');
        if (!slot || event.target !== slot) return;

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openSlot(slot);
        }
    });
});

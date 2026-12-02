<!DOCTYPE html>
<html lang='en'>
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body>
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main>
            <ul id='stocks-grid'>
                <?php foreach ($slots as $slot): ?>
                    <?php $stock = $slot['stock']; ?>
                    <li data-slot-id="<?php echo (int) $slot['id']; ?>"<?php if ($slot['filled']): ?>
                        data-symbol="<?php echo e($stock['symbol']); ?>"<?php else: ?>
                        role="button" tabindex="0" aria-label="Add a stock to slot <?php echo (int) $slot['id'] + 1; ?>"<?php endif; ?>>
                        <?php if ($slot['filled']): ?>
                            <a class="stock-card-link" href="index.php?action=view&amp;symbol=<?php echo e(rawurlencode($stock['symbol'])); ?>&amp;timeFrame=<?php echo e(APP_DEFAULT_TIME_FRAME); ?>"
                               aria-label="View details for <?php echo e($stock['symbol']); ?>">
                                <section class="stock-card">
                                    <p class="stock-symbol"><?php echo e($stock['symbol']); ?></p>
                                    <p class="stock-name"><?php echo e($stock['name']); ?></p>
                                    <span class="current-price"><?php echo number_format((float) $stock['price'], 2); ?></span>
                                    <span class="price-change <?php echo e($stock['changePercent'] > 0 ? 'positive' : ($stock['changePercent'] < 0 ? 'negative' : '')); ?>">
                                        <?php echo number_format((float) $stock['changePercent'], 2); ?>
                                    </span>
                                </section>
                            </a>
                            <button class="replace-stock" data-button-text="replace" data-slot="<?php echo (int) $slot['id']; ?>" type="button"></button>
                            <form class="remove-stock-form" action="index.php?action=remove" method="post">
                                <input type="hidden" name="slot" value="<?php echo (int) $slot['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <button class="remove-stock button-close" type="submit" aria-label="Remove <?php echo e($stock['symbol']); ?>"></button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
        <script src="assets/scripts/stocks_grid.js?v=<?php echo filemtime(APP_ROOT . '/public/assets/scripts/stocks_grid.js'); ?>"></script>
    </body>
</html>

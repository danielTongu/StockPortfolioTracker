<!DOCTYPE html>
<html lang="en">
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body class="watchlist-page">
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main class="watchlist-main">
            <h1 class="visually-hidden">Stock watchlist</h1>
            <ul id="stocks-grid" aria-label="Stock watchlist">
                <?php foreach ($slots as $slot): ?>
                    <?php $stock = $slot['stock']; ?>
                    <li class="<?php echo $slot['filled'] ? 'filled-slot' : 'empty-slot'; ?>" data-slot-id="<?php echo (int) $slot['id']; ?>"<?php if ($slot['filled']): ?>
                        data-symbol="<?php echo e($stock['symbol']); ?>"<?php else: ?>
                        role="button" tabindex="0" aria-label="Add a stock to slot <?php echo (int) $slot['id'] + 1; ?>"<?php endif; ?>>
                        <?php if ($slot['filled']): ?>
                            <a class="stock-card-link" href="index.php?action=view&amp;symbol=<?php echo e(rawurlencode($stock['symbol'])); ?>&amp;timeFrame=<?php echo e(APP_DEFAULT_TIME_FRAME); ?>"
                               aria-label="View details for <?php echo e($stock['symbol']); ?>">
                                <section class="stock-card">
                                    <div class="stock-card-heading">
                                        <p class="stock-symbol"><?php echo e($stock['symbol']); ?></p>
                                        <span class="stock-card-open" aria-hidden="true">↗</span>
                                    </div>
                                    <p class="stock-name"><?php echo e($stock['name']); ?></p>
                                    <div class="stock-card-quote">
                                        <span class="stock-price-label">Latest close</span>
                                        <span class="current-price"><?php echo number_format((float) $stock['price'], 2); ?></span>
                                        <span class="price-change <?php echo e($stock['changePercent'] > 0 ? 'positive' : ($stock['changePercent'] < 0 ? 'negative' : 'neutral')); ?>">
                                            <?php echo ($stock['changePercent'] > 0 ? '+' : '') . number_format((float) $stock['changePercent'], 2); ?>
                                        </span>
                                    </div>
                                </section>
                            </a>
                            <div class="stock-card-actions">
                                <button class="replace-stock" data-slot="<?php echo (int) $slot['id']; ?>" type="button" aria-label="Replace <?php echo e($stock['symbol']); ?>">
                                    <svg viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="m14 5 5 5M4 20l4.5-1 10-10a2.12 2.12 0 0 0-3-3l-10 10L4 20Z"/></svg>
                                    <span>Replace</span>
                                </button>
                                <form class="remove-stock-form" action="index.php?action=remove" method="post">
                                    <input type="hidden" name="slot" value="<?php echo (int) $slot['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <button class="remove-stock" type="submit" aria-label="Remove <?php echo e($stock['symbol']); ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                        <span>Remove</span>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
        <script src="stocks_grid.js?v=<?php echo filemtime(APP_ROOT . '/public/stocks_grid.js'); ?>"></script>
    </body>
</html>

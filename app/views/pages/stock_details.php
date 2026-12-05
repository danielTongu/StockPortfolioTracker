<!DOCTYPE html>
<html lang="en">
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body class="details-page">
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main class="details-main">
            <div id="stock-details">
                <a class="back-to-watchlist" href="index.php"><span aria-hidden="true">←</span> Back to watchlist</a>
                <div class="details-heading">
                    <div class="details-heading-copy">
                        <p class="eyebrow">Stock overview</p>
                        <h1 id="details-heading"><?php echo e($stockData['symbol']); ?></h1>
                        <p class="stock-name"><?php echo e($stockData['name']); ?></p>
                    </div>
                    <div class="price-summary">
                        <p class="eyebrow">Latest close</p>
                        <p class="current-price"><?php echo number_format($stockData['price'], 2); ?></p>
                        <p class="price-change <?php echo e($changeClass); ?>">
                            <?php echo ($stockData['changePercent'] > 0 ? '+' : '') . number_format($stockData['changePercent'], 2); ?>%
                            <span><?php echo e($stockData['selectedRange']); ?></span>
                        </p>
                    </div>
                </div>

                <?php if ($showIntradayNotice): ?>
                    <p class="details-notice" role="status">Intraday data requires a premium Alpha Vantage plan. Showing the latest supported daily data instead.</p>
                <?php endif; ?>

                <nav class="period-nav" aria-label="Chart period">
                    <?php foreach ($timeFrameOrder as $period): ?>
                        <?php if ($period === $intradayTimeFrame && !$intradayEnabled): ?>
                            <span class="period-option disabled" aria-disabled="true" title="Intraday data requires a premium Alpha Vantage plan"><?php echo e($period); ?> <small>Premium</small></span>
                        <?php else: ?>
                            <a class="period-option <?php echo $timeFrame === $period ? 'active' : ''; ?>"
                               href="index.php?action=view&amp;symbol=<?php echo e(rawurlencode($stockData['symbol'])); ?>&amp;timeFrame=<?php echo e(rawurlencode($period)); ?>"
                               <?php echo $timeFrame === $period ? 'aria-current="page"' : ''; ?>><?php echo e($period); ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <?php if (!$intradayEnabled): ?>
                    <p class="period-help">Intraday charts require a premium Alpha Vantage plan. Other periods use supported daily, weekly, or monthly data.</p>
                <?php endif; ?>

                <section class="chart-panel" aria-label="Price history chart">
                    <div class="chart-panel-heading">
                        <div>
                            <h3>Price history</h3>
                            <p><?php echo e($stockData['selectedRange']); ?> · <?php echo e($stockData['seriesLabel']); ?></p>
                        </div>
                        <p class="data-as-of">Latest observation · <?php echo e($latestDateLabel); ?></p>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="stockChart" role="img" aria-label="<?php echo e($stockData['symbol']); ?> closing price chart"
                            data-chart='<?php echo e($chartData); ?>'></canvas>
                    </div>
                </section>

                <section class="stats-section" aria-labelledby="stats-heading">
                    <div class="stats-heading">
                        <div>
                            <p class="eyebrow">Selected period</p>
                            <h3 id="stats-heading">Trading statistics</h3>
                        </div>
                        <span class="cadence-tag"><?php echo e($stockData['seriesLabel']); ?></span>
                    </div>
                    <dl class="stats-grid">
                        <div class="stat-card">
                            <dt><?php echo e($previousCloseLabel); ?></dt>
                            <dd>
                                <?php echo $stockData['previousClose'] !== null
                                    ? number_format($stockData['previousClose'], 2)
                                    : 'Unavailable'; ?>
                            </dd>
                        </div>
                        <div class="stat-card">
                            <dt>Latest open</dt>
                            <dd>
                                <?php echo $stockData['openPrice'] !== null
                                    ? number_format($stockData['openPrice'], 2)
                                    : 'Unavailable'; ?>
                            </dd>
                        </div>
                        <div class="stat-card">
                            <dt>Latest bar range</dt>
                            <dd><?php echo e($latestBarRange); ?></dd>
                        </div>
                        <div class="stat-card">
                            <dt>Latest bar volume</dt>
                            <dd>
                                <?php echo $stockData['volume'] !== null
                                    ? number_format($stockData['volume'])
                                    : 'Unavailable'; ?>
                            </dd>
                        </div>
                        <div class="stat-card">
                            <dt>Average bar volume</dt>
                            <dd>
                                <?php echo $stockData['avgVolume'] !== null
                                    ? number_format($stockData['avgVolume'])
                                    : 'Unavailable'; ?>
                            </dd>
                        </div>
                        <div class="stat-card">
                            <dt>Period low / high</dt>
                            <dd><?php echo e($rangeText); ?></dd>
                        </div>
                    </dl>
                </section>
            </div>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="constants.js?v=<?php echo (int) filemtime(APP_ROOT . '/public/constants.js'); ?>"></script>
        <script src="stock_details.js?v=<?php echo filemtime(APP_ROOT . '/public/stock_details.js'); ?>"></script>
    </body>
</html>

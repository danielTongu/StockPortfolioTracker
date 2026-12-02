<?php
$symbolText = htmlspecialchars($stockData['symbol'], ENT_QUOTES, 'UTF-8');
$nameText = htmlspecialchars($stockData['name'], ENT_QUOTES, 'UTF-8');
$changeClass = $stockData['changePercent'] > 0 ? 'positive' : ($stockData['changePercent'] < 0 ? 'negative' : 'neutral');
$rangeText = ($stockData['periodLow'] !== null && $stockData['periodHigh'] !== null)
    ? number_format($stockData['periodLow'], 2) . ' – ' . number_format($stockData['periodHigh'], 2)
    : 'Unavailable';
$latestBarRange = ($stockData['latestLow'] !== null && $stockData['latestHigh'] !== null)
    ? number_format($stockData['latestLow'], 2) . ' – ' . number_format($stockData['latestHigh'], 2)
    : 'Unavailable';
$latestDateLabel = preg_match('/^\d{4}-\d{2}$/', $stockData['latestDate'])
    ? date('M Y', strtotime($stockData['latestDate'] . '-01'))
    : date('M j, Y', strtotime($stockData['latestDate']));
?>
<!DOCTYPE html>
<html lang="en">
    <?php include 'head.php'; ?>
    <body class="details-page">
        <?php include 'header.php'; ?>
        <main>
            <section id="stock-details" aria-labelledby="details-heading">
                <div class="details-heading">
                    <div class="details-heading-copy">
                        <p class="eyebrow">Stock overview</p>
                        <h2 id="details-heading"><?php echo $symbolText; ?></h2>
                        <p class="stock-name"><?php echo $nameText; ?></p>
                    </div>
                    <div class="price-summary">
                        <p class="eyebrow">Latest close</p>
                        <p class="current-price"><?php echo number_format($stockData['price'], 2); ?></p>
                        <p class="price-change <?php echo $changeClass; ?>">
                            <?php echo ($stockData['changePercent'] > 0 ? '+' : '') . number_format($stockData['changePercent'], 2); ?>%
                            <span><?php echo htmlspecialchars($stockData['selectedRange'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </p>
                    </div>
                </div>

                <?php if (isset($_GET['notice']) && $_GET['notice'] === 'intraday'): ?>
                    <p class="details-notice" role="status">Intraday data requires a premium Alpha Vantage plan. Showing the latest supported daily data instead.</p>
                <?php endif; ?>

                <nav class="period-nav" aria-label="Chart period">
                    <?php foreach ($timeFrames as $period): ?>
                        <a class="period-option <?php echo $timeFrame === $period ? 'active' : ''; ?>"
                           href="index.php?action=view&amp;symbol=<?php echo rawurlencode($stockData['symbol']); ?>&amp;timeFrame=<?php echo rawurlencode($period); ?>"
                           <?php echo $timeFrame === $period ? 'aria-current="page"' : ''; ?>><?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php endforeach; ?>
                    <?php if (!$intradayEnabled): ?>
                        <span class="period-option disabled" aria-disabled="true" title="Intraday data requires a premium Alpha Vantage plan">1D <small>Premium</small></span>
                    <?php endif; ?>
                </nav>
                <?php if (!$intradayEnabled): ?>
                    <p class="period-help">Intraday charts require a premium Alpha Vantage plan. Other periods use supported daily, weekly, or monthly data.</p>
                <?php endif; ?>

                <section class="chart-panel" aria-label="Price history chart">
                    <div class="chart-panel-heading">
                        <div>
                            <h3>Price history</h3>
                            <p><?php echo htmlspecialchars($stockData['selectedRange'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($stockData['seriesLabel'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <p class="data-as-of">Latest observation · <?php echo htmlspecialchars($latestDateLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="stockChart" role="img" aria-label="<?php echo $symbolText; ?> closing price chart"
                            data-chart='<?php echo htmlspecialchars($chartData, ENT_QUOTES, 'UTF-8'); ?>'></canvas>
                    </div>
                </section>

                <section class="stats-section" aria-labelledby="stats-heading">
                    <div class="stats-heading">
                        <div>
                            <p class="eyebrow">Selected period</p>
                            <h3 id="stats-heading">Trading statistics</h3>
                        </div>
                        <span class="cadence-tag"><?php echo htmlspecialchars($stockData['seriesLabel'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <dl class="stats-grid">
                        <div class="stat-card"><dt><?php echo $timeFrame === '1D' ? 'Prior bar close' : 'Previous close'; ?></dt><dd><?php echo $stockData['previousClose'] !== null ? number_format($stockData['previousClose'], 2) : 'Unavailable'; ?></dd></div>
                        <div class="stat-card"><dt>Latest open</dt><dd><?php echo $stockData['openPrice'] !== null ? number_format($stockData['openPrice'], 2) : 'Unavailable'; ?></dd></div>
                        <div class="stat-card"><dt>Latest bar range</dt><dd><?php echo $latestBarRange; ?></dd></div>
                        <div class="stat-card"><dt>Latest bar volume</dt><dd><?php echo $stockData['volume'] !== null ? number_format($stockData['volume']) : 'Unavailable'; ?></dd></div>
                        <div class="stat-card"><dt>Average bar volume</dt><dd><?php echo $stockData['avgVolume'] !== null ? number_format($stockData['avgVolume']) : 'Unavailable'; ?></dd></div>
                        <div class="stat-card"><dt>Period low / high</dt><dd><?php echo $rangeText; ?></dd></div>
                    </dl>
                </section>
            </section>
        </main>
        <?php include 'footer.php'; ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="./scripts/stock_details.js?v=<?php echo filemtime(__DIR__ . '/../scripts/stock_details.js'); ?>"></script>
    </body>
</html>

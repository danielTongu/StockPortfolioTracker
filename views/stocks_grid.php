<?php // views/stocks_grid.php ?>
<!DOCTYPE html>
<html lang='en'>
    <?php include 'head.php'; ?>
    <body>
        <?php include 'header.php'; ?>
        <main>
            <ul id='stocks-grid'>
                <?php //------ Loop through each stock slot. ------
                for ($slotId = 0; $slotId < NUM_STOCKS; $slotId++) {
                    
                    // Retrieve the stock for the current slot.
                    $stock = $stocks[$slotId];
                    
                    // Determine if a valid stock exists (i.e. it is not null and has a 'symbol' key).
                    $isStockAdded = ($stock && isset($stock['symbol']));
                    ?>
                    <li data-slot-id='<?php echo $slotId; ?>'<?php if ($isStockAdded): ?>
                        data-symbol="<?php echo htmlspecialchars($stock['symbol'], ENT_QUOTES, 'UTF-8'); ?>"<?php else: ?>
                        role="button" tabindex="0" aria-label="Add a stock to slot <?php echo $slotId + 1; ?>"<?php endif; ?>>
                        
                        <?php if ($isStockAdded): ?>
                            <a class="stock-card-link" href="index.php?action=view&amp;symbol=<?php echo rawurlencode($stock['symbol']); ?>&amp;timeFrame=5D"
                               aria-label="View details for <?php echo htmlspecialchars($stock['symbol'], ENT_QUOTES, 'UTF-8'); ?>">
                                <section class="stock-card">
                                    <p class='stock-symbol'><?php echo htmlspecialchars($stock['symbol']); ?></p>
                                    <p class='stock-name'><?php echo htmlspecialchars($stock['name']); ?></p>
                                    <span class='current-price'><?php echo number_format($stock['price'], 2); ?></span>
                                    <span class='price-change <?php echo ($stock['changePercent'] > 0) ? 'positive' : (($stock['changePercent'] < 0) ? 'negative' : ''); ?>'>
                                        <?php echo number_format($stock['changePercent'], 2); ?>
                                    </span>
                                </section>
                            </a>
                            
                            <!-- Button to replace the stock -->
                            <button class='replace-stock' data-button-text='replace' data-slot='<?php echo $slotId; ?>'></button>
                            
                            <!-- Button to remove the stock -->
                            <button class='remove-stock button-close' data-slot='<?php echo $slotId; ?>'></button>
                        <?php endif; ?>
                    </li>
                    <?php
                }
                // ------ nd of loop ------ 
                ?>
            </ul>
        </main>
        <?php include 'footer.php'; ?>
        <script src="./scripts/stocks_grid.js?v=<?php echo filemtime(__DIR__ . '/../scripts/stocks_grid.js'); ?>"></script>
    </body>
</html>

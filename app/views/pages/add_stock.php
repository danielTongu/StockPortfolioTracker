<!DOCTYPE html>
<html lang='en'>
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body>
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main>
            <!-- Dialog for adding or replacing a stock -->
            <dialog id='add-stock-dialog' class='open'>
                <form action='index.php?action=add&amp;slot=<?php echo (int) $slot; ?>' method='post'>
                    <!-- Close button -->
                    <button class='button-close close-dialog' type='button'></button>
                    
                    <p><?php echo e($formTitle); ?></p>
                    
                    <label for="stock-input">Stock symbol</label>
                    <input id="stock-input" name="symbol" type="text" placeholder="Enter a ticker" maxlength="<?php echo APP_SYMBOL_MAX_LENGTH; ?>" autocomplete="off" required>
                    
                    <input type='hidden' name='csrf_token' value='<?php echo e($csrfToken); ?>'>
                    
                    <!-- Button group -->
                    <div id='button-group'>
                        <button type='submit' data-button-text='ok'></button>
                        <button type='button' class='cancel-dialog' data-button-text='cancel'></button>
                    </div>
                </form>
            </dialog>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
        <script src="assets/scripts/add_stock.js?v=<?php echo filemtime(APP_ROOT . '/public/assets/scripts/add_stock.js'); ?>"></script>
    </body>
</html>

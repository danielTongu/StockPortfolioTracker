<!DOCTYPE html>
<html lang="en">
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body class="add-stock-page">
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main class="form-main">
            <dialog id="add-stock-dialog" class="add-stock-dialog" open aria-labelledby="add-stock-title">
                <form action="index.php?action=add&amp;slot=<?php echo (int) $slot; ?>" method="post">
                    <div class="form-heading">
                        <div>
                            <p class="form-kicker">Watchlist · Slot <?php echo (int) $slot + 1; ?></p>
                            <h1 id="add-stock-title"><?php echo e($formTitle); ?></h1>
                        </div>
                        <button class="icon-button close-dialog" type="button" aria-label="Close form">
                            <svg viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="m6 6 12 12M18 6 6 18"/></svg>
                        </button>
                    </div>

                    <label for="stock-input">Stock symbol</label>
                    <input
                        id="stock-input"
                        name="symbol"
                        type="text"
                        placeholder="Enter a ticker"
                        maxlength="<?php echo APP_SYMBOL_MAX_LENGTH; ?>"
                        autocomplete="off"
                        required
                    >
                    <p class="form-help">Enter the exact ticker symbol you want to follow.</p>

                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                    <div id="button-group">
                        <button class="primary-button" type="submit">Save stock</button>
                        <button class="secondary-button cancel-dialog" type="button">Cancel</button>
                    </div>
                </form>
            </dialog>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
        <script src="add_stock.js?v=<?php echo filemtime(APP_ROOT . '/public/add_stock.js'); ?>"></script>
    </body>
</html>

<!DOCTYPE html>
<html lang="en">
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body class="error-page">
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main class="error-main">
            <section class="error-card" aria-labelledby="error-title">
                <span class="error-mark" aria-hidden="true">!</span>
                <p class="form-kicker">Something went wrong</p>
                <h1 id="error-title"><?php echo e($pageTitle); ?></h1>
                <p class="error-message"><?php echo e($error); ?></p>
                <a class="primary-link" href="index.php">Return to watchlist</a>
            </section>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
    </body>
</html>

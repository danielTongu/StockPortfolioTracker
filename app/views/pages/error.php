<!DOCTYPE html>
<html lang="en">
    <?php include APP_ROOT . '/app/views/partials/head.php'; ?>
    <body>
        <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
        <main>
            <p><?php echo e($error); ?></p>
            <a href="index.php">Exit</a>
        </main>
        <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
    </body>
</html>

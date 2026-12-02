<?php
// views/error.php
/**
 * View: Error.
 *
 * Displays an error message.
 */
?>
<!DOCTYPE html>
<html lang="en">
<?php include APP_ROOT . '/app/views/partials/head.php'; ?>
<body>
    <?php include APP_ROOT . '/app/views/partials/header.php'; ?>
    <main>
        <p><?php echo e($error); ?></p><br>
        <a href="index.php">Exit</a>
    </main>
    <?php include APP_ROOT . '/app/views/partials/footer.php'; ?>
</body>
</html>

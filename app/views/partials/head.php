<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#1e1e1e">
    <title><?php echo e($pageTitle ?? 'Stock Ticker'); ?></title>
    <link href="main.css?v=<?php echo (int) filemtime(APP_ROOT . '/public/main.css'); ?>" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
</head>

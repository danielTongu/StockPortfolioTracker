<?php /* views/head.php */?>
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title><?php echo htmlspecialchars(isset($pageTitle) ? $pageTitle : 'Stock Ticker', ENT_QUOTES, 'UTF-8'); ?></title>
    <link href='./styles/main.css?v=<?php echo filemtime(__DIR__ . '/../styles/main.css'); ?>' rel='stylesheet'>
    <link rel='icon' type='image/svg+xml' href='./styles/favicon.svg'>
</head>

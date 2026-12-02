<?php
// config.php

/**
 * Configuration file for the application.
 *
 * @return array Array containing configuration values.
 */
$environment = [];
$envFile = __DIR__ . '/.env';
if (is_readable($envFile)) {
    $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = substr($value, -1);
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        $environment[$name] = $value;
    }
}

$apiKey = getenv('ALPHA_VANTAGE_API_KEY');
if ($apiKey === false || trim($apiKey) === '') {
    $apiKey = isset($environment['ALPHA_VANTAGE_API_KEY']) ? $environment['ALPHA_VANTAGE_API_KEY'] : '';
}

$intradayEnabled = getenv('ALPHA_VANTAGE_ENABLE_INTRADAY');
if ($intradayEnabled === false || trim($intradayEnabled) === '') {
    $intradayEnabled = isset($environment['ALPHA_VANTAGE_ENABLE_INTRADAY'])
        ? $environment['ALPHA_VANTAGE_ENABLE_INTRADAY']
        : 'false';
}

return [
    'API_KEY' => trim($apiKey),
    'ENABLE_INTRADAY' => filter_var($intradayEnabled, FILTER_VALIDATE_BOOLEAN),
];

?>

<?php
// config.php

/**
 * Configuration file for the application.
 *
 * @return array Array containing configuration values.
 */
$apiKey = getenv('ALPHA_VANTAGE_API_KEY');

// The process environment is the preferred source. If MAMP (or another local
// server) does not pass it through, fall back to the project-root .env file.
if ($apiKey === false || trim($apiKey) === '') {
    $envFile = __DIR__ . '/.env';
    if (is_readable($envFile)) {
        $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($envLines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }

            list($name, $value) = explode('=', $line, 2);
            if (trim($name) !== 'ALPHA_VANTAGE_API_KEY') {
                continue;
            }

            $value = trim($value);
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = substr($value, -1);
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }
            $apiKey = $value;
            break;
        }
    }
}

return [
    'API_KEY' => $apiKey !== false ? trim($apiKey) : '',
];

?>

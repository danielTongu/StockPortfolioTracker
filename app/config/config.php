<?php
declare(strict_types=1);

$projectEnvironment = [];
$environmentFile = APP_ROOT . '/.env';

// Read the small project-local .env file without replacing process variables.
if (is_readable($environmentFile)) {
    foreach (file($environmentFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $firstCharacter = $value[0];
            $lastCharacter = substr($value, -1);
            if (($firstCharacter === '"' && $lastCharacter === '"') || ($firstCharacter === "'" && $lastCharacter === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $projectEnvironment[$name] = $value;
    }
}

$environmentApiKey = getenv('ALPHA_VANTAGE_API_KEY');
// A non-empty server-provided value takes precedence over the local file.
$apiKey = is_string($environmentApiKey) && trim($environmentApiKey) !== ''
    ? trim($environmentApiKey)
    : trim($projectEnvironment['ALPHA_VANTAGE_API_KEY'] ?? '');

$environmentIntraday = getenv('ALPHA_VANTAGE_ENABLE_INTRADAY');
$intradaySetting = is_string($environmentIntraday) && trim($environmentIntraday) !== ''
    ? $environmentIntraday
    : ($projectEnvironment['ALPHA_VANTAGE_ENABLE_INTRADAY'] ?? 'false');

return [
    'apiKey' => $apiKey,
    'intradayEnabled' => filter_var($intradaySetting, FILTER_VALIDATE_BOOLEAN),
];

<?php
// config.php

/**
 * Configuration file for the application.
 *
 * @return array Array containing configuration values.
 */
$apiKey = getenv('ALPHA_VANTAGE_API_KEY');

return [
    'API_KEY' => $apiKey !== false ? $apiKey : '',
];

?>

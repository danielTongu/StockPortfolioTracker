<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
startAppSession();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

require_once APP_ROOT . '/app/models/StockModel.php';
require_once APP_ROOT . '/app/controllers/StockController.php';

$config = loadAppConfig();
$controller = new StockController(new StockModel($config['apiKey'], $config['intradayEnabled']));
$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : 'index';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Keep HTTP method checks and action dispatch at the public application boundary.
switch ($action) {
    case 'index':
        if ($requestMethod !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            echo 'Method not allowed.';
            break;
        }
        $controller->index();
        break;

    case 'view':
        if ($requestMethod !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            echo 'Method not allowed.';
            break;
        }
        $symbol = isset($_GET['symbol']) && is_string($_GET['symbol']) ? $_GET['symbol'] : null;
        $timeFrame = isset($_GET['timeFrame']) && is_string($_GET['timeFrame'])
            ? $_GET['timeFrame']
            : APP_DEFAULT_TIME_FRAME;
        $showIntradayNotice = isset($_GET['notice']) && $_GET['notice'] === 'intraday';
        $controller->view($symbol, $timeFrame, $showIntradayNotice);
        break;

    case 'add':
        $slot = filter_input(INPUT_GET, 'slot', FILTER_VALIDATE_INT);
        $slot = $slot === false ? null : $slot;
        if ($requestMethod === 'POST') {
            $controller->add($_POST, $slot);
            break;
        }
        if ($requestMethod !== 'GET') {
            header('Allow: GET, POST');
            http_response_code(405);
            echo 'Method not allowed.';
            break;
        }
        $controller->showAddForm($slot);
        break;

    case 'remove':
        if ($requestMethod !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            echo 'Method not allowed.';
            break;
        }
        $slot = filter_input(INPUT_POST, 'slot', FILTER_VALIDATE_INT);
        $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        $controller->remove($slot === false ? null : $slot, $token);
        break;

    default:
        http_response_code(404);
        $controller->notFound();
}

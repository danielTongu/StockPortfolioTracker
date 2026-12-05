<?php
declare(strict_types=1);

require_once APP_ROOT . '/app/models/StockModel.php';

/** Coordinates requests, session state, models, and page rendering. */
final class StockController
{
    private StockModel $model;

    /** Prepare the session watchlist and retain the provider model. */
    public function __construct(StockModel $model)
    {
        $this->model = $model;
        $storedStocks = isset($_SESSION['stocks']) && is_array($_SESSION['stocks'])
            ? $_SESSION['stocks']
            : [];
        $slotKeys = array_flip(range(0, APP_STOCK_SLOT_COUNT - 1));
        $_SESSION['stocks'] = array_replace(
            array_fill(0, APP_STOCK_SLOT_COUNT, null),
            array_intersect_key($storedStocks, $slotKeys)
        );
    }

    /** Render the current session watchlist. */
    public function index(): void
    {
        $slots = [];
        foreach ($_SESSION['stocks'] as $slotId => $stock) {
            $slots[] = [
                'id' => $slotId,
                'stock' => $stock,
                'filled' => is_array($stock) && isset($stock['symbol']),
            ];
        }
        $pageTitle = 'Stock Cards';
        $csrfToken = $_SESSION['csrf_token'];
        include APP_ROOT . '/app/views/pages/stocks_grid.php';
    }

    /** Validate the request, load one period of data, and render its detail page. */
    public function view(
        ?string $symbol,
        string $timeFrame = APP_DEFAULT_TIME_FRAME,
        bool $showIntradayNotice = false
    ): void
    {
        if ($symbol === null) {
            $this->renderError('Invalid stock symbol', 'Enter a valid stock symbol.', 400);
        } else {
            $symbol = strtoupper(trim($symbol));
            if (!$this->isValidSymbol($symbol)) {
                $this->renderError('Invalid stock symbol', 'Enter a valid stock symbol.', 400);
            } elseif (!in_array($timeFrame, $this->model->getTimeFrameOrder(), true)) {
                $this->renderError('Invalid chart period', 'Choose one of the available chart periods.', 400);
            } else {
                $intradayTimeFrame = $this->model->getIntradayTimeFrame();
                if ($timeFrame === $intradayTimeFrame && !$this->model->isIntradayEnabled()) {
                    header('Location: index.php?action=view&symbol=' . rawurlencode($symbol)
                        . '&timeFrame=' . rawurlencode(APP_DEFAULT_TIME_FRAME) . '&notice=intraday');
                    exit;
                }

                try {
                    $stockData = $this->model->fetchStockData($symbol, $timeFrame);
                    $chartData = $this->prepareChartData($stockData, $timeFrame, $intradayTimeFrame);
                    $changeClass = $stockData['changePercent'] > 0
                        ? 'positive'
                        : ($stockData['changePercent'] < 0 ? 'negative' : 'neutral');
                    $rangeText = $this->formatPriceRange($stockData['periodLow'], $stockData['periodHigh']);
                    $latestBarRange = $this->formatPriceRange($stockData['latestLow'], $stockData['latestHigh']);
                    $latestDateLabel = preg_match('/^\d{4}-\d{2}$/', $stockData['latestDate'])
                        ? date('M Y', strtotime($stockData['latestDate'] . '-01'))
                        : date('M j, Y', strtotime($stockData['latestDate']));
                    $previousCloseLabel = $timeFrame === $intradayTimeFrame ? 'Prior bar close' : 'Previous close';
                    $timeFrameOrder = $this->model->getTimeFrameOrder();
                    $intradayEnabled = $this->model->isIntradayEnabled();
                    $pageTitle = $stockData['symbol'] . ' Details';

                    include APP_ROOT . '/app/views/pages/stock_details.php';
                } catch (Throwable $exception) {
                    $this->renderError(
                        'Error while viewing ' . $symbol . ' details - ' . $timeFrame,
                        $exception->getMessage(),
                        502
                    );
                }
            }
        }
    }

    /** Render the add or replace form for a validated watchlist slot. */
    public function showAddForm(?int $slot = null): void
    {
        if (!$this->isValidSlot($slot)) {
            $this->renderError('Invalid stock slot', 'Choose a valid watchlist slot.', 400);
        } else {
            $isReplacing = is_array($_SESSION['stocks'][$slot])
                && isset($_SESSION['stocks'][$slot]['symbol']);
            $formTitle = $isReplacing ? 'Replace Stock' : 'Add Stock';
            $pageTitle = $isReplacing ? 'Replace a Stock' : 'Add a Stock';
            $csrfToken = $_SESSION['csrf_token'];
            include APP_ROOT . '/app/views/pages/add_stock.php';
        }
    }

    /** Validate and save a symbol, then redirect to the watchlist. */
    public function add(array $data, ?int $slot): void
    {
        if (!$this->isValidSlot($slot)) {
            $this->renderError('Invalid stock slot', 'Choose a valid watchlist slot.', 400);
        } else {
            $token = isset($data['csrf_token']) && is_string($data['csrf_token'])
                ? $data['csrf_token']
                : null;
            if (!$this->isValidCsrfToken($token)) {
                $this->renderError('Form expired', 'Return to the watchlist and try again.', 403);
            } else {
                $symbol = isset($data['symbol']) && is_string($data['symbol'])
                    ? strtoupper(trim($data['symbol']))
                    : '';
                if (!$this->isValidSymbol($symbol)) {
                    $this->renderError(
                        'Invalid stock symbol',
                        'Enter a symbol using letters, numbers, periods, hyphens, or carets.',
                        422
                    );
                } else {
                    $duplicate = false;
                    foreach ($_SESSION['stocks'] as $index => $stock) {
                        if (is_array($stock) && isset($stock['symbol'])
                            && strcasecmp($stock['symbol'], $symbol) === 0 && $index !== $slot) {
                            $duplicate = true;
                            break;
                        }
                    }

                    if ($duplicate) {
                        $this->renderError('Duplicate stock', 'That symbol is already in another slot.', 409);
                    } else {
                        try {
                            $_SESSION['stocks'][$slot] = $this->model->fetchStockData($symbol, APP_DEFAULT_TIME_FRAME);
                            header('Location: index.php');
                            exit;
                        } catch (Throwable $exception) {
                            $this->renderError('Error while adding stock', $exception->getMessage(), 502);
                        }
                    }
                }
            }
        }
    }

    /** Remove a watchlist entry after validating its slot and CSRF token. */
    public function remove(?int $slot, string $token): void
    {
        if (!$this->isValidSlot($slot)) {
            $this->renderError('Invalid stock slot', 'Choose a valid watchlist slot.', 400);
        } elseif (!$this->isValidCsrfToken($token)) {
            $this->renderError('Request could not be verified', 'Return to the watchlist and try again.', 403);
        } else {
            $_SESSION['stocks'][$slot] = null;
            header('Location: index.php');
            exit;
        }
    }

    /** Render the standard not-found page. */
    public function notFound(): void
    {
        $this->renderError('Page not found', 'The requested page could not be found.', 404);
    }

    /** Serialize chart labels and tooltip statistics for safe embedding in HTML. */
    private function prepareChartData(array $stockData, string $timeFrame, string $intradayTimeFrame): string
    {
        $dates = [];
        $prices = [];
        $additionalStats = [];

        foreach ($stockData['dates'] as $date) {
            $point = $stockData['timeSeries'][$date];
            $dates[] = $date;
            $prices[] = (float) ($point['5. adjusted close'] ?? $point['4. close']);
            $additionalStats[] = [
                'date' => $date,
                'open' => isset($point['1. open']) ? (float) $point['1. open'] : null,
                'high' => isset($point['2. high']) ? (float) $point['2. high'] : null,
                'low' => isset($point['3. low']) ? (float) $point['3. low'] : null,
                'close' => isset($point['4. close']) ? (float) $point['4. close'] : null,
                'volume' => isset($point['6. volume'])
                    ? (int) $point['6. volume']
                    : (isset($point['5. volume']) ? (int) $point['5. volume'] : null),
            ];
        }

        return json_encode([
            'dates' => $dates,
            'prices' => $prices,
            'additionalStats' => $additionalStats,
            'symbol' => $stockData['symbol'],
            'changePercent' => $stockData['changePercent'],
            'timeFrame' => $timeFrame,
            'intradayTimeFrame' => $intradayTimeFrame,
            'seriesLabel' => $stockData['seriesLabel'],
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    /** Format a numeric range, or show the standard fallback for incomplete data. */
    private function formatPriceRange(?float $low, ?float $high): string
    {
        return $low !== null && $high !== null
            ? number_format($low, 2) . ' – ' . number_format($high, 2)
            : 'Unavailable';
    }

    /** Check that a request refers to one of the configured watchlist slots. */
    private function isValidSlot(?int $slot): bool
    {
        return $slot !== null && $slot >= 0 && $slot < APP_STOCK_SLOT_COUNT;
    }

    /** Apply the same ticker syntax rules to view and form requests. */
    private function isValidSymbol(string $symbol): bool
    {
        return strlen($symbol) <= APP_SYMBOL_MAX_LENGTH
            && preg_match('/\A[A-Z0-9.^=-]+\z/', $symbol) === 1;
    }

    /** Validate untrusted form input against the current session token. */
    private function isValidCsrfToken(?string $token): bool
    {
        return $token !== null
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /** Set the HTTP error status and render the shared error page. */
    private function renderError(string $pageTitle, string $error, int $status): void
    {
        http_response_code($status);
        include APP_ROOT . '/app/views/pages/error.php';
    }
}

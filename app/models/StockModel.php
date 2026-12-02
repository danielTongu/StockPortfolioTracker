<?php
declare(strict_types=1);

// models/StockModel.php

/**
 * Fetches and processes price history from the Alpha Vantage API.
 */
class StockModel {

    /**
     * @var string API key for Alpha Vantage.
     */
    private string $apiKey;

    /**
     * Minimum delay between requests made by this PHP process, in microseconds.
     * Alpha Vantage's free tier allows one request per second.
     *
     * @var int
     */
    private int $minimumRequestInterval = APP_MIN_API_REQUEST_INTERVAL_US;

    /** @var bool Whether premium intraday requests are explicitly enabled. */
    private bool $intradayEnabled;

    /**
     * @var string Base URL for the Alpha Vantage API.
     */
    private string $baseUrl = 'https://www.alphavantage.co/query';

    private const INTRADAY_TIME_FRAME = '1D';
    private const TIME_FRAME_ORDER = [self::INTRADAY_TIME_FRAME, '5D', '1M', '6M', 'YTD', '1Y', '5Y', 'ALL'];

    /** Build the provider model with values supplied by the application config. */
    public function __construct(string $apiKey, bool $intradayEnabled = false) {
        $this->apiKey = trim($apiKey);
        $this->intradayEnabled = $intradayEnabled;
    }

    /** Return all periods in display order, including unavailable options. */
    public function getTimeFrameOrder(): array {
        return self::TIME_FRAME_ORDER;
    }

    public function getIntradayTimeFrame(): string {
        return self::INTRADAY_TIME_FRAME;
    }

    public function isIntradayEnabled(): bool {
        return $this->intradayEnabled;
    }

    /**
     * Fetch a supported price series and calculate statistics for its selected range.
     *
     * @param string $symbol Stock symbol.
     * @param string $timeFrame Time frame for the data (e.g., '1D', '5D', '1M', etc.).
     * @return array Stock data including various statistics.
     * @throws Exception If the data cannot be fetched.
     */
    public function fetchStockData(string $symbol, string $timeFrame = APP_DEFAULT_TIME_FRAME): array {
        if ($this->apiKey === '') {
            throw new Exception('Set ALPHA_VANTAGE_API_KEY in your server environment or project .env file.');
        }
        if ($timeFrame === self::INTRADAY_TIME_FRAME && !$this->intradayEnabled) {
            throw new Exception('Intraday charts require a premium Alpha Vantage plan. Choose 5D or a longer period, or enable intraday access in your environment settings.');
        }

        // A ticker symbol should resolve to itself when the provider returns
        // an exact match; otherwise use its first suggestion for name lookup.
        $searchResult = $this->searchSymbol($symbol);
        if (!$searchResult) {
            throw new Exception("No matches found for symbol '{$symbol}'");
        }
        if (strcasecmp($searchResult['symbol'], $symbol) !== 0) {
            throw new Exception("No exact match found for symbol '{$symbol}'. The closest match is '{$searchResult['symbol']}' ({$searchResult['name']}).");
        }

        $symbol = $searchResult['symbol'];
        $name = $searchResult['name'];

        // Get API parameters based on the time frame.
        $params = $this->getTimeFrameParams($timeFrame);
        $endpoint = $params['endpoint'];
        $interval = $params['interval'];

        // Free plans support compact daily data and the core weekly/monthly
        // endpoints. Full daily history, adjusted daily, and intraday are not
        // requested unless premium intraday has explicitly been enabled.
        $query = [
            'function' => $endpoint,
            'symbol' => $symbol,
            'apikey' => $this->apiKey,
        ];
        if ($endpoint === 'TIME_SERIES_INTRADAY') {
            $query['interval'] = $interval;
            $query['outputsize'] = 'compact';
        } elseif ($endpoint === 'TIME_SERIES_DAILY') {
            $query['outputsize'] = 'compact';
        }
        $url = $this->baseUrl . '?' . http_build_query($query);

        $cacheKey = strtoupper($symbol) . ':' . $endpoint . ':' . $interval;
        $data = $this->cachedApiRequest($url, 'series:' . $cacheKey, APP_API_SERIES_CACHE_TTL);

        // Map endpoint to the time series key.
        $timeSeriesKeyMap = [
            'TIME_SERIES_INTRADAY' => "Time Series ({$interval})",
            'TIME_SERIES_DAILY' => 'Time Series (Daily)',
            'TIME_SERIES_WEEKLY' => 'Weekly Time Series',
            'TIME_SERIES_MONTHLY' => 'Monthly Time Series',
        ];
        
        $timeSeriesKey = $timeSeriesKeyMap[$endpoint];
        
        // Alpha Vantage returns explanatory messages instead of a time series
        // when a request is throttled, rejected, or not available to the key.
        if (!isset($data[$timeSeriesKey])) {
            foreach (['Error Message', 'Information', 'Note'] as $messageKey) {
                if (!empty($data[$messageKey])) {
                    throw new Exception('Alpha Vantage: ' . $data[$messageKey]);
                }
            }
            throw new Exception("Time series data unavailable for '{$timeFrame}'. Alpha Vantage did not include a time series in its response.");
        }
        
        // Get the time series data.
        $timeSeries = $data[$timeSeriesKey];
        if (empty($timeSeries) || !is_array($timeSeries)) {
            throw new Exception("No price history is available for '{$symbol}'.");
        }

        // Adjusted daily/weekly/monthly responses use field 6 for volume;
        // regular and intraday responses use field 5.
        $firstPoint = reset($timeSeries);
        $volumeKey = isset($firstPoint['6. volume']) ? '6. volume' : '5. volume';

        // Get the list of dates from the time series and filter them.
        $allDates = array_keys($timeSeries);
        
        // Sort dates in descending order.
        rsort($allDates);
        
        // Filter the dates according to the selected time frame.
        $dates = $this->getChartDates($allDates, $timeFrame);

        // Compute detailed statistics.
        $stats = $this->computeDetailedStats($timeSeries, $allDates, $dates, $volumeKey);

        // Get the latest date and its corresponding data.
        $latestDate = end($dates);
        $latestData = $timeSeries[$latestDate];
        $changePercent = $this->calculatePercentageChange($timeSeries, $dates);
        if (!isset($latestData['4. close'])) {
            throw new Exception('Alpha Vantage returned a price series without a closing price.');
        }
        $latestPrice = (float) $latestData['4. close'];

        return [
            'symbol'           => $symbol,
            'name'             => $name,
            'latestDate'       => $latestDate,
            'seriesLabel'      => $params['seriesLabel'],
            'selectedRange'    => $this->getRangeLabel($timeFrame),
            'price'            => $latestPrice,
            'changePercent'    => $changePercent,
            'dates'            => $dates,
            'timeSeries'       => $timeSeries,
            'previousClose'    => $stats['previousClose'],
            'openPrice'        => $stats['openPrice'],
            'volume'           => $stats['volume'],
            'latestLow'        => $stats['latestLow'],
            'latestHigh'       => $stats['latestHigh'],
            'periodLow'        => $stats['periodLow'],
            'periodHigh'       => $stats['periodHigh'],
            'avgVolume'        => $stats['avgVolume'],
        ];
    }

    /**
     * Helper method to perform a cURL GET request.
     *
     * @param string $url The URL to fetch.
     * @return string The response.
     * @throws Exception If a cURL error occurs.
     */
    private function curlGet(string $url): string {
        // Enforce the provider's per-second limit across separate PHP requests
        // and concurrent MAMP workers, not only within one page load.
        $lockPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/stock-ticker-av-' . hash('sha256', $this->apiKey) . '.lock';
        $lock = fopen($lockPath, 'c+');
        if ($lock === false) {
            throw new Exception('Could not prepare the Alpha Vantage request limiter.');
        }
        if (!flock($lock, LOCK_EX)) {
            fclose($lock);
            throw new Exception('Could not lock the Alpha Vantage request limiter.');
        }
        rewind($lock);
        $lastRequestAt = (float) stream_get_contents($lock);
        $remainingDelay = ($this->minimumRequestInterval / 1000000) - (microtime(true) - $lastRequestAt);
        if ($remainingDelay > 0) {
            usleep((int) ($remainingDelay * 1000000));
        }
        rewind($lock);
        ftruncate($lock, 0);
        fwrite($lock, (string) microtime(true));
        fflush($lock);
        flock($lock, LOCK_UN);
        fclose($lock);

        $ch = curl_init();
        if ($ch === false) {
            throw new Exception('Could not initialize an Alpha Vantage request.');
        }
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        $output = curl_exec($ch);
        if ($output === false || curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('Could not reach Alpha Vantage: ' . $error);
        }
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new Exception("Alpha Vantage request failed with HTTP status {$statusCode}.");
        }
        return $output;
    }

    /**
     * Searches for a stock symbol using Alpha Vantage's SYMBOL_SEARCH.
     *
     * @param string $query The stock symbol query.
     * @return array|null An array with 'symbol' and 'name', or null if not found.
     */
    private function searchSymbol(string $query): ?array {
        $url = $this->baseUrl . '?' . http_build_query([
            'function' => 'SYMBOL_SEARCH',
            'keywords' => $query,
            'apikey' => $this->apiKey,
        ]);
        $data = $this->cachedApiRequest($url, 'search:' . strtoupper($query), APP_API_SEARCH_CACHE_TTL);
        if (!isset($data['bestMatches']) || !is_array($data['bestMatches'])) {
            return null;
        }

        $matches = array_values(array_filter($data['bestMatches'], function ($candidate) {
            return is_array($candidate)
                && isset($candidate['1. symbol'], $candidate['2. name']);
        }));
        if ($matches === []) {
            return null;
        }
        
        // Prefer an exact symbol match; search ranking may put a related
        // ticker ahead of the requested one (for example AUGC before AUG).
        $match = null;
        foreach ($matches as $candidate) {
            if (isset($candidate['1. symbol']) && strcasecmp($candidate['1. symbol'], $query) === 0) {
                $match = $candidate;
                break;
            }
        }
        if ($match === null) {
            $match = $matches[0];
        }
        return [
            'symbol' => $match['1. symbol'],
            'name'   => $match['2. name']
        ];
    }

    /** Fetch/cache successful JSON responses for this visitor's session. */
    private function cachedApiRequest(string $url, string $cacheKey, int $ttl): array {
        if (!isset($_SESSION['stock_api_cache']) || !is_array($_SESSION['stock_api_cache'])) {
            $_SESSION['stock_api_cache'] = [];
        }
        foreach ($_SESSION['stock_api_cache'] as $key => $entry) {
            if (!isset($entry['expires']) || $entry['expires'] <= time()) {
                unset($_SESSION['stock_api_cache'][$key]);
            }
        }
        $cached = isset($_SESSION['stock_api_cache'][$cacheKey]) ? $_SESSION['stock_api_cache'][$cacheKey] : null;
        if ($cached && isset($cached['expires'], $cached['data']) && $cached['expires'] > time()) {
            return $cached['data'];
        }

        $response = $this->curlGet($url);
        $data = json_decode($response, true);
        if (!is_array($data)) {
            throw new Exception('Alpha Vantage returned an invalid response. Please try again later.');
        }
        foreach (['Error Message', 'Information', 'Note'] as $messageKey) {
            if (!empty($data[$messageKey])) {
                throw new Exception('Alpha Vantage: ' . $data[$messageKey]);
            }
        }

        if (count($_SESSION['stock_api_cache']) >= APP_API_CACHE_MAX_ENTRIES) {
            array_shift($_SESSION['stock_api_cache']);
        }
        $_SESSION['stock_api_cache'][$cacheKey] = [
            'expires' => time() + $ttl,
            'data' => $data,
        ];
        return $data;
    }

    /**
     * Returns API parameters based on the selected time frame.
     *
     * @param string $timeFrame The selected time frame.
     * @return array Provider endpoint, interval, and cadence label.
     * @throws Exception If the time frame is invalid.
     */
    private function getTimeFrameParams(string $timeFrame = APP_DEFAULT_TIME_FRAME): array {
        // Default parameters.
        $params = [
            'endpoint' => 'TIME_SERIES_DAILY',
            'interval' => '',
            'seriesLabel' => 'Daily close'
        ];

        switch ($timeFrame) {
            case self::INTRADAY_TIME_FRAME:
                $params['endpoint'] = 'TIME_SERIES_INTRADAY';
                $params['interval'] = '15min';
                $params['seriesLabel'] = '15 minute bars';
                break;
            case '5D':
            case '1M':
                $params['endpoint'] = 'TIME_SERIES_DAILY';
                $params['seriesLabel'] = 'Daily close';
                break;
            case '6M':
            case 'YTD':
            case '1Y':
            case '5Y':
                $params['endpoint'] = 'TIME_SERIES_WEEKLY';
                $params['seriesLabel'] = 'Weekly close';
                break;
            case 'ALL':
                $params['endpoint'] = 'TIME_SERIES_MONTHLY';
                $params['seriesLabel'] = 'Monthly close';
                break;
            default:
                throw new Exception("Invalid time frame: " . $timeFrame);
        }
        return $params;
    }

    private function getRangeLabel(string $timeFrame): string {
        $labels = [
            self::INTRADAY_TIME_FRAME => 'Today',
            '5D' => '5 trading days',
            '1M' => '1 month',
            '6M' => '6 months',
            'YTD' => 'Year to date',
            '1Y' => '1 year',
            '5Y' => '5 years',
            'ALL' => 'All available history',
        ];
        return isset($labels[$timeFrame]) ? $labels[$timeFrame] : $timeFrame;
    }

    /**
     * Filters and returns an array of dates appropriate for charting.
     *
     * @param array $allDates All dates from the time series.
     * @param string $timeFrame The selected time frame.
     * @return array Filtered dates.
     */
    private function getChartDates(array $allDates, string $timeFrame): array {
        if (empty($allDates)) {
            return [];
        }

        // The API series is newest first here. Anchor ranges to its newest
        // available observation, so weekends/holidays and delayed feeds do
        // not produce empty or misleading windows.
        $latestDate = new DateTimeImmutable($allDates[0]);
        $startDate = null;
        switch ($timeFrame) {
            case self::INTRADAY_TIME_FRAME:
                // Show the latest available session (one calendar day),
                // anchored to market data rather than the server's clock.
                $startDate = $latestDate->setTime(0, 0);
                break;
            case '5D':
                // Five trading sessions, excluding weekends and holidays.
                return array_reverse(array_slice($allDates, 0, 5));
            case '1M':
                $startDate = $latestDate->modify('-1 month');
                break;
            case '6M':
                $startDate = $latestDate->modify('-6 months');
                break;
            case 'YTD':
                $startDate = $latestDate->setDate((int) $latestDate->format('Y'), 1, 1);
                break;
            case '1Y':
                $startDate = $latestDate->modify('-1 year');
                break;
            case '5Y':
                $startDate = $latestDate->modify('-5 years');
                break;
            case 'ALL':
                return array_reverse($allDates);
            default:
                return array_reverse($allDates);
        }

        $dates = [];
        foreach ($allDates as $dateStr) {
            if (new DateTimeImmutable($dateStr) >= $startDate) {
                $dates[] = $dateStr;
            } else {
                // The source data is sorted newest first.
                break;
            }
        }
        return array_reverse($dates);
    }

    /** Calculate statistics that match the selected period and source cadence. */
    private function computeDetailedStats(array $timeSeries, array $allDates, array $dates, string $volumeKey): array {
        if (empty($dates)) {
            throw new Exception('No observations are available for the selected period.');
        }

        $latestDate = end($dates);
        $latestData = $timeSeries[$latestDate];
        $latestIndex = array_search($latestDate, $allDates, true);
        $previousDate = ($latestIndex !== false && isset($allDates[$latestIndex + 1])) ? $allDates[$latestIndex + 1] : null;
        $previousData = $previousDate !== null ? $timeSeries[$previousDate] : null;

        $lows = [];
        $highs = [];
        $totalVolume = 0;
        $volumeCount = 0;
        foreach ($dates as $date) {
            $point = $timeSeries[$date];
            if (isset($point['3. low'])) {
                $lows[] = (float) $point['3. low'];
            }
            if (isset($point['2. high'])) {
                $highs[] = (float) $point['2. high'];
            }
            if (isset($point[$volumeKey])) {
                $totalVolume += (float) $point[$volumeKey];
                $volumeCount++;
            }
        }

        return [
            'previousClose' => ($previousData !== null && isset($previousData['4. close'])) ? (float) $previousData['4. close'] : null,
            'openPrice' => isset($latestData['1. open']) ? (float) $latestData['1. open'] : null,
            'latestLow' => isset($latestData['3. low']) ? (float) $latestData['3. low'] : null,
            'latestHigh' => isset($latestData['2. high']) ? (float) $latestData['2. high'] : null,
            'volume' => isset($latestData[$volumeKey]) ? (float) $latestData[$volumeKey] : null,
            'periodLow' => empty($lows) ? null : min($lows),
            'periodHigh' => empty($highs) ? null : max($highs),
            'avgVolume' => $volumeCount > 0 ? $totalVolume / $volumeCount : null,
        ];
    }

    /**
     * Calculates the percentage change between the first and last dates.
     *
     * @param array $timeSeries The time series data.
     * @param array $dates Array of dates.
     * @return float Percentage change.
     */
    private function calculatePercentageChange(array $timeSeries, array $dates): float {
        if (count($dates) < 2) {
            return 0;
        }
        $firstDate = $dates[0];
        $lastDate = end($dates);
        if (!isset($timeSeries[$firstDate]) || !isset($timeSeries[$lastDate])) {
            return 0;
        }
        if (!isset($timeSeries[$firstDate]['4. close'], $timeSeries[$lastDate]['4. close'])) {
            return 0;
        }
        $firstPrice = (float) $timeSeries[$firstDate]['4. close'];
        $lastPrice = (float) $timeSeries[$lastDate]['4. close'];
        if ($firstPrice === 0.0) {
            return 0;
        }
        return (($lastPrice - $firstPrice) / $firstPrice) * 100;
    }
}

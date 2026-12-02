<?php
// models/StockModel.php

/**
 * Fetches and processes price history from the Alpha Vantage API.
 */
class StockModel {

    /**
     * @var string API key for Alpha Vantage.
     */
    private $apiKey;

    /**
     * Minimum delay between requests made by this PHP process, in microseconds.
     * Alpha Vantage's free tier allows one request per second.
     *
     * @var int
     */
    private $minimumRequestInterval = 1100000;

    /** @var bool Whether premium intraday requests are explicitly enabled. */
    private $intradayEnabled = false;

    /**
     * @var string Base URL for the Alpha Vantage API.
     */
    private $baseUrl = "https://www.alphavantage.co/query";

    /**
     * Array of available time frames.
     *
     * @var array
     */
    public static $availableTimeFrames = ['5D', '1M', '6M', 'YTD', '1Y', '5Y', 'ALL'];

    /**
     * Constructor loads the API key from configuration.
     */
    public function __construct() {
        $config = require 'config.php';
        $this->apiKey = $config['API_KEY'];
        $this->intradayEnabled = !empty($config['ENABLE_INTRADAY']);
    }

    /** Return the periods supported by this configuration. */
    public function getAvailableTimeFrames() {
        $timeFrames = self::$availableTimeFrames;
        if ($this->intradayEnabled) {
            array_unshift($timeFrames, '1D');
        }
        return $timeFrames;
    }

    public function isIntradayEnabled() {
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
    public function fetchStockData($symbol, $timeFrame = '5D') {
        if ($this->apiKey === '') {
            throw new Exception('Set ALPHA_VANTAGE_API_KEY in your server environment or project .env file.');
        }
        if ($timeFrame === '1D' && !$this->intradayEnabled) {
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
        $timeUnit = $params['timeUnit'];
        $ticks = $params['ticks'];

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
        $data = $this->cachedApiRequest($url, 'series:' . $cacheKey, 900);

        // Map endpoint to the time series key.
        $timeSeriesKeyMap = [
            'TIME_SERIES_INTRADAY' => "Time Series ({$interval})",
            'TIME_SERIES_DAILY' => 'Time Series (Daily)',
            'TIME_SERIES_DAILY_ADJUSTED' => 'Time Series (Daily)',
            'TIME_SERIES_WEEKLY' => 'Weekly Time Series',
            'TIME_SERIES_WEEKLY_ADJUSTED' => 'Weekly Adjusted Time Series',
            'TIME_SERIES_MONTHLY' => 'Monthly Time Series',
            'TIME_SERIES_MONTHLY_ADJUSTED' => 'Monthly Adjusted Time Series',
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
        $latestPrice = floatval($latestData['4. close']);
        // The final result as an array:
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
            'timeUnit'         => $timeUnit,
            'ticks'            => $ticks,
            'volumeKey'        => $volumeKey,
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
    private function curlGet($url) {
        // Enforce the provider's per-second limit across separate PHP requests
        // and concurrent MAMP workers, not only within one page load.
        $lockPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/stock-ticker-av-' . hash('sha256', $this->apiKey) . '.lock';
        $lock = fopen($lockPath, 'c+');
        if ($lock === false) {
            throw new Exception('Could not prepare the Alpha Vantage request limiter.');
        }
        flock($lock, LOCK_EX);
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
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        $output = curl_exec($ch);
        if (curl_errno($ch)) {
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
    private function searchSymbol($query) {
        $url = $this->baseUrl . '?' . http_build_query([
            'function' => 'SYMBOL_SEARCH',
            'keywords' => $query,
            'apikey' => $this->apiKey,
        ]);
        $data = $this->cachedApiRequest($url, 'search:' . strtoupper($query), 86400);
        if (!isset($data['bestMatches']) || count($data['bestMatches']) == 0) {
            return null;
        }
        
        // Prefer an exact symbol match; search ranking may put a related
        // ticker ahead of the requested one (for example AUGC before AUG).
        $match = null;
        foreach ($data['bestMatches'] as $candidate) {
            if (isset($candidate['1. symbol']) && strcasecmp($candidate['1. symbol'], $query) === 0) {
                $match = $candidate;
                break;
            }
        }
        if ($match === null) {
            $match = $data['bestMatches'][0];
        }
        return [
            'symbol' => $match['1. symbol'],
            'name'   => $match['2. name']
        ];
    }

    /** Fetch/cache successful JSON responses for this visitor's session. */
    private function cachedApiRequest($url, $cacheKey, $ttl) {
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

        if (count($_SESSION['stock_api_cache']) >= 30) {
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
     * @return array Parameters including endpoint, interval, timeUnit, and ticks.
     * @throws Exception If the time frame is invalid.
     */
    private function getTimeFrameParams($timeFrame = '5D') {
        // Default parameters.
        $params = [
            'endpoint' => 'TIME_SERIES_DAILY',
            'interval' => '',
            'timeUnit' => 'day',
            'ticks'    => 10,
            'seriesLabel' => 'Daily close'
        ];
        
        switch ($timeFrame) {
            case '1D':
                $params['endpoint'] = 'TIME_SERIES_INTRADAY';
                $params['interval'] = '15min';
                $params['timeUnit'] = 'hour';
                $params['ticks']    = 8;
                $params['seriesLabel'] = '15 minute bars';
                break;
            case '5D':
                $params['endpoint'] = 'TIME_SERIES_DAILY';
                $params['timeUnit'] = 'day';
                $params['ticks']    = 5;
                break;
            case '1M':
                $params['endpoint'] = 'TIME_SERIES_DAILY';
                $params['timeUnit'] = 'day';
                $params['ticks']    = 10;
                break;
            case '6M':
                $params['endpoint'] = 'TIME_SERIES_WEEKLY';
                $params['timeUnit'] = 'month';
                $params['ticks']    = 6;
                $params['seriesLabel'] = 'Weekly close';
                break;
            case 'YTD':
                $params['endpoint'] = 'TIME_SERIES_WEEKLY';
                $params['timeUnit'] = 'month';
                $params['ticks']    = (int) date("n"); // Months since beginning of year.
                $params['seriesLabel'] = 'Weekly close';
                break;
            case '1Y':
                $params['endpoint'] = 'TIME_SERIES_WEEKLY';
                $params['timeUnit'] = 'month';
                $params['ticks']    = 12;
                $params['seriesLabel'] = 'Weekly close';
                break;
            case '5Y':
                $params['endpoint'] = 'TIME_SERIES_WEEKLY';
                $params['timeUnit'] = 'year';
                $params['ticks']    = 5;
                $params['seriesLabel'] = 'Weekly close';
                break;
            case 'ALL':
                $params['endpoint'] = 'TIME_SERIES_MONTHLY';
                $params['timeUnit'] = 'year';
                $params['ticks']    = 20;
                $params['seriesLabel'] = 'Monthly close';
                break;
            default:
                throw new Exception("Invalid time frame: " . $timeFrame);
        }
        return $params;
    }

    private function getRangeLabel($timeFrame) {
        $labels = [
            '1D' => 'Today',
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
    private function getChartDates($allDates, $timeFrame) {
        if (empty($allDates)) {
            return [];
        }

        // The API series is newest first here. Anchor ranges to its newest
        // available observation, so weekends/holidays and delayed feeds do
        // not produce empty or misleading windows.
        $latestDate = new DateTimeImmutable($allDates[0]);
        $startDate = null;
        switch ($timeFrame) {
            case '1D':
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
    private function computeDetailedStats($timeSeries, $allDates, $dates, $volumeKey) {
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
    private function calculatePercentageChange($timeSeries, $dates) {
        if (count($dates) < 2) {
            return 0;
        }
        $firstDate = $dates[0];
        $lastDate = end($dates);
        if (!isset($timeSeries[$firstDate]) || !isset($timeSeries[$lastDate])) {
            return 0;
        }
        $firstPrice = floatval($timeSeries[$firstDate]['4. close']);
        $lastPrice = floatval($timeSeries[$lastDate]['4. close']);
        return (($lastPrice - $firstPrice) / $firstPrice) * 100;
    }
}

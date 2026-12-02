# Stock Portfolio Tracker

A small PHP watchlist for tracking up to ten stock symbols and viewing their historical prices. It uses Alpha Vantage for market data and Chart.js for the price chart. Watchlist entries and API response cache are kept in the PHP session; no database is required.

## Run with MAMP

1. Place this repository at `/Applications/MAMP/htdocs/stock_ticker` (or your configured MAMP document root).
2. Copy `.env.example` to `.env` and add your Alpha Vantage API key, or set `ALPHA_VANTAGE_API_KEY` in the PHP server environment.
3. Start Apache in MAMP and open `http://localhost:8888/stock_ticker/` (adjust the port if your MAMP settings differ). The project root forwards to `public/`.

Environment variables take precedence over `.env`. Intraday data is a premium Alpha Vantage feature and stays disabled unless `ALPHA_VANTAGE_ENABLE_INTRADAY=true` is explicitly configured.

## Documentation

See [the software guide](docs/software-guide.md) for configuration, application structure, request flows, chart periods, and troubleshooting.

## Project layout

```text
app/             MVC controllers, models, views, and configuration
docs/            Setup and architecture documentation
public/          Web entry point and browser assets
index.php        MAMP-friendly redirect into the public entry point
.env             Local credentials (untracked)
```

## Disclaimer

This project is for educational use and does not provide financial advice. Market data availability and request limits are controlled by Alpha Vantage.

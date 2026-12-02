# Stock Portfolio Tracker

A responsive PHP application for searching stocks, organizing a ten-slot watchlist, and exploring market history through interactive charts.

## Features

- Search and validate stock symbols with the Alpha Vantage API.
- Add, replace, and remove stocks from a session-based watchlist.
- View price history across multiple time frames.
- Display open, high, low, close, volume, dividend, and split data.
- Render responsive market charts with Chart.js.
- Separate request handling, data access, and presentation with an MVC-style structure.

## Technology

- PHP
- JavaScript
- HTML and CSS
- Chart.js
- Alpha Vantage REST API

## Run locally

### Requirements

- PHP 7.4 or newer with cURL enabled
- An [Alpha Vantage API key](https://www.alphavantage.co/support/#api-key)

### Setup

```bash
git clone https://github.com/danielTongu/StockPortfolioTracker.git
cd StockPortfolioTracker
```

Provide your API key in the server environment or in a project-root `.env` file. The server environment takes precedence. `.env.example` is a safe template; copy it to `.env` and replace the placeholder. Never commit a real key.

```bash
export ALPHA_VANTAGE_API_KEY="your_api_key_here"
```

Standard API keys use supported daily, weekly, and monthly series. Intraday charts use Alpha Vantage's premium intraday endpoint and are hidden unless the account has access and this flag is enabled:

```text
ALPHA_VANTAGE_ENABLE_INTRADAY=true
```

Without intraday access, new stocks open on the 5D daily chart. The app caches successful symbol and price-history responses for the session and spaces API requests across MAMP requests to reduce duplicate calls and rate-limit errors.

Start the PHP development server:

```bash
php -S localhost:8000
```

Open `http://localhost:8000`.

## Project structure

```text
|-- controllers/       Request and session orchestration
|-- models/            Alpha Vantage API integration and calculations
|-- views/             Reusable PHP page templates
|-- scripts/           Client-side interactions and chart rendering
|-- styles/            Responsive interface styles
|-- config.php         Environment-based API configuration
`-- index.php          Application entry point
```

## Data persistence

The current implementation stores the watchlist in the PHP session. It does not require a database.

## Disclaimer

This project is for educational use and does not provide financial advice. Market data availability and rate limits depend on Alpha Vantage.

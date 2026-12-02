# Software Guide

This guide describes how to run, configure, and maintain the Stock Portfolio Tracker.

## Requirements

- MAMP with Apache and PHP enabled, or PHP 7.4+ with cURL.
- An Alpha Vantage API key for symbol lookup and price history.
- A network connection for Alpha Vantage and the Chart.js CDN.

## Local setup with MAMP

1. Place the project folder in MAMP's document root. The default macOS location is `/Applications/MAMP/htdocs/stock_ticker`.
2. Copy `.env.example` to `.env` in the project root.
3. Set `ALPHA_VANTAGE_API_KEY` in `.env` or in the Apache/PHP process environment.
4. Keep `ALPHA_VANTAGE_ENABLE_INTRADAY` unset or set it to `false` for a standard API key. Set it to `true` only when the key has intraday access.
5. Start Apache in MAMP and open `http://localhost:8888/stock_ticker/`. Use the Apache port configured in MAMP if it differs.

The process environment wins when it contains a non-empty value; otherwise `app/config/config.php` reads the matching project-root `.env` entry. Never commit `.env` or put credentials in browser code. `.env.example` contains placeholders only.

## User flow

```mermaid
flowchart TD
    Browser[Browser] --> Entry[public/index.php]
    Entry --> Controller[app/controllers/StockController]
    Controller -->|Watchlist state| Session[(PHP session)]
    Controller -->|Symbol and period data| Model[app/models/StockModel]
    Model -->|Cached response| Session
    Model -->|Cache miss| AlphaVantage[Alpha Vantage API]
    AlphaVantage --> Model
    Model --> Controller
    Controller -->|Prepared page data| Views[app/views]
    Views --> Browser
    Browser -->|Chart points| ChartJS[Chart.js]
```

### Request lifecycle

1. `public/index.php` starts the session, loads configuration, and dispatches the request to `StockController`. The project-root `index.php` forwards MAMP traffic to this public entry point.
2. `StockController` validates request values, manages the ten-slot session watchlist, and coordinates the view and `StockModel`.
3. `StockModel` searches for an exact symbol, requests the series needed for the selected period, caches successful responses, and calculates period statistics.
4. The controller prepares chart and presentation data for a PHP view. Browser code in `public/assets/scripts/` renders charts and handles interactions; styles and icons are served from `public/assets/`.

### Main user journeys

```mermaid
flowchart LR
    Home[Watchlist] -->|Choose empty slot| Add[Add symbol]
    Home -->|Replace action| Add
    Add -->|Valid symbol| Lookup[Exact symbol lookup]
    Lookup -->|Found| Store[Save in PHP session]
    Store --> Home
    Lookup -->|Error or no exact match| Error[Show actionable error]
    Home -->|Choose filled card| Details[Stock details]
    Details -->|Choose period| Fetch[Get matching series]
    Fetch --> Details
    Details -->|Home| Home
```

## Periods and data behavior

The period order is maintained once in `StockModel::TIME_FRAME_ORDER`: `1D`, `5D`, `1M`, `6M`, `YTD`, `1Y`, `5Y`, `ALL`. When intraday access is unavailable, `1D` remains in that position as a disabled Premium option. Supported periods use the corresponding daily, weekly, or monthly Alpha Vantage series. The selected range is anchored to the latest observation returned by the provider, which handles weekends, market holidays, and delayed data.

The chart and statistics are computed from the same selected observations. The chart tooltip includes open, high, low, close, and volume. Chart colors are read from the CSS theme; chart sizing, point density, tick limits, and formatting values are kept in `public/assets/scripts/constants.js`.

## Project map

| Path | Responsibility |
| --- | --- |
| `public/index.php` | Public front controller and action dispatch |
| `index.php` | MAMP-friendly redirect to the public entry point |
| `app/controllers/StockController.php` | Request validation, session watchlist, view preparation |
| `app/models/StockModel.php` | API access, period mapping, caching, rate limiting, calculations |
| `app/bootstrap.php` | Session security, application root, and HTML escaping helper |
| `app/views/pages/` | Home grid, add form, details and error pages |
| `app/views/partials/` | Shared head, header, and footer templates |
| `app/config/` | Application settings, PHP constants, and environment loading |
| `public/assets/scripts/constants.js` | Shared browser-side chart and formatting constants |
| `public/assets/scripts/stock_details.js` | Chart rendering and tooltip/date formatting |
| `public/assets/scripts/stocks_grid.js` | Home grid click and keyboard interactions |
| `public/assets/scripts/add_stock.js` | Add/replace form cancellation behavior |
| `public/assets/styles/main.css` | Theme tokens and page layouts |

## Maintenance conventions

- Keep the existing palette in the `:root` CSS variables in `public/assets/styles/main.css`; use those variables in components and scripts.
- Keep JavaScript numeric settings and shared browser labels in `public/assets/scripts/constants.js`; load it before scripts that consume it.
- Keep period order and provider-specific period mapping in `StockModel` so the page and data request stay aligned.
- Use `const` by default and `let` only for values that are reassigned. Avoid `var`.
- Use CSS Grid or normal flow for layouts. Do not introduce Flexbox.
- Keep routing in the public front controller, request orchestration in controllers, data/provider rules in models, and output in views. Escape all user/provider text at the HTML boundary with `e()`.
- Keep local secrets out of version control and outside the public asset directory.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| API key missing | Confirm `.env` is in the project root or set `ALPHA_VANTAGE_API_KEY` in Apache's environment. Restart Apache after changing server-level environment settings. |
| Rate limit message | Alpha Vantage enforces account limits. Successful responses are cached for a session and outbound requests are spaced across local PHP workers. Wait for the provider limit to reset before retrying. |
| `1D` is disabled | Intraday is a premium endpoint. Confirm account access before setting `ALPHA_VANTAGE_ENABLE_INTRADAY=true`. |
| Chart library unavailable | Check the browser's network access to the Chart.js CDN, then refresh. |
| Watchlist resets | The current watchlist is session-based; it is not persisted to a database and may reset when the PHP session expires or the browser session changes. |

## Security and scope

The application makes server-side requests to Alpha Vantage so the API key is not sent to the browser. Add and remove forms use session-bound CSRF tokens; output from the provider and request data is escaped at the HTML boundary. Apache rules deny direct access to `app/`, `docs/`, and local environment files. For production, set the web document root directly to the project's `public/` directory, configure HTTPS, and keep `.env` outside any served backup or archive. This project is a watchlist and charting tool, not investment advice.

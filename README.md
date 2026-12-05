# Stock Portfolio Tracker

**Document identifier:** SPT-UG-001
**Version:** 1.2
**Document status:** Project guide
**Intended audience:** End users, local developers, and maintainers
**Last updated:** 2026-12-05

This guide explains how to install, configure, and use the Stock Portfolio Tracker, and how its main software components are organized. It is organized using content areas described by IEEE Std 1063-2001, *IEEE Standard for Software User Documentation*. It is a project guide, not a claim of formal IEEE certification or conformance.

## Contents

1. [Introduction](#1-introduction)
2. [System overview](#2-system-overview)
3. [Concept of operation](#3-concept-of-operation)
4. [Installation and configuration](#4-installation-and-configuration)
5. [Operating procedures](#5-operating-procedures)
6. [Pages and controls](#6-pages-and-controls)
7. [Errors and problem resolution](#7-errors-and-problem-resolution)
8. [Security and limitations](#8-security-and-limitations)
9. [Software structure and maintenance](#9-software-structure-and-maintenance)
10. [Glossary](#10-glossary)
11. [Related information](#11-related-information)

## 1. Introduction

### 1.1 Purpose

This guide explains how to install, configure, and use the Stock Portfolio Tracker, and how its main software components are organized.

### 1.2 Scope

The application provides a session-based watchlist of up to ten stock symbols and a details page with a historical price chart and period statistics. Market data and symbol matches come from Alpha Vantage. Chart.js renders the chart in the browser. The application does not require a database.

### 1.3 Intended readers

- **Watchlist users** add, replace, remove, and inspect stock symbols.
- **Local operators** configure PHP, Apache, and API access.
- **Maintainers** update the MVC application, browser assets, and documentation.

### 1.4 Conventions

UI labels appear in quotation marks. File and directory names use code formatting. Commands and configuration values are shown as code. A required setting is identified as such; optional settings are described as optional.

## 2. System overview

The application runs as a PHP website. The browser sends a request to the public front controller. The controller validates the request and coordinates the model and view. The model obtains and processes market data. The view returns HTML and browser assets render interactive behavior.

### 2.1 Operating environment

- macOS with MAMP, Apache, and PHP, or a compatible PHP and Apache installation.
- PHP 7.4 or later with cURL enabled.
- Network access to Alpha Vantage and the Chart.js CDN.
- An Alpha Vantage API key for symbol lookup and price history.

### 2.2 Application flow

**Figure 1. Application request and response flow**

```mermaid
flowchart TD
    Browser[Browser] --> Entry[public/index.php]
    Entry --> Controller[StockController]
    Controller -->|Watchlist state| Session[(PHP session)]
    Controller -->|Symbol and period request| Model[StockModel]
    Model -->|Cached response| Controller
    Model -->|Cache miss| Provider[Alpha Vantage API]
    Provider --> Model
    Model --> Controller
    Controller -->|Prepared presentation data| Views[PHP views]
    Views --> Browser
    Browser -->|Chart data| Chart[Chart.js]
```

## 3. Concept of operation

### 3.1 User journeys

**Figure 2. UML use case diagram for the main user journeys**

```mermaid
flowchart LR
    User((Watchlist user))
    Provider((Alpha Vantage))
    subgraph App[Stock Portfolio Tracker]
        Manage([Manage watchlist])
        Add([Add stock])
        Replace([Replace stock])
        Remove([Remove stock])
        Inspect([View stock details])
        Period([Choose chart period])
        Search([Resolve symbol])
        History([Retrieve price history])
    end
    User --- Manage
    User --- Add
    User --- Replace
    User --- Remove
    User --- Inspect
    User --- Period
    Add -. "includes" .-> Search
    Replace -. "includes" .-> Search
    Inspect -. "includes" .-> History
    Period -. "includes" .-> History
    Provider --- Search
    Provider --- History
```

**Figure 3. Sequence diagram for adding a stock**

```mermaid
sequenceDiagram
    actor User as Watchlist user
    participant Browser
    participant Controller as StockController
    participant Model as StockModel
    participant Provider as Alpha Vantage
    participant Session as PHP session
    User->>Browser: Choose empty slot and submit symbol
    Browser->>Controller: POST symbol and CSRF token
    Controller->>Controller: Validate request and token
    Controller->>Model: Resolve submitted symbol
    Model->>Provider: Search symbol
    Provider-->>Model: Matching symbols or provider error
    Model-->>Controller: Exact match or failure
    alt Exact symbol match
        Controller->>Session: Save symbol in selected slot
        Session-->>Controller: Updated watchlist
        Controller-->>Browser: Redirect to watchlist
        Browser-->>User: Show updated watchlist
    else No exact match or provider error
        Controller-->>Browser: Return validation/provider error
        Browser-->>User: Show error and allow retry
    end
```

The user can add a symbol in an empty slot, replace a symbol in a filled slot, remove a symbol, or open a stock's details. Adding and replacing require an exact symbol match. Viewing details and changing the chart period load the corresponding price history. Provider errors and unmatched symbols are shown to the user.

### 3.2 Watchlist behavior

The watchlist contains ten slots stored in the PHP session. Selecting an empty slot opens the add form. Selecting a filled card opens its details. The close control removes a stock; the replace control opens the replacement form. Add and remove operations use POST requests with session-bound CSRF tokens.

### 3.3 Chart periods

The period controls appear in this order: `1D`, `5D`, `1M`, `6M`, `YTD`, `1Y`, `5Y`, `ALL`. `1D` is an intraday premium option and is disabled unless intraday access is explicitly enabled. The other periods use daily, weekly, or monthly observations as appropriate. The selected range is anchored to the latest observation returned by the provider, accounting for weekends, market holidays, and delayed data.

Chart points and displayed statistics use the same selected observations. Chart tooltips show available open, high, low, close, and volume fields. Data fields unavailable from a given provider series are shown as unavailable rather than fabricated.

## 4. Installation and configuration

### 4.1 Local installation with MAMP

1. Put the project in MAMP's document root. The default macOS location is `/Applications/MAMP/htdocs/stock_ticker`.
2. Copy `.env.example` to `.env` in the project root.
3. Set the required `ALPHA_VANTAGE_API_KEY` in `.env` or in the PHP/Apache process environment.
4. Leave `ALPHA_VANTAGE_ENABLE_INTRADAY` unset or set it to `false` for a standard API key. Set it to `true` only when the account permits the intraday endpoint.
5. Start Apache in MAMP and open `http://localhost:8888/stock_ticker/`. Use the Apache port configured in MAMP if it differs.

### 4.2 Configuration precedence

A non-empty server environment value takes precedence. If it is absent or empty, `app/config/config.php` reads the corresponding value from the project-root `.env` file. `.env.example` contains placeholders only. Do not commit `.env` or place credentials in browser code.

| Setting | Required | Description |
| --- | --- | --- |
| `ALPHA_VANTAGE_API_KEY` | Yes | API credential used for server-side provider requests. |
| `ALPHA_VANTAGE_ENABLE_INTRADAY` | No | Explicitly enables the `1D` premium intraday period when set to `true`. |

## 5. Operating procedures

### 5.1 Add a stock

1. On the watchlist, select an empty slot.
2. Enter the stock symbol in the add form.
3. Select the form's submit control.
4. If the symbol resolves to an exact provider match, the application saves it in the selected slot and returns to the watchlist. Otherwise, review the displayed error and correct the symbol or retry later.

### 5.2 View stock details

1. Select a filled stock card outside its close and replace controls.
2. Review the price chart and summary statistics.
3. Select a period to load data for that range.
4. Use the home control to return to the watchlist.

### 5.3 Replace or remove a stock

- To replace a symbol, select the card's replace control, enter the new symbol, and submit.
- To remove a symbol, select the card's close control. The application removes the entry and returns to the watchlist.

## 6. Pages and controls

| Page | Purpose | Main controls |
| --- | --- | --- |
| Watchlist | Display the ten stock slots. | Stock card, add slot, replace, remove, home/navigation. |
| Add/replace | Enter a symbol for a selected slot. | Symbol field, submit, cancel/close. |
| Stock details | View selected-period price chart and statistics. | Period selector, chart, home. |
| Error | Explain a failed request or invalid action. | Error message, exit/navigation. |

## 7. Errors and problem resolution

| Message or symptom | Resolution |
| --- | --- |
| API key missing | Confirm `.env` is in the project root or set `ALPHA_VANTAGE_API_KEY` in the PHP/Apache environment. Restart Apache after changing server-level settings. |
| Alpha Vantage rate limit | Wait for the provider's limit to reset. The application caches successful responses and spaces outbound API calls across local PHP workers. |
| `1D` is disabled | Intraday access requires an eligible Alpha Vantage plan. Confirm account access before setting `ALPHA_VANTAGE_ENABLE_INTRADAY=true`. |
| No exact symbol match | Check the ticker spelling and provider-supported exchange suffix. The application requires an exact match to avoid saving a different security. |
| Chart library unavailable | Check browser network access to the Chart.js CDN and reload the details page. |
| Watchlist resets | Watchlist state is session-based and may reset when the PHP session expires or the browser session changes. |

## 8. Security and limitations

The API key is used by PHP and is not sent to browser scripts. Add and remove forms use session-bound CSRF tokens. Request values are validated, and provider or user text is escaped at the HTML output boundary. Apache rules restrict direct access to application code, documentation, and local environment files.

For production, configure the web document root to the project's `public/` directory, enable HTTPS, and keep `.env` outside served backups and archives. Watchlist state is not persisted in a database. Market data availability and request limits are controlled by Alpha Vantage. The application does not provide investment advice.

## 9. Software structure and maintenance

### 9.1 MVC project map

| Path | Responsibility |
| --- | --- |
| `public/index.php` | Public front controller and request dispatch. |
| `index.php` | MAMP-friendly redirect to the public entry point. |
| `app/controllers/StockController.php` | Request validation, session watchlist, and view preparation. |
| `app/models/StockModel.php` | API access, period mapping, caching, rate limiting, and calculations. |
| `app/bootstrap.php` | Application root, session security, and HTML escaping helper. |
| `app/views/pages/` | Watchlist, add form, details, and error pages. |
| `app/views/partials/` | Shared head, header, and footer templates. |
| `app/config/` | Application configuration and PHP constants. |
| `public/assets/scripts/constants.js` | Shared browser-side chart and formatting constants. |
| `public/assets/scripts/` | Browser interactions and chart rendering. |
| `public/assets/styles/main.css` | Theme tokens and page layouts. |

### 9.2 Maintenance conventions

- Preserve the existing palette in the `:root` CSS variables in `public/assets/styles/main.css` and reuse those variables.
- Keep JavaScript numeric settings and shared browser labels in `public/assets/scripts/constants.js`.
- Keep period order and provider-specific period mapping in `StockModel`.
- Use `const` by default and `let` for reassigned values. Do not use `var`.
- Use CSS Grid or normal document flow for layout; do not introduce Flexbox.
- Keep dispatch in the public front controller, request orchestration in controllers, provider and data rules in models, and output in views.
- Escape dynamic HTML using `e()` at the output boundary.
- Keep local credentials out of version control and outside public assets.

### 9.3 Source checks

Run these checks after changing application code:

```sh
find app public -name '*.php' -exec php -l {} \;
for file in public/assets/scripts/*.js; do node --check "$file"; done
git diff --check
```

The repository does not currently define an automated test suite. These commands check PHP and JavaScript syntax and whitespace; they do not exercise provider responses or browser behavior.

## 10. Glossary

| Term | Definition |
| --- | --- |
| API | Application programming interface used by the server to request provider data. |
| CSRF token | Session-bound value used to verify that a form submission originated from the application. |
| Front controller | Public entry point that dispatches incoming web requests. |
| Intraday | Price observations recorded within a trading day. |
| MVC | Model–View–Controller separation of data/provider logic, presentation, and request coordination. |
| Period | User-selected time range displayed by the chart. |
| Session | Server-managed state associated with a browser session. |

## 11. Related information

1. IEEE, *IEEE Standard for Software User Documentation*, IEEE Std 1063-2001. [IEEE Xplore record](https://ieeexplore.ieee.org/document/974401).
2. Alpha Vantage, *API Documentation*. [https://www.alphavantage.co/documentation/](https://www.alphavantage.co/documentation/).
3. Chart.js, *Documentation*. [https://www.chartjs.org/docs/](https://www.chartjs.org/docs/).

## Run with MAMP

1. Place this repository at `/Applications/MAMP/htdocs/stock_ticker` (or your configured MAMP document root).
2. Copy `.env.example` to `.env` and add your Alpha Vantage API key, or set `ALPHA_VANTAGE_API_KEY` in the PHP server environment.
3. Start Apache in MAMP and open `http://localhost:8888/stock_ticker/` (adjust the port if your MAMP settings differ). The project root forwards to `public/`.

Environment variables take precedence over `.env`. Intraday data is a premium Alpha Vantage feature and stays disabled unless `ALPHA_VANTAGE_ENABLE_INTRADAY=true` is explicitly configured.

## Project layout

```text
app/             MVC controllers, models, views, and configuration
public/          Web entry point and browser assets
index.php        MAMP-friendly redirect into the public entry point
.env             Local credentials (untracked)
```

## Disclaimer

This project is for educational use and does not provide financial advice. Market data availability and request limits are controlled by Alpha Vantage.

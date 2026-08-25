# Product Manager — Laravel CRUD, API & SPA Authentication

A Laravel 12 application that manages a product catalog through two parallel interfaces:

1. A traditional server-rendered **Blade CRUD** for managing products in a browser.
2. A **JSON API** protected by two independent authentication strategies — bearer-token auth (for mobile apps / third-party clients) and session-based SPA auth (for a first-party single-page frontend) — with role- and permission-based access control on the write endpoints.

The project is intentionally structured to demonstrate both authentication patterns side by side using [Laravel Sanctum](https://laravel.com/docs/sanctum) for tokens/sessions and [Spatie's `laravel-permission`](https://spatie.be/docs/laravel-permission) package for roles and permissions.

---

## Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Data Model](#data-model)
- [Requirements](#requirements)
- [Installation](#installation)
- [Environment Configuration](#environment-configuration)
- [Database & Seeding](#database--seeding)
- [Running the Application](#running-the-application)
- [Web Interface (Blade CRUD)](#web-interface-blade-crud)
- [API Reference](#api-reference)
  - [Token-Based Authentication](#token-based-authentication)
  - [SPA (Session-Based) Authentication](#spa-session-based-authentication)
  - [Products API](#products-api)
- [Roles & Permissions](#roles--permissions)
- [CORS & Sanctum Configuration](#cors--sanctum-configuration)
- [Testing](#testing)
- [Frontend Assets](#frontend-assets)

---

## Features

- **Full product CRUD** — create, read, update, and delete products, available both as HTML pages and as JSON endpoints.
- **Two independent authentication flows against the same API**, so the app can serve both a decoupled SPA and external/mobile clients from one codebase:
  - **Bearer token auth** — `POST /api/register` and `POST /api/login` return a Sanctum personal access token that clients attach to the `Authorization: Bearer <token>` header on subsequent requests.
  - **SPA session auth** — `POST /api/spa/register` and `POST /api/spa/login` authenticate against Laravel's `web` session guard and issue a session cookie instead of a token, following Sanctum's SPA authentication pattern (CSRF cookie + session cookie, no token ever touches client-side storage).
- **Role-based access control** on the API — only users with the `admin` role (via the `manage products` permission) can create, update, or delete products through the API; any authenticated user can read them.
- **Automatic role assignment** — every user who registers through the token-based `/api/register` endpoint is assigned the `customer` role by default.
- **Session-fixation protection** — the SPA auth controller regenerates the session ID on login/register and rotates the CSRF token on logout.
- **Server-rendered admin UI** for products, built with Blade templates and a small hand-rolled CSS stylesheet (no JS framework), including flash messages, validation error display, and a JS-based delete confirmation prompt.
- **SQLite by default** for zero-configuration local development.

## Tech Stack

| Layer                | Technology |
|-----------------------|------------|
| Framework             | Laravel 12 (PHP ^8.2) |
| Authentication        | Laravel Sanctum ^4.0 (tokens + SPA sessions) |
| Authorization         | `spatie/laravel-permission` ^6.25 (roles & permissions) |
| Database (default)    | SQLite (`database/database.sqlite`) — swappable via `.env` |
| Frontend build        | Vite 7, Tailwind CSS 4 (`@tailwindcss/vite`) |
| HTTP client (JS)      | Axios |
| Templating            | Blade |
| Testing               | PHPUnit 11 |
| Dev tooling           | Laravel Pint (style), Laravel Pail (log tailing), Laravel Sail (optional Docker env) |

## Project Structure

```
app/
  Http/
    Controllers/
      ProductController.php        # Web (Blade) CRUD controller
      Api/
        AuthController.php         # Token-based register/login/logout
        ProductController.php      # JSON product CRUD
      Spa/
        SpaAuthController.php      # Session-based register/login/logout
    Requests/
      StoreProductRequest.php      # API validation for creating a product
      UpdateProductRequest.php     # API validation for updating a product
  Models/
    Product.php                    # name, qty, price, description
    User.php                       # HasApiTokens, HasRoles, guard pinned to "sanctum"

database/
  migrations/                      # users, cache, jobs, products, personal_access_tokens, permission tables
  seeders/
    DatabaseSeeder.php             # calls RolePermissionSeeder, creates a test user
    RolePermissionSeeder.php       # creates roles/permissions + a default admin user

resources/
  views/
    layouts/app.blade.php          # shared layout: flash messages, error list, delete-confirm script
    Products/
      index.blade.php              # product listing table
      create.blade.php             # product creation form
      edit.blade.php               # product edit form
  css/app.css                      # source stylesheet (built via Vite)

routes/
  web.php                          # Blade CRUD routes (session/cookie auth via browser)
  api.php                          # Token auth, SPA auth, and Products JSON API

config/
  sanctum.php                      # stateful domains for SPA cookie auth
  permission.php                   # spatie/laravel-permission configuration
  cors.php                         # CORS rules for /api/* and /sanctum/csrf-cookie
```

## Data Model

### `products`

| Column        | Type            | Notes                    |
|---------------|-----------------|---------------------------|
| `id`          | bigint, PK       | auto-increment            |
| `name`        | string           | required                  |
| `qty`         | integer          | required, `min:0`         |
| `price`       | decimal(8,2)     | required, `min:0`         |
| `description` | text, nullable   | optional                  |
| `created_at` / `updated_at` | timestamps | |

### `users`

Standard Laravel users table (`id`, `name`, `email`, `password`, `remember_token`, timestamps) plus the columns added by Sanctum (`personal_access_tokens` pivot table) and `laravel-permission` (`model_has_roles`, `model_has_permissions` pivot tables). The `User` model:

- Uses `HasApiTokens` (Sanctum) to issue/revoke personal access tokens.
- Uses `HasRoles` (Spatie) for role/permission checks.
- Overrides `guardName()` to always resolve roles/permissions against the **`sanctum`** guard, regardless of the default guard configured in `config/auth.php`, since all authorization in this app happens on API requests authenticated via Sanctum.

### Roles & Permissions (seeded)

| Role       | Permission          | Guard     |
|------------|----------------------|-----------|
| `admin`    | `manage products`    | `sanctum` |
| `customer` | *(none)*              | `sanctum` |

## Requirements

- PHP **8.2+** with the extensions Laravel needs (`pdo_sqlite` if using the default database, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`).
- [Composer](https://getcomposer.org/) 2.x
- Node.js 18+ and npm (for building/serving frontend assets via Vite)
- A database — SQLite works out of the box; MySQL/PostgreSQL/etc. can be configured via `.env`.

## Installation

```bash
# 1. Install PHP dependencies
composer install

# 2. Copy the environment file and generate an application key
cp .env.example .env
php artisan key:generate

# 3. Create the SQLite database file (skip if using MySQL/Postgres)
touch database/database.sqlite   # on Windows: use `type nul > database\database.sqlite` or create the empty file manually

# 4. Run migrations and seed roles/permissions + demo users
php artisan migrate --seed

# 5. Install JS dependencies
npm install
```

> A `composer setup` script is also provided, which chains steps 1–5 (minus the SQLite file creation) into a single command: `composer run setup`.

## Environment Configuration

Key variables in `.env` (see `.env.example` for the full list):

| Variable | Default | Purpose |
|---|---|---|
| `APP_URL` | `http://localhost` | Base URL of the app; also used to derive the default Sanctum stateful domain. |
| `DB_CONNECTION` | `sqlite` | Change to `mysql`/`pgsql` and set `DB_HOST`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` to use another database. |
| `SESSION_DRIVER` | `database` | Required for the SPA session-cookie auth flow to persist sessions. |
| `SANCTUM_STATEFUL_DOMAINS` | *(unset)* | Falls back to `localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1` plus the current app URL/port — see [`config/sanctum.php`](config/sanctum.php). Add your SPA's dev/production host here if it differs. |

## Database & Seeding

Running `php artisan migrate --seed` (or `php artisan db:seed` after migrating) executes `DatabaseSeeder`, which:

1. Calls `RolePermissionSeeder`, which:
   - Creates the `manage products` permission (guard: `sanctum`).
   - Creates the `admin` and `customer` roles (guard: `sanctum`) and grants `manage products` to `admin`.
   - Creates (or reuses, via `firstOrCreate`) a default admin account and assigns it the `admin` role:
     - **email:** `admin@example.com`
     - **password:** `password123`
2. Creates a plain test user via the model factory:
   - **email:** `test@example.com` (random factory-generated password — no role assigned by default)

Because both steps use `firstOrCreate`, the seeder is safe to re-run without creating duplicates.

## Running the Application

The simplest way to run everything (HTTP server, queue listener, log tailer, and Vite dev server) concurrently:

```bash
composer run dev
```

This runs, in parallel:
- `php artisan serve` — the app at `http://127.0.0.1:8000`
- `php artisan queue:listen` — background queue worker
- `php artisan pail` — live log tailing in the terminal
- `npm run dev` — Vite dev server with hot module reloading

Alternatively, run the pieces individually:

```bash
php artisan serve      # HTTP server
npm run dev             # Vite dev server (in a separate terminal)
```

For a production-style asset build:

```bash
npm run build
```

## Web Interface (Blade CRUD)

Server-rendered pages for managing products, using standard Laravel session/CSRF protection (`web` middleware group). No authentication is currently required to reach these routes — they are intended as a simple internal admin UI.

| Method | URI | Name | Description |
|---|---|---|---|
| GET | `/` | — | Landing page (`welcome.blade.php`) |
| GET | `/product` | `product.index` | List all products |
| GET | `/product/create` | `product.create` | Show the "add product" form |
| POST | `/product` | `product.store` | Create a product |
| GET | `/product/{product}/edit` | `product.edit` | Show the "edit product" form |
| PUT | `/product/{product}/update` | `product.update` | Update a product |
| DELETE | `/product/{product}/destroy` | `product.destroy` | Delete a product |

**Validation** (applied inline in `ProductController`): `name` required; `qty` required numeric; `price` required, up to 2 decimal places; `description` optional.

**UX details:**
- Successful create/update/delete actions redirect back to the product list with a flash `success` message, rendered at the top of the layout.
- Validation failures redirect back with the errors bag, rendered as a list under "Please fix the following:".
- The delete button is wrapped in a form with a `data-confirm` attribute; a small inline script intercepts the submit event and shows a native `confirm()` dialog before allowing the delete to proceed.

## API Reference

All API routes live under `/api` (see [`routes/api.php`](routes/api.php)) and return JSON. The API supports **two separate, non-overlapping authentication mechanisms** that both ultimately rely on Sanctum's `auth:sanctum` guard — a request is authenticated either by a valid bearer token *or* by a valid Sanctum-recognized session cookie, whichever is present.

### Token-Based Authentication

Intended for mobile apps and third-party/server-to-server clients that store a token themselves and send it explicitly on every request.

| Method | URI | Auth required | Description |
|---|---|---|---|
| POST | `/api/register` | No | Register a new user, assign the `customer` role, and return a Sanctum token |
| POST | `/api/login` | No | Verify credentials and return a Sanctum token |
| GET | `/api/user` | Bearer token | Return the authenticated user |
| POST | `/api/logout` | Bearer token | Revoke the token used for the current request |

**Register** — `POST /api/register`

Request body:
```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "SecurePassw0rd!",
  "password_confirmation": "SecurePassw0rd!"
}
```
Response `201`:
```json
{
  "user": { "id": 1, "name": "Jane Doe", "email": "jane@example.com", "...": "..." },
  "roles": ["customer"],
  "token": "1|abcdef123456..."
}
```

**Login** — `POST /api/login`

Request body: `{ "email": "...", "password": "..." }`

Response `200`:
```json
{
  "user": { "...": "..." },
  "roles": ["customer"],
  "permissions": [],
  "token": "2|ghijkl789..."
}
```
Response `401` on bad credentials: `{ "message": "The provided credentials are incorrect." }`

**Using the token** — send it on every subsequent request:
```
Authorization: Bearer 1|abcdef123456...
```

**Logout** — `POST /api/logout` (requires the bearer token) revokes *only the token used to authenticate the current request*, so other active sessions/tokens for the same user are unaffected.

### SPA (Session-Based) Authentication

Intended for a first-party single-page app served from a trusted origin, following [Sanctum's SPA authentication flow](https://laravel.com/docs/sanctum#spa-authentication). No token is ever issued or exposed to JavaScript — authentication is carried entirely by an HttpOnly session cookie, which mitigates XSS-based token theft.

**Client-side flow:**
1. `GET /sanctum/csrf-cookie` (provided automatically by Sanctum) to obtain the `XSRF-TOKEN` cookie.
2. Send the `X-XSRF-TOKEN` header (most HTTP clients, e.g. Axios, do this automatically from the cookie) on all subsequent state-changing requests.
3. Call the endpoints below with `credentials: 'include'` (or Axios's `withCredentials: true`) so cookies are sent/received.

| Method | URI | Auth required | Description |
|---|---|---|---|
| POST | `/api/spa/register` | No (+ CSRF cookie) | Register a user and log them into the session immediately |
| POST | `/api/spa/login` | No (+ CSRF cookie) | Authenticate against the `web` guard and start a session |
| POST | `/api/spa/logout` | Session | Log out, invalidate the session, and rotate the CSRF token |
| GET | `/api/spa/user` | Session | Return the currently authenticated user |
| GET | `/api/spa/secret` | Session | Sample protected endpoint for verifying the session auth works end-to-end |

**Register** — `POST /api/spa/register`
```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "SecurePassw0rd!",
  "password_confirmation": "SecurePassw0rd!"
}
```
Response `201`: `{ "message": "Registered and logged in successfully", "user": { "...": "..." } }` — the response also carries a fresh session cookie.

**Login** — `POST /api/spa/login`
```json
{ "email": "jane@example.com", "password": "SecurePassw0rd!" }
```
Response `200`: `{ "message": "Logged in successfully", "user": { "...": "..." } }`. On failure, a `422` validation error is thrown with `{ "email": ["The provided credentials are incorrect."] }`.

**Logout** — `POST /api/spa/logout` logs out of the `web` guard, invalidates the session, and regenerates the CSRF token so the old one cannot be replayed.

### Products API

Read access requires any authenticated user (token **or** session); write access additionally requires the `manage products` permission (granted to the `admin` role only).

| Method | URI | Auth | Permission | Description |
|---|---|---|---|---|
| GET | `/api/products` | `auth:sanctum` | — | List all products |
| GET | `/api/products/{product}` | `auth:sanctum` | — | Show a single product |
| POST | `/api/products` | `auth:sanctum` | `manage products` | Create a product |
| PUT | `/api/products/{product}` | `auth:sanctum` | `manage products` | Update a product |
| DELETE | `/api/products/{product}` | `auth:sanctum` | `manage products` | Delete a product |

**Validation** (`StoreProductRequest` / `UpdateProductRequest`):

| Field | Rules |
|---|---|
| `name` | required, string |
| `qty` | required, integer, min 0 |
| `price` | required, numeric, min 0 |
| `description` | nullable, string |

**Create** — `POST /api/products`
```json
{ "name": "Wireless Mouse", "qty": 25, "price": 19.99, "description": "Ergonomic 2.4GHz mouse" }
```
Response `201` — the created product as JSON, including `id` and timestamps.

**List** — `GET /api/products` → `200` with a JSON array of all products.

**Show** — `GET /api/products/{product}` → `200` with the product, or `404` if it doesn't exist.

**Update** — `PUT /api/products/{product}` → `200` with the updated product.

**Delete** — `DELETE /api/products/{product}` → `204 No Content`.

A request to a write endpoint from a user without the `manage products` permission receives a `403 Forbidden` from Spatie's `permission` middleware, applied per-guard as `permission:manage products,sanctum` in `routes/api.php`.

## Roles & Permissions

Authorization is handled by `spatie/laravel-permission`, pinned to the `sanctum` guard (see `User::guardName()`), meaning role/permission checks are consistent whether the request was authenticated via bearer token or SPA session — both ultimately pass through `auth:sanctum`.

- **`admin`** — has the `manage products` permission; can create, update, and delete products via the API.
- **`customer`** — the default role assigned on token-based registration; can read products but not modify them.

Middleware aliases registered in `bootstrap/app.php` for convenience in routes:
- `role` → `Spatie\Permission\Middleware\RoleMiddleware`
- `permission` → `Spatie\Permission\Middleware\PermissionMiddleware`
- `role_or_permission` → `Spatie\Permission\Middleware\RoleOrPermissionMiddleware`

To promote a user to admin manually (e.g. via `php artisan tinker`):
```php
$user = App\Models\User::where('email', 'someone@example.com')->first();
$user->assignRole('admin');
```

## CORS & Sanctum Configuration

- `bootstrap/app.php` enables `$middleware->statefulApi()`, which activates Sanctum's stateful-request detection for the `api` middleware group — requests originating from a domain listed in `sanctum.stateful` are authenticated via session cookie instead of requiring a token.
- `config/sanctum.php` — the stateful domains list defaults to `localhost`, `localhost:3000`, `127.0.0.1`, `127.0.0.1:8000`, `::1`, plus whatever host/port the app is currently running on. Override with the `SANCTUM_STATEFUL_DOMAINS` env variable if your SPA is served from a different origin.
- `config/cors.php` — CORS is enabled for `api/*` and `sanctum/csrf-cookie` paths, with all methods, origins, and headers allowed by default. **If you serve the SPA from a separate origin in production, set `allowed_origins` to that specific origin and `supports_credentials` to `true`**, since cookie-based auth requires the browser to be explicitly allowed to send credentials cross-origin.

## Testing

The project ships with PHPUnit configured via `phpunit.xml` (SQLite in-memory-friendly setup, `.env.testing`-style overrides for `APP_ENV`, `CACHE_STORE`, `DB_CONNECTION`, etc.).

Run the full suite:
```bash
php artisan test
# or
composer run test
```

`composer run test` additionally clears the config cache first (`artisan config:clear`) to avoid stale configuration bleeding into the test run.

Test suites live under:
- `tests/Feature/` — HTTP/integration-style tests (boots the framework, hits routes)
- `tests/Unit/` — isolated unit tests

## Frontend Assets

- Built with **Vite** and **Tailwind CSS v4** (`@tailwindcss/vite` plugin, configured in `vite.config.js`).
- `resources/css/app.css` / `public/css/app.css` provide the hand-styled classes used throughout the Blade views (`.page`, `.card`, `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.form-group`, `.form-control`, `.alert`, `.table-wrap`, `.empty-state`, `.row-actions`, etc.) — no external CSS framework classes are used directly in the markup.
- `resources/js/app.js` and `resources/js/bootstrap.js` set up Axios as `window.axios` with the `X-Requested-With: XMLHttpRequest` header applied by default — the standard Laravel starting point for any JS-driven interactions. A consumer building a JS-driven SPA against the `/api/spa/*` endpoints would still need to enable `withCredentials` (or equivalent) itself so the CSRF and session cookies are sent cross-request.

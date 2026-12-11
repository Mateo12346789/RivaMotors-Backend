# Riva Motors backend

The JSON API behind the Riva Motors car dealership: PHP 8.2+, Laravel 12, MySQL, Eloquent and Laravel Sanctum.
It follows the frontend team's API documentation (`/api/v1/...`). Payments are simulated.

## How a request travels

```
GET /api/v1/cars.json
  → routes/api.php                          which controller method handles the address
  → app/Http/Controllers/CarController.php  checks the request, builds the JSON answer
  → app/Repositories/CarRepository.php      the database queries
  → app/Models/Car.php                      one class per table (Eloquent)
  → MySQL
```

## Where things are

| Folder / file | What is in it |
|---|---|
| `routes/api.php` | Every API address, grouped by who may use it |
| `app/Http/Controllers/` | One controller per resource. `Controller.php` is the parent with the shared parts: answer and error format, login check, permissions, the car format |
| `app/Repositories/` | The queries and transactions, one class per resource (`CarRepository`, `SaleRepository`, ...) |
| `app/Models/` | One small Eloquent class per table (`Car` → table `Cars`) |
| `app/Http/Middleware/CommunicationLog.php` | Request id, safety headers and the API log |
| `bootstrap/app.php` | Turns every error into the JSON error format of the documentation |
| `config/` | Only our own settings: `dealership.php` (addresses in answers), `cors.php`, `database.php` (UTC), `logging.php` (API log). Everything else uses Laravel's defaults |
| `database/migrations/` | The database tables |
| `database/seeders/` | Roles and permissions (`PermissionsSeeder`), demo data (`DemoSeeder`) |
| `public/api/openapi.yaml` | The OpenAPI description, shown as Swagger UI at `/api-docs` |
| `tests/Feature/` | Automatic tests (`php artisan test`) |
| `postman/` | Postman requests for trying the API by hand |
| `doc/` | Database diagram, the local sample logins, and the old Word guide (still describes the plain-PHP version) |

`vendor/`, `storage/` and `bootstrap/cache/` belong to Laravel; you normally don't edit them.

## Run it locally

```
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=PermissionsSeeder
php artisan serve
```

Then open http://localhost:8000/api/v1/index.json and http://localhost:8000/api-docs.

- **Mac (MAMP):** PHP is not on PATH; use `/Applications/MAMP/bin/php/php8.3.30/bin/php` instead of `php`, and `/Applications/MAMP/bin/php/php8.3.30/bin/php /Applications/MAMP/bin/php/composer install` for Composer. Put your MySQL user and password in `.env`.
- **Windows (XAMPP):** use `C:\xampp\php\php.exe` instead of `php`. `Start-Demo.ps1` sets up a separate demo database (`riva_demo`, port 3307) with three demo cars; the logins end up in `.demo-credentials.txt`.
- **First admin on an empty database:** `php artisan dealership:admin you@example.com` (it asks for the password).

## Existing database

`php artisan migrate` works on the existing `car_dealership` database: it skips the tables that exist and only adds what is missing (Sanctum's login tokens, the buyer columns for checkout). Back up first, and never run `migrate:fresh` on it.

## Good to know

- **Login:** `POST /api/v1/login` returns a token like `1|abc...`; send it as `Authorization: Bearer <token>`. Tokens last 7 days, logout ends the current one. Login and register allow 10 tries a minute per visitor. Behind a proxy that only it can reach the API through (like the frontend in Docker), set `TRUSTED_PROXIES=*` so the visitor's own address (`X-Forwarded-For`) counts, not the proxy's.
- **Checkout needs no account:** the buyer's details are sent with `POST /api/v1/sales` and saved with the sale, as the API documentation says. When a customer is logged in (Bearer token), the sale is also linked to their account and shows in their `sales.json`.
- **Adding a car:** the car belongs to the salesman who adds it. An admin can give it to a member of the sales team with `"salesman_id"`.
- **Links in answers** (car pages, sample photos, `self`) point to the frontend's live site, as the API documentation says. Change it with `PUBLIC_LINK_BASE_URL` in `.env`. Uploaded photos are served by this backend (`APP_URL`).
- **Logs:** `storage/logs/communication-YYYY-MM-DD.log` has one line per API request (no bodies, passwords, tokens or card data), kept 14 days. Admins read it through `GET /api/v1/logs.json` (permission `view_logs`; filter with `date`, `status` such as `4xx`, `method` and `limit`). Errors go to `storage/logs/laravel.log`.
- **Tests** run on an in-memory SQLite database and never touch MySQL.

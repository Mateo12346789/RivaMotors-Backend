# Car dealership backend

PHP/MySQL backend implementing the [Riva Motors API documentation](https://dk129213.github.io/FrontEndProject/api-docs/).
The downloaded source contract is [api/openapi.yaml](api/openapi.yaml). No frontend build is required.

## Setup

Requires PHP 8+ with PDO MySQL, mbstring and fileinfo, and MySQL 8+.

For a **new database**, import the complete schema once:

```sh
mysql -u root -p < script.sql
```

For an **existing database**, keep its data and apply only migrations that have not already been applied,
in order: `migrations/001_add_guest.sql`, `migrations/002_dealership_tables.sql`, then
`migrations/003_public_api.sql`. The new migration adds car metadata and assigns existing cars stable
`car-{id}` slugs. Do not apply migration 003 after a fresh import of `script.sql`; its columns are already included.

Set the connection and API URL in `app/config/config.ini`, or override them with environment variables:

```sh
export DB_DSN='mysql:host=127.0.0.1;port=8889;dbname=car_dealership;charset=utf8mb4'
export DB_USER=root
export DB_PASSWORD='your-local-password'
export API_BASE_URL='http://localhost:8000'
php -S localhost:8000 router.php
```

For MAMP/Apache, enable `mod_rewrite` and allow `.htaccess` overrides, and use
`API_BASE_URL=http://localhost:8888/BackendTeam` (or set `base_url` in the INI file).
The supplied `.htaccess` routes API requests and blocks private source/configuration files.
`WEBSITE_URL` optionally overrides the live website URL used for page links and catalogue image paths.
Use the development router when running PHP's built-in server; it blocks private files too.

The schema creates the existing demo admin, salesman and guest accounts. Change their demo passwords
before exposing management routes outside a local development environment.

## Public v1 API

No authentication is required. JSON responses use UTF-8 and allow any CORS origin.
There are no public endpoints for listing buyers or sales.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/index.json` | API information and endpoints |
| GET | `/api/v1/cars.json` | Search stock, including reserved cars by default |
| GET | `/api/v1/cars/{slug}.json` | Details, images, equipment, extras and finance example |
| GET | `/api/v1/cars/{slug}/additions.json` | Active extras offered for a car |
| GET | `/api/v1/cars/{slug}/finance.json` | Finance quote at 6.9% APR |
| GET | `/api/v1/additions.json` | Active extras catalogue |
| GET | `/api/v1/filters.json` | Stock filter options, counts and ranges |
| POST | `/api/v1/sales` | Simulated checkout |

```sh
curl 'http://localhost:8000/api/v1/cars.json?fuel=hybrid,electric&max_price=30000&sort=price_asc'
curl 'http://localhost:8000/api/v1/cars/car-1/finance.json?deposit_percent=30&months=36'
```

Read a car's `slug` from the stock response before requesting details. Filters combine with AND:
`brand` (case insensitive), `body`, `fuel` (comma separated), `gearbox`, `condition`, `min_price`,
`max_price`, `max_mileage`, and `year_from`. `status` accepts `for_sale`, `available`, `reserved`,
`sold`, or `all`; `sort` accepts `newest`, `price_asc`, `price_desc`, `mileage_asc`, or `year_desc`.
Finance accepts deposit percentages 0–50 and terms of 24, 36, 48, 60 or 72 months.

Prices in v1 are whole euros including 25% VAT. Existing management prices retain their decimal
precision in MySQL; v1 rounds them to whole euros for display, filtering, and checkout.
Money and IDs are JSON numbers, timestamps include a timezone, and links are absolute.
Errors use `{"error":{"code":"invalid_query","message":"...","details":{...}}}`.
Unexpected failures return a generic `500 server_error`, with diagnostic details only in the server log.

### Checkout

```sh
curl -X POST 'http://localhost:8000/api/v1/sales' \
  -H 'Content-Type: application/json' \
  -d '{"car":"car-1","additions":[],"buyer":{"first_name":"Ana","last_name":"Horvat","email":"ana@example.com","phone":"+385 98 000 2201"},"payment":{"card_number":"4242 4242 4242 4242","exp_month":12,"exp_year":2099,"cvc":"123"}}'
```

Use an available car's actual slug. Field validation runs before stock lookup, then availability,
offered extras, and payment. `4242 4242 4242 4242` succeeds; `4000 0000 0000 0002` returns
`402 payment_declined`. Invalid input, unsupported extras, missing cars and unavailable cars return
the documented 422, 404 and 409 errors. Prices and VAT are calculated on the server.
Duplicate extra IDs are charged once. Only card brand and last four digits are returned.

**Checkout follows the documented simulation exactly:** no money moves, card numbers/CVCs are never
saved, and the returned sale has `stored: false`. It does not insert a buyer or sale, or change car
availability. The `Location` header identifies the simulated sale; there is no public sale retrieval endpoint.
The existing authenticated management sale workflow continues to save purchases separately.

## Existing management API

Session authentication and `index.php?route=...` endpoints remain available for cars, uploads, extras,
favorites, sales and user administration. Login is `POST index.php?route=login` with form fields
`email` and `password`; keep the session cookie for subsequent requests. Permission checks still apply.

Car create/update accepts the existing fields plus optional `variant`, `colour`, `engine`, `drivetrain`,
`previous_owners`, `consumption`, `cutout_url`, and an `equipment` array of strings.
New cars receive a unique `{brand}-{model}-{year}-{id}` slug, which remains stable when edited.
Omitting optional fields during an update preserves their current values.
Associate supported extras using `POST index.php?route=car/additions&id={id}` with `{"addition_ids":[1,5]}`.
This mapping determines checkout eligibility, including wallboxes for electric cars.

## Checks

Run the isolated integration suite and source checks:

```sh
python3 tests/api_v1_test.py
python3 tests/lint.py
postman collection lint postman/collections/riva-motors
postman collection run postman/collections/riva-motors --env-var base_url=http://localhost:8000 --no-report-events
```

The Python suite uses only the standard library. It starts the real PHP server against a temporary
SQLite copy of `script.sql`, seeds known stock, exercises every public operation and its error cases,
then deletes its test database. Set `PHP_BIN` if PHP is not on PATH; MAMP PHP is detected automatically.
The Postman requests run against your chosen server and expect at least one available car.

To check MySQL, load `script.sql` and `tests/fixtures.sql` into a **disposable** database, start the
backend against it, then run `API_TEST_URL=http://localhost:8000 python3 tests/api_v1_test.py`.
Use a fresh fixture database for that suite because it asserts exact stock counts.
`BASE=http://localhost:8000/index.php bash tests/api_test.sh` checks the existing management workflow
and **adds** test users, cars, images, extras and a sale; it needs curl and jq.
Never run fixture imports or management smoke tests against production data.

`MYSQL_TEST_SOCKET=/path/to/disposable-mysql.sock python3 tests/migration_test.py` checks the HTTP API
against MySQL, fresh installation and upgrade from the previous schema. It uses randomly named test databases and
removes those databases after verification. `MYSQL_BIN`, `MYSQL_TEST_USER` and MySQL's `MYSQL_PWD`
may supply a local test client/user/password; do not commit credentials.

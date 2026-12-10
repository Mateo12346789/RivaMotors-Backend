# Riva Motors backend

This backend uses PHP 8.2+, Laravel 12, MySQL, Eloquent ORM, JSON, Laravel Sanctum, Postman and OpenAPI 3.0. Existing `/api/v1` routes and response envelopes are preserved. Payments are simulated.

## Backend API and local demonstration

This project is backend-only. The separate frontend team builds all customer and staff screens. Protected staff endpoints support inventory, images, additions, sales and account management; administrators and salespeople retain their existing permissions.

For a separate local demonstration with XAMPP installed, run `powershell -ExecutionPolicy Bypass -File .\Start-Demo.ps1` from this folder. The script starts a loopback-only MariaDB instance on port 3307 if needed, creates the separate `riva_demo` database, applies migrations and seeds demo vehicles. It does not use or change the configured dealership database. The login details are generated in `.demo-credentials.txt`, which is ignored by Git. Keep the terminal open while using `http://127.0.0.1:8000/api-docs`. Ctrl+C stops the web server; the local database remains running for later use.

For your real database, use the normal setup below and create the first staff account using `php artisan dealership:admin your-email@example.com`. The command prompts for a password without putting it into shell history.

API communication logs are stored as daily JSON logs in `storage/logs/communication-YYYY-MM-DD.log`, retained for fourteen days. Entries contain request ID, route, method, status, timing and actor ID. Passwords, tokens, cookies, request bodies and payment fields are excluded. API responses expose `X-Request-ID` for correlation.

See `docs/INTEGRATION.md` for the shared frontend acceptance flow and `docs/SDLC-Group-2.md` for the development-process draft. The SDLC's team-reflection section requires the students' own experiences and actual collaboration details before submission.

## Run locally

Install dependencies with `composer install` if `vendor/` is missing. Copy `.env.example` to `.env` only for a new checkout, then run `php artisan key:generate`. The migrated local copy already has an application key.

Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL` and `WEBSITE_URL` in `.env`. Start MySQL and create the configured empty database if needed. Then run:

```powershell
php artisan migrate
php artisan db:seed --class=PermissionsSeeder
php artisan serve
```

If PHP is not on PATH, use `C:\xampp\php\php.exe` in place of `php`. Open `http://localhost:8000/api/v1/index.json` and `http://localhost:8000/api-docs`. Swagger UI loads pinned assets from a CDN; the OpenAPI specification is available locally at `/openapi.json`.

For Apache, set the document root to this project's **public** directory and enable URL rewriting. Never expose the project root: it contains configuration and source files. Laravel writes logs under `storage/logs`. Set `APP_DEBUG=false` outside local development.

## Existing databases

Back up the database before migrating. The baseline migration skips existing dealership tables and creates missing tables; it does not drop data or create sample accounts. Existing databases must already have the complete legacy schema, including the previous public API and account/equipment changes. Old SQL scripts were archived outside this project; new installations use database/migrations only. Laravel adds its migrations and Sanctum token tables. Do not rerun the old SQL migrations or use `migrate:fresh` on an existing database. Automatic rollback of the dealership baseline is deliberately disabled.

Public checkout follows the supplied Riva Motors API contract: send buyer details without signing in. The guest-checkout migration makes Sales.buyer_id nullable and adds immutable buyer snapshot columns. Old sales continue to read their existing account details. No customer account is created by checkout. Existing password hashes, roles, users, vehicles and sales remain compatible. Old custom API tokens no longer authenticate; users must log in again. Sanctum returns an opaque token such as `1|...`; clients must store and send the entire value as `Authorization: Bearer <token>`. Tokens expire after seven days. Logout revokes the current token. Role permissions remain database-driven.

## Development

- `routes/api.php`: original dealership API routes under Laravel.
- `app/Http/Controllers`: request validation, authorization and JSON contracts.
- `app/Models`: Eloquent entities mapped to existing table names.
- `app/Repositories`: Eloquent queries and transactional writes; query builder handles composite-key pivot tables.
- `database/migrations`: database schema and Sanctum tokens.
- `postman`: existing manual API checks. Set `base_url` and use a newly issued Sanctum token.
- `public/openapi.json`: endpoint parameters, request bodies and response/error documentation.

Run `php artisan test`. Tests use an isolated in-memory SQLite database and cover API contracts and authorization without touching the configured MySQL database. MySQL deployment must also be verified against a separate MySQL test database before production use.

Only permissions and roles are seeded by default. Buyer accounts are optional extensions and are not needed for checkout. Use `dealership:admin` for the first administrator. Demo accounts are only created by the explicitly invoked, local-only DemoSeeder.


Public link fields use PUBLIC_LINK_BASE_URL (default https://dk129213.github.io/FrontEndProject), matching the supplied document. Uploaded photos retain absolute backend URLs because their files are stored here. The documented /api/openapi.yaml path and /openapi.json serve the same OpenAPI specification; the YAML path uses JSON syntax, which is valid YAML 1.2.


## Files to work with

- routes/api.php lists the endpoints.
- app/Http/Controllers validates requests and returns JSON.
- app/Repositories contains queries and transactions.
- app/Models maps records to database tables.
- database/migrations is the only active database schema history.
- tests/Feature contains the actual backend and contract tests.
- postman and public/openapi.json describe how the frontend team calls the API.

vendor, bootstrap and storage are framework/runtime directories. Keep them, but you normally do not edit their files. Configuration files remain because Laravel services rely on their defaults. No application frontend is included.

Unused starter tests, the default factory, and old SQL scripts were moved to: C:\Users\Amina\Desktop\backend\BackendTeam-cleanup-backup-20261210-202720

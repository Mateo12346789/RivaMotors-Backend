# Riva Motors – Backend (Group 2)

Backend for the car dealership project: the **API** the website (Group 1) uses, and the **backoffice** where the owner and the salesmen manage cars and sales.

| Part | Where | What it does |
|------|-------|--------------|
| Public website API | `/api/v1/...` → `app/controller/ApiController.php` | Cars, filters, additions, finance, simulated checkout |
| Backoffice JSON routes | `index.php?route=...` → `app/controller/*` | Login, roles and permissions, car/sale/addition/user management |
| **Backoffice web app** | `backoffice/` | The screens the owner uses: dashboard, cars, photos, sales, additions, users, logs |
| API documentation | `doc/openapi.yaml`, shown at `backoffice/api-docs.php` | Every endpoint, parameter, error code and example |
| Tests | `postman/`, `doc/test-cases.md` | 34 + 12 Postman requests and 30 manual test cases |

---

## 1. Set up the database (once)

1. Start **MAMP** and click **Open WebStart page** → **Tools** → **phpMyAdmin**.
2. Click the **Import** tab → **Choose File** → pick `script.sql` → click **Import** (bottom right).
   This creates the `car_dealership` database, the roles and the test accounts.
3. Import `migrations/004_sample_data.sql` the same way. This adds 8 cars, 7 additions and photos, so the website has something to show.
   You can import it again later; rows that already exist are skipped.
4. *(Optional)* Import `migrations/005_audit_log.sql`. The backoffice also creates this table by itself the first time it runs.

The database settings are in `app/config/config.ini` (MAMP: host `127.0.0.1`, port `8889`, user `root`).

## 2. Start the API and the backoffice

Open **Terminal**, go to the project folder (`cd ` then drag the folder into the Terminal window, press Enter), and start the API:

```
php -S localhost:8000 router.php
```

Open a **second** Terminal window (⌘N), go to the same folder, and start the backoffice:

```
php -S localhost:8001 backoffice/router.php
```

| Open in the browser | What |
|---|---|
| http://localhost:8000/api/v1/cars.json | The API (Group 1's website calls this) |
| http://localhost:8001 | **The backoffice** |
| http://localhost:8001/api-docs.php | API documentation (no login needed) |

> **Using MAMP's Apache instead?** Put the project in MAMP's `htdocs` folder and open
> `http://localhost:8888/<project folder>/backoffice/`. You don't need the second Terminal then.

### Test accounts

| Role | Email | Password | Can do |
|------|-------|----------|--------|
| Admin (owner) | `admin@admin.com` | `123456` | Everything: all cars and sales, additions, users, logs |
| Salesman | `salesman@salesman.com` | `123456` | Own cars and the sales of own cars |
| Customer | register on `index.php?route=register` | | Buy a car; cannot open the backoffice |

Change these passwords before showing the project to anyone outside the team.

## 3. What the backoffice does

* **Dashboard**: cars for sale, reserved and sold; pending sales; revenue; latest sales; top salesmen (admin).
* **Cars**: list with filters, add and edit every field (with checks and clear error messages), pick which additions the car offers, add photos by URL or upload them, choose the main photo, delete cars (refused if the car has sales).
* **Sales**: all sales, or by status; open a sale to see the buyer, car, additions and total; **Complete** (car becomes sold) or **Cancel** (car goes back on sale); **Download CSV** for Excel.
* **Additions** (admin): add, edit and hide extras. Old sales keep the price they were bought for.
* **Users** (admin): create salesmen, change roles, delete accounts. Admins cannot lock themselves out, and buyers with sales are kept.
* **Logs** (admin): the communication and error log, with filters and counts for the last 24 hours.

### Security in the backoffice

| Threat | Protection |
|--------|------------|
| Password guessing | 5 wrong passwords for one email from one IP → locked for 15 min, logged |
| Session theft or fixation | New session id after login, `HttpOnly` + `SameSite` cookie, logout after 30 min idle |
| Forged forms (CSRF) | Secret token in every form, checked on every POST |
| Script injection (XSS) | Everything printed is escaped with `h()` |
| SQL injection | Only the models' prepared statements are used |
| Wrong role / another salesman's data | Permission checked on every page, ownership checked on every car and sale |
| Fake image upload | Real file content checked (JPG/PNG/WEBP only, max 5 MB), random file names |
| Clickjacking | `X-Frame-Options: DENY` |
| Server errors | Friendly page with an error number; full details only in Logs |

## 4. Run the tests

**Postman:** **Import** → pick `postman/riva-motors-backoffice.postman_collection.json` → right-click the collection → **Run collection** → **Run**. All 62 checks should be green. Run it with the API on `localhost:8000` and the sample data loaded.
The public API tests are in `postman/collections/riva-motors/` (64 checks).

**Terminal** (needs Node.js): `npx newman run postman/riva-motors-backoffice.postman_collection.json`

Manual test cases for the backoffice screens are in `doc/test-cases.md`.

## 5. Folder map

```
index.php, router.php          entry point and router for the API / JSON routes
app/controller/                 JSON route controllers + ApiController (public /api/v1)
app/model/                      SQL lives here only (prepared statements)
  AuditLogModel.php             communication / error log
  StatsModel.php                dashboard numbers
  BackofficeCarModel.php        extra car queries (extends CarModel)
backoffice/                     the backoffice web app
  includes/                     bootstrap (session, CSRF, errors, logging), layout, car rules
  assets/backoffice.css
  router.php                    lets php -S run the backoffice on its own port
migrations/                     001–003 schema changes, 004 sample data, 005 log table
doc/openapi.yaml                API documentation (OpenAPI 3)
doc/test-cases.md               test case table for the report
postman/                        Postman collections
```

## 6. Known limitation

`POST /api/v1/sales` (the website checkout) validates the order and simulates the payment, but it **does not save the sale yet** (it answers `"stored": false`).
Sales made through `index.php?route=sale/create` are saved and show up in the backoffice. To show website orders too, `ApiController::sale()` has to call `SaleModel::create()`.
The `Sales` table also needs columns for a buyer without an account, because `buyer_id` must point to a user right now.

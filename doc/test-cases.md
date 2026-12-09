# Test cases – Group 2 (Backoffice + API)

Three groups of tests:

| Group | How it runs | File |
|-------|-------------|------|
| **A. Public website API** (`/api/v1`) | Postman, automatic | `postman/collections/riva-motors/` (existing, 12 requests, 64 checks) |
| **B. Backoffice JSON routes** (`index.php?route=`) | Postman, automatic | `postman/riva-motors-backoffice.postman_collection.json` (34 requests, 62 checks) |
| **C. Backoffice web app** (`backoffice/`) | By hand in the browser | this document, section C |

Result of the last run (9 Dec 2026, local MariaDB + `php -S`, sample data loaded): **A 64/64 passed, B 62/62 passed, C 30/30 passed.**

---

## B. Backoffice JSON routes (Postman)

Run: Postman → Import → `postman/riva-motors-backoffice.postman_collection.json` → right-click the collection → **Run collection** → **Run**.
Or in a terminal: `newman run postman/riva-motors-backoffice.postman_collection.json`

| ID | Test | Expected |
|----|------|----------|
| TC-B01 | List cars without logging in | 401, `You must be logged in` |
| TC-B02 | GET on a POST-only route | 405 |
| TC-B03 | Unknown route | 404 |
| TC-B04 | Log in as salesman | 302 to `route=salesman` |
| TC-B05 | Salesman lists cars | 200, only `available` cars |
| TC-B06 | Filter `max_price=25000` | 200, every price ≤ 25000 |
| TC-B07 | One car | 200, has `images` and `additions` |
| TC-B08 | Car id 999999 | 404 |
| TC-B09 | Create car with only a brand | 422, names the missing field |
| TC-B10 | Create car with price −100 | 422 |
| TC-B11 | Create a valid car | 201, slug `fiat-panda-2021-<id>`, status `available` |
| TC-B12 | New car appears in the list | the backoffice change is visible right away |
| TC-B13 | Update the price | 200, price 8990 |
| TC-B14 | Set two additions for the car | 200, 2 additions |
| TC-B15 | Salesman opens users | 403 |
| TC-B16 | Salesman creates an addition | 403 |
| TC-B17 | Log out | 302 |
| TC-B18 | Register a new customer | 302 to login |
| TC-B19 | Customer logs in | 302 to `route=user` |
| TC-B20 | Customer tries to add a car | 403 |
| TC-B21 | Customer buys the test car + 1 addition | 201, `pending`, total = car + addition |
| TC-B22 | Buy the same car again | 409 (car is reserved) |
| TC-B23 | Customer lists their sales | 200, the new sale is listed |
| TC-B24 | Log out | 302 |
| TC-B25 | Log in as admin | 302 to `route=admin` |
| TC-B26 | Admin lists all sales | the sale is there and `pending` |
| TC-B27 | Delete a car that has a sale | 409 (sales history must stay) |
| TC-B28 | Admin cancels the sale | 200, `cancelled`, car for sale again |
| TC-B29 | Complete a cancelled sale | 409 |
| TC-B30 | Admin lists users | 200, no `password_hash` in the answer |
| TC-B31 | Admin creates an addition | 201 |
| TC-B32 | Admin hides the addition | 200, `is_active` = 0 |
| TC-B33 | Admin changes their own role | 403 (cannot lock themselves out) |
| TC-B34 | Log out | 302 |

---

## C. Backoffice web app (by hand)

Start: `php -S localhost:8001 backoffice/router.php` from the project folder, open http://localhost:8001

| ID | Steps | Expected | Result |
|----|-------|----------|--------|
| TC-C01 | Open any page without logging in | Sent to the login page | Pass |
| TC-C02 | Log in with a wrong password | "Wrong email or password", `login.failed` in Logs | Pass |
| TC-C03 | Wrong password 6 times for one email | "Too many failed attempts", other accounts can still log in | Pass |
| TC-C04 | Log in with a customer account | "This account is a customer account…" | Pass |
| TC-C05 | Log in as admin | Dashboard with stock and sales numbers | Pass |
| TC-C06 | Cars → filter Status = Sold | Only sold cars | Pass |
| TC-C07 | Add a car with an empty form | Every required field is marked red, nothing is saved | Pass |
| TC-C08 | Add a car with year 1800, price −5, VIN "abc" | A clear message under each field | Pass |
| TC-C09 | Add a valid car with 2 additions ticked | Saved, slug made, additions linked | Pass |
| TC-C10 | Change the price of a car | Saved; Logs show `price: old → new` | Pass |
| TC-C11 | Add a photo by URL | Photo shown, first photo becomes the main photo | Pass |
| TC-C12 | Upload a PNG photo, tick "main photo" | Saved in `public/uploads`, it becomes the main photo | Pass |
| TC-C13 | Upload a PHP file renamed to `.png` | Refused: "must be a JPG, PNG or WEBP" | Pass |
| TC-C14 | Make another photo the main photo, delete the old one | Main photo moves, file deleted from disk | Pass |
| TC-C15 | Delete a car that has a sale | Refused, car stays | Pass |
| TC-C16 | Sales → open a pending sale | Buyer, car, additions and total | Pass |
| TC-C17 | Complete the sale | Sale completed + paid, car sold | Pass |
| TC-C18 | Complete it again | "Only pending sales can be changed" | Pass |
| TC-C19 | Cancel another pending sale | Sale cancelled, car available again | Pass |
| TC-C20 | Download CSV | File opens in Excel with č/ć/š correct | Pass |
| TC-C21 | Additions → add, edit price, hide | Works, hidden additions are greyed out | Pass |
| TC-C22 | Addition with an empty name / price "abc" | Field messages, nothing saved | Pass |
| TC-C23 | Addition named `<script>alert(1)</script>` | Shown as text, no popup (XSS escaped) | Pass |
| TC-C24 | Users → create a salesman | Account created | Pass |
| TC-C25 | Create a user with an email that exists | "This email already has an account" | Pass |
| TC-C26 | Change your own role / delete yourself | Refused | Pass |
| TC-C27 | Delete a customer who bought a car | Refused, account kept for sales history | Pass |
| TC-C28 | Log in as the new salesman, open Users | 403 page, `access.denied` logged | Pass |
| TC-C29 | Salesman opens another salesman's car / sale by changing the id in the URL | Refused, logged | Pass |
| TC-C30 | Send a form without the CSRF token (e.g. from Postman) | 400 "This form expired…", `security.csrf` logged | Pass |

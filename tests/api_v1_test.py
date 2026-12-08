"""Exercise the real PHP HTTP API with an isolated SQLite copy of script.sql.

No third-party packages or running database needed. For MySQL coverage, first
load script.sql and tests/fixtures.sql into a disposable database, start PHP,
then run with API_TEST_URL=http://127.0.0.1:8000. Never point at production.
"""
import copy
from datetime import datetime, timezone
import json
import os
from pathlib import Path
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlparse
from urllib.request import Request, urlopen

from lint import ROOT, php_binary

CHECKS = 0
VISITED = set()


def check(condition, message):
    global CHECKS
    CHECKS += 1
    if not condition:
        raise AssertionError(message)


def request(base, path, method="GET", data=None, expected=200, raw=None):
    VISITED.add((method, re.sub(r"/cars/(?!\.json)[a-z0-9-]+(?=/|\.json)", "/cars/{slug}", path.split("?")[0])))
    body = json.dumps(data).encode() if data is not None else raw
    req = Request(base + path, data=body, method=method, headers={"Content-Type": "application/json", "Origin": "https://example.test"})
    try:
        response = urlopen(req, timeout=5)
    except HTTPError as error:
        response = error
    with response:
        content = response.read()
        check(response.status == expected, f"{method} {path}: expected {expected}, got {response.status}: {content!r}")
        if path.startswith("/api/v1/"):
            check(response.headers.get("Access-Control-Allow-Origin") == "*", f"CORS missing on {path}")
            check("Set-Cookie" not in response.headers, "Public API must not create sessions")
        if expected == 204:
            check(content == b"", "OPTIONS must have no response body")
            return None, response.headers
        check("application/json" in response.headers.get("Content-Type", ""), f"JSON content type on {path}")
        result = json.loads(content)
        if expected >= 400:
            check(isinstance(result["error"], dict), "Structured error object")
            check(isinstance(result["error"]["code"], str) and isinstance(result["error"]["message"], str), "Error code and message")
        return result, response.headers


def run(base):
    car_path = "/api/v1/cars/volkswagen-golf-2022"
    info, _ = request(base, "/api/v1/index.json")
    check(info["name"] == "Riva Motors API" and len(info["endpoints"]) == 7, "API index")
    result, _ = request(base, "/api/v1/cars.json")
    cars = result["data"]
    check(result["meta"] == {"total": 5, "sort": "newest", "filters": {}, "status": "for_sale"}, "List metadata")
    check([c["id"] for c in cars] == [1005, 1003, 1002, 1001, 1006], "Default ordering includes reserved and excludes sold")
    required = {"id", "slug", "brand", "model", "title", "production_year", "condition", "mileage_km", "engine_type",
                "transmission", "horsepower", "car_category", "price", "status", "images", "links"}
    for car in cars:
        check(required <= car.keys(), "Required car summary fields")
        check(type(car["id"]) is int and type(car["price"]["amount"]) is int, "Integer IDs and money")
        check(car["price"]["currency"] == "EUR" and car["price"]["vat_rate"] == 25 and car["price"]["vat_included"] is True, "VAT included")
        check(datetime.fromisoformat(car["listed_at"]).tzinfo is not None, "Timestamp timezone")
        check(urlparse(car["links"]["self"]).scheme in ("http", "https"), "Absolute links")
        check(not {"salesman_id", "password_hash", "email"} & car.keys(), "Summary contains only public fields")

    queries = [
        ({"brand": "vOlKsWaGeN"}, [1001]),
        ({"body": "saloon"}, [1003]),
        ({"fuel": "hybrid,electric", "sort": "price_asc"}, [1002, 1003]),
        ({"gearbox": "manual"}, [1001, 1006]),
        ({"condition": "new"}, [1005]),
        ({"min_price": 19000, "max_price": 25000, "max_mileage": 32000, "year_from": 2022}, [1002, 1001]),
        ({"brand": "Škoda"}, [1005, 1006]),
        ({"status": "available", "sort": "price_desc"}, [1005, 1001, 1002, 1006]),
        ({"status": "all", "sort": "mileage_asc"}, [1005, 1003, 1002, 1001, 1006, 1004]),
        ({"status": "sold"}, [1004]),
        ({"status": "reserved"}, [1003]),
        ({"sort": "year_desc"}, [1005, 1003, 1002, 1001, 1006]),
        ({"brand": "missing"}, []),
        ({"brand": "' OR 1=1 --"}, []),
    ]
    for query, ids in queries:
        result, _ = request(base, "/api/v1/cars.json?" + urlencode(query))
        check([c["id"] for c in result["data"]] == ids, f"Filters {query}")
        check(result["meta"]["total"] == len(ids), "Filtered total")
    for query in ["sort=bad", "fuel=steam", "fuel=hybrid,", "gearbox=CVT", "condition=old", "body=sedan",
                  "status=bad", "max_price=-1", "min_price=1.5", "year_from=1989", "max_mileage[]=3", "brand[]=BMW", "sort="]:
        result, _ = request(base, "/api/v1/cars.json?" + query, expected=422)
        check(result["error"]["code"] == "invalid_query", f"Invalid query {query}")
        check(isinstance(result["error"]["details"], dict), "Query details")

    result, _ = request(base, car_path + ".json")
    car = result["data"]
    check(car["vin"] == "WVWZZZCDZNW118305" and car["equipment"] == ["Digital cockpit", "Lane assist"], "Car details")
    check(car["salesperson"] == {"id": 2, "name": "Salesman Salesman"}, "Public salesperson name")
    check(car["images"]["main"].endswith("/1.jpg") and car["images"]["gallery"][0].endswith("/1.jpg"), "Primary image ordering")
    check(len(car["images"]["gallery"]) == 2 and car["images"]["cutout"].endswith("cutout.webp"), "Gallery and cutout")
    check({a["id"] for a in car["additions"]} == {1, 5}, "Only active offered extras")
    result, _ = request(base, "/api/v1/cars/skoda-kodiaq-2026.json")
    check(result["data"]["salesperson"] is None and result["data"]["equipment"] == [], "Optional metadata")
    result, _ = request(base, "/api/v1/additions.json")
    check(result["meta"]["total"] == 3 and {a["id"] for a in result["data"]} == {1, 5, 7}, "Active catalogue")
    result, _ = request(base, car_path + "/additions.json")
    check(result["meta"] == {"car": "volkswagen-golf-2022", "total": 2}, "Per-car extra metadata")
    result, _ = request(base, "/api/v1/cars/tesla-model-3-2024/additions.json")
    check([a["id"] for a in result["data"]] == [7], "Electric car extras come from supported extras")

    result, _ = request(base, car_path + "/finance.json")
    quote = result["data"]
    check(quote["monthly_payment"] == 370 and quote["total_payable"] == 26880 and quote["total_interest"] == 3480, "Documented finance example")
    result, _ = request(base, car_path + "/finance.json?deposit_percent=30&months=36")
    check(result["data"]["monthly_payment"] == 505 and result["data"]["total_payable"] == 25200, "Custom finance example")
    for deposit in (0, 50):
        for months in (24, 36, 48, 60, 72):
            result, _ = request(base, car_path + f"/finance.json?deposit_percent={deposit}&months={months}")
            q = result["data"]
            expected = int(q["loan_amount"] * (0.069 / 12) / (1 - (1 + 0.069 / 12) ** -months) + 0.5)
            check(q["monthly_payment"] == expected and q["total_payable"] == q["deposit"] + months * expected, "Amortization boundaries")
    for query in ["months=12", "months[]=60", "deposit_percent=51", "deposit_percent=-1", "deposit_percent=20.1"]:
        result, _ = request(base, car_path + "/finance.json?" + query, expected=422)
        check(result["error"]["code"] == "invalid_query", "Finance validation")
    for suffix in (".json", "/additions.json", "/finance.json"):
        result, _ = request(base, "/api/v1/cars/missing" + suffix, expected=404)
        check(result["error"]["code"] == "car_not_found", "Missing car")

    result, _ = request(base, "/api/v1/filters.json")
    filters = result["data"]
    check(result["meta"]["cars_for_sale"] == 5, "Filter count includes reserved stock")
    check(filters["price"] == {"min": 18000, "max": 45000, "currency": "EUR"}, "Price bounds exclude sold")
    check(filters["production_year"] == {"min": 2021, "max": 2026}, "Year bounds")
    for key in ("makes", "body", "fuel", "gearbox", "condition"):
        check(sum(item["count"] for item in filters[key]) == 5, f"Filter facet counts: {key}")

    sale = {"car": "volkswagen-golf-2022", "additions": [1, 5],
            "buyer": {"first_name": "Ana", "last_name": "Horvat", "email": "ana@example.com", "phone": "+385 98 000 2201"},
            "payment": {"card_number": "4242 4242 4242 4242", "exp_month": 12,
                        "exp_year": datetime.now(timezone.utc).year + 1, "cvc": "123"}}
    variants = [
        ("buyer", None), ("buyer", []), ("buyer", {**sale["buyer"], "email": "bad"}),
        ("buyer", {**sale["buyer"], "phone": "123"}), ("buyer", {**sale["buyer"], "first_name": ["Ana"]}),
        ("buyer", {**sale["buyer"], "last_name": "x" * 61}),
        ("payment", None), ("payment", {**sale["payment"], "card_number": "4242424242424241"}),
        ("payment", {**sale["payment"], "card_number": "0000000000000000"}),
        ("payment", {**sale["payment"], "card_number": 4242424242424242}),
        ("payment", {**sale["payment"], "exp_month": 0}), ("payment", {**sale["payment"], "exp_month": 13}),
        ("payment", {**sale["payment"], "exp_year": 2020}), ("payment", {**sale["payment"], "cvc": "12"}),
        ("payment", {**sale["payment"], "cvc": 123}), ("payment", {**sale["payment"], "exp_year": "2029"}),
        ("additions", None), ("additions", "1,5"), ("additions", {"one": 1}), ("additions", [True]), ("additions", ["1"]),
        ("car", []), ("car", ""),
    ]
    for key, value in variants:
        invalid = {**sale, key: value}
        result, _ = request(base, "/api/v1/sales", "POST", invalid, expected=422)
        check(result["error"]["code"] == "validation_failed", f"Invalid sale field {key}: {value!r}")
        check("4242424242424242" not in json.dumps(result) and "cvc\": \"123" not in json.dumps(result), "No card data in errors")
    for raw in (b'{"car":', b'[]', b'null', b'42', b''):
        result, _ = request(base, "/api/v1/sales", "POST", raw=raw, expected=422)
        check(result["error"]["code"] == "validation_failed", "Invalid JSON body")
    result, _ = request(base, "/api/v1/sales", "POST", {**sale, "car": "missing"}, expected=404)
    check(result["error"]["code"] == "car_not_found", "Checkout missing stock")
    for slug in ("tesla-model-3-2024", "bmw-320-2020"):
        result, _ = request(base, "/api/v1/sales", "POST", {**sale, "car": slug}, expected=409)
        check(result["error"]["code"] == "car_unavailable", "Checkout unavailable stock")
    for ids in ([7], [9], [999]):
        result, _ = request(base, "/api/v1/sales", "POST", {**sale, "additions": ids}, expected=422)
        check(result["error"]["code"] == "addition_not_offered" and result["error"]["details"]["additions"] == ids, "Unsupported extras")
    declined = {**sale, "payment": {**sale["payment"], "card_number": "4000 0000 0000 0002"}}
    result, _ = request(base, "/api/v1/sales", "POST", declined, expected=402)
    check(result["error"]["code"] == "payment_declined", "Declined card")
    result, _ = request(base, "/api/v1/sales", "POST", {**declined, "car": "missing"}, expected=404)
    check(result["error"]["code"] == "car_not_found", "Stock validation precedes payment")
    result, _ = request(base, "/api/v1/sales", "POST", {**declined, "additions": [7]}, expected=422)
    check(result["error"]["code"] == "addition_not_offered", "Extra validation precedes payment")
    result, headers = request(base, "/api/v1/sales", "POST", sale, expected=201)
    created = result["data"]
    check(created["status"] == "requested" and created["payment_status"] == "paid" and created["stored"] is False, "Documented simulated sale")
    check(created["total_price"] == 24385 and created["vat_included"] == 4877 and created["base_car_price"] == 23400, "Trusted server total and VAT")
    check(created["card"] == {"brand": "visa", "last4": "4242"}, "Only card brand and last four returned")
    check("4242 4242" not in json.dumps(result) and "cvc" not in json.dumps(result), "Card number and CVC absent")
    check(headers["Location"].endswith("/api/v1/sales/" + created["id"]), "Created sale Location")
    check(datetime.fromisoformat(created["requested_at"]).tzinfo is not None, "Sale timezone")
    check(created["buyer"] == sale["buyer"], "Buyer shape")
    result, _ = request(base, "/api/v1/sales", "POST", {**sale, "additions": [1, 1, 5], "total_price": 1}, expected=201)
    check(result["data"]["total_price"] == 24385 and len(result["data"]["additions"]) == 2, "Duplicate extras and untrusted price")
    minimal = copy.deepcopy(sale)
    del minimal["additions"]
    result, _ = request(base, "/api/v1/sales", "POST", minimal, expected=201)
    check(result["data"]["total_price"] == 23400 and result["data"]["additions"] == [], "Optional extras")
    result, _ = request(base, car_path + ".json")
    check(result["data"]["status"] == "available", "Simulation does not reserve stock")

    for method in ("GET", "PUT", "PATCH", "DELETE"):
        result, headers = request(base, "/api/v1/sales", method, expected=405)
        check(result["error"]["code"] == "method_not_allowed" and headers["Allow"] == "POST, OPTIONS", "Protected sales methods")
    result, _ = request(base, "/api/v1/cars.json", "POST", {}, expected=405)
    check(result["error"]["code"] == "method_not_allowed", "Read-only stock endpoint")
    request(base, "/api/v1/cars.json", "OPTIONS", expected=204)
    request(base, "/api/v1/sales", "OPTIONS", expected=204)
    result, _ = request(base, "/api/v1/missing.json", expected=404)
    check(result["error"]["code"] == "not_found", "Unknown endpoint")
    request(base, "/app/config/config.ini", expected=404)

    spec = (ROOT / "api/openapi.yaml").read_text()
    paths = re.findall(r"^  (/api/v1/[^:]+):$", spec, re.M)
    for path in paths:
        check(("POST" if path == "/api/v1/sales" else "GET", path) in VISITED, f"Published operation exercised: {path}")
    return len(paths)


if __name__ == "__main__":
    external = os.environ.get("API_TEST_URL")
    if external:
        paths = run(external.rstrip("/"))
    else:
        with tempfile.TemporaryDirectory(prefix="riva-api-") as temp:
            db_path = Path(temp) / "test.sqlite"
            schema = (ROOT / "script.sql").read_text()
            schema = re.sub(r"^CREATE DATABASE.*?;|^USE .*?;", "", schema, flags=re.M)
            schema = schema.replace("INT AUTO_INCREMENT PRIMARY KEY", "INTEGER PRIMARY KEY AUTOINCREMENT")
            schema = schema.replace(" ON UPDATE CURRENT_TIMESTAMP", "").replace("INSERT IGNORE", "INSERT OR IGNORE")
            with sqlite3.connect(db_path) as db:
                db.executescript(schema)
                db.executescript((ROOT / "tests/fixtures.sql").read_text())
            with socket.socket() as sock:
                sock.bind(("127.0.0.1", 0))
                port = sock.getsockname()[1]
            base = f"http://127.0.0.1:{port}"
            env = {**os.environ, "DB_DSN": f"sqlite:{db_path}", "DB_USER": "", "DB_PASSWORD": "", "API_BASE_URL": base}
            with open(Path(temp) / "server.log", "w+") as log:
                server = subprocess.Popen([php_binary(), "-S", f"127.0.0.1:{port}", "router.php"], cwd=ROOT, env=env, stdout=log, stderr=log)
                try:
                    for attempt in range(50):
                        if server.poll() is not None:
                            log.seek(0)
                            raise RuntimeError("PHP server failed: " + log.read())
                        try:
                            with urlopen(base + "/api/v1/index.json", timeout=0.2):
                                break
                        except (URLError, TimeoutError):
                            time.sleep(0.1)
                    paths = run(base)
                    with sqlite3.connect(db_path) as db:
                        check(db.execute("SELECT COUNT(*) FROM Sales").fetchone()[0] == 0, "No sales persisted")
                        check(db.execute("SELECT COUNT(*) FROM Users").fetchone()[0] == 3, "No buyer accounts persisted")
                        db.execute("UPDATE Cars SET status = 'sold'")
                    result, _ = request(base, "/api/v1/cars.json")
                    check(result["data"] == [] and result["meta"]["total"] == 0, "Empty inventory")
                    result, _ = request(base, "/api/v1/filters.json")
                    check(result["meta"]["cars_for_sale"] == 0 and result["data"]["makes"] == [], "Empty facets")
                    check(result["data"]["price"]["min"] is None and result["data"]["production_year"]["max"] is None, "Empty bounds")
                    with sqlite3.connect(db_path) as db:
                        db.execute("DROP TABLE Cars")
                    result, _ = request(base, "/api/v1/cars.json", expected=500)
                    check(result["error"]["code"] == "server_error" and "SQL" not in json.dumps(result), "Safe server error")
                except Exception:
                    log.seek(0)
                    print(log.read()[-6000:])
                    raise
                finally:
                    server.terminate()
                    server.wait(timeout=5)
    print(f"API V1 CHECKS PASSED ({CHECKS} assertions, {paths} published paths)")

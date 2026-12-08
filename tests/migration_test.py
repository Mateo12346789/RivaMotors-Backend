"""Check fresh and upgrade schemas on MySQL without touching existing databases.

Run with MYSQL_TEST_SOCKET pointing at a disposable local MySQL server. The
test creates randomly named databases and removes only those databases.
MYSQL_PWD, MYSQL_TEST_USER and MYSQL_BIN may override local test credentials.
"""
import os
from pathlib import Path
import socket as network
import subprocess
import tempfile
import time
import uuid
from urllib.error import URLError
from urllib.request import urlopen

from api_v1_test import run
from lint import php_binary

ROOT = Path(__file__).resolve().parents[1]
socket = os.environ.get("MYSQL_TEST_SOCKET")
if not socket:
    raise SystemExit("Set MYSQL_TEST_SOCKET to a disposable MySQL server's Unix socket.")
command = [os.environ.get("MYSQL_BIN", "mysql"), "--connect-timeout=3", "--socket=" + socket,
           "-u", os.environ.get("MYSQL_TEST_USER", "root"), "--batch", "--skip-column-names"]


def sql(text):
    return subprocess.run(command, input=text, text=True, capture_output=True, check=True).stdout.strip()


fresh = "riva_fresh_" + uuid.uuid4().hex
upgrade = "riva_upgrade_" + uuid.uuid4().hex
source = (ROOT / "script.sql").read_text()
try:
    sql(source.replace("car_dealership", fresh))
    sql("USE " + fresh + ";\n" + (ROOT / "tests/fixtures.sql").read_text())
    assert sql(f"SELECT COUNT(*) FROM {fresh}.Cars") == "6"
    assert sql(f"SELECT equipment FROM {fresh}.Cars WHERE id=1001").replace(" ", "") == '["Digitalcockpit","Laneassist"]'
    with network.socket() as listener:
        listener.bind(('127.0.0.1', 0))
        port = listener.getsockname()[1]
    base = f'http://127.0.0.1:{port}'
    env = {**os.environ, 'DB_DSN': f'mysql:unix_socket={socket};dbname={fresh};charset=utf8mb4',
           'DB_USER': os.environ.get('MYSQL_TEST_USER', 'root'), 'DB_PASSWORD': os.environ.get('MYSQL_PWD', ''), 'API_BASE_URL': base}
    with tempfile.TemporaryFile(mode='w+') as log:
        server = subprocess.Popen([php_binary(), '-S', f'127.0.0.1:{port}', 'router.php'], cwd=ROOT, env=env, stdout=log, stderr=log)
        try:
            for attempt in range(50):
                if server.poll() is not None:
                    log.seek(0)
                    raise RuntimeError(log.read())
                try:
                    with urlopen(base + '/api/v1/index.json', timeout=0.2):
                        break
                except (URLError, TimeoutError):
                    time.sleep(0.1)
            run(base)
            assert sql(f'SELECT COUNT(*) FROM {fresh}.Sales') == '0'
            assert sql(f'SELECT COUNT(*) FROM {fresh}.Users') == '3'
        finally:
            server.terminate()
            server.wait(timeout=5)
    sql(source.split("CREATE TABLE IF NOT EXISTS Permissions", 1)[0].replace("car_dealership", upgrade))
    for migration in ("001_add_guest.sql", "002_dealership_tables.sql"):
        sql((ROOT / "migrations" / migration).read_text().replace("car_dealership", upgrade))
    sql(f"""INSERT INTO {upgrade}.Cars
        (brand, model, production_year, mileage, transmission, is_used, car_category, engine_type, price, description)
        VALUES ('BMW', '320', 2020, 1000, 'manual', 1, 'saloon', 'diesel', 23400.50, 'Existing stock')""")
    sql((ROOT / "migrations/003_public_api.sql").read_text().replace("car_dealership", upgrade))
    assert sql(f"SELECT slug, price, description FROM {upgrade}.Cars") == "car-1\t23400.50\tExisting stock"
    assert sql(f"SELECT COUNT(*) FROM {upgrade}.Users") == "3"
    assert sql(f"SELECT COUNT(*) FROM {upgrade}.RolePermissions") == sql(f"SELECT COUNT(*) FROM {fresh}.RolePermissions")
    columns = sql(f"SHOW COLUMNS FROM {upgrade}.Cars")
    for column in ("slug", "equipment", "cutout_url", "variant", "colour", "engine", "drivetrain", "previous_owners", "consumption"):
        assert any(line.startswith(column + "\t") for line in columns.splitlines()), column
    # A duplicate slug must fail, so the unique-URL check has a positive control.
    duplicate = subprocess.run(command, input=f"UPDATE {fresh}.Cars SET slug='volkswagen-golf-2022' WHERE id=1002", text=True, capture_output=True)
    assert duplicate.returncode != 0 and "Duplicate entry" in duplicate.stderr
    print("MYSQL MIGRATION CHECKS PASSED (MySQL HTTP API, fresh schema, legacy upgrade, data preservation, unique slugs)")
finally:
    sql(f"DROP DATABASE IF EXISTS {fresh}; DROP DATABASE IF EXISTS {upgrade};")

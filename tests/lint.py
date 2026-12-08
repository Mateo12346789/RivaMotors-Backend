"""Dependency-free source checks; set PHP_BIN if PHP is not on PATH."""
import glob
import os
from pathlib import Path
import shutil
import subprocess

ROOT = Path(__file__).resolve().parents[1]


def php_binary():
    php = os.environ.get("PHP_BIN") or shutil.which("php")
    if not php:
        versions = sorted(glob.glob("/Applications/MAMP/bin/php/php8*/bin/php"))
        php = versions[-1] if versions else None
    if not php:
        raise SystemExit("PHP 8 with PDO is required; set PHP_BIN to the PHP executable.")
    return php


if __name__ == "__main__":
    for path in sorted(ROOT.rglob("*.php")):
        subprocess.run([php_binary(), "-l", str(path)], check=True, capture_output=True)
    subprocess.run(["bash", "-n", str(ROOT / "tests/api_test.sh")], check=True)
    print("SOURCE CHECKS PASSED")

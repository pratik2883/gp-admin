"""
main_sql_upload.sql banvto - live server var import karaychi database dump.

Kase chaltay:
  1) .env madlun DB credentials gheto.
  2) mysqldump chalu karto (schema + data).
  3) Dev-only operational tables cha data kadhun takto (fakt schema thevto).
  4) main-databse/main_sql_upload.sql madhe header sobat lihito.

Usage: python build_live_sql.py
"""
import datetime
import os
import re
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path

BASE = Path(__file__).resolve().parent
OUT = BASE / "main-databse" / "main_sql_upload.sql"

# Tables jyanchi schema thevaychi pan data nahi naycha.
EMPTY_TABLES = {
    "cache",
    "cache_locks",
    "sessions",
    "jobs",
    "failed_jobs",
    "job_batches",
    "personal_access_tokens",
    "password_reset_tokens",
    "notifications",
    "system_backups",
    "system_backup_audit_logs",
}

HEADER = """-- ============================================================================
-- GP Specialist / Connect Pro admin - LIVE database import
-- File      : main_sql_upload.sql
-- Generated : {date}
-- Source DB : {database} (local, all migrations ran)
-- Tables    : {tables}
--
-- Kase import karayche
--   1) Live server var database adhi create kara (cPanel/hosting panel madhe).
--   2) phpMyAdmin -> Import -> ha file select kara (charset: utf8mb4).
--      Kiva SSH: mysql -u USER -p DBNAME < main_sql_upload.sql
--   3) Import jhalyavar .env madhe DB_DATABASE / DB_USERNAME / DB_PASSWORD
--      live chi values takun `php artisan config:clear` chala.
--
-- Mahatvache:
--   * Dev-only operational data (jobs, sessions, cache, sanctum tokens,
--     password reset tokens, notifications, local backup records) cha data
--     nahi - fakt schema aahe, karan to data production var nako.
--   * Content data (users, gps, specialists, diagnostic centers, hospitals,
--     mrs, MR activity, plans, settings, locations, specialties) included.
--   * Ha file DROP TABLE + CREATE TABLE karto, mhanun rikam database var
--     import kara.
-- ============================================================================

"""


def read_env(path: Path) -> dict:
    values = {}
    for line in path.read_text(encoding="utf8", errors="ignore").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, raw = line.partition("=")
        values[key.strip()] = raw.strip().strip('"').strip("'")
    return values


def find_mysqldump() -> str:
    candidates = [
        os.environ.get("MYSQLDUMP"),
        shutil.which("mysqldump"),
        r"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe",
        r"C:\xampp\mysql\bin\mysqldump.exe",
        "/usr/bin/mysqldump",
        "/usr/local/bin/mysqldump",
    ]
    for candidate in candidates:
        if candidate and Path(candidate).exists():
            return candidate
    raise SystemExit("mysqldump sapadla nahi. MYSQLDUMP env var madhe path dya.")


def strip_table_data(text: str) -> tuple[str, dict[str, int]]:
    """EMPTY_TABLES sathi INSERT statements kadhun takto."""
    out: list[str] = []
    removed: dict[str, int] = {}
    skip_until_semicolon = False

    for line in text.splitlines(keepends=True):
        if skip_until_semicolon:
            if line.rstrip().endswith(";"):
                skip_until_semicolon = False
            continue

        match = re.match(r"INSERT INTO `([a-z0-9_]+)`", line)
        if match and match.group(1) in EMPTY_TABLES:
            table = match.group(1)
            removed[table] = removed.get(table, 0) + 1
            if not line.rstrip().endswith(";"):
                skip_until_semicolon = True
            continue

        out.append(line)

    return "".join(out), removed


def main() -> int:
    env = read_env(BASE / ".env")
    database = env.get("DB_DATABASE", "gp_app_new")

    command = [
        find_mysqldump(),
        f"--host={env.get('DB_HOST', '127.0.0.1')}",
        f"--port={env.get('DB_PORT', '3306')}",
        f"--user={env.get('DB_USERNAME', 'root')}",
        f"--password={env.get('DB_PASSWORD', '')}",
        "--default-character-set=utf8mb4",
        "--single-transaction",
        "--quick",
        "--no-tablespaces",
        "--set-gtid-purged=OFF",
        "--routines",
        "--events",
        "--triggers",
        database,
    ]

    with tempfile.NamedTemporaryFile("w+", suffix=".sql", delete=False, encoding="utf8") as handle:
        raw_path = Path(handle.name)

    try:
        with raw_path.open("w", encoding="utf8", newline="") as raw:
            result = subprocess.run(command, stdout=raw, stderr=subprocess.PIPE, text=True)
        if result.returncode != 0:
            print(result.stderr, file=sys.stderr)
            return result.returncode

        text = raw_path.read_text(encoding="utf8")
    finally:
        raw_path.unlink(missing_ok=True)

    text, removed = strip_table_data(text)
    tables = len(re.findall(r"^CREATE TABLE `", text, flags=re.M))

    OUT.write_text(
        HEADER.format(
            date=datetime.datetime.now().strftime("%d %b %Y %H:%M"),
            database=database,
            tables=tables,
        )
        + text,
        encoding="utf8",
    )

    print(f"tables      : {tables}")
    print(f"data removed: {', '.join(sorted(removed)) or '(none)'}")
    print(f"output      : {OUT} ({OUT.stat().st_size:,} bytes)")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())

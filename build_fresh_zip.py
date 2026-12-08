"""
Builds upload_fresh.zip - a complete cPanel / shared-hosting upload for the
admin panel (gp-admin).

Layout produced (same proven layout as build_upload_zip_deploy.py):

    .htaccess              <- rewrite rules, blocks core/ and .env
    index.php              <- boots Laravel from core/
    build/ css/ js/ fonts/ landing-assets/ uploads/ vendor/   <- public assets
    favicon.ico robots.txt
    .env                   <- production template (edit DB_* before upload)
    README-UPLOAD-FRESH.txt
    core/                  <- the whole Laravel app (vendor included)

Every table already exists inside core/database/sql/main_sql_upload.sql, so a
fresh server only needs the SQL import (or `php artisan migrate --force`).
"""

import os
import zipfile
from pathlib import Path

project_root = Path(__file__).parent.resolve()
zip_path = project_root / "upload_fresh.zip"
public_root = project_root / "public"

if zip_path.exists():
    zip_path.unlink()

index_php = r"""<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__ . '/core/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/core/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__ . '/core/bootstrap/app.php';

if (method_exists($app, 'useEnvironmentPath')) {
    $app->useEnvironmentPath(__DIR__);
}
if (method_exists($app, 'loadEnvironmentFrom')) {
    $app->loadEnvironmentFrom('.env');
}

$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
"""

htaccess = r"""<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    RewriteRule ^core/ - [F,L]
    RewriteRule ^\.env - [F,L]
    RewriteRule ^\.git - [F,L]
    RewriteRule ^composer\.(json|lock)$ - [F,L]
    RewriteRule ^artisan$ - [F,L]
    RewriteRule ^phpunit\.xml$ - [F,L]

    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
"""

env_file = r"""# ---------------------------------------------------------------------------
# GP Admin - production .env for a fresh cPanel / shared-hosting account.
# Import SQL pehle kara, nantar khali DB_* values bhara.
# ---------------------------------------------------------------------------
APP_NAME="GP Admin"
APP_ENV=production
APP_KEY=base64:AKrvMovsUhl7Quq5HhIi54O+FgZgsrZh3mmwNoeYsMM=
APP_DEBUG=false
APP_URL=https://specialistconnectpro.com
# Assets 404 disat astil tar hi line ughda (kiva public_html madhe public/ nasel tar):
# ASSET_URL=https://specialistconnectpro.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error

# ==== MUST EDIT : cPanel -> MySQL Databases madhe banavleli values ====
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpaneluser_dbname
DB_USERNAME=cpaneluser_dbuser
DB_PASSWORD=your-db-password

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
CACHE_STORE=file

# Notification Settings madhun SMTP bharle ki app aapoch smtp vaparto.
MAIL_MAILER=log
MAIL_FROM_ADDRESS="no-reply@specialistconnectpro.com"
MAIL_FROM_NAME="${APP_NAME}"

# ---- Push notifications (FCM) ----
FCM_ENABLED=false
FCM_PROJECT_ID=
FCM_SERVICE_ACCOUNT_PATH=
FCM_SERVICE_ACCOUNT_JSON=
FCM_VAPID_KEY=

# ---- MessageCentral (SMS / WhatsApp / OTP) ----
MESSAGECENTRAL_BASE_URL=https://cpaas.messagecentral.com
MESSAGECENTRAL_CUSTOMER_ID=
MESSAGECENTRAL_PASSWORD=
MESSAGECENTRAL_EMAIL=
MESSAGECENTRAL_AUTH_TOKEN=
MESSAGECENTRAL_COUNTRY=91
MESSAGECENTRAL_OTP_SENDER_ID=
MESSAGECENTRAL_OTP_FLOW_TYPE=SMS
MESSAGECENTRAL_OTP_EXPIRY=5
MESSAGECENTRAL_OTP_RESEND_COOLDOWN=30
MESSAGECENTRAL_OTP_MAX_ATTEMPTS=5
MESSAGECENTRAL_OTP_LENGTH=4

TRUSTED_PROXIES=
AUTH_PAYLOAD_CACHE_TTL=60
"""

readme = r"""UPLOAD - FRESH cPANEL INSTALL (GP Admin)
=========================================

hyA zip madhe kay ahe
----------------------
index.php + .htaccess   -> public_html root sathi
build/ css/ js/ fonts/ landing-assets/ vendor/  -> public assets
.env                    -> production template (EDIT karne bhandhan)
core/                   -> purna Laravel app (vendor saha)
core/database/sql/main_sql_upload.sql -> 43 tables cha ready dump

STEP 1 - Upload
---------------
cPanel -> File Manager -> public_html ughda -> Upload -> upload_fresh.zip
-> right click -> Extract.
(public_html rikami asavi; juna site asel tar aadhi ti dusrikade theva.)

STEP 2 - Database
-----------------
cPanel -> MySQL Databases:
  1) Database tayar kara           (udah. user_gpadmin)
  2) User tayar kara + password    (udah. user_gpuser)
  3) User la Database var Add kara (ALL PRIVILEGES)
cPanel -> phpMyAdmin -> ti database select kara -> Import ->
  core/database/sql/main_sql_upload.sql   (charset: utf8mb4)
Import hot nahi asel tar max_execution_time / upload size vadha kiva
SSH: mysql -u USER -p DBNAME < core/database/sql/main_sql_upload.sql

STEP 3 - .env
-------------
File Manager madhe .env ughda (hidden files dakhva) ani DB_DATABASE,
DB_USERNAME, DB_PASSWORD bhara. Domain vegla asel tar APP_URL badla.
APP_KEY juna site varun copy kara (DB madhe encrypt zalele data asel tar
te same thevne garjechi ahe). Navin key pahijech asel tar:
   php artisan key:generate

STEP 4 - Permissions
--------------------
storage/ ani bootstrap/cache/ chya sarv folders la 775 dya
(cPanel -> right click -> Change Permissions, recursive).

STEP 5 - Finish
---------------
1) https://<domain>/admin ughda (admin login).
2) Terminal asel tar ekda halva:
     cd ~/public_html
     php artisan optimize:clear
     php artisan storage:link      (optional - images route madhun yetat)
     php artisan migrate --force   (FKT SQL import kele NAHI asel tar)
3) Images upload hot nahi hot asel tar storage/app/public la 775 dya.

TROUBLESHOOTING
---------------
* 500 error      -> storage/logs/laravel.log bagha; storage permissions 775.
* CSS/JS 404     -> .env madhe ASSET_URL=https://<domain> ughda.
* Blank page     -> PHP version 8.2+ (cPanel -> Select PHP Version).
* DB error       -> .env madheli DB_* values ani DB_HOST (usually localhost).
"""

exclude_prefixes = {
    "node_modules", ".git", "tests",
    "storage/logs", "storage/framework/cache", "storage/framework/sessions",
    "storage/app/public/livewire-tmp",
    # local dev leftovers: old DB/app backups + temp working files
    "storage/app/private/backups",
    "storage/app/private/tmp",
    "storage/app/private/livewire-tmp",
}

exclude_names = {
    ".phpunit.result.cache", ".DS_Store", "Thumbs.db",
}


def is_excluded(rel_path):
    # Laravel needs the empty framework/cache, framework/sessions and logs
    # folders, so their placeholder files always survive.
    if rel_path.endswith(".gitignore"):
        return False
    for prefix in exclude_prefixes:
        if rel_path.startswith(prefix + "/") or rel_path == prefix:
            return True
    if rel_path.startswith("storage/framework/views/") and not rel_path.endswith(".gitignore"):
        return True
    return False


def walk_and_add(zf, src_dir, arcname_prefix, check_exclude=False, method=None):
    src_str = str(src_dir)
    count = 0
    for dirpath, dirnames, filenames in os.walk(src_str):
        dirnames[:] = [d for d in dirnames if d not in exclude_prefixes and not os.path.islink(os.path.join(dirpath, d))]
        for fname in filenames:
            if fname in exclude_names:
                continue
            fpath = os.path.join(dirpath, fname)
            if os.path.islink(fpath):
                continue
            rel = os.path.relpath(fpath, str(project_root)).replace("\\", "/")
            if check_exclude and is_excluded(rel):
                continue
            sub_rel = os.path.relpath(fpath, src_str).replace("\\", "/")
            arcname = f"{arcname_prefix}/{sub_rel}"
            zf.write(fpath, arcname=arcname, compress_type=method)
            count += 1
            if count % 5000 == 0:
                print(f"    {count} files...")
    print(f"  {arcname_prefix}: {count} files")


print(f"Building {zip_path.name} ...")
with zipfile.ZipFile(zip_path, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=1) as zf:
    zf.writestr(".htaccess", htaccess)
    zf.writestr("index.php", index_php)
    zf.writestr(".env", env_file)
    zf.writestr("README-UPLOAD-FRESH.txt", readme)

    # --- public assets, flattened into the docroot ---
    for item in ["build", "css", "js", "fonts", "landing-assets", "uploads", "vendor"]:
        src = public_root / item
        if src.is_dir():
            walk_and_add(zf, src, item)
    for item in ["favicon.ico", "robots.txt"]:
        src = public_root / item
        if src.is_file():
            zf.write(str(src), arcname=item)

    # --- core single files (server chara .env rakhla jato) ---
    for item in ["artisan", "composer.json", "composer.lock", ".env.example"]:
        src = project_root / item
        if src.is_file():
            zf.write(str(src), arcname=f"core/{src.name}")

    # --- core app dirs ---
    for item in ["app", "bootstrap", "config", "database", "resources", "routes", "storage"]:
        src = project_root / item
        if src.is_dir():
            walk_and_add(zf, src, f"core/{item}", check_exclude=True)

    # --- DB dump (43 tables, sajra data) ---
    sql = project_root / "main-databse" / "main_sql_upload.sql"
    if sql.is_file():
        zf.write(str(sql), arcname="core/database/sql/main_sql_upload.sql")
        print("  core/database/sql/main_sql_upload.sql: 1 file")

    # --- composer vendor (compressed, shared hosting var composer nahi) ---
    vendor = project_root / "vendor"
    if vendor.is_dir():
        walk_and_add(zf, vendor, "core/vendor")

entries = 0
with zipfile.ZipFile(zip_path) as zf:
    entries = len(zf.namelist())

print(f"\nDone: {zip_path}")
print(f"  {entries} entries, {zip_path.stat().st_size / 1048576:.1f} MB")

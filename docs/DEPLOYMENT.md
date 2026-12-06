# Deploying to InfinityFree (or any Apache shared host)

The live site runs at https://car-rental-system.fwh.is. These steps upgrade an existing
installation **without losing data**. The same steps work on any Apache + PHP 8.1+ +
MySQL host with phpMyAdmin.

## 1. Back up first

In the InfinityFree control panel open **phpMyAdmin**, select your database and use
**Export → Quick → SQL**. Keep the file until the new version is running.

## 2. Run the migrations in phpMyAdmin

There is no command line on InfinityFree, so run each file from `database/migrations/` in
order, using the **SQL** tab (paste the file contents and press **Go**):

| File | What it does | Safe on live data? |
| --- | --- | --- |
| `001_create_core_tables.sql` | `CREATE TABLE IF NOT EXISTS` for every table, plus `schema_migrations` | Yes: changes nothing that exists |
| `002_create_login_attempts.sql` | New table for login throttling | Yes |
| `003_order_completed_status_and_history.sql` | Adds the `completed` status and the status-history table | Yes: the ENUM only gains a value |
| `004_deactivate_members_instead_of_delete.sql` | Adds `users.is_active`; orders → users becomes `ON DELETE RESTRICT` | Yes: every user stays active |
| `005_clear_placeholder_image_paths.sql` | Cars that pointed at the old placeholder drawings use the new illustrations | Yes: uploaded photos are untouched |

Each file records itself in `schema_migrations`, so you can see what has run with
`SELECT * FROM schema_migrations;`.

> If `004` stops with "Can't DROP 'fk_orders_user'", your foreign key has another name. Run
> `SHOW CREATE TABLE orders;`, find the constraint that references `users`, and use that
> name in the `DROP FOREIGN KEY` line.

Then run **`database/demo-accounts.sql`** to add the two demo accounts. Do **not** run
`seed.sql` on the live database: it contains sample cars and orders for local development.

## 3. Create `app/config/config.local.php` on the server

This file holds the real credentials and is never committed. Create it with the
InfinityFree file manager (or upload it by FTP):

```php
<?php
return [
    'APP_ENV' => 'production',
    'BASE_URL' => 'https://car-rental-system.fwh.is',
    'APP_TIMEZONE' => 'Asia/Dhaka',

    'DB_HOST' => 'sqlXXX.infinityfree.com',   // MySQL host name from the control panel
    'DB_PORT' => 3306,
    'DB_NAME' => 'if0_XXXXXXXX_car_rental',   // your database name
    'DB_USER' => 'if0_XXXXXXXX',              // your MySQL user name
    'DB_PASS' => 'your MySQL password',       // control panel -> MySQL Databases

    'DEMO_MODE' => true,
    'BRAND_EMAIL' => 'your contact email',
    'BRAND_PHONE' => '+880 1XXX-XXXXXX',
    'BRAND_ADDRESS' => 'Dhaka, Bangladesh',
];
```

## 4. Upload the files

Upload into `htdocs/`, replacing the old files:

| Upload | Notes |
| --- | --- |
| `.htaccess` (the one in the project root) | Sends every request into `public/` |
| `app/` | Includes the new `app/.htaccess` (deny all) |
| `public/` | **Except `public/uploads/cars/*` and `public/uploads/profiles/*`**: keep the photos that are already on the server. Do upload `public/uploads/.htaccess`. |
| `storage/` | The empty `storage/logs/` folder and `storage/.htaccess`; the folder must be writable |
| `database/` | Optional (the migrations and the deny-all `.htaccess`), handy for later upgrades |

Do **not** upload `.git/`, `.github/`, `tests/`, `vendor/`, `docs/`, `composer.*` or
`phpunit.xml`; the live site doesn't need them.

Delete the old `app/config/database.php` from the server if it is still there. The new
`app/config/config.php` contains no password, so overwriting the old one is safe once
`config.local.php` exists.

## 5. Check it

1. Open the site; the home page and `/cars` should load.
2. Go to **Log in → Try as member**, book a car, pay with any reference (e.g. `TEST1234`).
3. **Try as admin**: the dashboard, orders and members pages should load.
4. If you see the "Something went wrong" page, open `storage/logs/app-YYYY-MM.log` in the
   file manager. It contains the real error (most often a typo in `config.local.php`).

## 6. Change the live admin password

The old README and login page printed the original admin password, so treat it as public.
Log in with your real admin account, open **My account → Password**, and set a new one.
Doing this also signs out every other device. If you would rather start fresh, create a new
admin from **Admin → Members → Add admin**.

# Nordvale Drive

**A car rental web app for Dhaka, built from scratch in plain PHP 8 with a hand-written MVC framework.**

[![CI](https://github.com/AxisAkash/Car_Rental_Management_System/actions/workflows/ci.yml/badge.svg)](https://github.com/AxisAkash/Car_Rental_Management_System/actions/workflows/ci.yml)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-InnoDB-4479a1)
![No framework](https://img.shields.io/badge/framework-none-lightgrey)

Customers browse the fleet, see which days each car is free, book, get an invoice and pay (bKash, Nagad, card, bank transfer or cash on delivery). Admins manage the fleet, orders and members from a dashboard. No Laravel, no React, no CSS framework: just PHP, PDO, CSS and JavaScript I can explain line by line.

## Live demo

**https://car-rental-system.fwh.is**

Open **Log in** and press **Try as member** or **Try as admin**. No password needed.

- The **member** demo can book a car, pay an invoice (payments are simulated), cancel a booking and post a story.
- The **admin** demo can see and edit everything. Deleting cars, deactivating members and changing order status are switched off, so the demo stays usable for the next visitor.

## Screenshots

| Light | Dark |
| --- | --- |
| ![Home page, light theme](docs/screenshots/home-light-desktop.png) | ![Home page, dark theme](docs/screenshots/home-dark-desktop.png) |
| ![Fleet with filters](docs/screenshots/fleet-light-desktop.png) | ![Car detail with availability calendar](docs/screenshots/car-detail-dark-desktop.png) |
| ![Printable invoice](docs/screenshots/invoice-light-desktop.png) | ![Admin orders table](docs/screenshots/admin-orders-dark-desktop.png) |
| ![Admin dashboard, light](docs/screenshots/admin-dashboard-light-desktop.png) | ![Admin dashboard, dark](docs/screenshots/admin-dashboard-dark-desktop.png) |

<p>
  <img src="docs/screenshots/home-dark-mobile.png" alt="Home page on a phone" width="200">
  <img src="docs/screenshots/fleet-light-mobile.png" alt="Fleet on a phone" width="200">
  <img src="docs/screenshots/bookings-light-mobile.png" alt="My bookings on a phone" width="200">
  <img src="docs/screenshots/admin-orders-dark-mobile.png" alt="Admin orders as stacked cards on a phone" width="200">
</p>

## Features

**Guests**
- Search by pick-up date, return date and car type; filter the fleet by type, price and free dates; sort and paginate.
- Car pages with specs, price per day, an availability calendar and a live total.
- Light and dark theme that follows the system setting, with a toggle that remembers the choice.

**Members**
- Sign up, log in (with "remember me"), edit the profile and photo, change the password.
- Book by picking dates on the calendar. Days that are already booked can't be selected, and the server refuses overlapping bookings even when two people click at the same moment.
- Invoice with a proper number, line items and a print stylesheet for **Print / Save as PDF**.
- Pay with the method of their choice; cancel unpaid bookings; see every booking with its status.
- Share and delete their own stories on the blog.

**Admins**
- Dashboard with real figures: fleet size, cars available today, active rentals, pending payments, revenue this month, plus a six-month chart of orders and revenue.
- Cars, orders and members tables with search, filters, sorting and pagination.
- Order detail page with payments, transaction IDs and the full status history.
- Status changes follow fixed rules (see `OrderStatusPolicy`) and ask for confirmation.
- Members are deactivated, never deleted, so financial history stays intact. Admins can add other admins.

## Tech stack

| Layer | Choice |
| --- | --- |
| Language | PHP 8.1+ (strict, no framework) |
| Database | MySQL / MariaDB (InnoDB), PDO with prepared statements |
| Front end | Plain HTML, CSS custom properties, vanilla JavaScript (no build step) |
| Charts | Chart.js 4.4.1 from jsDelivr, pinned with an SRI hash |
| Tests | PHPUnit 10 against in-memory SQLite (Composer is used for dev tools only) |
| CI | GitHub Actions: `php -l` on every file and the test suite on PHP 8.1, 8.2 and 8.3 |
| Hosting | InfinityFree (Apache + PHP + MySQL), timezone Asia/Dhaka, currency ৳ |

## How a request flows

Every request goes through `public/index.php`. Controllers stay thin: business rules live in services and a policy class, SQL lives in models, and views only print escaped data.

```mermaid
flowchart LR
    B[Browser] -->|HTTP| FC["public/index.php<br/>front controller"]
    FC --> MW["ErrorHandler · SecurityHeaders<br/>Session · Auth"]
    MW --> R[Router]
    R --> C[Controller]
    C -->|validate input| V[Validator]
    C -->|business rules| S["Services<br/>BookingService · PaymentService"]
    C -->|allowed?| P[OrderStatusPolicy]
    S --> M["Models<br/>Car · Order · Payment · User · Blog"]
    C --> M
    M -->|PDO prepared statements| DB[(MySQL)]
    C --> VW["View + layout<br/>escaped with e()"]
    VW -->|HTML or JSON| B
```

## Security

| Threat | What the code does |
| --- | --- |
| SQL injection | Every query is a PDO prepared statement; sort columns come from a whitelist; `%` and `_` are escaped in LIKE searches. |
| XSS | All output goes through `e()` (`htmlspecialchars`). A strict Content-Security-Policy allows no inline scripts, handlers or styles. |
| CSRF | A synchronizer token on every POST form and in the `X-CSRF-TOKEN` header for fetch calls. Logout is POST-only. |
| Passwords | `password_hash()` / `password_verify()`; shared rules (8+ characters with letters and numbers). |
| Session attacks | Session id regenerated on login and password change; HttpOnly, SameSite=Lax and Secure cookies. |
| Brute force | 5 failed logins per email + IP in 15 minutes locks that pair (`login_attempts`). |
| Remember-me theft | Only a SHA-256 hash of the token is stored; tokens rotate on every use and are revoked on password change or deactivation. |
| Privilege escalation | Sign-up always creates a member; role checks on every admin route; members can only see their own orders. |
| Malicious uploads | MIME checked from file contents, size and pixel limits, images re-encoded with GD (strips EXIF), and scripts can't run in `public/uploads`. |
| Race conditions | Bookings lock the car row (`SELECT … FOR UPDATE`); payments confirm with `WHERE status = 'pending'` and check affected rows. |
| Information leaks | `APP_ENV=production` by default: no error details on screen, errors logged to `storage/logs`. Credentials live in an untracked `config.local.php`. |
| Clickjacking and others | `X-Frame-Options`, `frame-ancestors 'none'`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS over HTTPS. |

## Database

Schema changes are versioned migrations in `database/migrations`, applied by `php database/migrate.php`, which records each one in `schema_migrations`. Demo data lives separately in `database/seed.sql`.

```mermaid
erDiagram
    users ||--o{ orders : places
    users ||--o{ blogs : writes
    users ||--o{ remember_tokens : "stays logged in with"
    cars ||--o{ orders : "is booked in"
    orders ||--o{ payments : "is paid by"
    orders ||--o{ order_status_history : "changes through"
    users |o--o{ order_status_history : "changed by"

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "admin | member"
        tinyint is_active
        varchar phone
        text address
        varchar profile_picture
    }
    cars {
        int id PK
        varchar name
        varchar model
        varchar type
        decimal price_per_day
        enum availability_status
        varchar image_path
        text description
    }
    orders {
        int id PK
        int user_id FK
        int car_id FK
        date start_date
        date end_date "return day, not charged"
        decimal total_cost
        enum status "pending | confirmed | completed | cancelled"
        varchar payment_method
        timestamp order_date
    }
    payments {
        int id PK
        int order_id FK
        decimal amount
        enum payment_method
        varchar transaction_id
        timestamp payment_date
    }
    order_status_history {
        int id PK
        int order_id FK
        varchar from_status
        varchar to_status
        int changed_by FK
        varchar note
    }
    blogs {
        int id PK
        int user_id FK
        varchar title
        text content
    }
    remember_tokens {
        int id PK
        int user_id FK
        char token_hash UK
        datetime expires_at
    }
    login_attempts {
        int id PK
        varchar email
        varchar ip_address
        datetime attempted_at
    }
```

Order life cycle (`app/policies/OrderStatusPolicy.php`):

```mermaid
stateDiagram-v2
    [*] --> pending: member books
    pending --> confirmed: payment recorded
    pending --> cancelled: member or admin cancels
    confirmed --> completed: car returned
    confirmed --> cancelled: admin cancels
    completed --> [*]
    cancelled --> [*]
```

## Run it locally

You need PHP 8.1+ (with `pdo_mysql`, `mbstring`, `fileinfo`; `gd` is recommended) and MySQL or MariaDB. XAMPP works.

1. **Get the code**
   ```bash
   git clone https://github.com/AxisAkash/Car_Rental_Management_System.git nordvale && cd nordvale
   ```
2. **Configure**: copy `app/config/config.example.php` to `app/config/config.local.php` and set your database details, `BASE_URL` (`http://localhost:8000`) and `DEMO_MODE` (`true`).
3. **Create the database**
   ```bash
   mysql -u root -e "CREATE DATABASE nordvale CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   php database/migrate.php --seed
   ```
4. **Start the server**
   ```bash
   php -S localhost:8000 -t public
   ```
5. **Open http://localhost:8000**, go to **Log in** and press **Try as admin**. To create a real admin, run `php database/create-admin.php "Your Name" you@example.com`.

**Tests**: `composer install`, then `composer test` (no database needed). `php bin/lint.php` runs `php -l` on every file.

Deploying to shared hosting such as InfinityFree is covered step by step in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Folder structure

```text
app/
├── bootstrap.php         shared start-up: settings, helpers, autoloader
├── config/               config.php (reads env / config.local.php), routes.php
├── core/                 the framework: Router, Controller, View, Request, Session, Auth,
│                         Csrf, Validator, Upload, Paginator, ErrorHandler, SecurityHeaders
├── controllers/          thin HTTP layer: Home, Car, Order, Profile, Blog, Auth, Admin
├── services/             BookingService (overlaps, pricing), PaymentService (atomic payment)
├── policies/             OrderStatusPolicy (allowed status transitions)
├── models/               SQL only: Car, Order, Payment, User, Blog, LoginAttempt
└── views/                layouts, partials (field, fleet card, badge, pagination, ...), pages
database/
├── migrations/           001_..., 002_..., applied in order and recorded
├── migrate.php           migration runner (--status, --seed)
├── seed.sql              demo data (dates relative to today)
└── create-admin.php      CLI to create an admin
public/                   the only web-facing folder
├── index.php             front controller
├── assets/css/           tokens, base, components, pages, admin, print
├── assets/js/            app.js (fetchJson, toasts, dialogs), booking.js, admin.js, blog.js
├── assets/icons.svg      icon sprite; assets/cars.svg: car illustrations
└── uploads/              user photos (git-ignored, scripts blocked)
tests/                    PHPUnit tests (SQLite)
docs/                     screenshots and deployment guide
```

## What I learned

> _Edit this section in your own words before sharing it._

- **Write the framework to understand it.** Building the router, views and CSRF protection myself showed me what Laravel does behind the scenes, and why.
- **Validation is not enough for correctness.** Checking "is this car free?" and then inserting is a race. A transaction with `SELECT … FOR UPDATE` on the car row fixed it, and I tested it with truly parallel requests.
- **Keep money history.** Deleting a user used to cascade away their orders and payments. Deactivating instead, plus a `RESTRICT` foreign key, keeps the records the business needs.
- **Rules in one place.** Moving order status rules into `OrderStatusPolicy` meant the server and the admin dropdown can never disagree.
- **Accessibility and design are engineering work.** Contrast ratios, labels wired to errors, keyboard-only flows and a strict CSP all had to be designed in, not added at the end.

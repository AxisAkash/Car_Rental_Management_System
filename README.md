# Online Car Rent - PHP MVC Project

A complete PHP MVC web application for the assignment PDF: Admin/Member authentication, profile management, car CRUD, order placement, invoice, payment, rental history, and blog posting/deleting.

## Demo access

Set `DEMO_MODE` to `true` in `app/config/config.local.php` and use the "Try as member" / "Try as admin" buttons on the login page.

## Technology Stack

- PHP 8+
- MySQL / MariaDB
- PDO prepared statements
- HTML5, CSS3, JavaScript Fetch API
- Chart.js CDN for dashboard chart
- Custom responsive premium UI

## Install with XAMPP/WAMP

1. Copy the folder `online-car-rent` into `htdocs`.
2. Open phpMyAdmin.
3. Import `database/schema.sql`.
4. Open `app/config/config.php` and verify:
   - `DB_NAME = online_car_rent`
   - `DB_USER = root`
   - `DB_PASS = ''`
   - `BASE_URL = /online-car-rent/public`
5. Visit: `http://localhost/online-car-rent/public`

## Install with PHP Built-in Server

1. Import `database/schema.sql` into MySQL.
2. Set the app URL and DB credentials if needed:

```bash
export APP_URL=""
export DB_HOST="127.0.0.1"
export DB_NAME="online_car_rent"
export DB_USER="root"
export DB_PASS=""
php -S localhost:8000 -t public
```

3. Visit `http://localhost:8000`.

## Folder Structure

```text
online-car-rent/
├── app/
│   ├── config/          # app config, database, routes
│   ├── controllers/     # request handling
│   ├── core/            # Router, Controller, Auth, Session, CSRF, Upload, Validator
│   ├── models/          # database queries
│   └── views/           # PHP views
├── database/
│   └── schema.sql       # full database + seed data
├── public/
│   ├── assets/          # CSS, JS, placeholder image
│   ├── uploads/         # profile and car images
│   └── index.php        # front controller
└── README.md
```

## Main Features

### Task 1 - Authentication and Profile
- Registration for Admin/Member
- Login with Remember Me token
- Password hashing with `password_hash`
- Profile update with image upload
- Password change with current password check
- Member home with featured cars and category browsing

### Task 2 - Admin
- Admin role gate
- Dashboard statistics and chart
- Full CRUD for cars
- Upload JPEG/PNG images up to 2MB
- Delete members via AJAX
- View and filter all rent orders
- Inline order status update via AJAX

### Task 3 - Member Orders
- Car details page
- Member-only order placement
- AJAX total cost calculation
- Invoice page with Cancel and Finalize
- Payment method selection
- Payment record creation
- Rental history in profile

### Task 4 - Blog
- All users can view blogs
- Logged-in users can post with AJAX
- Members can delete own posts
- Admin can delete any post

## Testing Checklist

1. Register a new member.
2. Login as member.
3. Browse cars by category.
4. Open a car details page and create an order.
5. Check AJAX cost calculation.
6. Cancel an invoice and verify status becomes cancelled.
7. Create another order, finalize payment, and verify confirmed status.
8. Check rental history in profile.
9. Post a blog and delete own blog.
10. Login as admin and add/edit/delete cars.
11. Try deleting a car with pending/confirmed orders; deletion should be blocked.
12. Delete a member via AJAX.
13. Filter admin order history and update order status.

## Common Error Fixes

- **404 for routes:** Enable Apache `mod_rewrite`, or run the app through `public/index.php` / PHP built-in server.
- **Database connection error:** Check DB credentials in `app/config/config.php`.
- **Images not uploading:** Ensure `public/uploads/cars` and `public/uploads/profiles` are writable.
- **BASE_URL problem:** If links are broken, update `BASE_URL` in `app/config/config.php`.
- **Chart not loading:** Internet/CDN may be blocked. The dashboard still works without the chart.

## Deployment Guidance

- Set `APP_ENV` to production and disable display errors.
- Use HTTPS so secure cookies work safely.
- Move database credentials to environment variables.
- Keep `app/` and `database/` outside the public web root if possible.
- Make only `public/` web-accessible.
- Set upload folder permissions carefully.
- Back up the database regularly.

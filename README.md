# SeatSnap

Event ticketing website where you pick your **exact seat** on a seat map. When you pick seats, they are **held for 5 minutes** while you pay, so the same seat can never be sold twice, even when many people click at the same moment.

Built with PHP, MySQL, Bootstrap and jQuery. Project Part 3: the web pages from Part 2 are now connected to a real MySQL database, with sessions and cookies.

**Contents:** [Test accounts](#test-accounts) · [1. How it was developed](#1-how-the-application-was-developed) · [2. Database structure](#2-database-structure) · [3. Structure of the web pages](#3-structure-of-the-web-pages) · [4. Tools and languages](#4-tools-and-languages-used) · [5. Setup and deployment](#5-required-tools-and-setup-to-deploy) · [Requirement checklist](#part-3-requirement-checklist)

## Test accounts

Password for every sample account: `Pass@1234`

| Role     | Email                         |
|----------|-------------------------------|
| Admin    | admin@seatsnap.ca             |
| Customer | sam.lee@mytru.ca              |
| Customer | priya.s@mytru.ca              |
| Blocked  | maria.g@gmail.com (can't log in) |

Test card for checkout (simulated, nobody is charged): `4242 4242 4242 4242`, any future expiry such as `12/28`, any 3-digit CVV.

---

## 1. How the application was developed

**Plan.** The project was done in three parts. Part 1 was the proposal (topic, features, users). Part 2 divided the features into web pages and built the whole front end with fake data, so every page worked before any database existed. Part 3 (this version) replaced the fake data with MySQL.

**Architecture (simple MVC, 3 tiers).**

```
Browser (HTML + Bootstrap + jQuery)  ->  PHP pages (controller + view)  ->  includes/model.php  ->  MySQL
```

- **Model:** `includes/model.php` is the only place with SQL. Pages call functions like `getEvent()`, `holdSeats()` or `createBooking()`.
- **View:** the HTML part of each page, plus `includes/header.php`, `footer.php` and `event_card.php`.
- **Controller:** the small PHP block at the top of each page that checks the form (POST), calls the model and redirects.
- Because Part 2 was already written this way, moving to MySQL meant rewriting the *inside* of the model functions. The pages kept almost the same code.

**How Part 3 was built.**

1. Turned the Part 2 data arrays into a MySQL schema with 10 tables. Every table got the three required columns (unique ID, `created_at`, `created_by`). Added the two common tables, `users` and `admin_settings`, plus `categories`, so events no longer store the category as loose text.
2. Wrote `database/seatsnap.sql` (schema + sample data) so the whole database can be rebuilt with one import.
3. Connected to MySQL with **PDO** (`includes/db.php`) using real prepared statements.
4. Rewrote every function in `model.php` as SQL queries. Pages that changed data in `$_SESSION` in Part 2 now `INSERT` / `UPDATE` / `DELETE` rows.
5. Added admin pages for the tables that had no screen yet: **Settings, Venues, Categories**. The values in `admin_settings` really drive the site (seat hold time, max seats, session timeout, cookie lifetime, site name, support email).
6. Turned on session control and cookies (see below).
7. Tested the whole thing against a real MariaDB server: every page, every form, access control, rollbacks, and a race where 8 users try to hold the same seats at once.

**The hardest part: never selling a seat twice.**

- Holding seats runs in a **SERIALIZABLE transaction**. It does `SELECT ... FOR UPDATE` on the seat rows, always in **ascending `seat_id` order** (so two people can't deadlock each other), checks every seat is still free, then marks them `held` with `held_by` and `hold_expires_at`, and commits. The lock only lasts a few milliseconds.
- The 5 minute hold is just that status + expiry time. No database lock is kept for 5 minutes. Expired holds count as free, and are cleaned up when the seat map is read, so no background job is needed.
- Paying runs in another transaction: it re-locks the seats, checks they are **still held by this user and not expired**, then inserts the booking, booking items and payment and sets the seats to `sold`. If any step fails, everything is rolled back.
- If MySQL reports a deadlock (error 1213) or a lock timeout (1205), the transaction is rolled back and retried once.
- Cancelling a booking is also one transaction: booking `cancelled`, payment `refunded`, seats `available`.

**Security measures.** Prepared statements everywhere (no SQL injection), `password_hash()` / `password_verify()`, CSRF token on every form, `htmlspecialchars()` on all output, role checks on admin pages, password reset tokens stored only as a SHA-256 hash, login error messages that don't reveal which emails exist, file uploads checked by real MIME type and size with random file names, no PHP execution allowed in `/uploads`, and only the last 4 card digits are stored.

**Sessions and cookies.**

| What | Details |
|------|---------|
| Session | Started in `includes/config.php`. Holds the logged-in user, the CSRF token and flash messages. The session id is regenerated at login and logout. |
| Session cookie | `PHPSESSID`: browser-session only, **HttpOnly**, **SameSite=Lax**, limited to the project folder, and **Secure** automatically when the site runs on HTTPS. |
| Inactivity timeout | Logs the user out after `session_timeout_minutes` (default 15) without any request. Set in `admin_settings`. |
| Live account check | On every request the user's role and status are re-read from `users`, so an admin who blocks someone logs them out immediately. |
| "Remember me" cookie | `remember_email` stores only the **email** (never the password) for `remember_me_days` (default 30), HttpOnly, to pre-fill the login form. |
| Logout | Releases any seats the user was holding, destroys the session and clears the session cookie. |

---

## 2. Database structure

Database name: **`seatsnap`** (MySQL / MariaDB, InnoDB, utf8mb4). Import `database/seatsnap.sql` to create it. The file starts with `DROP DATABASE IF EXISTS seatsnap`, so importing it again resets everything.

**Rule for every table.** Each of the 10 tables has:

| Required attribute | Column | Type |
|--------------------|--------|------|
| Unique ID | the `AUTO_INCREMENT` primary key (`user_id`, `event_id`, ...) | `INT` |
| Record date/time | `created_at` | `DATETIME NOT NULL` |
| Created by | `created_by` (foreign key to `users.user_id`) | `INT` |

`created_by` is the user who made the record: the customer for their own bookings, items, payments and reset requests, the admin for events, seats, venues, categories and settings, and the user's own id when they register.

### The 10 tables

| # | Table | Purpose | Columns (besides ID, `created_at`, `created_by`) |
|---|-------|---------|--------|
| 1 | `users` *(common)* | Customers and admins | `full_name` VARCHAR(50), `email` VARCHAR(100) UNIQUE, `phone` VARCHAR(15), `password_hash` VARCHAR(255), `role` ENUM(customer, admin), `status` ENUM(active, blocked) |
| 2 | `admin_settings` *(common)* | Site settings the admin can change | `setting_key` VARCHAR(50) UNIQUE, `setting_value` VARCHAR(255), `description` VARCHAR(150), `updated_at` DATETIME, `updated_by` INT |
| 3 | `categories` | Event categories (Concert, Sports ...) | `name` VARCHAR(20) UNIQUE |
| 4 | `venues` | Places where events happen | `name` VARCHAR(100), `address` VARCHAR(150), `city` VARCHAR(50) |
| 5 | `events` | Events for sale | `venue_id` FK, `category_id` FK, `title` VARCHAR(100), `description` TEXT, `event_date` DATE, `event_time` TIME, `standard_price` DECIMAL(8,2), `premium_price` DECIMAL(8,2), `seat_rows` TINYINT, `seats_per_row` TINYINT, `poster` VARCHAR(100), `status` ENUM(published, draft) |
| 6 | `seats` | One row per seat per event (the table that gets locked) | `event_id` FK, `row_label` CHAR(1), `seat_number` TINYINT, `price` DECIMAL(8,2), `status` ENUM(available, held, sold), `held_by` FK, `hold_expires_at` DATETIME |
| 7 | `bookings` | One order | `booking_ref` CHAR(9) UNIQUE, `user_id` FK, `event_id` FK, `total_amount` DECIMAL(10,2), `status` ENUM(confirmed, cancelled) |
| 8 | `booking_items` | The seats of an order | `booking_id` FK, `seat_id` FK, `price` DECIMAL(8,2) (price when bought) |
| 9 | `payments` | Payment for an order | `booking_id` FK, `amount` DECIMAL(10,2), `method` VARCHAR(20), `card_last4` CHAR(4), `status` ENUM(paid, refunded, failed) |
| 10 | `password_resets` | Password reset links | `user_id` FK, `token_hash` CHAR(64), `expires_at` DATETIME, `used` TINYINT(1) |

Data type choices: money is `DECIMAL` (never `FLOAT`, so cents never round wrong); fixed-size codes are `CHAR`; statuses are `ENUM` so the database rejects invalid values; dates use `DATE` / `TIME` / `DATETIME`.

**Constraints that protect the data:** `users.email`, `bookings.booking_ref`, `categories.name` and `admin_settings.setting_key` are `UNIQUE`. `seats` has `UNIQUE (event_id, row_label, seat_number)`, so a seat can't exist twice. Foreign keys block deleting an event, venue or category that is still in use. Deleting an event deletes its seats (`ON DELETE CASCADE`).

### Relationships

```mermaid
erDiagram
    users ||--o{ bookings : "makes"
    users ||--o{ password_resets : "requests"
    users |o--o{ seats : "holds"
    categories ||--o{ events : "groups"
    venues ||--o{ events : "hosts"
    events ||--o{ seats : "has"
    events ||--o{ bookings : "booked for"
    bookings ||--|{ booking_items : "contains"
    seats ||--o{ booking_items : "sold as"
    bookings ||--o{ payments : "paid by"
    users ||--o{ admin_settings : "updated_by"
```

In addition, every table's `created_by` points to `users.user_id` (not drawn, to keep the diagram readable).

### Which page uses which table (every table has a GUI)

| Table | Pages that read / write it |
|-------|----------------------------|
| `users` | `register.php`, `login.php`, `profile.php`, `admin/users.php`, admin dashboard |
| `admin_settings` | `admin/settings.php`; values are used by every page (site name, hold time, seat limit, timeout, cookie days, support email in the footer) |
| `categories` | `admin/categories.php`, category filter on `index.php` and `events.php`, `admin/events.php` form |
| `venues` | `admin/venues.php`, `event.php` (address + map), `admin/events.php` form |
| `events` | `index.php`, `events.php`, `event.php`, `seats.php`, `admin/events.php`, admin dashboard |
| `seats` | `seats.php` (seat map) through `api/seats.php` and `api/hold.php`, `checkout.php`, admin sales report |
| `bookings` | `checkout.php`, `confirmation.php`, `my-bookings.php`, admin dashboard |
| `booking_items` | `confirmation.php`, `my-bookings.php`, admin dashboard (the seat list of each booking) |
| `payments` | `checkout.php` (creates it), `confirmation.php`, `my-bookings.php`, admin dashboard (payment status), refunded on cancel |
| `password_resets` | `forgot-password.php`, `reset-password.php` |

---

## 3. Structure of the web pages

### The pages

| # | Page | File | Login needed | Tables used |
|---|------|------|--------------|-------------|
| 1 | Home | `index.php` | no | events, categories, seats, venues |
| 2 | Browse events (search + filter) | `events.php` | no | events, categories, seats, venues |
| 3 | Event details + venue map | `event.php?id=1` | no | events, venues, seats |
| 4 | Seat selection (interactive map) | `seats.php?event_id=1` | to hold seats | seats, events |
| 5 | Checkout (countdown, simulated payment) | `checkout.php` | yes | seats, bookings, booking_items, payments |
| 6 | Booking confirmation | `confirmation.php?ref=...` | yes | bookings, booking_items, payments |
| 7 | My bookings (view / cancel) | `my-bookings.php` | yes | bookings, booking_items, payments, seats |
| 8 | Login | `login.php` | no | users |
| 9 | Register | `register.php` | no | users |
| 10 | Forgot password | `forgot-password.php` | no | users, password_resets |
| 11 | Reset password | `reset-password.php?token=...` | no | password_resets, users |
| 12 | User profile (edit details, change password) | `profile.php` | yes | users, bookings |
| 13 | Admin dashboard (sales report, all bookings) | `admin/index.php` | admin | seats, events, bookings, payments, users |
| 14 | Admin: events (add / edit / delete, poster upload) | `admin/events.php` | admin | events, seats, categories, venues |
| 15 | Admin: users (change role, block / unblock) | `admin/users.php` | admin | users, bookings |
| 16 | Admin: venues | `admin/venues.php` | admin | venues |
| 17 | Admin: categories | `admin/categories.php` | admin | categories |
| 18 | Admin: settings | `admin/settings.php` | admin | admin_settings |

Pages 1-15 are the Part 2 design. Pages 16-18 were added in Part 3 so that the venues, categories and admin_settings tables also have a screen.

`logout.php`, `api/seats.php` and `api/hold.php` are not pages: they are an action and two AJAX endpoints that answer with JSON.

### Navigation

```
Home ──> Events ──> Event details ──> Seat map ──> Checkout ──> Confirmation ──> My bookings
  │                                      (login needed from here on)
  ├── Login ⇄ Register ──> Forgot password ──> Reset password
  └── Profile        Admin: Dashboard │ Events │ Venues │ Categories │ Users │ Settings
```

### Folder structure

```
seatsnap/
├── index.php ... profile.php     pages (view + small controller code at the top)
├── admin/                        admin pages (dashboard, events, venues, categories, users, settings)
├── api/                          AJAX endpoints that return JSON (seats.php, hold.php)
├── includes/
│   ├── config.php                BASE_URL, settings, session + cookie setup, helper functions
│   ├── db.php                    PDO connection to MySQL
│   ├── model.php                 all SQL: the Model of MVC
│   ├── header.php / footer.php   shared layout
│   └── event_card.php, admin_nav.php
├── css/style.css                 our own styles on top of Bootstrap
├── js/main.js                    popup, regex form validation, countdown
├── js/seatmap.js                 seat map (AJAX + JSON, refreshes every 10 s)
├── js/checkout.js, admin.js
├── uploads/                      event posters (PHP execution is blocked here)
└── database/seatsnap.sql         schema + sample data
```

### Where each course topic is used

| Topic | Where |
|-------|-------|
| 3-tier / MVC | browser → PHP pages → `model.php` → MySQL |
| Database + PDO | `includes/db.php`, `includes/model.php` |
| Transactions + row locking | `holdSeats()`, `createBooking()`, `cancelBooking()` in `model.php` |
| Sessions + timeout | `config.php` (login, flash messages, CSRF, 15 min inactivity logout) |
| Cookies | session cookie + "Remember me" cookie (`login.php`) |
| Bootstrap | grid, navbar, forms, tables, badges |
| jQuery | all JavaScript files |
| AJAX + JSON | `api/seats.php`, `api/hold.php` |
| Event handling | seat clicks, drag and drop, live table search |
| Popup that dims the page and blocks clicks | `#overlay` in `footer.php` + `showPopup()` in `main.js` |
| Regular expressions | `rules` in `main.js` + matching `preg_match` checks in PHP |
| iframe | Google Map of the venue on `event.php` |
| File upload + drag and drop | event poster on `admin/events.php` (`admin.js`) |
| Client-side storage | picked seats kept in `sessionStorage` so a refresh keeps them |

---

## 4. Tools and languages used

| Area | What |
|------|------|
| Languages | PHP 8, SQL (MySQL dialect), JavaScript, HTML5, CSS3 |
| Database | MySQL (also works on MariaDB, which is what XAMPP ships) with InnoDB |
| DB access | PHP PDO with prepared statements |
| Front-end libraries | Bootstrap 5.3, Bootstrap Icons, jQuery 3.7, Google Fonts (Inter), all loaded from a CDN |
| Local server | XAMPP (Apache + MySQL/MariaDB + PHP + phpMyAdmin) |
| Tools | phpMyAdmin to import the database, Git + GitHub for the repository, a code editor, the browser developer tools |

---

## 5. Required tools and setup to deploy

### What you need

- **XAMPP** (Apache, MySQL/MariaDB, PHP 8.0 or newer). On other systems any Apache/Nginx + PHP 8 + MySQL 5.7+/MariaDB 10.4+ works.
- PHP extension **pdo_mysql** (enabled by default in XAMPP).
- A modern web browser and an internet connection (Bootstrap, icons, jQuery and the font load from a CDN).

### Run it locally with XAMPP

1. **Start XAMPP** and start **Apache** and **MySQL**.
2. **Copy the project** folder `seatsnap` into `C:\xampp\htdocs\` (you can also put it in a sub-folder like `htdocs\myname\seatsnap`). The web address is worked out automatically, no setting to change.
3. **Create the database:** open <http://localhost/phpmyadmin> → **Import** → choose `database/seatsnap.sql` → **Go**. This creates the `seatsnap` database with all 10 tables and the sample data.
4. **Database login:** the defaults are XAMPP's (`root`, no password, host `localhost`). If yours differ, edit the four `DB_*` lines at the top of `includes/db.php`, or set the environment variables `SEATSNAP_DB_HOST`, `SEATSNAP_DB_NAME`, `SEATSNAP_DB_USER`, `SEATSNAP_DB_PASS`.
5. **Uploads folder:** make sure `uploads/` is writable (on Windows it is by default; on Linux/macOS run `chmod 775 uploads`).
6. **Open** <http://localhost/seatsnap/> (or `http://localhost/myname/seatsnap/` if you used a sub-folder) and log in with a test account above.

### Deploy to a real server

1. Upload the project to the web root (Apache or Nginx with PHP-FPM, PHP 8+).
2. Create a MySQL database and a **dedicated MySQL user** with rights on it only (do not use `root`). Import `database/seatsnap.sql`. Note: the file runs `DROP DATABASE IF EXISTS seatsnap; CREATE DATABASE seatsnap;`. If your host gives you a database with a different name, delete those two lines and the `USE seatsnap;` line, and import into your own database.
3. Put the database login in the `SEATSNAP_DB_*` environment variables (or edit `includes/db.php`).
4. Serve the site over **HTTPS**. The cookies switch to `Secure` automatically.
5. Make `uploads/` writable by the web server user, and keep the `.htaccess` inside it (it blocks PHP execution). On Nginx, add an equivalent rule.
6. **Change the sample passwords** (`Pass@1234`) and remove the sample accounts you don't need. A real site would also replace the demo reset link on `forgot-password.php` with an email sent through a mail service.

### Troubleshooting

| Problem | Fix |
|---------|-----|
| "Could not connect to the database" | Start MySQL in XAMPP and make sure you imported `seatsnap.sql` |
| Page has no styling / seats stay on "Loading" | Press **Ctrl + F5**. If it persists, check that the project folder is inside `htdocs` |
| Poster upload says it can't save | Make `uploads/` writable |
| Seat map says "Could not load seats" | Open the browser Network tab and check the `api/seats.php` request for an error |

---

## Part 3 requirement checklist

| # | Requirement | Where it is met |
|---|-------------|-----------------|
| 1 | Database (MySQL) with tables, defined attributes and correct data types | `database/seatsnap.sql`, section 2 |
| 2 | 10 tables, including `users` and `admin_settings` | tables 1-10 in section 2 |
| 3 | Every record has a unique ID, record date/time and created by | the primary key, `created_at`, `created_by` on all 10 tables |
| 4 | Every table linked to the GUI | "Which page uses which table" in section 2 |
| 5 | Session control and cookies | "Sessions and cookies" in section 1 |
| - | Login, user profile, password reset, admin page | `login.php`, `profile.php`, `forgot-password.php` + `reset-password.php`, `admin/` |
| - | README for GitHub with the 5 required sections | this file |

Sample data: 5 users, 4 venues, 5 categories, 6 events, 576 seats, 5 bookings with items and payments, and 6 settings.

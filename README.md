# Bhokluma: Online Food Ordering System

A PHP + MySQL ordering site for a small restaurant. Customers browse the menu, fill a cart and place an order without an account, then track it with their name and phone number. The admin panel manages orders, menu items and customer messages. Responsive on phones, tablets and desktops.

## Run it (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\` (for example `htdocs\Bhokluma`).
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open phpMyAdmin, go to **Import**, choose `database/wt_db.sql` and click Import. It creates the `wt_db` database for you.
4. Select `wt_db` in phpMyAdmin and import `database/storefront-upgrade.sql` to enable saved locations and customer reviews.
5. Open `http://localhost/Bhokluma/` using the folder name from step 1.

Admin panel: `http://localhost/Bhokluma/admin/`
Username `admin`, password `admin123`. Change it after the first login (see below).

Database settings are in `dbconnect.php`. By default, it tries port 3308 first, then 3306. Use `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME` for a different setup, or set `DB_SOCKET` to connect over a local Unix socket. Site name, contact details and currency are in `config.php`.

On InfinityFree, restore `htdocs/includes/hosting-config.php` after a clean upload. The file should return a PHP array with `host`, `user`, `password`, `database`, and optionally `port` and `socket`. Copy the values from MySQL Connection Details for the hosting account. Keep this file with your deployment when extracting a website ZIP over existing files.

## Run locally with PHP CLI

Enable the PHP `mysqli` extension with mysqlnd and start MySQL or MariaDB. On a fresh local instance, import `database/wt_db.sql` using your database client. The dump replaces Bhokluma's tables, so import it only into a database you intend to initialize.

From the project directory, run `php -d upload_max_filesize=4M -S 127.0.0.1:3000`. Open `http://127.0.0.1:3000/` for the site or `http://127.0.0.1:3000/admin/` for the admin panel.

## Storefront, map, and reviews

For an existing installation, select its database in phpMyAdmin and import `database/storefront-upgrade.sql`. The migration adds two tables and can be run again. Keep the SQL outside the web root.

- Open **Admin → Location** to set the public address and map pin. Until a pin is saved, the homepage and Contact page show an overview of Kathmandu.
- Customers can open **Write a review** from the homepage and verify a completed order using its number, name, and phone. An existing tracking session can bring the order details to the form. Each order can receive one review. In **Admin → Reviews**, choose up to six completed-order reviews and save the homepage selection. Clear all selections to hide every review.
- The homepage background uses a trimmed, muted, color-graded clip by [Mikhail Nilov](https://www.pexels.com/video/a-chef-steaming-dumplings-8094295/) under the [Pexels license](https://www.pexels.com/license/). It plays while visible, with a pause control and a still image for reduced-motion or data-saving settings.
- The homepage slideshow links to momo, burger, and pizza in the current menu. An existing installation can import `database/hero-menu-upgrade.sql` in phpMyAdmin to add missing dishes. It preserves the prices and availability of existing menu items. Use **Admin → Menu items** to change availability.

## Live order updates

Customer tracking, admin orders, and the admin dashboard refresh automatically while visible. They check for changes every 30 seconds when WebSockets are unavailable.

For WebSocket updates on InfinityFree, create a [Pusher Channels Sandbox app](https://pusher.com/channels/pricing/). Enter the values from **App Keys** in a private file at `includes/live-orders-config.php` on the server:

```php
<?php
return [
    'app_id' => 'YOUR_APP_ID',
    'key' => 'YOUR_APP_KEY',
    'secret' => 'YOUR_APP_SECRET',
    'cluster' => 'YOUR_CLUSTER',
];
```

Hosts with environment settings can instead use `PUSHER_APP_ID`, `PUSHER_KEY`, `PUSHER_SECRET`, and `PUSHER_CLUSTER`. The PHP host needs cURL to send events. For Apache hosting, restrict direct HTTP access to the `includes` directory as the deployment ZIP's `.htaccess` does. Leave the credentials in your hosting account. The website authorizes private subscriptions and sends only change notifications through Pusher. Order details still come from Bhokluma.

## Features

**Customers**
- English and Nepali storefront, with light and dark themes saved in the browser
- Menu grouped by category, with category filters, search, and sold-out labels
- Cart with quantity controls, live totals and a limit of 10 per item
- Checkout with validation; prices are always read from the database
- Order tracking by name + phone, with a progress bar (Pending, Preparing, Completed)
- Contact form, photo gallery with viewer, About page

**Admin**
- Login required on every admin page; old MD5 passwords are upgraded to a secure hash on first login
- Dashboard with order counts, sales total, menu and message counts
- Orders grouped by order, filter by status, change status from a dropdown
- Add, edit, hide (mark sold out) and delete menu items, with safe photo upload
- Read and delete customer messages

**Under the hood**
- All database queries use prepared statements; all output is escaped
- CSRF tokens on every form, hardened session cookie, upload validation
- Inline icons, Google Fonts with fallbacks, OpenStreetMap embeds, and optional Pusher WebSockets

## Folder guide

```
config.php            site name, contact details, currency, categories
dbconnect.php         database connection
includes/             shared PHP: helpers, header, footer
includes/ne.php       Nepali copy and sample menu translations
assets/css, assets/js the stylesheet and scripts for the whole site
admin/                admin panel (admin/menu holds menu photos)
gallery/              gallery photos
database/wt_db.sql    database with sample data
```

## Changing the admin password

In phpMyAdmin, open the SQL tab and run (with your own password):

```sql
UPDATE credentials SET password = MD5('your new password') WHERE username = 'admin';
```

You can log in right away; the password is upgraded to a secure hash automatically.

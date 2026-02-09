# Campus Canteen Portal

A two-role (admin/customer) canteen ordering portal for college projects.

## Features
- Admin menu management, order tracking, and reports.
- Customer registration, menu browsing, cart, and order tracking.

## Setup
1. Create a database named `canteen_portal` in MySQL.
2. Import `sql/schema.sql`.
3. Update database credentials in `db.php` if needed.
4. Use XAMPP/Apache to serve the project directory.

## Pages
- `login.php`, `register.php`
- Admin: `admin_dashboard.php`, `manage_menu.php`, `view_orders.php`, `reports.php`
- Customer: `menu.php`, `cart.php`, `my_orders.php`

## Additional Documentation
- `docs/social_media_blueprint.md` contains a full, production-oriented architecture and implementation blueprint for a PHP + MySQL social media platform (authentication, profiles, posts/media, reactions/comments, search ranking, NSFW/SFW separation, moderation, security, and deployment guidance).

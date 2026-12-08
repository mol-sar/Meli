# Meli — Sarawakian Traditional Attire Rental & Handmade Crafts Platform Setup

## Local Setup (XAMPP)
1. Place the project folder at `C:\xampp\htdocs\meli\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Import `meli_database/meli_db.sql` into MySQL (`meli_db`).
4. Open `http://localhost/meli/admin/categories.php` to manage categories.

## Notes for Teammates
- Always use `require_once __DIR__ . '/config/db.php';` (adjusting relative path) and call `getDbConnection()` rather than opening separate DB connections.
- Include `partials/category_nav.php` and link `assets/css/meli.css` to keep category filtering and Meli branding consistent.
- Coordinate with Member 1 before altering table names, columns, foreign keys, or `ENUM` values in `meli_db`.

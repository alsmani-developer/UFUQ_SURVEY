# Ufuq customer experience survey

Vanilla PHP 8 + MySQL bilingual survey (Arabic RTL / English LTR) with an admin dashboard.

## Setup

1. Copy [`src/config.example.php`](src/config.example.php) to `src/config.php` if needed and set MySQL credentials.

2. Install PHP libraries (needed for PDF export):

```bash
composer install
```

If the host has no Composer, run that command locally and upload the `vendor/` folder with the project.

3. Create tables and seed data (UTF-8 safe on Windows):

```bash
php sql/install.php
```

You can also import [`sql/schema.sql`](sql/schema.sql) in phpMyAdmin (choose utf8mb4).

4. Point the web root at `public/` (XAMPP virtual host, nginx, or PHP’s server):

```bash
php -S localhost:8080 -t public
```

Open http://localhost:8080

## Default admin

- Email: `admin@ufuq.local`
- Password: `admin123`

Change this after first login.

## PHP upload limits

Allow at least 12 images × 5 MB. In `php.ini`:

```
upload_max_filesize = 6M
post_max_size = 64M
```

## Notes

Customer photos are stored in `public/uploads/surveys/` with random filenames. The dashboard shows a gallery on each response.

Admins can download a single response as a designed PDF from the dashboard or the response details page. The PDF includes visit data, answers, and any attached note or invoice photos.

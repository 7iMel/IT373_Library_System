# Library System

Library System is a Laravel 13 library management application for catalog browsing, loans, reservations, fines, inventory copies, reports, profiles, and admin operations.

## Features

- Smart catalog search across title, author, ISBN, and publisher
- Category and availability filters, sorting, covers, summaries, and availability badges
- Individual copy inventory with available, borrowed, reserved, lost, damaged, and repair statuses
- Borrow, return, renew, and overdue loan workflows
- Reservations, waitlist positions, pickup notifications, and due-date notifications
- Fine tracking, admin paid/waived actions, favorites, reading history, and recommendations
- Member and admin profiles with avatar or initials
- Admin dashboard, member/category/loan/fine management, reports, CSV export, and activity log
- QR/barcode labels and admin check-in/check-out scanning

## Demo Accounts

Passwords are:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin1@gmail.com` | `admin1password` |
| User | `user@example.com` | `password` |

Additional demo members use `password`: `mia.santos@example.com`, `ethan.cruz@example.com`, `sofia.reyes@example.com`, `noah.garcia@example.com`, `ava.flores@example.com`, `lucas.mendoza@example.com`, `isabella.torres@example.com`, and `liam.ramos@example.com`.

## Requirements

- PHP 8.3 or newer
- Composer
- SQLite
- XAMPP or another local web server
- Optional barcode camera/scanner hardware

## Setup

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Create the SQLite file if it does not exist:

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

Ensure `.env` contains:

```env
APP_NAME="Library System"
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
SESSION_DRIVER=database
```

Run migrations and demo seeders:

```powershell
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Open `http://127.0.0.1:8000`.

## QR and Barcode Labels

QR generation uses `chillerlan/php-qrcode` and SVG output, so no GD extension is required:

```bash
composer require chillerlan/php-qrcode
```

Open a book's Edit page, find its copy inventory, and select `Print label`.

## Book Covers

The `books.cover` field stores paths relative to `storage/app/public`; fetched images are saved in `storage/app/public/covers/` and served through the `public/storage` link. Cover source images can be placed in `storage/app/cover-sources/` using the book's slug as the filename, such as `frankenstein.jpg`. Slug-matched files take priority over URLs and online sources. You can also set a per-title `file` or direct `url` in `database/data/book_covers.php`; verify the edition and image license before publishing.

Find covers for books without one, or inspect matches without saving:

```powershell
php artisan books:fetch-covers
php artisan books:fetch-covers --title="Frankenstein"
php artisan books:fetch-covers --all
php artisan books:fetch-covers --dry-run
```

In the admin book editor, upload a JPG, PNG, or WebP cover (up to 2 MB), or paste a direct image URL and update the book. You can also set the cover credit/license there. To add a cover by hand, put the image in `storage/app/public/covers/` and set the book's existing `cover` field to its relative path, for example `covers/frankenstein.jpg`. Run `php artisan storage:link` to expose public covers.

## Tests

```powershell
php artisan test
```

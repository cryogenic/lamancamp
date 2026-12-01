# LamanCamp

LamanCamp is a bilingual (English / Bahasa Melayu) campsite booking platform for Malaysia. Campsite owners get their own dashboard to manage their site profile, photo gallery, drawn site map, camp lots and bookings, while a super admin can oversee every site, impersonate owner dashboards and revoke access per campsite.

## Features

- Premium public frontend with English (default) and Malay locales.
- Campsite landing pages with photo gallery, lightbox, interactive site map and lot details.
- Owner dashboards: campsite profile, multi-photo gallery, categories, lots, map editor and booking management.
- Super-admin dashboard: owners, per-campsite access control, impersonation, facilities, bookings, audit log and payment settings.
- Booking availability checks with deposit and configurable platform fee.
- ToyyibPay integration with sandbox/live modes, server-side transaction verification and callback hash validation.
- Every owner/admin action is written to the audit log.

## Tech stack

- Laravel 12 (PHP 8.3)
- SQLite for local development
- Blade + vanilla CSS/JS
- ToyyibPay sandbox by default

## Local setup

```bash
composer install
cp .env.example .env
php -r "touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Use PHP 8.3+ for Composer and Artisan. The local Laragon URL is `http://camp.test` (document root must point to `public`).

The seeder creates demo data (accounts use password `password`):

| Role | Email |
| --- | --- |
| Super admin | `admin@lamancamp.test` |
| Owner (Bukit Cempaka) | `owner@lamancamp.test` |
| Owner (Tasik Embun) | `owner2@lamancamp.test` |
| Customer | `guest@lamancamp.test` |

## ToyyibPay

Open **Admin → Settings** to set the sandbox or live User Secret Key and Category Code. Sandbox is the default. Payment status is confirmed by fetching the bill transactions from ToyyibPay server-side; the local “Check payment status” button is the fallback when a public callback URL is unavailable.

ToyyibPay callbacks cannot reach `localhost`, so use a public tunnel or deploy to a public URL when testing callbacks. Switching to live mode only requires changing the mode and credentials in the admin settings.

## Gallery uploads

Owners can upload up to 12 images at a time (JPG, PNG or WEBP, max 8 MB each) from **Owner → Campsite profile**. A campsite is limited to 20 gallery photos. Images are stored on the `public` disk and shown on the public campsite page with a lightbox. Run `php artisan storage:link` after installation.

## Notes

- `progress.md` records the build history and verification steps.
- When `APP_ENV=local`, the login page shows one-click shortcuts for all four demo accounts (email and password are filled and submitted automatically).

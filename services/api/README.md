<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## BlessPOS API

The mobile app uses the versioned API under `/api/v1`. Except for `GET /health`
and `POST /login`, requests require a Sanctum bearer token:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

Core routes include:

- `GET /dashboard`, `GET /outlets`, `GET /sales`, `POST /sales`
- `GET|POST /outlets/{outlet}/employees`, `POST /outlets/{outlet}/employees/{employee}/verify-pin`
- `GET|POST /outlets/{outlet}/attendances`
- `GET /outlets/{outlet}/products`, `POST /products`, `GET|POST /categories`
- `GET /outlets/{outlet}/tables`, `POST /tables/{table}/sessions`, `POST /table-sessions/{session}/move`, `POST /table-sessions/{session}/close`
- `GET /outlets/{outlet}/inventory`, `POST /outlets/{outlet}/inventory/adjustments`
- `GET /warehouses`, `GET|POST /suppliers`, `GET|POST /customers`
- `GET|POST /purchases`, `GET /purchases/{purchase}`, `POST /purchases/{purchase}/receive`
- `GET /reports?from=YYYY-MM-DD&to=YYYY-MM-DD`
- `GET|PATCH /outlets/{outlet}/settings`

Start the API locally with `php artisan serve --host 0.0.0.0 --port 8010`.
The Flutter Android emulator uses `http://10.0.2.2:8010/api/v1`; override this
for another environment with
`--dart-define=API_BASE_URL=https://your-api.example/api/v1`.

The table endpoints return the tenant-scoped floor map and active customer
sessions. Sales may include `table_session_id` to associate checkout with a
table. Manage floors, tables, QR links, and customer QR orders from the website
menu **Meja & QR Pelanggan**; customers submit orders in their browser and pay
at the cashier.

The local demo seeder creates `tenant@blesspos.test` / `password` and the
employee PIN `123456`. Run the API test suite with `php artisan test`.

## Website database compatibility

The website's existing MySQL schema uses `is_active` flags and has no `outlets`
table. The API accepts those activity flags, exposes each active tenant as its
single outlet, and reads products from the website's `products` table.

The Sanctum token table and the mobile employee/transaction fields are added by
website migrations in `blessPos`. On a fresh shared website database, run these
from `blessPos`:

```bash
php artisan migrate --path=database/migrations/2026_12_07_000004_create_personal_access_tokens_table.php
php artisan migrate --path=database/migrations/2026_12_07_000005_add_mobile_employee_and_transaction_fields.php
```

Do not run all `services/api` migrations against the website database: several
API tables have names that collide with the website's existing tables but use
different columns. Mobile/web sharing currently covers login, the tenant-as-outlet mapping,
product reads, employee/PIN records, dashboard totals, and POS sales/transaction history.
Configure each employee's six-digit mobile PIN from the website's Employees
page before signing that employee into the mobile app. Attendance, inventory,
purchases, customer/CRM, and reporting still need schema integration.

### First-time mobile login with the website account

1. Open the BlessPOS website and sign in with the account you want to use on
   mobile. Open **Karyawan** (`/employees`) and set a six-digit **PIN Mobile**
   for each employee who will use the POS. Existing employees without a PIN
   won't appear in the mobile employee list. Also open **Produk** (`/products`)
   and add at least one active product with a selling price and stock above
   zero. The website demo seeder does not create employees or products.
2. In CMD, start or restart the API from the repository folder:

   ```cmd
   cd /d D:\github\BlessPOS\services\api
   php artisan serve --host 0.0.0.0 --port 8010
   ```

   If it is already running, press `Ctrl+C` in that CMD window before starting
   it again. The shared database support migrations are already applied in the
   current local database; do not run the full API migrations or API seeder
   against it.
3. Open the mobile app and sign in with the website account's email and
   password. Select the tenant (shown as its single outlet), select an employee
   with a configured PIN, then enter that PIN. The POS catalog will show the
   active website products that have stock available.

On an Android emulator the API address is `http://10.0.2.2:8010/api/v1`. On a
physical phone use the computer's LAN IP and make sure the phone can reach
`/api/v1/health`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

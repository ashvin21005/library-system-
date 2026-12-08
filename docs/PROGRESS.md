# Development Progress

## Current phase

Phase 0: Foundation

## Completed choices

- Project location: `sies-library`
- Runtime: PHP 8.4.28
- Database engine: MySQL
- App timezone: Asia/Manila

## Check log

### Phase 0: Foundation - Complete

Built:
- Laravel 13 project using PHP 8.4
- MySQL databases `sies_library` and `sies_library_test`
- Copilot instructions and architecture documentation
- Railway-ready proxy/timezone foundations
- Project-level `php.ini`
- Root `docs/MASTER_PROMPT.md`
- Removed Node/Vite configuration and npm scripts

Commands run:
- `composer create-project laravel/laravel:^13.0 sies-library`
- `php artisan migrate:fresh --force` - passed
- `php artisan test` - passed, 2 tests
- `php artisan route:list` - passed
- `php artisan serve --host=127.0.0.1 --port=8000`
- `GET /up` - 200 OK

Hand checks:
- Open `http://127.0.0.1:8000`
- Confirm `/up` is 200
- Confirm XAMPP MySQL is running

Suggested commit:
- `chore: complete Laravel library foundation`

## Phase 1: Database - Complete

Built:
- Exact library schema for users, categories, shelves, books, copies, borrowers, loans, announcements, inquiries, settings and activity logs
- Backed string enums for all role, borrower, grade band, copy and loan values
- Eloquent models, relationships and open/overdue scopes
- Idempotent `ProductionSeeder` and fictional `DemoSeeder`
- `library:deploy` command for migration plus production seeding
- Unique open-copy database constraint
- Phase 1 database tests

Commands run:
- `php artisan migrate:fresh --force` - passed
- `php artisan library:deploy` twice - passed with no duplicate seed records
- `php artisan test --compact` - passed, 4 tests
- `php artisan route:list` - passed
- `vendor/bin/pint --dirty --format agent` - passed

Hand checks:
- Confirm the local database has the default settings and five categories
- Confirm no duplicate Admin is created on a second deploy
- Confirm one copy cannot have two open loans

Suggested commit:
- `feat: add library database and seeders`

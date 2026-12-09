# Development Progress

## Current phase

Phase 5: Public portal - Complete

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

## Phase 2: Design system and login - Complete

Built:
- Responsive public, dashboard and print layouts with shared alerts
- Local CSS and JavaScript, responsive navigation, skip link, focus treatment and submit-button protection
- Database-independent 403, 404, 419, 429, 500 and 503 pages
- Username/password session login, username-plus-IP rate limiting and logout
- Inactive-account enforcement, role middleware, forced password changes and role policies
- Sensitive account and circulation fields excluded from request mass assignment
- Required security response headers

Commands and checks:
- `php artisan route:list` - passed
- `php artisan test --compact` - passed, 24 tests
- `vendor/bin/pint --dirty --format agent` - passed
- Local homepage and login returned HTTP 200
- Browser inspection at 360px, 768px and 1280px showed no horizontal page overflow
- Login and borrower portal render `noindex, nofollow`

Hand checks:
- Check the login and password-change forms on a phone-sized screen
- Try a deactivated account and verify access is removed on the next request
- Verify an Admin, Staff member and Borrower reach only their own portal

Suggested commit:
- `feat: add library login and role authorization`

## Phase 3: Inventory - Complete

Built:
- Admin-managed categories and shelves with unique slugs/codes and guarded deletion
- Paginated, searchable books and nested copy management with server-enforced role policies
- ISBN hyphen normalization and unique accession-number validation
- JPG/JPEG, PNG and WebP cover uploads with randomized filenames, 4 MB limit, replacement cleanup and an inline SVG title fallback
- Book archiving and deletion guards for books/copies with loan history
- Production boot ensures `public/storage` links to the configured public storage directory without modifying stored covers
- Inventory navigation, responsive tables/forms and destructive-action confirmations

Commands and checks:
- `php artisan test --compact` - passed, 35 tests
- `vendor/bin/pint --dirty --format agent` - passed
- `php artisan route:list --path=inventory --verbose` - passed; all 26 routes require authentication, active-account and changed-password checks, plus Admin/Staff role middleware
- `git diff --check` - passed

Suggested commit:
- `feat: add inventory management`

## Phase 4: Borrowers and circulation - Complete

Built:
- Staff borrower registration, search, editing and loan history; Admin-only activation controls and borrower login creation/reset with forced password change
- Transactional circulation service for issuing, returning, renewing, marking copies lost and adjusting fines, with activity logging and row locks
- Student/teacher loan limits and durations, weekend due-date roll-forward, calculated overdue handling and configurable fines
- Staff circulation desk and loan actions, plus a borrower-only loan history page
- Responsive circulation forms/tables, destructive-action dialogs and dashboard navigation
- Copy status changes for borrowed/lost copies remain inside circulation workflows; borrower history and fine visibility follow role/settings rules

Commands and checks:
- `php artisan test --compact` - passed, 58 tests and 390 assertions
- `vendor/bin/pint --dirty --format agent` - passed
- `php artisan route:list --verbose` - passed; borrower and staff workflows require authentication, active-account and changed-password checks, with the expected role middleware
- `git diff --check` - passed

Hand checks:
- Issue a copy, verify its due date and availability, then return it and verify availability or damaged status
- Try a due-today and overdue loan, renewal limit, borrower limit, and Admin-only lost/fine actions
- Confirm borrower accounts see only their own history, and fine fields stay hidden while fines are disabled

## Phase 5: Public portal - Complete

Built:
- Dynamic public home page with featured and newly added books, published announcements and library hours
- Public catalog search by title, author, ISBN and accession number, with category, grade-level and availability filters, whitelisted sorting and URL-preserving pagination
- Public book details with current available-copy counts and shelf locations; archived books remain hidden
- Published-only announcement and event lists and details, borrowing rules from current settings, and safe About and Contact pages
- Validated, rate-limited contact inquiries with a honeypot field
- Public navigation and responsive book-card, filter and pagination layouts; unique accessible IDs for repeated inline book-cover SVGs

Commands and checks:
- `php artisan test --compact` - passed, 77 tests and 545 assertions
- `vendor/bin/pint --dirty --format agent` - passed
- `php artisan route:list --verbose` - passed; public routes are accessible without authentication and contact submissions use a 5-per-minute throttle
- Browser inspection at 360px, 768px and 1280px showed no horizontal page overflow and the mobile menu control switches at the expected widths
- `git diff --check` and `git diff --cached --check` - passed

Suggested commit:
- `feat: add borrower and circulation workflows`

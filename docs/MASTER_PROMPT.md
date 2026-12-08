# MASTER PROMPT: San Isidro Elementary School Library Management System

Built with VS Code + GitHub Copilot (Agent). Deployed on Railway.

---

## PART A. FOR YOU, THE DEVELOPER (do this before using Copilot)

**1. Check your tools**

| Tool | Needed | Check |
|---|---|---|
| PHP | 8.4 | `php -v` |
| Composer | 2.x, updated | `composer self-update` |
| MySQL | XAMPP's MySQL is fine | start it in the XAMPP panel |
| Git + a GitHub account | yes | `git --version` |

XAMPP's bundled PHP is usually 8.2 or older, which is too old for this project. Install PHP 8.4 separately (Laravel Herd is the easiest way) and keep XAMPP only for MySQL and phpMyAdmin.

**2. Create the project first.** Composer needs an empty folder.

```bash
composer create-project laravel/laravel:^13.0 sies-library
cd sies-library
mkdir docs
git init
code .
```

**3.** Copy this file to `docs/MASTER_PROMPT.md`.

**4.** In phpMyAdmin, create two empty databases: `sies_library` and `sies_library_test` (collation `utf8mb4_unicode_ci`).

**5.** Open Copilot Chat, choose **Agent** (not Ask), pick the strongest model you have, and paste:

> Read docs/MASTER_PROMPT.md completely, from Part B to the end. Do Phase 0 only. Run the checks for that phase, fix any failures, then stop and report.

**6.** After each phase, look at the result in your browser, then paste this in a **new chat** (a new chat keeps Copilot from forgetting the rules):

> Read docs/MASTER_PROMPT.md and docs/PROGRESS.md. Do the next unfinished phase only. Run its checks, fix any failures, update docs/PROGRESS.md, then stop and report.

**If something breaks,** paste the full error and add: *"Find the root cause first. Fix it without removing features, tests or validation."*

---

## PART B. ROLE AND WORKING RULES (Copilot starts here)

You are a senior Laravel engineer. Build a complete, production-ready library system for San Isidro Elementary School, directly in this workspace.

1. Create and edit files in the workspace. Do not paste whole files into chat.
2. Do one phase at a time, then stop. Each phase must leave the app working.
3. Before editing, read the files that already exist. Never overwrite working features silently.
4. No pseudocode, no `TODO`, no stub methods, no dead links or buttons.
5. Run the commands yourself: migrations, tests, `php artisan route:list`. Never claim a check passed if you did not run it.
6. Do not weaken or delete a test to make it pass.
7. Ask before adding any Composer package. The default is none beyond the Laravel skeleton.
8. If this document is unclear, choose the simplest option that follows it, and record the choice in `docs/PROGRESS.md`.
9. Never commit `.env`, passwords or keys.
10. `migrate:fresh` and `db:wipe` are allowed on the local databases only, never on Railway.
11. End each phase with: what was built, commands run and their results, what to check by hand, and a suggested commit message.

---

## PART C. STACK (fixed)

- Laravel 13, PHP 8.4, MySQL, Blade, plain CSS, plain JavaScript.
- **Forbidden:** React, Vue, Inertia, Livewire, Tailwind, Bootstrap, jQuery, Vite, npm, and any CDN.
- **No Breeze or other starter kits**, because they bring in Tailwind. Write session login by hand with Laravel's `Auth` facade.
- CSS goes in `public/css/`, JS in `public/js/`, loaded with `asset()` plus a `?v=` file-modified-time suffix.
- Delete `package.json`, `vite.config.js`, `resources/css`, `resources/js` and any npm commands in `composer.json` scripts. Otherwise Railway will run an unnecessary Node build.
- Laravel 13 has no `app/Http/Kernel.php`. Register middleware, aliases and trusted proxies in `bootstrap/app.php`.

### Code organization

- `app/Http/Controllers/{Public,Auth,Admin,Portal}`: thin controllers.
- `app/Http/Requests`: one Form Request for every form that writes data.
- `app/Services/CirculationService.php`: the **only** place that issues, renews, returns or marks a loan lost.
- `app/Services/SettingsService.php`: reads and writes library settings.
- `app/Enums`: `UserRole`, `BorrowerType`, `GradeBand`, `CopyStatus`, `LoanStatus`.
- `app/Policies` and Gates for authorization.
- `resources/views/layouts/{public,dashboard,print}.blade.php`, with shared pieces in `resources/views/components`.
- Folder and file name capitalization must match class and view names exactly. Windows ignores a mismatch, but Railway runs Linux and will crash.

---

## PART D. SCHOOL DETAILS

- School: San Isidro Elementary School
- System: San Isidro Elementary School Library Management System
- Users: elementary students, teachers, librarians, school administrators
- Timezone: `Asia/Manila`. Interface language: simple English.

Never invent school history, staff names, addresses, DepEd school IDs, phone numbers or emails. Store these as settings that start as visible placeholders (`[School Address]`, `[Librarian Name]`, `[School Email]`, `[School Phone]`, `[Library Hours]`), which the Admin replaces on the Settings page.

---

## PART E. ROLES AND PERMISSIONS

| Action | Admin (Head Librarian) | Staff (Assistant) | Borrower |
|---|---|---|---|
| Public catalog and pages | Yes | Yes | Yes |
| Dashboard | Yes | Yes | Own portal only |
| View inventory | Yes | Yes | No |
| Add, edit, archive books, copies, categories, shelves | Yes | No | No |
| Issue, return, renew | Yes | Yes | No |
| Mark a loan lost, override a fine | Yes | No | No |
| Register and edit borrowers | Yes | Yes | No |
| Deactivate borrowers, create or reset borrower logins | Yes | No | No |
| Announcements, inquiries, settings | Yes | No | No |
| View and print reports | Yes | Yes | No |
| Export CSV | Yes | No | No |
| Staff accounts, activity log | Yes | No | No |
| View own loans and history | No | No | Yes |

- Enforce this on the server with middleware **and** policies. Hiding a button is not security.
- There is no public registration.
- Login uses **username + password**, because young students may have no email.
- There is no "forgot password" email. An Admin sets a temporary password, and the user must change it at next login (`must_change_password`).
- Deactivated users cannot log in, and lose access on their next request.
- The last active Admin cannot be deactivated or demoted.

---

## PART F. DATABASE

**Key design rule:** one *book* is a title; one *copy* is a physical item with its own accession number. Never store `total_copies` or `available_copies`. Count them from `book_copies`, so the numbers can never go wrong or become negative.

| Table | Columns (besides `id` and timestamps) |
|---|---|
| `users` | name, username (unique), email (nullable, unique), password, role (indexed), is_active, must_change_password |
| `categories` | name (unique), slug (unique), description |
| `shelves` | code (unique), name, description |
| `books` | title (indexed), subtitle, author (indexed), isbn (nullable, unique, saved without hyphens), category_id, grade_band (`grades_1_3`, `grades_4_6`, `all_levels`; indexed), publisher, published_year, cover_path, synopsis, is_featured, archived_at (indexed) |
| `book_copies` | book_id, shelf_id (nullable), accession_number (unique), status (`available`, `borrowed`, `damaged`, `lost`, `withdrawn`; indexed), condition_notes, acquired_at |
| `borrowers` | user_id (nullable, unique), borrower_no (unique), type (`student`, `teacher`), first_name, last_name (indexed), grade_level, section, department, contact_info (nullable), is_active |
| `borrow_transactions` | book_copy_id, open_copy_id (nullable, **unique**), borrower_id, issued_by, received_by (nullable), borrow_date, due_date (indexed), return_date (nullable), renewal_count, status (`open`, `returned`, `lost`; indexed), fine_amount decimal(8,2) default 0, remarks |
| `announcements` | title, slug (unique), body, type (`announcement`, `event`), event_date (nullable), published_at (nullable, indexed), created_by |
| `inquiries` | name, contact, message, read_at |
| `settings` | key (unique), value |
| `activity_logs` | user_id (nullable), action, subject_type, subject_id, description, created_at |

Also keep Laravel's `sessions`, `cache` and `jobs` tables.

- Foreign keys use **restrict** on delete for books, copies, borrowers, loans and categories. Use `nullOnDelete` for `shelf_id` and `activity_logs.user_id`.
- `open_copy_id` equals `book_copy_id` while a loan is open and is `NULL` once closed. Its unique index makes two open loans for one copy impossible, even if the code has a bug.
- Anything with loan history is archived, withdrawn or deactivated, never deleted.
- Use standard schema that runs on both MySQL 8/9 (Railway) and MariaDB 10.4 (XAMPP).

---

## PART G. CIRCULATION RULES

Default settings (the Admin can edit all of them):

| Setting | Default |
|---|---|
| Max books, student / teacher | 2 / 5 |
| Loan days, student / teacher | 7 / 14 |
| Max renewals | 1 |
| Block new loans if the borrower has an overdue book | Yes |
| Fine per overdue day | 0.00 (fines off) |

Keep fines off unless the school confirms it may collect them. While the rate is 0, hide all fine fields.

**Issue** (inside `DB::transaction`, with 3 attempts):
1. Lock the borrower row, then the copy row, with `lockForUpdate()`.
2. Refuse with a clear message if: the borrower is inactive, is at the limit, or has an overdue book while blocking is on; the copy is not `available`; or the book is archived.
3. Due date = today + loan days. If it falls on Saturday or Sunday, move it to Monday.
4. Create the loan, set `open_copy_id`, set the copy to `borrowed`, and write the activity log.

**Return:** lock the loan, then the copy. Refuse if already closed. Ask for condition (good or damaged). Set the return date and `received_by`, clear `open_copy_id`, save the final fine, and set the copy to `available` or `damaged`.

**Renew:** only if open, not overdue, and under the renewal limit. New due date = today + loan days, with the same weekend rule. It must never become earlier than the current due date.

**Lost:** Admin only. Close the loan as `lost`, clear `open_copy_id`, set the copy to `lost`.

**Overdue** is always calculated: `status = open AND due_date < today`. Never store it and never depend on a cron job. A book due today is not overdue.

A copy's `borrowed` status can be changed only by `CirculationService`, never by the copy edit form.

---

## PART H. PAGES

**Public portal**
- Home: welcome, large search box, featured books, newly added books, latest announcements, library hours.
- Catalog: search by title, author, ISBN or accession number; filter by category, grade level and availability; sort; paginate. Filters stay in the URL.
- Book details: cover, synopsis, shelf location, "2 of 3 copies available".
- Announcements and events (list and detail), Rules and Borrowing Policies (numbers read from settings), About, Contact (saved to `inquiries`, rate-limited, with a honeypot field).

**Librarian dashboard**
- Overview: total titles, copies, on loan, overdue, due today, recent activity.
- Books and copies, categories, shelves, borrowers (each with loan history).
- Circulation desk: find the borrower by number or name, find the copy by accession number, then issue. A barcode scanner that types and presses Enter must work.
- Current loans, overdue list, returns, renewals.
- Announcements, inquiries, reports, settings, staff accounts, activity log.

**Borrower portal:** current books, due dates, history, change password.

**Reports:** most borrowed books, overdue list, circulation by date range, inventory summary. Each has a print view and a CSV export. CSV must be UTF-8 with BOM (so ñ displays in Excel), and cells starting with `=`, `+`, `-` or `@` must be prefixed with an apostrophe.

**Error pages:** 403, 404, 419, 429, 500, 503. They must work without the database.

Every list needs an empty state, every form needs inline errors and keeps old input, and every destructive action needs a confirmation `<dialog>`. Disable submit buttons after the first click.

**Not in scope:** reservations, e-books, online payments, SMS or email notifications, school holiday calendar.

---

## PART I. DESIGN

Friendly enough for a Grade 1 student, efficient enough for a busy librarian. No gradients, no heavy animation, no clutter.

```css
:root {
  --navy: #1B3A5C;  --navy-dark: #122941;  --green: #1F6B45;
  --bg: #FAF7F2;    --surface: #FFFFFF;    --border: #DDD6CA;
  --text: #1F2933;  --muted: #52606D;
  --ok-bg: #DCF5E3;    --ok-text: #14532D;     /* Available */
  --warn-bg: #FDEBC8;  --warn-text: #7A4100;   /* Borrowed  */
  --bad-bg: #FCE1E1;   --bad-text: #8B1A1A;    /* Overdue   */
  --radius: 10px;
  --font: "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif;
}
```

- Body text 17px on the public portal and 15px on the dashboard. Spacing in steps of 4px.
- Public: top navigation that becomes a menu button on mobile. Dashboard: collapsible sidebar.
- Book cards show the cover, title, author and an availability badge. Missing covers use a local SVG placeholder showing the book title.
- Badges always include words, never color alone.
- Meet WCAG 2.1 AA: labels on every field, visible focus, full keyboard use, 44px touch targets, skip link, alt text.
- Must work at 360px, 768px and 1280px with no sideways page scroll. Wide tables scroll inside their own container.
- Unique `<title>` and meta description on public pages. `noindex` on login, dashboard and portal.

---

## PART J. SECURITY AND STUDENT PRIVACY

This system stores children's information and must support compliance with the Data Privacy Act of 2012 (RA 10173).

- Public pages never show who borrowed a book. Borrowers see only their own records; test this.
- Collect only the fields in Part F: no birthdays, home addresses or student photos.
- Do not write borrower names or contact info to application logs.
- CSRF on every form. Escape all output with `{{ }}`; never use `{!! !!}` on user content.
- Use Eloquent or bound parameters only. Escape `%`, `_` and `\` in LIKE searches. Whitelist sort columns.
- Never mass-assign `role`, `is_active`, loan `status` or `fine_amount` from a request.
- Rate-limit login by **username + IP**, 5 per minute. The whole school may share one IP, so never limit by IP alone.
- Regenerate the session at login and invalidate it at logout. No "remember me", because computers are shared.
- Cover uploads: `jpg`, `jpeg`, `png`, `webp` only, max 4 MB, random file name, `public` disk, old file deleted on replace. No SVG uploads.
- Send `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` and `Referrer-Policy: strict-origin-when-cross-origin`.

---

## PART K. RAILWAY REQUIREMENTS (build these in from Phase 0)

Railway builds this app with **Railpack**, which runs Laravel on FrankenPHP and serves `public/`.

**Do not create** `railway.json`, `railway.toml`, `nixpacks.toml`, `Procfile`, `Dockerfile`, `Caddyfile` or `start-container.sh`. New Railway services no longer accept `railway.json` or `railway.toml`, and Railpack's defaults already cover the rest. Deploy settings go in the Railway dashboard.

### Code requirements

1. **`composer.json`:** require `"php": "^8.4"` and `"ext-pdo_mysql": "*"`. Set `config.platform.php` to `8.4.10`. Run `composer update` and commit `composer.lock`.
2. **Proxy:** Railway handles HTTPS in front of the app. In `bootstrap/app.php` use `$middleware->trustProxies(at: '*')`, and force the `https` URL scheme in production. Do not add an HTTP-to-HTTPS redirect or `trustHosts()`; either can break Railway's health check.
3. **Health check:** keep Laravel's `/up` route.
4. **No database during build:** service providers, config files and route files must not query the database. Load settings only when a page needs them.
5. **`env()` only inside `config/`.** It returns null elsewhere once config is cached.
6. **Timezone:** `config/app.php` uses `env('APP_TIMEZONE', 'Asia/Manila')`.
7. **`php.ini`** in the project root: `upload_max_filesize=5M`, `post_max_size=8M`, `memory_limit=256M`, `display_errors=Off`, `expose_php=Off`.
8. **Deploy command:** create `php artisan library:deploy`. It runs `migrate --force`, then `ProductionSeeder` with `--force`, and returns a non-zero exit code if either fails. It must not touch uploaded files, because the volume is not mounted at that stage.
9. **`ProductionSeeder`** must be safe to run on every deploy and never overwrite existing data:
   - Add default settings and categories only if missing (Fiction, Science, Filipiniana, Storybooks, Reference).
   - If no Admin exists, create one from `ADMIN_USERNAME` and `ADMIN_INITIAL_PASSWORD` (read through `config/library.php`) with `must_change_password = true`. If those are missing, fail with a clear message. Never hardcode a password.
   - If `SEED_DEMO_DATA=true` and there are no books, run `DemoSeeder`.
10. **`DemoSeeder`:** about 20 fictional children's books with copies, 10 clearly fictional borrowers, some open and overdue loans. No logins, no real ISBNs, accession numbers start with `DEMO-`. Do not use Faker or factories, because they are not installed in production.
11. **No email, queue worker or scheduler needed.** Railway blocks SMTP below the Pro plan, so no feature may depend on email.

### Railway setup (write this into `docs/DEPLOYMENT.md` in Phase 8)

1. Push the project to a **private** GitHub repository.
2. In Railway, create a new project and add a **MySQL** database. Keep the service name `MySQL`.
3. Add a service from the GitHub repository. The first deploy may fail until the next steps are done.
4. Under **Variables**, open the raw editor and paste:

```env
APP_NAME="San Isidro ES Library"
APP_ENV=production
APP_KEY=<output of: php artisan key:generate --show>
APP_DEBUG=false
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_TIMEZONE=Asia/Manila
LOG_CHANNEL=stderr
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
SESSION_DRIVER=database
SESSION_LIFETIME=60
SESSION_EXPIRE_ON_CLOSE=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
RAILPACK_SKIP_MIGRATIONS=true
ADMIN_USERNAME=<choose one>
ADMIN_INITIAL_PASSWORD=<a strong temporary password>
SEED_DEMO_DATA=false
```

5. Under **Settings**:
   - Builder: `Railpack`
   - Pre-deploy command: `php artisan library:deploy`
   - Start command: leave empty
   - Healthcheck path: `/up`
   - Replicas: 1
6. Attach a **volume** to the app service with mount path `/app/storage/app/public`. Without it, every book cover disappears on the next deploy. Do not mount it on `/app/storage`, which would hide folders Laravel needs.
7. Under **Networking**, generate a domain, then deploy.
8. Confirm the build log shows PHP 8.4.
9. Log in, change the password, then delete `ADMIN_INITIAL_PASSWORD` from the variables.
10. Set up backups for both the MySQL data and the cover volume, and test one restore before using real student records.

Keep the same `APP_KEY` forever. Expect a few seconds of downtime on each deploy, because the service has a volume.

### Troubleshooting table to include in `docs/DEPLOYMENT.md`

| Problem | Likely cause |
|---|---|
| 500 on every page | Missing `APP_KEY`; check the deploy logs |
| `Connection refused` to the database | `MySQL` in the variables does not match the service name |
| 419 Page Expired on login | Proxy not trusted, or not opened through HTTPS |
| Page has no styling | Proxy or `https` scheme not configured |
| Class or view not found only on Railway | File name capitalization |
| Covers vanish after deploy | Volume missing or wrong mount path |
| Build runs npm | `package.json` was not deleted |
| Health check fails | App crashed at start; check the deploy logs |

---

## PART L. PHASES

A phase is complete only when its checks pass and `docs/PROGRESS.md` is updated.

**Phase 0: Foundation.** Verify PHP and Composer versions. Create `.github/copilot-instructions.md` (a short summary of Parts B, C, G and K that points to this file) and `docs/PROGRESS.md`. Write `docs/ARCHITECTURE.md` with a Mermaid ERD, page list and permission table. Remove Vite and npm. Apply Part K items 1 to 7. Configure `.env`, `.env.example` and `phpunit.xml` (tests use the MySQL database `sies_library_test`).
*Check:* the app opens locally, `/up` returns 200, `php artisan test` passes.

**Phase 1: Database.** Migrations, enums, models, relationships, scopes, factories, `ProductionSeeder`, `DemoSeeder`, `library:deploy`.
*Check:* `migrate:fresh` works; `library:deploy` run twice creates no duplicates and does not reset the Admin password; a second open loan for one copy is rejected by the database.

**Phase 2: Design system and login.** CSS, layouts, components, error pages, login, logout, forced password change, role middleware, policies.
*Check:* tests for each role, inactive users, rate limiting and forced password change.

**Phase 3: Inventory.** Categories, shelves, books, copies, cover upload, archive.
*Check:* tests for CRUD, permissions, unique accession numbers, rejected uploads, and blocked deletion when history exists.

**Phase 4: Borrowers and circulation.** Borrower management, `CirculationService`, circulation desk, loans, returns, renewals, overdue, lost.
*Check:* tests for every refusal in Part G, the weekend due-date rule, due today versus overdue, returning twice, and available counts before and after issue and return.

**Phase 5: Public portal.** All public pages, search, filters, inquiries.
*Check:* tests for each search field and filter, archived books hidden, unpublished announcements hidden, and no borrower data on any public page.

**Phase 6: Dashboard, reports and settings.** Overview, reports, print views, CSV, announcements, inquiries, settings, staff accounts, activity log, borrower portal.
*Check:* tests for report totals, CSV safety, permissions, the last-Admin rule, and a borrower being unable to see another borrower's records.

**Phase 7: Quality review.** Review the whole app against Parts E, G, I and J and fix what you find. Remove N+1 queries. Check every page at the three screen widths.
*Check:* all tests pass; `composer audit` reports no known vulnerabilities; every route in `route:list` has the correct middleware.

**Phase 8: Deployment.** Write `README.md`, `docs/DEPLOYMENT.md` and a one-page `docs/LIBRARIAN_GUIDE.md` in simple language. Rehearse production locally: run `php artisan optimize` with `APP_DEBUG=false`, click through the main pages, then run `php artisan optimize:clear`. Confirm that `.env` is not tracked by Git and `composer.lock` is.
*Check after deploying:* log in, add a book with a cover, issue it, return it, redeploy, and confirm the cover and data are still there.

---

## PART M. DEFINITION OF DONE

- [ ] Every page in Part H works, with no dead links or placeholder code.
- [ ] Permissions match Part E and are proven by tests.
- [ ] One copy can never be loaned twice at the same time.
- [ ] Overdue status is correct in Manila time without a cron job.
- [ ] No borrower information appears on public pages.
- [ ] All tests pass on MySQL.
- [ ] The live Railway site works over HTTPS, and covers survive a redeploy.

---

## APPENDIX. ONLY IF LARAVEL 10 IS REQUIRED

Use this only if your teacher or school insists on version 10, and do not enter real student records. Laravel 10 no longer receives security fixes, and current Composer versions refuse to install it.

Replace the create command in Part A with:

```bash
composer create-project laravel/laravel:^10.0 sies-library --no-install --no-scripts
cd sies-library
composer config policy.advisories.block false
composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
```

On Composer 2.9, the third line is `composer config audit.block-insecure false` instead.

Then tell Copilot that these changes override the rest of this document:

- Laravel 10 and PHP 8.3: require `"php": "~8.3.0"`, and set `config.platform.php` to `8.3.20`.
- Register middleware in `app/Http/Kernel.php`. Set `$proxies = '*'` in `app/Http/Middleware/TrustProxies.php`, and keep `TrustHosts` disabled.
- Add a `/up` route that returns 200, outside the `web` middleware group, for example in `RouteServiceProvider`.
- Use `CACHE_DRIVER` instead of `CACHE_STORE`. Change `expire_on_close` in `config/session.php` to read `SESSION_EXPIRE_ON_CLOSE`.
- Run `php artisan session:table` and `php artisan cache:table` to create those migrations.
- `composer audit` will report vulnerabilities that have no fix. List them in `docs/PROGRESS.md` instead of failing Phase 7.

# Copilot instructions

Read `docs/MASTER_PROMPT.md` before implementation and treat it as authoritative.

- Keep Laravel 13, PHP 8.4, MySQL, Blade, plain CSS and plain JavaScript; no frontend frameworks or Node build.
- Follow the phase order and stop after completing only the requested phase.
- Circulation mutations belong only in `app/Services/CirculationService.php`.
- Enforce authorization in middleware and policies; never rely on hidden buttons.
- Never store computed copy totals or overdue state.
- Keep Railway builds free of database queries and database migrations in service providers.
- Use `env()` only in `config/`.

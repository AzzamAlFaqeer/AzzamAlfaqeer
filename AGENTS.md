# AGENTS.md

## Running the App

- **Environment**: XAMPP (Apache + PHP 8.x) with **PostgreSQL** on port **5433**
- **Database**: `car_detailing_db` via environment variables or local `.env`
- **Entry**: `index.php` (requires auth), `login.php`

## Database Schema

Use:
```
config/database.sql
```
This is the single consolidated PostgreSQL schema snapshot. Do NOT run it directly on production without a backup and a migration plan because it contains destructive drop/recreate statements.

## Scripts

Executables in `scripts/`:
- `run_tests.php` — placeholder test runner
- `apply_migrations.php` — applies DB schema changes
- Various `*_smoke_check.php` — sanity checks for modules

## Key Conventions

- Arabic UI strings inline in PHP (no i18n files)
- PDO with UTF-8: `$pdo->exec("SET client_encoding TO 'UTF8'")`
- Modules in `modules/<name>/index.php` with auth guards
- Permissions checked per module in `includes/auth.php`

## UI Redesign (2026)

Implemented via `UI_REDESIGN_PLAN.md`. Key features:

### Dark Mode
- Toggle button in header (moon/sun icon)
- Persisted in `localStorage` under `car_detailing_theme`
- CSS variables under `[data-theme="dark"]` in `style.css`
- Login page also has its own theme toggle

### Sidebar Enhancements
- **Mini-mode**: Collapse button at bottom-left of sidebar; toggles icon-only mode
- **Search**: Input field at top of sidebar nav filters items in real-time
- Hidden items get class `sidebar-nav-item--hidden` / `sidebar-nav-group--hidden`

### Mobile Bottom Navigation
- Fixed bar at screen bottom (visible < 768px)
- Key links: Home, POS, Customers, Reports, Menu toggle
- Defined in `includes/footer.php`

### Enhanced Components
- **Toast notifications**: `window.showToast(msg, type, duration)` — types: success, error, warning, info
- **Confirm dialog**: `window.confirmAction({title, message, icon, confirmText, cancelText, confirmClass})` — returns Promise
- **Sortable tables**: Add `class="sortable"` to `<th>` elements in a `table-enhanced` table
- **Sparklines**: CSS-only bar charts via `.sparkline` + `.sparkline__bar` elements
- **Ripple effect**: Add `class="ripple"` to buttons
- **Floating labels**: Wrap inputs in `.form-floating` div

### New CSS in `modern.css`:
- Sparkline charts, enhanced data tables, toast system, confirm dialog
- Floating form labels, custom searchable select, ripple effect
- Theme toggle button, dark mode scrollbar overrides, skeleton loader

## Dependencies

Only `dompdf/dompdf` via Composer. No other external deps.

## Tests

Minimal. `tests/` contains placeholder structure; actual tests in `tests/Integration/` and `tests/Unit/` are sparse.

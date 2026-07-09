# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This App Is

MiniBudget is a private, offline-first financial recovery companion. It is a **single-user** app — there is no multi-tenant or multi-user system. `UserProfile` always has `id = 1`. All routes are protected by `EnsureAppIsUnlocked` middleware (PIN/session-based app lock), not Laravel's standard auth middleware.

The app is built with **Laravel 13 + Livewire 4 + Flux UI** and targets **NativePHP Mobile** (Android). It uses SQLite as its database.

## Commands

```bash
# Start all services (Laravel, queue, Pail log viewer, Vite) concurrently
composer run dev

# Build frontend assets
npm run build

# Run tests (always use --compact)
php artisan test --compact

# Run a single test file or filter
php artisan test --compact --filter=testName

# Format PHP files after changes
vendor/bin/pint --dirty --format agent

# Initial project setup
composer run setup
```

## Architecture

### Request Flow
Routes → `EnsureAppIsUnlocked` middleware → Livewire component → Action class → Models

### Key Directories
- `app/Livewire/MiniBudget/` — Livewire page components (one per screen)
- `app/Actions/MiniBudget/` — All business logic. `Build*` classes return read-only summaries; `Record*` classes perform mutations.
- `app/Models/` — Eloquent models. Enums live in `app/Models/Enums/`.
- `app/Support/` — `AppLock` (session-based lock) and `MiniBudgetTheme` (CSS variable system).
- `packages/minibudget/app-lock` — Local package for NativePHP app lock integration (biometric/PIN).
- `packages/octoplus/passkey` — Local package for passkey authentication.
- `resources/views/livewire/mini-budget/` — Blade views for each Livewire component.

### Money
All monetary amounts are stored as **integer cents**. Use `App\Actions\MiniBudget\Money` to convert: `toCents()` and `fromCents()`. Never store floats.

### Budget Cycles
A budget cycle is a month-length window anchored to a configurable start day (1–28, stored in `UserProfile.budget_start_day`). The primary key on `BudgetCycle` is `month_id` (format `YYYY-MM`). Always use `BudgetCycleResolver` to derive cycle ranges and month IDs — never calculate dates manually.

### Themes
`MiniBudgetTheme` defines named themes (`recovery_arcade` is the default). Theme values are injected as CSS custom properties prefixed `--mb-*` (e.g. `--mb-primary`, `--mb-bg`).

### Local Packages
`packages/minibudget/app-lock` and `packages/octoplus/passkey` are path-repository packages (symlinked). Changes to them take effect immediately without reinstalling.

## Testing & Formatting Rules (from AGENTS.md)
- Every change must be tested. Run `php artisan test --compact` or filter to the affected test.
- After modifying any PHP files, run `vendor/bin/pint --dirty --format agent` before finalising.
- Use `php artisan make:` commands for all new files. Pass `--no-interaction`.
- Tests use Pest. Create with `php artisan make:test --pest {name}` (no suite directory in name).
- Do not delete tests without approval.
- Do not create verification scripts — write tests instead.
- Use `search-docs` (Laravel Boost MCP tool) before making code changes involving framework APIs.

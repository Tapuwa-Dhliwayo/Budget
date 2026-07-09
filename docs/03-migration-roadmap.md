# Mini Budget Android To Laravel/NativePHP Migration Roadmap

Date: 2026-06-05

This roadmap prioritizes a safe rewrite over a big-bang redesign. The goal is to reach feature parity first, then improve the app from a Laravel codebase.

## Guiding Strategy

Do not rewrite every screen visually before the financial model is correct. Port the domain model, calculations, and tests first. Then build the mobile UI on top of trusted services.

## Phase 0: Project Decisions

Outcome: the Laravel project is ready to become Mini Budget.

Tasks:

- Confirm app identity: package/app id, app name, version.
- Decide whether Mini Budget pages require auth or remain single-user local-only.
- Set NativePHP start URL to `/dashboard`.
- Decide whether Android data migration starts from JSON export or direct DB import.
- Decide whether to preserve `minSdk 24` in old app only or accept NativePHP v3 minimum SDK 26.

Exit criteria:

- App identity and local-only profile direction are documented.
- No uncertainty remains around auth gating.

## Phase 1: Domain Foundation

Outcome: Laravel can represent all existing Android data.

Tasks:

- Create migrations for all Mini Budget tables.
- Create Eloquent models and relationships.
- Create PHP enums for source enumerations.
- Seed default categories, singleton profile, and gamification profile.
- Implement money conversion helpers using integer cents.
- Implement `BudgetCycleResolver`.

Tests:

- Migration test through `php artisan test --compact`.
- Unit tests for budget cycle resolver.
- Unit tests for money conversion.
- Seeder/default-data test.

Exit criteria:

- Empty app installs with default categories/profile/gamification.
- Budget cycle resolver passes Android contract examples.

## Phase 2: Core Calculations

Outcome: Laravel services reproduce Android business logic.

Tasks:

- Implement budget cycle summary.
- Implement category spending.
- Implement monthly/cycle overview.
- Implement daily spending trend.
- Implement weekly allowance summary/status/actions.
- Implement debt boss summary and payment effects.
- Implement net worth summary and snapshots.
- Implement extra income impact summary.
- Implement goal feasibility and contributions.
- Implement gamification XP/streak/level/badges.

Tests:

- Unit tests for every calculation service.
- Fixture-based tests using known Android-like data.

Exit criteria:

- Services can produce dashboard, weekly, debt, net worth, extra income, goal, and gamification DTOs without UI.

## Phase 3: Primary Mobile Shell And Core UI

Outcome: the five-tab mobile app exists.

Tasks:

- Build mobile-first app shell.
- Add Recovery Arcade Tailwind tokens.
- Build reusable cards, metric components, status pills, progress bars, bottom nav.
- Add routes and page components for Dashboard, Expenses, Categories, Debts, More.
- Implement Dashboard read model.
- Implement Expenses list and add/edit/delete.
- Implement Categories list and add/edit/deactivate.
- Implement Debt Bosses list and record payment.
- Implement More hub.

Tests:

- Livewire tests for primary pages.
- Feature tests for create/update/delete flows.
- Browser smoke test for bottom navigation and dashboard.

Exit criteria:

- User can run the core loop: set budget, log expense, manage categories, view dashboard pressure, record debt payment.

## Phase 4: Secondary Recovery Features

Outcome: all existing Android feature areas are represented.

Tasks:

- Weekly Review Summary page.
- Net Worth page.
- Extra Income page.
- Goals page.
- Recovery Progress page.
- Data Ownership page with backup status and create backup.
- Analytics page.
- Profile page with budget start day.

Tests:

- Livewire tests for each page.
- Service tests for every write flow.
- Browser smoke test for secondary More destinations.

Exit criteria:

- Every current Android screen has a Laravel equivalent.

## Phase 5: Data Migration

Outcome: existing Android data can move into Laravel.

Tasks:

- Define Android export JSON schema.
- Create fixture export from current Android sample data.
- Implement `AndroidImportService`.
- Map Android table/field names to Laravel names.
- Convert doubles to cents.
- Preserve foreign keys through ID mapping.
- Import gamification, weekly action completion, and backup metadata.
- Create import preview/report page or Artisan command.

Tests:

- Import fixture with row counts.
- Foreign key preservation tests.
- Validation/reporting tests for bad rows.
- Idempotency or duplicate-protection tests.

Exit criteria:

- A real Android backup/export can be imported into a clean Laravel database.

## Phase 6: NativePHP Hardening

Outcome: the app runs correctly as a native mobile app.

Tasks:

- Configure NativePHP app id/version/start URL.
- Test browser first.
- Run NativePHP on Android emulator/device.
- Validate SQLite location and persistence after app restart.
- Validate local backup creation path.
- Validate app resume behavior with persistent runtime.
- Validate Vite production build.
- Generate app icon from Recovery Arcade identity.

Tests:

- `php artisan test --compact`
- `vendor/bin/pint --dirty --format agent` after PHP edits
- `npm run build`
- NativePHP emulator/manual smoke test

Exit criteria:

- App installs, opens to dashboard, persists data, and survives restart.

## Phase 7: Improvement Pass

Outcome: Laravel version starts improving beyond Android parity.

Candidate improvements:

- Cycle picker for Analytics and Dashboard.
- Category color editing.
- Proper recurring expense rules.
- Receipt photo capture/display.
- Extra-income allocation splitting.
- Optional automatic debt payment from extra-income debt allocation.
- Goal editing/pause/cancel/defer flows.
- Recovery XP wired across all recovery events.
- Encrypted backup and restore/import.
- PIN/biometric app lock.
- Richer debt payoff projections with interest.
- Net worth snapshot line items.

Rule:

- Each improvement should have its own test-covered slice.

## Suggested Build Order

1. Budget cycle resolver and money helpers.
2. Database schema and seeders.
3. Expense/category/budget core.
4. Dashboard calculations.
5. Weekly allowance.
6. Debt bosses.
7. Net worth.
8. Extra income.
9. Goals.
10. Gamification.
11. Data ownership/backups.
12. Import tooling.
13. NativePHP packaging.

## Main Risks

| Risk | Impact | Mitigation |
| --- | --- | --- |
| Auth starter kit changes local-only UX | User is forced into unwanted account flow | Keep Mini Budget app routes local/single-user unless app lock is intentionally designed. |
| Floating-point money differences | Imported values drift from Android totals | Store cents in Laravel and test conversion. |
| Budget cycle inconsistency | Dashboard/analytics disagree | Centralize `BudgetCycleResolver`; forbid ad hoc date ranges. |
| NativePHP storage path differences | Backups/imports fail on device | Test backup on emulator/device before release. |
| Scope creep during rewrite | Rewrite stalls before usable app | Enforce parity milestone before enhancements. |
| Generated NativePHP files edited manually | Future upgrades overwrite work | Keep app logic in Laravel; treat `nativephp/` as generated. |

## Acceptance Criteria For Parity Release

- All primary and secondary Android screens have Laravel equivalents.
- All Android data tables have Laravel equivalents or explicit documented replacements.
- All core calculations are covered by Pest tests.
- The dashboard uses budget-cycle semantics.
- Existing Android data can be imported.
- The app runs in browser and NativePHP Android.
- No required internet, account creation, bank sync, or cloud service exists.
- User-facing copy remains supportive and non-judgmental.


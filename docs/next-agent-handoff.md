# Next Agent Handoff

Date: 2026-06-05

## Current State

The Laravel/NativePHP rewrite now has the primary Mini Budget shell and the requested secondary slices implemented as Livewire pages. The app remains local-first, does not require authentication, and uses the existing singleton `UserProfile` and local SQLite data model.

Recent completed slices:

- Weekly Review: `/weekly-review`
- Net Worth: `/net-worth`
- Extra Income: `/extra-income`
- Goals: `/goals`
- Recovery Progress: `/recovery-progress`
- Data Ownership: `/data-ownership`
- NativePHP packaging defaults: app identity, version, start URL, service name, Android orientation, and Android env examples.
- QA hardening: route regression now covers all primary and secondary Mini Budget pages.
- Navigation polish: More hub links and secondary-page Back links use Livewire `wire:navigate` for SPA-style in-app navigation.

All are linked from the More hub and follow the existing `layouts.mini-budget` mobile shell.

## Implemented Pages And Behavior

### Weekly Review

Files:

- `app/Livewire/MiniBudget/WeeklyReview.php`
- `app/Actions/MiniBudget/BuildWeeklyReviewSummary.php`
- `resources/views/livewire/mini-budget/weekly-review.blade.php`
- `tests/Feature/WeeklyReviewTest.php`

Behavior:

- Set/update weekly allowance.
- Summarize weekly spending from expenses.
- Show remaining amount and pressure status.
- Add/toggle recovery actions.
- Save weekly reflection fields: went well, challenge, next week adjustment.

### Net Worth

Files:

- `app/Livewire/MiniBudget/NetWorth.php`
- `app/Actions/MiniBudget/BuildNetWorthSummary.php`
- `resources/views/livewire/mini-budget/net-worth.blade.php`
- `tests/Feature/NetWorthTest.php`

Behavior:

- Add/edit/archive active assets.
- Calculate current net worth as active assets minus open debt balances.
- Capture net worth snapshots.
- Show recent snapshot history.

### Extra Income

Files:

- `app/Livewire/MiniBudget/ExtraIncome.php`
- `app/Actions/MiniBudget/BuildExtraIncomeSummary.php`
- `resources/views/livewire/mini-budget/extra-income.blade.php`
- `tests/Feature/ExtraIncomeTest.php`

Behavior:

- Log/edit extra income.
- Track income source, type, amount, received date, allocation type, notes.
- Optionally link debt allocations to open debts.
- Summarize current-month total, recovery allocation, and unallocated amount.

### Goals

Files:

- `app/Livewire/MiniBudget/Goals.php`
- `app/Actions/MiniBudget/BuildGoalsSummary.php`
- `app/Actions/MiniBudget/RecordGoalContribution.php`
- `resources/views/livewire/mini-budget/goals.blade.php`
- `tests/Feature/GoalsTest.php`

Behavior:

- Add/edit goals.
- Track goal type, target amount, current amount, target date, monthly target, priority, notes.
- Add contributions.
- Contributions update goal progress and auto-complete the goal when target is reached.
- Basic health classification is progress-based.

### Recovery Progress

Files:

- `app/Livewire/MiniBudget/RecoveryProgress.php`
- `app/Actions/MiniBudget/BuildRecoveryProgressSummary.php`
- `resources/views/livewire/mini-budget/recovery-progress.blade.php`
- `tests/Feature/RecoveryProgressTest.php`

Behavior:

- Shows XP level, total XP, streaks, expenses logged.
- Shows earned/locked badge grid.
- Shows recent gamification event feed.
- Currently read-only and based on existing gamification data from expense logging.

### Data Ownership

Files:

- `app/Livewire/MiniBudget/DataOwnership.php`
- `app/Actions/MiniBudget/BuildDataOwnershipExport.php`
- `app/Actions/MiniBudget/BuildDataOwnershipSummary.php`
- `resources/views/livewire/mini-budget/data-ownership.blade.php`
- `tests/Feature/DataOwnershipTest.php`

Behavior:

- Shows exportable record counts.
- Downloads a portable JSON export using Livewire download response.
- Updates `app_backup_metadata` when export is downloaded.
- Allows manual backup path/note metadata.
- Shows an explicit restore/import safety notice. Import is not implemented yet.

## Routes Added

Routes are in `routes/web.php`:

- `weekly-review.index`
- `net-worth.index`
- `extra-income.index`
- `goals.index`
- `recovery-progress.index`
- `data-ownership.index`

The More hub links these pages from `resources/views/livewire/mini-budget/more.blade.php`.

## Verification Status

Last successful checks:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/MiniBudgetRoutesTest.php
php artisan test --compact
npm run build
```

Last full test result:

- 62 tests passed
- 295 assertions passed

Last route regression result:

- 14 tests passed
- 30 assertions passed

Last frontend build:

- `npm run build` passed

NativePHP diagnostics:

- `php artisan native:debug --json --no-interaction` passed.
- NativePHP package version: `3.3.5`.
- Embedded PHP: `8.3.31`.
- Java is available: OpenJDK `17.0.19`.
- Gradle is available: `8.13`.
- Android Studio was not found.

NativePHP build smoke:

- `php artisan native:build --target=android --no-tty --no-interaction` failed before Android packaging.
- The command attempted to create `nativephp/ios/NativePHP/app.zip` and failed because that iOS platform path does not exist.
- Retrying with `--target android` produced the same iOS path failure.
- `nativephp/android` exists, but expected checked Gradle files were not present at `nativephp/android/settings.gradle` and `nativephp/android/app/build.gradle`.

## Known Remaining Work

### NativePHP Packaging Polish

- Inspect why `native:build --target=android` is routing through the iOS zip path.
- Repair/regenerate the NativePHP platform tree if needed.
- Install/configure Android Studio and Android SDK for a real Android package build.
- Check mobile viewport/device behavior in browser and NativePHP shell.

### Cross-Feature Polish

- Add missing edit/delete/archive workflows where useful.
- Review empty states and final user-facing wording.
- Ensure all secondary pages feel consistent on small mobile screens.

### Deeper Parity Gaps

- Implement safe Android-compatible import/restore.
- Expand gamification beyond expense logging:
  - Weekly review completion XP.
  - Recovery action completion XP.
  - Debt payment/defeat XP.
  - Extra income allocation XP.
  - Goal started/contributed/completed XP.
  - Net worth snapshot XP.
- Improve goal feasibility and health logic beyond current simple progress thresholds.
- Add interest-aware debt projections.

### QA Hardening

- Add browser/mobile smoke tests if the project is ready for browser testing.
- Review seed/demo data.
- Verify NativePHP Android packaging before considering the migration shippable.

## Notes For Next Agent

- Use Laravel Boost `search_docs` before code changes.
- Follow existing class-based Livewire convention under `app/Livewire/MiniBudget` and `resources/views/livewire/mini-budget`.
- Keep money as integer cents.
- Keep Mini Budget pages public/local-first unless the user explicitly requests app lock/auth.
- Run Pint after PHP changes.
- Run focused Pest tests first, then full `php artisan test --compact`, then `npm run build` for Blade/UI changes.

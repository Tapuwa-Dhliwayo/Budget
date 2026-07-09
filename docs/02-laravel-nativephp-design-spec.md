# Mini Budget Laravel/NativePHP Design Specification

Date: 2026-06-05

This is the target design for rebuilding the existing Android app from `../Budget` in the current Laravel 13 project using NativePHP Mobile, Livewire 4, Flux UI 2, Tailwind CSS 4, SQLite, and Pest 4.

## Target Architecture

The rewrite should be a local-first Laravel application packaged by NativePHP Mobile.

Current project facts:

- Laravel 13.14
- PHP 8.3 locally
- SQLite database
- `nativephp/mobile` is already installed
- `config/nativephp.php` already exists
- `nativephp/android` already exists
- Livewire 4 and Flux UI 2 are installed
- Fortify/passkeys starter kit exists but Mini Budget should not require account creation for local mobile use

NativePHP references:

- NativePHP Mobile v3 overview: `https://nativephp.com/docs/mobile/3/the-basics/overview`
- NativePHP Mobile v3 configuration: `https://nativephp.com/docs/mobile/3/getting-started/configuration`
- NativePHP Mobile v3 quick start: `https://nativephp.com/docs/mobile/3/getting-started/quick-start`

NativePHP design implications:

- Build the app as normal Laravel pages and Livewire components.
- Let NativePHP package and run the Laravel app inside the native shell.
- Configure app identity, version, start URL, orientation, status bar, and Android SDK via `config/nativephp.php` and `.env`.
- Prefer testing in the browser first, then test native-specific behavior on device/emulator.
- Treat `nativephp/` as generated/ephemeral unless a NativePHP-specific customization explicitly requires otherwise.

## Product Rules

- Offline-first by default.
- No required cloud account.
- No bank sync.
- No automatic transaction import.
- No cloud AI analysis.
- No shared household budgeting unless explicitly requested later.
- Data belongs to the user.
- Financial text should be honest, supportive, and non-shaming.
- Financial correctness comes before visual polish.
- Gamification must reward real recovery behavior, not meaningless taps.

## Authentication And User Model Decision

The Android app is single-user and local-only. The Laravel starter kit currently includes Fortify authentication scaffolding, but requiring registration/login would violate the current product rule.

Recommended V1 migration:

- Keep Fortify installed but do not make Mini Budget screens require remote-style account registration.
- Use a singleton `UserProfile` model/table for Mini Budget profile data, matching Android.
- Route Mini Budget app pages outside the `auth` middleware unless the user explicitly wants a lock screen.
- Later, add an optional local app lock using PIN/biometric-compatible NativePHP/mobile features if available and approved.

If the user later wants sync or multi-profile support, revisit this decision and introduce accounts deliberately.

## Routing And Navigation

Use Livewire full-page components with `Route::livewire()` for app pages.

Recommended route names:

| Route | Page | Primary Tab |
| --- | --- | --- |
| `/` | Redirect to `/dashboard` or show onboarding when no profile/budget exists | No |
| `/dashboard` | Dashboard | Yes |
| `/expenses` | Expense Log | Yes |
| `/expenses/create` | Add Expense | No, optional if not modal |
| `/expenses/{expense}/edit` | Edit Expense | No, optional if not modal |
| `/categories` | Categories | Yes |
| `/debts` | Debt Bosses | Yes |
| `/more` | More Hub | Yes |
| `/weekly-review` | Weekly Review Summary | No |
| `/net-worth` | Net Worth | No |
| `/extra-income` | Extra Income | No |
| `/goals` | Goals | No |
| `/recovery-progress` | Recovery Progress | No |
| `/data-ownership` | Data Ownership | No |
| `/summary` | Summary | No |
| `/analytics` | Analytics | No |
| `/profile` | Profile | No |

Mobile shell requirements:

- Persistent bottom navigation with five primary tabs.
- Secondary pages should have a top back affordance.
- Avoid desktop-sidebar-first layouts for the NativePHP mobile surface.
- Keep touch targets at least 44px high.
- Preserve scroll position where Livewire navigation makes sense.

## Component Format

Use the project’s existing Livewire convention after inspection. If no Mini Budget convention exists, prefer Livewire 4 single-file page components under `resources/views/pages`.

Recommended page component names:

- `pages::dashboard`
- `pages::expenses.index`
- `pages::categories.index`
- `pages::debts.index`
- `pages::more.index`
- `pages::weekly-review.index`
- `pages::net-worth.index`
- `pages::extra-income.index`
- `pages::goals.index`
- `pages::recovery-progress.index`
- `pages::data-ownership.index`
- `pages::analytics.index`
- `pages::profile.index`

Use smaller Blade components for repeated cards:

- `budget-shell`
- `bottom-nav`
- `ra-card`
- `metric-card`
- `status-pill`
- `progress-bar`
- `money-value`
- `empty-state`
- `feature-link-card`
- `category-pressure-row`
- `debt-boss-card`
- `goal-card`
- `xp-event-row`

## Data Model Design

Use Laravel migrations and Eloquent models. Store money as integer cents rather than floating point decimals. This is an intentional improvement over the Android `Double` fields because budgeting math should avoid floating-point drift.

Column naming should use Laravel snake_case, with compatibility notes for Android import/export.

### Tables

| Laravel Table | Android Source | Notes |
| --- | --- | --- |
| `budget_cycles` | `monthly_budget` | Rename for user-facing correctness. Keep `month_id` anchor. |
| `categories` | `categories` | Store `color` as hex string. |
| `expenses` | `expenses` | Store `amount_cents`; `is_recurring` remains marker only. |
| `user_profile` | `user_profile` | Singleton row. |
| `weekly_allowances` | `weekly_allowance` | One row per week start. |
| `weekly_reviews` | `weekly_review` | One row per week start. |
| `weekly_category_allowances` | `weekly_category_allowance` | Composite uniqueness. |
| `weekly_recovery_actions` | `weekly_recovery_action` | Consider adding synthetic id plus unique key. |
| `debts` | `debts` | Store balances/payments as cents. |
| `debt_payments` | `debt_payments` | Cascade delete with debt. |
| `assets` | `assets` | Current asset state. |
| `net_worth_snapshots` | `net_worth_snapshots` | Totals only for parity. |
| `extra_incomes` | `extra_income` | Laravel plural table, with import/export alias. |
| `goals` | `goals` | Status/priority/health as enum strings. |
| `goal_contributions` | `goal_contributions` | Cascade delete with goal. |
| `gamification_profiles` | `gamification` | Singleton XP/streak state. |
| `gamification_events` | `gamification_events` | XP history. |
| `app_backup_metadata` | SharedPreferences | Store backup status locally in SQLite or config file. |

### Model Classes

Recommended Eloquent models:

- `BudgetCycle`
- `Category`
- `Expense`
- `UserProfile`
- `WeeklyAllowance`
- `WeeklyReview`
- `WeeklyCategoryAllowance`
- `WeeklyRecoveryAction`
- `Debt`
- `DebtPayment`
- `Asset`
- `NetWorthSnapshot`
- `ExtraIncome`
- `Goal`
- `GoalContribution`
- `GamificationProfile`
- `GamificationEvent`
- `AppBackupMetadata`

### Relationships

- Category has many expenses.
- Expense belongs to category.
- Debt has many debt payments.
- Debt payments belong to debt.
- Goal has many contributions.
- Goal contributions belong to goal.
- Extra income optionally belongs to debt.
- Extra income optionally belongs to goal.
- Weekly category allowance belongs to category.

### Enums

Create PHP backed enums for all source enumerations:

- `DebtType`
- `DebtStrategy`
- `DebtPaymentType`
- `AssetType`
- `ExtraIncomeType`
- `ExtraIncomeAllocationType`
- `GoalType`
- `GoalStatus`
- `GoalHealthClassification`
- `GoalFeasibilityStatus`
- `GoalPriority`
- `GoalContributionSourceType`
- `RecoveryXpEventType`
- `Badge`
- `WeeklyAllowanceStatus`

Use TitleCase enum case names per project PHP rules, with string values matching Android constants where import/export compatibility matters.

Example:

```php
enum DebtStrategy: string
{
    case Snowball = 'SNOWBALL';
    case Avalanche = 'AVALANCHE';
    case Hybrid = 'HYBRID';
}
```

## Services And Actions

Keep calculations out of Blade and thin Livewire components. Use dedicated services/actions.

Recommended service classes:

- `BudgetCycleResolver`
- `BudgetCycleService`
- `CategorySpendingService`
- `DashboardSummaryService`
- `WeeklyAllowanceService`
- `DebtBossService`
- `NetWorthService`
- `ExtraIncomeImpactService`
- `GoalPlanningService`
- `GamificationService`
- `BackupService`
- `AndroidImportService`
- `AndroidExportService`

Recommended action classes:

- `CreateExpense`
- `UpdateExpense`
- `DeleteExpense`
- `CreateCategory`
- `UpdateCategory`
- `DeactivateCategory`
- `SetWeeklyAllowance`
- `SaveWeeklyReview`
- `SetWeeklyCategoryLimit`
- `CompleteWeeklyRecoveryAction`
- `CreateDebt`
- `RecordDebtPayment`
- `CreateAsset`
- `UpdateAssetValue`
- `CreateNetWorthSnapshot`
- `CreateExtraIncome`
- `CreateGoal`
- `CreateGoalContribution`
- `RecordRecoveryXpEvent`
- `CreateLocalBackup`

## Budget Cycle Service Contract

`BudgetCycleResolver` must port the Android resolver exactly:

- Clamp budget start day to `1..28`.
- Resolve `month_id` from date using anchor semantics.
- Resolve date ranges from `month_id` and start day.
- Existing cycles keep their stored `start_date`.
- Future cycles use the current profile budget start day.

This service should be covered by unit tests before any screen work.

## Screen Design Specifications

### App Shell

The app shell is mobile-first and uses the Recovery Arcade theme.

Layout:

- Full-height slate/navy canvas.
- Safe-area-aware top region.
- Scrollable page body with bottom padding so content is not hidden behind bottom navigation.
- Bottom navigation with five destinations.
- Active tab uses primary blue and a subtle glow.
- Inactive tabs use muted text.

### Dashboard

Purpose:

- Make the current recovery state clear within 10 seconds.
- Surface the next useful action.

Required sections:

- Greeting and current Budget Cycle label.
- Main Recovery Plan card:
  - Total income
  - Commitments
  - Spendable after commitments
  - Spent
  - Remaining
  - Percentage used
  - Guidance
- Weekly Allowance card:
  - Allowance amount
  - Spent
  - Remaining
  - Safe daily spend
  - Days remaining
  - Status pill
  - Recovery actions checklist
- Category Pressure card:
  - Top pressure categories
  - Weekly limits when set
  - Over-limit indicator without shame
- Recent Trend:
  - Daily spending bars for current cycle window
- Debt/Net Worth quick signal:
  - Total current debt
  - Net worth snapshot prompt or movement
- Quick actions:
  - Log expense
  - Set weekly allowance
  - Record debt payment
  - Add extra income

### Expenses

Required:

- Filter chips: All, Today, This Week, Recurring.
- Total visible amount.
- Expense cards with category icon, description, amount, date, recurring badge.
- Add expense primary action.
- Edit/delete affordances.

Form fields:

- Amount
- Description
- Category
- Date
- Recurring checkbox/switch
- Receipt photo path hidden/future

Validation:

- Amount required and greater than zero.
- Description required.
- Category required and active.
- Date required and valid.

### Categories

Required:

- List active categories.
- Category icon, name, monthly limit, color/token.
- Add/edit category.
- Soft delete/deactivate category.

Recommended improvement:

- Expose color editing in Laravel because the data model already supports it.

### Debt Bosses

Required:

- Battle summary card.
- Debt cards with:
  - Boss name
  - Type
  - HP/current balance
  - Starting balance
  - Damage dealt
  - Progress bar
  - Minimum payment
  - Due day
  - Strategy
  - Warning text
  - Projection label
- Record payment action.
- Create debt action.

Payment form:

- Debt
- Amount
- Date
- Type
- Notes

### More

Required cards:

- Weekly Review
- Net Worth
- Extra Income
- Goals
- Recovery Progress
- Data Ownership
- Analytics
- Summary
- Profile

Cards should use short supportive descriptions, not generic settings labels.

### Weekly Review

Required:

- Current week summary.
- Went well field.
- Challenge field.
- Next week adjustment field.
- Category pressures.
- Recovery actions.
- Recent week history.

### Net Worth

Required:

- Current net worth.
- Total assets.
- Total debts.
- Movement guidance.
- Asset list.
- Recent snapshots.
- Add asset.
- Update asset value.
- Create snapshot.

### Extra Income

Required:

- Cycle total extra income.
- Recovery amount.
- Recovery percentage.
- Debt recovery amount.
- Savings/goals/buffer amount.
- Personal/living amount.
- Unallocated amount.
- Recent entries.
- Add income.

Do not automatically create debt payments from debt allocations in V1 unless the user approves that improvement.

### Goals

Required:

- Active goals.
- Completed goals.
- Total target/current/remaining.
- Feasibility status.
- Guidance.
- Add goal.
- Add contribution.

### Recovery Progress

Required:

- Total XP.
- Current level.
- Level title.
- Current streak.
- Longest streak.
- Badges.
- Recent XP events.

### Data Ownership

Required:

- Local-first status.
- Last backup date.
- Backup path.
- Backup needed indicator.
- Create backup action.

Future:

- Restore/import.
- Encrypted backup.
- User-selected export destination.
- PIN/biometric app lock.

### Profile

Required:

- First name.
- Last name.
- Budget start day.
- Theme key read-only or hidden, default `recovery_arcade`.

Changing budget start day:

- Clamp to `1..28`.
- Preserve historical cycles.
- New/future cycle resolution uses the new start day.
- Consider showing explanatory copy before save.

## Visual Design Specification

Use one theme only: Recovery Arcade.

### CSS Tokens

Use Tailwind CSS 4 CSS-first theme variables in `resources/css/app.css`.

```css
@theme {
  --color-ra-bg: #111827;
  --color-ra-surface-deep: #1f2937;
  --color-ra-surface-card: #273449;
  --color-ra-surface-elevated: #334155;
  --color-ra-primary: #38bdf8;
  --color-ra-primary-soft: #7dd3fc;
  --color-ra-accent: #fbbf24;
  --color-ra-success: #34d399;
  --color-ra-warning: #f59e0b;
  --color-ra-danger: #f87171;
  --color-ra-text: #f9fafb;
  --color-ra-text-muted: #cbd5e1;
  --color-ra-text-subtle: #94a3b8;
  --color-ra-border: #334155;
}
```

### Color Usage

- Background: `ra-bg`
- Primary cards: `ra-surface-card`
- Nested panels: `ra-surface-elevated`
- Primary actions/progress: `ra-primary`
- XP/rewards: `ra-accent`
- Success: `ra-success`
- Warning: `ra-warning`
- Danger: `ra-danger`, used sparingly
- Main text: `ra-text`
- Secondary text: `ra-text-muted`
- Metadata: `ra-text-subtle`

### Shape And Spacing

- App horizontal padding: 16px.
- Card padding: 16-20px.
- Section gap: 16px.
- Card radius: 24px.
- Button radius: 16px.
- Pills: 999px.
- Use `gap` utilities for spacing, not sibling margins.

### Typography

Recommended web font direction:

- Headings/metrics: expressive condensed sans such as `Barlow Condensed` or `Saira Condensed`.
- Body: readable sans such as `Atkinson Hyperlegible` or `Nunito Sans`.
- If external fonts are undesirable for offline packaging, bundle local font files under `public/fonts`.

Hierarchy:

- Screen title: 28-32px, bold/condensed.
- Section title: 12-14px, bold, optional uppercase.
- Metric: 28-36px, bold.
- Body: 14-16px.
- Helper: 12-14px, muted.

### Component Style

Cards:

- Dark slate surface.
- Thin border using `ra-border`.
- Optional blue glow for active/current-focus cards.
- No pure black or pure white cards.

Progress:

- Use rounded bars.
- Primary blue for neutral progress.
- Gold for XP.
- Green for completed/stable.
- Amber for pressure.
- Red only for over-plan states.

Copy:

- Say "over plan", not "failed".
- Say "pressure", not "bad spending".
- Say "recovery action", not "punishment".
- Keep guidance practical and short.

## NativePHP Configuration Targets

Recommended `.env` values for this project:

```dotenv
NATIVEPHP_APP_ID=com.minibudget.app
NATIVEPHP_APP_VERSION=0.1.0
NATIVEPHP_APP_VERSION_CODE=1
NATIVEPHP_START_URL=/dashboard
NATIVEPHP_DEEPLINK_SCHEME=minibudget
NATIVEPHP_ANDROID_MIN_SDK=26
NATIVEPHP_ANDROID_TARGET_SDK=36
NATIVEPHP_ANDROID_COMPILE_SDK=36
```

Notes:

- NativePHP Mobile v3 documents minimum supported Android SDK as 26.
- The old Android app uses min SDK 24, so this is a compatibility change to accept before release.
- Keep portrait orientation only for V1, matching the current mobile interaction style.
- Set status bar style deliberately after theme testing; `light` icons likely fit the dark Recovery Arcade background better than `auto`.

## Data Migration Strategy

Because the Android app uses Room SQLite and the Laravel app uses SQLite, migration should be handled as an explicit import, not by attempting to reuse the Android DB file as the Laravel database.

Recommended path:

1. Add Android export in the old app or use direct Room DB copy from backup.
2. Define a JSON export contract matching Android table names and field names.
3. Build `AndroidImportService` in Laravel to transform Android fields into Laravel schema.
4. Convert all monetary `Double` values to cents with deterministic rounding.
5. Preserve IDs only if no existing Laravel data exists; otherwise map IDs.
6. Preserve `monthId`, `startDate`, ISO dates, enum string values, and singleton profile/gamification state.
7. Record import metadata: source app version, import date, row counts, warnings.

Import order:

1. User profile
2. Categories
3. Budget cycles
4. Expenses
5. Debts
6. Debt payments
7. Assets
8. Net worth snapshots
9. Extra income
10. Goals
11. Goal contributions
12. Weekly allowances
13. Weekly reviews
14. Weekly category allowances
15. Weekly recovery actions
16. Gamification profile
17. Gamification events
18. Backup metadata when available

## Testing Specification

Use Pest.

Unit tests:

- Budget cycle resolver.
- Money conversion to cents.
- Weekly allowance status and safe daily spend.
- Debt payment balance changes.
- Debt boss progress/projection.
- Net worth summary.
- Extra income impact summary.
- Goal feasibility.
- Gamification streak/XP/level.

Feature/Livewire tests:

- User can create expense.
- User can edit/delete expense.
- User can create category and deactivate it.
- User can set weekly allowance and see status.
- User can record debt payment and balance changes.
- User can create asset and snapshot net worth.
- User can add extra income.
- User can create goal and add contribution.
- Dashboard renders with seeded data.

Browser tests:

- Mobile smoke test for primary navigation.
- Dashboard has no JavaScript errors.
- Expense creation flow works in a real browser.
- Bottom navigation remains usable on mobile viewport.

Import tests:

- Android fixture JSON imports into correct row counts.
- Money values convert from decimal to cents.
- Foreign key links are preserved.
- Missing optional values do not crash import.
- Import can report unsupported or malformed rows.

## Performance Requirements

- Dashboard should avoid N+1 queries.
- Use eager loading and aggregate queries.
- Do not query from Blade.
- Use service DTOs or readonly value objects for derived summaries.
- Cache within a request using Livewire computed properties or service-level memoization where useful.
- Avoid long-running calculations in Livewire render methods.

## Accessibility Requirements

- All interactive elements must have visible text or labels.
- Color must not be the only status indicator.
- Status pills should include text.
- Tap targets should be large enough for mobile.
- Avoid tiny chart labels that cannot be read on phone screens.

## Open Decisions

- Whether to disable/remove visible Fortify auth routes for the mobile build.
- Whether to keep Summary as its own page or merge it into Dashboard/Analytics.
- Whether the first Laravel build should expose category color editing.
- Whether extra-income debt allocation should automatically create a debt payment after parity.
- Whether to implement Android DB direct import or JSON export/import first.
- Whether to use bundled local fonts for guaranteed offline typography.
- Whether to add app lock in V1 or defer until after parity.


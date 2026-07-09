# Mini Budget Android Source Understanding

Date: 2026-06-05

This document summarizes the existing Android app in `../Budget` so the Laravel/NativePHP rewrite can preserve current behavior before improving it.

## Source Inputs Reviewed

- `../Budget/AGENTS.md`
- `../Budget/docs/01-product-vision.md`
- `../Budget/docs/10-codex-agent-instructions.md`
- `../Budget/docs/current-app-baseline.md`
- `../Budget/docs/UI_UX_Guideline.md`
- `../Budget/docs/ui-ux/STYLE_SUMMARY.md`
- `../Budget/docs/ui-ux/RECOVERY_ARCADE_TOKENS.md`
- `../Budget/docs/budget-period-contract.md`
- Android source under `../Budget/app/src/main/java/com/example/budgettracker`
- Android XML resources under `../Budget/app/src/main/res`
- Existing Android tests under `../Budget/app/src/test` and `../Budget/app/src/androidTest`

## Product Identity

Mini Budget is a private, offline-first financial recovery companion. It is not only an expense tracker. Its main job is to help the user face financial reality, survive each week, reduce debt, build net worth, respect extra income, and stay motivated without shame.

The emotional loop is:

```text
Face the truth
-> Make a weekly plan
-> Log honestly
-> See pressure early
-> Recover without shame
-> Pay debt
-> Watch net worth improve
-> Feel encouraged to continue
```

The rewrite must preserve this loop and the non-judgmental tone.

## Current Android Stack

- Language: Kotlin
- UI: Android XML layouts, fragments, Material Components, RecyclerView adapters
- Navigation: Jetpack Navigation with one `nav_graph.xml`
- Persistence: Room database named `budget_tracker.db`
- Async/state: ViewModels, coroutines, flows
- Tests: JVM repository/view-model tests and Android Room DAO instrumentation tests
- Package: `com.example.budgettracker`
- Android SDK in app config: compile SDK 36, min SDK 24, target SDK 36

The app is not Jetpack Compose.

## Main Navigation

Primary bottom navigation:

- Dashboard
- Expenses
- Categories
- Debts
- More

Secondary destinations:

- Add/Edit Expense
- Weekly Review Summary
- Net Worth
- Extra Income
- Goals
- Recovery Progress
- Data Ownership
- Summary
- Analytics
- Profile

The Laravel rewrite should keep the five primary tabs for mobile ergonomics and place secondary tools behind More unless a later product decision changes this.

## Screens And Responsibilities

| Screen | Current Role | Laravel Rewrite Contract |
| --- | --- | --- |
| Dashboard | Recovery-plan command center. Shows budget cycle progress, weekly allowance, category pressure, recovery actions, recent weekly history, top categories, daily trend, previous-cycle comparison, and profile greeting. | Full-page Livewire dashboard backed by calculation services. This is the app home. |
| Expenses | Lists expenses with filtering for all/day/week/monthly recurring, paging, totals, edit/delete, and recurring marker separation. | Expense log page with filter chips, list cards, and add/edit modal or page. Preserve recurring as marker only for V1 migration. |
| Add/Edit Expense | Captures amount, description, category, date, recurring flag, and stores optional `photoPath`. | Livewire form with validation. Receipt photo remains future unless explicitly implemented. |
| Categories | Lists active categories and supports add/edit/soft delete, icon, color, and monthly category limits. | Category loadout page. Expose color if improving beyond parity. |
| Debt Bosses | Tracks debts as bosses with HP/current balance, progress, strategy, warnings, simple payoff projection, and payment logging. | Debt Boss page with debt cards, payment modal, and battle summary. |
| More | Hub for secondary features. | Mobile hub page with feature cards. |
| Weekly Review Summary | Shows current weekly allowance result, notes, category pressure/limits, actions, and recent trend. | Secondary page linked from More and Dashboard. |
| Net Worth | Tracks assets, current debts, net worth, snapshots, and movement guidance. | Secondary page with asset list, snapshot action, and movement summary. |
| Extra Income | Tracks extra income and allocations, with debt links as context. | Secondary page with income form and monthly impact summary. Preserve no automatic debt payment creation for parity. |
| Goals | Tracks goals, progress, required monthly contribution, feasibility, health, priority, and contributions. | Secondary page with goal cards and contribution flow. |
| Recovery Progress | Shows XP, level, title, streaks, badges, and recent XP events. | Secondary page. Event wiring should improve after parity milestone. |
| Data Ownership | Shows local-first status, backup freshness/path, and creates local DB backup copy. | Secondary page. Backup/export/import needs NativePHP storage design before implementation. |
| Summary | Monthly overview, category summaries, top categories, gamification status. | Candidate to merge into Dashboard/Analytics unless preserved as a secondary page for parity. |
| Analytics | Category spending, total spent, budget health, over-budget count, top category insight. | Secondary analytics page with cycle picker as an improvement. |
| Profile | First name, last name, budget start day, theme key, exit action. | Settings/profile page. Budget start day is critical because it changes cycle semantics. |

## Existing Room Schema

The Android Room database is version 12. Tables:

| Table | Purpose | Primary Key |
| --- | --- | --- |
| `monthly_budget` | Budget cycle starting funds. | `monthId` string, format `yyyy-MM` |
| `categories` | Expense categories and monthly limits. | `id` |
| `expenses` | Logged expenses. | `id` |
| `gamification` | Singleton streak, badge, XP state. | `id = 1` |
| `gamification_events` | XP event history. | `id` |
| `user_profile` | Single-user profile and preferences. | `id = 1` |
| `weekly_allowance` | Manual weekly allowance plans. | `weekStartDate` |
| `weekly_review` | Weekly review notes. | `weekStartDate` |
| `weekly_category_allowance` | Category weekly limits. | composite `weekStartDate`, `categoryId` |
| `weekly_recovery_action` | Generated action completion states. | composite `weekStartDate`, `actionText` |
| `debts` | Debt boss records. | `id` |
| `debt_payments` | Debt payment/action history. | `id` |
| `assets` | Current asset values for net worth. | `id` |
| `net_worth_snapshots` | Historical net worth totals. | `id` |
| `extra_income` | Extra income entries and allocation. | `id` |
| `goals` | Financial goals and feasibility inputs. | `id` |
| `goal_contributions` | Contributions toward goals. | `id` |

## Entity Field Contracts

### `monthly_budget`

- `monthId`: string, `yyyy-MM`
- `startDate`: ISO date
- `startingFunds`: decimal

### `categories`

- `id`: integer
- `name`: string
- `color`: integer in Android, should become hex string or design token in Laravel
- `icon`: string, currently emoji/icon identifier
- `budgetLimit`: decimal
- `isActive`: boolean

### `expenses`

- `id`: integer
- `amount`: decimal
- `description`: string
- `date`: ISO date
- `categoryId`: foreign key to categories
- `isRecurring`: boolean
- `photoPath`: nullable string
- `createdAt`: millisecond timestamp in Android, should become Laravel timestamp

### `user_profile`

- `id`: singleton integer
- `firstName`: string
- `lastName`: string
- `createdDate`: ISO date
- `budgetStartDay`: integer, clamped `1..28`
- `themeKey`: string, currently `recovery_arcade`

### Weekly Tables

- `weekly_allowance`: `weekStartDate`, `weekEndDate`, `allowanceAmount`, timestamps
- `weekly_review`: `weekStartDate`, `weekEndDate`, `wentWell`, `challenge`, `nextWeekAdjustment`, timestamps
- `weekly_category_allowance`: `weekStartDate`, `weekEndDate`, `categoryId`, `limitAmount`, `updatedAt`
- `weekly_recovery_action`: `weekStartDate`, `weekEndDate`, `actionText`, `isCompleted`, `updatedAt`

### Debt Tables

- `debts`: name, type, starting/current balance, interest rate, minimum payment, due day, debt-review flag, interest flag, strategy, notes, created date, closed date
- `debt_payments`: debt id, amount, date, payment type, notes, created timestamp

### Net Worth Tables

- `assets`: name, asset type, current value, notes, timestamps, active flag
- `net_worth_snapshots`: snapshot date, total assets, total debts, net worth, notes, timestamps

### Extra Income Tables

- `extra_income`: source, income type, amount, date received, allocation type, nullable linked debt id, nullable linked goal id, notes, timestamps

### Goal Tables

- `goals`: name, goal type, target amount, current amount, nullable target date, monthly contribution target, priority, health classification, status, notes, timestamps, completed date
- `goal_contributions`: goal id, amount, contribution date, source type, nullable linked extra income id, notes, timestamps

### Gamification Tables

- `gamification`: singleton streak state, badges as comma-separated IDs, total expenses logged, total XP
- `gamification_events`: event type, XP earned, occurred date, message, nullable related id, created timestamp

## Enumerations To Preserve

Debt:

- `DebtType`: `CREDIT_CARD`, `PERSONAL_LOAN`, `STORE_ACCOUNT`, `VEHICLE_FINANCE`, `MORTGAGE`, `FAMILY_FRIEND`, `DEBT_REVIEW`, `OTHER`
- `DebtStrategy`: `SNOWBALL`, `AVALANCHE`, `HYBRID`
- `DebtPaymentType`: `MINIMUM`, `EXTRA`, `SETTLEMENT`, `ADJUSTMENT`, `INTEREST`, `FEE`

Net worth:

- `AssetType`: `BANK_ACCOUNT`, `EMERGENCY_FUND`, `CASH`, `INVESTMENT`, `RETIREMENT`, `PROPERTY`, `VEHICLE`, `BUSINESS`, `OTHER`

Extra income:

- `ExtraIncomeType`: `OVERTIME`, `FREELANCE`, `BONUS`, `SIDE_PROJECT`, `ONCE_OFF`, `REIMBURSEMENT`, `CASH_GIFT`, `SALE_OF_ITEM`, `REFUND`, `OTHER`
- `ExtraIncomeAllocationType`: `UNALLOCATED`, `DEBT_PAYMENT`, `EMERGENCY_FUND`, `GOAL_CONTRIBUTION`, `LIVING_EXPENSES`, `PERSONAL_REWARD`, `BUFFER`, `OTHER`

Goals:

- `GoalType`: `EMERGENCY_FUND`, `DEBT_PAYOFF`, `ESSENTIAL_ITEM`, `RENT_DEPOSIT`, `HOLIDAY_TRAVEL`, `SCHOOL_FEES`, `HOME_IMPROVEMENT`, `INVESTMENT`, `CUSTOM`
- `GoalStatus`: `ACTIVE`, `PAUSED`, `COMPLETED`, `CANCELLED`, `DEFERRED`
- `GoalHealthClassification`: `HEALTHY`, `NEUTRAL`, `RISKY`
- `GoalFeasibilityStatus`: `FEASIBLE`, `TIGHT`, `RISKY`, `NOT_FEASIBLE`
- `GoalPriority`: `CRITICAL`, `HIGH`, `MEDIUM`, `LOW`
- `GoalContributionSourceType`: `REGULAR_SAVING`, `EXTRA_INCOME`, `TRANSFER`, `ADJUSTMENT`, `OTHER`

Gamification:

- `RecoveryXpEventType`: `LOG_EXPENSE`, `SET_WEEKLY_ALLOWANCE`, `COMPLETE_WEEKLY_REVIEW`, `RECOVERY_ACTION_COMPLETED`, `DEBT_PAYMENT`, `EXTRA_DEBT_PAYMENT`, `DEBT_DEFEATED`, `NET_WORTH_SNAPSHOT`, `NET_WORTH_IMPROVED`, `LOG_EXTRA_INCOME`, `ALLOCATE_EXTRA_TO_RECOVERY`, `CREATE_GOAL`, `GOAL_CONTRIBUTION`, `COMPLETE_GOAL`, `BACKUP_CREATED`
- `Badge`: `first_entry`, `week_warrior`, `budget_hero`, `streak_master`, `first_debt_attack`, `extra_payment_strike`, `net_worth_tracker`, `extra_income_mover`, `goal_started`, `goal_finished`, `recovery_review`

Weekly:

- `WeeklyAllowanceStatus`: `NOT_SET`, `STABLE`, `WATCHFUL`, `PRESSURED`, `CRITICAL`, `OVER_PLAN`

## Calculation Contracts

### Budget Cycle Resolver

User-facing terminology is Budget Cycle, not month.

Given a date and `budgetStartDay`:

1. Clamp start day to `1..28`.
2. If `date.dayOfMonth >= startDay`, anchor the cycle to the date's month.
3. Otherwise anchor the cycle to the previous month.
4. `monthId` is the anchor in `yyyy-MM`.
5. Range starts at `YearMonth(monthId).atDay(startDay)`.
6. Range ends at `start + 1 month - 1 day`.

This must be ported exactly.

### Monthly Overview

- Load cycle starting funds from `monthly_budget.startingFunds`.
- Sum expenses within the cycle date range.
- `remaining = startingFunds - totalSpent`.
- `percentageUsed = totalSpent / startingFunds * 100`, or `0` when no budget.
- `isOverBudget = totalSpent > startingFunds`.

### Category Spending

- For each active category, sum expenses in cycle range.
- `percentageUsed = spent / budgetLimit * 100`, or `0` when no limit.
- `remaining = budgetLimit - spent`.
- `isOverBudget = spent > budgetLimit`.
- Sort descending by total spent.

### Daily Trend

- Use the cycle date range, not always the last seven calendar days.
- Window is clamped to the cycle length.
- Sum expenses per day.

### Weekly Allowance

- Weeks run Monday through Sunday.
- Only non-recurring expenses count against the weekly allowance.
- If allowance is missing, status is `NOT_SET` and remaining is `-spent`.
- `remaining = allowanceAmount - spent`.
- `daysRemaining = days between today and week end + 1`, minimum `1`.
- `safeDailySpend = remaining / daysRemaining` when remaining is positive, otherwise `0`.
- Status:
  - If allowance is `<= 0`, return `OVER_PLAN` when spent is positive, otherwise `STABLE`.
  - If spent exceeds allowance, return `OVER_PLAN`.
  - Calculate elapsed days in the week, expected spend, pace ratio, and remaining ratio.
  - `CRITICAL` when remaining ratio is `<= 0.10`.
  - `PRESSURED` when pace ratio is `> 1.35`.
  - `WATCHFUL` when pace ratio is `> 1.10`.
  - Otherwise `STABLE`.

### Debt Bosses

- `damageDealt = max(startingBalance - currentBalance, 0)`.
- `progressPercentage = damageDealt / startingBalance * 100`, clamped `0..100`; zero starting balance is `100`.
- Simple payoff projection is `ceil(currentBalance / minimumPayment)` months when both values are positive.
- Payment balance change:
  - `INTEREST` and `FEE` increase current balance.
  - `ADJUSTMENT` records history but does not alter current balance.
  - `MINIMUM`, `EXTRA`, `SETTLEMENT` reduce current balance.
  - Balance never goes below zero.
  - Closed date is set when balance reaches zero.

### Debt Battle Summary

- Current implementation uses calendar month boundaries for debt payments.
- Minimum payments sum `MINIMUM`.
- Extra payments sum `EXTRA` and `SETTLEMENT`.
- Interest/fees sum `INTEREST` and `FEE`.
- `netDamage = minimum + extra - interestAndFees`.
- Strongest attack is the largest extra or settlement payment with debt name.

Migration decision: change this to budget-cycle boundaries for consistency, but document it as a parity deviation.

### Net Worth

- `currentNetWorth = total active assets - total current debt balances`.
- Snapshot stores total assets, total debts, net worth, date, and notes.
- Movement compares latest snapshot to previous snapshot.
- Debt movement is `previous.totalDebts - latest.totalDebts`.

### Extra Income

- Entries are summarized by budget cycle.
- Recovery allocations are `DEBT_PAYMENT`, `EMERGENCY_FUND`, `GOAL_CONTRIBUTION`, and `BUFFER`.
- Personal/living allocations are `LIVING_EXPENSES`, `PERSONAL_REWARD`, and `OTHER`.
- `recoveryPercentage = recoveryAmount / totalIncome * 100`, or `0`.
- Linked debt is informational only; it does not create a debt payment yet.

### Goals

- `remaining = max(targetAmount - currentAmount, 0)`.
- `progressPercentage = currentAmount / targetAmount * 100`, clamped `0..100`.
- Months remaining is based on `YearMonth` difference, minimum `1`.
- Required monthly contribution is `remaining / monthsRemaining`.
- Feasibility:
  - Completed or no remaining amount is `FEASIBLE`.
  - Missing/past target date is `NOT_FEASIBLE`.
  - No monthly target is `RISKY`.
  - Required <= target is `FEASIBLE`.
  - Required <= `target * 1.25` is `TIGHT`.
  - Required <= `target * 2.0` is `RISKY`.
  - Otherwise `NOT_FEASIBLE`.

### Gamification

- Expense logging earns 5 XP and updates streak.
- Same-day expense does not increase streak.
- Consecutive next-day expense increments streak.
- Gaps reset streak to `1`.
- XP levels:
  - 1: 0-39, Facing Reality
  - 2: 40-119, Budget Rookie
  - 3: 120-249, Expense Watcher
  - 4: 250-399, Allowance Defender
  - 5: 400-649, Debt Fighter
  - 6: 650-999, Habit Builder
  - 7: 1000-1499, Recovery Strategist
  - 8: 1500-2199, Net Worth Climber
  - 9: 2200+, Financial Guardian

## Default Seed Data

Default categories:

- Groceries, `#4CAF50`, `🛒`, limit `600`
- Entertainment, `#E91E63`, `🎬`, limit `300`
- Transport, `#2196F3`, `🚗`, limit `400`
- Bills, `#FF9800`, `📄`, limit `800`
- Healthcare, `#F44336`, `🏥`, limit `200`
- Dining, `#9C27B0`, `🍽️`, limit `400`
- Shopping, `#00BCD4`, `🛍️`, limit `500`
- Other, `#9E9E9E`, `📦`, limit `300`

Default profile:

- First name: `User`
- Last name: empty
- Budget start day: `1`
- Theme key: `recovery_arcade`

Default gamification:

- Singleton row with zero streak, zero XP, no badges, no logged expenses.

## Known Gaps To Preserve Or Improve Deliberately

- Recurring expenses are markers only.
- Receipt photo path exists but no complete receipt capture/display flow exists.
- Category color exists but is not fully exposed in dialogs.
- Extra income debt allocation does not create a debt payment.
- Goal links from extra income are not fully active.
- Net worth snapshots store totals only, not per-asset/per-debt line details.
- Recovery XP support exists for many events but most feature flows are not wired.
- Backup import/restore is not implemented.
- Encrypted backup, PIN, biometric/app lock are not implemented.
- Analytics has limited cycle selection.
- Migration tests are missing in the Android app.
- UI workflow tests are missing in the Android app.


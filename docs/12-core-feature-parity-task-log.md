# Core Feature Parity Task Log

Date opened: 2026-06-07

## Scope Decision

Mini Budget V1 is a local-first, single-device application.

- The device is the user boundary.
- Authentication, accounts, multi-user ownership, and cloud synchronization are out of scope.
- NativePHP remains the target runtime, but native packaging and deployment work are deferred.
- Do not run NativePHP build, package, emulator, or deployment commands while completing this log.
- Workflow 9 UI quality work is tracked separately in `docs/13-ui-quality-review-task-log.md`.

## Status Values

- `Planned`
- `In Progress`
- `Blocked`
- `Ready for Review`
- `Completed`
- `Deferred`

## Execution Order

Workstreams must be completed in this order unless a documented dependency allows parallel work:

1. Financial integrity
2. Canonical budget periods
3. Weekly allowance parity
4. Goal intelligence
5. Net worth and extra-income recovery
6. Gamification integrity and integration
7. Backup, verification, and restore

Each agent must:

- Read `AGENTS.md` and the relevant domain specification.
- Inspect sibling actions, models, Livewire components, views, and tests before editing.
- Preserve existing local data through forward-only migrations.
- Add focused Pest coverage for every behavior change.
- Run `vendor/bin/pint --dirty --format agent` after PHP changes.
- Run the smallest affected test set, then the full suite before closing a workstream.
- Update this log with changed files, test commands, results, and unresolved risks.
- Avoid native packaging and deployment commands.

## Workstream 2: Financial Integrity

Status: `Completed`

Goal: make every financial mutation preserve its ledger, balance, and lifecycle invariants.

### FIN-201: Debt Payment Integrity

Status: `Completed`

Scope:

- Cap minimum, extra, and settlement entries to the debt balance remaining.
- Store the effective payment amount, not an amount that did not reduce debt.
- Reject actions against debts that are already closed or have no remaining balance.
- Keep payment creation and debt balance updates in one transaction with row locking.
- Ensure a debt reaches zero once, receives one stable closed date, and cannot silently reopen.
- Add focused tests for overpayment, exact settlement, closed debt rejection, interest, fees, and adjustments.

Acceptance criteria:

- Payment history totals cannot exceed actual debt reduction for reducing payment types.
- A closed debt cannot receive payment, fee, interest, settlement, or adjustment entries.
- Interest and fees still increase open debt balances.
- A reducing action cannot create a zero-value payment.

### FIN-202: Goal Contribution Integrity

Status: `Completed`

Scope:

- Cap contributions to the amount remaining on the goal.
- Store the effective contribution amount.
- Allow contributions only while a goal is active.
- Complete a goal atomically when the target is reached.
- Prevent contributions to completed, paused, deferred, or cancelled goals.
- Add tests for over-contribution, exact completion, invalid lifecycle states, and linked extra income.

Acceptance criteria:

- Contribution history totals cannot exceed the goal target through normal contribution actions.
- Completed goals have a stable completion date and reject later contributions.
- A contribution and goal progress update either both commit or both roll back.

### FIN-203: Goal Ledger Reconciliation

Status: `Completed`

Scope:

- Stop ordinary goal editing from silently rewriting contribution-derived progress.
- Separate opening balance/setup adjustments from later contributions.
- Define a tested reconciliation rule for imported or legacy goals.
- Ensure reducing a target cannot leave impossible contribution history.

Acceptance criteria:

- Goal progress has one documented source of truth.
- Editing descriptive planning fields cannot desynchronize the contribution ledger.
- Any explicit balance correction is recorded as an auditable adjustment.

Progress:

- Ordinary goal editing no longer changes contributed progress.
- A target cannot be reduced below the amount already contributed.
- Opening balances remain supported during initial goal creation.
- Existing and new opening balances are represented by auditable adjustment contributions.

### FIN-204: Database Financial Constraints

Status: `Completed`

Scope:

- Add safe forward migrations for non-negative monetary columns and valid lifecycle relationships where SQLite supports enforcement.
- Add the missing `extra_incomes.linked_goal_id` foreign key or an equivalent migration-safe integrity rule.
- Verify indexes used by mutation and summary queries.
- Add migration/schema tests.

Acceptance criteria:

- Invalid negative balances and orphaned links are rejected at the nearest reliable boundary.
- Existing valid data migrates without reset or loss.

## Workstream 3: Canonical Budget Periods

Status: `Completed`

Goal: make every monthly or cycle-based feature use the same budget-cycle boundaries.

### PERIOD-301: Resolver Contract

- Consolidate cycle ID, start date, end date, current cycle, previous cycle, and date containment in `BudgetCycleResolver`.
- Clamp configured start days consistently.
- Add boundary tests for start day 1, start day 28, month ends, leap years, and year transitions.

### PERIOD-302: Summary Adoption

- Replace calendar-month logic in debt, extra-income, dashboard, analytics, and recovery summaries.
- Include settlement payments in dashboard debt commitments.
- Use explicit cycle terminology in returned summary data.

### PERIOD-303: Historical Stability

- Preserve historical cycle ranges after profile start-day changes.
- Re-anchor only future cycles.
- Add regression tests proving historical records do not move between cycles.

Acceptance criteria:

- The same date produces the same cycle across every feature.
- Dashboard, debt, extra-income, weekly, and reporting totals agree for identical fixtures.

## Workstream 4: Weekly Allowance and Review Parity

Status: `Completed`

Goal: restore the Android app's short-term recovery intelligence.

### WEEK-401: Weekly Calculation Engine

- Exclude recurring commitments from flexible weekly spending.
- Calculate allowance, spent, remaining, overspend, elapsed days, days remaining, expected spend to date, and safe daily spend.
- Make pace status depend on time elapsed, not only total-spend percentages.
- Handle missing allowance, zero allowance, ended weeks, future weeks, and negative availability.

### WEEK-402: Category Pressure

- Activate `weekly_category_allowances`.
- Calculate category spent, remaining, utilization, pressure rank, and primary pressure category.
- Preserve archived-category history.

### WEEK-403: Recovery Actions

- Generate practical recovery suggestions from allowance status and category pressure.
- Keep manual actions supported.
- Prevent duplicate generated actions for the same week and reason.

### WEEK-404: Review and History

- Store a stable weekly review snapshot.
- Add review history and trend data.
- Recalculate open/current weeks after expense edits or deletions without rewriting completed review history.

### WEEK-405: Dashboard Integration

- Provide dashboard summary data for allowance, pace, safe daily spend, pressure, and next action.
- UI presentation remains subject to the separate workflow 9 review where visual changes are substantial.

Acceptance criteria:

- Recurring expenses do not consume flexible weekly allowance.
- Status changes correctly as days elapse with identical spending.
- Historical completed reviews remain understandable after current data changes.

## Workstream 5: Goal Intelligence

Status: `Completed`

Goal: separate goal progress, recovery health, and mathematical feasibility.

### GOAL-501: Feasibility Engine

- Calculate amount remaining, months remaining, required monthly contribution, and target-date feasibility.
- Compare required contributions with known available recovery money.
- Return feasible, tight, risky, or not-feasible status with documented thresholds.

### GOAL-502: Health Classification

- Base health on goal purpose and recovery context rather than progress percentage.
- Keep emergency, essential, and debt-payoff goals distinct from discretionary goals.
- Keep health independent from feasibility.

### GOAL-503: Guidance and Lifecycle

- Generate concise guidance for missing dates, past dates, tight goals, risky goals, and completed goals.
- Implement tested active, paused, deferred, cancelled, and completed transitions.
- Ensure contribution actions obey lifecycle rules from FIN-202.

### GOAL-504: What-If Calculations

- Support calculation-only scenarios for target amount, target date, monthly contribution, and extra income.
- Do not persist scenario values until explicitly applied.

Acceptance criteria:

- Goal summaries expose progress, health, feasibility, required monthly contribution, and guidance as separate values.
- Calculations behave deterministically at date boundaries.

## Workstream 6: Net Worth and Extra-Income Recovery

Status: `Completed`

Goal: make long-term progress explainable and make extra-income allocations real.

### NET-601: Snapshot Detail

- Add immutable snapshot detail rows for assets and debts.
- Capture snapshot date and current values atomically.
- Prevent arbitrary backdating from presenting current balances as historical facts, or mark such snapshots explicitly.

### NET-602: Movement Analysis

- Calculate net-worth movement, asset movement, debt movement, direction, streak, and primary reason.
- Preserve totals-only legacy snapshots with a documented reduced-detail state.

### INCOME-603: Allocation Model

- Support complete or partial allocations across debt, goals, emergency savings, buffer, living costs, personal use, and other.
- Ensure allocations sum to no more than the extra-income amount.
- Keep unallocated value explicit.

### INCOME-604: Transactional Recovery Links

- Debt allocations create linked debt payment records.
- Goal allocations create linked goal contribution records.
- Editing or deleting an allocation must reconcile or reject changes without corrupting downstream ledgers.

### RECOVERY-605: Impact Summaries

- Add cycle-based debt recovery, goals/savings, spending/personal, buffer, unallocated, and primary-impact summaries.
- Add source history and trend data.

Acceptance criteria:

- An allocation shown as debt or goal recovery has actually changed the linked ledger.
- Snapshot movement can be explained from immutable captured details.

## Workstream 7: Gamification Integrity and Integration

Status: `Completed`

Goal: make XP an auditable projection of real recovery events.

### XP-701: Canonical Event Recorder

- Centralize XP event creation.
- Define deterministic event keys and duplicate prevention.
- Keep profile totals derivable from event history.

### XP-702: Expense Reconciliation

- Prevent backdated expenses from moving the latest logged date backwards.
- Recalculate expense count, streaks, badges, and XP after expense edits or deletions.
- Define streak behavior for multiple expenses on one day and missing days.

### XP-703: Recovery Event Wiring

- Add events for weekly reviews, recovery actions, debt payments, debt defeats, goal milestones, net-worth snapshots, extra-income recovery allocations, and verified backups.
- Award behavior, not duplicate button presses.

### XP-704: Profile Rebuild

- Add a tested rebuild action that reconstructs the gamification profile from events.
- Use rebuild logic for repair and import verification.

Acceptance criteria:

- Replaying or rebuilding events produces identical totals.
- Editing or deleting source records cannot leave impossible XP totals.

## Workstream 8: Backup, Verification, and Restore

Status: `Completed`

Goal: create a complete user-controlled local data safety loop.

### BACKUP-801: Versioned Backup Contract

- Define format version, application version, generated timestamp, table manifest, row counts, and checksum.
- Export all Mini Budget domain data needed for complete restoration.
- Exclude framework cache, sessions, jobs, and authentication scaffolding.

### BACKUP-802: Honest Backup Metadata

- Record backup success only after a backup payload has been generated and validated.
- Do not mark a backup successful when merely saving a path or note.
- Track checksum, format version, row counts, and verification status.

### BACKUP-803: Import Validation and Preview

- Validate file type, size, JSON structure, format version, checksum, enums, references, and row counts.
- Produce a preview showing additions, replacements, warnings, and unsupported data before mutation.

### BACKUP-804: Atomic Restore

- Require explicit overwrite confirmation.
- Restore all supported tables in one database transaction with foreign-key-safe ordering.
- Roll back completely on any failure.
- Preserve the pre-restore database until the imported payload passes validation.

### BACKUP-805: Compatibility Tests

- Test current-version round trips.
- Test corrupt, incomplete, duplicate, unsupported-version, and cancelled imports.
- Add fixtures for the oldest supported backup version.

Acceptance criteria:

- A verified export can restore an equivalent domain database.
- Failed validation or restoration leaves existing data unchanged.
- Backup freshness reflects a real successful backup.

## Verification Ledger

| Date | Task | Command | Result | Notes |
|---|---|---|---|---|
| 2026-06-07 | Baseline Laravel suite | `php artisan test --compact` | Passed | 63 tests, 298 assertions before parity implementation. |
| 2026-06-07 | Baseline frontend build | `npm run build` | Passed | Native commands intentionally excluded from this task log. |
| 2026-06-07 | FIN-201 and FIN-202 focused suite | `php artisan test --compact tests/Feature/RecordDebtPaymentTest.php tests/Feature/RecordGoalContributionTest.php tests/Feature/GoalsTest.php` | Passed | 19 tests, 93 assertions. |
| 2026-06-07 | Financial integrity full regression suite | `php artisan test --compact` | Passed | 77 tests, 361 assertions. |
| 2026-06-07 | Canonical period focused suite | `php artisan test --compact tests/Unit/BudgetCycleResolverTest.php tests/Feature/DashboardSummaryTest.php tests/Feature/DebtsTest.php tests/Feature/ExtraIncomeTest.php` | Passed | 15 tests, 83 assertions. |
| 2026-06-07 | Weekly allowance focused suite | `php artisan test --compact tests/Feature/WeeklyReviewTest.php tests/Feature/DashboardTest.php` | Passed | Pace, category pressure, safe daily spend, and history covered. |
| 2026-06-07 | Goal intelligence focused suite | `php artisan test --compact tests/Unit/BuildGoalPlanTest.php tests/Feature/GoalsTest.php tests/Feature/RecordGoalContributionTest.php tests/Feature/DashboardSummaryTest.php` | Passed | 16 tests, 92 assertions. |
| 2026-06-07 | Recovery modules focused suite | `php artisan test --compact tests/Feature/NetWorthTest.php tests/Feature/ExtraIncomeTest.php tests/Feature/RecordExtraIncomeTest.php` | Passed | 13 tests, 59 assertions before split-form coverage. |
| 2026-06-07 | Gamification focused suite | `php artisan test --compact tests/Unit/RecordExpenseGamificationTest.php tests/Feature/ExpensesTest.php tests/Feature/WeeklyReviewTest.php tests/Feature/RecordDebtPaymentTest.php tests/Feature/RecordGoalContributionTest.php tests/Feature/RecordExtraIncomeTest.php tests/Feature/NetWorthTest.php tests/Feature/RecoveryProgressTest.php` | Passed | 37 tests, 191 assertions. |
| 2026-06-07 | Backup focused suite | `php artisan test --compact tests/Feature/DataOwnershipTest.php tests/Feature/MiniBudgetFoundationTest.php` | Passed | Versioned backup, checksum, preview, confirmation, and atomic restore covered. |
| 2026-06-07 | Final full regression suite | `php artisan test --compact` | Passed | 102 tests, 465 assertions. |
| 2026-06-07 | Blade compilation | `php artisan view:cache --no-interaction` | Passed | All Blade and Livewire views compiled. |
| 2026-06-07 | Final frontend build | `npm run build` | Passed | Vite production assets generated successfully. |

## Implementation Entries

### 2026-06-07 - Financial Integrity Slice 1

Tasks:

- `FIN-201` completed.
- `FIN-202` completed.
- `FIN-203` started.

Files changed:

- `app/Actions/MiniBudget/RecordDebtPayment.php`
- `app/Actions/MiniBudget/RecordGoalContribution.php`
- `app/Livewire/MiniBudget/Goals.php`
- `resources/views/livewire/mini-budget/goals.blade.php`
- `tests/Feature/RecordDebtPaymentTest.php`
- `tests/Feature/RecordGoalContributionTest.php`
- `tests/Feature/GoalsTest.php`

Behavior:

- Debt reducing actions store only the amount that actually reduces the remaining balance.
- Closed or zero-balance debts reject all new actions and cannot silently reopen.
- Goal contributions store only the amount remaining to reach the target.
- Only active goals accept contributions.
- Goal edits preserve contributed progress and reject targets below saved progress.

Schema impact:

- None in this slice.
- `FIN-204` remains responsible for forward-only database constraints and missing referential integrity.

Verification:

- `vendor/bin/pint --dirty --format agent` passed.
- Focused Pest suite passed with 19 tests and 93 assertions.
- Full Pest suite passed with 77 tests and 361 assertions.

### 2026-06-07 - Workstreams 2-8 Completion

Status:

- Workstreams 2 through 8 completed.
- Workflow 9 remains deferred in `docs/13-ui-quality-review-task-log.md`.

Delivered:

- Auditable debt and goal mutations with effective-amount caps and SQLite integrity triggers.
- Canonical persisted budget-cycle boundaries across dashboard, debt, and extra-income summaries.
- Pace-aware weekly allowance, recurring exclusions, safe daily spend, category limits, recovery suggestions, review snapshots, and history.
- Goal health, feasibility, lifecycle transitions, guidance, and non-persisting what-if calculations.
- Immutable net-worth snapshot details, movement analysis, and current-date enforcement.
- Split extra-income allocation with real linked debt payments and goal contributions.
- Idempotent XP events, profile rebuild, expense edit/delete reconciliation, and recovery-event integration.
- Version-2 backup manifest, SHA-256 checksum, enum/reference validation, import preview, overwrite confirmation, and atomic restore.

Native boundary:

- No NativePHP build, package, emulator, or deployment commands were run.

Final verification:

- `vendor/bin/pint --dirty --format agent` passed.
- `php artisan test --compact` passed with 102 tests and 465 assertions.
- `php artisan view:cache --no-interaction` passed.
- `npm run build` passed.

## Agent Handoff Template

Each completed task entry must record:

- Task ID and final status.
- Files changed.
- Schema/data migration impact.
- Tests added or changed.
- Exact test commands and results.
- Compatibility or migration assumptions.
- Remaining defects or follow-up IDs.

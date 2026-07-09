# Mini Budget Laravel Implementation Checklist

Date: 2026-06-05

Use this checklist when implementation starts. It is intentionally concrete so each item can become a task or pull request.

## Foundation

- [ ] Confirm local-only profile/auth decision.
- [ ] Configure `NATIVEPHP_APP_ID`.
- [ ] Configure `NATIVEPHP_START_URL=/dashboard`.
- [ ] Add Recovery Arcade CSS tokens.
- [ ] Build mobile app shell and bottom navigation.
- [ ] Add `BudgetCycleResolver`.
- [ ] Add money/cents helper.

## Database

- [ ] Create `budget_cycles`.
- [ ] Create `categories`.
- [ ] Create `expenses`.
- [ ] Create `user_profile`.
- [ ] Create `weekly_allowances`.
- [ ] Create `weekly_reviews`.
- [ ] Create `weekly_category_allowances`.
- [ ] Create `weekly_recovery_actions`.
- [ ] Create `debts`.
- [ ] Create `debt_payments`.
- [ ] Create `assets`.
- [ ] Create `net_worth_snapshots`.
- [ ] Create `extra_incomes`.
- [ ] Create `goals`.
- [ ] Create `goal_contributions`.
- [ ] Create `gamification_profiles`.
- [ ] Create `gamification_events`.
- [ ] Create `app_backup_metadata`.
- [ ] Seed default categories.
- [ ] Seed singleton profile.
- [ ] Seed singleton gamification profile.

## Enums

- [ ] Add debt enums.
- [ ] Add asset enums.
- [ ] Add extra income enums.
- [ ] Add goal enums.
- [ ] Add weekly allowance status enum.
- [ ] Add gamification event and badge enums.

## Services

- [ ] Budget cycle summary service.
- [ ] Category spending service.
- [ ] Dashboard summary service.
- [ ] Weekly allowance service.
- [ ] Debt boss service.
- [ ] Net worth service.
- [ ] Extra income impact service.
- [ ] Goal planning service.
- [ ] Gamification service.
- [ ] Backup service.
- [ ] Android import service.

## Pages

- [ ] Dashboard.
- [ ] Expenses.
- [ ] Add/edit expense.
- [ ] Categories.
- [ ] Debt Bosses.
- [ ] More.
- [ ] Weekly Review Summary.
- [ ] Net Worth.
- [ ] Extra Income.
- [ ] Goals.
- [ ] Recovery Progress.
- [ ] Data Ownership.
- [ ] Analytics.
- [ ] Summary.
- [ ] Profile.

## Tests

- [ ] Budget cycle resolver tests.
- [ ] Money conversion tests.
- [ ] Seeder/default data tests.
- [ ] Expense create/update/delete tests.
- [ ] Category soft-delete tests.
- [ ] Weekly allowance status tests.
- [ ] Debt payment balance tests.
- [ ] Net worth snapshot tests.
- [ ] Extra income impact tests.
- [ ] Goal feasibility tests.
- [ ] Gamification streak/XP tests.
- [ ] Dashboard render test.
- [ ] Mobile navigation browser smoke test.
- [ ] Android import fixture tests.

## NativePHP Verification

- [ ] Browser app loads without errors.
- [ ] `npm run build` succeeds.
- [ ] `php artisan test --compact` succeeds.
- [ ] NativePHP Android build/run succeeds.
- [ ] App opens to Dashboard.
- [ ] SQLite data persists after app restart.
- [ ] Backup action works on Android device/emulator.

## Improvement Backlog After Parity

- [ ] Recurring expense rules.
- [ ] Receipt photo capture/display.
- [ ] Category color picker.
- [ ] Extra income split allocations.
- [ ] Optional debt payment creation from extra income.
- [ ] Goal edit/pause/cancel/defer.
- [ ] XP events wired across all recovery flows.
- [ ] Encrypted backup and restore/import.
- [ ] PIN/biometric app lock.
- [ ] Interest-aware debt projection.
- [ ] Net worth snapshot line items.


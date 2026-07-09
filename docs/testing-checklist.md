# Testing Checklist

## Purpose
Every future Mini Budget feature must include appropriate tests and regression checks. The test depth should match the risk of the change.

## Current Test Stack
- Laravel tests use Pest 4.
- Livewire behavior should be tested with Livewire/Pest feature tests.
- Browser-critical flows should use Pest browser tests when practical.
- NativePHP behavior must be smoke-tested on an Android emulator/device when storage, packaging, permissions, or native file paths are involved.
- Main Laravel command:

```bash
php artisan test --compact
```

- PHP formatting command after PHP changes:

```bash
vendor/bin/pint --dirty --format agent
```

- Frontend production build command when UI/assets change:

```bash
npm run build
```

The migrated Android docs may mention `./gradlew test` or `connectedAndroidTest`; those commands apply to the legacy source app in `../Budget`, not to new Laravel implementation work.

## Test Types

### Unit Tests
Use for:
- Calculations.
- Helpers.
- Services and actions.
- Data transformations.
- Validation rules.
- Enum mapping.
- Import/export mapping.

### Feature Tests
Use for:
- Screen workflows.
- Creating records.
- Editing records.
- Deleting records.
- Persistence behavior.
- User-facing flows.
- Livewire component actions.

### Regression Checks
Use for:
- Existing dashboard still loads.
- Existing expense creation still works.
- Existing expense edit/delete still works.
- Existing category summaries still work.
- Existing user details still work.
- Existing local storage still works.

## Required Checklist Per Task
Before completing any future task, confirm:

- [ ] Existing tests pass.
- [ ] New calculations have unit tests.
- [ ] New user flows have feature or UI tests where practical.
- [ ] Existing core flows were not broken.
- [ ] Empty states were checked.
- [ ] Edit and delete flows were checked where relevant.
- [ ] Local storage behavior was checked.
- [ ] Laravel migrations were added and documented for schema changes.
- [ ] Migration tests were added for non-trivial schema changes.
- [ ] Documentation was updated.
- [ ] Change log was updated.
- [ ] Task log was updated.

## Core Regression Checklist
- [ ] App launches successfully.
- [ ] Dashboard screen loads.
- [ ] Expense list loads.
- [ ] Expense can be created.
- [ ] Expense can be edited.
- [ ] Expense can be deleted.
- [ ] Recurring expense marker can be set and preserved.
- [ ] Recurring expenses do not count against weekly allowance spend.
- [ ] Weekly allowance category pressure identifies the largest non-recurring category.
- [ ] Weekly review notes can be saved and reloaded.
- [ ] Weekly allowance history displays recent saved weeks.
- [ ] Category-specific weekly limits can be set and reflected in pressure output.
- [ ] Recovery actions can be marked completed and remain completed after reload.
- [ ] Weekly review summary screen loads current summary and trend history.
- [ ] Debt boss list loads.
- [ ] Debt boss can be added.
- [ ] Debt payment reduces current HP.
- [ ] Interest/fee action increases current HP.
- [ ] Debt battle summary calculates minimum, extra, interest/fees, and net damage.
- [ ] Net Worth screen loads from More.
- [ ] Asset can be added and current net worth updates.
- [ ] Asset value can be updated.
- [ ] Net worth snapshot can be saved and shown in recent snapshots.
- [ ] Net worth calculation uses current debt boss balances.
- [ ] Extra Income screen loads from More.
- [ ] Extra income can be added.
- [ ] Extra income allocation buckets update monthly impact totals.
- [ ] Debt-linked extra income shows the linked debt name.
- [ ] Goals screen loads from More.
- [ ] Goal can be added.
- [ ] Goal feasibility calculates required monthly contribution.
- [ ] Goal contribution updates progress and completes a goal when target is reached.
- [ ] Recovery Progress screen loads from More.
- [ ] Expense logging awards recovery XP.
- [ ] Recovery XP events appear in recent events.
- [ ] XP levels and titles update as XP grows.
- [ ] Data Ownership screen loads from More.
- [ ] Local backup can be created.
- [ ] Backup status records last backup date and path.
- [ ] Bottom navigation has no more than five primary destinations.
- [ ] More screen loads and opens Summary, Weekly Review, Analytics, Net Worth, Extra Income, Goals, Recovery Progress, Data Ownership, and Profile.
- [ ] Expense filters work for all, day, week, and recurring monthly views.
- [ ] Category list loads.
- [ ] Category can be created.
- [ ] Category can be edited.
- [ ] Category can be soft deleted.
- [ ] Summary screen loads.
- [ ] Analytics screen loads.
- [ ] Profile screen loads and saves user details.
- [ ] Existing locally stored data remains readable.
- [ ] No cloud/network access is required.
- [ ] NativePHP Android app still opens to Dashboard after packaging.
- [ ] SQLite data persists after NativePHP app restart.

## Current Coverage Gaps
- Laravel domain tests still need to be created.
- Livewire UI workflow tests still need to be created.
- Browser smoke tests still need to be created.
- Android source test coverage exists only in the legacy app and must be ported to Pest equivalents.
- Import tests are needed for Android-to-Laravel data migration.
- NativePHP device/emulator smoke testing is needed before release.

# Style Revamp Plan

## NativePHP Migration Note

This plan was migrated from the Android source project. Apply the visual direction in the Laravel/NativePHP app using Tailwind CSS 4 tokens, Blade components, Livewire pages, and Flux UI components instead of Android XML resources and RecyclerView.

## Direction
- Use the Recovery Arcade direction as the single visual style for the NativePHP app.
- Keep strong hierarchy, compact controls, clear totals, and supportive recovery copy.
- Do not add a separate light/dark theme toggle unless explicitly requested.
- Keep visual decisions practical for repeated use: Tailwind theme tokens, reusable cards, status pills, progress bars, and consistent spacing.

## Design System Baseline
- **Canvas:** `ra-bg`.
- **Panels:** `ra-surface-card` with `ra-border`.
- **Nested panels:** `ra-surface-elevated`.
- **Text:** `ra-text`, `ra-text-muted`, and `ra-text-subtle`.
- **Accent:** use `ra-primary` for active focus/progress and `ra-accent` for XP/rewards.
- **Cards:** 24px radius, subtle border, minimal glow only for current-focus cards.
- **Numbers:** currency must use Laravel money formatting helpers backed by integer cents.

## Rollout Order
1. **Dashboard**
   - Status: initial revamp applied.
   - Aligned budget progress, generated rows, and text hierarchy with the Expenses screen.

2. **Analytics**
   - Status: initial revamp applied.
   - Converted summary cards and text hierarchy to the shared panel/card language.

3. **Categories**
   - Status: initial revamp applied.
   - Modernized category rows and category creation dialogs.

4. **Profile and Settings**
   - Status: initial revamp applied.
   - Grouped personal data into a clean panel and standardized button styling.

5. **Forms and Dialogs**
   - Status: initial revamp applied.
   - Standardized input treatment across expense, category, profile, and budget forms.
   - Ensure edit flows preserve existing values and show concise validation.

## Next Functional Improvements
- Expand recurring expenses from a monthly marker into recurrence rules, such as monthly, weekly, custom interval, next due date, and paused status.
- Add budget planning workflows around recurring monthly commitments.
- Introduce more deliberate expense review flows: duplicate detection, quick edit, bulk delete, and better empty states.
- Add export/import after the data model stabilizes.

## Expense Screen Follow-Ups
- Use pagination, lazy loading, or efficient Livewire list rendering when expense volume grows or section behavior becomes more complex.
- Add persisted filter preference if users repeatedly return to the same expense view.
- Consider a dedicated recurring-expense management screen if recurrence rules expand beyond a monthly marker.

## QA Checklist
- Run `php artisan test --compact`.
- Run `vendor/bin/pint --dirty --format agent` after PHP edits.
- Run `npm run build` after frontend changes.
- Check day/week/monthly recurring filtering with empty, small, and multi-page datasets.
- Verify text does not wrap awkwardly on narrow screens.
- Confirm delete/edit actions remain discoverable through clear mobile controls and consistent row affordances.

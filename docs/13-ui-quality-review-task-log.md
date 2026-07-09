# UI Quality Review Task Log

Date opened: 2026-06-07

Status: `Completed`

## Approved Standards

Approved by the owner on 2026-06-07.

- Apply this quality pass to every Mini Budget page and shared layout.
- Use mobile-first Tailwind classes and named breakpoints such as `sm`, `md`, and `lg`.
- Do not use arbitrary breakpoints, literal viewport dimensions, handwritten media queries, or arbitrary `px`/`rem` sizing.
- Use Flux Pro components wherever an applicable component exists.
- Do not add custom Blade UI components.
- Keep normal mobile typography within `text-xs`, `text-sm`, and `text-base`; use `text-lg` sparingly.
- Center card headings, tabs, and section controls unless the content requires another alignment.
- Keep extreme monetary values, including `R 10,000,000,000.00`, contained and readable.
- Prefer responsive stacking, `min-w-0`, wrapping, and tabular numerals over clipping or truncating values.
- Keep copy short and suitable for a mobile application.
- Apply theme colors consistently to cards, navigation, fields, menus, popovers, and modals.
- Match the Android V1 themes: `Recovery Arcade` and `Soft Recovery`.

## Implementation Order

1. Global themes, typography, spacing, navigation, modals, and numeric rules.
2. Flux conversion for surfaces, tabs, badges, callouts, progress, fields, selects, dates, uploads, and confirmations.
3. Dashboard and primary pages.
4. Secondary pages and all interaction states.
5. Static responsive audit, tests, view compilation, frontend build, and browser-log review.

## Boundary

This workflow corresponds to improvement workstream 9.

- It is intentionally separate from core workstreams 2–8.
- Agents may record UI issues discovered while implementing core behavior.
- Broad implementation is approved within the standards above.
- Small UI changes strictly required to expose or validate an approved core feature are allowed, but must follow existing components and styles.

## Review Workflow

1. Inventory each screen and reusable layout.
2. Capture the issue, affected viewport, severity, and user impact.
3. Propose the smallest practical correction.
4. Identify whether the correction changes product behavior or only presentation.
5. Present grouped proposals to the owner.
6. Implement only approved groups.
7. Add browser or Livewire coverage for approved interactive changes.

## UI-901: Theme Application

Status: `Completed`

Issues:

- The stored theme preference is not applied.
- The main layout currently forces dark mode.
- Theme option names do not yet map to a documented token system.

Decision:

- Retain `Recovery Arcade` and `Soft Recovery`.
- Themes change color tokens only; typography and density stay consistent.
- System preference is not a separate V1 theme.

## UI-902: More Hub Accuracy

Status: `Completed`

Issues:

- Several implemented features are still labelled pending.
- Recovery Progress copy does not reflect the existing screen.
- Feature grouping will become crowded as parity work is completed.

Review decisions required:

- Confirm grouping and ordering.
- Confirm status-label language.
- Confirm whether completed core features receive dashboard shortcuts.

## UI-903: Dashboard Information Architecture

Status: `Completed`

Candidate additions:

- Weekly allowance and safe daily spend.
- Category pressure and recovery action.
- Debt movement.
- Goal feasibility.
- Net-worth movement.
- Extra-income impact.
- Backup health.
- Recovery XP.

Review decisions required:

- Select the primary dashboard hierarchy.
- Set a maximum card count.
- Decide which summaries are collapsible or routed to detail pages.

## UI-904: Loading, Empty, Error, and Confirmation States

Status: `Completed`

Issues to audit:

- Long-running Livewire action feedback.
- Empty states for every financial module.
- Domain-error presentation for closed debts, completed goals, invalid imports, and allocation conflicts.
- Confirmation language for destructive and overwrite actions.

## UI-905: Accessibility

Status: `Completed`

Audit scope:

- Keyboard and focus order.
- Modal focus trapping and return.
- Form labels and error association.
- Icon-only action names.
- Color contrast and non-color status indicators.
- Screen-reader meaning for charts, progress bars, and monetary trends.
- Reduced-motion behavior.
- Touch target sizes for mobile use.

## UI-906: Responsive Native Layout

Status: `Completed`

Audit scope:

- Small phone heights and widths.
- Software keyboard overlap.
- Bottom-navigation safe areas.
- Modal and sheet behavior.
- Long currency values and translated copy.
- Landscape and tablet behavior where supported.

## UI-907: Visual Consistency

Status: `Completed`

Audit scope:

- Card hierarchy and density.
- Heading levels.
- Spacing rhythm.
- Badge/status vocabulary.
- Money formatting and positive/negative emphasis.
- Flux component reuse.
- Removal of one-off styles where tokens or existing components suffice.

## Issue Intake

Agents working on core features should append discoveries here using:

| ID | Screen | Severity | Issue | Proposed Direction | Owner Decision |
|---|---|---|---|---|---|
| UI-DISC-001 | Global layout | High | Stored theme is ignored and dark mode is forced. | Apply the Android theme palette at the layout boundary. | Approved |
| UI-DISC-002 | More | Medium | Implemented features retain stale pending labels. | Replace roadmap language with concise navigation. | Approved |
| UI-DISC-003 | Global metrics | High | Multi-column mobile cards can overflow with large values. | Stack on mobile and wrap tabular values. | Approved |
| UI-DISC-004 | Global controls | Medium | Native and custom controls duplicate Flux functionality. | Replace applicable controls with Flux Pro. | Approved |
| UI-DISC-005 | Global typography | Medium | Large headings and long copy consume mobile space. | Reduce type scale and shorten copy. | Approved |

## Approval Gate

UI-901 through UI-907 were approved on 2026-06-07.

## Completion Record

Completed on 2026-06-07.

- Added Android parity for `Recovery Arcade` and `Soft Recovery`.
- Applied the saved theme to the full shell and Flux appearance system.
- Extended theme colors to cards, fields, navigation, modals, and overlays.
- Converted application surfaces, selects, filters, date controls, progress indicators, badges, callouts, buttons, and modals to Flux where applicable.
- Removed arbitrary viewport and literal unit sizing from Mini Budget views.
- Reduced oversized mobile typography and shortened implementation-oriented copy.
- Added responsive stacking and wrapping for large financial values.
- Added UI regression coverage for themes, Flux adoption, typography, responsive classes, and numeric containment.

Verification:

- `vendor/bin/pint --dirty --format agent`
- `php artisan test --compact` — 106 tests, 482 assertions
- `php artisan view:cache --no-interaction`
- `npm run build`
- Browser log check returned no existing browser log file.

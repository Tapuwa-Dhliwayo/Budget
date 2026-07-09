@php($summary = $this->summary)
@php($budgetCycle = $summary['budget_cycle'])
@php($overview = $summary['overview'])
@php($plan = $summary['recovery_plan'])
@php($comparison = $summary['comparison'])

<section class="space-y-3">

    {{-- ═══════════════════════════════════════════
         RECOVERY PLAN CARD
    ════════════════════════════════════════════ --}}
    <flux:card class="overflow-hidden p-5">

        {{-- Header row --}}
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-normal text-ra-primary-soft">Recovery plan</p>
                <p class="mt-1 font-display min-w-0 break-words text-base font-semibold tabular-nums leading-tight text-ra-text">
                    Hello, {{ $summary['user_name'] }}.
                </p>
                <p class="mt-0.5 font-body text-xs text-ra-text-subtle">
                    {{ \Carbon\CarbonImmutable::parse($budgetCycle['start_date'])->format('j M') }}
                    –
                    {{ \Carbon\CarbonImmutable::parse($budgetCycle['end_date'])->format('j M') }}
                </p>
            </div>

            <flux:button
                wire:click="openBudgetEditor"
                variant="primary"
                size="sm"
            >
                Set budget
            </flux:button>
        </div>

        {{-- Three-up stat row --}}
        <div class="mt-4">
            <flux:card size="sm" class="overflow-hidden p-0 sm:grid sm:grid-cols-3 sm:gap-2 sm:bg-transparent sm:p-0">
                <div class="flex items-center justify-between border-b border-white/5 p-3 sm:mb-panel sm:block sm:border-b-0">
                    <p class="font-body text-xs uppercase tracking-tight text-ra-text-subtle">
                        Spendable
                    </p>

                    <p class="font-display text-sm font-semibold leading-none text-ra-text sm:mt-2">
                        {{ $this->formatMoney($plan['spendable_after_commitments_cents']) }}
                    </p>
                </div>

                <div class="flex items-center justify-between border-b border-white/5 p-3 sm:mb-panel sm:block sm:border-b-0">
                    <p class="font-body text-xs uppercase tracking-tight text-ra-text-subtle">
                        Spent
                    </p>

                    <p class="font-display text-sm font-semibold leading-none text-ra-text sm:mt-2">
                        {{ $this->formatMoney($plan['spent_from_spendable_cents']) }}
                    </p>
                </div>

                <div class="flex items-center justify-between p-3 sm:mb-panel sm:block">
                    <p class="font-body text-xs uppercase tracking-tight text-ra-text-subtle">
                        Remaining
                    </p>

                    <p class="font-display text-sm font-semibold leading-none {{ $plan['remaining_after_expenses_cents'] < 0 ? 'text-ra-danger' : 'text-ra-success' }} sm:mt-2">
                        {{ $this->formatMoney($plan['remaining_after_expenses_cents']) }}
                    </p>
                </div>
            </flux:card>
        </div>

        {{-- Pressure panel --}}
        <flux:card size="sm" class="mt-3 min-w-0 p-4">
            {{-- Status badge + percentage --}}
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatPercent($plan['percentage_used']) }}</p>
                    <p class="font-body text-sm uppercase tracking-tight text-ra-text-subtle">Pressure</p>
                </div>

                <span class="rounded-full border px-2.5 py-0.5 font-body text-sm font-bold uppercase tracking-tight {{ $plan['is_over_plan'] ? 'border-ra-danger/40 bg-ra-danger/10 text-ra-danger' : 'border-ra-success/35 bg-ra-success/10 text-ra-success' }}">
                    {{ $plan['is_over_plan'] ? 'Over plan' : 'On plan' }}
                </span>
            </div>

            {{-- Detail rows --}}
            <div class="mt-4 divide-y divide-ra-border/50">
                <div class="flex items-center justify-between gap-3 py-2.5 font-body text-sm">
                    <span class="text-ra-text-muted">Cycle budget</span>
                    <span class="font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($budgetCycle['starting_funds_cents']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5 font-body text-sm">
                    <span class="text-ra-text-muted">Extra income</span>
                    <span class="font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($plan['extra_income_cents']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5 font-body text-sm">
                    <span class="text-ra-text-muted">Debt commitment</span>
                    <span class="font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($plan['debt_commitment_cents']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5 font-body text-sm">
                    <span class="text-ra-text-muted">Recovery stash</span>
                    <span class="font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($plan['savings_and_goals_commitment_cents']) }}</span>
                </div>
            </div>

            {{-- Guidance callout --}}
            <div class="mt-4 flex gap-3 rounded-xl border border-ra-border bg-ra-bg/40 px-4 py-3">
                <div class="mt-0.5 shrink-0 w-0.5 rounded-full {{ $plan['is_over_plan'] ? 'bg-ra-danger/60' : 'bg-ra-primary/60' }}"></div>
                <p class="font-body text-sm leading-relaxed text-ra-text-muted">{{ $plan['guidance'] }}</p>
            </div>
        </flux:card>
    </flux:card>

    {{-- ═══════════════════════════════════════════
         CYCLE REALITY CARD
    ════════════════════════════════════════════ --}}
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="font-body text-lg font-semibold uppercase tracking-normal text-ra-accent">Cycle reality</p>
                <p class="mt-1 font-display min-w-0 break-words text-base font-semibold leading-tight text-ra-text">Track the money.</p>
            </div>

            @if ($comparison['previous_month_id'])
                <div class="text-right">
                    <p class="font-body text-base uppercase tracking-tight text-ra-text-subtle">vs last cycle</p>
                    <p class="mt-1 font-body text-xs font-semibold tabular-nums text-ra-text">
                        {{ $this->formatSignedMoney($comparison['difference_cents']) }}
                    </p>
                </div>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <flux:card size="sm" class="flex flex-col gap-1.5 p-4">
                <p class="font-body text-base uppercase tracking-tight text-ra-text-subtle">Gross spend</p>
                <p class="font-display text-sm font-semibold text-ra-text">{{ $this->formatMoney($overview['total_spent_cents']) }}</p>
                <p class="font-body text-xs leading-snug text-ra-text-muted">Before plan commitments</p>
            </flux:card>

            <flux:card size="sm" class="flex flex-col gap-1.5 p-4">
                <p class="font-body text-base uppercase tracking-tight text-ra-text-subtle">Raw remaining</p>
                <p class="font-display text-sm font-semibold {{ $overview['remaining_cents'] < 0 ? 'text-ra-danger' : 'text-ra-text' }}">
                    {{ $this->formatMoney($overview['remaining_cents']) }}
                </p>
                <p class="font-body text-xs leading-snug text-ra-text-muted">
                    @if ($comparison['previous_month_id'])
                        {{ $this->formatPercent($comparison['percentage_change']) }} vs {{ $comparison['previous_month_id'] }}
                    @else
                        No previous data yet
                    @endif
                </p>
            </flux:card>
        </div>
    </flux:card>

    {{-- ═══════════════════════════════════════════
         TOP CATEGORIES CARD
    ════════════════════════════════════════════ --}}
    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-normal text-ra-primary-soft">Top categories</p>
        <p class="mt-1 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Top spending categories</p>

        @if ($summary['top_categories'] === [])
            <div class="mt-4 flex flex-col items-center gap-2 rounded-2xl border border-dashed border-ra-border px-4 py-8 text-center">
                <p class="font-body text-sm text-ra-text-muted">No expenses logged yet.</p>
                <p class="font-body text-xs text-ra-text-subtle">Start with your next purchase to make the plan real.</p>
            </div>
        @else
            <div class="mt-4 space-y-2.5">
                @foreach ($summary['top_categories'] as $category)
                    <flux:card size="sm" wire:key="top-category-{{ $category['name'] }}" class="min-w-0 p-4 transition active:scale-95">
                        <div class="flex items-center justify-between gap-3">
                            {{-- Icon + name --}}
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-2xl border border-ra-border bg-ra-bg/40 text-base">
                                    <span aria-hidden="true">{{ $category['icon'] }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-body text-sm font-semibold text-ra-text">{{ $category['name'] }}</p>
                                    <p class="font-body text-xs text-ra-text-subtle">Limit {{ $this->formatMoney($category['budget_limit_cents']) }}</p>
                                </div>
                            </div>

                            {{-- Amount + % --}}
                            <div class="shrink-0 text-right">
                                <p class="font-body text-sm font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($category['spent_cents']) }}</p>
                                <p class="font-body text-xs tabular-nums {{ $category['is_over_budget'] ? 'text-ra-danger' : 'text-ra-text-subtle' }}">
                                    {{ $this->formatPercent($category['percentage_used']) }}
                                </p>
                            </div>
                        </div>

                        {{-- Progress bar --}}
                        <flux:progress
                            value="{{ min($category['percentage_used'], 100) }}"
                            max="100"
                            class="mt-3 h-1.25 overflow-hidden rounded-full bg-ra-bg/55
                                    **:[[role=progressbar]]:rounded-full
                                    {{ $category['is_over_budget']
                                        ? '**:[[role=progressbar]]:bg-ra-danger'
                                        : '**:[[role=progressbar]]:bg-ra-primary'
                                    }}"
                        />
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    {{-- ═══════════════════════════════════════════
         DAILY TREND CARD
    ════════════════════════════════════════════ --}}
    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-normal text-ra-accent">Daily trend</p>
        <p class="mt-1 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Last {{ count($summary['daily_trend']) }} days.</p>

        {{-- Horizontal scroll strip — more natural on mobile than grid --}}
        <div class="mt-4 -mx-5 px-5">
            <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-none">
                @foreach ($summary['daily_trend'] as $day)
                    @php($isToday = \Carbon\CarbonImmutable::parse($day['date'])->isToday())
                    <flux:card size="sm"
                        wire:key="trend-{{ $day['date'] }}"
                        class="flex min-w-20 shrink-0 flex-col items-center gap-2 rounded-2xl px-3 py-3 text-center {{ $isToday ? 'border-ra-primary/40 bg-ra-primary/8' : '' }}"
                       
                    >
                        <p class="font-body text-base font-semibold uppercase tracking-tight {{ $isToday ? 'text-ra-primary-soft' : 'text-ra-text-subtle' }}">
                            {{ \Carbon\CarbonImmutable::parse($day['date'])->format('D') }}
                        </p>
                        <p class="font-display text-sm font-semibold tabular-nums leading-none text-ra-text">
                            {{ $this->formatMoney($day['amount_cents']) }}
                        </p>
                    </flux:card>
                @endforeach
            </div>
        </div>
    </flux:card>

    {{-- ═══════════════════════════════════════════
         BUDGET EDITOR MODAL
    ════════════════════════════════════════════ --}}
    <flux:modal wire:model="showBudgetEditor" class="max-w-md">
        <form wire:submit="saveBudget" class="space-y-6">
            <div>
                <flux:heading size="lg">Set cycle budget</flux:heading>
                <flux:subheading>
                    Take-home income or starting funds for
                    {{ \Carbon\CarbonImmutable::parse($budgetCycle['start_date'])->format('j M') }}
                    –
                    {{ \Carbon\CarbonImmutable::parse($budgetCycle['end_date'])->format('j M') }}.
                </flux:subheading>
            </div>

            <flux:field>
                <flux:label>Starting funds (ZAR)</flux:label>
                <flux:input wire:model="startingFunds" inputmode="decimal" placeholder="0.00" />
                <flux:error name="startingFunds" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Save cycle
                </flux:button>
            </div>
        </form>
    </flux:modal>

</section>

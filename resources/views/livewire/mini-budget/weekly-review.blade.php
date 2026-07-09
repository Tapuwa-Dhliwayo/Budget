<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Weekly review</p>
                    @if ($summary['week_type'] === 'HEAVY')
                        <span class="rounded-full bg-ra-warning/20 px-2 py-0.5 font-body text-xs font-semibold text-ra-warning">Heavy week</span>
                    @elseif ($summary['week_type'] === 'EXEMPT')
                        <span class="rounded-full bg-ra-primary/20 px-2 py-0.5 font-body text-xs font-semibold text-ra-primary-soft">Planned</span>
                    @endif
                </div>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Weekly spending check</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">{{ $this->weekLabel() }}</p>
            </div>

            <a href="{{ route('more.index') }}" wire:navigate class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-2 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-muted transition hover:text-ra-text">
                Back
            </a>
        </div>

        <div class="mt-5 flex items-center gap-2">
            <flux:button variant="ghost" size="sm" wire:click="previousWeek" icon="chevron-left" />
            <div class="min-w-0 flex-1 rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3 text-center">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Selected week</p>
                <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ $this->weekLabel() }}</p>
            </div>
            <flux:button variant="ghost" size="sm" wire:click="nextWeek" icon="chevron-right" />
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-4">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Allowance</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($summary['allowance_cents']) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Spent</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-danger">{{ $this->formatMoney($summary['spent_cents']) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Remaining</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums {{ $summary['remaining_cents'] >= 0 ? 'text-ra-success' : 'text-ra-danger' }}">
                    {{ $this->formatMoney($summary['remaining_cents']) }}
                </p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Status</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums {{ $summary['status_tone'] === 'danger' ? 'text-ra-danger' : ($summary['status_tone'] === 'warning' ? 'text-ra-warning' : ($summary['status_tone'] === 'success' ? 'text-ra-success' : 'text-ra-text')) }}">
                    {{ $summary['status_label'] }}
                </p>
            </flux:card>
        </div>

        <div class="mt-3 grid gap-3 md:grid-cols-3">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Safe daily spend</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-primary-soft">{{ $this->formatMoney($summary['safe_daily_spend_cents']) }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Days remaining</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">{{ $summary['days_remaining'] }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Expected by now</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">{{ $this->formatMoney($summary['expected_spend_cents']) }}</p>
            </flux:card>
        </div>

        <p class="mt-4 rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3 font-body text-sm text-ra-text-muted">
            {{ $summary['guidance'] }}
        </p>
    </flux:card>

    @if ($recentWeeks !== [])
        <flux:card class="p-5">
            <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Recent weeks</p>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach ($recentWeeks as $week)
                    <flux:card size="sm" wire:key="recent-week-{{ $week['week_start'] }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <p class="font-body text-sm font-semibold text-ra-text">{{ \Carbon\CarbonImmutable::parse($week['week_start'])->format('j M') }} to {{ \Carbon\CarbonImmutable::parse($week['week_end'])->format('j M') }}</p>
                                    @if ($week['week_type'] === 'HEAVY')
                                        <span class="rounded-full bg-ra-warning/20 px-1.5 py-0.5 font-body text-xs font-semibold text-ra-warning">Heavy</span>
                                    @elseif ($week['week_type'] === 'EXEMPT')
                                        <span class="rounded-full bg-ra-primary/20 px-1.5 py-0.5 font-body text-xs font-semibold text-ra-primary-soft">Planned</span>
                                    @endif
                                </div>
                                <p class="mt-1 font-body text-xs text-ra-text-muted">{{ $week['status_label'] }}</p>
                            </div>
                            <p class="{{ $week['remaining_cents'] >= 0 ? 'text-ra-success' : 'text-ra-danger' }} font-display min-w-0 break-words text-base font-semibold tabular-nums">
                                {{ $this->formatMoney($week['remaining_cents']) }}
                            </p>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        </flux:card>
    @endif

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Category pressure</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Give high-risk categories a weekly limit.</p>

        <form wire:submit="saveCategoryLimit" class="mt-5 grid gap-3 md:grid-cols-3">
            <flux:field>
                <flux:label>Category</flux:label>
                <flux:select wire:model="categoryLimitCategoryId" size="sm">
                    <option value="">Choose category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="categoryLimitCategoryId" />
            </flux:field>

            <flux:field>
                <flux:label>Weekly limit (ZAR)</flux:label>
                <flux:input wire:model="categoryLimitAmount" inputmode="decimal" placeholder="0.00" />
                <flux:error name="categoryLimitAmount" />
            </flux:field>

            <div class="flex items-end">
                <flux:button variant="filled" type="submit" wire:loading.attr="disabled">
                    Save limit
                </flux:button>
            </div>
        </form>

        @if ($summary['category_pressures'] === [])
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                Category pressure will appear after flexible expenses or category limits are recorded.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($summary['category_pressures'] as $pressure)
                    <flux:card size="sm" wire:key="weekly-pressure-{{ $pressure['category_id'] }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-body text-sm font-semibold text-ra-text">{{ $pressure['category_icon'] }} {{ $pressure['category_name'] }}</p>
                                <p class="mt-1 font-body text-xs text-ra-text-muted">{{ $pressure['percentage_of_week_spend'] }}% of flexible weekly spending</p>
                            </div>
                            <p class="{{ $pressure['is_over_limit'] ? 'text-ra-danger' : 'text-ra-text' }} font-display min-w-0 break-words text-base font-semibold tabular-nums">
                                {{ $this->formatMoney($pressure['spent_cents']) }}
                            </p>
                        </div>
                        @if ($pressure['limit_cents'] !== null)
                            <p class="mt-2 font-body text-xs {{ $pressure['is_over_limit'] ? 'text-ra-danger' : 'text-ra-text-muted' }}">
                                Limit {{ $this->formatMoney($pressure['limit_cents']) }} ·
                                {{ $pressure['is_over_limit'] ? $this->formatMoney(abs($pressure['limit_remaining_cents'])).' over' : $this->formatMoney($pressure['limit_remaining_cents']).' remaining' }}
                            </p>
                        @endif
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Allowance</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Set the weekly guardrail.</p>

        <form wire:submit="saveAllowance" class="mt-5 space-y-3">
            <div class="grid gap-3 md:grid-cols-2">
                <flux:field>
                    <flux:label>Allowance amount (ZAR)</flux:label>
                    <flux:input wire:model="allowanceAmount" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="allowanceAmount" />
                </flux:field>

                <flux:field>
                    <flux:label>Week type</flux:label>
                    <flux:select wire:model="weekType" size="sm">
                        <option value="STANDARD">Standard — normal budget week</option>
                        <option value="HEAVY">Heavy — bills and large shops expected</option>
                        <option value="EXEMPT">Planned — pause all pressure warnings</option>
                    </flux:select>
                    <flux:error name="weekType" />
                </flux:field>
            </div>

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Save allowance
                </flux:button>
            </div>
        </form>
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Recovery actions</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Choose a practical next step.</p>
            </div>
            <div class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-1 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-subtle">
                {{ $summary['completed_actions'] }}/{{ $summary['total_actions'] }} done
            </div>
        </div>

        <flux:progress class="mt-4" :value="$summary['completion_percent']" max="100" />

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($summary['suggested_actions'] as $suggestion)
                <flux:button
                    wire:key="suggestion-{{ md5($suggestion) }}"
                    variant="ghost"
                    size="sm"
                    wire:click='addSuggestedAction(@js($suggestion))'
                >
                    Add: {{ $suggestion }}
                </flux:button>
            @endforeach
        </div>

        <form wire:submit="addRecoveryAction" class="mt-5 flex flex-col gap-3 md:flex-row">
            <flux:field class="flex-1">
                <flux:label>New action</flux:label>
                <flux:input wire:model="actionText" maxlength="140" placeholder="Call creditor, meal prep, cancel unused sub..." />
                <flux:error name="actionText" />
            </flux:field>

            <div class="flex items-end">
                <flux:button variant="filled" type="submit" wire:loading.attr="disabled">
                    Add action
                </flux:button>
            </div>
        </form>

        @if ($actions->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No recovery actions for this week yet. Add one practical next step.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($actions as $action)
                    <flux:button
                        type="button"
                        wire:key="weekly-action-{{ $action->id }}"
                        wire:click="toggleRecoveryAction({{ $action->id }})"
                        variant="{{ $action->is_completed ? 'primary' : 'filled' }}"
                        class="w-full justify-start"
                    >
                        <span class="{{ $action->is_completed ? 'border-ra-success bg-ra-success text-slate-950' : 'border-ra-border bg-ra-bg/35 text-ra-text-subtle' }} flex size-6 items-center justify-center rounded-full border font-body text-xs font-bold">
                            {{ $action->is_completed ? '✓' : '' }}
                        </span>
                        <span class="{{ $action->is_completed ? 'text-ra-text-subtle line-through' : 'text-ra-text' }} font-body text-sm font-semibold">
                            {{ $action->action_text }}
                        </span>
                    </flux:button>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Reflection</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Capture what happened, then adjust.</p>

        <form wire:submit="saveReview" class="mt-5 space-y-5">
            <flux:field>
                <flux:label>What went well?</flux:label>
                <flux:textarea wire:model="wentWell" rows="3" />
                <flux:error name="wentWell" />
            </flux:field>

            <flux:field>
                <flux:label>What was the main challenge?</flux:label>
                <flux:textarea wire:model="challenge" rows="3" />
                <flux:error name="challenge" />
            </flux:field>

            <flux:field>
                <flux:label>Next week adjustment</flux:label>
                <flux:textarea wire:model="nextWeekAdjustment" rows="3" />
                <flux:error name="nextWeekAdjustment" />
            </flux:field>

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Save review
                </flux:button>
            </div>
        </form>
    </flux:card>
</section>

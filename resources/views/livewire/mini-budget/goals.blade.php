<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Goals</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Turn recovery intentions into visible targets.</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">Track targets, contributions, progress, and completion without hiding pressure.</p>
            </div>

            <a href="{{ route('more.index') }}" wire:navigate class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-2 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-muted transition hover:text-ra-text">
                Back
            </a>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-4">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Active</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $summary['active_count'] }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Saved</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-success">{{ $this->formatMoney($summary['saved_total_cents']) }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Remaining</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-warning">{{ $this->formatMoney($summary['remaining_total_cents']) }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Completed</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-primary-soft">{{ $summary['completed_count'] }}</p>
            </flux:card>
        </div>

        <p class="mt-4 rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3 font-body text-sm text-ra-text-muted">
            {{ $summary['guidance'] }}
        </p>
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Goal list</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Targets and contribution progress</p>
            </div>

            <flux:button variant="primary" size="sm" wire:click="openCreateModal">
                Add goal
            </flux:button>
        </div>

        @if ($goals->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No goals yet. Start with one target that would materially reduce pressure or increase stability.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($goals as $goal)
                    @php($progress = $this->progressPercent($goal->current_amount_cents, $goal->target_amount_cents))
                    @php($plan = $summary['plans'][$goal->id] ?? null)
                    <flux:card size="sm" wire:key="goal-{{ $goal->id }}" class="min-w-0 p-4">
                        <div class="flex flex-col gap-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-display min-w-0 break-words text-base font-semibold text-ra-text">{{ $goal->name }}</p>
                                        <span class="{{ $goal->status->value === 'COMPLETED' ? 'border-ra-success/35 bg-ra-success/10 text-ra-success' : 'border-ra-border bg-ra-bg/35 text-ra-text-subtle' }} rounded-full border px-2 py-1 font-body text-xs font-semibold uppercase tracking-wide">
                                            {{ str($goal->status->value)->replace('_', ' ')->title() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 font-body text-xs text-ra-text-muted">
                                        {{ $this->goalTypeOptions()[$goal->goal_type->value] ?? $goal->goal_type->value }} · {{ $this->priorityOptions()[$goal->priority->value] ?? $goal->priority->value }} priority
                                        @if ($goal->target_date)
                                            · target {{ $goal->target_date->format('j M Y') }}
                                        @endif
                                    </p>
                                </div>

                                <div class="text-right">
                                    <p class="font-display min-w-0 break-words text-base font-semibold text-ra-success">{{ $this->formatMoney($goal->current_amount_cents) }}</p>
                                    <p class="font-body text-xs text-ra-text-muted">of {{ $this->formatMoney($goal->target_amount_cents) }}</p>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between font-body text-xs text-ra-text-muted">
                                    <span>{{ $progress }}% funded</span>
                                    <span>{{ $goal->contributions_count }} contributions</span>
                                </div>
                                <flux:progress class="mt-2" :value="$progress" max="100" />
                            </div>

                            @if ($plan)
                                <div class="grid gap-3 md:grid-cols-3">
                                    <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                        <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Required monthly</p>
                                        <p class="mt-1 font-body text-sm font-semibold text-ra-text">
                                            {{ $plan['required_monthly_contribution_cents'] === null ? 'Add target date' : $this->formatMoney($plan['required_monthly_contribution_cents']) }}
                                        </p>
                                    </div>
                                    <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                        <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Feasibility</p>
                                        <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ str($plan['feasibility_status']->value)->replace('_', ' ')->title() }}</p>
                                    </div>
                                    <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                        <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Recovery health</p>
                                        <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ str($plan['health_classification']->value)->title() }}</p>
                                    </div>
                                </div>

                                <p class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3 font-body text-sm text-ra-text-muted">{{ $plan['guidance'] }}</p>
                            @endif

                            @if ($goal->notes !== '')
                                <p class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3 font-body text-sm text-ra-text-muted">{{ $goal->notes }}</p>
                            @endif

                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($goal->status === \App\Models\Enums\GoalStatus::Active)
                                    <flux:button variant="filled" size="sm" wire:click="openContributionModal({{ $goal->id }})">
                                        Contribute
                                    </flux:button>
                                    <flux:button variant="ghost" size="sm" wire:click="changeStatus({{ $goal->id }}, 'PAUSED')">
                                        Pause
                                    </flux:button>
                                    <flux:button variant="ghost" size="sm" wire:click="changeStatus({{ $goal->id }}, 'DEFERRED')">
                                        Defer
                                    </flux:button>
                                @elseif (in_array($goal->status, [\App\Models\Enums\GoalStatus::Paused, \App\Models\Enums\GoalStatus::Deferred], true))
                                    <flux:button variant="filled" size="sm" wire:click="changeStatus({{ $goal->id }}, 'ACTIVE')">
                                        Resume
                                    </flux:button>
                                @endif
                                <flux:button variant="ghost" size="sm" wire:click="openEditModal({{ $goal->id }})">
                                    Edit
                                </flux:button>
                            </div>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:modal wire:model="showGoalEditor" class="max-w-lg">
        <form wire:submit="saveGoal" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingGoalId ? 'Update goal' : 'Add goal' }}</flux:heading>
                <flux:subheading>Set realistic targets and keep the current saved amount explicit.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Name</flux:label>
                <flux:input wire:model="name" maxlength="80" placeholder="Emergency fund, rent deposit..." />
                <flux:error name="name" />
            </flux:field>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Type</flux:label>
                    <flux:select wire:model="goalType" size="sm">
                        @foreach ($this->goalTypeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="goalType" />
                </flux:field>

                <flux:field>
                    <flux:label>Priority</flux:label>
                    <flux:select wire:model="priority" size="sm">
                        @foreach ($this->priorityOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="priority" />
                </flux:field>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Target amount (ZAR)</flux:label>
                    <flux:input wire:model="targetAmount" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="targetAmount" />
                </flux:field>

                @if ($editingGoalId)
                    <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                        <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Contributed amount</p>
                        <p class="mt-1 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-success">{{ $this->formatMoney($editingCurrentAmountCents) }}</p>
                        <p class="mt-1 font-body text-xs text-ra-text-muted">Use Add contribution to keep progress history auditable.</p>
                    </div>
                @else
                    <flux:field>
                        <flux:label>Opening amount (ZAR)</flux:label>
                        <flux:input wire:model="currentAmount" inputmode="decimal" placeholder="0.00" />
                        <flux:error name="currentAmount" />
                    </flux:field>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Target date</flux:label>
                    <flux:input type="date" wire:model="targetDate" />
                    <flux:error name="targetDate" />
                </flux:field>

                <flux:field>
                    <flux:label>Monthly target (ZAR)</flux:label>
                    <flux:input wire:model="monthlyContributionTarget" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="monthlyContributionTarget" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Notes</flux:label>
                <flux:textarea wire:model="notes" rows="3" placeholder="Optional goal context..." />
                <flux:error name="notes" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    {{ $editingGoalId ? 'Save changes' : 'Add goal' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showContributionEditor" class="max-w-lg">
        <form wire:submit="saveContribution" class="space-y-5">
            <div>
                <flux:heading size="lg">Add contribution</flux:heading>
                <flux:subheading>Every contribution updates goal progress immediately.</flux:subheading>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Amount (ZAR)</flux:label>
                    <flux:input wire:model="contributionAmount" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="contributionAmount" />
                </flux:field>

                <flux:field>
                    <flux:label>Date</flux:label>
                    <flux:input type="date" wire:model="contributionDate" />
                    <flux:error name="contributionDate" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Source</flux:label>
                <flux:select wire:model="sourceType" size="sm">
                    @foreach ($this->sourceTypeOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="sourceType" />
            </flux:field>

            <flux:field>
                <flux:label>Notes</flux:label>
                <flux:textarea wire:model="contributionNotes" rows="3" placeholder="Optional contribution note..." />
                <flux:error name="contributionNotes" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Save contribution
                </flux:button>
            </div>
        </form>
    </flux:modal>
</section>

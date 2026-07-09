<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-success">Extra income</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Track extra income</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">Allocate each amount to a clear purpose.</p>
            </div>

            <a href="{{ route('more.index') }}" wire:navigate class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-2 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-muted transition hover:text-ra-text">
                Back
            </a>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-4">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">This month</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($summary['month_total_cents']) }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Recovery allocated</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-success">{{ $this->formatMoney($summary['recovery_total_cents']) }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Unallocated</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-warning">{{ $this->formatMoney($summary['unallocated_total_cents']) }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Entries</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $summary['entry_count'] }}</p>
            </flux:card>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Income log</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Recent extra income</p>
            </div>

            <flux:button variant="primary" size="sm" wire:click="openCreateModal">
                Log income
            </flux:button>
        </div>

        @if ($entries->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No extra income logged yet. Add bonuses, overtime, refunds, gifts, or sales when they arrive.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($entries as $entry)
                    <flux:card size="sm" wire:key="extra-income-{{ $entry->id }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $entry->source }}</p>
                                <p class="mt-1 font-body text-xs text-ra-text-muted">
                                    {{ $this->incomeTypeOptions()[$entry->income_type->value] ?? $entry->income_type->value }} · {{ $entry->date_received->format('j M Y') }}
                                </p>
                                <p class="mt-2 font-body text-sm text-ra-text-muted">
                                    Allocation: {{ $this->allocationTypeOptions()[$entry->allocation_type->value] ?? $entry->allocation_type->value }}
                                    @if ($entry->debt)
                                        · {{ $entry->debt->name }}
                                    @endif
                                    @if ($entry->goal)
                                        · {{ $entry->goal->name }}
                                    @endif
                                </p>
                                @if ($entry->notes !== '')
                                    <p class="mt-2 font-body text-sm text-ra-text-muted">{{ $entry->notes }}</p>
                                @endif
                            </div>

                            <div class="text-right">
                                <p class="font-display min-w-0 break-words text-base font-semibold text-ra-success">{{ $this->formatMoney($entry->amount_cents) }}</p>
                                <flux:button class="mt-3" variant="ghost" size="sm" wire:click="openEditModal({{ $entry->id }})">
                                    Edit
                                </flux:button>
                            </div>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:modal wire:model="showIncomeEditor" class="max-w-lg">
        <form wire:submit="saveIncome" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingIncomeId ? 'Update extra income' : 'Log extra income' }}</flux:heading>
                <flux:subheading>Capture the source and intended allocation before it blends into normal spending.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Source</flux:label>
                <flux:input wire:model="source" maxlength="80" placeholder="Overtime, refund, freelance..." />
                <flux:error name="source" />
            </flux:field>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Type</flux:label>
                    <flux:select wire:model="incomeType" size="sm">
                        @foreach ($this->incomeTypeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="incomeType" />
                </flux:field>

                <flux:field>
                    <flux:label>Amount (ZAR)</flux:label>
                    <flux:input wire:model="amount" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="amount" />
                </flux:field>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Date received</flux:label>
                    <flux:input type="date" wire:model="dateReceived" />
                    <flux:error name="dateReceived" />
                </flux:field>

                <flux:field>
                    <flux:label>Allocation</flux:label>
                    <flux:select wire:model.live="allocationType" size="sm">
                        @foreach ($this->allocationTypeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="allocationType" />
                </flux:field>
            </div>

            @if ($allocationType === 'DEBT_PAYMENT')
                <flux:field>
                    <flux:label>Linked debt</flux:label>
                    <flux:select wire:model="linkedDebtId" size="sm">
                        <option value="">No linked debt yet</option>
                        @foreach ($this->openDebts as $debt)
                            <option value="{{ $debt->id }}">{{ $debt->name }} · {{ $this->formatMoney($debt->current_balance_cents) }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="linkedDebtId" />
                </flux:field>
            @endif

            @if ($allocationType === 'GOAL_CONTRIBUTION')
                <flux:field>
                    <flux:label>Linked goal</flux:label>
                    <flux:select wire:model="linkedGoalId" size="sm">
                        <option value="">Choose an active goal</option>
                        @foreach ($this->activeGoals as $goal)
                            <option value="{{ $goal->id }}">{{ $goal->name }} · {{ $this->formatMoney($goal->target_amount_cents - $goal->current_amount_cents) }} remaining</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="linkedGoalId" />
                </flux:field>
            @endif

            @if (! $editingIncomeId)
                <div class="rounded-2xl border border-ra-border bg-ra-bg/35 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <flux:field>
                            <flux:label>Split allocation amount (ZAR)</flux:label>
                            <flux:input wire:model="allocationAmount" inputmode="decimal" placeholder="Amount for the selected allocation" />
                            <flux:error name="allocationAmount" />
                        </flux:field>
                        <div class="flex items-end">
                            <flux:button type="button" variant="filled" wire:click="addAllocationRow">
                                Add to split
                            </flux:button>
                        </div>
                    </div>
                    <p class="mt-2 font-body text-xs text-ra-text-muted">Optional. Add one or more split rows; any remainder stays unallocated.</p>

                    @if ($allocationRows !== [])
                        <div class="mt-3 space-y-2">
                            @foreach ($allocationRows as $index => $row)
                                <div wire:key="allocation-row-{{ $index }}" class="flex items-center justify-between gap-3 rounded-xl border border-ra-border px-3 py-2">
                                    <p class="font-body text-sm text-ra-text">
                                        {{ $this->allocationTypeOptions()[$row['allocation_type']] ?? $row['allocation_type'] }}
                                        · {{ $this->formatMoney($row['amount_cents']) }}
                                    </p>
                                    <flux:button type="button" variant="ghost" size="sm" wire:click="removeAllocationRow({{ $index }})">
                                        Remove
                                    </flux:button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <flux:field>
                <flux:label>Notes</flux:label>
                <flux:textarea wire:model="notes" rows="3" placeholder="Optional context..." />
                <flux:error name="notes" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    {{ $editingIncomeId ? 'Save changes' : 'Log income' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</section>

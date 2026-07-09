<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-danger">Boss arena</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Track debt balances and payments.</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">Payments lower debt. Interest and fees raise it.</p>
            </div>

            <flux:button variant="primary" size="sm" wire:click="openCreateModal">
                Add boss
            </flux:button>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-4">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Total HP</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($summary['total_current_balance_cents']) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Lifetime damage</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-success">{{ $this->formatMoney($summary['total_damage_dealt_cents']) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Net this month</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums {{ $summary['net_damage_cents'] >= 0 ? 'text-ra-success' : 'text-ra-danger' }}">
                    {{ $this->formatMoney($summary['net_damage_cents']) }}
                </p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Strongest attack</p>
                @if ($summary['strongest_attack'])
                    <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($summary['strongest_attack']['amount_cents']) }}</p>
                    <p class="mt-1 truncate font-body text-xs text-ra-text-muted">{{ $summary['strongest_attack']['debt_name'] }}</p>
                @else
                    <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">None yet</p>
                    <p class="mt-1 font-body text-xs text-ra-text-muted">Extra attacks will show here.</p>
                @endif
            </flux:card>
        </div>

        <div class="mt-3 grid gap-3 md:grid-cols-3">
            <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Minimum hits</p>
                <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ $this->formatMoney($summary['minimum_payments_cents']) }}</p>
            </div>
            <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Extra hits</p>
                <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ $this->formatMoney($summary['extra_payments_cents']) }}</p>
            </div>
            <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Regen</p>
                <p class="mt-1 font-body text-sm font-semibold text-ra-danger">{{ $this->formatMoney($summary['interest_and_fees_cents']) }}</p>
            </div>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Active bosses</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Prioritise the fights that are still draining recovery.</p>
            </div>
        </div>

        @if ($debts->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No debt bosses are tracked yet. Add the first one to see HP, progress, and payment projections.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($debts as $debt)
                    <flux:card size="sm" wire:key="debt-{{ $debt['id'] }}" class="min-w-0 p-4">
                        <div class="flex flex-col gap-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-display min-w-0 break-words text-base font-semibold text-ra-text">{{ $debt['name'] }}</p>
                                        <span class="{{ $debt['status_tone'] === 'danger' ? 'border-ra-danger/35 bg-ra-danger/10 text-ra-danger' : ($debt['status_tone'] === 'success' ? 'border-ra-success/35 bg-ra-success/10 text-ra-success' : 'border-ra-primary/35 bg-ra-primary/10 text-ra-primary-soft') }} rounded-full border px-2 py-1 font-body text-xs font-semibold uppercase tracking-wide">
                                            {{ $debt['status_label'] }}
                                        </span>
                                    </div>

                                    <p class="mt-1 font-body text-xs text-ra-text-muted">
                                        {{ $debt['debt_type_label'] }} · {{ $debt['strategy_label'] }} · {{ $this->formatPercentFromBasisPoints($debt['interest_rate_basis_points']) }} interest
                                    </p>
                                </div>

                                <div class="text-right">
                                    <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Current HP</p>
                                    <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($debt['current_balance_cents']) }}</p>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between font-body text-xs text-ra-text-muted">
                                    <span>{{ $debt['progress_percentage'] }}% defeated</span>
                                    <span>{{ $this->formatMoney($debt['damage_dealt_cents']) }} damage dealt</span>
                                </div>
                                <flux:progress class="mt-2" :value="$debt['progress_percentage']" max="100" />
                            </div>

                            <div class="grid gap-3 md:grid-cols-3">
                                <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                    <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Starting HP</p>
                                    <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ $this->formatMoney($debt['starting_balance_cents']) }}</p>
                                </div>
                                <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                    @if ($debt['committed_payment_cents'] !== null)
                                        <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Your payment</p>
                                        <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ $this->formatMoney($debt['committed_payment_cents']) }}</p>
                                        <p class="mt-0.5 font-body text-xs text-ra-text-subtle">min {{ $this->formatMoney($debt['minimum_payment_cents']) }}</p>
                                    @else
                                        <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Minimum hit</p>
                                        <p class="mt-1 font-body text-sm font-semibold text-ra-text">{{ $this->formatMoney($debt['minimum_payment_cents']) }}</p>
                                    @endif
                                </div>
                                <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                    <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Due day</p>
                                    <p class="mt-1 font-body text-sm font-semibold text-ra-text">Day {{ $debt['payment_due_day'] }}</p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                                <p class="font-body text-sm text-ra-text-muted">{{ $debt['projection_label'] }}</p>
                                @if ($debt['warning_label'])
                                    <p class="mt-2 font-body text-sm font-semibold text-ra-warning">{{ $debt['warning_label'] }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap justify-end gap-2">
                                <flux:button variant="filled" size="sm" wire:click="openPaymentModal({{ $debt['id'] }}, 'MINIMUM')">
                                    Hit
                                </flux:button>
                                <flux:button variant="ghost" size="sm" wire:click="openPaymentModal({{ $debt['id'] }}, 'EXTRA')">
                                    Extra
                                </flux:button>
                                <flux:button variant="ghost" size="sm" wire:click="openPaymentModal({{ $debt['id'] }}, 'INTEREST')">
                                    Regen
                                </flux:button>
                                <flux:button variant="ghost" size="sm" wire:click="openEditModal({{ $debt['id'] }})">
                                    Edit
                                </flux:button>
                            </div>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:modal wire:model="showDebtEditor" class="max-w-lg">
        <form wire:submit="saveDebt" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $this->editingDebtId ? 'Edit debt boss' : 'Add debt boss' }}</flux:heading>
                <flux:subheading>
                    {{ $this->editingDebtId ? 'Update the details for this boss. Payments already recorded are not affected.' : 'Add the balance, strategy, due day, and review status.' }}
                </flux:subheading>
            </div>

            <flux:field>
                <flux:label>Name</flux:label>
                <flux:input wire:model="name" maxlength="80" placeholder="Credit card, loan, account..." />
                <flux:error name="name" />
            </flux:field>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Type</flux:label>
                    <flux:select wire:model="debtType" size="sm">
                        @foreach ($this->debtTypeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="debtType" />
                </flux:field>

                <flux:field>
                    <flux:label>Strategy</flux:label>
                    <flux:select wire:model="strategy" size="sm">
                        @foreach ($this->strategyOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="strategy" />
                </flux:field>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Starting balance (ZAR)</flux:label>
                    <flux:input wire:model="startingBalance" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="startingBalance" />
                </flux:field>

                <flux:field>
                    <flux:label>Minimum payment (ZAR)</flux:label>
                    <flux:input wire:model="minimumPayment" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="minimumPayment" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Your monthly payment (ZAR) <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                <flux:input wire:model="committedPayment" inputmode="decimal" placeholder="Leave blank to use minimum" />
                <flux:description>What you actually plan to pay each month. Pre-fills the payment form and improves defeat timing projections.</flux:description>
                <flux:error name="committedPayment" />
            </flux:field>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Interest rate (%)</flux:label>
                    <flux:input wire:model="interestRate" inputmode="decimal" placeholder="18.5" />
                    <flux:error name="interestRate" />
                </flux:field>

                <flux:field>
                    <flux:label>Payment due day</flux:label>
                    <flux:input type="number" wire:model="paymentDueDay" min="1" max="31" />
                    <flux:error name="paymentDueDay" />
                </flux:field>
            </div>

            <flux:field variant="inline">
                <flux:checkbox wire:model="isUnderDebtReview" />
                <flux:label>This debt is under debt review</flux:label>
                <flux:error name="isUnderDebtReview" />
            </flux:field>

            <flux:field variant="inline">
                <flux:checkbox wire:model="interestStillApplies" />
                <flux:label>Interest or fees can still apply</flux:label>
                <flux:error name="interestStillApplies" />
            </flux:field>

            <flux:field>
                <flux:label>Notes</flux:label>
                <flux:textarea wire:model="notes" rows="3" placeholder="Optional context for this boss..." />
                <flux:error name="notes" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    {{ $this->editingDebtId ? 'Save changes' : 'Add boss' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showPaymentEditor" class="max-w-lg">
        <form wire:submit="recordPayment" class="space-y-5">
            <div>
                <flux:heading size="lg">Record debt action</flux:heading>
                <flux:subheading>
                    Minimum, extra, and settlement reduce HP. Interest and fees regenerate HP.
                </flux:subheading>
            </div>

            <flux:field>
                <flux:label>Action type</flux:label>
                <flux:select wire:model="paymentType" size="sm">
                    @foreach ($this->paymentTypeOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="paymentType" />
            </flux:field>

            <div
                x-data="{
                    get amountCents() { return Math.round((parseFloat($wire.paymentAmount) || 0) * 100); },
                    get minimumCents() { return $wire.paymentDebtMinimumCents; },
                    get extraCents() { return Math.max(0, this.amountCents - this.minimumCents); },
                    get showSplit() { return $wire.paymentType === 'MINIMUM' && this.minimumCents > 0 && this.amountCents > this.minimumCents; },
                    formatR(cents) { return 'R ' + (cents / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
                }"
                class="grid gap-4 md:grid-cols-2"
            >
                <flux:field>
                    <flux:label>Amount (ZAR)</flux:label>
                    <flux:input wire:model="paymentAmount" inputmode="decimal" placeholder="0.00" />
                    <p x-show="showSplit" class="mt-1 font-body text-xs text-ra-text-muted">
                        <span x-text="formatR(minimumCents)"></span> minimum
                        · <span class="text-ra-success" x-text="formatR(extraCents) + ' extra attack'"></span>
                    </p>
                    <flux:error name="paymentAmount" />
                </flux:field>

                <flux:field>
                    <flux:label>Date</flux:label>
                    <flux:input type="date" wire:model="paidOn" />
                    <flux:error name="paidOn" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Notes</flux:label>
                <flux:textarea wire:model="paymentNotes" rows="3" placeholder="Optional payment reference..." />
                <flux:error name="paymentNotes" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Record action
                </flux:button>
            </div>
        </form>
    </flux:modal>
</section>

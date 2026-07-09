<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Damage log</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Track each expense.</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">{{ $this->filterLabel() }}</p>
            </div>

            <flux:button variant="primary" size="sm" wire:click="openCreateModal">
                Log expense
            </flux:button>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Total logged</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($totalLoggedCents) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Entries</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $entryCount }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Recurring</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($recurringTotalCents) }}</p>
            </flux:card>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <flux:tabs variant="segmented" size="sm" class="justify-center" scrollable>
            @foreach ([
                'all' => 'All',
                'day' => 'Day',
                'week' => 'Week',
                'recurring' => 'Recurring',
            ] as $filterKey => $label)
                <flux:tab
                    name="{{ $filterKey }}"
                    wire:key="expense-filter-{{ $filterKey }}"
                    wire:click="setFilter('{{ $filterKey }}')"
                    :selected="$filter === $filterKey"
                >
                    {{ $label }}
                </flux:tab>
            @endforeach
        </flux:tabs>

        @if ($showPeriodControls)
            <div class="mt-4 flex items-center gap-2">
                <flux:button variant="ghost" size="sm" wire:click="previousPeriod" icon="chevron-left" />

                <div class="min-w-0 flex-1 rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                    <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">{{ $filter === 'week' ? 'Week anchor' : 'Selected day' }}</p>
                    <flux:date-picker type="input" wire:model.live="selectedDate" size="sm" class="mt-2" />
                </div>

                <flux:button variant="ghost" size="sm" wire:click="nextPeriod" icon="chevron-right" />
            </div>
        @endif
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Current list</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Recent expenses</p>
            </div>

            <div class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-ra-text-subtle">
                Recurring expenses
            </div>
        </div>

        @if ($expenses->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No expenses match this view.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($expenses as $expense)
                    <flux:card size="sm" wire:key="expense-{{ $expense->id }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="flex size-11 items-center justify-center rounded-2xl border border-ra-border bg-ra-bg/40 text-base">
                                    <span aria-hidden="true">{{ $expense->category->icon }}</span>
                                </div>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-body text-sm font-semibold text-ra-text">{{ $expense->description }}</p>

                                        @if ($expense->is_recurring)
                                            <span class="rounded-full border border-ra-warning/35 bg-ra-warning/10 px-2 py-1 font-body text-xs font-semibold uppercase tracking-wide text-ra-warning">
                                                Recurring
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-1 font-body text-xs text-ra-text-muted">
                                        {{ $expense->category->name }} · {{ $this->formatExpenseDate($expense->spent_on) }}
                                    </p>
                                </div>
                            </div>

                            <div class="text-right">
                                <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($expense->amount_cents) }}</p>
                                <div class="mt-3 flex justify-end gap-2">
                                    <flux:button variant="ghost" size="sm" wire:click="openEditModal({{ $expense->id }})">
                                        Edit
                                    </flux:button>

                                    <flux:button variant="ghost" size="sm" wire:click="confirmDelete({{ $expense->id }})">
                                        Delete
                                    </flux:button>
                                </div>
                            </div>
                        </div>
                    </flux:card>
                @endforeach
            </div>

            <div class="mt-4">
                <flux:pagination :paginator="$expenses" scroll-to />
            </div>
        @endif
    </flux:card>

    <flux:modal wire:model="showExpenseEditor" class="max-w-lg">
        <form wire:submit="saveExpense" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingExpenseId ? 'Tune damage log' : 'Log spending damage' }}</flux:heading>
                <flux:subheading>
                    Add the amount, category, date, and recurrence.
                </flux:subheading>
            </div>

            <flux:field>
                <flux:label>Amount (ZAR)</flux:label>
                <flux:input wire:model="amount" inputmode="decimal" placeholder="0.00" />
                <flux:error name="amount" />
            </flux:field>

            <flux:field>
                <flux:label>Description</flux:label>
                <flux:input wire:model="description" maxlength="120" placeholder="Groceries, taxi, lunch..." />
                <flux:error name="description" />
            </flux:field>

            <flux:field>
                <flux:label>Category</flux:label>
                <flux:select wire:model="categoryId" size="sm">
                    @foreach ($this->activeCategories as $category)
                        <option value="{{ $category->id }}">{{ $category->icon }} {{ $category->name }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="categoryId" />
            </flux:field>

            <flux:field>
                <flux:label>Date</flux:label>
                <flux:input type="date" wire:model="spentOn" />
                <flux:error name="spentOn" />
            </flux:field>

            <flux:field variant="inline">
                <flux:checkbox wire:model="isRecurring" />
                <flux:label>Treat as recurring monthly commitment</flux:label>
                <flux:error name="isRecurring" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    {{ $editingExpenseId ? 'Save changes' : 'Log expense' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" class="max-w-md">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Delete expense</flux:heading>
                <flux:subheading>
                    This removes the log entry from the recovery record.
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="deleteExpense">
                    Delete
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>

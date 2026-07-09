<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Loadout control</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Spending categories and limits.</p>
            </div>

            <flux:button variant="primary" size="sm" wire:click="openCreateModal">
                Add category
            </flux:button>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Active</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $activeCount }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Shield cap</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $this->formatMoney($totalShieldCents) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Archived</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $archivedCount }}</p>
            </flux:card>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Spending loadout</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Manage spending categories.</p>
            </div>
        </div>

        @if ($activeCategories->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No categories yet. Add the first spending lane before logging more damage.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($activeCategories as $category)
                    @php
                        $toneClasses = match ($category['status_tone']) {
                            'danger' => 'border-ra-danger/35 bg-ra-danger/10 text-ra-danger',
                            'success' => 'border-ra-success/35 bg-ra-success/10 text-ra-success',
                            'warning' => 'border-ra-warning/35 bg-ra-warning/10 text-ra-warning',
                            default => 'border-ra-primary/35 bg-ra-primary/10 text-ra-primary-soft',
                        };
                        $barClass = match ($category['status_tone']) {
                            'danger' => 'bg-ra-danger',
                            'success' => 'bg-ra-success',
                            'warning' => 'bg-ra-warning',
                            default => 'bg-ra-primary',
                        };
                    @endphp

                    <flux:card size="sm" wire:key="category-{{ $category['id'] }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="flex size-11 items-center justify-center rounded-2xl border border-ra-border bg-ra-bg/40 text-base" style="border-color: {{ $category['color'] }}">
                                    <span aria-hidden="true">{{ $category['icon'] }}</span>
                                </div>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-display text-lg font-medium text-ra-text">{{ $category['name'] }}</p>
                                        <span class="rounded-full border px-2 py-1 font-body text-xs font-semibold uppercase tracking-wide {{ $toneClasses }}">
                                            {{ $category['status_label'] }}
                                        </span>
                                    </div>

                                    <p class="mt-1 font-body text-sm text-ra-text-muted">
                                        Shield cap {{ $this->formatMoney($category['budget_limit_cents']) }} · {{ $category['advice'] }}
                                    </p>
                                    <p class="mt-1 font-body text-xs text-ra-text-subtle">
                                        Current cycle spend {{ $this->formatMoney($category['spent_cents']) }}
                                    </p>
                                </div>
                            </div>

                            <div class="text-right">
                                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">
                                    #{{ str_pad((string) $category['rank'], 2, '0', STR_PAD_LEFT) }}
                                </p>
                                <div class="mt-3 flex justify-end gap-2">
                                    <flux:button variant="ghost" size="sm" wire:click="openEditModal({{ $category['id'] }})">
                                        Edit
                                    </flux:button>

                                    <flux:button variant="ghost" size="sm" wire:click="confirmArchive({{ $category['id'] }})">
                                        Archive
                                    </flux:button>
                                </div>
                            </div>
                        </div>

                        <flux:progress
                            class="mt-3 {{ $barClass }}"
                            :value="min(max($category['shield_percent'], 0), 100)"
                            max="100"
                        />
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:modal wire:model="showCategoryEditor" class="max-w-lg">
        <form wire:submit="saveCategory" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingCategoryId ? 'Tune loadout category' : 'Add loadout category' }}</flux:heading>
                <flux:subheading>
                    Set a name, icon, color, and monthly limit.
                </flux:subheading>
            </div>

            <flux:field>
                <flux:label>Name</flux:label>
                <flux:input wire:model="name" maxlength="50" placeholder="Groceries, Transport, Bills..." />
                <flux:error name="name" />
            </flux:field>

            <div class="grid gap-3 md:grid-cols-2">
                <flux:field>
                    <flux:label>Icon</flux:label>
                    <flux:select wire:model="icon" variant="listbox" searchable placeholder="Choose an icon...">
                        @foreach ($this->iconOptions() as $emoji => $label)
                            <flux:select.option value="{{ $emoji }}" label="{{ $label }}" selected-label="{{ $emoji }} {{ $label }}">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg" aria-hidden="true">{{ $emoji }}</span>
                                    <span>{{ $label }}</span>
                                </div>
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="icon" />
                </flux:field>

                <flux:field>
                    <flux:label>Monthly limit (ZAR)</flux:label>
                    <flux:input wire:model="budgetLimit" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="budgetLimit" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Color</flux:label>
                <div class="flex items-center gap-3">
                    <flux:color-picker wire:model.live="color" />
                    <flux:input wire:model="color" placeholder="#38BDF8" />
                </div>
                <flux:error name="color" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    {{ $editingCategoryId ? 'Save changes' : 'Add category' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showArchiveModal" class="max-w-md">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Archive category</flux:heading>
                <flux:subheading>
                    This hides the category from future selections but keeps existing expense history intact.
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" wire:click="archiveCategory">
                    Archive
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>

<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-success">Net worth</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Assets minus open debt</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">Snapshots preserve milestones while current asset values stay editable.</p>
            </div>

            <a href="{{ route('more.index') }}" wire:navigate class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-2 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-muted transition hover:text-ra-text">
                Back
            </a>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-4">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Assets</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-success">{{ $this->formatMoney($summary['total_assets_cents']) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Open debts</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-danger">{{ $this->formatMoney($summary['total_debts_cents']) }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Net worth</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums {{ $summary['net_worth_cents'] >= 0 ? 'text-ra-success' : 'text-ra-danger' }}">
                    {{ $this->formatMoney($summary['net_worth_cents']) }}
                </p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Snapshots</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $summary['snapshot_count'] }}</p>
            </flux:card>
        </div>

        <div class="mt-4 rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
            <p class="font-body text-sm text-ra-text-muted">{{ $summary['guidance'] }}</p>
            @if ($summary['movement_cents'] !== null)
                <p class="mt-2 font-body text-xs text-ra-text-subtle">
                    Movement {{ $this->formatMoney($summary['movement_cents']) }} ·
                    assets {{ $this->formatMoney($summary['asset_movement_cents']) }} ·
                    debt reduction {{ $this->formatMoney($summary['debt_movement_cents']) }}
                </p>
            @endif
        </div>
    </flux:card>

    <flux:card class="p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Assets</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Current asset values</p>
            </div>

            <flux:button variant="primary" size="sm" wire:click="openCreateModal">
                Add asset
            </flux:button>
        </div>

        @if ($assets->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No active assets yet. Add cash, savings, investments, or property so net worth has a truthful baseline.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($assets as $asset)
                    <flux:card size="sm" wire:key="asset-{{ $asset->id }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $asset->name }}</p>
                                <p class="mt-1 font-body text-xs text-ra-text-muted">{{ $this->assetTypeOptions()[$asset->asset_type->value] ?? $asset->asset_type->value }}</p>
                                @if ($asset->notes !== '')
                                    <p class="mt-2 font-body text-sm text-ra-text-muted">{{ $asset->notes }}</p>
                                @endif
                            </div>

                            <div class="text-right">
                                <p class="font-display min-w-0 break-words text-base font-semibold text-ra-success">{{ $this->formatMoney($asset->current_value_cents) }}</p>
                                <div class="mt-3 flex justify-end gap-2">
                                    <flux:button variant="ghost" size="sm" wire:click="openEditModal({{ $asset->id }})">
                                        Edit
                                    </flux:button>
                                    <flux:button variant="ghost" size="sm" wire:click="archiveAsset({{ $asset->id }})">
                                        Archive
                                    </flux:button>
                                </div>
                            </div>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Snapshots</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Capture today’s position.</p>

        <form wire:submit="captureSnapshot" class="mt-5 space-y-5">
            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Snapshot date</flux:label>
                    <flux:input type="date" wire:model="snapshotDate" />
                    <flux:error name="snapshotDate" />
                </flux:field>

                <flux:field>
                    <flux:label>Notes</flux:label>
                    <flux:input wire:model="snapshotNotes" maxlength="500" placeholder="Optional milestone note..." />
                    <flux:error name="snapshotNotes" />
                </flux:field>
            </div>

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Capture snapshot
                </flux:button>
            </div>
        </form>

        @if ($snapshots->isNotEmpty())
            <div class="mt-5 space-y-3">
                @foreach ($snapshots as $snapshot)
                    <div wire:key="net-worth-snapshot-{{ $snapshot->id }}" class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="font-body text-sm font-semibold text-ra-text">{{ $snapshot->snapshot_date->format('j M Y') }}</p>
                                <p class="mt-1 font-body text-xs text-ra-text-muted">
                                    Assets {{ $this->formatMoney($snapshot->total_assets_cents) }} · Debts {{ $this->formatMoney($snapshot->total_debts_cents) }}
                                </p>
                                <p class="mt-1 font-body text-xs text-ra-text-subtle">{{ $snapshot->items->count() }} captured items</p>
                                @if ($snapshot->notes !== '')
                                    <p class="mt-2 font-body text-sm text-ra-text-muted">{{ $snapshot->notes }}</p>
                                @endif
                            </div>

                            <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums {{ $snapshot->net_worth_cents >= 0 ? 'text-ra-success' : 'text-ra-danger' }}">
                                {{ $this->formatMoney($snapshot->net_worth_cents) }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </flux:card>

    <flux:modal wire:model="showAssetEditor" class="max-w-lg">
        <form wire:submit="saveAsset" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingAssetId ? 'Update asset' : 'Add asset' }}</flux:heading>
                <flux:subheading>Use current conservative values. This screen is for clarity, not inflated optimism.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Name</flux:label>
                <flux:input wire:model="name" maxlength="80" placeholder="Savings, car, investments..." />
                <flux:error name="name" />
            </flux:field>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Type</flux:label>
                    <flux:select wire:model="assetType" size="sm">
                        @foreach ($this->assetTypeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assetType" />
                </flux:field>

                <flux:field>
                    <flux:label>Current value (ZAR)</flux:label>
                    <flux:input wire:model="currentValue" inputmode="decimal" placeholder="0.00" />
                    <flux:error name="currentValue" />
                </flux:field>
            </div>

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
                    {{ $editingAssetId ? 'Save changes' : 'Add asset' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</section>

<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Data ownership</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Local backup and restore</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">Export a portable JSON backup.</p>
            </div>

            <a href="{{ route('more.index') }}" wire:navigate class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-2 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-muted transition hover:text-ra-text">
                Back
            </a>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-3">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Exportable records</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $summary['total_records'] }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Last backup</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">
                    {{ $summary['metadata']->last_backup_date?->format('j M Y') ?? 'Never' }}
                </p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Last path</p>
                <p class="mt-2 truncate font-body text-sm font-semibold text-ra-text">{{ $summary['metadata']->last_backup_path ?: 'Not recorded' }}</p>
                @if ($summary['metadata']->verified_at)
                    <p class="mt-1 font-body text-xs text-ra-success">Verified {{ $summary['metadata']->verified_at->format('j M Y H:i') }}</p>
                @endif
            </flux:card>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Export</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Download a JSON snapshot.</p>
        <p class="mt-2 font-body text-sm text-ra-text-muted">
            The file includes profile, budgets, expenses, categories, weekly review data, debts, assets, net worth, extra income, goals, gamification, and backup metadata.
        </p>

        <div class="mt-5 flex flex-wrap gap-3">
            <flux:button variant="primary" wire:click="downloadExport" wire:loading.attr="disabled">
                Download export
            </flux:button>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Backup metadata</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Record where you stored the latest backup.</p>

        <form wire:submit="saveBackupLocation" class="mt-5 space-y-4">
            <flux:field>
                <flux:label>Backup path or note</flux:label>
                <flux:input wire:model="backupPath" maxlength="255" placeholder="Downloads, USB drive, or another storage note..." />
                <flux:error name="backupPath" />
            </flux:field>

            <div class="flex justify-end">
                <flux:button variant="filled" type="submit" wire:loading.attr="disabled">
                    Save backup note
                </flux:button>
            </div>
        </form>
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-warning">Restore</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Validate before replacing local data.</p>

        <form wire:submit="previewImport" class="mt-5 space-y-4">
            <flux:field>
                <flux:label>Mini Budget backup file</flux:label>
                <flux:input type="file" wire:model="backupFile" accept=".json,application/json" />
                <flux:error name="backupFile" />
            </flux:field>

            <flux:button variant="filled" type="submit" wire:loading.attr="disabled">
                Validate backup
            </flux:button>
        </form>

        @if ($importPreview !== [])
            <div class="mt-5 rounded-2xl border border-ra-warning/40 bg-ra-warning/10 p-4">
                <p class="font-body text-sm font-semibold text-ra-text">Verified backup preview</p>
                <p class="mt-2 font-body text-xs text-ra-text-muted">
                    Version {{ $importPreview['format_version'] }} · {{ $importPreview['total_records'] }} records · exported {{ $importPreview['exported_at'] }}
                </p>
                <p class="mt-1 break-all font-body text-xs text-ra-text-subtle">Checksum {{ $importPreview['checksum'] }}</p>

                <form wire:submit="restoreImport" class="mt-4 space-y-4">
                    <flux:checkbox wire:model="confirmOverwrite" label="Replace all current Mini Budget data with this verified backup" />
                    <flux:error name="confirmOverwrite" />

                    <flux:button variant="danger" type="submit" wire:loading.attr="disabled">
                        Restore verified backup
                    </flux:button>
                </form>
            </div>
        @endif

        <div class="mt-5 grid grid-cols-2 gap-3">
            @foreach ($summary['counts'] as $table => $count)
                <div wire:key="data-count-{{ $table }}" class="rounded-2xl border border-ra-border bg-ra-bg/35 px-4 py-3">
                    <p class="font-body text-xs uppercase tracking-wide text-ra-text-subtle">{{ str($table)->replace('_', ' ')->title() }}</p>
                    <p class="mt-1 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $count }}</p>
                </div>
            @endforeach
        </div>
    </flux:card>
</section>

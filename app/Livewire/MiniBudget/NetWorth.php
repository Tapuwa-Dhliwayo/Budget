<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildNetWorthSummary;
use App\Actions\MiniBudget\Money;
use App\Actions\MiniBudget\RecordNetWorthSnapshot;
use App\Models\Asset;
use App\Models\Enums\AssetType;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Net Worth')]
class NetWorth extends Component
{
    public bool $showAssetEditor = false;

    public ?int $editingAssetId = null;

    public string $name = '';

    public string $assetType = 'BANK_ACCOUNT';

    public string $currentValue = '';

    public string $notes = '';

    public string $snapshotDate = '';

    public string $snapshotNotes = '';

    public function mount(): void
    {
        $this->snapshotDate = CarbonImmutable::today()->toDateString();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->resetAssetForm();
        $this->showAssetEditor = true;
    }

    public function openEditModal(int $assetId): void
    {
        $asset = Asset::query()->findOrFail($assetId);

        $this->resetValidation();
        $this->editingAssetId = $asset->id;
        $this->name = $asset->name;
        $this->assetType = $asset->asset_type->value;
        $this->currentValue = $this->formatAmountForInput((int) $asset->current_value_cents);
        $this->notes = $asset->notes;
        $this->showAssetEditor = true;
    }

    public function saveAsset(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'assetType' => ['required', Rule::in(array_column(AssetType::cases(), 'value'))],
            'currentValue' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $payload = [
            'name' => trim($validated['name']),
            'asset_type' => $validated['assetType'],
            'current_value_cents' => app(Money::class)->toCents($validated['currentValue']),
            'notes' => trim((string) ($validated['notes'] ?? '')),
            'is_active' => true,
        ];

        if ($this->editingAssetId !== null) {
            Asset::query()->findOrFail($this->editingAssetId)->update($payload);
            $message = 'Asset updated.';
        } else {
            Asset::query()->create($payload);
            $message = 'Asset added.';
        }

        $this->showAssetEditor = false;
        $this->resetAssetForm();

        Flux::toast(variant: 'success', text: $message);
    }

    public function archiveAsset(int $assetId): void
    {
        Asset::query()->findOrFail($assetId)->update([
            'is_active' => false,
        ]);

        Flux::toast(variant: 'success', text: 'Asset archived.');
    }

    public function captureSnapshot(RecordNetWorthSnapshot $recordNetWorthSnapshot): void
    {
        $validated = $this->validate([
            'snapshotDate' => ['required', 'date'],
            'snapshotNotes' => ['nullable', 'string', 'max:500'],
        ]);
        if ($validated['snapshotDate'] !== CarbonImmutable::today()->toDateString()) {
            throw ValidationException::withMessages([
                'snapshotDate' => 'Snapshots capture current values and must use today\'s date.',
            ]);
        }

        $recordNetWorthSnapshot->handle(
            snapshotDate: $validated['snapshotDate'],
            notes: (string) ($validated['snapshotNotes'] ?? ''),
        );

        $this->snapshotNotes = '';

        Flux::toast(variant: 'success', text: 'Net worth snapshot captured.');
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    /**
     * @return array<string, string>
     */
    public function assetTypeOptions(): array
    {
        return [
            AssetType::BankAccount->value => 'Bank account',
            AssetType::EmergencyFund->value => 'Emergency fund',
            AssetType::Cash->value => 'Cash',
            AssetType::Investment->value => 'Investment',
            AssetType::Retirement->value => 'Retirement',
            AssetType::Property->value => 'Property',
            AssetType::Vehicle->value => 'Vehicle',
            AssetType::Business->value => 'Business',
            AssetType::Other->value => 'Other',
        ];
    }

    public function render()
    {
        return view('livewire.mini-budget.net-worth', [
            'subtitle' => 'Track assets and snapshots without pretending debt does not exist.',
            'summary' => app(BuildNetWorthSummary::class)->handle(),
            'assets' => Asset::query()
                ->where('is_active', true)
                ->orderByDesc('current_value_cents')
                ->orderBy('name')
                ->get(),
            'snapshots' => \App\Models\NetWorthSnapshot::query()
                ->with('items')
                ->orderByDesc('snapshot_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function resetAssetForm(): void
    {
        $this->editingAssetId = null;
        $this->name = '';
        $this->assetType = AssetType::BankAccount->value;
        $this->currentValue = '';
        $this->notes = '';
    }
}

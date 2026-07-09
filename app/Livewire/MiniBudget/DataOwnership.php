<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildDataOwnershipExport;
use App\Actions\MiniBudget\BuildDataOwnershipSummary;
use App\Actions\MiniBudget\RecordRecoveryXpEvent;
use App\Actions\MiniBudget\RestoreDataOwnershipBackup;
use App\Actions\MiniBudget\ValidateDataOwnershipBackup;
use App\Models\AppBackupMetadata;
use App\Models\Enums\RecoveryXpEventType;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.mini-budget')]
#[Title('Data Ownership')]
class DataOwnership extends Component
{
    use WithFileUploads;

    public string $backupPath = '';

    public $backupFile;

    public array $importPreview = [];

    public string $validatedImportJson = '';

    public bool $confirmOverwrite = false;

    public function mount(): void
    {
        $this->backupPath = AppBackupMetadata::query()->firstOrCreate(['id' => 1])->backup_note ?? '';
    }

    public function downloadExport(
        BuildDataOwnershipExport $buildDataOwnershipExport,
        ValidateDataOwnershipBackup $validateDataOwnershipBackup,
        RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ): StreamedResponse {
        $exportedAt = CarbonImmutable::now();
        $payload = $buildDataOwnershipExport->handle($exportedAt);
        $filename = 'mini-budget-export-'.$exportedAt->format('Y-m-d-His').'.json';
        $json = json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );
        $validated = $validateDataOwnershipBackup->handle($json);

        AppBackupMetadata::query()->updateOrCreate(
            ['id' => 1],
            [
                'last_backup_date' => $exportedAt->toDateString(),
                'last_backup_path' => $filename,
                'format_version' => $validated['preview']['format_version'],
                'checksum' => $validated['preview']['checksum'],
                'record_count' => $validated['preview']['total_records'],
                'verified_at' => $exportedAt,
            ],
        );
        $recordRecoveryXpEvent->handle(
            eventType: RecoveryXpEventType::BackupCreated,
            occurredOn: $exportedAt,
            sourceType: 'backup',
            sourceId: 1,
            message: 'Verified backup created. Recovery XP earned.',
        );
        $this->backupPath = $filename;

        return response()->streamDownload(function () use ($json): void {
            echo $json;
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function saveBackupLocation(): void
    {
        $validated = $this->validate([
            'backupPath' => ['nullable', 'string', 'max:255'],
        ]);

        AppBackupMetadata::query()->updateOrCreate(
            ['id' => 1],
            [
                'backup_note' => trim((string) ($validated['backupPath'] ?? '')),
            ],
        );

        Flux::toast(variant: 'success', text: 'Backup note saved.');
    }

    public function previewImport(ValidateDataOwnershipBackup $validateDataOwnershipBackup): void
    {
        $this->validate([
            'backupFile' => ['required', 'file', 'max:10240'],
        ]);
        $json = file_get_contents($this->backupFile->getRealPath());

        if ($json === false) {
            $this->addError('backupFile', 'The backup file could not be read.');

            return;
        }

        try {
            $validated = $validateDataOwnershipBackup->handle($json);
        } catch (\InvalidArgumentException $exception) {
            $this->addError('backupFile', $exception->getMessage());

            return;
        }

        $this->validatedImportJson = $json;
        $this->importPreview = $validated['preview'];
        $this->confirmOverwrite = false;
    }

    public function restoreImport(RestoreDataOwnershipBackup $restoreDataOwnershipBackup): void
    {
        $this->validate([
            'validatedImportJson' => ['required', 'string'],
            'confirmOverwrite' => ['accepted'],
        ]);

        try {
            $restoreDataOwnershipBackup->handle($this->validatedImportJson);
        } catch (\InvalidArgumentException $exception) {
            $this->addError('backupFile', $exception->getMessage());

            return;
        }

        $this->reset(['backupFile', 'importPreview', 'validatedImportJson', 'confirmOverwrite']);
        Flux::toast(variant: 'success', text: 'Backup restored and verified.');
    }

    public function render()
    {
        return view('livewire.mini-budget.data-ownership', [
            'subtitle' => 'Export and restore local data.',
            'summary' => app(BuildDataOwnershipSummary::class)->handle(),
        ]);
    }
}

<?php

use App\Actions\MiniBudget\BuildDataOwnershipExport;
use App\Actions\MiniBudget\RestoreDataOwnershipBackup;
use App\Actions\MiniBudget\ValidateDataOwnershipBackup;
use App\Livewire\MiniBudget\DataOwnership;
use App\Models\AppBackupMetadata;
use App\Models\Category;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the data ownership page', function () {
    $response = $this->get(route('data-ownership.index'));

    $response->assertOk()
        ->assertSee('Local backup and restore')
        ->assertSee('Download export')
        ->assertSee('Validate before replacing local data.');
});

test('saving a backup note does not claim that a backup occurred', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(DataOwnership::class)
        ->set('backupPath', 'USB drive / June export')
        ->call('saveBackupLocation')
        ->assertHasNoErrors();

    $metadata = AppBackupMetadata::query()->find(1);

    expect($metadata)
        ->not->toBeNull()
        ->and($metadata?->last_backup_date)->toBeNull()
        ->and($metadata?->backup_note)->toBe('USB drive / June export');
});

test('export payload includes a versioned manifest checksum and all domain tables', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $category = Category::query()->create([
        'name' => 'Groceries',
        'color' => '#4CAF50',
        'icon' => 'G',
        'budget_limit_cents' => 60000,
        'is_active' => true,
    ]);
    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 12500,
        'description' => 'Groceries',
        'spent_on' => '2026-06-05',
        'is_recurring' => false,
    ]);

    $payload = app(BuildDataOwnershipExport::class)->handle(now()->toImmutable());

    expect($payload['schema']['name'])->toBe('mini_budget_nativephp_backup')
        ->and($payload['schema']['version'])->toBe(2)
        ->and($payload['manifest']['total_records'])->toBe(2)
        ->and($payload['checksum'])->toHaveLength(64)
        ->and($payload['tables']['categories'])->toHaveCount(1)
        ->and($payload['tables']['expenses'])->toHaveCount(1)
        ->and($payload['tables'])->toHaveKeys([
            'user_profile',
            'budget_cycles',
            'categories',
            'expenses',
            'debts',
            'assets',
            'net_worth_snapshots',
            'net_worth_snapshot_items',
            'extra_incomes',
            'extra_income_allocations',
            'goals',
            'gamification_events',
        ]);
});

test('a valid backup can be previewed and restored atomically', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');
    $category = Category::query()->create([
        'name' => 'Groceries',
        'color' => '#4CAF50',
        'icon' => 'G',
        'budget_limit_cents' => 60000,
        'is_active' => true,
    ]);
    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 12500,
        'description' => 'Groceries',
        'spent_on' => '2026-06-05',
        'is_recurring' => false,
    ]);
    $payload = app(BuildDataOwnershipExport::class)->handle(now()->toImmutable());
    $json = json_encode($payload, JSON_THROW_ON_ERROR);

    Category::query()->whereKey($category->id)->update(['name' => 'Changed']);
    Expense::query()->delete();

    $preview = app(ValidateDataOwnershipBackup::class)->handle($json)['preview'];
    app(RestoreDataOwnershipBackup::class)->handle($json);

    expect($preview['total_records'])->toBe(2)
        ->and(Category::query()->find($category->id)?->name)->toBe('Groceries')
        ->and(Expense::query()->count())->toBe(1)
        ->and(AppBackupMetadata::query()->find(1)?->verified_at)->not->toBeNull();
});

test('invalid checksums are rejected without changing current data', function () {
    $category = Category::query()->create([
        'name' => 'Current category',
        'color' => '#4CAF50',
        'icon' => 'C',
        'budget_limit_cents' => 10000,
        'is_active' => true,
    ]);
    $payload = app(BuildDataOwnershipExport::class)->handle();
    $payload['tables']['categories'][0]['name'] = 'Tampered';
    $json = json_encode($payload, JSON_THROW_ON_ERROR);

    expect(fn () => app(RestoreDataOwnershipBackup::class)->handle($json))
        ->toThrow(InvalidArgumentException::class, 'The backup checksum is invalid.');

    expect(Category::query()->find($category->id)?->name)->toBe('Current category');
});

test('unknown enum values are rejected even with a valid recomputed checksum', function () {
    $category = Category::query()->create([
        'name' => 'Current category',
        'color' => '#4CAF50',
        'icon' => 'C',
        'budget_limit_cents' => 10000,
        'is_active' => true,
    ]);
    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 1000,
        'description' => 'Current expense',
        'spent_on' => '2026-06-07',
        'is_recurring' => false,
    ]);
    $payload = app(BuildDataOwnershipExport::class)->handle();
    $payload['tables']['gamification_events'] = [[
        'id' => 1,
        'event_type' => 'UNKNOWN_EVENT',
        'xp_earned' => 1,
        'occurred_on' => '2026-06-07',
        'message' => 'Invalid',
        'related_id' => null,
        'event_key' => 'invalid:1',
        'source_type' => 'invalid',
        'created_at' => null,
        'updated_at' => null,
    ]];
    $payload['manifest']['row_counts']['gamification_events'] = 1;
    $payload['manifest']['total_records']++;
    $payload['checksum'] = hash(
        'sha256',
        app(BuildDataOwnershipExport::class)->canonicalTablesJson($payload['tables']),
    );

    expect(fn () => app(ValidateDataOwnershipBackup::class)->handle(json_encode($payload, JSON_THROW_ON_ERROR)))
        ->toThrow(InvalidArgumentException::class, 'The backup contains an invalid recovery XP event.');
});

test('the livewire import flow requires overwrite confirmation', function () {
    $payload = app(BuildDataOwnershipExport::class)->handle();
    $file = UploadedFile::fake()->createWithContent(
        'mini-budget.json',
        json_encode($payload, JSON_THROW_ON_ERROR),
    );

    Livewire::test(DataOwnership::class)
        ->set('backupFile', $file)
        ->call('previewImport')
        ->assertSet('importPreview.format_version', 2)
        ->call('restoreImport')
        ->assertHasErrors(['confirmOverwrite']);
});

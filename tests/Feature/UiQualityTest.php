<?php

use App\Models\UserProfile;
use App\Support\MiniBudgetTheme;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the selected android theme is applied to the mini budget shell', function () {
    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => CarbonImmutable::today(),
        'budget_start_day' => 1,
        'theme_key' => 'soft_recovery',
    ]);

    $this->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('data-theme="soft_recovery"', false)
        ->assertSee('--mb-bg: #fff7ed', false)
        ->assertDontSee('class="dark"', false);
});

test('every mini budget theme defines complete web and native palettes', function () {
    $requiredWebTokens = [
        'accent',
        'accent_content',
        'accent_foreground',
        'bg',
        'surface_deep',
        'surface_card',
        'surface_elevated',
        'primary',
        'primary_soft',
        'accent_color',
        'success',
        'warning',
        'danger',
        'text',
        'text_muted',
        'text_subtle',
        'border',
    ];
    $requiredNativeTokens = [
        'top_bar_background',
        'top_bar_text',
        'top_bar_elevation',
        'bottom_nav_dark',
        'bottom_nav_active',
        'status_bar_style',
    ];

    foreach (MiniBudgetTheme::all() as $theme) {
        expect(array_keys($theme['web']))->toBe($requiredWebTokens)
            ->and(array_keys($theme['native']))->toBe($requiredNativeTokens);

        foreach ($theme['web'] as $color) {
            expect($color)->toMatch('/^#[0-9a-f]{6}$/i');
        }

        expect($theme['native']['top_bar_background'])->toMatch('/^#[0-9a-f]{6}$/i')
            ->and($theme['native']['top_bar_text'])->toMatch('/^#[0-9a-f]{6}$/i')
            ->and($theme['native']['bottom_nav_active'])->toMatch('/^#[0-9a-f]{6}$/i');
    }
});

test('native edge navigation receives the selected theme', function () {
    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => CarbonImmutable::today(),
        'budget_start_day' => 1,
        'theme_key' => 'recovery_arcade',
    ]);

    $layout = file_get_contents(resource_path('views/layouts/mini-budget.blade.php'));

    expect($layout)
        ->toContain(':background-color="$theme[\'native\'][\'top_bar_background\']"')
        ->toContain(':text-color="$theme[\'native\'][\'top_bar_text\']"')
        ->toContain(':dark="$theme[\'native\'][\'bottom_nav_dark\']"')
        ->toContain(':active-color="$theme[\'native\'][\'bottom_nav_active\']"');
});

test('mini budget views use flux surfaces without arbitrary viewport sizing', function () {
    $files = collect(glob(resource_path('views/livewire/mini-budget/*.blade.php')))
        ->push(resource_path('views/layouts/mini-budget.blade.php'));

    $contents = $files->map(fn (string $file): string => file_get_contents($file))->join("\n");

    expect($contents)
        ->toContain('<flux:card')
        ->toContain('<flux:modal')
        ->not->toMatch('/<(select|button)\b/')
        ->not->toMatch('/[\w:@-]+-\[[^\]]*(px|rem|vw|vh|dvw|dvh)[^\]]*\]/')
        ->not->toMatch('/text-(xl|2xl|3xl|4xl|5xl|6xl|7xl|8xl|9xl)/');
});

test('the mini budget shell fills the available viewport', function () {
    $layout = file_get_contents(resource_path('views/layouts/mini-budget.blade.php'));

    expect($layout)
        ->toContain('flex w-full flex-col')
        ->not->toContain('max-w-md');
});

test('financial values use wrapping and tabular number styles', function () {
    $contents = collect(glob(resource_path('views/livewire/mini-budget/*.blade.php')))
        ->map(fn (string $file): string => file_get_contents($file))
        ->join("\n");

    expect($contents)
        ->toContain('break-words')
        ->toContain('tabular-nums')
        ->toContain('min-w-0');
});

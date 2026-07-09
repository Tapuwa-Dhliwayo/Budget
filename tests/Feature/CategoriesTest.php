<?php

use App\Livewire\MiniBudget\Categories;
use App\Models\Category;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the categories page', function () {
    $response = $this->get(route('categories.index'));

    $response->assertOk()
        ->assertSee('Loadout control')
        ->assertSee('Add category');
});

test('a category can be created from the loadout page', function () {
    Livewire::test(Categories::class)
        ->call('openCreateModal')
        ->set('name', 'Utilities')
        ->set('icon', '💡')
        ->set('color', '#F59E0B')
        ->set('budgetLimit', '900')
        ->call('saveCategory')
        ->assertSet('showCategoryEditor', false);

    $category = Category::query()->where('name', 'Utilities')->first();

    expect($category)
        ->not->toBeNull()
        ->and($category?->icon)->toBe('💡')
        ->and($category?->color)->toBe('#F59E0B')
        ->and($category?->budget_limit_cents)->toBe(90000)
        ->and($category?->is_active)->toBeTrue();
});

test('a category can be edited with updated icon color and limit', function () {
    $category = Category::query()->create([
        'name' => 'Transport',
        'icon' => '🚗',
        'color' => '#2196F3',
        'budget_limit_cents' => 40000,
        'is_active' => true,
    ]);

    Livewire::test(Categories::class)
        ->call('openEditModal', $category->id)
        ->set('name', 'Travel')
        ->set('icon', '🛫')
        ->set('color', '#38BDF8')
        ->set('budgetLimit', '650')
        ->call('saveCategory');

    $category->refresh();

    expect($category->name)->toBe('Travel')
        ->and($category->icon)->toBe('🛫')
        ->and($category->color)->toBe('#38BDF8')
        ->and($category->budget_limit_cents)->toBe(65000);
});

test('archiving a category preserves expense history and hides the category from active loadout', function () {
    $category = Category::query()->create([
        'name' => 'Dining',
        'icon' => '🍽️',
        'color' => '#9C27B0',
        'budget_limit_cents' => 50000,
        'is_active' => true,
    ]);

    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 18000,
        'description' => 'Dinner',
        'spent_on' => '2026-06-05',
        'is_recurring' => false,
    ]);

    Livewire::test(Categories::class)
        ->call('confirmArchive', $category->id)
        ->call('archiveCategory');

    $category->refresh();

    expect($category->is_active)->toBeFalse()
        ->and(Category::query()->where('is_active', true)->where('name', 'Dining')->exists())->toBeFalse()
        ->and(Expense::query()->count())->toBe(1)
        ->and(Expense::query()->first()?->category_id)->toBe($category->id);
});

test('category icons are selected from the supported icon list', function () {
    Livewire::test(Categories::class)
        ->call('openCreateModal')
        ->set('name', 'Unsupported')
        ->set('icon', '❌')
        ->set('color', '#F59E0B')
        ->set('budgetLimit', '100')
        ->call('saveCategory')
        ->assertHasErrors(['icon']);
});

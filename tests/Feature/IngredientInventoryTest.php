<?php

use App\Livewire\Catalog\InventoryManager;
use App\Models\Ingredient;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

function inventorySetup(): array
{
    ['tenant' => $tenant, 'branch' => $branch, 'cashier' => $cashier, 'product' => $product] = posTenantSetup();

    $owner = $cashier;
    $owner->syncRoles(['owner']);

    $ingredient = Ingredient::query()->create([
        'branch_id' => null,
        'name_en' => 'Milk',
        'name_ar' => 'حليب',
        'unit' => 'ml',
        'quantity_on_hand' => 500,
        'reorder_level' => 200,
        'low_stock_threshold' => 200,
        'is_active' => true,
    ]);

    return compact('tenant', 'branch', 'cashier', 'product', 'ingredient');
}

it('renders adjust stock modal html cleanly', function () {
    ['cashier' => $cashier, 'ingredient' => $ingredient] = inventorySetup();

    $test = Livewire::actingAs($cashier, 'tenant')
        ->test(InventoryManager::class)
        ->call('startAdjust', $ingredient->id)
        ->assertSet('showAdjust', true)
        ->assertSeeHtml('data-testid="close-adjust-modal"')
        ->assertSeeHtml('wire:click="closeAdjust"')
        ->call('closeAdjust')
        ->assertSet('showAdjust', false)
        ->assertSet('adjustId', null);

    // Also verify create/edit modal close
    $test->call('startCreate')
        ->assertSet('showForm', true)
        ->assertSeeHtml('data-testid="close-form-modal"')
        ->call('closeForm')
        ->assertSet('showForm', false);
});

it('adjusts stock quantity when adjust stock modal is submitted', function () {
    ['cashier' => $cashier, 'ingredient' => $ingredient] = inventorySetup();

    Livewire::actingAs($cashier, 'tenant')
        ->test(InventoryManager::class)
        ->call('startAdjust', $ingredient->id)
        ->assertSet('showAdjust', true)
        ->assertSet('adjustId', $ingredient->id)
        ->set('adjustMode', 'add')
        ->set('adjustAmount', '50')
        ->call('saveAdjust')
        ->assertHasNoErrors()
        ->assertSet('showAdjust', false);

    expect((float) $ingredient->fresh()->quantity_on_hand)->toBe(550.0);

    Livewire::actingAs($cashier, 'tenant')
        ->test(InventoryManager::class)
        ->call('startAdjust', $ingredient->id)
        ->set('adjustMode', 'remove')
        ->set('adjustAmount', '25')
        ->call('saveAdjust')
        ->assertHasNoErrors();

    expect((float) $ingredient->fresh()->quantity_on_hand)->toBe(525.0);

    Livewire::actingAs($cashier, 'tenant')
        ->test(InventoryManager::class)
        ->call('startAdjust', $ingredient->id)
        ->set('adjustMode', 'set')
        ->set('adjustAmount', '100')
        ->call('saveAdjust')
        ->assertHasNoErrors();

    expect((float) $ingredient->fresh()->quantity_on_hand)->toBe(100.0);

    // Decimal adjustment
    Livewire::actingAs($cashier, 'tenant')
        ->test(InventoryManager::class)
        ->call('startAdjust', $ingredient->id)
        ->assertSeeHtml('data-testid="close-adjust-modal"')
        ->assertSee('Milk')
        ->set('adjustMode', 'add')
        ->set('adjustAmount', '12.75')
        ->call('saveAdjust')
        ->assertHasNoErrors();

    expect((float) $ingredient->fresh()->quantity_on_hand)->toBe(112.75);

    expect(\App\Models\InventoryMovement::query()->where('ingredient_id', $ingredient->id)->count())
        ->toBe(4);
});

it('supports search, filtering, and switching between grid and table views', function () {
    ['cashier' => $cashier, 'ingredient' => $ingredient] = inventorySetup();

    Ingredient::query()->create([
        'branch_id' => null,
        'name_en' => 'Vanilla Syrup',
        'name_ar' => 'سيرب فانيلا',
        'unit' => 'ml',
        'quantity_on_hand' => 0,
        'low_stock_threshold' => 50,
        'is_active' => true,
    ]);

    Ingredient::query()->create([
        'branch_id' => null,
        'name_en' => 'Coffee Beans',
        'name_ar' => 'بن قهوة',
        'unit' => 'g',
        'quantity_on_hand' => 20,
        'low_stock_threshold' => 100,
        'is_active' => true,
    ]);

    Livewire::actingAs($cashier, 'tenant')
        ->test(InventoryManager::class)
        ->assertSee('Milk')
        ->assertSee('Vanilla Syrup')
        ->assertSee('Coffee Beans')
        // Test search
        ->set('search', 'Vanilla')
        ->assertSee('Vanilla Syrup')
        ->assertDontSee('Milk')
        ->assertDontSee('Coffee Beans')
        ->call('clearSearch')
        ->assertSee('Milk')
        // Test filter out of stock
        ->call('setFilter', 'out')
        ->assertSee('Vanilla Syrup')
        ->assertDontSee('Milk')
        // Test filter low stock
        ->call('setFilter', 'low')
        ->assertSee('Coffee Beans')
        ->assertDontSee('Vanilla Syrup')
        // Test filter healthy
        ->call('setFilter', 'healthy')
        ->assertSee('Milk')
        ->assertDontSee('Coffee Beans')
        // Test view mode
        ->call('setViewMode', 'table')
        ->assertSet('viewMode', 'table')
        ->assertSeeHtml('<table')
        ->call('setViewMode', 'grid')
        ->assertSet('viewMode', 'grid');
});

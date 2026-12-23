<?php

use App\Business\BusinessContext;
use App\Enums\PosOrderStatus;
use App\Livewire\Pos\Terminal;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\StaffUser;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

afterEach(function (): void {
    Auth::guard('tenant')->logout();
});

beforeEach(function (): void {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    $this->tenant = BusinessSetting::singleton();
    $settings = $this->tenant->settings ?? [];
    data_set($settings, 'invoicing.integration_enabled', false);
    $this->tenant->forceFill(['settings' => $settings])->save();

    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')
        ->firstOrFail();
    $this->branch = Branch::query()->firstOrFail();
    BusinessContext::set($this->tenant);
});

test('paying a POS order reduces ingredient quantity_on_hand', function (): void {
    $ingredient = Ingredient::query()->create([
        'branch_id' => null,
        'name_en' => 'Coffee Beans Test',
        'unit' => 'g',
        'quantity_on_hand' => 500,
        'reorder_level' => 50,
        'low_stock_threshold' => 50,
        'is_active' => true,
    ]);

    $product = Product::query()->where('is_active', true)->firstOrFail();
    ProductIngredient::query()->where('product_id', $product->id)->delete();
    ProductIngredient::query()->create([
        'product_id' => $product->id,
        'ingredient_id' => $ingredient->id,
        'quantity_per_unit' => 20,
    ]);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(Terminal::class, ['branch' => $this->branch])
        ->call('addProduct', $product->id)
        ->call('pay')
        ->assertHasNoErrors();

    expect((float) $ingredient->fresh()->quantity_on_hand)->toBe(480.0);
});

test('paying a POS order reduces matching inventory item by 1 even without explicit product_ingredients link', function (): void {
    $product = Product::query()->where('is_active', true)->firstOrFail();
    ProductIngredient::query()->where('product_id', $product->id)->delete();

    $inventoryItem = Ingredient::query()->create([
        'branch_id' => null,
        'name_en' => $product->name_en,
        'name_ar' => $product->name_ar,
        'unit' => 'pcs',
        'quantity_on_hand' => 10,
        'reorder_level' => 2,
        'low_stock_threshold' => 2,
        'is_active' => true,
    ]);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(Terminal::class, ['branch' => $this->branch])
        ->call('addProduct', $product->id)
        ->call('pay')
        ->assertHasNoErrors();

    expect((float) $inventoryItem->fresh()->quantity_on_hand)->toBe(9.0);
});

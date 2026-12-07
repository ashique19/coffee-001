<?php

use App\Business\BusinessContext;
use App\Enums\PosOrderStatus;
use App\Livewire\Catalog\MenuManager;
use App\Livewire\Pos\Terminal;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\PosOrder;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductModifier;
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
    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')
        ->firstOrFail();
    $this->branch = Branch::query()->firstOrFail();
    BusinessContext::set($this->tenant);
});

test('MenuManager saves per-modifier prices on pivot and hides default price when modifiers are selected', function (): void {
    $small = ProductModifier::query()->create(['name_en' => 'Small', 'name_ar' => 'صغير', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);
    $medium = ProductModifier::query()->create(['name_en' => 'Medium', 'name_ar' => 'وسط', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);
    $large = ProductModifier::query()->create(['name_en' => 'Large', 'name_ar' => 'كبير', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('startProduct')
        ->set('productNameEn', 'Cold Coffee Special')
        ->set('productNameAr', 'كولد كوفي سبشل')
        ->set('productVatRate', 15.0)
        ->set('productModifierIds', [$small->id, $medium->id, $large->id])
        ->set("productModifierPrices.{$small->id}", '11.50')
        ->set("productModifierPrices.{$medium->id}", '17.25')
        ->set("productModifierPrices.{$large->id}", '23.00')
        ->call('saveProduct')
        ->assertHasNoErrors();

    $product = Product::query()->with('modifiers')->where('name_en', 'Cold Coffee Special')->firstOrFail();
    expect((float) $product->price_ex_vat)->toBe(10.0);

    $byId = $product->modifiers->keyBy('id');
    expect((float) $byId[$small->id]->pivot->price_ex_vat)->toBe(10.0);
    expect((float) $byId[$medium->id]->pivot->price_ex_vat)->toBe(15.0);
    expect((float) $byId[$large->id]->pivot->price_ex_vat)->toBe(20.0);
});

test('public menu design displays slash-separated modifier prices', function (): void {
    $cat = ProductCategory::query()->create(['name_en' => 'Cold Drinks', 'name_ar' => 'مشروبات باردة', 'is_active' => true]);
    $small = ProductModifier::query()->create(['name_en' => 'Small', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);
    $large = ProductModifier::query()->create(['name_en' => 'Large', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);

    $product = Product::query()->create([
        'product_category_id' => $cat->id,
        'name_en' => 'Ice V-60 Test',
        'name_ar' => 'آيس في 60',
        'price_ex_vat' => 9.57,
        'vat_rate' => 15.0,
        'is_active' => true,
        'show_on_menu' => true,
    ]);
    $product->modifiers()->sync([
        $small->id => ['price_ex_vat' => 10.00], // 11.50 SR inc
        $large->id => ['price_ex_vat' => 20.00], // 23 SR inc
    ]);

    $this->get(route('cafe.menu.design'))
        ->assertOk()
        ->assertSee('Ice V-60 Test')
        ->assertSee('Small')
        ->assertSee('11.50 SR')
        ->assertSee('Large')
        ->assertSee('23 SR');
});

test('POS terminal supports modifier+qty modal, hides unpaid & print, and manages undelivered paid orders', function (): void {
    $cat = ProductCategory::query()->firstOrFail();
    $small = ProductModifier::query()->create(['name_en' => 'Small', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);
    $large = ProductModifier::query()->create(['name_en' => 'Large', 'price_ex_vat' => 0, 'vat_rate' => 15, 'is_active' => true]);

    $product = Product::query()->create([
        'product_category_id' => $cat->id,
        'name_en' => 'Cold Brew Mod',
        'name_ar' => 'كولد برو',
        'price_ex_vat' => 10.00,
        'vat_rate' => 15.0,
        'is_active' => true,
    ]);
    $product->modifiers()->sync([
        $small->id => ['price_ex_vat' => 10.00], // 11.50 inc
        $large->id => ['price_ex_vat' => 20.00], // 23.00 inc
    ]);

    // Create a paid undelivered order for the branch
    $undelivered = PosOrder::query()->create([
        'branch_id' => $this->branch->id,
        'cashier_id' => $this->owner->id,
        'order_number' => 'ORD-UNDELIV-1',
        'status' => PosOrderStatus::Paid,
        'payment_method' => 'cash',
        'subtotal_ex_vat' => 20.00,
        'vat_total' => 3.00,
        'total_inc_vat' => 23.00,
        'line_items' => [['name' => 'Cold Brew Mod (Large)', 'quantity' => 1, 'unit_price_ex_vat' => 20.00, 'vat_rate' => 15.0]],
        'paid_at' => now(),
        'delivered_at' => null,
    ]);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(Terminal::class, ['branch' => $this->branch])
        ->assertDontSee('pos-unpaid-and-print')
        ->assertSee('Undelivered Paid Orders')
        ->call('openModifierModal', $product->id)
        ->set('modifierModalSelectedId', $large->id)
        ->set('modifierModalQty', 2)
        ->call('confirmAddWithModifier')
        ->assertSee('Cold Brew Mod (Large)')
        ->assertSee('46.00')
        ->call('markOrderDelivered', $undelivered->id);

    expect($undelivered->fresh()->delivered_at)->not->toBeNull();
});

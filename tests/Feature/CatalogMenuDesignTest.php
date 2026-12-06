<?php

use App\Business\BusinessContext;
use App\Livewire\Catalog\MenuManager;
use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\ProductCategory;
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
    BusinessContext::set($this->tenant);
});

test('product add/edit saves calories and calculates price using Inc VAT switch (on by default)', function (): void {
    // Inc VAT ON by default: 11.50 inc VAT at 15% => 10.00 ex VAT
    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('startProduct')
        ->assertSet('productPriceIncVat', true)
        ->set('productNameEn', 'Ice Latte Test')
        ->set('productNameAr', 'آيس لاتيه')
        ->set('productPriceInput', '11.50')
        ->set('productVatRate', 15.0)
        ->set('productCalories', '120')
        ->call('saveProduct')
        ->assertHasNoErrors();

    $product = Product::query()->where('name_en', 'Ice Latte Test')->firstOrFail();
    expect((float) $product->price_ex_vat)->toBe(10.0);
    expect($product->calories)->toBe(120);

    // Inc VAT OFF: 10.00 ex VAT => stored as 10.00 ex VAT
    Livewire::actingAs($this->owner, 'tenant')
        ->test(MenuManager::class)
        ->call('startProduct')
        ->set('productPriceIncVat', false)
        ->set('productNameEn', 'Espresso Test')
        ->set('productNameAr', 'إسبريسو')
        ->set('productPriceInput', '10.00')
        ->set('productVatRate', 15.0)
        ->set('productCalories', '')
        ->call('saveProduct')
        ->assertHasNoErrors();

    $espresso = Product::query()->where('name_en', 'Espresso Test')->firstOrFail();
    expect((float) $espresso->price_ex_vat)->toBe(10.0);
    expect($espresso->calories)->toBeNull();
});

test('public menu design page renders bilingual prices, calories, and print/QR controls', function (): void {
    $category = ProductCategory::query()->create([
        'name_en' => 'Cold Drinks',
        'name_ar' => 'مشروبات باردة',
        'is_active' => true,
    ]);

    Product::query()->create([
        'product_category_id' => $category->id,
        'name_en' => 'Ice Matcha',
        'name_ar' => 'آيس ماتشا',
        'price_ex_vat' => 15.65,
        'vat_rate' => 15.0,
        'calories' => 280,
        'is_active' => true,
        'show_on_menu' => true,
    ]);

    // Guests see the menu but NOT Print Menu / Print QR buttons
    $this->get(route('cafe.menu.design'))
        ->assertOk()
        ->assertSee('Cold Drinks')
        ->assertSee('مشروبات باردة')
        ->assertSee('Ice Matcha')
        ->assertSee('آيس ماتشا')
        ->assertSee('(280 Cal)')
        ->assertSee('18 SR')
        ->assertSee('١٨ ر.س')
        ->assertDontSee('Print Menu')
        ->assertDontSee('Print QR');

    // Logged-in staff see Print Menu & Print QR buttons
    $this->actingAs($this->owner, 'tenant')
        ->get(route('cafe.menu.design'))
        ->assertOk()
        ->assertSee('Print Menu')
        ->assertSee('Print QR')
        ->assertSee('data:image/png;base64,', false);
});

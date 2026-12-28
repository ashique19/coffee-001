<?php

namespace Tests\Feature;

use App\Enums\PosOrderStatus;
use App\Livewire\Catalog\InventoryManager;
use App\Livewire\Reports\OwnerAnalytics;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\ProductCategory;
use App\Models\Ingredient;
use App\Models\PosOrder;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class InventoryCostAndDailyProfitTest extends TestCase
{
    use RefreshDatabase;

    private function seedAdmin(): array
    {
        $tenant = BusinessSetting::query()->create([
            'name' => 'Healthy Brew',
            'settings' => [],
        ]);

        $branch = Branch::query()->create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        $user = StaffUser::query()->create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('password123'),
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        foreach (['inventory.manage', 'reports.view'] as $perm) {
            Permission::findOrCreate($perm, 'tenant');
            $user->givePermissionTo($perm);
        }

        return [$tenant, $branch, $user];
    }

    public function test_inventory_manager_saves_and_edits_cost_per_unit(): void
    {
        [, , $user] = $this->seedAdmin();

        $this->actingAs($user, 'tenant');

        Livewire::test(InventoryManager::class)
            ->call('startCreate')
            ->set('nameEn', 'Espresso Beans')
            ->set('unit', 'g')
            ->set('quantityOnHand', '1000')
            ->set('costPerUnit', '0.15')
            ->set('lowStockThreshold', '100')
            ->call('save')
            ->assertHasNoErrors();

        $ing = Ingredient::query()->where('name_en', 'Espresso Beans')->firstOrFail();
        $this->assertEquals(0.15, (float) $ing->cost_per_unit);

        Livewire::test(InventoryManager::class)
            ->call('startEdit', $ing->id)
            ->assertSet('costPerUnit', '0.1500')
            ->set('costPerUnit', '0.25')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(0.25, (float) $ing->fresh()->cost_per_unit);
    }

    public function test_owner_analytics_shows_daily_item_breakdown_with_cost_and_profit(): void
    {
        [, $branch, $user] = $this->seedAdmin();

        $category = ProductCategory::query()->create([
            'name_en' => 'Coffee',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name_en' => 'Flat White',
            'price_ex_vat' => 10.0, // 11.50 inc 15% VAT
            'vat_rate' => 15.0,
            'is_active' => true,
        ]);

        $beans = Ingredient::query()->create([
            'name_en' => 'Coffee Beans',
            'unit' => 'g',
            'quantity_on_hand' => 1000,
            'cost_per_unit' => 0.10, // 18g = 1.80 SAR
            'reorder_level' => 100,
            'is_active' => true,
        ]);

        $milk = Ingredient::query()->create([
            'name_en' => 'Milk',
            'unit' => 'ml',
            'quantity_on_hand' => 2000,
            'cost_per_unit' => 0.01, // 120ml = 1.20 SAR -> total unit cost = 3.00 SAR
            'reorder_level' => 200,
            'is_active' => true,
        ]);

        ProductIngredient::query()->create([
            'product_id' => $product->id,
            'ingredient_id' => $beans->id,
            'quantity_per_unit' => 18,
        ]);

        ProductIngredient::query()->create([
            'product_id' => $product->id,
            'ingredient_id' => $milk->id,
            'quantity_per_unit' => 120,
        ]);

        $paidAt = now(config('app.timezone'))->setTime(12, 0);

        PosOrder::query()->create([
            'branch_id' => $branch->id,
            'staff_user_id' => $user->id,
            'order_number' => '261228-001',
            'status' => PosOrderStatus::Paid,
            'payment_method' => 'cash',
            'subtotal_ex_vat' => 20.00,
            'vat_total' => 3.00,
            'total_inc_vat' => 23.00,
            'paid_at' => $paidAt,
            'line_items' => [
                [
                    'product_id' => $product->id,
                    'name' => 'Flat White',
                    'quantity' => 2,
                    'unit_price_ex_vat' => 10.0,
                    'vat_rate' => 15.0,
                ],
            ],
        ]);

        $this->actingAs($user, 'tenant');

        Livewire::test(OwnerAnalytics::class)
            ->assertSet('preset', 'today')
            ->assertSet('dateFrom', now(config('app.timezone'))->toDateString())
            ->assertSet('dateTo', now(config('app.timezone'))->toDateString())
            ->assertSee('Orders by Day — Item Breakdown')
            ->assertSee('Flat White')
            ->assertSee('23.00') // Revenue (2 * 11.50)
            ->assertSee('6.00')  // Cost (2 * 3.00)
            ->assertSee('17.00') // Profit (23.00 - 6.00)
            ->call('applyPreset', 'yesterday')
            ->assertSet('preset', 'yesterday')
            ->assertSet('dateFrom', now(config('app.timezone'))->subDay()->toDateString())
            ->assertSet('dateTo', now(config('app.timezone'))->subDay()->toDateString())
            ->call('applyPreset', 'last_month')
            ->assertSet('preset', 'last_month')
            ->assertSet('dateFrom', now(config('app.timezone'))->subMonthNoOverflow()->startOfMonth()->toDateString())
            ->assertSet('dateTo', now(config('app.timezone'))->subMonthNoOverflow()->endOfMonth()->toDateString())
            ->set('dateFrom', '2026-12-01')
            ->assertSet('preset', 'custom');

        $today = now(config('app.timezone'))->toDateString();

        $this->get(route('admin.reports.item-breakdown.excel', ['from' => $today, 'to' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertSee('Flat White')
            ->assertSee('Period Cumulative Report');

        $pdfResponse = $this->get(route('admin.reports.item-breakdown.pdf', ['from' => $today, 'to' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    public function test_modifier_cost_overrides_bom_cost_in_daily_profit_report(): void
    {
        [, $branch, $user] = $this->seedAdmin();

        $category = ProductCategory::query()->create([
            'name_en' => 'Coffee',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name_en' => 'Iced Latte',
            'price_ex_vat' => 10.0,
            'vat_rate' => 15.0,
            'is_active' => true,
        ]);

        $small = \App\Models\ProductModifier::query()->create([
            'name_en' => 'Small',
            'price_ex_vat' => 0,
            'is_active' => true,
        ]);

        $large = \App\Models\ProductModifier::query()->create([
            'name_en' => 'Large',
            'price_ex_vat' => 0,
            'is_active' => true,
        ]);

        $product->modifiers()->sync([
            $small->id => ['price_ex_vat' => 10.0, 'cost_per_unit' => 2.50],
            $large->id => ['price_ex_vat' => 16.0, 'cost_per_unit' => 4.50],
        ]);

        $paidAt = now(config('app.timezone'))->setTime(14, 0);

        PosOrder::query()->create([
            'branch_id' => $branch->id,
            'staff_user_id' => $user->id,
            'order_number' => '261228-002',
            'status' => PosOrderStatus::Paid,
            'payment_method' => 'cash',
            'subtotal_ex_vat' => 26.00,
            'vat_total' => 3.90,
            'total_inc_vat' => 29.90,
            'paid_at' => $paidAt,
            'line_items' => [
                [
                    'product_id' => $product->id,
                    'modifier_ids' => [$small->id],
                    'name' => 'Iced Latte (Small)',
                    'quantity' => 1,
                    'unit_price_ex_vat' => 10.0,
                    'vat_rate' => 15.0,
                ],
                [
                    'product_id' => $product->id,
                    'modifier_ids' => [$large->id],
                    'name' => 'Iced Latte (Large)',
                    'quantity' => 1,
                    'unit_price_ex_vat' => 16.0,
                    'vat_rate' => 15.0,
                ],
            ],
        ]);

        $this->actingAs($user, 'tenant');

        Livewire::test(OwnerAnalytics::class)
            ->assertSee('Iced Latte (Small)')
            ->assertSee('2.50')
            ->assertSee('Iced Latte (Large)')
            ->assertSee('4.50')
            ->assertSee('7.00')  // Total cost (2.50 + 4.50)
            ->assertSee('22.90'); // Total profit (29.90 - 7.00)
    }
}

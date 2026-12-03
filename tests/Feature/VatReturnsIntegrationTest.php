<?php

use App\Business\BusinessContext;
use App\Livewire\Reports\VatReturns;
use App\Models\BusinessSetting;
use App\Models\StaffUser;
use App\Services\Invoicing\ZHeart\ZHeartClient;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

afterEach(function (): void {
    Auth::guard('tenant')->logout();
});

beforeEach(function (): void {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    $this->tenant = BusinessSetting::singleton();
    $settings = $this->tenant->settings ?? [];
    data_set($settings, 'invoicing.integration_enabled', true);
    $this->tenant->forceFill(['settings' => $settings])->save();

    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')
        ->firstOrFail();
    BusinessContext::set($this->tenant);

    config([
        'zheart.base_url' => 'https://zheart.test',
        'zheart.api_key' => 'test-zheart-key',
    ]);
});

test('ZHeartClient supports all 5 VAT Return API v1 endpoints', function (): void {
    Http::fake([
        'https://zheart.test/api/v1/vat-returns' => Http::response([
            'status' => 'ok',
            'data' => [
                'periods' => [
                    ['period_key' => '2026-Q4', 'label' => '2026 Q4'],
                ],
            ],
        ], 200, ['X-Request-Id' => 'req-list']),
        'https://zheart.test/api/v1/vat-returns/2026-Q4' => Http::response([
            'status' => 'ok',
            'data' => [
                'period_key' => '2026-Q4',
                'status' => 'draft',
                'inputs' => ['box_7_amount' => 1000.0, 'box_7_vat' => 150.0],
            ],
        ], 200, ['X-Request-Id' => 'req-get']),
        'https://zheart.test/api/v1/vat-returns/2026-Q4/inputs' => Http::response([
            'status' => 'ok',
            'data' => [
                'period_key' => '2026-Q4',
                'status' => 'ready',
                'inputs' => ['box_7_amount' => 2000.0, 'box_7_vat' => 300.0],
            ],
        ], 200, ['X-Request-Id' => 'req-put']),
        'https://zheart.test/api/v1/vat-returns/2026-Q4/pack.pdf' => Http::response(
            '%PDF-1.4 fake-pdf-content',
            200,
            ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="pack-2026-Q4.pdf"']
        ),
        'https://zheart.test/api/v1/vat-returns/2026-Q4/sales-register.csv' => Http::response(
            "invoice_number,total\nINV-1,115.00\n",
            200,
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="sales-2026-Q4.csv"']
        ),
    ]);

    $client = app(ZHeartClient::class);

    $list = $client->listVatReturns();
    expect($list['data']['periods'][0]['period_key'])->toBe('2026-Q4');
    expect($list['request_id'])->toBe('req-list');

    $detail = $client->getVatReturn('2026-Q4');
    expect($detail['data']['period_key'])->toBe('2026-Q4');

    $updated = $client->updateVatReturnInputs('2026-Q4', ['box_7_amount' => 2000.0, 'box_7_vat' => 300.0]);
    expect($updated['data']['status'])->toBe('ready');

    $pdf = $client->downloadVatReturnPackPdf('2026-Q4');
    expect($pdf['body'])->toBe('%PDF-1.4 fake-pdf-content');
    expect($pdf['filename'])->toBe('pack-2026-Q4.pdf');

    $csv = $client->downloadVatReturnSalesRegisterCsv('2026-Q4');
    expect($csv['body'])->toContain('INV-1,115.00');
    expect($csv['filename'])->toBe('sales-2026-Q4.csv');
});

test('admin vat-returns page renders 5-step progress, 16-box Form-1 summary, and syncs Box 7/10/11 inputs', function (): void {
    Http::fake([
        'https://zheart.test/api/v1/vat-returns' => Http::response([
            'status' => 'ok',
            'data' => [
                'periods' => [
                    ['period_key' => '2026-Q4', 'label' => '2026 Q4'],
                ],
            ],
        ], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q4' => Http::response([
            'status' => 'ok',
            'data' => [
                'period_key' => '2026-Q4',
                'status' => 'draft',
                'inputs' => [
                    'box_7_amount' => 500,
                    'box_7_adjustment' => 0,
                    'box_7_vat' => 75,
                    'box_10_amount' => 100,
                    'box_10_adjustment' => 0,
                    'box_11_amount' => 50,
                    'box_11_adjustment' => 0,
                ],
                'form1_boxes' => [
                    ['box' => 1, 'label' => 'Standard rated sales (15%)', 'amount' => 10000, 'adjustment' => 0, 'vat' => 1500],
                    ['box' => 16, 'label' => 'Net VAT due (or reclaimed)', 'amount' => 0, 'adjustment' => 0, 'vat' => 1425],
                ],
            ],
        ], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q4/inputs' => Http::response([
            'status' => 'ok',
            'data' => [
                'period_key' => '2026-Q4',
                'status' => 'ready',
                'inputs' => [
                    'box_7_amount' => 1200,
                    'box_7_adjustment' => 0,
                    'box_7_vat' => 180,
                    'box_10_amount' => 200,
                    'box_10_adjustment' => 0,
                    'box_11_amount' => 75,
                    'box_11_adjustment' => 0,
                    'notes' => 'Synced from mobile',
                ],
                'form1_boxes' => [
                    ['box' => 1, 'label' => 'Standard rated sales (15%)', 'amount' => 10000, 'adjustment' => 0, 'vat' => 1500],
                    ['box' => 16, 'label' => 'Net VAT due (or reclaimed)', 'amount' => 0, 'adjustment' => 0, 'vat' => 1320],
                ],
            ],
        ], 200),
    ]);

    Livewire::actingAs($this->owner, 'tenant')
        ->test(VatReturns::class)
        ->assertSet('selectedPeriodKey', '2026-Q4')
        ->assertSee('Z-Heart Filing Progress')
        ->assertSee('16-Box ZATCA Form-1 Summary')
        ->assertSee('1,425.00')
        ->set('box7Amount', '1200.00')
        ->set('box7Vat', '180.00')
        ->set('box10Amount', '200.00')
        ->set('box11Amount', '75.00')
        ->set('inputNotes', 'Synced from mobile')
        ->call('saveInputs')
        ->assertHasNoErrors()
        ->assertSee('1,320.00');
});

test('admin vat-returns PDF and CSV download routes proxy from Z-Heart', function (): void {
    Http::fake([
        'https://zheart.test/api/v1/vat-returns/2026-Q4/pack.pdf' => Http::response(
            '%PDF-1.4 sample',
            200,
            ['Content-Type' => 'application/pdf']
        ),
        'https://zheart.test/api/v1/vat-returns/2026-Q4/sales-register.csv' => Http::response(
            "invoice_number,vat\nINV-001,15.00\n",
            200,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        ),
    ]);

    $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.vat-returns.pack-pdf', ['periodKey' => '2026-Q4']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertSee('%PDF-1.4 sample', false);

    $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.vat-returns.sales-register-csv', ['periodKey' => '2026-Q4']))
        ->assertOk()
        ->assertSee('INV-001,15.00', false);
});

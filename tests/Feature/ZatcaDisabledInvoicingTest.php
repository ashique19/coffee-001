<?php

use App\Business\BusinessContext;
use App\Enums\InvoiceDocumentType;
use App\Enums\InvoiceStatus;
use App\Livewire\Reports\VatReturns;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\StaffUser;
use App\Services\InvoiceIssueService;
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
    data_set($settings, 'invoicing.integration_enabled', false);
    $this->tenant->forceFill(['settings' => $settings])->save();

    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')
        ->firstOrFail();
    BusinessContext::set($this->tenant);

    // Ensure ZERO outbound HTTP requests are made to Z-Heart when disabled
    Http::preventStrayRequests();
});

test('when ZATCA is disabled, invoices can be created, printed, and exported as PDF without calling Z-Heart', function (): void {
    $invoice = Invoice::query()->create([
        'document_number' => 'INV-LOCAL-001',
        'document_type' => InvoiceDocumentType::Simplified,
        'status' => InvoiceStatus::Draft,
        'payload' => [
            'lines' => [
                [
                    'name' => 'Ice Latte',
                    'quantity' => 2,
                    'unit_price_ex_vat' => 10.00,
                    'vat_rate' => 15.00,
                ],
            ],
        ],
    ]);

    $result = app(InvoiceIssueService::class)->issue($invoice);

    expect($result->invoice->status)->toBe(InvoiceStatus::Issued);
    expect($result->invoice->official_number)->toBe('INV-LOCAL-001');
    expect(data_get($result->invoice->payload, 'zheart_reporting_status'))->toBe('local_only');
    expect(data_get($result->invoice->payload, 'zheart_submission_skip'))->toBe('integration_disabled');
    expect($result->invoice->qr_tlv)->toBeNull();

    $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.print', $result->invoice))
        ->assertOk()
        ->assertSee('INV-LOCAL-001');

    $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.pdf', $result->invoice))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('when ZATCA is disabled, /admin/vat-returns shows disabled notice without calling Z-Heart', function (): void {
    Livewire::actingAs($this->owner, 'tenant')
        ->test(VatReturns::class)
        ->assertSee('ZATCA / Z-Heart integration is currently disabled in Business Settings.');
});

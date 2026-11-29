<?php

use App\Business\BusinessContext;
use App\Enums\InvoiceDocumentType;
use App\Livewire\Invoices\InvoiceHub;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Models\StaffUser;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

afterEach(function () {
    Auth::guard('tenant')->logout();
    BusinessContext::clear();
});

beforeEach(function () {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    $this->tenant = BusinessSetting::singleton();
    $this->owner = StaffUser::query()
        ->where('email', 'owner@fancy-coffee.test')->firstOrFail();
    $this->cashier = StaffUser::query()
        ->where('email', 'cashier@fancy-coffee.test')->firstOrFail();

    BusinessContext::set($this->tenant);
    $this->order = seedDemoPaidPosOrder();
});

it('lists issued invoices for owner', function () {
    $invoice = Invoice::query()->firstOrFail();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->assertSee($invoice->document_number, false);
});

it('denies cashier', function () {
    expect($this->cashier->can('invoices.issue'))->toBeFalse();
});

it('redirects print to receipt for pos orders', function () {
    $invoice = Invoice::query()->firstOrFail();
    $order = PosOrder::query()->findOrFail($invoice->source_id);

    $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.print', [$invoice]))
        ->assertRedirect(route('admin.pos.receipt', [
            'order' => $order,
            'locale' => 'en',
        ]));
});

it('can issue a sales return credit note against an issued invoice and render credit details on receipt', function () {
    $invoice = Invoice::query()->firstOrFail();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->assertSeeHtml('data-testid="invoice-issue-credit-'.$invoice->id.'"')
        ->call('issueCreditNote', $invoice->id)
        ->assertDispatched('toast');

    $creditNote = Invoice::query()
        ->where('referenced_invoice_id', $invoice->id)
        ->where('document_type', InvoiceDocumentType::CreditNote)
        ->firstOrFail();

    expect($creditNote->isIssued())->toBeTrue();
    expect(count(data_get($creditNote->payload, 'lines', [])))->toBeGreaterThan(0);

    $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.print', [$creditNote]))
        ->assertOk()
        ->assertSee('data-testid="cash-credit-details"', false)
        ->assertSee('Credit Note No.')
        ->assertSee('Credit Details:')
        ->assertSee($invoice->document_number);
});

it('displays sales returns subtitle when typeFilter is credit_note', function () {
    Livewire::actingAs($this->owner, 'tenant')
        ->withQueryParams(['typeFilter' => 'credit_note'])
        ->test(InvoiceHub::class)
        ->assertSee(__('invoices.sales_returns_subtitle'));
});

it('cancelling an invoice that was not reported to zatca does not issue a credit note', function () {
    $invoice = Invoice::query()->firstOrFail();
    $payload = $invoice->payload ?? [];
    unset($payload['zheart_outcome'], $payload['zheart_reporting_status'], $payload['zheart_request_id']);
    $payload['zheart_submission_skip'] = 'submit_disabled';
    Invoice::withoutIssuedImmutability(function () use ($invoice, $payload) {
        $invoice->forceFill(['payload' => $payload])->save();
    });

    expect($invoice->isReportedToZatca())->toBeFalse();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->call('openCancelModal', $invoice->id)
        ->assertDontSeeHtml('data-testid="cancel-zatca-notice"')
        ->set('cancelNote', 'Customer walked away')
        ->call('confirmCancel')
        ->assertDispatched('toast');

    $invoice->refresh();
    expect($invoice->isCancelled())->toBeTrue();
    expect(Invoice::query()->where('referenced_invoice_id', $invoice->id)->exists())->toBeFalse();
});

it('cancelling an invoice that was reported to zatca automatically issues a credit note', function () {
    $invoice = Invoice::query()->firstOrFail();
    $payload = $invoice->payload ?? [];
    unset($payload['zheart_submission_skip']);
    $payload['zheart_outcome'] = 'accepted';
    $payload['zheart_reporting_status'] = 'reported';
    Invoice::withoutIssuedImmutability(function () use ($invoice, $payload) {
        $invoice->forceFill([
            'payload' => $payload,
            'signed_xml' => '<xml>dummy</xml>',
        ])->save();
    });

    expect($invoice->isReportedToZatca())->toBeTrue();

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->call('openCancelModal', $invoice->id)
        ->assertSeeHtml('data-testid="cancel-zatca-notice"')
        ->set('cancelNote', 'Customer order cancelled')
        ->call('confirmCancel')
        ->assertDispatched('toast');

    $invoice->refresh();
    expect($invoice->isCancelled())->toBeTrue();

    $creditNote = Invoice::query()
        ->where('referenced_invoice_id', $invoice->id)
        ->where('document_type', InvoiceDocumentType::CreditNote)
        ->first();

    expect($creditNote)->not->toBeNull();
    expect($creditNote->isIssued())->toBeTrue();
    expect(data_get($invoice->payload, 'cancellation_credit_note_number'))->toBe($creditNote->displayNumber());
});

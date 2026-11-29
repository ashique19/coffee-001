<?php

use App\Business\BusinessContext;
use App\Enums\PosOrderStatus;
use App\Livewire\Invoices\InvoiceHub;
use App\Livewire\Pos\Terminal;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Models\Product;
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
    $this->owner = StaffUser::query()->where('email', 'owner@fancy-coffee.test')->firstOrFail();
    $this->cashier = StaffUser::query()->where('email', 'cashier@fancy-coffee.test')->firstOrFail();
    $this->branch = Branch::query()->firstOrFail();
    $this->product = Product::query()->firstOrFail();
    BusinessContext::set($this->tenant);
});

it('allows terminal checkout with unpaid and print', function () {
    $orders = app(\App\Services\Pos\PosOrderService::class);
    $order = $orders->openOrder($this->branch, $this->cashier);
    $orders->addProduct($order, $this->product, 2);

    Livewire::actingAs($this->cashier, 'tenant')
        ->test(Terminal::class, ['branch' => $this->branch->id])
        ->assertSeeHtml('data-testid="pos-unpaid-and-print"')
        ->call('unpaidAndPrint')
        ->assertDispatched('pos-receipt-opened');

    $unpaidOrder = $order->fresh();
    expect($unpaidOrder->status)->toBe(PosOrderStatus::Unpaid)
        ->and($unpaidOrder->invoice_id)->not->toBeNull();

    $invoice = $unpaidOrder->invoice;
    expect($invoice->isUnpaid())->toBeTrue()
        ->and($invoice->isPaid())->toBeFalse();
});

it('displays unpaid status and pay and cancelled buttons in invoices hub', function () {
    $orders = app(\App\Services\Pos\PosOrderService::class);
    $checkout = app(\App\Services\Pos\PosCheckoutService::class);
    $order = $orders->openOrder($this->branch, $this->cashier);
    $orders->addProduct($order, $this->product, 1);
    $unpaidOrder = $checkout->checkoutUnpaid($order, $this->cashier);
    $invoice = $unpaidOrder->invoice;

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->assertSeeHtml('data-testid="invoice-payment-status-unpaid"')
        ->assertSeeHtml('data-testid="invoice-pay-btn-'.$invoice->id.'"')
        ->assertDontSeeHtml('data-testid="invoice-cancel-btn-'.$invoice->id.'"')
        ->assertSeeHtml('data-testid="invoice-more-menu-'.$invoice->id.'"')
        ->assertSeeHtml('data-testid="menu-view-'.$invoice->id.'"')
        ->assertSeeHtml('data-testid="menu-print-'.$invoice->id.'"')
        ->assertSeeHtml('data-testid="menu-pdf-'.$invoice->id.'"')
        ->assertSeeHtml('data-testid="menu-pay-cash-'.$invoice->id.'"')
        ->assertSeeHtml('data-testid="menu-cancel-'.$invoice->id.'"');
});

it('can pay an unpaid invoice with mada and note', function () {
    $orders = app(\App\Services\Pos\PosOrderService::class);
    $checkout = app(\App\Services\Pos\PosCheckoutService::class);
    $order = $orders->openOrder($this->branch, $this->cashier);
    $orders->addProduct($order, $this->product, 1);
    $unpaidOrder = $checkout->checkoutUnpaid($order, $this->cashier);
    $invoice = $unpaidOrder->invoice;

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->call('openPayModal', $invoice->id, 'mada')
        ->set('payNote', 'Customer paid via Mada POS terminal')
        ->call('confirmPay')
        ->assertDispatched('toast');

    $freshInvoice = $invoice->fresh();
    expect($freshInvoice->isPaid())->toBeTrue()
        ->and($freshInvoice->isUnpaid())->toBeFalse()
        ->and(data_get($freshInvoice->payload, 'payment_method'))->toBe('mada')
        ->and(data_get($freshInvoice->payload, 'payment_note'))->toBe('Customer paid via Mada POS terminal');

    $freshOrder = $unpaidOrder->fresh();
    expect($freshOrder->status)->toBe(PosOrderStatus::Paid)
        ->and($freshOrder->payment_method)->toBe('mada');
});

it('can cancel an invoice with note', function () {
    $orders = app(\App\Services\Pos\PosOrderService::class);
    $checkout = app(\App\Services\Pos\PosCheckoutService::class);
    $order = $orders->openOrder($this->branch, $this->cashier);
    $orders->addProduct($order, $this->product, 1);
    $unpaidOrder = $checkout->checkoutUnpaid($order, $this->cashier);
    $invoice = $unpaidOrder->invoice;

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->call('openCancelModal', $invoice->id)
        ->set('cancelNote', 'Order was abandoned before pickup')
        ->call('confirmCancel')
        ->assertDispatched('toast');

    $freshInvoice = $invoice->fresh();
    expect($freshInvoice->isCancelled())->toBeTrue()
        ->and(data_get($freshInvoice->payload, 'cancellation_note'))->toBe('Order was abandoned before pickup');

    $freshOrder = $unpaidOrder->fresh();
    expect($freshOrder->status)->toBe(PosOrderStatus::Cancelled);
});

it('serves pdf download from admin invoices pdf route', function () {
    $order = seedDemoPaidPosOrder();
    $invoice = $order->invoice;

    $response = $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.pdf', [$invoice]))
        ->assertOk();

    expect($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($response->getContent())->toContain('%PDF-');
});

it('renders correct cancel button text in pay and cancel modals', function () {
    $orders = app(\App\Services\Pos\PosOrderService::class);
    $checkout = app(\App\Services\Pos\PosCheckoutService::class);
    $order = $orders->openOrder($this->branch, $this->cashier);
    $orders->addProduct($order, $this->product, 1);
    $unpaidOrder = $checkout->checkoutUnpaid($order, $this->cashier);
    $invoice = $unpaidOrder->invoice;

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->call('openPayModal', $invoice->id)
        ->assertSeeHtml('data-testid="cancel-pay-btn"')
        ->assertSee('Cancel')
        ->assertDontSee('common.cancel')
        ->call('closePayModal')
        ->call('openCancelModal', $invoice->id)
        ->assertSeeHtml('data-testid="dismiss-cancel-btn"')
        ->assertSee('Cancel')
        ->assertDontSee('common.cancel');
});

it('displays simulation not reported when zheart is set to simulation mode', function () {
    $orders = app(\App\Services\Pos\PosOrderService::class);
    $checkout = app(\App\Services\Pos\PosCheckoutService::class);
    $order = $orders->openOrder($this->branch, $this->cashier);
    $orders->addProduct($order, $this->product, 1);
    $unpaidOrder = $checkout->checkoutUnpaid($order, $this->cashier);
    $invoice = $unpaidOrder->invoice;

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->assertSee('Simulation — not reported')
        ->assertDontSee('Sandbox — not reported');

    // When an invoice has sandbox environment:
    \App\Models\Invoice::withoutEvents(function () use ($invoice) {
        $payload = $invoice->payload ?? [];
        $payload['zheart_environment'] = 'sandbox';
        $invoice->forceFill(['payload' => $payload])->save();
    });

    Livewire::actingAs($this->owner, 'tenant')
        ->test(InvoiceHub::class)
        ->assertSee('Sandbox — not reported');
});

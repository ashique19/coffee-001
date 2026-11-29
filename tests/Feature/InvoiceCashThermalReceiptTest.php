<?php

use App\Business\BusinessContext;
use App\Enums\InvoiceDocumentType;
use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Models\StaffUser;
use App\Support\Invoicing\InvoicePrintSheet;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    $business = BusinessSetting::singleton();
    $settings = $business->settings;
    data_set($settings, 'legal_entity.address', 'Prince Sultan Road, Al Rawdah, Jeddah 23432, Kingdom of Saudi Arabia');
    data_set($settings, 'legal_entity.national_address', [
        'building' => '7098',
        'street' => 'Ahmad Ibn Al Hussain Ibn Shuqair St',
        'district' => 'Al Malaz',
        'city' => 'Riyadh',
        'postal_code' => '12629',
        'additional' => '3652',
        'country' => 'SA',
        'street_ar' => 'أحمد بن الحسين بن شقير',
        'district_ar' => 'حي الملز',
        'city_ar' => 'الرياض',
    ]);
    data_set($settings, 'theme.logo_url', 'img/tenants/demo-logo.webp');
    $business->settings = $settings;
    $business->save();
    BusinessContext::set($business);
    $this->owner = StaffUser::query()->where('email', 'owner@fancy-coffee.test')->firstOrFail();
    $this->branchId = Branch::query()->first()?->id;
});

afterEach(function () {
    Auth::guard('tenant')->logout();
    BusinessContext::clear();
});

it('renders an 80mm cash receipt from the national address without a logo or bangla', function () {
    $invoice = Invoice::query()->create([
        'branch_id' => $this->branchId,
        'document_number' => 'SIMP-CASH80-001',
        'document_type' => InvoiceDocumentType::Simplified,
        'status' => InvoiceStatus::Issued,
        'issued_at' => now(),
        'qr_tlv_base64' => base64_encode('phase1-demo'),
        'payload' => [
            'payment_method' => 'cash',
            'buyer_name' => 'Shah Jamal',
            'buyer_phone' => '05012340244',
            'lines' => [
                [
                    'name' => 'Latte',
                    'name_ar' => 'لاتيه',
                    'quantity' => 1,
                    'unit_price_ex_vat' => 20,
                    'vat_rate' => 15,
                    'modifier_names' => ['Oat milk', 'Extra shot'],
                ],
            ],
        ],
    ]);

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.print', ['invoice' => $invoice, 'layout' => 'cash', 'locale' => 'bn']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('invoice-print-sheet--cash')
        ->toContain('invoice-cash80')
        ->toContain('@page { size: 80mm auto; margin: 0; }')
        ->toContain('SIMPLIFIED TAX INVOICE')
        ->toContain('فاتورة ضريبية مبسطة')
        ->toContain('7098, Ahmad Ibn Al Hussain Ibn Shuqair St')
        ->toContain('أحمد بن الحسين بن شقير')
        ->not->toContain('Prince Sultan Road')
        ->not->toContain('invoice-cash80__logo')
        ->not->toContain('img/tenants/demo-logo.webp')
        ->not->toContain('receipt-thermal__logo')
        ->toContain('Shah Jamal')
        ->toContain('Latte')
        ->toContain('Oat milk, Extra shot')
        ->toContain('لاتيه')
        ->toContain('1 x 23.00')
        ->toContain('Tax inclusive:')
        ->toContain('الضريبة شاملة')
        ->toContain('Before VAT')
        ->toContain('Thank you for shopping')
        ->toContain('شكراً لتسوقكم')
        ->toContain('id="receipt-barcode"')
        ->toContain('data-value="SIMP-CASH80-001"')
        ->toContain('<span class="invoice-sar-symbol">SAR</span>')
        ->toContain('invoice-print-toolbar--screen')
        ->toContain('no-print')
        ->not->toContain('invoice-a4__table--product-lines')
        ->not->toContain('invoice-print-info-grid')
        ->not->toContain('পৃষ্ঠা');
});

it('uses the same 80mm cash layout for the POS receipt', function () {
    $order = seedDemoPaidPosOrder();
    $invoice = $order->invoice()->firstOrFail();

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.pos.receipt', ['order' => $order, 'locale' => 'en']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('invoice-cash80')
        ->toContain($invoice->document_number)
        ->toContain('SIMPLIFIED TAX INVOICE')
        ->not->toContain('receipt-thermal__logo')
        ->not->toContain('img/tenants/demo-logo.webp');
});

it('shows a styled, translated receipt toolbar that is hidden when printing', function (string $locale, string $dir, string $back, string $print, string $cash) {
    config(['app.enabled_locales' => ['en', 'ar', 'bn', 'ur', 'hi']]);
    config(['locales.supported.'.$locale.'.enabled' => true]);
    $order = seedDemoPaidPosOrder();

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.pos.receipt', ['order' => $order, 'locale' => $locale]))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('data-receipt-toolbar')
        ->toContain('rcpt-toolbar no-print')
        ->toContain('dir="'.$dir.'"')
        ->toContain('data-receipt-toolbar-back')
        ->toContain('data-receipt-toolbar-print')
        ->toContain('data-receipt-toolbar-switch')
        ->toContain('<bdi dir="ltr" class="rcpt-toolbar__number">'.e($order->order_number).'</bdi>')
        ->toContain($back)
        ->toContain($print)
        ->toContain($cash)
        ->toContain('href="'.e(route('admin.pos.home')).'"');
})->with([
    'en' => ['en', 'ltr', 'Back', 'Print', 'Cash receipt'],
    'ar' => ['ar', 'rtl', 'رجوع', 'طباعة', 'إيصال نقدي'],
    'bn' => ['bn', 'ltr', 'ফিরে যান', 'প্রিন্ট', 'ক্যাশ রসিদ'],
    'ur' => ['ur', 'rtl', 'واپس', 'پرنٹ', 'نقد رسید'],
    'hi' => ['hi', 'ltr', 'वापस', 'प्रिंट', 'नकद रसीद'],
]);

it('groups the seller VAT and CR rows with english and arabic labels', function () {
    $order = seedDemoPaidPosOrder();

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.pos.receipt', ['order' => $order, 'locale' => 'en']))
        ->assertOk()
        ->getContent();

    $header = str($html)->after('<header class="invoice-cash80__seller">')->before('</header>')->toString();

    expect($header)
        ->toContain('data-receipt-seller-ids')
        ->toContain('VAT No.')
        ->toContain('الرقم الضريبي')
        ->toContain('invoice-cash80__seller-name--ar');
});

it('labels the invoice print toolbar with the order number and links back to the pos receipt', function () {
    $order = seedDemoPaidPosOrder();
    $invoice = $order->invoice()->firstOrFail();

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.print', ['invoice' => $invoice, 'layout' => 'cash', 'locale' => 'ar']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('إيصال <bdi dir="ltr" class="rcpt-toolbar__number">'.e($order->order_number).'</bdi>')
        ->toContain('href="'.e(route('admin.pos.receipt', ['order' => $order, 'locale' => 'ar'])).'"')
        ->toContain('إيصال نقطة البيع')
        ->toContain('dir="rtl"');
});

it('keeps the toolbar out of the printed receipt', function () {
    $css = file_get_contents(resource_path('css/invoice-print.css'));

    expect($css)
        ->toMatch('/@media print\s*\{\s*\.no-print\s*\{\s*display:\s*none !important;/')
        ->toContain('width: var(--cash80-width);');
});

it('renders date & time row with rtl arabic label and right-aligned arabic css', function () {
    $order = seedDemoPaidPosOrder();
    $invoice = $order->invoice()->firstOrFail();

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.print', ['invoice' => $invoice, 'layout' => 'cash', 'locale' => 'en']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('Date &amp; time')
        ->toContain('dir="rtl"')
        ->toContain('التاريخ والوقت')
        ->toContain('.invoice-print-sheet--cash.invoice-cash80 .invoice-cash80__label-ar');

    $css = file_get_contents(resource_path('css/invoice-print.css'));
    expect($css)
        ->toContain('.invoice-cash80__label-ar {')
        ->toMatch('/\.invoice-cash80__label-ar\s*\{[^}]*text-align:\s*right;[^}]*direction:\s*rtl;/');
});

it('renders subtotal, discount and total in logical order on cash receipt when discount is present', function () {
    $order = seedDemoPaidPosOrder();
    $invoice = Invoice::query()->create([
        'branch_id' => $this->branchId,
        'document_number' => 'SIMP-DISC-001',
        'document_type' => InvoiceDocumentType::Simplified,
        'status' => InvoiceStatus::Issued,
        'issued_at' => now(),
        'qr_tlv_base64' => base64_encode('phase1-demo'),
        'source_type' => PosOrder::class,
        'source_id' => $order->id,
        'payload' => [
            'payment_method' => 'cash',
            'lines' => [
                [
                    'name' => 'Americano',
                    'name_ar' => 'أمريكانو',
                    'quantity' => 1,
                    'unit_price_ex_vat' => 12.1739,
                    'vat_rate' => 15,
                    'discount_ex_vat' => 3.0,
                    'line_amount_inc_vat' => 10.55,
                ],
            ],
            'total_inc_vat' => 10.55,
            'total_vat' => 1.38,
            'subtotal_ex_vat' => 9.17,
        ],
    ]);

    $order->forceFill([
        'invoice_id' => $invoice->id,
        'discount_ex_vat' => 3.00,
        'promo_discount_ex_vat' => 3.00,
        'subtotal_ex_vat' => 9.17,
        'vat_total' => 1.38,
        'total_inc_vat' => 10.55,
    ])->save();

    $html = (string) $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.pos.receipt', ['order' => $order, 'locale' => 'en']))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('Subtotal')
        ->toContain('المجموع قبل الخصم')
        ->toContain('14.00')
        ->toContain('Discount')
        ->toContain('الخصم')
        ->toContain('-3.45')
        ->toContain('invoice-cash80__discount-row')
        ->toContain('Total')
        ->toContain('10.55');
});

it('generates pdf receipt download for an invoice', function () {
    $order = seedDemoPaidPosOrder();
    $invoice = $order->invoice()->firstOrFail();

    $response = $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.pdf', [$invoice]))
        ->assertOk();

    expect($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($response->headers->get('content-disposition'))->toContain('.pdf')
        ->and($response->getContent())->toStartWith('%PDF');

    // Test with Arabic locale
    $responseAr = $this->actingAs($this->owner, 'tenant')
        ->get(route('admin.invoices.pdf', ['invoice' => $invoice, 'locale' => 'ar']))
        ->assertOk();

    expect($responseAr->headers->get('content-type'))->toBe('application/pdf')
        ->and($responseAr->headers->get('content-disposition'))->toContain('.pdf')
        ->and($responseAr->getContent())->toStartWith('%PDF');

    // Test with Cashier user
    $cashier = StaffUser::query()->where('email', 'cashier@fancy-coffee.test')->firstOrFail();
    $responseCashier = $this->actingAs($cashier, 'tenant')
        ->get(route('admin.invoices.pdf', ['invoice' => $invoice]))
        ->assertOk();

    expect($responseCashier->headers->get('content-type'))->toBe('application/pdf')
        ->and($responseCashier->headers->get('content-disposition'))->toContain('.pdf')
        ->and($responseCashier->getContent())->toStartWith('%PDF');

    // Receipt page toolbar has explicit pdf download filename
    $receiptHtml = (string) $this->actingAs($cashier, 'tenant')
        ->get(route('admin.pos.receipt', ['order' => $order]))
        ->assertOk()
        ->getContent();

    expect($receiptHtml)
        ->toContain('data-receipt-toolbar-pdf')
        ->toMatch('/download="invoice-[^"]+\.pdf"/');
});

it('normalizes legacy bengali credit reason to clean english in print sheet', function () {
    $invoice = Invoice::query()->first() ?? Invoice::query()->create([
        'branch_id' => $this->branchId,
        'document_number' => 'SIMP-ORIG-0001',
        'document_type' => InvoiceDocumentType::Simplified,
        'status' => InvoiceStatus::Issued,
        'issued_at' => now(),
        'payload' => [
            'lines' => [['name' => 'Latte', 'quantity' => 1, 'unit_price_ex_vat' => 10, 'vat_rate' => 15]],
        ],
    ]);

    $creditNote = Invoice::query()->create([
        'branch_id' => $invoice->branch_id,
        'document_number' => 'CN-JAD-TEST-0001',
        'document_type' => InvoiceDocumentType::CreditNote,
        'status' => InvoiceStatus::Issued,
        'issued_at' => now(),
        'referenced_invoice_id' => $invoice->id,
        'payload' => [
            'referenced_invoice_number' => $invoice->document_number,
            'refund_reason' => "ইনভয়েস {$invoice->document_number} এর বিক্রয় ফেরত",
            'lines' => [
                ['name' => 'Item', 'quantity' => 1, 'unit_price_ex_vat' => 10, 'vat_rate' => 15],
            ],
        ],
    ]);

    $sheet = InvoicePrintSheet::forInvoice($creditNote, null, BusinessSetting::singleton());
    expect($sheet['credit_details']['reason'])->toBe("Sales return for invoice {$invoice->document_number}");
});

it('shapes arabic text for dompdf and strips web font overrides', function () {
    $shaped = \App\Support\Invoicing\ArabicPdfShaper::shapeText('فاتورة ضريبية مبسطة');
    expect($shaped)->toMatch('/[\x{FE80}-\x{FEFC}]/u');

    $wrapped = \App\Support\Invoicing\DocumentPdfRenderer::wrapHtml(
        '<style>.invoice-print-ar { font-family: "Tajawal", sans-serif; }</style><div class="invoice-print-ar">الإجمالي</div>'
    );
    expect($wrapped)
        ->not->toContain('Tajawal')
        ->not->toContain('<?xml')
        ->toContain('DejaVu Sans');
    expect(html_entity_decode($wrapped, ENT_QUOTES | ENT_HTML5, 'UTF-8'))
        ->toMatch('/[\x{FE80}-\x{FEFC}]/u');
});

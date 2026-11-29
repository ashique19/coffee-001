<?php

namespace App\Services;

use App\Business\BusinessContext;
use App\Enums\InvoiceDocumentType;
use App\Enums\PosOrderStatus;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Support\Invoicing\StandardBuyerPayload;
use Illuminate\Support\Str;

/**
 * Bridges POS settlement to signed tax invoices and credit-note refunds.
 */
class PosInvoiceService
{
    public function __construct(
        private readonly InvoiceIssueService $invoiceIssueService,
    ) {}

    public function issueInvoiceForOrder(PosOrder $order): Invoice
    {
        $business = BusinessContext::get() ?? BusinessSetting::singleton();

        return $business->defaultInvoiceDocumentType() === InvoiceDocumentType::Standard
            ? $this->issueStandardInvoiceForOrder($order)
            : $this->issueSimplifiedInvoiceForOrder($order);
    }

    public function issueSimplifiedInvoiceForOrder(PosOrder $order): Invoice
    {
        if ($order->status !== PosOrderStatus::Paid && $order->status !== PosOrderStatus::Unpaid) {
            throw new \InvalidArgumentException('Only paid or unpaid submitted orders can be invoiced.');
        }

        if ($order->invoice_id !== null) {
            return $order->invoice()->firstOrFail();
        }

        $branch = $order->branch ?? Branch::query()->findOrFail($order->branch_id);

        $lineItems = $this->mapLineItems($order);

        $documentNumber = 'POS-'.$order->order_number;

        $draft = $this->invoiceIssueService->issueDraft(
            branch: $branch,
            documentNumber: $documentNumber,
            type: InvoiceDocumentType::Simplified,
            lineItems: $lineItems,
        );

        $draft->forceFill([
            'source_type' => PosOrder::class,
            'source_id' => $order->id,
            'payload' => array_merge($draft->payload ?? [], [
                'pos_order_id' => $order->id,
                'discount_ex_vat' => (float) $order->discount_ex_vat,
                'loyalty_discount_ex_vat' => (float) $order->loyalty_discount_ex_vat,
                'loyalty_points_redeemed' => $order->loyalty_points_redeemed,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->status === PosOrderStatus::Paid ? 'paid' : 'unpaid',
            ]),
        ])->save();

        $issued = $this->invoiceIssueService->issue($draft)->invoice;

        $order->forceFill(['invoice_id' => $issued->id])->save();

        return $issued;
    }

    public function issueStandardInvoiceForOrder(PosOrder $order): Invoice
    {
        if ($order->status !== PosOrderStatus::Paid && $order->status !== PosOrderStatus::Unpaid) {
            throw new \InvalidArgumentException('Only paid or unpaid submitted orders can be invoiced.');
        }

        if ($order->invoice_id !== null) {
            return $order->invoice()->firstOrFail();
        }

        $branch = $order->branch ?? Branch::query()->findOrFail($order->branch_id);
        $lineItems = $this->mapLineItems($order);
        $documentNumber = 'POS-'.$order->order_number;
        $order->loadMissing('customer');
        $buyer = StandardBuyerPayload::fromCustomer($order->customer);

        $draft = $this->invoiceIssueService->issueDraft(
            branch: $branch,
            documentNumber: $documentNumber,
            type: InvoiceDocumentType::Standard,
            lineItems: $lineItems,
        );

        $draft->forceFill([
            'source_type' => PosOrder::class,
            'source_id' => $order->id,
            'payload' => array_merge($draft->payload ?? [], [
                'pos_order_id' => $order->id,
                'discount_ex_vat' => (float) $order->discount_ex_vat,
                'loyalty_discount_ex_vat' => (float) $order->loyalty_discount_ex_vat,
                'loyalty_points_redeemed' => $order->loyalty_points_redeemed,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->status === PosOrderStatus::Paid ? 'paid' : 'unpaid',
                ...$buyer,
            ]),
        ])->save();

        $issued = $this->invoiceIssueService->issue($draft)->invoice;

        $order->forceFill(['invoice_id' => $issued->id])->save();

        return $issued;
    }

    public function issueRefundCreditNote(PosOrder $order, ?string $refundReason = null): Invoice
    {
        if ($order->invoice_id === null) {
            throw new \InvalidArgumentException('Order has no issued invoice to credit.');
        }

        if ($order->refund_credit_note_id !== null) {
            return $order->refundCreditNote()->firstOrFail();
        }

        $original = $order->invoice()->firstOrFail();
        $branch = $order->branch ?? Branch::query()->findOrFail($order->branch_id);
        $lineItems = $this->mapLineItems($order);

        $credit = $this->invoiceIssueService->issueDraft(
            branch: $branch,
            documentNumber: 'CN-'.$order->order_number.'-'.Str::upper(Str::random(4)),
            type: InvoiceDocumentType::CreditNote,
            lineItems: $lineItems,
            referencedInvoice: $original,
        );

        $credit->forceFill([
            'source_type' => PosOrder::class,
            'source_id' => $order->id,
            'payload' => array_merge($credit->payload ?? [], array_filter([
                'refund_reason' => $refundReason !== null ? trim($refundReason) : null,
            ])),
        ])->save();

        $issued = $this->invoiceIssueService->issue($credit)->invoice;

        $order->forceFill([
            'status' => PosOrderStatus::Refunded,
            'refund_credit_note_id' => $issued->id,
        ])->save();

        return $issued;
    }

    /**
     * @return list<array{name: string, quantity: float, unit_price_ex_vat: float, vat_rate: float, discount_ex_vat?: float}>
     */
    private function mapLineItems(PosOrder $order): array
    {
        $items = [];
        foreach ($order->line_items as $line) {
            $items[] = array_filter([
                'name' => self::lineNameWithModifiers($line),
                'name_ar' => filled($line['name_ar'] ?? null) ? (string) $line['name_ar'] : null,
                'quantity' => (float) ($line['quantity'] ?? 1),
                'unit_price_ex_vat' => (float) ($line['unit_price_ex_vat'] ?? 0),
                'vat_rate' => (float) ($line['vat_rate'] ?? 15),
                'discount_ex_vat' => (float) ($line['discount_ex_vat'] ?? 0),
                'item_type' => (string) ($line['item_type'] ?? 'item'),
                'product_id' => isset($line['product_id']) ? (int) $line['product_id'] : null,
                'modifier_ids' => isset($line['modifier_ids']) && is_array($line['modifier_ids']) ? $line['modifier_ids'] : null,
                'modifier_names' => self::modifierNames($line) ?: null,
            ], static fn ($v) => $v !== null);
        }

        $orderDiscount = (float) $order->promo_discount_ex_vat + (float) $order->loyalty_discount_ex_vat;
        if ($items !== [] && $orderDiscount > 0) {
            $items[0]['discount_ex_vat'] += $orderDiscount;
        }

        if ($items === [] && (float) $order->subtotal_ex_vat > 0) {
            $loyaltyDiscount = (float) $order->loyalty_discount_ex_vat + (float) $order->discount_ex_vat;
            $items[] = [
                'name' => 'POS sale',
                'quantity' => 1,
                'unit_price_ex_vat' => (float) $order->subtotal_ex_vat,
                'vat_rate' => 15,
                'discount_ex_vat' => $loyaltyDiscount,
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private static function lineNameWithModifiers(array $line): string
    {
        $name = trim((string) ($line['name'] ?? 'Item'));
        if ($name === '') {
            $name = 'Item';
        }

        $modifiers = self::modifierNames($line);
        if ($modifiers === []) {
            return $name;
        }

        return $name.' ('.implode(', ', $modifiers).')';
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<string>
     */
    private static function modifierNames(array $line): array
    {
        $names = $line['modifier_names'] ?? [];
        if (! is_array($names)) {
            return [];
        }

        $out = [];
        foreach ($names as $name) {
            $trimmed = trim((string) $name);
            if ($trimmed !== '') {
                $out[] = $trimmed;
            }
        }

        return array_values($out);
    }
}

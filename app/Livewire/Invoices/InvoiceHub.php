<?php

namespace App\Livewire\Invoices;

use App\Business\BusinessContext;
use App\Enums\InvoiceDocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\PosOrderStatus;
use App\Exceptions\InvoiceSigningException;
use App\Livewire\Concerns\DispatchesToasts;
use App\Livewire\Concerns\ResolvesBusinessContext;
use App\Livewire\Concerns\ValidatesFieldsLive;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Services\Invoicing\InvoiceCorrectedDocumentService;
use App\Services\Invoicing\InvoiceZatcaResubmitService;
use App\Services\Loyalty\LoyaltyService;
use App\Support\Invoicing\InvoiceSubmissionStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\PermissionRegistrar;

#[Layout('layouts.pos')]
class InvoiceHub extends Component
{
    use AuthorizesRequests;
    use DispatchesToasts;
    use ResolvesBusinessContext;
    use ValidatesFieldsLive;
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $typeFilter = 'all';

    #[Url]
    public string $signingFilter = 'all';

    public ?int $payingInvoiceId = null;

    public string $payMethod = 'cash';

    public string $payNote = '';

    public ?int $cancellingInvoiceId = null;

    public string $cancelNote = '';

    public function mount(): void
    {
        $this->resolveBusiness();
        BusinessContext::set($this->tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSigningFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.invoices.invoice-hub', [
            'invoices' => $this->invoicePage(),
        ]);
    }

    private function invoicePage(): LengthAwarePaginator
    {
        $query = Invoice::query()
            ->with(['referencedInvoice'])
            ->whereIn('status', ['issued', 'voided'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id');

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('document_number', 'like', $like)
                    ->orWhere('official_number', 'like', $like)
                    ->orWhere('invoice_hash', 'like', $like);
            });
        }

        if ($this->typeFilter !== 'all') {
            $query->where('document_type', $this->typeFilter);
        }

        return $query->paginate(15);
    }

    /**
     * @return array<string, mixed>
     */
    protected function liveValidationRules(): array
    {
        return [];
    }

    public function submissionStatus(Invoice $invoice): array
    {
        return InvoiceSubmissionStatus::forInvoice($invoice);
    }

    public function resubmit(int $invoiceId): void
    {
        $this->authorize('invoices.issue');
        $invoice = Invoice::query()->findOrFail($invoiceId);

        try {
            $result = app(InvoiceZatcaResubmitService::class)->resubmit($invoice);
        } catch (InvoiceSigningException $e) {
            $this->toastError($e->getMessage());

            return;
        }

        $fresh = $result->invoice;
        $number = $fresh->displayNumber();
        if ($fresh->isSubmissionAccepted()) {
            $this->toastSuccess(__('invoices.resubmit_accepted', ['number' => $number]));
        } elseif ($fresh->isSubmissionRetry()) {
            $this->toastInfo(__('invoices.issue_sending', ['number' => $number]));
        } elseif ($fresh->isSubmissionRejected()) {
            $this->toastError(__('invoices.issue_rejected', [
                'number' => $number,
                'reason' => $result->signingFailureMessage ?: __('invoices.signing.rejected_detail'),
            ]));
        }
    }

    public function issueCreditNote(int $invoiceId): void
    {
        $this->authorize('invoices.issue');
        $invoice = Invoice::query()->findOrFail($invoiceId);

        try {
            $result = app(InvoiceCorrectedDocumentService::class)->issueSalesReturnCreditNote($invoice);
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());

            return;
        }

        if (! $result->signingSucceeded && $result->signingFailureMessage !== null) {
            $this->toastError(__('invoices.issue_rejected', [
                'number' => $result->invoice->displayNumber(),
                'reason' => $result->signingFailureMessage ?: __('invoices.signing.rejected_detail'),
            ]));

            return;
        }

        $this->toastSuccess(__('invoices.credit_note_issued', [
            'number' => $result->invoice->displayNumber(),
        ]));
    }

    public function issueCorrectiveCreditNote(int $invoiceId): void
    {
        $this->authorize('invoices.issue');
        $invoice = Invoice::query()->findOrFail($invoiceId);

        try {
            $result = app(InvoiceCorrectedDocumentService::class)->issueCreditNote($invoice);
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());

            return;
        }

        $this->toastForCorrection($result->invoice, $result->signingFailureMessage, credit: true);
    }

    public function issueCorrectedInvoice(int $invoiceId): void
    {
        $this->authorize('invoices.issue');
        $invoice = Invoice::query()->findOrFail($invoiceId);

        try {
            $result = app(InvoiceCorrectedDocumentService::class)->issueCorrectedInvoice($invoice);
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());

            return;
        }

        $this->toastForCorrection($result->invoice, $result->signingFailureMessage, credit: false);
    }

    private function toastForCorrection(Invoice $issued, ?string $reason, bool $credit): void
    {
        $number = $issued->displayNumber();
        $key = $credit ? 'invoices.correction.credit_issued' : 'invoices.correction.invoice_issued';
        if ($issued->isSubmissionRetry()) {
            $this->toastInfo(__('invoices.issue_sending', ['number' => $number]));
        } elseif ($issued->isSubmissionRejected()) {
            $this->toastError(__('invoices.issue_rejected', [
                'number' => $number,
                'reason' => $reason ?: __('invoices.signing.rejected_detail'),
            ]));
        } else {
            $this->toastSuccess(__($key, ['number' => $number]));
        }
    }

    public function orderFor(Invoice $invoice): ?PosOrder
    {
        if ($invoice->source_type !== PosOrder::class || $invoice->source_id === null) {
            return null;
        }

        return PosOrder::query()->find($invoice->source_id);
    }

    public function openPayModal(int $invoiceId, string $method = 'cash'): void
    {
        $this->authorize('invoices.issue');
        $this->payingInvoiceId = $invoiceId;
        $this->payMethod = in_array($method, ['cash', 'card', 'mada', 'other'], true) ? $method : 'cash';
        $this->payNote = '';
    }

    public function closePayModal(): void
    {
        $this->payingInvoiceId = null;
        $this->payNote = '';
    }

    public function confirmPay(): void
    {
        $this->authorize('invoices.issue');
        if ($this->payingInvoiceId === null) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($this->payingInvoiceId);
        $method = in_array($this->payMethod, ['cash', 'card', 'mada', 'other'], true) ? $this->payMethod : 'cash';

        Invoice::withoutIssuedImmutability(function () use ($invoice, $method) {
            $payload = is_array($invoice->payload) ? $invoice->payload : [];
            $payload['payment_status'] = 'paid';
            $payload['payment_method'] = $method;
            $payload['paid_at'] = now()->toIso8601String();
            if (trim($this->payNote) !== '') {
                $payload['payment_note'] = trim($this->payNote);
            }
            $invoice->forceFill(['payload' => $payload])->save();
        });

        if ($invoice->source_type === PosOrder::class && $invoice->source_id !== null) {
            $order = PosOrder::query()->find($invoice->source_id);
            if ($order) {
                $order->forceFill([
                    'status' => PosOrderStatus::Paid,
                    'payment_method' => $method,
                    'paid_at' => now(),
                ])->save();
                app(LoyaltyService::class)->earnForPaidOrder($order->fresh());
            }
        }

        $invoice->auditLogs()->create([
            'event' => 'invoice.paid',
            'context' => [
                'method' => $method,
                'note' => $this->payNote,
                'user_id' => auth('tenant')->id(),
            ],
        ]);

        $this->toastSuccess(__('invoices.pay_success', ['number' => $invoice->displayNumber()]));
        $this->closePayModal();
    }

    public function openCancelModal(int $invoiceId): void
    {
        $this->authorize('invoices.issue');
        $this->cancellingInvoiceId = $invoiceId;
        $this->cancelNote = '';
    }

    public function closeCancelModal(): void
    {
        $this->cancellingInvoiceId = null;
        $this->cancelNote = '';
    }

    public function confirmCancel(): void
    {
        $this->authorize('invoices.issue');
        if ($this->cancellingInvoiceId === null) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($this->cancellingInvoiceId);
        $creditNote = null;

        if ($invoice->isReportedToZatca() && $invoice->document_type !== InvoiceDocumentType::CreditNote) {
            $docLocale = app()->getLocale() === 'ar' ? 'ar' : 'en';
            $reason = trim($this->cancelNote) !== ''
                ? trim($this->cancelNote)
                : __('invoices.cancellation_credit_note_reason', ['number' => $invoice->officialOrDocumentNumber()], $docLocale);

            try {
                $result = app(InvoiceCorrectedDocumentService::class)->issueSalesReturnCreditNote($invoice, $reason);
                $creditNote = $result->invoice;
            } catch (\Throwable $e) {
                $this->toastError($e->getMessage());

                return;
            }

            if (! $result->signingSucceeded && $result->signingFailureMessage !== null) {
                $this->toastError(__('invoices.issue_rejected', [
                    'number' => $result->invoice->displayNumber(),
                    'reason' => $result->signingFailureMessage ?: __('invoices.signing.rejected_detail'),
                ]));

                return;
            }
        }

        Invoice::withoutIssuedImmutability(function () use ($invoice, $creditNote) {
            $payload = is_array($invoice->payload) ? $invoice->payload : [];
            $payload['status'] = 'cancelled';
            $payload['cancelled_at'] = now()->toIso8601String();
            if (trim($this->cancelNote) !== '') {
                $payload['cancellation_note'] = trim($this->cancelNote);
            }
            if ($creditNote !== null) {
                $payload['cancellation_credit_note_id'] = $creditNote->id;
                $payload['cancellation_credit_note_number'] = $creditNote->displayNumber();
            }
            $invoice->forceFill([
                'status' => InvoiceStatus::Voided,
                'payload' => $payload,
            ])->save();
        });

        if ($invoice->source_type === PosOrder::class && $invoice->source_id !== null) {
            $order = PosOrder::query()->find($invoice->source_id);
            if ($order) {
                $order->forceFill([
                    'status' => PosOrderStatus::Cancelled,
                    'cancelled_at' => now(),
                ])->save();
            }
        }

        $invoice->auditLogs()->create([
            'event' => 'invoice.cancelled',
            'context' => [
                'note' => $this->cancelNote,
                'credit_note_id' => $creditNote?->id,
                'credit_note_number' => $creditNote?->displayNumber(),
                'user_id' => auth('tenant')->id(),
            ],
        ]);

        if ($creditNote !== null) {
            $this->toastSuccess(__('invoices.cancel_success_with_credit', [
                'number' => $invoice->displayNumber(),
                'credit_note' => $creditNote->displayNumber(),
            ]));
        } else {
            $this->toastSuccess(__('invoices.cancel_success', ['number' => $invoice->displayNumber()]));
        }

        $this->closeCancelModal();
    }
}

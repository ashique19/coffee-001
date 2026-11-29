<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Support\EnabledLocales;
use App\Support\Invoicing\DocumentPdfRenderer;
use App\Support\Invoicing\InvoiceCashReceiptView;
use App\Support\Invoicing\InvoicePrintSheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoicePdfController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice): Response|RedirectResponse
    {
        $order = null;
        if ($invoice->source_type === PosOrder::class && $invoice->source_id !== null) {
            $order = PosOrder::query()->with(['branch', 'cashier', 'customer'])->find($invoice->source_id);
        }

        $locale = EnabledLocales::resolve($request->query('locale', app()->getLocale()));
        app()->setLocale(in_array($locale, ['en', 'ar'], true) ? $locale : 'en');

        $invoice->loadMissing(['branch', 'referencedInvoice']);
        $t = InvoicePrintSheet::forInvoice($invoice, $order, BusinessSetting::singleton());
        $cash = InvoiceCashReceiptView::fromPrintData($t, $order);

        $sheetHtml = view('admin.invoices.partials.cash-receipt-sheet', [
            't' => $t,
            'cash' => $cash,
        ])->render();

        $docNum = $invoice->document_number ?: $invoice->displayNumber();

        try {
            return DocumentPdfRenderer::download($sheetHtml, 'invoice-'.$docNum.'.pdf', [
                'invoice_id' => $invoice->id,
                'document_number' => $docNum,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('invoice_pdf_download_failed', [
                'invoice_id' => $invoice->id,
                'document_number' => $docNum,
                'message' => $e->getMessage(),
                'exception' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $msg = __('invoices.pdf_render_failed');
            if (config('app.debug')) {
                $msg .= ' ('.$e->getMessage().')';
            }

            return redirect()
                ->back()
                ->with('error', $msg);
        }
    }
}

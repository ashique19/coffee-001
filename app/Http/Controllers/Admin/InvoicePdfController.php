<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\PosOrder;
use App\Support\EnabledLocales;
use App\Support\Invoicing\InvoiceCashReceiptView;
use App\Support\Invoicing\InvoicePrintSheet;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class InvoicePdfController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice): Response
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

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            .'body { font-family: DejaVu Sans, sans-serif; font-size: 11px; margin: 0; padding: 12px; color: #1e293b; line-height: 1.4; }'
            .'table { width: 100%; border-collapse: collapse; margin-top: 6px; }'
            .'th, td { padding: 3px 2px; text-align: left; }'
            .'.text-end { text-align: right !important; }'
            .'.text-center { text-align: center !important; }'
            .'.invoice-cash80__qr { text-align: center; margin: 10px 0; }'
            .'.invoice-cash80__qr img { max-width: 140px; }'
            .'.invoice-cash80__row { clear: both; overflow: hidden; margin-bottom: 4px; }'
            .'.invoice-cash80__label { float: left; }'
            .'.invoice-cash80__value { float: right; }'
            .'.invoice-cash80__discount-row { color: #b91c1c; font-weight: bold; }'
            .'.invoice-cash80__rule { border-top: 1px dashed #cbd5e1; margin: 8px 0; clear: both; }'
            .'.invoice-cash80__header { text-align: center; margin-bottom: 8px; }'
            .'.invoice-cash80__brand-en { font-size: 14px; font-weight: bold; }'
            .'.invoice-cash80__brand-ar { font-size: 13px; font-weight: bold; }'
            .'.invoice-cash80__footer { text-align: center; font-size: 10px; margin-top: 8px; color: #64748b; }'
            .'</style></head><body>'
            .$sheetHtml
            .'</body></html>';

        $options = new Options;
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper([0, 0, 226.77, 841.89], 'portrait');
        $dompdf->loadHtml($wrapped, 'UTF-8');
        $dompdf->render();

        $docNum = $invoice->document_number ?: $invoice->displayNumber();
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $docNum) ?: 'invoice';
        $filename = 'invoice-'.$safe.'.pdf';
        $output = $dompdf->output();

        $disposition = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $filename,
            $safe.'.pdf'
        );

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
            'Content-Length' => strlen($output),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

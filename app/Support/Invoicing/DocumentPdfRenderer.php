<?php

namespace App\Support\Invoicing;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

final class DocumentPdfRenderer
{
    /**
     * @param  array<string, mixed>  $context
     * @param  string|array{0: float, 1: float, 2: float, 3: float}  $paper
     */
    public static function download(
        string $html,
        string $filename,
        array $context = [],
        string|array $paper = [0, 0, 226.77, 841.89],
    ): Response {
        $binary = self::render($html, $context, $paper);
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?: 'document.pdf';
        if (! str_ends_with(strtolower($safe), '.pdf')) {
            $safe .= '.pdf';
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$safe.'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  string|array{0: float, 1: float, 2: float, 3: float}  $paper
     */
    public static function render(
        string $html,
        array $context = [],
        string|array $paper = [0, 0, 226.77, 841.89],
    ): string {
        $wrapped = self::wrapHtml($html);

        try {
            return self::renderWithDompdf($wrapped, $paper);
        } catch (\Throwable $dompdfError) {
            Log::error('document_pdf_render_failed', array_merge($context, [
                'dompdf_message' => $dompdfError->getMessage(),
                'exception' => $dompdfError::class,
            ]));

            throw $dompdfError;
        }
    }

    public static function wrapHtml(string $html): string
    {
        $body = self::stripExternalDocumentAssets(
            ArabicPdfShaper::shapeHtml(
                self::inlineSarSymbolsForPdf($html)
            )
        );

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            .self::receiptPdfCss()
            .'</style></head><body>'
            .$body
            .'</body></html>';

        return self::localizeAssetUrls($wrapped);
    }

    /**
     * @param  string|array{0: float, 1: float, 2: float, 3: float}  $paper
     */
    private static function renderWithDompdf(string $wrapped, string|array $paper): string
    {
        DocumentPdfFonts::assertReady();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', DocumentPdfFonts::FAMILY_LATIN);
        $options->setChroot(array_values(array_unique([
            base_path(),
            DocumentPdfFonts::storageDir(),
            sys_get_temp_dir(),
        ])));
        DocumentPdfFonts::applyTo($options);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper($paper, 'portrait');
        $dompdf->loadHtml($wrapped, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    private static function receiptPdfCss(): string
    {
        return '@page { margin: 4mm; }'
            .'html, body, .invoice-print-root, .invoice-print-root * { font-family: "DejaVu Sans", dejavusans, sans-serif !important; box-sizing: border-box; }'
            .'body { font-size: 8.5px; margin: 0; padding: 4px; color: #1e293b; line-height: 1.35; }'
            .'.invoice-print-toolbar, .no-print { display: none !important; }'
            .'.invoice-cash80__seller { text-align: center; margin-bottom: 6px; }'
            .'.invoice-cash80__seller-name { font-size: 11px; font-weight: bold; line-height: 1.3; }'
            .'.invoice-cash80__seller-name--ar { font-size: 10px; font-weight: bold; margin-top: 1px; }'
            .'.invoice-cash80__seller-address, .invoice-cash80__seller-ar { font-size: 7.5px; color: #475569; margin-top: 2px; line-height: 1.3; }'
            .'.invoice-cash80__seller-ids { margin-top: 4px; }'
            .'.invoice-cash80__qr { text-align: center; margin: 6px 0; }'
            .'.invoice-cash80__qr img { width: 105px; height: 105px; }'
            .'.invoice-cash80__title { text-align: center; margin: 4px 0; }'
            .'.invoice-cash80__title-en { display: block; font-size: 10.5px; font-weight: bold; letter-spacing: 0.3px; }'
            .'.invoice-cash80__title-ar { display: block; font-size: 9.5px; font-weight: bold; margin-top: 2px; }'
            .'.invoice-cash80__rule { border-top: 1px dashed #94a3b8; margin: 5px 0; height: 0; clear: both; }'
            .'.invoice-cash80__row { display: table; width: 100%; table-layout: fixed; margin-bottom: 2px; font-size: 8px; }'
            .'.invoice-cash80__row > span { display: table-cell; vertical-align: top; word-wrap: break-word; }'
            .'.invoice-cash80__label { width: 32%; text-align: left; color: #475569; }'
            .'.invoice-cash80__value { width: 38%; text-align: center; font-weight: normal; padding: 0 2px; }'
            .'.invoice-cash80__label-ar { width: 30%; text-align: right; color: #475569; }'
            .'.invoice-cash80__row--stack { display: block; width: 100%; margin-bottom: 3px; }'
            .'.invoice-cash80__row--stack .invoice-cash80__label { display: inline-block; width: 49%; text-align: left; }'
            .'.invoice-cash80__row--stack .invoice-cash80__label-ar { display: inline-block; width: 49%; text-align: right; }'
            .'.invoice-cash80__row--stack .invoice-cash80__value { display: block; width: 100%; text-align: center; font-weight: bold; margin-top: 1px; font-size: 8.5px; }'
            .'.invoice-cash80__item { margin-bottom: 4px; }'
            .'.invoice-cash80__item-name { font-weight: bold; font-size: 8.5px; text-align: left; }'
            .'.invoice-cash80__item-name--ar { font-weight: normal; font-size: 8px; text-align: right; color: #334155; }'
            .'.invoice-cash80__item-mods { font-size: 7.5px; color: #64748b; }'
            .'.invoice-cash80__item-row { display: table; width: 100%; margin-top: 1px; font-size: 8px; }'
            .'.invoice-cash80__qty { display: table-cell; text-align: left; color: #334155; }'
            .'.invoice-cash80__item-amt { display: table-cell; text-align: right; font-weight: bold; }'
            .'.invoice-cash80__discount-row, .invoice-cash80__discount-row > span { color: #b91c1c !important; font-weight: bold; }'
            .'.invoice-cash80__grand { display: table; width: 100%; margin: 4px 0; font-size: 10px; font-weight: bold; }'
            .'.invoice-cash80__grand-label { display: table-cell; text-align: left; }'
            .'.invoice-cash80__grand-amt { display: table-cell; text-align: right; }'
            .'.invoice-cash80__vat-heading { display: table; width: 100%; font-size: 8px; font-weight: bold; margin-bottom: 3px; }'
            .'.invoice-cash80__vat-heading > span:first-child { display: table-cell; text-align: left; }'
            .'.invoice-cash80__vat-heading > span:last-child { display: table-cell; text-align: right; }'
            .'.invoice-cash80__vat-head { display: table; width: 100%; table-layout: fixed; font-size: 7.5px; font-weight: bold; color: #475569; margin-bottom: 2px; }'
            .'.invoice-cash80__vat-row { display: table; width: 100%; table-layout: fixed; font-size: 8px; }'
            .'.invoice-cash80__vat-head > span, .invoice-cash80__vat-row > span { display: table-cell; width: 28%; text-align: right; }'
            .'.invoice-cash80__vat-head > span:first-child, .invoice-cash80__vat-row > span:first-child { width: 16%; text-align: left; }'
            .'.invoice-cash80__credit-details { margin-top: 2px; }'
            .'.invoice-cash80__footer { text-align: center; font-size: 7.5px; margin-top: 6px; color: #475569; line-height: 1.35; }'
            .'.invoice-cash80__thanks { margin-top: 2px; font-weight: bold; color: #1e293b; }';
    }

    private static function inlineSarSymbolsForPdf(string $html): string
    {
        return (string) preg_replace(
            '/<svg[^>]*class="[^"]*invoice-sar-symbol__svg[^"]*"[^>]*>.*?<\/svg>/s',
            '',
            $html
        );
    }

    /**
     * Dompdf must not fetch remote stylesheets or scripts (layout drift, network dependency).
     */
    private static function stripExternalDocumentAssets(string $html): string
    {
        $html = (string) preg_replace('/<link\b[^>]*\brel\s*=\s*["\']?stylesheet["\']?[^>]*>/i', '', $html);
        $html = (string) preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html);
        $html = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = (string) preg_replace('/<script\b[^>]*\/>/i', '', $html);
        $html = (string) preg_replace('/<canvas\b[^>]*>.*?<\/canvas>/is', '', $html);
        $html = (string) preg_replace('/<svg\b[^>]*id="receipt-barcode"[^>]*>.*?<\/svg>/is', '', $html);

        return $html;
    }

    private static function localizeAssetUrls(string $html): string
    {
        return (string) preg_replace_callback(
            '/src="(https?:\/\/[^"]+)"/',
            function (array $match): string {
                $path = parse_url($match[1], PHP_URL_PATH);
                if (! is_string($path) || $path === '') {
                    return $match[0];
                }
                $full = public_path(ltrim($path, '/'));
                if (! is_file($full)) {
                    return $match[0];
                }

                return 'src="file://'.$full.'"';
            },
            $html
        );
    }
}

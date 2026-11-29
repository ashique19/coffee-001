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
            self::inlineSarSymbolsForPdf($html)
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
        return 'body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; margin: 0; padding: 12px; color: #1e293b; line-height: 1.4; }'
            .'table { width: 100%; border-collapse: collapse; margin-top: 6px; }'
            .'th, td { padding: 3px 2px; text-align: left; }'
            .'.text-end { text-align: right !important; }'
            .'.text-center { text-align: center !important; }'
            .'.invoice-print-toolbar, .no-print { display: none !important; }'
            .'.invoice-cash80__qr { text-align: center; margin: 10px 0; }'
            .'.invoice-cash80__qr img { max-width: 140px; height: auto; }'
            .'.invoice-cash80__row { clear: both; overflow: hidden; margin-bottom: 4px; }'
            .'.invoice-cash80__label { float: left; }'
            .'.invoice-cash80__value { float: right; }'
            .'.invoice-cash80__discount-row { color: #b91c1c; font-weight: bold; }'
            .'.invoice-cash80__rule { border-top: 1px dashed #cbd5e1; margin: 8px 0; clear: both; }'
            .'.invoice-cash80__header, .invoice-cash80__seller { text-align: center; margin-bottom: 8px; }'
            .'.invoice-cash80__brand-en, .invoice-cash80__seller-name { font-size: 13px; font-weight: bold; }'
            .'.invoice-cash80__brand-ar { font-size: 12px; font-weight: bold; }'
            .'.invoice-cash80__footer { text-align: center; font-size: 10px; margin-top: 8px; color: #64748b; }';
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

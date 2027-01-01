<?php

namespace App\Support\Invoicing;

use App\Enums\InvoiceDocumentType;
use App\Models\BusinessSetting;

final class DocumentPrintTitles
{
    /**
     * @return array{en: string, ar: string}
     */
    public static function forContext(array $t): array
    {
        $simplified = (bool) ($t['is_simplified'] ?? false);
        $noteUsesSimplified = (bool) ($t['note_uses_simplified'] ?? false);
        $zatcaEnabled = array_key_exists('zatca_enabled', $t)
            ? (bool) $t['zatca_enabled']
            : BusinessSetting::singleton()->invoicingIntegrationEnabled();

        $docType = (string) ($t['invoice_document_type'] ?? '');
        if ($docType === '') {
            $docType = $simplified
                ? InvoiceDocumentType::Simplified->value
                : InvoiceDocumentType::Standard->value;
        }

        if (! $zatcaEnabled) {
            return match ($docType) {
                InvoiceDocumentType::Simplified->value => [
                    'en' => 'Simplified Invoice',
                    'ar' => 'فاتورة مبسطة',
                ],
                InvoiceDocumentType::Standard->value => [
                    'en' => 'Standard Invoice',
                    'ar' => 'فاتورة قياسية',
                ],
                InvoiceDocumentType::CreditNote->value => $noteUsesSimplified
                    ? [
                        'en' => 'Simplified Credit Note',
                        'ar' => 'إشعار دائن مبسط',
                    ]
                    : [
                        'en' => 'Credit Note',
                        'ar' => 'إشعار دائن',
                    ],
                InvoiceDocumentType::DebitNote->value => $noteUsesSimplified
                    ? [
                        'en' => 'Simplified Debit Note',
                        'ar' => 'إشعار مدين مبسط',
                    ]
                    : [
                        'en' => 'Debit Note',
                        'ar' => 'إشعار مدين',
                    ],
                default => $simplified
                    ? [
                        'en' => 'Simplified Invoice',
                        'ar' => 'فاتورة مبسطة',
                    ]
                    : [
                        'en' => 'Standard Invoice',
                        'ar' => 'فاتورة قياسية',
                    ],
            };
        }

        return match ($docType) {
            InvoiceDocumentType::Simplified->value => [
                'en' => __('pos.receipt_title_simplified_en'),
                'ar' => __('pos.receipt_title_simplified_ar'),
            ],
            InvoiceDocumentType::Standard->value => [
                'en' => __('pos.receipt_title_standard_en'),
                'ar' => __('pos.receipt_title_standard_ar'),
            ],
            InvoiceDocumentType::CreditNote->value => $noteUsesSimplified
                ? [
                    'en' => __('pos.receipt_title_simplified_credit_en'),
                    'ar' => __('pos.receipt_title_simplified_credit_ar'),
                ]
                : [
                    'en' => __('pos.receipt_title_credit_en'),
                    'ar' => __('pos.receipt_title_credit_ar'),
                ],
            InvoiceDocumentType::DebitNote->value => $noteUsesSimplified
                ? [
                    'en' => __('pos.receipt_title_simplified_debit_en'),
                    'ar' => __('pos.receipt_title_simplified_debit_ar'),
                ]
                : [
                    'en' => __('pos.receipt_title_debit_en'),
                    'ar' => __('pos.receipt_title_debit_ar'),
                ],
            default => $simplified
                ? [
                    'en' => __('pos.receipt_title_simplified_en'),
                    'ar' => __('pos.receipt_title_simplified_ar'),
                ]
                : [
                    'en' => __('pos.receipt_title_standard_en'),
                    'ar' => __('pos.receipt_title_standard_ar'),
                ],
        };
    }
}
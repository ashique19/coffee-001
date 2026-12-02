<?php

namespace App\Http\Controllers\Admin;

use App\Business\BusinessContext;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\Invoicing\ZHeart\ZHeartApiException;
use App\Services\Invoicing\ZHeart\ZHeartClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class VatReturnDownloadController extends Controller
{
    public function packPdf(string $periodKey, ZHeartClient $client): Response|RedirectResponse
    {
        BusinessContext::set(BusinessSetting::singleton());

        try {
            $download = $client->downloadVatReturnPackPdf($periodKey);
        } catch (ZHeartApiException $e) {
            return redirect()
                ->route('admin.vat-returns', ['period' => $periodKey])
                ->with('error', $e->getMessage());
        }

        return response($download['body'], 200, [
            'Content-Type' => $download['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$download['filename'].'"',
        ]);
    }

    public function salesRegisterCsv(string $periodKey, ZHeartClient $client): Response|RedirectResponse
    {
        BusinessContext::set(BusinessSetting::singleton());

        try {
            $download = $client->downloadVatReturnSalesRegisterCsv($periodKey);
        } catch (ZHeartApiException $e) {
            return redirect()
                ->route('admin.vat-returns', ['period' => $periodKey])
                ->with('error', $e->getMessage());
        }

        return response($download['body'], 200, [
            'Content-Type' => $download['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$download['filename'].'"',
        ]);
    }
}

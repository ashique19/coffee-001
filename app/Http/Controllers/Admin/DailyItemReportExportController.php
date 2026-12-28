<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Services\Pos\DailyItemProfitReportService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class DailyItemReportExportController extends Controller
{
    public function pdf(Request $request, DailyItemProfitReportService $service): Response
    {
        [$business, $branch, $from, $to, $breakdown] = $this->resolveData($request, $service);

        $html = view('reports.daily-item-breakdown-pdf', [
            'business' => $business,
            'branch' => $branch,
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
            'breakdown' => $breakdown,
            'forExcel' => false,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = sprintf('item-profit-report-%s-to-%s.pdf', $from->toDateString(), $to->toDateString());

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function excel(Request $request, DailyItemProfitReportService $service): Response
    {
        [$business, $branch, $from, $to, $breakdown] = $this->resolveData($request, $service);

        $html = view('reports.daily-item-breakdown-pdf', [
            'business' => $business,
            'branch' => $branch,
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
            'breakdown' => $breakdown,
            'forExcel' => true,
        ])->render();

        $filename = sprintf('item-profit-report-%s-to-%s.xls', $from->toDateString(), $to->toDateString());

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array{BusinessSetting, ?Branch, Carbon, Carbon, array<string, mixed>}
     */
    private function resolveData(Request $request, DailyItemProfitReportService $service): array
    {
        $tz = config('app.timezone');
        $today = Carbon::now($tz);

        $fromStr = (string) $request->query('from', $today->toDateString());
        $toStr = (string) $request->query('to', $today->toDateString());

        $from = Carbon::parse($fromStr, $tz)->startOfDay();
        $to = Carbon::parse($toStr, $tz)->endOfDay();

        $branchId = $request->query('branch');
        $branch = ($branchId !== null && $branchId !== '')
            ? Branch::query()->withoutGlobalScopes()->whereKey((int) $branchId)->first()
            : null;

        $business = BusinessSetting::singleton();
        $breakdown = $service->build($branch, $from, $to);

        return [$business, $branch, $from, $to, $breakdown];
    }
}

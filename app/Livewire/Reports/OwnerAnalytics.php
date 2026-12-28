<?php

namespace App\Livewire\Reports;

use App\Enums\PosOrderStatus;
use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\Ingredient;
use App\Models\PosOrder;
use App\Services\Inventory\IngredientStockService;
use App\Services\Pos\PosAnalyticsService;
use App\Support\AppShellNav;
use App\Support\VatPricing;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\ResolvesBusinessContext;

#[Layout('layouts.pos')]
class OwnerAnalytics extends Component
{
    use ResolvesBusinessContext;

    #[Url(as: 'branch')]
    public ?int $branchId = null;

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    #[Url]
    public string $granularity = 'day';

    #[Url]
    public string $preset = 'today';

    public function mount(): void
    {
        $this->resolveBusiness();

        if ($this->dateFrom === '' || $this->dateTo === '') {
            $this->applyPreset($this->preset);
        }
    }

    public function updatedPreset(string $value): void
    {
        $this->applyPreset($value);
    }

    public function updatedDateFrom(): void
    {
        $this->preset = 'custom';
    }

    public function updatedDateTo(): void
    {
        $this->preset = 'custom';
    }

    public function applyPreset(string $preset): void
    {
        $this->preset = $preset;

        if ($preset === 'custom') {
            return;
        }

        $tz = config('app.timezone');
        $now = Carbon::now($tz);

        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '30d' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            '90d' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };

        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(PosAnalyticsService $analytics): array
    {
        $tz = config('app.timezone');
        $from = Carbon::parse($this->dateFrom, $tz)->startOfDay();
        $to = Carbon::parse($this->dateTo, $tz)->endOfDay();
        $branch = $this->resolveBranch();

        $granularity = in_array($this->granularity, ['day', 'week', 'month'], true)
            ? $this->granularity
            : 'day';

        return $analytics->report($this->tenant, $branch, $from, $to, $granularity);
    }

    private function resolveBranch(): ?Branch
    {
        if ($this->branchId === null) {
            return null;
        }

        return Branch::query()
            ->withoutGlobalScopes()
            ->whereKey($this->branchId)
            ->first();
    }

    public function render(PosAnalyticsService $analytics, \App\Services\Pos\DailyItemProfitReportService $dailyItemReport): View
    {
        $tz = config('app.timezone');
        $from = Carbon::parse($this->dateFrom, $tz)->startOfDay();
        $to = Carbon::parse($this->dateTo, $tz)->endOfDay();

        $report = $this->buildReport($analytics);
        $dailyBreakdown = $dailyItemReport->build($this->resolveBranch(), $from, $to);
        $branches = AppShellNav::branchesForSwitcher($this->tenant);

        $colors = $this->tenant->themeColors();

        return view('livewire.reports.owner-analytics', [
            'report' => $report,
            'dailyBreakdown' => $dailyBreakdown,
            'branches' => $branches,
            'chartTheme' => [
                'primary' => $colors['caramel'] ?? '#C68B59',
                'accent' => $colors['accent'] ?? '#D4A574',
                'espresso' => $colors['espresso'] ?? '#2C1810',
                'latte' => $colors['latte'] ?? '#E8D4C4',
                'mocha' => $colors['mocha'] ?? '#5C3D2E',
            ],
            'isRtl' => config('locales.supported.'.app()->getLocale().'.dir', 'ltr') === 'rtl',
        ]);
    }
}

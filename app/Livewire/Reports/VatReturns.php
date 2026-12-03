<?php

namespace App\Livewire\Reports;

use App\Business\BusinessContext;
use App\Livewire\Concerns\DispatchesToasts;
use App\Livewire\Concerns\ResolvesBusinessContext;
use App\Services\Invoicing\ZHeart\ZHeartApiException;
use App\Services\Invoicing\ZHeart\ZHeartClient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.pos')]
class VatReturns extends Component
{
    use DispatchesToasts;
    use ResolvesBusinessContext;

    #[Url(as: 'period')]
    public string $selectedPeriodKey = '';

    /** @var list<array<string, mixed>> */
    public array $periods = [];

    /** @var array<string, mixed>|null */
    public ?array $periodDetail = null;

    public ?string $errorMessage = null;

    // Manual Purchase Inputs (Box 7, Box 10, Box 11)
    public string $box7Amount = '0.00';

    public string $box7Adjustment = '0.00';

    public string $box7Vat = '0.00';

    public string $box10Amount = '0.00';

    public string $box10Adjustment = '0.00';

    public string $box11Amount = '0.00';

    public string $box11Adjustment = '0.00';

    public string $inputNotes = '';

    public function mount(ZHeartClient $client): void
    {
        $this->resolveBusiness();
        BusinessContext::set($this->tenant);

        $this->loadPeriods($client);
    }

    public function loadPeriods(ZHeartClient $client): void
    {
        $this->errorMessage = null;

        if (! $this->tenant?->invoicingIntegrationEnabled()) {
            $this->errorMessage = 'ZATCA / Z-Heart integration is currently disabled in Business Settings.';
            $this->periods = [];
            $this->periodDetail = null;

            return;
        }

        try {
            $res = $client->listVatReturns();
            $data = $res['data'];
            $items = $data['periods'] ?? $data['items'] ?? (array_is_list($data) ? $data : []);
            $this->periods = is_array($items) ? array_values($items) : [];

            if ($this->selectedPeriodKey === '' && count($this->periods) > 0) {
                $first = $this->periods[0];
                $this->selectedPeriodKey = (string) ($first['period_key'] ?? $first['key'] ?? $first['id'] ?? '');
            }

            if ($this->selectedPeriodKey !== '') {
                $this->loadPeriodDetail($client, $this->selectedPeriodKey);
            }
        } catch (ZHeartApiException $e) {
            $this->errorMessage = $e->getMessage();
            $this->periods = [];
            $this->periodDetail = null;
        }
    }

    public function selectPeriod(string $periodKey, ZHeartClient $client): void
    {
        $this->selectedPeriodKey = $periodKey;
        $this->loadPeriodDetail($client, $periodKey);
    }

    public function loadPeriodDetail(ZHeartClient $client, string $periodKey): void
    {
        $this->errorMessage = null;

        try {
            $res = $client->getVatReturn($periodKey);
            $this->periodDetail = $res['data'];
            $this->hydrateInputsFromDetail($this->periodDetail);
        } catch (ZHeartApiException $e) {
            $this->errorMessage = $e->getMessage();
            $this->periodDetail = null;
        }
    }

    public function saveInputs(ZHeartClient $client): void
    {
        if ($this->selectedPeriodKey === '') {
            return;
        }

        $validated = $this->validate([
            'box7Amount' => ['required', 'numeric', 'min:0'],
            'box7Adjustment' => ['nullable', 'numeric'],
            'box7Vat' => ['required', 'numeric', 'min:0'],
            'box10Amount' => ['required', 'numeric', 'min:0'],
            'box10Adjustment' => ['nullable', 'numeric'],
            'box11Amount' => ['required', 'numeric', 'min:0'],
            'box11Adjustment' => ['nullable', 'numeric'],
            'inputNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = [
            'box_7_amount' => round((float) $validated['box7Amount'], 2),
            'box_7_adjustment' => round((float) ($validated['box7Adjustment'] ?: 0), 2),
            'box_7_vat' => round((float) $validated['box7Vat'], 2),
            'box_10_amount' => round((float) $validated['box10Amount'], 2),
            'box_10_adjustment' => round((float) ($validated['box10Adjustment'] ?: 0), 2),
            'box_11_amount' => round((float) $validated['box11Amount'], 2),
            'box_11_adjustment' => round((float) ($validated['box11Adjustment'] ?: 0), 2),
            'notes' => $validated['inputNotes'] !== '' ? $validated['inputNotes'] : null,
        ];

        $this->errorMessage = null;

        try {
            $res = $client->updateVatReturnInputs($this->selectedPeriodKey, $payload);
            $this->periodDetail = $res['data'];
            $this->hydrateInputsFromDetail($this->periodDetail);
            $this->toastSuccess('VAT Return purchase inputs synced to Z-Heart.');
        } catch (ZHeartApiException $e) {
            $this->errorMessage = $e->getMessage();
            $this->toastError($e->getMessage());
        }
    }

    /**
     * @return list<array{step: int, title: string, status: string, description: string}>
     */
    public function getProgressStepsProperty(): array
    {
        $apiSteps = $this->periodDetail['steps'] ?? $this->periodDetail['progress']['steps'] ?? null;
        if (is_array($apiSteps) && count($apiSteps) > 0) {
            $normalized = [];
            foreach (array_values($apiSteps) as $idx => $step) {
                if (! is_array($step)) {
                    continue;
                }
                $normalized[] = [
                    'step' => (int) ($step['step'] ?? ($idx + 1)),
                    'title' => (string) ($step['title'] ?? $step['label'] ?? 'Step '.($idx + 1)),
                    'status' => (string) ($step['status'] ?? (! empty($step['completed']) ? 'completed' : 'pending')),
                    'description' => (string) ($step['description'] ?? $step['detail'] ?? ''),
                ];
            }

            return array_slice($normalized, 0, 5);
        }

        $hasDetail = $this->periodDetail !== null;
        $hasInputs = (float) $this->box7Amount > 0 || (float) $this->box10Amount > 0 || (float) $this->box11Amount > 0;
        $status = (string) ($this->periodDetail['status'] ?? 'draft');
        $isReady = in_array($status, ['ready', 'filed', 'submitted', 'locked'], true);

        return [
            ['step' => 1, 'title' => 'Period Selected', 'status' => $hasDetail ? 'completed' : 'current', 'description' => 'Z-Heart period loaded'],
            ['step' => 2, 'title' => 'Sales Synced', 'status' => $hasDetail ? 'completed' : 'pending', 'description' => 'ZATCA sales & credit notes'],
            ['step' => 3, 'title' => 'Purchase Inputs', 'status' => $hasInputs ? 'completed' : ($hasDetail ? 'current' : 'pending'), 'description' => 'Box 7, 10 & 11 expenses'],
            ['step' => 4, 'title' => 'Form-1 Review', 'status' => $hasDetail ? ($isReady ? 'completed' : 'current') : 'pending', 'description' => '16-box VAT summary'],
            ['step' => 5, 'title' => 'Filing Pack', 'status' => $isReady ? 'completed' : 'pending', 'description' => 'PDF pack & CSV register'],
        ];
    }

    /**
     * @return list<array{box: int, label: string, section: string, amount: float, adjustment: float, vat: float}>
     */
    public function getForm1BoxesProperty(): array
    {
        $apiBoxes = $this->periodDetail['form1_boxes'] ?? $this->periodDetail['boxes'] ?? $this->periodDetail['form1'] ?? null;
        $byNumber = [];

        if (is_array($apiBoxes)) {
            foreach ($apiBoxes as $key => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $num = (int) ($row['box'] ?? $row['number'] ?? (is_numeric($key) ? $key : 0));
                if ($num >= 1 && $num <= 16) {
                    $byNumber[$num] = $row;
                }
            }
        }

        $definitions = [
            1 => ['Standard rated sales (15%)', 'sales'],
            2 => ['Private healthcare / education sales to citizens', 'sales'],
            3 => ['Zero rated domestic sales', 'sales'],
            4 => ['Exports', 'sales'],
            5 => ['Exempt sales', 'sales'],
            6 => ['Total sales', 'sales'],
            7 => ['Standard rated domestic purchases (15%)', 'purchases'],
            8 => ['Imports subject to VAT paid at customs', 'purchases'],
            9 => ['Imports subject to VAT accounted for through reverse charge', 'purchases'],
            10 => ['Zero rated purchases', 'purchases'],
            11 => ['Exempt purchases', 'purchases'],
            12 => ['Total purchases', 'purchases'],
            13 => ['Total VAT due for current period', 'summary'],
            14 => ['Corrections from previous period', 'summary'],
            15 => ['VAT credit carried forward from previous period', 'summary'],
            16 => ['Net VAT due (or reclaimed)', 'summary'],
        ];

        $result = [];
        foreach ($definitions as $num => [$defaultLabel, $section]) {
            $row = $byNumber[$num] ?? [];
            $result[] = [
                'box' => $num,
                'label' => (string) ($row['label'] ?? $row['name'] ?? $defaultLabel),
                'section' => $section,
                'amount' => (float) ($row['amount'] ?? 0),
                'adjustment' => (float) ($row['adjustment'] ?? 0),
                'vat' => (float) ($row['vat'] ?? $row['vat_amount'] ?? 0),
            ];
        }

        return $result;
    }

    public function render(): View
    {
        return view('livewire.reports.vat-returns');
    }

    /**
     * @param  array<string, mixed>|null  $detail
     */
    private function hydrateInputsFromDetail(?array $detail): void
    {
        if (! is_array($detail)) {
            return;
        }

        $inputs = is_array($detail['inputs'] ?? null) ? $detail['inputs'] : $detail;

        $this->box7Amount = number_format((float) ($inputs['box_7_amount'] ?? 0), 2, '.', '');
        $this->box7Adjustment = number_format((float) ($inputs['box_7_adjustment'] ?? 0), 2, '.', '');
        $this->box7Vat = number_format((float) ($inputs['box_7_vat'] ?? 0), 2, '.', '');
        $this->box10Amount = number_format((float) ($inputs['box_10_amount'] ?? 0), 2, '.', '');
        $this->box10Adjustment = number_format((float) ($inputs['box_10_adjustment'] ?? 0), 2, '.', '');
        $this->box11Amount = number_format((float) ($inputs['box_11_amount'] ?? 0), 2, '.', '');
        $this->box11Adjustment = number_format((float) ($inputs['box_11_adjustment'] ?? 0), 2, '.', '');
        $this->inputNotes = (string) ($inputs['notes'] ?? '');
    }
}

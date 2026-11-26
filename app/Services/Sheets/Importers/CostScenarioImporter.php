<?php

namespace App\Services\Sheets\Importers;

use App\Models\CostScenario;
use App\Services\CostingService;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use App\Support\SheetValue;

class CostScenarioImporter extends BaseImporter
{
    public function range(): string
    {
        return 'CostScenarios';
    }

    public function model(): string
    {
        return CostScenario::class;
    }

    public function uniqueKey(): string
    {
        return 'scenario_id';
    }

    public function numberColumns(): array
    {
        return [
            ...array_fill_keys(array_keys(CostingService::DEFAULTS), []),
            'gross_yield_kg' => ['kg', 'kgs'],
            'loss_pct' => SheetValue::PERCENT,
        ];
    }

    public function rules(): array
    {
        return [
            'scenario_id' => ['required', 'max:60'],
            'name' => ['required', 'max:255'],
            ...array_fill_keys(array_keys(CostingService::DEFAULTS), ['required', 'numeric', 'between:0,999999999']),
            'loss_pct' => ['required', 'numeric', 'between:0,80'],
        ];
    }

    public function map(SheetRow $row): array
    {
        $inputs = array_keys(CostingService::DEFAULTS);

        return [
            'origin' => 'sheet',
            'name' => $row->text('name'),
            ...array_combine($inputs, array_map($row->get(...), $inputs)),
        ];
    }
}

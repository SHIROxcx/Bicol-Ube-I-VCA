<?php

namespace App\Services\Sheets\Importers;

use App\Models\Goal;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;

class GoalImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Goals';
    }

    public function model(): string
    {
        return Goal::class;
    }

    public function uniqueKey(): string
    {
        return 'goal_id';
    }

    public function numberColumns(): array
    {
        return ['target_year' => []];
    }

    public function rules(): array
    {
        return [
            'goal_id' => ['required', 'max:60'],
            'pillar' => ['required', 'max:255'],
            'indicator' => ['required', 'max:255'],
            'baseline' => ['nullable', 'max:255'],
            'target' => ['nullable', 'max:255'],
            'unit' => ['nullable', 'max:255'],
            'lead_office' => ['nullable', 'max:255'],
            'target_year' => ['nullable', 'integer', 'between:2025,2050'],
        ];
    }

    public function map(SheetRow $row): array
    {
        return [
            ...$this->texts($row, ['pillar', 'indicator', 'baseline', 'target', 'unit', 'lead_office']),
            'baseline_value' => $row->number('baseline'),
            'target_value' => $row->number('target'),
            'target_year' => $row->get('target_year'),
        ];
    }
}

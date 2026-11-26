<?php

namespace App\Services\Sheets\Importers;

use App\Models\VcaConstraint;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use Illuminate\Validation\Rule;

class ConstraintImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Constraints';
    }

    public function model(): string
    {
        return VcaConstraint::class;
    }

    public function uniqueKey(): string
    {
        return 'code';
    }

    public function numberColumns(): array
    {
        return array_fill_keys(VcaConstraint::CRITERIA, []);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'max:20', 'regex:/^C\d+$/i'],
            'segment' => ['required', 'max:255'],
            'constraint' => ['required', 'max:5000'],
            'opportunity' => ['nullable', 'max:5000'],
            ...array_fill_keys(VcaConstraint::CRITERIA, ['required', 'integer', 'between:1,5']),
            'tier' => ['required', Rule::in(VcaConstraint::TIERS)],
            'lead_office' => ['nullable', 'max:255'],
        ];
    }

    public function map(SheetRow $row): array
    {
        return [
            ...$this->texts($row, ['segment', 'opportunity', 'tier', 'lead_office']),
            ...array_combine(VcaConstraint::CRITERIA, array_map($row->get(...), VcaConstraint::CRITERIA)),
            'statement' => $row->text('constraint'),
        ];
    }
}

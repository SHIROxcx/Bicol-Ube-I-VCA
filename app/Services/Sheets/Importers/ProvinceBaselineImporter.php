<?php

namespace App\Services\Sheets\Importers;

use App\Models\Actor;
use App\Models\ProvinceBaseline;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use App\Support\SheetValue;
use Illuminate\Validation\Rule;

class ProvinceBaselineImporter extends BaseImporter
{
    public function range(): string
    {
        return 'ProvinceBaseline';
    }

    public function model(): string
    {
        return ProvinceBaseline::class;
    }

    public function uniqueKey(): string
    {
        return 'province';
    }

    public function numberColumns(): array
    {
        return ['rsbsa_farmers' => [], 'psa_year' => []];
    }

    public function rules(): array
    {
        return [
            'province' => ['required', Rule::in(Actor::BICOL_PROVINCES)],
            'rsbsa_ha' => ['nullable', 'max:100'],
            'rsbsa_farmers' => ['nullable', 'integer', 'min:0'],
            'rsbsa_as_of' => ['nullable', 'max:100'],
            'psa_area_ha' => ['nullable', 'max:100'],
            'psa_volume_mt' => ['nullable', 'max:100'],
            'psa_year' => ['nullable', 'integer', 'between:2000,2050'],
            'field_status' => ['nullable', 'max:255'],
        ];
    }

    public function map(SheetRow $row): array
    {
        return [
            ...$this->texts($row, ['rsbsa_as_of', 'field_status']),
            'rsbsa_farmers' => $row->get('rsbsa_farmers'),
            'psa_year' => $row->get('psa_year'),
            'rsbsa_ha' => $row->number('rsbsa_ha', SheetValue::HA),
            'psa_area_ha' => $row->number('psa_area_ha', SheetValue::HA),
            'psa_volume_mt' => $row->number('psa_volume_mt', SheetValue::MT),
        ];
    }
}

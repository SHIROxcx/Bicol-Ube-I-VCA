<?php

namespace App\Services\Sheets\Importers;

use App\Models\Actor;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use App\Support\SheetValue;
use Illuminate\Validation\Rule;

class MasterlistImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Masterlist';
    }

    public function model(): string
    {
        return Actor::class;
    }

    public function uniqueKey(): string
    {
        return 'record_id';
    }

    public function rules(): array
    {
        return [
            'record_id' => ['required', 'max:20', 'regex:/^[BPE]\d{3,}$/i'],
            'type' => ['required', Rule::in(Actor::TYPES)],
            'organization' => ['required', 'max:255'],
            'contact_person' => ['nullable', 'max:255'],
            'province' => ['required', Rule::in(Actor::PROVINCES)],
            'municipality' => ['nullable', 'max:255'],
            'barangay' => ['nullable', 'max:255'],
            'variety' => ['nullable', 'max:255'],
            'volume_text' => ['nullable', 'max:255'],
            'area_ha' => ['nullable', 'max:255'],
            'est_volume_mt' => ['nullable', 'max:255'],
            'evidence_stage' => ['required', Rule::in(Actor::STAGES)],
            'note' => ['nullable', 'max:5000'],
            'source' => ['nullable', 'max:255'],
            'priority' => ['nullable', Rule::in(['yes', 'no'])],
        ];
    }

    public function prepare(SheetRow $row): void
    {
        // Other tabs refer to records by this ID, so keep one spelling.
        $row->values['record_id'] = strtoupper((string) $row->values['record_id']);
        if (isset($row->values['priority'])) {
            $row->values['priority'] = strtolower((string) $row->values['priority']);
        }
    }

    public function map(SheetRow $row): array
    {
        $type = $row->text('type');
        if (strtoupper($row->text('record_id')[0]) !== Actor::ID_PREFIXES[$type]) {
            $row->fail('record_id', "A {$type} record ID must start with ".Actor::ID_PREFIXES[$type].'.');
        }

        $boxes = $row->text('province') === 'Outside Bicol' ? ['region5', 'luzon'] : ['region5'];
        [$latitude, $longitude] = $this->coordinates($row, 'latitude', 'longitude', $boxes);

        return [
            ...$this->texts($row, ['type', 'organization', 'contact_person', 'province', 'municipality', 'barangay', 'variety', 'volume_text', 'evidence_stage', 'note', 'source']),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'area_ha' => $row->number('area_ha', SheetValue::HA),
            'area_ha_raw' => $row->text('area_ha'),
            'est_volume_mt' => $row->number('est_volume_mt', SheetValue::MT),
            'est_volume_mt_raw' => $row->text('est_volume_mt'),
            'is_priority' => $row->get('priority') === 'yes',
        ];
    }
}

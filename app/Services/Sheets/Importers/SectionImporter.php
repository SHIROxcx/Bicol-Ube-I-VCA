<?php

namespace App\Services\Sheets\Importers;

use App\Models\Section;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use App\Support\SheetValue;
use Illuminate\Validation\Rule;

class SectionImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Sections';
    }

    public function model(): string
    {
        return Section::class;
    }

    public function uniqueKey(): string
    {
        return 'section_id';
    }

    public function numberColumns(): array
    {
        return ['percent' => SheetValue::PERCENT];
    }

    public function rules(): array
    {
        return [
            'section_id' => ['required', 'max:60'],
            'number' => ['required', 'max:255'],
            'title' => ['required', 'max:255'],
            'lead_office' => ['nullable', 'max:255'],
            'status' => ['required', Rule::in(Section::STATUSES)],
            'percent' => ['required', 'integer', 'between:0,100'],
            'google_doc_url' => ['nullable', 'url:https', 'max:2000'],
            'note' => ['nullable', 'max:5000'],
        ];
    }

    public function map(SheetRow $row): array
    {
        return [
            ...$this->texts($row, ['number', 'title', 'lead_office', 'status', 'google_doc_url', 'note']),
            'percent' => $row->get('percent'),
        ];
    }
}

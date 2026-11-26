<?php

namespace App\Services\Sheets\Importers;

use App\Models\SourceReference;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;

class ReferenceImporter extends BaseImporter
{
    public function range(): string
    {
        return 'References';
    }

    public function model(): string
    {
        return SourceReference::class;
    }

    public function uniqueKey(): string
    {
        return 'ref_id';
    }

    public function rules(): array
    {
        return [
            'ref_id' => ['required', 'max:60'],
            'category' => ['required', 'max:255'],
            'title' => ['required', 'max:255'],
            // http and https only, so a javascript: link can never reach a page
            'url' => ['nullable', 'url:http,https', 'max:2000'],
            'description' => ['nullable', 'max:5000'],
        ];
    }

    public function map(SheetRow $row): array
    {
        return $this->texts($row, ['category', 'title', 'url', 'description']);
    }
}

<?php

namespace App\Services\Sheets\Importers;

use App\Models\Setting;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;

class VisionImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Vision';
    }

    public function model(): string
    {
        return Setting::class;
    }

    public function uniqueKey(): string
    {
        return 'key';
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'max:60'],
            'value' => ['nullable', 'max:5000'],
        ];
    }

    public function map(SheetRow $row): array
    {
        if (in_array($row->text('key'), ['baseline_year', 'target_year'], true) && ! preg_match('/^20\d\d$/', (string) $row->text('value'))) {
            $row->fail('value', 'Give a four-digit year.');
        }

        return ['value' => $row->text('value')];
    }
}

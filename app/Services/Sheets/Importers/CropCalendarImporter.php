<?php

namespace App\Services\Sheets\Importers;

use App\Models\Actor;
use App\Models\CropWindow;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use App\Support\SheetValue;

class CropCalendarImporter extends BaseImporter
{
    public function range(): string
    {
        return 'CropCalendar';
    }

    public function model(): string
    {
        return CropWindow::class;
    }

    public function uniqueKey(): string
    {
        return 'entry_id';
    }

    public function rules(): array
    {
        return [
            'entry_id' => ['required', 'max:60'],
            'cluster' => ['required', 'max:255'],
            'record_id' => ['nullable', 'max:20'],
            'variety' => ['nullable', 'max:255'],
            'planting_window' => ['nullable', 'max:100'],
            'harvest_start' => ['nullable', 'max:100'],
            'harvest_end' => ['nullable', 'max:100'],
            'est_volume' => ['nullable', 'max:255'],
            'status' => ['nullable', 'max:255'],
        ];
    }

    public function map(SheetRow $row): array
    {
        $recordId = $row->text('record_id') === null ? null : strtoupper($row->text('record_id'));
        if ($recordId && ! Actor::where('record_id', $recordId)->exists()) {
            $row->warn('record_id', "{$recordId} is not in the Masterlist.");
        }

        $planting = $row->dates('planting_window');
        $from = $row->dates('harvest_start');
        $to = $row->dates('harvest_end');
        $raw = implode(' – ', array_filter([$row->text('harvest_start'), $row->text('harvest_end')]));

        return [
            ...$this->texts($row, ['cluster', 'variety', 'status']),
            'record_id' => $recordId,
            'planting_start' => $planting[0] ?? null,
            'planting_end' => $planting[1] ?? null,
            'planting_raw' => $row->text('planting_window'),
            'harvest_start' => $from[0] ?? null,
            'harvest_end' => $to[1] ?? $from[1] ?? null,
            'harvest_raw' => $raw ?: null,
            'est_volume_mt' => $row->number('est_volume', SheetValue::MT),
            'est_volume_raw' => $row->text('est_volume'),
        ];
    }
}

<?php

namespace App\Services\Sheets\Importers;

use App\Models\TwgEvent;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use App\Support\SheetValue;

class TwgCalendarImporter extends BaseImporter
{
    public function range(): string
    {
        return 'TWGCalendar';
    }

    public function model(): string
    {
        return TwgEvent::class;
    }

    public function uniqueKey(): string
    {
        return 'event_id';
    }

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'max:60'],
            'start_date' => ['required', 'max:100'],
            'end_date' => ['nullable', 'max:100'],
            'title' => ['required', 'max:255'],
            'lead_office' => ['nullable', 'max:255'],
            'status' => ['nullable', 'max:255'],
            'details' => ['nullable', 'max:5000'],
        ];
    }

    public function map(SheetRow $row): array
    {
        $start = SheetValue::dateRange($row->get('start_date'));
        $end = SheetValue::dateRange($row->get('end_date'));
        $help = 'Not a real date (use 2027-03-15, "Mar 2027" or "Mar–May 2027").';

        if (! $start) {
            $row->fail('start_date', $help);
        }
        if ($end === false) {
            $row->fail('end_date', $help);
        }
        if (! $start || $end === false) {
            return [];
        }

        $last = $end[1] ?? $start[1];
        if ($last->lessThan($start[0])) {
            $row->fail('end_date', 'The end date is before the start date.');
        }

        // Keep ranges as typed ("Mar–May 2027"); plain dates need no raw copy.
        $typed = array_filter([$row->text('start_date'), $row->text('end_date')]);
        $plain = array_filter($typed, fn (string $t) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $t));

        return [
            ...$this->texts($row, ['title', 'lead_office', 'status', 'details']),
            'start_date' => $start[0],
            'end_date' => $last,
            'date_raw' => count($plain) === count($typed) ? null : implode(' – ', $typed),
        ];
    }
}

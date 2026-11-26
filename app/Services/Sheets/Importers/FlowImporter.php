<?php

namespace App\Services\Sheets\Importers;

use App\Models\Actor;
use App\Models\Channel;
use App\Models\Flow;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use Illuminate\Validation\Rule;

class FlowImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Flows';
    }

    public function model(): string
    {
        return Flow::class;
    }

    public function uniqueKey(): string
    {
        return 'flow_id';
    }

    public function rules(): array
    {
        return [
            'flow_id' => ['required', 'max:60'],
            'channel' => ['required', Rule::in(Channel::CODES)],
            'origin_record_id' => ['nullable', 'max:20'],
            'origin_place' => ['nullable', 'max:255'],
            'destination_record_id' => ['nullable', 'max:20'],
            'destination_place' => ['nullable', 'max:255'],
            'volume_mt_per_month' => ['nullable', 'max:100'],
            'note' => ['nullable', 'max:5000'],
        ];
    }

    public function map(SheetRow $row): array
    {
        $attributes = [
            ...$this->texts($row, ['channel', 'note']),
            'volume_mt_per_month' => $row->number('volume_mt_per_month', ['mt', 't', 'mt/mo', 'mt/month']),
            'volume_raw' => $row->text('volume_mt_per_month'),
        ];

        foreach (['origin', 'destination'] as $end) {
            $recordId = $row->text("{$end}_record_id") === null ? null : strtoupper($row->text("{$end}_record_id"));
            $place = $row->text("{$end}_place");

            if (! $recordId && ! $place) {
                $row->fail("{$end}_record_id", "Give a record ID or a place for the {$end}.");
            } elseif ($recordId && ! Actor::where('record_id', $recordId)->exists()) {
                $row->warn("{$end}_record_id", "{$recordId} is not in the Masterlist.");
            }

            [$lat, $lng] = $this->coordinates($row, "{$end}_lat", "{$end}_lng", ['region5', 'luzon']);
            $attributes += [
                "{$end}_record_id" => $recordId, "{$end}_place" => $place,
                "{$end}_lat" => $lat, "{$end}_lng" => $lng,
            ];
        }

        return $attributes;
    }
}

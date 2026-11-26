<?php

namespace App\Services\Sheets\Importers;

use App\Models\Channel;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use Illuminate\Validation\Rule;

class ChannelImporter extends BaseImporter
{
    public function range(): string
    {
        return 'Channels';
    }

    public function model(): string
    {
        return Channel::class;
    }

    public function uniqueKey(): string
    {
        return 'channel';
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::in(Channel::CODES)],
            'name' => ['required', 'max:255'],
            'route_description' => ['nullable', 'max:255'],
            'status' => ['nullable', 'max:255'],
            'note' => ['nullable', 'max:5000'],
        ];
    }

    public function map(SheetRow $row): array
    {
        return $this->texts($row, ['name', 'route_description', 'status', 'note']);
    }
}

<?php

namespace Tests;

use App\Services\Sheets\SheetReader;
use RuntimeException;

/** A sheet held in memory: ['Tab' => [['column' => value, ...], ...]]. */
class ArraySheetReader implements SheetReader
{
    public function __construct(public array $tabs = []) {}

    public function rows(string $tab): array
    {
        if (! array_key_exists($tab, $this->tabs)) {
            throw new RuntimeException("Tab {$tab} not found.");
        }
        $rows = $this->tabs[$tab];

        return $rows ? [array_keys($rows[0]), ...array_map('array_values', $rows)] : [];
    }
}

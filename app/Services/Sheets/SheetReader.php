<?php

namespace App\Services\Sheets;

interface SheetReader
{
    /**
     * All rows of one tab, header row first, each row a list of cell values.
     *
     * @throws \RuntimeException when the tab cannot be read
     */
    public function rows(string $tab): array;
}

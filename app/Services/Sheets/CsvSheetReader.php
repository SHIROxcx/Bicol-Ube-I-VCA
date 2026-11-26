<?php

namespace App\Services\Sheets;

use RuntimeException;

/** Reads {folder}/{Tab}.csv. Used for local work without Google credentials. */
class CsvSheetReader implements SheetReader
{
    public function __construct(private string $folder) {}

    public function rows(string $tab): array
    {
        $path = $this->folder.DIRECTORY_SEPARATOR.$tab.'.csv';
        if (! is_file($path) || ($handle = fopen($path, 'r')) === false) {
            throw new RuntimeException("File {$tab}.csv was not found in the sheet folder.");
        }

        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            // Excel saves plain CSV as Windows-1252, which would break ₱ and ñ.
            $rows[] = array_map(
                fn (?string $cell) => mb_check_encoding((string) $cell, 'UTF-8') ? (string) $cell : mb_convert_encoding($cell, 'UTF-8', 'Windows-1252'),
                $row,
            );
        }
        fclose($handle);

        if (isset($rows[0][0])) {
            $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
        }

        return $rows;
    }
}

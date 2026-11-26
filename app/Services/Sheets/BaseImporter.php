<?php

namespace App\Services\Sheets;

use App\Support\SheetValue;

abstract class BaseImporter implements SheetImporter
{
    /**
     * Columns that are validated as numbers, with the units they may carry ("45%", "₱65,000").
     *
     * @return array<string, list<string>>
     */
    public function numberColumns(): array
    {
        return [];
    }

    /** Cleans cells before validation. A number that cannot be read stays as text, so the rules reject it. */
    public function prepare(SheetRow $row): void
    {
        foreach ($this->numberColumns() as $column => $units) {
            $number = SheetValue::number($row->get($column), $units);
            if (is_float($number)) {
                // Whole numbers become ints so the "integer" rule accepts them.
                $row->values[$column] = floor($number) === $number ? (int) $number : $number;
            }
        }
    }

    /** Checks a latitude/longitude pair: both or neither, and inside one of the named boxes. */
    protected function coordinates(SheetRow $row, string $latColumn, string $lngColumn, array $boxes): array
    {
        $lat = SheetValue::number($row->get($latColumn));
        $lng = SheetValue::number($row->get($lngColumn));

        if ($lat === null && $lng === null) {
            return [null, null];
        }
        if (! is_float($lat) || ! is_float($lng)) {
            $row->fail(is_float($lat) ? $lngColumn : $latColumn, 'Give both latitude and longitude as decimal numbers, or neither.');

            return [null, null];
        }

        foreach ($boxes as $box) {
            [$south, $north, $west, $east] = config("ivca.bounds.{$box}");
            if ($lat >= $south && $lat <= $north && $lng >= $west && $lng <= $east) {
                return [$lat, $lng];
            }
        }
        $row->fail($latColumn, "Coordinates {$lat}, {$lng} are outside ".implode(' and ', $boxes).' (check they are not swapped).');

        return [null, null];
    }

    /** @return array<string, ?string> the listed columns as text */
    protected function texts(SheetRow $row, array $columns): array
    {
        return array_combine($columns, array_map($row->text(...), $columns));
    }
}

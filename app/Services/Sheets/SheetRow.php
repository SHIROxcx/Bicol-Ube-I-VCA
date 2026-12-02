<?php

namespace App\Services\Sheets;

use App\Support\SheetValue;
use Illuminate\Support\Str;

/** One data row of a tab, plus the problems found in it. */
class SheetRow
{
    /** @var list<array{column_name: ?string, value: ?string, message: string, severity: string}> */
    public array $issues = [];

    /**
     * @param  array<string, mixed>  $values  keyed by column header
     * @param  list<string>  $tabKeys  upper-cased IDs of every row in this tab
     */
    public function __construct(public array $values, public readonly int $number, public readonly array $tabKeys = []) {}

    public function get(string $column): mixed
    {
        $value = $this->values[$column] ?? null;

        return $value === '' ? null : $value;
    }

    public function text(string $column): ?string
    {
        $value = $this->get($column);

        return $value === null ? null : (string) $value;
    }

    /** An optional number: unreadable text leaves it blank and logs a warning. */
    public function number(string $column, array $units = []): ?float
    {
        $number = SheetValue::number($this->get($column), $units);
        if ($number === false) {
            $unit = $units ? ", optionally followed by \"{$units[0]}\"" : '';
            $this->warn($column, sprintf('"%s" is not a single number%s (ranges and several figures cannot be read); left blank, the typed text is kept.', Str::limit((string) $this->text($column), 40), $unit));

            return null;
        }

        return $number;
    }

    /** An optional date or date range: unreadable text leaves it blank and logs a warning. */
    public function dates(string $column): ?array
    {
        $range = SheetValue::dateRange($this->get($column));
        if ($range === false) {
            $this->warn($column, 'Not a readable date (use 2027-03-15, "Mar 2027" or "Mar–May 2027"); left blank.');

            return null;
        }

        return $range;
    }

    public function warn(string $column, string $message): void
    {
        $this->issue($column, $message, 'warning');
    }

    public function fail(string $column, string $message): void
    {
        $this->issue($column, $message, 'error');
    }

    public function failed(): bool
    {
        return in_array('error', array_column($this->issues, 'severity'), true);
    }

    private function issue(string $column, string $message, string $severity): void
    {
        $value = $this->text($column);
        $this->issues[] = ['column_name' => $column, 'value' => $value, 'message' => $message, 'severity' => $severity];
    }
}

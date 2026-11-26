<?php

namespace App\Services\Sheets;

use Carbon\CarbonImmutable;
use Google\Client;
use Google\Service\Exception;
use Google\Service\Sheets;
use RuntimeException;

/** Reads the private Google Sheet. The sheet only needs to be shared (Viewer) with the service account. */
class GoogleSheetReader implements SheetReader
{
    private ?Sheets $service = null;

    public function __construct(private ?string $spreadsheetId, private ?string $credentials) {}

    public function rows(string $tab): array
    {
        if (! $this->spreadsheetId || ! $this->credentials || ! is_file($this->credentials)) {
            throw new RuntimeException('Google Sheets is not configured: set GOOGLE_SHEET_ID and GOOGLE_CREDENTIALS_PATH.');
        }

        $shown = $this->values($tab, ['valueRenderOption' => 'FORMATTED_VALUE']);
        $raw = $this->values($tab, ['valueRenderOption' => 'UNFORMATTED_VALUE', 'dateTimeRenderOption' => 'SERIAL_NUMBER']);

        return array_map(
            fn (array $row, int $r) => array_map(fn ($cell, int $c) => self::cell($cell, (string) ($shown[$r][$c] ?? '')), $row, array_keys($row)),
            $raw,
            array_keys($raw),
        );
    }

    /**
     * Picks the useful form of a cell: numbers keep full precision, percent cells keep their "%",
     * and date cells become ISO dates whatever the sheet's locale shows.
     */
    public static function cell(mixed $raw, string $shown): mixed
    {
        if (! is_int($raw) && ! is_float($raw)) {
            return $raw;
        }
        if (str_ends_with(trim($shown), '%')) {
            return trim($shown);
        }
        if (preg_match('#\d{1,4}[/.\-]\d{1,2}[/.\-]\d{1,4}|jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec#i', $shown)) {
            return CarbonImmutable::create(1899, 12, 30)->addDays((int) $raw)->toDateString();
        }

        return $raw;
    }

    private function values(string $tab, array $options): array
    {
        if (! $this->service) {
            $client = new Client;
            $client->setAuthConfig($this->credentials);
            $client->setScopes([Sheets::SPREADSHEETS_READONLY]);
            $this->service = new Sheets($client);
        }

        try {
            return $this->service->spreadsheets_values->get($this->spreadsheetId, "'{$tab}'", $options)->getValues() ?? [];
        } catch (Exception $e) {
            report($e);
            throw new RuntimeException(match ($e->getCode()) {
                400 => "Google could not find the tab {$tab}.",
                403 => 'Google refused access. Share the sheet (Viewer) with the service account email.',
                404 => 'Google could not find the spreadsheet. Check GOOGLE_SHEET_ID.',
                default => 'Google Sheets could not be read; see the application log.',
            });
        }
    }
}

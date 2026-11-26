<?php

use App\Support\SheetValue;

it('reads a single number with a fitting unit', function (mixed $raw, array $units, float $expected) {
    expect(SheetValue::number($raw, $units))->toBe($expected);
})->with([
    ['1,200', [], 1200.0],
    ['15 MT', SheetValue::MT, 15.0],
    ['15 MT est.', SheetValue::MT, 15.0],
    ['0.8 ha', SheetValue::HA, 0.8],
    ['₱65,000', [], 65000.0],
    ['45%', SheetValue::PERCENT, 45.0],
    [12.5, [], 12.5],
    ['-3', [], -3.0],
]);

it('refuses to guess an ambiguous number', function (string $raw, array $units) {
    expect(SheetValue::number($raw, $units))->toBeFalse();
})->with([
    ['4–8 MT', SheetValue::MT],
    ['2,500 sq. m', SheetValue::HA],
    ['1 ha | 1,800 pcs', SheetValue::HA],
    ['0.8 ha (+2 ha planned)', SheetValue::HA],
    ['40–50 MT/mo', SheetValue::MT],
    ['15 MT', SheetValue::HA],
    ['1,2', []],
    ['to verify', []],
]);

it('treats a blank cell as no number', function () {
    expect(SheetValue::number('  ', []))->toBeNull()
        ->and(SheetValue::number(null, []))->toBeNull();
});

it('reads dates and keeps month ranges as start and end', function (mixed $raw, string $start, string $end) {
    [$from, $to] = SheetValue::dateRange($raw);

    expect($from->toDateString())->toBe($start)->and($to->toDateString())->toBe($end);
})->with([
    ['2027-03-15', '2027-03-15', '2027-03-15'],
    ['Nov 26, 2026', '2026-11-26', '2026-11-26'],
    ['March 2027', '2027-03-01', '2027-03-31'],
    ['Mar–May 2027', '2027-03-01', '2027-05-31'],
    ['Jan – Feb 2027', '2027-01-01', '2027-02-28'],
    ['May-June 2027', '2027-05-01', '2027-06-30'],
    ['Dec 2026–Feb 2027', '2026-12-01', '2027-02-28'],
    ['Jan 12–16, 2027', '2027-01-12', '2027-01-16'],
    ['Nov 30 – Dec 4, 2026', '2026-11-30', '2026-12-04'],
    [46082, '2026-03-01', '2026-03-01'], // Google Sheets serial number
]);

it('rejects text that is not a real date', function (mixed $raw) {
    expect(SheetValue::dateRange($raw))->toBeFalse();
})->with(['soon', 'Feb 30, 2027', '13/45/2027', 'Nov–Feb 2027', 'Q1 2027', 'Mar 5', 7]);

it('treats a blank cell as no date', function () {
    expect(SheetValue::dateRange(''))->toBeNull();
});

<?php

use App\Models\Actor;
use App\Models\CostScenario;
use App\Models\CropWindow;
use App\Models\Flow;
use App\Models\KiiVerification;
use App\Models\ProductForm;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SyncRun;
use App\Models\TwgEvent;
use App\Models\User;
use App\Services\CostingService;
use App\Services\Sheets\CsvSheetReader;
use App\Services\Sheets\GoogleSheetReader;
use App\Services\Sheets\SheetReader;
use App\Services\Sheets\SheetSync;
use Database\Seeders\OfficeSeeder;
use Tests\ArraySheetReader;

function producer(array $override = []): array
{
    return [
        'record_id' => 'P001', 'type' => 'Producer', 'organization' => 'Test Coop', 'contact_person' => 'Juan',
        'province' => 'Albay', 'municipality' => 'Camalig', 'barangay' => '', 'latitude' => '', 'longitude' => '',
        'variety' => 'Kinampay', 'volume_text' => '', 'area_ha' => '', 'est_volume_mt' => '',
        'evidence_stage' => 'Reported Lead', 'note' => '', 'source' => '', 'priority' => '', ...$override,
    ];
}

/** Syncs the given tabs only and returns the run. */
function syncTabs(array $tabs): SyncRun
{
    app()->instance(SheetReader::class, new ArraySheetReader($tabs));

    return app(SheetSync::class)->run('manual', only: array_keys($tabs));
}

it('imports valid rows and records the run', function () {
    $run = syncTabs(['Masterlist' => [
        producer(['area_ha' => '0.8 ha', 'est_volume_mt' => '1,200', 'priority' => 'yes']),
        producer(['record_id' => 'P002']),
    ]]);

    $actor = Actor::where('record_id', 'P001')->sole();
    expect($run->status)->toBe('success')
        ->and([$run->rows_read, $run->rows_upserted, $run->rows_failed])->toBe([2, 2, 0])
        ->and($actor->area_ha)->toBe(0.8)->and($actor->area_ha_raw)->toBe('0.8 ha')
        ->and($actor->est_volume_mt)->toBe(1200.0)->and($actor->is_priority)->toBeTrue()
        ->and($actor->source_row)->toBe(2)->and($actor->synced_at)->not->toBeNull();
});

it('records a bad row with its row number and column, and still imports the others', function () {
    $run = syncTabs(['Masterlist' => [producer(['province' => 'Camarins Sur']), producer(['record_id' => 'P002'])]]);

    expect($run->status)->toBe('partial')->and($run->rows_failed)->toBe(1)
        ->and(Actor::pluck('record_id')->all())->toBe(['P002']);
    $error = $run->errors()->sole();
    expect([$error->tab, $error->sheet_row, $error->column_name, $error->severity, $error->value])
        ->toBe(['Masterlist', 2, 'province', 'error', 'Camarins Sur']);
});

it('keeps the last good version of a row that turns invalid', function () {
    syncTabs(['Masterlist' => [producer()]]);
    syncTabs(['Masterlist' => [producer(['organization' => 'Changed', 'evidence_stage' => 'Maybe'])]]);

    expect(Actor::sole()->organization)->toBe('Test Coop');
});

it('treats duplicate IDs as errors instead of overwriting', function () {
    syncTabs(['Masterlist' => [producer()]]);
    $run = syncTabs(['Masterlist' => [producer(['organization' => 'A']), producer(['record_id' => 'p001', 'organization' => 'B'])]]);

    expect($run->rows_failed)->toBe(2)->and(Actor::sole()->organization)->toBe('Test Coop')
        ->and($run->errors()->first()->message)->toContain('Duplicate');
});

it('soft-deletes removed rows and restores them when they return', function () {
    syncTabs(['Masterlist' => [producer(), producer(['record_id' => 'P002'])]]);
    $run = syncTabs(['Masterlist' => [producer()]]);

    expect($run->rows_deleted)->toBe(1)->and(Actor::count())->toBe(1)->and(Actor::withTrashed()->count())->toBe(2);

    syncTabs(['Masterlist' => [producer(), producer(['record_id' => 'P002'])]]);
    expect(Actor::count())->toBe(2);
});

it('deletes nothing when a tab is empty, unreadable or missing a required column', function (array $tabs, array $only) {
    syncTabs(['Masterlist' => [producer()]]);

    app()->instance(SheetReader::class, new ArraySheetReader($tabs));
    $run = app(SheetSync::class)->run('manual', only: $only);

    expect($run->status)->toBe('failed')->and(Actor::count())->toBe(1)->and($run->errors()->count())->toBe(1);
})->with([
    'empty' => [['Masterlist' => []], ['Masterlist']],
    'header only' => [['Masterlist' => [array_map(fn () => '', producer())]], ['Masterlist']],
    'unreadable' => [[], ['Masterlist']],
    'missing column' => [['Masterlist' => [['record_id' => 'P001', 'type' => 'Producer']]], ['Masterlist']],
]);

it('leaves an ambiguous number blank, keeps the text and warns', function () {
    $run = syncTabs(['Masterlist' => [producer(['est_volume_mt' => '4–8 MT'])]]);

    $actor = Actor::sole();
    expect($actor->est_volume_mt)->toBeNull()->and($actor->est_volume_mt_raw)->toBe('4–8 MT')
        ->and($run->status)->toBe('success')->and($run->errors()->sole()->severity)->toBe('warning');
    // The message names the typed text and the unit, so whoever fixes the sheet knows what to type.
    expect($run->errors()->sole()->message)->toContain('"4–8 MT"')->toContain('"mt"');
});

it('checks coordinates against the Region V or Luzon box', function (array $row, bool $accepted) {
    $run = syncTabs(['Masterlist' => [producer($row)]]);

    expect($run->rows_failed)->toBe($accepted ? 0 : 1);
})->with([
    'in Bicol' => [['latitude' => '13.18', 'longitude' => '123.65'], true],
    'Bicol record placed in Manila' => [['latitude' => '14.60', 'longitude' => '121.00'], false],
    'outside buyer in Luzon' => [['record_id' => 'B001', 'type' => 'Buyer', 'province' => 'Outside Bicol', 'latitude' => '14.60', 'longitude' => '121.00'], true],
    'only latitude' => [['latitude' => '13.18'], false],
    'swapped' => [['latitude' => '123.65', 'longitude' => '13.18'], false],
]);

it('rejects an ID prefix that does not match the type', function () {
    expect(syncTabs(['Masterlist' => [producer(['record_id' => 'B001'])]])->rows_failed)->toBe(1);
});

it('never overwrites a KII verification', function () {
    $this->seed(OfficeSeeder::class);
    $user = User::factory()->office('plgu')->create();
    syncTabs(['Masterlist' => [producer()]]);
    KiiVerification::create(['actor_id' => Actor::sole()->id, 'user_id' => $user->id, 'office_id' => $user->office_id, 'verified_at' => now()]);

    syncTabs(['Masterlist' => [producer(['organization' => 'Renamed'])]]);

    expect(Actor::sole()->activeVerification)->not->toBeNull();
});

it('accepts percent cells and rejects non-https document links', function () {
    $section = ['section_id' => 'S1', 'number' => 'Section 1', 'title' => 'Intro', 'lead_office' => '', 'status' => 'In Progress', 'percent' => '45%', 'google_doc_url' => '', 'note' => ''];
    $run = syncTabs(['Sections' => [$section, [...$section, 'section_id' => 'S2', 'google_doc_url' => 'javascript:alert(1)']]]);

    expect(Section::sole()->percent)->toBe(45)->and($run->errors()->sole()->column_name)->toBe('google_doc_url');
});

it('stores calendar ranges as dates and keeps the typed text', function () {
    $event = ['event_id' => 'EV-1', 'start_date' => 'Mar–May 2027', 'end_date' => '', 'title' => 'Harvest', 'lead_office' => '', 'status' => '', 'details' => ''];
    $run = syncTabs(['TWGCalendar' => [$event, [...$event, 'event_id' => 'EV-2', 'start_date' => 'soon']]]);

    $saved = TwgEvent::sole();
    expect([$saved->start_date->toDateString(), $saved->end_date->toDateString(), $saved->date_raw])
        ->toBe(['2027-03-01', '2027-05-31', 'Mar–May 2027'])
        ->and($run->rows_failed)->toBe(1);
});

it('keeps product forms with several parents and warns about unknown ones', function () {
    $form = ['form_id' => 'PF-01', 'tier' => 'fresh', 'icon' => '', 'title' => 'Fresh', 'parent_form_id' => '', 'connector_label' => '', 'description' => ''];
    $run = syncTabs(['ProductForms' => [
        $form,
        [...$form, 'form_id' => 'PF-02', 'tier' => 'semi'],
        [...$form, 'form_id' => 'PF-03', 'tier' => 'processed', 'parent_form_id' => 'PF-01, PF-02, PF-99'],
    ]]);

    expect(ProductForm::where('form_id', 'PF-03')->sole()->parent_form_ids)->toBe(['PF-01', 'PF-02'])
        ->and($run->errors()->sole()->severity)->toBe('warning');
});

it('does not touch cost scenarios saved in the app', function () {
    CostScenario::create(['origin' => 'app', 'name' => 'Mine', ...CostingService::DEFAULTS]);
    $row = ['scenario_id' => 'SC-1', 'name' => 'Sheet', ...CostingService::DEFAULTS];

    syncTabs(['CostScenarios' => [$row]]);
    syncTabs(['CostScenarios' => [[...$row, 'scenario_id' => 'SC-2']]]);

    expect(CostScenario::orderBy('name')->pluck('name')->all())->toBe(['Mine', 'Sheet'])
        ->and(CostScenario::where('origin', 'sheet')->sole()->scenario_id)->toBe('SC-2');
});

it('imports the bundled templates with no errors', function () {
    app()->instance(SheetReader::class, new CsvSheetReader(database_path('sheet-templates')));

    $run = app(SheetSync::class)->run('manual');

    expect($run->errors()->where('severity', 'error')->get()->map->only(['tab', 'sheet_row', 'column_name', 'message'])->all())->toBe([])
        ->and($run->status)->toBe('success')
        ->and([Actor::count(), Section::count(), ProductForm::count(), TwgEvent::count(), CropWindow::count(), Flow::count()])
        ->toBe([20, 11, 9, 6, 7, 0])
        ->and(Setting::get('target_year'))->toBe('2028');
});

it('reports nothing changed when the sheet is unchanged', function () {
    app()->instance(SheetReader::class, new CsvSheetReader(database_path('sheet-templates')));
    app(SheetSync::class)->run('manual');

    $again = app(SheetSync::class)->run('schedule');

    expect([$again->rows_changed, $again->rows_deleted])->toBe([0, 0]);
});

it('turns Google cells into precise numbers, percent text and ISO dates', function (mixed $raw, string $shown, mixed $expected) {
    expect(GoogleSheetReader::cell($raw, $shown))->toBe($expected);
})->with([
    'precise number' => [13.1823456, '13.18', 13.1823456],
    'currency' => [65000, '₱65,000.00', 65000],
    'percent' => [0.45, '45%', '45%'],
    'date cell' => [46082, '3/1/2026', '2026-03-01'],
    'month cell' => [46082, 'Mar 2026', '2026-03-01'],
    'number with unit format' => [15, '15 MT', 15],
    'text' => ['Albay', 'Albay', 'Albay'],
]);

it('stores record IDs in capitals so links between tabs match', function () {
    syncTabs(['Masterlist' => [producer(['record_id' => 'p001'])]]);

    expect(Actor::pluck('record_id')->all())->toBe(['P001']);
});

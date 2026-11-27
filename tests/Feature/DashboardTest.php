<?php

use App\Models\Actor;
use App\Models\ProductForm;
use App\Models\Section;
use App\Models\Setting;
use App\Models\VcaConstraint;
use Database\Seeders\OfficeSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(OfficeSeeder::class);
    importTemplates();
});

/** The data the dashboard hands to its script. */
function dashboardData(string $office = 'iplan'): array
{
    $html = test()->actingAs(account($office))->get('/')->assertOk()->getContent();
    preg_match('/id="vca-data" data-json="([^"]*)"/', $html, $match);

    return json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
}

it('shows the ten tabs of the prototype and nothing extra', function () {
    $this->actingAs(account())->get('/')->assertOk()
        ->assertSeeInOrder(['Overview &amp; Progress', 'I-VCA Sections (1–11)', 'Product Forms &amp; Maps', 'Costing &amp; RFP Engine', 'Masterlist', 'Player Profiles', 'Constraints &amp; Ranking', 'Vision &amp; Strategic Goals', 'Reference Library', 'VCA &amp; Harvest Calendar'], false)
        ->assertSee('Log New Field Data')
        ->assertDontSee('Sync now')
        ->assertDontSee('Sync Runs');
});

it('fills the page with the current data from the database', function () {
    $data = dashboardData('hvcdp');

    expect(array_map('count', array_intersect_key($data, array_flip([
        'vcaSections', 'productFormNodes', 'constraintsList', 'strategicGoals', 'masterRecords', 'referenceLibrary', 'twgCalendarEvents', 'cropCalendarEvents',
    ]))))->toBe([
        'vcaSections' => 11, 'productFormNodes' => 9, 'constraintsList' => 12, 'strategicGoals' => 6,
        'masterRecords' => 20, 'referenceLibrary' => 11, 'twgCalendarEvents' => 6, 'cropCalendarEvents' => 7,
    ])
        ->and($data['office'])->toMatchArray(['id' => 'hvcdp', 'user' => 'TWG-HVCDP-05'])
        ->and($data['targetYear'])->toBe('2028')
        ->and($data['masterRecords'][0])->toMatchArray(['id' => 'B001', 'type' => 'Buyer', 'location' => 'Sto. Cristo, San Isidro, Nueva Ecija'])
        ->and($data['productFormNodes'][0]['parent'])->toBe('Harvested & Graded Tubers')
        ->and($data['productFormNodes'][3]['parent'])->toBe('Peeled, Sliced or Grated Ube, Cooked Mashed Ube / Puree')
        ->and($data['twgCalendarEvents'][1])->toMatchArray(['date' => 'Dec 1–18, 2026', 'iso' => '20261201', 'isoEnd' => '20261219'])
        ->and($data['priorityIds'])->toContain('P004', 'E039');
});

it('shows a change made in the database', function () {
    Actor::where('record_id', 'P004')->update(['organization' => 'Renamed Farm']);

    expect(collect(dashboardData()['masterRecords'])->firstWhere('id', 'P004')['org'])->toBe('Renamed Farm');
});

it('keeps record text from becoming part of the page', function () {
    Actor::where('record_id', 'P004')->update(['organization' => '"><script>alert(1)</script>']);

    $this->actingAs(account())->get('/')->assertDontSee('<script>alert(1)</script>', false);
    expect(collect(dashboardData('amad')['masterRecords'])->firstWhere('id', 'P004')['org'])->toBe('"><script>alert(1)</script>');
});

it('opens on an empty database', function () {
    foreach ([Actor::class, Section::class, ProductForm::class, VcaConstraint::class, Setting::class] as $model) {
        $model::query()->forceDelete();
    }

    $this->actingAs(account())->get('/')->assertOk();
});

it('has no inline handlers or outside script and font hosts', function () {
    $html = $this->actingAs(account())->get('/')->getContent();

    expect($html)->not->toMatch('/\son(click|change|submit|input)=/')
        ->not->toContain('cdn.tailwindcss.com')->not->toContain('fonts.googleapis.com');
});

it('exports the snapshot for editors, logs it, and refuses viewers', function () {
    $response = $this->actingAs(account('amad'))->get('/export/snapshot')->assertOk();
    $snapshot = json_decode($response->streamedContent(), true);

    expect($snapshot['masterRecords'])->toHaveCount(20)->and($snapshot['exportedBy'])->toContain('AMAD')
        ->and(Activity::where('event', 'export')->count())->toBe(1);

    $this->actingAs(account('plgu'))->get('/export/snapshot')->assertForbidden();
    $this->get('/')->assertDontSee('Export JSON Snapshot');
});

it('offers quick office selection on sign-in without any passcode', function () {
    account('hvcdp');

    $this->get('/login')->assertOk()->assertSee('Quick Office Select')
        ->assertSee('data-pick-office="TWG-HVCDP-05"', false)->assertDontSee('HVCDP2026');
});

<?php

use App\Models\Actor;
use App\Models\Channel;
use App\Models\CostScenario;
use App\Models\Office;
use App\Models\ProductForm;
use App\Models\ProvinceBaseline;
use App\Models\ScoringSession;
use App\Models\Section;
use App\Models\Setting;
use App\Models\User;
use App\Models\VcaConstraint;
use App\Services\CostingService;
use Database\Seeders\OfficeSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(OfficeSeeder::class);
    importTemplates();
});

/** The data the dashboard hands to its script. */
function dashboardData(string $office = 'iplan'): array
{
    // A test may already have signed this office in.
    $user = User::where('username', Office::DIRECTORY[$office][1])->first() ?? account($office);
    $html = test()->actingAs($user)->get('/')->assertOk()->getContent();
    preg_match('/id="vca-data" data-json="([^"]*)"/', $html, $match);

    return json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
}

it('shows the ten tabs of the prototype and nothing extra', function () {
    $this->actingAs(account())->get('/')->assertOk()
        ->assertSeeInOrder(['Overview &amp; Progress', 'I-VCA Sections (1–11)', 'Product Forms &amp; Maps', 'Costing &amp; RFP Engine', 'Masterlist', 'Player Profiles', 'Constraints &amp; Ranking', 'Vision &amp; Strategic Goals', 'Reference Library', 'VCA &amp; Harvest Calendar'], false)
        ->assertSee('Log New Field Data')
        ->assertDontSee('Sync now');
});

it('links to the pages outside the ten tabs only for offices that may open them', function (string $office, array $links, array $hidden) {
    $page = $this->actingAs(account($office))->get('/')->assertOk();

    foreach ($links as $route) {
        $page->assertSee('href="'.route($route).'"', false);
    }
    foreach ($hidden as $route) {
        $page->assertDontSee('href="'.route($route).'"', false);
    }
})->with([
    'admin' => ['iplan', ['map', 'admin.sync', 'admin.users', 'admin.audit', 'password.change'], []],
    'editor' => ['amad', ['map', 'admin.sync', 'password.change'], ['admin.users', 'admin.audit']],
    'viewer' => ['plgu', ['map', 'password.change'], ['admin.sync', 'admin.users', 'admin.audit']],
]);

it('hands the script full addresses, never bare paths, so saving works from a sub-folder such as /Bicol Ube I-VCA/public', function () {
    $urls = dashboardData()['urls'];

    expect($urls['score'])->toStartWith('http')->toEndWith('/dashboard/scores')
        ->and($urls['scenario'])->toStartWith('http')->toEndWith('/dashboard/scenarios')
        ->and($urls['actor'])->toStartWith('http')->toEndWith('/actors/RECORD');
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

it('builds the overview from the synced tabs and the masterlist', function () {
    $this->actingAs(account())->get('/')
        ->assertSeeInOrder(['PSA 2025 Baseline', '113.21 <span', '108.73 ha RSBSA'], false)
        ->assertSeeInOrder(['>Albay</td>', '>4.30</td>', '>54.66</td>', 'Profiled • KII Next</span>', '>Camarines Sur</td>'], false)
        ->assertSeeInOrder(['MC3: Interregional Supply', 'Active Lead'], false)
        ->assertSeeInOrder(['Lead Buyer Reference', '>4C Agri Farm</span>', '₱65–70<span'], false);

    $overview = dashboardData()['overview'];

    expect($overview['provinces'])->toHaveCount(6)
        ->and($overview['provinces'][0])->toMatchArray(['name' => 'Albay', 'rsbsa_ha' => 4.3, 'psa_volume_mt' => 54.66, 'profiles' => Actor::where('type', 'Producer')->where('province', 'Albay')->count(), 'status' => 'Profiled • KII Next'])
        ->and($overview['baseline'])->toMatchArray(['year' => 2025, 'psa_volume_mt' => 113.21, 'rsbsa_ha' => 108.73])
        ->and($overview['channels'])->toHaveCount(4)->and($overview['channels'][2])->toMatchArray(['code' => 'MC3', 'name' => 'Interregional Supply', 'status' => 'Active Lead'])
        ->and($overview['leadBuyer'])->toMatchArray(['id' => 'B001', 'price' => '₱65–70/kg', 'volume' => '40–50 MT/mo']);
});

it('shows a change to the baseline, channels or lead buyer without a code change', function () {
    ProvinceBaseline::where('province', 'Albay')->update(['psa_volume_mt' => 99.5, 'psa_area_ha' => 10, 'rsbsa_farmers' => 40]);
    Channel::where('channel', 'MC1')->update(['name' => 'Renamed Market']);
    Actor::where('record_id', 'B001')->update(['note' => 'Price not discussed yet.']);

    $this->actingAs(account())->get('/')
        ->assertSeeInOrder(['158.05 <span', '10.00 ha harvested vs. 108.73 ha RSBSA (40 farmers)'], false)
        ->assertSee('MC1: Renamed Market', false)
        ->assertDontSee('₱65–70<span', false);
    expect(dashboardData()['overview']['leadBuyer']['price'])->toBe('—');
});

it('saves a main-screen score in the office session, shows it again, and leaves the sheet and other offices alone', function () {
    $sheet = VcaConstraint::where('code', 'C1')->first();
    $this->actingAs(account('hvcdp'))->postJson('/dashboard/scores', ['constraint' => 'C1', 'criterion' => 'market', 'score' => 2])->assertOk();

    $session = ScoringSession::sole();
    $score = $session->scores->sole();
    expect($session->name)->toBe('Main screen')->and($session->office->code)->toBe('hvcdp')
        ->and($score->market)->toBe(2)->and($score->income)->toBe($sheet->income)
        ->and($sheet->fresh()->market)->toBe($sheet->market)
        ->and(collect(dashboardData('hvcdp')['constraintsList'])->firstWhere('id', 'C1')['market'])->toBe(2)
        ->and(collect(dashboardData('amad')['constraintsList'])->firstWhere('id', 'C1')['market'])->toBe($sheet->market)
        ->and(Activity::where('event', 'scoring')->count())->toBe(1);

    $this->actingAs(User::firstWhere('username', 'TWG-HVCDP-05'))->postJson('/dashboard/scores', ['constraint' => 'C1', 'criterion' => 'income', 'score' => 3])->assertOk();
    expect(ScoringSession::count())->toBe(1)->and($session->scores()->sole()->only(['market', 'income']))->toBe(['market' => 2, 'income' => 3]);
});

it('refuses a main-screen score that is invalid or not allowed', function (array $payload, int $status) {
    $this->actingAs(account('amad'))->postJson('/dashboard/scores', $payload)->assertStatus($status);
    expect(ScoringSession::count())->toBe(0);
})->with([
    'too high' => [['constraint' => 'C1', 'criterion' => 'market', 'score' => 6], 422],
    'not a number' => [['constraint' => 'C1', 'criterion' => 'market', 'score' => 'x'], 422],
    'unknown criterion' => [['constraint' => 'C1', 'criterion' => 'tier', 'score' => 3], 422],
    'unknown constraint' => [['constraint' => 'C99', 'criterion' => 'market', 'score' => 3], 404],
]);

it('saves a costing scenario from the main screen with the sheet-free defaults filled in', function () {
    $inputs = [...CostingService::DEFAULTS, 'farmgate_price' => 70];
    $this->actingAs(account('pmed'))->postJson('/dashboard/scenarios', ['inputs' => $inputs, 'stress' => true, 'name' => 'Low price'])->assertOk()->assertJson(['name' => 'Low price']);
    $this->postJson('/dashboard/scenarios', ['inputs' => $inputs])->assertOk();

    $named = CostScenario::where('name', 'Low price')->sole();
    expect($named->origin)->toBe('app')->and($named->stress)->toBeTrue()->and($named->farmgate_price)->toBe(70.0)
        ->and($named->office->code)->toBe('pmed')
        ->and(CostScenario::where('origin', 'app')->where('name', 'like', 'Main screen%')->count())->toBe(1)
        ->and(Activity::where('event', 'scenario')->count())->toBe(2);
});

it('refuses an invalid costing scenario', function (array $change) {
    $this->actingAs(account('pmed'))->postJson('/dashboard/scenarios', ['inputs' => [...CostingService::DEFAULTS, ...$change]])->assertUnprocessable();
    expect(CostScenario::where('origin', 'app')->count())->toBe(0);
})->with([
    'loss above 80' => [['loss_pct' => 90]],
    'negative cost' => [['labor' => -1]],
    'not a number' => [['setts' => 'a lot']],
]);

it('lets only the right roles save, and signs guests out of saving', function () {
    $scenario = ['inputs' => CostingService::DEFAULTS];
    $score = ['constraint' => 'C1', 'criterion' => 'market', 'score' => 2];

    $this->postJson('/dashboard/scores', $score)->assertUnauthorized();
    $this->postJson('/dashboard/scenarios', $scenario)->assertUnauthorized();

    $this->actingAs(account('plgu'))->postJson('/dashboard/scores', $score)->assertForbidden();
    $this->postJson('/dashboard/scenarios', $scenario)->assertForbidden();
    expect(dashboardData('plgu')['can'])->toBe(['score' => false, 'scenario' => false])
        ->and(dashboardData('iplan')['can'])->toBe(['score' => true, 'scenario' => true]);
});

it('keeps record text from becoming part of the page', function () {
    Actor::where('record_id', 'P004')->update(['organization' => '"><script>alert(1)</script>']);

    $this->actingAs(account())->get('/')->assertDontSee('<script>alert(1)</script>', false);
    expect(collect(dashboardData('amad')['masterRecords'])->firstWhere('id', 'P004')['org'])->toBe('"><script>alert(1)</script>');
});

it('opens on an empty database', function () {
    foreach ([Actor::class, Section::class, ProductForm::class, VcaConstraint::class, Setting::class, ProvinceBaseline::class, Channel::class] as $model) {
        $model::query()->forceDelete();
    }

    $this->actingAs(account())->get('/')->assertOk();
    expect(dashboardData()['overview'])->toMatchArray(['leadBuyer' => null, 'channels' => []])
        ->and(dashboardData()['overview']['baseline']['psa_volume_mt'])->toEqual(0);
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

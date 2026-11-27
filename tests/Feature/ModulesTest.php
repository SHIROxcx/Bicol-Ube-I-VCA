<?php

use App\Livewire\Constraints;
use App\Livewire\Costing;
use App\Livewire\Masterlist;
use App\Models\Actor;
use App\Models\CostScenario;
use App\Models\KiiVerification;
use App\Models\Office;
use App\Models\ProductForm;
use App\Models\ScoringSession;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SyncRun;
use App\Models\User;
use App\Models\VcaConstraint;
use App\Services\Sheets\SheetReader;
use Database\Seeders\OfficeSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\ArraySheetReader;

beforeEach(function () {
    $this->seed(OfficeSeeder::class);
    importTemplates();
});

it('shows every module to every role', function (string $office, string $url) {
    $this->actingAs(account($office))->get($url)->assertOk();
})->with(['iplan', 'hvcdp', 'plgu'])->with([
    '/', '/overview', '/sections', '/product-forms', '/product-forms?node=PF-04', '/costing', '/masterlist', '/profiles', '/actors/P004',
    '/constraints', '/vision', '/references', '/calendar', '/map',
]);

it('shows every module on an empty database', function (string $url) {
    foreach ([Actor::class, Section::class, ProductForm::class, VcaConstraint::class] as $model) {
        $model::query()->forceDelete();
    }
    Setting::query()->forceDelete();

    $this->actingAs(account())->get($url)->assertOk();
})->with(['/', '/sections', '/product-forms', '/costing', '/masterlist', '/profiles', '/constraints', '/vision', '/calendar', '/map']);

it('computes the overview from the database', function () {
    $this->actingAs(account())->get('/overview')->assertOk()
        ->assertSeeInOrder(['Masterlist Entries', '20', '7 Buyer', '9 Producer', '4 Earlier Lead'])
        ->assertSee('38%') // average of the eleven section percentages
        ->assertSee('Interregional Supply')
        ->assertSee('Masbate');
});

it('shows sheet text escaped', function () {
    Actor::where('record_id', 'P004')->update(['organization' => '<script>alert(1)</script>']);

    $this->actingAs(account())->get('/profiles')->assertDontSee('<script>alert(1)</script>', false)->assertSee('<script>alert(1)</script>');
});

it('filters and searches the masterlist on the server', function () {
    Livewire::actingAs(account())->test(Masterlist::class)
        ->assertSee('Green Thumb')
        ->set('type', 'Buyer')->assertSee('4C Agri Farm')->assertDontSee('Green Thumb')
        ->set('type', '')->set('province', 'Sorsogon')->assertSee('Green Thumb')->assertDontSee('4C Agri Farm Products')
        ->set('province', '')->set('stage', 'Field Verified')->assertSee('LGU Naga City Nursery')->assertDontSee('Green Thumb')
        ->set('stage', '')->set('search', 'Forturo')->assertSee('Forturo Foods')->assertDontSee('Green Thumb');
});

it('exports the filtered masterlist as CSV and logs it', function () {
    Actor::where('record_id', 'P004')->update(['note' => '=HYPERLINK("http://bad")']);

    $response = $this->actingAs(account('amad'))->get('/masterlist/export?province=Sorsogon')->assertOk();
    $csv = $response->streamedContent();

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($csv)->toContain('record_id')->toContain('P004')->toContain("'=HYPERLINK")->not->toContain('B001')
        ->and(Activity::where('event', 'export')->sole()->properties['rows'])->toBe(1);
});

it('allows each action only to the right roles', function (string $office, string $method, string $url, int $status) {
    $this->actingAs(account($office))->call($method, $url)->assertStatus($status);
})->with([
    ['plgu', 'POST', '/sync', 403], ['hvcdp', 'POST', '/sync', 302],
    ['plgu', 'GET', '/masterlist/export', 403], ['hvcdp', 'GET', '/masterlist/export', 200],
    ['plgu', 'GET', '/admin/sync', 403], ['hvcdp', 'GET', '/admin/sync', 200], ['iplan', 'GET', '/admin/sync', 200],
    ['hvcdp', 'GET', '/admin/users', 403], ['iplan', 'GET', '/admin/users', 200],
    ['hvcdp', 'GET', '/admin/audit', 403], ['iplan', 'GET', '/admin/audit', 200],
    ['plgu', 'POST', '/actors/P001/verify', 302],
    ['plgu', 'POST', '/map/hazards', 403], ['hvcdp', 'POST', '/map/hazards', 403],
    ['amia', 'POST', '/map/hazards', 302], ['iplan', 'POST', '/map/hazards', 302],
    ['hvcdp', 'DELETE', '/actors/P001/verify', 403],
]);

it('syncs on demand', function () {
    $this->actingAs($user = account('pmed'))->post('/sync')->assertSessionHas('status');

    $run = SyncRun::latest('id')->first();
    expect([$run->triggered_via, $run->triggered_by])->toBe(['manual', $user->id]);
});

it('shows bad rows with their row and column', function () {
    app()->instance(SheetReader::class, new ArraySheetReader(['Sections' => [[
        'section_id' => 'S1', 'number' => '1', 'title' => 'Intro', 'status' => 'Nearly', 'percent' => '10',
    ]]]));
    $this->actingAs(account())->post('/sync');

    $this->get('/admin/sync')->assertSee('Sections')->assertSee('status')->assertSee('Nearly');
});

it('records a KII verification once, keeps the evidence stage, and lets an admin revoke it', function () {
    $this->actingAs(account('plgu'));
    $this->post('/actors/P004/verify', ['remarks' => 'Visited']);
    $this->post('/actors/P004/verify');

    expect(KiiVerification::count())->toBe(1)
        ->and(Actor::where('record_id', 'P004')->sole()->evidence_stage)->toBe('Sample Tested')
        ->and(Activity::where('event', 'kii')->count())->toBe(1);
    $this->get('/actors/P004')->assertSee('KII verified')->assertSee('Visited');

    $this->actingAs(account('iplan'))->delete('/actors/P004/verify')->assertRedirect();
    expect(Actor::where('record_id', 'P004')->sole()->activeVerification)->toBeNull();
});

it('calculates costing live and applies the stress test', function () {
    Livewire::actingAs(account('plgu'))->test(Costing::class)
        ->assertSee('8,000 kg')->assertSee('₱27.50/kg')->assertSee('₱300,000')->assertSee('136.4%')
        ->set('stress', true)->assertSee('6,400 kg')->assertSee('₱34.38/kg')
        ->call('resetDefaults')->assertSee('8,000 kg');
});

it('saves cost scenarios for editors only', function () {
    Livewire::actingAs(account('plgu'))->test(Costing::class)->set('name', 'x')->call('save')->assertForbidden();

    Livewire::actingAs(account('research'))->test(Costing::class)
        ->call('save')->assertHasErrors('name')
        ->set('inputs.farmgate_price', 80)->set('name', 'Higher price')->call('save')->assertHasNoErrors();

    $scenario = CostScenario::where('origin', 'app')->sole();
    expect([$scenario->name, $scenario->farmgate_price])->toBe(['Higher price', 80.0]);

    Livewire::actingAs(account('iplan'))->test(Costing::class)->call('load', $scenario->id)->assertSet('inputs.farmgate_price', 80.0);
});

it('rejects impossible costing inputs when saving', function () {
    Livewire::actingAs(account())->test(Costing::class)->set('name', 'Bad')->set('inputs.loss_pct', 95)->call('save')->assertHasErrors('inputs.loss_pct');
});

it('ranks constraints from the sheet and from a scoring session without changing the sheet', function () {
    $editor = account('hvcdp');
    $page = Livewire::actingAs($editor)->test(Constraints::class)
        ->assertSeeHtmlInOrder(['data-code="C1"', 'data-code="C2"'])
        ->set('sort', 'rank')->assertSeeHtmlInOrder(['data-code="C1"', 'data-code="C3"', 'data-code="C5"', 'data-code="C2"', 'data-code="C12"'])
        ->set('sessionName', 'April validation')->call('createSession');

    $session = ScoringSession::sole();
    $c9 = VcaConstraint::where('code', 'C9')->sole();
    $page->assertSet('sessionId', $session->id)
        ->call('score', $c9->id, 'market', 5)->call('score', $c9->id, 'income', 5)
        ->call('score', $c9->id, 'resilience', 5)->call('score', $c9->id, 'feasibility', 5)
        ->assertSeeHtmlInOrder(['data-code="C9"', 'data-code="C1"']);

    expect($c9->fresh()->market)->toBe(4)->and($session->scores()->sole()->market)->toBe(5);
    $page->call('score', $c9->id, 'market', 9)->assertHasErrors();
});

it('lets viewers see rankings but not score', function () {
    Livewire::actingAs(account('plgu'))->test(Constraints::class)->set('sessionName', 'x')->call('createSession')->assertForbidden();
});

it('lets only the office that opened a session, or an admin, score it', function () {
    $session = ScoringSession::create(['name' => 'AMAD', 'office_id' => account('amad')->office_id, 'created_by' => User::first()->id]);
    $id = VcaConstraint::first()->id;

    Livewire::actingAs(account('hvcdp'))->test(Constraints::class)->set('sessionId', $session->id)->call('score', $id, 'market', 3)->assertForbidden();
    Livewire::actingAs(account('iplan'))->test(Constraints::class)->set('sessionId', $session->id)->call('score', $id, 'market', 3)->assertHasNoErrors();
});

it('builds calendar links from real dates, with an exclusive end', function () {
    $this->actingAs(account())->get('/calendar')->assertSee('dates=20261201%2F20261219', false)->assertSee('Mar–May 2027');
});

it('lets the admin create, reset, unlock and deactivate accounts', function () {
    $this->actingAs(account('iplan'));
    $office = Office::where('code', 'amad')->sole();

    $this->post('/admin/users', ['office_id' => $office->id, 'name' => 'AMAD second', 'username' => 'TWG-AMAD-02', 'role' => 'editor'])
        ->assertSessionHas('passcode');
    $user = User::where('username', 'TWG-AMAD-02')->sole();
    expect($user->must_change_password)->toBeTrue()->and($user->hasRole('editor'))->toBeTrue()
        ->and(Hash::check(session('passcode'), $user->password))->toBeTrue();

    $user->update(['locked_until' => now()->addHour(), 'must_change_password' => false]);
    $this->post("/admin/users/{$user->id}/passcode")->assertSessionHas('passcode');
    expect($user->fresh()->isLocked())->toBeFalse()->and($user->fresh()->must_change_password)->toBeTrue();

    $this->patch("/admin/users/{$user->id}", ['is_active' => 0]);
    expect($user->fresh()->is_active)->toBeFalse()->and(Activity::where('event', 'user')->count())->toBe(3);
});

it('does not let an admin deactivate their own account', function () {
    $admin = account('iplan');

    $this->actingAs($admin)->patch("/admin/users/{$admin->id}", ['is_active' => 0])->assertSessionHasErrors();
    expect($admin->fresh()->is_active)->toBeTrue();
});

it('lets the admin rename an office', function () {
    $office = Office::where('code', 'amia')->sole();

    $this->actingAs(account('iplan'))->patch("/admin/offices/{$office->id}", ['name' => 'AMIA Office', 'role_label' => 'CRVA', 'lead' => 'Focal']);

    expect($office->fresh()->name)->toBe('AMIA Office');
});

it('does not let an admin reset their own passcode and lose the session', function () {
    $admin = account('iplan');

    $this->actingAs($admin)->post("/admin/users/{$admin->id}/passcode")->assertSessionHasErrors('user')->assertSessionMissing('passcode');
    expect(Hash::check('password', $admin->fresh()->password))->toBeTrue();
});

it('goes back to the official scores when no session is chosen', function () {
    Livewire::actingAs(account())->test(Constraints::class)
        ->set('sessionName', 'Workshop')->call('createSession')->set('sessionId', '')->assertSet('sessionId', null)->assertOk();
});

<?php

use Database\Seeders\OfficeSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => $this->seed(OfficeSeeder::class));

function signIn(string $username, string $password = 'password')
{
    return test()->post('/login', ['username' => $username, 'password' => $password]);
}

it('lists the offices on the sign-in page without any passcode', function () {
    account('hvcdp');

    $this->get('/login')->assertOk()->assertSee('DA-RFO 5 — HVCDP')->assertSee('TWG-HVCDP-05')
        ->assertDontSee('Demo')->assertDontSee('HVCDP2026');
});

it('signs an office in and records it', function () {
    $user = account('hvcdp');

    signIn($user->username)->assertRedirect(route('overview'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(Activity::where('event', 'login')->count())->toBe(1);
});

it('answers a wrong passcode and an unknown account the same way', function () {
    account('hvcdp');
    $message = 'The user ID or passcode is incorrect.';

    signIn('TWG-HVCDP-05', 'nope')->assertSessionHasErrors(['username' => $message]);
    signIn('TWG-NOBODY', 'nope')->assertSessionHasErrors(['username' => $message]);
    $this->assertGuest();
    expect(Activity::where('event', 'login_failed')->count())->toBe(2);
});

it('allows five attempts a minute', function () {
    $user = account();
    foreach (range(1, 5) as $try) {
        signIn($user->username, 'wrong');
    }

    signIn($user->username)->assertSessionHasErrors('username');
    $this->assertGuest();

    $this->travel(61)->seconds();
    signIn($user->username);
    $this->assertAuthenticated();
});

it('locks the account for 30 minutes after ten straight failures', function () {
    $user = account();
    foreach (range(1, 10) as $try) {
        signIn($user->username, 'wrong');
        $this->travel(13)->seconds();
    }
    $this->travel(61)->seconds();

    signIn($user->username)->assertSessionHasErrors('username');
    $this->assertGuest();
    expect($user->fresh()->isLocked())->toBeTrue()->and(Activity::where('event', 'lockout')->count())->toBe(1);

    $this->travel(30)->minutes();
    signIn($user->username);
    $this->assertAuthenticated();
});

it('rejects a deactivated account', function () {
    $user = account('amad', ['is_active' => false]);

    signIn($user->username);

    $this->assertGuest();
});

it('signs out a session whose account was deactivated', function () {
    $user = account('amad');
    $this->actingAs($user)->get('/')->assertOk();
    $user->update(['is_active' => false]);

    $this->get('/')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('makes a new account change its passcode before anything else', function () {
    $user = account('pmed', ['must_change_password' => true]);
    $this->actingAs($user);

    $this->get('/')->assertRedirect(route('password.change'));
    $this->get('/masterlist')->assertRedirect(route('password.change'));
    $this->get('/password/change')->assertOk();

    $this->put('/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertSessionHasErrors('password');
    $this->put('/password', ['current_password' => 'password', 'password' => 'Ube-Harvest-2027', 'password_confirmation' => 'Ube-Harvest-2027'])
        ->assertRedirect(route('overview'));

    expect($user->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('Ube-Harvest-2027', $user->fresh()->password))->toBeTrue()
        ->and(Activity::where('event', 'password')->count())->toBe(1);
    $this->get('/')->assertOk();
});

it('has no registration or email reset', function (string $url) {
    $this->get($url)->assertNotFound();
})->with(['/register', '/forgot-password']);

it('sends guests to the sign-in page', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/', '/masterlist', '/masterlist/export', '/map', '/map/actors.geojson', '/admin/users', '/admin/audit']);

it('sends security headers', function () {
    $response = $this->get('/login')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")->toContain('https://tile.openstreetmap.org')->not->toContain('unsafe-eval');
});

it('signs out and records it', function () {
    $this->actingAs(account())->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
    expect(Activity::where('event', 'logout')->count())->toBe(1);
});

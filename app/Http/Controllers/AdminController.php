<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\SyncRun;
use App\Models\User;
use App\Support\Audit;
use Database\Seeders\OfficeSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AdminController extends Controller
{
    public function users(): View
    {
        return view('admin.users', [
            'users' => User::with('office', 'roles')->orderBy('office_id')->orderBy('username')->get(),
            'offices' => Office::orderBy('id')->get(),
            'roles' => array_keys(OfficeSeeder::ROLES),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'office_id' => ['required', Rule::exists('offices', 'id')],
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users')],
            'role' => ['required', Rule::in(array_keys(OfficeSeeder::ROLES))],
        ]);

        $passcode = Str::password(12, symbols: false);
        $user = User::create([...collect($data)->except('role')->all(), 'password' => $passcode, 'must_change_password' => true]);
        $user->assignRole($data['role']);
        if ($user->office->code === 'amia') {
            $user->givePermissionTo('maps.upload');
        }
        Audit::log('user', "Created account {$user->username} ({$data['role']})", $user);

        return back()->with(['status' => "Account {$user->username} created.", 'passcode' => $passcode, 'passcode_for' => $user->username]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'unlock' => ['sometimes', 'boolean'],
            'role' => ['sometimes', Rule::in(array_keys(OfficeSeeder::ROLES))],
        ]);

        // An admin cannot remove their own access, so there is always a way back in.
        if ($user->is($request->user()) && (isset($data['role']) || (isset($data['is_active']) && ! $data['is_active']))) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account or change your own role.']);
        }

        if (isset($data['is_active'])) {
            $user->update(['is_active' => $data['is_active']]);
        }
        if (! empty($data['unlock'])) {
            $user->update(['failed_logins' => 0, 'locked_until' => null]);
        }
        if (isset($data['role'])) {
            $user->syncRoles($data['role']);
        }
        Audit::log('user', "Updated account {$user->username}", $user, ['changes' => $data]);

        return back()->with('status', "Account {$user->username} updated.");
    }

    public function resetPasscode(Request $request, User $user): RedirectResponse
    {
        // Resetting your own passcode would sign you out before you could read the new one.
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Use "Change passcode" for your own account.']);
        }

        $passcode = Str::password(12, symbols: false);
        $user->update(['password' => $passcode, 'must_change_password' => true, 'failed_logins' => 0, 'locked_until' => null]);
        Audit::log('user', "Reset the passcode of {$user->username}", $user);

        return back()->with(['status' => "Passcode reset for {$user->username}.", 'passcode' => $passcode, 'passcode_for' => $user->username]);
    }

    public function updateOffice(Request $request, Office $office): RedirectResponse
    {
        $office->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role_label' => ['nullable', 'string', 'max:255'],
            'lead' => ['nullable', 'string', 'max:255'],
        ]));
        Audit::log('office', "Updated office {$office->code}", $office);

        return back()->with('status', "{$office->name} updated.");
    }

    public function sync(Request $request): View
    {
        $runs = SyncRun::with('user.office')->latest('id')->paginate(15);
        $selected = $request->integer('run') ? SyncRun::findOrFail($request->integer('run')) : SyncRun::latest('id')->first();

        return view('admin.sync', [
            'runs' => $runs,
            'selected' => $selected,
            'errors_' => $selected?->errors()->orderByRaw("severity = 'warning'")->orderBy('id')->limit(500)->get() ?? collect(),
        ]);
    }

    public function audit(Request $request): View
    {
        $event = $request->string('event')->toString();

        return view('admin.audit', [
            'entries' => Activity::with('causer.office')->when($event, fn ($q) => $q->where('event', $event))
                ->latest('id')->paginate(30)->withQueryString(),
            'events' => Activity::whereNotNull('event')->distinct()->orderBy('event')->pluck('event'),
            'event' => $event,
        ]);
    }
}

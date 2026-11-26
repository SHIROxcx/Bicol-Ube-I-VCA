<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::min(10)->letters()->numbers(), 'confirmed', 'different:current_password'],
        ]);

        // Signs out other sessions of the shared account and re-hashes this one.
        $request->user()->update(['password' => $validated['password'], 'must_change_password' => false]);
        Auth::login($request->user());
        $request->session()->regenerate();
        Audit::log('password', 'Changed the account passcode', $request->user());

        return redirect()->route('overview')->with('status', 'Passcode changed.');
    }
}

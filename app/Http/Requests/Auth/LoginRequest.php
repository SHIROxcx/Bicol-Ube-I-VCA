<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * Five attempts a minute per account and address; ten straight failures lock the account.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $key = Str::transliterate(Str::lower($this->string('username')).'|'.$this->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->refuse('Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');
        }
        RateLimiter::hit($key, 60);

        $account = User::where('username', $this->input('username'))->first();

        if ($account?->isLocked()) {
            $this->refuse('This account is temporarily locked. Try again later or ask the I-PLAN administrator.');
        }

        if (! Auth::attempt([...$this->only('username', 'password'), 'is_active' => true])) {
            Audit::log('login_failed', 'Failed sign-in for '.$this->input('username'), $account);
            if ($account) {
                $this->countFailure($account);
            }
            $this->refuse('The user ID or passcode is incorrect.');
        }

        RateLimiter::clear($key);
        $this->user()->update(['failed_logins' => 0, 'locked_until' => null, 'last_login_at' => now()]);
        Audit::log('login', 'Signed in', $this->user());
    }

    private function countFailure(User $account): void
    {
        $failures = $account->failed_logins + 1;

        if ($failures < config('ivca.login.lock_after')) {
            $account->update(['failed_logins' => $failures]);

            return;
        }

        $minutes = config('ivca.login.lock_minutes');
        $account->update(['failed_logins' => 0, 'locked_until' => now()->addMinutes($minutes)]);
        Audit::log('lockout', "Account {$account->username} locked for {$minutes} minutes", $account);
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['username' => $message]);
    }
}

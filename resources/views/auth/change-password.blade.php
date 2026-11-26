<x-layouts.auth title="Change passcode">
    <h1 class="text-xl font-bold text-slate-900">Change your office passcode</h1>
    <p class="text-sm text-slate-500 mt-1 mb-6">
        {{ auth()->user()->office->name }}. Use at least 10 characters with letters and numbers, then share it only with your office.
    </p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        @foreach (['current_password' => ['Current passcode', 'current-password'], 'password' => ['New passcode', 'new-password'], 'password_confirmation' => ['Repeat new passcode', 'new-password']] as $name => [$label, $autocomplete])
            <div>
                <label for="{{ $name }}" class="label">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="password" required autocomplete="{{ $autocomplete }}" class="field !py-3 !text-sm"
                       @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                @error($name) <p id="{{ $name }}-error" class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <button class="w-full rounded-xl bg-ube-700 hover:bg-ube-800 text-white font-semibold py-3 text-sm">Save new passcode</button>
    </form>

    <div class="mt-4 flex justify-between text-xs">
        @unless (auth()->user()->must_change_password)
            <a href="{{ route('overview') }}" class="font-semibold text-ube-700 hover:underline">Back to the dashboard</a>
        @endunless
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="font-semibold text-slate-600 hover:underline">Sign out</button></form>
    </div>
</x-layouts.auth>

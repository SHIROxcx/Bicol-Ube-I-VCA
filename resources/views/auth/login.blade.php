<x-layouts.auth title="Office sign-in">
    <h1 class="text-xl font-bold text-slate-900">Office Sign-In</h1>
    <p class="text-sm text-slate-500 mt-1 mb-6">Select your TWG office and enter your assigned passcode.</p>

    @if (session('status'))
        <p class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-xs font-medium text-emerald-800" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label for="username" class="label uppercase tracking-wider">TWG Office / Division</label>
            <select id="username" name="username" class="field !py-3 !text-sm bg-slate-50" data-user-id-source required>
                @forelse ($accounts as $account)
                    <option value="{{ $account->username }}" @selected(old('username') === $account->username)>{{ $account->office->name }} ({{ $account->office->role_label }})</option>
                @empty
                    <option value="">No accounts yet: run the database seeder</option>
                @endforelse
            </select>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="user-id" class="label uppercase tracking-wider">Office User ID</label>
                <input id="user-id" type="text" readonly value="{{ old('username', $accounts->first()?->username) }}" class="field !py-3 !text-sm bg-slate-100 font-mono">
            </div>
            <div>
                <label for="password" class="label uppercase tracking-wider">Assigned Passcode</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter office passcode" class="field !py-3 !text-sm">
            </div>
        </div>
        @error('username')
            <p class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs font-medium text-rose-700" role="alert">{{ $message }}</p>
        @enderror
        <button class="w-full rounded-xl bg-ube-700 hover:bg-ube-800 text-white font-semibold py-3.5 px-4 text-sm shadow-md transition">Access Internal TWG Database</button>
    </form>
    <p class="mt-6 text-[11px] text-slate-500">Passcodes are issued by the I-PLAN administrator. There is no self-registration.</p>
</x-layouts.auth>

<x-layouts.app>
    <div class="space-y-6">
        @if (session('passcode'))
            <p class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-sm text-amber-900" role="alert">
                One-time passcode for <strong>{{ session('passcode_for') }}</strong>:
                <code class="font-mono font-bold bg-white px-2 py-0.5 rounded">{{ session('passcode') }}</code>.
                Copy it now: it is not shown again, and it must be changed at first sign-in.
            </p>
        @endif

        <x-card title="Office accounts">
            <div class="overflow-x-auto">
                <table class="vca-table">
                    <thead><tr><th scope="col">User ID</th><th scope="col">Office</th><th scope="col">Role</th><th scope="col">State</th><th scope="col">Last sign-in</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($users as $account)
                        <tr>
                            <td class="font-mono font-bold">{{ $account->username }}<p class="font-sans font-normal text-slate-500">{{ $account->name }}</p></td>
                            <td>{{ $account->office->name }}</td>
                            <td>
                                @if ($account->is(auth()->user()))
                                    {{ $account->roles->pluck('name')->join(', ') }}
                                @else
                                    <form method="POST" action="{{ route('admin.users.update', $account) }}" class="flex gap-1">
                                        @csrf @method('PATCH')
                                        <select name="role" aria-label="Role of {{ $account->username }}" class="rounded-lg border-slate-300 py-1 text-xs">
                                            @foreach ($roles as $role)<option value="{{ $role }}" @selected($account->hasRole($role))>{{ $role }}</option>@endforeach
                                        </select>
                                        <x-button variant="secondary">Set</x-button>
                                    </form>
                                @endif
                            </td>
                            <td>{{ ! $account->is_active ? 'Deactivated' : ($account->isLocked() ? 'Locked' : ($account->must_change_password ? 'Awaiting first sign-in' : 'Active')) }}</td>
                            <td>{{ $account->last_login_at?->format('M j, Y g:i A') ?? 'Never' }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @if ($account->is(auth()->user()))
                                        <a href="{{ route('password.change') }}" class="text-xs font-semibold text-ube-700 hover:underline py-2">Change passcode</a>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.passcode', $account) }}" data-confirm="Reset the passcode of {{ $account->username }}? The current one stops working.">
                                            @csrf <x-button variant="secondary">Reset passcode</x-button>
                                        </form>
                                    @endif
                                    @if ($account->isLocked())
                                        <form method="POST" action="{{ route('admin.users.update', $account) }}">@csrf @method('PATCH')<input type="hidden" name="unlock" value="1"><x-button variant="secondary">Unlock</x-button></form>
                                    @endif
                                    @unless ($account->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.users.update', $account) }}">
                                            @csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}">
                                            <x-button :variant="$account->is_active ? 'danger' : 'secondary'">{{ $account->is_active ? 'Deactivate' : 'Activate' }}</x-button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-5 pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                @csrf
                <div><label for="new-office" class="label">Office</label><select id="new-office" name="office_id" class="field">@foreach ($offices as $office)<option value="{{ $office->id }}">{{ $office->name }}</option>@endforeach</select></div>
                <div><label for="new-name" class="label">Account name</label><input id="new-name" name="name" value="{{ old('name') }}" required maxlength="100" class="field"></div>
                <div><label for="new-username" class="label">User ID</label><input id="new-username" name="username" value="{{ old('username') }}" required maxlength="60" class="field"></div>
                <div><label for="new-role" class="label">Role</label><select id="new-role" name="role" class="field">@foreach ($roles as $role)<option value="{{ $role }}" @selected($role === 'viewer')>{{ $role }}</option>@endforeach</select></div>
                <div><x-button>Create account</x-button></div>
            </form>
        </x-card>

        <x-card title="Offices">
            <div class="space-y-3">
                @foreach ($offices as $office)
                    <form method="POST" action="{{ route('admin.offices.update', $office) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 items-end">
                        @csrf @method('PATCH')
                        <div><label for="o-name-{{ $office->id }}" class="label">{{ strtoupper($office->code) }} name</label><input id="o-name-{{ $office->id }}" name="name" value="{{ $office->name }}" required class="field"></div>
                        <div><label for="o-role-{{ $office->id }}" class="label">Role label</label><input id="o-role-{{ $office->id }}" name="role_label" value="{{ $office->role_label }}" class="field"></div>
                        <div><label for="o-lead-{{ $office->id }}" class="label">Lead</label><input id="o-lead-{{ $office->id }}" name="lead" value="{{ $office->lead }}" class="field"></div>
                        <div><x-button variant="secondary">Save</x-button></div>
                    </form>
                @endforeach
            </div>
        </x-card>
    </div>
</x-layouts.app>

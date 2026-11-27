<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Bicol Ube I-VCA | Office Sign-In</title>
  @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased selection:bg-ube-200 selection:text-ube-900">

  @if (session('status'))
    <div role="status" class="fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-xl shadow-lg text-xs font-semibold bg-slate-800 text-white">{{ session('status') }}</div>
  @endif

  <!-- ==================== LOGIN SCREEN (PRIVATE OFFICE ACCESS) ==================== -->
  <section id="login-screen" class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-ube-900 via-ube-800 to-slate-900">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 border border-white/10">
      
      <!-- Left Institutional Panel -->
      <div class="lg:col-span-5 bg-gradient-to-b from-ube-800 to-ube-900 text-white p-8 flex flex-col justify-between">
        <div>
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold tracking-wide text-ube-100 mb-6">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            INTERNAL TWG SECURE PORTAL
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
            Bicol Regional Ube I-VCA Database
          </h1>
          <p class="mt-3 text-sm text-ube-100/85 leading-relaxed">
            Centralized, role-based workspace for the DA-RFO 5 Technical Working Group (HVCDP-funded, PRDP RPCO 5 I-PLAN technical assistance).
          </p>

          <div class="mt-8 space-y-3 text-xs text-ube-100/90">
            <div class="flex items-start gap-3 bg-white/5 p-3 rounded-xl border border-white/10">
              <span class="text-emerald-300 font-bold mt-0.5">01</span>
              <div>
                <p class="font-semibold text-white">PRDP Scale-Up I-VCA Aligned</p>
                <p class="text-ube-100/75 mt-0.5">Sections 1–11, MC1–MC4 channels, Cost &amp; Return, RFP, and CRVA risk tracking.</p>
              </div>
            </div>
            <div class="flex items-start gap-3 bg-white/5 p-3 rounded-xl border border-white/10">
              <span class="text-emerald-300 font-bold mt-0.5">02</span>
              <div>
                <p class="font-semibold text-white">Office-Level Access Control</p>
                <p class="text-ube-100/75 mt-0.5">Unique office logins with audit trails separating raw leads from field-verified data.</p>
              </div>
            </div>
            <div class="flex items-start gap-3 bg-white/5 p-3 rounded-xl border border-white/10">
              <span class="text-emerald-300 font-bold mt-0.5">03</span>
              <div>
                <p class="font-semibold text-white">Target Release: May 2027</p>
                <p class="text-ube-100/75 mt-0.5">Regional Stakeholder Reference (Full Draft: Mar 2027 | Validation: Apr 2027).</p>
              </div>
            </div>
          </div>
        </div>

        <div class="mt-8 pt-4 border-t border-white/10 text-[11px] text-ube-200/70">
          DA Regional Field Office 5 • San Agustin, Pili, Camarines Sur<br />
          Data Privacy Act of 2012 (RA 10173) Compliant Internal Workspace
        </div>
      </div>

      <!-- Right Login Form Panel -->
      <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center bg-white">
        <div class="mb-6">
          <h2 class="text-xl font-bold text-slate-900">Office Sign-In</h2>
          <p class="text-sm text-slate-500 mt-1">Select your TWG office and enter your assigned passcode.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
          <div>
            <label for="office-select" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">TWG Office / Division</label>
            <select id="office-select" name="username" required data-user-id-source class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 focus:border-ube-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-ube-200 transition">
              @forelse ($accounts as $account)
                <option value="{{ $account->username }}" @selected(old('username') === $account->username)>{{ $account->office->name }} ({{ $account->office->role_label }})</option>
              @empty
                <option value="">No accounts yet: run the database seeder</option>
              @endforelse
            </select>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="user-id" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Office User ID</label>
              <input id="user-id" type="text" readonly value="{{ old('username', $accounts->first()?->username) }}" class="w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm font-mono text-slate-700 focus:outline-none" />
            </div>
            <div>
              <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Assigned Passcode</label>
              <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter office passcode" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 focus:border-ube-600 focus:outline-none focus:ring-2 focus:ring-ube-200" />
            </div>
          </div>

          @error('username')
            <div role="alert" class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs font-medium text-rose-700">{{ $message }}</div>
          @enderror

          <button type="submit" class="w-full rounded-xl bg-ube-700 hover:bg-ube-800 active:scale-[0.99] text-white font-semibold py-3.5 px-4 text-sm shadow-md shadow-ube-700/20 transition flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            Access Internal TWG Database
          </button>
          @csrf
        </form>

        <!-- Quick office select -->
        <div class="mt-6 rounded-2xl bg-slate-50 border border-slate-200 p-4">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold uppercase tracking-wider text-ube-700">Quick Office Select (Click to Auto-Fill ID)</span>
            <span class="text-[11px] text-slate-500">Role-Based Access Preview</span>
          </div>
          <div class="flex flex-wrap gap-2">
            @foreach ($accounts as $account)
              <button type="button" data-pick-office="{{ $account->username }}" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-ube-500 hover:bg-ube-50 text-[11px] font-semibold text-slate-700 transition">{{ strtoupper($account->office->code) }}</button>
            @endforeach
          </div>
          <p class="text-[11px] text-slate-500 mt-2.5">
            In production, each office receives a unique private credential issued via the Regional Special Order Secretariat.
          </p>
        </div>
      </div>
    </div>
  </section>

</body>
</html>

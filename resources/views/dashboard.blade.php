{{-- Replica of the TWG prototype dashboard. Its behaviour is in resources/js/dashboard.js. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Bicol Ube I-VCA | Internal TWG Database &amp; Command Center</title>
  @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased selection:bg-ube-200 selection:text-ube-900">

  <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

  <div id="vca-data" data-json="{{ json_encode($data) }}" hidden></div>
  <form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>

  <!-- ==================== MAIN APPLICATION SHELL ==================== -->
  <div id="app-shell" class="min-h-screen flex flex-col lg:flex-row bg-slate-50">

    <!-- Mobile Top Bar -->
    <header class="lg:hidden sticky top-0 z-30 bg-ube-800 text-white px-4 py-3 flex items-center justify-between shadow-md">
      <div class="flex items-center gap-2.5">
        <button id="mobile-menu-btn" class="p-2 rounded-lg bg-white/10 hover:bg-white/20 transition" aria-label="Toggle Menu">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <div>
          <p class="text-sm font-bold leading-tight">Bicol Ube I-VCA</p>
          <p id="mobile-office-label" class="text-[11px] text-ube-200"></p>
        </div>
      </div>
      <button data-click="logout" class="text-xs font-semibold bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg transition">Sign Out</button>
    </header>

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="hidden fixed inset-0 bg-slate-900/50 z-30 lg:hidden"></div>

    <!-- Sidebar Navigation -->
    <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-72 bg-slate-900 text-slate-200 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shadow-xl">
      <div class="overflow-y-auto p-5">
        <!-- Brand -->
        <div class="flex items-center gap-3 pb-5 border-b border-slate-800">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-ube-500 to-ube-700 flex items-center justify-center text-white font-extrabold text-sm shadow-inner">
            V5
          </div>
          <div>
            <h1 class="text-sm font-bold text-white leading-tight">Bicol Ube I-VCA</h1>
            <p class="text-[11px] text-slate-400">DA-RFO 5 Internal TWG DB</p>
          </div>
        </div>

        <!-- Active Office Badge -->
        <div class="mt-4 p-3 rounded-2xl bg-slate-800/80 border border-slate-700/80">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Authenticated Office</span>
            <span id="sidebar-role-badge" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-ube-600/40 text-ube-200 border border-ube-500/40"></span>
          </div>
          <p id="sidebar-office-name" class="text-sm font-bold text-white mt-1"></p>
          <p id="sidebar-office-lead" class="text-[11px] text-slate-400 mt-0.5"></p>
        </div>

        <!-- Nav Links -->
        <nav class="mt-6 space-y-1" id="sidebar-nav">
          <button data-tab="overview" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Overview &amp; Progress
          </button>
          <button data-tab="sections" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            I-VCA Sections (1–11)
          </button>
          <button data-tab="product-forms" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
            Product Forms &amp; Maps
          </button>
          <button data-tab="costing" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Costing &amp; RFP Engine
          </button>
          <button data-tab="masterlist" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            <span>Masterlist (<span id="nav-masterlist-count"></span> Leads)</span>
          </button>
          <button data-tab="profiles" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Player Profiles
          </button>
          <button data-tab="constraints" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/></svg>
            Constraints &amp; Ranking
          </button>
          <button data-tab="vision" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Vision &amp; Strategic Goals
          </button>
          <button data-tab="references" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Reference Library
          </button>
          <button data-tab="calendar" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            VCA &amp; Harvest Calendar
          </button>

          {{-- Pages that open on their own screen. Same labels, permissions and icons as the classic menu. --}}
          <div class="pt-3 mt-3 border-t border-slate-800 space-y-1">
            @foreach ([
              ['map', 'Maps', null, 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
              ['admin.sync', 'Sync Runs & Errors', 'sync.errors', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
              ['admin.users', 'Accounts & Offices', 'users.manage', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197'],
              ['admin.audit', 'Audit Log', 'audit.view', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
              ['password.change', 'Change Passcode', null, 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z'],
            ] as [$page, $label, $permission, $icon])
              @if (! $permission || auth()->user()->can($permission))
              <a href="{{ route($page) }}" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800 hover:text-white transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                {{ $label }}
              </a>
              @endif
            @endforeach
          </div>
        </nav>
      </div>

      <!-- Sidebar Footer -->
      <div class="p-4 border-t border-slate-800 space-y-2">
        <div class="px-3 py-2 rounded-xl bg-slate-800/60 text-[11px] text-slate-400">
          <div class="flex justify-between">
            <span>Target Release:</span>
            <span class="font-semibold text-white">May 2027</span>
          </div>
          <div class="flex justify-between mt-1">
            <span>Funding Lead:</span>
            <span class="font-semibold text-emerald-400">HVCDP / I-PLAN TA</span>
          </div>
        </div>
        <button data-click="logout" class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-rose-600/90 text-slate-200 hover:text-white text-xs font-semibold transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
          Switch Office / Sign Out
        </button>
      </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">

      <!-- Top Context Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <div class="flex items-center gap-2 text-xs font-semibold text-ube-700 uppercase tracking-wider">
            <span>DA-RFO 5 Regional Stakeholder Reference</span>
            <span>•</span>
            <span id="current-tab-crumb">Overview</span>
          </div>
          <h2 id="page-title" class="text-2xl font-extrabold text-slate-900 mt-0.5">Executive Overview &amp; TWG Command Center</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          @can('data.export')
          <a href="{{ route('export.snapshot') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:border-ube-400 text-slate-700 text-xs font-semibold shadow-sm transition">
            <svg class="w-4 h-4 text-ube-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Export JSON Snapshot
          </a>
          @endcan
          <button data-click="openQuickAddModal" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Log New Field Data
          </button>
        </div>
      </div>

      <!-- ==================== TAB 1: OVERVIEW ==================== -->
      <div id="tab-overview" class="tab-panel space-y-6">
        @php
          $o = $data['overview'];
          $b = $o['baseline'];
          $lead = $o['leadBuyer'];
          $price = $lead['price'] ?? '—';
          $baselineLine = ($b['psa_area_ha'] > 0 ? number_format($b['psa_area_ha'], 2).' ha harvested vs. ' : '')
            .number_format($b['rsbsa_ha'], 2).' ha RSBSA'
            .($b['rsbsa_farmers'] > 0 ? ' ('.number_format($b['rsbsa_farmers']).' farmers)' : '');
        @endphp
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
          <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500 uppercase">Masterlist Entries</span>
              <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-ube-100 text-ube-700">Reconciled</span>
            </div>
            <p id="kpi-total-entries" class="text-3xl font-extrabold text-slate-900 mt-2">78</p>
            <p id="kpi-entry-types" class="text-xs text-slate-500 mt-1"></p>
          </div>

          <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500 uppercase">{{ trim('PSA '.$b['year'].' Baseline') }}</span>
              <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">To Reconcile</span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ number_format($b['psa_volume_mt'], 2) }} <span class="text-base font-semibold text-slate-500">MT</span></p>
            <p class="text-xs text-slate-500 mt-1">{{ $baselineLine }}</p>
          </div>

          <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500 uppercase">Lead Buyer Reference</span>
              <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800" title="{{ $lead['org'] ?? '' }}">{{ $lead['short'] ?? 'None yet' }}</span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ Str::before($price, '/') }}<span class="text-base font-semibold text-slate-500">{{ str_contains($price, '/') ? '/'.Str::after($price, '/') : '' }}</span></p>
            <p class="text-xs text-slate-500 mt-1">{{ $lead ? collect([$lead['volume'] ? $lead['volume'].' stated' : null, $lead['variety']])->filter()->implode(' • ') : 'Mark a buyer as priority in the sheet' }}</p>
          </div>

          <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500 uppercase">I-VCA Draft Progress</span>
              <span id="kpi-vca-badge" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800">Active</span>
            </div>
            <p id="kpi-vca-pct" class="text-3xl font-extrabold text-slate-900 mt-2">34%</p>
            <p class="text-xs text-slate-500 mt-1">Draft: Mar 2027 • Validation: Apr • Release: May</p>
          </div>
        </div>

        <!-- Six-Province Coverage & Channel Readiness -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Province Coverage Matrix -->
          <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
              <div>
                <h3 class="text-sm font-bold text-slate-900">Six-Province Baseline &amp; Field Validation Status</h3>
                <p class="text-xs text-slate-500">RSBSA{{ $b['rsbsa_as_of'] ? ' ('.$b['rsbsa_as_of'].')' : '' }} vs. PSA{{ $b['year'] ? ' ('.$b['year'].')' : '' }} vs. producer profiles — highlights Jan–Feb 2027 KII gaps</p>
              </div>
              <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600">Region V</span>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[11px]">
                    <th class="py-2.5 pr-3">Province</th>
                    <th class="py-2.5 px-2 text-right">RSBSA (ha)</th>
                    <th class="py-2.5 px-2 text-right">PSA 2025 (MT)</th>
                    <th class="py-2.5 px-2 text-right">Producer Profiles</th>
                    <th class="py-2.5 pl-2">Field Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  @foreach ($o['provinces'] as $p)
                  @php
                    // No producer profile yet marks a gap; a gap that holds most of the RSBSA area is the priority one.
                    $gap = $p['profiles'] === 0;
                    $dominant = $gap && $b['rsbsa_ha'] > 0 && ($p['rsbsa_ha'] ?? 0) / $b['rsbsa_ha'] > 0.5;
                    $badge = match (true) {
                      str_starts_with($p['status'], 'Profiled') => 'bg-emerald-100 text-emerald-800',
                      str_starts_with($p['status'], 'Sample') => 'bg-blue-100 text-blue-800',
                      str_starts_with($p['status'], 'Priority') => 'bg-rose-100 text-rose-800',
                      default => 'bg-amber-100 text-amber-800',
                    };
                  @endphp
                  <tr @class(['bg-amber-50/50' => $gap])>
                    <td class="py-2.5 pr-3 font-semibold text-slate-800">{{ $p['name'] }}</td>
                    <td @class(['py-2.5 px-2 text-right font-mono', 'font-bold text-amber-800' => $dominant])>{{ $p['rsbsa_ha'] !== null ? number_format($p['rsbsa_ha'], 2) : '—' }}</td>
                    <td class="py-2.5 px-2 text-right font-mono">{{ $p['psa_volume_mt'] !== null ? number_format($p['psa_volume_mt'], 2) : '—' }}</td>
                    <td @class(['py-2.5 px-2 text-right font-semibold', 'text-rose-600' => $gap, 'text-ube-700' => ! $gap])>{{ $p['profiles'] }}</td>
                    <td class="py-2.5 pl-2"><span class="px-2 py-0.5 rounded-full font-semibold {{ $badge }}">{{ $p['status'] }}</span></td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>

          <!-- Indicative Channels & Recent Audit Log -->
          <div class="lg:col-span-5 flex flex-col gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h3 class="text-sm font-bold text-slate-900 mb-3">Indicative Marketing Channels (MC1–MC4)</h3>
              <div class="space-y-2.5 text-xs">
                @forelse ($o['channels'] as $ch)
                @php
                  $look = match ($ch['status']) {
                    'Active Lead' => ['bg-ube-50 border border-ube-200', 'text-ube-900', 'text-ube-700', 'bg-ube-600 text-white'],
                    'Conditional' => ['bg-amber-50/70 border border-amber-200 border-dashed', 'text-amber-900', 'text-amber-800/80', 'bg-amber-200 text-amber-900'],
                    'To Audit' => ['bg-slate-50 border border-slate-200', 'text-slate-800', 'text-slate-500', 'bg-amber-100 text-amber-800'],
                    default => ['bg-slate-50 border border-slate-200', 'text-slate-800', 'text-slate-500', 'bg-slate-200 text-slate-700'],
                  };
                @endphp
                <div class="p-3 rounded-xl flex justify-between items-center {{ $look[0] }}">
                  <div>
                    <p class="font-bold {{ $look[1] }}">{{ $ch['code'] }}: {{ $ch['name'] }}</p>
                    <p class="{{ $look[2] }}">{{ $ch['route'] }}</p>
                  </div>
                  @if ($ch['status'])<span class="px-2 py-0.5 rounded-full font-semibold shrink-0 {{ $look[3] }}">{{ $ch['status'] }}</span>@endif
                </div>
                @empty
                <p class="text-slate-400">No channels in the sheet yet.</p>
                @endforelse
              </div>
            </div>

            <!-- Live Activity Log -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex-1">
              <h3 class="text-sm font-bold text-slate-900 mb-3">TWG Session Activity Log</h3>
              <ul id="activity-log-list" class="space-y-2 text-xs text-slate-600 max-h-40 overflow-y-auto pr-1">
                <!-- Populated by JS -->
              </ul>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== TAB 2: I-VCA SECTIONS ==================== -->
      <div id="tab-sections" class="tab-panel hidden space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">PRDP Scale-Up I-VCA Chapter Tracker (Sections 1–11)</h3>
              <p class="text-xs text-slate-500">Modeled on the approved RPCO 5 Cassava I-VCA template • Click "Update" on any section to log office inputs.</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-semibold">Draft Ready</span>
              <span class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-semibold">In Progress</span>
              <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">Pending Fieldwork</span>
            </div>
          </div>

          <div id="sections-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Populated by JS -->
          </div>
        </div>
      </div>

      <!-- ==================== NEW TAB: PRODUCT FORMS MIND MAP & SPATIAL MAPS ==================== -->
      <div id="tab-product-forms" class="tab-panel hidden space-y-6">
        <!-- Part 1: Interactive Editable Mind Map -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">Clickable Ube Product Forms Mind Map (Editable)</h3>
              <p class="text-xs text-slate-500">Click any product node to edit its clip art, description, and transformation connector. Follows I-VCA processing levels.</p>
            </div>
            <button data-click="addNewProductNode" class="px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition self-start">+ Add Product Form</button>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <!-- Visual Mind Map Canvas -->
            <div class="xl:col-span-8 rounded-2xl bg-gradient-to-br from-ube-50/70 via-white to-slate-50 border border-ube-200/80 p-4 sm:p-5 space-y-5 overflow-x-auto">
              <!-- Root Node -->
              <div class="flex flex-col items-center">
                <div class="px-5 py-2.5 rounded-2xl bg-ube-800 text-white shadow-md flex items-center gap-2.5 text-xs font-bold">
                  <span class="text-lg">🍠</span>
                  <span>Fresh Harvested Ube Tubers → Sorting, Grading &amp; Cleaning</span>
                </div>
                <div class="w-0.5 h-5 bg-ube-400"></div>
                <div class="text-[10px] font-semibold text-ube-700 bg-ube-100 px-2.5 py-0.5 rounded-full">Click any node below to inspect &amp; edit</div>
              </div>

              <!-- 3-Tier Mind Map Columns -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start pt-2">
                <!-- Tier A -->
                <div class="space-y-3">
                  <div class="text-[11px] font-extrabold uppercase tracking-wider text-ube-800 bg-ube-100/90 border border-ube-200 px-3 py-1.5 rounded-xl text-center">
                    A. Fresh Products
                  </div>
                  <div id="mindmap-tier-fresh" class="space-y-3"></div>
                </div>

                <!-- Tier B -->
                <div class="space-y-3">
                  <div class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-800 bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-xl text-center">
                    B. Semi-Processed Ingredients
                  </div>
                  <div id="mindmap-tier-semi" class="space-y-3"></div>
                </div>

                <!-- Tier C -->
                <div class="space-y-3">
                  <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl text-center">
                    C. Processed Products
                  </div>
                  <div id="mindmap-tier-processed" class="space-y-3"></div>
                </div>
              </div>
            </div>

            <!-- Side Node & Connector Editor -->
            <div class="xl:col-span-4 rounded-2xl bg-slate-50 border border-slate-200 p-4 flex flex-col justify-between">
              <form id="node-editor-form" class="space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                  <h4 class="text-sm font-bold text-slate-900">Node &amp; Connector Editor</h4>
                  <span id="ne-id-badge" class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-ube-100 text-ube-800">PF-01</span>
                </div>
                <input type="hidden" id="ne-id" />

                <div class="grid grid-cols-3 gap-2">
                  <div>
                    <label class="block font-semibold text-slate-600 mb-1">Clip Art</label>
                    <select id="ne-icon" class="w-full rounded-xl border border-slate-300 bg-white px-2 py-2 text-base">
                      <option value="🍠">🍠 Yam</option>
                      <option value="🔪">🔪 Cut</option>
                      <option value="🥣">🥣 Puree</option>
                      <option value="🧊">🧊 Frozen</option>
                      <option value="🟣">🟣 Powder</option>
                      <option value="🫙">🫙 Halaya</option>
                      <option value="🥐">🥐 Bakery</option>
                      <option value="🍨">🍨 Dessert</option>
                      <option value="🧋">🧋 Drink</option>
                      <option value="📦">📦 Pack</option>
                    </select>
                  </div>
                  <div class="col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1">Processing Tier</label>
                    <select id="ne-tier" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium">
                      <option value="fresh">A. Fresh Products</option>
                      <option value="semi">B. Semi-Processed</option>
                      <option value="processed">C. Processed Products</option>
                    </select>
                  </div>
                </div>

                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Product Form Title</label>
                  <input id="ne-title" type="text" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Connector / Process Arrow Label</label>
                  <input id="ne-connector" type="text" placeholder="e.g., Peeling, drying &amp; milling" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Connected From (Upstream Source)</label>
                  <input id="ne-parent" type="text" placeholder="e.g., Fresh Whole Ube" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Technical Description &amp; VCA Note</label>
                  <textarea id="ne-desc" rows="3" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-slate-700"></textarea>
                </div>

                <div class="flex items-center justify-between pt-2">
                  <button type="button" data-click="deleteSelectedProductNode" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold transition">Delete Node</button>
                  <button type="submit" class="px-4 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white font-semibold transition">Save Node Changes</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- Part 2: Large Box for Commodity Maps & Geographic Flow (Gemini Canvas Plug-in Hub) -->
        <div class="bg-white rounded-2xl border-2 border-dashed border-ube-300 shadow-sm p-6 sm:p-8 bg-gradient-to-br from-slate-50 via-white to-ube-50/40">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-200">
            <div>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-ube-100 text-ube-800 text-[11px] font-bold uppercase tracking-wider mb-2">
                🗺️ External Spatial Plug-In Hub
              </span>
              <h3 class="text-lg font-extrabold text-slate-900">Commodity Maps, Geographic Flow &amp; CRVA Hazard Generators</h3>
              <p class="text-xs text-slate-600 mt-1 max-w-2xl">
                Dedicated container for linking interactive spatial map generators built in a separate <strong>Google Gemini Canvas</strong> (Bicol Six-Province Commodity Map, Interregional Geographic Flow Map, and Planners' Portal CRVA / PHIVOLCS overlays).
              </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
              <a id="launch-commodity-map-btn" href="https://gemini.google.com/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold shadow-sm transition">
                Launch Map Generator Canvas ↗
              </a>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mt-5">
            <!-- Plug-in Slot 1 -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm flex flex-col justify-between min-h-[210px]">
              <div>
                <div class="flex items-center justify-between mb-2">
                  <h4 class="text-sm font-bold text-slate-900">1. Commodity &amp; Geographic Flow Map Canvas</h4>
                  <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold">Plug-In Slot A</span>
                </div>
                <p class="text-xs text-slate-500 mb-3">Paste the live URL of your separate Google Gemini Canvas map generator for Bicol ube production clusters and MC1–MC4 geographic flows.</p>
                <div class="flex gap-2">
                  <input id="map-url-commodity" type="url" value="https://gemini.google.com/" placeholder="https://..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-700 focus:border-ube-600 focus:outline-none" />
                  <button data-click="saveMapPluginUrls" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">Save URL</button>
                </div>
              </div>
              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Status: <strong class="text-emerald-700">Ready for Canvas Link</strong></span>
                <a id="open-map-commodity-link" href="https://gemini.google.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-ube-700 hover:underline">Open Plug-In ↗</a>
              </div>
            </div>

            <!-- Plug-in Slot 2 -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm flex flex-col justify-between min-h-[210px]">
              <div>
                <div class="flex items-center justify-between mb-2">
                  <h4 class="text-sm font-bold text-slate-900">2. CRVA Climate &amp; Volcanic Hazard Overlay Canvas</h4>
                  <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Plug-In Slot B</span>
                </div>
                <p class="text-xs text-slate-500 mb-3">Paste the URL for your Planners' Portal CRVA (typhoon, flood, drought) and PHIVOLCS (Mayon, Isarog, Bulusan) map generator Canvas.</p>
                <div class="flex gap-2">
                  <input id="map-url-crva" type="url" value="https://www.pagasa.dost.gov.ph/climate/climate-change/dynamic-downscaling/climap" placeholder="https://..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-700 focus:border-ube-600 focus:outline-none" />
                  <button data-click="saveMapPluginUrls" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">Save URL</button>
                </div>
              </div>
              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Source: <strong class="text-slate-700">Planners' Portal / HazardHunterPH</strong></span>
                <a id="open-map-crva-link" href="https://www.pagasa.dost.gov.ph/climate/climate-change/dynamic-downscaling/climap" target="_blank" rel="noopener noreferrer" class="font-semibold text-ube-700 hover:underline">Open Plug-In ↗</a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== TAB 3: COSTING & RFP ENGINE ==================== -->
      <div id="tab-costing" class="tab-panel hidden space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Input Parameters -->
          <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <h3 class="text-sm font-bold text-slate-900">Farm &amp; Channel Cost Input (1 Hectare)</h3>
                <p class="text-xs text-slate-500">Per-cycle ube budget (10-month crop) • Cash vs. Full Economic Cost</p>
              </div>
              <button data-click="resetCostDefaults" class="text-xs font-semibold text-ube-700 hover:underline">Reset Baseline</button>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Planting Materials / Setts (₱)</label>
                <input id="cost-setts" type="number" value="65000" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Staking &amp; Trellis Materials (₱)</label>
                <input id="cost-stakes" type="number" value="35000" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Fertilizers &amp; Inputs (₱)</label>
                <input id="cost-inputs" type="number" value="24000" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Paid &amp; Family Labor (₱)</label>
                <input id="cost-labor" type="number" value="78000" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Postharvest &amp; Hauling (₱)</label>
                <input id="cost-postharvest" type="number" value="18000" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Gross Harvest Yield (kg/ha)</label>
                <input id="cost-yield" type="number" value="10000" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Retained Seed &amp; Losses (%)</label>
                <input id="cost-loss-pct" type="number" value="20" min="0" max="80" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Farmgate Price (₱/kg)</label>
                <input id="cost-price" type="number" value="65" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
              </div>
            </div>

            <!-- Downstream Actor Inputs for RFP -->
            <div class="pt-3 border-t border-slate-100">
              <p class="text-xs font-bold text-ube-800 uppercase tracking-wider mb-2">Downstream RFP Comparison (Per kg Fresh-Tuber Equivalent)</p>
              <div class="grid grid-cols-2 gap-3 text-xs">
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Consolidator Added Cost (₱/kg)</label>
                  <input id="rfp-cons-cost" type="number" value="12" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Consolidator Selling Price (₱/kg)</label>
                  <input id="rfp-cons-price" type="number" value="95" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Processor Added Cost (₱/kg FTE)</label>
                  <input id="rfp-proc-cost" type="number" value="48" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Final Value (₱/kg FTE)</label>
                  <input id="rfp-proc-price" type="number" value="185" class="cost-input w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-800 focus:border-ube-600 focus:outline-none" />
                </div>
              </div>
            </div>

            <div class="flex items-center justify-between pt-2">
              <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer">
                <input id="stress-test-toggle" type="checkbox" class="rounded border-rose-300 text-rose-600 focus:ring-rose-500" />
                Apply -20% Price &amp; Yield Stress Test
              </label>
              @can('scenarios.save')
              <button data-click="saveCostScenario" class="px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition">Save to TWG Log</button>
              @endcan
            </div>
          </div>

          <!-- Live Financial Outputs & RFP Table -->
          <div class="lg:col-span-7 space-y-5">
            <!-- Farm Summary Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Saleable Output</p>
                <p id="out-saleable" class="text-xl font-extrabold text-slate-900 mt-1">8,000 kg</p>
              </div>
              <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Break-Even Price</p>
                <p id="out-breakeven" class="text-xl font-extrabold text-ube-700 mt-1">₱27.50/kg</p>
              </div>
              <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Farm Net Income</p>
                <p id="out-net-income" class="text-xl font-extrabold text-emerald-700 mt-1">₱300,000</p>
              </div>
              <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Return Above Cost</p>
                <p id="out-rac" class="text-xl font-extrabold text-emerald-700 mt-1">136.4%</p>
              </div>
            </div>

            <!-- Reconciled RFP Table (Per kg Fresh-Tuber Equivalent) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <div class="flex items-center justify-between mb-3">
                <div>
                  <h3 class="text-sm font-bold text-slate-900">Relative Financial Position (RFP) — Fresh-Tuber Equivalent (FTE)</h3>
                  <p class="text-xs text-slate-500">Illustrative prospective model (replace with KII transaction actuals in Jan–Feb 2027)</p>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">Prospective</span>
              </div>
              <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                  <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                      <th class="py-2 pr-2">VC Actor</th>
                      <th class="py-2 px-2 text-right">Added Cost (₱)</th>
                      <th class="py-2 px-2 text-right">Selling Price (₱)</th>
                      <th class="py-2 px-2 text-right">Unit Profit (₱)</th>
                      <th class="py-2 px-2 text-right">% Profit</th>
                      <th class="py-2 pl-2 text-right">% Margin</th>
                    </tr>
                  </thead>
                  <tbody id="rfp-tbody" class="divide-y divide-slate-100 font-mono">
                    <!-- Populated by JS -->
                  </tbody>
                </table>
              </div>

              <!-- Visual Share Bars -->
              <div class="mt-5 space-y-2.5">
                <p class="text-xs font-bold text-slate-700">Chain Profit Distribution Bar</p>
                <div id="rfp-bar" class="w-full h-6 rounded-xl overflow-hidden flex text-[11px] font-bold text-white shadow-inner">
                  <!-- Populated by JS -->
                </div>
                <div class="flex flex-wrap gap-4 text-[11px] text-slate-600 pt-1">
                  <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span>Farmer</span>
                  <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-blue-600"></span>Consolidator / FCA</span>
                  <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-ube-600"></span>Processor</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== TAB 4: MASTERLIST ==================== -->
      <div id="tab-masterlist" class="tab-panel hidden space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <!-- Filters Bar -->
          <div class="flex flex-col md:flex-row gap-3 justify-between items-stretch md:items-center mb-4">
            <div class="flex flex-wrap gap-2">
              <button data-cat="ALL" class="cat-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-ube-700 text-white transition">All Entries</button>
              <button data-cat="Buyer" class="cat-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Buyers (B001–B014)</button>
              <button data-cat="Producer" class="cat-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Nov 4 Producers (P001–P025)</button>
              <button data-cat="Earlier Lead" class="cat-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Earlier LGU/NUPAP/Facility Leads</button>
            </div>
            <div class="flex flex-col sm:flex-row gap-2">
              <select id="province-filter" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 bg-white focus:border-ube-600 focus:outline-none">
                <option value="ALL">All Provinces / Locations</option>
                <option value="Albay">Albay</option>
                <option value="Camarines Sur">Camarines Sur</option>
                <option value="Camarines Norte">Camarines Norte</option>
                <option value="Catanduanes">Catanduanes</option>
                <option value="Masbate">Masbate</option>
                <option value="Sorsogon">Sorsogon</option>
                <option value="Outside Bicol">Outside Bicol (Buyers)</option>
              </select>
              <input id="master-search" type="text" placeholder="Search name, org, variety, ID..." class="rounded-xl border border-slate-300 px-3.5 py-2 text-xs text-slate-800 focus:border-ube-600 focus:outline-none w-full sm:w-56" />
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-slate-500 uppercase text-[11px]">
                  <th class="py-3 px-3 rounded-tl-xl">ID</th>
                  <th class="py-3 px-3">Type</th>
                  <th class="py-3 px-3">Organization / Business &amp; Contact</th>
                  <th class="py-3 px-3">Province / Location</th>
                  <th class="py-3 px-3">Variety / Specs</th>
                  <th class="py-3 px-3">Volume / Area</th>
                  <th class="py-3 px-3">Evidence Stage</th>
                  <th class="py-3 px-3 rounded-tr-xl">Reconciliation Notes</th>
                </tr>
              </thead>
              <tbody id="masterlist-tbody" class="divide-y divide-slate-100">
                <!-- Populated by JS -->
              </tbody>
            </table>
          </div>
          <p id="masterlist-count" class="text-[11px] text-slate-500 mt-3"></p>
        </div>
      </div>

      <!-- ==================== TAB 5: PLAYER PROFILES ==================== -->
      <div id="tab-profiles" class="tab-panel hidden space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h3 class="text-base font-bold text-slate-900">Priority Value Chain Player Profiles</h3>
            <p class="text-xs text-slate-500">Key institutional buyers, verified sample growers, cooperatives, and processing leads for Jan–Feb 2027 KIIs.</p>
          </div>
          <button data-click="openQuickAddModal" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition self-start">
            + Add Player Profile
          </button>
        </div>
        <div id="profiles-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          <!-- Populated by JS -->
        </div>
      </div>

      <!-- ==================== NEW TAB: CONSTRAINTS & OPPORTUNITIES RANKING ==================== -->
      <div id="tab-constraints" class="tab-panel hidden space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">Constraints &amp; Opportunities (C&amp;O) Linking &amp; Ranking Matrix</h3>
              <p class="text-xs text-slate-500">Pre-loaded with Preliminary Matrix (C1–C12). Score each criterion (1–5) during TWG &amp; April 2027 Validation to auto-rank priorities.</p>
            </div>
            <div class="flex flex-wrap gap-2">
              <button data-click="sortConstraintsByScore" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">⇅ Sort by Highest Rank</button>
              <button data-click="openConstraintModal" class="px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition">+ Add Constraint / Opportunity</button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider">
                  <th class="py-3 px-2 rounded-tl-xl text-center">Rank</th>
                  <th class="py-3 px-2">Code &amp; Segment</th>
                  <th class="py-3 px-2">Constraint &amp; Linked Opportunity</th>
                  <th class="py-3 px-2 text-center">Market (1-5)</th>
                  <th class="py-3 px-2 text-center">Income (1-5)</th>
                  <th class="py-3 px-2 text-center">Resilience (1-5)</th>
                  <th class="py-3 px-2 text-center">Feasibility (1-5)</th>
                  <th class="py-3 px-2 text-center">Total / 20</th>
                  <th class="py-3 px-2 rounded-tr-xl">Tier &amp; Lead</th>
                </tr>
              </thead>
              <tbody id="constraints-tbody" class="divide-y divide-slate-100">
                <!-- Populated by JS -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ==================== NEW TAB: COMPETITIVENESS VISION & STRATEGIC GOALS ==================== -->
      <div id="tab-vision" class="tab-panel hidden space-y-6">
        <!-- Vision Statement Builder -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-bold text-slate-900">Bicol Ube Industry Competitiveness Vision ({{ $data['targetYear'] }})</h3>
              <p class="text-xs text-slate-500">Drafted following Section 8 of the RPCO 5 Cassava I-VCA template • Edit live for TWG consensus.</p>
            </div>
            <button data-click="copyVisionAndGoals" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition self-start">
              📋 Copy Vision &amp; Goals Summary
            </button>
          </div>

          <!-- Executive Vision Preview Banner -->
          <div class="rounded-2xl bg-gradient-to-r from-ube-900 via-ube-800 to-ube-700 text-white p-6 shadow-md">
            <p class="text-[11px] font-bold uppercase tracking-widest text-ube-200 mb-2">Draft Competitiveness Vision Statement</p>
            <p id="vision-preview-text" class="text-base sm:text-lg font-semibold leading-relaxed italic"></p>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-9">
              <label class="block text-xs font-semibold text-slate-600 mb-1">Edit Competitiveness Vision Text</label>
              <textarea id="vision-editor" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:border-ube-600 focus:outline-none"></textarea>
            </div>
            <div class="lg:col-span-3">
              <button data-click="saveVisionText" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">Apply Vision Update</button>
            </div>
          </div>
        </div>

        <!-- Strategic Goals & Indicators Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">Strategic Goals &amp; Performance Indicators ({{ $data['baselineYear'] }} Baseline → {{ $data['targetYear'] }} Target)</h3>
              <p class="text-xs text-slate-500">Quantifiable targets for Section 8 (Competitive Directions) and RAFIP / PCIP translation.</p>
            </div>
            <button data-click="openGoalModal" class="px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition self-start">+ Add Strategic Indicator</button>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-slate-500 uppercase text-[11px]">
                  <th class="py-3 px-3 rounded-tl-xl">Strategic Pillar</th>
                  <th class="py-3 px-3">Performance Indicator</th>
                  <th class="py-3 px-3 text-right">{{ $data['baselineYear'] }} Baseline</th>
                  <th class="py-3 px-3 text-right">{{ $data['targetYear'] }} Target</th>
                  <th class="py-3 px-3">Unit / Basis</th>
                  <th class="py-3 px-3">Lead / Partner</th>
                  <th class="py-3 px-3 rounded-tr-xl text-center">Action</th>
                </tr>
              </thead>
              <tbody id="goals-tbody" class="divide-y divide-slate-100">
                <!-- Populated by JS -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ==================== TAB 6: REFERENCE LIBRARY ==================== -->
      <div id="tab-references" class="tab-panel hidden space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">VCA Evidence Register &amp; Policy Reference Library</h3>
              <p class="text-xs text-slate-500">Verified regional records, laws, DA issuances, PNS standards, and attributed commercial/research sources.</p>
            </div>
            <button data-click="openRefModal" class="px-3.5 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white text-xs font-semibold transition self-start">+ Add Reference</button>
          </div>
          <div id="references-list" class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <!-- Populated by JS -->
          </div>
        </div>
      </div>

      <!-- ==================== TAB 7: VCA & HARVEST CALENDAR ==================== -->
      <div id="tab-calendar" class="tab-panel hidden space-y-5">
        <!-- Google Calendar Workspace Link Bar -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center text-lg shrink-0">📅</div>
            <div>
              <h3 class="text-sm font-bold text-slate-900">Google Calendar Sync Hub</h3>
              <p class="text-xs text-slate-500">Link your shared DA-RFO 5 TWG Google Calendar or push individual milestones/harvests directly to Google Calendar.</p>
            </div>
          </div>
          <div class="flex flex-col sm:flex-row gap-2 lg:w-1/2">
            <input id="gcal-workspace-url" type="url" value="https://calendar.google.com/" placeholder="Paste shared TWG Google Calendar URL..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-700 focus:border-ube-600 focus:outline-none" />
            <a id="gcal-open-btn" href="https://calendar.google.com/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shrink-0">
              Open Google Calendar ↗
            </a>
          </div>
        </div>

        <!-- Split Calendar Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- LEFT: TWG Activities & VCA Milestones -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between space-y-4">
            <div>
              <div class="flex items-center justify-between mb-3">
                <div>
                  <h3 class="text-sm font-bold text-slate-900">1. TWG Activities &amp; VCA Milestones</h3>
                  <p class="text-xs text-slate-500">Revised Nov 2026 – May 2027 schedule (Ms. Cuya Inception Note)</p>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-ube-100 text-ube-800 text-[10px] font-bold">TWG Workplan</span>
              </div>

              <!-- Quick Inline Input for TWG Activity -->
              <form id="twg-activity-form" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 mb-4 space-y-2.5 text-xs">
                <p class="font-bold text-slate-700">+ Add TWG Activity</p>
                <div class="grid grid-cols-2 gap-2">
                  <input id="twg-ev-date" type="text" required placeholder="Date (e.g., Jan 15, 2027)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                  <input id="twg-ev-lead" type="text" required placeholder="Lead Office (e.g., AMAD)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                </div>
                <div class="flex gap-2">
                  <input id="twg-ev-title" type="text" required placeholder="Activity / Deliverable title..." class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                  <button type="submit" class="px-3 py-1.5 rounded-lg bg-ube-700 hover:bg-ube-800 text-white font-semibold shrink-0">Add</button>
                </div>
              </form>

              <div id="twg-calendar-list" class="space-y-2.5">
                <!-- Populated by JS -->
              </div>
            </div>
          </div>

          <!-- RIGHT: Planting & Harvest Calendar -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between space-y-4">
            <div>
              <div class="flex items-center justify-between mb-3">
                <div>
                  <h3 class="text-sm font-bold text-slate-900">2. Bicol Ube Planting &amp; Harvest Calendar</h3>
                  <p class="text-xs text-slate-500">Tracks standing crops vs. projected 2027 harvests by cluster</p>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Crop Cycle</span>
              </div>

              <!-- Quick Inline Input for Planting/Harvest -->
              <form id="crop-calendar-form" class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200/80 mb-4 space-y-2.5 text-xs">
                <p class="font-bold text-emerald-900">+ Add Planting / Harvest Entry</p>
                <div class="grid grid-cols-2 gap-2">
                  <input id="crop-cluster" type="text" required placeholder="Cluster / Province (e.g., Pilar, Sor.)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                  <input id="crop-variety" type="text" value="Kinampay" placeholder="Variety" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                </div>
                <div class="grid grid-cols-3 gap-2">
                  <input id="crop-plant" type="text" required placeholder="Planting (e.g., Apr 2026)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                  <input id="crop-harvest" type="text" required placeholder="Harvest (e.g., Feb 2027)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                  <input id="crop-vol" type="text" required placeholder="Est. Vol (e.g., 15 MT)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" />
                </div>
                <div class="flex justify-end">
                  <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold">Add Crop Window</button>
                </div>
              </form>

              <div id="crop-calendar-list" class="space-y-2.5">
                <!-- Populated by JS -->
              </div>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

  <!-- ==================== MODAL: ADD NEW MASTERLIST / FIELD RECORD ==================== -->
  <div id="quick-add-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="text-base font-bold text-slate-900">Log New VCA Record / Actor</h3>
        <button data-click="closeModal" data-arg="quick-add-modal" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
      </div>
      <form id="quick-add-form" class="mt-4 space-y-3 text-xs">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Record Type</label>
            <select id="qa-type" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
              <option value="Producer">Producer</option>
              <option value="Buyer">Buyer</option>
              <option value="Earlier Lead">Nursery / Processor Lead</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Province / Location</label>
            <select id="qa-province" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
              <option value="Albay">Albay</option>
              <option value="Camarines Sur">Camarines Sur</option>
              <option value="Camarines Norte">Camarines Norte</option>
              <option value="Catanduanes">Catanduanes</option>
              <option value="Masbate">Masbate</option>
              <option value="Sorsogon">Sorsogon</option>
              <option value="Outside Bicol">Outside Bicol</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Organization / Business / Farm Name</label>
          <input id="qa-org" type="text" required placeholder="e.g., Masbate Ube Growers Coop" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Contact Person</label>
            <input id="qa-contact" type="text" required placeholder="Full Name" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Variety / Spec</label>
            <input id="qa-variety" type="text" value="Kinampay (Reported)" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Volume / Area</label>
            <input id="qa-vol" type="text" placeholder="e.g., 1.5 ha / 5 MT" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Evidence Stage</label>
            <select id="qa-stage" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
              <option value="Reported Lead">Reported Lead</option>
              <option value="Field Verified">Field Verified</option>
              <option value="Sample Tested">Sample Tested</option>
              <option value="Projected (2027)">Projected (2027)</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Verification / Reconciliation Note</label>
          <textarea id="qa-note" rows="2" placeholder="Record source, harvest month, or data-check flag..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" data-click="closeModal" data-arg="quick-add-modal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-ube-700 hover:bg-ube-800 text-white font-semibold">Save Record</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL: UPDATE VCA SECTION ==================== -->
  <div id="section-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 id="sm-title" class="text-base font-bold text-slate-900">Update Section Progress</h3>
        <button data-click="closeModal" data-arg="section-modal" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
      </div>
      <form id="section-update-form" class="mt-4 space-y-3 text-xs">
        <input type="hidden" id="sm-id" />
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Status</label>
          <select id="sm-status" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
            <option value="Draft Ready">Draft Ready</option>
            <option value="In Progress">In Progress</option>
            <option value="Pending Fieldwork">Pending Fieldwork</option>
            <option value="Validated">Validated</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Completion (%): <span id="sm-pct-label" class="text-ube-700 font-bold"></span></label>
          <input id="sm-pct" type="range" min="0" max="100" step="5" class="w-full accent-ube-700" />
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Google Docs Working File URL</label>
          <input id="sm-doc-url" type="url" placeholder="https://docs.google.com/document/d/..." class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-700" />
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Latest Office Input / Evidence Note</label>
          <textarea id="sm-note" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" data-click="closeModal" data-arg="section-modal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-ube-700 text-white font-semibold">Update Chapter</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL: ADD REFERENCE ==================== -->
  <div id="ref-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="text-base font-bold text-slate-900">Add VCA Reference Document</h3>
        <button data-click="closeModal" data-arg="ref-modal" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
      </div>
      <form id="ref-form" class="mt-4 space-y-3 text-xs">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Category</label>
          <select id="ref-cat" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
            <option value="Regional Record">Regional Record</option>
            <option value="Law / DA Issuance">Law / DA Issuance</option>
            <option value="PNS / Standard">PNS / Standard</option>
            <option value="Market / Research">Market / Research</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Document / Source Title</label>
          <input id="ref-title" type="text" required placeholder="e.g., BPI Administrative Order on Raw Ube Exports" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Clickable Source URL (Standard / Repo / Article)</label>
          <input id="ref-url" type="url" required placeholder="https://..." class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-700" />
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Key Evidence / Usage Caveat</label>
          <textarea id="ref-desc" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" data-click="closeModal" data-arg="ref-modal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-ube-700 text-white font-semibold">Add Reference</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL: ADD CONSTRAINT & OPPORTUNITY ==================== -->
  <div id="constraint-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="text-base font-bold text-slate-900">Add Constraint &amp; Linked Opportunity</h3>
        <button data-click="closeModal" data-arg="constraint-modal" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
      </div>
      <form id="constraint-form" class="mt-4 space-y-3 text-xs">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Segment</label>
            <select id="co-segment" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
              <option value="Production &amp; Planting">Production &amp; Planting</option>
              <option value="Market Access">Market Access</option>
              <option value="Postharvest &amp; Processing">Postharvest &amp; Processing</option>
              <option value="Info &amp; Coordination">Info &amp; Coordination</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Priority Tier</label>
            <select id="co-tier" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
              <option value="Immediate">Immediate</option>
              <option value="Enabling">Enabling</option>
              <option value="Conditional">Conditional</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Constraint Statement</label>
          <input id="co-constraint" type="text" required placeholder="e.g., High transport cost from Masbate/Catanduanes" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Linked Opportunity / Action</label>
          <input id="co-opportunity" type="text" required placeholder="e.g., Consolidated inter-island freight &amp; buyer pickup" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Lead Unit</label>
          <input id="co-lead" type="text" required placeholder="e.g., AMAD / HVCDP / LGUs" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" data-click="closeModal" data-arg="constraint-modal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-ube-700 text-white font-semibold">Add to Matrix</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL: ADD STRATEGIC GOAL INDICATOR ==================== -->
  <div id="goal-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="text-base font-bold text-slate-900">Add Strategic Goal Indicator</h3>
        <button data-click="closeModal" data-arg="goal-modal" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
      </div>
      <form id="goal-form" class="mt-4 space-y-3 text-xs">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Strategic Pillar</label>
          <select id="gl-pillar" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
            <option value="Productivity &amp; Seed Systems">Productivity &amp; Seed Systems</option>
            <option value="Market Linkage &amp; Aggregation">Market Linkage &amp; Aggregation</option>
            <option value="Postharvest &amp; Value Addition">Postharvest &amp; Value Addition</option>
            <option value="Climate Resilience &amp; Governance">Climate Resilience &amp; Governance</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Performance Indicator</label>
          <input id="gl-indicator" type="text" required placeholder="e.g., Accredited Ube Community Nurseries" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div class="grid grid-cols-3 gap-2">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">{{ $data['baselineYear'] }} Baseline</label>
            <input id="gl-base" type="text" required placeholder="e.g., 0" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">{{ $data['targetYear'] }} Target</label>
            <input id="gl-target" type="text" required placeholder="e.g., 12" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Unit</label>
            <input id="gl-unit" type="text" required placeholder="e.g., Sites" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
          </div>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Lead / Partner Office</label>
          <input id="gl-lead" type="text" required placeholder="e.g., HVCDP / Research / LGUs" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" data-click="closeModal" data-arg="goal-modal" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-ube-700 text-white font-semibold">Save Indicator</button>
        </div>
      </form>
    </div>
  </div>

</body>
</html>

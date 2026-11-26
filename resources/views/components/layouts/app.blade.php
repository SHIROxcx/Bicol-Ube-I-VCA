@php
    // route => [menu label, breadcrumb, page title, permission, icon path]
    $pages = [
        'overview' => ['Overview & Progress', 'Overview', 'Executive Overview & TWG Command Center', null, 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'sections' => ['I-VCA Sections (1–11)', 'I-VCA Sections', 'PRDP Scale-Up I-VCA Chapter Progress (1–11)', null, 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        'product-forms' => ['Product Forms', 'Product Forms', 'Ube Product Forms Mind Map', null, 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01'],
        'costing' => ['Costing & RFP Engine', 'Costing & RFP', 'Cost & Return and Relative Financial Position (RFP)', null, 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        'masterlist' => ['Masterlist', 'Masterlist', 'Reconciled Buyers, Producers & Leads Directory', null, 'M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
        'profiles' => ['Player Profiles', 'Player Profiles', 'Priority Value Chain Actor Profiles', null, 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        'constraints' => ['Constraints & Ranking', 'Constraints & Ranking', 'Constraints & Opportunities Linking & Ranking Matrix', null, 'M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12'],
        'vision' => ['Vision & Strategic Goals', 'Vision & Goals', 'Competitiveness Vision & Strategic Goals', null, 'M13 10V3L4 14h7v7l9-11h-7z'],
        'references' => ['Reference Library', 'References', 'Evidence Register & Policy Reference Library', null, 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        'calendar' => ['VCA & Harvest Calendar', 'Calendar', 'TWG Workplan & Bicol Ube Planting/Harvest Calendar', null, 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        'map' => ['Maps', 'Maps', 'Production Clusters, Actors, Flows & Hazard Overlays', null, 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
        'admin.sync' => ['Sync Runs & Errors', 'Admin', 'Sheet Sync Runs & Row Errors', 'sync.errors', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
        'admin.users' => ['Accounts & Offices', 'Admin', 'Office Accounts', 'users.manage', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197'],
        'admin.audit' => ['Audit Log', 'Admin', 'Audit Log', 'audit.view', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
    ];
    $route = request()->routeIs('actors.show') ? 'profiles' : (string) request()->route()?->getName();
    $current = $pages[$route] ?? $pages['overview'];
    $user = auth()->user();
    $lastRun = \App\Models\SyncRun::latest('id')->first();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $current[1] }} · Bicol Ube I-VCA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('assets')
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:z-[2000] focus:m-2 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Skip to content</a>
<div class="min-h-screen flex flex-col lg:flex-row">

    <header class="lg:hidden sticky top-0 z-[1100] bg-ube-800 text-white px-4 py-3 flex items-center justify-between shadow-md">
        <div class="flex items-center gap-2.5">
            <button type="button" data-menu-toggle class="p-2 rounded-lg bg-white/10" aria-label="Toggle menu" aria-controls="sidebar" aria-expanded="false">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <p class="text-sm font-bold leading-tight">Bicol Ube I-VCA</p>
                <p class="text-[11px] text-ube-200">{{ $user->office->name }}</p>
            </div>
        </div>
    </header>

    <div data-menu-backdrop class="hidden fixed inset-0 bg-slate-900/50 z-[1100] lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-[1200] h-screen w-72 shrink-0 bg-slate-900 text-slate-200 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 shadow-xl">
        <div class="overflow-y-auto p-5">
            <div class="flex items-center gap-3 pb-5 border-b border-slate-800">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-ube-500 to-ube-700 flex items-center justify-center text-white font-extrabold text-sm">V5</div>
                <div>
                    <p class="text-sm font-bold text-white leading-tight">Bicol Ube I-VCA</p>
                    <p class="text-[11px] text-slate-400">DA-RFO 5 Internal TWG DB</p>
                </div>
            </div>

            <div class="mt-4 p-3 rounded-2xl bg-slate-800/80 border border-slate-700/80">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Signed in</span>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-ube-600/40 text-ube-200 border border-ube-500/40">{{ $user->office->role_label }}</span>
                </div>
                <p class="text-sm font-bold text-white mt-1">{{ $user->office->name }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ $user->username }}</p>
            </div>

            <nav class="mt-6 space-y-1" aria-label="Modules">
                @foreach ($pages as $name => [$label, , , $permission, $icon])
                    @continue($permission && ! $user->can($permission))
                    <a href="{{ route($name) }}" @if ($name === $route) aria-current="page" @endif
                       class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $name === $route ? 'bg-ube-700 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="p-4 border-t border-slate-800 space-y-2">
            <div class="px-3 py-2 rounded-xl bg-slate-800/60 text-[11px] text-slate-400">
                <div class="flex justify-between"><span>Target Release:</span><span class="font-semibold text-white">May 2027</span></div>
                <div class="flex justify-between mt-1"><span>Funding Lead:</span><span class="font-semibold text-emerald-400">HVCDP / I-PLAN TA</span></div>
            </div>
            <a href="{{ route('password.change') }}" class="block text-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-300 hover:bg-slate-800">Change passcode</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-rose-600/90 text-slate-200 hover:text-white text-xs font-semibold transition">Sign Out</button>
            </form>
        </div>
    </aside>

    <main id="main" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <p class="flex items-center gap-2 text-xs font-semibold text-ube-700 uppercase tracking-wider">
                    <span class="hidden sm:inline">DA-RFO 5 Regional Stakeholder Reference</span><span class="hidden sm:inline" aria-hidden="true">•</span><span>{{ $current[1] }}</span>
                </p>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $current[2] }}</h1>
                <p class="text-xs text-slate-500 mt-1">
                    @if ($lastRun)
                        Last sheet sync {{ $lastRun->started_at->diffForHumans() }} <x-badge :value="$lastRun->status" />
                    @else
                        The sheet has not been synced yet.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (config('ivca.sheet.url'))
                    <x-button variant="secondary" :href="config('ivca.sheet.url')" target="_blank" rel="noopener noreferrer">Edit in Google Sheet ↗</x-button>
                @endif
                @can('sync.run')
                    <form method="POST" action="{{ route('sync') }}">
                        @csrf
                        <x-button>Sync now</x-button>
                    </form>
                @endcan
            </div>
        </div>

        <div aria-live="polite">
            @if (session('status'))
                <p class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-medium text-rose-800">
                    {{ session('error') }}
                    @can('sync.errors') <a href="{{ route('admin.sync') }}" class="underline">See sync errors</a> @endcan
                </p>
            @endif
            @if ($errors->any() && ! request()->routeIs('costing', 'constraints'))
                <ul class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-medium text-rose-800">
                    @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                </ul>
            @endif
        </div>

        {{ $slot }}
    </main>
</div>
@livewireScripts
</body>
</html>

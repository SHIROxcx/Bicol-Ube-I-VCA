<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Bicol Ube I-VCA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">
<main class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-ube-900 via-ube-800 to-slate-900">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-5 bg-gradient-to-b from-ube-800 to-ube-900 text-white p-8 flex flex-col justify-between">
            <div>
                <p class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold tracking-wide text-ube-100 mb-6">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> INTERNAL TWG SECURE PORTAL
                </p>
                <p class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">Bicol Regional Ube I-VCA Database</p>
                <p class="mt-3 text-sm text-ube-100/90 leading-relaxed">Centralized, role-based workspace for the DA-RFO 5 Technical Working Group (HVCDP-funded, PRDP RPCO 5 I-PLAN technical assistance).</p>
                <div class="mt-8 space-y-3 text-xs">
                    @foreach ([
                        ['PRDP Scale-Up I-VCA Aligned', 'Sections 1–11, MC1–MC4 channels, Cost & Return, RFP, and CRVA risk tracking.'],
                        ['Office-Level Access Control', 'One login per office, with an audit trail separating raw leads from field-verified data.'],
                        ['Target Release: May 2027', 'Regional Stakeholder Reference (Full Draft: Mar 2027 | Validation: Apr 2027).'],
                    ] as $i => [$heading, $text])
                        <div class="flex items-start gap-3 bg-white/5 p-3 rounded-xl border border-white/10">
                            <span class="text-emerald-300 font-bold mt-0.5">0{{ $i + 1 }}</span>
                            <div><p class="font-semibold">{{ $heading }}</p><p class="text-ube-100/80 mt-0.5">{{ $text }}</p></div>
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="mt-8 pt-4 border-t border-white/10 text-[11px] text-ube-200/80">
                DA Regional Field Office 5 • San Agustin, Pili, Camarines Sur<br>Internal workspace · Data Privacy Act of 2012 (RA 10173)
            </p>
        </div>
        <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
            {{ $slot }}
        </div>
    </div>
</main>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Cashflow App') }}</title>

        <!-- Fonts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased bg-slate-950 text-slate-100">
        <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(56,189,248,0.22),_transparent_32%),radial-gradient(circle_at_bottom_right,_rgba(34,197,94,0.18),_transparent_28%),linear-gradient(180deg,_#020617_0%,_#0f172a_100%)]">
            <div class="mx-auto flex min-h-screen max-w-6xl items-center px-4 py-10 sm:px-6 lg:px-8">
                <div class="grid w-full overflow-hidden rounded-[28px] border border-white/10 bg-white/5 shadow-2xl shadow-slate-950/40 backdrop-blur lg:grid-cols-[1.1fr_0.9fr]">
                    <div class="hidden lg:flex flex-col justify-between border-r border-white/10 bg-slate-900/70 p-10">
                        <div>
                            <div class="inline-flex items-center rounded-full border border-cyan-400/30 bg-cyan-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-cyan-200">
                                Admin Access
                            </div>
                            <h1 class="mt-6 text-4xl font-semibold tracking-tight text-white">
                                Run your cashflow dashboard from one secure login.
                            </h1>
                            <p class="mt-4 max-w-md text-sm leading-7 text-slate-300">
                                This portal is for the app owner only. Sign in to connect GoHighLevel locations, copy deploy links, and manage webhook access.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                            <div class="text-sm font-medium text-white">{{ config('app.name', 'Cashflow App') }}</div>
                            <div class="mt-2 text-sm leading-6 text-slate-300">
                                If you forget the password, use the reset flow to send a recovery email to the configured admin account.
                            </div>
                        </div>
                    </div>

                    <div class="bg-white px-6 py-8 text-slate-900 sm:px-10 lg:px-12 lg:py-12">
                        <div class="mx-auto w-full max-w-md">
                            <a href="/" class="inline-flex items-center gap-3">
                                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-950 text-sm font-semibold text-white">
                                    CF
                                </span>
                                <span>
                                    <span class="block text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Cashflow</span>
                                    <span class="block text-lg font-semibold text-slate-950">Admin Portal</span>
                                </span>
                            </a>

                            <div class="mt-8">
                                {{ $slot }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>

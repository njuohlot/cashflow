<x-guest-layout>
    <div>
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-cyan-700">Sign In</p>
        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">
            Access the admin dashboard
        </h2>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            Use the admin email and password for this app. Self-registration is disabled.
        </p>
    </div>

    <x-auth-session-status class="mt-6 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
            <input id="email"
                   class="mt-2 block w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-cyan-500 focus:bg-white focus:ring-cyan-500"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-cyan-700 hover:text-cyan-800" href="{{ route('password.request') }}">
                        Forgot password?
                    </a>
                @endif
            </div>
            <input id="password"
                   class="mt-2 block w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-cyan-500 focus:bg-white focus:ring-cyan-500"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
            <label for="remember_me" class="inline-flex items-center text-sm text-slate-600">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-cyan-600 shadow-sm focus:ring-cyan-500" name="remember">
                <span class="ms-3">Keep me signed in</span>
            </label>
            <span class="text-xs text-slate-400">Admin only</span>
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">
                Log in
            </button>
        </div>
    </form>
</x-guest-layout>

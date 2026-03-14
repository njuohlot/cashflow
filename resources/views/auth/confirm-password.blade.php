<x-guest-layout>
    <div>
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-cyan-700">Confirm Password</p>
        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">
            Confirm admin access
        </h2>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            Re-enter your password before continuing into this protected area of the app.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password"
                   class="mt-2 block w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-cyan-500 focus:bg-white focus:ring-cyan-500"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">
                Confirm password
            </button>
        </div>
    </form>
</x-guest-layout>

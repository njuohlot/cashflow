<x-guest-layout>
    <div>
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-cyan-700">Recovery</p>
        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">
            Reset the admin password
        </h2>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            Enter the admin email address and we will send a secure reset link so you can choose a new password.
        </p>
    </div>

    <x-auth-session-status class="mt-6 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Admin email</label>
            <input id="email"
                   class="mt-2 block w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-cyan-500 focus:bg-white focus:ring-cyan-500"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="space-y-3 pt-2">
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">
                Email reset link
            </button>

            <a href="{{ route('login') }}" class="inline-flex w-full items-center justify-center rounded-2xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                Back to login
            </a>
        </div>
    </form>
</x-guest-layout>

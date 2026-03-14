<x-guest-layout>
    <div>
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-cyan-700">Verify Email</p>
        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">
            Confirm the admin email address
        </h2>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            Open the verification email we sent and click the link to finish securing this admin account.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-6 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
            {{ __('A new verification link has been sent to the admin email address.') }}
        </div>
    @endif

    <div class="mt-8 flex flex-col gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-2xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                Log out
            </button>
        </form>
    </div>
</x-guest-layout>

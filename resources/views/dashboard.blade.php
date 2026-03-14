<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Cashflow App
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Connect a location, copy the links, and launch from one screen.
                </p>
            </div>

            <div class="flex gap-2 flex-wrap">
                <a href="{{ route('ghl.connect') }}"
                   class="inline-flex items-center rounded-full bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
                    Connect Location
                </a>

                <form method="POST" action="{{ route('ghl.disconnect') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center rounded-full bg-red-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-red-700">
                        Disconnect All
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[1.2fr_1fr]">
                <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Locations</h3>
                            <p class="text-sm text-gray-500">
                                Connected locations: <span class="font-semibold text-gray-900">{{ $connectedCount }}</span>
                            </p>
                        </div>
                    </div>

                    @if ($locations->isEmpty())
                        <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-8 text-sm text-gray-600">
                            No locations are connected yet. Click <strong>Connect Location</strong> to install the app in GoHighLevel.
                        </div>
                    @else
                        <div class="mt-6 overflow-hidden rounded-xl border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr class="text-left text-gray-600">
                                        <th class="px-4 py-3 font-medium">Name</th>
                                        <th class="px-4 py-3 font-medium">Location ID</th>
                                        <th class="px-4 py-3 font-medium">Status</th>
                                        <th class="px-4 py-3 font-medium">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($locations as $loc)
                                        @php
                                            $isSelected = $selectedLocation && $selectedLocation->is($loc);
                                        @endphp
                                        <tr class="{{ $isSelected ? 'bg-indigo-50/60' : '' }}">
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900">{{ $loc->name ?: 'Untitled location' }}</div>
                                                @if ($loc->deployed_at)
                                                    <div class="text-xs text-green-700 mt-1">
                                                        Deployed {{ $loc->deployed_at->format('M d, Y H:i') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 font-mono text-xs text-gray-600">
                                                {{ $loc->location_id }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $loc->is_enabled ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                                    {{ $loc->is_enabled ? 'Enabled' : 'Disabled' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex gap-2 flex-wrap">
                                                    <a href="{{ route('dashboard', ['location' => $loc->location_id]) }}"
                                                       class="inline-flex items-center rounded-full bg-gray-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-black">
                                                        {{ $isSelected ? 'Selected' : 'Open Setup' }}
                                                    </a>

                                                    <form method="POST" action="{{ route('locations.toggle', $loc) }}">
                                                        @csrf
                                                        <button type="submit"
                                                                class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-medium {{ $loc->is_enabled ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                                                            {{ $loc->is_enabled ? 'Disable' : 'Enable' }}
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Setup</h3>

                    @if (! $selectedLocation)
                        <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-8 text-sm text-gray-600">
                            Select a location to see the public link, custom menu link, webhook URL, and secret.
                        </div>
                    @else
                        <div class="mt-4 space-y-5">
                            <div>
                                <div class="text-sm font-medium text-gray-900">{{ $selectedLocation->name ?: 'Untitled location' }}</div>
                                <div class="text-xs font-mono text-gray-500">{{ $selectedLocation->location_id }}</div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Custom Menu Link</label>
                                <div class="flex gap-2">
                                    <input id="appUrl" type="text" readonly value="{{ $appUrl }}" class="w-full rounded-lg border-gray-300 text-sm" />
                                    <button type="button" onclick="copyToClipboard('appUrl', this)" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                        Copy
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Public Link</label>
                                <div class="flex gap-2">
                                    <input id="publicUrl" type="text" readonly value="{{ $publicUrl }}" class="w-full rounded-lg border-gray-300 text-sm" />
                                    <button type="button" onclick="copyToClipboard('publicUrl', this)" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                        Copy
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Webhook URL</label>
                                <div class="flex gap-2">
                                    <input id="webhookUrl" type="text" readonly value="{{ $webhookUrl }}" class="w-full rounded-lg border-gray-300 text-sm" />
                                    <button type="button" onclick="copyToClipboard('webhookUrl', this)" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                        Copy
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Snapshot URL</label>
                                <div class="flex gap-2">
                                    <input id="snapshotUrl" type="text" readonly value="{{ $snapshotUrl }}" class="w-full rounded-lg border-gray-300 text-sm" />
                                    <button type="button" onclick="copyToClipboard('snapshotUrl', this)" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                        Copy
                                    </button>
                                </div>
                                @if (! $snapshotUrl)
                                    <p class="text-xs text-amber-700">Set <code>SNAPSHOT_URL</code> in `.env` before launch.</p>
                                @endif
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <div class="flex items-center justify-between gap-3 flex-wrap">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">Webhook Secret</div>
                                        <p class="text-xs text-gray-500">
                                            Add the raw value as the <code>X-Webhook-Secret</code> header in your GHL webhook action.
                                        </p>
                                    </div>

                                    <form method="POST" action="{{ route('locations.webhook.rotate', $selectedLocation) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-gray-900 px-3 py-2 text-xs font-medium text-white hover:bg-black">
                                            {{ $hasWebhookSecret ? 'Rotate Secret' : 'Generate Secret' }}
                                        </button>
                                    </form>
                                </div>

                                @if (session('webhook_secret_raw'))
                                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-xs text-amber-900">
                                        Copy this now. It is shown only once.
                                        <div class="mt-2 break-all font-mono">{{ session('webhook_secret_raw') }}</div>
                                    </div>
                                @elseif ($hasWebhookSecret)
                                    <p class="mt-3 text-xs text-blue-700">A webhook secret is already configured for this location.</p>
                                @else
                                    <p class="mt-3 text-xs text-gray-600">No webhook secret is configured yet.</p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-3 flex-wrap rounded-xl border border-gray-200 p-4">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">Deployment Status</div>
                                    <p class="text-xs text-gray-500">
                                        Mark it deployed once the custom menu link, public link, snapshot, and webhook are set in the location.
                                    </p>
                                </div>

                                @if (! $selectedLocation->deployed_at)
                                    <form method="POST" action="{{ route('locations.markDeployed', $selectedLocation) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-green-600 px-3 py-2 text-xs font-medium text-white hover:bg-green-700">
                                            Mark as Deployed
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-2 text-xs font-medium text-green-700">
                                        Deployed {{ $selectedLocation->deployed_at->format('M d, Y H:i') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>

    <script>
        async function copyToClipboard(inputId, btn) {
            const el = document.getElementById(inputId);
            if (!el) return;

            el.select();
            el.setSelectionRange(0, 999999);

            try {
                await navigator.clipboard.writeText(el.value);
            } catch (e) {
                document.execCommand("copy");
            }

            const original = btn.textContent;
            btn.textContent = "Copied!";
            setTimeout(() => {
                btn.textContent = original;
            }, 900);
        }
    </script>
</x-app-layout>

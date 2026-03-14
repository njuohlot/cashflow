<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Deploy</h2>
                <div class="text-sm text-gray-600 mt-1">
                    {{ $location->name ?? '-' }}
                    <span class="font-mono">({{ $location->location_id }})</span>
                </div>
            </div>

            <a href="{{ route('locations.index') }}"
               class="px-4 py-2 rounded bg-gray-100 hover:bg-gray-200 text-sm">
                Back to Locations
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 rounded border border-green-200 bg-green-50 text-green-800 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('success'))
                <div class="p-4 rounded border border-green-200 bg-green-50 text-green-800 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (! $snapshotUrl)
                <div class="p-4 rounded border border-yellow-200 bg-yellow-50 text-yellow-800 text-sm">
                    SNAPSHOT_URL is not set. Add it to your <code class="font-mono">.env</code> so clients can import your automation pack.
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6 space-y-5">
                <h3 class="text-lg font-semibold">1) Custom Menu Link URL</h3>

                <p class="text-sm text-gray-600">
                    Paste this into <strong>Settings -&gt; Custom Menu Links</strong> in the client's location.
                    This signed link does not expire, and the embedded app still supports the year filter.
                </p>

                <div class="flex gap-2">
                    <input id="appUrl" type="text" readonly
                           class="w-full rounded border-gray-300 text-sm"
                           value="{{ $appUrl }}">
                    <button type="button"
                            class="px-4 py-2 rounded bg-indigo-600 text-white text-sm"
                            onclick="copyToClipboard('appUrl', this)">
                        Copy
                    </button>
                    <a href="{{ $appUrl }}"
                       target="_blank"
                       class="px-4 py-2 rounded bg-gray-100 hover:bg-gray-200 text-sm">
                        Open
                    </a>
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 space-y-5">
                <h3 class="text-lg font-semibold">1B) Public Dashboard Link</h3>

                <p class="text-sm text-gray-600">
                    Optional share link for clients who should open the dashboard outside GHL.
                </p>

                <div class="flex gap-2">
                    <input id="dashboardUrl" type="text" readonly
                           class="w-full rounded border-gray-300 text-sm"
                           value="{{ $dashboardUrl }}">
                    <button type="button"
                            class="px-4 py-2 rounded bg-indigo-600 text-white text-sm"
                            onclick="copyToClipboard('dashboardUrl', this)">
                        Copy
                    </button>
                    <a href="{{ $dashboardUrl }}"
                       target="_blank"
                       class="px-4 py-2 rounded bg-gray-100 hover:bg-gray-200 text-sm">
                        Open
                    </a>
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 space-y-5">
                <h3 class="text-lg font-semibold">2) Webhook URL</h3>

                <p class="text-sm text-gray-600">
                    In the client's workflow, add a webhook action and paste this URL. Use <strong>POST</strong> with JSON.
                </p>

                <div class="flex gap-2">
                    <input id="webhookUrl" type="text" readonly
                           class="w-full rounded border-gray-300 text-sm"
                           value="{{ $webhookUrl }}">
                    <button type="button"
                            class="px-4 py-2 rounded bg-indigo-600 text-white text-sm"
                            onclick="copyToClipboard('webhookUrl', this)">
                        Copy
                    </button>
                </div>

                <div class="text-sm text-gray-600 mt-2">
                    Example JSON body:
                    <pre class="mt-2 p-3 rounded bg-gray-50 border text-xs overflow-auto"><code>{
  "opportunityId": "OPP123",
  "status": "won",
  "locationId": "{{ $location->location_id }}"
}</code></pre>
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 space-y-5">
                <h3 class="text-lg font-semibold">2B) Webhook Secret Header</h3>

                <p class="text-sm text-gray-600">
                    Recommended for production. If a secret is configured, the workflow must send the
                    <code class="font-mono">X-Webhook-Secret</code> header with the raw value.
                </p>

                @if (session('webhook_secret_raw'))
                    <div class="p-4 rounded border border-amber-200 bg-amber-50 text-amber-900 text-sm">
                        Copy this secret now. It is only shown once after rotation.
                        <div class="mt-2 font-mono break-all">{{ session('webhook_secret_raw') }}</div>
                    </div>
                @elseif ($hasWebhookSecret)
                    <div class="p-4 rounded border border-blue-200 bg-blue-50 text-blue-900 text-sm">
                        A webhook secret is already configured for this location. Rotate it if you need a new value.
                    </div>
                @else
                    <div class="p-4 rounded border border-gray-200 bg-gray-50 text-gray-700 text-sm">
                        No webhook secret is configured yet. The signed URL still protects the endpoint, but the extra header is safer for launch.
                    </div>
                @endif

                <form method="POST" action="{{ route('locations.webhook.rotate', $location) }}">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded bg-indigo-600 text-white text-sm">
                        {{ $hasWebhookSecret ? 'Rotate Webhook Secret' : 'Generate Webhook Secret' }}
                    </button>
                </form>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <h3 class="text-lg font-semibold">3) Import Snapshot</h3>

                <p class="text-sm text-gray-600">
                    Client should open this snapshot link and import it into the same location.
                </p>

                <div class="flex gap-2">
                    <input id="snapshotUrl" type="text" readonly
                           class="w-full rounded border-gray-300 text-sm"
                           value="{{ $snapshotUrl }}">
                    <button type="button"
                            class="px-4 py-2 rounded bg-indigo-600 text-white text-sm"
                            onclick="copyToClipboard('snapshotUrl', this)">
                        Copy
                    </button>
                    @if ($snapshotUrl)
                        <a href="{{ $snapshotUrl }}" target="_blank"
                           class="px-4 py-2 rounded bg-gray-100 hover:bg-gray-200 text-sm">
                            Open
                        </a>
                    @endif
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-2">4) Client Checklist</h3>

                <ol class="list-decimal ml-5 text-sm text-gray-700 space-y-2">
                    <li>Import the snapshot into the location.</li>
                    <li>Paste the webhook URL into the workflow action.</li>
                    <li>If you generated a webhook secret, add it as the <code class="font-mono">X-Webhook-Secret</code> header.</li>
                    <li>Add a custom menu link in the location using the app URL above.</li>
                    <li>Test by moving an opportunity to <strong>Won</strong> and confirm projected records appear.</li>
                </ol>
            </div>

            @if (! $location->deployed_at)
                <form method="POST" action="{{ route('locations.markDeployed', $location) }}">
                    @csrf
                    <button type="submit"
                            style="
                                display: inline-block;
                                padding: 10px 20px;
                                border-radius: 50px;
                                border: none;
                                background: linear-gradient(135deg, #6366f1, #4f46e5);
                                color: #ffffff;
                                font-weight: 500;
                                font-family: Arial, sans-serif;
                                cursor: pointer;
                                margin-top: 10px;
                                box-shadow: 0 4px 12px rgba(99,102,241,0.3);
                                transition: all 0.3s ease;
                            "
                            onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 18px rgba(99,102,241,0.4)'"
                            onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(99,102,241,0.3)'">
                        Mark as Deployed
                    </button>
                </form>
            @else
                <div class="px-3 py-2 bg-green-100 text-green-800 rounded text-sm">
                    Deployed on {{ $location->deployed_at->format('M d, Y H:i') }}
                </div>
            @endif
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
                const old = btn.textContent;
                btn.textContent = "Copied!";
                setTimeout(() => btn.textContent = old, 900);
            } catch (e) {
                document.execCommand('copy');
                const old = btn.textContent;
                btn.textContent = "Copied!";
                setTimeout(() => btn.textContent = old, 900);
            }
        }
    </script>
</x-app-layout>

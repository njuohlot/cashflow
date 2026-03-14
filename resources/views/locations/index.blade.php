<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Locations
            </h2>
            <div class="mb-4 flex gap-2 flex-wrap">
    <a href="{{ route('ghl.connect') }}"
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
        
        box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        transition: all 0.3s ease;
    "
    onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 18px rgba(99,102,241,0.4)'"
    onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(99,102,241,0.3)'"
>
        Connect Another Location
    </a>

    <a href="{{ route('dashboard') }}"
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
        
        box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        transition: all 0.3s ease;
    "
    onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 18px rgba(99,102,241,0.4)'"
    onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(99,102,241,0.3)'"
>
        Back to Dashboard
    </a>
</div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6">

                @if (session('status'))
                    <div class="mb-4 p-3 rounded bg-green-50 text-green-700">
                        {{ session('status') }}
                    </div>
                @endif

              

                <hr class="my-6" />

                {{-- ✅ SECTION: Manage Locations --}}
                <h3 class="text-lg font-semibold mb-3">Manage Locations</h3>

                <div class="overflow-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                        <tr class="text-left text-gray-600">
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Location ID</th>
                            <th class="py-2 pr-4">Enabled</th>
                            <th class="py-2 pr-4">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($locations as $loc)
                            <tr class="border-t">
                                <td class="py-2 pr-4 break-words" style="max-width:100px !important;">
    {{ $loc->name ?? '—' }}
</td>

<td class="py-2 pr-4 font-mono whitespace-nowrap">
    {{ $loc->location_id }}
</td>
                                <td class="py-2 pr-4">
                                    <span class="px-2 py-1 rounded text-xs {{ $loc->is_enabled ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $loc->is_enabled ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="py-2 pr-4">
                                    <div class="flex gap-2 flex-wrap">
                                        <a class="px-3 py-1 rounded bg-gray-100" href="{{ route('locations.deploy', $loc) }}">
                                            Deploy
                                        </a>

                                        {{-- ✅ FORM 2: Toggle enabled --}}
                                        <form method="POST" action="{{ route('locations.toggle', $loc) }}">
                                            @csrf
                                            <button class="px-3 py-1 rounded {{ $loc->is_enabled ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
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

            </div>
        </div>
    </div>
</x-app-layout>
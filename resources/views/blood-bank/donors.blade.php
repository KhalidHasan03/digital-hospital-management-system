<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Blood Donors & Stock</h2></x-slot>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status')) <div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div> @endif
            @if($errors->any()) <div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div> @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold mb-3">Add Blood Group</h3>
                    <form method="POST" action="{{ route('blood-bank.groups.store') }}" class="flex gap-2">@csrf<input name="name" placeholder="A+" class="rounded border-gray-300" required><x-primary-button>Add</x-primary-button></form>
                    <h3 class="font-semibold mt-6 mb-3">Add Component</h3>
                    <form method="POST" action="{{ route('blood-bank.components.store') }}" class="flex gap-2">@csrf<input name="name" placeholder="Whole Blood" class="rounded border-gray-300" required><x-primary-button>Add</x-primary-button></form>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold mb-3">Add Donor</h3>
                    <form method="POST" action="{{ route('blood-bank.donors.store') }}" class="space-y-2">
                        @csrf
                        <input name="name" placeholder="Donor name" class="w-full rounded border-gray-300" required>
                        <select name="blood_group_id" class="w-full rounded border-gray-300" required><option value="">Blood group</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select>
                        <input name="phone" placeholder="Phone" class="w-full rounded border-gray-300">
                        <label class="text-sm"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                        <div><x-primary-button>Save Donor</x-primary-button></div>
                    </form>
                </div>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Record Donation / Add Bag</h3>
                <form method="POST" action="{{ route('blood-bank.donations.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @csrf
                    <select name="blood_donor_id" class="rounded border-gray-300" required><option value="">Donor</option>@foreach($donors as $d)<option value="{{ $d->id }}">{{ $d->name }} ({{ $d->bloodGroup?->name }})</option>@endforeach</select>
                    <select name="blood_component_id" class="rounded border-gray-300" required><option value="">Component</option>@foreach($components as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    <input name="bag_no" placeholder="Bag No" class="rounded border-gray-300" required>
                    <input type="date" name="donated_at" value="{{ now()->toDateString() }}" class="rounded border-gray-300" required>
                    <input type="date" name="expiry_date" value="{{ now()->addDays(35)->toDateString() }}" class="rounded border-gray-300" required>
                    <input type="number" step="1" name="quantity_ml" value="450" class="rounded border-gray-300">
                    <div class="md:col-span-3"><x-primary-button>Save Donation</x-primary-button></div>
                </form>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Recent Bags / Stock</h3>
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b"><th class="text-left py-2">Bag</th><th class="text-left">Group</th><th class="text-left">Component</th><th class="text-left">Expiry</th><th class="text-left">Status</th><th class="text-left">Donor</th></tr></thead>
                    <tbody>
                    @foreach($bags as $b)
                        <tr class="border-b">
                            <td class="py-2">{{ $b->bag_no }}</td><td>{{ $b->bloodGroup?->name }}</td><td>{{ $b->component?->name }}</td><td>{{ $b->expiry_date?->format('Y-m-d') }}</td><td>{{ $b->status }}</td><td>{{ $b->donation?->donor?->name }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="mt-4"><a href="{{ route('blood-bank.index') }}" class="underline text-sm text-gray-600">Back to issues</a></div>
            </div>
        </div>
    </div>
</x-app-layout>

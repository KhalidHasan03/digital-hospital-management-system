<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Patients</h2>
            @can('patients.add')
            <a href="{{ route('patients.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Add Patient</a>
            @endcan
        </div>
    </x-slot>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
            <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                <div class="relative min-w-0 flex-1"><x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /><input name="q" value="{{ $search }}" placeholder="Search name, phone, or patient number" class="ui-input h-10 pl-9 text-sm" /></div>
                <button class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800"><x-icons.search class="h-4 w-4" />Search patients</button>
                @if($search !== '')<a href="{{ route('patients.index') }}" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-ink-200 px-4 text-sm font-semibold text-ink-600 hover:bg-canvas"><x-icons.close class="h-4 w-4" />Reset filters</a>@endif
            </form>
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="p-3">Patient No</th><th class="p-3">Name</th><th class="p-3">Phone</th><th class="p-3">DOB</th><th class="p-3">Status</th><th class="p-3">Actions</th></tr></thead>
                    <tbody>
                    @foreach($patients as $p)
                        <tr class="border-b">
                            <td class="p-3">{{ $p->patient_no }}</td>
                            <td class="p-3">{{ $p->name }}</td>
                            <td class="p-3">{{ $p->phone }}</td>
                            <td class="p-3">{{ optional($p->dob)->format('Y-m-d') }}</td>
                            <td class="p-3">{{ $p->is_dead ? 'Deceased' : ($p->is_active ? 'Active' : 'Disabled') }}</td>
                            <td class="p-3 space-x-2">
                                @can('patients.view')<a class="text-indigo-600" href="{{ route('patients.show',$p) }}">View</a>@endcan
                                @can('patients.edit')<a class="text-blue-600" href="{{ route('patients.edit',$p) }}">Edit</a>@endcan
                            </td>
                        </tr>
                    @endforeach
                    @if($patients->isEmpty())<tr><td colspan="6" class="p-5"><x-ui.empty-state title="No patients found" description="Try another name, phone number, or patient number." /></td></tr>@endif
                    </tbody>
                </table>
            </div>
            {{ $patients->links() }}

            @can('patients.add')
            <div class="bg-white p-4 shadow-sm rounded">
                <h3 class="font-semibold mb-2">Import Patients (CSV)</h3>
                <p class="text-sm text-gray-600 mb-2">Columns: name,guardian_name,gender,dob,phone,email,address,blood_group</p>
                <form method="POST" action="{{ route('patients.import') }}" enctype="multipart/form-data" class="flex gap-2 items-center">
                    @csrf
                    <input type="file" name="file" required class="border p-2 rounded w-full" />
                    <button class="px-4 py-2 bg-gray-800 text-white rounded">Import</button>
                </form>
            </div>
            @endcan
        </div>
    </div>
</x-app-layout>

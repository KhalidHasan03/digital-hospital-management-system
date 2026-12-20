<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Records</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Birth &amp; Death Records</h1>
            <p class="mt-1 text-sm text-ink-500">Register vital events and generate their certificates.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
            @endif
            @if($errors->any())
                <x-ui.banner tone="danger">{{ $errors->first() }}</x-ui.banner>
            @endif

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Manual Birth Record</h2>
                            <p class="mt-1 text-sm text-ink-500">Register a birth and its attending details.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('vital.births.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Child name</span>
                                <input name="child_name" placeholder="Child name" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <span class="ui-label">Gender</span>
                                    <input name="gender" placeholder="Gender" class="ui-input mt-1.5 h-11">
                                </div>
                                <div>
                                    <span class="ui-label">Birth at</span>
                                    <input type="datetime-local" name="birth_at" value="{{ now() }}" class="ui-input mt-1.5 h-11" required>
                                </div>
                            </div>
                            <div>
                                <span class="ui-label">Place</span>
                                <input name="place" placeholder="Place" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Mother patient (optional)</span>
                                <select name="mother_patient_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10"><option value="">Mother patient (optional)</option>@foreach($mothers as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Father name</span>
                                <input name="father_name" placeholder="Father name" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Attending doctor (optional)</span>
                                <select name="doctor_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10"><option value="">Attending doctor (optional)</option>@foreach($doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Weight (kg)</span>
                                <input type="number" step="0.01" name="weight_kg" placeholder="Weight (kg)" class="ui-input mt-1.5 h-11 tabular-nums">
                            </div>
                            <div>
                                <span class="ui-label">Note</span>
                                <input name="note" placeholder="Note" class="ui-input mt-1.5 h-11">
                            </div>
                            <button type="submit" class="ui-btn-primary">Save Birth</button>
                        </form>
                    </div>
                </div>

                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Death Record (marks patient deceased)</h2>
                            <p class="mt-1 text-sm text-ink-500">Register a death and its certifying details.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('vital.deaths.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Patient</span>
                                <select name="patient_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Select patient</option>@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Death at</span>
                                <input type="datetime-local" name="death_at" value="{{ now() }}" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">Place</span>
                                <input name="place" placeholder="Place" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Cause</span>
                                <input name="cause" placeholder="Cause" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Certifying doctor (optional)</span>
                                <select name="doctor_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10"><option value="">Certifying doctor (optional)</option>@foreach($doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Note</span>
                                <input name="note" placeholder="Note" class="ui-input mt-1.5 h-11">
                            </div>
                            <button type="submit" class="ui-btn-danger">Save Death</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Birth Records</h2>
                        <p class="mt-1 text-sm text-ink-500">Registered births and certificates.</p>
                    </div>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[820px]">
                        <thead><tr><th scope="col" class="ui-th">Cert</th><th scope="col" class="ui-th">Child</th><th scope="col" class="ui-th">Birth At</th><th scope="col" class="ui-th">Mother</th><th scope="col" class="ui-th">Doctor</th><th scope="col" class="ui-th">PDF</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($births as $r)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900 tabular-nums">{{ $r->certificate_no }}</td>
                                    <td class="ui-td">{{ $r->child_name }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ optional($r->birth_at)->format('Y-m-d H:i') }}</td>
                                    <td class="ui-td">{{ $r->mother?->name ?? '-' }}</td>
                                    <td class="ui-td">{{ $r->doctor?->name ?? '-' }}</td>
                                    <td class="ui-td"><a class="ui-link text-sm font-semibold" href="{{ route('vital.births.certificate', $r) }}">Certificate</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10"><x-ui.empty-state title="No birth records" description="Registered births will be listed here." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $births->links() }}</div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Death Records</h2>
                        <p class="mt-1 text-sm text-ink-500">Registered deaths and certificates.</p>
                    </div>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[820px]">
                        <thead><tr><th scope="col" class="ui-th">Cert</th><th scope="col" class="ui-th">Patient</th><th scope="col" class="ui-th">Death At</th><th scope="col" class="ui-th">Cause</th><th scope="col" class="ui-th">Doctor</th><th scope="col" class="ui-th">PDF</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($deaths as $r)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900 tabular-nums">{{ $r->certificate_no }}</td>
                                    <td class="ui-td">{{ $r->patient?->name }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ optional($r->death_at)->format('Y-m-d H:i') }}</td>
                                    <td class="ui-td">{{ $r->cause }}</td>
                                    <td class="ui-td">{{ $r->doctor?->name ?? '-' }}</td>
                                    <td class="ui-td"><a class="ui-link text-sm font-semibold" href="{{ route('vital.deaths.certificate', $r) }}">Certificate</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10"><x-ui.empty-state title="No death records" description="Registered deaths will be listed here." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $deaths->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>

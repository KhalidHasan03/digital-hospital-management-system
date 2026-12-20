<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Clinical</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">New Appointment</h1>
            <p class="mt-1 text-sm text-ink-500">Schedule a patient visit and capture visit details.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Appointment Details</h2>
                    <p class="mt-1 text-sm text-ink-500">Fields marked with * are required.</p>
                </div>
            </div>
            <div class="ui-card-body">
                @include('appointments.partials.form', [
                    'patients' => $patients,
                    'doctors' => $doctors,
                    'action' => route('appointments.store'),
                    'cancelHref' => route('appointments.index'),
                    'submitLabel' => 'Create Appointment',
                ])
            </div>
        </div>
    </div>
</x-app-layout>

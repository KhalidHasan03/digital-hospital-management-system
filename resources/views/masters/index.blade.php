<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Data</h2></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3">
        @foreach(['shifts'=>'Shifts','charge-categories'=>'Charge Categories','charges'=>'Charges','floors'=>'Floors','bed-types'=>'Bed Types','bed-groups'=>'Bed Groups','beds'=>'Beds','tpa-organizations'=>'TPA Organizations','medicine-categories'=>'Medicine Categories','medicine-companies'=>'Medicine Companies','suppliers'=>'Suppliers'] as $key=>$label)
            <a class="p-3 border rounded hover:bg-gray-50" href="{{ route('masters.'.$key.'.index') }}">{{ $label }}</a>
        @endforeach
        <a class="p-3 border rounded hover:bg-gray-50" href="{{ route('masters.doctor-schedules.index') }}">Doctor Schedules</a>
    </div></div></div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Master: {{ $resource }}</h2><a href="{{ route('masters.index') }}" class="text-indigo-600">Back</a></div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-4 shadow-sm rounded">
            <form method="POST" action="{{ route('masters.'.$resource.'.store') }}" class="grid grid-cols-3 gap-3">
                @csrf
                @include('masters._fields', ['item' => null, 'resource' => $resource])
                <div class="col-span-3"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Add</button></div>
            </form>
        </div>
        <div class="bg-white p-4 shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">ID</th><th class="p-2">Name</th><th class="p-2">Active</th><th class="p-2">Actions</th></tr></thead>
            <tbody>
            @foreach($items as $item)
                <tr class="border-b align-top">
                    <td class="p-2">{{ $item->id }}</td>
                    <td class="p-2">
                        <form method="POST" action="{{ route('masters.'.$resource.'.update', $item->id) }}" class="grid grid-cols-3 gap-2">
                            @csrf @method('PUT')
                            @include('masters._fields', ['item' => $item, 'resource' => $resource])
                            <div class="col-span-3"><button class="px-3 py-1 bg-blue-600 text-white rounded text-xs">Save</button></div>
                        </form>
                    </td>
                    <td class="p-2">{{ ($item->is_active ?? true) ? 'Yes' : 'No' }}</td>
                    <td class="p-2">
                        <form method="POST" action="{{ route('masters.'.$resource.'.destroy',$item->id) }}">@csrf @method('DELETE')<button class="px-3 py-1 bg-red-600 text-white rounded text-xs" onclick="return confirm('Delete?')">Delete</button></form>
                    </td>
                </tr>
            @endforeach
            </tbody></table>
            <div class="mt-3">{{ $items->links() }}</div>
        </div>
    </div></div>
</x-app-layout>

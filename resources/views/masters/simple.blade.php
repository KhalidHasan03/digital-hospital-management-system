<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="ui-kicker">Master Data</p>
                <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">{{ \Illuminate\Support\Str::of($resource)->replace('-', ' ')->title() }}</h2>
            </div>
            <a href="{{ route('masters.index') }}" class="ui-btn-secondary">Back</a>
        </div>
    </x-slot>
    <div class="space-y-4">
        @if(session('status'))<x-ui.banner variant="success">{{ session('status') }}</x-ui.banner>@endif

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Add New</p>
                    <p class="mt-1 text-sm text-ink-500">Create a new {{ \Illuminate\Support\Str::singular(str_replace('-', ' ', $resource)) }} record.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <form method="POST" action="{{ route('masters.'.$resource.'.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    @csrf
                    @include('masters._fields', ['item' => null, 'resource' => $resource])
                    <div class="md:col-span-3 flex items-center justify-end">
                        <button class="ui-btn-primary">Add</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Records</p>
                    <p class="mt-1 text-sm text-ink-500">Edit inline or remove unused entries.</p>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $items->total() }} total</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">ID</th>
                            <th class="ui-th">Details</th>
                            <th class="ui-th">Status</th>
                            <th class="ui-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($items as $item)
                        <tr class="align-top">
                            <td class="ui-td-num w-20">{{ $item->id }}</td>
                            <td class="ui-td">
                                <form method="POST" action="{{ route('masters.'.$resource.'.update', $item->id) }}" class="grid grid-cols-1 gap-2 md:grid-cols-3">
                                    @csrf @method('PUT')
                                    @include('masters._fields', ['item' => $item, 'resource' => $resource])
                                    <div class="md:col-span-3">
                                        <button class="ui-btn-secondary !px-3 !py-1.5 !text-xs">Save</button>
                                    </div>
                                </form>
                            </td>
                            <td class="ui-td">
                                @if($item->is_active ?? true)
                                    <x-ui.status-pill status="active">Active</x-ui.status-pill>
                                @else
                                    <x-ui.status-pill status="inactive">Inactive</x-ui.status-pill>
                                @endif
                            </td>
                            <td class="ui-td text-right">
                                <form method="POST" action="{{ route('masters.'.$resource.'.destroy',$item->id) }}" class="inline">
                                    @csrf @method('DELETE')
                                    <button class="ui-btn-danger !px-3 !py-1.5 !text-xs" onclick="return confirm('Delete?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10">
                                <x-ui.empty-state title="No records yet" description="Add the first {{ \Illuminate\Support\Str::singular(str_replace('-', ' ', $resource)) }} using the form above." />
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-ink-200 px-5 py-4">{{ $items->links() }}</div>
        </div>
    </div>
</x-app-layout>

@php $v = fn($key, $default='') => old($key, $item?->{$key} ?? $default); @endphp
<input name="name" value="{{ $v('name') }}" placeholder="Name" class="ui-input mt-1" required>
@if($resource==='shifts')
    <input name="start_time" value="{{ $v('start_time') }}" placeholder="Start (08:00:00)" class="ui-input mt-1">
    <input name="end_time" value="{{ $v('end_time') }}" placeholder="End (14:00:00)" class="ui-input mt-1">
@elseif($resource==='charge-categories')
    <input name="type" value="{{ $v('type','general') }}" placeholder="Type" class="ui-input mt-1">
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="ui-input mt-1">
@elseif($resource==='charges')
    <select name="charge_category_id" class="ui-input ui-select-custom mt-1" required>
        <option value="">Select charge category</option>
        @foreach($options['chargeCategories'] ?? [] as $category)
            <option value="{{ $category->id }}" @selected((string) $v('charge_category_id') === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <input name="code" value="{{ $v('code') }}" placeholder="Code" class="ui-input mt-1">
    <input name="standard_charge" value="{{ $v('standard_charge',0) }}" placeholder="Standard" class="ui-input mt-1" required>
    <input name="tax_percent" value="{{ $v('tax_percent',0) }}" placeholder="Tax %" class="ui-input mt-1">
    <input name="tpa_charge" value="{{ $v('tpa_charge',0) }}" placeholder="TPA Charge" class="ui-input mt-1">
@elseif($resource==='floors')
    <input name="code" value="{{ $v('code') }}" placeholder="Code" class="ui-input mt-1">
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="ui-input mt-1">
@elseif($resource==='bed-groups')
    <select name="floor_id" class="ui-input ui-select-custom mt-1" required>
        <option value="">Select floor</option>
        @foreach($options['floors'] ?? [] as $floor)
            <option value="{{ $floor->id }}" @selected((string) $v('floor_id') === (string) $floor->id)>{{ $floor->name }}</option>
        @endforeach
    </select>
    <select name="bed_type_id" class="ui-input ui-select-custom mt-1" required>
        <option value="">Select bed type</option>
        @foreach($options['bedTypes'] ?? [] as $bedType)
            <option value="{{ $bedType->id }}" @selected((string) $v('bed_type_id') === (string) $bedType->id)>{{ $bedType->name }}</option>
        @endforeach
    </select>
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="ui-input mt-1">
@elseif($resource==='beds')
    <select name="bed_group_id" class="ui-input ui-select-custom mt-1" required>
        <option value="">Select bed group</option>
        @foreach($options['bedGroups'] ?? [] as $bedGroup)
            <option value="{{ $bedGroup->id }}" @selected((string) $v('bed_group_id') === (string) $bedGroup->id)>{{ $bedGroup->name }}</option>
        @endforeach
    </select>
    <select name="bed_type_id" class="ui-input ui-select-custom mt-1" required>
        <option value="">Select bed type</option>
        @foreach($options['bedTypes'] ?? [] as $bedType)
            <option value="{{ $bedType->id }}" @selected((string) $v('bed_type_id') === (string) $bedType->id)>{{ $bedType->name }}</option>
        @endforeach
    </select>
    <input name="daily_charge" value="{{ $v('daily_charge',0) }}" placeholder="Daily charge" class="ui-input mt-1">
    <input name="status" value="{{ $v('status','active') }}" placeholder="Status" class="ui-input mt-1">
@elseif($resource==='tpa-organizations')
    <input name="code" value="{{ $v('code') }}" placeholder="Code" class="ui-input mt-1">
    <input name="contact_person" value="{{ $v('contact_person') }}" placeholder="Contact" class="ui-input mt-1">
    <input name="phone" value="{{ $v('phone') }}" placeholder="Phone" class="ui-input mt-1">
    <input name="email" value="{{ $v('email') }}" placeholder="Email" class="ui-input mt-1">
@elseif($resource==='suppliers')
    <input name="contact_person" value="{{ $v('contact_person') }}" placeholder="Contact person" class="ui-input mt-1">
    <input name="phone" value="{{ $v('phone') }}" placeholder="Phone" class="ui-input mt-1">
    <input name="email" value="{{ $v('email') }}" placeholder="Email" class="ui-input mt-1">
    <input name="address" value="{{ $v('address') }}" placeholder="Address" class="ui-input mt-1">
@else
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="ui-input mt-1">
@endif
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked((bool)$v('is_active', true)) class="rounded border-ink-300 text-brand-600 focus:ring-brand-500/25"> Active</label>

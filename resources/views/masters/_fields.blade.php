@php $v = fn($key, $default='') => old($key, $item?->{$key} ?? $default); @endphp
<input name="name" value="{{ $v('name') }}" placeholder="Name" class="border rounded p-2" required>
@if($resource==='shifts')
    <input name="start_time" value="{{ $v('start_time') }}" placeholder="Start (08:00:00)" class="border rounded p-2">
    <input name="end_time" value="{{ $v('end_time') }}" placeholder="End (14:00:00)" class="border rounded p-2">
@elseif($resource==='charge-categories')
    <input name="type" value="{{ $v('type','general') }}" placeholder="Type" class="border rounded p-2">
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="border rounded p-2">
@elseif($resource==='charges')
    <input name="charge_category_id" value="{{ $v('charge_category_id') }}" placeholder="Category ID" class="border rounded p-2" required>
    <input name="code" value="{{ $v('code') }}" placeholder="Code" class="border rounded p-2">
    <input name="standard_charge" value="{{ $v('standard_charge',0) }}" placeholder="Standard" class="border rounded p-2" required>
    <input name="tax_percent" value="{{ $v('tax_percent',0) }}" placeholder="Tax %" class="border rounded p-2">
    <input name="tpa_charge" value="{{ $v('tpa_charge',0) }}" placeholder="TPA Charge" class="border rounded p-2">
@elseif($resource==='floors')
    <input name="code" value="{{ $v('code') }}" placeholder="Code" class="border rounded p-2">
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="border rounded p-2">
@elseif($resource==='bed-groups')
    <input name="floor_id" value="{{ $v('floor_id') }}" placeholder="Floor ID" class="border rounded p-2" required>
    <input name="bed_type_id" value="{{ $v('bed_type_id') }}" placeholder="Bed Type ID" class="border rounded p-2" required>
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="border rounded p-2">
@elseif($resource==='beds')
    <input name="bed_group_id" value="{{ $v('bed_group_id') }}" placeholder="Bed Group ID" class="border rounded p-2" required>
    <input name="bed_type_id" value="{{ $v('bed_type_id') }}" placeholder="Bed Type ID" class="border rounded p-2" required>
    <input name="daily_charge" value="{{ $v('daily_charge',0) }}" placeholder="Daily charge" class="border rounded p-2">
    <input name="status" value="{{ $v('status','active') }}" placeholder="Status" class="border rounded p-2">
@elseif($resource==='tpa-organizations')
    <input name="code" value="{{ $v('code') }}" placeholder="Code" class="border rounded p-2">
    <input name="contact_person" value="{{ $v('contact_person') }}" placeholder="Contact" class="border rounded p-2">
    <input name="phone" value="{{ $v('phone') }}" placeholder="Phone" class="border rounded p-2">
    <input name="email" value="{{ $v('email') }}" placeholder="Email" class="border rounded p-2">
@elseif($resource==='suppliers')
    <input name="contact_person" value="{{ $v('contact_person') }}" placeholder="Contact person" class="border rounded p-2">
    <input name="phone" value="{{ $v('phone') }}" placeholder="Phone" class="border rounded p-2">
    <input name="email" value="{{ $v('email') }}" placeholder="Email" class="border rounded p-2">
    <input name="address" value="{{ $v('address') }}" placeholder="Address" class="border rounded p-2">
@else
    <input name="description" value="{{ $v('description') }}" placeholder="Description" class="border rounded p-2">
@endif
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked((bool)$v('is_active', true))> Active</label>

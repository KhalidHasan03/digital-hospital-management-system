<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BedAllotment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SimpleMasterController extends Controller
{
    public function index(Request $request): View
    {
        $model = $request->route('model');
        $resource = $request->route('resource');
        $items = $model::query()->latest('id')->paginate(20);

        return view('masters.simple', compact('items', 'resource', 'model'));
    }

    public function store(Request $request): RedirectResponse
    {
        $model = $request->route('model');
        $resource = $request->route('resource');
        $data = $this->validated($request, $resource);

        if ($resource === 'beds' && ($data['status'] ?? 'available') === 'occupied') {
            return back()->withErrors(['status' => 'Cannot manually create a bed as occupied without an active allotment.'])->withInput();
        }

        $model::create($data);

        return redirect()->route("masters.{$resource}.index")->with('status', 'Created.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $model = $request->route('model');
        $resource = $request->route('resource');
        $item = $model::findOrFail($id);
        $data = $this->validated($request, $resource);

        if ($resource === 'beds') {
            $hasActiveAllotment = BedAllotment::query()
                ->where('bed_id', $item->id)
                ->where('is_active', true)
                ->exists();

            if ($hasActiveAllotment) {
                if (($data['status'] ?? $item->status) !== 'occupied') {
                    return back()->withErrors(['status' => 'Cannot change bed status while it has an active allotment. Transfer/discharge the patient first.'])->withInput();
                }
                if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                    return back()->withErrors(['is_active' => 'Cannot deactivate a bed with an active allotment.'])->withInput();
                }
            }

            if (! $hasActiveAllotment && ($data['status'] ?? $item->status) === 'occupied') {
                return back()->withErrors(['status' => 'Cannot manually mark a bed occupied without an active allotment.'])->withInput();
            }
        }

        $item->update($data);

        return redirect()->route("masters.{$resource}.index")->with('status', 'Updated.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $model = $request->route('model');
        $resource = $request->route('resource');
        $item = $model::findOrFail($id);

        if ($resource === 'beds') {
            $hasActiveAllotment = BedAllotment::query()
                ->where('bed_id', $item->id)
                ->where('is_active', true)
                ->exists();
            if ($hasActiveAllotment) {
                return back()->withErrors(['bed' => 'Cannot delete a bed with an active allotment.']);
            }
        }

        $item->delete();

        return redirect()->route("masters.{$resource}.index")->with('status', 'Deleted.');
    }

    private function validated(Request $request, string $resource): array
    {
        $rules = match ($resource) {
            'shifts' => ['name' => 'required|string|max:100', 'start_time' => 'nullable', 'end_time' => 'nullable', 'is_active' => 'nullable|boolean'],
            'charge-categories' => ['name' => 'required|string|max:150', 'type' => 'nullable|string|max:50', 'description' => 'nullable|string', 'is_active' => 'nullable|boolean'],
            'charges' => ['charge_category_id' => 'required|exists:charge_categories,id', 'name' => 'required|string|max:150', 'code' => 'nullable|string|max:50', 'standard_charge' => 'required|numeric|min:0', 'tax_percent' => 'nullable|numeric|min:0', 'tpa_charge' => 'nullable|numeric|min:0', 'is_active' => 'nullable|boolean'],
            'floors' => ['name' => 'required|string|max:100', 'code' => 'nullable|string|max:50', 'description' => 'nullable|string', 'is_active' => 'nullable|boolean'],
            'bed-types' => ['name' => 'required|string|max:100', 'is_active' => 'nullable|boolean'],
            'bed-groups' => ['name' => 'required|string|max:100', 'floor_id' => 'required|exists:floors,id', 'bed_type_id' => 'required|exists:bed_types,id', 'description' => 'nullable|string', 'is_active' => 'nullable|boolean'],
            'beds' => ['name' => 'required|string|max:100', 'bed_group_id' => 'required|exists:bed_groups,id', 'bed_type_id' => 'required|exists:bed_types,id', 'daily_charge' => 'nullable|numeric|min:0', 'status' => 'nullable|string|max:20', 'is_active' => 'nullable|boolean'],
            'tpa-organizations' => ['name' => 'required|string|max:150', 'code' => 'nullable|string|max:50', 'contact_person' => 'nullable|string|max:150', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:255', 'address' => 'nullable|string', 'is_active' => 'nullable|boolean'],
            'medicine-categories' => ['name' => 'required|string|max:150', 'is_active' => 'nullable|boolean'],
            'medicine-companies' => ['name' => 'required|string|max:150', 'is_active' => 'nullable|boolean'],
            'suppliers' => ['name' => 'required|string|max:150', 'contact_person' => 'nullable|string|max:150', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:255', 'address' => 'nullable|string', 'is_active' => 'nullable|boolean'],
            default => ['name' => 'required|string|max:255', 'is_active' => 'nullable|boolean'],
        };
        $data = $request->validate($rules);
        if (array_key_exists('is_active', $rules)) {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }
}

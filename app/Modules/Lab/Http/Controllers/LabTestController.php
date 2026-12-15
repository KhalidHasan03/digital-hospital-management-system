<?php

namespace App\Modules\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LabTestController extends Controller
{
    public function index(string $labType): View
    {
        $categories = LabTestCategory::query()->where('lab_type', $labType)->orderBy('name')->get();
        $tests = LabTest::query()->with(['category', 'parameters'])->where('lab_type', $labType)->orderBy('name')->get();

        return view('lab.tests', compact('labType', 'categories', 'tests'));
    }

    public function storeCategory(Request $request, string $labType): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'is_active' => ['nullable', 'boolean']]);
        LabTestCategory::create(['name' => $data['name'], 'lab_type' => $labType, 'is_active' => $request->boolean('is_active', true)]);

        return back()->with('status', 'Category saved.');
    }

    public function storeTest(Request $request, string $labType): RedirectResponse
    {
        $data = $request->validate([
            'lab_test_category_id' => ['nullable', 'exists:lab_test_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:50'],
            'standard_charge' => ['required', 'numeric', 'min:0'],
            'report_days' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['lab_type'] = $labType;
        $data['is_active'] = $request->boolean('is_active', true);
        LabTest::create($data);

        return back()->with('status', 'Test saved.');
    }

    public function storeParameter(Request $request, string $labType, LabTest $test): RedirectResponse
    {
        abort_unless($test->lab_type === $labType, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'reference_range' => ['nullable', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $test->parameters()->create($data);

        return back()->with('status', 'Parameter saved.');
    }
}

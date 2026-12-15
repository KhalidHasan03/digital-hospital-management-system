<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(): View
    {
        $complaints = Complaint::query()->with('assignee')->latest('date')->latest()->paginate(25);
        $staff = Staff::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('front-office.complaints', compact('complaints', 'staff'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'complainant_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'complaint_type' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'max:100'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:staff,id'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'open';
        Complaint::create($data);

        return back()->with('status', 'Complaint saved.');
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
            'action_taken' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:staff,id'],
        ]);
        $complaint->update($data);

        return back()->with('status', 'Complaint updated.');
    }
}

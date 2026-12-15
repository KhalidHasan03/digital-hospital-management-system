<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;
use App\Modules\Hr\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $service) {}

    public function index(Request $request): View
    {
        $types = LeaveType::query()->orderBy('name')->get();
        $staff = Staff::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $requests = LeaveRequest::query()->with(['staff', 'leaveType'])->latest()->paginate(25);
        $balances = [];
        if ($request->filled('balance_staff_id')) {
            foreach ($types as $t) {
                $balances[$t->id] = $this->service->balance((int) $request->balance_staff_id, (int) $t->id);
            }
        }

        return view('hr.leaves', compact('types', 'staff', 'requests', 'balances'));
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'default_days' => ['required', 'integer', 'min:0']]);
        LeaveType::create($data + ['is_active' => true]);

        return back()->with('status', 'Leave type saved.');
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string'],
        ]);
        $this->service->createRequest($data);

        return back()->with('status', 'Leave request submitted.');
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'admin_note' => ['nullable', 'string']]);
        $this->service->decide($leaveRequest, $data['status'], $data['admin_note'] ?? null);

        return back()->with('status', 'Leave request updated.');
    }
}

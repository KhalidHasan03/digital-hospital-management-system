<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;
use App\Modules\Hr\Services\LeaveService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $service, private readonly BranchContext $branchContext) {}

    public function index(Request $request): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $types = LeaveType::query()->orderBy('name')->get();
        $staff = $this->staffQuery()->get(['id', 'name']);
        $requests = LeaveRequest::query()->with(['staff', 'leaveType'])->latest()->paginate(25);
        $balances = [];
        if ($request->filled('balance_staff_id')) {
            $balanceStaff = $this->staffQuery()->whereKey((int) $request->balance_staff_id)->first();
            if ($balanceStaff) {
                foreach ($types as $t) {
                    $balances[$t->id] = $this->service->balance($balanceStaff->id, (int) $t->id);
                }
            }
        }

        return view('hr.leaves', compact('types', 'staff', 'requests', 'balances'));
    }

    public function storeType(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'default_days' => ['required', 'integer', 'min:0']]);
        LeaveType::create($data + ['is_active' => true]);

        return back()->with('status', 'Leave type saved.');
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'staff_id' => ['required', 'integer'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string'],
        ]);
        $this->resolveStaff((int) $data['staff_id']);
        $this->service->createRequest($data);

        return back()->with('status', 'Leave request submitted.');
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->ensureBranchContext();
        $this->assertSameBranch($leaveRequest->branch_id);
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'admin_note' => ['nullable', 'string']]);
        $this->service->decide($leaveRequest, $data['status'], $data['admin_note'] ?? null);

        return back()->with('status', 'Leave request updated.');
    }

    private function ensureBranchContext(): void
    {
        if (! $this->branchContext->id() && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
    }

    private function assertSameBranch(mixed $branchId): void
    {
        $active = $this->branchContext->id();
        if ($this->branchContext->hasAnyActiveBranches() && (! $active || $branchId === null || (int) $branchId !== (int) $active)) {
            abort(404);
        }
    }

    private function staffQuery()
    {
        $query = Staff::query()->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('name');
    }

    private function resolveStaff(int $staffId): Staff
    {
        $staff = $this->staffQuery()->whereKey($staffId)->first();
        abort_unless($staff, 422, 'Selected staff is not available in the active branch.');

        return $staff;
    }
}

<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Staff;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $complaints = Complaint::query()->with('assignee')->latest('date')->latest()->paginate(25);
        $staff = $this->staffQuery()->get(['id', 'name']);

        return view('front-office.complaints', compact('complaints', 'staff'));
    }

    public function store(Request $request): RedirectResponse
    {
        $branchId = $this->requireBranchContext();
        $data = $request->validate([
            'complainant_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'complaint_type' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'max:100'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'integer'],
        ]);
        $data['assigned_to'] = $this->resolveStaffId($data['assigned_to'] ?? null);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'open';
        $data['branch_id'] = $branchId;
        Complaint::create($data);

        return back()->with('status', 'Complaint saved.');
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $branchId = $this->requireBranchContext();
        if ($complaint->branch_id === null || (int) $complaint->branch_id !== (int) $branchId) {
            abort(404);
        }
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
            'action_taken' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'integer'],
        ]);
        $data['assigned_to'] = $this->resolveStaffId($data['assigned_to'] ?? null);
        $complaint->update($data);

        return back()->with('status', 'Complaint updated.');
    }

    private function requireBranchContext(): ?int
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        return $branchId;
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

    private function resolveStaffId(mixed $staffId): ?int
    {
        if (! $staffId) {
            return null;
        }
        $staff = $this->staffQuery()->whereKey((int) $staffId)->first();
        abort_unless($staff, 422, 'Selected staff is not available in the active branch.');

        return $staff->id;
    }
}

<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PhoneCallLog;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneCallLogController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $logs = PhoneCallLog::query()->latest('call_date')->latest()->paginate(25);

        return view('front-office.phone-calls', compact('logs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'call_date' => ['required', 'date'],
            'call_type' => ['required', 'in:incoming,outgoing'],
            'duration' => ['nullable', 'string', 'max:50'],
            'subject' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['branch_id'] = $branchId;
        PhoneCallLog::create($data);

        return back()->with('status', 'Call log saved.');
    }
}

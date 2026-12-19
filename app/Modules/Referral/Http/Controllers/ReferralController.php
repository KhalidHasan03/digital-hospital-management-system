<?php

namespace App\Modules\Referral\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\ReferralPerson;
use App\Models\ReferralRecord;
use App\Modules\Referral\Services\ReferralService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function __construct(private readonly ReferralService $service, private readonly BranchContext $branchContext) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);

        $persons = ReferralPerson::query()->orderBy('name')->get();
        $invoices = $this->invoiceQuery()->where('paid_amount', '>', 0)->latest()->limit(100)->get(['id', 'invoice_no', 'patient_id', 'net_amount']);
        $records = ReferralRecord::query()
            ->with(['referralPerson', 'patient', 'invoice'])
            ->when($this->branchContext->hasAnyActiveBranches(), function ($q) {
                $branchId = $this->branchContext->id();
                $q->whereHas('invoice', fn ($iq) => $branchId ? $iq->where('branch_id', $branchId) : $iq->whereRaw('1 = 0'));
            })
            ->latest()
            ->paginate(25);

        return view('referral.index', compact('persons', 'invoices', 'records'));
    }

    public function storePerson(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $this->service->createPerson($data);

        return back()->with('status', 'Referral person saved.');
    }

    public function generate(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'invoice_id' => ['required', 'integer'],
            'referral_person_id' => ['required', 'exists:referral_persons,id'],
        ]);
        $invoice = $this->invoiceQuery()->findOrFail($data['invoice_id']);
        $this->service->generateForInvoice($invoice, ReferralPerson::findOrFail($data['referral_person_id']));

        return back()->with('status', 'Commission record generated.');
    }

    private function invoiceQuery()
    {
        $query = Invoice::query();
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function markPaid(ReferralRecord $referralRecord): RedirectResponse
    {
        $this->ensureBranchContext();
        $this->service->markPaid($referralRecord);

        return back()->with('status', 'Commission marked as paid.');
    }

    private function ensureBranchContext(): void
    {
        if (! $this->branchContext->id() && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
    }
}

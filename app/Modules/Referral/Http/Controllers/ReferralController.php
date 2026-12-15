<?php

namespace App\Modules\Referral\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\ReferralPerson;
use App\Models\ReferralRecord;
use App\Modules\Referral\Services\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function __construct(private readonly ReferralService $service) {}

    public function index(): View
    {
        $persons = ReferralPerson::query()->orderBy('name')->get();
        $invoices = Invoice::query()->where('paid_amount', '>', 0)->latest()->limit(100)->get(['id', 'invoice_no', 'patient_id', 'net_amount']);
        $records = ReferralRecord::query()->with(['referralPerson', 'patient', 'invoice'])->latest()->paginate(25);

        return view('referral.index', compact('persons', 'invoices', 'records'));
    }

    public function storePerson(Request $request): RedirectResponse
    {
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
        $data = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'referral_person_id' => ['required', 'exists:referral_persons,id'],
        ]);
        $this->service->generateForInvoice(Invoice::findOrFail($data['invoice_id']), ReferralPerson::findOrFail($data['referral_person_id']));

        return back()->with('status', 'Commission record generated.');
    }

    public function markPaid(ReferralRecord $referralRecord): RedirectResponse
    {
        $this->service->markPaid($referralRecord);

        return back()->with('status', 'Commission marked as paid.');
    }
}

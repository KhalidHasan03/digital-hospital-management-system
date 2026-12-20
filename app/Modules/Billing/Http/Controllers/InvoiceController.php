<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\Patient;
use App\Modules\Billing\Http\Requests\StoreInvoiceRequest;
use App\Modules\Billing\Http\Requests\StorePaymentRequest;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $q = Invoice::query()->with(['patient', 'bill'])->latest();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:issued,partially_paid,paid,void'],
        ]);
        $status = $filters['status'] ?? '';
        $search = trim((string) ($filters['q'] ?? ''));
        if ($status !== '') {
            $q->where('status', $status);
        }
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }

        $invoices = $q->paginate(15)->withQueryString();
        $outstandingCount = Invoice::query()->where('due_amount', '>', 0)->count();
        $outstandingSum = Invoice::query()->where('due_amount', '>', 0)->sum('due_amount');

        return view('billing.invoices.index', compact('invoices', 'search', 'status', 'outstandingCount', 'outstandingSum'));
    }

    public function hub(): View
    {
        $this->authorize('viewAny', Invoice::class);

        $summary = [
            'total' => Invoice::query()->count(),
            'outstanding_count' => Invoice::query()->where('due_amount', '>', 0)->count(),
            'outstanding_sum' => (float) Invoice::query()->where('due_amount', '>', 0)->sum('due_amount'),
            'collected_sum' => (float) Invoice::query()->sum('paid_amount') - (float) Invoice::query()->sum('refund_amount'),
            'paid_count' => Invoice::query()->where('status', 'paid')->count(),
            'partial_count' => Invoice::query()->where('status', 'partially_paid')->count(),
            'issued_count' => Invoice::query()->where('status', 'issued')->count(),
            'void_count' => Invoice::query()->where('status', 'void')->count(),
        ];

        $recentInvoices = Invoice::query()
            ->with(['patient', 'bill'])
            ->latest()
            ->limit(8)
            ->get();

        $outstandingInvoices = Invoice::query()
            ->with(['patient'])
            ->where('due_amount', '>', 0)
            ->orderByDesc('due_amount')
            ->orderByDesc('invoice_date')
            ->limit(6)
            ->get();

        return view('billing.hub', compact('summary', 'recentInvoices', 'outstandingInvoices'));
    }

    public function create(): View
    {
        $this->authorize('create', Invoice::class);

        $patients = $this->patientQuery()->orderBy('name')->limit(200)->get();
        $charges = Charge::query()->where('is_active', true)->orderBy('name')->get();

        return view('billing.invoices.create', compact('patients', 'charges'));
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        $invoice = $this->invoices->create($request->validated());

        return redirect()->route('billing.invoices.show', $invoice)->with('status', 'Invoice created.');
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['patient', 'bill', 'items.charge', 'payments.receiver', 'creator']);

        return view('billing.invoices.show', compact('invoice'));
    }

    public function storePayment(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('update', $invoice);

        $this->payments->record($invoice, $request->validated());

        return redirect()->route('billing.invoices.show', $invoice)->with('status', 'Payment recorded.');
    }

    public function print(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['patient', 'bill', 'items.charge', 'payments', 'creator']);

        return view('billing.invoices.print', compact('invoice'));
    }

    public function pdf(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load(['patient', 'bill', 'items.charge', 'payments', 'creator']);
        $pdf = Pdf::loadView('billing.invoices.print', compact('invoice'));

        return $pdf->download($invoice->invoice_no.'.pdf');
    }

    private function patientQuery()
    {
        $query = Patient::query();
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }
}

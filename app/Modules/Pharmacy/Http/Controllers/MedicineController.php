<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Modules\Pharmacy\Http\Requests\StoreMedicineBatchRequest;
use App\Modules\Pharmacy\Http\Requests\StoreMedicineRequest;
use App\Modules\Pharmacy\Http\Requests\UpdateMedicineRequest;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MedicineController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(Request $request): View
    {
        $q = Medicine::query()->with(['category', 'company'])->withSum('batches as stock_on_hand', 'stock_qty')->withSum('batches as sold_on_hand', 'sold_qty')->latest();
        $search = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('name', 'like', "%{$search}%")->orWhere('generic_name', 'like', "%{$search}%");
            });
        }
        $medicines = $q->paginate(20)->withQueryString();

        return view('pharmacy.medicines.index', compact('medicines', 'search'));
    }

    public function create(): View
    {
        $categories = MedicineCategory::where('is_active', true)->orderBy('name')->get();
        $companies = MedicineCompany::where('is_active', true)->orderBy('name')->get();

        return view('pharmacy.medicines.create', compact('categories', 'companies'));
    }

    public function store(StoreMedicineRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $medicine = Medicine::create($data);

        return redirect()->route('pharmacy.medicines.show', $medicine)->with('status', 'Medicine created.');
    }

    public function show(Medicine $medicine): View
    {
        $medicine->load(['category', 'company', 'batches' => fn ($q) => $q->orderByRaw('expiry_date is null')->orderBy('expiry_date')]);

        return view('pharmacy.medicines.show', compact('medicine'));
    }

    public function edit(Medicine $medicine): View
    {
        $categories = MedicineCategory::where('is_active', true)->orderBy('name')->get();
        $companies = MedicineCompany::where('is_active', true)->orderBy('name')->get();

        return view('pharmacy.medicines.edit', compact('medicine', 'categories', 'companies'));
    }

    public function update(UpdateMedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $medicine->update($data);

        return redirect()->route('pharmacy.medicines.show', $medicine)->with('status', 'Medicine updated.');
    }

    public function storeBatch(StoreMedicineBatchRequest $request, Medicine $medicine): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['branch_id'] = $branchId;
        $data['sold_qty'] = 0;

        $duplicateQuery = MedicineBatch::query()->withoutBranchScope()
            ->where('medicine_id', $medicine->id)
            ->where('batch_no', $data['batch_no']);
        if ($branchId) {
            $duplicateQuery->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages([
                'batch_no' => 'Batch number already exists for this medicine in the active branch.',
            ]);
        }

        $medicine->batches()->create($data);

        return redirect()->route('pharmacy.medicines.show', $medicine)->with('status', 'Batch added.');
    }
}

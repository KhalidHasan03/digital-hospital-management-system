<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\Supplier;
use App\Modules\Pharmacy\Http\Requests\StoreMedicinePurchaseRequest;
use App\Modules\Pharmacy\Services\MedicinePurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicinePurchaseController extends Controller
{
    public function __construct(private readonly MedicinePurchaseService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', MedicinePurchase::class);

        $purchases = MedicinePurchase::query()->with(['supplier'])->latest()->paginate(20);

        return view('pharmacy.purchases.index', compact('purchases'));
    }

    public function create(): View
    {
        $this->authorize('create', MedicinePurchase::class);

        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $medicines = Medicine::query()->where('is_active', true)->orderBy('name')->get();

        return view('pharmacy.purchases.create', compact('suppliers', 'medicines'));
    }

    public function store(StoreMedicinePurchaseRequest $request): RedirectResponse
    {
        $this->authorize('create', MedicinePurchase::class);

        $purchase = $this->service->create($request->validated());

        return redirect()->route('pharmacy.purchases.show', $purchase)->with('status', 'Purchase recorded and stock updated.');
    }

    public function show(MedicinePurchase $purchase): View
    {
        $this->authorize('view', $purchase);

        $purchase->load(['supplier', 'items.medicine', 'items.batch']);

        return view('pharmacy.purchases.show', compact('purchase'));
    }
}

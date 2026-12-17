<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PharmacySale;
use App\Modules\Pharmacy\Http\Requests\StorePharmacySaleReturnRequest;
use App\Modules\Pharmacy\Services\PharmacySaleReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PharmacySaleReturnController extends Controller
{
    public function __construct(private readonly PharmacySaleReturnService $service) {}

    public function create(PharmacySale $sale): View
    {
        $this->authorize('update', $sale);

        $sale->load(['patient', 'items.medicine', 'items.batch', 'returns.items']);
        $returned = [];
        foreach ($sale->returns as $ret) {
            foreach ($ret->items as $ri) {
                $returned[$ri->pharmacy_sale_item_id] = bcadd((string) ($returned[$ri->pharmacy_sale_item_id] ?? '0'), (string) $ri->quantity, 2);
            }
        }

        return view('pharmacy.sales.return', compact('sale', 'returned'));
    }

    public function store(StorePharmacySaleReturnRequest $request, PharmacySale $sale): RedirectResponse
    {
        $this->authorize('update', $sale);

        $return = $this->service->create($sale, $request->validated());

        return redirect()->route('pharmacy.sales.show', $sale)->with('status', 'Return recorded. Refund: '.$return->net_amount);
    }
}

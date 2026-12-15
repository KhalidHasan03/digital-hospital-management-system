<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\View\View;

class PharmacyAlertController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();
        $nearExpiryDate = now()->addDays(30)->toDateString();

        $lowStock = Medicine::query()
            ->where('is_active', true)
            ->withSum('batches as stock_on_hand', 'stock_qty')
            ->withSum('batches as sold_on_hand', 'sold_qty')
            ->get()
            ->filter(function ($m) {
                $available = (float) ($m->stock_on_hand ?? 0) - (float) ($m->sold_on_hand ?? 0);
                $threshold = (int) ($m->reorder_level ?: $m->min_stock_level);

                return $available <= $threshold;
            })
            ->values();

        $nearExpiry = MedicineBatch::query()
            ->with('medicine')
            ->where('is_active', true)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today->toDateString())
            ->whereDate('expiry_date', '<=', $nearExpiryDate)
            ->whereColumn('sold_qty', '<', 'stock_qty')
            ->orderBy('expiry_date')
            ->get();

        $expired = MedicineBatch::query()
            ->with('medicine')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $today->toDateString())
            ->whereColumn('sold_qty', '<', 'stock_qty')
            ->orderBy('expiry_date')
            ->get();

        return view('pharmacy.alerts.index', compact('lowStock', 'nearExpiry', 'expired'));
    }
}

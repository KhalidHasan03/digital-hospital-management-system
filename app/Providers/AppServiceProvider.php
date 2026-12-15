<?php

namespace App\Providers;

use App\Models\BloodGroup;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Support\Dashboard\WidgetRegistry;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WidgetRegistry::class, fn () => new WidgetRegistry);
    }

    public function boot(): void
    {
        $widgets = $this->app->make(WidgetRegistry::class);

        $widgets->register('pharmacy.low_stock', 'Low Stock Medicines', function () {
            $items = Medicine::query()->where('is_active', true)
                ->withSum('batches as stock_on_hand', 'stock_qty')
                ->withSum('batches as sold_on_hand', 'sold_qty')
                ->get()
                ->filter(function ($m) {
                    $available = (float) ($m->stock_on_hand ?? 0) - (float) ($m->sold_on_hand ?? 0);
                    $threshold = (int) ($m->reorder_level ?: $m->min_stock_level);

                    return $available <= $threshold;
                })
                ->take(5)
                ->map(function ($m) {
                    $available = (float) ($m->stock_on_hand ?? 0) - (float) ($m->sold_on_hand ?? 0);

                    return $m->name.' ('.$available.')';
                })->values()->all();

            return ['count' => count($items), 'items' => $items, 'link' => route('pharmacy.alerts.index')];
        }, 'pharmacy.view', 50);

        $widgets->register('pharmacy.near_expiry', 'Near-Expiry Batches (30 days)', function () {
            $batches = MedicineBatch::query()->with('medicine')
                ->where('is_active', true)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
                ->whereColumn('sold_qty', '<', 'stock_qty')
                ->orderBy('expiry_date')
                ->limit(5)
                ->get();

            return [
                'count' => $batches->count(),
                'items' => $batches->map(fn ($b) => ($b->medicine?->name ?? 'Medicine').' '.$b->batch_no.' exp '.optional($b->expiry_date)->format('Y-m-d'))->all(),
                'link' => route('pharmacy.alerts.index'),
            ];
        }, 'pharmacy.view', 51);

        $widgets->register('blood_bank.stock', 'Blood Stock by Group', function () {
            $groups = BloodGroup::query()->withCount(['bags as available_bags_count' => function ($q) {
                $q->where('status', 'available')->whereDate('expiry_date', '>=', now()->toDateString());
            }])->orderBy('name')->get();

            return [
                'count' => (int) $groups->sum('available_bags_count'),
                'items' => $groups->map(fn ($g) => $g->name.': '.$g->available_bags_count)->all(),
                'link' => route('blood-bank.index'),
            ];
        }, 'blood-bank.view', 60);
    }
}

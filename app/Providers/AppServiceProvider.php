<?php

namespace App\Providers;

use App\Models\Ambulance;
use App\Models\AmbulanceCall;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BloodGroup;
use App\Models\BloodIssue;
use App\Models\DoctorSchedule;
use App\Models\Invoice;
use App\Models\IpdAdmission;
use App\Models\LabBill;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicinePurchase;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PharmacySale;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Modules\Dashboard\Services\DashboardService;
use App\Policies\AmbulanceCallPolicy;
use App\Policies\AmbulancePolicy;
use App\Policies\AppointmentPolicy;
use App\Policies\BedPolicy;
use App\Policies\BloodIssuePolicy;
use App\Policies\DoctorSchedulePolicy;
use App\Policies\InvoicePolicy;
use App\Policies\IpdAdmissionPolicy;
use App\Policies\LabBillPolicy;
use App\Policies\MedicinePurchasePolicy;
use App\Policies\OpdVisitPolicy;
use App\Policies\PatientPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PharmacySalePolicy;
use App\Support\BranchContext;
use App\Support\Dashboard\WidgetRegistry;
use App\Support\SettingsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WidgetRegistry::class, fn () => new WidgetRegistry);
        $this->app->scoped(BranchContext::class);
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'layouts.partials.sidebar', 'layouts.partials.topbar', 'layouts.partials.quick-find'], function ($view): void {
            $activeBranch = app(BranchContext::class)->current();
            $user = auth('staff')->user();

            $navGroups = [
                'Core Operations' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => null, 'icon' => 'layout-grid'],
                    ['label' => 'Front Office', 'route' => 'front-office.visitors.index', 'active' => 'front-office.*', 'permission' => 'front-office.view', 'icon' => 'clipboard-list'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'active' => 'patients.*', 'permission' => 'patients.view', 'icon' => 'users'],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'active' => 'appointments.*', 'permission' => 'appointments.view', 'icon' => 'calendar-check'],
                ],
                'Clinical' => [
                    ['label' => 'OPD', 'route' => 'opd.visits.index', 'active' => 'opd.*', 'permission' => 'opd.view', 'icon' => 'stethoscope'],
                    ['label' => 'IPD', 'route' => 'ipd.admissions.index', 'active' => 'ipd.*', 'permission' => 'ipd.view', 'icon' => 'bed-double'],
                    ['label' => 'Beds', 'route' => 'beds.status', 'active' => 'beds.*', 'permission' => 'beds.view', 'icon' => 'bed'],
                    ['label' => 'Pharmacy', 'route' => 'pharmacy.medicines.index', 'active' => 'pharmacy.*', 'permission' => 'pharmacy.view', 'icon' => 'pills'],
                    ['label' => 'Pathology', 'route' => 'pathology.bills.index', 'active' => 'pathology.*', 'permission' => 'pathology.view', 'icon' => 'flask-conical'],
                    ['label' => 'Radiology', 'route' => 'radiology.bills.index', 'active' => 'radiology.*', 'permission' => 'radiology.view', 'icon' => 'scan'],
                    ['label' => 'Blood Bank', 'route' => 'blood-bank.index', 'active' => 'blood-bank.*', 'permission' => 'blood-bank.view', 'icon' => 'droplet'],
                    ['label' => 'Ambulance', 'route' => 'ambulance.index', 'active' => 'ambulance.*', 'permission' => 'ambulance.view', 'icon' => 'ambulance'],
                    ['label' => 'Birth / Death', 'route' => 'vital.index', 'active' => 'vital.*', 'permission' => 'vital.view', 'icon' => 'clipboard-list'],
                ],
                'Administration' => [
                    ['label' => 'Billing', 'route' => 'billing.invoices.index', 'active' => 'billing.*', 'permission' => 'billing.view', 'icon' => 'receipt'],
                    ['label' => 'Finance', 'route' => 'finance.income.index', 'active' => 'finance.*', 'permission' => 'finance.view', 'icon' => 'receipt'],
                    ['label' => 'HR', 'route' => 'hr.attendance.index', 'active' => 'hr.*', 'permission' => 'hr.view', 'icon' => 'users'],
                    ['label' => 'Referrals', 'route' => 'referrals.index', 'active' => 'referrals.*', 'permission' => 'referral.view', 'icon' => 'clipboard-list'],
                    ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'permission' => 'reports.view', 'icon' => 'receipt'],
                    ['label' => 'Staff', 'route' => 'staff.index', 'active' => 'staff.*', 'permission' => 'staff.view', 'icon' => 'users'],
                    ['label' => 'Masters', 'route' => 'masters.index', 'active' => 'masters.*', 'permission' => 'settings.view', 'icon' => 'shield'],
                ],
            ];

            $quickActions = [
                ['label' => 'New Patient', 'route' => 'patients.create', 'permission' => 'patients.add', 'icon' => 'users'],
                ['label' => 'New Appointment', 'route' => 'appointments.create', 'permission' => 'appointments.add', 'icon' => 'calendar-check'],
                ['label' => 'New OPD Visit', 'route' => 'opd.visits.create', 'permission' => 'opd.add', 'icon' => 'stethoscope'],
                ['label' => 'New Invoice', 'route' => 'billing.invoices.create', 'permission' => 'billing.add', 'icon' => 'receipt'],
            ];

            $quickFindModules = collect($navGroups)
                ->flatMap(fn ($items, $group) => collect($items)
                    ->filter(fn ($item) => empty($item['permission']) || $user?->can($item['permission']))
                    ->map(fn ($item) => [
                        'label' => __($item['label']),
                        'group' => $group,
                        'url' => route($item['route']),
                    ]))
                ->values()
                ->all();

            $view->with('activeBranch', $view->getData()['activeBranch'] ?? $activeBranch);
            $view->with('navGroups', $view->getData()['navGroups'] ?? $navGroups);
            $view->with('quickActions', $view->getData()['quickActions'] ?? $quickActions);
            $view->with('quickFindModules', $view->getData()['quickFindModules'] ?? $quickFindModules);
        });

        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(OpdVisit::class, OpdVisitPolicy::class);
        Gate::policy(DoctorSchedule::class, DoctorSchedulePolicy::class);
        Gate::policy(IpdAdmission::class, IpdAdmissionPolicy::class);
        Gate::policy(Bed::class, BedPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(MedicinePurchase::class, MedicinePurchasePolicy::class);
        Gate::policy(PharmacySale::class, PharmacySalePolicy::class);
        Gate::policy(LabBill::class, LabBillPolicy::class);
        Gate::policy(BloodIssue::class, BloodIssuePolicy::class);
        Gate::policy(Ambulance::class, AmbulancePolicy::class);
        Gate::policy(AmbulanceCall::class, AmbulanceCallPolicy::class);

        $widgets = $this->app->make(WidgetRegistry::class);
        $dashboard = fn () => $this->app->make(DashboardService::class);

        $widgets->register('dashboard.revenue_mtd', 'Revenue This Month', function () use ($dashboard) {
            $s = $dashboard()->summary();
            $symbol = app(SettingsService::class)->get('currency_symbol', "\u{09F3}", app(BranchContext::class)->id());

            return ['count' => $symbol.' '.number_format((float) $s['net_revenue_mtd'], 2), 'items' => ['Refunds: '.$symbol.' '.number_format((float) $s['refund_mtd'], 2)], 'link' => route('reports.income-by-module')];
        }, 'reports.view', 10);

        $widgets->register('dashboard.occupancy', 'Bed Occupancy', function () use ($dashboard) {
            $o = $dashboard()->occupancy();

            return ['count' => $o['percent'].'%', 'items' => ["Occupied: {$o['occupied']} / {$o['total']}", "Available: {$o['available']}"], 'link' => route('beds.status')];
        }, 'beds.view', 20);

        $widgets->register('dashboard.appointments_today', "Today's Appointments", function () use ($dashboard) {
            $s = $dashboard()->summary();

            return ['count' => $s['appointments_today'], 'items' => ["Confirmed/Done: {$s['appointments_confirmed']}", "Pending: {$s['appointments_pending']}"], 'link' => route('appointments.index')];
        }, 'appointments.view', 30);

        $widgets->register('dashboard.outstanding_dues', 'Outstanding Dues', function () use ($dashboard) {
            $s = $dashboard()->summary();

            $symbol = app(SettingsService::class)->get('currency_symbol', "\u{09F3}", app(BranchContext::class)->id());

            return ['count' => $symbol.' '.number_format((float) $s['outstanding_sum'], 2), 'items' => ['Invoices: '.(int) $s['outstanding_count']], 'link' => route('reports.outstanding-dues')];
        }, 'billing.view', 40);

        $widgets->register('pharmacy.low_stock', 'Low Stock Medicines', function () {
            $lowStock = Medicine::query()->where('is_active', true)
                ->withSum('batches as stock_on_hand', 'stock_qty')
                ->withSum('batches as sold_on_hand', 'sold_qty')
                ->get()
                ->filter(function ($m) {
                    $available = (float) ($m->stock_on_hand ?? 0) - (float) ($m->sold_on_hand ?? 0);
                    $threshold = (int) ($m->reorder_level ?: $m->min_stock_level);

                    return $available <= $threshold;
                });
            $items = $lowStock->take(5)
                ->map(function ($m) {
                    $available = (float) ($m->stock_on_hand ?? 0) - (float) ($m->sold_on_hand ?? 0);

                    return $m->name.' ('.$available.')';
                })->values()->all();

            return ['count' => $lowStock->count(), 'items' => $items, 'link' => route('pharmacy.alerts.index')];
        }, 'pharmacy.view', 50);

        $widgets->register('pharmacy.near_expiry', 'Near-Expiry Batches (30 days)', function () {
            $query = MedicineBatch::query()
                ->where('is_active', true)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
                ->whereColumn('sold_qty', '<', 'stock_qty');
            $count = (clone $query)->count();
            $batches = $query->with('medicine')
                ->orderBy('expiry_date')
                ->limit(5)
                ->get();

            return [
                'count' => $count,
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

        $widgets->register('hr.attendance_today', 'Staff Attendance Today', function () {
            $today = now()->toDateString();
            $rows = StaffAttendance::query()
                ->join('staff', 'staff.id', '=', 'staff_attendances.staff_id')
                ->leftJoin('model_has_roles', function ($join) {
                    $join->on('model_has_roles.model_id', '=', 'staff.user_id')
                        ->where('model_has_roles.model_type', '=', User::class);
                })
                ->leftJoin('roles', function ($join) {
                    $join->on('roles.id', '=', 'model_has_roles.role_id')
                        ->where('roles.guard_name', '=', 'staff');
                })
                ->whereDate('staff_attendances.attendance_date', $today)
                ->selectRaw("COALESCE(roles.name, 'Unassigned') as role_name, staff_attendances.status as status, COUNT(*) as cnt")
                ->groupBy('role_name', 'staff_attendances.status')
                ->get();
            $present = (int) $rows->whereIn('status', ['present', 'late', 'half_day'])->sum('cnt');
            $absent = (int) $rows->where('status', 'absent')->sum('cnt');
            $leave = (int) $rows->where('status', 'leave')->sum('cnt');
            $total = (int) $rows->sum('cnt');
            $items = ["Present: {$present}", "Absent: {$absent}", "Leave: {$leave}"];
            foreach ($rows->groupBy('role_name') as $roleName => $byRole) {
                $items[] = $roleName.': '.(int) $byRole->sum('cnt');
            }

            return [
                'count' => $present.'/'.$total,
                'items' => $items,
                'link' => route('hr.attendance.index'),
            ];
        }, 'hr.view', 70);
    }
}

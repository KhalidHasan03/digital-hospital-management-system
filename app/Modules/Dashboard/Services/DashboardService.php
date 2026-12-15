<?php

namespace App\Modules\Dashboard\Services;

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    public const CACHE_TTL_SECONDS = 120;

    public static function cacheKeys(): array
    {
        return [
            'dashboard.summary',
            'dashboard.occupancy',
            'dashboard.income_by_module.all.all',
            'dashboard.monthly_income_expense.12',
        ];
    }

    public static function flush(): void
    {
        foreach (self::cacheKeys() as $key) {
            Cache::forget($key);
        }
        // also flush dated report caches by bumping a version? simple: forget known patterns not possible; keep short TTL.
    }

    public function occupancy(): array
    {
        return Cache::remember('dashboard.occupancy', self::CACHE_TTL_SECONDS, function () {
            $total = Bed::query()->where('is_active', true)->count();
            $occupiedBedIds = BedAllotment::query()
                ->where('is_active', true)
                ->pluck('bed_id')
                ->unique();
            $occupied = Bed::query()->where('is_active', true)->whereIn('id', $occupiedBedIds)->count();
            $available = max($total - $occupied, 0);
            $percent = $total > 0 ? round(($occupied / $total) * 100, 1) : 0.0;

            return [
                'total' => $total,
                'occupied' => $occupied,
                'available' => $available,
                'percent' => $percent,
            ];
        });
    }

    public function summary(): array
    {
        return Cache::remember('dashboard.summary', self::CACHE_TTL_SECONDS, function () {
            $monthStart = now()->startOfMonth()->toDateString();
            $monthEnd = now()->endOfMonth()->toDateString();
            $today = now()->toDateString();

            $revenueMtd = $this->money((string) (Payment::query()
                ->where('type', 'payment')
                ->whereDate('paid_at', '>=', $monthStart)
                ->whereDate('paid_at', '<=', $monthEnd)
                ->sum('amount') ?? '0'));

            $refundMtd = $this->money((string) (Payment::query()
                ->where('type', 'refund')
                ->whereDate('paid_at', '>=', $monthStart)
                ->whereDate('paid_at', '<=', $monthEnd)
                ->sum('amount') ?? '0'));

            $appointmentsToday = Appointment::query()->whereDate('appointment_date', $today)->count();
            $appointmentsPending = Appointment::query()
                ->whereDate('appointment_date', $today)
                ->whereIn('status', [Appointment::STATUS_SCHEDULED])
                ->count();
            $appointmentsConfirmed = Appointment::query()
                ->whereDate('appointment_date', $today)
                ->whereIn('status', [Appointment::STATUS_CHECKED_IN, Appointment::STATUS_COMPLETED])
                ->count();

            $outstanding = Invoice::query()
                ->whereNotIn('status', ['void', 'paid'])
                ->where('due_amount', '>', 0)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(due_amount),0) as total')
                ->first();

            return [
                'revenue_mtd' => $revenueMtd,
                'refund_mtd' => $refundMtd,
                'net_revenue_mtd' => bcsub($revenueMtd, $refundMtd, 2),
                'appointments_today' => $appointmentsToday,
                'appointments_pending' => $appointmentsPending,
                'appointments_confirmed' => $appointmentsConfirmed,
                'outstanding_count' => (int) ($outstanding->cnt ?? 0),
                'outstanding_sum' => $this->money((string) ($outstanding->total ?? '0.00')),
                'occupancy' => $this->occupancy(),
            ];
        });
    }

    public function incomeByModule(?string $from = null, ?string $to = null): array
    {
        $key = 'dashboard.income_by_module.'.($from ?? 'all').'.'.($to ?? 'all');

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($from, $to) {
            $q = Payment::query()
                ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
                ->join('bills', 'bills.id', '=', 'invoices.bill_id')
                ->where('payments.type', 'payment');
            if ($from) {
                $q->whereDate('payments.paid_at', '>=', $from);
            }
            if ($to) {
                $q->whereDate('payments.paid_at', '<=', $to);
            }

            $rows = $q->selectRaw("COALESCE(bills.visit_type, 'other') as module, COALESCE(SUM(payments.amount),0) as total")
                ->groupBy('module')
                ->orderBy('module')
                ->get();

            $map = [
                'opd' => 'OPD',
                'ipd' => 'IPD',
                'pharmacy' => 'Pharmacy',
                'pathology' => 'Pathology',
                'radiology' => 'Radiology',
                'blood_bank' => 'Blood Bank',
                'appointment' => 'Appointments',
            ];

            $result = [];
            foreach ($map as $k => $label) {
                $row = $rows->firstWhere('module', $k);
                $result[] = ['module' => $k, 'label' => $label, 'total' => $this->money((string) ($row->total ?? '0.00'))];
            }
            foreach ($rows as $row) {
                if (! isset($map[$row->module])) {
                    $result[] = ['module' => $row->module, 'label' => ucfirst(str_replace('_', ' ', $row->module)), 'total' => $this->money((string) $row->total)];
                }
            }

            return $result;
        });
    }

    public function monthlyIncomeExpense(int $months = 12): array
    {
        return Cache::remember('dashboard.monthly_income_expense.'.$months, self::CACHE_TTL_SECONDS, function () use ($months) {
            $start = now()->startOfMonth()->subMonths($months - 1);
            $rows = [];
            for ($i = 0; $i < $months; $i++) {
                $month = $start->copy()->addMonths($i);
                $from = $month->copy()->startOfMonth()->toDateString();
                $to = $month->copy()->endOfMonth()->toDateString();
                $income = $this->money((string) (Payment::query()->where('type', 'payment')->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)->sum('amount') ?? '0'));
                $expense = $this->money((string) (Expense::query()->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('amount') ?? '0'));
                $rows[] = [
                    'month' => $month->format('M Y'),
                    'income' => $income,
                    'expense' => $expense,
                    'net' => bcsub($income, $expense, 2),
                ];
            }

            return $rows;
        });
    }

    public function recentActivity(int $limit = 10): array
    {
        return Activity::query()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn ($a) => [
                'description' => $a->description,
                'subject_type' => class_basename((string) $a->subject_type),
                'subject_id' => $a->subject_id,
                'causer' => $a->causer?->name,
                'created_at' => optional($a->created_at)->format('Y-m-d H:i'),
            ])->all();
    }

    private function money(string $value): string
    {
        $value = trim($value) === '' ? '0' : $value;
        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            return '0.00';
        }

        return bcadd($value, '0', 2);
    }
}

<?php

namespace App\Modules\Reports\Services;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\IpdAdmission;
use App\Models\MedicineBatch;
use App\Models\OpdVisit;
use App\Models\Payment;
use App\Support\BranchContext;
use Illuminate\Support\Collection;

class ReportService
{
    public function incomeByModule(string $from, string $to): Collection
    {
        $branchId = app(BranchContext::class)->id();
        $q = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->join('bills', 'bills.id', '=', 'invoices.bill_id')
            ->where('payments.type', 'payment')
            ->whereDate('payments.paid_at', '>=', $from)
            ->whereDate('payments.paid_at', '<=', $to);
        if ($branchId) {
            $q->where('payments.branch_id', $branchId)
                ->where('invoices.branch_id', $branchId)
                ->where('bills.branch_id', $branchId);
        }

        return $q
            ->selectRaw("COALESCE(bills.visit_type,'other') as module, COALESCE(SUM(payments.amount),0) as total, COUNT(*) as payments_count")
            ->groupBy('module')
            ->orderBy('module')
            ->get();
    }

    public function outstandingDues(string $from, string $to): Collection
    {
        return Invoice::query()
            ->with('patient')
            ->whereNotIn('status', ['void', 'paid'])
            ->where('due_amount', '>', 0)
            ->whereDate('invoice_date', '>=', $from)
            ->whereDate('invoice_date', '<=', $to)
            ->orderByDesc('due_amount')
            ->get();
    }

    public function pharmacyStockExpiry(string $from, string $to): Collection
    {
        // from/to applied to expiry_date filter window for "expiring"; also include all stock rows
        return MedicineBatch::query()
            ->with('medicine')
            ->where('is_active', true)
            ->whereColumn('sold_qty', '<', 'stock_qty')
            ->orderBy('expiry_date')
            ->get()
            ->map(function ($b) use ($from, $to) {
                $available = (float) $b->stock_qty - (float) $b->sold_qty;
                $expiry = $b->expiry_date?->toDateString();
                $inWindow = $expiry && $expiry >= $from && $expiry <= $to;

                return [
                    'medicine' => $b->medicine?->name,
                    'batch_no' => $b->batch_no,
                    'expiry_date' => $expiry,
                    'available' => $available,
                    'in_expiry_window' => $inWindow ? 'Yes' : 'No',
                    'sale_price' => (string) $b->sale_price,
                ];
            });
    }

    public function dailyCollectionByCashier(string $from, string $to): Collection
    {
        $branchId = app(BranchContext::class)->id();
        $q = Payment::query()
            ->leftJoin('users', 'users.id', '=', 'payments.received_by')
            ->whereDate('payments.paid_at', '>=', $from)
            ->whereDate('payments.paid_at', '<=', $to);
        if ($branchId) {
            $q->where('payments.branch_id', $branchId);
        }

        return $q
            ->selectRaw("DATE(payments.paid_at) as day, COALESCE(users.name,'Unknown') as cashier, payments.type, COALESCE(SUM(payments.amount),0) as total, COUNT(*) as count")
            ->groupBy('day', 'cashier', 'payments.type')
            ->orderBy('day')
            ->orderBy('cashier')
            ->get();
    }

    public function ipdCensus(string $from, string $to): array
    {
        $admitted = IpdAdmission::query()->whereDate('admission_at', '>=', $from)->whereDate('admission_at', '<=', $to)
            ->with(['patient', 'doctor'])->orderBy('admission_at')->get();
        $discharged = IpdAdmission::query()->whereNotNull('discharge_at')->whereDate('discharge_at', '>=', $from)->whereDate('discharge_at', '<=', $to)
            ->with(['patient', 'doctor'])->orderBy('discharge_at')->get();

        return ['admitted' => $admitted, 'discharged' => $discharged];
    }

    public function appointmentOpdByDoctor(string $from, string $to): Collection
    {
        $branchId = app(BranchContext::class)->id();
        $appointmentsQ = Appointment::query()
            ->leftJoin('staff', 'staff.id', '=', 'appointments.doctor_id')
            ->whereDate('appointments.appointment_date', '>=', $from)
            ->whereDate('appointments.appointment_date', '<=', $to);
        $opdQ = OpdVisit::query()
            ->leftJoin('staff', 'staff.id', '=', 'opd_visits.doctor_id')
            ->whereDate('opd_visits.visit_at', '>=', $from)
            ->whereDate('opd_visits.visit_at', '<=', $to);
        if ($branchId) {
            $appointmentsQ->where('appointments.branch_id', $branchId);
            $opdQ->where('opd_visits.branch_id', $branchId);
        }

        $appointments = $appointmentsQ
            ->selectRaw("COALESCE(staff.name,'Unassigned') as doctor, COUNT(*) as appointments")
            ->groupBy('doctor')
            ->get()
            ->keyBy('doctor');

        $opd = $opdQ
            ->selectRaw("COALESCE(staff.name,'Unassigned') as doctor, COUNT(*) as opd_visits")
            ->groupBy('doctor')
            ->get()
            ->keyBy('doctor');

        $doctors = $appointments->keys()->merge($opd->keys())->unique()->sort()->values();

        return $doctors->map(fn ($d) => [
            'doctor' => $d,
            'appointments' => (int) ($appointments[$d]->appointments ?? 0),
            'opd_visits' => (int) ($opd[$d]->opd_visits ?? 0),
        ]);
    }
}

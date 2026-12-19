<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index()
    {
        $this->authorizeReport('reports.view');

        return view('reports.index');
    }

    public function incomeByModule(Request $request)
    {
        $this->authorizeReport('reports.view', 'billing.view');
        [$from, $to] = $this->range($request);
        $rows = $this->reports->incomeByModule($from, $to);
        $headers = ['Module', 'Payments Count', 'Total'];
        $data = $rows->map(fn ($r) => [ucfirst(str_replace('_', ' ', $r->module)), $r->payments_count, $r->total]);
        if ($export = $this->wantsExport($request)) {
            return $this->export($export, 'income-by-module', $headers, $data, compact('from', 'to') + ['title' => 'Income by Module']);
        }

        return view('reports.income-by-module', compact('rows', 'from', 'to'));
    }

    public function outstandingDues(Request $request)
    {
        $this->authorizeReport('reports.view', 'billing.view');
        [$from, $to] = $this->range($request);
        $rows = $this->reports->outstandingDues($from, $to);
        $headers = ['Invoice', 'Date', 'Patient', 'Net', 'Paid', 'Due', 'Status'];
        $data = $rows->map(fn ($r) => [$r->invoice_no, optional($r->invoice_date)->format('Y-m-d'), $r->patient?->name.' ('.$r->patient?->uhid.')', $r->net_amount, $r->paid_amount, $r->due_amount, $r->status]);
        if ($export = $this->wantsExport($request)) {
            return $this->export($export, 'outstanding-dues', $headers, $data, compact('from', 'to') + ['title' => 'Outstanding Dues by Patient']);
        }

        return view('reports.outstanding-dues', compact('rows', 'from', 'to'));
    }

    public function pharmacyStockExpiry(Request $request)
    {
        $this->authorizeReport('reports.view', 'pharmacy.view');
        [$from, $to] = $this->range($request);
        $rows = $this->reports->pharmacyStockExpiry($from, $to);
        $headers = ['Medicine', 'Batch', 'Expiry Date', 'Available', 'In Expiry Window', 'Sale Price'];
        $data = $rows->map(fn ($r) => [$r['medicine'], $r['batch_no'], $r['expiry_date'], $r['available'], $r['in_expiry_window'], $r['sale_price']]);
        if ($export = $this->wantsExport($request)) {
            return $this->export($export, 'pharmacy-stock-expiry', $headers, $data, compact('from', 'to') + ['title' => 'Pharmacy Stock & Expiry']);
        }

        return view('reports.pharmacy-stock-expiry', compact('rows', 'from', 'to'));
    }

    public function dailyCollectionByCashier(Request $request)
    {
        $this->authorizeReport('reports.view', 'billing.view');
        [$from, $to] = $this->range($request);
        $rows = $this->reports->dailyCollectionByCashier($from, $to);
        $headers = ['Day', 'Cashier', 'Type', 'Count', 'Total'];
        $data = $rows->map(fn ($r) => [$r->day, $r->cashier, $r->type, $r->count, $r->total]);
        if ($export = $this->wantsExport($request)) {
            return $this->export($export, 'daily-collection-cashier', $headers, $data, compact('from', 'to') + ['title' => 'Daily Collection by Cashier']);
        }

        return view('reports.daily-collection-cashier', compact('rows', 'from', 'to'));
    }

    public function ipdCensus(Request $request)
    {
        $this->authorizeReport('reports.view', 'ipd.view');
        [$from, $to] = $this->range($request);
        $result = $this->reports->ipdCensus($from, $to);
        $admitted = $result['admitted'];
        $discharged = $result['discharged'];
        $headers = ['IPD No', 'Patient', 'Doctor', 'Admission At', 'Discharge At', 'Status'];
        $data = collect($admitted)->map(fn ($r) => [$r->ipd_no, $r->patient?->name, $r->doctor?->name, optional($r->admission_at)->format('Y-m-d H:i'), optional($r->discharge_at)->format('Y-m-d H:i'), $r->status])
            ->merge(collect($discharged)->map(fn ($r) => [$r->ipd_no, $r->patient?->name, $r->doctor?->name, optional($r->admission_at)->format('Y-m-d H:i'), optional($r->discharge_at)->format('Y-m-d H:i'), $r->status]));
        if ($export = $this->wantsExport($request)) {
            return $this->export($export, 'ipd-census', $headers, $data, compact('from', 'to') + ['title' => 'IPD Census']);
        }

        return view('reports.ipd-census', compact('admitted', 'discharged', 'from', 'to'));
    }

    public function appointmentOpdByDoctor(Request $request)
    {
        $this->authorizeReport('reports.view', 'appointments.view');
        [$from, $to] = $this->range($request);
        $rows = $this->reports->appointmentOpdByDoctor($from, $to);
        $headers = ['Doctor', 'Appointments', 'OPD Visits'];
        $data = $rows->map(fn ($r) => [$r['doctor'], $r['appointments'], $r['opd_visits']]);
        if ($export = $this->wantsExport($request)) {
            return $this->export($export, 'appointment-opd-volume', $headers, $data, compact('from', 'to') + ['title' => 'Appointment & OPD Volume by Doctor']);
        }

        return view('reports.appointment-opd-by-doctor', compact('rows', 'from', 'to'));
    }

    private function range(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();

        if ($from > $to) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }

        return [$from, $to];
    }

    private function wantsExport(Request $request): ?string
    {
        $export = strtolower((string) $request->query('export', ''));

        return in_array($export, ['csv', 'excel', 'xlsx', 'pdf'], true) ? $export : null;
    }

    private function authorizeReport(string $basePermission, ?string $specific = null): void
    {
        abort_unless(auth()->user()?->can($basePermission), 403);
        if ($specific) {
            abort_unless(auth()->user()?->can($specific), 403);
        }
    }

    private function export(string $type, string $filename, array $headers, Collection $rows, array $meta)
    {
        if ($type === 'pdf') {
            $pdf = Pdf::loadView('reports.export-pdf', [
                'title' => $meta['title'] ?? $filename,
                'from' => $meta['from'] ?? '',
                'to' => $meta['to'] ?? '',
                'headers' => $headers,
                'rows' => $rows->values()->all(),
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename.'.pdf');
        }

        if (in_array($type, ['excel', 'xlsx'], true)) {
            return response()->streamDownload(function () use ($headers, $rows) {
                $writer = new Writer;
                $writer->openToFile('php://output');
                $writer->addRow(Row::fromValues($headers));
                foreach ($rows as $row) {
                    $line = is_array($row) ? array_values($row) : array_values((array) $row);
                    $writer->addRow(Row::fromValues(array_map(fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v), $line)));
                }
                $writer->close();
            }, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                $line = is_array($row) ? $row : (array) $row;
                fputcsv($out, array_map(fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v), $line));
            }
            fclose($out);
        }, $filename.'.csv', ['Content-Type' => 'text/csv']);
    }
}

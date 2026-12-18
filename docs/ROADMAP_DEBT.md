# Roadmap Debt / Known Gaps

Tracked gaps to address in planned phases (do not forget).

## Due Phase 8
- (b) Apply `BranchScope` (and branch-aware enforcement) to remaining transactional models/controllers/queries, with tests proving cross-branch isolation. (8.2 Appointment pilot, 8.4 Patient access, 8.5 OPD/clinical/schedules, 8.6 IPD/billing, 8.7 Pharmacy/Inventory, 8.8 Lab/Radiology/BloodBank/Ambulance done; HR/Finance/FrontOffice/other remaining modules pending)

## Due Phase 9
- (a) Add real parallel concurrency tests (concurrent HTTP/process requests, e.g. against `php artisan serve` or Linux CI) proving row-lock protections for: bed allotment/admission, pharmacy stock sale, blood bag issue, and other critical double-submit paths. Current coverage is sequential lock-path only (Windows/no `pcntl_fork`).

## Backlog (schedule/phase TBD)
- (c) Lab sample-collection/dispatch workflow (separate state machine beyond per-bill result entry).
- (d) Blood crossmatch/compatibility and blood return workflow.
- (e) Scheduled job/command to mark expired blood bags and medicine batches (expiry currently detected on access/issue).
- (f) Pharmacy returns post refunds but do not adjust invoice net/credit-note balance.
- (g) Report "Excel" exports are CSV; switch to real `.xlsx` using `openspout/openspout`.


## Phase 8.6 (2026-12-17)
- Added branch isolation for IPD admissions/bed allotments/beds/floors/bed groups/bills/invoices/payments (scopes, policies, controller/service validation, branch-stamped records).
- Fixed 8.5 audit issue: invalid cross-branch `case_reference_id` now returns validation errors (no 500 leak).
- Added additive doctor-schedule branch-aware unique migration (safe try/catch); app-level cross-branch conflict guard remains.
- Audit fixes: dashboard/report manual aggregates filter by active branch; activity feed fails closed; policies/services reject legacy null-branch records; appointment/OPD/IPD doctor lists exclude null-branch doctors when active branches exist.
- Remaining: MySQL migration/runtime verification, legacy null-branch data audit/backfill, browser smoke.

## Phase 8.7 (2026-12-17)
- Pharmacy catalogs (`Medicine`, categories, companies, suppliers) remain global; branch-owned stock/batches/purchases/sales/returns are scoped via `HasBranchScope` (`MedicineBatch`, `MedicinePurchase`, `PharmacySale`, `PharmacySaleReturn`).
- Added strict branch policies for purchases/sales (registered in `AppServiceProvider`); return endpoints reuse sale update policy; routes remain permission-gated.
- Services trust `BranchContext` only (ignore frontend `branch_id`), stamp purchase/sale/return/invoice/bill/batch branches, validate patient branch access, same-branch doctors/cases/prescriptions/batches, and keep stock updates inside locked transactions with cumulative per-batch quantity checks.
- Added branch-aware unique migration for `medicine_batches (branch_id, medicine_id, batch_no)` replacing the global `(medicine_id, batch_no)` constraint.
- Audit fix (8.8 pass): pharmacy prescription-items endpoint now enforces permission + active-branch fail-closed check; `PaymentService` rejects writes without active branch context.
- Remaining: MySQL migration/runtime verification, legacy null-branch pharmacy data audit/backfill, parallel concurrency tests (Phase 9), full browser smoke.

## Phase 8.8 (2026-12-18)
- Isolated lab/radiology bills/results/report PDFs, blood donors/donations/bags/issues, and ambulances/calls by trusted `BranchContext` + `HasBranchScope` + policies.
- Lab/radiology/blood/ambulance services stamp branch on transactions/bills/invoices, validate same-branch patient/doctor/case/prescription/bag/ambulance references, and keep stock/status updates transactional.
- Shared catalogs preserved as global: lab test categories/tests/parameters, blood groups/components, TPA organizations.
- Remaining: MySQL migration/runtime verification, legacy null-branch lab/blood/ambulance data audit/backfill, blood bag issue concurrency tests (Phase 9), browser smoke.

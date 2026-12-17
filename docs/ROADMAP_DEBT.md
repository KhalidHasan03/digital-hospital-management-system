# Roadmap Debt / Known Gaps

Tracked gaps to address in planned phases (do not forget).

## Due Phase 8
- (b) Apply `BranchScope` (and branch-aware enforcement) to remaining transactional models/controllers/queries, with tests proving cross-branch isolation. (8.2 Appointment pilot, 8.4 Patient access, 8.5 OPD/clinical/schedules done; IPD/Billing/Pharmacy/Lab/Radiology/BloodBank/HR/Finance/etc. pending)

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
- Remaining: MySQL migration/runtime verification, legacy null-branch data audit/backfill, reports/dashboard branch audit, browser smoke, Phase 8.7+ modules.

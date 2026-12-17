# Phase 8.6 — IPD, Bed Management & Billing Isolation

## Scope
- Added trusted branch isolation to IPD admissions/discharge, bed allotments/transfers, bed status, billing invoices, and payments.
- Enforced branch-aware authorization, scoped queries, and same-branch validation for patient/doctor/bed/case relationships.

## Implemented
- Models now branch-scoped (`HasBranchScope`): `IpdAdmission`, `BedAllotment`, `Bed`, `BedGroup`, `Floor`, `Bill`, `Invoice`, `Payment`.
- New policies: `IpdAdmissionPolicy`, `BedPolicy`, `InvoicePolicy`, `PaymentPolicy` (registered in `AppServiceProvider`).
- IPD:
  - `IpdAdmissionService` stamps `branch_id` from `BranchContext`, validates active patient branch access, same-branch doctor/bed/case, and blocks cross-branch transfer/discharge.
  - `IpdAdmissionController` authorizes and scopes patient/doctor/bed lists and case options; routes remain permission-gated.
- Beds:
  - `BedStatusController` authorizes and relies on scoped bed/allotment queries.
  - `SimpleMasterController` stamps branch for floor/bed-group/bed masters and validates same-branch parent records.
- Billing:
  - `InvoiceService` stamps branch from context, validates patient branch access and case ownership/branch.
  - `PaymentService` blocks cross-branch invoice payments/refunds and stamps payment branch from invoice/context.
  - `InvoiceController` authorizes resource access and scopes patient selection.
- 8.5 audit fix: invalid cross-branch `case_reference_id` now returns validation errors (`case_reference_id`) instead of leaking `InvalidArgumentException` 500s (CaseService + appointment case validation).
- Doctor schedule constraint: added additive branch-aware unique migration `2026_12_17_053656_make_doctor_schedules_branch_aware_unique.php` to replace global unique with `(doctor_id, branch_id, weekday, shift_id)` using deterministic index inspection; controller already enforces cross-branch conflict guard.
- Audit fixes:
  - Dashboard and report aggregate queries now apply explicit branch predicates on manual joins/aggregates (`Payment`, `Invoice`, `Bill`, `Expense`) and use branch-suffixed cache keys compatible with no-branch contexts.
  - `DashboardService::recentActivity()` fails closed for activity rows whose subject does not belong to the active branch.
  - IPD/bed/billing/payment policies and services enforce strict same-branch equality when branch context is active; legacy records with `NULL branch_id` are not treated as cross-branch-compatible.
  - Appointment/OPD services trust `BranchContext` only (frontend `branch_id` is ignored) and reject null/mismatched branch references when branch context is active.
  - Appointment/OPD/IPD doctor selectors now exclude legacy null-branch doctors when active branches exist (fail-closed), matching service validation.

## Data/Migration
- Added migration: `database/migrations/2026_12_17_053656_make_doctor_schedules_branch_aware_unique.php` (additive, deterministic index checks; no destructive table rebuild).
- No destructive DB commands used.
- Legacy rows with `NULL branch_id` are fail-closed under an active branch scope (excluded until intentionally backfilled). Backfill/audit these rows before enabling strict production enforcement on historical data.

## Verification
- Targeted + full automated tests passed on sqlite `:memory:`:
  - `php artisan test --compact tests/Feature/Branch/ClinicalBranchIsolationTest.php tests/Feature/Branch/IpdBillingBranchIsolationTest.php tests/Feature/Branch/AppointmentBranchIsolationTest.php tests/Feature/Branch/PatientBranchAccessTest.php tests/Feature/Branch/BranchContextTest.php`
  - `php artisan test --compact tests/Feature/Phase2/BillingTest.php tests/Feature/Phase2/BillingServiceTest.php tests/Feature/Phase2/BillingHttpTest.php tests/Feature/Phase3/Phase3Test.php`
  - `php artisan test --compact` (full suite): `124 passed (511 assertions)`
- `vendor/bin/pint --dirty --format=txt` passed.
- `npm run build` passed.

## Known Limits / Risks
- Real MySQL migration/runtime not verified in this environment (local MySQL unavailable). Run `php artisan migrate` on MySQL before release.
- Legacy null-branch records are fail-closed and intentionally excluded from active-branch reads/writes; they require an audited backfill before use.
- Dashboard/report dated cache keys retain short TTL invalidation rather than pattern-based deletion; known keys are flushed explicitly.
- No browser/manual UI smoke was run in this pass.

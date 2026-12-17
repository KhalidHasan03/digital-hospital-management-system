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
- Doctor schedule constraint: added additive migration `2026_12_17_053656_make_doctor_schedules_branch_aware_unique.php` to replace global unique with `(doctor_id, branch_id, weekday, shift_id)` when safe; controller already enforces cross-branch conflict guard.

## Data/Migration
- Added migration: `database/migrations/2026_12_17_053656_make_doctor_schedules_branch_aware_unique.php` (additive, safe try/catch; no destructive table rebuild).
- No destructive DB commands used.

## Verification
- Targeted + full automated tests passed on sqlite `:memory:`:
  - `php artisan test --compact tests/Feature/Branch/ClinicalBranchIsolationTest.php tests/Feature/Branch/IpdBillingBranchIsolationTest.php tests/Feature/Branch/AppointmentBranchIsolationTest.php tests/Feature/Branch/PatientBranchAccessTest.php tests/Feature/Branch/BranchContextTest.php`
  - `php artisan test --compact tests/Feature/Phase2/BillingTest.php tests/Feature/Phase2/BillingServiceTest.php tests/Feature/Phase2/BillingHttpTest.php tests/Feature/Phase3/Phase3Test.php`
  - `php artisan test --compact` (full suite): `124 passed (511 assertions)`
- `vendor/bin/pint --dirty --format=txt` passed.
- `npm run build` passed.

## Known Limits / Risks
- Real MySQL migration/runtime not verified in this environment (local MySQL unavailable). Run `php artisan migrate` on MySQL before release.
- Doctor-schedule unique migration is intentionally tolerant (try/catch) because legacy null-branch/duplicate data may block DB unique creation; app-level guard still prevents cross-branch conflicts.
- Legacy nullable `branch_id` records remain readable under scope compatibility until audited backfill/enforcement.
- Reports/dashboard aggregate services may still need explicit branch-specific review for non-scoped/manual SQL paths (Phase 8.6 focused on IPD/bed/billing + 8.5 audit fixes).
- No browser/manual UI smoke was run in this pass.

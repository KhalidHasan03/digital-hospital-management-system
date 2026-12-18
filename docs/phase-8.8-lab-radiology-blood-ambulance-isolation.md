# Phase 8.8 - Laboratory, Radiology, Blood Bank & Ambulance Isolation

## Scope
- Enforced branch isolation for pathology/radiology lab bills, result entry, and report PDF downloads.
- Enforced branch isolation for blood donors, donations, bags, issues, and issue billing.
- Enforced branch isolation for ambulances and ambulance calls/billing.
- Preserved shared master catalogs: lab test categories/tests/parameters, blood groups/components, TPA organizations.

## Implemented
- Models scoped with `HasBranchScope`: `LabBill`, `BloodDonor`, `BloodDonation`, `BloodBag`, `BloodIssue`, `Ambulance`, `AmbulanceCall`.
- Policies registered: `LabBillPolicy` (pathology/radiology permission mapping), `BloodIssuePolicy`, `AmbulancePolicy`, `AmbulanceCallPolicy`.
- Controllers/services now use trusted `BranchContext` (no frontend branch ownership), authorize actions, scope patient/doctor/case/prescription/bag/ambulance lookups, and fail closed when active branches exist without context.
- Lab/radiology billing stamps branch on lab bill, bill, and invoice; validates patient branch access and same-branch case/prescription/doctor.
- Blood issue locks bags, rejects cross-branch/unavailable/expired bags, stamps issue/bill/invoice/bag ownership, and keeps stock status updates transactional.
- Ambulance calls validate active-branch ambulance/patient access, stamp call/case/bill/invoice branch, and keep billing in the same transaction.
- Phase 8.7 audit fix included: pharmacy prescription-items endpoint now requires pharmacy view permission and fails closed for cross-branch prescriptions; `PaymentService` now rejects writes without active branch context.

## Data/Migration
- No new schema migration required; Phase 8.3/original tables already contained required nullable `branch_id` columns.
- No destructive DB commands used. Legacy NULL branch rows remain fail-closed under active branch context and require audited backfill.

## Verification
- All PHP tests below ran with `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`; no MySQL was available in this environment.
- Targeted: `php artisan test --compact tests/Feature/Branch/LabRadiologyBloodAmbulanceIsolationTest.php` — 4 passed (51 assertions).
- Regression: `php artisan test --compact tests/Feature/Phase5 tests/Feature/Branch` — 56 passed (319 assertions).
- Full: `php artisan test --compact` — 134 passed (652 assertions).
- Lint: `vendor/bin/pint --dirty --format=txt` — passed.
- Build: `npm run build` — passed.

## Known Limits / Risks
- Real MySQL migration/runtime not verified in this environment (local MySQL unavailable).
- Legacy NULL-branch lab/blood/ambulance records are fail-closed and require audited backfill.
- No separate radiology document/attachment storage exists yet; report PDF generation is branch-protected.
- Parallel concurrency tests for blood bag issue remain a Phase 9 gap.
- No browser/manual UI smoke was run in this pass.

# Phase 8.7 - Pharmacy & Inventory Isolation

## Scope
- Kept medicine catalogs global: `Medicine`, `MedicineCategory`, `MedicineCompany`, `Supplier` (no branch ownership; `branch_id` is not mass assignable on these catalogs).
- Added trusted branch isolation to branch-owned pharmacy records: batches, purchases, sales, returns, stock and related billing records.
- Enforced permission + branch authorization, scoped queries, and same-branch validation for patients, doctors, cases, prescriptions, batches, and transactions.

## Implemented
- Models now branch-scoped (`HasBranchScope`): `MedicineBatch`, `MedicinePurchase`, `PharmacySale`, `PharmacySaleReturn`.
- Policies:
  - `MedicinePurchasePolicy` and `PharmacySalePolicy` enforce existing `pharmacy.*` permissions plus strict branch context/branch equality when active branches exist.
  - Registered in `AppServiceProvider`.
  - Pharmacy sale return routes authorize against `PharmacySale` update policy.
- Pharmacy controllers:
  - Purchases/sales index/show/create/store and sale returns authorize through policies; routes remain permission-gated.
  - Sale creation lists scope patients via branch access, doctors to the active branch, and batches/prescriptions to the active branch.
  - Batch creation stamps `branch_id` from `BranchContext` (never request input) and prevents duplicate batch numbers within a branch.
- Services:
  - `MedicinePurchaseService`: stamps purchase/batch branch from `BranchContext`; rejects missing context when active branches exist; validates active supply/medicine; locks medicine/batch rows; branch-scoped batch lookup.
  - `PharmacySaleService`: stamps sale, bill, invoice and stock movement branch from `BranchContext`; validates patient branch access, same-branch doctor/case/prescription/batch; rejects legacy null-branch references under active branch; locks batches and checks cumulative requested quantity per batch; charges stock once per batch after all line validation.
  - `PharmacySaleReturnService`: validates sale/invoice/batch branch membership, locks sale/invoice/batch, stamps return branch from context/sale, restores sold quantity, and keeps refunds branch-consistent via `PaymentService`.
- Dashboard/report/alert stock aggregates follow branch-scoped batches automatically.
- 8.6 audit follow-up: appointment/OPD/IPD doctor selectors now exclude legacy null-branch doctors under an active branch (fail-closed).

## Data/Migration
- Added `database/migrations/2026_12_17_061000_make_medicine_batches_branch_aware_unique.php` (deterministic index inspection; replaces global `(medicine_id, batch_no)` unique with `(branch_id, medicine_id, batch_no)`).
- No destructive DB commands used; migration down restores legacy unique if safe.
- Legacy null-branch batches remain fail-closed under active branch context and are excluded from reads/writes until audited backfill.

## Verification
- Full SQLite suite: `php artisan test --compact` -> 130 passed (601 assertions).
- PHP lint and Pint pass on changed PHP files; `npm run build` passes.
- Targeted tests:
  - `php artisan test --compact tests/Feature/Branch/PharmacyBranchIsolationTest.php`
  - `php artisan test --compact tests/Feature/Phase5 tests/Feature/Branch`
- Added Phase 8.7 coverage under `tests/Feature/Branch/PharmacyBranchIsolationTest.php` (branch-scoped lists/batches/purchases/sales/returns, trusted branch stamping, cross-branch patient/doctor/case/prescription/batch rejection, legacy null-branch fail-closed, branch-aware batch uniqueness).
- Added `tests/Feature/Branch/Phase86AuditIsolationTest.php` (dashboard/report aggregates, cache branch keys, legacy null exclusion, activity feed filtering).

## Known Limits / Risks
- Real MySQL migration/runtime not verified in this environment (local MySQL unavailable). Run `php artisan migrate` on MySQL before release.
- Legacy null-branch pharmacy records are fail-closed and require an audited backfill.
- Parallel/concurrent sale stock race testing remains a Phase 9 gap (sequential lock-path coverage only).
- Pharmacy returns still refund without adjusting invoice credit-note/return balance (tracked roadmap debt).
- No browser/manual UI smoke was run in this pass.

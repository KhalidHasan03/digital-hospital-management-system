# Phase 8.5 — Appointment, OPD and Clinical Isolation (implemented)

## Scope
- Completed after Phase 8.4 (7b2906c) with no destructive DB commands.
- Isolated: appointments, OPD visits, OPD checkups, prescriptions, doctor schedules, and OPD case-reference usage. No unrelated module rollout.

## What was enforced
- Models with HasBranchScope (opt-in): Appointment (pilot), OpdVisit, OpdCheckup, Prescription, DoctorSchedule.
- Policies/authorization: AppointmentPolicy, OpdVisitPolicy, DoctorSchedulePolicy; controllers authorize view/create/update/delete paths and rely on scoped route binding.
- Trusted branch source only: BranchContext (session-resolved server side). Frontend ranch_id is ignored/not required; create paths set branch from context.
- Same-branch validation: appointment/OPD services validate patient branch access (Patient Master + explicit patient_branch_accesses), doctor/schedule/appointment/case ownership against active branch; CaseService scopes case reuse/lookup by active branch.
- Clinical records inherit visit branch (opd_checkups.branch_id, prescriptions.branch_id) and are blocked across branches by visit authorization/scope.
- BranchContext hardened for test/request user switching (resolves for current auth user when scoped singleton is stale).

## Data/compatibility
- No new data migrations required for 8.5 (Phase 8.3 already added required nullable ranch_id columns). No existing data modified.
- Legacy compatibility preserved when no active branches exist (scope/policy guards no-op in that setup, matching existing behavior).

## Verification
- Targeted: 	ests/Feature/Branch/AppointmentBranchIsolationTest.php, 	ests/Feature/Branch/ClinicalBranchIsolationTest.php, 	ests/Feature/Phase3/Phase3Test.php PASS.
- Full: php artisan test --compact (sqlite :memory:) PASS (120 passed, 486 assertions).
- endor/bin/pint --dirty --format=txt PASS.
- 
pm run build PASS.

## Remaining risks / next
- MySQL runtime still unverified locally (DB unavailable); run non-destructive php artisan migrate + manual smoke on target MySQL.
- Other transactional modules remain unscoped (Phase 8.6+ per roadmap).
- No admin UI for branch membership management yet.
- Doctor schedules unique index is still global (doctor_id, weekday, shift_id) in schema; controller prevents cross-branch conflicts safely, but a branch-aware unique index may be needed in a later additive migration after data audit.

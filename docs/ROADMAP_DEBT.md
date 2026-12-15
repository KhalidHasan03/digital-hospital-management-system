# Roadmap Debt / Known Gaps

Tracked gaps to address in planned phases (do not forget).

## Due Phase 8
- (b) Apply `BranchScope` (and branch-aware enforcement) to all transactional models/controllers/queries, with tests proving cross-branch isolation.

## Due Phase 9
- (a) Add real parallel concurrency tests (concurrent HTTP/process requests, e.g. against `php artisan serve` or Linux CI) proving row-lock protections for: bed allotment/admission, pharmacy stock sale, blood bag issue, and other critical double-submit paths. Current coverage is sequential lock-path only (Windows/no `pcntl_fork`).

## Backlog (schedule/phase TBD)
- (c) Lab sample-collection/dispatch workflow (separate state machine beyond per-bill result entry).
- (d) Blood crossmatch/compatibility and blood return workflow.
- (e) Scheduled job/command to mark expired blood bags and medicine batches (expiry currently detected on access/issue).
- (f) Pharmacy returns post refunds but do not adjust invoice net/credit-note balance.
- (g) Report "Excel" exports are CSV; switch to real `.xlsx` using `openspout/openspout`.
- (h) Dashboard charts are currently rendered as tables; add Chart.js (line/bar + donut) once finance expense data is available.

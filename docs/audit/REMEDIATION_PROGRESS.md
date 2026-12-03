# Lendora Remediation Progress

Source of truth: `docs/audit/COMPREHENSIVE_AUDIT_REPORT.md`.
Final status per finding: **FIXED & VERIFIED**, **FIXED — NOT FULLY VERIFIED**, **ALREADY RESOLVED**, **BLOCKED**, **NOT APPLICABLE**, **RECOMMENDATION ONLY**.

Verification environment:
- Backend tests: PostgreSQL database `lendora_v2_test`, isolated schema `lendora_remediation_test` via `DB_SEARCH_PATH`.
- Public schema count before/after: 25 tables / 25 tables.
- Full suite: `DB_SEARCH_PATH=lendora_remediation_test php artisan test --compact` → **286 passed, 1285 assertions, 27.8s**.
- Frontend: `npx vue-tsc --noEmit -p tsconfig.json` → exit 0; `npm run build` → exit 0.
- No browser session was available; runtime-only items are marked accordingly.

| ID | Severity | Final status |
| --- | --- | --- |
| A01 | CRITICAL | FIXED & VERIFIED |
| A02 | HIGH | FIXED & VERIFIED |
| A03 | HIGH | FIXED & VERIFIED (API), FIXED — NOT FULLY VERIFIED (UI) |
| A04 | HIGH | FIXED & VERIFIED |
| A05 | HIGH | FIXED — NOT FULLY VERIFIED |
| A06 | HIGH | FIXED — NOT FULLY VERIFIED |
| A07 | HIGH | FIXED — NOT FULLY VERIFIED |
| A08 | HIGH | FIXED & VERIFIED |
| A09 | HIGH | FIXED — NOT FULLY VERIFIED |
| A10 | MEDIUM | FIXED & VERIFIED |
| A11 | MEDIUM | FIXED & VERIFIED |
| A12 | MEDIUM | FIXED & VERIFIED |
| A13 | MEDIUM | FIXED & VERIFIED |
| A14 | MEDIUM | FIXED & VERIFIED |
| A15 | MEDIUM | FIXED — NOT FULLY VERIFIED |
| A16 | MEDIUM | FIXED — NOT FULLY VERIFIED |
| A17 | MEDIUM | FIXED — NOT FULLY VERIFIED (dev base URL limitation) |
| A18 | LOW | FIXED — NOT FULLY VERIFIED |
| A19 | LOW | FIXED & VERIFIED (attachment path); RECOMMENDATION ONLY (shell duplication) |
| A20 | INFO | FIXED & VERIFIED (source review) |

---

## A01 — Reservation lifecycle and double-booking (CRITICAL)

- **Problem:** checkout left reservations `approved`; expiry cleanup deleted reservations by `approved_at` without changing loan state; a checked-out asset could become available after the 48-hour pickup window; expired loans kept consuming quota.
- **Root cause:** reservation status was never advanced with the loan; expiry was a read-time illusion, not a state transition.
- **Fix:** `OperationsService::checkout()` updates the loan's reservations to `checked_out` inside the loan/asset transaction. `checkin()` deletes them. `LoanService::releaseExpiredReservations()` locks matching approved loans, deletes all their approved reservations, writes `Loan::STATUS_EXPIRED`, and records `loan.expired` with the cutoff. `LoanController` history includes `expired`.
- **Files:** `backend/app/Services/Lending/OperationsService.php`, `backend/app/Services/Lending/LoanService.php`, `backend/app/Http/Controllers/Api/LoanController.php`.
- **Tests:** `tests/Feature/Lending/LoanAvailabilityTest.php` (expired loan expires and releases quota; checked-out loan past pickup window still blocks; multi-asset expired loan releases all reservations), `tests/Feature/Lending/LoanOperationsTest.php` (checkout flips status, checkin deletes).
- **Result:** 10 availability tests and 34 related tests pass; full suite green.
- **Residual risk:** no true multi-process race test. Protection relies on the existing gist exclusion constraint plus `lockForUpdate` ordering; both remain in place.

## A02 — Last active admin protection (HIGH)

- **Problem:** the last active admin could be demoted or deactivated, locking the organization out.
- **Root cause:** the remaining-admin guard existed only in `destroy()`.
- **Fix:** reused `guardLastActiveAdmin()` in `update()` when the target is an active admin and the update removes admin role or active status. Returns 422.
- **Files:** `backend/app/Http/Controllers/Api/MembershipController.php`.
- **Tests:** `tests/Feature/Authorization/MembershipAuthorizationTest.php::test_cannot_demote_or_deactivate_last_active_admin`.
- **Result:** pass.

## A03 — `awaiting_parts` ticket dead end (HIGH)

- **Problem:** tickets in `awaiting_parts` could only be cancelled.
- **Root cause:** transition map omitted resume and completion paths.
- **Fix:** `awaiting_parts → in_progress` and `awaiting_parts → awaiting_verification` allowed. Existing `POST /maintenance-tickets/{ticket}/start` and `complete` endpoints reused. `TicketDetailView` shows “Lanjutkan” for `awaiting_parts`.
- **Files:** `backend/app/Models/MaintenanceTicket.php`, `src/views/TicketDetailView.vue`.
- **Tests:** `tests/Feature/Maintenance/MaintenanceTicketTest.php::test_awaiting_parts_can_resume_work`, `::test_awaiting_parts_can_move_to_verification`.
- **Result:** API verified. UI action compiles/builds; no browser run.

## A04 — Retired asset revival and retire safety (HIGH)

- **Problem:** retired assets could return to `active`/`awaiting_inspection` through inspect, checkin, verify, cancel, or complete; retire ignored active loans and blocking tickets.
- **Root cause:** lifecycle writers did not check `isRetired()`; retire had no precondition checks.
- **Fix:** retire locks the asset and rejects when a blocking loan (`approved`/`checked_out`) or blocking maintenance ticket exists. Inspect, checkin, verify, cancel, and complete preserve `retired`. Maintenance ticket creation re-checks retirement after locking.
- **Files:** `backend/app/Http/Controllers/Api/AssetController.php`, `backend/app/Services/Lending/OperationsService.php`, `backend/app/Services/Maintenance/MaintenanceService.php`.
- **Tests:** `tests/Feature/Catalog/AssetRetirementGuardTest.php` (6 cases), `MaintenanceTicketTest::test_completing_work_does_not_revive_a_retired_asset`.
- **Result:** pass; full suite green.

## A05 — CSV export 422 (HIGH)

- **Problem:** frontend sent `limit: 500`; backend caps export `limit` at 100, so every export returned 422.
- **Root cause:** client-side parameter exceeded the server contract.
- **Fix:** removed `limit` from the export query; deferred object-URL revocation with `setTimeout(..., 0)`.
- **Files:** `src/views/ReportsView.vue`.
- **Verification:** build + typecheck pass. No browser download test.
- **Residual risk:** actual browser download behavior unverified.

## A06 — Expired session leaves dead application (HIGH)

- **Problem:** 401 responses did not change auth state; the app appeared broken until reload.
- **Root cause:** no 401 branch in the HTTP client; bootstrap treated all failures as logout.
- **Fix:** `http.js` dispatches one `ln:unauthorized` event for 401 on requests and blobs. `main.js` clears auth and redirects to login once, with current path as `redirect`. Bootstrap resets only on 401; network/server errors leave `ready=false` for retry.
- **Files:** `src/lib/http.js`, `src/lib/auth.js`, `src/main.js`.
- **Verification:** typecheck + build pass. No browser expiry test.

## A07 — Organization switch leaves stale tenant state (HIGH)

- **Problem:** switching organization updated only auth fields; mounted views kept old tenant data and roles.
- **Root cause:** no refetch or remount after switch.
- **Fix:** both shells `await switchOrganization(...)`, `await refreshMe()`, then `router.go(0)`.
- **Files:** `src/layouts/AppShell.vue`, `src/layouts/AdminShell.vue`.
- **Verification:** build + typecheck pass. No multi-org browser test.

## A08 — Checkout partial writes before validation (HIGH)

- **Problem:** unserviceable handling and maintenance writes ran before loan status validation, so a rejected/cancelled loan could mutate assets; multiple blocked items could partially persist.
- **Root cause:** side effects executed outside the transaction and before `assertTransition`.
- **Fix:** every check and write now runs inside the transaction after loan/asset locks and transition assertion. All blocked items are written in one transaction; the 422 is thrown only after commit. Poor condition rejects with no writes.
- **Files:** `backend/app/Services/Lending/OperationsService.php`.
- **Tests:** `LoanOperationsTest::test_rejected_loan_cannot_create_maintenance_records_on_checkout`, `::test_all_unserviceable_items_are_sent_to_maintenance_together`, existing atomicity test.
- **Result:** pass.

## A09 — WIB datetime handling (HIGH)

- **Problem:** `datetime-local` values were sent as offset-less strings; Laravel parsed them as UTC, shifting WIB times by 7 hours.
- **Root cause:** no conversion between local wall time and UTC at the API boundary.
- **Fix:** `LoanCreateView` and `AssetDetailView` convert with `new Date(value).toISOString()` before availability requests, loan POST, and sessionStorage handoff. Incoming ISO is converted back to local input format for display. Invalid dates produce field errors.
- **Files:** `src/views/LoanCreateView.vue`, `src/views/AssetDetailView.vue`.
- **Verification:** typecheck + build pass. No browser timezone assertion.

## A10 — Unenforced policy flags (MEDIUM)

- **Problem:** four policy flags were configurable but never enforced.
- **Decision:** remove them from the API surface and UI instead of adding new behavior. Database columns remain for compatibility; no migration.
- **Fix:** removed `require_approval`, `require_pre_checkout_inspection`, `require_post_return_inspection`, `maintenance_notice_days` from validation and resource output. `PolicyView` removes the controls and strips the fields from PATCH payloads. Enforced fields remain.
- **Files:** `backend/app/Http/Controllers/Api/OrganizationPolicyController.php`, `backend/app/Http/Resources/OrganizationPolicyResource.php`, `src/views/PolicyView.vue`.
- **Tests:** `OrganizationPolicyTest::test_unenforced_policy_flags_are_not_exposed_or_written`.
- **Result:** pass (endpoint may return 200 or 201 depending on first creation; test accepts either).

## A11 — Denied-access audit loses organization (MEDIUM)

- **Problem:** 403/404 audit rows written during middleware unwind had no organization id and were invisible to admins.
- **Root cause:** tenant context cleared before exception rendering.
- **Fix:** middleware stores the resolved organization on the request attributes; `AuditRecorder` falls back to that attribute after context clearance. No singleton state, so no cross-request leakage.
- **Files:** `backend/app/Http/Middleware/ResolveCurrentOrganization.php`, `backend/app/Services/Audit/AuditRecorder.php`.
- **Tests:** `AuditEventTest::test_cross_tenant_denial_is_audited_with_current_organization_and_listed`.
- **Result:** pass.

## A12 — Organization timezone ignored (MEDIUM)

- **Problem:** dashboard day boundaries used app UTC instead of the organization timezone.
- **Root cause:** `now()`/`startOfDay()` called without the organization zone.
- **Fix:** added `OrganizationContext::now()` with the organization timezone (UTC fallback). Operator dashboard and borrower dashboard compute local day boundaries then convert to UTC for comparisons. Stored timestamps remain UTC.
- **Files:** `backend/app/Support/Tenancy/OrganizationContext.php`, `backend/app/Http/Controllers/Api/OperatorDashboardController.php`, `backend/app/Http/Controllers/Api/BorrowerDashboardController.php`.
- **Tests:** `BorrowerDashboardTest::test_calendar_uses_the_organization_timezone_for_day_boundaries`, operator due-today coverage in `LoanOperationsTest`.
- **Result:** pass.

## A13 — Reporting period inaccuracies (MEDIUM)

- **Problem:** overdue count ignored report period; utilization filtered by `created_at` and reported `max(created_at)`.
- **Root cause:** wrong column and missing filter.
- **Fix:** overdue count clones the period-scoped query. Utilization filters booking overlap (`ends_at > from`, `starts_at < to`) and reports `max(starts_at)`.
- **Files:** `backend/app/Services/Analytics/AnalyticsService.php`.
- **Tests:** `ReportTest::test_utilization_uses_the_booking_period_not_created_at`, `::test_loan_report_applies_the_period_to_the_overdue_count`.
- **Result:** pass.

## A14 — Issue linked to unrelated loan (MEDIUM)

- **Problem:** an issue could reference a loan that did not contain the reported asset.
- **Root cause:** only loan existence was validated.
- **Fix:** `StoreIssueRequest::after()` requires a `loan_items` row for the submitted loan and asset. `loan_id` and `asset_id` remain organization-scoped.
- **Files:** `backend/app/Http/Requests/Api/StoreIssueRequest.php`.
- **Tests:** `IssueTest::test_issue_rejects_a_loan_that_does_not_contain_the_asset`, `::test_issue_accepts_a_loan_that_contains_the_asset`.
- **Result:** pass.

## A15 — Split theme state (MEDIUM)

- **Problem:** landing page used its own theme ref and `lendora-theme`; app shells used `ln-theme`.
- **Fix:** landing uses the shared `theme`/`setTheme`; local key removed. Shared setter also updates `colorScheme`.
- **Files:** `src/views/landing/LandingView.vue`, `src/lib/theme.js`.
- **Verification:** typecheck + build pass. No visual browser check.

## A16 — Calendar month race (MEDIUM)

- **Problem:** rapid month changes could apply an older response after a newer one.
- **Fix:** request sequence id; state is applied only when the response belongs to the latest request.
- **Files:** `src/components/BorrowerCalendar.vue`.
- **Verification:** typecheck + build pass. No runtime race test.

## A17 — Admin avatar URL (MEDIUM)

- **Problem:** admin avatar used a relative path against the Vite origin.
- **Fix:** shared `resolveAvatarUrl()` resolves relative paths against `VITE_APP_API_BASE ?? ''`; used by both shells and profile. Admin shell falls back to initials on image error.
- **Files:** `src/lib/avatar.js` (new), `src/layouts/AdminShell.vue`, `src/layouts/AppShell.vue`, `src/views/ProfileView.vue`.
- **Residual risk:** this repository does not set `VITE_APP_API_BASE` and Vite does not proxy `/storage`, so development avatars can still 404 until either is configured.

## A18 — Reliability sub-items (LOW)

- **File reselection:** all four handlers clear `event.target.value`.
- **Notification badge:** shared `unreadCount` module; dashboard and shells update it.
- **Bootstrap outage:** only 401 resets auth; network/server failures leave `ready=false` for retry.
- **CSV revocation:** deferred with `setTimeout(..., 0)`.
- **Files:** `src/lib/notifications.js` (new), `src/components/BorrowerDashboard.vue`, both shells, `src/lib/auth.js`, `src/views/ReportsView.vue`, four upload views.
- **Verification:** typecheck + build pass. No browser run for badge/download/outage behavior.

## A19 — Duplicate shell and upload paths (LOW)

- **Attachment path:** removed `AssetController::storePhotos()`; controller now injects and uses `AttachmentStore`. Photo cap and validation stay in the FormRequests.
- **Shell duplication:** `AppShell` and `AdminShell` remain separate. Consolidation is a larger UI refactor with no behavior defect; deferred as **RECOMMENDATION ONLY**.
- **Files:** `backend/app/Http/Controllers/Api/AssetController.php`.
- **Verification:** full suite incl. asset tests green.

## A20 — README drift (INFO)

- **Fix:** corrected stale claims against current source: removed fictional route gaps, fixed test inventory and verified counts (286/1285), removed references to deleted `neon.ts` and a deprecated `AppShell`, updated theme/audit/attachment/retire statements, documented removed policy flags, fixed shell names. Historical audit prose kept.
- **Files:** `README.md`.
- **Verification:** each changed claim checked with `rg`/source reads. Historical audit verification date retained only where it describes past runs.

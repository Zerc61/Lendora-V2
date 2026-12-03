# Lendora V2 — Comprehensive Codebase Audit

## 1. Executive Summary

What this repo does: Lendora is a multi-tenant asset-lending application. A Vue 3 single-page app in the repo root talks to a Laravel 13 JSON API in `backend/`. Authentication uses Laravel sessions and CSRF. Organizations are tenants; memberships carry the roles `borrower`, `operator`, and `admin`. PostgreSQL exclusion constraints prevent overlapping reservations at the database level.

Assumed load: an internal tool for one or several organizations, tens of concurrent users, several people requesting or approving loans at the same time. This is not an internet-scale marketplace. Concurrency matters for approvals, checkout, and reporting.

All three specialist audits completed: frontend, backend, and independent cross-layer QA. Their findings were consolidated, duplicates merged, and every finding below was re-read against the current source. The application is not healthy. One CRITICAL defect can produce double-booking. Eight HIGH defects break a shipped feature, lock a tenant out of administration, strand assets, or expose stale cross-tenant state.

Three stale claims in the repository README were checked against current code and are not reported as defects: the policy PATCH named-argument error, the registration 404 without an organization slug, and the operator-accessible reports route. Those paths have already been fixed or changed. The README still describes other removed files and older behavior; that drift is finding A20.

Verdict: Fix A01 first. It is the only defect that can assign one physical asset to two borrowers. Then fix A02, A03, A04, and A05.

Lean: about 420 lines and 0 dependencies removable, mostly duplicated shell code and the duplicate photo-storage path.

## 2. Project Architecture Overview

| Area | Implementation | Entry points |
| --- | --- | --- |
| Frontend | Vue 3, Vite 8, vue-router 5, plain JS reactive module state (no Pinia) | `src/main.js`, `src/App.vue`, `src/router/index.js` |
| HTTP client | `fetch` wrapper with CSRF cookie priming and one 419 retry | `src/lib/http.js` |
| Shells | Borrower shell and operator/admin shell selected by role | `src/layouts/ShellHost.vue`, `AppShell.vue`, `AdminShell.vue` |
| Backend | Laravel 13, session auth under the `web` middleware group | `backend/bootstrap/app.php`, `backend/routes/api.php` |
| Domain services | Lending, maintenance, analytics, audit, attachments, notifications | `backend/app/Services/` |
| Tenancy | Request-scoped `OrganizationContext`, global scopes, policies, fail-closed queries | `backend/app/Support/Tenancy/`, `backend/app/Http/Middleware/` |
| Database | PostgreSQL 18, CHECK constraints, append-only triggers, gist exclusion constraint | `backend/database/migrations/` |
| Tests | PHPUnit 12 feature and unit suites; no frontend test runner | `backend/tests/`, `backend/phpunit.xml` |

The frontend and backend share the same origin in development through the Vite `/api` proxy. There is no CORS configuration and no token storage. This is a sound choice for the stated deployment model. The main architectural weakness is not tenancy; it is state that is promised in one place but never written or never refreshed.

## 3. Audit Scope

Inspected: all frontend source under `src/`, all Laravel application code under `backend/app/`, `backend/routes/`, `backend/config/`, `backend/bootstrap/`, the main migrations, the test suite inventory, `composer.json`, `package.json`, `phpunit.xml`, `vite.config.js`, and the architecture sections of `README.md`.

Not inspected in full: CSS files, the bundled `dist/` output, `node_modules/`, `backend/vendor/` internals, every factory and seeder, and the body of every test file. No application source was modified. No database writes, migrations, seeding, dependency installs, or production builds were executed.

Verification methods: static source reading, tree-wide greps for symbols and call sites, `php artisan route:list`, read-only `php artisan db:show`, `npx vue-tsc --noEmit`, and comparison of the last PHPUnit result cache. Findings marked "Confirmed" were re-read in source by the orchestrator. Findings marked "Needs browser verification" have a confirmed code path but no runtime reproduction.

## 4. Frontend Audit Findings

### A06 — HIGH — Expired session leaves a dead application

Files: `src/lib/http.js:33-68`, `src/lib/auth.js:40-53`, `src/router/index.js:200-225`, `src/views/LoansView.vue:82-90`

What this is: `request()` handles 419 by retrying CSRF, but has no branch for 401. The router guard checks `auth.user` only during navigation, and `bootstrap()` runs only once.

Problem: A user sits on `/app/loans` until the Laravel session expires. Every subsequent API call returns 401. `LoansView` renders the generic "Gagal memuat daftar peminjaman" error. Navigating to another protected route still passes the guard because `auth.user` remains set, so the next view also fails with 401.

Impact: The application looks broken rather than logged out. Work in progress is lost when the user finally reloads and is silently redirected to login.

Fix: On `response.status === 401` in `src/lib/http.js`, dispatch a one-time event, for example `ln:unauthorized`; listen once in `src/main.js`, clear auth state, and redirect to `/login` with the current path as `redirect`. Ignore duplicate events while the redirect is pending.

If we skip it: Users cannot recover without a manual reload, and support will see "data failed to load" reports for what is actually session expiry.

Verification: Confirmed. Grep found no `401` handling anywhere in `src/`. Reported independently by the frontend and QA specialists.

Responsible: frontend.

### A07 — HIGH — Organization switch leaves stale data and stale permissions

Files: `src/lib/auth.js:165-171`, `src/layouts/AppShell.vue:41-43`, `src/layouts/AdminShell.vue:47-49`

What this is: `switchOrganization()` updates only `auth.activeOrganizationId` and `auth.role`. It does not call `refreshMe()`, remount the views, or re-run the router guard.

Problem: An admin with memberships in two organizations switches from org A to org B while on `/app/assets`. `AdminShell` stays mounted and `AssetsView` keeps its old data, categories, locations, and filters. If the new role is `borrower`, the current admin-only route remains rendered until the next navigation.

Impact: Data from the previous tenant stays on screen. An admin-only page is briefly visible under a borrower role.

Fix: In both `onSwitchOrg` handlers, await `switchOrganization(...)`, then await `refreshMe()`, then call `router.go(0)`. A full reload is the smallest change that resets all view state and re-evaluates guards.

If we skip it: Multi-organization users can act on the wrong tenant's data and trust stale permission displays.

Verification: Confirmed. No watcher on `activeOrganizationId` exists in either shell or in `ShellHost.vue`.

Responsible: frontend.

### A15 — MEDIUM — Landing theme preference is lost on navigation

Files: `src/views/landing/LandingView.vue:16-33`, `src/lib/theme.js:8-15`, `src/main.js:11`

What this is: The landing page keeps its own `theme` ref and writes localStorage key `lendora-theme`. The application uses `theme.js` and key `ln-theme`.

Problem: A visitor toggles the landing page to dark. `dataset.theme` becomes `dark`, but the app's shared ref stays `light`. The landing links are full-page links to `/login`, so `initTheme()` reads the old `ln-theme` value and restores light mode.

Impact: The visitor's choice does not persist. In a client-side transition, the toggle can even show the wrong label because two refs disagree.

Fix: Import `theme` and `setTheme` from `src/lib/theme.js` in `LandingView.vue`. Delete the local ref and the local storage write. Call `setTheme(next)`.

If we skip it: Dark mode appears broken for anyone entering through the landing page.

Verification: Confirmed by code inspection; no browser run.

Responsible: frontend.

### A16 — MEDIUM — Calendar month switch can render the wrong month

Files: `src/components/BorrowerCalendar.vue:112-130`, `src/components/BorrowerCalendar.vue:187-192`

What this is: `watch(cursor, load)` starts a request on every month change. `load()` assigns `events.value` unconditionally when the response arrives. There is no request sequence number or cancellation.

Problem: A user clicks "next month" twice quickly. Requests for M+1 and M+2 are in flight. If M+1 responds last, `events.value` contains M+1 events while the header shows M+2.

Impact: Wrong schedule markers and wrong day details for the displayed month.

Fix: Add a module-scoped `let requestId = 0`; increment at the start of `load()`; capture the local id; apply the payload only if the local id still equals `requestId`.

If we skip it: Calendar data silently disagrees with its own header during fast navigation.

Verification: Confirmed by code inspection; no live reproduction.

Responsible: frontend.

### A17 — MEDIUM — Admin avatar URL points at the Vite origin

Files: `src/layouts/AdminShell.vue:429-435`, `src/layouts/AppShell.vue:223-231`, `src/views/ProfileView.vue:61-69`, `backend/app/Http/Resources/UserResource.php:34-35`

What this is: `UserResource` returns a relative `/storage/avatars/...` path. `AppShell` and `ProfileView` prepend `import.meta.env.VITE_APP_API_BASE`. `AdminShell` uses the raw path.

Problem: An admin on the Vite origin renders `<img src="/storage/avatars/x.jpg">`. The Vite dev server does not proxy `/storage`, and the frontend `public/` directory has no `storage` symlink. The image 404s. `AdminShell` also has no `@error` fallback to initials, unlike `AppShell`.

Impact: Broken image icon for admin and operator accounts with avatars. Production behavior depends on serving the SPA from the backend origin; the hardcoded base also breaks deployments that are not localhost.

Fix: Move the `avatarUrl` computed from `AppShell` into a shared helper, use it in `AdminShell`, and add the same `@error` fallback.

If we skip it: The default shell for operators and admins always shows a broken avatar.

Verification: Confirmed. Frontend `public/` has no `storage`; backend `public/storage` does.

Responsible: frontend.

### A18 — LOW — Small frontend state and interaction defects

Files: `src/views/IssueCreateView.vue:170-172`, `src/views/LoanCheckoutView.vue:67-70`, `src/views/LoanCheckinView.vue:67-70`, `src/views/TicketDetailView.vue:217-219`, `src/components/NotificationCenter.vue:75,122,140,150`, `src/components/BorrowerDashboard.vue:285`, `src/layouts/AppShell.vue:233-236`, `src/layouts/AdminShell.vue:222-225`, `src/lib/auth.js:40-53`

What this is: Four independent small defects grouped because each has a one-line or local fix.

Problems and fixes:

1. Photo inputs never clear `event.target.value`. After removing a photo, selecting the same file again fires no `change` event. Add `event.target.value = ''` after reading files in all four handlers.
2. Only the shell's `NotificationCenter` has an `@unread` listener. Marking all notifications read from `BorrowerDashboard` leaves the navbar badge stale until reload. Refresh the unread count on route change or move it to a shared reactive module.
3. `bootstrap()` calls `reset()` for every `/me` failure, including a transient network outage, then sets `auth.ready = true` so it never retries. On non-401 failures, leave `auth.ready = false` and retry on the next navigation.
4. `ReportsView` revokes the CSV object URL immediately after `link.click()`. Some browsers cancel the download. Defer revocation with `setTimeout(..., 0)`.

Impact: Minor but visible: required photos cannot be re-picked, counters lie, a brief outage logs the user out, and exports may fail in some browsers.

Fix: Apply the four local changes above. None needs a new dependency.

If we skip it: Users work around the behavior, but each workaround erodes trust in the UI.

Verification: Items 1–3 confirmed by code inspection. Item 4 confirmed as a code path; needs browser verification.

Responsible: frontend.

## 5. Backend Audit Findings

### A02 — HIGH — Last active admin can be demoted or deactivated

Files: `backend/app/Http/Controllers/Api/MembershipController.php:121-162`, `backend/app/Http/Controllers/Api/MembershipController.php:177-186`

What this is: `destroy()` checks that at least one active admin remains. `update()` has no equivalent check.

Problem: The only active admin in an organization sends `PATCH /api/memberships/{self}` with `{"role":"borrower"}` or `{"status":"inactive"}`. Validation and policy pass. The organization now has zero active admins.

Impact: Nobody in that tenant can manage members, policy, assets, reports, or audit events. There is no self-recovery path.

Fix: In `update()`, before saving, run the same `remainingAdmins` count as `destroy()` when an active admin's role or status changes away from active admin. Return 422 with the same message.

If we skip it: One mistaken PATCH permanently locks an organization out of administration.

Verification: Confirmed by source and by `tests/Feature/Authorization/MembershipAuthorizationTest.php:234-243`, which covers delete only. Reported independently by backend and QA.

Responsible: backend.

### A03 — HIGH — `awaiting_parts` is a permanent ticket dead end

Files: `backend/app/Models/MaintenanceTicket.php:79`, `backend/routes/api.php:132`, `src/views/TicketDetailView.vue:63-69`

What this is: The transition map allows `awaiting_parts` to go only to `cancelled`. There is no resume route, and the UI offers only cancel in that state.

Problem: A technician moves a ticket `in_progress` → `await-parts`. The part arrives. There is no way to return the ticket to `in_progress` or move it to `awaiting_verification`.

Impact: The ticket is stuck. The asset stays `under_maintenance` and cannot be borrowed. Operator dashboard counts stay inflated. Staff cancel and recreate the ticket, losing history.

Fix: Add `STATUS_IN_PROGRESS` and `STATUS_AWAITING_VERIFICATION` to `TRANSITIONS[self::STATUS_AWAITING_PARTS]`. Add one `resume` service method and route, reusing `start()` logic. Expose the matching buttons in `TicketDetailView`.

If we skip it: Parts waiting becomes a one-way trip to cancellation.

Verification: Confirmed by model, route list, and UI conditions. No test covers `awaiting_parts`. Reported independently by backend and QA.

Responsible: backend with frontend follow-up.

### A04 — HIGH — Retired assets can be revived by ordinary workflows

Files: `backend/app/Http/Controllers/Api/AssetController.php:162-192`, `backend/app/Services/Lending/OperationsService.php:141`, `backend/app/Services/Lending/OperationsService.php:174-197`, `backend/app/Services/Maintenance/MaintenanceService.php:269-279`, `backend/app/Services/Maintenance/MaintenanceService.php:340-344`, `backend/app/Services/Maintenance/IssueService.php:241-254`

What this is: Retire sets `lifecycle_status = retired` but does not block active loans or blocking tickets. Checkin sets `awaiting_inspection` unconditionally. Inspection and maintenance verification set `active` or `awaiting_inspection` unconditionally.

Problem: An admin retires a checked-out asset. The borrower returns it, so checkin writes `awaiting_inspection`. An operator inspects it as `good`, so `inspect()` writes `active`. The retired asset reappears in the borrower catalog and can be borrowed again. Maintenance verification and ticket cancellation provide the same revival path. `IssueService` already treats `retired` as the highest rank, so the codebase itself acknowledges the rule.

Impact: Asset lifecycle integrity is lost. Retired equipment can be issued again, including equipment retired for safety or disposal reasons.

Fix: Add an `if ($asset->isRetired())` guard to every lifecycle writer. Make `retire()` fail while a blocking loan or ticket exists. Keep the guards inside the existing transactions.

If we skip it: "Retired" is a label, not a state. Auditors and borrowers see contradictory asset status.

Verification: Confirmed by source. Existing retire tests use idle assets only.

Responsible: backend.

### A10 — MEDIUM — Policy flags are editable but never enforced

Files: `backend/app/Models/OrganizationPolicy.php:54-56`, `backend/app/Models/OrganizationPolicy.php:89-91`, `backend/app/Http/Controllers/Api/OrganizationPolicyController.php:51-53`, `backend/app/Http/Resources/OrganizationPolicyResource.php:33-38`

What this is: `require_approval`, `require_pre_checkout_inspection`, `require_post_return_inspection`, and `maintenance_notice_days` are stored, validated, and returned, but no service reads them.

Problem: An admin sets `require_approval = false`. New loans still enter `requested` and still need a manual approval. An admin sets `require_post_return_inspection = false`; checkin still forces `awaiting_inspection`.

Impact: The policy screen is a set of no-op toggles. Users believe rules changed when behavior did not.

Fix: Either enforce the flags in `LoanService` and `OperationsService`, or delete them from validation, model defaults, and the resource. The smallest honest change is deletion until each rule is implemented.

If we skip it: Configuration drifts from behavior, and future maintainers assume the flags mean something.

Verification: Confirmed by tree-wide grep. `OrganizationPolicyTest` checks exposure and authorization only.

Responsible: backend.

### A11 — MEDIUM — Denied cross-tenant access is audited without an organization

Files: `backend/app/Http/Middleware/ResolveCurrentOrganization.php:35-39`, `backend/bootstrap/app.php:41-57`, `backend/app/Services/Audit/AuditRecorder.php:59-70`, `backend/app/Http/Controllers/Api/AuditEventController.php:31-32`

What this is: `ResolveCurrentOrganization` clears `OrganizationContext` in a `finally` block. Laravel renders exceptions after middleware unwinds, so the 403/404 handler in `bootstrap/app.php` calls `AuditRecorder::accessDenied()` after the context is empty.

Problem: An org A borrower requests a foreign loan ID. The denial audit row is written, but `organization_id` is null because `organizationFor()` falls back to the now-empty context. `AuditEventController` filters by the current org id, so the admin never sees the row.

Impact: Cross-tenant probing is recorded where nobody can read it. The stated audit guarantee is not met.

Fix: Keep a `lastOrganization()` value in `OrganizationContext`, set it in `set()`, and use it as the fallback in `AuditRecorder::organizationFor()` after `clear()`.

If we skip it: The most security-relevant audit events are invisible in the UI.

Verification: Confirmed by middleware and exception-flow reading. `AuditEventTest` has no HTTP 403/404 case.

Responsible: backend.

### A12 — MEDIUM — Organization timezone is stored but ignored

Files: `backend/config/app.php:68`, `backend/app/Http/Controllers/Api/OperatorDashboardController.php:37-38`, `backend/app/Http/Controllers/Api/BorrowerDashboardController.php:39,97-101,253`, `backend/app/Models/Organization.php:29`, `backend/database/migrations/2026_10_12_000001_create_organizations_table.php:20`

What this is: Each organization has a `timezone` column, default `Asia/Jakarta`, but the app timezone is `UTC`. Dashboard "today", "due soon", and calendar boundaries use server UTC.

Problem: An org uses `Asia/Jakarta`. A loan due at 2026-12-03 01:00 local is 2026-12-02 18:00 UTC. The operator dashboard shows it on December 2 and the borrower calendar shifts dates by one day.

Impact: Day-based queues and calendars disagree with the users' local day. This is distinct from A09, which concerns parsing user input.

Fix: Use `Carbon::now($organization->timezone)` for day boundaries. Put the helper in `OrganizationContext` so both dashboards use the same clock. Keep stored timestamps in UTC.

If we skip it: Due-today lists and calendars are wrong for every non-UTC organization.

Verification: Confirmed by config and source reading. No timezone test exists.

Responsible: backend.

### A13 — MEDIUM — Report period filters are inconsistent

Files: `backend/app/Services/Analytics/AnalyticsService.php:211-236`, `backend/app/Services/Analytics/AnalyticsService.php:128-145`

What this is: `loanReport()` applies `$from`/`$to` to status counts but not to the overdue count. `utilization()` filters by `loans.created_at`, not by the booked period.

Problem: `GET /api/reports/loans?from=2026-01-01&to=2026-01-31` returns January status counts plus an overdue count from all years. A utilization report for December 20 omits a loan created December 1 for December 20, and counts it in the December 1 report instead. CSV export repeats both errors.

Impact: Management reports give wrong numbers for any period other than "all time".

Fix: Clone the period-filtered loan query for the overdue count. Filter utilization by `starts_at`/`ends_at` overlapping the requested period and report `max(loans.starts_at)` as the last borrowed date.

If we skip it: Decisions are made on reports whose totals cannot be reconciled with the underlying loans.

Verification: Confirmed by source. `ReportTest::test_utilization_respects_period` currently asserts the `created_at` behavior and must be updated with the fix.

Responsible: backend.

### A14 — MEDIUM — Issue can be linked to an unrelated loan

Files: `backend/app/Http/Requests/Api/StoreIssueRequest.php:37-41`, `backend/app/Services/Maintenance/IssueService.php:68-77`, `backend/app/Http/Resources/IssueResource.php:23`

What this is: `loan_id` is validated only as an existing loan in the same organization. There is no check that the loan contains `asset_id`.

Problem: A borrower reports damage on asset A but posts the `loan_id` of an unrelated loan B in the same organization. Validation passes. The issue and its UI link point to loan B.

Impact: Damage is attributed to the wrong loan and borrower. Reports and joins mislead maintenance staff.

Fix: Add an `after()` validator that requires `LoanItem::where('loan_id', $loanId)->where('asset_id', $assetId)->exists()`.

If we skip it: Issue history cannot be trusted as evidence of which handover caused damage.

Verification: Confirmed by source. No test covers a mismatched loan/asset pair.

Responsible: backend.

### A19 — LOW — Duplicated shell and attachment code

Files: `backend/app/Http/Controllers/Api/AssetController.php:241-270`, `backend/app/Services/Attachments/AttachmentStore.php:18-33`, `src/layouts/AppShell.vue`, `src/layouts/AdminShell.vue`

What this is: `AssetController::storePhotos()` duplicates the disk, path, and MIME logic in `AttachmentStore`. `AppShell.vue` and `AdminShell.vue` duplicate roughly 500 lines of drawer, notification, organization switch, theme, and focus-trap logic.

Problem: The two photo paths can drift. The shells have already drifted: `AdminShell` lacks the avatar fallback that `AppShell` has, which caused A17.

Impact: One fix must be made twice. Future changes risk fixing only one shell or one upload path.

Fix: Call `AttachmentStore::storePhotos()` from `AssetController` and delete the private copy. Extract shared shell behavior into one composable while keeping the two templates. This is a cleanup, not a behavior change.

If we skip it: Divergence continues; A17 is the first observed instance.

Verification: Confirmed by direct comparison.

Responsible: backend and frontend.

## 6. Cross-Layer Integration Findings

### A01 — CRITICAL — Checkout does not flip reservation status; cleanup deletes the block

Files: `backend/app/Services/Lending/LoanService.php:127-135`, `backend/app/Services/Lending/LoanService.php:222-229`, `backend/app/Services/Lending/OperationsService.php:67-111`, `backend/app/Services/Lending/AvailabilityService.php:89-95`, `backend/app/Services/Lending/AvailabilityService.php:112-118`, `backend/app/Models/Loan.php:32,47-50,58-72`, `backend/app/Http/Controllers/Api/LoanController.php:60-68`

What this is: Approvals create `loan_reservations` with status `approved`. Checkout changes the loan to `checked_out` but never changes the reservation. `releaseExpiredReservations()` deletes `approved` reservations whose loan was approved before the pickup-window cutoff, regardless of the loan's current status. Availability treats `approved` reservations as blocking only when `approved_at` is newer than that cutoff.

Concrete case: A loan is approved, then checked out for a three-day period. Default `pickup_window_hours` is 48. Forty-nine hours after approval, a second borrower requests the same asset. The cleanup deletes the first loan's reservation. `blockedAssets()` sees no `checked_out` row because the status was never updated. The second request is approved and a new reservation is inserted. One physical asset is now promised to two borrowers. The gist exclusion constraint cannot help because the conflicting row was deleted first.

Second consequence: The same cleanup never writes `Loan::STATUS_EXPIRED`. An approved loan that was never collected stays `approved`. Its reservation is gone, but `BLOCKING_STATUSES` still counts it toward the borrower's quota, the duplicate-booking rule still rejects the same asset, and the admin dashboard still counts it as approved. `STATUS_EXPIRED` exists in the model but no code writes it.

Impact: Double-booking, stale quota, and wrong dashboard counts. This is the only finding that can directly create conflicting commitments to two users.

Fix: In `OperationsService::checkout()`, inside the existing transaction, update all reservations for the loan to `Loan::STATUS_CHECKED_OUT`; in `checkin()`, delete them. In `LoanService::releaseExpiredReservations()`, also set matching loans to `STATUS_EXPIRED` and write an audit event in the same transaction. Add `STATUS_EXPIRED` to the history filter in `LoanController.php:61-65`. Add one test: a checked-out loan past the pickup window still blocks availability.

If we skip it: The database guarantee that the README advertises does not hold for checked-out assets after 48 hours.

Verification: Confirmed by source. `LoanAvailabilityTest::expired_approved_loan_releases_the_period` checks reservations only; `LoanStateMachineTest` asserts derived expiry only. No test asserts reservation status after checkout. Reported independently by backend and QA.

Responsible: backend with frontend impact.

### A05 — HIGH — Every CSV export is rejected with 422

Files: `src/views/ReportsView.vue:111`, `src/views/ReportsView.vue:107-125`, `backend/app/Http/Requests/Api/ReportFilterRequest.php:29`, `backend/app/Http/Requests/Api/ExportReportRequest.php:13-17`, `backend/app/Services/Analytics/AnalyticsService.php:91`

What this is: The export helper builds the query with `periodParams({ report, limit: 500 })`. `ExportReportRequest` inherits `limit|max:100`.

Problem: Clicking any export button sends `/api/reports/export?report=utilization&limit=500`. FormRequest validation fails before the controller runs. The response is 422, so `apiBlob()` throws and no file is downloaded. The backend ignores the submitted limit anyway and uses `AnalyticsService::EXPORT_LIMIT`.

Impact: All three CSV exports in the reports page are broken. The feature appears to do nothing.

Fix: Delete `limit: 500` from `ReportsView.vue:111`. Optionally defer `URL.revokeObjectURL(url)` with `setTimeout(..., 0)` in the same block to avoid cancelling downloads in some browsers.

If we skip it: A shipped admin feature is unusable.

Verification: Confirmed by static source reading. Tests call export without `limit`, so they do not catch it. No browser download was executed.

Responsible: frontend with backend contract confirmed.

### A08 — HIGH — Checkout writes side effects before checking loan status

Files: `backend/app/Services/Lending/OperationsService.php:41-69`, `backend/app/Services/Lending/OperationsService.php:222-242`, `backend/app/Policies/LoanPolicy.php:57-60`

What this is: `checkout()` scans for unserviceable or poor items and calls `sendToMaintenance()` before opening the transaction and before `assertTransition()`. `LoanPolicy::checkout()` checks organization and role, not loan status. `sendToMaintenance()` commits its own transaction per item.

Problems: Two concrete cases share this root cause.

1. A rejected or cancelled loan is POSTed to `/checkout` with `condition = unserviceable`. `assertItemsMatchLoan()` passes, the condition record and maintenance side effects are committed, and only then does the 422 for the illegal transition occur. The asset is stranded in maintenance and the audit journal is polluted. Repeating the call adds more records.
2. An approved loan has two unserviceable items. The first `sendToMaintenance()` commits. The second fails because of a lock or database error. The caller sees "checkout cancelled" but only one asset was changed. There is no compensation.

Impact: Silent partial writes on a state-changing operation. Useful assets are removed from circulation by a request that was ultimately rejected.

Fix: Move the blocked-item loop inside the checkout transaction, after `lockForUpdate()` and `assertTransition($locked, STATUS_CHECKED_OUT)`. Collect all blocked items and write them in the same transaction, then throw the validation error after the transaction boundary. Alternatively add a status guard in `LoanPolicy::checkout()` as defense in depth.

If we skip it: Operators see maintenance tickets that nobody intentionally created, with no clean undo.

Verification: Confirmed by source. The existing unserviceable test uses one item and a valid loan status. Reported independently by backend and QA.

Responsible: backend.

### A09 — HIGH — Naive `datetime-local` values are stored as UTC

Files: `src/views/LoanCreateView.vue:261-265`, `src/views/AssetDetailView.vue:128-131`, `src/lib/format.js:29-31`, `backend/config/app.php:68`, `backend/app/Http/Requests/Api/StoreLoanRequest.php:24-25`, `backend/app/Http/Controllers/Api/AvailabilityController.php:29-30`, `backend/app/Services/Lending/AvailabilityService.php:134-149`

What this is: Browser `datetime-local` inputs produce strings such as `2026-12-03T08:00` with no offset. The frontend sends them unchanged. Laravel parses them in the app timezone, which is `UTC`. Responses are ISO strings rendered in the browser's local timezone.

Problem: A user in WIB (UTC+7) picks 08:00 local. The server stores 08:00 UTC, which is 15:00 WIB. The UI shows 15:00. Minimum-notice and conflict checks also use server UTC `now()`, so availability preview and the saved loan can disagree with what the user selected.

Impact: Off-by-seven-hour loan windows, false conflicts, and acceptance of requests the user did not intend.

Fix: Convert on submit with `new Date(startsAt.value).toISOString()` and the same for `endsAt` in both `LoanCreateView.vue` and the availability check in `AssetDetailView.vue`. Keep the server in UTC. This complements A12, which fixes day boundaries for dashboards.

If we skip it: Every non-UTC user sees times shifted by their offset while believing the form is local.

Verification: Confirmed by static source reading. No frontend tests exist.

Responsible: frontend with backend contract confirmed.

## 7. Security Findings

No new security finding was invented in this section. The security-relevant defects already recorded above are:

| ID | Security category | Why it matters |
| --- | --- | --- |
| A01 | Integrity / double commitment | Lost reservation block lets two borrowers hold the same asset. |
| A02 | Broken access control / privilege lockout | Last admin can remove all administrators from a tenant. |
| A04 | Integrity | Retired assets can re-enter circulation. |
| A07 | Tenant isolation / client state | Switching organization leaves another tenant's data on screen. |
| A11 | Audit visibility | Denied cross-tenant access is logged with null organization and hidden from admins. |
| A14 | Data integrity | Issue can be linked to an unrelated loan in the same tenant. |

Tenant isolation itself looks sound. Model global scopes, `visibleTo()` queries, and the fail-closed `OrganizationContext` were reviewed and no confirmed cross-tenant data leak was found. CSRF priming and the single 419 retry are implemented correctly. The README's known security gaps remain accurate where they concern deployment configuration (`SESSION_SECURE_COOKIE`, `APP_DEBUG`, no password reset), but those are configuration choices, not application-code defects, and were not counted as findings.

## 8. Hidden Bugs and Business Logic Findings

The hidden bugs are the defects that ordinary manual testing is least likely to reveal. A01 is timing-dependent: it appears only after `pickup_window_hours` elapses. A03 is a state dead end reachable only through a two-step workflow. A04 needs a retire → return → inspect sequence. A08 needs a non-default item condition or a failure on the second blocked item. A11 needs an exception path. A13 needs a non-default report period. A16 needs two fast clicks. These are grouped here so they are not lost among the more visible UI defects.

## 9. Testing and Verification Results

| Check | Result |
| --- | --- |
| Three specialist audits | Completed: frontend (`ses_dc91d81f4ffe2YjViUuCzwDn29`), backend (`ses_dc91d6947ffe3v6rIEp1yO7Wsf`), QA (`ses_dc91d520affekyv5YvjYad3bry`). All reports reviewed. |
| Duplicate reconciliation | 27 raw specialist findings merged into 20 unique findings. A02, A03, A06, A07, A13, and A19 had duplicate reports; duplicates were discarded, not double-counted. |
| `php artisan route:list --except-vendor` | Succeeded. All frontend API paths extracted from `src/` have matching backend routes. No missing endpoint found. |
| Frontend API contract check | Endpoints match. Payload mismatches found in A05 and A09; response-shape mismatch found in A17. |
| `npx vue-tsc --noEmit -p tsconfig.json` | Exit 0. Note that `checkJs` is false, so plain JS logic is not type-checked. |
| PHPUnit suite | Not re-run. `phpunit.xml` uses `RefreshDatabase` against `lendora_v2_test`, which already contains 25 tables and data. Running it would migrate and wipe that database, which the audit rules forbid. |
| `.phpunit.result.cache` | Last recorded run has `"defects": []`. This is stale metadata, not proof of the current suite state. |
| README test claims | The README describes red unit-test files that no longer exist; `backend/tests/Unit` now has 3 files. Those claims were not carried into this report. |
| Frontend tests | None. No test runner, spec files, ESLint config, or CI workflow exists. |
| Coverage | No report configured in `phpunit.xml`; no coverage figure can be quoted. |
| Build and browser run | Not executed. No `dist/` regeneration and no live browser reproduction. |
| Database | Read-only `db:show` only. No migrate, seed, reset, or data modification. |

Verification status by finding: A01–A19 are code-confirmed by source re-reading. A18 item 4 is code-confirmed but needs browser verification. No speculative finding is presented as confirmed.

## 10. Severity Summary

| ID | Severity | Category | Location | Status |
| --- | --- | --- | --- | --- |
| A01 | CRITICAL | Business logic / double booking | `backend/app/Services/Lending/LoanService.php:222-229`, `OperationsService.php:67-111` | Confirmed |
| A02 | HIGH | Authorization | `backend/app/Http/Controllers/Api/MembershipController.php:121-162` | Confirmed |
| A03 | HIGH | State machine | `backend/app/Models/MaintenanceTicket.php:79`, `backend/routes/api.php:132` | Confirmed |
| A04 | HIGH | Business logic / lifecycle | `backend/app/Http/Controllers/Api/AssetController.php:162-192`, `OperationsService.php:141` | Confirmed |
| A05 | HIGH | API contract / shipped feature | `src/views/ReportsView.vue:111`, `backend/app/Http/Requests/Api/ReportFilterRequest.php:29` | Confirmed |
| A06 | HIGH | Session / client state | `src/lib/http.js:33-68`, `src/router/index.js:200-225` | Confirmed |
| A07 | HIGH | Tenant state / client state | `src/lib/auth.js:165-171`, `src/layouts/AdminShell.vue:47-49` | Confirmed |
| A08 | HIGH | Transaction / partial writes | `backend/app/Services/Lending/OperationsService.php:41-69` | Confirmed |
| A09 | HIGH | Timezone / API contract | `src/views/LoanCreateView.vue:261-265`, `backend/config/app.php:68` | Confirmed |
| A10 | MEDIUM | Configuration not enforced | `backend/app/Models/OrganizationPolicy.php:54-56` | Confirmed |
| A11 | MEDIUM | Audit / security visibility | `backend/app/Http/Middleware/ResolveCurrentOrganization.php:35-39`, `bootstrap/app.php:41-57` | Confirmed |
| A12 | MEDIUM | Timezone / dashboards | `backend/config/app.php:68`, `OperatorDashboardController.php:37-38` | Confirmed |
| A13 | MEDIUM | Reporting calculation | `backend/app/Services/Analytics/AnalyticsService.php:211-236,128-145` | Confirmed |
| A14 | MEDIUM | Validation / data integrity | `backend/app/Http/Requests/Api/StoreIssueRequest.php:37-41` | Confirmed |
| A15 | MEDIUM | Client state | `src/views/landing/LandingView.vue:16-33`, `src/lib/theme.js:8-15` | Confirmed |
| A16 | MEDIUM | Async race | `src/components/BorrowerCalendar.vue:112-130` | Confirmed |
| A17 | MEDIUM | API contract / UI | `src/layouts/AdminShell.vue:429-435`, `backend/app/Http/Resources/UserResource.php:34-35` | Confirmed |
| A18 | LOW | UI / client state | Four photo handlers, notification badge, `src/lib/auth.js:40-53`, `ReportsView.vue:107-125` | Confirmed; item 4 needs browser check |
| A19 | LOW | Duplication / maintainability | `backend/app/Http/Controllers/Api/AssetController.php:241-270`, `src/layouts/{AppShell,AdminShell}.vue` | Confirmed |
| A20 | INFO | Documentation drift | `README.md:287-296,1277-1435` and API sections | Confirmed |

Counts: CRITICAL 1, HIGH 8, MEDIUM 8, LOW 2, INFO 1. Total 20.

## 11. Recommended Remediation Priorities

1. **A01 first.** Make checkout flip reservation status and make expiry write `STATUS_EXPIRED`. Add the availability regression test before touching anything else. Everything else can wait a day; this cannot.
2. **A02, A03, A04 next.** These are small, local fixes that prevent tenant lockout and asset state corruption. Add one test for each.
3. **A05 and A08.** Remove the invalid `limit` parameter and move checkout side effects behind the status check and inside the transaction. Both are one-file changes with immediate user impact.
4. **A06, A07, A09.** Fix session expiry, organization switching, and timezone conversion as one frontend reliability pass. These explain most "the app is broken" reports.
5. **A10–A14.** Decide whether policy flags are enforced or removed; restore org-scoped audit rows; use org timezones; fix report periods; validate the loan/asset link.
6. **A15–A18.** Theme, calendar race, avatar, and small interaction fixes. Batch them into one frontend polish change.
7. **A19 and A20.** Delete duplicated code and rewrite the stale README sections. Do this after behavior fixes so the documentation describes the final state.

Do not add a framework, a state-management library, or a new dependency for any of these fixes. Each has a local solution in the existing structure.

## 12. Overall Application Health Assessment

The architecture is reasonable. Session auth, tenant scoping, policy resolution, database constraints, and the append-only audit journal show deliberate design. The API surface matches the frontend routes, and ordinary tenant isolation is not the problem.

Health is poor at the state-transition layer. Several rules are declared but never written, several side effects happen before validation, and several client states are never refreshed. The most dangerous result is A01: the database constraint that is supposed to prevent double-booking is bypassed by deleting the conflicting row before the new one is inserted.

After A01–A09 are fixed and covered by tests, this becomes a sound internal tool. Until then, the application should not be trusted for concurrent lending operations or for administrative reporting without manual reconciliation.

Not checked: CSS and visual styling, `dist/` output, bundled vendor internals, all factories and seeders, every test body, scheduled reminder behavior under a real queue worker, and any live browser or production deployment behavior. No runtime environment was started, so no claim is made about how the UI renders or how the export downloads behave in a specific browser.

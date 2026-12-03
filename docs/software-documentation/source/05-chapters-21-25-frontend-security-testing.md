# Chapter 21. Frontend Implementation

## 21.1 Vue Application Initialization

File: `src/main.js`

```javascript
import '@fontsource-variable/inter'
import '@fontsource-variable/space-grotesk'
import './styles/tokens.css'
import './styles/base.css'

import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import { initTheme } from './lib/theme'
import { auth, resetAuth } from './lib/auth'

initTheme()

let handlingUnauthorized = false

window.addEventListener('ln:unauthorized', () => {
  if (handlingUnauthorized || !auth.user) {
    return
  }
  handlingUnauthorized = true
  resetAuth()
  const current = router.currentRoute.value
  const redirect = current.name !== 'login' ? current.fullPath : null
  router.replace({ name: 'login', query: redirect ? { redirect } : {} }).finally(() => {
    handlingUnauthorized = false
  })
})

const app = createApp(App)
app.use(router)
app.mount('#app')
```

File: `src/App.vue`

```vue
<script setup>
import { RouterView } from 'vue-router'
</script>

<template>
  <RouterView />
</template>
```

**Key points**:
- `initTheme()` menginisialisasi tema (light/dark) dari `lib/theme.js`.
- Event listener `ln:unauthorized` menangani session kedaluwarsa (401), reset auth, dan redirect ke login.
- `App.vue` hanya merender `RouterView` dari vue-router.

## 21.2 Component Architecture

Frontend tidak menggunakan state management library (no Pinia/Vuex). State disimpan sebagai modul reaktif di `src/lib/auth.js`.

### 21.2.1 Component Hierarchy

```
App.vue (root)
└── RouterView
    ├── LandingView (public)
    ├── LoginView (public)
    ├── RegisterView (public)
    └── ShellHost (protected)
        ├── AppShell (borrower)
        │   └── RouterView (child routes)
        └── AdminShell (operator/admin)
            └── RouterView (child routes)
```

### 21.2.2 Views (24 files)

| View | File | Role Access |
|------|------|-------------|
| Landing | `views/landing/LandingView.vue` | Public |
| Login | `views/LoginView.vue` | Public |
| Register | `views/RegisterView.vue` | Public |
| Home | `views/HomeView.vue` | All authenticated |
| Catalog | `views/CatalogView.vue` | All authenticated |
| Assets | `views/AssetsView.vue` | Operator, Admin |
| Asset Detail | `views/AssetDetailView.vue` | All authenticated |
| Loan Create | `views/LoanCreateView.vue` | All authenticated |
| Loans | `views/LoansView.vue` | All authenticated |
| Loan Detail | `views/LoanDetailView.vue` | All authenticated |
| Loan Checkout | `views/LoanCheckoutView.vue` | Operator, Admin |
| Loan Checkin | `views/LoanCheckinView.vue` | Operator, Admin |
| Issue Create | `views/IssueCreateView.vue` | All authenticated |
| Issues | `views/IssuesView.vue` | All authenticated |
| Issue Detail | `views/IssueDetailView.vue` | All authenticated |
| Maintenance | `views/MaintenanceView.vue` | Operator, Admin |
| Ticket Create | `views/TicketCreateView.vue` | Operator, Admin |
| Ticket Detail | `views/TicketDetailView.vue` | Operator, Admin |
| Operations | `views/OperationsView.vue` | Operator, Admin |
| Reports | `views/ReportsView.vue` | Admin |
| Members | `views/MembersView.vue` | Admin |
| Policy | `views/PolicyView.vue` | Admin |
| Profile | `views/ProfileView.vue` | All authenticated |
| Audit | `views/AuditView.vue` | Admin |

## 21.3 Vue Router

File: `src/router/index.js`

```javascript
import { createRouter, createWebHistory } from 'vue-router'
import { auth, bootstrap } from '../lib/auth'

const routes = [
  // Public
  { path: '/', name: 'landing', component: () => import('../views/landing/LandingView.vue'), meta: { public: true } },
  { path: '/login', name: 'login', component: () => import('../views/LoginView.vue'), meta: { public: true } },
  { path: '/register', name: 'register', component: () => import('../views/RegisterView.vue'), meta: { public: true } },

  // Protected — ShellHost at /app
  {
    path: '/app',
    component: () => import('../layouts/ShellHost.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'home', component: () => import('../views/HomeView.vue') },
      { path: 'catalog', name: 'catalog', component: () => import('../views/CatalogView.vue') },
      { path: 'assets', name: 'assets', component: () => import('../views/AssetsView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'assets/:id(\\d+)', name: 'asset-detail', component: () => import('../views/AssetDetailView.vue') },
      { path: 'loan', name: 'loan-create', component: () => import('../views/LoanCreateView.vue') },
      { path: 'loans', name: 'loans', component: () => import('../views/LoansView.vue') },
      { path: 'loans/:id(\\d+)', name: 'loan-detail', component: () => import('../views/LoanDetailView.vue') },
      { path: 'operations', name: 'operations', component: () => import('../views/OperationsView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'loans/:id(\\d+)/checkout', name: 'loan-checkout', component: () => import('../views/LoanCheckoutView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'loans/:id(\\d+)/checkin', name: 'loan-checkin', component: () => import('../views/LoanCheckinView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'issue', name: 'issue-create', component: () => import('../views/IssueCreateView.vue') },
      { path: 'issues', name: 'issues', component: () => import('../views/IssuesView.vue') },
      { path: 'issues/:id(\\d+)', name: 'issue-detail', component: () => import('../views/IssueDetailView.vue') },
      { path: 'maintenance/new', name: 'ticket-create', component: () => import('../views/TicketCreateView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'maintenance', name: 'maintenance', component: () => import('../views/MaintenanceView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'maintenance/:id(\\d+)', name: 'ticket-detail', component: () => import('../views/TicketDetailView.vue'), meta: { roles: ['operator', 'admin'] } },
      { path: 'reports', name: 'reports', component: () => import('../views/ReportsView.vue'), meta: { roles: ['admin'] } },
      { path: 'members', name: 'members', component: () => import('../views/MembersView.vue'), meta: { roles: ['admin'] } },
      { path: 'policy', name: 'policy', component: () => import('../views/PolicyView.vue'), meta: { roles: ['admin'] } },
      { path: 'profile', name: 'profile', component: () => import('../views/ProfileView.vue') },
      { path: 'audit', name: 'audit', component: () => import('../views/AuditView.vue'), meta: { roles: ['admin'] } },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  if (!auth.ready) {
    await bootstrap()
  }
  if (to.meta.public) {
    if (auth.user && (to.name === 'login' || to.name === 'register')) {
      return { name: 'home' }
    }
    return true
  }
  if (!auth.user) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.roles && !to.meta.roles.includes(auth.role)) {
    return { name: 'home' }
  }
  return true
})
```

**Key points**:
- Guard `beforeEach` melakukan bootstrap auth (`/api/me`) jika belum siap.
- Rute publik (landing, login, register) dapat diakses tanpa auth.
- Rute protected memerlukan auth; jika belum login, redirect ke `/login` dengan `redirect` query.
- `meta.roles` membatasi akses per role; jika tidak cocok, redirect ke home.

## 21.4 State Management

File: `src/lib/auth.js`

State disimpan sebagai modul reaktif Vue (`reactive`):

```javascript
export const auth = reactive({
  ready: false,
  user: null,
  role: null,
  organizations: [],
  activeOrganizationId: null,
})
```

**Fungsi utama**:
- `bootstrap()` — memuat `/api/me` sekali, hanya berjalan saat belum siap.
- `login(credentials)` — login dengan rate limiting klien (5 percobaan, blokir 15 menit).
- `register(form)` — pendaftaran via `POST /api/register`.
- `logout()` — logout via `POST /api/logout`, reset state.
- `refreshMe()` — muat ulang data user.
- `switchOrganization(organizationId)` — beralih organisasi aktif via `POST /organization/switch`.

**Rate limiting klien**:
- `MAX_ATTEMPTS: 5`, `BLOCK_TIME_MS: 15 * 60 * 1000` (15 menit).
- Jika mencapai batas, login diblokir hingga waktu blockUntil.

## 21.5 API Client

File: `src/lib/http.js`

```javascript
const API_BASE = '/api'

export class ApiError extends Error {
  constructor(status, data = null) {
    const message = data?.message ?? 'Terjadi kesalahan pada server.'
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.data = data
    this.errors = data?.errors ?? null
  }
}

async function request(path, { method = 'GET', body, headers = {}, retried = false } = {}) {
  let token = readXSRFToken()
  const isFormData = body instanceof FormData

  if (method !== 'GET' && token === null) {
    await primeCsrf()
    token = readXSRFToken()
  }

  const response = await fetch(`${API_BASE}${path}`, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
      ...(token ? { 'X-XSRF-TOKEN': token } : {}),
      ...headers,
    },
    body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
  })

  if (response.status === 419 && method !== 'GET' && !retried) {
    await primeCsrf()
    return request(path, { method, body, headers, retried: true })
  }

  if (response.status === 401) {
    notifyUnauthorized()
  }

  const text = await response.text()
  const data = text ? JSON.parse(text) : null

  if (!response.ok) {
    throw new ApiError(response.status, data)
  }

  return data
}

export function apiGet(path, headers) { return request(path, { headers }) }
export function apiPost(path, body, headers) { return request(path, { method: 'POST', body, headers }) }
export function apiPatch(path, body, headers) { return request(path, { method: 'PATCH', body, headers }) }
export function apiDelete(path, body, headers) { return request(path, { method: 'DELETE', body, headers }) }
export async function apiBlob(path) { /* ... return response.blob() */ }
```

**Key points**:
- Session-based auth (cookie), tidak ada token Bearer.
- CSRF: membaca `XSRF-TOKEN` cookie, mengirim sebagai header `X-XSRF-TOKEN`.
- 419 handling: me-prime ulang CSRF dan mencoba sekali lagi.
- 401 handling: memicu event `ln:unauthorized` untuk redirect ke login.
- `apiBlob()` untuk unduhan file (mis. ekspor CSV).

## 21.6 Layout System

### 21.6.1 ShellHost

File: `src/layouts/ShellHost.vue`

Memilih shell berdasarkan role pengguna:
- Borrower: `AppShell.vue` (navbar tanpa ikon).
- Operator/Admin: `AdminShell.vue` (sidebar dengan ikon).

### 21.6.2 AdminShell

File: `src/layouts/AdminShell.vue`

Sidebar navigasi untuk operator dan admin dengan:
- Sidebar `position: sticky` pada viewport ≥ 60rem (960px), organization switcher.
- Drawer di bawah 60rem (960px).
- Navigasi dari `lib/navigation.js` (`NAV_BY_ROLE`).

### 21.6.3 AppShell

File: `src/layouts/AppShell.vue`

Navbar untuk borrower dengan:
- Top bar, scroll progress.
- Mobile bottom navigation.

## 21.7 Reusable Components

| Component | File | Fungsi |
|-----------|------|--------|
| PageHead | `components/ui/PageHead.vue` | Kepala halaman dengan index, label, title, lede, dan slot actions |
| StatGrid | `components/ui/StatGrid.vue` | Grid statistik dengan angka menghitung otomatis |
| StatusBadge | `components/StatusBadge.vue` | Badge status dengan warna + teks label |
| AssetCard | `components/AssetCard.vue` | Kartu aset dalam katalog |
| Pagination | `components/Pagination.vue` | Paginasi daftar |
| LoadingState | `components/LoadingState.vue` | State loading |
| EmptyState | `components/EmptyState.vue` | State kosong |
| ErrorState | `components/ErrorState.vue` | State error |
| BorrowerCalendar | `components/BorrowerCalendar.vue` | Kalender peminjaman (grid bulan, 42 sel) |
| BorrowerDashboard | `components/BorrowerDashboard.vue` | Dasbor peminjam |
| CategoryManager | `components/CategoryManager.vue` | Manajemen kategori |
| LocationManager | `components/LocationManager.vue` | Manajemen lokasi |
| NotificationCenter | `components/NotificationCenter.vue` | Pusat notifikasi |
| AssetForm | `components/AssetForm.vue` | Form create/edit aset (FormData + error mapping) |
| ConfirmDialog | `components/ui/ConfirmDialog.vue` | Dialog konfirmasi aksi destruktif |
| ToastHost | `components/ui/ToastHost.vue` | Host notifikasi toast |

### 21.7.1 Form Handling Pattern

Form create/edit aset memakai `AssetForm.vue`: state lokal `form`, `errors`, `sending`; payload dibangun sebagai `FormData` (termasuk `photos[]`), lalu dikirim lewat `apiPost`/`apiPatch`. Respons 422 dipetakan ke `errors.value = err.errors`; template menampilkan `fieldError('nama_field')` di bawah input dan banner error umum. Tombol submit di-disable saat `sending` untuk mencegah double-submit. Pola yang sama dipakai `LoginView`, `RegisterView`, dan form maintenance/issue.

### 21.7.2 Loading, Empty, and Error States

Setiap view data memakai tiga ref: `loading`, `error`, dan data. Saat request berjalan, `LoadingState` ditampilkan; kegagalan menampilkan `ErrorState` dengan tombol retry yang memanggil ulang loader; hasil kosong menampilkan `EmptyState`. Contoh: `AssetDetailView.vue` (load asset + condition records) dan `CatalogView.vue` (daftar aset + filter).

### 21.7.3 Landing Components

Landing page berada di `src/views/landing/`: `LandingView.vue`, `components/SiteNav.vue`, `CursorProximityField.vue`, `LiquidEntrance.vue`, `VintageCameraViewer.vue`, dan `utils/motion.ts`. Komponen ini hanya dipakai di halaman publik dan tidak berbagi state dengan shell aplikasi.

## 21.8 Design System

File: `src/styles/tokens.css` dan `src/styles/base.css`

**Design tokens** (dari `DESAIN-INTERNAL.md`):
- Monokrom dulu, warna hanya untuk status (`--ln-ok`, `--ln-warn`, `--ln-err`, `--ln-info`).
- Radius 0 sebagai default; pengecualian kecil ada pada avatar (`999px`) dan beberapa kontrol landing/login.
- Pemisahan utama memakai garis (`1px` `--ln-border`) dan rule tebal (`2px` `--ln-border-strong`); beberapa panel memakai `box-shadow` halus dan landing memakai gradient dekoratif.
- Konten tetap terlihat tanpa animasi.
- `prefers-reduced-motion` dihormati oleh `lib/motion.js`.

**Kelas siap pakai**:
- `.index-label` — label mono huruf besar.
- `.lede` — teks pembuka judul.
- `.panel`, `.panel--alt` — permukaan bergaris.
- `.rule-top` — rule tebal 2px di atas blok.
- `.link-sweep` — tautan dengan sapuan garis saat hover.
- `.marquee` + `.marquee__track` — pita berjalan.
- `.btn`, `.btn--primary`, `.btn--ghost` — hover inversion 120ms.
- `.num` — angka monospace tabular.

**Aksesibilitas**:
- Target sentuh minimal 44×44px menjadi target; beberapa tautan sidebar admin masih 40–42px (lihat Bab 27).
- `:focus-visible` global, tidak dihapus.
- Status tidak disampaikan lewat warna saja — selalu ada teks.
- Struktur heading: satu `h1` per view, lalu `h2`, `h3`.

## 21.9 Motion Library

File: `src/lib/motion.js`

```javascript
export function usePageMotion(page) {
  return {
    run: (cb) => { /* GSAP animation */ },
    reveal: (selector, opts) => { /* reveal once on viewport */ },
    scrubProgress: (fill, host) => { /* scroll-scrubbed progress */ },
    parallax: (selector, opts) => { /* parallax effect */ },
    countTo: (el, value) => { /* counting animation */ },
    refresh: () => { /* refresh after layout change */ },
    // cleanup berjalan internal lewat onBeforeUnmount; tidak ada revert() publik
  }
}
```

**Aturan**:
- Selalu `usePageMotion(page)` dengan `ref` di elemen root view.
- Panggil `reveal` setelah data dirender, bukan sebelum.
- Reveal sekali (`once`), tidak ada animasi berulang tanpa arti.
- Semua gerak memakai `transform` dan `opacity`, jangan menganimasikan layout.

---

# Chapter 22. Frontend and Backend Integration

## 22.1 HTTP Request Lifecycle

```mermaid
sequenceDiagram
    autonumber
    actor U as Pengguna
    participant V as Vue Frontend
    participant H as http.js (API Client)
    participant Vt as Vite Dev Server
    participant L as Laravel API
    participant M as Middleware
    participant S as Service
    participant DB as PostgreSQL

    U->>V: Aksi UI (mis. ajukan pinjam)
    V->>H: apiPost('/loans', body)
    H->>H: Baca XSRF-TOKEN dari cookie
    alt Token null
        H->>H: primeCsrf() GET /api/csrf-cookie
    end
    H->>Vt: HTTP POST /api/loans (cookie + X-XSRF-TOKEN)
    Vt->>L: Proxy /api/loans
    L->>M: web middleware (session, CSRF, auth)
    M->>M: ResolveCurrentOrganization (tenant context)
    M->>S: LoanService::create()
    S->>DB: INSERT loans, loan_items (transaksi)
    S->>S: AuditRecorder::record()
    S-->>L: Loan objek
    L-->>Vt: JSON respons (LoanResource)
    Vt-->>H: JSON respons
    H-->>V: Data loan
    V-->>U: Tampilkan konfirmasi
```

## 22.2 Request Headers

| Header | Nilai | Keterangan |
|--------|-------|------------|
| `Accept` | `application/json` | Selalu diminta JSON |
| `Content-Type` | `application/json` | Untuk JSON body (bukan FormData) |
| `X-XSRF-TOKEN` | Nilai cookie `XSRF-TOKEN` | CSRF protection |
| `Cookie` | Session + XSRF-TOKEN | Same-origin session |
| `X-Request-Id` | — | Frontend tidak mengirim; backend membuat/meneruskan `X-Request-Id` pada response |

## 22.3 Authentication Handling

1. Frontend menyimpan state auth di `auth.js` (reactive).
2. Saat bootstrap, memanggil `GET /api/me` untuk memuat user, organisasi, dan role.
3. Setiap request API mengirim session cookie secara otomatis (credentials: 'same-origin').
4. Jika response 401, event `ln:unauthorized` dipicu, auth di-reset, dan redirect ke login.
5. `switchOrganization()` mengubah `active_organization_id` via `POST /organization/switch`.

## 22.4 Request/Response Payload Example

### Create Loan Request

**Request** (`POST /api/loans`):
```json
{
  "starts_at": "2026-12-05T08:00:00Z",
  "ends_at": "2026-12-05T12:00:00Z",
  "purpose": "Pengambilan kamera untuk acara",
  "assets": [1, 2, 3]
}
```

**Response** (201):
```json
{
  "data": {
    "id": 42,
    "status": "requested",
    "starts_at": "2026-12-05T08:00:00Z",
    "ends_at": "2026-12-05T12:00:00Z",
    "borrower": { "id": 7, "name": "Nama Peminjam" },
    "items": [...]
  }
}
```

### Validation Error Response (422)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "assets.0": ["Aset ini sudah dipesan untuk periode itu."]
  }
}
```

## 22.5 Data Transformation

Backend menggunakan API Resources untuk transformasi model ke JSON:

| Resource | File | Model |
|----------|------|-------|
| LoanResource | `app/Http/Resources/LoanResource.php` | Loan |
| AssetResource | `app/Http/Resources/AssetResource.php` | Asset |
| IssueResource | `app/Http/Resources/IssueResource.php` | Issue |
| MaintenanceTicketResource | `app/Http/Resources/MaintenanceTicketResource.php` | MaintenanceTicket |
| MembershipResource | `app/Http/Resources/MembershipResource.php` | Membership |
| OrganizationResource | `app/Http/Resources/OrganizationResource.php` | Organization |
| UserResource | `app/Http/Resources/UserResource.php` | User |
| (and 9 more) | | |

**Key point**: `AssetResource` mem-filter field sensitif (`lifecycle_status`, `condition`, `serial_number`, `purchase_date`, `purchase_price`, `warranty_until`, `notes`) untuk borrower di lapisan resource, bukan di UI.

## 22.6 Error Handling

1. **Validation errors** (422): `ApiError` carries `errors` object with field-level messages.
2. **Auth errors** (401): Frontend redirect ke login via `ln:unauthorized` event.
3. **CSRF expired** (419): Frontend re-primes CSRF dan retry sekali.
4. **Forbidden/Not found** (403/404): Backend mencatat `access_denied` audit, mengembalikan pesan generik.
5. **Network/server errors**: Frontend `ApiError` dengan status dan message.

## 22.7 Real User Flow Example

**Alur nyata**: Peminjam mengajukan pinjam hingga data tersimpan di PostgreSQL.

1. Pengguna membuka `/app/loan` (LoanCreateView).
2. Pengguna memilih aset dan periode, mengklik "Ajukan Pinjam".
3. Frontend memanggil `apiPost('/loans', { starts_at, ends_at, purpose, assets })`.
4. `http.js` membaca `XSRF-TOKEN` cookie, menambahkan header `X-XSRF-TOKEN`.
5. Request dikirim ke `POST /api/loans` via Vite proxy ke Laravel.
6. Laravel `web` middleware memvalidasi session dan CSRF.
7. `ResolveCurrentOrganization` menetapkan tenant context.
8. `LoanController@store` memanggil `LoanService@create`.
9. `LoanService` mengevaluasi ketersediaan dalam transaksi.
10. `INSERT loans (status=requested)` dan `INSERT loan_items` dieksekusi.
11. `AuditRecorder::record('loan.requested')` mencatat audit event.
12. Transaksi commit; notifikasi `loan.requested` dikirim ke manajemen.
13. Respons JSON (`LoanResource`) dikembalikan ke frontend.
14. Frontend menampilkan konfirmasi dan mengarahkan ke route `loan-detail` (`/app/loans/{id}`).

---

# Chapter 23. Security Implementation

## 23.1 Input Validation

Semua input divalidasi melalui Laravel FormRequest di `backend/app/Http/Requests/Api/` (27 classes):

| Request | File | Digunakan untuk |
|---------|------|-----------------|
| RegisterRequest | `RegisterRequest.php` | Pendaftaran user |
| LoginRequest | `LoginRequest.php` | Login |
| StoreAssetRequest | `StoreAssetRequest.php` | Membuat aset |
| UpdateAssetRequest | `UpdateAssetRequest.php` | Mengedit aset |
| RetireAssetRequest | `RetireAssetRequest.php` | Cabut aset |
| StoreLoanRequest | `StoreLoanRequest.php` | Ajukan pinjam |
| RejectLoanRequest | `RejectLoanRequest.php` | Tolak pinjam |
| CancelLoanRequest | `CancelLoanRequest.php` | Batalkan pinjam |
| CheckoutLoanRequest | `CheckoutLoanRequest.php` | Serah terima |
| CheckinLoanRequest | `CheckinLoanRequest.php` | Pengembalian |
| InspectAssetRequest | `InspectAssetRequest.php` | Inspeksi aset |
| StoreIssueRequest | `StoreIssueRequest.php` | Laporkan masalah |
| ResolveIssueRequest | `ResolveIssueRequest.php` | Selesaikan issue |
| DismissIssueRequest | `DismissIssueRequest.php` | Tolak issue |
| StoreMaintenanceTicketRequest | `StoreMaintenanceTicketRequest.php` | Buat tiket perbaikan |
| AssignMaintenanceTicketRequest | `AssignMaintenanceTicketRequest.php` | Tugaskan teknisi |
| ProgressMaintenanceRequest | `ProgressMaintenanceRequest.php` | Progres tiket |
| VerifyMaintenanceRequest | `VerifyMaintenanceRequest.php` | Verifikasi perbaikan |
| CancelMaintenanceRequest | `CancelMaintenanceRequest.php` | Batalkan tiket |
| ExportReportRequest | `ExportReportRequest.php` | Ekspor laporan |
| (dan lainnya) | | |

**Aturan validasi kunci**:
- `poor`/`unserviceable` condition requires notes (server-side).
- `critical` severity issue requires at least one photo (server-side).
- `rejection_reason` and `cancellation_reason` require 3-2000 characters.
- `organization_id` auto-filled from tenant context, not from input.

## 23.2 SQL Injection Prevention

- Semua query menggunakan Eloquent ORM atau query builder dengan parameter binding.
- Raw SQL hanya digunakan untuk CHECK constraint dan extension dalam migration (tidak dari input user).
- `plainto_tsquery('simple', ?)` menggunakan parameter binding untuk full-text search.

## 23.3 XSS Prevention

- Laravel Blade escaping otomatis (`{{ }}`).
- API mengembalikan JSON; frontend menampilkan data melalui Vue (v-text/v-html digunakan hati-hati).
- Tidak ada rendering HTML mentah dari input user di UI internal.

## 23.4 CSRF Protection

- Route API di bawah middleware `web` (session + CSRF).
- Frontend membaca cookie `XSRF-TOKEN` dan mengirim sebagai header `X-XSRF-TOKEN`.
- Laravel memvalidasi token untuk semua request state-changing (POST/PATCH/DELETE).
- 419 response ditangani oleh frontend dengan re-priming dan retry.

## 23.5 Authentication

- Session-based authentication (Laravel built-in).
- Password hash dengan bcrypt (12 rounds, `BCRYPT_ROUNDS=12`).
- Session ID diregenerate pada login.
- `last_login_at` diperbarui pada login.
- Kredensial salah mengembalikan pesan generik (tidak ada user enumeration).
- Event audit `auth.login_failed` ditulis untuk login gagal.
- Rate limiting: 5/menit per IP (register), 5/menit per email+IP (login).

## 23.6 Authorization

Empat lapisan otorisasi (dokumentasi di Bab 19):
1. Route middleware (web, auth, tenant resolution).
2. Policies (9 kelas).
3. Controller guards (`abort_unless`).
4. Query shaping (membatasi baris per role).

Setiap 403/404 dicatat sebagai `access_denied` audit event.

## 23.7 Password Security

- bcrypt dengan cost factor 12.
- Kolom `password` disembunyikan dari serialisasi (`$hidden`).
- Tidak ada fitur lupa kata sandi/reset di V2 (kecuali reset password anggota oleh admin).

## 23.8 Sensitive Data Protection

- Field sensitif aset (`serial_number`, `purchase_price`, `warranty_until`, `notes`, `lifecycle_status`, `condition`) disembunyikan dari borrower di `AssetResource` layer.
- Path penyimpanan lampiran tidak diekspos oleh API.
- `AuditEvent` menyimpan `before`/`after` JSONB tetapi tidak menyimpan secret.
- Session cookie di-enkripsi (Laravel cookie encryption).

## 23.9 Rate Limiting

| Endpoint | Limit | Cakupan |
|----------|-------|---------|
| `/api/register` | 5/menit | Per IP |
| `/api/login` | 5/menit | Per email + IP |
| Klien-side login | 5 percobaan, blokir 15 menit | Per email |

## 23.10 Database Transaction & Concurrency Control

- Semua state transition berjalan dalam `DB::transaction`.
- `lockForUpdate()` digunakan untuk mencegah race condition pada loan dan asset.
- PostgreSQL `EXCLUDE USING gist` constraint pada `loan_reservations` mencegah double-booking pada level database.
- SQLSTATE 23P01 (exclusion violation) ditangani oleh `LoanService@guardConstraint` dan diterjemahkan ke pesan conflict pengguna.

## 23.11 Unhandled Risks

| Risiko | Status | Keterangan |
|--------|--------|------------|
| Tidak ada queue worker | Unhandled | Notifikasi langsung (sync), tidak diantrekan |
| Tidak ada Redis | Unhandled | Cache dan session database-backed |
| Tidak ada API versioning | Unhandled | Satu versi API saja |
| Tidak ada event/listener | Unhandled | Notifikasi langsung dipanggil dari service |
| Tidak ada Sanctum/JWT | By design | Auth berbasis session, sengaja tidak menggunakan token |
| Mail sebagai `log` | By design | Development; production perlu SMTP |

---

# Chapter 24. Testing Implementation

## 24.1 Test Structure

| Suite | Direktori | Keterangan |
|-------|-----------|------------|
| Unit | `tests/Unit/` | Unit test (Lending, Polish) |
| Feature | `tests/Feature/` | Feature test (Analytics, Audit, Auth, Authorization, Borrower, Catalog, Lending, Maintenance, Notification, Performance, Profile, Tenancy) |

File konfigurasi: `backend/phpunit.xml`

```xml
<env name="APP_ENV" value="testing"/>
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="lendora_v2_test"/>
<env name="CACHE_STORE" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
<env name="SESSION_DRIVER" value="array"/>
<env name="MAIL_MAILER" value="array"/>
```

## 24.2 Test Categories

### 24.2.1 Unit Testing

Test unit untuk logika terisolasi. Direktori `tests/Unit/Lending/` dan `tests/Unit/Polish/`.

### 24.2.2 Feature Testing

Test fitur lengkap terhadap API endpoints. Direktori `tests/Feature/` dengan 12 sub-direktori:
- Analytics — test dasbor dan laporan
- Audit — test jejak audit
- Auth — test otentikasi
- Authorization — test otorisasi per role
- Borrower — test dasbor peminjam
- Catalog — test katalog aset
- Lending — test siklus pinjaman
- Maintenance — test tiket perbaikan
- Notification — test notifikasi
- Performance — test kinerja (query budget)
- Profile — test profil pengguna
- Tenancy — test isolasi tenant

## 24.3 Query Budget Tests

Dashboards dan laporan dicakupi oleh test yang menegakkan jumlah maksimum perjalanan database per request, mencegah regresi N+1.

## 24.4 Test Environment

- `APP_ENV=testing`
- Basis data test: `lendora_v2_test`
- Cache: array driver
- Queue: sync driver
- Session: array driver
- Mail: array driver
- BCrypt rounds: 4 (cepat untuk testing)

## 24.5 Test Data

Test menggunakan factory untuk membuat model instance:

```php
$user = User::factory()->create();
$organization = Organization::factory()->create();
$membership = Membership::factory()->create([
    'organization_id' => $organization->id,
    'user_id' => $user->id,
    'role' => Membership::ROLE_ADMIN,
    'status' => Membership::STATUS_ACTIVE,
]);
```

## 24.6 Running Tests

```bash
cd backend

# Semua test
php artisan test

# Test spesifik
php artisan test --filter=LoanTest

# Test file tertentu
php artisan test tests/Feature/Lending/LoanTest.php

# Unit test saja
php artisan test --testsuite=Unit
```

## 24.7 Test Coverage (Perkiraan)

Berdasarkan struktur direktori test, cakupan mencakup:
- Autentikasi dan otorisasi (Auth, Authorization)
- Tenant isolation (Tenancy)
- Siklus pinjaman (Lending)
- Katalog aset (Catalog)
- Dasbor peminjam (Borrower)
- Analitik dan laporan (Analytics)
- Jejak audit (Audit)
- Notifikasi (Notification)
- Manajemen perbaikan (Maintenance)
- Profil pengguna (Profile)
- Kinerja/queri budget (Performance)

---

# Chapter 25. Deployment

## 25.1 Production Environment

Konfigurasi produksi belum ada dalam repository (belum ada dokumentasi deployment). Berikut adalah konfigurasi yang direkomendasikan berdasarkan `.env.example`:

| Variabel | Nilai Development | Nilai Production |
|----------|-------------------|------------------|
| `APP_ENV` | local | production |
| `APP_DEBUG` | true | false |
| `APP_URL` | http://localhost:8000 | https://domain.com |
| `DB_CONNECTION` | pgsql | pgsql |
| `DB_HOST` | 127.0.0.1 | db-host |
| `MAIL_MAILER` | log | smtp |
| `SESSION_DRIVER` | database | database |
| `SESSION_LIFETIME` | 120 | 120 |

### 25.1.1 Deployment Diagram

Repository tidak memuat Dockerfile, konfigurasi Nginx, atau pipeline CI/CD. Diagram berikut membedakan topologi development yang benar-benar dijalankan repository dari topologi produksi yang direkomendasikan (belum diimplementasikan).

```mermaid
flowchart TB
    subgraph DEV["Development (terbukti dari repository)"]
        BrowserD["Browser developer"]
        ViteD["Vite dev server :5173<br/>history fallback + proxy /api"]
        ArtisanD["php artisan serve :8000<br/>Laravel 13 + PHP 8.5"]
        PgD[("PostgreSQL 18.3<br/>database lendora_v2")]
        StorageD[("storage/app/private<br/>attachments/")]
        CronD["cron: schedule:run<br/>loans:send-reminders per jam"]

        BrowserD -->|"HTTP :5173"| ViteD
        ViteD -->|"/api/*"| ArtisanD
        ArtisanD --> PgD
        ArtisanD --> StorageD
        CronD --> ArtisanD
    end

    subgraph PROD["Produksi (rekomendasi, belum ada di repository)"]
        BrowserP["Browser pengguna"]
        Edge["Nginx / load balancer<br/>TLS termination"]
        Fpm["PHP-FPM<br/>Laravel 13"]
        PgP[("PostgreSQL terkelola<br/>backup + btree_gist")]
        StorageP[("Object storage / volume<br/>lampiran privat")]
        SchedulerP["Cron scheduler<br/>schedule:run tiap menit"]
        SmtpP["SMTP relay<br/>(opsional, MAIL_MAILER=smtp)"]

        BrowserP -->|"HTTPS"| Edge
        Edge -->|"FastCGI"| Fpm
        Fpm --> PgP
        Fpm --> StorageP
        SchedulerP --> Fpm
        Fpm --> SmtpP
    end

    DevNote["Tidak ada queue worker, Redis,<br/>atau auto-scaling di kedua topologi"]:::note

    classDef note fill:#fdf0dd,color:#14110d,stroke:#d97706,stroke-dasharray:4 3;
```

## 25.2 Build Process

### Frontend Build

```bash
npm run build
```

Output: `dist/` directory (terlihat di repository root).

### Backend

Tidak ada build step khusus untuk Laravel (PHP diinterpretasikan). Cache konfigurasi dapat dioptimalkan:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 25.3 Database Deployment

```bash
php artisan migrate --force
```

Catatan: Ekstensi `btree_gist` harus diaktifkan pada basis data produksi sebelum menjalankan migrasi.

## 25.4 Web Server Configuration

Laravel dapat di-deploy menggunakan:
- **Laravel Cloud** (direkomendasikan dalam `backend/AGENTS.md`).
- Web server standar (Nginx/Apache) dengan PHP-FPM.
- `php artisan serve` untuk development only.

## 25.5 Scheduler Configuration

Cron harus dikonfigurasi untuk menjalankan `schedule:run` setiap menit:

```bash
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

Perintah `loans:send-reminders` dijadwalkan per jam via `routes/console.php`.

## 25.6 Logging

- `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_LEVEL=debug` (development).
- Production sebaiknya menggunakan channel `single` atau `slack`/`telegram` untuk error.

## 25.7 Monitoring

Tidak ada konfigurasi monitoring spesifik dalam repository. Tidak ada Redis, Telescope, atau Pulse.

## 25.8 Backup Strategy

Tidak ada dokumentasi backup strategy dalam repository. Disarankan:
- Backup basis data PostgreSQL secara berkala.
- Backup `storage/app/private/attachments` (lampiran file).
- Backup file `.env` dan konfigurasi.

## 25.9 Deployment Status

| Komponen | Status | Keterangan |
|----------|--------|------------|
| Dokumentasi deployment | Belum ada | Tidak ada file deployment di repository |
| Konfigurasi produksi | Belum ada | `.env.example` hanya untuk development |
| CI/CD pipeline | Belum ada | Tidak ada file CI/CD |
| Web server config | Belum ada | Tidak ada konfigurasi Nginx/Apache |

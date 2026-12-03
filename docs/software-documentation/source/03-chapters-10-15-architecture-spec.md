# Chapter 10. System Architecture

## 10.1 Overall System Architecture

Lendora V2 adalah repositori dua-paket dalam satu proyek Git. Frontend Vue 3 SPA berkomunikasi dengan backend Laravel 13 melalui HTTP same-origin (Vite dev server proxies `/api` ke Laravel). Basis data PostgreSQL 18 menyimpan semua data dengan isolasi multi-tenant.

```mermaid
graph TD
    subgraph Client["Client Layer"]
        Browser["Browser — Vue 3 SPA"]
    end

    subgraph Frontend["Frontend Layer (src/)"]
        Vite["Vite Dev Server :5173<br/>History fallback + /api proxy"]
        Router["Vue Router — role-based guards"]
        Views["Views (24 pages)"]
        Components["Components (12 + 4 ui/)"]
        Lib["Lib modules (http, auth, roles, motion, etc.)"]
    end

    subgraph Backend["Backend Layer (backend/app/)"]
        Routes["routes/api.php — 60 endpoint unik"]
        Middleware["Middleware: AssignRequestId,<br/>ResolveCurrentOrganization, EnsureOrganizationContext"]
        Controllers["API Controllers (20 classes)"]
        Requests["FormRequest Validation (27 classes)"]
        Resources["API Resources (16 classes)"]
        Services["Domain Services (9 classes)"]
        Policies["Policies (9 classes)"]
        Notifications["Notifications (12 classes)"]
    end

    subgraph Data["Data Layer"]
        PostgreSQL[("PostgreSQL 18<br/>btree_gist, tsvector+GIN,<br/>EXCLUDE gist, triggers")]
        Storage[("storage/app/private/attachments<br/>Lampiran file lokal")]
    end

    Browser -->|"Same-origin HTTP + session cookie"| Vite
    Vite -->|"/api/*"| Routes
    Routes --> Middleware
    Middleware --> Controllers
    Controllers --> Requests
    Controllers --> Services
    Controllers --> Policies
    Services --> PostgreSQL
    Services --> Storage
    Services --> Notifications
    Scheduler["Scheduler: loans:send-reminders<br/>per jam via routes/console.php"] --> Notifications
```

## 10.2 Backend Architecture

Arsitektur backend mengikuti pola **thin controllers, fat services**. Controller menangani otorisasi, pembentukan input, dan komposisi respons. Business logic, transaksi, transisi state, notifikasi, dan penulisan audit tinggal di domain services.

### 10.2.1 Directory Structure (Backend)

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/        # 20 API controllers
│   │   ├── Middleware/             # 3 middleware (tenant, request ID, org context)
│   │   ├── Requests/Api/           # 27 FormRequest validation classes
│   │   └── Resources/              # 16 API Resource classes
│   ├── Models/                     # 16 Eloquent models
│   │   └── Concerns/BelongsToOrganization.php  # Tenant isolation trait
│   ├── Services/                   # 9 domain services
│   │   ├── Lending/ (LoanService, OperationsService, AvailabilityService)
│   │   ├── Maintenance/ (MaintenanceService, IssueService)
│   │   ├── Analytics/ (AnalyticsService)
│   │   ├── Audit/ (AuditRecorder)
│   │   ├── Attachments/ (AttachmentStore)
│   │   └── Notifications/ (NotificationDispatcher)
│   ├── Policies/                   # 9 policy classes
│   ├── Notifications/              # 12 notification classes
│   ├── Console/Commands/           # SendLoanReminders
│   └── Providers/AppServiceProvider.php
├── bootstrap/app.php               # Route config: API under 'web' middleware
├── routes/
│   ├── api.php                     # 60 endpoint unik
│   ├── console.php                 # Scheduler: remind-borrowers hourly
│   └── web.php                     # Welcome view only
├── database/
│   ├── migrations/                 # 23 migration files
│   ├── seeders/                    # 4 seeder files + products/
│   └── factories/                  # 15 factory classes
├── config/                         # Laravel config files
├── tests/                          # Feature + Unit tests
└── composer.json                   # PHP dependencies
```

### 10.2.2 Request Lifecycle

1. **Request masuk** ke `routes/api.php` yang terdaftar di bawah `Route::middleware('web')->prefix('api')` di `bootstrap/app.php`.
2. **Middleware `web`** menyediakan session, cookie, CSRF, dan enkripsi cookie.
3. **`AssignRequestId`** menetapkan `X-Request-Id` untuk observability dan audit.
4. **`ResolveCurrentOrganization`** menentukan organisasi aktif dari session atau membership pertama, menyetarkan `OrganizationContext`, dan membersihkan konteks dalam blok `finally`.
5. **`EnsureOrganizationContext`** mengembalikan 403 jika tidak ada konteks organisasi aktif.
6. **Controller** melakukan otorisasi terhadap policies, memvalidasi input melalui FormRequest, dan memanggil service.
7. **Service** menjalankan business logic dalam transaksi database, mencatat audit event, dan memicu notifikasi setelah commit.
8. **Response** dikembalikan sebagai JSON melalui API Resource.

### 10.2.3 Domain Model: Tenancy and Assets

Diagram pertama memetakan model tenancy, katalog, dan lampiran. Atribut yang ditampilkan hanya kolom kunci; kolom audit `created_at`/`updated_at` dihilangkan.

```mermaid
classDiagram
    direction TB

    class Organization {
        +int id
        +string name
        +string slug
        +string status
        +string timezone
        +string currency
        +settings
    }
    class User {
        +int id
        +string name
        +string email
        +string status
        +last_login_at
    }
    class Membership {
        +int id
        +string role
        +string status
        +joined_at
    }
    class OrganizationPolicy {
        +int organization_id
        +int max_loan_duration_days
        +int max_active_loans
        +int max_advance_days
        +bool require_approval
    }
    class Category {
        +int id
        +string name
        +string slug
    }
    class Location {
        +int id
        +string name
        +int parent_id
    }
    class Asset {
        +int id
        +string code
        +string name
        +string lifecycle_status
        +string condition
        +string serial_number
    }
    class Attachment {
        +int id
        +string attachable_type
        +int attachable_id
        +string type
        +string path
        +string mime_type
    }

    Organization "1" --> "*" Membership
    User "1" --> "*" Membership
    Organization "1" --> "1" OrganizationPolicy
    Organization "1" --> "*" Category
    Organization "1" --> "*" Location
    Organization "1" --> "*" Asset
    Category "1" --> "*" Asset
    Location "0..1" --> "*" Asset
    Location "0..1" --> "*" Location : parent
    Asset "1" --> "*" Attachment
    User "1" --> "*" Attachment : uploaded_by
```

### 10.2.4 Domain Model: Lending, Issues, and Maintenance

Diagram kedua memetakan alur pinjam, kondisi aset, issue, dan tiket perbaikan. `Organization` dan `User` diulang sebagai konteks; relasi penuh keduanya ada di diagram sebelumnya.

```mermaid
classDiagram
    direction TB

    class Organization {
        +int id
        +string slug
    }
    class User {
        +int id
        +string name
    }
    class Loan {
        +int id
        +string status
        +starts_at
        +ends_at
        +due_at
        +approved_at
        +checked_out_at
        +returned_at
        +bool is_late
    }
    class LoanItem {
        +int id
        +int loan_id
        +int asset_id
    }
    class LoanReservation {
        +int id
        +string status
        +starts_at
        +ends_at
    }
    class Asset {
        +int id
        +string code
        +string condition
    }
    class AssetConditionRecord {
        +int id
        +string condition
        +string source
        +inspected_at
    }
    class Issue {
        +int id
        +string type
        +string severity
        +string status
        +description
    }
    class MaintenanceTicket {
        +int id
        +string status
        +string priority
        +scheduled_start
        +scheduled_end
        +decimal estimated_cost
        +decimal actual_cost
    }
    class MaintenanceLog {
        +int id
        +int ticket_id
        +string action
        +note
        +decimal cost
    }
    class AuditEvent {
        +int id
        +string action
        +string subject_type
        +int subject_id
        +before
        +after
    }

    Organization "1" --> "*" Loan
    User "1" --> "*" Loan : borrower
    Loan "1" --> "*" LoanItem
    Asset "1" --> "*" LoanItem
    Loan "1" --> "*" LoanReservation
    Asset "1" --> "*" LoanReservation
    Loan "1" --> "*" AssetConditionRecord
    Asset "1" --> "*" AssetConditionRecord
    User "1" --> "*" AssetConditionRecord : inspected_by
    Loan "0..1" --> "*" Issue
    Asset "1" --> "*" Issue
    Issue "0..1" --> "*" MaintenanceTicket
    Asset "1" --> "*" MaintenanceTicket
    MaintenanceTicket "1" --> "*" MaintenanceLog
    User "1" --> "*" MaintenanceLog : actor
    Organization "1" --> "*" AuditEvent
    User "0..1" --> "*" AuditEvent : actor
```

Catatan: `Attachment` bersifat polimorfik (`attachable_type`/`attachable_id`) sehingga satu baris dapat merujuk aset, issue, atau condition record. `Membership` adalah satu-satunya tempat role pengguna disimpan; tabel `users` tidak memiliki kolom role.

## 10.3 Frontend Architecture

Frontend adalah Vue 3 SPA tanpa state management library eksternal (no Pinia/Vuex). State disimpan sebagai modul reaktif (`src/lib/auth.js`).

### 10.3.1 Directory Structure (Frontend)

```
src/
├── App.vue                         # Root component (RouterView)
├── main.js                         # Entry point, theme init, unauthorized handler
├── router/
│   └── index.js                    # Route definitions + role-based guards
├── views/                          # 24 view components
│   ├── landing/                    # Landing page (three.js 3D camera)
│   ├── LoginView.vue, RegisterView.vue
│   ├── CatalogView.vue, AssetsView.vue, AssetDetailView.vue
│   ├── LoanCreateView.vue, LoansView.vue, LoanDetailView.vue
│   ├── LoanCheckoutView.vue, LoanCheckinView.vue
│   ├── IssueCreateView.vue, IssuesView.vue, IssueDetailView.vue
│   ├── MaintenanceView.vue, TicketCreateView.vue, TicketDetailView.vue
│   ├── OperationsView.vue
│   ├── MembersView.vue, PolicyView.vue, ReportsView.vue, AuditView.vue
│   ├── ProfileView.vue, HomeView.vue
├── components/                     # 12 components + 4 ui/
│   ├── AssetCard.vue, AssetForm.vue, BorrowerCalendar.vue
│   ├── BorrowerDashboard.vue, CategoryManager.vue, LocationManager.vue
│   ├── NotificationCenter.vue, Pagination.vue, StatusBadge.vue
│   ├── EmptyState.vue, ErrorState.vue, LoadingState.vue
│   └── ui/PageHead.vue, StatGrid.vue, ...
├── lib/
│   ├── auth.js                     # Auth state (reactive, no Pinia)
│   ├── http.js                     # Fetch-based API client (CSRF, 419 retry)
│   ├── roles.js                    # Role labels
│   ├── navigation.js               # Navigation per role
│   ├── theme.js, motion.js, format.js, filterQuery.js
│   ├── notifications.js, toast.js, avatar.js
├── layouts/
│   ├── ShellHost.vue               # Pilih shell berdasarkan role
│   ├── AdminShell.vue              # Sidebar untuk operator/admin
│   └── AppShell.vue                # Navbar untuk borrower
├── styles/
│   ├── tokens.css                  # Monochrome design tokens
│   └── base.css                    # Reset, typography, focus rings, 44px targets
```

### 10.3.2 Router Guards

Router memiliki guard `beforeEach` yang:
1. Melakukan bootstrap auth (`/api/me`) jika belum siap.
2. Mengizinkan rute publik (`/`, `/login`, `/register`) tanpa auth.
3. Mengarahkan pengguna yang sudah login dari `/login` atau `/register` ke `/app`.
4. Memerlukan auth untuk rute `/app/*`, mengarahkan ke `/login` dengan `redirect` query jika belum login.
5. Memeriksa `meta.roles` pada rute; jika role pengguna tidak cocok, mengarahkan ke `/app` (home).

## 10.4 Database Architecture

Database architecture dijelaskan dalam Bab 9. Poin kunci:
- **Tenant isolation** di level model melalui `BelongsToOrganization` trait (fail-closed).
- **Soft delete** pada `users`, `assets`, `categories`, `locations`.
- **Append-only** pada `asset_condition_records`, `maintenance_logs`, `audit_events` via database triggers.
- **Exclusion constraint** pada `loan_reservations` untuk mencegah double-booking.
- **Generated tsvector** dengan GIN index untuk full-text search pada aset.

## 10.5 API Communication

Frontend dan backend berkomunikasi melalui HTTP same-origin:
- **Base URL**: `/api` (diproxy oleh Vite ke Laravel dalam development).
- **Auth**: Session-based (cookie), tidak ada token Bearer.
- **CSRF**: `XSRF-TOKEN` cookie dibaca dan dikirim sebagai header `X-XSRF-TOKEN`.
- **419 handling**: Frontend me-prime ulang CSRF (`GET /api/csrf-cookie`) dan mencoba sekali lagi.
- **401 handling**: Frontend mendengarkan event `ln:unauthorized`, reset auth, dan redirect ke login.
- **Content-Type**: `application/json` untuk JSON body, FormData untuk upload file.
- **Response**: JSON dengan `ApiError` class yang carries status, message, dan validation errors.

## 10.6 Authentication Architecture

Lendora menggunakan authentication berbasis **session Laravel** (bukan Sanctum/JWT/Passport):

1. **Login**: `POST /api/login` verifikasi password hash, regenerasi session ID, simpan `active_organization_id` dalam session.
2. **Session**: Laravel `web` middleware group (StartSession, CSRF, cookie encryption) dipasang pada route API.
3. **Organization context**: `active_organization_id` disimpan dalam session, digunakan oleh `ResolveCurrentOrganization` middleware.
4. **Logout**: `POST /api/logout` mengakhiri session. Setting membership ke `inactive` juga menghapus baris session pengguna dari tabel `sessions`.
5. **CSRF priming**: Frontend memanggil `GET /api/csrf-cookie` sebelum request state-changing pertama.

## 10.7 Authorization Architecture

Otorisasi ditegakkan di empat lapisan:

1. **Route middleware**: `web` (session + CSRF) + `auth` + tenant resolution (`ResolveCurrentOrganization`, `EnsureOrganizationContext`) pada setiap rute terlindungi.
2. **Policies**: Sembilan kelas Laravel policy (`AssetPolicy`, `CategoryPolicy`, `IssuePolicy`, `LoanPolicy`, `LocationPolicy`, `MaintenanceTicketPolicy`, `MembershipPolicy`, `OrganizationPolicy`, `AttachmentPolicy`). Setiap FormRequest mengembalikan `true` dari `authorize()`; policies dan controller melakukan pekerjaan nyata.
3. **Controller guards**: Beberapa endpoint (`/admin/overview`, `/reports/*`, `/operator/today`, `/borrower/*`) menggunakan `abort_unless($context->hasRole(...), 403)`.
4. **Query shaping**: Controller membatasi baris untuk peran non-manajemen (peminjam hanya melihat pinjaman dan issue mereka sendiri; aset retired disembunyikan dari katalog peminjam).

Setiap 403/404 dicatat sebagai event `access_denied` audit sebelum respons JSON umum dikirim.

## 10.8 Error Handling Architecture

Error handling di `bootstrap/app.php` melalui `$exceptions->render()`:

1. **403/404**: Dicatat sebagai `access_denied` audit event (via `AuditRecorder::accessDenied()`) sebelum respons JSON generik dikirim.
2. **Pesan generik**: Respons API menggunakan pesan generik agar `APP_DEBUG` tidak membocorkan detail internal.
3. **Pesan eksplisit**: Pesan aplikasi eksplisit (mis. "Akun menunggu aktivasi") dipertahankan.
4. **419 (CSRF kedaluwarsa)**: Ditangani di frontend `http.js` dengan re-priming dan retry sekali.
5. **401 (Unauthorized)**: Frontend mendengarkan event `ln:unauthorized`, reset auth state, dan redirect ke login.
6. **Validation errors**: Laravel `ValidationException` dikembalikan sebagai JSON dengan field errors.

## 10.9 Data Flow Diagram (Mermaid)

```mermaid
flowchart TD
    User[Pengguna] -->|"Aksi UI"| Browser[Browser Vue SPA]
    Browser -->|"HTTP same-origin + cookie"| Vite[Vite Dev Server :5173]
    Vite -->|"Proxy /api/*"| Laravel[Laravel public/index.php]
    Laravel -->|"Middleware: web, auth,<br/>ResolveCurrentOrganization,<br/>EnsureOrganizationContext"| Middleware[Middleware Layer]
    Middleware -->|"Autorisasi via Policies"| Controller[API Controller]
    Controller -->|"Validasi via FormRequest"| Request[FormRequest]
    Controller -->|"Business logic"| Service[Domain Service]
    Service -->|"Transaksi + Audit"| DB[(PostgreSQL 18)]
    Service -->|"File storage"| FS[storage/app/private/attachments]
    Service -->|"Notifikasi (setelah commit)"| Notify[notifications table]
    Scheduler[loans:send-reminders<br/>per jam] --> Notify
    
    style DB fill:#f9f,stroke:#333,stroke-width:2px
    style FS fill:#bbf,stroke:#333,stroke-width:2px
```

---

# Chapter 11. Technology Stack

## 11.1 Frontend Technology

| Teknologi | Versi | Fungsi | Posisi | Hubungan |
|-----------|-------|--------|--------|----------|
| Vue | 3.5.43 | SPA framework, `<script setup>` SFC | Frontend | Root framework, bekerja dengan vue-router |
| Vite | 8.3.4 | Dev server, build, /api proxy | Frontend Build Tool | Bundler untuk Vue, dev server untuk development |
| `@vitejs/plugin-vue` | 6.0.10 | SFC compilation | Frontend Plugin | Plugin Vite untuk mengkompilasi `.vue` |
| vue-router | 5.4.0 | History-mode routing | Frontend Router | Routing dengan global auth/role guard |
| Tailwind CSS (`@tailwindcss/vite`) | 4.3.3 | CSS framework (hanya landing page) | Frontend Styling | Hanya diimpor oleh landing page |
| GSAP | 3.15.0 | Animasi halaman, scroll-scrub | Frontend Animation | Digunakan oleh `lib/motion.js` |
| three.js | 0.160.1 | 3D kamera vintage pada landing page | Frontend 3D | Hanya digunakan landing page |
| `@lucide/vue` | 1.55.0 | Icon set | Frontend UI | Icon untuk navigasi dan komponen |
| TypeScript | 5.9.3 | Type checking (hanya landing view) | Frontend Language | `tsconfig.json` dengan `strict: true` |
| Prettier | 3.9.6 | Code formatting | Frontend Tool | `npm run format`, config `semi: false`, `singleQuote: true` |

**Tidak ada di frontend**: Pinia/Vuex (state adalah modul reaktif kecil + per-view refs), axios (native `fetch` hanya), `vue-i18n`, ESLint, test/lint/typecheck npm script.

## 11.2 Backend Technology

| Teknologi | Versi | Fungsi | Posisi | Hubungan |
|-----------|-------|--------|--------|----------|
| PHP | 8.4.26 | Runtime | Backend | Bahasa pemrograman backend |
| Laravel Framework | 13.35.0 | HTTP layer, routing, Eloquent, validation, policies, notifications, scheduler | Backend Framework | Framework utama backend |
| PHPUnit | 12.5.38 | Test runner | Backend Testing | Pengujian backend (dev) |
| Laravel Pint | 1.27+ | PSR-12 code style | Backend Tool | Code formatter (dev) |

**Tidak ada di backend**: Sanctum/Passport/JWT (auth hand-rolled session + CSRF), queue workers (tidak ada yang implement `ShouldQueue`), events/listeners, Redis (cache, session, queue database-backed), API versioning.

## 11.3 Database Technology

| Teknologi | Versi | Fungsi | Posisi | Hubungan |
|-----------|-------|--------|--------|----------|
| PostgreSQL | 17.11 | Penyimpanan utama | Database | Semua data domain, isolasi tenant |
| `btree_gist` extension | PostgreSQL | Exclusion constraint untuk reservasi | Database Extension | Digunakan oleh `loan_reservations` |

## 11.4 Authentication & Session

| Teknologi | Fungsi | Posisi |
|-----------|--------|--------|
| Laravel Session | Authentication state | Backend, `web` middleware |
| CSRF Token | Perlindungan Cross-Site Request Forgery | Backend + Frontend (`X-XSRF-TOKEN`) |
| bcrypt (12 rounds) | Password hashing | `User` model, `BCRYPT_ROUNDS=12` |

## 11.5 External Services (Not Connected / Unused)

| Layanan | Status | Keterangan |
|---------|--------|------------|
| Mail | `log` driver default | `LoanApproved` dan `LoanRejected` juga deklarasi `mail` channel, di local dev ditulis ke log |
| Object Storage (S3/R2) | Disk didefinisikan, tidak digunakan | Attachment ditulis ke default local disk |
| Redis / Memcached | Tidak ada config khusus; cache, session, queue memakai database | Cache, session, queue semua database-backed |
| Neon / hosted PostgreSQL | Tidak terhubung | `neon.ts` di root adalah file sisa 3 baris; tidak dipakai backend |
| External APIs, SSO, webhooks | Tidak ada | Tidak ada integrasi eksternal |

## 11.6 How Components Work Together

1. **User interacts with Vue SPA** → Router handles navigation with role-based guards.
2. **Vue makes fetch request** to `/api/*` via `http.js` with CSRF token and session cookies.
3. **Vite proxies `/api`** to Laravel backend in development (same-origin).
4. **Laravel receives request** under `web` middleware group (session + CSRF).
5. **Tenant middleware** resolves organization context from session.
6. **Controller** authorizes via policies, validates via FormRequest, calls service.
7. **Service** executes business logic in database transaction, writes audit events.
8. **PostgreSQL** stores data with CHECK constraints, exclusion constraints, triggers.
9. **Notifications** dispatched after transaction commit (fail-safe).
10. **Scheduler** runs `loans:send-reminders` hourly for reminders.

---

# Chapter 12. Development Environment

## 12.1 System Requirements

| Komponen | Requirement |
|----------|-------------|
| PHP | ^8.3 (terinstal: 8.4.26) |
| Node.js | ^22.18.0 or >=24.12.0 |
| Composer | PHP dependency manager |
| npm / bun | JavaScript package manager |
| PostgreSQL | 17 (with `btree_gist` extension) |
| Web Server | Laravel built-in (`php artisan serve`) atau Vite dev server |

## 12.2 Required Software

- PHP 8.3+ dengan ekstensi: `pgsql`, `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `tokenizer`, `xml`
- Composer
- Node.js 22.18+ atau 24.12+
- PostgreSQL 18 dengan ekstensi `btree_gist`
- Git

## 12.3 Runtime Requirements

| Variabel Environment | Nilai Contoh | Keterangan |
|---------------------|--------------|------------|
| `APP_NAME` | Lendora | Nama aplikasi |
| `APP_ENV` | local | Lingkungan aplikasi |
| `APP_DEBUG` | true | Debug mode |
| `APP_URL` | http://localhost:8000 | URL aplikasi |
| `DB_CONNECTION` | pgsql | Driver database |
| `DB_HOST` | 127.0.0.1 | Host PostgreSQL |
| `DB_PORT` | 5432 | Port PostgreSQL |
| `DB_DATABASE` | lendora_v2 | Nama database |
| `DB_USERNAME` | lendora_user | Username database |
| `DB_PASSWORD` | <set-in-local-env> | Password database |
| `SESSION_DRIVER` | database | Driver session |
| `SESSION_LIFETIME` | 120 | Lifetime session (menit) |
| `MAIL_MAILER` | log | Driver mail (dev) |
| `FILESYSTEM_DISK` | local | Disk penyimpanan file |
| `QUEUE_CONNECTION` | database | Driver antrean |
| `BCRYPT_ROUNDS` | 12 | Cost factor bcrypt |

## 12.4 Installation Requirements

### 12.4.1 Backend Installation

```bash
# Masuk ke direktori backend
cd backend

# Install dependensi PHP
composer install

# Salin file environment
cp .env.example .env

# Generate application key
php artisan key:generate

# Jalankan migrasi basis data
php artisan migrate --force

# Jalankan seeder (opsional, untuk data demo)
php artisan db:seed

# Jalankan server development
php artisan serve
```

### 12.4.2 Frontend Installation

```bash
# Masuk ke direktori root proyek
cd /home/Zerc/Destop/PROJECT/Tugas Sekolah/Lendora-V2

# Install dependensi JavaScript
npm install

# Jalankan development server
npm run dev

# Build untuk produksi
npm run build
```

### 12.4.3 Complete Setup Script (from composer.json)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm install --ignore-scripts
npm run build
```

## 12.5 Database Requirements

PostgreSQL 18 dengan ekstensi `btree_gist` harus diaktifkan sebelum menjalankan migrasi. Ekstensi ini diperlukan untuk `EXCLUDE USING gist` constraint pada tabel `loan_reservations`.

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;
```

Catatan: Membuat extension memerlukan hak superuser atau kepemilikan database. Pada database development yang dimiliki `postgres`, pemilik harus menjalankan perintah ini secara manual satu kali.

## 12.6 Environment Configuration

File `.env.example` menyediakan template konfigurasi. Salin ke `.env` dan sesuaikan nilai-nilai berikut:

- `APP_URL`: URL aplikasi (development: `http://localhost:8000`)
- `DB_*`: Kredensial basis data PostgreSQL
- `SESSION_LIFETIME`: Durasi session dalam menit (default 120)
- `MAIL_MAILER`: Driver mail (development: `log`, production: `smtp` atau `sendmail`)

---

# Chapter 13. Project Structure

## 13.1 Repository Root Structure

```
Lendora-V2/
├── backend/                    # Backend Laravel 13
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/     # 20 API controllers
│   │   │   ├── Middleware/          # 3 middleware classes
│   │   │   ├── Requests/Api/        # 27 FormRequest validation
│   │   │   └── Resources/           # 16 API Resources
│   │   ├── Models/                  # 16 Eloquent models
│   │   │   └── Concerns/
│   │   │       └── BelongsToOrganization.php
│   │   ├── Services/                # 9 domain services
│   │   │   ├── Lending/
│   │   │   ├── Maintenance/
│   │   │   ├── Analytics/
│   │   │   ├── Audit/
│   │   │   ├── Attachments/
│   │   │   └── Notifications/
│   │   ├── Policies/                # 9 policy classes
│   │   ├── Notifications/           # 12 notification classes
│   │   ├── Console/Commands/        # SendLoanReminders
│   │   └── Providers/
│   ├── bootstrap/
│   │   └── app.php                  # Route + middleware + exception config
│   ├── config/                      # Laravel config files
│   ├── database/
│   │   ├── migrations/              # 23 migration files
│   │   ├── seeders/                 # 4 seeder files + products/
│   │   └── factories/               # 15 factory classes
│   ├── routes/
│   │   ├── api.php                  # 60 endpoint unik
│   │   ├── console.php              # Scheduler configuration
│   │   └── web.php                  # Welcome route
│   ├── tests/
│   │   ├── Feature/                 # Feature tests (12 subdirectories)
│   │   └── Unit/                    # Unit tests
│   ├── composer.json                # PHP dependencies
│   └── vite.config.js               # Laravel Vite config
├── src/                          # Frontend Vue 3 SPA
│   ├── App.vue                    # Root component
│   ├── main.js                    # Entry point
│   ├── router/
│   │   └── index.js               # Route definitions + guards
│   ├── views/                     # 24 views
│   ├── components/                # 12 components + 4 ui/
│   ├── lib/                       # 11 lib modules
│   ├── layouts/                   # 3 layout shells
│   └── styles/                    # 2 CSS files
├── docs/                          # Documentation
├── README.md                      # Project documentation (English)
├── DESAIN-INTERNAL.md             # Design contract (Indonesian)
├── index.html                     # Frontend entry point
├── package.json                   # JavaScript dependencies
├── vite.config.js                 # Frontend Vite config
└── jsconfig.json                  # JavaScript config
```

## 13.2 Backend Directory Details

| Direktori | Fungsi | Isi |
|-----------|--------|-----|
| `app/Http/Controllers/Api` | API endpoint handlers | 20 controllers untuk auth, aset, pinjaman, issue, tiket, dll. |
| `app/Http/Middleware` | HTTP middleware | `AssignRequestId`, `ResolveCurrentOrganization`, `EnsureOrganizationContext` |
| `app/Http/Requests/Api` | FormRequest validation | 27 classes untuk validasi input per endpoint |
| `app/Http/Resources` | API response transformation | 16 resource classes untuk mengubah model ke JSON |
| `app/Models` | Eloquent ORM models | 16 model dengan relasi, scope, dan business constant |
| `app/Models/Concerns` | Model traits | `BelongsToOrganization` untuk isolasi tenant |
| `app/Services` | Domain business logic | 9 service classes dalam 6 sub-direktori |
| `app/Policies` | Authorization policies | 9 policy classes, satu per model utama |
| `app/Notifications` | Notification classes | 12 notification classes untuk loan dan issue |
| `app/Console/Commands` | Artisan commands | `SendLoanReminders` (pengingat per jam) |
| `database/migrations` | Database schema | 23 file migrasi untuk semua tabel domain |
| `database/seeders` | Database seeding | 4 seeder PHP + direktori data `products/` |
| `database/factories` | Model factories | 15 factory untuk pengujian dan seeding |
| `routes/api.php` | API route definitions | 60 endpoint unik under `web` middleware + `api` prefix |
| `routes/console.php` | Scheduler | `loans:send-reminders` per jam |

## 13.3 Frontend Directory Details

| Direktori | Fungsi | Isi |
|-----------|--------|-----|
| `views/` | Halaman aplikasi | 24 view components (landing, catalog, loans, issues, maintenance, admin, dll.) |
| `components/` | Komponen UI yang dapat digunakan kembali | 12 komponen top-level + 4 komponen `ui/` |
| `lib/` | Modul utilitas inti | `auth.js`, `http.js`, `roles.js`, `navigation.js`, `motion.js`, dll. |
| `layouts/` | Shell layout | `ShellHost`, `AdminShell`, `AppShell` |
| `styles/` | Desain sistem | `tokens.css` (design tokens), `base.css` (reset, typography) |
| `router/` | Konfigurasi routing | `index.js` dengan route definitions dan role-based guards |

## 13.4 Tree Structure (Singkat)

```
Lendora-V2/
├── backend/
│   ├── app/
│   │   ├── Http/{Controllers/Api, Middleware, Requests/Api, Resources}
│   │   ├── Models/{Concerns}
│   │   ├── Services/{Lending, Maintenance, Analytics, Audit, Attachments, Notifications}
│   │   ├── Policies, Notifications, Console/Commands, Providers
│   ├── bootstrap/app.php
│   ├── config/*.php
│   ├── database/{migrations, seeders, factories}
│   ├── routes/{api.php, console.php, web.php}
│   └── tests/{Feature, Unit}
├── src/
│   ├── views/                       # 23 file view flat + landing/
│   ├── components/{ui/, ...}
│   ├── lib/{auth, http, roles, navigation, theme, motion, ...}
│   ├── layouts/{ShellHost, AdminShell, AppShell}
│   ├── styles/{tokens, base}
│   └── router/index.js
├── docs/
├── README.md, DESAIN-INTERNAL.md
├── index.html, package.json, vite.config.js, jsconfig.json
```

---

# Chapter 14. API Specification

Semua endpoint API berada di `backend/routes/api.php`, di bawah `Route::middleware('web')->prefix('api')`. Autentikasi menggunakan session Laravel (bukan token). CSRF token diperlukan untuk request state-changing.

## 14.1 Authentication Endpoints

| Method | Endpoint | Controller | Auth | Description |
|--------|----------|------------|------|-------------|
| GET | `/api/csrf-cookie` | Closure | Public | Priming CSRF cookie |
| POST | `/api/register` | AuthController@register | Public (throttle:register) | Pendaftaran user baru |
| POST | `/api/login` | AuthController@login | Public (throttle:login) | Login session |
| POST | `/api/logout` | AuthController@logout | Auth | Logout session |
| GET | `/api/me` | AuthController@me | Auth + ResolveCurrentOrganization | Data user + organisasi aktif |
| POST | `/api/organization/switch` | AuthController@switchOrganization | Auth + Org Context | Beralih organisasi aktif |

### POST /api/register

**Request Body**:
```json
{
  "name": "string",
  "email": "string",
  "password": "string",
  "password_confirmation": "string",
  "organization_slug": "string (opsional)"
}
```

**Validation** (`RegisterRequest`):
- `name`: required, string, max 255
- `email`: required, string, lowercase, email, max 255, unique pada `users.email` (mengabaikan soft-deleted)
- `password`: required, string, confirmed, `Password::defaults()`
- `organization_slug`: nullable, string, harus ada di `organizations.slug` dengan status `active`

**Response**: 201 dengan data user; 422 jika validasi gagal.

**Rate Limit**: 5 request per menit per IP (`throttle:register`).

### POST /api/login

**Request Body**:
```json
{
  "email": "string",
  "password": "string"
}
```

**Response**: 200 with user, organizations, active_organization_id, role. Or 403 if account inactive/pending. Or 422 with generic message (no user enumeration).

**Rate Limit**: 5 requests per minute per email+IP.

## 14.2 Organization & Membership Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/organizations` | OrganizationController@index | Auth + Org Context | All active members |
| GET | `/api/organizations/{organization}` | OrganizationController@show | Auth + Org Context | All active members |
| POST | `/api/memberships` | MembershipController@store | Auth + Org Context | Admin only |
| GET | `/api/memberships` | MembershipController@index | Auth + Org Context | Operator + Admin |
| GET | `/api/memberships/{membership}` | MembershipController@show | Auth + Org Context | Operator + Admin |
| PATCH | `/api/memberships/{membership}` | MembershipController@update | Auth + Org Context | Admin only |
| DELETE | `/api/memberships/{membership}` | MembershipController@destroy | Auth + Org Context | Admin only |
| POST | `/api/memberships/{membership}/reset-password` | MembershipController@resetPassword | Auth + Org Context | Admin only |

## 14.3 Asset Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/assets` | AssetController@index | Auth + Org Context | All roles (borrower: public fields only) |
| POST | `/api/assets` | AssetController@store | Auth + Org Context | Admin only |
| GET | `/api/assets/{asset}` | AssetController@show | Auth + Org Context | All roles |
| PATCH | `/api/assets/{asset}` | AssetController@update | Auth + Org Context | Operator + Admin |
| POST | `/api/assets/{asset}/retire` | AssetController@retire | Auth + Org Context | Admin only |
| DELETE | `/api/assets/{asset}` | AssetController@destroy | Auth + Org Context | Admin only |

### POST /api/assets

**Request Body** (`StoreAssetRequest`):
```json
{
  "code": "string (unique per org, max 100)",
  "name": "string (max 255)",
  "description": "string (optional)",
  "category_id": "integer",
  "location_id": "integer (optional)",
  "serial_number": "string (optional, unique per org)",
  "purchase_date": "date (optional)",
  "purchase_price": "decimal (optional, >= 0)",
  "warranty_until": "date (optional, > purchase_date)",
  "notes": "string (optional)",
  "photos": "array of files (max 10)"
}
```

**Response**: 201 with `AssetResource`. Borrowers see stripped fields (no `lifecycle_status`, `condition`, `serial_number`, `purchase_date`, `purchase_price`, `warranty_until`, `notes`).

## 14.4 Category Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/categories` | CategoryController@index | Auth + Org Context | All roles |
| POST | `/api/categories` | CategoryController@store | Auth + Org Context | Admin only |
| GET | `/api/categories/{category}` | CategoryController@show | Auth + Org Context | All roles |
| PATCH | `/api/categories/{category}` | CategoryController@update | Auth + Org Context | Admin only |
| DELETE | `/api/categories/{category}` | CategoryController@destroy | Auth + Org Context | Admin only |

## 14.5 Location Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/locations` | LocationController@index | Auth + Org Context | All roles |
| POST | `/api/locations` | LocationController@store | Auth + Org Context | Admin only |
| GET | `/api/locations/{location}` | LocationController@show | Auth + Org Context | All roles |
| PATCH | `/api/locations/{location}` | LocationController@update | Auth + Org Context | Admin only |
| DELETE | `/api/locations/{location}` | LocationController@destroy | Auth + Org Context | Admin only |

## 14.6 Availability Endpoint

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/assets/{asset}/availability` | AvailabilityController@show | Auth + Org Context | All roles |

**Query Parameters**: `starts_at`, `ends_at`

**Response** (dibungkus `data` oleh `response()->json`):
```json
{
  "data": {
    "asset_id": 1,
    "requestable": true,
    "reasons": [],
    "asset": {
      "id": 1,
      "code": "AST-001",
      "name": "Camera EOS R5",
      "available": true,
      "reason": null
    },
    "blocking": [
      {
        "starts_at": "2026-12-10T09:00:00+07:00",
        "ends_at": "2026-12-10T17:00:00+07:00",
        "status": "approved",
        "borrower": "Nama Peminjam"
      }
    ]
  }
}
```

## 14.7 Loan Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/loans` | LoanController@index | Auth + Org Context | All roles (borrower: own loans only) |
| POST | `/api/loans` | LoanController@store | Auth + Org Context | All roles |
| GET | `/api/loans/{loan}` | LoanController@show | Auth + Org Context | All roles |
| POST | `/api/loans/{loan}/approve` | LoanController@approve | Auth + Org Context | Operator + Admin |
| POST | `/api/loans/{loan}/reject` | LoanController@reject | Auth + Org Context | Operator + Admin |
| POST | `/api/loans/{loan}/cancel` | LoanController@cancel | Auth + Org Context | All roles (policy restricted) |
| POST | `/api/loans/{loan}/checkout` | LoanController@checkout | Auth + Org Context | Operator + Admin |
| POST | `/api/loans/{loan}/return` | LoanController@checkin | Auth + Org Context | Operator + Admin |

### POST /api/loans

**Request Body** (`StoreLoanRequest`):
```json
{
  "starts_at": "datetime",
  "ends_at": "datetime",
  "purpose": "string (optional)",
  "assets": [1, 2, 3]  // 1-20 distinct asset IDs
}
```

**Validation**:
- `starts_at`: required, after now
- `ends_at`: required, after starts_at
- `assets`: required, array, 1-20 items, distinct, exists in assets (tenant-scoped, not deleted)
- Policy limits: max duration, min duration, min notice, max advance, max active loans, no duplicate asset

**Response**: 201 with `LoanResource` (status: `requested`).

### POST /api/loans/{loan}/approve

**Request Body**: None (validated via controller)

**Response**: 200 with `LoanResource` (status: `approved`). Or 422 if transition invalid or availability conflict.

### POST /api/loans/{loan}/reject

**Request Body** (`RejectLoanRequest`):
```json
{
  "reason": "string (required, 3-2000 chars)"
}
```

**Response**: 200 with `LoanResource` (status: `rejected`).

## 14.8 Operations Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| POST | `/api/loans/{loan}/checkout` | LoanController@checkout | Auth + Org Context | Operator + Admin |
| POST | `/api/loans/{loan}/return` | LoanController@checkin | Auth + Org Context | Operator + Admin |
| POST | `/api/assets/{asset}/inspection` | InspectionController@store | Auth + Org Context | Operator + Admin |
| GET | `/api/assets/{asset}/condition-records` | InspectionController@index | Auth + Org Context | Operator + Admin |
| GET | `/api/operator/today` | OperatorDashboardController@today | Auth + Org Context | Operator + Admin |

### POST /api/loans/{loan}/checkout

**Request Body** (`CheckoutLoanRequest`):
```json
{
  "items": [
    {
      "asset_id": 1,
      "condition": "good",
      "notes": "string (optional)",
      "photos": [File, ...]
    }
  ]
}
```

**Validation**:
- Items must match loan items exactly
- Condition `poor`/`unserviceable` requires notes
- `unserviceable` requires at least one photo

**Response**: 200 with `LoanResource` (status: `checked_out`). Or 422 if poor condition (held for inspection) or unserviceable (cancelled).

## 14.9 Inspection Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| POST | `/api/assets/{asset}/inspection` | InspectionController@store | Auth + Org Context | Operator + Admin |
| GET | `/api/assets/{asset}/condition-records` | InspectionController@index | Auth + Org Context | Operator + Admin |

### POST /api/assets/{asset}/inspection

**Request Body** (`InspectAssetRequest`):
```json
{
  "condition": "excellent/good/fair/poor/unserviceable",
  "notes": "string (optional)",
  "photos": [File, ...]
}
```

**Response**: 200 with `AssetResource`. Asset lifecycle updated to `active` or `under_maintenance`.

## 14.10 Issue Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/issues` | IssueController@index | Auth + Org Context | All roles (borrower: own reports only) |
| POST | `/api/issues` | IssueController@store | Auth + Org Context | All roles |
| GET | `/api/issues/{issue}` | IssueController@show | Auth + Org Context | All roles |
| POST | `/api/issues/{issue}/review` | IssueController@review | Auth + Org Context | Operator + Admin |
| POST | `/api/issues/{issue}/resolve` | IssueController@resolve | Auth + Org Context | Operator + Admin |
| POST | `/api/issues/{issue}/dismiss` | IssueController@dismiss | Auth + Org Context | Operator + Admin |

### POST /api/issues

**Request Body** (`StoreIssueRequest`):
```json
{
  "asset_id": "integer",
  "loan_id": "integer (optional)",
  "type": "damage/loss/other",
  "severity": "low/medium/high/critical",
  "description": "string",
  "photos": "array of files (max 10, required if critical)"
}
```

**Response**: 201 with `IssueResource`.

## 14.11 Maintenance Ticket Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/maintenance-tickets` | MaintenanceTicketController@index | Auth + Org Context | Operator + Admin |
| POST | `/api/assets/{asset}/maintenance-tickets` | MaintenanceTicketController@store | Auth + Org Context | Operator + Admin |
| GET | `/api/maintenance-tickets/{ticket}` | MaintenanceTicketController@show | Auth + Org Context | Operator + Admin |
| POST | `/api/maintenance-tickets/{ticket}/assign` | MaintenanceTicketController@assign | Auth + Org Context | Operator + Admin |
| POST | `/api/maintenance-tickets/{ticket}/start` | MaintenanceTicketController@start | Auth + Org Context | Operator + Admin |
| POST | `/api/maintenance-tickets/{ticket}/await-parts` | MaintenanceTicketController@awaitParts | Auth + Org Context | Operator + Admin |
| POST | `/api/maintenance-tickets/{ticket}/complete` | MaintenanceTicketController@complete | Auth + Org Context | Operator + Admin |
| POST | `/api/maintenance-tickets/{ticket}/verify` | MaintenanceTicketController@verify | Auth + Org Context | Operator + Admin (not assignee) |
| POST | `/api/maintenance-tickets/{ticket}/cancel` | MaintenanceTicketController@cancel | Auth + Org Context | Operator + Admin |

### POST /api/assets/{asset}/maintenance-tickets

**Request Body** (`StoreMaintenanceTicketRequest`):
```json
{
  "issue_id": "integer (optional)",
  "priority": "low/medium/high/critical",
  "scheduled_start": "datetime (optional)",
  "scheduled_end": "datetime (optional)",
  "estimated_cost": "decimal (optional)",
  "description": "string"
}
```

**Response**: 201 with `MaintenanceTicketResource`.

### POST /api/maintenance-tickets/{ticket}/verify

**Request Body** (`VerifyMaintenanceRequest`):
```json
{
  "condition": "excellent/good/fair/poor/unserviceable",
  "notes": "string (optional)",
  "photos": "array of files"
}
```

**Validation**: Verifier must not be the assignee. Blocking conditions fail verification.

**Response**: 200 with `MaintenanceTicketResource` (status: `resolved` or `in_progress`).

## 14.12 Borrower Dashboard Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/borrower/overview` | BorrowerDashboardController@overview | Auth + Org Context | Authenticated; data scoped to own loans |
| GET | `/api/borrower/calendar` | BorrowerDashboardController@calendar | Auth + Org Context | Borrower |

## 14.13 Admin & Analytics Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/admin/overview` | AdminOverviewController@index | Auth + Org Context | Admin only |
| GET | `/api/audit-events` | AuditEventController@index | Auth + Org Context | Admin only |
| GET | `/api/reports/utilization` | AnalyticsController@utilization | Auth + Org Context | Admin only |
| GET | `/api/reports/problems` | AnalyticsController@problems | Auth + Org Context | Admin only |
| GET | `/api/reports/loans` | AnalyticsController@loans | Auth + Org Context | Admin only |
| GET | `/api/reports/export` | AnalyticsController@export | Auth + Org Context | Admin only |

### GET /api/reports/export

**Query Parameters**: `type` (utilization/problems/loans), `from`, `to`

**Response**: `text/csv` stream, max 1000 rows.

## 14.14 Organization Policy Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/organizations/{organization}/policy` | OrganizationPolicyController@show | Auth + Org Context | Admin only |
| PATCH | `/api/organizations/{organization}/policy` | OrganizationPolicyController@update | Auth + Org Context | Admin only |

**Policy Fields**: `max_loan_duration_days` (1-90), `min_loan_duration_hours` (1-72), `max_advance_days` (1-365), `min_notice_hours` (0-168), `pickup_window_hours` (1-336), `max_active_loans` (1-50), `maintenance_notice_days` (1-90), plus boolean flags.

## 14.15 Notification Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/notifications` | NotificationController@index | Auth | All (own notifications) |
| GET | `/api/notifications/unread-count` | NotificationController@unreadCount | Auth | All |
| POST | `/api/notifications/read-all` | NotificationController@markAllRead | Auth | All |
| POST | `/api/notifications/{notification}/read` | NotificationController@markRead | Auth | All |

## 14.16 Profile Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/me` | AuthController@me | Auth | All |
| PATCH | `/api/profile` | ProfileController@update | Auth | All (own profile) |
| POST | `/api/profile/avatar` | ProfileController@updateAvatar | Auth | All (own profile) |
| POST | `/api/profile/password` | ProfileController@updatePassword | Auth | All (own profile) |

## 14.17 Attachment Endpoints

| Method | Endpoint | Controller | Auth | Permission |
|--------|----------|------------|------|------------|
| GET | `/api/attachments/{attachment}` | AttachmentController@show | Auth + Org Context | All roles |

---

# Chapter 15. Project Initialization

Proyek Lendora V2 diinisialisasi sebagai repositori Laravel 13 dengan frontend Vue 3. Berikut adalah kronologis inisialisasi berdasarkan konfigurasi yang ada dalam repository.

## 15.1 Persiapan Environment

### 15.1.1 PHP Installation

Versi PHP yang digunakan: **8.4.26** (terdapat di `backend/AGENTS.md` dan `README.md`).

```bash
# Verifikasi versi PHP
php -v

# Ekstensi PHP yang diperlukan (dari konfigurasi Laravel standar)
# pgsql, bcmath, ctype, fileinfo, json, mbstring, openssl, tokenizer, xml
```

### 15.1.2 Composer Installation

Composer digunakan untuk mengelola dependensi PHP. File `composer.json` terletak di `backend/composer.json`.

```bash
# Masuk ke direktori backend
cd backend

# Install dependensi PHP
composer install
```

Dependensi utama yang diinstal:
- `laravel/framework`: ^13.17 (terinstal: 13.35.0)
- `php`: ^8.3
- `laravel/tinker`: ^3.0

Dependensi development:
- `phpunit/phpunit`: ^12.5.12
- `laravel/pint`: ^1.27
- `mockery/mockery`: ^1.6
- `nunomaduro/collision`: ^8.6
- `fakerphp/faker`: ^1.23

### 15.1.3 Node.js Installation

Versi Node.js yang diharapkan: **^22.18.0 or >=24.12.0** (dari `package.json` engines).

```bash
# Verifikasi versi Node.js
node --version

# Install dependensi JavaScript
npm install
```

Dependensi utama:
- `vue`: ^3.5.42 (terinstal: 3.5.43)
- `vite`: ^8.2.2 (terinstal: 8.3.4)
- `@vitejs/plugin-vue`: ^6.0.8
- `vue-router`: ^5.3.1 (terinstal: 5.4.0)
- `tailwindcss`: ^4.3.3
- `@tailwindcss/vite`: ^4.3.3
- `gsap`: ^3.15.0
- `three`: ^0.160.1
- `@lucide/vue`: ^1.55.0
- `typescript`: ~5.9.3
- `prettier`: 3.9.6
- `vue-tsc`: ^3.3.13

## 15.2 PostgreSQL Installation

PostgreSQL 18 digunakan sebagai basis data. Ekstensi `btree_gist` harus diaktifkan untuk exclusion constraint.

```bash
# Install PostgreSQL 18 (contoh Ubuntu/Debian)
sudo apt-get install postgresql-17 postgresql-contrib

# Aktifkan ekstensi btree_gist pada database
psql -U postgres -d lendora_v2 -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"

# Buat database dan user
sudo -u postgres psql -c "CREATE DATABASE lendora_v2;"
sudo -u postgres psql -c "CREATE USER lendora_user WITH PASSWORD 'password';"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE lendora_v2 TO lendora_user;"
```

## 15.3 Pembuatan Proyek Laravel 13

Proyek Laravel 13 sudah ada dalam repository. Untuk membuat proyek baru dari nol:

```bash
composer create-project laravel/laravel:^13.0 backend
```

Konfigurasi `bootstrap/app.php` sudah disesuaikan untuk Lendora:
- API route di bawah `Route::middleware('web')->prefix('api')`
- Middleware `AssignRequestId` ditambahkan
- Alias middleware `organization.context` untuk `EnsureOrganizationContext`
- Exception handler mencatat 403/404 ke audit

## 15.4 Konfigurasi Vue 3

Vue 3 SPA diinisialisasi di `src/main.js`:

```javascript
import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

const app = createApp(App)
app.use(router)
app.mount('#app')
```

`App.vue` hanya merender `RouterView` dari vue-router.

## 15.5 Konfigurasi Vite

Frontend Vite config di `vite.config.js` (root):

```javascript
export default defineConfig({
  plugins: [
    vue(),
    tailwindcss(),
  ],
})
```

Backend Vite config di `backend/vite.config.js` menggunakan `laravel-vite-plugin` untuk assets Blade (hanya welcome view).

## 15.6 Integrasi Frontend dan Backend

Integrasi dilakukan melalui **same-origin HTTP**:
- Vite dev server (:5173) memproksi `/api` ke Laravel.
- Session cookie dan `XSRF-TOKEN` cookie mengalir sebagai same-origin.
- Tidak ada konfigurasi CORS karena tidak ada request lintas-origin.

Frontend `http.js`:
1. Membaca `XSRF-TOKEN` dari cookie.
2. Mengirim sebagai header `X-XSRF-TOKEN` untuk request state-changing.
3. Jika response 419, me-prime ulang CSRF via `GET /api/csrf-cookie` dan mencoba sekali lagi.

## 15.7 Konfigurasi Environment

File `.env.example` di `backend/.env.example` menyediakan template. Salin ke `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Variabel kunci yang harus disesuaikan:
- `APP_URL=http://localhost:8000`
- `DB_DATABASE=lendora_v2`
- `DB_USERNAME=lendora_user`
- `DB_PASSWORD=<set-in-local-env>`
- `SESSION_LIFETIME=120`

## 15.8 Konfigurasi Koneksi Database

Konfigurasi database di `backend/config/database.php`. Koneksi default menggunakan `pgsql`:

```php
'pgsql' => [
    'driver' => 'pgsql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'forge'),
    'username' => env('DB_USERNAME', 'forge'),
    'password' => env('DB_PASSWORD', ''),
    'schema' => 'public',
    'sslmode' => env('DB_SSLMODE', 'prefer'),
],
```

## 15.9 Migrasi Basis Data

Jalankan migrasi untuk membuat semua tabel:

```bash
php artisan migrate --force
```

23 file migrasi akan dijalankan secara berurutan, mulai dari tabel Laravel default (`users`, `cache`, `jobs`) hingga tabel domain Lendora (`organizations`, `assets`, `loans`, `issues`, `maintenance_tickets`, `audit_events`, dll.).

## 15.10 Seed Data (Opsional)

Untuk data pengembangan:

```bash
php artisan db:seed
```

Seeder yang tersedia:
- `DatabaseSeeder` — seeder utama
- `FoundationSeeder` — data dasar organisasi
- `DemoAssetSeeder` — aset demo
- `DemoProductSeeder` — produk demo

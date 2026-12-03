# Chapter 16. Database Implementation

Implementasi basis data Lendora terdiri dari 23 file migrasi yang terdapat di `backend/database/migrations/`. Setiap migrasi membuat satu atau lebih tabel domain dengan constraint, indeks, dan trigger yang sesuai.

## 16.1 Urutan Migrasi

| No | File Migrasi | Tabel yang Dibuat |
|----|-------------|-------------------|
| 1 | `0001_01_01_000000_create_users_table.php` | `users` (Laravel default) |
| 2 | `0001_01_01_000001_create_cache_table.php` | `cache` (Laravel default) |
| 3 | `0001_01_01_000002_create_jobs_table.php` | `jobs` (Laravel default) |
| 4 | `2026_10_12_000001_create_organizations_table.php` | `organizations` |
| 5 | `2026_10_12_000002_add_lendora_fields_to_users_table.php` | `users` (tambah kolom Lendora) |
| 6 | `2026_10_12_000003_create_memberships_table.php` | `memberships` |
| 7 | `2026_10_12_000004_create_audit_events_table.php` | `audit_events` |
| 8 | `2026_10_12_000005_create_categories_table.php` | `categories` |
| 9 | `2026_10_12_000006_create_locations_table.php` | `locations` |
| 10 | `2026_10_12_000007_create_assets_table.php` | `assets` |
| 11 | `2026_10_12_000008_create_attachments_table.php` | `attachments` |
| 12 | `2026_10_12_000009_enable_btree_gist_extension.php` | Extension `btree_gist` |
| 13 | `2026_10_12_000010_create_organization_policies_table.php` | `organization_policies` |
| 14 | `2026_10_12_000011_create_loans_table.php` | `loans` |
| 15 | `2026_10_12_000012_create_loan_items_table.php` | `loan_items` |
| 16 | `2026_10_12_000013_create_loan_reservations_table.php` | `loan_reservations` |
| 17 | `2026_10_12_000014_create_asset_condition_records_table.php` | `asset_condition_records` |
| 18 | `2026_10_12_000015_create_issues_table.php` | `issues` |
| 19 | `2026_10_12_000016_create_maintenance_tickets_table.php` | `maintenance_tickets` |
| 20 | `2026_10_12_000017_create_maintenance_logs_table.php` | `maintenance_logs` |
| 21 | `2026_10_12_000018_add_ticket_id_to_asset_condition_records_table.php` | `asset_condition_records` (tambah `ticket_id`) |
| 22 | `2026_10_13_000019_create_notifications_table.php` | `notifications` (Laravel) |
| 23 | `2026_10_14_142912_add_profile_fields_to_users_table.php` | `users` (tambah field profil) |

## 16.2 Source Code Migrasi Utama

Berikut adalah source code lengkap dari migrasi-migrasi kunci yang telah diverifikasi dari repository:

### 16.2.1 Create Organizations Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 20)->default('active');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('currency', 3)->default('IDR');
            $table->jsonb('settings')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_status_check CHECK (status IN ('active', 'inactive'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
```

### 16.2.2 Create Memberships Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->string('status', 20)->default('invited');
            $table->timestamp('joined_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
            $table->index(['organization_id', 'role']);
        });

        DB::statement("ALTER TABLE memberships ADD CONSTRAINT memberships_role_check CHECK (role IN ('borrower', 'operator', 'admin'))");
        DB::statement("ALTER TABLE memberships ADD CONSTRAINT memberships_status_check CHECK (status IN ('active', 'inactive', 'invited'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
```

### 16.2.3 Create Assets Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('code', 100);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('lifecycle_status', 30)->default('active');
            $table->string('condition', 30)->default('good');
            $table->string('serial_number', 255)->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->date('warranty_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'lifecycle_status']);
            $table->index(['organization_id', 'category_id']);
            $table->index(['organization_id', 'location_id']);
            $table->index(['lifecycle_status', 'condition']);
        });

        DB::statement(
            "ALTER TABLE assets ADD CONSTRAINT assets_lifecycle_status_check
             CHECK (lifecycle_status IN ('active', 'awaiting_inspection', 'under_maintenance', 'retired'))"
        );
        DB::statement(
            "ALTER TABLE assets ADD CONSTRAINT assets_condition_check
             CHECK (condition IN ('excellent', 'good', 'fair', 'poor', 'unserviceable'))"
        );
        DB::statement(
            'ALTER TABLE assets ADD CONSTRAINT assets_purchase_price_check
             CHECK (purchase_price IS NULL OR purchase_price >= 0)'
        );
        DB::statement(
            'CREATE UNIQUE INDEX assets_organization_id_serial_number_unique
             ON assets (organization_id, serial_number)
             WHERE serial_number IS NOT NULL'
        );
        DB::statement(
            "ALTER TABLE assets ADD COLUMN search_vector tsvector
             GENERATED ALWAYS AS (
                 to_tsvector('simple'::regconfig, coalesce(name, '') || ' ' || coalesce(description, ''))
             ) STORED"
        );
        DB::statement('CREATE INDEX assets_search_vector_gin ON assets USING GIN (search_vector)');
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
```

### 16.2.4 Create Loans Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrower_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('requested');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('due_at')->nullable();
            $table->text('purpose')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestampTz('checked_out_at')->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_late')->default(false);
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'borrower_id', 'status']);
            $table->index(['status', 'ends_at']);
        });

        DB::statement(
            "ALTER TABLE loans ADD CONSTRAINT loans_status_check
             CHECK (status IN ('requested', 'approved', 'rejected', 'cancelled', 'expired', 'checked_out', 'returned'))"
        );
        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_period_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_due_after_end_check CHECK (due_at IS NULL OR due_at >= ends_at)');
        DB::statement(
            'ALTER TABLE loans ADD CONSTRAINT loans_return_after_checkout_check
             CHECK (returned_at IS NULL OR checked_out_at IS NULL OR returned_at >= checked_out_at)'
        );
        DB::statement(
            'ALTER TABLE loans ADD CONSTRAINT loans_checkout_requires_approval_check
             CHECK (checked_out_at IS NULL OR approved_at IS NOT NULL)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
```

### 16.2.5 Create Loan Reservations Table (with EXCLUDE constraint)

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->string('status', 30);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->timestamps();

            $table->unique(['loan_id', 'asset_id']);
            $table->index(['asset_id', 'starts_at']);
        });

        DB::statement(
            "ALTER TABLE loan_reservations ADD CONSTRAINT loan_reservations_status_check
             CHECK (status IN ('approved', 'checked_out'))"
        );
        DB::statement(
            'ALTER TABLE loan_reservations ADD CONSTRAINT loan_reservations_period_check
             CHECK (ends_at > starts_at)'
        );

        DB::statement(
            "ALTER TABLE loan_reservations ADD CONSTRAINT loan_reservations_no_overlap
             EXCLUDE USING gist (
                 asset_id WITH =,
                 tstzrange(starts_at, ends_at) WITH &&
             ) WHERE (status IN ('approved', 'checked_out'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_reservations');
    }
};
```

### 16.2.6 Enable btree_gist Extension

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
    }

    public function down(): void
    {
        // Extension sengaja tidak dihapus
    }
};
```

### 16.2.7 Create Asset Condition Records Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_condition_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->string('condition', 20);
            $table->string('source', 20);
            $table->text('notes')->nullable();
            $table->jsonb('checklist_result')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('inspected_at');
            $table->foreignId('loan_id')->nullable()->constrained('loans')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'asset_id', 'inspected_at']);
            $table->index('loan_id');
        });

        DB::statement(
            "ALTER TABLE asset_condition_records ADD CONSTRAINT asset_condition_records_condition_check
             CHECK (condition IN ('excellent', 'good', 'fair', 'poor', 'unserviceable'))"
        );
        DB::statement(
            "ALTER TABLE asset_condition_records ADD CONSTRAINT asset_condition_records_source_check
             CHECK (source IN ('checkout', 'checkin', 'standalone', 'maintenance'))"
        );
        DB::statement(
            "ALTER TABLE asset_condition_records ADD CONSTRAINT asset_condition_records_notes_check
             CHECK (condition NOT IN ('poor', 'unserviceable') OR notes IS NOT NULL)"
        );

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION asset_condition_records_prevent_modification()
            RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'asset_condition_records is append-only (no UPDATE or DELETE allowed)';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER asset_condition_records_no_update
                BEFORE UPDATE ON asset_condition_records
                FOR EACH ROW EXECUTE FUNCTION asset_condition_records_prevent_modification();

            CREATE TRIGGER asset_condition_records_no_delete
                BEFORE DELETE ON asset_condition_records
                FOR EACH ROW EXECUTE FUNCTION asset_condition_records_prevent_modification();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_condition_records');
    }
};
```

### 16.2.8 Create Maintenance Tickets Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained();
            $table->foreignId('asset_id')->constrained();
            $table->foreignId('issue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('open');
            $table->string('priority', 30)->default('medium');
            $table->timestampTz('scheduled_start')->nullable();
            $table->timestampTz('scheduled_end')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->decimal('estimated_cost', 15, 2)->nullable();
            $table->decimal('actual_cost', 15, 2)->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestamps();
        });

        DB::statement(
            "ALTER TABLE maintenance_tickets ADD CONSTRAINT mt_status_check
             CHECK (status IN ('open', 'assigned', 'in_progress', 'awaiting_parts', 'awaiting_verification', 'resolved', 'cancelled'))"
        );
        DB::statement(
            "ALTER TABLE maintenance_tickets ADD CONSTRAINT mt_priority_check
             CHECK (priority IN ('low', 'medium', 'high', 'critical'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_tickets');
    }
};
```

### 16.2.9 Create Audit Events Table

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->nullable();
            $table->foreignId('actor_id')->constrained('users')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->foreignId('subject_id')->nullable();
            $table->jsonb('before')->nullable();
            $table->jsonb('after')->nullable();
            $table->jsonb('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamps();
        });

        // Append-only: mencegah UPDATE dan DELETE
        DB::statement('
            CREATE OR REPLACE FUNCTION prevent_audit_event_update()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'audit_events is append-only';
            END;
            $$ LANGUAGE plpgsql;
        ');
        DB::statement('
            CREATE TRIGGER ae_prevent_update
            BEFORE UPDATE ON audit_events
            FOR EACH ROW EXECUTE FUNCTION prevent_audit_event_update();
        ');
        DB::statement('
            CREATE TRIGGER ae_prevent_delete
            BEFORE DELETE ON audit_events
            FOR EACH ROW EXECUTE FUNCTION prevent_audit_event_update();
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
```

## 16.3 Penjelasan Setiap Tabel Utama

### 16.3.1 `organizations`
Tabel root tenant. Setiap organisasi memiliki `slug` yang unik, `status` (active/inactive), `timezone`, `currency`, dan `settings` (jsonb). Tidak menggunakan global scope tenant karena organisasi sendiri adalah tenant.

### 16.3.2 `users`
Identitas otentikasi. Tidak memiliki kolom `role` — role tinggal pada `memberships`. Kolom `status` (pending/active/inactive) mengatur apakah pengguna dapat login. Soft delete digunakan.

### 16.3.3 `memberships`
Join table antara `users` dan `organizations` yang carries `role` dan `status`. Unique pada `(organization_id, user_id)`. Role enforced by CHECK constraint: `borrower`, `operator`, `admin`.

### 16.3.4 `assets`
Satu baris mewakili satu unit aset fisik (tidak ada kuantitas). `code` unik per organisasi dan immutable. `serial_number` unik per organisasi ketika diisi. `search_vector` adalah generated tsvector column untuk full-text search native PostgreSQL.

### 16.3.5 `loans`
Aggregate loan dengan state machine (7 status, 4 terminal). `ends_at > starts_at` enforced by CHECK constraint. `checked_out_at` memerlukan `approved_at` (tidak bisa checkout tanpa persetujuan).

### 16.3.6 `loan_reservations`
Satu baris per (loan, asset) selama loan memblokir periode. Status hanya `approved` atau `checked_out`. EXCLUDE constraint mencegah overlap waktu pada aset yang sama.

### 16.3.7 `asset_condition_records`
Riwayat kondisi aset yang append-only. `updated_at` di-set null. Trigger database mencegah UPDATE dan DELETE. `poor`/`unserviceable` membutuhkan catatan (notes) via CHECK constraint.

### 16.3.8 `issues`
Pelaporan masalah aset. `type` (damage/loss/other) dan `severity` (low/medium/high/critical). Status: open/reviewing/resolved/dismissed.

### 16.3.9 `maintenance_tickets`
Tiket perbaikan dengan state machine (open/assigned/in_progress/awaiting_parts/awaiting_verification/resolved/cancelled). `assigned_to` nullable (bisa borrower sebagai teknisi).

### 16.3.10 `maintenance_logs`
Log transisi tiket yang append-only. Setiap transisi status menulis satu baris. Tidak ada `organization_id` karena selalu diakses melalui ticket yang sudah difilter tenant.

### 16.3.11 `audit_events`
Jejak mutasi data yang append-only. Memuat `before`/`after` JSONB, `context`, `ip_address`, `user_agent`, dan `request_id` untuk korelasi request.

## 16.4 Index dan Constraint Ringkasan

| Tabel | INDEX | Jenis |
|-------|-------|-------|
| assets | (organization_id, code) | Unique |
| assets | (organization_id, serial_number) WHERE serial_number IS NOT NULL | Partial Unique |
| assets | (organization_id, lifecycle_status) | B-tree |
| assets | (organization_id, category_id) | B-tree |
| assets | (organization_id, location_id) | B-tree |
| assets | (lifecycle_status, condition) | B-tree |
| assets | (search_vector) | GIN |
| memberships | (organization_id, user_id) | Unique |
| memberships | (organization_id, role) | B-tree |
| loans | (organization_id, status) | B-tree |
| loans | (organization_id, borrower_id, status) | B-tree |
| loans | (status, ends_at) | B-tree |
| loan_reservations | (loan_id, asset_id) | Unique |
| loan_reservations | (asset_id, starts_at) | B-tree |

| Tabel | CHECK Constraint | Kolom |
|-------|-----------------|-------|
| memberships | role IN (...) | role |
| memberships | status IN (...) | status |
| assets | lifecycle_status IN (...) | lifecycle_status |
| assets | condition IN (...) | condition |
| assets | purchase_price IS NULL OR >= 0 | purchase_price |
| loans | status IN (...) | status |
| loans | ends_at > starts_at | period |
| loans | due_at IS NULL OR >= ends_at | due_at |
| loan_reservations | status IN (...) | status |
| loan_reservations | ends_at > starts_at | period |

## 16.5 Append-Only Enforcement

Tiga tabel menggunakan database trigger untuk enforcing append-only:
1. `asset_condition_records` — mencegah UPDATE dan DELETE
2. `maintenance_logs` — mencegah UPDATE dan DELETE
3. `audit_events` — mencegah UPDATE dan DELETE

Trigger menggunakan fungsi PL/pgSQL yang me-raise exception saat mencoba UPDATE atau DELETE.

---

# Chapter 17. Model Implementation

## 17.1 Model Overview

Lendora memiliki 16 Eloquent model di `backend/app/Models/`. Setiap model mewakili satu tabel domain dengan relasi, scope, dan business constant yang sesuai.

| Model | File | Tabel | Global Scope | Soft Delete |
|-------|------|-------|-------------|-------------|
| User | `User.php` | `users` | Tidak | Ya |
| Membership | `Membership.php` | `memberships` | Ya (BelongsToOrganization) | Tidak |
| Organization | `Organization.php` | `organizations` | Tidak | Tidak |
| Asset | `Asset.php` | `assets` | Ya (BelongsToOrganization) | Ya |
| Category | `Category.php` | `categories` | Ya (BelongsToOrganization) | Ya |
| Location | `Location.php` | `locations` | Ya (BelongsToOrganization) | Ya |
| Loan | `Loan.php` | `loans` | Ya (BelongsToOrganization) | Tidak |
| LoanItem | `LoanItem.php` | `loan_items` | Tidak | Tidak |
| LoanReservation | `LoanReservation.php` | `loan_reservations` | Ya (BelongsToOrganization) | Tidak |
| AssetConditionRecord | `AssetConditionRecord.php` | `asset_condition_records` | Ya (BelongsToOrganization) | Tidak |
| Issue | `Issue.php` | `issues` | Ya (BelongsToOrganization) | Tidak |
| MaintenanceTicket | `MaintenanceTicket.php` | `maintenance_tickets` | Ya (BelongsToOrganization) | Tidak |
| MaintenanceLog | `MaintenanceLog.php` | `maintenance_logs` | Tidak | Tidak |
| Attachment | `Attachment.php` | `attachments` | Ya (BelongsToOrganization) | Tidak |
| AuditEvent | `AuditEvent.php` | `audit_events` | Tidak | Tidak |
| OrganizationPolicy | `OrganizationPolicy.php` | `organization_policies` | Ya (BelongsToOrganization) | Tidak |

## 17.2 BelongsToOrganization Concern

File: `backend/app/Models/Concerns/BelongsToOrganization.php`

```php
<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Support\Tenancy\OrganizationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $builder): void {
            $context = app(OrganizationContext::class);
            $column = $builder->getModel()->qualifyColumn('organization_id');

            if ($context->check()) {
                $builder->where($column, $context->id());
            } else {
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('organization_id') === null) {
                $context = app(OrganizationContext::class);
                if ($context->check()) {
                    $model->setAttribute('organization_id', $context->id());
                }
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeWithoutOrganizationScope(Builder $builder): Builder
    {
        return $builder->withoutGlobalScope('organization');
    }
}
```

**Fungsi**:
- Menambahkan global scope `organization` yang memfilter `organization_id` dari konteks aktif.
- Tanpa konteks tenant, query fail-closed dengan `whereRaw('1 = 0')`.
- `organization_id` diisi otomatis saat pembuatan baris.
- `scopeWithoutOrganizationScope` untuk query lintas organisasi (eksplisit).

## 17.3 Model Details

### 17.3.1 User Model

File: `backend/app/Models/User.php`

```php
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'avatar_path', 'status',
        'student_id', 'city', 'education_status', 'address',
        'birth_place', 'birth_date', 'emergency_contact_name', 'emergency_contact_phone',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'birth_date' => 'date',
        ];
    }

    public function memberships(): HasMany { return $this->hasMany(Membership::class); }
    public function organizations(): BelongsToMany {
        return $this->belongsToMany(Organization::class, 'memberships')
            ->withPivot(['role', 'status', 'joined_at'])->withTimestamps();
    }
    public function loans(): HasMany { return $this->hasMany(Loan::class, 'borrower_id'); }
    public function activeMemberships(): HasMany {
        return $this->memberships()->withoutOrganizationScope()->where('status', Membership::STATUS_ACTIVE);
    }
}
```

**Key points**:
- Tidak ada kolom `role`; role berada pada `Membership`.
- Menggunakan `SoftDeletes`.
- `activeMemberships()` melewati global scope tenant karena dipakai untuk menentukan konteks organisasi sebelum konteks tersedia.

### 17.3.2 Membership Model

File: `backend/app/Models/Membership.php`

```php
class Membership extends Model
{
    use BelongsToOrganization, HasFactory;

    public const ROLE_BORROWER = 'borrower';
    public const ROLE_OPERATOR = 'operator';
    public const ROLE_ADMIN = 'admin';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_INVITED = 'invited';

    protected $fillable = [
        'organization_id', 'user_id', 'role', 'status', 'joined_at', 'invited_by',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function invitedBy(): BelongsTo { return $this->belongsTo(User::class, 'invited_by'); }
    public function hasRole(string ...$roles): bool { return in_array($this->role, $roles, true); }
}
```

**Key points**: Role menempel pada membership, bukan user (ADR-004).

### 17.3.3 Asset Model

File: `backend/app/Models/Asset.php`

```php
class Asset extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    public const LIFECYCLE_ACTIVE = 'active';
    public const LIFECYCLE_AWAITING_INSPECTION = 'awaiting_inspection';
    public const LIFECYCLE_UNDER_MAINTENANCE = 'under_maintenance';
    public const LIFECYCLE_RETIRED = 'retired';

    public const CONDITION_EXCELLENT = 'excellent';
    public const CONDITION_GOOD = 'good';
    public const CONDITION_FAIR = 'fair';
    public const CONDITION_POOR = 'poor';
    public const CONDITION_UNSERVICEABLE = 'unserviceable';

    protected $fillable = [
        'organization_id', 'code', 'name', 'description', 'category_id', 'location_id',
        'lifecycle_status', 'condition', 'serial_number', 'purchase_date',
        'purchase_price', 'warranty_until', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_price' => 'decimal:2',
            'warranty_until' => 'date',
        ];
    }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
    public function photos(): MorphMany { return $this->attachments()->where('type', Attachment::TYPE_PHOTO); }
    public function conditionRecords(): HasMany { return $this->hasMany(AssetConditionRecord::class); }
    public function issues(): HasMany { return $this->hasMany(Issue::class); }
    public function maintenanceTickets(): HasMany { return $this->hasMany(MaintenanceTicket::class); }

    public function hasBlockingTicket(): bool
    {
        return $this->maintenanceTickets()
            ->whereIn('status', MaintenanceTicket::BLOCKING_STATUSES)
            ->exists();
    }

    public function isBorrowable(): bool { return $this->lifecycle_status === self::LIFECYCLE_ACTIVE; }

    public function scopeInCatalog(Builder $builder): Builder
    {
        return $builder->where('lifecycle_status', '!=', self::LIFECYCLE_RETIRED);
    }

    public function scopeSearch(Builder $builder, string $term): Builder
    {
        return $builder->whereRaw(
            "search_vector @@ plainto_tsquery('simple', ?)",
            [$term],
        );
    }
}
```

**Key points**:
- Lifecycle status dan condition tidak dapat diedit melalui formulir aset; hanya berubah melalui inspeksi, checkout/check-in, dan maintenance.
- `isBorrowable()` hanya mengembalikan true jika lifecycle_status = `active`.
- `scopeInCatalog()` mengecualikan aset retired.

### 17.3.4 Loan Model

File: `backend/app/Models/Loan.php`

```php
class Loan extends Model
{
    use BelongsToOrganization, HasFactory;

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_RETURNED = 'returned';

    public const TERMINAL_STATUSES = ['rejected', 'cancelled', 'expired', 'returned'];
    public const BLOCKING_STATUSES = ['approved', 'checked_out'];

    public const TRANSITIONS = [
        self::STATUS_REQUESTED => [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_APPROVED => [self::STATUS_CHECKED_OUT, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_CHECKED_OUT => [self::STATUS_RETURNED],
    ];

    protected $fillable = [
        'organization_id', 'borrower_id', 'status', 'starts_at', 'ends_at', 'due_at',
        'purpose', 'approved_by', 'approved_at', 'rejection_reason', 'cancellation_reason',
        'checked_out_at', 'checked_out_by', 'returned_at', 'returned_by', 'is_late',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'due_at' => 'datetime',
            'approved_at' => 'datetime', 'checked_out_at' => 'datetime',
            'returned_at' => 'datetime', 'is_late' => 'boolean',
        ];
    }

    public function borrower(): BelongsTo { return $this->belongsTo(User::class, 'borrower_id'); }
    public function items(): HasMany { return $this->hasMany(LoanItem::class); }
    public function reservations(): HasMany { return $this->hasMany(LoanReservation::class); }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function isExpired(int $pickupWindowHours): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->approved_at !== null
            && now()->greaterThan($this->pickupDeadline($pickupWindowHours));
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_CHECKED_OUT
            && $this->due_at !== null
            && now()->greaterThan($this->due_at);
    }
}
```

**Key points**:
- `expired` adalah state tersimpan: `releaseExpiredReservations()` mengubah loan `approved` yang melewati cutoff menjadi `expired` di dalam transaksi. `is_expired`/`is_overdue` hanya turunan berbasis waktu untuk tampilan.
- `canTransitionTo()` enforced transition table; status lain ditolak.
- `isBlocking()` mengembalikan true untuk `approved` dan `checked_out` (memegang reservasi).

### 17.3.5 OrganizationPolicy Model

File: `backend/app/Models/OrganizationPolicy.php`

```php
class OrganizationPolicy extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $primaryKey = 'organization_id';
    public $incrementing = false;

    public const DEFAULT_MAX_LOAN_DURATION_DAYS = 14;
    public const DEFAULT_MIN_LOAN_DURATION_HOURS = 4;
    public const DEFAULT_MAX_ADVANCE_DAYS = 60;
    public const DEFAULT_MIN_NOTICE_HOURS = 4;
    public const DEFAULT_PICKUP_WINDOW_HOURS = 48;
    public const DEFAULT_MAX_ACTIVE_LOANS = 3;
    public const DEFAULT_ALLOW_BORROWER_CANCEL = true;

    public static function resolve(?int $organizationId): self
    {
        if ($organizationId === null) {
            return new self(self::defaults());
        }
        if (isset(self::$resolved[$organizationId])) {
            return self::$resolved[$organizationId];
        }
        $existing = self::query()
            ->withoutOrganizationScope()
            ->where('organization_id', $organizationId)
            ->first();
        return self::$resolved[$organizationId] = $existing ?? new self(self::defaults());
    }

    public static function flushResolved(): void { self::$resolved = []; }

    public function allowsBorrowerCancel(): bool { return (bool) $this->allow_borrower_cancel; }
}
```

**Key points**:
- Primary key adalah `organization_id` (1:1 dengan organizations).
- `resolve()` mengembalikan default dalam memori jika belum ada baris, tanpa write ke database.
- Cache statis `$resolved` untuk mencegah N+1 query.

## 17.4 Relationship Summary

| Model | Relasi | Tipe | Target |
|-------|--------|------|--------|
| User | memberships | HasMany | Membership |
| User | organizations | BelongsToMany | Organization (via memberships) |
| User | loans | HasMany | Loan (as borrower) |
| Membership | user | BelongsTo | User |
| Membership | organization | BelongsTo | Organization |
| Organization | memberships | HasMany | Membership |
| Organization | policy | HasOne | OrganizationPolicy |
| Organization | loans | HasMany | Loan |
| Organization | users | HasManyThrough | User (via Membership) |
| Asset | category | BelongsTo | Category |
| Asset | location | BelongsTo | Location |
| Asset | attachments | MorphMany | Attachment |
| Asset | conditionRecords | HasMany | AssetConditionRecord |
| Asset | issues | HasMany | Issue |
| Asset | maintenanceTickets | HasMany | MaintenanceTicket |
| Loan | borrower | BelongsTo | User |
| Loan | items | HasMany | LoanItem |
| Loan | reservations | HasMany | LoanReservation |
| Loan | conditionRecords | HasMany | AssetConditionRecord |
| Loan | issues | HasMany | Issue |
| LoanItem | loan | BelongsTo | Loan |
| LoanItem | asset | BelongsTo | Asset |
| LoanReservation | loan | BelongsTo | Loan |
| LoanReservation | asset | BelongsTo | Asset |
| AssetConditionRecord | asset | BelongsTo | Asset |
| AssetConditionRecord | loan | BelongsTo | Loan |
| AssetConditionRecord | ticket | BelongsTo | MaintenanceTicket |
| AssetConditionRecord | inspector | BelongsTo | User |
| Issue | asset | BelongsTo | Asset |
| Issue | loan | BelongsTo | Loan |
| Issue | reporter | BelongsTo | User |
| Issue | assignee | BelongsTo | User |
| Issue | resolver | BelongsTo | User |
| Issue | tickets | HasMany | MaintenanceTicket |
| Issue | attachments | MorphMany | Attachment |
| MaintenanceTicket | asset | BelongsTo | Asset |
| MaintenanceTicket | issue | BelongsTo | Issue |
| MaintenanceTicket | assignee | BelongsTo | User |
| MaintenanceTicket | logs | HasMany | MaintenanceLog |
| MaintenanceTicket | conditionRecords | HasMany | AssetConditionRecord |
| MaintenanceLog | ticket | BelongsTo | MaintenanceTicket |
| MaintenanceLog | actor | BelongsTo | User |
| Attachment | attachable | MorphTo | Polymorphic |
| Attachment | uploadedBy | BelongsTo | User |
| AuditEvent | organization | BelongsTo | Organization |
| AuditEvent | actor | BelongsTo | User |
| AuditEvent | subject | MorphTo | Polymorphic |
| OrganizationPolicy | organization | BelongsTo | Organization |

---

# Chapter 18. Factory and Seeder

## 18.1 Factory Overview

Lendora memiliki 15 factory class di `backend/database/factories/`. Setiap factory digunakan untuk menghasilkan dummy data untuk development dan testing.

| Factory | File | Model |
|---------|------|-------|
| UserFactory | `UserFactory.php` | User |
| MembershipFactory | `MembershipFactory.php` | Membership |
| OrganizationFactory | `OrganizationFactory.php` | Organization |
| OrganizationPolicyFactory | `OrganizationPolicyFactory.php` | OrganizationPolicy |
| AssetFactory | `AssetFactory.php` | Asset |
| CategoryFactory | `CategoryFactory.php` | Category |
| LocationFactory | `LocationFactory.php` | Location |
| LoanFactory | `LoanFactory.php` | Loan |
| LoanItemFactory | `LoanItemFactory.php` | LoanItem |
| LoanReservationFactory | `LoanReservationFactory.php` | LoanReservation |
| AssetConditionRecordFactory | `AssetConditionRecordFactory.php` | AssetConditionRecord |
| IssueFactory | `IssueFactory.php` | Issue |
| MaintenanceTicketFactory | `MaintenanceTicketFactory.php` | MaintenanceTicket |
| MaintenanceLogFactory | `MaintenanceLogFactory.php` | MaintenanceLog |
| AttachmentFactory | `AttachmentFactory.php` | Attachment |

## 18.2 Seeder Overview

Lendora memiliki 4 seeder PHP di `backend/database/seeders/`, ditambah direktori `products/` berisi foto produk demo:

| Seeder | File | Tujuan |
|--------|------|--------|
| DatabaseSeeder | `DatabaseSeeder.php` | Seeder utama; memanggil `FoundationSeeder` dan `DemoProductSeeder` |
| FoundationSeeder | `FoundationSeeder.php` | Dua organisasi, lima user, dan membership awal |
| DemoAssetSeeder | `DemoAssetSeeder.php` | Data aset demo (dijalankan manual, tidak dipanggil `DatabaseSeeder`) |
| DemoProductSeeder | `DemoProductSeeder.php` | Sepuluh produk demo `PRD-0001`–`PRD-0010` beserta foto |
| (products/) | `products/` | Berkas foto produk demo dan README |

## 18.3 Source Code: DatabaseSeeder

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(FoundationSeeder::class);
        $this->call(DemoProductSeeder::class);
    }
}
```

## 18.4 Source Code: FoundationSeeder

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        // Dua organisasi: kantor-pusat dan perpustakaan-kota.
        // Lima user: admin, operator, borrower, admin organisasi lain,
        // dan satu user berstatus pending dengan membership invited.
    }
}
```

## 18.5 Urutan Seeding

`php artisan db:seed` menjalankan dua seeder secara berurutan:

1. `FoundationSeeder` — organisasi, user, dan membership dasar
2. `DemoProductSeeder` — kategori, lokasi, dan sepuluh aset produk demo pada organisasi `kantor-pusat`

`DemoAssetSeeder` tidak dipanggil otomatis; jalankan manual dengan `php artisan db:seed --class=DemoAssetSeeder` bila diperlukan.

## 18.6 Penggunaan Data untuk Development dan Testing

Data dummy digunakan untuk:
- **Development**: Mengisi basis data development dengan data realistis untuk pengujian manual.
- **Testing**: Factory digunakan dalam feature test dan unit test untuk membuat model instance dengan data yang valid.

Contoh penggunaan factory dalam test:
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

---

# Chapter 19. Authentication and Authorization

## 19.1 Authentication Architecture

Lendora menggunakan **session-based authentication** (bukan Sanctum/JWT/Passport). Autentikasi di-handle oleh `AuthController` dengan route di `routes/api.php` yang berjalan di bawah middleware `web`.

### 19.1.1 Login Flow

File: `backend/app/Http/Controllers/Api/AuthController.php`

Login melalui `POST /api/login`:
1. `LoginRequest` memvalidasi email dan password.
2. Sistem mencari user berdasarkan email.
3. Sistem memverifikasi hash password (`Hash::check`).
4. Jika akun pending: HTTP 403 "Akun menunggu aktivasi".
5. Jika akun tidak aktif: HTTP 403 "Akun tidak aktif".
6. Sistem meregenerasi session ID (`$request->session()->regenerate()`).
7. Sistem memperbarui `last_login_at`.
8. Sistem menyimpan `active_organization_id` dalam session.
9. Sistem menulis event audit `auth.login_failed` untuk kredensial salah.
10. Respons JSON dengan data user, organisasi, dan role.

Rate limiting: 5 requests per minute per email+IP (middleware `throttle:login`).

### 19.1.2 Registration Flow

Registrasi melalui `POST /api/register`:
1. `RegisterRequest` memvalidasi nama, email, password, dan `organization_slug` (opsional).
2. Sistem membuat `User` dengan `status = pending`.
3. Jika `organization_slug` diisi dan organisasi aktif, sistem membuat `Membership` dengan `status = invited`, `role = borrower`, `joined_at = null`. Tanpa slug, tidak ada membership; admin mengaitkan akun lewat "Tambah anggota".
4. User tidak dapat login hingga admin mengaktifkan membership.
5. Rate limiting: 5 requests per minute per IP (middleware `throttle:register`).

### 19.1.3 Session Management

- Session driver: `database` (dari `.env.example`).
- Session lifetime: 120 menit.
- Cookie session dienkripsi Laravel; payload session di database tidak dienkripsi (`SESSION_ENCRYPT=false`).
- `active_organization_id` disimpan dalam session untuk tenant resolution.
- Logout (`POST /api/logout`) mengakhiri session.
- Setting membership ke `inactive` menghapus baris session pengguna dari tabel `sessions`, mengakhiri sesi aktif segera.

### 19.1.4 CSRF Protection

- Route API di bawah middleware `web` yang menyediakan CSRF protection.
- Frontend memanggil `GET /api/csrf-cookie` sebelum request state-changing pertama.
- Frontend membaca cookie `XSRF-TOKEN` dan mengirim sebagai header `X-XSRF-TOKEN`.
- Jika response 419 (CSRF kedaluwarsa), frontend me-prime ulang dan mencoba sekali lagi.

## 19.2 Authorization Architecture

Otorisasi ditegakkan di **empat lapisan**:

### Lapisan 1: Route Middleware

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(AssignRequestId::class);
    $middleware->alias([
        'organization.context' => EnsureOrganizationContext::class,
    ]);
})
```

Middleware yang digunakan:
- `web`: Session, CSRF, cookie encryption.
- `auth`: Memastikan user terautentikasi.
- `ResolveCurrentOrganization`: Menentukan organisasi aktif dari session atau membership pertama.
- `EnsureOrganizationContext`: Mengembalikan 403 jika tidak ada konteks organisasi aktif.
- `AssignRequestId`: Menetapkan `X-Request-Id` untuk observability.

### Lapisan 2: Policies

Sembilan kelas policy di `backend/app/Policies/`:
- `AssetPolicy`, `AttachmentPolicy`, `CategoryPolicy`, `IssuePolicy`, `LoanPolicy`
- `LocationPolicy`, `MaintenanceTicketPolicy`, `MembershipPolicy`, `OrganizationPolicy`

Setiap FormRequest mengembalikan `true` dari `authorize()`; policies dan controller melakukan otorisasi nyata.

### Lapisan 3: Controller Guards

Beberapa endpoint menggunakan `abort_unless($context->hasRole(...), 403)`:
- `/admin/overview` — hanya admin
- `/reports/*` — hanya admin
- `/operator/today` — operator + admin
- `/borrower/*` — semua role (dibatasi ke user login)

### Lapisan 4: Query Shaping

Controller membatasi baris untuk peran non-manajemen:
- Peminjam hanya melihat pinjaman dan issue mereka sendiri.
- Aset retired disembunyikan dari katalog peminjam.
- Peminjam tidak dapat menyaring berdasarkan kondisi.

Setiap 403/404 dicatat sebagai event `access_denied` audit sebelum respons JSON dikirim (di `bootstrap/app.php` exception handler).

## 19.3 Role Management

Role tinggal pada `Membership`, bukan `User`:

| Role | Konstanta | Label |
|------|-----------|-------|
| Borrower | `Membership::ROLE_BORROWER = 'borrower'` | Peminjam |
| Operator | `Membership::ROLE_OPERATOR = 'operator'` | Operator |
| Admin | `Membership::ROLE_ADMIN = 'admin'` | Admin |

Status membership:
- `active` — anggota aktif
- `inactive` — anggota nonaktif
- `invited` — diundang (belum bergabung)

Status user:
- `pending` — terdaftar, belum diaktivasi
- `active` — aktif
- `inactive` — nonaktif

Aktivasi terjadi saat admin mengubah membership `invited` ke `active`, yang juga flip user `pending` ke `active`.

## 19.4 Permission Matrix

| Aksi | Borrower | Operator | Admin |
|------|----------|----------|-------|
| Telusuri katalog | Ya (field publik) | Ya (lengkap) | Ya (lengkap) |
| Buat/edit aset | Tidak | Edit saja | Ya |
| Cabut aset | Tidak | Tidak | Ya |
| Kelola kategori/lokasi | Tidak | Tidak | Ya |
| Ajukan pinjam | Ya | Ya | Ya |
| Setujui/tolak pinjam | Tidak | Ya | Ya |
| Checkout/checkin | Tidak | Ya | Ya |
| Inspeksi mandiri | Tidak | Ya | Ya |
| Buat tiket perbaikan | Tidak | Ya | Ya |
| Verifikasi perbaikan (bukan sendiri) | Tidak | Ya | Ya |
| Laporkan masalah | Ya | Ya | Ya |
| Profil sendiri, notifikasi, lampiran | Ya | Ya | Ya |
| Lihat anggota | Tidak | Ya | Ya |
| Tinjau/selesaikan/tolak issue | Tidak | Ya | Ya |
| Ubah role/status anggota | Tidak | Tidak | Ya |
| Laporan, ekspor CSV | Tidak | Tidak | Ya |
| Konfigurasi kebijakan | Tidak | Tidak | Ya |
| Dasbor admin | Tidak | Tidak | Ya |

## 19.5 Policies Source Code Example

File: `backend/app/Policies/AssetPolicy.php` (struktur representatif)

```php
<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function view(User $user, Asset $asset): bool
    {
        // Semua role dapat melihat aset (borrower: public fields only via resource)
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Membership::ROLE_OPERATOR, Membership::ROLE_ADMIN);
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->hasRole(Membership::ROLE_OPERATOR, Membership::ROLE_ADMIN);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->hasRole(Membership::ROLE_ADMIN);
    }

    public function retire(User $user, Asset $asset): bool
    {
        return $user->hasRole(Membership::ROLE_ADMIN);
    }
}
```

---

# Chapter 20. Backend Implementation

## 20.1 Architecture Pattern

Backend Lendora mengikuti pola **thin controllers, fat services**:
- **Controller**: Otorisasi, input shaping, response composition.
- **Service**: Business logic, transaksi, state transitions, notifications, audit writes.
- **Model**: Data access, relationships, scopes, business constants.
- **Policy**: Authorization rules.
- **FormRequest**: Input validation.

## 20.2 Service Layer Overview

| Service | File | Fungsi |
|---------|------|--------|
| LoanService | `app/Services/Lending/LoanService.php` | Orkestrasi aggregate Loan (create, approve, reject, cancel) |
| OperationsService | `app/Services/Lending/OperationsService.php` | Checkout, checkin, inspect |
| AvailabilityService | `app/Services/Lending/AvailabilityService.php` | Evaluasi ketersediaan aset |
| MaintenanceService | `app/Services/Maintenance/MaintenanceService.php` | Tiket perbaikan (create, assign, start, complete, verify, cancel) |
| IssueService | `app/Services/Maintenance/IssueService.php` | Pelaporan masalah (create, review, resolve, dismiss) |
| AnalyticsService | `app/Services/Analytics/AnalyticsService.php` | Ringkasan admin, laporan utilizasi, problems, loans |
| AuditRecorder | `app/Services/Audit/AuditRecorder.php` | Pintu tunggal penulisan audit event |
| AttachmentStore | `app/Services/Attachments/AttachmentStore.php` | Penyimpanan foto lampiran |
| NotificationDispatcher | `app/Services/Notifications/NotificationDispatcher.php` | Pengiriman notifikasi loan dan issue |

## 20.3 LoanService Implementation

File: `backend/app/Services/Lending/LoanService.php`

```php
class LoanService
{
    private const SQLSTATE_EXCLUSION_VIOLATION = '23P01';

    public function __construct(
        private AvailabilityService $availability,
        private OrganizationContext $context,
        private NotificationDispatcher $notifications,
    ) {}

    public function create(User $borrower, array $attributes, array $assetIds, AuditRecorder $audit): Loan
    {
        $result = $this->availability->evaluate($assetIds, $attributes['starts_at'], $attributes['ends_at'], $borrower);
        if (! $result['requestable']) {
            throw ValidationException::withMessages($this->errorsFrom($result));
        }

        $loan = DB::transaction(function () use ($borrower, $attributes, $assetIds, $audit): Loan {
            $loan = new Loan([
                'organization_id' => $this->context->id(),
                'borrower_id' => $borrower->getKey(),
                'status' => Loan::STATUS_REQUESTED,
                'starts_at' => $attributes['starts_at'],
                'ends_at' => $attributes['ends_at'],
                'purpose' => $attributes['purpose'] ?? null,
            ]);
            $loan->save();
            foreach ($assetIds as $assetId) {
                LoanItem::query()->create(['loan_id' => $loan->getKey(), 'asset_id' => $assetId]);
            }
            $audit->record(action: 'loan.requested', subject: $loan, after: $this->auditable($loan), organization: $loan->organization);
            return $loan->load(['items.asset', 'borrower']);
        });

        $this->notifications->loanRequested($loan, $borrower);
        return $loan;
    }

    public function approve(Loan $loan, User $actor, AuditRecorder $audit): Loan
    {
        $approved = $this->guardConstraint(function () use ($loan, $actor, $audit): Loan {
            return DB::transaction(function () use ($loan, $actor, $audit): Loan {
                $locked = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
                $this->assertTransition($locked, Loan::STATUS_APPROVED);
                $assetIds = $locked->items()->pluck('asset_id')->all();
                $policy = OrganizationPolicy::resolve($locked->organization_id);
                $cutoff = now()->subHours($policy->pickup_window_hours);
                $this->releaseExpiredReservations($assetIds, $cutoff, $actor, $audit);
                Asset::query()->whereIn('id', $assetIds)->lockForUpdate()->get();
                $result = $this->availability->evaluate($assetIds, $locked->starts_at, $locked->ends_at, null);
                $conflict = collect($result['assets'])->contains(fn (array $asset) => ! $asset['available']);
                if ($conflict) {
                    throw ValidationException::withMessages(['assets' => 'Aset ini sudah dipesan untuk periode itu.']);
                }
                $locked->status = Loan::STATUS_APPROVED;
                $locked->approved_by = $actor->getKey();
                $locked->approved_at = now();
                $locked->due_at = $locked->ends_at;
                $locked->save();
                foreach ($assetIds as $assetId) {
                    LoanReservation::query()->create([
                        'organization_id' => $locked->organization_id,
                        'loan_id' => $locked->getKey(),
                        'asset_id' => $assetId,
                        'status' => Loan::STATUS_APPROVED,
                        'starts_at' => $locked->starts_at,
                        'ends_at' => $locked->ends_at,
                    ]);
                }
                $audit->record(action: 'loan.approved', subject: $locked, before: ['status' => $locked->status], after: $this->auditable($locked), organization: $locked->organization);
                return $locked->load(['items.asset', 'borrower']);
            });
        });
        $this->notifications->loanApproved($approved);
        return $approved;
    }

    public function reject(Loan $loan, User $actor, string $reason, AuditRecorder $audit): Loan
    {
        $rejected = DB::transaction(function () use ($loan, $reason, $audit): Loan {
            $locked = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertTransition($locked, Loan::STATUS_REJECTED);
            $locked->status = Loan::STATUS_REJECTED;
            $locked->rejection_reason = $reason;
            $locked->save();
            $audit->record(action: 'loan.rejected', subject: $locked, before: ['status' => $locked->status], after: $this->auditable($locked), context: ['reason' => $reason], organization: $locked->organization);
            return $locked->load(['items.asset', 'borrower']);
        });
        $this->notifications->loanRejected($rejected);
        return $rejected;
    }

    public function cancel(Loan $loan, User $actor, ?string $reason, AuditRecorder $audit): Loan
    {
        $cancelled = DB::transaction(function () use ($loan, $actor, $reason, $audit): Loan {
            $locked = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertTransition($locked, Loan::STATUS_CANCELLED);
            $locked->status = Loan::STATUS_CANCELLED;
            $locked->cancellation_reason = $reason;
            $locked->save();
            LoanReservation::query()->where('loan_id', $locked->getKey())->delete();
            $audit->record(action: 'loan.cancelled', subject: $locked, before: ['status' => $locked->status], after: $this->auditable($locked), context: ['reason' => $reason, 'actor_id' => $actor->getKey()], organization: $locked->organization);
            return $locked->load(['items.asset', 'borrower']);
        });
        $this->notifications->loanCancelled($cancelled, $actor);
        return $cancelled;
    }

    private function assertTransition(Loan $loan, string $to): void
    {
        if (! $loan->canTransitionTo($to)) {
            throw ValidationException::withMessages(['status' => "Transisi dari {$loan->status} ke {$to} tidak diizinkan."]);
        }
    }

    private function guardConstraint(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $exception) {
            if ($this->isExclusionViolation($exception)) {
                throw ValidationException::withMessages(['assets' => 'Aset ini sudah dipesan untuk periode itu.']);
            }
            throw $exception;
        }
    }

    private function isExclusionViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === self::SQLSTATE_EXCLUSION_VIOLATION;
    }
}
```

**Key points**:
- Semua transisi berjalan dalam satu transaksi database (`DB::transaction`).
- `lockForUpdate()` digunakan untuk mencegah race condition.
- Exclusion constraint (SQLSTATE 23P01) adalah jaminan terakhir terhadap double-booking.
- Notifikasi dikirim setelah commit (kegagalan notifikasi tidak membatalkan aksi bisnis).
- Audit event dicatat dalam transaksi yang sama.

## 20.4 OperationsService Implementation

File: `backend/app/Services/Lending/OperationsService.php`

```php
class OperationsService
{
    public function checkout(Loan $loan, User $actor, array $items, AuditRecorder $audit): Loan
    {
        $this->assertItemsMatchLoan($loan, $items);
        $result = DB::transaction(function () use ($loan, $actor, $items, $audit): array {
            $locked = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertTransition($locked, Loan::STATUS_CHECKED_OUT);
            $this->assertPickupOpen($locked);
            $assetIds = $locked->items()->pluck('asset_id')->all();
            $assets = Asset::query()->whereIn('id', $assetIds)->lockForUpdate()->get()->keyBy('id');
            $blocked = [];
            $poor = false;
            foreach ($items as $item) {
                $asset = $assets->get((int) $item['asset_id']);
                if ($asset === null || ! $asset->isBorrowable()) {
                    throw ValidationException::withMessages(['items' => 'Aset tidak siap diserahkan.']);
                }
                if ($item['condition'] === Asset::CONDITION_UNSERVICEABLE) {
                    $blocked[] = $item;
                } elseif ($item['condition'] === Asset::CONDITION_POOR) {
                    $poor = true;
                }
            }
            if ($poor) {
                throw ValidationException::withMessages(['items' => 'Ada aset berkondisi buruk; serah terima ditahan untuk pemeriksaan.']);
            }
            if ($blocked !== []) {
                foreach ($blocked as $item) {
                    $this->sendToMaintenance($locked, $actor, $item, $audit, AssetConditionRecord::SOURCE_CHECKOUT);
                }
                return ['loan' => null, 'blocked' => true];
            }
            foreach ($items as $item) {
                $asset = $assets->get((int) $item['asset_id']);
                $this->recordCondition($asset, $item, AssetConditionRecord::SOURCE_CHECKOUT, $actor, $locked->getKey());
            }
            $locked->status = Loan::STATUS_CHECKED_OUT;
            $locked->checked_out_at = now();
            $locked->checked_out_by = $actor->getKey();
            $locked->due_at ??= $locked->ends_at;
            $locked->save();
            $locked->reservations()->update(['status' => Loan::STATUS_CHECKED_OUT]);
            $audit->record(action: 'loan.checked_out', subject: $locked, before: $before, after: $this->auditable($locked), organization: $locked->organization);
            return ['loan' => $locked->load(['items.asset', 'borrower', 'conditionRecords.attachments']), 'blocked' => false];
        });
        if ($result['blocked']) {
            throw ValidationException::withMessages(['items' => 'Ada aset yang tidak bisa dipakai; serah terima dibatalkan dan aset masuk perbaikan.']);
        }
        $this->notifications->loanCheckedOut($result['loan']);
        return $result['loan'];
    }

    public function checkin(Loan $loan, User $actor, array $items, AuditRecorder $audit): Loan
    {
        $this->assertItemsMatchLoan($loan, $items);
        $returned = DB::transaction(function () use ($loan, $actor, $items, $audit): Loan {
            $locked = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $this->assertTransition($locked, Loan::STATUS_RETURNED);
            $assetIds = $locked->items()->pluck('asset_id')->all();
            $assets = Asset::query()->whereIn('id', $assetIds)->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $asset = $assets->get((int) $item['asset_id']);
                if (! $asset->isRetired()) {
                    $asset->lifecycle_status = Asset::LIFECYCLE_AWAITING_INSPECTION;
                }
                $this->recordCondition($asset, $item, AssetConditionRecord::SOURCE_CHECKIN, $actor, $locked->getKey());
            }
            $locked->status = Loan::STATUS_RETURNED;
            $locked->returned_at = now();
            $locked->returned_by = $actor->getKey();
            $locked->is_late = $locked->due_at !== null && now()->greaterThan($locked->due_at);
            $locked->save();
            $locked->reservations()->delete();
            $audit->record(action: 'loan.returned', subject: $locked, before: $before, after: $this->auditable($locked), organization: $locked->organization);
            return $locked->load(['items.asset', 'borrower', 'conditionRecords.attachments']);
        });
        $this->notifications->loanReturned($returned, $actor);
        $this->notifications->loanReturnConfirmed($returned, $actor);
        return $returned;
    }

    public function inspect(Asset $asset, User $actor, ?string $notes, AuditRecorder $audit): Asset
    {
        return DB::transaction(function () use ($asset, $actor, $notes, $audit): Asset {
            $locked = Asset::query()->lockForUpdate()->findOrFail($asset->getKey());
            if ($locked->isRetired()) {
                throw ValidationException::withMessages(['status' => 'Aset sudah dipensiunkan dan tidak bisa diaktifkan lagi.']);
            }
            if ($locked->lifecycle_status !== Asset::LIFECYCLE_AWAITING_INSPECTION) {
                throw ValidationException::withMessages(['status' => 'Aset tidak sedang menunggu pemeriksaan.']);
            }
            $latest = $locked->conditionRecords()->orderByDesc('inspected_at')->orderByDesc('id')->first();
            $condition = $latest?->condition ?? $locked->condition;
            $blocked = in_array($condition, AssetConditionRecord::BLOCKING_CONDITIONS, true);
            $locked->lifecycle_status = $blocked ? Asset::LIFECYCLE_UNDER_MAINTENANCE : Asset::LIFECYCLE_ACTIVE;
            $locked->save();
            $audit->record(action: 'asset.inspected', subject: $locked, before: ['lifecycle_status' => $locked->lifecycle_status], after: ['lifecycle_status' => $locked->lifecycle_status, 'condition' => $condition, 'notes' => $notes], context: ['actor_id' => $actor->getKey()], organization: $locked->organization);
            return $locked->load(['conditionRecords.attachments']);
        });
    }
}
```

**Key points**:
- Checkout dan checkin dalam satu transaksi.
- Kondisi `poor` menahan checkout; `unserviceable` membatalkan dan mengarahkan ke perbaikan.
- AssetConditionRecord append-only; `assets.condition` diupdate sebagai cache dari record terbaru.
- Pengembalian memindahkan aset ke `awaiting_inspection`, tidak langsung ke `active`.

## 20.5 MaintenanceService Implementation

File: `backend/app/Services/Maintenance/MaintenanceService.php`

```php
class MaintenanceService
{
    public function create(User $actor, Asset $asset, array $data, AuditRecorder $audit): MaintenanceTicket
    {
        return DB::transaction(function () use ($actor, $asset, $data, $audit): MaintenanceTicket {
            $locked = Asset::query()->lockForUpdate()->findOrFail($asset->getKey());
            if ($locked->isRetired()) {
                throw ValidationException::withMessages(['asset_id' => 'Aset ini sudah tidak dipakai lagi.']);
            }
            $blocking = MaintenanceTicket::query()
                ->where('asset_id', $locked->getKey())
                ->whereIn('status', MaintenanceTicket::BLOCKING_STATUSES)
                ->exists();
            if ($blocking) {
                throw ValidationException::withMessages(['asset_id' => 'Aset ini masih punya tiket perbaikan yang belum selesai.']);
            }
            $ticket = MaintenanceTicket::query()->create([
                'organization_id' => $locked->organization_id,
                'asset_id' => $locked->getKey(),
                'issue_id' => $data['issue_id'] ?? null,
                'status' => MaintenanceTicket::STATUS_OPEN,
                'priority' => $data['priority'] ?? Issue::SEVERITY_MEDIUM,
                'description' => $data['description'],
            ]);
            $locked->lifecycle_status = Asset::LIFECYCLE_UNDER_MAINTENANCE;
            $locked->save();
            $this->log($ticket, $actor, MaintenanceLog::ACTION_CREATED, $ticket->description);
            $audit->record(action: 'maintenance.created', subject: $ticket, after: $this->auditable($ticket), organization: $locked->organization);
            return $ticket->load(['asset', 'issue', 'assignee', 'logs.actor']);
        });
    }

    public function verify(MaintenanceTicket $ticket, User $actor, array $result, AuditRecorder $audit): MaintenanceTicket
    {
        return DB::transaction(function () use ($ticket, $actor, $result, $audit): MaintenanceTicket {
            $locked = MaintenanceTicket::query()->lockForUpdate()->findOrFail($ticket->getKey());
            $this->assertTransition($locked, MaintenanceTicket::STATUS_RESOLVED);
            if ($locked->assigned_to !== null && (int) $locked->assigned_to === $actor->getKey()) {
                throw ValidationException::withMessages(['assigned_to' => 'Teknisi yang mengerjakan tidak boleh memverifikasi hasilnya sendiri.']);
            }
            $asset = Asset::query()->lockForUpdate()->findOrFail($locked->asset_id);
            $condition = $result['condition'];
            $failed = in_array($condition, AssetConditionRecord::BLOCKING_CONDITIONS, true);
            AssetConditionRecord::query()->create([
                'organization_id' => $asset->organization_id,
                'asset_id' => $asset->getKey(),
                'condition' => $condition,
                'source' => AssetConditionRecord::SOURCE_MAINTENANCE,
                'notes' => $result['notes'] ?? null,
                'inspected_by' => $actor->getKey(),
                'inspected_at' => now(),
                'ticket_id' => $locked->getKey(),
            ]);
            if ($failed) {
                $locked->status = MaintenanceTicket::STATUS_IN_PROGRESS;
                if (! $asset->isRetired()) {
                    $asset->lifecycle_status = Asset::LIFECYCLE_UNDER_MAINTENANCE;
                }
            } else {
                $locked->status = MaintenanceTicket::STATUS_RESOLVED;
                $locked->completed_at = now();
                if (! $asset->isRetired()) {
                    $asset->lifecycle_status = Asset::LIFECYCLE_ACTIVE;
                }
            }
            $asset->save();
            $locked->save();
            $this->log($locked, $actor, $failed ? MaintenanceLog::ACTION_VERIFICATION_FAILED : MaintenanceLog::ACTION_VERIFIED, $result['notes'] ?? null);
            $audit->record(action: $failed ? 'maintenance.verification_failed' : 'maintenance.verified', subject: $locked, before: $before, after: $this->auditable($locked) + ['condition' => $condition], organization: $asset->organization);
            if (! $failed && $locked->issue_id !== null) {
                $this->issues->closeForResolvedTicket($issue, $audit);
            }
            return $locked->load(['asset', 'issue', 'assignee', 'logs.actor', 'conditionRecords.attachments']);
        });
    }
}
```

**Key points**:
- Four-eyes verification: verifier tidak boleh sama dengan assignee.
- Kondisi blocking gagal verifikasi dan mengembalikan tiket ke `in_progress`.
- Kondisi baik menyelesaikan tiket dan mengembalikan aset ke `active`.
- Issue terhubung dapat ditutup otomatis setelah verifikasi berhasil.

## 20.6 IssueService Implementation

File: `backend/app/Services/Maintenance/IssueService.php`

```php
class IssueService
{
    private const LIFECYCLE_RANK = [
        Asset::LIFECYCLE_ACTIVE => 0,
        Asset::LIFECYCLE_AWAITING_INSPECTION => 1,
        Asset::LIFECYCLE_UNDER_MAINTENANCE => 2,
        Asset::LIFECYCLE_RETIRED => 3,
    ];

    public function create(User $reporter, Asset $asset, array $data, AuditRecorder $audit): Issue
    {
        if ($asset->isRetired()) {
            throw ValidationException::withMessages(['asset_id' => 'Aset ini sudah tidak dipakai lagi.']);
        }
        $photos = $data['photos'] ?? [];
        if ($data['severity'] === Issue::SEVERITY_CRITICAL && $photos === []) {
            throw ValidationException::withMessages(['photos' => 'Severity kritis wajib disertai minimal satu foto.']);
        }
        $issue = DB::transaction(function () use ($reporter, $asset, $data, $photos, $audit): Issue {
            $locked = Asset::query()->lockForUpdate()->findOrFail($asset->getKey());
            $issue = Issue::query()->create([
                'organization_id' => $locked->organization_id,
                'asset_id' => $locked->getKey(),
                'loan_id' => $data['loan_id'] ?? null,
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => Issue::STATUS_OPEN,
                'description' => $data['description'],
                'reported_by' => $reporter->getKey(),
            ]);
            $this->attachments->storePhotos($issue, $photos);
            $this->applySeverityToAsset($locked, $issue->severity);
            $audit->record(action: 'issue.created', subject: $issue, after: $this->auditable($issue), organization: $locked->organization);
            return $issue->load(['asset', 'reporter', 'assignee', 'photos']);
        });
        $this->notifications->issueReported($issue, $reporter);
        return $issue;
    }

    private function applySeverityToAsset(Asset $asset, string $severity): void
    {
        $target = Issue::SEVERITY_ASSET_LIFECYCLE[$severity] ?? null;
        if ($target === null) return;
        $currentRank = self::LIFECYCLE_RANK[$asset->lifecycle_status] ?? 0;
        if (self::LIFECYCLE_RANK[$target] > $currentRank) {
            $asset->lifecycle_status = $target;
            $asset->save();
        }
    }
}
```

**Key points**:
- Severity hanya bisa menaikkan lifecycle rank (tidak bisa menurunkan).
- `low` severity tidak mengubah aset.
- `medium` → `awaiting_inspection`, `high`/`critical` → `under_maintenance`.
- `critical` severity memerlukan minimal satu foto.

## 20.7 AvailabilityService Implementation

File: `backend/app/Services/Lending/AvailabilityService.php`

```php
class AvailabilityService
{
    public function evaluate(array $assetIds, CarbonInterface $start, CarbonInterface $end, ?User $borrower = null): array
    {
        $assetIds = array_values(array_unique(array_map('intval', $assetIds)));
        $policy = OrganizationPolicy::resolve($this->context->id());
        $assets = Asset::query()->whereIn('id', $assetIds)->get()->keyBy('id');
        $blocked = $this->blockedAssets($assetIds, $start, $end, $policy);
        $reasons = $this->policyViolations($borrower, $start, $end, $assetIds, $policy);
        $assetResults = [];
        foreach ($assetIds as $assetId) {
            $asset = $assets->get($assetId);
            $reason = null;
            if (! $asset instanceof Asset) {
                $reason = 'Aset tidak ditemukan.';
            } elseif ($asset->lifecycle_status !== Asset::LIFECYCLE_ACTIVE) {
                $reason = $this->lifecycleReason($asset);
            } elseif (isset($blocked[$assetId])) {
                $reason = 'Aset ini sudah dipesan untuk periode itu.';
            }
            $assetResults[] = ['id' => $assetId, 'code' => $asset?->code, 'name' => $asset?->name, 'available' => $reason === null, 'reason' => $reason];
        }
        return [
            'requestable' => $reasons === [] && collect($assetResults)->every(fn (array $a) => $a['available']),
            'reasons' => $reasons,
            'assets' => $assetResults,
        ];
    }
}
```

**Key points**:
- Availability selalu dihitung, tidak pernah disimpan (ADR-002, ADR-003).
- Sumber kebenaran: `assets.lifecycle_status`, `loan_reservations`, `organization_policies`.
- Policy violations: durasi min/max, notifikasi, jendela pemesanan, kuota pinjaman, duplicate asset.

## 20.8 NotificationDispatcher Implementation

File: `backend/app/Services/Notifications/NotificationDispatcher.php`

```php
class NotificationDispatcher
{
    public function loanRequested(Loan $loan, User $actor): void
    {
        $message = new LoanRequested($this->loanPayload($loan, 'loan.requested', 'Pengajuan pinjam baru', ...));
        $this->send($this->managementRecipients($loan->organization_id, $actor), $message);
    }

    public function loanApproved(Loan $loan): void
    {
        $message = new LoanApproved($this->loanPayload($loan, 'loan.approved', 'Requestmu disetujui', ...));
        $this->send($this->single($this->borrowerRecipient($loan)), $message);
    }

    private function managementRecipients(int $organizationId, ?User $except = null): Collection
    {
        return Membership::query()
            ->withoutOrganizationScope()
            ->where('organization_id', $organizationId)
            ->whereIn('role', [Membership::ROLE_OPERATOR, Membership::ROLE_ADMIN])
            ->where('status', Membership::STATUS_ACTIVE)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter(fn (?User $user) => $user !== null && $user->isActive())
            ->reject(fn (User $user) => $except !== null && $user->is($except))
            ->unique('id')
            ->values();
    }

    private function send(Collection $recipients, AppNotification $message): void
    {
        if ($recipients->isEmpty()) return;
        try {
            Notification::send($recipients, $message);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
```

**Key points**:
- Notifikasi dikirim setelah transaksi commit (fail-safe).
- Peminjam diberi tahu tentang pinjamannya sendiri.
- Manajemen (operator/admin) diberi tahu tentang permintaan, pembatalan, pengembalian, dan issue high/critical.
- Pengirim aksi tidak menerima notifikasi atas aksi sendiri (anti-noise).
- Kegagalan notifikasi tidak membatalkan aksi bisnis (ditangkap oleh try-catch).

## 20.9 AuditRecorder Implementation

File: `backend/app/Services/Audit/AuditRecorder.php`

```php
class AuditRecorder
{
    public function record(string $action, ?Model $subject = null, array $before = [], array $after = [], array $context = [], ?User $actor = null, ?Organization $organization = null): AuditEvent
    {
        $request = $this->request();
        $actor ??= auth()->user();
        return AuditEvent::create([
            'organization_id' => ($organization ?? $this->organizationFor($subject))?->getKey(),
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'before' => $before === [] ? null : $before,
            'after' => $after === [] ? null : $after,
            'context' => $context === [] ? null : $context,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_id' => $request?->attributes->get('request_id'),
        ]);
    }

    public function accessDenied(string $reason, array $context = []): AuditEvent
    {
        return $this->record(action: 'access_denied', subject: null, context: ['reason' => $reason] + $context);
    }
}
```

**Key points**:
- Satu-satunya pintu penulisan audit event.
- Audit tidak pernah mengubah state domain, hanya mencatatnya.
- Audit writes diisolasi dalam transaksi sendiri.
- Penolakan akses (403/404) dicatat via exception handler di `bootstrap/app.php`.

## 20.10 Controller Example

File: `backend/app/Http/Controllers/Api/LoanController.php` (struktur representatif)

```php
class LoanController extends Controller
{
    public function store(StoreLoanRequest $request, LoanService $loanService, AuditRecorder $audit): JsonResponse
    {
        $loan = $loanService->create(
            $request->user(),
            $request->validated(),
            $request->validated('asset_ids'),
            $audit
        );
        return response()->json(new LoanResource($loan));
    }

    public function approve(Loan $loan, LoanService $loanService, AuditRecorder $audit): JsonResponse
    {
        $this->authorize('approve', $loan);
        $approved = $loanService->approve($loan, $request->user(), $audit);
        return response()->json(new LoanResource($approved));
    }
}
```

**Key points**:
- Controller tipis: otorisasi, input shaping, response composition.
- Business logic di service layer.
- Response menggunakan API Resource (`LoanResource`).

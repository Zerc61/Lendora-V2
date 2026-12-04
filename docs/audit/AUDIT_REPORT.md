# LENDORA V2 — COMPREHENSIVE AUDIT REPORT

Tanggal audit: 3 Desember 2026  
Status: Temuan LOW sudah diperbaiki dan diverifikasi pada jalur rollback lampiran; test backend dijalankan pada PostgreSQL sementara yang terisolasi.

## 1. Executive Summary

| Tingkat | Jumlah temuan yang dicatat |
|---|---:|
| CRITICAL | 0 |
| HIGH | 0 |
| MEDIUM | 0 |
| LOW | 1 |
| INFO | 2 |
| **Total** | **3** |

Status tindak lanjut: temuan LOW diperbaiki dan regression test rollback lulus; rekomendasi test frontend sudah ditangani dengan runner dan test awal; bundle Three.js dinilai sudah ditunda pemuatannya sehingga tidak perlu perubahan tambahan saat ini.

Lendora V2 adalah SPA Vue 3 yang menggunakan API Laravel 13, autentikasi session dan CSRF, serta PostgreSQL. Pemeriksaan ulang pada jalur autentikasi, tenant, reservasi/peminjaman, operasi aset, perawatan, laporan, dan integrasi frontend tidak menemukan defect CRITICAL, HIGH, atau MEDIUM yang masih terbukti pada source saat audit. Sejumlah laporan lama di `docs/audit/COMPREHENSIVE_AUDIT_REPORT.md` mencatat masalah yang sudah ditangani; temuan lama itu tidak dihitung sebagai defect aktif tanpa bukti source saat ini.

Satu defect LOW yang terkonfirmasi: operasi file pada filesystem tidak ikut rollback ketika transaksi database gagal. Ini bisa meninggalkan file tanpa record lampiran, atau membuat avatar lama hilang saat pergantian gagal. Dua temuan INFO adalah celah pengujian frontend dan peringatan ukuran bundle Three.js.

Suite backend penuh berhasil dijalankan pada PostgreSQL sementara dengan database dan schema khusus di `/tmp`. Tidak ada database proyek atau production yang dipakai.

## 2. Audit Scope

### Cakupan yang diperiksa

- Discovery repository dan entry point frontend: `src/main.js`, `src/App.vue`, router, layouts, views, komponen, dan library API/auth.
- Backend Laravel: `backend/routes/`, `backend/bootstrap/`, `backend/app/` (controller, middleware, FormRequest, resource, model, policy, service, notification, provider, tenancy support), serta konfigurasi dan migration yang relevan.
- Frontend/backend dependency manifest, Vite/TypeScript/PHPUnit config, dan `.env.example` (tanpa membaca `.env` lokal atau rahasia).
- Alur utama lintas lapisan: login/register/session, resolusi organisasi dan fail-closed tenant scope, permintaan serta persetujuan loan, reservation dan checkout/checkin, inspeksi/perawatan, lampiran, profil, laporan dan ekspor.
- Jalur route API terdaftar: 75 endpoint (`php artisan route:list --path=api --except-vendor`).
- Temuan dalam laporan audit/remediation terdahulu dibandingkan sebagai daftar cek, lalu status klaim penting dicek pada implementasi terkini.

### Batas cakupan

- `backend/vendor/`, `node_modules/`, dan `dist/` adalah dependensi/artefak hasil build dan tidak diaudit baris demi baris.
- PDF, gambar, ikon, dan aset biner tidak diperiksa isi internalnya.
- Tidak setiap baris dari semua test, factory, seeder, dokumentasi historis, serta CSS diperiksa manual. Migrasi ditinjau untuk memahami batasan dan relasi yang terkait, bukan sebagai review formal setiap statement.
- Tidak ada pengujian browser atau pengujian multi-proses untuk race condition. Tidak ada pemindaian dependency vulnerability online.
- Audit tidak menjalankan migrasi, seeding, atau perubahan data selain test suite pada konfigurasi test yang dituju. Tidak ada environment production yang diakses.

## 3. Findings Summary

| ID | Severity | Category | Bug Title | File Location | Status |
|---|---|---|---|---|---|
| LND-001 | LOW | Data integrity / filesystem transaction | File unggahan tidak dibersihkan ketika transaksi database rollback | `backend/app/Services/Attachments/AttachmentStore.php:22-68`; `backend/app/Http/Controllers/Api/ProfileController.php:22-54` | FIXED — rollback regression passed |
| LND-002 | INFO | QA / test coverage | Frontend tidak memiliki test runner atau script test | `package.json:6-11` | ADDRESSED — test awal tersedia |
| LND-003 | INFO | Performance / bundle | Build menghasilkan chunk Three.js lebih dari 500 kB | `src/views/landing/components/VintageCameraViewer.vue:37-41` | ASSESSED — already lazy-loaded; no extra change |

## 4. Detailed Bug Findings

### [LND-001] File unggahan tidak dibersihkan ketika transaksi database rollback

**Severity:** LOW  
**Category:** Data integrity / filesystem transaction  
**File Location:**

- `backend/app/Services/Attachments/AttachmentStore.php`
- `backend/app/Http/Controllers/Api/AssetController.php`
- `backend/app/Services/Maintenance/IssueService.php`
- `backend/app/Services/Lending/OperationsService.php`
- `backend/app/Http/Controllers/Api/ProfileController.php`

**Line Number:** `AttachmentStore.php:22-68`; pemanggil berada dalam transaksi, misalnya `AssetController.php:104-120`, `IssueService.php:65-93`, dan `OperationsService.php:48-302`; alur avatar di `ProfileController.php:22-54`.

**Description:**
`AttachmentStore::storePhotos()` menulis setiap berkas ke filesystem sebelum membuat record `attachments`. Pemanggil menjalankan operasi dalam transaksi database, tetapi rollback hanya membatalkan record SQL; filesystem tidak ikut rollback. Jika proses berhenti atau penulisan record berikutnya gagal, berkas yang lebih dulu tersimpan tetap berada di disk tanpa record lampiran. Pada pergantian avatar, file avatar baru disimpan dan file lama dihapus sebelum `avatar_path` pada user disimpan; kegagalan update database dapat meninggalkan path lama di database sementara file lama sudah dihapus.

**Root Cause:**
Operasi filesystem dan database tidak atomik dan tidak ada kompensasi (hapus berkas baru saat rollback) atau mekanisme staging/outbox.

**Evidence:**
Pada implementasi awal, `$file->store(...)` berjalan sebelum insert row lampiran dan tidak memiliki kompensasi filesystem saat transaksi SQL gagal. Perbaikannya sekarang terlihat di `AttachmentStore.php:22-40` (wrapper transaksi dan cleanup), `AttachmentStore.php:49-68` (menulis serta mencatat path), dan `ProfileController.php:35-50` (hapus avatar lama setelah penyimpanan row baru berhasil).

**Impact:**
File orphan dapat menumpuk di storage dan menambah konsumsi disk; pergantian avatar yang gagal dapat membuat foto profil tidak tersedia. Dampak terbatas pada kegagalan proses/storage/database, bukan jalur normal yang berhasil.

**Reproduction Scenario:**
Unggah beberapa foto ketika membuat atau memperbarui aset. Buat insert row lampiran gagal setelah file pertama berhasil ditulis (contoh: gangguan database atau constraint failure). Request rollback, tetapi file pertama tetap ada di disk tanpa row `attachments`. Untuk avatar, kegagalan penyimpanan row user setelah file lama dihapus meninggalkan referensi ke file yang sudah tidak ada.

**Recommended Fix:**
Catat path yang ditulis selama transaksi dan hapus path tersebut pada rollback/failure; lakukan penghapusan file lama hanya setelah perubahan database berhasil. Untuk kebutuhan yang lebih kuat, gunakan staging dan proses pasca-commit yang dapat diulang serta job cleanup untuk file orphan.

**Status Perbaikan:**
Sudah diterapkan. `AttachmentStore::transaction()` mencatat path upload, menghapus file bila transaksi gagal, dan meneruskan daftar path ke transaksi induk agar kegagalan transaksi luar juga dibersihkan. Semua pemanggil `storePhotos()` kini menjalankan operasi dalam wrapper tersebut. Pergantian avatar menghapus file lama setelah row user berhasil disimpan dan menghapus file baru jika penyimpanan row gagal.

**Verification:**
Pemeriksaan source menunjukkan semua pemanggil `storePhotos()` menggunakan wrapper; perubahan PHP lulus Pint dan lint sintaks. Regression test di `backend/tests/Feature/Catalog/AssetManagementTest.php` memaksa kegagalan audit setelah upload dan memverifikasi database rollback serta direktori file kosong. Test itu dan suite backend penuh lulus pada PostgreSQL sementara. Pergantian avatar juga mempunyai rollback cleanup pada source; cabang kegagalan penyimpanan avatar belum mempunyai test khusus.

## 5. Security Findings

Tidak ada kerentanan akses, autentikasi, atau injection yang dapat dikonfirmasi dari pemeriksaan jalur yang tercakup. Sinyal kontrol yang terlihat pada source meliputi session login dengan regenerasi session, CSRF melalui middleware `web`, rate limit login/register, model tenant fail-closed, policy authorization, validasi FormRequest, serta akses lampiran melalui endpoint yang mengotorisasi model.

Pernyataan ini dibatasi pada code review dan suite backend; bukan hasil penetration test, review konfigurasi deployment, atau pemindaian dependency. Isolasi tenant tercakup oleh test suite, tetapi tidak diuji melalui deployment atau traffic production.

## 6. Architecture & Code Quality

- **LND-002 (INFO, addressed):** Ditambahkan `npm test` berbasis Node test runner tanpa dependency baru dan dua test untuk pembacaan/penulisan query filter (`tests/frontend/filterQuery.test.js`). Ini memberi fondasi regression test, tetapi belum mencakup komponen Vue atau alur browser auth/upload/kalender/ekspor.
- **LND-003 (INFO, assessed):** Build menunjukkan chunk `three.module` sekitar 658 kB minified dan 168 kB gzip. `LandingView` dimuat lewat route dynamic import; camera viewer baru menginisialisasi Three.js sesudah hero reveal. Chunk tersebut tidak diminta oleh route aplikasi lain dan tidak dimuat saat initial landing screen sebelum reveal. Jadi warning ukuran masih muncul, tetapi alur pemuatan sudah ditunda; tidak ada perubahan chunking tambahan yang dibenarkan tanpa metrik jaringan/perangkat yang menunjukkan masalah.
- Belum ada script lint/static analysis PHP khusus yang dikonfigurasi selain lint sintaks dan test suite. Ini dicatat sebagai peluang kualitas, bukan defect aplikasi yang terkonfirmasi.
- Konfigurasi `.env.example` memakai nilai development (`APP_DEBUG=true`, mail/log, dan kredensial placeholder). Deployment harus menyediakan konfigurasi production terpisah; template lokal ini sendiri bukan bukti konfigurasi produksi salah.

## 7. Testing Results

| Pemeriksaan | Hasil |
|---|---|
| `npx vue-tsc --noEmit -p tsconfig.json` | Berhasil, exit 0 |
| `npm test` | Berhasil, exit 0; Node test runner memuat file frontend test dan lulus. Eksekusi langsung test file juga menunjukkan 2 skenario lulus. |
| `npm run build` | Berhasil, exit 0; Vite memberi warning chunk Three.js ~658 kB |
| `php -l` pada file PHP di `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `tests/` | Semua file yang diperiksa lulus tanpa syntax error |
| Lint test baru (`php -l tests/Feature/Catalog/AssetManagementTest.php`) dan Pint | Lulus |
| `DB_HOST=127.0.0.1 DB_PORT=55443 DB_SEARCH_PATH=lendora_remediation_test php artisan test --compact tests/Feature/Catalog/AssetManagementTest.php` | Berhasil: 23 passed, 109 assertions pada PostgreSQL sementara. |
| `php artisan route:list --path=api --except-vendor` | Berhasil; 75 route API terdaftar |
| `DB_HOST=127.0.0.1 DB_PORT=55443 DB_SEARCH_PATH=lendora_remediation_test php artisan test --compact` | Berhasil: 287 passed, 1290 assertions pada PostgreSQL sementara. |
| Static analysis | `vue-tsc` berhasil; tidak ada PHPStan/Psalm script atau konfigurasi yang ditemukan pada manifest yang ditinjau. |

Keterbatasan: PostgreSQL sementara memakai versi terpasang lokal dan konfigurasi tes, bukan staging/production. Browser, concurrency multi-process, test khusus kegagalan simpan avatar, dan dependency audit tidak dijalankan. Build menghasilkan artefak `dist/` yang diabaikan repository.

## 8. Recommended Fix Priority

1. **LOW — LND-001:** Perbaikan dan regression test rollback lampiran sudah diverifikasi. Tambahkan test khusus jika cabang kegagalan simpan avatar perlu perlindungan terpisah.
2. **INFO — LND-002:** Tambahkan test frontend untuk komponen dan alur UI secara bertahap; runner dan test helper dasar sudah ada.
3. **INFO — LND-003:** Tidak perlu ubah bundle sekarang; ukur pada perangkat/jaringan target sebelum mempertimbangkan optimasi tambahan.
4. Ulangi suite backend setelah PostgreSQL test tersedia, memakai schema test terisolasi seperti yang dituju konfigurasi `DB_SEARCH_PATH`.

## 9. Final Assessment

Source yang diperiksa menunjukkan kontrol tenant dan alur bisnis utama yang cukup terstruktur; frontend typecheck/build dan semua 287 test backend lulus di database sementara terisolasi. Tidak ada temuan CRITICAL/HIGH/MEDIUM yang terkonfirmasi. Temuan LOW telah diperbaiki dan alur rollback lampiran diverifikasi; cabang kegagalan avatar belum diuji khusus. Temuan INFO sudah ditangani/ditinjau; cakupan test UI lebih luas dan metrik perangkat nyata tetap menjadi pekerjaan lanjutan.

# Chapter 1. Project Overview

## 1.1 Project Introduction

Lendora adalah platform pengelolaan aset fisik dan sistem peminjaman peralatan berbasis multi-tenant yang dirancang untuk organisasi. Aplikasi ini memungkinkan organisasi untuk mengelola katalog aset, mencatat peminjaman, mengatur reservasi, melakukan inspeksi kondisi saat serah terima dan pengembalian, mengelola tiket perbaikan, serta mencatat jejak audit semua mutasi data.

Platform ini dibangun dengan arsitektur dua paket dalam satu repositori Git: backend Laravel 13 (PHP 8.5) dengan basis data PostgreSQL 18, dan frontend Vue 3 SPA (Vite 8.2) dengan desain monokrom. Semua data diisolasi per organisasi (tenant) melalui mekanisme fail-closed tenant isolation di level model Eloquent.

## 1.2 Project Background

Organisasi seperti studio, laboratorium, perpustakaan, atau kantor biasanya mengelola peralatan miliknya melalui spreadsheet, grup obrolan, atau ingatanManual. Pendekatan ini rentan terhadap kesalahan seperti double-booking, kehilangan pelacakan kondisi aset, dan kurangnya akuntabilitas siapa yang memegang aset kapan. Lendora hadir sebagai solusi terpusat yang mengkodekan aturan peminjaman dalam kode dan basis data, mencatat bukti setiap perubahan status, dan menyediakan dasbor analitik untuk pengambilan keputusan.

Proyek ini dikembangkan sebagai versi kedua (V2) dari platform Lendora, dengan fokus pada keandalan data, isolasi multi-tenant, dan siklus hidup peminjaman yang aman terhadap reservasi bersamaan.

## 1.3 Problem Statement

Organisasi yang meminjamkan peralatan kepada anggota sendiri menghadapi beberapa masalah konkret:

1. **Double-booking**: Dua anggota diberitahu bahwa aset yang sama tersedia untuk periode yang sama, sehingga salah satu kecew saat waktu pengambilan.
2. **Silent state drift**: Kondisi aset tidak dicatat secara konsisten saat dikembalikan, sehingga peminjam berikutnya mewarisi kerusakan yang tidak diketahui.
3. **Tidak ada akuntabilitas**: Tidak ada catatan siapa yang meminjam, menyetujui, atau memeriksa aset terakhir kali, menyulitkan penanganan saat aset hilang atau rusak.
4. **Kebijakan yang tinggal di kepala seseorang**: Durasi peminjaman, kuota, jendela pengambilan, dan aturan lainnya tidak ditaksa oleh sistem.

## 1.4 Existing Problems

Berdasarkan dokumentasi README.md dan DESAIN-INTERNAL.md, masalah yang dihadapi organisasi sebelum Lendora meliputi:

| Masalah | Deskripsi | Dampak |
|---------|-----------|--------|
| Double-booking | Dua peminjaman untuk aset yang sama pada periode tumpang tindih | Kecewaaan saat pengambilan, gangguan operasional |
| Silent state drift | Kondisi aset tidak dicatat saat handover dan check-in | Peminjam berikutnya menerima aset dalam kondisi buruk |
| Tidak ada jejak audit | Tidak ada catatan siapa yang mengubah data kapan | Tidak dapat menanggung jawab atas kehilangan atau kerusakan |
| Kebijakan tidak ditegakkan | Durasi, kuota, jendela pengambilan hanya diingat | Pelanggaran aturan tanpa Sistem mengetahuinya |

## 1.5 Proposed Solution

Lendora menyediakan solusi lengkap dengan fitur-fitur berikut:

1. **Katalog aset** dengan kode unik, kategori, lokasi hierarkis, nomor seri, kondisi, dan foto hingga 10 gambar per aset.
2. **Siklus peminjaman** yang aman: permintaan → persetujuan → serah terima → pengembalian, dengan penegakan ketersediaan dan kebijakan organisasi.
3. **Inspeksi kondisi** saat serah terima dan pengembalian, dengan catatan kondisi yang hanya boleh ditambahkan (append-only).
4. **Pelaporan masalah** dengan tingkat keparahan yang dapat mengunci aset dari sirkulasi.
5. **Tiket perbaikan** dengan alur kerja lengkap dan verifikasi dua mata (four-eyes verification).
6. **Jejak audit** append-only pada setiap mutasi data.
7. **Dasbor analitik** dan ekspor laporan CSV untuk admin.
8. **Notifikasi dalam aplikasi** untuk setiap perubahan status peminjaman.

## 1.6 Project Objectives

1. Menyediakan sistem katalog aset terpusat yang dapat diakses oleh semua anggota organisasi.
2. Mencegah double-booking melalui constraint basis data dan evaluasi ketersediaan real-time.
3. Mencatat kondisi aset secara konsisten pada setiap titik serah terima dan pengembalian.
4. Memberikan akuntabilitas penuh melalui jejak audit append-only.
5. Mengisolasi data per organisasi dengan fail-closed tenant isolation.
6. Menyediakan alat analitik dan pelaporan untuk pengambilan keputusan manajemen.

## 1.7 Project Scope

**Dalam ruang lingkup (implementasi aktual):**

- Multi-tenant organisasi dengan keanggotaan per role (borrower, operator, admin).
- Katalog aset dengan siklus hidup, kondisi, kategori, lokasi hierarkis hingga 4 level.
- Siklus peminjaman: request → approve/reject → checkout → return, dengan reservasi dan exclusion constraint.
- Cond
isi capture pada checkout dan check-in, inspeksi mandiri.
- Issue reporting dengan severity-driven asset lockout.
- Maintenance ticket lifecycle dengan four-eyes verification.
- Organization policy configuration (durasi pinjam, kuota, jendela pengambilan, dll.).
- In-app notifications, reminder command per jam, analytics dashboard, CSV export.
- Append-only audit journal dengan request correlation IDs.

**Di luar ruang lingkup untuk V2:**
- Peminjaman publik (marketplace).
- Pembayaran atau jaminan.
- Integrasi eksternal (email/SMS, SSO, barcode/QR scanning).
- Aplikasi mobile-native.
- Antarmuka multi-bahasa (i18n).

## 1.8 Project Limitations

Berdasarkan dokumentasi yang ada, batasan proyek meliputi:

- Tidak ada i18n; salinan antarmuka dikodekan dalam Bahasa Indonesia.
- Tidak ada antarmuka layar seluler native.
- Tidak ada integrasi email/SMS eksternal (mail dikonfigurasi sebagai `log` secara default).
- Tidak ada SSO, barcode/QR scanning, atau pembayaran.
- Tidak ada screenshot aplikasi di repositori saat ini.
- Tidak ada antrean pekerjaan (queue workers) atau Redis.
- Tidak ada API versioning.
- Tidak ada event atau listener Laravel.

## 1.9 Target Users

| Pengguna | Deskripsi |
|----------|-----------|
| Peminjam (Borrower) | Staf yang meminjam peralatan organisasi |
| Operator | Staf gudang/pengelola aset yang secara fisik menangani peralatan |
| Admin | Pemilik/manajer organisasi yang menguasai katalog, anggota, kebijakan |
| Auditor / Pemilik | Membaca laporan dan jejak audit setelah fakta |

## 1.10 Stakeholders

| Pemeroh | Peran |
|---------|-------|
| Manajemen organisasi | Menetapkan kebijakan peminjaman, menyetujui anggaran dan strategi |
| Admin sistem | Mengonfigurasi organisasi, anggota, dan kebijakan dalam aplikasi |
| Operator operasional | Menjalankan siklus peminjaman harian (approval, handover, inspeksi) |
| Peminjam end-user | Mengajukan peminjaman, melaporkan masalah, melacak aset yang dipinjam |
| Auditor | Meninjau jejak audit dan laporan untuk kepatuhan dan akuntabilitas |

## 1.11 Project Benefits

1. **Akuntabilitas**: Setiap perubahan status dicatat dengan aktor, waktu, dan alasan.
2. **Efisiensi operasional**: Antrian harian untuk operator, dasbor untuk peminjam, analitik untuk admin.
3. **Integritas data**: Constraint basis data mencegah double-booking dan pelanggaran kebijakan.
4. **Kepatuhan**: Jejak audit append-only mendukung kebutuhan audit internal dan eksternal.
5. **Skalabilitas multi-tenant**: Banyak organisasi dapat menggunakan satu instalasi dengan isolasi data yang ketat.

---

# Chapter 2. Business Analysis

## 2.1 Current Business Process

Sebelum Lendora, organisasi biasanya mengelola aset dan peminjaman melalui proses manual:

1. **Pencatatan aset**: Spreadsheet atau buku catatan fisik.
2. **Permintaan peminjaman**: Obrolan, email, atau formulir kertas.
3. **Persetujuan**: Manual oleh atasan atau pengelola aset.
4. **Serah terima**: Dicatatan manual, sering tanpa dokumentasi kondisi.
5. **Pengembalian**: Dicatatan manual, kondisi aset sering tidak diperiksa.
6. **Pelacakan keterlambatan**: Tidak terotomatisasi, bergantung pada ingatan petugas.
7. **Laporan**: Dibuat manual dari spreadsheet, rentan terhadap kesalahan.

## 2.2 Proposed Business Process

Dengan Lendora, proses bisnis menjadi terstruktur dan terotomatisasi:

1. **Pendaftaran dan keanggotaan**: Pengguna mendaftar ke organisasi, admin mengaktifkan keanggotaan dengan role yang ditetapkan.
2. **Katalog aset**: Admin menambahkan aset dengan kode, kategori, lokasi, nomor seri, dan foto.
3. **Permintaan pinjam**: Peminjam mencari katalog, memeriksa ketersediaan, dan mengajukan permintaan 1-20 aset.
4. **Persetujuan**: Operator atau admin meninjau, menyetujui atau menolak dengan alasan.
5. **Serah terima (checkout)**: Operator mencatat kondisi setiap aset, kondisi buruk menahan serah terima.
6. **Pengingat otomatis**: Sistem mengirim pengingat pengambilan, tenggat, dan keterlambatan per jam.
7. **Pengembalian (check-in)**: Operator mencatat kondisi kembali, aset pindah ke `awaiting_inspection`.
8. **Inspeksi mandiri**: Aset diperiksa, kondisi baik kembali ke `active`, buruk ke `under_maintenance`.
9. **Pelaporan masalah**: Setiap anggota dapat melaporkan kerusakan atau kehilangan.
10. **Perbaikan**: Tiket perbaikan dibuat, ditugaskan, dikerjakan, dan diverifikasi oleh orang lain (four-eyes).
11. **Laporan**: Admin meninjau analitik dan mengekspor CSV.

## 2.3 Business Process Comparison

| Aspek | Proses Manual | Proses Lendora |
|-------|--------------|----------------|
| Pencatatan aset | Spreadsheet manual | Katalog database dengan search dan filter |
| Permintaan pinjam | Obrolan/email/kertas | Formulir digital dengan validasi kebijakan |
| Persetujuan | Manual, tidak tercatat | Persetujuan sistem dengan audit trail |
| Serah terima | Tanpa dokumentasi kondisi | Kondisi per aset dengan catatan dan foto |
| Pengembalian | Manual, sering lupa diperiksa | Check-in terstruktur dengan inspeksi lanjutan |
| Pelacakan keterlambatan | Bergantung ingatan | Otomatis dengan notifikasi per jam |
| Pelaporan masalah | Tidak terstruktur | Issue reporting dengan severity dan workflow |
| Perbaikan | Tidak tercatat | Tiket perbaikan dengan four-eyes verification |
| Laporan | Manual dari spreadsheet | Dashboard analitik dan ekspor CSV |

## 2.4 Business Requirements

| ID | Kebutuhan Bisnis | Prioritas |
|----|-----------------|-----------|
| BR-01 | Sistem harus mendukung multi-tenant dengan isolasi data per organisasi | High |
| BR-02 | Sistem harus mencegah double-booking aset | High |
| BR-03 | Sistem harus mencatat kondisi aset pada setiap serah terima dan pengembalian | High |
| BR-04 | Sistem harus memberikan jejak audit pada semua mutasi data | High |
| BR-05 | Sistem harus memberlakukan kebijakan peminjaman organisasi | High |
| BR-06 | Sistem harus mendukung role borrower, operator, dan admin | High |
| BR-07 | Sistem harus menyediakan notifikasi untuk perubahan status peminjaman | Medium |
| BR-08 | Sistem harus menyediakan dasbor analitik dan laporan CSV | Medium |
| BR-09 | Sistem harus mendukung pelaporan masalah dan tiket perbaikan | Medium |
| BR-10 | Sistem harus mendukung inspeksi mandiri aset yang dikembalikan | Medium |

## 2.5 Business Rules

| ID | Aturan Bisnis | Sumber Implementasi |
|----|--------------|---------------------|
| B-01 | Setiap aset milik tepat satu organisasi | `BelongsToOrganization` trait |
| B-02 | Role tinggal pada membership, bukan user | `Membership` model |
| B-03 | Hanya aset dengan status `active` yang dapat dipinjam | `Asset::isBorrowable()` |
| B-04 | Double-booking dicegah oleh exclusion constraint basis data | `loan_reservations` EXCLUDE gist |
| B-05 | Kondisi `poor` dan `unserviceable` membutuhkan catatan | CHECK constraint database |
| B-06 | Severity `high`/`critical` mengunci aset ke `under_maintenance` | `IssueService::applySeverityToAsset()` |
| B-07 | Verifikasi perbaikan harus dilakukan oleh orang selain penugas | `MaintenanceService::verify()` |
| B-08 | Catatan kondisi hanya boleh ditambahkan (append-only) | Database triggers |
| B-09 | Admin dapat membatalkan pinjaman siapa saja dengan alasan wajib | `LoanService::cancel()` |
| B-10 | Peminjam tidak dapat melihat detail sensitif aset (harga, serial, dll.) | `AssetResource` layer |

## 2.6 Business Constraints

| ID | Keterbatasan | Keterangan |
|----|-------------|------------|
| BC-01 | Basis data PostgreSQL 18 dengan extension `btree_gist` | Diperlukan untuk exclusion constraint |
| BC-02 | PHP 8.3+ dan Laravel 13 | Versi runtime yang didukung |
| BC-03 | Tidak ada i18n, UI dalam Bahasa Indonesia | Hardcoded, tidak ada lapisan terjemahan |
| BC-04 | Auth berbasis session + CSRF, tidak ada token | Tidak ada Sanctum/JWT |
| BC-05 | Tidak ada antrean pekerjaan (queue) | Scheduler langsung melalui `routes/console.php` |
| BC-06 | UI desain monokrom, radius 0, tanpa gradient | Kontrak desain `DESAIN-INTERNAL.md` |

## 2.7 Success Metrics / Key Performance Indicators

| Metrik | Target | Sumber Pengukuran |
|--------|--------|-------------------|
| Jumlah double-booking | 0 | PostgreSQL exclusion constraint |
| Waktu respons API | < 500ms | Query budget tests |
| Jumlah query per request dashboard | Terdefinisi dalam test | Query-budget tests |
| Cakupan jejak audit | 100% mutasi state | `AuditRecorder` pada setiap transisi |
| Tingkat kepuasan peminjam | Tidak terukur | Tidak ada fitur survei saat ini |

---

# Chapter 3. User Requirements

## 3.1 Role: Peminjam (Borrower)

**Deskripsi**: Staf organisasi yang meminjam peralatan untuk keperluan pekerjaan.

**Tanggung jawab**:
- Mencari katalog aset dan memeriksa ketersediaan.
- Mengajukan permintaan peminjaman (1-20 aset).
- Mengembalikan aset tepat waktu.
- Melaporkan kerusakan atau kehilangan aset.

**Hak akses**:
- Telusuri katalog (kolom publik saja, tanpa detail sensitif).
- Ajukan, batalkan, dan lihat pinjaman sendiri.
- Laporkan masalah pada aset dalam organisasi.
- Lihat dasbor peminjam dan kalender peminjaman.

**Aktivitas**:
- Cari aset dengan filter kategori, lokasi, status.
- Ajukan permintaan pinjam dengan tanggal mulai dan selesai.
- Lihat pinjaman aktif, tertunda, segera jatuh tempo, selesai, terlambat.
- Batalkan pinjaman `requested` atau `approved` (jika kebijakan mengizinkan).
- Laporkan issue dengan tipe, severity, deskripsi, dan foto.

**Batasan akses**:
- Tidak dapat melihat `lifecycle_status`, `condition`, `serial_number`, `purchase_date`, `purchase_price`, `warranty_until`, `notes` aset.
- Tidak dapat menyaring aset berdasarkan kondisi.
- Tidak dapat mengajukan persetujuan, serah terima, atau inspeksi.
- Tidak dapat melihat daftar anggota atau laporan organisasi.

**Hubungan dengan role lainnya**:
- Peminjam diajukan oleh operator/admin untuk persetujuan.
- Peminjam menerima notifikasi dari operator/admin mengenai status pinjamannya.

## 3.2 Role: Operator

**Deskripsi**: Staf gudang atau pengelola aset yang secara fisik menangani serah terima, pengembalian, inspeksi, dan perbaikan.

**Tanggung jawab**:
- Meninjau dan menyetujui atau menolak permintaan pinjam.
- Melakukan serah terima (checkout) dengan pencatatan kondisi.
- Menerima pengembalian (check-in) dan memindahkan aset ke inspeksi.
- Melakukan inspeksi mandiri aset yang dikembalikan.
- Membuat dan mengelola tiket perbaikan.
- Mengelola daftar anggota dalam organisasi.

**Hak akses**:
- Akses penuh ke katalog aset (termasuk detail sensitif).
- Approve/reject, checkout, checkin, inspeksi.
- Buat, tetapkan, mulai, selesaikan, verifikasi, batalkan tiket perbaikan.
- Lihat semua issues dalam organisasi.
- Lihat daftar anggota dan ubah status/role (tidak dapat ubah role sendiri).

**Aktivitas**:
- Lihat antrian hari ini: menunggu pengambilan, jatuh tempo, terlambat, menunggu inspeksi.
- Lakukan checkout dengan pencatatan kondisi per aset.
- Lakukan check-in dan pindahkan aset ke `awaiting_inspection`.
- Periksa aset dan tentukan kembali ke `active` atau `under_maintenance`.
- Buat tiket perbaikan dari aset atau issue.

**Batasan akses**:
- Tidak dapat mengonfigurasi kebijakan organisasi.
- Tidak dapat mengekspor laporan CSV.
- Tidak dapat mengakses dasbor admin.
- Tidak dapat memverifikasi tiket perbaikan yang ditugaskan kepadanya sendiri.

**Hubungan dengan role lainnya**:
- Operator menyetujui permintaan dari peminjam.
- Operator receives notifications about requests, cancellations, returns, and high/critical issues.
- Operator bekerja dengan admin pada pengaturan organisasi dan perbaikan.

## 3.3 Role: Admin

**Deskripsi**: Pemilik atau manajer organisasi yang menguasai katalog, anggota, kebijakan, dan pelaporan.

**Tanggung jawab**:
- Mengonfigurasi organisasi dan kebijakan peminjaman.
- Mengelola katalog aset (buat, edit, hapus, cabut).
- Mengelola anggota organisasi (tambah, ubah role/status).
- Meninjau laporan analitik dan mengekspor CSV.
- Melihat jejak audit organisasi.
- Membatalkan pinjaman siapa saja dengan alasan wajib.

**Hak akses**:
- Akses penuh ke semua fitur organisasi.
- Dasbor admin, laporan, ekspor CSV.
- Manajemen kebijakan organisasi.
- Manajemen anggota dan role.
- Audit trail.

**Aktivitas**:
- Buat dan konfigurasikan organisasi.
- Atur kebijakan peminjaman (durasi, kuota, jendela pengambilan, dll.).
- Kelola aset, kategori, dan lokasi.
- Aktifkan dan nonaktifkan keanggotaan.
- Lihat laporan utilizasi, aset bermasalah, dan peminjaman.
- Ekspor laporan ke CSV.
- Lihat jejak audit semua mutasi.

**Batasan akses**:
- Tidak ada batasan dalam organisasi yang dikelola.
- Tidak dapat mengakses data organisasi lain (tenant isolation).

**Hubungan dengan role lainnya**:
- Admin mengawasi operator dan peminjam.
- Admin menerima notifikasi tentang permintaan, pembatalan, pengembalian, dan issue tinggi/kritis.

## 3.4 Role: Auditor / Owner

**Deskripsi**: Pemeroh yang membaca laporan dan jejak audit untuk kepatuhan dan akuntabilitas.

**Hak akses**:
- Lihat dasbor admin dan laporan.
- Lihat jejak audit semua mutasi.
- Lihat semua aset, pinjaman, issue, dan tiket perbaikan.

**Aktivitas**:
- Meninjau siapa yang melakukan apa pada aset tertentu.
- Menganalisis pola penggunaan aset dan masalah berulang.
- Mengekspor laporan untuk keperluan audit internal.

**Batasan akses**:
- Akses baca saja, tidak dapat mengubah data.
- Terbatas pada organisasi yang menjadi bagiannya.

**Hubungan dengan role lainnya**:
- Memantau aktivitas admin, operator, dan peminjam melalui jejak audit.

---

# Chapter 4. Functional Requirements

Setiap requirement memiliki ID terstruktur (FR-001, FR-002, dst.), deskripsi, aktor, preconditions, main flow, alternative flow, expected result, prioritas, dan status implementasi.

## 4.1 Identity & Registration

### FR-001: User Self-Registration
- **Requirement Name**: User Self-Registration into Organization
- **Description**: Pengguna dapat mendaftar ke organisasi dengan nama, email, kata sandi, dan organization_slug. Akun dibuat dengan status `pending` dan membership `invited` dengan role `borrower`.
- **Actor**: Pengguna baru (tidak terautentikasi)
- **Preconditions**: Organization slug valid, rate limit belum tercapai (5/menit per IP)
- **Main Flow**:
  1. Pengguna mengisi formulir pendaftaran.
  2. Sistem memvalidasi input dan rate limit.
  3. Sistem membuat user dengan status `pending`.
  4. Sistem membuat membership `invited` dengan role `borrower`.
  5. Sistem menunggu aktivasi oleh admin.
- **Alternative Flow**: Jika organization_slug tidak valid, sistem mengembalikan 404.
- **Expected Result**: User terdaftar dengan status pending, menunggu aktivasi admin.
- **Priority**: High
- **Implementation Status**: Implemented (`AuthController@register`, `StoreLoanRequest`)

### FR-002: User Login
- **Requirement Name**: Session Login with Active Account Gate
- **Description**: Pengguna login dengan email dan kata sandi. Sistem verifikasi hash, menolak akun nonaktif dengan 403, regenerasi session ID, dan menyimpan active_organization_id.
- **Actor**: Pengguna terdaftar
- **Preconditions**: User memiliki membership aktif di minimal satu organisasi
- **Main Flow**:
  1. Pengguna mengisi email dan kata sandi.
  2. Sistem memverifikasi kredensial.
  3. Sistem memeriksa status akun (aktif/pending/inaktif).
  4. Sistem meregenerasi session ID dan menyimpan konteks organisasi.
  5. Sistem mengembalikan data user, organisasi, dan role.
- **Alternative Flow**: Kredensial salah mengembalikan 422 dengan pesan generik (tidak ada enumerasi user). Akun tidak aktif mengembalikan 403.
- **Expected Result**: User terautentikasi dengan session aktif dan konteks organisasi.
- **Priority**: High
- **Implementation Status**: Implemented (`AuthController@login`)

### FR-003: Multi-Organization Membership
- **Requirement Name**: Multi-Organization Membership Switch
- **Description**: Pengguna dapat memiliki keanggotaan dalam beberapa organisasi dan beralih antara organisasi aktif.
- **Actor**: Pengguna terautentikasi
- **Preconditions**: User memiliki lebih dari satu membership aktif
- **Main Flow**:
  1. Pengguna memilih organisasi lain dari pemilih organisasi.
  2. Sistem memvalidasi membership aktif pada organisasi target.
  3. Sistem mengubah active_organization_id dalam session.
  4. Sistem mengembalikan role baru pada organisasi target.
- **Alternative Flow**: Jika tidak ada membership aktif, sistem mengembalikan 403.
- **Expected Result**: Konteks organisasi beralih, role diperbarui sesuai membership baru.
- **Priority**: High
- **Implementation Status**: Implemented (`AuthController@switchOrganization`)

## 4.2 Asset Management

### FR-004: Create Asset
- **Requirement Name**: Create Asset Record
- **Description**: Admin atau operator membuat catatan aset baru dengan kode, nama, deskripsi, kategori, lokasi, nomor seri, tanggal pembelian, harga, garansi, dan foto hingga 10 gambar.
- **Actor**: Admin, Operator
- **Preconditions**: Konteks organisasi aktif, kategori dan lokasi sudah ada
- **Main Flow**:
  1. Pengguna mengisi formulir aset.
  2. Sistem memvalidasi input (kode unik per organisasi, serial_number unik, warranty setelah purchase_date).
  3. Sistem membuat aset dengan status `active` dan kondisi `good`.
  4. Sistem menyimpan foto hingga 10 gambar.
- **Alternative Flow**: Jika kode atau serial_number duplikat, sistem mengembalikan error validasi.
- **Expected Result**: Aset baru dibuat dan muncul dalam katalog.
- **Priority**: High
- **Implementation Status**: Implemented (`AssetController@store`, `StoreAssetRequest`)

### FR-005: Browse Asset Catalog
- **Requirement Name**: Search and Browse Asset Catalog
- **Description**: Pengguna dapat mencari aset dengan full-text search, filter kategori, lokasi, dan status, dengan paginasi 24 per halaman.
- **Actor**: Semua role (Borrower, Operator, Admin)
- **Preconditions**: Konteks organisasi aktif
- **Main Flow**:
  1. Pengguna memasukkan kata kunci pencarian dan filter.
  2. Sistem menampilkan daftar aset yang tersedia (non-retired).
  3. Peminjam hanya melihat kolom publik, tanpa detail sensitif.
- **Alternative Flow**: Jika tidak ada aset yang cocok, sistem menampilkan kosong.
- **Expected Result**: Daftar aset difilter dan dipaginasi sesuai kriteria.
- **Priority**: High
- **Implementation Status**: Implemented (`AssetController@index`)

### FR-006: Retire Asset
- **Requirement Name**: Retire Asset with Reason
- **Description**: Admin mencabut aset dengan alasan (3-2000 karakter). Aset yang dicabut tidak muncul dalam katalog peminjam.
- **Actor**: Admin
- **Preconditions**: Aset ada, belum dicabut
- **Main Flow**:
  1. Admin memilih aset dan mengisi alasan pencabutan.
  2. Sistem memvalidasi alasan (3-2000 karakter).
  3. Sistem mengubah lifecycle_status ke `retired`.
- **Alternative Flow**: Jika aset sudah dicabut, sistem mengembalikan 422.
- **Expected Result**: Aset berstatus retired dan tidak tersedia untuk peminjaman.
- **Priority**: High
- **Implementation Status**: Implemented (`AssetController@retire`, `RetireAssetRequest`)

### FR-007: Manage Categories
- **Requirement Name**: Create, Edit, Delete Asset Categories
- **Description**: Admin mengelola kategori aset per organisasi. Nama kategori unik di antara baris hidup. Tidak dapat dihapus jika masih digunakan oleh aset.
- **Actor**: Admin
- **Preconditions**: Konteks organisasi aktif
- **Main Flow**:
  1. Admin membuat/mengedit/menghapus kategori.
  2. Sistem memvalidasi nama unik dan ketersediaan referensi aset.
- **Alternative Flow**: Jika kategori masih digunakan, penghapusan diblokir.
- **Expected Result**: Kategori diperbarui atau dihapus sesuai aksi.
- **Priority**: Medium
- **Implementation Status**: Implemented (`CategoryController`)

### FR-008: Manage Locations
- **Requirement Name**: Create, Edit, Delete Hierarchical Locations
- **Description**: Admin mengelola lokasi penyimpanan hierarkis hingga 4 level. Lokasi tidak dapat dipindahkan ke bawah keturunannya sendiri.
- **Actor**: Admin
- **Preconditions**: Konteks organisasi aktif
- **Main Flow**:
  1. Admin membuat/mengedit/menghapus lokasi dengan parent_id opsional.
  2. Sistem memvalidasi kedalaman maksimal 4 level dan hindari siklus.
- **Alternative Flow**: Jika lokasi memiliki anak atau aset, penghapusan diblokir.
- **Expected Result**: Lokasi diperbarui sesuai hierarki yang valid.
- **Priority**: Medium
- **Implementation Status**: Implemented (`LocationController`)

## 4.3 Availability & Reservation

### FR-009: Check Asset Availability
- **Requirement Name**: Availability Evaluation
- **Description**: Sistem mengevaluasi ketersediaan aset untuk periode tertentu, mencakup lifecycle blocking, reservation overlap, dan pelanggaran kebijakan.
- **Actor**: Borrower, Operator, Admin
- **Preconditions**: Konteks organisasi aktif, ID aset dan periode valid
- **Main Flow**:
  1. Sistem memeriksa lifecycle status aset.
  2. Sistem memeriksa reservation overlap dengan exclusion constraint.
  3. Sistem memeriksa kebijakan peminjaman (durasi, notifikasi, kuota, dll.).
  4. Sistem mengembalikan requestable, alasan, dan periode blocking.
- **Alternative Flow**: Jika aset tidak tersedia, sistem mengembalikan alasan penolakan.
- **Expected Result**: Informasi ketersediaan per aset dengan alasan yang dapat dibaca.
- **Priority**: High
- **Implementation Status**: Implemented (`AvailabilityService@evaluate`, `AvailabilityController@show`)

### FR-010: Database-Level Double-Booking Prevention
- **Requirement Name**: Exclusion Constraint on Loan Reservations
- **Description**: PostgreSQL EXCLUDE constraint mencegah dua reservasi untuk aset yang sama dengan periode tumpang tindih.
- **Actor**: Sistem
- **Preconditions**: Extension `btree_gist` diaktifkan
- **Main Flow**:
  1. Dua persetujuan bersamaan untuk aset yang sama dan periode overlap.
  2. Basis data menolak satu dari keduanya dengan SQLSTATE 23P01.
  3. Aplikasi menterjemahkan ke pesan konflik pengguna.
- **Alternative Flow**: Tidak ada (jaminan basis data).
- **Expected Result**: Tidak ada double-booking yang dapat commit ke basis data.
- **Priority**: High
- **Implementation Status**: Implemented (`loan_reservations` migration)

## 4.4 Lending Lifecycle

### FR-011: Create Loan Request
- **Requirement Name**: Submit Loan Request
- **Description**: Peminjam mengajukan permintaan pinjam dengan starts_at, ends_at, tujuan, dan 1-20 aset yang berbeda. Reservasi tidak dibuat pada waktu permintaan.
- **Actor**: Borrower
- **Preconditions**: Konteks organisasi aktif, aset tersedia, kuota belum tercapai
- **Main Flow**:
  1. Peminjam memilih aset dan periode peminjaman.
  2. Sistem mengevaluasi ketersediaan dalam transaksi.
  3. Sistem membuat loan dengan status `requested` dan loan_items.
  4. Sistem mengirim notifikasi `loan.requested` ke manajemen.
- **Alternative Flow**: Jika ketersediaan tidak memenuhi, sistem mengembalikan error validasi.
- **Expected Result**: Loan dibuat dengan status requested, notifikasi dikirim.
- **Priority**: High
- **Implementation Status**: Implemented (`LoanController@store`, `LoanService@create`)

### FR-012: Approve/Reject Loan
- **Requirement Name**: Approve or Reject Loan Request
- **Description**: Operator atau admin meninjau permintaan, menyetujui (membuat reservasi) atau menolak dengan alasan.
- **Actor**: Operator, Admin
- **Preconditions**: Loan berstatus `requested`, konteks organisasi aktif
- **Main Flow (Approve)**:
  1. Sistem mengunci loan dan aset dengan `lockForUpdate`.
  2. Sistem mengevaluasi ketersediaan ulang.
  3. Sistem membuat reservasi per aset (exclusion constraint sebagai jaminan terakhir).
  4. Sistem mengatur `approved_by`, `approved_at`, `due_at`.
  5. Sistem mengirim notifikasi `loan.approved` ke peminjam.
- **Main Flow (Reject)**:
  1. Sistem mengubah status ke `rejected` dengan alasan (3-2000 karakter).
  2. Sistem mengirim notifikasi `loan.rejected` ke peminjam.
- **Alternative Flow**: Jika transisi tidak valid, sistem mengembalikan error.
- **Expected Result**: Loan disetujui dengan reservasi atau ditolak dengan alasan.
- **Priority**: High
- **Implementation Status**: Implemented (`LoanController@approve`, `reject`)

### FR-013: Checkout Loan
- **Requirement Name**: Asset Handover (Checkout)
- **Description**: Operator melakukan serah terima aset dengan pencatatan kondisi per aset. Kondisi buruk menahan, kondisi tidak bisa dipakai membatalkan dan mengarahkan ke perbaikan.
- **Actor**: Operator, Admin
- **Preconditions**: Loan berstatus `approved`, jendela pengambilan masih terbuka
- **Main Flow**:
  1. Operator mencatat kondisi setiap aset dalam loan.
  2. Sistem memvalidasi daftar aset cocok dengan loan items.
  3. Jika ada kondisi `poor`: checkout ditahan untuk inspeksi.
  4. Jika ada kondisi `unserviceable`: checkout dibatalkan, aset ke perbaikan.
  5. Jika semua baik: loan berstatus `checked_out`, reservasi diupdate.
- **Alternative Flow**: Jika jendela pengambilan lewat, sistem mengembalikan error.
- **Expected Result**: Aset diserahkan dengan catatan kondisi, atau checkout dibatalkan/ditahan.
- **Priority**: High
- **Implementation Status**: Implemented (`LoanController@checkout`, `OperationsService@checkout`)

### FR-014: Return Loan (Check-in)
- **Requirement Name**: Asset Return (Check-in)
- **Description**: Operator menerima pengembalian aset, mencatat kondisi, menutup loan, dan memindahkan aset ke `awaiting_inspection`.
- **Actor**: Operator, Admin
- **Preconditions**: Loan berstatus `checked_out`
- **Main Flow**:
  1. Operator mencatat kondisi setiap aset yang dikembalikan.
  2. Sistem mengatur `returned_at`, `returned_by`, `is_late`.
  3. Sistem menghapus reservasi dan mengubah aset ke `awaiting_inspection`.
  4. Sistem mengirim notifikasi `loan.returned` dan `loan.return_confirmed`.
- **Alternative Flow**: Tidak ada pengembalian sebagian (semua aset dalam loan harus dikembalikan).
- **Expected Result**: Loan berstatus returned, aset menunggu inspeksi.
- **Priority**: High
- **Implementation Status**: Implemented (`LoanController@checkin`, `OperationsService@checkin`)

### FR-015: Cancel Loan
- **Requirement Name**: Cancel Loan Request or Approval
- **Description**: Peminjam dapat membatalkan pinjaman `requested` atau `approved` (jika kebijakan mengizinkan). Admin dapat membatalkan pinjaman siapa saja dengan alasan wajib.
- **Actor**: Borrower, Operator, Admin
- **Preconditions**: Loan berstatus `requested` atau `approved`
- **Main Flow**:
  1. Sistem memvalidasi hak pembatalan berdasarkan role dan kebijakan.
  2. Sistem mengubah status ke `cancelled` dan menghapus reservasi.
  3. Sistem mengirim notifikasi `loan.cancelled`.
- **Alternative Flow**: Jika admin membatalkan pinjaman orang lain, alasan wajib diisi.
- **Expected Result**: Loan dibatalkan, reservasi dihapus, aset tersedia kembali.
- **Priority**: High
- **Implementation Status**: Implemented (`LoanController@cancel`, `LoanService@cancel`)

## 4.5 Handover Operations (Inspection)

### FR-016: Standalone Asset Inspection
- **Requirement Name**: Inspect Returned Asset
- **Description**: Operator memeriksa aset dalam status `awaiting_inspection`. Kondisi baik kembali ke `active`, buruk ke `under_maintenance`.
- **Actor**: Operator, Admin
- **Preconditions**: Aset berstatus `awaiting_inspection`
- **Main Flow**:
  1. Sistem mengambil catatan kondisi terbaru.
  2. Jika kondisi blocking (`poor`/`unserviceable`): aset ke `under_maintenance`.
  3. Jika kondisi baik: aset kembali ke `active`.
  4. Sistem mencatat jejak audit `asset.inspected`.
- **Alternative Flow**: Aset yang dicabut tidak dapat diaktifkan kembali.
- **Expected Result**: Aset dikembalikan ke sirkulasi atau dikirim ke perbaikan.
- **Priority**: High
- **Implementation Status**: Implemented (`InspectionController@store`, `OperationsService@inspect`)

## 4.6 Issue Reporting

### FR-017: Report Issue
- **Requirement Name**: Report Asset Issue
- **Description**: Setiap anggota dapat melaporkan masalah pada aset dengan tipe (damage/loss/other), severity (low/medium/high/critical), deskripsi, dan foto hingga 10 gambar.
- **Actor**: Semua role
- **Preconditions**: Aset tidak berstatus retired
- **Main Flow**:
  1. Pengguna melaporkan masalah dengan detail dan foto.
  2. Jika severity `critical`, minimal satu foto wajib.
  3. Sistem menerapkan severity ke lifecycle aset (medium → awaiting_inspection, high/critical → under_maintenance).
  4. Sistem mengirim notifikasi `issue.reported` ke manajemen jika severity high/critical.
- **Alternative Flow**: Jika aset retired, pelaporan ditolak.
- **Expected Result**: Issue dibuat, lifecycle aset diperbarui jika diperlukan.
- **Priority**: High
- **Implementation Status**: Implemented (`IssueController@store`, `IssueService@create`)

### FR-018: Review/Resolve/Dismiss Issue
- **Requirement Name**: Issue Workflow Management
- **Description**: Operator atau admin meninjau (open → reviewing), menyelesaikan (reviewing → resolved dengan catatan), atau menolak (dismissed dengan alasan).
- **Actor**: Operator, Admin
- **Preconditions**: Issue berstatus `open` atau `reviewing`
- **Main Flow**:
  1. Operator meninjau issue dan menetapkan diri sebagai penanggung jawab.
  2. Operator menyelesaikan dengan catatan resolusi atau menolak dengan alasan.
  3. Sistem mencatat jejak audit setiap transisi.
- **Alternative Flow**: Issue dapat dikembalikan dari reviewing ke open.
- **Expected Result**: Issue berstatus terminal (resolved atau dismissed).
- **Priority**: Medium
- **Implementation Status**: Implemented (`IssueController@review`, `resolve`, `dismiss`)

## 4.7 Maintenance Tickets

### FR-019: Create Maintenance Ticket
- **Requirement Name**: Create Maintenance Ticket from Asset
- **Description**: Operator atau admin membuat tiket perbaikan untuk aset, opsional terhubung ke issue. Satu tiket blocking per aset. Aset pindah ke `under_maintenance`.
- **Actor**: Operator, Admin
- **Preconditions**: Aset tidak retired, tidak ada tiket blocking lain
- **Main Flow**:
  1. Sistem memeriksa tidak ada tiket blocking lain pada aset.
  2. Sistem membuat tiket dengan status `open` dan prioritas dari issue severity.
  3. Sistem mengubah aset ke `under_maintenance`.
  4. Sistem mencatat `maintenance_logs` dan jejak audit.
- **Alternative Flow**: Jika sudah ada tiket blocking, pembuatan ditolak.
- **Expected Result**: Tiket perbaikan dibuat, aset dikunci dari peminjaman.
- **Priority**: High
- **Implementation Status**: Implemented (`MaintenanceTicketController@store`, `MaintenanceService@create`)

### FR-020: Assign Maintenance Ticket
- **Requirement Name**: Assign Technician to Ticket
- **Description**: Operator atau admin menugaskan tiket ke anggota organisasi (bisa borrower sebagai teknisi). Tiket berstatus `assigned`.
- **Actor**: Operator, Admin
- **Preconditions**: Tiket berstatus `open`
- **Main Flow**:
  1. Sistem menetapkan assignee pada tiket.
  2. Sistem mengubah status ke `assigned`.
  3. Sistem mencatat `maintenance_logs` dan jejak audit.
- **Alternative Flow**: Tidak ada (assignee opsional).
- **Expected Result**: Tiket ditugaskan, status assigned.
- **Priority**: Medium
- **Implementation Status**: Implemented (`MaintenanceTicketController@assign`, `MaintenanceService@assign`)

### FR-021: Start Maintenance Work
- **Requirement Name**: Start Maintenance Work
- **Description**: Teknisi memulai pekerjaan perbaikan. Tiket berstatus `in_progress`.
- **Actor**: Operator, Admin (assignee)
- **Preconditions**: Tiket berstatus `assigned`
- **Main Flow**:
  1. Sistem mengubah status tiket ke `in_progress`.
  2. Sistem mencatat `maintenance_logs` dan jejak audit.
- **Alternative Flow**: Tidak dapat dimulai jika tiket dalam status lain.
- **Expected Result**: Tiket berstatus in_progress.
- **Priority**: Medium
- **Implementation Status**: Implemented (`MaintenanceTicketController@start`, `MaintenanceService@start`)

### FR-022: Complete Maintenance Work
- **Requirement Name**: Complete Maintenance Work
- **Description**: Teknisi menyelesaikan pekerjaan. Tiket berstatus `awaiting_verification`, aset pindah ke `awaiting_inspection`.
- **Actor**: Operator, Admin (assignee)
- **Preconditions**: Tiket berstatus `in_progress`
- **Main Flow**:
  1. Sistem mengubah status tiket ke `awaiting_verification`.
  2. Sistem mengubah aset ke `awaiting_inspection`.
  3. Sistem mencatat `maintenance_logs` dan jejak audit.
- **Alternative Flow**: Tiket dapat dialihkan ke awaiting_parts jika menunggu komponen.
- **Expected Result**: Tiket menunggu verifikasi, aset menunggu inspeksi.
- **Priority**: Medium
- **Implementation Status**: Implemented (`MaintenanceTicketController@complete`, `MaintenanceService@complete`)

### FR-023: Verify Maintenance Result
- **Requirement Name**: Four-Eyes Verification
- **Description**: Verifikasi harus dilakukan oleh orang selain penugas. Kondisi blokir gagal verifikasi (kembali ke in_progress), kondisi layak menyelesaikan tiket dan mengembalikan aset ke `active`.
- **Actor**: Operator, Admin (bukan assignee)
- **Preconditions**: Tiket berstatus `awaiting_verification`, verifikator != assignee
- **Main Flow**:
  1. Sistem memvalidasi verifikator bukan assignee.
  2. Sistem membuat catatan kondisi dari verifikasi.
  3. Jika kondisi blocking: tiket kembali ke `in_progress`, aset ke `under_maintenance`.
  4. Jika kondisi baik: tiket `resolved`, aset ke `active`, issue terhubung ditutup otomatis.
  5. Sistem mencatat `maintenance_logs` dan jejak audit.
- **Alternative Flow**: Verifikasi gagal, pekerjaan perlu diperbaiki ulang.
- **Expected Result**: Tiket resolved atau kembali ke in_progress, aset diperbarui.
- **Priority**: High
- **Implementation Status**: Implemented (`MaintenanceTicketController@verify`, `MaintenanceService@verify`)

### FR-024: Cancel Maintenance Ticket
- **Requirement Name**: Cancel Maintenance Ticket
- **Description**: Operator atau admin membatalkan tiket dengan alasan wajib. Aset kembali ke sirkulasi jika kondisi baik.
- **Actor**: Operator, Admin
- **Preconditions**: Tiket dalam status blocking (open, assigned, in_progress, awaiting_parts, awaiting_verification)
- **Main Flow**:
  1. Sistem memvalidasi alasan pembatalan tidak kosong.
  2. Sistem mengubah status tiket ke `cancelled`.
  3. Sistem mengembalikan aset ke `active` atau `awaiting_inspection` berdasarkan kondisi.
  4. Sistem mencatat `maintenance_logs` dan jejak audit.
- **Alternative Flow**: Jika alasan kosong, pembatalan ditolak.
- **Expected Result**: Tiket dibatalkan, aset dikembalikan ke sirkulasi jika memungkinkan.
- **Priority**: Medium
- **Implementation Status**: Implemented (`MaintenanceTicketController@cancel`, `MaintenanceService@cancel`)

## 4.8 Organization Policy

### FR-025: Configure Organization Policy
- **Requirement Name**: Set Organization Lending Policy
- **Description**: Admin mengonfigurasi kebijakan peminjaman per organisasi: durasi maksimal/minimal, jendela pemesanan, notifikasi, jendela pengambilan, kuota, dan pembatalan peminjam.
- **Actor**: Admin
- **Preconditions**: Konteks organisasi aktif
- **Main Flow**:
  1. Admin mengatur nilai kebijakan dalam batasan basis data.
  2. Sistem menyimpan atau mengembalikan default jika belum ada baris.
  3. Sistem me-reset cache kebijakan setelah perubahan.
- **Alternative Flow**: Jika belum ada baris kebijakan, sistem menggunakan default dalam memori.
- **Expected Result**: Kebijakan organisasi diterapkan pada semua peminjaman.
- **Priority**: High
- **Implementation Status**: Implemented (`OrganizationPolicyController`)

## 4.9 Notifications & Reminders

### FR-026: In-App Notifications
- **Requirement Name**: Notification for Loan State Changes
- **Description**: Sistem menyimpan notifikasi dalam aplikasi untuk setiap perubahan status peminjaman, dengan target penerima berdasarkan role.
- **Actor**: Sistem
- **Preconditions**: User terautentikasi
- **Main Flow**:
  1. Sistem mencatat notifikasi pada setiap transisi status loan.
  2. Peminjam diberi tahu tentang pinjamannya sendiri.
  3. Manajemen (operator/admin) diberi tahu tentang permintaan, pembatalan, pengembalian, dan issue tinggi/kritis.
- **Alternative Flow**: Pengirim aksi tidak menerima notifikasi atas aksi sendiri (anti-noise).
- **Expected Result**: Notifikasi tersimpan dan dapat dilihat oleh penerima yang berhak.
- **Priority**: High
- **Implementation Status**: Implemented (`NotificationDispatcher`)

### FR-027: Hourly Reminder Command
- **Requirement Name**: Scheduled Loan Reminders
- **Description**: Perintah `loans:send-reminders` berjalan per jam untuk mengirim pengingat pengambilan (12 jam sebelum tenggat), tenggat (3 hari sebelum due_at), dan keterlambatan.
- **Actor**: Sistem (scheduler)
- **Preconditions**: Cron terkonfigurasi untuk menjalankan `schedule:run`
- **Main Flow**:
  1. Scheduler menjalankan perintah per jam.
  2. Sistem mengirim pengingat berdasarkan aturan waktu.
  3. Deduplikasi per kunci mencegah notifikasi duplikat.
- **Alternative Flow**: Tidak ada (proses otomatis).
- **Expected Result**: Pengingat terkirim kepada peminjam yang relevan.
- **Priority**: Medium
- **Implementation Status**: Implemented (`SendLoanReminders` command, `routes/console.php`)

## 4.10 Analytics & Reporting

### FR-028: Admin Dashboard Overview
- **Requirement Name**: Organization Analytics Overview
- **Description**: Admin melihat ringkasan: jumlah aset per lifecycle/kondisi, aset bermasalah, pinjaman per status, terlambat, issue terbuka, tiket terbuka, anggota per role.
- **Actor**: Admin
- **Preconditions**: Konteks organisasi aktif
- **Main Flow**:
  1. Admin mengakses dasbor admin.
  2. Sistem mengembalikan agregat data organisasi.
  3. Sistem menampilkan daftar aset bermasalah teratas.
- **Alternative Flow**: Tidak ada.
- **Expected Result**: Ringkasan analitik organisasi ditampilkan.
- **Priority**: Medium
- **Implementation Status**: Implemented (`AdminOverviewController`, `AnalyticsService@overview`)

### FR-029: CSV Export Reports
- **Requirement Name**: Export Reports to CSV
- **Description**: Admin mengekspor laporan utilizasi, aset bermasalah, dan peminjaman ke format CSV (maksimal 1000 baris).
- **Actor**: Admin
- **Preconditions**: Konteks organisasi aktif
- **Main Flow**:
  1. Admin memilih jenis laporan dan periode.
  2. Sistem menghasilkan file CSV dengan data agregat.
  3. Sistem mengirim file sebagai respons download.
- **Alternative Flow**: Jika data melebihi 1000 baris, data dipotong.
- **Expected Result**: File CSV tersedia untuk diunduh.
- **Priority**: Medium
- **Implementation Status**: Implemented (`AnalyticsController@export`)

## 4.11 Audit Trail

### FR-030: Append-Only Audit Journal
- **Description**: Setiap mutasi state mencatat baris `audit_events` dengan aktor, subjek, before/after JSONB, konteks, IP, user agent, dan request ID. Penolakan akses juga dicatat.
- **Actor**: Sistem
- **Preconditions**: User terautentikasi
- **Main Flow**:
  1. Sistem mencatat audit event dalam transaksi yang sama dengan mutasi bisnis.
  2. Audit tidak dapat mengubah state domain, hanya mencatatnya.
  3. Penolakan akses (403/404) dicatat sebagai `access_denied`.
- **Alternative Flow**: Kegagalan audit tidak membatalkan hasil bisnis (isolasi transaksi).
- **Expected Result**: Setiap perubahan data memiliki jejak audit yang dapat ditelusuri.
- **Priority**: High
- **Implementation Status**: Implemented (`AuditRecorder`, exception handler in `bootstrap/app.php`)

---

# Chapter 5. Non-Functional Requirements

| ID | Kategori | Requirement | Status | Keterangan |
|----|----------|-------------|--------|------------|
| NFR-01 | Performance | Respons API < 500ms untuk endpoint utama | Terpenuhi | Query-budget tests memastikan N+1 tidak terjadi |
| NFR-02 | Security | Tenant isolation fail-closed | Terpenuhi | `BelongsToOrganization` trait, `whereRaw('1 = 0')` tanpa konteks |
| NFR-03 | Security | Session-based auth + CSRF | Terpenuhi | Laravel web middleware, tidak ada token |
| NFR-04 | Security | Password hashing (bcrypt 12 rounds) | Terpenuhi | `BCRYPT_ROUNDS=12` |
| NFR-05 | Security | Append-only audit tables | Terpenuhi | Database triggers mencegah UPDATE/DELETE |
| NFR-06 | Security | CSRF protection | Terpenuhi | XSRF-TOKEN cookie + X-XSRF-TOKEN header |
| NFR-07 | Reliability | Database transactions for state transitions | Terpenuhi | Semua layanan menggunakan `DB::transaction` |
| NFR-08 | Reliability | Double-booking prevention | Terpenuhi | PostgreSQL EXCLUDE gist constraint |
| NFR-09 | Data Integrity | CHECK constraints on status vocabularies | Terpenuhi | Semua tabel domain memiliki CHECK constraint |
| NFR-010 | Data Integrity | Foreign key constraints with cascade/restrict | Terpenuhi | Semua relasi tabel menggunakan foreign key |
| NFR-011 | Maintainability | Thin controllers, fat services | Terpenuhi | Pola service pattern diimplementasikan |
| NFR-012 | Maintainability | API Resources for response transformation | Terpenuhi | 16 resource classes |
| NFR-013 | Usability | UI dalam Bahasa Indonesia | Terpenuhi | Salinan antarmuka hardcoded dalam Bahasa Indonesia |
| NFR-014 | Usability | Monochrome design, zero radius | Terpenuhi | `DESAIN-INTERNAL.md` design contract |
| NFR-015 | Usability | 44px minimum touch target | Terpenuhi | `base.css` menentukan target sentuh minimal |
| NFR-016 | Accessibility | `prefers-reduced-motion` honored | Terpenuhi | `motion.js` menghormati pengaturan sistem |
| NFR-017 | Accessibility | Focus visible rings | Terpenuhi | Global focus style tidak dihapus |
| NFR-018 | Compatibility | PostgreSQL 18 with `btree_gist` | Terpenuhi | Extension diperlukan untuk exclusion constraint |
| NFR-019 | Compatibility | PHP 8.3+, Laravel 13 | Terpenuhi | `composer.json` menentukan versi |
| NFR-020 | Scalability | Multi-tenant organization isolation | Terpenuhi | Setiap data tenant difilter oleh `organization_id` |
| NFR-021 | Reliability | Notification failures don't rollback business | Terpenuhi | Notifikasi dikirim setelah commit transaksi |
| NFR-022 | Reliability | CSRF 419 retry mechanism | Terpenuhi | Frontend me-prime ulang dan mencoba sekali lagi |
| NFR-023 | Performance | CSV export capped at 1000 rows | Terpenuhi | `AnalyticsService::EXPORT_LIMIT = 1000` |
| NFR-024 | Security | Generic error messages (no user enumeration) | Terpenuhi | Login salah mengembalikan pesan generik |
| NFR-025 | Security | Rate limiting on login/register | Terpenuhi | 5/menit per IP (register), per email+IP (login) |

**Persyaratan yang belum terpenuhi (Target untuk versi mendatang):**

| ID | Kategori | Requirement | Target |
|----|----------|-------------|--------|
| NFR-T01 | Availability | Load balancing dan clustering | V3 |
| NFR-T02 | Performance | Redis caching layer | V3 |
| NFR-T03 | Security | SSO / OAuth2 integrasi | V3 |
| NFR-T04 | Usability | Multi-language (i18n) | V3 |
| NFR-T05 | Scalability | Mobile native application | V3 |

# Chapter 6. Use Case Analysis

## 6.1 Use Case Diagram (Mermaid)

```mermaid
flowchart LR
    classDef actor fill:#14110d,color:#ffffff,stroke:#14110d,stroke-width:1px;
    classDef uc fill:#fdf0dd,color:#14110d,stroke:#d97706,stroke-width:1px;

    B(["Peminjam"]):::actor
    O(["Operator"]):::actor
    A(["Admin"]):::actor
    AU(["Auditor / Pemilik"]):::actor
    S(["Sistem (Scheduler)"]):::actor

    subgraph P1["Identitas & Tenan"]
        UC1(["Daftar ke organisasi"]):::uc
        UC2(["Login / Logout"]):::uc
        UC3(["Beralih organisasi aktif"]):::uc
        UC4(["Kelola profil"]):::uc
    end
    subgraph P2["Katalog Aset"]
        UC5(["Telusuri katalog aset"]):::uc
        UC6(["Buat / edit aset"]):::uc
        UC7(["Cabut aset"]):::uc
        UC8(["Kelola kategori"]):::uc
        UC9(["Kelola lokasi hierarkis"]):::uc
    end
    subgraph P3["Ketersediaan & Reservasi"]
        UC10(["Cek ketersediaan aset"]):::uc
        UC11(["Ajukan pinjam (1-20 aset)"]):::uc
        UC12(["Setujui / tolak pinjam"]):::uc
        UC13(["Batalkan pinjam"]):::uc
    end
    subgraph P4["Operasi Handover"]
        UC14(["Serah terima aset (checkout)"]):::uc
        UC15(["Terima kembali aset (check-in)"]):::uc
        UC16(["Inspeksi mandiri aset"]):::uc
    end
    subgraph P5["Masalah & Perbaikan"]
        UC17(["Laporkan masalah aset"]):::uc
        UC18(["Tinjau / selesaikan / tolak issue"]):::uc
        UC19(["Buat tiket perbaikan"]):::uc
        UC20(["Tugaskan teknisi"]):::uc
        UC21(["Mulai / selesaikan pekerjaan"]):::uc
        UC22(["Verifikasi hasil perbaikan (4 mata)"]):::uc
        UC23(["Batalkan tiket perbaikan"]):::uc
    end
    subgraph P6["Kebijakan & Laporan"]
        UC24(["Konfigurasi kebijakan organisasi"]):::uc
        UC25(["Lihat dasbor analitik"]):::uc
        UC26(["Ekspor laporan CSV"]):::uc
        UC27(["Lihat jejak audit"]):::uc
    end
    subgraph P7["Notifikasi"]
        UC28(["Pengingat pinjam (scheduler per jam)"]):::uc
    end

    B --- UC1
    B --- UC2
    B --- UC3
    B --- UC4
    B --- UC5
    B --- UC10
    B --- UC11
    B --- UC13
    B --- UC17
    B --- UC28

    O --- UC2
    O --- UC3
    O --- UC4
    O --- UC5
    O --- UC6
    O --- UC10
    O --- UC11
    O --- UC12
    O --- UC13
    O --- UC14
    O --- UC15
    O --- UC16
    O --- UC17
    O --- UC18
    O --- UC19
    O --- UC20
    O --- UC21
    O --- UC22
    O --- UC23

    A --- UC2
    A --- UC3
    A --- UC4
    A --- UC5
    A --- UC6
    A --- UC7
    A --- UC8
    A --- UC9
    A --- UC10
    A --- UC11
    A --- UC12
    A --- UC13
    A --- UC14
    A --- UC15
    A --- UC16
    A --- UC17
    A --- UC18
    A --- UC19
    A --- UC20
    A --- UC21
    A --- UC22
    A --- UC23
    A --- UC24
    A --- UC25
    A --- UC26
    A --- UC27

    AU --- UC5
    AU --- UC25
    AU --- UC27

    S --- UC28
```

## 6.2 Actor Description

| Aktor | Deskripsi |
|-------|-----------|
| Peminjam (Borrower) | Staf organisasi yang meminjam peralatan, mengajukan permintaan, dan melaporkan masalah. |
| Operator | Staf operasional yang menangani serah terima, pengembalian, inspeksi, dan tiket perbaikan. |
| Admin | Pemilik/manajer organisasi dengan akses penuh ke katalog, anggota, kebijakan, dan laporan. |
| Auditor / Pemilik | Membaca laporan dan jejak audit untuk kepatuhan dan akuntabilitas. |
| Sistem (Scheduler) | Proses terjadwal yang mengirim pengingat peminjaman per jam. |

## 6.3 Use Case Specification

### UC-01: Daftar ke Organisasi

**Deskripsi**: Pengguna baru mendaftar ke organisasi dengan membuat akun dan membership `invited`.

**Aktor Utama**: Pengguna baru (tidak terautentikasi)

**Preconditions**:
- Organization slug valid dan tersedia
- Rate limit pendaftaran belum tercapai (5 permintaan/menit per IP)

**Main Scenario**:
1. Pengguna mengakses halaman pendaftaran (`/register`).
2. Pengguna mengisi nama, email, kata sandi, dan organization_slug.
3. Frontend memvalidasi input dasar dan mengirim `POST /api/register`.
4. Backend memvalidasi rate limit dan input melalui `RegisterRequest`.
5. Sistem membuat `User` dengan status `pending`.
6. Sistem membuat `Membership` dengan status `invited`, role `borrower`, dan `joined_at = null`.
7. Sistem mengembalikan respons berhasil.
8. Pengguna menunggu aktivasi oleh admin.

**Alternative Scenario**:
- Jika organization_slug tidak valid: sistem mengembalikan HTTP 404.
- Jika rate limit tercapai: sistem mengembalikan HTTP 429.

**Postconditions**:
- User baru tersimpan dengan status `pending`.
- Membership baru tersimpan dengan status `invited`.
- User tidak dapat login hingga admin mengaktifkan membership.

---

### UC-02: Login / Logout

**Deskripsi**: Pengguna terdaftar login dengan session dan CSRF, atau logout untuk mengakhiri session.

**Aktor Utama**: Pengguna terdaftar

**Preconditions**:
- User memiliki membership aktif di minimal satu organisasi (untuk login berhasil)
- User sudah terautentikasi (untuk logout)

**Main Scenario (Login)**:
1. Pengguna mengakses halaman login (`/login`).
2. Pengguna memasukkan email dan kata sandi.
3. Frontend memeriksa rate limit klien sebelum mengirim request.
4. Frontend mengirim `POST /api/login` dengan kredensial.
5. Backend memverifikasi hash kata sandi melalui `LoginRequest`.
6. Sistem menolak akun nonaktif dengan HTTP 403.
7. Sistem meregenerasi session ID dan memperbarui `last_login_at`.
8. Sistem menyimpan `active_organization_id` dalam session.
9. Backend mengembalikan data user, organisasi, dan role.
10. Frontend menyimpan state autentikasi dan mengarahkan ke `/app`.

**Main Scenario (Logout)**:
1. Pengguna memilih logout dari antarmuka.
2. Frontend mengirim `POST /api/logout`.
3. Backend mengakhiri session pengguna.
4. Frontend mereset state autentikasi dan mengarahkan ke `/login`.

**Alternative Scenario**:
- Kredensial salah: HTTP 422 dengan pesan generik (tidak ada enumerasi user), event audit `auth.login_failed`.
- Akun menunggu aktivasi: HTTP 403 "Akun menunggu aktivasi".
- Akun tidak aktif: HTTP 403 "Akun tidak aktif".
- Rate limit login tercapai: HTTP 429.

**Postconditions**:
- Session aktif dengan konteks organisasi (login) atau session diakhiri (logout).

---

### UC-11: Ajukan Pinjam (1-20 Aset)

**Deskripsi**: Peminjam mengajukan permintaan peminjaman untuk satu atau lebih aset dengan periode waktu yang ditentukan.

**Aktor Utama**: Peminjam

**Preconditions**:
- Konteks organisasi aktif
- Aset yang dipilih tersedia (non-retired, lifecycle `active`)
- Kuota pinjaman aktif belum tercapai

**Main Scenario**:
1. Peminjam mencari aset melalui katalog dan memeriksa ketersediaan (`GET /api/assets/{id}/availability`).
2. Peminjam memilih 1-20 aset dan menentukan `starts_at`, `ends_at`, dan tujuan opsional.
3. Frontend mengirim `POST /api/loans` melalui `LoanController@store`.
4. `LoanService@create` mengevaluasi ketersediaan dalam transaksi.
5. Sistem membuat `Loan` dengan status `requested` dan `LoanItem` per aset.
6. Sistem mencatat jejak audit `loan.requested`.
7. Sistem mengirim notifikasi `loan.requested` ke manajemen (operator/admin).
8. Frontend menampilkan konfirmasi permintaan diajukan.

**Alternative Scenario**:
- Ketersediaan tidak memenuhi: sistem mengembalikan error validasi dengan alasan.
- Kuota pinjaman aktif tercapai: sistem menolak permintaan.
- Peminjam sudah memiliki pinjaman aktif pada salah satu aset: sistem menolak.

**Postconditions**:
- Loan baru tersimpan dengan status `requested`.
- LoanItem tersimpan per aset yang dipilih.
- Reservasi belum dibuat (hanya pada persetujuan).
- Notifikasi dikirim ke manajemen.

---

### UC-12: Setujui / Tolak Pinjam

**Deskripsi**: Operator atau admin meninjau permintaan pinjam, menyetujui (membuat reservasi) atau menolak dengan alasan.

**Aktor Utama**: Operator, Admin

**Preconditions**:
- Loan berstatus `requested`
- Konteks organisasi aktif

**Main Scenario (Setujui)**:
1. Operator membuka antrian permintaan (`GET /api/loans`).
2. Operator memilih loan dan mengirim `POST /api/loans/{id}/approve`.
3. `LoanService@approve` mengunci loan dan aset dengan `lockForUpdate`.
4. Sistem melepaskan reservasi kedaluwarsa (`releaseExpiredReservations`).
5. Sistem mengevaluasi ketersediaan ulang dalam transaksi.
6. Sistem membuat `LoanReservation` per aset (exclusion constraint sebagai jaminan terakhir).
7. Sistem mengatur `approved_by`, `approved_at`, dan `due_at`.
8. Sistem mencatat jejak audit `loan.approved`.
9. Sistem mengirim notifikasi `loan.approved` ke peminjam.

**Main Scenario (Tolak)**:
1. Operator memilih loan dan mengirim `POST /api/loans/{id}/reject` dengan alasan.
2. Sistem mengubah status ke `rejected` dengan `rejection_reason` (3-2000 karakter).
3. Sistem mencatat jejak audit `loan.rejected`.
4. Sistem mengirim notifikasi `loan.rejected` ke peminjam.

**Alternative Scenario**:
- Transisi tidak valid: "Transisi dari {status} ke {target} tidak diizinkan."
- Konflik reservasi (exclusion violation 23P01): "Aset ini sudah dipesan untuk periode itu."
- Jendela pengambilan kedaluwarsa: reservasi dilepaskan sebelum persetujuan baru.

**Postconditions**:
- Loan berstatus `approved` dengan baris reservasi, atau `rejected` dengan alasan.
- Notifikasi terkirim ke peminjam.

---

### UC-14: Serah Terima Aset (Checkout)

**Deskripsi**: Operator melakukan serah terima aset dengan pencatatan kondisi per aset.

**Aktor Utama**: Operator, Admin

**Preconditions**:
- Loan berstatus `approved`
- Jendela pengambilan masih terbuka (belum melewati `pickup_window_hours`)

**Main Scenario**:
1. Operator membuka layar serah terima (`/loans/{id}/checkout`).
2. Operator mencatat kondisi setiap aset dalam loan (excellent/good/fair/poor/unserviceable).
3. Frontend mengirim `POST /api/loans/{id}/checkout` melalui `OperationsService@checkout`.
4. Sistem memvalidasi daftar aset cocok dengan loan items.
5. Sistem mengunci loan dan aset dengan `lockForUpdate`.
6. Sistem memeriksa jendela pengambilan masih terbuka.
7. Jika ada kondisi `poor`: checkout ditahan untuk inspeksi.
8. Jika ada kondisi `unserviceable`: checkout dibatalkan, aset dikirim ke perbaikan.
9. Jika semua kondisi baik: `AssetConditionRecord` dibuat per aset, loan berstatus `checked_out`, reservasi diupdate.
10. Sistem mencatat jejak audit `loan.checked_out`.
11. Sistem mengirim notifikasi `loan.checked_out` ke peminjam.

**Alternative Scenario**:
- Kondisi `poor`: serah terima ditahan, aset perlu inspeksi.
- Kondisi `unserviceable`: serah terima dibatalkan, aset ke `under_maintenance`.
- Jendela pengambilan lewat: "Jendela pengambilan sudah lewat."

**Postconditions**:
- Loan berstatus `checked_out` dengan `checked_out_at` dan `checked_out_by`.
- AssetConditionRecord dibuat per aset.
- Reservasi status diupdate ke `checked_out`.

---

### UC-22: Verifikasi Hasil Perbaikan (4 Mata)

**Deskripsi**: Verifikasi hasil perbaikan harus dilakukan oleh orang selain penugas tiket.

**Aktor Utama**: Operator, Admin (bukan assignee)

**Preconditions**:
- Tiket berstatus `awaiting_verification`
- Verifikator bukan assignee tiket

**Main Scenario**:
1. Operator membuka detail tiket perbaikan (`/maintenance/{id}`).
2. Operator mengirim `POST /api/maintenance-tickets/{id}/verify` dengan kondisi hasil verifikasi dan foto.
3. `MaintenanceService@verify` memvalidasi verifikator bukan assignee.
4. Sistem membuat `AssetConditionRecord` dengan sumber `maintenance`.
5. Jika kondisi blocking (`poor`/`unserviceable`): tiket kembali ke `in_progress`, aset ke `under_maintenance`.
6. Jika kondisi baik: tiket berstatus `resolved`, aset kembali ke `active`, issue terhubung ditutup otomatis.
7. Sistem mencatat `maintenance_logs` dan jejak audit `maintenance.verified` atau `maintenance.verification_failed`.

**Alternative Scenario**:
- Verifikator adalah assignee: "Teknisi yang mengerjakan tidak boleh memverifikasi hasilnya sendiri."
- Kondisi blokir: tiket kembali ke `in_progress` untuk perbaikan ulang.

**Postconditions**:
- Tiket `resolved` atau kembali ke `in_progress`.
- Aset `active` atau `under_maintenance`.
- Issue terhubung dapat ditutup otomatis.

---

### UC-27: Lihat Jejak Audit

**Deskripsi**: Admin melihat jejak audit semua mutasi data dalam organisasi.

**Aktor Utama**: Admin

**Preconditions**:
- Konteks organisasi aktif
- Role admin

**Main Scenario**:
1. Admin mengakses halaman audit (`/audit`).
2. Frontend memanggil `GET /api/audit-events`.
3. Sistem mengembalikan daftar event audit dengan aktor, aksi, subjek, before/after, dan waktu.
4. Admin meninjau siapa yang mengubah data kapan.

**Alternative Scenario**: Tidak ada.

**Postconditions**: Jejak audit ditampilkan untuk review.

---

## 6.4 Relasi Aktor dengan Use Case

Tabel di bawah ini meringkas hubungan aktor dengan use case utama:

| Use Case | Peminjam | Operator | Admin | Auditor | Sistem |
|----------|----------|----------|-------|---------|--------|
| Daftar ke organisasi | ✓ | | | | |
| Login / Logout | ✓ | ✓ | ✓ | ✓ | |
| Beralih organisasi | ✓ | ✓ | ✓ | ✓ | |
| Telusuri katalog aset | ✓ | ✓ | ✓ | ✓ | |
| Buat / edit aset | | ✓ | ✓ | | |
| Cabut aset | | | ✓ | | |
| Cek ketersediaan aset | ✓ | ✓ | ✓ | | |
| Ajukan pinjam | ✓ | ✓ | ✓ | | |
| Setujui / tolak pinjam | | ✓ | ✓ | | |
| Serah terima (checkout) | | ✓ | ✓ | | |
| Terima kembali (check-in) | | ✓ | ✓ | | |
| Inspeksi mandiri | | ✓ | ✓ | | |
| Laporkan masalah | ✓ | ✓ | ✓ | | |
| Buat tiket perbaikan | | ✓ | ✓ | | |
| Verifikasi hasil perbaikan | | ✓ | ✓ | | |
| Konfigurasi kebijakan | | | ✓ | | |
| Lihat dasbor analitik | | | ✓ | | |
| Ekspor laporan CSV | | | ✓ | | |
| Lihat jejak audit | | | ✓ | ✓ | |
| Pengingat pinjam (scheduler) | | | | | ✓ |

---

# Chapter 7. Activity Diagram

## 7.1 Authentication Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Pengguna akses /login]
    A1 --> A2[Masukkan email dan kata sandi]
    A2 --> A3[Frontend cek rate limit klien]
    A3 --> D1{Rate limit tercapai?}
    D1 -- Ya --> X1[Tampilkan error 429] --> E([End])
    D1 -- Tidak --> A4[Kirim POST /api/login]
    A4 --> D2{Kredensial valid?}
    D2 -- Tidak --> X2[422 + audit login_failed] --> E
    D2 -- Ya --> D3{Akun pending / inaktif?}
    D3 -- Ya --> X3[Kembalikan 403] --> E
    D3 -- Tidak --> A5[Regenerate session ID]
    A5 --> A6[Simpan active_organization_id]
    A6 --> A7[Kembalikan user, organisasi, role]
    A7 --> A8[Frontend simpan state auth]
    A8 --> A9[Arahkan ke /app] --> E
```

## 7.2 Loan Request Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Peminjam memilih aset dan periode]
    A1 --> A2[Frontend cek ketersediaan GET /availability]
    A2 --> D1{Aset tersedia?}
    D1 -- Tidak --> X1[Tampilkan alasan penolakan] --> E([End])
    D1 -- Ya --> A3[Kirim POST /api/loans]
    A3 --> A4[LoanService evaluasi ketersediaan dalam transaksi]
    A4 --> D2{Requestable?}
    D2 -- Tidak --> X2[Kembalikan error validasi] --> E
    D2 -- Ya --> A5[Buat Loan status requested]
    A5 --> A6[Buat LoanItem per aset]
    A6 --> A7[Catat audit loan.requested]
    A7 --> A8[Kirim notifikasi loan.requested ke manajemen]
    A8 --> E
```

## 7.3 Loan Approval Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Operator pilih loan status requested]
    A1 --> A2[Kirim POST /api/loans/id/approve]
    A2 --> A3[Lock loan dan aset dengan lockForUpdate]
    A3 --> A4[Lepaskan reservasi kedaluwarsa]
    A4 --> A5[Evaluasi ketersediaan ulang]
    A5 --> D1{Konflik reservasi?}
    D1 -- Ya --> X1[Kembalikan error sudah dipesan] --> E([End])
    D1 -- Tidak --> A6[Buat LoanReservation per aset]
    A6 --> A7[Set approved_by, approved_at, due_at]
    A7 --> A8[Catat audit loan.approved]
    A8 --> A9[Kirim notifikasi loan.approved ke peminjam]
    A9 --> E
```

## 7.4 Checkout Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Operator buka layar checkout]
    A1 --> A2[Catat kondisi setiap aset]
    A2 --> A3[Kirim POST /api/loans/id/checkout]
    A3 --> A4[Validasi daftar aset cocok dengan loan]
    A4 --> A5[Lock loan dan aset]
    A5 --> D1{Jendela pengambilan masih terbuka?}
    D1 -- Tidak --> X1[Kembalikan error jendela lewat] --> E([End])
    D1 -- Ya --> D2{Ada kondisi poor?}
    D2 -- Ya --> X2[Tahan checkout untuk inspeksi] --> E
    D2 -- Tidak --> D3{Ada kondisi unserviceable?}
    D3 -- Ya --> X3[Batalkan checkout, aset ke perbaikan] --> E
    D3 -- Tidak --> A6[Buat AssetConditionRecord per aset]
    A6 --> A7[Set loan status checked_out]
    A7 --> A8[Update status reservasi]
    A8 --> A9[Catat audit loan.checked_out]
    A9 --> A10[Kirim notifikasi ke peminjam]
    A10 --> E
```

## 7.5 Return (Check-in) Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Operator buka layar check-in]
    A1 --> A2[Catat kondisi setiap aset]
    A2 --> A3[Kirim POST /api/loans/id/return]
    A3 --> A4[Validasi daftar aset cocok dengan loan]
    A4 --> A5[Lock loan dan aset]
    A5 --> A6[Set returned_at, returned_by, is_late]
    A6 --> A7[Ubah aset ke awaiting_inspection]
    A7 --> A8[Hapus reservasi]
    A8 --> A9[Catat audit loan.returned]
    A9 --> A10[Kirim notifikasi loan.returned dan loan.return_confirmed]
    A10 --> E([End])
```

## 7.6 Issue Reporting Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Anggota pilih aset dan isi detail masalah]
    A1 --> A2[Pilih tipe dan severity]
    A2 --> A3{Severity critical?}
    A3 -- Ya --> A4[Wajib foto minimal 1]
    A3 -- Tidak --> A5[Lanjut tanpa foto wajib]
    A4 --> A6[Kirim POST /api/issues]
    A5 --> A6
    A6 --> A7[Lock aset]
    A7 --> A8[Buat Issue status open]
    A8 --> A9[Simpan foto]
    A9 --> A10[Terapkan severity ke lifecycle aset]
    A10 --> A11[Catat audit issue.created]
    A11 --> D1{Severity high / critical?}
    D1 -- Ya --> A12[Kirim notifikasi issue.reported ke manajemen]
    D1 -- Tidak --> A13[Tidak ada notifikasi manajemen]
    A12 --> E([End])
    A13 --> E
```

## 7.7 Maintenance Ticket Verification Activity Diagram

```mermaid
flowchart TD
    S([Start]) --> A1[Operator buka tiket awaiting_verification]
    A1 --> A2[Kirim POST /api/maintenance-tickets/id/verify]
    A2 --> D1{Verifikator = assignee?}
    D1 -- Ya --> X1[Kembalikan error teknisi tidak boleh verifikasi sendiri] --> E([End])
    D1 -- Tidak --> A3[Buat AssetConditionRecord sumber maintenance]
    A3 --> D2{Kondisi blocking poor / unserviceable?}
    D2 -- Ya --> A4[Tiket kembali ke in_progress]
    A4 --> A5[Aset ke under_maintenance]
    A5 --> A6[Catat maintenance.verification_failed]
    A6 --> E
    D2 -- Tidak --> A7[Tiket status resolved]
    A7 --> A8[Aset kembali ke active]
    A8 --> A9[Tutup issue terhubung otomatis]
    A9 --> A10[Catat maintenance.verified]
    A10 --> E
```

---

# Chapter 8. Sequence Diagram

## 8.1 Login Process Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor U as Pengguna
    participant F as Frontend (Vue SPA)
    participant A as API (Laravel)
    participant C as AuthController
    participant DB as PostgreSQL
    participant N as Notification

    U->>F: Masukkan email + kata sandi
    F->>F: Cek rate limit klien
    alt Rate limit tercapai
        F-->>U: Error 429
    else
        F->>A: POST /api/login
        A->>C: LoginRequest validasi
        C->>DB: Cek user + hash password
        alt Kredensial salah
            C-->>A: 422 + audit login_failed
            A-->>F: Error 422
            F-->>U: Pesan generik
        else Akun pending/inaktif
            C-->>A: 403
            A-->>F: Error 403
            F-->>U: Pesan status akun
        else Berhasil
            C->>DB: Regenerate session, update last_login_at
            C-->>A: Data user, organisasi, role
            A-->>F: JSON respons
            F-->>U: Arahkan ke /app
        end
    end
```

## 8.2 Asset Creation Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor O as Operator/Admin
    participant F as Frontend
    participant A as API
    participant C as AssetController
    participant S as StoreAssetRequest
    participant DB as PostgreSQL

    O->>F: Isi formulir aset (kode, nama, kategori, lokasi, dll.)
    F->>A: POST /api/assets (FormData + foto)
    A->>C: AssetController@store
    C->>S: Validasi StoreAssetRequest
    S->>C: Data divalidasi
    C->>DB: INSERT assets (organization_id dari konteks)
    C->>DB: Simpan attachments (foto hingga 10)
    C-->>A: AssetResource
    A-->>F: JSON respons
    F-->>O: Aset ditampilkan di katalog
```

## 8.3 Loan Request Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor B as Peminjam
    participant F as Frontend
    participant A as API
    participant C as LoanController
    participant S as LoanService
    participant AS as AvailabilityService
    participant DB as PostgreSQL
    participant N as NotificationDispatcher

    B->>F: Pilih aset + periode (starts_at, ends_at)
    F->>A: GET /api/assets/{id}/availability
    A->>AS: evaluate(assetIds, start, end, borrower)
    AS->>DB: Cek lifecycle + reservations + policy
    DB-->>AS: Hasil ketersediaan
    AS-->>A: requestable, alasan, assets
    A-->>F: Ketersediaan per aset
    F-->>B: Tampilkan apakah dapat diminta

    B->>F: Ajukan pinjam (1-20 aset)
    F->>A: POST /api/loans
    A->>C: LoanController@store
    C->>S: create(borrower, attributes, assetIds, audit)
    S->>AS: evaluate() dalam transaksi
    alt Tidak requestable
        S-->>C: ValidationException
        C-->>A: Error validasi
        A-->>F: Error
        F-->>B: Tampilkan alasan
    else Requestable
        S->>DB: INSERT loans (status=requested)
        S->>DB: INSERT loan_items per aset
        S->>DB: INSERT audit_events (loan.requested)
        S-->>C: Loan objek
        C-->>A: LoanResource
        A-->>F: JSON respons
        F-->>B: Konfirmasi permintaan
    end
    S->>N: loanRequested(loan, borrower) (setelah commit)
```

## 8.4 Loan Approval Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor Op as Operator
    participant F as Frontend
    participant A as API
    participant C as LoanController
    participant S as LoanService
    participant AS as AvailabilityService
    participant DB as PostgreSQL
    participant N as NotificationDispatcher

    Op->>F: Pilih loan status requested
    F->>A: POST /api/loans/{id}/approve
    A->>C: LoanController@approve
    C->>S: approve(loan, actor, audit)
    S->>DB: Lock loan (lockForUpdate)
    S->>DB: Release expired reservations
    S->>DB: Lock assets (lockForUpdate)
    S->>AS: evaluate(assetIds, start, end, null)
    AS->>DB: Cek reservation overlap
    DB-->>AS: Hasil ketersediaan
    AS-->>S: available per asset
    alt Konflik reservasi
        S-->>C: ValidationException (23P01)
        C-->>A: Error "sudah dipesan"
        A-->>F: Error
        F-->>Op: Tampilkan konflik
    else Tidak ada konflik
        S->>DB: UPDATE loans (status=approved, approved_by, approved_at, due_at)
        S->>DB: INSERT loan_reservations per aset
        S->>DB: INSERT audit_events (loan.approved)
        S-->>C: Loan disetujui
        C-->>A: LoanResource
        A-->>F: JSON respons
        F-->>Op: Konfirmasi persetujuan
    end
    S->>N: loanApproved(loan) (setelah commit)
```

## 8.5 Checkout Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor Op as Operator
    participant F as Frontend
    participant A as API
    participant C as LoanController
    participant OS as OperationsService
    participant AS as AttachmentStore
    participant DB as PostgreSQL
    participant N as NotificationDispatcher

    Op->>F: Catat kondisi setiap aset (checkout)
    F->>A: POST /api/loans/{id}/checkout
    A->>C: LoanController@checkout
    C->>OS: checkout(loan, actor, items, audit)
    OS->>DB: Lock loan + assets
    OS->>DB: Cek jendela pengambilan
    alt Jendela lewat
        OS-->>C: Error "Jendela pengambilan sudah lewat"
        C-->>A: Error 422
        A-->>F: Error
        F-->>Op: Tampilkan error
    else Jendela terbuka
        alt Ada kondisi poor
            OS-->>C: Error "checkout ditahan untuk inspeksi"
            C-->>A: Error 422
            A-->>F: Error
            F-->>Op: Tampilkan peringatan inspeksi
        else Ada kondisi unserviceable
            OS->>DB: Aset ke under_maintenance
            OS->>DB: Batalkan checkout
            OS-->>C: Error "checkout dibatalkan"
            C-->>A: Error 422
            A-->>F: Error
            F-->>Op: Tampilkan pembatalan
        else Semua baik
            OS->>DB: INSERT asset_condition_records per aset
            OS->>AS: Simpan foto
            OS->>DB: UPDATE loans (status=checked_out)
            OS->>DB: UPDATE loan_reservations (status=checked_out)
            OS->>DB: INSERT audit_events (loan.checked_out)
            OS-->>C: Loan checked_out
            C-->>A: LoanResource
            A-->>F: JSON respons
            F-->>Op: Konfirmasi serah terima
        end
    end
    OS->>N: loanCheckedOut(loan) (setelah commit)
```

## 8.6 Return (Check-in) Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor Op as Operator
    participant F as Frontend
    participant A as API
    participant C as LoanController
    participant OS as OperationsService
    participant AS as AttachmentStore
    participant DB as PostgreSQL
    participant N as NotificationDispatcher

    Op->>F: Catat kondisi setiap aset (check-in)
    F->>A: POST /api/loans/{id}/return
    A->>C: LoanController@checkin
    C->>OS: checkin(loan, actor, items, audit)
    OS->>DB: Lock loan + assets
    OS->>DB: UPDATE assets (lifecycle=awaiting_inspection)
    OS->>DB: INSERT asset_condition_records per aset
    OS->>AS: Simpan foto
    OS->>DB: UPDATE loans (status=returned, returned_at, returned_by, is_late)
    OS->>DB: DELETE loan_reservations
    OS->>DB: INSERT audit_events (loan.returned)
    OS-->>C: Loan returned
    C-->>A: LoanResource
    A-->>F: JSON respons
    F-->>Op: Konfirmasi pengembalian
    OS->>N: loanReturned(loan, actor)
    OS->>N: loanReturnConfirmed(loan, actor)
```

## 8.7 Issue Reporting Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor M as Anggota
    participant F as Frontend
    participant A as API
    participant C as IssueController
    participant IS as IssueService
    participant AS as AttachmentStore
    participant DB as PostgreSQL
    participant N as NotificationDispatcher

    M->>F: Isi detail masalah (tipe, severity, deskripsi, foto)
    F->>A: POST /api/issues
    A->>C: IssueController@store
    C->>IS: create(reporter, asset, data, audit)
    IS->>DB: Lock asset
    alt Aset retired
        IS-->>C: Error "Aset tidak dipakai lagi"
        C-->>A: Error 422
        A-->>F: Error
        F-->>M: Tampilkan error
    else Aset aktif
        IS->>DB: INSERT issues (status=open)
        IS->>AS: Simpan foto (wajib jika critical)
        IS->>DB: Terapkan severity ke lifecycle aset
        IS->>DB: INSERT audit_events (issue.created)
        IS-->>C: Issue objek
        C-->>A: IssueResource
        A-->>F: JSON respons
        F-->>M: Konfirmasi pelaporan
    end
    alt Severity high/critical
        IS->>N: issueReported(issue, reporter)
    end
```

## 8.8 Maintenance Verification Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor V as Verifikator (bukan assignee)
    participant F as Frontend
    participant A as API
    participant C as MaintenanceTicketController
    participant MS as MaintenanceService
    participant IS as IssueService
    participant DB as PostgreSQL
    participant AS as AttachmentStore

    V->>F: Buka tiket status awaiting_verification
    F->>A: POST /api/maintenance-tickets/{id}/verify (kondisi, foto)
    A->>C: MaintenanceTicketController@verify
    C->>MS: verify(ticket, actor, result, audit)
    MS->>DB: Lock ticket
    alt V = assignee
        MS-->>C: Error "Teknisi tidak boleh verifikasi sendiri"
        C-->>A: Error 422
        A-->>F: Error
        F-->>V: Tampilkan error
    else V != assignee
        MS->>DB: INSERT asset_condition_record (sumber=maintenance)
        MS->>AS: Simpan foto
        alt Kondisi blocking (poor/unserviceable)
            MS->>DB: UPDATE ticket (status=in_progress)
            MS->>DB: UPDATE asset (lifecycle=under_maintenance)
            MS->>DB: INSERT audit (maintenance.verification_failed)
        else Kondisi baik
            MS->>DB: UPDATE ticket (status=resolved, completed_at)
            MS->>DB: UPDATE asset (lifecycle=active)
            MS->>DB: INSERT audit (maintenance.verified)
            MS->>IS: closeForResolvedTicket(issue, audit)
        end
        MS-->>C: Tiket diperbarui
        C-->>A: MaintenanceTicketResource
        A-->>F: JSON respons
        F-->>V: Konfirmasi verifikasi
    end
```

---

# Chapter 9. Database Design

## 9.1 Database Overview

Lendora menggunakan PostgreSQL 18 sebagai basis data utama (environment pengembangan terverifikasi: PostgreSQL 18.3). Basis data dirancang dengan isolasi multi-tenant di level tabel, di mana setiap tabel domain membawa `organization_id` dan dilindungi oleh global scope Eloquent (`BelongsToOrganization` trait). Jika tidak ada konteks tenant yang diikat, query fail-closed dengan `whereRaw('1 = 0')`.

Basis data menggunakan fitur-fitur PostgreSQL spesifik:
- `btree_gist` extension untuk exclusion constraint pada reservasi pinjaman.
- Generated `tsvector` column dengan indeks GIN untuk pencarian teks lengkap.
- `timestamptz` untuk stempel waktu dengan zona waktu.
- `jsonb` untuk pengaturan organisasi dan konteks audit.
- Partial unique indexes untuk serial number dan nama kategori.
- CHECK constraints pada setiap kosakata status.
- Database triggers untuk tabel append-only (asset_condition_records, maintenance_logs, audit_events).

## 9.2 Database Technology

| Aspek | Nilai |
|-------|-------|
| Engine | PostgreSQL 18.3 (environment pengembangan) |
| Driver | `pgsql` dengan `search_path = public` dan `sslmode` dari `DB_SSLMODE` |
| Extension yang diperlukan | `btree_gist` (untuk exclusion constraint) |
| Basis data development | `lendora_v2` |
| Basis data testing | `lendora_v2_test` |
| Fitur PostgreSQL yang digunakan | `jsonb`, `timestamptz`, generated `tsvector` + GIN index, partial unique indexes, `EXCLUDE USING gist` ranges, plpgsql triggers, CHECK constraints |

SQLite dan MySQL **tidak didukung** oleh migrasi saat ini karena ketergantungan pada fitur PostgreSQL spesifik.

## 9.3 Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    Organization ||--o{ Membership : "memiliki"
    Organization ||--o{ OrganizationPolicy : "satu kebijakan"
    Organization ||--o{ Asset : "memiliki"
    Organization ||--o{ Category : "memiliki"
    Organization ||--o{ Location : "memiliki"
    Organization ||--o{ Loan : "memiliki"
    Organization ||--o{ Issue : "memiliki"
    Organization ||--o{ MaintenanceTicket : "memiliki"
    Organization ||--o{ AuditEvent : "mencatat"
    Organization ||--o{ Attachment : "miliki"

    User ||--o{ Membership : "punya"
    User ||--o{ Loan : "meminjam (borrower)"
    User ||--o{ Issue : "melaporkan (reporter)"
    User ||--o{ AssetConditionRecord : "memeriksa (inspector)"
    User ||--o{ MaintenanceLog : "melakukan (actor)"

    Membership }o--|| Organization : "tergabung dalam"
    Membership }o--|| User : "milik pengguna"

    Asset ||--o{ LoanItem : "terdapat dalam"
    Asset ||--o{ AssetConditionRecord : "memiliki riwayat"
    Asset ||--o{ Issue : "memiliki masalah"
    Asset ||--o{ MaintenanceTicket : "memiliki tiket"
    Asset ||--o{ Attachment : "memiliki foto"
    Asset }o--|| Category : "tergolong dalam"
    Asset }o--|| Location : "disimpan di"

    Loan ||--o{ LoanItem : "memuat"
    Loan ||--o{ LoanReservation : "membuat reservasi"
    Loan ||--o{ AssetConditionRecord : "mencatat kondisi"
    Loan ||--o{ Issue : "terkait masalah"
    Loan }o--|| User : "peminjam (borrower)"
    Loan }o--|| User : "disetujui oleh (approver)"
    Loan }o--|| User : "diserahkan oleh (checkout)"
    Loan }o--|| User : "dikembalikan oleh (return)"

    LoanItem }o--|| Asset : "merujuk aset"
    LoanItem }o--|| Loan : "milik pinjaman"

    LoanReservation }o--|| Loan : "milik pinjaman"
    LoanReservation }o--|| Asset : "reservasi aset"

    Issue }o--|| Asset : "terkait aset"
    Issue }o--|| Loan : "terkait pinjaman (opsional)"
    Issue }o--|| User : "dilaporkan oleh"
    Issue }o--|| User : "ditangani oleh (assignee)"
    Issue }o--|| User : "diselesaikan oleh (resolver)"
    Issue ||--o{ MaintenanceTicket : "dapat menghasilkan"
    Issue ||--o{ Attachment : "memiliki foto"

    MaintenanceTicket ||--o{ MaintenanceLog : "mencatat log"
    MaintenanceTicket }o--|| Asset : "perbaikan aset"
    MaintenanceTicket }o--|| Issue : "terkait issue (opsional)"
    MaintenanceTicket }o--|| User : "ditugaskan kepada (assignee)"

    MaintenanceLog }o--|| MaintenanceTicket : "milik tiket"
    MaintenanceLog }o--|| User : "dilakukan oleh (actor)"

    AssetConditionRecord }o--|| Asset : "kondisi aset"
    AssetConditionRecord }o--|| Loan : "terkait pinjaman (opsional)"
    AssetConditionRecord }o--|| MaintenanceTicket : "terkait tiket (opsional)"
    AssetConditionRecord }o--|| User : " diperiksa oleh (inspector)"
    AssetConditionRecord ||--o{ Attachment : "memiliki foto"

    Attachment }o--|| User : "diunggah oleh"
    Attachment ||--o{ Asset : "polimorfik (attachable)"
    Attachment ||--o{ Issue : "polimorfik (attachable)"
    Attachment ||--o{ AssetConditionRecord : "polimorfik (attachable)"

    AuditEvent }o--|| Organization : "terkait organisasi"
    AuditEvent }o--|| User : "dilakukan oleh (actor)"
```

## 9.4 Physical Database Diagram

Diagram fisik berikut menunjukkan tabel domain utama, tipe kolom kunci, primary key, dan foreign key fisik. Delapan tabel framework Laravel (`migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `notifications`) tetap ada di basis data tetapi tidak digambar agar diagram terbaca.

```mermaid
erDiagram
    organizations ||--o{ memberships : has
    users ||--o{ memberships : has
    organizations ||--|| organization_policies : configures
    organizations ||--o{ categories : owns
    organizations ||--o{ locations : owns
    organizations ||--o{ assets : owns
    organizations ||--o{ loans : owns
    organizations ||--o{ issues : owns
    organizations ||--o{ maintenance_tickets : owns
    organizations ||--o{ audit_events : records

    categories ||--o{ assets : classifies
    locations ||--o{ locations : parent
    locations ||--o{ assets : stores

    users ||--o{ loans : borrows
    loans ||--o{ loan_items : contains
    assets ||--o{ loan_items : reserved_in
    loans ||--o{ loan_reservations : blocks
    assets ||--o{ loan_reservations : blocked_by

    assets ||--o{ asset_condition_records : inspected
    loans ||--o{ asset_condition_records : context
    users ||--o{ asset_condition_records : inspects

    assets ||--o{ issues : reported_for
    loans ||--o{ issues : related_to
    issues ||--o{ maintenance_tickets : escalates
    assets ||--o{ maintenance_tickets : serviced
    maintenance_tickets ||--o{ maintenance_logs : logs

    assets ||--o{ attachments : has
    issues ||--o{ attachments : has
    asset_condition_records ||--o{ attachments : has

    organizations {
        bigint id PK
        varchar name
        varchar slug UK
        varchar status
        varchar timezone
        varchar currency
        jsonb settings
    }
    memberships {
        bigint id PK
        bigint organization_id FK
        bigint user_id FK
        varchar role
        varchar status
        timestamptz joined_at
    }
    organization_policies {
        bigint organization_id PK,FK
        smallint max_loan_duration_days
        smallint max_active_loans
        boolean require_approval
    }
    assets {
        bigint id PK
        bigint organization_id FK
        varchar code
        varchar name
        bigint category_id FK
        bigint location_id FK
        varchar lifecycle_status
        varchar condition
        tsvector search_vector
    }
    loans {
        bigint id PK
        bigint organization_id FK
        bigint borrower_id FK
        varchar status
        timestamptz starts_at
        timestamptz ends_at
        timestamptz due_at
        boolean is_late
    }
    loan_reservations {
        bigint id PK
        bigint loan_id FK
        bigint asset_id FK
        varchar status
        timestamptz starts_at
        timestamptz ends_at
    }
    maintenance_tickets {
        bigint id PK
        bigint asset_id FK
        bigint issue_id FK
        varchar status
        varchar priority
        numeric estimated_cost
        numeric actual_cost
    }
    audit_events {
        bigint id PK
        bigint organization_id FK
        bigint actor_id FK
        varchar action
        varchar subject_type
        bigint subject_id
        jsonb before
        jsonb after
    }
```

**Ringkasan tabel fisik:**

| Kelompok | Tabel | Catatan |
|----------|-------|---------|
| Domain tenant | `organizations`, `memberships`, `organization_policies` | Akar tenant, role, dan kebijakan pinjam |
| Domain katalog | `categories`, `locations`, `assets`, `attachments` | Katalog aset, hierarki lokasi, lampiran polimorfik |
| Domain pinjam | `loans`, `loan_items`, `loan_reservations`, `asset_condition_records` | Status pinjam, reservasi EXCLUDE gist, kondisi append-only |
| Domain masalah/perbaikan | `issues`, `maintenance_tickets`, `maintenance_logs` | Issue, tiket, log append-only |
| Domain audit/notifikasi | `audit_events`, `notifications` | Jejak mutasi dan notifikasi database |
| Framework Laravel | `migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` | Tabel bawaan framework/driver database |

## 9.5 Table Specifications

Spesifikasi berikut diambil dari `information_schema` dan `pg_constraint` basis data PostgreSQL 18.3 yang menjalankan seluruh migration repositori. Tipe waktu bisnis memakai `timestamptz`; kolom `created_at`/`updated_at` bawaan Eloquent memakai `timestamp` tanpa zona waktu.

### 9.5.1 organizations

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID organisasi |
| name | varchar(255) | Not null | Nama organisasi |
| slug | varchar(255) | Unique, Not null | Slug organisasi (unique) |
| status | varchar(20) | Check: active/inactive, Not null | Status organisasi |
| timezone | varchar(64) | Not null | Zona waktu |
| currency | varchar(3) | Not null | Mata uang |
| settings | jsonb | Nullable | Pengaturan organisasi |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diupdate |

### 9.5.2 users

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID pengguna |
| name | varchar(255) | Not null | Nama lengkap |
| email | varchar(255) | Unique, Not null | Email login |
| email_verified_at | timestamp | Nullable | Verifikasi email |
| password | varchar(255) | Not null | Hash bcrypt |
| remember_token | varchar(100) | Nullable |  |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| status | varchar(20) | Check: pending/active/inactive, Not null | Status akun |
| phone | varchar(32) | Nullable | Nomor telepon |
| avatar_path | varchar(255) | Nullable | Path avatar |
| last_login_at | timestamp | Nullable | Login terakhir |
| deleted_at | timestamp | Nullable | Soft delete |
| student_id | varchar(24) | Nullable | NIS/NIM |
| city | varchar(80) | Nullable | Kota |
| education_status | varchar(16) | Check: siswa_smp/siswa_smk/siswa_sma/mahasiswa/umum, Nullable | Status pendidikan |
| address | text | Nullable | Alamat |
| birth_place | varchar(80) | Nullable | Tempat lahir |
| birth_date | date | Nullable | Tanggal lahir |
| emergency_contact_name | varchar(100) | Nullable | Kontak darurat nama |
| emergency_contact_phone | varchar(32) | Nullable | Kontak darurat telepon |

### 9.5.3 memberships

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID membership |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| user_id | bigint | FK → users.id, CASCADE, Not null | ID pengguna |
| role | varchar(20) | Check: borrower/operator/admin, Not null | Role keanggotaan |
| status | varchar(20) | Check: active/inactive/invited, Not null | Status keanggotaan |
| joined_at | timestamp | Nullable | Waktu bergabung |
| invited_by | bigint | FK → users.id, SET NULL, Nullable | Siapa yang mengundang |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| _Unique_ | — | (organization_id, user_id) | Constraint unik gabungan |

### 9.5.4 organization_policies

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| organization_id | bigint | PK, FK → organizations.id, CASCADE, Not null | PK organisasi (one-to-one) |
| max_loan_duration_days | smallint | Not null | Durasi maksimum peminjaman (hari) |
| min_loan_duration_hours | smallint | Not null | Durasi minimum peminjaman (jam) |
| max_advance_days | smallint | Not null | Batas hari ke depan untuk reservasi |
| min_notice_hours | smallint | Not null | Minimal pemberitahuan sebelum mulai |
| pickup_window_hours | smallint | Not null | Jendela pengambilan setelah approval |
| max_active_loans | smallint | Not null | Maksimum pinjaman aktif per peminjam |
| require_approval | boolean | Not null | Apakah pinjaman butuh approval |
| require_pre_checkout_inspection | boolean | Not null | Inspeksi wajib sebelum checkout |
| require_post_return_inspection | boolean | Not null | Inspeksi wajib setelah return |
| allow_renewal | boolean | Not null | Apakah perpanjangan diizinkan |
| allow_borrower_cancel | boolean | Not null | Apakah peminjam boleh membatalkan |
| maintenance_notice_days | smallint | Not null | Batas hari notifikasi maintenance |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |

### 9.5.5 categories

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID kategori |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| name | varchar(255) | Not null | Nama kategori |
| description | text | Nullable | Deskripsi |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| deleted_at | timestamp | Nullable | Soft delete |

### 9.5.6 locations

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID lokasi |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| parent_id | bigint | FK → locations.id, Nullable | Lokasi induk |
| name | varchar(255) | Not null | Nama lokasi |
| level | smallint | Not null | Tingkat hierarki |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| deleted_at | timestamp | Nullable | Soft delete |

### 9.5.7 assets

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID aset |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| code | varchar(100) | Not null | Kode aset |
| name | varchar(255) | Not null | Nama aset |
| description | text | Nullable | Deskripsi |
| category_id | bigint | FK → categories.id, RESTRICT, Not null | ID kategori |
| location_id | bigint | FK → locations.id, SET NULL, Nullable | ID lokasi |
| lifecycle_status | varchar(30) | Check: active/awaiting_inspection/under_maintenance/retired, Not null | Status siklus hidup |
| condition | varchar(30) | Check: excellent/good/fair/poor/unserviceable, Not null | Kondisi fisik |
| serial_number | varchar(255) | Nullable | Nomor seri |
| purchase_date | date | Nullable | Tanggal pembelian |
| purchase_price | numeric | Nullable | Harga pembelian |
| warranty_until | date | Nullable | Garansi sampai |
| notes | text | Nullable | Catatan |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| deleted_at | timestamp | Nullable | Soft delete |
| search_vector | tsvector | Nullable | Full-text search (name + description) |
| _Unique_ | — | (organization_id, code) | Constraint unik gabungan |

### 9.5.8 attachments

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID lampiran |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| attachable_type | varchar(255) | Not null | Tipe objek (polimorfik) |
| attachable_id | bigint | Not null | ID objek |
| type | varchar(50) | Not null | Tipe lampiran |
| path | varchar(255) | Not null | Path penyimpanan |
| mime_type | varchar(100) | Not null | MIME type |
| size | bigint | Not null | Ukuran berkas |
| uploaded_by | bigint | FK → users.id, SET NULL, Nullable | Diunggah oleh |
| created_at | timestamp | Not null | Waktu dibuat |

### 9.5.9 asset_condition_records

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID record |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| asset_id | bigint | FK → assets.id, RESTRICT, Not null | ID aset |
| condition | varchar(20) | Check: excellent/good/fair/poor/unserviceable, Check: poor/unserviceable, Not null | Kondisi |
| source | varchar(20) | Check: checkout/checkin/standalone/maintenance, Not null | Sumber record |
| notes | text | Nullable | Catatan |
| checklist_result | jsonb | Nullable | Hasil checklist |
| inspected_by | bigint | FK → users.id, SET NULL, Nullable | Pemeriksa |
| inspected_at | timestamptz | Not null | Waktu pemeriksaan |
| loan_id | bigint | FK → loans.id, SET NULL, Nullable | Pinjaman terkait |
| created_at | timestamp | Not null | Waktu dibuat |
| ticket_id | bigint | FK → maintenance_tickets.id, SET NULL, Nullable | Tiket terkait |

### 9.5.10 loans

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID pinjaman |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| borrower_id | bigint | FK → users.id, RESTRICT, Not null | ID peminjam |
| status | varchar(30) | Check: requested/approved/rejected/cancelled/expired/checked_out/returned, Not null | Status pinjaman |
| starts_at | timestamptz | Not null | Waktu mulai |
| ends_at | timestamptz | Not null | Waktu selesai |
| due_at | timestamptz | Nullable | Tenggat pengembalian |
| purpose | text | Nullable | Tujuan peminjaman |
| approved_by | bigint | FK → users.id, SET NULL, Nullable | Disetujui oleh |
| approved_at | timestamptz | Nullable | Waktu persetujuan |
| rejection_reason | text | Nullable | Alasan penolakan |
| cancellation_reason | text | Nullable | Alasan pembatalan |
| checked_out_at | timestamptz | Nullable | Waktu serah terima |
| checked_out_by | bigint | FK → users.id, SET NULL, Nullable | Diserahkan oleh |
| returned_at | timestamptz | Nullable | Waktu pengembalian |
| returned_by | bigint | FK → users.id, SET NULL, Nullable | Dikembalikan oleh |
| is_late | boolean | Not null | Terlambat |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |

### 9.5.11 loan_items

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID item |
| loan_id | bigint | FK → loans.id, CASCADE, Not null | ID pinjaman |
| asset_id | bigint | FK → assets.id, RESTRICT, Not null | ID aset |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| _Unique_ | — | (loan_id, asset_id) | Constraint unik gabungan |

### 9.5.12 loan_reservations

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID reservasi |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| loan_id | bigint | FK → loans.id, CASCADE, Not null | ID pinjaman |
| asset_id | bigint | FK → assets.id, RESTRICT, Not null | ID aset |
| status | varchar(30) | Check: approved/checked_out, Not null | Status reservasi |
| starts_at | timestamptz | Not null | Waktu mulai |
| ends_at | timestamptz | Not null | Waktu selesai |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |
| _Unique_ | — | (loan_id, asset_id) | Constraint unik gabungan |
| _Exclusion_ | — | EXCLUDE USING gist (asset_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (((status)::text = ANY ((ARRAY['approved'::character varying, 'checked_out'::character varying])::text[]))) | Mencegah overlap reservasi |

### 9.5.13 issues

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID issue |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| asset_id | bigint | FK → assets.id, RESTRICT, Not null | ID aset |
| loan_id | bigint | FK → loans.id, SET NULL, Nullable | Pinjaman terkait |
| type | varchar(30) | Check: damage/loss/other, Not null | Tipe masalah |
| severity | varchar(20) | Check: low/medium/high/critical, Not null | Tingkat keparahan |
| status | varchar(20) | Check: open/reviewing/resolved/dismissed, Not null | Status |
| description | text | Not null | Deskripsi masalah |
| reported_by | bigint | FK → users.id, SET NULL, Nullable | Pelapor |
| assigned_to | bigint | FK → users.id, SET NULL, Nullable | Ditangani oleh |
| resolution | text | Nullable | Catatan resolusi |
| resolved_by | bigint | FK → users.id, SET NULL, Nullable | Diselesaikan oleh |
| resolved_at | timestamptz | Nullable | Waktu selesai |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |

### 9.5.14 maintenance_tickets

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID tiket |
| organization_id | bigint | FK → organizations.id, CASCADE, Not null | ID organisasi |
| asset_id | bigint | FK → assets.id, RESTRICT, Not null | ID aset |
| issue_id | bigint | FK → issues.id, SET NULL, Nullable | Issue terkait |
| status | varchar(30) | Check: open/assigned/in_progress/awaiting_parts/awaiting_verification/resolved/cancelled, Not null | Status |
| priority | varchar(20) | Check: low/medium/high/critical, Not null | Prioritas |
| scheduled_start | timestamptz | Nullable | Jadwal mulai |
| scheduled_end | timestamptz | Nullable | Jadwal selesai |
| assigned_to | bigint | FK → users.id, SET NULL, Nullable | Teknisi ditugaskan |
| description | text | Not null | Deskripsi perbaikan |
| estimated_cost | numeric | Nullable | Biaya estimasi |
| actual_cost | numeric | Nullable | Biaya aktual |
| completed_at | timestamptz | Nullable | Waktu selesai |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |

### 9.5.15 maintenance_logs

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID log |
| ticket_id | bigint | FK → maintenance_tickets.id, CASCADE, Not null | ID tiket |
| actor_id | bigint | FK → users.id, SET NULL, Nullable | Aktor |
| action | varchar(100) | Not null | Aksi |
| note | text | Nullable | Catatan |
| cost | numeric | Nullable | Biaya |
| created_at | timestamp | Not null | Waktu dibuat |

### 9.5.16 audit_events

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | ID event |
| organization_id | bigint | FK → organizations.id, SET NULL, Nullable | ID organisasi |
| actor_id | bigint | FK → users.id, SET NULL, Nullable | Aktor |
| action | varchar(100) | Not null | Aksi (loan.requested, dll.) |
| subject_type | varchar(255) | Nullable | Tipe subjek (polimorfik) |
| subject_id | bigint | Nullable | ID subjek |
| before | jsonb | Nullable | State sebelum |
| after | jsonb | Nullable | State sesudah |
| context | jsonb | Nullable | Konteks tambahan |
| ip_address | varchar(45) | Nullable | IP address |
| user_agent | text | Nullable | User agent |
| request_id | varchar(64) | Nullable | ID korelasi request |
| created_at | timestamp | Not null | Waktu dibuat |

### 9.5.17 notifications

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | uuid | PK, Not null | UUID notifikasi |
| type | varchar(255) | Not null | Kelas notifikasi |
| notifiable_type | varchar(255) | Not null | Tipe pemilik notifikasi (polimorfik) |
| notifiable_id | bigint | Not null | ID pemilik notifikasi |
| data | text | Not null | Payload JSON notifikasi |
| read_at | timestamp | Nullable | Waktu dibaca |
| created_at | timestamp | Nullable | Waktu dibuat |
| updated_at | timestamp | Nullable | Waktu diubah |

### 9.5.18 migrations

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | integer | PK, Not null | Primary key |
| migration | varchar(255) | Not null |  |
| batch | integer | Not null |  |

### 9.5.19 sessions

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | varchar(255) | PK, Not null | Primary key |
| user_id | bigint | Nullable |  |
| ip_address | varchar(45) | Nullable |  |
| user_agent | text | Nullable |  |
| payload | text | Not null |  |
| last_activity | integer | Not null |  |

### 9.5.20 cache

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| key | varchar(255) | PK, Not null |  |
| value | text | Not null |  |
| expiration | bigint | Not null |  |

### 9.5.21 cache_locks

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| key | varchar(255) | PK, Not null |  |
| owner | varchar(255) | Not null |  |
| expiration | bigint | Not null |  |

### 9.5.22 jobs

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | Primary key |
| queue | varchar(255) | Not null |  |
| payload | text | Not null |  |
| attempts | smallint | Not null |  |
| reserved_at | integer | Nullable |  |
| available_at | integer | Not null |  |
| created_at | integer | Not null | Waktu dibuat |

### 9.5.23 job_batches

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | varchar(255) | PK, Not null | Primary key |
| name | varchar(255) | Not null |  |
| total_jobs | integer | Not null |  |
| pending_jobs | integer | Not null |  |
| failed_jobs | integer | Not null |  |
| failed_job_ids | text | Not null |  |
| options | text | Nullable |  |
| cancelled_at | integer | Nullable |  |
| created_at | integer | Not null | Waktu dibuat |
| finished_at | integer | Nullable |  |

### 9.5.24 failed_jobs

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| id | bigint | PK, Not null | Primary key |
| uuid | varchar(255) | Unique, Not null |  |
| connection | varchar(255) | Not null |  |
| queue | varchar(255) | Not null |  |
| payload | text | Not null |  |
| exception | text | Not null |  |
| failed_at | timestamp | Not null |  |

### 9.5.25 password_reset_tokens

| Column | Data Type | Constraint | Description |
|--------|-----------|------------|-------------|
| email | varchar(255) | PK, Not null |  |
| token | varchar(255) | Not null |  |
| created_at | timestamp | Nullable | Waktu dibuat |

### 9.5.26 Index Ringkas

Indeks non-primary-key yang terpasang di basis data:

| Tabel | Index | Definisi |
|-------|-------|----------|
| organizations | organizations_slug_unique | `CREATE UNIQUE INDEX organizations_slug_unique ON public.organizations USING btree (slug)` |
| users | users_email_unique | `CREATE UNIQUE INDEX users_email_unique ON public.users USING btree (email)` |
| memberships | memberships_organization_id_role_index | `CREATE INDEX memberships_organization_id_role_index ON public.memberships USING btree (organization_id, role)` |
| memberships | memberships_organization_id_user_id_unique | `CREATE UNIQUE INDEX memberships_organization_id_user_id_unique ON public.memberships USING btree (organization_id, user_id)` |
| categories | categories_organization_id_name_index | `CREATE INDEX categories_organization_id_name_index ON public.categories USING btree (organization_id, name)` |
| categories | categories_organization_id_name_unique | `CREATE UNIQUE INDEX categories_organization_id_name_unique ON public.categories USING btree (organization_id, name) WHERE (deleted_at IS NULL)` |
| locations | locations_organization_id_parent_id_index | `CREATE INDEX locations_organization_id_parent_id_index ON public.locations USING btree (organization_id, parent_id)` |
| locations | locations_organization_id_parent_id_name_unique | `CREATE UNIQUE INDEX locations_organization_id_parent_id_name_unique ON public.locations USING btree (organization_id, COALESCE(parent_id, (0)::bigint), name) WHERE (deleted_at IS NULL)` |
| assets | assets_lifecycle_status_condition_index | `CREATE INDEX assets_lifecycle_status_condition_index ON public.assets USING btree (lifecycle_status, condition)` |
| assets | assets_organization_id_category_id_index | `CREATE INDEX assets_organization_id_category_id_index ON public.assets USING btree (organization_id, category_id)` |
| assets | assets_organization_id_code_unique | `CREATE UNIQUE INDEX assets_organization_id_code_unique ON public.assets USING btree (organization_id, code)` |
| assets | assets_organization_id_lifecycle_status_index | `CREATE INDEX assets_organization_id_lifecycle_status_index ON public.assets USING btree (organization_id, lifecycle_status)` |
| assets | assets_organization_id_location_id_index | `CREATE INDEX assets_organization_id_location_id_index ON public.assets USING btree (organization_id, location_id)` |
| assets | assets_organization_id_serial_number_unique | `CREATE UNIQUE INDEX assets_organization_id_serial_number_unique ON public.assets USING btree (organization_id, serial_number) WHERE (serial_number IS NOT NULL)` |
| assets | assets_search_vector_gin | `CREATE INDEX assets_search_vector_gin ON public.assets USING gin (search_vector)` |
| attachments | attachments_attachable_type_attachable_id_index | `CREATE INDEX attachments_attachable_type_attachable_id_index ON public.attachments USING btree (attachable_type, attachable_id)` |
| asset_condition_records | asset_condition_records_loan_id_index | `CREATE INDEX asset_condition_records_loan_id_index ON public.asset_condition_records USING btree (loan_id)` |
| asset_condition_records | asset_condition_records_organization_id_asset_id_inspected_at_i | `CREATE INDEX asset_condition_records_organization_id_asset_id_inspected_at_i ON public.asset_condition_records USING btree (organization_id, asset_id, inspected_at)` |
| loans | loans_organization_id_borrower_id_status_index | `CREATE INDEX loans_organization_id_borrower_id_status_index ON public.loans USING btree (organization_id, borrower_id, status)` |
| loans | loans_organization_id_status_index | `CREATE INDEX loans_organization_id_status_index ON public.loans USING btree (organization_id, status)` |
| loans | loans_status_ends_at_index | `CREATE INDEX loans_status_ends_at_index ON public.loans USING btree (status, ends_at)` |
| loan_items | loan_items_asset_id_index | `CREATE INDEX loan_items_asset_id_index ON public.loan_items USING btree (asset_id)` |
| loan_items | loan_items_loan_id_asset_id_unique | `CREATE UNIQUE INDEX loan_items_loan_id_asset_id_unique ON public.loan_items USING btree (loan_id, asset_id)` |
| loan_reservations | loan_reservations_asset_id_starts_at_index | `CREATE INDEX loan_reservations_asset_id_starts_at_index ON public.loan_reservations USING btree (asset_id, starts_at)` |
| loan_reservations | loan_reservations_loan_id_asset_id_unique | `CREATE UNIQUE INDEX loan_reservations_loan_id_asset_id_unique ON public.loan_reservations USING btree (loan_id, asset_id)` |
| loan_reservations | loan_reservations_no_overlap | `CREATE INDEX loan_reservations_no_overlap ON public.loan_reservations USING gist (asset_id, tstzrange(starts_at, ends_at)) WHERE ((status)::text = ANY ((ARRAY['approved'::character varying, 'checked_out'::character varying])::text[]))` |
| issues | issues_asset_id_status_index | `CREATE INDEX issues_asset_id_status_index ON public.issues USING btree (asset_id, status)` |
| issues | issues_organization_id_status_severity_index | `CREATE INDEX issues_organization_id_status_severity_index ON public.issues USING btree (organization_id, status, severity)` |
| maintenance_tickets | maintenance_tickets_asset_id_status_index | `CREATE INDEX maintenance_tickets_asset_id_status_index ON public.maintenance_tickets USING btree (asset_id, status)` |
| maintenance_tickets | maintenance_tickets_organization_id_status_index | `CREATE INDEX maintenance_tickets_organization_id_status_index ON public.maintenance_tickets USING btree (organization_id, status)` |
| maintenance_logs | maintenance_logs_ticket_id_index | `CREATE INDEX maintenance_logs_ticket_id_index ON public.maintenance_logs USING btree (ticket_id)` |
| audit_events | audit_events_action_created_at_index | `CREATE INDEX audit_events_action_created_at_index ON public.audit_events USING btree (action, created_at)` |
| audit_events | audit_events_organization_id_created_at_index | `CREATE INDEX audit_events_organization_id_created_at_index ON public.audit_events USING btree (organization_id, created_at)` |
| audit_events | audit_events_subject_type_subject_id_index | `CREATE INDEX audit_events_subject_type_subject_id_index ON public.audit_events USING btree (subject_type, subject_id)` |
| notifications | notifications_notifiable_type_notifiable_id_index | `CREATE INDEX notifications_notifiable_type_notifiable_id_index ON public.notifications USING btree (notifiable_type, notifiable_id)` |
| notifications | notifications_notifiable_type_notifiable_id_read_at_index | `CREATE INDEX notifications_notifiable_type_notifiable_id_read_at_index ON public.notifications USING btree (notifiable_type, notifiable_id, read_at)` |
| sessions | sessions_last_activity_index | `CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity)` |
| sessions | sessions_user_id_index | `CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id)` |
| cache | cache_expiration_index | `CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration)` |
| cache_locks | cache_locks_expiration_index | `CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration)` |
| jobs | jobs_queue_index | `CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue)` |
| failed_jobs | failed_jobs_connection_queue_failed_at_index | `CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at)` |
| failed_jobs | failed_jobs_uuid_unique | `CREATE UNIQUE INDEX failed_jobs_uuid_unique ON public.failed_jobs USING btree (uuid)` |

## 9.6 Primary Key

Semua tabel domain menggunakan `bigint` auto-increment sebagai primary key, kecuali `organization_policies` yang menggunakan `organization_id` sebagai primary key (tidak auto-increment).

## 9.7 Foreign Key

Relasi foreign key utama:
- `memberships.organization_id` → `organizations.id` (cascade on delete)
- `memberships.user_id` → `users.id`
- `assets.organization_id` → `organizations.id` (cascade on delete)
- `assets.category_id` → `categories.id` (restrict on delete)
- `assets.location_id` → `locations.id` (null on delete)
- `loans.organization_id` → `organizations.id` (cascade on delete)
- `loans.borrower_id` → `users.id` (restrict on delete)
- `loan_items.loan_id` → `loans.id` (cascade on delete)
- `loan_items.asset_id` → `assets.id`
- `loan_reservations.loan_id` → `loans.id` (cascade on delete)
- `loan_reservations.asset_id` → `assets.id` (restrict on delete)
- `maintenance_tickets.asset_id` → `assets.id`
- `maintenance_logs.ticket_id` → `maintenance_tickets.id`
- `organization_policies.organization_id` → `organizations.id` (cascade on delete)
- `attachments.organization_id` → `organizations.id` (cascade on delete)
- `attachments.uploaded_by` → `users.id` (null on delete)
- `asset_condition_records.organization_id` → `organizations.id` (cascade on delete)
- `asset_condition_records.asset_id` → `assets.id` (restrict on delete)
- `asset_condition_records.inspected_by` → `users.id` (null on delete)
- `asset_condition_records.loan_id` → `loans.id` (null on delete)
- `asset_condition_records.ticket_id` → `maintenance_tickets.id` (null on delete)
- `issues.organization_id` → `organizations.id` (cascade on delete)
- `issues.asset_id` → `assets.id` (restrict on delete)
- `issues.loan_id` → `loans.id` (null on delete)
- `issues.reported_by` → `users.id` (null on delete)
- `issues.assigned_to` → `users.id` (null on delete)
- `issues.resolved_by` → `users.id` (null on delete)
- `maintenance_tickets.issue_id` → `issues.id` (null on delete)
- `maintenance_logs.actor_id` → `users.id` (restrict on delete)
- `audit_events.organization_id` → `organizations.id` (null on delete)
- `audit_events.actor_id` → `users.id` (null on delete)

## 9.8 Unique Constraints

| Tabel | Constraint | Kolom |
|-------|------------|-------|
| organizations | Unique | slug |
| users | Unique | email |
| memberships | Unique | (organization_id, user_id) |
| assets | Unique | (organization_id, code) |
| assets | Partial Unique | (organization_id, serial_number) WHERE serial_number IS NOT NULL |
| loan_items | Unique | (loan_id, asset_id) |
| loan_reservations | Unique | (loan_id, asset_id) |
| categories | Partial Unique | (organization_id, name) WHERE deleted_at IS NULL |
| locations | Partial Unique | (organization_id, COALESCE(parent_id, 0), name) WHERE deleted_at IS NULL |

## 9.9 Indexes

| Tabel | Index | Definisi |
|-------|-------|----------|
| assets | `assets_organization_id_lifecycle_status_index` | btree (organization_id, lifecycle_status) |
| assets | `assets_organization_id_category_id_index` | btree (organization_id, category_id) |
| assets | `assets_organization_id_location_id_index` | btree (organization_id, location_id) |
| assets | `assets_lifecycle_status_condition_index` | btree (lifecycle_status, condition) |
| assets | `assets_search_vector_gin` | gin (search_vector) |
| assets | `assets_organization_id_serial_number_unique` | unique btree partial (organization_id, serial_number) |
| categories | `categories_organization_id_name_index` | btree (organization_id, name) |
| categories | `categories_organization_id_name_unique` | unique btree partial (organization_id, name) |
| locations | `locations_organization_id_parent_id_index` | btree (organization_id, parent_id) |
| locations | `locations_organization_id_parent_id_name_unique` | unique btree partial (organization_id, parent_id, name) |
| loans | `loans_organization_id_status_index` | btree (organization_id, status) |
| loans | `loans_organization_id_borrower_id_status_index` | btree (organization_id, borrower_id, status) |
| loans | `loans_status_ends_at_index` | btree (status, ends_at) |
| loan_items | `loan_items_asset_id_index` | btree (asset_id) |
| loan_reservations | `loan_reservations_asset_id_starts_at_index` | btree (asset_id, starts_at) |
| loan_reservations | `loan_reservations_no_overlap` | gist (asset_id, tstzrange(starts_at, ends_at)) WHERE status IN ('approved','checked_out') |
| issues | `issues_organization_id_status_severity_index` | btree (organization_id, status, severity) |
| issues | `issues_asset_id_status_index` | btree (asset_id, status) |
| maintenance_tickets | `maintenance_tickets_organization_id_status_index` | btree (organization_id, status) |
| maintenance_tickets | `maintenance_tickets_asset_id_status_index` | btree (asset_id, status) |
| maintenance_logs | `maintenance_logs_ticket_id_index` | btree (ticket_id) |
| audit_events | `audit_events_organization_id_created_at_index` | btree (organization_id, created_at) |
| audit_events | `audit_events_action_created_at_index` | btree (action, created_at) |
| audit_events | `audit_events_subject_type_subject_id_index` | btree (subject_type, subject_id) |
| attachments | `attachments_attachable_type_attachable_id_index` | btree (attachable_type, attachable_id) |
| notifications | `notifications_notifiable_type_notifiable_id_index` | btree (notifiable_type, notifiable_id) |

## 9.10 Relationships

| Relasi | Tipe | Keterangan |
|--------|------|------------|
| Organization → Membership | One-to-Many | Satu organisasi memiliki banyak membership |
| User → Membership | One-to-Many | Satu pengguna memiliki banyak membership |
| Organization → Asset | One-to-Many | Satu organisasi memiliki banyak aset |
| Category → Asset | One-to-Many | Satu kategori memiliki banyak aset |
| Location → Asset | One-to-Many | Satu lokasi memiliki banyak aset |
| Location → Location | One-to-Many (self) | Hierarki lokasi (parent-child) |
| Loan → LoanItem | One-to-Many | Satu pinjaman memiliki banyak item |
| Loan → LoanReservation | One-to-Many | Satu pinjaman memiliki banyak reservasi |
| Asset → AssetConditionRecord | One-to-Many | Satu aset memiliki banyak record kondisi |
| Asset → Issue | One-to-Many | Satu aset memiliki banyak issue |
| Asset → MaintenanceTicket | One-to-Many | Satu aset memiliki banyak tiket perbaikan |
| Issue → MaintenanceTicket | One-to-Many | Satu issue dapat memiliki banyak tiket |
| MaintenanceTicket → MaintenanceLog | One-to-Many | Satu tiket memiliki banyak log transisi |
| User → Loan | One-to-Many (as borrower) | Satu pengguna dapat menjadi peminjam banyak pinjaman |

## 9.11 Database Normalization

Basis data Lendora dikenal dalam Third Normal Form (3NF):
- **1NF**: Setiap kolom memiliki nilai atomik, tidak ada grup berulang.
- **2NF**: Semua non-key attributes fully functionally dependent pada primary key.
- **3NF**: Tidak ada transitive dependency; setiap non-key attribute tidak tergantung pada non-key attribute lain.

Tabel `organization_policies` menggunakan `organization_id` sebagai primary key (1:1 dengan organizations), sehingga dalam bentuk yang lebih terstruktur dari biasanya.

## 9.12 Data Integrity

1. **CHECK Constraints**: Setiap kosakata status (role, membership status, asset lifecycle, condition, loan status, issue status, ticket status, issue severity, ticket status) ditegakkan oleh CHECK constraint di basis data.

2. **Foreign Keys**: Semua relasi tabel menggunakan foreign key dengan opsi cascade/restrict/null on delete yang sesuai.

3. **Exclusion Constraint**: `loan_reservations` menggunakan PostgreSQL `EXCLUDE USING gist` untuk mencegah double-booking pada level basis data.

4. **Append-Only Triggers**: Tabel `asset_condition_records`, `maintenance_logs`, dan `audit_events` memiliki pemicu database yang menolak `UPDATE` dan `DELETE`.

5. **Tenant Isolation**: Trait `BelongsToOrganization` menambahkan global scope `organization_id` pada setiap query, fail-closed saat tidak ada konteks tenant.

6. **Soft Delete**: Tabel `users`, `assets`, `categories`, dan `locations` menggunakan soft delete (`deleted_at`).

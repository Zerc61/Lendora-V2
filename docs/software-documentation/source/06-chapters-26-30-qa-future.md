# Chapter 26. Quality Assurance

## 26.1 Test Matrix for Major Features

| Test ID | Fitur | Skenario | Hasil yang Diharapkan | Status |
|---------|-------|----------|----------------------|--------|
| TQ-01 | Autentikasi | Login dengan kredensial benar | Session dibuat, redirect ke /app, data user dikembalikan | Implemented |
| TQ-02 | Autentikasi | Login dengan kredensial salah | HTTP 422, pesan generik, audit login_failed | Implemented |
| TQ-03 | Autentikasi | Login akun pending | HTTP 403 "Akun menunggu aktivasi" | Implemented |
| TQ-04 | Autentikasi | Login akun inactive | HTTP 403 "Akun tidak aktif" | Implemented |
| TQ-05 | Pendaftaran | Daftar ke organisasi valid | User status pending, membership invited, role borrower | Implemented |
| TQ-06 | Pendaftaran | Rate limit register (5/menit) | HTTP 429 setelah 5 percobaan | Implemented |
| TQ-07 | Katalog | Telusuri aset dengan full-text search | Hasil aset sesuai query tsvector | Implemented |
| TQ-08 | Katalog | Filter kategori, lokasi, status | Daftar aset difilter sesuai kriteria | Implemented |
| TQ-09 | Katalog | Peminjam tidak melihat field sensitif | Field lifecycle_status, condition, dll. dihilangkan | Implemented |
| TQ-10 | Ketersediaan | Cek ketersediaan aset untuk periode | requestable true/false dengan alasan | Implemented |
| TQ-11 | Ketersediaan | Double-booking dicegah | Exclusion constraint 23P01 mencegah overlap | Implemented |
| TQ-12 | Pinjaman | Ajukan pinjam 1-20 aset | Loan status requested, loan_items dibuat | Implemented |
| TQ-13 | Pinjaman | Kuota pinjaman aktif tercapai | Ditolak dengan pesan kuota | Implemented |
| TQ-14 | Pinjaman | Setujui pinjam | Loan status approved, reservasi dibuat | Implemented |
| TQ-15 | Pinjaman | Tolak pinjam dengan alasan | Loan status rejected, rejection_reason disimpan | Implemented |
| TQ-16 | Checkout | Serah terima semua kondisi baik | Loan status checked_out, AssetConditionRecord dibuat | Implemented |
| TQ-17 | Checkout | Kondisi poor menahan checkout | Checkout ditahan, aset perlu inspeksi | Implemented |
| TQ-18 | Checkout | Kondisi unserviceable membatalkan | Checkout dibatalkan, aset ke under_maintenance | Implemented |
| TQ-19 | Checkin | Kembalikan aset | Loan status returned, aset ke awaiting_inspection | Implemented |
| TQ-20 | Checkin | Keterlambatan tercatat | is_late = true jika melewati due_at | Implemented |
| TQ-21 | Inspeksi | Inspeksi aset kondisi baik | Aset kembali ke active | Implemented |
| TQ-22 | Inspeksi | Inspeksi aset kondisi buruk | Aset ke under_maintenance | Implemented |
| TQ-23 | Issue | Laporkan masalah severity critical | Aset ke under_maintenance, foto wajib | Implemented |
| TQ-24 | Issue | Laporkan masalah severity low | Aset tidak berubah lifecycle | Implemented |
| TQ-25 | Issue | Tinjau issue (open → reviewing) | Status reviewing, assignee ditetapkan | Implemented |
| TQ-26 | Issue | Selesaikan issue (reviewing → resolved) | Status resolved, resolution note disimpan | Implemented |
| TQ-27 | Issue | Tolak issue (dismissed) | Status dismissed, alasan wajib | Implemented |
| TQ-28 | Maintenance | Buat tiket perbaikan | Tiket status open, aset ke under_maintenance | Implemented |
| TQ-29 | Maintenance | Satu tiket blocking per aset | Ditolak jika sudah ada tiket blocking | Implemented |
| TQ-30 | Maintenance | Verifikasi oleh assignee sendiri | Ditolak "Teknisi tidak boleh verifikasi sendiri" | Implemented |
| TQ-31 | Maintenance | Verifikasi berhasil (bukan assignee) | Tiket resolved, aset ke active | Implemented |
| TQ-32 | Maintenance | Verifikasi gagal (kondisi buruk) | Tiket kembali ke in_progress | Implemented |
| TQ-33 | Kebijakan | Konfigurasi kebijakan organisasi | Nilai disimpan dalam batasan DB | Implemented |
| TQ-34 | Kebijakan | Default kebijakan jika belum ada baris | Default dalam memori, tidak ada write | Implemented |
| TQ-35 | Audit | Setiap mutasi mencatat audit event | Baris audit_events dengan before/after | Implemented |
| TQ-36 | Audit | Tabel append-only | UPDATE/DELETE ditolak oleh trigger | Implemented |
| TQ-37 | Notifikasi | Notifikasi loan.approved ke peminjam | Notifikasi tersimpan dalam tabel notifications | Implemented |
| TQ-38 | Notifikasi | Notifikasi issue.reported ke manajemen | Hanya severity high/critical | Implemented |
| TQ-39 | Laporan | Ekspor CSV utilizasi | File text/csv, max 1000 baris | Implemented |
| TQ-40 | Tenant Isolation | Akses lintas tenant | Mengembalikan 404, tidak ada bocoran data | Implemented |
| TQ-41 | Query Budget | Dashboard tanpa N+1 | Maksimal query per request terpenuhi | Implemented |
| TQ-42 | Scheduler | Pengingat per jam | Reminder terkirim, deduplikasi per kunci | Implemented |

## 26.2 Test Status Summary

| Kategori | Jumlah Tes | Terimplementasi |
|----------|------------|-----------------|
| Autentikasi | 6 | 6 |
| Katalog | 4 | 4 |
| Ketersediaan | 2 | 2 |
| Pinjaman | 5 | 5 |
| Operasi (checkout/checkin) | 5 | 5 |
| Inspeksi | 2 | 2 |
| Issue | 5 | 5 |
| Maintenance | 5 | 5 |
| Kebijakan | 2 | 2 |
| Audit | 2 | 2 |
| Notifikasi | 2 | 2 |
| Laporan | 1 | 1 |
| Tenant Isolation | 1 | 1 |
| Query Budget | 1 | 1 |
| Scheduler | 1 | 1 |
| **Total** | **42** | **42** |

## 26.3 Test Implementation Status

Semua 42 skenario pengujian di atas mencerminkan fitur yang **sudah diimplementasikan** dalam repository. Tidak ada fitur yang diuji tetapi belum ada implementasinya.

Test diimplementasikan menggunakan PHPUnit dengan struktur:
- `tests/Feature/` — feature test untuk API endpoints
- `tests/Unit/` — unit test untuk logika terisolasi

Database testing menggunakan basis data `lendora_v2_test` dengan migration dan factory.

---

# Chapter 27. Known Issues and Limitations

## 27.1 Fitur Belum Selesai (Out of Scope for V2)

| Fitur | Keterangan | Target |
|-------|------------|--------|
| Peminjaman publik (marketplace) | Tidak ada implementasi | V3 |
| Pembayaran atau jaminan | Tidak ada implementasi | V3 |
| Integrasi email/SMS eksternal | Mail driver `log` default, tidak ada pengiriman nyata | V3 |
| SSO / OAuth2 | Tidak ada integrasi | V3 |
| Barcode/QR scanning | Tidak ada fitur | V3 |
| Aplikasi mobile-native | Tidak ada | V3 |
| Antarmuka multi-bahasa (i18n) | UI hardcoded dalam Bahasa Indonesia | V3 |
| Antrean pekerjaan (queue workers) | Tidak ada yang implement `ShouldQueue` | V3 |
| Redis | Didefinisikan config, tidak digunakan | V3 |
| API versioning | Tidak ada | V3 |
| Event/Listener Laravel | Tidak ada | V3 |

## 27.2 Bug yang Ditemukan (dari dokumentasi repository)

| ID | Deskripsi | Severity | Status |
|----|-----------|----------|--------|
| BUG-01 | `APP_LOCALE` adalah `en` di `.env.example` meskipun user-facing copy dalam Bahasa Indonesia | Low | Dokumentasi sebagai catatan |
| BUG-02 | `neon.ts` di root repo adalah file sisa 82 byte mereferensi `@neon/config/v1` yang tidak ada di `package.json` dan tidak diimpor di mana pun | Low | File orphan, perlu dihapus |
| BUG-03 | Tidak ada screenshot aplikasi di repositori | Low | Diperlukan capture dari running instance |
| BUG-04 | Test results marker `test-results/.last-run.json` dengan `{"status": "failed"}` tetapi tidak ada spec files yang mendukungnya | Medium | Perlu investigasi |

## 27.3 Technical Debt

| ID | Deskripsi | Dampak | Rekomendasi |
|----|-----------|--------|-------------|
| TD-01 | Tidak ada ESLint untuk frontend | Kualitas kode frontend tidak terjaga | Tambahkan ESLint |
| TD-02 | Tidak ada test/lint/typecheck npm script | Tidak ada otomatisasi kualitas frontend | Tambahkan script npm |
| TD-03 | `vue-tsc` diinstall tetapi tidak dijalankan oleh script | Type checking tidak otomatis | Tambahkan script typecheck |
| TD-04 | Tidak ada screenshot/visual showcase | Dokumentasi visual kurang lengkap | Tambahkan screenshot dari running instance |
| TD-05 | Tidak ada dokumentasi deployment | Sulit untuk deploy ke produksi | Buat dokumentasi deployment |
| TD-06 | `backend/.env` mungkin belum ada (hanya `.env.example`) | Perlu setup manual | Dokumentasi proses setup |

## 27.4 Security Concerns

| ID | Deskripsi | Risiko | Mitigasi |
|----|-----------|--------|----------|
| SEC-01 | Tidak ada rate limiting di level klien untuk endpoint lain selain login/register | Brute force potensial | Tambahkan rate limiting middleware |
| SEC-02 | Mail driver `log` di development | Notifikasi email tidak terkirim | Konfigurasikan SMTP untuk production |
| SEC-03 | Tidak ada fitur lupa kata sandi | Pengguna yang lupa password perlu admin reset | Tambahkan fitur password reset |

## 27.5 Performance Concerns

| ID | Deskripsi | Dampak | Mitigasi |
|----|-----------|--------|----------|
| PERF-01 | Tidak ada Redis/cache layer | Setiap request query ke database | Tambahkan caching untuk data yang jarang berubah |
| PERF-02 | Tidak ada queue worker | Notifikasi sinkron bisa memperlambat response | Implementasi queue untuk notifikasi |
| PERF-03 | CSV export dibatasi 1000 baris | Laporan besar tidak dapat diekspor sepenuhnya | Tambahkan paginasi ekspor atau streaming |

## 27.6 Architectural Limitations

| ID | Deskripsi | Dampak |
|----|-----------|--------|
| ARCH-01 | Auth berbasis session, tidak ada token | Tidak cocok untuk API yang diakses aplikasi mobile |
| ARCH-02 | Tidak ada CORS configuration | Tidak dapat diakses dari domain lain |
| ARCH-03 | UI desain monokrom, radius 0 | Terkait dengan brand identity, tidak bisa diubah tanpa persetujuan |
| ARCH-04 | Tidak ada i18n layer | Hanya mendukung Bahasa Indonesia |

---

# Chapter 28. Future Development

## 28.1 Planned Features (Berdasarkan roadmap dalam README)

| Fitur | Deskripsi | Prioritas |
|-------|-----------|-----------|
| Integrasi email/SMS | Notifikasi melalui email dan SMS | Medium |
| SSO / OAuth2 | Otentikasi eksternal | Medium |
| Barcode/QR scanning | Pemindaian aset untuk handover | Medium |
| Aplikasi mobile-native | App iOS dan Android | Low |
| i18n | Dukungan Bahasa Indonesia dan Inggris | Low |
| Pembayaran/jaminan | Sistem deposit atau pembayaran | Low |

## 28.2 Recommended Improvements

| ID | Perbaikan | Deskripsi | Estimasi |
|----|-----------|-----------|----------|
| REC-01 | Tambahkan ESLint | Kualitas kode frontend | Pendek |
| REC-02 | Tambahkan npm test/lint/typecheck | Otomatisasi kualitas frontend | Pendek |
| REC-03 | Dokumentasi deployment | Panduan deploy ke produksi | Pendek |
| REC-04 | Tambahkan screenshot aplikasi | Dokumentasi visual | Pendek |
| REC-05 | Implementasi queue worker | Notifikasi asinkron | Menengah |
| REC-06 | Tambahkan Redis caching | Performa pembacaan data | Menengah |
| REC-07 | Fitur lupa kata sandi | Pengguna dapat reset sendiri | Menengah |
| REC-08 | API versioning | Dukungan multiple versi API | Panjang |
| REC-09 | CORS configuration | Akses dari domain lain | Panjang |

## 28.3 Long-term Roadmap (V3+)

| Fase | Fitur Utama | Target |
|------|-------------|--------|
| V3 | Email/SMS notifikasi, queue worker, Redis caching | 6-12 bulan |
| V3.5 | SSO, barcode/QR scanning, password reset | 12-18 bulan |
| V4 | Mobile-native app, i18n, API versioning | 18-24 bulan |
| V5 | Pembayaran/jaminan, marketplace publik | 24+ bulan |

**Catatan**: Rekomendasi di atas **bukan** fitur yang sudah tersedia. Semua adalah saran untuk pengembangan versi mendatang.

---

# Chapter 29. Conclusion

## 29.1 Ringkasan Proyek

Lendora V2 adalah platform pengelolaan aset fisik dan peminjaman peralatan berbasis multi-tenant yang telah diimplementasikan sepenuhnya dalam repository ini. Sistem mencakup seluruh siklus operasional dari katalog aset, peminjaman, serah terima, pengembalian, inspeksi, pelaporan masalah, tiket perbaikan, hingga jejak audit dan laporan analitik.

## 29.2 Kondisi Implementasi

| Aspek | Status | Detail |
|-------|--------|--------|
| Backend (Laravel 13) | Selesai | 20 controller, 9 service, 16 model, 60 endpoint unik |
| Frontend (Vue 3) | Selesai | 24 view, 12 komponen top-level + 4 komponen ui, router dengan role guard |
| Basis data (PostgreSQL 18) | Selesai | 23 migrasi, CHECK constraint, EXCLUDE gist, triggers |
| Autentikasi | Selesai | Session-based, CSRF, rate limiting |
| Otorisasi | Selesai | 4 lapisan, policy, query shaping |
| Audit trail | Selesai | Append-only, 403/404 dicatat |
| Testing | Selesai | PHPUnit, feature + unit test |
| Dokumentasi | Selesai | README, DESAIN-INTERNAL, PRD, dokumen ini |

## 29.3 Manfaat Sistem

1. **Akuntabilitas**: Setiap mutasi data dicetak dalam jejak audit append-only.
2. **Integritas data**: Exclusion constraint mencegah double-booking; CHECK constraint menegakkan kosakata status.
3. **Isolasi tenant**: Data organisasi terisolasi dengan fail-closed tenant isolation.
4. **Efisiensi operasional**: Antrian harian, dasbor, dan laporan otomatis.
5. **Kepatuhan**: Jejak audit mendukung kebutuhan audit internal dan eksternal.

## 29.4 Potensi Pengembangan

Lendora V2 memiliki fondasi yang kuat untuk dikembangkan ke V3 dan seterusnya, dengan peluang berikut:
- Integrasi notifikasi eksternal (email/SMS).
- Antrean pekerjaan dan caching untuk performa.
- SSO dan fitur lupa kata sandi.
- Aplikasi mobile dan i18n.
- Pembayaran dan jaminan.

---

# Chapter 30. References and Glossary

## 30.1 Technical References

| Referensi | URL | Deskripsi |
|-----------|-----|-----------|
| Laravel 13 Documentation | https://laravel.com/docs/13.x | Dokumentasi resmi Laravel |
| Vue 3 Documentation | https://vuejs.org/ | Dokumentasi resmi Vue 3 |
| PostgreSQL 18 Documentation | https://www.postgresql.org/docs/18/ | Dokumentasi resmi PostgreSQL |
| Vite Documentation | https://vitejs.dev/ | Dokumentasi resmi Vite |
| Tailwind CSS v4 | https://tailwindcss.com/ | Dokumentasi Tailwind CSS |
| GSAP Documentation | https://gsap.com/docs/ | Dokumentasi GreenSock Animation Platform |
| three.js Documentation | https://threejs.org/docs/ | Dokumentasi three.js |

## 30.2 Glossary

| Istilah | Definisi |
|---------|----------|
| Tenant | Organisasi yang memiliki data terisolasi dari organisasi lain |
| Multi-tenant | Arsitektur di mana satu instalasi melayani banyak tenant |
| Fail-closed | Prinsip di mana tanpa konteks tenant, query mengembalikan nol baris |
| Exclusion constraint | Constraint PostgreSQL yang mencegah overlap range waktu |
| Append-only | Tabel yang tidak dapat diupdate atau dihapus, hanya ditambahkan |
| Soft delete | Menandai baris sebagai dihapus tanpa benar-benar menghapus dari database |
| Four-eyes verification | Verifikasi yang harus dilakukan oleh orang selain pengerja |
| State machine | Model perilaku dengan state dan transisi yang terdefinisi |
| FormRequest | Kelas Laravel untuk validasi input request |
| API Resource | Kelas Laravel untuk transformasi model ke respons JSON |
| Global scope | Constraint yang diterapkan pada semua query model |
| CSRF | Cross-Site Request Forgery, proteksi terhadap serangan paksaan permintaan lintas situs |
| TSVector | Tipe data PostgreSQL untuk pencarian teks lengkap |
| GIN index | Indeks PostgreSQL untuk tipe data tsvector dan array |
| bt​ree_gist | Ekstensi PostgreSQL untuk mendukung exclusion constraint |

## 30.3 Terminology (Bahasa Indonesia ↔ English)

| Indonesia | English |
|-----------|---------|
| Peminjam | Borrower |
| Operator | Operator |
| Admin | Admin |
| Aset | Asset |
| Peminjaman | Loan |
| Serah terima | Checkout |
| Pengembalian | Check-in / Return |
| Inspeksi | Inspection |
| Masalah | Issue |
| Tiket perbaikan | Maintenance ticket |
| Verifikasi 4 mata | Four-eyes verification |
| Jejak audit | Audit trail |
| Kebijakan organisasi | Organization policy |
| Ketersediaan | Availability |
| Reservasi | Reservation |
| Kategori | Category |
| Lokasi | Location |
| Kondisi | Condition |
| Siklus hidup | Lifecycle |

---

**Dokumentasi ini selesai disusun berdasarkan source code aktual repository Lendora V2. Semua informasi diverifikasi dari:**
- `backend/app/` — model, controller, service, policy, request, resource
- `backend/database/migrations/` — 23 file migrasi
- `backend/routes/api.php` — 60 endpoint unik API
- `src/` — 24 view, 12 komponen top-level + 4 komponen ui, 11 lib, router, layout
- `README.md` — dokumentasi proyek (bahasa Inggris)
- `DESAIN-INTERNAL.md` — kontrak desain internal (bahasa Indonesia)
- `composer.json` / `package.json` — dependensi proyek

Dokumen ini dapat digunakan sebagai referensi resmi pengembangan, dokumentasi akademis, dan panduan bagi developer lain yang ingin memahami dan melanjutkan pengembangan Lendora.
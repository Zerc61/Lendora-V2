# Product Requirements Document — Lendora V2

**Dokumen ini adalah PRD untuk Lendora V2: sistem manajemen aset dan peminjaman berbasis multi-tenant untuk organisasi.**

---

## 1. Ringkasan Eksekutif

Lendora V2 adalah aplikasi web untuk mengelola aset fisik milik organisasi serta siklus peminjaman aset tersebut kepada anggota organisasi sendiri. Sistem bukan merupakan markas peminjaman umum: setiap aset, kategori, lokasi, anggota, tiket, dan kebijakan terikat pada satu organisasi (tenant) yang sama, dan akses data dibatasi oleh baris keanggotaan yang juga membawa peran pengguna.

Sistem mencakup seluruh siklus operasional yang dijalankan studio, laboratorium, perpustakaan, atau kantor saat menyerahkan kamera, laptop, proyektor, atau alat ukur kepada karyawannya: katalog aset, siklus peminjaman yang aman terhadap reservasi, inspeksi kondisi saat serah terima, pelacakan perbaikan, dan jejak audit yang hanya boleh ditambahkan (append-only).

Bahasa antarmuka dan pesan validasi ditulis dalam Bahasa Indonesia.

---

## 2. Masalah yang Dipecahkan

Organisasi yang meminjamkan peralatan kepada orangnya sendiri biasanya melacaknya melalui spreadsheet, grup obrolan, atau ingatan. Pendekatan tersebut gagal secara dapat diprediksi:

| Masalah | Dampak |
|---------|--------|
| Double-booking | Dua orang diberitahu kamera yang sama kosong untuk tanggal yang sama; salah satu kecewa saat pengambilan. |
| Silent state drift | Aset baik "lama waktu"; tidak ada yang mencatat bahwa aset kembali dengan montir pecah, sehingga peminjam berikutnya mewarisi kerusakan. |
| Tidak ada akuntabilitas | Ketika peralatan hilang, tidak ada catatan siapa yang memegangnya, siapa yang menyetujui, atau kapan terakhir kali diperiksa. |
| Kebijakan yang tinggal di kepala seseorang | Durasi peminjaman, pemberitahuan, kuota, dan jendela pengambilan adalah aturan nyata tetapi tidak ditaksa oleh sistem apa pun. |

Lendora mengkodekan aturan tersebut dalam kode dan basis data, dan mencatat bukti yang diperlukan untuk menjawab "apa yang terjadi pada aset ini?" setelahnya.

---

## 3. Tujuan dan Ruang Lingkup

### 3.1 Dalam ruang lingkup (sudah diimplementasikan)

- Multi-tenant organisasi dengan keanggotaan yang di-atur peran dan isolasi tenant fail-closed.
- Katalog aset dengan status siklus hidup, penilaian kondisi, foto, kategori, dan lokasi hierarkis.
- Siklus peminjaman yang aman terhadap reservasi: permintaan → setujui/tolak → serah terima → kembali, dengan penegakan ketersediaan dan kebijakan.
- Pengambilan kondisi saat handover dan pengembalian, serta alur inspeksi mandiri untuk aset yang dikembalikan.
- Pelaporan masalah dengan penangkatan aset yang diatur oleh tingkat keparahan, dan alur tiket perbaikan dengan penugasan, penunggu bagian, penyelesaian, dan verifikasi dua mata (teknisi tidak bisa memverifikasi pekerjaannya sendiri).
- Konfigurasi kebijakan organisasi (durasi pinjam, pemberitahuan, kuota, jendela pengambilan, pembatalan peminjam, dan flag inspeksi).
- Notifikasi dalam aplikasi, perintah pengingat per jam, dasbor analitik, dan ekspor CSV.
- Jejak audit penuh dengan ID korelasi permintaan.

### 3.2 Di luar ruang lingkup untuk V2

- Peminjaman publik (marketplace).
- Pembayaran atau jaminan.
- Integrasi eksternal (pengiriman email/SMS, SSO, pemindaian kode batang/QR).
- Aplikasi mobile-native.
- Antarmuka multi-bahasa (i18n).

---

## 4. Pengguna dan Pemeroh

| Aktor | Siapa | Kebutuhan dari sistem |
|-------|-------|----------------------|
| Peminjam | Staf yang meminjam peralatan | Katalog yang dapat dipercaya, alur permintaan yang jelas, visibilitas aset yang dipinjam dan jatuh tempo, cara melaporkan kerusakan. |
| Operator | Staf gudang/pengelola aset yang secara fisik menangani peralatan | Antrian hari ini: apa yang harus diserahkan, apa yang harus kembali, apa yang terlambat, apa yang perlu diperiksa. |
| Admin | Pemilik/manajer organisasi | Kontrol katalog, anggota, kebijakan, plus analitik dan ekspor organisasi-wide. |
| Auditor / pemilik | Membaca laporan dan jejak audit setelah fakta | Bukti siapa yang melakukan apa, dan aset mana yang kurang digunakan atau bermasalah. |

---

## 5. Peran dan Izin

Peran tinggal pada keanggotaan (membership), bukan pada pengguna. Tabel `users` tidak memiliki kolom peran; peran pengguna adalah apa yang dikatakan keanggotaannya di dalam organisasi aktif. Database memberlakukan kosakata dengan CHECK constraint:

```sql
CHECK (role   IN ('borrower', 'operator', 'admin'))
CHECK (status IN ('active', 'inactive', 'invited'))
```

| | Peminjam (borrower) | Operator (operator) | Admin (admin) |
|---|---|---|---|
| Tanggung jawab | Meminjam aset, melaporkan masalah, melacak pinjaman sendiri | Menjalankan sisi fisik: persetujuan, handover, inspeksi, perbaikan | Menguasai katalog, anggota, kebijakan, dan pelaporan organisasi-wide |
| Rute default | `/user` | `/admin` | `/admin` |
| Telusuri katalog | Ya (kolom publik saja) | Ya (detail lengkap) | Ya (detail lengkap) |
| Filter aset berdasarkan kondisi / lihat retired | Tidak | Ya | Ya |
| Buat / edit / hapus aset | Tidak | Edit saja | Ya |
| Cabut aset | Tidak | Tidak | Ya |
| Kelola kategori dan lokasi | Tidak | Tidak | Ya |
| Ajukan permintaan pinjam | Ya | Ya | Ya |
| Setujui / tolak / serah terima / verifikasi kembali | Tidak | Ya | Ya |
| Batalkan pinjaman | Pinjaman sendiri: `requested` selalu; `approved` hanya jika kebijakan mengizinkan | Pinjaman sendiri | Pinjaman siapa saja, tapi alasan wajib saat membatalkan orang lain |
| Inspeksi mandiri + riwayat kondisi | Tidak | Ya | Ya |
| Tiket perbaikan (semua aksi) | Tidak | Ya | Ya |
| Verifikasi hasil perbaikan | Tidak | Ya, tapi bukan pekerjaan yang ditugaskan sendiri | Ya, tapi bukan pekerjaan yang ditugaskan sendiri |
| Laporkan masalah | Ya (setiap aset dalam organisasi) | Ya | Ya |
| Tinjau / selesaikan / tolak masalah | Tidak | Ya | Ya |
| Lihat semua masalah | Tidak (hanya laporan sendiri) | Ya | Ya |
| Lihat daftar anggota | Tidak | Ya | Ya |
| Ubah peran / status anggota | Tidak | Tidak | Ya |
| Kirim pengumuman | Tidak | Ya | Ya |
| Laporan, ekspor CSV | Tidak | Tidak | Ya |
| Kebijakan organisasi | Tidak | Tidak | Ya |
| Dasbor admin | Tidak | Tidak | Ya |

Otorisasi ditegakkan di empat lapisan:
1. Rute middleware (`web`, `auth`, tenant resolution).
2. Policies Laravel (sembilan kelas policy).
3. Guard controller (beberapa endpoint menggunakan `abort_unless`).
4. Pemangku kueri (controllers membatasi baris untuk peran non-manajemen).

Setiap 403/404 dicatat sebagai event `access_denied` audit sebelum respons JSON umum dikirim.

---

## 6. Alur Bisnis (Workflow)

### 6.1 Siklus peminjaman (loan state machine)

```
[*] --> requested   : peminjam mengajukan permintaan
requested --> approved  : operator/admin menyetujui + reservasi aset
requested --> rejected  : operator/admin menolak dengan alasan
requested --> cancelled : peminjam/operator membatalkan sendiri; admin membatalkan dengan alasan
approved --> checked_out : handover dengan pengambilan kondisi
approved --> cancelled  : kebijakan mengizinkan pembatalan peminjam
approved --> expired    : turunan, jendela pengambilan telah lewat
checked_out --> returned : kembali dengan pengambilan kondisi
approved --> [*]
rejected --> [*]
cancelled --> [*]
expired --> [*]
returned --> [*]
```

Status akhir: `rejected`, `cancelled`, `expired`, `returned`. `approved` dan `checked_out` adalah status pemblokiran — mereka menyimpan baris reservasi. `expired` adalah turunan, tidak disimpan.

### 6.2 Alur tiket perbaikan (maintenance ticket)

```
[*] --> open   : operator/admin membuat tiket, aset ke under_maintenance
open --> assigned    : tetapkan ke anggota
open --> cancelled   : batalkan dengan alasan
assigned --> in_progress   : mulai pekerjaan
assigned --> cancelled   : batalkan dengan alasan
in_progress --> awaiting_parts : menunggu spare part
in_progress --> awaiting_verification : selesaikan pekerjaan
in_progress --> cancelled   : batalkan dengan alasan
awaiting_parts --> cancelled   : batalkan dengan alasan
awaiting_verification --> resolved : diverifikasi oleh orang lain, aset active
awaiting_verification --> in_progress : verifikasi gagal, perbaiki ulang
resolved --> [*]
cancelled --> [*]
```

Setiap transisi menulis tepat satu baris `maintenance_logs`. Verifikasi harus dilakukan oleh orang selain penugas. Hasil blokir mengembalikan aset ke perbaikan; hasil sehat menyelesaikan tiket, mengembalikan aset ke `active`, dan dapat menutup masalah yang terhubung secara otomatis.

### 6.3 Alur masalah (issue)

```
[*] --> open   : setiap anggota melaporkan
open --> reviewing : operator/admin mulai tinjau
open --> dismissed : ditolak dengan alasan
reviewing --> resolved : selesai dengan catatan resolusi
reviewing --> dismissed : ditolak dengan alasan
reviewing --> open : dikembalikan
resolved --> [*]
dismissed --> [*]
```

Tingkat keparahan hanya bisa *menaikkan* peringkat siklus hidup aset: `medium` → `awaiting_inspection`, `high`/`critical` → `under_maintenance`. `low` tidak pernah mengubah siklus hidup, dan keparahan tidak pernah menurunkan aset yang sudah lebih parah.

### 6.4 Siklus hidup aset (asset lifecycle)

```
[*] --> active   : dibuat (selalu mulai active, kondisi good)
active --> under_maintenance : tiket dibuat, atau unserviceable pada checkout, atau masalah severity high/critical
active --> awaiting_inspection : kembali dari pinjaman
awaiting_inspection --> active : diperiksa, kondisi excellent/good/fair
awaiting_inspection --> under_maintenance : diperiksa, kondisi poor/unserviceable
awaiting_inspection --> awaiting_inspection : perbaikan selesai, menunggu verifikasi
under_maintenance --> awaiting_inspection : pekerjaan selesai
under_maintenance --> active : verifikasi lulus / tiket dibatalkan dengan aset sehat
active --> retired : admin mencabut dengan alasan
retired --> [*]
```

---

## 7. Fitur Utama

### 7.1 Identitas, pendaftaran, dan multi-tenansi

- **Pendaftaran sendiri ke organisasi** — frontend memuat pilihan organisasi aktif dari `GET /api/registration/organizations`; `POST /api/register` menerima nama, email, kata sandi, dan `organization_id`. Akun dan keanggotaan peminjam langsung aktif tanpa kode atau persetujuan admin. Pendaftaran dibatasi kecepatan per IP (5/menit). Keanggotaan lama berstatus `invited` tetap dapat dikelola admin.
- **Login sesi dengan pengesahan akun aktif** — `POST /api/login` memverifikasi hash kata sandi, lalu menolak akun nonaktif dengan HTTP 403, meregenerasi ID sesi, memperbarui `last_login_at`, dan menyimpan `active_organization_id` yang teratasi dalam sesi. Kredensial salah mengembalikan HTTP 422 dengan pesan generik Bahasa Indonesia (tidak ada enumerasi pengguna) dan menulis event audit `auth.login_failed`. Login dibatasi kecepatan per email+IP (5/menit).
- **Multi-organisasi keanggotaan** — pengguna dapat memiliki keanggotaan dalam beberapa organisasi. `/api/me` mengembalikan organisasi yang terlihat dan peran aktif; `POST /api/organization/switch` mengubah tenant aktif dan mengembalikan peran baru. Shell admin menampilkan pemilih organisasi saat lebih dari satu tersedia.
- **Middleware resolusi tenant** — `ResolveCurrentOrganization` memilih organisasi sesi ketika keanggotaan masih aktif, jika tidak fallback ke keanggotaan aktif pertama pengguna, dan selalu membersihkan konteks dalam blok `finally`. `EnsureOrganizationContext` mengembalikan 403 saat tidak ada keanggotaan aktif.
- **Cakupan global fail-closed** — `BelongsToOrganization` menambahkan cakupan global `organization` pada setiap model yang dimiliki tenant; saat tidak ada konteks tenant yang diikat, cakupan dikompilasi ke `whereRaw('1 = 0')` daripada bocor semua baris. `organization_id` diisi otomatis saat pembuatan.
- **Pencabutan sesi** — mengatur keanggotaan ke `inactive` menghapus baris pengguna dari tabel `senes`, mengakhiri sesi aktifnya segera.

### 7.2 Katalog aset

- **Rekaman aset** — `code` (unik per organisasi, tidak dapat diubah setelah pembuatan), `nama`, `deskripsi`, `category_id`, `location_id`, `serial_number` (unik per organisasi saat diisi, tidak dapat diubah), `lifecycle_status`, `kondisi`, `tanggal_pembelian`, `harga_pembelian` (non-negatif), `garansi_sampai` (harus setelah tanggal pembelian), `catatan`, dan hingga 10 foto.
- **Pencarian teks lengkap** — tabel `aset` membawa kolom generated `tsvector` (`nama` + `deskripsi`, konfigurasi `simple`) dengan indeks GIN, di-query melalui `plainto_tsquery`.
- **Status siklus hidup** — `active`, `awaiting_inspection`, `under_maintenance`, `retired`. Hanya aset `active` yang dapat dipinjam; aset `retired` dikecualikan dari katalog untuk peminjam.
- **Penilaian kondisi** — `excellent`, `good`, `fair`, `poor`, `unserviceable`. Kondisi dan siklus hidup sengaja **tidak dapat diedit** melalui formulir aset: mereka hanya berubah melalui inspeksi, checkout/check-in, dan hasil perbaikan.
- **Kategori** — per organisasi, unik di antara baris hidup, dan diblokir dari penghapusan saat masih ada aset yang mereferensinya.
- **Lokasi** — hierarki hingga empat level, unik per level dalam organisasi, dengan perlindungan perpindahan (lokasi tidak bisa dipindahkan ke bawah keturunannya sendiri, dan perpindahan yang melebihi keempat level ditolak). Tingkat anak dihitung ulang setelah perpindahan. Penghapusan diblokir saat lokasi memiliki anak atau aset.
- **Pencabutan dan penghapusan** — pencabutan membutuhkan alasan (3–2000 karakter) dan hanya admin; mencabut aset yang sudah dicabut mengembalikan 422. Penghapusan adalah soft delete, hanya admin, dan menghapus aset dari katalog.
- **Visibilitas yang diatur per peran** — semua tiga peran dapat menelusuri katalog; **peminjam tidak pernah melihat** `lifecycle_status`, `kondisi`, `serial_number`, `tanggal_pembelian`, `harga_pembelian`, `garansi_sampai`, atau `catatan`. Kolom tersebut dicopot di lapisan resource API, tidak disembunyikan di UI. Peminjam juga tidak dapat menyaring berdasarkan kondisi.

### 7.3 Ketersediaan dan reservasi

- **Evaluasi ketersediaan** — `AvailabilityService::evaluate()` mengembalikan ketersediaan per aset plus alasan yang dapat dibaca manusia dalam Bahasa Indonesia yang mencakup pemblokiran siklus hidup, tumpang tindih reservasi, dan setiap pelanggaran kebijakan yang berlaku.
- **Batas kebijakan ditegakkan saat waktu permintaan** — durasi pinjam maksimum, durasi pinjam minimum, pemberitahuan minimum sebelum mulai, jendela pemesanan maksimum di masa depan, kuota pinjaman aktif maksimum per peminjam, dan aturan bahwa peminjam tidak dapat memesan kembali aset yang already mereka miliki.
- **Semantika interval separuh terbuka** — pinjaman yang berakhir tepat ketika pinjaman berikutnya dimulai bukan merupakan konflik.
- **Permintaan yang diminta tidak memblokir satu sama lain** — periode hanya dipesan pada waktu persetujuan.
- **Persetujuan yang kadaluarsa melepaskan periode** — pinjaman yang disetujui yang jendela pengambilannya telah lewat berhenti memblokir aset.
- **Jaminan pada tingkat database** — `loan_reservations` membawa PostgreSQL `EXCLUDE USING gist (asset_id WITH =, tstzrange(starts_at, ends_at) WITH &&)` constraint, sehingga dua persetujuan bersamaan untuk aset yang sama dan periode yang tumpang tindih tidak dapat sama-sama commit. Aplikasi menterjemahkan pelanggaran exclusion `23P01` yang dihasilkan ke pesan konflik yang sama yang akan ditampilkan kepada pengguna.
- **Endpoint pratinjau ketersediaan** — `GET /api/assets/{id}/availability` mengembalikan `requestable`, daftar `alasan`, aset, dan periode yang memblokir (mulai, selesai, status, peminjam).

### 7.4 Siklus peminjaman

- **Permintaan** — peminjam mengajukan `starts_at`, `ends_at`, tujuan opsional, dan 1–20 aset yang berbeda. Ketersediaan diperiksa ulang di dalam layanan di bawah transaksi. Reservasi **tidak** dibuat pada waktu permintaan.
- **Setujui / tolak** — operator atau admin. Persetujuan mengunci pinjaman, memeriksa ketersediaan ulang, menetapkan `approved_by`/`approved_at`, menetapkan `due_at`, dan menulis satu baris reservasi per aset. Penolakan membutuhkan alasan (3–2000 karakter).
- **Batalkan** — peminjam dapat membatalkan pinjaman `requested` miliknya sendiri, dan pinjaman `approved` miliknya sendiri hanya saat kebijakan organisasi menetapkan `allow_borrower_cancel = true`. Operator dapat membatalkan pinjaman sendiri. **Admin dapat membatalkan pinjaman siapa saja, tapi dengan alasan yang wajib.** Pembatalan menghapus baris reservasi.
- **Status yang diambil** — `is_expired` (jendela pengambilan telah lewat), `is_awaiting_pickup`, `is_overdue`, dan `days_until_due` dihitung pada waktu baca dari `pickup_window_hours` organisasi; `expired` tidak pernah ditulis ke database meskipun muncul dalam kosakata status.
- **Transisi yang sah saja** — tabel transisi adalah konstanta model, dan layanan peminjaman serta operasi menolak setiap gerakan lain dengan "Transisi dari {status} ke {target} tidak diizinkan."

### 7.5 Operasi handover (checkout, return, inspeksi)

- **Checkout memerlukan pinjaman yang disetujui** dan jendela pengambilan yang masih terbuka; pinjaman yang kadaluarsa tidak dapat diserahkan ("Jendela pengambilan sudah lewat").
- **Pengambilan kondisi per aset** — layar handover mengajukan kondisi untuk setiap item dalam pinjaman. Daftar item yang dikirim harus cocok persis dengan item pinjaman ("Daftar aset harus sama persis dengan isi loan").
- **Pintu gerbang kondisi buruk** — aset yang dicatat sebagai `poor` **memblokir** checkout dan mengirim aset ke inspeksi, meskipun ada catatan dan foto. Aset yang dicatat sebagai `unserviceable` **membatalkan** checkout dan merutekan aset ke perbaikan.
- **Atomisis** — checkout berjalan dalam transaksi; jika satu aset saja tidak siap, tidak ada yang di-checkout.
- **Pengembalian (check-in)** — mencatat kondisi setiap asset, menutup pinjaman, mencatat `returned_at`/`returned_by`, menetapkan `is_late` saat pengembalian melewati `due_at`, dan memindahkan setiap aset yang dikembalikan ke `awaiting_inspection`. Catatan kondisi sebelumnya tidak pernah dimodifikasi.
- **Inspeksi mandiri** — hanya aset di `awaiting_inspection` yang dapat diperiksa. Hasilnya diambil dari catatan kondisi terbaru: kondisi yang memblokir mengirim aset ke `under_maintenance`, jika tidak kembali ke `active`.
- **Riwayat kondisi hanya boleh ditambahkan** — ditegakkan oleh pemicu database yang menolak `UPDATE` dan `DELETE` pada `asset_condition_records`, `maintenance_logs`, dan `audit_events`.
- **Aturan bukti kondisi** — `poor` dan `unserviceable` membutuhkan catatan, dan API juga membutuhkan setidaknya satu foto; pelaporan masalah tingkat critical juga membutuhkan setidaknya satu foto. Kedua aturan ditegakkan di sisi server.

### 7.6 Masalah dan perbaikan

- **Pelaporan masalah** — setiap anggota dapat melaporkan masalah terhadap setiap aset dalam organisasi (jenis `damage`/`loss`/`other`, tingkat keparahan `low`/`medium`/`high`/`critical`, deskripsi, pinjaman terkait opsional, hingga 10 foto). Melaporkan pada aset yang dicabut ditolak.
- **Penangkatan yang diatur oleh tingkat keparahan** — tingkat keparahan hanya bisa *menaikkan* peringkat siklus aset: `medium` → `awaiting_inspection`, `high`/`critical` → `under_maintenance`. `low` tidak pernah mengubah siklus, dan keparahan tidak pernah menurunkan aset yang sudah lebih parah.
- **Alur masalah** — `open → reviewing → resolved` atau `dismissed`, dengan `reviewing → open` diizinkan. Resolusi membutuhkan catatan resolusi; penolakan membutuhkan alasan. Hanya operator dan admin yang dapat meninjau, menyelesaikan, atau menolak. Peminjam hanya melihat masalah yang mereka laporkan sendiri; manajemen melihat semua.
- **Tiket perbaikan** — dibuat dari aset (opsional terhubung ke salah satu masalahnya), satu *tiket pemblokir* per aset ("Aset ini masih punya tiket perbaikan yang belum selesai"). Prioritas default ke tingkat keparahan masalah yang terhubung, jika tidak `medium`. Pembuatan tiket memindahkan aset ke `under_maintenance`.
- **Alur tiket** — `open → assigned → in_progress → awaiting_parts | awaiting_verification → resolved`, dengan pembatalan tersedia dari sebagian besar status dan perbaikan ulang dari `awaiting_verification` kembali ke `in_progress`. Setiap transisi menulis tepat satu baris `maintenance_logs`.
- **Verifikasi dua mata** — penyelesaian memindahkan tiket ke `awaiting_verification` dan aset ke `awaiting_inspection`. Verifikasi harus dilakukan oleh orang selain penugas ("Teknisi yang mengerjakan tidak boleh memverifikasi hasilnya sendiri") dan membutuhkan kondisi yang dihasilkan. Kondisi yang memblokir gagal verifikasi dan mengembalikan aset ke perbaikan; kondisi sehat menyelesaikan tiket, mengembalikan aset ke `active`, dan dapat menutup masalah yang terhubung secara otomatis.
- **Dasbor operator** — `GET /api/operator/today` mengembalikan empat antrian: menunggu pengambilan, jatuh tempo hari ini, terlambat, dan menunggu inspeksi, masing-masing dibatasi 20 entri.

### 7.7 Pengalaman peminjam

- **Dasbor peminjam** — satu respons agregasi mengembalikan lima hitung (aktif, tertunda, segera jatuh tempo, selesai, terlambat), pinjaman aktif peminjam diurutkan oleh batas terdekat, permintaan terbaru, aset yang saat ini dapat dipinjam, dan blok meta. Segera-jatuh-tempo menggunakan `due_at` (bukan `ends_at`) dan ambang batasnya 3 hari.
- **Kalender pinjaman** — grid bulan tanpa dependensi (42 sel, dimulai Senin) dengan titik event untuk pengambilan, periode pinjaman, dan kembali, styling sementara untuk permintaan yang belum disetujui, legenda, dan daftar detail per hari. Pinjaman yang ditolak dan dibatalkan dikecualikan.
- **Pencarian katalog dan ketersediaan** — pencarian teks lengkap dengan filter kategori, lokasi, dan status, dibagi halaman 24 per halaman.
- **Pinjaman saya / laporan saya** — tab yang dikelompokkan status untuk peminjam; filter status dan tingkat keparahan untuk manajemen.
- **Pembatalan sendiri** — dengan batasan kebijakan yang sama seperti API.

### 7.8 Notifikasi, pengingat, dan audit

- **Notifikasi dalam aplikasi** disimpan dalam tabel `notifications` Laravel, selalu diatur pada pengguna yang meminta. Kunci meliputi `loan.request_pending`, `loan.requested`, `loan.approved`, `loan.rejected`, `loan.cancelled`, `loan.checked_out`, `loan.returned`, `loan.return_confirmed`, `loan.pickup_scheduled`, `loan.due_soon`, `loan.overdue`, `issue.reported`, dan `admin.announcement`.
- **Target penerima** — peminjam diberi tahu tentang pinjaman mereka sendiri; manajemen (anggota `operator` dan `admin` aktif, tanpa aktor) diberi tahu tentang permintaan, pembatalan, pengembalian, dan masalah tinggi/kritis. Pengumuman mencapai semua keanggotaan peminjam aktif.
- **Perintah pengingat** — `php artisan lending:remind-borrowers` berjalan per jam melalui `routes/console.php` dan mengirim pengingat pengambilan (12 jam sebelum batas pengambilan), pengingat segera-jatuh-tempo (3 hari sebelum `due_at`), dan pemberitahuan terlambat, dengan deduplikasi per kunci sehingga tidak ada yang dikirim dua kali.
- **Jejak audit** — setiap perubahan status mencatat baris `audit_events` dengan aktor, subjek (polimorfik), sebelum/sesudah JSONB, konteks, IP, agen pengguna, dan `X-Request-Id` yang diproparasi. Penolakan akses juga dicatat (`access_denied` dengan alasan `forbidden` atau `resource_not_found`). Penulisan audit diisolasi dalam transaksi sendiri sehingga kegagalan audit tidak pernah menyembunyikan hasil bisnis.

### 7.9 Analitik dan pelaporan

- **Dasbor admin** — hitung aset berdasarkan siklus hidup dan kondisi, hitung aset bermasalah, hitung pinjaman berdasarkan status, hitung terlambat, hitung masalah terbuka, hitung tiket terbuka, dan hitung keanggotaan berdasarkan peran.
- **Laporan utilizasi** — mengurutkan aset berdasarkan jumlah peminjaman selama periode dengan stempel waktu dipinjam terakhir, difilter secara eksplisit berdasarkan organisasi.
- **Laporan aset bermasalah** — kondisi, siklus hidup, tiket terbuka/total, dan masalah terbuka/total per aset.
- **Laporan pinjaman** — total berdasarkan status ditambah hitung terlambat untuk periode.
- **Ekspor CSV** — stream `text/csv` untuk utilizasi, masalah, dan pinjaman, dibatasi 1000 baris.
- **Pengujian anggaran kueri** — dasbor dan laporan tercakup oleh pengujian yang menyatakan jumlah maksimum perjalanan database per permintaan, melindungi dari regresi N+1.

### 7.10 Kebijakan organisasi

- **Pengaturan per organisasi** dengan `organization_id` sebagai kunci utama dan batasan tingkat kolom yang dicek di dalam database (durasi pinjam 1–90 hari, durasi minimum 1–72 jam, jendela pemesanan 1–365 hari, pemberitahuan 0–168 jam, jendela pengambilan 1–336 jam, kuota pinjam aktif 1–50, pemberitahuan perbaikan 1–90 hari).
- **Baris yang hilang kembali ke default dalam memori** — `OrganizationPolicy::resolve()` mengembalikan model default yang belum disimpan daripada menulis baris, sehingga organisasi tanpa baris kebijakan tetap memberlakukan batas default.
- **Baca/tulis hanya admin** melalui `GET`/`PATCH /api/organizations/{organization}/policy`.

---

## 8. Arsitektur Sistem

### 8.1 Topologi repositori

Lendora V2 adalah repositori dua-paket dalam satu proyek Git:

```
app/           — Vue 3 SPA (Vite dev server, /api proxy)
app/backend/   — Laravel 13 (routes/api.php, controllers, policies, services)
desain-logo/   — aset merek (logo, palet, prototipe landing)
docs/          — dokumen dan rencana
```

FE berkomunikasi ke BE melalui HTTP same-origin + cookie sesi. BE berkomunikasi ke PostgreSQL dan berkas lampiran di `storage/app/private/attachments`.

### 8.2 Alur permintaan runtime

Browser (Vue SPA) → Vite dev server :5173 (history fallback + /api proxy) → Laravel public/index.php → Middleware (AssignRequestId, web group, auth, ResolveCurrentOrganization, EnsureOrganizationContext) → Api controllers → Domain services → Models (BelongsToOrganization global scope) → PostgreSQL 17

Scheduler: `lending:remind-borrowers` per jam → Notifikasi

Keputusan arsitektur utama:
1. **Same-origin by design.** Vite proxies `/api` ke Laravel, sehingga cookie sesi dan cookie XSRF-TOKEN mengalir seperti di belakang satu origin di produksi. Tidak ada konfigurasi CORS karena tidak ada permintaan lintas-origin.
2. **Grup middleware `web` dipasang pada prefix API.** `routes/api.php` terdaftar di bawah `Route::middleware('web')->prefix('api')`, sehingga rute API mendapatkan sesi, cookie, CSRF, dan enkripsi cookie — alasan otentikasi token tidak diperlukan.
3. **Priming CSRF.** SPA memanggil `GET /api/csrf-cookie` sebelum permintaan state-changing pertama, membaca cookie `XSRF-TOKEN`, dan mengirimkannya kembali sebagai `X-XSRF-TOKEN`. Jika server menjawab 419, lapisan permintaan me-prime sekali dan memutar ulang.
4. **Controller tipis, service tebal.** Controller melakukan otorisasi, pembentukan input, dan komposisi respons. Aturan bisnis, transisi, transaksi, notifikasi, dan penulisan audit tinggal di delapan layanan di bawah `app/Services/`.
5. **Cakupan tenant ditegakkan di lapisan model.** Setiap model yang dimiliki tenant menggunakan fitur `BelongsToOrganization`, yang memasang cakupan global, mengisi `organization_id` secara otomatis, dan gagal tertutup saat tidak ada konteks yang diikat. Akses lintas-tenant mengembalikan 404 daripada bocor baris.
6. **Invarian domain ditegakkan di database jika memungkinkan.** CHECK constraint mendukung setiap kosakata status; pemicu membuat tiga tabel hanya boleh ditambahkan; constraint exclusion gist membuat double-booking tidak mungkin bahkan di bawah persetujuan bersamaan.

### 8.3 Arsitektur frontend

| Lapisan | Implementasi |
|---------|-------------|
| Routing dan guard | `src/router/index.js` — satu global `beforeEach` yang mengbootstrap sesi sekali, mengarahkan pengguna yang tidak terautentikasi ke login dengan `redirect` query, mencoba peminjam keluar dari shell admin dan manajemen keluar dari shell pengguna, dan memberlakukan `meta.roles` per rute |
| State | Satu modul reaktif tingkat modul (`src/lib/auth.js`) untuk pengguna/peran/organisasi; satu modul `ref` untuk tema; per-view `ref`/`reactive` di mana saja |
| Lapisan API | `src/lib/http.js` — `fetch`-based `apiGet/apiPost/apiPatch/apiDelete/apiBlob` dengan priming CSRF, satu percobaan 419, dan tipe `ApiError` yang membawa status HTTP, pesan, dan error validasi Laravel |
| Akses domain | Fasade tipis: `src/lib/borrower.js` untuk endpoint peminjam, plus panggilan per-view di tempat lain |
| Shell | `layouts/UserShell.vue` (peminjam: top bar, progres scroll, navigasi bawah mobile) dan `layouts/AdminShell.vue` (sidebar tetap, pemilih organisasi, drawer di bawah 1024px) |
| Desain sistem | `src/styles/tokens.css` (palete monokrom, nol radius, waktu gerak, aksen peran) + `src/styles/base.css` (reset, tipografi, lingkaran fokus, target minimum 44px, `.btn`, `.input`, `.panel`, `.link-sweep`, kill switch reduced-motion) |
| Gerak | `src/lib/motion.js` menyediakan `usePageMotion()` dengan `reveal`, `countTo`, `scrubProgress`, `parallax`, dan `ctx.revert()` otomatis saat dilepas |

---

## 9. Desain Basis Data

24 tabel dalam skema `public` (beserta `migrations` Laravel): 16 tabel domain, tabel `notifications`, dan 7 tabel framework. Semua tabel tenant membawa `organization_id` dan dilindungi oleh cakupan global.

| Tabel | Tujuan | Catatan |
|-------|--------|---------|
| `organizations` | Akar tenant | `slug` unik, `status` (`active`/`inactive`), zona waktu, mata uang, `jsonb` pengaturan |
| `organization_policies` | Aturan peminjaman per organisasi | Kunci primer adalah `organization_id`; tidak ada auto-increment id |
| `users` | Identitas otentikasi | Tidak ada kolom `role`; `status` (`pending`/`active`/`inactive`), telepon, avatar, `last_login_at`, soft delete |
| `memberships` | Gabungan User ↔ Organisasi **yang membawa peran** | Unik pada `(organization_id, user_id)`; diindeks pada `(organization_id, role)` |
| `categories` | Pengelompokan aset | Soft delete; indeks unik parsial pada `(organization_id, nama)` di antara baris hidup |
| `locations` | Lokasi penyimpanan hierarkis | `level` 1–4 dengan CHECK; `parent_id` yang merujuk dirinya sendiri; unik per induk via `COALESCE(parent_id, 0)` |
| `assets` | Unit aset fisik | Satu baris per unit fisik (tidak ada kuantitas); `search_vector` yang dihasilkan + indeks GIN; soft delete |
| `attachments` | Foto polimorfik untuk aset, catatan kondisi, masalah | Menyimpan `path`, `mime_type`, `size`, `uploaded_by`; jalur penyimpanan tidak pernah diekspos oleh API |
| `asset_condition_records` | Riwayat inspeksi kondisi | **Hanya boleh ditambahkan** (pemicu); `poor`/`unserviceable` membutuhkan catatan (CHECK); tautan ke pinjaman dan tiket |

(Penjadual lengkap tersedia di README.md bagian Database Design.)

---

## 10. Teknologi yang Digunakan

| Komponen | Teknologi | Peran |
|----------|-----------|-------|
| Frontend | Vue 3.5, Vite 8.3, Tailwind CSS 4.3, GSAP, three.js, Lucide Vue, TypeScript | SPA antarmuka pengguna |
| Backend | Laravel 13.35, PHP 8.4 | Lapisan HTTP, routing, Eloquent, validasi, policy, notifikasi, scheduler |
| Database | PostgreSQL 17 | Penyimpanan utama; `btree_gist`, `jsonb`, `timestamptz`, `tsvector`+GIN, `EXCLUDE` gist, pemicu plpgsql |
| Auth | Sesi + CSRF (hand-rolled) | Otentikasi berbasis sesi, tidak ada Sanctum/JWT |
| Penyimpanan berkas | Disk lokal | Lampiran di `storage/app/private/attachments` |
| Ujian | PHPUnit 12.5 | Pengujian backend |

---

## 11. Batasan dan Status Proyek

- Tidak ada i18n; salinan antarmuka dikodekan dalam Bahasa Indonesia.
- Tidak ada antarmuka layar seluler native.
- Tidak ada integrasi email/SMS eksternal (mail dikonfigurasi sebagai `log` secara default).
- Tidak ada SSO, barcode/QR scanning, atau pembayaran.
- Tidak ada layar tangkapan (screenshot) aplikasi di repositori saat ini.

---

## 12. Kriteria Penerimaan (Acceptance Criteria)

- [ ] Peminjam dapat mencari katalog, memeriksa ketersediaan, dan mengajukan permintaan pinjam 1–20 aset.
- [ ] Operator dapat menyetujui atau menolak permintaan; persetujuan membuat baris reservasi yang dijamin oleh constraint exclusion database.
- [ ] Handover mencatat kondisi per aset; `poor` memblokir, `unserviceable` membatalkan dan mengarah ke perbaikan.
- [ ] Pengembalian mencatat kondisi, menutup pinjaman, dan mengirim aset ke `awaiting_inspection`.
- <|open|>argument key="type":string<|sep|>Inspeksi mandiri mengembalikan aset ke `active` (sehat) atau `under_maintenance` (buruk).
- [ ] Masalah dengan keparahan `high`/`critical` mengunci aset ke `under_maintenance`.
- [ ] Tiket perbaikan mendukung verifikasi dua mata (verifikator != penugas).
- [ ] Setiap perubahan status mencatat baris `audit_events` (append-only).
- [ ] Admin dapat mengonfigurasi kebijakan organisasi dan mengekspor laporan CSV.
- [ ] Isolasi tenant fail-closed: akses lintas-tenant mengembalikan 404, tidak ada bocoran data.

---

## 13. Roadmap (V2 → V3)

- Integrasi email/SMS untuk notifikasi.
- SSO dan opsi otentikasi eksternal.
- Pemindaian kode batang/QR untuk handover.
- Aplikasi mobile-native.
- i18n (Bahasa Indonesia + Inggris).
- Pembayaran/jaminan (jika diperlukan organisasi).

---

## 14. Konversi ke PDF

Dokumen ini ditulis dalam Markdown (`docs/PRD.md`). Untuk menghasilkan PDF:

1. **Pandoc:**
   ```bash
   pandoc docs/PRD.md -o docs/PRD.pdf --pdf-engine=xelatex -V lang=id
   ```
2. **VS Code:** Ekstensi "Markdown PDF" → `Markdown PDF: Export (pdf)`.
3. **Browser:** Buka file Markdown yang sudah di-render, lalu `Print → Save as PDF`.

---

*Dokumen ini disusun berdasarkan implementasi yang ada di repositori Lendora V2 (README.md dan DESAIN-INTERNAL.md). Tidak ada fitur aspirasi yang dimasukkan; semua yang tercantum di atas sudah diimplementasi di kode.*

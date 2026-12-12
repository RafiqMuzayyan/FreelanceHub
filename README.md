# FreelanceHub

**FreelanceHub** adalah platform marketplace jasa freelance berbasis web yang menghubungkan Client dengan Freelancer. Client dapat mencari layanan, memesan jasa, berkomunikasi dengan Freelancer, menyetujui kesepakatan pekerjaan, melakukan pembayaran, memantau progres, dan memberikan ulasan. Freelancer dapat menawarkan layanan, menampilkan portofolio, menerima pesanan, mengirim hasil pekerjaan, serta menerima payout setelah pesanan selesai.

Platform ini juga menyediakan panel Admin untuk mengelola pengguna, kategori, layanan, verifikasi pembayaran, sengketa, dan payout. Pembayaran pada versi proyek ini menggunakan alur transfer yang diverifikasi Admin secara manual/simulasi, bukan integrasi payment gateway.

---

## Status Implementasi di Branch `main`

### Sudah Selesai & Terintegrasi
- **Autentikasi & Keamanan Sesi (Melgi)**
  - Registrasi (`auth/register.php`), Login (`auth/login.php`), Logout POST + CSRF (`auth/logout.php`), dan auto-timeout sesi 30 menit (`app/functions/auth.php`).
  - Guard autentikasi dan peran (`app/guards/auth-check.php`, `app/guards/role-check.php` dengan `require_role('client' | 'freelancer' | 'admin')`).
- **Modul Order & Project Workflow (Rafiq)**
  - **Detail Jasa & Order Request:** `pages/service-detail.php`, `client/order-request.php`.
  - **Daftar Pesanan & Filter:** `client/my-orders.php` (pencarian, filter status, sort tanggal) dan `freelance/incoming-orders.php` (chip filter kategori status).
  - **Detail Order Freelancer & Pembatalan 2 Arah:** `freelance/order-detail.php` dan `client/order-progress.php` (pembatalan langsung sebelum DP diverifikasi; masuk `cancellation_review` ke Admin setelah DP masuk/diverifikasi).
  - **Chat Negosiasi 2 Arah:** `client/chat-negotiation.php`, `freelance/chat-negotiation.php`, `pages/chat-messages.php`, dan auto-refresh 3 detik (`assets/js/chat-polling.js`).
  - **Agreement Form & Review:** `freelance/agreement-form.php`, `client/agreement-review.php` (versioning, batas respons 3 × 24 jam + auto-expire, validasi DP maksimal 50% live via `assets/js/agreement-form.js`, revisi Agreement tak terbatas sebelum disetujui, dan kunci permanen setelah disetujui).
  - **Update Progres & Work Preview:** `freelance/work-progress-update.php`, `client/order-progress.php` (termasuk state Overdue & Cancelled), `freelance/submit-preview.php`, `client/work-preview.php` (drag-and-drop via `assets/js/dropzone.js`, upload private di `storage/uploads/order-updates/`, download/preview aman via `pages/download-update.php`, dan modal zoom gambar).
  - **Final Deliverables (Link/URL) & Approval:** `freelance/submit-final-work.php`, `client/final-deliverables.php` (akses terkunci sebelum pelunasan Verified, terbuka setelah Verified, state Dispute beku, dan modal konfirmasi Setujui Hasil → `completed`).
  - **Revisi Minor (Maksimal 2×):** `client/revision-request.php` dan pengiriman hasil revisi dari Freelancer di `freelance/submit-final-work.php` (`app/functions/revisions.php`).
  - **Dispute & Klarifikasi:** `client/dispute.php` (`app/functions/disputes.php`, terhubung ke tabel `disputes` dan `messages.dispute_id`).
  - **Riwayat Transaksi & Rating 1×:** `client/transaction-history-rating.php` (`app/functions/reviews.php`, rating satu arah Client → Freelancer khusus order `completed`).
- **Komponen Layout & Helper Bersama**
  - `app/bootstrap.php`, `app/functions/helpers.php`, `app/includes/header.php`, `navbar.php`, `footer.php`, `logout-button.php`, `client-layout-start/end.php`, dan `freelancer-layout-start/end.php`.

### Dalam Pengerjaan / Menunggu Integrasi Tim
- **User & Marketplace (Melgi):** halaman publik (`index.php`, `explore-services.php`, `search-freelancers.php`, `freelancer-profile.php`, `about.php`, `faq.php`, `terms.php`, `privacy.php`), dashboard Client/Freelancer, serta manajemen profil, jasa, dan portofolio.
- **Payment & Admin Finance (Mamduh):** `client/dp-payment.php`, `client/dp-verification-status.php`, `client/final-payment.php`, `freelance/earnings-payout-history.php`, serta seluruh panel Admin (`admin/*.php`).

---

## Panduan Teknis & Titik Integrasi Tim

Agar integrasi antar branch tetap mulus tanpa conflict atau error:

1. **Konvensi Bootstrap & Hak Akses**
   - Setiap halaman PHP wajib diawali `require_once __DIR__ . '/../app/bootstrap.php';` (otomatis memuat `BASE_PATH`, `APP_URL`, session, `helpers.php`, `database.php`, `auth.php`, dan `check_session_timeout()`).
   - Gunakan `require_once BASE_PATH . '/app/guards/role-check.php';` lalu panggil `require_role('client')`, `require_role('freelancer')`, atau `require_role('admin')`.
   - Untuk tombol keluar, gunakan komponen POST + CSRF siap pakai:
     `require BASE_PATH . '/app/includes/logout-button.php';` (karena `auth/logout.php` menolak `GET`).
2. **Aturan `.htaccess` (Penting!)**
   - Akses HTTP langsung ke folder `app/`, `database/`, dan `storage/` diblokir (`403 Forbidden`).
   - Form `POST` sebaiknya menggunakan `action=""` pada halaman yang sama lalu memuat handler via `require_once BASE_PATH . '/app/actions/...'`.
   - File upload private disimpan di `storage/uploads/...` dan disajikan lewat endpoint PHP di `pages/` (contoh: `pages/download-update.php`).
3. **Pembagian Penyimpanan File Order**
   - **Progress Update & Work Preview:** upload file nyata (JPG/JPEG, PNG, WEBP, PDF, DOCX, ZIP; maks 20 MB) ke `storage/uploads/order-updates/order-{id}/`.
   - **Final Deliverables & Hasil Revisi:** menggunakan **Link/URL eksternal** (`http://` atau `https://`) yang disimpan di `order_updates.file_path`.
4. **Titik Sambung Modul Payment & Admin (untuk Mamduh)**
   - Tombol dari modul Order sudah mengarah ke:
     - `client/dp-payment.php?order_id={id}`
     - `client/dp-verification-status.php?order_id={id}`
     - `client/final-payment.php?order_id={id}`
   - **Saat Admin memverifikasi DP:** ubah `orders.status = 'in_progress'`, isi `work_started_at = NOW()` dan `work_deadline_at = DATE_ADD(NOW(), INTERVAL a.estimated_duration_days DAY)`.
   - **Saat Admin memverifikasi Pelunasan (Final Payment):** ubah `orders.status = 'awaiting_client_approval'` dan isi `client_approval_due_at = DATE_ADD(NOW(), INTERVAL 2 DAY)` agar link hasil final otomatis terbuka di `client/final-deliverables.php`.
   - **Koordinasi terbuka:** konfirmasikan apakah baris `payments` (tipe `dp`) dibuat saat Client menyetujui Agreement (`approve_agreement()`) atau saat Client membuka `dp-payment.php`.

---

## Teknologi

- PHP Native (Modular Procedural, `declare(strict_types=1);`, tanpa framework)
- MySQL / MariaDB
- **MySQLi OOP** (`db(): mysqli` dengan prepared statements)
- HTML, CSS (desain statis `assets/css/`), dan Vanilla JavaScript (`assets/js/`)
- Git dan GitHub untuk kolaborasi tim

---

## Setup Lokal Singkat

1. Clone repository dan pastikan berada di branch masing-masing (`git pull origin main` untuk mengambil update terbaru).
2. Import skema database dari `database/freelancehub.sql` ke MySQL/MariaDB.
3. Buat file `.env` di root proyek sesuai konfigurasi database lokal dan `APP_URL` (jangan commit `.env` ke Git).
4. Pastikan folder `storage/uploads/` dapat ditulis oleh PHP/Apache.

---

## ERD — Entity Relationship Diagram

Database dirancang menggunakan 16 tabel utama. Diagram berikut menggambarkan relasi antarentitas pada rancangan database FreelanceHub.

```mermaid
erDiagram
    USERS ||--o| FREELANCER_PROFILES : has
    USERS ||--o{ ORDERS : places_as_client
    FREELANCER_PROFILES ||--o{ ORDERS : handles
    FREELANCER_PROFILES ||--o{ SERVICES : publishes
    FREELANCER_PROFILES ||--o{ PORTFOLIOS : owns
    CATEGORIES ||--o{ SERVICES : categorizes
    SERVICES o|--o{ ORDERS : ordered_service

    ORDERS ||--o{ AGREEMENTS : has_versions
    ORDERS ||--o{ MESSAGES : contains
    USERS ||--o{ MESSAGES : sends
    DISPUTES o|--o{ MESSAGES : discussion
    ORDERS ||--o{ ORDER_UPDATES : has_updates
    ORDERS ||--o{ REVISION_REQUESTS : has_revisions
    REVISION_REQUESTS o|--o{ ORDER_UPDATES : delivered_by

    ORDERS ||--o{ PAYMENTS : has_transactions
    AGREEMENTS o|--o{ PAYMENTS : based_on
    PAYMENTS ||--o{ PAYMENT_PROOFS : has_attempts
    PAYMENTS o|--o{ PAYMENTS : refund_of

    ORDERS ||--o| DISPUTES : may_have
    ORDERS ||--o| REVIEWS : may_receive
    USERS ||--o{ REVIEWS : writes
    FREELANCER_PROFILES ||--o{ REVIEWS : receives
    USERS ||--o{ NOTIFICATIONS : receives
    ORDERS ||--o| WITHDRAWALS : generates
    FREELANCER_PROFILES ||--o{ WITHDRAWALS : receives
```

### Daftar Tabel

| No. | Tabel | Fungsi |
|---:|---|---|
| 1 | `users` | Akun Client dan Admin, status akun, serta aktivitas terakhir |
| 2 | `freelancer_profiles` | Profil Freelancer dan rekening payout utama |
| 3 | `categories` | Kategori layanan |
| 4 | `services` | Layanan yang dipublikasikan Freelancer |
| 5 | `portfolios` | Portofolio Freelancer |
| 6 | `orders` | Data pesanan, status proses, deadline, dan pembatalan |
| 7 | `agreements` | Agreement Form dan riwayat versinya |
| 8 | `messages` | Chat order dan tanggapan sengketa |
| 9 | `order_updates` | Update progres, preview, link final, dan hasil revisi |
| 10 | `revision_requests` | Permintaan revisi minor dari Client (maks. 2) |
| 11 | `payments` | DP, pelunasan, dan catatan refund |
| 12 | `payment_proofs` | Riwayat upload dan verifikasi bukti transfer |
| 13 | `disputes` | Pengajuan dan keputusan sengketa |
| 14 | `withdrawals` | Payout Freelancer dan pengelompokan batch |
| 15 | `reviews` | Rating Client kepada Freelancer |
| 16 | `notifications` | Notifikasi pengguna |

---

## Aturan Bisnis Utama

1. Satu akun reguler dapat berperan sebagai Client dan Freelancer. Pengguna baru otomatis dapat menggunakan mode Client. Profil Freelancer dibuat ketika pengguna mengaktifkan mode Freelancer.
2. Admin menggunakan tipe akun khusus (`account_type = 'admin'`) dan tidak mendaftar melalui form registrasi umum.
3. Client dan Freelancer berkomunikasi melalui chat teks yang terhubung dengan order.
4. Freelancer mengirim Agreement Form (DP > 0 dan maksimal 50% dari total). Client memiliki waktu 3 × 24 jam untuk merespons. Agreement yang disetujui terkunci permanen.
5. Setelah Agreement disetujui, Client memiliki 1 × 24 jam untuk membayar DP dan mengunggah bukti. Admin memiliki maksimal 1 × 24 jam untuk memverifikasi bukti.
6. Pengerjaan dimulai setelah DP terverifikasi. Freelancer dapat mengirim update progres, preview, dan hasil akhir.
7. Setelah preview, Client membayar sisa pembayaran. Link hasil final hanya dapat diakses setelah pelunasan diverifikasi Admin.
8. Setelah final payment terverifikasi, Client memiliki 2 hari untuk menyetujui hasil atau meminta maksimal dua revisi minor sesuai ruang lingkup Agreement. Auto-approval tidak berlaku ketika sengketa aktif.
9. Pembatalan sebelum DP diverifikasi dapat dilakukan langsung dengan alasan jelas. Pembatalan setelah DP diverifikasi masuk status `cancellation_review` untuk diputuskan Admin.
10. Sengketa ditinjau Admin berdasarkan Agreement, komunikasi, bukti pembayaran, dan hasil pekerjaan.
11. Payout Freelancer diproses setelah order selesai. Beberapa payout dapat dikelompokkan menggunakan `batch_code`.
12. Hanya Client yang dapat memberikan rating kepada Freelancer, satu kali untuk setiap order yang selesai (`completed`).

---

## Tim Pengembang

| Anggota | Username GitHub | Branch | Tanggung Jawab |
|---|---|---|---|
| Rafiq | [`RafiqMuzayyan`](https://github.com/RafiqMuzayyan) | `rafiq` | Koordinator proyek, repository, Order & Project Workflow |
| Melgi | [`Darista-alt`](https://github.com/Darista-alt) | `melgi` | User & Marketplace |
| Mamduh | [`Mamduhhh`](https://github.com/Mamduhhh) | `mamduh` | Payment & Admin Finance |

**Repository:** https://github.com/RafiqMuzayyan/FreelanceHub

### Alur Kolaborasi Git

- `main` digunakan sebagai branch utama yang berisi hasil integrasi dan perubahan yang sudah diperiksa.
- Setiap anggota bekerja pada branch masing-masing: `rafiq`, `melgi`, atau `mamduh`.
- Perubahan dari branch anggota diajukan ke `main` melalui Pull Request / proses review integrator.
- Sebelum mulai mengerjakan fitur baru, jalankan `git pull origin main` agar branch tetap sinkron.
- Hindari melakukan pekerjaan langsung pada `main`.

---

## Catatan untuk Kontributor dan AI Assistant

Sebelum mengubah atau menambahkan kode:

1. Baca README ini dan skema `database/freelancehub.sql`.
2. Pertahankan teknologi **PHP Native + MySQLi OOP (`db(): mysqli`)**; jangan menambahkan framework atau mencampur dengan PDO tanpa persetujuan tim.
3. Ikuti pembagian modul dan branch yang sudah disepakati.
4. Jangan mengubah aturan bisnis, status order, skema database, atau alur pembayaran tanpa membahasnya dengan tim.
5. Gunakan prepared statements MySQLi, validasi input, escaping output (`e()`), CSRF token untuk aksi POST penting, session yang aman, dan `require_role()` pada halaman terproteksi.
6. Jangan menyimpan password, kredensial, file `.env`, atau file upload uji coba di `storage/uploads/` ke repository.

---

**Status proyek:** Autentikasi dasar (Melgi) dan modul Order & Project Workflow (Rafiq) telah selesai dan terintegrasi di `main`. Tahap selanjutnya adalah penyelesaian modul Marketplace/Profil (Melgi) serta Payment & Admin Finance (Mamduh).

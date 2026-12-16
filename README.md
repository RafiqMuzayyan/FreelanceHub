# FreelanceHub

**FreelanceHub** adalah platform marketplace jasa freelance berbasis web yang menghubungkan **Client** dengan **Freelancer** dalam satu alur transaksi terstruktur. Client dapat menjelajahi layanan, memesan jasa, bernegosiasi lewat chat, menyetujui kesepakatan pekerjaan (*Agreement Form*), melakukan pembayaran bertahap, memantau progres, mengajukan revisi, hingga memberikan ulasan. Freelancer dapat menawarkan layanan, menampilkan portofolio, menerima pesanan, mengunggah progres & pratinjau privat, mengirim hasil akhir, serta menerima pencairan dana (*payout*).

Panel **Admin** melengkapi sistem untuk mengelola pengguna, kategori, layanan, verifikasi pembayaran manual, penyelesaian sengketa (*dispute*), tinjauan pembatalan, dan pencairan dana. Pembayaran mendukung **mekanisme hibrida**:
- **Opsi 1 (Otomatis — Simulator Lokal Offline):** Virtual Account 5 bank nasional (BCA, Mandiri, BRI, BNI, BSI) dan QRIS dinamis berbasis `qrcode.min.js` lokal tanpa koneksi internet.
- **Opsi 2 (Transfer Bank Manual + Verifikasi Admin):** Transfer ke rekening platform (**Bank Aceh Syariah** & **Bank Syariah Indonesia / BSI**) dengan kewajiban unggah bukti transfer untuk diverifikasi Admin dalam 1 × 24 jam.

> **Status Proyek:** Seluruh modul utama (**User & Marketplace**, **Order & Project Workflow**, **Payment & Admin Finance**, **Simulator VA/QRIS Offline**, **Notifikasi**, dan **Halaman Error Kustom**) telah **selesai dan terintegrasi** di branch `main`.

---

## Panduan Setup Lokal (Laragon & XAMPP)

Ikuti langkah berikut secara berurutan agar aplikasi berjalan mulus di komputer lokal (mendukung **Laragon** maupun **XAMPP**).

### 1. Siapkan Folder Proyek
Clone atau salin repository ke direktori web server:
- **Laragon:** `C:\laragon\www\FreelanceHub` (akses via `http://freelancehub.test`)
- **XAMPP:** `C:\xampp\htdocs\FreelanceHub` (akses via `http://localhost/FreelanceHub`)

### 2. Import Database (17 Tabel + Seeder)
1. Nyalakan **Apache** dan **MySQL/MariaDB** di Laragon atau XAMPP.
2. Buka **phpMyAdmin** atau **HeidiSQL**.
3. Import file skema + seeder database (`database/freelancehub.sql` atau file seeder lengkap 17 tabel `FreelanceHub_Full_17Tabel_Seeder30.sql`).
4. Skrip SQL akan otomatis membuat database `freelancehub` beserta **17 tabel InnoDB** (`utf8mb4_unicode_ci`) dan data awal (≥ 30 data per tabel).

### 3. Sesuaikan Base URL di `config/app.php`
Buka file `config/app.php` dan sesuaikan nilai **Base URL (`APP_URL`)** dengan lingkungan yang kamu gunakan:
- **Jika pakai Laragon (Virtual Host):**
  ```php
  'app_url' => 'http://freelancehub.test',
  ```
- **Jika pakai XAMPP (`localhost`):**
  ```php
  'app_url' => 'http://localhost/FreelanceHub',
  ```
Pastikan juga kredensial koneksi database (host `127.0.0.1` / `localhost`, user `root`, password kosong, database `freelancehub`) pada file `.env` atau `config/database.php` sudah sesuai dengan MySQL lokalmu.

### 4. Khusus Pengguna XAMPP — Rename `.htaccess`
File `.htaccess` bawaan di root proyek disiapkan untuk **Laragon** (`http://freelancehub.test`). Jika kamu menjalankan proyek di **XAMPP** (`http://localhost/FreelanceHub`), lakukan penukaran nama file `.htaccess` di root proyek:
1. Rename `.htaccess` menjadi `.htaccess.laragon`
2. Rename `.htaccess.xampp` menjadi `.htaccess`

*(Pengguna Laragon tidak perlu mengganti `.htaccess`, langsung pakai bawaan.)*

### 5. Pastikan Izin Folder Upload & Jalankan
- Pastikan direktori `storage/uploads/` (beserta subfolder `order-updates/` dan `payment-proofs/`) dapat ditulisi oleh PHP/Apache.
- Buka aplikasi di browser:
  - Laragon: `http://freelancehub.test`
  - XAMPP: `http://localhost/FreelanceHub`

---

## Daftar Akun Demo Utama

Seluruh akun demo bawaan dari seeder menggunakan password yang sama: **`password`**

| Peran | Nama Lengkap | Username | Email | Password |
|---|---|---|---|---|
| **Admin** | Admin FreelanceHub | `admin` | `admin@freelancehub.test` | `password` |
| **Client** | Budi Santoso | `budi.client` | `client@freelancehub.test` | `password` |
| **Freelancer & Client** | Nadia Aulia | `nadia.studio` | `nadia.studio@freelancehub.test` | `password` |
| **Freelancer & Client** | Rafiq Muzayyan | `rafiq.dev` | `rafiq.dev@freelancehub.test` | `password` |
| **Freelancer & Client** | Melgi Darista | `melgi.uiux` | `melgi.uiux@freelancehub.test` | `password` |
| **Freelancer & Client** | Mamduh Alfarizi | `mamduh.fin` | `mamduh.fin@freelancehub.test` | `password` |

> **Tips Uji Coba Cepat:** Gunakan dua browser berbeda (atau satu jendela biasa + satu *Incognito*) untuk login bersamaan sebagai **Client** (`client@freelancehub.test`) dan **Freelancer** (`nadia.studio@freelancehub.test`), lalu buka halaman simulator pembayaran di `/pages/payment-simulator.php` untuk mencoba pelunasan VA/QRIS secara instan.

---

## Fitur yang Sudah Selesai & Terintegrasi

### 1. Autentikasi, Keamanan Sesi & Halaman Error Kustom
- Registrasi (`auth/register.php`), Login (`auth/login.php`), Logout khusus `POST` + CSRF (`auth/logout.php`), dan auto-timeout sesi 30 menit (`app/functions/auth.php`).
- Guard autentikasi dan peran (`app/guards/auth-check.php`, `app/guards/role-check.php` dengan `require_role('client' | 'freelancer' | 'admin')`).
- Halaman error dinamis terintegrasi `.htaccess` (`pages/error.php`, `assets/css/error-page.css`, `assets/js/error-page.js`) untuk kode `401`, `403`, `404`, dan `500`.

### 2. User & Marketplace (Melgi)
- Halaman publik (`index.php`, `pages/explore-services.php`, `pages/search-freelancers.php`, `pages/service-detail.php`, `pages/freelancer-profile.php`, `pages/about.php`, `pages/faq.php`, `pages/terms.php`, `pages/privacy.php`).
- Dashboard Client & Freelancer, manajemen profil, aktivasi mode Freelancer, pengelolaan layanan jasa (`services`), serta galeri portofolio (`portfolios`).

### 3. Order & Project Workflow (Rafiq)
- **Order Request & Daftar Pesanan:** `client/order-request.php`, `client/my-orders.php` (cari, filter status, sort tanggal), dan `freelance/incoming-orders.php`.
- **Chat Negosiasi 2 Arah:** `client/chat-negotiation.php`, `freelance/chat-negotiation.php`, `pages/chat-messages.php` dengan auto-refresh 3 detik (`assets/js/chat-polling.js`).
- **Agreement Form & Review:** `freelance/agreement-form.php` dan `client/agreement-review.php` (versioning, batas respons 3 × 24 jam + auto-expire, validasi DP maksimal 50% secara live via `assets/js/agreement-form.js`, dan kunci permanen setelah disetujui).
- **Progres & Work Preview Privat:** `freelance/work-progress-update.php`, `client/order-progress.php`, `freelance/submit-preview.php`, `client/work-preview.php` (drag-and-drop `assets/js/dropzone.js`, upload privat maks. 20 MB di `storage/uploads/order-updates/`, dan akses aman lewat `pages/download-update.php`).
- **Final Deliverables, Revisi, Sengketa & Pembatalan 2 Arah:** `freelance/submit-final-work.php`, `client/final-deliverables.php`, `client/revision-request.php` (maks. 2× revisi minor), `client/dispute.php`, `freelance/order-detail.php`, serta riwayat transaksi & rating 1× di `client/transaction-history-rating.php`.

### 4. Payment Hibrida, Panel Admin & Notifikasi (Mamduh & Rafiq)
- **Pembayaran DP & Pelunasan Hibrida:** `client/dp-payment.php`, `client/dp-verification-status.php`, dan `client/final-payment.php`:
  - **Opsi 1 (VA & QRIS Otomatis):** Pemilihan kanal `payment_channels` (VA BCA, Mandiri, BRI, BNI, BSI & QRIS Dinamis offline via `qrcode.min.js`) yang dapat dibayar langsung di `pages/payment-simulator.php` untuk verifikasi otomatis dan perpindahan status pesanan.
  - **Opsi 2 (Transfer Bank Manual):** Instruksi transfer ke **Bank Aceh Syariah** dan **BSI** (a.n. PT FreelanceHub Indonesia) dengan unggah bukti transfer (`payment_proofs`, maks. 3 MB) dan verifikasi Admin.
- **Panel Admin & Payout:** Manajemen pengguna, kategori, layanan, verifikasi bukti transfer manual, resolusi sengketa (`client_wins` / `freelancer_wins`), tinjauan pembatalan (`cancellation_review`), riwayat *earnings/payout* (`freelance/earnings-payout-history.php`, `withdrawals`), serta notifikasi lintas peran (`notifications`).

---

## Teknologi

- **Backend:** PHP Native (Modular Procedural, `declare(strict_types=1);`, tanpa framework)
- **Database:** MySQL / MariaDB (Engine `InnoDB`, `utf8mb4_unicode_ci`)
- **Driver DB:** MySQLi OOP (`db(): mysqli` dengan 100% prepared statements)
- **Frontend:** HTML5, CSS3 (`assets/css/`), Vanilla JavaScript (`assets/js/`), dan `qrcode.min.js` lokal (*full offline*)
- **Web Server Lokal:** Apache (Laragon / XAMPP) dengan proteksi `.htaccess`
- **Kolaborasi:** Git & GitHub

---

## ERD — Entity Relationship Diagram (17 Tabel)

Database dirancang menggunakan **17 tabel utama** ternormalisasi lengkap dengan *foreign key* dan *composite unique key*.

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

    PAYMENT_CHANNELS o|--o{ PAYMENTS : used_by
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

### Daftar 17 Tabel

| No. | Tabel | Fungsi |
|---:|---|---|
| 1 | `users` | Akun Client dan Admin, status akun, serta aktivitas terakhir |
| 2 | `freelancer_profiles` | Profil Freelancer dan rekening payout utama |
| 3 | `categories` | Kategori layanan |
| 4 | `services` | Layanan yang dipublikasikan Freelancer |
| 5 | `portfolios` | Portofolio Freelancer |
| 6 | `orders` | Data pesanan, 15 status siklus hidup, deadline, dan pembatalan |
| 7 | `agreements` | Agreement Form dan riwayat versinya |
| 8 | `messages` | Chat order dan tanggapan sengketa |
| 9 | `order_updates` | Update progres, preview, link final, dan hasil revisi |
| 10 | `revision_requests` | Permintaan revisi minor dari Client (maks. 2) |
| 11 | `payment_channels` | Master kanal pembayaran (5 Bank VA, QRIS, dan Transfer Manual) |
| 12 | `payments` | DP, pelunasan, nomor VA/QRIS, dan catatan refund |
| 13 | `payment_proofs` | Riwayat upload dan verifikasi bukti transfer manual |
| 14 | `disputes` | Pengajuan dan keputusan sengketa |
| 15 | `withdrawals` | Payout Freelancer dan pengelompokan batch |
| 16 | `reviews` | Rating Client kepada Freelancer (1× per order selesai) |
| 17 | `notifications` | Notifikasi aktivitas pengguna |

---

## Aturan Bisnis Utama

1. Satu akun reguler dapat berperan sebagai Client sekaligus Freelancer. Pengguna baru otomatis aktif sebagai Client; mode Freelancer aktif setelah melengkapi `freelancer_profiles`.
2. Admin menggunakan tipe akun khusus (`account_type = 'admin'`) dan tidak dapat mendaftar melalui form registrasi publik.
3. Freelancer mengirim Agreement Form dengan ketentuan **DP > 0 dan maksimal 50%** dari total biaya. Client memiliki waktu 3 × 24 jam untuk merespons; Agreement yang disetujui terkunci permanen.
4. Setelah Agreement disetujui, Client memiliki 1 × 24 jam untuk membayar DP melalui **VA/QRIS (verifikasi otomatis via simulator)** atau **Transfer Bank Manual (Bank Aceh Syariah / BSI + wajib unggah bukti transfer, diverifikasi Admin maksimal 1 × 24 jam)**.
5. Pengerjaan dimulai setelah DP terverifikasi (`in_progress`). File progres & pratinjau disimpan privat (maks. 20 MB), sedangkan hasil akhir & revisi dikirim dalam bentuk tautan eksternal (*delivery URL*).
6. Link hasil akhir baru terbuka setelah pelunasan (*final payment*) terverifikasi. Client memiliki 2 hari untuk menyetujui hasil (`completed`) atau mengajukan maksimal **2 kali revisi minor**.
7. Pembatalan sebelum DP terverifikasi langsung mengubah status menjadi `cancelled`; pembatalan setelah DP masuk dialihkan ke `cancellation_review` untuk diputuskan Admin.
8. Sengketa (`disputed`) membekukan auto-approval dan diputuskan oleh Admin berdasarkan Agreement, chat, bukti pembayaran, dan progres kerja.
9. Payout Freelancer diproses setelah pesanan selesai (`completed`), dan Client dapat memberikan 1 kali ulasan/rating pada pesanan yang selesai.

---

## Catatan Penting untuk Pengguna & Pengembang

- **Proteksi Direktori:** Folder `app/`, `database/`, `storage/`, `.git/`, dan berkas `.env*` diblokir dari akses HTTP langsung (`403 Forbidden`). Semua berkas upload privat hanya dapat diakses melalui endpoint PHP terautentikasi (`pages/download-update.php` dan `pages/download-payment-proof.php`).
- **Standar Kode:** Pertahankan **PHP Native + MySQLi OOP (`db(): mysqli`)** dengan *prepared statements*, sanitasi output `e()`, token CSRF pada form `POST`, dan `require_role()` pada halaman terproteksi.
- **Jangan Commit File Sensitif:** Pastikan `.env` lokal dan berkas uji coba di `storage/uploads/` tidak ikut ter-commit ke Git.

---

## Tim Pengembang

Program Studi Teknik Informatika, Fakultas Teknik, **Universitas Malikussaleh** — Mata Kuliah Pemrograman Web.

| Nama Anggota | NIM | Username GitHub | Branch | Tanggung Jawab |
|---|---|---|---|---|
| **Rafiq Muzayyan Nababan** | 250170129 | [`RafiqMuzayyan`](https://github.com/RafiqMuzayyan) | `rafiq` | Koordinator, integrasi, Order & Project Workflow, ERD 17 tabel, Simulator VA/QRIS |
| **Darist Melgirona Ginting** | 250170127 | [`Darista-alt`](https://github.com/Darista-alt) | `melgi` | User, Autentikasi & Marketplace |
| **Mamduh Ihsan** | 250170145 | [`Mamduhhh`](https://github.com/Mamduhhh) | `mamduh` | Payment, Panel Admin Finance & Notifikasi |

**Repository:** [https://github.com/RafiqMuzayyan/FreelanceHub](https://github.com/RafiqMuzayyan/FreelanceHub)

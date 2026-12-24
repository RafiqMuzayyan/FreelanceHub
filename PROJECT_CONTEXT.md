# FreelanceHub — Konteks Proyek Keseluruhan

Dokumen ini adalah rangkuman konteks teknis dan bisnis **FreelanceHub** sebagai acuan tunggal bagi anggota tim maupun AI assistant saat memahami, mengembangkan, atau memperbaiki kode. Seluruh isi disusun berdasarkan struktur dan kode aktual repository.

> **Snapshot Repository:** Disusun pada **24 Desember 2026** dari branch `mamduh` di commit `b514f0d` (`Merge pull request #5 from RafiqMuzayyan/payment`). Pada saat snapshot ini dibuat, `origin/main` tercatat memiliki 5 commit lebih baru dari `main` lokal (belum di-*fetch*/di-*pull* ke branch lokal).

---

## 1. Ringkasan Proyek

**FreelanceHub** adalah platform marketplace jasa freelance berbasis web (tugas mata kuliah Pemrograman Web, Teknik Informatika, Universitas Malikussaleh) yang menghubungkan **Client**, **Freelancer**, dan **Admin** dalam satu alur transaksi terstruktur:

1. **Publik & Marketplace:** Jelajah jasa, pencarian freelancer, detail jasa, profil freelancer, portofolio, halaman info (Tentang, FAQ, Syarat, Privasi).
2. **Alur Pesanan & Proyek:** Permintaan pesanan (`order_request`), chat negosiasi 2 arah (polling 3 detik), *Agreement Form* berversi, pemantauan progres, pengiriman *work preview* privat, pengiriman hasil akhir berbasis tautan, revisi minor (maks. 2×), pengajuan pembatalan, sengketa (*dispute*), dan ulasan/rating (1× per pesanan selesai).
3. **Pembayaran Hibrida:**
   - **Opsi 1 — Otomatis (Simulator Lokal Offline):** Virtual Account (berbagai bank nasional & daerah dari tabel `payment_channels`) serta QRIS dinamis berbasis `assets/js/qrcode.min.js` lokal, diselesaikan melalui `pages/payment-simulator.php`.
   - **Opsi 2 — Transfer Bank Manual:** Transfer ke rekening platform (**Bank Aceh Syariah** & **Bank Syariah Indonesia / BSI**) dengan unggah bukti transfer (`payment_proofs`, maks. 3 MB) untuk diverifikasi oleh Admin.
4. **Panel Admin & Keuangan:** Dashboard keuangan, verifikasi bukti transfer manual, penanganan sengketa & peninjauan pembatalan, antrean refund, pencairan dana (*payout/withdrawal*) ke Freelancer dengan dukungan `batch_code`, manajemen pengguna, manajemen kategori, dan moderasi layanan.
5. **Notifikasi & Halaman Error Kustom:** Notifikasi lintas peran di tabel `notifications` (dropdown topbar + halaman riwayat) serta halaman error kustom (`401`, `403`, `404`, `500`) terintegrasi `.htaccess`.

---

## 2. Tech Stack

| Komponen | Teknologi |
|---|---|
| Backend | **PHP Native** (Modular Procedural, `declare(strict_types=1);`, tanpa framework) |
| Database | **MySQL / MariaDB** (Engine `InnoDB`, charset `utf8mb4_unicode_ci`, **17 tabel**) |
| Driver Database | **MySQLi OOP** via singleton `db(): mysqli` (`MYSQLI_REPORT_ERROR \| MYSQLI_REPORT_STRICT`, *prepared statements*) |
| Frontend | **HTML5**, **CSS3** modular (`assets/css/`), **Vanilla JavaScript** (`assets/js/`) |
| QR Code Offline | `assets/js/qrcode.min.js` (lokal, tanpa koneksi internet) |
| Web Server Lokal | **Apache** (Laragon atau XAMPP) dengan proteksi `.htaccess` |
| Version Control | **Git & GitHub** (`https://github.com/RafiqMuzayyan/FreelanceHub`) |

---

## 3. Konfigurasi Lingkungan & Setup Lokal

### A. Perbandingan Laragon vs XAMPP

| Konfigurasi | Laragon | XAMPP |
|---|---|---|
| Lokasi folder | `C:\laragon\www\FreelanceHub` (atau `d:\laragon\www\FreelanceHub`) | `C:\xampp\htdocs\FreelanceHub` |
| `base_url` di `app/config/app.php` | `'http://freelancehub.test/'` (default saat ini) | `'http://localhost/FreelanceHub'` |
| File `.htaccess` | Gunakan `.htaccess` bawaan (`RewriteBase /`, `ErrorDocument /pages/error.php?code=...`) | Tukar nama: `.htaccess` → `.htaccess.laragon`, lalu `.htaccess.xampp` → `.htaccess` (`RewriteBase /FreelanceHub/`) |

### B. Variabel `.env` (berdasarkan `.env.example`)

```env
APP_NAME=FreelanceHub
APP_ENV=local

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=freelancehub
DB_USER=root
DB_PASS=""
```

`app/config/database.php` wajib membaca 5 key: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` menggunakan `parse_ini_file()`.

### C. File Konfigurasi Inti (`app/bootstrap.php`)

Urutan inisialisasi setiap request:
1. Mendefinisikan `BASE_PATH`, memuat `app/config/app.php`.
2. Mendefinisikan konstanta `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` (tanpa trailing slash).
3. Mengatur timezone (`Asia/Jakarta`), `error_reporting(E_ALL)`, `display_errors` sesuai `APP_DEBUG`.
4. Memulai PHP session (`session_start()`).
5. Memuat berurutan:
   - `app/functions/helpers.php`
   - `app/config/database.php`
   - `app/functions/auth.php`
   - `app/functions/notification.php`
6. Menjalankan `check_session_timeout()` (timeout tidak aktif **30 menit / 1800 detik**).

### D. Database
- File skema + seeder: `database/freelancehub.sql` (**1.177 baris**, **17 tabel**, seed awal dengan password semua akun demo: **`password`**).
- Note: Skrip diawali `DROP DATABASE IF EXISTS freelancehub;` sehingga akan menimpa database lokal yang sudah ada saat di-import ulang.

---

## 4. Struktur Folder & Peta File

> Catatan penting: Nama folder untuk workspace Freelancer adalah **`freelance/`** (bukan `freelancer/`), sedangkan folder action-nya adalah **`app/actions/freelancer/`**.

```text
FreelanceHub/
├── .env / .env.example / .gitignore
├── .htaccess                  # Aturan Apache untuk Laragon (RewriteBase /)
├── .htaccess.xampp            # Aturan Apache untuk XAMPP (RewriteBase /FreelanceHub/)
├── index.php                  # Landing page publik
├── README.md
├── PROJECT_CONTEXT.md         # Dokumen ini
│
├── admin/                     # Halaman Panel Admin (require_role('admin'))
│   ├── dashboard.php          # Dashboard keuangan & ringkasan platform
│   ├── payments.php           # Verifikasi & penolakan bukti pembayaran manual
│   ├── disputes.php           # Sengketa, peninjauan pembatalan, & antrean refund
│   ├── withdrawals.php        # Payout Freelancer (dukungan batch_code)
│   ├── users.php              # Kelola pengguna (status aktif/suspended)
│   ├── categories.php         # CRUD kategori layanan
│   └── services.php           # Moderasi layanan
│
├── auth/                      # Autentikasi publik
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── client/                    # Halaman Client Workspace (require_role('client'))
│   ├── dashboard.php
│   ├── profile.php
│   ├── my-orders.php
│   ├── order-request.php
│   ├── chat-negotiation.php
│   ├── agreement-review.php
│   ├── dp-payment.php
│   ├── dp-verification-status.php
│   ├── order-progress.php
│   ├── work-preview.php
│   ├── final-payment.php
│   ├── final-deliverables.php
│   ├── revision-request.php
│   ├── dispute.php
│   └── transaction-history-rating.php
│
├── freelance/                 # Halaman Freelancer Workspace (require_role('freelancer'))
│   ├── dashboard.php
│   ├── profile-management.php # Sekaligus tempat aktivasi Mode Freelancer
│   ├── my-services.php
│   ├── create-edit-service.php
│   ├── portfolio-management.php
│   ├── incoming-orders.php
│   ├── order-detail.php
│   ├── chat-negotiation.php
│   ├── agreement-form.php
│   ├── work-progress-update.php
│   ├── submit-preview.php
│   ├── submit-final-work.php
│   └── earnings-payout-history.php
│
├── pages/                     # Halaman publik, endpoint file privat, polling, & simulator
│   ├── explore-services.php
│   ├── search-freelancers.php
│   ├── service-detail.php
│   ├── freelancer-profile.php
│   ├── notifications.php
│   ├── payment-simulator.php  # Simulator pembayaran VA & QRIS lokal (offline)
│   ├── error.php              # Halaman error kustom (401, 403, 404, 500) + mode JSON
│   ├── chat-messages.php      # Endpoint AJAX polling chat
│   ├── avatar.php             # Endpoint file avatar
│   ├── service-cover.php      # Endpoint cover layanan
│   ├── portfolio-image.php    # Endpoint gambar portofolio
│   ├── download-update.php    # Endpoint file privat order_updates (auth required)
│   ├── download-payment-proof.php # Endpoint file privat bukti transfer (auth required)
│   ├── about.php
│   ├── faq.php
│   ├── terms.php
│   └── privacy.php
│
├── app/
│   ├── bootstrap.php
│   ├── config/
│   │   ├── app.php
│   │   └── database.php
│   ├── guards/
│   │   ├── auth-check.php     # Redirect ke auth/login.php jika belum login
│   │   └── role-check.php     # Fungsi require_role('client'|'freelancer'|'admin')
│   ├── includes/
│   │   ├── header.php / footer.php / navbar.php / logout-button.php
│   │   ├── admin-layout-start.php / admin-layout-end.php
│   │   ├── client-layout-start.php / client-layout-end.php
│   │   ├── freelancer-layout-start.php / freelancer-layout-end.php
│   │   ├── notification-dropdown.php
│   │   └── payment-va-qris-box.php
│   ├── actions/               # Endpoint handler POST (PRG + CSRF)
│   │   ├── send-chat.php
│   │   ├── auth/              # login.php, logout.php, register.php
│   │   ├── client/            # create-order, respond-agreement, approve-final,
│   │   │                      # request-revision, request-cancellation, open-dispute, submit-review
│   │   ├── freelancer/        # send-agreement, add-progress-update, submit-preview,
│   │   │                      # submit-final, deliver-revision, request-cancellation
│   │   ├── payment/           # upload-proof.php, mark-notification-read.php
│   │   └── admin/             # verify-payment, resolve-dispute, decide-cancellation,
│   │                          # process-refund, process-withdrawal, manage-user,
│   │                          # manage-category, moderate-service
│   └── functions/             # Logika bisnis & query database (pola query + *-helpers)
│       ├── helpers.php        # e(), app_url(), redirect(), is_logged_in(), abort_forbidden(), f()
│       ├── auth.php           # CSRF, flash, find user, login/logout, session timeout
│       ├── notification.php   # create_notification(), notify_all_admins(), query notifikasi
│       ├── dashboard.php
│       ├── profile.php
│       ├── marketplace.php
│       ├── services.php
│       ├── portfolios.php
│       ├── reviews.php
│       ├── orders.php / order-helpers.php
│       ├── agreements.php
│       ├── messages.php
│       ├── order-updates.php
│       ├── revisions.php
│       ├── disputes.php
│       ├── payment.php / payment-helpers.php / payment-simulator.php
│       ├── withdrawal.php / withdrawal-helpers.php
│       ├── admin-finance.php
│       ├── admin-dispute.php / admin-dispute-helpers.php
│       └── admin-management.php / admin-management-helpers.php
│
├── assets/
│   ├── css/                   # tokens, reset, base, typography, layout, components,
│   │                          # forms, dashboard, public, responsive, error-page
│   ├── js/                    # ui, agreement-form, chat-polling, dropzone,
│   │                          # error-page, qrcode.min
│   └── images/                # icon.png, avatars/, portfolio/, services/, placeholders/
│
├── database/
│   └── freelancehub.sql       # Skema 17 tabel + seeder
│
└── storage/
    ├── logs/.gitkeep
    └── uploads/               # File upload (avatars, services, portfolios, order-updates, payment-proofs)
```

---

## 5. Pembagian Modul & Tim

| Anggota | NIM | GitHub | Branch | Fokus Modul |
|---|---|---|---|---|
| **Rafiq Muzayyan Nababan** | 250170129 | `RafiqMuzayyan` | `rafiq` | Koordinator, integrasi, Order & Project Workflow, ERD 17 tabel, Simulator VA/QRIS |
| **Darist Melgirona Ginting** | 250170127 | `Darista-alt` | `melgi` | User, Autentikasi, & Marketplace |
| **Mamduh Ihsan** | 250170145 | `Mamduhhh` | `mamduh` | Payment, Panel Admin Finance, Notifikasi, & Admin Management (pengguna, kategori, moderasi layanan) |

---

## 6. Sistem Peran, Autentikasi & Keamanan

### A. Model Akun & Guard
- `users.account_type` bernilai `'user'` atau `'admin'`.
- Setiap akun `'user'` otomatis memiliki akses **Client**. Mode **Freelancer** aktif setelah barisnya ada di tabel `freelancer_profiles` (jika belum ada, `require_role('freelancer')` mengarahkan user ke `freelance/profile-management.php` dengan flash info).
- Akun `'admin'` khusus untuk Panel Admin (`admin/*`) dan tidak dibuat lewat registrasi publik.
- `app/guards/auth-check.php`: memastikan user sudah login (`is_logged_in()`), jika tidak → `redirect('auth/login.php')`.
- `app/guards/role-check.php`: menyediakan `require_role('client' | 'freelancer' | 'admin')`. Akun `'admin'` ditolak di route `'client'`/`'freelancer'`, dan akun `'user'` ditolak di route `'admin'` (`abort_forbidden()`).

### B. Mekanisme Keamanan Utama
- **Password:** `password_hash()` / `password_verify()` (bcrypt pada seeder).
- **CSRF Token:** `csrf_token()` & `verify_csrf_token()` (`hash_equals`) di `app/functions/auth.php` untuk request `POST`.
- **Session Hygiene:** `session_regenerate_id(true)` saat login, cookie dibersihkan saat logout, dan auto-logout setelah 30 menit tidak aktif.
- **Anti-XSS:** Semua output HTML wajib dibungkus `e(...)` (`htmlspecialchars` dengan `ENT_QUOTES | ENT_SUBSTITUTE`, `UTF-8`).
- **Anti-SQL Injection:** Query dinamis menggunakan *prepared statements* MySQLi OOP (`db()->prepare(...)` + `bind_param()`).
- **Proteksi Direktori (`.htaccess`):**
  - `Options -Indexes`.
  - Memblokir akses langsung ke `.env*` dan `.gitignore` (`Require all denied`).
  - Mengarahkan `app/`, `database/`, `storage/`, `.git/`, serta direktori tanpa `index.php` (seperti `/admin/`, `/client/`, `/freelance/`) ke `pages/error.php?code=403`.
  - Mengarahkan URL tidak ditemukan ke `pages/error.php?code=404`.
- **Akses File Privat:** Semua file upload di `storage/uploads/` tidak diakses langsung lewat URL publik, melainkan dilayani melalui endpoint PHP yang memverifikasi path (`realpath` + `str_starts_with`) dan hak akses (`download-update.php`, `download-payment-proof.php`, `avatar.php`, `service-cover.php`, `portfolio-image.php`).

---

## 7. Skema Database & ERD (17 Tabel)

Engine seluruh tabel: `InnoDB`, charset `utf8mb4_unicode_ci`, PK `BIGINT UNSIGNED`.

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

    ORDERS ||--o| DISPUTES : may_have
    ORDERS ||--o| REVIEWS : may_receive
    USERS ||--o{ REVIEWS : writes
    FREELANCER_PROFILES ||--o{ REVIEWS : receives
    USERS ||--o{ NOTIFICATIONS : receives
    ORDERS ||--o| WITHDRAWALS : generates
    FREELANCER_PROFILES ||--o{ WITHDRAWALS : receives
```

### Ringkasan Tabel & Constraint Penting

| No | Tabel | Fungsi Utama | Unique / Constraint Penting |
|---:|---|---|---|
| 1 | `users` | Akun `'user'` & `'admin'`, status `'active'/'suspended'` | `uq_users_username`, `uq_users_email` |
| 2 | `freelancer_profiles` | Profil publik Freelancer & rekening payout utama | PK sekaligus FK `user_id -> users.id` |
| 3 | `categories` | Master kategori layanan | `uq_categories_name`, `uq_categories_slug` |
| 4 | `services` | Layanan Freelancer (`'active'/'inactive'/'removed'`) | `uq_services_slug` |
| 5 | `portfolios` | Portofolio karya Freelancer | FK `freelancer_id -> freelancer_profiles.user_id` |
| 6 | `orders` | Pesanan, 15 status siklus hidup, deadline, & data pembatalan | `uq_orders_order_code`, `uq_orders_parties (id, client_id, freelancer_id)` |
| 7 | `agreements` | Agreement Form & riwayat versi | `uq_agreements_order_version (order_id, version_no)` |
| 8 | `disputes` | Pengajuan & keputusan sengketa (`'client_wins'/'freelancer_wins'`) | `uq_disputes_order`, `uq_disputes_id_order (id, order_id)` |
| 9 | `messages` | Pesan chat (`'chat'`) & tanggapan sengketa (`'dispute_response'`) | Composite FK `(dispute_id, order_id) -> disputes(id, order_id)` |
| 10 | `order_updates` | Log progres, preview, link final, & hasil revisi | ENUM `update_type`: `'progress'/'preview'/'final'/'revision_delivery'` |
| 11 | `revision_requests` | Permintaan revisi minor (maks. 2 per order) | `uq_revision_order_number (order_id, request_number)` |
| 12 | `payment_channels` | Master kanal pembayaran (`'virtual_account'/'qris'/'manual_transfer'`) | `uq_payment_channels_code`; seed awal memuat 15+ kanal termasuk BCA, Mandiri, BRI, BNI, BSI, QRIS, Permata, CIMB, Danamon, BTN, OCBC, Maybank, Panin, BJB, Bank Aceh Syariah |
| 13 | `payments` | Tagihan DP/final, referensi VA/QRIS, verifikasi, & **data refund** | `uq_payments_order_type (order_id, payment_type)`, `uq_payments_reference`, `uq_payments_va_number`; ENUM provider `'simulator'/'manual'/'midtrans'` |
| 14 | `payment_proofs` | Riwayat unggah & review bukti transfer manual | ENUM `status`: `'pending'/'approved'/'rejected'` |
| 15 | `withdrawals` | Payout Freelancer & pengelompokan batch | `uq_withdrawals_order`; ENUM `status`: `'pending'/'processing'/'paid'/'failed'` |
| 16 | `reviews` | Rating & komentar Client untuk Freelancer (1× per order) | `uq_reviews_order`, composite FK `(order_id, client_id, freelancer_id) -> orders` |
| 17 | `notifications` | Notifikasi aktivitas per user | Index `(user_id, read_at)` |

> **Catatan:** Refund **tidak** disimpan di tabel terpisah, melainkan sebagai kolom `refund_amount`, `refund_status` (`'none'/'pending'/'processed'`), `refund_reason`, `refund_processed_by`, `refund_processed_at` langsung pada tabel `payments`.

---

## 8. Siklus Hidup Pesanan & Aturan Bisnis Utama

### 15 Status `orders.status`

| ENUM | Label UI (`order-helpers.php`) | Badge CSS |
|---|---|---|
| `negotiation` | Negosiasi | `badge` |
| `waiting_agreement` | Menunggu Agreement | `badge badge-warning` |
| `awaiting_dp_payment` | Menunggu Pembayaran DP | `badge badge-warning` |
| `dp_verification` | Verifikasi DP | `badge badge-warning` |
| `in_progress` | Sedang Dikerjakan | `badge badge-primary` |
| `preview_submitted` | Preview Dikirim | `badge badge-primary` |
| `awaiting_final_payment` | Menunggu Pelunasan | `badge badge-warning` |
| `final_verification` | Verifikasi Pelunasan | `badge badge-warning` |
| `awaiting_client_approval` | Menunggu Persetujuan Client | `badge badge-primary` |
| `revision_requested` | Revisi Diminta | `badge badge-warning` |
| `disputed` | Dalam Sengketa | `badge badge-danger` |
| `overdue` | Melewati Deadline | `badge badge-danger` |
| `cancellation_review` | Peninjauan Pembatalan | `badge badge-warning` |
| `completed` | Selesai | `badge badge-success` |
| `cancelled` | Dibatalkan | `badge badge-danger` |

### Alur Transaksi Inti
1. **Order & Negosiasi:** Client membuat order dari layanan → status `negotiation`, lalu negosiasi lewat chat (`chat-polling.js` refresh tiap 3 detik).
2. **Agreement Form:** Freelancer mengirim Agreement dengan ketentuan **DP > 0 dan maksimal 50%** dari `total_amount`. Client punya batas waktu **3 × 24 jam** untuk merespons. Agreement yang disetujui terkunci permanen; status order → `awaiting_dp_payment`.
3. **Pembayaran DP (24 jam):**
   - **VA / QRIS (`payment_provider = 'simulator'`):** `assign_payment_channel_and_generate()` membuat `payment_reference` (`FH-DP-XXXX-YY` / `FH-FN-XXXX-YY`) serta `va_number` atau `qr_payload` menuju `pages/payment-simulator.php`. Saat dibayar di simulator, pembayaran terverifikasi otomatis dan order lanjut ke `in_progress`.
   - **Transfer Manual (`payment_provider = 'manual'`):** Rekening platform resmi di `get_platform_bank_accounts()` (**Bank Aceh Syariah** `010-01-99-004429-1` & **BSI** `718-8822-991`, a.n. `PT FreelanceHub Indonesia`). Client mengunggah bukti transfer (`payment_proofs`, maks. **3 MB**, format `JPG/PNG/WEBP/PDF`), status order → `dp_verification`, diverifikasi Admin dalam 1 × 24 jam.
4. **Pengerjaan & Preview:** Freelancer mengunggah update progres dan *work preview* privat (maks. 20 MB di `storage/uploads/order-updates/`).
5. **Pelunasan (*Final Payment*):** Setelah preview dikirim, Client melunasi sisa tagihan (`awaiting_final_payment` → `final_verification` jika manual / langsung terverifikasi jika simulator). Tautan hasil akhir baru terbuka setelah lunas.
6. **Approval / Revisi / Selesai:** Client memiliki **2 hari** untuk menyetujui (`completed`) atau mengajukan maksimal **2 kali revisi minor** (`revision_requested`). Setelah `completed`, Freelancer berhak mendapat `withdrawals` (payout) dan Client dapat mengirim 1× ulasan (`reviews`).
7. **Pembatalan & Sengketa:**
   - Pembatalan sebelum DP terverifikasi langsung → `cancelled`.
   - Pembatalan setelah DP masuk → `cancellation_review` untuk diputuskan Admin (beserta alur refund bila disetujui).
   - Sengketa (`disputed`) membekukan auto-approval hingga diputuskan Admin (`client_wins` atau `freelancer_wins`).

---

## 9. Pemetaan Path Upload (`storage/uploads/`)

| Subfolder | Kegunaan | Endpoint Penyaji |
|---|---|---|
| `storage/uploads/avatars/` | Foto profil user | `pages/avatar.php` |
| `storage/uploads/services/` | Cover gambar layanan | `pages/service-cover.php` |
| `storage/uploads/portfolios/` | Gambar portofolio Freelancer | `pages/portfolio-image.php` |
| `storage/uploads/order-updates/order-{id}/` | File progres & preview privat | `pages/download-update.php` |
| `storage/uploads/payment-proofs/order-{id}/` | Bukti transfer DP / pelunasan privat (maks. 3 MB, JPG/PNG/WEBP/PDF) | `pages/download-payment-proof.php` |

---

## 10. Design System (`assets/css/tokens.css`)

- **Gaya Visual:** Editorial minimalis, bersih, hangat, **tanpa gradien** (*zero gradient*), bayangan minimal.
- **Tipografi:** Font utama `Manrope, Arial, sans-serif` (skala `xs` 12px s.d. `4xl` 38px).
- **Palet Warna Resmi:**
  - Background utama `--color-bg`: `#F9F8F6`
  - Sekunder `--color-secondary`: `#EFE9E3`
  - Border `--color-border`: `#D9CFC7`
  - Aksen `--color-accent`: `#C9B59C`
  - Primary `--color-primary`: `#4F5A46` (hover `#3F4937`, tint `#EEF1EB`)
  - Teks `--color-text`: `#292724`, Muted `--color-muted`: `#7D776F`, Surface `--color-surface`: `#FFFFFF`
  - Semantik: Success `#52765B` (`#ECF2ED`), Warning `#B98745` (`#F8F1E5`), Danger `#B85B50` (`#F8ECEA`), Neutral `#F3EFEA`.
- **Dimensi & Radius:** `--container-max: 1272px`, `--navbar-height: 76px`, `--sidebar-width: 264px`, `--radius-card: 16px`, `--radius-control: 10px`, `--radius-sm: 8px`, `--radius-pill: 9999px`.
- **Layout Workspace:** Menggunakan pasangan `*-layout-start.php` dan `*-layout-end.php` untuk `admin`, `client`, dan `freelance` dengan sidebar drawer responsif + topbar berisi dropdown notifikasi dan switcher role (khusus Client/Freelancer).
- **Catatan CSS `reset.css`:** Jika elemen SVG bertumpuk vertikal dengan teks dalam baris/badge, pastikan wrapper-nya memakai `inline-flex` (`align-items: center;`).

---

## 11. Konvensi Kode untuk Tim & AI

1. **Pure PHP Native Modular Procedural** — semua file PHP diawali `<?php` dan `declare(strict_types=1);`.
2. **Pemisahan Pure Helper vs Query DB:** Pola yang sudah dipakai di repo ini:
   - `*-helpers.php` (`order-helpers.php`, `payment-helpers.php`, `withdrawal-helpers.php`, `admin-dispute-helpers.php`, `admin-management-helpers.php`): formatting label, class badge, validasi file/input, daftar tombol aksi.
   - File pasangannya (`orders.php`, `payment.php`, `withdrawal.php`, `admin-dispute.php`, `admin-management.php`): query database MySQLi (`db()->prepare(...)`) dan transaksi.
3. **Pola Action PRG:** Semua mutasi state lewat `app/actions/...` menggunakan `POST`, verifikasi CSRF (`verify_csrf_token()`), simpan pesan ke `set_flash()`, lalu `redirect(...)`.
4. **Sanitasi & Guard:**
   - Wajib `e()` untuk output HTML dinamis.
   - Wajib `require_role('client' | 'freelancer' | 'admin')` di setiap halaman/action workspace.
5. **Kolaborasi Branch:** Jangan mengubah file milik modul anggota lain tanpa koordinasi. Jangan pernah meng-commit `.env` atau file upload uji coba di `storage/uploads/`.
6. **Bahasa UI:** Seluruh teks antarmuka, label status, flash message, dan komentar bisnis menggunakan **Bahasa Indonesia**.

---

## 12. Akun Demo Utama (Seeder)

Seluruh akun demo bawaan `database/freelancehub.sql` memakai password: **`password`**

| Peran | Nama | Username | Email |
|---|---|---|---|
| Admin | Admin FreelanceHub | `admin` | `admin@freelancehub.test` |
| Freelancer & Client | Nadia Aulia | `nadia.studio` | `nadia.studio@freelancehub.test` |
| Freelancer & Client | Rafiq Muzayyan | `rafiq.dev` | `rafiq.dev@freelancehub.test` |
| Freelancer & Client | Melgi Darista | `melgi.uiux` | `melgi.uiux@freelancehub.test` |
| Freelancer & Client | Mamduh Alfarizi | `mamduh.fin` | `mamduh.fin@freelancehub.test` |
| Freelancer & Client | Farhan Pratama | `farhan.code` | `farhan.code@freelancehub.test` |

---

## 13. Catatan Teknis Penting (Kondisi Aktual Codebase)

Hal-hal berikut penting diketahui agar tidak salah asumsi saat debugging atau menambah fitur:

1. **Sinkronisasi Branch:** Pada saat dokumen ini dibuat, `main` lokal tertinggal 5 commit dari `origin/main`, dan `mamduh` menunjuk ke `b514f0d`. Jalankan `git fetch` dan cek `git log` sebelum memulai fitur besar baru.
2. **Error Handling PHP vs Apache:**
   - `.htaccess` (Laragon) dan `.htaccess.xampp` (XAMPP) sudah mengarahkan HTTP `401`, `403`, `404`, `500`, folder internal, dan direktori tanpa `index.php` ke halaman kustom `pages/error.php` (dengan `assets/css/error-page.css` dan `assets/js/error-page.js`).
   - Namun, pada `app/functions/helpers.php` di commit ini, `abort_forbidden()` masih mengembalikan teks polos `exit('403 - Forbidden')`, dan `app/bootstrap.php` belum mendaftarkan global exception/fatal handler untuk merender `pages/error.php?code=500`.
3. **Topbar Avatar Hardcoded:** Pada `admin-layout-start.php`, `client-layout-start.php`, dan `freelancer-layout-start.php`, variabel `$topbarAvatarUrl` sudah dihitung dari database, tetapi tag `<img>` di topbar saat ini masih menampilkan SVG statis (`admin.svg`, `rafiq.svg`, `nadia.svg`).
4. **Data Kanal Pembayaran:** `README.md` menyebut 5 bank VA + QRIS, sedangkan `database/freelancehub.sql` sebenarnya sudah men-seed lebih banyak kanal (`payment_channels` memiliki 15+ entri termasuk Permata, CIMB, Danamon, BTN, OCBC, Maybank, Panin, BJB, dan Bank Aceh Syariah).
5. **Dokumentasi Path Config di README:** `README.md` menulis `config/app.php` dan `config/database.php`, sedangkan lokasi aktualnya adalah `app/config/app.php` dan `app/config/database.php`.
6. **File yang Tidak Terlacak di `README.md`:** Pastikan selalu mengacu ke struktur folder aktual (`freelance/` untuk halaman view, `app/actions/freelancer/` untuk handler POST).

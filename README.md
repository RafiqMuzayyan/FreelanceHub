# FreelanceHub

**FreelanceHub** adalah platform marketplace jasa freelance berbasis web yang menghubungkan Client dengan Freelancer. Client dapat mencari layanan, memesan jasa, berkomunikasi dengan Freelancer, menyetujui kesepakatan pekerjaan, melakukan pembayaran, memantau progres, dan memberikan ulasan. Freelancer dapat menawarkan layanan, menampilkan portofolio, menerima pesanan, mengirim hasil pekerjaan, serta menerima payout setelah pesanan selesai.

Platform ini juga menyediakan panel Admin untuk mengelola pengguna, kategori, layanan, verifikasi pembayaran, sengketa, dan payout. Pembayaran pada versi proyek ini menggunakan alur transfer yang diverifikasi Admin secara manual/simulasi, bukan integrasi payment gateway.

## Gambaran Fitur

- **Pengguna:** registrasi, login, profil, serta pengelolaan mode Client dan Freelancer dalam satu akun reguler.
- **Marketplace:** daftar layanan, kategori, pencarian, filter, profil Freelancer, dan portofolio.
- **Pemesanan:** permintaan order, komunikasi, Agreement Form, persetujuan, dan deadline.
- **Pengerjaan:** update progres, preview, hasil akhir, dan maksimal dua revisi minor sesuai kesepakatan.
- **Pembayaran:** DP, pelunasan, upload bukti transfer, verifikasi Admin, dan refund sesuai keputusan.
- **Sengketa:** pengajuan sengketa dan keputusan Admin berdasarkan Agreement, chat, bukti pembayaran, serta hasil pekerjaan.
- **Payout dan ulasan:** pencatatan payout Freelancer dan rating dari Client setelah order selesai.
- **Admin:** pengelolaan akun, kategori, layanan, pembayaran, sengketa, serta payout.

## Teknologi

- PHP Native (tanpa framework)
- MySQL
- PDO untuk akses database
- HTML, CSS, dan JavaScript
- Git dan GitHub untuk kolaborasi tim

> Arsitektur backend yang direncanakan adalah PHP Native modular/procedural. Halaman website dipisahkan dari pemrosesan aplikasi. Struktur dan implementasi dapat dikembangkan berdasarkan kesepakatan tim.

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
| 1 | `users` | Akun Client dan Admin, status akun, serta mode aktif |
| 2 | `freelancer_profiles` | Profil Freelancer dan rekening payout utama |
| 3 | `categories` | Kategori layanan |
| 4 | `services` | Layanan yang dipublikasikan Freelancer |
| 5 | `portfolios` | Portofolio Freelancer |
| 6 | `orders` | Data pesanan, status proses, deadline, dan pembatalan |
| 7 | `agreements` | Agreement Form dan riwayat versinya |
| 8 | `messages` | Chat order dan tanggapan sengketa |
| 9 | `order_updates` | Update progres, preview, file final, dan hasil revisi |
| 10 | `revision_requests` | Permintaan revisi dari Client |
| 11 | `payments` | DP, pelunasan, dan catatan refund |
| 12 | `payment_proofs` | Riwayat upload dan verifikasi bukti transfer |
| 13 | `disputes` | Pengajuan dan keputusan sengketa |
| 14 | `withdrawals` | Payout Freelancer dan pengelompokan batch |
| 15 | `reviews` | Rating Client kepada Freelancer |
| 16 | `notifications` | Notifikasi pengguna |

> **Catatan:** ERD ini merupakan rancangan awal yang menjadi dasar implementasi. Perubahan atribut, relasi, atau aturan transaksi perlu dibahas dan disepakati bersama tim sebelum diterapkan pada database.

## Aturan Bisnis Utama

1. Satu akun reguler dapat berperan sebagai Client dan Freelancer. Pengguna baru otomatis dapat menggunakan mode Client. Profil Freelancer dibuat ketika pengguna mengaktifkan mode Freelancer.
2. Admin menggunakan tipe akun khusus dan tidak mendaftar melalui form registrasi umum.
3. Client dan Freelancer berkomunikasi melalui chat teks yang terhubung dengan order.
4. Freelancer mengirim Agreement Form. Client memiliki waktu 3 x 24 jam untuk merespons. Agreement yang disetujui terkunci.
5. Setelah Agreement disetujui, Client memiliki 1 x 24 jam untuk membayar DP dan mengunggah bukti. Admin memiliki maksimal 1 x 24 jam untuk memverifikasi bukti.
6. Pengerjaan dimulai setelah DP terverifikasi. Freelancer dapat mengirim update progres, preview, dan hasil akhir.
7. Setelah preview, Client membayar sisa pembayaran. File final hanya dapat diakses setelah pelunasan diverifikasi Admin.
8. Setelah final payment terverifikasi, Client memiliki 2 hari untuk menyetujui hasil atau meminta maksimal dua revisi minor sesuai ruang lingkup Agreement. Auto-approval tidak berlaku ketika sengketa aktif.
9. Pembatalan setelah DP terverifikasi harus mengikuti aturan pembatalan dan keputusan Admin. Refund mengikuti bukti pekerjaan dan ketentuan yang disepakati.
10. Sengketa ditinjau Admin berdasarkan Agreement, komunikasi, bukti pembayaran, dan hasil pekerjaan.
11. Payout Freelancer diproses setelah order selesai. Beberapa payout dapat dikelompokkan menggunakan `batch_code`.
12. Hanya Client yang dapat memberikan rating kepada Freelancer, satu kali untuk setiap order yang selesai.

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
- Perubahan dari branch anggota diajukan ke `main` melalui Pull Request.
- Sebelum merge, perubahan diperiksa dan diuji untuk mengurangi konflik serta menjaga konsistensi aplikasi.
- Hindari melakukan pekerjaan langsung pada `main`.

## Catatan untuk Kontributor dan AI Assistant

Sebelum mengubah atau menambahkan kode:

1. Baca README ini dan dokumen rancangan proyek yang relevan.
2. Pertahankan teknologi PHP Native + MySQL + PDO; jangan menambahkan framework tanpa persetujuan tim.
3. Ikuti pembagian modul dan branch yang sudah disepakati.
4. Jangan mengubah aturan bisnis, status order, skema database, atau alur pembayaran tanpa membahasnya dengan tim.
5. Jangan menambahkan fitur baru yang belum disetujui.
6. Gunakan prepared statements PDO, validasi input, escaping output, session yang aman, dan pemeriksaan hak akses pada proses yang sesuai.
7. Jangan menyimpan password, kredensial, atau file `.env` ke repository.

---

**Status proyek:** pengembangan backend dan integrasi database dilakukan secara bertahap berdasarkan rancangan serta kesepakatan tim.

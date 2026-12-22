# KantinFlow

**Perancangan dan Implementasi Sistem Informasi Penjualan serta Pengelolaan Persediaan Barang pada Kantin Kampus Berbasis Web.**

Aplikasi web full-stack untuk manajemen operasional kantin kampus yang dibangun menggunakan **PHP Native 8.2+ (PDO)**, **MySQL/MariaDB (InnoDB)**, **Bootstrap 5**, **Chart.js**, dan **JavaScript Vanilla**.

---

## Teknologi yang Digunakan

- **Backend**: PHP Native 8.2+ (PDO Prepared Statements)
- **Database**: MySQL 8+ / MariaDB 10.4+ (XAMPP)
- **Frontend**: HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, JavaScript Vanilla
- **Visualisasi**: Chart.js 4
- **Web Server Lokal**: XAMPP (Apache + MySQL/MariaDB + phpMyAdmin)

---

## Persyaratan Instalasi

1. **XAMPP** dengan PHP versi **8.2+** dan MySQL/MariaDB.
2. Browser modern (Chrome, Edge, Firefox).

---

## Panduan Instalasi di XAMPP

1. **Salin Folder Proyek**
   Letakkan folder `kantinflow` ke dalam direktori `htdocs` XAMPP Anda (contoh: `C:\xampp\htdocs\kantinflow` atau `C:\xampp2\htdocs\kantinflow`).
   *Alternatif*: Anda juga dapat menjalankan langsung dengan PHP built-in server dari dalam folder proyek (`php -S localhost:8000`) selama layanan MySQL XAMPP aktif.

2. **Jalankan Layanan XAMPP**
   Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.

3. **Buat Database & Impor SQL**
   Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), atau jalankan melalui terminal MySQL.
   Impor file SQL di folder `database/` **sesuai urutan berikut**:
   1. `database/schema.sql` — Membuat database `kantinflow_db`, seluruh tabel (InnoDB), foreign key, dan index.
   2. `database/views.sql` — Membuat database views (`v_product_stock`, `v_low_stock_products`, `v_sales_report`).
   3. `database/triggers.sql` — Membuat trigger validasi data dan pencatatan `audit_logs`.
   4. `database/procedures.sql` — Membuat stored procedures (`sp_sales_summary`, `sp_product_sales_report`, `sp_daily_sales_chart`).
   5. `database/seed.sql` — Mengisi akun demo, 5 kategori, 22 produk, 4 pemasok, riwayat pembelian, penjualan, dan pergerakan stok.

   > **Catatan phpMyAdmin**: Saat mengimpor `triggers.sql` dan `procedures.sql` melalui tab **Import** di phpMyAdmin, pastikan sudah memilih database `kantinflow_db` terlebih dahulu.

4. **Konfigurasi Koneksi (Jika Diperlukan)**
   Periksa file `config/database.php`. Secara default konfigurasi XAMPP menggunakan:
   - Host: `127.0.0.1`
   - Port: `3306`
   - Database: `kantinflow_db`
   - User: `root`
   - Password: *(kosong)*

5. **Jalankan Aplikasi**
   Akses melalui browser:
   - Via Apache XAMPP: `http://localhost/kantinflow`
   - Via PHP Built-in Server: `http://localhost:8000`

---

## Akun Demo Pengujian

Seluruh kata sandi disimpan menggunakan hashing `password_hash()` (`PASSWORD_BCRYPT`).

| Role | Nama | Username | Kata Sandi |
| :--- | :--- | :--- | :--- |
| **Admin** | Administrator Kantin | `admin` | `admin123` |
| **Kasir** | Panji | `Panji` | `Kasir123` |
| **Kasir 1** | Rina Putri | `kasir1` | `kasir123` |
| **Kasir 2** | Budi Santoso | `kasir2` | `kasir123` |

---

## Struktur Folder Proyek

```text
kantinflow/
├── index.php                  # Entry point redirect sesuai status login & role
├── login.php                  # Autentikasi login + proteksi CSRF
├── logout.php                 # Penghancuran session aman
├── account.php                # Pengaturan profil & ubah kata sandi
├── config/
│   └── database.php           # Koneksi PDO singleton & auto-detect BASE_URL
├── includes/
│   ├── auth.php               # Session management & Role-Based Access Control
│   ├── csrf.php               # Generator & validator token CSRF
│   ├── functions.php          # Helper formatting (Rupiah, tanggal ID), kode unik, SP caller
│   ├── header.php             # Header HTML, Bootstrap 5, Toast container
│   ├── sidebar.php            # Navigasi sidebar responsif sesuai role
│   ├── navbar.php             # Top navbar & quick actions
│   └── footer.php             # Modal konfirmasi hapus global & script JS
├── admin/
│   ├── dashboard.php          # Dashboard statistik, grafik 7 hari, stok menipis
│   ├── users/                 # CRUD Manajemen Pengguna
│   ├── categories/            # CRUD Manajemen Kategori
│   ├── products/              # CRUD Manajemen Produk + Detail & Audit Log
│   ├── suppliers/             # CRUD Manajemen Pemasok + Detail Riwayat PO
│   ├── purchases/             # Transaksi Pembelian Multi-Produk (DB Transaction)
│   ├── stocks/                # Stok Saat Ini, Penyesuaian Manual & Riwayat Audit Trail
│   ├── sales/                 # Riwayat & Detail Seluruh Transaksi Penjualan
│   └── reports/               # 8 Laporan Operasional + Cetak & Export CSV
├── cashier/
│   ├── dashboard.php          # Dashboard Kasir
│   ├── pos.php                # Halaman Point of Sale (POS) Interaktif
│   ├── pos_process.php        # Endpoint Checkout POS (Transaction + FOR UPDATE)
│   ├── products.php           # Daftar Produk & Ketersediaan Stok (Read-only)
│   ├── history.php            # Riwayat Transaksi Kasir
│   └── receipt.php            # Struk Transaksi Siap Cetak
├── assets/
│   ├── css/style.css          # Tema modern emerald SaaS & print stylesheet
│   └── js/app.js              # Utilitas UI, toast dinamis, konfirmasi modal
└── database/
    ├── schema.sql
    ├── views.sql
    ├── triggers.sql
    ├── procedures.sql
    └── seed.sql
```

---

## Daftar Fitur Utama

### Hak Akses Admin
- **Dashboard Analitik**: Total produk, kategori, transaksi hari ini, pendapatan hari ini, peringatan stok menipis/habis, grafik penjualan 7 hari (`Chart.js`), dan transaksi terbaru.
- **Manajemen Pengguna**: Tambah, edit, nonaktifkan, dan hapus akun Admin/Kasir.
- **Manajemen Kategori & Produk**: CRUD penuh, kode produk unik, batas stok minimum, status aktif/nonaktif, serta proteksi penghapusan produk yang sudah memiliki histori transaksi.
- **Manajemen Pemasok**: CRUD pemasok beserta detail riwayat pembelian.
- **Pembelian / Stok Masuk**: Transaksi pembelian multi-item dari pemasok dengan database transaction (menambah stok + mencatat `stock_movements` bertipe `PURCHASE`).
- **Manajemen Stok**: Monitoring kondisi stok (`AMAN`, `MENIPIS`, `HABIS`), riwayat pergerakan stok (`PURCHASE`, `SALE`, `ADJUSTMENT`), serta penyesuaian stok manual wajib alasan.
- **Riwayat Penjualan**: Filter berdasarkan tanggal, kasir, dan nomor transaksi serta cetak ulang struk.
- **Laporan Lengkap (8 Jenis)**: Penjualan harian, penjualan periode, produk terlaris, stok produk, stok menipis, stok masuk, pembelian, dan ringkasan pendapatan — dilengkapi fitur **Cetak** dan **Export CSV**.

### Hak Akses Kasir
- **Dashboard Kasir**: Ringkasan omzet dan transaksi harian milik kasir yang bertugas.
- **Point of Sale (POS)**: Pencarian cepat, filter kategori, keranjang belanja interaktif, validasi stok real-time, nominal uang cepat, perhitungan kembalian otomatis, dan cetak struk.
- **Daftar Produk & Stok**: Melihat ketersediaan stok barang siap jual.
- **Riwayat Transaksi Kasir**: Melihat dan mencetak ulang struk transaksi yang ditangani oleh kasir tersebut.

---

## Relasi Database & Fitur Database Lanjutan

### Tabel Inti (`kantinflow_db`)
1. `users` — Data akun admin & kasir.
2. `categories` — Pengelompokan produk.
3. `products` — Master produk (`category_id` FK ke `categories`, `DECIMAL(12,2)` untuk harga).
4. `suppliers` — Data pemasok barang.
5. `purchases` & `purchase_details` — Header & detail pembelian (`supplier_id` FK ke `suppliers`, `user_id` FK ke `users`, `product_id` FK ke `products`).
6. `sales` & `sale_details` — Header & detail penjualan dengan snapshot `unit_price` agar perubahan harga produk di masa depan tidak mengubah histori penjualan.
7. `stock_movements` — Audit trail pergerakan stok (`PURCHASE`, `SALE`, `ADJUSTMENT`) dengan `stock_before` dan `stock_after`.
8. `audit_logs` — Log perubahan harga dan status produk yang diisi otomatis oleh trigger.

### Implementasi Fitur Basis Data Lanjutan
- **Views (`database/views.sql`)**:
  - `v_product_stock`: Menggabungkan produk, kategori, status kondisi stok (`AMAN`/`MENIPIS`/`HABIS`), dan nilai aset stok.
  - `v_low_stock_products`: Menyaring produk aktif yang stoknya berada pada atau di bawah batas minimum.
  - `v_sales_report`: Rekap penjualan harian beserta informasi kasir dan total item terjual.
- **Stored Procedures (`database/procedures.sql`)**:
  - `sp_sales_summary(p_start_date, p_end_date)`: Menghitung total transaksi, total pendapatan, total item terjual, dan rata-rata transaksi.
  - `sp_product_sales_report(p_start_date, p_end_date, p_category_id)`: Laporan produk terlaris beserta estimasi HPP dan laba kotor.
  - `sp_daily_sales_chart(p_days)`: Agregasi omzet harian untuk grafik dashboard.
- **Triggers (`database/triggers.sql`)**:
  - `trg_products_before_update_validate`: Mencegah nilai stok, harga, dan minimum stok bernilai negatif pada level database.
  - `trg_products_after_update_audit`: Mencatat riwayat perubahan harga maupun status produk ke tabel `audit_logs`.
  - `trg_sale_details_before_insert_validate` & `trg_purchase_details_before_insert_validate`: Validasi kuantitas > 0 dan konsistensi `subtotal`.
  - *Catatan Arsitektur*: Perubahan nilai `products.stock` ditangani secara tunggal oleh backend PHP di dalam transaksi PDO (`FOR UPDATE` + `COMMIT`/`ROLLBACK`) agar tidak terjadi penambahan atau pengurangan stok ganda.
- **Database Transactions**:
  - Diterapkan pada checkout POS (`cashier/pos_process.php`), pembelian (`admin/purchases/create.php`), dan penyesuaian stok (`admin/stocks/adjust.php`) menggunakan `beginTransaction()`, row-level locking `SELECT ... FOR UPDATE`, `commit()`, dan `rollBack()`.

---

## Troubleshooting

1. **Error "Koneksi Database Bermasalah"**
   - Pastikan modul **MySQL** di XAMPP Control Panel berstatus *Running* (hijau).
   - Pastikan database `kantinflow_db` sudah dibuat dan file `database/schema.sql` telah diimpor.
2. **Error saat impor `procedures.sql` atau `triggers.sql` di phpMyAdmin**
   - Pastikan Anda sudah mengklik nama database `kantinflow_db` di panel kiri phpMyAdmin sebelum membuka tab **Import**.
   - Pastikan versi MariaDB/MySQL XAMPP mendukung `DELIMITER $$` (standar di XAMPP modern).
3. **Gambar/CSS tidak termuat atau link 404**
   - Pastikan folder diletakkan di `htdocs/kantinflow` (tanpa spasi atau folder bersarang ganda seperti `htdocs/kantinflow/kantinflow`). `BASE_URL` dideteksi otomatis oleh `config/database.php`.

# Kasirku — Aplikasi Kasir Minimarket

Aplikasi kasir sederhana berbasis PHP native + MySQL, dibuat untuk belajar.
Fitur: login admin/kasir, dashboard, data barang, kategori, supplier,
manajemen stok, transaksi penjualan (POS), cetak struk, riwayat, dan laporan
penjualan harian/mingguan/bulanan.

## Struktur Folder

```
kasirku/
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── config/
│   └── koneksi.php        ← pengaturan koneksi database
├── includes/
│   ├── auth.php            ← penjaga sesi login
│   ├── fungsi.php          ← fungsi bantuan (format rupiah, dll)
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── sql/
│   └── kasirku.sql         ← skema database + data contoh
├── login.php
├── logout.php
├── index.php
├── dashboard.php
├── barang.php
├── stok.php
├── kategori.php
├── supplier.php
├── transaksi.php
├── transaksi_proses.php
├── riwayat.php
├── struk.php
├── laporan.php
└── profil.php
```

## Cara Instalasi di Laragon

1. **Salin folder.** Copy seluruh folder `kasirku` ke dalam folder `www` milik
   Laragon, biasanya di `C:\laragon\www\kasirku`.

2. **Jalankan Laragon.** Klik "Start All" supaya Apache dan MySQL aktif.

3. **Buat database.**
   - Buka `http://localhost/phpmyadmin`.
   - Klik menu **Import**, pilih file `sql/kasirku.sql`, lalu klik **Go**.
   - Ini otomatis membuat database `kasirku_db` beserta semua tabel dan
     data contoh (kategori, supplier, barang, 2 akun user, beberapa transaksi).

4. **Sesuaikan koneksi (jika perlu).** Buka `config/koneksi.php`.
   Default Laragon biasanya sudah cocok (`user: root`, `password: kosong`).
   Ubah jika instalasi MySQL kamu berbeda.

5. **Buka aplikasi.** Akses `http://localhost/kasirku/` di browser.
   Kamu akan diarahkan ke halaman login.

## Akun Demo

| Peran | Username | Password   |
|-------|----------|------------|
| Admin | admin    | admin123   |
| Kasir | kasir    | kasir123   |

Admin punya akses penuh ke semua menu. Kasir hanya bisa mengakses
Dashboard, Transaksi, Riwayat, dan Pengaturan Akun.

## Alur Pemakaian Singkat

1. Login sebagai admin → lengkapi data **Kategori**, **Supplier**, lalu
   **Data Barang** (kode barang bisa diisi manual, mis. nomor barcode asli).
2. Gunakan **Manajemen Stok** untuk mencatat barang masuk dari supplier.
3. Login sebagai kasir (atau tetap sebagai admin) → buka **Transaksi**,
   cari/klik barang untuk masuk keranjang, atau ketik kode barcode lalu
   tekan Enter untuk menambah otomatis.
4. Isi uang yang diterima, klik **Simpan & Cetak Struk** → halaman struk
   akan tampil dan siap ditekan tombol **Cetak** (bisa disambungkan ke
   printer thermal lewat pengaturan cetak browser).
5. Cek **Riwayat** untuk melihat transaksi lampau, dan **Laporan** (admin)
   untuk grafik penjualan harian/mingguan/bulanan serta barang terlaris.

## Catatan Keamanan & Pengembangan Lanjutan

- Password disimpan ter-enkripsi dengan `password_hash()` (bcrypt), bukan
  teks biasa.
- Saat checkout, harga dan stok divalidasi ulang di server
  (`transaksi_proses.php`) — bukan hanya percaya data dari browser.
- Untuk pemakaian produksi sungguhan, tambahkan: proteksi CSRF token,
  backup database berkala, HTTPS, dan hak akses lebih rinci per menu.
- Perangkat tambahan (barcode scanner USB & printer thermal) umumnya
  otomatis terbaca sebagai keyboard/printer biasa oleh Windows — tidak
  perlu driver khusus untuk mulai dipakai dengan aplikasi ini.

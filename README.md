# 📚 Sistem Informasi Manajemen Perpustakaan (Dashboard Perpustakaan)

Aplikasi web berbasis **PHP Native** dan **MySQL/MariaDB** dengan antarmuka **Bootstrap 5** untuk mengelola operasional perpustakaan sekolah secara terintegrasi—mulai dari pendataan buku, anggota/siswa, sirkulasi peminjaman & pengembalian, perhitungan denda otomatis, laporan, hingga **Asisten Pustakawan AI berbasis Gemini API**.

---

## ✨ Fitur Utama

- **📊 Dashboard Statistik Real-Time (`index.php`)**: Ringkasan total koleksi buku, anggota aktif, transaksi peminjaman berjalan, dan rekapitulasi denda.
- **📖 Manajemen Katalog Buku (`buku/`)**: Tambah, ubah, hapus, detail buku, serta fitur penambahan stok cepat (`add_stock.php`).
- **🎓 Manajemen Data Siswa & Petugas (`siswa/`, `petugas/`)**: Pengelolaan data anggota perpustakaan, profil petugas, dan hak akses sesi (`config/session.php`).
- **🔄 Sirkulasi Peminjaman & Pengembalian (`peminjaman/`, `pengembalian/`)**:
  - Pencatatan transaksi peminjaman dan tenggat waktu pengembalian.
  - **Perhitungan Denda & Pemulihan Stok Otomatis (`pengembalian/add.php`)** menggunakan *Database Transaction* (`BEGIN` / `COMMIT` / `ROLLBACK`) dan *Row Locking* (`FOR UPDATE`).
  - Pembayaran denda (`pay_fine.php`) dan cetak struk bukti pengembalian (`print_receipt.php`).
- **📑 Pelaporan (`laporan/`)**: Pembuatan dan ekspor laporan sirkulasi peminjaman, pengembalian, dan denda.
- **🤖 Asisten Pustakawan AI (`api/gemini_assistant.php`)**:
  - **Rekomendasi Buku Cerdas**: Menyarankan buku yang tersedia di katalog perpustakaan sesuai minat baca siswa.
  - **Sinopsis & Ringkasan Otomatis**: Membuat ringkasan buku dan poin manfaat membaca secara instan menggunakan model **`gemini-4-hydrogen`**.
- **🔒 Keamanan Query SQL**: Menggunakan **MySQLi Prepared Statements** (`prepare` & `bind_param`) untuk mencegah serangan *SQL Injection*.

---

## 🗂️ Struktur Direktori

```text
dashboard-perpustakaan/
├── api/
│   └── gemini_assistant.php    # Endpoint backend integrasi Gemini API
├── assets/
│   ├── css/                    # Bootstrap 5 & custom stylesheet (style.css)
│   ├── images/                 # Aset logo & gambar
│   └── js/                     # Bootstrap 5 bundle scripts
├── buku/                       # Modul CRUD katalog & stok buku
├── config/
│   ├── database.php            # Koneksi database MySQLi (Strict Mode + UTF-8)
│   ├── secrets.example.php     # Template konfigurasi API Key
│   └── session.php             # Manajemen sesi & autentikasi login
├── denda/                      # Modul monitoring & rekap denda
├── includes/
│   ├── ai_widget.php           # Komponen UI Asisten Pustakawan AI
│   ├── navbar.php              # Navigasi atas
│   └── sidebar.php             # Navigasi samping
├── laporan/                    # Modul generate & cetak laporan
├── peminjaman/                 # Modul transaksi peminjaman buku
├── pengembalian/               # Modul pengembalian, hitung denda & cetak struk
├── petugas/                    # Modul manajemen akun petugas & profil
├── siswa/                      # Modul manajemen data anggota/siswa
├── database.sql                # Skema struktur database MySQL
├── index.php                   # Halaman utama dashboard
├── login.php                   # Halaman autentikasi petugas
├── logout.php                  # Proses keluar sesi
├── help.php                    # Panduan penggunaan sistem
├── .gitignore                  # Daftar file sensitif/sistem yang diabaikan Git
└── README.md                   # Dokumentasi repositori
```

---

## ⚙️ Persyaratan Sistem

- **PHP** >= 8.0 (dengan ekstensi `mysqli`, `curl`, dan `json` aktif)
- **MySQL** >= 5.7 atau **MariaDB** >= 10.4
- **Web Server** Apache / Nginx (XAMPP, Laragon, atau Docker)
- **Gemini API Key** dari [Google AI Studio](https://aistudio.google.com/) (opsional, untuk fitur Asisten AI)

---

## 🚀 Panduan Instalasi

1. **Clone Repositori**
   ```bash
   git clone https://github.com/viannokta/dashboard-perpustakaan.git
   cd dashboard-perpustakaan
   ```

2. **Import Database**
   - Buat database baru di phpMyAdmin atau MySQL CLI (misalnya `db_perpus`).
   - Import file `database.sql` ke dalam database tersebut.

3. **Konfigurasi Koneksi & API Key**
   - Sesuaikan kredensial database pada `config/database.php`.
   - Salin file template kredensial rahasia:
     ```bash
     cp config/secrets.example.php config/secrets.php
     ```
   - Buka `config/secrets.php` lalu isi `GEMINI_API_KEY` Anda (file `config/secrets.php` otomatis diabaikan oleh `.gitignore` sehingga aman dan tidak ikut terunggah ke GitHub).

4. **Jalankan Aplikasi**
   - Letakkan folder proyek di dalam `htdocs` (XAMPP) atau `www` (Laragon).
   - Akses melalui browser di `http://localhost/dashboard-perpustakaan`.

---

## 📄 Lisensi

Proyek ini dikembangkan untuk keperluan manajemen sistem informasi perpustakaan dan pembelajaran pengembangan perangkat lunak.

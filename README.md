# Sistem Manajemen Data Buku Perpustakaan (`perpus_api`)

Aplikasi web manajemen koleksi buku perpustakaan modern berbasis **PHP Native (PDO)**, **MySQL**, **Bootstrap 5**, **JavaScript Fetch API**, **Chart.js**, dan **SweetAlert2**, dirancang menggunakan tata letak **Sidebar Responsif** serta dukungan **Dark Mode**.

## Fitur Lengkap
1. **Autentikasi PHP Session & SweetAlert2**: Login admin terproteksi session dan konfirmasi logout interaktif.
2. **Navigasi Sidebar & Dark Mode**: Tata letak sidebar modern (mendukung layar desktop maupun mobile off-canvas) serta pengalih tema Terang/Gelap yang tersimpan otomatis.
3. **Statistik Kartu & Grafik Visual (Chart.js)**:
   - 4 kartu ringkasan (Total Buku, Jumlah Kategori, Jumlah Penulis, Tahun Terbit Terbaru).
   - Grafik batang distribusi buku per kategori & grafik garis tren tahun terbit.
4. **CRUD Buku dengan Modal Form, Validasi Input & Foto Sampul**:
   - Tambah dan ubah data buku lewat Modal Form dengan validasi client-side & server-side.
   - Unggah foto sampul buku (JPG/PNG/WEBP) lengkap dengan preview langsung dan pratinjau ukuran penuh.
   - Hapus buku dengan konfirmasi SweetAlert2.
5. **JSON API & Fetch API**:
   - Pencarian real-time, filter berdasarkan kategori, pengurutan (sorting) berdasarkan tahun terbit, dan pagination dinamis melalui `data_json.php`.
6. **Cetak Laporan & Export Sesuai Pencarian**:
   - Cetak laporan PDF berdasarkan kategori tertentu.
   - Export Excel (`.xlsx`) dan PDF mengikuti kata kunci pencarian serta filter kategori yang sedang aktif.

## Struktur Folder
```text
perpus_api/
├── api/
│   ├── data_json.php         # Endpoint JSON API (search, filter, sort, pagination, stats)
│   ├── hapus_buku.php        # Endpoint hapus buku & file sampul
│   └── simpan_buku.php       # Endpoint tambah/edit buku + validasi + upload sampul
├── assets/
│   ├── css/style.css         # Desain Sidebar, Dark Mode, & komponen UI
│   └── js/app.js             # Fetch API, Chart.js, SweetAlert2, Modal Form, Pagination
├── config/
│   ├── auth.php              # Session guard, CSRF protection, & helper
│   └── koneksi.php           # Koneksi PDO MySQL `perpus_api`
├── database/
│   └── database.sql          # Skema tabel `admins` & `books` + 12 data buku & sampul
├── export/
│   ├── export_excel.php      # Generator Excel (.xlsx) sesuai hasil pencarian/filter
│   └── export_pdf.php        # Generator laporan PDF (cetak kategori & hasil pencarian)
├── includes/
│   ├── footer.php
│   ├── header.php
│   └── sidebar.php           # Komponen navigasi Sidebar responsif
├── uploads/
│   └── covers/               # Direktori penyimpanan foto sampul buku
├── data_json.php             # Endpoint JSON API di root proyek
├── index.php                 # Dashboard utama
├── login.php                 # Halaman login admin
├── logout.php                # Penghancuran session
└── README.md
```

## Cara Menjalankan di XAMPP
1. Ekstrak folder **`perpus_api`** ke `C:\xampp\htdocs\perpus_api`.
2. Jalankan **Apache** dan **MySQL** di **XAMPP Control Panel** (pastikan `extension=zip` aktif pada `php.ini`).
3. Impor file `database/database.sql` ke `http://localhost/phpmyadmin`.
4. Buka `http://localhost/perpus_api/` di browser.
5. Login menggunakan Username: `admin` | Password: `password`.

# 💡 Sistem Pelaporan Lampu Jalan Mati (PJU)

Aplikasi web berbasis PHP & MySQL untuk pelaporan kerusakan Penerangan Jalan Umum (PJU) dengan fitur lokasi GPS otomatis, upload foto via kamera/galeri, tracking teknisi, dan dashboard admin lengkap.

---

## 🚀 Cara Install

### 1. Persyaratan
- XAMPP (Apache + MySQL + PHP 7.4+)
- Browser modern (Chrome, Firefox, Edge)

### 2. Letakkan Folder
Pastikan folder project berada di:
```
C:\xampp\htdocs\uas_web\
```

### 3. Import Database ke phpMyAdmin
1. Buka `http://localhost/phpmyadmin`
2. Klik tab **Import**
3. Pilih file `db/pju_system.sql`
4. Klik **Go**

### 4. Konfigurasi Database (jika perlu)
Edit file `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // isi jika MySQL punya password
define('DB_NAME', 'pju_system');
```

### 5. Akses Aplikasi
| Halaman | URL |
|---|---|
| Form Laporan Publik | `http://localhost/uas_web/` |
| Cek Status Laporan | `http://localhost/uas_web/cek_status.php` |
| Login Admin | `http://localhost/uas_web/admin/login.php` |

**Kredensial Admin Default:**
- Username: `admin`
- Password: `admin123`

---

## ✨ Fitur Lengkap

### 👤 Halaman Publik (Tanpa Login)
| Fitur | Keterangan |
|---|---|
| 📍 Lokasi GPS Otomatis | Deteksi koordinat via Geolocation API |
| 🗺️ Peta Interaktif | Klik peta / drag marker untuk pin lokasi manual |
| 🔍 Search Lokasi di Peta | Cari nama jalan/daerah langsung di peta (Nominatim) |
| 📸 Kamera Langsung | Buka webcam/kamera HP di browser, jepret foto langsung |
| 🖼️ Upload dari Galeri | Pilih foto dari file/galeri perangkat |
| 📝 Form Laporan | Isi nama, telepon, alamat, deskripsi kerusakan |
| 🔍 Cek Status Laporan | Cek status laporan via nomor telepon |
| 🗺️ Tracking Teknisi | Lihat posisi teknisi di peta saat laporan diproses |
| 📞 Kontak Teknisi | Nomor telepon teknisi bisa langsung diklik untuk menelepon |

### 🔐 Panel Admin
| Fitur | Keterangan |
|---|---|
| 📊 Dashboard | Statistik laporan + grafik bar bulanan + grafik donut status |
| 🗺️ Peta Semua Laporan | Semua titik laporan tampil di peta dengan warna status |
| 📋 Manajemen Laporan | Lihat, filter, update status, tugaskan teknisi, hapus |
| 👷 Manajemen Teknisi | Tambah, edit, hapus data teknisi |
| 🗺️ Tracking Teknisi | Update & pantau posisi teknisi di peta |
| 🔍 Search di Peta | Cari lokasi di semua halaman peta admin |

---

## 📁 Struktur Folder

```
uas_web/
├── db/
│   └── pju_system.sql          ← Import ke phpMyAdmin
├── config/
│   └── db.php                  ← Konfigurasi koneksi database
├── assets/
│   └── style.css               ← CSS global seluruh halaman
├── uploads/                    ← Foto laporan yang diupload
│   └── .htaccess               ← Keamanan: blokir eksekusi PHP
├── screenshot/                 ← Screenshot tampilan aplikasi
├── index.php                   ← Halaman utama form laporan publik
├── submit_laporan.php          ← Proses submit laporan
├── cek_status.php              ← Cek status + tracking teknisi untuk pelapor
└── admin/
    ├── login.php               ← Halaman login admin
    ├── dashboard.php           ← Dashboard statistik + grafik + peta
    ├── laporan.php             ← Daftar & filter semua laporan
    ├── detail_laporan.php      ← Detail laporan + update status + tugaskan teknisi
    ├── teknisi.php             ← Manajemen data teknisi
    ├── tracking.php            ← Peta tracking posisi teknisi
    ├── update_posisi.php       ← Proses update koordinat teknisi
    ├── hapus_laporan.php       ← Proses hapus laporan
    └── logout.php              ← Logout admin
```

---

## 🗄️ Struktur Database

### Tabel `admin`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT | Primary key |
| nama | VARCHAR(100) | Nama admin |
| username | VARCHAR(50) | Username login |
| password | VARCHAR(255) | Password (bcrypt hash) |

### Tabel `teknisi`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT | Primary key |
| nama | VARCHAR(100) | Nama teknisi |
| telepon | VARCHAR(20) | Nomor telepon |
| email | VARCHAR(100) | Email |
| status | ENUM | aktif / nonaktif |
| latitude | DECIMAL(10,8) | Posisi GPS teknisi |
| longitude | DECIMAL(11,8) | Posisi GPS teknisi |
| last_update | TIMESTAMP | Waktu update posisi terakhir |

### Tabel `laporan`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT | Primary key |
| nama_pelapor | VARCHAR(100) | Nama pelapor |
| telepon_pelapor | VARCHAR(20) | Telepon pelapor |
| alamat_laporan | TEXT | Alamat lengkap |
| latitude | DECIMAL(10,8) | Koordinat lokasi laporan |
| longitude | DECIMAL(11,8) | Koordinat lokasi laporan |
| deskripsi | TEXT | Deskripsi kerusakan |
| foto | VARCHAR(255) | Nama file foto |
| status | ENUM | menunggu / diproses / selesai / ditolak |
| teknisi_id | INT | FK ke tabel teknisi |
| catatan_admin | TEXT | Catatan dari admin |
| created_at | TIMESTAMP | Waktu laporan dibuat |
| updated_at | TIMESTAMP | Waktu terakhir diupdate |

---

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP 7.4+ | Backend & server-side logic |
| MySQL | Database |
| Leaflet.js v1.9.4 | Peta interaktif |
| Leaflet Control Geocoder | Search lokasi di peta |
| OpenStreetMap + Nominatim | Tile peta & reverse geocoding (gratis) |
| Chart.js v4.4 | Grafik dashboard admin |
| getUserMedia API | Akses kamera langsung di browser |
| Geolocation API | Deteksi lokasi GPS otomatis |

---

## 🔒 Keamanan

- Password admin di-hash menggunakan `password_hash()` PHP (bcrypt)
- Input disanitasi dengan `real_escape_string` + `htmlspecialchars`
- Upload foto divalidasi MIME type (bukan hanya ekstensi)
- Folder `uploads/` diblokir dari eksekusi PHP via `.htaccess`
- Semua halaman admin dilindungi session check

---

## ⚠️ Catatan Penting

- Fitur **Buka Kamera** (`getUserMedia`) hanya bekerja di **localhost** atau **HTTPS**. Jika deploy ke server, pastikan menggunakan SSL.
- Foto yang diupload disimpan di folder `uploads/` — pastikan folder ini **writable** (`chmod 755`).
- Search peta menggunakan Nominatim (OpenStreetMap) — membutuhkan koneksi internet.

---

## 📸 Screenshot

Tersedia di folder `screenshot/`.

---

*Sistem Pelaporan PJU © <?php echo date('Y'); ?> — Dibuat dengan PHP & MySQL*

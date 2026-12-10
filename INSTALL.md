# Panduan Instalasi Lokal

Aplikasi Penentuan Induk Ikan Gabus dengan Metode Simple Additive Weighting (SAW).

Panduan ini menjelaskan cara menjalankan aplikasi di komputer sendiri (lokal) memakai XAMPP di Windows.

---

## 1. Kebutuhan Sistem

| Komponen | Versi minimal |
|---|---|
| PHP | 7.4 atau lebih baru (disarankan PHP 8.x) |
| MySQL / MariaDB | MySQL 5.7+ atau MariaDB 10.3+ |
| Web server | Apache (sudah termasuk di XAMPP) |
| Ekstensi PHP | `pdo_mysql` (aktif secara default di XAMPP) |
| Browser | Chrome, Edge, Firefox, atau browser modern lainnya |
| Internet | Dibutuhkan agar tampilan memuat Bootstrap 5 dan Font Awesome dari CDN |

Paket yang disarankan: **XAMPP** (berisi Apache, PHP, MySQL/MariaDB, dan phpMyAdmin).
Unduh di <https://www.apachefriends.org>.

---

## 2. Instal XAMPP

1. Jalankan installer XAMPP.
2. Pilih komponen minimal **Apache**, **MySQL**, **PHP**, dan **phpMyAdmin**.
3. Gunakan folder instalasi default `C:\xampp`.
4. Setelah selesai, buka **XAMPP Control Panel**.
5. Klik **Start** pada modul **Apache** dan **MySQL**. Keduanya harus berwarna hijau.

> Jika Apache gagal start karena port 80 dipakai aplikasi lain (misalnya Skype atau IIS), lihat bagian [Pemecahan Masalah](#7-pemecahan-masalah).

---

## 3. Salin Source Code

Aplikasi harus berada di dalam folder `htdocs` milik XAMPP.

1. Siapkan folder source code aplikasi (misalnya dari file ZIP, lalu ekstrak).
2. Salin folder tersebut ke `C:\xampp\htdocs\`.
3. Ubah nama folder menjadi `spk_ikan_gabus`.

Struktur akhir harus seperti ini:

```
C:\xampp\htdocs\spk_ikan_gabus\
├── admin\
├── assets\
├── css\
├── database\
│   └── gabus_app.sql
├── inc\
│   └── config.php
├── user\
├── index.php
├── login.php
└── logout.php
```

---

## 4. Buat dan Impor Database

File `database/gabus_app.sql` sudah berisi perintah pembuatan database `gabus_app`, seluruh tabel, dan data awal. Anda tidak perlu membuat database secara manual.

> **Perhatian:** file SQL ini menghapus tabel lama (`DROP TABLE IF EXISTS`) sebelum membuat ulang. Jika database `gabus_app` sudah berisi data penting, backup dulu sebelum mengimpor.

**Cara A — lewat phpMyAdmin:**

1. Buka <http://localhost/phpmyadmin>.
2. Klik tab **Import** di bagian atas (tanpa memilih database apa pun).
3. Klik **Choose File**, pilih `C:\xampp\htdocs\spk_ikan_gabus\database\gabus_app.sql`.
4. Klik **Import** (atau **Go**) di bagian bawah.
5. Pastikan database `gabus_app` muncul di panel kiri dengan tabel:
   `users`, `kriteria`, `sub_kriteria`, `alternatif`, `penilaian`, `laporan`.

**Cara B — lewat command line:**

```bash
cd C:\xampp\htdocs\spk_ikan_gabus
C:\xampp\mysql\bin\mysql -u root < database\gabus_app.sql
```

Jika user `root` memakai password, tambahkan `-p` lalu masukkan password saat diminta.

---

## 5. Atur Koneksi Database

Buka file `inc/config.php` dan sesuaikan bagian berikut dengan pengaturan MySQL Anda:

```php
$DB_HOST = 'localhost';
$DB_PORT = '3306';
$DB_NAME = 'gabus_app';
$DB_USER = 'root';
$DB_PASS = '';
```

Pada instalasi XAMPP default, nilai di atas sudah benar (user `root` tanpa password) dan tidak perlu diubah.

Ubah hanya jika:
- MySQL berjalan di port lain (misalnya `3307`) — ganti `$DB_PORT`.
- User `root` diberi password — isi `$DB_PASS`.
- Anda memakai user database lain — ganti `$DB_USER` dan `$DB_PASS`.

---

## 6. Jalankan Aplikasi

1. Pastikan Apache dan MySQL di XAMPP Control Panel sedang berjalan.
2. Buka browser, akses:

   ```
   http://localhost/spk_ikan_gabus/
   ```

3. Anda akan diarahkan ke halaman login. Gunakan salah satu akun awal:

   | Peran | Username | Password |
   |---|---|---|
   | Admin | `admin` | `admin123` |
   | Pembudidaya (user) | `pembudidaya` | `pembudidaya123` |

4. Setelah login:
   - **Admin** diarahkan ke `admin/dashboard.php` (kelola kriteria, sub kriteria, data induk, pengguna, perhitungan SAW, laporan).
   - **Pembudidaya** diarahkan ke `user/dashboard.php` (input nilai induk, lihat laporan dan riwayat).

> **Penting:** segera ganti password kedua akun awal lewat menu **Ubah Kata Sandi** setelah login pertama. Password default tercantum di file SQL publik, jadi siapa pun yang membaca repository bisa mengetahuinya.

---

## 7. Pemecahan Masalah

**Muncul pesan "Koneksi database gagal. Periksa pengaturan di inc/config.php."**
- Pastikan MySQL di XAMPP sudah **Start**.
- Pastikan database `gabus_app` sudah diimpor (langkah 4).
- Cocokkan `$DB_USER`, `$DB_PASS`, dan `$DB_PORT` di `inc/config.php` dengan pengaturan MySQL Anda.
- Detail error tercatat di `C:\xampp\apache\logs\error.log`.

**Apache tidak bisa start (port 80 atau 443 sudah dipakai)**
- Tutup aplikasi yang memakai port tersebut (Skype, IIS, VMware, dan sejenisnya), atau
- Ubah port Apache: XAMPP Control Panel → Apache **Config** → `httpd.conf`, ganti `Listen 80` menjadi `Listen 8080`. Lalu akses aplikasi lewat `http://localhost:8080/spk_ikan_gabus/`.

**MySQL tidak bisa start (port 3306 sudah dipakai)**
- Hentikan layanan MySQL lain yang berjalan, atau ubah port di `my.ini` (misalnya `3307`) lalu sesuaikan `$DB_PORT` di `inc/config.php`.

**Halaman tampil berantakan tanpa gaya (CSS)**
- Bootstrap dan Font Awesome dimuat dari CDN. Pastikan komputer terhubung ke internet.

**Login gagal padahal username dan password benar**
- Impor ulang `database/gabus_app.sql` untuk mengembalikan akun awal. Ingat: ini menghapus semua data yang sudah ada.

**Muncul error sintaks PHP, misalnya `syntax error, unexpected '=>'`**
- Versi PHP terlalu lama. Gunakan XAMPP dengan PHP 7.4 atau lebih baru. Cek versi di <http://localhost/dashboard/phpinfo.php>.

---

## 8. Ringkasan Cepat

```text
1. Instal XAMPP, start Apache + MySQL
2. Salin folder proyek ke C:\xampp\htdocs\spk_ikan_gabus
3. Impor database\gabus_app.sql lewat phpMyAdmin
4. (Opsional) sesuaikan inc\config.php
5. Buka http://localhost/spk_ikan_gabus/
6. Login, lalu ganti password:
   - Admin       : admin / admin123
   - User        : pembudidaya / pembudidaya123
```

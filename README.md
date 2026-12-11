# CampusEvent

Aplikasi web manajemen dan pendaftaran event kampus untuk tugas kolaborasi AoL (**Information Systems** sebagai Frontend & **Computer Science** sebagai Backend).

- **Frontend:** HTML, CSS, JavaScript (`index.html`, `style.css`, `script.js`)
- **Backend:** PHP 8+ (PDO Prepared Statements) & MySQL / MariaDB (`config/`, `api/`, `database.sql`)

---

## Fitur Utama

- **Jelajahi Event:** Menampilkan daftar event kampus dari database MySQL, lengkap dengan pencarian (*search*) dan filter kategori (`Seminar`, `Workshop`, `Kompetisi`, `Organisasi`).
- **Detail & Pendaftaran Event:** Melihat detail acara serta kuota peserta real-time, lalu mendaftar atau membatalkan pendaftaran dengan validasi kuota penuh dan pencegahan daftar ganda di sisi server.
- **Event Saya:** Menampilkan seluruh event yang sudah didaftarkan oleh mahasiswa (tersimpan permanen di database).
- **Kelola Event:** Menambahkan event kampus baru langsung ke database (serta endpoint API lengkap untuk edit dan hapus event).

---

## Struktur Proyek

```text
.
├── index.html             # Halaman utama aplikasi (Frontend)
├── style.css              # Styling tampilan aplikasi (Frontend)
├── script.js              # Penghubung UI dengan REST API PHP (fetch)
├── database.sql           # Skema tabel MySQL (3NF), view kuota, dan data awal
├── config/
│   ├── db.php             # Konfigurasi koneksi PDO ke MySQL (Local / Cloud)
│   └── helpers.php        # Helper JSON response & session pengguna
└── api/
    ├── events.php         # API CRUD Event (GET, POST, PUT, DELETE)
    ├── registrations.php  # API Pendaftaran & Pembatalan Event (GET, POST, DELETE)
    └── auth.php           # API Autentikasi Mahasiswa (Login, Register, Logout)
```

---

## Cara Menjalankan (Local dengan XAMPP)

### 1. Persiapan
Pastikan **XAMPP** (PHP 8.0+ & MySQL/MariaDB) sudah terinstall di komputer.

### 2. Letakkan Folder Proyek di `htdocs`
Clone atau download repository ini ke dalam folder `htdocs` milik XAMPP, misalnya:
```text
C:\xampp\htdocs\campusevent
```
*(Sesuaikan drive jika XAMPP terinstall di drive lain, mis. `D:\xampp\htdocs\campusevent`.)*

### 3. Nyalakan Apache & MySQL
Buka **XAMPP Control Panel**, lalu klik **Start** pada:
- **Apache**
- **MySQL**

### 4. Import Database (`database.sql`)
1. Buka browser dan kunjungi `http://localhost/phpmyadmin`.
2. Klik tab **Import**.
3. Pilih file `database.sql` dari folder proyek.
4. Klik **Go / Import** di bagian bawah.
5. Database `campusevent_db` akan otomatis terbuat beserta 4 tabel (`users`, `categories`, `events`, `registrations`), 1 view (`v_events_summary`), 1 akun demo, dan 6 event awal.

### 5. Cek Konfigurasi Koneksi (`config/db.php`)
Secara default, `config/db.php` sudah dikonfigurasi untuk XAMPP standar:
- **Host:** `127.0.0.1`
- **Port:** `3306`
- **Database:** `campusevent_db`
- **User:** `root`
- **Password:** *(kosong)*

Jika MySQL kamu memakai password atau dijalankan di **Cloud MySQL / Hosting** (seperti InfinityFree, TiDB Cloud, atau Aiven), sesuaikan kredensial di `config/db.php` (atau melalui environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL_CA`).

> **Catatan untuk Cloud Hosting (mis. InfinityFree):** Sebelum import `database.sql`, hapus 2 baris `CREATE DATABASE` dan `USE campusevent_db` di bagian atas file, lalu pilih database yang disediakan hosting di phpMyAdmin sebelum import.

### 6. Jalankan Aplikasi
Buka browser dan akses:
```text
http://localhost/campusevent/
```
*(Jangan membuka `index.html` langsung lewat `file://`, karena request ke PHP API membutuhkan web server Apache/PHP.)*

---

## Skema Database

Database `campusevent_db` dirancang ternormalisasi (3NF) dengan relasi antar tabel:
- **`users`**: Data mahasiswa (`nim`, `name`, `email`, `password_hash`, `role`).
- **`categories`**: Master kategori event (`Seminar`, `Workshop`, `Kompetisi`, `Organisasi`).
- **`events`**: Data event kampus dengan foreign key ke `categories(id)` dan `users(id)`.
- **`registrations`**: Tabel relasi *many-to-many* antara `users` dan `events` dengan constraint `UNIQUE(user_id, event_id)`.
- **`v_events_summary`** *(View)*: Menggabungkan detail event, kategori, jumlah pendaftar (`registered_count`), dan sisa kuota (`remaining_quota`).

**Akun Demo Default:**
- Email: `mahasiswa@binus.ac.id`
- NIM: `2702000001`
- Password: `password123`

---

## Daftar API Endpoint

| Endpoint | Method | Fungsi |
|---|---|---|
| `api/events.php` | `GET` | Mengambil daftar event (mendukung parameter `?category=` dan `?q=`) |
| `api/events.php` | `POST` | Membuat event baru |
| `api/events.php` | `PUT` | Memperbarui data event |
| `api/events.php` | `DELETE` | Menghapus event (`?id=`) |
| `api/registrations.php` | `GET` | Mengambil daftar event yang didaftarkan pengguna aktif |
| `api/registrations.php` | `POST` | Mendaftar ke event (dengan cek kuota menggunakan transaksi MySQL) |
| `api/registrations.php` | `DELETE` | Membatalkan pendaftaran event (`?event_id=`) |
| `api/auth.php` | `GET` | Mengambil informasi pengguna yang sedang aktif |
| `api/auth.php` | `POST` | Login, registrasi akun mahasiswa baru, dan logout |

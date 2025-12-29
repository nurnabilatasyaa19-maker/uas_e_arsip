# E-Arsip - Sistem Manajemen Dokumen Digital

**E-Arsip** adalah aplikasi berbasis web sederhana yang dirancang untuk mempermudah pengelolaan, penyimpanan, dan pencarian dokumen digital. Sistem ini menggantikan metode pengarsipan manual yang rentan hilang dan sulit dicari, menjadi sistem digital yang terpusat, aman, dan mudah diakses.

Aplikasi ini menggunakan arsitektur **RESTful API** yang memisahkan antara *Frontend* (Tampilan) dan *Backend* (Logika Bisnis), memastikan performa yang cepat dan kemudahan pengembangan di masa depan.

---

## 🚀 Fitur Utama

Aplikasi ini memiliki sistem hak akses berbasis **Role** (Peran), sehingga setiap pengguna memiliki akses yang sesuai dengan tanggung jawabnya.

### 1. Administrator (Admin)
Admin memiliki kontrol penuh atas sistem:
*   **Manajemen Pengguna**: Menambah, mengedit, dan menghapus pengguna (User/Staff).
*   **Manajemen Kategori**: Membuat dan mengatur kategori dokumen (misal: Surat Keputusan, Laporan, Proposal).
*   **Hapus Dokumen**: Hak khusus untuk menghapus dokumen secara permanen dari sistem.
*   **Semua Fitur Staff & Viewer**: Admin bisa melakukan semua yang bisa dilakukan peran lain.

### 2. Staff (Petugas)
Staff bertugas mengelola isi arsip sehari-hari:
*   **Upload Dokumen**: Mengunggah dokumen baru (PDF, DOC, DOCX) ke dalam sistem.
*   **Edit Metadata**: Memperbaiki judul, kategori, atau tag dokumen jika ada kesalahan.
*   **Manajemen Dokumen**: Mengelola arsip yang mereka unggah.

### 3. Viewer (Pelihat)
Role dasar untuk pengguna umum yang hanya butuh mencari data:
*   **Pencarian Cepat**: Mencari dokumen berdasarkan judul atau nama file.
*   **Filter Kategori**: Menyaring dokumen berdasarkan kategori tertentu.
*   **Download**: Mengunduh dokumen yang dibutuhkan.
*   **Preview**: Melihat detail informasi dokumen.

---

## 🛠️ Teknologi yang Digunakan

*   **Frontend (Client)**:
    *   HTML5, CSS3, JavaScript (Vanilla).
    *   Responsive Design (tampilan menyesuaikan layar).
    *   Komunikasi data menggunakan `Fetch API`.
*   **Backend (Server)**:
    *   PHP 8.x (Native).
    *   RESTful API Service.
    *   JWT (JSON Web Token) untuk keamanan login.
*   **Database**:
    *   MySQL 8.x.

---

## 💻 Panduan Instalasi (Lokal)

Ikuti langkah-langkah ini untuk menjalankan aplikasi di komputer Anda menggunakan **XAMPP**.

### Syarat
*   Terinstall aplikasi **XAMPP** (Pastikan PHP versi 8.0 ke atas).
*   Web Browser modern (Chrome, Firefox, Edge).

### Langkah 1: Persiapan Folder
1.  Buka folder instalasi XAMPP, biasanya di `C:\xampp\htdocs\`.
2.  Pastikan folder proyek ini bernama `e-arsip`.
3.  Struktur akhir harusnya terlihat seperti ini:
    ```
    C:\xampp\htdocs\e-arsip\
    ├── clients\
    ├── server\
    └── README.md
    ```

### Langkah 2: Persiapan Database
1.  Jalankan XAMPP Control Panel, lalu Start modul **Apache** dan **MySQL**.
2.  Buka browser dan akses **phpMyAdmin**: `http://localhost/phpmyadmin/`.
3.  Buat database baru dengan nama: `e_arsip`.
4.  Klik database `e_arsip` yang baru dibuat di panel kiri.
5.  Pilih menu **Import** di bagian atas.
6.  Klik **Choose File**, lalu cari file database di folder proyek:
    *   Lokasi: `server/e_arsip.sql`
7.  Klik tombol **Import** atau **Go** di bagian bawah. Tunggu hingga sukses ("Import has been successfully finished").

### Langkah 3: Konfigurasi (Opsional)
Jika Anda menggunakan settingan default XAMPP, langkah ini bisa dilewati. Namun jika berbeda, cek file:
`server/api/config.php`
Pastikan konfigurasi database sesuai:
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'e_arsip');
define('DB_USER', 'root');      // Default user XAMPP
define('DB_PASS', '');          // Default password XAMPP (kosong)
```

---

## 📖 Cara Menggunakan Aplikasi

### 1. Login ke Sistem
Buka browser dan akses alamat berikut:
👉 **[http://localhost/e-arsip/clients/](http://localhost/e-arsip/clients/)**

Aplikasi akan otomatis mengarahkan ke halaman Login jika Anda belum masuk.

### 2. Akun Default (Bawaan)
Gunakan akun ini untuk masuk sebagai **Administrator** pertama kali:

| Keterangan | Detail |
| :--- | :--- |
| **Username** | `king` |
| **Password** | `password123` |
| **Role** | Admin |

> **PENTING**: Segera ganti password atau buat user baru setelah berhasil login demi keamanan!

### 3. Mengupload Dokumen
1.  Login sebagai Admin atau Staff.
2.  Di Dashboard, klik tombol **"Upload Dokumen"** di pojok kanan atas.
3.  Isi Judul, pilih Kategori, dan masukkan Tags (kata kunci).
4.  Pilih file dari komputer Anda (PDF/Word).
5.  Klik **Upload**. Dokumen akan langsung muncul di daftar.

---

## 📂 Struktur Folder Proyek

## 📂 Struktur Folder Proyek

Berikut adalah detail isi folder proyek agar Anda memahami fungsinya:

```text
e-arsip/
├── clients/                        (FRONTEND - Tampilan Pengguna)
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css           # Mengatur warna, tata letak, dan desain
│   │   └── js/
│   │       ├── api-client.js       # Jembatan penghubung ke Backend (PENTING)
│   │       ├── auth.js             # Mengatur pengecekan Login/Logout dan Token
│   │       ├── dashboard.js        # Logika untuk halaman dashboard
│   │       └── ...
│   ├── dashboard.html              # Halaman utama aplikasi (setelah login)
│   ├── login.html                  # Halaman untuk masuk ke sistem
│   ├── register.html               # Halaman pendaftaran user baru
│   └── index.html                  # Redirect otomatis ke login
│
├── server/                         (BACKEND - Server & Database)
│   ├── api/
│   │   ├── config.php              # PENGATURAN DATABASE ada di sini
│   │   ├── API_DOCUMENTATION.md    # Dokumentasi Lengkap API (BACA INI)
│   │   ├── index.php               # Pintu masuk utama semua request API
│   │   └── ...
│   ├── uploads/                    # Folder tempat file fisik tersimpan
│   ├── e_arsip.sql                 # File Database untuk di-import (Wajib)
│   └── ...
│
└── README.md                       # Buku panduan ini
```

### Penjelasan File Penting:

1.  **`server/api/config.php`**: File paling krusial. Jika aplikasi tidak bisa connect ke database, cek file ini. Pastikan username dan password MySQL sesuai dengan settingan komputer Anda.
2.  **`clients/assets/js/api-client.js`**: Otak dari komunikasi data. File ini yang "berbicara" dengan server untuk mengambil atau mengirim data dokumen.
3.  **`server/e_arsip.sql`**: Ini adalah "backup" database awal. Tanpa meng-import file ini ke phpMyAdmin, aplikasi tidak akan memiliki tabel data dan user admin.
4.  **`server/api/API_DOCUMENTATION.md`**: Dokumentasi lengkap untuk Programmer yang ingin mengembangkan aplikasi atau membuat aplikasi mobile dari project ini.

---

## 📚 Dokumentasi API (Untuk Developer)

Jika Anda adalah pengembang yang ingin mengintegrasikan aplikasi lain atau membuat frontend baru, silakan baca dokumentasi API lengkap di sini:

👉 **[`server/api/API_DOCUMENTATION.md`](server/api/API_DOCUMENTATION.md)**

Dokumentasi tersebut berisi:
*   Cara otentikasi (Login/Register) via API.
*   Format Request dan Response JSON.
*   Daftar lengkap endpoint (Documents, Categories, Users).

---

## ❓ Troubleshooting (Masalah Umum)

**Q: Saya tidak bisa Login (Gagal terus).**
A: Pastikan Database sudah di-import dengan benar. Cek username dan password. Jika masih gagal, cek Console browser (Klik Kanan -> Inspect -> Console) untuk melihat pesan error.

**Q: Tidak ada data saat dibuka.**
A: Pastikan file `server/api/config.php` sudah benar settingan database-nya. Pastikan XAMPP (Apache & MySQL) berjalan.

**Q: Gagal Upload File.**
A: Pastikan folder `server/uploads/` ada. Jika tidak ada, buat folder manual bernama `uploads` di dalam folder `server`.

---

## 📞 Dukungan

Jika ada kendala dalam penggunaan aplikasi ini, silakan hubungi tim pengembang.

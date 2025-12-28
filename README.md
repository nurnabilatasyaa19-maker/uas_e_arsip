# E-Arsip - Sistem Manajemen Dokumen Digital

## Cara Mengakses Aplikasi

### 1. Akses Langsung
Buka browser dan akses salah satu URL berikut:

```
http://localhost/e-arsip/clients/
```
atau
```
http://localhost/e-arsip/clients/index.html
```

**Aplikasi akan otomatis mengarahkan Anda ke halaman login.**

### 2. Login
- URL Login: `http://localhost/e-arsip/clients/login.html`
- Masukkan username dan password
- Klik tombol "Login"

### 3. Dashboard
Setelah login berhasil, Anda akan diarahkan ke dashboard untuk mengelola dokumen.

---

## Struktur Aplikasi

### Frontend (Client)
```
clients/
├── index.html          # Halaman utama (redirect ke login)
├── login.html          # Halaman login
├── dashboard.html      # Dashboard utama
└── assets/
    ├── js/
    │   ├── api-client.js   # Library komunikasi API
    │   ├── auth.js         # Utilitas autentikasi
    │   └── dashboard.js    # Logic dashboard
    └── css/
        └── style.css       # Styling
```

### Backend (API)
```
server/api/
├── index.php           # Router API
├── config.php          # Konfigurasi
└── ...                 # Controller, utils, dll
```

---

## Fitur Aplikasi

### Untuk Semua User
- ✅ Login dengan JWT token
- ✅ Lihat daftar dokumen
- ✅ Cari dokumen
- ✅ Filter berdasarkan kategori
- ✅ Download dokumen

### Untuk Admin & Staff
- ✅ Upload dokumen baru
- ✅ Edit metadata dokumen
- ✅ Tambah tags

### Untuk Admin Saja
- ✅ Hapus dokumen
- ✅ Kelola kategori
- ✅ Kelola user

---

## Teknologi

- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Backend**: PHP 8.x (RESTful API)
- **Database**: MySQL 8.x
- **Authentication**: JWT (JSON Web Token)
- **API Format**: JSON

---

## Dokumentasi

- **API Documentation**: `server/api/API_DOCUMENTATION.md`
- **Testing Guide**: Lihat artifact `TESTING_GUIDE.md`
- **Walkthrough**: Lihat artifact `walkthrough.md`

---

## Catatan Penting

1. **File PHP Lama**: File `dashboard.php` dan `upload.php` sudah tidak digunakan. Semua fungsi sekarang menggunakan HTML + API.

2. **Auto Redirect**: Saat mengakses `index.php` atau `index.html`, akan otomatis redirect ke `login.html`.

3. **Token Storage**: Token disimpan di localStorage browser. Logout akan menghapus token.

4. **Session**: Tidak menggunakan PHP session lagi, semua menggunakan JWT token.

---

## Troubleshooting

### Masalah: Tidak bisa login
- Pastikan database sudah diimport
- Pastikan user sudah terdaftar di database
- Cek console browser untuk error

### Masalah: API tidak bisa diakses
- Pastikan Apache mod_rewrite aktif
- Cek file `.htaccess` di `server/api/`
- Cek CORS settings di `server/api/config.php`

### Masalah: Upload gagal
- Pastikan folder `server/uploads/` ada dan writable
- Cek ukuran file (max 10MB)
- Pastikan format file PDF, DOC, atau DOCX

---

## Support

Untuk pertanyaan atau masalah, silakan hubungi developer.

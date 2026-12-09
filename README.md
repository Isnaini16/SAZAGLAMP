# SAZAGLAMP

Website reservasi glamping multi-cabang dengan panel operasional untuk admin dan staff.

## 🌐 Live Demo

Website SAZAGLAMP telah di-deploy menggunakan layanan hosting Alwaysdata dan dapat diakses secara online melalui tautan berikut:

**[https://sazaglamp.alwaysdata.net](https://sazaglamp.alwaysdata.net)**

Website dapat diakses melalui browser tanpa perlu menginstal XAMPP atau menjalankan server lokal.
Website reservasi glamping multi-cabang dengan panel operasional untuk admin dan staff.

## Anggota
| Nama | Bagian |
|---|---|
| Adinda | Database & ERD |
| Ade | Frontend UI/UX |
| Salsa | Backend admin dan staff |
| Zahrah | Backend user |

## Teknologi
PHP native, MySQL/MariaDB (database `db_sazaglamp`), PDO untuk panel admin/staff, HTML, CSS, JavaScript. Dijalankan dengan XAMPP.

## Cara menjalankan
1. Clone repo ke `C:\xampp\htdocs\SAZAGLAMP`.
2. Nyalakan Apache dan MySQL di XAMPP.
3. Buat database kosong `db_sazaglamp` di phpMyAdmin, lalu import file `.sql` di folder `database`.
4. Atur ulang password akun demo: `C:\xampp\php\php.exe database\reset-demo-password.php`
5. Buka `http://localhost/SAZAGLAMP/`.

## Akun demo (khusus pengembangan lokal)
| Email | Peran | Password |
|---|---|---|
| admin@demo.test | Admin (semua cabang) | Admin#2026 |
| staff@demo.test | Staff (cabang Highland) | Staff#2026 |
| user@demo.test | Tamu | User#2026 |

## Fitur backend admin dan staff
| Fitur | Admin | Staff |
|---|---|---|
| Login berbasis peran, logout | Ya | Ya |
| Ringkasan dan statistik (data asli) | Semua cabang | Cabang sendiri |
| Melihat transaksi | Semua cabang | Cabang sendiri |
| Check-in dan check-out dengan checklist | Ya | Cabang sendiri |
| Tinjau pembatalan dan catat refund | Ya | Cabang sendiri |
| Kelola tipe kamar | Tambah, ubah, hapus | Tambah, ubah, hapus (cabang sendiri) |
| Kelola kategori kamar | Ya | Ya |
| Kelola artikel | Ya | Ya |
| Kelola akun pengguna | Ya | Tidak |
| Log aktivitas | Ya | Tidak |

## UI/UX
1. Konsistensi Tampilan
   - Satu palet warna di seluruh halaman (hijau hutan, krem, hijau keabuan), dengan huruf serif untuk judul dan sans-serif untuk isi.
   - Navbar kaca transparan yang sama di semua halaman: putih di atas foto, berubah saat di-scroll,
     tersembunyi saat scroll ke bawah dan muncul lagi saat scroll ke atas.
   - Pola judul seragam: label kecil (eyebrow) dan judul, tanpa kotak besar di atas halaman.


## Keamanan
- Query memakai prepared statement (PDO), terlindung dari SQL injection.
- Password disimpan dengan `password_hash` (bcrypt) dan diverifikasi dengan `password_verify`.
- Session: cookie `httponly` dan `samesite`, ID diganti saat login.
- Token CSRF di setiap form panel.
- Peran dan cabang diperiksa di sisi server, bukan dari URL.
- Aturan bisnis check-in, check-out, pembatalan, dan refund dijalankan stored procedure di dalam transaksi database.
- Setiap perubahan data pengelola tercatat di log aktivitas.

## Struktur singkat
- `index.php` pintu masuk dan router halaman
- `includes/` koneksi database (`db.php`), autentikasi (`auth.php`), CSRF, notifikasi, data dan aksi panel (`panel-data.php`, `panel-actions.php`)
- `views/` tampilan publik, user, admin, staff, dan panel bersama
- `proses/` dan `api/` proses dan endpoint sisi tamu
- `database/` skema, data awal, dan skrip reset password demo
- `erd/` diagram ERD

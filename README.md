# POS SmartCash — Laravel 13

Aplikasi Point of Sale (**pbo-laravel-08-pos**) untuk mengelola produk, kategori, member loyalitas, kode promo, transaksi kasir, pembayaran, struk, dan laporan penjualan. Project ini disusun untuk memenuhi standar minimal website dan 14 materi konsep Pemrograman Berorientasi Objek (PBO).

## Identitas Mahasiswa
- Nama: [kalista virgia]
- NPM: [2025606601008]
- Kelas: PBO-A

## Teknologi
- PHP 8.3+
- Laravel 13
- MySQL 8+ (dan SQLite in-memory untuk PHPUnit)
- Blade, CSS Responsif, Vanilla JavaScript
- PHPUnit 12

## Standar Fitur Website
<img width="1600" height="899" alt="WhatsApp Image 2026-12-17 at 18 57 15" src="https://github.com/user-attachments/assets/b0987b41-53b2-43b4-ad5c-ae9c7a2b015a" />

1. **Autentikasi**: Login (`remember me`) dan Logout dengan proteksi session & middleware `auth`/`guest`.<img width="1600" height="900" alt="WhatsApp Image 2026-12-17 at 18 57 15 (1)" src="https://github.com/user-attachments/assets/36bbb8d4-50e8-40ab-83f1-56338fd89cc9" />

2. **Hak Akses (2 Role)**:
   - **Admin** (`admin`): Akses penuh termasuk CRUD Produk, Kategori, Promo, Pengguna, hapus Member, dan Laporan seluruh kasir + ekspor CSV.
   - **User / Kasir** (`user`): Akses Dashboard, Kasir/POS, Riwayat Transaksi miliknya, Katalog Produk (read-only), manajemen Member (tanpa hapus), dan Laporan transaksi miliknya.
   - Ditegakkan melalui `RoleMiddleware` (`role:admin`) di `routes/web.php` dan pembatasan akses pada controller & tampilan.
3. **Dashboard**: Ringkasan omzet & diskon hari ini, jumlah transaksi, total produk, member & promo aktif, grafik tren 7 hari, peringatan stok menipis (`<= 5`), dan transaksi terbaru.<img width="1600" height="900" alt="WhatsApp Image 2026-12-17 at 18 57 16" src="https://github.com/user-attachments/assets/bd447e35-6826-4ec6-8b15-0ca8b5aab17e" />

4. **Operasi CRUD Lengkap (5 Entitas Utama)**:
   - Produk (`ProductController`)
   - Kategori (`CategoryController`)
   - Member (`MemberController`)
   - Promo (`PromoController`)
   - Pengguna (`UserController`)
5. **Struktur Database (9 Tabel & Relasi Eloquent ORM)**:
   - `users`, `categories`, `products`, `members`, `promos`, `sales`, `sale_items`, `stock_movements`, `store_settings`.
   - Relasi: `Category` hasMany `Product`, `Product` belongsTo `Category` & hasMany `SaleItem`/`StockMovement`, `Member` hasMany `Sale`, `Promo` hasMany `Sale`, `User` hasMany `Sale`, `Sale` belongsTo `User`/`Member`/`Promo` & hasMany `SaleItem`, `SaleItem` belongsTo `Sale`/`Product`, `StockMovement` belongsTo `Product`/`User`.
6. **Validasi & Keamanan**: Validasi form berbahasa Indonesia (`lang/id/`), penguncian stok dengan `DB::transaction()` + `lockForUpdate()`, agregasi item duplikat di `SaleCart`, proteksi hapus produk/kategori/pengguna yang masih berelasi, pencegahan turun-role / hapus akun sendiri, serta halaman error kustom (`403`, `404`, `419`, `500`).
7. **Pencarian & Filter**: Pencarian nama/SKU + filter kategori/kondisi stok/status pada Produk, riwayat mutasi stok (`/stok`), pencarian & filter tier pada Member + detail riwayat belanja, pencarian & filter status pada Promo, filter metode/status/invoice pada Transaksi, serta filter tanggal/kasir/metode pada Laporan.
8. **Laporan Penjualan**: Rekap omzet kotor, total diskon, penjualan bersih, estimasi laba kotor (berdasarkan HPP/harga modal), rata-rata transaksi, rincian per metode pembayaran (Tunai/Transfer/QRIS), produk terlaris, cetak laporan, dan ekspor CSV (UTF-8 BOM untuk Excel).
9. **Antarmuka Responsif & Pengaturan Toko**: Sidebar dengan drawer menu mobile (`☰`), layout kasir adaptif, kalkulator kembalian instan + tombol uang pas, toggle lihat password, halaman Pengaturan Toko (`/pengaturan`) dan Profil Saya (`/profil`), serta stylesheet cetak struk/laporan.
10. **Fitur Pembeda (Unik)**: **Smart Loyalty Points & Multi-Layer Promo Engine** — Member memiliki tier otomatis (`Regular`, `Silver`, `Gold`, `Platinum`), memperoleh poin otomatis (1 poin per Rp10.000 belanja), dan dapat menukarkan poin (`PointDiscount`, 1 poin = Rp100) yang dikombinasikan dengan diskon member 5% (`MemberDiscount`) dan kode promo tervalidasi (`PromoDiscount`).

## Pemetaan 14 Materi PBO
| No | Materi PBO | Implementasi | Lokasi |
|---|---|---|---|
| 1–2 | Class & Object | `CartItem`, `SaleCart`, `DiscountStrategy`, `MemberDiscount`, `PromoDiscount`, `PointDiscount`, `Payment`, `Receipt` diinstansiasi pada Service | `app/Domain/`, `app/Services/` |
| 3 | Property & Method | Properti bisnis dan method kalkulasi (`getSubtotal()`, `calculate()`, `change()`, `generateReceipt()`) | `app/Domain/*.php` |
| 4 | Constructor & Destructor | `__construct()` pada `CartItem`, `SaleCart`, `DiscountStrategy`, `PromoDiscount`, `PointDiscount`, `Payment`, `Receipt`, `SaleService`; `__destruct()` pada `SaleCart` | `app/Domain/SaleCart.php`, `app/Domain/*.php` |
| 5 | Encapsulation | Modifier `private` & `protected` dengan getter/setter tervalidasi | `app/Domain/CartItem.php`, `DiscountStrategy.php`, `PromoDiscount.php`, `Payment.php` |
| 6 | Inheritance | `MemberDiscount`, `PromoDiscount`, dan `PointDiscount` mewarisi `DiscountStrategy` (`extends`) | `app/Domain/` |
| 7 | Polymorphism | Override method `calculate()` dan `getLabel()` berbeda pada tiap strategi diskon | `app/Domain/MemberDiscount.php`, `PromoDiscount.php`, `PointDiscount.php` |
| 8 | Abstraction | `abstract class DiscountStrategy` dengan method abstrak `calculate()` & `getLabel()` | `app/Domain/DiscountStrategy.php` |
| 9 | Interface | `DiscountInterface` dan `ReceiptInterface` (`generateReceipt()`, `toPlainText()`) | `app/Interfaces/` |
| 10 | Static, Final, & Trait | Trait `FormatsCurrency` (`rupiah()`, `formatRupiah()`) dipakai ulang di `Receipt`, `PricingService`, `SaleService`, `ReportService`, `Sale`, `Product`, `Promo`; `final class` & `final method`; `static` method & `const` | `app/Traits/FormatsCurrency.php`, `app/Domain/`, `app/Services/` |
| 11 | Exception Handling | Custom exceptions `InsufficientStockException`, `InvalidPaymentException`, `SaleProcessException` dengan `try-catch` | `app/Exceptions/`, `app/Services/SaleService.php` |
| 12 | Relasi Objek & Database | Integrasi `SaleCart`/`CartItem`/`Payment`/`Receipt` dengan model Eloquent ORM | `app/Models/`, `app/Services/SaleService.php` |
| 13 | MVC & Service Layer | Pemisahan `routes/web.php`, `Controllers`, `Services` (`PricingService`, `SaleService`, `ReportService`, `DashboardService`), `Models`, dan `views` | `routes/`, `app/`, `resources/views/` |
| 14 | Testing & Publikasi | Unit & Feature tests PHPUnit, riwayat commit Git bertahap, dokumentasi `docs/TUGAS-14-PENERAPAN-PBO.md` & `README.md` | `tests/Unit/`, `tests/Feature/`, `docs/` |

## Instalasi
Pastikan PHP 8.3+, Composer, dan MySQL telah aktif.

1. Masuk ke folder project, lalu install dependensi jika `vendor/` belum tersedia:
   ```bash
   composer install
   ```
2. Salin `.env.example` menjadi `.env`:
   ```bash
   copy .env.example .env
   ```
3. Buat database MySQL bernama `pos_smartcash` (atau langsung impor file `database/pos_smartcash.sql` via phpMyAdmin) dan sesuaikan kredensial di `.env`.
4. Jika menggunakan migrasi Laravel, jalankan key generate, migrasi + seeder, dan server lokal:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
5. Buka `http://127.0.0.1:8000` (atau `http://localhost/pos-smartcash/` melalui Apache XAMPP — `.htaccess` di root dan `public/.htaccess` sudah tersedia).

## Akun Demo
- **Admin**: `admin@smartcash.test` / `password`
- **Kasir (User)**: `kasir@smartcash.test` / `password`

## Pengujian
Jalankan seluruh unit test & feature test (menggunakan SQLite in-memory sesuai `phpunit.xml`):
```bash
php artisan test
```
Atau langsung menggunakan PHPUnit:
```bash
php vendor/phpunit/phpunit/phpunit
```

## Video Demonstrasi
Tambahkan tautan video YouTube setelah rekaman demo selesai: `[[Link YouTube](https://youtu.be/rP1V8N3V9BQ?is=_b1asrAZGSEeYwB2)]`.

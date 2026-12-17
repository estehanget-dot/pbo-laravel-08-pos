# Tugas 14 — Penerapan Pemrograman Berorientasi Objek (PBO)
**Studi Kasus:** Aplikasi Point of Sale **SmartCash POS** (`pbo-laravel-08-pos` / Laravel 13, PHP 8.3+)
**Cakupan Fitur:** Transaksi kasir, produk, diskon, pembayaran, dan laporan penjualan
**Arsitektur Utama PBO:** `DiscountStrategy (Abstract) -> MemberDiscount, PromoDiscount, PointDiscount; ReceiptInterface`

---

## 1. Tujuan Tugas
Membuktikan kesesuaian kode terhadap ketentuan studi kasus **`pbo-laravel-08-pos`** (transaksi kasir, produk, diskon, pembayaran, dan laporan penjualan dengan `DiscountStrategy (Abstract) -> MemberDiscount, PromoDiscount` serta `ReceiptInterface`) sekaligus penerapan lengkap **14 konsep Pemrograman Berorientasi Objek (PBO)** pada aplikasi web Laravel yang siap digunakan secara nyata (*real-world ready*), lengkap dengan pengujian PHPUnit dan dokumentasi teknis.

---

## 2. Arsitektur Aplikasi (MVC + Domain + Service Layer)

```text
routes/web.php
   └── Middleware (auth, guest, role:admin)
         └── Controllers (Auth, Dashboard, Sale, Product, Category, Member, Promo, Report, User, Profile)
               ├── Services (SaleService, PricingService, ReportService, DashboardService)
               │     ├── Domain Objects (SaleCart, CartItem, DiscountStrategy, MemberDiscount, PromoDiscount, PointDiscount, Payment, Receipt)
               │     ├── Interfaces (DiscountInterface, ReceiptInterface)
               │     ├── Traits (FormatsCurrency)
               │     └── Exceptions (InsufficientStockException, InvalidPaymentException, SaleProcessException)
               └── Models Eloquent (User, Category, Product, Member, Promo, Sale, SaleItem)
                     └── Blade Views (resources/views/*)
```

---

## 3. Pemetaan Lengkap 14 Materi PBO

| No | Materi PBO | Penerapan Konkret di Project | File Utama |
|---|---|---|---|
| 1 | **Class** | Definisi blueprint objek bisnis murni di luar framework MVC | `app/Domain/CartItem.php`, `SaleCart.php`, `DiscountStrategy.php`, `MemberDiscount.php`, `PromoDiscount.php`, `PointDiscount.php`, `Payment.php`, `Receipt.php` |
| 2 | **Object** | Instansiasi objek domain (`new SaleCart()`, `new CartItem()`, `new Payment()`, `new Receipt()`, `new MemberDiscount()`, `new PromoDiscount()`, `new PointDiscount()`) saat transaksi diproses | `app/Services/SaleService.php`, `app/Services/PricingService.php` |
| 3 | **Property & Method** | Atribut domain (`$productId`, `$quantity`, `$price`, `$rate`, `$maximum`, `$points`, `$method`, `$paid`) beserta method bisnis (`getSubtotal()`, `subtotal()`, `totalQuantity()`, `calculate()`, `change()`, `generateReceipt()`, `toPlainText()`) | `app/Domain/*.php` |
| 4 | **Constructor & Destructor** | `__construct()` untuk inisialisasi & validasi awal pada `CartItem`, `SaleCart`, `DiscountStrategy`, `PromoDiscount`, `PointDiscount`, `Payment`, `Receipt`, dan Dependency Injection pada `SaleService`; `__destruct()` pada `SaleCart` untuk membersihkan item di memori | `app/Domain/SaleCart.php`, `app/Domain/CartItem.php`, `app/Domain/Payment.php`, `app/Domain/Receipt.php`, `app/Services/SaleService.php` |
| 5 | **Encapsulation** | Properti `private` & `protected` diakses melalui getter dan setter bervalidasi (mis. `CartItem::setQuantity()`, `CartItem::setPrice()`, `DiscountStrategy::setRate()`, `PromoDiscount::setMaximum()`, `PointDiscount::setPoints()`, `Payment::setPaid()`) | `app/Domain/CartItem.php`, `app/Domain/DiscountStrategy.php`, `app/Domain/PromoDiscount.php`, `app/Domain/PointDiscount.php`, `app/Domain/Payment.php` |
| 6 | **Inheritance** | Pewarisan `extends` dari `abstract class DiscountStrategy` ke 3 child class (`MemberDiscount`, `PromoDiscount`, `PointDiscount`) | `app/Domain/DiscountStrategy.php`, `MemberDiscount.php`, `PromoDiscount.php`, `PointDiscount.php` |
| 7 | **Polymorphism** | Method overriding `calculate(float $subtotal)` dan `getLabel()` pada masing-masing strategi diskon, serta pemanggilan polimorfik via type-hint `PricingService::applyStrategy(DiscountStrategy $strategy, float $subtotal)` | `app/Services/PricingService.php`, `app/Domain/MemberDiscount.php`, `PromoDiscount.php`, `PointDiscount.php` |
| 8 | **Abstraction** | `abstract class DiscountStrategy` mendefinisikan kontrak method abstrak `calculate()` dan `getLabel()` sehingga tidak dapat diinstansiasi langsung (teruji via `ReflectionClass::isAbstract()`) | `app/Domain/DiscountStrategy.php`, `tests/Unit/PboDomainTest.php` |
| 9 | **Interface** | `DiscountInterface` (diimplementasikan `DiscountStrategy`) dan `ReceiptInterface` (`generateReceipt(): array`, `toPlainText(): string` diimplementasikan `Receipt`) | `app/Interfaces/DiscountInterface.php`, `app/Interfaces/ReceiptInterface.php`, `app/Domain/Receipt.php` |
| 10 | **Static, Final, & Trait** | Trait `FormatsCurrency` (`rupiah()`, `formatRupiah()`) dipakai ulang di 7 class (`Receipt`, `PricingService`, `SaleService`, `ReportService`, `Product`, `Promo`, `Sale`); `final class` (`CartItem`, `MemberDiscount`, `PointDiscount`, `Receipt`, `PricingService`); `final` method (`PricingService::total()`); `static` method & `const` (`Payment::supportedMethods()`, `Payment::ALLOWED_METHODS`, `PointDiscount::RUPIAH_PER_POINT`, `PricingService::calculateEarnedPoints()`, `PricingService::taxRate()`) | `app/Traits/FormatsCurrency.php`, `app/Domain/*.php`, `app/Services/PricingService.php`, `app/Models/*.php` |
| 11 | **Exception Handling** | Custom exception (`InsufficientStockException`, `InvalidPaymentException`, `SaleProcessException`) dan penanganan blok `try-catch` dengan rollback transaksi database pada `SaleService::checkout()`, `SaleService::voidSale()`, serta `SaleController` | `app/Exceptions/*.php`, `app/Services/SaleService.php`, `app/Http/Controllers/SaleController.php` |
| 12 | **Relasi Objek & Database** | Pemetaan 9 tabel (`users`, `categories`, `products`, `members`, `promos`, `sales`, `sale_items`, `stock_movements`, `store_settings`) dengan relasi Eloquent ORM (`hasMany`, `belongsTo`), Factory, Seeder, file SQL siap impor (`database/pos_smartcash.sql`), dan integrasi objek domain (`SaleCart`, `CartItem`, `Payment`, `Receipt`) ke model Eloquent | `app/Models/*.php`, `database/migrations/*.php`, `database/factories/*.php`, `database/pos_smartcash.sql` |
| 13 | **MVC & Service Layer** | Pemisahan tanggung jawab: Routing (`routes/web.php`), Middleware (`RoleMiddleware`), Controller tipis (`app/Http/Controllers/`), Service bisnis (`app/Services/`), Model (`app/Models/`), dan View Blade responsif (`resources/views/`) | `routes/web.php`, `app/Http/`, `app/Services/`, `resources/views/` |
| 14 | **Testing & Publikasi** | Pengujian otomatis Unit Test & Feature Test PHPUnit (SQLite `:memory:`), command `php artisan test`, histori commit Git bertahap, konfigurasi produksi (`config/pos.php`, `.htaccess`), dan dokumentasi lengkap | `tests/Unit/`, `tests/Feature/`, `app/Console/Commands/TestCommand.php`, `docs/`, `README.md` |

---

## 4. Fitur Operasional Nyata (Real-World POS Features)
Selain memenuhi seluruh 14 konsep PBO, aplikasi telah dilengkapi fitur operasional toko nyata:
1. **Autentikasi & Otorisasi 2 Role**: Admin (akses penuh) dan Kasir/User (kasir, transaksi pribadi, katalog read-only, member, laporan pribadi), ditambah menu **Profil Saya** untuk update akun dan ganti password secara mandiri.
2. **Transaksi Kasir Cepat**: Pencarian nama/SKU (mendukung shortcut `Enter` seperti barcode scanner), tab kategori, agregasi item duplikat, tombol `Uang Pas` & pecahan cepat (`+10rb`, `+50rb`, `+100rb`), validasi nominal bayar real-time, serta penguncian stok atomik (`DB::transaction()` + `lockForUpdate()`).
3. **Multi-Layer Discount & Loyalty Tier**: Diskon Member 5%, Kode Promo tervalidasi tanggal & minimal belanja, penukaran poin (`1 poin = Rp 100`), perolehan poin otomatis (`1 poin / Rp 10.000`), dan progress tier (`Regular` → `Silver` → `Gold` → `Platinum`) pada halaman detail member.
4. **Struk Resmi & Pembatalan Transaksi (Void)**: Identitas toko dari `config/pos.php`, cetak struk (`window.print()`), format struk teks thermal + tombol salin teks, serta fitur **Void Transaksi** (khusus Admin) yang mengembalikan stok produk dan poin member secara atomik sekaligus mengecualikan transaksi void dari omzet dashboard/laporan.
5. **Penyesuaian Stok, Mutasi Audit & Laba Kotor**: Restok / koreksi stok dengan catatan, pencatatan otomatis setiap perubahan stok di tabel `stock_movements` (`/stok`), harga modal (HPP) & estimasi laba kotor di laporan penjualan, halaman pengaturan toko dinamis (`/pengaturan`), validasi berbahasa Indonesia (`lang/id/`), halaman error kustom (`403`, `404`, `419`, `500`), dan ekspor CSV UTF-8 BOM.

---

## 5. Cara Menjalankan & Menguji
1. Ekstrak proyek dan pastikan PHP 8.3+, MySQL (XAMPP), dan Composer tersedia.
2. Salin `.env.example` menjadi `.env` (jika belum ada), buat database MySQL `pos_smartcash`.
3. Jalankan migrasi & seeder:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```
4. Jalankan server lokal atau akses via Apache XAMPP (`public/.htaccess` sudah tersedia):
   ```bash
   php artisan serve
   ```
5. Jalankan seluruh pengujian otomatis:
   ```bash
   php artisan test
   ```

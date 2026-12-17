# Catatan Pembuktian 14 Materi PBO (pbo-laravel-08-pos)

1. **Class**: Tunjukkan class domain buatan sendiri di `app/Domain/` (`CartItem`, `SaleCart`, `DiscountStrategy`, `MemberDiscount`, `PromoDiscount`, `PointDiscount`, `Payment`, `Receipt`).
2. **Object**: Tunjukkan instansiasi object `SaleCart`, `CartItem`, `Payment`, `Receipt` di `app/Services/SaleService.php` serta strategi diskon di `app/Services/PricingService.php`.
3. **Property & Method**: Tunjukkan atribut dan method bisnis pada `CartItem`, `SaleCart`, `Payment`, dan `PromoDiscount`.
4. **Constructor & Destructor**: Tunjukkan `__construct()` pada `CartItem`, `SaleCart`, `Payment`, `Receipt` dan `__destruct()` pada `SaleCart`.
5. **Encapsulation**: Tunjukkan properti `private`/`protected` beserta getter/setter tervalidasi pada `CartItem`, `DiscountStrategy`, `PromoDiscount`, `PointDiscount`, dan `Payment`.
6. **Inheritance**: Tunjukkan `abstract class DiscountStrategy` sebagai parent dan 3 child class (`MemberDiscount`, `PromoDiscount`, `PointDiscount`) yang menggunakan `extends`.
7. **Polymorphism**: Tunjukkan overriding method `calculate()` dan `getLabel()` pada `MemberDiscount`, `PromoDiscount`, dan `PointDiscount`, serta `PricingService::applyStrategy(DiscountStrategy $strategy, float $subtotal)`.
8. **Abstraction**: Tunjukkan `abstract class DiscountStrategy` yang tidak dapat diinstansiasi langsung (diverifikasi juga di `PboDomainTest`).
9. **Interface**: Tunjukkan `app/Interfaces/DiscountInterface.php` dan `app/Interfaces/ReceiptInterface.php` beserta implementasinya di `DiscountStrategy` dan `Receipt`.
10. **Static, Final, & Trait**: Tunjukkan trait `FormatsCurrency` (`app/Traits/FormatsCurrency.php`) yang dipakai ulang di banyak class, method `static` (`rupiah()`, `supportedMethods()`, `taxRate()`, `calculateEarnedPoints()`), serta `final class` (`CartItem`, `MemberDiscount`, `PointDiscount`, `Receipt`, `PricingService`) dan `final` method (`PricingService::total()`).
11. **Exception Handling**: Tunjukkan custom exception `InsufficientStockException`, `InvalidPaymentException`, dan `SaleProcessException` beserta blok `try-catch` di `SaleService::checkout()` dan `SaleController::store()`.
12. **Relasi Objek & Database**: Tunjukkan integrasi objek domain dengan model Eloquent (`Category`, `Product`, `Member`, `Promo`, `Sale`, `SaleItem`, `User`).
13. **MVC & Service Layer**: Tunjukkan alur bersih `routes/web.php` → `Controllers` → `Services` (`SaleService`, `PricingService`, `ReportService`, `DashboardService`) → `Models` → `resources/views`.
14. **Testing & Publikasi**: Jalankan `php artisan test`, tunjukkan riwayat commit Git bertahap (`git log --oneline`), dokumentasi lengkap di `docs/TUGAS-14-PENERAPAN-PBO.md`, dan `README.md`.

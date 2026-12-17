<?php

namespace Tests\Unit;

use App\Domain\CartItem;
use App\Domain\DiscountStrategy;
use App\Domain\MemberDiscount;
use App\Domain\Payment;
use App\Domain\PointDiscount;
use App\Domain\PromoDiscount;
use App\Domain\Receipt;
use App\Domain\SaleCart;
use App\Exceptions\InvalidPaymentException;
use App\Interfaces\DiscountInterface;
use App\Interfaces\ReceiptInterface;
use App\Services\PricingService;
use App\Traits\FormatsCurrency;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class PboDomainTest extends TestCase
{
    public function test_cart_item_encapsulation_and_validation(): void
    {
        $item = new CartItem(1, 'Roti Cokelat', 2, 12000);

        $this->assertSame(1, $item->getProductId());
        $this->assertSame('Roti Cokelat', $item->getName());
        $this->assertSame(2, $item->getQuantity());
        $this->assertSame(12000.0, $item->getPrice());
        $this->assertSame(24000.0, $item->getSubtotal());

        $item->setQuantity(4);
        $this->assertSame(48000.0, $item->getSubtotal());

        $this->expectException(\InvalidArgumentException::class);
        $item->setQuantity(0);
    }

    public function test_sale_cart_aggregates_duplicate_products(): void
    {
        $cart = new SaleCart([
            new CartItem(10, 'Air Mineral', 2, 5000),
        ]);
        $cart->add(new CartItem(10, 'Air Mineral', 3, 5000));

        $this->assertFalse($cart->isEmpty());
        $this->assertCount(1, $cart->items());
        $this->assertSame(5, $cart->totalQuantity());
        $this->assertSame(25000.0, $cart->subtotal());

        $cart->clear();
        $this->assertTrue($cart->isEmpty());
    }

    public function test_discount_strategy_is_abstract_and_polymorphic(): void
    {
        $reflection = new ReflectionClass(DiscountStrategy::class);
        $this->assertTrue($reflection->isAbstract());

        $member = new MemberDiscount(5);
        $promo = new PromoDiscount(20, 30000, 'HEMAT20');
        $point = new PointDiscount(100);

        $this->assertInstanceOf(DiscountStrategy::class, $member);
        $this->assertInstanceOf(DiscountInterface::class, $member);
        $this->assertInstanceOf(DiscountStrategy::class, $promo);
        $this->assertInstanceOf(DiscountStrategy::class, $point);

        // Polymorphism: calculate() menghasilkan nilai berbeda untuk subtotal yang sama
        $this->assertSame(10000.0, $member->calculate(200000));
        $this->assertSame(30000.0, $promo->calculate(200000));
        $this->assertSame(10000.0, $point->calculate(200000));
        $this->assertNotSame($member->getLabel(), $promo->getLabel());
    }

    public function test_payment_validation_and_custom_exception(): void
    {
        $payment = new Payment('cash', 50000);
        $this->assertSame(15000.0, $payment->change(35000));
        $this->assertArrayHasKey('qris', Payment::supportedMethods());

        $this->expectException(InvalidPaymentException::class);
        $payment->change(60000);
    }

    public function test_payment_rejects_unknown_method(): void
    {
        $this->expectException(InvalidPaymentException::class);
        new Payment('crypto', 10000);
    }

    public function test_receipt_implements_interface_and_uses_trait(): void
    {
        $receipt = new Receipt(
            invoice: 'POS-2026-001',
            lines: [['product' => 'Roti Cokelat', 'quantity' => 2, 'price' => 12000, 'subtotal' => 24000]],
            subtotal: 24000,
            discount: 1200,
            total: 22800,
            paidAmount: 25000,
            changeAmount: 2200,
            method: 'cash',
            cashierName: 'Kasir SmartCash',
            memberName: 'Member Contoh',
            pointsEarned: 2,
            pointsRedeemed: 0,
        );

        $this->assertInstanceOf(ReceiptInterface::class, $receipt);
        $this->assertContains(FormatsCurrency::class, class_uses($receipt));
        $this->assertSame('Rp 22.800', Receipt::rupiah(22800));

        $data = $receipt->generateReceipt();
        $this->assertSame('POS-2026-001', $data['invoice']);
        $this->assertSame('Rp 22.800', $data['total_text']);
        $this->assertSame(24000.0, $receipt->getSubtotal());
        $this->assertSame(1200.0, $receipt->getDiscount());
        $this->assertSame(25000.0, $receipt->getPaidAmount());
        $this->assertSame(2200.0, $receipt->getChangeAmount());
        $this->assertSame('completed', $receipt->getStatus());
        $this->assertArrayHasKey('footer', $data);
        $this->assertStringContainsString('POS-2026-001', $receipt->toPlainText());
    }

    public function test_encapsulation_setters_and_final_declarations(): void
    {
        $promo = new PromoDiscount(15, 25000, '  hemat15 ');
        $this->assertSame('HEMAT15', $promo->getPromoCode());

        $payment = new Payment(' QRIS ', 50000);
        $this->assertSame('qris', $payment->getMethod());
        $payment->setMethod('transfer');
        $this->assertSame('transfer', $payment->getMethod());

        $this->assertTrue((new ReflectionClass(CartItem::class))->isFinal());
        $this->assertTrue((new ReflectionClass(MemberDiscount::class))->isFinal());
        $this->assertTrue((new ReflectionClass(PointDiscount::class))->isFinal());
        $this->assertTrue((new ReflectionClass(Receipt::class))->isFinal());
        $this->assertTrue((new ReflectionClass(PricingService::class))->isFinal());
        $this->assertTrue((new ReflectionMethod(PricingService::class, 'total'))->isFinal());
    }
}

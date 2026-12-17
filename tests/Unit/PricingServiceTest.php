<?php

namespace Tests\Unit;

use App\Domain\MemberDiscount;
use App\Domain\PointDiscount;
use App\Domain\PromoDiscount;
use App\Models\Promo;
use App\Services\PricingService;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    public function test_member_discount_is_five_percent(): void
    {
        $service = new PricingService();
        $this->assertEquals(5000, $service->discount(100000, true, false));
    }

    public function test_promo_discount_is_capped(): void
    {
        $service = new PricingService();
        $this->assertEquals(30000, $service->discount(500000, false, true));
    }

    public function test_breakdown_combines_member_promo_and_points(): void
    {
        $service = new PricingService();
        $promo = new Promo([
            'code' => 'TEST15',
            'discount_percent' => 15,
            'max_discount' => 50000,
            'min_purchase' => 0,
        ]);

        $breakdown = $service->calculateBreakdown(200000, true, $promo, false, 50);

        $this->assertSame(10000.0, $breakdown['member_discount']);
        $this->assertSame(30000.0, $breakdown['promo_discount']);
        $this->assertSame(5000.0, $breakdown['points_discount']);
        $this->assertSame(45000.0, $breakdown['total_discount']);
        $this->assertSame(155000.0, $service->total(200000, $breakdown['total_discount']));
    }

    public function test_polymorphic_strategy_application(): void
    {
        $service = new PricingService();

        $this->assertSame(5000.0, $service->applyStrategy(new MemberDiscount(5), 100000));
        $this->assertSame(30000.0, $service->applyStrategy(new PromoDiscount(20, 30000, 'BIG'), 200000));
        $this->assertSame(2500.0, $service->applyStrategy(new PointDiscount(25), 100000));
    }

    public function test_earned_points_calculation(): void
    {
        $this->assertSame(15, PricingService::calculateEarnedPoints(155000));
        $this->assertSame(0, PricingService::calculateEarnedPoints(9999));
    }
}

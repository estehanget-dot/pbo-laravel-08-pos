<?php

namespace App\Services;

use App\Domain\DiscountStrategy;
use App\Domain\MemberDiscount;
use App\Domain\PointDiscount;
use App\Domain\PromoDiscount;
use App\Models\Promo;
use App\Traits\FormatsCurrency;

final class PricingService
{
    use FormatsCurrency;

    private static function posConfig(string $key, mixed $default): mixed
    {
        if (function_exists('app') && app()->bound('config')) {
            return config($key, $default);
        }

        return $default;
    }

    public static function taxRate(): float
    {
        return 0.0;
    }

    public static function calculateEarnedPoints(float $total): int
    {
        $divisor = max(1, (int) self::posConfig('pos.point_earn_divisor', 10000));

        return (int) floor(max(0, $total) / $divisor);
    }

    public function discount(float $subtotal, bool $isMember, bool $hasPromo): float
    {
        $breakdown = $this->calculateBreakdown($subtotal, $isMember, null, $hasPromo, 0);

        return $breakdown['total_discount'];
    }

    /**
     * Menghitung rincian diskon secara polimorfik menggunakan turunan DiscountStrategy.
     */
    public function calculateBreakdown(
        float $subtotal,
        bool $isMember,
        ?Promo $promo = null,
        bool $useDefaultPromo = false,
        int $redeemPoints = 0
    ): array {
        $strategies = [];
        $memberDiscount = 0.0;
        $promoDiscount = 0.0;
        $pointsDiscount = 0.0;

        if ($isMember) {
            $memberRate = (float) self::posConfig('pos.member_discount_rate', 5);
            $strategy = new MemberDiscount($memberRate);
            $memberDiscount = $this->applyStrategy($strategy, $subtotal);
            $strategies[] = ['label' => $strategy->getLabel(), 'amount' => $memberDiscount];
        }

        if ($promo !== null) {
            $strategy = new PromoDiscount(
                (float) $promo->discount_percent,
                (float) $promo->max_discount,
                $promo->code
            );
            $promoDiscount = $this->applyStrategy($strategy, $subtotal);
            $strategies[] = ['label' => $strategy->getLabel(), 'amount' => $promoDiscount];
        } elseif ($useDefaultPromo) {
            $strategy = new PromoDiscount(10, 30000, 'HEMAT10');
            $promoDiscount = $this->applyStrategy($strategy, $subtotal);
            $strategies[] = ['label' => $strategy->getLabel(), 'amount' => $promoDiscount];
        }

        $remaining = max(0.0, $subtotal - $memberDiscount - $promoDiscount);

        if ($redeemPoints > 0 && $remaining > 0) {
            $pointValue = max(1, (int) self::posConfig('pos.point_rupiah_value', PointDiscount::RUPIAH_PER_POINT));
            $strategy = new PointDiscount($redeemPoints, $pointValue);
            $pointsDiscount = $this->applyStrategy($strategy, $remaining);
            $strategies[] = ['label' => $strategy->getLabel(), 'amount' => $pointsDiscount];
        }

        $totalDiscount = min($subtotal, round($memberDiscount + $promoDiscount + $pointsDiscount, 2));

        return [
            'member_discount' => $memberDiscount,
            'promo_discount' => $promoDiscount,
            'points_discount' => $pointsDiscount,
            'total_discount' => $totalDiscount,
            'strategies' => $strategies,
        ];
    }

    public function applyStrategy(DiscountStrategy $strategy, float $subtotal): float
    {
        return $strategy->calculate($subtotal);
    }

    final public function total(float $subtotal, float $discount): float
    {
        return max(0.0, round($subtotal - $discount, 2));
    }
}

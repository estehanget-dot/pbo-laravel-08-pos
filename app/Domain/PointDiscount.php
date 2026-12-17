<?php

namespace App\Domain;

final class PointDiscount extends DiscountStrategy
{
    public const RUPIAH_PER_POINT = 100;

    private int $points;
    private int $pointValue;

    public function __construct(int $points = 0, int $pointValue = self::RUPIAH_PER_POINT)
    {
        parent::__construct(0);
        $this->setPoints($points);
        $this->pointValue = max(1, $pointValue);
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function setPoints(int $points): void
    {
        $this->points = max(0, $points);
    }

    public function getPointValue(): int
    {
        return $this->pointValue;
    }

    public function calculate(float $subtotal): float
    {
        if ($subtotal <= 0 || $this->points <= 0) {
            return 0.0;
        }

        return min($subtotal, (float) ($this->points * $this->pointValue));
    }

    public function getLabel(): string
    {
        return "Tukar {$this->points} Poin Member";
    }
}

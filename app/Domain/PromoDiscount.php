<?php

namespace App\Domain;

class PromoDiscount extends DiscountStrategy
{
    private float $maximum;
    private string $promoCode;

    public function __construct(float $rate = 0, float $maximum = 50000, string $promoCode = 'PROMO')
    {
        parent::__construct($rate);
        $this->setMaximum($maximum);
        $this->setPromoCode($promoCode);
    }

    public function getMaximum(): float
    {
        return $this->maximum;
    }

    public function setMaximum(float $maximum): void
    {
        $this->maximum = max(0, $maximum);
    }

    public function getPromoCode(): string
    {
        return $this->promoCode;
    }

    public function setPromoCode(string $promoCode): void
    {
        $normalized = strtoupper(trim($promoCode));
        $this->promoCode = $normalized !== '' ? $normalized : 'PROMO';
    }

    public function calculate(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        return min(round($subtotal * ($this->rate / 100), 2), $this->maximum);
    }

    public function getLabel(): string
    {
        return "Promo {$this->promoCode} ({$this->rate}%)";
    }
}

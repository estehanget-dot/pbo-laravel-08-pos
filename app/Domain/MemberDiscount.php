<?php

namespace App\Domain;

final class MemberDiscount extends DiscountStrategy
{
    public function calculate(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        return round($subtotal * ($this->rate / 100), 2);
    }

    public function getLabel(): string
    {
        return "Diskon Member ({$this->rate}%)";
    }
}

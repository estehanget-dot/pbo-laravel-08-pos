<?php

namespace App\Interfaces;

interface DiscountInterface
{
    public function calculate(float $subtotal): float;

    public function getLabel(): string;
}

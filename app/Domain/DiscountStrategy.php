<?php

namespace App\Domain;

use App\Interfaces\DiscountInterface;

abstract class DiscountStrategy implements DiscountInterface
{
    protected float $rate;

    public function __construct(float $rate = 0)
    {
        $this->setRate($rate);
    }

    abstract public function calculate(float $subtotal): float;

    abstract public function getLabel(): string;

    public function getRate(): float
    {
        return $this->rate;
    }

    public function setRate(float $rate): void
    {
        $this->rate = max(0, min(100, $rate));
    }
}

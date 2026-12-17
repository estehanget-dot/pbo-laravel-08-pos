<?php

namespace App\Domain;

final class CartItem
{
    private int $productId;
    private string $name;
    private int $quantity;
    private float $price;

    public function __construct(int $productId, string $name, int $quantity, float $price)
    {
        if ($quantity < 1 || $price < 0) {
            throw new \InvalidArgumentException('Jumlah minimal 1 dan harga tidak boleh negatif.');
        }

        $this->productId = $productId;
        $this->name = $name;
        $this->quantity = $quantity;
        $this->price = $price;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getSubtotal(): float
    {
        return round($this->quantity * $this->price, 2);
    }

    public function setQuantity(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Jumlah minimal satu.');
        }

        $this->quantity = $quantity;
    }

    public function setPrice(float $price): void
    {
        if ($price < 0) {
            throw new \InvalidArgumentException('Harga tidak boleh negatif.');
        }

        $this->price = $price;
    }
}

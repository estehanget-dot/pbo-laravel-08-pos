<?php

namespace App\Domain;

class SaleCart
{
    /** @var array<int, CartItem> */
    private array $items = [];

    /**
     * @param CartItem[] $items
     */
    public function __construct(array $items = [])
    {
        foreach ($items as $item) {
            $this->add($item);
        }
    }

    public function add(CartItem $item): void
    {
        $id = $item->getProductId();

        if (isset($this->items[$id])) {
            $this->items[$id]->setQuantity($this->items[$id]->getQuantity() + $item->getQuantity());
        } else {
            $this->items[$id] = $item;
        }
    }

    public function remove(int $productId): void
    {
        unset($this->items[$productId]);
    }

    public function clear(): void
    {
        $this->items = [];
    }

    /**
     * @return CartItem[]
     */
    public function items(): array
    {
        return array_values($this->items);
    }

    /**
     * @return CartItem[]
     */
    public function getItems(): array
    {
        return $this->items();
    }

    public function totalQuantity(): int
    {
        return array_sum(array_map(fn(CartItem $i) => $i->getQuantity(), $this->items));
    }

    public function subtotal(): float
    {
        return (float) array_sum(array_map(fn(CartItem $i) => $i->getSubtotal(), $this->items));
    }

    public function isEmpty(): bool
    {
        return count($this->items) === 0;
    }

    public function __destruct()
    {
        $this->items = [];
    }
}

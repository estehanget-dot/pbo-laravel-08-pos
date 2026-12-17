<?php

namespace App\Domain;

use App\Exceptions\InvalidPaymentException;

class Payment
{
    public const ALLOWED_METHODS = ['cash', 'transfer', 'qris'];

    private string $method;
    private float $paid;

    public function __construct(string $method, float $paid)
    {
        $this->setMethod($method);
        $this->setPaid($paid);
    }

    public static function supportedMethods(): array
    {
        return [
            'cash' => 'Tunai',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
        ];
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function setMethod(string $method): void
    {
        $normalized = strtolower(trim($method));
        if (!in_array($normalized, self::ALLOWED_METHODS, true)) {
            throw new InvalidPaymentException('Metode pembayaran tidak dikenal.');
        }

        $this->method = $normalized;
    }

    public function getPaid(): float
    {
        return $this->paid;
    }

    public function setPaid(float $paid): void
    {
        if ($paid < 0) {
            throw new InvalidPaymentException('Nominal pembayaran tidak boleh negatif.');
        }

        $this->paid = $paid;
    }

    public function change(float $total): float
    {
        if ($this->paid < $total) {
            throw new InvalidPaymentException('Nominal pembayaran kurang dari total belanja.');
        }

        return round($this->paid - $total, 2);
    }
}

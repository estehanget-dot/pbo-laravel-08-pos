<?php

namespace App\Interfaces;

interface ReceiptInterface
{
    public function generateReceipt(): array;

    public function toPlainText(): string;
}

<?php

namespace App\Domain;

use App\Interfaces\ReceiptInterface;
use App\Traits\FormatsCurrency;
use Carbon\CarbonInterface;

final class Receipt implements ReceiptInterface
{
    use FormatsCurrency;

    private CarbonInterface $issuedAt;
    private string $footer;

    public function __construct(
        private string $invoice,
        private array $lines,
        private float $subtotal,
        private float $discount,
        private float $total,
        private float $paidAmount,
        private float $changeAmount,
        private string $method,
        private string $cashierName = 'Kasir',
        private ?string $memberName = null,
        private int $pointsEarned = 0,
        private int $pointsRedeemed = 0,
        ?CarbonInterface $issuedAt = null,
        private ?string $storeName = null,
        private ?string $storeAddress = null,
        private ?string $storePhone = null,
        private string $status = 'completed',
        ?string $footer = null,
    ) {
        $this->issuedAt = $issuedAt ?? now();
        $this->storeName = $storeName ?? (string) self::posConfig('pos.store_name', 'SmartCash POS');
        $this->storeAddress = $storeAddress ?? (string) self::posConfig('pos.store_address', '');
        $this->storePhone = $storePhone ?? (string) self::posConfig('pos.store_phone', '');
        $this->footer = $footer ?? (string) self::posConfig('pos.receipt_footer', 'Terima kasih telah berbelanja di SmartCash.');
    }

    private static function posConfig(string $key, mixed $default): mixed
    {
        if (function_exists('app') && app()->bound('config')) {
            return config($key, $default);
        }

        return $default;
    }

    public function getInvoice(): string
    {
        return $this->invoice;
    }

    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    public function getDiscount(): float
    {
        return $this->discount;
    }

    public function getTotal(): float
    {
        return $this->total;
    }

    public function getPaidAmount(): float
    {
        return $this->paidAmount;
    }

    public function getChangeAmount(): float
    {
        return $this->changeAmount;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function generateReceipt(): array
    {
        return [
            'store_name' => $this->storeName,
            'store_address' => $this->storeAddress,
            'store_phone' => $this->storePhone,
            'invoice' => $this->invoice,
            'status' => $this->status,
            'cashier' => $this->cashierName,
            'member' => $this->memberName,
            'lines' => $this->lines,
            'subtotal' => $this->subtotal,
            'subtotal_text' => self::rupiah($this->subtotal),
            'discount' => $this->discount,
            'discount_text' => self::rupiah($this->discount),
            'total' => $this->total,
            'total_text' => self::rupiah($this->total),
            'paid_amount' => $this->paidAmount,
            'paid_text' => self::rupiah($this->paidAmount),
            'change_amount' => $this->changeAmount,
            'change_text' => self::rupiah($this->changeAmount),
            'method' => $this->method,
            'points_earned' => $this->pointsEarned,
            'points_redeemed' => $this->pointsRedeemed,
            'printed_at' => $this->issuedAt->format('d-m-Y H:i'),
            'footer' => $this->footer,
        ];
    }

    public function toPlainText(): string
    {
        $rows = [
            '========= ' . strtoupper((string) $this->storeName) . ' =========',
        ];

        if ($this->storeAddress !== '') {
            $rows[] = $this->storeAddress;
        }
        if ($this->storePhone !== '') {
            $rows[] = 'Telp: ' . $this->storePhone;
        }

        $rows[] = "Invoice : {$this->invoice}";
        $rows[] = 'Tanggal : ' . $this->issuedAt->format('d/m/Y H:i');
        $rows[] = "Kasir   : {$this->cashierName}";

        if ($this->status === 'voided') {
            $rows[] = 'Status  : DIBATALKAN (VOID)';
        }

        if ($this->memberName) {
            $rows[] = "Member  : {$this->memberName}";
        }

        $rows[] = '---------------------------------';

        foreach ($this->lines as $line) {
            $rows[] = sprintf(
                '%s x%d  %s',
                $line['product'],
                $line['quantity'],
                self::rupiah($line['subtotal'])
            );
        }

        $rows[] = '---------------------------------';
        $rows[] = 'Subtotal  : ' . self::rupiah($this->subtotal);
        $rows[] = 'Diskon    : ' . self::rupiah($this->discount);
        $rows[] = 'Total     : ' . self::rupiah($this->total);
        $rows[] = 'Bayar     : ' . self::rupiah($this->paidAmount) . ' (' . strtoupper($this->method) . ')';
        $rows[] = 'Kembali   : ' . self::rupiah($this->changeAmount);

        if ($this->memberName) {
            $rows[] = "Poin +/-  : +{$this->pointsEarned} / -{$this->pointsRedeemed}";
        }

        $rows[] = '=================================';
        $rows[] = '  ' . $this->footer;

        return implode("\n", $rows);
    }
}

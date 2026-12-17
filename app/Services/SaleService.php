<?php

namespace App\Services;

use App\Domain\CartItem;
use App\Domain\Payment;
use App\Domain\PointDiscount;
use App\Domain\Receipt;
use App\Domain\SaleCart;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\SaleProcessException;
use App\Interfaces\ReceiptInterface;
use App\Models\Member;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Traits\FormatsCurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SaleService
{
    use FormatsCurrency;

    public function __construct(private PricingService $pricing)
    {
    }

    public function checkout(array $data, int $userId): Sale
    {
        try {
            return DB::transaction(function () use ($data, $userId) {
                $productRows = $data['items'] ?? [];
                if (count($productRows) === 0) {
                    throw new SaleProcessException('Keranjang masih kosong.');
                }

                // Gabungkan item dengan product_id yang sama sebelum cek stok
                $requestedQuantities = [];
                foreach ($productRows as $row) {
                    $productId = (int) ($row['product_id'] ?? 0);
                    $qty = (int) ($row['quantity'] ?? 0);
                    if ($qty < 1) {
                        throw new SaleProcessException('Jumlah produk minimal 1.');
                    }
                    $requestedQuantities[$productId] = ($requestedQuantities[$productId] ?? 0) + $qty;
                }

                $cart = new SaleCart();
                $lockedProducts = [];

                foreach ($requestedQuantities as $productId => $qty) {
                    $product = Product::lockForUpdate()->findOrFail($productId);

                    if (!$product->is_active) {
                        throw new SaleProcessException("Produk {$product->name} sedang nonaktif.");
                    }

                    if ($product->stock < $qty) {
                        throw new InsufficientStockException("Stok {$product->name} tidak mencukupi (tersedia {$product->stock}).");
                    }

                    $cart->add(new CartItem($product->id, $product->name, $qty, (float) $product->price));
                    $lockedProducts[$product->id] = $product;
                }

                if ($cart->isEmpty()) {
                    throw new SaleProcessException('Keranjang masih kosong.');
                }

                $subtotal = $cart->subtotal();

                $member = null;
                if (!empty($data['member_id'])) {
                    $member = Member::lockForUpdate()->findOrFail((int) $data['member_id']);
                }

                $redeemPoints = (int) ($data['redeem_points'] ?? 0);
                if ($redeemPoints > 0) {
                    if ($member === null) {
                        throw new SaleProcessException('Penukaran poin hanya berlaku untuk member terdaftar.');
                    }
                    if ($redeemPoints > $member->points) {
                        throw new SaleProcessException("Poin member tidak mencukupi (tersedia {$member->points} poin).");
                    }
                }

                $promo = null;
                if (!empty($data['promo_id'])) {
                    $promo = Promo::findOrFail((int) $data['promo_id']);
                    if (!$promo->isValidForSubtotal($subtotal)) {
                        throw new SaleProcessException(
                            "Promo {$promo->code} tidak berlaku (minimal belanja " . self::rupiah((float) $promo->min_purchase) . ').'
                        );
                    }
                }

                $useDefaultPromo = $promo === null && !empty($data['use_promo']);
                $breakdown = $this->pricing->calculateBreakdown(
                    $subtotal,
                    $member !== null,
                    $promo,
                    $useDefaultPromo,
                    $redeemPoints
                );

                // Hitung poin yang benar-benar terpakai sesuai nilai potongan poin
                $pointValue = max(1, (int) config('pos.point_rupiah_value', PointDiscount::RUPIAH_PER_POINT));
                $actualPointsRedeemed = $redeemPoints > 0
                    ? (int) min($redeemPoints, ceil($breakdown['points_discount'] / $pointValue))
                    : 0;

                $discount = $breakdown['total_discount'];
                $total = $this->pricing->total($subtotal, $discount);

                $payment = new Payment($data['payment_method'], (float) $data['paid_amount']);
                $change = $payment->change($total);

                $pointsEarned = $member !== null ? PricingService::calculateEarnedPoints($total) : 0;

                $sale = Sale::create([
                    'invoice' => 'POS-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'user_id' => $userId,
                    'member_id' => $member?->id,
                    'promo_id' => $promo?->id,
                    'subtotal' => $subtotal,
                    'member_discount' => $breakdown['member_discount'],
                    'promo_discount' => $breakdown['promo_discount'],
                    'points_discount' => $breakdown['points_discount'],
                    'discount' => $discount,
                    'total' => $total,
                    'payment_method' => $payment->getMethod(),
                    'paid_amount' => $payment->getPaid(),
                    'change_amount' => $change,
                    'points_redeemed' => $actualPointsRedeemed,
                    'points_earned' => $pointsEarned,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'completed',
                ]);

                foreach ($cart->items() as $cartItem) {
                    $product = $lockedProducts[$cartItem->getProductId()];
                    $stockBefore = (int) $product->stock;
                    $qty = $cartItem->getQuantity();

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'price' => $cartItem->getPrice(),
                        'cost_price' => (float) $product->cost_price,
                        'subtotal' => $cartItem->getSubtotal(),
                    ]);

                    $product->decrement('stock', $qty);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $userId,
                        'type' => 'sale',
                        'quantity_change' => -$qty,
                        'stock_before' => $stockBefore,
                        'stock_after' => max(0, $stockBefore - $qty),
                        'reference' => $sale->invoice,
                        'notes' => 'Penjualan kasir',
                    ]);
                }

                if ($member !== null) {
                    $updatedPoints = max(0, $member->points - $actualPointsRedeemed + $pointsEarned);
                    $member->update(['points' => $updatedPoints]);
                }

                return $sale->load(['items.product', 'member', 'user', 'promo']);
            });
        } catch (InsufficientStockException | InvalidPaymentException | SaleProcessException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw new SaleProcessException('Transaksi gagal diproses. Periksa data dan coba kembali.', 0, $e);
        }
    }

    public function voidSale(Sale $sale, int $adminUserId, string $reason): Sale
    {
        try {
            return DB::transaction(function () use ($sale, $adminUserId, $reason) {
                $lockedSale = Sale::with('items')
                    ->lockForUpdate()
                    ->findOrFail($sale->id);

                if ($lockedSale->isVoided()) {
                    throw new SaleProcessException('Transaksi ini sudah pernah dibatalkan.');
                }

                foreach ($lockedSale->items as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product !== null) {
                        $stockBefore = (int) $product->stock;
                        $product->increment('stock', $item->quantity);

                        StockMovement::create([
                            'product_id' => $product->id,
                            'user_id' => $adminUserId,
                            'type' => 'void',
                            'quantity_change' => (int) $item->quantity,
                            'stock_before' => $stockBefore,
                            'stock_after' => $stockBefore + (int) $item->quantity,
                            'reference' => $lockedSale->invoice,
                            'notes' => 'Pembatalan transaksi: ' . trim($reason),
                        ]);
                    }
                }

                if ($lockedSale->member_id !== null) {
                    $member = Member::lockForUpdate()->find($lockedSale->member_id);
                    if ($member !== null) {
                        $revertedPoints = max(
                            0,
                            $member->points - (int) $lockedSale->points_earned + (int) $lockedSale->points_redeemed
                        );
                        $member->update(['points' => $revertedPoints]);
                    }
                }

                $lockedSale->update([
                    'status' => 'voided',
                    'voided_at' => now(),
                    'voided_by' => $adminUserId,
                    'void_reason' => trim($reason),
                ]);

                return $lockedSale->fresh(['items.product', 'member', 'user', 'promo', 'voidedBy']);
            });
        } catch (SaleProcessException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw new SaleProcessException('Pembatalan transaksi gagal diproses.', 0, $e);
        }
    }

    public function receiptObject(Sale $sale): ReceiptInterface
    {
        $lines = $sale->items->map(fn($i) => [
            'product' => $i->product->name,
            'quantity' => $i->quantity,
            'price' => (float) $i->price,
            'subtotal' => (float) $i->subtotal,
        ])->all();

        return new Receipt(
            invoice: $sale->invoice,
            lines: $lines,
            subtotal: (float) $sale->subtotal,
            discount: (float) $sale->discount,
            total: (float) $sale->total,
            paidAmount: (float) $sale->paid_amount,
            changeAmount: (float) $sale->change_amount,
            method: $sale->payment_method,
            cashierName: $sale->user->name ?? 'Kasir',
            memberName: $sale->member?->name,
            pointsEarned: (int) $sale->points_earned,
            pointsRedeemed: (int) $sale->points_redeemed,
            issuedAt: $sale->created_at,
            status: $sale->status ?? 'completed',
        );
    }

    public function receipt(Sale $sale): array
    {
        return $this->receiptObject($sale)->generateReceipt();
    }
}

@extends('layouts.app')
@section('title', 'Struk Transaksi')
@section('crumb', 'Transaksi / Struk')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">BUKTI PEMBAYARAN</span>
        <h1>{{ $sale->isVoided() ? 'Transaksi Dibatalkan' : 'Transaksi Berhasil' }}</h1>
        <p>Struk transaksi {{ $sale->invoice }}</p>
    </div>
    <div class="heading-actions">
        <button class="btn dark" type="button" onclick="window.print()">Cetak Struk</button>
        <button class="btn light" type="button" id="copy-receipt-btn">Salin Teks</button>
        <a class="btn light" href="{{ route('sales.index') }}">Riwayat Transaksi</a>
        <a class="btn primary" href="{{ route('sales.create') }}">Transaksi Baru</a>
    </div>
</div>

@if($sale->isVoided())
    <div class="alert error">
        <b>Transaksi ini telah dibatalkan (VOID)</b>
        @if($sale->voided_at) pada {{ $sale->voided_at->format('d/m/Y H:i') }} @endif
        @if($sale->voidedBy) oleh {{ $sale->voidedBy->name }} @endif.
        @if($sale->void_reason) Alasan: {{ $sale->void_reason }} @endif
    </div>
@endif

<div class="receipt-print panel">
    <div class="receipt-head">{{ strtoupper($receipt['store_name']) }}</div>
    @if(!empty($receipt['store_address']) || !empty($receipt['store_phone']))
        <p class="muted center" style="margin-bottom:4px">
            {{ $receipt['store_address'] }}
            @if(!empty($receipt['store_address']) && !empty($receipt['store_phone'])) · @endif
            {{ $receipt['store_phone'] }}
        </p>
    @endif
    <p class="muted center">BUKTI PEMBAYARAN RESMI</p>
    <hr>
    <p>
        Invoice: <b>{{ $sale->invoice }}</b><br>
        Tanggal: {{ $sale->created_at->format('d/m/Y H:i') }}<br>
        Kasir: {{ $sale->user->name ?? '-' }}<br>
        Metode: {{ strtoupper($sale->payment_method) }}
        @if($sale->member)
            <br>Member: {{ $sale->member->name }} (Sisa poin: {{ $sale->member->points }})
        @endif
        @if($sale->promo)
            <br>Promo: {{ $sale->promo->code }} ({{ $sale->promo->name }})
        @endif
    </p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $i)
                    <tr>
                        <td>{{ $i->product->name }}</td>
                        <td>Rp {{ number_format($i->price, 0, ',', '.') }}</td>
                        <td>{{ $i->quantity }}</td>
                        <td>Rp {{ number_format($i->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <hr>
    <div class="summary-row"><span>Subtotal</span><b>{{ $receipt['subtotal_text'] }}</b></div>
    @if((float) $sale->member_discount > 0)
        <div class="summary-row"><span>Diskon Member (5%)</span><b>− Rp {{ number_format($sale->member_discount, 0, ',', '.') }}</b></div>
    @endif
    @if((float) $sale->promo_discount > 0)
        <div class="summary-row"><span>Diskon Promo</span><b>− Rp {{ number_format($sale->promo_discount, 0, ',', '.') }}</b></div>
    @endif
    @if((float) $sale->points_discount > 0)
        <div class="summary-row"><span>Tukar {{ $sale->points_redeemed }} Poin</span><b>− Rp {{ number_format($sale->points_discount, 0, ',', '.') }}</b></div>
    @endif
    <div class="summary-row"><span>Total Diskon</span><b>{{ $receipt['discount_text'] }}</b></div>
    <div class="summary-row total-row"><span>Total Akhir</span><b>{{ $receipt['total_text'] }}</b></div>
    <div class="summary-row"><span>Dibayar ({{ strtoupper($sale->payment_method) }})</span><b>{{ $receipt['paid_text'] }}</b></div>
    <div class="summary-row"><span>Kembalian</span><b>{{ $receipt['change_text'] }}</b></div>

    @if($sale->member)
        <hr>
        <div class="summary-row"><span>Poin Diperoleh</span><b>+{{ $sale->points_earned }} poin</b></div>
        <div class="summary-row"><span>Poin Ditukar</span><b>{{ $sale->points_redeemed }} poin</b></div>
    @endif

    @if($sale->notes)
        <p class="muted">Catatan: {{ $sale->notes }}</p>
    @endif

    <p class="center muted">{{ $receipt['footer'] }}</p>

    <details class="no-print">
        <summary class="muted" style="cursor:pointer;font-size:12px">Lihat format struk teks (ReceiptInterface::toPlainText)</summary>
        <pre class="receipt-raw" id="receipt-plain-text">{{ $receiptText }}</pre>
    </details>

    @if(auth()->user()->role === 'admin' && !$sale->isVoided())
        <form method="POST" action="{{ route('sales.void', $sale) }}" class="void-box no-print" onsubmit="return confirm('Batalkan transaksi ini? Stok produk dan poin member akan dikembalikan.')">
            @csrf
            <label>Batalkan Transaksi (Admin)</label>
            <div class="void-row">
                <input name="void_reason" placeholder="Alasan pembatalan (misal: salah input barang)..." required maxlength="255">
                <button class="btn danger-btn" type="submit">Void Transaksi</button>
            </div>
        </form>
    @endif
</div>

<script>
document.getElementById('copy-receipt-btn')?.addEventListener('click', async function () {
    const text = document.getElementById('receipt-plain-text')?.textContent || '';
    try {
        await navigator.clipboard.writeText(text);
        this.textContent = 'Tersalin ✓';
        setTimeout(() => { this.textContent = 'Salin Teks'; }, 2000);
    } catch (e) {
        alert('Salin otomatis tidak didukung browser ini. Silakan salin dari kotak format struk teks.');
    }
});
</script>
@endsection

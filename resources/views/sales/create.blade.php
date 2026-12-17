@extends('layouts.app')
@section('title', 'Kasir / POS')
@section('crumb', 'Kasir')

@section('content')
@php
    $memberRate = (float) config('pos.member_discount_rate', 5);
    $pointValue = max(1, (int) config('pos.point_rupiah_value', 100));
@endphp
<div class="page-heading">
    <div>
        <span class="eyebrow">POINT OF SALE</span>
        <h1>Transaksi Kasir</h1>
        <p>Pilih produk, terapkan member/promo/poin, lalu proses pembayaran.</p>
    </div>
</div>

<form method="POST" action="{{ route('sales.store') }}" class="pos-layout" id="pos-form">
    @csrf
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Produk</h2>
                <p>Klik produk atau tekan Enter di kolom cari SKU untuk menambah</p>
            </div>
            <input id="product-search" class="search-small" placeholder="Cari nama atau scan SKU...">
        </div>

        <div class="category-tabs" id="category-tabs">
            <button type="button" class="cat-tab active" data-category="">Semua</button>
            @foreach($categories as $c)
                <button type="button" class="cat-tab" data-category="{{ $c->id }}">{{ $c->name }}</button>
            @endforeach
        </div>

        <div class="product-grid" id="product-grid">
            @forelse($products as $p)
                <button
                    type="button"
                    class="product-tile"
                    data-id="{{ $p->id }}"
                    data-category="{{ $p->category_id }}"
                    data-name="{{ $p->name }}"
                    data-sku="{{ $p->sku }}"
                    data-stock="{{ $p->stock }}"
                    data-price="{{ (float) $p->price }}"
                >
                    <span class="product-symbol">▣</span>
                    <b>{{ $p->name }}</b>
                    <small>{{ $p->sku }} · Stok {{ $p->stock }}</small>
                    <strong>Rp {{ number_format($p->price, 0, ',', '.') }}</strong>
                </button>
            @empty
                <p class="empty">Tidak ada produk aktif yang memiliki stok.</p>
            @endforelse
        </div>
    </div>

    <div class="panel checkout">
        <h2>Ringkasan Pesanan</h2>
        <div id="cart-lines" class="cart-lines">
            <p class="empty">Belum ada produk dipilih.</p>
        </div>

        <div class="checkout-fields">
            <label>Member (Diskon {{ rtrim(rtrim(number_format($memberRate, 2), '0'), '.') }}% + Poin Reward)</label>
            <select name="member_id" id="member-select">
                <option value="" data-points="0">Tanpa member</option>
                @foreach($members as $m)
                    <option
                        value="{{ $m->id }}"
                        data-points="{{ $m->points }}"
                        @selected(old('member_id') == $m->id)
                    >
                        {{ $m->name }} ({{ $m->phone }} · {{ $m->points }} poin)
                    </option>
                @endforeach
            </select>

            <div id="redeem-box" style="display:none">
                <label>Tukar Poin Member (1 poin = Rp{{ number_format($pointValue, 0, ',', '.') }}, tersedia <span id="available-points">0</span> poin)</label>
                <input type="number" min="0" step="1" name="redeem_points" id="redeem-points" value="{{ old('redeem_points', 0) }}">
            </div>

            <label>Promo Berlaku</label>
            <select name="promo_id" id="promo-select">
                <option value="" data-rate="0" data-max="0" data-min="0">Tanpa promo</option>
                @foreach($promos as $promo)
                    <option
                        value="{{ $promo->id }}"
                        data-rate="{{ (float) $promo->discount_percent }}"
                        data-max="{{ (float) $promo->max_discount }}"
                        data-min="{{ (float) $promo->min_purchase }}"
                        @selected(old('promo_id') == $promo->id)
                    >
                        {{ $promo->code }} — {{ $promo->name }} ({{ rtrim(rtrim(number_format($promo->discount_percent, 2), '0'), '.') }}%, maks Rp{{ number_format($promo->max_discount, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
            <small id="promo-note" class="muted" style="display:block;margin-top:4px"></small>

            <div class="summary-box">
                <div class="summary-row"><span>Subtotal</span><b id="subtotal">Rp 0</b></div>
                <div class="summary-row"><span>Diskon Member ({{ rtrim(rtrim(number_format($memberRate, 2), '0'), '.') }}%)</span><b id="member-discount">Rp 0</b></div>
                <div class="summary-row"><span>Diskon Promo</span><b id="promo-discount">Rp 0</b></div>
                <div class="summary-row"><span>Diskon Poin</span><b id="points-discount">Rp 0</b></div>
                <div class="summary-row total-row"><span>Total Bayar</span><b id="total">Rp 0</b></div>
                <div class="summary-row"><span>Estimasi Kembalian</span><b id="change-preview">Rp 0</b></div>
            </div>

            <label>Metode pembayaran</label>
            <select name="payment_method" id="payment-method">
                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai</option>
                <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank</option>
                <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
            </select>

            <label>Jumlah dibayar (Rp)</label>
            <input type="number" min="0" step="1" name="paid_amount" id="paid-amount" required value="{{ old('paid_amount', 0) }}">

            <div class="quick-cash">
                <button type="button" class="quick-btn" id="exact-cash-btn">Uang Pas</button>
                <button type="button" class="quick-btn cash-add" data-add="10000">+10rb</button>
                <button type="button" class="quick-btn cash-add" data-add="50000">+50rb</button>
                <button type="button" class="quick-btn cash-add" data-add="100000">+100rb</button>
            </div>

            <label>Catatan (opsional)</label>
            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Catatan tambahan...">

            <button class="btn primary full" type="submit" id="checkout-submit-btn">Proses Transaksi →</button>
        </div>
    </div>
</form>

<script>
const cart = {};
const fmt = n => 'Rp ' + Math.round(Number(n)).toLocaleString('id-ID');
const memberRate = {{ $memberRate }};
const pointValue = {{ $pointValue }};
let activeCategory = '';
let currentTotal = 0;

function syncSubmitState(hasItems, paid, total) {
    const btn = document.getElementById('checkout-submit-btn');
    if (!btn) return;
    const valid = hasItems && paid >= total;
    btn.disabled = !valid;
    btn.style.opacity = valid ? '1' : '0.6';
}

function updateSummary(subtotal) {
    const memberSelect = document.getElementById('member-select');
    const selectedMember = memberSelect.options[memberSelect.selectedIndex];
    const isMember = memberSelect.value !== '';
    const availablePoints = Number(selectedMember?.dataset.points || 0);

    const redeemBox = document.getElementById('redeem-box');
    const redeemInput = document.getElementById('redeem-points');
    redeemBox.style.display = isMember ? 'block' : 'none';
    document.getElementById('available-points').textContent = availablePoints;
    redeemInput.max = availablePoints;
    if (!isMember) redeemInput.value = 0;

    const memberDisc = isMember ? Math.round(subtotal * (memberRate / 100)) : 0;

    const promoSelect = document.getElementById('promo-select');
    const selectedPromo = promoSelect.options[promoSelect.selectedIndex];
    const promoRate = Number(selectedPromo?.dataset.rate || 0);
    const promoMax = Number(selectedPromo?.dataset.max || 0);
    const promoMin = Number(selectedPromo?.dataset.min || 0);
    const promoNote = document.getElementById('promo-note');

    let promoDisc = 0;
    if (promoSelect.value !== '') {
        if (subtotal < promoMin) {
            promoNote.textContent = 'Minimal belanja promo: ' + fmt(promoMin);
        } else {
            promoNote.textContent = '';
            promoDisc = Math.min(Math.round(subtotal * (promoRate / 100)), promoMax);
        }
    } else {
        promoNote.textContent = '';
    }

    const remaining = Math.max(0, subtotal - memberDisc - promoDisc);
    const redeemPts = Math.min(availablePoints, Math.max(0, Number(redeemInput.value || 0)));
    const pointsDisc = isMember ? Math.min(remaining, redeemPts * pointValue) : 0;

    const totalDiscount = Math.min(subtotal, memberDisc + promoDisc + pointsDisc);
    currentTotal = Math.max(0, subtotal - totalDiscount);

    document.getElementById('subtotal').textContent = fmt(subtotal);
    document.getElementById('member-discount').textContent = fmt(memberDisc);
    document.getElementById('promo-discount').textContent = fmt(promoDisc);
    document.getElementById('points-discount').textContent = fmt(pointsDisc);
    document.getElementById('total').textContent = fmt(currentTotal);

    const paid = Number(document.getElementById('paid-amount').value || 0);
    const change = paid - currentTotal;
    const changeEl = document.getElementById('change-preview');
    changeEl.textContent = change >= 0 ? fmt(change) : 'Kurang ' + fmt(Math.abs(change));
    changeEl.style.color = change >= 0 ? '#16865b' : '#cf3e3a';

    syncSubmitState(Object.keys(cart).length > 0, paid, currentTotal);
}

function render() {
    const box = document.getElementById('cart-lines');
    box.innerHTML = '';
    let sub = 0;

    Object.values(cart).forEach(item => {
        sub += item.price * item.qty;

        const row = document.createElement('div');
        row.className = 'cart-row';

        const info = document.createElement('div');
        const title = document.createElement('b');
        title.textContent = item.name;
        const unitPrice = document.createElement('small');
        unitPrice.textContent = fmt(item.price) + ' × ' + item.qty + ' = ' + fmt(item.price * item.qty);
        info.appendChild(title);
        info.appendChild(unitPrice);

        const qtyWrap = document.createElement('div');
        qtyWrap.className = 'qty';

        const minusBtn = document.createElement('button');
        minusBtn.type = 'button';
        minusBtn.dataset.act = 'minus';
        minusBtn.dataset.id = item.id;
        minusBtn.textContent = '−';

        const qtyVal = document.createElement('b');
        qtyVal.textContent = item.qty;

        const plusBtn = document.createElement('button');
        plusBtn.type = 'button';
        plusBtn.dataset.act = 'plus';
        plusBtn.dataset.id = item.id;
        plusBtn.textContent = '+';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.dataset.act = 'remove';
        removeBtn.dataset.id = item.id;
        removeBtn.className = 'qty-remove';
        removeBtn.title = 'Hapus item';
        removeBtn.textContent = '×';

        qtyWrap.appendChild(minusBtn);
        qtyWrap.appendChild(qtyVal);
        qtyWrap.appendChild(plusBtn);
        qtyWrap.appendChild(removeBtn);

        const inputId = document.createElement('input');
        inputId.type = 'hidden';
        inputId.name = `items[${item.id}][product_id]`;
        inputId.value = item.id;

        const inputQty = document.createElement('input');
        inputQty.type = 'hidden';
        inputQty.name = `items[${item.id}][quantity]`;
        inputQty.value = item.qty;

        row.appendChild(info);
        row.appendChild(qtyWrap);
        row.appendChild(inputId);
        row.appendChild(inputQty);
        box.appendChild(row);
    });

    if (!Object.keys(cart).length) {
        const empty = document.createElement('p');
        empty.className = 'empty';
        empty.textContent = 'Belum ada produk dipilih.';
        box.appendChild(empty);
    }

    updateSummary(sub);
}

function filterProducts() {
    const q = document.getElementById('product-search').value.toLowerCase().trim();
    document.querySelectorAll('.product-tile').forEach(tile => {
        const matchText = tile.dataset.name.toLowerCase().includes(q) || tile.dataset.sku.toLowerCase().includes(q);
        const matchCat = !activeCategory || tile.dataset.category === activeCategory;
        tile.hidden = !(matchText && matchCat);
    });
}

document.querySelectorAll('.product-tile').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        const maxStock = Number(btn.dataset.stock);
        if (!cart[id]) {
            cart[id] = { id, name: btn.dataset.name, price: Number(btn.dataset.price), qty: 0, stock: maxStock };
        }
        if (cart[id].qty < maxStock) {
            cart[id].qty++;
        }
        render();
    });
});

document.getElementById('cart-lines').addEventListener('click', e => {
    const btn = e.target.closest('button');
    if (!btn) return;
    const item = cart[btn.dataset.id];
    if (!item) return;
    if (btn.dataset.act === 'remove') {
        delete cart[btn.dataset.id];
        render();
        return;
    }
    if (btn.dataset.act === 'plus') {
        if (item.qty < item.stock) item.qty++;
    } else {
        item.qty--;
    }
    if (item.qty <= 0) delete cart[btn.dataset.id];
    render();
});

document.getElementById('product-search').addEventListener('input', filterProducts);
document.getElementById('product-search').addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const q = e.target.value.toLowerCase().trim();
    if (!q) return;
    const tiles = Array.from(document.querySelectorAll('.product-tile')).filter(t => !t.hidden);
    const exact = tiles.find(t => t.dataset.sku.toLowerCase() === q) || (tiles.length === 1 ? tiles[0] : null);
    if (exact) {
        exact.click();
        e.target.select();
    }
});

document.getElementById('pos-form').addEventListener('submit', e => {
    const btn = document.getElementById('checkout-submit-btn');
    if (btn?.disabled) {
        e.preventDefault();
        return;
    }
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memproses...';
    }
});
document.getElementById('category-tabs').addEventListener('click', e => {
    const tab = e.target.closest('.cat-tab');
    if (!tab) return;
    document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    activeCategory = tab.dataset.category;
    filterProducts();
});

['member-select', 'promo-select', 'redeem-points', 'paid-amount'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', () => {
        const sub = Object.values(cart).reduce((acc, x) => acc + x.price * x.qty, 0);
        updateSummary(sub);
    });
    document.getElementById(id)?.addEventListener('change', () => {
        const sub = Object.values(cart).reduce((acc, x) => acc + x.price * x.qty, 0);
        updateSummary(sub);
    });
});

document.getElementById('payment-method').addEventListener('change', e => {
    if (e.target.value !== 'cash' && currentTotal > 0) {
        document.getElementById('paid-amount').value = currentTotal;
        const sub = Object.values(cart).reduce((acc, x) => acc + x.price * x.qty, 0);
        updateSummary(sub);
    }
});

document.getElementById('exact-cash-btn').addEventListener('click', () => {
    document.getElementById('paid-amount').value = currentTotal;
    const sub = Object.values(cart).reduce((acc, x) => acc + x.price * x.qty, 0);
    updateSummary(sub);
});

document.querySelectorAll('.cash-add').forEach(btn => {
    btn.addEventListener('click', () => {
        const paidEl = document.getElementById('paid-amount');
        paidEl.value = Number(paidEl.value || 0) + Number(btn.dataset.add);
        const sub = Object.values(cart).reduce((acc, x) => acc + x.price * x.qty, 0);
        updateSummary(sub);
    });
});

@if(old('items'))
const oldItems = @json(old('items'));
Object.values(oldItems).forEach(row => {
    const tile = document.querySelector(`.product-tile[data-id="${row.product_id}"]`);
    if (tile) {
        cart[row.product_id] = {
            id: String(row.product_id),
            name: tile.dataset.name,
            price: Number(tile.dataset.price),
            qty: Math.max(1, Number(row.quantity || 1)),
            stock: Number(tile.dataset.stock)
        };
    }
});
@endif

render();
</script>
@endsection

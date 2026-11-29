@extends('layouts.mainlayout')

@section('title', 'POS Kasir')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">POS Kasir</h2>
    <a href="{{ route('pos.history') }}" class="btn btn-outline-primary">
        <i class="bi bi-clock-history"></i> Riwayat Penjualan
    </a>
</div>

<div id="pos-alert" class="alert alert-danger d-none" role="alert"></div>

<div class="row g-4">
    {{-- ===== Kiri: daftar buku ===== --}}
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header">
                <input type="text" id="search" class="form-control" placeholder="Cari judul atau kode buku..." autofocus>
            </div>
            <div class="table-responsive" style="max-height: 60vh; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light" style="position: sticky; top: 0;">
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Stok</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="product-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== Kanan: keranjang & pembayaran ===== --}}
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header fw-bold">Keranjang</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Buku</th>
                            <th style="width: 130px;" class="text-center">Qty</th>
                            <th class="text-end">Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="cart-body"></tbody>
                </table>
            </div>

            <div class="card-body border-top">
                <div class="d-flex justify-content-between fs-5">
                    <span>Total</span>
                    <strong id="grand-total">Rp 0</strong>
                </div>

                <label for="paid" class="form-label mt-3">Uang dibayarkan (Rp)</label>
                <input type="text" inputmode="numeric" id="paid" class="form-control form-control-lg" placeholder="0" autocomplete="off">

                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-exact">Uang pas</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary quick" data-amount="20000">20.000</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary quick" data-amount="50000">50.000</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary quick" data-amount="100000">100.000</button>
                </div>

                <div class="d-flex justify-content-between fs-5 mt-3">
                    <span id="change-label">Kembalian</span>
                    <strong id="change">Rp 0</strong>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="button" id="pay-btn" class="btn btn-success btn-lg" disabled>
                        <i class="bi bi-cash-coin"></i> Bayar
                    </button>
                    <button type="button" id="clear-btn" class="btn btn-outline-danger btn-sm">Kosongkan keranjang</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {

    // Data buku dari server (hanya yang stok > 0)
    const books = @json($books);
    const byId  = new Map(books.map(b => [b.id, b]));
    const cart  = new Map();            // book_id -> qty
    const csrf  = '{{ csrf_token() }}';
    const payUrl = '{{ route('pos.store') }}';

    const $ = id => document.getElementById(id);
    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');

    // helper membuat elemen tanpa innerHTML (aman dari XSS)
    function el(tag, opts = {}, children = []) {
        const e = document.createElement(tag);
        if (opts.class) e.className = opts.class;
        if (opts.text !== undefined) e.textContent = opts.text;
        if (opts.attrs) Object.entries(opts.attrs).forEach(([k, v]) => e.setAttribute(k, v));
        if (opts.on) Object.entries(opts.on).forEach(([k, fn]) => e.addEventListener(k, fn));
        children.forEach(c => e.appendChild(c));
        return e;
    }

    const total = () => [...cart].reduce((sum, [id, qty]) => sum + byId.get(id).price * qty, 0);
    const paid  = () => parseInt(($('paid').value || '').replace(/\D/g, ''), 10) || 0;

    function showError(msg) {
        const box = $('pos-alert');
        box.textContent = msg;
        box.classList.remove('d-none');
    }
    function hideError() { $('pos-alert').classList.add('d-none'); }

    // ---------- Daftar buku ----------
    function renderProducts() {
        const q = $('search').value.trim().toLowerCase();
        const body = $('product-body');
        body.replaceChildren();

        const list = books.filter(b =>
            !q || b.title.toLowerCase().includes(q) || (b.book_code || '').toLowerCase().includes(q));

        if (list.length === 0) {
            body.appendChild(el('tr', {}, [el('td', { class: 'text-center text-muted py-4', text: 'Buku tidak ditemukan', attrs: { colspan: 5 } })]));
            return;
        }

        list.forEach(b => {
            const inCart = cart.get(b.id) || 0;
            const full = inCart >= b.stock;
            body.appendChild(el('tr', {}, [
                el('td', { text: b.book_code }),
                el('td', { text: b.title }),
                el('td', { class: 'text-end', text: rp(b.price) }),
                el('td', { class: 'text-center', text: b.stock }),
                el('td', { class: 'text-end' }, [
                    el('button', {
                        class: 'btn btn-sm btn-primary',
                        text: full ? 'Maks' : 'Tambah',
                        attrs: full ? { disabled: 'disabled', type: 'button' } : { type: 'button' },
                        on: { click: () => addToCart(b.id) },
                    }),
                ]),
            ]));
        });
    }

    // ---------- Keranjang ----------
    function addToCart(id) {
        const b = byId.get(id);
        const now = cart.get(id) || 0;
        if (now < b.stock) cart.set(id, now + 1);
        refresh();
    }

    function setQty(id, qty) {
        const b = byId.get(id);
        if (!Number.isFinite(qty) || qty < 1) qty = 1;
        if (qty > b.stock) qty = b.stock;
        cart.set(id, qty);
        refresh();
    }

    function renderCart() {
        const body = $('cart-body');
        body.replaceChildren();

        if (cart.size === 0) {
            body.appendChild(el('tr', {}, [el('td', { class: 'text-center text-muted py-4', text: 'Keranjang kosong', attrs: { colspan: 4 } })]));
            return;
        }

        cart.forEach((qty, id) => {
            const b = byId.get(id);
            body.appendChild(el('tr', {}, [
                el('td', {}, [
                    el('div', { text: b.title }),
                    el('small', { class: 'text-muted', text: rp(b.price) }),
                ]),
                el('td', {}, [
                    el('div', { class: 'input-group input-group-sm' }, [
                        el('button', { class: 'btn btn-outline-secondary', text: '−', attrs: { type: 'button' }, on: { click: () => qty > 1 ? setQty(id, qty - 1) : null } }),
                        el('input', {
                            class: 'form-control text-center',
                            attrs: { type: 'number', min: 1, max: b.stock, value: qty },
                            on: { change: e => setQty(id, parseInt(e.target.value, 10)) },
                        }),
                        el('button', { class: 'btn btn-outline-secondary', text: '+', attrs: { type: 'button' }, on: { click: () => setQty(id, qty + 1) } }),
                    ]),
                ]),
                el('td', { class: 'text-end', text: rp(b.price * qty) }),
                el('td', { class: 'text-end' }, [
                    el('button', { class: 'btn btn-sm btn-outline-danger', text: '✕', attrs: { type: 'button', title: 'Hapus' }, on: { click: () => { cart.delete(id); refresh(); } } }),
                ]),
            ]));
        });
    }

   // ---------- Total, kembalian, tombol bayar ----------
    function renderTotals() {
        const t = total(), p = paid();
        $('grand-total').textContent = rp(t);

        const diff = p - t;
        const lbl = $('change-label'), val = $('change');
        if (cart.size > 0 && diff < 0) {
            lbl.textContent = 'Kurang';
            val.textContent = rp(-diff);
            val.className = 'text-danger';
        } else {
            lbl.textContent = 'Kembalian';
            val.textContent = rp(Math.max(diff, 0));
            val.className = 'text-success';
        }

        $('pay-btn').disabled = !(cart.size > 0 && p >= t);
    }

    function refresh() {
        hideError();
        renderProducts();
        renderCart();
        renderTotals();
    }

    // ---------- Event ----------
    $('search').addEventListener('input', renderProducts);

    $('paid').addEventListener('input', e => {
        const n = parseInt(e.target.value.replace(/\D/g, ''), 10);
        e.target.value = Number.isFinite(n) ? n.toLocaleString('id-ID') : '';
        renderTotals();
    });

    function setPaid(n) {
        $('paid').value = n.toLocaleString('id-ID');
        renderTotals();
    }
    $('btn-exact').addEventListener('click', () => setPaid(total()));
    document.querySelectorAll('.quick').forEach(btn =>
        btn.addEventListener('click', () => setPaid(parseInt(btn.dataset.amount, 10))));

    $('clear-btn').addEventListener('click', () => { cart.clear(); $('paid').value = ''; refresh(); });

    async function pay() {
        if ($('pay-btn').disabled) return;
        hideError();
        $('pay-btn').disabled = true;

        const payload = {
            items: [...cart].map(([book_id, qty]) => ({ book_id, qty })),
            paid: paid(),
        };

        try {
            const res = await fetch(payUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json().catch(() => ({}));

            if (res.ok) {
                window.location.href = data.redirect;
                return;
            }

            // 422: ambil pesan error pertama dari validasi server
            let msg = data.message || 'Terjadi kesalahan saat memproses transaksi.';
            if (data.errors) msg = Object.values(data.errors)[0][0];
            if (res.status === 419) msg = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
            showError(msg);
        } catch (err) {
            showError('Tidak dapat terhubung ke server.');
        }
        renderTotals();
    }

    $('pay-btn').addEventListener('click', pay);
    $('paid').addEventListener('keydown', e => { if (e.key === 'Enter') pay(); });

    refresh();

})();
</script>


@endsection

/*
 * Halaman kasir (POS): pencarian barang, keranjang, hitung total & kembalian.
 * JavaScript hanya membantu tampilan. Harga, stok, diskon, dan pembayaran
 * divalidasi ulang oleh server (App\Services\SaleService).
 */
(function () {
    'use strict';

    var dataEl = document.getElementById('pos-data');
    var form = document.getElementById('pos-form');
    if (!dataEl || !form) { return; }

    var data = {};
    try { data = JSON.parse(dataEl.textContent); } catch (e) { data = {}; }
    var products = data.products || [];
    var initialItems = data.initialItems || [];

    var byId = {};
    products.forEach(function (p) { byId[p.id] = p; });

    var el = {
        search: document.getElementById('pos-search'),
        results: document.getElementById('pos-results'),
        cartBody: document.getElementById('pos-cart-body'),
        cartEmpty: document.getElementById('pos-cart-empty'),
        cartCount: document.getElementById('pos-cart-count'),
        hidden: document.getElementById('pos-hidden'),
        subtotal: document.getElementById('pos-subtotal'),
        discountView: document.getElementById('pos-discount-view'),
        total: document.getElementById('pos-total'),
        changeRow: document.getElementById('pos-change-row'),
        changeLabel: document.getElementById('pos-change-label'),
        change: document.getElementById('pos-change'),
        paidGroup: document.getElementById('pos-paid-group'),
        exact: document.getElementById('pos-exact'),
        hint: document.getElementById('pos-hint'),
        submit: document.getElementById('pos-submit'),
        discount: document.getElementById('discount'),
        method: document.getElementById('payment_method'),
        paid: document.getElementById('paid_amount')
    };

    var cart = [];          // [{ id: 12, qty: 2 }, ...]
    var visible = [];       // hasil pencarian yang sedang tampil
    var notice = '';        // pesan sesaat (mis. batas stok)
    var submitHtml = el.submit.innerHTML;
    var nf = new Intl.NumberFormat('id-ID');

    function rupiah(n) { return 'Rp ' + nf.format(n); }
    function toInt(v) { var n = parseInt(v, 10); return (isNaN(n) || n < 0) ? 0 : n; }
    function findLine(id) {
        for (var i = 0; i < cart.length; i++) { if (cart[i].id === id) { return cart[i]; } }
        return null;
    }
    function make(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }
    function hiddenInput(name, value) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = String(value);
        return input;
    }

    /* ------------------------------ pencarian ------------------------------ */
    function renderResults() {
        var term = el.search.value.trim().toLowerCase();
        var list = products.filter(function (p) {
            if (!term) { return true; }
            return (p.name + ' ' + p.sku + ' ' + (p.brand || '')).toLowerCase().indexOf(term) !== -1;
        });
        visible = list.slice(0, 24);

        el.results.innerHTML = '';
        if (list.length === 0) {
            var empty = make('div', 'empty-state');
            empty.appendChild(make('i', 'bi bi-search'));
            empty.appendChild(document.createTextNode('Barang tidak ditemukan.'));
            el.results.appendChild(empty);
            return;
        }

        visible.forEach(function (p) {
            var button = make('button', 'pos-item');
            button.type = 'button';
            button.disabled = p.stock <= 0;

            var left = make('div');
            left.appendChild(make('div', 'pos-item-name', p.name));
            left.appendChild(make('div', 'small text-muted', p.sku + (p.brand ? ' \u00b7 ' + p.brand : '')));

            var right = make('div', 'text-end text-nowrap');
            right.appendChild(make('div', 'fw-semibold', rupiah(p.price)));
            right.appendChild(make('span', p.stock <= 0 ? 'badge text-bg-danger' : 'badge text-bg-light border', p.stock <= 0 ? 'Habis' : 'Stok ' + p.stock));

            button.appendChild(left);
            button.appendChild(right);
            button.addEventListener('click', function () { addToCart(p.id); });
            el.results.appendChild(button);
        });

        if (list.length > visible.length) {
            el.results.appendChild(make('div', 'small text-muted text-center py-2', 'Menampilkan ' + visible.length + ' dari ' + list.length + ' barang. Persempit pencarian.'));
        }
    }

    /* ------------------------------ keranjang ------------------------------ */
    function addToCart(id) {
        var p = byId[id];
        if (!p || p.stock <= 0) { return; }
        notice = '';

        var line = findLine(id);
        if (line) {
            if (line.qty >= p.stock) {
                notice = 'Stok "' + p.name + '" hanya ' + p.stock + ' unit.';
                updateTotals();
                return;
            }
            line.qty += 1;
            var input = el.cartBody.querySelector('input[data-id="' + id + '"]');
            if (input) { input.value = String(line.qty); }
            updateTotals();
            return;
        }

        cart.push({ id: id, qty: 1 });
        renderCart();
    }

    function setQty(line, qty) {
        var p = byId[line.id];
        notice = '';
        if (qty > p.stock) { qty = p.stock; notice = 'Stok "' + p.name + '" hanya ' + p.stock + ' unit.'; }
        if (qty < 1) { qty = 1; }
        line.qty = qty;
        var input = el.cartBody.querySelector('input[data-id="' + line.id + '"]');
        if (input) { input.value = String(qty); }
        updateTotals();
    }

    function removeLine(id) {
        cart = cart.filter(function (line) { return line.id !== id; });
        notice = '';
        renderCart();
    }

    function renderCart() {
        el.cartBody.innerHTML = '';

        cart.forEach(function (line) {
            var p = byId[line.id];
            var tr = make('tr');

            var tdName = make('td');
            tdName.appendChild(make('div', 'fw-semibold small', p.name));
            tdName.appendChild(make('div', 'small text-muted', p.sku + ' \u00b7 ' + rupiah(p.price)));

            var tdQty = make('td');
            var group = make('div', 'input-group input-group-sm flex-nowrap');
            var minus = make('button', 'btn btn-outline-secondary', '\u2212');
            minus.type = 'button';
            var input = make('input', 'form-control text-center');
            input.type = 'number';
            input.min = '1';
            input.max = String(p.stock);
            input.value = String(line.qty);
            input.setAttribute('data-id', String(line.id));
            input.setAttribute('aria-label', 'Jumlah ' + p.name);
            var plus = make('button', 'btn btn-outline-secondary', '+');
            plus.type = 'button';
            group.appendChild(minus);
            group.appendChild(input);
            group.appendChild(plus);
            tdQty.appendChild(group);

            var tdSub = make('td', 'text-end fw-semibold small');
            tdSub.setAttribute('data-sub', String(line.id));

            var tdDel = make('td', 'text-end');
            var del = make('button', 'btn btn-sm btn-outline-danger');
            del.type = 'button';
            del.title = 'Hapus dari keranjang';
            del.appendChild(make('i', 'bi bi-x-lg'));
            tdDel.appendChild(del);

            tr.appendChild(tdName);
            tr.appendChild(tdQty);
            tr.appendChild(tdSub);
            tr.appendChild(tdDel);
            el.cartBody.appendChild(tr);

            minus.addEventListener('click', function () { setQty(line, line.qty - 1); });
            plus.addEventListener('click', function () { setQty(line, line.qty + 1); });
            input.addEventListener('input', function () {
                var q = parseInt(input.value, 10);
                notice = '';
                if (isNaN(q) || q < 0) { q = 0; }
                if (q > p.stock) { q = p.stock; input.value = String(q); notice = 'Stok "' + p.name + '" hanya ' + p.stock + ' unit.'; }
                line.qty = q;
                updateTotals();
            });
            input.addEventListener('change', function () {
                if (line.qty < 1) { setQty(line, 1); }
            });
            del.addEventListener('click', function () { removeLine(line.id); });
        });

        updateTotals();
    }

    /* ------------------------------ total & pembayaran ------------------------------ */
    function updateTotals() {
        var subtotal = 0;
        var qtyOk = cart.length > 0;

        cart.forEach(function (line) {
            var p = byId[line.id];
            if (line.qty < 1 || line.qty > p.stock) { qtyOk = false; }
            subtotal += p.price * line.qty;
            var cell = el.cartBody.querySelector('[data-sub="' + line.id + '"]');
            if (cell) { cell.textContent = rupiah(p.price * line.qty); }
        });

        var discount = toInt(el.discount.value);
        var discountOk = discount <= subtotal;
        var total = Math.max(0, subtotal - discount);

        var isCash = el.method.value === 'tunai';
        el.paidGroup.classList.toggle('d-none', !isCash);
        el.changeRow.classList.toggle('d-none', !isCash);

        var paid = toInt(el.paid.value);
        var diff = paid - total;
        var paidOk = !isCash || paid >= total;

        el.subtotal.textContent = rupiah(subtotal);
        el.discountView.textContent = rupiah(discount);
        el.total.textContent = rupiah(total);
        el.changeLabel.textContent = diff >= 0 ? 'Kembalian' : 'Kurang';
        el.change.textContent = rupiah(Math.abs(diff));
        el.changeRow.classList.toggle('text-danger', diff < 0);

        el.cartCount.textContent = cart.length + ' barang';
        el.cartEmpty.classList.toggle('d-none', cart.length > 0);

        // Input tersembunyi yang dikirim ke server
        el.hidden.innerHTML = '';
        cart.forEach(function (line, i) {
            el.hidden.appendChild(hiddenInput('items[' + i + '][product_id]', line.id));
            el.hidden.appendChild(hiddenInput('items[' + i + '][quantity]', line.qty));
        });

        var reason = '';
        if (cart.length === 0) { reason = 'Tambahkan minimal satu barang ke keranjang.'; }
        else if (!qtyOk) { reason = 'Periksa jumlah barang: minimal 1 dan tidak melebihi stok.'; }
        else if (!discountOk) { reason = 'Diskon tidak boleh melebihi subtotal.'; }
        else if (!paidOk) { reason = 'Uang diterima masih kurang dari total.'; }

        el.hint.textContent = notice || reason;
        el.hint.className = 'small mb-2 ' + ((notice || reason) ? 'text-danger' : 'text-muted');
        el.submit.disabled = !(qtyOk && discountOk && paidOk);
    }

    /* ------------------------------ event ------------------------------ */
    el.search.addEventListener('input', renderResults);
    el.search.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') { return; }
        event.preventDefault();                      // jangan mengirim form saat Enter di kolom cari

        var term = el.search.value.trim().toLowerCase();
        var pick = null;
        products.forEach(function (p) { if (!pick && p.sku.toLowerCase() === term && p.stock > 0) { pick = p; } });  // cocok SKU persis (pemindai barcode)
        if (!pick) { visible.forEach(function (p) { if (!pick && p.stock > 0) { pick = p; } }); }
        if (pick) { addToCart(pick.id); el.search.value = ''; renderResults(); }
    });
    el.discount.addEventListener('input', function () { notice = ''; updateTotals(); });
    el.paid.addEventListener('input', function () { notice = ''; updateTotals(); });
    el.method.addEventListener('change', function () { notice = ''; updateTotals(); });
    el.exact.addEventListener('click', function () {
        var subtotal = 0;
        cart.forEach(function (line) { subtotal += byId[line.id].price * line.qty; });
        el.paid.value = String(Math.max(0, subtotal - toInt(el.discount.value)));
        updateTotals();
    });
    form.addEventListener('submit', function (event) {
        if (el.submit.disabled) { event.preventDefault(); return; }
        el.submit.disabled = true;                   // cegah klik ganda
        el.submit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
    });
    window.addEventListener('pageshow', function () {  // tombol Back browser: kembalikan tombol simpan
        el.submit.innerHTML = submitHtml;
        updateTotals();
    });

    /* ------------------------------ awal ------------------------------ */
    initialItems.forEach(function (row) {            // isi ulang keranjang setelah simpan gagal
        var p = byId[row.product_id];
        if (!p || p.stock <= 0 || findLine(p.id)) { return; }
        cart.push({ id: p.id, qty: Math.max(1, Math.min(toInt(row.quantity), p.stock)) });
    });
    renderResults();
    renderCart();
})();

/*
 * Formulir pembelian: baris barang dinamis + total otomatis.
 * JavaScript hanya membantu tampilan; server (App\Services\PurchaseService) memvalidasi ulang semuanya.
 */
(function () {
    'use strict';

    var dataEl = document.getElementById('pur-data');
    var form = document.getElementById('purchase-form');
    if (!dataEl || !form) { return; }

    var data = {};
    try { data = JSON.parse(dataEl.textContent); } catch (e) { data = {}; }
    var products = data.products || [];
    var initialItems = data.initialItems || [];

    var byId = {};
    products.forEach(function (p) { byId[p.id] = p; });

    var el = {
        rows: document.getElementById('pur-rows'),
        add: document.getElementById('pur-add'),
        total: document.getElementById('pur-total'),
        hint: document.getElementById('pur-hint'),
        submit: document.getElementById('pur-submit'),
        supplier: document.getElementById('supplier_id')
    };

    var rows = [];      // [{ productId: 0, qty: 1, price: 0, subCell: <td> }]
    var notice = '';
    var submitHtml = el.submit.innerHTML;
    var nf = new Intl.NumberFormat('id-ID');

    function rupiah(n) { return 'Rp ' + nf.format(n); }
    function toInt(v) { var n = parseInt(v, 10); return (isNaN(n) || n < 0) ? 0 : n; }
    function make(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }
    function blankRow() { return { productId: 0, qty: 1, price: 0, subCell: null }; }
    function usedElsewhere(productId, exceptRow) {
        return rows.some(function (r) { return r !== exceptRow && r.productId === productId; });
    }

    function render() {
        el.rows.innerHTML = '';

        rows.forEach(function (row, i) {
            var tr = make('tr');

            // Produk
            var tdProduct = make('td');
            var select = make('select', 'form-select form-select-sm');
            select.name = 'items[' + i + '][product_id]';
            var placeholder = make('option', '', '-- Pilih produk --');
            placeholder.value = '';
            select.appendChild(placeholder);
            products.forEach(function (p) {
                var option = make('option', '', p.sku + ' - ' + p.name);
                option.value = String(p.id);
                if (row.productId === p.id) { option.selected = true; }
                select.appendChild(option);
            });
            var stockInfo = make('div', 'small text-muted');
            stockInfo.textContent = row.productId && byId[row.productId] ? 'Stok saat ini: ' + byId[row.productId].stock : '';
            tdProduct.appendChild(select);
            tdProduct.appendChild(stockInfo);

            // Jumlah
            var tdQty = make('td');
            var qty = make('input', 'form-control form-control-sm');
            qty.type = 'number';
            qty.min = '1';
            qty.name = 'items[' + i + '][quantity]';
            qty.value = String(row.qty);
            tdQty.appendChild(qty);

            // Harga beli
            var tdPrice = make('td');
            var price = make('input', 'form-control form-control-sm');
            price.type = 'number';
            price.min = '0';
            price.step = '1';
            price.name = 'items[' + i + '][purchase_price]';
            price.value = String(row.price);
            tdPrice.appendChild(price);

            var tdSub = make('td', 'text-end fw-semibold small');
            row.subCell = tdSub;

            var tdDel = make('td', 'text-end');
            var del = make('button', 'btn btn-sm btn-outline-danger');
            del.type = 'button';
            del.title = 'Hapus baris';
            del.appendChild(make('i', 'bi bi-x-lg'));
            tdDel.appendChild(del);

            tr.appendChild(tdProduct);
            tr.appendChild(tdQty);
            tr.appendChild(tdPrice);
            tr.appendChild(tdSub);
            tr.appendChild(tdDel);
            el.rows.appendChild(tr);

            select.addEventListener('change', function () {
                var id = parseInt(select.value, 10) || 0;
                notice = '';
                if (id && usedElsewhere(id, row)) {
                    notice = 'Produk itu sudah ada di baris lain. Ubah jumlahnya di baris tersebut.';
                    select.value = row.productId ? String(row.productId) : '';
                    updateTotals();
                    return;
                }
                row.productId = id;
                if (id) {
                    row.price = byId[id].price;                // harga beli terakhir sebagai usulan, boleh diubah
                    price.value = String(row.price);
                    stockInfo.textContent = 'Stok saat ini: ' + byId[id].stock;
                } else {
                    stockInfo.textContent = '';
                }
                updateTotals();
            });
            qty.addEventListener('input', function () { row.qty = toInt(qty.value); notice = ''; updateTotals(); });
            price.addEventListener('input', function () { row.price = toInt(price.value); notice = ''; updateTotals(); });
            del.addEventListener('click', function () {
                rows.splice(i, 1);
                if (rows.length === 0) { rows.push(blankRow()); }
                notice = '';
                render();
            });
        });

        updateTotals();
    }

    function updateTotals() {
        var total = 0;
        var filled = 0;
        var ok = true;

        rows.forEach(function (row) {
            if (row.productId) {
                filled += 1;
                if (row.qty < 1) { ok = false; }
                total += row.qty * row.price;
            } else {
                ok = false;                                    // baris tanpa produk: pilih produk atau hapus baris
            }
            if (row.subCell) { row.subCell.textContent = row.productId ? rupiah(row.qty * row.price) : '-'; }
        });

        el.total.textContent = rupiah(total);

        var reason = '';
        if (filled === 0) { reason = 'Pilih minimal satu produk.'; }
        else if (!ok) { reason = 'Lengkapi setiap baris (produk dan jumlah minimal 1) atau hapus baris kosong.'; }
        else if (!el.supplier.value) { reason = 'Pilih supplier terlebih dahulu.'; }

        el.hint.textContent = notice || reason;
        el.hint.className = 'small ' + ((notice || reason) ? 'text-danger' : 'text-muted');
        el.submit.disabled = !(filled > 0 && ok && el.supplier.value);
    }

    el.add.addEventListener('click', function () {
        rows.push(blankRow());
        notice = '';
        render();
        var selects = el.rows.querySelectorAll('select');
        if (selects.length) { selects[selects.length - 1].focus(); }
    });
    el.supplier.addEventListener('change', updateTotals);
    form.addEventListener('submit', function (event) {
        if (el.submit.disabled) { event.preventDefault(); return; }
        el.submit.disabled = true;                             // cegah klik ganda
        el.submit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
    });
    window.addEventListener('pageshow', function () {
        el.submit.innerHTML = submitHtml;
        updateTotals();
    });

    // Awal: isi ulang dari input sebelumnya (bila simpan gagal), selain itu satu baris kosong
    initialItems.forEach(function (item) {
        var p = byId[item.product_id];
        if (!p || usedElsewhere(p.id, null)) { return; }
        rows.push({ productId: p.id, qty: Math.max(1, toInt(item.quantity)), price: toInt(item.price), subCell: null });
    });
    if (rows.length === 0) { rows.push(blankRow()); }
    render();
})();

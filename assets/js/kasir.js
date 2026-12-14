var keranjang = [];

function saleQuantity(value, unit) {
    const parts = value.match(/^(\d{1,10})(?:[.,](\d{1,2}))?$/);
    if (!parts || (parts[2] && unit !== 'm')) return null;
    const baseQuantity = unit === 'm'
        ? Number(parts[1]) * 100 + Number((parts[2] || '').padEnd(2, '0'))
        : Number(parts[1]);
    return baseQuantity >= 1 && baseQuantity <= 2147483647 ? baseQuantity : null;
}

function updateInfoBarang() {
    var sel  = document.getElementById('pilih_barang');
    var info = document.getElementById('info_barang');
    var opt  = sel.options[sel.selectedIndex];
    var input = document.getElementById('input_qty');
    var unit = opt.dataset.unit;
    input.min = unit === 'm' ? '0.01' : '1';
    input.step = input.min;
    if (saleQuantity(input.value, unit) === null) input.value = '1';
    document.getElementById('label_qty').textContent = unit ? 'Jumlah (' + unit + ')' : 'Jumlah';
    if (!sel.value) { info.textContent = ''; return; }
    var stok = parseInt(opt.getAttribute('data-stok'));
    var min  = parseInt(opt.getAttribute('data-min'));
    info.style.color = stok <= 0 ? 'var(--red-600)' : (stok <= min ? 'var(--amber-600)' : 'var(--slate-500)');
    info.textContent = stok <= 0 ? '⚠ Stok habis — tetap bisa dicatat.'
        : (stok <= min ? '⚠ Sisa stok tipis: ' : 'Stok tersedia: ') + opt.dataset.stockLabel;
}

function tambahKeKeranjang() {
    var sel  = document.getElementById('pilih_barang');
    var kode = sel.value;
    if (!kode) { alert('Pilih barang dulu!'); return; }

    var opt   = sel.options[sel.selectedIndex];
    var nama  = opt.dataset.nama;
    var harga = Number(opt.dataset.harga);
    var unit = opt.dataset.unit;
    var qty = saleQuantity(document.getElementById('input_qty').value, unit);
    if (qty === null) { alert('Masukkan jumlah yang valid.'); return; }

    // Kalau sudah ada di keranjang, tambah qty-nya
    var idx = keranjang.findIndex(function(x){ return x.kode === kode; });
    if (idx >= 0) {
        if (keranjang[idx].qty + qty > 2147483647) { alert('Jumlah barang melebihi batas.'); return; }
        keranjang[idx].qty += qty;
    } else {
        keranjang.push({ kode: kode, nama: nama, harga: harga, qty: qty, unit: unit });
    }

    // Reset input
    document.getElementById('pilih_barang').value = '';
    document.getElementById('input_qty').value = 1;
    updateInfoBarang();

    renderKeranjang();
}

function hapusDariKeranjang(idx) {
    keranjang.splice(idx, 1);
    renderKeranjang();
}

function ubahQty(idx, val) {
    var item = keranjang[idx];
    var qty = saleQuantity(val, item.unit);
    if (qty === null) {
        alert('Masukkan jumlah yang valid.');
    } else {
        item.qty = qty;
    }
    renderKeranjang();
}

function kosongkanKeranjang() {
    if (keranjang.length === 0) return;
    if (!confirm('Kosongkan seluruh keranjang?')) return;
    keranjang = [];
    renderKeranjang();
}

function pilihDariTabel(kode) {
    var sel = document.getElementById('pilih_barang');
    sel.value = kode;
    updateInfoBarang();
    sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    document.getElementById('input_qty').focus();
}

function renderKeranjang() {
    var tbody   = document.getElementById('keranjang_tbody');
    var kosong  = document.getElementById('keranjang_kosong');
    var tblWrap = document.getElementById('keranjang_tbl_wrap');
    var hidden  = document.getElementById('hidden_items');
    var btnSave = document.getElementById('btn_simpan');
    var badge   = document.getElementById('jml_item_badge');
    var gtEl    = document.getElementById('grand_total');
    var infoEl  = document.getElementById('total_info');

    tbody.innerHTML  = '';
    hidden.innerHTML = '';

    if (keranjang.length === 0) {
        kosong.style.display  = 'block';
        tblWrap.style.display = 'none';
        btnSave.disabled = true;
        btnSave.style.opacity = '0.5';
        badge.textContent = '0 item';
        gtEl.textContent  = 'Rp 0';
        infoEl.textContent = '';
        return;
    }

    kosong.style.display  = 'none';
    tblWrap.style.display = 'block';
    btnSave.disabled = false;
    btnSave.style.opacity = '1';
    badge.textContent = keranjang.length + ' item';

    var grandTotal = 0n;
    keranjang.forEach(function(item, i) {
        var sub = BigInt(item.harga) * BigInt(item.qty);
        var meter = item.unit === 'm';
        var inputQty = meter ? item.qty / 100 : item.qty;
        var step = meter ? '0.01' : '1';
        if (meter) sub = (sub + 50n) / 100n;
        grandTotal += sub;

        // Baris tabel
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><div class="fw-bold" style="font-size:13px"></div>' +
            '<div class="harga-satuan" style="font-size:11px;color:var(--slate-400)"></div></td>' +
            '<td class="col-c"><input type="number" value="' + inputQty + '" min="' + step + '" step="' + step + '" ' +
            'style="width:60px;text-align:center;border:1px solid var(--slate-300);border-radius:6px;padding:4px;font-family:var(--font-mono);font-weight:700;" ' +
            'onchange="ubahQty(' + i + ', this.value)"></td>' +
            '<td class="col-r mono fw-bold">Rp ' + sub.toLocaleString('id-ID') + '</td>' +
            '<td class="col-c"><button type="button" onclick="hapusDariKeranjang(' + i + ')" ' +
            'class="btn btn-ghost btn-sm" style="padding:4px 8px;color:var(--red-600);">' +
            '<span class="material-symbols-outlined" style="font-size:16px">close</span></button></td>';
        tr.querySelector(".fw-bold").textContent = item.nama;
        tr.querySelector('.harga-satuan').textContent = 'Rp ' + item.harga.toLocaleString('id-ID') + ' / ' + item.unit;
        tbody.appendChild(tr);

        // Hidden input untuk form submit
        var h1 = document.createElement('input');
        h1.type = 'hidden'; h1.name = 'item_kode[]'; h1.value = item.kode;
        var h2 = document.createElement('input');
        h2.type = 'hidden'; h2.name = 'item_qty[]';  h2.value = item.qty;
        hidden.appendChild(h1);
        hidden.appendChild(h2);
    });

    gtEl.textContent  = 'Rp ' + grandTotal.toLocaleString('id-ID');
    infoEl.textContent = keranjang.length + ' jenis barang';
}

// Kosongkan keranjang setelah form berhasil disubmit (page reload)
renderKeranjang();
document.querySelectorAll('tr[data-kode]').forEach(function (row) {
    row.addEventListener('click', function () { pilihDariTabel(row.dataset.kode); });
});

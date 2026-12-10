var keranjang = []; // array of {kode, nama, harga, qty}

function updateInfoBarang() {
    var sel  = document.getElementById('pilih_barang');
    var info = document.getElementById('info_barang');
    var opt  = sel.options[sel.selectedIndex];
    if (!sel.value) { info.textContent = ''; return; }
    var stok = parseInt(opt.getAttribute('data-stok'));
    var min  = parseInt(opt.getAttribute('data-min'));
    if (stok <= 0)
        info.innerHTML = '<span style="color:var(--red-600)">⚠ Stok habis — tetap bisa dicatat.</span>';
    else if (stok <= min)
        info.innerHTML = '<span style="color:var(--amber-600)">⚠ Sisa stok tipis: ' + stok + ' unit.</span>';
    else
        info.textContent = 'Stok tersedia: ' + stok + ' unit';
}

function tambahKeKeranjang() {
    var sel  = document.getElementById('pilih_barang');
    var qty  = parseInt(document.getElementById('input_qty').value) || 1;
    var kode = sel.value;
    if (!kode) { alert('Pilih barang dulu!'); return; }

    var opt   = sel.options[sel.selectedIndex];
    var nama  = opt.dataset.nama;
    var harga = Number(opt.dataset.harga);

    // Kalau sudah ada di keranjang, tambah qty-nya
    var idx = keranjang.findIndex(function(x){ return x.kode === kode; });
    if (idx >= 0) {
        keranjang[idx].qty += qty;
    } else {
        keranjang.push({ kode: kode, nama: nama, harga: harga, qty: qty });
    }

    // Reset input
    document.getElementById('pilih_barang').value = '';
    document.getElementById('input_qty').value = 1;
    document.getElementById('info_barang').textContent = '';

    renderKeranjang();
}

function hapusDariKeranjang(idx) {
    keranjang.splice(idx, 1);
    renderKeranjang();
}

function ubahQty(idx, val) {
    keranjang[idx].qty = Math.max(1, parseInt(val) || 1);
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

    var grandTotal = 0;
    keranjang.forEach(function(item, i) {
        var sub = item.harga * item.qty;
        grandTotal += sub;

        // Baris tabel
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><div class="fw-bold" style="font-size:13px"></div>' +
            '<div style="font-size:11px;color:var(--slate-400)">Rp ' + item.harga.toLocaleString('id-ID') + ' / unit</div></td>' +
            '<td class="col-c"><input type="number" value="' + item.qty + '" min="1" ' +
            'style="width:60px;text-align:center;border:1px solid var(--slate-300);border-radius:6px;padding:4px;font-family:var(--font-mono);font-weight:700;" ' +
            'onchange="ubahQty(' + i + ', this.value)"></td>' +
            '<td class="col-r mono fw-bold">Rp ' + sub.toLocaleString('id-ID') + '</td>' +
            '<td class="col-c"><button type="button" onclick="hapusDariKeranjang(' + i + ')" ' +
            'class="btn btn-ghost btn-sm" style="padding:4px 8px;color:var(--red-600);">' +
            '<span class="material-symbols-outlined" style="font-size:16px">close</span></button></td>';
        tr.querySelector(".fw-bold").textContent = item.nama;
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

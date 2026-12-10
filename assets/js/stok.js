var filterAktif = 'semua';
function filterTab(t) {
    filterAktif = t;
    ['semua','aktif','nonaktif','kritis'].forEach(function(k){ var b=document.getElementById('tab-'+k); if(b) b.classList.remove('on'); });
    document.getElementById('tab-'+t).classList.add('on');
    cariBarang();
}
function cariBarang() {
    var kata  = document.getElementById('searchBarang').value.toLowerCase().trim();
    var rows  = document.querySelectorAll('.baris-brg');
    var jml   = 0;
    rows.forEach(function(tr) {
        var aktif  = tr.getAttribute('data-aktif') === '1';
        var kritis = tr.getAttribute('data-kritis') === '1';
        var lolos  = true;
        if (filterAktif === 'aktif')    lolos = aktif;
        if (filterAktif === 'nonaktif') lolos = !aktif;
        if (filterAktif === 'kritis')   lolos = kritis && aktif;
        var cari = kata === '' || tr.textContent.toLowerCase().indexOf(kata) !== -1;
        if (lolos && cari) { tr.style.display = ''; jml++; } else { tr.style.display = 'none'; }
    });
    var info = document.getElementById('infoHasil');
    var pK   = document.getElementById('pesanKosong');
    var wT   = document.getElementById('wrapTbl');
    info.textContent = jml > 0 ? 'Tampil: ' + jml + ' barang' : '';
    if (jml === 0) { pK.style.display='block'; wT.style.display='none'; }
    else           { pK.style.display='none';  wT.style.display='block'; }
}

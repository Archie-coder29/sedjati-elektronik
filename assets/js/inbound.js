const inboundItems = document.getElementById('barang-masuk-items');
const addInboundItem = document.getElementById('tambah-baris-masuk');
const inboundTemplate = inboundItems.firstElementChild.cloneNode(true);
let nextInboundIndex = 1;

function updateInboundQuantity(row) {
    const unit = row.querySelector('[data-field="satuan"]').value;
    const quantity = row.querySelector('[data-field="qty"]');
    quantity.min = unit === 'm' ? '0.01' : '1';
    quantity.step = unit === 'm' ? '0.01' : '1';
    row.querySelector('[data-price-label]').textContent = unit
        ? 'Harga Beli per ' + unit + ' (Rp)'
        : 'Harga Beli per Satuan (Rp)';
}

function updateInboundUnits(product) {
    const row = product.closest('fieldset');
    const unitInput = row.querySelector('[data-field="satuan"]');
    const { unit, package: packageUnit, packageSize } = product.selectedOptions[0].dataset;

    if (!unit) {
        unitInput.replaceChildren(new Option('Satuan stok', ''));
    } else {
        unitInput.replaceChildren(new Option(unit, unit));
        if (unit === 'cm') {
            unitInput.add(new Option('m', 'm'), 0);
            unitInput.value = 'm';
        }
        if (packageUnit) {
            unitInput.add(new Option(packageUnit + ' (' + packageSize + ' ' + unit + ')', packageUnit));
        }
    }
    updateInboundQuantity(row);
}

function updateInboundButtons() {
    const count = inboundItems.children.length;
    addInboundItem.disabled = count >= 100;
    inboundItems.querySelectorAll('[data-remove]').forEach(button => {
        button.hidden = count === 1;
    });
}

addInboundItem.addEventListener('click', () => {
    const row = inboundTemplate.cloneNode(true);
    row.querySelectorAll('[data-field]').forEach(input => {
        input.name = 'barang_masuk[' + nextInboundIndex + '][' + input.dataset.field + ']';
    });
    nextInboundIndex += 1;
    inboundItems.append(row);
    updateInboundButtons();
    row.querySelector('select').focus();
});

inboundItems.addEventListener('change', event => {
    if (event.target.dataset.field === 'kode') {
        updateInboundUnits(event.target);
    }
    if (event.target.dataset.field === 'satuan') {
        updateInboundQuantity(event.target.closest('fieldset'));
    }
});

inboundItems.addEventListener('click', event => {
    if (event.target.closest('[data-remove]') && inboundItems.children.length > 1) {
        event.target.closest('fieldset').remove();
        updateInboundButtons();
        addInboundItem.focus();
    }
});

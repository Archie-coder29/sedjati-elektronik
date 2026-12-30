{
    const lines = document.getElementById('scan-receipt-lines');
    const addLine = document.getElementById('add-scan-line');
    const template = document.getElementById('scan-line-template');
    const reviewForm = document.getElementById('rincian-nota');
    const paperTotal = document.getElementById('receipt-paper-total');
    const printedTotal = document.getElementById('receipt-total-printed');
    const calculatedTotal = document.getElementById('receipt-total-calculated');
    const balance = document.getElementById('receipt-balance');
    const reviewCount = document.getElementById('receipt-review-count');
    const products = new Map(Array.from(document.querySelectorAll('#scan-products option'), option => [
        option.value, { ...option.dataset, units: JSON.parse(option.dataset.units) },
    ]));
    const currency = new Intl.NumberFormat('id-ID');
    let nextLine = lines.children.length;

    function readMoney(value) {
        const trimmed = value.trim();
        return /^(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+)$/.test(trimmed) ? BigInt(trimmed.replaceAll('.', '')) : null;
    }

    function readQuantity(value, unit) {
        const pattern = unit === 'm' ? /^[0-9]+(?:[.,][0-9]{1,2})?$/ : /^[0-9]+$/;
        if (!pattern.test(value.trim())) return null;
        const [whole, fraction = ''] = value.trim().split(/[.,]/);
        return unit === 'm' ? BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0')) : BigInt(whole);
    }

    function formatMoney(input) {
        const amount = readMoney(input.value);
        if (amount !== null) input.value = currency.format(amount);
    }

    function updateTotals() {
        let total = 0n;
        let complete = true;
        let needsReview = 0;
        for (const line of lines.children) {
            if (updateLineNotice(line)) needsReview += 1;
            const unit = line.querySelector('[data-receipt-unit]').value;
            const quantity = readQuantity(line.querySelector('[data-receipt-qty]').value, unit);
            const price = readMoney(line.querySelector('[data-receipt-price]').value);
            const subtotal = line.querySelector('[data-receipt-subtotal]');
            const computed = unit && quantity !== null && quantity > 0n && price !== null
                ? (unit === 'm' ? (quantity * price + 50n) / 100n : quantity * price)
                : null;
            subtotal.placeholder = computed === null ? '—' : currency.format(computed);
            const amount = subtotal.value.trim() ? readMoney(subtotal.value) : computed;
            if (computed === null || amount === null) {
                complete = false;
            } else {
                total += amount;
            }
        }

        const documentAmount = readMoney(paperTotal.value);
        if (printedTotal) printedTotal.textContent = documentAmount === null ? '—' : 'Rp ' + currency.format(documentAmount);
        calculatedTotal.textContent = complete ? 'Rp ' + currency.format(total) : '—';
        balance.hidden = !complete || documentAmount === null;
        if (!balance.hidden) {
            const matched = total === documentAmount;
            balance.className = matched ? 'bdg bdg-green' : 'bdg bdg-amber';
            balance.textContent = matched ? 'Total Cocok' : 'Total Belum Cocok';
        }
        reviewCount.hidden = needsReview === 0;
        reviewCount.textContent = needsReview + ' baris perlu dicek';
    }

    function refreshLines() {
        addLine.disabled = lines.children.length >= 50;
        Array.from(lines.children).forEach((line, index) => {
            const number = index + 1;
            line.querySelector('[data-line-legend]').textContent = 'Barang ' + number;
            line.querySelector('[data-row-number]').textContent = number;
            line.querySelector('[data-remove-receipt-line]').disabled = lines.children.length === 1;
        });
        updateTotals();
    }

    function newProductUnits(line) {
        const baseUnit = line.querySelector('[data-new-receipt-unit]')?.value;
        if (!baseUnit) return null;
        const units = { [baseUnit]: baseUnit === 'unit' ? 'unit / pcs' : baseUnit };
        if (baseUnit === 'cm') units.m = 'm';
        const packageUnit = line.querySelector('[data-new-receipt-package]').value;
        const size = Number(line.querySelector('[data-new-receipt-package-size]').value);
        if (packageUnit && packageUnit !== baseUnit && Number.isInteger(size) && size > 0) {
            units[packageUnit] = packageUnit + ' (' + size + ' ' + baseUnit + ')';
        }
        return { baseUnit, unit: baseUnit === 'cm' ? 'm' : baseUnit, units };
    }

    function syncLineUnits(line, productChanged = false) {
        const control = line.querySelector('[data-receipt-product]');
        const newCode = line.querySelector('[data-new-receipt-code]')?.value.trim();
        const product = products.get(control.value);
        const options = product || (newCode ? newProductUnits(line) : null);
        const unit = line.querySelector('[data-receipt-unit]');
        const listed = unit.dataset.listedUnit;
        const fromNote = unit.dataset.noteUnit;
        const scanned = unit.dataset.scannedRow === '1';
        const wasAutomatic = unit.value !== '' && unit.value === unit.dataset.autoUnit;
        let selected = productChanged && wasAutomatic ? listed : unit.value || listed;
        if (options && ['unit', 'pcs'].includes(selected) && ['unit', 'pcs'].includes(options.baseUnit)) {
            selected = options.baseUnit;
        }
        const allowed = Object.entries(options?.units ?? {});
        unit.replaceChildren(new Option('Pilih satuan', ''));
        allowed.forEach(([code, label]) => unit.add(new Option(label, code)));
        if (allowed.some(([code]) => code === selected)) {
            unit.value = selected;
        } else if (!selected && !fromNote && (allowed.length === 1 || (!scanned && allowed.length > 0))) {
            unit.value = options.unit;
        }
        unit.dataset.autoUnit = !listed && !fromNote ? unit.value : '';

        const stock = line.querySelector('[data-receipt-stock]');
        if (stock) {
            stock.hidden = !product;
            stock.textContent = product ? 'Sisa stok: ' + product.stock : '';
        }
        const match = line.querySelector('[data-receipt-ai-match]');
        if (match) match.hidden = control.value !== match.dataset.receiptAiMatch;
        const suggestion = line.querySelector('[data-receipt-suggestion]');
        if (suggestion) suggestion.hidden = Boolean(control.value || newCode);
        if (!product || !productChanged) return;

        const name = line.querySelector('[data-receipt-name]');
        const price = line.querySelector('[data-receipt-price]');
        if (name.type !== 'hidden' && (name.value.trim() === '' || name.value === name.dataset.catalogValue)) {
            name.value = product.name;
            name.dataset.catalogValue = name.value;
        }
        if (stock && (price.value.trim() === '' || price.value === price.dataset.catalogValue)) {
            price.value = product.price;
            formatMoney(price);
            price.dataset.catalogValue = price.value;
        }
    }

    function updateLineNotice(line) {
        const control = line.querySelector('[data-receipt-product]');
        const unit = line.querySelector('[data-receipt-unit]');
        const qty = line.querySelector('[data-receipt-qty]');
        const newCode = line.querySelector('[data-new-receipt-code]');
        const notice = line.querySelector('[data-receipt-line-notice]');
        const price = line.querySelector('[data-receipt-price]');
        const name = line.querySelector('[data-receipt-name]').value.trim();
        const product = products.get(control.value);
        const creating = Boolean(newCode?.value.trim());
        const missingProduct = creating && control.value ? 'Pilih satu barang katalog atau buat barang baru.'
            : control.value && !product ? 'Pilih barang yang masih aktif di katalog.'
            : !product && !creating && newCode ? 'Pilih barang di katalog atau buat barang baru.'
            : !product && !creating ? 'Pilih barang di katalog.' : '';
        const noteUnit = unit.dataset.noteUnit || unit.dataset.listedUnit;
        const unitMessage = unit.value ? '' : noteUnit && unit.options.length > 1
            ? 'Cek satuan pada nota (' + noteUnit + ') dan pilih satuan yang sesuai.'
            : 'Pilih satuan barang.';
        const quantity = readQuantity(qty.value, unit.value);
        const qtyMessage = !qty.value.trim() ? 'Isi jumlah barang.'
            : quantity === null || quantity < 1n
                ? (unit.value === 'm' ? 'Jumlah meter harus positif dengan maksimal dua desimal.' : 'Jumlah harus berupa bilangan bulat positif.') : '';
        const normalizeName = value => value.toLocaleLowerCase('id-ID').trim().replace(/\s+/g, ' ');
        const differentName = name && product && normalizeName(name) !== normalizeName(product.name);
        const priceMessage = readMoney(price.value) === null ? 'Isi harga satuan dalam rupiah.' : '';
        const message = missingProduct || unitMessage || qtyMessage || priceMessage
            || (differentName ? 'Nama pada nota berbeda dari barang katalog. Pastikan barangnya sama.' : '');
        control.setCustomValidity(missingProduct);
        unit.setCustomValidity(unitMessage);
        qty.setCustomValidity(qtyMessage);
        const started = Boolean(name || control.value || unit.dataset.noteUnit || creating || qty.value.trim());
        notice.hidden = !message || !started;
        notice.textContent = message;
        line.classList.toggle('receipt-line-review', !notice.hidden);
        return !notice.hidden;
    }

    addLine.addEventListener('click', () => {
        const line = template.content.cloneNode(true).firstElementChild;
        line.querySelectorAll('[name], [id], [for], [aria-describedby]').forEach(control => {
            for (const attribute of ['name', 'id', 'for', 'aria-describedby']) {
                if (control.hasAttribute(attribute)) {
                    control.setAttribute(attribute, control.getAttribute(attribute).replace('NEW', nextLine));
                }
            }
        });
        nextLine += 1;
        lines.append(line);
        syncLineUnits(line);
        refreshLines();
        line.querySelector('[data-receipt-product]').focus();
    });

    lines.addEventListener('click', event => {
        const suggestion = event.target.closest('[data-use-receipt-suggestion]');
        if (suggestion) {
            const product = suggestion.closest('.scan-line').querySelector('[data-receipt-product]');
            product.value = suggestion.dataset.useReceiptSuggestion;
            product.dispatchEvent(new Event('change', { bubbles: true }));
            product.focus();
            return;
        }
        const remove = event.target.closest('[data-remove-receipt-line]');
        if (remove && lines.children.length > 1) {
            remove.closest('.scan-line').remove();
            refreshLines();
            addLine.focus();
            return;
        }
        const step = event.target.closest('[data-qty-change]');
        if (!step) return;
        const line = step.closest('.scan-line');
        const unit = line.querySelector('[data-receipt-unit]').value;
        const quantity = line.querySelector('[data-receipt-qty]');
        const direction = BigInt(step.dataset.qtyChange);
        const increment = unit === 'm' ? 100n : 1n;
        const original = readQuantity(quantity.value, unit) ?? (direction > 0n ? 0n : increment);
        const changed = original + direction * increment;
        const next = changed < 1n ? 1n : changed;
        quantity.value = unit === 'm'
            ? (next / 100n) + (next % 100n ? ',' + String(next % 100n).padStart(2, '0') : '')
            : String(next);
        updateTotals();
    });

    reviewForm.addEventListener('input', updateTotals);
    reviewForm.addEventListener('change', event => {
        const target = event.target;
        if (target.matches('[data-receipt-product]')) syncLineUnits(target.closest('.scan-line'), true);
        if (target.matches('[data-new-receipt-code], [data-new-receipt-unit], [data-new-receipt-package], [data-new-receipt-package-size]')) {
            syncLineUnits(target.closest('.scan-line'), true);
        }
        if (target.matches('[data-receipt-unit]')) {
            target.dataset.listedUnit = target.value;
            target.dataset.autoUnit = '';
        }
        if (event.target.matches('input.receipt-money')) formatMoney(event.target);
        updateTotals();
    });

    Array.from(lines.children).forEach(line => syncLineUnits(line));
    reviewForm.querySelectorAll('input.receipt-money').forEach(formatMoney);
    refreshLines();
}

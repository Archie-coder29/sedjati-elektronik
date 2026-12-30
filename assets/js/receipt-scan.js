{
    const lines = document.getElementById('scan-receipt-lines');
    const addLine = document.getElementById('add-scan-line');
    const template = document.getElementById('scan-line-template');
    const reviewForm = document.getElementById('rincian-nota');
    const paperTotal = document.getElementById('receipt-paper-total');
    const printedTotal = document.getElementById('receipt-total-printed');
    const calculatedTotal = document.getElementById('receipt-total-calculated');
    const balance = document.getElementById('receipt-balance');
    const products = new Map(Array.from(document.querySelectorAll('#scan-products option'), option => [option.value, option.dataset]));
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
        for (const line of lines.children) {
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
            balance.textContent = matched ? 'Sudah Cocok' : 'Total Belum Cocok';
        }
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

    function selectProduct(control) {
        const line = control.closest('.scan-line');
        const product = products.get(control.value);
        const stock = line.querySelector('[data-receipt-stock]');
        if (stock) {
            stock.hidden = !product;
            stock.textContent = product ? 'Sisa stok: ' + product.stock : '';
        }
        if (!product) return;

        const name = line.querySelector('[data-receipt-name]');
        const unit = line.querySelector('[data-receipt-unit]');
        const price = line.querySelector('[data-receipt-price]');
        if (name && (name.value.trim() === '' || name.value === name.dataset.catalogValue)) {
            name.value = product.name;
            name.dataset.catalogValue = name.value;
        }
        if (unit.value === '' || unit.value === unit.dataset.catalogValue) {
            unit.value = product.unit;
            unit.dataset.catalogValue = unit.value;
        }
        if (stock && (price.value.trim() === '' || price.value === price.dataset.catalogValue)) {
            price.value = product.price;
            formatMoney(price);
            price.dataset.catalogValue = price.value;
        }
    }

    addLine.addEventListener('click', () => {
        const line = template.content.cloneNode(true).firstElementChild;
        line.querySelectorAll('[name], [id], [for]').forEach(control => {
            for (const attribute of ['name', 'id', 'for']) {
                if (control.hasAttribute(attribute)) {
                    control.setAttribute(attribute, control.getAttribute(attribute).replace('NEW', nextLine));
                }
            }
        });
        nextLine += 1;
        lines.append(line);
        refreshLines();
        line.querySelector('[data-receipt-product]').focus();
    });

    lines.addEventListener('click', event => {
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
        if (event.target.matches('[data-receipt-product]')) selectProduct(event.target);
        if (event.target.matches('input.receipt-money')) formatMoney(event.target);
        updateTotals();
    });

    reviewForm.querySelectorAll('input.receipt-money').forEach(formatMoney);
    refreshLines();
}

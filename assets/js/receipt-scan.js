const scanUpload = document.getElementById('scan-upload');
if (scanUpload) {
    scanUpload.addEventListener('submit', () => {
        scanUpload.querySelector('button[type="submit"]').disabled = true;
        document.getElementById('scan-upload-status').textContent = 'Sedang membaca nota…';
    });
}

const receiptLines = document.getElementById('scan-receipt-lines');
const addReceiptLine = document.getElementById('add-scan-line');
const blankReceiptLine = document.getElementById('scan-line-template');
let nextReceiptLine = receiptLines?.children.length ?? 0;

function refreshReceiptLineButtons() {
    const lineCount = receiptLines.children.length;
    addReceiptLine.disabled = lineCount >= 50;
    receiptLines.querySelectorAll('[data-remove-receipt-line]').forEach(button => {
        button.hidden = lineCount === 1;
    });
}

addReceiptLine?.addEventListener('click', () => {
    const line = blankReceiptLine.content.cloneNode(true);
    line.querySelectorAll('[name]').forEach(control => {
        control.name = control.name.replace('[NEW]', '[' + nextReceiptLine + ']');
    });
    const firstField = line.querySelector('input[list]');
    nextReceiptLine += 1;
    receiptLines.append(line);
    refreshReceiptLineButtons();
    firstField.focus();
});

receiptLines?.addEventListener('click', event => {
    const remove = event.target.closest('[data-remove-receipt-line]');
    if (remove && receiptLines.children.length > 1) {
        remove.closest('fieldset').remove();
        refreshReceiptLineButtons();
        addReceiptLine.focus();
    }
});
if (receiptLines) refreshReceiptLineButtons();

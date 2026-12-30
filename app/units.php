<?php

function inventoryUnits(): array
{
    return ['pcs', 'set', 'roll', 'dus', 'pak', 'cm', 'unit'];
}

function packageUnits(): array
{
    return ['roll', 'dus', 'pak'];
}

function sellingUnit(string $unit): string
{
    return $unit === 'cm' ? 'm' : $unit;
}

function receiptUnitOptions(array $product): array
{
    $base = $product['satuan'];
    $options = [$base => $base === 'unit' ? 'unit / pcs' : $base];
    if ($base === 'cm') {
        $options['m'] = 'm';
    }
    $package = $product['satuan_kemasan'] ?? '';
    $size = (int) ($product['isi_kemasan'] ?? 0);
    if ($size > 0 && $package !== '' && $package !== $base) {
        $options[$package] = "$package ($size $base)";
    }
    return $options;
}

function receiptCatalogUnit(string $unit, string $base): string
{
    return in_array($unit, ['pcs', 'unit'], true) && in_array($base, ['pcs', 'unit'], true) ? $base : $unit;
}

function displayStock($quantity, string $unit): string
{
    if ($unit === 'cm') {
        $centimeters = (int) $quantity;
        $meters = number_format(abs($centimeters) / 100, 2, ',', '.');
        $meters = rtrim(rtrim($meters, '0'), ',');
        return ($centimeters < 0 ? '-' : '') . $meters . ' m';
    }
    return number_format((int) $quantity, 0, ',', '.') . ' ' . $unit;
}

function displayReceiptQuantity(array $line): string
{
    if ($line['qty_nota'] === null) {
        return displayStock($line['qty'], $line['satuan']);
    }
    $decimals = $line['satuan_nota'] === 'm' ? 2 : 0;
    $amount = number_format((float) $line['qty_nota'], $decimals, ',', '.');
    if ($decimals > 0) {
        $amount = rtrim(rtrim($amount, '0'), ',');
    }
    return $amount . ' ' . $line['satuan_nota'];
}

function meterQuantityInCm($value): int
{
    if (!is_string($value) || !preg_match('/\A([0-9]{1,8})(?:[.,]([0-9]{1,2}))?\z/', $value, $parts)) {
        throw new DomainException('Jumlah meter harus positif dengan maksimal dua angka desimal.');
    }
    $centimeters = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    if ($centimeters < 1 || $centimeters > 2147483647) {
        throw new DomainException('Jumlah meter di luar batas stok.');
    }
    return $centimeters;
}

function transactionAmount(int $quantity, int $unitPrice, string $pricedUnit): int
{
    $amount = $quantity * $unitPrice;
    return $pricedUnit === 'm' ? intdiv($amount + 50, 100) : $amount;
}

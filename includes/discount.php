<?php


const SETTINGS_FILE = __DIR__ . '/../data/settings.json';
const DEFAULT_DISCOUNT = ['every1' => 10, 'percent1' => 10, 'every2' => 20, 'percent2' => 20];

function discountSettings(): array
{
    $data = is_readable(SETTINGS_FILE) ? json_decode(file_get_contents(SETTINGS_FILE), true) : null;
    return is_array($data) ? $data + DEFAULT_DISCOUNT : DEFAULT_DISCOUNT;
}

function saveDiscountSettings(array $settings): bool
{
    return file_put_contents(SETTINGS_FILE, json_encode($settings, JSON_PRETTY_PRINT), LOCK_EX) !== false;
}


function nextOrderNumber(string $username, array $orders): int
{
    $used = [];
    $unnumbered = 0;   // orders that were saved before Task 3
    foreach ($orders as $o) {
        if (strcasecmp($o['username'], $username) !== 0 || in_array($o['status'], ['canceled', 'rejected'], true)) {
            continue;
        }
        if (isset($o['number'])) {
            $used[] = (int)$o['number'];
        } else {
            $unnumbered++;
        }
    }
    for ($n = 1; ; $n++) {
        if (in_array($n, $used, true)) {
            continue;
        }
        if ($unnumbered === 0) {
            return $n;
        }
        $unnumbered--;
    }
}

function discountPercent(int $number): int
{
    $s = discountSettings();
    $percent = 0;
    if ($s['every1'] > 0 && $number % $s['every1'] === 0) {
        $percent = (int)$s['percent1'];
    }
    // the 20th order matches both rules: the higher discount wins, they are not added
    if ($s['every2'] > 0 && $number % $s['every2'] === 0) {
        $percent = max($percent, (int)$s['percent2']);
    }
    return $percent;
}

// all amounts in cents; $username = null (guest) means no discount
function priceForUser(int $subtotal, ?string $username, array $orders): array
{
    $number   = $username === null ? 0 : nextOrderNumber($username, $orders);
    $percent  = $username === null ? 0 : discountPercent($number);
    $discount = (int)round($subtotal * $percent / 100);
    $total    = $subtotal - $discount;
    $vat      = vatFromGross($total);   // VAT is calculated on the discounted price
    return ['number' => $number, 'percent' => $percent, 'discount' => $discount,
            'total' => $total, 'vat' => $vat, 'net' => $total - $vat];
}

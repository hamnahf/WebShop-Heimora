<?php

const VAT_PERCENT  = 19;   // our prices are gross prices (incl. 19 % VAT)
const MAX_QUANTITY = 99;


//money is calculated in cents to avoid floating point errors
function toCents($price): int
{
    return (int)round((float)$price * 100);
}

function formatCents(int $cents): string
{
    return '€' . number_format($cents / 100, 2, '.', ',');
}

// the VAT that is contained in a gross amount
function vatFromGross(int $grossCents): int
{
    return (int)round($grossCents * VAT_PERCENT / (100 + VAT_PERCENT));
}


//cart content
function cartItems(): array
{
    return (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
}

//number of pieces in the cart (shown in the header icon)
function cartCount(): int
{
    return (int)array_sum(cartItems());
}

// adds a product; returns the product, or null if it does not exist or the quantity is invalid
function cartAdd(string $pid, int $quantity): ?array
{
    if ($quantity < 1 || $quantity > MAX_QUANTITY) {
        return null;
    }
    $product = findProduct(loadProducts(), $pid);
    if ($product === null) {
        return null;
    }
    $cart = cartItems();
    $cart[$pid] = min(MAX_QUANTITY, ($cart[$pid] ?? 0) + $quantity);
    $_SESSION['cart'] = $cart;
    return $product;
}

function cartSetQuantity(string $pid, int $quantity): bool
{
    $cart = cartItems();
    if (!isset($cart[$pid]) || $quantity < 1 || $quantity > MAX_QUANTITY) {
        return false;
    }
    $cart[$pid] = $quantity;
    $_SESSION['cart'] = $cart;
    return true;
}

function cartRemove(string $pid): void
{
    $cart = cartItems();
    unset($cart[$pid]);
    $_SESSION['cart'] = $cart;
}

function cartClear(): void
{
    $_SESSION['cart'] = [];
}

// builds the displayable cart from the session and the product file.
// products that no longer exist are dropped from the cart ('removed' lists their ids).
function buildCart(): array
{
    $products = loadProducts();
    $lines    = [];
    $removed  = [];
    $total    = 0;

    foreach (cartItems() as $pid => $quantity) {
        $product = findProduct($products, (string)$pid);
        if ($product === null) {
            $removed[] = (string)$pid;
            continue;
        }
        $unit  = toCents($product['price']);
        $line  = $unit * (int)$quantity;
        $total += $line;
        $lines[] = [
            'product'  => $product,
            'quantity' => (int)$quantity,
            'unit'     => $unit,
            'total'    => $line,
        ];
    }
    foreach ($removed as $pid) {
        cartRemove($pid);
    }

    $vat = vatFromGross($total);
    return ['lines' => $lines, 'removed' => $removed, 'total' => $total, 'vat' => $vat, 'net' => $total - $vat];
}

//orders (saved persistently in data/orders.json)
function loadOrders(): array
{
    return readJsonList(ORDER_FILE, 'order');
}

function ordersOfUser(string $username): array
{
    $mine = array_filter(loadOrders(), fn($o) => strcasecmp($o['username'], $username) === 0);
    return array_reverse(array_values($mine));   // newest first
}

// saves the cart as a new order and returns its number (null on error) 
function placeOrder(string $username, array $cart, array $address): ?int
{
    if (empty($cart['lines'])) {
        return null;
    }
    $items = [];
    foreach ($cart['lines'] as $line) {
        $items[] = [
            'pid'        => $line['product']['pid'],
            'name'       => $line['product']['name'],
            'unit_cents' => $line['unit'],
            'quantity'   => $line['quantity'],
            'line_cents' => $line['total'],
        ];
    }

    // admins and blocked customers cannot order (checked on the server, not only by the button)
    if (isAdmin($username) || isBlocked($username)) {
        return null;
    }
    return modifyJsonList(ORDER_FILE, 'order', function (array &$orders) use ($username, $cart, $items, $address) {
        $price = priceForUser($cart['total'], $username, $orders);   // Task 3
        $id = 1;
        foreach ($orders as $o) {
            $id = max($id, (int)$o['id'] + 1);
        }
        $orders[] = [
            'id'          => $id,
            'username'    => $username,
            'created'     => date('Y-m-d H:i:s'),
            'status'      => 'ordered',
            'items'       => $items,
            'number'           => $price['number'],
            'subtotal_cents'   => $cart['total'],
            'discount_percent' => $price['percent'],
            'discount_cents'   => $price['discount'],
            'net_cents'   => $price['net'],
            'vat_percent' => VAT_PERCENT,
            'vat_cents'   => $price['vat'],
            'total_cents' => $price['total'],
            'reason'      => '',
            'address'     => $address,
        ];
        return $id;
    });
}


//header icon: empty cart = outline only, cart with items = filled basket with boxes inside
function cartIconSvg(bool $hasItems): string
{
    $svg = '<svg class="cart-icon" viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" focusable="false"'
         . ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">';
    if ($hasItems) {
        $svg .= '<path d="M3 4h2l2.4 11h10.2l2-8H6.2" fill="currentColor" fill-opacity="0.3"/>'
              . '<rect x="8.5" y="8" width="3.2" height="4.5" fill="currentColor" stroke="none"/>'
              . '<rect x="13" y="5.5" width="4" height="7" fill="currentColor" stroke="none"/>';
    } else {
        $svg .= '<path d="M3 4h2l2.4 11h10.2l2-8H6.2"/>';
    }
    return $svg . '<circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg>';
}

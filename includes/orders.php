<?php

// which state may change into which; checked on the server for every click 
const TRANSITIONS = [
    'ordered'    => ['processing', 'shipped', 'rejected', 'canceled'],
    'processing' => ['shipped', 'rejected', 'canceled'],
    'shipped'    => ['finished'],
    'finished'   => [],
    'rejected'   => [],
    'canceled'   => [],
];

// what the customer reads ("processing" is internal, not sent yet) 
const STATUS_LABELS = [
    'ordered'    => 'Ordered',
    'processing' => 'Ordered',
    'shipped'    => 'Shipped, not received',
    'finished'   => 'Finished',
    'rejected'   => 'Rejected',
    'canceled'   => 'Canceled',
];

function canChange(string $from, string $to): bool
{
    return in_array($to, TRANSITIONS[$from] ?? [], true);
}

function findOrder(int $id): ?array
{
    foreach (loadOrders() as $order) {
        if ((int)$order['id'] === $id) {
            return $order;
        }
    }
    return null;
}

// $owner = null means administrator; otherwise the order must belong to $owner 
function changeStatus(int $id, string $new, ?string $owner = null, string $reason = ''): bool
{
    return modifyJsonList(ORDER_FILE, 'order', function (array &$orders) use ($id, $new, $owner, $reason) {
        foreach ($orders as &$order) {
            if ((int)$order['id'] !== $id) {
                continue;
            }
            if (($owner !== null && strcasecmp($order['username'], $owner) !== 0) || !canChange($order['status'], $new)) {
                return false;
            }
            $order['status'] = $new;
            $order['reason'] = $reason;
            return true;
        }
        return false;
    }) === true;
}

const ADDRESS_FIELDS = [
    'name'     => 'Full name',
    'street'   => 'Street and house number',
    'postcode' => 'Postal code',
    'city'     => 'City',
    'country'  => 'Country',
];

// reads the address from the order form; returns [address, list of missing or wrong fields] 
function readAddress(array $input): array
{
    $address = [];
    $errors  = [];
    foreach (ADDRESS_FIELDS as $key => $label) {
        $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $address[$key] = $value;
        if ($value === '' || strlen($value) > 100) {
            $errors[] = $label;
        }
    }
    if ($address['postcode'] !== '' && !preg_match('/^[A-Za-z0-9 -]{3,10}$/', $address['postcode'])) {
        $errors[] = ADDRESS_FIELDS['postcode'];
    }
    return [$address, array_values(array_unique($errors))];
}

// "Jane Doe, Street 1, 85049 Ingolstadt, Germany" 
function formatAddress(array $a): string
{
    return $a['name'] . ', ' . $a['street'] . ', ' . $a['postcode'] . ' ' . $a['city'] . ', ' . $a['country'];
}

// items, discount, total and rejection reason of one order 
function renderOrderDetails(array $order): void
{
    echo "<ul>\n";
    foreach ($order['items'] as $item) {
        echo '<li>' . (int)$item['quantity'] . ' x ' . e($item['name']) . ' (' . e(formatCents((int)$item['unit_cents'])) . " each)</li>\n";
    }
    echo "</ul>\n";
    if (!empty($order['discount_percent'])) {
        echo '<p>Discount ' . (int)$order['discount_percent'] . ' %: -' . e(formatCents((int)$order['discount_cents'])) . "</p>\n";
    }
    echo '<p><strong>Total: ' . e(formatCents((int)$order['total_cents'])) . '</strong> (incl. '
        . e(formatCents((int)$order['vat_cents'])) . " VAT)</p>\n";
    if (!empty($order['address'])) {   // older orders have no address
        echo '<p>Delivery address: ' . e(formatAddress($order['address'])) . "</p>\n";
    }
    if (!empty($order['reason'])) {
        renderError($order['reason'], 'Reason for rejection');
    }
}

function renderCustomerButton(int $id, string $action, string $label): void
{
    echo '<form class="order-actions" action="customer.php" method="post">' . csrfField()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" name="action" value="' . e($action) . '">' . e($label) . "</button></form>\n";
}

<?php

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    handleCartAction();

    // requests from script.js (fetch) stay on the current page and only get a short JSON answer
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        $last = end($flashes) ?: ['type' => 'error', 'message' => 'Unknown error.'];
        header('Content-Type: application/json');
        echo json_encode([
            'ok'       => $last['type'] !== 'error',
            'message'  => $last['message'],
            'count'    => cartCount(),
            'cartLink' => cartLinkHtml(),
        ]);
        exit;
    }
    $fallback = ($postedAction === 'add') ? 'index.php' : 'shoppingCart.php';
    $returnTo = ($postedAction === 'add') ? safeReturnUrl($_POST['return_to'] ?? null, $fallback) : $fallback;
    redirect($returnTo);
}

function handleCartAction(): void
{
    if (!csrfValid()) {
        setFlash('error', 'Your session has expired. Please try again.');
        return;
    }
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $pid    = is_string($_POST['pid'] ?? null) ? $_POST['pid'] : '';

    switch ($action) {
        case 'add':
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT); //checks quantity is an integer
            $product  = ($quantity === false) ? null : cartAdd($pid, $quantity);
            if ($product === null) {
                setFlash('error', 'The product could not be added. Please check the product and the quantity (1 to ' . MAX_QUANTITY . ').');
            } else {
                setFlash('success', $quantity . ' x ' . $product['name'] . ' added to your shopping cart.');
            }
            break;

        case 'addmany':
            $sent  = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
            $added = 0;
            $bad   = 0;
            foreach ($sent as $itemPid => $value) {
                $quantity = filter_var($value, FILTER_VALIDATE_INT);
                if ($quantity !== false && cartAdd((string)$itemPid, $quantity) !== null) {
                    $added += $quantity;
                } else {
                    $bad++;
                }
            }
            if ($added === 0) {
                setFlash('error', 'No products could be added to your shopping cart.');
            } else {
                $text = $added . ($added === 1 ? ' item' : ' items') . ' from your collection list added to your shopping cart.';
                if ($bad > 0) {
                    $text .= ' ' . $bad . ' could not be added.';
                }
                setFlash('success', $text);
            }
            break;

        case 'update':
            $changed = false;
            $failed  = false;
            $sent    = is_array($_POST['quantity'] ?? null) ? $_POST['quantity'] : [];
            foreach ($sent as $itemPid => $value) {
                $quantity = filter_var($value, FILTER_VALIDATE_INT);
                if ($quantity !== false && cartSetQuantity((string)$itemPid, $quantity)) {
                    $changed = true;
                } else {
                    $failed = true;
                }
            }
            if ($failed) {
                setFlash('error', 'Some quantities were invalid (allowed: 1 to ' . MAX_QUANTITY . ') and have not been changed.');
            } elseif ($changed) {
                setFlash('success', 'Your shopping cart has been updated.');
            }
            break;

        case 'remove':
            cartRemove($pid);
            setFlash('success', 'The product has been removed from your shopping cart.');
            break;

        case 'clear':
            cartClear();
            setFlash('success', 'Your shopping cart has been emptied.');
            break;

        case 'checkout':
            $user = currentUser();
            if ($user === null) {
                setFlash('error', 'Please log in to place your order.');
                break;
            }
            if (isBlocked($user)) {
                setFlash('error', 'Your account is blocked by the administrator.');
                break;
            }
            $cart = buildCart();
            if (empty($cart['lines'])) {
                setFlash('error', 'Your shopping cart is empty.');
                break;
            }
            [$address, $wrong] = readAddress($_POST);
            $_SESSION['address'] = $address;   // keep what was typed
            if (!empty($wrong)) {
                setFlash('error', 'Please check your delivery address: ' . implode(', ', $wrong) . '.');
                break;
            }
            $orderId = placeOrder($user, $cart, $address);
            if ($orderId === null) {
                setFlash('error', 'Your order could not be saved. Please try again.');
                break;
            }
            cartClear();
            $placed = findOrder($orderId);
            setFlash('order', 'Order placed successfully! Your order #' . $orderId . ' (' . formatCents($placed['total_cents']) . ') will be sent to ' . formatAddress($address) . '.');
            break;

        default:
            setFlash('error', 'Unknown action.');
    }
}

$cart      = buildCart();
$user      = currentUser();
$isEmpty   = empty($cart['lines']);
// Task 3: price after discount (guests see the normal price)
$price     = priceForUser($cart['total'], $user, loadOrders());
$blocked   = $user !== null && isBlocked($user);
// prefill the address form: what was just typed, otherwise the address of the last order
$address   = $_SESSION['address'] ?? ($user !== null ? (ordersOfUser($user)[0]['address'] ?? []) : []);
if (!empty($cart['removed'])) {
    setFlash('error', 'Some products are no longer available and were removed from your cart.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('priceCalculator.css')) ?>">
</head>
<body>
<?php
renderHeader([
    ["Home", "index.php"],
    ["Furniture", categoryUrl("furniture")],
    ["Price calculator", "priceCalculator.php"],
    ["Log in", "login.php"],
    ["My account", "customer.php"],
]);
?>
    <main>
        <h2>Shopping cart</h2>
        <?php renderFlashes(); ?>

        <?php if ($isEmpty): ?>
        <p class="empty-cart">Your shopping cart is empty. Have a look at our <a href="<?= e(categoryUrl("furniture")) ?>">furniture</a>
           or <a href="<?= e(categoryUrl("decor")) ?>">home decor</a>.</p>
        <p><a href="index.php">Back to homepage</a></p>
        <?php else: ?>
        <section id="cart-section">
            <h3>Your items</h3>
            <form id="cart-form" action="shoppingCart.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update">
                <table class="cart-table">
                    <caption class="visually-hidden">Products in your shopping cart</caption>
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Price per item</th>
                            <th scope="col">Quantity</th>
                            <th scope="col">Total</th>
                            <th scope="col">Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart['lines'] as $line): $p = $line['product']; ?>
                        <tr>
                            <td class="cart-product">
                                <img src="<?= imageSrc($p['imagepath']) ?>" alt="" width="60" height="40">
                                <a href="<?= e(productUrl($p['pid'])) ?>"><?= e($p['name']) ?></a>
                            </td>
                            <td><?= e(formatCents($line['unit'])) ?></td>
                            <td>
                                <label class="visually-hidden" for="cq-<?= e($p['pid']) ?>">Quantity of <?= e($p['name']) ?></label>
                                <input type="number" id="cq-<?= e($p['pid']) ?>" class="list-quantity cart-qty"
                                       name="quantity[<?= e($p['pid']) ?>]" value="<?= (int)$line['quantity'] ?>"
                                       min="1" max="<?= MAX_QUANTITY ?>" required>
                            </td>
                            <td><?= e(formatCents($line['total'])) ?></td>
                            <td>
                                <button type="submit" form="remove-<?= e($p['pid']) ?>" class="remove-button"
                                        aria-label="Remove <?= e($p['name']) ?>">Remove</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <?php if ($price['percent'] > 0): ?>
                        <tr class="cart-sum"><th scope="row" colspan="3">Subtotal</th><td colspan="2"><?= e(formatCents($cart['total'])) ?></td></tr>
                        <tr class="cart-sum cart-discount"><th scope="row" colspan="3">Discount <?= (int)$price['percent'] ?> % (your order no. <?= (int)$price['number'] ?>)</th><td colspan="2">-<?= e(formatCents($price['discount'])) ?></td></tr>
                        <?php endif; ?>
                        <tr class="cart-sum"><th scope="row" colspan="3">Net amount</th><td colspan="2"><?= e(formatCents($price['net'])) ?></td></tr>
                        <tr class="cart-sum"><th scope="row" colspan="3">VAT (<?= VAT_PERCENT ?> %, included in prices)</th><td colspan="2"><?= e(formatCents($price['vat'])) ?></td></tr>
                        <tr class="cart-sum cart-grand-total"><th scope="row" colspan="3">Total (incl. VAT)</th><td colspan="2"><?= e(formatCents($price['total'])) ?></td></tr>
                    </tfoot>
                </table>
                <p class="cart-hint">Change a quantity and the cart updates automatically.</p>
                <p class="cart-actions">
                    <button type="submit" form="clear-form" class="clear-button">Empty cart</button>
                </p>
            </form>

            <?php /* separate small forms for the buttons in the table (HTML forms cannot be nested) */ ?>
            <?php foreach ($cart['lines'] as $line): $pid = $line['product']['pid']; ?>
            <form id="remove-<?= e($pid) ?>" action="shoppingCart.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="pid" value="<?= e($pid) ?>">
            </form>
            <?php endforeach; ?>
            <form id="clear-form" action="shoppingCart.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="clear">
            </form>
        </section>

        <section id="checkout-section">
            <h3>Place your order</h3>
            <?php if ($user !== null): ?>
            <p>You are logged in as <strong><?= e($user) ?></strong>.</p>
            <form action="shoppingCart.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="checkout">
                <h4>Delivery address</h4>
                <?php foreach (ADDRESS_FIELDS as $key => $label): ?>
                <p>
                    <label for="address-<?= $key ?>"><?= e($label) ?>:</label><br>
                    <input type="text" id="address-<?= $key ?>" name="<?= $key ?>" maxlength="100"
                           value="<?= e($address[$key] ?? '') ?>" required<?= $blocked ? ' disabled' : '' ?>>
                </p>
                <?php endforeach; ?>
                <p><button type="submit" class="cart-button"<?= $blocked ? ' disabled' : '' ?>>Order now (<?= e(formatCents($price['total'])) ?>)</button></p>
            </form>
            <?php if ($blocked): ?>
            <?php renderError('Your account is blocked by the administrator.'); ?>
            <?php endif; ?>
            <?php else: ?>
            <p>Only logged-in customers can place an order. Your shopping cart will be kept while you log in.</p>
            <p class="cart-actions">
                <a class="button-link" href="login.php?next=shoppingCart.php">Log in to order</a>
                <a class="button-link button-secondary" href="registration.php?next=shoppingCart.php">Create an account</a>
            </p>
            <?php endif; ?>
        </section>
        
        <p><a href="priceCalculator.php">Open price calculator</a></p>
        <p><a href="index.php">Continue shopping</a></p>
        <?php endif; ?>
        
        

        
    </main>

<?php renderFooter(); ?>
</body>
</html>

<?php
require_once __DIR__ . '/includes/functions.php';

// only for logged-in customers
$username = currentUser();
if ($username === null) {
    redirect('login.php?next=customer.php');
}
if (isAdmin($username)) {
    redirect('admin.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    // a customer may only cancel or confirm receipt, and only for own orders
    if (csrfValid() && in_array($action, ['canceled', 'finished'], true)
        && changeStatus((int)($_POST['id'] ?? 0), $action, $username)) {
        setFlash('success', $action === 'canceled' ? 'Your order has been canceled.' : 'Thank you for confirming the delivery.');
    } else {
        setFlash('error', 'This order can no longer be changed.');
    }
    redirect('customer.php');
}
$orders = ordersOfUser($username);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php
renderHeader([
    ["Home", "index.php"],
    ["Shopping cart", "shoppingCart.php"],
    ["Log out", "logout.php"],
]);
?>
    <main>
        <h2>My account</h2>
        <?php renderFlashes(); ?>

        <section>
            <h3>Personal information</h3>
            <p>Username: <strong><?= e($username) ?></strong></p>
        </section>

        <section>
            <h3>Your orders</h3>
            <?php if (empty($orders)): ?>
            <p>You have not placed any orders yet.</p>
            <?php else: ?>
            <?php foreach ($orders as $order): ?>
            <article>
                <h4>Order #<?= (int)$order['id'] ?> (<?= e($order['created']) ?>)</h4>
                <p class="order-state"><?= e(STATUS_LABELS[$order['status']] ?? $order['status']) ?></p>
                <?php renderOrderDetails($order); ?>
                <?php if (canChange($order['status'], 'canceled')) { renderCustomerButton($order['id'], 'canceled', 'Cancel order'); } ?>
                <?php if ($order['status'] === 'shipped') { renderCustomerButton($order['id'], 'finished', 'I received it'); } ?>
            </article>
            <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section>
            <h3>Account options</h3>
            <p><a href="logout.php">Log out</a></p>
            <p><a href="unregister.php">Unregister account</a></p>
        </section>
    </main>

<?php renderFooter(); ?>
</body>
</html>

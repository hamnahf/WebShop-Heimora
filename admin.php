<?php

require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$views = [
    'new'      => ['New',                 ['ordered']],
    'process'  => ['In process',          ['processing', 'shipped']],
    'rejected' => ['Rejected / canceled', ['rejected', 'canceled']],
    'finished' => ['Finished',            ['finished']],
];
$view = $_GET['view'] ?? 'new';   // after the login the new orders are shown
if (!is_string($view) || !isset($views[$view])) {
    $view = 'new';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
    if (!csrfValid() || !in_array($action, ['processing', 'shipped', 'rejected'], true)) {
        setFlash('error', 'Your session has expired. Please try again.');
    } elseif ($action === 'rejected' && $reason === '') {
        setFlash('error', 'Please enter a reason for the rejection.');
    } elseif (changeStatus((int)($_POST['id'] ?? 0), $action, null, $action === 'rejected' ? $reason : '')) {
        setFlash('success', 'The order has been updated.');
    } else {
        setFlash('error', 'This order can no longer be changed.');
    }
    redirect('admin.php?view=' . $view);
}

$orders = loadOrders();
$inView = fn(array $states) => array_filter($orders, fn($o) => in_array($o['status'], $states, true));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php renderHeader(); ?>
    <main>
        <h2>Order management</h2>
        <p class="admin-tabs">
            <?php foreach ($views as $key => [$label, $states]): ?>
            <a href="admin.php?view=<?= $key ?>"<?= $key === $view ? ' aria-current="page"' : '' ?>><?= e($label) ?> (<?= count($inView($states)) ?>)</a>
            <?php endforeach; ?>
        </p>
        <?php $shown = $inView($views[$view][1]); ?>
        <?php if (empty($shown)): ?>
        <p>There are no orders in this view.</p>
        <?php endif; ?>

        <?php foreach ($shown as $order): $id = (int)$order['id']; ?>
        <article>
            <h3>Order #<?= $id ?> by <?= e($order['username']) ?></h3>
            <p class="order-state"><?= e(ucfirst($order['status'])) ?> (<?= e($order['created']) ?>)</p>
            <?php renderOrderDetails($order); ?>
            <?php if (canChange($order['status'], 'rejected')): ?>
            <form class="order-actions" action="admin.php?view=<?= $view ?>" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <?php if (canChange($order['status'], 'processing')): ?>
                <button type="submit" name="action" value="processing">Start processing</button>
                <?php endif; ?>
                <button type="submit" name="action" value="shipped">Mark as sent</button>
                <p>
                    <label for="reason-<?= $id ?>">Reason for rejection:</label><br>
                    <input type="text" id="reason-<?= $id ?>" name="reason" maxlength="200" placeholder="e.g. product not available">
                </p>
                <button type="submit" name="action" value="rejected">Reject order</button>
            </form>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </main>

<?php renderFooter(); ?>
</body>
</html>

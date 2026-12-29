<?php

require_once __DIR__ . '/includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        setFlash('error', 'Your session has expired. Please try again.');
    } elseif (is_string($_POST['toggle'] ?? null)) {
        toggleBlocked($_POST['toggle']);
        setFlash('success', 'The customer has been updated.');
    } else {
        $settings = [];
        foreach (array_keys(DEFAULT_DISCOUNT) as $key) {
            $max = str_starts_with($key, 'percent') ? 100 : 1000;
            $settings[$key] = max(0, min($max, (int)($_POST[$key] ?? 0)));
        }
        if (saveDiscountSettings($settings)) {
            setFlash('success', 'The discount settings have been saved.');
        } else {
            setFlash('error', 'The settings could not be saved.');
        }
    }
    redirect('adminCustomers.php');
}

$customers = array_filter(loadUsers(), fn($u) => ($u['role'] ?? '') !== 'admin');
$s = discountSettings();
$field = function (string $key, string $label) use ($s): void {
    echo '<p><label for="' . $key . '">' . e($label) . '</label><br>'
        . '<input type="number" id="' . $key . '" name="' . $key . '" min="0" value="' . (int)$s[$key] . '" required></p>' . "\n";
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php renderHeader(); ?>
    <main>
        <h2>Customers</h2>
        <section>
            <h3>Customer list</h3>
            <?php if (empty($customers)): ?>
            <p>There are no customers yet.</p>
            <?php else: ?>
            <table>
                <thead><tr><th>Customer</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= e($c['username']) ?></td>
                        <td><?= empty($c['blocked']) ? 'Active' : 'Blocked' ?></td>
                        <td>
                            <form class="order-actions" action="adminCustomers.php" method="post">
                                <?= csrfField() ?>
                                <button type="submit" name="toggle" value="<?= e($c['username']) ?>"><?= empty($c['blocked']) ? 'Block' : 'Unblock' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>

        <section>
            <h3>Discount settings</h3>
            <form action="adminCustomers.php" method="post">
                <?= csrfField() ?>
                <?php
                $field('every1', 'First rule: every ... th order (0 = off)');
                $field('percent1', 'First rule: discount in %');
                $field('every2', 'Second rule: every ... th order (0 = off)');
                $field('percent2', 'Second rule: discount in %');
                ?>
                <p><button type="submit">Save</button></p>
            </form>
        </section>
    </main>

<?php renderFooter(); ?>
</body>
</html>

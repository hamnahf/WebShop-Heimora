<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) { setFlash('error', 'Your session expired. Please try again.'); redirect('wishlist.php'); }
    $pid = is_string($_POST['pid'] ?? null) ? $_POST['pid'] : '';
    $action = $_POST['action'] ?? '';
    $product = findProduct(loadProducts(), $pid);
    if ($product === null) setFlash('error', 'Product not found.');
    elseif ($action === 'add') {
        // Store each product ID only once (also cleans duplicates from older sessions).
        $items = array_values(array_unique(array_map('strval', $_SESSION['wishlist'] ?? [])));
        if (!in_array((string)$pid, $items, true)) {
            $items[] = (string)$pid;
            setFlash('success', $product['name'] . ' was saved to your wishlist.');
        } else {
            setFlash('success', $product['name'] . ' is already in your wishlist.');
        }
        $_SESSION['wishlist'] = $items;
    } elseif ($action === 'remove') {
        $_SESSION['wishlist'] = array_values(array_filter($_SESSION['wishlist'] ?? [], fn($id) => $id !== $pid));
        setFlash('success', 'Product removed from your wishlist.');
    }
    redirect(safeReturnUrl($_POST['return_to'] ?? null, 'wishlist.php'));
}
$wishlistIds = array_values(array_unique(array_map('strval', $_SESSION['wishlist'] ?? [])));
$_SESSION['wishlist'] = $wishlistIds;
$products = loadProducts();
$items = array_values(array_filter(array_map(fn($id) => findProduct($products, $id), $wishlistIds)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wishlist | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php renderHeader([["Home","index.php"],["Furniture",categoryUrl('furniture')],["Shopping cart","shoppingCart.php"],["Search","search.php"]]); ?>
<main>
    <h2>My wishlist</h2>
    <p>Save products you like and return to them later. Log in to keep your wishlist in your account.</p>
    <?php if (!$items): ?>
        <p>Your wishlist is empty. Browse products and select “Save to wishlist”.</p>
    <?php else: ?>
        <ul class="wishlist-list">
            <?php foreach ($items as $item): ?>
                <li>
                    <a href="<?= e(productUrl($item['pid'])) ?>"><?= e($item['name']) ?></a> — <?= e(formatPrice($item['price'])) ?>
                    <form action="wishlist.php" method="post" style="display:inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="pid" value="<?= e($item['pid']) ?>">
                        <input type="hidden" name="action" value="remove">
                        <button class="remove-button" type="submit">Remove</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php renderFooter(); ?></body></html>

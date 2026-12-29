<?php
/*
 * product.php - template page for the product details
 *   product.php?pid=sofaMax203                       -> one product
 *   product.php?pid1=sofaMax203&pid2=sofaLounge101   -> two products side by side
 */
require_once __DIR__ . '/includes/functions.php';

$products = loadProducts();   // data/products.json

// two products on one page if pid1 or pid2 is used, otherwise one product
$twoProducts = isset($_GET["pid1"]) || isset($_GET["pid2"]);

if ($twoProducts) {
    $slots     = [resolveProduct($products, "pid1"), resolveProduct($products, "pid2")];
    $pageTitle = "Compare products | Heimora";
    $single    = null;
} else {
    $single    = resolveProduct($products, "pid");
    if ($single['product'] !== null) {
        $recent = $_SESSION['recently_viewed'] ?? [];
        $recent = array_values(array_filter($recent, fn($id) => $id !== $single['product']['pid']));
        array_unshift($recent, $single['product']['pid']);
        $_SESSION['recently_viewed'] = array_slice($recent, 0, 5);
    }
    $pageTitle = $single["product"] !== null ? $single["product"]["name"] . " | Heimora" : "Product | Heimora";
}

// navigation: link back to the subcategory of the product (if it is known)
$nav = [
    ["Home", "index.php"],
    ["Furniture", categoryUrl("furniture")],
];
if ($single !== null && $single["product"] !== null) {
    $p = $single["product"];
    $subName = ucfirst($p["subcategory"]);
    foreach (loadCategories() as $c) {
        $s = findSubcategory($c, $p["subcategory"]);
        if ($s !== null) {
            $subName = $s["name"];
        }
    }
    $nav[] = ["Back to " . $subName, categoryUrl($p["category"], $p["subcategory"])];
} else {
    $nav[] = ["Home decor", categoryUrl("decor")];
}
$nav[] = ["Shopping cart", "shoppingCart.php"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php renderHeader($nav); ?>
    <main>
<?php if ($twoProducts): ?>
        <h2>Compare products</h2>
        <div class="compare-grid">
            <?php foreach ($slots as $i => $slot): ?>
            <div>
                <?php
                if ($slot["error"] !== null) {
                    renderError($slot["error"], $slot["param"]);
                } else {
                    renderProductCard($slot["product"], "h3", "-" . ($i + 1));
                }
                ?>
            </div>
            <?php endforeach; ?>
        </div>

        <?php renderCollectionSection(); ?>
        <p><a href="index.php">Back to homepage</a></p>
<?php elseif ($single["error"] !== null): ?>
        <h2>Product</h2>
        <?php renderError($single["error"]); ?>
        <p><a href="index.php">Back to homepage</a></p>
<?php else: ?>
        <?php renderProductDetail($single["product"]); ?>
        <?php renderCollectionSection(); ?>

        <p><a href="<?= e(categoryUrl($single["product"]["category"], $single["product"]["subcategory"])) ?>">Return to the category</a></p>
<?php endif; ?>
    </main>

<?php renderFooter(["collection.js"]); ?>
</body>
</html>

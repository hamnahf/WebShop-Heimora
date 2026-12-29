<?php
/*
 * category.php - one template page for all category lists
 *   category.php?category=furniture                      -> all furniture
 *   category.php?category=furniture&subcategory=sofas    -> only sofas
 */
require_once __DIR__ . '/includes/functions.php';

$products   = loadProducts();     // data/products.json
$categories = loadCategories();   // data/categories.json

$error       = null;
$category    = null;
$subcategory = null;

if (empty($categories)) {
    $error = "The category data could not be loaded.";
} else {
    [$categoryId, $error] = readParam("category");

    if ($error === null) {
        $category = findCategory($categories, $categoryId);
        if ($category === null) {
            $error = "Unknown category: " . $categoryId;
        } elseif (isset($_GET["subcategory"])) {
            [$subId, $error] = readParam("subcategory");
            if ($error === null) {
                $subcategory = findSubcategory($category, $subId);
                if ($subcategory === null) {
                    $error = "Unknown subcategory: " . $subId;
                }
            }
        }
    }
}

// title, heading and intro text depend on the chosen category
$pageTitle = "Category | Heimora";
$heading   = "Category";
$intro     = "";
$list      = [];
if ($error === null) {
    if ($subcategory !== null) {
        $pageTitle = $subcategory["name"] . " | Heimora";
        $heading   = "Category: " . $category["name"] . " > " . $subcategory["name"];
        $intro     = $subcategory["intro"];
        $list      = productsByCategory($products, $category["id"], $subcategory["id"]);
    } else {
        $pageTitle = $category["name"] . " | Heimora";
        $heading   = "Category: " . $category["name"];
        $intro     = $category["intro"];
        $list      = productsByCategory($products, $category["id"]);
    }
}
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
<?php
renderHeader([
    ["Home", "index.php"],
    ["Search", "search.php"],
    ["Furniture", categoryUrl("furniture")],
    ["Home decor", categoryUrl("decor")],
    ["Shopping cart", "shoppingCart.php"],
    ["Price calculator", "priceCalculator.php"],
    ["Wishlist", "wishlist.php"],
    ["Log in", "login.php"],
    ["About the seller", "about.php"],
]);
?>
    <main>
<?php if ($error !== null): ?>
        <h2><?= e($heading) ?></h2>
        <?php renderError($error); ?>
        <?php if (!empty($categories)): ?>
        <section>
            <h3>Choose a category</h3>
            <ul>
                <?php foreach ($categories as $c): ?>
                <li><a href="<?= e(categoryUrl($c["id"])) ?>"><?= e($c["name"]) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
<?php else: ?>
        <h2><?= e($heading) ?></h2>
        <p><?= e($intro) ?></p>

        <?php if ($subcategory === null && !empty($category["subcategory"])): ?>
        <section>
            <h3>Subcategories</h3>
            <ul>
                <?php foreach ($category["subcategory"] as $sub): ?>
                <li><a href="<?= e(categoryUrl($category["id"], $sub["id"])) ?>"><?= e($sub["name"]) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <section>
            <h3>Available Products</h3>
            <?php if (empty($list)): ?>
            <p>There are no products in this category yet.</p>
            <?php else: ?>
            <ul>
                <?php foreach ($list as $p): ?>
                <li>
                    <?php renderProductCard($p); ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <?php renderCollectionSection(); ?>
<?php endif; ?>

        <p><a href="index.php">Back to homepage</a></p>
    </main>

<?php renderFooter(["collection.js"]); ?>
</body>
</html>

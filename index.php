<?php
require_once __DIR__ . '/includes/functions.php';

// Texts of this page (no database yet, so they are stored in variables)
$pageTitle         = "Home | Heimora";
$welcomeHeading    = "Welcome to Heimora";
$welcomeText       = "Heimora is a small web shop for practical and well-designed home essentials. Browse our categories, create a customer account and find everything you need to furnish your home.";
$categoriesHeading = "Product categories";
$customerHeading   = "Customer area";
$infoHeading       = "Information";

$categories = loadCategories();   // from data/categories.json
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
    ["My account", "customer.php"],
    ["About the seller", "about.php"],
]);
?>
    <main>
        <h2><?= e($welcomeHeading) ?></h2>
        <p><?= e($welcomeText) ?></p>

        <section>
            <h3><?= e($categoriesHeading) ?></h3>
            <?php if (empty($categories)): ?>
                <p class="error-message">The categories could not be loaded.</p>
            <?php else: ?>
            <ul>
                <?php foreach ($categories as $category): ?>
                <li>
                    <a href="<?= e(categoryUrl($category['id'])) ?>"><?= e($category['name']) ?></a>
                    <ul>
                        <?php foreach ($category['subcategory'] as $sub): ?>
                        <li><a href="<?= e(categoryUrl($category['id'], $sub['id'])) ?>"><?= e($sub['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <?php
        // Resolve the session's recently viewed IDs against the product catalogue.
        $allProducts = loadProducts();
        $recentIds = array_slice(array_values(array_unique(array_map('strval', $_SESSION['recently_viewed'] ?? []))), 0, 5);
        $recentProducts = array_values(array_filter(array_map(
            fn($id) => findProduct($allProducts, $id),
            $recentIds
        )));
        ?>
        <?php if ($recentProducts): ?>
        <section class="recently-viewed-section" aria-labelledby="recently-viewed-heading">
            <div class="recently-viewed-heading">
                <div>
                    <p class="recently-viewed-eyebrow">PICK UP WHERE YOU LEFT OFF</p>
                    <h3 id="recently-viewed-heading">Recently viewed</h3>
                </div>
                <span class="recently-viewed-count"><?= count($recentProducts) ?> <?= count($recentProducts) === 1 ? 'product' : 'products' ?></span>
            </div>
            <div class="recently-viewed-grid">
                <?php foreach ($recentProducts as $recentProduct): ?>
                <article class="recently-viewed-card">
                    <a class="recently-viewed-image-link" href="<?= e(productUrl($recentProduct['pid'])) ?>" aria-label="View <?= e($recentProduct['name']) ?>">
                        <img src="<?= e(imageSrc($recentProduct['imagepath'])) ?>" alt="<?= e($recentProduct['name']) ?>" loading="lazy">
                    </a>
                    <div class="recently-viewed-card-content">
                        <h4><a href="<?= e(productUrl($recentProduct['pid'])) ?>"><?= e($recentProduct['name']) ?></a></h4>
                        <p class="recently-viewed-price"><?= e(formatPrice($recentProduct['price'])) ?></p>
                        <a class="recently-viewed-link" href="<?= e(productUrl($recentProduct['pid'])) ?>">View product <span aria-hidden="true">→</span></a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section>
            <h3><?= e($customerHeading) ?></h3>
            <ul>
                <li><a href="login.php">Log in to your account</a></li>
                <li><a href="registration.php">Create a new account</a></li>
                <li><a href="shoppingCart.php">View your shopping cart</a></li>
            </ul>
        </section>

        <section>
            <h3><?= e($infoHeading) ?></h3>
            <ul>
                <li><a href="about.php">About the seller</a></li>
            </ul>
        </section>
    </main>

<?php renderFooter(); ?>
</body>
</html>

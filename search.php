<?php
require_once __DIR__ . '/includes/functions.php';
$products = loadProducts();
$queryInput = $_GET['q'] ?? '';
$categoryInput = $_GET['category'] ?? '';
$priceInput = $_GET['max_price'] ?? '';
$query = trim(is_string($queryInput) ? $queryInput : '');
$category = is_string($categoryInput) ? $categoryInput : '';
$maxPriceRaw = is_string($priceInput) ? $priceInput : '';
$maxPrice = ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float)$maxPriceRaw >= 0) ? (float)$maxPriceRaw : null;
$results = array_values(array_filter($products, function($p) use ($query, $category, $maxPrice) {
    $haystack = strtolower($p['name'].' '.$p['description'].' '.$p['details']);
    return ($query === '' || str_contains($haystack, strtolower($query))) && ($category === '' || $p['category'] === $category) && ($maxPrice === null || (float)$p['price'] <= $maxPrice);
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php renderHeader([["Home","index.php"],["Furniture",categoryUrl('furniture')],["Wishlist","wishlist.php"],["Shopping cart","shoppingCart.php"]]); ?>
<main>
    <h2>Find your furniture</h2>
    <form method="get" action="search.php" class="search-form">
        <label for="q">Search products</label>
        <input id="q" name="q" type="search" value="<?= e($query) ?>" placeholder="e.g. sofa, oak, desk">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <option value="furniture" <?= $category==='furniture'?'selected':'' ?>>Furniture</option>
            <option value="decor" <?= $category==='decor'?'selected':'' ?>>Home decor</option>
        </select>
        <label for="max_price">Maximum price (€)</label>
        <input id="max_price" name="max_price" type="number" min="0" step="0.01" value="<?= e($maxPriceRaw) ?>" placeholder="No limit">
        <button class="add-button" type="submit">Search</button>
    </form>
    <h3><?= count($results) ?> matching product(s)</h3>
    <?php if (!$results): ?>
        <p>No products match your search. Try another keyword or remove a filter.</p>
    <?php else: ?>
        <div class="search-results">
            <?php foreach ($results as $product): ?>
                <?php renderProductCard($product); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php renderCollectionSection(); ?>
</main>
<?php renderFooter(['collection.js']); ?></body></html>

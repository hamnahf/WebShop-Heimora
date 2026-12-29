<?php
require_once __DIR__ . '/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Price Calculator | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('priceCalculator.css')) ?>">
</head>
<body>
<?php
renderHeader([
    ["Home", "index.php"],
    ["Furniture", categoryUrl("furniture")],
    ["Home decor", categoryUrl("decor")],
    ["Shopping cart", "shoppingCart.php"],
    ["Log in", "login.php"],
    ["My account", "customer.php"],
    ["About the seller", "about.php"],
]);
?>
    <main>
        <h2>Price calculator</h2>
        <p>Calculate prices with tax, work out an order total and browse a sample product list.</p>

        <section>
            <h3>1. Price with tax (19%)</h3>
            <div class="calc-fields">
                <p>
                    <label for="priceWOTax">Price without tax (EUR)</label><br>
                    <input type="text" id="priceWOTax" value="100">
                </p>
                <p><button type="button" id="priceBtn" class="calc-button">Calculate</button></p>
                <p id="priceResult" class="result"></p>
            </div>
        </section>

        <section>
            <h3>2. Order summary</h3>
            <p class="function-note">Uses the function <code>calculateOrderSummary</code>.</p>
            <div class="calc-fields">
                <p>
                    <label for="unitPrice">Unit price without tax (EUR)</label><br>
                    <input type="text" id="unitPrice" value="9.90">
                </p>
                <p>
                    <label for="quantity">Quantity</label><br>
                    <input type="number" id="quantity" min="1" value="5">
                </p>
                <p>
                    <label for="coupon">Coupon (try WEB10 or FREESHIP)</label><br>
                    <input type="text" id="coupon">
                </p>
                <p><button type="button" id="orderBtn" class="calc-button">Show summary</button></p>
                <p id="orderResult" class="result"></p>
            </div>
        </section>

        <section>
            <h3>3. Filter and sort products</h3>
            <p class="function-note">Uses the function <code>filterAndSortProducts</code>.</p>
            <div class="calc-fields">
                <p>
                    <label for="search">Search</label><br>
                    <input type="text" id="search" placeholder="e.g. blue">
                </p>
                <p>
                    <label for="maxPrice">Max. price without tax (EUR)</label><br>
                    <input type="text" id="maxPrice">
                </p>
                <p>
                    <label for="sortKey">Sort by</label><br>
                    <select id="sortKey">
                        <option value="name-asc">Name (A-Z)</option>
                        <option value="price-asc">Price (low to high)</option>
                        <option value="price-desc">Price (high to low)</option>
                    </select>
                </p>
            </div>
            <table>
                <thead>
                    <tr><th>Product</th><th>Price w/o tax</th><th>Price with tax</th></tr>
                </thead>
                <tbody id="productBody"></tbody>
            </table>
        </section>

        <p><a href="shoppingCart.php">Back to shopping cart</a></p>
    </main>

<?php renderFooter(["priceCalculator.js"]); ?>
</body>
</html>
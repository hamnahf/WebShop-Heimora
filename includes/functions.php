<?php
/*
 * functions.php - shared helper functions of the Heimora web shop (Sheet 4)
 *
 *  - reading the JSON files (products and categories)
 *  - checking URL parameters ($_GET) and handling error cases
 *  - small functions that print the common page parts (header, footer, product card)
 *  - Sheet 5: auth.php (login, session, orders storage) and cart.php (shopping cart)
 */

const PRODUCT_FILE  = __DIR__ . '/../data/products.json';
const CATEGORY_FILE = __DIR__ . '/../data/categories.json';

date_default_timezone_set('Europe/Berlin');

//json data 

/* reads a json file and returns the list stored under $key (empty array on any error) */
function readJsonList(string $file, string $key): array
{
    if (!is_readable($file)) {
        return [];
    }
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data) || !isset($data[$key]) || !is_array($data[$key])) {
        return [];
    }
    return $data[$key];
}

function loadProducts(): array
{
    return readJsonList(PRODUCT_FILE, 'product');
}

function loadCategories(): array
{
    return readJsonList(CATEGORY_FILE, 'category');
}

function findProduct(array $products, string $pid): ?array
{
    foreach ($products as $product) {
        if ((string)$product['pid'] === $pid) {
            return $product;
        }
    }
    return null;
}

function findCategory(array $categories, string $id): ?array
{
    foreach ($categories as $category) {
        if ($category['id'] === $id) {
            return $category;
        }
    }
    return null;
}

function findSubcategory(array $category, string $id): ?array
{
    foreach ($category['subcategory'] ?? [] as $sub) {
        if ($sub['id'] === $id) {
            return $sub;
        }
    }
    return null;
}

/* all products of a category (and optionally of one subcategory) */
function productsByCategory(array $products, string $category, ?string $subcategory = null): array
{
    return array_values(array_filter($products, function ($p) use ($category, $subcategory) {
        if ($p['category'] !== $category) {
            return false;
        }
        return $subcategory === null || $p['subcategory'] === $subcategory;
    }));
}

/* ---------------------------------------------------------
   URL parameters
   --------------------------------------------------------- */

/*
 * Checks one query parameter, e.g. ?pid=sofaMax203
 * Returns [value, errorMessage]: exactly one of them is null.
 */
function readParam(string $name): array
{
    if (!isset($_GET[$name])) {
        return [null, "Parameter is missing!"];
    }
    $value = $_GET[$name];
    if (is_array($value)) {
        return [null, "Invalid value for the parameter!"];
    }
    if (empty($value)) {
        return [null, "No value for the parameter!"];
    }
    // only letters, digits, "-" and "_" are allowed (our ids look like "sofaMax203")
    if (!preg_match('/^[A-Za-z0-9_-]{1,60}$/', $value)) {
        return [null, "Invalid value for the parameter!"];
    }
    return [$value, null];
}

/*
 * Reads a product id from the URL parameter $param and looks the product up.
 * Returns ['param' => name, 'product' => array|null, 'error' => string|null]
 */
function resolveProduct(array $products, string $param): array
{
    [$pid, $error] = readParam($param);
    if ($error === null) {
        if (empty($products)) {
            $error = "The product data could not be loaded.";
        } else {
            $product = findProduct($products, $pid);
            if ($product === null) {
                $error = "No product with the ID \"" . $pid . "\" found!";
            } else {
                return ['param' => $param, 'product' => $product, 'error' => null];
            }
        }
    }
    return ['param' => $param, 'product' => null, 'error' => $error];
}

//formatting

/* escapes text for safe output in HTML */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* 1199 -> €1,199.00 (same format as the JavaScript collection list) */
function formatPrice($price): string
{
    return '€' . number_format((float)$price, 2, '.', ',');
}

/* price for the data-price attribute (plain number with a dot) */
function plainPrice($price): string
{
    return number_format((float)$price, 2, '.', '');
}

/* stylesheet/script URL with the file's modification time, so browsers never use an outdated cached copy */
function assetUrl(string $file): string
{
    $path = __DIR__ . '/../' . $file;
    return $file . (is_file($path) ? '?v=' . filemtime($path) : '');
}

/* image path for the src attribute (file names contain spaces) */
function imageSrc(string $path): string
{
    // if the image file does not exist (yet), show the placeholder instead of a broken image
    $file = __DIR__ . '/../' . preg_replace('#^\./#', '', $path);
    if (!is_file($file)) {
        $path = './images/placeholder.svg';
    }
    return str_replace(' ', '%20', e($path));
}

function productUrl(string $pid): string
{
    return 'product.php?pid=' . urlencode($pid);
}

function categoryUrl(string $category, ?string $subcategory = null): string
{
    $url = 'category.php?category=' . urlencode($category);
    if ($subcategory !== null) {
        $url .= '&subcategory=' . urlencode($subcategory);
    }
    return $url;
}

/* ---------------------------------------------------------
   Common page parts
   --------------------------------------------------------- */

/* reusable cart link HTML, also returned after background cart updates */
function cartLinkHtml(): string
{
    $count = cartCount();
    $label = $count === 0 ? 'Shopping cart (empty)' : 'Shopping cart (' . $count . ($count === 1 ? ' item)' : ' items)');
    $html = '<a class="cart-link' . ($count > 0 ? ' cart-filled' : '') . '" href="shoppingCart.php" aria-label="' . e($label) . '" title="' . e($label) . '">' . cartIconSvg($count > 0);
    if ($count > 0) $html .= '<span class="cart-count">' . $count . '</span>';
    return $html . '</a>';
}

/* prints the header; $nav is a list of [label, link] pairs (or null for no navigation) */
function renderHeader(?array $nav = null, bool $tagline = true): void
{
    $user  = currentUser();
    $count = cartCount();
    $admin = $user !== null && isAdmin($user);
    if ($admin) {   // the administrator gets an own menu and no shopping cart
        $nav = [["Orders", "admin.php"], ["Customers & discounts", "adminCustomers.php"], ["Log out", "logout.php"]];
    }

    echo "    <header>\n";

    // top-right corner: login state and the shopping cart symbol (empty cart / cart with items)
    echo "        <div class=\"header-tools\">\n";
    if ($user !== null) {
        echo '            <span class="header-user">Logged in as <strong>' . e($user) . "</strong></span>\n";
    }
    if (!$admin) {
        echo '            ' . cartLinkHtml() . "\n";
    }
    echo "        </div>\n";

    echo "        <h1>Heimora</h1>\n";
    if ($tagline) {
        echo "        <p>Thoughtful essentials for your home.</p>\n";
    }
    if (!empty($nav)) {
        $links = [];
        foreach ($nav as [$label, $href]) {
            // a logged-in customer sees "Log out" instead of "Log in"
            if ($user !== null && $href === 'login.php') {
                [$label, $href] = ['Log out', 'logout.php'];
            }
            $links[] = '<a href="' . e($href) . '">' . e($label) . '</a>';
        }
        echo "        <nav aria-label=\"Main navigation\">\n            "
            . implode(" |\n            ", $links)
            . "\n        </nav>\n";
    }
    echo "    </header>\n\n";
    // Show one-time action feedback on whichever page the customer is viewing.
    renderFlashes();
}

/* Accept only a local relative URL for Post/Redirect/Get return navigation. */
function safeReturnUrl($candidate, string $fallback = 'index.php'): string
{
    if (!is_string($candidate) || $candidate === '' || str_starts_with($candidate, '//') || str_contains($candidate, '://')) {
        return $fallback;
    }
    $parts = parse_url($candidate);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return $fallback;
    }
    $path = $parts['path'] ?? '';
    if ($path === '' || str_contains($path, '..')) {
        return $fallback;
    }
    return $candidate;
}

/* prints the footer and the script tags ($scripts = additional scripts, e.g. collection.js) */
function renderFooter(array $scripts = []): void
{
    echo "    <footer>\n        <p>&copy; 2026 Heimora</p>\n    </footer>\n";
    echo '    <script src="' . e(assetUrl('script.js')) . "\"></script>\n";
    foreach ($scripts as $script) {
        echo '    <script src="' . e(assetUrl($script)) . "\"></script>\n";
    }
}

/* prints an error message */
function renderError(string $message, ?string $label = null): void
{
    echo '<p class="error-message" role="alert">';
    if ($label !== null) {
        echo '<strong>' . e($label) . ':</strong> ';
    }
    echo e($message) . "</p>\n";
}

/* "add to shopping cart" form (POST to shoppingCart.php, see cart.php) */
function renderCartForm(array $p, string $idSuffix = ''): void
{
    $inputId = 'cart-qty-' . $p['pid'] . $idSuffix;
    echo '<form class="cart-form" action="shoppingCart.php" method="post">' . "\n";
    echo '    <input type="hidden" name="return_to" value="' . e($_SERVER['REQUEST_URI'] ?? 'index.php') . '">' . "\n";
    echo '    ' . csrfField() . "\n";
    echo '    <input type="hidden" name="action" value="add">' . "\n";
    echo '    <input type="hidden" name="pid" value="' . e($p['pid']) . '">' . "\n";
    echo '    <label for="' . e($inputId) . '">Quantity:</label>' . "\n";
    echo '    <input type="number" id="' . e($inputId) . '" name="quantity" value="1" min="1" max="' . MAX_QUANTITY . '" required>' . "\n";
    echo '    <button type="submit" class="cart-button">Add to shopping cart</button>' . "\n";
    echo "</form>\n";
}

/*
 * The "add to collection list" row. It needs the data-* attributes of the surrounding
 * element with class "product" (see collection.js).
 */
function renderAddRow(array $p, string $idSuffix = ''): void
{
    $inputId = 'qty-' . $p['pid'] . $idSuffix;
    echo '<p class="add-row">' . "\n";
    echo '    <label for="' . e($inputId) . '">Quantity:</label>' . "\n";
    echo '    <input type="number" id="' . e($inputId) . '" class="add-quantity" value="1" min="1" max="99">' . "\n";
    echo '    <button type="button" class="add-button">Add to collection list</button>' . "\n";
    echo "</p>\n";
    echo '<p class="add-message" aria-live="polite"></p>' . "\n";
}

/* attributes that collection.js reads from every product element */
function productDataAttributes(array $p): string
{
    return 'data-id="' . e($p['pid']) . '" data-name="' . e($p['name']) . '" data-price="' . e(plainPrice($p['price'])) . '"';
}

/* a product "card" as used in category lists and in the two-product view */
function renderWishlistButton(array $p, string $label = '♡ Save to wishlist'): void
{
    // Normalize and deduplicate IDs so old/session data cannot show a product twice.
    $wishlistIds = array_values(array_unique(array_map('strval', $_SESSION['wishlist'] ?? [])));
    $_SESSION['wishlist'] = $wishlistIds;
    $saved = in_array((string)$p['pid'], $wishlistIds, true);
    echo '<form class="wishlist-inline" action="wishlist.php" method="post">' . csrfField();
    echo '<input type="hidden" name="return_to" value="' . e($_SERVER['REQUEST_URI'] ?? 'index.php') . '">';
    echo '<input type="hidden" name="pid" value="' . e($p['pid']) . '">';
    echo '<input type="hidden" name="action" value="' . ($saved ? 'remove' : 'add') . '">';
    echo '<button type="submit" class="button-secondary">' . ($saved ? '♥ Saved (remove)' : e($label)) . '</button></form>';
}

function renderProductCard(array $p, string $heading = 'h4', string $idSuffix = ''): void
{
    echo '<article class="product" ' . productDataAttributes($p) . ">\n";
    echo '    <img src="' . imageSrc($p['imagepath']) . '" alt="' . e($p['name']) . '" width="200" height="133">' . "\n";
    echo "    <$heading>" . e($p['name']) . "</$heading>\n";
    echo "    <dl>\n";
    echo '        <dt>Price:</dt><dd>' . e(formatPrice($p['price'])) . "</dd>\n";
    echo '        <dt>Description:</dt><dd>' . e($p['description']) . "</dd>\n";
    echo "    </dl>\n";
    echo '    <p><a href="' . e(productUrl($p['pid'])) . '">View product details</a></p>' . "\n";
    renderWishlistButton($p);
    renderCartForm($p, $idSuffix);
    renderAddRow($p, $idSuffix);
    echo "</article>\n";
}

/* the full detail view of one product (template for product.php?pid=...) */
function renderProductDetail(array $p): void
{
    echo '<h2>' . e($p['name']) . "</h2>\n\n";
    echo '<p><img src="' . imageSrc($p['imagepath']) . '" alt="' . e($p['name']) . '" width="400" height="250"></p>' . "\n\n";

    echo "<section>\n    <h3>Product Overview</h3>\n";
    echo '    <p><strong>Price:</strong> ' . e(formatPrice($p['price'])) . " (incl. VAT)</p>\n";
    echo '    <p><strong>Product ID:</strong> ' . e($p['pid']) . "</p>\n";
    echo '    <p><strong>Availability:</strong> ' . e($p['availability'] ?? 'Please ask') . "</p>\n";
    echo "    <h4>Description</h4>\n";
    echo '    <p>' . e($p['details'] ?? $p['description']) . "</p>\n";
    if (!empty($p['specifications'])) {
        echo "    <h4>Specifications</h4>\n    <ul>\n";
        foreach ($p['specifications'] as $label => $value) {
            echo '        <li><strong>' . e($label) . ':</strong> ' . e($value) . "</li>\n";
        }
        echo "    </ul>\n";
    }
    echo "</section>\n\n";

    renderWishlistButton($p);
    echo "<section>\n    <h3>Shopping Cart</h3>\n";
    renderCartForm($p);
    echo "</section>\n\n";

    echo '<section class="product" ' . productDataAttributes($p) . ">\n";
    echo "    <h3>Add to Collection List</h3>\n";
    renderAddRow($p);
    echo "</section>\n\n";
}

// the collection list section that collection.js fills
function renderCollectionSection(): void
{
    echo '<section id="collection-section" data-csrf="' . e(csrfToken()) . "\">\n";
    echo "    <h3>Collection List</h3>\n";
    echo "    <div id=\"collection-content\"></div>\n";
    echo "</section>\n";
}


// Sheet 5: login, session and shopping cart (needs the functions above)
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/orders.php';     // Task 2
require_once __DIR__ . '/discount.php';   // Task 3
require_once __DIR__ . '/saved.php';      // lists saved with the account
startSession();
syncSavedLists();
ensureAdmin();

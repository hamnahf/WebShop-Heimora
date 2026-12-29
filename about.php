<?php
require_once __DIR__ . '/includes/functions.php';

// Texts of this page (no database yet, so they are stored in variables)
$pageTitle    = "About the Seller | Heimora";
$heading      = "About the Seller";
$introText    = "Welcome to Heimora! We provide modern, functional, and aesthetic furniture and decor items to turn your space into a home.";
$infoHeading  = "Seller Information";
$companyName  = "Heimora Home & Decor GmbH";
$owner        = "Heimora";
$address      = "Esplanade 10, 85049 Ingolstadt, Germany";
$phone        = "+49 841 1234XXX";
$email        = "support@heimora.com";
$taxId        = "DE123456789";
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
    ["Furniture", categoryUrl("furniture")],
    ["Home decor", categoryUrl("decor")],
    ["Shopping cart", "shoppingCart.php"],
    ["Wishlist", "wishlist.php"],
    ["Search", "search.php"],
    ["Log in", "login.php"],
    ["My account", "customer.php"],
]);
?>
    <main>
        <h2><?= e($heading) ?></h2>
        <p><?= e($introText) ?></p>

        <section>
            <h3><?= e($infoHeading) ?></h3>
            <p><strong>Company Name:</strong> <?= e($companyName) ?></p>
            <p><strong>Owner / Managing Director:</strong> <?= e($owner) ?></p>
            <p><strong>Address:</strong> <?= e($address) ?></p>
            <p><strong>Phone:</strong> <?= e($phone) ?></p>
            <p><strong>Email:</strong> <?= e($email) ?></p>
            <p><strong>Tax ID:</strong> <?= e($taxId) ?></p>
        </section>

        <p><a href="index.php">Back to homepage</a></p>
    </main>

<?php renderFooter(); ?>
</body>
</html>

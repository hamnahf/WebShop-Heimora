<?php require_once __DIR__ . '/includes/functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unregister Account | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php
renderHeader([
    ["Home", "index.php"],
    ["My account", "customer.php"],
]);
?>
    <main>
        <h2>Unregister account</h2>
        <p>This page is a placeholder. Account deletion is not available yet.</p>
        <p><a href="customer.php">Back to my account</a></p>
    </main>

<?php renderFooter(); ?>
</body>
</html>

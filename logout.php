<?php
require_once __DIR__ . '/includes/functions.php';
logOut();   // ends the session (the shopping cart of the session is discarded as well)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php renderHeader(null, false); ?>
    <main>
        <h2>You have been logged out</h2>
        <p>You have successfully left your customer account.</p>
        <p><a href="login.php">Log in again</a></p>
        <p><a href="index.php">Return to the homepage</a></p>
    </main>

<?php renderFooter(); ?>
</body>
</html>

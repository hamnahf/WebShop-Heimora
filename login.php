<?php
require_once __DIR__ . '/includes/functions.php';

$next = nextPage();

if (currentUser() !== null) {
    redirect(isAdmin(currentUser()) ? 'admin.php' : $next);
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!csrfValid()) {
        $error = "Your session has expired. Please try again.";
    } else {
        $name = checkCredentials($username, $password);
        if ($name === null) {
            $error = "Invalid username or password.";
        } else {
            logIn($name);   // the shopping cart stays in the session
            redirect(isAdmin($name) ? 'admin.php' : $next);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php
renderHeader([
    ["Home", "index.php"],
    ["Shopping cart", "shoppingCart.php"],
    ["About the seller", "about.php"],
]);
?>
    <main>
        <h2>Log in to your account</h2>
        <p>Enter your username and password to access your customer area.</p>
        <?php if ($next === 'shoppingCart.php'): ?>
        <p>Please log in to place your order. Your shopping cart will be kept.</p>
        <?php endif; ?>
        <?php renderFlashes(); ?>
        <?php if ($error !== null) { renderError($error); } ?>

        <form action="login.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <p>
                <label for="username">Username:</label><br>
                <input type="text" id="username" name="username"
                       value="<?= e($username ?? '') ?>" autocomplete="username" required>
            </p>
            <p>
                <label for="password">Password:</label><br>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </p>
            <p>
                <button type="submit">Log in</button>
            </p>
            <p>
                No account yet? <a href="registration.php?next=<?= e(urlencode($next)) ?>">Create a new account</a>
            </p>
        </form>
    </main>

<?php renderFooter(); ?>
</body>
</html>

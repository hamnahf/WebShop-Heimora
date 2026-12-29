<?php
require_once __DIR__ . '/includes/functions.php';

$next = nextPage();

if (currentUser() !== null) {
    redirect($next);
}

$errors   = [];
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm-password'] ?? null) ? $_POST['confirm-password'] : '';

    if (!csrfValid()) {
        $errors[] = "Your session has expired. Please try again.";
    } else {
        $errors = validateRegistration($username, $password, $confirm);
        if (empty($errors)) {
            if (createUser($username, $password)) {
                logIn($username);
                setFlash('success', 'Your account has been created. Welcome, ' . $username . '!');
                redirect($next);
            }
            $errors[] = "This username is already taken.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create an Account | Heimora</title>
    <link rel="stylesheet" href="<?= e(assetUrl('mystyle.css')) ?>">
</head>
<body>
<?php
renderHeader([
    ["Home", "index.php"],
    ["Log in", "login.php"],
]);
?>
    <main>
        <h2>Create an account</h2>
        <p>Fill in the fields below to register.</p>
        <?php foreach ($errors as $error) { renderError($error); } ?>

        <form action="registration.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <p>
                <label for="username">Username:</label><br>
                <input type="text" id="username" name="username"
                       value="<?= e($username) ?>" autocomplete="username" required>
            </p>
            <p>
                <label for="password">Password:</label><br>
                <input type="password" id="password" name="password"
                       autocomplete="new-password" required>
            </p>
            <p>
                <label for="confirm-password">Confirm password:</label><br>
                <input type="password" id="confirm-password"
                       name="confirm-password" autocomplete="new-password" required>
            </p>
            <p>
                <button type="submit">Create account</button>
            </p>
            <p>
                <a href="login.php?next=<?= e(urlencode($next)) ?>">Cancel</a>
            </p>
        </form>
    </main>

<?php renderFooter(); ?>
</body>
</html>

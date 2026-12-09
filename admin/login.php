<?php

require_once __DIR__ . '/session.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $passwordFile = dirname($_SERVER['DOCUMENT_ROOT'])
        . '/priv/lernkarten/.htpasswd';

    $authenticated = false;

    if (is_readable($passwordFile)) {

        $lines = file($passwordFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {

            $parts = explode(':', $line, 2);

            if (count($parts) !== 2) {
                continue;
            }

            [$storedUser, $storedHash] = $parts;

            if (
                hash_equals($storedUser, $username) &&
                password_verify($password, $storedHash)
            ) {
                $authenticated = true;
                break;
            }
        }
    }

    if ($authenticated) {

        session_regenerate_id(true);

        $_SESSION['admin_logged_in'] = true;

        header('Location: index.php');
        exit;
    } else {
        $error = 'Benutzername oder Passwort falsch.';
    }
}
?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lernkarten – Anmeldung</title>
</head>

<body>

    <h2>Administration – Anmeldung</h2>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="post">
        <p>
            <label>
                Benutzername<br>
                <input type="text" name="username" required>
            </label>
        </p>

        <p>
            <label>
                Passwort<br>
                <input type="password" name="password" required>
            </label>
        </p>

        <button type="submit">Anmelden</button>
    </form>

</body>

</html>
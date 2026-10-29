<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - BizPermit Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/includes/auth_nav.php'; ?>
<main class="main-container">
    <div class="login-box">
        <div class="login-icon">🔑</div>
        <h2>Forgot Password?</h2>
        <p class="login-description">
            For security, passwords are not sent by email. Contact the BizPermit Kenya
            administrator and ask for a password reset.
        </p>
        <div class="alert alert-info">
            The administrator will give you a temporary password. Log in with it, then open
            <b>Account</b> in the menu and choose your own new password.
        </div>
        <p class="register-text"><a href="index.php">&larr; Back to login</a></p>
    </div>
</main>
<footer>&copy; <?= date('Y') ?> BizPermit Kenya</footer>
</body>
</html>

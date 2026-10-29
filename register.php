<?php
require_once __DIR__ . '/config.php';

if (current_user()) {
    redirect(home_for_role(current_user()['role']));
}

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name     = post('full_name');
    $email    = strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Enter your full name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!strong_password($password)) {
        $errors[] = 'Password must be at least 8 characters and contain letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors && scalar($pdo, 'SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
        $errors[] = 'An account with that email already exists.';
    }

    if (!$errors) {
        $st = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'business')");
        $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Account created. You can now log in.');
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - BizPermit Kenya</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/includes/auth_nav.php'; ?>
<main class="main-container">
    <div class="login-box">
        <div class="login-icon">📝</div>
        <h2>Create Business Account</h2>
        <p class="login-description">Register to start tracking your licences and permits.</p>

        <?php foreach ($errors as $er): ?>
            <div class="alert alert-error"><?= e($er) ?></div>
        <?php endforeach; ?>

        <form method="post" action="register.php">
            <?= csrf_field() ?>
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($name) ?>" placeholder="e.g. Amina Wanjiru" maxlength="100" required>

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="Enter your email" maxlength="120" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="At least 8 characters, letters and numbers" required>

            <label for="confirm">Confirm Password</label>
            <input type="password" id="confirm" name="confirm" placeholder="Re-enter your password" required>

            <button type="submit" class="login-button">Create Account</button>
        </form>

        <p class="register-text">Already registered? <a href="index.php">Login</a></p>
    </div>
</main>
<footer>&copy; <?= date('Y') ?> BizPermit Kenya</footer>
</body>
</html>

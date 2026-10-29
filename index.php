<?php
require_once __DIR__ . '/config.php';

// Already logged in? Go straight to the right dashboard.
if (current_user()) {
    redirect(home_for_role(current_user()['role']));
}

$error = '';
$role  = 'business';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $role     = (($_POST['role'] ?? '') === 'admin') ? 'admin' : 'business';
    $email    = strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');

    $user = row($pdo, 'SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);

    if ($user && password_verify($password, $user['password_hash']) && $user['role'] === $role) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'   => (int) $user['user_id'],
            'name' => $user['full_name'],
            'role' => $user['role'],
        ];
        if (!empty($_POST['remember'])) {
            $exp = time() + 2592000; // 30 days
            setcookie('bp_remember', '1', ['expires' => $exp, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
            setcookie(session_name(), session_id(), ['expires' => $exp, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        } else {
            setcookie('bp_remember', '', ['expires' => time() - 3600, 'path' => '/']);
        }
        redirect(home_for_role($user['role']));
    }
    $error = 'Incorrect email or password for ' . ($role === 'admin' ? 'Admin' : 'Business') . ' login.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BizPermit Kenya - Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <nav class="navbar">

        <div class="logo">
            <span>Biz</span>Permit Kenya
        </div>

        <div class="nav-links">
            <a href="index.php">Home</a>
            <button class="nav-button active" id="businessBtn" type="button">
                Business Login
            </button>
            <button class="nav-button" id="adminBtn" type="button">
                Admin Login
            </button>
        </div>

    </nav>

    <main class="main-container">

        <div class="welcome-section">
            <h1>Manage Your Business Licensing Easily</h1>

            <p>
                Keep track of your licences, permits, applications,
                expiry dates and compliance information in one place.
            </p>

            <div class="feature-list">
                <div> Track licence applications</div>
                <div> Monitor expiry dates</div>
                <div> Report licensing issues</div>
            </div>
        </div>

        <div class="login-box">

            <div class="login-icon" id="loginIcon">👤</div>

            <h2 id="loginTitle">Business Login</h2>

            <p class="login-description" id="loginDescription">
                Login to manage your business licensing records.
            </p>

            <?php render_flash(); ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form id="loginForm" method="post" action="index.php">

                <?= csrf_field() ?>
                <input type="hidden" name="role" id="roleInput" value="<?= e($role) ?>">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required
                >


                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >


                <div class="login-options">

                    <label class="remember">
                        <input type="checkbox" name="remember" value="1">
                        Remember me
                    </label>

                    <a href="forgot_password.php">Forgot Password?</a>

                </div>


                <button type="submit" class="login-button" id="loginButton">
                    Login as Business
                </button>

            </form>


            <p class="register-text" id="registerText">
                Don't have a business account?
                <a href="register.php">Create an account</a>
            </p>

        </div>

    </main>

    <footer>&copy; <?= date('Y') ?> BizPermit Kenya</footer>

<script src="script.js"></script>
</body>
</html>

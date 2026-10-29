<?php /* Simple top bar for the logged-out pages (login / register / forgot password) */ ?>
<nav class="navbar">
    <div class="logo"><span>Biz</span>Permit Kenya</div>
    <div class="nav-links">
        <a href="<?= e(url('index.php')) ?>">Home</a>
        <a href="<?= e(url('register.php')) ?>">Create Account</a>
    </div>
</nav>

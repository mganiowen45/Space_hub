<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$errors = [];
$email = '';

if (is_post()) {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors['general'] = 'Invalid email or password.';
        } elseif ($user['status'] !== 'active') {
            $errors['general'] = 'This account is suspended. Contact the administrator.';
        } else {
            login_user($user);
            if (!empty($_POST['remember'])) {
                create_remember_token((int) $user['id']);
            }
            redirect(role_home($user['role']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Office Space Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= url('style.css') ?>">
</head>
<body>
<main class="auth-wrap">
    <aside class="auth-side">
        <div>
            <h2>Welcome back.</h2>
            <p>Pick up where you left off. Your bookings, favourites, and dashboard are waiting.</p>
            <ul>
                <li>Customer dashboard</li>
                <li>Owner revenue and listings</li>
                <li>Admin analytics</li>
            </ul>
        </div>
        <p style="opacity:.8;font-size:13px">&copy; Office Space Hub</p>
    </aside>

    <section class="auth-card">
        <h1>Login to your account</h1>
        <p class="lead">Use your registered email and password.</p>
        <?php render_flash(); ?>
        <?php if (isset($errors['general'])): ?><div class="flash flash-error"><?= e($errors['general']) ?></div><?php endif; ?>

        <form class="form" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
                <label>Email</label>
                <input type="email" name="email" required value="<?= e($email) ?>" placeholder="Enter email">
                <span class="err"><?= e($errors['email'] ?? 'Enter a valid email.') ?></span>
            </div>

            <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password">
                <span class="err"><?= e($errors['password'] ?? 'Password required.') ?></span>
            </div>

            <div class="check-row">
                <label><input type="checkbox" name="remember" value="1"> Remember me</label>
            </div>

            <button class="btn btn-primary btn-lg" type="submit">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Login
            </button>
        </form>

        <p class="auth-foot">No account yet? <a href="<?= url('register.php') ?>">Create one</a></p>
        <p class="lead" style="margin-top:12px">
            Demo: admin@officespacehub.test / Admin123, owner@officespacehub.test / Password123, customer@officespacehub.test / Password123
        </p>
    </section>
</main>
<script src="<?= url('assets/app.js') ?>"></script>
</body>
</html>


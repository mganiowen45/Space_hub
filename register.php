<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'customer'];

if (is_post()) {
    verify_csrf();
    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['phone'] = normalize_phone((string) ($_POST['phone'] ?? ''));
    $old['role'] = (string) ($_POST['role'] ?? 'customer');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 2) {
        $errors['full_name'] = 'Please enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!valid_tz_phone($old['phone'])) {
        $errors['phone'] = 'Use a valid Tanzanian mobile number, for example 0712345678.';
    }
    if (!in_array($old['role'], ['customer', 'owner'], true)) {
        $errors['role'] = 'You can register only as a customer or workspace owner.';
    }
    if (!valid_password($password)) {
        $errors['password'] = 'Use at least 8 characters with at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, email_verified_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            $old['full_name'],
            $old['email'],
            $old['phone'],
            password_hash($password, PASSWORD_DEFAULT),
            $old['role'],
        ]);
        $userId = (int) db()->lastInsertId();
        login_user(['id' => $userId]);
        flash('success', 'Account created successfully.');
        redirect(role_home($old['role']));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Office Space Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= url('style.css') ?>">
</head>
<body>
<main class="auth-wrap">
    <aside class="auth-side">
        <div>
            <h2>Join Office Space Hub.</h2>
            <p>Create a free account to book workspaces in seconds or list your own space and earn.</p>
            <ul>
                <li>Save favourites and track bookings</li>
                <li>Manage your team workspace</li>
                <li>List spaces and accept demo payments</li>
            </ul>
        </div>
        <p style="opacity:.8;font-size:13px">&copy; Office Space Hub</p>
    </aside>

    <section class="auth-card">
        <h1>Create your account</h1>
        <p class="lead">Administrators are created only through the seed database.</p>

        <form class="form" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field <?= isset($errors['full_name']) ? 'invalid' : '' ?>">
                <label>Full name</label>
                <input name="full_name" required minlength="2" value="<?= e($old['full_name']) ?>">
                <span class="err"><?= e($errors['full_name'] ?? 'Please enter your full name.') ?></span>
            </div>

            <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
                <label>Email</label>
                <input type="email" name="email" required value="<?= e($old['email']) ?>">
                <span class="err"><?= e($errors['email'] ?? 'Enter a valid email.') ?></span>
            </div>

            <div class="field <?= isset($errors['phone']) ? 'invalid' : '' ?>">
                <label>Phone number</label>
                <input type="tel" name="phone" required inputmode="numeric" maxlength="10" data-digits-only value="<?= e($old['phone']) ?>">
                <span class="err"><?= e($errors['phone'] ?? 'Enter a valid Tanzanian mobile number.') ?></span>
            </div>

            <div class="row-2">
                <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="8">
                    <span class="hint">At least 8 characters with letters and numbers.</span>
                    <span class="err"><?= e($errors['password'] ?? 'Password too weak.') ?></span>
                </div>
                <div class="field <?= isset($errors['confirm']) ? 'invalid' : '' ?>">
                    <label>Confirm password</label>
                    <input type="password" name="confirm" required>
                    <span class="err"><?= e($errors['confirm'] ?? 'Passwords must match.') ?></span>
                </div>
            </div>

            <div class="field <?= isset($errors['role']) ? 'invalid' : '' ?>">
                <label>I am a</label>
                <div class="role-pick">
                    <label class="role-opt <?= $old['role'] === 'customer' ? 'sel' : '' ?>">
                        <input type="radio" name="role" value="customer" <?= $old['role'] === 'customer' ? 'checked' : '' ?>>
                        <span>Customer</span><small>Book workspaces</small>
                    </label>
                    <label class="role-opt <?= $old['role'] === 'owner' ? 'sel' : '' ?>">
                        <input type="radio" name="role" value="owner" <?= $old['role'] === 'owner' ? 'checked' : '' ?>>
                        <span>Workspace Owner</span><small>List and earn</small>
                    </label>
                </div>
                <span class="err"><?= e($errors['role'] ?? '') ?></span>
            </div>

            <button class="btn btn-primary btn-lg" type="submit">Create account</button>
        </form>

        <p class="auth-foot">Already have an account? <a href="<?= url('login.php') ?>">Login</a></p>
    </section>
</main>
<script src="<?= url('assets/app.js') ?>"></script>
<script>
document.querySelectorAll(".role-opt").forEach((option) => {
  option.addEventListener("click", () => {
    document.querySelectorAll(".role-opt").forEach((item) => item.classList.remove("sel"));
    option.classList.add("sel");
  });
});
</script>
</body>
</html>


<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$errors = [];

if (is_post()) {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $phone = normalize_phone((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (strlen($fullName) < 2) {
        $errors[] = 'Full name is required.';
    }
    if (!valid_tz_phone($phone)) {
        $errors[] = 'Use a valid Tanzanian mobile number.';
    }
    if ($password !== '' && !valid_password($password)) {
        $errors[] = 'New password must have at least 8 characters with a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        if ($password !== '') {
            $stmt = db()->prepare('UPDATE users SET full_name = ?, phone = ?, password_hash = ? WHERE id = ?');
            $stmt->execute([$fullName, $phone, password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        } else {
            $stmt = db()->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
            $stmt->execute([$fullName, $phone, $user['id']]);
        }
        flash('success', 'Profile updated.');
        redirect('profile.php');
    }
}

$user = current_user();
page_header('Profile Settings | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('profile', $user['role']); ?></aside>
    <main class="dash-main">
        <div class="dash-head"><h1>Profile settings</h1></div>
        <?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
        <div class="card">
            <h3>Account details</h3>
            <form class="form" method="post">
                <?= csrf_field() ?>
                <div class="field"><label>Full name</label><input name="full_name" required value="<?= e($user['full_name']) ?>"></div>
                <div class="field"><label>Email</label><input value="<?= e($user['email']) ?>" disabled></div>
                <div class="field"><label>Phone</label><input name="phone" inputmode="numeric" maxlength="10" data-digits-only required value="<?= e($user['phone']) ?>"></div>
                <div class="row-2">
                    <div class="field"><label>New password</label><input type="password" name="password" minlength="8" placeholder="Leave blank to keep current"></div>
                    <div class="field"><label>Confirm new password</label><input type="password" name="confirm" minlength="8"></div>
                </div>
                <button class="btn btn-primary" type="submit">Save profile</button>
            </form>
        </div>
    </main>
</div>
<?php page_footer(); ?>


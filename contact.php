<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if (is_post()) {
    verify_csrf();
    foreach ($old as $key => $value) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $old['phone'] = normalize_phone($old['phone']);

    if (strlen($old['full_name']) < 2) {
        $errors['full_name'] = 'Name is required.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Valid email is required.';
    }
    if ($old['phone'] !== '' && !valid_tz_phone($old['phone'])) {
        $errors['phone'] = 'Use a valid Tanzanian mobile number.';
    }
    if (strlen($old['subject']) < 3) {
        $errors['subject'] = 'Subject is required.';
    }
    if (strlen($old['message']) < 10) {
        $errors['message'] = 'Please write a little more detail.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$old['full_name'], $old['email'], $old['phone'] ?: null, $old['subject'], $old['message']]);
        flash('success', 'Message sent. The admin can now view it from the dashboard.');
        redirect('contact.php#contact');
    }
}

page_header('Contact | Office Space Hub', 'contact');
?>
<section class="page-head">
    <div class="container">
        <h1>About Office Space Hub</h1>
        <p>Helping students, startups, remote workers, and visiting professionals discover and book useful workspace.</p>
    </div>
</section>

<div class="container">
    <div class="summary-grid">
        <div>
            <div class="card">
                <h3>What this project does</h3>
                <p style="color:#475569">Office Space Hub is a PHP and MySQL student project for browsing, listing, approving, booking, and simulating payments for local office spaces.</p>
            </div>
            <div class="card" style="margin-top:16px">
                <h3>Frequently asked questions</h3>
                <p><strong>How do payments work?</strong><br><span style="color:#475569">Payments are simulated for demonstration. No real funds are transferred.</span></p>
                <p><strong>Can I list my own workspace?</strong><br><span style="color:#475569">Yes. Register as a Workspace Owner, create a listing, and wait for admin approval.</span></p>
            </div>
        </div>

        <aside id="contact">
            <div class="card">
                <h3>Send a message</h3>
                <form class="form" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="field <?= isset($errors['full_name']) ? 'invalid' : '' ?>"><label>Name</label><input name="full_name" value="<?= e($old['full_name']) ?>" required><span class="err"><?= e($errors['full_name'] ?? '') ?></span></div>
                    <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>"><label>Email</label><input type="email" name="email" value="<?= e($old['email']) ?>" required><span class="err"><?= e($errors['email'] ?? '') ?></span></div>
                    <div class="field <?= isset($errors['phone']) ? 'invalid' : '' ?>"><label>Phone</label><input name="phone" inputmode="numeric" maxlength="10" data-digits-only value="<?= e($old['phone']) ?>"><span class="err"><?= e($errors['phone'] ?? '') ?></span></div>
                    <div class="field <?= isset($errors['subject']) ? 'invalid' : '' ?>"><label>Subject</label><input name="subject" value="<?= e($old['subject']) ?>" required><span class="err"><?= e($errors['subject'] ?? '') ?></span></div>
                    <div class="field <?= isset($errors['message']) ? 'invalid' : '' ?>"><label>Message</label><textarea name="message" rows="5" required><?= e($old['message']) ?></textarea><span class="err"><?= e($errors['message'] ?? '') ?></span></div>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Send message</button>
                </form>
            </div>
        </aside>
    </div>
</div>
<?php page_footer(); ?>


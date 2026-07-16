<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'all') {
        $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([$user['id']]);
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id = ?');
        $stmt->execute([$user['id'], $id]);
    }
    redirect('notification.php');
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

page_header('Notifications | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('notifications', $user['role']); ?></aside>
    <main class="dash-main">
        <div class="dash-head">
            <h1>Notifications</h1>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="all"><button class="btn btn-primary" type="submit">Mark all read</button></form>
        </div>
        <div class="card">
            <?php if (!$notifications): ?><div class="empty"><h3>No notifications</h3><p>You are all caught up.</p></div><?php endif; ?>
            <?php foreach ($notifications as $note): ?>
                <div style="display:flex;justify-content:space-between;gap:12px;padding:14px 0;border-bottom:1px solid #e6e8ee">
                    <div>
                        <strong><?= e($note['title']) ?></strong>
                        <p style="color:#475569;margin:4px 0"><?= e($note['message']) ?></p>
                        <small><?= e($note['created_at']) ?> <?= $note['is_read'] ? '' : '- unread' ?></small>
                    </div>
                    <?php if (!$note['is_read']): ?>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $note['id'] ?>"><button class="btn btn-ghost" type="submit">Mark read</button></form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<?php page_footer(); ?>


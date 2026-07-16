<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$admin = require_role('admin');

if (is_post()) {
    verify_csrf();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($userId === (int) $admin['id']) {
        flash('error', 'You cannot suspend your own administrator account.');
        redirect('manage-users.php');
    }
    $status = $action === 'suspend' ? 'suspended' : ($action === 'activate' ? 'active' : '');
    if ($status) {
        $stmt = db()->prepare('UPDATE users SET status = ? WHERE id = ? AND role <> "admin"');
        $stmt->execute([$status, $userId]);
        $stmt = db()->prepare('INSERT INTO audit_logs (admin_id, action, entity_type, entity_id, description) VALUES (?, ?, "user", ?, ?)');
        $stmt->execute([$admin['id'], $action, $userId, 'User status changed to ' . $status]);
        flash('success', 'User status updated.');
    }
    redirect('manage-users.php');
}

$role = (string) ($_GET['role'] ?? '');
$status = (string) ($_GET['status'] ?? '');
$where = ['1=1'];
$params = [];
if (in_array($role, ['customer', 'owner', 'admin'], true)) {
    $where[] = 'role = ?';
    $params[] = $role;
}
if (in_array($status, ['active', 'suspended'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}
$stmt = db()->prepare('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC');
$stmt->execute($params);
$users = $stmt->fetchAll();

page_header('Manage Users | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('users', 'admin'); ?></aside>
    <main class="dash-main">
        <div class="dash-head"><h1>Manage users</h1></div>
        <form class="toolbar" method="get">
            <select name="role"><option value="">All roles</option><option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option><option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>Owner</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option></select>
            <select name="status"><option value="">All statuses</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option></select>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $item): ?>
                    <tr>
                        <td><?= e($item['full_name']) ?></td>
                        <td><?= e($item['email']) ?></td>
                        <td><?= e($item['phone']) ?></td>
                        <td><span class="status <?= e($item['role'] === 'owner' ? 'pending' : 'active') ?>"><?= e($item['role']) ?></span></td>
                        <td><span class="status <?= e($item['status']) ?>"><?= e($item['status']) ?></span></td>
                        <td><?= e($item['created_at']) ?></td>
                        <td>
                            <?php if ($item['role'] !== 'admin'): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $item['status'] === 'active' ? 'suspend' : 'activate' ?>">
                                    <button class="btn btn-ghost" data-confirm="Change this user's status?" type="submit"><?= $item['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button>
                                </form>
                            <?php else: ?>
                                Administrator
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php page_footer(); ?>


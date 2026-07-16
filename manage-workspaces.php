<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
if (!in_array($user['role'], ['owner', 'admin'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

$amenities = db()->query('SELECT * FROM amenities WHERE status = "active" ORDER BY name')->fetchAll();
$owners = $user['role'] === 'admin' ? db()->query('SELECT id, full_name FROM users WHERE role = "owner" AND status = "active" ORDER BY full_name')->fetchAll() : [];

function validate_workspace_form(array $data): array
{
    $errors = [];
    if (strlen(trim((string) $data['name'])) < 3) {
        $errors[] = 'Workspace name is required.';
    }
    if (strlen(trim((string) $data['description'])) < 20) {
        $errors[] = 'Description should be at least 20 characters.';
    }
    if ((int) $data['capacity'] < 1) {
        $errors[] = 'Capacity must be at least 1.';
    }
    if ((float) $data['length_m'] <= 0 || (float) $data['width_m'] <= 0) {
        $errors[] = 'Length and width must be positive numbers.';
    }
    foreach (['price_per_hour', 'price_per_day', 'price_per_month'] as $priceField) {
        if ((float) $data[$priceField] <= 0) {
            $errors[] = 'All prices must be positive.';
            break;
        }
    }
    return $errors;
}

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $workspaceId = (int) ($_POST['workspace_id'] ?? 0);

    if (in_array($action, ['approve', 'reject', 'suspend', 'reactivate'], true)) {
        require_role('admin');
        $newStatus = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'reactivate' => 'approved',
        };
        $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
        $stmt = db()->prepare('UPDATE workspaces SET status = ?, rejection_reason = ? WHERE id = ?');
        $stmt->execute([$newStatus, $action === 'reject' ? $reason : null, $workspaceId]);
        $stmt = db()->prepare('SELECT owner_id, name FROM workspaces WHERE id = ?');
        $stmt->execute([$workspaceId]);
        $workspace = $stmt->fetch();
        if ($workspace) {
            notify_user((int) $workspace['owner_id'], 'Workspace ' . $newStatus, $workspace['name'] . ' is now ' . $newStatus . '.', 'workspace', $workspaceId);
        }
        $stmt = db()->prepare('INSERT INTO audit_logs (admin_id, action, entity_type, entity_id, description) VALUES (?, ?, "workspace", ?, ?)');
        $stmt->execute([$user['id'], $action, $workspaceId, 'Workspace status changed to ' . $newStatus]);
        flash('success', 'Workspace status updated.');
        redirect('manage-workspaces.php');
    }

    if ($action === 'delete') {
        if (!user_can_manage_workspace($user, $workspaceId)) {
            http_response_code(403);
            exit('Access denied.');
        }
        $stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE workspace_id = ? AND status IN ("pending","confirmed")');
        $stmt->execute([$workspaceId]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', 'Workspaces with active bookings cannot be deleted.');
        } else {
            $stmt = db()->prepare('DELETE FROM workspaces WHERE id = ?');
            $stmt->execute([$workspaceId]);
            flash('success', 'Workspace deleted.');
        }
        redirect('manage-workspaces.php');
    }

    if ($action === 'block_date') {
        if (!user_can_manage_workspace($user, $workspaceId)) {
            http_response_code(403);
            exit('Access denied.');
        }
        $date = (string) ($_POST['available_date'] ?? '');
        $reason = trim((string) ($_POST['reason'] ?? 'Unavailable'));
        if ($date >= date('Y-m-d')) {
            $stmt = db()->prepare('INSERT INTO workspace_availability (workspace_id, available_date, is_available, reason) VALUES (?, ?, 0, ?)');
            $stmt->execute([$workspaceId, $date, $reason]);
            flash('success', 'Unavailable date added.');
        }
        redirect('manage-workspaces.php?edit=' . $workspaceId);
    }

    if ($action === 'save') {
        $data = [
            'owner_id' => $user['role'] === 'admin' ? (int) ($_POST['owner_id'] ?? 0) : (int) $user['id'],
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'workspace_type' => trim((string) ($_POST['workspace_type'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'region' => trim((string) ($_POST['region'] ?? '')),
            'district' => trim((string) ($_POST['district'] ?? '')),
            'capacity' => (int) ($_POST['capacity'] ?? 0),
            'length_m' => (float) ($_POST['length_m'] ?? 0),
            'width_m' => (float) ($_POST['width_m'] ?? 0),
            'price_per_hour' => (float) ($_POST['price_per_hour'] ?? 0),
            'price_per_day' => (float) ($_POST['price_per_day'] ?? 0),
            'price_per_month' => (float) ($_POST['price_per_month'] ?? 0),
        ];
        $errors = validate_workspace_form($data);
        if ($user['role'] === 'admin' && $data['owner_id'] < 1) {
            $errors[] = 'Choose a workspace owner.';
        }
        if ($data['workspace_type'] === '' || $data['address'] === '' || $data['region'] === '' || $data['district'] === '') {
            $errors[] = 'Type, address, region, and district are required.';
        }
        if ($workspaceId && !user_can_manage_workspace($user, $workspaceId)) {
            http_response_code(403);
            exit('Access denied.');
        }

        if ($errors) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('manage-workspaces.php' . ($workspaceId ? '?edit=' . $workspaceId : ''));
        }

        $area = round($data['length_m'] * $data['width_m'], 2);
        $status = $_POST['save_mode'] === 'draft' && $user['role'] === 'owner' ? 'draft' : 'pending';
        if ($user['role'] === 'admin') {
            $status = (string) ($_POST['status'] ?? 'approved');
            if (!in_array($status, ['draft', 'pending', 'approved', 'rejected', 'suspended'], true)) {
                $status = 'approved';
            }
        }

        if ($workspaceId) {
            $stmt = db()->prepare('UPDATE workspaces SET owner_id=?, name=?, description=?, workspace_type=?, address=?, region=?, district=?, capacity=?, length_m=?, width_m=?, area_sqm=?, price_per_hour=?, price_per_day=?, price_per_month=?, status=?, rejection_reason=NULL WHERE id=?');
            $stmt->execute([$data['owner_id'], $data['name'], $data['description'], $data['workspace_type'], $data['address'], $data['region'], $data['district'], $data['capacity'], $data['length_m'], $data['width_m'], $area, $data['price_per_hour'], $data['price_per_day'], $data['price_per_month'], $status, $workspaceId]);
        } else {
            $slug = slugify($data['name']) . '-' . bin2hex(random_bytes(3));
            $stmt = db()->prepare('INSERT INTO workspaces (owner_id, name, slug, description, workspace_type, address, region, district, capacity, length_m, width_m, area_sqm, price_per_hour, price_per_day, price_per_month, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$data['owner_id'], $data['name'], $slug, $data['description'], $data['workspace_type'], $data['address'], $data['region'], $data['district'], $data['capacity'], $data['length_m'], $data['width_m'], $area, $data['price_per_hour'], $data['price_per_day'], $data['price_per_month'], $status]);
            $workspaceId = (int) db()->lastInsertId();
        }

        $selectedAmenities = array_map('intval', $_POST['amenities'] ?? []);
        $stmt = db()->prepare('DELETE FROM workspace_amenities WHERE workspace_id = ?');
        $stmt->execute([$workspaceId]);
        $stmt = db()->prepare('INSERT IGNORE INTO workspace_amenities (workspace_id, amenity_id) VALUES (?, ?)');
        foreach ($selectedAmenities as $amenityId) {
            $stmt->execute([$workspaceId, $amenityId]);
        }
        upload_workspace_images($workspaceId);
        notify_user($data['owner_id'], 'Workspace saved', $data['name'] . ' has been saved with status ' . $status . '.', 'workspace', $workspaceId);
        flash('success', 'Workspace saved.');
        redirect('manage-workspaces.php');
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
$selectedAmenities = [];
if ($editId) {
    if (!user_can_manage_workspace($user, $editId)) {
        http_response_code(403);
        exit('Access denied.');
    }
    $stmt = db()->prepare('SELECT * FROM workspaces WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    $stmt = db()->prepare('SELECT amenity_id FROM workspace_amenities WHERE workspace_id = ?');
    $stmt->execute([$editId]);
    $selectedAmenities = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$where = $user['role'] === 'owner' ? 'WHERE w.owner_id = ?' : '';
$params = $user['role'] === 'owner' ? [$user['id']] : [];
$stmt = db()->prepare("SELECT w.*, u.full_name AS owner_name, (SELECT image_path FROM workspace_images wi WHERE wi.workspace_id = w.id ORDER BY wi.is_primary DESC, wi.id ASC LIMIT 1) AS primary_image FROM workspaces w JOIN users u ON u.id = w.owner_id {$where} ORDER BY w.created_at DESC");
$stmt->execute($params);
$workspaces = $stmt->fetchAll();

page_header('Manage Workspaces | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar($user['role'] === 'admin' ? 'workspaces' : 'listings', $user['role']); ?></aside>
    <main class="dash-main">
        <div class="dash-head"><h1>Manage workspaces</h1></div>

        <div class="card" style="margin-bottom:18px">
            <h3><?= $editing ? 'Edit workspace' : 'Add workspace' ?></h3>
            <form class="form" method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="workspace_id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <?php if ($user['role'] === 'admin'): ?>
                    <div class="field"><label>Owner</label><select name="owner_id" required><?php foreach ($owners as $owner): ?><option value="<?= (int) $owner['id'] ?>" <?= (int) ($editing['owner_id'] ?? 0) === (int) $owner['id'] ? 'selected' : '' ?>><?= e($owner['full_name']) ?></option><?php endforeach; ?></select></div>
                <?php endif; ?>
                <div class="row-2">
                    <div class="field"><label>Name</label><input name="name" required value="<?= e($editing['name'] ?? '') ?>"></div>
                    <div class="field"><label>Type</label><select name="workspace_type" required><?php foreach (['Co-working space','Private office','Meeting room','Conference hall'] as $type): ?><option <?= ($editing['workspace_type'] ?? '') === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="field"><label>Description</label><textarea name="description" rows="3" required><?= e($editing['description'] ?? '') ?></textarea></div>
                <div class="row-2">
                    <div class="field"><label>Address</label><input name="address" required value="<?= e($editing['address'] ?? '') ?>"></div>
                    <div class="field"><label>District</label><input name="district" required value="<?= e($editing['district'] ?? '') ?>"></div>
                </div>
                <div class="row-2">
                    <div class="field"><label>Region</label><input name="region" required value="<?= e($editing['region'] ?? 'Dar es Salaam') ?>"></div>
                    <div class="field"><label>Capacity</label><input type="number" name="capacity" min="1" required value="<?= e((string) ($editing['capacity'] ?? 1)) ?>"></div>
                </div>
                <div class="row-2">
                    <div class="field"><label>Room length (m)</label><input type="number" name="length_m" min="0.01" step="0.01" required value="<?= e((string) ($editing['length_m'] ?? '')) ?>"></div>
                    <div class="field"><label>Room width (m)</label><input type="number" name="width_m" min="0.01" step="0.01" required value="<?= e((string) ($editing['width_m'] ?? '')) ?>"></div>
                </div>
                <div class="row-2">
                    <div class="field"><label>Hourly price</label><input type="number" name="price_per_hour" min="1" step="100" required value="<?= e((string) ($editing['price_per_hour'] ?? '')) ?>"></div>
                    <div class="field"><label>Daily price</label><input type="number" name="price_per_day" min="1" step="100" required value="<?= e((string) ($editing['price_per_day'] ?? '')) ?>"></div>
                </div>
                <div class="row-2">
                    <div class="field"><label>Monthly price</label><input type="number" name="price_per_month" min="1" step="100" required value="<?= e((string) ($editing['price_per_month'] ?? '')) ?>"></div>
                    <?php if ($user['role'] === 'admin'): ?><div class="field"><label>Status</label><select name="status"><?php foreach (['draft','pending','approved','rejected','suspended'] as $status): ?><option <?= ($editing['status'] ?? 'approved') === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                </div>
                <div class="field">
                    <label>Amenities</label>
                    <div class="chips">
                        <?php foreach ($amenities as $amenity): ?>
                            <label class="chip"><input type="checkbox" name="amenities[]" value="<?= (int) $amenity['id'] ?>" <?= in_array((int) $amenity['id'], $selectedAmenities, true) ? 'checked' : '' ?>> <?= e($amenity['name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="field"><label>Workspace images</label><input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif"></div>
                <div style="display:flex;gap:8px">
                    <?php if ($user['role'] === 'owner'): ?><button class="btn btn-ghost" name="save_mode" value="draft" type="submit">Save draft</button><?php endif; ?>
                    <button class="btn btn-primary" name="save_mode" value="submit" type="submit">Save and submit</button>
                    <?php if ($editing): ?><a href="<?= url('manage-workspaces.php') ?>" class="btn btn-ghost">Cancel edit</a><?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($editing): ?>
            <div class="card" style="margin-bottom:18px">
                <h3>Block unavailable date</h3>
                <form class="form" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="block_date">
                    <input type="hidden" name="workspace_id" value="<?= (int) $editing['id'] ?>">
                    <div class="row-2"><div class="field"><label>Date</label><input type="date" name="available_date" min="<?= date('Y-m-d') ?>" required></div><div class="field"><label>Reason</label><input name="reason" value="Unavailable"></div></div>
                    <button class="btn btn-primary" type="submit">Block date</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Image</th><th>Name</th><th>Owner</th><th>Location</th><th>Dimensions</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($workspaces as $workspace): ?>
                    <tr>
                        <td><div style="width:54px;height:40px;background-image:url('<?= e(url(workspace_image($workspace))) ?>');background-size:cover;border-radius:6px"></div></td>
                        <td><?= e($workspace['name']) ?></td>
                        <td><?= e($workspace['owner_name']) ?></td>
                        <td><?= e($workspace['district']) ?></td>
                        <td><?= e($workspace['length_m']) ?> m x <?= e($workspace['width_m']) ?> m<br><small><?= e($workspace['area_sqm']) ?> m&sup2;</small></td>
                        <td><?= money($workspace['price_per_day']) ?>/day</td>
                        <td><span class="status <?= e($workspace['status']) ?>"><?= e($workspace['status']) ?></span></td>
                        <td>
                            <a class="btn btn-ghost" href="<?= url('manage-workspaces.php?edit=' . $workspace['id']) ?>">Edit</a>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="workspace_id" value="<?= (int) $workspace['id'] ?>">
                                <button class="btn btn-ghost" data-confirm="Delete this workspace?" type="submit">Delete</button>
                            </form>
                            <?php if ($user['role'] === 'admin'): ?>
                                <form method="post" style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="workspace_id" value="<?= (int) $workspace['id'] ?>">
                                    <button name="action" value="approve" class="btn btn-primary" type="submit">Approve</button>
                                    <button name="action" value="suspend" class="btn btn-ghost" type="submit">Suspend</button>
                                    <button name="action" value="reactivate" class="btn btn-ghost" type="submit">Reactivate</button>
                                    <input name="rejection_reason" placeholder="Rejection reason" style="max-width:170px">
                                    <button name="action" value="reject" class="btn btn-ghost" type="submit">Reject</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<script>
document.querySelectorAll('input[name="length_m"], input[name="width_m"]').forEach((input) => {
  input.addEventListener("input", () => {
    if (Number(input.value) <= 0) input.setCustomValidity("Use a positive dimension.");
    else input.setCustomValidity("");
  });
});
</script>
<?php page_footer(); ?>


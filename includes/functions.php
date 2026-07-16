<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return APP_BASE . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Invalid form token. Please go back and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flash(): void
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    foreach ($items as $item) {
        $type = $item['type'] === 'error' ? 'error' : 'success';
        echo '<div class="flash flash-' . e($type) . '">' . e($item['message']) . '</div>';
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $user = null;
    if ($user !== null) {
        return $user;
    }

    $stmt = db()->prepare('SELECT id, full_name, email, phone, role, status, profile_image FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;

    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }

    if ($user['status'] !== 'active') {
        logout_user();
        flash('error', 'This account is suspended.');
        redirect('login.php');
    }

    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }

    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    if (!empty($_COOKIE['osh_remember'])) {
        [$selector] = explode(':', (string) $_COOKIE['osh_remember']) + [''];
        if ($selector !== '') {
            $stmt = db()->prepare('DELETE FROM remember_tokens WHERE selector = ?');
            $stmt->execute([$selector]);
        }
        setcookie('osh_remember', '', time() - 3600, APP_BASE . '/', '', false, true);
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

function create_remember_token(int $userId): void
{
    $selector = bin2hex(random_bytes(8));
    $validator = bin2hex(random_bytes(32));
    $hash = hash('sha256', $validator);
    $expires = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);

    $stmt = db()->prepare('INSERT INTO remember_tokens (user_id, selector, hashed_validator, expires_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $selector, $hash, $expires]);
    setcookie('osh_remember', $selector . ':' . $validator, time() + 60 * 60 * 24 * 30, APP_BASE . '/', '', false, true);
}

function remember_me_login(): void
{
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['osh_remember'])) {
        return;
    }

    $parts = explode(':', (string) $_COOKIE['osh_remember'], 2);
    if (count($parts) !== 2) {
        return;
    }

    [$selector, $validator] = $parts;
    $stmt = db()->prepare('SELECT rt.*, u.status FROM remember_tokens rt JOIN users u ON u.id = rt.user_id WHERE rt.selector = ? AND rt.expires_at > NOW() LIMIT 1');
    $stmt->execute([$selector]);
    $token = $stmt->fetch();

    if ($token && hash_equals($token['hashed_validator'], hash('sha256', $validator)) && $token['status'] === 'active') {
        $_SESSION['user_id'] = (int) $token['user_id'];
    }
}

function role_home(string $role): string
{
    return match ($role) {
        'admin' => 'admin.php',
        'owner' => 'owner.php',
        default => 'dashboard.php',
    };
}

function valid_tz_phone(string $phone): bool
{
    $phone = preg_replace('/\s+/', '', $phone);
    if (str_starts_with($phone, '+255')) {
        $phone = '0' . substr($phone, 4);
    }

    return (bool) preg_match('/^0(61|62|65|67|68|69|71|73|74|75|76|77|78|79)\d{7}$/', $phone);
}

function normalize_phone(string $phone): string
{
    $phone = preg_replace('/[^\d+]/', '', $phone);
    if (str_starts_with($phone, '+255')) {
        return '0' . substr($phone, 4);
    }

    return $phone;
}

function valid_password(string $password): bool
{
    return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
}

function money(float|int|string $amount): string
{
    return 'Tsh ' . number_format((float) $amount, 0);
}

function slugify(string $value): string
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $value), '-'));
    return $slug !== '' ? $slug : 'workspace';
}

function workspace_image(?array $workspace): string
{
    if (!$workspace) {
        return 'images/ws.avif';
    }

    return $workspace['primary_image'] ?: 'images/ws.avif';
}

function get_workspace(int|string $idOrSlug, bool $publicOnly = true): ?array
{
    $sql = 'SELECT w.*, u.full_name AS owner_name,
            (SELECT image_path FROM workspace_images wi WHERE wi.workspace_id = w.id ORDER BY wi.is_primary DESC, wi.id ASC LIMIT 1) AS primary_image,
            COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.workspace_id = w.id AND r.status = "visible"), 0) AS avg_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.workspace_id = w.id AND r.status = "visible") AS review_count
            FROM workspaces w JOIN users u ON u.id = w.owner_id WHERE ';
    $params = [];

    if (is_numeric($idOrSlug)) {
        $sql .= 'w.id = ?';
        $params[] = (int) $idOrSlug;
    } else {
        $sql .= 'w.slug = ?';
        $params[] = $idOrSlug;
    }

    if ($publicOnly) {
        $sql .= ' AND w.status = "approved"';
    }

    $stmt = db()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    $workspace = $stmt->fetch();

    return $workspace ?: null;
}

function get_workspace_amenities(int $workspaceId): array
{
    $stmt = db()->prepare('SELECT a.* FROM amenities a JOIN workspace_amenities wa ON wa.amenity_id = a.id WHERE wa.workspace_id = ? ORDER BY a.name');
    $stmt->execute([$workspaceId]);
    return $stmt->fetchAll();
}

function user_can_manage_workspace(array $user, int $workspaceId): bool
{
    if ($user['role'] === 'admin') {
        return true;
    }

    $stmt = db()->prepare('SELECT owner_id FROM workspaces WHERE id = ?');
    $stmt->execute([$workspaceId]);
    $ownerId = $stmt->fetchColumn();

    return $ownerId && (int) $ownerId === (int) $user['id'];
}

function has_favourite(int $userId, int $workspaceId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM favourites WHERE user_id = ? AND workspace_id = ?');
    $stmt->execute([$userId, $workspaceId]);
    return (bool) $stmt->fetchColumn();
}

function booking_reference(): string
{
    return 'BK-' . strtoupper(bin2hex(random_bytes(4)));
}

function payment_reference(): string
{
    return 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
}

function calculate_booking_amount(array $workspace, string $type, string $start, string $end): array
{
    $from = new DateTimeImmutable($start);
    $to = new DateTimeImmutable($end);

    if ($to <= $from) {
        throw new InvalidArgumentException('End date/time must be after the start.');
    }

    $seconds = $to->getTimestamp() - $from->getTimestamp();
    $hours = max(1, (int) ceil($seconds / 3600));
    $days = max(1, (int) ceil($seconds / 86400));

    if ($type === 'hourly') {
        $quantity = $hours;
        $unitPrice = (float) $workspace['price_per_hour'];
    } elseif ($type === 'monthly') {
        $quantity = max(1, (int) ceil($days / 30));
        $unitPrice = (float) $workspace['price_per_month'];
    } else {
        $quantity = $days;
        $unitPrice = (float) $workspace['price_per_day'];
    }

    $base = $quantity * $unitPrice;
    $fee = round($base * 0.08, 2);

    return [
        'quantity' => $quantity,
        'unit_price' => $unitPrice,
        'base_amount' => $base,
        'service_fee' => $fee,
        'total_amount' => $base + $fee,
    ];
}

function workspace_is_available(int $workspaceId, string $start, string $end, ?int $ignoreBookingId = null): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM workspace_availability WHERE workspace_id = ? AND is_available = 0 AND available_date BETWEEN DATE(?) AND DATE(?)');
    $stmt->execute([$workspaceId, $start, $end]);
    if ((int) $stmt->fetchColumn() > 0) {
        return false;
    }

    $sql = 'SELECT COUNT(*) FROM bookings WHERE workspace_id = ? AND status IN ("pending","confirmed") AND start_datetime < ? AND end_datetime > ?';
    $params = [$workspaceId, $end, $start];
    if ($ignoreBookingId) {
        $sql .= ' AND id <> ?';
        $params[] = $ignoreBookingId;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() === 0;
}

function notify_user(int $userId, string $title, string $message, string $type = 'system', ?int $relatedId = null): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, title, message, type, related_id) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type, $relatedId]);
}

function luhn_valid(string $number): bool
{
    $sum = 0;
    $alt = false;

    for ($i = strlen($number) - 1; $i >= 0; $i--) {
        $n = (int) $number[$i];
        if ($alt) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $sum += $n;
        $alt = !$alt;
    }

    return $sum % 10 === 0;
}

function mask_account(string $method, string $value): string
{
    $clean = preg_replace('/\D/', '', $value);
    if ($method === 'card') {
        return '**** **** **** ' . substr($clean, -4);
    }
    if ($method === 'mobile_money') {
        return substr($clean, 0, 3) . '****' . substr($clean, -3);
    }

    return $value;
}

function upload_workspace_images(int $workspaceId, string $input = 'images'): void
{
    if (empty($_FILES[$input]) || empty($_FILES[$input]['name'][0])) {
        return;
    }

    if (!is_dir(WORKSPACE_UPLOAD_DIR)) {
        mkdir(WORKSPACE_UPLOAD_DIR, 0775, true);
    }

    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'avif' => 'image/avif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $files = $_FILES[$input];

    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($files['error'][$i] !== UPLOAD_ERR_OK || $files['size'][$i] > 3 * 1024 * 1024) {
            flash('error', 'One image was rejected. Use JPG, PNG, WEBP, or AVIF under 3 MB.');
            continue;
        }

        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        $mime = $finfo->file($files['tmp_name'][$i]);
        if (!isset($allowed[$ext]) || $allowed[$ext] !== $mime) {
            flash('error', 'One image was rejected because the file type is not allowed.');
            continue;
        }

        $filename = 'workspace-' . $workspaceId . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
        $target = WORKSPACE_UPLOAD_DIR . '/' . $filename;
        if (move_uploaded_file($files['tmp_name'][$i], $target)) {
            $relative = 'uploads/workspaces/' . $filename;
            $stmt = db()->prepare('INSERT INTO workspace_images (workspace_id, image_path, is_primary) VALUES (?, ?, NOT EXISTS (SELECT 1 FROM workspace_images wi WHERE wi.workspace_id = ?))');
            $stmt->execute([$workspaceId, $relative, $workspaceId]);
        }
    }
}


<?php
/**
 * config.php — Core configuration & helpers
 * NOTE: Do NOT call session_start() here.
 *       Sessions are managed by auth_guard.php (admin) or contact.php.
 */

declare(strict_types=1);

// ── Environment ──────────────────────────────────────────────
// DB_DRIVER: 'mysql' (default/XAMPP/InfinityFree) or 'pgsql' (Supabase)
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');
define('DB_HOST',   getenv('DB_HOST')   ?: 'localhost');
define('DB_PORT',   getenv('DB_PORT')   ?: (DB_DRIVER === 'pgsql' ? '5432' : '3306'));
define('DB_USER',   getenv('DB_USER')   ?: 'root');
define('DB_PASS',   getenv('DB_PASS')   ?: '');
define('DB_NAME',   getenv('DB_NAME')   ?: 'portfolio_db');

// Admin credentials — from environment variables
define('ADMIN_USER', getenv('ADMIN_USER') ?: 'admin');
define('ADMIN_PASS_HASH', getenv('ADMIN_PASS_HASH') ?: '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

// File upload
define('UPLOAD_DIR', __DIR__ . '/assets/images/');
define('UPLOAD_URL', 'assets/images/');
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_EXTS',  ['jpg', 'jpeg', 'png', 'webp']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('MAX_IMAGE_DIM',  8000);

// ── Database (Singleton) ─────────────────────────────────────
function getTableColumns(string $table): array
{
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];

    $db = getDB();
    if (DB_DRIVER === 'pgsql') {
        $st = $db->prepare(
            "SELECT column_name FROM information_schema.columns
             WHERE table_schema='public' AND table_name=?"
        );
        $st->execute([$table]);
        $cols = $st->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $st = $db->query("SHOW COLUMNS FROM `{$table}`");
        $cols = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    $cache[$table] = $cols;
    return $cols;
}

function qi(string $id): string
{
    // Quote identifier: backticks for MySQL, double-quotes for PostgreSQL
    return DB_DRIVER === 'pgsql' ? '"' . $id . '"' : '`' . $id . '`';
}

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (DB_DRIVER === 'pgsql') {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
                DB_HOST, DB_PORT, DB_NAME
            );
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        }
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            error_log('DB Connection failed: ' . $e->getMessage());
            die('Database connection failed. Please try again later.');
        }
    }
    return $pdo;
}

// ── Sanitization ─────────────────────────────────────────────
function sanitize(string $v): string
{
    return htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize_url(string $v): string
{
    $v = trim($v);
    if ($v === '') return '';
    $filtered = filter_var($v, FILTER_VALIDATE_URL);
    if ($filtered === false) return '';
    $scheme = strtolower((string) parse_url($filtered, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) return '';
    return $filtered;
}

// ── CSRF ─────────────────────────────────────────────────────
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $token = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    if (!hash_equals($stored, $token)) {
        http_response_code(403);
        die('CSRF token mismatch.');
    }
}

// ── Image Upload ─────────────────────────────────────────────
function handleImageUpload(array $file): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload error code: ' . $file['error']);
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File too large. Max 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_TYPES, true)) {
        throw new RuntimeException('Invalid file type. Only JPG, PNG, WebP allowed.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTS, true)) {
        throw new RuntimeException('Invalid file extension.');
    }

    $info = getimagesize($file['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('File is not a valid image.');
    }
    if ($info[0] > MAX_IMAGE_DIM || $info[1] > MAX_IMAGE_DIM) {
        throw new RuntimeException('Image dimensions too large. Max 8000x8000.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = UPLOAD_DIR . $name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    // Compress & resize (max 1920px, quality 82)
    if (function_exists('imagecreatefromjpeg')) {
        compressImage($dest, $dest, 82);
    }

    return UPLOAD_URL . $name;
}

// ── Projects ─────────────────────────────────────────────────
function getProjects(): array
{
    $st = getDB()->query('SELECT * FROM projects ORDER BY sort_order ASC, id ASC');
    return $st->fetchAll();
}

function getProjectById(int $id): array|false
{
    $st = getDB()->prepare('SELECT * FROM projects WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch();
}

function getProjectImages(int $id): array
{
    $st = getDB()->prepare('SELECT * FROM project_images WHERE project_id = ? ORDER BY sort_order ASC');
    $st->execute([$id]);
    return $st->fetchAll();
}

function getProjectsCount(): int
{
    return (int) getDB()->query('SELECT COUNT(*) FROM projects')->fetchColumn();
}

function createProject(array $d): int
{
    $db = getDB();
    $max = (int) $db->query('SELECT COALESCE(MAX(sort_order),0) FROM projects')->fetchColumn();
    // Always assign max+1 to prevent duplicate sort_order values
    $order = $max + 1;

    $st = $db->prepare(
        'INSERT INTO projects
           (title, title_ar, description, description_ar, image,
            technologies, category, demo_link, github_link, sort_order, project_year)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)'
    );
    $st->execute([
        $d['title']          ?? '',
        $d['title_ar']       ?? '',
        $d['description']    ?? '',
        $d['description_ar'] ?? '',
        $d['image']          ?? '',
        $d['technologies']   ?? '',
        $d['category']       ?? '',
        $d['demo_link']      ?? '',
        $d['github_link']    ?? '',
        $order,
        $d['project_year']   ?? (int) date('Y'),
    ]);
    return (int) $db->lastInsertId();
}

function updateProject(int $id, array $d): bool
{
    $st = getDB()->prepare(
        'UPDATE projects SET
           title=?, title_ar=?, description=?, description_ar=?,
           image=?, technologies=?, category=?, demo_link=?, github_link=?,
           sort_order=?, project_year=?
         WHERE id=?'
    );
    return $st->execute([
        $d['title']          ?? '',
        $d['title_ar']       ?? '',
        $d['description']    ?? '',
        $d['description_ar'] ?? '',
        $d['image']          ?? '',
        $d['technologies']   ?? '',
        $d['category']       ?? '',
        $d['demo_link']      ?? '',
        $d['github_link']    ?? '',
        $d['sort_order']     ?? 0,
        $d['project_year']   ?? (int) date('Y'),
        $id,
    ]);
}

function deleteProject(int $id): bool
{
    $db = getDB();
    $project = getProjectById($id);
    if (!$project) return false;

    // Delete main image file
    if ($project['image']) {
        $f = __DIR__ . '/' . $project['image'];
        if (file_exists($f) && is_file($f)) {
            if (!unlink($f)) error_log("Failed to delete: {$f}");
        }
    }
    // Delete gallery image files
    $imgs = getProjectImages($id);
    foreach ($imgs as $img) {
        $f = __DIR__ . '/' . $img['image_path'];
        if (file_exists($f) && is_file($f)) {
            if (!unlink($f)) error_log("Failed to delete gallery: {$f}");
        }
    }

    // Manually delete project_images rows (MyISAM has no CASCADE)
    $db->prepare('DELETE FROM project_images WHERE project_id=?')->execute([$id]);

    $st = $db->prepare('DELETE FROM projects WHERE id=?');
    return $st->execute([$id]);
}

function reorderProjects(array $order): void
{
    $db = getDB();
    $st = $db->prepare('UPDATE projects SET sort_order=? WHERE id=?');
    foreach ($order as $pos => $id) {
        $st->execute([(int)$pos + 1, (int)$id]);
    }
}

// ── Categories ───────────────────────────────────────────────
function getCategories(): array
{
    return getDB()->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll();
}

function getCategoryById(int $id): array|false
{
    $st = getDB()->prepare('SELECT * FROM categories WHERE id=?');
    $st->execute([$id]);
    return $st->fetch();
}

function createCategory(array $d): int
{
    $db = getDB();
    $max = (int) $db->query('SELECT COALESCE(MAX(sort_order),0) FROM categories')->fetchColumn();
    // Always assign max+1 to prevent duplicate sort_order values
    $order = $max + 1;
    $st = $db->prepare('INSERT INTO categories (name, name_ar, sort_order) VALUES (?,?,?)');
    $st->execute([$d['name'] ?? '', $d['name_ar'] ?? '', $order]);
    return (int) $db->lastInsertId();
}

function updateCategory(int $id, array $d): bool
{
    $st = getDB()->prepare('UPDATE categories SET name=?, name_ar=?, sort_order=? WHERE id=?');
    return $st->execute([$d['name'] ?? '', $d['name_ar'] ?? '', $d['sort_order'] ?? 0, $id]);
}

function deleteCategory(int $id): bool
{
    $cat = getCategoryById($id);
    if (!$cat) return false;
    $name = $cat['name'];

    // Clean technologies in projects
    $projects = getDB()->query('SELECT id, technologies FROM projects')->fetchAll();
    $upd = getDB()->prepare('UPDATE projects SET technologies=? WHERE id=?');
    foreach ($projects as $p) {
        $techs = array_filter(
            array_map('trim', explode(',', $p['technologies'])),
            fn($t) => strcasecmp($t, $name) !== 0
        );
        $upd->execute([implode(', ', $techs), $p['id']]);
    }

    $st = getDB()->prepare('DELETE FROM categories WHERE id=?');
    return $st->execute([$id]);
}

// ── Settings ─────────────────────────────────────────────────
function getSettings(): array
{
    $st = getDB()->query('SELECT * FROM settings WHERE id=1');
    $row = $st->fetch() ?: [];
    $defaults = [
        'id'               => 1,
        'profile_image'    => '',
        'social_github'    => '',
        'social_linkedin'  => '',
        'social_twitter'   => '',
        'social_facebook'  => '',
        'social_instagram' => '',
        'social_dribbble'  => '',
        'phone'            => '',
        'email'            => '',
        'location'         => '',
    ];
    return array_merge($defaults, $row);
}

function updateSettings(array $d): bool
{
    $st = getDB()->prepare(
        'UPDATE settings SET
           profile_image=?, social_github=?, social_linkedin=?,
           social_twitter=?, social_facebook=?, social_instagram=?,
           social_dribbble=?, phone=?, email=?, location=?
         WHERE id=1'
    );
    return $st->execute([
        $d['profile_image']    ?? '',
        $d['social_github']    ?? '',
        $d['social_linkedin']  ?? '',
        $d['social_twitter']   ?? '',
        $d['social_facebook']  ?? '',
        $d['social_instagram'] ?? '',
        $d['social_dribbble']  ?? '',
        $d['phone']            ?? '',
        $d['email']            ?? '',
        $d['location']         ?? '',
    ]);
}

function getProfileImage(): string
{
    return getSettings()['profile_image'];
}

function deleteProfileImage(): void
{
    $img = getProfileImage();
    if ($img) {
        $f = __DIR__ . '/' . $img;
        if (file_exists($f) && is_file($f)) {
            if (!unlink($f)) error_log("Failed to delete profile image: {$f}");
        }
    }
    getDB()->exec("UPDATE settings SET profile_image='' WHERE id=1");
}

// ── Messages ─────────────────────────────────────────────────
function getMessages(): array
{
    return getDB()->query('SELECT * FROM messages ORDER BY created_at DESC')->fetchAll();
}

function getMessageById(int $id): array|false
{
    $st = getDB()->prepare('SELECT * FROM messages WHERE id=?');
    $st->execute([$id]);
    return $st->fetch();
}

function createMessage(array $d): int
{
    $st = getDB()->prepare(
        'INSERT INTO messages (name, email, phone, subject, budget, message)
         VALUES (?,?,?,?,?,?)'
    );
    $st->execute([
        $d['name']    ?? '',
        $d['email']   ?? '',
        $d['phone']   ?? '',
        $d['subject'] ?? '',
        $d['budget']  ?? '',
        $d['message'] ?? '',
    ]);
    return (int) getDB()->lastInsertId();
}

function markAsRead(int $id): void
{
    $st = getDB()->prepare('UPDATE messages SET is_read=1 WHERE id=?');
    $st->execute([$id]);
}

function getUnreadCount(): int
{
    return (int) getDB()->query('SELECT COUNT(*) FROM messages WHERE is_read=0')->fetchColumn();
}

function saveReply(int $id, string $reply): void
{
    $st = getDB()->prepare(
        'UPDATE messages SET admin_reply=?, replied_at=NOW(), is_read=1 WHERE id=?'
    );
    $st->execute([$reply, $id]);
}

function deleteMessage(int $id): bool
{
    $st = getDB()->prepare('DELETE FROM messages WHERE id=?');
    return $st->execute([$id]);
}

function getMessagesCount(): int
{
    return (int) getDB()->query('SELECT COUNT(*) FROM messages')->fetchColumn();
}

// ── Reorder Categories ────────────────────────────────────────
function reorderCategories(array $order): void
{
    $db = getDB();
    $st = $db->prepare('UPDATE categories SET sort_order=? WHERE id=?');
    foreach ($order as $pos => $id) {
        $st->execute([(int)$pos + 1, (int)$id]);
    }
}

// ── Image Compression (GD) ───────────────────────────────────
function compressImage(string $src, string $dest, int $quality = 82): bool
{
    $info = getimagesize($src);
    if (!$info) return false;

    $mime = $info['mime'];
    $img  = match($mime) {
        'image/jpeg' => imagecreatefromjpeg($src),
        'image/png'  => imagecreatefrompng($src),
        'image/webp' => imagecreatefromwebp($src),
        default      => false,
    };
    if (!$img) return false;

    // Max dimension 1920px
    $w = imagesx($img); $h = imagesy($img);
    $max = 1920;
    if ($w > $max || $h > $max) {
        $ratio  = min($max / $w, $max / $h);
        $nw     = (int)round($w * $ratio);
        $nh     = (int)round($h * $ratio);
        $resized = imagecreatetruecolor($nw, $nh);
        // Preserve transparency for PNG
        if ($mime === 'image/png') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $resized;
    }

    $result = match($mime) {
        'image/jpeg' => imagejpeg($img, $dest, $quality),
        'image/png'  => imagepng($img, $dest, (int)round((100 - $quality) / 10)),
        'image/webp' => imagewebp($img, $dest, $quality),
        default      => false,
    };
    imagedestroy($img);
    return (bool)$result;
}

// ── Change Admin Password ─────────────────────────────────────
function changeAdminPassword(string $current, string $newPass): array
{
    if (!password_verify($current, ADMIN_PASS_HASH)) {
        return ['success' => false, 'message' => 'Current password is incorrect.'];
    }
    if (mb_strlen($newPass) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters.'];
    }
    $hash = password_hash($newPass, PASSWORD_BCRYPT);
    // Store in session so it persists until server restart
    // For production: write to .env or a writable config file
    $_SESSION['admin_pass_hash_override'] = $hash;
    // Also write to a local override file if writable
    $file = __DIR__ . '/.admin_pass';
    file_put_contents($file, $hash);
    @chmod($file, 0600);
    return ['success' => true, 'message' => 'Password changed successfully.'];
}

function getAdminPassHash(): string
{
    $file = __DIR__ . '/.admin_pass';
    if (file_exists($file)) {
        $hash = trim(file_get_contents($file));
        if ($hash !== '') return $hash;
    }
    return ADMIN_PASS_HASH;
}

// ── Pagination helper ─────────────────────────────────────────
function paginate(string $table, int $page, int $perPage, string $where = '', string $order = 'id DESC'): array
{
    $db     = getDB();
    $offset = ($page - 1) * $perPage;
    $total  = (int) $db->query("SELECT COUNT(*) FROM `{$table}`" . ($where ? " WHERE {$where}" : ''))->fetchColumn();
    $pages  = (int) ceil($total / $perPage);
    $sql    = "SELECT * FROM `{$table}`" . ($where ? " WHERE {$where}" : '') . " ORDER BY {$order} LIMIT {$perPage} OFFSET {$offset}";
    $rows   = $db->query($sql)->fetchAll();
    return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

function getMessagesPage(int $page = 1, int $perPage = 20): array
{
    return paginate('messages', $page, $perPage, '', 'created_at DESC');
}

function searchProjects(string $q): array
{
    $q  = '%' . $q . '%';
    $st = getDB()->prepare(
        "SELECT * FROM projects WHERE title LIKE ? OR title_ar LIKE ? OR technologies LIKE ? ORDER BY sort_order ASC"
    );
    $st->execute([$q, $q, $q]);
    return $st->fetchAll();
}

// ── Project visibility toggle ─────────────────────────────────
function toggleProjectVisibility(int $id): bool
{
    $cols = getTableColumns('projects');
    if (!in_array('is_visible', $cols)) return false;
    $st = getDB()->prepare('UPDATE projects SET is_visible = 1 - is_visible WHERE id=?');
    return $st->execute([$id]);
}

// ── Project views counter ─────────────────────────────────────
function incrementProjectViews(int $id): void
{
    $cols = getTableColumns('projects');
    if (!in_array('views', $cols)) return;
    getDB()->prepare('UPDATE projects SET views = views + 1 WHERE id=?')->execute([$id]);
}

function getProjectStats(): array
{
    $db    = getDB();
    $total = (int)$db->query('SELECT COUNT(*) FROM projects')->fetchColumn();

    // Check if new columns exist (works on both MySQL and PostgreSQL)
    $cols    = getTableColumns('projects');
    $hasVis  = in_array('is_visible',     $cols);
    $hasCont = in_array('contract_date',  $cols);

    $visible = $hasVis
        ? (int)$db->query('SELECT COUNT(*) FROM projects WHERE is_visible=1')->fetchColumn()
        : $total;
    $hidden  = $total - $visible;

    if ($hasCont) {
        $expired = (int)$db->query(
            "SELECT COUNT(*) FROM projects WHERE
             CASE WHEN contract_date IS NOT NULL
                  THEN DATEDIFF(NOW(), contract_date) > 90
                  ELSE DATEDIFF(NOW(), created_at) > 90
             END"
        )->fetchColumn();
    } else {
        $expired = (int)$db->query(
            "SELECT COUNT(*) FROM projects WHERE DATEDIFF(NOW(), created_at) > 90"
        )->fetchColumn();
    }

    $active = $total - $expired;
    return compact('total','visible','hidden','expired','active');
}

// ── Export projects as CSV ────────────────────────────────────
function exportProjectsCSV(): void
{
    $projects = getDB()->query('SELECT * FROM projects ORDER BY sort_order ASC')->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="projects-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
    fputcsv($out, ['ID','Title','Client','Email','Phone','Contract Date','Status','Visible','Technologies','Year','Views','Created At']);
    foreach ($projects as $p) {
        fputcsv($out, [
            $p['id'], $p['title'], $p['client_name'] ?? '', $p['client_email'] ?? '',
            $p['client_phone'] ?? '', $p['contract_date'] ?? '', $p['status'] ?? '',
            $p['is_visible'] ?? 1, $p['technologies'], $p['project_year'],
            $p['views'] ?? 0, $p['created_at'],
        ]);
    }
    fclose($out);
}

// ── Update project fields (extended) ─────────────────────────
function updateProjectExtended(int $id, array $d): bool
{
    // Only update columns that exist
    $existingCols = getTableColumns('projects');
    $setClauses   = [];
    $params       = [];

    $mapping = [
        'client_name'    => $d['client_name']    ?? '',
        'client_email'   => $d['client_email']   ?? '',
        'client_phone'   => $d['client_phone']   ?? '',
        'contract_date'  => !empty($d['contract_date']) ? $d['contract_date'] : null,
        'status'         => $d['status']         ?? 'completed',
        'is_visible'     => isset($d['is_visible']) ? 1 : 0,
        'internal_notes' => $d['internal_notes'] ?? null,
    ];

    foreach ($mapping as $col => $val) {
        if (in_array($col, $existingCols)) {
            $setClauses[] = "`{$col}`=?";
            $params[]     = $val;
        }
    }

    if (empty($setClauses)) return true; // nothing to update
    $params[] = $id;
    $st = getDB()->prepare('UPDATE projects SET ' . implode(',', $setClauses) . ' WHERE id=?');
    return $st->execute($params);
}

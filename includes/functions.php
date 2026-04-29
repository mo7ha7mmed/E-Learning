<?php
/**
 * Shared helper functions used across the app.
 */

/** Escape a string for safe HTML output. */
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Build a URL relative to the app base. */
function url(string $path = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/** Redirect helper. */
function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

/** Currently logged-in user array, or null. */
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/** Force authentication for a page. */
function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Please log in to continue.'];
        redirect('pages/login.php');
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('Access denied. Admins only.');
    }
}

/** One-shot toast/flash message. */
function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function pop_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/** CSRF token helpers. */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool {
    return !empty($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

/* =========================================================
 * Course / Progress helpers
 * ========================================================= */

function get_courses(PDO $pdo, ?string $search = null, ?string $category = null): array {
    $sql = 'SELECT * FROM courses WHERE 1=1';
    $params = [];
    if ($search) {
        $sql .= ' AND (title LIKE :s1 OR description LIKE :s2 OR instructor LIKE :s3)';
        $params[':s1'] = '%' . $search . '%';
        $params[':s2'] = '%' . $search . '%';
        $params[':s3'] = '%' . $search . '%';
    }
    if ($category && $category !== 'All') {
        $sql .= ' AND category = :c';
        $params[':c'] = $category;
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_course(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_lessons(PDO $pdo, int $courseId): array {
    $stmt = $pdo->prepare('SELECT * FROM lessons WHERE course_id = :c ORDER BY sort_order ASC, id ASC');
    $stmt->execute([':c' => $courseId]);
    return $stmt->fetchAll();
}

function get_lesson(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM lessons WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_categories(PDO $pdo): array {
    $rows = $pdo->query('SELECT DISTINCT category FROM courses ORDER BY category ASC')->fetchAll();
    return array_column($rows, 'category');
}

/** Returns [completed_count, total_count, percent]. */
function course_progress(PDO $pdo, int $userId, int $courseId): array {
    $stmt = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM lessons WHERE course_id = :c1) AS total,
            (SELECT COUNT(*) FROM progress p
              JOIN lessons l ON l.id = p.lesson_id
              WHERE l.course_id = :c2 AND p.user_id = :u AND p.completed = 1) AS done'
    );
    $stmt->execute([':c1' => $courseId, ':c2' => $courseId, ':u' => $userId]);
    $row = $stmt->fetch();
    $total = (int)($row['total'] ?? 0);
    $done  = (int)($row['done'] ?? 0);
    $pct   = $total > 0 ? (int)round(($done / $total) * 100) : 0;
    return [$done, $total, $pct];
}

function lesson_completed(PDO $pdo, int $userId, int $lessonId): bool {
    $stmt = $pdo->prepare('SELECT completed FROM progress WHERE user_id = :u AND lesson_id = :l');
    $stmt->execute([':u' => $userId, ':l' => $lessonId]);
    $row = $stmt->fetch();
    return $row && (int)$row['completed'] === 1;
}

function is_enrolled(PDO $pdo, int $userId, int $courseId): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM enrollments WHERE user_id = :u AND course_id = :c');
    $stmt->execute([':u' => $userId, ':c' => $courseId]);
    return (bool)$stmt->fetchColumn();
}

function enroll_user(PDO $pdo, int $userId, int $courseId): void {
    $stmt = $pdo->prepare('INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (:u, :c)');
    $stmt->execute([':u' => $userId, ':c' => $courseId]);
}

function get_enrolled_courses(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare(
        'SELECT c.*, e.enrolled_at
         FROM enrollments e
         JOIN courses c ON c.id = e.course_id
         WHERE e.user_id = :u
         ORDER BY e.enrolled_at DESC'
    );
    $stmt->execute([':u' => $userId]);
    return $stmt->fetchAll();
}

function is_bookmarked(PDO $pdo, int $userId, int $courseId): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM bookmarks WHERE user_id = :u AND course_id = :c');
    $stmt->execute([':u' => $userId, ':c' => $courseId]);
    return (bool)$stmt->fetchColumn();
}

function get_bookmarked_courses(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare(
        'SELECT c.* FROM bookmarks b
         JOIN courses c ON c.id = b.course_id
         WHERE b.user_id = :u
         ORDER BY b.created_at DESC'
    );
    $stmt->execute([':u' => $userId]);
    return $stmt->fetchAll();
}

/** Render star icons (Bootstrap Icons) for a 0–5 rating. */
function render_stars(float $rating): string {
    $full   = (int)floor($rating);
    $half   = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty  = 5 - $full - $half;
    $html = '';
    for ($i = 0; $i < $full;  $i++) { $html .= '<i class="bi bi-star-fill"></i>'; }
    if ($half)                       { $html .= '<i class="bi bi-star-half"></i>'; }
    for ($i = 0; $i < $empty; $i++)  { $html .= '<i class="bi bi-star"></i>'; }
    return $html;
}

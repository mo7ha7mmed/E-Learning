<?php
/**
 * Toggle a course bookmark for the current user.
 * Returns JSON. Used by main.js → toggleBookmark().
 */
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not authenticated']);
    exit;
}
if (!csrf_check($_POST['csrf'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Bad CSRF token']);
    exit;
}

$user     = current_user();
$courseId = (int)($_POST['course_id'] ?? 0);
$course   = $courseId ? get_course($pdo, $courseId) : null;

if (!$course) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Course not found']);
    exit;
}

$exists = is_bookmarked($pdo, (int)$user['id'], $courseId);
if ($exists) {
    $stmt = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = :u AND course_id = :c');
    $stmt->execute([':u' => $user['id'], ':c' => $courseId]);
    echo json_encode(['ok' => true, 'bookmarked' => false]);
} else {
    $stmt = $pdo->prepare('INSERT INTO bookmarks (user_id, course_id) VALUES (:u, :c)');
    $stmt->execute([':u' => $user['id'], ':c' => $courseId]);
    echo json_encode(['ok' => true, 'bookmarked' => true]);
}

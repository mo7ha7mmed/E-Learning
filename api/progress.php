<?php
/**
 * Toggle (or set) a lesson as completed for the current user.
 * Returns JSON. Used by main.js → toggleLessonComplete().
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
$lessonId = (int)($_POST['lesson_id'] ?? 0);
$lesson   = $lessonId ? get_lesson($pdo, $lessonId) : null;

if (!$lesson) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Lesson not found']);
    exit;
}

// Toggle completion
$existing = $pdo->prepare('SELECT completed FROM progress WHERE user_id = :u AND lesson_id = :l');
$existing->execute([':u' => $user['id'], ':l' => $lessonId]);
$row = $existing->fetch();

if ($row) {
    $newVal = $row['completed'] ? 0 : 1;
    $stmt = $pdo->prepare('UPDATE progress SET completed = :c, completed_at = NOW() WHERE user_id = :u AND lesson_id = :l');
    $stmt->execute([':c' => $newVal, ':u' => $user['id'], ':l' => $lessonId]);
} else {
    $newVal = 1;
    $stmt = $pdo->prepare('INSERT INTO progress (user_id, lesson_id, completed) VALUES (:u, :l, 1)');
    $stmt->execute([':u' => $user['id'], ':l' => $lessonId]);
}

// Recompute course progress
[$done, $total, $pct] = course_progress($pdo, (int)$user['id'], (int)$lesson['course_id']);

echo json_encode([
    'ok'        => true,
    'completed' => (bool)$newVal,
    'progress'  => ['done' => $done, 'total' => $total, 'percent' => $pct],
]);

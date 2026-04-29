<?php
/**
 * Lightweight course autocomplete used by the navbar search.
 * GET /api/search.php?q=<query>
 * Returns up to 6 matching courses as JSON.
 */
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) {
    echo json_encode(['ok' => true, 'results' => []]);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, title, category, instructor, thumbnail
     FROM courses
     WHERE title LIKE :s OR description LIKE :s OR instructor LIKE :s OR category LIKE :s
     ORDER BY rating DESC, created_at DESC
     LIMIT 6'
);
$stmt->execute([':s' => '%' . $q . '%']);
$rows = $stmt->fetchAll();

echo json_encode([
    'ok'      => true,
    'results' => array_map(static function ($r) {
        return [
            'id'         => (int)$r['id'],
            'title'      => $r['title'],
            'category'   => $r['category'],
            'instructor' => $r['instructor'],
            'thumbnail'  => $r['thumbnail'],
        ];
    }, $rows),
], JSON_UNESCAPED_UNICODE);

<?php
/**
 * One-time setup helper.
 * - Verifies DB connection
 * - Creates demo admin + student users with real bcrypt hashes
 * Run this in your browser ONCE after importing database.sql.
 *
 * For safety, delete this file after running it on a public host.
 */
require_once __DIR__ . '/includes/config.php';

$messages = [];

try {
    // Sanity check tables exist
    $pdo->query('SELECT 1 FROM users LIMIT 1');
    $messages[] = ['ok', 'Database connection successful.'];

    $seed = [
        ['Platform Admin', 'admin@elearn.test',   'admin123',   'admin'],
        ['Demo Student',   'student@elearn.test', 'student123', 'student'],
    ];

    $check  = $pdo->prepare('SELECT id FROM users WHERE email = :e');
    $insert = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:n, :e, :p, :r)');

    foreach ($seed as [$name, $email, $pwd, $role]) {
        $check->execute([':e' => $email]);
        if ($check->fetch()) {
            $messages[] = ['skip', "User <strong>$email</strong> already exists — skipped."];
        } else {
            $insert->execute([
                ':n' => $name,
                ':e' => $email,
                ':p' => password_hash($pwd, PASSWORD_DEFAULT),
                ':r' => $role,
            ]);
            $messages[] = ['ok', "Created <strong>$email</strong> ($role) with password <code>$pwd</code>."];
        }
    }
} catch (Throwable $e) {
    $messages[] = ['err', 'Setup error: ' . htmlspecialchars($e->getMessage())];
}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Install — LearnSphere</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="bg-soft">
<div class="container py-5" style="max-width: 700px;">
    <div class="card border-0 shadow-sm" style="border-radius: 18px;">
        <div class="card-body p-4 p-md-5">
            <h1 class="h3 mb-1">🚀 LearnSphere setup</h1>
            <p class="text-muted">Seeding demo accounts and verifying your database.</p>

            <ul class="list-unstyled my-4">
                <?php foreach ($messages as [$type, $msg]): ?>
                    <li class="mb-2 d-flex gap-2 align-items-start">
                        <?php if ($type === 'ok'): ?>
                            <span class="text-success">✓</span>
                        <?php elseif ($type === 'skip'): ?>
                            <span class="text-warning">!</span>
                        <?php else: ?>
                            <span class="text-danger">×</span>
                        <?php endif; ?>
                        <span><?= $msg ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="alert alert-warning small">
                <strong>Important:</strong> Delete <code>install.php</code> from your server before going live.
            </div>

            <div class="d-flex gap-2">
                <a class="btn btn-primary btn-pill" href="<?= url('index.php') ?>">Go to homepage</a>
                <a class="btn btn-outline-primary btn-pill" href="<?= url('pages/login.php') ?>">Sign in</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>

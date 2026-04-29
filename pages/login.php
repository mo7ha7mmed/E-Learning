<?php
require_once __DIR__ . '/../includes/config.php';

if (is_logged_in()) redirect('pages/dashboard.php');

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = t('auth.errors.security');
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = t('auth.errors.required');
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
            $stmt->execute([':e' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user'] = [
                    'id'    => (int)$user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                    'role'  => $user['role'],
                ];
                set_flash('success', t('auth.welcome_msg', ['name' => $user['name']]));
                redirect($user['role'] === 'admin' ? 'admin/index.php' : 'pages/dashboard.php');
            } else {
                $errors[] = t('auth.errors.invalid');
            }
        }
    }
}

$page_title = t('auth.signin_btn') . ' — ' . t('brand.name');
require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-shell">
    <aside class="auth-side">
        <div>
            <a class="navbar-brand d-flex align-items-center gap-2 text-white" href="<?= url('index.php') ?>">
                <span class="brand-mark" style="background: rgba(255,255,255,.15);"><?= current_lang() === 'ar' ? 'ن' : 'N' ?></span>
                <span class="brand-text text-white"><?= e(t('brand.name')) ?></span>
            </a>
        </div>
        <div class="my-auto">
            <h2 class="display-5 mb-3"><?= t('auth.aside_title') ?></h2>
            <p class="lead opacity-75 mb-4" style="max-width: 460px;">
                <?= e(t('auth.aside_sub')) ?>
            </p>
            <div class="testimonial mt-5">
                <div class="d-flex gap-3 align-items-start">
                    <div class="avatar" style="width: 44px; height: 44px;"><?= current_lang() === 'ar' ? 'م' : 'M' ?></div>
                    <div>
                        <p class="mb-2"><?= e(t('auth.testimonial')) ?></p>
                        <small class="opacity-75"><?= e(t('auth.testimonial_author')) ?></small>
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-4 small opacity-75">
            <span><i class="bi bi-shield-check me-1"></i><?= e(t('auth.feature_secure')) ?></span>
            <span><i class="bi bi-lightning-charge me-1"></i><?= e(t('auth.feature_fast')) ?></span>
            <span><i class="bi bi-people me-1"></i><?= e(t('auth.feature_students')) ?></span>
        </div>
    </aside>

    <div class="auth-form">
        <div class="auth-card">
            <h1 class="h3 mb-1"><?= e(t('auth.welcome_back')) ?></h1>
            <p class="text-muted mb-4"><?= e(t('auth.signin_continue')) ?></p>

            <?php if ($errors): ?>
                <div class="alert alert-danger small">
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label small fw-semibold"><?= e(t('auth.email')) ?></label>
                    <input type="email" class="form-control form-control-lg" name="email"
                           value="<?= e($email) ?>" placeholder="<?= e(t('auth.email_ph')) ?>" required autofocus>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <label class="form-label small fw-semibold"><?= e(t('auth.password')) ?></label>
                        <a class="small" href="#" onclick="event.preventDefault(); showToast('info', window.LS.t.password_reset_off);"><?= e(t('auth.forgot')) ?></a>
                    </div>
                    <input type="password" class="form-control form-control-lg" name="password"
                           placeholder="<?= e(t('auth.password_ph')) ?>" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 btn-pill mt-2"><?= e(t('auth.signin_btn')) ?></button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                <?= e(t('auth.no_account')) ?>
                <a href="<?= url('pages/register.php') ?>" class="fw-semibold"><?= e(t('auth.create_one')) ?></a>
            </p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/config.php';
require_admin();

$admin_page = $admin_page ?? 'dashboard';
$page_title = $page_title ?? (t('admin.title') . ' — ' . t('brand.name'));
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="dash-shell">
        <aside class="dash-side">
            <div class="px-2 mb-2">
                <span class="badge text-bg-warning"><?= e(t('admin.title')) ?></span>
                <div class="fw-bold mt-2"><?= e(t('admin.control_center')) ?></div>
                <small class="text-muted"><?= e(t('admin.manage_sub')) ?></small>
            </div>
            <hr class="my-2">
            <div class="group-label"><?= e(t('admin.manage')) ?></div>
            <a class="<?= $admin_page === 'dashboard' ? 'active' : '' ?>" href="<?= url('admin/index.php') ?>">
                <i class="bi bi-speedometer2"></i> <?= e(t('admin.dashboard')) ?>
            </a>
            <a class="<?= $admin_page === 'courses' ? 'active' : '' ?>" href="<?= url('admin/courses.php') ?>">
                <i class="bi bi-collection-play"></i> <?= e(t('admin.courses')) ?>
            </a>
            <a class="<?= $admin_page === 'lessons' ? 'active' : '' ?>" href="<?= url('admin/lessons.php') ?>">
                <i class="bi bi-list-ol"></i> <?= e(t('admin.lessons')) ?>
            </a>
            <hr class="my-2">
            <a href="<?= url('index.php') ?>">
                <i class="bi bi-arrow-left-square"></i> <?= e(t('admin.back_to_site')) ?>
            </a>
        </aside>
        <main class="dash-main">

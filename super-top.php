<?php
/* Super admin layout guard: only a signed-in super admin may see these pages. Everyone else goes to admin.php (the only sign-in). */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
    header('Location: admin.php');
    exit;
}
/* Super admin layout: sidebar and page header (no sign-in here).
   Pages set $page (nav key), $title and optionally $sub, then require this file
   and finish with super-bottom.php. */
define('ADMIN', 1);
$page  = $page  ?? 'accounts';
$title = $title ?? 'Super admin';
$sub   = $sub   ?? '';

function adm_icon($paths)
{
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths . '</svg>';
}

$nav = [
    'accounts' => ['admin-super.php#sa-accounts', 'Admin accounts', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>'],
    'create'   => ['admin-super.php#sa-create', 'Create admin', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>'],
    'history'  => ['admin-super.php#sa-history', 'Action history', '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>'],
    'password' => ['admin-super.php#sa-password', 'Change password', '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'],
];
?><!doctype html>
<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bella Vista | Super Admin - <?= htmlspecialchars($title) ?></title>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&text=0123456789&display=swap"
        rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="admbody">
    <div id="dash" class="adm">
        <aside class="side">
            <div class="sidehead">
                <a class="brand" href="admin-super.php"><img src="assets/img/logo.png" alt="" width="40" height="35"><span>Bella Vista<small>Super Admin</small></span></a>
                <button id="theme" class="thbtn" type="button" aria-label="Theme" title="Dark / Light mode">&#9790;</button>
            </div>
            <span class="sabadge">SUPER ADMIN</span>
            <nav aria-label="Super admin sections">
                <?php foreach ($nav as $key => $n): ?>
                    <a href="<?= $n[0] ?>" <?= $key === $page ? 'class="on" aria-current="page"' : '' ?>><?= adm_icon($n[2]) ?><span><?= $n[1] ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidefoot">
                <a href="index.php"><?= adm_icon('<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>') ?><span>View website</span></a>
                <button id="logout" type="button"><?= adm_icon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?><span>Log out</span></button>
            </div>
        </aside>
        <main class="mainadm">
            <header class="tb">
                <div>
                    <h1><?= htmlspecialchars($title) ?></h1>
                    <?php if ($sub !== ''): ?><p class="mu tbsub"><?= $sub ?></p><?php endif; ?>
                </div>
                <span id="today" class="mu"></span>
            </header>

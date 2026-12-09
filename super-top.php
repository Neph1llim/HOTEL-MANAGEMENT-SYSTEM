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

require_once __DIR__ . '/admin-nav.php';

/* Sidebar link "Website content": admin-side.php draws whatever is in $menu (key => [href, label, icon paths]), so the link is added to it
   right after the Super admin entry (or at the end). The key 'content' matches $page in admin-content.php, which highlights it. */
if (isset($menu) && is_array($menu) && !isset($menu['content'])) {
    $contentLink = ['admin-content.php', 'Website content', '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>'];
    $newMenu = [];
    $added = false;
    foreach ($menu as $mk => $mn) {
        $newMenu[$mk] = $mn;
        if (!$added && is_array($mn) && strpos((string) ($mn[0] ?? ''), 'admin-super.php') === 0) {
            $newMenu['content'] = $contentLink;
            $added = true;
        }
    }
    if (!$added) $newMenu['content'] = $contentLink;
    $menu = $newMenu;
}
?><!doctype html>
<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bella Vista | <?= $isSuper ? 'Super Admin' : 'Admin' ?> - <?= htmlspecialchars($title) ?></title>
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
<?php require __DIR__ . '/admin-side.php'; ?>
        <main class="mainadm">
            <header class="tb">
                <div>
                    <h1><?= htmlspecialchars($title) ?></h1>
                    <?php if ($sub !== ''): ?><p class="mu tbsub"><?= $sub ?></p><?php endif; ?>
                </div>
                <span id="today" class="mu"></span>
            </header>

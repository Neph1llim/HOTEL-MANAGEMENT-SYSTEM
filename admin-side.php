<?php 
$page    = $page ?? '';
$isSuper = $isSuper ?? false;
$menu    = $menu ?? [];
?>
        <aside class="side">
            <div class="sidehead">
                <a class="brand" href="admin.php"><img src="assets/img/logo.png" alt="" width="40" height="35"><span>Bella Vista<small><?= $isSuper ? 'Super Admin' : 'Admin' ?></small></span></a>
                <button id="theme" class="thbtn" type="button" aria-label="Theme" title="Dark / Light mode">&#9790;</button>
            </div>
            <?php if ($isSuper): ?><span class="sabadge">SUPER ADMIN</span><?php endif; ?>
            <nav aria-label="Admin sections">
                <?php foreach ($menu as $key => $n): ?>
                    <a href="<?= $n[0] ?>" <?= $key === $page ? 'class="on" aria-current="page"' : '' ?>><?= adm_icon($n[2]) ?><span><?= $n[1] ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidefoot">
                <a href="index.php"><?= adm_icon('<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>') ?><span>View website</span></a>
                <?php if (!$isSuper): ?>
                <a href="admin-password.php" <?= $page === 'password' ? 'class="on" aria-current="page"' : '' ?>><?= adm_icon('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>') ?><span>Change password</span></a>
                <?php endif; ?>
                <button id="logout" type="button"><?= adm_icon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?><span>Log out</span></button>
            </div>
        </aside>

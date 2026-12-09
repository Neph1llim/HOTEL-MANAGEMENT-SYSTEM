<?php
/* Shared by admin-top.php and super-top.php: icon helper, $isSuper and the sidebar menu ($menu). */
$isSuper = ($_SESSION['role'] ?? '') === 'superadmin';

function adm_icon($paths)
{
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths . '</svg>';
}

$nav = [
    'overview'     => ['admin.php', 'Overview', '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>'],
    'payments'     => ['admin-payments.php', 'Payments', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
    'reservations' => ['admin-reservations.php', 'Reservations', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
    'walkin'       => ['admin-walkin.php', 'Walk-in booking', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>'],
    'rooms'        => ['admin-rooms.php', 'Rooms &amp; Rates', '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8M2 16h20M6 10V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4"/>'],
    'rewards'      => ['admin-rewards.php', 'Rewards', '<path d="M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>'],
    'reports'      => ['admin-reports.php', 'Reports', '<path d="M3 3v18h18"/><path d="M7 15v-4M12 15V7M17 15v-6"/>'],
];

/* super admin only: never added to the menu for a regular admin */
$snav = [
    'accounts'    => ['admin-super.php#sa-accounts', 'Admin accounts', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>'],
    'create'      => ['admin-super.php#sa-create', 'Create admin', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>'],
    'history'     => ['admin-super.php#sa-history', 'Action history', '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>'],
    'content'     => ['admin-content.php', 'Website content', '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>'],
    'sa-password' => ['admin-super.php#sa-password', 'Change password', '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'],
];
$menu = $isSuper ? $nav + $snav : $nav;

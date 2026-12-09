<?php
/* Printable change log report (staff only). Open from Admin > Reports > Change logs. */
require 'config.php';
if (empty($_SESSION['admin'])) {
    http_response_code(401);
    exit('<p style="font:16px sans-serif;padding:2rem">Please sign in on the <a href="admin.php">admin page</a> first, then open the report again.</p>');
}
function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES);
}
function vd($d, $def)
{
    $x = date_create_from_format('Y-m-d', (string) $d);
    return ($x && $x->format('Y-m-d') == $d) ? $d : $def;
}
$AREA = ['room' => 'Rooms & Rates', 'reward' => 'Rewards', 'reward_type' => 'Reward types', 'points' => 'Points rate', 'deletion' => 'Deletion requests'];
$from = vd($_GET['from'] ?? '', date('Y-m-01'));
$to = vd($_GET['to'] ?? '', date('Y-m-t'));
if ($from > $to)
    [$from, $to] = [$to, $from];
$area = isset($AREA[$_GET['area'] ?? '']) ? $_GET['area'] : '';
$sql = 'SELECT admin,area,item,summary,created_at FROM change_logs WHERE DATE(created_at)>=? AND DATE(created_at)<=?';
$args = [$from, $to];
if ($area) {
    $sql .= ' AND area=?';
    $args[] = $area;
}
$q = $pdo->prepare($sql . ' ORDER BY created_at DESC,id DESC LIMIT 1000');
$q->execute($args);
$rows = $q->fetchAll();
$byArea = array_fill_keys(array_keys($AREA), 0);
$byAdmin = [];
foreach ($rows as $r) {
    $byArea[$r['area']] = ($byArea[$r['area']] ?? 0) + 1;
    $byAdmin[$r['admin']] = ($byAdmin[$r['admin']] ?? 0) + 1;
}
arsort($byAdmin);
$adm = $pdo->prepare('SELECT username FROM admins WHERE id=?');
$adm->execute([$_SESSION['admin']]);
$who = $adm->fetch()['username'] ?? 'staff';
$fmt = fn($d) => date('M j, Y', strtotime($d));
?><!doctype html>
<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bella Vista | Change log <?= h($from) ?> to <?= h($to) ?></title>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&text=0123456789&display=swap"
        rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/style.css?v=<?= (int) @filemtime(__DIR__ . '/assets/style.css') ?>">
    <style>
        /* summary boxes: always one row */
        .rp .rpk { display: grid; grid-template-columns: none; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); gap: .6rem }
        .rp .rpk b { font-size: 1.05rem; overflow-wrap: anywhere }
        @media(max-width:700px) { .rp .rpk { grid-auto-columns: minmax(8rem, 1fr); overflow-x: auto } }
    </style>
</head>

<body class="rpbody">
    <main class="rp">
        <div class="noprint rpbar"><a class="btn ghost sm" href="admin-reports.php">&larr; Back to Reports</a>
            <form method="get" class="rpform"><label>From<input type="date" name="from" value="<?= h($from) ?>"
                        required></label><label>To<input type="date" name="to" value="<?= h($to) ?>" required></label>
                <label>Changed area<select name="area">
                        <option value="">All areas</option>
                        <?php foreach ($AREA as $k => $v)
                            echo '<option value="' . h($k) . '"' . ($area == $k ? ' selected' : '') . '>' . h($v) . '</option>'; ?>
                    </select></label><button class="btn sm">Update</button>
            </form>
            <button class="btn sm" onclick="window.print()">Print report</button>
        </div>

        <header class="rph">
            <h1>Bella Vista Hotel &amp; Events Place</h1>
            <h2>Change log report</h2>
            <p><b><?= h($fmt($from)) ?> to <?= h($fmt($to)) ?></b> ·
                <?= $area ? h($AREA[$area]) . ' changes only' : 'all changed areas' ?><br><small>Generated
                    <?= h(date('M j, Y g:i A')) ?> by <?= h($who) ?></small></p>
        </header>

        <section class="rpk">
            <div><span>Total changes</span><b><?= count($rows) ?></b></div>
            <div><span>Admins involved</span><b><?= count($byAdmin) ?></b></div>
            <?php foreach ($AREA as $k => $v)
                echo '<div><span>' . h($v) . '</span><b>' . $byArea[$k] . '</b></div>'; ?>
        </section>

        <div class="rp2">
            <div>
                <h3>Changes by admin</h3>
                <table class="rpt">
                    <thead>
                        <tr>
                            <th>Admin</th>
                            <th class="r">Changes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byAdmin as $k => $v)
                            echo '<tr><td>' . h($k) . '</td><td class="r">' . $v . '</td></tr>';
                        if (!$byAdmin)
                            echo '<tr><td colspan="2">No changes in this period</td></tr>'; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <h3>Changes by area</h3>
                <table class="rpt">
                    <thead>
                        <tr>
                            <th>Area</th>
                            <th class="r">Changes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byArea as $k => $v)
                            echo '<tr><td>' . h($AREA[$k] ?? $k) . '</td><td class="r">' . $v . '</td></tr>'; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h3>All changes in this period</h3>
        <table class="rpt det">
            <thead>
                <tr>
                    <th>Date changed</th>
                    <th>Admin</th>
                    <th>Area</th>
                    <th>Item</th>
                    <th>Summary of changes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r)
                    echo '<tr><td class="nw">' . h(date('M j, Y g:i A', strtotime($r['created_at']))) . '</td><td>' . h($r['admin']) . '</td><td>' . h($AREA[$r['area']] ?? $r['area']) . '</td><td>' . h($r['item']) . '</td><td>' . h($r['summary']) . '</td></tr>';
                if (!$rows)
                    echo '<tr><td colspan="5">No changes logged in this period</td></tr>'; ?>
            </tbody>
        </table>
        <p class="mu rpnote">Each entry is recorded automatically when an admin saves a change to rooms and rates,
            wheel rewards, reward types, the points rate or deletion requests. Dates and times are the server's local time. The list shows
            the most recent 1,000 changes in the chosen period.</p>
    </main>
</body>

</html>

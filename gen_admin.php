<?php
/*
 * Bella Vista - admin SQL generator
 * Produces paste-able INSERTs for the `admins` table, using the same hash type as database.sql
 * (bcrypt, cost 10 -> "$2y$10$..."), which is what password_verify() checks at login.
 *
 * Browser: put this file in your project folder, open http://localhost/<folder>/gen_admin.php
 * CLI:     php gen_admin.php [--role=admin|superadmin] username password [username2 password2 ...]
 *          (--role applies to every account in the command; default admin)
 *
 * SECURITY: delete this file when you are done. Never leave it on a live server.
 */

const COST = 10;       // same cost as the default admin in database.sql
const MAX_USER = 30;   // admins.username is VARCHAR(30)
const ROLES = ['admin', 'superadmin'];   // admins.role

function sql_str(string $s): string {
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], $s) . "'";
}

/** @param array<int,array{0:string,1:string}> $pairs  [username, password] */
function build_sql(array $pairs, string $role, array &$errors): string {
    $out = [];
    if (!in_array($role, ROLES, true)) { $errors[] = "Unknown role '$role'. Use admin or superadmin."; return ''; }
    foreach ($pairs as [$user, $pass]) {
        $user = trim($user);
        if ($user === '' || $pass === '') { $errors[] = "Skipped a line: username and password are both required."; continue; }
        if (mb_strlen($user) > MAX_USER)  { $errors[] = "Skipped '$user': username is longer than " . MAX_USER . " characters."; continue; }
        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => COST]);
        $out[] = "INSERT INTO admins (username, pass, role)\nVALUES (" . sql_str($user) . ", " . sql_str($hash) . ", " . sql_str($role) . ");";
    }
    return implode("\n\n", $out);
}

$errors = [];

/* ---------- CLI ---------- */
if (PHP_SAPI === 'cli') {
    $a = array_slice($argv, 1);
    $role = 'admin';
    if ($a && strncmp($a[0], '--role=', 7) === 0) { $role = substr(array_shift($a), 7); }
    if (count($a) < 2 || count($a) % 2) {
        fwrite(STDERR, "Usage: php gen_admin.php [--role=admin|superadmin] username password [username2 password2 ...]\n");
        exit(1);
    }
    echo build_sql(array_chunk($a, 2), $role, $errors), "\n";
    foreach ($errors as $e) fwrite(STDERR, $e . "\n");
    exit($errors ? 1 : 0);
}

/* ---------- Browser ---------- */
$sql = '';
$input = $_POST['accounts'] ?? '';
$role = $_POST['role'] ?? 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pairs = [];
    foreach (preg_split('/\R/', $input) as $line) {
        if (trim($line) === '') continue;
        $pos = strpos($line, ':');                      // split on the FIRST colon only
        if ($pos === false) { $errors[] = "Skipped (no colon): " . $line; continue; }
        $pairs[] = [substr($line, 0, $pos), substr($line, $pos + 1)];
    }
    $sql = build_sql($pairs, $role, $errors);
}
$h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin SQL generator</title>
<style>
  body{font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#0A2214;background:#F5F2EB}
  select{padding:.4rem .6rem;border:1px solid #DDD5C0;border-radius:8px;font:inherit;margin-left:.4rem}
  textarea{width:100%;box-sizing:border-box;font:14px/1.5 ui-monospace,Consolas,monospace;padding:.7rem;border:1px solid #DDD5C0;border-radius:8px}
  button{padding:.6rem 1.2rem;border:0;border-radius:999px;background:#D4AF37;color:#0A2214;font-weight:600;cursor:pointer}
  .err{color:#A64B3C} .warn{background:#fff7dc;border:1px solid #D4AF37;padding:.6rem .8rem;border-radius:8px;font-size:.9rem}
</style>
</head>
<body>
<h1>Admin SQL generator</h1>
<p class="warn">Delete this file after use. Anyone who can open it can generate admin accounts.</p>
<form method="post" autocomplete="off">
  <p><label for="a">One account per line, as <code>username:password</code></label></p>
  <textarea id="a" name="accounts" rows="5" placeholder="admin2:MyStrongPassword"><?= $h($input) ?></textarea>
  <p><label for="r">Role for these accounts</label>
     <select id="r" name="role">
       <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Admin</option>
       <option value="superadmin"<?= $role === 'superadmin' ? ' selected' : '' ?>>Super admin (can manage admin accounts)</option>
     </select></p>
  <p><button>Generate SQL</button></p>
</form>
<?php foreach ($errors as $e): ?><p class="err"><?= $h($e) ?></p><?php endforeach; ?>
<?php if ($sql !== ''): ?>
  <h2>Paste into phpMyAdmin &rsaquo; SQL tab (database: bellavista)</h2>
  <textarea id="out" rows="8" readonly onclick="this.select()"><?= $h($sql) ?></textarea>
  <p><button type="button" onclick="out.select();navigator.clipboard&&navigator.clipboard.writeText(out.value)">Copy</button></p>
<?php endif; ?>
</body>
</html>

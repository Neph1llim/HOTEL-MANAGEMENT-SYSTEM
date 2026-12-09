<?php
/* Super admin page on the shared admin layout (admin-top.php / admin-bottom.php).
   Guarded here for anyone who is not a signed-in super admin; every super_* action in api.php is also refused server-side. */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
    header('Location: admin.php');
    exit;
}
$page  = 'accounts';
$title = 'Super admin';
$sub   = 'Manage admin accounts and review destructive actions.';
require __DIR__ . '/admin-top.php';
?>
<style>
    /* Deletion requests: sidebar badge + dialogs */
    .nbadge{display:inline-block;min-width:1.4em;margin-left:.5em;padding:0 .45em;border-radius:999px;background:#D4AF37;color:#0A2214;font-size:.75rem;font-weight:700;line-height:1.55;text-align:center;vertical-align:middle}
    .nbadge[hidden]{display:none}
    #sa-deletions h3{margin:1.4rem 0 .5rem}
    #sadd .dwarn{font-weight:600}
    #sadd .dwarn.bad{color:#B3261E}
</style>
<div id="sa">
    <section id="sa-accounts">
        <h2>Admin accounts</h2>
        <p class="mu">An <b>Admin</b> runs the hotel day to day. A <b>Super admin</b> can also manage these accounts. A deactivated account cannot log in but is kept; a deleted one is gone for good. There must always be one active super admin.</p>
        <div class="panel tw"><table id="sat"></table></div>
        <p id="samsg" class="sa-msg" role="status" aria-live="polite"></p>
    </section>

    <section id="sa-deletions">
        <h2 id="deletion-requests">Deletion requests</h2>
        <p class="mu">Admins can ask to delete old reservations or payments by month range. <b>Nothing is deleted until you approve a request.</b> Approving permanently deletes the records (a reservation takes its payments with it) and cannot be undone. Rejecting leaves everything as it is.</p>
        <div class="panel tw"><table id="sadp"></table></div>
        <p id="sadmsg" class="sa-msg" role="status" aria-live="polite"></p>
        <h3>Reviewed requests</h3>
        <div class="panel tw clscroll"><table id="sadh"></table></div>
    </section>

    <section id="sa-create">
        <h2>Create an admin account</h2>
        <form id="saf" class="panel wform" autocomplete="off" novalidate>
            <label>Username<input name="username" maxlength="30" required autocomplete="off" spellcheck="false"></label>
            <label>Password<input type="password" name="pass" maxlength="72" required autocomplete="new-password"></label>
            <label>Repeat password<input type="password" name="pass2" maxlength="72" required autocomplete="new-password"></label>
            <label>Role<select name="role"><option value="admin">Admin</option><option value="superadmin">Super admin</option></select></label>
            <button class="btn">Create account</button>
            <p id="safmsg" class="wmsg err" role="alert"></p>
        </form>
    </section>

    <section id="sa-history">
        <h2>Destructive-action history</h2>
        <p class="mu">Deletions, deactivations, password resets and role changes, newest first. Choose &ldquo;All changes&rdquo; to see every logged change as well.</p>
        <form id="sahf" class="sh toolbar" autocomplete="off">
            <input class="search" type="search" name="q" placeholder="Search admin, item or description" aria-label="Search the history">
            <label class="shlabel">Show
                <select name="kind" aria-label="Which actions">
                    <option value="destructive">Destructive actions</option>
                    <option value="">All changes</option>
                </select></label>
            <label class="shlabel">Area
                <select name="area" aria-label="Area">
                    <option value="">All areas</option>
                    <option value="admin">Admin accounts</option>
                    <option value="room">Rooms</option>
                    <option value="reward">Rewards</option>
                    <option value="reward_type">Reward types</option>
                    <option value="points">Points rate</option>
                    <option value="deletion">Deletion requests</option>
                    <option value="password">Password changes</option>
                </select></label>
        </form>
        <div class="panel tw clscroll"><table id="salog"></table></div>
    </section>

    <section id="sa-password">
        <h2>Change password</h2>
        <form id="pwf" class="panel wform" autocomplete="off" novalidate>
            <label>Current password<input type="password" name="cur" maxlength="72" required autocomplete="current-password"></label>
            <label>New password<input type="password" name="new" maxlength="72" required autocomplete="new-password"></label>
            <label>Repeat new password<input type="password" name="confirm" maxlength="72" required autocomplete="new-password"></label>
            <button class="btn">Change password</button>
            <p id="pwmsg" class="pwmsg" role="alert"></p>
        </form>
    </section>

    <dialog id="sapd" aria-labelledby="sapt">
        <form id="sapf" class="rff" autocomplete="off" novalidate>
            <h3 id="sapt">Reset password</h3>
            <p id="sapi" class="mu"></p>
            <label>New password<input type="password" name="pass" maxlength="72" required autocomplete="new-password"></label>
            <label>Repeat new password<input type="password" name="pass2" maxlength="72" required autocomplete="new-password"></label>
            <p id="saperr" class="err" role="alert"></p>
            <div class="acts"><button type="button" class="btn ghost" id="sapx">Cancel</button><button class="btn">Reset password</button></div>
        </form>
    </dialog>
    <dialog id="sadd" aria-labelledby="saddt">
        <form id="sadf" class="rff" autocomplete="off" novalidate>
            <h3 id="saddt">Approve this deletion request?</h3>
            <p id="saddi" class="mu"></p>
            <p id="saddc" class="dwarn" aria-live="polite"></p>
            <p id="sadderr" class="err" role="alert"></p>
            <div class="acts"><button type="button" class="btn ghost" id="saddx">Cancel</button><button class="btn ghost danger" id="saddok" disabled>Approve and delete</button></div>
        </form>
    </dialog>

    <dialog id="sarj" aria-labelledby="sarjt">
        <form id="sarf" class="rff" autocomplete="off" novalidate>
            <h3 id="sarjt">Reject this deletion request?</h3>
            <p id="sarji" class="mu"></p>
            <label>Reason (optional)<input name="reason" maxlength="255" autocomplete="off"></label>
            <p id="sarerr" class="err" role="alert"></p>
            <div class="acts"><button type="button" class="btn ghost" id="sarx">Cancel</button><button class="btn" id="sarok">Reject request</button></div>
        </form>
    </dialog>
</div>
<?php require __DIR__ . '/admin-bottom.php'; ?>

<?php
/* Super admin page on the shared admin layout (admin-top.php / admin-bottom.php).
   Guarded here for anyone who is not a signed-in super admin; every super_* action in api.php is also refused server-side. */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
    header('Location: admin.php');
    exit;
}
$page  = 'accounts';
$title = 'Admin management';
$sub   = 'Manage admin accounts, review deletion requests, create admins, check the action history and change your password.';
require __DIR__ . '/admin-top.php';
?>
<style>
    /* Deletion requests: sidebar badge + dialogs */
    .nbadge{display:inline-block;min-width:1.4em;margin-left:.5em;padding:0 .45em;border-radius:999px;background:#D4AF37;color:#0A2214;font-size:.75rem;font-weight:700;line-height:1.55;text-align:center;vertical-align:middle}
    .nbadge[hidden]{display:none}
    #sa-deletions h3{margin:1.4rem 0 .5rem}
    /* Approve / Reject deletion request popups: same frame, header and details box as the payment confirm popup, theme-aware */
    .sadlg{position:fixed;width:min(92vw,460px);max-width:none;padding:0;overflow:hidden;border-radius:20px}
    .sadlg[open]{display:flex;flex-direction:column}
    .sadlg .sahead{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.1rem 1rem 1.4rem;border-bottom:1px solid color-mix(in srgb,var(--gold-lo) 45%,var(--ln))}
    .sadlg .sahead h3{margin:0;font-size:1.05rem;line-height:1.3;min-width:0}
    .sadlg .sax{flex:0 0 auto;margin-left:auto;width:2.25rem;height:2.25rem;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:1.5rem;line-height:1;color:var(--tx);background:transparent;border:1px solid var(--ln);border-radius:50%;cursor:pointer;transition:background .2s var(--ease),color .2s var(--ease),border-color .2s var(--ease),transform .2s var(--ease)}
    .sadlg .sax:hover:not(:disabled),.sadlg .sax:focus-visible{background:var(--gold);color:var(--forest-d);border-color:var(--gold);transform:rotate(90deg);outline:none}
    .sadlg .sax:disabled{opacity:.5;cursor:not-allowed}
    .sadlg .sabody{display:grid;gap:.9rem;padding:1.1rem 1.4rem 1.4rem}
    .sadlg .sabody p{margin:0}
    .sadlg .sadl{margin:0;border:1px solid color-mix(in srgb,var(--gold-lo) 45%,var(--ln));border-radius:12px;background:color-mix(in srgb,var(--pri) 6%,transparent);overflow:hidden}
    .sadlg .sadl > div{display:flex;align-items:baseline;justify-content:space-between;gap:1rem;padding:.7rem .95rem}
    .sadlg .sadl > div + div{border-top:1px solid var(--ln)}
    .sadlg .sadl dt{flex:none;font-size:.85rem;color:var(--mu)}
    .sadlg .sadl dd{margin:0;min-width:0;text-align:right;font-weight:600;overflow-wrap:anywhere}
    .sadlg .dwarn{padding:.75rem .95rem;border:1px solid color-mix(in srgb,var(--gold-lo) 45%,var(--ln));border-left:4px solid var(--gold);border-radius:12px;background:color-mix(in srgb,var(--gold) 14%,transparent);font-size:.92rem;line-height:1.45}
    .sadlg .dwarn.bad{border-color:color-mix(in srgb,var(--err) 45%,var(--ln));border-left-color:var(--err);background:color-mix(in srgb,var(--err) 9%,transparent)}
    .sadlg .dwarn:empty,.sadlg .err:empty{display:none}
    .sadlg label{display:grid;gap:.3rem;font-size:.9rem}
    .sadlg .acts{display:flex;justify-content:flex-end;align-items:center;flex-wrap:wrap;gap:.6rem;margin-top:.2rem}
    @media(max-width:480px){.sadlg .acts .btn{flex:1 1 100%;text-align:center}}
    /* Admin management tabs (the sections below are shown one at a time; assets/super.js switches them by the URL hash) */
    .sa-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1.2rem}
    .sa-tabs a{display:inline-flex;align-items:center;padding:.4rem 1rem;border:1px solid var(--ln);border-radius:999px;background:var(--sf);color:var(--tx);font-size:.92rem;font-weight:500;text-decoration:none;transition:border-color .2s ease,background-color .2s ease}
    .sa-tabs a:hover{border-color:var(--gold-lo);background:color-mix(in srgb,var(--gold) 16%,var(--sf))}
    .sa-tabs a[aria-selected="true"]{border-color:var(--gold-lo);background:color-mix(in srgb,var(--gold) 26%,var(--sf));font-weight:600}
    .sa-tabs a:focus-visible{outline:2px solid var(--gold-lo);outline-offset:2px}
    #sa > section[hidden]{display:none}
</style>
<div id="sa">
    <nav class="sa-tabs" role="tablist" aria-label="Admin management sections">
        <a href="#sa-accounts" role="tab" data-satab="accounts">Accounts</a>
        <a href="#sa-deletions" role="tab" data-satab="deletions">Deletion requests<span class="nbadge" data-del-badge hidden>0</span></a>
        <a href="#sa-create" role="tab" data-satab="create">Create admin</a>
        <a href="#sa-history" role="tab" data-satab="history">Action history</a>
        <a href="#sa-password" role="tab" data-satab="password">Change password</a>
    </nav>
    <section id="sa-accounts" role="tabpanel">
        <h2>Admin accounts</h2>
        <p class="mu">An <b>Admin</b> runs the hotel day to day. A <b>Super admin</b> can also manage these accounts. A deactivated account cannot log in but is kept; a deleted one is gone for good. There must always be one active super admin.</p>
        <div class="panel tw"><table id="sat"></table></div>
        <p id="samsg" class="sa-msg" role="status" aria-live="polite"></p>
    </section>

    <section id="sa-deletions" role="tabpanel">
        <h2 id="deletion-requests">Deletion requests</h2>
        <p class="mu">Admins can ask to delete old reservations or payments by month range. <b>Nothing is deleted until you approve a request.</b> Approving permanently deletes the records (a reservation takes its payments with it) and cannot be undone. Rejecting leaves everything as it is.</p>
        <div class="panel tw"><table id="sadp"></table></div>
        <p id="sadmsg" class="sa-msg" role="status" aria-live="polite"></p>
        <h3>Reviewed requests</h3>
        <div class="panel tw clscroll"><table id="sadh"></table></div>
    </section>

    <section id="sa-create" role="tabpanel">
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

    <section id="sa-history" role="tabpanel">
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

    <section id="sa-password" role="tabpanel">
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
    <dialog id="sadd" class="sadlg" aria-labelledby="saddt">
        <div class="sahead"><h3 id="saddt">Approve this deletion request?</h3><button type="button" class="sax" id="saddk" aria-label="Close" title="Close">&times;</button></div>
        <form id="sadf" class="sabody" autocomplete="off" novalidate>
            <dl id="saddi" class="sadl"></dl>
            <p id="saddc" class="dwarn" aria-live="polite"></p>
            <p id="sadderr" class="err" role="alert"></p>
            <div class="acts"><button type="button" class="btn ghost" id="saddx">Cancel</button><button class="btn ghost danger" id="saddok" disabled>Approve and delete</button></div>
        </form>
    </dialog>

    <dialog id="sarj" class="sadlg" aria-labelledby="sarjt">
        <div class="sahead"><h3 id="sarjt">Reject this deletion request?</h3><button type="button" class="sax" id="sarjk" aria-label="Close" title="Close">&times;</button></div>
        <form id="sarf" class="sabody" autocomplete="off" novalidate>
            <dl id="sarji" class="sadl"></dl>
            <p class="mu">Nothing will be deleted. The admin will see your reason.</p>
            <label>Reason (optional)<input name="reason" maxlength="255" autocomplete="off"></label>
            <p id="sarerr" class="err" role="alert"></p>
            <div class="acts"><button type="button" class="btn ghost" id="sarx">Cancel</button><button class="btn" id="sarok">Reject request</button></div>
        </form>
    </dialog>
</div>
<?php require __DIR__ . '/admin-bottom.php'; ?>

<?php
/* Super admin page: access is guarded in super-top.php; every super_* action in api.php is also refused server-side for non-super admins. */
$page  = 'accounts';
$title = 'Super admin';
$sub   = 'Manage admin accounts and review destructive actions.';
require 'super-top.php';
?>
<div id="sa">
    <section id="sa-accounts">
        <h2>Admin accounts</h2>
        <p class="mu">An <b>Admin</b> runs the hotel day to day. A <b>Super admin</b> can also manage these accounts. A deactivated account cannot log in but is kept; a deleted one is gone for good. There must always be one active super admin.</p>
        <div class="panel tw"><table id="sat"></table></div>
        <p id="samsg" class="sa-msg" role="status" aria-live="polite"></p>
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
</div>
<?php require 'super-bottom.php'; ?>

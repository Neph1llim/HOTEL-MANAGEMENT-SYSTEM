<?php
/* Admin > Change password. The form is wired in assets/admin.js (#pwf), the server side is api.php action 'admin_pass'. */
$page  = 'password';
$title = 'Change password';
$sub   = 'Choose a new password for your staff account.';
require 'admin-top.php';
?>
            <section class="panel pwcard" aria-labelledby="pwh">
                <form id="pwf" novalidate autocomplete="off">
                    <h2 id="pwh" class="wfh" style="margin:0">Change password</h2>
                    <p id="pwmsg" class="pwmsg" role="alert" aria-live="polite"></p>
                    <label>Current password
                        <input type="password" name="cur" autocomplete="current-password" required></label>
                    <label>New password
                        <input type="password" name="new" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                    <p class="pwhint mu">At least 8 characters, and different from your current password.</p>
                    <label>Confirm new password
                        <input type="password" name="confirm" autocomplete="new-password" minlength="8" maxlength="72" required></label>
                    <button class="btn" type="submit">Change password</button>
                </form>
            </section>
<?php require 'admin-bottom.php'; ?>

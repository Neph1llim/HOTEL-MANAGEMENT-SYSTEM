<?php
/* Website content (super admin only): edit the text and images of the public site.
   super-top.php sends everyone who is not a signed-in super admin to admin.php. The page is filled by assets/super.js
   (#wc) through the content_get, content_save, content_image and content_reset actions in api.php. */
$page  = 'content';
$title = 'Website content';
$sub   = 'Edit the text and images guests see on the website. Text changes go live when you press Save changes; a new image goes live as soon as it is uploaded.';
require __DIR__ . '/super-top.php';
?>
            <div id="wc">
                <nav id="wcnav" class="wc-nav" aria-label="Jump to a page"></nav>
                <p id="wcmsg" class="sa-msg" role="status" aria-live="polite"></p>
                <div id="wcgroups"><p class="mu">Loading…</p></div>
                <div class="wc-save">
                    <span id="wcdirty" class="mu" aria-live="polite">No unsaved changes</span>
                    <button id="wcsave" class="btn" type="button" disabled>Save changes</button>
                </div>
            </div>
<?php require __DIR__ . '/super-bottom.php'; ?>

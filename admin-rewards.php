<?php
$page = 'rewards';
$title = 'Rewards';
require __DIR__ . '/admin-top.php';
?>
            <div id="rwp" class="panel wform compact">
                <b class="wfh">Points</b>
                <label>Points earned (% of total spent)<input id="rwpct" type="number" min="0" max="100" step="0.01"
                        required></label>
                <span id="rwhint" class="mu"></span>
            </div>
            <div class="panel tw">
                <table id="rwt"></table>
            </div>
            <p id="rwtotal" class="rwtotal"></p>
            <form id="rwaf" class="panel wform compact"><b class="wfh">Add a reward</b><label>Reward name<input name="label" required
                        maxlength="60"></label><label>Reward type<select name="kind"></select></label><label data-for="pct vip">Discount
                    (%)<input type="number" name="pct" min="1" max="100" step="1" value="10"></label><label data-for="free_room" hidden>Room<select
                        name="room"></select></label><label data-for="free_room" hidden>Free nights<input type="number" name="nights" min="1"
                        max="30" step="1" value="2"></label><label>Probability (%)<input type="number" name="chance" min="0" max="100"
                        step="0.01" value="0" required></label><button class="btn">Add reward</button></form>
            <div class="sh toolbar savebar">
                <div class="rwbtns">
                    <button id="rwdiscard" class="btn ghost" type="button" disabled>Discard Changes</button>
                    <button id="rwsave" class="btn" type="button" disabled>Save Reward Settings</button>
                </div>
                <span id="rwstate" class="mu"></span>
                <span id="rwmsg" class="err"></span>
            </div>
            <h2>Reward types</h2>
            <div class="panel tw">
                <table id="rtt"></table>
            </div>
            <p id="rtmsg" class="mu" aria-live="polite"></p>
            <h2>Give a voucher</h2>
            <form id="vgf" class="panel wform compact" autocomplete="off" novalidate>
                <b class="wfh">Find the guest</b>
                <label>Mobile number<input name="phone" type="tel" inputmode="tel" maxlength="30"></label>
                <label>Email<input name="email" type="text" inputmode="email" maxlength="120"></label>
                <label>First name<input name="first_name" maxlength="60"></label>
                <label>Last name<input name="last_name" maxlength="60"></label>
                <button id="vgfind" class="btn">Find guest</button>
                <p class="mu vgwide">Fill in the mobile number, the email, or both names. The number and email must match exactly; names are not case-sensitive.</p>
                <div id="vglist" class="vglist" role="radiogroup" aria-label="Matching guests"></div>
                <p id="vgfmsg" class="err vgwide" aria-live="polite"></p>
            </form>
            <form id="vgg" class="panel wform compact" autocomplete="off" novalidate hidden>
                <b class="wfh">Voucher for <span id="vgwho"></span></b>
                <p id="vgwarn" class="vgwarn vgwide" hidden>This guest has no online account (walk-in), so they will not see a notification. The voucher is still saved to their guest record.</p>
                <label>Reward type<select name="kind"></select></label>
                <label data-for="pct">Discount (%)<input type="number" name="pct" min="1" max="100" step="1" value="10"></label>
                <label data-for="free_room" hidden>Room<select name="room"></select></label>
                <label data-for="free_room" hidden>Free nights<input type="number" name="nights" min="1" max="30" step="1" value="2"></label>
                <label>Voucher name<input name="label" maxlength="60"></label>
                <button id="vggo" class="btn">Give voucher</button>
                <p id="vggmsg" class="wmsg" aria-live="polite"></p>
            </form>
<?php require __DIR__ . '/admin-bottom.php'; ?>

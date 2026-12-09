<?php require 'config.php';
$bodyClass = 'flow';
include 'head.php';
?>
<style>
/* voucher box: scoped to the make-reservation form, style.css is not touched */
#mr{--bv-green:#0A2214;--bv-gold:#D4AF37;--bv-cream:#F5F2EB}
#mr>*{min-width:0}
#mr .vbox{box-sizing:border-box;width:100%;max-width:100%;overflow:hidden;background:var(--bv-cream);border:1px solid rgba(10,34,20,.18);border-left:4px solid var(--bv-gold);border-radius:12px;padding:.85rem 1rem}
#mr .vbox>summary{cursor:pointer;font-weight:600;color:var(--bv-green)}
#mr .vbox .vgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,12.5rem),1fr));gap:.9rem 1rem;width:100%;margin-top:.9rem}
#mr .vbox .vgrid label{display:flex;flex-direction:column;gap:.35rem;min-width:0;max-width:100%;margin:0;font-size:.85rem;color:var(--bv-green)}
#mr .vbox .vgrid select,#mr .vbox .vgrid input{box-sizing:border-box;width:100%;max-width:100%;min-width:0;padding:.6rem .7rem;font:inherit;color:var(--bv-green);background:#fff;border:1px solid rgba(10,34,20,.28);border-radius:8px;text-overflow:ellipsis}
#mr .vbox .vgrid select:focus,#mr .vbox .vgrid input:focus{outline:2px solid var(--bv-gold);outline-offset:1px}
#mr .vmsg:not(:empty){margin:.8rem 0 0;padding:.6rem .8rem;border-left:4px solid;border-radius:8px;font-size:.88rem;line-height:1.4;overflow-wrap:anywhere}
#mr .vmsg.ok{background:rgba(10,34,20,.07);border-color:var(--bv-green);color:var(--bv-green)}
#mr .vmsg.warn{background:rgba(212,175,55,.18);border-color:var(--bv-gold);color:#5c4a08}
#mr .vmsg.err{background:rgba(160,40,30,.08);border-color:#a02820;color:#8a2a22}
#sum .vdisc,#sum .vdisc b{color:var(--bv-green)}
#sum .vmsg.ok{margin:.8rem 0 0;padding:.6rem .8rem;border-left:4px solid var(--bv-green,#0A2214);border-radius:8px;background:rgba(10,34,20,.07);color:#0A2214;font-size:.88rem;line-height:1.4}
</style>
<?php
$rooms = $pdo->query('SELECT id,name,type,rate,base_cap,max_cap,image FROM rooms WHERE active=1 ORDER BY id')->fetchAll(); ?>
<section class="flowhero">
    <div class="wrap">
        <p class="steps"><b data-t>1 Reservation</b><span>›</span><span data-t>2 Payment</span></p>
        <h1<?= scdt($pdo, 'make_title', 'Let’s plan your Bella Vista experience.') ?>><?= scx($pdo, 'make_title', 'Let’s plan your Bella Vista experience.') ?></h1>
        <p<?= scdt($pdo, 'make_intro', 'Choose your room and dates. You will upload your 50% downpayment proof on the next page.') ?>><?= scp($pdo, 'make_intro', 'Choose your room and dates. You will upload your 50% downpayment proof on the next page.') ?></p>
    </div>
</section>
<section id="make" class="wrap flowbody">
    <p><a class="btn gold sm" href="reserve.php" data-t>← Back to Check availability</a></p>
    <div class="mrgrid">
        <form id="mr" class="card mrform" novalidate autocomplete="off" data-rooms='<?= htmlspecialchars(json_encode($rooms), ENT_QUOTES) ?>'>
            <h2 data-t>Reservation information</h2>
            <label class="full"><span><span data-t>Accommodation / Room</span> <span class="err">*</span></span><select name="room" required></select></label>
            <label><span><span data-t>Check-in</span> <span class="err">*</span></span><input type="date" name="ci" required></label>
            <label><span><span data-t>Check-out</span> <span class="err">*</span></span><input type="date" name="co" required></label>
            <label class="full"><span><span data-t>Number of guests</span> <span class="err">*</span></span><input type="number" name="pax" min="1" max="40" value="2" required></label>
            <details class="full vbox" id="vbox">
                <summary data-t>Have a voucher? (optional)</summary>
                <div class="vgrid">
                    <label><span data-t>Your vouchers</span><select name="vsel"><option value="" data-t>None</option></select></label>
                    <label><span data-t>Voucher code</span><input name="voucher" placeholder="VCH-12" maxlength="20" spellcheck="false" autocapitalize="characters"></label>
                </div>
                <p id="vmsg" class="mu" aria-live="polite"></p>
            </details>
            <label class="chk full"><input type="checkbox" name="agree" id="agree" value="1" aria-required="true"><span><span data-t>I agree to the</span> <a href="#" id="tcLink" data-t>terms and conditions</a> <span class="err">*</span></span></label>
            <p id="smsg" class="err full" aria-live="polite"></p>
            <button class="btn full" id="reserveBtn" type="submit" data-t>Continue to payment</button>
        </form>
        <aside class="card sumcard" aria-live="polite">
            <div class="rimg sumimg" id="sumimg" hidden></div>
            <h2 data-t>Your reservation summary</h2>
            <div id="sum"></div>
        </aside>
    </div>
</section>
<dialog id="tc">
    <h3 data-t>Terms and conditions</h3>
    <ol>
        <?php /* the same policies as policies.php (Admin > Website content: policy_N_title, policy_N_text); POLICIES holds the defaults */
        foreach (POLICIES as $i => [$pTitle, $pText]):
            $pt = sc($pdo, 'policy_' . ($i + 1) . '_title', $pTitle);
            $px = sc($pdo, 'policy_' . ($i + 1) . '_text', $pText); ?>
        <li<?= $pt === $pTitle && $px === $pText ? ' data-t' : '' ?>><?= htmlspecialchars($pt . ': ' . $px, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ol>
    <div class="row"><button class="btn gold" id="tcAgree" type="button" data-t>I agree</button><button class="btn ghost" id="cancelTc" type="button" data-t>Close</button></div>
</dialog>
<?php include 'foot.php'; ?>

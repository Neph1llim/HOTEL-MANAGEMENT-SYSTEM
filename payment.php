<?php require 'config.php';
$ref = $_GET['ref'] ?? '';
if (empty($_SESSION['gid'])) {
    header('Location: login.php?next=' . urlencode('payment.php?ref=' . $ref));
    exit;
}
$s = $pdo->prepare('SELECT r.*,m.name room FROM reservations r JOIN rooms m ON m.id=r.room_id WHERE r.ref=? AND r.guest_id=?');
$s->execute([$ref, $_SESSION['gid']]);
$r = $s->fetch();
$pending = false;
$rej = null;
if ($r) {
    $s = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE reservation_id=? AND status="pending"');
    $s->execute([$r['id']]);
    $pending = (bool) $s->fetchColumn();
    $s = $pdo->prepare('SELECT MAX(created_at) FROM payments WHERE reservation_id=? AND status="rejected"');
    $s->execute([$r['id']]);
    $rej = $s->fetchColumn();
}
$e = fn($v) => htmlspecialchars((string) $v);
/* back button returns to the reservation form with the same room, dates and guests filled in */
$back = 'make-reservation.php' . ($r ? '?' . http_build_query(['room' => $r['room_id'], 'ci' => $r['checkin'], 'co' => $r['checkout'], 'pax' => $r['pax']]) : '');
$bodyClass = 'flow';
include 'head.php'; ?>
<section class="flowhero">
    <div class="wrap">
        <p class="steps"><span data-t>1 Reservation</span><span>›</span><b data-t>2 Payment</b></p>
        <h1<?= scdt($pdo, 'payment_title', 'Secure your reservation request.') ?>><?= scx($pdo, 'payment_title', 'Secure your reservation request.') ?></h1>
        <p<?= scdt($pdo, 'payment_intro', 'Pay the 50% downpayment, then upload your proof of payment so the hotel can verify it.') ?>><?= scp($pdo, 'payment_intro', 'Pay the 50% downpayment, then upload your proof of payment so the hotel can verify it.') ?></p>
    </div>
</section>
<section class="wrap flowbody narrowflow">
    <p class="paytop"><a class="btn gold sm" href="<?= $e($back) ?>" data-t>← Back to reservation</a></p>
<?php if (!$r): ?>
    <div class="callout err"><b data-t>Reservation not found.</b> <a href="make-reservation.php" data-t>Make a new reservation</a></div>
<?php elseif ($r['status'] == 'cancelled'): ?>
    <div class="callout err"><b data-t>This reservation was cancelled, so it can no longer be paid.</b> <a href="make-reservation.php" data-t>Make a new reservation</a></div>
<?php elseif ($r['status'] != 'pending'): ?>
    <div class="callout ok"><b data-t>This reservation is already paid and confirmed.</b></div>
    <p class="payactions"><a class="btn" href="reservations.php" data-t>View my reservations</a></p>
<?php else:
    $exp = date('M j, g:i A', strtotime(max($r['created_at'], (string) $rej)) + HOLD_HOURS * 3600); ?>
    <div class="card paycard pay">
        <h2 data-t>Submit your 50% downpayment proof</h2>
        <?php if (!$pending): ?>
        <form class="pf form payform" data-ref="<?= $e($r['ref']) ?>" novalidate>
        <?php endif; ?>
        <div class="paygrid full">
            <div class="qrbox">
                <img class="qr" src="<?= scurl($pdo, 'payment_qr', 'assets/img/payment-qr.png') ?>" alt="Hotel payment QR code">
                <p class="mu"><small data-t>Scan with GCash or your banking app.</small></p>
            </div>
            <div class="callouts">
                <div class="callout info">
                    <b data-t>Reservation</b> <?= $e($r['ref']) ?><br>
                    <?= $e($r['room']) ?> · <?= $e($r['checkin']) ?> → <?= $e($r['checkout']) ?> · <?= (int) $r['pax'] ?> <span data-t>Guests</span><br>
                    <span data-t>Total</span> <?= peso($r['total']) ?> · <b><span data-t>Downpayment</span> <?= peso($r['downpayment']) ?></b>
                </div>
                <?php if ($rej): ?><div class="callout err" data-t>Your last proof was rejected. Please upload a clear proof of payment.</div><?php endif; ?>
                <?php if ($pending): ?>
                    <div class="callout warn"><span data-t>Your payment is already waiting to be verified.</span></div>
                <?php else: ?>
                    <div class="callout warn"><span data-t>Pay before</span> <?= $e($exp) ?> <span data-t>or the room will be released.</span></div>
                    <div class="amtrow">
                        <label><span><span data-t>Amount paid</span> <span class="err">*</span></span><input type="number" name="amount" step="0.01" min="0.01" value="<?= $e($r['downpayment']) ?>" required></label>
                        <label><span><span data-t>Proof of payment(PNG/JPEG, 3MB max)</span> <span class="err">*</span></span><input type="file" name="proof" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required></label>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!$pending): ?>
            <label class="full"><span><span data-t>Reference number / GCash transaction reference</span> <span class="err">*</span></span><span class="mask"><input name="ref_no" placeholder="XXXXXXXXXXXXXXXXXXXX" minlength="10" maxlength="20" autocomplete="off" required><span class="ghost" aria-hidden="true"></span></span></label>
            <button class="btn full" data-t>Submit payment</button>
        </form>
        <p class="err"></p>
        <?php else: ?>
        <p class="payactions"><a class="btn" href="reservations.php" data-t>View my reservations</a></p>
        <?php endif; ?>
    </div>
<?php endif; ?>
</section>
<style>
/* reference number: the X's stay in the box and each typed character takes the place of one */
.mask{position:relative;display:grid}
.mask input{width:100%;min-width:0}
.ghost{position:absolute;overflow:hidden;white-space:pre;pointer-events:none;color:var(--mu);opacity:.55}
.ghost i{visibility:hidden;font-style:normal}
/* amount paid and proof of payment share one row, 2/5 and 3/5; they stack on small phones */
.amtrow{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,3fr);gap:.8rem;align-items:end}
.amtrow input{width:100%;min-width:0;height:3rem}
@media(max-width:520px){.amtrow{grid-template-columns:minmax(0,1fr)}}
</style>
<script>
(() => {
  const i = document.querySelector('.mask input');
  if (!i) return; /* no payment form on this view */
  const g = i.nextElementSibling, full = i.placeholder, typed = document.createElement('i'), rest = document.createElement('span'), line = document.createElement('div');
  i.placeholder = ''; /* the overlay replaces it */
  line.append(typed, rest); g.append(line);
  const draw = () => {
    typed.textContent = i.value; rest.textContent = full.slice(i.value.length);
    line.style.transform = `translateX(${-i.scrollLeft}px)`
  };
  const place = () => { /* sit exactly over the input's text area */
    const c = getComputedStyle(i), px = k => parseFloat(c[k]);
    Object.assign(g.style, {
      font: c.font, letterSpacing: c.letterSpacing,
      left: px('borderLeftWidth') + px('paddingLeft') + 'px', right: px('borderRightWidth') + px('paddingRight') + 'px',
      top: '50%', translate: '0 -50%'
    });
    draw()
  };
  ['input', 'scroll', 'keyup', 'click', 'blur'].forEach(n => i.addEventListener(n, () => requestAnimationFrame(draw)));
  addEventListener('resize', place); addEventListener('load', place); place()
})();
</script>
<?php include 'foot.php'; ?>

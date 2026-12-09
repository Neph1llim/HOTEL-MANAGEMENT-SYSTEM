<?php require 'config.php';
$bodyClass = 'flow';
include 'head.php'; ?>
<section class="wrap pagehead">
    <p class="eyebrow" data-t>Terms and conditions</p>
    <h1<?= scdt($pdo, 'policies_title', 'Policies') ?>><?= scx($pdo, 'policies_title', 'Policies') ?></h1>
    <p class="lead"<?= scdt($pdo, 'policies_intro', 'Please read these terms before you reserve. By booking with Bella Vista you agree to them.') ?>><?= scp($pdo, 'policies_intro', 'Please read these terms before you reserve. By booking with Bella Vista you agree to them.') ?></p>
</section>
<section class="wrap policies">
    <div class="card stayinfo"><b data-t>Check-in and check-out</b><p><span data-t>Check-in</span> <?= scx($pdo, 'checkin_time', '2:00 PM') ?> &middot; <span data-t>Check-out</span> <?= scx($pdo, 'checkout_time', '12:00 NN') ?></p></div>
    <ol class="plist">
        <?php
        /* each policy's title and text are editable (Admin > Website content: policy_N_title, policy_N_text); these are the defaults */
        $policies = [
            1 => ['Downpayment', 'A downpayment secures your reservation. The balance is paid at check-in.'],
            2 => ['Cancellation', 'Cancellations less than 3 days before check-in are non-refundable.'],
            3 => ['Damage', 'Guests are billed for any damage or loss to hotel property, furniture or fixtures.'],
            4 => ['No smoking', 'Smoking inside guest rooms is prohibited. Violations are fined ₱2,000.'],
            5 => ['Quiet hours', 'Keep noise low after 10:00 PM around the accommodation areas.'],
        ];
        foreach ($policies as $n => [$pTitle, $pText]): ?>
            <li><span class="pnum"><?= $n ?></span><div><h3<?= scdt($pdo, "policy_{$n}_title", $pTitle) ?>><?= scx($pdo, "policy_{$n}_title", $pTitle) ?></h3><p<?= scdt($pdo, "policy_{$n}_text", $pText) ?>><?= scp($pdo, "policy_{$n}_text", $pText) ?></p></div></li>
        <?php endforeach; ?>
    </ol>
</section>
<?php include 'foot.php'; ?>

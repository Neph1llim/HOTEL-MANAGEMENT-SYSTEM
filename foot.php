<?php
/* editable contact details (Admin > Website content). The call links keep their old numbers until a number is edited, then follow the edited text. */
$fMob = sc($pdo, 'contact_mobile', '+63 985 216 6073');
$fLand = sc($pdo, 'contact_phone', '(043) 724-7433');
$fTel = fn($v, $def, $old) => htmlspecialchars($v === $def ? $old : 'tel:' . preg_replace('/[^\d+]/', '', $v), ENT_QUOTES, 'UTF-8');
$fMail = sc($pdo, 'contact_email', 'info@bellavistahotel.com');
?><footer class="foot">
    <div class="foot-in">
        <div class="fcol fabout">
            <div class="foot-brand"><img class="foot-logo" src="<?= scurl($pdo, 'logo', 'assets/img/logo.png') ?>" alt="Bella Vista Hotel &amp; Events Place" width="86" height="76">
            <p class="foot-name">Bella Vista<small>Hotel &amp; Events Place</small></p></div>
            <p class="foot-desc"<?= scdt($pdo, 'footer_tagline', 'A quiet eco-chic retreat for families, travelers and celebrations.') ?>><?= scx($pdo, 'footer_tagline', 'A quiet eco-chic retreat for families, travelers and celebrations.') ?></p>
            <p class="foot-loc"<?= scdt($pdo, 'contact_address', 'Foothills of the mountains, Philippines') ?>><?= scx($pdo, 'contact_address', 'Foothills of the mountains, Philippines') ?></p>
        </div>

        <address class="fcol fcontact">
            <h3 class="fh" data-t>Contact us</h3>
            <div class="fc">
                <span class="fc-label" data-t>Mobile</span>
                <a href="<?= $fTel($fMob, '+63 985 216 6073', 'tel:+639000000001') ?>"><?= htmlspecialchars($fMob, ENT_QUOTES, 'UTF-8') ?></a>

            </div>
            <div class="fc">
                <span class="fc-label" data-t>Landline</span>
                <a href="<?= $fTel($fLand, '(043) 724-7433', 'tel:+63200000001') ?>"><?= htmlspecialchars($fLand, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
            <div class="fc">
                <span class="fc-label" data-t>Email</span>
                <a href="mailto:<?= htmlspecialchars($fMail, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fMail, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </address>

        <div class="fcol finfo">
            <h3 class="fh" data-t>Visit us</h3>
            <p<?= scdt($pdo, 'office_hours', 'Open Monday to Sunday') ?>><?= scx($pdo, 'office_hours', 'Open Monday to Sunday') ?></p>
            <p><span data-t>Check-in</span> <?= scx($pdo, 'checkin_time', '2:00 PM') ?></p>
            <p><span data-t>Check-out</span> <?= scx($pdo, 'checkout_time', '12:00 NN') ?></p>
            <p class="foot-links"></p>
        </div>
    </div>
</footer>
<script src="assets/app.js"></script>
</body>

</html>

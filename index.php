<?php require 'config.php';
/* editable text and images (Admin > Website content): each default below is what this page showed before anything was edited */
$D = [
    'home_hero_title' => 'Rest at the foot of the mountains',
    'home_hero_text' => 'A quiet eco-chic retreat for families, travelers and celebrations.',
    'home_about_title' => 'A quiet retreat at the foot of the mountains',
    'home_about_text' => 'Bella Vista Hotel & Events Place is a premier eco-chic boutique hotel and events destination at the scenic foothills of the mountains. It offers a tranquil, elegant and exclusive retreat for families, tourists and corporate clients, away from the hustle and bustle of the city.',
    'home_history_title' => 'From family resthouse to boutique hotel',
    'home_history_text' => 'Established in 2021, Bella Vista began as an exclusive family-owned resthouse. Growing demand for intimate celebrations and restful getaways turned it into a boutique hotel and events venue, known for warm Filipino hospitality, picturesque views and top-tier service.',
    'home_rooms_title' => 'Rooms and event hall',
    'home_room_standard_text' => '₱1,000 extra for a 3rd guest',
    'home_room_family_text' => 'Covers up to 5 guests',
    'home_room_hall_text' => '₱500 per guest beyond 30, up to 40',
    'checkin_time' => '2:00 PM',
    'checkout_time' => '12:00 NN',
    'home_about_image' => 'assets/img/about.png',
    'home_history_image' => 'assets/img/Hotel.png',
];
$T = fn($k) => scx($pdo, $k, $D[$k]);   // escaped text
$P = fn($k) => scp($pdo, $k, $D[$k]);   // escaped text with line breaks
$A = fn($k) => scdt($pdo, $k, $D[$k]);  // ' data-t' only while the text is the default
$U = fn($k) => scurl($pdo, $k, $D[$k]); // escaped image path
include 'head.php';
$rate = [];
foreach ($pdo->query('SELECT type,MIN(rate) r FROM rooms WHERE active=1 GROUP BY type')->fetchAll() as $x)
    $rate[$x['type']] = number_format($x['r']); ?>
<section class="hero" data-morph="hero">
    <div class="hero-bg" aria-hidden="true"><i class="blob a"></i><i class="blob b"></i><i class="ring"></i><i class="mtn m1"></i><i class="mtn m2"></i></div>
    <div class="hero-in">
        <p class="hero-eyebrow" data-t>Hotel &amp; Events Place</p>
        <h1<?= $A('home_hero_title') ?>><?= $T('home_hero_title') ?></h1>
        <p class="hero-sub"<?= $A('home_hero_text') ?>><?= $P('home_hero_text') ?></p>
        <a class="btn gold" href="reserve.php" data-t>Book now</a>
    </div>
</section>
<section id="about-us" class="creamband" data-morph="band">
    <div class="wrap altblock">
        <div class="alttext" data-morph="text">
            <p class="eyebrow" data-t>About us</p>
            <h2<?= $A('home_about_title') ?>><?= $T('home_about_title') ?></h2>
            <p<?= $A('home_about_text') ?>><?= $P('home_about_text') ?></p>
            <a class="btn ghost sm" href="rooms.php" data-t>See our rooms</a>
        </div>
        <div class="photo" data-morph="photo" role="img" aria-label="Bella Vista Hotel" style="background-image:url('<?= $U('home_about_image') ?>'),linear-gradient(135deg,var(--emerald),var(--gold-lo))"></div>
    </div>
    <div id="history" class="wrap altblock rev">
        <div class="alttext" data-morph="text">
            <p class="eyebrow" data-t>Our history</p>
            <h2<?= $A('home_history_title') ?>><?= $T('home_history_title') ?></h2>
            <p<?= $A('home_history_text') ?>><?= $P('home_history_text') ?></p>
            <a class="btn ghost sm" href="reserve.php" data-t>Book your stay</a>
        </div>
        <div class="photo" data-morph="photo" role="img" aria-label="Bella Vista through the years" style="background-image:url('<?= $U('home_history_image') ?>'),url(assets/img/g2.png),linear-gradient(135deg,var(--acc),var(--pri))"></div>
    </div>
</section>
<section id="rooms" class="wrap">
    <h2<?= $A('home_rooms_title') ?> data-morph="text"><?= $T('home_rooms_title') ?></h2>
    <div class="grid">
        <?php if (isset($rate['standard'])): ?>
            <article class="card" data-morph="card" data-o="0">
                <h3 data-t>Standard Rooms</h3>
                <p><span data-t>2 to 3 guests</span> · ₱<?= $rate['standard'] ?> <span data-t>per night</span></p>
                <p class="mu"<?= $A('home_room_standard_text') ?>><?= $P('home_room_standard_text') ?></p>
            </article><?php endif;
        if (isset($rate['family'])): ?>
            <article class="card" data-morph="card" data-o="1">
                <h3 data-t>Family Rooms</h3>
                <p><span data-t>4 to 5 guests</span> · ₱<?= $rate['family'] ?> <span data-t>per night</span></p>
                <p class="mu"<?= $A('home_room_family_text') ?>><?= $P('home_room_family_text') ?></p>
            </article><?php endif;
        if (isset($rate['hall'])): ?>
            <article class="card" data-morph="card" data-o="2">
                <h3 data-t>Event Hall</h3>
                <p><span data-t>Up to 30 guests</span> · ₱<?= $rate['hall'] ?> <span data-t>per night</span></p>
                <p class="mu"<?= $A('home_room_hall_text') ?>><?= $P('home_room_hall_text') ?></p>
            </article><?php endif; ?>
    </div>
    <p><a class="btn ghost" href="rooms.php" data-t>See rooms</a></p>
</section>
<section class="wrap">
    <h2 data-t data-morph="text">Gallery</h2>
    <div class="gal">
        <?php
        $gallery = [1 => 'assets/img/Hotel-Lounge.png', 2 => 'assets/img/pool.png', 3 => 'assets/img/event-hall.png'];
        foreach ($gallery as $n => $image) {
            echo "<div data-morph=\"tile\" data-o=\"" . ($n - 1) . "\" style=\"background-image:url('" . scurl($pdo, "home_gallery_$n", $image) . "'),linear-gradient(135deg,var(--emerald),var(--gold-lo))\"></div>";
        }
        ?>
    </div>
    <p><a class="btn ghost" href="gallery.php" data-t>View gallery</a></p>
</section>
<section id="book" class="bookband" data-morph="panel">
    <h2 data-t>Book your stay</h2>
    <p class="mu"><span data-t>Check-in</span> <?= $T('checkin_time') ?> &middot; <span data-t>Check-out</span> <?= $T('checkout_time') ?></p>
    <form id="qb" class="form" data-fade action="reserve.php" method="get"><label><span data-t>Check-in</span><input type="date"
                name="ci" required></label><label><span data-t>Check-out</span><input type="date" name="co"
                required></label>
        <label><span data-t>Guests</span><input type="number" name="pax" min="1" max="40" value="2"
                required></label><button class="btn gold" data-t>Check availability</button>
    </form>
    <p class="mu"><span data-t>Downpayment, cancellation and house rules are in our</span> <a href="policies.php" data-t>Policies</a>.</p>
 </section>
<?php include 'foot.php'; ?>
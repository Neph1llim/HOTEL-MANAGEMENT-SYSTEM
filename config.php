<?php
session_start();
date_default_timezone_set('Asia/Manila');
$pdo = new PDO('mysql:host=localhost;dbname=bellavista;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+08:00'"]);
/* rooms can be deleted from Admin > Rooms & Rates; a room with booking history is hidden (deleted=1) instead of erased. Adds the column on databases made before this feature. */
if (!$pdo->query("SHOW COLUMNS FROM rooms LIKE 'deleted'")->fetch())
   $pdo->exec('ALTER TABLE rooms ADD deleted TINYINT DEFAULT 0');
/* ---------- admin roles (Admin > Super admin) ----------
   admins.role   : 'admin' (daily work) or 'superadmin' (also manages the admin accounts).
   admins.active : 0 blocks the login without deleting the account (a deactivated admin is also signed out on their next request).
   Both columns are added to databases made before this feature. The default "admin" account becomes the first super admin, but only while no super admin exists yet. */
if (!$pdo->query("SHOW COLUMNS FROM admins LIKE 'role'")->fetch())
   $pdo->exec("ALTER TABLE admins ADD role ENUM('admin','superadmin') NOT NULL DEFAULT 'admin' AFTER pass");
if (!$pdo->query("SHOW COLUMNS FROM admins LIKE 'active'")->fetch())
   $pdo->exec('ALTER TABLE admins ADD active TINYINT NOT NULL DEFAULT 1 AFTER role');
if (!$pdo->query('SELECT COUNT(*) c FROM admins')->fetch()['c'])
   $pdo->prepare('INSERT INTO admins(username,pass,role) VALUES("admin",?,"superadmin")')->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
if (!$pdo->query("SELECT 1 FROM admins WHERE role='superadmin' LIMIT 1")->fetch())
   $pdo->exec("UPDATE admins SET role='superadmin' WHERE username='admin'");
/* change_logs (Admin > Reports > Change logs, Admin > Super admin): area also takes 'admin' (admin accounts), 'deletion' (deletion requests) and 'content' (website content). Creates the table on databases that never had it. */
if (!$pdo->query("SHOW TABLES LIKE 'change_logs'")->fetch())
   $pdo->exec("CREATE TABLE change_logs (id INT AUTO_INCREMENT PRIMARY KEY, admin VARCHAR(80) NOT NULL, area ENUM('room','reward','reward_type','points','password','admin','deletion','content') NOT NULL, item VARCHAR(80) NOT NULL, summary VARCHAR(500) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (created_at), INDEX (area))");
elseif (strpos($pdo->query("SHOW COLUMNS FROM change_logs LIKE 'area'")->fetch()['Type'], "'content'") === false)
   $pdo->exec("ALTER TABLE change_logs MODIFY area ENUM('room','reward','reward_type','points','password','admin','deletion','content') NOT NULL");
/* deletion_requests: an admin asks to delete old reservations or payments by month range; a super admin approves or rejects (Admin > Super admin). */
if (!$pdo->query("SHOW TABLES LIKE 'deletion_requests'")->fetch())
   $pdo->exec("CREATE TABLE deletion_requests (id INT AUTO_INCREMENT PRIMARY KEY, target ENUM('reservations','payments') NOT NULL, from_month CHAR(7) NOT NULL, to_month CHAR(7) NOT NULL, requested_by VARCHAR(80) NOT NULL, record_count INT NOT NULL DEFAULT 0, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', reviewed_by VARCHAR(80) NULL, reviewed_at DATETIME NULL, note VARCHAR(255) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (status), INDEX (created_at))");
/* site_content: the editable website text and images (super admin). Only changed keys have a row; every other key shows its default (see siteKeys() and sc() below). */
if (!$pdo->query("SHOW TABLES LIKE 'site_content'")->fetch())
   $pdo->exec('CREATE TABLE site_content (k VARCHAR(60) PRIMARY KEY, v TEXT, updated_by VARCHAR(80) NULL, updated_at DATETIME NULL)');
/* ---------- rewards: settings + wheel prizes (edited in Admin > Rewards) ----------
   settings      : key/value pairs. points_percent = % of a completed stay's total that is awarded as points.
   wheel_prizes  : one row per wheel reward. chance = probability in percent (enabled rewards add up to 100).
                   kind: the code of a reward type (table reward_types, managed in Admin > Rewards). Every type does one of:
                   pct (discount voucher, uses pct) | free_room (free nights in one room or room type, uses room_id/room_type + nights) | vip (VIP status, pct = its discount on every booking) | free_food (a food voucher).
   Both tables are created (and filled with the original defaults) the first time any page is opened on an older database. */
if (!$pdo->query("SHOW TABLES LIKE 'settings'")->fetch()) {
   $pdo->exec('CREATE TABLE settings (k VARCHAR(40) PRIMARY KEY, v VARCHAR(255))');
   $pdo->exec("INSERT INTO settings(k,v) VALUES('points_percent','1')");
}
if (!$pdo->query("SHOW TABLES LIKE 'wheel_prizes'")->fetch()) {
   $pdo->exec("CREATE TABLE wheel_prizes (id INT AUTO_INCREMENT PRIMARY KEY, label VARCHAR(60), kind VARCHAR(20), pct INT DEFAULT 0, room_id INT NULL, room_type VARCHAR(10) NULL, nights TINYINT DEFAULT 2, chance DECIMAL(5,2) DEFAULT 0, active TINYINT DEFAULT 1)");
   $pdo->exec("INSERT INTO wheel_prizes(label,kind,pct,room_type,nights,chance,active) VALUES
      ('20% discount voucher','pct',20,NULL,2,50,1),('50% discount voucher','pct',50,NULL,2,30,1),('75% discount voucher + meal stubs','pct',75,NULL,2,12.5,1),
      ('Free Standard Room, 2 nights','free_room',0,'standard',2,5,1),('Free Family Room, 2 nights','free_room',0,'family',2,2.4,1),('VIP status (5% off every booking)','vip',5,NULL,2,0.1,1)");
}
/* reward types (Admin > Rewards > Reward types). A type is a named kind of reward; what it DOES is its base:
   pct = discount voucher | free_room = free nights in a room | vip = VIP status | free_food = free food voucher. The built-in types cannot be deleted.
   The old separate "Free Standard Room" and "Free Family Room" kinds are one "Free room stay" type now: the room (a specific room,
   any Standard room, any Family room, or any room) and the number of nights are set on each reward and copied onto the voucher a guest wins. */
if (!$pdo->query("SHOW TABLES LIKE 'reward_types'")->fetch()) {
   $pdo->exec('CREATE TABLE reward_types (code VARCHAR(20) PRIMARY KEY, label VARCHAR(60), base VARCHAR(10), builtin TINYINT DEFAULT 0)');
   $pdo->exec("INSERT INTO reward_types(code,label,base,builtin) VALUES ('pct','Discount voucher (% off)','pct',1),('free_room','Free room stay','free_room',1),('vip','VIP status','vip',1),('free_food','Free food','free_food',1)");
}
/* "Free food" is a built-in reward type too (a meal or food perk the guest claims at the front desk). Added to databases made before it existed. */
if (!$pdo->query("SELECT 1 FROM reward_types WHERE code='free_food'")->fetch())
   $pdo->exec("INSERT INTO reward_types(code,label,base,builtin) VALUES ('free_food','Free food','free_food',1)");
/* the VIP discount is no longer fixed at 5%: it is the discount number on the VIP status reward in Admin > Rewards (kept in settings.vip_percent so VIP guests keep it
   even if that reward is switched off or removed from the wheel). First run on an older database: keep 5% and give the VIP reward that number. */
if (!$pdo->query("SELECT 1 FROM settings WHERE k='vip_percent'")->fetch()) {
   $pdo->exec("INSERT INTO settings(k,v) VALUES('vip_percent','5')");
   $pdo->exec("UPDATE wheel_prizes SET pct=5 WHERE pct=0 AND kind IN (SELECT code FROM reward_types WHERE base='vip')");
   $pdo->exec("UPDATE reward_types SET label='VIP status' WHERE code='vip' AND label='VIP status (5% off every booking)'");
}
foreach (['wheel_prizes', 'vouchers'] as $tb)
   if (!$pdo->query("SHOW COLUMNS FROM $tb LIKE 'nights'")->fetch())
      $pdo->exec("ALTER TABLE $tb ADD room_id INT NULL, ADD room_type VARCHAR(10) NULL, ADD nights TINYINT DEFAULT 2");
if ($pdo->query("SELECT 1 FROM wheel_prizes WHERE kind IN ('free_standard','free_family') UNION ALL SELECT 1 FROM vouchers WHERE kind IN ('free_standard','free_family') LIMIT 1")->fetch())
   foreach (['standard', 'family'] as $ty)
      foreach (['wheel_prizes', 'vouchers'] as $tb)
         $pdo->exec("UPDATE $tb SET kind='free_room', room_type='$ty', nights=2 WHERE kind='free_$ty'");
const PRIZE_BASES = ['pct', 'free_room', 'vip', 'free_food'];   // what a reward type can do
const MAX_FREE_NIGHTS = 30;                         // most free nights one free-room reward can give
const MAX_WHEEL = 8;   // most rewards that can be enabled on the wheel at once, so the labels stay readable
/* percent of a completed stay's total that is awarded as points (Admin > Rewards) */
function pointsPercent($pdo)
{
   $v = $pdo->query("SELECT v FROM settings WHERE k='points_percent'")->fetch();
   return $v ? max(0, min(100, (float) $v['v'])) : 1.0;
}
/* % off every booking for VIP guests (Admin > Rewards > the VIP status reward) */
function vipPercent($pdo)
{
   $v = $pdo->query("SELECT v FROM settings WHERE k='vip_percent'")->fetch();
   return $v ? max(0, min(100, (float) $v['v'])) : 5.0;
}
/* 12.5 -> "12.5", 50.00 -> "50" */
function pctText($n)
{
   return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
}
/* the rewards currently on the wheel, in wheel order. The wheel in assets/app.js draws them in this same order. */
function wheelPrizes($pdo)
{
   /* base = what the reward does (from its type); the wheel and the voucher use the base, so they never depend on a type that is renamed or deleted later */
   return $pdo->query('SELECT p.id,p.label,p.kind,COALESCE(t.base,p.kind) base,p.pct,p.room_id,p.room_type,p.nights,p.chance FROM wheel_prizes p LEFT JOIN reward_types t ON t.code=p.kind WHERE p.active=1 ORDER BY p.id')->fetchAll();
}
function rewardTypes($pdo)
{
   return $pdo->query('SELECT code,label,base,builtin FROM reward_types ORDER BY builtin DESC, label')->fetchAll();
}
/* what a free-room voucher covers, in words: "Room A", "any Family room", "any Standard or Family room" */
function voucherScope($pdo, $v)
{
   if (!empty($v['room_id'])) {
      $s = $pdo->prepare('SELECT name FROM rooms WHERE id=? AND deleted=0');
      $s->execute([$v['room_id']]);
      $n = $s->fetchColumn();
      return $n !== false ? $n : 'a room that is no longer available';
   }
   return !empty($v['room_type']) ? 'any ' . ucfirst($v['room_type']) . ' room' : 'any Standard or Family room';
}
/* ---------- editable website content (super admin: content_get, content_save, content_image, content_reset in api.php) ----------
   site_content keeps only what an admin changed: k = key, v = the text or the image path (uploads/site-*), updated_by / updated_at = the last change.
   A key with no row (or an empty value) shows its default. siteKeys() is the registry of every editable key, grouped by page:
   key => page, label, type, max (max characters, 0 for images), default.
   type: text (one line) | textarea (several lines) | email | image (saved under uploads/, default under assets/img/).
   The defaults are what the pages showed before anything was edited: keep them in sync with the pages. Pages read a value with sc($pdo, 'key'). */
/* default photo files, titles and captions of the Gallery page, and the default policies, in page order: [file in assets/img, title, caption] and [title, text] */
const GALLERY = [
      ['room-a.png', 'Standard Room', 'A standard hotel room with a comfortable bed, simple furnishings, a cozy atmosphere, and natural lighting from the windows.'],
      ['fr1.png', 'Family Room with Twin Beds', 'A spacious-looking guest room arranged with twin beds, framed wall art, and a seating area by the window.'],
      ['event-hall.png', 'Event Hall Setup', 'An event space arranged with round dining tables, chairs, and a decorated ceiling.'],
      ['Dine-In-Area.png', 'Indoor Dining Area', 'A dining room with tables, chairs, warm lighting, and greenery throughout the interior.'],
      ['pool.png', 'Swimming Pool', 'An outdoor swimming pool bordered by loungers, greenery, and the hotel grounds.'],
      ['entrance-event-hall.jpeg', 'Event Hall Entrance', 'An elegant event hall entrance with refined décor and a spacious layout, creating a welcoming first impression for guests.'],
      ['Hotel.png', 'Hotel Exterior', 'An exterior view of the hotel building, with landscaped grounds and an illuminated pool area.'],
      ['Hotel-Lounge.png', 'Hotel Facility', 'A welcoming hotel lounge with comfortable seating, warm lighting, and a relaxed atmosphere for guests to unwind.'],
      ['about.png', 'Hotel Interior', 'A bright and orderly hallway leading to the guest rooms, offering guests a pleasant and comfortable passage throughout the hotel.']
   ];
const POLICIES = [
      ['Downpayment', 'A downpayment secures your reservation. The balance is paid at check-in.'],
      ['Cancellation', 'Cancellations less than 3 days before check-in are non-refundable.'],
      ['Damage', 'Guests are billed for any damage or loss to hotel property, furniture or fixtures.'],
      ['No smoking', 'Smoking inside guest rooms is prohibited. Violations are fined ₱2,000.'],
      ['Quiet hours', 'Keep noise low after 10:00 PM around the accommodation areas.']
   ];
function siteKeys()
{
   static $k = null;
   if ($k !== null)
      return $k;
   $k = [];
   $add = function ($key, $page, $label, $type, $max, $def) use (&$k) {
      $k[$key] = ['page' => $page, 'label' => $label, 'type' => $type, 'max' => $max, 'default' => $def];
   };
   /* Home */
   $add('home_hero_title', 'Home', 'Hero title', 'text', 80, 'Rest at the foot of the mountains');
   $add('home_hero_text', 'Home', 'Hero text', 'textarea', 300, 'A quiet eco-chic retreat for families, travelers and celebrations.');
   $add('home_about_title', 'Home', 'About title', 'text', 80, 'A quiet retreat at the foot of the mountains');
   $add('home_about_text', 'Home', 'About text', 'textarea', 1200, 'Bella Vista Hotel & Events Place is a premier eco-chic boutique hotel and events destination at the scenic foothills of the mountains. It offers a tranquil, elegant and exclusive retreat for families, tourists and corporate clients, away from the hustle and bustle of the city.');
   $add('home_history_title', 'Home', 'History title', 'text', 80, 'From family resthouse to boutique hotel');
   $add('home_history_text', 'Home', 'History text', 'textarea', 1500, 'Established in 2021, Bella Vista began as an exclusive family-owned resthouse. Growing demand for intimate celebrations and restful getaways turned it into a boutique hotel and events venue, known for warm Filipino hospitality, picturesque views and top-tier service.');
   $add('home_rooms_title', 'Home', 'Rooms section title', 'text', 80, 'Rooms and event hall');
   $add('home_rooms_intro', 'Home', 'Rooms section intro', 'textarea', 300, 'Pick the room that fits your group.');
   $add('home_room_standard_text', 'Home', 'Standard rooms card text', 'textarea', 300, '₱1,000 extra for a 3rd guest');
   $add('home_room_family_text', 'Home', 'Family rooms card text', 'textarea', 300, 'Covers up to 5 guests');
   $add('home_room_hall_text', 'Home', 'Event Hall card text', 'textarea', 300, '₱500 per guest beyond 30, up to 40');
   $add('home_about_image', 'Home', 'About us photo', 'image', 0, 'assets/img/about.png');
   $add('home_history_image', 'Home', 'Our history photo', 'image', 0, 'assets/img/Hotel.png');
   foreach (['Hotel-Lounge', 'pool', 'event-hall'] as $i => $img)
      $add('home_gallery_' . ($i + 1), 'Home', 'Gallery image ' . ($i + 1), 'image', 0, "assets/img/$img.png");
   /* Rooms (only the heading and intro; the rooms, their photos and rates are edited in Admin > Rooms & Rates) */
   $add('rooms_title', 'Rooms', 'Page title', 'text', 80, 'Rooms and event hall');
   $add('rooms_intro', 'Rooms', 'Page intro', 'textarea', 300, 'Find the right space for a restful stay, a family getaway, or your next special gathering.');
   /* Gallery: every photo has its image, title and caption (gallery_img_N, gallery_img_N_title, gallery_img_N_caption) */
   $add('gallery_title', 'Gallery', 'Page title', 'text', 80, 'Our Gallery');
   $add('gallery_intro', 'Gallery', 'Page intro', 'textarea', 300, 'Take a closer look at our rooms, gathering spaces, and hotel surroundings. We look forward to welcoming you to Bella Vista.');
   foreach (GALLERY as $i => [$img, $ttl, $cap]) {
      $n = $i + 1;
      $add("gallery_img_$n", 'Gallery', "Photo $n", 'image', 0, "assets/img/$img");
      $add("gallery_img_{$n}_title", 'Gallery', "Photo $n title", 'text', 80, $ttl);
      $add("gallery_img_{$n}_caption", 'Gallery', "Photo $n caption", 'textarea', 300, $cap);
   }
   /* Policies: the page shows these numbered policies, each with a title and a text (policy_N_title, policy_N_text) */
   $add('policies_title', 'Policies', 'Page title', 'text', 80, 'Policies');
   $add('policies_intro', 'Policies', 'Page intro', 'textarea', 300, 'Please read these terms before you reserve. By booking with Bella Vista you agree to them.');
   foreach (POLICIES as $i => [$ttl, $txt]) {
      $n = $i + 1;
      $add("policy_{$n}_title", 'Policies', "Policy $n title", 'text', 60, $ttl);
      $add("policy_{$n}_text", 'Policies', "Policy $n text", 'textarea', 500, $txt);
   }
   /* Header & Footer */
   $add('contact_phone', 'Header & Footer', 'Landline number', 'text', 40, '(043) 724-7433');
   $add('contact_mobile', 'Header & Footer', 'Mobile number', 'text', 40, '+63 985 216 6073');
   $add('contact_email', 'Header & Footer', 'Email', 'email', 100, 'info@bellavistahotel.com');
   $add('contact_address', 'Header & Footer', 'Address', 'text', 160, 'Foothills of the mountains, Philippines');
   $add('office_hours', 'Header & Footer', 'Front desk hours', 'text', 120, 'Open Monday to Sunday');
   $add('checkin_time', 'Header & Footer', 'Check-in time', 'text', 30, '2:00 PM');
   $add('checkout_time', 'Header & Footer', 'Check-out time', 'text', 30, '12:00 NN');
   $add('footer_tagline', 'Header & Footer', 'Footer tagline', 'text', 160, 'A quiet eco-chic retreat for families, travelers and celebrations.');
   /* Payment QR */
   $add('payment_qr', 'Payment QR', 'Payment QR code', 'image', 0, 'assets/img/payment-qr.png');
   $add('payment_qr_name', 'Payment QR', 'Account name', 'text', 60, 'Bella Vista Resort');
   $add('payment_qr_number', 'Payment QR', 'Account number', 'text', 40, '0917 123 4567');
   /* Login & Branding */
   $add('login_logo', 'Login & Branding', 'Login page logo', 'image', 0, 'assets/img/logo.png');
   $add('logo', 'Login & Branding', 'Logo', 'image', 0, 'assets/img/logo.png');
   $add('favicon', 'Login & Branding', 'Favicon', 'image', 0, 'assets/img/favicon.png');
   $add('login_title', 'Login & Branding', 'Login page: title', 'text', 80, 'Welcome to Bella Vista');
   $add('login_intro', 'Login & Branding', 'Login page: intro', 'text', 160, 'Log in to manage your reservations and rewards.');
   $add('register_title', 'Login & Branding', 'Create account: title', 'text', 80, 'Create an account');
   $add('reset_title', 'Login & Branding', 'Reset password: title', 'text', 80, 'Reset password');
   $add('reset_intro', 'Login & Branding', 'Reset password: intro', 'text', 160, 'Enter the name and email on your account.');
   /* Reserve & Payment (page headings and intros only) */
   $add('reserve_title', 'Reserve & Payment', 'Check availability page: title', 'text', 80, 'Book your stay');
   $add('reserve_subtitle', 'Reserve & Payment', 'Check availability page: subheading', 'text', 80, 'Check availability');
   $add('make_title', 'Reserve & Payment', 'Reservation page: title', 'text', 100, 'Let’s plan your Bella Vista experience.');
   $add('make_intro', 'Reserve & Payment', 'Reservation page: intro', 'textarea', 300, 'Choose your room and dates. You will upload your 50% downpayment proof on the next page.');
   $add('payment_title', 'Reserve & Payment', 'Payment page: title', 'text', 100, 'Secure your reservation request.');
   $add('payment_intro', 'Reserve & Payment', 'Payment page: intro', 'textarea', 300, 'Pay the 50% downpayment, then upload your proof of payment so the hotel can verify it.');
   /* Account & Rewards (page headings and intros only) */
   $add('account_title', 'Account & Rewards', 'Profile page: title', 'text', 80, 'My profile.');
   $add('account_heading', 'Account & Rewards', 'Profile page: form heading', 'text', 80, 'Customer profile');
   $add('reservations_title', 'Account & Rewards', 'My reservations page: title', 'text', 80, 'My reservations');
   $add('notifications_title', 'Account & Rewards', 'Notifications page: title', 'text', 80, 'Notifications');
   $add('rewards_title', 'Account & Rewards', 'Rewards page: title', 'text', 80, 'My points and rewards');
   $add('rewards_minigames_title', 'Account & Rewards', 'Rewards page: minigames heading', 'text', 80, 'Daily minigames');
   $add('rewards_vouchers_title', 'Account & Rewards', 'Rewards page: vouchers heading', 'text', 80, 'Your vouchers');
   $add('rewards_prizes_title', 'Account & Rewards', 'Rewards page: prizes heading', 'text', 80, 'What you can win');
   return $k;
}
/* every saved key => value, read once per request ($reload = true after a change) */
function siteContent($pdo, $reload = false)
{
   static $c = null;
   if ($c === null || $reload) {
      $c = [];
      foreach ($pdo->query('SELECT k,v FROM site_content')->fetchAll() as $x)
         $c[$x['k']] = $x['v'];
   }
   return $c;
}
/* the saved value of a content key, or its default ($default, else the one in siteKeys()). An image returns its uploads/ path, or the default assets/img path when nothing was uploaded (or the file is gone). */
function sc($pdo, $key, $default = null)
{
   $reg = siteKeys();
   if ($default === null)
      $default = $reg[$key]['default'] ?? '';
   $v = siteContent($pdo)[$key] ?? '';
   if ($v === '')
      return $default;
   if (($reg[$key]['type'] ?? '') === 'image' && !is_file(__DIR__ . '/' . $v))
      return $default;
   return $v;
}
/* page helpers: every one takes the default the page showed before anything was edited (null = the one in siteKeys()).
   scx = escaped one-line text; scp = escaped text that keeps line breaks; scurl = escaped image path for src / url();
   scdt = ' data-t' while the text is still the default (so the TL translation in app.js applies), nothing once a super admin edited it:
   app.js would otherwise replace an edited text by the old translation and squeeze its line breaks. */
function scx($pdo, $key, $default = null)
{
   return htmlspecialchars((string) sc($pdo, $key, $default), ENT_QUOTES, 'UTF-8');
}
function scp($pdo, $key, $default = null)
{
   return nl2br(scx($pdo, $key, $default), false);
}
function scdt($pdo, $key, $default = null)
{
   $d = $default ?? (siteKeys()[$key]['default'] ?? '');
   return sc($pdo, $key, $d) === $d ? ' data-t' : '';
}
function scurl($pdo, $key, $default = null)
{
   return htmlspecialchars(implode('/', array_map('rawurlencode', explode('/', (string) sc($pdo, $key, $default)))), ENT_QUOTES, 'UTF-8');
}
const SPIN_COST = 100;
const HOLD_HOURS = 24;   // an online reservation with no payment proof is released after this many hours
function j($d, $c = 200)
{
   http_response_code($c);
   header('Content-Type: application/json');
   echo json_encode($d);
   exit;
}
function peso($n)
{
   return '₱' . number_format((float) $n, 2);
}
function avail($pdo, $room, $ci, $co)
{
   $s = $pdo->prepare('SELECT COUNT(*) c FROM reservations WHERE room_id=? AND status IN("pending","approved") AND checkin<? AND checkout>?');
   $s->execute([$room, $co, $ci]);
   return !$s->fetch()['c'];
}
function quote($pdo, $rid, $ci, $co, $pax, $vid = null, $gid = null)
{
   $r = $pdo->prepare('SELECT * FROM rooms WHERE id=?');
   $r->execute([$rid]);
   $r = $r->fetch();
   $a = date_create($ci ?: 'x');
   $b = date_create($co ?: 'x');
   if (!$r || !$a || !$b)
      return ['error' => 'Invalid dates', 'fatal' => 1];
   if (!$r['active'])
      return ['error' => 'This room is not open for booking', 'fatal' => 1];
   $n = (int) $a->diff($b)->format('%r%a');
   if ($a < date_create('today'))
      return ['error' => 'Check-in cannot be in the past', 'fatal' => 1];
   if ($n < 1)
      return ['error' => 'Check-out must be at least 1 night after check-in (check-in 2:00 PM, check-out 12:00 NN)', 'fatal' => 1];
   if ($pax < 1 || $pax > $r['max_cap'])
      return ['error' => "Maximum capacity is {$r['max_cap']} guests"];
   /* extra-guest fee uses the room's standard capacity, so editing it in Admin > Rooms changes the price */
   $x = $r['type'] == 'standard' ? ($pax > $r['base_cap'] ? 1000 : 0) : ($r['type'] == 'hall' ? max(0, $pax - $r['base_cap']) * 500 : 0);
   $extra = $x * $n;
   $sub = $r['rate'] * $n;
   $d = 0;
   if ($vid) {
      $v = $pdo->prepare('SELECT * FROM vouchers WHERE id=? AND guest_id=? AND status="unused"');
      $v->execute([$vid, $gid]);
      $v = $v->fetch();
      if (!$v)
         return ['error' => 'Voucher not valid'];
      if ($v['kind'] == 'pct')
         $d = $sub * $v['pct'] / 100;
      elseif ($v['kind'] == 'free_room') {
         /* a free-room voucher is for ONE specific room, or any room of one type, or any Standard/Family room; and for a set number of nights */
         $ok = !empty($v['room_id']) ? (int) $v['room_id'] === (int) $r['id']
            : (!empty($v['room_type']) ? $v['room_type'] === $r['type'] : in_array($r['type'], ['standard', 'family'], true));
         if (!$ok)
            return ['error' => 'This voucher only applies to ' . voucherScope($pdo, $v)];
         $d = $r['rate'] * min($n, max(1, (int) $v['nights']));
      } elseif ($v['kind'] == 'free_' . $r['type'])   /* vouchers won before the two free-room kinds were merged */
         $d = $r['rate'] * min($n, 2);
      else
         return ['error' => 'Voucher does not apply to this room'];
   } elseif ($gid) {
      $s = $pdo->prepare('SELECT vip FROM guests WHERE id=?');
      $s->execute([$gid]);
      if ($s->fetch()['vip'])
         $d = $sub * vipPercent($pdo) / 100;
   }
   $t = $sub + $extra - $d;
   return ['nights' => $n, 'sub' => $sub, 'extra' => $extra, 'disc' => $d, 'total' => $t, 'down' => round($t / 2, 2)];
}
/* Guest self-cancel: only pending/approved reservations, up to the check-in day.
   Per the Terms & Conditions, cancelling less than 3 days before check-in is non-refundable. */
/* Bookings per room type for a date range [$from, $to): the "Occupancy by room type" bar graph (Admin analytics: the selected month;
   printable report: the report period). Standard rooms, family rooms and the Event Hall.
   bookings = approved + completed reservations with at least one night inside the range (a stay that crosses a month end counts in both months);
   nights = the nights of those stays that fall inside the range. */
function bookingsByType($pdo, $from, $to)
{
   $out = [];
   foreach (['standard', 'family', 'hall'] as $t)
      $out[$t] = ['type' => $t, 'bookings' => 0, 'nights' => 0];
   $q = $pdo->prepare("SELECT m.type,r.checkin,r.checkout FROM reservations r JOIN rooms m ON m.id=r.room_id WHERE r.status IN('approved','completed') AND r.checkin<? AND r.checkout>?");
   $q->execute([$to, $from]);
   foreach ($q->fetchAll() as $x) {
      $n = max(0, (int) round((min(strtotime($x['checkout']), strtotime($to)) - max(strtotime($x['checkin']), strtotime($from))) / 86400));
      if ($n && isset($out[$x['type']])) {
         $out[$x['type']]['bookings']++;
         $out[$x['type']]['nights'] += $n;
      }
   }
   return array_values($out);
}
function cancelInfo($r)
{
   $in = date_create($r['checkin']);
   $today = date_create('today');
   if (!in_array($r['status'], ['pending', 'approved']) || !$in || $in < $today)
      return ['ok' => false, 'refundable' => false];
   return ['ok' => true, 'refundable' => (int) $today->diff($in)->format('%r%a') >= 3];
}

/* ---------- payments, balance, notifications ---------- */
function paidSum($pdo, $rid)
{
   $s = $pdo->prepare('SELECT COALESCE(SUM(amount),0) s FROM payments WHERE reservation_id=? AND status="verified"');
   $s->execute([$rid]);
   return (float) $s->fetch()['s'];
}
/* what the guest still owes: total price minus every verified payment (downpayment + cash at check-in) */
function balanceDue($r, $paid)
{
   return max(0, round((float) $r['total'] - (float) $paid, 2));
}
/* in-system message shown on the guest's My Reservations page (walk-in guests without an account get none) */
function notify($pdo, $gid, $msg)
{
   $pdo->prepare('INSERT INTO notifications(guest_id,msg) SELECT id,? FROM guests WHERE id=? AND pass IS NOT NULL')->execute([$msg, $gid]);
}

/* Cancel a reservation inside the caller's transaction.
   $by: guest | admin | expired.  $refundable: true when money paid should come back.
   Verified payments on a refundable cancellation become "refund pending" for the admin to settle.
   The voucher is returned unless the guest forfeited a payment by cancelling late. */
function cancelRes($pdo, $r, $by, $refundable)
{
   $paid = paidSum($pdo, $r['id']);
   $refund = ($refundable && $paid > 0) ? $paid : 0;
   $pdo->prepare('UPDATE reservations SET status="cancelled",cancel_reason=?,cancelled_at=?,refund_status=?,refund_amount=? WHERE id=?')
      ->execute([$by, date('Y-m-d H:i:s'), $refund > 0 ? 'pending' : 'none', $refund, $r['id']]);
   if ($r['voucher_id'] && ($refundable || $paid <= 0))
      $pdo->prepare('UPDATE vouchers SET status="unused" WHERE id=? AND guest_id=?')->execute([$r['voucher_id'], $r['guest_id']]);
   $ref = $r['ref'];
   $rf = $refund > 0 ? ' Your refund of ' . peso($refund) . ' is pending. The hotel will contact you.' : '';
   if ($by == 'expired')
      $m = "Reservation $ref was cancelled because no payment was received within " . HOLD_HOURS . " hours. The room has been released.";
   elseif ($by == 'admin')
      $m = "Reservation $ref was cancelled by the hotel.$rf";
   else
      $m = "You cancelled reservation $ref." . ($refund > 0 ? $rf : ($paid > 0 ? ' Per the Terms & Conditions, the downpayment is non-refundable.' : ''));
   notify($pdo, $r['guest_id'], $m);
   return $refund;
}
/* Mark an approved reservation completed and award points (the % set in Admin > Rewards, 1% by default) of the total. Returns the points, or false if it was not approved. */
function completeStay($pdo, $id)
{
   $own = !$pdo->inTransaction();
   if ($own)
      $pdo->beginTransaction();
   $s = $pdo->prepare('SELECT * FROM reservations WHERE id=? FOR UPDATE');
   $s->execute([$id]);
   $r = $s->fetch();
   if (!$r || $r['status'] != 'approved') {
      if ($own)
         $pdo->rollBack();
      return false;
   }
   $pdo->prepare('UPDATE reservations SET status="completed" WHERE id=?')->execute([$id]);
   $pts = (int) floor(round($r['total'] * pointsPercent($pdo) / 100, 6));
   $pdo->prepare('UPDATE guests SET points=points+? WHERE id=?')->execute([$pts, $r['guest_id']]);
   notify($pdo, $r['guest_id'], "Thank you for staying with us! Reservation {$r['ref']} is completed and you earned $pts points.");
   if ($own)
      $pdo->commit();
   return $pts;
}

/* ---------- automatic rules (run on every request, so no cron job is needed) ----------
   1. An online reservation with no payment proof is cancelled HOLD_HOURS after it was made
      (or after its last rejected proof) and the room is released.
   2. An approved reservation becomes completed after check-out time (12:00 NN), and the points are awarded. */
function sweep($pdo)
{
   static $done = false;
   if ($done)
      return;
   $done = true;
   try {
      $cut = time() - HOLD_HOURS * 3600;
      $rows = $pdo->query('SELECT r.id,r.created_at,(SELECT MAX(p.created_at) FROM payments p WHERE p.reservation_id=r.id AND p.status="rejected") rej FROM reservations r WHERE r.status="pending" AND r.source="online" AND NOT EXISTS(SELECT 1 FROM payments p WHERE p.reservation_id=r.id AND p.status IN("pending","verified"))')->fetchAll();
      foreach ($rows as $x) {
         if (strtotime(max($x['created_at'], (string) $x['rej'])) > $cut)
            continue;
         $pdo->beginTransaction();
         $s = $pdo->prepare('SELECT * FROM reservations WHERE id=? FOR UPDATE');
         $s->execute([$x['id']]);
         $r = $s->fetch();
         $s = $pdo->prepare('SELECT COUNT(*) c FROM payments WHERE reservation_id=? AND status IN("pending","verified")');
         $s->execute([$x['id']]);
         if ($r && $r['status'] == 'pending' && !$s->fetch()['c'])
            cancelRes($pdo, $r, 'expired', true);
         $pdo->commit();
      }
      $last = date('H') >= 12 ? date('Y-m-d') : date('Y-m-d', strtotime('-1 day'));
      $s = $pdo->prepare('SELECT id FROM reservations WHERE status="approved" AND checkout<=?');
      $s->execute([$last]);
      foreach ($s->fetchAll() as $x)
         completeStay($pdo, $x['id']);
   } catch (Throwable $e) {
      if ($pdo->inTransaction())
         $pdo->rollBack();
      error_log('Bella Vista sweep: ' . $e->getMessage());
   }
}
sweep($pdo);

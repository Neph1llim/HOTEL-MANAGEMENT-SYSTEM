<?php require 'config.php';
include 'head.php'; ?>
<style>
/* availability calendar: clear, theme-proof highlight for check-in, check-out and every night in between */
#cal .day.inr { background: color-mix(in srgb, #D4AF37 32%, var(--sf)); border-color: #D4AF37; color: var(--tx) }
#cal .day.inr small { color: var(--tx) }
#cal .day.pick { background: linear-gradient(135deg, #E8C868, #D4AF37 55%, #B88E28); border-color: #B88E28; color: #0A2214; outline: 0; box-shadow: 0 6px 16px -8px rgba(212, 175, 55, .9) }
#cal .day.pick small { color: #0A2214 }
/* title row: heading left, room dropdown middle, room-type legend right */
.booktop { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); align-items: start; gap: 1rem }
.booktop h1 { grid-column: 1 / -1; margin: 0; font-size: clamp(2.2rem, 4.5vw, 3.2rem) }
.avail { grid-column: span 2 }
.avail h2 { margin-top: 0 }
.avail h2::after { content: ""; display: block; width: 56px; height: 2px; margin-top: .5rem; border-radius: 2px; background: var(--goldg) }
.avail p { margin-bottom: 0 }
.roomsel { min-width: 0; text-align: left }
.roomsel select { width: 100%; min-width: 0 }
@media (max-width: 800px) { .booktop { grid-template-columns: repeat(2, minmax(0, 1fr)) } }
/* one row of fields: check-in, check-out, guests, voucher */
#bf { grid-template-columns: repeat(4, minmax(0, 1fr)) }
@media (max-width: 800px) { #bf { grid-template-columns: repeat(2, minmax(0, 1fr)) } }
/* full-width calendar */
#availability .cal { max-width: none; width: 100%; gap: 8px }
#availability .day { min-height: clamp(3.6rem, 7vw, 5.2rem); font-size: .95rem }
#availability .day span { font-size: 1.05rem }
#availability .day small { font-size: .72rem }
#availability .dow { font-size: .8rem; padding: .3rem 0 }
/* room result tiles: always 3 per row, same size even when fewer than 3 are shown */
#results { grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: stretch }
#results .card { display: flex; flex-direction: column }
#results .card .btn { margin-top: auto; text-align: center }
@media (max-width: 900px) { #results { grid-template-columns: repeat(2, minmax(0, 1fr)) } }
@media (max-width: 560px) { #results { grid-template-columns: 1fr } }
#results > .mu, #results > .err { grid-column: 1 / -1 }
.calbar { margin: 1rem 0 .8rem }
.calbar b { font-size: 1.05rem; min-width: 8rem }
#book { padding-bottom: 0 }
#availability { padding-top: 0 }
#roomresults { scroll-margin-top: 6rem }
.vnote { margin: .8rem 0 0; padding: .6rem .9rem; color: #F5F2EB; background: #0A2214; border-left: 4px solid #D4AF37; border-radius: 8px }
/* legends box: two columns (Spaces | Dates) split by a thin gold divider */
.lgbox { display: grid; grid-template-columns: minmax(0, auto) minmax(0, auto); justify-content: start; padding: .65rem .8rem; color: #F5F2EB; background: #0F2E1C; border: 1px solid rgba(212, 175, 55, .35); border-radius: 12px; font-size: .74rem; line-height: 1.2 }
.lgcol { display: flex; flex-direction: column; align-items: flex-start; gap: .4rem; min-width: 0 }
.lgcol + .lgcol { margin-left: .9rem; padding-left: .9rem; border-left: 1px solid #D4AF37 }
.lgcol h3 { margin: 0 0 .15rem; color: #D4AF37; font-family: inherit; font-size: .62rem; font-weight: 700; line-height: 1; letter-spacing: .16em; text-transform: uppercase }
.lgcol p { display: flex; align-items: center; gap: .45rem; margin: 0 }
.lgbox .pill { padding: .2rem .7rem; border-radius: 999px; color: #0A2214; font-weight: 600; white-space: nowrap }
.lgbox .std { background: #D4AF37 }
.lgbox .fam { background: #F5F2EB }
.lgbox .hall { background: #E8908A }
.lgbox .sw { display: inline-grid; place-items: center; flex: none; min-width: 2.7rem; height: 1.25rem; padding: 0 .3rem; border: 1px solid; border-radius: 6px; font-size: .6rem; font-style: normal; font-weight: 700 }
.lgbox .sw.open { background: #1F5C3A; border-color: #3FA46A; color: #F5F2EB }
.lgbox .sw.part { background: #4A5320; border-color: #D4AF37; color: #F5F2EB }
.lgbox .sw.pick { background: linear-gradient(135deg, #E8C868, #D4AF37 55%, #B88E28); border-color: #B88E28 }
.lgbox .sw.full { background: repeating-linear-gradient(45deg, #6E2F3A 0 4px, #5A2630 4px 8px); border-color: #8C4552; color: #E9C9CE }
.lgbox .sw.past { background: transparent; border-style: dashed; border-color: rgba(245, 242, 235, .4) }
.lgbox .off { opacity: .5 }
@media (max-width: 800px) { .lgbox { grid-column: 1 / -1 } }
</style>
<section id="book" class="wrap">
    <div class="booktop">
        <h1<?= scdt($pdo, 'reserve_title', 'Book your stay') ?>><?= scx($pdo, 'reserve_title', 'Book your stay') ?></h1>
        <div class="avail">
            <h2<?= scdt($pdo, 'reserve_subtitle', 'Check availability') ?>><?= scx($pdo, 'reserve_subtitle', 'Check availability') ?></h2>
            <p class="mu"><span data-t>Check-in</span> <?= scx($pdo, 'checkin_time', '2:00 PM') ?> &middot; <span data-t>Check-out</span> <?= scx($pdo, 'checkout_time', '12:00 NN') ?></p>
        </div>
        <label class="roomsel"><span data-t>Room</span><select id="croom" aria-label="Room">
                <option value="" data-t>All rooms (rooms free)</option>
            </select></label>
        <div class="lgbox" role="group" aria-label="Legends">
            <div class="lgcol">
                <h3 data-t>Spaces</h3>
                <span class="pill std" data-t>Regular</span>
                <span class="pill fam" data-t>Family Room</span>
                <span class="pill hall" data-t>Event Hall</span>
            </div>
            <div class="lgcol">
                <h3 data-t>Dates</h3>
                <p><i class="sw open">7/7</i><span data-t>Available</span></p>
                <p><i class="sw part">5/7–6/7</i><span data-t>Limited</span></p>
                <p><i class="sw pick"></i><span data-t>Selected</span></p>
                <p title="Not selectable"><i class="sw full">0/7</i><span data-t>Full</span></p>
                <p class="off" title="Not selectable"><i class="sw past"></i><span data-t>Past</span></p>
            </div>
        </div>
    </div>
    <form id="bf" class="form"><label><span data-t>Check-in</span><input type="date" name="ci"
                required></label><label><span data-t>Check-out</span><input type="date" name="co" required></label>
        <label><span data-t>Guests</span><input type="number" name="pax" min="1" max="40" value="2" required></label>
        <label><span data-t>Voucher</span><select name="voucher">
                <option value="" data-t>None</option>
            </select></label>
    </form>
    <p id="vnote" class="vnote" aria-live="polite" hidden></p>
</section>
<section id="availability" class="wrap">
    <div class="calbar"><button type="button" class="btn ghost sm" id="cprev"
            aria-label="Previous month">&lsaquo;</button><b id="cmon"></b><button type="button" class="btn ghost sm"
            id="cnext" aria-label="Next month">&rsaquo;</button></div>
    <div id="cal" class="cal"></div>
    <p class="mu" id="csel" aria-live="polite"></p>
</section>
<section id="roomresults" class="wrap">
    <div id="results" class="grid"></div>
</section>
<?php include 'foot.php'; ?>

<?php
/* "Delete records" dialog, shared by Payments and Reservations. Set $delTarget = 'payments' or 'reservations' before requiring this file.
   It only sends a deletion REQUEST (api: del_preview, del_request, del_my_requests); a super admin approves or rejects it in the Super admin portal. */
$delT = (isset($delTarget) && $delTarget === 'reservations') ? 'reservations' : 'payments';
$delWhat = $delT === 'reservations'
    ? 'Completed reservations, and cancelled ones with no refund pending, created in this range. Their payments are deleted with them.'
    : 'Payments submitted in this range that belong to a completed reservation, or to a cancelled one with no refund pending.';
?>
<style>
    /* Delete records dialog, scoped to #dld */
    #dld{border:1px solid color-mix(in srgb,var(--gold) 55%,var(--ln));border-radius:20px;padding:0;width:min(580px,94vw);max-width:none;max-height:90vh;max-height:90dvh;background:var(--sf);color:var(--tx);box-shadow:0 30px 80px -20px rgba(4,14,8,.6);overflow:hidden}
    #dld[open]{display:flex;flex-direction:column}
    #dld .dl-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;background:var(--forest-d);color:var(--ivory);border-bottom:2px solid var(--gold)}
    #dld .dl-head h3{margin:0;font-size:1.1rem;color:inherit}
    #dld .dl-x{background:none;border:0;color:inherit;font-size:1.6rem;line-height:1;cursor:pointer;padding:0 4px}
    #dld .dl-x:disabled{opacity:.4;cursor:not-allowed}
    #dld .dl-body{padding:18px 20px 20px;overflow-y:auto;overscroll-behavior:contain}
    #dld .dl-note{margin:0 0 14px;padding:10px 12px;border-left:4px solid var(--gold);background:color-mix(in srgb,var(--gold) 14%,transparent);border-radius:6px;font-size:.92rem;line-height:1.45}
    #dld .dl-what{margin:0 0 14px;font-size:.88rem;color:var(--mu)}
    #dld .dl-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    #dld .dl-grid fieldset{border:1px solid var(--ln);border-radius:10px;padding:8px 10px 10px;margin:0;min-width:0}
    #dld .dl-grid legend{font-size:.8rem;font-weight:600;padding:0 6px}
    #dld .dl-grid .row{display:flex;gap:8px}
    #dld .dl-grid select{flex:1;min-width:0;padding:7px 8px;border:1px solid var(--ln);border-radius:8px;background:var(--sf);color:var(--tx);font:inherit}
    #dld .dl-count{margin:14px 0 2px;font-size:1.05rem;font-weight:600;min-height:1.4em}
    #dld .dl-sub{margin:0 0 8px;font-size:.85rem;color:var(--mu);min-height:1.2em}
    #dld .dl-err{margin:6px 0;color:var(--err);font-size:.9rem;min-height:1.1em}
    #dld .dl-ok{margin:6px 0;color:var(--ok);font-size:.9rem}
    #dld .dl-actions,#dld .dl-conf .row{display:flex;gap:10px;flex-wrap:wrap}
    #dld .dl-conf{margin-top:10px;padding:12px;border:1px solid var(--err);border-radius:10px;background:color-mix(in srgb,var(--err) 8%,transparent)}
    #dld .dl-conf p{margin:0 0 10px;font-size:.92rem;line-height:1.45}
    #dld h4{margin:22px 0 8px;padding-top:14px;border-top:1px solid var(--ln);font-size:1rem}
    #dld .dl-list{display:grid;gap:8px;max-height:240px;overflow-y:auto;overscroll-behavior:contain;padding-right:2px}
    #dld .dl-item{border:1px solid var(--ln);border-radius:10px;padding:9px 11px;font-size:.88rem;line-height:1.4}
    #dld .dl-item .top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
    #dld .dl-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.78rem;font-weight:600;text-transform:capitalize}
    #dld .dl-pill.pending{background:color-mix(in srgb,var(--gold) 25%,transparent);color:var(--acc-tx)}
    #dld .dl-pill.approved{background:color-mix(in srgb,var(--ok) 18%,transparent);color:var(--ok)}
    #dld .dl-pill.rejected{background:color-mix(in srgb,var(--err) 16%,transparent);color:var(--err)}
    #dld .dl-item .meta{color:var(--mu);margin-top:3px}
    #dld .dl-item .why{margin-top:4px}
    @media (max-width:520px){#dld .dl-grid{grid-template-columns:1fr}}
</style>
<dialog id="dld" aria-labelledby="dldtitle">
    <div class="dl-head">
        <h3 id="dldtitle">Delete <?= $delT ?></h3>
        <button type="button" class="dl-x" id="dldx" aria-label="Close">&times;</button>
    </div>
    <div class="dl-body">
        <p class="dl-note"><strong>Nothing is deleted from here.</strong> This only sends a deletion request. The records stay exactly as they are until a super admin approves the request.</p>
        <p class="dl-what"><?= htmlspecialchars($delWhat) ?></p>
        <div class="dl-grid">
            <fieldset><legend>From</legend><div class="row">
                <select id="dldfm" aria-label="From month"></select>
                <select id="dldfy" aria-label="From year"></select>
            </div></fieldset>
            <fieldset><legend>To</legend><div class="row">
                <select id="dldtm" aria-label="To month"></select>
                <select id="dldty" aria-label="To year"></select>
            </div></fieldset>
        </div>
        <p class="dl-count" id="dldcount" aria-live="polite"></p>
        <p class="dl-sub" id="dldskip"></p>
        <p class="dl-err" id="dlderr" role="alert"></p>
        <p class="dl-ok" id="dldok" role="status" hidden></p>
        <div class="dl-actions" id="dldact">
            <button type="button" class="btn" id="dldsend" disabled>Send deletion request</button>
            <button type="button" class="btn ghost" id="dldclose">Close</button>
        </div>
        <div class="dl-conf" id="dldconf" hidden>
            <p id="dldconfmsg"></p>
            <div class="row">
                <button type="button" class="btn ghost danger" id="dldyes">Yes, send request</button>
                <button type="button" class="btn ghost" id="dldback">Go back</button>
            </div>
        </div>
        <h4>My deletion requests</h4>
        <div class="dl-list" id="dldlist" aria-live="polite"></div>
    </div>
</dialog>
<script>
    (function () {
        var T = '<?= $delT ?>', d = document.getElementById('dld'), openBtn = document.getElementById('delbtn');
        if (!d || !openBtn) return;
        var $ = function (id) { return document.getElementById(id) };
        var MN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        var busy = false, seq = 0, cur = null;
        var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] }) };
        var pad = function (n) { return String(n).padStart(2, '0') };
        var mlabel = function (m) { return MN[+m.slice(5) - 1].slice(0, 3) + ' ' + m.slice(0, 4) };
        var plural = function (n) { return n + ' ' + (n == 1 ? T.slice(0, -1) : T) };
        var post = async function (a, data) {
            var b = new URLSearchParams(); b.append('a', a);
            for (var k in (data || {})) b.append(k, data[k]);
            try { var x = await fetch('api.php', { method: 'POST', body: b, credentials: 'same-origin' }); return await x.json() }
            catch (_) { return { error: 'Could not reach the server. Please try again.' } }
        };

        /* month + year dropdowns (this year and the 9 before it) */
        var now = new Date(), Y = now.getFullYear();
        MN.forEach(function (n, i) { ['dldfm', 'dldtm'].forEach(function (id) { var o = document.createElement('option'); o.value = pad(i + 1); o.textContent = n; $(id).appendChild(o) }) });
        for (var y = Y; y > Y - 10; y--) ['dldfy', 'dldty'].forEach(function (id) { var o = document.createElement('option'); o.value = y; o.textContent = y; $(id).appendChild(o) });
        var prev = new Date(Y, now.getMonth() - 1, 1);   /* default range = last month */
        var setDefaults = function () {
            $('dldfm').value = $('dldtm').value = pad(prev.getMonth() + 1);
            $('dldfy').value = $('dldty').value = String(prev.getFullYear());
        };
        var from = function () { return $('dldfy').value + '-' + $('dldfm').value };
        var to = function () { return $('dldty').value + '-' + $('dldtm').value };

        var showConfirm = function (on) { $('dldconf').hidden = !on; $('dldact').hidden = on };
        var lock = function (on) {
            busy = on;
            ['dldsend', 'dldclose', 'dldx', 'dldyes', 'dldback', 'dldfm', 'dldfy', 'dldtm', 'dldty'].forEach(function (id) { $(id).disabled = on });
            if (!on) $('dldsend').disabled = !cur;
        };

        /* live count of matching records */
        var preview = async function () {
            var f = from(), t = to(), my = ++seq; cur = null; showConfirm(false);
            $('dldsend').disabled = true; $('dldok').hidden = true; $('dlderr').textContent = ''; $('dldskip').textContent = '';
            if (f > t) { $('dldcount').textContent = ''; $('dlderr').textContent = 'The From month must not be after the To month.'; return }
            $('dldcount').textContent = 'Counting records…';
            var r = await post('del_preview', { target: T, from: f, to: t });
            if (my !== seq) return;   /* a newer change replaced this one */
            if (r.error) { $('dldcount').textContent = ''; $('dlderr').textContent = r.error; return }
            var range = f == t ? mlabel(f) : mlabel(f) + ' to ' + mlabel(t);
            if (!r.eligible) {
                $('dldcount').textContent = 'No ' + T + ' can be deleted in ' + range + '.';
                $('dldskip').textContent = r.found ? r.found + ' found, but none are completed or cancelled with the refund settled.' : '';
                return
            }
            cur = { f: f, t: t, n: r.eligible, range: range };
            $('dldcount').textContent = plural(r.eligible) + (T == 'reservations' ? ' (and their payments)' : '') + ' match ' + range + '.';
            $('dldskip').textContent = r.skipped ? r.skipped + ' more in this range are not eligible and will be left alone (not completed, or cancelled with a refund pending).' : '';
            $('dldsend').disabled = false;
        };

        /* my requests, with status and the reason */
        var drawList = function (rows) {
            rows = (rows || []).filter(function (q) { return q.target == T });
            if (!rows.length) { $('dldlist').innerHTML = '<p class="dl-sub">You have not sent any deletion requests for ' + T + ' yet.</p>'; return }
            $('dldlist').innerHTML = rows.map(function (q) {
                var range = q.from_month == q.to_month ? mlabel(q.from_month) : mlabel(q.from_month) + ' to ' + mlabel(q.to_month), line;
                if (q.status == 'pending') line = 'Waiting for a super admin. Nothing has been deleted yet.';
                else if (q.status == 'approved') line = 'Approved by ' + esc(q.reviewed_by || 'a super admin') + (q.reviewed_at ? ' on ' + esc(q.reviewed_at) : '') + '.' + (q.note ? ' ' + esc(q.note) + '.' : '');
                else line = 'Rejected by ' + esc(q.reviewed_by || 'a super admin') + (q.reviewed_at ? ' on ' + esc(q.reviewed_at) : '') + '. Reason: ' + (q.note ? esc(q.note) : 'no reason given') + '. Nothing was deleted.';
                var count = q.status == 'approved' ? q.record_count + ' deleted' : q.record_count + ' requested';
                return '<div class="dl-item"><div class="top"><strong>#' + q.id + ' · ' + esc(range) + '</strong><span class="dl-pill ' + esc(q.status) + '">' + esc(q.status) + '</span></div>' +
                    '<div class="meta">' + count + ' · sent ' + esc(q.created_at) + '</div><div class="why">' + line + '</div></div>'
            }).join('')
        };
        var loadList = async function () {
            var r = await post('del_my_requests');
            if (r.error) { $('dldlist').innerHTML = '<p class="dl-err">' + esc(r.error) + '</p>'; return }
            drawList(r.rows)
        };

        /* open / close (not while a request is running) */
        var close = function () { if (!busy) d.close() };
        openBtn.addEventListener('click', function () {
            setDefaults(); $('dldok').hidden = true; $('dlderr').textContent = ''; showConfirm(false);
            d.showModal(); preview(); loadList()
        });
        $('dldx').onclick = $('dldclose').onclick = close;
        d.addEventListener('cancel', function (e) { if (busy) e.preventDefault() });   /* Esc */
        d.addEventListener('click', function (e) { var r = d.getBoundingClientRect(); if (e.target === d && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom)) close() });
        ['dldfm', 'dldfy', 'dldtm', 'dldty'].forEach(function (id) { $(id).addEventListener('change', preview) });

        /* confirm step, then send */
        $('dldsend').onclick = function () {
            if (!cur || busy) return;
            $('dldconfmsg').innerHTML = 'Send a request to delete <strong>' + esc(plural(cur.n)) + '</strong> from <strong>' + esc(cur.range) + '</strong>? ' +
                'This only asks for permission. <strong>Nothing is deleted until a super admin approves it.</strong>';
            showConfirm(true); $('dldyes').focus()
        };
        $('dldback').onclick = function () { showConfirm(false) };
        $('dldyes').onclick = async function () {
            if (!cur || busy) return;
            var c = cur; lock(true); $('dlderr').textContent = ''; $('dldok').hidden = true;
            var r = await post('del_request', { target: T, from: c.f, to: c.t });
            lock(false); showConfirm(false);
            if (r.error) { $('dlderr').textContent = r.error; preview(); return }
            await preview(); loadList();
            $('dldok').textContent = 'Request #' + r.id + ' sent for ' + plural(r.eligible) + '. Nothing is deleted until a super admin approves it.'; $('dldok').hidden = false
        };
    })();
</script>

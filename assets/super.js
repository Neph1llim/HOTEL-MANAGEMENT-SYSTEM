/* Super admin page (admin-super.php). Loaded after assets/app.js, which provides $, $$, esc, peso and post. */
(() => {
    const acts = h => h ? `<div class="acts">${h}</div>` : '';
    /* on the shared admin layout (#af = sign-in form from admin-top.php) assets/admin.js is on the same page and owns
       the logout button, the change-password form and the 15 s refresh, so this file must not bind them a second time */
    const shared = !!$('#af');

    /* logout: sign-in lives only on admin.php */
    const lo = $('#logout');
    if (lo && !shared) lo.onclick = async () => { await post('logout'); location.replace('admin.php') };

    /* change password (Change password page) */
    if ($('#pwf') && !shared) {
        const pf = $('#pwf'), pmsg = $('#pwmsg'), pbtn = $('.btn', pf);
        const say = (t, ok) => { pmsg.textContent = t; pmsg.className = 'pwmsg ' + (ok ? 'ok' : 'err') };
        $$('input', pf).forEach(i => i.addEventListener('input', () => { if (pmsg.classList.contains('err')) say('') }));
        pf.onsubmit = async e => {
            e.preventDefault(); say('');
            const cur = pf.cur.value, nw = pf.new.value, cf = pf.confirm.value;
            /* same rules as the server, so the common mistakes are caught without a round trip (the server still checks everything) */
            const bad = !cur ? ['Enter your current password.', pf.cur]
                : nw.length < 8 ? ['The new password must be at least 8 characters.', pf.new]
                : nw == cur ? ['The new password must be different from your current password.', pf.new]
                : nw != cf ? ['The new password and its confirmation do not match.', pf.confirm] : null;
            if (bad) { say(bad[0]); bad[1].focus(); return }
            pbtn.disabled = true; pf.setAttribute('aria-busy', 'true');
            const r = await post('admin_pass', { cur, new: nw, confirm: cf });
            pbtn.disabled = false; pf.removeAttribute('aria-busy');
            if (r.error) { say(r.error); return }
            pf.reset(); say('Password changed. Use your new password the next time you sign in.', true)
        };
    }

    /* super admin page (admin-super.php): admin accounts + destructive-action history.
       This is only a view over the super_* actions; the server refuses every one of them for anyone who is not a super admin. */
    if ($('#sa')) {
        const ROLEL = { admin: 'Admin', superadmin: 'Super admin' };
        const AREAL = { room: 'Room', reward: 'Reward', reward_type: 'Reward type', points: 'Points rate', password: 'Password', admin: 'Admin account', deletion: 'Deletion request' };
        let ADM = [], ME = 0, accSig = '', logSig = '', pwId = 0, saBusy = false;
        const saMsg = (t, ok) => { const m = $('#samsg'); m.className = 'sa-msg ' + (ok ? 'ok' : 'err'); m.textContent = t || '' };
        /* the only active super admin: the server refuses to demote, deactivate or delete it, so the buttons are off */
        const lastSuper = a => a.role == 'superadmin' && +a.active && ADM.filter(x => x.role == 'superadmin' && +x.active).length < 2;
        const drawAcc = () => {
            const sig = JSON.stringify([ADM, ME]); if (sig == accSig) return; accSig = sig;
            $('#sat').innerHTML = '<thead><tr><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>' + (ADM.map(a => {
                const me = a.id == ME, on = +a.active, to = a.role == 'superadmin' ? 'admin' : 'superadmin', off = lastSuper(a) ? ' disabled title="The last active super admin cannot be changed"' : '';
                const h = me ? '<small class="mu">This is you. Use the Change password tab for your own password.</small>' :
                    `<button class="btn sm ghost" type="button" data-sapw="${a.id}">Reset password</button>` +
                    `<button class="btn sm ghost" type="button" data-sarole="${a.id}" data-to="${to}"${off}>${to == 'superadmin' ? 'Make super admin' : 'Make admin'}</button>` +
                    `<button class="btn sm ghost" type="button" data-saact="${a.id}" data-on="${on ? 0 : 1}"${off}>${on ? 'Deactivate' : 'Reactivate'}</button>` +
                    `<button class="btn sm ghost danger" type="button" data-sadel="${a.id}"${off}>Delete</button>`;
                return `<tr><td>${esc(a.username)}${me ? ' <span class="tag">you</span>' : ''}</td><td><span class="tag sarole ${esc(a.role)}">${ROLEL[a.role] || esc(a.role)}</span></td><td><span class="s ${on ? 'approved' : 'cancelled'}">${on ? 'Active' : 'Deactivated'}</span></td><td>${acts(h)}</td></tr>`
            }).join('') || '<tr><td colspan="4" class="mu">No accounts</td></tr>') + '</tbody>'
        };
        const drawLog = rows => {
            const kind = $('#sahf').kind.value;
            $('#salog').innerHTML = '<thead><tr><th>Date</th><th>Admin</th><th>Area</th><th>Item</th><th>What happened</th></tr></thead><tbody>' +
                (rows.map(x => `<tr><td class="nw">${esc(x.created_at)}</td><td>${esc(x.admin)}</td><td><span class="tag">${esc(AREAL[x.area] || x.area)}</span></td><td>${esc(x.item)}</td><td class="wrapok">${esc(x.summary)}</td></tr>`).join('') ||
                    `<tr><td colspan="5" class="mu">${$('#sahf').q.value || $('#sahf').area.value ? 'Nothing matches your search or filter' : kind ? 'No destructive actions logged yet' : 'No changes logged yet'}</td></tr>`) + '</tbody>'
        };
        const loadSuper = async (force, boot) => {
            let l, h, d;
            try { [l, h, d] = await Promise.all([post('super_list'), post('super_history', Object.fromEntries(new FormData($('#sahf')))), post('super_del_list')]) }
            catch (_) { if (boot) location.replace('admin.php'); return }
            /* not a signed-in super admin (error / 401 / 403): back to the sign-in on admin.php */
            if (l.error && (boot || l.error == 'Login required')) { location.replace('admin.php'); return }
            if (l.error || h.error || d.error) { saMsg(l.error || h.error || d.error); return }
            ME = l.me; ADM = l.admins; drawAcc(); DEL = { pending: d.pending || [], history: d.history || [] }; drawDel();
            const sig = JSON.stringify(h.rows); if (force || sig != logSig) { logSig = sig; drawLog(h.rows) }
        };
        window.loadSuper = loadSuper;
        const call = async (act, d, done) => {
            if (saBusy) return; saBusy = true; let r;
            try { r = await post(act, d) } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            saBusy = false; saMsg(r.error || done, !r.error); loadSuper(true); return r
        };
        /* ---- deletion requests: super_del_list / super_del_approve / super_del_reject ----
           Nothing is deleted until Approve is confirmed; the server re-counts and deletes in one transaction. */
        const MSH = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const mlab = m => `${MSH[+m.slice(5) - 1]} ${m.slice(0, 4)}`;
        const drange = q => q.from_month == q.to_month ? mlab(q.from_month) : `${mlab(q.from_month)} to ${mlab(q.to_month)}`;
        const dwhat = (q, n) => `${n} ${q.target == 'payments' ? 'payment' : 'reservation'}${n == 1 ? '' : 's'}`;
        const dtarget = q => q.target == 'payments' ? 'Payments' : 'Reservations';
        const dlist = q => [['Request', '#' + q.id], ['Requested by', q.requested_by], ['Target', dtarget(q)], ['Month range', drange(q)], ['Records requested', dwhat(q, +q.record_count)]]
            .map(([k, v]) => `<div><dt>${k}</dt><dd>${esc(v)}</dd></div>`).join('');
        let DEL = { pending: [], history: [] }, delSig = '', dBusy = false, dCur = null, dSeq = 0, dOk = false;
        const dMsg = (t, ok) => { const m = $('#sadmsg'); m.className = 'sa-msg ' + (ok ? 'ok' : 'err'); m.textContent = t || '' };
        const setBadge = n => $$('[data-del-badge]').forEach(b => { b.textContent = n; b.hidden = !n; b.setAttribute('aria-label', `${n} pending deletion request${n == 1 ? '' : 's'}`) });
        /* Pending-count badge on the "Admin management" sidebar link. The Deletion requests tab in admin-super.php carries
           its own [data-del-badge]; setBadge updates every one of them. */
        const ensureNav = () => {
            const a = document.querySelector('.side nav a[href^="admin-super.php"]');
            if (!a || a.querySelector('[data-del-badge]')) return;
            a.insertAdjacentHTML('beforeend', '<span class="nbadge" data-del-badge hidden>0</span>')
        };
        const drawDel = () => {
            const sig = JSON.stringify(DEL); setBadge(DEL.pending.length); if (sig == delSig) return; delSig = sig;
            $('#sadp').innerHTML = '<thead><tr><th>Requested by</th><th>Target</th><th>Month range</th><th>Records</th><th>Requested</th><th>Actions</th></tr></thead><tbody>' +
                (DEL.pending.map(q => `<tr><td>${esc(q.requested_by)}</td><td>${dtarget(q)}</td><td class="nw">${esc(drange(q))}</td><td>${+q.record_count}</td><td class="nw">${esc(q.created_at)}</td><td>${acts(
                    `<button class="btn sm ghost danger" type="button" data-sdap="${q.id}">Approve</button><button class="btn sm ghost" type="button" data-sdrj="${q.id}">Reject</button>`)}</td></tr>`).join('') ||
                    '<tr><td colspan="6" class="mu">No deletion requests are waiting.</td></tr>') + '</tbody>';
            $('#sadh').innerHTML = '<thead><tr><th>Request</th><th>Requested by</th><th>Target</th><th>Month range</th><th>Status</th><th>Reviewed</th><th>Result / reason</th></tr></thead><tbody>' +
                (DEL.history.map(q => {
                    const ok = q.status == 'approved';
                    return `<tr><td class="nw">#${q.id}</td><td>${esc(q.requested_by)}</td><td>${dtarget(q)}</td><td class="nw">${esc(drange(q))}</td>` +
                        `<td><span class="s ${ok ? 'approved' : 'cancelled'}">${ok ? 'Approved' : 'Rejected'}</span></td>` +
                        `<td class="nw">${esc(q.reviewed_by || '')}<br><small class="mu">${esc(q.reviewed_at || '')}</small></td>` +
                        `<td class="wrapok">${ok ? esc(q.note || dwhat(q, +q.record_count) + ' deleted') : 'Reason: ' + (q.note ? esc(q.note) : 'none given') + '. Nothing was deleted.'}</td></tr>`
                }).join('') || '<tr><td colspan="7" class="mu">No requests have been reviewed yet.</td></tr>') + '</tbody>'
        };
        ensureNav();
        const lockD = on => {
            dBusy = on; $('#saddx').disabled = on; $('#saddk').disabled = on; $('#saddok').disabled = on || !dOk; $('#sarx').disabled = on; $('#sarjk').disabled = on; $('#sarok').disabled = on
        };
        $('#sadp').onclick = async e => {
            const b = e.target.closest('button'); if (!b || b.disabled || dBusy) return;
            const q = DEL.pending.find(x => x.id == (b.dataset.sdap || b.dataset.sdrj)); if (!q) { loadSuper(true); return }
            dCur = q; dMsg('');
            if (b.dataset.sdap) {
                dOk = false; $('#saddok').disabled = true; $('#sadderr').textContent = ''; $('#saddc').className = 'dwarn';
                $('#saddi').innerHTML = dlist(q);
                $('#saddc').textContent = 'Counting the records that would be deleted…'; $('#sadd').showModal();
                const my = ++dSeq; let r; try { r = await post('del_preview', { target: q.target, from: q.from_month, to: q.to_month }) } catch (_) { r = { error: 1 } }
                if (my != dSeq || dCur !== q) return;
                const tail = q.target == 'reservations' ? ' and all of their payments' : '';
                if (r.error) { $('#saddc').textContent = `Could not recount just now. This will permanently delete up to ${dwhat(q, +q.record_count)}${tail}. The server re-counts when you approve. This cannot be undone.`; dOk = true }
                else if (!r.eligible) { $('#saddc').className = 'dwarn bad'; $('#saddc').textContent = 'No eligible records are left in this range, so there is nothing to delete. Reject this request instead.' }
                else {
                    $('#saddc').textContent = `This will permanently delete ${dwhat(q, r.eligible)}${tail}. This cannot be undone.` +
                        (r.skipped ? ` ${r.skipped} other record${r.skipped == 1 ? '' : 's'} in the range ${r.skipped == 1 ? 'is' : 'are'} not eligible and will be kept.` : '') +
                        (r.eligible != +q.record_count ? ` (The admin asked for ${q.record_count}; the number changed since the request.)` : ''); dOk = true
                }
                $('#saddok').disabled = !dOk; if (dOk) $('#saddok').focus()
            } else {
                $('#sarf').reset(); $('#sarerr').textContent = '';
                $('#sarji').innerHTML = dlist(q); $('#sarj').showModal()
            }
        };
        $('#saddx').onclick = $('#saddk').onclick = () => { if (!dBusy) $('#sadd').close() };
        $('#sarx').onclick = $('#sarjk').onclick = () => { if (!dBusy) $('#sarj').close() };
        ['#sadd', '#sarj'].forEach(k => $(k).addEventListener('cancel', e => { if (dBusy) e.preventDefault() }));   /* Esc */
        $('#sadd').addEventListener('close', () => { dSeq++; dCur = null });
        $('#sarj').addEventListener('close', () => { dCur = null });
        $('#sadf').onsubmit = async e => {
            e.preventDefault(); if (!dCur || dBusy || !dOk) return; const q = dCur; lockD(true); $('#sadderr').textContent = '';
            let r; try { r = await post('super_del_approve', { id: q.id }) } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            lockD(false);
            if (r.error) { $('#sadderr').textContent = r.error; loadSuper(true); return }
            $('#sadd').close();
            dMsg(`Request #${q.id} approved. Deleted ${q.target == 'payments' ? dwhat(q, r.payments) : dwhat(q, r.reservations) + ' and ' + r.payments + ' payment' + (r.payments == 1 ? '' : 's')}.` + (r.skipped ? ` ${r.skipped} not eligible, kept.` : ''), true);
            loadSuper(true)
        };
        $('#sarf').onsubmit = async e => {
            e.preventDefault(); if (!dCur || dBusy) return; const q = dCur; lockD(true); $('#sarerr').textContent = '';
            let r; try { r = await post('super_del_reject', { id: q.id, reason: e.target.reason.value.trim() }) } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            lockD(false);
            if (r.error) { $('#sarerr').textContent = r.error; loadSuper(true); return }
            $('#sarj').close(); dMsg(`Request #${q.id} rejected. Nothing was deleted.`, true); loadSuper(true)
        };
        $('#sat').onclick = e => {
            const b = e.target.closest('button'); if (!b || b.disabled) return;
            const id = +(b.dataset.sapw || b.dataset.sarole || b.dataset.saact || b.dataset.sadel), a = ADM.find(x => x.id == id); if (!a) return;
            if (b.dataset.sapw) {
                pwId = id; $('#sapf').reset(); $('#saperr').textContent = ''; $('#sapi').textContent = `Choose a new password for ${a.username}. Tell them the new password; they keep their current session until they log out.`; $('#sapd').showModal()
            } else if (b.dataset.sarole) {
                const to = b.dataset.to;
                if (!confirm(to == 'superadmin' ? `Make ${a.username} a super admin? They will be able to create, change and delete every admin account.` : `Make ${a.username} a normal admin? They will lose access to the Super admin page.`)) return;
                call('super_set_role', { id, role: to }, `${a.username} is now ${ROLEL[to].toLowerCase()}`)
            } else if (b.dataset.saact) {
                const on = b.dataset.on == '1';
                if (!on && !confirm(`Deactivate ${a.username}? They are signed out on their next click and cannot log in until you reactivate the account.`)) return;
                call('super_set_active', { id, active: on ? 1 : 0 }, `${a.username} ${on ? 'can log in again' : 'is deactivated'}`)
            } else if (b.dataset.sadel) {
                if (!confirm(`Delete the account ${a.username}? This cannot be undone. (Deactivate it instead if you may need it again.)`)) return;
                call('super_delete', { id }, `${a.username} was deleted`)
            }
        };
        $('#sapx').onclick = () => $('#sapd').close();
        $('#sapf').onsubmit = async e => {
            e.preventDefault(); const f = e.target, er = $('#saperr'); er.textContent = '';
            if (f.pass.value.length < 8) { er.textContent = 'The password needs at least 8 characters'; return }
            if (f.pass.value !== f.pass2.value) { er.textContent = 'The two passwords do not match'; return }
            const r = await call('super_reset_pw', { id: pwId, pass: f.pass.value }, 'Password reset. Give the new password to the admin.');
            if (r && r.error) { er.textContent = r.error; return }
            $('#sapd').close()
        };
        $('#saf').onsubmit = async e => {
            e.preventDefault(); const f = e.target, m = $('#safmsg'); m.className = 'wmsg err'; m.textContent = '';
            const un = f.username.value.trim();
            if (!/^[A-Za-z0-9._-]{3,30}$/.test(un)) { m.textContent = 'Username: 3 to 30 letters, numbers, dots, dashes or underscores'; return }
            if (f.pass.value.length < 8) { m.textContent = 'The password needs at least 8 characters'; return }
            if (f.pass.value !== f.pass2.value) { m.textContent = 'The two passwords do not match'; return }
            const r = await call('super_create', { username: un, pass: f.pass.value, role: f.role.value }, `Account ${un} created`);
            if (r && r.error) { m.textContent = r.error; saMsg(''); return }
            f.reset()
        };
        let ht; $('#sahf').addEventListener('input', e => { clearTimeout(ht); ht = setTimeout(() => loadSuper(true), e.target.name == 'q' ? 250 : 0) });
        $('#sahf').onsubmit = e => e.preventDefault();
        /* ---- Admin management tabs: one section at a time, chosen by the URL hash (#sa-accounts, #sa-deletions, #sa-create,
           #sa-history, #sa-password; the old #deletion-requests link opens the Deletion requests tab) ---- */
        const TABS = ['accounts', 'deletions', 'create', 'history', 'password'];
        const tabFromHash = () => {
            const h = location.hash.slice(1);
            if (h == 'deletion-requests') return 'deletions';
            const k = h.replace(/^sa-/, ''); return TABS.includes(k) ? k : 'accounts'
        };
        const showTab = () => {
            const cur = tabFromHash();
            TABS.forEach(k => {
                const sec = $('#sa-' + k); if (sec) sec.hidden = k != cur;
                const t = document.querySelector(`[data-satab="${k}"]`);
                if (t) { t.setAttribute('aria-selected', k == cur ? 'true' : 'false'); t.tabIndex = k == cur ? 0 : -1 }
            })
        };
        addEventListener('hashchange', showTab); showTab();
        /* boot: super_list first, then keep both tables fresh every 15 seconds (this page only).
           On the shared layout admin.js calls window.loadSuper after every dashboard load instead. */
        if (!shared) {
            loadSuper(true, true);
            setInterval(() => { if (!document.hidden) loadSuper() }, 15000)
        }
    }

    /* Website content page (admin-content.php): text and images of the public site.
       A view over content_get / content_save / content_image / content_reset; the server refuses all of them for anyone who is not a super admin. */
    if ($('#wc')) {
        /* app.js's $ takes one argument (it always searches the whole page), so look inside one field with $q */
        const $q = (sel, root) => root.querySelector(sel);
        const IMG_TYPES = ['image/png', 'image/jpeg', 'image/webp'], IMG_MAX = 3000000;
        const HINT = { 'Home': 'Hero, about, story, room cards and the home gallery', 'Rooms': 'Heading and intro of the Rooms page (rooms, photos and rates are in Rooms & Rates)', 'Gallery': 'The Gallery page title, intro and photos', 'Policies': 'Booking, payment, cancellation, house rules and terms', 'Header & Footer': 'Contact details, hours and footer', 'Payment QR': 'The QR code and account details guests pay to', 'Login & Branding': 'Logos, favicon and the login, sign-up and reset-password headings', 'Reserve & Payment': 'Headings and intros of the booking and payment pages', 'Account & Rewards': 'Page headings of the profile, reservations, notifications and rewards pages' };
        let ITEMS = {}, drawn = false, wcBusy = false;
        const slug = s => 'wc-' + String(s).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const wcMsg = (t, ok) => { const m = $('#wcmsg'); m.className = 'sa-msg ' + (ok ? 'ok' : 'err'); m.textContent = t || '' };
        const isImg = it => it.type == 'image';
        const fld = k => document.querySelector(`.wc-f[data-k="${k}"]`);
        const field = it => {
            const id = 'wcf-' + it.key, head = `<div class="wc-fh"><label for="${id}">${esc(it.label)}</label><span class="wc-st"></span></div>`;
            const foot = '<div class="wc-fm"><small class="mu wc-by"></small><button class="btn sm ghost" type="button" data-wcreset>Reset to default</button></div>';
            if (isImg(it)) return `<div class="wc-f img" data-k="${esc(it.key)}">${head}<div class="wc-prev"><img alt="${esc(it.label)}"><span class="wc-noimg" hidden>Image not found</span></div>` +
                `<div class="wc-ia"><button class="btn sm" type="button" data-wcrep>Replace image</button><input id="${id}" type="file" accept="image/png,image/jpeg,image/webp" hidden></div><small class="mu">PNG, JPG or WEBP, under 3 MB</small>${foot}</div>`;
            const ctl = it.type == 'textarea' ? `<textarea id="${id}" rows="${it.max > 800 ? 8 : it.max > 300 ? 5 : 3}" maxlength="${+it.max}"></textarea>`
                : `<input id="${id}" type="${it.type == 'email' ? 'email' : 'text'}" maxlength="${+it.max}" autocomplete="off">`;
            return `<div class="wc-f${it.type == 'textarea' && it.max >= 600 ? ' wide' : ''}" data-k="${esc(it.key)}">${head}${ctl}<div class="wc-cnt"><small class="mu"></small></div>${foot}</div>`
        };
        const dirty = k => { const it = ITEMS[k], el = fld(k) && fld(k).querySelector('input,textarea'); return !!it && !isImg(it) && !!el && el.value !== it.value };
        const dirtyKeys = () => Object.keys(ITEMS).filter(dirty);
        const paint = k => {
            const it = ITEMS[k], f = fld(k); if (!it || !f) return;
            const d = dirty(k), st = $q('.wc-st', f), by = $q('.wc-by', f), rb = $q('[data-wcreset]', f);
            st.textContent = d ? 'Unsaved' : it.custom ? 'Customised' : 'Default'; st.className = 'wc-st ' + (d ? 'dirty' : it.custom ? 'custom' : '');
            by.textContent = it.custom && it.updated_by ? `Changed by ${it.updated_by}${it.updated_at ? ', ' + it.updated_at : ''}` : '';
            rb.disabled = !(it.custom || d); f.classList.toggle('dirty', d);
            if (!isImg(it)) { const el = $q('input,textarea', f); $q('.wc-cnt small', f).textContent = `${el.value.length} / ${it.max}`; }
        };
        const paintBar = () => {
            const n = dirtyKeys().length; $('#wcdirty').textContent = n ? `${n} unsaved change${n == 1 ? '' : 's'}` : 'No unsaved changes'; $('#wcsave').disabled = !n || wcBusy
        };
        const setImg = (k) => {
            const f = fld(k), im = $q('.wc-prev img', f), no = $q('.wc-noimg', f), v = ITEMS[k].value;
            no.hidden = true; im.hidden = false; im.onerror = () => { im.hidden = true; no.hidden = false }; im.src = v
        };
        const apply = (it, keepText) => {
            const old = ITEMS[it.key]; ITEMS[it.key] = it; const f = fld(it.key); if (!f) return;
            if (isImg(it)) { if (!old || old.value != it.value) setImg(it.key) }
            else { const el = $q('input,textarea', f); if (!(keepText && old && el.value !== old.value)) el.value = it.value }
            paint(it.key)
        };
        const draw = groups => {
            $('#wcnav').innerHTML = groups.map(g => `<a href="#${slug(g.page)}">${esc(g.page)}</a>`).join('');
            $('#wcgroups').innerHTML = groups.map(g => {
                const tx = g.items.filter(i => !isImg(i)), im = g.items.filter(isImg);
                return `<section id="${slug(g.page)}" class="wc-sec"><h2>${esc(g.page)}</h2>${HINT[g.page] ? `<p class="mu wc-hint">${esc(HINT[g.page])}</p>` : ''}<div class="panel wc-panel">` +
                    (tx.length ? `<div class="wc-grid">${tx.map(field).join('')}</div>` : '') + (im.length ? `<div class="wc-grid imgs">${im.map(field).join('')}</div>` : '') + '</div></section>'
            }).join('');
            ITEMS = {}; groups.forEach(g => g.items.forEach(it => { ITEMS[it.key] = it; const f = fld(it.key); if (!isImg(it)) $q('input,textarea', f).value = it.value; else setImg(it.key); paint(it.key) }));
            drawn = true; paintBar()
        };
        const load = async boot => {
            let r; try { r = await post('content_get') } catch (_) { if (boot) location.replace('admin.php'); return }
            if (r.error && (boot || r.error == 'Login required')) { location.replace('admin.php'); return }
            if (r.error) { wcMsg(r.error); return }
            if (!drawn) draw(r.groups || []); else (r.groups || []).forEach(g => g.items.forEach(it => apply(it, true)));
            paintBar()
        };
        const lock = on => { wcBusy = on; $$('#wc button').forEach(b => { if (on) { b.dataset.was = b.disabled ? 1 : ''; b.disabled = true } else if ('was' in b.dataset) { b.disabled = !!b.dataset.was; delete b.dataset.was } }); if (!on) { Object.keys(ITEMS).forEach(paint); } paintBar() };
        $('#wcgroups').addEventListener('input', e => { const f = e.target.closest('.wc-f'); if (!f || e.target.type == 'file') return; paint(f.dataset.k); paintBar(); if ($('#wcmsg').classList.contains('err')) wcMsg('') });
        $('#wcgroups').addEventListener('click', async e => {
            const b = e.target.closest('button'); if (!b || b.disabled || wcBusy) return;
            const f = b.closest('.wc-f'), k = f.dataset.k, it = ITEMS[k];
            if (b.hasAttribute('data-wcrep')) { $q('input[type=file]', f).click(); return }
            if (!b.hasAttribute('data-wcreset')) return;
            if (!it.custom) { $q('input,textarea', f).value = it.value; paint(k); paintBar(); return }   /* only an unsaved edit: just undo it */
            if (!confirm(`Reset "${it.label}" to its default?` + (isImg(it) ? ' The image you uploaded will be removed.' : ' Your text will be replaced by the original.'))) return;
            lock(true); let r; try { r = await post('content_reset', { k }) } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            lock(false);
            if (r.error) { wcMsg(r.error); return }
            ITEMS[k] = Object.assign({}, it, { custom: 0, updated_by: null, updated_at: null, value: it.default });
            if (isImg(it)) setImg(k); else $q('input,textarea', f).value = it.default;
            paint(k); paintBar(); wcMsg(`"${it.label}" is back to its default.`, true); load()
        });
        $('#wcgroups').addEventListener('change', async e => {
            const inp = e.target; if (inp.type != 'file') return;
            const f = inp.closest('.wc-f'), k = f.dataset.k, it = ITEMS[k], file = inp.files[0]; inp.value = ''; if (!file) return;
            if (!IMG_TYPES.includes(file.type) || file.size > IMG_MAX) { wcMsg('Upload a PNG, JPG or WEBP image under 3 MB'); return }
            const rb = $q('[data-wcrep]', f); lock(true); rb.textContent = 'Uploading…'; f.setAttribute('aria-busy', 'true');
            const fd = new FormData(); fd.append('a', 'content_image'); fd.append('k', k); fd.append('image', file);
            let r; try { const x = await fetch('api.php', { method: 'POST', body: fd, credentials: 'same-origin' }); r = await x.json() } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            rb.textContent = 'Replace image'; f.removeAttribute('aria-busy'); lock(false);
            if (r.error) { if (r.error == 'Login required') { location.replace('admin.php'); return } wcMsg(r.error); return }
            ITEMS[k] = Object.assign({}, it, { custom: 1, value: r.image }); setImg(k); paint(k); wcMsg(`"${it.label}" was replaced.`, true); load()
        });
        $('#wcsave').onclick = async () => {
            if (wcBusy) return; const ks = dirtyKeys(); if (!ks.length) return; const items = {};
            for (const k of ks) {
                const it = ITEMS[k], el = $q('input,textarea', fld(k)), v = it.type == 'textarea' ? el.value.trim() : el.value.replace(/\s+/g, ' ').trim();
                if (!v) { wcMsg(`${it.label} cannot be empty (use Reset to default to restore the original)`); el.focus(); return }
                if (v.length > it.max) { wcMsg(`${it.label} can be at most ${it.max} characters`); el.focus(); return }
                if (it.type == 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { wcMsg(`${it.label}: enter a valid email address`); el.focus(); return }
                items[k] = v
            }
            lock(true); let r; try { r = await post('content_save', { items: JSON.stringify(items) }) } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            lock(false);
            if (r.error) { wcMsg(r.error); return }
            wcMsg(r.saved ? `Saved ${r.saved} change${r.saved == 1 ? '' : 's'}. The website now shows the new text.` : 'Nothing was different, so nothing changed.', true);
            ks.forEach(k => { $q('input,textarea', fld(k)).value = ITEMS[k].value = items[k] }); load()
        };
        window.addEventListener('beforeunload', e => { if (dirtyKeys().length) { e.preventDefault(); e.returnValue = '' } });
        load(true)
    }
})();

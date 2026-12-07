/* Super admin page (admin-super.php). Loaded after assets/app.js, which provides $, $$, esc, peso and post. */
(() => {
    const acts = h => h ? `<div class="acts">${h}</div>` : '';

    /* logout: sign-in lives only on admin.php */
    const lo = $('#logout');
    if (lo) lo.onclick = async () => { await post('logout'); location.replace('admin.php') };

    /* change password (Change password page) */
    if ($('#pwf')) {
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
        const AREAL = { room: 'Room', reward: 'Reward', reward_type: 'Reward type', points: 'Points rate', password: 'Password', admin: 'Admin account' };
        let ADM = [], ME = 0, accSig = '', logSig = '', pwId = 0, saBusy = false;
        const saMsg = (t, ok) => { const m = $('#samsg'); m.className = 'sa-msg ' + (ok ? 'ok' : 'err'); m.textContent = t || '' };
        /* the only active super admin: the server refuses to demote, deactivate or delete it, so the buttons are off */
        const lastSuper = a => a.role == 'superadmin' && +a.active && ADM.filter(x => x.role == 'superadmin' && +x.active).length < 2;
        const drawAcc = () => {
            const sig = JSON.stringify([ADM, ME]); if (sig == accSig) return; accSig = sig;
            $('#sat').innerHTML = '<thead><tr><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>' + (ADM.map(a => {
                const me = a.id == ME, on = +a.active, to = a.role == 'superadmin' ? 'admin' : 'superadmin', off = lastSuper(a) ? ' disabled title="The last active super admin cannot be changed"' : '';
                const h = me ? '<small class="mu">This is you. Use Change password in the menu for your own password.</small>' :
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
            let l, h;
            try { [l, h] = await Promise.all([post('super_list'), post('super_history', Object.fromEntries(new FormData($('#sahf'))))]) }
            catch (_) { if (boot) location.replace('admin.php'); return }
            /* not a signed-in super admin (error / 401 / 403): back to the sign-in on admin.php */
            if (l.error && (boot || l.error == 'Login required')) { location.replace('admin.php'); return }
            if (l.error || h.error) { saMsg(l.error || h.error); return }
            ME = l.me; ADM = l.admins; drawAcc();
            const sig = JSON.stringify(h.rows); if (force || sig != logSig) { logSig = sig; drawLog(h.rows) }
        };
        window.loadSuper = loadSuper;
        const call = async (act, d, done) => {
            if (saBusy) return; saBusy = true; let r;
            try { r = await post(act, d) } catch (_) { r = { error: 'Could not reach the server. Please try again.' } }
            saBusy = false; saMsg(r.error || done, !r.error); loadSuper(true); return r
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
        /* boot: super_list first, then keep both tables fresh every 15 seconds (this page only) */
        loadSuper(true, true);
        setInterval(() => { if (!document.hidden) loadSuper() }, 15000);
    }
})();

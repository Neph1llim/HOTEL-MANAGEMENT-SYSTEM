<?php
/* Shared admin layout: login gate, sidebar and page header.
   Each admin page sets $page (nav key), $title and optionally $sub, then requires this file
   and finishes with admin-bottom.php. */
define('ADMIN', 1);
$page  = $page  ?? 'overview';
$title = $title ?? 'Dashboard';
$sub   = $sub   ?? '';

function adm_icon($paths)
{
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths . '</svg>';
}

$nav = [
    'overview'     => ['admin.php', 'Overview', '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>'],
    'payments'     => ['admin-payments.php', 'Payments', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
    'reservations' => ['admin-reservations.php', 'Reservations', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
    'walkin'       => ['admin-walkin.php', 'Walk-in booking', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>'],
    'rooms'        => ['admin-rooms.php', 'Rooms &amp; Rates', '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8M2 16h20M6 10V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4"/>'],
    'rewards'      => ['admin-rewards.php', 'Rewards', '<path d="M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>'],
    'reports'      => ['admin-reports.php', 'Reports', '<path d="M3 3v18h18"/><path d="M7 15v-4M12 15V7M17 15v-6"/>'],
];
?><!doctype html>
<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bella Vista | Admin - <?= htmlspecialchars($title) ?></title>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&text=0123456789&display=swap"
        rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="assets/style.css">
<style>
/* staff sign-in: split screen, matches login.php */
#af-wrap.login{--c-bg:#FDFBF6;--c-in:#fff;--c-tx:#0A2214;--c-mu:#4E6556;--c-ln:#DDD5C0;--c-err:#A64B3C;--c-gtx:#86640F;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);place-items:stretch;padding:0;min-height:100vh}
[data-theme=dark] #af-wrap.login{--c-bg:#113320;--c-in:rgba(247,244,236,.06);--c-tx:#F7F4EC;--c-mu:#A9BDB0;--c-ln:#24503A;--c-err:#E08A78;--c-gtx:#E8C868}
#af-wrap .formside{display:grid;place-items:center;padding:2.5rem 1rem 3rem;background:radial-gradient(60% 45% at 50% 0%,rgba(212,175,55,.16),transparent 70%)}
#af-wrap .authcard{position:relative;display:block;width:min(100%,440px);overflow:hidden;background:var(--c-bg);color:var(--c-tx);border:1px solid color-mix(in srgb,#D4AF37 55%,var(--c-ln));border-radius:24px;padding:2.2rem clamp(1.3rem,5vw,2.3rem) 1.8rem;font-family:var(--bd,Inter,system-ui,sans-serif);
  box-shadow:inset 0 1px 0 rgba(212,175,55,.35),0 30px 60px -30px rgba(10,34,20,.55),0 0 0 6px rgba(212,175,55,.06);animation:authrise .6s cubic-bezier(.22,.61,.36,1) both;transition:box-shadow .4s}
#af-wrap .authcard:focus-within{box-shadow:inset 0 1px 0 rgba(212,175,55,.5),0 36px 70px -30px rgba(10,34,20,.65),0 0 0 6px rgba(212,175,55,.14)}
#af-wrap .authcard::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#B88E28,#E8C868,#B88E28)}
#af-wrap .authcard.shake{animation:authshake .4s}
@keyframes authrise{from{opacity:0;translate:0 16px}to{opacity:1;translate:0 0}}
@keyframes authshake{20%,60%{translate:-6px 0}40%,80%{translate:6px 0}}
@keyframes authspin{to{rotate:360deg}}
#af-wrap .emblem{display:grid;place-items:center;width:76px;height:76px;margin:0 auto 1rem;border-radius:50%;background:#0A2214;border:2px solid #D4AF37;box-shadow:0 8px 20px -10px rgba(10,34,20,.7)}
#af-wrap .emblem img{width:46px;height:auto}
#af-wrap .authcard h2{font-family:var(--hd,'Cormorant Garamond',Georgia,serif);font-size:2.1rem;font-weight:600;text-align:center;margin:.1rem 0 .3rem;color:var(--c-tx)}
#af-wrap .sub{text-align:center;color:var(--c-mu);margin:0 0 1rem;font-size:.95rem}
#af-wrap .note{margin:0 0 1rem;font-size:.8rem;color:var(--c-mu)}
#af-wrap .req{color:#D4AF37;font-weight:700;font-size:1.05em;margin-left:.15em}
#af-wrap .authalert{margin:0 0 1rem;padding:.75rem 1rem;border-radius:12px;border:1px solid var(--c-err);color:var(--c-err);font-size:.9rem;background:color-mix(in srgb,var(--c-err) 10%,transparent)}
#af-wrap .authalert:empty{display:none}
#af-wrap .fld{display:block;margin:0 0 1rem}
#af-wrap .lb{display:flex;align-items:center;margin-bottom:.4rem;font-weight:600;font-size:.82rem;letter-spacing:.04em;color:var(--c-tx);transition:color .2s}
#af-wrap .fld:focus-within .lb{color:var(--c-gtx)}
#af-wrap .authcard input{width:100%;height:3rem;margin:0;padding:0 1rem;border:1px solid var(--c-ln);border-radius:12px;background:var(--c-in);color:var(--c-tx);font:inherit;transition:border-color .25s,box-shadow .25s}
#af-wrap .authcard input:hover{border-color:color-mix(in srgb,#B88E28 60%,var(--c-ln))}
#af-wrap .authcard input:focus{outline:none;border-color:#D4AF37;box-shadow:0 0 0 4px rgba(212,175,55,.26)}
#af-wrap .fld.bad input{border-color:var(--c-err)}#af-wrap .fld.bad .lb{color:var(--c-err)}
#af-wrap .fe{display:block;max-height:0;opacity:0;overflow:hidden;color:var(--c-err);font-size:.82rem;transition:max-height .3s,opacity .3s,margin .3s}
#af-wrap .fe:not(:empty){max-height:3rem;opacity:1;margin-top:.35rem}
#af-wrap .pw{position:relative;display:block}#af-wrap .pw input{padding-right:3rem}
#af-wrap .pwt{position:absolute;right:.4rem;top:50%;translate:0 -50%;display:grid;place-items:center;width:2.3rem;height:2.3rem;border:0;border-radius:50%;background:transparent;color:var(--c-mu);cursor:pointer;transition:color .2s,background-color .2s}
#af-wrap .pwt:hover{color:#B88E28;background:rgba(212,175,55,.14)}#af-wrap .pwt:focus-visible{outline:2px solid #D4AF37}
#af-wrap .pwt .eyeoff,#af-wrap .pwt[aria-pressed=true] .eye{display:none}#af-wrap .pwt[aria-pressed=true] .eyeoff{display:block}
#af-wrap .authbtn{position:relative;width:100%;height:3.1rem;margin-top:.4rem;border:0;border-radius:999px;cursor:pointer;font:600 1rem var(--bd,Inter,system-ui,sans-serif);letter-spacing:.03em;color:#0A2214;background:linear-gradient(135deg,#E8C868,#D4AF37 50%,#B88E28);box-shadow:inset 0 1px 0 rgba(255,255,255,.4),0 12px 26px -12px rgba(212,175,55,.8);transition:transform .25s,filter .25s}
#af-wrap .authbtn:hover:not(:disabled){transform:translateY(-2px);filter:brightness(1.07)}#af-wrap .authbtn:focus-visible{outline:3px solid rgba(212,175,55,.5);outline-offset:3px}
#af-wrap .authbtn.busy{color:transparent;cursor:progress}
#af-wrap .authbtn.busy::after{content:"";position:absolute;inset:0;margin:auto;width:1.2rem;height:1.2rem;border:2px solid rgba(10,34,20,.3);border-top-color:#0A2214;border-radius:50%;animation:authspin .7s linear infinite}
#af-wrap .swap{margin:1.3rem 0 0;text-align:center;font-size:.92rem}
#af-wrap .swap a{color:var(--c-gtx);font-weight:600;text-decoration:none;background:linear-gradient(currentColor,currentColor) 0 100%/0 1px no-repeat;transition:background-size .3s}
#af-wrap .swap a:hover,#af-wrap .swap a:focus-visible{background-size:100% 1px}
/* character stage */
#af-wrap .lgstage{position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;padding:4.5rem 1.5rem 2.6rem;color:#F5F2EB;background:radial-gradient(70% 50% at 50% 30%,rgba(212,175,55,.24),transparent 72%),linear-gradient(165deg,#10351F,#0A2214 72%)}
#af-wrap .lgstage::before{content:"";position:absolute;inset:auto 0 0;height:38%;background:linear-gradient(transparent,rgba(212,175,55,.12))}
#af-wrap .lgchars{position:relative;display:flex;align-items:flex-end;justify-content:center;gap:clamp(.1rem,1.2vw,.9rem);width:100%;max-width:560px}
#af-wrap .lgch{flex:1 1 0;min-width:0;animation:chbob 4.2s ease-in-out infinite;animation-delay:calc(var(--i)*-.9s)}
#af-wrap .lgch:nth-child(2){flex-basis:112%}#af-wrap .lgch:nth-child(4){flex-basis:104%}
#af-wrap .lgch svg{display:block;width:100%;height:auto;overflow:visible}
@keyframes chbob{50%{translate:0 -6px}}@keyframes chblink{0%,93%,100%{scale:1}96%{scale:1 .1}}
#af-wrap .lgeyes{transform-box:fill-box;transform-origin:center;animation:chblink 5.5s infinite}
#af-wrap .lgpp{transition:transform .12s ease-out}
#af-wrap .lghead{transform-box:fill-box;transform-origin:50% 100%;transition:transform .55s cubic-bezier(.34,1.56,.64,1)}
#af-wrap .lglids,#af-wrap .lgmo{opacity:0}#af-wrap .lgcheek{opacity:.32}
#af-wrap .lglids,#af-wrap .lgmo,#af-wrap .lgsm,#af-wrap .lgcheek,#af-wrap .lgeyes{transition:opacity .25s}
#af-wrap .away .lghead{transform:rotate(-16deg) translateX(-5px)}
#af-wrap .away .lgeyes,#af-wrap .away .lgsm{opacity:0}#af-wrap .away .lglids,#af-wrap .away .lgmo{opacity:1}#af-wrap .away .lgcheek{opacity:.75}
#af-wrap .lgsay{margin:1.5rem 0 0;padding:.7rem 1.3rem;border:1px solid rgba(212,175,55,.6);border-radius:999px;background:rgba(10,34,20,.55);font:600 .95rem var(--bd,Inter,system-ui,sans-serif);text-align:center;transition:color .3s}
#af-wrap .away .lgsay{color:#E8C868}
@media(max-width:900px){#af-wrap.login{grid-template-columns:1fr}#af-wrap .lgstage{padding:2.5rem 1rem 1.4rem}#af-wrap .lgchars{max-width:380px}#af-wrap .lgsay{margin-top:.8rem}}
@media(prefers-reduced-motion:reduce){#af-wrap *{transition:none!important;animation:none!important}}
</style>
</head>

<body class="admbody">
    <div id="af-wrap" class="login" hidden>
        <aside class="lgstage" id="lgstage" aria-hidden="true"><div class="lgchars" id="lgchars"></div><p class="lgsay" id="lgsay">Welcome back to Bella Vista!</p></aside>
        <div class="formside">
            <form id="af" class="authcard" novalidate>
                <div class="emblem"><img src="assets/img/logo.png" alt="" onerror="this.remove()"></div>
                <h2>Staff sign in</h2>
                <p class="sub">Authorized Bella Vista staff only.</p>
                <p class="note"><b class="req" aria-hidden="true">*</b> Required field</p>
                <p id="aerr" class="authalert" role="alert" aria-live="polite"></p>
                <label class="fld"><span class="lb">Username<b class="req" aria-hidden="true">*</b></span>
                    <input name="user" autocomplete="username" required autofocus data-req="Enter your username"><small class="fe"></small></label>
                <label class="fld"><span class="lb">Password<b class="req" aria-hidden="true">*</b></span>
                    <span class="pw" data-pw><input type="password" name="pass" autocomplete="current-password" required data-req="Enter your password"></span><small class="fe"></small></label>
                <button class="authbtn">Log in</button>
                <p class="swap"><a href="index.php">Back to website</a></p>
            </form>
        </div>
    </div>
    <script>
    (() => {
      const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
      const wrap = $('#af-wrap'), f = $('#af'), err = $('#aerr'), stage = $('#lgstage'), say = $('#lgsay'), rm = matchMedia('(prefers-reduced-motion: reduce)').matches;
      /* show / hide password */
      const BTN = '<button type="button" class="pwt" aria-label="Show password" aria-pressed="false"><svg class="eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eyeoff" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>';
      $$('[data-pw]', f).forEach(w => w.insertAdjacentHTML('beforeend', BTN));
      f.addEventListener('click', e => {
        const b = e.target.closest('.pwt'); if (!b) return;
        const i = $('input', b.parentNode), on = i.type === 'password';
        i.type = on ? 'text' : 'password'; b.setAttribute('aria-pressed', on); b.setAttribute('aria-label', on ? 'Hide password' : 'Show password')
      });
      /* inline validation + busy / shake feedback */
      const check = i => { const v = i.name === 'pass' ? i.value : i.value.trim(), m = v ? '' : i.dataset.req, l = i.closest('label');
        l.classList.toggle('bad', !!m); i.setAttribute('aria-invalid', !!m); $('.fe', l).textContent = m; return !m };
      $$('input[required]', f).forEach(i => {
        i.addEventListener('blur', () => { if (i.value) check(i) });
        i.addEventListener('input', () => { if (i.closest('label').classList.contains('bad')) check(i) })
      });
      const busy = on => { const b = $('.authbtn', f); b.classList.toggle('busy', on); b.disabled = on; f.setAttribute('aria-busy', on) };
      const shake = () => { f.classList.remove('shake'); void f.offsetWidth; f.classList.add('shake') };
      /* capture phase: runs before the existing login handler, which still does the real sign-in */
      document.addEventListener('submit', e => {
        if (e.target !== f) return;
        const bad = $$('input[required]', f).filter(i => !check(i));
        if (bad.length) { e.preventDefault(); e.stopPropagation(); err.textContent = ''; bad[0].focus(); shake(); return }
        err.textContent = ''; busy(true); setTimeout(() => busy(false), 15000)
      }, true);
      new MutationObserver(() => { if (err.textContent) { busy(false); shake() } }).observe(err, { childList: true, characterData: true, subtree: true });
      /* each time the sign-in screen is shown again (e.g. after Log out): reset the form */
      new MutationObserver(() => { if (wrap.hidden) return;
        busy(false); f.reset(); err.textContent = '';
        $$('.fld', f).forEach(l => { l.classList.remove('bad'); $('.fe', l).textContent = '' });
        $$('.pwt', f).forEach(b => { $('input', b.parentNode).type = 'password'; b.setAttribute('aria-pressed', 'false') })
      }).observe(wrap, { attributes: true, attributeFilter: ['hidden'] });
      /* resort characters: eyes follow the cursor, look away while the password is shown */
  const EYE = x => `<g class="lgeye"><circle cx="${x}" cy="56" r="6.5" fill="#fff"/><circle class="lgpp" cx="${x}" cy="56" r="3.2" fill="#0A2214"/></g>`;
  const FACE = '<g class="lgeyes">' + EYE(46) + EYE(66) + '</g><path class="lglids" d="M40 57q6 5 12 0M60 57q6 5 12 0" stroke="#0A2214" stroke-width="2.2" fill="none" stroke-linecap="round"/><circle class="lgcheek" cx="39" cy="67" r="4.5" fill="#E58B8B"/><circle class="lgcheek" cx="73" cy="67" r="4.5" fill="#E58B8B"/><path class="lgsm" d="M49 68q7 7 14 0" stroke="#5A2F22" stroke-width="2" fill="none" stroke-linecap="round"/><ellipse class="lgmo" cx="56" cy="70" rx="3" ry="2.8" fill="#5A2F22"/>';
  const B = 'M16 150v-34q0-30 40-30t40 30v34z';
  const CH = [  /* [skin, body, hair / hat] : Bellhop, Concierge, Resort host, Botanical keeper */
    ['#F1C9A5', `<path d="${B}" fill="#0A2214"/><path d="M44 88l12 20 12-20" stroke="#D4AF37" stroke-width="3" fill="none"/><circle cx="56" cy="118" r="2.6" fill="#D4AF37"/><circle cx="56" cy="132" r="2.6" fill="#D4AF37"/>`, '<path d="M30 52q1-14 26-14t26 14q-10-9-26-9t-26 9z" fill="#3A2A1E"/><rect x="35" y="18" width="42" height="17" rx="5" fill="#0A2214"/><rect x="35" y="29" width="42" height="4" fill="#D4AF37"/>'],
    ['#D9A47C', `<path d="${B}" fill="#F5F2EB"/><path d="M44 88l12 22 12-22z" fill="#0A2214"/><path d="M50 88l6 6 6-6z" fill="#D4AF37"/><circle cx="78" cy="108" r="5" fill="#D4AF37"/>`, '<path d="M30 54q-4-28 26-28t26 28q-6-16-26-16t-26 16z" fill="#1E1510"/>'],
    ['#B67B54', `<path d="${B}" fill="#C9A23A"/><path d="M30 96q26 26 52 0" stroke="#F5F2EB" stroke-width="6" stroke-dasharray="1 8" stroke-linecap="round" fill="none"/>`, '<g fill="#1A110C"><circle cx="38" cy="38" r="9"/><circle cx="56" cy="31" r="11"/><circle cx="74" cy="38" r="9"/><circle cx="45" cy="34" r="8"/><circle cx="67" cy="34" r="8"/></g>'],
    ['#E8B896', `<path d="${B}" fill="#1F5A3A"/><path d="M38 92h36v58H38z" fill="#F5F2EB"/><path d="M50 120q8-14 22-12-2 15-22 12z" fill="#2B6E47"/>`, '<ellipse cx="56" cy="36" rx="40" ry="8" fill="#E3C36A"/><path d="M34 36q2-20 22-20t22 20z" fill="#E3C36A"/><rect x="34" y="30" width="44" height="5" fill="#0A2214"/>']
  ];
  $('#lgchars').innerHTML = CH.map((c, i) => `<div class="lgch" style="--i:${i}"><svg viewBox="0 0 112 150"><ellipse cx="56" cy="147" rx="34" ry="4" fill="#000" opacity=".25"/>${c[1]}<rect x="48" y="78" width="16" height="12" fill="${c[0]}"/><g class="lghead"><circle cx="30" cy="58" r="4.5" fill="${c[0]}"/><circle cx="82" cy="58" r="4.5" fill="${c[0]}"/><circle cx="56" cy="56" r="26" fill="${c[0]}"/>${FACE}${c[2]}</g></svg></div>`).join('');
  let mx = innerWidth * .7, my = innerHeight * .4, raf = 0;
  const track = () => { raf = 0; if (wrap.hidden) return; $$('.lgeye', stage).forEach(g => {
    const w = g.firstElementChild.getBoundingClientRect(), dx = mx - (w.left + w.width / 2), dy = my - (w.top + w.height / 2), d = Math.hypot(dx, dy) || 1, r = 2.7 * Math.min(1, d / 180);
    g.lastElementChild.style.transform = `translate(${dx / d * r}px,${dy / d * r}px)` }) };
      if (!rm) addEventListener('pointermove', e => { if (wrap.hidden) return; mx = e.clientX; my = e.clientY; raf || (raf = requestAnimationFrame(track)) }, { passive: true });
      new MutationObserver(() => { const on = !!$('.pwt[aria-pressed=true]', f);
        stage.classList.toggle('away', on); say.textContent = on ? 'Eyes closed. No peeking!' : 'Welcome back to Bella Vista!' }).observe(f, { attributes: true, subtree: true, attributeFilter: ['aria-pressed'] });
    })();
    </script>
    <div id="dash" class="adm" hidden>
        <aside class="side">
            <div class="sidehead">
                <a class="brand" href="admin.php"><img src="assets/img/logo.png" alt="" width="40" height="35"><span>Bella Vista<small>Admin</small></span></a>
                <button id="theme" class="thbtn" type="button" aria-label="Theme" title="Dark / Light mode">&#9790;</button>
            </div>
            <nav aria-label="Admin sections">
                <?php foreach ($nav as $key => $n): ?>
                    <a href="<?= $n[0] ?>" <?= $key === $page ? 'class="on" aria-current="page"' : '' ?>><?= adm_icon($n[2]) ?><span><?= $n[1] ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidefoot">
                <a href="index.php"><?= adm_icon('<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>') ?><span>View website</span></a>
                <button id="logout" type="button"><?= adm_icon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?><span>Log out</span></button>
            </div>
        </aside>
        <main class="mainadm">
            <header class="tb">
                <div>
                    <h1><?= htmlspecialchars($title) ?></h1>
                    <?php if ($sub !== ''): ?><p class="mu tbsub"><?= $sub ?></p><?php endif; ?>
                </div>
                <?php if ($page === 'overview'): ?>
                    <div id="mnav" class="mnav" role="group" aria-label="Month">
                        <button id="mprev" class="mb" type="button" aria-label="Previous month" title="Previous month"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
                        <b id="mlabel" aria-live="polite"></b>
                        <button id="mnext" class="mb" type="button" aria-label="Next month" title="Next month"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
                        <button id="mnow" class="btn sm ghost" type="button" hidden>This month</button>
                    </div>
                <?php else: ?>
                    <span id="today" class="mu"></span>
                <?php endif; ?>
            </header>

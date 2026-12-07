<?php
/* Shared admin layout: login gate, sidebar and page header.
   Each admin page sets $page (nav key), $title and optionally $sub, then requires this file
   and finishes with admin-bottom.php. */
define('ADMIN', 1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (($_SESSION['role'] ?? '') === 'superadmin') { header('Location: admin-super.php'); exit; }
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
/* staff sign-in: pull-cord resort lamp, matches login.php */
#af-wrap.login{--c-bg:#F5F2EB;--c-in:#fff;--c-tx:#0A2214;--c-mu:#4E6556;--c-ln:#DDD5C0;--c-err:#A64B3C;--c-gtx:#86640F;box-sizing:border-box;position:relative;overflow-x:hidden;overflow-y:auto;display:grid;grid-template-columns:auto var(--cw);justify-content:center;column-gap:var(--gap);padding:1rem;height:100vh;height:100dvh;min-height:30rem;background:#0A2214}
#af-wrap[hidden]{display:none}
[data-theme=dark] #af-wrap.login{--c-bg:#113320;--c-in:rgba(247,244,236,.06);--c-tx:#F7F4EC;--c-mu:#A9BDB0;--c-ln:#24503A;--c-err:#E08A78;--c-gtx:#E8C868}
#af-wrap .authcard{position:relative;display:block;width:min(100%,420px);overflow:hidden;background:var(--c-bg);color:var(--c-tx);border:1px solid rgba(212,175,55,.4);border-radius:20px;padding:1.5rem clamp(1.2rem,4vw,2rem) 1.3rem;font-family:var(--bd,Inter,system-ui,sans-serif);
  box-shadow:0 24px 50px -26px rgba(0,0,0,.65),0 2px 6px rgba(0,0,0,.18);transition:box-shadow .4s,border-color .3s}
#af-wrap .authcard:focus-within{border-color:rgba(212,175,55,.7)}
#af-wrap .authcard.shake{animation:authshake .4s}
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
/* floor lamp + cord-only reveal */
#af-wrap{--cw:min(440px,46vw);--gap:clamp(1rem,2.5vw,2.5rem)}
#af-wrap .lp-stage{position:relative;display:flex;justify-content:center;margin-block:auto;transition:translate .7s cubic-bezier(.22,.61,.36,1)}
#af-wrap:not(.lit) .lp-stage{translate:calc((var(--cw) + var(--gap)) / 2) 0}
#af-wrap .lp-lampwrap{height:min(36.25rem,calc(100vh - 2rem));height:min(36.25rem,calc(100dvh - 2rem));min-height:20rem;aspect-ratio:5/8}
#af-wrap .lp-lamp{display:block;width:100%;height:100%;overflow:visible;-webkit-tap-highlight-color:transparent;user-select:none}
#af-wrap .lp-metalwork{filter:brightness(.72) saturate(.8);transition:filter .6s}
#af-wrap.lit .lp-metalwork{filter:none}
#af-wrap .lp-shade{transform-origin:150px 52px;transition:transform .6s cubic-bezier(.34,1.56,.64,1)}
#af-wrap.tilt .lp-shade{transform:rotate(-7deg)}
#af-wrap .lp-glow{opacity:0;pointer-events:none;transition:opacity .7s ease}
#af-wrap.lit .lp-glow{opacity:1}
#af-wrap .lp-cone{filter:blur(5px)}
#af-wrap .lp-cord{cursor:grab;outline:none;touch-action:none}
#af-wrap .lp-cord:active{cursor:grabbing}
#af-wrap .lp-hit{fill:transparent;pointer-events:all}
#af-wrap .lp-ring{fill:none;stroke:#F5F2EB;stroke-width:2;opacity:0;pointer-events:none;transform-box:fill-box;transform-origin:center}
#af-wrap:not(.lit) .lp-ring{animation:lphint 2.4s ease-out infinite}
#af-wrap .lp-cord:hover .lp-ring{opacity:.5;animation:none}
#af-wrap .lp-cord:focus-visible .lp-ring{opacity:1;stroke-width:3;animation:none}
@keyframes lphint{0%{opacity:.8;transform:scale(.6)}70%,100%{opacity:0;transform:scale(1.5)}}
/* card: fully hidden until the cord is pulled */
#af-wrap .formside{position:relative;z-index:1;display:grid;justify-items:center;width:100%;margin-block:auto;
  visibility:hidden;opacity:0;pointer-events:none;translate:24px 0;max-height:0;overflow:hidden;
  transition:opacity .4s,translate .5s,visibility 0s .5s,max-height 0s .5s}
#af-wrap.lit .formside{visibility:visible;opacity:1;pointer-events:auto;translate:0 0;max-height:100rem;overflow:visible;
  transition:opacity .5s .15s,translate .6s .15s cubic-bezier(.22,.61,.36,1)}
#af-wrap.lit .authcard{box-shadow:0 0 60px -14px rgba(212,175,55,.35),0 24px 50px -26px rgba(0,0,0,.6)}
/* compact so the sign-in card + footer fit one 100dvh screen; scrolls only as a small/short-screen fallback */
#af-wrap.login{padding:.5rem .75rem;scrollbar-width:thin;scrollbar-color:#D4AF37 rgba(245,242,235,.08)}
#af-wrap .authcard,#af-wrap .authcard *{box-sizing:border-box}
#af-wrap .authcard{padding:1rem clamp(1.1rem,3.5vw,1.6rem) .9rem;border-radius:18px}
#af-wrap .emblem{width:48px;height:48px;margin-bottom:.45rem}#af-wrap .emblem img{width:28px}
#af-wrap .authcard h2{font-size:1.55rem;margin:0 0 .15rem}#af-wrap .sub{margin-bottom:.55rem;font-size:.86rem}#af-wrap .note{margin-bottom:.5rem;font-size:.74rem}
#af-wrap .authalert{margin-bottom:.6rem;padding:.5rem .8rem;font-size:.85rem}
#af-wrap .fld{margin-bottom:.55rem}#af-wrap .lb{margin-bottom:.25rem;font-size:.78rem}
#af-wrap .authcard input{height:2.5rem;padding:0 .9rem}#af-wrap .pw input{padding-right:2.6rem}#af-wrap .pwt{width:2rem;height:2rem}
#af-wrap .fe{font-size:.74rem;line-height:1.15}#af-wrap .fe:not(:empty){margin-top:.2rem}
#af-wrap .authbtn{height:2.6rem;margin-top:.25rem}#af-wrap .swap{margin-top:.6rem;font-size:.88rem}
@media(max-height:760px){#af-wrap .authcard{padding-block:.75rem .7rem}#af-wrap .emblem{display:none}#af-wrap .authcard h2{font-size:1.4rem}}
@media(max-width:860px){
#af-wrap.login{--cw:100%;grid-template-columns:minmax(0,1fr);align-content:safe center;gap:.75rem;height:auto}
#af-wrap:not(.lit) .lp-stage{translate:0 0}
#af-wrap .lp-stage,#af-wrap .formside{margin-block:0}
#af-wrap .lp-lampwrap{height:min(30rem,62svh);min-height:0;transition:height .5s}
#af-wrap.lit .lp-lampwrap{height:15rem}
#af-wrap .formside{translate:0 16px}
}
@media(max-width:860px){#af-wrap.login{min-height:100svh}}
@media(prefers-reduced-motion:reduce){#af-wrap *,#af-wrap *::before,#af-wrap::before{transition:none!important;animation:none!important}}
</style>
</head>

<body class="admbody">
    <div id="af-wrap" class="login" hidden>
        <div class="lp-stage">
            <div class="lp-lampwrap">
                <svg class="lp-lamp" viewBox="0 0 300 480">
                  <defs aria-hidden="true">
                    <linearGradient id="lpBrass" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#4F3B0C"/><stop offset=".22" stop-color="#9C7B22"/><stop offset=".4" stop-color="#FBEBAE"/><stop offset=".55" stop-color="#D4AF37"/><stop offset=".82" stop-color="#8A6B1B"/><stop offset="1" stop-color="#5C450F"/></linearGradient>
                    <linearGradient id="lpLinen" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#34463A"/><stop offset=".3" stop-color="#7C8576"/><stop offset=".52" stop-color="#949B8B"/><stop offset=".75" stop-color="#6A7466"/><stop offset="1" stop-color="#2C3F32"/></linearGradient>
                    <linearGradient id="lpWarm" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#E9D9AC"/><stop offset=".55" stop-color="#F5F2EB"/><stop offset="1" stop-color="#FFE7A3"/></linearGradient>
                    <linearGradient id="lpEdge" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#5C450F" stop-opacity=".6"/><stop offset=".28" stop-color="#D4AF37" stop-opacity=".08"/><stop offset=".5" stop-color="#FFF8DC" stop-opacity=".25"/><stop offset=".74" stop-color="#D4AF37" stop-opacity=".08"/><stop offset="1" stop-color="#5C450F" stop-opacity=".65"/></linearGradient>
                    <linearGradient id="lpBeam" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#FFE7A3" stop-opacity=".42"/><stop offset=".55" stop-color="#D4AF37" stop-opacity=".13"/><stop offset="1" stop-color="#D4AF37" stop-opacity="0"/></linearGradient>
                    <radialGradient id="lpHalo"><stop offset="0" stop-color="#FFE7A3" stop-opacity=".38"/><stop offset=".5" stop-color="#D4AF37" stop-opacity=".12"/><stop offset="1" stop-color="#D4AF37" stop-opacity="0"/></radialGradient>
                    <radialGradient id="lpBulb"><stop offset="0" stop-color="#FFFFFF"/><stop offset=".35" stop-color="#FFF1BC"/><stop offset=".7" stop-color="#F2C85A" stop-opacity=".75"/><stop offset="1" stop-color="#D4AF37" stop-opacity="0"/></radialGradient>
                    <radialGradient id="lpPool"><stop offset="0" stop-color="#FFE7A3" stop-opacity=".5"/><stop offset=".6" stop-color="#D4AF37" stop-opacity=".16"/><stop offset="1" stop-color="#D4AF37" stop-opacity="0"/></radialGradient>
                    <radialGradient id="lpShadow"><stop offset="0" stop-color="#000" stop-opacity=".6"/><stop offset=".65" stop-color="#000" stop-opacity=".25"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>
                  </defs>
                  <g aria-hidden="true">
                    <circle class="lp-glow" cx="150" cy="112" r="150" fill="url(#lpHalo)"/>
                    <ellipse class="lp-glow" cx="150" cy="450" rx="145" ry="24" fill="url(#lpPool)"/>
                    <ellipse cx="150" cy="455" rx="92" ry="12" fill="url(#lpShadow)"/>
                    <g class="lp-metalwork">
                      <path d="M96 444v5c0 6 24 11 54 11s54-5 54-11v-5z" fill="url(#lpBrass)"/>
                      <ellipse cx="150" cy="444" rx="54" ry="10" fill="url(#lpBrass)"/>
                      <ellipse cx="150" cy="442.5" rx="44" ry="7" fill="none" stroke="#FBEBAE" stroke-opacity=".45"/>
                      <path d="M136 443c0-9 6-13 14-13s14 4 14 13z" fill="url(#lpBrass)"/>
                      <rect x="146" y="96" width="8" height="338" rx="3" fill="url(#lpBrass)"/>
                      <rect x="143" y="286" width="14" height="9" rx="3" fill="url(#lpBrass)"/>
                      <rect x="143" y="424" width="14" height="8" rx="3" fill="url(#lpBrass)"/>
                    </g>
                  </g>
                  <g class="lp-shade">
                    <g aria-hidden="true">
                      <path class="lp-glow lp-cone" d="M90 140h120l70 308H20z" fill="url(#lpBeam)"/>
                      <ellipse cx="150" cy="138" rx="68" ry="9" fill="#12281A"/>
                      <ellipse class="lp-glow" cx="150" cy="138" rx="66" ry="8" fill="#FFE7A3"/>
                      <path d="M114 54Q150 62 186 54L218 138Q150 156 82 138Z" fill="url(#lpLinen)"/>
                      <g class="lp-glow"><path d="M114 54Q150 62 186 54L218 138Q150 156 82 138Z" fill="url(#lpWarm)"/><path d="M114 54Q150 62 186 54L218 138Q150 156 82 138Z" fill="url(#lpEdge)"/></g>
                      <g class="lp-metalwork">
                        <path d="M114 54Q150 62 186 54" fill="none" stroke="url(#lpBrass)" stroke-width="4" stroke-linecap="round"/>
                        <path d="M82 138Q150 156 218 138" fill="none" stroke="url(#lpBrass)" stroke-width="5" stroke-linecap="round"/>
                        <path d="M86 132Q150 149 214 132" fill="none" stroke="#D4AF37" stroke-opacity=".55"/>
                        <ellipse cx="150" cy="54" rx="36" ry="4.5" fill="#6E5416"/>
                        <rect x="147" y="41" width="6" height="12" fill="url(#lpBrass)"/>
                        <circle cx="150" cy="39" r="6" fill="url(#lpBrass)"/>
                      </g>
                      <ellipse class="lp-glow" cx="150" cy="147" rx="34" ry="17" fill="url(#lpBulb)"/>
                    </g>
                    <g class="lp-cord" id="cord" role="button" tabindex="0" aria-controls="lpcard" aria-expanded="false" aria-label="Pull the lamp cord to show the sign-in form">
                      <rect class="lp-hit" x="160" y="150" width="76" height="108" rx="20"/>
                      <path id="cordline" d="M195 145V212" fill="none" stroke="#D4AF37" stroke-width="2" stroke-linecap="round" stroke-dasharray="4 1.5"/>
                      <g id="cordknob">
                        <circle class="lp-ring" cx="195" cy="224" r="17"/>
                        <rect x="192" y="209" width="6" height="7" rx="2" fill="url(#lpBrass)"/>
                        <path d="M195 214c5 4 8 9 8 13a8 8 0 0 1-16 0c0-4 3-9 8-13z" fill="url(#lpBrass)"/>
                        <circle cx="192.5" cy="224" r="1.8" fill="#FFF8DC" fill-opacity=".8"/>
                      </g>
                    </g>
                  </g>
                </svg>
            </div>
        </div>
        <div class="formside" id="lpcard">
            <form id="af" class="authcard" novalidate>
                <div class="emblem"><img src="assets/img/logo.png" alt="" onerror="this.remove()"></div>
                <h2>Staff sign in</h2>
                <p class="sub">Authorized Bella Vista staff only.</p>
                <p class="note"><b class="req" aria-hidden="true">*</b> Required field</p>
                <p id="aerr" class="authalert" role="alert" aria-live="polite"></p>
                <label class="fld"><span class="lb">Username<b class="req" aria-hidden="true">*</b></span>
                    <input name="user" autocomplete="username" required data-req="Enter your username"><small class="fe"></small></label>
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
      const wrap = $('#af-wrap'), f = $('#af'), err = $('#aerr'), rm = matchMedia('(prefers-reduced-motion: reduce)').matches;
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
      /* each time the sign-in screen is shown again (e.g. after Log out): reset the form and re-dim the lamp */
      new MutationObserver(() => { if (wrap.hidden) return;
        busy(false); lit = false; drag = null; settle(); f.reset(); err.textContent = '';
        $$('.fld', f).forEach(l => { l.classList.remove('bad'); $('.fe', l).textContent = '' });
        $$('.pwt', f).forEach(b => { $('input', b.parentNode).type = 'password'; b.setAttribute('aria-pressed', 'false') });
        paint()
      }).observe(wrap, { attributes: true, attributeFilter: ['hidden'] });
      /* pull-cord lamp: the card exists only while the lamp is lit */
      const scene = wrap, cord = $('#cord');
      let lit = false;
      const paint = () => {
        scene.classList.toggle('lit', lit);
        scene.classList.toggle('tilt', !!$('.pwt[aria-pressed=true]', f));
        cord.setAttribute('aria-expanded', lit);
        cord.setAttribute('aria-label', 'Pull the lamp cord to ' + (lit ? 'hide' : 'show') + ' the sign-in form')
      };
      /* cord only: drag and release past 18px, tap, or Enter / Space */
      const PULL = 18, line = $('#cordline'), knob = $('#cordknob');
      let drag = null, off = 0, vel = 0, raf = 0, lastPointer = -1e4;
      const draw = y => { off = y; line.setAttribute('d', 'M195 145V' + (212 + y)); knob.setAttribute('transform', 'translate(0 ' + y + ')') };
      const settle = () => { cancelAnimationFrame(raf); vel = 0; draw(0) };
      const spring = () => { /* elastic bounce back */
        cancelAnimationFrame(raf); if (rm) return settle();
        let t0 = performance.now();
        const step = t => {
          let dt = Math.min(Math.max(t - t0, 0), 48) / 1000; t0 = t;
          while (dt > 0) { const h = Math.min(dt, .008); vel += (-420 * off - 13 * vel) * h; off += vel * h; dt -= h }
          if (Math.abs(off) < .3 && Math.abs(vel) < 4) return settle();
          draw(off); raf = requestAnimationFrame(step)
        };
        raf = requestAnimationFrame(step)
      };
      const toggle = () => { lit = !lit; paint() };
      const tug = () => { if (!rm) { vel = 0; draw(22); spring() } toggle() }; /* tap / keyboard */
      cord.addEventListener('pointerdown', e => {
        if (drag || e.button !== 0 || !e.isPrimary) return;
        e.preventDefault(); cancelAnimationFrame(raf);
        drag = { id: e.pointerId, y: e.clientY, dy: 0, far: 0, scale: cord.ownerSVGElement.getScreenCTM().a };
        cord.setPointerCapture(e.pointerId)
      });
      cord.addEventListener('pointermove', e => {
        if (!drag || e.pointerId !== drag.id) return;
        drag.dy = e.clientY - drag.y; drag.far = Math.max(drag.far, Math.abs(drag.dy));
        const u = Math.max(0, drag.dy) / drag.scale;
        draw(Math.min(70, u < 40 ? u : 40 + (u - 40) * .3))
      });
      const release = (e, cancelled) => {
        if (!drag || e.pointerId !== drag.id) return;
        const { dy, far } = drag; drag = null; lastPointer = performance.now();
        if (cancelled) return spring();
        if (far < 4) return tug();
        spring(); if (dy >= PULL) toggle()
      };
      cord.addEventListener('pointerup', e => release(e, false));
      cord.addEventListener('pointercancel', e => release(e, true));
      cord.addEventListener('lostpointercapture', e => release(e, true));
      cord.addEventListener('touchstart', e => e.preventDefault(), { passive: false }); /* no page scroll while pulling */
      cord.addEventListener('keydown', e => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault(); if (!e.repeat) tug()
      });
      cord.addEventListener('click', () => { if (!drag && performance.now() - lastPointer > 600) tug() }); /* assistive tech */
      new MutationObserver(paint).observe(f, { attributes: true, subtree: true, attributeFilter: ['aria-pressed'] });
      paint();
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
                <a href="admin-password.php" <?= $page === 'password' ? 'class="on" aria-current="page"' : '' ?>><?= adm_icon('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>') ?><span>Change password</span></a>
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

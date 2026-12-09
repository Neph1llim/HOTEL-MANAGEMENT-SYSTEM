<?php require 'config.php';
include 'head.php'; ?>
<style>
.lgnpage{--c-bg:#F5F2EB;--c-in:#fff;--c-tx:#0A2214;--c-mu:#4E6556;--c-ln:#DDD5C0;--c-err:#A64B3C;--c-ok:#2B6E47;--c-gtx:#86640F;
  --lp-h:calc(100vh - 13rem);box-sizing:border-box;position:relative;overflow-x:hidden;overflow-y:auto;display:grid;grid-template-columns:auto var(--cw);justify-content:center;column-gap:var(--gap);padding:1rem;height:var(--lp-h);min-height:30rem;background:#0A2214}
@supports(height:100dvh){.lgnpage{--lp-h:calc(100dvh - 13rem)}}
[data-theme=dark] .lgnpage{--c-bg:#113320;--c-in:rgba(247,244,236,.06);--c-tx:#F7F4EC;--c-mu:#A9BDB0;--c-ln:#24503A;--c-err:#E08A78;--c-ok:#7FD1A0;--c-gtx:#E8C868}
.authcard{position:relative;width:min(100%,440px);overflow:hidden;background:var(--c-bg);color:var(--c-tx);
  border:1px solid rgba(212,175,55,.4);border-radius:20px;padding:1.5rem clamp(1.2rem,4vw,2rem) 1.3rem;
  box-shadow:0 24px 50px -26px rgba(0,0,0,.65),0 2px 6px rgba(0,0,0,.18);
  transition:height .45s cubic-bezier(.22,.61,.36,1),box-shadow .4s ease,border-color .3s}
.authcard:focus-within{border-color:rgba(212,175,55,.7)}
.authcard.shake{animation:authshake .4s}
@keyframes authshake{20%,60%{translate:-6px 0}40%,80%{translate:6px 0}}
.emblem{display:grid;place-items:center;width:76px;height:76px;margin:0 auto 1rem;border-radius:50%;background:#0A2214;border:2px solid #D4AF37;box-shadow:0 8px 20px -10px rgba(10,34,20,.7)}
.emblem img{width:46px;height:auto}
.authcard h1{font-family:var(--hd,'Cormorant Garamond',Georgia,serif);font-size:2.1rem;font-weight:600;text-align:center;margin:.1rem 0 .3rem;color:var(--c-tx)}
.authcard .sub{text-align:center;color:var(--c-mu);margin:0 0 1.2rem;font-size:.95rem}
.authcard .note{margin:0 0 1rem;font-size:.8rem;color:var(--c-mu)}
.req{color:#D4AF37;font-weight:700;font-size:1.05em;line-height:1;margin-left:.15em}
.authalert{margin:0 0 1rem;padding:.75rem 1rem;border-radius:12px;border:1px solid var(--c-err);color:var(--c-err);font-size:.9rem;background:color-mix(in srgb,var(--c-err) 10%,transparent)}
.authalert:empty{display:none}
.authalert.ok{border-color:var(--c-ok);color:var(--c-ok);background:color-mix(in srgb,var(--c-ok) 10%,transparent)}
.pwrule{margin:-.25rem 0 .55rem;font-size:.74rem;color:var(--c-mu)}
.forgot{margin:-.2rem 0 .5rem;text-align:right;font-size:.84rem}
.forgot a{color:var(--c-gtx);font-weight:600;text-decoration:none}.forgot a:hover,.forgot a:focus-visible{text-decoration:underline}
.authcard form{transition:opacity .2s ease,translate .3s ease}
.authcard form.out{opacity:0;translate:0 -8px}
.authcard form.inn{animation:authin .45s cubic-bezier(.22,.61,.36,1) both}
@keyframes authin{from{opacity:0;translate:0 12px}to{opacity:1;translate:0 0}}
.fld{display:block;margin:0 0 1rem}
.lb{display:flex;align-items:center;margin-bottom:.4rem;font:600 .82rem var(--nav,Manrope),system-ui,sans-serif;letter-spacing:.04em;color:var(--c-tx);transition:color .2s}
.fld:focus-within .lb{color:var(--c-gtx)}
.authcard input{width:100%;height:3rem;margin:0;padding:0 1rem;border:1px solid var(--c-ln);border-radius:12px;background:var(--c-in);color:var(--c-tx);font:inherit;transition:border-color .25s,box-shadow .25s,background-color .25s}
.authcard input:hover{border-color:color-mix(in srgb,#B88E28 60%,var(--c-ln))}
.authcard input:focus{outline:none;border-color:#D4AF37;box-shadow:0 0 0 4px rgba(212,175,55,.26)}
.fld.bad input{border-color:var(--c-err)} .fld.bad .lb{color:var(--c-err)} .fld.bad input:focus{box-shadow:0 0 0 4px color-mix(in srgb,var(--c-err) 25%,transparent)}
.fld.good input{border-color:var(--c-ok)}
.fe{display:block;max-height:0;opacity:0;overflow:hidden;color:var(--c-err);font-size:.82rem;transition:max-height .3s,opacity .3s,margin .3s}
.fe:not(:empty){max-height:3rem;opacity:1;margin-top:.35rem}
.hint{display:block;margin-top:.35rem;font-size:.78rem;color:var(--c-mu)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:0 .8rem}
.pw{position:relative;display:block}.pw input{padding-right:3rem}
.pwt{position:absolute;right:.4rem;top:50%;translate:0 -50%;display:grid;place-items:center;width:2.3rem;height:2.3rem;border:0;border-radius:50%;background:transparent;color:var(--c-mu);cursor:pointer;transition:color .2s,background-color .2s}
.pwt:hover{color:#B88E28;background:rgba(212,175,55,.14)}.pwt:focus-visible{outline:2px solid #D4AF37}
.pwt .eyeoff,.pwt[aria-pressed=true] .eye{display:none}.pwt[aria-pressed=true] .eyeoff{display:block}
.authbtn{position:relative;width:100%;height:3.1rem;margin-top:.4rem;border:0;border-radius:999px;cursor:pointer;font:600 1rem var(--nav,Manrope),system-ui,sans-serif;letter-spacing:.03em;color:#0A2214;
  background:linear-gradient(135deg,#E8C868,#D4AF37 50%,#B88E28);box-shadow:inset 0 1px 0 rgba(255,255,255,.4),0 12px 26px -12px rgba(212,175,55,.8);transition:transform .25s,filter .25s,box-shadow .25s}
.authbtn:hover:not(:disabled){transform:translateY(-2px);filter:brightness(1.07)}.authbtn:focus-visible{outline:3px solid rgba(212,175,55,.5);outline-offset:3px}
.authbtn.busy{color:transparent;cursor:progress}
.authbtn.busy::after{content:"";position:absolute;inset:0;margin:auto;width:1.2rem;height:1.2rem;border:2px solid rgba(10,34,20,.3);border-top-color:#0A2214;border-radius:50%;animation:authspin .7s linear infinite}
@keyframes authspin{to{rotate:360deg}}
.swap{margin:1.3rem 0 0;text-align:center;font-size:.92rem;color:var(--c-mu)}
.swap a{color:var(--c-gtx);font-weight:600;text-decoration:none;background:linear-gradient(currentColor,currentColor) 0 100%/0 1px no-repeat;transition:background-size .3s}
.swap a:hover,.swap a:focus-visible{background-size:100% 1px}
@media(max-width:420px){.row2{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.authcard,.authcard form,.authcard input,.authbtn{transition:none!important;animation:none!important}}
/* floor lamp + cord-only reveal */
.lgnpage{--cw:min(440px,46vw);--gap:clamp(1rem,2.5vw,2.5rem)}
.lgnpage .lp-stage{position:relative;display:flex;justify-content:center;margin-block:auto;transition:translate .7s cubic-bezier(.22,.61,.36,1)}
.lgnpage:not(.lit) .lp-stage{translate:calc((var(--cw) + var(--gap)) / 2) 0}
.lgnpage .lp-lampwrap{height:min(33.75rem,calc(var(--lp-h) - 2rem));min-height:20rem;aspect-ratio:5/8}
.lgnpage .lp-lamp{display:block;width:100%;height:100%;overflow:visible;-webkit-tap-highlight-color:transparent;user-select:none}
.lgnpage .lp-metalwork{filter:brightness(.72) saturate(.8);transition:filter .6s}
.lgnpage.lit .lp-metalwork{filter:none}
.lgnpage .lp-shade{transform-origin:150px 52px;transition:transform .6s cubic-bezier(.34,1.56,.64,1)}
.lgnpage.tilt .lp-shade{transform:rotate(-7deg)}
.lgnpage .lp-glow{opacity:0;pointer-events:none;transition:opacity .7s ease}
.lgnpage.lit .lp-glow{opacity:1}
.lgnpage .lp-cone{filter:blur(5px)}
.lgnpage .lp-cord{cursor:grab;outline:none;touch-action:none}
.lgnpage .lp-cord:active{cursor:grabbing}
.lgnpage .lp-hit{fill:transparent;pointer-events:all}
.lgnpage .lp-ring{fill:none;stroke:#F5F2EB;stroke-width:2;opacity:0;pointer-events:none;transform-box:fill-box;transform-origin:center}
.lgnpage:not(.lit) .lp-ring{animation:lphint 2.4s ease-out infinite}
.lgnpage .lp-cord:hover .lp-ring{opacity:.5;animation:none}
.lgnpage .lp-cord:focus-visible .lp-ring{opacity:1;stroke-width:3;animation:none}
@keyframes lphint{0%{opacity:.8;transform:scale(.6)}70%,100%{opacity:0;transform:scale(1.5)}}
/* card: fully hidden until the cord is pulled */
.lgnpage .formside{position:relative;z-index:1;display:grid;justify-items:center;width:100%;margin-block:auto;
  visibility:hidden;opacity:0;pointer-events:none;translate:24px 0;max-height:0;overflow:hidden;
  transition:opacity .4s,translate .5s,visibility 0s .5s,max-height 0s .5s}
.lgnpage.lit .formside{visibility:visible;opacity:1;pointer-events:auto;translate:0 0;max-height:100rem;overflow:visible;
  transition:opacity .5s .15s,translate .6s .15s cubic-bezier(.22,.61,.36,1)}
.lgnpage.lit .authcard{box-shadow:0 0 60px -14px rgba(212,175,55,.35),0 24px 50px -26px rgba(0,0,0,.6)}
/* compact so the tallest view (Create an account) + footer fit one 100dvh screen; scrolls only as a small/short-screen fallback */
.lgnpage{padding:.5rem .75rem;scrollbar-width:thin;scrollbar-color:#D4AF37 rgba(245,242,235,.08)}
.authcard{padding:1rem clamp(1.1rem,3.5vw,1.6rem) .9rem;border-radius:18px}
.emblem{width:48px;height:48px;margin-bottom:.45rem}.emblem img{width:28px}
.authcard h1{font-size:1.55rem;margin:0 0 .15rem}.authcard .sub{margin-bottom:.55rem;font-size:.86rem}.authcard .note{margin-bottom:.5rem;font-size:.74rem}
.authalert{margin-bottom:.6rem;padding:.5rem .8rem;font-size:.85rem}
.fld{margin-bottom:.55rem}.lb{margin-bottom:.25rem;font-size:.78rem}
.lb .hint{display:inline;margin:0 0 0 auto;font-size:.72rem;font-weight:500;letter-spacing:0}
.authcard input{height:2.5rem;padding:0 .9rem}.pw input{padding-right:2.6rem}.pwt{width:2rem;height:2rem}
.fe{font-size:.74rem;line-height:1.15}.fe:not(:empty){margin-top:.2rem}
.row2{gap:0 .6rem}.authbtn{height:2.6rem;margin-top:.25rem}.swap{margin-top:.6rem;font-size:.88rem}
.authcard:has(#rg:not([hidden]),#fp:not([hidden])) .emblem,#rg .sub{display:none}
@media(max-height:760px){.authcard{padding-block:.75rem .7rem}.emblem{display:none}.authcard h1{font-size:1.4rem}.fld{margin-bottom:.4rem}.authcard input{height:2.3rem}.authbtn{height:2.4rem}}
@media(max-width:860px){
.lgnpage{--cw:100%;grid-template-columns:minmax(0,1fr);align-content:safe center;gap:.75rem;height:auto}
.lgnpage:not(.lit) .lp-stage{translate:0 0}
.lgnpage .lp-stage,.lgnpage .formside{margin-block:0}
.lgnpage .lp-lampwrap{height:min(30rem,62svh);min-height:0;transition:height .5s}
.lgnpage.lit .lp-lampwrap{height:15rem}
.lgnpage .formside{translate:0 16px}
}
@media(max-width:860px){.lgnpage{min-height:var(--lp-h)}.emblem{display:grid}}
@media(prefers-reduced-motion:reduce){.lgnpage *,.lgnpage *::before{transition:none!important;animation:none!important}}
</style>
<section class="lgnpage">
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
    <div class="authcard" id="authcard">
        <div class="emblem"><img src="<?= scurl($pdo, 'login_logo', 'assets/img/logo.png') ?>" alt="" onerror="this.remove()"></div>
        <p id="lerr" class="authalert" role="alert" aria-live="polite"></p>
        <p id="lok" class="authalert ok" role="status"></p>

        <form id="lf" novalidate>
            <h1<?= scdt($pdo, 'login_title', 'Welcome to Bella Vista') ?>><?= scx($pdo, 'login_title', 'Welcome to Bella Vista') ?></h1>
            <p class="sub"><?= scx($pdo, 'login_intro', 'Log in to manage your reservations and rewards.') ?></p>
            <p class="note"><b class="req" aria-hidden="true">*</b> <span data-t>Required field</span></p>
            <label class="fld"><span class="lb"><span data-t>Email</span><b class="req" aria-hidden="true">*</b></span>
                <input type="email" name="email" autocomplete="username" required data-req="Enter your email address"><small class="fe"></small></label>
            <label class="fld"><span class="lb"><span data-t>Password</span><b class="req" aria-hidden="true">*</b></span>
                <span class="pw" data-pw><input type="password" name="pass" autocomplete="current-password" required data-req="Enter your password"></span><small class="fe"></small></label>
            <p class="forgot"><a href="#forgot" data-go="forgot" data-t>Forgot password?</a></p>
            <button class="authbtn" data-t>Log in</button>
            <p class="swap"><span>Don't have an account yet?</span> <a href="#register" data-go="register" data-t>Create an account</a></p>
        </form>

        <form id="rg" novalidate hidden>
            <h1<?= scdt($pdo, 'register_title', 'Create an account') ?>><?= scx($pdo, 'register_title', 'Create an account') ?></h1>
            <p class="sub">Join Bella Vista to book rooms and earn rewards.</p>
            <p class="note"><b class="req" aria-hidden="true">*</b> <span data-t>Required field</span></p>
            <div class="row2">
                <label class="fld"><span class="lb"><span>First name</span><b class="req" aria-hidden="true">*</b></span>
                    <input name="first_name" autocomplete="given-name" maxlength="60" required data-req="Enter your first name"><small class="fe"></small></label>
                <label class="fld"><span class="lb"><span>Last name</span><b class="req" aria-hidden="true">*</b></span>
                    <input name="last_name" autocomplete="family-name" maxlength="60" required data-req="Enter your last name"><small class="fe"></small></label>
            </div>
            <label class="fld"><span class="lb"><span data-t>Email</span><b class="req" aria-hidden="true">*</b></span>
                <input type="email" name="email" autocomplete="email" required data-req="Enter your email address"><small class="fe"></small></label>
            <label class="fld"><span class="lb"><span data-t>Mobile number</span><b class="req" aria-hidden="true">*</b></span>
                <input type="tel" name="phone" autocomplete="tel" inputmode="numeric" maxlength="11" pattern="09\d{9}" placeholder="09XXXXXXXXX" required data-req="Enter your mobile number"><small class="fe"></small></label>
            <div class="row2">
                <label class="fld"><span class="lb"><span data-t>Password</span><b class="req" aria-hidden="true">*</b></span>
                    <span class="pw" data-pw><input type="password" name="pass" autocomplete="new-password" data-strong required data-req="Create a password"></span><small class="fe"></small></label>
                <label class="fld"><span class="lb"><span data-t>Confirm password</span><b class="req" aria-hidden="true">*</b></span>
                    <span class="pw" data-pw><input type="password" name="pass2" autocomplete="new-password" data-match="pass" required data-req="Confirm your password"></span><small class="fe"></small></label>
            </div>
            <p class="pwrule">Password must be 8+ characters long with an uppercase letter, a number and a symbol</p>
            <input type="hidden" name="name">
            <button class="authbtn" data-t>Create an account</button>
            <p class="swap"><span>Already have an account?</span> <a href="#" data-go="login">Back to Log in</a></p>
        </form>

        <form id="fp" novalidate hidden>
            <h1<?= scdt($pdo, 'reset_title', 'Reset password') ?>><?= scx($pdo, 'reset_title', 'Reset password') ?></h1>
            <p class="sub"><?= scx($pdo, 'reset_intro', 'Enter the name and email on your account.') ?></p>
            <p class="note"><b class="req" aria-hidden="true">*</b> <span data-t>Required field</span></p>
            <label class="fld"><span class="lb"><span data-t>Full name</span><b class="req" aria-hidden="true">*</b></span>
                <input name="fullname" autocomplete="name" maxlength="121" required data-req="Enter your full name"><small class="fe"></small></label>
            <label class="fld"><span class="lb"><span data-t>Email</span><b class="req" aria-hidden="true">*</b></span>
                <input type="email" name="email" autocomplete="email" required data-req="Enter your registered email address"><small class="fe"></small></label>
            <div class="row2">
                <label class="fld"><span class="lb"><span data-t>New password</span><b class="req" aria-hidden="true">*</b></span>
                    <span class="pw" data-pw><input type="password" name="pass" autocomplete="new-password" data-strong required data-req="Create a password"></span><small class="fe"></small></label>
                <label class="fld"><span class="lb"><span data-t>Confirm password</span><b class="req" aria-hidden="true">*</b></span>
                    <span class="pw" data-pw><input type="password" name="pass2" autocomplete="new-password" data-match="pass" required data-req="Confirm your password"></span><small class="fe"></small></label>
            </div>
            <p class="pwrule">Password must be 8+ characters long with an uppercase letter, a number and a symbol</p>
            <button class="authbtn" data-t>Reset password</button>
            <p class="swap"><a href="#" data-go="login">Back to Log in</a></p>
        </form>
    </div>
    </div>
</section>
<script>
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const lf = $('#lf'), rg = $('#rg'), fp = $('#fp'), ok = $('#lok'), card = $('#authcard'), err = $('#lerr'), rm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* show / hide password */
  const BTN = '<button type="button" class="pwt" aria-label="Show password" aria-pressed="false"><svg class="eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eyeoff" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>';
  $$('[data-pw]').forEach(w => w.insertAdjacentHTML('beforeend', BTN));
  document.addEventListener('click', e => {
    const b = e.target.closest('.pwt'); if (!b) return;
    const i = $('input', b.parentNode), on = i.type === 'password';
    i.type = on ? 'text' : 'password'; b.setAttribute('aria-pressed', on); b.setAttribute('aria-label', on ? 'Hide password' : 'Show password')
  });
  /* inline validation */
  const mail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const NAME = /^[\p{L}\p{M}]+(?:[ '\u2019\-][\p{L}\p{M}]+)*$/u, MAX = 60, isNm = i => /_name$/.test(i.name);
  const tidy = i => { /* trim; collapse inner spaces in names; passwords are never altered */
    if (i.closest('[data-pw]')) return i.value;
    const v = i.value.trim(); return isNm(i) ? v.replace(/\s+/g, ' ') : v };
  const STRONG = /^(?=.*\p{Lu})(?=.*\d)(?=.*[^\p{L}\p{N}\s]).{8,}$/u;
  const check = i => {
    const v = tidy(i), n = [...v].length; let m = '';
    if (i.required && !v) m = i.dataset.req || 'This field is required';
    else if (isNm(i) && n > MAX) m = 'Use ' + MAX + ' characters or fewer';
    else if (isNm(i) && !NAME.test(v)) m = 'Use letters, spaces, apostrophes and hyphens only';
    else if (i.name === 'email' && !mail.test(v)) m = 'Enter a valid email address, like name@example.com';
    else if (i.name === 'phone' && !/^09\d{9}$/.test(v)) m = 'Enter an 11-digit mobile number starting with 09';
    else if ('strong' in i.dataset && !STRONG.test(v)) m = 'Use 8+ characters with an uppercase letter, a number and a symbol';
    else if (i.dataset.match && v !== i.form.elements[i.dataset.match].value) m = 'Passwords do not match';
    const l = i.closest('label'); l.classList.toggle('bad', !!m); l.classList.toggle('good', !m && !!v);
    i.setAttribute('aria-invalid', !!m); $('.fe', l).textContent = m; return !m
  };
  $$('input[required]').forEach(i => {
    i.addEventListener('blur', () => { i.value = tidy(i); if (i.value) check(i) });
    i.addEventListener('input', () => {
      if (i.name === 'phone') i.value = i.value.replace(/\D/g, '').slice(0, 11); /* digits only, max 11 */
      const c = i.closest('label').classList; if (c.contains('bad') || c.contains('good')) check(i);
      const again = i.name === 'pass' && i.form.elements.pass2; if (again && again.value) check(again) })
  });
  const busy = (f, on) => { const b = $('.authbtn', f); b.classList.toggle('busy', on); b.disabled = on; f.setAttribute('aria-busy', on) };
  const shake = () => { card.classList.remove('shake'); void card.offsetWidth; card.classList.add('shake') };
  /* runs before app.js: validates, and builds the combined "name" that app.js / the API still use */
  document.addEventListener('submit', e => {
    const f = e.target; if (f !== lf && f !== rg && f !== fp) return;
    $$('input[required]', f).forEach(i => { i.value = tidy(i) }); /* trim before validating / sending */
    if (f === rg) f.elements.name.value = (f.first_name.value.trim() + ' ' + f.last_name.value.trim()).trim();
    const bad = $$('input[required]', f).filter(i => !check(i));
    if (bad.length) { e.preventDefault(); e.stopPropagation(); err.textContent = ''; bad[0].focus(); shake(); return }
    err.textContent = ok.textContent = ''; busy(f, true); setTimeout(() => busy(f, false), 15000)
  }, true);
  new MutationObserver(() => { if (err.textContent) { busy(lf, false); busy(rg, false); busy(fp, false); shake() } }).observe(err, { childList: true, characterData: true, subtree: true });
  /* smooth switch between Log in, Create an account and Reset password */
  let cur = lf;
  const swap = (name, fx = true) => {
    const to = { register: rg, forgot: fp }[name] || lf; if (to === cur) return;
    const from = cur, h0 = card.offsetHeight; cur = to; err.textContent = ok.textContent = '';
    const finish = () => {
      from.hidden = true; from.classList.remove('out'); to.hidden = false;
      if (fx && !rm) {
        card.style.height = 'auto'; const h1 = card.offsetHeight;
        card.style.height = h0 + 'px'; void card.offsetHeight; card.style.height = h1 + 'px';
        to.classList.add('inn'); setTimeout(() => { card.style.height = ''; to.classList.remove('inn') }, 480)
      }
      history.replaceState(null, '', to === lf ? location.pathname + location.search : '#' + name);
      if (fx) { const f = $('input', to); if (f) f.focus({ preventScroll: true }) }
    };
    if (rm || !fx) finish(); else { from.classList.add('out'); setTimeout(finish, 200) }
  };
  $$('[data-go]').forEach(a => a.addEventListener('click', e => { e.preventDefault(); swap(a.dataset.go) }));
  addEventListener('hashchange', () => swap(location.hash.slice(1)));
  if (location.hash) swap(location.hash.slice(1), false);
  /* app.js fires this once the server has saved the new password */
  fp.addEventListener('pwreset', () => {
    busy(fp, false); fp.reset();
    $$('label', fp).forEach(l => { l.classList.remove('bad', 'good'); $('.fe', l).textContent = '' });
    swap('login'); ok.textContent = 'Password updated. Log in with your new password.'
  });
  /* pull-cord lamp: the card exists only while the lamp is lit */
  const scene = $('.lgnpage'), cord = $('#cord');
  let lit = false;
  const paint = () => {
    scene.classList.toggle('lit', lit);
    scene.classList.toggle('tilt', $$('.pwt[aria-pressed=true]').some(x => !x.closest('[hidden]')));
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
  new MutationObserver(paint).observe(card, { attributes: true, subtree: true, attributeFilter: ['aria-pressed', 'hidden'] });
  paint();
  /* fit header + lamp + footer into one screen (head.php / foot.php heights are measured, not assumed) */
  const fit = () => {
    const top = scene.getBoundingClientRect().top + scrollY, foot = document.querySelector('footer');
    let h = innerHeight - top - (foot ? foot.offsetHeight : 0);
    if (h < 480) h = innerHeight - top;
    scene.style.setProperty('--lp-h', h + 'px')
  };
  addEventListener('resize', fit); addEventListener('load', fit); fit();
})();
</script>
<?php include 'foot.php'; ?>

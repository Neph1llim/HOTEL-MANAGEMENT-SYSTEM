            <dialog id="pcd" aria-labelledby="pctitle">
                <div class="pfhead"><h3 id="pctitle">Verify this payment?</h3><button type="button" id="pcx" class="pfx" aria-label="Close" title="Close">&times;</button></div>
                <div class="pcbody">
                    <p id="pcmsg" class="pcmsg"></p>
                    <dl class="pcdl">
                        <div><dt>Payment ref no.</dt><dd id="pcref"></dd></div>
                        <div><dt>Guest name</dt><dd id="pcguest"></dd></div>
                        <div><dt>Amount</dt><dd id="pcamt"></dd></div>
                    </dl>
                    <p id="pcwarn" class="pcwarn err"></p>
                    <p id="pcerr" class="pcerr err" role="alert"></p>
                    <div class="pcacts">
                        <button type="button" id="pcno" class="btn ghost">Cancel</button>
                        <button type="button" id="pcok" class="btn">Confirm verify</button>
                    </div>
                </div>
            </dialog>
            <dialog id="pfd" aria-labelledby="pftitle">
                <div class="pfhead"><h3 id="pftitle">Payment proof</h3><button type="button" id="pfx" class="pfx" aria-label="Close" title="Close">&times;</button></div>
                <div id="pfbox" class="pfbox loading">
                    <img id="pfimg" alt="Payment proof" hidden>
                    <p class="pffail err">The proof image could not be loaded.</p>
                </div>
            </dialog>
        </main>
    </div>
    <script src="assets/app.js"></script>
<?php if (!empty($isSuper)): ?>
    <script src="assets/super.js"></script>
<?php endif; ?>
    <script src="assets/admin.js"></script>
</body>

</html>
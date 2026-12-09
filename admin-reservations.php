<?php
$page = 'reservations';
$title = 'Reservations';
require __DIR__ . '/admin-top.php';
?>
            <div class="sh toolbar">
                <input id="rsearch" class="search" type="search" placeholder="Search name, email, contact no. or reference no." aria-label="Search reservations" autocomplete="off">
                <label class="mu" for="rfilter">Show</label>
                <select id="rfilter">
                    <option value="">All statuses</option>
                    <option>pending</option>
                    <option>approved</option>
                    <option>completed</option>
                    <option>cancelled</option>
                </select>
                <button type="button" class="btn sm ghost" id="delbtn" style="margin-left:auto">Delete records</button>
            </div>
            <style>
                /* Bounded scroll area, scoped to this page */
                .panel.tw.scroll-box{
                    max-height:calc(100vh - 250px);
                    max-height:calc(100dvh - 250px);
                    min-height:240px;
                    padding-top:0 !important; /* header sits flush at the top so rows cannot peek above it */
                    overflow-y:auto;
                    overscroll-behavior:contain;
                    scrollbar-width:thin;
                    scrollbar-color:#D4AF37 rgba(10,34,20,.08);
                }
                .scroll-box::-webkit-scrollbar{width:10px;height:10px}
                .scroll-box::-webkit-scrollbar-track{background:rgba(10,34,20,.08);border-radius:10px}
                .scroll-box::-webkit-scrollbar-thumb{background:#D4AF37;border:2px solid #F5F2EB;border-radius:10px}
                .scroll-box::-webkit-scrollbar-thumb:hover{background:#0A2214}
                .scroll-box::-webkit-scrollbar-corner{background:transparent}
                /* Sticky header (opaque so rows don't show through) */
                #res thead th{
                    position:sticky;top:0;z-index:2;
                    background:#0A2214;color:#F5F2EB;
                    box-shadow:0 2px 0 #D4AF37;
                }
            </style>
            <div class="panel tw scroll-box" id="res-scroll">
                <table id="res"></table>
            </div>
            <nav class="pager" id="res-pager" aria-label="Reservations pages" hidden></nav>
            <script>
                /* Jump back to the top of the list when search or status filter changes */
                (function(){
                    var box=document.getElementById('res-scroll'),
                        s=document.getElementById('rsearch'),
                        f=document.getElementById('rfilter');
                    function top(){ if(box) box.scrollTop=0; }
                    if(s) s.addEventListener('input',top);
                    if(f) f.addEventListener('change',top);
                })();
            </script>
            <?php require __DIR__ . '/admin-refund-dialog.php'; ?>
            <?php $delTarget = 'reservations'; require __DIR__ . '/admin-delete-dialog.php'; ?>
<?php require __DIR__ . '/admin-bottom.php'; ?>

<?php
$page = 'payments';
$title = 'Payments';
require __DIR__ . '/admin-top.php';
?>
            <div class="sh toolbar">
                <input id="psearch" class="search" type="search" placeholder="Search name, email, contact no. or reference no." aria-label="Search payments" autocomplete="off">
                <label class="shlabel" for="pfilter">Show
                    <select id="pfilter" aria-label="Show payments by status">
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </label>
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
                #pays thead th{
                    position:sticky;top:0;z-index:2;
                    background:#0A2214;color:#F5F2EB;
                    box-shadow:0 2px 0 #D4AF37;
                }
            </style>
            <div class="panel tw scroll-box" id="pays-scroll">
                <table id="pays"></table>
            </div>
            <div id="pays-pager" class="pager" hidden></div>
            <script>
                /* Jump back to the top of the list whenever the search or the status filter changes */
                (function(){
                    var box=document.getElementById('pays-scroll'),
                        s=document.getElementById('psearch'),
                        f=document.getElementById('pfilter');
                    if(box&&s) s.addEventListener('input',function(){box.scrollTop=0;});
                    if(box&&f) f.addEventListener('change',function(){box.scrollTop=0;});
                })();
            </script>
<?php $delTarget = 'payments'; require __DIR__ . '/admin-delete-dialog.php'; ?>
<?php require __DIR__ . '/admin-bottom.php'; ?>

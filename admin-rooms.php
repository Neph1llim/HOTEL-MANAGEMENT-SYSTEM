<?php
$page = 'rooms';
$title = 'Rooms & Rates';
require __DIR__ . '/admin-top.php';
?>
            <div class="panel tw">
                <table id="rooms"></table>
            </div>
            <div class="sh toolbar savebar">
                <button id="rsave" class="btn" type="button" disabled>Save All Changes</button>
                <span id="rstate" class="mu"></span>
                <span id="rmsg" class="err"></span>
            </div>
            <style>
                /* Add a room: heading on its own row, then all fields and the button on one line */
                #raf { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 1.3fr auto; align-items: end; gap: .75rem }
                #raf .wfh { grid-column: 1 / -1 }
                #raf label { min-width: 0 }
                #raf input, #raf select { width: 100%; min-width: 0; box-sizing: border-box }
                #raf input[type=file] { padding: .45rem .5rem; font-size: .8rem }
                #raf .btn { white-space: nowrap; margin: 0 }
                @media (max-width: 1000px) { #raf { grid-template-columns: repeat(3, minmax(0, 1fr)) } }
                @media (max-width: 600px) { #raf { grid-template-columns: repeat(2, minmax(0, 1fr)) } }
            </style>
            <form id="raf" class="panel wform compact"><b class="wfh">Add a room</b><label>Name<input name="name" required
                        maxlength="30"></label><label>Type<select name="type">
                        <option value="standard">Standard</option>
                        <option value="family">Family</option>
                        <option value="hall">Event hall</option>
                    </select></label><label>Rate (₱/night)<input type="number" name="rate" min="1"
                        required></label><label>Standard capacity<input type="number" name="base_cap" min="1"
                        value="2" required></label><label>Maximum capacity<input type="number" name="max_cap"
                        min="1" value="3" required></label><label>Image (optional)<input type="file" name="image"
                        accept="image/png,image/jpeg,image/webp"></label><button class="btn">Add room</button></form>
<?php require __DIR__ . '/admin-bottom.php'; ?>

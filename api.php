<?php
require 'config.php';
$a=$_POST['a']??'';
function P($k){return trim($_POST[$k]??'');}
/* guest passwords: 8+ characters with an uppercase letter, a number and a symbol, typed the same twice */
function checkNewPass($pw,$pw2){
 if(!preg_match('/^(?=.*\p{Lu})(?=.*\d)(?=.*[^\p{L}\p{N}\s]).{8,}$/u',$pw))j(['error'=>'The password needs 8+ characters with an uppercase letter, a number and a symbol'],422);
 if($pw!==$pw2)j(['error'=>'Passwords do not match'],422);
}
function guest($pdo){if(empty($_SESSION['gid']))return false;$s=$pdo->prepare('SELECT * FROM guests WHERE id=?');$s->execute([$_SESSION['gid']]);return $s->fetch();}
/* the signed-in staff account, read fresh from the database on every call, so a deactivated, deleted or demoted account loses access at once; false when nobody valid is signed in */
function adminRow($pdo){
 if(empty($_SESSION['admin']))return false;
 $s=$pdo->prepare('SELECT id,username,role,active FROM admins WHERE id=?');$s->execute([$_SESSION['admin']]);$u=$s->fetch();
 if(!$u||!(int)$u['active']){unset($_SESSION['admin'],$_SESSION['admin_name'],$_SESSION['role']);return false;}
 $_SESSION['admin_name']=$u['username'];$_SESSION['role']=$u['role'];return $u;
}
function adm(){global $pdo;if(!adminRow($pdo))j(['error'=>'Login required'],401);}
/* guard for every super admin action: a normal admin is refused even if they call the action directly. Returns the signed-in account. */
function superadm(){global $pdo;$u=adminRow($pdo);if(!$u)j(['error'=>'Login required'],401);if($u['role']!=='superadmin')j(['error'=>'Super admin access only'],403);return $u;}
/* one row in change_logs (Admin > Reports > Change logs and Admin > Super admin > history). Summaries of destructive actions start with Deleted / Deactivated / Password reset / Role: so the history can filter on them. */
function logChange($pdo,$area,$item,$summary){
 $pdo->prepare('INSERT INTO change_logs(admin,area,item,summary) VALUES(?,?,?,?)')->execute([mb_substr($_SESSION['admin_name']??'unknown',0,80),$area,mb_substr((string)$item,0,80),mb_substr((string)$summary,0,500)]);
}
function changeLogRows($pdo,$area,$from,$to,$q,$kind,$withAdmin,$limit){
 $w=[];$p=[];
 if(in_array($area,['room','reward','reward_type','points','password','admin','deletion','content'],true)){$w[]='area=?';$p[]=$area;}
 if(!$withAdmin)$w[]='area<>"admin"';
 if($kind==='destructive')$w[]='(summary LIKE "Deleted%" OR summary LIKE "Deactivated%" OR summary LIKE "Password reset%" OR summary LIKE "Role:%")';
 if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)){$w[]='created_at>=?';$p[]="$from 00:00:00";}
 if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)){$w[]='created_at<?';$p[]=date('Y-m-d',strtotime("$to +1 day"));}
 if($q!==''){$lk='%'.addcslashes($q,'%_\\').'%';$w[]='(admin LIKE ? OR item LIKE ? OR summary LIKE ?)';array_push($p,$lk,$lk,$lk);}
 $s=$pdo->prepare('SELECT id,admin,area,item,summary,DATE_FORMAT(created_at,"%b %e, %Y %l:%i %p") created_at FROM change_logs'.($w?' WHERE '.implode(' AND ',$w):'').' ORDER BY id DESC LIMIT '.(int)$limit);
 $s->execute($p);return $s->fetchAll();
}
/* admin accounts */
function adminList($pdo){
 $o=[];foreach($pdo->query('SELECT id,username,role,active FROM admins ORDER BY role="superadmin" DESC,username')->fetchAll() as $a)$o[]=['id'=>(int)$a['id'],'username'=>$a['username'],'role'=>$a['role'],'active'=>(int)$a['active']];
 return $o;
}
function adminById($pdo,$id){$s=$pdo->prepare('SELECT id,username,role,active FROM admins WHERE id=? FOR UPDATE');$s->execute([$id]);return $s->fetch();}
/* active super admins other than $id (locks them, so two super admins cannot remove each other at the same moment). Call inside a transaction. */
function otherSupers($pdo,$id){$n=0;foreach($pdo->query('SELECT id FROM admins WHERE role="superadmin" AND active=1 FOR UPDATE')->fetchAll() as $x)if((int)$x['id']!==(int)$id)$n++;return $n;}
function adminPwErr($pw){if(mb_strlen($pw)<8)return 'The password needs at least 8 characters';if(strlen($pw)>72)return 'The password can be at most 72 characters';return null;}
function resById($pdo,$id,$lock=false){$s=$pdo->prepare('SELECT * FROM reservations WHERE id=?'.($lock?' FOR UPDATE':''));$s->execute([$id]);return $s->fetch();}
/* deletion requests. Eligible = completed reservations, or cancelled ones with no refund pending (refund settled or none); their payments go with them. Reservations match by created_at month, payments by the month they were submitted. Vouchers and notifications have no foreign key to reservations and are kept. */
const DEL_OK='(r.status="completed" OR (r.status="cancelled" AND r.refund_status<>"pending"))';
/* 'YYYY-MM' from/to -> [start, end) datetimes, or an error message string */
function delRange($f,$t){
 if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$f)||!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$t))return 'Choose a valid From and To month';
 if($f>$t)return 'The From month must not be after the To month';
 return ["$f-01 00:00:00",date('Y-m-d 00:00:00',strtotime("$t-01 +1 month"))];
}
/* records in range: found, eligible, skipped. $lock = FOR UPDATE (call inside a transaction) */
function delCount($pdo,$tg,$rg,$lock=false){
 $pay=$tg==='payments';$c=$pay?'p':'r';
 $s=$pdo->prepare('SELECT COUNT(*) found,COALESCE(SUM('.DEL_OK.'),0) eligible FROM '.($pay?'payments p JOIN reservations r ON r.id=p.reservation_id':'reservations r')." WHERE $c.created_at>=? AND $c.created_at<?".($lock?' FOR UPDATE':''));
 $s->execute($rg);$x=$s->fetch();
 return ['found'=>(int)$x['found'],'eligible'=>(int)$x['eligible'],'skipped'=>(int)$x['found']-(int)$x['eligible']];
}
function delRows($pdo,$w,$o,$p=[],$lim=100){
 $s=$pdo->prepare('SELECT id,target,from_month,to_month,requested_by,record_count,status,reviewed_by,DATE_FORMAT(reviewed_at,"%b %e, %Y %l:%i %p") reviewed_at,note,DATE_FORMAT(created_at,"%b %e, %Y %l:%i %p") created_at FROM deletion_requests WHERE '.$w.' ORDER BY '.$o.' LIMIT '.(int)$lim);
 $s->execute($p);return $s->fetchAll();
}
/* what the wheel needs to draw each slice: its name and kind (VIP slices are gold) */
function wheelSlices($pr){$o=[];foreach($pr as $p)$o[]=['label'=>$p['label'],'kind'=>$p['base']];return $o;}
/* a voucher can be given as its id or as its code (VCH-<id>); returns the id or null */
function vid($v){$v=strtoupper(trim((string)$v));if($v==='')return null;if(preg_match('/^(?:VCH-?)?0*(\d+)$/',$v,$m))return (int)$m[1];return -1;}
/* price a stay with an optional voucher. Free-night vouchers are checked against the selected room and capped at the nights booked. */
function vquote($pdo,$room,$ci,$co,$pax,$vid,$gid){
 if(!$vid)return quote($pdo,$room,$ci,$co,$pax,null,$gid);
 $q=quote($pdo,$room,$ci,$co,$pax,null,null);                 /* list price: no VIP, no voucher */
 if(!isset($q['nights']))return $q;
 $s=$pdo->prepare('SELECT * FROM vouchers WHERE id=? AND guest_id=? AND status="unused"');$s->execute([$vid,(int)$gid]);$v=$s->fetch();
 if(!$v)return ['error'=>'Voucher not valid']+$q;
 $s=$pdo->prepare('SELECT name,type,rate FROM rooms WHERE id=?');$s->execute([$room]);$r=$s->fetch();
 $info=['kind'=>$v['kind'],'prize'=>$v['prize'],'status'=>'full','pct'=>(int)$v['pct'],'free_nights'=>0,'allowed'=>0,'note'=>''];$d=0;
 if($v['kind']==='pct'){
  $d=round($q['sub']*$v['pct']/100,2);$info['note']=$v['pct'].'% off the room rate ('.peso($d).')';
 }elseif(strpos($v['kind'],'free_')===0&&$v['kind']!=='free_food'){
  $type=$v['room_type']?:(preg_match('/^free_(standard|family)$/',$v['kind'],$m)?$m[1]:null);   /* old vouchers store the type in the kind */
  $allowed=max(1,(int)($v['nights']?:2));$bad='';
  if($r['type']==='hall')$bad='Free-night vouchers cannot be used for the Event Hall';
  elseif($v['room_id']&&(int)$v['room_id']!==(int)$room){$n=$pdo->prepare('SELECT name FROM rooms WHERE id=?');$n->execute([$v['room_id']]);$bad='This voucher is only for '.($n->fetchColumn()?:'another room').', not '.$r['name'];}
  elseif(!$v['room_id']&&$type&&$type!==$r['type'])$bad='This voucher is only for '.($type==='family'?'Family':'Standard').' rooms, not '.$r['name'];
  if($bad)return ['error'=>$bad,'voucher'=>array_merge($info,['status'=>'none','note'=>$bad])]+$q;
  $free=min((int)$q['nights'],$allowed);$d=$r['rate']*$free;
  $info['free_nights']=$free;$info['allowed']=$allowed;
  if($q['nights']>$allowed){$info['status']='partial';$info['note']="covers $free of your {$q['nights']} nights; the other ".($q['nights']-$free).' night(s) are charged at the regular rate';}
  elseif($q['nights']<$allowed)$info['note']="covers all {$q['nights']} of your night(s) (the voucher allows $allowed)";
  else $info['note']="covers all $free night(s)";
 }else return ['error'=>'This voucher cannot be used for room bookings']+$q;
 $q['disc']=$d;$q['total']=$q['sub']+$q['extra']-$d;$q['down']=round($q['total']/2,2);$q['voucher']=$info;
 return $q;
}

/* days a new voucher stays valid (settings.voucher_days, default 30) */
function voucherDays($pdo){$d=(int)$pdo->query("SELECT v FROM settings WHERE k='voucher_days'")->fetchColumn();return $d>0?$d:30;}
/* true when this guest's voucher is past its use-by time */
function vexpired($pdo,$vid,$gid,$lock=false){
 if(!$vid||!$gid)return false;
 $s=$pdo->prepare('SELECT expires_at IS NOT NULL AND expires_at<NOW() FROM vouchers WHERE id=? AND guest_id=?'.($lock?' FOR UPDATE':''));
 $s->execute([$vid,$gid]);return (bool)$s->fetchColumn();
}
/* validates the room form fields shared by room_save and room_add; returns an error text or null */
function roomErr($pdo,$id,$d=null,$skip=[]){
 $d=$d??['name'=>P('name'),'rate'=>P('rate'),'base_cap'=>P('base_cap'),'max_cap'=>P('max_cap')];
 $n=trim((string)($d['name']??''));$rate=(int)($d['rate']??0);$b=(int)($d['base_cap']??0);$m=(int)($d['max_cap']??0);
 if($n===''||strlen($n)>30)return 'Enter a room name (up to 30 characters)';
 if($rate<1)return 'The rate must be at least ₱1';
 if($b<1||$m<$b)return 'Capacities must be at least 1, and the maximum cannot be lower than the standard capacity';
 /* rooms the caller is saving together with this one are checked against each other by the caller */
 $ex=implode(',',array_map('intval',array_merge([$id],$skip)));
 $s=$pdo->prepare("SELECT id FROM rooms WHERE LOWER(name)=LOWER(?) AND deleted=0 AND id NOT IN($ex)");$s->execute([$n]);
 return $s->fetch()?'Another room already has that name':null;
}
/* room image upload: roomImgErr() validates the uploaded file (returns an error text or null, sets $ext when a valid file was sent); roomImgSave() stores it and returns its path */
function roomImgErr(&$ext){
 $ext=null;$f=$_FILES['image']??null;
 if(!$f||$f['error']===UPLOAD_ERR_NO_FILE)return null;
 $bad='Upload a PNG, JPG or WEBP image under 3 MB';
 if($f['error']!==UPLOAD_ERR_OK||$f['size']>3000000||!is_uploaded_file($f['tmp_name']))return $bad;
 $e=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])]??null;
 if(!$e||!@getimagesize($f['tmp_name']))return $bad;
 $ext=$e;return null;
}
function roomImgSave($pdo,$id,$ext){
 if(!$ext)return null;
 $dir=__DIR__.'/assets/img/rooms';if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new Exception('Could not create the room images folder');
 $name="room-$id-".time().".$ext";
 if(!move_uploaded_file($_FILES['image']['tmp_name'],"$dir/$name"))throw new Exception('Could not save the image');
 $s=$pdo->prepare('SELECT image FROM rooms WHERE id=?');$s->execute([$id]);$old=(string)$s->fetchColumn();
 $pdo->prepare('UPDATE rooms SET image=? WHERE id=?')->execute(["assets/img/rooms/$name",$id]);
 if(strpos($old,'assets/img/rooms/')===0&&is_file(__DIR__.'/'.$old))@unlink(__DIR__.'/'.$old);
 return "assets/img/rooms/$name";
}
/* site content (Admin > Website content, super admin). contentTextErr() checks one text value against the siteKeys() registry: returns an error text or null, and sets $out to the cleaned value. Images use roomImgErr() for the same checks as room images. */
function contentTextErr($k,$v,&$out){
 $r=siteKeys()[$k]??null;
 if(!$r||$r['type']==='image')return 'Unknown content key';
 if(!is_scalar($v)||!mb_check_encoding((string)$v,'UTF-8'))return "{$r['label']}: enter plain text";
 $v=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',str_replace(["\r\n","\r"],"\n",(string)$v));
 $v=$r['type']==='textarea'?trim($v):trim(preg_replace('/\s+/u',' ',$v));
 if($v==='')return "{$r['label']} cannot be empty (use Reset to restore the default)";
 if(mb_strlen($v)>$r['max'])return "{$r['label']} can be at most {$r['max']} characters";
 if($r['type']==='email'&&!filter_var($v,FILTER_VALIDATE_EMAIL))return 'Enter a valid email address';
 $out=$v;return null;
}
function contentLabel($r){return $r['page'].': '.$r['label'];}
/* deletes an uploaded content image from uploads/ (only files this feature made: uploads/site-*) */
function contentImgDrop($p){$p=(string)$p;if(strpos($p,'uploads/site-')===0&&strpos($p,'..')===false&&is_file(__DIR__.'/'.$p))@unlink(__DIR__.'/'.$p);}
/* stores the uploaded image of one content key in uploads/ (the old file is removed) and returns its path */
function contentImgSave($pdo,$k,$ext,$by){
 $dir=__DIR__.'/uploads';if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new Exception('Could not create the uploads folder');
 $name="site-$k-".time().'-'.bin2hex(random_bytes(3)).".$ext";
 if(!move_uploaded_file($_FILES['image']['tmp_name'],"$dir/$name"))throw new Exception('Could not save the image');
 $s=$pdo->prepare('SELECT v FROM site_content WHERE k=?');$s->execute([$k]);$old=(string)$s->fetchColumn();
 try{$pdo->prepare('INSERT INTO site_content(k,v,updated_by,updated_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE v=VALUES(v),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)')->execute([$k,"uploads/$name",$by,date('Y-m-d H:i:s')]);}
 catch(Throwable $e){@unlink("$dir/$name");throw $e;}
 contentImgDrop($old);siteContent($pdo,true);
 return "uploads/$name";
}
try{switch($a){
case 'search':
 $g=guest($pdo);$out=[];
 $v=vid(P('voucher'));$x=vexpired($pdo,$v,$g['id']??null);
 foreach($pdo->query('SELECT * FROM rooms WHERE active=1 ORDER BY id')->fetchAll() as $r){
  $q=vquote($pdo,$r['id'],P('ci'),P('co'),(int)P('pax'),$x?null:$v,$g['id']??null);
  if(!empty($q['fatal']))j($q,422);
  if($x)$q['error']=$q['error']??'This voucher has expired';
  $q['room']=$r;$q['free']=avail($pdo,$r['id'],P('ci'),P('co'));$out[]=$q;}
 j(['rooms'=>$out]);
case 'quote': /* live price for one room: used by the Make Reservation summary, updates as dates, guests or voucher change */
 $g=guest($pdo);$vid=vid(P('voucher'));$x=vexpired($pdo,$vid,$g['id']??null);
 $q=vquote($pdo,(int)P('room'),P('ci'),P('co'),(int)P('pax'),$x?null:$vid,$g['id']??null);
 if($x&&empty($q['fatal']))$q['error']=$q['error']??'This voucher has expired';
 if($vid&&!$g)$q=['error'=>'Log in to use a voucher']+(isset($q['nights'])?$q:[]);
 $q['free']=empty($q['fatal'])&&avail($pdo,(int)P('room'),P('ci'),P('co'));
 $q['voucher_ok']=$vid&&!isset($q['error']);
 j($q);
case 'calendar': /* public: which nights are taken, for the availability calendar on the booking page */
 $m=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',P('month'))?P('month'):date('Y-m');
 $first="$m-01";$next=date('Y-m-d',strtotime("$first +1 month"));
 $s=$pdo->prepare('SELECT room_id,checkin,checkout FROM reservations WHERE status IN("pending","approved") AND checkin<? AND checkout>?');$s->execute([$next,$first]);
 j(['month'=>$m,'today'=>date('Y-m-d'),'rooms'=>$pdo->query('SELECT id,name,type FROM rooms WHERE active=1 ORDER BY id')->fetchAll(),'bookings'=>$s->fetchAll()]);
case 'book':
 if(!P('agree'))j(['error'=>'Please accept the Terms & Conditions'],422);
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in to book'],401);
 $pdo->beginTransaction();
 $pdo->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE')->execute([P('room')]);
 $gid=$g['id'];
 $vid=vid(P('voucher'));
 if(vexpired($pdo,$vid,$gid,true)){$pdo->rollBack();j(['error'=>'This voucher has expired'],409);}
 $q=vquote($pdo,(int)P('room'),P('ci'),P('co'),(int)P('pax'),$vid,$gid);
 if(isset($q['error'])||!avail($pdo,P('room'),P('ci'),P('co'))){$pdo->rollBack();j(['error'=>$q['error']??'Sorry, this room was just booked'],409);}
 $ref='BV'.strtoupper(bin2hex(random_bytes(3)));
 $free=$q['total']<=0; /* a voucher covers the whole stay: nothing to pay, so it is approved straight away */
 $pdo->prepare('INSERT INTO reservations(ref,guest_id,room_id,checkin,checkout,pax,extra_fee,discount,total,downpayment,voucher_id,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$ref,$gid,P('room'),P('ci'),P('co'),(int)P('pax'),$q['extra'],$q['disc'],$q['total'],$q['down'],$vid,$free?'approved':'pending']);
 if($vid)$pdo->prepare('UPDATE vouchers SET status="used" WHERE id=?')->execute([$vid]);
 notify($pdo,$gid,$free?"Reservation $ref is confirmed. Your voucher covers the whole stay, so there is nothing to pay.":"Reservation $ref received. Please pay the downpayment of ".peso($q['down'])." and upload your proof of payment within ".HOLD_HOURS." hours, or the room will be released.");
 $pdo->commit();j(['ref'=>$ref,'total'=>$q['total'],'down'=>$q['down'],'hold_hours'=>HOLD_HOURS,'free'=>$free]);
case 'pay':
 $g=guest($pdo);$s=$pdo->prepare('SELECT * FROM reservations WHERE ref=? AND guest_id=?');$s->execute([P('ref'),$g['id']??0]);$r=$s->fetch();
 if($r&&$r['status']=='cancelled'&&$r['cancel_reason']=='expired')j(['error'=>'This reservation expired because no payment was received in time. Please make a new reservation.'],422);
 if(!$r||$r['status']!='pending')j(['error'=>'Reservation not found or not awaiting payment'],404);
 $s=$pdo->prepare('SELECT COUNT(*) c FROM payments WHERE reservation_id=? AND status="pending"');$s->execute([$r['id']]);
 if($s->fetch()['c'])j(['error'=>'Your payment is already waiting to be verified'],422);
 if(!P('ref_no')||(float)P('amount')<=0)j(['error'=>'Enter the payment reference number and amount paid'],422);
 if(mb_strlen(P('ref_no'))<10||mb_strlen(P('ref_no'))>20)j(['error'=>'The payment reference number must be 10 to 20 characters'],422);
 $f=$_FILES['proof']??null;
 if(!$f||$f['error']||$f['size']>3000000||!preg_match('/\.(png|jpe?g)$/i',$f['name'])||!($i=@getimagesize($f['tmp_name']))||!in_array($i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true))j(['error'=>'Upload a PNG or JPG/JPEG image under 3 MB'],422);
 $fn=bin2hex(random_bytes(12)).image_type_to_extension($i[2]);
 if(!is_dir('uploads'))mkdir('uploads');
 move_uploaded_file($f['tmp_name'],"uploads/$fn");
 $pdo->prepare('INSERT INTO payments(reservation_id,amount,ref_no,proof) VALUES(?,?,?,?)')->execute([$r['id'],(float)P('amount'),P('ref_no'),$fn]);
 notify($pdo,$r['guest_id'],"Payment proof for {$r['ref']} submitted. The hotel will verify it shortly.");
 j(['ok'=>1]);
case 'pay_status':
 adm();$n=P('s');if(!in_array($n,['verified','rejected']))j(['error'=>'Invalid change'],422);
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT * FROM payments WHERE id=? FOR UPDATE');$s->execute([P('id')]);$p=$s->fetch();
 if(!$p||$p['status']!='pending'){$pdo->rollBack();j(['error'=>'Payment already reviewed'],422);}
 $pdo->prepare('UPDATE payments SET status=? WHERE id=?')->execute([$n,$p['id']]);
 $r=resById($pdo,$p['reservation_id'],true);
 if($n=='verified'){
  $paid=paidSum($pdo,$r['id']);
  $up=$pdo->prepare('UPDATE reservations SET status="approved" WHERE id=? AND status="pending"');$up->execute([$r['id']]);
  if($up->rowCount())notify($pdo,$r['guest_id'],"Payment verified. Reservation {$r['ref']} is approved. The balance of ".peso(balanceDue($r,$paid))." is payable at check-in.");
  /* proof that was already pending when the reservation got cancelled: the money was received, so queue it for refund */
  elseif($r['status']=='cancelled'&&$r['refund_status']!='refunded')$pdo->prepare('UPDATE reservations SET refund_status="pending",refund_amount=? WHERE id=?')->execute([$paid,$r['id']]);
 }elseif($r['status']=='pending')
  notify($pdo,$r['guest_id'],"Your payment proof for {$r['ref']} was rejected. Please upload a clear proof of payment within ".HOLD_HOURS." hours, or the room will be released.");
 $pdo->commit();j(['ok'=>1]);
case 'pay_revert': /* put a verified or rejected payment back to pending so it can be reviewed again */
 adm();
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT * FROM payments WHERE id=? FOR UPDATE');$s->execute([P('id')]);$p=$s->fetch();
 if(!$p||!in_array($p['status'],['verified','rejected'])){$pdo->rollBack();j(['error'=>'Only a verified or rejected payment can be set back to pending'],422);}
 $r=resById($pdo,$p['reservation_id'],true);
 if($r['status']=='completed'){$pdo->rollBack();j(['error'=>'This reservation is already completed, so its payments can no longer be changed'],422);}
 if($r['refund_status']=='refunded'){$pdo->rollBack();j(['error'=>'A refund was already recorded for this reservation, so its payments can no longer be changed'],422);}
 $pdo->prepare('UPDATE payments SET status="pending" WHERE id=?')->execute([$p['id']]);
 if($p['status']=='verified'){
  $paid=paidSum($pdo,$r['id']); /* what is still verified without this payment */
  if($r['status']=='approved'&&$paid<=0)$pdo->prepare('UPDATE reservations SET status="pending" WHERE id=?')->execute([$r['id']]); /* it was approved only because of this payment */
  elseif($r['status']=='cancelled'&&$r['refund_status']=='pending'){
   if($paid>0)$pdo->prepare('UPDATE reservations SET refund_amount=LEAST(refund_amount,?) WHERE id=?')->execute([$paid,$r['id']]);
   else $pdo->prepare('UPDATE reservations SET refund_status="none",refund_amount=0 WHERE id=?')->execute([$r['id']]);
  }
 }
 notify($pdo,$r['guest_id'],"Your payment for reservation {$r['ref']} is back under review. The hotel will verify it shortly.");
 $pdo->commit();j(['ok'=>1]);
case 'register':
 $pw=$_POST['pass']??'';
 $nameRe='/^[\p{L}\p{M}]+(?:[ \'\-][\p{L}\p{M}]+)*$/u';
 $fn=preg_replace('/\s+/u',' ',P('first_name'));$ln=preg_replace('/\s+/u',' ',P('last_name'));
 $fn=trim((string)$fn);$ln=trim((string)$ln);$nm=$fn.' '.$ln;
 $ph=preg_replace('/\D+/','',P('mobile_number')!==''?P('mobile_number'):P('phone'));
 if($fn===''||$ln==='')j(['error'=>'Enter your first and last name'],422);
 if(mb_strlen($fn)>60||mb_strlen($ln)>60)j(['error'=>'First and last name can be up to 60 characters each'],422);
 if(!preg_match($nameRe,$fn)||!preg_match($nameRe,$ln))j(['error'=>'Names can only contain letters, spaces, apostrophes and hyphens'],422);
 if(!filter_var(P('email'),FILTER_VALIDATE_EMAIL))j(['error'=>'That email address is not valid'],422);
 if(!preg_match('/^09\d{9}$/',$ph))j(['error'=>'Mobile number must be 11 digits starting with 09'],422);
 checkNewPass($pw,$_POST['pass2']??'');
 $s=$pdo->prepare('SELECT id,pass FROM guests WHERE email=?');$s->execute([P('email')]);$old=$s->fetch();
 if($old&&$old['pass'])j(['error'=>'That email is already registered'],409);
 if($old){ /* a walk-in guest the hotel already recorded with this email: attach the new login to that record so points carry over */
  $pdo->prepare('UPDATE guests SET name=?,first_name=?,last_name=?,phone=?,pass=? WHERE id=?')->execute([$nm,$fn,$ln,$ph,password_hash($pw,PASSWORD_DEFAULT),$old['id']]);$gid=$old['id'];
 }else{
  $pdo->prepare('INSERT INTO guests(name,first_name,last_name,email,phone,pass) VALUES(?,?,?,?,?,?)')->execute([$nm,$fn,$ln,P('email'),$ph,password_hash($pw,PASSWORD_DEFAULT)]);$gid=$pdo->lastInsertId();}
 session_regenerate_id(true);$_SESSION['gid']=$gid;j(['ok'=>1]);
case 'glogin':
 $s=$pdo->prepare('SELECT * FROM guests WHERE email=?');$s->execute([P('email')]);$u=$s->fetch();
 if(!$u||!$u['pass']||!password_verify($_POST['pass']??'',$u['pass']))j(['error'=>'Wrong email or password'],401);
 session_regenerate_id(true);$_SESSION['gid']=$u['id'];j(['ok'=>1]);
case 'forgot': /* reset by full name + registered email. Not proof of ownership: add an emailed code before going live */
 $pw=$_POST['pass']??'';
 checkNewPass($pw,$_POST['pass2']??'');
 $norm=function($v){return mb_strtolower(trim((string)preg_replace('/\s+/u',' ',(string)$v)));};
 /* at most 5 wrong tries per email every 15 minutes */
 $tf=sys_get_temp_dir().'/bv_reset_'.sha1($norm(P('email')));
 $tries=array_filter(is_file($tf)?(array)json_decode(file_get_contents($tf),true):[],function($at){return $at>time()-900;});
 if(count($tries)>=5)j(['error'=>'Too many attempts. Try again in 15 minutes.'],429);
 $s=$pdo->prepare('SELECT id,name,pass FROM guests WHERE email=?');$s->execute([P('email')]);$u=$s->fetch();
 if(!$u||!$u['pass']||$norm($u['name'])!==$norm(P('fullname'))){
  $tries[]=time();file_put_contents($tf,json_encode(array_values($tries)),LOCK_EX);
  j(['error'=>'Those details do not match an account'],422);}
 $pdo->prepare('UPDATE guests SET pass=? WHERE id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$u['id']]);
 notify($pdo,$u['id'],'Your password was reset. If this was not you, contact the hotel.');
 if(is_file($tf))unlink($tf);
 j(['ok'=>1]);
case 'glogout':unset($_SESSION['gid']);j(['ok'=>1]);
case 'profile':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $fn=P('first_name');$ln=P('last_name');
 if($fn===''||$ln===''||mb_strlen($fn)>50||mb_strlen($ln)>50||strlen(P('phone'))<7)j(['error'=>'Enter your first name, last name and a valid mobile number'],422);
 $pdo->prepare('UPDATE guests SET name=?,first_name=?,last_name=?,phone=? WHERE id=?')->execute([$fn.' '.$ln,$fn,$ln,P('phone'),$g['id']]);
 $np=$_POST['new_pass']??'';
 if($np!==''){if(!password_verify($_POST['cur_pass']??'',$g['pass']))j(['error'=>'Current password is wrong'],422);if(strlen($np)<6)j(['error'=>'New password needs at least 6 characters'],422);
  $pdo->prepare('UPDATE guests SET pass=? WHERE id=?')->execute([password_hash($np,PASSWORD_DEFAULT),$g['id']]);}
 j(['ok'=>1]);
case 'mybookings':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $s=$pdo->prepare('SELECT r.ref,r.checkin,r.checkout,r.pax,r.total,r.downpayment,r.status,r.cancel_reason,r.refund_status,r.refund_amount,r.created_at,m.name room,
  (SELECT p.status FROM payments p WHERE p.reservation_id=r.id ORDER BY p.id DESC LIMIT 1) pay,
  (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.reservation_id=r.id AND p.status="verified") paid,
  (SELECT MAX(p.created_at) FROM payments p WHERE p.reservation_id=r.id AND p.status="rejected") rej
  FROM reservations r JOIN rooms m ON m.id=r.room_id WHERE r.guest_id=? ORDER BY r.id DESC');$s->execute([$g['id']]);
 $rows=$s->fetchAll();foreach($rows as &$x){$c=cancelInfo($x);
  $x['can_cancel']=$c['ok']&&$x['pay']!='pending'; /* a proof under review has to be settled by the hotel first */
  $x['refundable']=$c['refundable'];
  $x['balance']=in_array($x['status'],['approved','completed'])?balanceDue($x,$x['paid']):0;
  $x['expires']=($x['status']=='pending'&&$x['pay']!='pending')?date('M j, g:i A',strtotime(max($x['created_at'],(string)$x['rej']))+HOLD_HOURS*3600):null;
  unset($x['rej'],$x['created_at']);}unset($x);
 j(['res'=>$rows]);
case 'cancel_booking':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT * FROM reservations WHERE ref=? AND guest_id=? FOR UPDATE');$s->execute([P('ref'),$g['id']]);$r=$s->fetch();
 if(!$r){$pdo->rollBack();j(['error'=>'Reservation not found'],404);}
 $c=cancelInfo($r);
 $s=$pdo->prepare('SELECT COUNT(*) c FROM payments WHERE reservation_id=? AND status="pending"');$s->execute([$r['id']]);
 if(!$c['ok']||$s->fetch()['c']){$pdo->rollBack();j(['error'=>'This reservation cannot be cancelled online right now. Please contact the hotel.'],422);}
 $refund=cancelRes($pdo,$r,'guest',$c['refundable']);
 $pdo->commit();j(['ok'=>1,'refundable'=>$c['refundable'],'refund'=>$refund]);
case 'notes':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $s=$pdo->prepare('SELECT id,msg,is_read,created_at FROM notifications WHERE guest_id=? ORDER BY id DESC LIMIT '.max(1,min(100,(int)(P('limit')?:30))));$s->execute([$g['id']]);
 j(['notes'=>$s->fetchAll()]);
case 'notes_read':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $id=(int)P('id'); /* one notification when an id is sent, otherwise all of them */
 $pdo->prepare('UPDATE notifications SET is_read=1 WHERE guest_id=?'.($id?' AND id=?':''))->execute($id?[$g['id'],$id]:[$g['id']]);
 $u=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE guest_id=? AND is_read=0');$u->execute([$g['id']]);j(['ok'=>1,'unread'=>(int)$u->fetchColumn()]);
case 'notes_count': /* unread total for the navbar bell */
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $u=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE guest_id=? AND is_read=0');$u->execute([$g['id']]);j(['unread'=>(int)$u->fetchColumn()]);
case 'lookup':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $v=$pdo->prepare('SELECT id,prize,kind,CONCAT("VCH-",id) code,DATE_FORMAT(expires_at,"%b %e, %Y") expires,DATEDIFF(expires_at,CURDATE()) days_left,(expires_at IS NOT NULL AND expires_at<NOW()) expired FROM vouchers WHERE guest_id=? AND status="unused" ORDER BY expires_at IS NULL,expires_at');
 $v->execute([$g['id']]);$ok=[];$old=[];
 foreach($v->fetchAll() as $x){if((int)$x['expired'])$old[]=$x;else $ok[]=$x;}
 $u=$pdo->prepare('SELECT COUNT(*) c FROM notifications WHERE guest_id=? AND is_read=0');$u->execute([$g['id']]);
 j(['guest'=>['name'=>$g['name'],'first_name'=>$g['first_name']??null,'last_name'=>$g['last_name']??null,'email'=>$g['email'],'phone'=>$g['phone'],'points'=>(int)$g['points'],'vip'=>(int)$g['vip']],'vouchers'=>$ok,'expired_vouchers'=>$old,'unread'=>(int)$u->fetch()['c']]);
case 'wheel': /* public: the enabled rewards in wheel order, so the wheel on the Rewards page always matches Admin > Rewards */
 j(['prizes'=>wheelSlices(wheelPrizes($pdo))]);
case 'spin':
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT points FROM guests WHERE id=? FOR UPDATE');$s->execute([$g['id']]);$pts=(int)$s->fetch()['points'];
 if($pts<SPIN_COST){$pdo->rollBack();j(['error'=>'You need '.SPIN_COST.' points to spin'],422);}
 $pr=wheelPrizes($pdo);
 /* chances are percentages with up to 2 decimals, so they are weighed in hundredths of a percent */
 $tot=0;foreach($pr as $k=>$p){$pr[$k]['w']=(int)round((float)$p['chance']*100);$tot+=$pr[$k]['w'];}
 if(!$pr||$tot<1){$pdo->rollBack();j(['error'=>'The rewards wheel is not available right now'],422);}
 $x=random_int(1,$tot);$c=0;$i=count($pr)-1;foreach($pr as $k=>$p){$c+=$p['w'];if($x<=$c){$i=$k;break;}}
 $p=$pr[$i];
 $pdo->prepare('UPDATE guests SET points=points-?'.($p['base']=='vip'?',vip=1':'').' WHERE id=?')->execute([SPIN_COST,$g['id']]);
 /* the voucher keeps its own copy of what it is worth (name, discount, room, nights), so editing or deleting the reward later never changes vouchers already won */
 if($p['base']!='vip'){$fr=$p['base']=='free_room';$pdo->prepare('INSERT INTO vouchers(guest_id,prize,kind,pct,room_id,room_type,nights,expires_at) VALUES(?,?,?,?,?,?,?,TIMESTAMP(CURDATE()+INTERVAL '.voucherDays($pdo).' DAY,"23:59:59"))')->execute([$g['id'],$p['label'],$p['base'],$p['base']=='pct'?(int)$p['pct']:0,$fr?$p['room_id']:null,$fr?$p['room_type']:null,$fr?(int)$p['nights']:2]);}
 notify($pdo,$g['id'],$p['base']=='vip'?'Congratulations! You won VIP status: '.$p['label'].'.':'You spun the rewards wheel and won: '.$p['label'].'. Find it under My Vouchers.');
 $pdo->commit();j(['index'=>$i,'prize'=>$p['label'],'points'=>$pts-SPIN_COST,'prizes'=>wheelSlices($pr)]);

case 'mini_status': case 'mini_start': case 'mini_claim': /* daily minigames 'toss' and 'catch': 1 claim per game per day, max 5 points each */
 $g=guest($pdo);if(!$g)j(['error'=>'Please log in'],401);
 $s=$pdo->prepare('SELECT COUNT(*) FROM reservations WHERE guest_id=? AND status="completed"');$s->execute([$g['id']]);$ok=(int)$s->fetchColumn()>0;
 $s=$pdo->prepare('SELECT game,points FROM minigame_claims WHERE guest_id=? AND day=CURDATE()');$s->execute([$g['id']]);
 $done=['toss'=>0,'catch'=>0];foreach($s->fetchAll() as $x)$done[$x['game']]=(int)$x['points'];
 if($a=='mini_status')j(['eligible'=>$ok,'claimed'=>$done,'cap'=>5]);
 $gm=P('game');if(!isset($done[$gm]))j(['error'=>'Unknown game'],422);
 if(!$ok)j(['error'=>'Complete a stay to earn points from minigames'],403);
 if($done[$gm])j(['error'=>'You already claimed this game today. Come back tomorrow'],422);
 if($a=='mini_start'){$_SESSION['mini'][$gm]=microtime(true);j(['ok'=>1]);}
 /* mini_claim: a round must have been started and fully played (18 s) */
 $t=$_SESSION['mini'][$gm]??0;unset($_SESSION['mini'][$gm]);$el=microtime(true)-$t;
 if(!$t||$el<16||$el>600)j(['error'=>'Play a full round first'],422);
 $sc=max(0,min(60,(int)P('score')));
 $pts=min(5,$gm=='toss'?$sc:intdiv($sc,3)); /* toss: 1 point per basket. catch: 1 point per 3 score. both capped at 5 */
 if($pts<1)j(['error'=>'Score too low to earn points. Play again!'],422);
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT points FROM guests WHERE id=? FOR UPDATE');$s->execute([$g['id']]);$have=(int)$s->fetch()['points'];
 $c=$pdo->prepare('SELECT 1 FROM minigame_claims WHERE guest_id=? AND game=? AND day=CURDATE()');$c->execute([$g['id'],$gm]);
 if($c->fetch()){$pdo->rollBack();j(['error'=>'You already claimed this game today. Come back tomorrow'],422);}
 $pdo->prepare('INSERT INTO minigame_claims(guest_id,game,day,points) VALUES(?,?,CURDATE(),?)')->execute([$g['id'],$gm,$pts]);
 $pdo->prepare('UPDATE guests SET points=points+? WHERE id=?')->execute([$pts,$g['id']]);
 notify($pdo,$g['id'],'You earned '.$pts.' point'.($pts>1?'s':'').' from '.($gm=='toss'?'Golden Token Toss':'Resort Harvest Catch').' today.');
 $pdo->commit();j(['points'=>$pts,'total'=>$have+$pts]);

/* ================= staff ================= */
case 'login':
 $s=$pdo->prepare('SELECT * FROM admins WHERE username=?');$s->execute([P('user')]);$u=$s->fetch();
 if(!$u||!password_verify($_POST['pass']??'',$u['pass']))j(['error'=>'Wrong username or password'],401);
 if(!(int)$u['active'])j(['error'=>'This account has been deactivated. Ask a super admin to reactivate it.'],403);
 session_regenerate_id(true);$_SESSION['admin']=$u['id'];$_SESSION['admin_name']=$u['username'];$_SESSION['role']=$u['role'];j(['ok'=>1,'role'=>$u['role']]);
case 'logout':session_destroy();j(['ok'=>1]);
case 'admin_pass': /* Admin > Change password: the signed-in admin proves the current password, then the new one is stored hashed */
 adm();
 $s=$pdo->prepare('SELECT * FROM admins WHERE id=?');$s->execute([$_SESSION['admin']]);$u=$s->fetch();
 if(!$u){session_destroy();j(['error'=>'Login required'],401);}
 $cur=(string)($_POST['cur']??'');$new=(string)($_POST['new']??'');$cf=(string)($_POST['confirm']??''); /* passwords are never trimmed */
 if($cur==='')j(['error'=>'Enter your current password.'],422);
 if(!password_verify($cur,$u['pass']))j(['error'=>'Your current password is incorrect.'],422);
 $len=function_exists('mb_strlen')?mb_strlen($new,'UTF-8'):strlen($new);
 if($len<8)j(['error'=>'The new password must be at least 8 characters.'],422);
 if(strlen($new)>72)j(['error'=>'The new password is too long (72 bytes at most).'],422); /* bcrypt ignores everything after 72 bytes */
 if($new===$cur)j(['error'=>'The new password must be different from your current password.'],422);
 if($new!==$cf)j(['error'=>'The new password and its confirmation do not match.'],422);
 $pdo->prepare('UPDATE admins SET pass=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);
 try{ /* audit trail for Reports > change logs: who and when only, never a password or hash */
  $pdo->prepare('INSERT INTO change_logs(admin,area,item,summary) VALUES(?,?,?,?)')->execute([$u['username'],'password',$u['username'],'Password changed']);
 }catch(Throwable $e){error_log('admin_pass: change log not written: '.$e->getMessage());}
 session_regenerate_id(true);j(['ok'=>1]);
case 'dash':
 adm();
 /* Overview is scoped to one calendar month (default: the current one, never more than 1 month ahead).
    Reservations belong to the month they were booked in; payments to the month they were submitted/received in.
    Nothing is deleted when a month ends: the Payments and Reservations tabs always list everything. */
 $nowM=date('Y-m');$maxM=date('Y-m',strtotime(date('Y-m-01').' +1 month'));
 $month=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',P('month'))?P('month'):$nowM;
 if($month>$maxM)$month=$maxM;
 $ms="$month-01";$me=date('Y-m-d',strtotime("$ms +1 month"));
 $paidSub='(SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.reservation_id=r.id AND p.status="verified")';
 $q=$pdo->prepare('SELECT SUM(status="pending") pending,SUM(status="approved") approved,SUM(status="completed") completed,SUM(status="cancelled") cancelled,COUNT(*) bookings,
  SUM(refund_status="pending") refunds_n,COALESCE(SUM(IF(refund_status="pending",refund_amount,0)),0) refunds_amt FROM reservations WHERE created_at>=? AND created_at<?');
 $q->execute([$ms,$me]);$st=$q->fetch();
 /* revenue = money actually received this month (verified payments) minus refunds paid out this month */
 $q=$pdo->prepare('SELECT COALESCE(SUM(amount),0) s FROM payments WHERE status="verified" AND created_at>=? AND created_at<?');$q->execute([$ms,$me]);$recv=(float)$q->fetch()['s'];
 $q=$pdo->prepare('SELECT COALESCE(SUM(refund_amount),0) s FROM reservations WHERE refund_status="refunded" AND COALESCE(cancelled_at,created_at)>=? AND COALESCE(cancelled_at,created_at)<?');$q->execute([$ms,$me]);
 $st['revenue']=$recv-(float)$q->fetch()['s'];
 $q=$pdo->prepare('SELECT COUNT(*) c FROM payments WHERE status="pending" AND created_at>=? AND created_at<?');$q->execute([$ms,$me]);$st['pays_pending']=(int)$q->fetch()['c'];
 $q=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN r.total>$paidSub THEN r.total-$paidSub ELSE 0 END),0) s FROM reservations r WHERE r.status IN('approved','completed') AND r.created_at>=? AND r.created_at<?");$q->execute([$ms,$me]);
 $st['balance_due']=(float)$q->fetch()['s'];
 $rooms=$pdo->query('SELECT m.*,(SELECT COUNT(*) FROM reservations r WHERE r.room_id=m.id AND r.status="approved" AND r.checkin<=CURDATE() AND r.checkout>CURDATE()) occ,(SELECT COUNT(*) FROM reservations r WHERE r.room_id=m.id AND r.status IN("pending","approved") AND r.checkout>CURDATE()) upcoming FROM rooms m WHERE m.deleted=0 ORDER BY m.id')->fetchAll();
 /* reservations: full list for the Reservations tab; Overview gets only this month's items that still need action
    (pending, approved, or cancelled with a refund still to pay out) */
 $sel="SELECT r.id,r.ref,r.checkin,r.checkout,r.pax,r.total,r.downpayment,r.status,r.source,r.cancel_reason,r.refund_status,r.refund_amount,r.refund_note,g.name guest,g.email,g.phone,m.name room,$paidSub paid FROM reservations r JOIN guests g ON g.id=r.guest_id JOIN rooms m ON m.id=r.room_id";
 /* search box on the Payments / Reservations pages: name, email, contact no. or reference no. */
 $qs=trim(P('q'));$lk='%'.addcslashes($qs,'%_\\').'%';
 $dig=preg_match('/^[\d\s\-+]+$/',$qs)?preg_replace('/\D/','',$qs):''; /* phone typed with spaces, dashes or +63 */
 $ph=strlen(preg_replace('/\D/','',$qs))>=3; /* contact numbers are searched from 3 digits, so "2" does not match every guest whose number happens to contain a 2 */
 $phoneSql='REPLACE(REPLACE(REPLACE(g.phone," ",""),"-",""),"+","")';
 $rw='';$rp=[];
 if($qs!==''){$rw=' WHERE (g.name LIKE ? OR g.email LIKE ? OR r.ref LIKE ?'.($ph?' OR g.phone LIKE ?':'').($ph&&$dig!==''?" OR $phoneSql LIKE ?":'').')';$rp=[$lk,$lk,$lk];if($ph)$rp[]=$lk;if($ph&&$dig!=='')$rp[]='%'.$dig.'%';}
 $sq=$pdo->prepare("$sel$rw ORDER BY r.id DESC LIMIT 500");$sq->execute($rp);$rs=$sq->fetchAll();
 $q=$pdo->prepare("$sel WHERE r.created_at>=? AND r.created_at<? AND (r.status IN('pending','approved') OR (r.status='cancelled' AND r.refund_status='pending')) ORDER BY r.checkin,r.id");$q->execute([$ms,$me]);$ovr=$q->fetchAll();
 foreach($rs as &$x)$x['balance']=in_array($x['status'],['approved','completed'])?balanceDue($x,$x['paid']):0;unset($x);
 foreach($ovr as &$x)$x['balance']=in_array($x['status'],['approved','completed'])?balanceDue($x,$x['paid']):0;unset($x);
 /* payments: full list for the Payments tab; Overview gets only this month's payments still waiting for review */
 $psel='SELECT p.id,p.ref_no,p.amount,p.status,p.kind,p.method,p.created_at,r.ref,r.downpayment,g.name guest,g.email,g.phone FROM payments p JOIN reservations r ON r.id=p.reservation_id JOIN guests g ON g.id=r.guest_id';
 $pw='';$pp=[];
 if($qs!==''){$pw=' WHERE (g.name LIKE ? OR g.email LIKE ? OR r.ref LIKE ? OR p.ref_no LIKE ?'.($ph?' OR g.phone LIKE ?':'').($ph&&$dig!==''?" OR $phoneSql LIKE ?":'').')';$pp=[$lk,$lk,$lk,$lk];if($ph)$pp[]=$lk;if($ph&&$dig!=='')$pp[]='%'.$dig.'%';}
 /* "Show" filter on the Payments page: only these 3 statuses are accepted, anything else (or nothing) means All. Combined with the search above. */
 $ps=P('ps');if(!in_array($ps,['pending','verified','rejected'],true))$ps='';
 if($ps!==''){$pw.=($pw===''?' WHERE':' AND').' p.status=?';$pp[]=$ps;}
 $sq=$pdo->prepare("$psel$pw ORDER BY p.id DESC LIMIT 500");$sq->execute($pp);$pays=$sq->fetchAll();
 $q=$pdo->prepare("$psel WHERE p.status='pending' AND p.created_at>=? AND p.created_at<? ORDER BY p.id DESC");$q->execute([$ms,$me]);$ovp=$q->fetchAll();
 /* revenue per calendar month for the selected year and the year before (Overview analytics) */
 $yr=(int)substr($month,0,4);
 $series=function($y)use($pdo){
  $a=array_fill(0,12,0.0);
  $q=$pdo->prepare('SELECT MONTH(created_at) m,COALESCE(SUM(amount),0) s FROM payments WHERE status="verified" AND created_at>=? AND created_at<? GROUP BY MONTH(created_at)');
  $q->execute(["$y-01-01",($y+1).'-01-01']);
  foreach($q->fetchAll() as $x)$a[(int)$x['m']-1]+=(float)$x['s'];
  $q=$pdo->prepare('SELECT MONTH(COALESCE(cancelled_at,created_at)) m,COALESCE(SUM(refund_amount),0) s FROM reservations WHERE refund_status="refunded" AND COALESCE(cancelled_at,created_at)>=? AND COALESCE(cancelled_at,created_at)<? GROUP BY MONTH(COALESCE(cancelled_at,created_at))');
  $q->execute(["$y-01-01",($y+1).'-01-01']);
  foreach($q->fetchAll() as $x)$a[(int)$x['m']-1]-=(float)$x['s'];
  return $a;};
 j(['role'=>$_SESSION['role']??'admin','username'=>$_SESSION['admin_name']??'','stats'=>$st,'rooms'=>$rooms,'res'=>$rs,'pays'=>$pays,'ov'=>['res'=>$ovr,'pays'=>$ovp],'month'=>$month,'now_month'=>$nowM,'max_month'=>$maxM,'yearly'=>['year'=>$yr,'cur'=>$series($yr),'prev'=>$series($yr-1)],'occ'=>['month'=>$month,'rows'=>bookingsByType($pdo,$ms,$me)]]);
case 'status': /* complete or cancel a reservation */
 adm();$n=P('s');
 $pdo->beginTransaction();
 $r=resById($pdo,P('id'),true);
 if(!$r||!in_array($n,['completed','cancelled'])){$pdo->rollBack();j(['error'=>'Invalid change'],422);}
 if($n=='completed'){
  if($r['status']!='approved'){$pdo->rollBack();j(['error'=>'Only approved reservations can be completed'],422);}
  if(balanceDue($r,paidSum($pdo,$r['id']))>0){$pdo->rollBack();j(['error'=>'Collect the remaining balance before completing this reservation'],422);}
  completeStay($pdo,$r['id']);
 }else{
  if(!in_array($r['status'],['pending','approved'])){$pdo->rollBack();j(['error'=>'This reservation can no longer be cancelled'],422);}
  cancelRes($pdo,$r,'admin',true);
 }
 $pdo->commit();j(['ok'=>1]);
case 'collect_balance': /* guest pays the remaining balance in cash at check-in */
 adm();
 $pdo->beginTransaction();
 $r=resById($pdo,P('id'),true);
 if(!$r||!in_array($r['status'],['approved','completed'])){$pdo->rollBack();j(['error'=>'Only approved or completed reservations have a balance'],422);}
 $bal=balanceDue($r,paidSum($pdo,$r['id']));
 if($bal<=0){$pdo->rollBack();j(['error'=>'Nothing left to collect'],422);}
 $pdo->prepare('INSERT INTO payments(reservation_id,amount,ref_no,proof,kind,method,status) VALUES(?,?,?,NULL,"balance","cash","verified")')->execute([$r['id'],$bal,'BAL-'.$r['ref']]);
 notify($pdo,$r['guest_id'],"Balance of ".peso($bal)." for reservation {$r['ref']} received. Thank you!");
 $pdo->commit();j(['ok'=>1,'amount'=>$bal]);
case 'refund': /* record a refund for a cancelled reservation */
 adm();$st=P('st');
 $pdo->beginTransaction();
 $r=resById($pdo,P('id'),true);
 if(!$r||$r['status']!='cancelled'||!in_array($st,['none','pending','refunded'])){$pdo->rollBack();j(['error'=>'Only cancelled reservations can have a refund'],422);}
 $paid=paidSum($pdo,$r['id']);$amt=$st=='none'?0:round((float)P('amount'),2);
 if($st!='none'&&($amt<=0||$amt>$paid)){$pdo->rollBack();j(['error'=>'The refund must be more than ₱0 and not more than the '.peso($paid).' received'],422);}
 $pdo->prepare('UPDATE reservations SET refund_status=?,refund_amount=?,refund_note=? WHERE id=?')->execute([$st,$amt,mb_substr(P('note'),0,120)?:null,$r['id']]);
 if($st=='refunded'&&$r['refund_status']!='refunded')notify($pdo,$r['guest_id'],"Your refund of ".peso($amt)." for reservation {$r['ref']} has been processed.");
 $pdo->commit();j(['ok'=>1]);
case 'room_save':
 adm();
 $r=$pdo->prepare('SELECT id FROM rooms WHERE id=? AND deleted=0');$r->execute([P('id')]);if(!$r->fetch())j(['error'=>'Room not found'],404);
 if($e=roomErr($pdo,P('id')))j(['error'=>$e],422);
 $pdo->prepare('UPDATE rooms SET name=?,rate=?,base_cap=?,max_cap=?,active=? WHERE id=?')->execute([P('name'),(int)P('rate'),(int)P('base_cap'),(int)P('max_cap'),P('active')?1:0,P('id')]);
 j(['ok'=>1]);
case 'room_add':
 adm();
 if(!in_array(P('type'),['standard','family','hall']))j(['error'=>'Choose a room type'],422);
 if($e=roomErr($pdo,0))j(['error'=>$e],422);
 if($e=roomImgErr($ext))j(['error'=>$e],422);
 $pdo->prepare('INSERT INTO rooms(name,type,rate,base_cap,max_cap,active) VALUES(?,?,?,?,?,1)')->execute([P('name'),P('type'),(int)P('rate'),(int)P('base_cap'),(int)P('max_cap')]);
 roomImgSave($pdo,(int)$pdo->lastInsertId(),$ext);
 j(['ok'=>1]);
case 'room_image': /* attach or replace the image of an existing room */
 adm();
 $r=$pdo->prepare('SELECT id FROM rooms WHERE id=? AND deleted=0');$r->execute([P('id')]);if(!$r->fetch())j(['error'=>'Room not found'],404);
 if($e=roomImgErr($ext))j(['error'=>$e],422);
 if(!$ext)j(['error'=>'Choose an image to upload'],422);
 j(['ok'=>1,'image'=>roomImgSave($pdo,(int)P('id'),$ext)]);
case 'rooms_save': /* "Save All Changes": every edited row of the Rooms & Rates table in one go. All rows are valid or nothing is saved. */
 adm();
 $rows=json_decode($_POST['rows']??'[]',true);
 if(!is_array($rows)||!$rows)j(['error'=>'There are no changes to save'],422);
 $ids=array_map('intval',array_column($rows,'id'));
 $pdo->beginTransaction();
 $seen=[];
 foreach($rows as $d){
  $id=(int)($d['id']??0);
  $s=$pdo->prepare('SELECT id FROM rooms WHERE id=? AND deleted=0 FOR UPDATE');$s->execute([$id]);
  if(!$s->fetch()){$pdo->rollBack();j(['error'=>'A room in the table no longer exists. Reload the page and try again.'],404);}
  $nm=trim((string)($d['name']??''));
  if($e=roomErr($pdo,$id,$d,$ids)){$pdo->rollBack();j(['error'=>($nm!==''?"$nm: ":'').$e],422);}
  if(isset($seen[strtolower($nm)])){$pdo->rollBack();j(['error'=>"Two rooms cannot have the same name ($nm)"],422);}
  $seen[strtolower($nm)]=1;
  $pdo->prepare('UPDATE rooms SET name=?,rate=?,base_cap=?,max_cap=?,active=? WHERE id=?')->execute([$nm,(int)$d['rate'],(int)$d['base_cap'],(int)$d['max_cap'],!empty($d['active'])?1:0,$id]);
 }
 $pdo->commit();j(['ok'=>1,'n'=>count($rows)]);
case 'room_delete': /* remove a room. Booking history is kept: a room with past bookings is hidden instead of erased. */
 adm();
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT id,name FROM rooms WHERE id=? AND deleted=0 FOR UPDATE');$s->execute([P('id')]);$m=$s->fetch();
 if(!$m){$pdo->rollBack();j(['error'=>'Room not found'],404);}
 $s=$pdo->prepare('SELECT COUNT(*) c FROM reservations WHERE room_id=? AND status IN("pending","approved") AND checkout>CURDATE()');$s->execute([$m['id']]);
 if($s->fetch()['c']){$pdo->rollBack();j(['error'=>'This room still has pending or upcoming bookings. Cancel or complete them first, then delete the room.'],422);}
 $s=$pdo->prepare('SELECT COUNT(*) c FROM reservations WHERE room_id=?');$s->execute([$m['id']]);
 $hid=(bool)$s->fetch()['c'];
 if($hid)$pdo->prepare('UPDATE rooms SET deleted=1,active=0 WHERE id=?')->execute([$m['id']]);
 else $pdo->prepare('DELETE FROM rooms WHERE id=?')->execute([$m['id']]);
 logChange($pdo,'room',$m['name'],$hid?'Deleted room (hidden, it has booking history)':'Deleted room');
 $pdo->commit();j(['ok'=>1]);
case 'rewards_get': /* Admin > Rewards: the points rate and every wheel reward (enabled or not) */
 adm();
 j(['percent'=>pointsPercent($pdo),'prizes'=>$pdo->query('SELECT id,label,kind,pct,room_id,room_type,nights,chance,active FROM wheel_prizes ORDER BY id')->fetchAll(),'max_wheel'=>MAX_WHEEL,'max_nights'=>MAX_FREE_NIGHTS,
  'types'=>rewardTypes($pdo),'rooms'=>$pdo->query('SELECT id,name,type,active FROM rooms WHERE deleted=0 AND type<>"hall" ORDER BY id')->fetchAll()]);
case 'rewards_save': /* "Save Reward Settings": the points rate and the whole list of wheel rewards (added, edited, removed) in one go. All valid or nothing is saved. */
 adm();
 $pp=trim(P('percent'));
 if($pp===''||!is_numeric($pp)||(float)$pp<0||(float)$pp>100)j(['error'=>'Points earned must be a number from 0 to 100 (% of the amount spent)'],422);
 $rows=json_decode($_POST['rows']??'[]',true);$known=json_decode($_POST['known']??'[]',true);
 if(!is_array($rows)||!is_array($known))j(['error'=>'Nothing to save'],422);
 $types=[];foreach(rewardTypes($pdo) as $t)$types[$t['code']]=$t['base'];
 $rooms=[];foreach($pdo->query('SELECT id,type FROM rooms WHERE deleted=0')->fetchAll() as $m)$rooms[(int)$m['id']]=$m['type'];
 $seen=[];$on=0;$tot=0;$clean=[];
 foreach($rows as $d){
  $lb=trim((string)($d['label']??''));$kind=(string)($d['kind']??'');$act=!empty($d['active']);
  if($lb===''||mb_strlen($lb)>60)j(['error'=>'Every reward needs a name (up to 60 characters)'],422);
  if(isset($seen[mb_strtolower($lb)]))j(['error'=>"Two rewards cannot have the same name ($lb)"],422);
  $seen[mb_strtolower($lb)]=1;
  if(!isset($types[$kind]))j(['error'=>"$lb: choose a reward type"],422);
  $base=$types[$kind];$pc=0;$rid=null;$rty=null;$nt=2;
  if($base==='pct'){$pc=(int)($d['pct']??0);if($pc<1||$pc>100)j(['error'=>"$lb: the discount must be from 1% to 100%"],422);}
  if($base==='vip'){$pc=(int)($d['pct']??0);if($pc<1||$pc>100)j(['error'=>"$lb: the VIP discount must be from 1% to 100%"],422);}
  if($base==='free_room'){
   $room=(string)($d['room']??'');
   if($room!==''&&ctype_digit($room)){if(!isset($rooms[(int)$room])||$rooms[(int)$room]==='hall')j(['error'=>"$lb: choose a room that is still on the rooms list"],422);$rid=(int)$room;}
   elseif($room==='standard'||$room==='family')$rty=$room;
   elseif($room!=='any')j(['error'=>"$lb: choose which room the free stay is for"],422);
   $nt=(int)($d['nights']??0);if($nt<1||$nt>MAX_FREE_NIGHTS)j(['error'=>"$lb: free nights must be from 1 to ".MAX_FREE_NIGHTS],422);
  }
  $ch=$d['chance']??'';
  if(!is_numeric($ch)||(float)$ch<0||(float)$ch>100)j(['error'=>"$lb: the probability must be a number from 0 to 100"],422);
  $w=(int)round((float)$ch*100);
  if(abs((float)$ch*100-$w)>1e-6)j(['error'=>"$lb: use at most 2 decimal places for the probability"],422);
  if($act){
   if($w<1)j(['error'=>"$lb: an enabled reward needs a probability above 0"],422);
   $on++;$tot+=$w;
  }
  $clean[]=['id'=>(int)($d['id']??0),'label'=>$lb,'kind'=>$kind,'base'=>$base,'pct'=>$pc,'room_id'=>$rid,'room_type'=>$rty,'nights'=>$nt,'chance'=>number_format($w/100,2,'.',''),'active'=>$act?1:0];
 }
 if($on<2)j(['error'=>'Enable at least 2 rewards so the wheel has something to spin'],422);
 if($on>MAX_WHEEL)j(['error'=>'The wheel can show at most '.MAX_WHEEL.' enabled rewards. Switch some off.'],422);
 if($tot!==10000)j(['error'=>'The probabilities of the enabled rewards must add up to exactly 100% (they add up to '.rtrim(rtrim(number_format($tot/100,2,'.',''),'0'),'.').'%)'],422);
 $pdo->beginTransaction();
 $have=array_map('intval',array_column($pdo->query('SELECT id FROM wheel_prizes FOR UPDATE')->fetchAll(),'id'));
 $kn=array_map('intval',$known);sort($have);sort($kn);
 if($have!==$kn){$pdo->rollBack();j(['error'=>'The rewards were changed somewhere else. Reload the page and try again.'],409);}
 $keep=[];
 foreach($clean as $c){
  if($c['id']){
   if(!in_array($c['id'],$have,true)){$pdo->rollBack();j(['error'=>'A reward in the table no longer exists. Reload the page and try again.'],404);}
   $pdo->prepare('UPDATE wheel_prizes SET label=?,kind=?,pct=?,room_id=?,room_type=?,nights=?,chance=?,active=? WHERE id=?')->execute([$c['label'],$c['kind'],$c['pct'],$c['room_id'],$c['room_type'],$c['nights'],$c['chance'],$c['active'],$c['id']]);
   $keep[]=$c['id'];
  }else{
   $pdo->prepare('INSERT INTO wheel_prizes(label,kind,pct,room_id,room_type,nights,chance,active) VALUES(?,?,?,?,?,?,?,?)')->execute([$c['label'],$c['kind'],$c['pct'],$c['room_id'],$c['room_type'],$c['nights'],$c['chance'],$c['active']]);
   $keep[]=(int)$pdo->lastInsertId();
  }
 }
 /* removed rewards: vouchers already won keep their own name/kind/discount, so deleting a reward never breaks them */
 foreach($have as $id)if(!in_array($id,$keep,true)){
  $s=$pdo->prepare('SELECT label FROM wheel_prizes WHERE id=?');$s->execute([$id]);$lbl=$s->fetchColumn();
  $pdo->prepare('DELETE FROM wheel_prizes WHERE id=?')->execute([$id]);
  logChange($pdo,'reward',$lbl!==false?$lbl:"Reward #$id",'Deleted reward');
 }
 $pdo->prepare('INSERT INTO settings(k,v) VALUES(\'points_percent\',?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([(string)(float)$pp]);
 /* the VIP discount that guests get on every booking is the number on the VIP status reward (the highest one if there are several; unchanged if none is left) */
 $vp=array_column(array_filter($clean,function($c){return $c['base']==='vip';}),'pct');
 if($vp)$pdo->prepare('INSERT INTO settings(k,v) VALUES(\'vip_percent\',?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([(string)max($vp)]);
 $pdo->commit();j(['ok'=>1,'n'=>count($clean)]);
case 'type_save': /* rename a reward type (what it does cannot be changed) */
 adm();
 $code=P('code');$lb=trim(P('label'));
 if($lb===''||mb_strlen($lb)>60)j(['error'=>'Enter a name for the reward type (up to 60 characters)'],422);
 $s=$pdo->prepare('SELECT 1 FROM reward_types WHERE code=?');$s->execute([$code]);
 if(!$s->fetch())j(['error'=>'That reward type no longer exists. Reload the page.'],404);
 $s=$pdo->prepare('SELECT 1 FROM reward_types WHERE LOWER(label)=LOWER(?) AND code<>?');$s->execute([$lb,$code]);
 if($s->fetch())j(['error'=>'A reward type with that name already exists'],422);
 $pdo->prepare('UPDATE reward_types SET label=? WHERE code=?')->execute([$lb,$code]);
 j(['ok'=>1,'types'=>rewardTypes($pdo)]);
case 'type_delete': /* only a custom type that no wheel reward uses */
 adm();
 $code=P('code');
 $s=$pdo->prepare('SELECT builtin,label FROM reward_types WHERE code=?');$s->execute([$code]);$t=$s->fetch();
 if(!$t)j(['error'=>'That reward type no longer exists. Reload the page.'],404);
 if((int)$t['builtin'])j(['error'=>'Built-in reward types cannot be deleted'],422);
 $s=$pdo->prepare('SELECT COUNT(*) FROM wheel_prizes WHERE kind=?');$s->execute([$code]);
 if((int)$s->fetchColumn())j(['error'=>'Rewards on the wheel still use this type. Change or remove them, press Save Reward Settings, then delete the type.'],422);
 $pdo->prepare('DELETE FROM reward_types WHERE code=?')->execute([$code]);
 logChange($pdo,'reward_type',$t['label'],'Deleted reward type');
 j(['ok'=>1,'types'=>rewardTypes($pdo)]);
case 'voucher_find': /* Admin > Rewards > Give a voucher: find the guest by mobile number, email, or first + last name (exact; names ignore upper/lower case) */
 adm();
 $ph=str_replace([' ','-','+'],'',P('phone'));$em=P('email');
 $fn=preg_replace('/\s+/u',' ',P('first_name'));$ln=preg_replace('/\s+/u',' ',P('last_name'));
 if(($fn==='')!==($ln===''))j(['error'=>'Enter both the first name and the last name'],422);
 if($ph===''&&$em===''&&$fn==='')j(['error'=>'Enter a mobile number, an email, or the first and last name'],422);
 $phoneSql='REPLACE(REPLACE(REPLACE(g.phone," ",""),"-",""),"+","")';
 $w=[];$bind=[];
 if($ph!==''){$w[]="$phoneSql=?";$bind[]=$ph;}
 if($em!==''){$w[]='LOWER(g.email)=LOWER(?)';$bind[]=$em;}
 if($fn!==''){ /* guests with first_name/last_name are matched on those; rows where they are empty fall back to the old single "name" column */
  $w[]='((COALESCE(TRIM(g.first_name),"")<>"" AND COALESCE(TRIM(g.last_name),"")<>"" AND LOWER(TRIM(g.first_name))=LOWER(?) AND LOWER(TRIM(g.last_name))=LOWER(?)) OR ((COALESCE(TRIM(g.first_name),"")="" OR COALESCE(TRIM(g.last_name),"")="") AND LOWER(TRIM(g.name))=LOWER(?)))';
  array_push($bind,$fn,$ln,$fn.' '.$ln);}
 $s=$pdo->prepare('SELECT g.id,g.name,g.first_name,g.last_name,g.email,g.phone,(g.pass IS NULL OR g.pass="") noacct FROM guests g WHERE '.implode(' OR ',$w).' ORDER BY g.id LIMIT 21');$s->execute($bind);$rows=$s->fetchAll();
 $more=count($rows)>20;$out=[];
 foreach(array_slice($rows,0,20) as $x){
  $f=trim((string)$x['first_name']);$l=trim((string)$x['last_name']);
  $out[]=['id'=>(int)$x['id'],'name'=>($f!==''&&$l!=='')?"$f $l":trim((string)$x['name']),'email'=>$x['email'],'phone'=>$x['phone'],'noacct'=>(int)$x['noacct']];}
 j(['guests'=>$out,'more'=>$more]);
case 'voucher_give': /* Admin > Rewards > Give a voucher: create the voucher for the guest the admin picked (same columns as the wheel; never VIP) */
 adm();
 $gid=(int)P('guest_id');$kind=P('kind');$lb=trim(P('label'));
 $s=$pdo->prepare('SELECT id,pass FROM guests WHERE id=?');$s->execute([$gid]);$g=$s->fetch();
 if(!$g)j(['error'=>'Guest not found. Search again and pick the guest.'],404);
 $types=[];foreach(rewardTypes($pdo) as $t)$types[$t['code']]=$t['base'];
 if(!isset($types[$kind]))j(['error'=>'Choose a reward type'],422);
 $base=$types[$kind];
 if($base==='vip')j(['error'=>'VIP status cannot be given as a voucher'],422);
 if(!in_array($base,['pct','free_room','free_food'],true))j(['error'=>'This reward type cannot be given as a voucher'],422);
 if($lb===''||mb_strlen($lb)>60)j(['error'=>'The voucher needs a name (up to 60 characters)'],422);
 $pc=0;$rid=null;$rty=null;$nt=2;
 if($base==='pct'){
  if(!ctype_digit(P('pct'))||(int)P('pct')<1||(int)P('pct')>100)j(['error'=>'The discount must be a whole number from 1% to 100%'],422);
  $pc=(int)P('pct');}
 if($base==='free_room'){
  $room=P('room');
  if($room!==''&&ctype_digit($room)){
   $s=$pdo->prepare('SELECT id,type FROM rooms WHERE id=? AND deleted=0');$s->execute([(int)$room]);$m=$s->fetch();
   if(!$m||$m['type']==='hall')j(['error'=>'Choose a room that is still on the rooms list (the Event Hall cannot be given free)'],422);
   $rid=(int)$m['id'];}
  elseif($room==='standard'||$room==='family')$rty=$room;
  elseif($room!=='any')j(['error'=>'Choose which room the free stay is for'],422);
  if(!ctype_digit(P('nights'))||(int)P('nights')<1||(int)P('nights')>MAX_FREE_NIGHTS)j(['error'=>'Free nights must be a whole number from 1 to '.MAX_FREE_NIGHTS],422);
  $nt=(int)P('nights');}
 $pdo->beginTransaction();
 $pdo->prepare('INSERT INTO vouchers(guest_id,prize,kind,pct,room_id,room_type,nights,expires_at) VALUES(?,?,?,?,?,?,?,TIMESTAMP(CURDATE()+INTERVAL '.voucherDays($pdo).' DAY,"23:59:59"))')->execute([$gid,$lb,$base,$pc,$rid,$rty,$nt]);
 $vid=(int)$pdo->lastInsertId();
 notify($pdo,$gid,'The hotel gave you a voucher: '.$lb.'. Find it under My Vouchers.');
 $pdo->commit();
 $s=$pdo->prepare('SELECT DATE_FORMAT(expires_at,"%b %e, %Y") FROM vouchers WHERE id=?');$s->execute([$vid]);
 j(['ok'=>1,'id'=>$vid,'code'=>'VCH-'.$vid,'expires'=>$s->fetchColumn(),'noacct'=>empty($g['pass'])?1:0]);
case 'wk_quote': /* live price preview for the walk-in form */
 adm();
 $g=null;if(P('email')){$s=$pdo->prepare('SELECT id FROM guests WHERE email=?');$s->execute([P('email')]);$g=$s->fetch()['id']??null;}
 $q=quote($pdo,(int)P('room'),P('ci'),P('co'),(int)P('pax'),null,$g);
 if(isset($q['error']))j(['error'=>$q['error']]);
 $q['free']=avail($pdo,P('room'),P('ci'),P('co'));j($q);
case 'walkin': /* staff books a guest who walks in: approved straight away, downpayment taken in cash */
 adm();
 $fn=trim(preg_replace('/\s+/u',' ',P('first_name')));$ln=trim(preg_replace('/\s+/u',' ',P('last_name')));
 if($fn===''||$ln===''||strlen(P('phone'))<7)j(['error'=>'Enter the guest first name, last name and mobile number'],422);
 if(mb_strlen($fn)>50||mb_strlen($ln)>50)j(['error'=>'First and last name can be up to 50 characters each'],422);
 if(P('email')!==''&&!filter_var(P('email'),FILTER_VALIDATE_EMAIL))j(['error'=>'That email address is not valid'],422);
 $pdo->beginTransaction();
 $pdo->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE')->execute([P('room')]);
 $gid=null;
 if(P('email')!==''){$s=$pdo->prepare('SELECT id FROM guests WHERE email=?');$s->execute([P('email')]);$gid=$s->fetch()['id']??null;}
 $q=quote($pdo,(int)P('room'),P('ci'),P('co'),(int)P('pax'),null,$gid);
 if(isset($q['error'])||!avail($pdo,P('room'),P('ci'),P('co'))){$pdo->rollBack();j(['error'=>$q['error']??'This room is already booked for those dates'],409);}
 $paid=P('amount')===''?$q['down']:round((float)P('amount'),2);
 if($paid<=0||$paid>$q['total']){$pdo->rollBack();j(['error'=>'Amount received must be more than ₱0 and not more than the total of '.peso($q['total'])],422);}
 if(!$gid){$pdo->prepare('INSERT INTO guests(name,first_name,last_name,email,phone) VALUES(?,?,?,?,?)')->execute([$fn.' '.$ln,$fn,$ln,P('email')?:null,P('phone')]);$gid=$pdo->lastInsertId();}
 $ref='BV'.strtoupper(bin2hex(random_bytes(3)));
 $pdo->prepare('INSERT INTO reservations(ref,guest_id,room_id,checkin,checkout,pax,extra_fee,discount,total,downpayment,status,source) VALUES(?,?,?,?,?,?,?,?,?,?,"approved","walkin")')->execute([$ref,$gid,P('room'),P('ci'),P('co'),(int)P('pax'),$q['extra'],$q['disc'],$q['total'],$q['down']]);
 $rid=$pdo->lastInsertId();
 $pdo->prepare('INSERT INTO payments(reservation_id,amount,ref_no,proof,kind,method,status) VALUES(?,?,"WALK-IN",NULL,"down","cash","verified")')->execute([$rid,$paid]);
 $pdo->commit();j(['ok'=>1,'ref'=>$ref,'total'=>$q['total'],'paid'=>$paid,'balance'=>max(0,$q['total']-$paid)]);

/* ================= super admin (admin-super.php): every action below needs superadm() ================= */
case 'changelog_get': /* Reports > Change logs. The admin-account entries are for super admins only. */
 adm();
 j(['rows'=>changeLogRows($pdo,P('area'),P('from'),P('to'),'','',($_SESSION['role']??'')==='superadmin',500)]);
case 'super_list':
 $me=superadm();
 j(['me'=>(int)$me['id'],'admins'=>adminList($pdo)]);
case 'super_history': /* kind=destructive: deletions, deactivations, password resets and role changes. Anything else: every logged change. */
 superadm();
 j(['rows'=>changeLogRows($pdo,P('area'),'','',P('q'),P('kind'),true,300)]);
case 'super_create':
 superadm();
 $un=P('username');$pw=$_POST['pass']??'';$role=P('role')?:'admin';
 if(!preg_match('/^[A-Za-z0-9._-]{3,30}$/',$un))j(['error'=>'Username: 3 to 30 letters, numbers, dots, dashes or underscores'],422);
 if(!in_array($role,['admin','superadmin'],true))j(['error'=>'Choose a role'],422);
 if($e=adminPwErr($pw))j(['error'=>$e],422);
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT 1 FROM admins WHERE username=?');$s->execute([$un]);
 if($s->fetch()){$pdo->rollBack();j(['error'=>'That username is already taken'],422);}
 $pdo->prepare('INSERT INTO admins(username,pass,role) VALUES(?,?,?)')->execute([$un,password_hash($pw,PASSWORD_DEFAULT),$role]);
 logChange($pdo,'admin',$un,"Account created (role: $role)");
 $pdo->commit();j(['ok'=>1]);
case 'super_reset_pw': /* another admin's password: the account is not signed out, so tell the person to log in with the new password */
 $me=superadm();$id=(int)P('id');$pw=$_POST['pass']??'';
 if($id===(int)$me['id'])j(['error'=>'To change your own password use Change password in the menu.'],422);
 if($e=adminPwErr($pw))j(['error'=>$e],422);
 $pdo->beginTransaction();$t=adminById($pdo,$id);
 if(!$t){$pdo->rollBack();j(['error'=>'That account no longer exists. Reload the page.'],404);}
 $pdo->prepare('UPDATE admins SET pass=? WHERE id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$id]);
 logChange($pdo,'admin',$t['username'],'Password reset');
 $pdo->commit();j(['ok'=>1]);
case 'super_set_role':
 $me=superadm();$id=(int)P('id');$role=P('role');
 if(!in_array($role,['admin','superadmin'],true))j(['error'=>'Choose a role'],422);
 if($id===(int)$me['id'])j(['error'=>'You cannot change your own role. Ask another super admin.'],422);
 $pdo->beginTransaction();$t=adminById($pdo,$id);
 if(!$t){$pdo->rollBack();j(['error'=>'That account no longer exists. Reload the page.'],404);}
 if($t['role']===$role){$pdo->rollBack();j(['error'=>$t['username'].' already has that role'],422);}
 if($t['role']==='superadmin'&&(int)$t['active']&&!otherSupers($pdo,$id)){$pdo->rollBack();j(['error'=>'There must always be at least one active super admin'],422);}
 $pdo->prepare('UPDATE admins SET role=? WHERE id=?')->execute([$role,$id]);
 logChange($pdo,'admin',$t['username'],"Role: {$t['role']} → $role");
 $pdo->commit();j(['ok'=>1]);
case 'super_set_active': /* deactivate = the account cannot log in and is signed out on its next request; reactivate = it can log in again */
 $me=superadm();$id=(int)P('id');$on=P('active')==='1'?1:0;
 if($id===(int)$me['id'])j(['error'=>'You cannot deactivate your own account'],422);
 $pdo->beginTransaction();$t=adminById($pdo,$id);
 if(!$t){$pdo->rollBack();j(['error'=>'That account no longer exists. Reload the page.'],404);}
 if((int)$t['active']===$on){$pdo->rollBack();j(['error'=>$t['username'].($on?' is already active':' is already deactivated')],422);}
 if(!$on&&$t['role']==='superadmin'&&!otherSupers($pdo,$id)){$pdo->rollBack();j(['error'=>'There must always be at least one active super admin'],422);}
 $pdo->prepare('UPDATE admins SET active=? WHERE id=?')->execute([$on,$id]);
 logChange($pdo,'admin',$t['username'],$on?'Reactivated account':'Deactivated account');
 $pdo->commit();j(['ok'=>1]);
case 'super_delete':
 $me=superadm();$id=(int)P('id');
 if($id===(int)$me['id'])j(['error'=>'You cannot delete your own account'],422);
 $pdo->beginTransaction();$t=adminById($pdo,$id);
 if(!$t){$pdo->rollBack();j(['error'=>'That account no longer exists. Reload the page.'],404);}
 if($t['role']==='superadmin'&&(int)$t['active']&&!otherSupers($pdo,$id)){$pdo->rollBack();j(['error'=>'The last active super admin cannot be deleted'],422);}
 $pdo->prepare('DELETE FROM admins WHERE id=?')->execute([$id]);
 logChange($pdo,'admin',$t['username'],"Deleted account (role: {$t['role']})");
 $pdo->commit();j(['ok'=>1]);
case 'del_preview': /* how many records a deletion for this range would remove */
 adm();$tg=P('target');
 if(!in_array($tg,['reservations','payments'],true))j(['error'=>'Choose what to delete'],422);
 $rg=delRange(P('from'),P('to'));if(is_string($rg))j(['error'=>$rg],422);
 j(['ok'=>1]+delCount($pdo,$tg,$rg));
case 'del_request':
 adm();$tg=P('target');$f=P('from');$t=P('to');
 if(!in_array($tg,['reservations','payments'],true))j(['error'=>'Choose what to delete'],422);
 $rg=delRange($f,$t);if(is_string($rg))j(['error'=>$rg],422);
 $pdo->beginTransaction();
 $c=delCount($pdo,$tg,$rg);
 if(!$c['eligible']){$pdo->rollBack();j(['error'=>'No eligible records in that range'.($c['found']?" ({$c['found']} found, none completed or cancelled/refunded)":'')],422);}
 $s=$pdo->prepare('SELECT 1 FROM deletion_requests WHERE status="pending" AND target=? AND from_month=? AND to_month=?');$s->execute([$tg,$f,$t]);
 if($s->fetch()){$pdo->rollBack();j(['error'=>'A request for this range is already waiting for approval'],422);}
 $pdo->prepare('INSERT INTO deletion_requests(target,from_month,to_month,requested_by,record_count) VALUES(?,?,?,?,?)')->execute([$tg,$f,$t,$_SESSION['admin_name'],$c['eligible']]);
 $id=(int)$pdo->lastInsertId();
 logChange($pdo,'deletion',"Request #$id","Requested deletion of {$c['eligible']} $tg ($f to $t)".($c['skipped']?", {$c['skipped']} not eligible":''));
 $pdo->commit();j(['ok'=>1,'id'=>$id]+$c);
case 'del_my_requests':
 adm();
 j(['rows'=>delRows($pdo,'requested_by=?','id DESC',[$_SESSION['admin_name']])]);
case 'super_del_list': /* pending (oldest first) plus the last 50 reviewed */
 superadm();
 j(['pending'=>delRows($pdo,'status="pending"','id'),'history'=>delRows($pdo,'status<>"pending"','reviewed_at DESC,id DESC',[],50)]);
case 'super_del_approve': /* re-counts and deletes in one transaction: payments first (foreign key), then the reservations */
 $me=superadm();
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT * FROM deletion_requests WHERE id=? FOR UPDATE');$s->execute([P('id')]);$q=$s->fetch();
 if(!$q){$pdo->rollBack();j(['error'=>'Request not found'],404);}
 if($q['status']!=='pending'){$pdo->rollBack();j(['error'=>'This request was already '.$q['status']],422);}
 $rg=delRange($q['from_month'],$q['to_month']);
 $c=delCount($pdo,$q['target'],$rg,true);
 if(!$c['eligible']){$pdo->rollBack();j(['error'=>'No eligible records are left in that range. Reject this request instead.'],422);}
 $nr=0;
 if($q['target']==='payments'){
  $st=$pdo->prepare('DELETE p FROM payments p JOIN reservations r ON r.id=p.reservation_id WHERE p.created_at>=? AND p.created_at<? AND '.DEL_OK);$st->execute($rg);$np=$st->rowCount();
 }else{
  $st=$pdo->prepare('DELETE p FROM payments p JOIN reservations r ON r.id=p.reservation_id WHERE r.created_at>=? AND r.created_at<? AND '.DEL_OK);$st->execute($rg);$np=$st->rowCount();
  $st=$pdo->prepare('DELETE r FROM reservations r WHERE r.created_at>=? AND r.created_at<? AND '.DEL_OK);$st->execute($rg);$nr=$st->rowCount();
 }
 $what=$q['target']==='payments'?"$np payments":"$nr reservations and $np payments";
 $note="Deleted $what".($c['skipped']?"; skipped {$c['skipped']} not completed or cancelled/refunded":'');
 $pdo->prepare('UPDATE deletion_requests SET status="approved",reviewed_by=?,reviewed_at=?,record_count=?,note=? WHERE id=?')->execute([$me['username'],date('Y-m-d H:i:s'),$q['target']==='payments'?$np:$nr,$note,$q['id']]);
 logChange($pdo,'deletion',"Request #{$q['id']}","Deleted $what ({$q['from_month']} to {$q['to_month']}), requested by {$q['requested_by']}".($c['skipped']?"; {$c['skipped']} skipped":''));
 $pdo->commit();j(['ok'=>1,'reservations'=>$nr,'payments'=>$np,'skipped'=>$c['skipped']]);
case 'super_del_reject':
 $me=superadm();$why=mb_substr(P('reason'),0,255)?:null;
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT * FROM deletion_requests WHERE id=? FOR UPDATE');$s->execute([P('id')]);$q=$s->fetch();
 if(!$q){$pdo->rollBack();j(['error'=>'Request not found'],404);}
 if($q['status']!=='pending'){$pdo->rollBack();j(['error'=>'This request was already '.$q['status']],422);}
 $pdo->prepare('UPDATE deletion_requests SET status="rejected",reviewed_by=?,reviewed_at=?,note=? WHERE id=?')->execute([$me['username'],date('Y-m-d H:i:s'),$why,$q['id']]);
 logChange($pdo,'deletion',"Request #{$q['id']}","Rejected deletion of {$q['record_count']} {$q['target']} ({$q['from_month']} to {$q['to_month']}), requested by {$q['requested_by']}".($why?": $why":''));
 $pdo->commit();j(['ok'=>1]);
case 'content_get': /* Admin > Website content: every key grouped by page, with its current value, its default and who last changed it */
 superadm();
 $rows=[];foreach($pdo->query('SELECT k,updated_by,DATE_FORMAT(updated_at,"%b %e, %Y %l:%i %p") upd FROM site_content')->fetchAll() as $x)$rows[$x['k']]=$x;
 $g=[];
 foreach(siteKeys() as $k=>$r){
  $x=$rows[$k]??null;$g[$r['page']]['page']=$r['page'];
  $g[$r['page']]['items'][]=['key'=>$k,'label'=>$r['label'],'type'=>$r['type'],'max'=>$r['max'],'value'=>sc($pdo,$k),'default'=>$r['default'],'custom'=>$x?1:0,'updated_by'=>$x['updated_by']??null,'updated_at'=>$x['upd']??null];
 }
 j(['groups'=>array_values($g)]);
case 'content_save': /* "Save": the edited text keys. items = JSON {key: text} (or k + v for one key). All valid or nothing is saved; keys whose text did not change are skipped. */
 $me=superadm();
 $items=json_decode($_POST['items']??'',true);
 if(!is_array($items)&&P('k')!=='')$items=[P('k')=>$_POST['v']??''];
 if(!is_array($items)||!$items)j(['error'=>'There are no changes to save'],422);
 $new=[];
 foreach($items as $k=>$v){
  if($e=contentTextErr((string)$k,$v,$out))j(['error'=>$e],422);
  $new[(string)$k]=$out;
 }
 $reg=siteKeys();$n=0;$ts=date('Y-m-d H:i:s');
 $pdo->beginTransaction();
 $up=$pdo->prepare('INSERT INTO site_content(k,v,updated_by,updated_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE v=VALUES(v),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)');
 foreach($new as $k=>$v){
  $old=sc($pdo,$k);if($old===$v)continue;
  $up->execute([$k,$v,$me['username'],$ts]);
  logChange($pdo,'content',contentLabel($reg[$k]),(mb_strlen($old)<=60&&mb_strlen($v)<=60&&strpos($old.$v,"\n")===false)?"Text: $old → $v":'Text updated ('.mb_strlen($v).' characters)');
  $n++;
 }
 $pdo->commit();siteContent($pdo,true);
 j(['ok'=>1,'saved'=>$n]);
case 'content_image': /* upload or replace one image key (multipart: k + image). Same checks as room images: PNG, JPG or WEBP under 3 MB. */
 $me=superadm();
 $r=siteKeys()[P('k')]??null;
 if(!$r||$r['type']!=='image')j(['error'=>'Unknown image'],422);
 if($e=roomImgErr($ext))j(['error'=>$e],422);
 if(!$ext)j(['error'=>'Choose an image to upload'],422);
 $path=contentImgSave($pdo,P('k'),$ext,$me['username']);
 logChange($pdo,'content',contentLabel($r),'Image replaced');
 j(['ok'=>1,'image'=>$path]);
case 'content_reset': /* put one key back to its default; an uploaded image file is removed from uploads/ */
 superadm();
 $r=siteKeys()[P('k')]??null;
 if(!$r)j(['error'=>'Unknown content key'],422);
 $s=$pdo->prepare('SELECT v FROM site_content WHERE k=?');$s->execute([P('k')]);$old=$s->fetchColumn();
 if($old===false)j(['ok'=>1,'reset'=>0,'value'=>$r['default']]);
 $pdo->prepare('DELETE FROM site_content WHERE k=?')->execute([P('k')]);
 if($r['type']==='image')contentImgDrop($old);
 logChange($pdo,'content',contentLabel($r),'Reset to default');
 siteContent($pdo,true);
 j(['ok'=>1,'reset'=>1,'value'=>$r['default']]);
default:j(['error'=>'Unknown action'],400);
}}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();j(['error'=>'Server error: '.$e->getMessage()],500);}

<?php // DATA UNIT, GAME, MENU F&B - dibaca semua role (polling 3,5 detik)
need('CUSTOMER','CASHIER','ADMIN');$now=time();$r=[];
foreach(rows(q("SELECT * FROM units ORDER BY name")) as $u){
 $s=row(q("SELECT * FROM sessions WHERE unit_id=?",'i',$u['id']));
 if($s){if($s['note_ts']&&$now-$s['note_ts']>120)$s['note']=null;$s['bill']=bill($s,$u['price_per_hour'],$s['stop_ts']?:$now);}
 $u['session']=$s;$r[]=$u;}
out(['now'=>$now,'units'=>$r,'games'=>rows(q("SELECT * FROM games ORDER BY id DESC")),'fnb'=>rows(q("SELECT * FROM fnb_items"))]);

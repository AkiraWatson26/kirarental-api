<?php // ===== KHUSUS PELANGGAN =====
$me=need('CUSTOMER');
switch($a){
case 'customer_start': // booking: nama otomatis dari akun, tanpa Open/Member
 start_session((int)$in['unit_id'],$me['name'],$me['id'],max(1,min(5,(int)($in['hours']??1))),0,max(0,min(6,(int)($in['sticks']??0))),0);
case 'customer_extend': // hanya sesi milik sendiri
 extend_session((int)$in['unit_id'],(int)($in['hours']??0),'Pelanggan',$me['id']);
case 'customer_add_fnb': // pesan menu, hanya untuk sesi sendiri
 $s=row(q("SELECT * FROM sessions WHERE unit_id=? AND customer_id=?",'ii',(int)$in['unit_id'],$me['id']));
 if($s&&$s['stop_ts'])out(['error'=>'Sesi sudah distop, pesan langsung ke kasir'],409);
 add_fnb($s,(int)$in['fnb_id'],1);
case 'customer_pay': // stop waktu & minta bayar; lunas setelah dikonfirmasi kasir
 $m=in_array($in['method']??'',['CASH','QRIS','TRANSFER'])?$in['method']:'CASH';$now=time();$uid=(int)$in['unit_id'];
 if(!row(q("SELECT id FROM sessions WHERE unit_id=? AND customer_id=?",'ii',$uid,$me['id'])))out(['error'=>'Bukan sesi Anda'],403);
 q("UPDATE sessions SET stop_ts=IFNULL(stop_ts,?),pay_method=? WHERE unit_id=? AND customer_id=?",'isii',$now,$m,$uid,$me['id']);out(['ok'=>true]);
case 'customer_history': // riwayat pribadi
 $rs=rows(q("SELECT * FROM transactions WHERE customer_id=? ORDER BY id DESC LIMIT 100",'i',$me['id']));
 out(['rows'=>$rs,'sum'=>array_sum(array_column($rs,'total'))]);}

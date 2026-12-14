<?php // ===== KHUSUS KASIR (admin juga boleh memantau) =====
$me=need('CASHIER','ADMIN');
switch($a){
case 'cashier_start': // walk-in: nama bebas, Open Billing, Member
 $name=trim((string)($in['renter_name']??''));if(!$name)out(['error'=>'Nama penyewa wajib diisi'],422);
 start_session((int)$in['unit_id'],$name,null,max(1,min(12,(int)($in['hours']??1))),!empty($in['open'])?1:0,max(0,min(6,(int)($in['sticks']??0))),!empty($in['member'])?1:0);
case 'cashier_extend':extend_session((int)$in['unit_id'],(int)($in['hours']??0),'Kasir');
case 'cashier_add_fnb':
 add_fnb(row(q("SELECT * FROM sessions WHERE unit_id=?",'i',(int)$in['unit_id'])),(int)$in['fnb_id'],1);
case 'cashier_stop': // checkout: hitung final, simpan transaksi, bebaskan unit
 $s=row(q("SELECT s.*,u.name unit_name,u.price_per_hour FROM sessions s JOIN units u ON u.id=s.unit_id WHERE s.unit_id=?",'i',(int)$in['unit_id']));
 if(!$s)out(['error'=>'Sesi tidak ditemukan'],404);$now=$s['stop_ts']?:time();$b=bill($s,$s['price_per_hour'],$now);
 $m=in_array($in['method']??'CASH',['CASH','QRIS','TRANSFER'])?$in['method']:'CASH';
 $db->begin_transaction();
 q("INSERT INTO transactions(unit_name,renter_name,customer_id,cashier,start_ts,end_ts,duration_min,rental_fee,overtime_fee,sticks_fee,fnb_fee,discount,total,method) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)",'ssisiiiiiiiiis',$s['unit_name'],$s['renter_name'],$s['customer_id'],$me['name'],$s['start_ts'],$now,$b['elapsed_min'],$b['rental'],$b['overtime'],$b['sticks'],$b['fnb'],$b['discount'],$b['total'],$m);
 q("DELETE FROM sessions WHERE id=?",'i',$s['id']);q("UPDATE units SET status='AVAILABLE' WHERE id=?",'i',$s['unit_id']);$db->commit();
 out(['ok'=>true,'receipt'=>$b+['unit'=>$s['unit_name'],'renter'=>$s['renter_name'],'fnb_detail'=>$s['fnb_detail'],'method'=>$m,'cashier'=>$me['name']]]);
case 'cashier_history': // rekap shift semua transaksi
 $from=strtotime(($in['from']??date('Y-m-d')).' 00:00:00');$to=$from+86400*max(1,(int)($in['days']??1));
 $rs=rows(q("SELECT * FROM transactions WHERE end_ts>=? AND end_ts<? ORDER BY id DESC",'ii',$from,$to));
 out(['rows'=>$rs,'sum'=>array_sum(array_column($rs,'total'))]);}

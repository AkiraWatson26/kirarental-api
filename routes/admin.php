<?php // ===== KHUSUS ADMIN =====
need('ADMIN');
switch($a){
// -- Unit & Harga
case 'admin_add_unit':$rc=$in['room_class']==='VIP'?'VIP':'BIASA';q("INSERT INTO units(name,room_class,console,price_per_hour,games) VALUES(?,?,?,?,?)",'sssis',$in['name'],$rc,$in['console'],(int)$in['price'],$in['games']??'');out(['ok'=>true]);
case 'admin_set_price':q("UPDATE units SET price_per_hour=GREATEST(1000,price_per_hour+?) WHERE id=?",'ii',(int)$in['delta'],(int)$in['unit_id']);out(['ok'=>true]);
case 'admin_unit_status':$st=$in['status']==='MAINTENANCE'?'MAINTENANCE':'AVAILABLE';q("UPDATE units SET status=? WHERE id=? AND status<>'PLAYING'",'si',$st,(int)$in['unit_id']);out(['ok'=>true]);
case 'admin_delete_unit':q("DELETE FROM units WHERE id=? AND status<>'PLAYING'",'i',(int)$in['unit_id']);out(['ok'=>true]);
// -- Katalog Game & menu F&B
case 'admin_add_game':$pf=in_array($in['platform'],['PS4','PS5'])?$in['platform']:'ALL';q("INSERT INTO games(title,genre,platform) VALUES(?,?,?)",'sss',$in['title'],$in['genre'],$pf);out(['ok'=>true]);
case 'admin_delete_game':q("DELETE FROM games WHERE id=?",'i',(int)$in['id']);out(['ok'=>true]);
case 'admin_add_fnb_item':q("INSERT INTO fnb_items(name,price) VALUES(?,?)",'si',$in['name'],(int)$in['price']);out(['ok'=>true]);
// -- Akun Kasir
case 'admin_cashiers':out(['rows'=>rows(q("SELECT id,name,username,pin_plain pin,active FROM users WHERE role='CASHIER'"))]);
case 'admin_add_cashier':
 if(!preg_match('/^\d{4,8}$/',$in['pin']??''))out(['error'=>'PIN harus 4-8 angka'],422);
 if(row(q("SELECT id FROM users WHERE username=?",'s',$in['username'])))out(['error'=>'Username sudah dipakai'],409);
 q("INSERT INTO users(name,username,pin_plain,password,role) VALUES(?,?,?,?,'CASHIER')",'ssss',$in['name'],$in['username'],$in['pin'],password_hash($in['pin'],PASSWORD_DEFAULT));out(['ok'=>true]);
case 'admin_toggle_cashier':q("UPDATE users SET active=1-active WHERE id=? AND role='CASHIER'",'i',(int)$in['id']);out(['ok'=>true]);
// -- Data Pelanggan
case 'admin_customers':out(['rows'=>rows(q("SELECT id,name,username,phone,created_at FROM customers ORDER BY id DESC"))]);}

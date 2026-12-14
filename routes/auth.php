<?php // LOGIN & AKUN (semua role)
switch($a){
case 'register': // pelanggan daftar mandiri
 foreach(['name','username','phone','password'] as $k)if(!trim((string)($in[$k]??'')))out(['error'=>"Field $k wajib diisi"],422);
 if(strlen($in['password'])<4)out(['error'=>'Password minimal 4 karakter'],422);
 if(row(q("SELECT id FROM customers WHERE username=?",'s',$in['username'])))out(['error'=>'Username sudah dipakai'],409);
 q("INSERT INTO customers(name,username,phone,password) VALUES(?,?,?,?)",'ssss',$in['name'],$in['username'],$in['phone'],password_hash($in['password'],PASSWORD_DEFAULT));
 out(['ok'=>true]);
case 'login': // type=customer -> tabel customers, type=staff -> tabel users (kasir/admin)
 $t=$in['type']??'customer';
 $u=$t==='customer'?row(q("SELECT * FROM customers WHERE username=?",'s',$in['username']??'')):row(q("SELECT * FROM users WHERE username=? AND active=1",'s',$in['username']??''));
 if(!$u||!password_verify($in['password']??'',$u['password']))out(['error'=>'Username atau password salah'],401);
 $role=$t==='customer'?'CUSTOMER':$u['role'];out(['token'=>mk($role,$u['id'],$u['name']),'user'=>['id'=>$u['id'],'name'=>$u['name'],'role'=>$role]]);
case 'forgot':
 $c=row(q("SELECT id FROM customers WHERE username=? AND phone=?",'ss',$in['username']??'',$in['phone']??''));
 if(!$c)out(['error'=>'Username & No. HP tidak cocok'],404);
 if(strlen($in['new_password']??'')<4)out(['error'=>'Password minimal 4 karakter'],422);
 q("UPDATE customers SET password=? WHERE id=?",'si',password_hash($in['new_password'],PASSWORD_DEFAULT),$c['id']);out(['ok'=>true]);}

<?php
// PINTU MASUK API. Salin seluruh folder backend ke C:\laragon\www\rental\
// URL: /rental/api.php?action=<nama>. Prefix action menentukan file rute:
//   register/login/forgot -> routes/auth.php      units       -> routes/shared.php
//   customer_*            -> routes/customer.php  (PELANGGAN)
//   cashier_*             -> routes/cashier.php   (KASIR; admin juga boleh)
//   admin_*               -> routes/admin.php     (ADMIN saja)
require __DIR__.'/lib.php';
$f=match(true){
 in_array($a,['register','login','forgot'])=>'auth', $a==='units'=>'shared',
 str_starts_with($a,'customer_')=>'customer', str_starts_with($a,'cashier_')=>'cashier', str_starts_with($a,'admin_')=>'admin',
 default=>null};
if(!$f)out(['error'=>'Action tidak dikenal'],404);
require __DIR__."/routes/$f.php";

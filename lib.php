<?php
// FUNGSI BERSAMA: koneksi DB (Lokal & TiDB Cloud SSL), token, hitung tagihan, mulai & extend sesi.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if($_SERVER['REQUEST_METHOD']==='OPTIONS')exit;

mysqli_report(MYSQLI_REPORT_OFF);

$host = getenv('DB_HOST') ?: 'localhost';
$port = (int)(getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$name = getenv('DB_NAME') ?: 'rental_ps';

$db = mysqli_init();
if ($host !== 'localhost' && $host !== '127.0.0.1') {
    mysqli_ssl_set($db, NULL, NULL, "/etc/ssl/certs/ca-certificates.crt", NULL, NULL);
    $connected = @$db->real_connect($host, $user, $pass, $name, $port, NULL, MYSQLI_CLIENT_SSL);
} else {
    $connected = @$db->real_connect($host, $user, $pass, $name, $port);
}

if (!$connected) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi database gagal: ' . $db->connect_error]);
    exit;
}
$db->set_charset('utf8mb4');

define('SECRET', getenv('APP_SECRET') ?: 'GANTI-DENGAN-KATA-ACAK');
const STICK=5000;
const DISC=0.10;

$in=json_decode(file_get_contents('php://input'),true)?:[];
$a=$_GET['action']??'';

function out($d,$c=200){http_response_code($c);echo json_encode($d);exit;}
function q($sql,$t='',...$p){global $db;$s=$db->prepare($sql);if(!$s)out(['error'=>$db->error],500);if($t)$s->bind_param($t,...$p);$s->execute();return $s;}
function rows($s){return $s->get_result()->fetch_all(MYSQLI_ASSOC);}
function row($s){return rows($s)[0]??null;}
function mk($r,$id,$n){$p=base64_encode(json_encode([$r,$id,$n,time()+43200]));return $p.'.'.hash_hmac('sha256',$p,SECRET);}
function need(...$roles){[$p,$sig]=explode('.',($_SERVER['HTTP_X_TOKEN']??'.').'.');
 if(!hash_equals(hash_hmac('sha256',$p,SECRET),$sig))out(['error'=>'Sesi tidak valid, silakan login ulang'],401);
 $d=json_decode(base64_decode($p),true);if($d[3]<time()||!in_array($d[0],$roles))out(['error'=>'Akses ditolak'],403);
 return ['role'=>$d[0],'id'=>$d[1],'name'=>$d[2]];}

if(!row(q("SELECT id FROM users LIMIT 1")))q("INSERT INTO users(name,username,password,role) VALUES('Administrator','admin',?, 'ADMIN')",'s',password_hash('1234',PASSWORD_DEFAULT));

function bill($s,$price,$now){
 $el=max(0,intdiv($now-$s['start_ts'],60));$qt=$price/4;
 if($s['is_open']){$hrs=max(1,ceil($el/60));$base=ceil(max($el,1)/15)*$qt;$over=0;}
 else{$hrs=$s['booked_hours'];$base=$hrs*$price;$over=ceil(max(0,$el-$hrs*60)/15)*$qt;}
 $stk=$s['extra_sticks']*STICK*$hrs;$disc=$s['is_member']?round(($base+$over)*DISC):0;
 return ['elapsed_min'=>$el,'rental'=>(int)$base,'overtime'=>(int)$over,'sticks'=>(int)$stk,'fnb'=>(int)$s['fnb_total'],'discount'=>(int)$disc,'total'=>(int)($base+$over+$stk+$s['fnb_total']-$disc)];}

function start_session($uid,$name,$cid,$hrs,$open,$stk,$mem){global $db;$ts=time();
 $db->begin_transaction();
 $up=q("UPDATE units SET status='PLAYING' WHERE id=? AND status='AVAILABLE'",'i',$uid);
 if($up->affected_rows!==1){$db->rollback();out(['error'=>'Unit sudah dipakai / tidak tersedia'],409);}
 q("INSERT INTO sessions(unit_id,renter_name,customer_id,start_ts,booked_hours,is_open,extra_sticks,is_member) VALUES(?,?,?,?,?,?,?,?)",'isiiiiii',$uid,$name,$cid,$ts,$hrs,$open,$stk,$mem);
 $db->commit();out(['ok'=>true]);}

function add_fnb($s,$fid,$qty){
 $f=row(q("SELECT * FROM fnb_items WHERE id=?",'i',$fid));if(!$s||!$f)out(['error'=>'Data tidak ditemukan'],404);
 $total=$f['price']*$qty;$d=str_repeat($f['name'].',',$qty);
 q("UPDATE sessions SET fnb_total=fnb_total+?,fnb_detail=CONCAT(IFNULL(fnb_detail,''),?) WHERE id=?",'isi',$total,$d,$s['id']);out(['ok'=>true]);}

function extend_session($uid,$h,$by,$onlyCustomerId=null){
 if($h<1||$h>3)out(['error'=>'Tambah 1-3 jam'],422);
 $s=row(q("SELECT * FROM sessions WHERE unit_id=?",'i',$uid));if(!$s)out(['error'=>'Sesi tidak ditemukan'],404);
 if($onlyCustomerId!==null&&$s['customer_id']!=$onlyCustomerId)out(['error'=>'Bukan sesi Anda'],403);
 if($s['stop_ts'])out(['error'=>'Sesi sudah distop, menunggu pembayaran'],409);
 if($s['is_open'])out(['error'=>'Mode Open tidak perlu tambah jam'],422);
 $note="+$h Jam oleh $by";$nt=time();
 q("UPDATE sessions SET booked_hours=booked_hours+?,note=?,note_ts=? WHERE id=?",'isii',$h,$note,$nt,$s['id']);out(['ok'=>true]);}
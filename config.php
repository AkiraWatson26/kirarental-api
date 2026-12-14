<?php
// Nilai diambil dari environment variable (aman untuk GitHub). Untuk lokal, isi nilai di kanan ?: bila perlu.
function env($k,$d=''){$v=getenv($k);return $v===false||$v===''?$d:$v;}
define('DB_HOST',env('DB_HOST','localhost'));
define('DB_PORT',(int)env('DB_PORT','3306'));       // TiDB Cloud: 4000
define('DB_NAME',env('DB_NAME','rental_ps'));
define('DB_USER',env('DB_USER','root'));            // TiDB Cloud: berawalan prefix, misalnya abc123.root
define('DB_PASS',env('DB_PASS',''));
define('DB_SSL',env('DB_SSL','0')==='1');           // TiDB Cloud: wajib 1
define('DB_CA',env('DB_CA',''));                    // di Docker/Linux: /etc/ssl/certs/ca-certificates.crt
define('APP_SECRET',env('APP_SECRET','GANTI-INI'));
define('ADMIN_PIN',env('ADMIN_PIN',''));            // dipakai hanya bila tabel users masih kosong

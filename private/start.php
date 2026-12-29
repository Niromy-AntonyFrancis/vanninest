<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Colombo');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data: https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$config = require __DIR__.'/../config.php';

session_name('vanninest');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '3600');

session_set_cookie_params([
    'httponly' => true,
    'secure' => getenv('APP_ENV') === 'production'
        || (!empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off'),
    'samesite' => 'Lax',
    'path' => '/'
]);

if (PHP_SAPI !== 'cli') {
    require_once __DIR__.'/session.php';

    session_set_save_handler(
        new DatabaseSessionHandler(dbConnect()),
        true
    );
}

session_start();

header('Cache-Control: private, no-store');

$_SESSION['token'] ??= bin2hex(random_bytes(32));

$local=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true);
$types=['Single room','Shared room','Home'];
$amenities=['Wi-Fi','Kitchen','Attached bathroom','Study desk','No water bill','Fan','Air conditioning'];

function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

function icon($name,$size=18){return '<svg width="'.$size.'" height="'.$size.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="assets/icons.svg#'.$name.'"/></svg>';}
function csrf(){echo '<input type="hidden" name="csrf" value="'.h($_SESSION['token']).'">';}
function check($ok,$message){if(!$ok)throw new DomainException($message);}
function go($url='index.php',$message=''){if($message!=='')$_SESSION['flash']=$message;header('Location: '.$url,true,303);exit;}

function dbConnect($serverOnly = false)
{
    global $config;

    // Build MySQL connection string
    $dsn = "mysql:host={$config['host']};"
         . "port={$config['port']};"
         . "charset=utf8mb4";

    if (!$serverOnly) {
        $dsn .= ";dbname={$config['database']}";
    }

    // PDO options
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false
    ];

    // Configure TLS for TiDB Cloud
    if (!empty($config['ssl_ca'])) {

        $caFile = $config['ssl_ca'];

        if (!is_file($caFile)) {
            throw new RuntimeException(
                "TiDB CA certificate not found: " . $caFile
            );
        }

        $options[PDO::MYSQL_ATTR_SSL_CA] = $caFile;

        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[
                constant('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')
            ] = true;
        }
    }

    // Connect to database
    $db = new PDO(
        $dsn,
        $config['user'],
        $config['password'],
        $options
    );

    // Sri Lankan timezone
    $db->exec("SET time_zone = '+05:30'");

    return $db;
}

function q($sql,$params=[]){global $db;$s=$db->prepare($sql);$s->execute($params);return $s;}
function one($sql,$params=[]){return q($sql,$params)->fetch();}
function field($key,$min=1,$max=120){
 $v=trim(is_string($_POST[$key]??null)?$_POST[$key]:'');
 check(strlen($v)>=$min&&strlen($v)<=$max,"Check the ".str_replace('_',' ',$key)." field.");
 return $v;
}
function numberField($key,$min,$max){
 $v=filter_var($_POST[$key]??'',FILTER_VALIDATE_INT);
 check($v!==false&&$v>=$min&&$v<=$max,"Invalid $key.");return $v;
}
function credentials(){
 $email=strtolower(field('email',3,190));
 check(filter_var($email,FILTER_VALIDATE_EMAIL),'Enter a valid email address.');
 return $email;
}
function passwordValue(){
 $p=$_POST['password']??'';
 check(is_string($p)&&strlen($p)>=10&&strlen($p)<=72&&$p===($_POST['repeat']??null),'Use 10–72 bytes and enter the same password twice.');
 return password_hash($p,PASSWORD_DEFAULT);
}
function roomState($r){
 if($r['status']!=='Approved')return $r['status'];
 if(!$r['vacancies'])return 'Full';
 if(!$r['sample']&&time()-strtotime($r['confirmed'])>=14*86400)return 'Expired';
 return 'Available';
}
function photoUrl($r){return $r['sample']?'assets/'.$r['sample']:'?photo='.$r['id'];}
function verifyCsrf(){check(is_string($_POST['csrf']??null)&&hash_equals($_SESSION['token'],$_POST['csrf']),'Please refresh the page and try again.');}
function headPage($title){?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="icon" type="image/webp" href="assets/vanninest.webp"><title><?=h($title)?> | VanniNest</title><link rel="stylesheet" href="assets/style.css?v=5"><link rel="stylesheet" href="assets/leaflet.css"><script defer src="assets/leaflet.js"></script><script defer src="assets/app.js?v=4"></script><script defer src="assets/locale.js"></script></head><body><?php }
function brand(){?><a class="brand" href="index.php"><img src="assets/vanninest.webp" width="1536" height="1024" alt="VanniNest"></a><?php }
function accountInputs($register=true){if($register){?><label>Full name<input name="name" autocomplete="name" required maxlength="90"></label><?php }?><label>Email<input name="email" type="email" autocomplete="email" maxlength="190" required></label><?php passwordInputs($register);}
function passwordInputs($new=true){?><label>Password<input type="password" autocomplete="<?=$new?'new-password':'current-password'?>" name="password" required minlength="10" maxlength="72"></label><?php if($new){?><label>Confirm password<input type="password" name="repeat" autocomplete="new-password" required minlength="10" maxlength="72"></label><small>Use at least 10 characters.</small><?php }}

// Canonical areas shared by search, listing submission and review.
$areas=['Vavuniya','Vavuniya Town','Pambaimadu','Pambaimadu Road','Mannar Road',
 'Kurumankadu','Kanagarayankulam','Nelukkulam','veappangkulam','thonikkal','puvarasangkulam',
 'Pavatkulam','Nelukkulam','Vavuniya North','Vavuniya South','hostel road','ammachi road'];
function validFeatures($input){
 global $amenities;
 return array_values(array_intersect($amenities,array_filter((array)$input,'is_string')));
}
function accountFacilities($id){
 global $db;
 if(!one("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='facility_preferences'")){
  $db->exec("CREATE TABLE IF NOT EXISTS facility_preferences (user_id INT UNSIGNED PRIMARY KEY, facilities TEXT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 }
 return validFeatures(explode(',',one('SELECT facilities FROM facility_preferences WHERE user_id=?',[$id])['facilities']??''));
}

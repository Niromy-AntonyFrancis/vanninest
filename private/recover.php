<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/start.php';
$db=dbConnect();
$email=$argv[1]??'';
$token=bin2hex(random_bytes(32));
if(q('UPDATE users SET reset_hash=?,reset_until=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE email=?',[hash('sha256',$token),$email])->rowCount()){
 echo "Private recovery link, valid for 30 minutes. Give it only to the verified account holder.\nhttp://localhost/vanninest/index.php?p=reset&token=$token\n";
}else echo "Check the registered email address.\n";

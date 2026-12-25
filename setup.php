<?php
require __DIR__.'/private/start.php';
if(!$local){http_response_code(403);exit('Open setup from localhost on your computer.');}
$error='';
try{
 $db=dbConnect(true);
 $name=$config['database'];
 check(preg_match('/^[a-zA-Z0-9_]+$/',$name),'Check the database name in config.php.');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  verifyCsrf();
  $admin=field('name',2,90);$email=credentials();$pass=passwordValue();
  $db->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  $db->exec("USE `$name`");
  check(one("SELECT GET_LOCK('vanninest_install',5) AS ok")['ok'],'Setup is already running.');
  foreach(explode(';',file_get_contents(__DIR__.'/private/schema.sql')) as $sql)if(trim($sql))$db->exec($sql);
  check(!one("SELECT id FROM users LIMIT 1"),'Already installed. Sign in using your existing account.');
  $db->exec(file_get_contents(__DIR__.'/private/gallery.sql'));
  $db->beginTransaction();
  q("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'Admin')",[$admin,$email,$pass]);
  if(isset($_POST['samples']))foreach(require __DIR__.'/private/samples.php' as $i=>$sample){
   q("INSERT INTO rooms(title,area,distance,rent,room_type,vacancies,facilities,sample,address,description,status,confirmed,reviewed) VALUES(?,?,?,?,?,?,?,?,?,'Fictional sample for demonstration only.','Approved',NOW(),NOW())",[...$sample,"room$i.webp",$sample[1]]);
  }
  $db->commit();
  go('index.php?p=login','Setup complete. Sign in with your administrator email and password.');
 }
 if(one('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',[$name])){
  $db->exec("USE `$name`");
  if(one("SHOW TABLES LIKE 'users'")&&one('SELECT id FROM users LIMIT 1'))go('index.php','Already installed.');
 }
}catch(Throwable $e){
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 $error=$e instanceof DomainException?$e->getMessage():'Start MySQL in XAMPP and check the host, port, credentials and database permissions in config.php.';
}
headPage('Setup');?>
<main class="account"><?php brand()?><form class="stack" method="post"><?php csrf()?><h2>Create your administrator account</h2><p>Set up your local database and choose a private login.</p>
<?php if($error):?><p class="error"><?=h($error)?></p><?php endif;accountInputs();?>
<label class="inline"><input type="checkbox" checked name="samples">Include six fictional sample listings</label>
<button class="primary">Install VanniNest</button><a href="index.php">Go to app</a></form></main></body></html>

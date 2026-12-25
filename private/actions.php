<?php
verifyCsrf();
$action=field('action',1,30);
if($action==='logout'){
 $_SESSION=[];session_destroy();go();
}
if($action==='register'){
 $role=field('role');check(in_array($role,['Owner','Student'],true),'Choose Student or Owner.');
 $email=credentials();$name=field('name',2,90);$hash=passwordValue();
 check(!one('SELECT id FROM users WHERE email=?',[$email]),'That email is already registered.');
 q('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)',[$name,$email,$hash,$role]);
 go('?p=login','Account created. Please sign in.');
}
if($action==='login'||$action==='forgot'){
 $email=credentials();
 $key=hash('sha256',$action.'|'.$email.'|'.$_SERVER['REMOTE_ADDR']);
 q('DELETE FROM attempts WHERE started<DATE_SUB(NOW(),INTERVAL 15 MINUTE)');
 $attempt=one('SELECT failures FROM attempts WHERE fingerprint=?',[$key]);
 check(!$attempt||$attempt['failures']<8,'Too many attempts. Try again in 15 minutes.');
 q('INSERT INTO attempts(fingerprint,failures,started) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE failures=failures+1',[$key]);
 $u=one('SELECT * FROM users WHERE email=?',[$email]);
 if($action==='forgot'){
  if($u&&$config['mail_from']&&$config['public_url']){
   $token=bin2hex(random_bytes(32));
   q('UPDATE users SET reset_hash=?,reset_until=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE id=?',[hash('sha256',$token),$u['id']]);
   $url=rtrim($config['public_url'],'/').'/index.php?p=reset&token='.$token;
   @mail($email,'Reset your VanniNest password',"Open this link within 30 minutes to change your password.\n".$url,'From: '.$config['mail_from']);
  }
  go('?p=login','If registered, you can use the emailed link when mail is configured. For offline recovery, contact the local administrator.');
 }
 check($u&&is_string($_POST['password']??null)&&password_verify($_POST['password'],$u['password_hash']),'Incorrect email or password.');
 q('DELETE FROM attempts WHERE fingerprint=?',[$key]);
 session_regenerate_id(true);
 $_SESSION=['user'=>$u['id'],'version'=>$u['version'],'token'=>bin2hex(random_bytes(32))];
 go('index.php','Signed in as '.$u['name'].'.');
}
if($action==='reset'){
 $hash=hash('sha256',field('token',64,64));
 check(q('UPDATE users SET password_hash=?,version=version+1,reset_hash=NULL,reset_until=NULL WHERE reset_hash=? AND reset_until>NOW()',[passwordValue(),$hash])->rowCount()===1,'This link is invalid or expired.');
 go('?p=login','Your password has changed. Sign in again.');
}
check($user,'Please sign in first.');
require __DIR__.'/events.php';
if($action==='preferences'){
 accountFacilities($uid);
 $prefs=validFeatures($_POST['features']??[]);
 q('INSERT INTO facility_preferences(user_id,facilities) VALUES(?,?) ON DUPLICATE KEY UPDATE facilities=VALUES(facilities)',[$uid,implode(',',$prefs)]);
 go('?p=account','Facilities saved.');
}
if($action==='change'){
 check(password_verify((string)($_POST['current']??''),$user['password_hash']),'Current password is incorrect.');
 q('UPDATE users SET password_hash=?,version=version+1,reset_hash=NULL,reset_until=NULL WHERE id=?',[passwordValue(),$uid]);
 $_SESSION['version']++;session_regenerate_id(true);go('?p=account','Password updated.');
}
if($action==='resolve'){
 check($admin,'Administrator access required.');
 q('UPDATE reports SET resolved=NOW() WHERE id=?',[numberField('id',1,PHP_INT_MAX)]);go('?p=review','Report resolved.');
}
$id=numberField('id',0,PHP_INT_MAX);
$r=$id?one('SELECT * FROM rooms WHERE id=?',[$id]):null;
if($action==='submit'){
 check($owner&&(!$id||($r&&$r['owner_id']==$uid)),'Only the listing owner may submit changes.');
 $area=field('area',2,100);
 check(in_array($area,$areas,true),'Select an area within Vavuniya District.');
 $phone=field('phone',10,10);check(preg_match('/^0[0-9]{9}$/',$phone),'Use a 10-digit local phone number.');
 $type=field('room_type');check(in_array($type,$types,true),'Choose a room type.');
 $features=validFeatures($_POST['features']??[]);
 $extra=ownerExtras($features);
 $distance=campusDistance($extra[0],$extra[1]);check($features,'Choose at least one facility.');
 $values=[field('title',2),$area,field('address',3,180),$phone,$type,numberField('rent',1,10000000),$distance,numberField('vacancies',0,100),implode(',',$features),field('description',0,1500)];
 ensureGallery();
 $batch=uploadBatch();
 $db->beginTransaction();
 if($id)one('SELECT id FROM rooms WHERE id=? AND owner_id=? FOR UPDATE',[$id,$uid]);
 if($id){
  q("UPDATE rooms SET title=?,area=?,address=?,phone=?,room_type=?,rent=?,distance=?,vacancies=?,facilities=?,description=?,status='Pending',confirmed=NOW(),reviewed=NULL,note='' WHERE id=? AND owner_id=?",[...$values,$id,$uid]);
 }else{
  q('INSERT INTO rooms(title,area,address,phone,room_type,rent,distance,vacancies,facilities,description,owner_id,confirmed) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())',[...$values,$uid]);
  $id=$db->lastInsertId();
 }
 q('UPDATE rooms SET lat=?,lng=?,suitable=?,deposit=?,advance=?,water=?,power=? WHERE id=?',[...$extra,$id]);
 saveGallery($id,$batch);
 $db->commit();go('?p=mine','Listing sent for administrator review.');
}
check($r,'Listing unavailable.');
if($action==='confirm'){
 check($owner&&$r['owner_id']==$uid,'Only the listing owner can confirm availability.');
 q('UPDATE rooms SET vacancies=?,confirmed=NOW() WHERE id=? AND owner_id=?',[numberField('vacancies',0,100),$id,$uid]);
 alertSaved($id,$r['title'].' · Available rooms: '.(int)$_POST['vacancies']);
 go('?p=mine','Availability updated.');
}
if($action==='review'){
 check($admin,'Administrator access required.');
 $status=field('status');check(in_array($status,['Approved','Needs changes','Suspended'],true),'Invalid decision.');
 if($status==='Approved')check(in_array($r['area'],$areas,true),'Select an area within Vavuniya District before approval.');
 q('UPDATE rooms SET status=?,reviewed=NOW(),note=? WHERE id=?',[$status,field('note',0,250),$id]);
 notifyUser($r['owner_id'],$r['title'].' · '.$status.' '.field('note',0,250));
 alertSaved($id,$r['title'].' · '.$status);
 go('?p=review','Review saved.');
}
if($action==='remove'){
 q('DELETE FROM saved WHERE user_id=? AND room_id=?',[$uid,$id]);go($back,'Removed from saved rooms.');
}
check($r['status']==='Approved','This listing is unavailable.');
if($action==='save'){
 q('INSERT IGNORE INTO saved(user_id,room_id) VALUES(?,?)',[$uid,$id]);go($back,'Room saved.');
}
if($action==='report'){
 q('INSERT INTO reports(user_id,room_id,reason) VALUES(?,?,?)',[$uid,$id,field('reason',2,300)]);
 go('?p=room&id='.$id,'Report sent for review.');
}
throw new DomainException('Unknown action.');

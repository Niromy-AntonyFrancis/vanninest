<?php
if (isset($_GET['photo'])) {
    ob_start();
}
require __DIR__.'/private/start.php';
require __DIR__.'/private/gallery.php';
require __DIR__.'/private/upgrade.php';
require __DIR__.'/private/panels.php';
try{
 $db=dbConnect();
 $installed=one('SELECT id FROM users LIMIT 1');
 if(!$installed)throw new RuntimeException();
}catch(Throwable $e){
 if($local)go('setup.php');
 http_response_code(503);exit('VanniNest requires local database setup.');
}
upgradeBoard();
$user=one('SELECT * FROM users WHERE id=? AND version=?',[$_SESSION['user']??0,$_SESSION['version']??0]);
$uid=$user['id']??0;
$admin=$user&&$user['role']==='Admin';
$owner=$user&&$user['role']==='Owner';
if(isset($_GET['photo'])){
 $slot=(int)($_GET['slot']??1);
 if($slot!==1)ensureGallery();
 $table=$slot===1?'photos':'room_gallery';
 $where=$slot===1?'':' AND slot=?';
 $args=[(int)$_GET['photo'],$uid,(int)$admin];
 if($slot!==1)$args[]=$slot;
 $photo=one("SELECT mime,image FROM $table JOIN rooms ON rooms.id=room_id WHERE rooms.id=? AND (status='Approved' OR owner_id=? OR ?=1)".$where,$args);
 if(!$photo){http_response_code(404);exit;}
 
  ob_end_clean();

  header('Content-Type: '.$photo['mime']);
  echo $photo['image'];
  exit;
  
}
$p=(string)($_GET['p']??'explore');
$back='index.php?'.http_build_query($_GET);
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{check(!empty($_POST),'Upload too large. Try smaller photos or set post_max_size to 16M in php.ini and restart Apache.');require __DIR__.'/private/actions.php';}
 catch(Throwable $e){
  if($db->inTransaction())$db->rollBack();
  $error=$e instanceof DomainException?$e->getMessage():'Could not save changes. Check your inputs and try again.';
  if(!($e instanceof DomainException))error_log($e->getMessage());
  go($back,$error);
 }
}
if(($p==='review'&&!$admin)||(in_array($p,['mine','edit'])&&!$owner)||(in_array($p,['saved','account'])&&!$user))go($user?'index.php':'?p=login','Sign in with the appropriate account.');
$id=(int)($_GET['id']??0);
$r=$id?one('SELECT * FROM rooms WHERE id=?',[$id]):null;
if($p==='room'&&(!$r||($r['sample']&&!$config['samples'])||(!$admin&&$r['owner_id']!=$uid&&!in_array($r['area'],$areas,true))||(!$admin&&$r['owner_id']!=$uid&&$r['status']!=='Approved')))go('index.php','This room is unavailable.');
if($p==='edit'&&$id&&(!$r||$r['owner_id']!=$uid))go('?p=mine','Listing unavailable.');
$saved=array_column(q('SELECT room_id FROM saved WHERE user_id=?',[$uid])->fetchAll(),'room_id');
$nav=['explore'=>['Explore','search'],'saved'=>['Saved'.($saved?' ('.count($saved).')':''),'heart']];
if($owner)$nav['mine']=['My listings','layout-dashboard'];
if($admin)$nav['review']=['Review','clipboard-check'];
function actionFields($name,$id=0){csrf();?><input type="hidden" name="action" value="<?=h($name)?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
function heart($item){
 global $user,$saved;
 $on=in_array($item['id'],$saved);
 if(!$user){?><a class="circle heart" aria-label="Sign in to save" href="?p=login"><?=icon('heart',20)?></a><?php return;}
 ?><form method="post"><?php actionFields($on?'remove':'save',$item['id'])?><button aria-label="<?=$on?'Remove from saved':'Save room'?>" class="circle heart <?=$on?'liked':''?>"><?=icon('heart',20)?></button></form><?php
}
function options($list,$current){foreach($list as $v){?><option <?=$v===$current?'selected':''?>><?=h($v)?></option><?php }}
function features($selected){global $amenities;?><div class="tools"><?php foreach($amenities as $v):?><label class="chip"><input type="checkbox" name="features[]" value="<?=h($v)?>" <?=in_array($v,$selected)?'checked':''?>><?=h($v)?></label><?php endforeach?></div><?php }
function summary($item){?>
 <div class="between"><strong>Rs. <?=number_format($item['rent'])?> <small>/ month</small></strong><small><?=$item['sample']?'Sample':''?></small></div>
 <a class="title" href="?p=room&amp;id=<?=$item['id']?>"><?=h($item['title'])?></a>
 <div class="meta"><?=icon('map-pin')?><?=h($item['area'])?> · <?=(float)$item['distance']?> km to campus<?=isset($item['lat'])?'':' (owner estimate)'?></div>
 <div class="meta"><?=icon('bed-double')?><?=h($item['room_type'])?> · <?=h($item['suitable'])?><i></i><?=icon('users-round')?><?=$item['vacancies']?> room<?=$item['vacancies']==1?'':'s'?> free</div>
 <div class="time"><?=icon('clock-3',15)?><?=$item['sample']?'Illustrative availability':'Confirmed '.date('j M Y, g:i a',strtotime($item['confirmed']))?></div>
<?php }
function picture($item){global $p;$s=roomState($item);?>
 <div class="photo"><a class="image" href="<?=$p==='room'?h(photoUrl($item)):'?p=room&amp;id='.$item['id']?>"><img src="<?=h(photoUrl($item))?>" alt="<?=h($item['title'])?>"></a><span class="badge"><?=icon('badge-check',16)?><?=$item['sample']&&$s==='Available'?'Sample listing':($s==='Available'?'Reviewed':h($s))?></span><?php if(!in_array($p,['mine','review']))heart($item)?></div>
<?php }
headPage(ucfirst($p));?>
<div class="bar"><div class="wrap between"><span>Vavuniya District</span><div class="tools"><?php if($uid):?><a href="?p=account#alerts">Notifications <b><?=one("SELECT COUNT(*) n FROM alerts WHERE recipient=? AND seen=0",[$uid])['n']?></b></a><?php endif?><select id="language" aria-label="Language"><option value="en">English</option><option value="ta">தமிழ்</option><option value="si">සිංහල</option></select></div></div></div>
<header><div class="wrap nav"><?php brand()?>
<nav id="nav"><?php foreach($nav as $key=>[$label,$ic]):?><a href="?p=<?=$key?>" class="<?=$p===$key?'current':''?>"><?=icon($ic,17)?><?=h($label)?></a><?php endforeach?>
<?php if($user):?><a class="hamb" href="?p=account">Account</a><?php endif?></nav>
<div class="tools">
<?php if(!$user):?><a href="?p=login" class="login">Sign in</a><a class="primary add" href="?p=register">Register</a>
<?php else:if($owner):?><a class="primary add" href="?p=edit"><?=icon('plus')?>List a room</a><?php endif?><a class="circle avatar" href="?p=account" aria-label="Account"><?=icon('user-round',20)?></a><?php endif?>
<button class="hamb" id="menu" aria-label="Menu" aria-expanded="false"><?=icon('menu',23)?></button></div></div></header>
<?php if(isset($_SESSION['flash'])):?><div class="notice" role="status"><?=h($_SESSION['flash'])?></div><?php unset($_SESSION['flash']);endif;
if(in_array($p,['register','login','forgot','reset','account'])):?>
<main class="account"><?php if($p!=='account')brand();?><form class="stack" method="post">
<?php if($p==='account'):?>
<h2><?=h($user['name'])?></h2><p><?=h($user['email'])?> · <?=h($user['role'])?></p>
<?php actionFields('logout')?><button class="outline"><?=icon('log-out')?>Sign out</button></form>
<form class="stack" method="post"><?php actionFields('preferences');$prefs=accountFacilities($uid)?>
<h3>Preferred facilities</h3><p>Save your choices here, then search for rooms with all of them.</p>
<?php features($prefs)?><button class="primary">Save facilities</button>
<?php if($prefs):?><a href="index.php?<?=h(http_build_query(['features'=>$prefs]))?>">Search with saved facilities</a><?php endif?></form>
<div id="alerts"><?php accountPanel()?></div><form class="stack" method="post"><?php actionFields('change')?><h3>Change password</h3>
<label>Current password<input type="password" name="current" autocomplete="current-password" required></label><?php passwordInputs()?><button class="primary">Update password</button>
<?php elseif($p==='forgot'):actionFields('forgot');?>
<h2>Reset your password</h2><p><?=$config['mail_from']&&$config['public_url']?'Request a password reset link.':'Email delivery is off. Ask your local administrator for a private recovery link using the instructions in README.md.'?></p>
<?php if($config['mail_from']&&$config['public_url']):?><label>Registered email<input type="email" name="email" required></label><button class="primary">Send reset link</button><?php endif?><a href="?p=login">Back to sign in</a>
<?php elseif($p==='reset'):actionFields('reset');?><h2>Choose a new password</h2><input type="hidden" name="token" value="<?=h($_GET['token']??'')?>"><?php passwordInputs()?><button class="primary">Reset password</button>
<?php elseif($p==='register'):actionFields('register');?>
<h2>Create an account</h2><label>Account type<select name="role"><option>Student</option><option>Owner</option></select></label><?php accountInputs()?><button class="primary">Register</button><a href="?p=login">Already registered? Sign in</a>
<?php else:actionFields('login');?><h2>Welcome back</h2><?php accountInputs(false)?><button class="primary">Sign in</button><a href="?p=forgot">Forgot password?</a><a href="?p=register">Create an account</a><?php endif?>
</form></main>
<?php elseif($p==='edit'):?>
<main class="wrap narrow"><form class="stack box" method="post" enctype="multipart/form-data">
<?php actionFields('submit',$id)?><h2><?=$id?'Edit listing':'List a room'?></h2><p>Confirm the property details and vacancies. An administrator will review your submission before publication.</p>
<label>Area in Vavuniya District<select name="area" required><option value="">Select area</option><?php options($areas,$r['area']??'')?></select></label>
<?php foreach(['title'=>'Property name','address'=>'Street address','phone'=>'Contact number (10 digits)'] as $k=>$label):?>
<label><?=h($label)?><input name="<?=$k?>" required minlength="2" maxlength="<?=['title'=>120,'area'=>100,'address'=>180,'phone'=>10][$k]?>" <?=$k==='phone'?'pattern="0[0-9]{9}" inputmode="tel"':''?> value="<?=h($r[$k]??'')?>"></label>
<?php endforeach?>
<div class="pair"><label>Room type<select name="room_type"><?php options($types,$r['room_type']??'')?></select></label>
<?php foreach(['rent'=>'Monthly rent (Rs.)','vacancies'=>'Available rooms'] as $k=>$label):?><label><?=$label?><input required type="number" name="<?=$k?>" min="<?=$k==='rent'?1:0?>" max="<?=$k==='rent'?10000000:100?>" step="<?=$k==='distance'?'0.01':1?>" value="<?=h($r[$k]??'')?>"></label><?php endforeach?></div>
<?php editPanel($r)?><b>Facilities</b><?php features(explode(',',$r['facilities']??''))?>
<label>Description<textarea name="description" maxlength="1500"><?=h($r['description']??'')?></textarea></label>
<?php photoEditor($id)?>
<button class="primary">Submit for review</button></form></main>
<?php elseif($p==='room'):?>
<main class="wrap narrow"><section class="detail stack box"><?php picture($r);gallery($r);summary($r);?>
<p><?=nl2br(h($r['description']))?></p><div class="tools"><?php foreach(validFeatures(explode(',',$r['facilities'])) as $f):?><span class="chip"><?=h($f)?></span><?php endforeach?></div>
<p><?=h($r['address'])?></p><?php detailPanel($r)?>
<div class="tools"><a class="outline" rel="noreferrer" target="_blank" href="https://www.google.com/maps/search/?api=1&amp;query=<?=rawurlencode(isset($r['lat'])?$r['lat'].','.$r['lng']:$r['address'].', Vavuniya, Sri Lanka')?>"><?=icon('map-pinned')?>View map</a>
<?php if(!$r['sample']&&$user):?><a class="primary" href="tel:<?=h($r['phone'])?>"><?=icon('phone')?><?=h($r['phone'])?></a><a class="outline" target="_blank" rel="noreferrer" href="https://wa.me/94<?=h(substr($r['phone'],1))?>">WhatsApp</a><?php elseif(!$user&&!$r['sample']):?><a class="primary" href="?p=login">Sign in to contact</a><?php endif?></div>
<?php if($user&&$r['status']==='Approved'):?><details><summary><?=icon('flag',16)?> Report inaccurate information</summary><form method="post" class="stack"><?php actionFields('report',$id)?><label>What needs correcting?<textarea required minlength="2" maxlength="300" name="reason"></textarea></label><button class="outline">Send report</button></form></details><?php endif?>
<?php if($admin):?>
<form class="stack review" method="post"><?php actionFields('review',$id)?><h3>Administrator review</h3>
<p>Check all photos, address, rent, phone number and room details. Approval confirms a review of submitted information only.</p>
<?php if(one('SELECT id FROM rooms WHERE id<>? AND address=?',[$id,$r['address']])):?><p class="error">Another listing uses this address. Check for a duplicate.</p><?php endif?>
<label>Feedback for owner<input name="note" maxlength="250" value="<?=h($r['note'])?>"></label><div class="tools"><button class="primary" name="status" value="Approved">Approve</button><button class="outline" name="status" value="Needs changes">Request changes</button><button class="outline" name="status" value="Suspended">Suspend</button></div></form>
<?php endif?></section></main>
<?php else:require __DIR__.'/private/browse.php';endif?>
<footer class="wrap">VanniNest · University of Vavuniya <span>Sample listings are fictional. Distances are approximate.</span></footer></body></html>

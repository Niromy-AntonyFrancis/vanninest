<?php
function accountPanel(){
 global $uid,$user,$owner,$config;
 ?><section class="box stack"><h3>Notifications</h3>
 <?php $dueCount=0;if($owner)foreach(q("SELECT title FROM rooms WHERE owner_id=? AND status='Approved' AND vacancies>0 AND confirmed<=DATE_SUB(NOW(),INTERVAL 12 DAY)",[$uid]) as $due):$dueCount++;?><p>Reconfirm availability · <?=h($due['title'])?></p><?php endforeach?>
 <?php $notes=q('SELECT * FROM alerts WHERE recipient=? ORDER BY id DESC LIMIT 30',[$uid])->fetchAll();if(!$notes&&!$dueCount):?><small>No messages yet</small><?php endif;foreach($notes as $note):?><div><small><?=$note['seen']?'':'● '?><?=h($note['posted'])?></small><p><?=h($note['message'])?></p></div><?php endforeach?>
 <?php if($notes):?><form method="post"><?php actionFields('readAlerts')?><button class="outline">Mark all read</button></form><?php endif?></section>
 <?php if($user['role']==='Student'):?>
 <section class="box stack"><h3>University email</h3>
 <?php if($user['verified_on']):?><b>University email verified</b><?php else:?>
 <p>Use a vau.ac.lk address or a university subdomain. Verification is optional for browsing.</p>
 <?php if(!$config['mail_from']):?><small>Mail is disabled on this installation.</small><?php endif?>
 <form method="post"><?php actionFields('verifyMail')?><button class="outline">Send verification code</button></form>
 <form class="stack" method="post"><?php actionFields('confirmMail')?><label>Email code<input name="code" required minlength="12" maxlength="12"></label><button class="primary">Verify email</button></form>
 <?php endif?></section><?php endif?>
 <form class="stack" method="post"><?php actionFields('pilot')?><h3>Usability feedback</h3>
 <p>Share your experience with the administrator. Your latest response replaces your previous one. Leave out personal details.</p>
 <label>Task<select name="task"><?php options(['Search and filter','Compare rooms','Map navigation','Publish a listing','Update availability','Other'],'')?></select></label>
 <label>Ease of use<select name="score"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>"><?=$i?><?=$i===1?' · Very difficult':($i===5?' · Very easy':'')?></option><?php endfor?></select></label>
 <label>What worked or caused difficulty?<textarea name="feedback" required minlength="2" maxlength="260"></textarea></label><button class="primary">Send feedback</button></form>
 <?php
}
function analytics(){
 ?><section class="box stack"><h2>Dashboard</h2><div class="metrics">
 <?php foreach(['Students'=>"users WHERE role='Student'",'Owners'=>"users WHERE role='Owner'",'Verified emails'=>'users WHERE verified_on IS NOT NULL','Listings'=>'rooms WHERE sample IS NULL','Pending'=>"rooms WHERE sample IS NULL AND status='Pending'",'Available'=>"rooms WHERE sample IS NULL AND status='Approved' AND vacancies>0 AND confirmed>DATE_SUB(NOW(),INTERVAL 14 DAY)",'Open reports'=>'reports WHERE resolved IS NULL','Reviews'=>'ratings'] as $key=>$sql):?>
 <div><strong><?=one("SELECT COUNT(*) n FROM $sql")['n']?></strong><?=h($key)?></div><?php endforeach?></div>
 <details><summary>Owner identity checks</summary><p>Check identity in person before marking verified. Do not store ID documents here.</p>
 <?php foreach(q("SELECT * FROM users WHERE role='Owner'") as $person):?><form class="tools" method="post"><?php actionFields('identity',$person['id'])?><span><?=h($person['name'].' · '.$person['email'])?></span><label><input type="checkbox" name="checked" <?=$person['owner_checked']?'checked':''?>> Identity checked</label><button class="outline">Save</button></form><?php endforeach?></details>
 <details><summary>Usability feedback · <?=one('SELECT COUNT(*) n FROM pilot')['n']?></summary>
 <?php foreach(q('SELECT pilot.*,users.role FROM pilot JOIN users ON users.id=pilot.author ORDER BY posted DESC') as $f):?><p><?=h($f['role'].' · '.$f['task'].' · '.$f['score'].'/5 · '.$f['feedback'])?></p><?php endforeach?></details></section><?php
}
function editPanel($r){
 ?><label>Suitable for<select name="suitable"><?php options(GROUPS,$r['suitable']??'Any')?></select></label>
 <h3>Costs in rupees</h3><p>Enter zero for included utilities or charges that do not apply. Estimate monthly utilities if metered.</p>
 <div class="pair"><?php foreach(['deposit'=>'Deposit','advance'=>'Advance rent','water'=>'Water per month','power'=>'Electricity per month'] as $name=>$caption):?>
 <label><?=h($caption)?><input name="<?=$name?>" required type="number" min="0" max="<?=in_array($name,['water','power'])?1000000:10000000?>" value="<?=h($r[$name]??'')?>"></label><?php endforeach?></div>
 <h3>Property location</h3><p>Click the map or enter coordinates. The pin will be public. Use a location you have permission to share.</p>
 <?php drawMap($r?[$r]:[],true)?>
 <div class="pair"><?php foreach(['lat'=>'Latitude','lng'=>'Longitude'] as $name=>$label):?><label><?=$label?><input required type="number" step="any" name="<?=$name?>" value="<?=h($r[$name]??'')?>"></label><?php endforeach?></div>
 <output id="km"></output><?php
}
function detailPanel($r){
 global $user,$admin,$uid;
 $id=$r['id'];$who=one('SELECT owner_checked FROM users WHERE id=?',[$r['owner_id']]);
 ?><h3>Costs and suitability</h3><dl class="prices"><?php foreach(['Suitable for'=>$r['suitable']]+costs($r) as $key=>$value):?><dt><?=h($key)?></dt><dd><?=h($value)?></dd><?php endforeach?></dl>
 <small>Confirm actual bills and payment terms with the owner.</small>
 <?php if(!$r['sample']):?><p><?=$who['owner_checked']?'Owner identity checked · '.h($who['owner_checked']):'Owner identity not verified'?></p>
 <?php if($r['reviewed']):?><small>Last administrator review · <?=h($r['reviewed'])?></small><?php endif;endif?>
 <?php if(isset($r['lat']))drawMap([$r]);else echo '<p>Owner estimate only. No map pin provided yet.</p>';?>
 <?php if($r['sample'])return;?>
 <h3>Student reviews · <?=statsFor($id)?></h3>
 <?php $mine=[];foreach(q('SELECT ratings.*,users.verified_on FROM ratings JOIN users ON users.id=ratings.author WHERE room_id=? ORDER BY posted DESC',[$id]) as $review):
 if($review['author']==$uid)$mine=$review;?>
 <div><b>★ <?=$review['stars']?> / 5</b> · <?=$review['verified_on']?'University email verified':'Student account'?> · <?=h(substr($review['posted'],0,10))?><p><?=h($review['comment'])?></p>
 <?php if($admin):?><form method="post"><?php actionFields('moderate',$id)?><input type="hidden" name="author" value="<?=$review['author']?>"><button class="outline">Remove review</button></form><?php endif?></div>
 <?php endforeach;if(($user['role']??'')==='Student'&&$r['status']==='Approved'):?>
 <form method="post" class="stack"><?php actionFields('rate',$id)?><label>Your rating<select name="stars"><?php for($i=5;$i>=1;$i--):?><option value="<?=$i?>" <?=($mine['stars']??0)==$i?'selected':''?>><?=$i?> / 5</option><?php endfor?></select></label>
 <label>Your review<textarea name="comment" minlength="2" maxlength="200" required><?=h($mine['comment']??'')?></textarea></label><button class="primary">Publish review</button></form><?php endif;
}
function comparison($rooms){
 $ids=array_slice(array_unique(array_filter((array)($_GET['pick']??[]),'is_string')),0,3);
 $chosen=array_filter($rooms,fn($r)=>in_array((string)$r['id'],$ids,true));
 if(count($chosen)<2){echo '<p class="notice">Choose two or three available rooms to compare.</p>';return;}
 ?><section class="box stack"><h2>Compare rooms</h2><div class="scroll"><table><thead><tr><th>Room</th>
 <?php $cols=[];foreach($chosen as $r):?><th><a href="?p=room&amp;id=<?=$r['id']?>"><?=h($r['title'])?></a></th>
 <?php $cols[]=['Location'=>$r['area'],'Room type'=>$r['room_type'],'Suitable for'=>$r['suitable'],'Campus distance'=>$r['distance'].' km'.($r['lat']===null?' (owner estimate)':''),'Vacancies'=>$r['vacancies']]+costs($r)+['Facilities'=>implode(', ',validFeatures(explode(',',$r['facilities']))),'Rating'=>statsFor($r['id'])];endforeach?></tr></thead>
 <tbody><?php foreach(array_keys($cols[0]) as $label):?><tr><th><?=h($label)?></th><?php foreach($cols as $col):?><td><?=h($col[$label])?></td><?php endforeach?></tr><?php endforeach?></tbody></table></div></section><?php
}

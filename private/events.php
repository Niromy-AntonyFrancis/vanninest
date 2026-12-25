<?php
if($action==='verifyMail'){
 check($user['role']==='Student'&&!$user['verified_on'],'University student account required.');
 $domain=strtolower(substr(strrchr($user['email'],'@'),1));
 check($domain==='vau.ac.lk'||str_ends_with($domain,'.vau.ac.lk'),'Register with your University of Vavuniya email address.');
 check($config['mail_from']&&function_exists('mail'),'Email delivery is disabled. Ask the administrator to configure PHP mail.');
 $code=bin2hex(random_bytes(6));
 check(q('UPDATE users SET mail_code=?,sent_at=NOW() WHERE id=? AND (sent_at IS NULL OR sent_at<DATE_SUB(NOW(),INTERVAL 1 MINUTE))',[hash('sha256',$code),$uid])->rowCount(),'Wait one minute before requesting another code.');
 check(@mail($user['email'],'VanniNest verification',"Your code is $code. It expires in 15 minutes.","From: ".$config['mail_from']),'Email delivery failed. Check the server mail settings.');
 go('?p=account','Check your university inbox.');
}
if($action==='confirmMail'){
 check(q('UPDATE users SET verified_on=NOW(),mail_code=NULL WHERE id=? AND mail_code=? AND sent_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$uid,hash('sha256',field('code',12,12))])->rowCount(),'Invalid or expired verification code.');
 go('?p=account','University email verified.');
}
if($action==='readAlerts'){q('UPDATE alerts SET seen=1 WHERE recipient=?',[$uid]);go('?p=account','Notifications read.');}
if($action==='identity'){
 check($admin,'Administrator access required.');
 $who=numberField('id',1,PHP_INT_MAX);
 $verified=isset($_POST['checked']);
 q("UPDATE users SET owner_checked=".($verified?'NOW()':'NULL')." WHERE id=? AND role='Owner'",[$who]);
 notifyUser($who,$verified?'Owner identity check complete.':'Owner identity needs a new check.');
 go('?p=review','Owner status updated.');
}
if($action==='rate'){
 $room=numberField('id',1,PHP_INT_MAX);
 check($user['role']==='Student'&&one("SELECT id FROM rooms WHERE id=? AND status='Approved' AND sample IS NULL",[$room]),'Reviews require a student account and a real approved listing.');
 q('INSERT INTO ratings(room_id,author,stars,comment) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE stars=VALUES(stars),comment=VALUES(comment),posted=NOW()',[$room,$uid,numberField('stars',1,5),field('comment',2,600)]);
 go('?p=room&id='.$room,'Review published.');
}
if($action==='moderate'){
 check($admin,'Administrator access required.');
 $room=numberField('id',1,PHP_INT_MAX);
 q('DELETE FROM ratings WHERE room_id=? AND author=?',[$room,numberField('author',1,PHP_INT_MAX)]);
 go('?p=room&id='.$room,'Review removed.');
}
if($action==='pilot'){
 q('INSERT INTO pilot(author,task,score,feedback) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE task=VALUES(task),score=VALUES(score),feedback=VALUES(feedback),posted=NOW()',[$uid,field('task',2,80),numberField('score',1,5),field('feedback',2,800)]);
 go('?p=account','Thank you for your feedback.');
}

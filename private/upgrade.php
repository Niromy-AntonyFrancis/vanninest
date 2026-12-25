<?php
const CAMPUS=[8.7586875,80.410703];
const GROUPS=['Any','Female','Male'];
function inDistrict($lat,$lng){
 static $ring;
 $ring??=json_decode(file_get_contents(__DIR__.'/../assets/district.json'),true)['geometry']['coordinates'][0];
 $inside=false;
 for($i=0,$j=count($ring)-1;$i<count($ring);$j=$i++){
  [$x,$y]=$ring[$i];[$u,$v]=$ring[$j];
  if(($y>$lat)!=($v>$lat) && $lng<($u-$x)*($lat-$y)/($v-$y)+$x)$inside=!$inside;
 }
 return $inside;
}
function campusDistance($lat,$lng){
 [$a,$b]=CAMPUS;
 $h=sin(deg2rad($lat-$a)/2)**2+cos(deg2rad($lat))*cos(deg2rad($a))*sin(deg2rad($lng-$b)/2)**2;
 return round(12742*asin(sqrt(min(1,$h))),2);
}
function upgradeBoard(){
 global $db;
 if(one("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='vb_release2'"))return;
 if(!one("SELECT GET_LOCK(CONCAT('vb2',DATABASE()),10) AS ok")['ok'])throw new RuntimeException('Upgrade busy');
 try{
 foreach(['rooms'=>['lat'=>'DECIMAL(10,7)','lng'=>'DECIMAL(10,7)','suitable'=>"VARCHAR(10) DEFAULT 'Any'",'deposit'=>'INT UNSIGNED','advance'=>'INT UNSIGNED','water'=>'INT UNSIGNED','power'=>'INT UNSIGNED'],
 'users'=>['verified_on'=>'DATETIME','owner_checked'=>'DATETIME','mail_code'=>'CHAR(64)','sent_at'=>'DATETIME']] as $table=>$columns){
  $known=array_column(q("SHOW COLUMNS FROM $table")->fetchAll(),'Field');
  foreach($columns as $column=>$type)if(!in_array($column,$known,true))$db->exec("ALTER TABLE $table ADD $column $type");
 }
 foreach([
 "alerts(id INT AUTO_INCREMENT PRIMARY KEY, recipient INT UNSIGNED, message VARCHAR(500), posted DATETIME DEFAULT CURRENT_TIMESTAMP, seen BOOLEAN DEFAULT 0, INDEX(recipient))",
 "ratings(room_id INT UNSIGNED, author INT UNSIGNED, stars TINYINT, comment VARCHAR(600), posted DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(room_id,author))",
 "pilot(author INT UNSIGNED PRIMARY KEY, task VARCHAR(80), score TINYINT, feedback VARCHAR(800), posted DATETIME DEFAULT CURRENT_TIMESTAMP)"
 ] as $ddl)$db->exec("CREATE TABLE IF NOT EXISTS $ddl ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 foreach([[8.7657,80.412],[8.751,80.418],[8.758,80.425],[8.762,80.415],[8.75,80.431],[8.754,80.498]] as $i=>[$lat,$lng]){
  $water=in_array($i,[1,5])?0:450;
  q("UPDATE rooms SET lat=?,lng=?,distance=?,suitable=?,deposit=rent,advance=rent,water=?,power=900,facilities=REPLACE(facilities,'Laundry','No water bill') WHERE sample=? AND lat IS NULL",[$lat,$lng,campusDistance($lat,$lng),GROUPS[$i%3],$water,"room$i.webp"]);
 }
 $db->exec("CREATE TABLE IF NOT EXISTS vb_release2(version INT)");
 }finally{q("SELECT RELEASE_LOCK(CONCAT('vb2',DATABASE()))");}
}
function notifyUser($who,$msg){if($who)q('INSERT INTO alerts(recipient,message) VALUES(?,?)',[$who,$msg]);}
function alertSaved($id,$msg){
 q('INSERT INTO alerts(recipient,message) SELECT user_id,? FROM saved WHERE room_id=?',[$msg,$id]);
}
function ownerExtras(&$features){
 $lat=filter_var($_POST['lat']??'',FILTER_VALIDATE_FLOAT);
 $lng=filter_var($_POST['lng']??'',FILTER_VALIDATE_FLOAT);
 check($lat!==false&&$lng!==false&&inDistrict($lat,$lng),'Place the pin inside Vavuniya District.');
 $group=field('suitable');check(in_array($group,GROUPS,true),'Select a valid suitability option.');
 $water=numberField('water',0,1000000);
 if(!$water)$features[]='No water bill';
 else check(!in_array('No water bill',$features,true),'Set water to zero for No water bill.');
 $features=validFeatures($features);
 return [$lat,$lng,$group,numberField('deposit',0,10000000),numberField('advance',0,10000000),$water,numberField('power',0,1000000)];
}
function money($n){return $n===null?'Ask owner':'Rs. '.number_format($n);}
function costs($r){
 return ['Rent per month'=>money($r['rent']),'Water per month'=>money($r['water']),'Electricity per month'=>money($r['power']),
 'Estimated monthly total'=>money(isset($r['water'],$r['power'])?$r['rent']+$r['water']+$r['power']:null),
 'Deposit'=>money($r['deposit']),'Advance rent'=>money($r['advance']),'Deposit + advance'=>money(isset($r['deposit'],$r['advance'])?$r['deposit']+$r['advance']:null)];
}
function drawMap($rows,$edit=false){
 $data=[];
 foreach($rows as $r)if(isset($r['lat']))$data[]=[(float)$r['lat'],(float)$r['lng'],$r['title'],$r['id'],$r['distance']];
 ?><div class="map" data-campus="<?=h(json_encode(CAMPUS))?>" data-points="<?=h(json_encode($data))?>" data-edit="<?=(int)$edit?>"></div>
 <small>Orange marker · University of Vavuniya. Distances are straight-line estimates. Street tiles require internet access.</small><?php
}
function statsFor($id){
 $s=one('SELECT COUNT(*) n,ROUND(AVG(stars),1) avg_stars FROM ratings WHERE room_id=?',[$id]);
 return $s['n']?"★ ".$s['avg_stars']." (".$s['n'].")":'No reviews yet';
}

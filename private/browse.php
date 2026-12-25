<?php
$explore=!in_array($p,['review','mine','saved'],true);
$param=static fn($key)=>is_string($_GET[$key]??'')?trim($_GET[$key]??''):'!';
$search=$param('q');
if(in_array(strtolower($search),['vavuniya','vavuniya district'],true))$search='';
foreach($areas as $area)if(strcasecmp($area,$search)===0)$search=$area;
$type=$param('type');
$group=$param('suitable');
$budget=(int)$param('budget');
$minimum=(int)$param('min');
$distance=(float)$param('distance');
$features=validFeatures($_GET['features']??[]);
$problem='';
if($search!==''&&!in_array($search,$areas,true))$problem='Search is limited to Vavuniya District. Choose an area from the list.';
elseif($type!==''&&!in_array($type,$types,true))$problem='Choose a listed room type.';
elseif(($param('budget')!==''&&(!ctype_digit($param('budget'))||$budget<1))||($param('min')!==''&&!ctype_digit($param('min'))))$problem='Enter a valid monthly rent.';
elseif($budget && $minimum>$budget)$problem='Minimum rent exceeds your monthly budget. Lower the minimum in Filters or raise your budget.';
elseif($param('distance')!==''&&(!is_numeric($param('distance'))||$distance<0||!is_finite($distance)))$problem='Enter a valid campus distance.';
elseif(count($features)!==count((array)($_GET['features']??[])))$problem='Choose available facilities from Filters.';
$budgets=[3000,5000,8000,15000,20000,25000,30000,50000,70000];
if($budget>0&&!in_array($budget,$budgets,true)){$budgets[]=$budget;sort($budgets);}
$sort=$param('sort')?:'Recommended';
$order=['Recommended'=>'sample IS NULL DESC,id ASC','Lowest rent'=>'rent ASC','Nearest campus'=>'distance ASC','Recently confirmed'=>'confirmed DESC'];
$conditions=['1=1'];$params=[];
if(!$config['samples'])$conditions[]='sample IS NULL';
if($explore||$p==='saved'){
 $conditions[]='area IN ('.implode(',',array_fill(0,count($areas),'?')).')';
 $params=$areas;
}
if($explore){
 if($problem)$conditions[]='1=0';
 $conditions[]="status='Approved' AND vacancies>0 AND (sample IS NOT NULL OR confirmed>DATE_SUB(NOW(),INTERVAL 14 DAY))";
 if($search!==''){$conditions[]="area=?";$params[]=$search;}
 if($group!==''){$conditions[]="suitable IN ('Any',?)";$params[]=$group;if(!in_array($group,GROUPS,true))$conditions[]='1=0';}
 if($type){$conditions[]='room_type=?';$params[]=$type;}
 if($budget){$conditions[]='rent<=?';$params[]=$budget;}
 if($minimum){$conditions[]='rent>=?';$params[]=$minimum;}
 if($distance){$conditions[]='distance<=?';$params[]=$distance;}
 if(isset($_GET['live']))$conditions[]='sample IS NULL';
 foreach($features as $f){$conditions[]='FIND_IN_SET(?,facilities)>0';$params[]=$f;}
}elseif($p==='mine'){$conditions[]='owner_id=?';$params[]=$uid;}
elseif($p==='saved'){$conditions[]="status='Approved' AND id IN (SELECT room_id FROM saved WHERE user_id=?)";$params[]=$uid;}
elseif($p==='review')$conditions[]='sample IS NULL';
$rooms=q('SELECT * FROM rooms WHERE '.implode(' AND ',$conditions).' ORDER BY '.($order[$sort]??$order['Recommended']),$params)->fetchAll();
if($explore):?>
<section class="hero"><div class="art"></div><div class="wrap intro"><div class="campus"><?=icon('graduation-cap',20)?>University of Vavuniya</div>
<h1>Find your <em>Perfect stay</em></h1><p>Explore reviewed rooms in Vavuniya District.</p>
<form class="search" method="get" id="search">
<label class="field"><?=icon('map-pin',21)?><span>Location<span class="select"><select name="q"><option value="">All Vavuniya District</option><?php options(array_diff($areas,['Vavuniya']),$search)?></select><?=icon('chevron-down',16)?></span></span></label>
<label class="field"><?=icon('bed-double',21)?><span>Room type<span class="select"><select name="type"><option value="">Any room type</option><?php options($types,$type)?></select><?=icon('chevron-down',16)?></span></span></label>
<label class="field"><?=icon('wallet',21)?><span>Monthly budget<span class="select"><select name="budget"><option value="">Any budget</option><?php foreach($budgets as $n):?><option value="<?=$n?>" <?=$budget===$n?'selected':''?>>Up to Rs. <?=number_format($n)?></option><?php endforeach?></select><?=icon('chevron-down',16)?></span></span></label>
<button class="outline" type="button" id="filters"><?=icon('sliders-horizontal')?>Filters</button><button class="primary"><?=icon('search')?>Search</button>
<dialog id="more"><div class="panel stack"><div class="between"><h2>More filters</h2><button type="button" class="circle" id="close" aria-label="Close"><?=icon('x')?></button></div>
<label>Minimum monthly rent (Rs.)<input type="number" name="min" min="0" value="<?=$minimum?:''?>"></label>
<label>Maximum campus distance (km)<input name="distance" type="number" step=".01" min="0" value="<?=$distance?:''?>"></label>
<label>Suitable for<select name="suitable"><option value="">No preference</option><?php options(['Female','Male'],$group)?></select></label><b>Facilities</b><?php features($features)?>
<label class="inline"><input type="checkbox" name="live" <?=isset($_GET['live'])?'checked':''?>>Hide sample listings</label>
<div class="between"><a href="index.php">Reset filters</a><button class="primary">Show results</button></div></div></dialog></form></div></section>
<?php endif?>
<main class="wrap <?=$explore?'exploring':''?>">
<?php if($explore&&$problem):?><p class="notice" role="alert"><?=h($problem)?></p><?php endif?>
<?php if($p==='review')analytics();if($explore&&isset($_GET['pick']))comparison($rooms);?>
<div class="between heading"><h2><?=($explore?'Available rooms':($p==='review'?'Listing reviews':($p==='mine'?'My listings':'Saved rooms')))?> <small><?=count($rooms)?></small></h2>
<form method="get" class="sort"><?=icon('arrow-down-up',16)?>
<?php foreach($_GET as $k=>$v)if(in_array($k,['q','type','features','min','budget','distance','suitable','live','p'],true))foreach((array)$v as $value):if(!is_string($value))continue;?><input type="hidden" name="<?=h($k).(is_array($v)?'[]':'')?>" value="<?=h($value)?>"><?php endforeach?>
<span class="select"><select id="sort" aria-label="Sort rooms" name="sort"><?php options(array_keys($order),$sort)?></select><?=icon('chevron-down',16)?></span></form></div>
<?php if($explore&&($group||$search||$type||$budget||$minimum||$distance||$features||isset($_GET['live']))):?>
<div class="tools filtertags"><?php foreach(array_filter([$group,$search,$type,$budget?'Up to Rs. '.number_format($budget):'', $minimum?'From Rs. '.number_format($minimum):'',$distance?"Within $distance km":'',isset($_GET['live'])?'Live listings only':'',...$features]) as $tag):?><span><?=h($tag)?></span><?php endforeach?><a href="index.php">Clear all</a></div>
<?php endif?>
<?php if($p==='review'):foreach(q('SELECT reports.*,rooms.title FROM reports JOIN rooms ON rooms.id=room_id WHERE resolved IS NULL ORDER BY created_at DESC') as $rep):?>
<div class="report"><div><a href="?p=room&amp;id=<?=$rep['room_id']?>"><?=h($rep['title'])?></a><p><?=h($rep['reason'])?></p></div><form method="post"><?php actionFields('resolve',$rep['id'])?><button class="outline">Resolve</button></form></div>
<?php endforeach;endif?>
<?php if($explore&&$rooms):?>
<div class="between mapbar"><button class="outline" id="toggleMap" aria-expanded="false">Show map</button><form method="get" id="compare"><button class="primary" disabled>Compare rooms</button> <output>0 / 3</output></form></div>
<section class="stack box" id="mapView" hidden><?php drawMap($rooms)?></section>
<?php endif?>
<div class="grid"><?php foreach($rooms as $item):?><article><?php picture($item)?><div class="info"><?php summary($item)?>
<?php if($explore):?><div class="between compareRow"><label class="inline"><input form="compare" type="checkbox" name="pick[]" value="<?=$item['id']?>">Compare</label><small><?=statsFor($item['id'])?></small></div><?php endif?>
<?php if($p==='mine'):?>
<?php if($item['note']):?><p class="notice"><?=h($item['note'])?></p><?php endif?>
<?php if($item['status']==='Approved'&&$item['vacancies']&&time()-strtotime($item['confirmed'])>=12*86400):?><p class="notice">Please reconfirm availability. Listings expire after 14 days.</p><?php endif?>
<form class="stack actions" method="post"><?php actionFields('confirm',$item['id'])?><label>Rooms available (0 if full)<input type="number" name="vacancies" value="<?=$item['vacancies']?>" min="0" max="100" required></label><div class="tools"><a class="outline" href="?p=edit&amp;id=<?=$item['id']?>">Edit</a><button class="primary">Confirm availability</button></div></form>
<?php elseif($p==='review'):?><a class="primary actions" href="?p=room&amp;id=<?=$item['id']?>">Review listing</a><?php endif?></div></article><?php endforeach?></div>
<?php if(!$rooms):?><div class="empty"><?=icon('house',36)?><h3><?=$explore?'No rooms match your search':($p==='saved'?'No saved rooms available':($p==='mine'?'List your first room':'No owner submissions yet'))?></h3><a class="outline" href="<?=$p==='mine'?'?p=edit':'index.php'?>"><?=$p==='mine'?'List a room':'Explore all rooms'?></a></div><?php endif?></main>

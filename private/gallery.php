<?php
// The original photos table holds the cover, so previous installations keep their images.
function ensureGallery(){
 if(!one("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='room_gallery'")){
  global $db;
  $db->exec(file_get_contents(__DIR__.'/gallery.sql'));
 }
}
function gallerySlots($id){
 if(!$id)return [];
 ensureGallery();
 return array_column(q('SELECT 1 AS slot FROM photos WHERE room_id=? UNION ALL SELECT slot FROM room_gallery WHERE room_id=? ORDER BY slot',[$id,$id])->fetchAll(),'slot');
}
function uploadBatch(){
 $files=$_FILES['photos']??[];
 $result=[];
 check(!$files||is_array($files['error']??null),'Please select 3–6 photos.');
 foreach($files['error']??[] as $i=>$error){
  if($error===UPLOAD_ERR_NO_FILE)continue;
  check(count($result)<6,'Use 3–6 photos per listing.');
  $path=$files['tmp_name'][$i];
  check($error===UPLOAD_ERR_OK&&is_uploaded_file($path)&&filesize($path)<=2097152,'Each photo must be 2 MB or smaller.');
  $info=@getimagesize($path);
  check($info&&in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)&&$info[0]*$info[1]<=30000000,'Choose a valid JPG, PNG or WebP photo under 30 megapixels.');
  $result[]=['mime'=>$info['mime'],'image'=>file_get_contents($path)];
 }
 $totalBytes = array_sum(array_map(
    fn($item) => strlen($item['image']),
    $result
));

check($totalBytes <= 4000000,
    'Total new photos must be 4 MB or smaller.');
 return $result;
}
function saveGallery($id,$batch){
 // The caller holds the room lock and commits the room and its photos together.
 $remove=(array)($_POST['remove']??[]);
 $kept=[];
 foreach(gallerySlots($id) as $slot){
  if(in_array((string)$slot,$remove,true))continue;
  $kept[]=$slot===1||$slot==='1'
    ?one('SELECT mime,image FROM photos WHERE room_id=?',[$id])
    :one('SELECT mime,image FROM room_gallery WHERE room_id=? AND slot=?',[$id,$slot]);
 }
 $images=array_merge($kept,$batch);
 check(count($images)>=3&&count($images)<=6,'Use 3–6 photos per listing. Count both retained and new photos.');
 $hashes=array_map(fn($item)=>hash('sha256',$item['image']),$images);
 check(count(array_unique($hashes))===count($images),'Choose different photos. Duplicate files are not allowed.');
 q('DELETE FROM room_gallery WHERE room_id=?',[$id]);
 foreach($images as $i=>$item){
  if(!$i)q('REPLACE INTO photos(room_id,mime,image) VALUES(?,?,?)',[$id,$item['mime'],$item['image']]);
  else q('INSERT INTO room_gallery(room_id,slot,mime,image) VALUES(?,?,?,?)',[$id,$i+1,$item['mime'],$item['image']]);
 }
}
function photoEditor($id){
 $slots=gallerySlots($id);?>
 <fieldset class="photo-editor"><legend>Property photos (3–6 required)</legend>
 <p>Choose 3–6 different JPG, PNG or WebP photos, up to 2 MB each and 4 MB total per upload. The first photo is the cover.</p>
 <div class="thumbs"><?php foreach($slots as $slot):?>
 <label class="existing"><img src="?photo=<?=(int)$id?>&amp;slot=<?=$slot?>" alt="Saved photo <?=$slot?>"><span><input type="checkbox" name="remove[]" value="<?=$slot?>"> Remove</span></label>
 <?php endforeach?></div>
 <label>Add photos<input name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple <?=!$slots?'required':''?>></label>
 <div id="previews" class="thumbs"></div><output id="photo-count" aria-live="polite"><?=count($slots)?> of 6 photos</output>
 </fieldset>
<?php }
function gallery($item){
 if($item['sample'])return;
 $slots=gallerySlots($item['id']);
 if(count($slots)<2)return;?>
 <div class="thumbnails" aria-label="Listing photos"><?php foreach($slots as $slot):?>
 <a href="?photo=<?=$item['id']?>&amp;slot=<?=$slot?>" aria-label="View photo <?=$slot?>" aria-current="<?=$slot==1?'true':'false'?>"><img src="?photo=<?=$item['id']?>&amp;slot=<?=$slot?>" alt="Photo <?=$slot?>"></a>
 <?php endforeach?></div>
 <small id="position" aria-live="polite">Photo 1 of <?=count($slots)?> · Select the large image to open it.</small>
<?php }

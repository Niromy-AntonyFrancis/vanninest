'use strict';
const byId = id => document.getElementById(id);
byId('menu')?.addEventListener('click', e => {
  const open = byId('nav').classList.toggle('show');
  e.currentTarget.setAttribute('aria-expanded', String(open));
});
byId('filters')?.addEventListener('click', () => byId('more').showModal());
byId('close')?.addEventListener('click', () => byId('more').close());
byId('sort')?.addEventListener('change', e => e.target.form.requestSubmit());
document.querySelectorAll('input[type="file"]').forEach(input => {
  input.addEventListener('change', () => {
    input.setCustomValidity(input.files[0]?.size > 2097152 ? 'Choose a photo no larger than 2 MB.' : '');
    input.reportValidity();
  });
});
document.querySelectorAll('input[name="repeat"]').forEach(input => {
  const validate = () => input.setCustomValidity(input.value === input.form.elements.password.value ? '' : 'Passwords must match.');
  input.addEventListener('input', validate);
  input.form.elements.password.addEventListener('input', validate);
});

const editor = document.querySelector('.photo-editor');
if (editor) {
  const picker = editor.querySelector('input[type=file]');
  const removals = [...editor.querySelectorAll('.existing input')];
  const previews = byId('previews');
  let selected = [];
  function renderPhotos() {
    const transfer = new DataTransfer();
    for (const f of selected) transfer.items.add(f);
    picker.files = transfer.files;
    const retained = removals.filter(box => !box.checked).length;
    const count = retained + selected.length;
    picker.required = retained < 3;
    let message = count < 3 || count > 6 ? 'Keep 3–6 photos in total.' : '';
    if (selected.some(f => f.size > 2097152)) message = 'Each photo must be 2 MB or smaller.';
    if (selected.reduce((sum, f) => sum + f.size, 0) > 4000000) message = 'Total new photos must be 4 MB or smaller.';
    if (selected.some(f => !['image/jpeg','image/png','image/webp'].includes(f.type))) message = 'Choose JPG, PNG or WebP files.';
    picker.setCustomValidity(message);
    byId('photo-count').textContent = count + ' of 6 photos. ' + message;
    byId('photo-count').classList.toggle('invalid', Boolean(message));
    for (const old of previews.querySelectorAll('img')) URL.revokeObjectURL(old.src);
    previews.replaceChildren();
    selected.forEach((file, index) => {
      const card = document.createElement('div');
      const img = document.createElement('img');
      img.src = URL.createObjectURL(file);
      img.alt = file.name;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.textContent = 'Remove';
      btn.setAttribute('aria-label', 'Remove ' + file.name);
      btn.addEventListener('click', () => { selected.splice(index, 1); renderPhotos(); });
      card.append(img, btn);
      previews.append(card);
    });
  }
  picker.addEventListener('change', () => {
    if (picker.files.length) selected.push(...picker.files);
    renderPhotos();
  });
  removals.forEach(box => box.addEventListener('change', renderPhotos));
  renderPhotos();
}
const thumbs = [...document.querySelectorAll('.thumbnails a')];
thumbs.forEach((link, i) => link.addEventListener('click', event => {
  event.preventDefault();
  const main = document.querySelector('.detail .image');
  main.href = link.href;
  main.querySelector('img').src = link.href;
  thumbs.forEach(a => a.setAttribute('aria-current', String(a === link)));
  byId('position').textContent = 'Photo ' + (i+1) + ' of ' + thumbs.length + ' · Select the large image to open it.';
}));

const compare = byId('compare');
if(compare){
 for(const [key,value] of new URLSearchParams(location.search)){
  if(!['q','type','budget','min','distance','features[]','live','suitable','sort'].includes(key))continue;
  const hidden=document.createElement('input');
  hidden.type='hidden';hidden.name=key;hidden.value=value;compare.append(hidden);
 }
 const boxes=[...document.querySelectorAll('[name="pick[]"]')];
 const refresh=()=>{
  const n=boxes.filter(b=>b.checked).length;
  boxes.forEach(b=>b.disabled=!b.checked&&n===3);
  compare.querySelector('button').disabled=n<2;
  compare.querySelector('output').value=n+' / 3';
 };
 boxes.forEach(b=>b.addEventListener('change',refresh));
 window.addEventListener('pageshow',refresh);
 refresh();
}
const water=document.querySelector('input[name=water]');
if(water){
 const free=document.querySelector('input[value="No water bill"]');
 free.onchange=()=>{water.value=free.checked?'0':''};
 water.oninput=()=>{free.checked=water.valueAsNumber===0};
}
function showBoardMap(el){
 if(el.dataset.ready)return;
 const campus=JSON.parse(el.dataset.campus),rooms=JSON.parse(el.dataset.points);
 const map=L.map(el,{scrollWheelZoom:false}).setView(campus,14);
 el.dataset.ready='1';
 L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
  maxZoom:19,attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors · geoBoundaries'
 }).addTo(map);
 let boundary=null;
 fetch('assets/district.json').then(r=>r.json()).then(data=>{
  boundary=data.geometry.coordinates[0];
  if(el.dataset.edit==='1')document.querySelector('[name=lat]').dispatchEvent(new Event('change'));
  const layer=L.geoJSON(data,{color:'#0f5c45',weight:3,fillOpacity:0.04,interactive:false}).addTo(map);
  const toggle=L.control({position:'topright'});
  toggle.onAdd=()=>{
   const b=L.DomUtil.create('button','outline');
   b.type='button';b.textContent='District';
   L.DomEvent.disableClickPropagation(b);
   b.onclick=()=>map.fitBounds(layer.getBounds());
   return b;
  };
  toggle.addTo(map);
 });
 L.circleMarker(campus,{radius:10,color:'#532e0a',fillColor:'#f28c28',fillOpacity:1}).addTo(map).bindTooltip('University of Vavuniya',{permanent:true,direction:'bottom'});
 if(el.dataset.edit==='1'){
  const lat=document.querySelector('[name=lat]'),lng=document.querySelector('[name=lng]');
  let pin;
  function update(recenter){
   const point=[lat.valueAsNumber,lng.valueAsNumber];
   if(point.some(n=>!Number.isFinite(n))||Math.abs(point[0])>90||Math.abs(point[1])>180)return;
   if(pin)pin.remove();
   let inside=false;
   if(boundary){
    for(let i=0,j=boundary.length-1;i<boundary.length;j=i++){
     const [x,y]=boundary[i],[u,v]=boundary[j];
     if((y>point[0])!==(v>point[0]) && point[1]<(u-x)*(point[0]-y)/(v-y)+x)inside=!inside;
    }
   }
   lat.setCustomValidity(boundary&&!inside?'Place the pin inside Vavuniya District.':'');
   pin=L.marker(point).addTo(map);
   byId('km').value=(map.distance(campus,point)/1000).toFixed(2)+' km';
   if(boundary&&!inside)byId('km').value='Outside Vavuniya District. Please move the pin.';
   if(recenter)map.panTo(point);
  }
  map.on('click',e=>{lat.value=e.latlng.lat.toFixed(7);lng.value=e.latlng.lng.toFixed(7);update(false)});
  lat.onchange=lng.onchange=()=>update(true);
  update(true);
 }else{
  const bounds=L.latLngBounds([campus]);
  for(const [lat,lng,title,id,km] of rooms){
   bounds.extend([lat,lng]);
   const link=document.createElement('a');
   link.href='?p=room&id='+id;link.textContent=title+' · '+km+' km';
   L.marker([lat,lng],{title}).addTo(map).bindPopup(link);
  }
  map.fitBounds(bounds,{padding:[45,50],maxZoom:15});
 }
}
document.querySelectorAll('.map').forEach(el=>{
 const button=byId('toggleMap');
 if(!button)showBoardMap(el);
 else button.onclick=()=>{
  const section=byId('mapView');
  section.hidden=!section.hidden;
  button.setAttribute('aria-expanded',String(!section.hidden));
  if(!section.hidden)showBoardMap(el);
 };
});

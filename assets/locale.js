// Keep the submitted option values in English while translating interface text.
(()=>{
const menu=document.querySelector('#language');
if(!menu)return;
const words=`Vavuniya District|வவுனியா மாவட்டம்|වවුනියාව දිස්ත්‍රික්කය
University of Vavuniya|வவுனியா பல்கலைக்கழகம்|වවුනියාව විශ්වවිද්‍යාලය
Explore|தேடல்|සොයන්න
Saved|சேமித்தவை|සුරැකි
Notifications|அறிவிப்புகள்|දැනුම්දීම්
Sign in|உள்நுழை|පිවිසෙන්න
Register|பதிவு செய்|ලියාපදිංචිය
Find your|உங்கள்|ඔබේ
boarding|தங்குமிடத்தைத் தேடுங்கள்|නවාතැන සොයන්න
Explore reviewed rooms in Vavuniya District.|வவுனியா மாவட்டத்தில் பரிசீலிக்கப்பட்ட அறைகளைத் தேடுங்கள்.|වවුනියාව දිස්ත්‍රික්කයේ පරීක්ෂා කළ කාමර සොයන්න.
Location|இடம்|ස්ථානය
All Vavuniya District|வவுனியா மாவட்டம் முழுவதும்|මුළු වවුනියාව දිස්ත්‍රික්කය
Room type|அறை வகை|කාමර වර්ගය
Any room type|அனைத்து வகைகளும்|ඕනෑම වර්ගයක්
Single room|தனி அறை|තනි කාමරය
Shared room|பகிர்வு அறை|හවුල් කාමරය
Annex|தனி வீட்டுப் பகுதி|ඇනෙක්සිය
Monthly budget|மாத வரம்பு|මාසික සීමාව
Any budget|வரம்பில்லை|සීමාවක් නැත
Filters|வடிகட்டிகள்|පෙරහන්
Search|தேடு|සොයන්න
More filters|மேலும் வடிகட்டிகள்|තවත් පෙරහන්
Minimum monthly rent (Rs.)|குறைந்தபட்ச மாத வாடகை (ரூ.)|අවම මාසික කුලිය (රු.)
Maximum campus distance (km)|பல்கலைக்கழகத்திலிருந்து அதிகபட்ச தூரம் (கி.மீ.)|විශ්වවිද්‍යාලයට උපරිම දුර (කි.මී.)
Suitable for|பொருத்தமானவர்கள்|සුදුසු වන්නේ
Any|அனைவரும்|සියලු දෙනා
No preference|விருப்பம் இல்லை|විශේෂ කැමැත්තක් නැත
Female|பெண்கள்|කාන්තාවන්
Male|ஆண்கள்|පිරිමින්
Facilities|வசதிகள்|පහසුකම්
Kitchen|சமையலறை|මුළුතැන්ගෙය
Parking|வாகன நிறுத்தம்|වාහන නැවැත්වීම
Attached bathroom|இணைந்த குளியலறை|යාබද නාන කාමරය
Study desk|படிப்பு மேசை|පාඩම් මේසය
No water bill|நீர்க் கட்டணம் இல்லை|ජල ගාස්තු නැත
Fan|மின்விசிறி|විදුලි පංකාව
Air conditioning|குளிரூட்டி|වායු සමීකරණය
Hide sample listings|மாதிரிகளை மறை|ආදර්ශ දැන්වීම් සඟවන්න
Reset filters|மீட்டமை|යළි සකසන්න
Show results|முடிவுகளைக் காட்டு|ප්‍රතිඵල පෙන්වන්න
Available rooms|கிடைக்கும் அறைகள்|ලබාගත හැකි කාමර
Recommended|பரிந்துரை|නිර්දේශිත
Lowest rent|குறைந்த வாடகை|අඩුම කුලිය
Nearest campus|வளாகத்திற்கு அருகில்|විශ්වවිද්‍යාලයට ආසන්නම
Recently confirmed|அண்மையில் உறுதி செய்தவை|මෑතකදී තහවුරු කළ
Clear all|அழி|ඉවත් කරන්න
Show map|வரைபடம்|සිතියම
Compare rooms|அறைகளை ஒப்பிடு|සසඳන්න
Compare|ஒப்பிடு|සසඳන්න
Room|அறை|කාමරය
Campus distance|வளாகத்திற்கான தூரம்|විශ්වවිද්‍යාලයට දුර
Vacancies|காலியிடங்கள்|පුරප්පාඩු
Rating|மதிப்பீடு|ඇගයීම
No reviews yet|மதிப்புரைகள் இல்லை|සමාලෝචන නැත
Sample listing|மாதிரி விளம்பரம்|ආදර්ශ දැන්වීම
Sample|மாதிரி|ආදර්ශය
Illustrative availability|மாதிரி விவரம்|ආදර්ශ තොරතුරු
Reviewed|பரிசீலிக்கப்பட்டது|පරීක්ෂා කළ
View map|வரைபடம்|සිතියම බලන්න
Sign in to contact|தொடர்புகொள்ள உள்நுழை|සම්බන්ධ වීමට පිවිසෙන්න
Costs and suitability|செலவுகள் மற்றும் பொருத்தம்|වියදම් සහ සුදුසුකම්
Rent per month|மாத வாடகை|මාසික කුලිය
Water per month|மாத நீர்க் கட்டணம்|මාසික ජල ගාස්තුව
Electricity per month|மாத மின்சாரக் கட்டணம்|මාසික විදුලි ගාස්තුව
Estimated monthly total|மதிப்பிட்ட மாத மொத்தம்|මාසික ඇස්තමේන්තුව
Deposit|வைப்புத்தொகை|තැන්පතුව
Advance rent|முன்கூட்டிய வாடகை|අත්තිකාරම් කුලිය
Deposit + advance|வைப்புத்தொகை + முற்பணம்|තැන්පතුව + අත්තිකාරම
Ask owner|உரிமையாளரிடம் கேளுங்கள்|හිමිකරුගෙන් අසන්න
Account|கணக்கு|ගිණුම
Saved rooms|சேமித்த அறைகள்|සුරැකි කාමර
My listings|என் விளம்பரங்கள்|මගේ දැන්වීම්
List a room|அறையைச் சேர்|කාමරයක් එක් කරන්න
Review|பரிசீலனை|සමාලෝචනය
Dashboard|கட்டுப்பாட்டுப் பலகை|පාලක පුවරුව
Create an account|கணக்கை உருவாக்கு|ගිණුමක් සාදන්න
Account type|கணக்கு வகை|ගිණුම් වර්ගය
Student|மாணவர்|ශිෂ්‍ය
Owner|உரிமையாளர்|හිමිකරු
Full name|முழுப்பெயர்|සම්පූර්ණ නම
Email|மின்னஞ்சல்|විද්‍යුත් තැපෑල
Password|கடவுச்சொல்|මුරපදය
Confirm password|கடவுச்சொல்லை உறுதிப்படுத்து|මුරපදය තහවුරු කරන්න
Welcome back|மீண்டும் வருக|නැවත සාදරයෙන් පිළිගනිමු
Forgot password?|கடவுச்சொல் மறந்துவிட்டதா?|මුරපදය අමතකද?
Sign out|வெளியேறு|ඉවත් වන්න
Preferred facilities|விருப்பமான வசதிகள்|කැමති පහසුකම්
Save facilities|வசதிகளைச் சேமி|පහසුකම් සුරකින්න
Search with saved facilities|சேமித்த வசதிகளுடன் தேடு|සුරැකි පහසුකම් අනුසාරයෙන් සොයන්න
Change password|கடவுச்சொல்லை மாற்று|මුරපදය වෙනස් කරන්න
University email|பல்கலைக்கழக மின்னஞ்சல்|විශ්වවිද්‍යාල විද්‍යුත් තැපෑල
Verify email|மின்னஞ்சலை உறுதிப்படுத்து|විද්‍යුත් තැපෑල තහවුරු කරන්න
Usability feedback|பயன்பாட்டுக் கருத்துகள்|භාවිතය පිළිබඳ අදහස්
Send feedback|கருத்தை அனுப்பு|අදහස් යවන්න
Area in Vavuniya District|வவுனியா மாவட்டப் பகுதி|වවුනියාව දිස්ත්‍රික්කයේ ප්‍රදේශය
Select area|பகுதியைத் தேர்ந்தெடு|ප්‍රදේශය තෝරන්න
Property name|தங்குமிடப் பெயர்|නවාතැනේ නම
Street address|முகவரி|ලිපිනය
Contact number (10 digits)|தொடர்பு எண் (10 இலக்கங்கள்)|දුරකථන අංකය (ඉලක්කම් 10)
Monthly rent (Rs.)|மாத வாடகை (ரூ.)|මාසික කුලිය (රු.)
Costs in rupees|ரூபாயில் செலவுகள்|වියදම් රුපියල්වලින්
Property location|தங்குமிடத்தின் இடம்|නවාතැනේ පිහිටීම
Latitude|அட்சரேகை|අක්ෂාංශය
Longitude|தீர்க்கரேகை|දේශාංශය
Description|விளக்கம்|විස්තරය
Submit for review|பரிசீலனைக்கு அனுப்பு|සමාලෝචනයට යවන්න
Edit|திருத்து|සංස්කරණය
Confirm availability|கிடைப்பதை உறுதிசெய்|ලබාගත හැකි බව තහවුරු කරන්න
Your rating|உங்கள் மதிப்பீடு|ඔබේ ඇගයීම
Your review|உங்கள் கருத்து|ඔබේ අදහස
Publish review|கருத்தைப் பதிவிடு|අදහස පළ කරන්න`;
const keys=new Map(words.split('\n').map(line=>{const [en,ta,si]=line.split('|');return [en,{en,ta,si}]}));
const nodes=[], walker=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);
for(const opt of document.querySelectorAll('option:not([value])'))opt.value=opt.textContent.trim();
while(walker.nextNode()){
 const node=walker.currentNode,original=node.data,key=original.trim();
 if(!node.parentElement.closest('.leaflet-container,textarea,.title,script')&&(keys.has(key)||key.startsWith('Up to Rs. ')))nodes.push({node,original,key});
}
function renderLocale(lang){
 document.documentElement.lang=lang;
 menu.value=lang;
 for(const {node,original,key} of nodes){
  const label=keys.get(key)?.[lang]??key.replace('Up to Rs. ',{en:'Up to Rs. ',ta:'அதிகபட்சம் ரூ. ',si:'උපරිම රු. '}[lang]);
  node.data=original.replace(key,label);
 }
}
const saved=localStorage.getItem('vanninest-language');
renderLocale(['ta','si'].includes(saved)?saved:'en');
menu.onchange=()=>{localStorage.setItem('vanninest-language',menu.value);renderLocale(menu.value)};
})();

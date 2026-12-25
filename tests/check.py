"""Run against a fresh disposable local test database only. Requires requests and bs4."""
import requests,sys,os
from bs4 import BeautifulSoup
base='http://127.0.0.1:8123/'
admin,student,owner=[requests.Session() for _ in range(3)]
def get(c,path=''):
 r=c.get(base+path,timeout=6)
 assert r.status_code==200,(r.status_code,r.text[:200])
 return BeautifulSoup(r.content,'html.parser')
def post(c,path,action,expect,files=None,**data):
 page=get(c,path)
 if 'features' in data: data['features[]']=data.pop('features')
 if 'remove' in data: data['remove[]']=data.pop('remove')
 data.update(action=action,csrf=page.select_one('[name=csrf]')['value'])
 r=c.post(base+path,data=data,files=files,timeout=6)
 soup=BeautifulSoup(r.content,'html.parser')
 assert r.status_code==200 and expect in soup.get_text(' ',strip=True),(action,r.url,r.status_code,soup.get_text(' ',strip=True)[:350])
 print('Passed',action,expect)
 return soup
assert get(admin).select_one('[name=samples]'),'Run only on an empty test installation.'
password='Desk-Window-94'
for c,role in [(admin,'Admin'),(student,'Student'),(owner,'Owner')]:
 mail=role.lower()+'@example.com'
 post(c,'setup.php' if c==admin else '?p=register','install' if c==admin else 'register','Sign in',name=role,role=role,password=password,repeat=password,email=mail,samples=1)
 post(c,'?p=login','login','Signed in as '+role,email=mail,password=password)
assert len(get(student,'?type=Annex&budget=20000').select('article'))==1
assert not get(student,'?live=on').select('article')
for query,count in [('q=Colombo',0),('q=Vavuniya',6),('q=Pambaimadu',2),('budget=8000',1),('type=Shared+room&budget=8500',2),('q=Pambaimadu&type=Single+room&budget=12000',1),('type=Annex&budget=15000',0),('features[]=No+water+bill',2),('min=15000&budget=12000',0)]:
 assert len(get(student,'?'+query).select('article'))==count,query
for page in [get(student),get(student,'?p=account'),get(owner,'?p=edit')]:
 assert 'No water bill' in page.text and 'Laundry' not in page.text
page=post(student,'?p=account','preferences','Facilities saved',**{'features[]':['No water bill']})
assert page.select_one('input[value="No water bill"][checked]')
assert len(get(student,page.find('a',string='Search with saved facilities')['href']).select('article'))==2
data=dict(id=0,title='Example Lodge',area='Vavuniya',address='Test street',phone='0000000000',room_type='Single room',rent='12000',lat='8.765',lng='80.412',deposit=12000,advance=12000,water=0,power=900,suitable='Female',vacancies='2',features=['Wi-Fi','No water bill'],description='Test listing')
def photos(n):
 return [('photos[]',(f'room{i}.webp',open(f'assets/room{i%6}.webp','rb').read(),'image/webp')) for i in range(n)]
post(owner,'?p=edit','submit','within Vavuniya District',files=photos(3),**dict(data,area='Colombo'))
post(owner,'?p=edit','submit','inside Vavuniya District',files=photos(3),**dict(data,lat='6.92',lng='79.86'))
post(student,'?p=account','submit','Only the listing owner',files=photos(3),**data)
post(owner,'?p=edit','submit','valid JPG',files=[('photos[]',('bad.jpg',b'bad','image/jpeg'))],**data)
for count in [0,1,2,7]:
 post(owner,'?p=edit','submit','Use 3–6 photos',files=photos(count),**data)
post(owner,'?p=edit','submit','Duplicate files',files=photos(1)*3,**data)
assert not get(owner,'?p=mine').select('article')
page=post(owner,'?p=edit','submit','Pending',files=photos(3),**data)
id=page.select_one('article .actions input[name=id]')['value']
edit='?p=edit&id='+id
data['id']=id
post(owner,edit,'submit','Use 3–6 photos',remove=[1],**data)
assert len(get(owner,edit).select('.existing'))==3
post(owner,edit,'submit','Pending',files=photos(6)[3:],**data)
assert len(get(owner,edit).select('.existing'))==6
post(owner,edit,'submit','Use 3–6 photos',files=photos(1),**data)
post(owner,edit,'submit','Pending',remove=[1,2,3],**data)
assert len(get(owner,edit).select('.existing'))==3
post(owner,edit,'submit','Pending',**data)
assert student.get(base+'?photo='+id+'&slot=2').status_code==404
room='?p=room&id='+id
assert not get(student,'?live=on').select('article')
post(owner,'?p=mine','review','Administrator access required',id=id,status='Approved')
post(admin,room,'review','Review saved',id=id,status='Approved')
assert get(student,'?live=on').select_one('article .title').text=='Example Lodge'
assert 'No water bill' in get(student,room).text
assert len(get(student,'?live=on&features[]=No+water+bill&budget=12000&type=Single+room').select('article'))==1
assert len(get(student,room).select('.thumbnails a'))==3
for i in range(3):
 assert student.get(base+'?photo='+id+'&slot='+str(i+1)).content==photos(6)[i+3][1][1]
assert student.get(base+'?photo='+id+'&slot=4').status_code==404
post(student,room,'save','Room saved',id=id)
assert 'Example Lodge' in get(student,'?p=saved').text
post(student,room,'report','Report sent',id=id,reason='Please check the rent')
assert 'Please check the rent' in get(admin,'?p=review').text
post(student,room,'confirm','Only the listing owner',id=id,vacancies=0)
post(owner,'?p=mine','confirm','Full',id=id,vacancies=0)
assert not get(student,'?live=on').select('article')
post(owner,'?p=mine','confirm','Availability updated',id=id,vacancies=1)
assert get(student,'?live=on').select('article')
post(admin,room,'review','Review saved',id=id,status='Suspended')
assert not get(student,'?live=on').select('article')
post(student,'?p=account','logout','Sign in')
post(student,'?p=login','login','Incorrect email or password',email='student@example.com',password='wrongpassword')
print('All workflow checks passed.')
import subprocess,shutil
php=os.getenv('VAVU_PHP','php')
def age(days):
    script="""require 'private/start.php'; $db=dbConnect(); q('UPDATE rooms SET confirmed=DATE_SUB(NOW(), INTERVAL %d DAY) WHERE id=?',[%d]);"""%(days,int(id))
    subprocess.run([php,'-r',script],check=True)
post(admin,room,'review','Review saved',id=id,status='Approved')
age(12)
assert 'Please reconfirm' in get(owner,'?p=mine').text
assert get(student,'?live=on').select('article')
age(14)
assert not get(student,'?live=on').select('article')
assert 'Expired' in get(owner,'?p=mine').text
post(owner,'?p=mine','confirm','Availability updated',id=id,vacancies=2)
assert get(student,'?live=on').select('article')
link=subprocess.check_output([php,'private/recover.php','student@example.com'],text=True).strip().split('index.php')[-1]
new='Renewed-Example-42'
post(student,link,'reset','Your password has changed',token=link.split('token=')[-1],password=new,repeat=new)
post(student,link,'reset','invalid or expired',token=link.split('token=')[-1],password=new,repeat=new)
post(student,'?p=login','login','Signed in as Student',email='student@example.com',password=new)
print('Passed expiry, reactivation and single-use password recovery.')
assert get(student,'?suitable=Female&live=on').select('article')
assert not get(student,'?suitable=Male&live=on').select('article')
assert 'Estimated monthly total' in get(student,room).text
assert '12,900' in get(student,room).text
assert '0.72 km' in get(student,room).text
post(student,room,'rate','Review published',id=id,stars=4,comment='Test review')
assert 'Test review' in get(admin,room).text
post(owner,room,'rate','Reviews require',id=id,stars=5,comment='Owner review')
post(admin,room,'moderate','Review removed',id=id,author=2)
assert 'Test review' not in get(student,room).text
post(student,'?p=account','pilot','Thank you for your feedback',task='Compare rooms',score=4,feedback='Test response')
assert 'Test response' in get(admin,'?p=review').text
post(admin,'?p=review','identity','Owner status updated',id=3,checked=1)
assert 'Owner identity checked' in get(student,room).text
assert 'Owner identity check complete' in get(owner,'?p=account').text
post(student,'?p=account','readAlerts','Notifications read.')
post(student,'?p=account','verifyMail','University of Vavuniya email address')
post(student,'?p=account','confirmMail','Invalid or expired',code='012345678901')
print('Passed district, utilities, roles, reviews, analytics and feedback.')

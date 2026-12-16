const tr = new URLSearchParams(location.search).get('lang') === 'tr';
const select = selector => document.querySelector(selector);
const repo = 'https://github.com/joomtheme/JT-Forum';
if (tr) {
  document.documentElement.lang = 'tr';
  document.title = 'JT Forum — Joomla! için forum bileşeni';
  document.querySelectorAll('[data-tr]').forEach(el => el.textContent = el.dataset.tr);
  Object.assign(select('.lang'), {lang:'en', href:'?lang=en', textContent:'EN'});
  select('.lang').setAttribute('aria-label','English');
  select('#guide').href = repo + '/blob/main/README.tr-TR.md';
  document.querySelectorAll('.brand').forEach(el => el.href = '?lang=tr');
}

const shots = [
  ['home','Forum homepage','Forum ana sayfası'],
  ['home-topic','Solved discussion','Çözülen konu'],
  ['editor','Topic editor','Konu düzenleyici'],
  ['dark','Dark theme','Koyu tema'],
  ['admin','Dashboard','Yönetim paneli'],
  ['categories','Category manager','Kategori yönetimi'],
  ['mobile','Mobile homepage','Mobil ana sayfa'],
  ['mobile-topic','Mobile discussion','Mobil konu görünümü']
];
const dialog = select('dialog');
let index = 0;
function display(i) {
  index = (i + shots.length) % shots.length;
  const item = shots[index];
  const title = item[tr ? 2 : 1];
  select('dialog span').textContent = title;
  dialog.setAttribute('aria-label',title);
  Object.assign(select('dialog img'),{alt:title,src:'images/'+item[0]+'.webp'});
  if (!dialog.open) dialog.showModal();
}
shots.forEach(([name,en,turkish],i) => {
  const button = document.createElement('button');
  const image = new Image();
  Object.assign(image,{src:'images/'+name+'.webp',alt:'',loading:'lazy'});
  button.append(image,tr ? turkish : en);
  button.onclick = () => display(i);
  select('#gallery').append(button);
});
select('.window').onclick = () => display(0);
select('.window').setAttribute('aria-label',tr ? 'Forum ana sayfasını göster' : 'View forum homepage');
for (const [id,en,turkish,action] of [
  ['close','Close','Kapat',()=>dialog.close()],
  ['prev','Previous','Önceki',()=>display(index-1)],
  ['next','Next','Sonraki',()=>display(index+1)]
]) {
  const button = select('#'+id);
  button.setAttribute('aria-label',tr ? turkish : en);
  button.onclick = action;
}
dialog.onkeydown = event => {
  if (event.key === 'ArrowLeft') display(index-1);
  if (event.key === 'ArrowRight') display(index+1);
};

// Keep downloads aligned with the verified Joomla update channel.
fetch('https://raw.githubusercontent.com/joomtheme/JT-Forum/joomla-updates/updates/update.xml')
  .then(response => response.text())
  .then(xml => {
    const feed = new DOMParser().parseFromString(xml,'application/xml');
    const version = feed.querySelector('update > version')?.textContent.trim();
    if (!/^\d+\.\d+\.\d+$/.test(version)) return;
    const zip = repo+'/releases/download/v'+version+'/pkg_jtforum-'+version+'.zip';
    if (feed.querySelector('downloadurl')?.textContent.trim() !== zip) return;
    document.querySelectorAll('.download').forEach(link => link.href = zip);
    document.querySelectorAll('.release').forEach(el => el.textContent = version);
  }).catch(() => {}); // The latest release page works without the XML feed.

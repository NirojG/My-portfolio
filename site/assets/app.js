document.body.classList.add('js-enabled');
const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('#primary-nav');
menuButton.hidden = false;
function closeMenu(){menuButton.setAttribute('aria-expanded','false');nav.classList.remove('is-open');}
menuButton.addEventListener('click',()=>{const open=menuButton.getAttribute('aria-expanded')!=='true';menuButton.setAttribute('aria-expanded',String(open));nav.classList.toggle('is-open',open);});
nav.addEventListener('click',event=>{if(event.target.closest('a'))closeMenu();});
document.addEventListener('click',event=>{if(!event.target.closest('.header-inner'))closeMenu();});
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&nav.classList.contains('is-open')){closeMenu();menuButton.focus();}});

const toolbar=document.querySelector('.project-toolbar');
const filterButtons=[...document.querySelectorAll('[data-filter]')];
const cards=[...document.querySelectorAll('.project-card')];
const extras=[...document.querySelectorAll('.catalog-entry')];
const search=document.querySelector('#project-search');
const count=document.querySelector('#project-count');
const empty=document.querySelector('.empty-projects');
let currentFilter=new URL(location.href).searchParams.get('focus')||'all';
search.value=new URL(location.href).searchParams.get('q')||'';
toolbar.hidden=false;
function filterProjects(filter=currentFilter,updateUrl=true){
  if(!filterButtons.some(button=>button.dataset.filter===filter))filter='all';
  currentFilter=filter;
  filterButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.filter===filter)));
  const query=search.value.trim().toLowerCase();
  let mainCount=0,extraCount=0;
  for(const entry of [...cards,...extras]){
    const matchesCategory=filter==='all'||entry.dataset.category.split(' ').includes(filter);
    const matchesSearch=query.split(/\s+/).every(word=>entry.dataset.search.includes(word));
    entry.hidden=!matchesCategory||!matchesSearch;
    if(!entry.hidden){if(entry.classList.contains('project-card'))mainCount++;else extraCount++;}
  }
  count.textContent=(mainCount+extraCount)+((mainCount+extraCount)===1?' project':' projects');
  empty.hidden=mainCount+extraCount>0;
  document.querySelector('.more-work').hidden=extraCount===0;
  if(updateUrl){const url=new URL(location.href);if(filter==='all')url.searchParams.delete('focus');else url.searchParams.set('focus',filter);if(query)url.searchParams.set('q',search.value.trim());else url.searchParams.delete('q');history.replaceState(null,'',url);}
}
filterButtons.forEach(button=>button.addEventListener('click',()=>filterProjects(button.dataset.filter)));
search.addEventListener('input',()=>filterProjects());
document.querySelector('#reset-projects').addEventListener('click',()=>{search.value='';filterProjects('all');search.focus();});
filterProjects(currentFilter,false);
function revealLinkedProject(hash){if(hash.startsWith('#project-')){search.value='';filterProjects('all');const target=document.getElementById(hash.slice(1));if(target){target.hidden=false;requestAnimationFrame(()=>target.scrollIntoView({block:'start'}));}}}
document.addEventListener('click',event=>{const link=event.target.closest('a[href^="#project-"]');if(link)revealLinkedProject(link.getAttribute('href'));});
window.addEventListener('hashchange',()=>revealLinkedProject(location.hash));
if(location.hash.startsWith('#project-'))revealLinkedProject(location.hash);

document.querySelector('#year').textContent=String(new Date().getFullYear());

const cvPreview=document.querySelector('.cv-preview');
cvPreview.addEventListener('toggle',()=>{if(cvPreview.open){const frame=cvPreview.querySelector('iframe');if(!frame.src)frame.src=frame.dataset.src;}});
const copyButton=document.querySelector('.copy-email');
if(navigator.clipboard&&window.isSecureContext){copyButton.hidden=false;copyButton.addEventListener('click',async()=>{const status=document.querySelector('.copy-status');try{await navigator.clipboard.writeText('gautamniroj28@gmail.com');status.textContent='Email address copied.';}catch{status.textContent='Select the email address above to copy it.';}});}


import './chat.js?v=20261208r2';

// User-requested rotating intro, with a static version for reduced-motion preferences.
const typed=document.querySelector('#typed-role');
const roles=['Software development','ML & AI applications','ICT infrastructure','Cybersecurity'];
const motionPreference=matchMedia('(prefers-reduced-motion: reduce)');
let typingTimer,roleIndex=0,characters=roles[0].length,deleting=false;
function typeRole(){
 if(motionPreference.matches){typed.textContent='Software · AI · Infrastructure · Security';return;}
 const role=roles[roleIndex];
 if(!deleting&&characters===role.length){deleting=true;typingTimer=setTimeout(typeRole,2200);return;}
 if(deleting&&characters===0){deleting=false;roleIndex=(roleIndex+1)%roles.length;typingTimer=setTimeout(typeRole,220);return;}
 characters+=deleting?-1:1;typed.textContent=roles[roleIndex].slice(0,characters);
 typingTimer=setTimeout(typeRole,deleting?30:70);
}
typingTimer=setTimeout(typeRole,2200);
motionPreference.addEventListener('change',()=>{clearTimeout(typingTimer);roleIndex=0;characters=roles[0].length;deleting=false;typeRole();});

// The live viewer only accepts URLs rendered from the reviewed project catalog.
const liveFrame=document.querySelector('#live-frame');
const liveButtons=[...document.querySelectorAll('.live-choice')];
const liveOpen=document.querySelector('#live-open');
const liveUrl=document.querySelector('#live-url');
const liveDescription=document.querySelector('#live-description');
liveButtons.forEach(button=>button.addEventListener('click',()=>{
 const url=new URL(button.dataset.liveUrl,location.href);
 if(!['http:','https:'].includes(url.protocol))return;
 liveButtons.forEach(item=>item.setAttribute('aria-pressed',String(item===button)));
 const separateTab=button.dataset.liveId==='expenses';
 liveFrame.hidden=separateTab;document.querySelector('.live-external-panel').hidden=!separateTab;
 if(!separateTab)liveFrame.src=new URL(button.dataset.previewUrl||button.dataset.liveUrl,location.href).href;else liveFrame.src='about:blank';
 liveFrame.title=button.querySelector('strong').textContent+' project preview';
 liveOpen.href=url.href;liveOpen.textContent=button.dataset.openLabel||'Open full project';liveUrl.textContent=url.origin===location.origin?url.pathname:url.hostname;
 liveDescription.textContent=button.dataset.liveDescription;
}));
document.querySelector('.preview-expand').addEventListener('click',event=>{
 const explorer=document.querySelector('.live-explorer');const expanded=explorer.classList.toggle('is-expanded');
 event.currentTarget.textContent=expanded?'Close expanded view':'Expand';
 event.currentTarget.setAttribute('aria-label',expanded?'Close expanded project preview':'Expand live project preview');
 if(expanded){explorer.setAttribute('role','dialog');explorer.setAttribute('aria-modal','true');explorer.setAttribute('aria-label','Project explorer');event.currentTarget.focus();}else{explorer.removeAttribute('role');explorer.removeAttribute('aria-modal');explorer.removeAttribute('aria-label');}
 document.body.classList.toggle('preview-expanded',expanded);
});
document.addEventListener('keydown',event=>{if(event.key==='Escape'){document.querySelector('.live-explorer').classList.remove('is-expanded');document.body.classList.remove('preview-expanded');document.querySelector('.preview-expand').textContent='Expand';}});

document.addEventListener('keydown',event=>{
 const explorer=document.querySelector('.live-explorer.is-expanded');
 if(!explorer)return;
 if(event.key==='Tab'){
  const controls=[...explorer.querySelectorAll('button,a[href],iframe')].filter(el=>!el.hidden&&el.getClientRects().length);
  const first=controls[0],last=controls[controls.length-1];
  if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
  else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
 }
});

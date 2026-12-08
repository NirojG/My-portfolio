// Portfolio guide: model replies are text; only catalogued actions become buttons.
const launcher=document.querySelector('.chat-launcher');
const chat=document.querySelector('#portfolio-chat');
const closeButton=document.querySelector('.chat-close');
const form=document.querySelector('.chat-form');
const input=document.querySelector('#chat-input');
const messages=document.querySelector('.chat-messages');
const submit=form.querySelector('button');
const starters=[...document.querySelectorAll('.chat-starters button')];
const historyMessages=[];
let sending=false;
let catalogPromise;
launcher.hidden=false;

function closeChat(){chat.hidden=true;launcher.setAttribute('aria-expanded','false');launcher.focus();}
launcher.addEventListener('click',()=>{if(!chat.hidden){closeChat();return;}chat.hidden=false;launcher.setAttribute('aria-expanded','true');input.focus();});
closeButton.addEventListener('click',closeChat);
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!chat.hidden)closeChat();});

function safeHttps(raw){try{const url=new URL(raw);return url.protocol==='https:'&&!url.username&&!url.password?url:null;}catch{return null;}}
function safeReplyLink(raw){
  if(raw.startsWith('https://'))return safeHttps(raw);
  try{if(!/^\/(?:demos\/|previews\/|NG_CV\.pdf(?:\?|$))/.test(raw)||raw.startsWith('//')||/(?:^|\/)\.\.?(?:\/|$)/.test(decodeURIComponent(raw)))return null;return new URL(raw,location.origin);}catch{return null;}
}
function appendInline(parent,text){
  // Deliberately small Markdown subset. Never evaluate or insert model HTML.
  const token=/\[([^\]\n]+)\]\((https:\/\/[^\s<>"\)]+|\/(?!\/)[^\s<>"\)]+)\)|<(https:\/\/[^\s<>]+)>|\*\*([^*\n]+)\*\*|`([^`\n]+)`|(https:\/\/[^\s<>"\]\)]+)/g;
  let start=0;
  for(const match of text.matchAll(token)){
    parent.append(document.createTextNode(text.slice(start,match.index)));
    const raw=match[2]||match[3]||match[6];
    if(raw){
      const clean=raw.replace(/[.,;:!?]+$/,'');
      const url=safeReplyLink(clean);
      if(url){const a=document.createElement('a');a.href=url.href;a.textContent=match[1]||clean;a.target='_blank';a.rel='noopener noreferrer';a.title=url.href;parent.append(a);if(raw!==clean)parent.append(document.createTextNode(raw.slice(clean.length)));}
      else parent.append(document.createTextNode(match[0]));
    }else{const element=document.createElement(match[4]?'strong':'code');element.textContent=match[4]||match[5];parent.append(element);}
    start=match.index+match[0].length;
  }
  parent.append(document.createTextNode(text.slice(start)));
}
function renderMarkdown(parent,text){
  let list=null;
  for(const paragraph of text.split(/\n\s*\n/)){
    const lines=paragraph.split('\n');
    for(const line of lines){
      const bullet=line.match(/^\s*(?:[-*]|\d+\.)\s+(.+)$/);
      if(bullet){if(!list){list=document.createElement('ul');parent.append(list);}const item=document.createElement('li');appendInline(item,bullet[1]);list.append(item);}
      else{list=null;const p=document.createElement('p');appendInline(p,line.replace(/^#{1,4}\s+/,''));parent.append(p);}
    }
    list=null;
  }
}
function appendMessage(role,text,error=false){
  const bubble=document.createElement('div');bubble.className=`chat-message ${role}${error?' error':''}`;
  const label=document.createElement('span');label.textContent=role==='user'?'You':'Portfolio AI';bubble.append(label);
  const body=document.createElement('div');body.className='chat-reply';
  if(role==='user'||error){const p=document.createElement('p');p.textContent=text;body.append(p);}else renderMarkdown(body,text);
  bubble.append(body);messages.append(bubble);messages.scrollTop=messages.scrollHeight;return bubble;
}
async function publicCatalog(){
  if(!catalogPromise)catalogPromise=fetch('portfolio-context.json',{credentials:'same-origin'}).then(response=>{if(!response.ok)throw new Error('Catalog unavailable');return response.json();}).catch(error=>{catalogPromise=null;throw error;});
  return catalogPromise;
}
function approvedLinks(catalog){
  const links=new Set();
  for(const project of [...(catalog.projects||[]),...(catalog.moreProjects||[]),...(catalog.liveDemos||[])]){
    for(const key of ['live','demo','repo','evidence','url']){
      if(typeof project[key]!=='string')continue;
      try{const url=new URL(project[key],location.href);if((url.origin===location.origin||url.protocol==='https:')&&!url.username&&!url.password)links.add(url.href);}catch{}
    }
  }
  return links;
}
async function appendActions(bubble,actions,trace){
  const checked=[...new Set((Array.isArray(trace)?trace:[]).filter(item=>item&&item.status==='checked').map(item=>({search_portfolio:'Projects',read_project:'Project notes',read_background:'Background',find_live_demos:'Live links',show_portfolio_section:'Page links'}[item.tool])).filter(Boolean))];
  if(checked.length){const note=document.createElement('small');note.className='chat-tool-status';note.textContent=checked.join(' · ');bubble.append(note);}
  if(!Array.isArray(actions)||!actions.length)return;
  let catalog;try{catalog=await publicCatalog();}catch{return;}
  const allowedLinks=approvedLinks(catalog);
  const allowedTargets=new Set(['top','live','work','approach','about','experience','cv','contact',...[...(catalog.projects||[]),...(catalog.moreProjects||[])].map(project=>'project-'+project.id)]);
  const wrapper=document.createElement('div');wrapper.className='chat-actions';
  for(const action of actions.slice(0,6)){
    if(!action||typeof action.label!=='string'||action.label.length>120)continue;
    if(action.type==='navigate'&&allowedTargets.has(action.target)&&document.getElementById(action.target)){
      const a=document.createElement('a');a.className='chat-action';a.href='#'+action.target;a.textContent=action.label;a.addEventListener('click',()=>{closeChat();});wrapper.append(a);
    }else if(action.type==='open'&&typeof action.url==='string'){
      let url;try{url=new URL(action.url,location.href);}catch{continue;}
      if(!allowedLinks.has(url.href))continue;
      const a=document.createElement('a');a.className='chat-action';a.href=url.href;a.textContent=action.label;a.target='_blank';a.rel='noopener noreferrer';wrapper.append(a);
    }
  }
  if(wrapper.childElementCount)bubble.append(wrapper);
  messages.scrollTop=messages.scrollHeight;
}
async function sendMessage(text){
  text=text.trim();if(sending||!text||text.length>1200)return;
  sending=true;submit.disabled=true;starters.forEach(button=>button.disabled=true);form.setAttribute('aria-busy','true');
  appendMessage('user',text);input.value='';
  const pending=appendMessage('assistant','Checking the portfolio…');
  try{
    const response=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({message:text,history:historyMessages.slice(-12)}),signal:AbortSignal.timeout(35000)});
    let data;try{data=await response.json();}catch{throw new Error('The assistant could not read the server response. Please try again later.');}
    if(!response.ok||typeof data.reply!=='string'||!data.reply.trim())throw new Error(data.error||'The AI service is temporarily unavailable. Please try again later.');
    pending.remove();const bubble=appendMessage('assistant',data.reply);await appendActions(bubble,data.actions,data.tool_trace);
    historyMessages.push({role:'user',content:text},{role:'assistant',content:data.reply});
    if(historyMessages.length>12)historyMessages.splice(0,historyMessages.length-12);
  }catch(error){pending.remove();const text=error.name==='TimeoutError'?'The assistant took too long to check the portfolio. Please ask about one project at a time.':error.message==='Failed to fetch'?'The assistant could not reach the server. Please check your connection and try again.':error.message;appendMessage('assistant',text,true);}
  finally{sending=false;submit.disabled=false;starters.forEach(button=>button.disabled=false);form.removeAttribute('aria-busy');}
}
form.addEventListener('submit',event=>{event.preventDefault();if(form.reportValidity())sendMessage(input.value);});
input.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();if(form.reportValidity())sendMessage(input.value);}});
starters.forEach(button=>button.addEventListener('click',()=>sendMessage(button.textContent)));

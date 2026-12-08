import {readFile, writeFile} from 'node:fs/promises';
import {fileURLToPath} from 'node:url';
import {projects, moreProjects} from '../content/projects.mjs';
const root = new URL('../', import.meta.url);
const slug = name => name.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
const escape = value => String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const link = (url, label, cls='text-link') => `<a class="${cls}" href="${escape(url)}" target="_blank" rel="noopener noreferrer">${escape(label)}<span class="sr-only"> (opens in a new tab)</span></a>`;
const cards = projects.map(p => `<article class="project-card" data-category="${p.category}" data-search="${escape([p.name,p.description,p.role,...p.stack].join(' ').toLowerCase())}" id="project-${p.id}">
  ${p.image ? `<a class="project-image" href="${escape(p.live || p.repo)}" target="_blank" rel="noopener noreferrer"><img src="${p.image}" alt="${escape(p.name)} interface with sample data" loading="lazy"><span>${escape(p.name)} / interface preview</span></a>` : `<div class="project-art art-${p.id}" aria-hidden="true"><div class="art-top"><span>${p.name}</span><span class="art-symbol">${{unify:'u.',maintenance:'MCP',cutoff:'C/',expenses:'€',scheduler:'S',jobflow:'J/'}[p.id] || p.name.slice(0,2)}</span></div><div class="art-workflow">${p.diagram.map((s,i)=>`<span class="workflow-step step-${i}">${escape(s)}</span>`).join('<span class="workflow-line"></span>')}</div><span class="art-caption">How it works</span></div>`}
  <div class="project-content"><p class="eyebrow project-kind">${escape(p.kind)}</p><h3>${escape(p.name)}</h3><p class="project-tagline">${escape(p.tagline)}</p><p class="muted">${escape(p.description)}</p><p class="project-role"><span>My focus</span> ${escape(p.role)}</p><ul class="tags" aria-label="Technologies">${p.stack.map(s=>`<li>${escape(s)}</li>`).join('')}</ul>
  <div class="project-actions">${p.live?link(p.live,p.liveLabel??'Open live project','project-live-link'):''}${link(p.repo,'Source code')}</div>
  <details class="project-notes"><summary>Inside the project <span aria-hidden="true">+</span></summary><div class="notes-body"><h4>The problem</h4><p>${escape(p.problem)}</p><h4>My role</h4><p>${escape(p.implementation)}</p><h4>How it works</h4><p>${escape(p.decision)}</p><h4>Current status</h4><p>${escape(p.limits)}</p>${link(p.evidence,'Project notes')}</div></details></div></article>`).join('\n');
const more = moreProjects.map(p=>`<li class="catalog-entry" data-category="${p.category}" data-search="${escape([p.name,p.tag,p.text].join(' ').toLowerCase())}" id="project-${slug(p.name)}"><div><span class="eyebrow">${escape(p.tag)}</span><h3>${link(p.url,p.name,'plain-link')}</h3></div><p>${escape(p.text)}</p></li>`).join('\n');
const liveProjects=[
  {id:'unify',name:'Unify',type:'Web application',text:'Jobs, community services, and AI for life in Finland. This preview shows the public landing page; open the full project to use the application.',url:'https://unify.nirojgautam.com.np/',preview:'/demos/unify-preview/',icon:'u.'},
  {id:'maintenance',name:'Predictive Maintenance',type:'ML & AI · login required',text:'An AI assistant connected to machine-failure prediction tools. Application login is required.',url:'https://exercise-5-web-ml-ai-niroj-104.2.rahtiapp.fi/',icon:'ML'},
  {id:'cutoff',name:'CutOff Rehearse',type:'Team application',text:'A map-based crisis preparedness and infrastructure rehearsal workspace.',url:'https://cutoff-rehearse.vercel.app/',icon:'C/'},
  {id:'fincare',name:'FinCare',type:'Team application',text:'Explore cancer-care screening and follow-up information across Finland.',url:'https://fin-care-lyart.vercel.app/',icon:'F'},
  {id:'expenses',name:'Track Expenses',type:'Interactive web demo',text:'Try the local-first expense tracker. Entries stay in this browser; use sample purchases.',url:'demos/expenses/',icon:'€'},
  {id:'hallucination',name:'Fight Hallucination',type:'Interactive web demo',text:'Try the original reply-checking rules with sample text. No AI provider is called.',url:'demos/fight-hallucination/',icon:'FH'},
  {id:'niro-os',name:'Niro_OS',type:'AI web desktop',text:'A browser desktop with AI, a terminal, and external API integrations.',url:'https://niroos.nirojgautam.com.np/',icon:'N/'},
  {id:'anyfind',name:'AnyFind',type:'Desktop application preview',text:'Explore the actual desktop interface using sample filenames. The source includes Windows run and build instructions.',url:'https://github.com/NirojG/AnyFind-Desktop',preview:'/previews/anyfind.html',icon:'AF'},
  {id:'talentmatch',name:'RecruitiFi / TalentMatch',type:'Team application preview',text:'See the application interface with fictional demo profiles and browse the team project source.',url:'https://github.com/Momo-Junction/RecruitiFi',preview:'/previews/recruitifi.html',icon:'R/'},
  {id:'scheduler',name:'Scheduler',type:'Project walkthrough',text:'Explore group scheduling features, account flows, and implementation details. Public hosting has not been configured.',url:'https://github.com/NirojG/Scheduler',preview:'/previews/scheduler.html',icon:'S/'},
  {id:'jobflow',name:'Niroj JobFlow',type:'Automation walkthrough',text:'Explore the job collection and review workflow. It runs locally on Windows with human approval before delivery.',url:'https://github.com/NirojG/Job-Bot',preview:'/previews/jobflow.html',icon:'J/'},
];
const liveChoices=liveProjects.map((p,i)=>`<button class="live-choice" type="button" data-live-id="${p.id}" data-live-url="${escape(p.url)}" data-preview-url="${escape(p.preview||p.url)}" data-live-description="${escape(p.text)}" data-open-label="${p.preview&&p.id!=='unify'?'View project source':'Open full project'}" aria-pressed="${i===0}"><span class="live-choice-icon">${p.icon}</span><span><strong>${p.name}</strong><small>${escape(p.type)}</small></span><span class="live-choice-indicator" aria-hidden="true"></span></button>`).join('\n');
let template = await readFile(new URL('src/index.html',root),'utf8');
if(!template.includes('<!-- PROJECT_CARDS -->') || !template.includes('<!-- MORE_PROJECTS -->')) throw new Error('Missing template markers');
await writeFile(new URL('site/index.html',root),template.replace('<!-- PROJECT_CARDS -->',cards).replace('<!-- MORE_PROJECTS -->',more).replace('<!-- LIVE_CHOICES -->',liveChoices));
let cvText='';
try {cvText=await readFile(new URL('content/cv-context.txt',root),'utf8');} catch(error) {if(error.code!=='ENOENT')throw error;}
await writeFile(new URL('site/portfolio-context.json',root),JSON.stringify({
  reviewed:'2026-12-08',name:'Niroj Gautam',location:'Helsinki, Finland',
  introduction:'Information Technology at Haaga-Helia UAS. Focus areas: software development, ML & AI software development, ICT infrastructure and cybersecurity. Open to software, AI and IT opportunities.',
  experience:'Origami Technology, July 2020–December 2024: project coordination, digital marketing and IT helpdesk. September 2026: member of Team OneMind, first place at the Maria 01 AI Solution Sprint, building a voice/chat assistant concept for Rollyy. These biographical details come from the original portfolio.',
  education:'Haaga-Helia Information Technology studies, January 2025–present. Earlier diplomas in IT and Networking Technology Management in New Zealand.',
  contact:'Email: gautamniroj28@gmail.com. GitHub: https://github.com/NirojG. LinkedIn: https://fi.linkedin.com/in/nirojgautam. CV: /NG_CV.pdf.',
  skills:{software:['Python','JavaScript','TypeScript','React','React Native','PHP','Java','SQL'],ai:['ML & AI software development','FastAPI','MCP','LLM APIs','MLflow and Kubeflow coursework'],infrastructure:['Linux','AWS','Docker','OpenShift / CSC Rahti','cPanel','Bash','PowerShell'],cybersecurity:['Kali Linux','Authorized security labs','Network security','System hardening','Vulnerability assessment','AI safety']},
  cvText,liveDemos:liveProjects,projects,moreProjects:moreProjects.map(p=>({...p,id:slug(p.name)})),
},null,2));
console.log(`Built ${projects.length} project studies and ${moreProjects.length} additional entries in ${fileURLToPath(new URL('site/',root))}`);

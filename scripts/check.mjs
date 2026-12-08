import assert from 'node:assert/strict';
import {readFile, readdir, stat} from 'node:fs/promises';
import {spawnSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import {projects, moreProjects} from '../content/projects.mjs';
const root=new URL('../',import.meta.url);
const html=await readFile(new URL('site/index.html',root),'utf8');
assert.equal((html.match(/<h1\b/g)||[]).length,1,'One descriptive page heading');
const ids=[...html.matchAll(/\bid="([^"]+)"/g)].map(match=>match[1]);
assert.equal(ids.length,new Set(ids).size,'IDs must be unique');
for(const match of html.matchAll(/href="#([^"]+)"/g))assert(ids.includes(match[1]),`Missing section ${match[1]}`);
for(const project of projects){assert(html.includes(`id="project-${project.id}"`));assert(html.includes(project.role.replaceAll('&','&amp;')));assert(html.includes(project.repo.replaceAll('&','&amp;')));assert(project.limits.length>30);assert(project.evidence.startsWith('https://'));}
assert(html.includes('Agent &amp; MCP development'),'ML contribution must retain precise role');
assert(html.includes('Samir B K')&&html.includes('Dipen Rajbanshi'),'Preserve team credit');
for(const project of moreProjects)assert(html.includes(project.name.replaceAll('&','&amp;')));
assert(!html.includes('<!-- PROJECT_CARDS -->'));
const publicFiles=[];
async function walk(dir){for(const entry of await readdir(dir,{withFileTypes:true})){const url=new URL(entry.name+(entry.isDirectory()?'/':''),dir);if(entry.isDirectory())await walk(url);else publicFiles.push(url);}}
await walk(new URL('site/',root));
for(const file of publicFiles){if(file.pathname.endsWith('.pdf'))continue;const text=await readFile(file,'utf8');assert(!/(?:gsk_|sk-)[A-Za-z0-9_-]{20,}/.test(text),`Credential in ${file.pathname}`);assert(!text.includes('Authorization: Bearer gsk_'));}
for(const match of html.matchAll(/(?:href|src)="(?!https?:|mailto:|#)([^"?]+)"/g)){
  let local=match[1].replace(/^\//,'');if(local.endsWith('/'))local+='index.html';
  assert((await stat(new URL('site/'+local,root))).isFile(),`Missing asset ${match[1]}`);
}
for(const path of ['site/assets/app.js','content/projects.mjs','scripts/build.mjs']){const result=spawnSync(process.execPath,['--check',fileURLToPath(new URL(path,root))],{encoding:'utf8'});assert.equal(result.status,0,result.stderr);}
assert((await stat(new URL('site/NG_CV.pdf',root))).size>10000,'CV should be present');
console.log(`Passed source checks: ${projects.length} complete studies, team credit, links, assets, JavaScript syntax, CV, and public credential scan.`);

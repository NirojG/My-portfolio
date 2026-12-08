import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {createHash} from 'node:crypto';

const origin=process.env.PORTFOLIO_TEST_URL||'https://nirojgautam.com.np';
const paths=['index.html','assets/style.css','assets/app.js','assets/chat.js','portfolio-context.json','NG_CV.pdf','demos/expenses/index.html','demos/fight-hallucination/index.html','demos/unify-preview/index.html'];
const digest=bytes=>createHash('sha256').update(bytes).digest('hex');
for(const path of paths){
  const url=new URL(path,origin.endsWith('/')?origin:origin+'/');
  url.searchParams.set('release_check','20261208r2');
  const response=await fetch(url,{signal:AbortSignal.timeout(20000)});
  assert.equal(response.status,200,`${path} must be accessible`);
  const actual=Buffer.from(await response.arrayBuffer());
  const expected=await readFile(new URL('../site/'+path,import.meta.url));
  assert.equal(digest(actual),digest(expected),`${path} must match the verified local release`);
  if(path==='NG_CV.pdf')assert(actual.subarray(0,5).toString()==='%PDF-','CV must be a PDF');
  if(path==='demos/expenses/index.html'){
    assert.equal(response.headers.get('cross-origin-opener-policy'),'same-origin');
    assert.equal(response.headers.get('cross-origin-embedder-policy'),'credentialless');
  }
  console.log(`Passed release match: ${path}`);
}

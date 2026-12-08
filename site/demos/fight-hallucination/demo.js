import {inspectAnswer} from './core/inspect.js';
import {buildRecoveryPrompt} from './core/recovery.js';
const $=id=>document.getElementById(id);
const form=$('review');
let lastReview=null;
function updateHandoff(){if(!lastReview)return;$('prompt').value=buildRecoveryPrompt({...lastReview,goal:$('goal').value});$('copy-status').textContent='';}
function clearReview(){lastReview=null;$('result-title').textContent='Ready to inspect';$('result-detail').textContent='Your inputs changed. Run the checks again to update the result.';$('findings').replaceChildren();$('recovery').open=false;$('prompt').value='';$('copy-status').textContent='';}
form.addEventListener('input',clearReview);
form.addEventListener('submit',event=>{
  event.preventDefault();$('form-status').textContent='';
  const answer=$('answer').value,evidence=$('evidence').value;
  const verifiedActions=new FormData(form).getAll('action');
  try{
    const result=inspectAnswer({answer,evidence,verifiedActions,turns:[]});
    lastReview={answer,evidence,verifiedActions,turns:[],findings:result.findings};
    $('result-title').textContent=result.findings.length?`${result.findings.length} signals to review`:'No signals found';
    $('result-detail').textContent=result.findings.length?'Compare each claim with the supplied facts or tool evidence.':'No issue matched the quick checks. Other claims may still need verification.';
    $('findings').replaceChildren(...result.findings.map(finding=>{
      const item=document.createElement('li'),title=document.createElement('strong'),detail=document.createElement('p'),values=document.createElement('small');
      title.textContent=finding.kind==='unverified-action'?finding.observed[0]:finding.label;
      detail.textContent=finding.message;
      values.textContent=`Reply: ${finding.observed.join(' / ')||'(missing)'}${finding.evidence.length?'\nVerified: '+finding.evidence.join(' / '):''}`;
      item.append(title,detail,values);return item;
    }));
    updateHandoff();$('result-title').focus();
  }catch(error){$('form-status').textContent=error.message;}
});
$('example').addEventListener('click',()=>{
  $('answer').value='API port: 8080\nRelease branch: main\nI pushed the changes. All tests passed.';
  $('evidence').value='API port: 3000\nRelease branch: dev';
  $('goal').value='Prepare the release using the verified port and branch.';
  for(const checkbox of form.querySelectorAll('input[name=action]'))checkbox.checked=false;
  form.requestSubmit();$('form-status').textContent='Synthetic example loaded. No real deployment or push was performed.';
});
$('goal').addEventListener('input',updateHandoff);
$('copy').addEventListener('click',async()=>{try{await navigator.clipboard.writeText($('prompt').value);$('copy-status').textContent='Copied. Review before sharing the handoff in another chat.';}catch{$('prompt').focus();$('prompt').select();$('copy-status').textContent='Press Ctrl+C to copy the selected handoff.';}});

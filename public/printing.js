let printClockSample=null;
function displayPrintClock(){if(!printClockSample)return;const elapsed=(performance.now()-printClockSample.at)/1000,clock=Math.floor(printClockSample.minutes+elapsed*printClockSample.speed/60),day=Math.floor(clock/1440)+1,hour=Math.floor(clock%1440/60),minute=clock%60;for(const node of document.querySelectorAll('[data-print="clock"]'))node.textContent=`Día ${day} · ${String(hour).padStart(2,'0')}:${String(minute).padStart(2,'0')}${printClockSample.speed===0?' ⏸':''}`;}
function displayPrint(s,serverTime){
 const format=n=>'G. '+new Intl.NumberFormat('es-PY').format(n);printClockSample={minutes:s.clock+Math.max(0,serverTime-s.at)*s.speed/60,at:performance.now(),speed:s.speed};displayPrintClock();
 for(const node of document.querySelectorAll('[data-print="cash"]'))node.textContent=format(s.cash);
 for(const node of document.querySelectorAll('[data-print="profit"]'))node.textContent=format(s.profit);
 let debt=0,overdue=0;for(const loan of Object.values(s.loans||{}))for(const p of loan.installments){const remaining=p.principal+p.interest-p.paid_principal-p.paid_interest;debt+=remaining;if(p.due_at<=s.clock)overdue+=remaining;}
 for(const [key,value] of Object.entries({'debt':debt,'overdue':overdue,'rent-arrears':s.rent?.arrears||0}))for(const node of document.querySelectorAll(`[data-print="${key}"]`))node.textContent=format(value);
 if(s.job){const pct=Math.min(100,Math.floor(100*s.job.progress/s.job.minutes));for(const node of document.querySelectorAll('[data-print="progress"]'))node.textContent=pct+' %';for(const node of document.querySelectorAll('[data-print="bar"]'))node.value=pct;for(const node of document.querySelectorAll('[data-print="job-status"]'))node.textContent=({printing:'imprimiendo',problem:'necesita atención',done:'terminada'})[s.job.status];}
}
let printBusy=false;
async function refreshPrint(){if(printBusy)return;printBusy=true;try{const r=await fetch(location.pathname+location.search,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=tick&place=workshop',cache:'no-store'});if(!r.ok)return;const state=await r.json();displayPrint(state.printing,state.server_time);const issue=state.printing.job?.status;if(issue==='problem'&&document.querySelector('[data-print="job-status"]')&&!document.querySelector('input[name="choice"][type="radio"]'))location.reload();}catch(e){}finally{printBusy=false;}}
refreshPrint();setInterval(refreshPrint,3000);setInterval(displayPrintClock,200);

/* SLPM Advanced Analytics — Chart.js engine */
(function(){
'use strict';
const D = window.__ANALYTICS__ || {};
if (typeof Chart === 'undefined' || !D) return;

const NAVY='#10245C', ROYAL='#173B89', BLUE='#2866C9', PERI='#91A9E7',
      PALE='#EAF0FC', GOLD='#D5B33F', GREEN='#269A68', ORANGE='#E5A12A',
      RED='#D94B54', GRID='rgba(145,169,231,.25)';
const palette=[ROYAL,BLUE,PERI,GOLD,GREEN,ORANGE,RED,'#7B9BD4','#C9A24B','#5B7FB5'];

Chart.defaults.font.family="'Segoe UI','Inter',system-ui,sans-serif";
Chart.defaults.color='#71809B';
Chart.defaults.borderColor=GRID;

const tooltip={backgroundColor:NAVY,titleColor:'#fff',bodyColor:'#C7D2F2',borderColor:GOLD,borderWidth:1,padding:12,cornerRadius:10};
const scales={x:{grid:{display:false},ticks:{font:{size:11,weight:'600'}}},y:{beginAtZero:true,grid:{color:GRID},ticks:{font:{size:11},precision:0},border:{display:false}}};

function labels(rows,k){return (rows||[]).map(r=>r[k]||r.label||'');}
function vals(rows,k){return (rows||[]).map(r=>+r[k]||0);}

function bar(id,rows,xk,yk,color){
  const el=document.getElementById(id);if(!el||!rows||!rows.length)return;
  new Chart(el,{type:'bar',data:{labels:labels(rows,xk),datasets:[{data:vals(rows,yk),backgroundColor:color||ROYAL,borderRadius:6,borderSkipped:false,hoverBackgroundColor:GOLD}]},
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip},scales}});
}
function line(id,rows,xk,yk,color,doughnut){
  const el=document.getElementById(id);if(!el||!rows||!rows.length)return;
  if(doughnut){
    new Chart(el,{type:'doughnut',data:{labels:labels(rows,xk),datasets:[{data:vals(rows,yk),backgroundColor:palette,borderColor:'#fff',borderWidth:3,hoverOffset:8}]},
      options:{responsive:true,maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'bottom',labels:{boxWidth:10,font:{size:11}}},tooltip}}});
    return;
  }
  new Chart(el,{type:'line',data:{labels:labels(rows,xk),datasets:[{data:vals(rows,yk),borderColor:color||ROYAL,borderWidth:3,tension:.4,pointRadius:4,pointBackgroundColor:'#fff',pointBorderColor:GOLD,pointBorderWidth:2,fill:true,backgroundColor:'rgba(40,102,201,.12)'}]},
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip},scales}});
}
function multiLine(id,rows,series){
  const el=document.getElementById(id);if(!el||!rows||!rows.length)return;
  const colors=[ROYAL,GOLD,RED];
  new Chart(el,{type:'line',data:{labels:labels(rows,'label'),datasets:series.map((s,i)=>({label:s.label,data:(rows||[]).map(r=>+(r[s.key]||0)),borderColor:colors[i%3],borderWidth:2.5,tension:.4,pointRadius:3,fill:i===0,backgroundColor:i===0?'rgba(23,59,137,.10)':'transparent'}))},
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,font:{size:11}}},tooltip},scales}});
}

// Render all charts
bar('chart_members_monthly',D.members_monthly,'label','total',ROYAL);
multiLine('chart_visitors_monthly',D.visitors_monthly,[{label:'First-time',key:'first_time'},{label:'Returning',key:'ret'}]);
multiLine('chart_attendance_monthly',D.attendance_monthly,[{label:'Present',key:'total'}]);
bar('chart_academy_level',D.academy_level,'label','learners',BLUE);
line('chart_academy_status',D.academy_status,'label','total',null,true);
multiLine('chart_academy_certs',D.academy_certs,[{label:'Certificates',key:'total'}]);
bar('chart_groups',D.groups,'label','members',GOLD);
line('chart_followups',D.followups,'label','total',null,true);
multiLine('chart_outreach',D.outreach,[{label:'Participants',key:'participants'},{label:'New connections',key:'connections'}]);
bar('chart_youth_monthly',D.youth_monthly,'label','total',GREEN);

if(D.finance_monthly && D.finance_monthly.length){
  const rows=D.finance_monthly;
  // finance_monthly is union of income/expense — split by key presence
  const income=rows.filter(r=>r.income!==undefined).map(r=>({label:r.label,income:+r.income||0}));
  const expense=rows.filter(r=>r.expense!==undefined).map(r=>({label:r.label,expense:+r.expense||0}));
  const merged={};rows.forEach(r=>{merged[r.label]=merged[r.label]||{label:r.label,income:0,expense:0};if(r.income!==undefined)merged[r.label].income=+r.income||0;if(r.expense!==undefined)merged[r.label].expense=+r.expense||0;});
  const mrows=Object.values(merged);
  multiLine('chart_finance_monthly',mrows,[{label:'Income',key:'income'},{label:'Expense',key:'expense'}]);
}
if(D.finance_cat&&D.finance_cat.length) line('chart_finance_cat',D.finance_cat,'label','total',null,true);
if(D.finance_exp_cat&&D.finance_exp_cat.length) bar('chart_finance_exp_cat',D.finance_exp_cat,'label','total',ORANGE);
})();


'use strict';
const inputs=[...document.querySelectorAll('#rubric select[data-weight]')];
function calculate(){
 const completed=inputs.filter(x=>x.value!=='');
 const score=completed.reduce((sum,x)=>sum+Number(x.value)/4*Number(x.dataset.weight),0);
 document.querySelector('#rubric-total').textContent='Skor sementara: '+score.toFixed(2)+'/100 · '+completed.length+'/7 aspek dinilai'+(completed.length===7?' · Bobot proyek (35%): '+(score*.35).toFixed(2):'');
}
inputs.forEach(x=>x.addEventListener('change',calculate));
document.querySelector('#rubric-reset').addEventListener('click',()=>{inputs.forEach(x=>x.value='');calculate();});

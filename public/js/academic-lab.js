'use strict';
const root=document.querySelector('#lab');
const e=id=>document.getElementById('lab-'+id);
const op=e('operation'), send=e('send');
function fields(){
 const action=op.value;
 e('id-group').hidden=['list','create'].includes(action);
 e('filter').hidden=action!=='list';
 e('fields').hidden=!['create','update'].includes(action);
 e('solution-group').hidden=action!=='resolve';
}
op.addEventListener('change',fields); fields();
send.addEventListener('click',async()=>{
 const action=op.value, actor=e('actor').value, id=e('id').value;
 let method='GET', url=root.dataset.endpoint, body=null;
 if(!['list','create'].includes(action)){
  if(!/^\d{1,5}$/.test(id)||Number(id)<1){e('result').textContent='Masukkan ID tiket yang valid.';return;}
  url+='/'+id;
 }
 if(action==='list') url+='?'+new URLSearchParams({actor,q:e('query').value,status:e('status').value,priority:e('priority').value});
 else if(action==='detail') url+='?'+new URLSearchParams({actor});
 else if(['create','update'].includes(action)){
  method=action==='create'?'POST':'PUT'; body={actor,title:e('title').value,category_id:Number(e('category').value),priority:e('new-priority').value,description:e('description').value};
 } else if(action==='delete'){method='DELETE';url+='?'+new URLSearchParams({actor});}
 else {method='PATCH';body={actor,action,...(action==='resolve'?{solution:e('solution').value}:{})};}
 e('request').textContent=method+' '+new URL(url,location.href).pathname+new URL(url,location.href).search+(body?'\n\n'+JSON.stringify(body,null,2):'');
 send.disabled=true; e('result').textContent='Memuat…'; e('response').textContent='';
 try {
  const start=performance.now();
  const res=await fetch(url,{method,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:body?JSON.stringify(body):null,redirect:'manual'});
  const text=await res.text(); let json;try{json=JSON.parse(text);}catch{json=null;}
  e('result').textContent='HTTP '+res.status+' · '+Math.round(performance.now()-start)+' ms';
  e('response').textContent=json?JSON.stringify(json,null,2):(res.status===204?'Tidak ada isi respons.':'Respons bukan JSON. Periksa sesi login.');
  if(action==='create'&&res.status===201&&json?.data?.id)e('id').value=json.data.id;
 } catch(err){e('result').textContent='Request gagal: jaringan atau sesi tidak tersedia.';}
 finally{send.disabled=false;}
});

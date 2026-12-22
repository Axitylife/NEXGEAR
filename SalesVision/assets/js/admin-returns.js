(()=>{
 const el=id=>document.getElementById('return-'+id)
 const modal=el('dialog'),form=el('form'),quantity=el('quantity'),submit=form.querySelector('button[type=submit]')
 const rub=cents=>(cents/100).toLocaleString('ru-RU',{style:'currency',currency:'RUB'})
 const lines=[...document.querySelectorAll('.return-open')]
 function open(button){
  form.reset()
  const all=button.id==='return-all',d=button.dataset
  el('mode').value=all?'all':'item'
  el('item-id').value=all?'':d.itemId
  el('title').textContent=all?button.textContent:'Оформить возврат'
  el('single').hidden=quantity.disabled=all
  el('lines').hidden=!all
  el('lines').replaceChildren()
  submit.disabled=false
  if(all){
   el('item-name').textContent='К возврату '+d.count+' шт. Причина будет указана для всех позиций.'
   for(const line of lines){
    const item=document.createElement('li'),v=line.dataset
    item.textContent=v.name+' × '+v.available+' · '+rub(Math.round(Number(v.price)*100)*Number(v.available))
    el('lines').append(item)
   }
   el('preview').textContent=rub(Number(d.total))
  }else{
   el('item-name').textContent=d.name
   quantity.max=d.available;quantity.value='1'
   el('max').textContent='Доступно для возврата: '+d.available+' шт.'
   quantity.oninput=()=>{
    submit.disabled=!quantity.validity.valid
    el('preview').textContent=submit.disabled?'—':rub(Math.round(Number(d.price)*100)*quantity.valueAsNumber)
   }
   quantity.oninput()
  }
  modal.showModal()
  ;(all?form.querySelector('select'):quantity).focus()
 }
 for(const button of lines)button.onclick=()=>open(button)
 if(el('all'))el('all').onclick=()=>open(el('all'))
 el('cancel').onclick=()=>modal.close()
 form.onsubmit=()=>{submit.disabled=true}
 window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()})
})()

const $=s=>document.querySelector(s),grid=$('#product-grid'),search=$('#header-search')
if(grid){
 const cards=[...grid.children],sort=$('#product-sort');let cat='all'
 search.value=new URLSearchParams(location.search).get('q')||''
 function refresh(){
 let n=0
 const sorted=cards.slice().sort((x,y)=>{
 const a=x.dataset,b=y.dataset
 return ({'price-asc':a.price-b.price,'price-desc':b.price-a.price,popular:b.popularity-a.popularity,name:a.title.localeCompare(b.title,'ru')})[sort.value]||0
 })
 for(const c of sorted){
 c.hidden=(cat!='all'&&cat!=c.dataset.category)||!c.dataset.productName.toLowerCase().includes(search.value.trim().toLowerCase())
 if(!c.hidden)n++
 grid.append(c)
 }
 $('#visible-count').textContent=n;$('#catalog-empty').hidden=!!n
 }
 for(const b of document.querySelectorAll('.filter-category'))b.onclick=()=>{
 $('.is-selected').classList.remove('is-selected');b.classList.add('is-selected');cat=b.dataset.category;$('#catalog-title').firstChild.textContent=b.firstChild.textContent.trim()+' ';refresh()
 }
 search.oninput=sort.onchange=refresh;refresh()
}
for(const f of document.querySelectorAll('[data-cart-add],.favorite-form'))f.onsubmit=async e=>{
 e.preventDefault();let b=f.querySelector('button'),old=b.textContent;b.disabled=true
 try{
 const r=await fetch(f.getAttribute('action'),{method:'POST',body:new FormData(f),headers:{Accept:'application/json'}})
 if(r.redirected){location.href=r.url;return}
 const j=await r.json();if(!j.ok)throw Error()
 if('cart_count' in j){
  if($('#cart-count'))$('#cart-count').textContent=j.cart_count
  b.textContent='✓ Добавлено'
 }else{
  const on=j.favorite
  if(f.hasAttribute('data-remove-only')&&!on){
   f.closest('.saved-item').remove()
   $('#no-favorites').hidden=!!$('.saved-item')
  }else{
   b.textContent=on?'♥ В избранном':'♡ В избранное'
   b.setAttribute('aria-pressed',String(on))
   f.elements.namedItem('intent').value=on?'remove':'add'
  }
  b.disabled=false
  return
 }
 }catch{b.textContent='Не удалось сохранить'}
 setTimeout(()=>{b.textContent=old;b.disabled=false},1400)
}
if($('.favorite-form')||$('#favorites'))window.addEventListener('pageshow',event=>{if(event.persisted)location.reload()})

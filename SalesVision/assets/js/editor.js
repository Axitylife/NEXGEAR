(()=>{
 const el=id=>document.getElementById(id), modal=el('editor')
 modal.showModal()
 modal.oncancel=()=>location.href='products.php'
 el('add-category').onclick=()=>{
  const field=el('new-category')
  field.hidden=!field.hidden
  if(field.hidden)field.value=''
  else field.focus()
 }
 el('category').onchange=()=>{el('new-category').hidden=true;el('new-category').value=''}
 el('add-spec').onclick=()=>{
  const line=el('specs').lastElementChild.cloneNode(true)
  for(const field of line.children)field.value=''
  el('specs').append(line);line.firstElementChild.focus()
 }
 const original=el('preview').getAttribute('src')
 for(const field of modal.querySelectorAll('input[type=file]'))field.onchange=()=>{
  const files=[...field.files]
  field.setCustomValidity(files.length>6?'Выберите не более 6 фотографий':files.some(f=>f.size>4194304)?'Размер файла превышает 4 МБ':'')
  if(!field.reportValidity())return
  if(field.id==='photo'){
   const src=files.length?URL.createObjectURL(files[0]):original
   el('preview').hidden=!src
   if(src)el('preview').src=src
  }else{
   el('extra').replaceChildren()
   for(const f of files){let img=new Image();img.src=URL.createObjectURL(f);el('extra').append(img)}
  }
 }
})()

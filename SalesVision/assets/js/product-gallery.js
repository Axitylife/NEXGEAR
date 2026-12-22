document.querySelectorAll('.gallery-thumb').forEach(b=>b.onclick=()=>{
 document.querySelector('#main-product-image').src=b.dataset.src
 document.querySelector('.gallery-thumb.selected')?.classList.remove('selected');b.classList.add('selected')
})

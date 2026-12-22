(()=>{
 const by=id=>document.getElementById(id)
 const period=by('period'),custom=by('custom-dates')
 period.onchange=()=>{
  custom.hidden=period.value!=='custom'
  for(const field of custom.querySelectorAll('input'))field.disabled=custom.hidden
 }
 period.onchange()
 const points=JSON.parse(by('series').textContent),svg=by('trend'),hint=by('hint'),measure=by('measure'),compare=by('compare')
 const number=(v,d=0)=>v.toLocaleString('ru-RU',{minimumFractionDigits:d,maximumFractionDigits:d})
 function draw(){
  let w=svg.clientWidth,h=svg.clientHeight
  if(!w)return
  by('previous-note').hidden=!compare.checked
  const key=measure.value,cash=!['orders','units'].includes(key)
  const value=r=>key==='net'?r.gross-r.refunds:key==='profit'?r.gross-r.cost:r[key]
  const fmt=v=>number(v,cash?2:0)+(cash?' ₽':'')
  const bounds=(p,j)=>p.bounds[j][0]===p.bounds[j][1]?p.bounds[j][0]:p.bounds[j].join(' — ')
  const series=[0,1].map(j=>points.map(p=>value(p.values[j])))
  const values=compare.checked?series.flat():series[0],max=Math.max(1,...values),min=Math.min(0,...values)
  const rough=(max-min)/4,base=10**Math.floor(Math.log10(rough))
  const tick=Math.max(1,base*[1,2,2.5,5,10].find(i=>i*base>=rough))
  const hi=Math.ceil(max/tick),lo=Math.floor(min/tick)
  const axis=v=>number(v,v%1?1:0)+(cash?' ₽':'')
  const left=Math.max(axis(hi*tick).length,axis(lo*tick).length)*6.8+10,right=w-15,bottom=h-36
  const x=i=>left+(right-left)*i/Math.max(1,points.length-1)
  const y=v=>bottom-(bottom-18)*(v/tick-lo)/(hi-lo)
  svg.replaceChildren();hint.hidden=true
  function add(tag,attrs,label){
   const el=document.createElementNS('http://www.w3.org/2000/svg',tag)
   for(const [k,v] of Object.entries(attrs))el.setAttribute(k,v)
   if(label!==undefined)el.textContent=label
   svg.append(el);return el
  }
  const text={fill:'#b3c5da','font-size':11}
  for(let i=lo;i<=hi;i++){
   const Y=y(i*tick)
   add('line',{x1:left,x2:right,y1:Y,y2:Y,stroke:i===0?'#425370':'#263143'})
   add('text',{...text,x:left-8,y:Y+4,'text-anchor':'end'},axis(i*tick))
  }
  const n=points.length,skip=Math.max(1,Math.ceil(n*96/Math.max(1,right-left)))
  for(let i=0;i<n;i+=skip)add('text',{...text,x:x(i),y:h-12,'text-anchor':x(i)>w-40?'end':'middle'},points[i].label)
  const line=a=>a.map((v,i)=>(i?'L':'M')+x(i)+' '+y(v)).join(' ')
  add('path',{d:line(series[0])+' L'+right+' '+y(0)+' L'+left+' '+y(0)+' Z',fill:'#3b82f625'})
  for(const j of compare.checked?[1,0]:[0]){
   const stroke=j?'#aab9cf':'#438dff'
   add('path',{d:line(series[j]),fill:'none',stroke,'stroke-width':j?1.6:2.4,'stroke-dasharray':j?'5 5':'none','stroke-linejoin':'round'})
   if(!j&&n<85)series[j].forEach((v,i)=>add('circle',{cx:x(i),cy:y(v),r:3,stroke,fill:'#142847','stroke-width':1.8}))
  }
  const guide=add('line',{y1:10,y2:bottom,stroke:'#89a1be','stroke-dasharray':'3 4',visibility:'hidden'})
  function show(i){
   const X=x(i),p=points[i]
   guide.setAttribute('visibility','visible');guide.setAttribute('x1',X);guide.setAttribute('x2',X)
   hint.textContent=bounds(p,0)+'\n'+fmt(series[0][i])+(compare.checked?'\nРанее · '+bounds(p,1)+'\n'+fmt(series[1][i]):'')
   hint.hidden=false
   hint.style.left=Math.max(0,Math.min(w-hint.offsetWidth,X>w/2?X-hint.offsetWidth-12:X+12))+'px'
   hint.style.top='12px'
  }
  svg.onpointermove=svg.onpointerdown=e=>{
   const dx=e.clientX-svg.getBoundingClientRect().left-left
   show(Math.max(0,Math.min(n-1,Math.round(dx*(n-1)/(right-left)))))
  }
  svg.onpointerleave=()=>{hint.hidden=true;guide.setAttribute('visibility','hidden')}
  const tbody=by('point-rows');tbody.replaceChildren()
  points.forEach((p,i)=>{
   const tr=tbody.insertRow(),a=series[0][i],b=series[1][i]
   for(const v of [bounds(p,0),fmt(a),bounds(p,1),fmt(b),fmt(a-b)])tr.insertCell().textContent=v
  })
 }
 measure.onchange=compare.onchange=draw
 new ResizeObserver(draw).observe(svg)
 draw()
})()

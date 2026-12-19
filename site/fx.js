/* One effect per page. <section class="stage" data-fx="name" data-x="focal x %"> with an <img>, and .ctl for its message and button. */
{
const still=matchMedia('(prefers-reduced-motion:reduce)').matches,TAU=Math.PI*2,rnd=(a,b)=>a+Math.random()*(b-a);
const load=s=>new Promise((r,j)=>{const i=new Image;i.onload=()=>r(i);i.onerror=j;i.src=s});
const mk=(w,h)=>{const c=document.createElement('canvas');c.width=Math.max(1,w);c.height=Math.max(1,h);return[c,c.getContext('2d')]};
function cover(c,im,W,H,fx=.5,z=1,px=0,py=0){const s=Math.max(W/im.width,H/im.height)*z,w=im.width*s,h=im.height*s,x=(W-w)*fx+px,y=(H-h)*.5+py;c.drawImage(im,x,y,w,h);return{x,y,s}}
/* moving pests: the body is cut from a photograph, legs and feelers are animated */
const BUG={
 termite:{src:'bug-termite',w:300,h:130,k:.8,legs:{x:[175,150,128],y:14,l:34,m:46,w:6,c:'#c98a45'},ant:[262,16,60,'#b5713a',3],v:46},
 ant:{src:'bug-ant',w:300,h:110,k:.8,legs:{x:[178,155,132],y:12,l:50,m:72,w:5,c:'#4a2c14'},ant:[268,14,62,'#4a2c14',4],v:80},
 bedbug:{src:'bug-bedbug',w:230,h:250,k:.62,legs:{x:[178,158,136],y:62,l:46,m:56,w:9,c:'#8a5410'},ant:[208,12,54,'#8a5410',5],v:38},
 silverfish:{src:'bug-silverfish',w:300,h:70,k:1,sy:1.5,legs:{x:[225,190,160],y:16,l:16,m:22,w:3,c:'#8d8472'},ant:[285,8,90,'#8d7c5c',2.4],tail:1,v:120},
 roach:{src:'roach',w:450,h:320,k:.62,v:60}},F=12,done={};
function legset(c,o,t){c.lineCap='round';c.lineJoin='round';c.strokeStyle=o.c;for(const s of[-1,1])for(let i=0;i<3;i++){const a=s*([.8,1.5,2.25][i]+Math.sin(t+((i+(s>0))%2)*Math.PI)*.24),b=a+s*[-.55,.3,.5][i],k=[.85,.95,1.2][i],x=o.x[i],y=s*o.y,kx=x+Math.cos(a)*o.l*k,ky=y+Math.sin(a)*o.l*k;c.lineWidth=o.w;c.beginPath();c.moveTo(x,y);c.lineTo(kx,ky);c.stroke();c.lineWidth=o.w*.55;c.beginPath();c.moveTo(kx,ky);c.lineTo(kx+Math.cos(b)*o.m*k,ky+Math.sin(b)*o.m*k);c.stroke()}}
async function frames(n){if(done[n])return done[n];const d=BUG[n],im=await load(`img/${d.src}.webp`),P=90,w=d.w+P*2,h=d.h+P*2,fr=[];
 for(let f=0;f<F;f++){const t=f/F*TAU,[k,c]=mk(w,h);if(n==='roach'){for(let y=0;y<d.h;y+=2){const q=Math.abs(y/d.h-.5),o=Math.max(0,Math.min(1,(q-.1)/.26));c.drawImage(im,0,y*2,900,4,P+Math.sin(t+(y<d.h/2?0:Math.PI))*24*o*o,P+y,d.w,2)}}
  else{c.translate(P,P+d.h/2);legset(c,d.legs,t);const[ax,ay,al,ac,aw]=d.ant;c.strokeStyle=ac;c.lineWidth=aw;for(const s of[-1,1]){const g=Math.sin(t+s)*.12;c.beginPath();c.moveTo(ax,s*ay);c.quadraticCurveTo(ax+al*.5,s*(ay+al*(.25+g)),ax+al,s*(ay+al*(.55+g)));c.stroke()}if(d.tail)for(const s of[-1,0,1]){c.beginPath();c.moveTo(14,s*4);c.lineTo(-70,s*46);c.stroke()}const z=d.sy||1;c.drawImage(im,0,-d.h/2*z,d.w,d.h*z)}fr.push(k)}
 const[sh,sc]=mk(w/4,h/4);sc.drawImage(fr[0],0,0,w/4,h/4);sc.globalCompositeOperation='source-in';sc.fillStyle='#000';sc.fillRect(0,0,w,h);return done[n]={fr,sh,w,h,d}}
/* len = length on screen in px */
function put(c,A,x,y,a,len,t,al=1,sh=.38){const s=len/A.d.w;c.save();c.translate(x,y);if(sh){c.save();c.globalAlpha=al*sh;c.translate(len*.04,len*.08);c.rotate(a);c.scale(s,s);c.drawImage(A.sh,-A.w/2,-A.h/2,A.w,A.h);c.restore()}c.globalAlpha=al;c.rotate(a);c.scale(s,s);c.drawImage(A.fr[(Math.floor(t)%F+F)%F],-A.w/2,-A.h/2);c.restore()}
const face=(b,to,k)=>b.a+=Math.atan2(Math.sin(to-b.a),Math.cos(to-b.a))*Math.min(1,k);
/* wander, flee from (px,py), stay in a box */
function crawl(b,dt,o){const v0=o.v;let v=v0*(Math.sin(b.t*.02+b.s*70)>-.55?1:.12);b.run=Math.max(0,(b.run||0)-dt*1.4);if(o.p&&Math.hypot(b.x-o.p.x,b.y-o.p.y)<o.r){b.run=1;face(b,Math.atan2(b.y-o.p.y,b.x-o.p.x),dt*10)}else if(b.x<o.x0||b.x>o.x1||b.y<o.y0||b.y>o.y1)face(b,Math.atan2((o.y0+o.y1)/2-b.y,(o.x0+o.x1)/2-b.x),dt*5);else b.a+=Math.sin(b.t*.05+b.s*90)*dt*2.2;v+=b.run*v0*(o.f||5);b.x+=Math.cos(b.a)*v*dt;b.y+=Math.sin(b.a)*v*dt;b.t+=v*dt*(26/o.len)}
/* keep crawling pests from piling on top of each other */
function apart(B,d,dt){for(let i=0;i<B.length;i++)for(let j=i+1;j<B.length;j++){const a=B[i],b=B[j],x=a.x-b.x,y=a.y-b.y,q=Math.hypot(x,y)||1;if(q<d){const f=(d-q)*dt*3/q;a.x+=x*f;a.y+=y*f;b.x-=x*f;b.y-=y*f}}}
/* side-on photo of a flying insect: wings blur in the air, fold when it lands */
function flyer(c,im,x,y,l,vx,tilt,air,wx=-.1,wy=-.16,flat){const h=l*im.height/im.width;c.save();c.translate(x,y);if(!air&&!flat){c.save();c.globalAlpha*=.35;c.fillStyle='#000';c.beginPath();c.ellipse(l*.04,h*.44,l*.36,h*.1,0,0,TAU);c.fill();c.restore()}c.scale(vx<0?-1:1,1);c.rotate(tilt);c.drawImage(im,-l/2,-h/2,l,h);if(air){c.fillStyle='#ffffff5c';for(const k of[0,1]){c.beginPath();c.ellipse(l*wx-k*l*.06,h*wy-l*.16,l*.11,l*(.1+Math.random()*.2),-.5-k*.35,0,TAU);c.fill()}}c.restore()}
/* a photographed rat: the feet shuffle and the body rocks as it runs */
function ratSet(im){return Array.from({length:10},(_,i)=>{const t=i/10*TAU,w=im.width,h=im.height,[k,c]=mk(w+40,h+20),cutY=Math.round(h*.8);c.translate(20,10);c.drawImage(im,0,0,w,cutY,0,Math.sin(t*2)*h*.012,w,cutY+1);for(let y=cutY;y<h;y+=2){const q=(y-cutY)/(h-cutY);for(const[a,b,p]of[[0,.52,0],[.52,.8,Math.PI],[.8,1,-9]])c.drawImage(im,a*w,y,(b-a)*w,2,a*w+(p===-9?0:Math.sin(t+p)*w*.05*q),y-(p===-9?0:Math.max(0,Math.cos(t+p))*h*.05*q),(b-a)*w,2)}return k})}
function putRat(c,F2,x,y,d,l,t,mv=1){const k=F2[(Math.floor(t/TAU*10)%10+10)%10],s=l/k.width;c.save();c.translate(x,y);c.save();c.globalAlpha*=.42;const g=c.createRadialGradient(0,0,0,0,0,l*.42);g.addColorStop(0,'#000');g.addColorStop(1,'#0000');c.fillStyle=g;c.scale(1,.16);c.fillRect(-l/2,-l/2,l,l);c.restore();c.scale(d*s,s);c.rotate(Math.sin(t)*.025*mv);c.imageSmoothingQuality='high';c.drawImage(k,-k.width/2,-k.height+14);c.restore()}
const FX={
 /* termites: they eat the wood away; treatment stops them and the wood closes */
 async eat(S){const wood=await load('img/wood.webp'),A=await frames('termite');let top,tc,edge,ec,ants,treat=false,heal=0,eaten=0,goal=0;
  const bite=(x,y,r)=>{tc.globalCompositeOperation='source-atop';tc.fillStyle='#2a140855';tc.beginPath();tc.arc(x,y,r+4,0,TAU);tc.fill();tc.globalCompositeOperation='destination-out';tc.fillStyle='#000';tc.beginPath();for(let i=0;i<9;i++){const a=i/9*TAU,q=r*rnd(.75,1.15);tc.lineTo(x+Math.cos(a)*q,y+Math.sin(a)*q)}tc.fill();eaten+=r*r*.35};
  S.size=()=>{[top,tc]=mk(S.W,S.H);cover(tc,wood,S.W,S.H);tc.globalCompositeOperation='multiply';tc.fillStyle='#b9713c';tc.fillRect(0,0,S.W,S.H);tc.globalCompositeOperation='source-over';const g=tc.createLinearGradient(0,0,0,S.H);g.addColorStop(0,'#fff3');g.addColorStop(.4,'#fff0');g.addColorStop(1,'#0005');tc.fillStyle=g;tc.fillRect(0,0,S.W,S.H);
   eaten=0;ants=Array.from({length:S.W<700?12:26},(_,i)=>({x:S.W*(i%3?rnd(.06,.94):S.fx+rnd(-.1,.1)),y:S.H*rnd(.12,.88),a:rnd(0,TAU),s:Math.random(),t:i*4,o:1,r:rnd(5,9)*(S.W<700?.8:1.2)}));const c=S.W<700?.55:S.fx;for(let i=0;i<60;i++){const a=rnd(0,TAU),q=rnd(0,1);bite(S.W*c+Math.cos(a)*q*S.W*.12,S.H*.48+Math.sin(a)*q*S.H*.3,rnd(14,34))}};
  S.btn.onclick=()=>{treat=!treat;S.btn.textContent=treat?'Let them back in':'Treat the wood';if(!treat)S.size()};
  S.draw=(c,dt)=>{cover(c,S.img,S.W,S.H,S.fx);
   const len=S.W<700?46:74;if(!treat)apart(ants,len*.7,dt);for(const b of ants){if(!treat){b.o=1;crawl(b,dt,{v:34,len,x0:30,x1:S.W-30,y0:30,y1:S.H-30,p:S.p.in?S.p:null,r:80,f:3});if(dt&&Math.random()<.5)bite(b.x-Math.cos(b.a)*len*.3,b.y-Math.sin(b.a)*len*.3,b.r*rnd(.6,1.3))}else b.o=Math.max(0,b.o-dt*(.6+b.s))}if(!treat&&S.p.in)bite(S.p.x,S.p.y,20)
   c.save();c.shadowColor='#000b';c.shadowBlur=14;c.shadowOffsetY=5;c.drawImage(top,0,0,S.W,S.H);c.restore();
   if(treat){heal=Math.min(1,heal+dt*.9)}else heal=Math.max(0,heal-dt*3);
   if(heal){c.globalAlpha=heal;if(!edge||edge.width!==top.width){[edge,ec]=mk(S.W,S.H);cover(ec,wood,S.W,S.H);ec.globalCompositeOperation='multiply';ec.fillStyle='#b9713c';ec.fillRect(0,0,S.W,S.H)}c.drawImage(edge,0,0,S.W,S.H);c.globalAlpha=1}
   for(const b of ants)if(b.o>0)put(c,A,b.x,b.y,b.a,len*(.85+b.s*.35),b.t,b.o);S.say(treat?'Colony treated':'They eat while you read this')}},
 /* cockroaches: place gel bait; they feed and go down, as in a real gel treatment */
 async gel(S){const im=await load('img/roach.webp'),N=8,w=450,h=320,fr=[];for(let f=0;f<N;f++){const[k,c]=mk(w,h);for(let y=0;y<h;y+=2){const d=Math.abs(y/h-.5),o=Math.max(0,Math.min(1,(d-.1)/.26));c.drawImage(im,0,y*2,900,4,Math.sin(f/N*TAU+(y<h/2?0:Math.PI))*24*o*o,y,w,2)}fr.push(k)}
  const[sh,sc]=mk(w,h);sc.filter='blur(6px)';sc.drawImage(im,0,0,w,h);sc.globalCompositeOperation='source-in';sc.fillStyle='#000';sc.fillRect(0,0,w,h);let bugs=[],dots=[],used=false;
  const fill=()=>{dots=[];bugs=Array.from({length:S.W<700?7:13},(_,i)=>({x:S.W*((i*.618+.1)%1),y:S.H*((i*.381+.2)%1),a:i*2,s:(S.W<700?.28:.42)*rnd(.85,1.2),t:i,full:0,dead:0}))};S.size=fill;S.btn.onclick=fill;
  S.tap=p=>{used=true;dots.push({x:p.x,y:p.y});if(dots.length>6)dots.shift()};
  S.draw=(c,dt)=>{const g=c.createLinearGradient(0,0,S.W,S.H);g.addColorStop(0,'#f4f3f1');g.addColorStop(.6,'#e2e1df');g.addColorStop(1,'#cfcecb');c.fillStyle=g;c.fillRect(0,0,S.W,S.H);
   for(const d of dots){c.fillStyle='#0003';c.beginPath();c.ellipse(d.x+2,d.y+4,11,7,0,0,TAU);c.fill();const q=c.createRadialGradient(d.x-3,d.y-4,1,d.x,d.y,10);q.addColorStop(0,'#fff6dc');q.addColorStop(.35,'#d99a3a');q.addColorStop(1,'#8a4d12');c.fillStyle=q;c.beginPath();c.arc(d.x,d.y,9,0,TAU);c.fill()}
   let left=0;for(const b of bugs){if(b.dead>=1)continue;if(!b.dead)left++;let v=42,to=null;
    if(b.full>1){b.dead=Math.min(1,b.dead+dt*.3);v=0}
    else if(dots.length){let best=1e9,n;for(const d of dots){const q=Math.hypot(d.x-b.x,d.y-b.y);if(q<best){best=q;n=d}}to=Math.atan2(n.y-b.y,n.x-b.x);v=170;if(best<b.s*150){v=0;b.full+=dt*.5}}
    else if(S.p.in&&Math.hypot(b.x-S.p.x,b.y-S.p.y)<170){to=Math.atan2(b.y-S.p.y,b.x-S.p.x);v=420}
    if(to==null){b.a+=Math.sin(b.t*.3+b.s*60)*dt*1.6;if(b.x<40||b.x>S.W-40||b.y<40||b.y>S.H-40)to=Math.atan2(S.H/2-b.y,S.W/2-b.x)}
    if(to!=null)b.a+=Math.atan2(Math.sin(to-b.a),Math.cos(to-b.a))*Math.min(1,dt*7);
    b.x+=Math.cos(b.a)*v*dt;b.y+=Math.sin(b.a)*v*dt;b.t+=dt*v*.06;if(!b.dead)for(const o of bugs)if(o!==b&&!o.dead){const ex=b.x-o.x,ey=b.y-o.y,q=Math.hypot(ex,ey)||1,r=(b.s+o.s)*95;if(q<r){b.x+=ex/q*(r-q)*dt*5;b.y+=ey/q*(r-q)*dt*5}}b.x=Math.max(-40,Math.min(S.W+40,b.x));b.y=Math.max(-40,Math.min(S.H+40,b.y));
    c.save();c.globalAlpha=(1-b.dead)*.3;c.translate(b.x+6,b.y+10);c.rotate(b.a);c.scale(b.s,b.s);c.drawImage(sh,-w/2,-h/2);c.restore();c.save();c.globalAlpha=1-b.dead;c.translate(b.x,b.y);c.rotate(b.a);c.scale(b.s,b.s);c.drawImage(fr[Math.floor(b.t)%N],-w/2,-h/2);c.restore()}
   S.say(!left?'All clear. Gel reaches the ones you never see.':used&&dots.length?`${left} still active`:'Tap anywhere to place a dot of bait gel')}},
 /* rats: night camera */
 async cctv(S){const night=await load('img/office-night.webp');let day=false,k=0,px=0,rats=[];const nightR=ratSet(await load('img/bug-rat-night.webp')),dayR=ratSet(await load('img/bug-rat.webp'));const[nz,nc]=mk(220,220),id=nc.createImageData(220,220);for(let i=0;i<id.data.length;i+=4){id.data[i]=id.data[i+1]=id.data[i+2]=Math.random()*255;id.data[i+3]=34}nc.putImageData(id,0,0);
  /* runs: along the floor near and far, and along the table top */
  const run=(i)=>{const L=[[.93,1,.0],[.8,.62,.0],[.555,.4,1],[.87,.8,0],[.97,1.15,0],[.555,.36,1]][i%6],d=i%2?-1:1;return{i,y:L[0],z:L[1],tab:L[2],d,x:L[2]?(d>0?.27:.79):(d>0?-.1:1.1),t:rnd(0,9),v:rnd(.11,.2),hold:rnd(0,.9)}};
  S.size=()=>{rats=Array.from({length:S.W<700?6:10},(_,i)=>{const r=run(i);r.hold=0;r.fresh=1;return r})};
  S.btn.onclick=()=>{day=!day;S.btn.textContent=day?'Back to night camera':'Turn on the light'};
  S.draw=(c,dt,now)=>{const tx=S.p.in?(.5-S.p.x/S.W)*S.W*.06:Math.sin(now/2600)*S.W*.02;px+=(tx-px)*Math.min(1,dt*4);k+=((day?1:0)-k)*Math.min(1,dt*6);const m=cover(c,night,S.W,S.H,S.fx,1.08,px,0),iw=night.width*m.s,ih=night.height*m.s;if(k>.01){c.globalAlpha=k;cover(c,S.img,S.W,S.H,S.fx,1.08,px,0);c.globalAlpha=1}
   const v0=-m.x/iw,v1=(S.W-m.x)/iw,lo=q=>q.tab?Math.max(.25,v0-.1):v0-.12,hi=q=>q.tab?Math.min(.81,v1+.1):v1+.12;let near=null,nd=1e9;for(const r of rats){if(r.fresh){r.fresh=0;r.x=rnd(Math.max(lo(r),v0+.02),Math.min(hi(r),v1-.02))}if(r.hold>0){r.hold-=dt;if(r.hold>0&&(r.x<v0||r.x>v1))continue}let v=r.hold>0?0:r.v*(day?5:1);const X=m.x+r.x*iw,Y=m.y+r.y*ih;if(!day&&S.p.in&&Math.hypot(X-S.p.x,Y-S.p.y)<130)v*=3.2;else if(!day&&Math.random()<dt*.3)r.hold=rnd(.2,.7);r.x+=r.d*v*dt;r.t+=v*dt*150;const out=r.x<lo(r)||r.x>hi(r);if(out){if(day){r.gone=1}else{Object.assign(r,run(Math.random()*6|0),{i:r.i});r.x=r.d>0?lo(r)+.01:hi(r)-.01}}if(!day)r.gone=0;if(r.gone||(day&&r.tab&&out))continue;const len=ih*.36*r.z;c.globalAlpha=1;putRat(c,k>.5?dayR:nightR,X,Y,r.d,len,r.t*.75,v?1:0);const q=S.p.in?Math.hypot(X-S.p.x,Y-S.p.y):Math.abs(r.x-.5)*S.W;if(q<nd&&X>30&&X<S.W-30){nd=q;near=[X,Y-len*.18,len]}}c.globalAlpha=1;
   const n=1-k;if(n>.02){c.globalAlpha=n;const ox=still?0:rnd(-220,0),oy=still?0:rnd(-220,0);for(let x=ox;x<S.W;x+=220)for(let y=oy;y<S.H;y+=220)c.drawImage(nz,x,y);c.fillStyle='#0002';for(let y=0;y<S.H;y+=4)c.fillRect(0,y,S.W,1);
    const v=c.createRadialGradient(S.W/2,S.H/2,S.H*.35,S.W/2,S.H/2,S.W*.62);v.addColorStop(0,'#0000');v.addColorStop(1,'#000b');c.fillStyle=v;c.fillRect(0,0,S.W,S.H);
    if(near){const[bx,by,q]=near,bw=q*.95,bh=q*.42,l=q*.16;c.strokeStyle='#ff5a36';c.lineWidth=2.5;c.beginPath();for(const[i,j]of[[-1,-1],[1,-1],[-1,1],[1,1]]){const x=bx+bw*i,y=by+bh*j;c.moveTo(x-l*i,y);c.lineTo(x,y);c.lineTo(x,y-l*j)}c.stroke()}
    c.font='600 16px ui-monospace,Menlo,Consolas,monospace';c.fillStyle='#fff';const s=Math.floor(now/1000)%60,G=Math.max(20,S.W*.04);c.fillText('02:47:'+String(s).padStart(2,'0')+'  OFFICE',G+22,36);if(still||now%1200<700){c.fillStyle='#ff3b1f';c.beginPath();c.arc(G+6,31,6,0,TAU);c.fill()}c.globalAlpha=1}
   S.say(day?'By morning, nobody knows':'Motion detected')}},
 /* bed bugs: pull back the sheet */
 async sheet(S){const el=S.el.querySelector('.sheet'),r=S.el.querySelector('input'),h=S.el.querySelector('.pull'),A=await frames('bedbug');let v=96,t=96,touched=false,bed,B=[];const set=()=>{el.style.transform=`translateX(${v-100}%) skewX(${(t-v)*.12}deg)`;h.style.left=v+'%'};
  r.oninput=()=>{touched=true;t=+r.value;if(still){v=t;set()}};set();setTimeout(()=>{if(!touched){t=S.W<700?26:30;r.value=t;if(still){v=t;set()}}},700);
  S.size=()=>{let c;[bed,c]=mk(S.W,S.H);c.fillStyle='#e9dfcd';c.fillRect(0,0,S.W,S.H);const q=S.W<700?110:170;for(let y=-q;y<S.H+q;y+=q/2)for(let x=-q+((Math.round(y/(q/2))&1)?q/2:0);x<S.W+q;x+=q){const g=c.createRadialGradient(x-q*.08,y-q*.1,0,x,y,q*.52);g.addColorStop(0,'#fffaf0');g.addColorStop(.6,'#f0e6d5');g.addColorStop(1,'#b9a88c');c.fillStyle=g;c.beginPath();c.moveTo(x,y-q/2);c.quadraticCurveTo(x+q*.22,y-q*.22,x+q/2,y);c.quadraticCurveTo(x+q*.22,y+q*.22,x,y+q/2);c.quadraticCurveTo(x-q*.22,y+q*.22,x-q/2,y);c.quadraticCurveTo(x-q*.22,y-q*.22,x,y-q/2);c.fill();c.fillStyle='#8d7a5e';c.beginPath();c.arc(x,y-q/2,q*.025,0,TAU);c.fill()}
   c.fillStyle='#00000009';for(let y=0;y<S.H;y+=3)c.fillRect(0,y,S.W,1);for(let x=0;x<S.W;x+=3)c.fillRect(x,0,1,S.H);for(let i=0;i<S.W/7;i++){c.fillStyle=`rgba(62,22,8,${rnd(.15,.6)})`;const x=S.W*(.62+rnd(-.3,.3)*Math.random()),y=S.H*rnd(.1,.9);c.beginPath();c.ellipse(x,y,rnd(.8,3.2),rnd(.8,2.4),rnd(0,3),0,TAU);c.fill()}
   B=Array.from({length:S.W<700?16:34},(_,i)=>({x:S.W*rnd(.05,.97),y:S.H*rnd(.08,.92),a:rnd(0,TAU),s:Math.random(),t:i*3}))};
  S.draw=(c,dt)=>{if(Math.abs(t-v)>.02){v+=(t-v)*Math.min(1,dt*(touched?14:2.6));set()}c.drawImage(bed,0,0,S.W,S.H);const len=S.W<700?34:52,ex=S.W*v/100;apart(B,len*.85,dt);
   for(const b of B){crawl(b,dt,{v:26,len,x0:20,x1:S.W-20,y0:20,y1:S.H-20,p:S.p.in?S.p:null,r:110,f:6});if(b.x>ex&&b.x<ex+90&&!b.run)face(b,Math.PI,dt*3);put(c,A,b.x,b.y,b.a,len*(.6+b.s*.6),b.t)}S.say(v>60?'Drag the sheet back':'They run from the light. Move over them.')}},
 /* mosquitoes: fog the area, and when the fog lifts the mosquito is gone */
 async fog(S){const gone=await load('img/mosquito-gone.webp'),mq=await load('img/bug-mosquito.webp');let M=[];const[pf,pc]=mk(256,256);const g=pc.createRadialGradient(128,128,0,128,128,128);g.addColorStop(0,'#ffffff66');g.addColorStop(.5,'#ffffff28');g.addColorStop(1,'#fff0');for(let i=0;i<70;i++){const a=rnd(0,TAU),q=Math.sqrt(Math.random())*86,x=128+Math.cos(a)*q,y=128+Math.sin(a)*q,z=rnd(12,40),h=pc.createRadialGradient(x,y,0,x,y,z);h.addColorStop(0,i%3?'#f4f6f42c':'#c9cfca2e');h.addColorStop(1,'#fff0');pc.fillStyle=h;pc.fillRect(x-z,y-z,z*2,z*2)}let P=[],dose=0,clear=0,lx=0,ly=0;
  const puff=(x,y,n)=>{for(let i=0;i<n;i++)P.push({x:x+rnd(-20,20),y:y+rnd(-20,20),vx:rnd(-40,60),vy:rnd(-34,14),r:rnd(40,90),l:1,k:rnd(.16,.3)});if(P.length>420)P.splice(0,P.length-420)};
  const hatch=()=>{M=Array.from({length:S.W<700?12:26},(_,i)=>({x:rnd(0,S.W),y:rnd(0,S.H*.8),vx:0,vy:0,p:rnd(0,9),s:rnd(.55,1.25),hp:1,dy:0}))};S.size=hatch;S.btn.onclick=()=>{P=[];dose=clear=0;hatch()};S.tap=p=>{puff(p.x,p.y,12);dose+=.08};
  S.draw=(c,dt)=>{if(S.p.in&&Math.hypot(S.p.x-lx,S.p.y-ly)>3&&dt){puff(S.p.x,S.p.y,3);dose+=dt*.55;lx=S.p.x;ly=S.p.y}if(M.length&&M.every(m=>m.hp<=0))clear=Math.min(1,clear+dt*.8);
   cover(c,S.img,S.W,S.H,S.fx);if(clear){c.globalAlpha=clear;cover(c,gone,S.W,S.H,S.fx);c.globalAlpha=1}
   for(const m of M){if(m.hp>0){m.p+=dt*3;const tx=S.p.in?S.p.x:S.W*S.fx,ty=S.p.in?S.p.y:S.H*.45,dx=tx-m.x,dy=ty-m.y,q=Math.hypot(dx,dy)||1,f=q<130?-200:90;m.vx+=(dx/q*f+Math.sin(m.p*1.7+m.s*9)*260+rnd(-300,300))*dt;m.vy+=(dy/q*f+Math.cos(m.p*2.3+m.s*7)*260+rnd(-300,300))*dt;m.vx*=.985;m.vy*=.985;m.x+=m.vx*dt;m.y+=m.vy*dt;if(m.x<0||m.x>S.W)m.vx*=-1;if(m.y<0||m.y>S.H)m.vy*=-1;m.x=Math.max(0,Math.min(S.W,m.x));m.y=Math.max(0,Math.min(S.H,m.y));for(const p of P)if(p.l>.5&&Math.hypot(p.x-m.x,p.y-m.y)<p.r*.6){m.hp-=dt*.22;if(m.hp<=0)break}}else{m.dy+=640*dt;m.y+=m.dy*dt;m.p+=dt*9;if(m.y>S.H+80)continue}
    const l=(S.W<700?66:104)*m.s;c.save();c.translate(m.x,m.y);c.scale(m.vx<0?-1:1,1);c.rotate(m.hp>0?-.35+m.vy*.0008:m.p);c.drawImage(mq,-l/2,-l/2,l,l);if(m.hp>0&&dt){c.fillStyle='#ffffff55';c.beginPath();c.ellipse(-l*.04,-l*.1,l*.2,l*(.03+Math.random()*.07),-.5,0,TAU);c.fill()}c.restore()}
   P=P.filter(p=>(p.l-=dt*p.k)>0);for(const p of P){p.x+=p.vx*dt;p.y+=p.vy*dt;p.vx*=.985;p.vy*=.985;p.r+=dt*48;c.globalAlpha=Math.min(1,p.l*1.3)*(S.W<700?.6:.9);c.save();c.translate(p.x,p.y);c.rotate(p.k*20+p.l*1.2);c.drawImage(pf,-p.r,-p.r,p.r*2,p.r*2);c.restore()}c.globalAlpha=1;
   const L=M.filter(m=>m.hp>0).length;S.say(!L?'All down':dose>.02?`${L} left`:'Move to spray fog')}},
 /* flies: the world through a compound eye */
 async hex(S){const fl=await load('img/bug-fly.webp');let wx=0,wy=0,Z=[];S.size=()=>{Z=Array.from({length:S.W<700?14:28},(_,i)=>({x:rnd(0,S.W),y:rnd(0,S.H),a:rnd(0,TAU),l:rnd(26,58)*(S.W<700?.75:1.1),land:i%3?0:rnd(1,6),vx:0,vy:0}))};S.draw=(c,dt,now)=>{cover(c,S.img,S.W,S.H,S.fx);const x=S.p.in?S.p.x:S.W*(.5+.28*Math.sin(now/2100)),y=S.p.in?S.p.y:S.H*(.48+.2*Math.sin(now/1500));if(!wx){wx=x;wy=y}const k=dt?Math.min(1,dt*8):1;wx+=(x-wx)*k;wy+=(y-wy)*k;
   const R=Math.min(S.W*.36,S.H*.43),a=Math.max(13,R/9),hx=a*Math.sqrt(3),hy=a*1.5,s=Math.max(S.W/S.img.width,S.H/S.img.height),ox=(S.W-S.img.width*s)*S.fx,oy=(S.H-S.img.height*s)/2;
   c.save();c.beginPath();c.arc(wx,wy,R,0,TAU);c.fillStyle='#0d0605';c.shadowColor='#000a';c.shadowBlur=40;c.fill();c.restore();c.save();c.beginPath();c.arc(wx,wy,R,0,TAU);c.clip();
   const n=Math.ceil(R/hy)+1;for(let j=-n;j<=n;j++)for(let i=-n;i<=n;i++){const cx=(i+(j&1)/2)*hx,cy=j*hy,q=Math.hypot(cx,cy)/R;if(q>1.1)continue;const f=1-.22*q*q,X=wx+cx*f,Y=wy+cy*f,r=a*f*.94,v=a*4.2,sx=Math.max(0,Math.min(S.img.width-2*v/s,(wx+cx*.75-v-ox)/s)),sy=Math.max(0,Math.min(S.img.height-2*v/s,(wy+cy*.75-v-oy)/s));
    c.save();c.beginPath();for(let e=0;e<6;e++){const t=e*TAU/6+Math.PI/6;c.lineTo(X+Math.cos(t)*r,Y+Math.sin(t)*r)}c.closePath();c.clip();c.drawImage(S.img,sx,sy,2*v/s,2*v/s,X-r,Y-r,2*r,2*r);c.restore()}
   const g=c.createRadialGradient(wx-R*.35,wy-R*.4,R*.05,wx,wy,R);g.addColorStop(0,'#fff6');g.addColorStop(.35,'#fff0');g.addColorStop(.75,'#2a0a0030');g.addColorStop(1,'#1a0500d0');c.fillStyle=g;c.fillRect(wx-R,wy-R,R*2,R*2);c.restore();for(const z of Z){const near=Math.hypot(z.x-wx,z.y-wy)<R*1.08;if(z.land>0&&!near){z.land-=dt;if(Math.random()<dt)z.a+=rnd(-.8,.8)}else{if(near){z.vx+=(z.x-wx)*dt*9;z.vy+=(z.y-wy)*dt*9;z.land=0}z.vx+=rnd(-2600,2600)*dt;z.vy+=rnd(-2600,2600)*dt;z.vx*=.97;z.vy*=.97;z.x+=z.vx*dt;z.y+=z.vy*dt;z.a=Math.atan2(z.vy,z.vx);if(z.x<0||z.x>S.W)z.vx*=-1;if(z.y<0||z.y>S.H)z.vy*=-1;z.x=Math.max(0,Math.min(S.W,z.x));z.y=Math.max(0,Math.min(S.H,z.y));if(Math.random()<dt*.35)z.land=rnd(.8,4)}flyer(c,fl,z.x,z.y,z.l,z.vx,z.land>0?0:Math.max(-.5,Math.min(.5,z.vy*.0012)),z.land<=0)}S.say('They see you from every side')}},
 /* wood borer: powder keeps falling from the holes */
 async powder(S){const A=await frames('silverfish');let Y=[],P=[],bed,off=false,holes;S.size=()=>{Y=Array.from({length:S.W<700?5:10},(_,i)=>({x:rnd(0,S.W),y:S.H*rnd(.1,.8),a:rnd(0,TAU),s:Math.random(),t:i*3,o:1}));bed=new Float32Array(Math.ceil(S.W/3)+1);P=[];const m=cover(mk(1,1)[1],S.img,S.W,S.H,S.fx);holes=[[640,270],[760,235],[1010,240],[1290,270]].map(([x,y])=>[m.x+x*m.s,m.y+y*m.s]).filter(h=>h[0]>0&&h[0]<S.W);if(still)for(let i=0;i<bed.length;i++)for(const h of holes)bed[i]+=Math.max(0,50-Math.abs(i*3-h[0])*.6)};
  S.btn.onclick=()=>{off=!off;S.btn.textContent=off?'Stop treating':'Treat the wood'};S.tap=p=>{for(let i=0;i<60;i++)P.push(grain(p.x,p.y,90))};
  const tone=['#f2d9a8','#e2bd80','#c99a5b','#f9e9c8'],grain=(x,y,v)=>({x:x+rnd(-5,5),y,vx:rnd(-v,v),vy:rnd(-v*.6,20),r:rnd(.9,2.3),c:tone[Math.random()*4|0]});
  S.draw=(c,dt)=>{cover(c,S.img,S.W,S.H,S.fx);if(!off&&dt){for(const h of holes)for(let i=0;i<3;i++)if(Math.random()<.75)P.push(grain(h[0],h[1],16));if(S.p.in&&Math.random()<.9)P.push(grain(S.p.x,S.p.y,40),grain(S.p.x,S.p.y,40))}
   for(const b of Y){const len=S.W<700?70:118;if(off)b.o=Math.max(0,b.o-dt*(.5+b.s));else{b.o=1;crawl(b,dt,{v:70,len,x0:40,x1:S.W-40,y0:30,y1:S.H*.82,p:S.p.in?S.p:null,r:130,f:5})}if(b.o)put(c,A,b.x,b.y,b.a,len*(.6+b.s*.6),b.t,b.o)}
   P=P.filter(p=>{p.vy+=520*dt;p.x+=p.vx*dt;p.y+=p.vy*dt;const i=Math.max(0,Math.min(bed.length-1,Math.round(p.x/3)));if(p.y>S.H-bed[i]){if(bed[i]<S.H*.3){bed[i]+=1.1;if(i&&bed[i]-bed[i-1]>2)bed[i-1]+=.9,bed[i]-=.9;if(i<bed.length-1&&bed[i]-bed[i+1]>2)bed[i+1]+=.9,bed[i]-=.9}return false}c.fillStyle=p.c;c.fillRect(p.x,p.y,p.r,p.r);return true});
   for(let i=1;i<bed.length-1;i++){const a=(bed[i-1]+bed[i+1])/2;bed[i]+=(a-bed[i])*.12;if(off)bed[i]*=1-dt*1.3}
   const g=c.createLinearGradient(0,S.H*.7,0,S.H);g.addColorStop(0,'#f6e2b8');g.addColorStop(1,'#b98549');c.fillStyle=g;c.shadowColor='#0007';c.shadowBlur=10;c.beginPath();c.moveTo(0,S.H+12);for(let i=0;i<bed.length;i++)c.lineTo(i*3,S.H-bed[i]+(bed[i]<1?12:0));c.lineTo(S.W,S.H+12);c.fill();c.shadowBlur=0;
   S.say(off?'Treated':'That powder is the wood')}},
 /* bees: a live swarm that follows you, then is moved away */
 async swarm(S){const be=await load('img/bug-bee.webp');let B=[],gone=false;S.size=()=>{B=Array.from({length:S.W<700?42:84},()=>({x:rnd(0,S.W),y:rnd(0,S.H),vx:rnd(-90,90),vy:rnd(-90,90),s:rnd(.5,1.35)})).sort((a,b)=>a.s-b.s)};
  S.btn.onclick=()=>{gone=!gone;S.btn.textContent=gone?'Bring them back':'Move the nest';if(!gone)S.size()};
  S.draw=(c,dt,now)=>{cover(c,S.img,S.W,S.H,S.fx);const tx=gone?S.W*1.5:S.p.in?S.p.x:S.W*(.36+.2*Math.sin(now/1900)),ty=gone?-S.H*.8:S.p.in?S.p.y:S.H*(.42+.18*Math.sin(now/1300));
   for(const b of B){const dx=tx-b.x,dy=ty-b.y,q=Math.hypot(dx,dy)||1,o=B[Math.random()*B.length|0],f=q<60?-260:340;b.vx+=(dx/q*f+rnd(-900,900)+(b.x-o.x)*(Math.abs(b.x-o.x)<26?14:0))*dt;b.vy+=(dy/q*f+rnd(-900,900)+(b.y-o.y)*(Math.abs(b.y-o.y)<26?14:0))*dt;const v=Math.hypot(b.vx,b.vy),m=gone?620:270;if(v>m){b.vx*=m/v;b.vy*=m/v}b.x+=b.vx*dt;b.y+=b.vy*dt;
    flyer(c,be,b.x,b.y,(S.W<700?24:34)*b.s*b.s+8,b.vx,Math.max(-.6,Math.min(.6,b.vy*.002*Math.sign(b.vx||1)))-.1,true,.12,-.3)}
   S.say(gone?'Nest moved':'The swarm follows you')}},
 /* pigeons: a bird net with real weight */
 async net(S){let n,m,P,C,up=false,G=[];const build=()=>{const g=S.W<700?26:34;n=Math.ceil(S.W/g)+1;m=Math.ceil(S.H*1.02/g)+1;P=[];C=[];for(let j=0;j<m;j++)for(let i=0;i<n;i++){const x=i*g,y=j*g;P.push({x,y:still?y:y-S.H*1.15,ox:x,oy:still?y:y-S.H*1.15,tx:x,ty:y,pin:j===0||i===0||i===n-1||j===m-1});const k=P.length-1;if(i)C.push([k,k-1,g]);if(j)C.push([k,k-n,g])}};
  const pj=await load('img/bug-pigeon.webp'),flock=()=>{const n=S.W<700?5:11;G=Array.from({length:n},(_,i)=>({x:S.W*((i+.5)/n)+rnd(-20,20),s:rnd(.5,.95),d:i%2?1:-1,u:0,w:rnd(0,1.6),p:rnd(0,9)})).sort((a,b)=>a.s-b.s)};S.size=()=>{build();flock()};S.btn.onclick=()=>{up=!up;S.btn.textContent=up?'Drop the net':'Lift the net'};
  S.draw=(c,dt)=>{cover(c,S.img,S.W,S.H,S.fx);const R=Math.min(150,S.W*.22);for(const g of G){g.w=up?g.w-dt:g.w;const to=up&&g.w<0?1:0;g.u+=(to-g.u)*Math.min(1,dt*(up?3.2:6));g.p+=dt*(2+g.s*2);if(!up)g.w=Math.max(g.w,g.s*1.5);if(g.u<.01)continue;const h=S.H*.86*g.s,w=h*pj.width/pj.height,bob=Math.max(0,Math.sin(g.p))**6*h*.035;c.save();c.translate(g.x,S.H+h*(1-g.u));c.scale(g.d,1);c.rotate(Math.sin(g.p*.5)*.02);c.drawImage(pj,-w/2+bob,-h+bob*.5,w,h+6);c.restore()}
   for(const p of P){if(p.pin){const ty=up?p.ty-S.H*1.2:p.ty;p.y+=(ty-p.y)*Math.min(1,dt*4.5);p.x=p.tx;p.ox=p.x;p.oy=p.y;continue}const vx=(p.x-p.ox)*.975,vy=(p.y-p.oy)*.975;p.ox=p.x;p.oy=p.y;p.x+=vx;p.y+=vy+420*dt*dt;if(S.p.in&&!up){const dx=p.x-S.p.x,dy=p.y-S.p.y,q=Math.hypot(dx,dy)||1;if(q<R){const f=(1-q/R)*460*dt;p.x+=dx/q*f;p.y+=dy/q*f}}}
   for(let k=0;k<4;k++)for(const[a,b,l]of C){const A=P[a],B=P[b],dx=B.x-A.x,dy=B.y-A.y,d=Math.hypot(dx,dy)||1,f=(d-l)/d*.5;if(!A.pin){A.x+=dx*f*(B.pin?2:1);A.y+=dy*f*(B.pin?2:1)}if(!B.pin){B.x-=dx*f*(A.pin?2:1);B.y-=dy*f*(A.pin?2:1)}}
   for(const[o,w,col]of[[2,2.4,'#0006'],[0,1.7,'#f4f0e6']]){c.strokeStyle=col;c.lineWidth=w;c.beginPath();for(const[a,b]of C){c.moveTo(P[a].x+o,P[a].y+o);c.lineTo(P[b].x+o,P[b].y+o)}c.stroke()}
   S.say(up?'No net: they move in':'Net up: they stay out')}},

 /* places: looks clean, until a magnifying glass passes over it */
 async glass(S){const mix=JSON.parse(S.el.dataset.mix),Z=1.25,A={},fl=mix.fly&&await load('img/bug-fly.webp'),mq=mix.mosquito&&await load('img/bug-mosquito.webp'),rt=mix.rat&&ratSet(await load('img/bug-rat.webp'));for(const n in mix)if(BUG[n])A[n]=await frames(n);
  let L=[],safe=false,lx=0,ly=0,R=100,view;const LEN={roach:80,ant:33};
  /* pests are kept in the area around the glass, so it finds some wherever it goes */
  const near=(b,k0,k1)=>{const a=rnd(0,TAU),q=view*rnd(k0,k1);b.x=lx+Math.cos(a)*q;b.y=ly+Math.sin(a)*q;b.a=a+Math.PI+rnd(-.6,.6);b.vx=-Math.cos(a)*60;b.vy=-Math.sin(a)*60};
  const fill=(k0=.1,k1=1.8)=>{L=[];for(const n in mix){const m=Math.max(1,Math.round(mix[n]*(n==='rat'?1:n==='ant'?.75:S.W<700?.8:1.4)));for(let i=0;i<m;i++){const b={n,i,m,s:Math.random(),t:rnd(0,30),d:i%2?1:-1,land:rnd(0,3)};near(b,k0,k1);L.push(b)}}};
  S.size=()=>{R=Math.min(S.W*.34,S.H*.4);view=R/Z;lx=S.W*S.fx;ly=S.H*.45;fill()};
  S.btn.onclick=()=>{safe=!safe;S.btn.textContent=safe?'Without protection':S.el.dataset.on;if(!safe)fill(1.1,1.7)};
  S.draw=(c,dt,now)=>{const tx=S.p.in?S.p.x:S.W*(.5+.27*Math.sin(now/3100)),ty=S.p.in?S.p.y:S.H*(.5+.2*Math.sin(now/2100)),k=dt?Math.min(1,dt*(S.p.in?16:2)):1;lx+=(tx-lx)*k;ly+=(ty-ly)*k;cover(c,S.img,S.W,S.H,S.fx);
   let seen=0;if(!safe){apart(L.filter(b=>b.n==='roach'),80,dt);apart(L.filter(b=>b.n==='ant'),34,dt);apart(L.filter(b=>b.n==='fly'||b.n==='mosquito'),80,dt)};
   c.save();c.beginPath();c.arc(lx,ly,R,0,TAU);c.clip();c.translate(lx,ly);c.scale(Z,Z);c.translate(-lx,-ly);cover(c,S.img,S.W,S.H,S.fx);
   for(const b of L){const q=Math.hypot(b.x-lx,b.y-ly);if(safe){const o=Math.atan2(b.y-ly,b.x-lx);if(q<view*2.4){b.x+=Math.cos(o)*dt*330;b.y+=Math.sin(o)*dt*330;b.a=o;b.vx=Math.cos(o);b.t+=dt*20;b.land=0}if(b.n==='rat')b.d=b.vx<0?-1:1}
    else if(b.n!=='rat'&&q>view*2)near(b,1.15,1.6);if(q<view)seen++;
    if(b.n==='fly'||b.n==='mosquito'){if(!safe){if(b.land>0)b.land-=dt;else{b.vx+=rnd(-1100,1100)*dt+(lx+Math.sin(now/2300*(.6+b.s)+b.s*40)*view*1.1-b.x)*dt*1.2;b.vy+=rnd(-1100,1100)*dt+(ly+Math.cos(now/1900*(.6+b.s)+b.s*70)*view*1.1-b.y)*dt*1.2;b.vx*=.98;b.vy*=.98;b.x+=b.vx*dt;b.y+=b.vy*dt;if(b.n==='fly'&&Math.random()<dt*.5)b.land=rnd(1,4)}}const l=(b.n==='fly'?40:56)*(.75+b.s*.45);if(b.n==='fly')flyer(c,fl,b.x,b.y,l,b.vx,0,b.land<=0,-.1,-.16,true);else flyer(c,mq,b.x,b.y,l,b.vx,-.3,false,0,0,true)}
    else if(b.n==='rat'){const l=R*.72;if(!safe){b.land-=dt;if(b.land<-2.4)b.land=rnd(.4,1.6);if(b.land<0){b.x+=b.d*80*dt;b.t+=dt*9}if(b.x>lx+view*1.9)b.d=-1;if(b.x<lx-view*1.9)b.d=1;b.y=Math.min(S.H-4,ly+view*.8)}putRat(c,rt,b.x,b.y,b.d,l,b.t)}
    else{const len=LEN[b.n]*(.8+b.s*.4);if(!safe){b.w=(b.w||0)*(1-dt*1.5)+rnd(-1,1)*dt*(b.n==='ant'?26:12);b.a+=b.w*dt*3;if(b.stop>0)b.stop-=dt;else{if(Math.random()<dt*.35)b.stop=rnd(.2,1.4);crawl(b,dt,{v:BUG[b.n].v*(.35+b.s*.65),len,x0:-1e5,x1:1e5,y0:-1e5,y1:1e5})}}put(c,A[b.n],b.x,b.y,b.a,len,b.t,1,.4)}}
   c.restore();
   /* the glass: shaded edge, glint, metal rim, handle */
   let g=c.createRadialGradient(lx,ly,R*.72,lx,ly,R);g.addColorStop(0,'#0000');g.addColorStop(1,'#0007');c.fillStyle=g;c.beginPath();c.arc(lx,ly,R,0,TAU);c.fill();
   c.lineCap='round';c.strokeStyle='#ffffff8c';c.lineWidth=R*.035;c.beginPath();c.arc(lx,ly,R*.87,-2.65,-2.05);c.stroke();
   c.save();c.shadowColor='#0009';c.shadowBlur=24;c.shadowOffsetY=10;const w=R*.075;c.translate(lx,ly);c.rotate(.8);g=c.createLinearGradient(0,-w*1.5,0,w*1.5);g.addColorStop(0,'#55504a');g.addColorStop(.35,'#2a2623');g.addColorStop(1,'#0d0c0b');c.fillStyle=g;c.beginPath();c.roundRect(R+w*1.6,-w*1.35,R*.95,w*2.7,w*1.3);c.fill();c.fillStyle='#b9b6b0';c.fillRect(R+w*.5,-w*.8,w*1.6,w*1.6);c.rotate(-.8);g=c.createLinearGradient(-R,-R,R,R);g.addColorStop(0,'#fbfaf7');g.addColorStop(.4,'#8f8c86');g.addColorStop(.6,'#d9d6cf');g.addColorStop(1,'#5b5853');c.strokeStyle=g;c.lineWidth=w;c.beginPath();c.arc(0,0,R+w/2,0,TAU);c.stroke();c.restore();
   S.say(safe?(seen?'Clearing…':'Protected. Look again.'):S.p.in&&seen?S.el.dataset.msg:'Looks clean? Move the glass.')}}
};
for(const el of document.querySelectorAll('.stage[data-fx]'))(async()=>{
 const img=el.querySelector('img'),cv=document.createElement('canvas');await img.decode?.().catch(()=>{});
 const im=await load(img.currentSrc||img.src),msg=el.querySelector('.ctl span'),S={el,cv,img:im,fx:+(el.dataset.x||50)/100,btn:el.querySelector('.ctl button')||{},p:{x:0,y:0,in:false},W:1,H:1,say:t=>{if(msg.textContent!==t)msg.textContent=t},size(){},tap(){}};
 img.after(cv);const c=cv.getContext('2d');let D=1,last=0,vis=false;
 const fit=()=>{const r=el.getBoundingClientRect();if(Math.abs(r.width-S.W)<1&&Math.abs(r.height-S.H)<1)return false;S.W=r.width;S.H=r.height;D=Math.min(devicePixelRatio||1,1.75);cv.width=S.W*D;cv.height=S.H*D;return true};
 fit();await FX[el.dataset.fx](S);S.size();
 const paint=(dt,n)=>{c.setTransform(D,0,0,D,0,0);S.draw(c,dt,n)};
 const at=e=>{const r=el.getBoundingClientRect();S.p.x=e.clientX-r.left;S.p.y=e.clientY-r.top;S.p.in=true};
 let t0;el.addEventListener('pointermove',e=>{at(e);clearTimeout(t0);if(e.pointerType==='touch')t0=setTimeout(()=>S.p.in=false,2500);if(still)paint(.016,0)});
 el.addEventListener('pointerdown',e=>{if(e.target.closest('button'))return;at(e);S.tap(S.p);clearTimeout(t0);if(e.pointerType==='touch')t0=setTimeout(()=>S.p.in=false,2500)});el.addEventListener('pointerleave',e=>{if(e.pointerType!=='touch')S.p.in=false});
 const ro=new ResizeObserver(()=>{if(fit()){S.size();paint(0,0)}});ro.observe(el);
 const io=new IntersectionObserver(e=>vis=e[0].isIntersecting);io.observe(el);paint(0,0);
 if(still){el.addEventListener('click',()=>{for(let i=0;i<60;i++)paint(.03,0)});return}
 requestAnimationFrame(function f(n){const dt=Math.min(.04,(n-last)/1000);last=n;if(vis)paint(dt,n);requestAnimationFrame(f)});
})().catch(e=>console.error(e));

/* certificate tilt */
for(const t of document.querySelectorAll('.tilt')){const f=t.firstElementChild;if(still)continue;t.addEventListener('pointermove',e=>{const r=t.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;f.style.transform=`rotateY(${(x-.5)*26}deg) rotateX(${(.5-y)*20}deg)`;f.style.setProperty('--mx',x*100+'%');f.style.setProperty('--my',y*100+'%')});t.addEventListener('pointerleave',()=>f.style.transform='')}

/* enquiry form: writes the email for the visitor, ready to send */
const form=document.querySelector('#ask');if(form){const out=document.querySelector('#sent'),copy=document.querySelector('#copy'),text=()=>{const d=new FormData(form);return`Name: ${d.get('name')}\nPhone: ${d.get('phone')}\nPlace: ${d.get('place')}\nPest: ${d.get('pest')}\n\n${d.get('msg')||''}`};
 form.onsubmit=e=>{e.preventDefault();const d=new FormData(form);location.href=`mailto:${form.dataset.to}?subject=${encodeURIComponent(`Enquiry: ${d.get('pest')} (${d.get('place')})`)}&body=${encodeURIComponent(text())}`;out.hidden=false;out.focus()};
 copy.onclick=async()=>{try{await navigator.clipboard.writeText(text());copy.textContent='Copied'}catch{copy.textContent='Could not copy'}}}
}

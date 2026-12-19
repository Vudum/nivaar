/* Home: a real floor rendered on the graphics chip, a torch, and cockroaches cut from a photograph. */
{
const $=s=>document.querySelector(s),hero=$('#hero'),cv=hero.querySelector('canvas'),sw=$('#sw'),found=$('#found');
const still=matchMedia('(prefers-reduced-motion:reduce)').matches;
const gl=cv.getContext('webgl',{alpha:false,antialias:false,powerPreference:'high-performance'});
let Q=1,W=1,H=1,D=1,on=false,lum=0,aimed=-1e9,bugs=[],box=[0,0,0,0];const T={x:0,y:0,tx:0,ty:0};
const HEAD=$('#head').textContent,SUB=$('#sub').textContent;
const V='attribute vec2 p;uniform vec2 R;varying vec2 u;void main(){u=(p*.5+.5)*R;u.y=R.y-u.y;gl_Position=vec4(p,0,1);}';
// 1: draw the marble once into a texture (colour + height)
const FLOOR=`precision highp float;varying vec2 u;uniform float S;
float h(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1,0)),f.x),mix(h(i+vec2(0,1)),h(i+vec2(1,1)),f.x),f.y);}
float F(vec2 p){float a=.5,s=0.;for(int i=0;i<6;i++){s+=a*n(p);p=mat2(1.6,1.2,-1.2,1.6)*p+3.1;a*=.5;}return s;}
void main(){vec2 q=u/S,c=floor(q),f=fract(q);float r=h(c+7.);vec2 m=q*1.5+r*40.;if(r>.5)m=m.yx;
 vec2 w=vec2(F(m*1.3),F(m*1.3+9.));float v=pow(1.-abs(2.*F(m*1.1+w*2.2)-1.),13.),v2=pow(1.-abs(2.*F(m*2.7+w*1.6+20.)-1.),18.);
 vec3 col=mix(vec3(.84,.825,.80),vec3(.95,.94,.92),F(m*.9+w));col-=v*vec3(.13,.135,.135);col-=v2*vec3(.05,.052,.05);col*=.95+.09*r;col+=(h(u)-.5)*.018;
 float e=min(min(f.x,1.-f.x),min(f.y,1.-f.y))*S,g=smoothstep(1.2,3.2,e),b=smoothstep(1.,8.,e);
 col=mix(vec3(.60,.58,.55)*(.85+.4*n(u*.4)),col,g);gl_FragColor=vec4(col,.25+.6*b+.03*F(m*6.));}`;
const LIGHT=`precision highp float;uniform vec2 T,R;uniform float r,L;uniform vec4 B;
vec3 light(vec2 p,vec3 N,float gloss){
 vec2 d=T-p;float q=length(d)/r;vec3 l=normalize(vec3(d,r*.95));
 float spot=smoothstep(1.12,.45,q)*(1.+.35*exp(-q*q*7.))+.16*smoothstep(2.6,.7,q);
 vec2 k=max(B.xy-p,p-B.zw);float t=length(max(k,0.));spot*=mix(.42,1.,smoothstep(0.,R.y*.2,t));
 float df=max(dot(N,l),0.),sp=pow(max(dot(N,normalize(l+vec3(0,0,1))),0.),70.)*gloss;
 vec3 night=vec3(1.,.90,.74)*spot*(df*1.06+sp*.5)+vec3(.035,.04,.055);
 vec2 w=mat2(.94,.34,-.5,.9)*(p-vec2(R.x*.98,R.y*.12))/R.y;vec2 a=abs(vec2(w.x+.42,w.y-.42));
 float pane=smoothstep(.40,.36,a.x)*smoothstep(.46,.42,a.y)*smoothstep(.008,.02,abs(a.x-.0))*smoothstep(.008,.02,abs(a.y-.12));
 vec3 day=vec3(.97,.97,.98)*(.90+.12*N.x)+vec3(.22,.17,.08)*pane;
 return mix(night,day,L);}`;
const SCENE=LIGHT+`varying vec2 u;uniform sampler2D A;void main(){vec2 x=1./R,c=vec2(u.x,R.y-u.y)*x;vec4 t=texture2D(A,c);
 float hx=texture2D(A,c+vec2(x.x,0)).a-texture2D(A,c-vec2(x.x,0)).a,hy=texture2D(A,c-vec2(0,x.y)).a-texture2D(A,c+vec2(0,x.y)).a;
 vec3 N=normalize(vec3(-hx*2.6,-hy*2.6,1.));gl_FragColor=vec4(t.rgb*light(u,N,.55),1);}`;
const BV='attribute vec2 p;uniform vec2 R,C;uniform float a,s;varying vec2 u,w;void main(){u=p*.5+.5;vec2 q=p*vec2(450.,320.)*s;w=C+vec2(q.x*cos(a)-q.y*sin(a),q.x*sin(a)+q.y*cos(a));gl_Position=vec4(w/R*vec2(2,-2)+vec2(-1,1),0,1);}';
// legs of the photographed insect move: pixels off the body axis are swept back and forth in alternating waves
const BUG=LIGHT+`varying vec2 u,w;uniform sampler2D A;uniform float t,sh,a;void main(){vec2 c=u;float y=c.y-.5,o=smoothstep(.10,.36,abs(y)),leg=step(c.x,.71);
 c.x+=leg*o*.055*sin(t+c.x*11.+(y>0.?3.14:0.));c.y+=(1.-leg)*smoothstep(.72,1.,c.x)*.05*sin(t*.23+(y>0.?1.:0.));
 vec4 k=texture2D(A,c,sh>.5?3.2:-.4);if(sh>.5){float q=k.a*mix(.62,.38,L);gl_FragColor=vec4(0,0,0,q);return;}
 float b=clamp(y/.1,-1.,1.);vec3 N=normalize(vec3(-sin(a)*b*.6,cos(a)*b*.6,1.));vec3 col=k.rgb*light(w,N,.0)*1.12;gl_FragColor=vec4(col,k.a);}`;
function prog(v,f){const p=gl.createProgram();for(const[t,s]of[[gl.VERTEX_SHADER,v],[gl.FRAGMENT_SHADER,f]]){const x=gl.createShader(t);gl.shaderSource(x,s);gl.compileShader(x);if(!gl.getShaderParameter(x,gl.COMPILE_STATUS))throw Error(gl.getShaderInfoLog(x));gl.attachShader(p,x)}
 gl.bindAttribLocation(p,0,'p');gl.linkProgram(p);const m={};return{p,u:n=>n in m?m[n]:m[n]=gl.getUniformLocation(p,n)}}
let PF,PS,PB,tex,fb,bugTex,ready=false;
if(gl){PF=prog(V,FLOOR);PS=prog(V,SCENE);PB=prog(BV,BUG);
 gl.bindBuffer(gl.ARRAY_BUFFER,gl.createBuffer());gl.bufferData(gl.ARRAY_BUFFER,new Float32Array([-1,-1,1,-1,-1,1,1,1]),gl.STATIC_DRAW);gl.enableVertexAttribArray(0);gl.vertexAttribPointer(0,2,gl.FLOAT,false,0,0);
 tex=gl.createTexture();fb=gl.createFramebuffer();bugTex=gl.createTexture();
 const im=new Image;im.onload=()=>{const c=document.createElement('canvas');c.width=1024;c.height=1024;c.getContext('2d').drawImage(im,0,0,1024,1024);
  gl.bindTexture(gl.TEXTURE_2D,bugTex);gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL,true);gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,c);gl.generateMipmap(gl.TEXTURE_2D);
  gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR_MIPMAP_LINEAR);for(const w of[gl.TEXTURE_WRAP_S,gl.TEXTURE_WRAP_T])gl.texParameteri(gl.TEXTURE_2D,w,gl.CLAMP_TO_EDGE);ready=true;if(still)step(0,0)};im.src=ROACH}
function size(){const r=cv.getBoundingClientRect(),first=!bugs.length;W=r.width;H=r.height;D=Math.min(devicePixelRatio||1,W<700?1.6:1.5)*Q;cv.width=W*D;cv.height=H*D;
 const g=document.createRange();g.selectNodeContents($('#head'));const s=g.getBoundingClientRect(),e=$('.say').getBoundingClientRect();box=[s.left-r.left,s.top-r.top+10,s.right-r.left-20,e.bottom-r.top-60];
 if(gl){gl.bindTexture(gl.TEXTURE_2D,tex);gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,cv.width,cv.height,0,gl.RGBA,gl.UNSIGNED_BYTE,null);for(const[k,v]of[[gl.TEXTURE_MIN_FILTER,gl.LINEAR],[gl.TEXTURE_MAG_FILTER,gl.LINEAR],[gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE],[gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE]])gl.texParameteri(gl.TEXTURE_2D,k,v);
  gl.bindFramebuffer(gl.FRAMEBUFFER,fb);gl.framebufferTexture2D(gl.FRAMEBUFFER,gl.COLOR_ATTACHMENT0,gl.TEXTURE_2D,tex,0);gl.viewport(0,0,cv.width,cv.height);gl.disable(gl.BLEND);gl.useProgram(PF.p);gl.uniform2f(PF.u('R'),W,H);gl.uniform1f(PF.u('S'),W<700?190:330);gl.drawArrays(gl.TRIANGLE_STRIP,0,4);gl.bindFramebuffer(gl.FRAMEBUFFER,null)}
 if(first){const n=W<700?10:18;bugs=Array.from({length:n},(_,i)=>({x:W*(.06+.88*((i*.618+.35)%1)),y:H*(.12+.8*((i*.381+.3)%1)),a:i*2.4,s:(W<700?.17:.25)*(.8+(i*.37%1)*.5),t:i*3,run:0,hold:0,wait:i%5,seen:false}));T.x=T.tx=W*(W<700?.6:.74);T.y=T.ty=H*.64}
 if(still)step(0,0)}
const rad=()=>Math.max(130,Math.min(W,H)*.34);
function aim(e){const r=hero.getBoundingClientRect();T.tx=e.clientX-r.left;T.ty=e.clientY-r.top;aimed=performance.now();if(still){T.x=T.tx;T.y=T.ty;step(0,0)}}
hero.addEventListener('pointermove',aim);hero.addEventListener('pointerdown',aim);
function tell(){const n=bugs.filter(b=>b.seen).length;found.textContent=on?'A clean kitchen. Or is it?':n?`Your torch has caught ${n} of ${bugs.length}`:'Move the torch across the floor'}
sw.onclick=()=>{on=!on;hero.classList.toggle('on',on);sw.setAttribute('aria-pressed',on);sw.lastElementChild.textContent=on?'Turn off the light':'Turn on the light';
 $('#head').textContent=on?'Gone? They are only hiding.':HEAD;$('#sub').textContent=on?'Under the sink, behind the tiles, down the drain. We find where they live and finish it there.':SUB;
 if(!on)bugs.forEach((b,i)=>{b.x=i%2?-60:W+60;b.y=H*(.15+.75*((i*.381+.3)%1));b.a=i%2?0:Math.PI;b.run=.4;b.wait=0});tell();if(still){lum=+on;step(0,0)}};
const turn=(b,to,k)=>{b.a+=Math.atan2(Math.sin(to-b.a),Math.cos(to-b.a))*Math.min(1,k)};
function step(dt,now){
 const r=rad();if(!still&&now-aimed>3200){T.tx=W*(.64+.26*Math.sin(now/2600));T.ty=H*(.62+.24*Math.sin(now/1700))}
 const k=1-Math.exp(-dt*10);T.x+=(T.tx-T.x)*k;T.y+=(T.ty-T.y)*k;lum+=(+on-lum)*(1-Math.exp(-dt*9));let fresh=false;
 for(const b of bugs){const dx=b.x-T.x,dy=b.y-T.y,lit=Math.hypot(dx,dy)<r*.85;
  if(on){b.run=1;b.wait=0;const l=b.x,q=W-b.x,tp=b.y,bt=H-b.y,m=Math.min(l,q,tp,bt);turn(b,m===l?Math.PI:m===q?0:m===tp?-Math.PI/2:Math.PI/2,dt*9)}
  else if(lit){if(!b.seen)b.seen=fresh=true;b.hold+=dt;b.wait=0;if(b.hold>.22+b.s)b.run=1;else if(!b.run)b.wait=.1;turn(b,Math.atan2(dy,dx)+Math.sin(b.t*.11)*.35,dt*(b.run?9:3))}
  else{b.hold=0;b.run=Math.max(0,b.run-dt*1.6);b.wait-=dt;if(b.wait<-2.5-b.s*8)b.wait=.8+(b.t%1.7);
   if(b.x<70||b.x>W-70||b.y<70||b.y>H-70)turn(b,Math.atan2(H/2-b.y,W/2-b.x),dt*5);else b.a+=Math.sin(b.t*.13+b.s*90)*dt*1.5}
  const v=b.wait>0&&!b.run?0:60+b.run*(on?1150:430);b.x+=Math.cos(b.a)*v*dt;b.y+=Math.sin(b.a)*v*dt;b.t+=dt*v*.1;
  for(const o of bugs)if(o!==b&&!on){const ex=b.x-o.x,ey=b.y-o.y,q=Math.hypot(ex,ey)||1,m=(b.s+o.s)*190;if(q<m){b.x+=ex/q*(m-q)*dt*4;b.y+=ey/q*(m-q)*dt*4}}
  if(!on){b.x=Math.max(-90,Math.min(W+90,b.x));b.y=Math.max(-90,Math.min(H+90,b.y))}}
 if(fresh)tell();draw(r)}
function set(P,r){gl.useProgram(P.p);gl.uniform2f(P.u('R'),W,H);gl.uniform2f(P.u('T'),T.x,T.y);gl.uniform1f(P.u('r'),r);gl.uniform1f(P.u('L'),lum);gl.uniform4f(P.u('B'),...box)}
function draw(r){if(!gl)return;gl.viewport(0,0,cv.width,cv.height);gl.disable(gl.BLEND);set(PS,r);gl.bindTexture(gl.TEXTURE_2D,tex);gl.drawArrays(gl.TRIANGLE_STRIP,0,4);if(!ready)return;
 gl.enable(gl.BLEND);gl.blendFunc(gl.ONE,gl.ONE_MINUS_SRC_ALPHA);set(PB,r);gl.bindTexture(gl.TEXTURE_2D,bugTex);
 for(const sh of[1,0]){gl.uniform1f(PB.u('sh'),sh);for(const b of bugs){if(b.x<-200||b.x>W+200||b.y<-200||b.y>H+200)continue;
  let ox=0,oy=0;if(sh){const dx=b.x-T.x,dy=b.y-T.y,q=Math.hypot(dx,dy)||1,l=b.s*Math.min(46,14+q*.12);ox=dx/q*l*(1-lum)-b.s*34*lum;oy=dy/q*l*(1-lum)+b.s*30*lum}
  gl.uniform2f(PB.u('C'),b.x+ox,b.y+oy);gl.uniform1f(PB.u('a'),b.a);gl.uniform1f(PB.u('s'),b.s);gl.uniform1f(PB.u('t'),b.t);gl.drawArrays(gl.TRIANGLE_STRIP,0,4)}}}
let vis=true,last=0,slow=0;const io=new IntersectionObserver(e=>vis=e[0].isIntersecting);io.observe(hero);
const ro=new ResizeObserver(size);ro.observe(hero);size();document.fonts?.ready.then(size);
if(!still)requestAnimationFrame(function f(n){const dt=Math.min(.05,(n-last)/1000);last=n;if(vis){step(dt,n);slow=dt>.026?slow+1:Math.max(0,slow-2);if(slow>40&&Q>.55){Q*=.75;slow=0;size()}}requestAnimationFrame(f)});
}

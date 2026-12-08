import{A as e,C as t,D as n,T as r,b as i,f as a,k as o,n as s,p as c,w as l,y as u}from"./three.module-Cb93mdgW.js";var d=`
uniform float uTime;
varying vec2 vUv; varying vec3 vN; varying vec3 vP;
float wave(vec2 p){ float a=(p.x+1.9)/3.8; return (sin(p.x*1.7-uTime*1.1+p.y*.5)*.10+sin(p.x*3.3-uTime*1.7+p.y*1.3)*.04)*(a*.9+.1); }
void main(){
  vec3 p=position; float z=wave(p.xy); float e=.01;
  float zx=wave(p.xy+vec2(e,0.)); float zy=wave(p.xy+vec2(0.,e));
  vec3 n=normalize(vec3(-(zx-z)/e,-(zy-z)/e,1.)); p.z+=z; vUv=uv;
  vec4 w=modelMatrix*vec4(p,1.); vP=w.xyz; vN=normalize((modelMatrix*vec4(n,0.)).xyz);
  gl_Position=projectionMatrix*viewMatrix*w;
}`,f=`
uniform sampler2D uMask; uniform float uGlow; uniform float uReveal,uCool,uLight,uArc,uZig; uniform vec2 uMouse;
varying vec2 vUv; varying vec3 vN; varying vec3 vP;
float h1(float n){return fract(sin(n)*43758.5453);}
float h2(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);}
float sdStar5(vec2 p,float r,float rf){const vec2 k1=vec2(.809016994375,-.587785252292);const vec2 k2=vec2(-k1.x,k1.y);
p.x=abs(p.x);p-=2.*max(dot(k1,p),0.)*k1;p-=2.*max(dot(k2,p),0.)*k2;p.x=abs(p.x);p.y-=r;vec2 ba=rf*vec2(-k1.y,k1.x)-vec2(0,1);
float h=clamp(dot(p,ba)/dot(ba,ba),0.,r);return length(p-ba*h)*sign(p.y*ba.x-p.x*ba.y);}
void main(){
  vec4 mk=texture2D(uMask,vUv); float ins=mk.r; float bl=mk.g;
  vec2 fu=vec2((vUv.x-.0689)/.8622,(vUv.y-.1021)/.7958);
  vec2 P=vec2(fu.x*1.607,1.-fu.y); float st=floor(P.y*13.); bool dark=mod(st,2.)<.5;
  vec3 base=dark?vec3(.007,.0075,.008):vec3(.36,.375,.39); float metal=dark?.35:.95;
  float fy=fract(P.y*13.); float seamL=smoothstep(0.,.05,min(fy,1.-fy));
  bool canton=P.x<.76&&P.y<7./13.;
  if(canton){ base=vec3(.006,.0065,.007); metal=.35; seamL=1.; float sd=1e3; vec2 g=vec2(P.x/.0633,P.y/.05385);
    for(int i=-1;i<=1;i++){for(int j=-1;j<=1;j++){ vec2 c=floor(g+.5)+vec2(float(i),float(j));
      if(c.x<1.||c.x>11.||c.y<1.||c.y>9.)continue; if(mod(c.x+c.y,2.)>.5)continue;
      vec2 q=P-vec2(c.x*.0633,c.y*.05385); q.y=-q.y; sd=min(sd,sdStar5(q,.0308,.4)); }}
    float s=smoothstep(.002,-.002,sd); base=mix(base,vec3(.62,.63,.64),s); metal=mix(metal,1.,s); seamL*=1.-.6*smoothstep(.006,0.,abs(sd)); }
  float br=h1(floor(vUv.y*900.)+floor(vUv.x*5.)*13.)*.55+h2(floor(vec2(vUv.x*60.,vUv.y*900.)))*.45;
  base*=mix(.92+.12*h2(floor(vUv*1400.)),.88+.2*br,metal); base*=.7+.3*seamL;
  vec3 N=normalize(vN); if(!gl_FrontFacing)N=-N;
  vec3 L=normalize(vec3(uMouse.x*3.,uMouse.y*2.+.6,2.6)-vP); vec3 V=normalize(cameraPosition-vP); vec3 H=normalize(L+V);
  float df=max(dot(N,L),0.); float sp=pow(max(dot(N,H),0.),mix(30.,120.,metal))*mix(.07,1.1,metal); float fr=pow(1.-max(dot(N,V),0.),3.);
  vec3 col=base*(.12+.95*df)+sp*mix(vec3(1.,.93,.85),base*2.+.2,metal*.35)+fr*.06;
  float rim=clamp(ins*(1.-bl)*2.4,0.,1.); col+=rim*(.06+sp*.8)*vec3(.9,.95,1.); col*=uLight;
  float seam=uReveal*1.12-.06; float d=vUv.x-seam;
  vec3 raw=vec3(.010,.011,.012)*(.6+.8*br)+sp*.05*uLight;
  float rev=smoothstep(.004,-.004,d); col=mix(raw,col,rev);
  float bh=clamp(-d/.09,0.,1.); vec3 temper=mix(vec3(1.,.5,.12),vec3(.15,.2,.6),bh); col+=temper*(1.-bh)*rev*.5*(1.-smoothstep(.96,1.,uReveal));
  float g1=exp(-abs(d)*120.)*.5+exp(-length(vec2(d*1.9,vUv.y-uZig))*28.)*2.2; col+=vec3(1.,.45,.12)*g1*uArc;
  float lum=dot(col,vec3(.3,.59,.11)); col=mix(col,vec3(lum)*vec3(.92,.97,1.05),uCool);
  vec3 o=pow(max(col,0.),vec3(.4545));
  float ga=clamp(bl*1.6-ins,0.,1.)*uGlow; vec3 gc=mix(vec3(1.,.5,.15),vec3(.88,.92,1.),clamp(uLight,0.,1.));
  gl_FragColor=vec4(mix(gc,o,ins),max(ins,ga*.65));
}`;function p(p,m,h){let g=Math.min(devicePixelRatio||1,1.75),_=new s({canvas:p,antialias:!0,alpha:!0,powerPreference:`high-performance`});_.setPixelRatio(g),_.outputColorSpace=t;let v=new l,y=new u(32,1,.1,50),b=new n().load(m,()=>h&&h());b.minFilter=a;let x={uTime:{value:0},uReveal:{value:0},uCool:{value:0},uLight:{value:.2},uArc:{value:0},uZig:{value:.5},uGlow:{value:.2},uMask:{value:b},uMouse:{value:new o(.3,.4)}},S=new c(new i(3.8,2.564,180,120),new r({uniforms:x,vertexShader:d,fragmentShader:f,side:2,transparent:!0,depthWrite:!1}));S.rotation.y=-.16,v.add(S);function C(){let e=p.clientWidth,t=p.clientHeight;if(!e||!t)return;_.setSize(e,t,!1),y.aspect=e/t;let n=Math.tan(y.fov*Math.PI/360),r=y.aspect<1.05,i=r?.96:.64,a=r?.36:.55,o=3.8/i/2/(n*y.aspect),s=2.564/a/2/n,c=Math.max(o,s),l=2*c*n,u=-(r?.2:.12)*l;y.position.set(0,u,c),y.lookAt(0,u,0),y.updateProjectionMatrix()}new ResizeObserver(C).observe(p),C();let w=new e;function T(e,t,n){let r=(e+1.9)/3.8;return(Math.sin(e*1.7-n*1.1+t*.5)*.1+Math.sin(e*3.3-n*1.7+t*1.3)*.04)*(r*.9+.1)}function E(e,t,n){let r=(e-.5)*3.8,i=(t-.5)*2.564;return S.updateMatrixWorld(),w.set(r,i,T(r,i,n)).applyMatrix4(S.matrixWorld).project(y),[(w.x+1)/2*p.clientWidth,(1-w.y)/2*p.clientHeight]}return{u:x,mesh:S,cam:y,render:()=>_.render(v,y),project:E,dispose:()=>_.dispose()}}export{p as createForge};
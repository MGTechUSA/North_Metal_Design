/**
 * Forged-steel US flag plate (WebGL). Ported from the approved prototype and
 * upgraded for current three.js. The flag is rendered procedurally (black & white
 * steel), laser-cut to the US silhouette from the brand banner mask.
 */
import { WebGLRenderer, Scene, PerspectiveCamera, Mesh, PlaneGeometry, ShaderMaterial, TextureLoader, Vector2, Vector3, DoubleSide, SRGBColorSpace, LinearFilter } from 'three';

const VS = /* glsl */`
uniform float uTime;
varying vec2 vUv; varying vec3 vN; varying vec3 vP;
float wave(vec2 p){ float a=(p.x+1.9)/3.8; return (sin(p.x*1.7-uTime*1.1+p.y*.5)*.10+sin(p.x*3.3-uTime*1.7+p.y*1.3)*.04)*(a*.9+.1); }
void main(){
  vec3 p=position; float z=wave(p.xy); float e=.01;
  float zx=wave(p.xy+vec2(e,0.)); float zy=wave(p.xy+vec2(0.,e));
  vec3 n=normalize(vec3(-(zx-z)/e,-(zy-z)/e,1.)); p.z+=z; vUv=uv;
  vec4 w=modelMatrix*vec4(p,1.); vP=w.xyz; vN=normalize((modelMatrix*vec4(n,0.)).xyz);
  gl_Position=projectionMatrix*viewMatrix*w;
}`;

const FS = /* glsl */`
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
}`;

export function createForge(canvas, maskUrl, onReady) {
  const DPR = Math.min(devicePixelRatio || 1, 1.75);
  const r = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  r.setPixelRatio(DPR);
  r.outputColorSpace = SRGBColorSpace;
  const sc = new Scene();
  const cam = new PerspectiveCamera(32, 1, 0.1, 50);
  const tex = new TextureLoader().load(maskUrl, () => onReady && onReady());
  tex.minFilter = LinearFilter;
  const u = {
    uTime: { value: 0 }, uReveal: { value: 0 }, uCool: { value: 0 }, uLight: { value: 0.2 }, uArc: { value: 0 },
    uZig: { value: 0.5 }, uGlow: { value: 0.2 }, uMask: { value: tex }, uMouse: { value: new Vector2(0.3, 0.4) },
  };
  const mesh = new Mesh(new PlaneGeometry(3.8, 2.564, 180, 120), new ShaderMaterial({ uniforms: u, vertexShader: VS, fragmentShader: FS, side: DoubleSide, transparent: true, depthWrite: false }));
  mesh.rotation.y = -0.16;
  sc.add(mesh);

  function size() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    r.setSize(w, h, false);
    cam.aspect = w / h;
    const t = Math.tan((cam.fov * Math.PI) / 360);
    const portrait = cam.aspect < 1.05;
    // Plate occupies the upper part of the viewport; copy sits below it.
    const wf = portrait ? 0.96 : 0.64, hf = portrait ? 0.36 : 0.55;
    const dW = 3.8 / wf / 2 / (t * cam.aspect), dH = 2.564 / hf / 2 / t;
    const dist = Math.max(dW, dH);
    const visH = 2 * dist * t;
    const yOff = -(portrait ? 0.2 : 0.12) * visH;
    cam.position.set(0, yOff, dist);
    cam.lookAt(0, yOff, 0);
    cam.updateProjectionMatrix();
  }
  new ResizeObserver(size).observe(canvas);
  size();

  const v = new Vector3();
  function wave(x, y, t) { const a = (x + 1.9) / 3.8; return (Math.sin(x * 1.7 - t * 1.1 + y * 0.5) * 0.1 + Math.sin(x * 3.3 - t * 1.7 + y * 1.3) * 0.04) * (a * 0.9 + 0.1); }
  /** Screen position (CSS px) of a point on the plate given uv. */
  function project(ux, uy, t) {
    const wx = (ux - 0.5) * 3.8, wy = (uy - 0.5) * 2.564;
    mesh.updateMatrixWorld();
    v.set(wx, wy, wave(wx, wy, t)).applyMatrix4(mesh.matrixWorld).project(cam);
    return [((v.x + 1) / 2) * canvas.clientWidth, ((1 - v.y) / 2) * canvas.clientHeight];
  }
  return { u, mesh, cam, render: () => r.render(sc, cam), project, dispose: () => r.dispose() };
}

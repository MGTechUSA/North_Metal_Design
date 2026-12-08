import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, MeshPhysicalMaterial, ExtrudeGeometry, Shape, TorusKnotGeometry, CylinderGeometry,
  CanvasTexture, RepeatWrapping, PMREMGenerator, Color, DirectionalLight, SRGBColorSpace, ACESFilmicToneMapping, Vector2, Path,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

function brushed(kind) {
  const c = document.createElement('canvas');
  c.width = c.height = 512;
  const x = c.getContext('2d');
  x.fillStyle = '#808080'; x.fillRect(0, 0, 512, 512);
  if (kind === 'wood') {
    for (let i = 0; i < 512; i += 2) { x.fillStyle = `rgba(${90 + Math.random() * 40},${60 + Math.random() * 25},${30 + Math.random() * 15},.5)`; x.fillRect(0, i, 512, 1 + Math.random() * 2); }
  } else {
    for (let i = 0; i < 6000; i++) { const y = Math.random() * 512; x.fillStyle = `rgba(${Math.random() < 0.5 ? 255 : 0},${Math.random() < 0.5 ? 255 : 0},${Math.random() < 0.5 ? 255 : 0},${kind === 'black' ? 0.02 : 0.06})`; x.fillRect(0, y, 512, Math.random() * 1.2); }
  }
  const t = new CanvasTexture(c);
  t.wrapS = t.wrapT = RepeatWrapping;
  t.repeat.set(2, 2);
  return t;
}

const PRESETS = {
  steel: { color: 0x6f747b, metalness: 1, roughness: 0.34, rough: 'steel' },
  stainless: { color: 0xc8ccd1, metalness: 1, roughness: 0.18, rough: 'steel' },
  aluminum: { color: 0xd4d8dc, metalness: 1, roughness: 0.42, rough: 'steel' },
  brass: { color: 0xc9a24a, metalness: 1, roughness: 0.26, rough: 'steel' },
  black: { color: 0x141518, metalness: 0.25, roughness: 0.62, clearcoat: 0.25, rough: 'black' },
  wood: { color: 0x9a6a3e, metalness: 0, roughness: 0.68, rough: 'wood' },
};
const LIGHTS = {
  studio: { bg: 0x0b0c0e, key: 0xffffff, k: 2.2, env: 1.0 },
  daylight: { bg: 0x0d1118, key: 0xdfe9ff, k: 2.8, env: 1.3 },
  warm: { bg: 0x120c08, key: 0xffc58a, k: 2.0, env: 0.75 },
};

export function createLab(canvas, state, RM) {
  const r = new WebGLRenderer({ canvas, antialias: true, alpha: true });
  r.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75));
  r.outputColorSpace = SRGBColorSpace;
  r.toneMapping = ACESFilmicToneMapping;
  const sc = new Scene();
  const pm = new PMREMGenerator(r);
  sc.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  const cam = new PerspectiveCamera(30, 1, 0.1, 50);
  cam.position.set(0, 0.3, 8.4);
  const key = new DirectionalLight(0xffffff, 2.2); key.position.set(3, 4, 5); sc.add(key);
  const rim = new DirectionalLight(0xff9a4d, 0.8); rim.position.set(-4, 1, -3); sc.add(rim);

  const textures = { steel: brushed('steel'), black: brushed('black'), wood: brushed('wood') };
  const mat = new MeshPhysicalMaterial({ color: 0x6f747b, metalness: 1, roughness: 0.34 });
  const grp = new Group();
  // Laser-cut plate with a slot pattern.
  const s = new Shape();
  const w = 2.4, h = 1.6, rad = 0.12;
  s.moveTo(-w / 2 + rad, -h / 2); s.lineTo(w / 2 - rad, -h / 2); s.quadraticCurveTo(w / 2, -h / 2, w / 2, -h / 2 + rad);
  s.lineTo(w / 2, h / 2 - rad); s.quadraticCurveTo(w / 2, h / 2, w / 2 - rad, h / 2); s.lineTo(-w / 2 + rad, h / 2);
  s.quadraticCurveTo(-w / 2, h / 2, -w / 2, h / 2 - rad); s.lineTo(-w / 2, -h / 2 + rad); s.quadraticCurveTo(-w / 2, -h / 2, -w / 2 + rad, -h / 2);
  for (let i = 0; i < 7; i++) {
    const p = new Path(); const x = -0.9 + i * 0.3;
    p.moveTo(x - 0.05, -0.55); p.lineTo(x + 0.05, -0.55); p.lineTo(x + 0.05, 0.55); p.lineTo(x - 0.05, 0.55); p.lineTo(x - 0.05, -0.55);
    s.holes.push(p);
  }
  const plate = new Mesh(new ExtrudeGeometry(s, { depth: 0.08, bevelEnabled: true, bevelThickness: 0.02, bevelSize: 0.02, bevelSegments: 3, curveSegments: 16 }), mat);
  plate.position.set(-0.75, 0.15, -0.04);
  plate.rotation.set(-0.1, 0.5, 0.06);
  grp.add(plate);
  const knot = new Mesh(new TorusKnotGeometry(0.55, 0.16, 220, 32, 2, 3), mat);
  knot.position.set(0.85, -0.1, 0.4);
  grp.add(knot);
  const tube = new Mesh(new CylinderGeometry(0.13, 0.13, 2.6, 48), mat);
  tube.rotation.z = Math.PI / 2.4; tube.position.set(0.0, -0.95, 0.8);
  grp.add(tube);
  sc.add(grp);

  let drag = null, vel = new Vector2(0.004, 0), rot = new Vector2(0.15, -0.3);
  canvas.addEventListener('pointerdown', (e) => { drag = new Vector2(e.clientX, e.clientY); canvas.setPointerCapture(e.pointerId); });
  canvas.addEventListener('pointermove', (e) => { if (!drag) return; const d = new Vector2(e.clientX - drag.x, e.clientY - drag.y); vel.set(d.x * 0.0009, d.y * 0.0009); rot.y += d.x * 0.008; rot.x += d.y * 0.005; drag.set(e.clientX, e.clientY); });
  const up = () => (drag = null);
  canvas.addEventListener('pointerup', up); canvas.addEventListener('pointercancel', up);

  function size() { const w2 = canvas.clientWidth, h2 = canvas.clientHeight; if (!w2) return; r.setSize(w2, h2, false); cam.aspect = w2 / h2; cam.updateProjectionMatrix(); }
  new ResizeObserver(size).observe(canvas); size();
  let last = performance.now();
  r.setAnimationLoop(() => {
    const now = performance.now(); const dt = Math.min(0.05, (now - last) / 1000); last = now;
    if (!state.visible) return;
    if (!drag && !RM) { rot.y += 0.25 * dt + vel.x; rot.x += vel.y; vel.multiplyScalar(0.94); }
    rot.x = Math.max(-0.8, Math.min(0.8, rot.x));
    grp.rotation.y += (rot.y - grp.rotation.y) * 0.12;
    grp.rotation.x += (rot.x - grp.rotation.x) * 0.12;
    r.render(sc, cam);
  });

  return {
    setMaterial(kind) {
      const p = PRESETS[kind] || PRESETS.steel;
      mat.color = new Color(p.color); mat.metalness = p.metalness; mat.roughness = p.roughness;
      mat.clearcoat = p.clearcoat || 0;
      mat.roughnessMap = textures[p.rough] || null;
      mat.bumpMap = textures[p.rough] || null; mat.bumpScale = kind === 'wood' ? 0.6 : 0.15;
      if (kind === 'wood') { mat.map = textures.wood; mat.color = new Color(0xffffff); } else mat.map = null;
      mat.needsUpdate = true;
    },
    setLight(name) { const l = LIGHTS[name] || LIGHTS.studio; key.color = new Color(l.key); key.intensity = l.k; sc.environmentIntensity = l.env; },
  };
}

<?php
require __DIR__ . '/auth.php';
$agentsForJs = [];
foreach ($config['agents'] as $id => $a) {
    $agentsForJs[] = ['id' => $id, 'label' => $a['label'], 'color' => $a['color'], 'role' => $a['role']];
}
$loggedIn = mc_is_logged_in($config);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mission Control · Kantor Virtual Agent</title>
<style>
  :root{
    --bg:#0e1116; --panel:#161b22; --line:#262d38; --text:#e6edf3; --muted:#8b96a5;
    --idle:#8b96a5; --kerja:#ffb020; --selesai:#2fd27a; --error:#ff5c5c; --mati:#6b7cff;
  }
  *{box-sizing:border-box}
  html,body{margin:0;height:100%;background:var(--bg);color:var(--text);
    font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
  #app{display:grid;grid-template-columns:1fr 380px;height:100vh}
  #stage{position:relative;overflow:hidden}
  #stage canvas{display:block}
  #topbar{position:absolute;top:14px;left:14px;right:14px;display:flex;gap:10px;align-items:center;
    pointer-events:none;flex-wrap:wrap}
  .chip{pointer-events:auto;background:rgba(22,27,34,.85);backdrop-filter:blur(6px);border:1px solid var(--line);
    border-radius:999px;padding:7px 12px;font-size:13px;display:flex;align-items:center;gap:8px}
  .chip b{font-weight:600}
  .chip.btn{cursor:pointer} .chip.btn:hover{border-color:#3a4456}
  .dot{width:9px;height:9px;border-radius:50%;display:inline-block;background:var(--idle)}
  .dot.kerja{background:var(--kerja);box-shadow:0 0 8px var(--kerja)}
  .dot.selesai{background:var(--selesai);box-shadow:0 0 8px var(--selesai)}
  .dot.error{background:var(--error)}
  .dot.mati{background:var(--mati)}
  #hint{position:absolute;bottom:12px;left:14px;font-size:12px;color:var(--muted)}

  .tag{text-align:center;pointer-events:auto;cursor:pointer;user-select:none}
  .tag .name{display:inline-flex;gap:6px;align-items:center;background:rgba(14,17,22,.88);
    border:1px solid var(--line);border-radius:8px;padding:4px 9px;font-size:13px;font-weight:600;white-space:nowrap}
  .tag .st{display:block;margin-top:3px;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;
    text-shadow:0 1px 3px #000}
  .st.idle{color:var(--idle)} .st.kerja{color:var(--kerja)} .st.selesai{color:var(--selesai)}
  .st.error{color:var(--error)} .st.mati{color:var(--mati)}

  #side{border-left:1px solid var(--line);background:var(--panel);overflow-y:auto;padding:18px}
  #side h1{font-size:17px;margin:0 0 2px} #side .sub{color:var(--muted);font-size:12.5px;margin-bottom:16px}
  .card{border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:12px;cursor:pointer;
    transition:border-color .2s, transform .2s;background:#11161d}
  .card:hover{transform:translateY(-1px)} .card.active{border-color:var(--accent)}
  .card .head{display:flex;justify-content:space-between;align-items:center;gap:8px}
  .card .who{display:flex;align-items:center;gap:9px;font-weight:600}
  .avatar{width:26px;height:26px;border-radius:8px;background:var(--accent)}
  .pill{font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;padding:4px 9px;border-radius:999px;
    background:#222a35;color:var(--idle);white-space:nowrap}
  .pill.kerja{background:rgba(255,176,32,.15);color:var(--kerja)}
  .pill.selesai{background:rgba(47,210,122,.14);color:var(--selesai)}
  .pill.error{background:rgba(255,92,92,.14);color:var(--error)}
  .pill.mati{background:rgba(107,124,255,.16);color:var(--mati)}
  .role{color:var(--muted);font-size:12px;margin:6px 0 10px;line-height:1.4}
  .row{font-size:12.5px;margin:5px 0;line-height:1.45} .row .k{color:var(--muted)}
  .stats{display:flex;gap:8px;margin-top:10px}
  .stat{flex:1;background:#0d1117;border:1px solid var(--line);border-radius:8px;padding:6px 8px}
  .stat .v{font-weight:700;font-size:14px} .stat .l{color:var(--muted);font-size:10.5px}
  details{margin-top:10px} summary{font-size:12px;color:var(--muted);cursor:pointer}
  .log{list-style:none;padding:0;margin:8px 0 0;font-size:11.5px}
  .log li{padding:5px 0;border-top:1px dashed var(--line);color:#c4ccd6}
  .log .r{display:inline-block;min-width:62px;color:var(--muted)}
  .demo{font-size:10px;color:#b7a4ff;margin-left:6px}
  a{color:#9db4ff}

  .login{display:grid;place-items:center;height:100vh}
  .login form{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:26px;width:300px}
  .login input,.login button{width:100%;padding:10px 12px;border-radius:9px;border:1px solid var(--line);
    background:#0d1117;color:var(--text);font-size:14px;margin-top:10px}
  .login button{background:#7c5cff;border:0;font-weight:600;cursor:pointer}
  .err{color:var(--error);font-size:13px;margin-top:8px}

  @media (max-width: 900px){
    #app{grid-template-columns:1fr;grid-template-rows:60vh auto;height:auto}
    #stage{height:60vh} #side{border-left:0;border-top:1px solid var(--line)}
  }
</style>
</head>
<body>
<?php if (!$loggedIn): ?>
  <div class="login">
    <form method="post">
      <h2 style="margin:0 0 4px;font-size:18px">Mission Control</h2>
      <div style="color:var(--muted);font-size:13px">Masukkan password dashboard</div>
      <input type="password" name="password" autofocus placeholder="Password">
      <button type="submit">Masuk</button>
      <?php if (!empty($login_error)): ?><div class="err"><?= htmlspecialchars($login_error) ?></div><?php endif; ?>
    </form>
  </div>
<?php else: ?>
<div id="app">
  <div id="stage">
    <div id="topbar">
      <div class="chip"><span class="dot" id="conn"></span><b>Mission Control</b></div>
      <div class="chip"><span class="dot kerja"></span>Kerja <b id="c-kerja">0</b></div>
      <div class="chip"><span class="dot selesai"></span>Selesai <b id="c-selesai">0</b></div>
      <div class="chip"><span class="dot"></span>Idle <b id="c-idle">0</b></div>
      <div class="chip"><span class="dot mati"></span>Mati <b id="c-mati">0</b></div>
      <div class="chip btn" data-room="kerja">💻 Kerja</div>
      <div class="chip btn" data-room="santai">🎮 Santai</div>
      <div class="chip btn" data-room="pantry">🍽️ Ruang Makan</div>
      <div class="chip btn" data-room="resepsionis">🛎️ Resepsionis</div>
      <div class="chip btn" data-room="tidur">🛏️ Tidur</div>
      <div class="chip btn" data-room="parkir">🇮🇩 Parkir</div>
      <div class="chip btn" data-room="all">Semua</div>
      <div class="chip" id="clock">--:--:--</div>
    </div>
    <div id="hint">Seret untuk memutar · scroll untuk zoom · klik agent untuk mengikuti</div>
  </div>
  <aside id="side">
    <h1>Kantor Virtual Agent</h1>
    <div class="sub">Update otomatis tiap 3 detik · <a href="?logout=1">keluar</a></div>
    <div id="cards"></div>
  </aside>
</div>

<script type="importmap">
{ "imports": {
  "three": "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js",
  "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/"
}}
</script>
<script type="module">
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { CSS2DRenderer, CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';

const AGENTS = <?= json_encode($agentsForJs, JSON_UNESCAPED_UNICODE) ?>;
const N = AGENTS.length;
const STATUS_COLOR = { idle: 0x8b96a5, kerja: 0xffb020, selesai: 0x2fd27a, error: 0xff5c5c, mati: 0x6b7cff };
const STATUS_LABEL = { idle: 'Idle', kerja: 'Sedang kerja', selesai: 'Selesai', error: 'Error', mati: 'Mati · tidur' };
const ROOM_LABEL = { kerja: 'Ruang Kerja', santai: 'Ruang Game (Santai)', pantry: 'Ruang Makan (Pantry)',
                     tidur: 'Ruang Tidur', bakso: 'Beli bakso di parkiran' };

// Agent idle/selesai bergiliran: ruang game -> ruang makan -> beli bakso, tiap sekian detik.
// Tiap agent punya jadwal berbeda supaya tidak selalu bergerombol.
const LEISURE_SWAP_SEC = 180;
const LEISURE_SPOTS = ['santai', 'pantry', 'bakso'];
function roomFor(status, i) {
  if (status === 'kerja' || status === 'error') return 'kerja';
  if (status === 'mati') return 'tidur';
  const slot = Math.floor(Date.now() / 1000 / LEISURE_SWAP_SEC + i * 0.37 + i);
  return LEISURE_SPOTS[slot % LEISURE_SPOTS.length];
}

/* =========================================================
 * DENAH (dilihat dari atas, depan = parkiran)
 *
 *   z=-16 ┌──────────────┬──────────────┐
 *         │ RUANG KERJA  │ RUANG TIDUR  │
 *         │           D1 ↔              │
 *   z=-6  ├──── D3 ──────┼──── D4 ──────┤
 *         │ RUANG SANTAI │   PANTRY     │
 *         │           D2 ↔              │
 *   z=4   └──── D5 ──┬───────┬── D6 ─────┘
 *         🇮🇩         │RESEPSI│
 *   z=10             └─ D7 ──┘
 *          PARKIRAN (2 mobil, 3 motor) + GEROBAK BAKSO
 *        x=-16          x=0           x=16
 * ========================================================= */

/* 1. Scene dasar */
const stage = document.getElementById('stage');
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x9fc3e6);
scene.fog = new THREE.Fog(0x9fc3e6, 60, 110);

const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 200);
const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
stage.appendChild(renderer.domElement);

const labelRenderer = new CSS2DRenderer();
labelRenderer.domElement.style.cssText = 'position:absolute;top:0;left:0;pointer-events:none';
stage.appendChild(labelRenderer.domElement);

const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;
controls.maxPolarAngle = Math.PI / 2.1;
controls.minDistance = 4; controls.maxDistance = 70;

const VIEWS = {
  all:    { pos: [0, 34, 42],    target: [0, 0, -1] },
  kerja:  { pos: [-8, 11, -0.5], target: [-8, 0.8, -11] },
  tidur:  { pos: [8, 11, -0.5],  target: [8, 0.8, -12] },
  santai: { pos: [-8, 11, 9],    target: [-8, 0.8, -1.5] },
  pantry: { pos: [8, 11, 9],     target: [8, 0.8, -2] },
  resepsionis: { pos: [0, 8, 17], target: [0, 0.8, 6.5] },
  parkir: { pos: [3, 9, 27],     target: [1, 1, 14.5] },
};
camera.position.set(...VIEWS.all.pos); controls.target.set(...VIEWS.all.target);

function resize() {
  const w = stage.clientWidth, h = stage.clientHeight;
  renderer.setSize(w, h); labelRenderer.setSize(w, h);
  camera.aspect = w / h; camera.updateProjectionMatrix();
}
addEventListener('resize', resize);

scene.add(new THREE.HemisphereLight(0xdfeaff, 0x3a4a2a, 1.05));
const sun = new THREE.DirectionalLight(0xfff3df, 1.35);
sun.position.set(10, 32, 18); sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
Object.assign(sun.shadow.camera, { left: -26, right: 26, top: 24, bottom: -24, far: 90 });
scene.add(sun);

/* Helper */
const mat = (color, extra = {}) => new THREE.MeshStandardMaterial({ color, roughness: .8, ...extra });
function box(w, h, d, material, x = 0, y = 0, z = 0, parent = scene) {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
  m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true;
  parent.add(m); return m;
}
function cyl(rt, rb, h, material, x = 0, y = 0, z = 0, parent = scene, seg = 16) {
  const m = new THREE.Mesh(new THREE.CylinderGeometry(rt, rb, h, seg), material);
  m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true;
  parent.add(m); return m;
}
function canvasTex(w, h, draw) {
  const c = document.createElement('canvas'); c.width = w; c.height = h;
  draw(c.getContext('2d'), w, h);
  const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; return t;
}
function textTexture(text, { w = 1024, h = 160, color = '#cfd8e3', bg = null, font = '700 84px system-ui' } = {}) {
  return canvasTex(w, h, (x) => {
    if (bg) { x.fillStyle = bg; x.fillRect(0, 0, w, h); }
    x.fillStyle = color; x.font = font; x.textAlign = 'center'; x.textBaseline = 'middle';
    x.fillText(text, w / 2, h / 2);
  });
}
function sign(text, x, y, z, color, rotY = 0, wdt = 5.5) {
  const m = new THREE.Mesh(new THREE.PlaneGeometry(wdt, wdt * 0.16),
    new THREE.MeshBasicMaterial({ map: textTexture(text, { color }), transparent: true, side: THREE.DoubleSide }));
  m.position.set(x, y, z); m.rotation.y = rotY; scene.add(m); return m;
}
const spread = (center, gap, maxSpan) => {
  const g = N > 1 ? Math.min(gap, maxSpan / (N - 1)) : 0;
  return AGENTS.map((_, i) => center + (i - (N - 1) / 2) * g);
};

/* =========================================================
 * 2. Tanah, lantai, dinding, pintu
 * ========================================================= */
const ground = new THREE.Mesh(new THREE.PlaneGeometry(140, 120), mat(0x6f9a52));
ground.rotation.x = -Math.PI / 2; ground.position.set(0, -0.02, 0); ground.receiveShadow = true; scene.add(ground);

function floorTile(x, z, w, d, material) {
  const f = new THREE.Mesh(new THREE.PlaneGeometry(w, d), material);
  f.rotation.x = -Math.PI / 2; f.position.set(x, 0.001, z); f.receiveShadow = true; scene.add(f);
}
const checker = canvasTex(256, 256, (c) => {
  for (let i = 0; i < 8; i++) for (let j = 0; j < 8; j++) {
    c.fillStyle = (i + j) % 2 ? '#d8d2c4' : '#efeae0'; c.fillRect(i * 32, j * 32, 32, 32);
  }
});
checker.wrapS = checker.wrapT = THREE.RepeatWrapping; checker.repeat.set(4, 2.5);
const parquet = canvasTex(256, 256, (c) => {
  for (let j = 0; j < 8; j++) { c.fillStyle = j % 2 ? '#8a6a4f' : '#7d5f46'; c.fillRect(0, j * 32, 256, 32);
    c.fillStyle = 'rgba(0,0,0,.18)'; c.fillRect(((j * 97) % 256), j * 32, 2, 32); }
});
parquet.wrapS = parquet.wrapT = THREE.RepeatWrapping; parquet.repeat.set(4, 3);

floorTile(-8, -11, 16, 10, mat(0x1f2631));                       // kerja
floorTile(8, -11, 16, 10, mat(0x24304a));                        // tidur
floorTile(-8, -1, 16, 10, new THREE.MeshStandardMaterial({ map: parquet, roughness: .9 }));  // santai
floorTile(8, -1, 16, 10, new THREE.MeshStandardMaterial({ map: checker, roughness: .7 }));   // pantry

const WALL_H = 1.8, GAP = 1.6;
const wallMat = mat(0xe8e2d6), wallTrim = mat(0xb9ad97);
// dinding sepanjang sumbu X (z tetap), dengan celah pintu
function wallX(z, x1, x2, gaps = [], h = WALL_H, m = wallMat) {
  let cur = x1;
  [...gaps].sort((a, b) => a - b).concat([x2 + GAP / 2]).forEach(g => {
    const end = Math.min(g - GAP / 2, x2);
    if (end - cur > 0.01) box(end - cur, h, 0.25, m, (cur + end) / 2, h / 2, z);
    cur = g + GAP / 2;
  });
}
function wallZ(x, z1, z2, gaps = [], h = WALL_H, m = wallMat) {
  let cur = z1;
  [...gaps].sort((a, b) => a - b).concat([z2 + GAP / 2]).forEach(g => {
    const end = Math.min(g - GAP / 2, z2);
    if (end - cur > 0.01) box(0.25, h, end - cur, m, x, h / 2, (cur + end) / 2);
    cur = g + GAP / 2;
  });
}
wallX(-16, -16, 16, [], 3.2);          // dinding belakang (tinggi)
wallZ(-16, -16, 4);                    // kiri
wallZ(16, -16, 4);                     // kanan
wallZ(0, -16, 4, [-9, 1.5]);           // sekat tengah: pintu D1 & D2
wallX(-6, -16, 16, [-3, 3]);           // sekat depan-belakang: pintu D3 & D4
// Dinding kaca rendah (supaya isi ruangan tetap terlihat dari kamera)
const glass = new THREE.MeshStandardMaterial({ color: 0xbfe3ff, transparent: true, opacity: 0.18, roughness: .1 });
function glassWallX(z, x1, x2, gaps) {
  wallX(z, x1, x2, gaps, 0.45, wallTrim);
  let cur = x1;
  [...gaps].sort((a, b) => a - b).concat([x2 + GAP / 2]).forEach(g => {
    const end = Math.min(g - GAP / 2, x2);
    if (end - cur > 0.01) { const pane = new THREE.Mesh(new THREE.BoxGeometry(end - cur, 1.25, 0.06), glass);
      pane.position.set((cur + end) / 2, 1.08, z); scene.add(pane); }
    cur = g + GAP / 2;
  });
}
function glassWallZ(x, z1, z2) {
  wallZ(x, z1, z2, [], 0.45, wallTrim);
  const pane = new THREE.Mesh(new THREE.BoxGeometry(0.06, 1.25, z2 - z1), glass);
  pane.position.set(x, 1.08, (z1 + z2) / 2); scene.add(pane);
}
glassWallX(4, -16, 16, [-3, 3]);       // depan gedung: pintu D5 (ke santai) & D6 (ke ruang makan)
// Ruang resepsionis menempel di depan gedung: x[-6,6], z[4,10]
glassWallX(10, -6, 6, [0]);            // pintu utama D7
glassWallZ(-6, 4, 10);
glassWallZ(6, 4, 10);

/* Pintu: daun pintu berputar terbuka saat ada agent yang lewat */
const doors = [];
function door(cx, cz, along) {           // along: 'x' = dinding sejajar sumbu X
  const frameMat = mat(0x6b4a33), leafMat = mat(0xa8774f);
  const e1 = along === 'x' ? [cx - GAP / 2, cz] : [cx, cz - GAP / 2];
  const e2 = along === 'x' ? [cx + GAP / 2, cz] : [cx, cz + GAP / 2];
  [e1, e2].forEach(([x, z]) => box(0.14, 2.2, 0.32, frameMat, x, 1.1, z));
  const lintel = box(along === 'x' ? GAP + 0.28 : 0.32, 0.16, along === 'x' ? 0.32 : GAP + 0.28, frameMat, cx, 2.2, cz);
  const pivot = new THREE.Group(); pivot.position.set(e1[0], 0, e1[1]); scene.add(pivot);
  const leaf = box(along === 'x' ? GAP - 0.1 : 0.07, 2.0, along === 'x' ? 0.07 : GAP - 0.1, leafMat,
    along === 'x' ? GAP / 2 : 0, 1.02, along === 'x' ? 0 : GAP / 2, pivot);
  const knob = new THREE.Mesh(new THREE.SphereGeometry(0.06, 8, 6), mat(0xd4b06a, { metalness: .6 }));
  knob.position.set(along === 'x' ? GAP - 0.25 : 0.08, 1.0, along === 'x' ? 0.08 : GAP - 0.25); pivot.add(knob);
  const d = { pivot, center: new THREE.Vector3(cx, 0, cz), open: 0, dir: along === 'x' ? -1 : 1 };
  doors.push(d); return d;
}
// Definisi pintu antar ruangan + titik pendekatan di masing-masing sisi
const DOORS = {
  D1: { c: [0, -9],  side: { kerja: [-1.2, -9], tidur: [1.2, -9] }, obj: door(0, -9, 'z') },
  D2: { c: [0, 1.5], side: { santai: [-1.2, 1.5], pantry: [1.2, 1.5] }, obj: door(0, 1.5, 'z') },
  D3: { c: [-3, -6], side: { kerja: [-3, -7.2], santai: [-3, -4.8] }, obj: door(-3, -6, 'x') },
  D4: { c: [3, -6],  side: { tidur: [3, -7.2], pantry: [3, -4.8] }, obj: door(3, -6, 'x') },
  D5: { c: [-3, 4],  side: { santai: [-3, 2.8], resepsionis: [-3, 5.2] }, obj: door(-3, 4, 'x') },
  D6: { c: [3, 4],   side: { pantry: [3, 2.8], resepsionis: [3, 5.2] }, obj: door(3, 4, 'x') },
  D7: { c: [0, 10],  side: { resepsionis: [0, 8.8], luar: [0, 11.2] }, obj: door(0, 10, 'x') },
};
const ADJ = {
  kerja:  { tidur: 'D1', santai: 'D3' },
  tidur:  { kerja: 'D1', pantry: 'D4' },
  santai: { kerja: 'D3', pantry: 'D2', resepsionis: 'D5' },
  pantry: { santai: 'D2', tidur: 'D4', resepsionis: 'D6' },
  resepsionis: { santai: 'D5', pantry: 'D6', luar: 'D7' },
  luar: { resepsionis: 'D7' },
};
const HUB = { kerja: [-6, -8.6], tidur: [6, -8.8], santai: [-3.6, -1.2], pantry: [4.4, -3.2],
              resepsionis: [0.6, 7.0], luar: [4.2, 11.9] };
const roomAt = (x, z) => z > 10 || (z > 4 && Math.abs(x) > 6) ? 'luar'
  : z > 4 ? 'resepsionis' : x < 0 ? (z < -6 ? 'kerja' : 'santai') : (z < -6 ? 'tidur' : 'pantry');

sign('RUANG KERJA', -13, 2.6, -15.85, '#3b4a63', 0, 4.0);
sign('RUANG TIDUR', 8, 2.75, -15.85, '#3b4a63');
sign('RUANG SANTAI', -11.5, 2.15, -5.86, '#6b3fa0', 0, 4.2);
sign('PANTRY', 12.5, 2.15, -5.86, '#a0522d', 0, 3.2);

function plant(x, z, s = 1) {
  cyl(0.28 * s, 0.22 * s, 0.5 * s, mat(0x9a5b3a), x, 0.25 * s, z);
  const leaf = new THREE.Mesh(new THREE.IcosahedronGeometry(0.55 * s, 0), mat(0x2f8f5b, { flatShading: true }));
  leaf.position.set(x, 0.95 * s, z); leaf.castShadow = true; scene.add(leaf);
}
plant(-15.3, -15.3); plant(-0.7, -15.3); plant(15.3, 3.3); plant(-15.3, 3.3);

/* =========================================================
 * 3. RUANG KERJA (kiri belakang)
 * ========================================================= */
const deskX = spread(-8, 4.2, 12);
const monitors = [];
deskX.forEach((x, i) => {
  const color = new THREE.Color(AGENTS[i].color);
  box(2.6, 0.1, 1.3, mat(0x8a6a4f), x, 1.0, -13.0);
  [[-1.2, -13.55], [1.2, -13.55], [-1.2, -12.45], [1.2, -12.45]].forEach(([dx, z]) => box(0.09, 1, 0.09, mat(0x3a3f48), x + dx, 0.5, z));
  box(1.4, 0.88, 0.07, mat(0x111418), x, 1.65, -13.45);
  box(0.09, 0.4, 0.09, mat(0x111418), x, 1.25, -13.5);
  const screen = new THREE.Mesh(new THREE.PlaneGeometry(1.28, 0.76),
    new THREE.MeshStandardMaterial({ color: 0x0b0f14, emissive: color, emissiveIntensity: 0.05 }));
  screen.position.set(x, 1.65, -13.41); scene.add(screen);
  const light = new THREE.PointLight(color, 0, 3.5); light.position.set(x, 1.6, -12.9); scene.add(light);
  box(0.8, 0.03, 0.26, mat(0x2a2f37), x, 1.07, -12.75);
  box(0.85, 0.1, 0.85, mat(0x2b3240), x, 0.5, -11.75);
  box(0.85, 0.85, 0.1, mat(0x2b3240), x, 0.95, -11.3);
  box(0.09, 0.5, 0.09, mat(0x3a3f48), x, 0.25, -11.75);
  monitors.push({ screen, light });
});
const wallCanvas = document.createElement('canvas'); wallCanvas.width = 1024; wallCanvas.height = 384;
const wallTex = new THREE.CanvasTexture(wallCanvas); wallTex.colorSpace = THREE.SRGBColorSpace;
box(5.2, 1.95, 0.1, mat(0x0b0e13), -8, 1.95, -15.82);
const wallScreen = new THREE.Mesh(new THREE.PlaneGeometry(5.0, 1.8), new THREE.MeshBasicMaterial({ map: wallTex }));
wallScreen.position.set(-8, 1.95, -15.76); scene.add(wallScreen);
// lemari arsip & dispenser kecil
box(0.9, 1.3, 0.6, mat(0x5d6b7d), -15.3, 0.65, -9.5);
box(0.9, 1.3, 0.6, mat(0x5d6b7d), -15.3, 0.65, -10.2);

/* =========================================================
 * 4. RUANG SANTAI (kiri depan) — sofa & video game
 * ========================================================= */
const SOFA_Z = -1.2;
const seatX = spread(-10, 1.25, 9);
const sofaLen = Math.max(4, (seatX[N - 1] - seatX[0]) + 2);
const sofaR = -10 + sofaLen / 2 + 0.35;
const sofaMat = mat(0x5b3fa0);
box(sofaLen, 0.45, 1.2, sofaMat, -10, 0.25, SOFA_Z + 0.05);
box(sofaLen, 1.0, 0.35, sofaMat, -10, 0.75, SOFA_Z + 0.6);
box(0.35, 0.75, 1.2, sofaMat, -10 - sofaLen / 2 - 0.15, 0.4, SOFA_Z + 0.05);
box(0.35, 0.75, 1.2, sofaMat, -10 + sofaLen / 2 + 0.15, 0.4, SOFA_Z + 0.05);
seatX.forEach(x => box(1.05, 0.08, 1.0, mat(0x6d50b8), x, 0.5, SOFA_Z));
const rug = new THREE.Mesh(new THREE.CircleGeometry(2.8, 40), mat(0xb5402f));
rug.rotation.x = -Math.PI / 2; rug.position.set(-10, 0.01, -3.4); rug.receiveShadow = true; scene.add(rug);
box(2.2, 0.08, 0.8, mat(0x6e5640), -10, 0.45, -3.6);
box(1.9, 0.4, 0.6, mat(0x5a4636), -10, 0.21, -3.6);
cyl(0.09, 0.09, 0.2, mat(0xd94c4c), -10.5, 0.59, -3.6);
cyl(0.09, 0.09, 0.2, mat(0x3aa0d9), -9.6, 0.59, -3.5);
// TV di atas kabinet, menempel di sekat
box(4.6, 0.6, 0.6, mat(0x3a2d24), -10, 0.3, -5.5);
box(0.8, 0.16, 0.45, mat(0xeeeeee), -11.6, 0.68, -5.45);
const consoleLed = box(0.08, 0.04, 0.02, new THREE.MeshBasicMaterial({ color: 0x2fd2ff }), -11.35, 0.7, -5.22);
box(4.0, 2.3, 0.1, mat(0x090a0d), -10, 1.95, -5.62);
const gameCanvas = document.createElement('canvas'); gameCanvas.width = 512; gameCanvas.height = 288;
const gameTex = new THREE.CanvasTexture(gameCanvas); gameTex.colorSpace = THREE.SRGBColorSpace;
const tv = new THREE.Mesh(new THREE.PlaneGeometry(3.8, 2.12), new THREE.MeshBasicMaterial({ map: gameTex }));
tv.position.set(-10, 1.95, -5.56); scene.add(tv);
const tvLight = new THREE.PointLight(0x7a6cff, 0, 8); tvLight.position.set(-10, 1.8, -4.2); scene.add(tvLight);
// arcade & bean bag
const arc = new THREE.Group(); arc.position.set(-15, 0, -5.1); arc.rotation.y = Math.PI / 4; scene.add(arc);
box(1.0, 2.0, 0.85, mat(0x1f6fd1), 0, 1.0, 0, arc);
box(0.8, 0.55, 0.05, new THREE.MeshBasicMaterial({ color: 0x2fd27a }), 0, 1.45, 0.44, arc);
const bean = new THREE.Mesh(new THREE.SphereGeometry(0.7, 16, 10), mat(0xff8a3d));
bean.scale.set(1, 0.6, 1); bean.position.set(-14.6, 0.4, 1.8); bean.castShadow = true; scene.add(bean);

/* =========================================================
 * 5. PANTRY (kanan depan) — meja makan, kulkas, rak piring, wastafel
 * ========================================================= */
const TABLE_X = 8.6, TABLE_Z = -0.9, CHAIR_Z = -2.25;
const chairX = spread(TABLE_X, 1.15, 3.2);
box(3.6, 0.08, 1.4, mat(0xc89f6a), TABLE_X, 0.86, TABLE_Z);
[[-1.65, -0.6], [1.65, -0.6], [-1.65, 0.6], [1.65, 0.6]].forEach(([dx, dz]) => box(0.08, 0.85, 0.08, mat(0x6b4a33), TABLE_X + dx, 0.43, TABLE_Z + dz));
const cups = [];
chairX.forEach((x, i) => {
  // kursi (sandaran di belakang, agent menghadap meja / +z)
  box(0.55, 0.07, 0.55, mat(0x8a5a3a), x, 0.48, CHAIR_Z);
  box(0.55, 0.65, 0.07, mat(0x8a5a3a), x, 0.82, CHAIR_Z - 0.26);
  [[-0.23, -0.23], [0.23, -0.23], [-0.23, 0.23], [0.23, 0.23]].forEach(([dx, dz]) => box(0.05, 0.47, 0.05, mat(0x5a3a2a), x + dx, 0.23, CHAIR_Z + dz));
  // piring di meja
  cyl(0.22, 0.2, 0.03, mat(0xffffff), x, 0.915, TABLE_Z - 0.35, scene, 20);
  cyl(0.12, 0.1, 0.06, mat(0xf6f1e6), x, 0.95, TABLE_Z - 0.35, scene, 14);   // nasi :)
});
// lauk & teko teh di tengah meja
cyl(0.16, 0.16, 0.3, mat(0xb06a2c), TABLE_X + 1.3, 1.05, TABLE_Z + 0.35);
cyl(0.28, 0.24, 0.08, mat(0xe3d6b8), TABLE_X - 1.2, 0.94, TABLE_Z + 0.3, scene, 20);
// meja dapur sepanjang sekat belakang
const counterMat = mat(0xf2efe8), cabMat = mat(0x5f8f7a);
box(7.4, 0.9, 0.8, cabMat, 10.2, 0.45, -5.45);
box(7.5, 0.06, 0.86, counterMat, 10.2, 0.93, -5.45);
box(1.0, 0.05, 0.55, mat(0x9aa4ad, { metalness: .6, roughness: .3 }), 9.4, 0.95, -5.45);   // wastafel
box(0.95, 0.04, 0.5, mat(0x5a6670), 9.4, 0.94, -5.45);
cyl(0.03, 0.03, 0.4, mat(0xb8c0c8, { metalness: .8 }), 9.4, 1.15, -5.72);
box(0.06, 0.04, 0.25, mat(0xb8c0c8, { metalness: .8 }), 9.4, 1.33, -5.6);
// rak piring di atas meja dapur
const rack = new THREE.Group(); rack.position.set(11.3, 0.96, -5.45); scene.add(rack);
box(1.1, 0.04, 0.45, mat(0xc0c6cc, { metalness: .5 }), 0, 0.02, 0, rack);
for (let k = 0; k < 6; k++) {
  const plate = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.2, 0.025, 18), mat(k % 2 ? 0xffffff : 0xdfe9f2));
  plate.rotation.x = Math.PI / 2; plate.position.set(-0.4 + k * 0.16, 0.22, 0); plate.castShadow = true; rack.add(plate);
}
// rak dinding berisi piring & gelas
box(3, 0.06, 0.35, mat(0x8a6a4f), 10.5, 1.65, -5.72);
for (let k = 0; k < 5; k++) cyl(0.07, 0.06, 0.16, mat([0xd94c4c, 0x3aa0d9, 0xf2c14e, 0x2fd27a, 0xffffff][k]), 9.3 + k * 0.6, 1.76, -5.72);
// rice cooker
cyl(0.24, 0.26, 0.32, mat(0xffffff), 7.2, 1.12, -5.45, scene, 20);
cyl(0.2, 0.24, 0.08, mat(0xe86a7a), 7.2, 1.32, -5.45, scene, 20);
// kulkas
box(1.05, 2.15, 0.9, mat(0xdfe5ea, { roughness: .4 }), 15.1, 1.08, -5.2);
box(0.04, 0.6, 0.06, mat(0x9aa4ad, { metalness: .7 }), 14.6, 1.45, -4.73);
box(0.04, 0.35, 0.06, mat(0x9aa4ad, { metalness: .7 }), 14.6, 0.55, -4.73);
box(1.0, 0.02, 0.02, mat(0x9aa4ad), 15.1, 1.0, -4.74);
// dispenser galon
box(0.5, 0.95, 0.45, mat(0xf0f0f0), 4.9, 0.48, -5.45);
cyl(0.24, 0.24, 0.55, new THREE.MeshStandardMaterial({ color: 0x7fc4ff, transparent: true, opacity: 0.55 }), 4.9, 1.24, -5.45);
// jam dinding
const clockFace = cyl(0.3, 0.3, 0.04, mat(0xffffff), 6.2, 1.55, -5.84);
clockFace.rotation.x = Math.PI / 2;

/* =========================================================
 * 6. RUANG TIDUR (kanan belakang)
 * ========================================================= */
const bedX = spread(8, 4, 10.5);
const PILLOW_Z = -15.05, MATTRESS_TOP = 0.62;
const beds = [];
bedX.forEach((x, i) => {
  const color = new THREE.Color(AGENTS[i].color);
  box(1.7, 0.3, 2.7, mat(0x6e5640), x, 0.2, -14.25);
  box(1.7, 1.2, 0.15, mat(0x5a4636), x, 0.6, -15.62);
  box(1.55, 0.22, 2.55, mat(0xe9edf3), x, 0.5, -14.25);
  box(1.0, 0.18, 0.5, mat(0xffffff), x, 0.7, -15.2);
  const blanket = box(1.62, 1, 1.7, mat(color.clone().lerp(new THREE.Color(0xffffff), .25)), x, 0.7, -13.75);
  blanket.scale.y = 0.12;
  const nx = x - 1.35;
  box(0.6, 0.6, 0.55, mat(0x5a4636), nx, 0.3, -15.3);
  box(0.12, 0.3, 0.12, mat(0x333333), nx, 0.75, -15.3);
  const shade = new THREE.Mesh(new THREE.ConeGeometry(0.24, 0.3, 14, 1, true),
    new THREE.MeshStandardMaterial({ color: 0xffd9a0, emissive: 0xffb860, emissiveIntensity: 0.15, side: THREE.DoubleSide }));
  shade.position.set(nx, 1.02, -15.3); scene.add(shade);
  const lamp = new THREE.PointLight(0xffb860, 0, 4); lamp.position.set(nx, 1.1, -15.0); scene.add(lamp);
  beds.push({ blanket, lamp, shade });
});
const ward = new THREE.Group(); ward.position.set(15.4, 0, -10.2); ward.rotation.y = -Math.PI / 2; scene.add(ward);
box(2.4, 2.4, 0.9, mat(0x7a5c43), 0, 1.2, 0, ward);
box(0.03, 2.2, 0.02, mat(0x3a2a1f), 0, 1.2, 0.46, ward);
box(0.06, 0.4, 0.06, mat(0xd4b06a), -0.15, 1.3, 0.48, ward);
box(0.06, 0.4, 0.06, mat(0xd4b06a), 0.15, 1.3, 0.48, ward);
const rug2 = new THREE.Mesh(new THREE.PlaneGeometry(10, 2), mat(0x3b4a73));
rug2.rotation.x = -Math.PI / 2; rug2.position.set(8, 0.01, -11.6); scene.add(rug2);
box(2.6, 1.3, 0.05, new THREE.MeshBasicMaterial({ color: 0x1a2a55 }), 14, 2.2, -15.84);
const moon = new THREE.Mesh(new THREE.CircleGeometry(0.22, 20), new THREE.MeshBasicMaterial({ color: 0xfff4c2 }));
moon.position.set(14.7, 2.5, -15.8); scene.add(moon);

/* =========================================================
 * 7. RESEPSIONIS, PARKIRAN, GEROBAK BAKSO, BENDERA MERAH PUTIH
 * ========================================================= */
// --- Ruang resepsionis (x[-6,6], z[4,10]) ---
const marble = canvasTex(256, 256, (c) => {
  c.fillStyle = '#ece7dd'; c.fillRect(0, 0, 256, 256);
  c.strokeStyle = '#d3ccbf'; c.lineWidth = 2;
  for (let k = 0; k <= 256; k += 64) { c.beginPath(); c.moveTo(k, 0); c.lineTo(k, 256); c.stroke(); c.beginPath(); c.moveTo(0, k); c.lineTo(256, k); c.stroke(); }
});
marble.wrapS = marble.wrapT = THREE.RepeatWrapping; marble.repeat.set(3, 1.5);
floorTile(0, 7, 12, 6, new THREE.MeshStandardMaterial({ map: marble, roughness: .4 }));
const RCP_X = -4, RCP_Z = 6.1;                                   // posisi duduk resepsionis
box(3.0, 1.1, 0.7, mat(0x7a4b2c), RCP_X, 0.55, 7.0);              // meja resepsionis
box(3.1, 0.06, 0.8, mat(0xf2efe8), RCP_X, 1.13, 7.0);
box(0.08, 0.5, 0.75, mat(0x7a4b2c), RCP_X - 1.5, 0.95, 6.45);     // sayap meja
box(0.55, 0.38, 0.05, mat(0x111418), RCP_X + 0.6, 1.4, 6.75);     // monitor
box(0.55, 0.32, 0.01, new THREE.MeshBasicMaterial({ color: 0x3aa0d9 }), RCP_X + 0.6, 1.4, 6.78);
cyl(0.09, 0.11, 0.06, mat(0xd4b06a, { metalness: .7, roughness: .3 }), RCP_X - 0.7, 1.19, 7.15);   // bel
const bellTop = new THREE.Mesh(new THREE.SphereGeometry(0.08, 12, 8, 0, Math.PI * 2, 0, Math.PI / 2), mat(0xd4b06a, { metalness: .7, roughness: .3 }));
bellTop.position.set(RCP_X - 0.7, 1.21, 7.15); scene.add(bellTop);
cyl(0.07, 0.05, 0.2, mat(0x5a8fd1), RCP_X - 1.2, 1.26, 6.9);      // vas bunga
const flower = new THREE.Mesh(new THREE.IcosahedronGeometry(0.13, 0), mat(0xe86a7a, { flatShading: true }));
flower.position.set(RCP_X - 1.2, 1.45, 6.9); scene.add(flower);
box(0.6, 0.08, 0.6, mat(0x2b3240), RCP_X, 0.5, RCP_Z);            // kursi resepsionis
box(0.6, 0.7, 0.08, mat(0x2b3240), RCP_X, 0.88, RCP_Z - 0.32);
box(0.08, 0.5, 0.08, mat(0x3a3f48), RCP_X, 0.25, RCP_Z);
sign('RESEPSIONIS', RCP_X, 2.25, 6.9, '#7a4b2c', 0, 3.0);
// ruang tunggu tamu
box(0.9, 0.42, 2.4, mat(0x2f6f6a), 5.3, 0.24, 7.2);
box(0.3, 0.9, 2.4, mat(0x2f6f6a), 5.75, 0.6, 7.2);
box(0.6, 0.4, 0.9, mat(0x8a6a4f), 4.2, 0.2, 7.2);
plant(5.35, 4.7, 0.9); plant(-5.35, 9.35, 0.9); plant(5.35, 9.35, 0.9);
sign('SELAMAT DATANG', 0, 0.02, 10.75, '#ffffff', 0, 2.2).rotation.set(-Math.PI / 2, 0, 0);
box(2.4, 0.01, 0.75, mat(0x8a1f2b), 0, 0.005, 10.75).castShadow = false;   // keset
sign('KANTOR AGENT AI', 0, 3.0, 10.25, '#ce1126', 0, 4.5);

// --- Trotoar & parkiran kecil: 2 mobil + 3 motor ---
const sidewalk = new THREE.Mesh(new THREE.PlaneGeometry(20, 1.2), mat(0xc9c2b5));
sidewalk.rotation.x = -Math.PI / 2; sidewalk.position.set(0, 0.008, 10.75); sidewalk.receiveShadow = true; scene.add(sidewalk);
const asphalt = new THREE.Mesh(new THREE.PlaneGeometry(19, 7.6), mat(0x3d4148));
asphalt.rotation.x = -Math.PI / 2; asphalt.position.set(0, 0.006, 15.2); asphalt.receiveShadow = true; scene.add(asphalt);
const lineMat = new THREE.MeshBasicMaterial({ color: 0xf1f1f1 });
[-8.2, -5.0, -1.8].forEach(x => box(0.1, 0.01, 4.6, lineMat, x, 0.02, 16.2).castShadow = false);
[0.05, 1.35, 2.65, 3.95].forEach(x => box(0.06, 0.01, 2.2, lineMat, x, 0.02, 13.2).castShadow = false);
const pTex = textTexture('P', { w: 128, h: 128, color: '#ffffff', bg: '#1f5fbf', font: '900 100px system-ui' });
const pSign = new THREE.Mesh(new THREE.PlaneGeometry(0.7, 0.7), new THREE.MeshBasicMaterial({ map: pTex }));
cyl(0.04, 0.04, 2.2, mat(0x777777), -9.9, 1.1, 12.6); pSign.position.set(-9.9, 2.3, 12.63); scene.add(pSign);

function car(x, z, color, plate, rotY = 0) {
  const g = new THREE.Group(); g.position.set(x, 0, z); g.rotation.y = rotY; scene.add(g);
  box(1.8, 0.65, 4.0, mat(color, { roughness: .35, metalness: .3 }), 0, 0.6, 0, g);
  box(1.6, 0.6, 2.1, mat(color, { roughness: .35, metalness: .3 }), 0, 1.2, -0.2, g);
  box(1.62, 0.45, 1.6, mat(0x1b2633, { roughness: .1, metalness: .5 }), 0, 1.22, -0.2, g);
  [[-0.85, 1.25], [0.85, 1.25], [-0.85, -1.3], [0.85, -1.3]].forEach(([wx, wz]) => {
    const w = cyl(0.36, 0.36, 0.28, mat(0x111111), wx, 0.36, wz, g, 18); w.rotation.z = Math.PI / 2;
  });
  [-0.55, 0.55].forEach(lx => box(0.35, 0.15, 0.05, new THREE.MeshBasicMaterial({ color: 0xfff6cc }), lx, 0.7, -2.01, g));
  const plateTex = textTexture(plate, { w: 256, h: 64, color: '#ffffff', bg: '#111111', font: '700 40px monospace' });
  [[-2.02, Math.PI], [2.02, 0]].forEach(([pz, ry]) => {
    const pl = new THREE.Mesh(new THREE.PlaneGeometry(0.6, 0.15), new THREE.MeshBasicMaterial({ map: plateTex }));
    pl.position.set(0, 0.48, pz); pl.rotation.y = ry; g.add(pl);
  });
}
car(-6.6, 16.2, 0xd94c4c, 'B 1945 RI');
car(-3.4, 16.2, 0xf2f2f2, 'D 1708 AI');

function motor(x, z, color) {
  const g = new THREE.Group(); g.position.set(x, 0, z); scene.add(g);
  [0.62, -0.62].forEach(wz => {
    const w = new THREE.Mesh(new THREE.TorusGeometry(0.3, 0.09, 8, 18), mat(0x111111));
    w.rotation.y = Math.PI / 2; w.position.set(0, 0.36, wz); w.castShadow = true; g.add(w);
  });
  box(0.32, 0.35, 1.0, mat(color, { roughness: .4 }), 0, 0.62, 0.05, g);
  box(0.3, 0.12, 0.6, mat(0x1a1a1a), 0, 0.86, 0.25, g);
  box(0.28, 0.5, 0.18, mat(color, { roughness: .4 }), 0, 0.8, -0.55, g);
  box(0.7, 0.05, 0.05, mat(0x333333), 0, 1.1, -0.6, g);
  box(0.14, 0.1, 0.05, new THREE.MeshBasicMaterial({ color: 0xfff6cc }), 0, 0.95, -0.66, g);
}
[0xd94c4c, 0x222222, 0x2f6fd1].forEach((c, k) => motor(0.7 + k * 1.3, 13.2, c));

// --- Gerobak bakso ---
const CART_X = 7.3, CART_Z = 14.5;
const cart = new THREE.Group(); cart.position.set(CART_X, 0, CART_Z); scene.add(cart);
box(0.95, 0.85, 1.9, mat(0x2f6fd1), 0, 0.78, 0, cart);                       // badan gerobak
box(0.97, 0.08, 1.92, mat(0xffffff), 0, 1.22, 0, cart);
box(0.97, 0.12, 1.92, mat(0xffffff), 0, 0.42, 0, cart);
[-0.52, 0.52].forEach(wx => {
  const w = new THREE.Mesh(new THREE.TorusGeometry(0.34, 0.06, 8, 20), mat(0x222222));
  w.rotation.y = Math.PI / 2; w.position.set(wx, 0.36, 0.35); w.castShadow = true; cart.add(w);
});
box(0.08, 0.36, 0.08, mat(0x555555), 0, 0.18, -0.75, cart);                 // kaki penyangga
[-0.3, 0.3].forEach(hx => box(0.05, 0.05, 0.7, mat(0x8a6a4f), hx, 1.0, -1.25, cart));   // pegangan
const vitrine = new THREE.Mesh(new THREE.BoxGeometry(0.85, 0.5, 0.95),
  new THREE.MeshStandardMaterial({ color: 0xdff3ff, transparent: true, opacity: 0.35, roughness: .1 }));
vitrine.position.set(0, 1.51, -0.4); cart.add(vitrine);
box(0.6, 0.12, 0.6, mat(0xf2c14e), 0, 1.33, -0.45, cart);                    // mie kuning
for (let k = 0; k < 9; k++) {                                                // bakso
  const b = new THREE.Mesh(new THREE.SphereGeometry(0.07, 10, 8), mat(0x8a6a4f));
  b.position.set(-0.25 + (k % 3) * 0.25, 1.45, -0.65 + Math.floor(k / 3) * 0.22); cart.add(b);
}
cyl(0.3, 0.28, 0.45, mat(0xc8cdd2, { metalness: .7, roughness: .3 }), 0, 1.47, 0.5, cart, 20);   // dandang kuah
cyl(0.31, 0.31, 0.04, mat(0xb0b6bc, { metalness: .7, roughness: .3 }), 0, 1.71, 0.5, cart, 20);
for (let k = 0; k < 4; k++) cyl(0.13, 0.08, 0.08, mat(0xffffff), -0.32, 1.3 + k * 0.07, 0.72, cart, 14);  // tumpukan mangkok
[[-0.45, -0.9], [0.45, -0.9], [-0.45, 0.9], [0.45, 0.9]].forEach(([px, pz]) => box(0.04, 1.0, 0.04, mat(0xdddddd), px, 1.75, pz, cart));
box(1.15, 0.06, 2.1, mat(0xce1126), 0, 2.28, 0, cart);                       // atap
const baksoTex = textTexture('BAKSO', { w: 512, h: 128, color: '#ce1126', bg: '#ffffff', font: '900 92px system-ui' });
[[-0.59, -Math.PI / 2], [0.59, Math.PI / 2]].forEach(([sx, ry]) => {
  const s = new THREE.Mesh(new THREE.PlaneGeometry(1.9, 0.42), new THREE.MeshBasicMaterial({ map: baksoTex }));
  s.position.set(sx, 2.02, 0); s.rotation.y = ry; cart.add(s);
});
// uap kuah
const steamTex = canvasTex(64, 64, (c) => {
  const g = c.createRadialGradient(32, 32, 2, 32, 32, 30);
  g.addColorStop(0, 'rgba(255,255,255,0.9)'); g.addColorStop(1, 'rgba(255,255,255,0)');
  c.fillStyle = g; c.fillRect(0, 0, 64, 64);
});
const steam = [0, 1, 2, 3, 4].map(() => {
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: steamTex, transparent: true, depthWrite: false }));
  scene.add(s); return s;
});
// kursi plastik untuk pembeli
[[6.0, 17.4, 0xd94c4c], [7.1, 17.6, 0x2f6fd1]].forEach(([x, z, c]) => {
  cyl(0.2, 0.17, 0.42, mat(c), x, 0.21, z, scene, 12);
});

// --- Tiang bendera merah putih (di taman depan) ---
const POLE_X = -11, POLE_Z = 7.5, POLE_H = 7;
box(1.4, 0.3, 1.4, mat(0xbfb8aa), POLE_X, 0.15, POLE_Z);
box(0.9, 0.25, 0.9, mat(0xd8d1c3), POLE_X, 0.42, POLE_Z);
cyl(0.06, 0.08, POLE_H, mat(0xdddddd, { metalness: .6, roughness: .3 }), POLE_X, POLE_H / 2 + 0.5, POLE_Z);
const knobTop = new THREE.Mesh(new THREE.SphereGeometry(0.12, 12, 8), mat(0xd4b06a, { metalness: .7 }));
knobTop.position.set(POLE_X, POLE_H + 0.55, POLE_Z); scene.add(knobTop);
const flagTex = canvasTex(300, 200, (c) => { c.fillStyle = '#ce1126'; c.fillRect(0, 0, 300, 100); c.fillStyle = '#ffffff'; c.fillRect(0, 100, 300, 100); });
const FLAG_W = 2.7, FLAG_H = 1.8;
const flagGeo = new THREE.PlaneGeometry(FLAG_W, FLAG_H, 24, 10); flagGeo.translate(FLAG_W / 2, 0, 0);
const flagBase = flagGeo.attributes.position.array.slice();
const flag = new THREE.Mesh(flagGeo, new THREE.MeshStandardMaterial({ map: flagTex, side: THREE.DoubleSide, roughness: .9 }));
flag.position.set(POLE_X + 0.07, POLE_H - 0.5, POLE_Z); flag.castShadow = true; scene.add(flag);
function waveFlag(t) {
  const pos = flagGeo.attributes.position;
  for (let k = 0; k < pos.count; k++) {
    const x = flagBase[k * 3], y = flagBase[k * 3 + 1];
    const amp = (x / FLAG_W) * 0.28;
    pos.setZ(k, Math.sin(x * 2.4 - t * 5.5) * amp + Math.sin(y * 1.7 + t * 3) * amp * 0.25);
    pos.setY(k, y - (x / FLAG_W) * 0.08);
  }
  pos.needsUpdate = true; flagGeo.computeVertexNormals();
}
// umbul-umbul merah putih di trotoar
const pennant = new THREE.ShapeGeometry(new THREE.Shape([new THREE.Vector2(-0.18, 0), new THREE.Vector2(0.18, 0), new THREE.Vector2(0, -0.4)]));
for (let k = 0; k < 16; k++) {
  const p = new THREE.Mesh(pennant, new THREE.MeshStandardMaterial({ color: k % 2 ? 0xffffff : 0xce1126, side: THREE.DoubleSide }));
  p.position.set(-9.3 + k * 1.24, 2.55, 11.3); scene.add(p);
}
box(19.6, 0.02, 0.02, mat(0x444444), 0, 2.56, 11.3);
[-9.8, 9.8].forEach(x => cyl(0.05, 0.05, 2.6, mat(0x777777), x, 1.3, 11.3));
function tree(x, z) {
  cyl(0.18, 0.26, 2.2, mat(0x6b4a33), x, 1.1, z);
  const top = new THREE.Mesh(new THREE.IcosahedronGeometry(1.4, 0), mat(0x3e8f4a, { flatShading: true }));
  top.position.set(x, 3.1, z); top.castShadow = true; scene.add(top);
}
[[-21, 8], [-21, 15], [21, 8], [21, 15], [-21, -4], [21, -4], [-21, -13], [21, -13], [-14, 14], [13.5, 13], [11, 7]].forEach(([x, z]) => tree(x, z));

/* =========================================================
 * 8. Karakter agent
 * ========================================================= */
const skin = mat(0xf1c9a5);
function makeLeg(m) {
  const thigh = new THREE.Group();
  const tm = new THREE.Mesh(new THREE.CapsuleGeometry(0.1, 0.2, 4, 8), m); tm.position.y = -0.19; tm.castShadow = true; thigh.add(tm);
  const shin = new THREE.Group(); shin.position.y = -0.38; thigh.add(shin);
  const sm = new THREE.Mesh(new THREE.CapsuleGeometry(0.09, 0.2, 4, 8), m); sm.position.y = -0.19; sm.castShadow = true; shin.add(sm);
  const foot = new THREE.Mesh(new THREE.BoxGeometry(0.17, 0.08, 0.28), mat(0x222222)); foot.position.set(0, -0.36, 0.05); shin.add(foot);
  return { thigh, shin };
}
function makeArm(m) {
  const g = new THREE.Group();
  const am = new THREE.Mesh(new THREE.CapsuleGeometry(0.08, 0.34, 4, 8), m); am.position.y = -0.24; am.castShadow = true; g.add(am);
  const hand = new THREE.Mesh(new THREE.SphereGeometry(0.075, 10, 8), skin); hand.position.y = -0.47; g.add(hand);
  return g;
}
function makeCharacter(hex) {
  const color = new THREE.Color(hex);
  const root = new THREE.Group();
  const hips = new THREE.Group(); hips.position.y = 0.76; root.add(hips);
  const pants = mat(color.clone().multiplyScalar(0.45));
  const legL = makeLeg(pants), legR = makeLeg(pants);
  legL.thigh.position.x = -0.14; legR.thigh.position.x = 0.14;
  hips.add(legL.thigh, legR.thigh);
  const body = new THREE.Mesh(new THREE.CapsuleGeometry(0.28, 0.4, 6, 12), mat(color));
  body.position.y = 0.46; body.castShadow = true; hips.add(body);
  const head = new THREE.Group(); head.position.y = 1.16; hips.add(head);
  const skull = new THREE.Mesh(new THREE.SphereGeometry(0.25, 22, 16), skin); skull.castShadow = true; head.add(skull);
  const hair = new THREE.Mesh(new THREE.SphereGeometry(0.265, 22, 16, 0, Math.PI * 2, 0, Math.PI / 2.1), mat(0x2b1d14));
  hair.position.y = 0.03; hair.rotation.x = -0.25; head.add(hair);
  const eyes = new THREE.Group(); head.add(eyes);
  [-0.09, 0.09].forEach(x => {
    const e = new THREE.Mesh(new THREE.SphereGeometry(0.035, 8, 6), new THREE.MeshBasicMaterial({ color: 0x111111 }));
    e.position.set(x, 0.02, 0.23); eyes.add(e);
  });
  const armL = makeArm(mat(color)), armR = makeArm(mat(color));
  armL.position.set(-0.36, 0.76, 0); armR.position.set(0.36, 0.76, 0);
  hips.add(armL, armR);
  const pad = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.08, 0.2), mat(0x1c1c22));
  pad.position.set(0, 0.42, 0.52); pad.visible = false; hips.add(pad);
  [-0.12, 0.12].forEach(x => { const b = box(0.06, 0.03, 0.06, new THREE.MeshBasicMaterial({ color: x < 0 ? 0xff5c5c : 0x2fd2ff }), x, 0.05, 0, pad); b.castShadow = false; });
  // gelas teh di tangan kanan (dipakai di pantry)
  const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.06, 0.15, 12), mat(0xffffff));
  cup.position.set(0, -0.5, 0.08); cup.visible = false; armR.add(cup);
  // mangkok bakso di tangan kiri
  const bowl = new THREE.Group(); bowl.position.set(0.05, -0.52, 0.06); bowl.visible = false; armL.add(bowl);
  const bw = new THREE.Mesh(new THREE.CylinderGeometry(0.15, 0.09, 0.1, 14), mat(0xffffff)); bowl.add(bw);
  const soup = new THREE.Mesh(new THREE.CylinderGeometry(0.135, 0.135, 0.02, 14), mat(0xc98a3c)); soup.position.y = 0.04; bowl.add(soup);
  [-0.05, 0.05].forEach(x => { const b = new THREE.Mesh(new THREE.SphereGeometry(0.045, 8, 6), mat(0x8a6a4f)); b.position.set(x, 0.07, 0); bowl.add(b); });
  return { root, hips, legL, legR, body, head, eyes, armL, armR, pad, cup, bowl };
}

const zTex = textTexture('Z', { w: 128, h: 128, color: '#c7d0ff', font: '800 100px system-ui' });
function makeZzz() {
  const g = new THREE.Group();
  const zs = [0, 1, 2].map(() => {
    const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: zTex, transparent: true, depthWrite: false }));
    g.add(s); return s;
  });
  g.visible = false; scene.add(g);
  return { g, zs };
}

/* NPC statis: resepsionis & tukang bakso (tidak dibaca dari Hermes) */
function npcLabel(name, sub, pos) {
  const el = document.createElement('div'); el.className = 'tag';
  el.innerHTML = `<span class="name" style="border-color:#5a4636">${name}</span><span class="st" style="color:#d9c7a8">${sub}</span>`;
  const l = new CSS2DObject(el); l.position.copy(pos); scene.add(l); return l;
}
const receptionist = makeCharacter(0x9c2b3a);
receptionist.root.position.set(RCP_X, 0, RCP_Z); scene.add(receptionist.root);
const bun = new THREE.Mesh(new THREE.SphereGeometry(0.13, 12, 10), mat(0x2b1d14));
bun.position.set(0, 0.12, -0.22); receptionist.head.add(bun);
npcLabel('🛎️ Resepsionis', 'Menunggu tamu', new THREE.Vector3(RCP_X, 3.0, RCP_Z));
const vendor = makeCharacter(0x3f7d4a);
vendor.root.position.set(CART_X + 1.15, 0, CART_Z); vendor.root.rotation.y = -Math.PI / 2; scene.add(vendor.root);
const caping = new THREE.Mesh(new THREE.ConeGeometry(0.5, 0.28, 18), mat(0xc9a86a, { flatShading: true }));
caping.position.y = 0.3; caping.castShadow = true; vendor.head.add(caping);
const towel = box(0.08, 0.04, 0.5, mat(0xffffff), 0, 0.72, 0.18, vendor.hips); towel.rotation.z = 0.3;   // handuk di bahu
npcLabel('🍜 Tukang Bakso', 'Bakso! Bakso!', new THREE.Vector3(CART_X + 1.15, 3.0, CART_Z));

function animateNPC(t) {
  // resepsionis: duduk, sesekali mengetik, menoleh ke pintu, melambai
  const r = receptionist;
  sitLegs(r, 0.58);
  r.armL.rotation.set(-1.3, 0, 0); r.armR.rotation.set(-1.3, 0, 0);
  r.head.rotation.set(0, Math.sin(t * 0.4) * 0.5 + 0.25, 0);
  const rp = t % 14;
  if (rp < 4) { r.armL.rotation.x = -1.3 + Math.sin(t * 16) * 0.1; r.armR.rotation.x = -1.3 + Math.cos(t * 16) * 0.1; r.head.rotation.set(0.15, 0.6, 0); }
  else if (rp > 11 && rp < 13) { r.armR.rotation.set(-2.8, 0, -0.3 + Math.sin(t * 12) * 0.35); r.head.rotation.set(0, 0, 0); }
  // tukang bakso: berdiri, menyendok kuah, sesekali "ting ting" memukul mangkok
  const v = vendor;
  v.hips.position.y = 0.76;
  v.armL.rotation.set(-0.9, 0, 0);
  const vp = t % 9;
  v.armR.rotation.set(-1.1 + Math.sin(t * 2.5) * 0.35, 0, Math.sin(t * 2.5) * 0.15);
  v.head.rotation.set(0.2, Math.sin(t * 0.6) * 0.4, 0);
  if (vp < 1.2) { v.armR.rotation.set(-1.6 + Math.abs(Math.sin(t * 14)) * 0.4, 0, 0.3); v.armL.rotation.set(-1.6, 0, -0.3); }
  // uap kuah
  steam.forEach((s, k) => {
    const f = (t * 0.35 + k / steam.length) % 1;
    s.position.set(CART_X + Math.sin(f * 6 + k) * 0.12, 1.8 + f * 1.1, CART_Z + 0.5);
    s.scale.setScalar(0.25 + f * 0.5); s.material.opacity = 0.55 * Math.sin(f * Math.PI);
  });
}

/* Spot per agent di tiap ruangan.
   in = jalur dari HUB ruangan menuju spot (titik pertama = hub). */
const queueZ = spread(14.5, 1.1, 2.4);
function spotsFor(i) {
  const dx = deskX[i], sx = seatX[i], cx = chairX[i], bx = bedX[i];
  return {
    kerja:  { room: 'kerja', pose: 'desk', pos: new THREE.Vector3(dx, 0, -11.75), rotY: Math.PI,
              in: [HUB.kerja, [dx + 1.25, -8.6], [dx + 1.25, -11.75], [dx, -11.75]] },
    santai: { room: 'santai', pose: 'sofa', pos: new THREE.Vector3(sx, 0, SOFA_Z), rotY: Math.PI,
              in: [HUB.santai, [sofaR + 0.8, -2.5], [sx, -2.5], [sx, SOFA_Z]] },
    pantry: { room: 'pantry', pose: 'eat', pos: new THREE.Vector3(cx, 0, CHAIR_Z), rotY: 0,
              in: [HUB.pantry, [cx - 0.58, -3.2], [cx - 0.58, CHAIR_Z], [cx, CHAIR_Z]] },
    bakso:  { room: 'luar', pose: 'bakso', pos: new THREE.Vector3(5.6, 0, queueZ[i]), rotY: Math.PI / 2,
              in: [HUB.luar, [5.6, queueZ[i]]] },
    tidur:  { room: 'tidur', pose: 'bed', pos: new THREE.Vector3(bx, MATTRESS_TOP + 0.28, PILLOW_Z + 1.95), rotY: 0,
              in: [HUB.tidur, [bx + 1.3, -8.8], [bx + 1.3, -12.2], [bx, -12.2]] },
  };
}
// Rute antar ruangan lewat pintu (BFS)
function routeRooms(a, b) {
  const prev = { [a]: null }, q = [a];
  while (q.length) { const r = q.shift(); if (r === b) break;
    Object.keys(ADJ[r]).forEach(n => { if (!(n in prev)) { prev[n] = r; q.push(n); } }); }
  const out = []; for (let r = b; r; r = prev[r]) out.unshift(r); return out;
}
function pathVia(fromRoom, spot) {
  const rooms = routeRooms(fromRoom, spot.room), pts = [];
  for (let k = 0; k < rooms.length - 1; k++) {
    const d = DOORS[ADJ[rooms[k]][rooms[k + 1]]];
    if (k > 0) pts.push(HUB[rooms[k]]);
    pts.push(d.side[rooms[k]], d.c, d.side[rooms[k + 1]]);
  }
  return pts.concat(spot.in);
}

const agents = {};
AGENTS.forEach((a, i) => {
  const c = makeCharacter(a.color);
  scene.add(c.root);
  const lamp = new THREE.Mesh(new THREE.SphereGeometry(0.12, 14, 10),
    new THREE.MeshStandardMaterial({ color: STATUS_COLOR.idle, emissive: STATUS_COLOR.idle, emissiveIntensity: .9 }));
  scene.add(lamp);
  const ring = new THREE.Mesh(new THREE.TorusGeometry(0.24, 0.022, 8, 36), new THREE.MeshBasicMaterial({ color: STATUS_COLOR.idle }));
  scene.add(ring);
  const el = document.createElement('div');
  el.className = 'tag';
  el.innerHTML = `<span class="name"><span class="dot"></span>${a.label}</span><span class="st idle">Idle</span>`;
  el.addEventListener('click', () => focusAgent(a.id));
  const label = new CSS2DObject(el); scene.add(label);
  c.body.userData.agentId = a.id; c.head.children[0].userData.agentId = a.id;
  agents[a.id] = { ...c, i, lamp, ring, el, label, zzz: makeZzz(), spots: spotsFor(i),
    status: null, room: null, path: [], mode: 'sit', spot: null, arrive: null,
    phase: Math.random() * 10, headWorld: new THREE.Vector3() };
});

const V = ([x, z]) => new THREE.Vector3(x, 0, z);
function placeAt(ag, spot) {
  ag.spot = spot; ag.path = []; ag.mode = spot.pose;
  ag.root.position.copy(spot.pos); ag.root.rotation.set(0, spot.rotY, 0);
}
function goTo(ag, room) {
  const target = ag.spots[room];
  if (ag.spot === target) return;
  if (!ag.spot) { placeAt(ag, target); return; }
  let pts;
  if (ag.mode === 'walk') {
    const r = roomAt(ag.root.position.x, ag.root.position.z);
    pts = [HUB[r], ...pathVia(r, target)];
  } else {
    pts = [...ag.spot.in].reverse().slice(1).concat(pathVia(ag.spot.room, target));
  }
  ag.path = pts.map(V);
  ag.root.position.y = 0; ag.root.rotation.set(0, ag.root.rotation.y, 0);
  ag.mode = 'walk'; ag.spot = target; ag.arrive = target;
}

/* =========================================================
 * 9. Pose & animasi
 * ========================================================= */
const WALK_SPEED = 4.2;
const _d = new THREE.Vector3();
function sitLegs(ag, seatY) {
  ag.hips.position.y = seatY;
  ag.legL.thigh.rotation.x = ag.legR.thigh.rotation.x = -Math.PI / 2;
  ag.legL.shin.rotation.x = ag.legR.shin.rotation.x = 1.25;
}
function animateAgent(ag, t, dt) {
  const p = t + ag.phase;
  const { hips, legL, legR, armL, armR, head, eyes, pad, cup, bowl, body } = ag;
  pad.visible = false; cup.visible = false; bowl.visible = false; eyes.scale.y = 1;
  head.rotation.set(0, 0, 0); body.rotation.set(0, 0, 0); body.scale.setScalar(1);

  if (ag.mode === 'walk') {
    const next = ag.path[0];
    if (!next) { placeAt(ag, ag.arrive); }
    else {
      _d.subVectors(next, ag.root.position); _d.y = 0;
      const dist = _d.length(), step = WALK_SPEED * dt;
      if (dist <= step) { ag.root.position.x = next.x; ag.root.position.z = next.z; ag.path.shift(); }
      else {
        ag.root.position.addScaledVector(_d.normalize(), step);
        const want = Math.atan2(_d.x, _d.z);
        let diff = want - ag.root.rotation.y; diff = Math.atan2(Math.sin(diff), Math.cos(diff));
        ag.root.rotation.y += diff * Math.min(1, dt * 12);
      }
      hips.position.y = 0.76 + Math.abs(Math.sin(p * 11)) * 0.04;
      const s = Math.sin(p * 11);
      legL.thigh.rotation.x = s * 0.6; legR.thigh.rotation.x = -s * 0.6;
      legL.shin.rotation.x = Math.max(0, -s) * 0.7; legR.shin.rotation.x = Math.max(0, s) * 0.7;
      armL.rotation.set(-s * 0.5, 0, 0); armR.rotation.set(s * 0.5, 0, 0);
      return;
    }
  }
  armL.rotation.set(0, 0, 0); armR.rotation.set(0, 0, 0);

  if (ag.mode === 'desk') {
    sitLegs(ag, 0.58);
    if (ag.status === 'kerja') {
      armL.rotation.x = -1.25 + Math.sin(p * 18) * 0.12;
      armR.rotation.x = -1.25 + Math.cos(p * 18) * 0.12;
      head.rotation.x = 0.12 + Math.sin(p * 2) * 0.04;
    } else {                      // error: pegang kepala
      armL.rotation.set(-2.6, 0, 0.5); armR.rotation.set(-2.6, 0, -0.5);
      head.rotation.x = 0.35 + Math.sin(p * 3) * 0.05;
    }
  } else if (ag.mode === 'sofa') {
    sitLegs(ag, 0.55);
    pad.visible = true;
    const intense = ag.status === 'selesai' ? 1 : 0.6;
    armL.rotation.x = -1.05 + Math.sin(p * 14) * 0.06 * intense;
    armR.rotation.x = -1.05 + Math.cos(p * 16) * 0.06 * intense;
    head.rotation.x = -0.08; head.rotation.y = Math.sin(p * 0.7) * 0.08;
    body.rotation.z = Math.sin(p * 1.3) * 0.06 * intense;
    const every = ag.status === 'selesai' ? 7 : 16;
    if ((p % every) < 1.1) {
      const k = Math.sin(((p % every) / 1.1) * Math.PI);
      armL.rotation.x = armR.rotation.x = -1.05 - k * 1.8;
      hips.position.y = 0.55 + k * 0.18;
    }
  } else if (ag.mode === 'eat') {
    sitLegs(ag, 0.53);
    cup.visible = true;
    armL.rotation.x = -1.15 + Math.sin(p * 2) * 0.05;
    armR.rotation.x = -1.15;
    head.rotation.y = Math.sin(p * 0.5) * 0.35;           // ngobrol, menoleh ke teman
    const every = 6, ph = p % every;
    if (ph < 1.6) {                                         // minum teh
      const k = Math.sin((ph / 1.6) * Math.PI);
      armR.rotation.x = -1.15 - k * 1.45; armR.rotation.z = -k * 0.35;
      head.rotation.x = -k * 0.25; head.rotation.y = 0;
    }
    if (ag.status === 'selesai' && (p % 11) < 0.5) hips.position.y = 0.53 + Math.sin((p % 11) / 0.5 * Math.PI) * 0.1;
  } else if (ag.mode === 'bakso') {
    // berdiri di depan gerobak sambil makan bakso
    hips.position.y = 0.76;
    legL.thigh.rotation.x = legR.thigh.rotation.x = 0;
    legL.shin.rotation.x = legR.shin.rotation.x = 0;
    bowl.visible = true;
    armL.rotation.set(-1.25, 0, 0.35);
    const ph = p % 2.6;
    const k = ph < 1.0 ? Math.sin((ph / 1.0) * Math.PI) : 0;      // suap
    armR.rotation.set(-1.2 - k * 1.2, 0, -0.35 - k * 0.2);
    head.rotation.set(0.25 - k * 0.3, Math.sin(p * 0.4) * 0.3, 0);
    if (ag.status === 'selesai' && (p % 9) < 0.5) hips.position.y = 0.76 + Math.sin((p % 9) / 0.5 * Math.PI) * 0.12;
  } else if (ag.mode === 'bed') {
    ag.root.rotation.set(-Math.PI / 2, 0, 0);
    hips.position.y = 0.76;
    legL.thigh.rotation.x = legR.thigh.rotation.x = 0;
    legL.shin.rotation.x = legR.shin.rotation.x = 0;
    armL.rotation.z = 0.15; armR.rotation.z = -0.15;
    eyes.scale.y = 0.15;
    body.scale.setScalar(1 + Math.sin(p * 1.6) * 0.02);
  }
}

/* Game di TV */
const game = { bx: 256, by: 144, vx: 230, vy: 150, p1: 144, p2: 144, s1: 0, s2: 0 };
function drawGame(dt, players, t) {
  const c = gameCanvas.getContext('2d');
  c.fillStyle = '#0a0f2a'; c.fillRect(0, 0, 512, 288);
  if (!players) {
    c.fillStyle = '#5560a8'; c.font = '700 26px monospace'; c.textAlign = 'center';
    c.fillText('AGENT ARCADE', 256, 120);
    if (Math.floor(t * 2) % 2) { c.fillStyle = '#ffffff'; c.font = '700 22px monospace'; c.fillText('PRESS START', 256, 170); }
    gameTex.needsUpdate = true; return;
  }
  const g = game;
  g.bx += g.vx * dt; g.by += g.vy * dt;
  if (g.by < 10 || g.by > 278) g.vy *= -1;
  g.p1 += Math.sign(g.by - g.p1) * Math.min(Math.abs(g.by - g.p1), 190 * dt);
  g.p2 += Math.sign(g.by - g.p2) * Math.min(Math.abs(g.by - g.p2), 175 * dt);
  if (g.bx < 30 && Math.abs(g.by - g.p1) < 34) g.vx = Math.abs(g.vx);
  if (g.bx > 482 && Math.abs(g.by - g.p2) < 34) g.vx = -Math.abs(g.vx);
  if (g.bx < 0) { g.s2++; Object.assign(g, { bx: 256, by: 144 }); }
  if (g.bx > 512) { g.s1++; Object.assign(g, { bx: 256, by: 144 }); }
  c.strokeStyle = '#2a3366'; c.setLineDash([8, 10]); c.beginPath(); c.moveTo(256, 0); c.lineTo(256, 288); c.stroke(); c.setLineDash([]);
  c.fillStyle = '#ff5c8a'; c.fillRect(16, g.p1 - 30, 10, 60);
  c.fillStyle = '#2fd2ff'; c.fillRect(486, g.p2 - 30, 10, 60);
  c.fillStyle = '#ffffff'; c.beginPath(); c.arc(g.bx, g.by, 7, 0, Math.PI * 2); c.fill();
  c.font = '700 34px monospace'; c.textAlign = 'center';
  c.fillText(g.s1 % 10, 210, 44); c.fillText(g.s2 % 10, 302, 44);
  c.font = '600 14px monospace'; c.fillStyle = '#9aa6ff'; c.fillText(players + ' PLAYER' + (players > 1 ? 'S' : ''), 256, 274);
  gameTex.needsUpdate = true;
}

/* =========================================================
 * 10. Data dari api.php
 * ========================================================= */
let lastList = [];
async function poll() {
  try {
    const res = await fetch('api.php', { cache: 'no-store' });
    if (res.status === 401) { location.reload(); return; }
    const data = await res.json();
    document.getElementById('conn').className = 'dot selesai';
    lastList = data.agents; applyData(data.agents);
  } catch (e) {
    document.getElementById('conn').className = 'dot error';
  }
}
function applyData(list) {
  const counts = { kerja: 0, selesai: 0, idle: 0, error: 0, mati: 0 };
  list.forEach(a => {
    counts[a.status] = (counts[a.status] || 0) + 1;
    const ag = agents[a.id]; if (!ag) return;
    ag.status = a.status;
    ag.room = roomFor(a.status, ag.i);
    goTo(ag, ag.room);
    const c = STATUS_COLOR[a.status] ?? STATUS_COLOR.idle;
    ag.lamp.material.color.setHex(c); ag.lamp.material.emissive.setHex(c); ag.ring.material.color.setHex(c);
    ag.el.querySelector('.dot').className = 'dot ' + a.status;
    const st = ag.el.querySelector('.st');
    st.className = 'st ' + a.status; st.textContent = STATUS_LABEL[a.status] || a.status;
  });
  Object.keys(counts).forEach(k => { const el = document.getElementById('c-' + k); if (el) el.textContent = counts[k]; });
  renderCards(list);
  drawWallScreen(list);
}

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
function ago(sec) {
  if (sec == null) return '—';
  if (sec < 60) return Math.round(sec) + ' detik lalu';
  if (sec < 3600) return Math.round(sec / 60) + ' menit lalu';
  if (sec < 86400) return Math.round(sec / 3600) + ' jam lalu';
  return Math.round(sec / 86400) + ' hari lalu';
}
const openLogs = new Set();
let activeId = null;
function renderCards(list) {
  const wrap = document.getElementById('cards');
  wrap.innerHTML = list.map(a => `
    <div class="card ${a.id === activeId ? 'active' : ''}" data-id="${a.id}" style="--accent:${a.color}">
      <div class="head">
        <div class="who"><span class="avatar"></span>${esc(a.label)}${a.demo ? '<span class="demo">DEMO</span>' : ''}</div>
        <span class="pill ${a.status}">${STATUS_LABEL[a.status] || a.status}</span>
      </div>
      <div class="role">${esc(a.role)}</div>
      ${a.error ? `<div class="row" style="color:var(--error)">${esc(a.error)}</div>` : ''}
      <div class="row"><span class="k">Lokasi:</span> ${ROOM_LABEL[agents[a.id]?.room] || '—'}</div>
      <div class="row"><span class="k">Keterangan:</span> ${esc(a.note || '—')}</div>
      <div class="row"><span class="k">Tugas:</span> ${esc(a.task || 'Belum ada tugas')}</div>
      <div class="row"><span class="k">Tool terakhir:</span> ${esc(a.last_tool || '—')}</div>
      <div class="row"><span class="k">Aktivitas terakhir:</span> ${ago(a.age)}</div>
      ${a.session_title ? `<div class="row"><span class="k">Sesi:</span> ${esc(a.session_title)}</div>` : ''}
      ${a.gateway ? `<div class="row"><span class="k">Gateway:</span> ${esc(a.gateway.state ?? 'tidak diketahui')}</div>` : ''}
      <div class="stats">
        <div class="stat"><div class="v">${a.today?.sessions ?? '—'}</div><div class="l">sesi hari ini</div></div>
        <div class="stat"><div class="v">${a.today ? Number(a.today.tokens).toLocaleString('id-ID') : '—'}</div><div class="l">token hari ini</div></div>
        <div class="stat"><div class="v">${a.today ? '$' + Number(a.today.cost).toFixed(3) : '—'}</div><div class="l">biaya</div></div>
      </div>
      ${a.log?.length ? `<details ${openLogs.has(a.id) ? 'open' : ''} data-log="${a.id}"><summary>Log aktivitas</summary><ul class="log">
        ${a.log.map(l => `<li><span class="r">${esc(l.role)}${l.tool ? ' · ' + esc(l.tool) : ''}</span> ${esc(l.text)}</li>`).join('')}
      </ul></details>` : ''}
    </div>`).join('');
  wrap.querySelectorAll('.card').forEach(c => c.addEventListener('click', e => {
    if (e.target.closest('details')) return;
    focusAgent(c.dataset.id);
  }));
  wrap.querySelectorAll('details').forEach(d => d.addEventListener('toggle', () => {
    d.open ? openLogs.add(d.dataset.log) : openLogs.delete(d.dataset.log);
  }));
}
function drawWallScreen(list) {
  const c = wallCanvas.getContext('2d');
  c.fillStyle = '#0b1220'; c.fillRect(0, 0, 1024, 384);
  c.fillStyle = '#7f8ea3'; c.font = '600 30px system-ui'; c.textAlign = 'left'; c.fillText('MISSION CONTROL', 40, 60);
  c.fillStyle = '#4b5a70'; c.font = '24px system-ui'; c.fillText(new Date().toLocaleTimeString('id-ID'), 820, 60);
  list.forEach((a, i) => {
    const y = 130 + i * 80;
    const col = '#' + (STATUS_COLOR[a.status] ?? STATUS_COLOR.idle).toString(16).padStart(6, '0');
    c.fillStyle = a.color; c.fillRect(40, y - 34, 14, 50);
    c.fillStyle = '#e6edf3'; c.font = '600 36px system-ui'; c.fillText(a.label, 74, y);
    c.fillStyle = col; c.beginPath(); c.arc(470, y - 10, 13, 0, Math.PI * 2); c.fill();
    c.font = '700 30px system-ui'; c.fillText((STATUS_LABEL[a.status] || a.status).toUpperCase(), 498, y);
  });
  wallTex.needsUpdate = true;
}

/* =========================================================
 * 11. Kamera
 * ========================================================= */
let camTween = null;
function tweenCam(pos, target) {
  camTween = { t: 0, fromPos: camera.position.clone(), fromTarget: controls.target.clone(),
               pos: new THREE.Vector3(...pos), target: new THREE.Vector3(...target) };
}
document.querySelectorAll('[data-room]').forEach(b => b.addEventListener('click', () => {
  activeId = null; document.querySelectorAll('.card').forEach(c => c.classList.remove('active'));
  const v = VIEWS[b.dataset.room]; tweenCam(v.pos, v.target);
}));
function focusAgent(id) {
  activeId = activeId === id ? null : id;
  document.querySelectorAll('.card').forEach(c => c.classList.toggle('active', c.dataset.id === activeId));
  if (!activeId) { tweenCam(VIEWS.all.pos, VIEWS.all.target); return; }
  const h = agents[id].headWorld;
  tweenCam([h.x + 2.5, h.y + 3.5, h.z + 6.5], [h.x, h.y - 0.5, h.z]);
  document.querySelector(`.card[data-id="${id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
const raycaster = new THREE.Raycaster(), pointer = new THREE.Vector2();
renderer.domElement.addEventListener('click', e => {
  const r = renderer.domElement.getBoundingClientRect();
  pointer.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
  raycaster.setFromCamera(pointer, camera);
  const hit = raycaster.intersectObjects(scene.children, true).find(h => h.object.userData.agentId);
  if (hit) focusAgent(hit.object.userData.agentId);
});

/* =========================================================
 * 12. Loop animasi
 * ========================================================= */
const clock = new THREE.Clock();
const tmp = new THREE.Vector3(), UP_LIE = new THREE.Vector3(0, 0.75, 0), UP = new THREE.Vector3(0, 0.62, 0), UP_LBL = new THREE.Vector3(0, 0.5, 0);
function animate() {
  requestAnimationFrame(animate);
  const dt = Math.min(clock.getDelta(), 0.05);
  const t = clock.elapsedTime;
  let players = 0;

  Object.values(agents).forEach(ag => {
    if (!ag.spot) return;
    animateAgent(ag, t, dt);
    if (ag.mode === 'sofa') players++;
    ag.head.getWorldPosition(ag.headWorld);
    const lying = ag.mode === 'bed';
    tmp.copy(ag.headWorld).add(lying ? UP_LIE : UP);
    ag.lamp.position.copy(tmp); ag.ring.position.copy(tmp);
    ag.label.position.copy(tmp).add(UP_LBL);
    const pulse = ag.status === 'kerja';
    ag.ring.visible = pulse || ag.status === 'selesai';
    if (pulse) { ag.ring.rotation.x = t * 3; ag.ring.rotation.y = t * 2; ag.lamp.scale.setScalar(1 + Math.sin(t * 6) * 0.15); }
    else { ag.ring.rotation.set(Math.PI / 2, 0, 0); ag.lamp.scale.setScalar(1); }
    ag.zzz.g.visible = lying;
    if (lying) {
      ag.zzz.g.position.copy(ag.headWorld); ag.zzz.g.position.x += 0.3; ag.zzz.g.position.y += 0.3;
      ag.zzz.zs.forEach((s, k) => {
        const f = ((t * 0.45 + k / 3) % 1);
        s.position.set(f * 0.5, f * 1.2, 0); s.scale.setScalar(0.18 + f * 0.25);
        s.material.opacity = Math.sin(f * Math.PI);
      });
    }
  });

  // pintu terbuka kalau ada agent di dekatnya
  doors.forEach(d => {
    let near = false;
    Object.values(agents).forEach(ag => {
      if (ag.mode === 'walk' && Math.hypot(ag.root.position.x - d.center.x, ag.root.position.z - d.center.z) < 2.0) near = true;
    });
    d.open += ((near ? 1.45 : 0) - d.open) * Math.min(1, dt * 6);
    d.pivot.rotation.y = d.open * d.dir;
  });

  AGENTS.forEach((a, i) => {
    const ag = agents[a.id], on = ag.mode === 'desk' && ag.status === 'kerja';
    monitors[i].screen.material.emissiveIntensity = on ? 0.9 + Math.sin(t * 9 + i) * 0.25 : (ag.mode === 'desk' ? 0.3 : 0.04);
    monitors[i].light.intensity = on ? 1.6 : 0;
    const sleeping = ag.mode === 'bed', bed = beds[i];
    bed.blanket.scale.y += ((sleeping ? 0.7 : 0.12) - bed.blanket.scale.y) * Math.min(1, dt * 4);
    bed.blanket.position.y = 0.62 + bed.blanket.scale.y / 2;
    bed.lamp.intensity = sleeping ? 1.2 : 0;
    bed.shade.material.emissiveIntensity = sleeping ? 0.9 : 0.15;
  });

  animateNPC(t);
  drawGame(dt, players, t);
  tvLight.intensity = players ? 2.2 + Math.sin(t * 7) * 0.4 : 0.3;
  consoleLed.material.color.setHex(players ? 0x2fd2ff : 0x333333);
  waveFlag(t);

  if (camTween) {
    camTween.t = Math.min(1, camTween.t + dt * 1.6);
    const e = 1 - Math.pow(1 - camTween.t, 3);
    camera.position.lerpVectors(camTween.fromPos, camTween.pos, e);
    controls.target.lerpVectors(camTween.fromTarget, camTween.target, e);
    if (camTween.t >= 1) camTween = null;
  } else if (activeId && agents[activeId].mode === 'walk') {
    const h = agents[activeId].headWorld;
    tmp.set(h.x, h.y - 0.5, h.z); controls.target.lerp(tmp, 0.08);
  }
  controls.update();
  renderer.render(scene, camera);
  labelRenderer.render(scene, camera);
}

setInterval(() => document.getElementById('clock').textContent = new Date().toLocaleTimeString('id-ID'), 1000);
// cek pergantian Santai <-> Pantry walau data tidak berubah
setInterval(() => { if (lastList.length) applyData(lastList); }, 15000);
resize();
animate();
poll();
setInterval(poll, 3000);
</script>
<?php endif; ?>
</body>
</html>

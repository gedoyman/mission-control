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
      <div class="chip btn" data-room="santai">🎮 Santai</div>
      <div class="chip btn" data-room="kerja">💻 Kerja</div>
      <div class="chip btn" data-room="tidur">🛏️ Tidur</div>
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
// Status -> ruangan
const ROOM_OF = { kerja: 'kerja', error: 'kerja', idle: 'santai', selesai: 'santai', mati: 'tidur' };
const ROOM_LABEL = { kerja: 'Ruang Kerja', santai: 'Ruang Santai', tidur: 'Ruang Tidur' };

/* =========================================================
 * 1. Scene dasar
 * ========================================================= */
const stage = document.getElementById('stage');
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x0e1116);
scene.fog = new THREE.Fog(0x0e1116, 40, 75);

const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 150);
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
controls.minDistance = 4; controls.maxDistance = 55;

const VIEWS = {
  all:    { pos: [0, 19, 25],   target: [0, 0.5, -2] },
  santai: { pos: [-14, 8, 10],  target: [-14, 1, -3] },
  kerja:  { pos: [0, 8, 10],    target: [0, 1, -2.5] },
  tidur:  { pos: [14, 8, 9],    target: [14, 0.8, -4] },
};
camera.position.set(...VIEWS.all.pos); controls.target.set(...VIEWS.all.target);

function resize() {
  const w = stage.clientWidth, h = stage.clientHeight;
  renderer.setSize(w, h); labelRenderer.setSize(w, h);
  camera.aspect = w / h; camera.updateProjectionMatrix();
}
addEventListener('resize', resize);

/* Cahaya */
scene.add(new THREE.HemisphereLight(0xcfe0ff, 0x1a1f28, 1.0));
const sun = new THREE.DirectionalLight(0xffffff, 1.2);
sun.position.set(4, 18, 12); sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
Object.assign(sun.shadow.camera, { left: -24, right: 24, top: 14, bottom: -14, far: 50 });
scene.add(sun);

/* Helper geometri */
const mat = (color, extra = {}) => new THREE.MeshStandardMaterial({ color, roughness: .8, ...extra });
function box(w, h, d, material, x = 0, y = 0, z = 0, parent = scene) {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
  m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true;
  parent.add(m); return m;
}
function textTexture(text, { w = 1024, h = 160, color = '#cfd8e3', bg = null, font = '700 84px system-ui' } = {}) {
  const c = document.createElement('canvas'); c.width = w; c.height = h;
  const x = c.getContext('2d');
  if (bg) { x.fillStyle = bg; x.fillRect(0, 0, w, h); }
  x.fillStyle = color; x.font = font; x.textAlign = 'center'; x.textBaseline = 'middle';
  x.fillText(text, w / 2, h / 2);
  const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; return t;
}
function sign(text, x, y, z, color) {
  const m = new THREE.Mesh(new THREE.PlaneGeometry(6, 0.95),
    new THREE.MeshBasicMaterial({ map: textTexture(text, { color }), transparent: true }));
  m.position.set(x, y, z); scene.add(m);
}

/* =========================================================
 * 2. Denah: 3 ruangan berjajar
 *    Santai x[-21,-7] · Kerja x[-7,7] · Tidur x[7,21]
 *    Lorong di depan (z ≈ 3.5) menghubungkan ketiganya
 * ========================================================= */
const HALL_Z = 3.6;
function floor(x, w, color) {
  const f = new THREE.Mesh(new THREE.PlaneGeometry(w, 14), mat(color));
  f.rotation.x = -Math.PI / 2; f.position.set(x, 0, -1); f.receiveShadow = true; scene.add(f);
}
floor(-14, 14, 0x2a2238);   // santai: ungu gelap
floor(0, 14, 0x1b212b);     // kerja: abu
floor(14, 14, 0x1d2433);    // tidur: biru gelap
const hall = new THREE.Mesh(new THREE.PlaneGeometry(42, 2.2), mat(0x232a35));
hall.rotation.x = -Math.PI / 2; hall.position.set(0, 0.005, HALL_Z); hall.receiveShadow = true; scene.add(hall);

const wallMat = mat(0x242b37);
box(42, 4.5, 0.3, wallMat, 0, 2.25, -8);                 // dinding belakang
box(0.3, 4.5, 14, wallMat, -21, 2.25, -1);               // kiri
box(0.3, 4.5, 14, wallMat, 21, 2.25, -1);                // kanan
box(0.3, 4.5, 9.6, wallMat, -7, 2.25, -3.2);             // sekat santai|kerja (pintu di depan)
box(0.3, 4.5, 9.6, wallMat, 7, 2.25, -3.2);              // sekat kerja|tidur

sign('RUANG SANTAI', -14, 3.95, -7.84, '#c9a7ff');
sign('RUANG KERJA', 0, 3.95, -7.84, '#ffd58a');
sign('RUANG TIDUR', 14, 3.95, -7.84, '#a9b8ff');

function plant(x, z) {
  box(0.55, 0.55, 0.55, mat(0x6b4a33), x, 0.28, z);
  const leaf = new THREE.Mesh(new THREE.IcosahedronGeometry(0.6, 0), mat(0x2f8f5b, { flatShading: true }));
  leaf.position.set(x, 1.1, z); leaf.castShadow = true; scene.add(leaf);
}
plant(-6.3, -7.3); plant(6.3, -7.3); plant(-20.3, 1.8);

/* ---------- Spot (tempat duduk / tidur) per agent ---------- */
const spread = (center, gap, maxSpan) => {
  const g = N > 1 ? Math.min(gap, maxSpan / (N - 1)) : 0;
  return AGENTS.map((_, i) => center + (i - (N - 1) / 2) * g);
};
const deskX = spread(0, 4, 10.5);
const seatX = spread(-14, 1.25, 9);
const bedX  = spread(14, 3.9, 11);

/* =========================================================
 * 3. RUANG KERJA — meja, monitor, kursi, layar ringkasan
 * ========================================================= */
const monitors = [];
deskX.forEach((x, i) => {
  const color = new THREE.Color(AGENTS[i].color);
  box(2.6, 0.1, 1.3, mat(0x8a6a4f), x, 1.0, -2.0);
  [[-1.2, -2.55], [1.2, -2.55], [-1.2, -1.45], [1.2, -1.45]].forEach(([dx, z]) => box(0.09, 1, 0.09, mat(0x3a3f48), x + dx, 0.5, z));
  box(1.4, 0.88, 0.07, mat(0x111418), x, 1.65, -2.45);
  box(0.09, 0.4, 0.09, mat(0x111418), x, 1.25, -2.5);
  const screen = new THREE.Mesh(new THREE.PlaneGeometry(1.28, 0.76),
    new THREE.MeshStandardMaterial({ color: 0x0b0f14, emissive: color, emissiveIntensity: 0.05 }));
  screen.position.set(x, 1.65, -2.41); scene.add(screen);
  const light = new THREE.PointLight(color, 0, 3.5); light.position.set(x, 1.6, -1.9); scene.add(light);
  box(0.8, 0.03, 0.26, mat(0x2a2f37), x, 1.07, -1.75);
  // kursi
  box(0.85, 0.1, 0.85, mat(0x2b3240), x, 0.5, -0.75);
  box(0.85, 0.85, 0.1, mat(0x2b3240), x, 0.95, -0.3);
  box(0.09, 0.5, 0.09, mat(0x3a3f48), x, 0.25, -0.75);
  monitors.push({ screen, light });
});

// Layar ringkasan di dinding ruang kerja
const wallCanvas = document.createElement('canvas'); wallCanvas.width = 1024; wallCanvas.height = 384;
const wallTex = new THREE.CanvasTexture(wallCanvas); wallTex.colorSpace = THREE.SRGBColorSpace;
box(6.2, 2.4, 0.12, mat(0x0b0e13), 0, 2.45, -7.8);
const wallScreen = new THREE.Mesh(new THREE.PlaneGeometry(5.9, 2.15), new THREE.MeshBasicMaterial({ map: wallTex }));
wallScreen.position.set(0, 2.45, -7.73); scene.add(wallScreen);

/* =========================================================
 * 4. RUANG SANTAI — sofa, TV + konsol game, meja kopi, arcade
 * ========================================================= */
const SOFA_Z = -1.3;
const sofaLen = Math.max(4, (seatX[N - 1] - seatX[0]) + 2);
const sofaMat = mat(0x5b3fa0);
box(sofaLen, 0.45, 1.2, sofaMat, -14, 0.25, SOFA_Z + 0.05);           // dudukan
box(sofaLen, 1.0, 0.35, sofaMat, -14, 0.75, SOFA_Z + 0.6);            // sandaran (menghadap TV)
box(0.35, 0.75, 1.2, sofaMat, -14 - sofaLen / 2 - 0.15, 0.4, SOFA_Z + 0.05);
box(0.35, 0.75, 1.2, sofaMat, -14 + sofaLen / 2 + 0.15, 0.4, SOFA_Z + 0.05);
seatX.forEach(x => box(1.05, 0.08, 1.0, mat(0x6d50b8), x, 0.5, SOFA_Z));   // bantal duduk

// Karpet & meja kopi
const rug = new THREE.Mesh(new THREE.CircleGeometry(3.2, 40), mat(0x3b2c55));
rug.rotation.x = -Math.PI / 2; rug.position.set(-14, 0.01, -4); rug.receiveShadow = true; scene.add(rug);
box(2.2, 0.08, 0.9, mat(0x8a6a4f), -14, 0.45, -4.2);
box(1.9, 0.4, 0.7, mat(0x5a4636), -14, 0.21, -4.2);
box(0.25, 0.18, 0.18, mat(0xd94c4c), -14.5, 0.58, -4.2);  // kaleng minum
box(0.25, 0.18, 0.18, mat(0x3aa0d9), -13.6, 0.58, -4.1);

// TV besar + konsol game
box(5.0, 0.5, 0.8, mat(0x2a2430), -14, 0.25, -7.4);       // rak TV
box(0.9, 0.18, 0.5, mat(0xeeeeee), -15.3, 0.6, -7.35);   // konsol
const consoleLed = box(0.08, 0.04, 0.02, new THREE.MeshBasicMaterial({ color: 0x2fd2ff }), -15.0, 0.62, -7.09);
box(5.2, 2.95, 0.12, mat(0x090a0d), -14, 2.25, -7.78);
const gameCanvas = document.createElement('canvas'); gameCanvas.width = 512; gameCanvas.height = 288;
const gameTex = new THREE.CanvasTexture(gameCanvas); gameTex.colorSpace = THREE.SRGBColorSpace;
const tv = new THREE.Mesh(new THREE.PlaneGeometry(4.9, 2.7), new THREE.MeshBasicMaterial({ map: gameTex }));
tv.position.set(-14, 2.25, -7.71); scene.add(tv);
const tvLight = new THREE.PointLight(0x7a6cff, 0, 9); tvLight.position.set(-14, 2, -6); scene.add(tvLight);

// Lampu neon di dinding
box(12, 0.06, 0.06, new THREE.MeshBasicMaterial({ color: 0xb06bff }), -14, 4.35, -7.8);
// Mesin arcade di pojok
const arc = new THREE.Group(); arc.position.set(-19.8, 0, -6.5); arc.rotation.y = Math.PI / 4; scene.add(arc);
box(1.1, 2.2, 0.9, mat(0x1f6fd1), 0, 1.1, 0, arc);
box(0.85, 0.6, 0.05, new THREE.MeshBasicMaterial({ color: 0x2fd27a }), 0, 1.6, 0.46, arc);
box(1.1, 0.12, 0.5, mat(0x111111), 0, 1.05, 0.55, arc);
// Bean bag
const bean = new THREE.Mesh(new THREE.SphereGeometry(0.7, 16, 10), mat(0xff8a3d));
bean.scale.set(1, 0.6, 1); bean.position.set(-19.3, 0.4, 0.5); bean.castShadow = true; scene.add(bean);

/* =========================================================
 * 5. RUANG TIDUR — tempat tidur, lemari, meja lampu
 * ========================================================= */
const beds = [];
const PILLOW_Z = -7.05, MATTRESS_TOP = 0.62;
bedX.forEach((x, i) => {
  const color = new THREE.Color(AGENTS[i].color);
  box(1.7, 0.3, 2.7, mat(0x6e5640), x, 0.2, -6.25);                          // rangka
  box(1.7, 1.2, 0.15, mat(0x5a4636), x, 0.6, -7.62);                         // headboard
  box(1.55, 0.22, 2.55, mat(0xe9edf3), x, 0.5, -6.25);                       // kasur
  box(1.0, 0.18, 0.5, mat(0xffffff), x, 0.7, -7.2);                          // bantal
  const blanket = box(1.62, 1, 1.7, mat(color.clone().lerp(new THREE.Color(0xffffff), .25)), x, 0.7, -5.75);
  blanket.scale.y = 0.12;
  // meja kecil + lampu tidur
  const nx = x - 1.35;
  box(0.6, 0.6, 0.55, mat(0x5a4636), nx, 0.3, -7.3);
  box(0.12, 0.3, 0.12, mat(0x333333), nx, 0.75, -7.3);
  const shade = new THREE.Mesh(new THREE.ConeGeometry(0.24, 0.3, 14, 1, true),
    new THREE.MeshStandardMaterial({ color: 0xffd9a0, emissive: 0xffb860, emissiveIntensity: 0.15, side: THREE.DoubleSide }));
  shade.position.set(nx, 1.02, -7.3); scene.add(shade);
  const lamp = new THREE.PointLight(0xffb860, 0, 4); lamp.position.set(nx, 1.1, -7.0); scene.add(lamp);
  beds.push({ blanket, lamp, shade });
});
// Lemari pakaian
const ward = new THREE.Group(); ward.position.set(20.2, 0, 1.2); ward.rotation.y = -Math.PI / 2; scene.add(ward);
box(2.4, 2.8, 0.9, mat(0x7a5c43), 0, 1.4, 0, ward);
box(0.03, 2.6, 0.02, mat(0x3a2a1f), 0, 1.4, 0.46, ward);
box(0.06, 0.4, 0.06, mat(0xd4b06a), -0.15, 1.5, 0.48, ward);
box(0.06, 0.4, 0.06, mat(0xd4b06a), 0.15, 1.5, 0.48, ward);
// Karpet & jendela malam
const rug2 = new THREE.Mesh(new THREE.PlaneGeometry(10, 2.2), mat(0x2c3756));
rug2.rotation.x = -Math.PI / 2; rug2.position.set(14, 0.01, -3.6); scene.add(rug2);
const nightWin = box(3, 1.6, 0.05, new THREE.MeshBasicMaterial({ color: 0x1a2a55 }), 19.8, 2.6, -7.82);
const moon = new THREE.Mesh(new THREE.CircleGeometry(0.28, 20), new THREE.MeshBasicMaterial({ color: 0xfff4c2 }));
moon.position.set(20.6, 2.95, -7.78); scene.add(moon);

/* =========================================================
 * 6. Karakter agent (bisa jalan, duduk, main game, tidur)
 *    Karakter menghadap +z secara default. Titik pusat = telapak kaki.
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
  // stik game
  const pad = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.08, 0.2), mat(0x1c1c22));
  pad.position.set(0, 0.42, 0.52); pad.visible = false; hips.add(pad);
  [-0.12, 0.12].forEach(x => { const b = box(0.06, 0.03, 0.06, new THREE.MeshBasicMaterial({ color: x < 0 ? 0xff5c5c : 0x2fd2ff }), x, 0.05, 0, pad); b.castShadow = false; });
  return { root, hips, legL, legR, body, head, eyes, armL, armR, pad };
}

/* Zzz untuk agent yang tidur */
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

/* ---------- Daftar spot per agent ----------
   in = jalur dari lorong menuju spot (titik pertama selalu di lorong) */
function spotsFor(i) {
  const dx = deskX[i], sx = seatX[i], bx = bedX[i];
  return {
    kerja:  { pose: 'desk', pos: new THREE.Vector3(dx, 0, -0.75), rotY: Math.PI,
              in: [[dx + 1.25, HALL_Z], [dx + 1.25, -0.75], [dx, -0.75]] },
    santai: { pose: 'sofa', pos: new THREE.Vector3(sx, 0, SOFA_Z), rotY: Math.PI,
              in: [[-14 - sofaLen / 2 - 1.1, HALL_Z], [-14 - sofaLen / 2 - 1.1, SOFA_Z - 1.4], [sx, SOFA_Z - 1.4], [sx, SOFA_Z]] },
    tidur:  { pose: 'bed', pos: new THREE.Vector3(bx, MATTRESS_TOP + 0.28, PILLOW_Z + 1.95), rotY: 0,
              in: [[bx + 1.3, HALL_Z], [bx + 1.3, -4.2], [bx, -4.2]] },
  };
}

const agents = {};
AGENTS.forEach((a, i) => {
  const c = makeCharacter(a.color);
  scene.add(c.root);
  // lampu status di atas kepala
  const lamp = new THREE.Mesh(new THREE.SphereGeometry(0.12, 14, 10),
    new THREE.MeshStandardMaterial({ color: STATUS_COLOR.idle, emissive: STATUS_COLOR.idle, emissiveIntensity: .9 }));
  scene.add(lamp);
  const ring = new THREE.Mesh(new THREE.TorusGeometry(0.24, 0.022, 8, 36), new THREE.MeshBasicMaterial({ color: STATUS_COLOR.idle }));
  scene.add(ring);
  // label
  const el = document.createElement('div');
  el.className = 'tag';
  el.innerHTML = `<span class="name"><span class="dot"></span>${a.label}</span><span class="st idle">Idle</span>`;
  el.addEventListener('click', () => focusAgent(a.id));
  const label = new CSS2DObject(el); scene.add(label);
  c.body.userData.agentId = a.id; c.head.children[0].userData.agentId = a.id;

  agents[a.id] = {
    ...c, i, lamp, ring, el, label, zzz: makeZzz(), spots: spotsFor(i),
    status: null, room: null, path: [], mode: 'sit', spot: null, cheer: 0,
    phase: Math.random() * 10, headWorld: new THREE.Vector3(),
  };
});

/* ---------- Pindah ruangan ---------- */
function placeAt(ag, spot) {
  ag.spot = spot; ag.path = []; ag.mode = spot.pose;
  ag.root.position.copy(spot.pos); ag.root.rotation.set(0, spot.rotY, 0);
}
function goTo(ag, room) {
  const target = ag.spots[room];
  if (ag.spot === target) return;
  if (!ag.spot) { placeAt(ag, target); return; }
  if (ag.mode === 'walk') {   // berubah tujuan di tengah jalan: lewat lorong saja
    ag.path = [[ag.root.position.x, HALL_Z], ...target.in].map(([x, z]) => new THREE.Vector3(x, 0, z));
    ag.spot = target; ag.arrive = target; return;
  }
  const from = ag.spot;
  // berdiri dulu di lantai, lalu: keluar ruangan -> lorong -> masuk ruangan tujuan
  const pts = [...from.in].reverse().slice(1).concat(target.in);
  ag.path = pts.map(([x, z]) => new THREE.Vector3(x, 0, z));
  ag.root.position.y = 0; ag.root.rotation.set(0, ag.root.rotation.y, 0);
  ag.mode = 'walk'; ag.spot = target; ag.arrive = target;
}

/* =========================================================
 * 7. Pose & animasi tiap frame
 * ========================================================= */
const WALK_SPEED = 4.2;
function animateAgent(ag, t, dt) {
  const p = t + ag.phase;
  const { hips, legL, legR, armL, armR, head, eyes, pad, body } = ag;
  pad.visible = false; eyes.scale.y = 1; head.rotation.set(0, 0, 0); body.rotation.set(0, 0, 0); body.scale.setScalar(1);

  if (ag.mode === 'walk') {
    const next = ag.path[0];
    if (!next) { placeAt(ag, ag.arrive); }
    else {
      const d = new THREE.Vector3().subVectors(next, ag.root.position); d.y = 0;
      const dist = d.length(), step = WALK_SPEED * dt;
      if (dist <= step) { ag.root.position.x = next.x; ag.root.position.z = next.z; ag.path.shift(); }
      else {
        ag.root.position.addScaledVector(d.normalize(), step);
        const want = Math.atan2(d.x, d.z);
        let diff = want - ag.root.rotation.y; diff = Math.atan2(Math.sin(diff), Math.cos(diff));
        ag.root.rotation.y += diff * Math.min(1, dt * 12);
      }
      hips.position.y = 0.76 + Math.abs(Math.sin(p * 11)) * 0.04;
      const s = Math.sin(p * 11);
      legL.thigh.rotation.x = s * 0.6; legR.thigh.rotation.x = -s * 0.6;
      legL.shin.rotation.x = Math.max(0, -s) * 0.7; legR.shin.rotation.x = Math.max(0, s) * 0.7;
      armL.rotation.x = -s * 0.5; armR.rotation.x = s * 0.5;
      return;
    }
  }

  // reset rotasi lengan/kaki untuk pose diam
  armL.rotation.set(0, 0, 0); armR.rotation.set(0, 0, 0);
  if (ag.mode === 'desk' || ag.mode === 'sofa') {
    hips.position.y = ag.mode === 'desk' ? 0.58 : 0.55;
    legL.thigh.rotation.x = legR.thigh.rotation.x = -Math.PI / 2;
    legL.shin.rotation.x = legR.shin.rotation.x = 1.25;
  }

  if (ag.mode === 'desk') {
    if (ag.status === 'kerja') {
      armL.rotation.x = -1.25 + Math.sin(p * 18) * 0.12;
      armR.rotation.x = -1.25 + Math.cos(p * 18) * 0.12;
      head.rotation.x = 0.12 + Math.sin(p * 2) * 0.04;
    } else { // error: kepala menunduk, tangan di kepala
      armL.rotation.set(-2.6, 0, 0.5); armR.rotation.set(-2.6, 0, -0.5);
      head.rotation.x = 0.35 + Math.sin(p * 3) * 0.05;
    }
  } else if (ag.mode === 'sofa') {
    pad.visible = true;
    const intense = ag.status === 'selesai' ? 1 : 0.6;
    armL.rotation.x = -1.05 + Math.sin(p * 14) * 0.06 * intense;
    armR.rotation.x = -1.05 + Math.cos(p * 16) * 0.06 * intense;
    head.rotation.x = -0.08; head.rotation.y = Math.sin(p * 0.7) * 0.08;
    body.rotation.z = Math.sin(p * 1.3) * 0.06 * intense;
    // sesekali bersorak (lebih sering kalau baru selesai kerja)
    const cheerEvery = ag.status === 'selesai' ? 7 : 16;
    if ((p % cheerEvery) < 1.1) {
      const k = Math.sin(((p % cheerEvery) / 1.1) * Math.PI);
      armL.rotation.x = armR.rotation.x = -1.05 - k * 1.8;
      hips.position.y = 0.55 + k * 0.18;
    }
  } else if (ag.mode === 'bed') {
    ag.root.rotation.set(-Math.PI / 2, 0, 0);
    hips.position.y = 0.76;
    legL.thigh.rotation.x = legR.thigh.rotation.x = 0;
    legL.shin.rotation.x = legR.shin.rotation.x = 0;
    armL.rotation.z = 0.15; armR.rotation.z = -0.15;
    eyes.scale.y = 0.15;
    body.scale.setScalar(1 + Math.sin(p * 1.6) * 0.02); // napas
  }
}

/* =========================================================
 * 8. Layar TV: game sederhana
 * ========================================================= */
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
 * 9. Data dari api.php
 * ========================================================= */
async function poll() {
  try {
    const res = await fetch('api.php', { cache: 'no-store' });
    if (res.status === 401) { location.reload(); return; }
    const data = await res.json();
    document.getElementById('conn').className = 'dot selesai';
    applyData(data);
  } catch (e) {
    document.getElementById('conn').className = 'dot error';
  }
}

function applyData(data) {
  const counts = { kerja: 0, selesai: 0, idle: 0, error: 0, mati: 0 };
  data.agents.forEach(a => {
    counts[a.status] = (counts[a.status] || 0) + 1;
    const ag = agents[a.id]; if (!ag) return;
    ag.status = a.status;
    const room = ROOM_OF[a.status] || 'santai';
    ag.room = room;
    goTo(ag, room);
    const c = STATUS_COLOR[a.status] ?? STATUS_COLOR.idle;
    ag.lamp.material.color.setHex(c); ag.lamp.material.emissive.setHex(c); ag.ring.material.color.setHex(c);
    ag.el.querySelector('.dot').className = 'dot ' + a.status;
    const st = ag.el.querySelector('.st');
    st.className = 'st ' + a.status; st.textContent = STATUS_LABEL[a.status] || a.status;
  });
  Object.keys(counts).forEach(k => { const el = document.getElementById('c-' + k); if (el) el.textContent = counts[k]; });
  renderCards(data.agents);
  drawWallScreen(data.agents);
}

/* Panel kartu */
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
      <div class="row"><span class="k">Lokasi:</span> ${ROOM_LABEL[ROOM_OF[a.status] || 'santai']}</div>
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

/* Layar ringkasan di dinding ruang kerja */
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
 * 10. Kamera: lihat ruangan / ikuti agent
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
  tweenCam([h.x + 2.5, h.y + 3.2, h.z + 6], [h.x, h.y - 0.5, h.z]);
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
 * 11. Loop animasi
 * ========================================================= */
const clock = new THREE.Clock();
const tmp = new THREE.Vector3();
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
    tmp.copy(ag.headWorld).add(new THREE.Vector3(0, lying ? 0.75 : 0.62, 0));
    ag.lamp.position.copy(tmp);
    ag.ring.position.copy(tmp);
    ag.label.position.copy(tmp).add(new THREE.Vector3(0, 0.5, 0));
    const pulse = ag.status === 'kerja';
    ag.ring.visible = pulse || ag.status === 'selesai';
    if (pulse) { ag.ring.rotation.x = t * 3; ag.ring.rotation.y = t * 2; ag.lamp.scale.setScalar(1 + Math.sin(t * 6) * 0.15); }
    else { ag.ring.rotation.set(Math.PI / 2, 0, 0); ag.lamp.scale.setScalar(1); }

    // Zzz
    ag.zzz.g.visible = lying;
    if (lying) {
      ag.zzz.g.position.copy(ag.headWorld).add(new THREE.Vector3(0.3, 0.3, 0));
      ag.zzz.zs.forEach((s, k) => {
        const f = ((t * 0.45 + k / 3) % 1);
        s.position.set(f * 0.5, f * 1.2, 0);
        s.scale.setScalar(0.18 + f * 0.25);
        s.material.opacity = Math.sin(f * Math.PI);
      });
    }
  });

  // monitor menyala hanya kalau pemiliknya duduk dan kerja
  AGENTS.forEach((a, i) => {
    const ag = agents[a.id], on = ag.mode === 'desk' && ag.status === 'kerja';
    monitors[i].screen.material.emissiveIntensity = on ? 0.9 + Math.sin(t * 9 + i) * 0.25 : (ag.mode === 'desk' ? 0.3 : 0.04);
    monitors[i].light.intensity = on ? 1.6 : 0;
    // tempat tidur: selimut menggembung & lampu tidur redup menyala kalau ada yang tidur
    const sleeping = ag.mode === 'bed';
    const bed = beds[i];
    bed.blanket.scale.y += ((sleeping ? 0.7 : 0.12) - bed.blanket.scale.y) * Math.min(1, dt * 4);
    bed.blanket.position.y = 0.62 + bed.blanket.scale.y / 2;
    bed.lamp.intensity = sleeping ? 1.2 : 0;
    bed.shade.material.emissiveIntensity = sleeping ? 0.9 : 0.15;
  });

  drawGame(dt, players, t);
  tvLight.intensity = players ? 2.2 + Math.sin(t * 7) * 0.4 : 0.4;
  consoleLed.material.color.setHex(players ? 0x2fd2ff : 0x333333);

  if (camTween) {
    camTween.t = Math.min(1, camTween.t + dt * 1.6);
    const e = 1 - Math.pow(1 - camTween.t, 3);
    camera.position.lerpVectors(camTween.fromPos, camTween.pos, e);
    controls.target.lerpVectors(camTween.fromTarget, camTween.target, e);
    if (camTween.t >= 1) camTween = null;
  } else if (activeId && agents[activeId].mode === 'walk') {
    // ikuti agent yang sedang berjalan
    const h = agents[activeId].headWorld;
    controls.target.lerp(new THREE.Vector3(h.x, h.y - 0.5, h.z), 0.08);
  }

  controls.update();
  renderer.render(scene, camera);
  labelRenderer.render(scene, camera);
}

setInterval(() => document.getElementById('clock').textContent = new Date().toLocaleTimeString('id-ID'), 1000);
resize();
animate();
poll();
setInterval(poll, 3000);
</script>
<?php endif; ?>
</body>
</html>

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
    --idle:#8b96a5; --kerja:#ffb020; --selesai:#2fd27a; --error:#ff5c5c;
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
  .dot{width:9px;height:9px;border-radius:50%;display:inline-block;background:var(--idle)}
  .dot.kerja{background:var(--kerja);box-shadow:0 0 8px var(--kerja)}
  .dot.selesai{background:var(--selesai);box-shadow:0 0 8px var(--selesai)}
  .dot.error{background:var(--error)}
  #hint{position:absolute;bottom:12px;left:14px;font-size:12px;color:var(--muted)}

  /* label 3D di atas kepala agent */
  .tag{transform:translateY(-6px);text-align:center;pointer-events:auto;cursor:pointer;user-select:none}
  .tag .name{display:inline-flex;gap:6px;align-items:center;background:rgba(14,17,22,.88);
    border:1px solid var(--line);border-radius:8px;padding:4px 9px;font-size:13px;font-weight:600;white-space:nowrap}
  .tag .st{display:block;margin-top:4px;font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase}
  .tag .st.idle{color:var(--idle)} .tag .st.kerja{color:var(--kerja)}
  .tag .st.selesai{color:var(--selesai)} .tag .st.error{color:var(--error)}

  /* panel kanan */
  #side{border-left:1px solid var(--line);background:var(--panel);overflow-y:auto;padding:18px}
  #side h1{font-size:17px;margin:0 0 2px} #side .sub{color:var(--muted);font-size:12.5px;margin-bottom:16px}
  .card{border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:12px;cursor:pointer;
    transition:border-color .2s, transform .2s;background:#11161d}
  .card:hover{transform:translateY(-1px)} .card.active{border-color:var(--accent)}
  .card .head{display:flex;justify-content:space-between;align-items:center;gap:8px}
  .card .who{display:flex;align-items:center;gap:9px;font-weight:600}
  .avatar{width:26px;height:26px;border-radius:8px;background:var(--accent)}
  .pill{font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;padding:4px 9px;border-radius:999px;
    background:#222a35;color:var(--idle)}
  .pill.kerja{background:rgba(255,176,32,.15);color:var(--kerja)}
  .pill.selesai{background:rgba(47,210,122,.14);color:var(--selesai)}
  .pill.error{background:rgba(255,92,92,.14);color:var(--error)}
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

  /* login */
  .login{display:grid;place-items:center;height:100vh}
  .login form{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:26px;width:300px}
  .login input,.login button{width:100%;padding:10px 12px;border-radius:9px;border:1px solid var(--line);
    background:#0d1117;color:var(--text);font-size:14px;margin-top:10px}
  .login button{background:#7c5cff;border:0;font-weight:600;cursor:pointer}
  .err{color:var(--error);font-size:13px;margin-top:8px}

  @media (max-width: 900px){
    #app{grid-template-columns:1fr;grid-template-rows:58vh auto;height:auto}
    #stage{height:58vh} #side{border-left:0;border-top:1px solid var(--line)}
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
      <div class="chip" id="clock">--:--:--</div>
    </div>
    <div id="hint">Seret untuk memutar · scroll untuk zoom · klik agent untuk fokus</div>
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
const STATUS_COLOR = { idle: 0x8b96a5, kerja: 0xffb020, selesai: 0x2fd27a, error: 0xff5c5c };
const STATUS_LABEL = { idle: 'Idle', kerja: 'Sedang kerja', selesai: 'Selesai', error: 'Error' };

/* ---------- 1. Scene, kamera, renderer ---------- */
const stage = document.getElementById('stage');
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x0e1116);
scene.fog = new THREE.Fog(0x0e1116, 22, 45);

const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
camera.position.set(0, 9, 14);

const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
stage.appendChild(renderer.domElement);

const labelRenderer = new CSS2DRenderer();
labelRenderer.domElement.style.cssText = 'position:absolute;top:0;left:0;pointer-events:none';
stage.appendChild(labelRenderer.domElement);

const controls = new OrbitControls(camera, renderer.domElement);
controls.target.set(0, 1, 0);
controls.enableDamping = true;
controls.maxPolarAngle = Math.PI / 2.15;
controls.minDistance = 5; controls.maxDistance = 26;

function resize() {
  const w = stage.clientWidth, h = stage.clientHeight;
  renderer.setSize(w, h); labelRenderer.setSize(w, h);
  camera.aspect = w / h; camera.updateProjectionMatrix();
}
addEventListener('resize', resize);

/* ---------- 2. Cahaya ---------- */
scene.add(new THREE.HemisphereLight(0xbfd4ff, 0x1a1f28, 0.9));
const sun = new THREE.DirectionalLight(0xffffff, 1.1);
sun.position.set(6, 12, 8); sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
Object.assign(sun.shadow.camera, { left: -14, right: 14, top: 14, bottom: -14 });
scene.add(sun);

/* ---------- 3. Ruangan ---------- */
const mat = (color, extra = {}) => new THREE.MeshStandardMaterial({ color, roughness: .8, ...extra });
function box(w, h, d, material, x = 0, y = 0, z = 0, parent = scene) {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
  m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true;
  parent.add(m); return m;
}

const floor = new THREE.Mesh(new THREE.PlaneGeometry(30, 22), mat(0x1b212b));
floor.rotation.x = -Math.PI / 2; floor.receiveShadow = true; scene.add(floor);
const grid = new THREE.GridHelper(30, 30, 0x2a3240, 0x222936);
grid.position.y = 0.002; scene.add(grid);

box(30, 6, 0.3, mat(0x202733), 0, 3, -8);          // dinding belakang
box(0.3, 6, 22, mat(0x1d232e), -15, 3, 3);          // dinding kiri

// Jendela bercahaya
const win = box(6, 2.4, 0.05, mat(0x9ec5ff, { emissive: 0x3a6db5, emissiveIntensity: .6 }), -8, 3.6, -7.82);
win.castShadow = false;

// Layar besar di dinding: ringkasan status (digambar ke canvas)
const wallCanvas = document.createElement('canvas');
wallCanvas.width = 1024; wallCanvas.height = 384;
const wallTex = new THREE.CanvasTexture(wallCanvas);
wallTex.colorSpace = THREE.SRGBColorSpace;
box(7.4, 2.9, 0.15, mat(0x0b0e13), 4, 3.6, -7.78);
const wallScreen = new THREE.Mesh(new THREE.PlaneGeometry(7, 2.6),
  new THREE.MeshBasicMaterial({ map: wallTex }));
wallScreen.position.set(4, 3.6, -7.69); scene.add(wallScreen);

// Tanaman
function plant(x, z) {
  box(0.6, 0.6, 0.6, mat(0x6b4a33), x, 0.3, z);
  const leaf = new THREE.Mesh(new THREE.IcosahedronGeometry(0.65, 0), mat(0x2f8f5b, { flatShading: true }));
  leaf.position.set(x, 1.15, z); leaf.castShadow = true; scene.add(leaf);
}
plant(-13.5, -6.5); plant(13.5, -6.5); plant(-13.5, 8);

/* ---------- 4. Meja + karakter tiap agent ---------- */
const desks = {};      // id -> objek 3D
const deskX = AGENTS.length === 1 ? [0] : AGENTS.map((_, i) => -5 + (10 / (AGENTS.length - 1)) * i);

AGENTS.forEach((a, i) => {
  const g = new THREE.Group();
  g.position.set(deskX[i], 0, 0);
  scene.add(g);
  const color = new THREE.Color(a.color);

  // karpet status di lantai
  const rug = new THREE.Mesh(new THREE.CircleGeometry(2.1, 48),
    new THREE.MeshStandardMaterial({ color: STATUS_COLOR.idle, transparent: true, opacity: .18 }));
  rug.rotation.x = -Math.PI / 2; rug.position.y = 0.01; g.add(rug);

  // meja
  box(3, 0.12, 1.5, mat(0x8a6a4f), 0, 1.05, -0.6, g);
  [[-1.35, -1.2], [1.35, -1.2], [-1.35, 0], [1.35, 0]].forEach(([x, z]) => box(0.1, 1, 0.1, mat(0x3a3f48), x, 0.5, z, g));

  // monitor
  box(1.5, 0.95, 0.08, mat(0x111418), 0, 1.75, -1.05, g);
  box(0.1, 0.45, 0.1, mat(0x111418), 0, 1.3, -1.1, g);
  const screen = new THREE.Mesh(new THREE.PlaneGeometry(1.36, 0.82),
    new THREE.MeshStandardMaterial({ color: 0x0b0f14, emissive: color, emissiveIntensity: 0.05 }));
  screen.position.set(0, 1.75, -1.005); g.add(screen);
  const screenLight = new THREE.PointLight(color, 0, 3); screenLight.position.set(0, 1.7, -0.6); g.add(screenLight);
  box(0.9, 0.04, 0.3, mat(0x2a2f37), 0, 1.13, -0.35, g);   // keyboard

  // kursi
  box(0.9, 0.12, 0.9, mat(0x2b3240), 0, 0.6, 0.75, g);
  box(0.9, 0.9, 0.12, mat(0x2b3240), 0, 1.1, 1.2, g);
  box(0.1, 0.55, 0.1, mat(0x3a3f48), 0, 0.3, 0.75, g);

  // karakter (duduk menghadap monitor)
  const person = new THREE.Group(); person.position.set(0, 0.66, 0.7); g.add(person);
  const body = new THREE.Mesh(new THREE.CapsuleGeometry(0.32, 0.55, 6, 12), mat(color));
  body.position.y = 0.62; body.castShadow = true; person.add(body);
  const head = new THREE.Mesh(new THREE.SphereGeometry(0.27, 24, 16), mat(0xf1c9a5));
  head.position.y = 1.32; head.castShadow = true; person.add(head);
  const hair = new THREE.Mesh(new THREE.SphereGeometry(0.28, 24, 16, 0, Math.PI * 2, 0, Math.PI / 2.2), mat(0x2b1d14));
  hair.position.y = 1.36; person.add(hair);
  const armMat = mat(color);
  const armL = new THREE.Group(), armR = new THREE.Group();
  [armL, armR].forEach((arm, k) => {
    arm.position.set(k ? 0.38 : -0.38, 0.95, 0);
    const m = new THREE.Mesh(new THREE.CapsuleGeometry(0.09, 0.45, 4, 8), armMat);
    m.position.set(0, -0.1, -0.25); m.rotation.x = Math.PI / 2.4; m.castShadow = true;
    arm.add(m); person.add(arm);
  });

  // lampu status di atas kepala
  const lamp = new THREE.Mesh(new THREE.SphereGeometry(0.13, 16, 12),
    new THREE.MeshStandardMaterial({ color: STATUS_COLOR.idle, emissive: STATUS_COLOR.idle, emissiveIntensity: .8 }));
  lamp.position.set(0, 2.55, 0.7); g.add(lamp);
  const ring = new THREE.Mesh(new THREE.TorusGeometry(0.26, 0.025, 8, 40),
    new THREE.MeshBasicMaterial({ color: STATUS_COLOR.idle }));
  ring.position.copy(lamp.position); g.add(ring);

  // label HTML
  const el = document.createElement('div');
  el.className = 'tag';
  el.innerHTML = `<span class="name"><span class="dot"></span>${a.label}</span><span class="st idle">Idle</span>`;
  el.addEventListener('click', () => focusAgent(a.id));
  const label = new CSS2DObject(el); label.position.set(0, 3.05, 0.7); g.add(label);

  // klik objek 3D
  [body, head].forEach(m => m.userData.agentId = a.id);

  desks[a.id] = { g, rug, screen, screenLight, person, body, head, armL, armR, lamp, ring, el,
                  status: 'idle', phase: Math.random() * 10 };
});

// Garis alur kerja antar meja (orchestrator -> researcher -> creator)
const flows = [];
for (let i = 0; i < AGENTS.length - 1; i++) {
  const a = new THREE.Vector3(deskX[i], 0.05, 2.2), b = new THREE.Vector3(deskX[i + 1], 0.05, 2.2);
  const line = new THREE.Line(new THREE.BufferGeometry().setFromPoints([a, b]),
    new THREE.LineDashedMaterial({ color: 0x3a4456, dashSize: .25, gapSize: .18 }));
  line.computeLineDistances(); scene.add(line);
  const packet = new THREE.Mesh(new THREE.SphereGeometry(0.11, 12, 8),
    new THREE.MeshBasicMaterial({ color: 0xffb020 }));
  packet.visible = false; scene.add(packet);
  flows.push({ a, b, packet, from: AGENTS[i].id, to: AGENTS[i + 1].id });
}

/* ---------- 5. Klik & fokus kamera ---------- */
const raycaster = new THREE.Raycaster(), pointer = new THREE.Vector2();
renderer.domElement.addEventListener('click', e => {
  const r = renderer.domElement.getBoundingClientRect();
  pointer.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
  raycaster.setFromCamera(pointer, camera);
  const hit = raycaster.intersectObjects(scene.children, true).find(h => h.object.userData.agentId);
  if (hit) focusAgent(hit.object.userData.agentId);
});

let camTween = null, activeId = null;
function focusAgent(id) {
  activeId = activeId === id ? null : id;
  const d = desks[id];
  const target = activeId ? new THREE.Vector3(d.g.position.x, 1.4, 0) : new THREE.Vector3(0, 1, 0);
  const pos = activeId ? new THREE.Vector3(d.g.position.x + 2.5, 4.2, 6) : new THREE.Vector3(0, 9, 14);
  camTween = { t: 0, fromPos: camera.position.clone(), fromTarget: controls.target.clone(), pos, target };
  document.querySelectorAll('.card').forEach(c => c.classList.toggle('active', c.dataset.id === activeId));
  if (activeId) document.querySelector(`.card[data-id="${id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/* ---------- 6. Ambil data dari api.php ---------- */
let lastData = null;
async function poll() {
  try {
    const res = await fetch('api.php', { cache: 'no-store' });
    if (res.status === 401) { location.reload(); return; }
    lastData = await res.json();
    document.getElementById('conn').className = 'dot selesai';
    applyData(lastData);
  } catch (e) {
    document.getElementById('conn').className = 'dot error';
  }
}

function applyData(data) {
  const counts = { kerja: 0, selesai: 0, idle: 0, error: 0 };
  data.agents.forEach(a => {
    counts[a.status] = (counts[a.status] || 0) + 1;
    const d = desks[a.id]; if (!d) return;
    d.status = a.status;
    const c = STATUS_COLOR[a.status] ?? STATUS_COLOR.idle;
    d.lamp.material.color.setHex(c); d.lamp.material.emissive.setHex(c);
    d.ring.material.color.setHex(c);
    d.rug.material.color.setHex(c);
    d.el.querySelector('.dot').className = 'dot ' + a.status;
    const st = d.el.querySelector('.st');
    st.className = 'st ' + a.status; st.textContent = STATUS_LABEL[a.status] || a.status;
  });
  ['kerja', 'selesai', 'idle'].forEach(k => document.getElementById('c-' + k).textContent = counts[k] || 0);
  renderCards(data.agents);
  drawWallScreen(data.agents);
}

/* ---------- 7. Panel kartu di kanan ---------- */
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
function ago(sec) {
  if (sec == null) return '—';
  if (sec < 60) return Math.round(sec) + ' detik lalu';
  if (sec < 3600) return Math.round(sec / 60) + ' menit lalu';
  if (sec < 86400) return Math.round(sec / 3600) + ' jam lalu';
  return Math.round(sec / 86400) + ' hari lalu';
}
const openLogs = new Set();
function renderCards(agents) {
  const wrap = document.getElementById('cards');
  wrap.innerHTML = agents.map(a => `
    <div class="card ${a.id === activeId ? 'active' : ''}" data-id="${a.id}" style="--accent:${a.color}">
      <div class="head">
        <div class="who"><span class="avatar"></span>${esc(a.label)}${a.demo ? '<span class="demo">DEMO</span>' : ''}</div>
        <span class="pill ${a.status}">${STATUS_LABEL[a.status] || a.status}</span>
      </div>
      <div class="role">${esc(a.role)}</div>
      ${a.error ? `<div class="row" style="color:var(--error)">${esc(a.error)}</div>` : ''}
      <div class="row"><span class="k">Keterangan:</span> ${esc(a.note || '—')}</div>
      <div class="row"><span class="k">Tugas:</span> ${esc(a.task || 'Belum ada tugas')}</div>
      <div class="row"><span class="k">Tool terakhir:</span> ${esc(a.last_tool || '—')}</div>
      <div class="row"><span class="k">Aktivitas terakhir:</span> ${ago(a.age)}</div>
      ${a.session_title ? `<div class="row"><span class="k">Sesi:</span> ${esc(a.session_title)}</div>` : ''}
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

/* ---------- 8. Layar besar di dinding ---------- */
function drawWallScreen(agents) {
  const c = wallCanvas.getContext('2d');
  c.fillStyle = '#0b1220'; c.fillRect(0, 0, 1024, 384);
  c.fillStyle = '#7f8ea3'; c.font = '600 30px system-ui'; c.fillText('MISSION CONTROL', 40, 60);
  c.fillStyle = '#4b5a70'; c.font = '24px system-ui';
  c.fillText(new Date().toLocaleTimeString('id-ID'), 820, 60);
  agents.forEach((a, i) => {
    const y = 130 + i * 80;
    const col = '#' + (STATUS_COLOR[a.status] ?? STATUS_COLOR.idle).toString(16).padStart(6, '0');
    c.fillStyle = a.color; c.fillRect(40, y - 34, 14, 50);
    c.fillStyle = '#e6edf3'; c.font = '600 36px system-ui'; c.fillText(a.label, 74, y);
    c.fillStyle = col; c.beginPath(); c.arc(520, y - 10, 13, 0, Math.PI * 2); c.fill();
    c.font = '700 32px system-ui'; c.fillText((STATUS_LABEL[a.status] || a.status).toUpperCase(), 548, y);
  });
  wallTex.needsUpdate = true;
}

/* ---------- 9. Animasi ---------- */
const clock = new THREE.Clock();
function animate() {
  requestAnimationFrame(animate);
  const t = clock.getElapsedTime();

  Object.values(desks).forEach(d => {
    const p = t + d.phase;
    if (d.status === 'kerja') {
      // mengetik cepat, layar menyala berkedip
      d.armL.rotation.x = Math.sin(p * 18) * 0.18;
      d.armR.rotation.x = Math.cos(p * 18) * 0.18;
      d.head.rotation.x = 0.15 + Math.sin(p * 2) * 0.04;
      d.person.position.y = 0.66;
      d.screen.material.emissiveIntensity = 0.9 + Math.sin(p * 9) * 0.25;
      d.screenLight.intensity = 1.6;
      d.ring.rotation.x = p * 3; d.ring.rotation.y = p * 2; d.ring.visible = true;
      d.lamp.scale.setScalar(1 + Math.sin(p * 6) * 0.15);
    } else if (d.status === 'selesai') {
      // tangan diangkat, melompat kecil
      d.armL.rotation.x = d.armR.rotation.x = 1.3 + Math.sin(p * 3) * 0.15;
      d.head.rotation.x = -0.15;
      d.person.position.y = 0.66 + Math.abs(Math.sin(p * 3)) * 0.12;
      d.screen.material.emissiveIntensity = 0.45;
      d.screenLight.intensity = 0.6;
      d.ring.visible = true; d.ring.rotation.set(Math.PI / 2, 0, 0);
      d.lamp.scale.setScalar(1);
    } else {
      // idle: bernapas pelan, layar redup
      d.armL.rotation.x = d.armR.rotation.x = 0;
      d.head.rotation.x = 0.05 + Math.sin(p * 0.8) * 0.05;
      d.person.position.y = 0.66 + Math.sin(p * 1.2) * 0.015;
      d.screen.material.emissiveIntensity = 0.05;
      d.screenLight.intensity = 0;
      d.ring.visible = false;
      d.lamp.scale.setScalar(1);
    }
  });

  // paket bergerak di jalur saat agent tujuan sedang kerja
  flows.forEach(f => {
    const active = desks[f.to]?.status === 'kerja' || desks[f.from]?.status === 'kerja';
    f.packet.visible = active;
    if (active) {
      const k = (t * 0.6) % 1;
      f.packet.position.lerpVectors(f.a, f.b, desks[f.to]?.status === 'kerja' ? k : 1 - k);
      f.packet.position.y = 0.15 + Math.sin(k * Math.PI) * 0.4;
    }
  });

  // transisi kamera halus saat fokus
  if (camTween) {
    camTween.t = Math.min(1, camTween.t + 0.03);
    const e = 1 - Math.pow(1 - camTween.t, 3);
    camera.position.lerpVectors(camTween.fromPos, camTween.pos, e);
    controls.target.lerpVectors(camTween.fromTarget, camTween.target, e);
    if (camTween.t >= 1) camTween = null;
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

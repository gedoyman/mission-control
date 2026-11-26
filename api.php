<?php
/**
 * API MISSION CONTROL
 * ---------------------------------------------------------------
 * Membaca database setiap profile Hermes (state.db, SQLite) secara
 * READ-ONLY, lalu mengembalikan status tiap agent dalam bentuk JSON.
 *
 * Status:
 *   kerja   = pesan terakhir BUKAN jawaban akhir (masih pakai tool / baru
 *             menerima tugas) dan terjadi < working_window detik lalu
 *   selesai = pesan terakhir adalah jawaban akhir agent, < done_window lalu
 *   idle    = tidak ada aktivitas baru
 *   mati    = gateway profile berhenti / proses Hermes tidak berjalan
 */
require __DIR__ . '/auth.php';

// Cadangan kalau modul php-mbstring belum terpasang
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return preg_match_all('/./us', $s); }
    function mb_substr($s, $start, $len) {
        preg_match_all('/./us', $s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!mc_is_logged_in($config)) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}
session_write_close(); // jangan kunci session selama membaca database

$now = microtime(true);
$out = ['time' => $now, 'agents' => []];
$detectOff = $config['detect_off'] ?? true;
$hermesAlive = $detectOff ? hermes_process_alive() : null;   // true / false / null (tidak bisa dicek)
$out['hermes_process'] = $hermesAlive;

foreach ($config['agents'] as $id => $agent) {
    $useDemo = $config['demo'] || !is_file($agent['db']);
    try {
        $data = $useDemo ? demo_agent($id, $now) : read_agent($agent['db'], $now, $config);
    } catch (Throwable $e) {
        $data = ['status' => 'error', 'error' => $e->getMessage()];
    }

    // Cek apakah agent "mati" (gateway berhenti)
    if (!$useDemo && $detectOff) {
        $gw = gateway_state(dirname($agent['db']));
        $data['gateway'] = $gw;
        $offStates = ['stopped', 'stopping', 'startup_failed', 'exited', 'exit', 'crashed', 'failed', 'dead'];
        if ($hermesAlive === false) {
            $data['status'] = 'mati';
            $data['note']   = 'Proses Hermes tidak berjalan di VPS';
        } elseif ($gw && in_array(strtolower((string)$gw['state']), $offStates, true)) {
            $data['status'] = 'mati';
            $data['note']   = 'Gateway profile berhenti (' . $gw['state'] . ')';
        }
    }
    $out['agents'][] = array_merge([
        'id'    => $id,
        'label' => $agent['label'],
        'role'  => $agent['role'],
        'color' => $agent['color'],
        'demo'  => $useDemo,
    ], $data);
}

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);


/* =============================================================
 *  Membaca satu state.db
 * ============================================================= */
function read_agent(string $dbPath, float $now, array $config): array {
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2];
    if (defined('PDO::SQLITE_ATTR_OPEN_FLAGS')) {
        $opts[PDO::SQLITE_ATTR_OPEN_FLAGS] = PDO::SQLITE_OPEN_READONLY;
    }
    $db = new PDO('sqlite:' . $dbPath, null, null, $opts);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // 1) Pesan paling baru = tanda aktivitas terakhir agent
    $last = $db->query(
        "SELECT * FROM messages ORDER BY timestamp DESC, id DESC LIMIT 1"
    )->fetch();

    if (!$last) {
        return ['status' => 'idle', 'task' => null, 'last_activity' => null,
                'age' => null, 'note' => 'Belum ada sesi'];
    }

    $sid = $last['session_id'];

    // 2) Info sesi yang sedang/terakhir dikerjakan
    $st = $db->prepare("SELECT * FROM sessions WHERE id = ?");
    $st->execute([$sid]);
    $session = $st->fetch() ?: [];

    // 3) Tugas = pesan user terakhir di sesi itu
    $st = $db->prepare("SELECT content FROM messages WHERE session_id = ? AND role = 'user'
                        ORDER BY timestamp DESC, id DESC LIMIT 1");
    $st->execute([$sid]);
    $task = clean_text($st->fetchColumn() ?: '');

    // 4) Tool terakhir yang dipakai
    $st = $db->prepare("SELECT tool_name FROM messages WHERE session_id = ? AND tool_name IS NOT NULL
                        AND tool_name <> '' ORDER BY timestamp DESC, id DESC LIMIT 1");
    $st->execute([$sid]);
    $lastTool = $st->fetchColumn() ?: null;

    // Kalau agent sedang MEMANGGIL tool, ambil namanya dari tool_calls
    $pendingTools = tool_names($last['tool_calls'] ?? null);
    if ($pendingTools) $lastTool = implode(', ', $pendingTools);

    // 5) Log aktivitas singkat (6 pesan terakhir)
    $st = $db->prepare("SELECT role, content, tool_name, tool_calls, timestamp FROM messages
                        WHERE session_id = ? ORDER BY timestamp DESC, id DESC LIMIT 6");
    $st->execute([$sid]);
    $log = [];
    foreach ($st->fetchAll() as $m) {
        $names = tool_names($m['tool_calls'] ?? null);
        $log[] = [
            'role' => $m['role'],
            'text' => $names ? ('memanggil tool: ' . implode(', ', $names))
                             : short(clean_text($m['content'] ?? ''), 110),
            'tool' => $m['tool_name'] ?? null,
            'ts'   => (float)$m['timestamp'],
        ];
    }

    // 6) Statistik hari ini (kolom bisa beda antar versi Hermes -> pakai try)
    $today = null;
    try {
        $midnight = strtotime('today');
        $st = $db->prepare("SELECT COUNT(*) AS sessions,
                COALESCE(SUM(COALESCE(input_tokens,0) + COALESCE(output_tokens,0)),0) AS tokens,
                COALESCE(SUM(COALESCE(actual_cost_usd, estimated_cost_usd, 0)),0) AS cost
                FROM sessions WHERE started_at >= ?");
        $st->execute([$midnight]);
        $today = $st->fetch();
    } catch (Throwable $e) { /* kolom tidak ada di versi ini */ }

    // 7) Tentukan status
    $ts      = (float)$last['timestamp'];
    $age     = max(0, $now - $ts);
    $isFinal = ($last['role'] === 'assistant') && !$pendingTools;

    if ($isFinal) {
        $status = $age <= $config['done_window'] ? 'selesai' : 'idle';
        $note   = $status === 'selesai' ? 'Jawaban akhir sudah dikirim' : null;
    } else {
        $status = $age <= $config['working_window'] ? 'kerja' : 'idle';
        $note   = $status === 'kerja'
            ? ($last['role'] === 'tool' ? 'Memproses hasil tool' :
               ($pendingTools ? 'Menjalankan tool' : 'Menerima tugas, sedang berpikir'))
            : 'Tidak ada aktivitas lagi (mungkin terhenti)';
    }

    return [
        'status'        => $status,
        'note'          => $note,
        'task'          => $task !== '' ? short($task, 220) : null,
        'session_title' => $session['title'] ?? null,
        'source'        => $session['source'] ?? null,
        'model'         => $session['model'] ?? null,
        'last_tool'     => $lastTool,
        'last_activity' => $ts,
        'age'           => round($age),
        'messages'      => isset($session['message_count']) ? (int)$session['message_count'] : null,
        'tool_calls'    => isset($session['tool_call_count']) ? (int)$session['tool_call_count'] : null,
        'today'         => $today,
        'log'           => $log,
    ];
}

/* ---------- helper ---------- */

// Ambil nama fungsi dari kolom tool_calls (JSON)
function tool_names($json): array {
    if (!$json || $json === '[]' || $json === 'null') return [];
    $arr = json_decode($json, true);
    if (!is_array($arr)) return [];
    $names = [];
    foreach ($arr as $c) {
        $n = $c['function']['name'] ?? $c['name'] ?? null;
        if ($n) $names[] = $n;
    }
    return array_values(array_unique($names));
}

// content bisa berupa teks biasa atau JSON list (multimodal)
function clean_text($content): string {
    if (!is_string($content)) return '';
    $t = trim($content);
    if ($t !== '' && $t[0] === '[') {
        $arr = json_decode($t, true);
        if (is_array($arr)) {
            $parts = [];
            foreach ($arr as $p) {
                if (is_array($p) && isset($p['text'])) $parts[] = $p['text'];
                elseif (is_string($p)) $parts[] = $p;
            }
            $t = implode(' ', $parts);
        }
    }
    return trim(preg_replace('/\s+/u', ' ', $t));
}

function short(string $s, int $n): string {
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}


/* =============================================================
 *  Deteksi "mati"
 * ============================================================= */

// Baca status gateway yang ditulis Hermes di folder profile
function gateway_state(string $profileDir): ?array {
    foreach (['gateway_state.json', 'runtime_status.json'] as $f) {
        $p = $profileDir . '/' . $f;
        if (!is_readable($p)) continue;
        $j = json_decode((string)@file_get_contents($p), true);
        if (!is_array($j)) continue;
        $state = $j['gateway_state'] ?? $j['state'] ?? $j['status'] ?? null;
        if (is_array($state)) $state = $state['state'] ?? null;
        return ['file' => $f, 'state' => $state, 'updated' => @filemtime($p)];
    }
    return null;
}

// Apakah ada proses Hermes yang berjalan di VPS (termasuk di dalam Docker)?
// true = ada, false = tidak ada, null = tidak bisa dicek
function hermes_process_alive(): ?bool {
    $readable = 0;
    foreach (glob('/proc/[0-9]*/cmdline') ?: [] as $f) {
        $cmd = @file_get_contents($f);
        if ($cmd === false || $cmd === '') continue;
        $readable++;
        $cmd = strtolower(str_replace("\0", ' ', $cmd));
        if (str_contains($cmd, 'hermes') && !str_contains($cmd, 'mission-control')
            && (str_contains($cmd, 'gateway') || str_contains($cmd, 'hermes_cli') || str_contains($cmd, 'bin/hermes'))) {
            return true;
        }
    }
    return $readable >= 10 ? false : null;
}


/* =============================================================
 *  DATA DEMO — simulasi alur kerja 120 detik:
 *  orchestrator memecah brief -> researcher riset -> creator menulis
 *  -> orchestrator mengecek -> selesai
 * ============================================================= */
function demo_agent(string $id, float $now): array {
    $t = (int)$now % 120;
    $plan = [
        //               [mulai, akhir, status, catatan, tool]
        'orchestrator' => [[0, 15, 'kerja', 'Memecah brief jadi tugas', 'delegate_task'],
                           [15, 95, 'idle', 'Menunggu tim', null],
                           [95, 110, 'kerja', 'Mengecek draft akhir', 'read_file'],
                           [110, 120, 'selesai', 'Hasil diserahkan ke user', null]],
        'researcher'   => [[0, 15, 'idle', null, null],
                           [15, 55, 'kerja', 'Mencari sumber', 'web_search'],
                           [55, 120, 'selesai', 'Rangkuman riset terkirim', null]],
        'creator'      => [[0, 12, 'mati', 'Gateway berhenti (demo)', null],
                           [12, 55, 'idle', 'Menunggu bahan riset', null],
                           [55, 95, 'kerja', 'Menulis draft', 'write_file'],
                           [95, 120, 'selesai', 'Draft terkirim', null]],
    ];
    $tasks = [
        'orchestrator' => 'Brief: buat naskah YouTube Short "What if the Moon disappeared?"',
        'researcher'   => 'Kumpulkan 5 fakta ilmiah tentang efek hilangnya Bulan + tautan sumber',
        'creator'      => 'Tulis naskah Short 60 detik dari bahan riset, gaya santai',
    ];
    $cur = ['idle', null, null, 0];
    foreach ($plan[$id] ?? [] as [$a, $b, $s, $note, $tool]) {
        if ($t >= $a && $t < $b) { $cur = [$s, $note, $tool, $t - $a]; break; }
    }
    [$status, $note, $tool, $age] = $cur;
    return [
        'status'        => $status,
        'note'          => $note,
        'task'          => $status === 'idle' && $id !== 'orchestrator' ? null : $tasks[$id],
        'session_title' => 'Demo: What if the Moon disappeared',
        'source'        => 'telegram',
        'model'         => 'demo-model',
        'last_tool'     => $tool,
        'last_activity' => $now - $age,
        'age'           => $age,
        'messages'      => 4 + $t % 9,
        'tool_calls'    => 1 + $t % 5,
        'today'         => ['sessions' => 3, 'tokens' => 12000 + $t * 37, 'cost' => 0],
        'log'           => [
            ['role' => 'assistant', 'text' => $note ?? 'menunggu…', 'tool' => null, 'ts' => $now - $age],
            ['role' => 'user', 'text' => $tasks[$id], 'tool' => null, 'ts' => $now - $age - 20],
        ],
    ];
}

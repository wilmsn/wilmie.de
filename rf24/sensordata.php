<?php
require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input  = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    try {
        // 1. Daten für Verlaufsdiagramm
        if ($action === 'chart') {
            $sid     = (int)($input['sensor_id'] ?? 0);
            $endTs   = (int)($input['end_ts'] ?? time());
            $days    = max(1, (int)($input['days'] ?? 7));
            $startTs = $endTs - ($days * 86400);

            $stmt = $pdo->prepare("
                SELECT utime, value 
                FROM `sensordata` 
                WHERE sensor_id = ? AND utime >= ? AND utime <= ? AND value IS NOT NULL
                ORDER BY utime ASC
            ");
            $stmt->execute([$sid, $startTs, $endTs]);
            $pts = $stmt->fetchAll();

            $count = count($pts);
            if ($count > 600) {
                $step = ceil($count / 600);
                $sampled = [];
                for ($i = 0; $i < $count; $i += $step) {
                    $sampled[] = $pts[$i];
                }
                $pts = $sampled;
            }

            echo json_encode([
                'status'   => 'ok',
                'start_ts' => $startTs,
                'end_ts'   => $endTs,
                'points'   => $pts
            ]);
            exit;
        }

        // 2. Paginierte Liste (mit optionalem Kalender-Filter)
        if ($action === 'list') {
            $sid    = (int)($input['sensor_id'] ?? 0);
            $page   = max(1, (int)($input['page'] ?? 1));
            $date   = trim((string)($input['date'] ?? ''));
            $limit  = 25;
            $offset = ($page - 1) * $limit;

            $where  = "sensor_id = ?";
            $params = [$sid];

            if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $dayStart = strtotime($date . ' 00:00:00');
                $dayEnd   = strtotime($date . ' 23:59:59');
                $where   .= " AND utime >= ? AND utime <= ?";
                $params[] = $dayStart;
                $params[] = $dayEnd;
            }

            $cStmt = $pdo->prepare("SELECT COUNT(*) FROM `sensordata` WHERE $where");
            $cStmt->execute($params);
            $total = (int)$cStmt->fetchColumn();

            $stmt = $pdo->prepare("
                SELECT utime, value 
                FROM `sensordata` 
                WHERE $where 
                ORDER BY utime DESC 
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);

            echo json_encode([
                'status' => 'ok',
                'rows'   => $stmt->fetchAll(),
                'page'   => $page,
                'pages'  => max(1, ceil($total / $limit)),
                'total'  => $total
            ]);
            exit;
        }

        // 3. Messwert aktualisieren
        if ($action === 'update') {
            $sid   = (int)($input['sensor_id'] ?? 0);
            $utime = (int)($input['utime'] ?? 0);
            $raw   = $input['value'] ?? '';
            $val   = ($raw === '' || $raw === null) ? null : (float)str_replace(',', '.', $raw);

            $stmt = $pdo->prepare("UPDATE `sensordata` SET value = ? WHERE sensor_id = ? AND utime = ?");
            $stmt->execute([$val, $sid, $utime]);

            echo json_encode(['status' => 'ok', 'message' => 'Messwert aktualisiert']);
            exit;
        }

        // 4. Messwert löschen
        if ($action === 'delete') {
            $sid   = (int)($input['sensor_id'] ?? 0);
            $utime = (int)($input['utime'] ?? 0);

            $stmt = $pdo->prepare("DELETE FROM `sensordata` WHERE sensor_id = ? AND utime = ?");
            $stmt->execute([$sid, $utime]);

            echo json_encode(['status' => 'ok', 'message' => 'Messwert gelöscht']);
            exit;
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// --- Initiale Übersicht laden ---
$nodes = $pdo->query("
    SELECT node_id, node_name, add_info 
    FROM `node` 
    ORDER BY html_order IS NULL, html_order ASC, node_id ASC
")->fetchAll();

// --- Initiale Übersicht turbo-schnell über sensor_im laden ---
$sensors = $pdo->query("
    SELECT s.*, 
           im.last_value AS last_val,
           im.last_utime AS last_ts
    FROM `sensor` s
    LEFT JOIN `sensor_im` im ON im.sensor_id = s.sensor_id
    ORDER BY s.html_order IS NULL, s.html_order ASC, s.sensor_id ASC
")->fetchAll();

$grouped = [];
foreach ($sensors as $s) {
    $nid = $s['node_id'] ?? 'unassigned';
    $grouped[$nid][] = $s;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messwerte & Verlauf</title>
    <link rel="stylesheet" href="crud.css">
    <style>
        .node-card {
            background: #fff; border: 1px solid var(--border); border-radius: 10px;
            margin-bottom: 18px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .node-header {
            background: #e2e8f0; padding: 12px 16px; font-weight: 700; font-size: 1.1rem;
            display: flex; justify-content: space-between; align-items: center; cursor: pointer;
        }
        .node-header small { font-weight: 400; color: var(--muted); font-size: 0.9rem; }
        .hidden { display: none; }
        .sensor-row {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 12px; padding: 12px 16px; border-top: 1px solid var(--border);
        }
        .sensor-row:hover { background: #f8fafc; }
        .sensor-info { flex: 1; min-width: 200px; }
        .sensor-title { font-weight: 700; font-size: 1rem; }
        .sensor-meta { font-size: 0.85rem; color: var(--muted); }
        .sensor-val { font-size: 1.15rem; font-weight: 700; color: var(--primary); margin-right: 12px; }
        .sensor-btns { display: flex; gap: 8px; flex-wrap: wrap; }

        .chart-controls {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 8px; margin-bottom: 12px;
        }
        .date-filter-bar {
            display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
            background: #f1f5f9; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px;
        }
        .date-filter-bar label { font-weight: 600; font-size: 14px; margin: 0; }
        .date-filter-bar input[type="date"] { width: auto; padding: 6px 10px; font-size: 15px; }

        .chart-range-label { font-weight: 600; font-size: 0.95rem; text-align: center; margin-bottom: 8px; }
        .canvas-box {
            width: 100%; height: 280px; border: 1px solid var(--border);
            border-radius: 8px; background: #fff; position: relative;
        }
        canvas { width: 100%; height: 100%; display: block; cursor: crosshair; }
        .chart-stats {
            display: flex; justify-content: space-around; flex-wrap: wrap; gap: 8px;
            background: #f1f5f9; padding: 8px; border-radius: 6px; margin-top: 10px; font-size: 0.9rem;
        }
        .inline-val { width: 115px; padding: 6px 8px; font-size: 15px; }

        dialog.wide-modal {
    position: fixed;
    top: 20px;
    bottom: auto;
    left: 50%;
    transform: translateX(-50%);
    margin: 0;
    max-width: 780px;
    width: 95%;
    max-height: 90vh;
    overflow-y: auto;
}
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) .node-card,
    :root:not([data-theme="light"]) .canvas-box { background: var(--card); }
    :root:not([data-theme="light"]) .node-header,
    :root:not([data-theme="light"]) .date-filter-bar,
    :root:not([data-theme="light"]) .chart-stats { background: #162032; color: var(--text); }
    :root:not([data-theme="light"]) .sensor-row:hover { background: #263349; }
}
:root[data-theme="dark"] .node-card,
:root[data-theme="dark"] .canvas-box { background: var(--card); }
:root[data-theme="dark"] .node-header,
:root[data-theme="dark"] .date-filter-bar,
:root[data-theme="dark"] .chart-stats { background: #162032; color: var(--text); }
:root[data-theme="dark"] .sensor-row:hover { background: #263349; }

    </style>
</head>
<body>

<div class="toolbar">
    <h1>Messwerte nach Node</h1>
    <button class="btn btn-ghost btn-sm" onclick="location.reload()">↻ Aktualisieren</button>
</div>

<?php
$sections = $nodes;
if (!empty($grouped['unassigned'])) {
    $sections[] = ['node_id' => 'unassigned', 'node_name' => 'Nicht zugeordnete Sensoren', 'add_info' => ''];
}

foreach ($sections as $n):
    $nid = $n['node_id'];
    $nodeSensors = $grouped[$nid] ?? [];
    if (empty($nodeSensors)) continue;
?>
<div class="node-card">
    <div class="node-header" onclick="this.nextElementSibling.classList.toggle('hidden')">
        <span>
            <?= $nid === 'unassigned' ? 'Ohne Node' : 'Node #' . htmlspecialchars($nid) ?>
            <?= $n['node_name'] ? ' – ' . htmlspecialchars($n['node_name']) : '' ?>
        </span>
        <small><?= count($nodeSensors) ?> Sensor(en)</small>
    </div>
    <div>
        <?php foreach ($nodeSensors as $s):
            $dec = is_numeric($s['dezimal']) ? (int)$s['dezimal'] : 1;
            $valStr = ($s['last_val'] !== null) ? number_format((float)$s['last_val'], $dec, ',', '.') : '—';
            $tsStr  = ($s['last_ts'] !== null)  ? date('d.m.Y H:i', (int)$s['last_ts']) : 'Keine Daten';
            $sName  = $s['sensor_name'] ?: 'Sensor #' . $s['sensor_id'];
        ?>
        <div class="sensor-row">
            <div class="sensor-info">
                <div class="sensor-title"><?= htmlspecialchars($sName) ?> <small style="color:var(--muted)">(#<?= (int)$s['sensor_id'] ?>)</small></div>
                <div class="sensor-meta">Channel: <?= htmlspecialchars($s['channel'] ?? '-') ?> · Stand: <?= $tsStr ?></div>
            </div>
            <div class="sensor-val"><?= $valStr ?></div>
            <div class="sensor-btns">
                <button class="btn btn-primary btn-sm" onclick='openChart(event, <?= (int)$s["sensor_id"] ?>, <?= json_encode($sName) ?>, <?= $dec ?>)'>📈 Verlauf</button>
                <button class="btn btn-ghost btn-sm" onclick='openData(event, <?= (int)$s["sensor_id"] ?>, <?= json_encode($sName) ?>, <?= $dec ?>)'>📝 Werte</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<dialog id="chartModal" class="wide-modal">
    <div class="modal-header">
        <h2 id="chartTitle">Verlauf</h2>
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('chartModal').close()">✕</button>
    </div>
    <div class="modal-body">
        <div class="chart-controls">
            <div>
                <button class="btn btn-ghost btn-sm" onclick="shiftTime(-1)">◀ Zurück</button>
                <button class="btn btn-ghost btn-sm" onclick="resetTime()">Aktuell</button>
                <button class="btn btn-ghost btn-sm" onclick="shiftTime(1)">Vor ▶</button>
            </div>
            <select id="chartDays" style="width:auto; padding:6px 10px;" onchange="loadChart()">
                <option value="1">24 Stunden</option>
                <option value="7" selected>7 Tage</option>
                <option value="30">30 Tage</option>
            </select>
        </div>
        <div class="chart-range-label" id="chartRange">Lade...</div>
        <div class="canvas-box">
            <canvas id="chartCanvas"></canvas>
        </div>
        <div class="chart-stats" id="chartStats"></div>
    </div>
</dialog>

<dialog id="dataModal" class="wide-modal">
    <div class="modal-header">
        <h2 id="dataTitle">Messwerte</h2>
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('dataModal').close()">✕</button>
    </div>
    <div class="modal-body">
        <div class="date-filter-bar">
            <label for="filterDate">📅 Tag auswählen:</label>
            <input type="date" id="filterDate" onchange="onDateFilterChange()">
            <button type="button" class="btn btn-ghost btn-sm" onclick="clearDateFilter()">Alle Tage</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Zeitpunkt</th>
                        <th>Messwert</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody id="dataTableBody"></tbody>
            </table>
        </div>
        <div class="chart-controls" style="margin-top:14px; margin-bottom:0;">
            <button class="btn btn-ghost btn-sm" id="prevPageBtn" onclick="changePage(-1)">◀ Neuere</button>
            <span id="pageInfo" style="font-weight:600;">Seite 1</span>
            <button class="btn btn-ghost btn-sm" id="nextPageBtn" onclick="changePage(1)">Ältere ▶</button>
        </div>
    </div>
</dialog>

<div id="toast"></div>
<script>
let curSid = 0, curDec = 1, curEndTs = Math.floor(Date.now() / 1000), curPage = 1, chartPts = [];

function fmtDate(ts, short = false) {
    const d = new Date(ts * 1000);
    const pad = n => String(n).padStart(2, '0');
    if (short) return `${pad(d.getDate())}.${pad(d.getMonth()+1)}. ${pad(d.getHours())}:${pad(d.getMinutes())}`;
    return `${pad(d.getDate())}.${pad(d.getMonth()+1)}.${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

function positionModalAtClick(modalEl, ev) {
    // Vertikale Klick-Position im Iframe ermitteln, aber mindestens 16px Abstand halten
    const clickY = (ev && ev.pageY) ? Math.max(16, ev.pageY - 120) : 20;
    const maxTop = Math.max(16, document.documentElement.scrollHeight - 520);
    modalEl.style.position = 'absolute';
    modalEl.style.top = Math.min(clickY, maxTop) + 'px';
}

function openChart(ev, sid, name, dec) {
    curSid = sid; curDec = dec;
    curEndTs = Math.floor(Date.now() / 1000);
    const modal = document.getElementById('chartModal');
    document.getElementById('chartTitle').textContent = 'Verlauf: ' + name;
    modal.showModal();
    positionModalAtClick(modal, ev);
    loadChart();
}

function openData(ev, sid, name, dec) {
    curSid = sid; curDec = dec; curPage = 1;
    document.getElementById('filterDate').value = '';
    const modal = document.getElementById('dataModal');
    document.getElementById('dataTitle').textContent = 'Messwerte: ' + name;
    modal.showModal();
    positionModalAtClick(modal, ev);
    loadDataList();
}

/*
function openChart(sid, name, dec) {
    curSid = sid; curDec = dec;
    curEndTs = Math.floor(Date.now() / 1000);
    document.getElementById('chartTitle').textContent = 'Verlauf: ' + name;
    document.getElementById('chartModal').showModal();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    loadChart();
}
*/
function shiftTime(dir) {
    const days = parseInt(document.getElementById('chartDays').value, 10);
    curEndTs += dir * days * 86400;
    const now = Math.floor(Date.now() / 1000);
    if (curEndTs > now) curEndTs = now;
    loadChart();
}

function resetTime() {
    curEndTs = Math.floor(Date.now() / 1000);
    loadChart();
}

async function loadChart() {
    const days = parseInt(document.getElementById('chartDays').value, 10);
    const res = await fetch(location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'chart', sensor_id: curSid, end_ts: curEndTs, days: days })
    });
    const data = await res.json();
    document.getElementById('chartRange').textContent = `${fmtDate(data.start_ts, true)} – ${fmtDate(data.end_ts, true)}`;
    chartPts = data.points || [];
    drawCanvas(data.start_ts, data.end_ts);
}

function drawCanvas(startTs, endTs, hoverIdx = -1) {
    const canvas = document.getElementById('chartCanvas');
    const rect = canvas.parentElement.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    canvas.width = rect.width * dpr;
    canvas.height = rect.height * dpr;
    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);

    const W = rect.width, H = rect.height;
    ctx.clearRect(0, 0, W, H);

    if (!chartPts.length) {
        ctx.fillStyle = '#64748b'; ctx.font = '16px sans-serif'; ctx.textAlign = 'center';
        ctx.fillText('Keine Messwerte in diesem Zeitraum', W / 2, H / 2);
        document.getElementById('chartStats').innerHTML = '<span>Keine Daten</span>';
        return;
    }

    const vals = chartPts.map(p => parseFloat(p.value));
    let minV = Math.min(...vals), maxV = Math.max(...vals);
    const avgV = vals.reduce((a, b) => a + b, 0) / vals.length;
    if (minV === maxV) { minV -= 1; maxV += 1; }
    const padV = (maxV - minV) * 0.1;
    minV -= padV; maxV += padV;

    document.getElementById('chartStats').innerHTML =
        `<span>Min: <strong>${Math.min(...vals).toFixed(curDec)}</strong></span>` +
        `<span>Ø: <strong>${avgV.toFixed(curDec)}</strong></span>` +
        `<span>Max: <strong>${Math.max(...vals).toFixed(curDec)}</strong></span>` +
        `<span>Punkte: <strong>${chartPts.length}</strong></span>`;

    const padL = 52, padR = 16, padT = 20, padB = 30;
    const plotW = W - padL - padR, plotH = H - padT - padB;
    const getX = ts => padL + ((ts - startTs) / (endTs - startTs)) * plotW;
    const getY = v  => padT + plotH - ((v - minV) / (maxV - minV)) * plotH;

    ctx.strokeStyle = '#e2e8f0'; ctx.lineWidth = 1;
    ctx.fillStyle = '#475569'; ctx.font = '12px sans-serif'; ctx.textAlign = 'right';
    for (let i = 0; i <= 4; i++) {
        const y = padT + (plotH / 4) * i;
        const val = maxV - ((maxV - minV) / 4) * i;
        ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(W - padR, y); ctx.stroke();
        ctx.fillText(val.toFixed(curDec), padL - 6, y + 4);
    }

    ctx.textAlign = 'center';
    ctx.fillText(fmtDate(startTs, true), padL + 30, H - 8);
    ctx.fillText(fmtDate(endTs, true), W - padR - 30, H - 8);

    ctx.strokeStyle = '#1d4ed8'; ctx.lineWidth = 2.5;
    ctx.beginPath();
    chartPts.forEach((p, idx) => {
        const x = getX(p.utime), y = getY(parseFloat(p.value));
        idx === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
    });
    ctx.stroke();

    if (hoverIdx >= 0 && chartPts[hoverIdx]) {
        const p = chartPts[hoverIdx];
        const x = getX(p.utime), y = getY(parseFloat(p.value));
        ctx.fillStyle = '#dc2626';
        ctx.beginPath(); ctx.arc(x, y, 5, 0, Math.PI * 2); ctx.fill();

        const label = `${parseFloat(p.value).toFixed(curDec)} (${fmtDate(p.utime, true)})`;
        ctx.font = 'bold 13px sans-serif';
        const tw = ctx.measureText(label).width + 14;
        const tx = Math.min(Math.max(x - tw / 2, 4), W - tw - 4);
        ctx.fillStyle = '#0f172a'; ctx.fillRect(tx, 4, tw, 22);
        ctx.fillStyle = '#fff'; ctx.textAlign = 'left'; ctx.fillText(label, tx + 7, 19);
    }

    canvas.onmousemove = canvas.ontouchmove = e => {
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const mx = clientX - canvas.getBoundingClientRect().left;
        let best = -1, bestDist = 9999;
        chartPts.forEach((p, i) => {
            const dist = Math.abs(getX(p.utime) - mx);
            if (dist < bestDist) { bestDist = dist; best = i; }
        });
        if (best !== hoverIdx) drawCanvas(startTs, endTs, best);
    };
}
/*
function openData(sid, name, dec) {
    curSid = sid; curDec = dec; curPage = 1;
    document.getElementById('filterDate').value = '';
    document.getElementById('dataTitle').textContent = 'Messwerte: ' + name;
    document.getElementById('dataModal').showModal();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    loadDataList();
}
*/
function onDateFilterChange() { curPage = 1; loadDataList(); }

function clearDateFilter() {
    document.getElementById('filterDate').value = '';
    curPage = 1;
    loadDataList();
}

function changePage(delta) { curPage += delta; loadDataList(); }

async function loadDataList() {
    const selDate = document.getElementById('filterDate').value;
    const res = await fetch(location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'list', sensor_id: curSid, page: curPage, date: selDate })
    });
    const data = await res.json();
    const tbody = document.getElementById('dataTableBody');
    tbody.innerHTML = '';

    document.getElementById('pageInfo').textContent = `Seite ${data.page} / ${data.pages} (${data.total} Werte)`;
    document.getElementById('prevPageBtn').disabled = data.page <= 1;
    document.getElementById('nextPageBtn').disabled = data.page >= data.pages;

    if (!data.rows.length) {
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center">Keine Messwerte für diese Auswahl vorhanden.</td></tr>';
        return;
    }

    data.rows.forEach(r => {
        const val = r.value !== null ? r.value : '';
        const tr = document.createElement('tr');
        tr.innerHTML =
            `<td data-label="Zeitpunkt">${fmtDate(r.utime)}</td>` +
            `<td data-label="Messwert"><input type="number" step="any" class="inline-val" id="val_${r.utime}" value="${val}"></td>` +
            `<td class="actions-cell">` +
                `<button class="btn btn-primary btn-sm" onclick="updateVal(${r.utime})">Speichern</button>` +
                `<button class="btn btn-danger btn-sm" onclick="deleteVal(${r.utime})">Löschen</button>` +
            `</td>`;
        tbody.appendChild(tr);
    });
}

async function updateVal(utime) {
    const val = document.getElementById('val_' + utime).value;
    const res = await fetch(location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'update', sensor_id: curSid, utime: utime, value: val })
    });
    const json = await res.json();
    showToast(json.message, res.ok);
}

async function deleteVal(utime) {
    if (!confirm('Messwert vom ' + fmtDate(utime) + ' wirklich löschen?')) return;
    const res = await fetch(location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', sensor_id: curSid, utime: utime })
    });
    const json = await res.json();
    showToast(json.message, res.ok);
    loadDataList();
}

function showToast(msg, ok) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.background = ok ? '#15803d' : '#b91c1c';
    t.style.opacity = '1';
    setTimeout(() => t.style.opacity = '0', 2500);
}
</script>
</body>
</html>

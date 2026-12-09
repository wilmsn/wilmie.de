<?php
require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
$pdo = getDB();

$telnetHost = defined('TELNET_HOST') ? TELNET_HOST : '127.0.0.1';
$telnetPort = defined('TELNET_PORT') ? (int)TELNET_PORT : 7001;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input  = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    try {
        if ($action === 'push_config') {
            $nodeId  = (int)($input['node_id'] ?? 0);
            $changes = $input['changes'] ?? [];

            if ($nodeId <= 0 || empty($changes)) {
                throw new Exception("Keine Änderungen zum Senden vorhanden.");
            }

            $metaStmt = $pdo->query("SELECT channel, itemname, min, max, readonly FROM `node_configitem`");
            $itemsMeta = [];
            while ($m = $metaStmt->fetch()) {
                $itemsMeta[(int)$m['channel']] = $m;
            }

            $validCommands = [];

            foreach ($changes as $ch => $rawVal) {
                $ch = (int)$ch;
                if (!isset($itemsMeta[$ch])) {
                    throw new Exception("Unbekannter Channel $ch.");
                }
                $meta = $itemsMeta[$ch];
                if (in_array(strtolower((string)$meta['readonly']), ['y', '1', 'j', 't'])) {
                    throw new Exception("Item '{$meta['itemname']}' (Ch $ch) ist schreibgeschützt.");
                }
                if ($rawVal === '' || $rawVal === null || !is_numeric(str_replace(',', '.', (string)$rawVal))) {
                    throw new Exception("Ungültiger Zahlenwert für '{$meta['itemname']}'.");
                }

                $val = (float)str_replace(',', '.', (string)$rawVal);
                $min = (float)$meta['min'];
                $max = (float)$meta['max'];

                if ($val < $min || $val > $max) {
                    throw new Exception("Wert $val für '{$meta['itemname']}' liegt außerhalb [$min .. $max]!");
                }

                $validCommands[] = "push $nodeId $ch $val";
            }

            $fp = @fsockopen($telnetHost, $telnetPort, $errno, $errstr, 3);
            if (!$fp) {
                throw new Exception("Telnet-Verbindung zu $telnetHost:$telnetPort fehlgeschlagen ($errstr).");
            }
            stream_set_timeout($fp, 2);

            stream_set_blocking($fp, false);
            usleep(50000);
            fread($fp, 1024);
            stream_set_blocking($fp, true);

            foreach ($validCommands as $cmd) {
                fwrite($fp, $cmd . "\n");
                usleep(50000);
            }
            fclose($fp);

            echo json_encode([
                'status'  => 'ok',
                'message' => count($validCommands) . ' Änderung(en) per Telnet gesendet',
                'cmds'    => $validCommands
            ]);
            exit;
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// --- Nodes & deren gemeldete Config-Items laden ---
$nodes = $pdo->query("
    SELECT node_id, node_name 
    FROM `node` 
    WHERE html_show = 'y' or html_show = '1'
    ORDER BY html_order IS NULL, html_order ASC, node_id ASC
")->fetchAll();

$cfgRows = $pdo->query("
    SELECT d.node_id, d.channel, d.value, d.utime,
           i.itemname, i.min, i.max, i.readonly
    FROM `node_configdata` d
    INNER JOIN `node_configitem` i ON i.channel = d.channel
    WHERE LOWER(i.html_show) IN ('y', '1', 'j', 't')
    ORDER BY i.html_order IS NULL, i.html_order ASC, d.channel ASC
")->fetchAll();

$grouped  = [];
$timeInfo = [];

foreach ($cfgRows as $r) {
    $nid = (int)$r['node_id'];
    $grouped[$nid][] = $r;

    if (!empty($r['utime'])) {
        $ts = (int)$r['utime'];
        if (!isset($timeInfo[$nid])) {
            $timeInfo[$nid] = ['min' => $ts, 'max' => $ts];
        } else {
            if ($ts < $timeInfo[$nid]['min']) $timeInfo[$nid]['min'] = $ts;
            if ($ts > $timeInfo[$nid]['max']) $timeInfo[$nid]['max'] = $ts;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Node Konfiguration</title>
    <link rel="stylesheet" href="crud.css?v=<?= filemtime(__DIR__ . '/crud.css') ?>">
    <style>
        /* Kompaktes Icon-Grid für die Einstiegsseite */
        .node-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .node-tile {
            background: #fff;
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 14px 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.15s ease;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            position: relative;
        }
        .node-tile:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .node-tile.active {
            border-color: var(--primary);
            background: #eff6ff;
            box-shadow: 0 4px 10px rgba(29, 78, 216, 0.15);
        }
        .node-icon {
            width: 44px; height: 44px;
            margin: 0 auto 8px;
            border-radius: 50%;
            background: #e2e8f0;
            color: var(--primary);
            display: flex; align-items: center; justify-content: center;
        }
        .node-tile.active .node-icon {
            background: var(--primary);
            color: #fff;
        }
        .node-tile-title { font-weight: 700; font-size: 1rem; margin-bottom: 2px; }
        .node-tile-sub { font-size: 0.82rem; color: var(--muted); }
        .node-tile-dates {
            font-size: 0.75rem; color: var(--muted);
            margin-top: 6px; padding-top: 6px;
            border-top: 1px dashed var(--border);
            line-height: 1.35;
        }
        .tile-dirty-dot {
            display: none;
            position: absolute; top: 8px; right: 8px;
            background: #eab308; color: #000;
            font-size: 0.72rem; font-weight: 700;
            padding: 2px 6px; border-radius: 99px;
        }
        .node-tile.has-dirty .tile-dirty-dot { display: inline-block; }

        /* Geöffnete Node-Detailkarte */
        .node-card {
            display: none;
            background: #fff; border: 1px solid var(--border); border-radius: 10px;
            margin-bottom: 18px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .node-card.open { display: block; }
        .node-header {
            background: #e2e8f0; padding: 12px 16px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
        }
        .node-header-title { font-weight: 700; font-size: 1.1rem; }
        .node-header-meta { font-size: 0.85rem; color: var(--muted); margin-top: 2px; }

        .cfg-row {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 12px; padding: 12px 16px; border-top: 1px solid var(--border);
        }
        .cfg-row.is-dirty { background: #fefce8; }
        .cfg-info { flex: 1; min-width: 210px; }
        .cfg-title { font-weight: 700; font-size: 1rem; }
        .cfg-meta { font-size: 0.85rem; color: var(--muted); }
        .cfg-input-wrap { display: flex; align-items: center; gap: 8px; }
        .cfg-input { width: 130px; padding: 7px 10px; font-size: 16px; font-weight: 600; }
        .cfg-input.is-dirty { border-color: #eab308; background: #fffbeb; }
        .cfg-input[readonly] { background: #f1f5f9; color: var(--muted); cursor: not-allowed; }
        .node-footer {
            background: #f8fafc; padding: 10px 16px; border-top: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
        }
        .dirty-badge { font-size: 0.9rem; font-weight: 600; color: #b45309; }
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) .node-tile,
    :root:not([data-theme="light"]) .node-card { background: var(--card); }
    :root:not([data-theme="light"]) .node-tile.active { background: #1e3a8a; }
    :root:not([data-theme="light"]) .node-icon,
    :root:not([data-theme="light"]) .node-header,
    :root:not([data-theme="light"]) .node-footer { background: #162032; color: var(--text); }
    :root:not([data-theme="light"]) .cfg-row.is-dirty { background: #422006; }
    :root:not([data-theme="light"]) .cfg-input.is-dirty { background: #451a03; border-color: #f59e0b; }
}
:root[data-theme="dark"] .node-tile,
:root[data-theme="dark"] .node-card { background: var(--card); }
:root[data-theme="dark"] .node-tile.active { background: #1e3a8a; }
:root[data-theme="dark"] .node-icon,
:root[data-theme="dark"] .node-header,
:root[data-theme="dark"] .node-footer { background: #162032; color: var(--text); }
:root[data-theme="dark"] .cfg-row.is-dirty { background: #422006; }
:root[data-theme="dark"] .cfg-input.is-dirty { background: #451a03; border-color: #f59e0b; }

    </style>
</head>
<body>

<div class="toolbar">
    <h1>Node Konfiguration</h1>
    <button class="btn btn-ghost btn-sm" onclick="location.reload()">↻ Aktualisieren</button>
</div>

<!-- 1. KOMPAKTE ICON-ÜBERSICHT ALLER NODES -->
<div class="node-grid">
<?php foreach ($nodes as $n):
    $nid   = (int)$n['node_id'];
    $items = $grouped[$nid] ?? [];
    if (empty($items)) continue;
    $minStr = isset($timeInfo[$nid]['min']) ? date('d.m.Y H:i', $timeInfo[$nid]['min']) : '—';
    $maxStr = isset($timeInfo[$nid]['max']) ? date('d.m.Y H:i', $timeInfo[$nid]['max']) : '—';
?>
    <div class="node-tile" id="node_tile_<?= $nid ?>" onclick="toggleNode(<?= $nid ?>)">
        <span class="tile-dirty-dot" id="tile_badge_<?= $nid ?>">Geändert</span>
        <div class="node-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                <rect x="9" y="9" width="6" height="6"></rect>
                <line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line>
                <line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line>
                <line x1="20" y1="9" x2="23" y2="9"></line><line x1="20" y1="14" x2="23" y2="14"></line>
                <line x1="1" y1="9" x2="4" y2="9"></line><line x1="1" y1="14" x2="4" y2="14"></line>
            </svg>
        </div>
        <div class="node-tile-title">
            <?= $n['node_name'] ? htmlspecialchars($n['node_name']) : 'Node #' . $nid ?>
        </div>
        <div class="node-tile-sub">Node #<?= $nid ?> · <?= count($items) ?> Werte</div>
        <div class="node-tile-dates">
            Min: <?= $minStr ?><br>
            Max: <?= $maxStr ?>
        </div>
    </div>
<?php endforeach; ?>
</div>

<!-- 2. DETAILANSICHT DER EINSTELLUNGEN (WIRD PER KLICK GEÖFFNET) -->
<?php foreach ($nodes as $n):
    $nid   = (int)$n['node_id'];
    $items = $grouped[$nid] ?? [];
    if (empty($items)) continue;
    $minStr = isset($timeInfo[$nid]['min']) ? date('d.m.Y H:i', $timeInfo[$nid]['min']) : '—';
    $maxStr = isset($timeInfo[$nid]['max']) ? date('d.m.Y H:i', $timeInfo[$nid]['max']) : '—';
?>
<div class="node-card" id="node_card_<?= $nid ?>">
    <div class="node-header">
        <div>
            <div class="node-header-title">
                Node #<?= $nid ?><?= $n['node_name'] ? ' – ' . htmlspecialchars($n['node_name']) : '' ?>
            </div>
            <div class="node-header-meta">
                Zeitraum der Einstellungen: <strong><?= $minStr ?></strong> bis <strong><?= $maxStr ?></strong>
            </div>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" onclick="closeNode(<?= $nid ?>)">✕ Schließen</button>
    </div>
    <div>
        <?php foreach ($items as $it):
            $ch    = (int)$it['channel'];
            $isRo  = in_array(strtolower((string)$it['readonly']), ['y', '1', 'j', 't']);
            $val   = ($it['value'] !== null) ? (string)(float)$it['value'] : '';
            $tsStr = $it['utime'] ? date('d.m.Y H:i', (int)$it['utime']) : '—';
        ?>
        <div class="cfg-row" id="row_<?= $nid ?>_<?= $ch ?>">
            <div class="cfg-info">
                <div class="cfg-title">
                    <?= htmlspecialchars($it['itemname']) ?>
                    <small style="color:var(--muted)">(Ch <?= $ch ?>)</small>
                </div>
                <div class="cfg-meta">
                    Bereich: <strong><?= (float)$it['min'] ?></strong> bis <strong><?= (float)$it['max'] ?></strong>
                    · Stand: <?= $tsStr ?>
                    <?= $isRo ? ' · <em>Read-Only</em>' : '' ?>
                </div>
            </div>
            <div class="cfg-input-wrap">
                <input
                    type="number"
                    step="any"
                    class="cfg-input"
                    data-node="<?= $nid ?>"
                    data-ch="<?= $ch ?>"
                    data-name="<?= htmlspecialchars($it['itemname']) ?>"
                    data-min="<?= (float)$it['min'] ?>"
                    data-max="<?= (float)$it['max'] ?>"
                    data-orig="<?= htmlspecialchars($val) ?>"
                    value="<?= htmlspecialchars($val) ?>"
                    min="<?= (float)$it['min'] ?>"
                    max="<?= (float)$it['max'] ?>"
                    <?= $isRo ? 'readonly' : 'oninput="markDirty(this)"' ?>
                >
            </div>
        </div>
        <?php endforeach; ?>

        <div class="node-footer">
            <span class="dirty-badge" id="status_<?= $nid ?>">Keine ungespeicherten Änderungen</span>
            <button type="button" class="btn btn-primary" id="btn_<?= $nid ?>" disabled onclick="pushNodeConfig(<?= $nid ?>)">
                Änderungen an Node senden
            </button>
        </div>
    </div>
</div>
<?php endforeach; ?>

<div id="toast"></div>
<script>
function toggleNode(nid) {
    const targetCard = document.getElementById('node_card_' + nid);
    const targetTile = document.getElementById('node_tile_' + nid);
    const isAlreadyOpen = targetCard.classList.contains('open');

    // Alle Karten und Kacheln deaktivieren (Accordion-Verhalten für maximale Übersicht)
    document.querySelectorAll('.node-card').forEach(c => c.classList.remove('open'));
    document.querySelectorAll('.node-tile').forEach(t => t.classList.remove('active'));

    if (!isAlreadyOpen) {
        targetCard.classList.add('open');
        targetTile.classList.add('active');
        targetCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function closeNode(nid) {
    document.getElementById('node_card_' + nid).classList.remove('open');
    document.getElementById('node_tile_' + nid).classList.remove('active');
}

function markDirty(input) {
    const nid  = input.dataset.node;
    const ch   = input.dataset.ch;
    const orig = input.dataset.orig;
    const cur  = input.value.trim();
    const row  = document.getElementById(`row_${nid}_${ch}`);

    const changed = (cur !== orig);
    input.classList.toggle('is-dirty', changed);
    row.classList.toggle('is-dirty', changed);

    updateNodeStatus(nid);
}

function updateNodeStatus(nid) {
    const card   = document.getElementById('node_card_' + nid);
    const tile   = document.getElementById('node_tile_' + nid);
    const badge  = document.getElementById('tile_badge_' + nid);
    const dirty  = card.querySelectorAll('.cfg-input.is-dirty');
    const status = document.getElementById('status_' + nid);
    const btn    = document.getElementById('btn_' + nid);

    if (dirty.length > 0) {
        status.textContent = `${dirty.length} Änderung(en) bereit zum Senden`;
        btn.disabled = false;
        tile.classList.add('has-dirty');
        badge.textContent = `${dirty.length} geändert`;
    } else {
        status.textContent = 'Keine ungespeicherten Änderungen';
        btn.disabled = true;
        tile.classList.remove('has-dirty');
    }
}

async function pushNodeConfig(nid) {
    const card   = document.getElementById('node_card_' + nid);
    const inputs = card.querySelectorAll('.cfg-input.is-dirty');
    if (!inputs.length) return;

    const changes = {};
    for (const inp of inputs) {
        const raw = inp.value.trim().replace(',', '.');
        const val = parseFloat(raw);
        const min = parseFloat(inp.dataset.min);
        const max = parseFloat(inp.dataset.max);
        const name = inp.dataset.name;

        if (raw === '' || isNaN(val)) {
            alert(`Bitte einen gültigen Zahlenwert für "${name}" eingeben.`);
            inp.focus();
            return;
        }
        if (val < min || val > max) {
            alert(`Fehler bei "${name}": Wert ${val} muss zwischen ${min} und ${max} liegen!`);
            inp.focus();
            return;
        }
        changes[inp.dataset.ch] = val;
    }

    const btn = document.getElementById('btn_' + nid);
    btn.disabled = true;

    try {
        const res = await fetch(location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'push_config', node_id: nid, changes: changes })
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message);

/*        for (const inp of inputs) {
            const val = parseFloat(inp.value.trim().replace(',', '.'));
            inp.value = val;
            inp.dataset.orig = String(val);
            inp.classList.remove('is-dirty');
            document.getElementById(`row_${nid}_${inp.dataset.ch}`).classList.remove('is-dirty');
        }
        updateNodeStatus(nid); */

        document.getElementById('status_' + nid).textContent =
            `${inputs.length} Änderung(en) an rf24hub gesendet – warte auf Bestätigung vom Node (↻ Aktualisieren zum Prüfen)`;
        showToast(json.message + ' (warte auf Node)', true);

        showToast(json.message, true);
    } catch (err) {
        alert(err.message);
        btn.disabled = false;
    }
}

function showToast(msg, ok) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.background = ok ? '#15803d' : '#b91c1c';
    t.style.opacity = '1';
    setTimeout(() => t.style.opacity = '0', 3000);
}
</script>
</body>
</html>

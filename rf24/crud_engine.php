<?php
require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
$pdo    = getDB();
$table  = $tableConfig['table'];
$pk     = $tableConfig['primary_key'];
$fields = $tableConfig['fields'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input  = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    try {
        if ($action === 'save') {
            $isNew = !empty($input['is_new']);
            $pkVal = $input[$pk] ?? null;

            if ($pkVal === '' || $pkVal === null) {
                throw new Exception("Pflichtfeld fehlt.");
            }

            $cols = [];
            $vals = [];

            foreach ($fields as $col => $meta) {
                if (!empty($meta['readonly'])) continue;
                if (!$isNew && $col === $pk) continue;

                $raw  = $input[$col] ?? null;
                $type = $meta['type'] ?? 'text';

                if ($raw === '' || $raw === null) {
                    $val = null;
                } elseif ($type === 'float') {
                    $val = (float)str_replace(',', '.', $raw);
                } elseif ($type === 'int' || $type === 'sint') {
                    $val = (int)$raw;
                } else {
                    $val = trim((string)$raw);
                }

                $cols[] = $col;
                $vals[] = $val;
            }

            if ($isNew) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$pk`=?");
                $chk->execute([$pkVal]);
                if ($chk->fetchColumn() > 0) {
                    throw new Exception("ID '$pkVal' existiert bereits!");
                }
                $cStr = implode(',', array_map(fn($c) => "`$c`", $cols));
                $pStr = implode(',', array_fill(0, count($cols), '?'));
                $pdo->prepare("INSERT INTO `$table` ($cStr) VALUES ($pStr)")->execute($vals);
            } else {
                $sStr = implode(',', array_map(fn($c) => "`$c`=?", $cols));
                $vals[] = $pkVal;
                $pdo->prepare("UPDATE `$table` SET $sStr WHERE `$pk`=?")->execute($vals);
            }

            echo json_encode(['status' => 'ok', 'message' => 'Gespeichert']);
            exit;
        }

        if ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$pk`=?");
            $stmt->execute([$input[$pk] ?? null]);
            echo json_encode(['status' => 'ok', 'message' => 'Gelöscht']);
            exit;
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

$orderBy = $tableConfig['order_by'] ?? "`$pk` ASC";
$listSql = $tableConfig['list_query'] ?? "SELECT * FROM `$table` ORDER BY $orderBy";
$rows    = $pdo->query($listSql)->fetchAll();

$defaults = [];
foreach ($fields as $col => $meta) {
    if (isset($meta['default'])) {
        $defaults[$col] = $meta['default'];
    }
}

function renderCell($val, $meta) {
    if ($val === null || $val === '') {
        return '<span style="color:#94a3b8">—</span>';
    }
    $type = $meta['type'] ?? 'text';
    if ($type === 'flag') {
        $yes = in_array(strtoupper((string)$val), ['1', 'Y', 'J', 'T']);
        $cls = $yes ? 'badge-yes' : 'badge-no';
        return '<span class="badge ' . $cls . '">' . htmlspecialchars($val) . '</span>';
    }
    if ($type === 'select' && isset($meta['options'][$val])) {
        return htmlspecialchars($meta['options'][$val]);
    }
    if ($type === 'textarea') {
        $txt = htmlspecialchars((string)$val);
        return '<div class="text-trunc" title="' . $txt . '">' . $txt . '</div>';
    }
    return htmlspecialchars((string)$val . ($meta['suffix'] ?? ''));
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tableConfig['title']) ?></title>
    <link rel="stylesheet" href="crud.css?v=<?= filemtime(__DIR__ . '/crud.css') ?>">
</head>
<body>

<div class="toolbar">
    <h1><?= htmlspecialchars($tableConfig['title']) ?> (<?= count($rows) ?>)</h1>
    <button class="btn btn-primary" onclick="openModal(event)">+ Neu</button>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <?php foreach ($fields as $col => $meta): ?>
                    <?php if (!empty($meta['hide_table'])) continue; ?>
                    <th><?= htmlspecialchars($meta['label']) ?></th>
                <?php endforeach; ?>
                <th>Aktionen</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row):
                $jRow   = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                $jPk    = htmlspecialchars(json_encode($row[$pk]), ENT_QUOTES, 'UTF-8');
                $rowCls = isset($tableConfig['row_class']) ? ($tableConfig['row_class'])($row) : '';
            ?>
            <tr class="<?= htmlspecialchars($rowCls) ?>">
                <?php foreach ($fields as $col => $meta): ?>
                    <?php if (!empty($meta['hide_table'])) continue; ?>
                    <td data-label="<?= htmlspecialchars($meta['label']) ?>">
                        <?= renderCell($row[$col] ?? null, $meta) ?>
                    </td>
                <?php endforeach; ?>
                <td class="actions-cell">
                    <button class="btn btn-ghost btn-sm" onclick="openModal(event, <?= $jRow ?>)">Bearbeiten</button>
                    <button class="btn btn-danger btn-sm" onclick="deleteRow(<?= $jPk ?>)">Löschen</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
                <tr><td colspan="99" style="text-align:center">Keine Daten</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<dialog id="editModal">
    <form id="crudForm" onsubmit="saveRow(event)">
        <div class="modal-header">
            <h2 id="modalTitle">Bearbeiten</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal()">✕</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="is_new" name="is_new" value="0">
            <div class="form-grid">
                <?php foreach ($fields as $col => $meta):
                    if (!empty($meta['hide_form'])) continue;
                    $type = $meta['type'] ?? 'text';
                    $ro   = !empty($meta['readonly']);
                    $full = ($type === 'textarea') ? 'form-full' : '';
                ?>
                <div class="form-group <?= $full ?>">
                    <label for="f_<?= $col ?>">
                        <?= htmlspecialchars($meta['label']) ?><?= ($col === $pk) ? ' *' : '' ?>
                    </label>
                    <?php if ($type === 'flag'): ?>
                        <select id="f_<?= $col ?>" name="<?= $col ?>" <?= $ro ? 'disabled' : '' ?>>
                            <option value="">-- Leer --</option>
                            <option value="y">y (Yes)</option>
                            <option value="n">n (No)</option>
                        </select>
                    <?php elseif ($type === 'select'): ?>
                        <select id="f_<?= $col ?>" name="<?= $col ?>" <?= $ro ? 'disabled' : '' ?>>
                            <option value="">-- Bitte wählen --</option>
                            <?php foreach (($meta['options'] ?? []) as $optVal => $optText): ?>
                                <option value="<?= htmlspecialchars((string)$optVal) ?>">
                                    <?= htmlspecialchars((string)$optText) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'textarea'): ?>
                        <textarea id="f_<?= $col ?>" name="<?= $col ?>" <?= $ro ? 'readonly' : '' ?>></textarea>
                    <?php else: ?>
                        <input
                            type="<?= in_array($type, ['int', 'sint', 'float']) ? 'number' : 'text' ?>"
                            id="f_<?= $col ?>"
                            name="<?= $col ?>"
                            <?= ($type === 'int') ? 'step="1" min="0"' : '' ?>
                            <?= ($type === 'sint') ? 'step="1"' : '' ?>
                            <?= ($type === 'float') ? 'step="0.01"' : '' ?>
                            <?= isset($meta['maxlength']) ? 'maxlength="' . (int)$meta['maxlength'] . '"' : '' ?>
                            <?= ($col === $pk) ? 'required' : '' ?>
                            <?= $ro ? 'readonly' : '' ?>
                        >
                    <?php endif; ?>
                    <?php if (!empty($meta['hint'])): ?>
                        <small><?= htmlspecialchars($meta['hint']) ?></small>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal()">Abbrechen</button>
            <button type="submit" class="btn btn-primary">Speichern</button>
        </div>
    </form>
</dialog>

<div id="toast"></div>
<script>
const PK_NAME  = <?= json_encode($pk) ?>;
const DEFAULTS = <?= json_encode($defaults) ?>;
const modal    = document.getElementById('editModal');
const form     = document.getElementById('crudForm');

function openModal(ev, data = null) {
    form.reset();
    const pkInput = document.getElementById('f_' + PK_NAME);
    if (data) {
        document.getElementById('modalTitle').textContent = 'Eintrag #' + data[PK_NAME];
        document.getElementById('is_new').value = '0';
        pkInput.readOnly = true;
        for (const [k, v] of Object.entries(data)) {
            const el = document.getElementById('f_' + k);
            if (el) el.value = v ?? '';
        }
    } else {
        document.getElementById('modalTitle').textContent = 'Neuer Eintrag';
        document.getElementById('is_new').value = '1';
        pkInput.readOnly = false;
        for (const [k, v] of Object.entries(DEFAULTS)) {
            const el = document.getElementById('f_' + k);
            if (el) el.value = v;
        }
    }

    // Scrollposition vom Iframe UND vom äußeren Portal merken
    const scrollX = window.scrollX;
    const scrollY = window.scrollY;
    let pScrollX = 0, pScrollY = 0;
    try {
        pScrollX = window.parent.scrollX;
        pScrollY = window.parent.scrollY;
    } catch (e) {}

    modal.showModal();

    const modalH = modal.offsetHeight || 600;
    const pageH  = document.documentElement.scrollHeight;
    const clickY = (ev && ev.pageY) ? Math.max(16, ev.pageY - 100) : 20;
    const maxTop = Math.max(16, pageH - modalH - 20);
    modal.style.top = Math.min(clickY, maxTop) + 'px';

    if (document.activeElement) document.activeElement.blur();

    // Beide Scrollpositionen (Iframe + Portal) sofort einfrieren
    window.scrollTo(scrollX, scrollY);
    try {
        window.parent.scrollTo(pScrollX, pScrollY);
    } catch (e) {}
}

function closeModal() { modal.close(); }

async function saveRow(e) {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.action = 'save';
    try {
        const res = await fetch(location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message);
        showToast(json.message, true);
        closeModal();
        setTimeout(() => location.reload(), 400);
    } catch (err) { alert(err.message); }
}

async function deleteRow(id) {
    if (!confirm('Eintrag #' + id + ' wirklich löschen?')) return;
    try {
        const res = await fetch(location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', [PK_NAME]: id })
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message);
        showToast(json.message, true);
        setTimeout(() => location.reload(), 400);
    } catch (err) { alert(err.message); }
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

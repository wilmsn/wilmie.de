<?php
// Einbinden der bestehenden Datenbank-Verbindung (aus Block 2)
$instance="entw";
require_once ('/etc/webserver/'.$instance.'_config.php');
require_once 'menu_logic.php';

$message = "";

// 1. NEUEN MENÜPUNKT SPEICHERN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title']);
    $url = trim($_POST['url']);
    $bookmark = trim($_POST['bookmark']);
    $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    $position = !empty($_POST['position']) ? intval($_POST['position']) : 0;

    if (!empty($title) && !empty($url)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO ".$menu_tab." (parent_id, title, url, bookmark, position) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$parent_id, $title, $url, $bookmark, $position]);
            $message = "<div class='alert success'>Menüpunkt erfolgreich hinzugefügt!</div>";
            
            // Nach dem Insert die Menüdaten im Skript neu laden
            header("Location: admin.php?success=1");
            exit;
        } catch (\PDOException $e) {
            $message = "<div class='alert error'>Fehler beim Speichern: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    } else {
        $message = "<div class='alert error'>Bitte Titel und URL ausfüllen.</div>";
    }
}
// 2. MENÜPUNKT LÖSCHEN
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM ".$menu_tab." WHERE id = ?");
        $stmt->execute([$delete_id]);
        header("Location: admin.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $message = "<div class='alert error'>Fehler beim Löschen: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Erfolgsmeldungen nach Redirect abfangen
if (isset($_GET['success'])) $message = "<div class='alert success'>Menüpunkt erfolgreich hinzugefügt!</div>";
if (isset($_GET['deleted'])) $message = "<div class='alert success'>Menüpunkt gelöscht (Kaskadierende Löschung aktiv).</div>";

// Alle Menüpunkte flach für das Formular und die Liste laden
$stmt = $pdo->query("SELECT * FROM ".$menu_tab." ORDER BY parent_id ASC, position ASC");
$flat_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menü-Verwaltungsoberfläche</title>
    <style>
        :root {
            --bg-primary: #f4f7f6;
            --bg-card: #ffffff;
            --text-main: #333333;
            --accent: #0076ff;
            --danger: #ff3b30;
            --success: #34c759;
            --border-color: #e0e0e0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, sans-serif; }
        body { background-color: var(--bg-primary); color: var(--text-main); padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        h1, h2 { margin-bottom: 20px; }
        .card { background: var(--bg-card); padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 20px; }
        
        /* Formular-Styling */
        .form-group { margin-bottom: 15px; display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: bold; font-size: 0.9rem; }
        .form-group input, .form-group select { padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 1rem; }
        .btn { background: var(--accent); color: white; border: none; padding: 12px 20px; border-radius: 4px; cursor: pointer; font-size: 1rem; }
        .btn-danger { background: var(--danger); font-size: 0.85rem; padding: 5px 10px; text-decoration: none; color: white; border-radius: 4px; }
        
        /* Info-Boxen */
        .alert { padding: 12px; border-radius: 4px; margin-bottom: 15px; font-weight: bold; }
        .success { background-color: #e2f7e6; color: var(--success); }
        .error { background-color: #ffebe9; color: var(--danger); }
        
        /* Tabellen-Styling */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; border-bottom: 1px solid var(--border-color); text-align: left; }
        th { background-color: #fafafa; }
        .nav-links { margin-bottom: 20px; display: block; text-decoration: none; color: var(--accent); font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="nav-links">← Zurück zur Webseite</a>
        <h1>Menü-Verwaltungsoberfläche</h1>
        
        <?php echo $message; ?>

        <!-- BLOCK: NEUEN EINTRAG ERSTELLEN -->
        <div class="card">
            <h2>Neuen Menüpunkt hinzufügen</h2>
            <form action="admin.php" method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label for="title">Titel des Menüpunkts</label>
                    <input type="text" id="title" name="title" required placeholder="z. B. Impressum">
                </div>

                <div class="form-group">
                    <label for="url">Datei</label>
                    <input type="text" id="url" name="url" required placeholder="z. B. home.html">
                </div>

                <div class="form-group">
                    <label for="bookmark">Bookmark</label>
                    <input type="text" id="bookmark" name="bookmark" required placeholder="z. B. home">
                </div>

                <div class="form-group">
                    <label for="parent_id">Übergeordneter Menüpunkt (Optional)</label>
                    <select id="parent_id" name="parent_id">
                        <option value="">-- Hauptmenü-Ebene (Kein Eltern-Element) --</option>
                        <?php foreach ($flat_items as $item): ?>
                            <option value="<?php echo $item['id']; ?>">
                                <?php echo htmlspecialchars($item['title']) . " (ID: " . $item['id'] . ")"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="position">Sortierungs-Position (Höhere Nummer = weiter hinten)</label>
                    <input type="number" id="position" name="position" value="0" min="0">
                </div>

                <button type="submit" class="btn">Menüpunkt speichern</button>
            </form>
        </div>

        <!-- BLOCK: AKTUELLE STRUKTUR ANZEIGEN & LÖSCHEN -->
        <div class="card">
            <h2>Bestehende Menüpunkte</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Übergeordnet (Parent)</th>
                        <th>Titel</th>
                        <th>URL</th>
                        <th>Bookmark</th>
                        <th>Position</th>
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($flat_items)): ?>
                        <tr><td colspan="6">Keine Menüpunkte in der Datenbank gefunden.</td></tr>
                    <?php else: ?>
                        <?php foreach ($flat_items as $item): ?>
                            <tr>
                                <td><?php echo $item['id']; ?></td>
                                <td><?php echo $item['parent_id'] ? $item['parent_id'] : '<em style="color:#aaa;">Hauptmenü</em>'; ?></td>
                                <td><strong><?php echo htmlspecialchars($item['title']); ?></strong></td>
                                <td><code><?php echo htmlspecialchars($item['url']); ?></code></td>
                                <td><code><?php echo htmlspecialchars($item['bookmark']); ?></code></td>
                                <td><?php echo $item['position']; ?></td>
                                <td>
                                    <a href="admin.php?delete=<?php echo $item['id']; ?>" 
                                       class="btn-danger" 
                                       onclick="return confirm('Möchten Sie diesen Eintrag wirklich löschen? ACHTUNG: Untermenüs werden automatisch mitgelöscht!');">
                                       Löschen
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>





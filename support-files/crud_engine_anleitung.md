# Anleitung zur Nutzung der `crud_engine.php`

Diese Anleitung beschreibt, wie du mit der **`crud_engine.php`** neue Tabellen-Verwaltungsseiten (Create, Read, Update, Delete) erstellst, Felder konfigurierst, eigene SQL-Abfragen einbindest und Zeilen dynamisch einfärbst.

---

## 1. Grundprinzip & Dateistruktur

Die **`crud_engine.php`** ist eine generische Engine, die aus einem PHP-Konfigurationsarray (`$tableConfig`) automatisch eine vollständige Weboberfläche mit Übersichtstabelle, Modal-Formular (Neu & Bearbeiten), Löschfunktion, Validierung und Dark-Mode-Unterstützung generiert.

### Benötigte Basisdateien im Projektordner
Alle Konfigurationsdateien liegen im selben Verzeichnis wie die Basisdateien:

* `config.php` – Stellt die PDO-Datenbankverbindung (`getDB()`) bereit.
* `crud.css` – Zentrales Stylesheet (inkl. Responsive-Layout, Modals, Warn-Zeilen und Dark Mode).
* `crud_engine.php` – Die eigentliche CRUD-Logik und HTML/JS-Oberfläche.
* `<deine_tabelle>.php` – Deine individuelle Konfigurationsdatei (z. B. `nodes.php`, `sensors.php`, `node_configitem.php`).

---

## 2. Schnellstart: Neue CRUD-Seite erstellen

Um eine neue Tabelle verwaltbar zu machen, legst du eine neue PHP-Datei an (z. B. `meine_tabelle.php`), definierst `$tableConfig` und bindest am Ende `crud_engine.php` ein:

```php
<?php
$tableConfig = [
    'title'       => 'Meine Einträge verwalten',
    'table'       => 'meine_tabelle',
    'primary_key' => 'id',
    'order_by'    => 'id ASC',

    'fields' => [
        'id' => [
            'label' => 'ID',
            'type'  => 'int',
            'hint'  => 'Eindeutiger Schlüssel'
        ],
        'bezeichnung' => [
            'label'     => 'Bezeichnung',
            'type'      => 'text',
            'maxlength' => 100
        ],
        'aktiv' => [
            'label'   => 'Aktiv',
            'type'    => 'flag',
            'default' => 'y'
        ]
    ]
];

require_once __DIR__ . '/crud_engine.php';
```

---

## 3. Optionen von `$tableConfig` im Detail

### 3.1 Haupt-Schlüssel

| Schlüssel | Pflicht | Beschreibung | Beispiel |
| :--- | :---: | :--- | :--- |
| `title` | Ja | Überschrift in der Toolbar und im `<title>`-Tag. | `'Nodes verwalten'` |
| `table` | Ja | Exakter Name der Zieltabelle in MariaDB für `INSERT`, `UPDATE` und `DELETE`. | `'node'` |
| `primary_key` | Ja | Spaltenname des Primärschlüssels (wird beim Bearbeiten gesperrt). | `'node_id'` |
| `order_by` | Nein | Standard-Sortierung (greift nur, wenn keine eigene `list_query` gesetzt ist). | `'node_id ASC'` |
| `list_query` | Nein | Eigene SQL-`SELECT`-Abfrage für die Übersichtstabelle (z. B. für `JOIN`s). | Siehe Abschnitt 5 |
| `row_class` | Nein | Callback-Funktion `function($row)` zur dynamischen CSS-Klassenvergabe pro Zeile. | Siehe Abschnitt 6 |
| `fields` | Ja | Assoziatives Array aller Spalten und deren Eigenschaften. | Siehe Abschnitt 4 |

---

## 4. Feldkonfiguration (`fields`)

Jeder Eintrag in `'fields'` hat als Schlüssel den **exakten Spaltennamen** (oder den Alias aus `list_query`) und als Wert ein Konfigurationsarray.

### 4.1 Unterstützte Feldtypen (`type`)

| `type` | HTML-Element | Verhalten & Besonderheiten |
| :--- | :--- | :--- |
| `text` | `<input type="text">` | Standard-Textfeld. Unterstützt `maxlength`. |
| `int` | `<input type="number" step="1" min="0">` | Ganze Zahlen ab `0` (z. B. IDs, Channels, Reihenfolge). |
| `sint` | `<input type="number" step="1">` | Vorzeichenbehaftete Ganzzahlen inkl. negativer Werte (z. B. `-1` für unendlich). |
| `float` | `<input type="number" step="0.01">` | Dezimalzahlen (Komma wird beim Speichern automatisch in Punkt gewandelt). |
| `flag` | `<select>` | Auswahlmenü mit `-- Leer --`, `y (Yes)` und `n (No)`. In der Tabelle als farbige Badge dargestellt. |
| `select` | `<select>` | Benutzerdefiniertes Dropdown-Menü. Benötigt zusätzlich `'options' => [wert => 'Anzeigetext']`. |
| `textarea` | `<textarea>` | Mehrzeiliges Textfeld über die volle Breite des Formulars. In der Tabelle gekürzt mit Tooltip. |

### 4.2 Zusätzliche Feld-Attribute

| Attribut | Typ | Wirkung |
| :--- | :--- | :--- |
| `label` | `string` | Anzeigename in der Tabellenkopfzeile und über dem Eingabefeld. |
| `default` | `mixed` | Vorbelegter Standardwert beim Klick auf **„+ Neu“**. |
| `hint` | `string` | Kleiner Hilfetext unterhalb des Eingabefelds im Formular. |
| `maxlength` | `int` | Maximale Zeichenlänge für Textfelder. |
| `suffix` | `string` | Einheit, die in der Tabelle hinter dem Wert angezeigt wird (z. B. `' V'`). |
| `readonly` | `bool` | Sperrt das Feld im Formular und schließt es von `INSERT`/`UPDATE` aus. |
| `hide_table` | `bool` | Blendet die Spalte in der Übersichtstabelle aus; bleibt im Bearbeiten-Formular editierbar. |
| `hide_form` | `bool` | Zeigt das Feld nur in der Übersichtstabelle an; erscheint nicht im Formular (ideal für `JOIN`-Spalten). |

---

## 5. Eigene SQL-Abfragen (`list_query`) & Dropdowns

Wenn in der Übersichtstabelle zusätzliche Live-Daten aus anderen Tabellen (z. B. `sensor_im`) angezeigt oder Fremdschlüssel als Dropdown angeboten werden sollen:

```php
<?php
require_once __DIR__ . '/config.php';
$pdo = getDB();

// 1. Dropdown-Optionen aus Datenbank laden
$nodeOptions = [];
$stmt = $pdo->query("SELECT node_id, node_name FROM `node` ORDER BY node_id ASC");
while ($n = $stmt->fetch()) {
    $nodeOptions[$n['node_id']] = '#' . $n['node_id'] . ($n['node_name'] ? ' – ' . $n['node_name'] : '');
}

$tableConfig = [
    'title'       => 'Sensoren verwalten',
    'table'       => 'sensor',
    'primary_key' => 'sensor_id',

    // 2. Eigene Abfrage mit LEFT JOIN für Live-Werte
    'list_query'  => "
        SELECT s.*,
               im.last_value AS last_val
        FROM `sensor` s
        LEFT JOIN `sensor_im` im ON im.sensor_id = s.sensor_id
        ORDER BY s.sensor_id ASC
    ",

    'fields' => [
        'sensor_id' => ['label' => 'Sensor ID', 'type' => 'int'],
        'node_id'   => ['label' => 'Node', 'type' => 'select', 'options' => $nodeOptions],

        // Nur in der Tabelle anzeigen (nicht speichern/bearbeiten):
        'last_val'  => ['label' => 'Letzter Wert', 'type' => 'text', 'readonly' => true, 'hide_form' => true],

        // Nur im Formular bearbeiten (Tabelle bleibt kompakt):
        'add_info'  => ['label' => 'Zusatzinfo', 'type' => 'textarea', 'hide_table' => true]
    ]
];

require_once __DIR__ . '/crud_engine.php';
```

> **Wichtiger Hinweis:** Sobald `list_query` gesetzt ist, wird `order_by` ignoriert. Die `ORDER BY`-Klausel muss dann direkt am Ende von `list_query` stehen.

---

## 6. Zeilen farblich hervorheben (`row_class`)

Über `'row_class'` können einzelne Tabellenzeilen abhängig von ihren Werten eingefärbt werden. In `crud.css` ist dafür bereits die Warn-Klasse `row-alert` (rote Hinterlegung) definiert.

```php
    'row_class' => function ($row) {
        $isHidden   = strtolower((string)($row['html_show'] ?? '')) === 'n';
        $unmastered = strtolower((string)($row['mastered'] ?? '')) === 'n';
        $utime      = (int)($row['bat_volt_utime'] ?? 0);
        $tooOld     = ($utime === 0 || $utime < (time() - 7 * 86400));

        return ($isHidden || $unmastered || $tooOld) ? 'row-alert' : '';
    },
```

---

## 7. Portal-Iframe & Dark Mode

* **Iframe-Positionierung:** Beim Klick auf **„+ Neu“** oder **„Bearbeiten“** öffnet sich das Modal automatisch auf der vertikalen Klick-Höhe (`ev.pageY`) und friert die Scrollposition sowohl des Iframes als auch des übergeordneten Portals (`window.parent`) ein.
* **Dark Mode:** Die Oberfläche passt sich automatisch an die Systemeinstellung (`prefers-color-scheme: dark`) an oder kann über `data-theme="dark"` / `localStorage.setItem('portal_theme', 'dark')` gesteuert werden.
* **Cache-Busting:** Änderungen an `crud.css` werden durch `crud.css?v=<?= filemtime(__DIR__ . '/crud.css') ?>` automatisch ohne manuelles Leeren des Browser-Caches geladen.

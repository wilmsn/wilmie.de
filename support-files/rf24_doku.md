# Gesamtdokumentation: Sensor- & Node-Verwaltungsportal (`rf24hub`-Frontend)

Diese Dokumentation beschreibt den technischen Aufbau, die Datenbankstruktur, die einzelnen Web-Module sowie die Schnittstelle zum Backend-Daemon **`rf24hub`**.

---

## 1. Systemarchitektur & Technologie-Stack

Das System bietet eine performante, responsiv gestaltete Web-Oberfläche zur Verwaltung von Sensor-Nodes, historischen Messwerten und Remote-Konfigurationen. Alle Ansichten sind für die Einbettung über `<iframe>` in ein übergeordnetes Portal konzipiert.

* **Webserver:** Apache2 (VirtualHost auf Port `8088`, DocumentRoot `/data/projekte/webserver/www_8088/`, Projektordner `/rf24/`)
* **Backend-Sprache:** PHP (PDO mit Prepared Statements, integrierte JSON-API-Endpunkte pro Modul)
* **Datenbank:** MariaDB
* **Frontend:** HTML5, zentrales CSS-Designsystem (`crud.css`) und Vanilla JavaScript (ohne externe Bibliotheken oder CDNs)
* **Backend-Daemon (`rf24hub`):** Kommunikation über TCP-Socket (Telnet-Protokoll auf Port `7001`)

---

## 2. Dateistruktur im Überblick

Alle Dateien befinden sich im Projektverzeichnis `/data/projekte/webserver/www_8088/rf24/`:

| Datei | Kategorie | Aufgabe |
| :--- | :--- | :--- |
| `config.php` | Basis / Konfiguration | Stellt die PDO-Datenbankverbindung (`getDB()`) sowie optionale Telnet-Parameter (`TELNET_HOST`, `TELNET_PORT`) bereit. |
| `crud.css` | Basis / Design | Zentrales Stylesheet (Tabellen, Karten, Badges, Modals, Toast-Meldungen, Warn-Zeilen, Dark Mode). |
| `crud_engine.php` | Basis / Core-Engine | Generischer CRUD-Generator (Create, Read, Update, Delete) für Stammdatentabellen. |
| `nodes.php` | Stammdaten-Modul | Verwaltung der Tabelle `node` inkl. Live-Spannungsanzeige und Status-Warnungen. |
| `sensors.php` | Stammdaten-Modul | Verwaltung der Tabelle `sensor` inkl. Live-Messwert und Nachkommastellen-Formatierung. |
| `node_configitem.php` | Stammdaten-Modul | Verwaltung des Parameter-Katalogs (`node_configitem`) inkl. Anzahl aktiver Nodes. |
| `sensordata.php` | Messwerte & Grafik | Gruppierte Sensor-Übersicht, interaktive Verlaufsdiagramme (Canvas) und Einzelwert-Editor. |
| `node_config.php` | Konfiguration & Push | Kachelbasierte Node-Konfiguration mit Validierung und Telnet-Push an `rf24hub`. |

---

## 3. Datenbankstruktur (MariaDB)

### 3.1 Stammdaten-Tabellen
* **`node`**: Verwaltet die Knotenpunkte im Netzwerk.
  * `node_id` (PK), `node_name`, `html_order`, `bat_lv`, `bat_channel`, `html_show` (`y`/`n`), `mastered` (`y`/`n`), `add_info`.
* **`sensor`**: Definiert die Messkanäle pro Node.
  * `sensor_id` (PK), `sensor_name`, `node_id` (FK), `channel`, `fhem_dev`, `store_days` (`-1` = unendlich), `html_show` (`y`/`n`), `html_order`, `dezimal` (Anzahl Nachkommastellen), `add_info`.

### 3.2 Messwerte & Echtzeit-Cache
* **`sensordata`**: Historische Messwert-Zeitreihen.
  * `sensor_id`, `utime` (Unix-Timestamp), `value`.
  * *Index:* `idx_sensor_utime (sensor_id, utime)` für schnelle Zeitraum- und Tagesabfragen.
* **`sensor_im`**: Performance-Tabelle für den jeweils letzten Messwert pro Sensor (vermeidet teure `MAX(utime)`-Scans über `sensordata`).
  * `sensor_id` (PK), `last_value` (`FLOAT`), `last_utime`, `delta_utime`, `old_utime`, `records`.

### 3.3 Node-Konfiguration
* **`node_configitem`**: Katalog aller verfügbaren Konfigurationsparameter.
  * `channel` (PK), `itemname`, `min` (`FLOAT`), `max` (`FLOAT`), `readonly` (`y`/`n`), `html_show` (`y`/`n`), `html_order`.
* **`node_configdata`**: Vom jeweiligen Node gemeldete Parameter und deren aktuelle Werte (werden ausschließlich durch den `rf24hub` geschrieben/aktualisiert).
  * `node_id`, `channel`, `value` (`FLOAT`), `utime`.

---

## 4. Beschreibung der einzelnen Module

### 4.1 Generische CRUD-Engine (`crud_engine.php`)
* **Konfigurationsgesteuert:** Erzeugt aus `$tableConfig` automatisch Übersichtstabellen, Modal-Formulare und JSON-Endpunkte für `save` und `delete`.
* **Feldtypen:** `text`, `int`, `sint` (inkl. negativer Zahlen wie `-1`), `float`, `flag` (`y`/`n`), `select` und `textarea`.
* **Sichtbarkeit & Queries:** Unterstützt `hide_table`, `hide_form`, `readonly`, benutzerdefinierte SQL-Abfragen (`list_query`) sowie dynamische Zeilen-Klassen (`row_class`).
* **Portal-Iframe-Optimierung:** Positioniert Modals exakt auf der vertikalen Klickhöhe (`ev.pageY`) und friert die Scrollposition von Iframe und Eltern-Portal (`window.parent`) ein.

### 4.2 Node-Verwaltung (`nodes.php`)
* **Sortierung & Ansicht:** Sortiert nach `node_id ASC`. Zeigt `Node ID`, `Name`, aktuelle `Nodespannung` (Channel `79` aus `sensor_im`), `Stand Spannung` und `Zusatzinfo`.
* **Detail-Modal:** Ermöglicht zusätzlich das Bearbeiten von `Reihenfolge`, `Volt LV`, `Bat Channel`, `html_show` und `mastered`.
* **Visuelle Alarmierung (`row-alert`):** Hebt Zeilen automatisch **rot** hervor, wenn mindestens eine Bedingung erfüllt ist:
  1. `html_show = 'n'`
  2. `mastered = 'n'`
  3. Spannungswert fehlt komplett (`NULL`) oder ist älter als **7 Tage** (`last_utime < now - 7 Tage`).

### 4.3 Sensor-Verwaltung (`sensors.php`)
* **Sortierung & Ansicht:** Sortiert nach `sensor_id ASC`. Zeigt `Sensor ID`, `Name`, `Node`, `Channel` sowie `Letzter Wert` und `Zeitpunkt` aus `sensor_im`.
* **Formatierung:** Formatiert den letzten Messwert direkt per SQL (`FORMAT(..., 'de_DE')`) mit exakt der in `dezimal` hinterlegten Anzahl an Nachkommastellen.
* **Detail-Modal:** Pflege von `FHEM Device`, `Speicher (T)` (`-1` = unendlich), `HTML Show`, `Reihenfolge`, `Dezimal` und `Zusatzinfo`.

### 4.4 Konfigurations-Katalog (`node_configitem.php`)
* **Ansicht:** Zeigt alle definierten Konfigurations-Channels inkl. `Minimum`, `Maximum`, `Read-Only`, `HTML Show`, `Reihenfolge` sowie einer berechneten Spalte `Aktive Nodes` (Anzahl der Nodes in `node_configdata`, die diesen Channel nutzen).
* **Hervorhebung:** Deaktivierte Items (`html_show = 'n'`) werden über `row-alert` optisch markiert.

### 4.5 Messwerte & Verlaufsdiagramme (`sensordata.php`)
* **Übersicht nach Node:** Gruppiert alle sichtbaren Sensoren nach ihrem Node (auf-/zuklappbar) und zeigt den letzten Wert aus `sensor_im` an.
* **Verlaufsdiagramm (HTML5 Canvas):**
  * Zeitraumwahl (`24 Stunden`, `7 Tage`, `30 Tage`) und Navigation (`◀ Zurück`, `Aktuell`, `Vor ▶`).
  * Zeigt `Min`, `Ø`, `Max`, Datenpunkt-Anzahl sowie einen interaktiven Maus-/Touch-Cursor mit Einzelwert-Tooltip.
* **Einzelwert-Editor:**
  * Paginierte Tabelle der historischen Messwerte aus `sensordata`.
  * Integrierter **Kalender-Filter (`<input type="date">`)** zum gezielten Anspringen eines Datums.
  * Bearbeiten und Löschen einzelner Messwerte.

### 4.6 Node-Konfiguration & Telnet-Schnittstelle (`node_config.php`)
* **Kachel-Übersicht:** Stellt alle aktiven Nodes als kompaktes Kachel-Grid dar. Jede Kachel zeigt Node-Name, ID, Anzahl der Parameter sowie das älteste (`Min`) und neueste (`Max`) Änderungsdatum (`utime`) aus `node_configdata`.
* **Parameter-Bearbeitung:** Ein Klick auf eine Kachel öffnet die vom Node gemeldeten Items (gefiltert nach `html_show = 'y'`, sortiert nach `html_order`). Items mit `readonly = 'y'` sind gesperrt.
* **Validierung & Änderungserkennung:**
  * Markiert geänderte Werte optisch (`is-dirty`).
  * Prüft im Frontend und im PHP-Backend streng gegen `node_configitem.min` und `node_configitem.max`.
* **Zusammenspiel mit `rf24hub` (Telnet Port `7001`):**
  * Baut per `fsockopen` eine TCP-Verbindung zu `TELNET_HOST:7001` auf.
  * Sendet **ausschließlich die geänderten Werte** im Format:
    ```text
    push <node_id> <channel> <value>
    ```
  * **Wichtig:** `node_config.php` schreibt **nicht** direkt in `node_configdata`. Die Tabelle bleibt auf dem alten Stand, bis der Node die Änderung verarbeitet hat und der `rf24hub` die bestätigten Werte in die Datenbank zurückschreibt (prüfbar über *„↻ Aktualisieren“*).

---

## 5. Server-Konfiguration & Design-System

* **Apache VirtualHost (`localhost_8088.conf`):** Bereinigte Apache-2.4-Konfiguration ohne `FallbackResource` (verhindert interne Rekursionsschleifen `AH00125`).
* **Dark Mode (`crud.css`):** Unterstützt automatischen Dark Mode über `prefers-color-scheme: dark` sowie manuelles Umschalten über `data-theme="dark"` / `localStorage.getItem('portal_theme')` synchron über alle Iframes hinweg.
* **Cache-Busting:** CSS-Einbindungen nutzen `crud.css?v=<?= filemtime(__DIR__ . '/crud.css') ?>` für sofortige Aktualisierung nach Änderungen.

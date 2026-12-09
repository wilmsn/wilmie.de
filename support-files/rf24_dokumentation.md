# System- & Programmdokumentation: Sensor- & Node-Verwaltungsportal

## 1. Systemarchitektur & Technologie-Stack

Das Projekt ist eine leichtgewichtige, performante Web-Oberfläche zur Verwaltung von IoT-/Sensor-Nodes, deren Messwerten sowie deren Remote-Konfiguration. Alle Module sind speziell für die Einbettung über `<iframe>` in ein übergeordnetes Web-Portal optimiert.

* **Webserver:** Apache2 (VirtualHost auf Port `8088`, DocumentRoot `/data/projekte/webserver/www_8088/`, Projektpfad `/rf24/`)
* **Backend:** PHP (PDO mit Prepared Statements, JSON-API-Endpunkte innerhalb der jeweiligen PHP-Dateien)
* **Datenbank:** MariaDB
* **Frontend:** Reines HTML5, modernes CSS (`crud.css`) und Vanilla JavaScript (ohne externe Frameworks oder CDNs)
* **Hardware-/Daemon-Anbindung:** TCP-Socket-Schnittstelle (Telnet-Protokoll auf Port `7001`)

---

## 2. Datenbankstruktur (MariaDB)

Das System greift auf sechs zentrale Tabellen zu:

### Stammdaten
* **`node`**: Verwaltet die physischen/logischen Knotenpunkte.
  * *Schlüsselfelder:* `node_id` (PK), `node_name`, `html_order`, `bat_lv`, `bat_channel`, `html_show` (`y`/`n`), `mastered` (`y`/`n`), `add_info`.
* **`sensor`**: Definiert die Messkanäle pro Node.
  * *Schlüsselfelder:* `sensor_id` (PK), `sensor_name`, `node_id` (FK), `channel`, `fhem_dev`, `store_days` (`-1` = unendlich), `html_show` (`y`/`n`), `html_order`, `dezimal` (Anzahl Nachkommastellen), `add_info`.

### Messwerte & Performance-Cache
* **`sensordata`**: Historische Zeitreihendaten aller Sensoren.
  * *Schlüsselfelder:* `sensor_id`, `utime` (Unix-Timestamp), `value`.
  * *Performance-Index:* Zusammengesetzter Index `idx_sensor_utime (sensor_id, utime)` für schnelle Zeitraum- und Tagesabfragen.
* **`sensor_im`** *(In-Memory / Current-Value Cache)*: Hält den jeweils aktuellsten Messwert pro Sensor bereit, um teure `MAX(utime)`-Abfragen über `sensordata` zu vermeiden.
  * *Schlüsselfelder:* `sensor_id` (PK), `last_value` (`FLOAT`), `last_utime`, `delta_utime`, `old_utime`, `records`.

### Node-Konfiguration
* **`node_configitem`**: Katalog aller verfügbaren Konfigurationsparameter.
  * *Schlüsselfelder:* `channel`, `itemname`, `min` (`FLOAT`), `max` (`FLOAT`), `readonly` (`y`/`n`), `html_show` (`y`/`n`), `html_order`.
* **`node_configdata`**: Speichert die tatsächlich von einem Node gemeldeten Parameter und deren aktuelle Werte.
  * *Schlüsselfelder:* `node_id`, `channel`, `value` (`FLOAT`), `utime`.

---

## 3. Dateistruktur & Module

Alle Dateien liegen im Projektverzeichnis `/data/projekte/webserver/www_8088/t1/`:

| Datei | Typ | Funktion |
| :--- | :--- | :--- |
| `config.php` | Konfiguration | Zentrale Datenbankverbindung (`getDB()` via PDO) sowie optionale Telnet-Parameter (`TELNET_HOST`, `TELNET_PORT`). |
| `crud.css` | Stylesheet | Zentrales, responsives Design-System (Tabellen, Karten, Badges, Modals, Toast-Meldungen, Warn-Markierungen). |
| `crud_engine.php` | Core-Engine | Generischer, konfigurationsgesteuerter CRUD-Generator (Create, Read, Update, Delete) für Stammdatentabellen. |
| `nodes.php` | Modul | Verwaltung der Tabelle `node` inkl. Live-Spannungsanzeige und Status-Warnungen. |
| `sensors.php` | Modul | Verwaltung der Tabelle `sensor` inkl. Live-Anzeige des letzten Messwerts. |
| `sensordata_view.php` | Modul | Visualisierung, Verlaufsdiagramme und Einzelwert-Pflege für alle Sensoren. |
| `node_config_view.php` | Modul | Kachelbasierte Konfigurations-Oberfläche mit Validierung und Telnet-Push-Schnittstelle. |

---

## 4. Funktionsbeschreibung der einzelnen Module

### 4.1 Generische CRUD-Engine (`crud_engine.php`)
* **Konfigurationsprinzip:** Steuert Tabellen- und Formularaufbau über ein PHP-Array (`$tableConfig`).
* **Unterstützte Feldtypen:** `text`, `int` (Ganzzahlen ≥ 0), `sint` (vorzeichenbehaftete Ganzzahlen inkl. `-1`), `float`, `flag` (`y`/`n`), `select` (Dropdowns) und `textarea`.
* **Sichtbarkeitssteuerung:**
  * `hide_table`: Blendet Detailfelder in der Übersichtstabelle aus, belässt sie aber editierbar im Modal.
  * `hide_form`: Zeigt berechnete oder gejointe Live-Spalten nur in der Übersichtstabelle an.
* **Custom Queries & Styling:** Unterstützt eigene SQL-Abfragen (`list_query`) sowie dynamische Zeilen-Hervorhebungen (`row_class`).
* **Iframe-Portal-Optimierung:** Berechnet beim Öffnen eines Modals die vertikale Klickposition (`ev.pageY`) sowie die Modal-Höhe und friert die Scrollposition von Iframe und Eltern-Portal (`window.parent`) ein, um unerwünschtes Springen zu verhindern.

### 4.2 Node-Verwaltung (`nodes.php`)
* **Übersicht:** Sortiert aufsteigend nach `node_id`. Zeigt `Node ID`, `Name`, aktuelle `Nodespannung` (Channel `79` aus `sensor_im`), `Stand Spannung` und `Zusatzinfo`.
* **Detail-Modal:** Ermöglicht zusätzlich die Pflege von `Reihenfolge`, `Volt LV`, `Bat Channel`, `html_show` und `mastered`.
* **Visuelle Alarmierung (`row-alert`):** Hebt Zeilen automatisch **rot** hervor, wenn mindestens eine Bedingung zutrifft:
  1. `html_show = 'n'`
  2. `mastered = 'n'`
  3. Spannungswert fehlt komplett (`NULL`) oder ist älter als **7 Tage** (`last_utime < now - 7 Tage`).

### 4.3 Sensor-Verwaltung (`sensors.php`)
* **Übersicht:** Sortiert nach `sensor_id`. Zeigt `Sensor ID`, `Name`, `Node` (mit Namen), `Channel` sowie den aktuellen Messwert und Zeitstempel aus `sensor_im`.
* **Präzise Formatierung:** Formatiert den letzten Messwert direkt per SQL (`FORMAT(..., 'de_DE')`) mit exakt der im Feld `dezimal` hinterlegten Anzahl an Nachkommastellen.
* **Detail-Modal:** Pflege von `FHEM Device`, `Speicher (T)` (`-1` für unbegrenzte Speicherung), `HTML Show`, `Reihenfolge`, `Dezimal` und `Zusatzinfo`.

### 4.4 Messwerte & Verlaufsdiagramme (`sensordata_view.php`)
* **Gruppierte Übersicht:** Listet alle Sensoren übersichtlich nach zugehörigem Node auf (inkl. Auf-/Zuklappen der Node-Karten und aktuellem Wert aus `sensor_im`).
* **Interaktives Verlaufsdiagramm (HTML5 Canvas):**
  * Zeitraumwahl (`24 Stunden`, `7 Tage`, `30 Tage`) sowie zeitliches Blättern (`◀ Zurück`, `Aktuell`, `Vor ▶`).
  * Zeigt statistische Kennwerte (`Min`, `Ø`, `Max`, `Anzahl Punkte`) sowie einen interaktiven Maus-/Touch-Cursor mit Einzelwert-Tooltip.
* **Einzelwert-Editor & Tagesfilter:**
  * Paginierte Tabellenansicht der historischen Messwerte aus `sensordata`.
  * Integrierter **Kalender-Filter (`<input type="date">`)** zum gezielten Anspringen eines bestimmten Tages.
  * Inline-Bearbeitung und Löschung einzelner Messwerte.

### 4.5 Node-Konfiguration & Telnet-Push (`node_config_view.php`)
* **Kompakte Einstiegsseite:** Stellt alle aktiven Nodes als übersichtliches **Kachel-Grid** dar. Jede Kachel zeigt Node-Namen, ID, Anzahl der gemeldeten Parameter sowie das älteste (`Min`) und neueste (`Max`) Änderungsdatum (`utime`) der Konfiguration.
* **Dynamische Parameter-Maske:** Ein Klick auf eine Kachel öffnet die von diesem Node in `node_configdata` gemeldeten Konfigurations-Items (gefiltert nach `html_show = 'y'` und sortiert nach `html_order`). Schreibgeschützte Items (`readonly = 'y'`) sind gesperrt.
* **Änderungserkennung & Validierung:**
  * Markiert geänderte Felder optisch (`is-dirty`) und aktiviert den Sende-Button erst bei tatsächlichen Änderungen.
  * Prüft im Frontend und im PHP-Backend streng, ob der neue Wert innerhalb von `[node_configitem.min .. node_configitem.max]` liegt.
* **Telnet-Übertragung:**
  * Baut per PHP-Socket (`fsockopen`) eine Verbindung zu `TELNET_HOST:7001` auf.
  * Sendet **ausschließlich die geänderten Parameter** im Format:
    ```text
    push <node_id> <channel> <value>
    ```
  * Die Aktualisierung von `value` und `utime` in der Tabelle `node_configdata` erfolgt durch den Node über das Backend, den RF24HUb.

---

## 5. Server-Konfiguration & Cache-Handling

* **Apache VirtualHost (`localhost_8088.conf`):** Bereinigte Apache-2.4-Konfiguration (`Require all granted`, deaktiviertes `FallbackResource` zur Vermeidung von Rekursionsschleifen `AH00125`).
* **Cache-Busting:** CSS-Einbindungen nutzen `crud.css?v=<?= filemtime(__DIR__ . '/crud.css') ?>`, sodass Browser Änderungen an Stylesheets sofort ohne manuellen Cache-Reset übernehmen.


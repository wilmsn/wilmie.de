# Technische Dokumentation & Architekturkonzept: Wilmie.de Portal

**Stand:** Dezember 2026  
**Stack:** PHP 8+ (PDO / MySQL), Vanilla JavaScript (ES6+), HTML5 (`<dialog>`, `<iframe>`), CSS3 (Custom Properties, Flexbox)

---

## 1. Systemarchitektur & Gesamtkonzept

Das Webportal **Wilmie.de** arbeitet nach dem Prinzip einer **Single-Page-Application (SPA) mit isoliertem iFrame-Content-Container**. 

Während die Hauptseite (`index.php`) das zentrale Navigationsmenü, die Top-Bar, das Bookmark-Handling und das Routing steuert, werden sämtliche internen Unterseiten dynamisch in ein nahtlos eingebettetes `<iframe>` geladen. Dadurch bleiben Menü- und Browser-Status erhalten, ohne dass bei jedem Klick ein vollständiger Seiten-Reload der Hauptanwendung stattfindet.

### Kernfunktionen im Überblick
* **Dynamischer Menübaum (PHP/MySQL):** Rekursiver Aufbau verschachtelter Navigationsebenen inklusive auf- und zuklappbarer Akkordeon-Gruppen.
* **Sprechende URLs & Bookmark-Routing (JS History API):** Interne Pfade (z. B. `/t1/nodes.php`) werden in der Browser-Adresszeile über Kurz-Slugs (`/mein-bookmark`) dargestellt und sind direkt aufrufbar.
* **Automatisches Tab-Handling:** Vollständige `http://`- und `https://`-Links im Menü öffnen sich automatisch in einem unabhängigen Browser-Tab (`_blank`).
* **Isolierte Inhaltsanzeige (`<iframe>` + `ResizeObserver`):** Unterseiten laufen in einem eigenen JavaScript-Kontext; die Höhe des Frames passt sich automatisch dem Inhalt an.

---

## 2. Datenmodell & Backend-Logik (PHP)

### 2.1 Datenbankstruktur (`$menu_tab`)
Die Menüpunkte und Bookmark-Zuordnungen werden zentral in einer MySQL-Tabelle verwaltet:

| Spalte | Typ | Beschreibung |
| :--- | :--- | :--- |
| `id` | `INT` (PK) | Eindeutige ID des Menüeintrags |
| `parent_id` | `INT` (NULL) | Verweis auf übergeordnete `id` (`NULL` = Hauptebene) |
| `position` | `INT` | Sortierreihenfolge innerhalb einer Ebene |
| `title` | `VARCHAR` | Anzeigetitel im Navigationsmenü |
| `url` | `VARCHAR` | Zielpfad (z. B. `home.php`), externe URL (`https://...`) oder `#` für Gruppenüberschriften |
| `bookmark` | `VARCHAR` | Sprechender URL-Slug für die Adresszeile (z. B. `start` → `/start`) |

### 2.2 Baumaufbau & JSON-Export (`menu.php`)
1. **Datenbankabfrage:** Alle Einträge werden per PDO sortiert nach `parent_id ASC, position ASC` geladen.
2. **Rekursive Verknüpfung:** Über ein assoziatives Referenz-Array (`$items_by_id`) wird ein verschachtelter Baum (`$menu_tree`) aufgebaut.
3. **Bookmark-Mapping:** Alle aktiven Einträge (`url != ''` und `url != '#'`) werden per `json_encode(..., JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)` als JSON-Array für das Frontend bereitgestellt.

### 2.3 HTML-Rendering (`renderMenu()`)
Die Funktion `renderMenu(array $elements)` unterscheidet drei Typen von Menüeinträgen:

| Eintragstyp | Bedingung | Gerendertes HTML-Element | Verhalten |
| :--- | :--- | :--- | :--- |
| **Akkordeon-Gruppe** | Hat Kinder & `url` ist leer oder `#` | `<button type="button" class="submenu-toggle">` | Klappt Untermenü per Klick auf/zu, navigiert nicht |
| **Verlinkter Oberpunkt** | Hat Kinder & eigene `url` | `<a href="...">` + `<button class="submenu-toggle-icon">` | Link lädt Seite; Pfeil-Button klappt Untermenü auf/zu |
| **Statische Überschrift** | Keine Kinder & `url` ist leer oder `#` | `<span class="menu-heading">` | Nicht anklickbare Kategorie-Überschrift |
| **Navigations-Link** | Keine Kinder & gültige `url` | `<a href="...">` | Wird vom zentralen JS-Event-Listener abgefangen |

---

## 3. Frontend-Routing & Navigation (JavaScript)

### 3.1 Initialisierung & Browser-Historie
* **`DOMContentLoaded`:** Liest den ersten Pfad-Slug aus `window.location.pathname` aus, löst ihn über `url_by_bookmark(slug)` in die echte Zieldatei auf und lädt diese (Fallback: `home.php`).
* **`popstate`-Event:** Reagiert auf die Zurück- und Vorwärts-Buttons des Browsers, indem der gespeicherte Zustand (`event.state.url`) oder der aktuelle URL-Slug erneut in das iFrame geladen wird (reine `#`-Anker werden ignoriert).

### 3.2 Zentrales Menü-Event-Handling (`#navOverlay`)
Ein einzelner Event-Listener auf dem Container `#navOverlay` steuert sämtliche Interaktionen im Menü:
1. **Akkordeon-Steuerung:** Klicks auf `.submenu-toggle` oder `.submenu-toggle-icon` schalten die Klasse `.open` am übergeordneten `<li class="has-children">` um und aktualisieren `aria-expanded`.
2. **Externe / Absolute URLs:** Links, die mit `http://` oder `https://` beginnen (`/https?:\/\//i`), schließen das Menü und öffnen die URL über `window.open(href, '_blank', 'noopener,noreferrer')` in einem eigenen Tab.
3. **Interne Links:** Relative Pfade werden per `event.preventDefault()` abgefangen, über `url_by_bookmark()` aufgelöst und an `loadPage(url, true)` übergeben.

### 3.3 Seitenladen & iFrame-Isolation (`loadPage()` / `insPage()`)
* **URL-Synchronisation:** `loadPage()` ermittelt über `bookmark_by_url(url)` den zugehörigen Slug und aktualisiert die Adresszeile ohne Seiten-Reload via `history.pushState()` bzw. `history.replaceState()`.
* **Aktiver Menüstatus (`syncMenuState()`):** Markiert den aktuellen Link im Menü mit `.active` und öffnet automatisch alle übergeordneten `.has-children`-Gruppen (auch über mehrere Ebenen hinweg).
* **Sauberer Kontextwechsel (`insPage()`):**
  1. Trennt einen bestehenden `ResizeObserver`.
  2. Zerstört das vorherige `<iframe>` vollständig (verhindert Memory-Leaks und veraltete Event-Listener) und blendet einen Ladeindikator ein.
  3. Erstellt ein neues `<iframe>` und lädt die Zielseite über `iframe.contentWindow.location.replace(resolvedUrl)`, um doppelte Einträge in der Browser-Historie zu vermeiden.
  4. Passt nach dem `load`-Event den Seitentitel (`document.title`) sowie über einen `ResizeObserver` laufend die Höhe des iFrames an den Inhalt an.
* **Fehlerbehandlung:** Erkennt 404-Seiten anhand des iFrame-Titels oder Ladefehler und öffnet das native `<dialog id="error-overlay">` über `showModal()`.

---

## 4. UI-Design & CSS-Architektur

### 4.1 Layout-Struktur
* **Design-Tokens (`:root`):** Zentrale Verwaltung von Farben (`--bg`, `--nav-bg`, `--border: #a80329`, `--accent`). Globales `box-sizing: border-box` verhindert horizontale Überstände.
* **Sticky Top-Bar (`.menu`):** Fixierte `60px` hohe Kopfleiste mit drei Bereichen:
  * `.menu-left`: Animierter 3-Linien-Burger-Button (`.burger-menu`), der beim Öffnen zu einem `X` rotiert.
  * `.menu-center`: Zentrierter Seitentitel.
  * `.menu-right`: Lesezeichen-Button (`.bookmark-btn`), der bei verfügbarer Bookmark-URL eingeblendet wird und die direkte Bookmark-URL aufruft.
* **Slide-in-Navigation (`.nav-overlay`):** `220px` breite Seitenleiste unterhalb der Top-Bar (`top: 60px`), die per CSS-Transition (`left: -220px` → `left: 0`) eingeblendet wird.

### 4.2 Akkordeon- & Status-Styling
* **Gruppen & Überschriften:** `.submenu-toggle` und `.menu-heading` nutzen `text-transform: uppercase`, `font-size: 0.78rem` und eine dezente untere Trennlinie zur visuellen Gliederung. Der Pfeil (`.arrow`) dreht sich im Zustand `.has-children.open` um `90deg`.
* **Einrückung:** Unterpunkte werden ohne `padding` auf `<ul>` direkt über `padding-left` auf den Links eingerückt (`26px` in der 2. Ebene, `38px` in der 3. Ebene), sodass Hover- und Aktiv-Markierungen immer bündig über die volle Breite laufen.
* **Aktiver Zustand (`.nav-overlay a.active`):** Hebt die aktuell geöffnete Seite fett und mit einem linken weinroten Indikatorbalken (`var(--border)`) hervor.

---

## 5. Bekannte Rahmenbedingungen & Erweiterungsmöglichkeiten

* **Same-Origin-Policy:** Die automatische Höhenanpassung (`ResizeObserver`), Titelübernahme und 404-Erkennung im iFrame funktionieren für alle Seiten derselben Domain/Origin. Bei Cross-Origin-Inhalten greift ein `try/catch`-Fallback (`height: 80vh`).
* **Webserver-Rewrite-Regeln:** Damit direkte Aufrufe von Bookmark-URLs (z. B. `https://wilmie.de/mein-bookmark`) nicht vom Webserver mit `404` abgewiesen werden, muss eine Rewrite-Regel (z. B. via `.htaccess` oder Nginx `try_files`) alle nicht physisch existierenden Pfade auf `index.php` umleiten.

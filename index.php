<?php 
// Einbinden der Datenbank- und Menü-Logik (Block 2)
require_once 'menu_logic.php'; 
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<!-- <link rel='stylesheet' type='text/css' href='/haussteuerung.css' /> -->
<title>Aufbau neue Website</title>

<style>
/* --- CSS VARIABLES & SYSTEM FONTS --- */
:root {
    --bg: #f4f6f9;
    --bg-card: lightgray;
    --text-main: #333333;
    --border-color: #e0e0e0;
    --border: #a80329;
    --nav-bg: lightgray;
    --nav-text: #000000;
    --nav-line: #333;
}

[data-theme="dark"] {
    --bg: #333333;
    --bg-card: #333333;
    --text-main: #dddddd;
    --border-color: #e0e0e0;
    --border: #a80329;
    --nav-bg: #333333;
    --nav-text: #dddddd;
    --nav-line: #ccc;
}

*, *::before, *::after {
    box-sizing: border-box;
}

body {
    background-color: var(--bg);
    color: var(--text-main);
    line-height: 1.6;
    margin: 0;
}

/* --- TOP MENU-ZEILE --- */
.menu {
    position: sticky;
    top: 0;
    left: 0;
    width: 100%;
    height: 60px;
    background-color: var(--bg-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 15px;
    border-bottom: 1px solid var(--border-color);
    z-index: 1000;
}

.menu-left {
    flex: 0 0 40px;
}

.menu-center {
    font-weight: bold;
    font-size: 1.1rem;
    text-align: center;
    flex: 1;
}

.menu-right {
    flex: 0 0 80px;
    display: flex;
    justify-content: flex-end;
}

/* Der Burger-Button */
.burger-menu {
    width: 40px;
    height: 30px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    cursor: pointer;
    background: none;
    border: none;
    padding: 0;
}

.line {
    width: 100%;
    height: 4px;
    background-color: var(--nav-line);
    border-radius: 2px;
    transition: all 0.3s ease-in-out;
}

/* Burger-Animation zum "X" */
.burger-menu.open .line:nth-child(1) {
    transform: translateY(13px) rotate(45deg);
}

.burger-menu.open .line:nth-child(2) {
    opacity: 0;
}

.burger-menu.open .line:nth-child(3) {
    transform: translateY(-13px) rotate(-45deg);
}

/* --- STYLING FÜR DEN BOOKMARK-BUTTON --- */
.bookmark-btn {
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    display: flex;
    justify-content: center;
    align-items: center;
    transition: transform 0.2s ease;
}

.bookmark-btn.hidden {
    display: none;
}

.bookmark-btn svg {
    width: 30px;
    height: 30px;
    fill: none;
    stroke: gray;
    stroke-width: 2;
    transition: fill 0.2s ease, stroke 0.2s ease;
}

.bookmark-btn:hover {
    transform: scale(1.1);
}

.bookmark-btn.active svg {
    fill: gray;
}

/* --- MENÜ OVERLAY & VERSCHACHTELUNG --- */
.nav-overlay {
    position: fixed;
    top: 60px;
    left: -220px;
    width: 220px;
    height: calc(100vh - 60px);
    background-color: var(--nav-bg);
    border-right: 1px solid var(--border-color);
    transition: left 0.4s ease-in-out;
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 999;
}

.nav-overlay.open {
    left: 0;
}

.nav-overlay ul {
    list-style: none;
    margin: 0;
    padding: 0;
    width: 100%;
}

/* Abstand vor einer neuen Hauptgruppe */
.nav-overlay > ul > li:not(:first-child) {
    margin-top: 6px;
}

/* Flexbox für Gruppen-Zeile */
.nav-overlay .menu-item-wrapper {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Klickbare Gruppenüberschrift (Akkordeon-Button) */
.nav-overlay .submenu-toggle {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: none;
    border: none;
    border-bottom: 1px solid rgba(0, 0, 0, 0.12);
    padding: 12px 15px 6px 15px;
    font-family: inherit;
    font-weight: 700;
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--nav-text);
    opacity: 0.75;
    cursor: pointer;
    text-align: left;
    transition: opacity 0.15s ease, background-color 0.15s ease;
}

.nav-overlay .submenu-toggle:hover {
    opacity: 1;
    background-color: rgba(0, 0, 0, 0.05);
}

/* Optionaler Pfeil-Button, falls ein Oberpunkt selbst ein Link ist */
.nav-overlay .submenu-toggle-icon {
    background: none;
    border: none;
    padding: 8px 12px;
    color: var(--nav-text);
    cursor: pointer;
    font-size: 0.85rem;
}

/* Pfeil dreht sich beim Öffnen um 90 Grad nach unten */
.nav-overlay .submenu-toggle .arrow,
.nav-overlay .submenu-toggle-icon {
    font-size: 0.85rem;
    transition: transform 0.25s ease;
}

.nav-overlay .has-children.open > .menu-item-wrapper .arrow,
.nav-overlay .has-children.open > .menu-item-wrapper .submenu-toggle-icon {
    transform: rotate(90deg);
}

/* Statische Überschrift ohne Unterpunkte */
.nav-overlay .menu-heading {
    display: block;
    padding: 12px 15px 4px 15px;
    font-weight: 700;
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--nav-text);
    opacity: 0.6;
    border-bottom: 1px solid rgba(0, 0, 0, 0.12);
    margin-bottom: 4px;
    cursor: default;
    user-select: none;
}

/* Untermenü standardmäßig eingeklappt */
.nav-overlay .has-children > ul {
    display: none;
    background-color: rgba(0, 0, 0, 0.03);
}

/* Untermenü aufgeklappt */
.nav-overlay .has-children.open > ul {
    display: block;
}

/* Anklickbare Menü-Links */
.nav-overlay a {
    display: block;
    flex: 1;
    padding: 8px 15px;
    color: var(--nav-text);
    text-decoration: none;
    font-size: 0.95rem;
    border-left: 3px solid transparent;
    transition: background-color 0.15s ease, border-color 0.15s ease;
    cursor: pointer;
}

.nav-overlay a:hover {
    background-color: rgba(0, 0, 0, 0.08);
    border-left-color: var(--border);
}

.nav-overlay a.active {
    background-color: rgba(168, 3, 41, 0.12);
    border-left-color: var(--border);
    font-weight: 700;
}

/* Einrückung für Unterpunkte (2. und 3. Ebene) */
.nav-overlay .has-children > ul a,
.nav-overlay .has-children > ul .submenu-toggle {
    padding-left: 26px;
}

.nav-overlay .has-children > ul .has-children > ul a {
    padding-left: 38px;
}

/* --- IFRAME & LADEANZEIGE --- */
.portal-iframe {
    width: 100%;
    border: none;
    display: block;
}

.loading-indicator {
    padding: 2rem;
    text-align: center;
}

/* --- FEHLERDIALOG --- */
dialog {
    border: none;
    border-radius: 8px;
    padding: 24px;
    max-width: 400px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
}

dialog::backdrop {
    background-color: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(3px);
}

.error-icon {
    font-size: 2rem;
    display: block;
    margin-bottom: 10px;
}

#close-error-btn {
    background-color: var(--border);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    margin-top: 15px;
}

/* Trennlinien im Menü passen sich im Dark Mode an */
[data-theme="dark"] .nav-overlay .submenu-toggle,
[data-theme="dark"] .nav-overlay .menu-heading {
    border-bottom-color: rgba(255, 255, 255, 0.12);
}

[data-theme="dark"] .nav-overlay .submenu-toggle:hover,
[data-theme="dark"] .nav-overlay a:hover {
    background-color: rgba(255, 255, 255, 0.08);
}

[data-theme="dark"] .nav-overlay .has-children > ul {
    background-color: rgba(255, 255, 255, 0.03);
}

/* Fehler-Dialog im Dark Mode */
[data-theme="dark"] dialog {
    background-color: var(--bg-card);
    color: var(--text-main);
    border: 1px solid var(--border-color);
}

/* Styling für den Theme-Button in der Top-Leiste */
.theme-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.25rem;
    padding: 5px 8px;
    line-height: 1;
    transition: transform 0.2s ease;
}

.theme-btn:hover {
    transform: scale(1.1);
}

</style>
</head>
<body>

<!-- Der Flex-Behälter (Elternelement) -->
<div class="menu">
    <!-- Die Flex-Elemente (Kindelemente) -->
    <div class="menu-left">
        <button class="burger-menu" id="menuBtn" aria-label="Menü öffnen">
            <span class="line"></span>
            <span class="line"></span>
            <span class="line"></span>
        </button>
    </div>
    <div class="menu-center">
        <div class="brand-title">Wilmie.de</div>
    </div>
    <div class="menu-right">
      <button id="themeToggleBtn" class="theme-btn" type="button" title="Farbschema wechseln" aria-label="Dark Mode umschalten">
        🌙
      </button>
    </div>
</div>

<!-- Content-Bereich für das isolierte iFrame -->
<main id="mainContent" class="main-content">
    <div id="loadingIndicator" class="loading-indicator">
        <h1>Contentseite</h1>
        <p>Page is loading ....</p>
    </div>
    <!-- Das <iframe> wird hier per JavaScript sauber erzeugt und bei Seitenwechsel komplett ersetzt -->
</main>

<!-- Die Menüestruktur -->
<nav class="nav-overlay" id="navOverlay">
    <?php echo renderMenu($menu_tree); ?>
</nav>
        
<!-- NATIVES FEHLER-OVERLAY (Standardmäßig unsichtbar) -->
<dialog id="error-overlay" aria-labelledby="error-title" aria-describedby="error-desc">
    <div class="error-content">
        <span class="error-icon" aria-hidden="true">⚠️</span>
        <h3 id="error-title">Fehler</h3>
        <p id="error-desc">Ein unerwarteter Fehler ist aufgetreten.</p>
        <button class="btn-close" id="close-error-btn" type="button">Schließen</button>
    </div>
</dialog>

<!-- Empfohlenes CSS für ein nahtloses iFrame ohne doppelte Scrollbalken -->
<style>
    .main-content {
        position: relative;
        width: 100%;
    }

    .portal-iframe {
        display: block;
        width: 100%;
        border: none;
        overflow: hidden;
        min-height: 60vh; /* Verhindert Layout-Sprünge beim Laden */
    }
</style>

<script>
const menuBtn = document.getElementById('menuBtn');
const navOverlay = document.getElementById('navOverlay');
const mainContent = document.getElementById('mainContent');
const bookmarkBtn = document.getElementById('bookmarkBtn');

const errorModal = document.getElementById('error-overlay');
const errorTitle = document.getElementById('error-title');
const errorDesc = document.getElementById('error-desc');
const closeErrorBtn = document.getElementById('close-error-btn');

const default_page = "home.php"; // Defaultseite
let oldbookmark = "";
let currentResizeObserver = null;

// PHP-Daten sicher übernehmen und in ein echtes JS-Array umwandeln
const rawBookmark = <?php echo is_string($json) ? $json : json_encode($json); ?>;
const bookmarkList = Array.isArray(rawBookmark) ? rawBookmark : Object.values(rawBookmark || {});

function bookmark_by_url(url) {
  if (!url || typeof url !== 'string') return "";
  const cleanUrl = url.trim().replace(/^\/+/, '');
  for (let i = 0; i < bookmarkList.length; i++) {
    const entry = bookmarkList[i];
    const item = Array.isArray(entry) ? entry[0] : entry;
    if (item && typeof item.url === 'string') {
      const dbUrl = item.url.trim().replace(/^\/+/, '');
      if (dbUrl === cleanUrl) {
        return (item.bookmark || "").trim();
      }
    }
  }
  return "";
}

function url_by_bookmark(mybookmark) {
  if (!mybookmark || typeof mybookmark !== 'string') return "";
  for (let i = 0; i < bookmarkList.length; i++) {
    const entry = bookmarkList.at(i);
    const item = Array.isArray(entry) ? entry.at(0) : entry;
    if (item && item.bookmark === mybookmark) {
      return item.url || "";
    }
  }
  return "";
}

const showBookmarkBtn = () => {
  if (bookmarkBtn) bookmarkBtn.classList.remove('hidden');
};

const hideBookmarkBtn = () => {
  if (bookmarkBtn) bookmarkBtn.classList.add('hidden');
};

const closeMenu = () => {
  if (menuBtn) menuBtn.classList.remove('open');
  if (navOverlay) navOverlay.classList.remove('open');
};

function triggerError(title, message) {
  if (!errorModal) return;
  errorTitle.textContent = title;
  errorDesc.textContent = message;
  if (typeof errorModal.showModal === 'function') {
    errorModal.showModal();
  }
}

// Initiales Laden beim Aufruf der Webseite
document.addEventListener("DOMContentLoaded", () => {
  const pathParts = window.location.pathname.split('/');
  const currentSlug = pathParts.at(1) || "";
  const load_page = url_by_bookmark(currentSlug);
  
  if (load_page !== "") {
    if (load_page.toLowerCase().startsWith("http")) {
      window.open(load_page, "_blank");
      loadPage(default_page, false);
    } else {
      loadPage(load_page, false);
    }
    hideBookmarkBtn();
  } else {
    loadPage(default_page, false);
  }
});

// Browser Zurück- und Vorwärts-Button abfangen
window.addEventListener('popstate', (event) => {
  // Ignorieren, falls nur ein Anker (#) in der URL geklickt wurde
  if (window.location.hash && !event.state) return;

  if (event.state && event.state.url) {
    loadPage(event.state.url, false);
  } else {
    const pathParts = window.location.pathname.split('/');
    const currentSlug = pathParts.at(1) || "";
    const pageFromUrl = url_by_bookmark(currentSlug);
    loadPage(pageFromUrl || default_page, false);
  }
});

// Menü öffnen/schließen
if (menuBtn && navOverlay) {
  menuBtn.addEventListener('click', () => {
    menuBtn.classList.toggle('open');
    navOverlay.classList.toggle('open');
  });
}

// Lesezeichen-Button
if (bookmarkBtn) {
  bookmarkBtn.addEventListener('click', () => {
    if (oldbookmark && oldbookmark !== "#") {
      top.location.href = location.protocol + '//' + location.host + '/' + oldbookmark;
    }
  });
}

// Fehler-Overlay schließen
if (closeErrorBtn && errorModal) {
  closeErrorBtn.addEventListener('click', () => {
    errorModal.close();
  });
}

/**
 * Zentrale Navigationsfunktion
 */
function loadPage(url, addToHistory = true) {
  closeMenu();

  if (!url || typeof url !== 'string') return;

  if (url.toLowerCase().startsWith("http")) {
    window.open(url, "_blank");
    return;
  }

  const aktbookmark = bookmark_by_url(url);
  if (aktbookmark !== oldbookmark) {
    showBookmarkBtn();
    oldbookmark = aktbookmark;
  }

  // URL in der Adresszeile aktualisieren
  const targetPath = (aktbookmark && aktbookmark !== "#") ? '/' + aktbookmark : '/';
  
  if (addToHistory) {
    history.pushState({ url: url }, "", targetPath);
  } else {
    history.replaceState({ url: url }, "", targetPath);
  }

  syncMenuState(url);
  insPage(url);
}

/**
 * Lädt die Unterseite in ein komplett isoliertes iFrame
 */
const insPage = (url) => {
  if (!mainContent) return;

  // 1. Alten ResizeObserver stoppen
  if (currentResizeObserver) {
    currentResizeObserver.disconnect();
    currentResizeObserver = null;
  }

  // 2. Vorheriges iFrame und alten JS-Kontext komplett zerstören
  mainContent.innerHTML = `
    <div id="loadingIndicator" class="loading-indicator">
      <h1>Contentseite</h1>
      <p>Page is loading ....</p>
    </div>
  `;

  // 3. Neues iFrame anlegen
  const iframe = document.createElement('iframe');
  iframe.className = 'portal-iframe';
  iframe.title = 'Seiteninhalt';
  iframe.style.display = 'none';

  // Pfad ab Domain-Root aufbauen
  const resolvedUrl = url.startsWith('/') ? url : '/' + url;

  iframe.addEventListener('load', () => {
    // Initiales leeres Frame ignorieren
    try {
      const loadedPath = (iframe.contentWindow.location.pathname + iframe.contentWindow.location.search).replace(/^\/+/, '');
      syncMenuState(loadedPath);
    } catch (e) {}

    const loader = document.getElementById('loadingIndicator');
    if (loader) loader.remove();
    iframe.style.display = 'block';

    try {
      const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
      iframeDoc.documentElement.setAttribute(
        'data-theme',
        document.documentElement.getAttribute('data-theme') || 'light'
      );

      if (iframeDoc.title && iframeDoc.title.includes('404')) {
        triggerError("Seite nicht gefunden", `Die angeforderte Seite "${url}" existiert nicht.`);
        return;
      }

      if (iframeDoc.title) {
        document.title = "Wilmie.de – " + iframeDoc.title;
      }

      const updateHeight = () => {
        if (iframeDoc && iframeDoc.body) {
          const height = Math.max(
            iframeDoc.body.scrollHeight,
            iframeDoc.documentElement.scrollHeight
          );
          iframe.style.height = height + 'px';
        }
      };

      updateHeight();

      if (window.ResizeObserver && iframeDoc.body) {
        currentResizeObserver = new ResizeObserver(updateHeight);
        currentResizeObserver.observe(iframeDoc.body);
      }
    } catch (err) {
      console.warn("Automatische Höhenanpassung nicht möglich:", err);
      iframe.style.height = '80vh';
    }
  });

  iframe.addEventListener('error', () => {
    triggerError("Ladefehler", "Die Seite konnte nicht geladen werden.");
  });

  mainContent.appendChild(iframe);

  // Seite laden, ohne einen doppelten Eintrag in der Browser-Historie zu erzeugen
  iframe.contentWindow.location.replace(resolvedUrl);
};

// Fängt Klicks auf normale <a href="..."> Links im Menü automatisch ab
if (navOverlay) {
  navOverlay.addEventListener('click', (event) => {
    // 1. Prüfen, ob eine Gruppenüberschrift zum Auf-/Zuklappen geklickt wurde
    const toggleBtn = event.target.closest('.submenu-toggle, .submenu-toggle-icon');
    if (toggleBtn) {
      event.preventDefault();
      const parentLi = toggleBtn.closest('.has-children');
      if (parentLi) {
        const isOpen = parentLi.classList.toggle('open');
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      }
      return;
    }

    // 2. Normale Links abfangen
    const link = event.target.closest('a');
    if (!link) return;

    const href = link.getAttribute('href');
    if (!href || href === '#') return;

    // Alle absoluten http(s)-Links in einem neuen, unabhängigen Tab öffnen
    if (/^https?:\/\//i.test(href)) {
      event.preventDefault();
      closeMenu();
      window.open(href, '_blank', 'noopener,noreferrer');
      return;
    }

    // Relative Links im iFrame laden
    event.preventDefault();
    const cleanHref = href.trim().replace(/^\/+/, '');
    const mappedUrl = url_by_bookmark(cleanHref) || cleanHref;
    loadPage(mappedUrl, true);
  });
}

/**
 * Markiert den aktiven Link im Menü und klappt dessen Elterngruppen auf
 */
function syncMenuState(url) {
  if (!navOverlay || !url) return;

  const cleanTarget = url.trim().replace(/^\/+/, '');
  const targetBookmark = bookmark_by_url(cleanTarget);

  // 1. Alle bisherigen aktiven Markierungen entfernen
  navOverlay.querySelectorAll('a.active').forEach(a => a.classList.remove('active'));

  // 2. Passenden Link im Menü finden (Vergleich über URL oder Bookmark-Slug)
  const links = navOverlay.querySelectorAll('a[href]');
  let activeLink = null;

  for (const link of links) {
    const rawHref = link.getAttribute('href');
    if (!rawHref || rawHref === '#' || /^https?:\/\//i.test(rawHref)) continue;

    const cleanHref = rawHref.trim().replace(/^\/+/, '');
    if (cleanHref === cleanTarget || (targetBookmark && cleanHref === targetBookmark)) {
      activeLink = link;
      break;
    }
  }

  // 3. Link markieren & alle übergeordneten Gruppen aufklappen
  if (activeLink) {
    activeLink.classList.add('active');

    let parentLi = activeLink.closest('.has-children');
    while (parentLi) {
      parentLi.classList.add('open');
      const toggleBtn = parentLi.querySelector(':scope > .menu-item-wrapper .submenu-toggle, :scope > .menu-item-wrapper .submenu-toggle-icon');
      if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', 'true');
      }
      // Falls es verschachtelte Gruppen gibt (3. Ebene), weiter nach oben wandern
      parentLi = parentLi.parentElement ? parentLi.parentElement.closest('.has-children') : null;
    }
  }
}
const themeToggleBtn = document.getElementById('themeToggleBtn');

/**
 * Wendet das Theme auf Hauptseite und aktives iFrame an
 */
function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('wilmie-theme', theme);

  if (themeToggleBtn) {
    themeToggleBtn.textContent = theme === 'dark' ? '☀️' : '🌙';
  }

  // Theme auch auf bereits geladenes iFrame übertragen (Same-Origin)
  const iframe = document.querySelector('.portal-iframe');
  if (iframe) {
    try {
      const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
      if (iframeDoc && iframeDoc.documentElement) {
        iframeDoc.documentElement.setAttribute('data-theme', theme);
      }
    } catch (e) {}
  }
}

// Initiales Theme beim Start setzen (gespeicherter Wert oder System-Präferenz)
const savedTheme = localStorage.getItem('wilmie-theme')
  || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
applyTheme(savedTheme);

// Klick auf den Umschalt-Button
if (themeToggleBtn) {
  themeToggleBtn.addEventListener('click', () => {
    const current = document.documentElement.getAttribute('data-theme');
    applyTheme(current === 'dark' ? 'light' : 'dark');
  });
}

</script>

</body>
</html>

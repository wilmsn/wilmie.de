<?php
$instance = "test";
require_once('/etc/webserver/' . $instance . '_config.php');

$charset = 'utf8mb4';

$dsn = "mysql:host=$db_www_server;dbname=$db_www_db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_www_user, $db_www_pass, $options);
} catch (PDOException $e) {
    die("Datenbankverbindung fehlgeschlagen: " . $e->getMessage());
}

// 1. MENÜDATEN AUSLESEN & BAUMSTRUKTUR AUFBAUEN
$stmt = $pdo->query("SELECT * FROM " . $menu_tab . " ORDER BY parent_id ASC, position ASC");
$all_items = $stmt->fetchAll();

$items_by_id = [];
$menu_tree = [];

foreach ($all_items as $item) {
    $item['children'] = [];
    $items_by_id[$item['id']] = $item;
}

foreach ($items_by_id as $id => &$item) {
    if ($item['parent_id'] === null) {
        $menu_tree[$id] = &$item;
    } else {
        if (isset($items_by_id[$item['parent_id']])) {
            $items_by_id[$item['parent_id']]['children'][$id] = &$item;
        }
    }
}
unset($item);

// 2. BOOKMARKS ALS SAUBERES JSON FÜR JAVASCRIPT ERZEUGEN
$stmt = $pdo->query("SELECT bookmark, url FROM " . $menu_tab . " WHERE url IS NOT NULL AND url != '' AND url != '#'");
$all_bookmarks = $stmt->fetchAll();
$json = json_encode($all_bookmarks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

// 3. REKURSIVE FUNKTION FÜR DIE HTML-AUSGABE
function renderMenu(array $elements): string {
    $html = '<ul>';
    foreach ($elements as $element) {
        $has_children = !empty($element['children']);
        $url = trim((string)($element['url'] ?? ''));
        $is_heading = ($url === '' || $url === '#');
        $title = htmlspecialchars($element['title'], ENT_QUOTES, 'UTF-8');

        $html .= '<li class="' . ($has_children ? 'has-children' : '') . '">';
        
        if ($has_children) {
            $html .= '<div class="menu-item-wrapper">';
            if ($is_heading) {
                // Gruppenüberschrift als Button zum Auf-/Zuklappen
                $html .= '<button type="button" class="submenu-toggle" aria-expanded="false">';
                $html .= '<span>' . $title . '</span>';
                $html .= '<span class="arrow">▸</span>';
                $html .= '</button>';
            } else {
                // Falls ein Oberpunkt selbst verlinkt ist UND Unterpunkte hat
                $html .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . $title . '</a>';
                $html .= '<button type="button" class="submenu-toggle-icon" aria-label="Untermenü umschalten" aria-expanded="false">▸</button>';
            }
            $html .= '</div>';
            $html .= renderMenu($element['children']);
        } else {
            if ($is_heading) {
                $html .= '<span class="menu-heading">' . $title . '</span>';
            } else {
                $html .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . $title . '</a>';
            }
        }
        
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

// 4. HILFSFUNKTIONEN
function window_location_search_fallback(): string {
    return !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : 'index.php';
}

$current_page_id = window_location_search_fallback();

function get_bookmark(): string {
    global $json;
    return $json ?: '[]';
}
?>

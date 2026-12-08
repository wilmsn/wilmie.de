<?php
require_once __DIR__ . '/config.php';
$pdo = getDB();

// Nodes für das Auswahl-Dropdown laden
$nodeOptions = [];
$stmt = $pdo->query("SELECT node_id, node_name FROM `node` ORDER BY node_id ASC");
while ($n = $stmt->fetch()) {
    $nodeOptions[$n['node_id']] = '#' . $n['node_id'] . ($n['node_name'] ? ' – ' . $n['node_name'] : '');
}

$tableConfig = [
    'title'       => 'Sensoren verwalten',
    'table'       => 'sensor',
    'primary_key' => 'sensor_id',
    'order_by'    => 'sensor_id ASC',

    // Lädt alle Sensor-Felder + Letzter Wert (formatiert nach s.dezimal) & Zeitpunkt aus sensor_im
    'list_query'  => "
        SELECT s.*,
               IF(im.last_value IS NOT NULL,
                  FORMAT(im.last_value, IF(s.dezimal REGEXP '^[0-9]+$', CAST(s.dezimal AS UNSIGNED), 1), 'de_DE'),
                  NULL
               ) AS last_val,
               IF(im.last_utime IS NOT NULL, FROM_UNIXTIME(im.last_utime, '%Y.%m.%d %H:%i:%S'), NULL) AS last_date
        FROM `sensor` s
        LEFT JOIN `sensor_im` im ON im.sensor_id = s.sensor_id
        ORDER BY s.sensor_id ASC
    ",

    'fields' => [
        'sensor_id' => [
            'label' => 'Sensor ID',
            'type'  => 'int',
            'hint'  => 'Eindeutiger Key'
        ],
        'sensor_name' => [
            'label'     => 'Name',
            'type'      => 'text',
            'maxlength' => 50
        ],
        'node_id' => [
            'label'   => 'Node',
            'type'    => 'select',
            'options' => $nodeOptions,
            'hint'    => 'Zuständiger Node'
        ],
        'channel' => [
            'label' => 'Channel',
            'type'  => 'int',
            'hint'  => 'Channel im Node'
        ],
        'last_val' => [
            'label'     => 'Letzter Wert',
            'type'      => 'text',
            'readonly'  => true,
            'hide_form' => true
        ],
        'last_date' => [
            'label'     => 'Zeitpunkt',
            'type'      => 'text',
            'readonly'  => true,
            'hide_form' => true
        ],
        'fhem_dev' => [
            'label'      => 'FHEM Device',
            'type'       => 'text',
            'maxlength'  => 50,
            'default'    => 'not_set',
            'hide_table' => true
        ],
        'store_days' => [
            'label'      => 'Speicher (T)',
            'type'       => 'sint',
            'hint'       => '-1 = unendlich',
            'default'    => -1,
            'hide_table' => true
        ],
        'html_show' => [
            'label'      => 'HTML Show',
            'type'       => 'flag',
            'default'    => 'y',
            'hint'       => 'Auf HTML Seiten anzeigen',
            'hide_table' => true
        ],
        'html_order' => [
            'label'      => 'Reihenfolge',
            'type'       => 'int',
            'hint'       => 'Höher = weiter unten',
            'hide_table' => true
        ],
        'dezimal' => [
            'label'      => 'Dezimal',
            'type'       => 'text',
            'maxlength'  => 1,
            'default'    => '0',
            'hint'       => 'Nachkommastellen',
            'hide_table' => true
        ],
        'add_info' => [
            'label'      => 'Zusatzinfo',
            'type'       => 'textarea',
            'maxlength'  => 500,
            'hide_table' => true
        ]
    ]
];

require_once __DIR__ . '/crud_engine.php';


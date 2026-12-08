<?php
$tableConfig = [
    'title'       => 'Nodes verwalten',
    'table'       => 'node',
    'primary_key' => 'node_id',
    'order_by'    => 'node_id ASC',

    'list_query'  => "
        SELECT n.*,
               CAST(im.last_value AS DECIMAL(10, 2)) AS bat_volt_val,
               im.last_utime AS bat_volt_utime,
               IF(im.last_utime IS NOT NULL, FROM_UNIXTIME(im.last_utime, '%Y.%m.%d %H:%i:%S'), NULL) AS bat_volt_date
        FROM `node` n
        LEFT JOIN `sensor` s ON s.node_id = n.node_id AND s.channel = 79
        LEFT JOIN `sensor_im` im ON im.sensor_id = s.sensor_id
        ORDER BY n.node_id ASC
    ",

    'row_class' => function ($row) {
        $isHidden   = strtolower((string)($row['html_show'] ?? '')) === 'n';
        $unmastered = strtolower((string)($row['mastered'] ?? '')) === 'n';
        $utime      = (int)($row['bat_volt_utime'] ?? 0);
        $missingOrOld = ($utime === 0 || $utime < (time() - 7 * 86400));

        return ($isHidden || $unmastered || $missingOrOld) ? 'row-alert' : '';
    },

    'fields' => [
        'node_id' => [
            'label' => 'Node ID',
            'type'  => 'int'
        ],
        'node_name' => [
            'label'     => 'Name',
            'type'      => 'text',
            'maxlength' => 100
        ],
        'bat_volt_val' => [
            'label'     => 'Nodespannung',
            'type'      => 'text',
            'suffix'    => ' V',
            'readonly'  => true,
            'hide_form' => true
        ],
        'bat_volt_date' => [
            'label'     => 'Stand Spannung',
            'type'      => 'text',
            'readonly'  => true,
            'hide_form' => true
        ],
        'html_order' => [
            'label'      => 'Reihenfolge',
            'type'       => 'int',
            'hide_table' => true
        ],
        'bat_lv' => [
            'label'      => 'Volt LV',
            'type'       => 'float',
            'hide_table' => true
        ],
        'bat_channel' => [
            'label'      => 'Bat Channel',
            'type'       => 'int',
            'hide_table' => true
        ],
        'html_show' => [
            'label'      => 'Anzeigen (html_show)',
            'type'       => 'flag',
            'default'    => 'y',
            'hide_table' => true
        ],
        'mastered' => [
            'label'      => 'Mastered',
            'type'       => 'flag',
            'default'    => 'y',
            'hide_table' => true
        ],
        'add_info' => [
            'label' => 'Zusatzinfo',
            'type'  => 'textarea'
        ]
    ]
];

require_once __DIR__ . '/crud_engine.php';


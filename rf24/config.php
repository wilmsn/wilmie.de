<?php
$instance = 'test';
require_once ('/etc/webserver/'.$instance.'_config.php');
// Datenbank-Zugangsdaten
define('DB_HOST', $db_rf24_server);
define('DB_NAME', $db_rf24_db);
define('DB_USER', $db_rf24_user);
define('DB_PASS', $db_rf24_pass);
// Telnet Verbindungen FHEM
define('TELNET_HOST',$rf24_server);
define('TELNET_PORT',$rf24_tn_port);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    }
    return $pdo;
}

CREATE TABLE IF NOT EXISTS `menu_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT DEFAULT NULL,
  `title` VARCHAR(100) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `position` INT DEFAULT 0,
  FOREIGN KEY (`parent_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

 INSERT INTO `menu` (parent_id,title,url,bookmark,position) 
VALUES
  (NULL,'Home','home.php','home',0),
  (NULL,'Administration','#','#',9),
  (NULL,'Rf24','#','#',7),
  (NULL,'Haussteuerung','haussteuerung.php','haussteuerung',3),
  (2,'Menü editieren','admin.php','menuedit',3),
  (3,'Daten editieren','/rf24/sensordata.php','rf24data',3),
  (3,'Node Einstellung','/rf24/node_config.php','rf24config',5),
  (3,'Node Verwaltung','/rf24/nodes.php','rf24nodes',7),
  (3,'Sensor Verwaltung','/rf24/sensors.php','rf24sensor',9),
  (2,'FHEM','http://192.168.178.211:8083/fhem','#',1);


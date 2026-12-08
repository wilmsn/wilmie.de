<?php
$instance="entw";
require_once ('/etc/webserver/'.$instance.'_config.php');

if (isset($_GET["device"])) {  $device=$_GET["device"]; }
if (isset($_GET["reading"])) {  
    $reading=$_GET["reading"];
} else {
    $reading="state";
}

switch ($reading) {
case "age":
    $fhemcmd = "{ time() - time_str2num(ReadingsTimestamp(\"".$device."\", \"state\",0));; }\r\nquit\r\n";
    break;
case "timestamp":
    $fhemcmd = "{ ReadingsTimestamp(\"".$device."\", \"state\",0);; }\r\nquit\r\n";
    break;
default:
    $fhemcmd = "{ ReadingsVal(\"".$device."\",\"".$reading."\",\"0\");; }\r\nquit\r\n";
}

//Socket öffnen
$fhemsock = fsockopen($fhem_server, $fhem_port, $errno, $errstr, 30);
#$fhemcmd = "{ ReadingsVal(\"".$geraet."\",\"".$eigenschaft."\",0);; }\r\nquit\r\n";
//print $fhemcmd."<br>";
fwrite($fhemsock, $fhemcmd);
#while(!feof($fhemsock)) {
if(!feof($fhemsock)) {
    $ergebnis=fgets($fhemsock, 128);
	if ( strlen($ergebnis) > 0 ) {
		$zustand=explode(" ",$ergebnis);
        echo trim($zustand[0]);
	}
}
?>
<?php
$instance="entw";
require_once ('/etc/webserver/'.$instance.'_config.php');

if (isset($_GET["device"])) {  $device=$_GET["device"]; }
if (isset($_GET["reading"])) {  $reading=$_GET["reading"]; } else { $reading=""; }
if (isset($_GET["value1"])) {  $value1=$_GET["value1"]; } else { $value1=""; }
if (isset($_GET["value2"])) {  $value2=$_GET["value2"]; } else { $value2=""; }
//Socket öffnen
$fhemsock = fsockopen($fhem_server, $fhem_port, $errno, $errstr, 30);
$fhemcmd = "set ".$device." ".$reading." ".$value1." ".$value2." \r\nquit\r\n";
//print $fhemcmd."<br>";
fwrite($fhemsock, $fhemcmd);
while(!feof($fhemsock)) {
	$ergebnis=fgets($fhemsock, 128);
}
#print $device." gesetzt auf ".$reading." = ".$value." ".$value1." ";
echo $fhemcmd;

?>
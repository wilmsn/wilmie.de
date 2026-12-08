<center>
<h1>Willkommen auf der Internetseite von </h1>
<h1>Norbert Wilms.</h1>
<h2>Auf dieser Seite finden Sie nur private Inhalte.</h2>
<br>
<br>
<table border=0><tr><td><div id="sysinfo">
<a href='#' onclick='sysinfo();'><img src="/img/info.png" width="40" height="40" alt="Info"></a></div>
</td><td>
Diese Webseite läuft auf einem Raspberry PI<br>
und wurde für den Firefox Browser optimiert.
</td></tr></table>
</center>
<script>
function sysinfo(){
   alert("HTTP_USER_AGENT:\n<?php echo $_SERVER['HTTP_USER_AGENT']; ?>\n"+
         "SCREEN-WIDTH: "+screen.width+"\n"+
		 "SCREEN-HIGHT: "+screen.height+"\n"+
		 "SCREEN-AVAIL-HIGHT: "+screen.availHeight+"\n"+
		 "SCREEN-AVAIL-WIDTH: "+screen.availWidth+"\n"+
             "WINDOW-INNER-WIDTH: "+window.innerWidth+"\n"+
             "WINDOW-INNER-HEIGHT: "+window.innerHeight);
}	
</script>



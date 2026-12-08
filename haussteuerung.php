<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<!-- <link rel='stylesheet' type='text/css' href='/haussteuerung.css' /> -->
<script src="/haussteuerung.js"></script>

<style>
:root {
  --bg: #f4f6f9;
  --card-bg: #ffffff;
  --text: #1e293b;
  --but-bg-passiv: #ffffff;
  --but-bg-active: #a80329;
  --but-bg-warn: #ffff00;
  --but-bg-error: #ff0000;
  --but-bg-handover: #b14e65;
  --but-text-passiv: #0c0c0c;
  --but-text-active: #e3e3e3;
  --but-text-warn: #0c0c0c;
  --but-text-error: #e3e3e3;
  --but-text-handover: #e3e3e3;
  --but-border: #a80329;
  --haus-bg: #ffffff;
  --room-bg: #ffffff;
  --room-label-bg: #ffffff;
  --room-label-text: #1e293b;
  --room-border: #a80329;
}

@media (prefers-color-scheme: dark) {
:root {
  --bg: #0f172a;
  --card-bg: #1e293b;
  --text: #f8fafc;
  --but-bg-passiv: #1e293b;
  --but-bg-active: #a80329;
  --but-bg-warn: #ffff00;
  --but-bg-error: #ff0000;
  --but-bg-handover: #b14e65;
  --but-text-passiv: #e3e3e3;
  --but-text-active: #e3e3e3;
  --but-text-warn: #0c0c0c;
  --but-text-error: #e3e3e3;
  --but-text-handover: #e3e3e3;
  --but-border: #a80329;
  --haus-bg: #000000;
  --room-bg: #000000;
  --room-label-bg: #111111;
  --room-label-text: #e3e3e3;
  --room-border: #a80329;
}
}

body {
    background-color: var(--bg);
    color: var(--text);
    line-height: 1.6;
    margin: 0;
}

/* Versteckte Elemente */
.hidden {
  display: none;
}

.flex {
  display: inline-flex;
}

/* Formatvorgaben für das ganze Haus */
.haus {
  display: flex;
  flex-direction: column;
  margin: 0 auto;
  font-family: Arial, sans-serif;
  background-color: var(--haus-bg);
  font-size: 30px;
  font-weight: bold;
  align-content: center;
  text-align: center;
}

/* Formatvorgaben für die einzelnen Räume */
.room {
  display: flex;
  flex-direction: column;
  width: 100%;
  background-color: var(--room-bg);
  border: 1px solid var(--room-border);
  margin: 2px;
  width: 99%;
}

/* Formatvorgaben für die Raumbeschriftung*/
.room-label {
  text-align: center;
  background-color: var(--room-label-bg);
  border-radius: 5px;
  font-size: 25px;
  color: var(--room-label-text);
}

/* Formatvorgaben für die Detailboxen der einzelnen Räume */
.room-detail {
  margin-bottom: 10px;
  padding: 15px;
  background-color: var(--dev-bg-row);
  border: 1px solid var(--border);
  border-radius: 5px;
  font-size: 15px;
  color: var(--room-label-text);
  flex-wrap: wrap;       /* Erlaubt den Umbruch in die nächste Zeile */
  gap: 15px;             /* Abstand zwischen allen Elementen */
  align-items: center;   /* Zentriert die Elemente der 2. Zeile vertikal */
}

/* Eine Reihe von Knoepfen innerhalb eines Raumes */
.button-row {
  display: flex;
/*  gap: 10px;*/
  width: 100%;
  padding-top: 10px;
  padding-bottom: 10px;
  background-color: var(--dev-bg-row);
}

/*  BUTTONS (Allgemein) */
.btn {
  flex: 1;
  padding: 2px;
  font-size: 14px;
  font-weight: bold;
  text-align: center;
  border: 1px solid var(--but-border);
  border-radius: 5px;
  cursor: pointer;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin: 5px;
}
/* Passiver Zustand / Button wurde NICHT geklickt */
.passive {
    background-color: var(--but-bg-passiv);
    color: var(--but-text-passiv);
}

.passive:hover {
    background-color: var(--but-bg-handover);
    color: var(--but-text-handover);
}

.active {
    background-color: var(--but-bg-active);
    color: var(--but-text-active);
}

.active:hover {
    background-color: var(--but-bg-handover);
    color: var(--but-text-handover);
}

.warn {
    background-color: var(--but-bg-warn);
    color: var(--but-text-warn);
}

.error {
    background-color: var(--but-bg-error);
    color: var(--but-text-error);
}

.pfeil {
    font-size: 36px; 
    line-height: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 50px;
}

.pfeil-no-use {
    font-size: 36px; 
    line-height: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    color: var(--but-bg-passiv);
    cursor: default;
    height: 50px;
}

.lamp {
  background-color: gray;
  border-radius: 50%;
  width: 50px;
  height: 50px;
  border: 2px solid var(--border);
}

.switch-container {
  display: inline-flex;
  position: relative;
  background-color: var(--sw-bg-color);
  padding: 4px;
  border-radius: 30px;
  user-select: none;
}

.switch-container input[type="radio"] {
  display: none;
}

.switch-container label {
  padding: 10px 20px;
  font-size: 14px;
  font-weight: bold;
  color: var(--sw-text-color);
  cursor: pointer;
  position: relative;
  z-index: 2;
  transition: color 0.3s ease;
  text-align: center;
  min-width: 30px;
}

.switch-container .switch-slider {
  position: absolute;
  top: 4px;
  left: 4px;
  bottom: 4px;
  width: calc(33.33% - 2.66px);
  background-color: var(--slider-switch-color);
  border-radius: 26px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.3);
  transition: transform 0.3s cubic-bezier(0.645, 0.045, 0.355, 1), background-color 0.3s;
  z-index: 1;
}

#hs-state-off:checked ~ .switch-slider { transform: translateX(0%);  background-color: #555555; }
#hs-state-auto:checked ~ .switch-slider { transform: translateX(100%); background-color: #ff9800; }
#hs-state-on:checked ~ .switch-slider { transform: translateX(200%); background-color: #4CAF50; }

#hs-state-off:checked ~ label[for="hs-state-off"],
#hs-state-auto:checked ~ label[for="hs-state-auto"],
#hs-state-on:checked ~ label[for="hs-state-on"] {
  color: white;
}

.flex-row-center{
  display: flex;
  flex-direction: row;
  justify-content: center;    
  gap: 10px;
  width: 100%;
  background-color: var(--dev-bg-row);
  flex-wrap: wrap;
  margin-bottom: 10px;
}

/* Slider & Umschalter in einer Reihe halten */
.mobile-inline-group {
  display: flex;
  align-items: center;
  gap: 20px;
  width: 100%;
}

/* Spezieller Button für die Übernahme der Werte */
.submit-btn {
  flex: 1;
  padding: 2px;
  font-size: 14px;
  font-weight: bold;
  text-align: center;
  border: 1px solid var(--but-border);
  border-radius: 5px;
  cursor: pointer;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  height: 40px;
}

/* ========================================================
       Heizungsregler HT Slider mit Schalter und Button
   ======================================================== */
/* --- Wrapper für den kompletten Block --- */
.ht-header {
  flex: 0 0 100%;        /* Erzwingt eine Breite von exakt 100% */
  margin: 0 0 10px 0;
}

/* --- GRAFISCHER UMSCHALTER (TOGGLE SWITCH) --- */
.toggle-container {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  user-select: none;
  margin-left: 30px;
}

/* Verstecke die originale Checkbox */
.toggle-input {
  display: none;
}

/* Der Hintergrund des Schalters */
.slider-toggle {
  position: relative;
  width: 50px;
  height: 26px;
  background-color: #ccc;
  border-radius: 34px;
  transition: background-color 0.3s;
  border: 1px solid var(--border);
}

/* Der bewegliche Kreis im Schalter */
.slider-toggle::before {
  content: "";
  position: absolute;
  height: 18px;
  width: 18px;
  left: 4px;
  bottom: 4px;
  background-color: white;
  border-radius: 50%;
  transition: transform 0.3s;
}

/* Zustand: Wenn gecheckt (Aktiviert / Manuell) */
.toggle-input:checked + .slider-toggle {
  background-color: #a80329;
}

/* Kreis nach rechts bewegen, wenn gecheckt */
.toggle-input:checked + .slider-toggle::before {
  transform: translateX(24px);
}

/* Text-Labels für den Status */
.status-label {
  font-weight: bold;
  font-size: 14px;
}

.ht-wrapper {
  background: white;
  padding: 15px 20px;
  border-radius: 8px;
}

.ht-item {
  display: flex;
  width: 100%;
  margin-bottom: 10px;
  align-items: center;
}

.ht-label {
  font-weight: bold;
}

.ht-switch {
  position: relative;
  display: inline-block;
  width: 50px;
  height: 26px;
}

.ht-switch input { 
  opacity: 0;
  width: 0;
  height: 0;
}

.ht-slider-toggle {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ccc;
  transition: .3s;
  border-radius: 34px;
  border: 1px solid var(--border);
}

.switch-container .switch-slider {
  position: absolute;
  top: 4px;
  left: 4px;
  bottom: 4px;
  width: calc(33.33% - 2.66px);
  background-color: var(--sw-slider-color);
  border-radius: 26px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.3);
  transition: transform 0.3s cubic-bezier(0.645, 0.045, 0.355, 1), background-color 0.3s;
  z-index: 1;
}

.ht-slider-toggle::before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 4px;
  bottom: 4px;
  background-color: var(--slider-button-color);
  transition: .3s;
  border-radius: 50%;
}

input:checked + .ht-slider-toggle {
  background-color: var(--slider-switch-color);
}

input:checked + .ht-slider-toggle::before {
  transform: translateX(24px);
}

/* --- BASIS-STYLING FÜR DEN SLIDER --- */
#temp-slider {
    -webkit-appearance: none;  
    appearance: none;
    width: 280px;              
    height: 8px;               
    border-radius: 4px;
    /* Der Trick: Ein linearer Farbverlauf, dessen Trennlinie wir per CSS-Variable (--progress) steuern */
    background: linear-gradient(to right, #a80329 0%, #a80329 var(--progress, 40%), #e0e0e0 var(--progress, 40%), #e0e0e0 100%);
    cursor: pointer;
}

/* --- KNOPF-STYLING (THUMB) --- */

/* Für Chrome, Edge, Safari */
#temp-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 24px;               
    height: 24px;              
    border-radius: 50%;        
    background-color: #a80329; /* Knopf in Weinrot */
    cursor: pointer;
    margin-top: -8px; /* Zentrierung */
    border: none;
    transition: transform 0.1s ease;
}

/* Für Firefox */
#temp-slider::-moz-range-thumb {
    width: 24px;
    height: 24px;
    border: none;
    border-radius: 50%;
    background-color: #a80329; /* Knopf in Weinrot */
    cursor: pointer;
    transition: transform 0.1s ease;
}

/* Hover-Effekt für den Knopf */
#temp-slider::-webkit-slider-thumb:hover { transform: scale(1.1); }
#temp-slider::-moz-range-thumb:hover { transform: scale(1.1); }


/* --- 2. KNOPF-STYLING (THUMB) --- */

/* Für Chrome, Edge, Safari */
#temp-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 24px;               /* Größerer Knopf: Breite */
    height: 24px;              /* Größerer Knopf: Höhe */
    border-radius: 50%;        /* Kreisrund */
    background-color: #a80329; /* DEINE FARBE: Weinrot */
    cursor: pointer;
    /* Zentriert den 24px hohen Knopf perfekt auf dem 8px hohen Balken:
       Formel: (Balken-Höhe / 2) - (Knopf-Höhe / 2) -> (8/2) - (24/2) = 4 - 12 = -8px */
    margin-top: -8px; 
    border: none;
    transition: transform 0.1s ease;
}

/* Für Firefox */
#temp-slider::-moz-range-thumb {
    width: 24px;
    height: 24px;
    border: none;
    border-radius: 50%;
    background-color: #a80329; /* DEINE FARBE: Weinrot */
    cursor: pointer;
    transition: transform 0.1s ease;
}


/* --- 3. OPTIONAL: HOVER-EFFEKT (Wenn man mit der Maus drüberfährt) --- */
#temp-slider::-webkit-slider-thumb:hover {
    transform: scale(1.1);     /* Knopf wird beim Drüberfahren minimal größer */
}
#temp-slider::-moz-range-thumb:hover {
    transform: scale(1.1);
}

/* ========================================================
   RESPONSIVE DESIGN (Für Bildschirme kleiner als 600px)
   ======================================================== */
@media (max-width: 599px) {
  .button-row {
    flex-wrap: wrap; /* Erlaubt den Umbruch in die nächste Zeile */
  }
            
  .btn {
    flex: 0 0 calc(33% - 9px); 
    box-sizing: border-box;
  }

  .ht-wrapper {
    width: calc(100% - 50px); 
  }
}

/* ========================================================
   RESPONSIVE DESIGN (Für Bildschirme groesser als 600px)
   ======================================================== */
@media (min-width: 600px) {
  .ht-slider {
    width: 400px;
  }

  .ht-wrapper {
    display: flex;
    align-items: center;
    gap: 25px;
  }

  .ht-item {
    flex: 1; /* Nimmt rechts den Hauptplatz ein */
  }
}

</style>
</head>
<body>

<div id="haus" class="haus"><?php echo date("H:i:s"); ?>
</div>


<script>  

//alert("test");
  haus("Haussteuerung");

  add_room("Draussen");
  add_device_DIA(JSON.stringify( {
                "name": "Temperatur", 
                "fhem_dev": "Aussen_Temp", 
                "db_sensor1": "Aussentemperatur",
                "kommastellen":1
              }));
  add_device_DIA(JSON.stringify( {
                "name": "Luftdruck", 
                "fhem_dev": "Aussen_Pres", 
                "db_sensor1": "Aussenluftdruck", 
                "kommastellen": 0 
              }));
  add_device_DIA(JSON.stringify( {
                "name": "Luftfeuchte", 
                "fhem_dev": "Aussen2_Humi", 
                "db_sensor1": "Aussenluftfeuchte", 
                "kommastellen": 1 
              }));
  add_device_SW(JSON.stringify( {
                "name": "Terasse", 
                "fhem_dev_status": "Terasse_Steckdose",
                "fhem_dev_switch": "HS_Terasse_Steckdose"
              }));
  add_device_SW(JSON.stringify( {
                "name": "Balkon", 
                "fhem_dev_status": "Balkon_Steckdose", 
                "fhem_dev_switch": "HS_Balkon_Steckdose" 
              }));
  add_device_DIA(JSON.stringify( {
                "name": "Terassentemp", 
                "fhem_dev": "Terasse_Temp",
                "db_sensor1":  "Terassentemperatur",
                "kommastellen":  1
              }));
  add_device_DIA(JSON.stringify( {
                "name": "Schuppentemp",
                "fhem_dev": "Schuppen_Temp",
                "db_sensor1": "Schuppentemperatur",
                "kommastellen": 1
              }));

  add_room("Strom");
  add_device_VD(JSON.stringify( {
                "name": "Stromverbrauch",
                "fhem_dev": "Stromverbrauch",
                "fhem_dev_tag": "Stromverbrauch_Tag",
                "fhem_dev_mon": "Stromverbrauch_Monat",
                "fhem_dev_jahr": "Stromverbrauch_Jahr",
                "db_sensor1": "Stromverbrauch", 
                "db_sensor2": "Stromverbrauch_Tag",
                "kommastellen": 1,
                "refreshtime": 1 
              }));
  add_device_VD(JSON.stringify( {
                "name": "Stromz. in",
                "fhem_dev": "Stromzaehler_in",
                "fhem_dev_tag": "Stromimport_Tag",
                "fhem_dev_mon": "Stromimport_Monat",
                "fhem_dev_jahr": "Stromimport_Jahr",
                "db_sensor1": "Stromimport", 
                "db_sensor2": "Stromimport_Tag",
                "kommastellen": 1,
                "refreshtime": 1 
              }));
  add_device_VD(JSON.stringify( {
                "name": "Stromz. out",
                "fhem_dev": "Stromzaehler_out",
                "fhem_dev_tag": "Stromexport_Tag",
                "fhem_dev_mon": "Stromexport_Monat",
                "fhem_dev_jahr": "Stromexport_Jahr",
                "db_sensor1": "Stromexport", 
                "db_sensor2": "Stromexport_Tag",
                "kommastellen": 1,
                "refreshtime": 5 
              }));
  add_device_AKKU(JSON.stringify( {
                "name": "Akku", 
                "fhem_dev": "PV_Akku_Ladestand", 
                "db_sensor1": "PV_Akku_Ladestand",
                "kommastellen": 0,
                "refreshtime": 5 
              }));
  add_device_VD(JSON.stringify( {
                "name": "PV Anlage",
                "fhem_dev": "PV_Erzeugung",
                "fhem_dev_tag": "PV_Erzeugung_Tag",
                "fhem_dev_mon": "PV_Erzeugung_Monat",
                "fhem_dev_jahr": "PV_Erzeugung_Jahr",
                "db_sensor1": "PV_Erzeugung", 
                "db_sensor2": "PV_Erzeugung_Tag",
                "kommastellen": 1,
                "refreshtime": 5 
              }));
  add_device_VD(JSON.stringify( {
                "name": "Balkon KW",
                "fhem_dev": "BKW_Erzeugung",
                "fhem_dev_tag": "BKW_Erzeugung_Tag",
                "fhem_dev_mon": "BKW_Erzeugung_Monat",
                "fhem_dev_jahr": "BKW_Erzeugung_Jahr",
                "db_sensor1": "BKW_Erzeugung", 
                "db_sensor2": "BKW_Erzeugung_Tag",
                "kommastellen": 1,
                "refreshtime": 5 
              }));

  add_room("Wärmepumpe");

  add_device_VD(JSON.stringify( {
                "name": "Stromverbrauch",
                "fhem_dev": "WP_el_Tag",
                "fhem_dev_tag": "WP_el_Tag",
                "fhem_dev_mon": "WP_el_Monat",
                "fhem_dev_jahr": "WP_el_Jahr",
                "db_sensor1": "WP_el",
                "db_sensor2":  "WP_el_Tag",
                "refreshtime": 5 
              }));

  add_device_VD(JSON.stringify( {
                "name": "Wärmeerzeugung",
                "fhem_dev": "WP_th_Tag",
                "fhem_dev_tag": "WP_th_Tag",
                "fhem_dev_mon": "WP_th_Monat",
                "fhem_dev_jahr": "WP_th_Jahr",
                "db_sensor1": "WP_th",
                "db_sensor2":  "WP_th_Tag",
                "refreshtime": 5 
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Vorlauftemp.",
                "fhem_dev": "WP_Hzg_Vorlauftemperatur",
                "db_sensor1": "WP_Hzg_Vorlauftemperatur",
                "kommastellen": 1, 
                "refreshtime": 5 
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Warmwassertemp.",
                "fhem_dev": "WP_ww_ist",
                "db_sensor1": "WP_ww_ist",
                "kommastellen": 1, 
                "refreshtime": 5 
              }));

  add_room("Wohnzimmer");

  add_device_HT(JSON.stringify( {
                "name": "Hzg_gr",
                "fhem_dev": "HT_Wohnzimmer1",
                "db_sensor1": "HT_Wohnzimmer_gross_Temp",
                "db_sensor2": "Wohnzimmertemperatur",
                "db_sensor3": "Aussentemperatur"
              }));

  add_device_HT(JSON.stringify( {
                "name": "Hzg_kl",
                "fhem_dev": "HT_Wohnzimmer2",
                "db_sensor1": "HT_Wohnzimmer_klein_Temp",
                "db_sensor2": "Wohnzimmertemperatur",
                "db_sensor3": "Aussentemperatur"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Temperatur",
                "fhem_dev": "Wohnzimmer_Temp",
                "db_sensor1": "Wohnzimmertemperatur",
                "kommastellen": 1
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Luftfeuchte",
                "fhem_dev": "Wohnzimmer_Humi",
                "db_sensor1": "Wohnzimmerfeuchte",
                "kommastellen": 1 
              }));

  add_device_SW(JSON.stringify( {
                "name": "Display",
                "fhem_dev_status": "wohnzimmernode",
                "fhem_dev_switch": "HS_WohnzimmerNode" 
              }));

  add_device_SW(JSON.stringify( {
                "name": "Licht",
                "fhem_dev_status": "wohnzimmerlicht",
                "fhem_dev_switch": "HS_WohnzimmerLicht"
              }));

  add_room("Kueche");

  add_device_HT(JSON.stringify( {
                "name": "Hzg_gr",
                "fhem_dev": "HT_Kueche1",
                "db_sensor1": "HT_Kueche_gross_Temp",
                "db_sensor2": "Kuechentemperatur",
                "db_sensor3": "Aussentemperatur",
                "kommastellen": 1 
              }));
              
  add_device_HT(JSON.stringify( {
                "name": "Hzg_Handtuch",
                "fhem_dev": "HT_Kueche2",
                "db_sensor1": "HT_Kueche_klein_Temp",
                "db_sensor2": "Kuechentemperatur",
                "db_sensor3": "Aussentemperatur",
                "kommastellen": 1 
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Kueche_Temp",
                "db_sensor1":  "Kuechentemperatur",
                "kommastellen": 1 
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Luftfeuchte",
                "fhem_dev": "Kueche_Humi",
                "db_sensor1": "Kuechenfeuchte",
                "kommastellen": 1 
              }));

  add_room("Bastelzimmer");

  add_device_HT(JSON.stringify( {
                "name": "Heizung",
                "fhem_dev": "HT_Bastelzimmer",
                "db_sensor1": "HT_Bastelzimmer_Temp",
                "db_sensor2": "Bastelzimmertemperatur",
                "db_sensor3": "Aussentemperatur",
                "kommastellen": 1
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Bastelzimmer_Temp",
                "db_sensor1": "Bastelzimmertemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Humi",
                "fhem_dev": "Bastelzimmer_Humi",
                "db_sensor1": "Bastelzimmerfeuchte",
                "kommastellen": "0"
              }));

  add_room("Flur");

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Flur_Temp",
                "db_sensor1": "Flurtemperatur",
                "kommastellen": "1"
              }));
                  
  add_device_DIA(JSON.stringify( {
                "name": "Humi",
                "fhem_dev": "Flur_Humi",
                "db_sensor1": "Flurfeuchte",
                "kommastellen": "0"
              }));
                  
  add_device_SW(JSON.stringify( {
                "name": "Treppenhaus",
                "fhem_dev_status": "TreppenhausLicht",
                "fhem_dev_switch": "HS_TreppenhausLicht"
              }));

  add_device_SW(JSON.stringify( {
                "name": "Flurlicht",
                "fhem_dev_status": "FlurLicht",
                "fhem_dev_switch": "HS_FlurLicht" 
              }));

  add_room("Schlafzimmer");

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Schlafzimmer_Temp",
                "db_sensor1": "Schlafzimmertemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Humi",
                "fhem_dev": "Schlafzimmer_Humi",
                "db_sensor1": "Schlafzimmerfeuchte",
                "kommastellen": "0"
              }));

  add_room("Ankleidezimmer");

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Ankleidezimmer_Temp",
                "db_sensor1": "Ankleidezimmertemperatur",
                "kommastellen": "1"
              }));
                 
  add_device_DIA(JSON.stringify( {
                "name": "Humi",
                "fhem_dev": "Ankleidezimmer_Humi",
                "db_sensor1": "Ankleidezimmerfeuchte",
                "kommastellen": "0"
              }));
                 
  add_room("Badezimmer");

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Badezimmer_Temp",
                "db_sensor1": "Badezimmertemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Humi",
                "fhem_dev": "Badezimmer_Humi",
                "db_sensor1": "Badezimmerfeuchte",
                "kommastellen": "0"
              }));


  add_room("Gaestezimmer");

  add_device_DIA(JSON.stringify( {
                "name": "Temp",
                "fhem_dev": "Gaestezimmer_Temp",
                "db_sensor1": "Gaestezimmertemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Humi",
                "fhem_dev": "Gaestezimmer_humi_aht",
                "db_sensor1": "Gaestezimmerfeuchte",
                "kommastellen": "0"
              }));
                 
  add_room("MW_Wohnzimmer");

  add_device_HT(JSON.stringify( {
                "name": "Heizung",
                "fhem_dev": "HT_MW_Wohnzimmer",
                "db_sensor1": "HT_MW_Wohnzimmer_Temp",
                "db_sensor2": "MW_Wohnzimmertemperatur",
                "db_sensor3": "Aussentemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Temperatur",
                "fhem_dev": "MW_Wohnzimmer_Temp",
                "db_sensor1": "MW_Wohnzimmertemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Luftfeuchte",
                "fhem_dev": "MW_Wohnzimmer_Humi",
                "db_sensor1": "MW_Wohnzimmerfeuchte",
                "kommastellen": "1"
              }));
                 
  add_room("MW_Küche");

  add_device_HT(JSON.stringify( {
                "name": "Heizung",
                "fhem_dev": "HT_MW_Kueche",
                "db_sensor1": "HT_MW_Kueche_Temp",
                "db_sensor2": "MW_Kuechentemperatur",
                "db_sensor3": "Aussentemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Temperatur",
                "fhem_dev": "MW_Kueche_Temp",
                "db_sensor1": "MW_Kuechentemperatur",
                "kommastellen": "1"
              }));
                 
  add_device_DIA(JSON.stringify( {
                "name": "Luftfeuchte",
                "fhem_dev": "MW_Kueche_Humi",
                "db_sensor1": "MW_Kuechenfeuchte",
                "kommastellen": "0"
              }));
                 

  add_room("MW_Schlafzimmer");

  add_device_HT(JSON.stringify( {
                "name": "Heizung",
                "fhem_dev": "HT_MW_Schlafzimmer",
                "db_sensor1": "HT_MW_Schlafzimmer_Temp",
                "db_sensor2": "MW_Schlafzimmertemperatur",
                "db_sensor3": "Aussentemperatur", 
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Temperatur",
                "fhem_dev": "MW_Schlafzimmer_Temp",
                "db_sensor1": "MW_Schlafzimmertemperatur",
                "kommastellen": "1"
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Luftfeuchte",
                "fhem_dev": "MW_Schlafzimmer_Humi",
                "db_sensor1": "MW_Schlafzimmerfeuchte",
                "kommastellen": "0"
              }));


  add_room("Batterien");

  add_device_DIA(JSON.stringify( {
                "name": "Aussen1",
                "fhem_dev": "N200_Ubatt",
                "db_sensor1": "N200_Ubatt",
                "ymin": 2,
                "ymax": 3.5,
                "kommastellen": 2,
                "lower_warn": 2.8,
                "lower_error": 2.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Aussen2",
                "fhem_dev": "N201_Ubatt",
                "db_sensor1": "N201_Ubatt",
                "ymin": 2,
                "ymax": 3.5,
                "kommastellen": 2,
                "lower_warn": 2.8,
                "lower_error": 2.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Wohnzimmer",
                "fhem_dev": "N122_Ubatt",
                "db_sensor1": "N122_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Küche",
                "fhem_dev": "N121_Ubatt",
                "db_sensor1": "N121_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Badezimmer",
                "fhem_dev": "N106_Ubatt",
                "db_sensor1": "N106_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Ankleidez.",
                "fhem_dev": "N124_Ubatt",
                "db_sensor1": "N124_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Schlafz.",
                "fhem_dev": "N102_Ubatt",
                "db_sensor1": "N102_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Schlafz.",
                "fhem_dev": "N102_Ubatt",
                "db_sensor1": "N102_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "Flur",
                "fhem_dev": "N107_Ubatt",
                "db_sensor1": "N107_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_room("Batterien2");

  add_device_DIA(JSON.stringify( {
                "name": "Gästez.",
                "fhem_dev": "N104_Ubatt",
                "db_sensor1": "N104_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "MW-Wohnz.",
                "fhem_dev": "N108_Ubatt",
                "db_sensor1": "N108_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "MW-Küche",
                "fhem_dev": "N112_Ubatt",
                "db_sensor1": "N112_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_device_DIA(JSON.stringify( {
                "name": "MW Schlafz.",
                "fhem_dev": "N113_Ubatt",
                "db_sensor1": "N113_Ubatt",
                "ymin": 3,
                "ymax": 4.3,
                "kommastellen": 2,
                "lower_warn": 3.8,
                "lower_error": 3.5
              }));

  add_room("Schalter");

  add_device_SW(JSON.stringify( {
                "name": "Steckdose1 WZ.",
                "fhem_dev_status": "Steckdose1",
                "fhem_dev_switch": "HS_Steckdose1" 
              }));

  add_device_SW(JSON.stringify( {
                "name": "Steckdose5 BZ.",
                "fhem_dev_status": "Steckdose5",
                "fhem_dev_switch": "HS_Steckdose5" 
              }));

</script>

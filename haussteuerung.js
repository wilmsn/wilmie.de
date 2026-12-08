// Config Items //
const maxDev = 9;
const getfhem = "getfhem.php";
const setfhem = "setfhem.php";
const diagramm = "diagramm.php";
const loadimg = "/img/loading.gif";
//const w = window.innerWidth;

// END Config Items //

let room_no = 0;
let dev_no = 0;
let oldInnerWidth = window.innerWidth;

function haus(titel) {
  // Parameter:
  // titel = Die Ueberschrift in der ersten Zeile (zentriert)
  const haus = document.getElementById('haus');
  if(haus) {
    haus.textContent = titel;
    haus.classList.add("haus");
  } else {
    alert("Error: Kann das Ankerelement mit der id 'haus' nicht finden");
  }
}

/*******************************************************************************
 * Funktion zum Anlegen eines Raumes
 * Parameter:
 * room_name = Name des Raumes
 * 
 * Im Raum werden folgende Felder angelegt:
 * r<X>     => Der Raum
 * r<X>l    => Eine Kopfzeile (Label) zur Beschriftung
 * r<X>x    => Ein verstecktes Feld, hier wird eingetragen ob (>1) und welches device ein Diagramm geoeffnet hat
 * r<X>a    => Ein Feld als Wrapper fuer Diagramm bzw. Schalter oder Regler
 * r<X>d    => Ein Wrapper fuer die Devices
 * r<X>d<Y> => 10 Platzhalter fuer Devices
 *******************************************************************************/
function add_room(room_name ) {
    room_no++;
    dev_no = 0;
    document.getElementById("haus").insertAdjacentHTML('beforeend', 
            "<div class='room' id='r" + room_no + "'>" + room_name + "</div>");

    document.getElementById("r" + room_no).innerHTML =
            "<div id='r" + room_no + "l' class='room-label'>" + room_name + "</div>"+
            "<div id='r" + room_no + "br' class='button-row'></div>"+
            "<div id='r" + room_no + "detail' class='room-detail hidden'></div>";

    document.getElementById("r" + room_no + "br").innerHTML =
            "<div id='r" + room_no + "d1' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d1l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d1v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d2' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d2l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d2v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d3' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d3l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d3v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d4' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d4l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d4v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d5' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d5l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d5v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d6' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d6l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d6v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d7' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d7l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d7v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d8' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d8l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d8v' class='btn-value'></div>"+
            "</div>"+
            "<div id='r" + room_no + "d9' class='btn hidden passive'>"+
            "<div id='r" + room_no + "d9l' class='btn-label'></div>"+
            "<div id='r" + room_no + "d9v' class='btn-value'></div>"+
            "</div>";
  closeAll();
}
/*----------------------------------------------------------------------------------------
            Alles exklusiv für die HT
-----------------------------------------------------------------------------------------*/
/*****************************************************************************************
 * Fügt eine Device für eine Heizungssteuerung hinzu.
 * 
 * Parameter:
 * dev_name:         Beschriftung des Devices in der Oberfläche
 * fhem_dev:         FHEM-Device-Name
 * nameInDB1:        Name des Sensors in der DB für den Solltemeraturverlauf des Thermostaten
 * nameInDB2:        Name des Sensors in der DB für die Raumtemperatur
 * nachkommastellen: Anzahl der Nachkommastellen für die Anzeige
 *****************************************************************************************/
function add_device_HT(dev_JSON) {
  dev_no++;
  if (dev_no > maxDev) {
    alert("Maximale Anzahl der Geräte je Raum überschritten!!");
  } else {
    const myDev = JSON.parse(dev_JSON);
    myDev.room = room_no;
    myDev.dev = dev_no;

    document.getElementById("r" + myDev.room  + "d" + myDev.dev).classList.remove("hidden");
    document.getElementById("r" + myDev.room  + "d" + myDev.dev + "l").textContent = myDev.name;
    myDev.but_val = document.getElementById("r" + myDev.room  + "d" + myDev.dev + "v");
    setHTBtnVal(myDev);
    const myBtn = document.getElementById("r" + myDev.room  + "d" + myDev.dev);
    if (myBtn) {
      myBtn.addEventListener('click', (e) => {
        closeAll(myDev);
        myDev.diaTyp = "line";
        myDev.range = "1d";
        myDev.offset = 0;
        myDev.addUrl = "&sensor1color=000000&sensor2color=ff0000&sensor3color=0000ff";
        const detailBox =  document.getElementById("r" + myDev.room  + "detail");
        // Aktuelle Button beim Klick aktivieren und Detailbereich sichtbar machen
        e.currentTarget.classList.add('active');
        e.currentTarget.classList.remove('passive');
        detailBox.classList.remove('hidden');
        detailBox.classList.add("flex");
        // Hier den Inhalt aufbauen !!!!!!
        detailBox.insertAdjacentHTML('beforeend', 
          "<div id='ht-header' class='ht-header'></div>"+
          "<div class='ht-item'>"+
            "<label for='temp-slider'>Temperatur:</label>"+
            "<input id='temp-slider' type='range' min='5' max='23' value='20'>"+
            "<span id='temp-slider-wert'>21°C</span>"+
          "</div>"+
          "<div class='ht-item'>"+
            "<label class='toggle-container'>"+
            "<span class='status-label'>Man.</span>"+
            "<input type='checkbox' class='toggle-input' id='r" + myDev.room + "-toggle-sw'>"+
            "<div class='slider-toggle'></div>"+
           "<span class='status-label'>Auto</span>"+
           "</label>"+
         "</div>"+
         "<div class='ht-item'>"+
           "<button id='r" + myDev.room + "-submitBtn' class='submit-btn'>Werte übernehmen</button>"+
         "</div>");
        addDia(myDev, detailBox);
        const myImg = document.getElementById("r" + myDev.room + "dia_img");    
        detailBox.insertAdjacentHTML('beforeend', "<div id='r" + myDev.room + "nav' class='button-row '></div>");
        const navBox =  document.getElementById("r" + myDev.room  + "nav");  
        addDiaButRF(myDev, navBox, myImg);
        const htheader = document.getElementById("ht-header");    
        const htslider = document.getElementById("temp-slider");    
        const htsliderWert = document.getElementById("temp-slider-wert");    
        const htswitch = document.getElementById("r" + myDev.room + "-toggle-sw");    
        const htswitchlabel = document.getElementById("r" + myDev.room + "-toggle-sw");
        const htsubmitBtn = document.getElementById("r" + myDev.room + "-submitBtn");
        getFhemReading(myDev.fhem_dev, 'mode')
        .then(value => {
          if (value !== null) {
            if ( value == "manual") {
              htswitch.checked = false;
              htswitchlabel.textContent = "Man.";
            } else {
              htswitch.checked = true;
              htswitchlabel.textContent = "Auto";
            }
            getFhemReading(myDev.fhem_dev, 'desiredTemperature')
            .then(value => {
              if (value !== null) {
                htslider.value = value;
                htsliderWert.textContent = value + "′C";
                updateSliderProgress(htslider);
              }
            });
          }
        });
        getFhemReading(myDev.fhem_dev, 'temperature')
        .then(value => {
          if (value !== null) {
            const txt1 = "Temperatur: " + value;
            getFhemReading(myDev.fhem_dev, 'valveposition')
            .then(value => {
              if (value !== null) {
                const txt2 = "Ventilposition: " + value;
                htheader.textContent = txt1 + " " + txt2;
              }
            });
          }
        });
        htslider.addEventListener('input', (e) => {
          updateSliderProgress(htslider);
          htsliderWert.textContent = htslider.value + "′C";
        });
        htswitch.addEventListener('input', (e) => {
          if (e.target.checked) {
            htswitchlabel.innerText = "Auto";
          } else {
            htswitchlabel.innerText = "Man.";
          }
        });
        htsubmitBtn.addEventListener("click", (e) => {
          if (htswitch.checked) {
            //alert("set "+fhem_dev+" auto " + htslider.value);
            setFhemReading(myDev.fhem_dev,"desiredTemperature", "auto", htslider.value);
          } else {
            //alert("set "+fhem_dev+" " + htslider.value);
            setFhemReading(myDev.fhem_dev,"desiredTemperature",  htslider.value, " " );
          }
          setTimeout(setHTBtnVal, 3000, myDev);
        });
        scroll2center(detailBox);
      });
    }
  }
}

function setHTBtnVal(myDev) {
  let dev_val = "";
  getFhemReading(myDev.fhem_dev, 'mode')
  .then(value => {
    if (value !== null) {
      if ( value == "manual") {
        dev_val = "(Man.) ";
      } else {
        dev_val = "(Auto) ";
      }
      getFhemReading(myDev.fhem_dev, 'desiredTemperature')
      .then(value => {
        if (value !== null) {
          myDev.but_val.textContent = dev_val + value;
        }
      });
    }
  });
}

function updateSliderProgress(slider) {
// Berechnet den aktuellen Prozentwert des Sliders
  const min = slider.min || 10;
  const max = slider.max || 23;
  const value = slider.value;
  const percentage = ((value - min) / (max - min)) * 100;      
  // Übergibt den Prozentwert als CSS-Variable an das Element
  slider.style.setProperty('--progress', `${percentage}%`);
}
/*----------------------------------------------------------------------------------------
            ENDE Alles exklusiv für die HT
-----------------------------------------------------------------------------------------*/
// ################################################################################
/*----------------------------------------------------------------------------------------
            Alles exklusiv für den PV-Akku
-----------------------------------------------------------------------------------------*/
/*****************************************************************************************
 * Fügt ein Device für einen PV-Akku hinzu
 * 
 * Parameter:
 *   dev_name         : Die Beschriftung des Devices
 *   fhem_dev         : Der FHEM-Device-Name
 *   nameInDB         : Der Sensorname des Devices in der Datenbank
 *   refreshtime      : Die Aktualisierungszeit für den Deviceknopf in Minuten
 ******************************************************************************************/
function add_device_AKKU(dev_JSON) {
  dev_no++;

  if (dev_no > maxDev) {
    alert("Maximale Anzahl der Geräte je Raum überschritten!!");
  } else {

    const myDev = JSON.parse(dev_JSON);
    myDev.room = room_no;
    myDev.dev = dev_no;

    setDevBut(myDev);
    if ( istGueltig(myDev.refreshtime) ) {
      if ( this.refreshtime > 0 ) {
        setInterval(setDevBut, refreshtime * 60000, myDev);
      }
    }
    const myBtn = document.getElementById("r" + myDev.room  + "d" + myDev.dev);
    if ( myBtn ) {
      myBtn.addEventListener('click', (e) => {
        closeAll(myDev);
        myDev.diaTyp = "rbar";
        myDev.range = "1d";
        myDev.offset = 0;
        myDev.addUrl = "&ymin=0&ymax=100"; 
        const detailBox =  document.getElementById("r" + myDev.room  + "detail");
        // Aktuelle Button beim Klick aktivieren und Detailbereich sichtbar machen
        e.currentTarget.classList.add('active');
        e.currentTarget.classList.remove('passive');
        detailBox.classList.remove('hidden');
        // Hier den Inhalt aufbauen !!!!!!
        addDia(myDev, detailBox);
        detailBox.insertAdjacentHTML('beforeend', 
          "<div id='r" + myDev.room + "nav' class='button-row '></div>");
        const navBox =  document.getElementById("r" + myDev.room  + "nav");  
        addDiaButTP(myDev, navBox);
        addDiaButRF(myDev, navBox);
      });
    }
  }
}

/*----------------------------------------------------------------------------------------
            ENDE Alles exklusiv für den Akku
-----------------------------------------------------------------------------------------*/
// ################################################################################
/*----------------------------------------------------------------------------------------
            Alles exklusiv für den Schalter SW
-----------------------------------------------------------------------------------------*/
/*****************************************************************************************
 * Fügt einen Device für einen Schalter hinzu
 * 
 * Parameter:
 *   dev_name         : Die Beschriftung des Devices
 *   fhem_dev_status  : Der FHEM-Device-Name für den Status des geschalteten Objektes
 *   fhem_dev_switch  : Der FHEM-Device-Name für den Hauptschalter (Aus/Auto/Ein)
 *****************************************************************************************/
  function add_device_SW(dev_JSON) {
  dev_no++;

  if (dev_no > maxDev) {
    alert("Maximale Anzahl der Geräte je Raum überschritten!!");
  } else {

    const room = room_no;
    const dev = dev_no;
    const myDev = JSON.parse(dev_JSON);
    myDev.room = room_no;
    myDev.dev = dev_no;

    document.getElementById("r" + myDev.room  + "d" + myDev.dev).classList.remove("hidden");
    document.getElementById("r" + myDev.room  + "d" + myDev.dev + "l").textContent = myDev.name;
    myDev.but_val = document.getElementById("r" + myDev.room  + "d" + myDev.dev + "v");
    setSWBtnVal(myDev);
    const myBtn = document.getElementById("r" + myDev.room  + "d" + myDev.dev);
    if ( myBtn ) {
      myBtn.addEventListener('click', (e) => {
        closeAll(myDev);
        const detailBox =  document.getElementById("r" + myDev.room  + "detail");
        // Aktuelle Button beim Klick aktivieren und Detailbereich sichtbar machen
        e.currentTarget.classList.add('active');
        e.currentTarget.classList.remove('passive');
        detailBox.classList.remove('hidden');
        detailBox.innerHTML = 
          "<div class='flex-wrapper'>"+
            "<div class='lamp-container'>"+
              "<div id='r" + myDev.room + "lamp' class='lamp'></div>"+ 
            "</div>"+
            "<div class='switch-container'>"+
              "<input type='radio' id='hs-state-off' name='tri-state' value='aus' checked>"+
              "<label for='hs-state-off'>AUS</label>"+
              "<input type='radio' id='hs-state-auto' name='tri-state' value='auto'>"+
              "<label for='hs-state-auto'>AUTO</label>"+
              "<input type='radio' id='hs-state-on' name='tri-state' value='ein'>"+
              "<label for='hs-state-on'>EIN</label>"+
              "<div class='switch-slider'></div>"+
            "</div>"+
          "</div>";
        setLamp(myDev);
        getFhemReading(myDev.fhem_dev_switch, 'state')
        .then(value => {
          //alert("Switchstate: "+value);
          if (value !== null) {
            const radioButton = document.querySelector(`input[name="tri-state"][value="${value}"]`);
            if (radioButton) radioButton.checked = true;
          }
        });
        document.getElementById("hs-state-on").addEventListener('click', (e) => {
          //alert("SW on");
          setFhemReading(myDev.fhem_dev_switch," ","ein", " ");
          setTimeout(setSWBtnVal, 1000, myDev);
          setTimeout(setLamp, 1000, myDev);
        });
        document.getElementById("hs-state-off").addEventListener('click', (e) => {
          //alert("SW off");
          setFhemReading(myDev.fhem_dev_switch," ","aus", " ");
          setTimeout(setSWBtnVal, 1000, myDev);
          setTimeout(setLamp, 1000, myDev);
        });
        document.getElementById("hs-state-auto").addEventListener('click', (e) => {
          //alert("SW auto");
          setFhemReading(myDev.fhem_dev_switch," ","auto", " ");
          setTimeout(setSWBtnVal, 1000, myDev);
          setTimeout(setLamp, 1000, myDev);
        });
        scroll2center(detailBox);
      });
    }
  }
}

function setSWBtnVal(myDev) {
  getFhemReading(myDev.fhem_dev_switch, 'state')
  .then(value => {
    if (value !== null) {
      const dev_val = "(" + value + ") ";
      getFhemReading(myDev.fhem_dev_status, 'state')
      .then(value => {
        if (value !== null) {
          if (value == 0 || value == "off" || value == "aus") {
            myDev.but_val.textContent = dev_val + "aus";
          } else {
            myDev.but_val.textContent = dev_val + "ein";
          }
        }
      });
    }
  });
}

function setLamp(myDev) {
  getFhemReading(myDev.fhem_dev_status, 'state')
  .then(value => {
    if (value !== null) {
          //alert("Lamp: "+value);
      if (value == 1 || value == "on") {
        document.getElementById("r" + myDev.room + "lamp").style.backgroundColor = "yellow";
      } else {
        document.getElementById("r" + myDev.room + "lamp").style.backgroundColor = "#333333";
      }
    }
  });
}

/*----------------------------------------------------------------------------------------
            ENDE Alles exklusiv für den Schalter SW
-----------------------------------------------------------------------------------------*/
// ################################################################################
/*----------------------------------------------------------------------------------------
            Alles exklusiv für das Versorgungsdiagramm VD
-----------------------------------------------------------------------------------------*/
/*******************************************************************************
 * Funktion zum Anlegen eines Devices zur Anzeige eines Versorungsdiagrammes
 * im Detailbereich eines Raumes.
 * Ein Versorgungsdiagramm hat in der Kopfzeile 3 Schalter mit Tages-/Monats- und Jahreswert.
 * 
 * Parameter:
 * name             : Name des Devices
 * fhem_dev         : FHEM-Device fuer Kennzahl im Auswahlknopf (aktueller Wert)
 * fhem_dev_tag     : FHEM-Device fuer Kennzahl als Tageswert
 * fhem_dev_mon     : FHEM-Device fuer Kennzahl als Monatswert
 * fhem_dev_jahr    : FHEM-Device fuer Kennzahl als Jahreswert
 * nameInDB1        : Sensorname in der Datenbank für den intraday-Wert (Viertelstundenswert)
 * nameInDB2        : Sensorname in der Datenbank für Tageswerte
 * nachkommastellen : Anzahl der Nachkommastellen
 * refreshtime      : Die Aktualisierungszeit für den Deviceknopf in Minuten
 *
 * Im Device werden folgende Felder angelegt:
 * r<Y>d<X>     => Das Device
 * r<Y>d<X>l    => Eine Kofzeile (Label) zur Beschriftung
 * r<Y>d<X>v    => Der Wert fuer dieses Device
 *******************************************************************************/
function add_device_VD(dev_JSON) {
  dev_no++;

  if (dev_no > maxDev) {
    alert("Maximale Anzahl der Geräte je Raum überschritten!!");
  } else {

    const room = room_no;
    const dev = dev_no;

    const myDev = JSON.parse(dev_JSON);
    myDev.room = room_no;
    myDev.dev = dev_no;

    setDevBut(myDev);
    if ( istGueltig(myDev.refreshtime) ) {
      if ( myDev.refreshtime > 0 ) {
        setInterval(setDevBut, myDev.refreshtime * 60000, myDev);
      }
    }
    const myBtn = document.getElementById("r" + myDev.room  + "d" + myDev.dev);
    if ( myBtn ) {
      myBtn.addEventListener('click', (e) => {
        closeAll(myDev);
        myDev.diaTyp = "lbar";
        myDev.range = "1d";
        myDev.offset = 0;
        myDev.addUrl = "&ymin=0";
        const detailBox =  document.getElementById("r" + myDev.room  + "detail");
        // Aktuelle Button beim Klick aktivieren und Detailbereich sichtbar machen
        e.currentTarget.classList.add('active');
        e.currentTarget.classList.remove('passive');
        detailBox.classList.remove('hidden');
        // Hier den Inhalt aufbauen !!!!!!
        addDia(myDev, detailBox);
        detailBox.insertAdjacentHTML('beforeend', "<div id='r" + myDev.room + "nav' class='button-row '></div>");
        const navBox =  document.getElementById("r" + myDev.room  + "nav");  
        addDiaButTP(myDev, navBox);
        addDiaButRF(myDev, navBox);
        const nav_d = document.getElementById("r" + myDev.room  + "nav_d");
        const nav_m = document.getElementById("r" + myDev.room  + "nav_m");
        const nav_y = document.getElementById("r" + myDev.room  + "nav_y");
        const nav_c = document.getElementById("r" + myDev.room  + "nav_c");
        nav_c.classList.add("hidden");
        getFhemReading(myDev.fhem_dev_tag, 'state')
        .then(value => {
          if (value !== null) {
            nav_d.innerHTML = "1 Tag<br>" + Math.round(value * 10) / 10;
          }
        });
        getFhemReading(myDev.fhem_dev_mon, 'state')
        .then(value => {
          if (value !== null) {
            nav_m.innerHTML = "1 Monat<br>" + Math.round(value * 10) / 10;
          }
        });
        getFhemReading(myDev.fhem_dev_jahr, 'state')
        .then(value => {
          if (value !== null) {
            nav_y.innerHTML = "1 Jahr<br>" + Math.round(value * 10) / 10;;
          }
        });
      });
    }
  }
}

/*******************************************************************************
 * Funktion zum Anlegen eines Devices zur Anzeige einer Kennzahl/Messwertes mit Diagramm
 * im Detailbereich eines Raumes
 * 
 * Parameter:
 * dev_name         : Name des Devices
 * name             : Name der Kennzahl
 * fhem_dev         : FHEM-Device fuer Kennzahl
 * nameInDB         : Sensorname in der Datenbank
 * refreshtime      : Die Aktualisierungszeit für den Deviceknopf in Minuten
 *
 * Im Device werden folgende Felder angelegt:
 * r<Y>d<X>     => Das Device
 * r<Y>d<X>l    => Eine Kofzeile (Label) zur Beschriftung
 * r<Y>d<X>v    => Der Wert fuer dieses Device
 *******************************************************************************/
function add_device_DIA(dev_JSON) {
  dev_no++;

  if (dev_no > maxDev) {
    alert("Maximale Anzahl der Geräte je Raum überschritten!!");
  } else {
    const room = room_no;
    const dev = dev_no;

    const myDev = JSON.parse(dev_JSON);
    myDev.room = room_no;
    myDev.dev = dev_no;

    setDevBut(myDev);
    if ( istGueltig(myDev.refreshtime) ) {
      if ( myDev.refreshtime > 0 ) {
        setInterval(setDevBut, myDev.refreshtime * 60000, myDev);
      }
    }
    const myBtn = document.getElementById("r" + myDev.room  + "d" + myDev.dev);
    if (myBtn) {
      myBtn.addEventListener('click', (e) => {
        closeAll(myDev);    
        myDev.diaTyp = "line";
        myDev.range = "1d";
        myDev.offset = 0;
        const detailBox =  document.getElementById("r" + myDev.room  + "detail");
        // Aktuelle Button beim Klick aktivieren und Detailbereich sichtbar machen
        e.currentTarget.classList.add('active');
        e.currentTarget.classList.remove('passive');
        detailBox.classList.remove('hidden');
        // Hier den Inhalt aufbauen !!!!!!
        addDia(myDev, detailBox);
        detailBox.insertAdjacentHTML('beforeend', "<div id='r" + myDev.room + "nav' class='button-row '></div>");
        const navBox =  document.getElementById("r" + myDev.room  + "nav");  
        addDiaButTP(myDev, navBox);
        addDiaButRF(myDev, navBox);
        scroll2center(detailBox);
      });
    }
  }
}

function setDevBut(myDev) {

  const myBtn = document.getElementById("r" + myDev.room  + "d" + myDev.dev);
  if (myBtn) {
    myBtn.classList.remove("hidden");
    const myBtnVal = document.getElementById("r" + myDev.room  + "d" + myDev.dev + "l");
    if (myBtnVal) {
      myBtnVal.textContent = myDev.name;
    }
    getFhemReading(myDev.fhem_dev, 'state')
    .then(value => {
      if (value !== null) {
        myDev.value = value;
        show_dev_val(myDev);
        if ( istGueltig(myDev.lower_warn) ) {
          if (myDev.value < myDev.lower_warn) {
            myBtn.classList.add("warn");
            myBtn.classList.remove("passive");
          }
        }
        if ( istGueltig(myDev.lower_error) ) {
          if (myDev.value < myDev.lower_error) {
            myBtn.classList.add("error");
            myBtn.classList.remove("passive");
          }
        }
      }
    });
  }
}

function buildBaseUrl(myDev) {
  // der DiaTyp "line" hat in allen Zeitstufen nur Linien aus "db_sensor1" und wenn gesetzt eine zweite Linie aus "db_sensor2"
  myDev.baseUrl = diagramm;
  if (myDev.diaTyp == "line") {
    myDev.baseUrl += "?graph=line&sensor1=" + myDev.db_sensor1;
    if (istGueltig(myDev.db_sensor2)) {
      myDev.baseUrl += "&sensor2=" + myDev.db_sensor2;
    }
    if (istGueltig(myDev.db_sensor3)) {
      myDev.baseUrl += "&sensor3=" + myDev.db_sensor3;
    }
  }
  // der DiaTyp "lbar" hat in der Tagesansicht eine Linie aus "myDev.db_sensor1", 
  // in allen höheren Zeitstufen ein Balkendiagramm aus "myDev.db_sensor2" 
  if (myDev.diaTyp == "lbar") {
    if (myDev.range == "1d") {
      myDev.baseUrl += "?graph=line&sensor1=" + myDev.db_sensor1;
    } else {
      myDev.baseUrl += "?graph=bar&sum=y&sensor1=" + myDev.db_sensor2;
    }
  }
  // der DiaTyp "rbar" hat in der Tagesansicht eine Linie aus "myDev.db_sensor1",
  // in allen höheren Zeitstufen ein Regionalbalkendiagramm aus "myDev.db_sensor2"
  if (myDev.diaTyp == "rbar") {
    if (myDev.range == "1d") {
      myDev.baseUrl += "?graph=line&sensor1=" + myDev.db_sensor1;
    } else {
      myDev.baseUrl += "?graph=rbar&&sensor1=" + myDev.db_sensor1;
    }
  }
  // Sonstige Parameter für die URL
  // ymin und ymax
  if (istGueltig(myDev.ymin)) {
    myDev.baseUrl += "&ymin=" + myDev.ymin;
  }
  if (istGueltig(myDev.ymax)) {
    myDev.baseUrl += "&ymax=" + myDev.ymax;
  }
  if (istGueltig(myDev.addUrl)) {
    myDev.baseUrl += myDev.addUrl;
  }
}

/*******************************************************************************
 * Funktion zum Anlegen eines Diagrammes mit den entsprechenden Navigationstasten.
 * Wichtig: Das Ankerelement muss als <div> vorhanden sein.
 * 
 * Parameter:
 * diaBase     = Der Ankerpunkt für das komplette Konstrukt
 * room        = Die Nummer des aktuellen Raumes
 * nameInDB    = Sensorname in der Datenbank
 *
 * Im Device werden folgende Felder angelegt:
 * r<Y>dia      => Der Container fuer den Raum zur Darstellung des Diagrammes
 * r<Y>dia_img  => Das Diagramm-Element fuer den Raum
 * r<Y>nav_d    => Ein Div fuer den Naviknopf "Diagramm 1 Tag"
 * r<Y>nav_m    => Ein Div fuer den Naviknopf "Diagramm 1 Monat"
 * r<Y>nav_y    => Ein Div fuer den Naviknopf "Diagramm 1 Jahr"
 * r<Y>nav_c    => Ein Div fuer den Naviknopf "Diagramm 10 Jahre"
 * r<Y>nav_f    => Ein Div fuer den Naviknopf "Vorwaerts"
 * r<Y>nav_f_img => Die Grafik fuer den Naviknopf "Vorwaerts"
 * r<Y>nav_r    => Ein Div fuer den Naviknopf "Rueckwaerts"
 * r<Y>nav_r_img => Die Grafik fuer den Naviknopf "Rueckwaerts"
 * r<Y>buf1     => Ein versteckter Buffer fuer den Offset zur vor- rueck Navigation
 *******************************************************************************/
function addDiaButTP(myDev, btnBase) {
  btnBase.insertAdjacentHTML('beforeend', 
      "<div id='r" + myDev.room + "nav_d' class='btn'>Diagramm<br>1 Tag</div>"+
      "<div id='r" + myDev.room + "nav_m' class='btn'>Diagramm<br>1 Monat</div>"+
      "<div id='r" + myDev.room + "nav_y' class='btn'>Diagramm<br>1 Jahr</div>"+
      "<div id='r" + myDev.room + "nav_c' class='btn'>Diagramm<br>10 Jahre</div>");
  const nav_d = document.getElementById("r" + myDev.room  + "nav_d");
  const nav_m = document.getElementById("r" + myDev.room  + "nav_m");
  const nav_y = document.getElementById("r" + myDev.room  + "nav_y");
  const nav_c = document.getElementById("r" + myDev.room  + "nav_c");
  setDiaBtn(nav_d);
  myDev.range = '1d';
  myDev.offset = 0;
  nav_d.addEventListener('click', (e) => {
    setDiaBtn(nav_d);
    myDev.range = '1d';
    myDev.offset = 0;
    updateDiaImg(myDev);
    setDiaButRF(myDev);
  });
  nav_m.addEventListener('click', (e) => {
    setDiaBtn(nav_m);
    myDev.range = '1m';
    myDev.offset = 0;
    updateDiaImg(myDev);
    setDiaButRF(myDev);
  });
  nav_y.addEventListener('click', (e) => {
    setDiaBtn(nav_y);
    myDev.range = '1y';
    myDev.offset = 0;
    updateDiaImg(myDev);
    setDiaButRF(myDev);
  });
  nav_c.addEventListener('click', (e) => {
    setDiaBtn(nav_c);
    myDev.range = '10y';
    myDev.offset = 0;
    updateDiaImg(myDev);
    setDiaButRF(myDev);
  });
}

/*******************************************************************************
 * Funktion zum Anlegen eines Diagrammes mit den entsprechenden Navigationstasten.
 * Wichtig: Das Ankerelement muss als <div> vorhanden sein.
 * 
 * Parameter:
 * diaBase     = Der Ankerpunkt für das komplette Konstrukt
 * room        = Die Nummer des aktuellen Raumes
 * nameInDB    = Sensorname in der Datenbank
 *
 * Im Device werden folgende Felder angelegt:
 * r<Y>dia      => Der Container fuer den Raum zur Darstellung des Diagrammes
 * r<Y>dia_img  => Das Diagramm-Element fuer den Raum
 * r<Y>nav_d    => Ein Div fuer den Naviknopf "Diagramm 1 Tag"
 * r<Y>nav_m    => Ein Div fuer den Naviknopf "Diagramm 1 Monat"
 * r<Y>nav_y    => Ein Div fuer den Naviknopf "Diagramm 1 Jahr"
 * r<Y>nav_c    => Ein Div fuer den Naviknopf "Diagramm 10 Jahre"
 * r<Y>nav_f    => Ein Div fuer den Naviknopf "Vorwaerts"
 * r<Y>nav_f_img => Die Grafik fuer den Naviknopf "Vorwaerts"
 * r<Y>nav_r    => Ein Div fuer den Naviknopf "Rueckwaerts"
 * r<Y>nav_r_img => Die Grafik fuer den Naviknopf "Rueckwaerts"
 * r<Y>buf1     => Ein versteckter Buffer fuer den Offset zur vor- rueck Navigation
 *******************************************************************************/
function addDiaButRF(myDev, btnBase) {
  btnBase.insertAdjacentHTML('beforeend', 
      "<div id='r" + myDev.room + "nav_r' class='btn pfeil'>&#9664;</div>"+
      "<div id='r" + myDev.room + "nav_f' class='btn pfeil-no-use'>&#9654;</div>");
  const nav_r = document.getElementById("r" + myDev.room  + "nav_r");
  const nav_f = document.getElementById("r" + myDev.room  + "nav_f");
  nav_r.addEventListener('click', (e) => {
    myDev.offset++;
    updateDiaImg(myDev);
    setDiaButRF(myDev);
  });
  nav_f.addEventListener('click', (e) => {
    if (myDev.offset > 0) {
      myDev.offset--;
    }
    updateDiaImg(myDev);
    setDiaButRF(myDev);
  });
}

function setDiaButRF(myDev) {
  const nav_r = document.getElementById("r" + myDev.room  + "nav_r");
  const nav_f = document.getElementById("r" + myDev.room  + "nav_f");
  if (myDev.offset == 0) {
    nav_f.classList.remove("pfeil");
    nav_f.classList.add("pfeil-no-use");
  } else {
    if ( nav_f.classList.contains("pfeil-no-use") ) {
      nav_f.classList.remove("pfeil-no-use");
      nav_f.classList.add("pfeil");
    }
  }
}
/*******************************************************************************
 * Funktion zum Anlegen eines Diagrammes ohne Naviknöpfe. Nur das Diagramm wird angezeigt.
 * Wichtig: Das Ankerelement muss als <div> vorhanden sein.
 * 
 * Parameter:
 * diaBase     = Der Ankerpunkt für das komplette Konstrukt
 * room        = Die Nummer des aktuellen Raumes
 * nameInDB1   = Sensorname in der Datenbank
 * nameInDB2   = Sensorname in der Datenbank
 * graph2      = Der Typ des Diagramms (line, bar, rbar)
 * 
 * Im Device werden folgende Felder angelegt:
 * <diaBase>dia      => Der Container fuer den Raum zur Darstellung des Diagrammes
 * <diaBase>dia_img  => Das Diagramm-Element fuer den Raum
 *******************************************************************************/
function addDia(myDev, diaBase) {
  diaBase.insertAdjacentHTML('beforeend',  
    "<div id='r" + myDev.room + "dia' class='dia'>"+
      "<img id='r" + myDev.room + "dia_img' src=" + loadimg + ">"+
    "</div>");
  updateDiaImg(myDev);
}

/*******************************************************************************
 * Funktion zur Vorbereitung des Ladens eines neuen Bildes
 * Hier ist auch der Eventmanager für die Fenstergrößenänderung eingebaut, um das Bild bei Bedarf neu zu laden.
 * 
 * Parameter:
 * myDev:       Das JSOM Objekt zum Device     
 * imgElement = Das sichtbare <img>-Element, dessen src ersetzt werden soll
 *******************************************************************************/
function updateDiaImg(myDev) {
  let resizeTimer;
  myDev.baseUrl = diagramm;
  if (myDev.diaTyp == "line") {
    myDev.baseUrl += "?graph=line&sensor1=" + myDev.db_sensor1;
    if (istGueltig(myDev.db_sensor2)) {
      myDev.baseUrl += "&sensor2=" + myDev.db_sensor2;
    }
    if (istGueltig(myDev.db_sensor3)) {
      myDev.baseUrl += "&sensor3=" + myDev.db_sensor3;
    }
  }
  // der DiaTyp "lbar" hat in der Tagesansicht eine Linie aus "myDev.db_sensor1", 
  // in allen höheren Zeitstufen ein Balkendiagramm aus "myDev.db_sensor2" 
  if (myDev.diaTyp == "lbar") {
    if (myDev.range == "1d") {
      myDev.baseUrl += "?graph=line&sensor1=" + myDev.db_sensor1;
    } else {
      myDev.baseUrl += "?graph=bar&sum=y&sensor1=" + myDev.db_sensor2;
    }
  }
  // der DiaTyp "rbar" hat in der Tagesansicht eine Linie aus "myDev.db_sensor1",
  // in allen höheren Zeitstufen ein Regionalbalkendiagramm aus "myDev.db_sensor2"
  if (myDev.diaTyp == "rbar") {
    if (myDev.range == "1d") {
      myDev.baseUrl += "?graph=line&sensor1=" + myDev.db_sensor1;
    } else {
      myDev.baseUrl += "?graph=rbar&&sensor1=" + myDev.db_sensor1;
    }
  }
  // Sonstige Parameter für die URL
  // ymin und ymax
  if (istGueltig(myDev.ymin)) {
    myDev.baseUrl += "&ymin=" + myDev.ymin;
  }
  if (istGueltig(myDev.ymax)) {
    myDev.baseUrl += "&ymax=" + myDev.ymax;
  }
  if (istGueltig(myDev.addUrl)) {
    myDev.baseUrl += myDev.addUrl;
  }
  //alert(myDev.baseUrl);
  updateImageAsync(myDev);
  window.addEventListener('resize', () => {
    if (oldInnerWidth !== window.innerWidth) {
      oldInnerWidth = window.innerWidth;
      // Vorherigen Timer löschen, solange das Fenster noch bewegt wird
      clearTimeout(resizeTimer);
      // Aktion erst nach 250 Millisekunden Stillstand ausführen
      resizeTimer = setTimeout(() => {
        //alert("Resizetimer");
        updateImageAsync(myDev);
      }, 250);
    }
  });
}

/*******************************************************************************
 * Funktion zum asynchronen Laden eines neuen Bildes und erst nach erfolgreichem Laden
 * das src des sichtbaren Bildes zu ersetzen.
 * 
 * Parameter:
 * imgElement = Das sichtbare <img>-Element, dessen src ersetzt werden soll
 *******************************************************************************/
async function updateImageAsync(myDev) {
  // 1. Hilfsfunktion zum Laden des Bildes als Promise
  const loadImage = (url) => {
    return new Promise((resolve, reject) => {
      const img = new Image();
      img.src = url;
      img.onload = () => resolve(url);
      img.onerror = (err) => reject(err);
    });
  };
  try {
    // 2. Warten, bis das Bild im Hintergrund geladen ist
    const imgElement = document.getElementById("r" + myDev.room  + "dia_img");
    const sizeX = window.innerWidth - 50;
    let sizeY = 370;
    if ( sizeX < 600 ) { 
      sizeY = 300; 
    }
    const newUrl = myDev.baseUrl + "&sizex=" + sizeX + "&sizey=" + sizeY + 
                   "&range=" + myDev.range + "&offset=" + myDev.offset + "&ts=" + new Date().getTime();
                   //alert(newUrl);
    const loadedUrl = await loadImage(newUrl);
    
    // 3. Erst jetzt das src des sichtbaren Bildes ersetzen
    imgElement.src = loadedUrl;
  } catch (error) {
    console.error('Fehler beim Laden des Bildes:', error);
  }
}

/**********************************************************
 * Schließt alle geöffneten Devices
 * und setzt alle Knöpfe auf passive.
 **********************************************************/
function closeAll(myDev) {
  const rooms = document.querySelectorAll('.room-detail');
  const btns = document.querySelectorAll('.btn');
  // Schleife durch alle Elemente, um sie auszublenden
  rooms.forEach(room => {
    if (! room.classList.contains('hidden')) {
      room.classList.add('hidden');
      room.innerText = "";
    } 
    if (room.classList.contains('flex')) {
      room.classList.remove('flex');
    } 
  });
  btns.forEach(btn => {
    if (btn.classList.contains('active')) {
      btn.classList.remove('active');
      btn.classList.add('passive');
    }
  });
  if (myDev) {
    myDev.range = "1d";
    myDev.offset = 0;
  }
}

/*******************************************************
 * Setzt die Wertezeile des Deviceknopfes auf den Wert
 * in "result" 
 * Entsprechend der Variablen "kommastellen" wird das
 * Ergebnis auf die entsprechenden Nachkommastellen
 * gekürzt
 ******************************************************/
function show_dev_val(myDev) {

  myDev.dispValue = myDev.value;
  if ( myDev.kommastellen == 0 ) myDev.dispValue = Math.round(myDev.value);
  if ( myDev.kommastellen == 1 ) myDev.dispValue = Math.round(myDev.value * 10) / 10;
  if ( myDev.kommastellen == 2 ) myDev.dispValue = Math.round(myDev.value * 100) / 100;
  document.getElementById("r" + myDev.room + "d" + myDev.dev + "v").innerText = myDev.dispValue;
}

/************************************************************
 * Setzt alle Knöpfe unterhalb des Diagrammes auf passive.
 * Nur der übergebene Knopf (btn1) wird wieder auf aktive gesetzt.
 ************************************************************/
function setDiaBtn(btn1) {
    if(btn1) {
      const roomBG1 = btn1.closest('.button-row');
      const devsInRoom = roomBG1.querySelectorAll('.btn');
      devsInRoom.forEach(dev => dev.classList.remove('active'));
      btn1.classList.add('active');
    }
}

/******************************************************************
 * Liest die Werte eines FHEM-Devices aus und gibt sie zurück
 ******************************************************************/
async function getFhemReading(deviceName, readingName) {
  const url = `${getfhem}?device=${encodeURIComponent(deviceName)}&reading=${encodeURIComponent(readingName)}`;
  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error('Fehler beim Abruf');
    const data = await response.text(); // bzw. .json()
    return data;
  } catch (error) {
    console.error(error);
  }
}

/******************************************************************
 * Setzt die Werte eines FHEM-Devices. Optinal können 2 Werte 
 * übergeben werden die zu einem Statement kombiniert werden
 * Beispiel "set <device> <reading> <value1> <value2>"
 ******************************************************************/
async function setFhemReading(deviceName, readingName, value1, value2 ) {
//async function ladeDaten() {
  const url = `${setfhem}?device=${encodeURIComponent(deviceName)}&reading=${encodeURIComponent(readingName)}&value1=${encodeURIComponent(value1)}&value2=${encodeURIComponent(value2)}`;
  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error('Fehler beim Abruf');
    const data = await response.text(); // bzw. .json()
    return data;
  } catch (error) {
    console.error(error);
  }
}

/******************************************************************
 * Prüft ob ein Wert gültig ist
 ******************************************************************/
function istGueltig(wert) {
    // 1. Prüft auf undefined und null
    if (wert === undefined || wert === null) return false;
    // 2. Prüft auf leere Strings (entfernt auch Leerzeichen)
    if (typeof wert === 'string' && wert.trim() === '') return false;
    // 3. Prüft auf leere Arrays
    if (Array.isArray(wert) && wert.length === 0) return false;
    // 4. Prüft auf leere Objekte
    if (typeof wert === 'object' && Object.keys(wert).length === 0) return false;
    return true;
}

/******************************************************************
 * Setzt das übergenene Div in die Fenstermitte vertikal
 ******************************************************************/
function scroll2center(myDiv) {
    myDiv.scrollIntoView({
    behavior: "smooth", // "auto" für sofortigen Sprung ohne Animation
    block: "center",    // Vertikal exakt in die Fenstermitte
  });
}

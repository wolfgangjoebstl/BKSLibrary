<?php

 	/*
	 * This file is part of the IPSLibrary.
	 *
	 * The IPSLibrary is free software: you can redistribute it and/or modify
	 * it under the terms of the GNU General Public License as published
	 * by the Free Software Foundation, either version 3 of the License, or
	 * (at your option) any later version.
	 *
	 * The IPSLibrary is distributed in the hope that it will be useful,
	 * but WITHOUT ANY WARRANTY; without even the implied warranty of
	 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
	 * GNU General Public License for more details.
	 *
	 * You should have received a copy of the GNU General Public License
	 * along with the IPSLibrary. If not, see http://www.gnu.org/licenses/gpl.txt.
	 */ 
	 
	 /***********************************************
	  *
	  * verschiedene Routinen und Definitionen die von allen Modulen benötigt werden können
	  * viele davon bereits zusammengefasst in classes oder groups
      *
      * ein paar altmodische Definitionen
      * Power functions (group)
      * send_status
      * verschiedene brauchbare Funktionen
      *
      * praktische Funktionen für alle Programme und Funktionen
      * -------------------------------------------------------
      * 
      * nf      	            number_format abhängig von Unit oder default
      * configfileParser        Konfigurationsparsing, recht einfach und brauchbar
	  * send_status             Ausgabe des aktuellen Status aktuell oder historisch
      * CreateVariableByName
      *
      *
	  * erstellt auch einige für alle brauchbaren Klassen:
      * -------------------------------------------------
      *
      * Zusammenfassung in Klassen uebersichtlicher als die verschiedenen einzelnen Routinen
	  *
      * profileOps              versammelt Operationen rund um die Bearbeitung von Profile
      * webOps
      * archiveOps              rund um die Archiv Funktion von IP Symcon
      * archOps                 Archiving with less memory
      *
      * statistics
      *         meansCalc           extends statistics
      *         eventLogEvaluate    extends statistics
      *         gapsEval            extends statistics
      *         meansRollEvaluate   extends statistics
      *         maxminCalc          extends statistics
      *
      * App_Convert_XmlToArray
      *
      *
      * jsSnippets              Aufbau von javascript basierten html Seiten
      * ipsTables               Darstellung von html basierten Tabellen
      * ipsCharts               Chartdarstellung rund um die Highcharts Funktionen
      *                
      * ipsOps                  Zusammenfassung von Funktionen rund um die Erleichterung der Bedienung von IPS Symcon
      * sysOps
      * phpOps      
      * dosOps
      *
      * fileOps                 Zusammenfassung von Funktionen rund um das lesen und schreiben von Datenbanken im csv Forma
      * textOps                 Textverarbeitung
      * timerOps
      * curlOps                 curl Aufgaben, zusammengefasst
      * geoOps                  alles rund um Plätze auf der Erde und im Weltall
      *
      * errorAusgabe
      *
      * ComponentHandling
	  * WfcHandling             Vereinfachter Webfront Aufbau wenn SplitPanes verwendet werden sollen, vorerst von Modulen AMIS und Sprachsteuerung verwendet
      *                         übernimmt Funktionen zum WFC Handling, wie zB CreatePane, Create Category, SpiltPane etc
      * ModuleHandling              
      * UUID
      *
      *
      * functions
      *     AD_ErrorHandler
      *     createPortal
      *     getNiceFileSize
      *     getServerMemoryUsage
      *
      *
      * DEPRICATED
      * verschiedene Routinen die bald geloescht werden sollen
      *     getNiceFileSize
      *     getServerMemoryUsage
      *
	  ****************************************************************/


IPSUtils_Include ("IPSModuleManagerGUI.inc.php", "IPSLibrary::app::modules::IPSModuleManagerGUI");
IPSUtils_Include ("IPSModuleManager.class.php","IPSLibrary::install::IPSModuleManager");
   
/*******************************************
 * altmodische Definitionen 
 *************************************/
    
    /* ObjectID Adresse vom send email server */

    $sendResponse = 30887; //ID einer SMTP Instanz angeben, um Rückmelde-Funktion zu aktivieren

    /* Heizung */

    define("ADR_Heizung_AZ",38731);
    define("ADR_Heizung_WZ",34901);
    define("ADR_Zusatzheizung_WZ",40443);
    define("ADR_Heizung_KZ",30616);
    define("ADR_Zusatzheizung_KZ",36154);

    define("ADR_Router_Stromversorgung",41865);
    define("ADR_WebCam_Stromversorgung",13735);
    define("ADR_GBESwitch_Stromversorgung",23695);


    /* IP Adressen */


    define("ADR_Gateway","10.0.1.200");
    define("ADR_Homematic","10.0.1.3");

    define("ADR_Webcam_innen","10.0.1.2");
    define("ADR_Webcam_innen_Port","2001");

    define("ADR_Webcam_lbg","hupo35.ddns-instar.de");

    define("ADR_Webcam_Keller","10.0.1.122");
    define("ADR_Webcam_Keller_Port","2002");

    define("ADR_Webcam_Garten","10.0.1.123");
    define("ADR_Webcam_Garten_Port","2003");


    /* Wohnungszustand */

    define("STAT_WohnungszustandInaktiv",0);
    define("STAT_WohnungszustandFerien",1);
    define("STAT_WohnungszustandUnterwegs",2);
    define("STAT_WohnungszustandStandby",3);
    define("STAT_WohnungszustandAktiv",4);
    define("STAT_WohnungszustandTop",5);

    /* erkannter Zustand */
    define("STAT_KommtnachHause",18);
    define("STAT_Bewegung9",15);
    define("STAT_Bewegung8",14);
    define("STAT_Bewegung7",13);
    define("STAT_Bewegung6",12);
    define("STAT_Bewegung5",11);
    define("STAT_Bewegung4",10);
    define("STAT_Bewegung3", 9);
    define("STAT_Bewegung2", 8);
    define("STAT_Bewegung",  7);
    define("STAT_WenigBewegung",6);
    define("STAT_KeineBewegung",5);
    define("STAT_Unklar",4);
    define("STAT_Undefiniert",3);
    define("STAT_vonzuHauseweg",2);
    define("STAT_nichtzuHause",1);
    define("STAT_Abwesend",0);



    /**************************************************************************************************************************************/


    /* Webcam hat zwei Ports, derzeit verwenden wir den WLAN Port, da er immer auf lbgtest (direkt am Thomson) funktioniert
        10.0.0.27 (es kann auch immer nur ein Dienst auf eine IP Adresse umgeroutet werden, daher immer WLAN verwenden
        ausser zur Konfiguration */
        
    //define("ADR_WebCamLBG","10.0.0.27");

    /* Cam Positionen : 1-4 : 'Sofa', 'Gang', 'Sessel', 'Terasse'  */

    define("ADR_WebCamLBG","hupo35.ddns-instar.de");
    define("ADR_WebCamBKS","sina73.ddns-instar.com");
    define("ADR_GanzLinks","10.0.0.1");
    define("ADR_DenonWZ","10.0.0.115");
    define("ADR_DenonAZ","10.0.0.26");

    /* IP Adresse iTunes SOAP Modul  */

    define("ADR_SOAPModul","10.0.0.20:8085");
    define("ADR_SoapServer","10.0.0.20:8085");

    //define("ADR_Programs","C:/Program Files/");
    define("ADR_Programs",'C:/Program Files (x86)/');


/*************************************************************************************************************************************
 *
 *      POWER FUNCTIONS
 *
 * useful functions:
 *
 * nf                           number format with extended functionality, shifts automatically the unit , i.e. from seconds to minutes and hours etc.
 *
 * configfileParser             Unit, UNIT Einheit etc  wenn in der Config eines der Synonyme vorhanden ist wird es gemappt (&$inputArray, &$outputArray, [Synonym,2,3,4],$tag,$defaultValue)
 * configfileMultiTarget        Switch whatever it is, adjust the config to fit to such needs
 * doMultiTargetSwitch          Switch whatever it is when config is adjusted as above
 *
 * rpc_CreateVariableProfile    Variable Profile lokal oder remote erzeugen, $rpc ist entweder eine class oder false
 * rpc_SetVariableProfileIcon
 * rpc_SetVariableProfileDigits
 * rpc_SetVariableProfileText
 * rpc_SetVariableProfileValues
 * synchronizeProfiles
 * compareProfiles
 * createProfilesByName         depricated, use 	$profileOps->createKnownProfilesByName("Euro");
 *
 *
 *************************************************************************/


    /* nf       number format with extended functionality, shifts automatically the unit , i.e. from seconds to minutes and hours etc.  
     *
     * known units
     *
     *  s,sec
     *  m,min
     *  kWh
     *  kW
     *  W
     *  Byte, Bytes
     *  DayMonth                date("d.m.
     *  HourMinute, HourMin
     *  °                       degree, temperature
     *  %
     *  USD,EUR,MM
     *  Date, Time, DateTime
     *
     * second parameter formats width with pads alignment left
     */

    function nf($value,$unit="",$pad=0)
        {
        $result=false;
        if (is_integer($unit)) $result = number_format($value, $unit, ",",".");         // unit ist die Anzahl an Nachkommastellen
        else
            {
            switch (strtoupper($unit))
                {
                case "MS":                                                      // miliseconds with 3 commas
                    $result = number_format($value, 3, ",",".")." Sec";
                    break;                    
                case "S":
                case "SEC":
                    if ($value <(4*60)) $result = number_format($value, 1, ",",".")." sec";
                    elseif ($value <(4*60*60)) $result = number_format(($value/60), 1, ",",".")." m";
                    elseif ($value <(4*24*60*60)) $result = number_format(($value/60/60), 1, ",",".")." h";
                    elseif ($value <(4*24*60*60)) $result = number_format(($value/24/60/60), 1, ",",".")." d";
                    else $result = number_format(($value/7/24/60/60), 1, ",",".")." w";
                    break;
                case "M":
                case "MIN":
                    if ($value <(4*60)) $result = number_format(($value), 1, ",",".")." m";
                    elseif ($value <(4*24*60)) $result = number_format(($value/60), 1, ",",".")." h";
                    elseif ($value <(4*24*60)) $result = number_format(($value/24/60), 1, ",",".")." d";
                    else $result = number_format(($value/7/24/60), 1, ",",".")." w";
                    break;
                case "KWH":
                    $result = number_format($value, 2, ",",".")." $unit";
                    break;
                case  "KW":
                    $result = number_format($value, 3, ",",".")." $unit";
                    break;
                case  "W":
                    $result = number_format($value, 0, ",",".")." $unit";
                    break;
                case "BYTE":
                case "BYTES":
                    $sysOps = new sysOps();
                    $result = $sysOps->getNiceFileSize($value);         // getNiceFileSize
                    break;
                case "DAYMONTH":
                    if (is_numeric($value)) $result = date("d.m.",$value);
                    else $result = $value;
                    break; 
                case "DATE":
                    if (is_numeric($value)) $result = date("d.m.Y",$value);
                    else $result = $value;
                    break; 
                case "DATETIME":
                    if (is_numeric($value)) $result = date("d.m.Y H:i:s",$value);
                    else $result = $value;
                    break;    
                case "TIME":
                    if (is_numeric($value)) $result = date("H:i:s",$value);
                    else $result = $value;
                    break;                                      
                case "HOURMINUTE":
                case "HOURMIN":
                    if (is_numeric($value)) $result = date("H:i",$value);
                    else $result = $value;
                    break; 
                case "LAT":
                case "LON":         // degree plus kommas
                    if (is_numeric($value)) $result = number_format((float)$value, 4, ",",".")."° $unit";           // wie unten, aber vielleicht kommt noch etwas
                    else $result = $value;
                    break;                                     
                case "°":
                    if (is_numeric($value)) $result = number_format((float)$value, 1, ",",".")."$unit";           // wie unten, aber vielleicht kommt noch etwas
                    else $result = $value;
                    break;
                case "USD":
                case "EUR":
                case "MM":
                    if (is_numeric($value)) $result = number_format($value, 2, ",",".")." $unit";           // wie unten, aber vielleicht kommt noch etwas
                    else $result = $value;
                    break;
                case "%":
                    $result = number_format($value*100, 2, ",",".")."%";           // wie unten, aber vielleicht kommt noch etwas
                    break;
                case "AUTO":
                    if (gettype($value)=="boolean") $result = ($value?"true":"false"); 
                    elseif (gettype($value)=="string") $result = $value;
                    else 
                        {
                        if ($value<10) $round=3;
                        elseif ($value<1000) $round=2;
                        else $round=0;
                        $result = number_format($value, $round, ",",".");
                        }
                    break;
                case "OID":
                    $result = str_pad($value, 5);
                    break;                    
                default:
                    if (gettype($value)=="boolean") $result = ($value?"true":"false"); 
                    elseif (gettype($value)=="string") $result = $value;
                    elseif (gettype($value)=="integer") $result = $value;                    
                    else $result = number_format($value, 2, ",",".")." $unit";           // unit wahrscheinlich empty oder ein Wert den wir nicht kennnen
                    break;
                }
            }
        if ($pad) $result = str_pad($result,$pad, " ", STR_PAD_LEFT);
        return($result);    
        }

    /* function überall verwenden zu Adressierung von Variablen
      */
    function universalOid($oid,$debug=false)
        {
        $result=array();
        $server = explode("::",$oid);
        $size = sizeof($server);
        if ($size==2)
            {
            $remServer	  = RemoteAccessServerTable(2,$debug);
            if (isset($remServer[$server[0]])) $url=$remServer[$server[0]]["Url"];
            else echo "Warning, no url found in RemoteAccess data.\n";
            $rpc = new JSONRPC($url);
            if ($debug) echo "Server $url : ".$rpc->IPS_GetName(0)." Search for Name at Program.IPSLibrary.data.core.IPSComponent.Counter-Auswertung\n";
            $path = explode(".",$server[1]);
            $dirs = sizeof($path);
            if ($dirs>1)        // wir haben einen path
                {
                $newID=0; 
                foreach ($path as $item)    
                    {
                    $actualID=$newID;
                    $newID=$rpc->IPS_GetObjectIDByName($item,$actualID);
                    if ($newID===false) break;
                    if ($debug) echo ".$newID";
                    }
                if ($newID===false) 
                    {
                    echo "Warning, no name found in $path";
                    return (false);
                    }
                $remOID=$newID;
                }
            else                // wir glauben zu wissen wo die Datei erwartet wird   
                {
                $prgID=$rpc->IPS_GetObjectIDByName("Program",0);
                $ipsID=$rpc->IPS_GetObjectIDByName("IPSLibrary",$prgID);
                $dataID=$rpc->IPS_GetObjectIDByName("data",$ipsID);
                $coreID=$rpc->IPS_GetObjectIDByName("core",$dataID);
                $compID=$rpc->IPS_GetObjectIDByName("IPSComponent",$coreID);
                $CounterAuswertungID=$rpc->IPS_GetObjectIDByName("Counter-Auswertung",$compID);
                $remOID=@$rpc->IPS_GetObjectIDByName($server[1],$CounterAuswertungID);
                if ($remOID===false) 
                    {
                    echo "Warning, no name found in Program.IPSLibrary.data.core.IPSComponent.Counter-Auswertung";
                    return (false);
                    }
                }
            $result["Server"]=$rpc;
            $result["OID"]=$remOID;
            return ($result);
            }
        else
            {
            $path = explode(".",$server);
            $dirs = sizeof($path);
            if ($dirs>1)        // wir haben einen path
                {
                $newID=0; 
                foreach ($path as $item)    
                    {
                    $actualID=$newID;
                    $newID=IPS_GetObjectIDByName($item,$actualID);
                    if ($newID===false) break;
                    if ($debug) echo ".$newID";
                    }
                if ($newID===false) 
                    {
                    echo "Warning, no name found in $path";
                    return (false);
                    }
                $oid=$newID;
                }
            else                // wir glauben zu wissen wo die Datei erwartet wird   
                {
                $prgID=IPS_GetObjectIDByName("Program",0);
                $ipsID=IPS_GetObjectIDByName("IPSLibrary",$prgID);
                $dataID=IPS_GetObjectIDByName("data",$ipsID);
                $coreID=IPS_GetObjectIDByName("core",$dataID);
                $compID=IPS_GetObjectIDByName("IPSComponent",$coreID);
                $CounterAuswertungID=IPS_GetObjectIDByName("Counter-Auswertung",$compID);
                $oid=@IPS_GetObjectIDByName($result[0],$CounterAuswertungID);
                if ($oid===false) 
                    {
                    echo "Warning, no name found in $path";
                    return (false);
                    }
                }
            $result["Server"]=false;
            $result["OID"]=$oid;
            return ($result);
            }
        }


    /*
    *
    *   Configfile Parser   Unit, UNIT Einheit etc  wenn in der Config eines der Synonyme vorhanden ist wird es gemappt (&$inputArray, &$outputArray, [Synonym,2,3,4],$tag,$defaultValue)
    */

    function configfileParser(&$inputArray, &$outputArray, $synonymArray,$tag,$defaultValue,$debug=false)
        {
        $found=false;
        if ($debug)  
            {
            echo "Aufruf configfileParser for $tag mit default $defaultValue.\n";
            print_R($inputArray);
            }
        foreach ($synonymArray as $synonym)
            {
            if (isset($inputArray[$synonym])) 
                {
                $outputArray[$tag] = $inputArray[$synonym];
                if ($found === false) $found=true;
                else echo "*****configfileParser, Configuration Fehler, Synonym mehrmals vorhanden. $tag\n";
                }
            }
        if ($found===false)         // keines der Synonyme vorhanden, den json dekodierten Defaultwert übernehmen
            {
            //if ($debug) echo "not found, use default ".$outputArray[$tag]."\n";
            if (is_array($defaultValue))
                {
                $outputArray[$tag] = $defaultValue;
                }
            elseif ($defaultValue===null)                           // wenn nicht === wird null mit false gleichgesetzt
                {
                //$outputArray[$tag] = $defaultValue;               // changed, defaultvalue null does not result into creation of the item per se
                if ($debug) echo "configfileParser: Tag $tag Null detected as default value.\n";    
                }
            else  
                {
                if ($debug) echo "not found, use default \"$defaultValue\" for \"$tag\".\n";
                $input=json_decode($defaultValue,true);
                if ( ($defaultValue != "") && (is_array($input)) ) $outputArray[$tag] = $input;                 // input ist ein json encodiertes array
                elseif ($input !== false) $outputArray[$tag] = $defaultValue;                               // input ist ein Wert
                else echo "json decode failed on \"$defaultValue\" for $tag.\n";
                }
            //if ($outputArray[$tag]===null) $outputArray[$tag]=$defaultValue;                
            } 
        }

    /* DEPRECIATED, change to profileOps class
     * Profil Befehle die gleich sind für Lokal und Remote Server, werden weiter unten und in Remote Access class gebraucht.
     * Ziel ist einheitliche eigene Profile zu schaffen, die immer vorhanden sind
     * $rpc ist entweder eine class oder false
     *
     */

    function rpc_CreateVariableProfile($rpc, $pname, $type, $demo=false)
        {
        if ($demo) echo '    IPS_CreateVariableProfile ($pname, '.$type.');'."\n";
        else
            {
            if ($rpc) $rpc->IPS_CreateVariableProfile ($pname, $type);
            else 
                {
                if (IPS_VariableProfileExists($pname))
                    {
                    $targetTyp=IPS_GetVariableProfile($pname)["ProfileType"];
                    if ($targetTyp != $type)
                        {
                        echo "rpc_CreateVariableProfile,Profile has different type, requested $type, existing $targetTyp.\n";
                        return (false);
                        }
                    }
                else IPS_CreateVariableProfile ($pname, $type);                                             // wird immer erstellt, es könnte sich ja auch der Typ geändert haben
                }
            }        
        }

    /* DEPRECIATED, change to profileOps class */

    function rpc_SetVariableProfileIcon($rpc, $pname, $icon, $demo=false)
        {
        if ($demo) echo '    IPS_SetVariableProfileIcon ($pname, "'.$icon.'");'."\n";
        else
            {
            if ($rpc) $rpc->IPS_SetVariableProfileIcon ($pname, $icon);
            else IPS_SetVariableProfileIcon ($pname, $icon);
            }        
        }

    /* DEPRECIATED, change to profileOps class */

    function rpc_SetVariableProfileDigits($rpc, $pname, $digits, $demo=false)
        {
        if ($demo) echo '    IPS_SetVariableProfileDigits ($pname, '.$digits.");\n";                // ähnliche Formatierung, damit das Kopieren leicheter fällt
        else
            {
            if ($rpc) $rpc->IPS_SetVariableProfileDigits ($pname, $digits);
            else IPS_SetVariableProfileDigits ($pname, $digits);
            }
        }

    /* DEPRECIATED, change to profileOps class */

    function rpc_SetVariableProfileText($rpc, $pname, $prefix, $suffix, $demo=false)
        {
        if ($demo) echo '    IPS_SetVariableProfileText ($pname, $prefix,$suffix);\n';
        else
            {
            if ($rpc) $rpc->IPS_SetVariableProfileText ($pname, $prefix,$suffix);
            else IPS_SetVariableProfileText ($pname, $prefix,$suffix);
            }
        }

    /* DEPRECIATED, change to profileOps class */

    function rpc_SetVariableProfileValues($rpc, $pname, $minValue, $maxValue, $stepSize, $demo=false)
        {
        if ($demo) echo '    IPS_SetVariableProfileValues ($pname, '.$minValue.",".$maxValue.",".$stepSize.");\n";
        else
            {
            if ($rpc) $rpc->IPS_SetVariableProfileValues ($pname, $minValue,$maxValue,$stepSize);
            else IPS_SetVariableProfileValues ($pname, $minValue,$maxValue,$stepSize);
            }
        }

    /* Anlegen und Synchronisieren von Profilen, Aufruf geht auch rekursiv
     * soll auch gleich Remote gehen
     * verwendet in CustomComponent und RemoteAccess und hier in synchronize Profiles
     *
     *  server      Remote Server oder Local/false, damit wird rpc false, sonst der Server Zugriffsname
     *  master      kann auch ein leeres array sien
     *
     */

    function compareProfiles($server, $master,$target,$masterName,$targetName, $demo=false,$debug=false)
        {
        $prefix=true; $minvalue=true;

        if ($demo)
            {
            $target=array();
            $target["ProfileName"]=$targetName;            
            }

        if ( (strtoupper($server) == "LOCAL") || ($server===false) )
            {
            if ($debug) echo "compareProfiles only locally, compare $masterName,$targetName:\n";    
            $rpc=false;
            }
        else
            {
            if ($debug) echo "compareProfiles with Server $server, compare $masterName,$targetName:\n";    
            $rpc = new JSONRPC($server);
            $remote=true;
            }


        // Profile name needs to be set
        
        //print_r($master); print_r($target);
        foreach ($master as $index => $entry)           // kann ach ein leeres array sein, dann wird hier übersprungen und nix gemacht
            {
            if (is_array($master[$index])) 
                {
                switch ($index)
                    {
                    case "Associations":
                        if ( (isset($target[$index])) === false) 
                            {
                            $target[$index]=array();
                            echo "$index ist ein Array. Im Target neu anlegen. ".sizeof($master[$index])." != ".sizeof($target[$index])."\n";
                            }
                        if ( (sizeof($master[$index])) != (sizeof($target[$index])) ) 
                            {
                            if (sizeof($target[$index])==0)
                                {
                                //echo "Associations im Target neu anlegen.\n";
                                //print_r($master[$index]);
                                foreach ($master[$index] as $entry)
                                    {
                                    if ($demo) echo '    IPS_SetVariableProfileAssociation($pname, '.$entry["Value"].', "'.$entry["Name"].'", "'.$entry["Icon"].'", '.$entry["Color"].");\n";
                                    else 
                                        {
                                        if ($rpc) $rpc->IPS_SetVariableProfileAssociation($targetName, $entry["Value"], $entry["Name"], $entry["Icon"], $entry["Color"]);
                                        else IPS_SetVariableProfileAssociation($targetName, $entry["Value"], $entry["Name"], $entry["Icon"], $entry["Color"]);
                                        }
                                    }
                                }
                            else echo "Associations nicht gleich gross\n";
                            }
                        break;
                    default:
                        echo "sub array $index\n";
                        if (isset($target[$index])) compareProfiles($server, $master[$index], $target[$index],$masterName,$targetName,$demo);
                        else echo "Target Index not available\n";
                        break;
                    }
                }
            elseif ( ((isset($target[$index])) === false) || ( (isset($target[$index])) && ($master[$index] != $target[$index]) ))      //entweder gibts den target Index gar nicht oder er ist nicht gleich dem master
                {
                if ( (isset($target["ProfileType"])) === false)
                    {
                    //echo "$index: Profil noch nicht vorhanden. Als ersten Befehl CreateVariableProfil durchführen.\n";
                    rpc_CreateVariableProfile($rpc, $targetName, $master["ProfileType"], $demo);
                    $target["ProfileName"]=$targetName;
                    $target["ProfileType"]=$master["ProfileType"];   
                    }
                switch ($index)
                    {
                    case "ProfileName":
                    case "ProfileType":
                        //echo "Variable bereits mit $targetName und Typ ".$master["ProfileType"]." erstellt.\n";
                        break;
                    case "MinValue":
                    case "MaxValue":
                    case "StepSize":
                        if ($minvalue)
                            {
                            rpc_SetVariableProfileValues($rpc, $targetName, $master["MinValue"], $master["MaxValue"], $master["StepSize"], $demo);
                            $minvalue=false;
                            }
                        break;
                    case "Digits":
                        rpc_SetVariableProfileDigits($rpc, $targetName, $master["Digits"],$demo);
                        break;
                    case "Icon":
                        rpc_SetVariableProfileIcon($rpc, $targetName, $master["Icon"], $demo);
                        break;
                    case "Prefix":
                    case "Suffix":
                        if ($prefix)
                            {
                            rpc_SetVariableProfileText ($rpc, $targetName, $master["Prefix"], $master["Suffix"]);
                            $prefix=false;
                            }
                        break;
                    default:
                        if (isset($target[$index])) echo "    ".str_pad($index,20)."  $master[$index]  $target[$index] \n";
                        else echo "    ".str_pad($index,20)."  $master[$index]  $targetName Index $index unknown \n";
                        break;
                    }
                }
            }
        }

/****************************************************************************************************
 * immer wenn eine Statusmeldung per email angefragt wird 
 *
 * Ausgabe des Status für aktuelle und historische Werte
 *
 ****************************************************************************************/

function send_status($aktuell, $startexec=0, $debug=false)              // DEPRICATED
	{
	if ($startexec==0) { $startexec=microtime(true); }
	$sommerzeit=false;
	$einleitung="Erstellt am ".date("D d.m.Y H:i")." fuer die ";

	/* alte Programaufrufe sind ohne Parameter, daher für den letzten Tag */

	if ($aktuell)
	   {
	   $einleitung.="Ausgabe der aktuellen Werte vom Gerät : ".IPS_GetName(0)." .\n";
	   if ($debug) echo ">>Ausgabe der aktuellen Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
	   }
	else
	   {
	   $einleitung.="Ausgabe der historischen Werte - Vortag vom Gerät : ".IPS_GetName(0).".\n";
	   if ($debug) echo ">>Ausgabe der historischen Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
	   }
	if (date("I")=="1")
		{
		$einleitung.="Wir haben jetzt Sommerzeit, daher andere Reihenfolge der Ausgabe.\n";
		$sommerzeit=true;
		}
	$einleitung.="\n";
	
	// Repository
	$repository = 'https://raw.githubusercontent.com/brownson/IPSLibrary/Development/';

	$moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);

	$versionHandler = $moduleManager->VersionHandler();
	$versionHandler->BuildKnownModules();
	$knownModules     = $moduleManager->VersionHandler()->GetKnownModules();
	$installedModules = $moduleManager->VersionHandler()->GetInstalledModules();
	$inst_modules = "Verfügbare Module und die installierte Version :\n\n";
	$inst_modules.= "Modulname                  Version    Version      Beschreibung\n";
	$inst_modules.= "                          verfügbar installiert                   \n";
	
	$upd_modules = "Module die upgedated werden müssen und die installierte Version :\n\n";
	$upd_modules.= "Modulname                  Version    Status/inst.Version         Beschreibung\n";

	foreach ($knownModules as $module=>$data)
		{
		$infos   = $moduleManager->GetModuleInfos($module);
		$inst_modules .=  str_pad($module,26)." ".str_pad($infos['Version'],10);
		if (array_key_exists($module, $installedModules))
			{
			$inst_modules .= " ".str_pad($infos['CurrentVersion'],10)."   ";
			if ($infos['CurrentVersion']!=$infos['Version'])
				{
				$inst_modules .= "**";
				$upd_modules .=  str_pad($module,26)." ".str_pad($infos['Version'],10)." ".str_pad($infos['CurrentVersion'],10)."   ".$infos['Description']."\n";
				}
			}
		else
			{
			$inst_modules .= "  none        ";
		   }
		$inst_modules .=  $infos['Description']."\n";
		}
	$inst_modules .= "\n".$upd_modules;
	echo ">>Auswertung der Module die upgedatet werden müssen. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";

	if (isset($installedModules["Amis"])==true)
	   {
		$parentid  = IPSUtil_ObjectIDByPath('Program.IPSLibrary.app.modules.Amis');
		$updatePeriodenwerteID=IPS_GetScriptIDByName('BerechnePeriodenwerte',$parentid);
		if ($debug) echo "Script zum Update der Periodenwerte:".$updatePeriodenwerteID." aufrufen. ".exectime($startexec)." Sek \n";
		IPS_RunScript($updatePeriodenwerteID);
		echo ">>AMIS Update Periodenwerte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
		}

	/* Alle werte aus denen eine Ausgabe folgt initialisieren */

	$cost=""; $internet=""; $statusverlauf=""; $ergebnis_tabelle=""; $alleStromWerte=""; $ergebnisTemperatur=""; $ergebnisRegen=""; $aktheizleistung=""; $ergebnis_tagesenergie=""; $alleTempWerte=""; $alleHumidityWerte="";
	$ergebnisStrom=""; $ergebnisStatus=""; $ergebnisBewegung=""; $ergebnisGarten=""; $IPStatus=""; $ergebnisSteuerung=""; $energieverbrauch="";

	$ergebnisOperationCenter="";
	$ergebnisErrorIPSLogger="";
	$ServerRemoteAccess="";
	$SystemInfo="";

    $dosOps = new dosOps();    
    $systemDir     = $dosOps->getWorkDirectory(); 

    /******************************************************************************************
    *
    * Allgemeiner Teil, unabhängig von Hardware oder Server
    *
    * zuerst aktuell dann historisch
    *		
    ******************************************************************************************/

	if ($aktuell) /* aktuelle Werte */
		{
        echo "------------------jetzt aktuelle Werte verarbeiten :\n";
		$alleTempWerte="";
		$alleHumidityWerte="";
		$alleMotionWerte="";
		$alleHelligkeitsWerte="";
		$alleStromWerte="";
		$alleHeizungsWerte="";
        $guthaben="";
		
		/******************************************************************************************
		
		Allgemeiner Teil, Auswertung für aktuelle Werte
		
		******************************************************************************************/
		if ( (isset($installedModules["RemoteReadWrite"])==true) || (isset($installedModules["EvaluateHardware"])==true) )
			{
			if (isset($installedModules["EvaluateHardware"])==true) 
				{
				IPSUtils_Include ("EvaluateHardware_include.inc.php","IPSLibrary::config::modules::EvaluateHardware");
				}
			//else IPSUtils_Include ("EvaluateHardware.inc.php","IPSLibrary::app::modules::RemoteReadWrite");

			$Homematic = HomematicList();
			$FS20= FS20List();

			$alleTempWerte.="\n\nAktuelle Temperaturwerte direkt aus den HW-Registern:\n\n";
			$alleTempWerte.=ReadTemperaturWerte();
            if ($debug) echo "$alleTempWerte \n";

			$alleHumidityWerte.="\n\nAktuelle Feuchtigkeitswerte direkt aus den HW-Registern:\n\n";
		
			foreach ($Homematic as $Key)
				{
				/* Alle Homematic Feuchtigkeitswerte ausgeben */
				if (isset($Key["COID"]["HUMIDITY"])==true)
					{
	      			$oid=(integer)$Key["COID"]["HUMIDITY"]["OID"];
					$alleHumidityWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
					}
				}
            if ($debug) echo "$alleHumidityWerte \n";

			$alleHelligkeitsWerte.="\n\nAktuelle Helligkeitswerte direkt aus den HW-Registern:\n\n";
			foreach ($Homematic as $Key)
				{
				/* Alle Homematic Bewegungsmelder ausgeben */
				if ( (isset($Key["COID"]["MOTION"])==true) )
					{
					/* alle Bewegungsmelder, aber die Helligkeitswerte, um herauszufinden ob bei einem der Melder die Batterie leer ist */
					if ( isset($Key["COID"]["BRIGHTNESS"]["OID"]) ) {$oid=(integer)$Key["COID"]["BRIGHTNESS"]["OID"]; }
					else { $oid=(integer)$Key["COID"]["ILLUMINATION"]["OID"]; }
   					$variabletyp=IPS_GetVariable($oid);
                    $alleHelligkeitsWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueIfFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
					}
				}
            if ($debug) echo "$alleHelligkeitsWerte \n";

			$alleMotionWerte.="\n\nAktuelle Bewegungswerte direkt aus den HW-Registern:\n\n";
			foreach ($Homematic as $Key)
				{
				/* Alle Homematic Bewegungsmelder ausgeben */
				if ( (isset($Key["COID"]["MOTION"])==true) )
					{
					/* alle Bewegungsmelder */

					$oid=(integer)$Key["COID"]["MOTION"]["OID"];
					$variabletyp=IPS_GetVariable($oid);
					if ($variabletyp["VariableProfile"]!="")
						{
						$alleMotionWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
						}
					else
						{
						$alleMotionWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValue($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
						}
					}
				}

			/**
			  * Bewegungswerte von den FS20 Registern, eigentlich schon ausgemustert
			  *
			  *******************************************************************************/

			//if (isset($installedModules["RemoteAccess"])==true)
				{
				//IPSUtils_Include ("RemoteAccess_Configuration.inc.php","IPSLibrary::config::modules::RemoteAccess");
				IPSUtils_Include ("IPSComponentLogger_Configuration.inc.php","IPSLibrary::config::core::IPSComponent");				
				$TypeFS20=RemoteAccess_TypeFS20();
				foreach ($FS20 as $Key)
					{
					/* FS20 alle Bewegungsmelder ausgeben */
					if ( (isset($Key["COID"]["MOTION"])==true) )
				   		{
		   				/* alle Bewegungsmelder */

				      	$oid=(integer)$Key["COID"]["MOTION"]["OID"];
   		   				$variabletyp=IPS_GetVariable($oid);
						$alleMotionWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueIfFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
						}
					/* Manche FS20 Variablen sind noch nicht umprogrammiert daher mit Config Datei in Remote Access verknüpfen */
					if ((isset($Key["COID"]["StatusVariable"])==true))
						{
						foreach ($TypeFS20 as $Type)
		   					{
							if (($Type["OID"]==$Key["OID"]) and ($Type["Type"]=="Motion"))
								{
   								$oid=(integer)$Key["COID"]["StatusVariable"]["OID"];
								$variabletyp=IPS_GetVariable($oid);
								IPS_SetName($oid,"MOTION");
								$alleMotionWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueIfFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
								}
							}
						}
					}
				}
            if ($debug) echo "$alleMotionWerte \n";

			$alleStromWerte.="\n\nAktuelle Energiewerte direkt aus den HW-Registern:\n\n";
			foreach ($Homematic as $Key)
				{
				/* Alle Homematic Energiesensoren ausgeben */
				if ( (isset($Key["COID"]["VOLTAGE"])==true) )
					{
					/* alle Energiesensoren */

					$oid=(integer)$Key["COID"]["ENERGY_COUNTER"]["OID"];
					$variabletyp=IPS_GetVariable($oid);
					$alleStromWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueIfFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
					}
				}
            //if ($debug) echo "$alleStromWerte \n";                //wird weiter unten noch erweitert

			$alleHeizungsWerte.=ReadThermostatWerte();
			$alleHeizungsWerte.=ReadAktuatorWerte();
            if ($debug) echo "$alleHeizungsWerte \n";
						
			$ergebnisRegen.="\n\nAktuelle Regenmengen direkt aus den HW-Registern:\n\n";
			$regenmelder=0;
			foreach ($Homematic as $Key)
				{
				/* Alle Homematic Energiesensoren ausgeben */
				if ( (isset($Key["COID"]["RAIN_COUNTER"])==true) )
					{
					/* alle Regenwerte */
					$regenmelder++;
					$oid=(integer)$Key["COID"]["RAIN_COUNTER"]["OID"];
					$variabletyp=IPS_GetVariable($oid);
					$ergebnisRegen.=str_pad($Key["Name"],30)." = ".str_pad(GetValueIfFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
					}
				}
			if ($regenmelder==0) $ergebnisRegen="";	/* Ausgabe rückgängig machen, es gibt keine Regenmelder. */	
				
			if (isset($installedModules["Gartensteuerung"])==true)
				{
				echo "Die Regenwerte der letzten 20 Tage ausgeben.\n";
				$ergebnisRegen.="\nIn den letzten 20 Tagen hat es zu folgenden Zeitpunkten geregnet:\n";
				/* wenn die Gartensteuerung installiert ist, gibt es einen Regensensor der die aktuellen Regenmengen der letzten 10 Tage erfassen kann */
				IPSUtils_Include ('Gartensteuerung_Library.class.ips.php', 'IPSLibrary::app::modules::Gartensteuerung');
				$gartensteuerung = new GartensteuerungStatistics();
				$rainResults=$gartensteuerung->listRainEvents(20);
				foreach ($rainResults as $regeneintrag)
					{
					$ergebnisRegen.="  Regenbeginn ".date("d.m H:i",$regeneintrag["Beginn"]).
					   	"  Regenende ".date("d.m H:i",$regeneintrag["Ende"]).
		   				" mit insgesamt ".number_format($regeneintrag["Regen"], 1, ",", "").
		   				" mm Regen. Max pro Stunde ca. ".number_format($regeneintrag["Max"], 1, ",", "")."mm/Std.\n";
					}				
				}
            if ($debug) 
                {
                if ($regenmelder==0) echo "Es wurde kein Regensensor installiert.\n";
                else echo "$ergebnisRegen \n";
                }
				
		  	echo ">>RemoteReadWrite. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}

		/******************************************************************************************/

		if (isset($installedModules["Amis"])==true)
			{
            echo "--> AMIS Stromverbrauchswerte erfassen:\n";
			$alleStromWerte.="\n\nAktuelle Stromverbrauchswerte direkt aus den gelesenen und dafür konfigurierten Registern:\n\n";

			$amisdataID  = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.Amis');
			IPSUtils_Include ('Amis_Configuration.inc.php', 'IPSLibrary::config::modules::Amis');
	        IPSUtils_Include ('Amis_class.inc.php', 'IPSLibrary::app::modules::Amis'); 
            $Amis = new Amis();           
			$MeterConfig = $Amis->getMeterConfig();

			foreach ($MeterConfig as $meter)
				{
				if ($meter["TYPE"]=="Amis")
				   {
			   	$alleStromWerte.="\nAMIS Zähler im ".$meter["NAME"].":\n\n";
					$amismeterID = CreateVariableByName($amisdataID, $meter["NAME"], 3);   /* 0 Boolean 1 Integer 2 Float 3 String */
					$AmisID = CreateVariableByName($amismeterID, "AMIS", 3);
					$AmisVarID = CreateVariableByName($AmisID, "Zaehlervariablen", 3);
					$AMIS_Werte=IPS_GetChildrenIDs($AmisVarID);
					for($i = 0; $i < sizeof($AMIS_Werte);$i++)
						{
						//$alleStromWerte.=str_pad(IPS_GetName($AMIS_Werte[$i]),30)." = ".GetValue($AMIS_Werte[$i])." \n";
						if (IPS_GetVariable($AMIS_Werte[$i])["VariableCustomProfile"]!="")
						   {
							$alleStromWerte.=str_pad(IPS_GetName($AMIS_Werte[$i]),30)." = ".str_pad(GetValueFormatted($AMIS_Werte[$i]),30)."   (".date("d.m H:i",IPS_GetVariable($AMIS_Werte[$i])["VariableChanged"]).")\n";
							}
						else
					   	{
							$alleStromWerte.=str_pad(IPS_GetName($AMIS_Werte[$i]),30)." = ".str_pad(GetValue($AMIS_Werte[$i]),30)."   (".date("d.m H:i",IPS_GetVariable($AMIS_Werte[$i])["VariableChanged"]).")\n";
							}
						}
					}
				if ($meter["TYPE"]=="Homematic")
				   {
				   $alleStromWerte.="\nHomematic Zähler im ".$meter["NAME"].":\n\n";
					$HM_meterID = CreateVariableByName($amisdataID, $meter["NAME"], 3);   /* 0 Boolean 1 Integer 2 Float 3 String */
					$HM_Wirkenergie_meterID = CreateVariableByName($HM_meterID, "Wirkenergie", 2);   /* 0 Boolean 1 Integer 2 Float 3 String */
					if (IPS_GetVariable($HM_Wirkenergie_meterID)["VariableCustomProfile"]!="")
					   {
						$alleStromWerte.=str_pad(IPS_GetName($HM_Wirkenergie_meterID),30)." = ".str_pad(GetValueFormatted($HM_Wirkenergie_meterID),30)."   (".date("d.m H:i",IPS_GetVariable($HM_Wirkenergie_meterID)["VariableChanged"]).")\n";
						}
					else
					   {
						$alleStromWerte.=str_pad(IPS_GetName($HM_Wirkenergie_meterID),30)." = ".str_pad(GetValue($HM_Wirkenergie_meterID),30)."   (".date("d.m H:i",IPS_GetVariable($HM_Wirkenergie_meterID)["VariableChanged"]).")\n";
						}
					$HM_Wirkleistung_meterID = CreateVariableByName($HM_meterID, "Wirkleistung", 2);   /* 0 Boolean 1 Integer 2 Float 3 String */
					if (IPS_GetVariable($HM_Wirkleistung_meterID)["VariableCustomProfile"]!="")
				   	{
						$alleStromWerte.=str_pad(IPS_GetName($HM_Wirkleistung_meterID),30)." = ".str_pad(GetValueFormatted($HM_Wirkleistung_meterID),30)."   (".date("d.m H:i",IPS_GetVariable($HM_Wirkleistung_meterID)["VariableChanged"]).")\n";
						}
					else
					   {
						$alleStromWerte.=str_pad(IPS_GetName($HM_Wirkleistung_meterID),30)." = ".str_pad(GetValue($HM_Wirkleistung_meterID),30)."   (".date("d.m H:i",IPS_GetVariable($HM_Wirkleistung_meterID)["VariableChanged"]).")\n";
						}

					} /* endeif */
				} /* ende foreach */
            if ($debug) echo "$alleStromWerte \n";
            echo ">>AMIS. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			} /* endeif */

		/******************************************************************************************/
        echo "===============================================================\n";

		if (isset($installedModules["OperationCenter"])==true)
			{
			$ergebnisOperationCenter.="\nAusgabe der Erkenntnisse des Operation Centers, Logfile: \n\n";

			IPSUtils_Include ("OperationCenter_Configuration.inc.php","IPSLibrary::config::modules::OperationCenter");
			IPSUtils_Include ("OperationCenter_Library.class.php","IPSLibrary::app::modules::OperationCenter");
			IPSUtils_Include ("SNMP_Library.class.php","IPSLibrary::app::modules::OperationCenter");
			IPSUtils_Include ('IPSComponentLogger.class.php', 'IPSLibrary::app::core::IPSComponent::IPSComponentLogger');
			
			$CatIdData  = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.OperationCenter');
			$categoryId_Nachrichten    = CreateCategory('Nachrichtenverlauf',   $CatIdData, 20);
			$input = CreateVariable("Nachricht_Input",3,$categoryId_Nachrichten, 0, "",null,null,""  );
			$log_OperationCenter=new Logging($systemDir."Log_OperationCenter.csv",$input);
            if ($debug) echo "log Operation center vorbereitet. \n";

			$subnet="10.255.255.255";
			$OperationCenter=new OperationCenter($subnet);
            echo "DeviceManagement initialisiern:\n";
            $DeviceManager = new DeviceManagement_Homematic($debug);
            
            $pingOperation       = new PingOperation();

			$ergebnisOperationCenter.="Lokale IP Adresse im Netzwerk : \n";
            echo "Lokale IP Adresse im Netzwerk suchen.\n";
			$result=$OperationCenter->ownIPaddress($debug);
			foreach ($result as $ip => $data)
				{
				$ergebnisOperationCenter.="  Port \"".$data["Name"]."\" hat IP Adresse ".$ip." und das Gateway ".$data["Gateway"].".\n";
				}
            if ($debug) echo "$ergebnisOperationCenter \n";
			
			$result=$OperationCenter->whatismyIPaddress1()[0];
			if ($result["IP"]== true)
				{
				$ergebnisOperationCenter.= "Externe IP Adresse : \n";
				$ergebnisOperationCenter.= "  Server liefert : ".$result["IP"]."\n\n";
				}
            if ($debug) echo "$ergebnisOperationCenter \n";

			$ergebnisOperationCenter.="Systeminformationen : \n\n";
			$ergebnisOperationCenter.=$OperationCenter->readSystemInfo()."\n";
				
			$ergebnisOperationCenter.="Angeschlossene bekannte Endgeräte im lokalen Netzwerk : \n\n";
			$ergebnisOperationCenter.=$OperationCenter->find_HostNames();
            if ($debug) echo "$ergebnisOperationCenter \n";

			$OperationCenterConfig = OperationCenter_Configuration();

			$ergebnisOperationCenter.="\nAktuelles Datenvolumen für die verwendeten Router : \n";
			foreach ($OperationCenterConfig['ROUTER'] as $router)
				{
                if ( (isset($router['STATUS'])) && ((strtoupper($router['STATUS']))!="ACTIVE") )
                    {

                    }
                else
                    {                    
					$ergebnisOperationCenter.="  Router \"".$router['NAME']."\" vom Typ ".$router['TYP']." von ".$router['MANUFACTURER'];
					$router_categoryId=@IPS_GetObjectIDByName("Router_".$router['NAME'],$CatIdData);
					if ($router_categoryId !== false)		// wenn in Install noch nicht angelegt, auch hier im Timer ignorieren
						{
						$ergebnisOperationCenter.="\n";
						echo "****************************************************************************************************\n";
	                    switch (strtoupper($router["TYP"]))
	                        {                    
	                        case 'B2368':
							case 'MR3420':      
								$ergebnisOperationCenter.= "    Werte von Heute     : ".$OperationCenter->get_router_history($router,0,1)." Mbyte. \n";
								$ergebnisOperationCenter.= "    Werte von Gestern   : ".$OperationCenter->get_router_history($router,1,1)." Mbyte. \n";
								$ergebnisOperationCenter.= "    Historie 1/7/30/30  : ".round($OperationCenter->get_router_history($router,0,1),0)."/".
													round($OperationCenter->get_router_history($router,0,7),0)."/".
								    				round($OperationCenter->get_router_history($router,0,30),0)."/".
													round($OperationCenter->get_router_history($router,30,30),0)." \n";
								break;
					        case 'RT1900AC':								
					        case 'RT2600AC':								
								$ergebnisOperationCenter.="\n";
								$ergebnisOperationCenter.= "    Werte von heute     : ".$OperationCenter->get_routerdata_RT1900($router,true)." Mbyte \n";
								$ergebnisOperationCenter.= "    Werte von Gestern   : ".$OperationCenter->get_routerdata_RT1900($router,false)." Mbyte \n";
								$ergebnisOperationCenter.= "    Historie 1/7/30/30  : ".round($OperationCenter->get_router_history($router,0,1),0)."/".
													round($OperationCenter->get_router_history($router,0,7),0)."/".
								    				round($OperationCenter->get_router_history($router,0,30),0)."/".
													round($OperationCenter->get_router_history($router,30,30),0)." \n";
								break;
	                        case 'MBRN3000':
								$ergebnisOperationCenter.="\n";
								$ergebnisOperationCenter.= "    Werte von heute     : ".$OperationCenter->get_routerdata_MBRN3000($router,true)." Mbyte \n";
								$ergebnisOperationCenter.= "    Werte von Gestern   : ".$OperationCenter->get_routerdata_MBRN3000($router,false)." Mbyte \n";
								$ergebnisOperationCenter.= "    Historie 1/7/30/30  : ".round($OperationCenter->get_router_history($router,0,1),0)."/".
													round($OperationCenter->get_router_history($router,0,7),0)."/".
								    				round($OperationCenter->get_router_history($router,0,30),0)."/".
													round($OperationCenter->get_router_history($router,30,30),0)." \n";
								break;
							default:
								$ergebnisOperationCenter.="    Keine Werte. Router nicht unterstützt.\n";
							   break;
							}	// ende switch
					   }		// ende roter category available
					}	// ende if status true
				}		// ende foreach
			$ergebnisOperationCenter.="\n";
			
			$ergebnisOperationCenter.=$pingOperation->writeSysPingActivity();         // Angaben über die Verfügbarkeit der Internetfähigen Geräte
			
			$ergebnisOperationCenter.="\n\nErreichbarkeit der Hardware Register/Instanzen, zuletzt erreicht am .... :\n\n"; 
			$ergebnisOperationCenter.=$DeviceManager->HardwareStatus(true);
            if ($debug) echo "$ergebnisOperationCenter \n";
			
			$ergebnisErrorIPSLogger.="\nAus dem Error Log der letzten Tage :\n\n";
			$ergebnisErrorIPSLogger.=$OperationCenter->getIPSLoggerErrors();

            /******************************************************************************************/

		    $alleHM_Errors=$DeviceManager->HomematicFehlermeldungen();
			
		  	echo ">>OperationCenter. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}

		/******************************************************************************************/

		$ServerRemoteAccess .="LocalAccess Variablen dieses Servers:\n\n";
			
		/* Remote Access Crawler für Ausgabe aktuelle Werte */

		$archiveHandlerID=IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
		$jetzt=time();
		$endtime=mktime(0,1,0,date("m", $jetzt), date("d", $jetzt), date("Y", $jetzt));
		$starttime=$endtime-60*60*24*1; /* ein Tag */

		$ServerRemoteAccess.="RemoteAccess Variablen aller hier gespeicherten Server:\n\n";

		$visID=@IPS_GetObjectIDByName ( "Visualization", 0 );
		$ServerRemoteAccess .=  "Visualization ID : ";
		if ($visID==false)
			{
			$ServerRemoteAccess .=  "keine\n";
			}
		else
			{
			$ServerRemoteAccess .=  $visID."\n";
			$visWebRID=@IPS_GetObjectIDByName ( "Webfront-Retro", $visID );
			$ServerRemoteAccess .=  "  Webfront Retro     ID : ";
			if ($visWebRID==false) {$ServerRemoteAccess .=  "keine\n";} else {$ServerRemoteAccess .=  $visWebRID."\n";}

			$visMobileID=@IPS_GetObjectIDByName ( "Mobile", $visID );
			$ServerRemoteAccess .=  "  Mobile             ID : ";
			if ($visMobileID==false) {$ServerRemoteAccess .=  "keine\n";} else {$ServerRemoteAccess .=  $visMobileID."\n";}

			$visWebID=@IPS_GetObjectIDByName ( "WebFront", $visID );
			$ServerRemoteAccess .=  "  WebFront           ID : ";
			if ($visWebID==false)
				{
				$ServerRemoteAccess .=  "keine\n";
				}
			else
				{
				$ServerRemoteAccess .=  $visWebID."\n";
				$visUserID=@IPS_GetObjectIDByName ( "User", $visWebID );
				$ServerRemoteAccess .=  "    Webfront User          ID : ";
				if ($visUserID==false) {$ServerRemoteAccess .=  "keine\n";} else {$ServerRemoteAccess .=  $visUserID."\n";}

				$visAdminID=@IPS_GetObjectIDByName ( "Administrator", $visWebID );
				$ServerRemoteAccess .=  "    Webfront Administrator ID : ";
				if ($visAdminID==false)
					{
					$ServerRemoteAccess .=  "keine\n";
					}
				else
					{
					$ServerRemoteAccess .=  $visAdminID."\n";

					$visRemAccID=@IPS_GetObjectIDByName ( "RemoteAccess", $visAdminID );
					$ServerRemoteAccess .=  "      RemoteAccess ID : ";
					if ($visRemAccID==false)
						{
						$ServerRemoteAccess .=  "keine\n";
						}
					else
						{
						$ServerRemoteAccess .=  $visRemAccID."\n";
						$server=IPS_GetChildrenIDs($visRemAccID);
						foreach ($server as $serverID)
						   {
						   $ServerRemoteAccess .=  "        Server    ID : ".$serverID." Name : ".IPS_GetName($serverID)."\n";
							$categories=IPS_GetChildrenIDs($serverID);
							foreach ($categories as $categoriesID)
							   {
							   $ServerRemoteAccess .=  "          Category  ID : ".$categoriesID." Name : ".IPS_GetName($categoriesID)."\n";
								$objects=IPS_GetChildrenIDs($categoriesID);
								$objectsbyName=array();
								foreach ($objects as $key => $objectID)
								   {
								   $objectsbyName[IPS_GetName($objectID)]=$objectID;
									}
								ksort($objectsbyName);
								//print_r($objectsbyName);
								foreach ($objectsbyName as $objectID)
								    {
									$werte = @AC_GetLoggedValues($archiveHandlerID, $objectID, $starttime, $endtime, 0);
									if ($werte===false)
										{
										$log="kein Log !!";
										}
									else
									   {
										$log=sizeof($werte)." logged in 24h";
										}
									if ( (IPS_GetVariable($objectID)["VariableProfile"]!="") or (IPS_GetVariable($objectID)["VariableCustomProfile"]!="") )
								   	    {
                                        echo "Variablenprofil von $objectID (".IPS_GetName($objectID).") erkannt: Standard ".IPS_GetVariable($objectID)["VariableProfile"]." Custom ".IPS_GetVariable($objectID)["VariableCustomProfile"]."\n";
										$ServerRemoteAccess .=  "            ".str_pad(IPS_GetName($objectID),30)." = ".str_pad(GetValueFormatted($objectID),30)."   (".date("d.m H:i",IPS_GetVariable($objectID)["VariableChanged"]).") "
										       .$log."\n";
										}
									else
									    {
										$ServerRemoteAccess .=  "            ".str_pad(IPS_GetName($objectID),30)." = ".str_pad(GetValue($objectID),30)."   (".date("d.m H:i",IPS_GetVariable($objectID)["VariableChanged"]).") "
										       .$log."\n";
										}
									//print_r(IPS_GetVariable($objectID));
									} /* object */
								} /* Category */
							} /* Server */
						} /* RemoteAccess */
					}  /* Administrator */
				}   /* Webfront */
			} /* Visualization */

		//echo $ServerRemoteAccess;

    	/*****************************************************************************************
		 *
		 * Guthaben Verwaltung von Simkarten
		 *
		 *******************************************************************************/

		if (isset($installedModules["Guthabensteuerung"])==true)
			{
			IPSUtils_Include ("Guthabensteuerung_Configuration.inc.php","IPSLibrary::config::modules::Guthabensteuerung");

			$dataID      = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.Guthabensteuerung');
            $guthabenid  = @IPS_GetObjectIDByName("Guthaben", $dataID);

			$GuthabenConfig = get_GuthabenConfiguration();
			//print_r($GuthabenConfig);
			$guthaben="\nGuthabenstatus:\n";
			foreach ($GuthabenConfig as $TelNummer)
				{
				if (strtoupper($TelNummer["STATUS"])=="ACTIVE")
					{
					$phone1ID      = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"],$guthabenid);
					$phone_Summ_ID = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"]."_Summary",$phone1ID);
					if ($phone_Summ_ID) $guthaben .= "\n    ".GetValue($phone_Summ_ID);
					}
				}
			$guthaben .= "\n\n";			
            $guthaben.="Ausgabe Status der aktiven SIM Karten :\n\n";
            $guthaben.="    Nummer       Name                             letztes File von             letzte Aenderung Guthaben    letzte Aufladung\n";		
            foreach ($GuthabenConfig as $TelNummer)
                {
                //print_r($TelNummer);
                $phone1ID = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"], $guthabenid);
                $dateID   = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"]."_Date", $phone1ID);
                $ldateID  = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"]."_loadDate", $phone1ID);
                $udateID  = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"]."_unchangedDate", $phone1ID);
                $userID   = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"]."_User", $phone1ID);
                if (strtoupper($TelNummer["STATUS"])=="ACTIVE") 
                    {
                    if ($phone1ID) $guthaben.="    ".$TelNummer["NUMMER"]."  ".str_pad(GetValue($userID),30)."  ".str_pad(GetValue($dateID),30)." ".str_pad(GetValue($udateID),30)." ".GetValue($ldateID)."\n";
                    else echo "Nicht alle Guthaben Variablen gesetzt : $phone1ID $dateID $ldateID $udateID $userID $phone_Summ_ID \n";
                    }
                //echo "Telnummer ".$TelNummer["NUMMER"]." ".$udateID."\n";
                }
            $guthaben.="\n";    
			}
		else
			{
			$guthaben="";
			}
        echo $guthaben;
        
    	/*****************************************************************************************
		 *
		 * SystemInfo des jeweiligen PCs ausgeben
		 *
		 *******************************************************************************/

		$SystemInfo.="System Informationen dieses Servers:\n\n";

		exec('systeminfo',$catch);   /* ohne all ist es eigentlich ausreichend Information, doppelte Eintraege werden vermieden */

		$PrintLines="";
		foreach($catch as $line)
   		    {
			if (strlen($line)>2)
			    {
   			    $PrintLines.=$line."\n";
				}  /* ende strlen */
		  	}
		$SystemInfo.=$PrintLines."\n\n";
		
		
		if ($sommerzeit)
	      {
			$ergebnis=$einleitung.$ergebnisTemperatur.$ergebnisRegen.$ergebnisOperationCenter.$aktheizleistung.$alleHeizungsWerte.$ergebnis_tagesenergie.$alleTempWerte.
			$alleHumidityWerte.$alleHelligkeitsWerte.$alleMotionWerte.$alleStromWerte.$alleHM_Errors.$ServerRemoteAccess.$guthaben.$SystemInfo.$ergebnisErrorIPSLogger;
			}
		else
		   {
			$ergebnis=$einleitung.$aktheizleistung.$ergebnis_tagesenergie.$ergebnisTemperatur.$alleTempWerte.$alleHumidityWerte.$alleHelligkeitsWerte.$alleHeizungsWerte.
			$ergebnisOperationCenter.$alleMotionWerte.$alleStromWerte.$alleHM_Errors.$ServerRemoteAccess.$guthaben.$SystemInfo.$ergebnisErrorIPSLogger;
		   }
	  	echo ">>Ende aktuelle Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
		}
	else   /* historische Werte */
		{
        echo "------------------jetzt historische Werte verarbeiten :\n";
		$alleHeizungsWerte="";

		/******************************************************************************************

		Allgemeiner Teil, Auswertung für historische Werte

		******************************************************************************************/


		/**************Stromverbrauch, Auslesen der Variablen von AMIS *******************************************************************/

		$ergebnistab_energie="";
		if (isset($installedModules["Amis"])==true)
			{
			/* nur machen wenn AMIS installiert */
			IPSUtils_Include ('Amis_class.inc.php', 'IPSLibrary::app::modules::Amis');		
			IPSUtils_Include ('Amis_Configuration.inc.php', 'IPSLibrary::config::modules::Amis');
            $Amis = new Amis();           
			$MeterConfig = $Amis->getMeterConfig();
			
			$ergebnistab_energie="";
			
			$amis=new Amis();
			$Meter=$amis->writeEnergyRegistertoArray($MeterConfig,false);		/* alle Energieregister in ein Array schreiben, Parameter : Config, debug */
			$ergebnistab_energie.=$amis->writeEnergyRegisterTabletoString($Meter,false);	/* output with no html encoding */	
			$ergebnistab_energie.="\n\n";					
			$ergebnistab_energie.=$amis->writeEnergyRegisterValuestoString($Meter,false);	/* output with no html encoding */	
			$ergebnistab_energie.="\n\n";					
			$ergebnistab_energie.=$amis->writeEnergyPeriodesTabletoString($Meter,false,true);	/* output with no html encoding, values in kwh */
			$ergebnistab_energie.="\n\n";
			$ergebnistab_energie.=$amis->writeEnergyPeriodesTabletoString($Meter,false,false);	/* output with no html encoding, values in EUR */
			$ergebnistab_energie.="\n\n";

			if (false)
				{
				$zeile = array("Datum" => array("Datum",0,1,2), "Heizung" => array("Heizung",0,1,2), "Datum2" => array("Datum",0,1,2), "Energie" => array("Energie",0,1,2), "EnergieVS" => array("EnergieVS",0,1,2));

				$amisdataID  = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.Amis');
			
				foreach ($MeterConfig as $meter)
					{
					$archiveHandlerID=IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
					$meterdataID = CreateVariableByName($amisdataID, $meter["NAME"], 3);   /* 0 Boolean 1 Integer 2 Float 3 String */
					/* ID von Wirkenergie bestimmen */
					switch ( strtoupper($meter["TYPE"]) )
						{	
						case "AMIS":
							$AmisID = CreateVariableByName($meterdataID, "AMIS", 3);
							//$zaehlerid = CreateVariableByName($AmisID, "Zaehlervariablen", 3);
							//$variableID = IPS_GetObjectIDByName ( 'Wirkenergie' , $zaehlerid );
							$variableID = IPS_GetObjectIDByName ( 'Wirkenergie' , $AmisID );
							break;
						case "HOMEMATIC":
						case "REGISTER":	
						default:
							$variableID = CreateVariableByName($meterdataID, 'Wirkenergie', 2);   /* 0 Boolean 1 Integer 2 Float 3 String */
							break;
						}	
					/* Energiewerte der ketzten 10 Tage als Zeitreihe beginnend um 1:00 Uhr */
					$jetzt=time();
					$endtime=mktime(0,1,0,date("m", $jetzt), date("d", $jetzt), date("Y", $jetzt));
					$starttime=$endtime-60*60*24*10;
	
					$werte = AC_GetLoggedValues($archiveHandlerID, $variableID, $starttime, $endtime, 0);
					$vorigertag=date("d.m.Y",$jetzt);

					echo "Create Variableset for :".$meter["NAME"]." für Variable ".$variableID."  \n";
					echo "ArchiveHandler: ".$archiveHandlerID." Variable: ".$variableID."\n";
					echo "Werte von ".date("d.m.Y H:i:s",$starttime)." bis ".date("d.m.Y H:i:s",$endtime)."\n";
					//echo "Voriger Tag :".$vorigertag."\n";
					$laufend=1;
					$alterWert=0;
					$ergebnis_tabelle1=substr("                          ",0,12);
					foreach($werte as $wert)
						{
						$zeit=$wert['TimeStamp']-60;
						if (date("d.m.Y", $zeit)!=$vorigertag)
						   {
							$zeile["Datum2"][$laufend] = date("D d.m", $zeit);
							$zeile["Energie"][$laufend] = number_format($wert['Value'], 2, ",", "" ) ." kWh";
							echo "Werte :".$zeile["Datum2"][$laufend]." ".$zeile["Energie"][$laufend]."\n";
							if ($laufend>1) {$zeile["EnergieVS"][$laufend-1] = number_format(($alterWert-$wert['Value']), 2, ",", "" ) ." kWh";}
							$ergebnis_tabelle1.= substr($zeile["Datum2"][$laufend]."            ",0,12);
							$laufend+=1;
							$alterWert=$wert['Value'];
							//echo "Voriger Tag :".date("d.m.Y",$zeit)."\n";
							}
						$vorigertag=date("d.m.Y",$zeit);
						}
					$anzahl2=$laufend-2;
					$ergebnis_datum="";
					$ergebnis_tabelle1="";
					$ergebnis_tabelle2="";
					echo "Es sind ".$laufend." Eintraege vorhanden.\n";
					//print_r($zeile);
					$laufend=0;
					while ($laufend<=$anzahl2)
						{
						$ergebnis_datum.=substr($zeile["Datum2"][$laufend]."            ",0,12);
						$ergebnis_tabelle1.=substr($zeile["Energie"][$laufend]."            ",0,12);
						$ergebnis_tabelle2.=substr(($zeile["EnergieVS"][$laufend])."            ",0,12);
						$laufend+=1;
						//echo $ergebnis_tabelle."\n";
						}
					//$ergebnistab_energie.="Stromverbrauch der letzten Tage von ".$meter["NAME"]." :\n\n".$ergebnis_datum."\n".$ergebnis_tabelle1."\n".$ergebnis_tabelle2."\n\n";
					$ergebnistab_energie.="Stromverbrauch der letzten Tage von ".$meter["NAME"]." :\n\n";
					$ergebnistab_energie.="Energiewert aktuell ".$zeile["Energie"][1]."\n\n";
					$ergebnistab_energie.=$ergebnis_datum."\n".$ergebnis_tabelle2."\n\n";

					/* Kategorie Periodenwerte selbst suchen */
					$PeriodenwerteID = CreateVariableByName($meterdataID, "Periodenwerte", 3);
				
					$ergebnistab_energie.="Stromverbrauchs-Statistik von ".$meter["NAME"]." :\n\n";
					$ergebnistab_energie.="Stromverbrauch (1/7/30/360) : ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_letzterTag',$PeriodenwerteID)), 2, ",", "" );
					$ergebnistab_energie.=        " / ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_letzte7Tage',$PeriodenwerteID)), 2, ",", "" );
					$ergebnistab_energie.=        " / ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_letzte30Tage',$PeriodenwerteID)), 2, ",", "" );
					$ergebnistab_energie.=        " / ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_letzte360Tage',$PeriodenwerteID)), 2, ",", "" )." kWh \n";
					$ergebnistab_energie.="Stromkosten    (1/7/30/360) : ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_Euro_letzterTag',$PeriodenwerteID)), 2, ",", "" );
					$ergebnistab_energie.=        " / ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_Euro_letzte7Tage',$PeriodenwerteID)), 2, ",", "" );
					$ergebnistab_energie.=        " / ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_Euro_letzte30Tage',$PeriodenwerteID)), 2, ",", "" );
					$ergebnistab_energie.=        " / ".number_format(GetValue(IPS_GetVariableIDByName('Wirkenergie_Euro_letzte360Tage',$PeriodenwerteID)), 2, ",", "" )." Euro \n\n\n";
					}
				}
			
		  	echo ">>AMIS historische Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}
			
		/************** Guthaben auslesen ****************************************************************************/
		
		if (isset($installedModules["Guthabensteuerung"])==true)
			{
			IPSUtils_Include ("Guthabensteuerung_Configuration.inc.php","IPSLibrary::config::modules::Guthabensteuerung");

			$dataID      = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.Guthabensteuerung');
            $guthabenid  = @IPS_GetObjectIDByName("Guthaben", $dataID);

			$GuthabenConfig = get_GuthabenConfiguration();
			//print_r($GuthabenConfig);
			$guthaben="Guthabenstatus:\n";
			foreach ($GuthabenConfig as $TelNummer)
				{
				if (strtoupper($TelNummer["STATUS"])=="ACTIVE")
					{
					$phone1ID      = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"],$guthabenid);
					$phone_Summ_ID = @IPS_GetObjectIDByName("Phone_".$TelNummer["NUMMER"]."_Summary",$phone1ID);
                    if ($phone_Summ_ID) $guthaben .= "\n".GetValue($phone_Summ_ID);
                    elseif ($phone1ID) echo "send_status historische Werte : Phone_".$TelNummer["NUMMER"]."_Summary in $phone1ID nicht gefunden.\n";
                    else echo "send_status historische Werte : Phone_".$TelNummer["NUMMER"]." in $guthabenid nicht gefunden.\n";
					}
				}
			$guthaben .= "\n\n";			
			echo ">>Guthaben historische Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}
		else
			{
			$guthaben="";
			}

		/************** Werte der Custom Components ****************************************************************************/

        $alleComponentsWerte="";
		if (isset($installedModules["CustomComponent"])==true)
		   	{
            $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
            IPSUtils_Include ('IPSModuleManager.class.php', 'IPSLibrary::install::IPSModuleManager');
            $moduleManagerCC = new IPSModuleManager('CustomComponent',$repository);
        	$CategoryIdData     = $moduleManagerCC->GetModuleCategoryID('data');
        	$Category=IPS_GetChildrenIDs($CategoryIdData);
            //$search=array('HeatControl','Auswertung');          // Aktuatoren in CustomComponents Daten suchen
            //$search=array('HeatSet','Auswertung');
            $search=array('*','Auswertung');
            $result=array();
            $power=array();
        	foreach ($Category as $CategoryId)
		        {
        		//echo "  Category    ID : ".$CategoryId." Name : ".IPS_GetName($CategoryId)."\n";
		        $Params = explode("-",IPS_GetName($CategoryId)); 
        		$SubCategory=IPS_GetChildrenIDs($CategoryId);
		        foreach ($SubCategory as $SubCategoryId)
        			{
                    if ( (sizeof($Params)>1) && ( (isset($search) == false) || ( ( ($search[0]==$Params[0]) || ($search[0]=="*") ) && ( ($search[1]==$Params[1]) || ($search[1]=="*") ) ) )	)
                        {
                        //echo "       ".IPS_GetName($SubCategoryId)."   ".$Params[0]."   ".$Params[1]."\n";
                        $result[]=$SubCategoryId;
		                $Values=IPS_GetChildrenIDs($SubCategoryId);
                        foreach ($Values as $valueID)                
                            {
                            $Types = explode("_",IPS_GetName($valueID));
                            switch ($Types[1])
                                {
                                case "Changetime":
                                    echo "         * ".IPS_GetName($valueID)."   ".date("d.m.y H:i:s",GetValue($valueID))."\n";
                                    break;
                                case "Power":
                                    $power[]=$valueID;
                                default:
                                    echo "         * ".IPS_GetName($valueID)."   ".GetValue($valueID)."\n";
                                    break;
                                }    
                            }
                        }
        			//$webfront_links[$Params[0]][$Params[1]][$SubCategoryId]["NAME"]=IPS_GetName($SubCategoryId);
		        	//$webfront_links[$Params[0]][$Params[1]][$SubCategoryId]["ORDER"]=IPS_GetObject($SubCategoryId)["ObjectPosition"];
        			}
		        }
            $archiveOps = new archiveOps();                
            $alleComponentsWerte .= "\nErfasste Werte in CustomComponents:\n";
            $alleComponentsWerte .= $archiveOps->getComponentValues($result,false);             // keine logs
			}

		/************** Detect Movement Motion Detect ****************************************************************************/

      	$alleMotionWerte="";
		print_r($installedModules);
		if ( (isset($installedModules["DetectMovement"])==true) && ( (isset($installedModules["RemoteReadWrite"])==true) || (isset($installedModules["EvaluateHardware"])==true) ) )
			{
			echo "=====================Detect Movement Motion Detect \n";
			IPSUtils_Include ('IPSComponentSensor_Motion.class.php', 'IPSLibrary::app::core::IPSComponent::IPSComponentSensor');
			if (isset($installedModules["EvaluateHardware"])==true) 
				{
				IPSUtils_Include ("EvaluateHardware_include.inc.php","IPSLibrary::config::modules::EvaluateHardware");
				}
			//elseif (isset($installedModules["RemoteReadWrite"])==true) IPSUtils_Include ("EvaluateHardware.inc.php","IPSLibrary::app::modules::RemoteReadWrite");

			$Homematic = HomematicList();
			$FS20= FS20List();
			$log=new Motion_LoggingStatistics(true);                  // construct ohne Variable wird nicht mehr akzeptiert, class macht default Werte dazu, true für Debug
		   
			$cuscompid  = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.core.IPSComponent');
		   
			$alleMotionWerte="\n\nHistorische Bewegungswerte aus den Logs der CustomComponents:\n\n";
			echo "===========================Alle Homematic Bewegungsmelder ausgeben.\n";
			foreach ($Homematic as $Key)
				{
				/* Alle Homematic Bewegungsmelder ausgeben */
				if ( (isset($Key["COID"]["MOTION"])==true) )
					{
					/* alle Bewegungsmelder */
					$oid=(integer)$Key["COID"]["MOTION"]["OID"];
					$log->Set_LogValue($oid);
					$alleMotionWerte.="********* ".$Key["Name"]."\n".$log->writeEvents()."\n\n";
					}
				}
			echo "===========================Alle FS20 Bewegungsmelder ausgeben, Statusvariable muss schon umbenannt worden sein.\n";
			if (isset($installedModules["RemoteAccess"])==true) IPSUtils_Include ("RemoteAccess_Configuration.inc.php","IPSLibrary::config::modules::RemoteAccess");
			$TypeFS20=RemoteAccess_TypeFS20();
			foreach ($FS20 as $Key)
				{
				/* Alle FS20 Bewegungsmelder ausgeben, Statusvariable muss schon umbenannt worden sein */
				if ( (isset($Key["COID"]["MOTION"])==true) )
					{
					/* alle Bewegungsmelder */
					$oid=(integer)$Key["COID"]["MOTION"]["OID"];
					$log->Set_LogValue($oid);
					$alleMotionWerte.="********* ".$Key["Name"]."\n".$log->writeEvents()."\n\n";
					}
				/* Manche FS20 Variablen sind noch nicht umprogrammiert daher mit Config Datei verknüpfen */
				if ((isset($Key["COID"]["StatusVariable"])==true))
					{
					foreach ($TypeFS20 as $Type)
						{
						if (($Type["OID"]==$Key["OID"]) and ($Type["Type"]=="Motion"))
							{
							$oid=(integer)$Key["COID"]["StatusVariable"]["OID"];
							$variabletyp=IPS_GetVariable($oid);
							IPS_SetName($oid,"MOTION");
							$log->Set_LogValue($oid);
							$alleMotionWerte.="********* ".$Key["Name"]."\n".$log->writeEvents()."\n\n";
							}
						}
					}
				}
			$alleMotionWerte.="********* Gesamtdarstellung\n".$log->writeEvents(true,true)."\n\n";
			echo ">>DetectMovement historische Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}
		/******************************************************************************************/

		if (isset($installedModules["Gartensteuerung"])==true)
			{
			$gartensteuerung = new Gartensteuerung();
			$ergebnisGarten="\n\nVerlauf der Gartenbewaesserung:\n\n";
			$ergebnisGarten=$ergebnisGarten.$gartensteuerung->listEvents()."\n";
		  	echo ">>Gartensteuerung historische Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}

		/******************************************************************************************/

		if (isset($installedModules["OperationCenter"])==true)
			{
			$ergebnisOperationCenter="\nAusgabe der Erkenntnisse des Operation Centers, Logfile: \n\n";

			IPSUtils_Include ("OperationCenter_Configuration.inc.php","IPSLibrary::config::modules::OperationCenter");
			IPSUtils_Include ("OperationCenter_Library.class.php","IPSLibrary::app::modules::OperationCenter");
			IPSUtils_Include ("SNMP_Library.class.php","IPSLibrary::app::modules::OperationCenter");
			IPSUtils_Include ('IPSComponentLogger.class.php', 'IPSLibrary::app::core::IPSComponent::IPSComponentLogger');

			$CatIdData  = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.OperationCenter');
			$categoryId_Nachrichten    = CreateCategory('Nachrichtenverlauf',   $CatIdData, 20);
			$input = CreateVariable("Nachricht_Input",3,$categoryId_Nachrichten, 0, "",null,null,""  );
			$log_OperationCenter=new Logging($systemDir."Log_OperationCenter.csv",$input);

			$subnet="10.255.255.255";
			$OperationCenter=new OperationCenter($subnet);
			$ergebnisOperationCenter.=$log_OperationCenter->PrintNachrichten();

			$OperationCenterConfig = OperationCenter_Configuration();
			$ergebnisOperationCenter.="\nHistorisches Datenvolumen für die verwendeten Router : \n";
			$historie="";
			foreach ($OperationCenterConfig['ROUTER'] as $router)
				{
                if ( (isset($router['STATUS'])) && ((strtoupper($router['STATUS']))!="ACTIVE") )
                    {

                    }
                else
                    {                    
					$ergebnisOperationCenter.="  Router \"".$router['NAME']."\" vom Typ ".$router['TYP']." von ".$router['MANUFACTURER'];
					$router_categoryId=@IPS_GetObjectIDByName("Router_".$router['NAME'],$CatIdData);
					if ($router_categoryId !== false)		// wenn in Install noch nicht angelegt, auch hier im Timer ignorieren
						{
						$ergebnisOperationCenter.="\n";
						echo "****************************************************************************************************\n";
	                    switch (strtoupper($router["TYP"]))
	                        {                    
	                        case 'B2368':
							case 'MR3420':      
								$ergebnisOperationCenter.= "    Werte von Heute     : ".$OperationCenter->get_router_history($router,0,1)." Mbyte. \n";
								$ergebnisOperationCenter.= "    Werte von Gestern   : ".$OperationCenter->get_router_history($router,1,1)." Mbyte. \n";
								$ergebnisOperationCenter.= "    Historie 1/7/30/30  : ".round($OperationCenter->get_router_history($router,0,1),0)."/".
													round($OperationCenter->get_router_history($router,0,7),0)."/".
								    				round($OperationCenter->get_router_history($router,0,30),0)."/".
													round($OperationCenter->get_router_history($router,30,30),0)." \n";
								break;
					        case 'RT1900AC':								
					        case 'RT2600AC':								
								$ergebnisOperationCenter.="\n";
								$ergebnisOperationCenter.= "    Werte von heute     : ".$OperationCenter->get_routerdata_RT1900($router,true)." Mbyte \n";
								$ergebnisOperationCenter.= "    Werte von Gestern   : ".$OperationCenter->get_routerdata_RT1900($router,false)." Mbyte \n";
								$ergebnisOperationCenter.= "    Historie 1/7/30/30  : ".round($OperationCenter->get_router_history($router,0,1),0)."/".
													round($OperationCenter->get_router_history($router,0,7),0)."/".
								    				round($OperationCenter->get_router_history($router,0,30),0)."/".
													round($OperationCenter->get_router_history($router,30,30),0)." \n";
								break;
	                        case 'MBRN3000':
								$ergebnisOperationCenter.="\n";
								$ergebnisOperationCenter.= "    Werte von heute     : ".$OperationCenter->get_routerdata_MBRN3000($router,true)." Mbyte \n";
								$ergebnisOperationCenter.= "    Werte von Gestern   : ".$OperationCenter->get_routerdata_MBRN3000($router,false)." Mbyte \n";
								$ergebnisOperationCenter.= "    Historie 1/7/30/30  : ".round($OperationCenter->get_router_history($router,0,1),0)."/".
													round($OperationCenter->get_router_history($router,0,7),0)."/".
								    				round($OperationCenter->get_router_history($router,0,30),0)."/".
													round($OperationCenter->get_router_history($router,30,30),0)." \n";
								break;
							default:
							   break;
							}	// ende switch
					   }		// ende roter category available
					}	// ende if status true
				}		// ende foreach
			$ergebnisOperationCenter.="\n";
		  	echo ">>OperationCenter historische Werte. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
			}
		   
        /******************************************************************************************/

        if ($sommerzeit)
            {
                $ergebnis=$einleitung.$ergebnisRegen.$guthaben.$cost.$internet.$statusverlauf.$ergebnisStrom.
                    $ergebnisStatus.$ergebnisBewegung.$ergebnisGarten.$ergebnisSteuerung.$IPStatus.$energieverbrauch.$ergebnis_tabelle.
                        $ergebnistab_energie.$ergebnis_tagesenergie.$ergebnisOperationCenter.$alleComponentsWerte.$alleMotionWerte.$alleHeizungsWerte.$inst_modules;
                }
            else
            {
                $ergebnis=$einleitung.$ergebnistab_energie.$energieverbrauch.$ergebnis_tabelle.$ergebnis_tagesenergie.$alleHeizungsWerte.
                $ergebnisRegen.$guthaben.$cost.$internet.$statusverlauf.$ergebnisStrom.
                    $ergebnisStatus.$ergebnisBewegung.$ergebnisSteuerung.$ergebnisGarten.$ergebnisOperationCenter.$IPStatus.$alleComponentsWerte.$alleMotionWerte.$inst_modules;
                }
            }
        echo ">>ENDE. Abgelaufene Zeit : ".exectime($startexec)." Sek \n";
        return $ergebnis;
        }




   


/**************************************************************************************************************************************
 *
 *	Verschieden brauchbare Funktionen
 *
 *      GetInstanceIDFromHMID
 *      writeLogEvent
 *      writeLogEventClass
 *
 *      GetValueIfFormattedEx
 *      GetValueIfFormatted
 *
 *      CreateVariableByName
 *      getVariableIDByName
 *      CreateCategoryByName
 *      getCategoryIdByName
 *
 *      CreateCategoryPathFromOid
 *
 *      Depricated/Removed: 
 *          CreateVariableByName2
 *          CreateVariable2
 *          CreateVariableByNameFull
 *
 *          summestartende
 *          summestartende2
 *
 *      Get_IdentByName2
 *      UpdateObjectData2
 *
 *      RPC_CreateVariableByName
 *      RPC_CreateCategoryByName
 *      RPC_CreateVariableField
 *      RemoteAccessServerTable
 *      RemoteAccess_GetConfigurationNew
 *
 *      ReadTemperaturWerte
 *      ReadThermostatWerte
 *      ReadAktuatorWerte
 *
 *      startexec
 *      exectime
 *      getVariableId
 *
 *
 *
 **************************************************************************************************************************************/
	

    /* durchsucht alle Homematic Instanzen
    * nach Adresse:Port
    * wenn adresse:port uebereinstimmt die Instanz ID zurückgeben, sonst 0
    */
    
    function GetInstanceIDFromHMID($sid)
        {
        $ids = IPS_GetInstanceListByModuleID("{EE4A81C6-5C90-4DB7-AD2F-F6BBD521412E}");
        foreach($ids as $id)
            {
            //$address=HM_GetAddress($id);
            $address=IPS_GetProperty($id,'Address');
            //echo "GetInstanceIDFromHMID get $address from $id and compare ports with name\n";
            $a = explode(":", $address);
            $b = explode(":", $sid);
            if($a[0] == $b[0])
                {
                return $id;
                }
            }
        return 0;
        }


    /******************************************************************/

    function writeLogEvent($event)
        {
        /* call with writelogEvent("Beschreibung")  writes to Log_Event.csv File */
        $dosOps = new dosOps();    
        $systemDir     = $dosOps->getWorkDirectory();         
        if (!file_exists($systemDir."Log_Events.csv"))
            {
            $handle=fopen($systemDir."Log_Events.csv", "a");
            fwrite($handle, date("d.m.y H:i:s").";Eventbeschreibung\r\n");
            fclose($handle);
            }

        $handle=fopen($systemDir."Log_Events.csv","a");
        fwrite($handle, date("d.m.y H:i:s").";".$event."\r\n");
        /* unterschiedliche Event Speicherorte */

        fclose($handle);
        }

    /******************************************************************/

    function writeLogEventClass($event,$class)
        {

        /* call with writelogEvent("Beschreibung")  writes to Log_Event.csv File

        */
        $dosOps = new dosOps();    
        $systemDir     = $dosOps->getWorkDirectory();  
        if (!file_exists($systemDir."Log_Events.csv"))
            {
            $handle=fopen($systemDir."Log_Events.csv", "a");
            fwrite($handle, date("d.m.y H:i:s").";Eventbeschreibung\r\n");
            fclose($handle);
            }

        $handle=fopen($systemDir."Log_Events.csv","a");
        $ausgabewert=date("d.m.y H:i:s").";".$event;
        fwrite($handle, $class.$ausgabewert."\r\n");

        /* unterschiedliche Event Speicherorte */
        
        if (IPS_GetName(0)=="LBG70")
            {
            SetValue(24829,$ausgabewert);
            }
        else
            {
            SetValue(44647,$ausgabewert);
            }
        fclose($handle);
        }


    /*****************************************************************
    * Formtiert den Wert Value wie die Formatierung von oid
    *
    ************************************************************************/

    function GetValueIfFormattedEx($oid,$value, $html=false)
        {
        $variabletyp=IPS_GetVariable($oid);
        if ( ($variabletyp["VariableProfile"]!="")  or ($variabletyp["VariableCustomProfile"]!="") )
            {
            if ($variabletyp["VariableProfile"]!="")        $profile = $variabletyp["VariableProfile"];
            if ($variabletyp["VariableCustomProfile"]!="")  $profile = $variabletyp["VariableCustomProfile"];
            $profileConfig = IPS_GetVariableProfile($profile);
            $result=GetValueFormattedEx($oid,$value);
            if ($html && (isset($profileConfig["Associations"])) ) 
                {
                foreach ($profileConfig["Associations"] as $index => $association)
                    {
                    if ($association["Value"]==$value) 
                        {
                        //print_R($association);
                        $color = "000000".dechex($association["Color"]);
                        $color = substr($color,-6);
                        if (hexdec($color) > 1000000) $color="1F2F1F";
                        echo "Farbe Association ist #$color\n";
                        //$result='<p style="background-color:black;color:#'.$color.'";>'.$result.'</p>';
                        $result='<p style="background-color:'.$color.';color:white;">'.$result.'</p>';
                        }

                    }
                
                }
            }
        else
            {
            $result=$value;
            }
        return ($result);  

        }

    /*****************************************************************
    *
    * vereint getValue und GetValueFormatted
    * Nachdem getValueFormatted immer einen Fehler ausgibt wenn die Variable keine Formattierung unterstützt wird halt vorher abgefragt
    *
    ************************************************************************/

    function GetValueIfFormatted($oid)
        {
        $variabletyp=IPS_GetVariable($oid);
        if ( ($variabletyp["VariableProfile"] != "")  or ($variabletyp["VariableCustomProfile"] != "") or ($variabletyp["VariablePresentation"] != "") or ($variabletyp["VariableCustomPresentation"] != "") )
            {
            $result=@GetValueFormatted($oid);
            if ($result===false) { echo "GetValueIfFormatted: Fehler mit Format von $oid.\n"; }
            }
        else
            {
            $result=GetValue($oid);
            }
        return ($result);    
        }

    /*****************************************************************
    *
    * CreateVariableByName, CreateCategoryByName 
    * Variable oder Kategorie wird nur angelegt wenn sie noch nicht vorhanden ist
    *
    */

    function CreateVariableByName($parentID, $name, $type, $profile=false, $ident=false, $position=0, $action=false, $default=false, $debug=false)
        {
        //echo "Position steht auf $position.\n";
        //echo "CreateVariableByName: $id $name $type $profile $ident $position $action\n";
        /* type steht für 0 Boolean 1 Integer 2 Float 3 String */
        
        $VariableId = @IPS_GetVariableIDByName($name, $parentID);
        if ($VariableId === false)
            {
            if ($debug) echo "CreateVariableByName : $name Type $type in $parentID:  new\n";
            $VariableId = @IPS_CreateVariable($type);
            if ($VariableId === false ) throw new Exception("Cannot CreateVariable with Type $type");
            IPS_SetParent($VariableId, $parentID);
            IPS_SetName($VariableId, $name);
            if ( ($profile) && ($profile !== "") ) { IPS_SetVariableCustomProfile($VariableId, $profile); }
            if ( ($ident) && ($ident !=="") ) {IPS_SetIdent ($VariableId , $ident );}
            if ( $action && ($action!=0) ) { IPS_SetVariableCustomAction($VariableId,$action); }        
            if ($default !== false) SetValue($VariableId, $default);
            IPS_SetInfo($VariableId, "this variable was created by script #".$_IPS['SELF']." ");
            }
        else 
            {
            $VariableData = IPS_GetVariable($VariableId);
            $objectInfo   = IPS_GetObject($VariableId); 
            $oldType=$VariableData['VariableType'];
            if ($debug) echo "CreateVariableByName : $name new Type $type old Type $oldType in $parentID results into update $VariableId\n";
            if ($oldType <> $type)
                {
                if ($debug) echo "    $VariableId ($name) Type \"$oldType\" <> \"$type\". Delete and create new.\n";
                //IPSLogger_Err(__file__, "CreateVariableByName, $VariableId ($name) Type \"$oldType\" <> \"$type\". Delete and create new.");
                $VariableIdOld=$VariableId;
                IPS_SetName($VariableId, $name."DELETE");
                if ($debug) echo "     have to delete $VariableIdOld because of Type change \n";
                $VariableId=CreateVariableByName($parentID, $name, $type, $profile, $ident, $position, $action);  
                $VariableData = IPS_GetVariable ($VariableId);            
                $childs=IPS_GetChildrenIDs($VariableIdOld);
                $count=sizeof($childs);
                if ($debug) echo "     new  $VariableId  old $VariableIdOld childs: $count \n";
                foreach ($childs as $child) IPS_SetParent($child, $VariableId);
                IPS_DeleteVariable($VariableIdOld); 
                }
            if ($profile && ($VariableData['VariableCustomProfile'] <> $profile) )
                {
                //Debug ("Set VariableProfile='$Profile' for Variable='$name' ");
                if ($debug) echo "Set VariableProfile='$profile' for Variable='$name' \n";
                $result=@IPS_SetVariableCustomProfile($VariableId, $profile);
                if ($result==false) 
                    {
                    echo "CreateVariableByName, $VariableId ($name) Type ".$VariableData['VariableType']." and new Profile $profile produce error, do not match.\n";
                    IPSLogger_Err(__file__, "CreateVariableByName, $VariableId ($name) Type ".$VariableData['VariableType']." and new Profile $profile produce error, do not match.");
                    }
                }	
            if ($action && ($VariableData['VariableCustomAction'] <> $action) )
                {
                //Debug ("Set VariableCustomAction='$Action' for Variable='$Name' ");
                if ($debug) echo "Set VariableCustomAction='$action' for Variable='$name' \n";
                IPS_SetVariableCustomAction($VariableId, $action);
                }
            if ($ident && ($objectInfo['ObjectIdent'] <> $ident) )
                {
                //Debug ("Set VariableCustomAction='$Action' for Variable='$Name' ");
                if ($debug) echo "Set VariableIdent='$ident' for Variable='$name' \n";
                IPS_SetIdent($VariableId, $ident);
                }
    
            }
        IPS_SetPosition($VariableId, $position);
        return $VariableId;
        }

    /* infache getVariableId Function
     * vertauschte Parameter :-) und ein false ohne Fehlermeldung
     *
     */
    function getVariableIDByName($parentID, $name)
        {
        return(@IPS_GetVariableIDByName($name, $parentID));    
        }

    /* einfache CreateCategory Function
     * sieht nach ob es die Kategorie mit dem Namen schon gibt, wenn nicht wird sie neu angelegt
     * wenn es sie schon gibt wird nur die Position upgedatet
     */
    function CreateCategoryByName($parentID, $name, $position=0)
        {
        $vid = @IPS_GetCategoryIDByName($name, $parentID);
        if($vid === false)
            {
            $vid = IPS_CreateCategory();
            IPS_SetParent($vid, $parentID);
            IPS_SetName($vid, $name);
            IPS_SetInfo($vid, "this category was created by script #".$_IPS['SELF']." ");
            }
        IPS_SetPosition($vid, $position);
        return $vid;
        }

    /* einfache getCategoryId Function
     * vertauschte Parameter :-) und ein false ohne Fehlermeldung
     */
    function getCategoryIdByName($parentID, $name)
        {
        return(@IPS_GetCategoryIDByName($name, $parentID));
        }


	/** Anlegen eines Kategorie Pfades. Kopiert from IPSInstaller CreateCategoryPath
	 *
	 * Eine Liste von Kategorien, die durch einen '.' voneinander separiert sind, können als String übergeben
	 * werden.
	 *
	 *  $Path Kategorie Pfad (zB. 'Program.IPSInstaller'), Achtung geht in die verkehrte richtung, neue Categorie links, 
	 * 
	 *  return integer ID der Kategorie
	 *
	 */
	function CreateCategoryPathFromOid($Path, $ParentId=0, $debug=false) {
		$CategoryListInput = explode('.',$Path);
        $CategoryList=array();
        $count=count($CategoryListInput)-1; $count1=$count;
		foreach ($CategoryListInput as $Idx=>$Category) 
            {
            $CategoryList[$count]=$Category;
            $count--;
            }
        $count++;
        ksort($CategoryList);
        if ($debug) echo "CreateCategoryPathFromOid ";
		foreach ($CategoryList as $Idx=>$Category) {
            if ( ($Idx==0) && ($Category == IPS_GetName($ParentId)) ) 
                { 
                if ($debug) echo "$Idx ".IPS_GetName($ParentId)." : $ParentId  "; 
                }
            else 
                {
                if ($debug) echo "$Idx $Category : ";
                $ParentId = CreateCategoryByName ($ParentId, $Category);
                if ($debug) echo $ParentId."  ";
                }
			}
        if ($debug) echo "\n";
		return $ParentId;
	}

    /******************************************************************/

    /* Additional function to create an identifier out of a variable name, space is the new parameter to decide either to remove 
    * special characters or replace them either by a space or an underscore
    *
    */

    function Get_IdentByName2($name, $space="")
        {
            $ident = str_replace(' ', $space, $name);
            $ident = str_replace(array('ö','ä','ü','Ö','Ä','Ü'), array('oe', 'ae','ue','Oe', 'Ae','Ue' ), $ident);
            $ident = str_replace(array('"','\'','%','&','(',')','=','#','<','>','|','\\'), $space, $ident);
            $ident = str_replace(array(',','.',':',';','!','?'), $space, $ident);
            $ident = str_replace(array('+','-','/','*'), $space, $ident);
            $ident = str_replace(array('ß'), 'ss', $ident);
            return $ident;
        }

    /******************************************************************/

    function UpdateObjectData2($ObjectId, $Position, $Icon="")
        {
            $ObjectData = IPS_GetObject ($ObjectId);
            $ObjectPath = IPS_GetLocation($ObjectId);
            if ($ObjectData['ObjectPosition'] <> $Position and $Position!==false) {
                //Debug ("Set ObjectPosition='$Position' for Object='$ObjectPath' ");
                IPS_SetPosition($ObjectId, $Position);
            }
            if ($ObjectData['ObjectIcon'] <> $Icon and $Icon!==false) {
                //Debug ("Set ObjectIcon='$Icon' for Object='$ObjectPath' ");
                IPS_SetIcon($ObjectId, $Icon);
            }

        }

    /*****************************************************************
     * verwendet in installComponentFull
     * Parameter
     *  rpc         der rpc für den Server
     *  id          OID der Kategorie
     *  name        Name
     *  struktur    array der Server Struktur, childrens der id
     *  type        steht für 0 Boolean 1 Integer 2 Float 3 String
     *
     * möglichst effiziente Routine gesucht, da rpc Zugriffe immer Zeit brauchen für Auf und Abbau des TCP
     * die Erzeugung der Struktur braucht lange, daher soll immer die Struktur mitübergeben werden
     *
     */
    function RPC_CreateVariableByName($rpc, $id, $name, $type, $struktur=array())
        {
        $result="";
        $size=sizeof($struktur);
        if ($size==0)
            {
            $children=$rpc->IPS_GetChildrenIDs($id);
            foreach ($children as $oid)
                {
                $struktur[$oid]=$rpc->IPS_GetName($oid);
                }		
            //echo "RPC_CreateVariableByName, nur wenn Struktur nicht übergeben wird neu ermitteln.\n";
            //echo "Struktur :\n";
            //print_r($struktur);
            }
        foreach ($struktur as $oid => $oname)
            {
            if ($name==$oname) {$result=$name;$vid=$oid;}
            //echo "Variable ".$name." bereits angelegt, keine weiteren Aktivitäten.\n";		
            }
        if ($result=="")
            {
            echo "Variable ".$name." auf Server neu erzeugen.\n";
            $vid = $rpc->IPS_CreateVariable($type);
            $rpc->IPS_SetParent($vid, $id);
            $rpc->IPS_SetName($vid, $name);
            $rpc->IPS_SetInfo($vid, "this variable was created by script RPC_CreateVariableByName, from Server ".IPS_GetName(0).".");
            }
        //echo "Fertig mit ".$vid."\n";
        return $vid;
        }

    /******************************************************************/

    function RPC_CreateCategoryByName($rpc, $id, $name)
        {

        /* erzeugt eine Category am Remote Server */

        $result="";
        $struktur=$rpc->IPS_GetChildrenIDs($id);
        foreach ($struktur as $category)
        {
        $oname=$rpc->IPS_GetName($category);
        //echo str_pad($oname,20)." ".$category."\n";
        if ($name==$oname) {$result=$name;$vid=$category;}
        }
        if ($result=="")
        {
        $vid = $rpc->IPS_CreateCategory();
        $rpc->IPS_SetParent($vid, $id);
        $rpc->IPS_SetName($vid, $name);
        $rpc->IPS_SetInfo($vid, "this category was created by script. ");
        }
        return $vid;
        }

    /******************************************************************/

    function RPC_CreateVariableField($Homematic, $keyword, $profile,$startexec=0)
        {

        IPSUtils_Include ("EvaluateVariables_ROID.inc.php","IPSLibrary::app::modules::RemoteAccess");
        $remServer=ROID_List();
        if ($startexec==0) {$startexec=microtime(true);}
        foreach ($Homematic as $Key)
            {
            /* alle Feuchtigkeits oder Temperaturwerte ausgeben */
            if (isset($Key["COID"][$keyword])==true)
                {
                $oid=(integer)$Key["COID"][$keyword]["OID"];
                $variabletyp=IPS_GetVariable($oid);
                if ($variabletyp["VariableProfile"]!="")
                    {
                    echo str_pad($Key["Name"],30)." = ".GetValueFormatted($oid)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")       ".number_format((microtime(true)-$startexec),2)." Sekunden\n";
                    }
                else
                    {
                    echo str_pad($Key["Name"],30)." = ".GetValue($oid)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")       ".number_format((microtime(true)-$startexec),2)." Sekunden\n";
                    }
                $parameter="";
                foreach ($remServer as $Name => $Server)
                    {
                    $rpc = new JSONRPC($Server["Adresse"]);
                    if ($keyword=="TEMPERATURE")
                        {
                        $result=RPC_CreateVariableByName($rpc, (integer)$Server[$profile], $Key["Name"], 2);
                        }
                    else
                        {
                        $result=RPC_CreateVariableByName($rpc, (integer)$Server[$profile], $Key["Name"], 1);
                        }
                    $rpc->IPS_SetVariableCustomProfile($result,$profile);
                    $rpc->AC_SetLoggingStatus((integer)$Server["ArchiveHandler"],$result,true);
                    $rpc->AC_SetAggregationType((integer)$Server["ArchiveHandler"],$result,0);
                    $rpc->IPS_ApplyChanges((integer)$Server["ArchiveHandler"]);				//print_r($result);
                    $parameter.=$Name.":".$result.";";
                    }
                $messageHandler = new IPSMessageHandler();
                $messageHandler->CreateEvents(); /* * Erzeugt anhand der Konfiguration alle Events */
                $messageHandler->CreateEvent($oid,"OnChange");  /* reicht nicht aus, wird für HandleEvent nicht angelegt */
                if ($keyword=="TEMPERATURE")
                    {
                    $messageHandler->RegisterEvent($oid,"OnChange",'IPSComponentSensor_Temperatur,'.$parameter,'IPSModuleSensor_Temperatur,1,2,3');
                    }
                else
                    {
                    $messageHandler->RegisterEvent($oid,"OnChange",'IPSComponentSensor_Feuchtigkeit,'.$parameter,'IPSModuleSensor_Feuchtigkeit,1,2,3');
                    }
                }
            }
        }

    /* RemoteAccessServerTable, benötigt das Module RemoteAccess
    *
    * wandelt die Liste der remoteAccess server in RemoteAccess_GetServerConfig in eine bessere Tabelle um und hängt den aktuellen Status zur Erreichbarkeit in die Tabelle ein
    * der Status wird alle 60 Minuten von operationCenter ermittelt. Wenn Modul nicht geladen wurde wird einfach true angenommen
    * vergleiche Funktion in RemoteAccess Library
    * 
    * wenn Modul OperationCenter vorhanden gibt es auch eine Uptime
    *
    * nur hier wird auch Alexa berücksichtigt
    *
    *****************************************************************************/

    function RemoteAccessServerTable($mode=1,$debug=false)
        {
        $RemoteServer = array();    
        $moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
        $result=$moduleManager->GetInstalledModules();
        if (isset ($result["RemoteAccess"]))
            {
            IPSUtils_Include ("RemoteAccess_Configuration.inc.php","IPSLibrary::config::modules::RemoteAccess");	
            $remServer    = RemoteAccess_GetServerConfig();     /* es werden alle Server abgefragt, im STATUS und LOGGING steht wie damit umzugehen ist */
            if (isset ($result["OperationCenter"]))
                {
                if ($debug)  
                    {
                    echo "RemoteAccessServerTable aufgerufen, Modul RemoteAccess und OperationCenter sind installiert.\n"; 
                    echo "    check RemoteAccess_GetServerConfig() in RemoteAccess_Configuration.inc.php.\n";
                    }
                $moduleManager_DM = new IPSModuleManager('OperationCenter');     /*   <--- change here */
                $CategoryIdData   = $moduleManager_DM->GetModuleCategoryID('data');
                $Access_categoryId=@IPS_GetObjectIDByName("AccessServer",$CategoryIdData);
                }
            else $Access_categoryId=false;
            //$remServer=RemoteAccess_GetConfiguration();
            //foreach ($remServer as $Name => $UrlAddress)
            foreach ($remServer as $Name => $Server)
                {
                if (isset($Server["LOGGING"])===false) $Server["LOGGING"]="DISABED";                // wenns nicht definiert ist, default is disabled
                $UrlAddress=$Server["ADRESSE"];                                                         // das ist die RPC Adresse
                if ($debug) echo "   Server Name ".str_pad($Name,20)." : ".str_pad($UrlAddress,100);
                if ( (isset($Server["STATUS"])===true) and (isset($Server["LOGGING"])===true) )                         // beides muss definiert sein
                    {                    
                    if ( ( ($mode==1) && (strtoupper($Server["STATUS"])=="ACTIVE") and (strtoupper($Server["LOGGING"])=="ENABLED") ) ||
                            ($mode==0) ||
                            ( ($mode==2) && (strtoupper($Server["STATUS"])=="ACTIVE") ) )
                        {
                        if (isset($Server["HOOK"]))	$RemoteServer[$Name]["Webhook"]=$Server["HOOK"];			
                        else
                            {
                            $parsed = parse_url($UrlAddress);           //     [scheme] => http ,    [host] => wolfgangjoebstlbks.synology.me,     [port] => 3778,     [user] => wolfgangjoebstl@yahoo.com ,     [pass] => Cloudg0606 ,     [path] => /api/
                            $RemoteServer[$Name]["Webhook"]=$parsed["scheme"].'://'.$parsed["host"];
                            if (isset($parsed["port"])) $RemoteServer[$Name]["Webhook"].=":".$parsed["port"];
                            $RemoteServer[$Name]["Webhook"].="/webhook/";
                            }
                        $RemoteServer[$Name]["Url"]=$UrlAddress;
                        $RemoteServer[$Name]["Name"]=$Name;
                        if ($Access_categoryId)
                            {
                            $IPS_UpTimeID = CreateVariableByName($Access_categoryId, $Name."_IPS_UpTime", 1);
                            if (GetValue($IPS_UpTimeID)==0)
                                {
                                $RemoteServer[$Name]["Status"]=false;
                                if ($debug) echo "not available";
                                }
                            else
                                {
                                $RemoteServer[$Name]["Status"]=true;
                                if ($debug) echo "    available";
                                }
                            }
                        else $RemoteServer[$Name]["Status"]=true;
                        }
                    else { if ($debug) echo "STATUS and LOGGING do not fit to requirement fo Mode $mode : ACTIVE/ENABLED";    }
                    }
                else { if ($debug) echo "no STATUS or LOGGING config entry found"; }
                if ($debug) echo "\n"; 
                if (isset($Server["ALEXA"])===true ) $RemoteServer[$Name]["Alexa"] = $Server["ALEXA"];
                }
            }
        return($RemoteServer);
        }

    /*****************************************************************
    *
    * wandelt die Liste der remoteAccess_GetServerConfig  in das alte Format der tabelle RemoteAccess_GetConfiguration um
    * Neuer Name , damit alte Funktionen keine Fehlermeldung liefern 
    *
    *****************************************************************************/
    
    function RemoteAccess_GetConfigurationNew()
        {
        $RemoteServer=array();
        $remServer    = RemoteAccess_GetServerConfig();     /* es werden alle Server abgefragt, im STATUS und LOGGING steht wie damit umzugehen ist */
        foreach ($remServer as $Name => $Server)
            {
            $UrlAddress=$Server["ADRESSE"];
            if ( (strtoupper($Server["STATUS"])=="ACTIVE") and (strtoupper($Server["LOGGING"])=="ENABLED") )
                {				
                $RemoteServer[$Name]=$UrlAddress;
                }
            }	
        return($RemoteServer);
        }
        
    /******************************************************************/

    function ReadTemperaturWerte()
        {
        
        if (isset($installedModules["EvaluateHardware"])==true) 
            {
            IPSUtils_Include ("EvaluateHardware_include.inc.php","IPSLibrary::config::modules::EvaluateHardware");
            }
        //elseif (isset($installedModules["RemoteReadWrite"])==true) IPSUtils_Include ("EvaluateHardware.inc.php","IPSLibrary::app::modules::RemoteReadWrite");
        
        $alleTempWerte="";
        $Homematic = HomematicList();
        foreach ($Homematic as $Key)
            {
            /* alle Homematic Temperaturwerte ausgeben */
            if (isset($Key["COID"]["TEMPERATURE"])==true)
                {
                $oid=(integer)$Key["COID"]["TEMPERATURE"]["OID"];
                $alleTempWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                }
            }

        $FHT = FHTList();
        foreach ($FHT as $Key)
            {
            /* alle FHT Temperaturwerte ausgeben */
            if (isset($Key["COID"]["TemeratureVar"])==true)
            {
                $oid=(integer)$Key["COID"]["TemeratureVar"]["OID"];
                $alleTempWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                }
            }
        return ($alleTempWerte);
        }

    function ReadThermostatWerte()
        {
        $repository = 'https://raw.githubusercontent.com/brownson/IPSLibrary/Development/';
        $moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
        $installedModules = $moduleManager->VersionHandler()->GetInstalledModules();

        if (isset($installedModules["EvaluateHardware"])==true) 
            {
            IPSUtils_Include ("EvaluateHardware_include.inc.php","IPSLibrary::config::modules::EvaluateHardware");
            }
        //elseif (isset($installedModules["RemoteReadWrite"])==true) IPSUtils_Include ("EvaluateHardware.inc.php","IPSLibrary::app::modules::RemoteReadWrite");
        
        $alleWerte="";

        $Homematic = HomematicList();
        $FS20= FS20List();
        $FHT = FHTList();

        $pad=50;
        $alleWerte.="\n\nAktuelle Heizungswerte direkt aus den HW-Registern:\n\n";
        $varname="SET_TEMPERATURE";
        foreach ($Homematic as $Key)
            {
            /* Alle Homematic Stellwerte ausgeben */
            if ( (isset($Key["COID"][$varname])==true) && !(isset($Key["COID"]["VALVE_STATE"])==true) )
                {
                /* alle Stellwerte der Thermostate */
                //print_r($Key);

                $oid=(integer)$Key["COID"][$varname]["OID"];
                $variabletyp=IPS_GetVariable($oid);
                if ($variabletyp["VariableProfile"]!="")
                    {
                    $alleWerte.=str_pad($Key["Name"],$pad)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                    }
                else
                    {
                    $alleWerte.=str_pad($Key["Name"],$pad)." = ".str_pad(GetValue($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                    }
                }
            }

        $varname="SET_POINT_TEMPERATURE";
        foreach ($Homematic as $Key)
            {
            /* Alle Homematic Stellwerte ausgeben */
            if ( (isset($Key["COID"][$varname])==true) && !(isset($Key["COID"]["VALVE_STATE"])==true) )
                {
                /* alle Stellwerte der Thermostate */
                //print_r($Key);
                $oid=(integer)$Key["COID"][$varname]["OID"];
                $variabletyp=IPS_GetVariable($oid);
                if ($variabletyp["VariableProfile"]!="")
                    {
                    $alleWerte.=str_pad($Key["Name"],$pad)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                    }
                else
                    {
                    $alleWerte.=str_pad($Key["Name"],$pad)." = ".str_pad(GetValue($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                    }
                }
            }

        foreach ($FHT as $Key)
            {
            /* alle FHT Temperaturwerte ausgeben */
            if (isset($Key["COID"]["TargetTempVar"])==true)
            {
                $oid=(integer)$Key["COID"]["TargetTempVar"]["OID"];
                $alleWerte.=str_pad($Key["Name"],30)." = ".str_pad(GetValueFormatted($oid),30)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
                }
            }

        return ($alleWerte);
        }

    function ReadAktuatorWerte()
        {
        $repository = 'https://raw.githubusercontent.com/brownson/IPSLibrary/Development/';
        $moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
        $installedModules = $moduleManager->VersionHandler()->GetInstalledModules();
        if (isset($installedModules["EvaluateHardware"])==true) 
            {
            IPSUtils_Include ("EvaluateHardware_include.inc.php","IPSLibrary::config::modules::EvaluateHardware");
            }
        //elseif (isset($installedModules["RemoteReadWrite"])==true) IPSUtils_Include ("EvaluateHardware.inc.php","IPSLibrary::app::modules::RemoteReadWrite");
        $componentHandling=new ComponentHandling();

        $alleWerte="";
        $alleWerte.="\n\nAktuelle Heizungs-Aktuatorenwerte direkt aus den HW-Registern:\n\n";
        
        if (function_exists('HomematicList')) $alleWerte.=$componentHandling->getComponent(HomematicList(),"TYPE_ACTUATOR","String");
        if (function_exists('FHTList')) $alleWerte.=$componentHandling->getComponent(FHTList(),"TYPE_ACTUATOR","String");

        return ($alleWerte);
        }


    /******************************************************************/

    function startexec($mode="ms")
        {
        $time=hrtime(true);
        switch ($mode)
            {
            case "ms":
                $time=$time/1000000;
                break;
            case "us":
                $time=$time/1000;
                break;
            case "s":
                $time=$time/1000000000;
                break;
            default:
                break;
            }
        return ($time);
        }

    /* gibt wenn default die Zeit in Sekunden an basierend auf der Unix Zeit
     * wenn ein Parameter verwendet wird wird anstelle von microtime hrtime verwendet, Zeit vom Systemstart in Nanosekunden
     */

    function exectime($startexec,$mode=false)
        {
        $time=hrtime(true);
        switch ($mode)
            {
            case "ms":
                return (round($time/1000000-$startexec,0));
                break;
            case "us":
                return (round($time/1000-$startexec,0));
                break;
            case "s":
                return (round($time/1000000000-$startexec,3));
                break;
            default:
                return (number_format((microtime(true)-$startexec),2));
                break;
            }        
        }

    /*****************************************************************
     *
     * hilfreiche Funktion wird in Stromheizung verwendet
     * findet einen Variablennamen name an verschiedenen Orten Id, es wird ein GetChildrens auf dieser Kategorie gemacht und der Name abgeglichen
     *      switchCategoryId        kann array of IDs oder eine Id sein
     * wenn false wird die 
     *      groupCategory           geprüft und dann die Programs Kategorie geprüft
     *      categoryIdPrograms
     *
     *
     */

    function getVariableId($name, $switchCategoryId, $groupCategoryId=false, $categoryIdPrograms=false,$debug=false) 
        {
        if (is_array($switchCategoryId))
            {
            if ($debug) echo "getVariableId, check Children for $name in one of these categries ".json_encode($switchCategoryId)."\n";
            foreach ($switchCategoryId as $categoryId)
                {
                $childrenIds = IPS_GetChildrenIDs($categoryId);
                foreach ($childrenIds as $childId) 
                    {
                    if (IPS_GetName($childId)==$name) 
                        {
                        return $childId;
                        }
                    }
                }
            }
        elseif ($switchCategoryId !== false)
            {
            if ($debug) echo "getVariableId, check Children for $name in the category $switchCategoryId :\n    ";
            $childrenIds = IPS_GetChildrenIDs($switchCategoryId);
            foreach ($childrenIds as $childId) 
                {
                //if ($debug) echo IPS_GetName($childId)."  ";
                if (IPS_GetName($childId)==$name) 
                    {
                    return $childId;
                    }
                }
            }
        // Wenn Switch nicht erfolgreich in Gruppe weitersuchen
        if ($groupCategoryId !== false)
            {
            $childrenIds = IPS_GetChildrenIDs($groupCategoryId);
            foreach ($childrenIds as $childId) 
                {
                if (IPS_GetName($childId)==$name) 
                    {
                    return $childId;
                    }
                }
            }
        
        // Wenn Switch und Gruppe nicht erfolgreich in Program weitersuchen
        if ($categoryIdPrograms !== false)
            {
            $childrenIds = IPS_GetChildrenIDs($categoryIdPrograms);
            foreach ($childrenIds as $childId) 
                {
                if (IPS_GetName($childId)==$name) 
                    {
                    return $childId;
                    }
                }
            }
        // immer noch nichts gefunden
        //trigger_error("getVariableId: '$name' could NOT be found in 'Switches' and 'Groups'");
        echo "getVariableId: '$name' could NOT be found in 'Switches' and 'Groups'\n";
        return (false);
        }

/***************************************************************************************************************************
 *
 * versammelt Operationen rund um die Bearbeitung von Profile
 * synchronize profiles between nodes (rpc)
 *
 *  GetVariableProfile                  IPS_GetVariableProfile
 *  VariableProfileExists               IPS_VariableProfileExists
 *  CreateVariableProfile               Fehlermeldung wenn Typ nicht übereinstimmt
 *  SetVariableProfileIcon
 *  SetVariableProfileDigits
 *  SetVariableProfileText
 *  SetVariableProfileValues
 *  GetVariableProfileAssociations      siehe oben, nimmt nur Associations
 *  SetVariableProfileAssociation
 *  UpdateVariableProfileAssociations
 *  DeleteVariableProfileAssociation
 *  createKnownProfilesByName           bekannte neue persönliche Profile
 *  synchronizeProfiles
 *  compareProfiles
 *
 */

class profileOps
    {

    var $rpc;               // rpc für remote server, wenn server nicht local
    protected $debug;       // zusaetzliches Debug

    function __construct($server="local",$debug=false)
        {
        if (strtoupper($server) != "LOCAL") 
            {
            $this->rpc = new JSONRPC($server);
            }
        else $this->rpc=false;
        $this->debug = $debug;
        }

    /* profileOps::GetVariableProfile
     * Profile lokal oder Remote auslesen, das config array auslesen
     */
    function GetVariableProfile($pname)
        {
        if ($this->rpc) $profile=$this->rpc->IPS_GetVariableProfile ($pname);
        else $profile=IPS_GetVariableProfile ($pname);
        return ($profile);
        }

    /* VariableProfileExists
     * Profile lokal oder Remote auslesen, das config array auslesen
     */
    function VariableProfileExists($pname)
        {
        if ($this->rpc) return $this->rpc->IPS_VariableProfileExists($pname);
        else return IPS_VariableProfileExists($pname);
        }

    /* CreateVariableProfile
     * Profil Befehle die gleich sind für Lokal und Remote Server, werden weiter unten und in Remote Access class gebraucht.
     * Ziel ist einheitliche eigene Profile zu schaffen, die immer vorhanden sind
     * $rpc ist entweder eine class oder false
     *
     */
    function CreateVariableProfile($pname, $type)
        {
        if ($this->VariableProfileExists($pname))
            {
            $targetTyp=$this->GetVariableProfile($pname)["ProfileType"];
            if ($targetTyp != $type)
                {
                echo "profileOps::CreateVariableProfile,Profile has different type, requested $type, existing $targetTyp.\n";
                return (false);
                }
            }
        else 
            {
            if ($this->rpc) $this->rpc->IPS_CreateVariableProfile ($pname, $type);
            else IPS_CreateVariableProfile ($pname, $type);                                             // wird immer erstellt, es könnte sich ja auch der Typ geändert haben
            }
        }


    function SetVariableProfileIcon($pname, $icon)
        {
        if ($this->rpc) $this->rpc->IPS_SetVariableProfileIcon ($pname, $icon);
        else IPS_SetVariableProfileIcon ($pname, $icon);
        }

    function SetVariableProfileDigits($pname, $digits)
        {
        if ($this->rpc) $this->rpc->IPS_SetVariableProfileDigits ($pname, $digits);
        else IPS_SetVariableProfileDigits ($pname, $digits);
        }

    function SetVariableProfileText($pname, $prefix, $suffix)
        {
        if ($this->rpc) $this->rpc->IPS_SetVariableProfileText ($pname, $prefix,$suffix);
        else IPS_SetVariableProfileText ($pname, $prefix,$suffix);
        }

    function SetVariableProfileValues($pname, $minValue, $maxValue, $stepSize)
        {
        if ($this->rpc) $this->rpc->IPS_SetVariableProfileValues ($pname, $minValue,$maxValue,$stepSize);
        else IPS_SetVariableProfileValues ($pname, $minValue,$maxValue,$stepSize);
        }

    /* GetVariableProfileAssociations 
     * Profile Associations lokal oder Remote auslesen
     */
    function GetVariableProfileAssociations($pname)
        {
        $profile=$this->GetVariableProfile ($pname);
        return ($profile["Associations"]);
        }

    /* SetVariableProfileAssociation
     * Profile Associations lokal oder Remote schreiben
     */
    function SetVariableProfileAssociation($pname,$pos,$name,$icon,$color)
        {
        if ($this->rpc) $status=$this->rpc->IPS_SetVariableProfileAssociation ($pname, $pos, $name, $icon, $color);
        else $status=IPS_SetVariableProfileAssociation ($pname, $pos,  $name, $icon, $color); 
        return ($status);
        }

    /* profileOps::UpdateVariableProfileAssociations
     * Update Profile Associations lokal oder Remote
     */
    function UpdateVariableProfileAssociations($pname, $profile=array())
        {
        $profileOld=$this->GetVariableProfile ($pname)["Associations"];
        $count = sizeof($profile);
        $countOld = sizeof($profileOld);
        if ( ($countOld > $count) && ($count>0) )  
            {
            if ($this->debug) echo "Delete some Profile ( $countOld > $count )\n";
            foreach ($profileOld as $num => $assoc)
                {
                if ($num>($count-1)) 
                    {
                    if ($this->debug) echo "Delete Profile Association $num mit Wert ".$assoc["Value"].".\n";
                    //print_r($assoc);
                    //$this->DeleteVariableProfileAssociation($pname, $num);                  // ist num die vierte Instanz oder das Profil 6
                    $this->DeleteVariableProfileAssociation($pname, $assoc["Value"]);
                    }
                elseif ($this->debug) echo "Keep   Profile Association $num.\n";
                }
            }
        foreach ($profile as $num => $assoc)
            {
            $this->SetVariableProfileAssociation($pname,$assoc["Value"],$assoc["Name"],$assoc["Icon"],$assoc["Color"]);
            }
        }

    /* profileOps::DeleteVariableProfileAssociation
     * Delete Profile Association Position pos lokal oder Remote
     * set    IPS_SetVariableProfileAssociation (string $ProfileName, variant $Value, string $Name, string $Icon, int $Color) 
     * delete IPS_SetVariableProfileAssociation (string $ProfileName, variant $Value, "", "", -1);
     *
     * link: en/service/documentation/components/visualizations/object-presentation/ text: Object presentation 
     */
    function DeleteVariableProfileAssociation($pname, $pos)
        {
        if ($this->rpc) $status=$this->rpc->IPS_SetVariableProfileAssociation ($pname, $pos, "", "", -1);
        else $status=IPS_SetVariableProfileAssociation ($pname, $pos, "", "", -1); 
        return ($status);
        }

    /* profileOps::createKnownProfilesByName , Aufruf von synchronizeProfiles in zB CustomComponent_Installation verwendet
     * alle Profile manuell erzeugen, geht auch lokal oder remote, entscheidet ob ein Servername mitgegeben wir
     * die Profile haben alle vorgegebene Namen und werden hier zentral ausschliesslich nach dem erkannten Namen erzeugt
     *
     *      Temperatur            °C
     *      TemperaturSet          °C
     *      Humidity
     *      Switch
     *      Contact
     *      Window
     *      PowerLockBefehl
     *      PowerLockStatus
     *      Button
     *      Motion      
     *      Pressure
     *      CO2
     *      mode.HM
     *      Rainfall
     *
     *
     */

	function createKnownProfilesByName($pname,$debug=false)
        {
        if ($debug)
            {
            echo "      profileOps::createKnownProfilesByName, Profil ".$pname." existiert nicht, oder Aufforderung zum update. ";
            if ($this->rpc) echo "Durchführung remote für Server ".$this->rpc."\n";
            else echo "Durchführung lokal.\n";
            }
        switch ($pname)
            {
            case "Temperatur":
                $this->CreateVariableProfile($pname, 2);
                $this->SetVariableProfileDigits($pname, 2); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'',' °C');
                break;
            case "TemperaturSet":
                $this->CreateVariableProfile($pname, 2);
                $this->SetVariableProfileIcon ($pname, "Temperature");
                $this->SetVariableProfileText($pname,'',' °C');
                $this->SetVariableProfileDigits($pname, 1); // PName, Nachkommastellen
                $this->SetVariableProfileValues ($pname, 6, 30, 0.5 );	// eingeschraenkte Werte von 6 bis 30 mit Abstand 0,5					
                break;
            case "Humidity";
                $this->CreateVariableProfile($pname, 2);
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'',' %');
                break;
            case "Switch";
                $this->CreateVariableProfile($pname, 0);
                $this->SetVariableProfileAssociation($pname, 0, "Aus","",0xff0000);   /*  Rot */
                $this->SetVariableProfileAssociation($pname, 1, "Ein","",0x00ff00);     /* Grün */
                break;
            case "Contact";
                $this->CreateVariableProfile($pname, 0);
                $this->SetVariableProfileIcon ($pname, "Alert");
                $this->SetVariableProfileText ($pname, "","");
                $this->SetVariableProfileValues ($pname, 0,1,0);
                $this->SetVariableProfileDigits ($pname, 0);                    
                $this->SetVariableProfileAssociation($pname, 0, "Geschlossen","" , -1);
                $this->SetVariableProfileAssociation($pname, 1, "Geöffnet", "", 65280);                    
                break;
            case "Window";
                $this->CreateVariableProfile($pname, 1);
                $this->SetVariableProfileIcon ($pname, "Window");
                $this->SetVariableProfileText ($pname, "","");
                $this->SetVariableProfileValues ($pname, 0,2,0);
                $this->SetVariableProfileDigits ($pname, 0);                    
                $this->SetVariableProfileAssociation($pname, 0, "Geschlossen","" , -1);
                $this->SetVariableProfileAssociation($pname, 1, "Gekippt", "", 255);
                $this->SetVariableProfileAssociation($pname, 2, "Geöffnet", "", 65280);                    
                break;
            case "PowerLockBefehl";
                $this->CreateVariableProfile($pname, 1);
                $this->SetVariableProfileIcon ($pname, "PowerLockStatus");
                $this->SetVariableProfileText ($pname, "","");
                $this->SetVariableProfileValues ($pname, 0,2,0);
                $this->SetVariableProfileDigits ($pname, 0);                    
                $this->SetVariableProfileAssociation($pname, 0, "Verriegeln","" , -1);
                $this->SetVariableProfileAssociation($pname, 1, "Entriegeln", "", 255);
                $this->SetVariableProfileAssociation($pname, 2, "Öffnen", "", 65280);                    
                break;
            case "PowerLockStatus";
                $this->CreateVariableProfile($pname, 1);
                $this->SetVariableProfileIcon ($pname, "PowerLockStatus");
                $this->SetVariableProfileText ($pname, "","");
                $this->SetVariableProfileValues ($pname, 0,2,0);
                $this->SetVariableProfileDigits ($pname, 0);                    
                $this->SetVariableProfileAssociation($pname, 0, "Schloss verriegelt","" , -1);
                $this->SetVariableProfileAssociation($pname, 1, "Schloss entriegelt", "", 255);
                $this->SetVariableProfileAssociation($pname, 2, "Tür offen", "", 65280);                    
                break;
            case "Button";
                $this->CreateVariableProfile($pname, 0);
                $this->SetVariableProfileAssociation($pname, 0, "Ja","",0xffffff);
                $this->SetVariableProfileAssociation($pname, 1, "Nein","",0xffffff);
                break;
            case "Motion";
                $this->CreateVariableProfile($pname, 0);
                $this->SetVariableProfileAssociation($pname, 0, "Ruhe","",0xffffff);
                $this->SetVariableProfileAssociation($pname, 1, "Bewegung","",0xffffff);
                break;
            case "Pressure";
                $this->CreateVariableProfile($pname, 2);
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'',' mbar');
                $this->SetVariableProfileIcon($pname,"Gauge");
                break;      
            case "CO2";
                $this->CreateVariableProfile($pname, 1);
                $this->SetVariableProfileText($pname,'',' ppm');
                $this->SetVariableProfileIcon($pname,"Gauge");
                $this->SetVariableProfileValues ($pname, 250, 2000, 0);
                break;                                    
            case "mode.HM";
                $this->CreateVariableProfile($pname, 1);
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 5, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Automatisch", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, 1, "Manuell", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 2, "Profil1", "", 0x1ef127); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 3, "Profil2", "", 0x1ef127); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 4, "Profil3", "", 0x1ef127); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 5, "Urlaub", "", 0x5e2187); //P-Name, Value, Assotiation, Icon, Color
                break;		
            case "Rainfall":
                $this->CreateVariableProfile($pname, 2);
                $this->SetVariableProfileIcon ($pname, "Rainfall");
                $this->SetVariableProfileText ($pname, ""," mm");
                //IPS_SetVariableProfileValues ($pname, 0,0,0);
                $this->SetVariableProfileDigits ($tpname, 1);			
                break;
            case "Euro":
        		$this->CreateVariableProfile($pname, 2); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
		        $this->SetVariableProfileDigits($pname, 2); // PName, Nachkommastellen
		        $this->SetVariableProfileText($pname,'','Euro');
                break;
            case "MByte":
        		$this->CreateVariableProfile($pname, 2); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
		        $this->SetVariableProfileDigits($pname, 2); // PName, Nachkommastellen
		        $this->SetVariableProfileText($pname,'',' MByte');
                break;
	        case "AusEinAuto":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 2, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Aus", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, 1, "Ein", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 2, "Auto", "", 0x1ef127); //P-Name, Value, Assotiation, Icon, Color
                break;
	        case "AusEin":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 1, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Aus", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, 1, "Ein", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                break;
	        case "AusEin-Boolean":
                $this->CreateVariableProfile($pname, 0); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 1, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, false, "Aus", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, true, "Ein", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                break;
	        case "InActive":
                $this->CreateVariableProfile($pname, 0); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 1, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, false, "Inactive", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, true, "Active", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                break;                
	        case "NeinJa":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 1, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Nein", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, 1, "Ja", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                break;
	        case "Null":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 0, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Null", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                break;
	        case "SchlafenAufwachenMunter":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 2, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Schlafen", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, 1, "Aufwachen", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 2, "Munter", "", 0x1ef127); //P-Name, Value, Assotiation, Icon, Color
                break;
	        case "AusEinAutoP1P2P3P4":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 6, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, 0, "Aus", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, 1, "Ein", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 2, "Auto", "", 0x615c6e); //P-Name, Value, Assotiation, Icon, Color             
                $this->SetVariableProfileAssociation($pname, 3, "Profil 1", "", 0x1ef127); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 4, "Profil 2", "", 0x3ec127); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 5, "Profil 3", "", 0x5ea147); //P-Name, Value, Assotiation, Icon, Color
                $this->SetVariableProfileAssociation($pname, 6, "Profil 4", "", 0x7ea167); //P-Name, Value, Assotiation, Icon, Color
                break;
            case "Minuten":
                $this->CreateVariableProfile($pname, 1); /* PName, Typ 0 Boolean 1 Integer 2 Float 3 String */
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'','Min');
                break;
            case "Zaehlt":
                $this->CreateVariableProfile($pname, 0); 
                $this->SetVariableProfileDigits($pname, 0); // PName, Nachkommastellen
                $this->SetVariableProfileValues($pname, 0, 1, 1); //PName, Minimal, Maximal, Schrittweite
                $this->SetVariableProfileAssociation($pname, false, "Idle", "", 0x481ef1); //P-Name, Value, Assotiation, Icon, Color=grau
                $this->SetVariableProfileAssociation($pname, true, "Active", "", 0xf13c1e); //P-Name, Value, Assotiation, Icon, Color
                break;
            case "kWh":
                $this->CreateVariableProfile($pname, 2); 
                $this->SetVariableProfileDigits($pname, 2); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'','kWh');
                break;
            case "Wh":
                $this->CreateVariableProfile($pname, 2); 
                $this->SetVariableProfileDigits($pname, 2); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'','Wh');
                break;
            case "kW":
                $this->CreateVariableProfile($pname, 2); 
                $this->SetVariableProfileDigits($pname, 2); // PName, Nachkommastellen
                $this->SetVariableProfileText($pname,'','kW');
                break;
            default:
                echo "      profileOps::createKnownProfilesByName, Profil ".$pname." existiert nicht, oder Aufforderung zum update. ";
                break;
            }
        }


    /* profileOps::synchronizeProfiles, in zB CustomComponent_Installation verwendet
     * die vollautomatische Function zum synchronisieren von Profilen, lokal oder remote 
     * wenn ein Profil aus Defaultwerten erzeugt werden soll (new) wird createKnownProfilesByName aufgerufen
     * verwendet in CustomComponents
     *
     *      server      ist der Remote Server, kann auch Local/false annehmen
     *      profilname  ist ein Array [pname => masterName]
     *                  pname ist das neue Profil das auf Basis von masterName angelegt werden soll
     *                  masterName kann new, update oder ein bekannter Profilname sein
     *  Beispiel:
     *     
     	$profilname     = array("Temperatur"=>"new",
                                "TemperaturSet"=>"new",
                                "Humidity"=>"new",
                                "Switch"=>"new",
                                "Button"=>"new",
                                "Contact"=>"new",
                                "Motion"=>"new",
                                "Pressure"=>"Netatmo.Pressure",
                                "CO2"=>"Netatmo.CO2",
                                "mode.HM"=>"new");
     *
     */

    function synchronizeProfiles($profilname,$debug=false)
        {
        if ($debug) echo "profileOps::synchronizeProfiles aufgerufen für folgende Profile: ".json_encode($profilname)."\n";
        foreach ($profilname as $pname => $masterName)
            {
            if (( ($this->VariableProfileExists($pname) == false) && ($masterName=="new") ) || ($masterName=="update") )
                {
                if ($debug) 
                    {
                    if ( ($this->VariableProfileExists($pname) == false) && ($masterName=="new") ) echo "   Profil $pname existiert nicht und Aufforderung zum neu anlegen.\n";
                    else echo "   Profil $pname update.\n";
                    }
                $this->createKnownProfilesByName($pname,$debug);               //lokal
                }
            elseif ($masterName == "new") echo "   Profil ".$pname." existiert bereits, nichts weiter machen.\n";          // wenn das Profil existiert kommt man hier vorbei
            elseif (IPS_VariableProfileExists($masterName) == false)            
                {
                if ($this->VariableProfileExists($pname)) 
                    {
                    $target=IPS_GetVariableProfile ($pname);
                    $master=array();
                    $masterName="new";                              // nicht vorhanden braucht auch einen Namen
                    $targetName=$target["ProfileName"];
                    $this->compareProfiles($master, $target,$masterName,$targetName,$debug);      // nur die lokalen Profile anpassem, geht auch Remote
                    }
                else 
                    {
                    if ($debug) echo "Zu übernehmendes Profil $masterName existiert nicht, anstelle vorbereitetes default Profil nehmen.\n";
                    $this->createKnownProfilesByName($pname);
                    }
                }
            else    
                {
                if ($this->VariableProfileExists($pname) == false) 
                    {
                    if ($debug) echo "Profil $pname existiert noch nicht und erhält Aufruf zum Synchronisieren mit einem vorhandenen Profil namens $masterName.\n";
                    $targetName=$pname;
                    $target=array();
                    }
                else
                    {
                    if ($debug) echo "   Profil ".$pname." existiert bereits und erhält Aufruf zum Synchronisieren mit einem vorhandenen Profil namens $masterName.\n";  
                    $target=$this->GetVariableProfile ($pname);                            // pname wird synchronisiert oder upgedatet
                    $targetName=$target["ProfileName"];
                    }

                $master=IPS_GetVariableProfile ($masterName);                       // mastername ist die Quelle zum Synchronisieren
                $masterName=$master["ProfileName"];         // sonst nicht rekursiv möglich
                $this->compareProfiles($master, $target,$masterName,$targetName,$debug);      // nur die lokalen Profile anpassem, geht auch Remote, false kein demo mode 
                }
            } 
        }

    /* Anlegen und Synchronisieren von Profilen, Aufruf geht auch rekursiv
     * soll auch gleich Remote gehen
     * verwendet in CustomComponent und RemoteAccess und hier in synchronize Profiles
     *
     *  server      Remote Server oder Local/false, damit wird rpc false, sonst der Server Zugriffsname
     *  master      kann auch ein leeres array sien
     *
     */

    function compareProfiles($master,$target,$masterName,$targetName, $debug=false)
        {
        if ($debug) echo "compareProfiles aufgerufen.\n";
        $prefix=true; $minvalue=true;
        foreach ($master as $index => $entry)           // kann ach ein leeres array sein, dann wird hier übersprungen und nix gemacht
            {
            if (is_array($master[$index])) 
                {
                switch ($index)
                    {
                    case "Associations":
                        if ( (isset($target[$index])) === false) 
                            {
                            $target[$index]=array();
                            echo "$index ist ein Array. Im Target neu anlegen. ".sizeof($master[$index])." != ".sizeof($target[$index])."\n";
                            }
                        if ( (sizeof($master[$index])) != (sizeof($target[$index])) ) 
                            {
                            if (sizeof($target[$index])==0)
                                {
                                //echo "Associations im Target neu anlegen.\n";
                                //print_r($master[$index]);
                                foreach ($master[$index] as $entry)
                                    {
                                    $this->SetVariableProfileAssociation($targetName, $entry["Value"], $entry["Name"], $entry["Icon"], $entry["Color"]);
                                    }
                                }
                            else echo "Associations nicht gleich gross\n";
                            }
                        break;
                    default:
                        echo "sub array $index\n";
                        if (isset($target[$index])) $this->compareProfiles($master[$index], $target[$index],$masterName,$targetName, $debug);
                        else echo "Target Index not available\n";
                        break;
                    }
                }
            elseif ( ((isset($target[$index])) === false) || ( (isset($target[$index])) && ($master[$index] != $target[$index]) ))      //entweder gibts den target Index gar nicht oder er ist nicht gleich dem master
                {
                if ( (isset($target["ProfileType"])) === false)
                    {
                    //echo "$index: Profil noch nicht vorhanden. Als ersten Befehl CreateVariableProfil durchführen.\n";
                    $this->CreateVariableProfile($targetName, $master["ProfileType"]);
                    $target["ProfileName"]=$targetName;
                    $target["ProfileType"]=$master["ProfileType"];   
                    }
                switch ($index)
                    {
                    case "ProfileName":
                    case "ProfileType":
                        //echo "Variable bereits mit $targetName und Typ ".$master["ProfileType"]." erstellt.\n";
                        break;
                    case "MinValue":
                    case "MaxValue":
                    case "StepSize":
                        if ($minvalue)
                            {
                            $this->SetVariableProfileValues($targetName, $master["MinValue"], $master["MaxValue"], $master["StepSize"]);
                            $minvalue=false;
                            }
                        break;
                    case "Digits":
                        $this->SetVariableProfileDigits($targetName, $master["Digits"]);
                        break;
                    case "Icon":
                        $this->SetVariableProfileIcon($targetName, $master["Icon"]);
                        break;
                    case "Prefix":
                    case "Suffix":
                        if ($prefix)
                            {
                            $this->SetVariableProfileText ($targetName, $master["Prefix"], $master["Suffix"]);
                            $prefix=false;
                            }
                        break;
                    default:
                        if (isset($target[$index])) echo "    ".str_pad($index,20)."  $master[$index]  $target[$index] \n";
                        else echo "    ".str_pad($index,20)."  $master[$index]  $targetName Index $index unknown \n";
                        break;
                    }
                }
            }
        }

    }

/***************************************************************************************************************************
 *
 * versammelt Operationen in einer Klasse die die Darstellung der Webfronts betrifft
 * 
 *  __construct                     gerade einmal zebtral debug aktivieren
 *  createActionProfileByName       erzeugt ein Profil für eine Zeile aus einzelnen Buttons die ein Script initieren, mit und ohne Selector, ohne ist kompakt
 *  getActionProfileByName
 *  createButtonProfileByName       erzeugt ein profil für einen einzelnen Button
 *  createSelectButtons             eine Reihe von Buttons anlegen, die untereinander ein Auswahlfeld ergeben
 *      setButtonColors                 set color of Button
 *      setSelectButtons                save Button Parameters as configuration in class for other functions
 *      setConfigButtons                save other default parameters for Button in class
 *  getSelectButtons
 *  selectButton
 *
 */

class webOps
    {

    var $pnames=array();
    protected $categoryId;

    // Default Values
    var $order=10;                                  // position of Buttons
    var $color       = 0x235643;                        // color of button
    var $colorSelect = 0x897654;                  // color of selected button
    var $modulName   = "";                      // Before Profilname to differ between modules

    // Navigation variables
    protected $variableTypeOffsetID,$variableTimeOffsetID,$variableTimeCount;
    protected $variablePeriodCountID,$variablePeriodYearID,$variablePeriodMonthID,$variablePeriodWeekID,$variablePeriodDayID,$variablePeriodHourID;
    protected $associationsWithIndex=array();


    var $debug=false;

    function __construct($debug=false)
        {
        $this->debug=$debug;
        if ($debug) echo "Aufruf class webOps\n";    
        }

    /* webOps::createActionProfileByName
     * SpezialProfile für Action Aufrufe aus dem Webfront, erzeugt eine Zeile aus einzelnen Buttons die ein Script initieren 
     *  pname ist der Name
     *  nameID ein Array aus einzelnen Einträgen
     *  style ist 1 wenn ein Selector mit der Auswahl von Defaultwerten aufgerufen werden kann
     * die Farbe wird automatisch bestimmt
     *
     * Beispielaufruf:
     *    $pname="DeviceTables";                                        // Profilname
     *    $nameID=["DeviceType","Rooms"];                               // Auswahlfelder
     *    $webOps->createActionProfileByName($pname,$nameID,0);         // erst das Profil, dann die Variable, 0 ohne Selektor
     *    $actionDeviceTableID          = CreateVariableByName($hardwareStatusCat,"ShowTablesBy", 1,$pname,"",1010,$scriptIdImproveDeviceDetection);                 
     *
     */
    function createActionProfileByName($pname,$nameIDs,$style=1,$colorSet=false,$debug=false)
        {
        // Farben für die Buttons annehmen, fehlende oder nicht zueinander passende Werte schätzen
        if (($colorSet===false) || (is_array($colorSet)==false))
            {
            $i=0;
            if ($colorSet===false) $colorSet=1040;
            $color=array();
            foreach ($nameIDs as $index => $name)
                {
                $color[$index] = ($colorSet+200*$i);
                $i++;       // sonst wird letzter Wert überschrieben
                }
            }
        else
            {
            $i=0; $colorStart=1040;
            foreach ($nameIDs as $index => $name)
                {
                if (isset($colorSet[$index])) $color[$index] = $colorSet[$index];
                else $color[$index] = $colorStart+=200*$i;
                $colorStart = $color[$index];
                $i++;       
                }
            }  
        // Profil erstellen      
        $create=false;
        $profileOps = new profileOps();                 //lokal
        $namecount=count($nameIDs);
        if (IPS_VariableProfileExists($pname) == false)
            {
            //Var-Profil existiert noch nicht, neu erstellen
            IPS_CreateVariableProfile($pname, 1);                           // PName, Typ 0 Boolean 1 Integer 2 Float 3 String 
            IPS_SetVariableProfileDigits($pname, 0);                        // PName, Nachkommastellen
            $create=true;
            }
        // Rest der Profilkonfiguration sicherheitshalber immer überarbeiten             
        if ($namecount>1) IPS_SetVariableProfileValues($pname, 0, ($namecount-1), $style);      //PName, Minimal, Maximal, Schrittweite
        $i=0;
        $profile=array();
        foreach ($nameIDs as $index => $name)
            {
            $profile[$i]=array("Value"=>$i,"Name"=>$name,"Icon"=>"","Color"=>$color[$index],);
            $i++;       // sonst wird letzter Wert überschrieben
            }
        $profileOps->UpdateVariableProfileAssociations($pname,$profile); 
        if ($debug)          
            {
            //print_r($profile);
            if ($create) echo "Aktions Profil ".$pname." erstellt.\n";
            else echo "Aktions Profil ".$pname." überarbeitet.\n";		
            }
        }

    /* webOps::
     * die umgekehrte Funktion, Profil analysieren, zuordnung Einzelbuttons aus dem Profil
     * wenn style false einfach das Association array mit Icon und Color ausgeben
     * wenn style true das Assciation array verkürzen auf Value=>Name verkuerzen
     */
    function getActionProfileByName($pname,$style=false)
        {
        $profileOps = new profileOps();                 //lokal
        if (IPS_VariableProfileExists($pname) == false) return (false);
        $associations = $profileOps->GetVariableProfileAssociations($pname);            
        if ($style===false) return($associations);
        else
            {
            $result=array();
            foreach ($associations as $index => $profil) 
                {
                //echo "  ".$index."  ".$profil["Value"]."  ".$profil["Name"]."\n";
                $result[$profil["Value"]]=$profil["Name"];
                }
            return ($result);
            }
        }


	/* webOps::createProfileAssociations
     * Anlegen eines Profils mit Associations, Kopie von CreateProfile_Associations aus dem IPSInstaller, siehe auch createActionProfileByName
	 *
	 * der Befehl legt ein Profile an und erzeugt für die übergebenen Werte Assoziationen
	 *
	 * @param string $Name Name des Profiles
	 * @param string $Associations[] Array mit Wert und Namens Zuordnungen
	 * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
	 * @param integer $Color[] Array mit Farbwerten im HTML Farbcode (z.b. 0x0000FF für Blau). Sonderfall: -1 für Transparent
	 * @param boolean $DeleteProfile Profile löschen und neu generieren
	 *
	 */
	function createProfileAssociations ($Name, $Associations, $Icon="", $Color=-1, $DeleteProfile=true) 
        {
		if ($DeleteProfile) {
			@IPS_DeleteVariableProfile($Name);
		}
		@IPS_CreateVariableProfile($Name, 1);
		IPS_SetVariableProfileText($Name, "", "");
		IPS_SetVariableProfileValues($Name, 0, 0, 0);
		IPS_SetVariableProfileDigits($Name, 0);
		IPS_SetVariableProfileIcon($Name, $Icon);
        $count=0;
        $associationWithIndex=array();
		foreach($Associations as $Idx => $IdxName) 
            {
            if (is_numeric($Idx)) $count=$Idx;
			if ($IdxName == "") 
                {
			    // Ignore
			    } 
            elseif (is_array($Color)) 
                {
				IPS_SetVariableProfileAssociation($Name, $count, $IdxName, "", $Color[$Idx]);
		        } 
            else 
                {
				IPS_SetVariableProfileAssociation($Name, $count, $IdxName, "", $Color);
			    }
            $associationWithIndex[$IdxName]=$count;
            $count++;
		    }
        return($associationWithIndex);
	    }


    /* webOps::createButtonProfileByName
     * SpezialProfile für Action Aufrufe aus dem Webfront 
     * verwendet von Guthabensteuerung, für einzelne Buttons zum Draufdrücken
     *      pname ist der Name des Button, der Link auf den Button sollte dann "" sein oder der Button Teil des Webfronts
     *      die Farbe wird optional übergeben
     *
     */

    function createButtonProfileByName($pname,$color=false)
        {
        if ($color===false) $color = $this->color;
        $create=false;
        $button=$pname;
        $pname = $this->modulName.$pname."Profil";
        if (IPS_VariableProfileExists($pname) == false)
            {
            //Var-Profil existiert noch nicht, neu erstellen
            IPS_CreateVariableProfile($pname, 1);                           // PName, Typ 0 Boolean 1 Integer 2 Float 3 String 
            IPS_SetVariableProfileDigits($pname, 0);                        // PName, Nachkommastellen
            $create=true;
            }
        // Rest der Profilkonfiguration sicherheitshalber immer überarbeiten             
        IPS_SetVariableProfileValues($pname, 0, 0, 0);      //PName, Minimal, Maximal, Schrittweite muss 0 sein für einen Button
        IPS_SetVariableProfileAssociation($pname, 0, $button, "", $color); //P-Name, Value, Assotiation, Icon, Color=grau
        if ($this->debug) 
            {
            if ($create) echo "Button $button mit Aktions Profil ".$pname." erstellt.\n";
            else echo "Button $button mit Aktions Profil ".$pname." überarbeitet.\n";	
            }
        return $pname;	
        }

    /* webOps::createSelectButtons
     * eine Reihe von Buttons anlegen, die untereinander ein Auswahlfeld ergeben  
     * pnames ist ein array
     * es braucht die categoryId und scriptId, werden auch in die class gespeichert
     *
     */

    function createSelectButtons($pnames,$categoryId, $scriptId, $debug=false)
        {
        if ($this->debug) echo "createSelectButtons(".json_encode($pnames).",$categoryId,$scriptId   \n";
        $this->setSelectButtons($pnames,$categoryId);           // auch in der class speichern
        $result=array();
        if ($debug || $this->debug) 
            {
            echo "createSelectButtons with following Names :\n";
            foreach ($pnames as $pname)
                {
                if (is_array($pname)) return (false);               // nur Name des Profiles erlaubt
                echo $pname." ";
                }
            echo "\n";
            }
        $order=$this->order;
        $id=0;
        foreach ($pnames as $pname)
            {
            $profilName         = $this->createButtonProfileByName($pname);
            $updateButtonID     = CreateVariableByName($categoryId,$pname, 1,$profilName,"",$order,$scriptId);           // button profile is Integer
            $result[$id]["ID"]     = $updateButtonID;           // button profile is Integer
            $result[$id]["NAME"]   = $pname; 
            $id++;
            $order += 10;
            }
        return ($result);
        }

    /* webOps::setButtonColors
     * set color of Button
     */

    function setButtonColors($color = 0x235643, $colorSelect = 0x897654)                  // color of button and selected button
        {
        $this->color       = $color;
        $this->colorSelect = $colorSelect;
        }

    /* webOps::setSelectButtons
     * save Button Parameters as configuration in class for other functions
     *
     */
    function setSelectButtons($pnames,$categoryId)
        {
        $this->pnames       = $pnames;
        $this->categoryId   = $categoryId;
        }

    /* webOps::setConfigButtons
     * save other default parameters for Button in class
     */
    function setConfigButtons($order=10,$modulName="")
        {
        if ($this->debug) echo "setConfigButtons($order,$modulName)   \n";
        $this->order       = $order;
        $this->modulName   = $modulName;
        }


    /* webOps::getSelectButtons
     * get the Button Id
     * needs pnames, categoryId stored in class by setSelectButtons used by createSelectButtons
     */
    function getSelectButtons($debug=false)
        {
        $result=array();
        if ($debug) 
            {
            echo "getSelectButtons with following Names :\n";
            foreach ($this->pnames as $pname)
                {
                echo $pname." ";
                }
            echo "\n";
            echo "Button Data is stored here : ".$this->categoryId."\n";
            }
        $id=0;
        foreach ($this->pnames as $pname)
            {
            $oid=@IPS_GetObjectIdByName($pname,$this->categoryId);           // button profile is Integer
            if ($oid===false) 
                {
                echo "     $pname in ".$this->categoryId." ".IPS_GetName($this->categoryId)." not found.\n";
                continue;
                }
            $result[$id]["ID"]     = $oid;           // button profile is Integer
            $result[$id]["NAME"]   = $pname; 
            $id++;
            }
        return ($result);
        }

    /* webOps::selectButton
     * select the Button Id
     * verändert in der Profildarstellung für die jeweilige Association die Farbe
     */
    function selectButton($select)
        {
        $buttonIds = $this->getSelectButtons();
        foreach ($buttonIds as $index => $buttonId)
            {
            if ($index == $select) IPS_SetVariableProfileAssociation($buttonId["NAME"]."Profil", 0, $buttonId["NAME"], "", $this->colorSelect); 
            else IPS_SetVariableProfileAssociation($buttonId["NAME"]."Profil", 0, $buttonId["NAME"], "", $this->color); 
            }
        }

    /* webOps::createNavigation
     * alle haben die selbe category Variable, aufpassen
     *
     *
     */
    public function createNavigation($categoryId,$scriptIdActionScript=false,$debug=false)
        {
        if ($debug) echo "createNavigation($categoryId,$scriptIdActionScript ..) \n";
        $this->categoryId   = $categoryId;
        $categoryId_Navigation  	= CreateCategory('Navigation', $categoryId, 21);

        $pname='AD_PeriodAndCount';
        $associationsPeriodAndCount  = array(
                                    'HOUR'      => 'Stunde',
                                    'DAY'       => 'Tag',
                                    'WEEK'      => 'Woche',
                                    'MONTH'     => 'Monat',
                                    'YEAR'      => 'Jahr',
                                    'SEPARATOR' => ' ',
                                    'MINUS'     => '-',
                                    'VALUE'     => '1',
                                    'PLUS'      => '+',
                                    );
        if ($scriptIdActionScript !== false)
            {
            $this->associationsWithIndex = $this->createProfileAssociations ($pname,   $associationsPeriodAndCount, "Clock");
            $this->variablePeriodCountID = CreateVariableByName($categoryId,              'PeriodAndCount',    1 , "AD_PeriodAndCount", false, 20, $scriptIdActionScript,1);      // kein Icon zum definieren, Defaultwert nur beim anlegen
            //SetValue($this->variablePeriodCountID,1);           // Set Defaultwert muss extern geschehen, wenn die Variable das erste Mal angelegt
            }
        else 
            {
            $this->variablePeriodCountID = @IPS_GetVariableIDByName('PeriodAndCount',$categoryId);
            /*$associations=IPS_GetVariableProfile($pname)["Associations"];
            //print_R($associations);
            $this->associationsWithIndex = $associationsPeriodAndCount;             // Index ist PLUS, MINUS etc
            $assos=array();
            foreach ($associations as $association)
                {
                $assos[$association["Name"]]=$association["Value"];                        // 2=7
                }
            print_r($assos);
            foreach ($this->associationsWithIndex as $index=> $entry)
                {
                if (isset($assos[$entry])) $this->associationsWithIndex[$index] =  $assos[$entry];    
                }*/
            $this->associationsWithIndex = array(
                                    'HOUR'      => 0,
                                    'DAY'       => 1,
                                    'WEEK'      => 2,
                                    'MONTH'     => 3,
                                    'YEAR'      => 4,
                                    'SEPARATOR' => 5,
                                    'MINUS'     => 6,
                                    'VALUE'     => 7,
                                    'PLUS'      => 8,
                                    );
            }

        // function CreateVariableByName($parentID, $name, $type, $profile=false, $ident=false, $position=0, $action=false, $default=false)
        //$this->variableTypeOffsetID  = CreateVariableByName($categoryId,'TypeAndOffset',    1 , false, false, 10, $scriptIdActionScript,  IPSRP_TYPE_KWH, 'Clock');
        $this->variableTimeOffsetID  = CreateVariableByName($categoryId,"TimeOffset",  1, false,false,   40);
	    $this->variableTimeCountID   = CreateVariableByName($categoryId,"TimeCount" ,  1, false,false,   50);

        $this->variablePeriodYearID  = CreateVariableByName($categoryId_Navigation,   "PeriodYearLast",    1 , false,false,   5000);
        $this->variablePeriodMonthID = CreateVariableByName($categoryId_Navigation,   "PeriodMonthLast",   1 , false,false,   5010);
        $this->variablePeriodWeekID  = CreateVariableByName($categoryId_Navigation,   "PeriodWeekLast",    1 , false,false,   5020);
        $this->variablePeriodDayID   = CreateVariableByName($categoryId_Navigation,   "PeriodDayLast",     1 , false,false,   5030);
        $this->variablePeriodHourID  = CreateVariableByName($categoryId_Navigation,   "PeriodHourLast",    1 , false,false,   5040);


        return($this->variablePeriodCountID);
        }

    /* webOps::doNavigation 
     * eine ungewöhnliche aber sehr kompakte Darstellungsform.
     * categoryId stored in class by setSelectButtons used by createSelectButtons
     * Es gibt zwei Profile die individuell zur Runtime angepasst werden, das bedeutet auch einen Update der Profil Associations, damit der neue Wert angezeigt werden kann
     * Bearbeitet werden dadurch folgende Einstellungen
     *      $variableIdCount  aus der Zeile PeriodAndCount
     *      $variableIdOffset aus der Zeile TypeAndOffset
     * die anderen Werte werden geradlinig transparent abgespeichert
     *
     * anhand des Wertes der beiden Profile kann erkannt werden in welcher Variable man ist 
     *
     */

    public function doNavigation($variableId, $value)
        {
        /* Wert 10 ist Stunde, 11 Tag, 12 Woche */
        $lastValue = GetValue($variableId);
        SetValue($variableId, $value);
        $variableIdCount = $this->variableTimeCountID;
        //print_R($this->associationsWithIndex);
        $restoreOldValue = false;
        $updateLastValue = false;
        Switch($value) {
            case $this->associationsWithIndex["MINUS"]:
                if (GetValue($variableIdCount) > 1) {
                    SetValue($variableIdCount, GetValue($variableIdCount) - 1);
                }
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                $updateLastValue = true;
                $restoreOldValue = true;
                break;
            case $this->associationsWithIndex["PLUS"]:
                SetValue($variableIdCount, GetValue($variableIdCount) + 1);
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                $restoreOldValue = true;
                $updateLastValue = true;
                echo "plus";
                break;
            /*case "PREV":
                SetValue($variableIdOffset, GetValue($variableIdOffset) - 1);
                IPS_SetVariableProfileAssociation('IPSReport_TypeAndOffset', IPSRP_OFFSET_VALUE, GetValue($variableIdOffset), "", -1);
                $restoreOldValue = true;
                break;
            case "NEXT":
                if (GetValue($variableIdOffset) < 0) {
                    SetValue($variableIdOffset, GetValue($variableIdOffset) + 1);
                }
                IPS_SetVariableProfileAssociation('IPSReport_TypeAndOffset', IPSRP_OFFSET_VALUE, GetValue($variableIdOffset), "", -1);          // es wird nur eine Association umgestellt auf den aktuellen Wert
                $restoreOldValue = true;
                break;*/
            case $this->associationsWithIndex["VALUE"]:
            case $this->associationsWithIndex["SEPARATOR"]:
                SetValue($variableId, $lastValue);
                break;
            case $this->associationsWithIndex["HOUR"]:
                SetValue($variableIdCount, GetValue($this->variablePeriodHourID));
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                break;
            case $this->associationsWithIndex["DAY"]:
                SetValue($variableIdCount, GetValue($this->variablePeriodDayID));
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                break;
            case $this->associationsWithIndex["WEEK"]:
                SetValue($variableIdCount, GetValue($this->variablePeriodWeekID));
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                break;
            case $this->associationsWithIndex["MONTH"]:
                SetValue($variableIdCount, GetValue($this->variablePeriodMonthID));
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                break;
            case $this->associationsWithIndex["YEAR"]:
                SetValue($variableIdCount, GetValue($this->variablePeriodYearID));
                IPS_SetVariableProfileAssociation('AD_PeriodAndCount', $this->associationsWithIndex["VALUE"], GetValue($variableIdCount), "", -1);
                break;
            default:
                // other Values
            }
        if ($updateLastValue)
            {
            switch ($lastValue)
                {
                case $this->associationsWithIndex["HOUR"]:
                    SetValue($this->variablePeriodHourID,GetValue($variableIdCount));
                    break;
                case $this->associationsWithIndex["DAY"]:
                    SetValue($this->variablePeriodDayID,GetValue($variableIdCount));
                    break;
                case $this->associationsWithIndex["WEEK"]:
                    SetValue($this->variablePeriodWeekID,GetValue($variableIdCount));
                    break;
                case $this->associationsWithIndex["MONTH"]:
                    SetValue($this->variablePeriodMonthID,GetValue($variableIdCount));
                    break;
                case $this->associationsWithIndex["YEAR"]:
                    SetValue($this->variablePeriodYearID,GetValue($variableIdCount));
                    break;
                default:
                    echo "Dont know";
                    break;
                }    
            }
        if ($restoreOldValue)  
            {
            //echo "restore $lastValue";
            IPS_Sleep(200);
            SetValue($variableId, $lastValue);
            }
        //echo "Neuer Wert ist ".GetValue($variableId)."\n";
        }

    /* webOps::getNavPeriode
     * alle haben die selbe category Variable, aufpassen
     *
     *
     */
    public function getNavPeriode($variableId,$debug=false)
        {
        $periode=false;
        $lastValue = GetValue($variableId);            
            switch ($lastValue)
                {
                case $this->associationsWithIndex["HOUR"]:
                    $periode=GetValue($this->variablePeriodHourID)*60*60;
                    break;
                case $this->associationsWithIndex["DAY"]:
                    $periode=GetValue($this->variablePeriodDayID)*24*60*60;
                    break;
                case $this->associationsWithIndex["WEEK"]:
                    $periode=GetValue($this->variablePeriodWeekID)*7*24*60*60;
                    break;
                case $this->associationsWithIndex["MONTH"]:
                    $periode=GetValue($this->variablePeriodMonthID)*30*24*60*60;
                    break;
                case $this->associationsWithIndex["YEAR"]:
                    $periode=GetValue($this->variablePeriodYearID)*365*24*60*60;
                    break;
                default:
                    echo "Dont know";
                    break;
                }
        return($periode); 
        }

    }

/* Archiving made simple and flexible
 *
 */
class archOps
    {

    protected $archiveHandlerID;

    function __construct()
        {
        $this->archiveHandlerID = IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];    
        }
        
    public function setArchiving($variableID,$status,$type)
        {
                //IPS_SetVariableCustomProfile($variableID,'~Electricity');
                if (AC_GetLoggingStatus($this->archiveHandlerID,$variableID)!=$status)
                    {
                    echo "Set Logging for $variableID \n";
                    AC_SetLoggingStatus($this->archiveHandlerID,$variableID,$status);
                    AC_SetAggregationType($this->archiveHandlerID,$variableID,$type);      // Zählerwert 
                    IPS_ApplyChanges($this->archiveHandlerID);
                    }  
                if (AC_GetAggregationType($this->archiveHandlerID,$variableID)!=$type)
                    {
                    echo "Set Aggregation Type Counter for $variableID \n";
                    AC_SetAggregationType($this->archiveHandlerID,$variableID,$type);      // Zählerwert 
                    IPS_ApplyChanges($this->archiveHandlerID);
                    } 
        }

    }
  
/* Basis ist eine übernommene Funktion mit ein paar Erweiterungen
 *
 *
 * Converting XML to an array isn't easy. But if you convert it, then it's a lot easier to use.
 * As you and I both know, this isn't the best way of doing things. After years of playing around with the DOMDocument, I created this class to convert an XML string to a well formatted PHP Array.
 *
 *  analyseHtml             string analyse eine html files, nur zur Orientierung sinnvoll wenn kein Webpage Debugger F12 zur Verfügung steht
 *  XmlToArray              Convert a given XML String to Array
 *      DOMDocumentToArray
 *  walkHtml                recursiver walk durch ein DOM object, speichert ein array mit dem Resultat
 *  innerHTML               returns a string with the HTML content from a DOMDocument node element ($elm)
 *  queryFilterHtml         query with standard xpath an html with DOM and filter the result of attributes for tagnames as style 
 *  extractFilterHtml       the html result of queryFilterHtml als arry speichern 
 *
 */

class App_Convert_XmlToArray 
    {
    const NAME_ATTRIBUTES = '@attributes';
    const NAME_CONTENT = '@content';
    const NAME_ROOT = '@root';
    var $level;                                     // parsing DOM
    var $result;                                    // store ergebnis, used in recursive function walkHtml
    var $listfound=array();

    public function __construct()
        {
        $this->level=0;
        }


    /* App_Convert_XmlToArray::analyseHtml ein html analysieren, ist nur eine Orientierungsfunktion, besser DOM verwenden
     * das erste Mal aufgtaucht im SeleniumHandler, es handelt sich um einen selbstgebauten html/xml parser
     * es wird zeichenweise analysiert, einfacher Algorythmus:
     *   ident      für die aktuelle Hioerarchie, wir fangen mit 0 an, ein ident Zähler ist auch ein Space Zeichen
     *
     *
     * hier werden die bekannten Search Algorithmen unterstützt
     *
     * false DIV :
     * <div style="width: 608px">
     */

    function analyseHtml($page,$displayMode=false,$commandEntry=false)
        {
        $findID=false; 
        $mode="All";
        $display=true;
        $pageLength = strlen($page);
        echo "analyseHtml Size of Input : ".nf($pageLength,"Bytes")."\n";
        //echo $page;
        $lineShow=false;
        if ($commandEntry !== false) $commandDisplay=strtoupper($commandEntry);
        else $commandDisplay="UNKNOWN";
        if ($displayMode===false) $display = false;
        elseif (is_array($displayMode))
            {
            echo "  Config ".json_encode($displayMode)."\n";
            if (isset($displayMode["findID"])) $findID=$displayMode["findID"];
            if (isset($displayMode["ShowLine"])) $lineShow=$displayMode["ShowLine"];
            if (isset($displayMode["mode"])) $mode=$displayMode["mode"];
            if ($mode !== "All") $display=false;
            }
        elseif ($displayMode>1)
            {
            $display  = false;
            $lineShow = $displayMode;
            }
        else $display = true;
        $zeile=0; $until=0;

        /* ausgabe i erfolgt auf 0 und dann nicht mehr */
        $pos=false; $ident=0; $end=false; 
        for ($i = 0; $i < $pageLength; $i++)                //html parser
            {
            if ($i<$until) 
                {
                echo htmlentities($page[$i]);           // funktioniert gut < wird in &lt; umgewandelt
                //echo "$i(".ord($page[$i]).") ";
                //echo $i.":".$page[$i].".";
                }
            if ($page[$i]=="<")             // erstes <, damit wird pos und ident bearbeitet
                {
                $pos=$i;
                $ident++;
                }
            if (($page[$i]=="/") && ($pos !== false) ) { $ident--; $end=true; }
            if (($page[$i]=="\n") || ($page[$i]=="\r")) 
                {
                $zeile++;
                if ( ($mode=="Line") && ($zeile>$lineShow) ) $display=true;            // im Default Mode wird Display sofort eingeschaltet 
                }
            if ((($page[$i]==" ") || ($page[$i]=="\n") || ($page[$i]=="\r") || ($page[$i]==">")) && ($pos !== false) )           // ein Trennzeichen, pos=0 akzeptieren, pos=false nicht, logischerweise fangt es mit einem  < an
                {
                $epos=strpos($page,">",$pos);
                $command=strtoupper(substr($page,$pos+1,$i-$pos-1));
                //echo $zeile."  ".htmlentities(substr($page,$pos,($epos-$pos+1)))." : \"$command\"\n";
                //if ($command == "SYMBOL") $display=false;
                if ( ($mode=="findCMD") && ($command == $commandDisplay) ) $display=true;
                if ( ($command != "BR") && ($command != "IMG") && ($command != "!DOCTYPE") && ($command != "!--") && ($command != "HTML") && ($command != "META") && ($command != "LINK"))
                    {
                    //if ($display)
                        {
                        //if ($command == "BUTTON")
                            {
                            //echo strtoupper($command);                                                          // Command=Tag
                            // i steht erst bei dem ersten trennzeichen, epos beim Ende
                            //echo "check $i $epos ";
                            $attributes=""; $Wert=false;
                            $wertFound="";
                            if ( ($epos)>($i) ) 
                                {
                                $attributes=substr($page,$i,$epos-$i);
                                //echo str_pad(": $attributes   ",(100-$ident));
                                $attLen=strlen($attributes);
                                $sCmd=false; $Cmd=false;
                                for ($j=0;($j<$attLen);$j++)
                                    {
                                    if ( ($attributes[$j]==" ") || ($attributes[$j]=="=") || ($attributes[$j]=="\n") || ($attributes[$j]=="\r") )
                                        {
                                        if ($sCmd===false) $sCmd=$j;
                                        else 
                                            {
                                            if (($j-$sCmd)>1) 
                                                {
                                                $Cmd = trim(substr($attributes,$sCmd,$j-$sCmd));
                                                if ( ($findID===false) || (strtoupper($Cmd)==="ID") ) 
                                                    {
                                                    $sWert=false; $Wert=false;
                                                    for ($k=$j;($k<$attLen);$k++)
                                                        {
                                                        if ($attributes[$k]=='"')
                                                            {
                                                            if ($sWert===false) $sWert=$k;
                                                            else
                                                                {
                                                                $Wert=trim(substr($attributes,$sWert+1,($k-$sWert-1)));
                                                                }
                                                            }
                                                        }
                                                    //echo "Mode $display $mode $findID Attribute \"$Cmd\" = \"$Wert\" ";
                                                    if ( ($findID) && ($findID==$Wert) )                // && ($mode=="findID")
                                                        {
                                                        //echo "*************************";
                                                        $wertFound=$Wert;
                                                        $display=true;
                                                        }
                                                    }
                                                $sCmd=false;
                                                }
                                            }
                                        }   
                                    }
                                }
                            //else echo str_pad(" ",(100-$ident));
                            //else echo ($epos-$pos+1)."<=".($i-$pos-1);
                            //for ($p=$pos;$p<=$i;$p++) echo ord($page[$p]).".";
                            if ($display) 
                                {
                                if ( ($ident<100) && ($ident>0) )  for ($p=0;$p<$ident;$p++) echo " ";              // ident with blanks
                                echo strtoupper($command).str_pad(": $attributes   ",(100-$ident))." $wertFound  (Debug akt < len line cmd: $i $pos ".($epos-$pos)." $zeile $command)\n";
                                }
                            }
                        }
                    if ($end) {$ident--; $end=false;}
                    }
                else $ident--;
                $pos=false; 
                if ( ($mode=="findCMD") && ($command == "/".$commandDisplay) ) $display=false;
                //if ($command == "/SYMBOL") $display=true;
                }
            }
        echo "Insgesamt wurden $zeile Zeilen analysiert.\n";
        }

    /**
     * Convert a given XML String to Array
     * [body][div][a] => Array  (
            [0] => Array( [@content] => Musterdepot 1, @attributes] => Array([href] => /markets/musterdepot/308831, [class] => dropdown-item ))
            [1] => Array( [@content] => Musterdepot 2, [@attributes] => Array([href] => /markets/musterdepot/308832, [class] => dropdown-item))
            ....
            [6] => Array( [@content] => Musterdepot 3, [@attributes] => Array([href] => /markets/musterdepot/2531376, [class] => dropdown-item))
                                )
                 [@attributes] => Array( [class] => dropdown-menu wmax-400 wmax-lg-600 d-print-none, [x-placement] => bottom-start))
     *
     * uses DOMDocumentToArray
     * @param string $xmlString
     * @return array|boolean false for failure
     */
    public static function XmlToArray($xmlString,$debug=false) 
        {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);           
        //$load = $doc->loadXML($xmlString);              // oder xml
        $load = $doc->loadHTML($xmlString);              // oder html
        libxml_use_internal_errors(false);   
        if ($load == false) 
            {
            return false;
            }
        $root = $doc->documentElement;
        $output = self::DOMDocumentToArray($root,$debug);              // die eigentliche Konvertierungsfunktion
        $output[self::NAME_ROOT] = $root->tagName;
        return $output;
        }

    /**
     * Convert DOMDocument->documentElement to array
     * arbeitet rekursiv
     *
     * @param DOMElement $documentElement
     * @return array
     */
    protected static function DOMDocumentToArray($documentElement, $debug=false, $indent=0) 
        {
        //if ($debug) echo "\nDOMDocumentToArray ";           // neue Zeile bei rekursiven Aufruf
        $return = array();
        switch ($documentElement->nodeType) 
            {
            case XML_CDATA_SECTION_NODE:
                $return = trim($documentElement->textContent);
                if ($debug) echo " XML_CDATA_SECTION_NODE $return ";
                break;
            case XML_TEXT_NODE:
                $return = trim($documentElement->textContent);
                if ($debug) echo " XML_TEXT_NODE $return ";
                break;
            case XML_ELEMENT_NODE:
                $childNodeLength=$documentElement->childNodes->length;
                $tagName="";
                if (isset($child->tagName)) $tagName = $child->tagName; 
                if ($debug) echo " XML_ELEMENT_NODE [$childNodeLength] <$tagName> ";
                //echo json_encode($return)." ";
                if ($childNodeLength>0)
                    {
                    //echo " >0 ";
                    for ($count=0; $count<$childNodeLength; $count++)           //ein vorhandenes return als String darf nicht mehr überschrieben werden, umwandeln als Content, mehrere Content zusammmenzählen
                        {
                        //echo $count." ";
                        $child = $documentElement->childNodes->item($count);
                        if ($debug) 
                            {
                            if (isset($child->tagName)) echo "<".$child->tagName."> " ;
                            echo "\n   "; for ($i=0;($i<$indent);$i++) { echo "    "; }
                            }
                        $childValue = self::DOMDocumentToArray($child,$debug, $indent+1);                      // rekursiv, wir steigen ausschliesslich hier nach unten
                        if(isset($child->tagName)) 
                            {
                            $tagName = $child->tagName;
                            if ($debug) echo " </$tagName> ";            // if tagname store result as [tagname][]  
                            //echo json_encode($childValue);
                            if(!isset($return[$tagName]))               // aber es gibt noch keinen Index mit tagName
                                {
                                //echo json_encode($return)." tagName $tagName ";
                                if (is_array($return)===false)                          // aber vielleicht einen Content von Text Node
                                    {
                                    $return = array(self::NAME_CONTENT=>$return);    
                                    }
                                $return[$tagName] = array();
                                }
                            $return[$tagName][] = $childValue;          // ist das return, wieder als array oder text
                            }
                        elseif($childValue || $childValue === '0') 
                            {
                            if (is_array($return)===false)                          // aber vielleicht einen Content von Text Node
                                {
                                $return .= (string) $childValue;
                                }
                            else        // return ist bereits ein array 
                                {
                                if (isset($return[self::NAME_CONTENT])) $return[self::NAME_CONTENT].= (string) $childValue;
                                else $return[self::NAME_CONTENT]=(string) $childValue;
                                }
                            //echo $return;
                            }
                        //print_r($childValue);
                        }
                    }
                //else echo " =0 ";
                
                // Die Auswertung beginnt

                if($documentElement->attributes->length && !is_array($return))             // nur ein text node darunter, childvalue ein String :  array(@content => text)
                    {
                    $return = array(self::NAME_CONTENT=>$return);
                    }

                if(is_array($return))                           // wenn kein text und keine attributes hier nicht sonst immer vorbei
                    {
                    if($documentElement->attributes->length)                    // return um attributes erweitern array(@content => text,$attributes => attributes)
                        {
                        $attributes = array();
                        foreach($documentElement->attributes as $attrName => $attrNode)
                            {
                            $attributes[$attrName] = (string) $attrNode->value;
                            }
                        $return[self::NAME_ATTRIBUTES] = $attributes;
                        }
                    foreach ($return as $key => $value)         // kleine Korrektur wenn array(tagname)
                        {
                        if(is_array($value) && count($value)==1 && $key!=self::NAME_ATTRIBUTES)
                            {
                            $return[$key] = $value[0];
                            }
                        }
                    }
                break;          // ende Node
            }
        return $return;
        }
    
    /* rekursive Funktion, auf der Suche nach 
     * DomElement wird übergeben mit childNodes und attributes
     * return Wert ist this->result, verwendet this->level
     */
    public function walkHtml($link,$debug=false)
        {
        if ($this->level==0)            // init routine
            {
            if ($debug) echo "walkHtml ";
            $this->result=array();
            }
        $this->level++;
        if(isset($link->tagName)) if ($debug) echo $link->tagName;
        if ($link->hasAttributes())
            {
            $attributes=array();                                        // sammeln für die Debug Ausgabe
            foreach($link->attributes as $attrName => $attrNode)
                {
                $attributes[$attrName] = (string) $attrNode->value;
                $this->result[$attrName] = (string) $attrNode->value;
                } 
            if ($debug) echo json_encode($attributes); 
            }                    
        if ($link->hasChildNodes())
            {
            $return=array();
            for ($count=0, $childNodeLength=$link->childNodes->length; $count<$childNodeLength; $count++) 
                {
                $child = $link->childNodes->item($count);
                $this->walkHtml($child,$debug);
                }
            }
        if (isset($link->textContent))
            {
            $text = $link->textContent;
            $text = str_replace("\n"," ",$text);
            if (strlen($text))
                {
                if (isset($attributes["class"])) 
                    {
                    $this->result[$attributes["class"]]=$text;              // orf
                    //echo $attributes["class"];
                    }
                else $this->result["content"]=$text;
                }
            if ($debug) echo " \"$text\" \n";
            }
                    //print_r($return);   
                
        if ($this->level==1) echo "\n";                    
        return ($this->result);
        }

    /* returns a string with the HTML content from a DOMDocument node element ($elm)
     */
    function innerHTML(DOMNode $elm,$count=false) { 
        $innerHTML = ''; 
        $children  = $elm->childNodes;
        $i=0;
        foreach($children as $child) { 
            $innerHTML .= $elm->ownerDocument->saveHTML($child);
            if (($i++)===$count) { echo "break"; break; }
            }

        return $innerHTML;
        }


    /* queryFilterHtml    siehe auch SeleniumHandler
     * xpath Tutorial:  https://www.w3schools.com/xml/xpath_syntax.asp
     *      nodename    selects all nodes with name nodename
     *      /           selects from the root node, absolute path
     *      //selection selects from the current node that match the selection, relative path
     *      //*[@id]    selects all elements with an id
     *
     *      //@lang     slects all attributes that are named lang , will not work as we look only for elements
     *
     * query and filter an html with DOM
     *   $textfeld    = GetValue($easyResultID);                ( html Datei, wie sie von einer Homepage geladen wird)
     *   $xPathQuery  = '//div[@*]';       selects all div with at least one attribute of any kind
     *   $filterAttr  = 'style';
     *   $filterValue ="width: 608px";
     * resultat sind alle Ergebnisse hintereinander in einem DOM, also arbeitet wie ein Filter
     * alternativ kann das array foundlist verwendet werden
     *
     * DomDocument ist das xml/html Objekt mit den passenden Methoden dafür, dom in diesem Fall der Speicher, mit dem auch andere Operationen durchgeführt werden können
     */
    function queryFilterHtml($textfeld,$xPathQuery,$filterAttr,$filterValue,$debug=false)
        {
        $innerHTML="";
        if ($debug) echo "---- queryFilterHtml(...,$xPathQuery,$filterAttr,$filterValue)\n";
        //echo "$textfeld\n";                                                                       // lieber nicht verwenden, wird wahrscheinlich sehr unübersichtlich

        //$dom = DOMDocument::loadHTML($textfeld);          // non static forbidden
        $dom = new DOMDocument;     
        libxml_use_internal_errors(true);               // Header, Nav and Section are html5, may cause a warning, so suppress     
        $dom->loadHTML($textfeld);                  // den Teil der Homepage hineinladen
        libxml_use_internal_errors(false);
        $xpath = new DOMXpath($dom);
        //echo $dom->saveHTML();
        //echo "-------Auswertungen--------------->\n";

        /*  
        $links = $dom->getElementsByTagName('div');
        foreach ($links as $book) 
            {
            echo $book->nodeValue, PHP_EOL;
            }  */

        // Tutorial query https://www.w3schools.com/xml/xpath_syntax.asp
        //$links = $xpath->query('//div[@class="blog"]//a[@href]');
        $links = $xpath->query($xPathQuery);
        if ($debug) echo "Insgesamt ".count($links)." gefunden für \"$xPathQuery\"\n";

        $count=0; $maxcount=5;          // max 5 Einträge im debug darstellen, aber alle einsammeln
        $result=array();                // für walkHtml Auswertung

        // alle Ergebnisse in ein neues DOM speichern 
        $tmp_doc = new DOMDocument();   
        $xmlArray = new App_Convert_XmlToArray();           // class aus AllgemeineDefinitionen, convert html/xml printable string to an array
        foreach ($links as $a) 
            {
            //$attribute=$a->getAttribute('@*');  if ($attribute != "") echo $attribute."\n";
            //echo $a->textContent,PHP_EOL;

            $style = $a->getAttribute($filterAttr);
            if ( ($filterValue=="") || (strpos($filterValue,"*")!==false) || ($style == $filterValue) )
                {
                $found=true;
                if (strpos($filterValue,"*")!==false)           // * als Einzelchar oder am Ende eines Suchstrings wie ein Filter
                    {
                    $pos = strpos($filterValue,"*");
                    //if ($pos>0) echo substr($style,0,$pos)." == ".substr($filterValue,0,$pos)."\n";
                    if ( ($pos==0) || (substr($style,0,$pos) == substr($filterValue,0,$pos)) )
                        {
                        // gefunden, andernfalls wird found doch wieder false
                        }
                    else $found=false;
                    }
                if ($found)
                    {
                    if ($debug) echo "   -> found:  ".$a->nodeName." , ".$a->nodeType." $style\n";
                    $ergebnis=["name"=>$a->nodeName,"attribute"=>$style];
                    $this->listfound[]=$ergebnis;
                    $result[$count] = $xmlArray->walkHtml($a,false);                                        // Ergebnis noch etwas unklar, wir sammeln mal
                    //if (($count)<$maxcount) if ($debug) print_R($result[($count)]);
                    $count++;
                    $tmp_doc->appendChild($tmp_doc->importNode($a,true));                 
                    //echo $innerHTML;
                    }
                }
            }
        $innerHTML .= $tmp_doc->saveHTML();                      
        return ($innerHTML);
        }

    /* den Style als Array rausziehen 
     * input ist ein html/xml string aus einem DOM Format erzeugt, wahrscheinlich von queryFilterHtml erzeugt
     * aus der Sammlung von Objekten jetzt die benötigten Einträge rausziehen
     * jetzt geht es auf die Attribute, sonst wäre ja kein innerhtml notwendig und wir könnten gleich den text verwenden, text hat aber keine xml Namen mehr dabei
     *
     * Beispiel von Selenium:
            $innerHtml = $this->queryFilterHtml($page,'//div[@*]','style',"width: 608px",$this->debug);         //  suche in der aktuellen Position nach div mit beliebigen Attributen
            $ergebnis = $this->extractFilterHtml($innerHtml,'//a[@*]','title',true);             // true für Debug            
            $this->analyseHtml($page,true);                 // true alles anzeigen
     *
     */

    function extractFilterHtml($textfeld,$xPathQuery,$filterAttr,$debug=false)
        {
        $result=array();
        if ($debug) echo "---- extractFilterHtml(...,$filterAttr)\n";
        $dom = new DOMDocument; 
        $dom->loadHTML($textfeld);
        $xpath = new DOMXpath($dom);
        $links = $xpath->query($xPathQuery);
        echo "Insgesamt ".count($links)." gefunden für \"$xPathQuery\"\n";
        foreach ($links as $a) 
            {
            //$attribute=$a->getAttribute('@*');  if ($attribute != "") echo $attribute."\n";
            //echo $a->textContent,PHP_EOL;
            $result[] = $a->getAttribute($filterAttr);
            }
        return ($result);
        }

    }       // end of class

/* class for javascript snippets
 */

class jsSnippets
    {

    /* ready to go
     * in case the document is already rendered, call ready with function to ensure data is available
     * try after each other
     *      document.readyState!='loading' for modern browsers
     *      document.addEventListener on DOMContentLoaded
     *      document.attachEvent on onreadystatechange, then document.readyState==complete
     */
    public function ready($innerfunction)
        {
        $html="";
        $html .= 'function ready(callback){                                     
                if (document.readyState!=\'loading\') callback();           
                else if (document.addEventListener) document.addEventListener(\'DOMContentLoaded\', callback);
                else document.attachEvent(\'onreadystatechange\', function(){
                    if (document.readyState==\'complete\') callback();
                    });
            }'."\n";
        $html .= 'ready(function(){ '."\n";                                                          // do something        
        $html .= $innerfunction;
        $html .= '   });  
                '; 
        return ($html);
        }


    }       // end of class

/**************************************************************************************************************************
 *
 * ipsTables, Zusammenfassung von Funktionen rund um die Darstellung von Tables mit html
 * Tabellen und auch andere Elemente werden als Tabellen dargestellt. Die Darstellung der Inhalten von arrays vereinheitlichen
 *
 *      __construct
 *      checkConfiguration
 *      checkDisplayConfig
 *      setConfiguration            Sort, Html, Header
 *
 *      getColumnsName
 *      analyseConfig
 *      processData
 *      insertHeader
 *      analyseData
 *      showTable
 *      
 */

class ipsTables
    {
    
    var $config = array();          // config, auch Teil der Class
    var $data   = array();

    function __construct($cfg=false)                    // config bei create class, danach mit setConfiguration oder erst mit der Funktion übergeben,  
        {
        $this->config = $this->checkConfiguration($cfg);                  // es wird die class config geändert
        }

    /* check/set Configuration, erster Parameter, es gibt auch noch display
     * analyseConfig wird vorangestellt um beide config parameter auseinander und wieder zusammenzuführen
     *
     *      sort
     *      html            true
     *      text            true, Ausgabe als echo
     *      header          foramtieren der headerrow
     *      display
     *      insert
     *      replace
     *      filter
     *      format
     *
     */

    protected function checkConfiguration($cfg,$debug=false)
        {
        $config = array();

        if (is_array($cfg)) $cfgInput = $cfg;
        else $cfgInput=array();                             // false oder anderer scalarer Wert

        // parse configuration, logInput ist der Input und config der angepasste Output
        configfileParser($cfgInput, $config, ["SORT","Sort","sort" ],"sort" ,false);                // nicht sortieren

        configfileParser($cfgInput, $config, ["HTML","Html","html" ],"html" ,false);                // darstellung als html, wenn true
        configfileParser($cfgInput, $config, ["TEXT","Text","text" ],"text" ,false);                // Ausgabe als text während der Bearbeitung, wenn true

        configfileParser($cfgInput, $config, ["HEADER","Header","header" ],"header" ,false);                // bei html eine headerrow formatieren
        configfileParser($cfgInput, $config, ["DISPLAY","Display","display" ],"display" ,null);                // display Einstellungen als Konfigurationsparameter
        configfileParser($cfgInput, $config, ["TRANSPOSE","Transpose","transpose" ],"transpose" ,false);                // Zeilen und Spalten vertauschen
        configfileParser($cfgInput, $config, ["REVERSE","Reverse","reverse" ],"reverse" ,false);                // Zeilen in die andere Richtung sortieren

        configfileParser($cfgInput, $config, ["INSERT","Insert","insert" ],"insert" ,null);                // bei html eine headerrow einfügen mit den Namen aus display
        configfileParser($cfgInput, $config, ["REPLACE","Replace","replace" ],"replace" ,null);                // bei html die erst zeile überschreiben mit den Namen aus display

        configfileParser($cfgInput, $config, ["FILTER","Filter","filter" ],"filter" ,null);                // bei html die erst zeile überschreiben mit den Namen aus display

        configfileParser($cfgInput, $config, ["FORMAT","Format","format" ],"format" ,null);                // bei html die erst zeile überschreiben mit den Namen aus display

        return($config);
        }


    /* check/set Display Configuration, 
     *
     * wir haben nur header, format
     *
     */

    function checkDisplayConfig($cfg,$debug=false)
        {
        $config = array();
        if ($debug) echo "checkDisplayConfig : ".json_encode($cfg)."\n";
        if (is_array($cfg)) $cfgInput = $cfg;
        else $cfgInput=array();                             // false oder anderer scalarer Wert
        foreach ($cfgInput as $columnName => $cfgWert)
            {
            if (is_array($cfgWert))
                {
                configfileParser($cfgWert, $config[$columnName], ["HEADER","Header","header" ],"header" ,"unknown");
                configfileParser($cfgWert, $config[$columnName], ["FORMAT","Format","format" ],"format" ,"");
                }
            else 
                {
                $config[$columnName]["header"]=$cfgWert;
                $config[$columnName]["format"]="";
                }
            }
        return($config);
        }

    /* set Configuration
     *
     */

    public function setConfiguration($cfg,$debug=false)
        {
        $this->config = $this->checkConfiguration($cfg,$debug);
        return($config);
        }

    /* Ausgabe ein array mit der Auflistung der Indexe, also aller verfügbaren Spalten
     * zur Orientierung und wenn keine Angabe als Defaultwerte 
     */ 

    function getColumnsName($inputData,$debug=false)
        {
        if ($debug) echo "getColumnsName:  ";
        $display=array();
        $rows=false; $rowNum=0;
        foreach ($inputData as $name => $item)          // name ist die Zeilenbezeichnung
            {
            //echo "    ($name==$rowNum)   ";             //wir erwarten uns eine geordneten Index mit 0,1,2,3,4
            if ($name==$rowNum) 
                {
                $rowNum++;
                }
            else 
                {
                //echo "ungleich";
                }
            if ($rows===false) 
                {
                $rows=1;
                foreach ($item as $index => $entry) 
                    {
                    if ($debug) echo " $index ";
                    //$display[$index]="";
                    $display[$index]=$index;                // Defaultanzeige ist nicht leer
                    }
                }
            else $rows++;
            }
        if ($debug) echo "\n";
        return ($display);
        }

    /* übersichtlicher machen, display, config auflösen um es nachher wieder auseinander zu führen
     */
    protected function analyseConfig($display, $config, $debug=false)
        {
        if (is_array($config)) $config = $this->checkConfiguration($config);
        else $config = $this->config;
        if (isset( $config["display"])) 
            {
            if ($debug) echo "Einstellung für Display übernehmen, override of ".json_encode($display)." \n";
            $display = $config["display"];
            }
        unset ($config["display"]); 
        $config["display"] = $this->checkDisplayConfig($display);
        if (isset($config["format"]["class-id"])===false)   $config["format"]["class-id"]=uniqid("a");           // make it short
        if (isset($config["format"]["header-id"])===false)  $config["format"]["header-id"]="hrow";          // make it short
        return ($config);
        }

    /* data is not always structured with line and column
     * convert different formats identified by name
     * put them already under the class
     */
    function convertData($processData,$model=false)
        {
        $this->data=array();
        foreach ($processData as $dataName => $entry)               // dataname is col name
            {
            foreach ($entry as $seriesId => $subentry)
                {
                // alignment of timestamped data is difficult, use getValues   
                }
            }
        }

    /* übersichtlicher machen, die Daten vorverarbeiten, config wird erweitert
     * Header noch nicht hinzufügen, eventuell entfernen
     */
    protected function processData($processData, &$config, $debug=false)
        {
        $inputData = array();
        $doheader=false;
        $replace=false;
        $row=0;
        $expectedIndex=0;
        if ( ( (isset($config["insert"]["Header"])) && ($config["insert"]["Header"]) ) || ( (isset($config["replace"]["Header"])) && ($config["replace"]["Header"]) ) )
            {
            foreach ($config["display"] as $index => $entry)            // noch nicht einfügen, sonst wird mitsortiert
                {
                //if ((is_array($entry)) && (isset($entry["header"]))) $inputData[$row][$index]=$entry["header"];
                //else $inputData[$row][$index]=$entry;
                }
            //$row++;
            $doheader=true;
            }
        if ( (isset($config["replace"]["Header"])) && ($config["replace"]["Header"]) ) { $replace=true; $expectedIndex=1; $doheader=true; }
        foreach ($processData as $index => $entry)
            {
            if ($replace==false)            // skip first row if replace, otherwise insert
                {
                $inputData[$row]=$entry;
                if ( (isset($config["insert"]["Index"])) && ($config["insert"]["Index"]) ) 
                    {
                    $inputData[$row]["Index"]=$index; 
                    $inputData[$row]["Name"]=IPS_GetName($index);
                    }
                else 
                    {
                    //compare index with row
                    if ($index!=$expectedIndex)
                        {
                        echo "    ($index!=$expectedIndex)   wir erwarten uns einen geordneten Index mit 0,1,2,3,4 \n";
                        return (false);
                        }
                    }
                $row++; 
                $expectedIndex++;  
                }
            else $replace=false;
            }

        $config["rows"]=$row;
        $config["doheader"]=$doheader;
        return ($inputData);
        }

    /* nach dem sortieren erst den Header hinzufügen
     */
    protected function insertHeader(&$inputData, &$config, $debug=false)
        {
        //if ($debug) echo "insertHeader: ".json_encode($config)."\n";
        $doheader=false;
        $inputHeader=array();
        if ( ( (isset($config["insert"]["Header"])) && ($config["insert"]["Header"]) ) || ( (isset($config["replace"]["Header"])) && ($config["replace"]["Header"]) ) )
            {
            foreach ($config["display"] as $index => $entry)
                {
                if ((is_array($entry)) && (isset($entry["header"]))) $inputHeader[$index]=$entry["header"];
                else $inputHeader[$index]=$entry;
                }
            $doheader=true;
            }
        if ($doheader) 
            {
            if ($debug) echo "insert header now:   \n";
            array_unshift($inputData,$inputHeader);             // inputheader am Anfang des arrays einfügen
            }
        return (true);
        }


    /* analyse data including header
     */
    protected function analyseData($inputData, &$config, $debug=false)
        {
        $analyseCols=array();
        $colMax=0;
        $displayWidth=array();
        $doheader  = $config["doheader"];
        foreach ($inputData as $row => $inputLine)                              // alle zeilen durchgehen
            {
            $col=0;
            foreach ($config["display"] as $name => $itemBox)                   // alle Spalten die mit Display angezeigt werden sollen durchgehen
                {
                // evaluate display width of each column, add 2 
                if (isset($displayWidth[$col])==false) $displayWidth[$col]=2;
                if (isset($inputLine[$name])) $len = strlen($inputLine[$name])+2;
                else 
                    {
                    if ($debug>1) { echo "analyseData $name not known:"; print_r($inputLine); }
                    $len=0;
                    }
                if ($len>$displayWidth[$col]) $displayWidth[$col]=$len; 
                // analyse list of entrie
                if ((is_array($itemBox)) && (isset($itemBox["header"]))) $colName=$itemBox["header"];
                else $colName=$itemBox;
                if ( (isset($inputLine[$name])) && ( ($doheader && $row>0) || ($doheader==0) ) )
                    {
                    $entry=$inputLine[$name];
                    if (isset($analyseCols[$colName][$entry]))
                        {
                        $analyseCols[$colName][$entry]++;
                        }
                    else $analyseCols[$colName][$entry]=1;
                    }
                $col++;
                }
            if ($col>$colMax) $colMax = $col;
            }
        $config["cols"]=$colMax;
        $config["analyse"]=$analyseCols;
        return ($displayWidth);
        }

    /* ipsTables::showTable
     * inputData ist das Array, display die Darstellung und Formatierung, config Zusatzkonfigurationen, debug für zusätzliche echos
     * display und config können weg gelassen werden, dann werden defaultwerte für die einzelnen Spalten angenommen
     *
     * display Einstellungen, ein index pro Spalte, wenn false/default wird ein leeres array erstellt und dieses mit den bestehenden Spalten Keys befüllt
     *  empty
     *  header
     *  format  dieser Eintrag wird 1:1 an nf weitergeleitet : 
     *
     * config Einstellungen
     *  sort            eventuell multisort mit mehreren Spalten
     *  html
     *  insert.header   Spaltenbezeichnung einführen
     *  display
     *  text
     *
     * verwendet getColumnsName, analyseConfig, processData, insertHeader, analyseData 
     *
     * Schwierig ist die css Formatierung mit <styles>
     * css Formatierungen können global auf eine class oder individuell auf eine einzigartige element id ausgerichtet sein
     *  <style> 
     *      #id table { font-family: "Trebuchet MS" }                       individuell für ein element, wahrscheinlich ein div
     *      p {  text-align: center;   color: red; }                        global für alle p s
     *      .center {  text-align: center; }                                für alle Elemente die der class center angehören
     *
     * Wenn ein ipsTable erstellt wird, wird automatisch eine unique id erzeugt, damit kann nur ein table gezeichnet werden
     * wenn ein style für mehrere tables verwendet werden soll, dann muss die Formatierung von der eigentlichen Erstellung der Tabelle abgetrennt werden
     * ein übergeordnetes div mit einer unqeid definiert eine container struktur und wird für mehrere Tabellen verwendet
     *
     * analyseConfig kennt folgende Parameter
     *          class-id ist irreführend, soll eine uniqid darstellen, ist immer gesetzt, ausser mit false rauskonfiguriert
     *          dann wird ein style in das html eingefügt
     *          sonst wird kein style definiert, es gilt
     *          wenn reuse-styleid gesetzt ist würde auf diese verwiesen werden, das bedeutet der style mit der id ist an anderer Stelle definiert, muss aber denoch unique sein
     *          oder wenn diese auch nicht wird ein normales div eingetragen
     * auskommentiert sind noch class Definitionen möglich
     *
     * einfacher wäre es das ganze zwischen zwei html /html tags zu setzen. Ein html Block ist das Root für ein DOMs
     *
     * mehrere Tabellen als flex box
     *
		.maindiv1 { width: 100%; height: 100%;          // div darunter übereinander rechtsbündig darstellen, das sind maindiv2 und menueleiste
		  display: flex;  flex-direction: column; flex-wrap: nowrap;        
		  justify-content: space-between;
		  align-items: flex-start; align-content: flex-start;
		  box-sizing: border-box; padding: 0px 0px 0px 0px;
		}
        .maindiv1>* { position: relative;	z-index: 1;     // zusaetzliche Formatierung für die divs unter maindiv1 : 
		}
		.maindiv2 { width: 100%; height: 90%;           // div darunter für left-aligned, center-aligned und right aligned
		  display: flex; position: relative; 
		  justify-content: space-between;
		  align-items: center;
		  box-sizing: border-box;
		}
     <div id=a1234 class="maindiv1">
        <div class="maindiv2">
            <div class="left-aligned">
                <div class="left-aligned2" style="align-items: flex-start">
                <p id="debuginfo" style="color:white;">Test</p>
                </div>
                <div class="left-aligned2" style="align-items: center">
                </div>
            </div>
            <div class="center-aligned">
            
            </div>
            <div class="right-aligned">
                <div  class="right-aligned2" style="align-items: center">
                </div>
                <div  class="right-aligned2" style="align-items: flex-end">
                </div> 
            </div>
        </div>
        <div class="hidden" id="menueleiste">
            <div class="menueleistelinks">
            </div>
            <div class="menueleisterechts">
            </div>	
        </div>
    </div> 
     
     
     *
     */


    function showTable($processData,$display=false,&$config=false, $debug=false)
        {
        
        $text="";

        $ipsOps = new ipsOps();

        if ($display===false) $display=array();
        if (sizeof($display)==0) $display = $this->getColumnsName($processData,$debug);           // ein leeres display abändern dass alle Spalten angezeigt werden

        $config = $this->analyseConfig($display, $config, $debug);

        if ($debug) echo "showTable: ".json_encode($config)."\n";

        // process Data
        $inputData = $this->processData($processData, $config, $debug);             // config wird erweitert, die berabeiteten Daten retourniert
        if ($inputData===false) return (false);

        // sort Data
        //print_R($inputData);
        $dir=SORT_ASC;
        if (is_array($config["sort"]))
            {
            $sort=$config["sort"]["column"];
            $dir=$config["sort"]["direction"];    
            }
        else $sort=$config["sort"];
        $ipsOps->intelliSort($inputData, $sort,$dir,$debug);                   // $sort=SORT_ASC
        if ($config["reverse"]) krsort($inputData);

        $this->insertHeader($inputData, $config, $debug);

        // diese Konfigurationen werden übernommen, Pointer übernehmen
        $rows      = $config["rows"];
        $doheader  = $config["doheader"];
        $html      = $config["html"];
        $dotext    = $config["text"];
        $display   = $config["display"];
        $id        = $config["format"]["class-id"];
        $hid       = $config["format"]["header-id"];
        $transpose = $config["transpose"];

        $displayWidth=$this->analyseData($inputData, $config, $debug);       // Daten Anzahl Spalten und Breite bestimmen

        if (is_array($display))         // ist immer gesetzt, wenn nicht vorerst keine Funktion, zuerst filter
            {
            //print_R($config);
            $filter=false;
            if (isset($config["filter"])) 
                { 
                $filter=array();
                echo "Config Filter gesetzt :  ".json_encode($config["filter"])." jetzt anpassen für ".json_encode($display)."\n"; 
                $col=0;
                foreach ($config["display"] as $index => $entry)
                    {
                    //if ((is_array($entry)) && (isset($entry["header"]))) $inputHeader[$index]=$entry["header"];
                    //else $inputHeader[$index]=$entry;
                    if ((is_array($entry)) && (isset($entry["header"]))) $inputHeader[$col]=$entry["header"];
                    else $inputHeader[$col]=$entry;
                    $col++;
                    }
                foreach ($inputHeader as $index=>$entry)
                    {
                    if (isset($config["filter"][$entry])) $filter[$index] = $config["filter"][$entry];
                    }
                echo "Config Filter umgewandelt in :  ".json_encode($filter)."\n";
                }

            if ($debug)  echo "showTable Detail of Columns ".json_encode($display)."\n";
            if ($rows>0)          // multi array, nicht nur eine zeile, ein Array mit header darstellen
                {
                if ($debug) echo "    ".$rows." Reihen erkannt.\n"; 
                $displayOutput=array();
                $line=0;
                // macht aus inputData[row][col] displayOutput[line][col]
                foreach ($inputData as $row => $inputLine)
                    {
                    if ($debug>1) echo "Process $row ".json_encode($inputLine)."\n";
                    //print_R($inputLine);
                    if ($row==0)                                                // die erste Zeile ist der Header der Tabelle
                        {
                        if ($debug>1) echo "Header/First Row : ".($transpose?"Transpose":"")."\n";
                        $col=0;
                        foreach ($display as $name => $itemBox)
                            {
                            if ($transpose) 
                                {
                                if (is_array($itemBox)) $item=$itemBox["format"];
                                else $item=$itemBox;
                                if ((isset($inputLine["currency"])) && ($item=="<currency>")) $item=$inputLine["currency"];              // die Währung wird sich aus der gleichen tabelle aus einer anderen Spalte geholt

                                if (isset($inputLine[$name]))                                       // schauen ob es diese Zelle auch wirklich gibt, sonst leer ausgeben
                                    {
                                    if ($doheader) $input = $inputLine[$name]; 
                                    else $input = nf($inputLine[$name],$item)." ";              //nf übernimmt die Formatierung
                                    }
                                else $input = "";
                                $displayOutput[$col][$line]=$input;      // Zeilen werden Spalten
                                }
                            else 
                                {
                                if (isset($inputLine[$name])) $input=$inputLine[$name];
                                else $input="";
                                $displayOutput[$line][$col]=$input;
                                }
                            if ($dotext) echo str_pad($input,$displayWidth[$col]);
                            $col++;
                            }
                        $line++;
                        if ($debug>1) print_r($displayOutput);
                        if ($dotext) echo "\n";
                        }
                    else
                        {
                        $col=0;
                        if ($debug>1) echo "Continous Row :\n";
                        //print_r($display);
                        $displayOutputLine=array();
                        foreach ($display as $name => $itemBox)                    // die anderen Zeilen werden entsprechend display vorverarbeitet
                            {
                            if (is_array($itemBox)) $item=$itemBox["format"];
                            else $item=$itemBox;
                            if ((isset($inputLine["currency"])) && ($item=="<currency>")) $item=$inputLine["currency"];              // die Währung wird sich aus der gleichen tabelle aus einer anderen Spalte geholt

                            if (isset($inputLine[$name]))                                       // schauen ob es diese Zelle auch wirklich gibt, sonst leer ausgeben
                                {
                                $input = nf($inputLine[$name],$item)." ";              //nf übernimmt die Formatierung
                                }
                            else $input = "";
                            if ($transpose)  $displayOutput[$col][$line]=$input;
                            $displayOutputLine[$col]=$input;
                            if ($dotext) echo str_pad(nf($input,$item)." ",$displayWidth[$col]);
                            $col++;
                            }
                        if ($transpose===false)
                            {
                            if ($filter)
                                {
                                //echo "filter";
                                $found=false;
                                foreach ($filter as $column => $value)
                                    {
                                    if (isset($displayOutputLine[$column]))
                                        {
                                        $pos = strpos($displayOutputLine[$column],$value);    
                                        if ($pos) $found=true;
                                        //echo $pos;
                                        }
                                    }
                                if ($found) $displayOutput[$line]=$displayOutputLine;
                                //echo "Config Filter gesetzt";
                                }
                            else $displayOutput[$line]=$displayOutputLine;
                            }
                        $line++;
                        if (($debug>1) && ($row==1)) print_r($displayOutput);
                        if ($dotext) echo "\n";  
                        }
                    }
                //print_R($displayOutput);      // fertig mit Zeilen und Spalten, nur mehr ausgeben

                if ($html)              // Textausgabe als html Tabelle, displayOutput ist die bereits vorverarbeitete Quelle der Ausgabe
                    {
                    $size=-1;                   //responsive
                    $text=""; 
                    //if (false)          // mit einzigartiger id
                        {
                        if ($id)
                            {
                            $text .= "<style>";
                            $text.='#'.$id.' table { font-family: "Trebuchet MS", Arial, Helvetica, sans-serif; ';
                            if ($size==0) $text.='font-size: 100%; width: 100%;';
                            elseif ($size==-1) $text.='font-size:50%vw; max-width: 900px ';        // responsive font size
                            else $text.='font-size: 150%; width: 100%;';
                            $text.='color:black; border-collapse: collapse;  }';
                            //$wert .= '<font size="1" face="Courier New" >';
                            $text.='#'.$id.' td, #customers th { border: 1px solid #ddd; padding: 8px; }';
                            $text.='#'.$id.' tr:nth-child(even){background-color: #f2f2f2;color:black;}';
                            $text.='#'.$id.' tr:nth-child(odd){background-color: #e2e2e2;color:black;}';
                            $text.='#'.$id.' tr:hover {background-color: #ddd;}';
                            $text.='#'.$id.' th { padding-top: 10px; padding-bottom: 10px; text-align: left; background-color: #4CAF50; color: white; word-wrap: break-word; white-space: normal;}';
                            $text.="</style>";
                            $text .= '<div id="'.$id.'">';
                            }
                        else
                            {
                            if (isset($config["format"]["reuse-styleid"]))
                                {
                                $text .= '<div id="'.$config["format"]["reuse-styleid"].'">';
                                }
                            else $text .= '<div>';           //gar keine verwenden
                            }
                        $text .= '<table class="sortierbar">';
                        }
                    if (false)          // mit class, mehrfach verwendbar, aber nur einmal definierbar, im Skin css
                        {                        
                        $text .= '<style>';
                        $text .= 'table.quicky { border:solid 5px #006CFF; margin:0px; padding:0px; border-spacing:0px; border-collapse:collapse; line-height:22px; font-size:13px;'; 
                        $text .= ' font-family:Arial, Verdana, Tahoma, Helvetica, sans-serif; font-weight:400; text-decoration:none; color:#0018ff; white-space:pre-wrap; }';
                        $text .= 'table.quicky th { padding: 2px; background-color:#98dcff; border:solid 2px #006CFF; }';
                        $text .= 'table.quicky td { padding: 2px; border:solid 1px #006CFF; }';
                        $text .= 'table.custom_class tr { margin:0; padding:4px; }';
                        $text .= '.quicky.green {border:solid green; color:green;}';
                        $text .= '';
                        $text .= '</style>';
                        $text .= '<div class="quicky">';
                        $text .= '<table class="sortierbar">';                        
                        }
                    if (false)          // mit class aber selber formatierung
                        {
                        $text .= "<style>";
                        $text .= 'table.'.$id.' { font-family: "Trebuchet MS", Arial, Helvetica, sans-serif; ';
                        if ($size==0) $text.='font-size: 100%; width: 100%;';
                        elseif ($size==-1) $text.='font-size:50%vw; max-width: 900px ';        // responsive font size
                        else $text.='font-size: 150%; width: 100%;';
                        $text.='color:black; border-collapse: collapse;  }';
                        //$wert .= '<font size="1" face="Courier New" >';
                        $text .= ' td.'.$id.', #customers th { border: 1px solid #ddd; padding: 8px; }';
                        $text .= ' tr.'.$id.':nth-child(even){background-color: #f2f2f2;color:black;}';
                        $text .= ' tr.'.$id.':nth-child(odd){background-color: #e2e2e2;color:black;}';
                        $text .= ' tr.'.$id.':hover {background-color: #ddd;}';
                        $text .= ' th.'.$id.' { padding-top: 10px; padding-bottom: 10px; text-align: left; background-color: #4CAF50; color: white; word-wrap: break-word; white-space: normal;}';
                        $text .= "</style>";
                        $text .= '<div class="'.$id.'">';
                        $text .= '<table class="sortierbar">';
                        }                        
                    foreach ($displayOutput as $line => $row)
                        {
                        if ($doheader) 
                            {
                            if ($line==0) $text .= '<thead><tr>';
                            if ($line==1) $text .= '<tbody><tr>';
                            }
                        else $text .= '<tr>';
                        foreach ($row as $col => $item)
                            {
                            if ( ($doheader) && ($line==0) )
                                {
                                $text .= '<th id="'.$hid.'-'.$col.'">';
                                $text .= $item;
                                $text .= '</th>'; 
                                }
                            else 
                                {
                                $text .= '<td>';
                                $text .= $item;
                                $text .= '</td>';
                                }
                            }
                        if ( ($doheader) && ($line==0) ) $text .= '</thead></tr>';
                        else $text .= '<tr>';
                        }
                    $text .= '</tbody></table>';
                    $text .= '</div>';
                    if ($debug) echo $text;
                    }
                else            // Textausgabe als echo
                    {
                    if ($debug) echo "Ausgabe als echo:\n";
                    foreach ($displayOutput as $line => $row)
                        {
                        //echo "|";
                        foreach ($row as $col => $item)
                            {
                            echo "|";
                            echo str_pad($item,$displayWidth[$col]);
                            }
                        echo "\n";
                        }
                    }
                }
            else
                {
                echo "Struktur der Daten nicht erkannt.\n";
                }  
            }
        else
            {
            echo "No display, scalar Parameter for display received\n";
            }
        return ($text);
        }

    }       // ende class ipsTable

/**************************************************************************************************************************
 *
 * ipsCharts, Zusammenfassung von Funktionen rund um die Darstellung von Charts mit Highchart
 * verwendet die class Highcharts, zusätzliche Abstrahierung, ähnlich wie die Widgets in Startpage
 * und das script IPSHighchart
 * baut schon eine nette Tabelle rund um das Chart
 *
 *      __construct
 *      createChart
 *      createChartFromArray
 *
 *
 *
 */

class ipsCharts
    {

    protected $scriptHighchartsID;                      // für Higcharts, die IPSHighcharts script ID, can be false

    public function __construct()
        {
        $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
        $moduleManager = new IPSModuleManager('IPSHighcharts',"");
        $categoryHighchartsID = $moduleManager->GetModuleCategoryID('app');	
        $this->scriptHighchartsID = @IPS_GetScriptIDByName("IPSHighcharts", $categoryHighchartsID);
        }

    /* createChart 
     * Highcharts class übernimmt die config Daten
     * holt die Daten aus dem Archiv
     * macht lauter kleine Tabellenzellen mit den letzten Werten je OID in der Config
     * sehr praktisch für eine einfache Vorwertedarstellung zB in Station von Startpage
     *
     */

    public function createChart($chartID,$specialConf,$debug=false)
        {
            $wert = "";
            $wert .= "<table><tr>";
            if ($this->scriptHighchartsID>100)      // ohne Script gehts nicht */
                {
                foreach ($specialConf as $indexChart => $config)
                    {
                    if ($debug) echo "showSpecialRegsWidget: Highcharts Ausgabe von $indexChart (".json_encode($config).") : \n"; 

                    $endTime=time();
                    $startTime=$endTime-$config["Duration"];     /* drei Tage ist Default */
                    $chart_style=$config["Style"];            // line spline area gauge            gauge benötigt eine andere Formatierung

                    // Create Chart with Config File
                    // IPSUtils_Include ("IPSHighcharts.inc.php", "IPSLibrary::app::modules::Charts::IPSHighcharts");               // ohne class, needs Charts
                    IPSUtils_Include ('Report_class.php', 					'IPSLibrary::app::modules::Report');

                    $CfgDaten=array();
                    //$CfgDaten['HighChartScriptId']= IPS_GetScriptIDByName("HC", $_IPS['SELF'])
                    //$CfgDaten["HighChartScriptId"]  = 11712;                  // ID des Highcharts Scripts
                    $CfgDaten["HighChartScriptId"]  = $this->scriptHighchartsID;                  // ID des Highcharts Scripts          *******************************

                    $CfgDaten["ArchiveHandlerId"]   = IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
                    $CfgDaten['ContentVarableId']   = $chartID;                                                                                   //****************************                          
                    $CfgDaten['HighChart']['Theme'] ="ips.js";   // IPS-Theme muss per Hand in in Themes kopiert werden....
                    $CfgDaten['StartTime']          = $startTime;
                    $CfgDaten['EndTime']            = $endTime;

                    $CfgDaten['Ips']['ChartType']   = 'Highcharts';           // Highcharts oder Highstock default = Highcharts
                    $CfgDaten['RunMode']            = "file";     // file nur statisch über .tmp,     script, popup  ist interaktiv und flexibler
                    $CfgDaten["File"]               = true;        // Übergabe als File oder ScriptID

                    // Abmessungen des erzeugten Charts
                    $CfgDaten['HighChart']['Width'] = 0;             // in px,  0 = 100%
                    $CfgDaten['HighChart']['Height'] = 300;         // in px, keine Angabe in Prozent möglich
                    
                    $CfgDaten['title']['text']      = "";                           // weglassen braucht zuviel Platz
                    //$CfgDaten['subtitle']['text']   = "great subtitle";         // hioer steht der Zeitraum, default als Datum zu Datum Angabe
                    $CfgDaten['subtitle']['text']   = "Zeitraum ".nf($config["Duration"],"s");         // hier steht nmormalerweise der Zeitraum, default als Datum zu Datum Angabe
                    
                    //$CfgDaten["PlotType"]= "Gauge"; 
                    $CfgDaten['plotOptions']['spline']['color']     =	 '#FF0000';
                    $CfgDaten['plotOptions']['area']['stacking']     =	 'normal';

                    if ($config["Aggregate"]) $CfgDaten['AggregatedValues']['HourValues']     = 0; 
                    //if ($config["Step"]) $CfgDaten['plotOptions'][$chart_style]['step']     =	 $config["Step"];               // false oder left , in dieser Highcharts Version noch nicht unterstützt

                    $CfgDaten['plotOptions']['series']['connectNulls'] = true;                      // normalerweise sind Nullen unterbrochene Linien, es wird nicht zwischen null und 0 unterschieden
                    $CfgDaten['plotOptions']['series']['cursor'] = "pointer";

                    /* floating legend
                    $CfgDaten['legend']['floating']      = true;                   
                    $CfgDaten['legend']['align']         = 'left';
                    $CfgDaten['legend']['verticalAlign'] = 'top';
                    $CfgDaten['legend']['x']             = 100;
                    $CfgDaten['legend']['y']             = 70;  */

                    $CfgDaten['tooltip']['enabled']             = true;
                    $CfgDaten['tooltip']['crosshairs']             = [true, true];                  // um sicherzugehen dass es ein mouseover gibt
                    //$CfgDaten['tooltip']['shared']             = true;                        // nur für Tablets, braucht update

                    $CfgDaten['chart']['type']      = $chart_style;                                     // neue Art der definition
                    $CfgDaten['chart']['backgroundColor']   = $config["backgroundColor"];                // helles Gelb ist Default

                    foreach($config["OID"] as $index => $oid)
                        {
                        $serie = array();
                        $serie['type']                  = $chart_style;                 // muss enthalten sein
                        if ($config["Step"]) $serie['step'] = $config["Step"];                // false oder left

                        /* wenn Werte für die Serie aus der geloggten Variable kommen : */
                        if (isset($config["Name"][$index])) $serie['name'] = $config["Name"][$index];
                        else $serie['name'] = $config["Name"][0];
                        //$serie['marker']['enabled'] = false;                  // keine Marker
                        $serie['Unit'] = $config["Unit"];                            // sieht man wenn man auf die Linie geht
                        $serie['Id'] = $oid;
                        //$serie['Id'] = 28664 ;
                        $CfgDaten['series'][] = $serie;
                        }
                    $highCharts = new HighCharts();
                    $CfgDaten    = $highCharts->CheckCfgDaten($CfgDaten);
                    $sConfig     = $highCharts->CreateConfigString($CfgDaten);
                    $tmpFilename = $highCharts->CreateConfigFile($sConfig, "WidgetGraph_$indexChart");
                    if ($tmpFilename != "")
                        {
                        if ($debug) echo "Ausgabe Highcharts:\n";
                        $chartType = $CfgDaten['Ips']['ChartType'];
                        $height = $CfgDaten['HighChart']['Height'] + 16;   // Prozentangaben funktionieren nicht so richtig,wird an verschiedenen Stellen verwendet, iFrame muss fast gleich gross sein
                        $callBy="CfgFile";
                        if (is_array($config["Size"]))          // Defaultwert
                            {
                            $wert .= '<td>';                                
                            $wert .= "<iframe src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy="	. $tmpFilename . "' " ."width='%' height='". $height ."' frameborder='0' scrolling='no'></iframe>";                        
                            }
                        elseif (strpos($config["Size"],"x")) 
                            {
                            $multiplier=(integer)substr($config["Size"],0,strpos($config["Size"],"x"));
                            $widthInteger=$CfgDaten['HighChart']['Height']*$multiplier;
                            // Height wird wirklich so übernommen, nur mehr 316px hoch
                            $width=$widthInteger."px";
                            //echo "Neue Width ist jetzt ".$CfgDaten['HighChart']['Height']."*$multiplier=$width.\n";
                            //$height='700px';                            
                            $wert .= '<td style="width:'.$width.'px;height:'.$height.'px;background-color:#3f1f1f">';           // width:100%;height:500px; funktioniert nicht, ist zu schmal
                            //$width="100%";
                            //$width="auto"; 
                            //$height="auto";
                            //$height="100%"; 


                            $wert .= '<iframe style="width:'.$width.';height:'.$height.'"'." src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy=".$tmpFilename."' height='".$height."' frameborder='0' scrolling='no'></iframe>";                        
                            //$wert .= '<iframe style="height:'.$height.'"'." src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy=".$tmpFilename."' frameborder='0' scrolling='no'></iframe>";                        
                            //$wert .= '<iframe'." src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy=".$tmpFilename."'></iframe>";                        
                            }
                        else 
                            {
                            //print_R($config["Size"]);
                            $wert .= '<td???>';                                
                            $wert .= "<iframe src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy="	. $tmpFilename . "' " ."width='%' height='". $height ."' frameborder='0' scrolling='no'></iframe>";                        
                            }
                        
                        //$wert .= $tmpFilename;
                        }
                    $wert .= "</td>";
                    }
                }
            $wert .= "</tr></table>";

        return ($wert);
        }


    /* createChartfrom Array 
     * Highcharts class übernimmt die config Daten
     * Darstellung in einem Table,string zur Darstellung als return, 
     * benötigt die scriptHighchartsID und einen Index unter dem der Graph als Datei abgespeichert wird
     * zeichnet mehrere Highcharts nebeinander in einer Tabelle
     *
     *  data wird aus dem array übernommen, werte alle
     *      Value
     *      TimeStamp
     *
     * specialConf
     *      indexChart                      Name des Charts 
     *          Duration
     *          Style
     *          backgroundColor
     *          step
     *          unit
     *          OID
     *              Index                   mehrere Kurven in einem Plot
     *          Name        
     *              Index                   parallel mit gleichem Index ein passender Name dazu
     *
     * gibt eine html Tabelle aus
     *
     */

    public function createChartFromArray($chartID,$specialConf,&$result,$debug=false)
        {
            $wert = "";
            $wert .= "<table><tr>";
            if ($this->scriptHighchartsID>100)      // ohne Script gehts nicht */
                {
                /* die Datenpunkte einzeln pro indexChart speichern */
                foreach ($specialConf as $indexChart => $config)
                    {
                    if ($debug) echo "showSpecialRegsWidget: Highcharts Ausgabe von $indexChart (".json_encode($config).") : \n"; 
                    if (isset($config["Index"])) $resultseries=$result[$config["Index"]];
                    else $resultseries=$result;
                    if (isset($config["StartTime"]))
                        {
                        $startTime=strtotime($config["StartTime"]);
                        $endTime=$startTime+$config["Duration"];    
                        }
                    else
                        {
                        $endTime=time();
                        $startTime=$endTime-$config["Duration"];     /* drei Tage ist Default */
                        }
                    if ($debug) echo "Starttime ist ".date("d.m.Y H:i",$startTime)." Endtime ist ".date("d.m.Y H:i",$endTime)."\n";
                    $chart_style=$config["Style"];            // line spline area gauge            gauge benötigt eine andere Formatierung

                    // Create Chart with Config File
                    // IPSUtils_Include ("IPSHighcharts.inc.php", "IPSLibrary::app::modules::Charts::IPSHighcharts");               // ohne class, needs Charts
                    IPSUtils_Include ('Report_class.php', 					'IPSLibrary::app::modules::Report');

                    $CfgDaten=array();
                    //$CfgDaten['HighChartScriptId']= IPS_GetScriptIDByName("HC", $_IPS['SELF'])
                    //$CfgDaten["HighChartScriptId"]  = 11712;                  // ID des Highcharts Scripts
                    $CfgDaten["HighChartScriptId"]  = $this->scriptHighchartsID;                  // ID des Highcharts Scripts          *******************************

                    $CfgDaten["ArchiveHandlerId"]   = IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
                    $CfgDaten['ContentVarableId']   = $chartID;                                                                                   //****************************                          
                    $CfgDaten['HighChart']['Theme'] ="ips.js";   // IPS-Theme muss per Hand in Themes kopiert werden....
                    $CfgDaten['StartTime']          = $startTime;
                    $CfgDaten['EndTime']            = $endTime;

                    $CfgDaten['Ips']['ChartType']   = 'Highcharts';           // Highcharts oder Highstock default = Highcharts
                    $CfgDaten['RunMode']            = "file";     // file nur statisch über .tmp,     script, popup  ist interaktiv und flexibler
                    $CfgDaten["File"]               = true;        // Übergabe als File oder ScriptID

                    // Abmessungen des erzeugten Charts
                    $CfgDaten['HighChart']['Width'] = 0;             // in px,  0 = 100%
                    $CfgDaten['HighChart']['Height'] = 300;         // in px, keine Angabe in Prozent möglich
                    
                    $CfgDaten['title']['text']      = "";                           // weglassen braucht zuviel Platz
                    //$CfgDaten['subtitle']['text']   = "great subtitle";         // hier steht der Zeitraum, default als Datum zu Datum Angabe
                    $CfgDaten['subtitle']['text']   = "Zeitraum ".nf($config["Duration"],"s");         // hier steht nmormalerweise der Zeitraum, default als Datum zu Datum Angabe
                    
                    //$CfgDaten["PlotType"]= "Gauge"; 
                    $CfgDaten['plotOptions']['spline']['color']     =	 '#FF0000';
                    $CfgDaten['plotOptions']['area']['stacking']     =	 'normal';

                    if ($config["Aggregate"]) $CfgDaten['AggregatedValues']['HourValues']     = 0; 
                    //if ($config["Step"]) $CfgDaten['plotOptions'][$chart_style]['step']     =	 $config["Step"];               // false oder left , in dieser Highcharts Version noch nicht unterstützt

                    $CfgDaten['plotOptions']['series']['connectNulls'] = true;                      // normalerweise sind Nullen unterbrochene Linien, es wird nicht zwischen null und 0 unterschieden
                    $CfgDaten['plotOptions']['series']['cursor'] = "pointer";

                    /* floating legend
                    $CfgDaten['legend']['floating']      = true;                   
                    $CfgDaten['legend']['align']         = 'left';
                    $CfgDaten['legend']['verticalAlign'] = 'top';
                    $CfgDaten['legend']['x']             = 100;
                    $CfgDaten['legend']['y']             = 70;  */

                    $CfgDaten['tooltip']['enabled']             = true;
                    $CfgDaten['tooltip']['crosshairs']             = [true, true];                  // um sicherzugehen dass es ein mouseover gibt
                    //$CfgDaten['tooltip']['shared']             = true;                        // nur für Tablets, braucht update

                    $CfgDaten['chart']['type']      = $chart_style;                                     // neue Art der definition
                    $CfgDaten['chart']['backgroundColor']   = $config["backgroundColor"];                // helles Gelb ist Default
                    

                    if (isset($config["Series"]))                           // createChartFromArray
                        {
                        foreach($config["Series"] as $indexSeries => $configSerie)          // mehrere Kurven übereinander zeichnen
                            {
                            if (!( (isset($configSerie["Enable"])) && ($configSerie["Enable"]===false)  ))              // nicht aktiv disabled
                                {
                                if  (isset($configSerie["MapData"]))                // Die Daten in mehreren Serien übereinander zeichnen
                                    {
                                    if (isset($configSerie["Index"]))  
                                        {
                                        $minYear=9999;
                                        foreach ($resultseries[$configSerie["Index"]] as $entry)
                                            {
                                            $currentYear=(integer)date("Y",$entry["TimeStamp"]);   
                                            if ($currentYear<$minYear) $minYear=$currentYear;
                                            }
                                        switch ($configSerie["MapData"])
                                            {
                                            case "Year":            
                                                // Index ist 0 bis 11 für die Monate
                                                break;
                                            }
                                        $scale=1;                            
                                        for ($i=0;($i<(2025-$minYear));$i++) 
                                            {
                                            //$CfgDaten['series'][$i]['type']                  = $chart_style;                 // muss enthalten sein
                                            $CfgDaten['series'][$i]['type']                  = 'line';                 // muss enthalten sein
                                            if (isset($configSerie["Step"])) $CfgDaten['series'][$i]['step'] = $configSerie["Step"];                // false oder left
                                            if (isset($configSerie["Name"])) $CfgDaten['series'][$i]['name'] = $configSerie["Name"].($i+1);
                                            else $serie['name'] = $indexSeries.($i+1);
                                            if (isset($configSerie["Unit"])) $CfgDaten['series'][$i]['Unit'] = $configSerie["Unit"]; 
                                            $CfgDaten['series'][$i]['step']      = 'right';
                                            $CfgDaten['series'][$i]['marker']['enabled'] = false;                  // keine Marker, Punkte auf der Linie
                                            }
                                        foreach ($resultseries[$configSerie["Index"]] as $entry)                        // copy data
                                            {
                                            //if ($scale==0) $scale=100/$entry["Value"];
                                            $timestamp=$entry["TimeStamp"];
                                            $indexOfMonth=(integer)date("Y",$timestamp)-$minYear; 
                                            $timestamp = strtotime(date("d.m",$timestamp).".$minYear");
                                            if ($debug) echo "      ".str_pad($indexOfMonth,3)." ".date("d.m.Y H:i:s",$timestamp)."  ".round($entry["Value"]*$scale,1)."\n";
                                            $CfgDaten['series'][$indexOfMonth]['data'][] = ["TimeStamp" =>  $timestamp,"y" => (float)(round(($entry["Value"]*$scale),1))];
                                            }
                                        }
                                    }
                                else    
                                    {
                                    $scale=1;                            
                                    $serie = array();
                                    $serie['type']                  = $chart_style;                 // muss enthalten sein
                                    if (isset($configSerie["Step"])) $serie['step'] = $configSerie["Step"];                // false oder left
                                    if (isset($configSerie["Name"])) $serie['name'] = $configSerie["Name"];
                                    else $serie['name'] = $indexSeries;
                                    if (isset($configSerie["Unit"])) $serie['Unit'] = $configSerie["Unit"]; 
                                    //$serie['type']      = 'line';
                                    $serie['step']      = 'right';
                                    $serie['marker']['enabled'] = false;                  // keine Marker, Punkte auf der Linie
                                    if (isset($configSerie["Index"]))
                                        {
                                        foreach ($resultseries[$configSerie["Index"]] as $entry)                        // copy data
                                            {
                                            //if ($scale==0) $scale=100/$entry["Value"];
                                            $timestamp=$entry["TimeStamp"];
                                            if ($timestamp>$startTime)
                                                {
                                                if ($debug) echo "    :  ".date("d.m.Y H:i:s",$entry["TimeStamp"])."  ".round($entry["Value"]*$scale,1)."\n";
                                                $serie['data'][] = ["TimeStamp" =>  $entry["TimeStamp"],"y" => (float)(round(($entry["Value"]*$scale),1))];
                                                }
                                            }
                                        }
                                    $CfgDaten['series'][] = $serie;                                         
                                    } 
                                }
                            }                      
                        }
                    else
                        {
                        $scale=1;
                        $serie = array();                        
                        $serie['Unit'] = $config["Unit"]; 
                        $serie['type']      = 'line';
                        $serie['step']      = 'right';
                        $serie['marker']['enabled'] = false;                  // keine Marker, Punkte auf der Linie
                        if (isset($config["Name"])) $serie['name'] = $config["Name"]; else $serie['name'] = $indexChart;
                        foreach ($resultseries as $entry)
                            {
                            //if ($scale==0) $scale=100/$entry["Value"];
                            if ($debug) echo "      ".date("d.m H:i:s",$entry["TimeStamp"])."  ".round($entry["Value"]*$scale,0)."\n";
                            $serie['data'][] = ["TimeStamp" =>  $entry["TimeStamp"],"y" => (float)(round(($entry["Value"]*$scale),0))];
                            }
                        $CfgDaten['series'][] = $serie;
                        }
                    $highCharts = new HighCharts();
                    $CfgDaten    = $highCharts->CheckCfgDaten($CfgDaten);
                    $sConfig     = $highCharts->CreateConfigString($CfgDaten);
                    $tmpFilename = $highCharts->CreateConfigFile($sConfig, "WidgetGraph_$indexChart");
                    if ($tmpFilename != "")
                        {
                        if ($debug) echo "Ausgabe Highcharts in File WidgetGraph_$indexChart :\n";
                        $chartType = $CfgDaten['Ips']['ChartType'];
                        $height = $CfgDaten['HighChart']['Height'] + 16;   // Prozentangaben funktionieren nicht so richtig,wird an verschiedenen Stellen verwendet, iFrame muss fast gleich gross sein
                        $callBy="CfgFile";
                        if (is_array($config["Size"]))          // Defaultwert
                            {
                            $wert .= '<td>';                                
                            $wert .= "<iframe src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy="	. $tmpFilename . "' " ."width='%' height='". $height ."' frameborder='0' scrolling='no'></iframe>";                        
                            }
                        elseif (strpos($config["Size"],"x")) 
                            {
                            $multiplier=(integer)substr($config["Size"],0,strpos($config["Size"],"x"));
                            $widthInteger=$CfgDaten['HighChart']['Height']*$multiplier;
                            // Height wird wirklich so übernommen, nur mehr 316px hoch
                            $width=$widthInteger."px";
                            //echo "Neue Width ist jetzt ".$CfgDaten['HighChart']['Height']."*$multiplier=$width.\n";
                            //$height='700px';                            
                            $wert .= '<td style="width:'.$width.'px;height:'.$height.'px;background-color:#3f1f1f">';           // width:100%;height:500px; funktioniert nicht, ist zu schmal
                            //$width="100%";
                            //$width="auto"; 
                            //$height="auto";
                            //$height="100%"; 


                            $wert .= '<iframe style="width:'.$width.';height:'.$height.'"'." src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy=".$tmpFilename."' height='".$height."' frameborder='0' scrolling='no'></iframe>";                        
                            //$wert .= '<iframe style="height:'.$height.'"'." src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy=".$tmpFilename."' frameborder='0' scrolling='no'></iframe>";                        
                            //$wert .= '<iframe'." src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy=".$tmpFilename."'></iframe>";                        
                            }
                        else 
                            {
                            //print_R($config["Size"]);
                            $wert .= '<td???>';                                
                            $wert .= "<iframe src='./user/IPSHighcharts/IPSTemplates/$chartType.php?$callBy="	. $tmpFilename . "' " ."width='%' height='". $height ."' frameborder='0' scrolling='no'></iframe>";                        
                            }
                        
                        //$wert .= $tmpFilename;
                        }
                    $wert .= "</td>";
                    }
                }
            $wert .= "</tr></table>";

        return ($wert);
        }

    }

/**************************************************************************************************************************
 *
 * ipsOps, Zusammenfassung von Funktionen rund um die Erleichterung der Bedienung von IPS Symcon
 *
 * __construct              als Constructor wird entweder nichts oder der Modulname übergeben
 *
 * ipsVersion               die IPS version ausgeben, als Major, Minor Array
 * ipsVersion7check         true wenn IPS Version groesser 6
 *
 * isMemberOfCategoryName   ead path and check if Category with name is part of
 * path                     gibt den IPS Category Path als string return aus
 * getChildrenIDsOfType
 * totalChildren            die Anzahl der Children in einer hierarchischen mit Subkategorien aufgebauten Umgebung zählen
 *     countChildren           rekursive Funktion dafür.
 *
 * mb_str_pad               str pad für alle typen von chars, auch solche wie ö etc
 *
 * searchIDbyName
 * get_ScriptIDs
 * readWebfrontConfig       Aus der Default Webfront Configurator Konfiguration die Items auslesen (IPS_GetConfiguration($WFC10_ConfigId)->Items
 * getMediaListbyType
 *
 * configWebfront
 * writeConfigWebfrontAll
 * writeConfigWebfront
 *
 * intelliSort              nach einem sub index sortieren
 * serializeArrayAsPhp
 * serialize_array
 * serializeArrayAsJavascript
 *
 * emptyCategory            rekursiv
 * createVariableByName
 * updateIncludeFile
 * getVariableIDByName
 * createCategoryByName
 * getCategoryIdByName
 *
 * trimCommand
 *
 * adjustTimeFormat
 * strtotimeFormat
 *
 *
 *
 ******************************************************/

class ipsOps
    {

    var $module;
    var $includefile;

    /* einfaches construct, bereitet include file vor
     */
    function __construct($module="")
        {
        if ($module != "") $this->module = $module;
        $this->includefile="<?php";                      //  Kommentar muss sein sonst funktioniert Darstellung vom Editor nicht , verwendet von CreateVariable3
	    $this->includefile.="\n".'function ParamList() {
		        return array('."\n";
        }

    /* die IPS version ausgeben, als Major, Minor Array
     */
    public function ipsVersion()
        {
        $ipsVer = IPS_GetKernelVersion();
        $ipsVers = explode(".",$ipsVer);
        $ipsVersion["Major"]=(integer)$ipsVers[0];
        $ipsVersion["Minor"]=(integer)$ipsVers[1];
        //print_r($ipsVersion);
        return($ipsVersion);
        }

    /* check ob IPS version größer 6
     */
    public function ipsVersion7check()
        {
        $ipsVer = IPS_GetKernelVersion();
        $ipsVers = explode(".",$ipsVer);
        $ipsVersion["Major"]=(integer)$ipsVers[0];
        $ipsVersion["Minor"]=(integer)$ipsVers[1];
        //print_r($ipsVersion);
        return(($ipsVersion["Major"]>6));
        }

    /* object belongs to category
     * read path and check if Category with name is part of
     */
    public function isMemberOfCategoryName($objectR,$categoryName)
        {
        $found=false;
        while ($objectR=IPS_GetParent($objectR))
            {
            if (IPS_GetName($objectR)==$categoryName) $found=true;
            }
        return ($found);
        } 

    /* den IPS Pfad ausgeben 
     */
    public function path($objectR,$order=false)
        {
        $path=array();
        $str = IPS_GetName($objectR);
        $path[]=$objectR;
        while ($objectR=IPS_GetParent($objectR))
            {
            $path[]=$objectR;
            $str .= ".".IPS_GetName($objectR);
            }
        $str .= ".".IPS_GetName($objectR);
        if ($order)
            {
            $str=""; $first=true;
            foreach (array_reverse($path) as $oid) 
                {
                if ($first==false) $str.=".";
                else $first=false;
                $str.=IPS_GetName($oid);    
                }
            }
        return($str);
        }

    /* get Childrens from a certain Type
     */
    public function getChildrenIDsOfType($oid,$type=0)
        {
        $result = array();
        $entries=IPS_getChildrenIDs($oid);
        foreach ($entries as $entry)
            {
            $objectType=IPS_getObject($entry)["ObjectType"];
            if ($objectType==$type) $result[]=$entry;  
            }
        return ($result);
        }

    /* ipsOps, die Anzahl der Children in einer hierarchischen mit Subkategorien aufgebauten Umgebung zählen 
     */
    public function totalChildren($oid)
        {
        $count=0;
        $this->countChildren($oid,$count);
        return ($count);
        }

    /* rekursiver Aufruf für Ermittlung totalChildren   
     */
    private function countChildren($oid,&$count)
        {
        $entries=IPS_getChildrenIDs($oid);
        $countEntry=count($entries);
        if ( ($entries !== false) && ($countEntry>0) )
            {
            foreach ($entries as $entry)
                {
                $this->countChildren($entry,$count);   
                }
            }
        else $count++;
        }     

    /**
    * mb_str_pad
    *
    * @param string $input
    * @param int $pad_length
    * @param string $pad_string
    * @param int $pad_type
    * @return string
    * @author Kari "Haprog" Sderholm
    */
    function mb_str_pad( $input, $pad_length, $pad_string = ' ', $pad_type = STR_PAD_RIGHT)
        {
        $diff = strlen( $input ) - mb_strlen( $input );
        return str_pad( $input, $pad_length + $diff, $pad_string, $pad_type );
        }
        
    /* ipsOps, sucht ein Children mit dem Namen der needle enthält 
     * nimmt gleich den ersten Treffer in der Reihe von Children
     *
     */
    public function searchIDbyName($needle, $oid)
        {
		$resultOID=IPS_GetObject($oid);
		//echo $oid." \"".$resultOID["ObjectName"]."\" ".$resultOID["ParentID"]."\n";
		$childrenIds=$resultOID["ChildrenIDs"];
		foreach ($childrenIds as $childrenId)
			{
			$result=IPS_GetObject($childrenId);
			$resultname=$result["ObjectName"];
			if (strpos($resultname,$needle)===false)
				{
				$nachrichtok="";
				}
			else
				{
				$nachrichtok="gefunden";
				return $childrenId;
				}
			}
        return (false);
        }

    /* ipsOps, gibt rekursiv alle scripts nach dem Namen aus 
     */
    function get_ScriptIDs(&$scriptNames, $scriptComponentsID)
        {    
        $childrens=IPS_getChildrenIDs($scriptComponentsID);
        //print_r($childrens);    
        foreach ($childrens as $children)
            {
            $objectType=IPS_getObject($children)["ObjectType"];
            if ($objectType==3) 
                {
                $Name=IPS_GetName($children);
                if (isset($scriptNames[$Name])===false) $scriptNames[$Name]=$children;
                else echo "Error, script name $Name double entry.\n";
                $path=$this->path($children,true);
                //echo "   $children   $Name   ".str_pad(IPS_GetLocation($children),45)."   $path   ".get_ObjectIDbyPath($path)."\n";
                echo "   $children   ".str_pad($Name,40)."   $path  \n";
                }  
            elseif ($objectType==0) 
                { 
                $this->get_ScriptIDs($scriptNames, $children);
                }
            else echo "Error, object not expected.\n";
            }
        }
        
    /* ipsOps::readWebfrontConfig, Aus der Default Webfront Configurator Konfiguration die Items auslesen (IPS_GetConfiguration($WFC10_ConfigId)->Items
     *
     */
    public function readWebfrontConfig($WFC10_ConfigId, $debug)
        {
        if ($debug) echo "Aus der Default Webfront Configurator Konfiguration die Items auslesen (IPS_GetConfiguration($WFC10_ConfigId)->Items:\n";
        $config = IPS_GetConfiguration($WFC10_ConfigId);
        $configStructure=json_decode($config,true); // array erstellen statt struct
        //print_r($configStructure);
        $configItems=json_decode($configStructure["Items"],true); // array erstellen statt struct
        if ($debug) print_r($configItems);

        /* flache Struktur aus dem configitems Array erstellen, Name => Parent */
        $structure=array();
        foreach ($configItems as $name => $entry)
            {
            //echo $name."   \n"; print_r($entry);
            if ($entry["ParentID"]=="") 
                {
                //echo "Root gefunden : ".$entry["ID"]." \n";
                $structure[$entry["ID"]]["ParentID"]="root";
                }
            else $structure[$entry["ID"]]["ParentID"]=$entry["ParentID"];
            $structure[$entry["ID"]]["Configuration"]=$entry["Configuration"];
            }
        //print_r($structure);


        /* Verzeichnisstruktur aus Struktur aufbauen, beginnt mit roottp */
        $directory=array();
        foreach ($structure as $index => $entry)
            {
            //echo " bearbeite $index => $entry \n";
            if ($entry["ParentID"]=="root") $directory[$index][0]=$entry["Configuration"];
            if (isset($directory[$entry["ParentID"]])) $directory[$entry["ParentID"]][$index][0]=$entry["Configuration"];
            else
                {   
                // zweite Ebene untersuchen
                $found=false;
                foreach ($directory as $ind => $needle)
                    {
                    //print_r($needle);
                    //echo "   suche in $ind \n";
                    if (isset($directory[$ind][$entry["ParentID"]])) 
                        {
                        $directory[$ind][$entry["ParentID"]][$index][0]=$entry["Configuration"];
                        $found=true;
                        }
                    }
                if ($found==false)
                    {   // wenn noch nicht gefunden dann die dritte Ebene untersuchen
                    if ($debug) echo "   Dritte Ebene untersuchen für $index / ".$entry["ParentID"]."\n";
                    foreach ($directory as $ind1 => $needle1)
                        {
                        //print_r($needle1);
                        foreach ($directory as $ind => $needle)
                            {                
                            if ($debug) echo "      suche in $ind $ind1 \n";
                            if (isset($directory[$ind][$ind1][$entry["ParentID"]])) $directory[$ind][$ind1][$entry["ParentID"]][$index][0]=$entry["Configuration"];
                            }
                        }
                    }   
                }
            }
        return ($directory);
        }           

    /* ipsOps::getMediaListbyType, Mit Medialist arbeiten. Sind alle Objekte mit Typ Media, Nutzung der zusätzlichen Features 
     */
    function getMediaListbyType($type, $debug=false)
        {
        $medias=IPS_GetMediaList();
        $mediaFound=array();    
        if ($debug) echo "Anzahl Eintraege Medialist ".count($medias)."\n";
        foreach ($medias as $media)
            {
            $mediaType=IPS_GetMedia($media)["MediaType"];
            if ($mediaType==$type) $mediaFound[]=$media;
            if ($debug) 
                {
                echo " $media ";
                switch ($mediaType)
                    {
                    case 0:
                        echo "Formular";
                        break;
                    case 1:
                        echo "Bild    ";
                        break;
                    case 2:
                        echo "Ton     ";
                        break;
                    case 3:
                        echo "Stream  ";
                        break;
                    case 4:
                        echo "Chart   ";
                        break;
                    case 5:
                        echo "Dokument";
                        break;
                    default:
                        echo "unknown ";
                        break;
                    }
                $objectR=$media;
                echo "   ".IPS_GetName($objectR);
                while ($objectR=IPS_GetParent($objectR))
                    {
                    echo ".".IPS_GetName($objectR);
                    }
                echo ".".IPS_GetName($objectR);
                echo "             ".IPS_GetMedia($media)["MediaFile"];
                echo "\n";
                }
            }
        return($mediaFound);
        }

    /***************
     *
     * ipsOps::configWebfront, das Ini File auslesen und als Array zur verfügung stellen, es wird nur der modulManager benötigt 
     * die Zuweisung ist Fix 
     *          Administrator   ->  WFC10
     *          User            ->  WFC10user
     *          Mobile          ->  Mobile
     *          Retro           ->  Retro
     * die Kachelvisualisiserung hat noch keine Ini Dateien
     *          
     ******************************/

    function configWebfront($moduleManager, $debug=false)
        {
        $result=array();
        $modulhandling = new ModuleHandling();		// true bedeutet mit Debug
        $alleInstanzen = $modulhandling->getInstancesByType(6);                 // alle Visualisiserungen
        foreach ($alleInstanzen as $index => $instanz)
            {
            $instance=IPS_GetInstance($instanz["OID"]);
            $result[IPS_GetName($instanz["OID"])]["ConfigId"]=$instance["InstanceID"];
            if ($debug) echo "Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz["OID"]),25)." ID : ".$instance["InstanceID"]."  (".$instanz["OID"].")\n";
            }
        /*echo "done.\n";
        $alleInstanzen = IPS_GetInstanceListByModuleID('{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}');
        foreach ($alleInstanzen as $instanz)
            {
            $instance=IPS_GetInstance($instanz);
            $result[IPS_GetName($instanz)]["ConfigId"]=$instance["InstanceID"];
            if ($debug) echo "Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz),20)." ID : ".$instance["InstanceID"]."  (".$instanz.")\n";
            } */
        $RemoteVis_Enabled    = $moduleManager->GetConfigValueDef('Enabled', 'RemoteVis', false);
        if ($RemoteVis_Enabled)
            {
            if ($debug) echo "RemoteVis is enabled.\n";
            $result["RemoteVis"] = true;
            }

        $WFC10_Enabled        = $moduleManager->GetConfigValueDef('Enabled', 'WFC10',false);
        if (strtoupper($WFC10_Enabled)=="FALSE") $WFC10_Enabled=false;
        $result["Administrator"]["Enabled"] = $WFC10_Enabled;
        if ($debug) echo "Wert vom Administrator Webfront $WFC10_Enabled\n";
        $TabPaneItem    = $moduleManager->GetConfigValueDef('TabPaneItem', 'WFC10',false);          //TabPaneItem="WebCameraTPA", so ist es im Webfront abgespeichert
        if ($TabPaneItem !== false) $result["Administrator"]["TabPaneItem"] = $TabPaneItem;
        if ($WFC10_Enabled)
            {
            $Path        	 = $moduleManager->GetConfigValueDef('Path', 'WFC10',false);
            if ($Path) $result["Administrator"]["Path"] = $Path;
            $TabPaneParent  = $moduleManager->GetConfigValueDef('TabPaneParent', 'WFC10',false);        //TabPaneParent="roottp", gleich über der Wurzel
            if ($TabPaneParent !== false) $result["Administrator"]["TabPaneParent"] = $TabPaneParent;
            $TabPaneName    = $moduleManager->GetConfigValueDef('TabPaneName', 'WFC10',false);          // TabPaneName="" in der ersten Reihe gibt es nur Bilder/Icons keine Namen
            if ($TabPaneName !== false) $result["Administrator"]["TabPaneName"] = $TabPaneName;
            $TabPaneIcon    = $moduleManager->GetConfigValueDef('TabPaneIcon', 'WFC10',false);          // TabPaneIcon="Camera" wichtig, das Icon zum Wiedererkennen
            if ($TabPaneIcon !== false) $result["Administrator"]["TabPaneIcon"] = $TabPaneIcon;
            $TabPaneOrder   = $moduleManager->GetConfigValueDef('TabPaneOrder', 'WFC10',false);      // TabPaneOrder="10" wo soll das Icon in der obersten Leiste stehen  
            if ($TabPaneOrder !== false) $result["Administrator"]["TabPaneOrder"] = $TabPaneOrder;
            $TabItem        = $moduleManager->GetConfigValueDef('TabItem', 'WFC10',false);              // TabItem="Monitor" nächste Reihe, Gliederung der Funktionen
            if ($TabItem !== false) $result["Administrator"]["TabItem"] = $TabItem;
            $TabName        = $moduleManager->GetConfigValueDef('TabName', 'WFC10',false);              // TabName
            if ($TabName !== false) $result["Administrator"]["TabName"] = $TabName;
            $TabIcon        = $moduleManager->GetConfigValueDef('TabIcon', 'WFC10',false);              // TabIcon="Window"
            if ($TabIcon !== false) $result["Administrator"]["TabIcon"] = $TabIcon;
            $TabOrder       = $moduleManager->GetConfigValueDef('TabOrder', 'WFC10',false);              
            if ($TabOrder !== false) $result["Administrator"]["TabOrder"] = $TabOrder;
            }

        $WFC10User_Enabled    = $moduleManager->GetConfigValueDef('Enabled', 'WFC10User',false);
        if (strtoupper($WFC10User_Enabled)=="FALSE") $WFC10User_Enabled=false;
        $result["User"]["Enabled"] = $WFC10User_Enabled;
        $TabItem        = $moduleManager->GetConfigValueDef('TabItem', 'WFC10User',false);              // TabItem="Monitor" nächste Reihe, Gliederung der Funktionen
        if ($TabItem !== false) $result["User"]["TabItem"] = $TabItem;
        if ($WFC10User_Enabled)
            {        
            $Path        	 = $moduleManager->GetConfigValueDef('Path', 'WFC10User',false);
            if ($Path) $result["User"]["Path"] = $Path;
            $TabPaneItem    = $moduleManager->GetConfigValueDef('TabPaneItem', 'WFC10User',false);          //TabPaneItem="WebCameraTPA", so ist es im Webfront abgespeichert
            if ($TabPaneItem !== false) $result["User"]["TabPaneItem"] = $TabPaneItem;
            $TabPaneParent  = $moduleManager->GetConfigValueDef('TabPaneParent', 'WFC10User',false);        //TabPaneParent="roottp", gleich über der Wurzel
            if ($TabPaneParent !== false) $result["User"]["TabPaneParent"] = $TabPaneParent;
            $TabPaneName    = $moduleManager->GetConfigValueDef('TabPaneName', 'WFC10User',false);          // TabPaneName="" in der ersten Reihe gibt es nur Bilder/Icons keine Namen
            if ($TabPaneName !== false) $result["User"]["TabPaneName"] = $TabPaneName;
            $TabPaneIcon    = $moduleManager->GetConfigValueDef('TabPaneIcon', 'WFC10User',false);          // TabPaneIcon="Camera" wichtig, das Icon zum Wiedererkennen
            if ($TabPaneIcon !== false) $result["User"]["TabPaneIcon"] = $TabPaneIcon;
            $TabPaneOrder   = $moduleManager->GetConfigValueDef('TabPaneOrder', 'WFC10User',false);      // TabPaneOrder="10" wo soll das Icon in der obersten Leiste stehen  
            if ($TabPaneOrder !== false) $result["User"]["TabPaneOrder"] = $TabPaneOrder;
            $TabItem        = $moduleManager->GetConfigValueDef('TabItem', 'WFC10User',false);              // TabItem="Monitor" nächste Reihe, Gliederung der Funktionen
            if ($TabItem !== false) $result["User"]["TabItem"] = $TabItem;
            $TabName        = $moduleManager->GetConfigValueDef('TabName', 'WFC10User',false);              // TabName
            if ($TabName !== false) $result["User"]["TabName"] = $TabItem;
            $TabIcon        = $moduleManager->GetConfigValueDef('TabIcon', 'WFC10User',false);              // TabIcon="Window"
            if ($TabIcon !== false) $result["User"]["TabIcon"] = $TabIcon;
            $TabOrder       = $moduleManager->GetConfigValueDef('TabOrder', 'WFC10User',false);              
            if ($TabOrder !== false) $result["User"]["TabOrder"] = $TabOrder;            
            }

        $Mobile_Enabled        = $moduleManager->GetConfigValueDef('Enabled', 'Mobile',false);
        if (strtoupper($Mobile_Enabled)=="FALSE") $Mobile_Enabled=false;
        $result["Mobile"]["Enabled"] = $Mobile_Enabled;        
        if ($Mobile_Enabled)
            {        
            $Path        	 = $moduleManager->GetConfigValueDef('Path', 'Mobile',false);
            if ($Path) $result["Mobile"]["Path"] = $Path;
            $PathOrder     = $moduleManager->GetConfigValueDef('PathOrder', 'Mobile',false);
            if ($PathOrder !== false) $result["Mobile"]["PathOrder"] = $PathOrder;
            $PathIcon      = $moduleManager->GetConfigValueDef('PathIcon', 'Mobile',false);
            if ($PathIcon !== false) $result["Mobile"]["PathIcon"] = $PathIcon;
            $Name          = $moduleManager->GetConfigValueDef('Name', 'Mobile',false);
            if ($Name !== false) $result["Mobile"]["Name"] = $Name;
            $Order         = $moduleManager->GetConfigValueDef('Order', 'Mobile',false);
            if ($Order !== false) $result["Mobile"]["Order"] = $Order;
            $Icon          = $moduleManager->GetConfigValueDef('Icon', 'Mobile',false);            
            if ($Icon !== false) $result["Mobile"]["Icon"] = $Icon;
            }
        $Retro_Enabled        = $moduleManager->GetConfigValueDef('Enabled', 'Retro',false);
        if ($Retro_Enabled)
            {        
            $Path        	 = $moduleManager->GetConfigValueDef('Path', 'Retro',false);
            if ($Path) $result["Retro"]["Path"] = $Path;
            }
        return ($result);
        }

    /* input ist das outcome von configWebfront
     * nur Ausgabe der Config wenn enabled, es wird nichts konfiguriert
     *
     */
    function writeConfigWebfrontAll($config)
        {
        echo "Überblick Konfiguration Webfront:\n";
        if ( (isset($config["Administrator"]["Enabled"])) && ($config["Administrator"]["Enabled"]) )
            {
            echo "   Webfront Administrator Enabled\n";
            echo $this->writeConfigWebfront($config["Administrator"],"      ");
            }
        if ( (isset($config["User"]["Enabled"])) && ($config["User"]["Enabled"]) )
            {
            echo "   Webfront User Enabled\n";
            echo $this->writeConfigWebfront($config["User"],"      ");
            }
        if ( (isset($config["Mobile"]["Enabled"])) && ($config["Mobile"]["Enabled"]) )
            {
            echo "   Webfront Mobile Enabled\n";
            echo $this->writeConfigWebfront($config["Mobile"],"      ");
            }
        if ( (isset($config["Retro"]["Enabled"])) && ($config["Retro"]["Enabled"]) )
            {
            echo "   Webfront Retro Enabled\n";
            echo $this->writeConfigWebfront($config["Retro"],"      ");
            }
        }

    /* ein Webfront ausgeben
     * Administrator, User
     */
    function writeConfigWebfront($config,$ident="")
        {
        $result=""; 
		if (isset($config["Path"]))           $result.=$ident."Path          : ".$config["Path"]."\n";
		if (isset($config["ConfigId"]))       $result.=$ident."ConfigID      : ".$config["ConfigId"]."  (".IPS_GetName(IPS_GetParent($config["ConfigId"])).".".IPS_GetName($config["ConfigId"]).")\n";		
		if (isset($config["TabPaneItem"]))    $result.=$ident."TabPaneItem   : ".$config["TabPaneItem"]."\n";
		if (isset($config["TabPaneParent"]))  $result.=$ident."TabPaneParent : ".$config["TabPaneParent"]."\n";
		if (isset($config["TabPaneName"]))    $result.=$ident."TabPaneName   : ".$config["TabPaneName"]."\n";
		if (isset($config["TabPaneIcon"]))    $result.=$ident."TabPaneIcon   : ".$config["TabPaneIcon"]."\n";
		if (isset($config["TabPaneOrder"]))   $result.=$ident."TabPaneOrder  : ".$config["TabPaneOrder"]."\n";
		if (isset($config["TabItem"]))        $result.=$ident."TabItem       : ".$config["TabItem"]."\n";
		if (isset($config["TabName"]))        $result.=$ident."TabName       : ".$config["TabName"]."\n";
		if (isset($config["TabIcon"]))        $result.=$ident."TabIcon       : ".$config["TabIcon"]."\n";
		if (isset($config["TabOrder"]))       $result.=$ident."TabOrder      : ".$config["TabOrder"]."\n";	 
        return ($result);      
        }

    /* ipsOps, verwendet array_multisort, array wird nach dem key orderby sortiert
     * Ergebnis der Berechnungen ist sortarray aber sortiert wird inputarray, das inputarray besteht aus Zeilen und Spalten, die Spalte assoziert mit dem Key
     * zuerst alle Zeilen und Spalten durchgehen, es wird ein neues Array mit der Spalte als Key und seinem Wert angelegt, das heisst pro zeile ein Wert
     * array_multisort nimmt das sortArray mit dem orderby Key als Input für den Sortierungsalgorythmus und sortiert ensprechend das inputArray
     * als Returnwert wird üblicherweise das inputArray verwendet, return sortArray nur als Hilfestellung
     *
     * es muss ein zweidimensionales array mit Zeilen und Spalten sein
     * zuerst die Zeilen und die Spalten durchgehen und ein Array mit den sortierenden Elementen anlegen
     *
     */
    function intelliSort(&$inputArray, $orderby, $sort=SORT_ASC, $debug=false)
        {
        $first=true;
        $sortArray = array(); 
        if ($sort === false) $sort=SORT_ASC;
        if ($orderby === false) return (false);         // Spalten Key nachdem sortiert werden soll
        if (is_array($inputArray))
            {
            if ($debug) echo "intellisort: ".sizeof($inputArray)." Zeilen. Order by $orderby. Sort $sort.\n";
            if (sizeof($inputArray)===0) return($inputArray);                 
            foreach($inputArray as $index => $entry)              // alle Spalten zeilenweise durchgehen
                {
                if ((is_array($entry))===false) return false; 
                if ($debug && $first) { echo str_pad($index,5)."   ".sizeof($entry)." Spalten\n"; $first=false; }
                foreach($entry as $key=>$value)
                    { 
                    if (is_array($value)) { echo "intellisort, input array mehr als zweidimensional : ".json_encode($entry)."\n"; return (false); }
                    if(!isset($sortArray[$key])) $sortArray[$key] = array();  
                    $sortArray[$key][$index] = strtoupper($value);                          // Speicherung mit Index und strtoupper hinzugefügt, kann auch parametrierbar werden
                    } 
                } 
            array_multisort($sortArray[$orderby],$sort,SORT_STRING,$inputArray);        // inputArray basierend auf sortArray.orderby sortieren, wird Teil von sortArray
            return($sortArray);
            }
        else return false;
        }

    /* ipsOps, array serialize to Php 
     *
     * liest die keys der ersten Ebene und rekursiv ruft es dieselbe routine für weitere Ebenen auf
     * erstellt einen php array Definition für das echte array
     *
     * arrayInput   ist das array als array formattiert
     * text         ist der String in dem das php formatierte array hineinkopiert wird
     * depth        gibt die Anzahl der bereits erfolgten rekursiven Aufrufe wieder
     *
     */
    function serializeArrayAsPhp(&$arrayInput, &$text, $depth = 0, $configInput=0, $debug=false)
        {
        if ($debug && ($depth==0)) echo "\nserializeArrayAsPhp aufgerufen:\n";
        $arrayStart=true;
        $config=array();
        if (is_array($configInput))
            {
            if (isset($configInput["ident"])) $ident=$configInput["ident"];
            else 
                {
                $ident=$depth*10;
                $configInput["ident"]=$ident;
                }
            if (isset($configInput["start"])) $arrayStart=$configInput["start"];          // wenn root mit array(       ); einschliessen
            $config=$configInput;
            }
        else 
            {
            $ident=$configInput;        // ident als str_pad("",$ident)
            $config["ident"]=$ident;
            }
        $items = array();       // Zwischenspeicher

        if ($arrayStart)
            {
            if ($debug) echo "array("; 
            $text .= "array("; 
            }
        /* alle Eintraeg des Array durchgehen, sind immer key value Pärchen, zuerst die sub array abarbeiten und dann die einzelnen Pärchen drucken */
        foreach($arrayInput as $key => &$value)             // foreach mit referenz, der Eintrag wird verändert
            {
            if(is_array($value))
                {
                if ($debug) echo "\n".str_pad(" ",$ident)."\"$key\" => ";
                $text .= "\n".str_pad(" ",$ident)."\"$key\" => ";
                $configInput=$config;
                $configInput["ident"] += 10; $configInput["start"]=true;
                $this->serializeArrayAsPhp($value, $text, $depth+1, $configInput, $debug);

                //if ($debug) echo str_pad(" ",$ident+5)."),\n"; 
                //$text .= str_pad(" ",$ident+5)."),\n"; 
                }
            else
                {
                $items[$key] = $value;
                }
            }

        if(count($items) > 0)           // wenn es Werte gibt  'key' => 'value'
            {
            $prefix = "";
            foreach($items as $key => &$value)
                {
                if ($debug) echo "\n".str_pad(" ",$ident).$prefix . '\'' . $key . '\' => \''.$value.'\',';
                $text .= "\n".str_pad(" ",$ident).$prefix . '\'' . $key . '\' => \''.$value.'\',';
                $prefix = "";
                }
            }

        if ($depth>0) 
            {
            if ($debug) echo "\n".str_pad(" ",$ident+10).')';
            $text .= "\n".str_pad(" ",$ident+10).')';    
            if ($debug) echo ",";
            $text .= ",";
            }
        else            // root
            {
            if ($arrayStart)
                {
                if ($debug) echo "\n".str_pad(" ",$ident+10).')';
                $text .= "\n".str_pad(" ",$ident+10).')';
                if ($debug) echo ";\n";
                $text .= ";\n";
                }
            else 
                {
                if ($debug) echo "\n".str_pad(" ",$ident+10);                    
                $text .= "\n".str_pad(" ",$ident+10);
                }
            }

        return $text;
        } 

    /* ipsOps, serialize array 
     */
    function serialize_array(&$array, $root = '$root', $depth = 0)
        {
        $items = array();

        foreach($array as $key => &$value)
            {
            if(is_array($value))
                {
                serialize_array($value, $root . '[\'' . $key . '\']', $depth + 1);
                }
            else
                {
                $items[$key] = $value;
                }
            }

        if(count($items) > 0)
            {
            echo $root . ' = array(';

            $prefix = '';
            foreach($items as $key => &$value)
                {
                echo $prefix . '\'' . $key . '\' => \'' . addslashes($value) . '\'';
                $prefix = ', ';
                }
            echo ');' . "\n";
            }
        }

    /* ipsOps, array serialize to Javascript 
     *
     * liest die keys der ersten Ebene und rekursiv ruft es dieselbe routine für weitere Ebenen auf
     * erstellt eine javascript object array Definition 
     *
     * arrayInput   ist das array als array formattiert
     * text         ist der String in dem das javascript formatierte object array hineinkopiert wird
     *
     * text ist der Anfang der array definition, wie zum beispiel var segmente =
     *
     */
    function serializeArrayAsJavascript(&$arrayInput, &$text, $debug=false)
        {
        $arrayStart=false;
        $items = array();       // Zwischenspeicher

        if ($debug) echo "["; 
        $text .= "["; 

        /* alle Eintraeg des Array durchgehen, sind immer key value Pärchen, zuerst die sub array abarbeiten und dann die einzelnen Pärchen drucken */
        foreach($arrayInput as $value)             // foreach mit referenz, der Eintrag wird verändert
            {
            if(is_array($value))
                {
                if ($debug) echo "{";
                $text .= "{";
                foreach ($value as $field => $entry)
                    {
                    if ($debug) echo "$field : $entry,";
                    $text .= "$field : $entry,";
                    }
                if ($debug) echo "},\n";
                $text .= "},\n";
                }
            else
                {
                if ($debug) echo "$value,";
                $text .= "$value,";
                }
            }
        if ($debug) echo "];\n"; 
        $text .= "];\n"; 
        return $text;
        } 

	/** ipsOps::emptyCategory, Löschen des Inhalts einer Kategorie inklusve Inhalt
	 *
	 * Die Funktion löscht den gesamtem Inhalt einer Kategorie
	 *
	 * @param integer $CategoryId ID der Kategory
	 *
	 */
	function emptyCategory($CategoryId,$config=false,$debug=false) 
        {
        if ($config===false) $config=array();
        if ($debug) echo "ipsOps:emptyCategory aufgerufen mit $CategoryId (".IPS_GetName($CategoryId)."). Config ist ".json_encode($config)."\n";
		if ($CategoryId==0) 
            {
            echo "ipsOps:emptyCategory, Error, its not allowed to  delete Root Category 0 of IP Symcon Tree!!!\n";    
			Error ("Root Category CANNOT be deleted!!!");
		    }

		$ChildrenIds = IPS_GetChildrenIDs($CategoryId);
		foreach ($ChildrenIds as $ObjectId) 
            {
            $subchildren=IPS_GetChildrenIDs($ObjectId);    
            if (sizeof($subchildren)>0 )
                {
                if ($debug) echo "Subchildren found, recursively delete\n";
                $this->emptyCategory($ObjectId) ;
                }
            if (IPS_GetObject($ObjectId)["ObjectType"]==0) 
                {
                $this->emptyCategory($ObjectId) ;  
                if ( (isset($config["deleteCategories"])) && ($config["deleteCategories"]) ) DeleteObject($ObjectId);
                }
			else DeleteObject($ObjectId);
		    }
		Debug ("Empty Category ID=$CategoryId");
	    }

    /* ipsOps::createVariableByName as class function with additional features
     * Variable oder Kategorie wird nur angelegt wenn sie noch nicht vorhanden ist
     *
     */

    function createVariableByName($parentID, $name, $type, $profile=false, $ident=false, $position=0, $action=false, $default=false)
        {
        //echo "Position steht auf $position.\n";
        //echo "CreateVariableByName: $id $name $type $profile $ident $position $action\n";
        /* type steht für 0 Boolean 1 Integer 2 Float 3 String */
        
        $VariableId = @IPS_GetVariableIDByName($name, $parentID);
        if ($VariableId === false)
            {
            echo "Create Variable Name $name Type $type in $parentID:\n";
            $VariableId = @IPS_CreateVariable($type);
            if ($VariableId === false ) throw new Exception("Cannot CreateVariable with Type $type");
            IPS_SetParent($VariableId, $parentID);
            IPS_SetName($VariableId, $name);
            if ( ($profile) && ($profile !== "") ) { IPS_SetVariableCustomProfile($VariableId, $profile); }
            if ( ($ident) && ($ident !=="") ) {IPS_SetIdent ($VariableId , $ident );}
            if ( $action && ($action!=0) ) { IPS_SetVariableCustomAction($VariableId,$action); }        
            if ($default !== false) SetValue($VariableId, $default);
            IPS_SetInfo($VariableId, "this variable was created by script #".$_IPS['SELF']." ");
            }
        else 
            {
            $VariableData = IPS_GetVariable($VariableId);
            $objectInfo   = IPS_GetObject($VariableId); 
            if ($VariableData['VariableType'] <> $type)
                {
                IPSLogger_Err(__file__, "CreateVariableByName, $VariableId ($name) Type ".$VariableData['VariableType']." <> \"$type\". Delete and create new.");
                IPS_DeleteVariable($VariableId); 
                $VariableId=CreateVariableByName($parentID, $name, $type, $profile, $ident, $position, $action);  
                $VariableData = IPS_GetVariable ($VariableId);            
                }
            if ($profile && ($VariableData['VariableCustomProfile'] <> $profile) )
                {
                //Debug ("Set VariableProfile='$Profile' for Variable='$name' ");
                echo "Set VariableProfile='$profile' for Variable='$name' \n";
                $result=@IPS_SetVariableCustomProfile($VariableId, $profile);
                if ($result==false) 
                    {
                    echo "CreateVariableByName, $VariableId ($name) Type ".$VariableData['VariableType']." and new Profile $profile produce error, do not match.\n";
                    IPSLogger_Err(__file__, "CreateVariableByName, $VariableId ($name) Type ".$VariableData['VariableType']." and new Profile $profile produce error, do not match.");
                    }
                }	
            if ($action && ($VariableData['VariableCustomAction'] <> $action) )
                {
                //Debug ("Set VariableCustomAction='$Action' for Variable='$Name' ");
                echo "Set VariableCustomAction='$action' for Variable='$name' \n";
                IPS_SetVariableCustomAction($VariableId, $action);
                }
            if ($ident && ($objectInfo['ObjectIdent'] <> $ident) )
                {
                //Debug ("Set VariableCustomAction='$Action' for Variable='$Name' ");
                echo "Set VariableIdent='$ident' for Variable='$name' \n";
                IPS_SetIdent($VariableId, $ident);
                }
    
            }
        IPS_SetPosition($VariableId, $position);
	    $this->includefile.='"'.$name.'" => array("OID"     => \''.$VariableId.'\','."\n".
					'                       "Name"    => \''.$name.'\','."\n".
					'                       "Type"    => \''.$type.'\','."\n".
					'                       "Profile" => \''.$profile.'\'),'."\n";        
        return $VariableId;
        }

    function updateIncludeFile($VariableId)
        {
        $name=IPS_GetName($VariableId);
        $variableType=IPS_GetVariable($VariableId);
        $type=$variableType["VariableType"];
        if (isset($variableType["VariableProfile"]))                $profile=$variableType["VariableProfile"];
        elseif (isset($variableType["VariableCustomProfile"])) $profile=$variableType["VariableCustomProfile"];
        else $profile="";

	    $this->includefile.='"'.$name.'" => array("OID"     => \''.$VariableId.'\','."\n".
					'                       "Name"    => \''.$name.'\','."\n".
					'                       "Type"    => \''.$type.'\','."\n".
					'                       "Profile" => \''.$profile.'\'),'."\n";        
        }

    function getIncludeFile()
        {
	    $includefile = $this->includefile.');'."\n";
	    $includefile.='}'."\n".'?>';
        return $includefile;
        }

    /* einfache getVariableId Function
     * vertauschte Parameter :-) und ein false ohne Fehlermeldung
     *
     */
    function getVariableIDByName($parentID, $name)
        {
        return(@IPS_GetVariableIDByName($name, $parentID));    
        }

    /* einfache CreateCategory Function
     */
    function createCategoryByName($parentID, $name, $position=0)
        {
        $vid = @IPS_GetCategoryIDByName($name, $parentID);
        if($vid === false)
            {
            $vid = IPS_CreateCategory();
            IPS_SetParent($vid, $parentID);
            IPS_SetName($vid, $name);
            IPS_SetInfo($vid, "this category was created by script #".$_IPS['SELF']." ");
            }
        IPS_SetPosition($vid, $position);
        return $vid;
        }

    /* einfache getCategoryId Function
     * vertauschte Parameter :-) und ein false ohne Fehlermeldung
     */
    function getCategoryIdByName($parentID, $name)
        {
        return(@IPS_GetCategoryIDByName($name, $parentID));
        }


	/**
	 *
	 * Command trimmen, damit es in einer Zeile ausgegeben werden kann, Befehl wird oft formatiert für bessere Lesbarkeit
	 *
	 * @return string[] Event Konfiguration
	 */
	function trimCommand($command) 
		{
	    $kommandotrim=array();
        $kommandogruppe=explode(";",$command);
        foreach ($kommandogruppe as $index => $kommando)
            {
            $befehlsgruppe=explode(",",$kommando);
            foreach ( $befehlsgruppe as $count => $befehl)
                {
                $result=trim($befehl);
                if ($result != "")
                    {
                    //echo "   ".$index." ".$count."  ".$result."\n ";
                    $kommandotrim[$index][$count]=$result;
                    }
                }
            }
        $entry3="";  $semi="";  
        //print_r($kommandotrim);
        foreach ($kommandotrim as $kommando)
            {
            //print_r($kommando);
            $comma="";
            $entry3.=$semi;
            if ($semi=="") $semi=";"; 
            foreach ($kommando as $befehl)
               {
               //echo $befehl;
               $entry3.=$comma.$befehl;
               if ($comma=="") $comma=",";
               }
           }
    	return ($entry3);
	    }


    /* ipsOps::AdjustTimeFormat , einen zeitstempel anpassen mit datetime format 
     * format   Ymd         4 Jahr 2 monat 2 Tag, nicht vorkommende Formatierungszeichen werden auf Default gesetzt
     * Beispiel Ergebnis ist der TimeStamp für
     *    1.1.Jahr 00:00 wenn als Format nur Y angegeben wird
     *    Day.Month.Year 00:00 wenn als Format Ymd angegeben wird
     *
     * aktuell nur Ymd und Y unterstützt, siehe nächste Routine
     */

    public function adjustTimeFormat($time,$format,$debug=false)
        {
        $string=date($format,$time);                                                // eine Zeitstempel formatieren, zB Ymd  20231203 für den 3.Dezember 2023
        $newTime = $this->strtotimeFormat($string,$format,$debug);                  // und dann wieder zu einem Zeitstempel machen
        return ($newTime);
        }


    /* ipsOps::strtotimeFormat aus einem String eine Uhrzeit als time machen, format bestimmt die Anordnung
     * format   Ymd         4 Jahr 2 monat 2 Tag
     */

    public function strtotimeFormat($string,$format,$debug=false)
        {
        $hour=0;
        $minute=0;
        $second=0;
        $month=1;
        $day=1;
        $year=1970;
        switch ($format)
            {
            case "YmdH":
                $year  = intval(substr($string,0,4));
                $month = intval(substr($string,4,2));
                $day   = intval(substr($string,6,2));
                $hour  = intval(substr($string,8,2));
                break;
            case "Ymd":
                $year  = intval(substr($string,0,4));
                $month = intval(substr($string,4,2));
                $day   = intval(substr($string,6,2));
                break;
            case "Ym":
                $year  = intval(substr($string,0,4));
                $month = intval(substr($string,4,2));
                break;
            case "Y":
                $year  = intval(substr($string,0,4));
                break;                
            }
        if ($debug) echo "mktime($hour,$minute,$second,$month,$day,$year)\n";
        return (mktime($hour,$minute,$second,$month,$day,$year));
        }


    }           // ende class ipsOps

/* summary of commands aroud the command net.exe
 * maybe useful to have them on the same place
 */
class netOps
    {


    protected $sysOps,$netDrive;

    function __construct($netdrive=false)
        {
        $this->sysOps = new sysOps(); 
        $dosOps=new dosOps();
        if ($netdrive) 
            {
            $netdrive=$dosOps->correctDirName($netdrive);
            $this->netDrive=$netdrive."net.exe";
            }
        else $this->netDrive="C:/Windows/System32/net.exe";   
        echo "netOps using command ".$this->netDrive."\n";
        } 

    /* several steps to mount a network drive. Use same user 
     * this is System User not the logggedin user or administrator, usually session identifier 0
     *
     */
    public function sharedDrives()
        {
        $resultSystemInfo=$this->sysOps->ExecuteUserCommand($this->netDrive,"share", true, true,0);  
        return ($resultSystemInfo);
        }

    /* wichtig ist System User und das Laufwerk muss geshared werden
     *
     */
    public function mountDrive($server, $drive, $username, $password)
        {
        $resultSystemInfo=$this->sysOps->ExecuteUserCommand($this->netDrive,"use \\\\".$server."\\".$drive." /user:".$username." ".$password, false, true,0);            // hat funktioniert, besser als map drive !!
        return ($resultSystemInfo);
        }


    }


/*****************************************************************
 *
 *  Funktionen rund um das Disk Operating System für Windows und soll bald auch vollständig für UNIX funktionieren
 *  Befehl ExecuteUserCommand und einige andere Befehle die potentielle Ergebnisse evaluieren müssen neu gekapselt werden
 *
 *  ExecuteUserCommand          verwendet entweder IPSEXECUTE oder IPSEXECUTEEX, abhängig wie IPS gestartet wurde, als System user oder als Administrtor
 *  getWmicsProcessList
 *  checkProcess                verwendet folgende private functions
 *      getProcessList
 *      getTaskList
 *      getJavaList
 *  getProcessListFull
 *  getSystemInfo
 *  checkProcess
 *
 *  getNiceFileSize
 *  formatSize
 *
 *  getServerMemoryUsage
 *  readHardDisk
 *
 */

class sysOps
    { 

    function getChromeVersionWindows_IPS($debug=false): ?string {
        $tempDir = sys_get_temp_dir();
        if ($debug) echo "getChromeVersionWindows_IPS, use $tempDir for starting ps scripts.\n";
        $ps1 = $tempDir . DIRECTORY_SEPARATOR . 'get_chrome_version.ps1';
        $out = $tempDir . DIRECTORY_SEPARATOR . 'get_chrome_version.txt';

        // PowerShell-Skript: Registry prüfen, sonst Dateiversion, heredoc commandline
        $psScript = <<<'PS'
$ErrorActionPreference = 'SilentlyContinue'

# 1) Registry-Pfade (systemweit + 32-bit auf 64-bit)
$regPaths = @(
'HKLM:\Software\Google\Chrome\BLBeacon',
'HKLM:\Software\WOW6432Node\Google\Chrome\BLBeacon'
)
foreach ($p in $regPaths) {
try {
    $v = (Get-ItemProperty -Path $p -Name version -ErrorAction Stop).version
    if ($v) { Write-Output $v; exit 0 }
} catch {}
}

# 2) Fallback: Dateiversion von chrome.exe
$exePaths = @(
'C:\Program Files\Google\Chrome\Application\chrome.exe',
'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe'
)
foreach ($e in $exePaths) {
if (Test-Path $e) {
    $v = (Get-Item $e).VersionInfo.ProductVersion
    if ($v) { Write-Output $v; exit 0 }
}
}

exit 1
PS;

        file_put_contents($ps1, $psScript);
        @unlink($out);

        // PowerShell ausführen: schreibt Version in Textdatei
        // Falls shell_exec in deinem IP-Symcon-PHP blockiert ist, nutze IPS_Execute.
        $cmd = 'powershell -NoProfile -ExecutionPolicy Bypass -File "' . $ps1 . '" > "' . $out . '"';
        $ok = false;

        // Versuch 1: shell_exec
        $result = shell_exec($cmd);
        $ok = file_exists($out) && filesize($out) > 0;

        // Versuch 2 (IP-Symcon): IPS_Execute mit Warten auf Abschluss
        if (!$ok && function_exists('IPS_Execute')) {
            // Programm, Parameter, Arbeitsverzeichnis, warten
            IPS_Execute('powershell', '-NoProfile -ExecutionPolicy Bypass -File "' . $ps1 . '" > "' . $out . '"', '', true);
            $ok = file_exists($out) && filesize($out) > 0;
        }

        if (!$ok) {
            return null;
        }

        $version = trim(file_get_contents($out));
        // Cleanup
        @unlink($ps1);
        @unlink($out);

        // Versionsformat validieren (z. B. 131.0.6778.86)
        if (preg_match('/^\d+\.\d+\.\d+\.\d+$/', $version)) {
            return $version;
        }
        return null;
    }


    /* sysOps, IPS_ExecuteEX funktioniert nicht wenn der IP Symcon Dienst statt mit dem SystemUser bereits als Administrator angemeldet ist 
     * Parameter für den Aufruf
     *    command   Befehl gemeinsam mit absolutem Pfad
     *
     */
    public function ExecuteUserCommand($command,$parameter="",$show=false,$wait=false,$session=-1,$debug=false)
        {
        if (dosOps::getKernelPlattform()=="WINDOWS")            // does not use instantiated data, no construct needed, unix or windows file structure expected
            {
            if ($debug) echo "ExecuteUserCommand $command \n";
            $result=@IPS_ExecuteEx($command, $parameter, $show, $wait, $session); 
            if ($result===false) 
                {
                try
                    {
                    $result=@IPS_Execute($command, $parameter, $show, $wait);   
                    }
                catch (Exception $e) 
                    { 
                    echo "Catch Exception, Fehler bei $e.\n";
                    }
                if ($debug) echo "Ergebnis IPS_Execute nach retry $result \n";  
                }
            else if ($debug) echo "Ergebnis IPS_ExecuteEx $result \n"; 
            }
        else echo "UNIX Plattform, Windows Befehle nicht relevant.\n";
        return ($result);                                    
        }

    /*****************************************************************
     * sysOps, von checkProcess verwendet, funktioniert nur für Windows
     * wenn filename übergeben wird, dieses file öffnen, von UTF-16 auf fixed 8Bit ASCII komvertieren
     * alternativ wmic mit IPS_Execute öffnen, ??? wird aber nicht funktionieren
     * ein paar linefeeds rausnehmen und wieder als process.txt speichern
     *
     * die aktuell gestarteten Dienste werden mit wmic process list erfasst
     *
     * dann das wmic Format auflösen, mit fixed tabs zwischen den Spalten, geht mittlerweile besser
     *
     */

    private function getProcessList($filename=false,$debug=false)
        {
        //$debug=true;
        $dosOps = new dosOps();    
        $systemDir     = $dosOps->getWorkDirectory();        
        $processList=array();        
        $result="";
        if ($filename)  
            {
            if (file_exists($filename))
                {
                $handle4=fopen($filename,"r");
                $i=0;
                if ($debug) echo "getProcessList, die aktuell gestarteten Programme werden aus der Datei $filename erfasst.\n";
                while (($line=fgets($handle4)) !== false) 
                    {
                    $line=mb_convert_encoding($line,"ASCII","UTF-16");                      // UTF-8 ist ein Multibyteformat, damit funktionieren keine strpos und substr Befehle mehr
                    if ($debug) echo str_pad($i,2)." | ".strlen($line)." | $line";
                    $result .= $line;
                    if ($i++>10000) break;
                    }
                fclose($handle4);
                if ($debug)  echo "    -> $i Zeilen eingelesen.\n";
                }
            else if ($debug) echo "getProcessList, die aktuell gestarteten Programme können NICHT aus der Datei $filename erfasst werden.\n";
            }
        else    
            {
            if ($debug) echo "getProcessList, die aktuell gestarteten Dienste werden erfasst.\n";
            $result=IPS_EXECUTE("c:/windows/system32/wbem/wmic.exe","process list", true, true);
            }

        $trans = array("\x0D\x0A\x0D\x0A" => "\x0D");
        $result = strtr($result,$trans);
        $handle=fopen($systemDir."process.txt","w");
        fwrite($handle,$result);
        fclose($handle);

        $firstLine=true;
        $ergebnis=explode("\x0D",$result);
        foreach ($ergebnis as &$resultvalue)
            {
            if ($firstLine==true)
                {
                $posCommandline=strpos($resultvalue,'CommandLine');
                $posCSName=strpos($resultvalue,'CSName');
                $posDescription=strpos($resultvalue,'Description');
                $posExecutablePath=strpos($resultvalue,'ExecutablePath');
                $posExecutionState=strpos($resultvalue,'ExecutionState');
                $posHandle=strpos($resultvalue,'Handle');
                $posHandleCount=strpos($resultvalue,'HandleCount');
                $posInstallDate=strpos($resultvalue,'InstallDate');
                //echo 'CommandLine    : '.$posCommandline."\n";
                //echo 'CSName         : '.$posCSName."\n";
                //echo 'Description    : '.$posDescription."\n";
                //echo 'ExecutablePath : '.$posExecutablePath."\n";
                //echo 'ExecutionState : '.$posExecutionState."\n";
                //echo 'Handle         : '.$posHandle."\n";
                //echo 'HandleCount    : '.$posHandleCount."\n";
                //echo 'InstallDate    : '.$posInstallDate."\n";
                $firstLine=false;
                }
            $value=$resultvalue;
            //echo $value;
            $resultvalue=array();
            $resultvalue['Commandline']=trim(substr($value,$posCommandline,$posCSName));
            $resultvalue['CSName']=rtrim(substr($value,$posCSName,$posDescription-$posCSName));
            $resultvalue['Description']=rtrim(substr($value,$posDescription,$posExecutablePath-$posDescription));
            $resultvalue['ExecutablePath']=rtrim(substr($value,$posExecutablePath,$posExecutionState-$posExecutablePath));
            $resultvalue['ExecutionState']=rtrim(substr($value,$posExecutionState,$posHandle-$posExecutionState));
            $resultvalue['Handle']=rtrim(substr($value,$posHandle,$posHandleCount-$posHandle));
            $resultvalue['HandleCount']=rtrim(substr($value,$posHandleCount,$posInstallDate-$posHandleCount));
            $resultvalue['InstallDate']=rtrim(substr($value,$posInstallDate,13));
            }
        unset($resultvalue);
        //print_r($ergebnis);
        //echo "Insgesamt stehen ".sizeof($ergebnis)." Zeilen zur Bearbeitung an.\n";        
        $LineProcesses="";
        foreach ($ergebnis as $valueline)
            {
            //echo $valueline['Commandline'];
            if ((substr($valueline['Commandline'],0,3)=="C:\\") or (substr($valueline['Commandline'],0,3)=='"C:')or (substr($valueline['Commandline'],0,3)=='C:/') or (substr($valueline['Commandline'],0,3)=='C:\\')  or (substr($valueline['Commandline'],0,3)=='"C:'))
                {
                //echo "****\n";
                $process=$valueline['ExecutablePath'];
                $pos=strrpos($process,'\\');
                $process=substr($process,$pos+1,100);
                if (($process=="svchost.exe") or ($process=="lsass.exe") or ($process=="csrss.exe")or ($process=="SMSvcHost.exe")  or ($process=="WmiPrvSE.exe")  )
                    {
                    $processList[]=$process;                        
                    }
                else
                    {
                    //echo $process."  Pos : ".$pos."  \n";
                    //$processes.=$valueline['ExecutablePath']."\n";
                    $LineProcesses.=$process.",";
                    $processList[]=$process;
                    }
                }
            else 
                {
                //echo "\n";
                }
            }

        return ($processList);
        }

   /*****************************************************************
     * sysOps, von getProcessListFull verwendet, nutzt fileOps
     * die aktuell gestarteten Programme werden erfasst
     * findet auch Java Processe die unter java.exe laufen
     *
     *
     */

    private function getWmicsProcessList($filename,$debug=false)
        {
        if ($debug) echo "getWmicsProcessList mit $filename \n";
        $wmics=array();
        $fileOps = new fileOps($filename);
        $result = $fileOps->readFileFixed("UTF-16",[],1000,$debug);           // First Line selbst finden
        foreach ($result as $entry)
            {
            if (isset($entry["Caption"]))
                {
                if (strtolower($entry["Caption"])==="java.exe") 
                    {
                    //print_R($entry);
                    $commandlets = explode(" ",$entry["CommandLine"]);
                    //print_r($commandlets);
                    foreach ($commandlets as $i => $command) 
                        {
                        if ( ($i>0) && (strlen($command)>1) && (substr($command,0,1) != "-") ) $wmics[]=$command;
                        }
                    }
                else $wmics[]=$entry["Caption"];
                }
            }
        return($wmics);
        }

    /*****************************************************************
     * sysOps, von checkProcess verwendet
     * die aktuell gestarteten Programme werden erfasst
     * entweder Abfrage selbst, oder aus einem Filenamen
     */

    private function getTaskList($filename=false,$debug=false)
        {
        //$debug=true;
        $dosOps = new dosOps();    
        $systemDir     = $dosOps->getWorkDirectory();           
        $taskList=array();
        $result="";
        if ($filename)  
            {
            if (file_exists($filename))
                {
                $handle4=fopen($filename,"r");
                $i=0;
                if ($debug) echo "getTaskList, die aktuell gestarteten Programme werden aus der Datei $filename erfasst.\n";
                while (($line=fgets($handle4)) !== false) 
                    {
                    if ($debug) echo "$i | ".strlen($line)." | $line\n";
                    $result .= $line;
                    if ($i++>10000) break;
                    }
                fclose($handle4);
                }
            else if ($debug) echo "getTaskList, die aktuell gestarteten Programme können NICHT aus der Datei $filename erfasst werden.\n";
            }
        else    
            {
            if ($debug) echo "getTaskList, die aktuell gestarteten Programme werden erfasst.\n";
            else $result=IPS_EXECUTE("c:/windows/system32/tasklist.exe","", true, true);                    // vorerst nur aufrufen wenn nicht im Debug Mode
            }
        //echo $result;

        //$trans = array("\x0D\x0A" => "\x0D");
        //$result = strtr($result,$trans);
        $handle=fopen($systemDir."tasks.txt","w");
        fwrite($handle,$result);
        fclose($handle);

        $firstLine=0;
        $ergebnis=explode("\x0A",$result);
        //print_r($ergebnis);
        foreach ($ergebnis as &$resultvalue)
            {
            //echo $resultvalue;
            if ($firstLine<3)
                {
                $pos=strpos($resultvalue,'Abbildname');
                if ($pos === false)
                    {
                    }
                else
                    {
                    $posAbbild=$pos;
                    $posPID=strpos($resultvalue,'PID')-5;
                    $posSitzung=strpos($resultvalue,'Sitzungsname');
                    $posSitzNr=strpos($resultvalue,'Sitz.-Nr.')-2;
                    $posSpeicher=strpos($resultvalue,'Speichernutzung');

                    //echo 'Abbildname    : '.$posAbbild."\n";
                    //echo 'PID           : '.$posPID."\n";
                    //echo 'Sitzung       : '.$posSitzung."\n";
                    //echo 'SitzungsNr    : '.$posSitzNr."\n";
                    //echo 'Speicher      : '.$posSpeicher."\n";
                    }
                }
            else
                {
                $value=$resultvalue;
                $resultvalue=array();
                $resultvalue['Abbildname']=trim(substr($value,$posAbbild,$posPID));
                $resultvalue['PID']=rtrim(substr($value,$posPID,$posSitzung-$posPID));
                $resultvalue['Sitzung']=rtrim(substr($value,$posSitzung,$posSitzNr-$posSitzung));
                $resultvalue['ExecutablePath']=rtrim(substr($value,$posSitzNr,$posSpeicher-$posSitzNr));
                $resultvalue['ExecutionState']=rtrim(substr($value,$posSpeicher,15));
                }
            $firstLine+=1;
            }
        unset($resultvalue);
        // if ($debug) print_r($ergebnis);

        foreach ($ergebnis as $valueline)
            {
            if (isset($valueline['Abbildname'])==true)
                {
                $process=$valueline['Abbildname'];
                //echo "**** ".$process."\n";
                if (($process=="svchost.exe") or ($process=="lsass.exe") or ($process=="csrss.exe") or ($process=="SMSvcHost.exe") or ($process=="WmiPrvSE.exe")  )
                    {
                    $taskList[]=$process;                        // oder rausnehmen
                    }
                else
                    {
                    $taskList[]=$process;
                    }
                }
            }
        return ($taskList);
        }

    /*****************************************************************
     * sysOps, von checkProcess verwendet
     * die aktuell gestarteten Java Programme werden erfasst
     *
     */
    public function getJavaList($filename=false,$debug=false)
        {
        if ($debug) echo "getJavaList($filename,... aufgerufen.\n";
        $lines=0;
        $javas=array();
        if ($filename)  
            {
            if (file_exists($filename))
                {            
                $handle4=fopen($filename,"r");
                if ($debug) echo "Java Processe die aktiv sind, lese $filename : \n";
                $javas=array();
                while (($result=fgets($handle4)) !== false) 
                    {
                    $lines++;
                    $java=explode(" ",$result);
                    if ($debug)
                        {
                        if ($lines==1) echo "Textformat ".mb_detect_encoding($result)."\n";
                        if ($lines<10) echo count($java)." Spalten : $result \n";
                        }
                    $javas[$java[0]]=trim($java[1]);
                    }
                fclose($handle4);
                }
            }
        //print_R($javas);
        if ($debug) echo "In total $lines Lines had been read and ".count($javas)." processes had been found.\n";
        return ($javas);
        }

    /* get result from systeminfo aufruf
     */
    private function getSystemInfo($filename=false,$debug=false)
        {
        if ($debug) echo "getSystemInfo($filename,... aufgerufen.\n";
        $lines=0; $result="";
        if ($filename)  
            {
            if (file_exists($filename))
                {            
                $handle4=fopen($filename,"r");
                while (($iline=fgets($handle4)) !== false) 
                    {
                    $line = iconv('cp437', 'utf-8', $iline);
                    $type=mb_detect_encoding($iline,"auto",true);
                    //if ($debug) echo str_pad($i,2)." | ".strlen($line)." | $type | $line";
                    $result .= $line;
                    if ($lines++>10000) break;
                    }
                fclose($handle4);
                }
            }
        if ($debug) echo "In total $lines Lines had been read.\n";
        return ($result);
        }

    /***********************************************************************************
     *
     * sysOps::getProcessListFull
     * eine Liste der aktuell aktiven Prozesse auslesen, funktioniert nur für Windows
     * auch Java jdk berücksichtigen, wird von Watchdog Library getActiveProcesses aufgerufen
     * es wird ein array aus filenamen übergeben, alles Ergebnisse von process Abfragen
     * Verschiedene Typen:
     *      Tasklist
     *      WmicsProcesslist
     *
     * ruft folgende Routinen auf:
     *      getSystemInfo, SystemInfo
     *      getTaskList
     *      getWmicsProcessList   
     *      getProcessList
     *      getJavaList
     *
     */


    public function getProcessListFull($filename=array(),$debug=false)
        {
        if ($debug) 
            {
            echo "Aufruf getProcessListFull, die folgenden Dateien auswerten:\n";
            print_R($filename);
            }
        $tasklist=array(); $process=array(); $javas=array(); $wmics=array(); 
        if (isset($filename["SystemInfo"])) 
            {
            if ($filename["SystemInfo"] !== false) $systeminfo = $this->getSystemInfo($filename["SystemInfo"], $debug);
            $subnet="10.255.255.255";
            $OperationCenter=new OperationCenter($subnet);              // ein Router zum Datenauslesen, sonst Ausgabe "config Router empty."
            $OperationCenter->SystemInfo($systeminfo,$debug);           // verwende file Input
            }
        if (isset($filename["Tasklist"])) 
            {
            if ($filename["Tasklist"] !== false) $tasklist = $this->getTaskList($filename["Tasklist"], $debug);
            if ($debug) echo "Tasklist in ".$filename["Tasklist"]." mit ".sizeof($tasklist)." Zeilen gefunden. File Size : ".$this->getNiceFileSize(filesize($filename["Tasklist"]))." Last modified: ".date("d.m.Y H:i:s",filemtime($filename["Tasklist"]))."\n";
            }
        if (isset($filename["Processlist"]))        // wmic Format Abfrage
            {
            if ($filename["Processlist"] !== false) $process = $this->getWmicsProcessList($filename["Processlist"],$debug);            // bessere Abfrage, einheitliches Format        
            if ($debug) echo "Processlist in ".$filename["Processlist"]." mit ".sizeof($process)." Zeilen gefunden. File Size : ".$this->getNiceFileSize(filesize($filename["Processlist"]))." Last modified: ".date("d.m.Y H:i:s",filemtime($filename["Processlist"]))."\n";
            }
        /*else 
            {
            $process = $this->getProcessList();
            if ($debug) echo "Default Abfrage. Processlist ".sizeof($process)." Zeilen gefunden.\n";
            }*/
        if ( (isset($filename["Javalist"])) && ($filename["Javalist"] !== false) ) 
            {
            $javas = $this->getJavaList($filename["Javalist"],$debug);
            if ($debug) echo "Javalist in ".$filename["Javalist"]." mit ".sizeof($javas)." Zeilen gefunden. File Size : ".$this->getNiceFileSize(filesize($filename["Javalist"]))." Last modified: ".date("d.m.Y H:i:s",filemtime($filename["Javalist"]))."\n";
            }    
        if ( (isset($filename["Wmiclist"])) && ($filename["Wmiclist"] !== false) ) 
            {
            $wmics = $this->getWmicsProcessList($filename["Wmiclist"],$debug);
            if ($debug) echo "Wmiclist in ".$filename["Wmiclist"]." mit ".sizeof($wmics)." Zeilen gefunden. File Size : ".$this->getNiceFileSize(filesize($filename["Wmiclist"]))." Last modified: ".date("d.m.Y H:i:s",filemtime($filename["Wmiclist"]))."\n";
            }
        //print_r($wmics);

        $processes = array_merge($tasklist,$process,$javas,$wmics);            
        sort($processes,SORT_NATURAL | SORT_FLAG_CASE);
       
        // gleiche Prozesse aus der Tabelle nehmen
        $processesFound=array();
        $prevProcess="";
        foreach ($processes as $process)
            {
            //print_r($process);
            if ($prevProcess != $process)
                {
                $prevProcess = $process;
                $processesFound[]=$process;
                }
            }
        return($processesFound);
        }

    /***********************************************************************************
     *
     * sysOps, eine Liste der aktuell aktiven Prozesse auslesen
     * die Prgramme die in processStart übergeben wurden, überprüfen ob sie enthalten sind
     * wenn eine Prozessliste übergeben wird werden diese verwendet
     *
     */

    public function checkProcess($processStart, $processesFound=array(), $debug=false)
        {
        $init=true;
        if (sizeof($processesFound)>0)
            {
            if ($debug) echo "checkprocess für ".sizeof($processesFound)." Prozesse aufgerufen:\n";                
            foreach ($processesFound as $process)
                {
                foreach ($processStart as $key => &$start)
                    {
                    $length=strlen($key);
                    $processEach=substr($process,0,$length);
                    //if ($init) echo "$processEach versus $key\n";                        
                    if ( ($processEach==$key) || (strtoupper($processEach)==strtoupper($key)) )
                        {
                        $start="Off";
                        if ($debug) echo "   $process, start=off.\n"; 
                        }
                    }
                $init=false;                    
                unset($start);
                }
            }
        else
            {
            $processes=$this->getProcessList();
            sort($processes);
            if ($debug) print_r($processes);

            foreach ($processes as $process)
                {
                foreach ($processStart as $key => &$start)
                    {
                    if ( ($process==$key) || (strtoupper($process)==strtoupper($key)) )
                        {
                        $start="Off";
                        }
                    }
                unset($start);
                }
            //print_r($processStart);

            $processes=$this->getTaskList();
            sort($processes);
            if ($debug) print_r($processes);        
            foreach ($processes as $process)
                {
                foreach ($processStart as $key => &$start)
                    {
                if ($process==$key)
                    {
                    $start="Off";
                    }
                    }
                unset($start);
                }
            }                
        return($processStart);
        }

    /********
     *
     * sysOps, getNiceFileSize, formatSize
     *
     * zum Formattieren von Byte Angaben, beide Routinen machen das selbe auf ähnliche Weise
     * formatSize arbeitet immer mit 1024, getNicefileSize unterscheidet, da scheinbar jetzt Mega, Giga, Terra wieder auf mehrfache von 1000 gehen
     *
     *********************/

    function getNiceFileSize($bytes, $binaryPrefix=true) 
        {
        if ($binaryPrefix) 
            {
            $unit=array('B','KiB','MiB','GiB','TiB','PiB');
            if ($bytes==0) return '0 ' . $unit[0];
            return @round($bytes/pow(1024,($i=floor(log($bytes,1024)))),2) .' '. (isset($unit[$i]) ? $unit[$i] : 'B');
            } 
        else 
            {
            $unit=array('B','KB','MB','GB','TB','PB');
            if ($bytes==0) return '0 ' . $unit[0];
            return @round($bytes/pow(1000,($i=floor(log($bytes,1000)))),2) .' '. (isset($unit[$i]) ? $unit[$i] : 'B');
            }
        }

    /* sysOps, formatSize
     */
    function formatSize($value,$komma=2)
        {
        if ($value <1024) $result = number_format($value,2). " Byte";
        elseif ($value <(1024*1024)) $result = number_format(($value/1024),2)." kByte";
        elseif ($value <(1024*1024*1024)) $result = number_format(($value/1024/1024),2)." MByte";
        elseif ($value <(1024*1024*1024*1024)) $result = number_format(($value/1024/1024/1024),2)." GByte";
        else $result = number_format(($value/1024/1024/1024/1024),2)." TByte";
        
        return $result;
        }

    /********
     * sysOps
     * Returns used memory (either in percent (without percent sign) or free and overall in bytes)
     *
     *****************************/

    function getServerMemoryUsage($getPercentage=true)
        {
        $memoryTotal = null;
        $memoryFree = null;

        if (stristr(PHP_OS, "win")) 
            {
            // Get total physical memory (this is in bytes)
            $cmd = "wmic ComputerSystem get TotalPhysicalMemory";
            @exec($cmd, $outputTotalPhysicalMemory);

            // Get free physical memory (this is in kibibytes!)
            $cmd = "wmic OS get FreePhysicalMemory";
            @exec($cmd, $outputFreePhysicalMemory);

            if ($outputTotalPhysicalMemory && $outputFreePhysicalMemory) 
                {
                // Find total value
                foreach ($outputTotalPhysicalMemory as $line) 
                    {
                    if ($line && preg_match("/^[0-9]+\$/", $line)) 
                        {
                        $memoryTotal = $line;
                        break;
                        }
                    }

                // Find free value
                foreach ($outputFreePhysicalMemory as $line) 
                    {
                    if ($line && preg_match("/^[0-9]+\$/", $line)) 
                        {
                        $memoryFree = $line;
                        $memoryFree *= 1024;  // convert from kibibytes to bytes
                        break;
                        }   
                    }
                }   
            }
        else
            {
            if (is_readable("/proc/meminfo"))
                {
                $stats = @file_get_contents("/proc/meminfo");

                if ($stats !== false) 
                    {
                    // Separate lines
                    $stats = str_replace(array("\r\n", "\n\r", "\r"), "\n", $stats);
                    $stats = explode("\n", $stats);

                    // Separate values and find correct lines for total and free mem
                    foreach ($stats as $statLine) 
                        {
                        $statLineData = explode(":", trim($statLine));

                        //
                        // Extract size (TODO: It seems that (at least) the two values for total and free memory have the unit "kB" always. Is this correct?
                        //

                        // Total memory
                        if (count($statLineData) == 2 && trim($statLineData[0]) == "MemTotal") 
                            {
                            $memoryTotal = trim($statLineData[1]);
                            $memoryTotal = explode(" ", $memoryTotal);
                            $memoryTotal = $memoryTotal[0];
                            $memoryTotal *= 1024;  // convert from kibibytes to bytes
                            }

                        // Free memory
                        if (count($statLineData) == 2 && trim($statLineData[0]) == "MemFree") 
                            {
                            $memoryFree = trim($statLineData[1]);
                            $memoryFree = explode(" ", $memoryFree);
                            $memoryFree = $memoryFree[0];
                            $memoryFree *= 1024;  // convert from kibibytes to bytes
                            }
                        }
                    }
                }
            }

        if (is_null($memoryTotal) || is_null($memoryFree)) 
            {
            return null;
            } 
        else 
            {
            if ($getPercentage) 
                {
                return (100 - ($memoryFree * 100 / $memoryTotal));
                } 
            else 
                {
                return array( "total" => $memoryTotal, "free" => $memoryFree, );
                }
            }
        }

    /* sysOps
     *
     *
     **************/

    public function readHardDisk($debug=false)
        {
        /* 0 = Unknown
        1 = No Root Directory
        2 = Removable Disk
        3 = Local Disk
        4 = Network Drive
        5 = Compact Disc
        6 = RAM Disk

        / options of get
        ohne	nette Tabelle, lesbar für Menschen, ohne besonderes Trennzeichen , schaut aus wie bei /all
        /value  schreibt die Objekt=Wert Paare untereinander, mehrere Leerzeilen als trennung zum nächsten Objekt
        
        */

        $festplatte=array();
        $id=0;
        exec('wmic logicaldisk get deviceid, volumename, description, drivetype, freespace, size',$catch);
		$head=true;
		foreach($catch as $line)
			{
			if ($debug) echo $line."\n";
			//$result=explode(" ",$line); print_r($result);
			
			// zerlegt die Zeichenkette an Stellen mit beliebiger Anzahl von
			// Kommata oder Leerzeichen, die " ", \r, \t, \n und \f umfassen
			$schluesselwoerter = preg_split("/[\s,]+/", $line);
			//print_r($schluesselwoerter);
			if ($head) 
				{
				$index=$schluesselwoerter;
				$head=false;
				}
			else
				{
				foreach ($schluesselwoerter as $num => $schluesselwort)
					{
					if ( strpos($schluesselwort,":")==1) 
						{
						if ($debug) echo "     ->DeviceId gefunden auf $num.\n"; 
						$j=0;
						$description="";
						for ($i=0;$i<sizeof($schluesselwoerter);$i++)
							{
							if ($i < $num) $description .=$schluesselwoerter[$i];
							elseif ($i==$num)
								{
								$festplatte[$id][$index[$j++]]=$description;
								$festplatte[$id][$index[$j++]]=$schluesselwoerter[$i];
								}
							else $festplatte[$id][$index[$j++]]=$schluesselwoerter[$i];
							}
						}
					}
				$id++;
				}
			}

        if ($debug) print_r($festplatte);

        foreach ($festplatte as $entry)
            {
            if ( ($entry["DriveType"]>1) && ($entry["DriveType"]<5) )
                {
                echo "   ".$entry["DeviceID"]."  ";
                if (isset($entry["Size"]))
                    {
                    $size=$entry["Size"];
                    $free=$entry["FreeSpace"];
                    echo "  ".$this->formatSize($free,2)." from ".$this->formatSize($size,2)." free. Empty ".number_format(($free/$size)*100,2)."%\n";
                    }
                else echo "\n";
                }
            }
        return($festplatte);
        }


    } // ende class sysOps

/*****************************************************************
 *
 */

class phpOps
    {

    public $classes=array();

    public function load_classes()    // get class hierarchy
        {
        $childrens = array();
        foreach(get_declared_classes() as $class)
            {  
            $childrens[$class]["Parent"]=get_parent_class($class);
            }
        ksort($childrens);
        foreach ($childrens as $child => $data)
            {
            if ( (isset($data["Parent"])) && ($data["Parent"] != "") )
                {
                $parent = $data["Parent"];
                $childrens[$parent]["Childrens"][]=$child;    
                }   
            }
        $this->classes=$childrens;
        }    
    
    /* nicht optimal dass sich das Format ändert
     */
    public function filter_classes($filter="DetectHandler",$debug=false)
        {
        $indent=""; $output=array();               // filter geht nur auf root items
        foreach ($this->classes as $child => $data)
            {
            if ($child==$filter)
                {
                if ( (isset($data["Parent"])) && ($data["Parent"] == "") )          // es ist ein root parent, weitermachen
                    {
                    if ($debug) echo $indent.str_pad($child,55)."  \n";
                    $output["."]=$child;
                    if (isset($data["Childrens"]))                                  // der children hat
                        {
                        foreach ($data["Childrens"] as $index => $nextchild)
                            { 
                            $output[$nextchild] = $this->treeform($this->classes,$nextchild,$indent."  ");
                            }
                        }
                    }
                }
            }
        $this->classes=$output;
        }

    function treeform($childrens,$nextchild,$indent)
        {
        $output=array();
        $data=$childrens[$nextchild];
        $output["."]=$nextchild;
        //echo $indent.str_pad($nextchild,55)."  \n";
        if (isset($data["Childrens"]))                                  // der children hat
            {
            foreach ($data["Childrens"] as $index => $nextchild)
                { 
                $output[$nextchild] = $this->treeform($childrens,$nextchild,$indent."  ");
                }
            }
        return ($output);
        }

    public function get_classes()
        {
        return ($this->classes);
        }

    }


/*****************************************************************
 *
 * verschiedene Routinen im Zusammenhang mit File Operationen
 *
 *  getWorkDirectory            Windows ist es C:/scripts/
 *  replaceWorkDirectory        not implemented
 *  getUserDirectory
 *  evaluateOperatingSystem
 *  getOperatingSystem          anhand der Logging Konfiguration herausfinden welches Betriebssystem
 *
 *  setMaxScriptTime
 *  fileIntegrity               überprüfen ob das File den php Koventionen entspricht
 *
 *  findfiles                   wie fileavailable, aber hier aus einem array die Dateien herausfiltern
 *  fileAvailable               eine Datei in einem Verzeichnis suchen, auch mit Wildcards
 *  dirAvailable                ein Verzeichnis in einem oder mehreren Verzeichnissen finden
 *  mkdirtree
 *  latestChange
 *  readdirToArray              ein Verzeichnis samt Unterverzeichnisse einlesen und als Array zurückgeben
 *     dirToArray                  verwendet für das rekursive aufrufen
 *  readdirtoStat               nur statistische Informationen über das Verzeichnis zurückmelden
 *     dirToStat                   verwendet für das rekursive aufrufen
 *  writeDirStat
 *  correctDirName              einem Verzeichnisbaum ein Backslash oder Slash anhängen, sonst wäre die letzte Position eventuell auch eine Datei
 *  convertDirName              to DOS or LINUX style
 *  rrmdir                      ein Verzeichnis rekursiv loeschen
 *  readFile                    eine Datei ausgeben
 *  deleteFile
 *  moveFile
 *  copyIfNeeded
 *  readSourceDir
 *  readDirtoCheck
 */

class dosOps
    {


    /*  dosOps, C: scripts kann nicht auf allen Rechnern verwendet werden. 
     *  parametrierbar machen. Unterschiede Unix und Windows rausarbeiten
     * Auf einer Unix Maschine (Docker)
     *      Kernel Dir seit IPS 5.3. getrennt abgelegt : /var/lib/symcon/
     *      Kernel Install Dir ist auf : /usr/share/symcon/
     *      Kernel Working Directory ist auf :  /var/script/symcon/
     *
     */

    public function getWorkDirectory()
        {
        IPSUtils_Include ('IPSComponentLogger.class.php', 'IPSLibrary::app::core::IPSComponent::IPSComponentLogger');	                
        $logging=new Logging();
        $config=$logging->get_IPSComponentLoggerConfig();
        //echo "GetWorkDirectory: .json_encode($config["BasicConfigs"])."\n";
        $verzeichnis=$config["BasicConfigs"]["SystemDir"];
        if ($verzeichnis != "")
            {
            $ls=$this->readdirToArray($verzeichnis);
            if ($ls===false) echo "********Fehler Verzeichnis $verzeichnis nicht vorhanden.\n";
            }
        /*  $verzeichnis="C:/scripts/";
            $ls=$this->readdirToArray($verzeichnis);
            if ($ls===false) 
                {
                echo "    UNIX System. Anderes privates Verzeichnis.\n";
                $verzeichnis="/var/script/symcon/";
                $ls=$this->readdirToArray($verzeichnis);
                if ($ls===false) echo "   Fehler, Docker Container Pfad nicht richtig konfiguriert.\n";
                }       */
        return($verzeichnis);
        }

    /* dosOps, not implemented now
     */
    public function replaceWorkDirectory()
        {

        }

    /* dosOps, noch ein typisches Verzeichnis, das des Users
     */
    public function getUserDirectory()
        {
        IPSUtils_Include ('IPSComponentLogger.class.php', 'IPSLibrary::app::core::IPSComponent::IPSComponentLogger');	                
        $logging=new Logging();
        $config=$logging->get_IPSComponentLoggerConfig();
        //echo "GetWorkDirectory: .json_encode($config["BasicConfigs"])."\n";
        $verzeichnis=$config["BasicConfigs"]["UserDir"];
        if ($verzeichnis != "")
            {
            $ls=$this->readdirToArray($verzeichnis);
            if ($ls===false) echo "********Fehler Verzeichnis $verzeichnis nicht vorhanden.\n";
            }
        /*  $verzeichnis="C:/scripts/";
            $ls=$this->readdirToArray($verzeichnis);
            if ($ls===false) 
                {
                echo "    UNIX System. Anderes privates Verzeichnis.\n";
                $verzeichnis="/var/script/symcon/";
                $ls=$this->readdirToArray($verzeichnis);
                if ($ls===false) echo "   Fehler, Docker Container Pfad nicht richtig konfiguriert.\n";
                }       */
        return($verzeichnis);
        }

    /* dosOps::evaluateOperatingSystem
     *  Anhand von einer Configuration oder
     *  durch Test von C:/Scripts herausfinden ob Unix oder Windows system
     echo IPS_GetKernelDir();
        // Beispielausgabe:
        // Windows
        // ab Version 5.3
        C:\ProgramData\Symcon\
        // bis Version 5.2
        C:\Programme\IP-Symcon\

        // Linux, RaspberryPi
        /var/lib/symcon/
        
        // MacOS
        /Library/Application Support/Symcon/
     */
    public function evaluateOperatingSystem()           // eigene Routine, sonst gibt es einen Kreisläufer bei Logging
        {
        $directory=IPS_GetKernelDir();
        //echo "getOperatingSystem from this directory $directory:\n";                
        $pos1=strpos($directory,"/");
        if ($pos1===0) return("UNIX");          // nur Linux hat das / am Anfang
        else return("WINDOWS");
        }

    /* dosOps::getOperatingSystem
     * anhand der Logging Konfiguration herausfinden welches Betriebssystem
     *
     */
    public function getOperatingSystem()
        {
        IPSUtils_Include ('IPSComponentLogger.class.php', 'IPSLibrary::app::core::IPSComponent::IPSComponentLogger');	                
        $logging=new Logging();
        $config=$logging->get_IPSComponentLoggerConfig();
        switch (strtoupper($config["BasicConfigs"]["OperatingSystem"]))
            {
            case "WINDOWS":
                return("WINDOWS");
                break;           
            case "UNIX":
                return("UNIX");
                break;           
            default:
                echo "dosOps::getOperatingSystem, Error, do not know ".$basicConfigs["OperatingSystem"].".\n";
                return (false);
                break;
            }
        }


    /* dosOps::getKernelPlattform 
     * anhand der Symcon Information herausfinden welches Betriebssystem
     * kapselt detailliertere Symcon Funktion
     */
    public static function getKernelPlattform()
        {
        switch (strtoupper(IPS_GetKernelPlatform()))
            {
            case "WINDOWS":
                return("WINDOWS");
                break;           
            case "UNIX":
            case "SYMBOX":
            case "UBUNTU":
            case "UBUNTU (DOCKER)":
            case "RASPERRY PI":
            case "RASPERRY PI (DOCKER)":
            case "MAC":
                return("UNIX");
                break;           
            default:
                echo "dosOps::getKernelPlattform, Error, do not know ".IPS_GetKernelPlatform().".\n";
                return (false);
                break;
            }
        }

    /* dosOps, ini_set funktioniert bei Linux Systemen scheinbar nicht mehr, daher hier zentralisiseren
     */
    public function setMaxScriptTime($time)
        {
        if ($this->evaluateOperatingSystem()=="WINDOWS")
            {
            ini_set('max_execution_time', $time);          // max. Scriptlaufzeit definieren
            }
        }

    /*
     * dosOps, überprüfen ob das File den php Koventionen entspricht
     */
    function fileIntegrity($fullDir,$fileName)
        {
        $dir = $this->readdirToArray($fullDir);
            //echo $fullDir."\n";
            //print_r($dir);
        $key = array_search ($fileName,$dir);
        //echo "Filename EvaluateHardware_Configuration.inc.php gefunden auf Pos $key \n";
        $fileNameFull = $fullDir.$fileName;
        $fileContent = file_get_contents($fileNameFull, true);
        //echo $fileContent;

        $search1='<?php';
        $search2='?>';
        $pos1 = strpos($fileContent, $search1);
        $pos2 = strpos($fileContent, $search2);

        /* echo "\n=================================\n";
        echo "Gefunden wurde $pos1 und $pos2.\n";   */

        if (($pos1 === false) || ($pos2 === false)) return (false);
        else return (true);
        }

    /* compare function from github copilot
     * the two input files need to exist
     * the compare ignore the line endings and the white spaces
     *
     */
    public function fileCompare($file1,$file2,$diffFile, $debug=false) 
        {
        if (!file_exists($file1) || !file_exists($file2)) {
            throw new Exception("One or both files do not exist.");
        }

        $content1 = file($file1);
        $content2 = file($file2);

        if ($content1 === false || $content2 === false) {
            throw new Exception("Error reading one or both files.");
        }
        
        // Normalize line endings and trim whitespace
        $content1 = array_map('trim', str_replace(array("\r\n", "\r", "\n"), "\n", $content1));
        $content2 = array_map('trim', str_replace(array("\r\n", "\r", "\n"), "\n", $content2));

        $diff = array_diff($content1, $content2);
        //echo "fileCompare $file1 ".sizeof($content1)." $file2 ".sizeof($content2)." $diffFile ".sizeof($diff)."\n";
        if ($debug) echo "fileCompare ".sizeof($content1)." --> ".sizeof($content2)." : ".sizeof($diff)."\n";

        /*
        if (empty($diff)) {
            return "Files are identical.";
        } else {
            file_put_contents($diffFile, implode("", $diff));
            return "Differences written to " . $diffFile;
            }  */
        return $diff;
        }

    /* dosOps::findfiles, wie fileavailable, aber hier aus einem array die Dateien herausfiltern
     * kann Wildcards *, *.
     * files ist ein array, index=>filename
     * Ergebnis is filestoread
     *
     */
    function findfiles($files,$filename,$debug=false)
        {
        $filesToRead=false;   
        $ignoreCase=true;         
        if (trim($filename)=="*") 
            {
            if ($debug) echo "findfiles, alle Dateien nehmen : ".json_encode($files)."\n";
            $filesToRead=$files;
            //print_R($files);                                 
            }
        else
            {
            $pos=strpos($filename,"*.");
            if ( $pos === false )
                {
                if ($debug) echo "findfiles, fileAvailable: wir suchen nach dem Filenamen \"".$filename."\"\n";
                $detName=true;
                $detExt=false;
                }
            else
                {
                $filename=substr($filename,$pos+1,20);
                if ($debug) echo "findfiles, fileAvailable: wir suchen nach der Extension \"*".$filename."\"\n";
                $detExt=true;
                }
            foreach ($files as $fileEntry)
                { 
                if (is_array($fileEntry))
                    {
                    if (isset($fileEntry["Filename"])) $file=$fileEntry["Filename"];
                    else $file="unknown";
                    }   
                else $file=$fileEntry;                        
                if ($detExt == false)
                    {
                    /* Wir suchen einen Filenamen */
                    if ($file == $filename)
                        {
                        $status=true;
                        $filesToRead[]=$file;
                        }
                    //echo $file."\n";
                    }
                else
                    {
                    /* Wir suchen eine Extension, filename ist die extension */
                    //echo $file."\n";
                    if ($ignoreCase) $pos = stripos($file,$filename);
                    else
                        {
                        $pos = strpos($file,$filename);
                        //if ($pos===false) $pos = strpos(strtoupper($file),strtoupper($filename));
                        }
                    if ( ($pos > 0 ) )
                        {
                        $len = strlen($file)-strlen($filename)-$pos;
                        //echo "Filename \"".$file."\" gefunden. Laenge Extension : ".$len." ".$pos."\n";
                        if ( $len == 0 ) 
                            {
                            $status=true; 
                            $filesToRead[]=$file;                                            
                            }
                        }
                    } 
                }    
            }                       
        return ($filesToRead);
        }


    /* dosOps::findfilesRecursive
     * wie findfiles aber rekursive Implementierung
     * für array 
     */
    function findFilesRecursive(&$result,$path,$list,$target="*",$indent="",$debug=false)
        {
        $pos=strpos($target,"*.");
        if ( $pos === false )
            {
            // echo "findItem, wir suchen nach dem Filenamen \"".$target."\"\n";
            $detExt=false;
            }
        else
            {
            $targetext=substr($target,$pos+1,20);
            // echo "findItem, wir suchen nach der Extension \"*".$target."\"\n";
            $detExt=true;
            $ignoreCase=true;
            }            
        foreach ($list as $dir => $item)
            {   
            if (is_array($item)) 
                {
                if ($debug) echo $indent."$dir \n";
                $this->findFilesRecursive($result,$path.DIRECTORY_SEPARATOR.$dir,$item,$target,$indent."  "); 
                }
            else 
                {
                $count=sizeof($result);
                if ($detExt)
                    {
                    /* Wir suchen eine Extension, filename ist die extension */
                    if ($ignoreCase) $pos = stripos($item,$targetext);
                    else
                        {
                        $pos = strpos($item,$targetext);
                        //if ($pos===false) $pos = strpos(strtoupper($file),strtoupper($filename));
                        }
                    if ( ($pos > 0 ) )
                        {
                        $len = strlen($item)-strlen($targetext)-$pos;
                        //echo "Filename \"".$file."\" gefunden. Laenge Extension : ".$len." ".$pos."\n";
                        if ( $len == 0 ) 
                            {
                            $result[$count]["Filename"]=$item;
                            $result[$count]["Path"]=$path;
                            if ($debug) echo $indent."$count $path".DIRECTORY_SEPARATOR."$item \n";                                        
                            }
                        }
                    } 
                elseif ( ($item==$target) || (trim($target)=="*") )
                    {   
                    $result[$count]["Filename"]=$item;
                    $result[$count]["Path"]=$path;
                    if ($debug) echo $indent."$count $path".DIRECTORY_SEPARATOR."$item \n";
                    }
                }
            }
        }

    /* dosOps::fileAvailable
     *
     * einen Filenamen , auch mit Wildcards, in einem Verzeichnis suchen
     * liefert status true und false zurück
     *
     */    
    function fileAvailable($filename,$verzeichnis="",$debug=false)
        {
        if ($verzeichnis=="") 
            {
            if ($debug) echo "fileAvailable $filename aufgerufen.\n";
            $posSlash=strrpos($filename,'/');
            $posBackSlash=strrpos($filename,'\\');
            if ($posSlash !== false)  
                {
                //echo $posSlash;
                $name=substr($filename,$posSlash+1);
                $dir=substr($filename,0,$posSlash+1);
                }
            elseif ($posBackSlash !== false)  
                {
                //echo $posBackSlash;
                $name=substr($filename,$posBackSlash+1);
                $dir=substr($filename,0,$posBackSlash+1);
                }
            else echo "Fehler, kein Verzeichnis angegeben, oder gefunden.\n";
            //echo "Name \"$name\" Dir \"$dir\" \n";
            $filename=$name; $verzeichnis=$dir;
            }   
        $status=false;
        /* Wildcards beim Filenamen zulassen */
        $pos=strpos($filename,"*.");
        if ( $pos === false )
            {
            if ($debug) echo "fileAvailable: wir suchen nach dem Filenamen \"".$filename."\"\n";
            $detName=true;
            $detExt=false;
            }
        else
            {
            $filename=substr($filename,$pos+1,20);
            if ($debug) echo "fileAvailable: wir suchen nach der Extension \"*".$filename."\"\n";
            $detExt=true;
            }
        if ( is_dir ( $verzeichnis ))
            {
            if ($debug) echo "   Öffnen des Verzeichnisses $verzeichnis:\n";
            if ( $handle = opendir($verzeichnis) )
                {
                while (($file = readdir($handle)) !== false)
                    {
                    $dateityp = @filetype( $verzeichnis.$file );            // seit Win11 gibt es neue Fileformate die noch nicht unterstützt werden
                    if ($dateityp == "file")
                        {
                        if ($detExt == false)
                            {
                            /* Wir suchen einen Filenamen */
                            if ($debug) echo "     $file   \n";                            
                            if ($file == $filename)  $status=true;
                            else if(strtoupper($file) == strtoupper($filename)) $status=true;
                            }
                        else
                            {
                            /* Wir suchen eine Extension */
                            //echo $file."\n";
                            $pos = strpos($file,$filename);
                            if ( ($pos > 0 ) )
                                {
                                $len =strlen($file)-strlen($filename)-$pos;
                                //echo "Filename \"".$file."\" gefunden. Laenge Extension : ".$len." ".$pos."\n";
                                if ( $len == 0 ) { $status=true; }
                                }
                            }
                        }
                    elseif ($dateityp===false) echo "fileAvailable:Fehler, check \"$verzeichnis$file\".\n";
                    } /* Ende while */
                closedir($handle);
                } /* end if dir */
            }/* ende if isdir */
        return $status;
        }

    /* dosOps::dirAvailable
     * input dir Name der gesucht wird, übergeordnetes Verzeichnis als Name oder wenn mehrere als array, debug
     * ein Verzeichnis in einem Verzeichnis suchen
     * liefert status true und false zurück
     *
     */    
    function dirAvailable($filename,$verzeichnisse,$debug=false)
        {
        $status=false;
        if ((is_array($verzeichnisse))===false) $verzeichnisse[]=$verzeichnisse;
        foreach ($verzeichnisse as $verzeichnis)
            {
            $verzeichnis = $this->correctDirName($verzeichnis);
            if ($debug) echo "dirAvailable: wir suchen nach einem Verzeichnis \"".$filename."\" in $verzeichnis.\n";
            if ( is_dir ( $verzeichnis ))
                {
                if ( $handle = opendir($verzeichnis) )
                    {
                    while (($file = readdir($handle)) !== false)
                        {
                        //$stat     = stat( $verzeichnis.$file );         // alle Infos zusammen https://www.php.net/manual/de/function.stat.php
                        //if ($debug) print_R($stat);
                        $dateityp = @filetype( $verzeichnis.$file );            // seit Win11 gibt es neue Fileformate die noch nicht unterstützt werden
                        if ($dateityp == "dir")
                            {
                            if ($debug) echo str_pad($file,40);
                            if ($file == $filename)  
                                {
                                $status=$verzeichnis;
                                if ($debug) echo "found \n";
                                }
                            elseif ($debug) echo "\n";
                            }
                        elseif ( ($dateityp===false) && $debug) echo "dirAvailable:Fehler bei filetype, check \"$verzeichnis$file\".\n";
                        } /* Ende while */
                    closedir($handle);
                    } /* end if dir */
                }/* ende if isdir */
            }   // ende foreach
        return $status;
        }

    /* dosOps::mkdirtree
     * 
     * Einen Verzeichnisbaum erstellen. Routine scheitert wenn es bereits eine Datei gibt, die genauso wie das Verzeichnis heisst. Dafür einen Abbruchzähler vorsehen.
     * alle Backslash auf slash umstellen, wenn kein slash am Schluss den Teil bis zum letzten Slash ignorieren
     * zwei Schleifen inneinander
     * erste Schleife prüft solange bis Verzeichnis vorhanden oder 20 Iterationen vergangen sind
     * zweite Schleife verkürzt den Verzeichnispfad solange bis es möglich ist ein Verzeichnis zu erstellen
     *
     *
     */
    function mkdirtree($directory,$debug=false)
        {
        $directory = str_replace('\\','/',$directory);
        $directory = substr($directory,0,strrpos($directory,'/')+1);
        //$directory=substr($directory,strpos($directory,'/'));
        $i=0;
        while ((!is_dir($directory)) && ($i<20) )
            {
            $i++;
            if ($debug) echo "mkdirtree: erzeuge Verzeichnis $directory \n"; 		
            $newdir=$directory;
            while ( (!is_dir($newdir)) && ($i<20) )         // alle Verzeichnisse nach oben durchgehen bis eines bekannt ist
                {
                $i++;
                //echo "es gibt noch kein ".$newdir."\n";
                if (($pos=strrpos($newdir,"/"))==false) {$pos=strrpos($newdir,"\\");};
                if ($pos==false) break;
                $newdir=substr($newdir,0,$pos);                                             // Zielverzeichnis noch nicht vorhanden, ein verzeichnis weiter oben machen (Parent)
                if ($debug) echo "   Mach : ".$newdir.", Aufruf von mkdir($newdir)\n";
                try
                    {
                    if ($debug) 
                        {
                        @mkdir($newdir);
                        $error = error_get_last(); echo "   Mkdir hat zurück gemeldet: ".$error['message']."  \n";
                        }
                    else @mkdir($newdir);
                    }
                catch (Exception $e) 
                    { 
                    echo "."; 
                    if ($debug) echo "Catch Exception, Fehler bei mkdir($newdir).\n";
                    }
                if (is_dir($newdir)) if ($debug) echo "     Verzeichnis ".$newdir." erzeugt.\n";
                }               // ende while erzeuge Verzeichnis wenn nicht vorhanden
            if ($pos==false) break;
            }
        if ($i >= 20) echo "Fehler bei der Verzeichniserstellung.\n";	
        return(is_dir($directory));              
        }

	/* letzte Änderung in einem Verzeichnis finden 
     * dazu nocheinmal das gesamte Verzeichnis auslesen, geht aber nicht rekursiv
     */
    function latestChange($dir, $recursive=false)
        {
        //echo "LatestChange: mit $dir aufgerufen.\n";
        $latestdate=0;
        $dirs=$this->readdirToArray($dir,false);
        //print_r($dirs);
        foreach ($dirs as $filename)
            {
            $file=$dir.$filename;           // bei Rekurisv kann filename auch ein array sien, dann die selbe Routine rekursiv noch einmal aufrufen
            if (is_dir($file)) 
                {
                // echo "Fehler";
                }
            else
                {
                if ((filemtime($file))>$latestdate) $latestdate=filemtime($file);
                }
            }
        return ($latestdate);
        }

	/* gesammelte Funktionen zur Bearbeitung von Verzeichnissen 
	 * siehe auch writeDirToArray kann beides, ausgeben wenn debug eingestellt und detaillierte Ergebnisse als array zurückgeben
	 * ein Verzeichnis einlesen und als Array zurückgeben 
	 *      dir         Name des Verzeichnisses
     *      config      wenn kein array ist es recursivedefault
     *          recursive   default false, true, auch die Unterverzeichnisse einlesen, recursivedefault wird übernommen
     *          detailed    default false, true für detaillierte Auswertung, noch nicht implementiert
     *          dironly     default false, wenn true werden keine files in die Liste übernommen
     *
     *      newest      interressante Funktion, die Dateinamen/Verzeichnisse verkehrt herum sortieren, wenn -n dann nur die ersten n übernehmen, also mit den ältesten Datum
     *                  Achtung damit wird auch die erste Verzeichnisstrukturebene umbenannt und heisst nur mehr 0...x oder 0..n
     *
     * detailed ist noch nicht implementiert
	 */
	public function readdirToArray($dir,$configInput=false,$newest=0,$debug=false)
		{
        $detailed=false;
        //if ($debug) echo "readdirToArray aufgerufen für $dir\n";
        if (is_array($configInput) === false) 
            {
            $recursiveDefault=$configInput;
            $configInput=array();
            }
        else $recursiveDefault=false;
        $config=array();
        if ($debug) echo "readdirToArray($dir,".json_encode($configInput)."\n";
        configfileParser($configInput,$config,["RECURSIVE","recursive","Recursive"],"Recursive",$recursiveDefault);
        configfileParser($configInput,$config,["DETAILED","detailed","Detailed"],"Detailed",false);             // nur die angeführten werden übernommen
        configfileParser($configInput,$config,["DIRONLY","dironly","Dironly","DirOnly"],"Dironly",false);             // nur die angeführten werden übernommen
        configfileParser($configInput,$config,["FILTER","filter","Filter"],"Filter",null);             
        $recursive = $config["Recursive"];
        $detailed  = $config["Detailed"];    
        if ($debug) echo "Configuration ist ".json_encode($config)."\n";
	   	$result = array();
		// Test, ob ein Verzeichnis angegeben wurde
		if ( is_dir ( $dir ) )
			{		
			$cdir = scandir($dir);
			foreach ($cdir as $key => $value)
				{
				if (!in_array($value,array(".","..")))
					{
					if (is_dir($dir . DIRECTORY_SEPARATOR . $value))
						{
						if ($recursive)
							{ 
							//echo "DirtoArray, vor Aufruf (".memory_get_usage()." Byte).\n";					
							$result[$value]=$this->dirToArray($dir . DIRECTORY_SEPARATOR . $value);
							//echo "  danach (".memory_get_usage()." Byte).  ".sizeof($result)."/".sizeof($result[$value])."\n";
							}
						else                             {
                            if ($detailed)   // Directory makes no sense   
                                {
                                $result[] = $value;            
                                }
                            else $result[] = $value;
                            }
						//$result[$value] = dirToArray($dir . DIRECTORY_SEPARATOR . $value);
						}
					else
						{
                        if ($config["Dironly"]===false) 
                            {
                            if ($detailed)   // here it is a file, copy from writedirtoarray   
                                {
                                $item=array();
                                $item["Filename"]=$value;
                                $item["Verzeichnis"]=$dir;
                                $filesize=filesize($dir . DIRECTORY_SEPARATOR . $value);
                                $item["Size"]=$filesize;
                                $datetime=filemtime($dir . DIRECTORY_SEPARATOR . $value);
                                $item["DateTime"]=$datetime;                                
                                $result[] = $item;            
                                }
                            else $result[] = $value;
                            }
						}
					}
				} // ende foreach
			} // ende isdir
		else 
            {
            echo "ERROR, Verzeichnis $dir not available. Please create manually.\n";
            return (false);
            }
        if (isset($config["Filter"]))
            {
            if ($debug) echo "Filter aufgerufen : ".json_encode($config["Filter"])."\n";
            $result = $this->findFiles($result,$config["Filter"],$debug);                             // true Debug
            } 
		if ($newest != 0)
			{
			if ($newest<0) 
				{
				rsort($result);
				$newest=-$newest;
				}				
			foreach ($result as $index => $entry)
				{
				if ($index>$newest) unset($result[$index]);
				}
			}
		return $result;
		}		

	/* Routine fürs rekursive aufrufen in readdirtoarray */
	private function dirToArray($dir)
		{
	   	$result = array();
	
		$cdir = scandir($dir);
		foreach ($cdir as $key => $value)
			{
			if (!in_array($value,array(".","..")))
				{
				if (is_dir($dir . DIRECTORY_SEPARATOR . $value))
	         		{
					$result[$value] = $this->dirToArray($dir . DIRECTORY_SEPARATOR . $value);
	         		}
	         	else
	         		{
	            	$result[] = $value;
	         		}
	      		}
	   		}
		return $result;
		}

	/* readdirToStat 
	 *
	 * ein Verzeichnis einlesen und die statistische Auswertzung als Array zurückgeben 
     * wenn recursive true ist werden auch alle Unterverzeichnisse analysiert
	 *
	 */
	public function readdirToStat($dir,$recursive=false)
		{
	   	$result = array();
        $stat=array();
        $stat["files"]=0; 
        $stat["dirs"]=0;
        $stat["latestdate"]=0;

		// Test, ob ein Verzeichnis angegeben wurde
		if ( is_dir ( $dir ) )
			{
            $this->dirToStat($dir,$stat,$recursive);   
            //if (false)            // Notbremse wie eine grosse Anzahl an Dateien im Verzeichnis war
                {		
                $cdir = scandir($dir);
                foreach ($cdir as $key => $value)
                    {
                    if (!in_array($value,array(".","..")))
                        {
                        if (is_dir($dir . DIRECTORY_SEPARATOR . $value))
                            {
                            if ($recursive)
                                { 
                                //echo "DirtoArray, vor Aufruf (".memory_get_usage()." Byte).\n";					
                                $this->dirToStat($dir . DIRECTORY_SEPARATOR . $value,$stat,$recursive);
                                $stat["dirs"]++;
                                //echo "  danach (".memory_get_usage()." Byte).  ".sizeof($result)."/".sizeof($result[$value])."\n";
                                }
                            else $stat["dirs"]++;
                            //$result[$value] = dirToArray($dir . DIRECTORY_SEPARATOR . $value);
                            }
                        else
                            {
                            $stat["files"]++;
                            $file = $dir . DIRECTORY_SEPARATOR . $value;
                            $file=$this->replacedoublebackslash($file);                         
                            if ((filemtime($file))>$stat["latestdate"]) $stat["latestdate"]=filemtime($file);
                            }
                        }
                    } // ende foreach
                }
			} // ende isdir
		else return (false);

		return $stat;
		}		

    /* sometimes we have too much backslash in a directory
     * at the beginning two shall remain if there are two
     */
    private function replacedoublebackslash($file)
        {
        $pos1=strpos($file,'\\\\');
        $file=str_replace('\\\\','\\',$file);  
        if ($pos1===0) $file='\\'.$file;   
        return ($file);
        }

	/* Routine fürs rekursive aufrufen in readdirtoStat */
	private function dirToStat($dir, &$stat, $recursive)
		{
	   	$result = array();
	    $dir = $this->replacedoublebackslash($dir);                     // keine doppelten Directory Seperators ...
		$cdir = scandir($dir);
		foreach ($cdir as $key => $value)
			{
			if (!in_array($value,array(".","..")))
				{
                $dirfile=$this->replacedoublebackslash($dir . DIRECTORY_SEPARATOR . $value);     // keine doppelten Directory Seperators ...
				if (is_dir($dirfile))
	         		{
                    if ($recursive)
                        {                          
					    $this->dirToStat($dirfile,$stat, $recursive);
                        $stat["dirs"]++;
                        }
                    else $stat["dirs"]++;                        
	         		}
	         	else
	         		{
	            	$stat["files"]++;
                    $file = $dir . DIRECTORY_SEPARATOR . $value;
                    if ((filemtime($file))>$stat["latestdate"]) $stat["latestdate"]=filemtime($file);
	         		}
	      		}
	   		}
		}

    /* echo über die Struktur eines Directories ausgeben
     * verwendet readdirToArray aus dieser class
     * wenn dirstat true dann werden alle Verzeichnisse rekursiv ausgelesen, braucht sehr lange
     *
     */
    public function writeDirStat($verzeichnis, $dirstat=false)
        {
        $verzeichnis = $this->correctDirName($verzeichnis);
        echo "writeDirStat, Verzeichnis : $verzeichnis \n";            
        $files=$this->readdirToArray($verzeichnis);
        foreach ($files as $file)
            {
            echo "  ".str_pad($file,56)." ";
            $dateityp=@filetype( $verzeichnis.$file );                                          // warnings und Fehlermeldungen unterdrücken
            if ($dateityp===false) $dateityp="Warning received";
            //if (is_dir($verzeichnis.$file)) echo "  dir";  else echo "  file";
            echo str_pad($dateityp,12);
            if ($dateityp == "dir")
                {
                if ($dirstat)
                    {
                    $dirSize=$this->readdirtoStat($verzeichnis.$file,true);       // true rekursiv
                    echo " mit insgesamt ".str_pad($dirSize["files"],10, " ", STR_PAD_LEFT)." gespeicherten Dateien.";                                    
                    }
                } 
            if ($dateityp == "file")
                {
                echo nf(filesize($verzeichnis.$file),"Byte",12);                // left padding
                echo "      ".date("d.m.Y H:i:s",filemtime($verzeichnis.$file));
                }
            echo "\n";

            }            
        }

    /* Array über die Struktur eines Directories ausgeben
     * wie readdirToArray aber mit detaillierterer Ausgabe
     * übernimmt die Dateien in files oder ruft selbst die Routine auf 
     */
    public function writeDirToArray($verzeichnis, $files=false, $debug=false)
        {
        $result=array();
        $index=0;
        $verzeichnis = $this->correctDirName($verzeichnis);
        if ($files===false) $files=$this->readdirToArray($verzeichnis);
        if ($debug) echo "writeDirToArray aufgerufen für Verzeichnis $verzeichnis und Dateien ".json_encode($files).":\n";
        foreach ($files as $file)
            {
            $dateityp=@filetype( $verzeichnis.$file );                                          // warnings und Fehlermeldungen unterdrücken
            //echo " $verzeichnis.$file : $dateityp ,";
            if ($dateityp===false) $dateityp="Warning received";
            //if (is_dir($verzeichnis.$file)) echo "  dir";  else echo "  file";
            //echo str_pad($dateityp,12);
            if ($dateityp == "dir")
                {
                $dirSize=$this->readdirtoStat($verzeichnis.$file,true);       // true rekursiv
                //echo str_pad($dateityp,12)."  ".str_pad($file,56)." mit insgesamt ".str_pad($dirSize["files"],10, " ", STR_PAD_LEFT)." gespeicherten Dateien.";                                    
                } 
            if ($dateityp == "file")
                {
                $result[$index]["Filename"]=$file;
                $result[$index]["Verzeichnis"]=$verzeichnis;
                $imageType = exif_imagetype($verzeichnis.$file);
                if ($imageType) 
                    {
                    $result[$index]["Image"]["Type"] = $imageType;
                    switch ($imageType)
                        {
                        case 1:
                            $readable="GIF";
                            break;
                        case 2:
                            $readable="JPEG";
                            break;
                        case 3:
                            $readable="PNG";
                            break;
                        case 4:
                            $readable="SWF";
                            break;
                        case 5:
                            $readable="PSD";
                            break;
                        case 6:
                            $readable="BMP";
                            break;
                        case 7:
                            $readable="TIFF_II";
                            break;
                        case 8:
                            $readable="TIFF_MM";
                            break;
                        case 9:
                            $readable="JPC";
                            break;
                        case 10:
                            $readable="JP2";
                            break;
                        case 11:
                            $readable="JPX";
                            break;
                        case 12:
                            $readable="JB2";
                            break;
                        case 13:
                            $readable="SWC";
                            break;
                        case 14:
                            $readable="IFF";
                            break;
                        case 15:
                            $readable="WBMP";
                            break;
                        case 16:
                            $readable="XBM";
                            break;
                        case 17:
                            $readable="ICO";
                            break;
                        case 18:
                            $readable="WEBP";
                            break;
                        default:                            
                            $readable="Unknown";
                            break;
                        }
                    $result[$index]["Image"]["ImageType"] = $readable; 
                    list($width, $height, $type, $attr) = getimagesize($verzeichnis.$file);
                    $result[$index]["Image"]["Width"] = $width;
                    $result[$index]["Image"]["Height"] = $height;
                    if ($height > $width) $result[$index]["Image"]["Orientation"] = "Portrait";
                    else $result[$index]["Image"]["Orientation"] = "Landscape";
                    }
                $filesize=filesize($verzeichnis.$file);
                $result[$index]["Size"]=$filesize;
                $datetime=filemtime($verzeichnis.$file);
                if ($debug) echo "  ".str_pad($file,56)." ".nf($filesize,"Byte",12)."      ".date("d.m.Y H:i:s",$datetime)."\n";
                $result[$index]["DateTime"]=$datetime;
                $index++;
                }
            }            
        return ($result);
        }


    /* einem Verzeichnisbaum ein Backslash oder Slash anhängen, sonst wäre die letzte Position eventuell auch eine Datei 
     * zusätzliche funktionen
     *     automatische Erkennung Dos oder Linux am Verzeichnisbaum
     */

	function correctDirName($verzeichnis,$debug=false)
		{
		$len=strlen($verzeichnis); 
        $pos1=strrpos($verzeichnis,"\\"); $pos2=strrpos($verzeichnis,"/");          // letzte Position bekommen
        $pos3=strpos($verzeichnis,"\\"); $pos4=strpos($verzeichnis,"/");          // erste Position bekommen
        $pos5=strpos($verzeichnis,":");

        $dos=false; $linux=false;
        if ($pos1 && $pos2)                                 // es gibt sowohl \ als auch /
            {
            if (($pos3===0) || ($pos5==1) ) $dos=true;      // backslash oder Doppelpunkt
            if ($pos4===0) $linux=true;
            }            
        if ($pos5==1) $dos=true;                        //  Doppelpunkt als zweites Zeichen, ebenfall eindeutig DOS

		if ($debug) 
            {
            echo "correctDirName Auswertungen: Len:$len pos1:$pos1 pos2:$pos2 pos3:$pos3 pos4:$pos4 pos5:$pos5\n";			// am Schluss muss ein Backslash oder Slash sein !
            if ($pos1 && $pos2) echo "   mixed usage of / und \\ , Positions of \\ $pos3 and of / $pos4.\n";
            if ($dos) echo "DOS System.\n";
            if ($linux) echo "LINUX System.\n";                
            }
		if ( ($pos1) && ($pos1<($len-1)) )   $verzeichnis .= "\\";          // Backslash kommt im String ausser auf Pos 0 vor, wenn nicht am Ende mit Backslash am Ende erweitern
		if ( ($pos2) && ($pos2<($len-1)) ) $verzeichnis .= "/";		        // Slash kommt im String ausser auf Pos 0 vor, wenn nicht am Ende mit Slash am Ende erweitern

        if ($pos3) $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // wenn ein Doppelzeichen ausser am Anfang ist dieses vereinfachen
        if ($pos4 !== false) $verzeichnis = str_replace("//","/",$verzeichnis);     // bei Unix kann es auch 0 sein, da slash an erster Position
        
        // finish to correct dir seperator according to Operating System dos/linux
        if ($dos) 
            {
            $verzeichnis = str_replace("/","\\",$verzeichnis);          // Backslash wins
            $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // aus den Kombis \/ und /\ wird ein Doppel \ dieses auch vereinfachen
            }
        if ($linux) 
            {
            $verzeichnis = str_replace("\\","/",$verzeichnis);              // Slash wins
            $verzeichnis = str_replace("//","/",$verzeichnis);
            }    
		return ($verzeichnis);
		}

    /*  
     * 
     *     automatische Erkennung Dos oder Linux am Verzeichnisbaum
     *     Vereinheitlihung der / oder \ Zeichen
     */

	function correctFileName($verzeichnis,$debug=false)
		{
		$len=strlen($verzeichnis); 
        $pos1=strrpos($verzeichnis,"\\"); $pos2=strrpos($verzeichnis,"/");          // letzte Position bekommen
        $pos3=strpos($verzeichnis,"\\"); $pos4=strpos($verzeichnis,"/");          // erste Position bekommen
        $pos5=strpos($verzeichnis,":");

        $dos=false; $linux=false;
        if ($pos1 && $pos2)                                 // es gibt sowohl \ als auch /
            {
            if (($pos3===0) || ($pos5==1) ) $dos=true;      // backslash oder Doppelpunkt
            if ($pos4===0) $linux=true;
            }            
        if ($pos5==1) $dos=true;                        //  Doppelpunkt als zweites Zeichen, ebenfall eindeutig DOS

		if ($debug) 
            {
            echo "correctFileName Auswertungen: Len:$len pos1:$pos1 pos2:$pos2 pos3:$pos3 pos4:$pos4 pos5:$pos5\n";			// am Schluss muss ein Backslash oder Slash sein !
            if ($pos1 && $pos2) echo "   mixed usage of / und \\ , Positions of \\ $pos3 and of / $pos4.\n";
            if ($dos) echo "DOS System.\n";
            if ($linux) echo "LINUX System.\n";                
            }

        if ($pos3) $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // wenn ein Doppelzeichen ausser am Anfang ist dieses vereinfachen
        if ($pos4 !== false) $verzeichnis = str_replace("//","/",$verzeichnis);     // bei Unix kann es auch 0 sein, da slash an erster Position
        
        // finish to correct dir seperator according to Operating System dos/linux
        if ($dos) 
            {
            $verzeichnis = str_replace("/","\\",$verzeichnis);          // Backslash wins
            $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // aus den Kombis \/ und /\ wird ein Doppel \ dieses auch vereinfachen
            }
        if ($linux) 
            {
            $verzeichnis = str_replace("\\","/",$verzeichnis);              // Slash wins
            $verzeichnis = str_replace("//","/",$verzeichnis);
            }    
		return ($verzeichnis);
		}


    /*  
     * 
     *     automatische Erkennung Dos oder Linux am Verzeichnisbaum
     *     Vereinheitlihung der / oder \ Zeichen
     */

	function getFileName($verzeichnis,$debug=false)
		{
		$len=strlen($verzeichnis); 
        $pos1=strrpos($verzeichnis,"\\"); $pos2=strrpos($verzeichnis,"/");          // letzte Position bekommen
        $pos3=strpos($verzeichnis,"\\"); $pos4=strpos($verzeichnis,"/");          // erste Position bekommen
        $pos5=strpos($verzeichnis,":");

        $dos=false; $linux=false;
        if ($pos1 && $pos2)                                 // es gibt sowohl \ als auch /
            {
            if (($pos3===0) || ($pos5==1) ) $dos=true;      // backslash oder Doppelpunkt
            if ($pos4===0) $linux=true;
            }            
        if ($pos5==1) $dos=true;                        //  Doppelpunkt als zweites Zeichen, ebenfalls eindeutig DOS

		if ($debug) 
            {
            echo "correctFileName Auswertungen: Len:$len pos1:$pos1 pos2:$pos2 pos3:$pos3 pos4:$pos4 pos5:$pos5\n";			// am Schluss muss ein Backslash oder Slash sein !
            if ($pos1 && $pos2) echo "   mixed usage of / und \\ , Positions of \\ $pos3 and of / $pos4.\n";
            if ($dos) echo "DOS System.\n";
            if ($linux) echo "LINUX System.\n";                
            }

        if ($pos3) $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // wenn ein Doppelzeichen ausser am Anfang ist dieses vereinfachen
        if ($pos4 !== false) $verzeichnis = str_replace("//","/",$verzeichnis);     // bei Unix kann es auch 0 sein, da slash an erster Position
        
        // finish to correct dir seperator according to Operating System dos/linux
        if ($dos) 
            {
            $verzeichnis = str_replace("/","\\",$verzeichnis);          // Backslash wins
            $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // aus den Kombis \/ und /\ wird ein Doppel \ dieses auch vereinfachen
            $pos1=strrpos($verzeichnis,"\\");
            if ($pos1) $verzeichnis=substr($verzeichnis,$pos1+1);
            }
        if ($linux) 
            {
            $verzeichnis = str_replace("\\","/",$verzeichnis);              // Slash wins
            $verzeichnis = str_replace("//","/",$verzeichnis);
            $pos1=strrpos($verzeichnis,"/");
            if ($pos1) $verzeichnis=substr($verzeichnis,$pos1+1);
            }    
		return ($verzeichnis);
		}


    /* einen Verzeichnisbaum auf Backslash oder Slash ändern */

	function convertDirName($verzeichnis,$dos=false)
		{
        if ($dos) 
            {
            $verzeichnis = str_replace("/","\\",$verzeichnis);          // Backslash wins
            $verzeichnis = str_replace("\\\\","\\",$verzeichnis);        // aus den Kombis \/ und /\ wird ein Doppel \ dieses auch vereinfachen
            }
        else 
            {
            $verzeichnis = str_replace("\\","/",$verzeichnis);              // Slash wins
            $verzeichnis = str_replace("//","/",$verzeichnis);
            }    
		return ($verzeichnis);
		}

	/* ein Verzeichnis rekursiv loeschen */

	function rrmdir($dir) 
		{
		if (is_dir($dir)) 
			{
			$objects = scandir($dir);
			foreach ($objects as $object) 
				{
				if ($object != "." && $object != "..") 
					{
					if (filetype($dir."/".$object) == "dir") $this->rrmdir($dir."/".$object); else unlink($dir."/".$object);
					}
				}
			reset($objects);
			rmdir($dir);
			}
		} 

    /* eine Datei als echo ausgeben 
     * default sind alle Zeilen
     */

    function readFile($fileName, $maxLine=0)
        {
        if ( (($handle = fopen($fileName, "r")) !== false) )      // nur machen wenn filename  richtig
            {
            $row=1;
            while (($data = fgets($handle)) !== false) 
                {
                if ($row++ != $maxLine) echo $data;
                else break;
                }
            fclose($handle);
            }
        }

    /* eine Datei als String ausgeben 
     * default sind alle Zeilen
     */

    function readFileToString($fileName, $maxLine=0)
        {
        $result="";
        if ( (($handle = fopen($fileName, "r")) !== false) )      // nur machen wenn filename  richtig
            {
            $row=1;
            while (($data = fgets($handle)) !== false) 
                {
                if ($row++ != $maxLine) $result .= $data;
                else break;
                }
            fclose($handle);
            }
        return($result);
        }


   /* eine Datei löschen 
    */

    function deleteFile($fileName)
        {
        $result=false;
        if (file_exists($fileName)) $result=unlink($fileName); 
        return($result);
        }
 
   /* eine Datei kopieren 
    * fileName ist Filename samt Quellverzeichnis, targetDir ist das Zielverzeichnis ohne Filename
    */
    function moveFile($fileName,$targetDir)
        {
        $result=false;
        $dirAvailable=$this->readdirToStat($targetDir);
        if ( (file_exists($fileName)) && ($dirAvailable) ) $result=copy($fileName,$targetDir); 
        return($result);
        }

   /* eine Verzeichnis kopieren wenn notwendig 
    * 
    */
    function copyIfNeeded($bilderverzeichnis,$picturedir,$debug=false)
        {    
        $bilderverzeichnis = $this->correctDirName($bilderverzeichnis); 
        
        $bilderverzeichnis = str_replace(['\\','//','\\\\','\/'],'/',$bilderverzeichnis);
        $picturedir = str_replace(['\\','//','\\\\','\/'],'/',$picturedir);

        $file = $this->readSourceDir($bilderverzeichnis);
        echo "Insgesamt ".count($file)." Files aus dem Verzeichnis $bilderverzeichnis eingelesen, wenn notwendig nach $picturedir synchronisieren:\n";
        //print_R($file);
        $check = $this->readDirtoCheck($picturedir);

        foreach ($file as $filename)
            {
            if (isset($check[$filename]))
                {
                $check[$filename]=false;
                if ($debug) echo "Datei ".$filename." in beiden Verzeichnissen. nichts tun\n";
                }
            elseif ( is_file($bilderverzeichnis.$filename)==true )
                {	
                echo "   copy ".$bilderverzeichnis.$filename." nach ".$picturedir.$filename." \n";	
                copy($bilderverzeichnis.$filename,$picturedir.$filename);
                }
            }

        //if ($debug) echo "Verzeichnis für Anzeige auf Startpage synchronisieren:\n";	
        $i=0;
        foreach ($check as $filename => $delete)
            {
            if ($delete == true)
                {
                echo "     delete Datei ".$filename." \n";
                }
            else
                {
                //if ($debug) echo "   ".$filename."\n";
                $i++;		
                }	
            }	
        //if ($debug) echo "insgesamt ".$i." Dateien.\n";
        }


    /* Verzeichnis erstellen oder Dateien aus dem Verzeichnis einlesen 
     */
    function readSourceDir($bilderverzeichnis,$debug=false)
        {
        $file=array();
        if ( is_dir ( $bilderverzeichnis ) )
            {
            $handle=opendir ($bilderverzeichnis);
            $i=0;
            while ( false !== ($datei = readdir ($handle)) )
                {
                if ($debug)
                    {
                    if (is_dir($bilderverzeichnis.$datei)) echo "Dir  | $datei\n";
                    else echo "File | $datei\n";
                    }
                if ( ($datei != ".") && ($datei != "..") && ($datei != "Thumbs.db") && (is_dir($bilderverzeichnis.$datei) == false) )  
                    {
                    $i++;
                    $file[$i]=$datei;
                    }
                }
            closedir($handle);
            //print_r($file);
            }/* ende if isdir */
        else
            {
            echo "Kein Verzeichnis mit dem Namen \"".$bilderverzeichnis."\" vorhanden.\n";
            $oss = IPS_GetKernelPlatform();
            $win=($oss=="windows");
            if ($win) $seperator="\\"; 
            else $seperator="/";
            $dirstruct=explode($seperator,$bilderverzeichnis);
            //print_r($dirstruct);
            $directoryPath="";
            foreach ($dirstruct as $directory)
                {
                $directoryOK=$directoryPath;
                $directoryPath.=$directory.$seperator;
                if ( is_dir ( $directoryPath ) ) {;}
                else
                    {
                    if ($directory !=="") echo "Error : ".$directory." is not in ".$directoryOK."\n";
                    }
                //echo $directoryPath."\n";
                } 
            $this->mkdirtree($bilderverzeichnis);	
            }
        return ($file);
        }

    /* read dir to check 
     */
    function readDirtoCheck($picturedir)
        {
        $check=array();
        $handle=opendir ($picturedir);
        while ( false !== ($datei = readdir ($handle)) )
            {
            if (($datei != ".") && ($datei != "..") && ($datei != "Thumbs.db") && (is_dir($picturedir.$datei) == false)) 
                {
                $check[$datei]=true;
                }
            }
        closedir($handle);
        return ($check);
        }


    }       // ende class



/**************************************************************************************************************************
 *
 * fileOps, Zusammenfassung von Funktionen rund um das lesen und schreiben von Datenbanken im csv Format
 *
 * __construct              als Constructor wird der Filename an dem die Operationen durchgeführt werden übergeben
 *
 * fileinfo                 Auswertung status Ergebnis readFileCsv
 * 
 * readFileFixedFirstline
 * readFileFixed
 * readFileFixedLine
 *
 * readFileCsvFirstLine     liest nur die erste Zeil eines csv Files, damit bekommt man den Index
 * readFileCsv              wandelt eine csv Datei in ein Array um, erste Zeile kann als Index für die Umwandlung verwendet werden
 * readFileCsvParseConfig
 *
 * backcupFileCsv           das alte File wegspeichern als.old.csv
 *
 * writeFileCsv
 *
 *
 * Manipulationen der erhaltenen, eingelesenen Arrays
 * ---------------------------------------------------
 * findColumnsLines         Auswertung Spalten und Zeilen eines Arrays
 * writeArray
 *
 ******************************************************/

class fileOps
    {

    var $dosOps;
    var $fileName, $newFileName;
    var $config;                            //generell config to ease things
    var $analyze=array();

    function __construct($fileName=false,$config=false)
        {
        $this->dosOps = new dosOps();     // create classes used in this class
        if (is_file($fileName)) 
            {
            //echo "File Backup.csv vorhanden.\n";
            $this->fileName = $fileName;
            }
        else 
            {
            $this->fileName = false;
            $this->newFileName = $fileName;
            }
        }

    /* 
     * Auswertung von readFileCsv return status
     *   status
     *    lines
     *
     *  
     */
    function fileinfo($status,$debug=false)
        {
        $firstDate = array_key_first($status["lines"]);
        $lastDate  = array_key_last ($status["lines"]);
        $periode = $lastDate-$firstDate;
        $count=sizeof($status["lines"]);
        $interval=$periode/($count-1);
        if ($debug) echo "beinhaltet $count Werte von ".date("d.m.Y H:i",$firstDate)." bis ".date("d.m.Y H:i",$lastDate)." , Periode ".nf($periode,"s")." Intervall ".nf($interval,"s")." \n";
        $fileinfo["Count"] = $count;
        $fileinfo["FirstDate"] = $firstDate;
        $fileinfo["LastDate"]  = $lastDate;
        $fileinfo["Periode"]  = $periode;
        $fileinfo["Interval"]  = $interval;
        $fileinfo["Analyze"]  = $this->analyze;
        return ($fileinfo);
        }

    /* wenn es mehrere Spalten als Ergebnis gibt diese auch auswerten
     * die zeit fängt zum Laufen an wenn Splateneintrag ungleich "" und größer 0 ist
     */
    function analyseResult($result,$configCsv,$debug=false)
        {
        // analyse Result
        //if ($debug) { $i=0; foreach ($result as $line => $data) { echo $line; print_R($data); if ($i++>10) break; } }
        $analyze=array();
        foreach ($result as $line => $data)
            {
            foreach ($configCsv["Result"]["Column"] as $idx => $column) 
                {
                if ( (isset($data[$column])) && ($data[$column]!="") && ($data[$column]>0) )
                    {
                    $analyze[$column]["End"]=$line;
                    if (isset($analyze[$column]["Start"])===false) $analyze[$column]["Start"]=$line;
                    }
                }
            }
        if ($debug) 
            {
            // die Target Column Names als Key
            //echo "ConfigCsv ".json_encode($configCsv)."\n";
            foreach ($analyze as $idx => $coldata)
                {
                echo "     ".str_pad($idx,12).date("d.m.y H:i",$coldata["Start"])."   ".date("d.m.y H:i",$coldata["End"])."\n";
                }
            }
        return($analyze);
        }

    /* ein Fixed Delimiter File einlesen und die erste Zeile als array übergeben. 
     * Fixed Delimiter bedeuted dass die Spalten in der jeweiligen Zeile die selbe Länge haben und aus der Überschrift vorgegeben werden
     * Es ist auch eine File Format Conversion eingebaut, convert gibt das Format aus dem in ASCII konvertiert werden soll vor
     * es gibt möglicherweise Probleme mit fgets bei 16 Bit Formaten für die Char Darstellung, dann gleich die readFileFixed Funktion nehmen, die liest das ganze File ein
     *
     * ACHTUNG:  Routine ist noch nicht für mb_ funktionen vorbereitet. Kann nur ASCII 
     * bei Gelegenheit alle Filefunktionen umstellen, String Bearbeitung ist immer Multibyte
     * UTF-8 ist auch ein Multibyte Format, Standardfunktionen wie trin, substr, strpos etc. funktionieren nicht mehr
     *
     */
    function readFileFixedFirstline($convert="ASCII",$debug=false)
        {
        $delimiter=array();
        $i=0;
        if ($this->fileName !== false) 
            {
            if (($handle = fopen($this->fileName, "r")) !== false)
                {
                if ($debug) echo "readFileFixedFirstline, bearbeite Datei ".$this->fileName." mit Format $convert:\n";
                while (($line=fgets($handle)) !== false) 
                    {
                    if ($convert != "ASCII") $result=mb_convert_encoding($line,"ASCII",$convert);
                    else $result=$line;
                    if ($debug) echo "   ".strlen($line)." characters, ".strlen($result)." chars after encoding to ASCII and ".mb_strlen($line,$convert)." Multibyte Characters with format $convert found in Input.\n";
                    if ($i==0)                                                                              // nur die erste Zeile lesen
                        {
                        $delimiter=$this->readFirstLineFixed($result, "ASCII",$debug);
                        /*
                        $oldstart=false; $oldstring="";
                        $tabs=explode(" ",$result);
                        $countTabs=sizeof($tabs);               // sizeof trifft noch jede Menge Eintraeg mit einem blank                        
                        if ($countTabs>1)
                            {
                            echo "Erste Zeile :\"$result\"\n";                       
                            $delimiter=array();
                            foreach ($tabs as $index => $string)
                                {
                                if (($string == " ") || ($string == "")) 
                                    {
                                    //unset($tabs[$index]);
                                    }
                                else    
                                    {
                                    $stringTrimmed = trim($string);
                                    if ($oldstart !== false)                                        // schon etwas gefunden
                                        {
                                        $delimiter[$oldstring]["Index"]=$oldstart;
                                        $begin=$oldend;                                                 // beim ersten Mal steht das auf Pos von oldstring, im Normalfall 0
                                        if ($debug) echo "   ".str_pad($index,2)." | \"$string\" \n";
                                        if (strlen($stringTrimmed)>0) $end=strpos($result,$stringTrimmed);              // das Ende kann nur der Anfang des nächsten Eintrages sein, nicht das Ende des Wortes
                                        else 
                                            {
                                            echo "Trimmed String is empty, original string was \"$string\" \n";    
                                            $end=strlen($result);                                                    // wenn strlen 0 ist haben wir ein non doisplayable character, Tab oder end of line
                                            }
                                        if ($end<$begin) $end=strpos($result," ".$stringTrimmed)+1;            // Needle am ANfang mit einem Blank erweitern und schauen ob wir dann die richtige Position finden
                                        $delimiter[$oldstring]["Begin"]=$begin;
                                        $delimiter[$oldstring]["End"]=$end;
                                        $delimiter[$oldstring]["Length"]=$end-$begin;
                                        if ($debug) echo str_pad($index,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end \n";
                                        $oldstart=$index;
                                        $oldstring=$stringTrimmed;
                                        $oldend=$end;
                                        if ($end == strlen($result))
                                            {
                                            echo "End of line found. Stopp analyzing.\n";
                                            break;              // stopp we are at the end, ignore trailing blanks
                                            } 
                                        }
                                    else                    // Wir suchen erstmal, blanks sind schon aussortiert, wir fangen mit einem Wort an
                                        {
                                        $oldstart=$index;
                                        $oldstring=$stringTrimmed;
                                        $oldend=strpos($result,$oldstring);
                                        //if ($debug) echo "   ".str_pad($index,2)." | \"$string\" Erster Treffer Init, Eintrag endet auf Position $oldend\n";
                                        } 
                                    }       
                                } 
                            $begin=$oldend;
                            $end=strlen($result);
                            if ($end<$begin) $end=strpos($result," ".$stringTrimmed)+1;            // mit einem Blank erweitern
                            if ($begin<$end)            // zumindet 1 Zeichen
                                {
                                $delimiter[$oldstring]["Index"]=$oldstart;
                                $delimiter[$oldstring]["Begin"]=$begin;
                                $delimiter[$oldstring]["End"]=$end;
                                $delimiter[$oldstring]["Length"]=$end-$begin;
                                }
                            if ($debug) echo str_pad($oldstart,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end \n";                                
                            //print_r($delimiter);
                            echo "Zeile mit gefundene Spalten: ".sizeof($delimiter)."   \n";                             
                            if (sizeof($delimiter)>1) $i++;
                            } */
                        if (sizeof($delimiter)>1) $i++;
                        }
                    else break;
                    }
                fclose($handle);
                }
            }
        return($delimiter);
        }


    /* nur als firstLine aufrufen
     * entkoppelt Funktion von der Filebehandlung
     * kann mehrmals aufgerufen und verwendet werden : readFileFixed
     *
     * Umgang mit dem letzten Eintrag bis Zeilenende
     *      es wird ein Last Eintrag geschrieben, damit die Auswertungsroutine bis zum Ende liest
     *
     */
    function readFirstLineFixed($line, $convert="ASCII",$debug=false)
        {
        if ($convert != "ASCII") $result=mb_convert_encoding($line,"ASCII",$convert);
        else $result=$line;
        if ($debug) echo "   ".strlen($line)." characters, ".strlen($result)." chars after encoding to ASCII and ".mb_strlen($line,$convert)." Multibyte Characters with format $convert found in Input.\n";
        $oldstart=false; $oldstring="";
        $tabs=explode(" ",$result);             // Schnelltest
        $countTabs=sizeof($tabs);               // sizeof trifft noch jede Menge Eintraeg mit einem blank                        
        $delimiter=array();
        if ($countTabs>1)
            {
            //echo "Erste Zeile :\"$result\"\n";                       
            foreach ($tabs as $index => $string)            // alle tabs durchgehen, da gibt es auch einzelobjekte als blank
                {
                if (($string == " ") || ($string == "")) 
                    {
                    //unset($tabs[$index]);
                    }
                else    
                    {
                    $stringTrimmed = trim($string);                         // whitespace am Anfang und Ende entfernen
                    if ($oldstart !== false)                                        // schon etwas gefunden, weitermachen
                        {
                        $delimiter[$oldstring]["Index"]=$oldstart;
                        $begin=$oldend;                                                 // beim ersten Mal steht das auf Pos von oldstring, im Normalfall 0
                        //if ($debug) echo "   ".str_pad($index,2)." | \"$string\" \n";
                        if (strlen($stringTrimmed)>0) $end=strpos($result,$stringTrimmed);              // das Ende kann nur der Anfang des nächsten Eintrages sein, nicht das Ende des Wortes
                        else 
                            {
                            echo "Trimmed String is empty, original string was \"$string\" \n";    
                            $end=strlen($result);                                                    // wenn strlen 0 ist haben wir einen non-displayable character, Tab oder end of line
                            }
                        if ($end<$begin) $end=strpos($result," ".$stringTrimmed)+1;            // Needle am ANfang mit einem Blank erweitern und schauen ob wir dann die richtige Position finden
                        $delimiter[$oldstring]["Begin"]=$begin;
                        $delimiter[$oldstring]["End"]=$end;
                        $delimiter[$oldstring]["Length"]=$end-$begin;
                        if ($debug) echo str_pad($index,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end    ($stringTrimmed)\n";
                        $oldstart=$index;
                        $oldstring=$stringTrimmed;
                        $oldend=$end;
                        if ($end == strlen($result))
                            {
                            echo "End of line found. Stopp analyzing.\n";
                            break;              // stopp we are at the end, ignore trailing blanks
                            } 
                        }
                    else                    // Wir suchen erstmal, blanks sind schon aussortiert, wir fangen mit einem Wort an
                        {
                        $oldstart=$index;
                        $oldstring=$stringTrimmed;
                        $oldend=strpos($result,$oldstring);
                        //if ($debug) echo "   ".str_pad($index,2)." | \"$string\" Erster Treffer Init, Eintrag endet auf Position $oldend\n";
                        } 
                    }       
                } 
            $begin=$oldend;
            $end=strlen($result);
            if ($end<$begin) $end=strpos($result," ".$stringTrimmed)+1;            // mit einem Blank erweitern
            if ($begin<$end)            // zumindet 1 Zeichen
                {
                $delimiter[$oldstring]["Index"]=$oldstart;
                $delimiter[$oldstring]["Begin"]=$begin;
                $delimiter[$oldstring]["End"]=$end;
                $delimiter[$oldstring]["Length"]=$end-$begin;
                $delimiter[$oldstring]["Last"]=true;                        // wenn man bis zum jeweiligen eol will
                }
            if ($debug) echo str_pad($oldstart,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end      tatsächliches Zeilenende (".strlen($result).")\n";                                
            //print_r($delimiter);
            //echo "Zeile mit gefundene Spalten: ".sizeof($delimiter)."   \n";                             
            }
        else echo "Keine Blanks gefunden.\n";
        return ($delimiter);
        }



    /* ein file mit fixed Delimiter einlesen 
    *
    *
    */

    function readFileFixed($convert = "ASCII",$delimiter=array(),$maxline=10,$debug=false)
        {
        if ($debug) 
            {
            if (count($delimiter)>0) echo "readFileFixed, bearbeite Datei ".$this->fileName." mit Format $convert und ".count($delimiter)." Spalten.\n";
            else echo "readFileFixed, bearbeite Datei ".$this->fileName.". Erste Zeile gleich hier analysieren.\n";
            }
        $resultArray=array();
        $i=0;
        if ($this->fileName !== false) 
            {
            if ($convert != "ASCII")
                {
                //echo "read full file.\n";
                $result = @file_get_contents($this->fileName);              // dopelter Speicher
                if ($result !== false) 
                    {
                    //$encoding = mb_detect_encoding( $content, array("UTF-8","UTF-32","UTF-32BE","UTF-32LE","UTF-16","UTF-16BE","UTF-16LE"), TRUE );
                    $encoding = mb_detect_encoding( $result);
                    //$content = mb_convert_encoding($content, "UTF-8", $convert);
                    $content = mb_convert_encoding($result, "ASCII", $convert);
                    //$encoding2 = mb_detect_encoding( $content, array("UTF-8","UTF-32","UTF-32BE","UTF-32LE","UTF-16","UTF-16BE","UTF-16LE"), TRUE );
                    $encoding2 = mb_detect_encoding( $content);     // after conversion

                    if ($debug) 
                        {
                        //echo "readFileFixed, full file, bearbeite Datei ".$this->fileName." mit Format $convert:\n";
                        echo "   File gefunden, Textformat $encoding -> $encoding2\n";             // oder ".mb_detect_encoding($content)."
                        echo "   ".strlen($result)." characters, ".strlen($content)." chars after encoding to ASCII and ".mb_strlen($result,$convert)." Multibyte Characters with format $convert found in Input.\n";

                        }
                    // Separate lines
                    $content = str_replace(array("\r\n", "\n\r", "\r"), "\n", $content);
                    $content = explode("\n", $content);
                    foreach ($content as $index => $line)                            
                        {
                        if (($i==0) && ($delimiter==[]))             // einen delimiter finden
                            {
                            $delimiter=$this->readFirstLineFixed($line, "ASCII",$debug);
                            /*echo "Use first line to find delimiters.\n";
                            $oldstart=false; $oldstring="";
                            $tabs=explode(" ",$line);
                            $countTabs=sizeof($tabs);               // sizeof trifft noch jede Menge Eintraeg mit einem blank                        
                            if ($countTabs>1)
                                {
                                //echo "Erste Zeile :\"$line\"\n";                       
                                $delimiter=array();
                                foreach ($tabs as $index => $string)
                                    {
                                    if (($string == " ") || ($string == "")) 
                                        {
                                        //unset($tabs[$index]);
                                        }
                                    else    
                                        {
                                        $stringTrimmed = trim($string);
                                        if ($oldstart !== false)                                        // schon etwas gefunden
                                            {
                                            $delimiter[$oldstring]["Index"]=$oldstart;
                                            $begin=$oldend;                                                 // beim ersten Mal steht das auf Pos von oldstring, im Normalfall 0
                                            //if ($debug) echo "   ".str_pad($index,2)." | \"$string\" \n";
                                            if (strlen($stringTrimmed)>0) $end=strpos($line,$stringTrimmed);              // das Ende kann nur der Anfang des nächsten Eintrages sein, nicht das Ende des Wortes
                                            else 
                                                {
                                                echo "Trimmed String is empty, original string was \"$string\" \n";    
                                                $end=strlen($line);                                                    // wenn strlen 0 ist haben wir ein non doisplayable character, Tab oder end of line
                                                }
                                            if ($end<$begin) $end=strpos($line," ".$stringTrimmed)+1;            // Needle am ANfang mit einem Blank erweitern und schauen ob wir dann die richtige Position finden
                                            $delimiter[$oldstring]["Begin"]=$begin;
                                            $delimiter[$oldstring]["End"]=$end;
                                            $delimiter[$oldstring]["Length"]=$end-$begin;
                                            if ($debug) echo "    ".str_pad($index,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end \n";
                                            $oldstart=$index;
                                            $oldstring=$stringTrimmed;
                                            $oldend=$end;
                                            if ($end == strlen($line))
                                                {
                                                echo "End of line found. Stopp analyzing.\n";
                                                break;              // stopp we are at the end, ignore trailing blanks
                                                } 
                                            }
                                        else                    // Wir suchen erstmal, blanks sind schon aussortiert, wir fangen mit einem Wort an
                                            {
                                            $oldstart=$index;
                                            $oldstring=$stringTrimmed;
                                            $oldend=strpos($line,$oldstring);
                                            //if ($debug) echo "   ".str_pad($index,2)." | \"$string\" Erster Treffer Init, Eintrag endet auf Position $oldend\n";
                                            } 
                                        }       
                                    } 
                                $begin=$oldend;
                                $end=strlen($line);
                                if ($end<$begin) $end=strpos($line," ".$stringTrimmed)+1;            // mit einem Blank erweitern
                                if ($begin<$end)            // zumindet 1 Zeichen
                                    {
                                    $delimiter[$oldstring]["Index"]=$oldstart;
                                    $delimiter[$oldstring]["Begin"]=$begin;
                                    $delimiter[$oldstring]["End"]=$end;
                                    $delimiter[$oldstring]["Length"]=$end-$begin;
                                    }
                                if ($debug) echo str_pad($oldstart,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end \n";                                
                                //print_r($delimiter);
                                //echo "Zeile mit gefundene Spalten: ".sizeof($delimiter)."   \n";                             
                                if (sizeof($delimiter)>1) $i++;
                                }           // ende if count tabs
                            //$this->readFileFixedLine($line,$delimiter,true);          // Test, hier stimmt noch alles
                            */
                            if (sizeof($delimiter)>1) $i++;
                            $delimiter2=array(); $offset=0;
                            foreach ($delimiter as $index => $entry)                                    // irgend etwas läuft falsch und wir wissen nicht was 
                                {
                                $delimiter2[$index]["Begin"]=$entry["Begin"]-$offset;
                                $delimiter2[$index]["Length"]=$entry["Length"];
                                //if ($index==0) $offset=3;
                                }
                            $delimiter=$delimiter2;
                            }
                        else 
                            {
                            /* der obere Teil ist gleich wie bei FirstLine, jetzt wird aber wirklich eingelesen */
                            $resultArray[$i] = $this->readFileFixedLine($line,$delimiter,$debug);
                            if ($i++>$maxline) break;
                            }
                        }
                    }
                else echo "File is empty.\n";
                }
            elseif (($handle = fopen($this->fileName, "r")) !== false)
                {
                if ($debug) echo "readFileFixed, line per line, bearbeite Datei ".$this->fileName." mit Format $convert:\n";
                while (($result=fgets($handle)) !== false) 
                    {
                    //if ($convert != "UTF-8") $result=mb_convert_encoding($result,"UTF-8",$convert);
                    if ($debug) echo $result;
                    if ($i==0) 
                        {
                        $delimiter=$this->readFirstLineFixed($result, "ASCII",$debug);
                        /*
                        $oldstart=false; $oldstring="";
                        $tabs=explode(" ",$result);
                        $countTabs=sizeof($tabs);               // count geht nach dem Index
                        if ($countTabs>1)
                            {
                            if (sizeof($delimiter)<1)
                                {
                                //echo "Gefundene Spalten: ".$countTabs."   \n"; print_R($tabs);
                                $delimiter=array();
                                foreach ($tabs as $index => $string)
                                    {
                                    if (($string == " ") || ($string == "")) 
                                        {
                                        //unset($tabs[$index]);
                                        }
                                    else    
                                        {
                                        $string = trim($string);                                        
                                        //if ($debug) echo str_pad($index,2)." | \"$string\" \n";
                                        if ($oldstart !== false) 
                                            {
                                            $delimiter[$oldstring]["Index"]=$oldstart;
                                            $begin=$oldend;
                                            $end=strpos($result,$string);
                                            if ($end<$begin) $end=strpos($result," ".$string)+1;            // mit einem Blank erweitern
                                            $delimiter[$oldstring]["Begin"]=$begin;
                                            $delimiter[$oldstring]["End"]=$end;
                                            $delimiter[$oldstring]["Length"]=$end-$begin;
                                            if ($debug) echo str_pad($index,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end \n";                                            
                                            $oldstart=$index;
                                            $oldstring=$string;
                                            $oldend=$end;
                                            }
                                        else 
                                            {
                                            $oldstart=$index;
                                            $oldstring=$string;
                                            $oldend=strpos($result,$oldstring);
                                            } 
                                        }       
                                    } 
                                $delimiter[$oldstring]["Index"]=$oldstart;
                                $begin=$oldend;
                                $end=strlen($result);
                                if ($end<$begin) $end=strpos($result," ".$string)+1;            // mit einem Blank erweitern
                                $delimiter[$oldstring]["Begin"]=$begin;
                                $delimiter[$oldstring]["End"]=$end;
                                $delimiter[$oldstring]["Length"]=$end-$begin;
                                if ($debug) echo str_pad($oldstart,2)." | ".str_pad("\"$oldstring\"",40)."  $begin/$end \n";                                      
                                }
                            //print_r($delimiter);
                            echo "Zeile mit insgesamt ".sizeof($delimiter)." gefundene Spalten. \n";                                                         
                            } */
                        if (sizeof($delimiter)>1) $i++;                            
                        }
                    else 
                        {
                        /* der obere Teil ist gleich wie bei FirstLine, jetzt wird aber wirklich eingelesen */
                        $ergebnis = $this->readFileFixedLine($result,$delimiter,false);            // andernfalls debug einsetzen
                        if (sizeof($ergebnis)>0) $resultArray[$i]=$ergebnis;                        // leere Elemente nicht übernehmen
                        if ($i++>$maxline) break;
                        }
                    }
                fclose($handle);
                }
            }
        else echo "Filename empty.\n";
        return($resultArray);
        }

    /* nur eine Zeile nach Anleitung delimiter zerkleinern
     * Wenn Last definiert ist bis zum Ende der Zeile lesen
     * wenn sich der Beginn bereits über die Länge der Zeile zieht abbrechen
     *
     */
    function readFileFixedLine($line,$delimiter,$debug=false)
        {
        $resultArray=array();
        foreach($delimiter as $key => $entry)
            {
            if ($entry["Begin"]>strlen($line)) break;
            //if ($debug) echo $entry["Begin"]."/".$entry["Length"]."|";
            if ( (isset($entry["Last"])) && ($entry["Last"]) ) $resultArray[$key]=trim(substr($line,$entry["Begin"]));          // bis zum Ende der Zeile lesen
            else $resultArray[$key]=trim(substr($line,$entry["Begin"],$entry["Length"]));
            }            
        if ($debug) 
            {
            //echo "\n$line\n";
            foreach ($resultArray as $item => $entry) echo $entry."|";
            echo "\n";
            }
        return($resultArray);
        }

    /* fileOps::analyseContent
     * eigentlich zugeschnitten auf die Ausgaben die für Selenium processes benötigt werden
     * Key ist die tabellarische Zuordnung über die erste Zeile
     */
    function analyseContent($content, $key, $maxempty=0, $debug=false)
        {
        //$fileOps = new fileOps();
        $i=0; $result=array(); $ignore=0;  $maxCol=1;        
        foreach ($content as $index => $line)
            {
            if ($debug>1) echo $line."\n";
            if ($i==0) 
                {
                $pos=strpos($line, $key); 
                if (($pos !==false) && ($pos < 10) )
                    {
                    if ($debug) echo ":".$line."\n";
                    $delimiter = $this->readFirstLineFixed($line,"ASCII",false);          // true für Debug
                    $maxCol=sizeof($delimiter);
                    if ($debug>1) print_r($delimiter);
                    $i++;
                    }
                }
            else
                {
                $ergebnis = $this->readFileFixedLine($line,$delimiter,false);            // andernfalls debug einsetzen
                if (sizeof($ergebnis)>=$maxCol) 
                    {
                    if ($debug) echo ":".$line."\n";
                    $result[$i]=$ergebnis;
                    $ignore=0;
                    }
                else 
                    {
                    if ($ignore>=$maxempty) break;                                  // leere zeile ist Abbruch
                    $ignore++;
                    }
                $i++;
                }
            }
        $better=array();
        foreach ($result as $entry ) $better[]=$entry;    
        return ($better);
        }

    /* fileOps::analyseList
     * eigentlich zugeschnitten auf die Ausgaben von SystemInfo oder ähnlichen Ausgaben
     * 
     */
    function analyseList($content, $debug=false)
        {
		$result=array();	/* fuer Zwischenberechnungen */
		$results=array();
		$results2=array();
	
		$PrintSI="";
		$PrintLines="";	 
        //$char=":";
        $char="  ";           

                foreach($content as $line)
                    {
                    if (strlen($line)>2)
                        {
                        $origline=$line;
                        $line = preg_replace('/ {3,}/', '  ', $line);           // only one blank inbetween words, more blanks between parameteres    
                        if ($debug) echo "  | ".$line."\n<br>";
                        if (substr($line,0,1)!=" ")
                            {
                            /* Ueberschrift */
                            $pos1=strpos($line,":");
                            $VarName=trim(substr($line,0,$pos1));
                            $VarField=trim(substr($line,$pos1+1));
                            $result[1]="";$result[2]="";$result[3]="";          // wird überschrieben
                            $result=explode($char,$line);
                            if (isset($result[1]))
                                {
                                $results[$this->renameIndex($result[0])]=trim($result[1]);
                                for ($i=2; $i<sizeof($result); $i++) { $results[$this->renameIndex($result[0])].=":".trim($result[$i]);  }
                                $results2[$VarName]=$VarField;
                                }
                            $PrintSI.="\n".$line;
                            }
                        else
                            {
                            /* Fortsetzung der Parameter Ausgabe, zurückgegeben wird results */
                            $PrintSI.=" ".trim($line);
                            $results[$this->renameIndex($result[0])].=" ".trim($line);
                            $results2[$VarName].=" ".trim($line);
                            }

                        }
                    }
        return $results;
        }

    /* Umrechnung der Bezeichnung in SystemInfo in einen Array Index
     * trim, explode blank, wenn Verfügbar dann umschreiben in ue
     */
	 function renameIndex($origIndex)
	 	{
		$index=trim($origIndex);
		//echo "    $index\n";
		$words=explode(" ",$index);
		if ( (isset($words[2])) && ($words[2]=="Speicher"))
			{
			if (strpos($words[0],"Verf")===0) 
				{
				$index="Verfuegbarer physischer Speicher";
				//echo "  --> verfügbar gefunden \n";
				}
			//print_r($words);
			}
		
		
		return ($index);
		}

    /* ein csv File einlesen und die erste Zeile als array übergeben für die Verwendung als index. 
     * die php Funktion fgetcsv macht dabei die Arbeit
     *
     * ignore = true bedeutet das ungültige Spaltenbezeichnungen ignoriert werden und nicht auf false gesetzt werden
     */

    function readFileCsvFirstline($ignore=false,$debug=false)
        {
        $index=array();
        if ($this->fileName !== false) 
            {
            if (($handle = fopen($this->fileName, "r")) !== false)
                {
                $row=1;
                while (($data = fgetcsv($handle, 1000, ";")) !== false) 
                    {
                    $num = count($data);
                    if ($row==1) 
                        {
                        //print_r($data);
                        for ($i=0;($i<$num);$i++) 
                            {
                            $spaltenBez=trim($data[$i]);
                            if ($spaltenBez != "") $index[]=$spaltenBez;
                            elseif (!$ignore) $index[]= false;
                            }
                        }
                    else break;
                    $row++;
                    }
                fclose($handle);            
                }
            }
        //echo "Ende erreicht. Erste Zeile hat ".sizeof($index)." Spalten. Leere Spaltenbezeichner werden ignoriert.\n";
        return($index);
        }

    /* readFileCsv
     *
     * ein csv File einlesen und als array in result übergeben. Das Array ist der erste Parameter, bearbeitet als Pointer
     * die erste Zeile ist immer ein Index, entweder wird der Index übernommen oder durch einen eigenen ersetzt
     * verwendet php funktion fgetcsv mit seperator ;
     *
     * Parameter
     *      result      das Array mit Zeilen und Spalten, erster key sind die Zeilen, zweiter key sind die Spalten
     *      key         Index für die Tabelle, wenn nicht blank, wenn ein array dann ist es die Konfiguration
     *      index       ein array mit Spaltenbezeichnungen, wenn leer wird die erste Zeile verwendet, die Einträge werden getrimmt, Spalten die nicht übernommen werden sollen sind mit Indexwert false
     *      filter      welche Spalten sollen uebernommen werden
     *
     * Configuration
     *      Key     Key mit optional untergeordneten Parametern
     *                  Merge
     *                  From
     *      Result  Add oder ein array mit [Mode->Add,Columns->[Value1,Value2,Value3]]
     *      Format  umformatieren mit untergeordneten Parametern   
     *
     * für die Bearbeitung der Daten werden data und index Spalte für Spalte durchgegangen
     * und in dataentries Spalte für Spalte mit dem neuen Index gespeichert, Spalten die nicht übernommen werden sollen sind mit Indexwert false
     * es können zwei Spalten für Date und Time zu einem Unixtimestamp gemerged werden
     *
     * mehrere Debug Leveles  false/0 true/1 2 3
     *
     */

    public function readFileCsv(&$result, $key="", $index=array(), $filter=array(), $debug=false)
        {
        // parse config if provided, merge und key werden als Shortcut gesetzt            
        $merge=false;
        if (is_array($key)) 
            { 
            $config=$this->readFileCsvParseConfig($key,($debug>1));             // gibt bei Debug die Konfiguration aus
            if (is_array($config["Key"]))
                {
                if ( (isset($config["Key"]["Merge"])) && (isset($config["Key"]["From"])) && (is_array($config["Key"]["From"])) ) $merge=true;
                $key=$config["Key"]["Merge"];
                }
            else $key=$config["Key"]; 
            }
        else 
            {
            echo "Do defaults, Key is no array.\n";
            $config = $this->readFileCsvParseConfig([],$debug);               // Defaultwerte ausprobieren
            }
        if ($debug)   echo "readFileCsv::fileOps, adjusted input config is ".json_encode($config)."\n";
        if ($debug>2) echo "Memorysize : ".getNiceFileSize(memory_get_usage(true),false)."/".getNiceFileSize(memory_get_usage(false),false)."\n"; // 123 kb\n";  
        // continue
        $error=0; $errorMax=20;     /* nicht mehr als 20 Fehler/Info Meldungen ausgeben */
        $error1=0; $errorMax1=50;
        $error2=0;
        $once=true;

        $rowMax=10;                 /* debug, nicht mehr als rowMax Zeilen ausgeben, sonst ist der output buffer voll */
        $ergebnis=true;             // wird false wenn Filename nicht korrekt oder result kein array
        $keyIndex=false;            // wenn kein Index mit Namen key gefunden wird
        $this->analyze=array();     // zusätzliche Auswertungen übergeben
        $analyzeIndex=0;
        $overwrite=false;           // Erkennen von einem OverLap
        $overwriteStart=false; $overwriteEnd=false;

        $oldkey1=false; $oldDiff=false; $diff=false;

        /* erste Zeile für die Bezeichnung der Spalten verwenden */
        if (count($index)==0) 
            {
            if ($debug)
                {
                echo "    No index given, use first Line for defining Columns of the Table.";
                if ($key!="") echo " Use column $key as Index for Table.";
                echo "\n";
                }
            $firstline=true;
            }
        else 
            {
            $firstline=false;
            if ($debug)
                {
                echo "Inputfile ".$this->fileName.". Index given, use this array ".json_encode($index)." for defining Index for array of result.";
                if ($key!="") echo "     Use column $key as Index for Table.";
                echo "\n";                
                //print_r($index);
                }
            }    
        if ( ($debug) && (count($result)>0) ) echo "    Input array for result has already ".count($result)." lines. Will try to merge.\n";

        if ( ($this->fileName !== false) && (is_array($result)) )           // nur machen wenn filename und übergabe Array richtig
            {
            if ( (($handle = @fopen($this->fileName, "r")) !== false) )
                {
                // csv Zeile für Zeile einlesen
                $row=1; $rowShow=1; $countIndex=false;
                while (($data = fgetcsv($handle, 0, ";")) !== false) 
                    {
                    $num = count($data);                            // wieviel Spalten werden eingelesen, num
                    if ( (($row % 100) ==0) && ($debug>2) ) echo "$row : Size Result ".count($result)." Memorysize : ".getNiceFileSize(memory_get_usage(true),false)."/".getNiceFileSize(memory_get_usage(false),false)."\n"; // 123 kb\n";  // Speicherbedarf steigt mit dem Lesen der Datan
                    if ( ($firstline) && ($row==1) )                // in der ersten Reihe sind die Spaltenbezeichnungen
                        {
                        if ($debug) echo "   Erste Zeile als Index einlesen. Key löschen.\n";
                        for ($i=0;($i<$num);$i++)                   // erste Zeile Spalten einlesen
                            {
                            $spaltenBez=trim($data[$i]);
                            /* Blanks bei den Spalten entfernen, leere Spalten nicht einlesen, wenn ein key definiert ist diesen auch nicht als Spalte einlesen
                             * d.h. es bleiben alle valide Spalten die nicht key sind als Array in index über. 
                             * Um die Key Spalte richtig zuzuordnen, wird der index in $keyIndex gespeichert.
                             * data   [0=>filename  1=>0712    2=>0812    3=>""    4=>0912    5=>0612    6=>0712  
                             * key=filename, indexKey=0
                             * filter []  noch nicht implementiert, Spalten entsprechend Angabe filter auf false stellen
                             * index  
                             *
                             */
                            if ( ($spaltenBez != "") && ($spaltenBez != $key) ) $index[]=$spaltenBez;
                            elseif ($spaltenBez == $key) 
                                {
                                $keyIndex=$i;
                                $index[]=false;
                                }
                            else $index[]=false;
                            }
                        /* Filter hier bearbeiten und weitere Index Eintraeg auf false setzen */
                        if ($debug) print_r($index);            // ermittelter index ausgeben, beinhaltet false für zu überspringende Spalten
                        }
                    elseif ($row==1) 
                        {
                        $i=0;
                        foreach ($index as $key2) 
                            {
                            if ($key2 == $key) $keyIndex=$i;                  // key Index finden, mehr nicht
                            elseif ($key2 !== false) $i++;                  // Index der nicht übernommen wird auch nicht berücksichtigen    !! Merge fehlt noch hier
                            }
                        if ($debug>1) 
                            {
                            echo "   Erste Zeile gefunden, aber nicht verwenden: ";
                            for ($i=0;($i<$num);$i++)                   // erste Zeile Spalten aus data bearbeiten
                                {
                                echo trim($data[$i]).",";
                                }
                            echo "   Sondern vom Index übernehmen. Key nicht löschen. Key Index ist $keyIndex. ".json_encode($index)."\n";    // Index ist vorgegeben, Felder die übersprungen werden sollen mit false markieren                                      
                            }
                        }
                    else    /* alle anderen Zeilen hier einlesen */
                        {
                        if ($num==0) echo "Fehler, no csv Data identified in Line $row.\n";
                        if ($countIndex==false)         // alle relevanten Spalten einmal zaehlen
                            {
                            $countIndex=count($index);  // trailing Dummies aus der mindest geforderten Liste rausnehmen
                            do { $countIndex--; } while (strtoupper($index[$countIndex]) == "DUMMY");  // trailing Dummies aus der mindest geforderten Liste rausnehmen 
                            if ($debug>1) 
                                {
                                echo "From index minimum first $countIndex Columns have to be provided.\n";
                                }
                            }
                        if ($num != (count($index)) )               // num ist count($data)
                            {
                            if ( ($debug>1) && (($error1++)<$errorMax1) )
                                {
                                echo "$row Warning, not same amount of columns. $num Columns found. ".count($index)." columns expected.";
                                echo json_encode($data);
                                echo "\n";
                                //print_r($data);
                                }
                            }                            
                        if ($num >= $countIndex)     
                            { 
                            // nur Zeilen einlesen die die gewünschte Anzahl von Spalten zumindest zur Verfügung haben, zuerst alle Werte als dataEntries abspeichern 
                            $key1=$row-2;    // starts with 0, if there is no key defined
                            $i=0;
                            $dataEntries=array();       // Zeile bearbeiten und Ergebnis zwischenspeichern
                            foreach ($index as $key2)   // index durchgehen, Eintraege mit false oder DUMMY überspringen
                                {
                                //if (isset($data[$i])===false) echo "irgendwas ist falsch hier: ".json_encode($data)."\n";
                                if (($key2 !== false) && (strtoupper($key2) !== "DUMMY") && (isset($data[$i])) ) $dataEntries[$key2]=$data[$i];
                                $i++;
                                }
                            //dataEntries zusammenfassen
                            if ($merge)
                                {
                                if (isset($config["Key"]["From"])) 
                                    {
                                    foreach($config["Key"]["From"] as $function => $value) 
                                        {
                                        switch (strtoupper($function))
                                            {
                                            case "DATE":
                                                if (isset($dataEntries[$value])) 
                                                    {
                                                    $date=$dataEntries[$value];
                                                    unset($dataEntries[$value]);
                                                    }
                                                break;
                                            case "TIME":
                                                if (isset($dataEntries[$value])) 
                                                    {
                                                    $time=$dataEntries[$value];                                            
                                                    unset($dataEntries[$value]);
                                                    }
                                                break;
                                            default:
                                                break;
                                            }
                                        }
                                    $str=$date." ".$time;           // sonst wird falsches Jahr erkannt
                                    $timeStamp=strtotime($str);
                                    if ( ($debug>1) && ($error++ < $errorMax) ) echo "Zeitstempel aus $str berechnet: ".date("d.m.y H:i:s",$timeStamp)."\n";
                                    $dataEntries[$config["Key"]["Merge"]]=$timeStamp;
                                    //if ($error++ < $errorMax) print_r($dataEntries);
                                    $keyIndex=99999; // sonst greift key nicht
                                    }
                                }
                            // eventuell umformatieren, Format=[]
                            if (isset($config["Format"]))
                                {
                                if (is_array($config["Format"]))
                                    {
                                    foreach ($config["Format"] as $keyComp => $format )
                                        {
                                        if (isset($dataEntries[$keyComp])) 
                                            {
                                            if ( ($debug>1) && ($error++ < $errorMax) ) echo "Formatänderung $keyComp auf $format.\n";
                                            switch (strtoupper($format))
                                                {
                                                case "FLOAT":
                                                    if (is_string($dataEntries[$keyComp]))
                                                        {
                                                        $value = str_replace(",",".",$dataEntries[$keyComp]);           // Beistrich auf . umrechnen
                                                        $dataEntries[$keyComp]=floatval($value);         // Komma wird nicht richtig interpretiert
                                                        }
                                                    break;
                                                case "STRTOTIME":
                                                    if (is_string($dataEntries[$keyComp]))
                                                        {
                                                        if ($debug) $dataEntries[$keyComp."_orig"]=$dataEntries[$keyComp];              // für Debugzwecke auch das Originaldatum abspeichern
                                                        $dataEntries[$keyComp]=strtotime($dataEntries[$keyComp]);         // auf Unix Timestamp ändern

                                                        }
                                                    break;
                                                }
                                            }
                                        elseif ($once) { if ($debug) echo "$keyComp not in Data ".json_encode($dataEntries)."  \n"; $once=false;  }     
                                        }
                                    }
                                }
                            // dann abhängig von key speichern
                            if ( ($key=="") || ($keyIndex===false) )        // kein Key definiert oder keyindex gefunden, key1 wird aus der aktuellen Zeilenanzahl berechnet, kexindex wird nur ermittelt wenn keine neue Indexierung erfolgt
                                {
                                if ($dataEntries["Value"]!="") 
                                    {
                                    $result[$key1]=$dataEntries;
                                    if ($rowShow < $rowMax) if ($debug) echo "<p> $key1 : $num Felder in Zeile $row: ".json_encode($dataEntries)." index is $key / $keyIndex<br /></p>\n";
                                    $rowShow++;
                                    if ($oldkey1) $diff=$key1-$oldkey1; 
                                    if ( ($oldDiff) && ($diff != $oldDiff) ) echo "Other Intervall : $diff != $oldDiff\n";
                                    $oldkey1=$key1;
                                    $oldDiff=$diff;
                                    }
                                }
                            else 
                                {
                                /* wenn ein key definiert wurde, kann überprüft werden ob der Eintrag bereits vorhanden ist 
                                 * wird für in memory merge verwendet. Der Merge könnte auch nachträglich erfolgen. Benötigt aber mehr Speicher.
                                 * beides implementieren.
                                 *
                                 * wenn es einen key gibt und der im Index gefunden wurde sind wir hier
                                 */

                                if ($keyIndex<99999) 
                                    {
                                    //$key1=$data[$keyIndex];             //key1 richtig berechnen ist kein 0..n Index, keyindex wird 9999 wenn ein Merge erfolgt ist
                                    $key1=$dataEntries[$index[$keyIndex]];
                                    }
                                else $key1=$timeStamp;
                                if (isset($result[$key1])) 
                                    {
                                    if ($overwrite===false) 
                                        {
                                        $overwriteStart=$key1;
                                        $overwrite=true;
                                        }
                                    $entryExist=json_encode($result[$key1]);
                                    $entryNew=json_encode($dataEntries);
                                    if (($rowShow < $rowMax) && ($debug>1) )  { echo "dataEntries found: $entryNew \n"; $rowShow++; }
                                    if ($entryExist != $entryNew)
                                        {
                                        if ( ($debug) && ($error++ < $errorMax) )           // nicht alle Meldungen ausgeben, führen zu einem Overflow
                                            {
                                            echo "-> $key1 bereits bekannt. Eintrag $entryExist wird mit $entryNew nicht überschrieben.\n"; 
                                            }
                                        }
                                    if (strtoupper($config["Result"]["Mode"])!="ALL") unset($result[$key1]);                //ALL ist default, sonst löschen
                                    }
                                else 
                                    {
                                    if ($overwrite===true) 
                                        {
                                        $overwriteEnd=$key1;
                                        $overwrite=false;
                                        $this->analyze[$analyzeIndex]["Type"]="Lap";     // zusätzliche Auswertungen übergeben
                                        $this->analyze[$analyzeIndex]["StartDate"]=$overwriteStart;
                                        $this->analyze[$analyzeIndex]["EndDate"]=$overwriteEnd;
                                        $this->analyze[$analyzeIndex]["Diff"]=$overwriteEnd-$overwriteStart;
                                        $analyzeIndex++;
                                        }
                                    if (($rowShow < $rowMax) && ($debug>1) )  
                                        { 
                                        $entryCheck=json_encode($dataEntries);
                                        echo "      dataEntries found for Key $key1: $entryCheck \n"; $rowShow++; 
                                        }
                                    // fixe Übernahme von Werten mit Value ungleich Blank, oder einfach alle Zeilen übernehmen                                        
                                    //if ($dataEntries["Value"]!="") 
                                        {                                        
                                        if ($rowShow < $rowMax) if ($debug>1) echo "<p> $key1 : $num Felder in Zeile $row: ".json_encode($dataEntries)." index is $key <br /></p>\n";
                                        $result[$key1]=$dataEntries;   
                                        $rowShow++;
                                        if ($oldkey1)  $diff=$key1-$oldkey1; 
                                        if ( ($oldDiff) && ($diff != $oldDiff) ) 
                                            {
                                            if ($debug)
                                                {
                                                echo "<p> $oldkey1 : $num Felder in Zeile $oldRow: ".json_encode($oldDataEntries)." index is $oldKey ".date("D d.m.y H:i",$oldDataEntries[$oldKey])."<br /></p>\n";
                                                echo "<p> $key1 : $num Felder in Zeile $row: ".json_encode($dataEntries)." index is $key ".date("D d.m.y H:i",$dataEntries[$key])."<br /></p>\n";
                                                echo "Other Intervall : $diff != $oldDiff  ".nf($diff,"s")." != ".nf($oldDiff,"s")."\n";
                                                }
                                            if ($diff > $oldDiff)
                                                {
                                                $this->analyze[$analyzeIndex]["Type"]="Gap";     // zusätzliche Auswertungen übergeben
                                                $this->analyze[$analyzeIndex]["StartDate"]=$oldkey1;
                                                $this->analyze[$analyzeIndex]["EndDate"]=$key1;
                                                $this->analyze[$analyzeIndex]["Diff"]=$diff;
                                                $analyzeIndex++;
                                                }
                                            }
                                        $oldDataEntries = $dataEntries; 
                                        $oldKey=$key; $oldRow=$row; $oldkey1=$key1; $oldDiff=$diff;                                        
                                        }

                                    //if ($error2++ < $errorMax) print_r($dataEntries);
                                    }
                                }
                            //$result[$key1][$key2]=$data[$i++];                        
                            //if ($row < $rowMax) echo "<p> $key1 : $num Felder in Zeile $row: <br /></p>\n";
                            }                             
                        }
                    $row++;  
                    //if ($row>200) break;                  
                    }
                fclose($handle);
                if ($debug) echo "Input File hat $row Zeilen und $num Spalten. ".sizeof($index)." Spalten davon uebernommen.\n";
                }           // ende File korrekt geöffnet
            else $ergebnis=false;                
            }           // ende if param error check
        else 
            {
            echo "warning, input parameter wrong.\n";
            $ergebnis=false;
            }
        if ($ergebnis) return ($this->findColumnsLines($result));           // columns und lines übergeben, nicht das result, führt zu Speicherverschwendung
        else return($ergebnis);
        }  // ende function

    /* readFileCsvParseConfig
     * check und parse die Komfiguration für readFileCsv
     *      Key     Key mit optional untergeordneten Parametern
     *                  Merge
     *                  From
     *      Result
     *      Format
     */

    private function readFileCsvParseConfig($key,$debug=false)
        {
        $config=array();
        configfileParser($key,$config,["Key","key","KEY"],"Key","");
        if (is_array($config["Key"]))
            {
            configfileParser($config["Key"],$configKey,["Merge","merge","MERGE"],"Merge",Null);
            configfileParser($config["Key"],$configKey,["From","from","FROM"],"From",Null);
            $config["Key"]=$configKey;
            }
        configfileParser($key,$config,["Result","result","RESULT"],"Result",[]);            // default ist leeres Array
        if (is_array($config["Result"])===false)
            {
            $mode =$config["Result"];
            //echo "readFileCsvParseConfig Mode $mode erkannt. Result for Value not defined.";
            $config["Result"]=array();
            $config["Result"]["Mode"]=$mode;   
            }
        if (is_array($config["Result"]))        // Columns->[Value1,Value2,Value3]
            {
            configfileParser($config["Result"],$configResult,["Mode","mode","MODE"],"Mode","All");
            configfileParser($config["Result"],$configResult,["Columns","columns","COLUMNS"],"Columns",["Value"]);
            $config["Result"]=$configResult;
            }
        configfileParser($key,$config,["Format","format","FORMAT"],"Format",Null);

        if ($debug) print_r($config);
        return ($config);
        }


    /* csv file in old.csv umbenennen :
     * wenn filename noch nicht existiert (false) den newFilename nehmen
     * sonst das File auf Backup umbenennen
     */

    function backcupFileCsv()
        {
        if ($this->fileName !== false) 
            {   /* es gibt schon eine Datei, die wir aber behalten wollen, falls etwas schief geht */
            $filename=$this->fileName;
            $pathinfo=pathinfo($filename);
            print_r($pathinfo);
            $filenameOld = $this->dosOps->correctDirName($pathinfo["dirname"]).$pathinfo["filename"].".old.".$pathinfo["extension"];
            echo "Rename $filename mit neuem Dateinamen : $filenameOld \n";
            rename($filename, $filenameOld);
            }
        else $filename=$this->newFileName;
        return ($filename);
        }


    /************************
     *
     * writefilecsv schreibt ein array in die Datei $this->filename, wenn nicht vorhanden (false) dann in $this->newFileName
     *
     ***********/

    function writeFileCsv(&$result, $debug=false)
        {
        if ($this->fileName === false) $filename=$this->newFileName;
        else $filename=$this->fileName;

        if ($debug) echo "Neuer Filename $filename zum Schreiben.\n";

        $resultCandL=$this->findColumnsLines($result);
        $columns=$resultCandL["columns"];
        if ($debug) 
            {
            echo "writeFileCsv: Analyse des Input Arrays: \n";
            echo "  Insgesamt ".sizeof($resultCandL["lines"])." Zeilen und ".sizeof($resultCandL["columns"])." Spalten erkannt: \n";
            print_r($columns);
            }
        
        if (is_file($filename)) unlink($filename);      // in ein leeres File schrieben
        $handle=fopen($filename, "a");
        fputcsv($handle,$columns,";");             // den Index aus dem result File übernehmen

        foreach ($result as $file => $entry)
            {
            /* Struktur von result ist Filename = array Spalte => Datum */
            $line=array();
            foreach ($columns as $column)
                {
                if (isset($entry[$column])) $line[]=$entry[$column];
                else $line[]=false;
                }
            $entries=[$file] + $line;
            fputcsv($handle,$entries,";");
            /*
            fwrite($handle, $file.";");
            foreach ($index as $tab)
                {
                if (isset($entry[$tab])) fwrite($handle, $entry[$tab].";");   
                else fwrite($handle, ";");
                }
            fwrite($handle,"\n");
            */
            }
        fclose($handle);
        }

    /*
     * writefileJson
     * schreibt einen String in die Datei $this->filename, wenn nicht vorhanden (false) dann in $this->newFileName
     *
     ***********/

    function writeFileJson(&$result, $debug=false)
        {
        if ($this->fileName === false) $filename=$this->newFileName;
        else $filename=$this->fileName;

        if ($debug) echo "Neuer Filename $filename zum Schreiben.\n";
        if ($debug) 
            {
            echo "writeFileJson: Analyse des Input Arrays: \n";
            }
        
        if (is_file($filename)) unlink($filename);      // in ein leeres File schrieben
        $handle=fopen($filename, "a");
        fwrite($handle,$result);             // den Index aus dem result File übernehmen
        fclose($handle);
        }

    /*
     * writefilePhp wie writefileJson
     * schreibt einen String in die Datei $this->filename, wenn nicht vorhanden (false) dann in $this->newFileName
     *
     ***********/

    function writeFilePhp(&$result, $debug=false)
        {
        if ($this->fileName === false) $filename=$this->newFileName;
        else $filename=$this->fileName;

        if ($debug) echo "Neuer Filename $filename zum Schreiben.\n";
        if ($debug) 
            {
            echo "writeFilePhp: Analyse des Input Files: \n";
            }
        
        if (is_file($filename)) unlink($filename);      // in ein leeres File schrieben
        $handle=fopen($filename, "a");
        fwrite($handle,$result);             // den Index aus dem result File übernehmen
        fclose($handle);
        }

    /*************
     *
     *  find all columns and lines in an array
     *
     ***************/

    function findColumnsLines(&$resultBackupDirs, $debug=false)
        {
        $columns=array(); $lines=array();
        $row=0; $rowMax=5;
        foreach ($resultBackupDirs as $key => $line)
            {
            if ( ($row++<$rowMax) && $debug )
                {
                echo $key.":\n"; 
                //print_r($resultBackupDirs[$key]);
                }
            $lines[$key]=true;
            foreach ($line as $column => $entry)
                {
                $columns[$column]=$column;
                } 
            }
        if ($debug) echo "Insgesamt ".sizeof($lines)." Zeilen und ".sizeof($columns)." Spalten erkannt: \n";
        $columns = ["Filename" => "Filename"] + $columns;
        //print_r($columns);
        $result["columns"]=$columns;
        $result["lines"]=$lines;
        return ($result);
        }

    /* Ausgabe des Arrays mit einer max Anzahl von Zeilen machen, damit Output Puffer nicht überlastet wird */

    function writeArray(&$resultBackupDirs)
        {
        $result=$this->findColumnsLines($resultBackupDirs);
        echo "Array ist ".count($result["columns"])." Spalten und ".count($result["lines"])." Zeilen gross.\n";
        $row=0; $rowMax=50;
        foreach ($resultBackupDirs as $key => $line)
            {
            echo "Index is ".$key.":\n"; 
            print_r($line);
            if ($row++>$rowMax) break;
            }
        }

    }    // ende class

/**************************************************************************************************************************
 *
 * textOps
 *
 * text operations
 *
 */

class textOps
    {


    /**
    * Split a text by delimiter lines that have symmetric markers at both ends.
    *
    * A delimiter line matches:
    *   ^ <spaces> (marker{min,max}) <optional spaces> <any content> <optional spaces> (same marker, same length) <spaces> $
    *
    * Example delimiter lines:
    *   "=== Heading ==="
    *   "----- Title -----"
    *
    * @param string $text          The full text to split.
    * @param string $allowedChars  Character class contents for the marker, e.g. "=\-*#".
    *                              DO NOT wrap with [] — the function takes care of that.
    * @param int    $min           Minimum repetitions of the marker character (e.g. 3).
    * @param int    $max           Maximum repetitions of the marker character (e.g. 10).
    * @param bool   $trimParts     Whether to trim whitespace on each resulting part.
    * @return array                Array of non-empty parts between delimiter lines.
    */
    function splitBySymmetricMarkerLines(
        string $text,
        string $allowedChars = "=\-*#",
        int $min = 3,
        int $max = 10,
        bool $trimParts = true
    ): array {
        // Escape chars that are special inside a character class
        $escaped = preg_quote($allowedChars, '/');

        // Build regex:
        // ^\h*([=\-*#])\1{min-1,max-1}\h*.*?\h*\2{min,max}\h*$
        // We need:
        //   - Group 1: the marker character
        //   - Group 2: the full left run (char repeated)
        //   - Backreference to ensure right run is the same char and same length as left
        //
        // Simpler approach: capture the ENTIRE left run as group 1 and reuse \1 at the end,
        // which guarantees both same char AND same length.
        //
        // Pattern explained:
        //   ^\h*([<class>]{min,max})\h*.*?\h*\1\h*$
        // Flags:
        //   m - multiline (so ^ and $ are per line)
        //   u - unicode
        $pattern = '/^\h*([' . $escaped . ']{' . $min . ',' . $max . '})\h*.*?\h*\1\h*$/mu';

        // Split the text wherever such a delimiter line occurs.
        // Use PREG_SPLIT_NO_EMPTY to drop empty chunks created by consecutive delimiters or trimming.
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($parts)) {
            return [];
        }

        if ($trimParts) {
            $parts = array_map(static fn($p) => trim($p), $parts);
        }

        // Remove any residual empties
        return array_values(array_filter($parts, static fn($p) => $p !== ''));
    }



    /**
    * Insert line breaks based on a set of characters.
    *
    * @param string      $text              Input text (UTF-8).
    * @param string[]    $chars             Array of single-character strings to break on (e.g. [';', ',', '.', '—']).
    * @param string      $mode              'after' | 'before' | 'around'
    * @param string      $break             Line break sequence to insert (default "\n", can use "<br>\n").
    * @param bool        $collapseMultiple  If true, collapses consecutive breaks into one.
    * @return string
    */
    function breakOnChars(
        string $text,
        array $chars,
        string $mode = 'after',
        string $break = "\n",
        bool $collapseMultiple = true
    ): string {
        if (empty($chars)) {
            return $text;
        }

        // Build a safe character class from array
        $class = implode('', array_map(fn($c) => preg_quote($c, '/'), $chars));
        // Match any of those characters
        $pattern = '/([' . $class . '])/u';

        switch ($mode) {
            case 'before':
                // Insert break BEFORE the matched char
                $replaced = preg_replace($pattern, $break . '$1', $text);
                break;

            case 'around':
                // Insert break BEFORE and AFTER the matched char
                // Use callback to avoid doubling breaks if already present
                $replaced = preg_replace_callback($pattern, function ($m) use ($break) {
                    return $break . $m[1] . $break;
                }, $text);
                break;

            case 'after':
            default:
                // Insert break AFTER the matched char
                $replaced = preg_replace($pattern, '$1' . $break, $text);
                break;
        }

        if ($collapseMultiple) {
            // Collapse multiple consecutive breaks (works for plain "\n" and "<br>\n")
            $escaped = preg_quote($break, '/');
            $replaced = preg_replace('/(?:' . $escaped . '){2,}/', $break, $replaced);
        }

        return $replaced;
    }


    /**
    * Wrap text to lines of at most $width characters, preferring breaks at $preferredBreakChars.
    *
    * Priority when breaking:
    *   1) Last preferred char within the window
    *   2) Last whitespace within the window
    *   3) Hard cut at width
    *
    * @param string   $text
    * @param int      $width                 Maximum characters per line (Unicode-aware).
    * @param string[] $preferredBreakChars   Array of single-char strings (e.g. [',', ';', '.', '—']).
    * @param bool     $keepBreakChar         If true, keeps the break character at the end of the line; otherwise it moves it to next line.
    * @param string   $lineBreak             Line break sequence (default "\n").
    * @return string
    */
    function wrapWithPreferredBreaks(
        string $text,
        int $width = 80,
        array $preferredBreakChars = [',', ';', '.', '—', ':', ')', ']'],
        bool $keepBreakChar = true,
        string $lineBreak = "\n"
    ): string {
        if ($width < 1) {
            return $text;
        }

        // Work line-by-line to preserve existing newlines
        $lines = preg_split('/\R/u', $text, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);
        $out   = [];

        foreach ($lines as $line) {
            // If this token is just a newline delimiter, keep it
            if ($line === "\n" || $line === "\r" || $line === "\r\n") {
                $out[] = $line;
                continue;
            }

            $current = trim($line, "\r\n");
            while (mb_strlen($current, 'UTF-8') > $width) {
                $slice = mb_substr($current, 0, $width, 'UTF-8');

                // 1) Try preferred break chars (search from end)
                $breakPos = -1;
                foreach ($preferredBreakChars as $ch) {
                    $pos = mb_strrpos($slice, $ch, 0, 'UTF-8');
                    if ($pos !== false) {
                        $breakPos = max($breakPos, $pos);
                    }
                }

                // 2) If not found, try whitespace
                if ($breakPos < 0) {
                    $posWs = max(
                        mb_strrpos($slice, ' ', 0, 'UTF-8') ?: -1,
                        mb_strrpos($slice, "\t", 0, 'UTF-8') ?: -1
                    );
                    if ($posWs >= 0) {
                        $breakPos = $posWs;
                    }
                }

                // 3) Fall back: hard break at width
                if ($breakPos < 0) {
                    $breakPos = $width - 1;
                }

                // Determine length to keep
                $len   = $breakPos + 1; // include the break char/space if present
                $chunk = mb_substr($current, 0, $len, 'UTF-8');

                if (!$keepBreakChar) {
                    // Move the break char to next line if it's one of the preferred chars
                    $lastChar = mb_substr($chunk, -1, 1, 'UTF-8');
                    if (in_array($lastChar, $preferredBreakChars, true)) {
                        // remove it from end
                        $chunk = mb_substr($chunk, 0, -1, 'UTF-8');
                        // prepend to remainder
                        $current = $lastChar . mb_substr($current, $len, null, 'UTF-8');
                    } else {
                        $current = mb_substr($current, $len, null, 'UTF-8');
                    }
                } else {
                    $current = mb_substr($current, $len, null, 'UTF-8');
                }

                $out[] = rtrim($chunk);
                $out[] = $lineBreak;
                $current = ltrim($current);
            }

            $out[] = $current;
            $out[] = $lineBreak;
        }

        // Join and trim trailing extra break
        $result = implode('', $out);
        // Normalize to not double-append final break
        $result = preg_replace('/(?:' . preg_quote($lineBreak, '/') . '){2,}$/', $lineBreak, $result);

        return $result;
    }




    /* ------------------
    // Example usage
    // ------------------
    $input = <<<TXT
    Intro paragraph that comes before any section.

    === Overview ===
    This is the overview block.

    ----- Details -----
    Here are some details.

    *** Notes ***
    Some notes here.

    == Too short ==   ; won't match if min=3

    ########## Big ##########
    Large section here.

    Final trailing content after last marker.
    TXT;

    $result = splitBySymmetricMarkerLines(
        $input,
        "=\-*#",  // allowed marker characters
        3,        // min repeats
        10,       // max repeats
        true      // trim resulting parts
    );

    print_r($result);



    // Example usage
    // -----------------
    $input  = "Intro: one; two, three. Next—dash test | pipe test.";
    echo breakOnChars($input, [';', ',', '.', '—', '|'], 'after', "\n");



    // -----------------
    // Example usage
    // -----------------
    $txt = "Intro: alpha, beta and gamma—followed by more text; ensure we prefer breaks at punctuation rather than mid-word segments.";
    echo wrapWithPreferredBreaks($txt, 30, [',', ';', '.', '—'], true, "\n");

    */
    }       // ende class

    /**
    * Weekday bitmask helper (bits 0..7).
    * Bit 0..6 = Mo..So, Bit 7 = optional "special".
    * final means, there is enheriting possible
    * Functions
    *      hasDay          Prüft, ob ein bestimmter Tag im Maskenwert gesetzt ist    
    *      setDay          Setzt oder löscht einen Tag im Maskenwert
    *      setDays         Setzt mehrere Tage auf einmal (true/false), z.B. ['Mon'=>true,'Sun'=>true]
    *      getDays         Liefert alle gesetzten Tage als Array von Namen zurück
    *      fromDays        Erzeugt eine Maske aus einer Liste von Tagen, z.B. ['Mon','Wed','Fri']
    *      toString
    *      dayToBit
    * Example
        $mask = 0; // alles aus

        // Setze Montag, Mittwoch, Freitag
        $mask = WeekdayBitmask::fromDays(['Mon', 'Wed', 'Fri']);
        echo "Mask (dec): {$mask}\n";
        echo "Mask (bin): " . str_pad(decbin($mask), 8, '0', STR_PAD_LEFT) . "\n";
        echo "Days: " . WeekdayBitmask::toString($mask, false) . "\n\n";

        // Sonntag zusätzlich setzen
        $mask = WeekdayBitmask::setDay($mask, 'Sun', true);
        echo "After adding Sunday:\n";
        echo "Mask (bin): " . str_pad(decbin($mask), 8, '0', STR_PAD_LEFT) . "\n";
        echo "Has Sun? " . (WeekdayBitmask::hasDay($mask, 'Sun') ? 'yes' : 'no') . "\n\n";

        // Freitag löschen
        $mask = WeekdayBitmask::setDay($mask, 'Fri', false);
        echo "After removing Friday:\n";
        echo "Mask (bin): " . str_pad(decbin($mask), 8, '0', STR_PAD_LEFT) . "\n";
        echo "Days: " . WeekdayBitmask::toString($mask, false) . "\n"; 
    *
    */
    final class WeekdayBitmask
        {
        // Bit-Index -> Name
        private const BIT_TO_DAY = [
            0 => 'Mon',
            1 => 'Tue',
            2 => 'Wed',
            3 => 'Thu',
            4 => 'Fri',
            5 => 'Sat',
            6 => 'Sun',
            7 => 'Special', // optional/reserved
        ];

        // Name -> Bit-Index (case-insensitive mapping)
        private const DAY_TO_BIT = [
            'mon' => 0,
            'tue' => 1,
            'wed' => 2,
            'thu' => 3,
            'fri' => 4,
            'sat' => 5,
            'sun' => 6,
            'special' => 7,
        ];

        /**
        * Prüft, ob ein bestimmter Tag im Maskenwert gesetzt ist.
        */
        public static function hasDay(int $mask, string $day): bool
            {
            $bit = self::dayToBit($day);
            return (bool)($mask & (1 << $bit));
            }

        /**
        * Setzt oder löscht einen Tag im Maskenwert.
        * Gibt den neuen Maskenwert zurück.
        */
        public static function setDay(int $mask, string $day, bool $enabled = true): int
            {
            $bit = self::dayToBit($day);
            $flag = (1 << $bit);

            if ($enabled) {
                $mask |= $flag;     // set bit
            } else {
                $mask &= ~$flag;    // clear bit
            }

            // nur Bits 0..7 behalten (optional, verhindert "Überlauf" anderer Bits)
            return $mask & 0xFF;
            }

        /**
        * Setzt mehrere Tage auf einmal (true/false), z.B. ['Mon'=>true,'Sun'=>true]
        */
        public static function setDays(int $mask, array $days): int
            {
            foreach ($days as $day => $enabled) {
                $mask = self::setDay($mask, (string)$day, (bool)$enabled);
            }
            return $mask & 0xFF;
            }

        /**
        * Liefert alle gesetzten Tage als Array von Namen zurück.
        * Optional: includeSpecial ob Bit 7 mitgeliefert werden soll.
        */
        public static function getDays(int $mask, bool $includeSpecial = true): array
            {
            $mask &= 0xFF;

            $result = [];
            foreach (self::BIT_TO_DAY as $bit => $name) {
                if ($bit === 7 && !$includeSpecial) {
                    continue;
                }
                if ($mask & (1 << $bit)) {
                    $result[] = $name;
                }
            }
            return $result;
            }

        /**
        * Erzeugt eine Maske aus einer Liste von Tagen, z.B. ['Mon','Wed','Fri'].
        */
        public static function fromDays(array $days): int
            {
            $mask = 0;
            foreach ($days as $day) {
                $mask = self::setDay($mask, (string)$day, true);
            }
            return $mask & 0xFF;
            }

        /**
        * Gibt eine menschenlesbare Darstellung zurück, z.B. "Mon, Wed, Fri".
        */
        public static function toString(int $mask, bool $includeSpecial = true): string
            {
            return implode(', ', self::getDays($mask, $includeSpecial));
            }

        /**
        * Validiert/konvertiert Tagesname -> Bit.
        */
        private static function dayToBit(string $day): int
            {
            $key = strtolower(trim($day));
            if (!array_key_exists($key, self::DAY_TO_BIT)) {
                $allowed = implode(', ', array_keys(self::DAY_TO_BIT));
                throw new InvalidArgumentException("Unknown day '{$day}'. Allowed: {$allowed}");
            }
            return self::DAY_TO_BIT[$key];
            }
        }

/**************************************************************************************************************************
 *
 * timerOps
 *
 * Timer Routinen von class timerHandling OperationCenter übernommen
 * ohne fixe Zuordnung der scriptIDs
 * 
 *  getAllEvents
 *  get_eventlist
 *  write_eventlist
 *  filter_eventlist
 *
 *  CreateTimerHour         create with $name,$stunde,$minute,$scriptID, cyclic every day at configured clock time
 *  CreateTimerSync         create with $name,$sekunden,$scriptID, cyclic every configured amount of Sekunden
 *  setTimerPerMinute       create with $name, $scriptIdActivity, $minutes, cyclic every configured amount of Minuten
 *
 *  getEventData             echo aktiv und zuletzt aufgerufen
 *  setDelayedEvent
 *  setEventTimer
 *  setDimTimer
 *  getEventTimerStatus
 *  getEventTimerID          eine TimerID holen oder rudimentär anlegen
 *  write
 *
 *
 *
 ******************************************************/

class timerOps
    {

    protected $eventlist=array();

    function __construct()
        {

        }
    
    public function getAllEvents($filter=false, $debug=false)
        {
        $resultEventList=array(); $result=array();
        $alleEreignisse = IPS_GetEventList();
        if ($debug) 
            {
            echo "timerOps::getAllEvents, insgesamt gibt es ".sizeof($alleEreignisse)." Events. ";
            if ($filter===false) echo "No Filter.";
            else if ($filter==0) echo "Filter Events.";
            else if ($filter==1) echo "Filter Cyclic Timers.";
            else if ($filter==2) echo "Filter Week Plans.";
            echo "\n";
            }
        //print_R($alleEreignisse);           // das sind schon mehr als 500 Events !!!
        foreach ($alleEreignisse as $index => $ereignisId)
            {
            if ($debug) echo str_pad($index,8).str_pad($ereignisId,8);
            $result["OID"]=$ereignisId;
            $result["Name"]=IPS_GetName($ereignisId);
            $result["Pfad"]=IPS_GetName(IPS_GetParent($ereignisId))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($ereignisId)))."/".IPS_GetName(IPS_GetParent(IPS_GetParent(IPS_GetParent($ereignisId))))."/".IPS_GetName(IPS_GetParent(IPS_GetParent(IPS_GetParent(IPS_GetParent($ereignisId)))));
                        
            $details=IPS_GetEvent($ereignisId);
            //print_r($details);
            switch ($details["EventType"])
                {
                case 0:
                    if ($debug)  "Auslöser   ";
                    $result["Type"]="Auslöser";
                    break;
                case 1:
                    if ($debug)  "Zyklisch   ";
                    $result["Type"]="Zyklisch";
                    break;
                case 2:
                    if ($debug)  "Wochenplan ";
                    $result["Type"]="Wochenplan";
                    break;
                default:
                    if ($debug)  $details["EventType"];
                }
            if ( (($filter !== false) && ($details["EventType"]==$filter)) || ($filter===false) ) $resultEventList[$index]=$result;
            if ($debug) echo str_pad(IPS_GetName($ereignisId),30)."\n";            
            }
        $this->eventlist=$resultEventList;
        }

    public function get_eventlist()
        {
        return ($this->eventlist);    
        }

    public function write_eventlist()
        {
        foreach ($this->eventlist as $index => $item)
            {
            echo str_pad($index,8);
            $this->getEventData($item["OID"]);
            }
        }
    /*
     * verwendet im DiagnoseCenter, zum suchen von Daily Events die ein Script aufrufen für die bessere Planung
     *      $eventlist->getAllEvents(1);                                            // 0 Auslöser, 1 Zyklisch, 2 Wochenplan
     *      $eventlist->filter_eventlist(["status"=>true,"DateType"=>2]);           // DateType 2 und implizit 0 sind Tägliche Aufrufe
     *
     *  Status          EventActive
     *
     *  DateType
     *
     * TriggerVariableId
     *
     */
    public function filter_eventlist($config=array(),$debug=false)
        {
        if ($debug) echo "filter_eventlist(".json_encode($config)."\n";
        $result=array(); $action=array();
        if (is_array($config))
            {
            configfileParser($config,$action,["Status","status","State","state"],"Status",null);
            configfileParser($config,$action,["DateType","datetype"],"DateType",null);
            configfileParser($config,$action,["Trigger","TriggerVariableId","TriggerVariableID","variableId","TRIGGER"],"TriggerVariableId",null);
            foreach ($this->eventlist as $index => $item)
                {
                $EreignisInfo = @IPS_GetEvent($item["OID"]);
                if ($EreignisInfo===false)
                    {
                    unset($this->eventlist[$index]);
                    echo "delete index $index , no event.\n";
                    }
                else
                    {
                    if (isset($action["Status"]))
                        {
                        if ($EreignisInfo["EventActive"]===$action["Status"])
                            {
                            if (isset($action["DateType"]))
                                {
                                if (($action["DateType"]==2) && ( ($EreignisInfo["CyclicDateType"]===$action["DateType"]) || ($EreignisInfo["CyclicDateType"]===0) ) )
                                    {
                                    // daily
                                    }
                                elseif ($EreignisInfo["CyclicDateType"]===$action["DateType"])
                                    {

                                    }  
                                else
                                    {
                                    unset($this->eventlist[$index]);
                                    }                                    
                                }
                            else echo str_pad($item["Name"],30).json_encode($EreignisInfo)."\n";   
                            }
                        else 
                            {
                            unset($this->eventlist[$index]);
                            }
                        }    
                    elseif (isset($action["TriggerVariableId"]))
                        {
                        if ($EreignisInfo["TriggerVariableID"]==$action["TriggerVariableId"])
                            {
                            $eventID=$EreignisInfo["EventID"];
                            if ($debug) echo str_pad($eventID,10).str_pad(IPS_GetName($eventID).".".IPS_GetName(IPS_GetParent($eventID)),40);
                            //echo str_pad($item["Name"],30)
                            //echo json_encode($EreignisInfo)."\n";  
                            $result[]=$EreignisInfo; 
                            }
                        }
                    else echo json_encode($EreignisInfo)."\n";
                    }
                }
            }
        return ($result); 
        }

	/* CreateTimerCalendar, Symcon befehl heisst Wochenplan
     * automatisch Timer kreieren, damit nicht immer alle Befehle kopiert werden müssen, Timer ist auf ein Script bezogen 
     * nicht zu verwechseln mit Kernmodul/instanz Calendar-Control für geplante Abwesenheiten
     * Wert	CreateEvent Beschreibung 0	Legt ein “ausgelöstes” Ereignis an, 1	ein “zyklisches” , 2 ein “Wochenplan” Ereignis an
     * hier die Variante mit dem ANlegen eines Calendar
     *      IPS_SetEventConditionDayOfTheWeekRule, IPS_SetEventScheduleGroup
     * Timer wird automatisch gestartet
     */
	public function CreateTimerCalendar($name,$parent,$configInput,$variableId=false,$debug=false)
		{
        $action=array(); $config=array();           // Platz reservieren
		$timID=@IPS_GetEventIDByName($name, $parent);
		if ($timID==false)          // neu
			{
 
			$timID = IPS_CreateEvent(2);                    // Wochenplan
			IPS_SetParent($timID, $parent);
			IPS_SetName($timID, $name);

            /*Anlegen von Aktionen 
            IPS_SetEventScheduleAction($EreignisID, 0, "Warm", 0xFF0000, "FHT_SetTemperature(\$_IPS['TARGET'], 22.5);");
            IPS_SetEventScheduleAction($EreignisID, 1, "Kalt", 0x0000FF, "FHT_SetTemperature(\$_IPS['TARGET'], 17);");
            IPS_SetEventScheduleAction($EreignisID, 2, "Öko", 0x00FF00, "FHT_SetTemperature(\$_IPS['TARGET'], 20);");   */
            //IPS_SetEventScheduleGroup

			//IPS_SetEventCyclic($timID,0,0,0,0,0,0);             //  IPS_SetEventCyclic (int $EventID, int $DateType, int $DateInterval, int $DateDay, int $DateDayInterval, int $TimeType, int $TimeInterval)
			//IPS_SetEventCyclicTimeFrom($timID,$stunde,$minute,0);  /* immer um ss:xx */
            
            // Seit IP-Symcon 6.0 erforderlich, sofern das Ereignis eine Automation ausführen soll (z.B. ein PHP-Skript)
            //IPS_SetEventAction($timID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);
            // alternativ ein PHP inline : IPS_SetEventScript ($timID, string $Skriptinhalt) 
			IPS_SetEventActive($timID,true);
			if ($debug) echo "   Timer Event ".$name." neu angelegt. Timer ist aktiviert.\n";
			}
		else                        // eventuell überarbeiten
			{
			if ($debug) echo "   Timer Event ".$name." bereits angelegt. Timer ist aktiviert.\n";
            $configEvent = IPS_GetEvent($timID);
            //print_R($configEvent);
            echo "ScheduleActions:\n";
            foreach ($configEvent["ScheduleActions"] as $index => $entry) echo "   ".str_pad($index,4).json_encode($entry)."\n";
            echo "ScheduleGroups:\n";
            foreach ($configEvent["ScheduleGroups"] as $index => $entry) 
                {
                if ($index==$entry["ID"])
                    {
                    $days=WeekdayBitmask::toString($entry["Days"]);
                    echo "   ".str_pad($index,4).str_pad($days,20).json_encode($entry)."\n";
                    //$mask = WeekdayBitmask::getDays($entry["Days"]);
                    //echo "                          ".str_pad($entry["ID"],4).str_pad($entry["Days"],10).json_encode($mask)."\n";
                    $data["Points"]=$entry["Points"];
                    echo formatPointsReadable($data)."\n";
                    }
                else echo "Warning, timerOps, wrong Formating.\n";
                }
			IPS_SetEventActive($timID,true);
			}
        configFileParser($configInput,$config,["action","Action"],"action",null);
        if (isset($config["action"]))
            {
            //print_R($config["action"]);
            foreach ($config["action"] as $index => $actionInput)
                {
                $action=array();
                configFileParser($actionInput,$action,["name","Name"],"name","Default");
                configFileParser($actionInput,$action,["color","Color"],"color",0x00AACC+$index*428);
                echo "     $index ".json_encode($action)."\n";
                IPS_SetEventScheduleAction($timID, $index, $action["name"],$action["color"], "SetValue(".(string)$variableId.",".(string)$index.");");
                }
            }

		return($timID);
		}


	/* CreateTimerHour
     * nutzt IPS_SetEventCyclic, kompatibel ab IP Symcon Version 6.0
     * automatisch Timer kreieren, damit nicht immer alle Befehle kopiert werden müssen 
     * hier die Variante mit Angabe von Stunde und Minute pro Tag
     * Timer wird automatisch gestartet
     */
	public function CreateTimerHour($name,$stunde,$minute,$scriptID,$debug=false)
		{
		/* EventHandler Config regelmaessig bearbeiten */
			
		$timID=@IPS_GetEventIDByName($name, $scriptID);
		if ($timID==false)
			{
			$timID = IPS_CreateEvent(1);
			IPS_SetParent($timID, $scriptID);
			IPS_SetName($timID, $name);
			IPS_SetEventCyclic($timID,0,0,0,0,0,0);             //  IPS_SetEventCyclic (int $EventID, int $DateType, int $DateInterval, int $DateDay, int $DateDayInterval, int $TimeType, int $TimeInterval)
			IPS_SetEventCyclicTimeFrom($timID,$stunde,$minute,0);  /* immer um ss:xx */
            // Seit IP-Symcon 6.0 erforderlich, sofern das Ereignis eine Automation ausführen soll (z.B. ein PHP-Skript)
            IPS_SetEventAction($timID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);

			IPS_SetEventActive($timID,true);
			if ($debug) echo "   Timer Event ".$name." neu angelegt. Timer um ".$stunde.":".$minute." ist aktiviert.\n";
			}
		else
			{
			if ($debug) echo "   Timer Event ".$name." bereits angelegt. Timer um ".$stunde.":".$minute." ist aktiviert.\n";
			IPS_SetEventActive($timID,true);

            // Migration bis alle umgestellt sind, auslesen etwas schwierig
            IPS_SetEventAction($timID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);            
			}
		return($timID);
		}

    /* CreateTimerSync
     * automatisch Sekunden Zyklischen Timer kreieren, damit nicht immer alle Befehle kopiert werden müssen 
     * nutzt IPS_SetEventCyclic, kompatibel ab IP Symcon Version 6.0
     * hier die Variante die alle x Sekunden aufgerufen wird
     * Timer wird nicht automatisch gestartet
     */
	public function CreateTimerSync($name,$sekunden,$scriptID,$debug=false)
		{
		$timID = @IPS_GetEventIDByName($name, $scriptID);
		if ($timID==false)
			{
			$timID = IPS_CreateEvent(1);
			IPS_SetParent($timID, $scriptID);
			IPS_SetName($timID, $name);
			IPS_SetEventCyclic($timID,0,1,0,0,1,$sekunden);      // alle x sec, kein Datumstyp-täglich, keine Auswertung, Sekunden 
			//IPS_SetEventActive($tim2ID,true);
			IPS_SetEventCyclicTimeFrom($timID,0,2,$sekunden%60);  // damit die Timer hintereinander ausgeführt werden, Sekunden modulo 60
            // Seit IP-Symcon 6.0 erforderlich, sofern das Ereignis eine Automation ausführen soll (z.B. ein PHP-Skript)
            IPS_SetEventAction($timID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);

			if ($debug) echo "   Timer Event ".$name." neu angelegt. Timer $sekunden sec ist noch nicht aktiviert.\n";
			}
		else
			{
			if ($debug) echo "   Timer Event ".$name." bereits angelegt. Timer $sekunden sec ist noch nicht aktiviert.\n";
			IPS_SetEventCyclicTimeFrom($timID,0,2,$sekunden%60);  // damit die Timer hintereinander ausgeführt werden 
			//IPS_SetEventActive($tim2ID,true);

            // Migration bis alle umgestellt sind, auslesen etwas schwierig
            IPS_SetEventAction($timID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);            
			}
		return($timID);
		}	

    /* setTimerPerMinute
     * automatisch Minuten Zyklischen Timer kreieren, damit nicht immer alle Befehle kopiert werden müssen 
     * nutzt IPS_SetEventCyclic
     * hier die Variante die alle x Minuten aufgerufen wird
     * Timer wird nicht automatisch gestartet
     */
    function setTimerPerMinute($name, $scriptIdActivity, $minutes,$debug=false)
        {
        $tim4ID = @IPS_GetEventIDByName($name, $scriptIdActivity);
        if ($tim4ID==false)
            {
            $tim4ID = IPS_CreateEvent(1);
            IPS_SetParent($tim4ID, $scriptIdActivity);
            IPS_SetName($tim4ID, $name);
            /* das Event wird alle 5 Minuten aufgerufen, der Standard Sysping, wenn nicht als FAST gekennzeichnet, läuft allerdings alle 60 Minuten */
            IPS_SetEventCyclic($tim4ID,0,1,0,0,2,$minutes);      /* alle 5 Minuten , Tägliche Ausführung, keine Auswertung, Datumstage, Datumstageintervall, Zeittyp-2-alle x Minute, Zeitintervall */
            IPS_SetEventCyclicTimeFrom($tim4ID,0,4,0);
            // Seit IP-Symcon 6.0 erforderlich, sofern das Ereignis eine Automation ausführen soll (z.B. ein PHP-Skript)
            IPS_SetEventAction($tim4ID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);

            IPS_SetEventActive($tim4ID,true);
            if ($debug) echo "   Timer Event $name neu angelegt. Timer $minutes Minuten ist aktiviert.\n";
            }
        else
            {
            if ($debug) echo "   Timer Event $name bereits angelegt. Timer $minutes Minuten ist aktiviert.\n";
            IPS_SetEventActive($tim4ID,true);
            IPS_SetEventCyclic($tim4ID,0,1,0,0,2,$minutes);      /* Tägliche Ausführung, keine Auswertung, Datumstage, Datumstageintervall, Zeittyp-2-alle x Minute, Zeitintervall */
            IPS_SetEventCyclicTimeFrom($tim4ID,0,4,0);

            // Migration bis alle umgestellt sind, auslesen etwas schwierig
            IPS_SetEventAction($tim4ID, '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}', []);
            }
        return ($tim4ID);
        }

    /* Infos über ein Timer Event ausgeben 
     */
    public function getEventData($EreignisID,$debug=false)
        {
        $EreignisInfo = @IPS_GetEvent($EreignisID);
        if ($EreignisInfo===false) echo "Timer $EreignisID not available.\n";
        else
            {
            $eventID = $EreignisInfo["EventID"];
            $lastrun=date("d.m.Y H:i:s",$EreignisInfo["LastRun"]);
            $nextrun=date("d.m.Y H:i:s",$EreignisInfo["NextRun"]);
            echo "$eventID ";
            if ($debug) $text = "(".IPS_GetName($eventID)."/".IPS_GetName(IPS_GetParent($eventID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($eventID))).")";
            else $text = "(".IPS_GetName($eventID).")";
            echo str_pad($text,72);
            echo " Lastrun $lastrun   Nextrun $nextrun  Status ".($EreignisInfo["EventActive"]?"Ein":"Aus")."  \n";
            //if ($debug) print_r($EreignisInfo);
            }
        }

    /* verwendet in IpsComponentSensor_Motion für die Delayed Bewegungungsereignisse
     *
     */
    public function setDelayedEvent($name,$scriptId,$delay,$execScript="",$debug=false)
        {
        if ($debug) echo "setDelayedEvent($name,$scriptId,$delay,$execScript,$debug) aufgerufen.\n";
        $EreignisID = @IPS_GetEventIDByName($name, IPS_GetParent($scriptId));
        if ($EreignisID === false)
            { 
            if ($debug) echo "Event nicht gefunden > neu anlegen.\n";
            $EreignisID = IPS_CreateEvent(1);
            IPS_SetName($EreignisID,$name);
            IPS_SetParent($EreignisID, IPS_GetParent($scriptId));
            }
        IPS_SetEventCyclic($EreignisID,0,1,0,0,1,$delay);           // konfigurierbar, zB alle 30 Minuten, d.h. 30 Minuten kann man still sitzen bevor keine Bewegung mehr erkannt wird 
        $zeit=time();
        $stunde=intval(date("H",$zeit),10);             // integer dezimal enkodiern
        $minute=intval(date("i",$zeit),10);             // integer dezimal enkodiern
        //IPS_SetEventCyclicTimeBounds($EreignisID,time(),0);         // damit die Timer hintereinander ausgeführt werden 
        IPS_SetEventCyclicTimeFrom($EreignisID,$stunde,$minute,0);  // (integer $EreignisID, integer $Stunde, integer $Minute, integer $Sekunde)
        if ($execScript !="") IPS_SetEventScript($EreignisID,$execScript);
        IPS_SetEventActive($EreignisID,true);

        }

	/* kommt von class Autosteuerung 
     * einen Timer anlegen und setzen, ist für ein einmaliges Event 
     */
    function setEventTimer($name,$delay,$command,$categoryIdApp,$debug=false)
	    {
    	if ($debug) echo "setEventTimer: Jetzt wird der Timer gesetzt : ".$name."_EVENT mit Zeitverzoegerung von $delay Sekunden. Befehl lautet : ".str_replace("\n","",$command)."\n";
	    IPSLogger_Dbg(__file__, 'Autosteuerung, Timer setzen : '.$name.' mit Zeitverzoegerung von '.$delay.' Sekunden. Befehl lautet : '.str_replace("\n","",$command));	
    	$zeit = time()+$delay;
    	$EreignisID = $this->getEventTimerID($name."_EVENT",$categoryIdApp);
    	IPS_SetEventActive($EreignisID,true);
	    IPS_SetEventCyclic($EreignisID, 1, 0, 0, 0, 0,0);
    	/* EreignisID, 0 kein Datumstyp:  tägliche Ausführung,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit */
	    /* EreignisID, 1 einmalig,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit */
        $tag     = intval(date("d",$zeit),10);             // integer dezimal enkodiern
        $monat   = intval(date("m",$zeit),10);             // integer dezimal enkodiern
        $jahr    = intval(date("Y",$zeit),10);             // integer dezimal enkodiern
        $stunde  = intval(date("H",$zeit),10);             // integer dezimal enkodiern
        $minute  = intval(date("i",$zeit),10);             // integer dezimal enkodiern
        $sekunde = intval(date("s",$zeit),10);             // integer dezimal enkodiern
        IPS_SetEventCyclicTimeFrom($EreignisID,$stunde,$minute,$sekunde);  // (integer $EreignisID, integer $Stunde, integer $Minute, integer $Sekunde) 
        IPS_SetEventCyclicDateFrom($EreignisID,$tag,$monat,$jahr);  // (integer $EreignisID, integer $Tag, integer $Monat, integer $Jahr)       
    	IPS_SetEventScript($EreignisID,$command);
	    }

	/* class Autosteuerung einen zyklischen Timer anlegen und setzen, ist für ein einmaliges Event 
     */
	function setDimTimer($name,$delay,$command,$categoryIdApp,$debug=false)
		{
		if ($debug) echo "setDimTimer: Jetzt wird der Timer gesetzt : ".$name."_EVENT_DIM"." und 10x alle ".$delay." Sekunden aufgerufen\n";
		IPSLogger_Dbg(__file__, 'Autosteuerung, Timer setzen : '.$name.' mit Zeitverzoegerung von '.$delay.' Sekunden. Befehl lautet : '.str_replace("\n","",$command));	
		$EreignisID = $this->getEventTimerID($name."_EVENT_DIM",$categoryIdApp);
   		IPS_SetEventActive($EreignisID,true);
   		IPS_SetEventCyclic($EreignisID, 0, 0, 0, 0, 1, $delay);
		/* EreignisID, 0 kein Datumstyp:  tägliche Ausführung,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 1 Sekuendlich,  Anzahl Sekunden */
		/* EreignisID, 0 kein Datumstyp:  tägliche Ausführung,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit */
		/* EreignisID, 1 einmalig,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit */
   		IPS_SetEventScript($EreignisID,$command);
		}

	/* für einen Timer Namen den Status zurückmelden 
     * beim Status wird auch die targetTime des Timers berücksichtigt, wenn die bereits in der Vergangenheit liegt kann der Timer auch noch aktiv sein
     *
     * verwendet in class Autosteuerung
     */
    function getEventTimerStatus($name,$categoryIdApp,$debug=false)
	    {
    	$EreignisID = $this->getEventTimerID($name,$categoryIdApp);         // timerID abfragen oder wenn nicht vorhanden einen Timer ohne besondere Parametrierung anlegen
        if ($debug) echo "Timer ID : ".$EreignisID."   (".IPS_GetName($EreignisID)."/".IPS_GetName(IPS_GetParent($EreignisID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($EreignisID))).")\n";
        $status=IPS_GetEvent($EreignisID);
        //print_r($status);
        //echo $status["EventActive"]."   ".date("Y-m-d H:i:s",$targetTime)."   ".$status["CyclicDateFrom"]["Day"].".".$status["CyclicDateFrom"]["Month"].".".$status["CyclicDateFrom"]["Year"]." ".$status["CyclicTimeFrom"]["Hour"].":".$status["CyclicTimeFrom"]["Minute"].":".$status["CyclicTimeFrom"]["Second"]."\n";
        $targetTime=strtotime($status["CyclicDateFrom"]["Day"].".".$status["CyclicDateFrom"]["Month"].".".$status["CyclicDateFrom"]["Year"]." ".$status["CyclicTimeFrom"]["Hour"]
            .":".$status["CyclicTimeFrom"]["Minute"].":".$status["CyclicTimeFrom"]["Second"]);
        if ( ($status["EventActive"]==true) && (time()<=$targetTime) ) $result=true;
        else $result=false;    
        return($result);
        }

	/*   
     * mit Übergabe categoryIdApp wird die EreignisID dort anhand des Namen gesucht
     * eine TimerID abfragen oder wenn nicht vorhanden einen Timer ohne besondere Parametrierung anlegen 
     *
     * verwendet in class Autosteuerung
     */
    function getEventTimerID($name,$categoryIdApp)
	    {
	    $EreignisID = @IPS_GetEventIDByName($name,  $categoryIdApp);
    	if ($EreignisID === false)
	    	{ //Event nicht gefunden > neu anlegen
		    $EreignisID = IPS_CreateEvent(1);
    		IPS_SetName($EreignisID,$name);
	    	IPS_SetParent($EreignisID, $categoryIdApp);
		    }
		return($EreignisID);
		}


    /**
    * Formatiert ein "Start"-Objekt (Hour/Minute/Second) zu HH:MM:SS
    * Akzeptiert auch alternative Keys, falls vorhanden (z.B. h/m/s).
    */
    function formatTime(array $start): string
        {
        $h = (int)($start['Hour']   ?? $start['hour']   ?? $start['H'] ?? 0);
        $m = (int)($start['Minute'] ?? $start['minute'] ?? $start['M'] ?? 0);
        $s = (int)($start['Second'] ?? $start['second'] ?? $start['S'] ?? 0);
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
        }

    /**
    * Gibt Sekunden seit 00:00:00 zurück, um sauber sortieren zu können.
    */
    function timeToSeconds(array $start): int
        {
        $h = (int)($start['Hour']   ?? $start['hour']   ?? $start['H'] ?? 0);
        $m = (int)($start['Minute'] ?? $start['minute'] ?? $start['M'] ?? 0);
        $s = (int)($start['Second'] ?? $start['second'] ?? $start['S'] ?? 0);
        return $h * 3600 + $m * 60 + $s;
        }


    /**
    * Generischer "Points" Formatter:
    * - sortiert nach Startzeit
    * - optional: ActionID/ID mappen auf Labels
    * - optional: extra Felder ausgeben
    */
    function formatPointsReadable(
            array $data,
            array $options = []
        ): string {
        $opts = array_merge([
            'pointsKey'      => 'Points',
            'sortByTime'     => true,
            'showIndex'      => true,
            'showRawStart'   => false,
            'includeFields'  => [],   // z.B. ['Foo', 'Bar'] falls Points weitere Felder haben
            'idLabelMap'     => [],   // z.B. [0=>'Point A', 1=>'Point B']
            'actionLabelMap' => [],   // z.B. [0=>'OFF', 1=>'ON', 2=>'DIM']
            'linePrefix'     => '      • ',
        ], $options);

        $debug=true;
        $pointsKey = $opts['pointsKey'];
        //if ($debug) echo "formatPointsReadable $pointsKey\n";
        $points = $data[$pointsKey] ?? null;

        if (!is_array($points)) {
            return "Keine gültigen '$pointsKey' gefunden.\n";
        }

        // Sortieren nach Zeit, falls gewünscht
        if ($opts['sortByTime']) {
            usort($points, function ($a, $b) {
                $sa = $this->timeToSeconds((array)($a['Start'] ?? []));
                $sb = $this->timeToSeconds((array)($b['Start'] ?? []));
                return $sa <=> $sb;
            });
        }

        $out = [];
        //$out[] = "Points (" . count($points) . "):";

        foreach ($points as $i => $p) {
            if (!is_array($p)) continue;

            $id       = $p['ID'] ?? null;
            $actionId = $p['ActionID'] ?? null;
            $start    = (array)($p['Start'] ?? []);

            $timeStr  = $this->formatTime($start);

            // Labels auflösen
            $idLabel = ($id !== null && isset($opts['idLabelMap'][$id]))
                ? $opts['idLabelMap'][$id]
                : null;

            $actionLabel = ($actionId !== null && isset($opts['actionLabelMap'][$actionId]))
                ? $opts['actionLabelMap'][$actionId]
                : null;

            $parts = [];

            if ($opts['showIndex']) {
                $parts[] = "#".($i+1);
            }

            $parts[] = $timeStr;

            if ($id !== null) {
                $parts[] = "ID={$id}" . ($idLabel ? " ({$idLabel})" : "");
            }

            if ($actionId !== null) {
                $parts[] = "ActionID={$actionId}" . ($actionLabel ? " ({$actionLabel})" : "");
            }

            // Zusatzfelder generisch ausgeben
            foreach ((array)$opts['includeFields'] as $field) {
                if (array_key_exists($field, $p)) {
                    $val = $p[$field];
                    if (is_array($val) || is_object($val)) {
                        $val = json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                    $parts[] = "{$field}={$val}";
                }
            }

            if ($opts['showRawStart'] && !empty($start)) {
                $parts[] = "StartRaw=" . json_encode($start, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $out[] = $opts['linePrefix'] . implode(" | ", $parts);
        }

        return implode("\n", $out) . "\n";
        }

    /**
    * Bonus: Pretty-Print JSON (falls du einfach "lesbar" meinst).
    */
    function prettyJson(mixed $value): string
        {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        }

    function write($string)
        {
        echo $string;
        }

    }

/**************************************************************************************************************************
 *
 * curlOps
 *
 * curl Routinen zusammengefasst
 *  
 *  downloadFile
 *  getJsonConfig
 *
 *
 *
 *
 ******************************************************/

class curlOps
    {

    function __construct()
        {

        }

    /* eine Datei in einem Target Verzeichnis speichern
     * $url = "https://www.7-zip.org/a/7zr.exe";
     *
     */
    function downloadFile($url, $dir, $debug=false)
        {
        $ch = curl_init($url);              // Initialize the cURL session
        $file_name = basename($url);
        $save_file_loc = $dir . $file_name;             // Save file into file location
        if ($debug) echo "downloadFile, save Url with Filename $file_name to $save_file_loc.\n";
        $fp = fopen($save_file_loc, 'wb');              // Open file für Target
        if ($fp===false) return (false);
        
        // It set an option for a cURL transfer
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        
        curl_exec($ch);             // Perform a cURL session
        
        curl_close($ch);           // Closes a cURL session and frees all resources
    
        fclose($fp);                // Close file

        return (true);
        }

    function getJsonConfig($url)
        {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL,$url); //set the url we want to use
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $result= curl_exec ($ch); 
        $config = json_decode($result,true);            
        return ($config);
        }

    }


/**************************************************************************************************************************
 *
 * geoOps siehe Startpage_Update
 *
 * geo Routinen zusammengefasst
 *  
 * Abstandsberechnung vereinfacht nach https://www.kompf.de/gps/distcalc.html 
 *  
 *      __construct
 *      distance
 *      writePosDegrees
 *      PosDDDegMinSec
 *      DDDegMinSec
 *      
 *      roundvariantfix
 *
 ******************************************************/


class geoOps
    {

    function __construct()
        {

        }

    /* distance = sqrt(dx * dx + dy * dy)
     * mit distance: Entfernung in km 
     * dx = 71.5 * (lon1 - lon2)                    Abstand Breitenkreisen für unsere breite 49 Grad
     * dy = 111.3 * (lat1 - lat2)                   Abstand Länge für unseren bereich 9 Grad
     * lat1, lat2, lon1, lon2: Breite, Länge in Grad
     */
    public function distance($pos1,$pos2)
        {
        $dx= 71.5*($pos1["north"]-$pos2["north"]);
        $dy= 111.3*($pos1["east"]-$pos2["east"]);
        $dist=sqrt($dx*$dx+$dy*$dy);
        return $dist;
        }

    public function writePosDegrees($posd)
        {
        return( $posd["north"]["deg"]."°". $posd["north"]["min"]."'". $posd["north"]["sec"]."\"N ".$posd["east"]["deg"]."°". $posd["east"]["min"]."'". $posd["east"]["sec"]."\"E");
        }

    public function PosDDDegMinSec($pos)
        {
        $posd=array();
        if (is_array($pos))
            {
            if (isset($pos["north"])) $posd["north"] = $this->DDDegMinSec($pos["north"]);    
            if (isset($pos["east"]))  $posd["east"]  = $this->DDDegMinSec($pos["east"]);    
            if (isset($pos["name"]))  $posd["name"]  = $pos["name"];    
            return $posd;
            }   
        return false; 
        }

    /* aus einem Gradwert mit Komma ein Grad Minuten Sekunden mit Komma machen
     */
    public function DDDegMinSec(float $DD)
        {
        $A = abs($DD);
        $B = $A * 3600;                                                 // in secs
        $C = round($B - 60 * $this->roundvariantfix($B / 60), 2);       // Runden auf 100stel secs

        if ($C == 60) {
            $D = 0;
            $E = $B + 60;                   // die hundertsel Rundung holt auf die volle Minute auf
        } else {
            $D = $C;
            $E = $B;
        }

        if ($DD < 0) {
            $DDDeg = $this->roundvariantfix($E / 3600) * (-1);
        } else {
            $DDDeg = $this->roundvariantfix($E / 3600);
        }
        $DDMin = fmod(floor($E / 60), 60);
        $DDSec = $D;

        return ["deg"=>$DDDeg,"min"=>$DDMin, "sec"=>$DDSec];

        }

    /* wenn Wert größer 0 floor, wenn kleiner 0 ist ceil nehmen
     * floor macht aus 4.3 -> 4, 9.999 -> 9, aber aus -3.14 -> -4 daher bei neg. Werten ceil und -3.14 -> -3
     * das heisst wir vernichten die Kommastellen, egal ob plus oder minus
     * der Wert bleibt float, geht daher auch für sehr grosse Zahlen
     */
    protected function roundvariantfix($value)
        {
        $roundvalue = 0;
        if ($value >= 0)
            $roundvalue = floor($value);
        elseif ($value < 0)
            $roundvalue = ceil($value);
        return $roundvalue;
        }

    }

/**************************************************************************************************************************
 *
 * Convert behavior curves
 *
 * daylight in %
 *
 * 
 *
 ******************************************************/


    class convertOps
        {
        protected $convertdata;

        function __construct($debug=false)
            {
            // Location Control
            $modulhandling = new ModuleHandling();		// true bedeutet mit Debug    
            $oids = $modulhandling->getInstances('Location Control');           // jede IP Symcon Instanz hat ihre geografischen Ort hinterlegt, wenn der User es eingegeben hat
            //print_R($oids);
            $daystart = $this->daystart();
            foreach ($oids as $oid) 
                {
                /*
                $config=json_decode(IPS_GetConfiguration($oid),true);
                print_R($config);
                $configform = json_decode(IPS_GetConfigurationForm($oid),true);
                $actions = $modulhandling->lookforkeyinarray($configform,"actions");         // actions->[0]->values oder actions->values
                $values  = $modulhandling->lookforkeyinarray($actions[0],"values",$debug); 
                $resultDevices=$modulhandling->findAllParentsConfigForm($values,$debug);
                $modulhandling->analyseConfigForm($resultDevices);        
                print_r($configform);   */
                $childs=IPS_GetChildrenIDs($oid);
                foreach ($childs as $child)
                    {
                    $name=IPS_GetName($child);
                    //echo str_pad($name,40).str_pad(getValueIfFormatted($child),20)."\n";
                    // normiere Tag
                    if ($name=="Sonnenaufgang") $rise=GetValue($child)-$daystart;
                    if ($name=="Sonnenuntergang") $dawn=GetValue($child)-$daystart;
                    }
                if ($rise>24*60*60) $rise = $rise - (24*60*60);
                if ($dawn>24*60*60) $dawn = $dawn - (24*60*60);
                if ($debug) echo "from 00:00 onwards rise in ".nf($rise,"sec")." dawn in ".nf($dawn,"sec")."   \n";
                }

            // mann könnte noch mehr datenpunkte definieren

            $convert = array(
                    0  =>       1,
                    $rise =>    1, 
                    (($dawn-$rise)/2+$rise) => 100,
                    $dawn => 1,
                    (24*60*60) => 1,
            );
            ksort($convert);
            $this->convertdata=$convert;
            if ($debug) print_r($this->convertdata);
            }

        function daystart()
            {
            $newtime=time();
            $year  = (integer)date("Y",$newtime);
            $month = (integer)date("m",$newtime);
            $day = (integer)date("d",$newtime);
            $daystart = mktime(0, 0, 0, $month, $day, $year); 
            return ($daystart);               
            }


        function convert($input, $debug=false)
            {    

            $actual=$input;
            //echo nf($actual,"sec")."\n";
            
            $start=false; $end=false; $startindex=false; $endindex=false; 
            foreach ($this->convertdata as $index => $result)
                {
                if (($end===false) && ($actual<=$index)) { $end=$result; $endindex = $index; }
                if (($end===false) && ($actual>=$index)) { $start=$result; $startindex=$index; }
                }
            if ($actual == $startindex) return($start);
            $normstart=$startindex; $norm=($endindex-$startindex); $actual= ($actual-$normstart)/$norm;
            $normstart=min($start,$end);$normend=max($start,$end); $norm=$normend-$normstart;
            if ($norm>0) 
                {
                $first=($start-$normstart)/$norm; 
                $last=($end-$normstart)/$norm; 
                }
            else { $first=0; $last=0; }
            //echo "si $startindex  s $start  a $actual  ei $endindex  e $end first $first last  $last  \n";
            if ($first==$last) $input=$actual;
            elseif ($first>$last) $input=(1-$actual*$actual);
            else $input=1-(1-$actual*$actual);
            $output=$input*$norm+$normstart;
            //echo " $actual   $first     $last    $output \n";
            return (round($output,0));
            }
        }

/**************************************************************************************************************************
 *
 * errorAusgabe
 *
 * nicht verwendet
 *
 * 
 *
 ******************************************************/


class errorAusgabe
    {

    function __construct()
        {

        }

    function write($string)
        {
        echo $string;
        }

    }


/***********************************************************************************
 *
 * Die Komplette Installation von Components in einer Klasse zusammenfassen
 *
 * __construct
 * getArchiveSDQL_HandlerID
 * listOfRemoteServer
 * getStructureofROID
 *
 * registerEvent
 * getComponent
 * workOnDeviceList
 * workOnHomematicList
 * addOnKeyName
 * getKeyword
 * installComponent  (DEPRICIATED)
 * installComponentFull
 *
 *
 * setLogging
 * getLoggingStatus
 *
 *
 *********************************************************************************************/

class ComponentHandling
    {

    private $archiveHandlerID; 
    private $archiveSQL_HandlerID;                              // zusätzliches Logging in MySQL  

    private $installedModules, $debug;
    private $remote, $messageHandler;
    
    protected $configMessage;
    protected $archiveSDQL_HandlerID;

    /* ComponentHandling Klasse initialisiseren 
     * kann archiveHandlerID und archiveSDQL_HandlerID
     * wenn Modul vorhanden auch RemoteAccess
     *
     */
	public function __construct($debug=false)
        {
        $this->debug=$debug;
        $this->archiveHandlerID=IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
		$moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
		$this->installedModules=$moduleManager->GetInstalledModules();
		if (isset ($this->installedModules["RemoteAccess"]))
			{
			IPSUtils_Include ("RemoteAccess_class.class.php","IPSLibrary::app::modules::RemoteAccess");
			IPSUtils_Include ("RemoteAccess_Configuration.inc.php","IPSLibrary::config::modules::RemoteAccess");			
			$this->remote=new RemoteAccess();
            $this->messageHandler = new IPSMessageHandlerExtended();              // RemoteAccess Class
            }
        else
            {
            IPSUtils_Include ('IPSMessageHandler.class.php', 'IPSLibrary::app::core::IPSMessageHandler');
            $this->messageHandler = new IPSMessageHandler();
            }
        $this->configMessage=IPSMessageHandler_GetEventConfiguration();
        
        $modulhandling = new ModuleHandling();		// true bedeutet mit Debug
        if (isset($modulhandling->getInstances("Archive Control MySQL")[0])) $this->archiveSDQL_HandlerID=$modulhandling->getInstances("Archive Control MySQL")[0];
        else $this->archiveSDQL_HandlerID=false;
        }

    /* ComponentHandling::getArchiveSDQL_HandlerID
     * für den Fall dass ein entsprechendes MariaDB Modul installiert ist die passende Instanz dafür zurück geben 
     */ 
    public function getArchiveSDQL_HandlerID()
        {
        return($this->archiveSDQL_HandlerID);
        }

    /* ComponentHandling::listOfRemoteServer
     * Liste der remote Server ausgeben 
     */
    public function listOfRemoteServer($debug=false)
        {
		$remServer=array();
		if (isset ($this->installedModules["RemoteAccess"]))
			{
			$status=$this->remote->RemoteAccessServerTable();
			$text=$this->remote->writeRemoteAccessServerTable($status);
        	$remServer=$this->remote->get_listofROIDs();
	        if ( ($text!="") && $debug)
    	        {
		       	echo "Liste der Remote Logging Server (mit Status Active und für Logging freigegeben):        \n";
            	echo $text;
    			echo "Liste der ROIDs der Remote Logging Server (mit Status Active und für Logging freigegeben):   \n";
		    	echo $this->remote->write_listofROIDs();
        	    }
            }
        return($remServer);
        } 

    /* ComponentHandling::getStructureofROID
     * die Remote Struktur für das Keyword auslesen, verwendet Modul RemoteAccess und kann Debug
     * wird von installComponentFull verwendet
     */
    public function getStructureofROID($keyword,$debug=false)
        {
        $struktur=array();
		if (isset ($this->installedModules["RemoteAccess"]))
			{        
			$struktur=$this->remote->get_StructureofROID($keyword);
            if ( ((sizeof($struktur))>0) && $debug)
                {
    			echo "      Struktur Server für $keyword ausgeben:             \n";
	    		foreach ($struktur as $Name => $Eintraege)
		    		{
			    	echo "        ".$Name." für $keyword  hat ".sizeof($Eintraege)." Eintraege \n";
				    //print_r($Eintraege);
    				foreach ($Eintraege as $Eintrag) echo "           ".$Eintrag["Name"]."   ".$Eintrag["OID"]."\n";
                    }
				}           
            }
        return($struktur);
        }

    /* ComponentHandling::register Event
     */
    public function registerEvent($oid,$update,$component,$module,$commentField)
        {
        if ($this->debug) echo "ComponentHandling::registerEvent($oid,'$update','$component','$module','$commentField'); aufgerufen.\n";    
		//$messageHandler->CreateEvents(); /* * Erzeugt anhand der Konfiguration alle Events */
		//$messageHandler->CreateEvent($oid,"OnChange");  /* reicht nicht aus, wird für HandleEvent nicht angelegt */
        $change=false;
        if (isset($this->configMessage[$oid])) 
            {
            if ($this->debug) echo "  $oid -> in Config gefunden:\n";
            $compare=$this->configMessage[$oid];
            if ( ($compare[0] != $update) || ($compare[1] != $component) || ($compare[2] != $module) ) 
				{
				$change = true;
				echo "    Event $oid neu konfigurieren mit \"$update\",\"$component\",\"$module\"\n";
				}
            }
		else 
			{
			$change = true;
			echo "    Event $oid neu registrieren mit \"$update\",\"$component\",\"$module\"\n";
			}
        if ($change)
            {
		    $this->messageHandler->RegisterEvent($oid,$update,$component,$module);
		    //echo "    Event $oid registriert mit \"$update\",\"$component\",\"$module\"\n";
			$eventName = $update.'_'.$oid;
			$scriptId  = IPS_GetObjectIDByIdent('IPSMessageHandler_Event', IPSUtil_ObjectIDByPath('Program.IPSLibrary.app.core.IPSMessageHandler'));
			$eventId   = @IPS_GetObjectIDByIdent($eventName, $scriptId);
			if ($eventId) 
				{
				echo "    Event $eventName mit Kommentarfeld versehen.EventId $eventId gefunden.\n";
				IPS_SetInfo($eventId,$commentField);
				}
            }
        else echo "    Event $oid ist bereits korrekt mit \"$update\",\"$component\",\"$module\" registriert.\n";    
        }

    /***********************************************************************************
    *
    * ComponentHandling::getComponent, nach Keywords aus den Geräten in einer Liste die richtigen finden und entsprechend behandeln
    * Die Liste kann entweder die HardwareListe oder die DeviceListe aus EvaluateHardware sein, wird automatisch erkannt. Zusätzlich funktioniert jetzt auch eine MySQL Anbindung
    * Teil von installComponentFull
    * Es wird aufgerufen wenn Elements ein Array ist entweder
    *       workOnDeviceList
    *       workOnHomematicList
    * sonst beginnt die MySQL Abarbeitung
    *
    * Abhängig vom Ausgabeswitch write wird 
    *       Array       array component mit den einzelnen COIDs und wenn debug echo result
    *       Install     array install mit den vollständigen Einträgen
    *       false       text result
    *
    * HardwareListe:
    * $keywords kann ein Eintrag oder ein Array sein
    * Die Elements sind die Geräteliste aus EvaluateHardware_include, sortiert nach Name, im COID sind die Unterobjekte nach denen die oder das Keyword verglichen wird
    * Bei einem array ist das ausschlaggebende Keyword immer das erste, die anderen keywords sind zusätzliche Vergleichsoperatoren
    *
    * Es gibt vorgefertigte TYPE_ keywords: TYPE_ACTUATOR, TYPE_CONTACT, TYPE_THERMOSTAT
    *
    * DeviceList,MySQL
    * kann nur mehr die TYPE_ keywords und erweitert mit REGISTER
    *
    * Return ist ein Array nit den wichtigsten Informationen über jeden Component
    * Anzeige der einzelnen Components erfolgt zB aus OperationCenterLibrary $DeviceManager->writeCheckStatus($result)
    *
    ****************************************************************************************/    

	function getComponent($Elements,$keywords, $write="Array", $debug=false)
		{
        $component=array(); $install=array(); $result="";
		$totalfound=false;
		
        if ($this->debug) $debug=true;
        if ($debug)
            {
            $once=true;
            if ( is_array($keywords) )          // Keywords ist ein Array
                {
                if (is_array($Elements))                    // Elements ist ein Array
                    {
                    echo "   getComponent: Passende Geraeteregister in Elements suchen für ";
                    }
                else 
                    {
                    echo "   getComponent: Passende Geraeteregister in MySQL Database suchen für ";
                    }
                foreach ($keywords as $index => $entry) echo "\"$index => $entry\" ";
                echo ":\n";
                }
            else 
                {
                echo "   getComponent: Passende Geraeteregister in ELements suchen für \"$keywords\" :\n";
                if (is_array($Elements)===false) echo "MySQL Database oder Fehler ?\n";                    
                }
            }
        else $once=false;		

        if (is_array($Elements))
            {
            /* für alle Instanzen in der Liste machen, keyword muss vorhanden sein */
            if ($debug) echo "     Elements ist ein array mit ".sizeof($Elements)." Eintraegen. Nichts weiter tun. \n";
            foreach ($Elements as $Key)
                {
                $count=0; $countNo=0; $max=0; $maxNo=0; $found=false;

                if ( (isset($Key["Type"])) && (isset($Key["Instances"])) )
                    {
                    /******* devicelist als Formattierung */  
                    if ($debug && $once) echo "     ****** devicelist als Formattierung, workOnDeviceList aufrufen.\n";
                    $count++; 
                    $keyName=$this->workOnDeviceList($Key, $keywords,($debug>1));
                    //if ($debug) echo "       Aufruf workOnDeviceList(".json_encode($Key).", ".json_encode($keywords).",$debug).\n";                       
                    }               // ende deviceList durchsuchen
                else    
                    {
                    /********** hardwareList als Formattierung 
                    * Übergabe entweder mit einem Keyword oder einem array
                    * Hardwareliste ist nach COIDs organisiert
                    */                    
                    //echo " getComponent HardwareList Entry: \n"; print_r($Key); 
                    if ($debug && $once) echo "     ****** hardwarelist als Formattierung, workOnHomematicList aufrufen.\n";
                    $keyName=$this->workOnHomematicList($Key, $keywords,$debug);
                    }           // Ende Hardware Liste durchsuchen
                if (isset($keyName[0]))
                    {
                    if ($debug) echo "Mehrere Ergebnisse erkannt   (".sizeof($keyName).").\n";
                    foreach ($keyName as $index => $entry)
                        {
                        if (isset($entry["Name"]))
                            {
                            if ($debug) echo "  Gefunden ".$entry["Name"]." : ".json_encode($entry)."\n";
                            $totalfound=true;
                            $status=$this->addOnKeyName($entry,($debug>1));                      // Array entry wird ausgehend von OID,COID,KEY,Name erweitert um 
                            if ($status===false) return (false);
                            $component[]=(integer)$entry["COID"];
                            //$install[$entry["Name"]]=$entry;
                            $install[]=$entry;
                            if ($this->debug) $result .= "  ".str_pad($entry["Name"]."/".$keyword,50)." = ".GetValueIfFormatted($coid)."   (".date("d.m H:i",IPS_GetVariable($coid)["VariableChanged"]).")       \n";
                            }   // ende Found
                        }
                    }
                if (isset($keyName["Name"]))
                    {
                    if ($debug) echo "Gefunden ".$keyName["Name"]." : ".json_encode($keyName)."\n";
                    $totalfound=true;
                    $status=$this->addOnKeyName($keyName,$debug);                      // Array keyname wird ausgehend von OID,COID,KEY,Name erweitert um 
                    if ($status===false) return (false);
                    $component[]=(integer)$keyName["COID"];
                    $install[$keyName["Name"]]=$keyName;
                    if ($this->debug) $result .= "  ".str_pad($keyName["Name"]."/".$keyword,50)." = ".GetValueIfFormatted($coid)."   (".date("d.m H:i",IPS_GetVariable($coid)["VariableChanged"]).")       \n";
                    }   // ende Found
                $once=false;                // nur einmal manches ausgeben    
                } /* Ende foreach elements  */
            }           // Ende is_array
        else
            {           // MySQL Datenbank, es gibt keine Elementsliste als Übergabe
            if ($debug) echo "         Aufruf der MySQL Datenbank ";
            IPSUtils_Include ('MySQL_Library.inc.php', 'IPSLibrary::app::modules::EvaluateHardware');
            IPSUtils_Include ("EvaluateHardware_Configuration.inc.php","IPSLibrary::config::modules::EvaluateHardware");
            $Elements=array();          // umdefinieren, damit wenn nichtsgefunden wird die Fehlerausgabe nicht scheitert
            $typeChanKey="?"; $typeRegKey="?";             
            if ( is_array($keywords) )
                {
                foreach ($keywords as $index => $entry)
                    {
                    if ( ((strtoupper($index)) == "TYPECHAN") || ($index === 0) )  $typeChanKey=$entry; 
                    if ( ((strtoupper($index)) == "REGISTER") || ($index === 1) )  $typeRegKey=$entry; 
                    //if ($once) echo "        $index => $entry \n";
                    }
                }
            else echo "Error\n";
            if ($debug) echo " mit Channel $typeChanKey und Register $typeRegKey.\n";
            $keyName=array();
            //$oids=getfromDatabase($typeChanKey,$typeRegKey,false,$debug);           // dritter Parameter ist alternative
            $oids=getfromDatabase($typeChanKey,$typeRegKey);           // dritter Parameter ist alternative, keine Debuginfos ausgeben
            //if ($debug) print_r($oids);
            $install=array();
            if ($oids!==false)          // Fehlerausgabe wenn keine datenbank installiert ist auch hier noch einmal abfangen
                {            
                foreach ($oids as $oid)
                    {
                    $totalfound=true;
                    $keyName["Name"]=$oid["Name"];
                    $keyName["OID"]=$oid["OID"];
                    $keyName["COID"]=$oid["COID"];
                    $keyName["KEY"]=$oid["TypeRegKey"];
                    $keyName["COMPONENT"]=$oid["componentName"];
                    $keyName["MODULE"]=$oid["moduleName"];
                    $status=$this->addOnKeyName($keyName,$debug);                          // hier alle Zusatzinformationen dazupacken
                    if ($status===false) return (false);
                    $component[]=(integer)$keyName["COID"];
                    $install[$keyName["Name"]]=$keyName;
                    }
                }
            }               // ende MySQL Analyse

		if ( (!$totalfound) && (sizeof($Elements)>0) ) if ($debug) echo "************getComponent, Warning, keine Einträge für ".json_encode($keywords)." gefunden.\n";
        switch ($write)
            {
            case "Array":
                if ($debug) echo $result;
                //echo json_encode($component)."\n";
                return ($component);
                break;
            case "Install":         // InstallComponentFull ruft mit keyword "install" auf, zurück kommt $install[Name] => keyname
                //if ($debug) echo $result;
                //echo json_encode($install)."\n";
                return ($install);
                break;
            default:
                return ($result);
                break;
            }
        return (false);             // Ergebnis wird schon vorher zurückgemeldet, abhängig von write
		}	

    /* ComponentHandling::workOnDeviceList
     * Handle Keys and Keywords on deviceList 
     *      Key         Eintrag eines Gerätes/device
     *      keywords    etwas wie ["TYPECHAN" => "TYPE_METER_CLIMATE","REGISTER" => "CO2"]
     *
     * return Keyname mit einem oder mehreren Einträgen
     *   beinhaltet folgende Informationen:
     *              ok ["Name"]
     *              ok ["COID"]=(integer)$coid;
     *              ok ["OID"]=$oid;
     *              ok ["KEY"]=$keyword;
     *
     *               $install[$keyName]["TYP"]=$variabletyp;
     *               $install[$keyName]["INDEX"]=$index;
     *               $install[$keyName]["PROFILE"]=$profile;					 
     *               $install[$keyName]["DETECTMOVEMENT"]=$detectmovement;
     *               $install[$keyName]["INDEXNAMEEXT"]=$indexNameExt;
     *
     * es wird ein Eintrag von devicelist übergeben, es muss Channels definiert sein, pro Instanz schauen ob der TYPECHAN => TYPE_xxx als Key vorhanden ist, sich für diese Instanz dann eben die OID holen
     * wenn auch ein Registereintrag da ist, diesen nehmen, sonst jeden Wert überschreiben, damit wirds halt der letzte Eintrag
     *
     * is called by getComponent, to improve readability
     */
    function workOnDeviceList($Key, $keywords, $debug=false)
        {
        //$debug=false;     
        //if ($debug) echo "workOnDeviceList aufgerufen von getComponent mit den Parametern (".json_encode($Key).", ".json_encode($keywords).",$debug):\n";  
        $keyName=array();
        $keyNames=array();          // es kann auch mehrere Ergbenisse innerhalb eines Device geben, zuerst beim Durchgangssensor aufgetreten

        $once=false;
        $typeChanKey="?"; $typeRegKey="?"; 
        if ( is_array($keywords) )
            {
            foreach ($keywords as $index => $entry)
                {
                if ( ((strtoupper($index)) == "TYPECHAN") || ($index === 0) )  $typeChanKey=$entry; 
                if ( ((strtoupper($index)) == "REGISTER") || ($index === 1) )  $typeRegKey=$entry; 
                //if ($once) echo "        $index => $entry \n";
                }
            }
        else $typeChanKey=$keywords;
        //if ($debug) echo "   workOnDeviceList, Umsetzung der Eingabe auf $typeChanKey und $typeRegKey. Wir suchen in der Devicelist einen Channel mit einer Instanz mit Namen $typeChanKey \n";
        $linktoinstance=false;
        $countInstances=sizeof($Key["Instances"]);
        $countChannels=sizeof($Key["Channels"]);
        if ($countInstances != $countChannels) 
            {
            if ($countInstances != 1) echo "Warning, Instances $countInstances and Channels $countChannels are not the same.\n";
            else $linktoinstance=0;
            }
        if (isset($Key["Channels"]))
            {
            foreach ($Key["Channels"] as $index => $instance)       // es gibt mehrere channels, alle channels durchgehen, index
                {
                //print_r($instance);
                if (isset($instance[$typeChanKey]))         // gibt es denn einen passenden TYPECHAN Eintrag mit typeChanKey im Array 
                    {
                    //if ($debug) echo "    workOnDeviceList, first success \"$typeChanKey\" found ".json_encode($instance[$typeChanKey]).". Check now register \"$typeRegKey\" as well.\n";         // Register may still be wrong, then return empty array 
                    if ($linktoinstance !== false) 
                        {
                        //$debug=true;
                        if ($debug) echo "    workOnDeviceList, first success \"$typeChanKey\" found. Only one Instance ($countInstances) but several Channels ($countChannels) : $index -> $linktoinstance   Debug $debug\n";
                        $indexInstance=$linktoinstance;
                        }
                    else $indexInstance=$index;
                    if (isset($Key["Instances"][$indexInstance]["OID"])===false)
                        {
                        echo "Warning, ComponentHandling::workOnDeviceList, Channels ($countChannels) $index does not fit to Instances ($countInstances) $indexInstance. ".json_encode($keywords)." \n";
                        print_r($Key);
                        break;    
                        }
                    $keyName["OID"] = $Key["Instances"][$indexInstance]["OID"];
                    $oid = $keyName["OID"];
                    $channelTypes   = $Key["Channels"][$index]["TYPECHAN"];
                    $types = explode(",",$channelTypes);
                    $keyName["COID"]=false;
                    if (array_search($typeChanKey,$types) !== false)            // ungleich false, da tatsächliche Position zurückgemeldet wird, also auch 0
                        {
                        $channelRegister = $Key["Channels"][$index][$typeChanKey];    
                        foreach ($channelRegister as $IDkey => $varName)                    // alle Register auslesen
                            {
                            if ($IDkey == $typeRegKey)
                                {
                                if ($debug) echo "   $IDkey gefunden,suche $varName in $oid !\n";
                                $keyName["COID"]=@IPS_GetObjectIDByName($varName,$oid);
                                if ($keyName["COID"]===false) $keyName["COID"]=@IPS_GetObjectIDByIdent($varName,$oid);
                                $keyName["KEY"]=$typeRegKey;
                                if ( ($debug) && false) 
                                    {
                                    if (isset($keyName["Name"])) echo "        DeviceList für TYPECHAN => $typeChanKey und REGISTER => $typeRegKey gefunden : ".$keyName["Name"]."  ".$keyName["OID"]."  $channelTypes \n";
                                    else  echo "        DeviceList für TYPECHAN => $typeChanKey und REGISTER => $typeRegKey gefunden : ".$keyName["OID"]."  $channelTypes \n";
                                    }
                                $keyName["Name"]=$instance["Name"];
                                $keyNames[]=$keyName;
                                }
                            elseif ($typeRegKey=="?") 
                                {
                                $keyName["COID"]=@IPS_GetObjectIDByName($varName,$oid);
                                if ($keyName["COID"]===false) $keyName["COID"]=@IPS_GetObjectIDByIdent($varName,$oid);          // wenn der Name nicht gefunden wird
                                $keyName["KEY"]=$varName;
                                if ($debug) 
                                    {
                                    if (isset($keyName["Name"])) echo "        DeviceList für TYPECHAN => $typeChanKey gefunden : ".$keyName["Name"]."  ".$keyName["OID"]."  $channelTypes \n";                                
                                    else echo "        DeviceList für TYPECHAN => $typeChanKey gefunden : ".$keyName["OID"]."(".IPS_GetName($keyName["OID"]).")  $channelTypes \n";
                                    }
                                $keyName["Name"]=$instance["Name"];
                                $keyNames[]=$keyName;
                                }
                            }
                        }
                    //echo "       TYPECHAN: Eintrag $oid gefunden. ".IPS_GetName($oid)."\n";                                            
                    //print_r($Key["Channels"][$index]);
                    //if ($keyName["COID"]==false) echo "COID in $oid (".IPS_GetName($oid).") nicht gefunden, IPS_GetObjectIDByName($varName,$oid)\n";
                    //if ($debug) echo " getComponent: DeviceList für TYPECHAN => $typeChanKey und REGISTER => $typeRegKey gefunden : ".$keyName["Name"]."  ".$keyName["OID"]."  $channelTypes \n";
                    } 
                }                                
            }
        if (sizeof($keyNames)>1) 
            {
            if ($debug) echo "getComponent, workOnDeviceList, Info : mehrere Ergebnisse in einer Instanz gefunden: ";           // normale betriebsart, kein fehler, nur unterschiedliche Art Daten zurückzumelden
            foreach ($keyNames as $index => $keyName) 
                {
                if ($debug) echo $keyName["Name"]." ";
                if ( (isset($keyName["KEY"]) === false) || ($keyName["COID"] === false) ) $keyNames[$index]=array();              // ohne gesetztem Key oder nicht gefundenem COID auch nichts gefunden, nachtraeglich korrigieren
                }
            if ($debug) echo "\n";
            return $keyNames;       // mit einem Index zurückgeben 
            }
        if ( (isset($keyName["KEY"]) === false) || ($keyName["COID"] === false) ) $keyName=array();              // ohne gesetztem Key oder nicht gefundenem COID auch nichts gefunden, nachtraeglich korrigieren
        if ($debug)
            {
            if (isset($keyName["Name"])) 
                {
                //print_r($keyName);
                }
            else 
                {
                //echo "   workOnDeviceList, Eingabe auf $typeChanKey und $typeRegKey in ".sizeof($Key)." Channels nicht gefunden.\n";
                }
            }
        return $keyName;            // ohne Index zurückgeben
        }

    /* ComponentHandling::workOnHomematicList
     * Handle Keys and Keywords on homematicList 
     * von getComponent aufgerufen, zur Vereinfachung der Darstellung
     *
     */

    function workOnHomematicList($Key, $keywords, $debug=false)
        {
        if ($debug) echo "workOnHomematicList mit Keywords ".json_encode($keywords)." aufgerufen.\n";
        $keyName=array();       // wenn nix gefunden wurde istz das Array leer            
        $count=0; $countNo=0; $max=0; $maxNo=0; $found=false;             
        if ( is_array($keywords) == true )      // Übergabe Array mit Keywords für die Hardware Liste, kann auch NOT
            {
            foreach ($keywords as $entry)
                {
                /* solange das Keyword uebereinstimmt ist alles gut */
                if (strpos($entry,"!")===false)
                    {
                    $max++;
                    if (isset($Key["COID"][$entry])==true) $count++; 
                    //echo "    Ueberpruefe  ".$entry."    ".$count."/".$max."\n";
                    }
                elseif  (strpos($entry,"!")==0)
                    {
                    $maxNo++;
                    $entry1=substr($entry,1);
                    if (isset($Key["COID"][$entry1])==true) $countNo++;
                    //echo "    Ueberpruefe  NICHT ".$entry1."    ".$countNo."/".$maxNo." \n";
                    }
                }
            if ( ($max == $count) && ($countNo == 0) ) 
                { 
                $found=true; 
                //echo "**gefunden\n";
                }
            if (isset($keywords[0])==false) 
                {
                echo "workOnHomematicList, Error, Keywords for Key $key do not make sense to us:\n";
                print_R($keywords);
                }
            else $keyword=$keywords[0];	
            }	
        else                                    // Übergabe Keyword
            {
            if (isset($Key["COID"][$keywords])==true) 
                { 
                $found=true;  
                }
            $keyword=$keywords; 
            }	
        
        $typeKeyword=$keyword;
        if ( (isset($Key["Device"])==true) && ($found==false) )
            {
            /* Vielleicht ist ein Device Type als Keyword angegeben worden.\n" */
            if ($Key["Device"] == $typeKeyword)
                {
                //echo "      Ein Gerät mit der Device Bezeichnung $keyword gefunden.\n";
                $found=true; 
                switch ($keyword)
                    {
                    case "TYPE_ACTUATOR":
                        if (isset($Key["COID"]["LEVEL"]["OID"]) == true) $keyword="LEVEL";
                        elseif (isset($Key["COID"]["VALVE_STATE"]["OID"]) == true) $keyword="VALVE_STATE";
                        $detectmovement="HeatControl";
                        break;
                    case "TYPE_THERMOSTAT":
                        if (isset($Key["COID"]["SET_TEMPERATURE"]["OID"]) == true) $keyword="SET_TEMPERATURE";
                        if (isset($Key["COID"]["SET_POINT_TEMPERATURE"]["OID"]) == true) $keyword="SET_POINT_TEMPERATURE";
                        if (isset($Key["COID"]["TargetTempVar"]["OID"]) == true) $keyword="TargetTempVar";
                        break;
                    case "TYPE_CONTACT":
                        if ( (isset($Key["COID"]["STATE"])==true) and (isset($Key["COID"]["ERROR"])==true) ) { $keyword="CONTACT"; $registerName="STATE"; }        // nicht STATE verwenden, später umdrehen
                        //if ( (isset($Key["COID"]["STATE"])==true) and (isset($Key["COID"]["ERROR"])==true) ) $keyword="STATE";
                        if ($debug) echo "            TYPE_CONTACT gefunden. Keyword ist jetzt $keyword.\n";
                        $detectmovement="Contact";
                        break;							
                    default:	
                        echo "FEHLER: unknown keyword.\n";
                    }
                }
            }
        if ($found)
            {
            if ( ($typeKeyword!=$keyword) && ($typeKeyword=="TYPE_CONTACT") && ($keyword=="CONTACT") ) 
                {
                // Sonderbehandlung weil keyName["KEY"]=CONTACT sein muss, aber das Register anders heisst 
                $keyName["COID"]=(integer)$Key["COID"][$registerName]["OID"];
                }
            else $keyName["COID"]=(integer)$Key["COID"][$keyword]["OID"];
            
            $keyName["Name"]=$Key["Name"];
            $keyName["KEY"]=$keyword;
            $keyName["OID"]=(integer)$Key["OID"];                                                     
            }            
        return $keyName;
        }

    /* ComponentHandling::addOnKeyName
     * Zuweisung von Orientierungshilfen für das Anlegen der Variablen. 
     * wird von folgenden Routinen aufgerufen:   getComponent
     *
     *  Index           DetectMovement
     *  HeatSet 
     *  Temperatur      Temperatur
     *  Humidity        Feuchtigkeit
     *  HeatControl     HeatControl
     *  Schalter
     *  Bewegung        Motion
     *  Helligkeit      Helligkeit
     *  Bewegung        Contact
     *  Klima
     *
     * Index wird für die Struktur der RemoteServer Speicherung verwendet.
     * DetectMovement für die lokale Speicherung
     * 
     * ["COID"]=(integer)$oid;               das Register
     * ["OID"]=(integer)$Key["OID"];         die Instanz
     * ["KEY"]=$keyword;
     * ["TYP"]=$variabletyp;
     * ["INDEX"]=$index;
     * ["PROFILE"]=$profile;					 
     * ["DETECTMOVEMENT"]=$detectmovement;
     * ["INDEXNAMEEXT"]=$indexNameExt;
     *
     *
     * RPC_CreateVariableByName($rpc, (integer)$Server["Bewegung"], $Key["Name"], 0);
     * index="Bewegung"
     *
     * Anhand keyname["KEY"] wird entschieden wie es weitergeht:
     *
     *
     */

    function addOnKeyName(&$keyName,$debug=false)
        {
        //echo "addOnKeyName  based on ".$keyName["KEY"]."  \n";
	    $detectmovement=false; 
        $profile=""; 
        $index="";
        $indexNameExt="";
        $update="OnChange";
        
        switch (strtoupper($keyName["KEY"]))
            {
            case "TARGETTEMPVAR":			/* Thermostat Temperatur Setzen */
            case "SET_POINT_TEMPERATURE":
            case "SET_TEMPERATURE":
                $variabletyp=2; 		/* Float */
                $index="HeatSet";
                $detectmovement="HeatSet";
                //$profile="TemperaturSet";		/* Umstellung auf vorgefertigte Profile, da besser in der Darstellung */
                $profile="~Temperature";
                break;	
            case "CONTROL_MODE":                // Thermostat Homematic und HomematicIP
            case "SET_POINT_MODE":
            case "TARGETMODEVAR":				// Thermostat FHT
                $variabletyp=1; 		/* Integer */
                $index="HeatSet";
                $indexNameExt="_Mode";								/* gemeinsam mit den Soll Temperaturwerten abspeichern */
                $profile="mode.HM";             // privates Profil für Formattierung RemoteAccess Variable verwenden, da nicht sichergestellt ist das das jeweilige Format der Harwdare auf der Zielmaschine installliert ist
                break;                    			
            case "TEMERATUREVAR";			/* Temperatur auslesen */
            case "TEMPERATURE":             // auch von devicelist normaler Temperatursensor
            case "SUMTEMPERATURE":
            case "ACTUAL_TEMPERATURE":
                $detectmovement="Temperatur";				
                $variabletyp=2; 		/* Float */
                $index="Temperatur";
                //$profile="Temperatur";		/* Umstellung auf vorgefertigte Profile, da besser in der Darstellung */
                $profile="~Temperature";
                break;
            case "HUMIDITY":
            case "ACTUAL_HUMIDITY":
                $detectmovement="Feuchtigkeit";
                $variabletyp=2; 		/* Float */							
                //$index="Humidity";
                $index="Feuchtigkeit";
                $indexNameExt="_Humi";								/* gemeinsam mit den CO2 Werten abspeichern */                
                $profile="Humidity";
                break;
            case "POSITIONVAR":
            case "VALVE_STATE": 
                $detectmovement="HeatControl";
                $variabletyp=2; 		/* Float */
                $index="HeatControl";
                $profile="~Valve.F";
                break;					
            case "LEVEL":
                $detectmovement="HeatControl";
                $variabletyp=1; 		/* Integer */	
                $index="HeatControl";
                $profile="~Intensity.100";
                break;
            case "STATE":
            case "1_SWITCH_MEASURING_CHANNEL_ON":        
            case "STATUSVARIABLE":
            case "STATUS": 
            case "STATUS 1":                                     // von Shelly, mehrfachswitch, Steckdosenleiste
            case "STATUS 2":                                     // von Shelly
            case "STATUS 3":                                     // von Shelly
                $variabletyp=0; 		/* Boolean */	
                $index="Schalter";
                $profile="Switch";
                break;
            case "TYPE_THERMOSTAT":		/* known keywords, do nothing, all has been done above */	
            case "TYPE_ACTUATOR":
                break;
            case "MOTION":
            case "SUMMOTION":
                $detectmovement="Motion";
                $variabletyp=0; 		/* Boolean */					
                $index="Bewegung";
                $profile="Motion";
                break;	
            case "DIRECTION":                   // Durchgangssensor, testweise gleich wie ein Bewegungserkenner machen
                $detectmovement="Motion";
                $variabletyp=0; 		/* Boolean */					
                $index="Bewegung";
                $profile="Motion";
                $update="OnUpdate";                
                break;	
            case "BRIGHTNESS":                              // selber Component wie Motion
                $detectmovement="Helligkeit";
                $variabletyp=1; 		/* Integer */					
                $index="Helligkeit";
                $profile="Helligkeit";                  // Variablen Profil
                break;
            // Gesamtenergie
            case "ENERGY":                                              // Homematic
            case "1_SWITCH_MEASURING_CHANNEL_ENERGYCOUNTER":
            case "SUMENERGY":                                           // Register
            case "GESAMTVERBRAUCH":                                     // Shelly                              kWh
            case "GESAMTVERBRAUCH 1":                                     // Shelly                              kWh
            case "GESAMTVERBRAUCH 2":                                     // Shelly                              kWh
            case "GESAMTVERBRAUCH 3":                                     // Shelly                              kWh
            case "GESAMTWIRKENERGIE":
            case "ENERGY_COUNTER":                                      // Homematic                            Wh
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Electricity";                  // Variablen Profil
                $keyName["REGISTER"]="ENERGY";
                break;
            // Phasenenergie L1
            case "PHASE A GESAMTWIRKENERGIE":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Electricity";                  // Variablen Profil
                $keyName["REGISTER"]="ENERGY_L1";
                break;
            // Phasenenergie L2
            case "PHASE B GESAMTWIRKENERGIE":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Electricity";                  // Variablen Profil
                $keyName["REGISTER"]="ENERGY_L2";
                break;
            // Phasenenergie L3
            case "PHASE C GESAMTWIRKENERGIE":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Electricity";                  // Variablen Profil
                $keyName["REGISTER"]="ENERGY_L3";
                break;
            // Gesamtleistung
            case "POWER":
            case "1_SWITCH_MEASURING_CHANNEL_CURRENTPOWERCONSUMPTION":  
            case "SUMPOWER":
            case "WIRKLEISTUNG":
            case "WIRKLEISTUNG 1":
            case "WIRKLEISTUNG 2":            
            case "WIRKLEISTUNG 3": 
            case "WIRKLEISTUNG AUF ALLEN PHASEN":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Power";                  // Variablen Profil ist kW, irgendwo muss umgerechnet werden
                $keyName["REGISTER"]="POWER";
                break;
            // Phasenleistung L1
            case "PHASE A WIRKLEISTUNG":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Power";                  // Variablen Profil ist kW, irgendwo muss umgerechnet werden
                $keyName["REGISTER"]="POWER_L1";
                break;
            // Phasenleistung L2                
            case "PHASE B WIRKLEISTUNG":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Power";                  // Variablen Profil ist kW, irgendwo muss umgerechnet werden
                $keyName["REGISTER"]="POWER_L2";
                break;
            // Phasenleistung L3
            case "PHASE C WIRKLEISTUNG":
                $variabletyp=2; 		            // Float 
                $index="Stromverbrauch";
                $profile="~Power";                  // Variablen Profil ist kW, irgendwo muss umgerechnet werden
                $keyName["REGISTER"]="POWER_L3";
                break;
            // Volumen, Wasser
            case "VOLUME":
                $variabletyp=2; 		            // Float 
                //$index="Stromverbrauch";
                //$profile="~Electricity";                  // Variablen Profil
                $keyName["REGISTER"]="VOLUME";
                break;                
            case "CONTACT":
                $detectmovement="Contact";
                $keyName["Key"]="STATE";                        // Eigenen Index Key definieren
                $variabletyp=1; 		                        // Integer, Kontakte können mehrer Zustände haben , gibt manchmal auch gekippt , war früher Boolean 					
                //$index="Bewegung";
                $index="Kontakte";                              // Kategorie in Webfront/Administrator/RemoteAccess
                $profile="Window";                             // abgeleitet von Window.HM, ist ein Integer Profil oder Boolean Contact
                break;
            case "CO2":
                $detectmovement="Climate";
                $variabletyp=1; 		/* Integer */	
                $index="Klima";
                $indexNameExt="_CO2";								/* gemeinsam mit den Baro Werten auf den remote Servern abspeichern */                
                $profile="CO2";
                break;
            case "BAROPRESSURE":
                $detectmovement="Climate";
                $variabletyp=2; 		/* Float */	
                $index="Klima";
                $indexNameExt="_Baro";								/* gemeinsam mit den CO2 Werten abspeichern */                
                $profile="Pressure";
                break;   
            case "RAIN_COUNTER":
                $detectmovement="Weather";              // vorerst gemeinsam mit Climate bearbeiten, aber eigene Erkennung
                $variabletyp=2; 		/* Float, Typ Variable am remote Server */	
                $index="Klima";         /* Struktur am Remote Server, muss schon vorher angelegt sein */
                $indexNameExt="_Rain";								/* gemeinsam mit den CO2 Werten abspeichern */                
                $profile="Rainfall";        /* profile am Remote Server, ähnlich wie für Mirror Register, umgestellt auf gemeinsames Custom Profile */
                $update="OnUpdate";
                break;           
            case "RAINING":
                $detectmovement="Weather";          // macht nur true wenn es zu regnen anfangt und false wenn es aufhört
                $variabletyp=0; 		            // Boolean, Typ Variable am remote Server 	
                $index="Klima";                     // Struktur am Remote Server, muss schon vorher angelegt sein
                $indexNameExt="_Raining";			// gemeinsam mit den CO2 Werten abspeichern                 
                $profile="Raining";                 // profile am Remote Server, ähnlich wie für Mirror Register, umgestellt auf gemeinsames Custom Profile abgeleitet von ~Raining
                $update="OnUpdate";
                break;           
            case "KEYSTATE":
                // kein detectmovement, false ist default
                $variabletyp=1; 		/* Integer */	
                $index="PowerLock";
                $profile="PowerlockBefehl";            
                break;                   
            case "LOCKSTATE":
                // kein detectmovement, false ist default
                $variabletyp=1; 		/* Integer */	
                $index="PowerLock";
                $profile="PowerlockStatus";            
                break;          
            case "DUTY_CYCLE_LEVEL":
                // kein detectmovement, false ist default
                $variabletyp=1; 		/* Integer */	
                $index="System";
                $profile="";                    // kein Profil
                break;
            case "1_DEVICE_EVENT_BUTTON":
            case "2_DEVICE_EVENT_BUTTON":
            case "3_DEVICE_EVENT_BUTTON":
            case "4_DEVICE_EVENT_BUTTON":
            case "5_DEVICE_EVENT_BUTTON":
            case "6_DEVICE_EVENT_BUTTON":
            case "BUTTON":  
            case "PRESS_SHORT":
            case "PRESS_LONG":
            case "LETZTES EREIGNIS":
                // kein detectmovement, false ist default
                $keyName["KEY"]="BUTTON";                        // Eigenen Index Key definieren
                $variabletyp=3; 		                        // Button umrechnen Short, Long etc. 	eigentlich eine Variable mit allen Arten des Drückens				
                //$index="Bewegung";
                $index="Taster";                              // Kategorie in Webfront/Administrator/RemoteAccess
                $profile="";                             // abgeleitet von Window.HM, ist ein Integer Profil oder Boolean Contact
                break;  
            default:	
                $variabletyp=0; 		/* Boolean */	
                echo "************AllgemeineDefinitionen::addOnKeyName, kenne ".strtoupper($keyName["KEY"])." nicht.\n";
                echo "          ".json_encode($keyName)."\n"; 
                return (false);                 // testweise probieren, Fehler muss abgefangen werden
                break;
            }

        if (isset($this->installedModules["DetectMovement"])===false) $detectmovement = false;    // wenn Modul nicht installiert auch nicht bearbeiten		
        //echo "********** ".$Key["Name"]."\n"; print_r($Key);
        //$keyName["COID"]=(integer)$coid;
        //$keyName["OID"]=$oid;
        //$keyName["KEY"]=$keyword;
        $keyName["TYP"]=$variabletyp;
        $keyName["INDEX"]=$index;
        $keyName["PROFILE"]=$profile;					 
        $keyName["DETECTMOVEMENT"]=$detectmovement;
        $keyName["INDEXNAMEEXT"]=$indexNameExt;	
        $keyName["UPDATE"]=$update; 
        if (isset($keyName["COID"])) 
            {
            if ($debug) 
                {
                echo "addonkeyname based on ".(strtoupper($keyName["KEY"])).", wichtig für ".$keyName["Name"]." ist COID: ".$keyName["COID"]." \n";
                print_R($keyName);
                }
            $variableType=IPS_GetVariable($keyName["COID"]);
            if (isset($variableType["VariableProfile"])) $keyName["VarProfile"]=$variableType["VariableProfile"];
            elseif (isset($variableType["VariableCustomProfile"])) $keyName["CustProfile"]=$variableType["VariableCustomProfile"];
            if (isset($variableType["VariableType"])) $keyName["VarType"]=$variableType["VariableType"];
            //print_r($variableType);
            //print_R($keyName);   
            }
        return (true);
        }

    /***********************************************************************************
    *
    * getKeyword
    *
    * aus dem Ergebnis von getComponent nur den Index herausholen, soll für alle Eintraege gleich sein 
    *
    ****************************************************************************************/    

	function getKeyword($result)
		{
		$keyword="";
		//print_r($result);	
		foreach ($result as $entry)
			{
			if ($keyword=="") $keyword = $entry["INDEX"];
			else
				{
				if ($keyword!=$entry["INDEX"]) echo "Fehler, unterschiedliche index erkannt, nicht eindeutig für ".json_encode($entry).": \"$keyword\" vs \"".$entry["INDEX"]."\"\n";
				}
			}
		return ($keyword);
		}

    /***********************************************************************************
    *
    * DEPRECIATED
    *
    * verwendet von CustomComponents, RemoteAccess und EvaluateHeatControl zum schnellen Anlegen der Variablen
    * ist auch in der Remote Access Class angelegt und kann direkt aus der Klasse aufgerufen werden.
    *
    * Elements		Objekte aus EvaluateHardware, alle Homematic, alle FS20 etc.
    * keyword		Name des Children Objektes das enthalten sein muss, wenn array auch mehrer Keywords, erstes Keyword ist das indexierte
    * InitComponent	erster Parameter bei der Registrierung
    * InitModule		zweiter Parameter bei der Registrierung
    * parameter	wenn array parameter[oid] gesetzt ist, ist RemoteAccess vorhanden und aufgesetzt
    *
    * Ergebnis: ein zusaetzliches Event wurde beim Messagehandler registriert
    *
    ****************************************************************************************/
	
	function installComponent($Elements,$keywords,$InitComponent, $InitModule, $parameter=array())
		{
		//echo "InstallComponent aufgerufen.\n";
		foreach ($Elements as $Key)
			{
			//echo "  Evaluiere ".$Key["Name"]."\n";			
			/* alle Stellmotoren ausgeben */
			$count=0; $found=false;
			if ( is_array($keywords) == true )
				{
				foreach ($keywords as $entry)
					{
					/* solange das Keyword uebereinstimmt ist alles gut */
					if (isset($Key["COID"][$entry])==true) $count++; 
					//echo "    Ueberpruefe  ".$entry."    ".$count."/".sizeof($keywords)."\n";
					}
				if ( sizeof($keywords) == $count ) $found=true;
				$keyword=$keywords[0];	
				}	
			elseif (isset($Key["COID"][$keywords])==true) { $found=true; $keyword=$keywords; }	
			if ($found)
				{		
				//echo "********** ".$Key["Name"]."\n";
				//print_r($Key);
				$oid=(integer)$Key["COID"][$keyword]["OID"];
				$variabletyp=IPS_GetVariable($oid);
                if ($this->debug)
                    {
                    echo str_pad($Key["Name"],30)." = ".GetValueIfFormatted($oid)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")       \n";
                    }    
				if ( isset ($parameter[$oid]) )
					{
					echo "  Remote Access installiert, Gruppen Variablen auch am VIS Server aufmachen.\n";
					$messageHandler = new IPSMessageHandler();
					$messageHandler->CreateEvents(); /* * Erzeugt anhand der Konfiguration alle Events */
					$messageHandler->CreateEvent($oid,"OnChange");  /* reicht nicht aus, wird für HandleEvent nicht angelegt */

					/* wenn keine Parameter nach IPSComponentSensor_Temperatur angegeben werden entfällt das Remote Logging. Andernfalls brauchen wir oben auskommentierte Routine */
					$messageHandler->RegisterEvent($oid,"OnChange",$InitComponent.','.$parameter[$oid],$InitModule);
					}
				else
					{
					/* Nachdem keine Remote Access Variablen geschrieben werden müssen die Eventhandler selbst aufgesetzt werden */
					echo "Remote Access nicht installiert, Variablen selbst registrieren.\n";
					$messageHandler = new IPSMessageHandler();
					$messageHandler->CreateEvents(); /* * Erzeugt anhand der Konfiguration alle Events */
					$messageHandler->CreateEvent($oid,"OnChange");  /* reicht nicht aus, wird für HandleEvent nicht angelegt */

					/* wenn keine Parameter nach IPSComponentSensor_Temperatur angegeben werden entfällt das Remote Logging. Andernfalls brauchen wir oben auskommentierte Routine */
					$messageHandler->RegisterEvent($oid,"OnChange",$InitComponent.',',$InitModule);
					}			
				}
			} /* Ende foreach */		
		}	

    /***********************************************************************************
    *
    * ComponentHandling::installComponentFull, anlegen von CustomComponents Events
    *
    * verwendet zum schnellen und einheitlichen Anlegen der Variablen und Events für CustomComponents, RemoteAccess und EvaluateHeatControl 
    * ist auch in der Remote Access Class angelegt und kann direkt aus der Klasse aufgerufen werden.
    *
    * kann insgesamt drei Eingabemöglichkeiten
    *     - Hardwareliste, Format Homematic etc.
    *     - Geräteliste, Format deviceList
    *     - Datenbank, Eingabewerte werden direkt aus der MariaDB übernommen  
    *
    * Elements		Objekte aus EvaluateHardware, alle Homematic, alle FS20 etc.
    * keyword		Name des Children Objektes das enthalten sein muss, wenn array auch mehrer Keywords, erstes Keyword ist das indexierte
    * InitComponent	erster Parameter bei der Registrierung
    * InitModule		zweiter Parameter bei der Registrierung
    * 
    * Ergebnis: ein zusaetzliches Event wurde beim Messagehandler registriert
    *
    * funktioniert für Humidity, Temperature, Heat Control Actuator und Heat Control Set
    * wenn RemoteAccess Modul installiert ist werden die Variablen auch auf den Remote Vis Servern angelegt
    * die Erkennung ob es sich um das richtige Gerät handelt erfolgt über Keywords, die auch ein Array sein können:
    * 		Die Untervariablen(Children/COID einer Instanz werden verglichen ob einer der Variablen wie das keyword heisst
    * 		bei einem Array gilt die Und Verknüpfung - also Variablen für alle Keywords muessen vorhanden sein.
    * 		das Keyword kann auch ein Device Type sein, Evaluate Hardware speichert unter Device einen Device TYP ab
    *			TYPE_BUTTON, TYPE_CONTACT, TYPE_METER_POWER, TYPE_METER_TEMPERATURE, TYPE_MOTION
    *			TYPE_SWITCH, TYPE_DIMMER, 
    *			TYPE_ACTUATOR	setzt $keyword auf VALVE_STATE 
    *			TYPE_THERMOSTAT	setzt $keyword auf SET_TEMPERATURE, SET_POINT_TEMPERATURE, TargetTempVar wenn die COID Objekte auch vorhanden sind.
    *
    * Beispielsweise Aufruf von remoteAccess::EvaluateHomematic, keywords
    *           ["TYPECHAN" => "TYPE_METER_TEMPERATURE","REGISTER" => "TEMPERATURE"]
    *           ["TYPECHAN" => "TYPE_METER_TEMPERATURE","REGISTER" => "HUMIDITY"]
    *           ["TYPECHAN" => "TYPE_METER_HUMIDITY","REGISTER" => "HUMIDITY"]
    * EvaluateAndere
    *           ["TYPECHAN" => "TYPE_METER_CLIMATE","REGISTER" => "CO2"]
    * etc.
    * mit dem Filter alle passenden Elemente suchen
    *
    ****************************************************************************************/
		
	function installComponentFull($Elements,$keywords,$InitComponent="", $InitModule="", $commentField="",$debug=false)
		{
        if ($debug) echo "installComponentfull mit Keywords ".json_encode($keywords)." aufgerufen:\n";
		$donotregister=false; $i=0; $maxi=600;		// Notbremse
        $struktur=array();          // Ergbenis, behandelte Objekte

		/* einheitliche Routine verwenden, Formatierung Ergebnis für Install 
         *      [COID] => 13434
         *      [OID] => 55104
         *      [KEY] => HUMIDITY
         *      [TYP] => 1
         *      [INDEX] => Humidity
         *      [PROFILE] => Humidity
         *      [DETECTMOVEMENT] => Feuchtigkeit
         *      [INDEXNAMEEXT] => 
         */   
		//echo "Passende Geraeteregister suchen:\n"; 
		$result=$this->getComponent($Elements,$keywords,"Install",$debug);        /* passende Geräte aus Elements anhand keywords suchen*/
        //print_R($result);
        $count=(sizeof($result));				
        if ($debug) echo "installComponentfull , insgesamt $count Register für die Component Installation gefunden.\n";
		if  ($count>0) 											/* gibts ueberhaupt etwas zu tun */
			{		
			$keyword=$this->getKeyword($result);            // holt sich den ersten Wert von ["Index"] und kontrolliert die anderen
			/* Erreichbarkeit Remote Server nur einmal pro Aufruf ermitteln */
			$remServer=$this->listOfRemoteServer();
            echo "getStructureofROID($keyword \n";
            $struktur=$this->getStructureofROID($keyword,$debug);
            echo "-------------\n";
            if ($debug)
                {
                echo "Keyword für Component wird aus dem Resultat ermittelt : $keyword\n";
                //print_r($result);         // Ausgabe von getComponent 
                echo "Remote Server herausfinden und Struktur auslesen:\n";
                print_r($remServer); print_r($struktur);
      			echo "installComponentFull: Resultat für gefundene Geraeteregister verarbeiten:\n";
        		$archiveID=$this->getArchiveSDQL_HandlerID();       // nicht mehr benötigt, eigene function
                if ($archiveID) echo "MySQL Archiver installed and available. Archive Variables there as well:\n";
                }
        	foreach ($result as $IndexName => $entry)       // nur die passenden Geraete durchgehen, Steuergroessen alle in getComponent
      	    	{
                if (is_numeric($IndexName)) $IndexName=$entry["Name"];
	            if ($debug) 
                    { 
                    echo "----> $IndexName:\n"; print_r($entry); 
                    echo "DetectMovement Type (HeatControl,Feuchtigkeit,Temperatur,Movement,Contact):".$entry["DETECTMOVEMENT"].".\n";
                    echo "Component Typ in der Konfiguration :".$entry["KEY"]."\n";
                    }
				$oid=$entry["COID"];
                if ( ($this->debug) || ($debug) ) echo "  ".str_pad($IndexName."/".$entry["KEY"],50)." = ".GetValueIfFormatted($oid)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")       \n";
                $this->setLogging($oid);            // Archivieren für diese Variable aktivieren  
				if ($donotregister==false)      /* Notbremse, oder generell deaktivierbares registrieren */
					{                    
	   		        $detectmovement=$entry["DETECTMOVEMENT"];
    				if ($detectmovement !== false)          // Nachbearbeitung für HeatControl, Feuchtigkeit, Temperatur, Motion, Contact 
	    				{
		    			IPSUtils_Include ('DetectMovementLib.class.php', 'IPSLibrary::app::modules::DetectMovement');
			    		IPSUtils_Include ('DetectMovement_Configuration.inc.php', 'IPSLibrary::config::modules::DetectMovement');
                        /*  unterstützt werden aktuell DetectSensorHandler, DetectClimateHandler, DetectHumidityHandler, DetectMovementHandler
                         *                        DetectContactHandler, DetectBrightnessHandler, DetectTemperatureHandler, DetectHeatControlHandler 
                         */
				    	switch ($detectmovement)
					    	{
						    case "Sensor":      //neu
							    $DetectSensorHandler = new DetectSensorHandler();						
    							$DetectSensorHandler->RegisterEvent($oid,"Sensor",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
	    						break;
                            case "Weather":     // nicht nur für Baro und Co2, auch für RegenCounter 
						    case "Climate":      //neu
							    $DetectClimateHandler = new DetectClimateHandler();						
    							$DetectClimateHandler->RegisterEvent($oid,"Climate",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
	    						break;
						    case "Brightness":
                            case "Helligkeit":
    							$DetectBrightnessHandler = new DetectBrightnessHandler();						
	    						$DetectBrightnessHandler->RegisterEvent($oid,"Brightness",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
		    					break;															
						    case "HeatControl":					
							    $DetectHeatControlHandler = new DetectHeatControlHandler();						
    							$DetectHeatControlHandler->RegisterEvent($oid,"HeatControl",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
	    						break;
						    case "HeatSet":					
							    $DetectHeatSetHandler = new DetectHeatSetHandler();						
    							$DetectHeatSetHandler->RegisterEvent($oid,"HeatSet",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
	    						break;
		    				case "Feuchtigkeit":
			    				$DetectHumidityHandler = new DetectHumidityHandler();		
				    			$DetectHumidityHandler->RegisterEvent($oid,"Feuchtigkeit",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
					    		break;
						    case "Temperatur":
    							$DetectTemperatureHandler = new DetectTemperatureHandler();						
	    						$DetectTemperatureHandler->RegisterEvent($oid,"Temperatur",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
		    					break;
						    case "Motion":
    							$DetectMovementHandler = new DetectMovementHandler();						
	    						$DetectMovementHandler->RegisterEvent($oid,"Motion",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
		    					break;		
						    case "Contact":
    							$DetectContactHandler = new DetectContactHandler();						
	    						$DetectContactHandler->RegisterEvent($oid,"Contact",'','');     /* par2, par3 Parameter frei lassen, dann wird ein bestehender Wert nicht überschreiben */
		    					break;															
			    			default:
                                echo "Fehler, kenne detectmovement $detectmovement nicht.\n";
				    			break;
					    	}		
					    }
    				$variabletyp=$entry["TYP"];         // für RPC calls um Variable am remote Server in einer vernünftigen Struktur zu speichern
	    			$index= $entry["INDEX"];            // vorgegebene Struktur die einmal angelegt wird
		    		$profile=$entry["PROFILE"];         // Profil dafür
                    $IndexNameExt=$entry["INDEXNAMEEXT"];

                    /* beim registrieren als Event den richtigen Componen/Module Name dazugeben, MySQL kennt das */
                    if ( (isset($entry["COMPONENT"])) && ($InitComponent == "") ) $InitComponent=$entry["COMPONENT"];
                    if ( (isset($entry["MODULE"])) && ($InitModule == "") ) $InitModule=$entry["MODULE"];
                    if (isset($entry["UPDATE"])) $update=$entry["UPDATE"]; else $update="OnChange";

			    	if (isset ($this->installedModules["RemoteAccess"]))
				    	{
						$i++; if ($i>$maxi) { $donotregister=true; }	        /* Notbremse */										
						$parameter="";
						foreach ($remServer as $Name => $Server)        /* es werden nur erreichbare Server behandelt */
							{
							$rpc = new JSONRPC($Server["Adresse"]);
							/* variabletyp steht für 0 Boolean 1 Integer 2 Float 3 String */
                            if (isset($Server[$index])===false)             // Workaround for wrong naming of Kategories in Remote Server 
                                {
                                echo "      Warning, unknown $index in ".json_encode($Server)."\n"; 
                                switch ($index)
                                    {
                                    case "Schalter":
                                        $index="Switch";
                                        echo "      Renamed Index from Schalter to Switch, continue\n";
                                        break;
                                    default: 
                                        echo "      Error, no, solution found, unknown index.\n";
                                        return(false);
                                    }
                                }                            
                            if ($debug) 
                                {
                                echo "     Erzeuge Variable in ".$Server[$index]." mit $IndexName$IndexNameExt und Variabletyp $variabletyp "; 
                                echo "und ".json_encode($struktur[$Name]);
                                echo ".\n";	
                                }
							$result=$this->remote->RPC_CreateVariableByName($rpc, (integer)$Server[$index], $IndexName.$IndexNameExt, $variabletyp,$struktur[$Name]);
							if ($debug) echo "     Setze Profil für $IndexName$IndexNameExt auf ".$Server["Adresse"]." direkt noch einmal auf \"$profile\" da es hier immer Probleme gibt ...\n";							
							$rpc->IPS_SetVariableCustomProfile($result,$profile);
							$rpc->AC_SetLoggingStatus((integer)$Server["ArchiveHandler"],$result,true);
							$rpc->AC_SetAggregationType((integer)$Server["ArchiveHandler"],$result,0);
							$rpc->IPS_ApplyChanges((integer)$Server["ArchiveHandler"]);				//print_r($result);
							$parameter.=$Name.":".$result.";";
							$struktur[$Name][$result]["Status"]=true;
							$struktur[$Name][$result]["Hide"]=false;
							//$struktur[$Name][$result]["newName"]=$Key["Name"];	// könnte nun der IndexName sein, wenn weiterhin benötigt						
							}	
						/* wenn keine Parameter nach IPSComponentSensor_Temperatur angegeben werden entfällt das Remote Logging. Andernfalls brauchen wir oben auskommentierte Routine */
                        if ($InitComponent=="") echo "  >>>>Error, Component Missing in RegisterEvent($oid,\"OnChange\",$InitComponent,".$entry["OID"].",$parameter,".$entry["KEY"].",$InitModule,$commentField)   -> ".json_encode($entry)."\n";
    		            $this->RegisterEvent($oid,$update,$InitComponent.','.$entry["OID"].','.$parameter.','.$entry["KEY"],$InitModule,$commentField);
						}
					else
						{
						/* Nachdem keine Remote Access Variablen geschrieben werden müssen die Eventhandler selbst aufgesetzt werden */
						echo "Remote Access nicht installiert, Variablen selbst registrieren.\n";
						$this->RegisterEvent($oid,$update,$InitComponent.",".$entry["OID"].",".$entry["KEY"],$InitModule,$commentField);
						}			
					}           /* ende donotregister */
				} /* Ende foreach */
			}
		else 
			{
			echo "    Für Keyword ".json_encode($keywords)."  -> keine gefunden.\n";
			}				
        return ($struktur);
		}	

    /* ComponentHandling::setLogging
     */
    function setLogging($oid, $debug=false)
        {
        $archiveID = $this->getArchiveSDQL_HandlerID();
        if ( $archiveID && (ACmySQL_GetLoggingStatus($archiveID,$oid)==false) )
            {
            ACmySQL_SetLoggingStatus($archiveID,$oid,true);
            //ACmySQL_SetAggregationType($archiveID,$oid,0);            // es gibt nur einen Aggregation Type 0
            IPS_ApplyChanges($archiveID);
            echo "       Variable ".$oid." (".IPS_GetName($oid)."), mySQL Archiv logging für dieses Geraeteregister wurde aktiviert.\n";
            }
        /* check, es sollten auch alle Quellvariablen gelogged werden */
        if (AC_GetLoggingStatus($this->archiveHandlerID,$oid)==false)
            {
            /* Wenn variable noch nicht gelogged automatisch logging einschalten */
            AC_SetLoggingStatus($this->archiveHandlerID,$oid,true);
            AC_SetAggregationType($this->archiveHandlerID,$oid,0);
            IPS_ApplyChanges($this->archiveHandlerID);
            echo "       Variable ".$oid." (".IPS_GetName($oid)."), Archiv logging für dieses Geraeteregister wurde aktiviert.\n";
            }        
        }

    /* ComponentHandling::getLoggingStatus
     */

    function getLoggingStatus($oid, $debug=false)
        {
        $logStatus=false;
        if (AC_GetLoggingStatus($this->archiveHandlerID,$oid)==true) $logStatus=true;
        return($logStatus);
        }
        
    } // endof class ComponentHandling

    /***********************************************************************************
    *
    *  quick server ping to reduce error messages in log
    *
    **************************************************************************************/

    function quickServerPing($UrlAddress)
        {    		
        $method="IPS_GetName"; $params=array();
        $rpc = new JSONRPC($UrlAddress);
        //echo "Server : ".$UrlAddress." hat Uptime: ".$rpc->IPS_GetUptime()."\n";
        $data = @parse_url($UrlAddress);
        if(($data === false) || !isset($data['scheme']) || !isset($data['host']))
            throw new Exception("Invalid URL");
        $url = $data['scheme']."://".$data['host'];
        if(isset($data['port'])) $url .= ":".$data['port'];
        if(isset($data['path'])) $url .= $data['path'];
        if(isset($data['user']))
            {
            $username = $data['user'];
            }
        else
            {
            $username = "";
            }
        if(isset($data['pass']))
            {
            $password = $data['pass'];
            }
        else
            {
            $password = "";
            }
        if (!is_scalar($method)) {
                throw new Exception('Method name has no scalar value');
            }
        if (!is_array($params)) {
                throw new Exception('Params must be given as array');
            }
        $id = round(fmod(microtime(true)*1000, 10000));
        $params = array_values($params);
        $strencode = function(&$item, $key) {
            if ( is_string($item) ) $item = utf8_encode($item);
            else if ( is_array($item) ) array_walk_recursive($item, $strencode);
            };
        array_walk_recursive($params, $strencode);
        $request = Array(
                            "jsonrpc" => "2.0",
                            "method" => $method,
                            "params" => $params,
                            "id" => $id
                        );
        $request = json_encode($request);
        $header = "Content-type: application/json"."\r\n";
        if(($username != "") || ($password != "")) {
            $header .= "Authorization: Basic ".base64_encode($username.":".$password)."\r\n";
            }
        $options = Array(
                "http" => array (
                "method"  => 'POST',
                "header"  => $header,
                "content" => $request
                                )
                    );
        $context  = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);
        echo $UrlAddress."   ".($response?"Ja":"Nein")."\n";
        if ($response === false) return ($response);
        else return ($rpc);
        }

    /***********************************************************************************
    *
    *  selectProtocol, selectProtocolDevice
    *
    * Beide Routinen gehen die HomematicList durch
    * typischer Befehl: foreach ( (selectProtocolDevice("","TYPE_THERMOSTAT",HomematicList())) as $entry) echo "   ".$entry["Name"]."\n";
    *
    *
    **************************************************************************************/

		function selectProtocol($protocol,$devicelist)
			{
			$result=array();
			foreach ($devicelist as $index => $device)
				{
				if ($device["Protocol"]==$protocol) $result[$index]=$device;
				}
			return ($result);
			}	
		
        function selectProtocolDevice($protocol,$type,$devicelist)
			{
			$result=array();
			foreach ($devicelist as $index => $device)
				{
                if ( isset($device["Device"]) === false ) 
                    {
                    echo "FEHLER, Array Identifier Device nicht festgelegt.\n";
                    print_r($device);
                    }
                elseif ( ($device["Protocol"]==$protocol) && ($device["Device"]==$type) ) $result[$index]=$device;
                elseif ( ($protocol=="") && ($device["Device"]==$type) ) $result[$index]=$device;
                elseif ( ($type=="")     && ($device["Protocol"]==$protocol) ) $result[$index]=$device;   
				}
			return ($result);
			}



/******************************************************************
 *
 * Vereinfachter Webfront Aufbau wenn SplitPanes verwendet werden sollen. 
 * Darstellung von Variablen nur in Kategorien kann einfacher gelöst werden. Da reicht der Link.
 *
 *  __construct                 $WebfrontConfigID anlegen mit den IDs der vorhandenen Webfronts
 *
 *  get_Webfronts               alle Visulaisierungsinstanzen auslesen
 *  get_WebfrontConfigID
 *  createLinkinWebfront       fuer Stromheizung
 *  CreateLinkWithDestination
 *
 *  get_WfcStatus               echo der installierten Webfront Koniguratoren, IDs werden in construct angelegt
 *  print_wfc                   public für Ausgabe Ergebnis read_wfc
 *  write_wfc                   rekursive private für Ausgabe Ergebnis read_wfc
 *  search_wfc
 *  read_wfc                    Webfront Konfig auslesen, die max Tiefe für die Sublevels angeben
 *  read_wfcByInstance
 *
 *  read_WebfrontConfig         IPS_GetConfiguration und update internal memory of class
 *  write_WebfrontConfig        IPS_SetConfiguration from internal memory und IPS_ApplyChanges
 *  GetItems                    ersetzt WFC_GetItems wenn configID nicht false
 *      GetItem
 *  update_itemListWebfront
 *  UpdateItems
 *      UpdateItem
 *  AddItem
 *  DeleteItem
 *
 *  ReloadAllWebFronts
 *  GetWFCIdDefault
 *  exists_WFCItem
 *  PrepareWFCItemData
 *  CreateWFCItem               ersetzt CreateWFCItem wenn configID false
 *  CreateWFCItemTabPane        ersetzt CreateWFCItemTabPane
 *  CreateWFCItemSplitPane      ersetzt CreateWFCItemSplitPane
 *  CreateWFCItemCategory       ersetzt CreateWFCItemCategory
 *  CreateWFCItemExternalPage   ersetzt CreateWFCItemExternalPage
 *  CreateWFCItemWidget         ersetzt CreateWFCItemWidget
 *  UpdateConfiguration         ersetzt WFC_UpdateConfiguration wenn configID false
 *  UpdateParentID
 *  UpdatePosition
 *  DeleteWFCItems
 *      DeleteWFCItem
 *
 *  installWebfront             die beiden Webfronts anlegen und das Standard Webfront loeschen, WebfrontConfigID als return
 *  easySetupWebfront           Aufbau des Webfronts, Standardroutine
 *  setupWebfront               Aufruf zur Erzeugung des Webfronts, im Array sind die IDs die verlinkt werden sollen bereits gespeichert
 *  setupWebfrontEntry
 *  createSplitPane
 *  createLinks
 *  deletePane
 *
 * verwendet Spezialfunktionen wie zum Beispiel CreateWFCItemTabPane aus ISPInstaller.inc.php
 * diese verwenden wiederum undokumentierte WFC_ Befehle, die abgekündigt werden könnten, zB ab IPS 6.3 mit der Integration von IPS_StudioView
 *
 *
 ******************************************************************/

class WfcHandling
	{
    
    private $WFC10_ConfigId, $WebfrontConfigID;

    private $installedModules;                                              // Modul abhängige Routinen, Bereiche
    private $categoryIdSwitches, $categoryIdGroups, $categoryIdPrograms;            // wenn Stromheizung installiert
    private $customComponentCategories;                                             // wenn CustomComponents installiert

    private $configWF;                                                      // von  easySetupWebfront
    private $configID;                                                      // for Standard Commands
    private $paneConfig,$internalConfig;                                                    // interner Parameter zum Beispiel für das Aufsetzen von SplitPanes, config easysetupwebfront                        

    private $configWebfront;                                                // interne Configuration eines Webfronts als Array einlesen, dann modifizieren und wieder schreiben
    private $itemListWebfront;                                              // Zuordnung index 0..x und itemID - das ist der Name

    protected $linkTable;                               // ale Links die seit der initialisiserung geschrieben wurden
    protected $debug;                   // class debug

    /* WfcHandling::__construct
     * legt schon eine Menge Variablen an:
     * die installierten Module
     * wenn Stromheizung oder CustomComponents werden die passenden Kategorien auch gleich angelegt
     * die ID des Default Webfront Konfigurators
     * und als Tabelle alle Webfronts mit dem Namen als ID, kann mit get_WebfrontConfigID abgefragt werden
     *
     * abhängig von configId werden die in dieser class implementierten Standard Interfaces (false) oder die eigenen Interfaces (ID) verwendet, gilt für:
     *      GetItems                return(WFC_GetItems($this->configID))
     *      CreateWFCItem           return(CreateWFCItem ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon, $ClassName, $Configuration));
     *      CreateWFCItemTabPane    return(CreateWFCItemTabPane ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon));
     *      CreateWFCItemSplitPane  return(CreateWFCItemSplitPane ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon, $Alignment, $Ratio, $RatioTarget, $RatioType, $ShowBorder));
     *
     *
     */
	public function __construct($configID=false,$debug=false)
		{
        $this->configID=$configID; 
        $this->debug=$debug;                                                   //true means we do immediate change in configuration, false means nbatch modus in mirror config
        $moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
        $this->installedModules = $moduleManager->GetInstalledModules();
        /*$inst_modules="\nInstallierte Module:\n";
        foreach ($installedModules as $name=>$modules) $inst_modules.="  ".str_pad($name,20)." ".$modules."\n";
        echo $inst_modules."\n";*/
    	$repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';

        if (isset ($this->installedModules["Stromheizung"])) 
            { 
            if ($debug) echo "Modul Stromheizung ist installiert.\n";
            IPSUtils_Include ("IPSHeat.inc.php",                "IPSLibrary::app::modules::Stromheizung");
            IPSUtils_Include ("IPSHeat_Constants.inc.php",      "IPSLibrary::app::modules::Stromheizung");
            IPSUtils_Include ('StromheizungLib.class.php', 'IPSLibrary::app::modules::Stromheizung');
            IPSUtils_Include ('Stromheizung_Configuration.inc.php', 'IPSLibrary::config::modules::Stromheizung');
    		$moduleManagerSH      = new IPSModuleManager('Stromheizung',$repository);
        	$CategoryIdDataSH     = $moduleManagerSH->GetModuleCategoryID('data');

	        $this->categoryIdSwitches = IPS_GetObjectIDByName('Switches', $CategoryIdDataSH);
	        $this->categoryIdGroups   = IPS_GetObjectIDByName('Groups',   $CategoryIdDataSH);
	        $this->categoryIdPrograms = IPS_GetObjectIDByName('Programs', $CategoryIdDataSH);
            } 
        else 
            { 
            echo "Achtung, class WfcHandling, Modul Stromheizung ist NICHT installiert. Routinen werden uebersprungen.\n"; 
            }
        if (isset ($this->installedModules["CustomComponent"])) 
            { 
            if ($debug) echo "Modul CustomComponent ist installiert.\n";
            $moduleManagerCC      = new IPSModuleManager('CustomComponent',$repository);
            $CategoryIdDataCC     = $moduleManagerCC->GetModuleCategoryID('data');

            $this->customComponentCategories=array();
            $Category=IPS_GetChildrenIDs($CategoryIdDataCC);
            foreach ($Category as $CategoryId)
                {
                //echo "  Category    ID : ".$CategoryId." Name : ".IPS_GetName($CategoryId)."\n";
                $Params = explode("-",IPS_GetName($CategoryId)); 
                if ( (sizeof($Params)>1) && ($Params[1]=="Auswertung") )
                    {
                    $this->customComponentCategories[$Params[0]]=$CategoryId;
                    }
                }
            //print_r($this->customComponentCategories);
            } 
        else 
            { 
            echo "Achtung, class WfcHandling, Modul CustomComponent ist NICHT installiert. Routinen werden uebersprungen.\n"; 
            }

        $this->WFC10_ConfigId       = $moduleManager->GetConfigValueIntDef('ID', 'WFC10', GetWFCIdDefault());
	    //echo "Default WFC10_ConfigId, wenn nicht definiert : ".IPS_GetName($this->WFC10_ConfigId)."  (".$this->WFC10_ConfigId.")\n\n";
    	$this->WebfrontConfigID=array();
        $alleInstanzen = $this->get_Webfronts();                 // alle Visualisiserungen auslesen
        foreach ($alleInstanzen as $index => $instanz)
            {
            $instance=IPS_GetInstance($instanz["OID"]);
            $this->WebfrontConfigID[IPS_GetName($instanz["OID"])]=$instance["InstanceID"];
            //if ($debug) echo "Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz["OID"]),25)." ID : ".$instance["InstanceID"]."  (".$instanz["OID"].")\n";
            }        
	    /*$alleInstanzen = IPS_GetInstanceListByModuleID('{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}');
    	foreach ($alleInstanzen as $instanz)
	    	{
		    $result=IPS_GetInstance($instanz);
    		$this->WebfrontConfigID[IPS_GetName($instanz)]=$result["InstanceID"];
	    	//echo "Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz),20)." ID : ".$result["InstanceID"]."  (".$instanz.")\n";
    		}
	    //echo "\n"; */       
        }

    /* WfcHandling::get_Webfronts
     * alle Visualisierungen auslesen 
     */
    public function get_Webfronts()
        {
        $modulhandling = new ModuleHandling();		// true bedeutet mit Debug        
        return($modulhandling->getInstancesByType(6));                 // alle Visualisiserungen    
        }

    /* WfcHandling::get_WebfrontConfigID
     * Abfrage als Tabelle alle Webfronts mit dem Namen als ID
     * zB Array
     * (
     *  [Administrator] => 36728
     *   [User] => 41606
     * )
     */

    public function get_WebfrontConfigID()
        {
        return($this->WebfrontConfigID);
        }

    /* WfcHandling::createLinkinWebfront
     * nur den Link anlegen, nicht soviel Automatik
     * wird in Stromheizung_Installation verwendet,
     * 
     * link kann einen :: enthalten, zusätzliche Aktion ist die Zuordnung des vorderen Teils zu einem CustomComponent
     * link kann auch das Tag Link#12345 enthalten, das ist der direkte Verweis auf eine OID
     * zuerst auf .. achten, wenn ein :: enthalten ist dann eben ganz andere Funktion
     *
     */

    public function createLinkinWebfront($link,$name,$categoryId,$order)
        {
        $pos1=strpos($link,"Link#");
        if ($pos1===0)          // ein Link
            {
            $register=explode('#',$link);
            if ($register[0]=="Link")
                {
                if (is_numeric($register[1]))
                    {
                    $variableID=(integer)$register[1];
                    if (IPS_ObjectExists($variableID))
                        {
                        if (isset($register[2])) $name=$register[2];
                        $this->CreateLinkWithDestination($name, $variableID, $categoryId, $order);    
                        }
                    }    
                }
            }
        $register=explode('::',$link);
        if ( (count($register)>1) && (isset($this->customComponentCategories[$register[0]])) )
            {
            echo "Zerlege Link wenn :: enthalten in $link.\n";
            print_r($register);
            $groupCat=$this->customComponentCategories[$register[0]];
            $variableID=@IPS_GetObjectIDByName($register[1],$groupCat);
            if ($variableID) 
                {
                echo "Link für ein Register, kein Schalter, gefunden $variableID in $groupCat ".(IPS_GetName($groupCat))."\n";
    			// definition CreateLinkByDestination ($Name, $LinkChildId, $ParentId, $Position, $ident="") 
                CreateLinkByDestination($name, $variableID, $categoryId, $order);
                }
            else
                {
                echo "Link zum Register nicht gefunden, noch einmal nachschauen:\n";
                $registers=IPS_GetChildrenIDs($groupCat);
                echo "looking on Group $groupCat for ".$register[1].":\n";
                foreach ($registers as $register)
                    {
                    echo "  Register ID : ".$register." Name : ".IPS_GetName($register)."\n";
                    }
                }
            }
        else
            {
            $variableID = getVariableId($link,[$this->categoryIdSwitches,$this->categoryIdGroups,$this->categoryIdPrograms]);
            if ($variableID) 
                {
                //CreateLinkByDestination($name, $variableID, $categoryId, $order);
                $this->CreateLinkWithDestination($name, $variableID, $categoryId, $order);
                }
            else echo "****Fehler, Variable $link kein Switch, Group oder Program.\n";
            }
        }

    /* WfcHandling::CreateLinkWithDestination
     * besser als CreateLinkByDestination
     * bessert Fehler selbstständig aus, kürzt Links auf Links ab
     *
     */

    public function CreateLinkWithDestination($name, $variableID, $categoryId, $order)
        {
        $createLink=true;
        $object=IPS_GetObject($variableID);
        if ($object)
            {
            $type = $object["ObjectType"];
            echo "               Link mit Namen $name aufbauen von Variable $variableID und Typ $type in $categoryId. Einordnen nach $order.\n";
            switch ($type)         // wenn keine Variable, was einfallen lassen
                {
                case 6:         //Link
                    $createLink=false;          //nicht anzeigen, die einfachste Variante
                    break;
                case 2:
                default:
                    break;
                }
            if ($createLink) CreateLinkByDestination($name, $variableID, $categoryId, $order);
            }
        }


    /* WfcHandling::initiateLinkTable
     * ein json string eines arrays mit allen Links, Namen und ID
     * parentId => TargetID
     */
    public function initiateLinkTable()
        {
        $this->linkTable=array();
        }

	/* WfcHandling::createLinkByDestination
     * Anlegen eines Links
	 *
	 * Die Funktion sucht in der spezifizierten Parent Kategorie alle vorhandenen Links und überprüft ob einer der
	 * Links bereits auf das zu verknüpfende Objekt verweist. Wenn kein Link gefunden wurde wird ein neuer angelegt,
	 * anderenfalls wird Position und Name existierenden Links auf den neuen Wert gesetzt.
	 *
	 * @param string $Name Name des Links im logischen Objektbaum
	 * @param integer $LinkChildId ID des zu verknüpfenden Objekts
	 * @param integer $ParentId ID des übergeordneten Objekts im logischen Objektbaum
	 * @param integer $Position Positionswert des Objekts
	 * @param string $ident Identifikator für das Objekt
	 * @return integer ID der Variable
	 *
	 */
	public function createLinkByDestination ($Name, $LinkChildId, $ParentId, $Position, $ident="") 
        {
		$LinkId    = false;
		$ObjectIds = IPS_GetChildrenIDs ($ParentId);
		foreach ($ObjectIds as $ObjectId) 
            {
			$Object = IPS_GetObject ($ObjectId);
			if ($Object['ObjectType']==6 /*Link*/) 
                {
				$Link = IPS_GetLink($ObjectId);
				if ($Link['TargetID']==$LinkChildId) 
                    {
					$LinkId = $ObjectId;
					break;
				    }
			    }
		    }

		if ($LinkId === false) 
            {
			$LinkId = IPS_CreateLink();
			IPS_SetParent($LinkId, $ParentId);
			IPS_SetPosition($LinkId, $Position);
		    }
		IPS_SetLinkTargetID($LinkId, $LinkChildId);
		if ($ident<>"") { IPS_SetIdent($LinkId, $ident); }
		IPS_SetName($LinkId, $Name);
		$this->updateObjectData($LinkId, $Position);
        $this->linkTable[$ParentId][$LinkChildId]=$LinkId;
		return $LinkId;
	    }

	protected function updateObjectData($ObjectId, $Position, $Icon="") 
        {
		$ObjectData = IPS_GetObject ($ObjectId);
		$ObjectPath = IPS_GetLocation($ObjectId);
		if ($ObjectData['ObjectPosition'] <> $Position and $Position!==false) 
            {
			Debug ("Set ObjectPosition='$Position' for Object='$ObjectPath' ");
			IPS_SetPosition($ObjectId, $Position);
		    }
		if ($ObjectData['ObjectIcon'] <> $Icon and $Icon!==false) 
            {
			Debug ("Set ObjectIcon='$Icon' for Object='$ObjectPath' ");
			IPS_SetIcon($ObjectId, $Icon);
		    }
    	}

    /* WfcHandling::getLinkTable
     * deliver the content of the linkTable
     */
    public function getLinkTable()
        {
        return(json_encode($this->linkTable));
        }

    /* WfcHandling::get_WfcStatus
     * echo der installierten Webfront Konfiguratoren, IDs werden in construct angelegt 
     */
    public function get_WfcStatus()
        {
	    echo "Default WFC10_ConfigId, wenn nicht definiert : ".IPS_GetName($this->WFC10_ConfigId)."  (".$this->WFC10_ConfigId.")\n";
        // $this->WebfrontConfigID[IPS_GetName($instanz)]=$result["InstanceID"];
        foreach ($this->WebfrontConfigID as $name => $entry)    
            {
            echo "     Webfront Konfigurator Name : ".str_pad($name,30)." ID : ".$entry."\n";
            }
        echo "\n";
        }

    /************************************************************************************/

    /* WfcHandling::print_wfc
     * eine WFC Struktur mit einem ident ausgeben 
     */
    public function print_wfc($input)
        {
        $this->write_wfc($input,"",10);    
        }

    /* WfcHandling::write_wfc
     * rekursive Funktion, eine WFC Struktur mit einem ident ausgeben, von print_wfc aufgerufen 
     * durch den rekursiven Aufruf wird ident immer um drei blanks länger
     */
    private function write_wfc($input,$indent,$level)
	    {
    	if (is_array($input) && (sizeof($input) > 0) && ($level>0) )
	    	{
		    foreach ($input as $index => $entry)
			    {
    			if ( $index != "." )
	    			{
		    		echo $indent.$entry["."]."\n";
			    	$this->write_wfc($entry,$indent."   ",($level-1));
				    }
    			}
	    	}	
    	}

    /* WfcHandling::search_wfc
     * rekursive Funktion, in einer WFC Struktur einen Namen suchen 
     * die STruktur wird als array übergeben
     */
    private function search_wfc($input,$search,$tree)
	    {
    	$result="";
	    if (is_array($input) && (sizeof($input) > 0) )
		    {
    		foreach ($input as $index => $entry)
	    		{
		    	if ( $index != "." )
			    	{
				    //echo $tree.".".$index."\n";
    				if ($entry["."] == $search) 
	    				{ 
		    			//echo "search_wfc: ".$search." gefunden in Tree : ".$tree.".\n"; 
			    		return($tree.".");
				    	}
    				else 
	    				{	
		    			$result=$this->search_wfc($entry,$search,$tree.".".$index);
			    		if ( $result != "") { return($result); }
				    	}
    				}
	    		}
		    }
    	else 
	    	{
		    //echo "Search Array Size ".sizeof($input)."\n";
    		}
	    return($result);						
	    }

    /* WfcHandling::read_wfc
     * Die Konfiguration eines Webfronts auslesen, sehr hilfreich
     * Gibt ein Array $resultWebfront als return Wert zurück
     * Webfront Configurator Instanzen ermitteln
     *
     * soll auch für Kachelvisualisierung funktionieren, keine Anzeige aktuell da woanders gespeichert
     *
     *
     *
     *
     *
     */
    public function read_wfc($level=10,$debug=false)
	    {
    	if ($debug) echo "   read_wfc($level aufgerufen:\n";
        $resultWebfront=array();
	    $WebfrontConfigID=array();
        $alleInstanzen = $this->get_Webfronts();                 // alle Visualisiserungen auslesen
        foreach ($alleInstanzen as $index => $instanz)
            {
            $webfront=IPS_GetName($instanz["OID"]);   

            $instance=IPS_GetInstance($instanz["OID"]);
            $WebfrontConfigID[IPS_GetName($instanz["OID"])]=$instance["InstanceID"];
            if ($debug) echo "   Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz["OID"]),25)." ID : ".$instance["InstanceID"]."  (".$instanz["OID"].")\n";
            $resultWebfront[$webfront] = $this->read_wfcByInstance($instanz["OID"],$level,$debug);            // funktioniert noch nicht für die Kacheln
            }        
        return ($resultWebfront);    
    	}   // ende function

    /* WfcHandling::read_wfcByInstance  
     * wenn instanz false dann nimmt er den internen Speicher
     */
    public function read_wfcByInstance($instanz,$level,$debug=false)
        {
        if ($debug) echo "read_wfcByInstance($instanz ...\n";
        $ItemList = $this->GetItems($instanz);          // wenn Instanz false wird die interne ItemList genommen
        if (is_array($ItemList))
            {
                //print_r($ItemList);
		    	$wfc_tree=array(); $root="";
                for ($i=0;$i<5;$i++)        // mehrere Durchläufe
                    {
                    $count=0;
    			    foreach ($ItemList as $entry)
	    			    {
    	    			if ($entry["ParentID"] != "")
	    	    			{
                            /* Liste der Einträge ist flat es gibt immer einen entry und einen parent */
		    		    	//echo "   WFC Eintrag:    ".$entry["ParentID"]." (Parent)  ".$entry["ID"]." (Eintrag)\n";
    			    		$result = $this->search_wfc($wfc_tree,$entry["ParentID"],"");
	    			    	//echo "  search_wfc: ".$entry["ParentID"]." mit Ergebnis \"".$result."\"  ".substr($result,1,strlen($result)-2)."\n";
		    			    if ($result == "")
			    			    {
                                if ( ($root != "") && ($entry["ParentID"]==$root) ) /* parent not found, unclear if root */
                                    {
    					    	    $wfc_tree[$entry["ParentID"]][$entry["ID"]]=array();
	    					        $wfc_tree[$entry["ParentID"]]["."]=$entry["ParentID"];
		    				        $wfc_tree[$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
    			    			    if ($debug>1) echo "   Root -> ".$entry["ParentID"].".".$entry["ID"]." not found - Create.\n";
                                    $count++;
                                    }
		    		    		}
			    		    else
				    		    {
    				    		$tree=explode(".",substr($result,1,strlen($result)-2));
	    				    	if ($tree) 
		    				    	{
			    			 	    //print_r($tree); 
    				    			if ($tree[0]=="")
	    				    			{
		    				    		$wfc_tree[$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
			    				    	if ($debug>1) echo "   -> ".$entry["ParentID"].".".$entry["ID"]." not found - Create.\n";						
                                        $count++;
				    				    }
    				    			else	
	    				    			{
		    				    		//echo "Tiefe : ".sizeof($tree)." \n";
			    				    	switch (sizeof($tree))
				    				    	{
					    				    case 1:
						    				    $wfc_tree[$tree[0]][$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
    							    			if ($debug>1) echo "   -> ".$tree[0].".".$entry["ParentID"].".".$entry["ID"]." not found - Create.\n";
                                                $count++;
	    							    		break;
		    							    case 2:
			    							    $wfc_tree[$tree[0]][$tree[1]][$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
    			    							if ($debug>1) echo "   -> ".$tree[0].".".$tree[1].".".$entry["ParentID"].".".$entry["ID"]." not found - Create.\n";
                                                $count++;
	    			    						break;
		    			    				case 3:
			    			    				$wfc_tree[$tree[0]][$tree[1]][$tree[2]][$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
				    			    			if ($debug>1) echo "   -> ".$tree[0].".".$tree[1].".".$tree[2].".".$entry["ParentID"].".".$entry["ID"]." not found - Create.\n";
                                                $count++;
					    			    		break;
						    			    case 4:
							    			    $wfc_tree[$tree[0]][$tree[1]][$tree[2]][$tree[3]][$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
    								    		if ($debug>1) echo "   -> ".$tree[0].".".$tree[1].".".$tree[2].".".$tree[3].".".$entry["ParentID"].".".$entry["ID"]." not found - Create.\n";
                                                $count++;
	    								    	break;
    	    								default:
	    	    								echo "Fehler, groessere Tiefe als programmiert.\n";																		
		    	    						}
			    	    				}								
				    	    		}	
					    	    }						
        					/* Routine sucht nach ParentID Eintrag, schreibt Struktur mit unter der dieser Eintrag gefunden wurde */
	        				/*$found="";
		        			foreach ($wfc_tree as $key => $wfc_entry)
			        			{
				        		$skey=$wfc_entry["."]; 
					        	echo $skey." ".sizeof($wfc_entry)." : ";
						        foreach ($wfc_entry as $index => $result)
							        {
    							    if ($result["."] == $entry["ParentID"]) 
    	    							{ 
	    	    						$found=$result["."]; 
		    	    					$fkey=$skey; 
			    	    				echo "-> ".$fkey."/".$found." found.\n";break;
				    	    			}
					    	    	}
    					    	}
    	    				if ($found != "")
	    	    				{	
		    	    			//print_r($wfc_tree);
			    	    		echo "Create : ".$fkey."/".$entry["ParentID"]."/".$entry["ID"]."\n";
				    	    	$wfc_tree[$fkey][$entry["ParentID"]][$entry["ID"]]=array();
					    	    $wfc_tree[$fkey][$entry["ParentID"]][$entry["ID"]]["."]=$entry["ID"];
    					    	}
	    				    */
    		    			}
	    		    	else        // Root Eintrag, parent ist leer
		    		    	{
                            if ($root=="") 
                                {
			    		        if ($debug) echo "WFC Root Eintrag (nicht mehr als einer pro Configurator):    ".$entry["ID"]." (Eintrag)\n";
                                $root=$entry["ID"];
                                }
                            elseif ($root != $entry["ID"]) echo "******* mehrere Root Eintraege !!\n"; 
                            else {} // alles ok   
    				    	}
	    			    }   // ende foreach, alle Konfiguratoren abgeschlossen
                    //echo "*************".$count."\n";
                    } //ende for 2x

		    	if ($debug)
                    {
                    //echo "\n================ WFC Tree ".$webfront."=====\n";	
			        //print_r($wfc_tree);
    			    $this->write_wfc($wfc_tree,"",$level);	
	    		    //echo "  ".$instanz." ".IPS_GetProperty($instanz,'Address')." ".IPS_GetProperty($instanz,'Protocol')." ".IPS_GetProperty($instanz,'EmulateStatus')."\n";
		    	    /* alle Instanzen dargestellt */
			        //echo "**     ".IPS_GetName($instanz)." ".$instanz." ".$result['ModuleInfo']['ModuleName']." ".$result['ModuleInfo']['ModuleID']."\n";
    			    //print_r($result);
                    }
	        return($wfc_tree);	
            }
        else return (false);
    	}

    /* WfcHandling::read_WebfrontConfig 
     * ein Abbild der Webfront Konfig schaffen, später modifizieren und dann wieder schreiben
     */
    public function read_WebfrontConfig($instanz)
        {
        $this->configWebfront = json_decode(IPS_GetConfiguration($instanz),true);
        $this->update_itemListWebfront();
        return (true);
        }

    /* WfcHandling::get_WebfrontConfig
     * Webfront Konfig in schreibbarem zustand auslesen
     */
    public function get_WebfrontConfig()
        {
        return(json_encode($this->configWebfront));
        }

    /* WfcHandling::write_WebfrontConfig
     * Webfront Konfig schreiben , mit Apply Changes aber ohne reload Webfront
     */
    public function write_WebfrontConfig($instanz)
        {
        /* double check Configuration 
         */
        IPS_SetConfiguration($instanz,json_encode($this->configWebfront));
        return(IPS_ApplyChanges($instanz)); 
        }

    /* es gibt jede Menge nicht dokumentierte WFC_ funktionen die vom IPS_Installer aber auch direkt hier aufgerufen werden
     * schrittweise alle eliminieren, ab IPS 6.3 wird von Symcon umgestellt
     */

    /* WfcHandling::GetItems
     * die Webfront Config für die Items ausgeben, legacy mode wenn configID beim construct übergeben wird
     * Parameter instanz 
     *     Wert,extern: mit IPS_GetConfiguration($instanz) 
     *     false intern: für eine bestimmte Instanz >configWebfront["Items"] die mit read_WebfrontConfig eingelesen wurde
     */
    public function GetItems($instanz=false,$debug=false)
        {
        if ($this->configID) 
            {
            if ($debug) echo "GetItems (legacy mode) :".$this->configID."\n";
            return(WFC_GetItems($this->configID));                       // interop mode needs instance
            }
        //$ItemList = WFC_GetItems($instanz);
        if ($instanz)        // aus der externen Quelle, direkt aus der Instanz Konfig auslesen
            {
            $config=json_decode(IPS_GetConfiguration($instanz),true);
            //print_r($config);
            if (isset($config["Items"])) $ItemList = json_decode(json_decode(IPS_GetConfiguration($instanz))->Items,true);
            else return (false);
            }
        else            // aus dem internen Abbild auslesen
            {
            if (isset($this->configWebfront["Items"])) 
                {
                $ItemList = json_decode($this->configWebfront["Items"],true);            
                //if ($debug) { echo "GetItems ".$this->configID." $instanz reads configWebfront : \n"; print_R($ItemList); }
                }
            else 
                {
                echo "Error, GetItems($instanz) without Items.\n";
                print_R($this->configWebfront);
                return (false);
                }
            }
        return ($ItemList);
        }

    /* WfcHandling::GetItemsByName
     * Items mit einem Namen oder dem Beginn des selben Namens finden, Ausgabe als array
     * benötigt read_WebfrontConfig(instanz) zum Einlesen der Konfiguration
     */
    public function GetItemsByName($name=false)
        {
        $nameID=array();   
        $result=array();
        if (isset($this->configWebfront["Items"])) 
            {
            $ItemList = json_decode($this->configWebfront["Items"],true);      // aus dem internen Abbild auslesen 
            foreach ($ItemList as $index => $configItem)
                {
                //echo "-------$index "; print_R($configItem);
                $nameID[$configItem["ID"]]=$index;
                if ($configItem["ID"]==$name) return ($configItem);
                if (strpos($configItem['ID'], $name)===0) 
                    {
                    if (isset($result[$configItem["ID"]])) echo "Warning, GetItemsByName, $name found already.\n"; 
                    $result[$configItem["ID"]]=$index; 
                    }
                }            
            if ($name==false) return ($nameID);
            elseif (sizeof($result)>0) return ($result);
            else echo "Warning, GetItemsByName, $name not found.\n";
            }
        else 
            {
            echo "Warning, GetItemsByName, no data in class, use read_WebfrontConfig(instanz).\n";
            return (false);
            }
        }

    /* WfcHandling::GetItemsByParentName
     * Items mit einem Namen oder dem Beginn des selben Namens als Parent finden, Ausgabe als array
     * benötigt read_WebfrontConfig(instanz) zum Einlesen der Konfiguration
     * bricht nicht ab wenn der Name genau gefunden wird, da mehrere Treffer sicher sind
     */
    public function GetItemsByParentName($name=false)
        {
        $nameID=array();   
        $result=array();
        if (isset($this->configWebfront["Items"])) 
            {
            $ItemList = json_decode($this->configWebfront["Items"],true);      // aus dem internen Abbild auslesen 
            foreach ($ItemList as $index => $configItem)
                {
                //echo "-------$index "; print_R($configItem);
                $nameID[$configItem["ID"]]=$index;
                //if ($configItem["ParentID"]==$name) return ($configItem);
                if (strpos($configItem['ParentID'], $name)===0) 
                    {
                    $result[$configItem["ID"]]=$index;
                    //$result[$configItem["ID"]]=$configItem["Configuration"];
                    //$result[$configItem["ID"]]=$configItem;
                    //$result[$configItem["ID"]]=$configItem["ClassName"];
                    }
                }            
            if ($name==false) return ($nameID);
            elseif (sizeof($result)>0) return ($result);
            else echo "Warning, GetItemsByParentName, $name not found.\n";
            }
        else 
            {
            echo "Warning, GetItemsByParentName, no data in class, use read_WebfrontConfig(instanz).\n";
            return (false);
            }
        }

    /* WfcHandling::GetItem
     * die Webfront Config für ein Item oder wenn false für alle Items ausgeben, gleich wie exists_WFCItem
     * die ItemId ist ein Index und kein Name, daher alle Einträge durchgehen und mit ID vergleichen
     * Item ID muss vollstaendig überein stimmen
     *
     */
    public function GetItem($ItemId=false,$instanz=false)  
        {
        $configItems=$this->GetItems($instanz);
        $nameID=array();
        if ($ItemId===false) return($configItems);
        else
            {
            foreach ($configItems as $index => $configItem)
                {
                //echo "-------$index "; print_R($configItem);
                $nameID[$configItem["ID"]]=$index;
                if ($configItem["ID"]==$ItemId) return ($configItem);
                }
            }
        return($nameID);
        } 

    /* WfcHandling::update_itemListWebfront
     * Zuordnung Index und Name in itemID herstellen und in der class speichern
     */
    private function update_itemListWebfront()
        {
        $configItems = json_decode($this->configWebfront["Items"],true); 
        foreach ($configItems as $index => $configItem)
            {
            //echo "-------$index "; print_R($configItem);
            $nameID[$configItem["ID"]]=$index;
            }           
        $this->itemListWebfront=$nameID;
        }

    /* WfcHandling::UpdateItems
     * die interne Webfront Config mit der neuen Items Config überschreiben
     */
    public function UpdateItems($configItems)
        {
        $this->configWebfront["Items"] = json_encode($configItems);
        $this->update_itemListWebfront();                                           // wenn configWebfront geändert wird auch den Bezugspunkt ändern
        return (true);
        }

    /* WfcHandling::UpdateItem
     * die interne Webfront Config mit der Config für ein Item überschreiben
     */
    public function UpdateItem($ItemId,$configItem)
        {
        if (isset($this->itemListWebfront[$ItemId])) 
            {
            $index=$this->itemListWebfront[$ItemId];
            $configItems = json_decode($this->configWebfront["Items"],true);
            echo "   UpdateItem, found $ItemId. Index : $index \n";
            print_R($configItems[$index]);
            echo "--------------------\n";
            $configItems[$index]=$configItem;       // den einen Index austauschen
            $this->UpdateItems($configItems);           // alles wieder schreiben
            return (true);
            }
        else return (false);
        }        

    /* WfcHandling::AddItem
     * benutzt UpdateItems(ConfigItems), hängt vorher die neue Konfiguration zu configWebfront["Items"]
     *
     * Array
        (
        [ParentID] => roottp
        [Visible] => 1
        [Configuration] => {"title":"","name":"AutoTPU","icon":"Car"}
        [Position] => 500
        [ID] => AutoTPU
        [ClassName] => TabPane
        )
     */
    public function AddItem($ItemId, $ClassName, $Configuration, $ParentId)
        {
        $configItem=array();
        $configItem["ParentID"]=$ParentId;
        $configItem["Visible"]=true;                            // boolean
        $configItem["Configuration"]=$Configuration;
        $configItem["Position"]=(int)0;                         // integer
        $configItem["ID"]=$ItemId;
        $configItem["ClassName"]=$ClassName;
        if (isset($this->itemListWebfront[$ItemId])) return($this->UpdateItem($ItemId,$configItem));
        else
            {
            $configItems = json_decode($this->configWebfront["Items"],true);
            $configItems[] = $configItem;
            $this->UpdateItems($configItems);           // alles wieder schreiben
            return (true);            
            }
        return (false);
        }

    /* WfcHandling::DeleteItem
     */
    public function DeleteItem($ItemId)
        {
        if (isset($this->itemListWebfront[$ItemId])) 
            {
            $configItems = json_decode($this->configWebfront["Items"],true);
            $index = $this->itemListWebfront[$ItemId];
            if ($this->debug>2) echo "DeleteItem $index \n";
            unset($configItems[$index]);
            $configItemsNew=array();
            foreach ($configItems as $configItem) $configItemsNew[] = $configItem;
            $this->UpdateItems($configItemsNew);           // alles wieder schreiben
            $this->update_itemListWebfront();
            return (true);            
            }
        return (false);
        }

	/* WfcHandling::ReloadAllWebFronts
	 * Lädt alle WebFronts neu
	 */
	function ReloadAllWebFronts() {
		$wfIds = IPS_GetInstanceListByModuleID('{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}');
		foreach ($wfIds as $wfId) {
		    WFC_Reload($wfId);
		}
	}

    /* WfcHandling::GetWFCIdDefault
     * Liefert die ID des ersten gefundenen WebFront Konfigurators
	 *
	 * Die Funktion gibt die ID des ersten WebFront Konfigurators zurück. Wenn keiner existiert, wird 'false' zurückgegeben.
	 *
	 */
	function GetWFCIdDefault() {
	    $wfIds = IPS_GetInstanceListByModuleID('{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}');
		foreach ($wfIds as $wfId) {
		    return $wfId;
		}
		return false;
	}

	/* WfcHandling::exists_WFCItem
     * Existenz eines WebFront Konfigurator Items überprüfen
	 *
	 * Der Befehl überprüft ob ein bestimmtes Item im WebFront Konfigurator existiert
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @return boolean TRUE wenn das Item existiert anderenfalls FALSE
	 *
	 */
	function exists_WFCItem($ItemId, $WFCId=false, $debug=false) 
        {
        if ($debug) echo "exists_WFCItem($ItemId, $WFCId  for class variable configID ".$this->configID."\n";
        $ItemList = $this->GetItems($WFCId,$debug);            // wenn WFCId false dann internen Speicher nehmen
        if ($ItemList !== false)
            {
            foreach ($ItemList as $Item) 
                {
                if ($Item['ID']==$ItemId) return true;
                }
            foreach ($ItemList as $Item)
                {
                if ($debug) echo $Item['ID']."\n";
                }
            }
        elseif ($debug) echo "Warning, exists_WFCItem, itemList from GetItems($WFCId) is false.\n";
	    return false;
	}    
    
    /* WfcHandling::PrepareWFCItemData
     * spezielle Formattierung berücksichtigen
     * für ItemId, ParentId, Title 
     * Blank mit underscore tauschen, nur für Item und Parent
     * bei IP Symcon Version 1 und 2 auch noch utf encoden
     */
	function PrepareWFCItemData (&$ItemId, &$ParentId, &$Title) {
		$ItemId   = str_replace(' ','_',$ItemId);
		$ParentId = str_replace(' ','_',$ParentId);
		//$ItemId   = str_replace('_','',$ItemId);
		//$ParentId = str_replace('_','',$ParentId);
		$version = IPS_GetKernelVersion();
		$versionArray = explode('.', $version);
		if ($versionArray[0] < 3) {                         // für sehr alte IP Symcon Versionen
			$Title    = utf8_encode($Title);
			$ItemId   = utf8_encode($ItemId);
			$ParentId = utf8_encode($ParentId);
		}
	}

    /* WfcHandling::CreateWFCItem
     * wichtigste Funktion, verwendet allerdings jede Menge proprietären Quatsch
     * wenn nicht vorhanden mit AddItem beginnen, dann UpdateConfiguration
     */
	function CreateWFCItem ($ItemId, $ParentId, $Position, $Title, $Icon, $ClassName, $Configuration) 
        {
        if ($this->configID) return(CreateWFCItem ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon, $ClassName, $Configuration));                       // interop mode needs instance
	    if (!$this->exists_WFCItem($ItemId)) {
		    Debug ("Add WFCItem='$ItemId', Class=$ClassName, Config=$Configuration");
            echo "new Item: $ItemId \n";
		    $this->AddItem($ItemId, $ClassName, $Configuration, $ParentId);
		}
		$this->UpdateConfiguration($ItemId, $Configuration);
		$this->UpdateParentID($ItemId, $ParentId);
		$this->UpdatePosition($ItemId, $Position);
        }

	/* WfcHandling::CreateWFCItemTabPane
     * Anlegen eines TabPanes im WebFront Konfigurator
	 *
	 * Der Befehl legt im WebFront Konfigurator ein TabPane mit dem Element Namen $ItemId an
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
	 * @param integer $Position Positionswert im Objekt Baum
	 * @param string $Title Title
	 * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
	 *
	 */
	function CreateWFCItemTabPane ($ItemId, $ParentId, $Position, $Title, $Icon) 
        {
        if ($this->configID) return(CreateWFCItemTabPane ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon));                       // interop mode needs instance
        echo "CreateWFCItemTabPane $ItemId in $ParentId on Position $Position with Title $Title and Icon $Icon:\n";
		$this->PrepareWFCItemData ($ItemId, $ParentId, $Title);
		$Configuration = "{\"title\":\"$Title\",\"name\":\"$ItemId\",\"icon\":\"$Icon\"}";
		$this->CreateWFCItem ($ItemId, $ParentId, $Position, $Title, $Icon, 'TabPane', $Configuration);
	    }

	/* WfcHandling::CreateWFCItemSplitPane
     * Anlegen eines SplitPanes im WebFront Konfigurator
	 *
	 * Der Befehl legt im WebFront Konfigurator ein SplitPane mit dem Element Namen $ItemId an
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
	 * @param integer $Position Positionswert im Objekt Baum
	 * @param string $Title Title
	 * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
	 * @param integer $Alignment Aufteilung der Container (0=horizontal, 1=vertical)
	 * @param integer $Ratio Größe der Container
	 * @param integer $RatioTarget Zuordnung der Größenangabe (0=erster Container, 1=zweiter Container)
	 * @param integer $RatioType Einheit der Größenangabe (0=Percentage, 1=Pixel)
	 * @param string $ShowBorder Zeige Begrenzungs Linie
	 *
	 */
	function CreateWFCItemSplitPane ($ItemId, $ParentId, $Position, $Title, $Icon="", $Alignment=0 /*0=horizontal, 1=vertical*/, $Ratio=50, $RatioTarget=0 /*0 or 1*/, $RatioType /*0=Percentage, 1=Pixel*/, $ShowBorder='true' /*'true' or 'false'*/) 
        {
        if ($this->configID) return(CreateWFCItemSplitPane ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon, $Alignment, $Ratio, $RatioTarget, $RatioType, $ShowBorder));
        echo "CreateWFCItemSplitPane $ItemId in $ParentId:\n";
		$this->PrepareWFCItemData ($ItemId, $ParentId, $Title);
		$Configuration = "{\"title\":\"$Title\",\"name\":\"$ItemId\",\"icon\":\"$Icon\",\"alignmentType\":$Alignment,\"ratio\":$Ratio,\"ratioTarget\":$RatioTarget,\"ratioType\":$RatioType,\"showBorder\":$ShowBorder}";
		$this->CreateWFCItem ($ItemId, $ParentId, $Position, $Title, $Icon, 'SplitPane', $Configuration);
	    }

	/* WfcHandling::CreateWFCItemCategory
     * Anlegen einer Kategorie im WebFront Konfigurator
	 *
	 * Der Befehl legt im WebFront Konfigurator eine Kategorie mit dem Element Namen $ItemId an
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
	 * @param integer $Position Positionswert im Objekt Baum
	 * @param string $Title Title
	 * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
	 * @param integer $BaseId Kategorie ID im logischen Objektbaum
	 * @param string $BarBottomVisible Sichtbarkeit der Navigations Leiste
	 * @param integer $BarColums
	 * @param integer $BarSteps
	 * @param integer $PercentageSlider
	 *
	 */
	function CreateWFCItemCategory ($ItemId, $ParentId, $Position, $Title, $Icon="", $BaseId /*ID of Category*/, $BarBottomVisible='true' /*'true' or 'false'*/, $BarColums=9, $BarSteps=5, $PercentageSlider='true' /*'true' or 'false'*/ ) 
        {
        if ($this->configID) return(CreateWFCItemCategory ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon, $BaseId, $BarBottomVisible, $BarColums, $BarSteps, $PercentageSlider));            
        echo "   CreateWFCItemCategory $ItemId in $ParentId with Title $Title:\n";
		$this->PrepareWFCItemData ($ItemId, $ParentId, $Title);
		$Configuration = "{\"title\":\"$Title\",\"name\":\"$ItemId\",\"icon\":\"$Icon\",\"baseID\":$BaseId,\"enumBarColumns\":$BarColums,\"selectorBarSteps\":$BarSteps,\"isBarBottomVisible\":$BarBottomVisible,\"enablePercentageSlider\":$PercentageSlider}";
		$this->CreateWFCItem ($ItemId, $ParentId, $Position, $Title, $Icon, 'Category', $Configuration);
    	}

	/* WfcHandling::CreateWFCItemExternalPage
     * Anlegen einer ExternalPage im WebFront Konfigurator
	 *
	 * Der Befehl legt im WebFront Konfigurator eine ExternalPage mit dem Element Namen $ItemId an
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
	 * @param integer $Position Positionswert im Objekt Baum
	 * @param string $Title Title
	 * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
	 * @param string $PageUri URL der externen Seite
	 * @param string $BarBottomVisible Sichtbarkeit der Navigations Leiste
	 *
	 */
	function CreateWFCItemExternalPage ($ItemId, $ParentId, $Position, $Title, $Icon="", $PageUri, $BarBottomVisible='true' /*'true' or 'false'*/) 
        {
        if ($this->configID) return(CreateWFCItemExternalPage ($this->configID, $ItemId, $ParentId, $Position, $Title, $Icon, $PageUri, $BarBottomVisible)); 
        echo "CreateWFCItemExternalPage $ItemId in $ParentId:\n";
		$this->PrepareWFCItemData ($ItemId, $ParentId, $Title);
		$Configuration = "{\"title\":\"$Title\",\"name\":\"$ItemId\",\"icon\":\"$Icon\",\"pageUri\":\"$PageUri\",\"isBarBottomVisible\":$BarBottomVisible}";
		$this->CreateWFCItem ($ItemId, $ParentId, $Position, $Title, $Icon, 'ExternalPage', $Configuration);
	    }


	/* WfcHandling::CreateWFCItemWidget 
     * Anlegen eines Widget im WebFront Konfigurator
	 *
	 * Der Befehl legt im WebFront Konfigurator ein Widget mit dem Element Namen $ItemId an
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
	 * @param integer $Position Positionswert im Objekt Baum
	 * @param string $variableId VariableId, die zur Anzeige im Widget verwendet werden soll
	 * @param string $scriptId ScriptId, Script das ausgeführt werden soll
	 *
	 */
	function CreateWFCItemWidget ($ItemId, $ParentId, $Position, $variableId, $scriptId) {
        if ($this->configID) return(CreateWFCItemWidget($this->configID, $ItemId, $ParentId, $Position, $variableId, $scriptId));
		$this->PrepareWFCItemData ($ItemId, $ParentId, $Title);
        $Configuration = '{"variableID":'.$variableId.',"scriptID":'.$scriptId.',"name":"'.$ItemId.'"}';
		$this->CreateWFCItem ($ItemId, $ParentId, $Position, '', '', 'InfoWidget', $Configuration);
	}

    /* WfcHandling::UpdateConfiguration
     * 
     * WFC_UpdateVisibility             $configItem["Visible"]
     * WFC_UpdatePosition               $configItem["Position"]
     * WFC_UpdateParentID               $configItem["ParentID"]    
     * WFC_UpdateConfiguration          $configItem["Configuration"]
     *        
     */
    public function UpdateConfiguration($ItemId, $Configuration)
        {
        $debug=$this->debug;
        //$debug=true;
        if ($this->configID) return(WFC_UpdateConfiguration($this->configID, $ItemId, $Configuration));
        if (isset($this->itemListWebfront[$ItemId])) 
            {
            $index=$this->itemListWebfront[$ItemId];
            $configItems = json_decode($this->configWebfront["Items"],true);
            if ($debug) echo "   UpdateConfiguration, found $ItemId. Index : $index , new Configuration $Configuration ";
            if ($configItems[$index]["Configuration"] !== $Configuration)
                {            
                if ($debug) 
                    {
                    print_R($configItems[$index]);
                    echo "--------------------\n";
                    }
                $configItem = $configItems[$index];
                $configItem["Configuration"]=$Configuration;
                $configItems[$index]=$configItem;       // den einen Index austauschen
                $this->UpdateItems($configItems);           // alles wieder schreiben                
                }
            elseif ($debug) echo "unchanged.\n";                  
            return (true);
            }
        else return (false);
        }

    /* WfcHandling::UpdateParentID
     * liest itemListWebfront
     */
    public function UpdateParentID($ItemId, $ParentId)
        {
        if ($this->configID) return(WFC_UpdateParentID($this->configID, $ItemId, $ParentId));
        if (isset($this->itemListWebfront[$ItemId])) 
            {
            $index=$this->itemListWebfront[$ItemId];
            $configItems = json_decode($this->configWebfront["Items"],true);
            if ($this->debug) echo "   UpdateParentID, found $ItemId. Index : $index , new ParentId $ParentId ";
            if ($configItems[$index]["ParentID"] !== $ParentId)
                {
                if ($this->debug)
                    {
                    print_R($configItems[$index]);
                    echo "--------------------\n";
                    }
                $configItem = $configItems[$index];            
                $configItem["ParentID"]=$ParentId;
                $configItems[$index]=$configItem;       // den einen Index austauschen
                $this->UpdateItems($configItems);           // alles wieder schreiben
                }
            elseif ($this->debug) echo "unchanged.\n";                
            return (true);
            }
        else 
            {
            echo "Warning, UpdateParentID, $ItemId not found in Webfront Config itemListWebfront.\n";
            //print_R($this->itemListWebfront);
            return (false);
            }
        }

    /* WfcHandling::UpdatePosition
     * Update Position schwierig wenn das Element egerade erzeugt wurde, da die Item ID noch nicht in der internen Config ist 
     */
    public function UpdatePosition($ItemId, $Position)
        {
        if ($this->configID) return(WFC_UpdatePosition($this->configID, $ItemId, $Position));            
        if (isset($this->itemListWebfront[$ItemId])) 
            {
            $index=$this->itemListWebfront[$ItemId];
            $configItems = json_decode($this->configWebfront["Items"],true);
            if ($this->debug) echo "   UpdatePosition, found $ItemId. Index : $index , new Position $Position ";
            if ($configItems[$index]["Position"] !== (int)$Position)
                {
                $configItem = $configItems[$index];  
                //print_R($configItem);
                if ($this->debug)
                    {
                    var_dump($configItem);   
                    echo "--------------------\n"; 
                    }                      
                $configItem["Position"]=(int)$Position;
                $configItems[$index]=$configItem;       // den einen Index austauschen
                $this->UpdateItems($configItems);           // alles wieder schreiben
                }
            elseif ($this->debug) echo "unchanged.\n";
            //var_dump($configItems[$index]); 
            return (true);
            }
        else 
            {
            echo "   UpdatePosition, not found $ItemId .\n";
            return (false);
            }
        }

    /* WfcHandling::UpdateVisibility
     *
     */
    public function UpdateVisibility($ItemId, $Visibility)
        {
        if ($this->configID) return(WFC_UpdateVisibility($this->configID, $ItemId, $Visibility));
        if (isset($this->itemListWebfront[$ItemId])) 
            {
            $index=$this->itemListWebfront[$ItemId];
            $configItems = json_decode($this->configWebfront["Items"],true);
            if ($this->debug) echo "   UpdateVisibility, found $ItemId. Index : $index , new Visibility $Visibility ";
            if ( (isset($configItems[$index]["Visibility"])) && ($configItems[$index]["Visibility"] !== (bool)$Visibility) )
                {
                if ($this->debug)
                    {
                    print_R($configItems[$index]);
                    echo "--------------------\n";
                    }
                $configItem = $configItems[$index];            
                $configItem["Visibility"]=(bool)$Visibility;
                $configItems[$index]=$configItem;       // den einen Index austauschen
                $this->UpdateItems($configItems);           // alles wieder schreiben
                }
            elseif ($this->debug) echo "unchanged.\n";
            return (true);
            }
        else 
            {
            echo "   UpdateVisibility, not found $ItemId.\n";
            return (false);
            }
        }
        
	/* WfcHandling::DeleteWFCItems
     * Löschen eines kompletten Objektbaumes aus dem WebFront Konfigurator
	 *
	 * Der Befehl löscht im WebFront Konfigurator einen Teilbaum durch Angabe des Root Element Namens $ItemId
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Root Element Name im Konfigurator Objekt Baum
	 *
	 */
	function DeleteWFCItems($ItemId) {
		$ItemList = $this->GetItems();
		foreach ($ItemList as $Item) {
			if (strpos($Item['ID'], $ItemId)===0) {
				$this->DeleteWFCItem($Item['ID']);
			}
		}
	}

	/* WfcHandling::DeleteWFCItem
    * Löschen ein Element aus dem WebFront Konfigurator
	 *
	 * Der Befehl löscht im WebFront Konfigurator ein Element durch Angabe des Element Namens $ItemId
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 *
	 */
	function DeleteWFCItem($ItemId) {
		Debug ("Delete WFC Item='$ItemId'");
        if ($this->configID) return(DeleteWFCItem($this->configID, $ItemId));
		$this->DeleteItem($ItemId);
	}

    /* WfcHandling::installWebfront
     * wird vom install von CustomComponent, EvaluateHardware,Stromheizung und WebLinks aufgerufen 
     * EvaluateHardware erstellt auch die Kategorien Topology und World 
     *
     * die beiden Webfronts anlegen und das Standard Webfront loeschen 
     * $WebfrontConfigID als return
     *
     * Zusätzlich ein Kachelwebfront anlegen und die config auslesen
     *
     */

    public function installWebfront($debug=false)
        {

        if ($debug>1) echo "installWebfront, Webfront GUID herausfinden:\n";
        //$wfcTree=$this->read_wfc(10,$debug);
        //print_r($wfcTree);	
        if ($debug>1) echo "-----------------------------\n";
        $WebfrontConfigID=array();
        $alleInstanzen = $this->get_Webfronts();                 // alle Visualisiserungen auslesen
        foreach ($alleInstanzen as $index => $instanz)
            {
            $instance=IPS_GetInstance($instanz["OID"]);
            $WebfrontConfigID[IPS_GetName($instanz["OID"])]=$instance["InstanceID"];
            if ($debug) echo "Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz["OID"]),25)." ID : ".$instance["InstanceID"]."  (".$instanz["OID"].")\n";
            $config=json_decode(IPS_GetConfiguration($instanz["OID"]));

        /* $alleInstanzen = IPS_GetInstanceListByModuleID('{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}');
        foreach ($alleInstanzen as $instanz)
            {
            $result=IPS_GetInstance($instanz);
            $WebfrontConfigID[IPS_GetName($instanz)]=$result["InstanceID"];
            echo "Webfront Konfigurator Name : ".str_pad(IPS_GetName($instanz),20)." ID : ".$result["InstanceID"]."\n";
            $config=json_decode(IPS_GetConfiguration($instanz)); 
            if ($debug) 
                {
                print_r($config);
                $configItems = json_decode(json_decode(IPS_GetConfiguration($instanz))->Items);
                print_r($configItems);
                }           */

            if ($debug>1) 
                {
                print_r($config);
                if (isset($config->Items))          // funktioniert auch für Kachelvisualisiserung
                    {
                    $configItems = json_decode(json_decode(IPS_GetConfiguration($instanz["OID"]))->Items);
                    print_r($configItems);
                    }
                }            
            if ($debug)
                {
                echo "  Remote Access Webfront Password set : (".$config->Password.")\n";
                if (isset($config->MobileID)) echo "  Mobile Webfront aktiviert : ".$config->MobileID."\n";		
                if (isset($config->RetroID))  echo "  Retro Webfront aktiviert : ".$config->RetroID."\n";                
                }
            }
        //print_r($WebfrontConfigID);
        
        /* webfront Configuratoren anlegen, wenn noch nicht vorhanden */
        if ( isset($WebfrontConfigID["Administrator"]) == false )
            {
            echo "\nWebfront Configurator \"Administrator\"  erstellen !\n";
            $AdministratorID = IPS_CreateInstance("{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}"); // Administrator Webfront Configurator anlegen
            IPS_SetName($AdministratorID, "Administrator");
            $config = IPS_GetConfiguration($AdministratorID);
            echo " Konfig: ".$config."\n";
            IPS_SetConfiguration($AdministratorID,'{"MobileID":-1}');
            IPS_ApplyChanges($AdministratorID);	
            $WebfrontConfigID["Administrator"]=$AdministratorID;
            echo "Webfront Configurator \"Administrator\" aktiviert : ".$AdministratorID." \n";
            }
        else
            {
            $AdministratorID = $WebfrontConfigID["Administrator"];
            if ($debug) echo "Webfront Configurator \"Administrator\" bereits vorhanden : ".$AdministratorID." \n";
            /* kein Mobile Access für Administratoren */
            IPS_SetConfiguration($AdministratorID,'{"MobileID":-1}');
            IPS_ApplyChanges($AdministratorID);			
            }		
        if ( isset($WebfrontConfigID["User"]) == false )
            //$UserID = @IPS_GetInstanceIDByName("User", 0);
            //if(!IPS_InstanceExists($UserID))
            {
            echo "\nWebfront Configurator \"User\"  erstellen !\n";
            $UserID = IPS_CreateInstance("{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}"); // Administrator Webfront Configurator anlegen
            IPS_SetName($UserID, "User");
            $config = IPS_GetConfiguration($UserID);
            echo "Konfig : ".$config."\n";
            $categoryId_Mobile         = CreateCategoryPath("Visualization.Mobile");		
            IPS_SetConfiguration($UserID,'{"MobileID":'.$categoryId_Mobile.'}');
            IPS_ApplyChanges($UserID);
            $WebfrontConfigID["User"]=$UserID;
            echo "Webfront Configurator \"User\" aktiviert : ".$UserID." \n";
            }
        else
            {
            $UserID = $WebfrontConfigID["User"];
            if ($debug) echo "Webfront Configurator \"User\" bereits vorhanden : ".$UserID." \n";
            $categoryId_Mobile         = CreateCategoryPath("Visualization.Mobile");		
            //$config = IPS_GetConfiguration($UserID);
            //echo "Konfig : ".$config."\n";
            IPS_SetConfiguration($UserID,'{"MobileID":'.$categoryId_Mobile.'}');
            IPS_ApplyChanges($UserID);			
            }	
		$version = IPS_GetKernelVersion();
		$versionArray = explode('.', $version);
		if ($versionArray[0] < 7) 
            {                         // für sehr alte IP Symcon Versionen
            echo "IPS Version unterstützt keine Kachel Visualisierung.\n";
		    }
        else    
            {            
            $topID=@IPS_GetCategoryIDByName("Topology", 0 );
            if ($topID === false) 	$topID = CreateCategory("Topology",0,20);       // Kategorie anlegen wenn noch nicht da
            $worldID=@IPS_GetCategoryIDByName("World", $topID );
            if ($worldID === false) 	$worldID = CreateCategory("World",$topID,20);       // Kategorie anlegen wenn noch nicht da

            if ( isset($WebfrontConfigID["Kachel Visualisierung"]) == false )
                {
                echo "\nWebfront Configurator \"Kachel Visualisierung\"  erstellen !\n";
                $KachelID = IPS_CreateInstance("{B5B875BB-9B76-45FD-4E67-2607E45B3AC4}"); // Kachel Visualisiserung Configurator anlegen
                IPS_SetName($KachelID, "Kachel Visualisierung");

                $WebfrontConfigID["Kachel Visualisierung"]=$KachelID;
                echo "Webfront Configurator \"Kachel Visualisierung\" aktiviert : ".$KachelID." \n";
                }
            else
                {
                $KachelID = $WebfrontConfigID["Kachel Visualisierung"];
                if ($debug) echo "Webfront Configurator \"Kachel Visualisierung\" bereits vorhanden : ".$KachelID." \n";
                }
            $config = IPS_GetConfiguration($KachelID);
            //print_R($config);
            IPS_SetConfiguration($KachelID,'{"BaseID":'.$worldID.'}');
            IPS_ApplyChanges($KachelID);			
            }
        if ($debug) echo "\n";

        /* check nach weiteren Webfront Konfiguratoren */

        echo "Webfronts, Security and Configuration check:\n";
        foreach ($WebfrontConfigID as $key=>$item)
            {
            $config=json_decode(IPS_GetConfiguration($item));
            switch ($key)
                {
                case "User":	
                    if ($config->MobileID < 0) 
                        {
                        echo "  ".$Key.": Mobile Access for User not set (".$config->MobileID.").   --> setzen\n";
                        }
                case "Administrator":
                case "Kachel Visualisierung":
                    if ($config->Password == "") 
                        {
                        echo "     NOK ".str_pad($key,25).": Remote Access Webfront Password not set.   --> setzen\n";
                        }
                    else	
                        {
                        echo "     OK  ".str_pad($key,25).": Remote Access Webfront Password set : (".$config->Password.")\n";
                        }					
                    break;
                default:
                    $instance=IPS_GetInstance($item); 
                    if (isset($instance["ModuleInfo"]["ModuleName"]))
                        {
                        echo "    $key : Zusaetzlichen ".$instance["ModuleInfo"]["ModuleName"]." Configurator gefunden.  ";
                        $moduleId=$instance["ModuleInfo"]["ModuleID"];
                        if ($moduleId=="{B5B875BB-9B76-45FD-4E67-2607E45B3AC4}") echo "\n";
                        else echo "--> loeschen\n";
                        //print_R($instance); 
                        //print_r($config);
                        }
                    else echo "    $key : Zusaetzlichen Configurator gefunden.  --> loeschen\n";

                }
            }	

        return ($WebfrontConfigID);  
        }

    /* WfcHandling::anzahlItems
     * liefert eine var structure (kein array) mit den Informationen über diesen Level
     * ignoriert besondere Namings: @CONFIG, CONFIG, STYLE, ORDER 
     * bestimmt den 
     *      firstkey
     *      tabs[key]
     *      count, nur tabs
     *      config die gesammelte Konfiguration für ein PaneItem
     *      default, indicator wenn Auswertung oder Nachrichten verwendet wurde, dann ist alles anders
     *
     */
    private function anzahlItems($webfront_links,$debug=false)
        {
        $result = new stdClass();
        $result->count=0;
        $result->firstKey=false;
        $result->auswnach=false;
        $result->tabs=array();
        $result->config=array();
        foreach ($webfront_links as $key => $item)
            {
            if ($debug) echo "   ::".strtoupper($key)."\n";
            switch (strtoupper($key))
                {
                case "@CONFIG":         // new style guide
                case "CONFIG":          // old one with single items
                    $result->config=array();
                     //Workaround für verschiedene Varianten von type->SplitPane
                    if ((is_array($item)===false) && (strtoupper($item)=="WFCSPLITPANEL"))
                        {
                        $result->config["type"]="SplitPane";
                        }
                    elseif (is_array($item))
                        {
                        foreach ($item as $subkey => $subitem)
                            {
                            //echo "              $subkey => $subitem \n";
                            if (is_numeric($subkey)) $result->config["type"]="SplitPane";
                            elseif ( (strtoupper($subkey)=="STYLE") && (strtoupper($subitem)=="WFCSPLITPANEL") ) $result->config["type"]="SplitPane";
                            else $result->config[$subkey]=$subitem;
                            }
                        //print_R($result->config);
                        }
                    else echo "Error\n";
                    break;
                case "STYLE":
                    // Workaround für verschiedene Varianten von type->SplitPane
                    if ($item=="WFCSplitPanel") $result->config["type"]="SplitPane";
                    else $result->config["style"]=$item;
                    break;
                case "ORDER":
                    $result->config["order"]=$item;
                    break;
                case "AUSWERTUNG":
                case "NACHRICHTEN":
                    $result->auswnach=true;              // dann weitermachen wie bisher, absichtlich kein break !
                    //echo "Auswertung,Nachrichten erkannt.\n";
                default:
                    if ($result->firstKey===false) $result->firstKey=$key;
                    $result->tabs[$key]=$item;
                    $result->count++;
                    break;
                }    
            }
        return ($result);        
        }

    public function setConfigWF($configWF)
        {
        $this->configWF=$configWF;
        }

    /* WfcHandling::analyseStructure
     * überprüft ob die Struktur in das Beuteschema der Function passt
     * verwendet class variable $this->configWF, 
     *      TabPaneParent
     *      TabPaneItem
     *      TabPaneName
     *
     * verwendet class function $this->anzahlItems
     *
     */
    public function analyseStructure($webfront_links,$debug=false)
        {
        if ($debug>2) echo "analyseStructure\n";
        $info   = $this->anzahlItems($webfront_links,false);         // true debug
        if ($info->count==1) 
            {
            if (sizeof($webfront_links)>1) echo "Installation im ".$this->configWF["TabPaneItem"].", nur ein Key ".$info->firstKey.":\n";
            else echo "Installation im ".$this->configWF["TabPaneParent"].", nur ein Key ".$info->firstKey.":\n";
            }
        else 
            {
            echo "Installation im \"".$this->configWF["TabPaneItem"]."|".$this->configWF["TabPaneParent"]."\" mit Tabs : ";
            foreach ($info->tabs as $key => $entry)  echo "$key  "; 
            echo "\n";                    
            }
        if (isset($configWF["TabPaneName"])) echo "  Tab ".$configWF["TabPaneName"]."(".$configWF["TabPaneItem"].")\n";             // nur ausgeben wenn wirklich definiert wurde

        //echo json_encode($webfront_links)."\n";
        $webfrontItem=$info->tabs;
        if ($debug>2) print_R($webfrontItem);
        if ($info->config) 
            {
            echo "Configuration im Root ist ungewöhnlich, bitte überprüfen.\n";
            print_r($info->config);
            }
        if ($info->auswnach) 
            {
            echo "Tab Auswertung, Nachrichten erkannt, Config ist hier: \n";
            }
        else
            {
            $this->analyzeStructureRecursive($webfrontItem);                            //main, startingpoint
            /*
            foreach ($webfrontItem as $Name => $webfront_group)
                {
                switch ($Name)
                    {
                    case "ORDER":               //used for the upper level, unclear when
                    case "STYLE":
                    case "@CONFIG":
                    case "CONFIG":
                    case "Auswertung":
                    case "Nachrichten":
                        echo "      Warning, should be no longer here : ".json_encode($webfront_group)."\n";    
                        break;
                    default:
                        $infoinside=$this->anzahlItems($webfront_group);	
                        $webfrontItem=$infoinside->tabs;
                        echo "    Subtab:    ".$Name."  Config ".json_encode($infoinside->config)."\n";
                        //echo json_encode($webfront_group)."\n";
                        foreach ($webfrontItem as $Group => $RegisterEntries)
                            {
                            //echo "      Switch $Group \n";
                            switch ($Group)
                                {
                                case "ORDER":
                                case "STYLE":
                                case "CONFIG":
                                case "@CONFIG":
                                    echo "         Configuration ".json_encode($RegisterEntries)."\n";    
                                    break;
                                case "Auswertung":
                                case "Nachrichten": 
                                default:
                                    if ( ((isset($webfront_links["CONFIG"])) || (isset($webfront_links["@CONFIG"]))) && ($default==false))
                                        {
                                        //echo json_encode($RegisterEntries);
                                        echo "        Register:  ".$Group."/";
                                        if (isset($RegisterEntries["NAME"])) echo $RegisterEntries["NAME"];
                                        echo "\n";
                                        }
                                    elseif ( (isset($webfront_group["CONFIG"])) || (isset($webfront_links["@CONFIG"])) )
                                        {
                                        if (is_numeric($Group)) echo "        Register:  ".$Group."/".$RegisterEntries["NAME"]."\n";
                                        }
                                    elseif (is_array($RegisterEntries))
                                        {
                                        echo "      Gruppe:  ".$Group."\n";
                                        foreach ($RegisterEntries as $OID => $Entries)
                                            {
                                            if (is_numeric($OID))
                                                {
                                                echo "        Register:  ".$OID;
                                                echo "/".$Entries["NAME"]."\n";
                                                }
                                            }
                                        }
                                    break;
                                }
                            }               // foreach 
                        break;
                    }

                }  */
            }

        } 
    /* rekursiver Aufruf
     *      webfrontItem ist das Ergebnis von anzahlitems->tabs,  dh config ist hier keine mehr, das war die übergeordnete Ebene 
     *      alle items durchgehen, wenn anzahlitems->config rekursive nocheinmal aufrufen
     */
    private function analyzeStructureRecursive($webfrontItem, $ident="")
        {
        // $webfrontItem ist schon ohne übergeordneter Config, nur tabs
            foreach ($webfrontItem as $Name => $webfront_group)
                {
                switch ($Name)
                    {
                    case "ORDER":               //used for the upper level, unclear when
                    case "STYLE":
                    case "@CONFIG":
                    case "CONFIG":
                        echo $ident."      Warning, should be no longer here : ".json_encode($webfront_group)."\n";    
                        break;
                    case "Auswertung":
                    case "Nachrichten":
                    default:
                        $infoInside=$this->anzahlItems($webfront_group);	
                        $webfrontItemInside=$infoInside->tabs;
                        $type=false;
                        if (sizeof($infoInside->config)>0) // config kann auch nur ORDER sein
                            {
                            if (isset($infoInside->config["type"])) $type=$infoInside->config["type"];
                            }
                        if ($type)
                            {
                            echo $ident."    Subtab:    ".$Name."  Config ".json_encode($infoInside->config)."\n"; 
                            $this->analyzeStructureRecursive($webfrontItemInside,$ident."   ");
                            }
                        else
                            {
                            echo $ident."    Gruppe:    ".$Name."  \n"; 
                            foreach($webfrontItemInside as $OID => $entry)
                                {    
                                if (is_numeric($OID))
                                    {
                                    echo $ident."        Register:  ".$OID;
                                    if (isset($entry["NAME"])) echo str_pad("/".$entry["NAME"],35);
                                    if (isset($entry["PANE"])) echo "Pane : ".$entry["PANE"]; 
                                    echo "\n";
                                    }
                                //else echo $ident."Wrong formatting, expecting numeric value or there is Configuration item for pane\n";
                                }
                            }
                        break;
                    }
                }
   
        }

    /* WfcHandling::easySetupWebfront
     *
     * Vorsicht mit EmptyCategory true und Category Path, wenn der Path falsch übergeben wird, wird trotzdem das Verzeichnis leer geräumt 
     *
     * easySetupWebfront                    Aufnahme der Aufgabenstellung, Analyse
     *      setupWebfront                   Einfache Weitergabe an nächste Ebene
     *          setupWebfrontEntry          Abarbeitend er unterschiedlichen Darstellungsformen
     *              createSplitPane         Ein Splipane dazwischen schieben, funktioniert einigermassen rekursiv
     *                  createGroupLinks    formatiertes Ausgeben der Variablen, in verschiedenen Ebenen aufgerufen
     *              createLinks             Links erstellen, einfachere Variante für vordefienierte Strukturen
     *
     * Beispiel alternative Struktur ohne Nachrichtenspeicher
     *   Konnex zu unten ist Tab AmazonEcho, SubTab Auswertung oder Nachrichten, Gruppe ? 
     *
        Tab Energiemessung
            Subtab:    Summe
                Gruppe:  Wohnung-LBG70
                    Register:  46646/Wirkenergie
                    Register:  35207/Wirkleistung
            Subtab:    Homematic
                Gruppe:  Arbeitszimmer
                    Register:  27977/Wirkenergie
                    Register:  29750/Wirkleistung
            Subtab:    Zusammenfassung
                Gruppe:  Energievorschub der letzten Tage
                    Register:  13234/Zaehlervariablen
     *
     *
     * Verwendung in Amis, Autosteuerung, CustomComponent, Guthabensteuerung
     *
     * instanz from scope, liest und schreibt automatisch
     *
     * Aufbau einer Webfront Seite, es wird immer mitgegeben ob es sich um einen Administrator, User etc, handelt, es wird der richtigte Teil des WebfrontConfigID übergeben 
     * ruft setupWebfrontEntry mit der richtigen Webfront ConfigID und dem Namen des Webfronts (Administrator/User)
     * wird mittlerweile in Sprachsteuerung_Installation und customcomponent_installation verwendet
     *
     * Parametrierung ist in $webfront_links
     * wenn es nur einen ersten Key gibt, dann
     * Keys in Auswertung und wenn gewünscht Nachrichten strukturiert
     *
	$webfront_links=array(
		"AmazonEcho" => array(
			"Auswertung" => array(
				$ButtonID => array(
						"NAME"				=> "Test",
						"ORDER"				=> 20,
						"ADMINISTRATOR" 	=> true,
						"USER"				=> false,
						"MOBILE"			=> false,
							),	   
    					),
			"Nachrichten" => array(
				$Nachricht_inputID => array(
						"NAME"				=> "Nachrichten",
						"ORDER"				=> 10,
						"ADMINISTRATOR" 	=> true,
						"USER"				=> false,
						"MOBILE"			=> false,
							),
						),					
					),	
				);      
     *
     * Dieser Teil der function übernimmt die Fehlerabfragen und ermittelt anhand der Struktur des Arrays ob 
     * TabPaneItem oder TabPaneParent übergben wird 
     * in der obigen Konfiguration wird TabPaneParent mit AmazonEcho an setupWebfront und dann gleich an setupWebfrontEntry übergeben
     * wenn auch Nachrichten angelegt wird gibt es einen Splitscreen
     *
	$webfront_links=array(
		"SystemStatus" => array(
            ),
        "@CONFIG" => array(
            ),
				);     
     *
     * Allgemeinere Form der Konfiguration, es wird ein TabPane übergeben, wenn ein CONFIG enthalten istz kommt es darauf an was angelegt wiird
     *
     * erster Parameter ist configWF, die WebfrontConfig wird auch als class config gespeichert
     *      TabPaneParent       wenn nur ein key übergeben wird erfolgt die Installation im Parent, allerdings nicht in roottp
     *      TabPaneItem         wenn mehrere Keys übergeben werden, dazu zählt auch schon @CONFIG
     *      Enabled             darf nicht false sein
     *      Path                muss vorhandens sein
     * zweiter Parameter sind die Webfront Links, details siehe oben
     * dritter Parameter ist entweder der User Administrator, User etc. oder ein array:
     *      Scope               Administrator, User, etc.
     *      EmptyCategory       default is true
     *      Active              true execute or false testdrive only
     *
     * verwendet in
     *      Amis                (2x)
     *      Autosteuerung       (2x)
     *      CustomComponent     (3x)
     *      EvaluateHardware    (5x)
     *      Guthabensteuerung
     *      OperationCenter
     *      Sprachsteuerung
     *
     */

    public function easySetupWebfront($configWF,$webfront_links, $config, $debug=false)
        {
        $active=true;           // false for debugging purposes, true to execute
        $status=false;
        $this->internalConfig=array();
        if (is_array($config)===false)
            {
            $scope=$config;
            $config=array();
            $config["Scope"]=$scope;
            }
        configFileParser($config,$this->internalConfig,["scope","Scope","SCOPE",],"Scope","Administrator");
        configFileParser($config,$this->internalConfig,["emptycategory","EmptyCategory","Emptycategory","EMPTYCATEGORY",],"EmptyCategory",false);           // es können mehrere TabPanes in dieser Kategorie sein
        configFileParser($config,$this->internalConfig,["emptytabcategory","EmptyTabCategory","Emptytabcategory","EMPTYTABCATEGORY",],"EmptyTabCategory",true);           // das ist die Kategorie des Tabpanes, daher true
        configFileParser($config,$this->internalConfig,["emptytabpanes","EmptyTabPanes","Emptytabpanes","EMPTYTABPANES",],"EmptyTabPanes",true);           // das ist die Kategorie des Tabpanes, daher true
        configFileParser($config,$this->internalConfig,["active","Active","ACTIVE",],"Active",true);           // bei false werden keine WFC Panes erstellt, nur Analyse
        $scope=$this->internalConfig["Scope"];
        $empty=$this->internalConfig["EmptyCategory"];    
        $active=$this->internalConfig["Active"];    
        $WebfrontConfigID = $this->get_WebfrontConfigID();   
        if (isset($WebfrontConfigID[$scope])) $this->read_WebfrontConfig($WebfrontConfigID[$scope]);           // instanz from scope, liest und schreibt automatisch
        else return(false);
 
        $ipsOps = new ipsOps();
        $this->configWF=$configWF;                                              /* mitnehmen in die anderen Routinen */
        //if ($debug)                             // check, analyze Config
            {
            echo "easySetupWebfront für Scope \"$scope\" aufgerufen. Zusatzparameter Active ".($active?"Yes":"No")." Empty ".($empty?"Yes":"No").".\n";
            if ($debug>2) { echo "Internal Config : "; print_R($this->internalConfig); }
            $this->analyseStructure($webfront_links,$debug);
            }
        if ( !((isset($configWF["Enabled"])) && ($this->configWF["Enabled"]==false)) )   
            {
            if ( (isset($this->configWF["Path"])) )
                {
                $categoryId_WebFront         = CreateCategoryPath($this->configWF["Path"]);        
                if ($debug) 
                    {
                    echo "Webfront für ".IPS_GetName($categoryId_WebFront)." ($categoryId_WebFront) Kategorie im Pfad ".$this->configWF["Path"]." erstellen.\n";
                    if ($active && $empty) echo "Kategorie $categoryId_WebFront (".$ipsOps->path($categoryId_WebFront).") Inhalt loeschen und verstecken. Es dürfen keine Unterkategorien enthalten sein, sonst nicht erfolgreich.\n";  
                    }            
                if ($active && $empty) 
                    {
                    echo "Empty Category config[EmptyCategory]: $categoryId_WebFront ".$ipsOps->path($categoryId_WebFront)."\n";
                    $status=@EmptyCategory($categoryId_WebFront);
                    }
                if (($debug)  && ($status)) echo "   -> erfolgreich.\n";  
		        IPS_SetHidden($categoryId_WebFront, true); //Objekt verstecken
                if ($this->configWF["TabPaneParent"] != "roottp") 
                    {
                    //echo "here ".$this->configWF["TabPaneParent"]."\n";
                    if ( $this->exists_WFCItem($this->configWF["TabPaneParent"],false,false) )               // true mit Debug
                        {   
                        //echo "WFCItem ".$this->configWF["TabPaneParent"]." existiert\n";                  
                        //print_R($webfront_links);
                        if (sizeof($webfront_links)==1)                 // Unterscheidung ob TabPaneParent oder TabPaneItem genommen wird
                            {
                            if ($debug>1) echo "Installation im ".$this->configWF["TabPaneParent"].", nur ein Key ".array_key_first($webfront_links).":\n";
                            $this->setupWebfront($webfront_links,$this->configWF["TabPaneParent"],$categoryId_WebFront, $scope, $debug);
                            $this->write_WebfrontConfig($WebfrontConfigID[$scope]);
                            echo "easySetupWebfront, write_WebfrontConfig for ".$WebfrontConfigID[$scope]." completed.\n";
                            }
                        elseif (sizeof($webfront_links)>1) 
                            {
                            if ($debug) 
                                {
                                echo "Installation im \"".$this->configWF["TabPaneItem"]."|".$this->configWF["TabPaneParent"]."\" mit Tabs : ";
                                foreach ($webfront_links as $key => $entry) { if ( ($key !== "CONFIG") && ($key !== "@CONFIG") ) echo "$key  "; }
                                echo "\n";
                                }
                            $this->setupWebfront($webfront_links,$this->configWF["TabPaneItem"],$categoryId_WebFront, $scope, $debug);
                            $this->write_WebfrontConfig($WebfrontConfigID[$scope]);
                            echo "easySetupWebfront, write_WebfrontConfig for ".$WebfrontConfigID[$scope]." completed.\n";
                            }
                        else echo "easySetupWebfront: Fehler, Webfront Konfiguration für Darstellung der Daten leer.\n"; 
                        }
                    else 
                        {
                        echo "easySetupWebfront: Fehler, Webfront ".$this->configID." with TabPaneParent ".$this->configWF["TabPaneParent"]." nicht vorhanden.\n";  
                        $wfc=$this->read_wfc();                 // false interne Datenbank für Config nehmen, nur die Struktur auslesen, ich brauch alle Namen, den nur so funktionieren die Filter, Keys zum löschen
                        if (is_array($wfc))
                            {
                            foreach ($wfc as $index => $entry)                              // Index ist User, Administrator
                                {
                                echo "\n------$index:\n";
                                $this->print_wfc($wfc[$index]);
                                }
                            }              
                        }
                    }
                else echo "easySetupWebfront: Fehler, Webfront TabPaneParent roottp nicht erlaubt.\n";
                }
            else echo "easySetupWebfront: Fehler, kein Pfad für die Kategorie in der die Daten oder diel Links gespeichert werden angegeben.\n"; 
            }
        else 
            {
            echo "easySetupWebfront: Fehler, keine weitere Bearbeitung. Webfront $scope not enabled. Config ";
            print_r($this->configWF);
            }
        }                           // ende function

    /* WfcHandling::setupWebfront
     *
     * Verwendung intern und von sprachsteuerung Install
     * Aufbau einer Webfront Seite, Aufruf erfolgt von easysetupwebfront
     * ruft selbst setupWebfrontEntry auf, macht nur kurzen Plausi check
     *
     */
    public function setupWebfront($webfront_links,$WFC10_TabPaneItem,$categoryId_WebFront,$scope, $debug=false)
        {
        $active=true;            
		if ( isset($this->WebfrontConfigID[$scope]) )
			{
	        if ($debug) echo "setupWebfront: mit Parameter aus array in ".$WFC10_TabPaneItem." mit der Katgeorie ".IPS_GetName($categoryId_WebFront)." ($categoryId_WebFront) im Parent ".$this->configWF["TabPaneParent"]." für den Webfront Configurator ".$scope."\n";
            $this->setupWebfrontEntry($webfront_links,$WFC10_TabPaneItem,$categoryId_WebFront, $scope, $debug);
            }
		else
			{	
			if ($debug) echo "Webfront ConfiguratorID unbekannt.\n";
			}
		}

    /* WfcHandling::setupWebfrontEntry, intern
     * Verschiedene Type der Webfront Erstellung:
     *  Typ 1       CONFIG,STYLE,ORDER als zusaetzliche Kategprien erlaubt, @CONFIG nicht
     *  Typ 1.1     Kategorie Auswertung oder Nachrichten vorhanden. Nur ein Pane erstellen, CreateWFCItemCategory
     *  Typ 1.2     Kategorie Auswertung und/oder Nachrichten vorhanden, und insgesamt zwei Kategprien, SplitPane, createSplitPane
     *  Typ 1.n     nicht implementiert
     *
     *  Typ 2       Kategorie Auswertung oder Nachrichten nicht als Key vorhanden, @CONFIG erlaubt, wird mitgezählt !!
     *  Typ 2.1
     *  Typ 2.2     Kategorie Auswertung in array mit key $Name vorhanden oder Config ohne parameter vorhanden, SplitPane, createSplitPane
     *
     * anders probieren, nicht den scope übergeben, kann private auch sein, wird nur intern von setupWebfront verwendet 
     *
     * Parametrierung ist in $webfront_links
     * erwartet sich einen Index/key mit Auswertung, entweder in der ersten Ebene oder in der zweiten
     *      wenn nur ein Index wird die Kategorie angelegt und mit createLinks die Variablen Links angelegt
     *      wenn mehrere Indexe gibt, wird createSplitPane aufgerufen und dort alles erstellt
     *
     * im Detail noch einmal:
     *  wenn es nur einen ersten Key gibt der nicht Auswertung oder Nachrichten heisst, dann wird createSplitPane aufgerufen und dort alles erstellt
     *  wenn es nur einen ersten Key gibt der Auswertung heisst wird CreateCategoy aufgerufen und es werden die Links gleich hier erstellt
     *  wenn nur Nachrichten scheitert die Routine, wenn weder Auswertung noch Nachrichten dann werden SubTabs angelegt
     *  wenn es mehrere Keys gibt, wovon einer Auswertung oder Nachrichten heisst, dann wird createSplitPane aufgerufen und dort alles erstellt
     *
     * Die neue Implementierung geht dann so: es gibt keinen Key mit Auswertung oder Nachrichten, aber einen oder mehrere keys
     *  für jeden Key wird eine Kategorie erstellt, es gibt Zusatzinformationen unter dem Key, mit dem Subkey
     *      ORDER   es wird die order angepasst
     *      CONFIG  set von Konfigurationsdaten, der subkey muss nicht mehr Auswertung oder Nachrichten heissen, es werden ein oder zwei Tabs erstellt
     *      STYLE   andere Bearbeitung, es muss nur der key da sein
     *  dann ist wieder entscheidend wieviele sub keys vorhanden sind oder ob eine config vorliegt
     *
     *  $webfront_links = array (
     *               "stationKey" => array (            Netatmo
     *                          )
     *                        )
     *
     *  $webfront_links = array (
     *               "Auswertung" => array (            
     *                          )
     *               "Nachrichten" => array (            optional, da wird halt ein Splitpane erstellt, sonst nur ein Pane
     *                          )
     *                        )
     */

    public function setupWebfrontEntry($webfront_links,$WFC10_TabPaneItem,$categoryId_WebFrontAdministrator, $scope, $debug=false)
        {
        $ipsOps = new ipsOps();            
        $active=$this->internalConfig["Active"];                       // false for debugging purposes, true to execute
        $status=false;
        echo "setupWebfrontEntry aufgerufen für Webfrontitem $WFC10_TabPaneItem \n";
        $info   = $this->anzahlItems($webfront_links);
        if ($debug>1) echo "--------------------------\nsetupWebfrontEntry, Anzahl Gruppen gefunden : ".$info->count."\n";
    	if (isset($this->configWF["TabPaneOrder"])) $order=$this->configWF["TabPaneOrder"];
        else $order=10; 
        //if ( (array_key_exists("Auswertung",$webfront_links)) || (array_key_exists("Nachrichten",$webfront_links)) )            // Index für Item oder SplitPane bereits in der ersten Ebene
        if ($info->auswnach)         // setupWebfrontEntry Typ 1
            {
            //$count=getConfig;
            $tabItem="Default";                
            if ($info->count==1)      // kein SplitPane notwendig
                {
                if ($debug) echo "setupWebfrontEntry Typ 1.1, Kategorie Auswertung oder Nachrichten vorhanden. Nur ein Pane erstellen.\n";
                if ($active)
                    {
                    $this->CreateWFCItemCategory  ($tabItem, $WFC10_TabPaneItem,  $order, $tabItem, '', $categoryId_WebFrontTab   /*BaseId*/, 'false' /*BarBottomVisible*/);   
                    $this->createLinks($webfront_group,$scope,$categoryId_WebFrontTab);     // FALSCH !!!
                    }
                }
            else
                {
        	    /* Kein Name für den Pane definiert */
	    		//echo "Webfront ".$WFC10_ConfigId." erzeugt TabItem :".$tabItem." in ".$WFC10_TabPaneItem."\n";    
    		    if ($debug) echo "setupWebfrontEntry Typ 1.2, Kategorie Auswertung und/oder Nachrichten vorhanden, und insgesamt zwei Kategorien, SplitPane erzeugt TabItem \"".$WFC10_TabPaneItem."Item\" in \"".$WFC10_TabPaneItem."\" mit Namen $tabItem.\n";
    	        if ($active) $this->createSplitPane($webfront_links,$tabItem,$WFC10_TabPaneItem."Item",$WFC10_TabPaneItem,$categoryId_WebFrontAdministrator,$scope);
        	    }
            }
        else                // setupWebfrontEntry Typ 2 & 3
            {
            if ($debug) 
                {
                echo "setupWebfrontEntry Typ 2/3, Kategorie Auswertung oder Nachrichten nicht als Key vorhanden. Untergruppen bilden mit den folgenden Tabs : ";
                foreach ($info->tabs as $key => $entry) echo "$key  ";
                echo "\n";                
                }
            //if (sizeof($webfront_links)==1) 
            $webfrontItems=$info->tabs;             // ohne Config keys
            foreach ($webfrontItems as $Name => $webfront_group)
                {
                $infoGroup   = $this->anzahlItems($webfront_group);                         // ist eine stdclass, count und tab
                $onePane=true;                                                              // wenn count == 1 und onePane immer noch true
                if (($Name=="CONFIG") || ($Name=="@CONFIG"))
                    {
                    echo "Config erkannt neben Tabname. ignorieren. Config muss untergeordnet sein.\n";         // hier könnte noch eine Erweiterungsmöglichkeit bestehen
                    }
                else    
                    {
                    // Konfigurationslemente aus der Webfront Gruppe rausbringen
                    if ($debug>1) echo "    Subtab:    ".$Name."  Config ".json_encode($infoGroup->config)." before evaluation\n";  
                    $config = $infoGroup->config;                   
                    // config shall include WFCSplitpane
                    //echo "      Subtab:    ".$Name." , evaluated Config ".json_encode($config)."\n";
                    if (is_array($config)) $onePane=false;
                    //if ( (is_array($config)) && (in_array("WFCSplitPanel",$config)) ) $onePane=false;    
                    //else $config=false;
                    echo "      Subtab:    ".$Name." , evaluated Config ".json_encode($config).",   onePane  ".($onePane?"Yes":"No")."\n";
                    if (isset($infoGroup->config->order)) $order = $infoGroup->config->order;
                    else
                        {
                        if ($order>200) $order=10;          // irgendwie zurück setzen, es gibt kein default
                        else $order += 10;   
                        }
                    if (isset($infoGroup->config->style)) $style=true;
                    else $style=false;

                    /* Das erste Arrayfeld bestimmt die Tabs in denen jeweils ein linkes und rechtes Feld erstellt werden: Bewegung, Feuchtigkeit etc.
                    * Der Name für die Felder wird selbst erfunden.
                    */

                    if ($debug) echo "       ***erstelle Kategorie \"".$Name."\" in ".$categoryId_WebFrontAdministrator.", Info Path (".IPS_GetName($categoryId_WebFrontAdministrator)."/".IPS_GetName(IPS_GetParent($categoryId_WebFrontAdministrator)).").\n";
                    $categoryId_WebFrontTab         = CreateCategory($Name,$categoryId_WebFrontAdministrator, $order);
                    if ($this->internalConfig["EmptyTabCategory"])
                        {
                        echo "      Create and Empty TabCategory [EmptyTabCategory]: $categoryId_WebFrontTab ".$ipsOps->path($categoryId_WebFrontTab)."\n";
                        $status = @EmptyCategory($categoryId_WebFrontTab);   
                        }
                    if ($debug) 
                        {
                        echo "      Kategorien erstellt, Main install for ".$Name." : ".$categoryId_WebFrontTab." in ".$categoryId_WebFrontAdministrator." Kategorie Inhalt geloescht.\n";
                        if ($status===false) echo "       Info über Fehler von Function EmptyCategory: Kategorie $Name nicht vollständig gelöscht.\n";
                        }
                    $tabItem = $WFC10_TabPaneItem.$Name;				/* Netten eindeutigen Namen berechnen */
                    if ($this->internalConfig["EmptyTabPanes"])
                        {
                        echo "     Delete TabPanes [EmptyTabPanes] : starting with $tabItem.\n";
                        $this->deletePane($tabItem);              /* Spuren von vormals beseitigen */
                        $WebfrontConfigID = $this->get_WebfrontConfigID(); 
                        $this->write_WebfrontConfig($WebfrontConfigID[$scope]);
                        }
                    $this->paneConfig=$config;
                    if (($config !==false) && $debug) echo "Configuration detected in Tab $Name: ".json_encode($config)."\n";
                    // Auswertung oder Nachrichten können jetzt eis drunter sein, oder config erkannt, wir haben jetzt einen Namen array key
                    if ( ($config !==false ) || (array_key_exists("Auswertung",$webfront_group)) || (array_key_exists("Nachrichten",$webfront_group)) )            // Index für Item oder SplitPane bereits in der ersten Ebene
                        {
                        // drei Varianten abhängig von config
                        if ( (($onePane) && ($infoGroup->count==1) ) || ((isset($config["type"])) && ($config["type"]=="link") ))     // kein SplitPane notwendig
                            {
                            if ($debug) echo "setupWebfrontEntry Typ 2.1, Kategorie Auswertung in $Name vorhanden oder Config für link level. Nur ein Pane erstellen. Active $active\n";
                            if ($active)
                                {
                                $configproc=array();
                                ConfigFileParser($config,$configproc,["name","Name","NAME"],"name",$Name);
                                ConfigFileParser($config,$configproc,["icon","Icon","ICON"],"icon","");
                                //print_r($configproc);
                                //CreateWFCItemCategory ($ItemId, $ParentId, $Position, $Title, $Icon="", $BaseId /*ID of Category*/, $BarBottomVisible='true' /*'true' or 'false'*/, $BarColums=9, $BarSteps=5, $PercentageSlider='true' /*'true' or 'false'*/ )
                                echo "CreateWFCItemCategory   ($tabItem, $WFC10_TabPaneItem,  $order, ".$configproc["name"].", ,$categoryId_WebFrontTab)\n";    
                                $this->CreateWFCItemCategory  ($tabItem, $WFC10_TabPaneItem,  $order, $configproc["name"], $configproc["icon"], $categoryId_WebFrontTab   /*BaseId*/, 'false' /*BarBottomVisible*/);   
                                if ($config !==false ) $this->createLinks($webfront_group,$scope,$categoryId_WebFrontTab,false,$debug);
                                else $this->createGroupLinks($webfront_group,$scope,$categoryId_WebFrontTab,false,$debug);
                                }
                            }
                        elseif ( (isset($config["type"])) && ($config["type"]=="pane") )
                            {
                            if ($debug) 
                                {
                                echo "setupWebfrontEntry Typ 3.n no Split Pane, but several panes : ";
                                foreach ($infoGroup->tabs as $SubName => $webfront_subgroup) echo "$SubName, ";
                                echo "\n";
                                }
                            foreach ($infoGroup->tabs as $SubName => $webfront_subgroup)
                                {                    
                                /* noch eine Zwischenebene an Tabs einführen */
                                if ($active) 
                                    {
                                    if (isset($webfront_subgroup["CONFIG"])) $subconfig=$webfront_subgroup["CONFIG"];
                                    else $subconfig=array();
                                    if ($debug) 
                                        {
                                        echo "\n         erstelle Sub Kategorie ".$SubName." in $categoryId_WebFrontTab. Subtab Konfiguration ".json_encode($config)." ";                                
                                        echo "Item Konfiguration ".json_encode($subconfig)."  Pane Config ".json_encode($this->paneConfig);
                                        echo "\n";
                                        }
                                    if (isset($subconfig["name"])===false) $subconfig["name"]="";
                                    if (isset($subconfig["icon"])===false) $subconfig["icon"]="";
                                    $categoryId_WebFrontSubTab         = CreateCategory($SubName,$categoryId_WebFrontTab, 10);
                                    if ($this->internalConfig["EmptyTabCategory"])
                                        {
                                        echo "     Create and Empty TabCategory [EmptyTabCategory]: $categoryId_WebFrontSubTab ".$ipsOps->path($categoryId_WebFrontSubTab)."\n";
                                        $status = @EmptyCategory($categoryId_WebFrontSubTab);  
                                        } 
                                    //if ($debug) echo "Kategorien erstellt, Sub install for ".$SubName." : ".$categoryId_WebFrontSubTab." in ".$categoryId_WebFrontTab." Kategorie Inhalt geloescht.\n";

                                    $tabSubItem = $WFC10_TabPaneItem.$Name.$SubName;				/* Netten eindeutigen Namen berechnen */
                                    $this->deletePane($tabSubItem);              /* Spuren von vormals beseitigen */

                                    if ($debug) echo "   ***Tabpane ".$tabItem." erzeugen in ".$WFC10_TabPaneItem.". Der Name im Titel ist $Name.\n";
                                    //$this->CreateWFCItemTabPane($tabItem, $WFC10_TabPaneItem,  $order, $Name, "");    /* macht den Notenschlüssel in die oberste Leiste, oder in der zweiten Zeile den Subtab Namen */
                                    $this->CreateWFCItemCategory  ($tabItem.$SubName,   $WFC10_TabPaneItem,   10, $subconfig["name"], $subconfig["icon"], $categoryId_WebFrontSubTab   /*BaseId*/, 'false' /*BarBottomVisible*/);
                                    $this->createLinks($webfront_subgroup,$scope,$categoryId_WebFrontSubTab,false,$debug);
                                    //$this->createSplitPane($webfront_subgroup,$SubName,$tabSubItem,$tabItem,$categoryId_WebFrontSubTab,"Administrator",$debug);    
                                    }
                                }
                            }
                        else    // config ist leer, weder type, pane in config vorhanden, onepane hat nicht angeschlagen, übernimmt $tabItem
                            {                        
                            if ($debug) echo "setupWebfrontEntry Typ 2.2, Kategorie Auswertung in $Name vorhanden oder Config, SplitPane erzeugt TabItem :".$tabItem." in ".$WFC10_TabPaneItem." mit Namen $Name\n";
                            $this->configWF["TabPaneOrder"]=$order;     // neue Anordnung des SplitPane, etwas komplizierte Parameter Übergabe
                            if ($active) $this->createSplitPane($webfront_group,$Name,$tabItem,$WFC10_TabPaneItem,$categoryId_WebFrontTab,"Administrator",$debug);
                            }
                        }
                    elseif ($style)     // einfache Darstellung von Variablen
                        {
                        if ($debug) echo "\n  **** new Style Visualization in ".$categoryId_WebFrontTab.".\n";
                        foreach ($webfront_group as $SubName => $webfront_subgroup)
                            { 
                            if ( ($active) && (strtoupper($SubName) !== "CONFIG") )
                                {
                                if ($debug) echo "\n         erstelle Sub Kategorie ".$SubName." in $categoryId_WebFrontTab.\n";
                                $categoryId_WebFrontSubTab         = CreateCategory($SubName,$categoryId_WebFrontTab, 10);
                                if ($this->internalConfig["EmptyTabCategory"])
                                    {                                
                                    echo "     Create and Empty TabCategory [EmptyTabCategory]: $categoryId_WebFrontSubTab ".$ipsOps->path($categoryId_WebFrontSubTab)."\n";
                                    $status = @EmptyCategory($categoryId_WebFrontSubTab); 
                                    }  
                                //if ($debug) echo "Kategorien erstellt, Sub install for ".$SubName." : ".$categoryId_WebFrontSubTab." in ".$categoryId_WebFrontTab." Kategorie Inhalt geloescht.\n";

                                $tabSubItem = $WFC10_TabPaneItem.$Name.$SubName;				/* Netten eindeutigen Namen berechnen */
                                $this->deletePane($tabSubItem);              /* Spuren von vormals beseitigen */

                                if ($debug) echo "   ***Tabpane ".$tabItem." erzeugen in ".$WFC10_TabPaneItem.". Der Name im Titel ist $Name.\n";
                                $this->CreateWFCItemTabPane($tabItem, $WFC10_TabPaneItem,  $order, $Name, "");    /* macht den Notenschlüssel in die oberste Leiste, oder in der zweiten Zeile den Subtab Namen */

                                $this->createSplitPane($webfront_subgroup,$SubName,$tabSubItem,$tabItem,$categoryId_WebFrontSubTab,"Administrator",$debug);    
                                }
                            }                    
                        }            
                    else                // noch mehr Subgruppen, es gibt keine Auswertung/Nachrichten Tabs
                        {
                        $info=$this->anzahlItems($webfront_group);
                        if (sizeof($info->config)>0) $paneConfig=$info->config;
                        if ($debug) echo "setupWebfrontEntry Typ 3, keine Kategorie Auswertung in $Name vorhanden oder Config definiert, erstelle eine Sub Kategorie. Config ".json_encode($paneConfig)."\n";
                        if ( (isset($paneConfig["type"])) && ($paneConfig["type"]=="SplitPane") )
                             {
                             print_r($info->tabs);   
                             if ($debug) echo "   ***SplitPane erzeugt TabItem :".$tabItem." in ".$WFC10_TabPaneItem."\n"; 
                             $this->createSplitPane($webfront_group,$Name,$tabItem,$WFC10_TabPaneItem,$categoryId_WebFrontTab,"Administrator",$debug);    
                             }
                        else 
                            {
                            if ($active) $this->CreateWFCItemTabPane($tabItem, $WFC10_TabPaneItem,  $order, $Name, "");    /* macht den Notenschlüssel in die oberste Leiste, oder in der zweiten Zeile den Subtab Namen */
                            foreach ($info->tabs as $SubName => $webfront_subgroup)
                                {                    
                                /* noch eine Zwischenebene an Tabs einführen */
                                $type=false;
                                $infoinside=$this->anzahlItems($webfront_subgroup);
                                if (sizeof($infoinside->config)>0) 
                                    {
                                    foreach ($infoinside->config as $itemname => $value)
                                        {
                                        if ($itemname=="type") $type=strtoupper($value);
                                        }                                     
                                    if ($debug) echo "******erstelle Sub Kategorie ".$SubName." in ".$categoryId_WebFrontTab." Config ".json_encode($infoinside->config)."\n";
                                    }
                                elseif ($debug) echo "******erstelle Sub Kategorie ".$SubName." in ".$categoryId_WebFrontTab.".\n";

                                    {
                                    $categoryId_WebFrontSubTab         = CreateCategory($SubName,$categoryId_WebFrontTab, 10);
                                    if ($this->internalConfig["EmptyTabCategory"])
                                        {                                    
                                        echo "     Create and Empty TabCategory [EmptyTabCategory]: $categoryId_WebFrontSubTab ".$ipsOps->path($categoryId_WebFrontSubTab)."\n";
                                        $status = @EmptyCategory($categoryId_WebFrontSubTab); 
                                        if ($debug) echo "         Kategorien erstellt, Sub install for ".$SubName." : ".$categoryId_WebFrontSubTab." in ".$categoryId_WebFrontTab." Kategorie Inhalt geloescht.\n";
                                        }  
                                    elseif ($debug) echo "         Kategorien erstellt, Sub install for ".$SubName." : ".$categoryId_WebFrontSubTab." in ".$categoryId_WebFrontTab.".\n";

                                    $tabSubItem = $WFC10_TabPaneItem.$Name.$SubName;				/* Netten eindeutigen Namen berechnen */
                                    $this->deletePane($tabSubItem);              /* Spuren von vormals beseitigen */

                                    if ($type=="SPLITPANE")
                                        {
                                        if ($debug) echo "   ***SplitPane erzeugt TabItem :".$tabSubItem." in ".$tabItem."\n"; 
                                        if ($active) $this->createSplitPane($webfront_subgroup,$SubName,$tabSubItem,$tabItem,$categoryId_WebFrontSubTab,"Administrator",$debug);    
                                        }
                                    elseif ($type=="LINK")          // similar to below
                                        {
                                        if ($debug) echo "   ***Tabpane ".$tabItem." erzeugen in ".$WFC10_TabPaneItem.". Der Name im Titel ist $Name. Type is $type. \n";
                                        if ($active) $this->CreateWFCItemCategory  ($tabSubItem,  $tabItem,   20, '', '', $categoryId_WebFrontSubTab  /*BaseId*/, 'false' /*BarBottomVisible*/);  
                                        $webfront["Show"]=$webfront_group[$SubName];    
                                        if ($active) $this->createGroupLinks($webfront,$scope,$categoryId_WebFrontSubTab,false,$debug);   
                                        }
                                    else
                                        {
                                        if ($debug) echo "   ***Tabpane ".$tabItem." erzeugen in ".$WFC10_TabPaneItem.". Der Name im Titel ist $Name. Type is $type. \n";
                                        if ($active) $this->CreateWFCItemCategory  ($tabSubItem,  $tabItem,   20, '', '', $categoryId_WebFrontSubTab  /*BaseId*/, 'false' /*BarBottomVisible*/);      
                                        //$this->CreateWFCItemTabPane($tabSubItem,$tabItem, $order, $SubName, "");    /* macht den Notenschlüssel in die oberste Leiste, oder in der zweiten Zeile den Subtab Namen */
                                        $webfront["Show"]=$webfront_group[$SubName];
                                        print_r($webfront["Show"]);
                                        if ($active) $this->createGroupLinks($webfront,$scope,$categoryId_WebFrontSubTab,false,$debug);   
                                        }
                                    }
                                }               // ende foreach
                            }
                        }    
                    $order += 10;	
                    }                   // ende korrekter Name für TabPane
                }  // ende foreach
            }       
		}



    /* WfcHandling::createSplitPane
     * Erzeuge ein Splitpane mit Name und den Links die in webfront_group angelegt sind in WFC10_TabPaneItem
     * rekursive Aufrufe werden unterstützt wenn scope als config array benutzt wird.
     *
     * Sonst 
     * Nutzt zusätzlich einen class parameter paneConfig mit width
     *
     * die eigentliche allgemeine Routine, kommt sehr oft jetzt vor, soll sich rekursiv aufrufen lassen
     * 
     * webfront_group wird von anzahlItems analysiert, herauskommen
     *      config, diese wird als config für das splitpane übernommen
     *      width
     *      right
     *      left
     *
     *      CreateWFCItemSplitPane ($tabItem, $WFC10_TabPaneItem,    $order,     $Name,     "", 1 Vertical, $width, 0 Target=Pane1, 0  UsePixel, 'true');
     *          tabitem ist der neue Name innerhalb der Webfront Struktur, 
     *          WFC10_TabPaneItem ist der Parent für das Anlegen des tabitems
     *          Name ist der Title des Splitpanes, 
     *
     */
    private function createSplitPane($webfront_group, $Name, $tabItem, $WFC10_TabPaneItem,$categoryId_WebFrontSubTab,$scope="Administrator", $debug=false)
        {
        if (is_array($scope))           // recursive Mode, no class Variable possible
            {
            ConfigFileParser($scope,$internalconfig,["configWF"],"configWF",$this->configWF);
            ConfigFileParser($scope,$internalconfig,["TabPaneOrder"],"TabPaneOrder",10);


            $order=$internalconfig["TabPaneOrder"];
            }
        else    
            {
            if (isset($this->configWF["TabPaneOrder"])) $order=$this->configWF["TabPaneOrder"];
            else $order=10;
            } 
        $info=$this->anzahlItems($webfront_group);
        if (sizeof($info->config)>0) $paneConfig=$info->config;
        else $paneConfig = $this->paneConfig;
        $width=40; $right=false; $left=false; $type=false;
        $webfrontGroup=$info->tabs;
        foreach ($paneConfig as $itemname => $value)
            {
            if ($itemname=="type") $type=$value;            
            if ($itemname=="width") $width=$value;
            if ($itemname=="left") 
                {
                if (array_key_exists($value,$webfrontGroup)) $left=$value;
                else echo "array key $value not found.\n";
                }
            if ($itemname=="right") 
                {
                if (array_key_exists($value,$webfrontGroup)) $right=$value;
                else echo "array key $value not found.\n";
                }
            }
        if (strtoupper($type) != "SPLITPANE")
            {
            echo "createSplitPane, Warning, wrong Type, $type is not SplitPane. ".json_encode($paneConfig)."\n";
            return(false);
            }
        if ($debug) 
            {
            echo "  =================================\n";
            echo "  createSplitPane mit Name ".$Name." Als Pane ".$tabItem." in ".$WFC10_TabPaneItem." im Konfigurator verwendet Kategorie ".$categoryId_WebFrontSubTab." Config ".json_encode($paneConfig)."\n";
            //herausfinden ob es untergeordnete Splitpanes gibt, mit @CONFIG 
            if ($debug>1) 
                {
                echo "        Config ".json_encode($info->config)."   evaluated ".json_encode($paneConfig)."\n";
                print_R($webfront_group);
                }
            }
        $build=array(); 
        $rightfirst=true;  $isconfig=false;                  // mit right beginnen       
        foreach ($webfrontGroup as $subname => $webfrontItems)
            {        
            $infogroup=$this->anzahlItems($webfrontItems);
            if ($subname==$right) 
                { $build[$subname]="right"; $rightfirst=false; }
            elseif ($subname==$left) 
                { $build[$subname]="left"; }
            elseif ($rightfirst) { $build[$subname]="right"; $rightfirst=false; $right=$subname; }
            else { $build[$subname]="left"; $left=$subname; }
            if ($subname==$right) 
                {
        		$categoryIdRight = CreateCategoryByName($categoryId_WebFrontSubTab, 'Right', 20);
                if ($debug) echo "         SuSubTab   $subname Category right : $categoryIdRight ";
                }
            elseif ($subname==$left) 
                {
        		$categoryIdLeft = CreateCategoryByName($categoryId_WebFrontSubTab, 'Left', 10);
                if ($debug) echo "         SuSubTab   $subname Category left : $categoryIdLeft ";
                }
            else echo "         Warning, SuSubTab   $subname not assigned \n";
            if (sizeof($infogroup->config)>0) 
                {
                if ($debug) echo " Config ".json_encode($infogroup->config);
                $isconfig[$subname]=$infogroup->config;
                }
            if ($debug) echo "\n";
            }

        if ($debug>1) echo "   **** Splitpane mit Namen $WFC10_TabPaneItem erzeugen als $tabItem in Wfc:";
        /* @param integer $WFCId ID des WebFront Konfigurators
            * @param string $ItemId Element Name im Konfigurator Objekt Baum
            * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
            * @param integer $Position Positionswert im Objekt Baum
            * @param string $Title Title
            * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
            * @param integer $Alignment Aufteilung der Container (0=horizontal, 1=vertical)
            * @param integer $Ratio Größe der Container
            * @param integer $RatioTarget Zuordnung der Größenangabe (0=erster Container, 1=zweiter Container)
            * @param integer $RatioType Einheit der Größenangabe (0=Percentage, 1=Pixel)
            * @param string $ShowBorder Zeige Begrenzungs Linie
            */
        
        //CreateWFCItemTabPane   ($WFC10_ConfigId, $WFC10_TabPaneItem, $WFC10_TabPaneParent,  $WFC10_TabPaneOrder, $WFC10_TabPaneName, $WFC10_TabPaneIcon);
        if (isset($paneConfig["order"])) $order=$paneConfig["order"];
        if (isset($paneConfig["title"])) $title=$paneConfig["title"];
        else $title=$Name;
        if (isset($paneConfig["width"])) $width=$paneConfig["width"];
        if (isset($paneConfig["vertical"])) $vertical=$paneConfig["vertical"];
        else $vertical=true;
        if (isset($paneConfig["icon"])) $icon=$paneConfig["icon"];
        else $icon="";


        $this->CreateWFCItemSplitPane ($tabItem, $WFC10_TabPaneItem,    $order,     $title, $icon, $vertical, $width, 0 /*Target=Pane1*/, 0/*UsePixel*/, 'true');
        $webfront=array();
        if ($right)
            {
            echo "Right Category is starting as $right\n";
            if (isset($isconfig[$right]))
                {
                $this->createSplitPane($webfront_group[$right], $right, $tabItem.'_Right', $tabItem,$categoryIdRight,$scope="Administrator", $debug);
                }
            else 
                {
                $this->CreateWFCItemCategory  ($tabItem.'_Right',  $tabItem,   20, '', '', $categoryIdRight  /*BaseId*/, 'false' /*BarBottomVisible*/);      
                $webfront["Show"]=$webfront_group[$right];
                $this->createGroupLinks($webfront,$scope,$categoryIdRight,false,$debug);   
                }      
            }
        else echo "Right Category is missing\n";
        if ($left)
            {
            echo "Left Category is following as $left\n";
            if (isset($isconfig[$left]))
                {
                $this->createSplitPane($webfront_group[$left], $left, $tabItem.'_Left', $tabItem,$categoryIdLeft,$scope="Administrator", $debug);
                }
            else 
                {
                $this->CreateWFCItemCategory  ($tabItem.'_Left',   $tabItem,   10, '', '', $categoryIdLeft   /*BaseId*/, 'false' /*BarBottomVisible*/);
                $webfront["Show"]=$webfront_group[$left];
                $this->createGroupLinks($webfront,$scope,$categoryIdLeft,false,$debug);   
                }
            }
        else echo "Left Category is missing\n";

        //print_r($webfront_group); 
            
        }

    /* WfcHandling::createGroupLinks
     * create formatted links, die eigentliche Routine, speichere die Links, es gibt zwei Kategorien Left und Right, 
     * Übergabestruktur ist immer noch mit group arrays mit Keys und link arrays mit OID (integer value) und entry arrays mit key OID und arrays NAME, ORDER
     * wenn Right default oder false ist wird Right mit Left beschrieben, also sind beide gleich
     * erwartete Struktur:  webfront_groups -> webfront_link
     *
     *     [CONFIG|@CONFIG] => Array  (                                                                 Konfiguration der Tab Gruppe
                    "Right"                 =>
                    "Left"                  =>
                            ),
           [Control] => Array  (                                                                        Subtab Gruppe (webfront_group => group)
                [Read Meter] => Array  (                                                                Link Gruppe (webfront_links => oid)
                     [39677] => Array (
                            [NAME] => ReadMeter ) 
                            [ORDER] =>                                      optional
                            [ADMINISTRATOR]  => true  )                     optional
                [CONFIG|@CONFIG] => Array  (                                                            Konfiguration der Tab Gruppe
                    ),
     *
     * Control ist der SubTab, kann ein TabPane sein oder ein SplitPane, Übergabe erfolgt ab Read Meter, das ist die Gruppe
     * die Config des übergeordneten Tab wird auch ausewertet. Hier besonders left und right
     * die Config des Subtabs wird aber hier eingelesen, daher wichtig.
     * Übergeben wird diese Struktur, der Scope also zB Administrator, zwei oder eine Kategorien
     *
     *      Gruppe sollte Auswertung (rechts) oder Nachrichten (links) heissen, Die linke Gruppe muss nicht automatisch Nachrichten heissen, kann auch etwas anderes sein
     *      Link wird auf die OID mit dem Namen NAME und der Position ORDER angelegt
     *
     * Testdaten
     *      Show -> Grouped -> 1234 -> [NAME,ORDER,ADMINISTRATOR]           nur category left, config bleibt leer
     * 
     */
    private function createGroupLinks($webfront_group,$scope,$categoryIdLeft,$categoryIdRight=false, $debug=false)
        {
        //$debug=true;
        $config=array();
        if ($categoryIdRight==false) 
            {
            $categoryIdRight=$categoryIdLeft;
            if ($debug) echo "    createGroupLinks aufgerufen. Category: $categoryIdLeft ";
            if ($debug>1) echo json_encode($webfront_group);
            if ($debug) echo " \n";
            }
        else 
            {
            if ($debug) echo "    createGroupLinks aufgerufen. Category Left: $categoryIdLeft Right: $categoryIdRight ";
            if ($debug>1) echo json_encode($webfront_group);
            if ($debug) echo " \n";
            }
        $info=$this->anzahlItems($webfront_group);
        echo "           Config Subtab ".json_encode($info->config)."\n";
        print_R($webfront_group);

        /* Konfiguration, wenn übermittelt, berücksichtigen */
        if ( (isset($webfront_group["CONFIG"])) || (isset($webfront_group["@CONFIG"])) ) 
            {
            if (isset($webfront_group["CONFIG"]))$config=$webfront_group["CONFIG"];          // ORDER, RIGHT
            else $config=$webfront_group["@CONFIG"];
            if ($debug) echo "          Config Tab ".json_encode($config)."\n";
            }
        if (isset($config["right"])==false) $config["right"]="AUSWERTUNG";

			foreach ($webfront_group as $Group => $webfront_link)
				{
                if ( ($Group == "CONFIG") || ($Group == "@CONFIG") || ($Group == "STYLE") || ($Group == "ORDER") )       // SplitPane Konfiguration
                    {
                    //echo "Konfiguration für createLinks erkannt: ".json_encode($webfront_link)."\n";   // wird bereits oben abgearbeitet
                    }
                else
                    {
                    if ($debug) echo "     ***** Gruppe : $Group bearbeiten. Zu erstellende Links suchen.\n";
                    foreach ($webfront_link as $OID => $link)
                        {
                        /* Hier erfolgt die Aufteilung auf linkes und rechtes Feld, 
                        * Auswertung kommt nach links und Nachrichten nach rechts
                        */	
                        if (isset($link["NAME"]) === false) { echo "no NAME key in array OID: $OID   > ".json_encode($link)." Overall ".json_encode($webfront_link); }
                        if (!( ($OID=="ORDER") || ($OID=="CONFIG") || ($OID=="@CONFIG")))
                            {
                            if ($debug>1) echo "        createLinks, bearbeite Link ".$Group.".".$link["NAME"]." mit OID : ".$OID."  (".json_encode($link).")\n";
                            // Optional auch einzelne Berechtigungen pro Objekt
                            if ( (($scope=="Administrator") && (((isset($link["ADMINISTRATOR"])) && ($scope=="Administrator") &&  $link["ADMINISTRATOR"]) || ((isset($link["ADMINISTRATOR"])===false)) )) ||
                                        (($scope=="User") && (((isset($link["USER"])) &&  $link["USER"]) || ((isset($link["USER"])===false)) )) || 
                                            (($scope=="Mobile") && (((isset($link["MOBILE"])) &&  $link["MOBILE"]) || ((isset($link["MOBILE"])===false)) ))  )
                                {  
                                if (isset($link["ORDER"])===false) $link["ORDER"]=10;
                                if (isset($link["PANE"])===false) $link["PANE"]=false;
                                elseif ($debug)  echo "         Link Pane definiert \n";
                                if ($debug>1) echo $Group."==".$config["right"]."?\n";
                                //if ( ($Group=="Auswertung") || ($Group==$config["right"]) || ( (isset($link["PANE"])) && ($link["PANE"]) ) )
                                if ( ($Group=="Auswertung") || ($Group==$config["right"])  )
                                    {
                                    //if ($link["PANE"])
                                    if ( (isset($link["PANE"])) && ($link["PANE"]) )
                                        {
                                        $categoryIdGroup  = CreateVariableByName($categoryIdLeft, $Group, 3);   /* 0 Boolean 1 Integer 2 Float 3 String */
                                        if ($debug) echo "       erzeuge Link mit Name ".$link["NAME"]." auf $OID in der linken Category $categoryIdLeft in der Gruppe $categoryIdGroup \n";
                                        CreateLinkByDestination($link["NAME"], $OID,    $categoryIdGroup,  $link["ORDER"]);                                        
                                        }
                                    else
                                        {
                                        
                                        if ($debug) echo "       erzeuge Link mit Name ".$link["NAME"]." auf ".$OID." in der linken Category ".$categoryIdLeft."\n";
                                        CreateLinkByDestination($link["NAME"], $OID,    $categoryIdLeft,  $link["ORDER"]);
                                        }
                                    }
                                else
                                    {
                                    //if ( (isset($link["PANE"])) && ($link["PANE"]==false) )
                                    if ( (isset($link["PANE"])) && ($link["PANE"]) )                //Group Link
                                        {
                                        $categoryIdGroup  = CreateVariableByName($categoryIdRight, $Group, 3);   /* 0 Boolean 1 Integer 2 Float 3 String */
                                        echo "       erzeuge Link mit Name ".$link["NAME"]." auf $OID in der rechten Category $categoryIdLeft in der Gruppe $categoryIdGroup \n";
                                        CreateLinkByDestination($link["NAME"], $OID,    $categoryIdGroup,  $link["ORDER"]);                                        
                                        }
                                    else                                                            // Right link
                                        {
                                        echo "       erzeuge Link mit Name ".$link["NAME"]." auf ".$OID." in der rechten Category ".$categoryIdRight."\n";
                                        CreateLinkByDestination($link["NAME"], $OID,    $categoryIdRight,  $link["ORDER"]);
                                        }
                                    }
                                }
                            }
                        } // ende foreach
                    }                               // CONFIG ausfiltern
                }  // ende foreach  

        }

    /* WfcHandling::createLinks
     *
     */
    private function createLinks($webfront_group,$scope,$categoryIdLeft,$categoryIdRight=false, $debug=false)
        {
        //$debug=true;
        $config=array();
        if ($categoryIdRight==false) $categoryIdRight=$categoryIdLeft;
        if ($debug) echo "    createLinks aufgerufen. Category Left: $categoryIdLeft Right: $categoryIdRight .".json_encode($webfront_group)." \n";

        /* Konfiguration, wenn übermittelt, berücksichtigen */
        if (isset($webfront_group["CONFIG"])) 
            {
            echo "          CONFIG erkannt ".json_encode($webfront_group["CONFIG"])."\n";
            $config=$webfront_group["CONFIG"];          // ORDER, RIGHT
            }
        if (isset($config["right"])==false) $config["right"]="AUSWERTUNG";

			foreach ($webfront_group as $OID => $link)
				{
                if ( ($OID == "CONFIG") || ($OID == "STYLE") || ($OID == "ORDER") )       // SplitPane Konfiguration
                    {
                    //echo "Konfiguration für createLinks erkannt: ".json_encode($webfront_link)."\n";   // wird bereits oben abgearbeitet
                    }
                else
                    {
                    /* Hier erfolgt die Aufteilung auf linkes und rechtes Feld
                    * Auswertung kommt nach links und Nachrichten nach rechts
                    */	
                    if (isset($link["NAME"]) === false) { echo "WebfrontGroup OID: $OID, no NAME in config of Link:   "; print_r($link); }               // fehlererkennung
                    elseif ($OID!="ORDER")
                        {
                        if ($debug) echo "        createLinks, bearbeite Link ".$link["NAME"]." mit OID : ".$OID."  (".json_encode($link).")\n";
                        // Optional auch einzelne Berechtigungen pro Objekt
                        if ( (($scope=="Administrator") && (((isset($link["ADMINISTRATOR"])) && ($scope=="Administrator") &&  $link["ADMINISTRATOR"]) || ((isset($link["ADMINISTRATOR"])===false)) )) ||
                                    (($scope=="User") && (((isset($link["USER"])) &&  $link["USER"]) || ((isset($link["USER"])===false)) )) || 
                                        (($scope=="Mobile") && (((isset($link["MOBILE"])) &&  $link["MOBILE"]) || ((isset($link["MOBILE"])===false)) ))  )
                            {  
                            if (isset($link["ORDER"])===false) $link["ORDER"]=10;
                            if (isset($link["PANE"])===false) $link["PANE"]=false;
                            else echo "         Link Pane definiert \n";
                            if ($debug) echo "       erzeuge Link mit Name ".$link["NAME"]." auf ".$OID." in der linken Category ".$categoryIdLeft."\n";
                            CreateLinkByDestination($link["NAME"], $OID,    $categoryIdLeft,  $link["ORDER"]);
                            }
                        }
                    } // ende foreach
                }                               // CONFIG ausfiltern

        }



    /* WfcHandling::CreateWFCItemRootTabPane
     * Anlegen eines TabPanes im WebFront Konfigurator, Nutzung von IPSInstaller
	 *
	 * Der Befehl legt im WebFront Konfigurator ein TabPane mit dem Element Namen $ItemId an
	 *
	 * @param integer $WFCId ID des WebFront Konfigurators
	 * @param string $ItemId Element Name im Konfigurator Objekt Baum
	 * @param string $ParentId Übergeordneter Element Name im Konfigurator Objekt Baum
	 * @param integer $Position Positionswert im Objekt Baum
	 * @param string $Title Title
	 * @param string $Icon Dateiname des Icons ohne Pfad/Erweiterung
	 *
	 */
	public function CreateWFCItemRootTabPane ($WFCId, $ItemId, $ParentId, $Position, $Title, $Icon) 
        {
		PrepareWFCItemData ($ItemId, $ParentId, $Title);
		$Configuration = "{\"subTitle\":\"$Title\",\"name\":\"$ItemId\",\"subIcon\":\"$Icon\"}";
		CreateWFCItem ($WFCId, $ItemId, $ParentId, $Position, $Title, $Icon, 'TabPane', $Configuration);
	    }

    /* WfcHandling::deletePane
     * does not delete Panes as long there is no write command
     * works on internal config copy now
     */

    public function deletePane($tabItem,$debug=false)
        {
        if ($debug===false) $debug = $this->debug;
        if ( $this->exists_WFCItem($tabItem) )
            {
            if ($debug) echo "deletePane, Webfront Config löscht TabItem : ".$tabItem."\n";
            $this->DeleteWFCItems($tabItem);
            }
        else
            {
            if ($debug) echo "deletePane, Webfront Config TabItem : ".$tabItem." nicht mehr vorhanden.\n";
            }	
        }

    public function deletePanes($tabItem,$debug=false)
        {
        if ($debug===false) $debug = $this->debug;
        if (strlen($tabItem)>8)
            {
            if ($debug) echo "deletePanes, Webfront Config deletes all TabItems beginning with ".$tabItem."\n";
            $this->DeleteWFCItems($tabItem);
            }
        }

    }   // ende class

/******************************************************************
 *
 * Module und Klassendefinitionen
 *
 * __construct	 		speichert bereits alle Libraries und Module in Klassenvariablen ab, braucht dann natürlich etwas Platz
 *
 *   printrLibraries	gibt die gespeicherte Variable für die Library aus
 *   printrModules		gibt die gespeicherte Variable für die Module aus, alle Module für alle Libraries
 *
 *   printLibraries     echo Ausgabe der verfügbaren Bibliotheken, das sind die externen Libraries wie Astronomy
 *   getLibrary         Libraries nach einer bestimmten Needle untersuchen, wenn false alle, nach einer ID nach einem Namen
 *   printModules		Alle Module die einer bestimmten Library zugeordnet sind als echo ausgeben
 *   printInstances		Alle Instanzen die einem bestimmten Modul zugeordnet sind als echo ausgeben
 *   getInstances		Alle Instanzen die einem bestimmten Modul zugeordnet sind als array ausgeben
 *   getDiscovery       Alle installierten Discovery Instanzen nach Typ 5 ausgeben
 *   getModules         Alle Module die einer bestimmten Library, Auswahl nach ID oder Name, zugeordnet sind ausgeben 
 *
 *   addDiscovery       add Discovery Instanzen zu einem array aus einem Array mit Libraries
 *   addConfigurator    add Configurator Instanzen zu einem array aus einem Array mit bestimmten Libraries
 *   addNonDiscovery    ander Konfigurator Instanzen dazugeben
 *
 *   getInstancesByType Alle installierten Instanzen mit einem bestimmten Typ als Array ausgeben
 *   getInstancesByName
 *   getFunctions
 *   getFunctionAsArray
 *   
 *   get_string_between($input,'{','}')		Unterstützungsfunktion um den json_decode zu unterstützen
 *   selectConfiguration
 *
 *   Instanzen haben configurationForm, dieses analysieren
 *
 *   lookforkeyinarray      ConfigurationForm analysieren 
 *   analyseConfigForm   
 *   analyseConfigStructure
 *   findParentsConfigForm
 *   findChildsConfigForm
 *   findAllChildsConfigForm
 *   findAllParentsConfigForm
 *
 *
 ******************************************************************/

class ModuleHandling
	{
	
	private $libraries;	// array mit Liste der Namen und GUIDs von Libraries 
	private $modules;	// array mit Liste der Namen und GUIDs von Modules 
	private $functions;
	private $debug;
    private $ipsOps;       // Hilfestellung
	
    /* verwendet class storage for libraries and modules, mit Indizierter Suche 
     */
	public function __construct($debug=false)
		{
		$this->debug=$debug;
		if ($debug) echo "Alle verfügbaren Bibliotheken mit GUID ausgeben:\n";
		foreach(IPS_GetLibraryList() as $guid)
			{
			$module = IPS_GetLibrary($guid);
			$pair[$module['Name']] = $guid;
			}
		ksort($pair);
		foreach($pair as $key=>$guid)
			{
			$this->libraries[$key]=$guid;
			if ($debug) echo "    ".$key." = ".$guid."\n";
			}
		unset($pair);
		if ($debug) echo "Alle installierten Modulnamen mit GUID ausgeben: \n";
		foreach(IPS_GetModuleList() as $guid)
			{
			$module = IPS_GetModule($guid);
			$pair[$module['ModuleName']] = $guid;
			}
		ksort($pair);
		foreach($pair as $key=>$guid)
			{
			$this->modules[$key]=$guid;
			if ($debug) echo $key." = ".$guid."\n";
			}
        $this->ipsOps=new ipsOps();
		}

    /* abgeleitet von IPS_GetLibraryList(), in construct erstellt
     */
	public function printrLibraries()
		{
		print_r($this->libraries);
		}

    /* abgeleitet von IPS_GetModuleList(), in construct erstellt
     */
	public function printrModules()
		{
		print_r($this->modules);
		}

	/* Alle Libraries als echo ausgeben 
     */
	public function printLibraries()
		{
		echo "Alle verfügbaren Bibliotheken auflisten:\n";		
		foreach($this->libraries as $index => $library)
			{
			//print_r($module);
			echo "   ".str_pad($index,35)."    ".$library."\n";
			}
		}

	/* Libraries nach einer bestimmten Needle untersuchen, wenn
     *  false      alle Libraries als array ausgeben
     *  GUID       Name der Library ausgeben
     *  Name       Name der Library ausgeben
     */
	public function getLibrary($needleID=false, $debug=false)
		{
        if ($debug) echo "getLibrary aufgerufen:\n";
        $result=false;
        if ($needleID!==false)
            {
		    $needleID=trim($needleID);
		    $key=$this->get_string_between($needleID,'{','}');
    		if (strlen($key)==36) 
                {
                if ($debug) echo "Gültige GUID mit ".$key."\n";                    
                foreach($this->libraries as $index => $library)
                    {
                    if ($debug) echo "   ".str_pad($index,35)."    ".$library."\n";
                    if ($library == $needleID) 
                        {
                        $result=$index;
                        }
                    }
                return($result);
                }
            else   
                {
                foreach($this->libraries as $index => $library)
                    {
                    if ($debug) echo "   ".str_pad($index,35)."    ".$library."\n";
                    if ($index == $needleID) 
                        {
                        $result=$index;
                        }
                    }
                return($result);
                }
            }
        else
            {
    		foreach($this->libraries as $index => $library)
	    		{
                if ($debug) echo "   ".str_pad($index,35)."    ".$library."\n";
    			}
            return($this->libraries);
            }
		}

	/* Alle Module die einer bestimmten Library zugeordnet sind ausgeben 
     */
	public function printModules($input)
		{
        $modules = $this->getModules($input);
		/*$input=trim($input);
		$key=$this->get_string_between($input,'{','}');
		if (strlen($key)==36) 
			{
			echo "Gültige GUID mit ".$key."\n";
			$modules=IPS_GetLibraryModules($input);
			}
		else
			{
			// wahrscheinlich keine GUID sondern ein Name eingeben 
			if (isset($this->libraries[$input])==true)
				{
				echo "Library ".$input." mit GUID ".$this->libraries[$input]." hat folgende Module:\n";
				$modules=IPS_GetLibraryModules($this->libraries[$input]);
				}
			else $modules=array();	
			} */
		$pair=array();			
		foreach($modules as $guid)
			{
			$module = IPS_GetModule($guid);
			$pair[$module['ModuleName']]["GUID"] = $guid;
            switch ($module['ModuleType'])
                {
                /*
                    0	Kern Instanz
                    1	I/O Instanz
                    2	Splitter Instanz
                    3	Gerät Instanz
                    4	Konfigurator Instanz
                    5	Discovery Instanz
                    6   
                */
                case 0:
                    $pair[$module['ModuleName']]["Type"] = "Kern";
                    break;
                case 1:
                    $pair[$module['ModuleName']]["Type"] = "I/O";
                    break;
                case 2:
                    $pair[$module['ModuleName']]["Type"] = "Splitter";
                    break;
                case 3:
                    $pair[$module['ModuleName']]["Type"] = "Gerät";
                    break;
                case 4:
                    $pair[$module['ModuleName']]["Type"] = "Konfigurator";
                    break;
                case 5:
                    $pair[$module['ModuleName']]["Type"] = "Discovery";
                    break;
                case 6:
                    $pair[$module['ModuleName']]["Type"] = "Visualization";             // neu hinzugekommen, Webfront
                    break;                    
                default:
                    $pair[$module['ModuleName']]["Type"] = $module['ModuleType'];
                    break;
                }
			}
		if ( sizeof($pair) > 0 ) ksort($pair);
		foreach($pair as $modulName=>$entry)
			{
			echo "     ".str_pad($modulName,30)." = ".str_pad($entry["GUID"],40)."     ".$entry["Type"];
			//if (IPS_ModuleExists($guid)) echo "***************";
			echo "\n";
			}
        return($modules);
		}

	/* Alle Instanzen die einem bestimmten Modul zugeordnet sind als echo ausgeben
     * Ausgabe # OID Name Name-Parent     
     */
	public function printInstances($input)
		{
		$input=trim($input);
		$key=$this->get_string_between($input,'{','}');
		if (strlen($key)==36) 
			{
			echo "Gültige GUID mit ".$key."\n";
			$instances=IPS_GetInstanceListByModuleID($input);
			}
		else
			{
			/* wahrscheinlich keine GUID sondern ein Name eingeben */
			if (isset($this->modules[$input])==true)
				{
				echo "Instanz ".$input." hat GUID :".$this->modules[$input]."\n";
				$instances=IPS_GetInstanceListByModuleID($this->modules[$input]);
				}
			else $instances=array();	
			}		
		foreach ($instances as $ID => $name) echo "     ".str_pad($ID,5).str_pad($name,7).str_pad(IPS_GetName($name),30)."  ".IPS_GetName(IPS_GetParent($name))."\n";
		}

	/* ModuleHandling::getInstances
     * Alle Instanzen die einem bestimmten Modul zugeordnet sind als array ausgeben
     * der Modulname kann auf unterschiedliche Varianten übermittelt werden
     * als Modul Identifier:        {31F53ADE-EC84-55ED-901D-38C5EF0970C4}
     * als Name:
     * wenn empty oder *:           alle installierten Instanzen, egal welches Modul
     */
	public function getInstances($input, $format="OID")
		{
        if (is_array($input))
            {
            $instances=array();
            foreach ($input as $item)
                {
                $result = $this->getInstances($item);           // ruft sich selbst auf
                //print_R($result);   
                $instances = array_merge($instances, $result);
                }
            return($instances);
            }
        //echo "getInstances aufgerufen mit Parameter $input \n"; 
		$input=trim($input);
		$key=$this->get_string_between($input,'{','}');
		if (strlen($key)==36) 
			{
            /* Übergabe einer ModulID */
			if ($this->debug) echo "Anforderung mit Module GUID : ".$key."\n";
			$instances=IPS_GetInstanceListByModuleID($input);
			}
		elseif ( ($input=="") || ($input=="*") )
            {
            //echo "   get all Instances.\n";
            $instances = IPS_GetInstanceList();
            }
        else    
			{
			/* wahrscheinlich keine GUID sondern ein Modulname eingeben */
            //echo "   look for a module with this name $input \n";
			if (isset($this->modules[$input])==true)
				{
				//echo "Objekt Input ".$input." hat GUID :".$this->modules[$input]."\n";
				$instances=IPS_GetInstanceListByModuleID($this->modules[$input]);
				}
			else 
                {
                //$asterix=explode("*",$input);
                //print_r($asterix);
                //echo "Fehler getInstances: Modulname unbekannt.\n";
                $instances=array();	
                }
			}
        if ($format=="OID") return ($instances);
        else
            {
            $result=array();
            foreach ($instances as $instance)    
                {
                $result[IPS_GetName($instance)]=$instance;
                }
            return ($result);
            }
		}

    /* ModuleHandling::getDiscovery
     * Alle installierten Discovery Instanzen nach Typ 5 ausgeben
     *   Homematic
     *
     *   andere müssen manuell mit addNonDiscovery() hinzugefügt werden
     */

	public function getDiscovery($debug=false)
		{
        return ($this->getInstancesByType(5,false,$debug));
        }

    /* ModuleHandling::getModules
     * Alle Module die einer bestimmten Library, Auswahl nach ID oder Name, zugeordnet sind ausgeben 
     */
	public function getModules($input, $debug=false)
		{
		$input=trim($input);
		$key=$this->get_string_between($input,'{','}');
		if (strlen($key)==36) 
			{
			if ($debug) echo "Gültige GUID mit ".$key."\n";
			$modules=IPS_GetLibraryModules($input);
			}
		else
			{
			/* wahrscheinlich keine GUID sondern ein Name eingeben */
			if (isset($this->libraries[$input])==true)
				{
				if ($debug) echo "Library ".$input." mit GUID ".$this->libraries[$input]." hat folgende Module:\n";
				$modules=IPS_GetLibraryModules($this->libraries[$input]);
				}
			else $modules=array();	
			}
        return($modules);
        }

    /* ModuleHandling::addDiscovery
     * add Discovery Instanzen zu einem array aus einem Array mit Libraries
     */
    public function addDiscovery(&$discovery,$libraries,$debug=false)
        {
        if ($debug) echo "addDiscovery, all Libraries and Units with Discovery Modul:\n";
        foreach ($libraries as $library)
            {
            $instances=$this->getInstancesByType(5,["Library"=>$library]);          //mit Debug, Discovery aus library
            if ($debug>1) print_r($instances);
            foreach ($instances as $instance)
                {
                $modName=$instance["ModuleName"];
                $pos=strpos($modName,"Discovery");
                $unitName=trim(substr($modName,0,$pos));
                if ($debug) echo "   ".str_pad($modName,25)."   ".str_pad($library,30)."   $unitName\n";
                $input["ModuleID"]    = $instance["ModuleID"];        
                $input["ModuleName"]  = $modName; 
                $input["UnitName"]    = $unitName; 
                $input["LibraryName"] = $library; 
                $discovery[]=$input; 
                }
            }
        return ($discovery);
        }

    /* ModuleHandling::addConfigurator
     * add Configurator Instanzen zu einem array aus einem Array mit bestimmten Libraries
     * discovery ist der Ausgabewert als array, es werden discovery und Konfigurator Instanzen ermittelt
     * die Libraries für die Konfiguratoren gesucht werden sollen, werden als parameter übergeben
     * in units werden die Ergebnisse gesammelt
     *
     */
    public function addConfigurator(&$discovery,$libraries,$debug=false)
        {
        if ($debug) echo "addConfigurator \n";
        $units=array();
        //print_r($discovery);
        foreach ($discovery as $entry)
            {
            if (isset($entry["UnitName"])) $units[$entry["UnitName"]]=true;                     // wenn discovery schon definiert, keinen Konfigurator dazunehmen
            }
        foreach ($libraries as $library)
            {
            $instances=$this->getInstancesByType(4,["Library"=>$library]);          //mit Debug, Discovery (5) und Konfigurator (4) aus library ermitteln
            if ($debug>1) print_r($instances);
            $modules=array(); 
            foreach($instances as $instance)
                {
                $modules[$instance["ModuleID"]]=$instance;              // gleiche werden überschrieben    
                }
            foreach ($modules as $instance)
                {
                $modName=$instance["ModuleName"];
                $pos=strpos($modName,"Configurator");
                $unitName=trim(substr($modName,0,$pos));
                if (isset($units[$unitName])===false)
                    {                   
                    if ($debug) echo "   ".str_pad($modName,25)."   ".str_pad($library,30)."   $unitName\n"; 
                    $input["ModuleID"]   = $instance["ModuleID"];        
                    $input["ModuleName"] = $instance["ModuleName"];  
                    $input["UnitName"]   = $unitName; 
                    $units[$unitName]    = true;                        // hinzufügen, nur einmal
                    $discovery[]=$input; 
                    }
                }
            }

        return ($discovery);
        }

    /* Alle zusätzlichen nicht automatisierbaren Discovery Instanzen ausgeben, dazu discovery anreichern
     *      AmazonEchoConfigurator
     *      NetatmoWeatherConfig
     *      HomeMatic RF Interface Configurator
     *      HUE Configurator
     *      FS20EX Instanzen, FS20 Instanzen, FHT Instanzen         deprecated
     *      CAM Instanzen
     *      SwitchBot
     *      MQTT Client
     *      MQTT Server
     */
	public function addNonDiscovery(&$discovery,$debug=false)
		{
        //$discovery=array();       // brauchen wir nicht, wird gleich am lebenden Objekt umgesetzt

        /* wenn keine Discovery verfügbar, dann den Configurator als Übergangslösung verwenden 
        * {44CAAF86-E8E0-F417-825D-6BFFF044CBF5} = AmazonEchoConfigurator
        * {DCA5D76C-A6F8-4762-A6C3-2FF6601DDEC8} = NetatmoWeatherConfig
        *
        */
        if (false)
            {
            $input["ModuleID"]   = "{EE92367A-BB8B-494F-A4D2-FAD77290CCF4}";        // add HUE, nicht mehr benötigt, es gibt Philips Hue V2
            $input["ModuleName"] = "HUE Configurator";
            $discovery[]=$input;
            }
        
        // vgl addConfigurator
        // AmazonEchoConfigurator, NetatmoWeatherConfig, 
        //$guids=["{44CAAF86-E8E0-F417-825D-6BFFF044CBF5}","{DCA5D76C-A6F8-4762-A6C3-2FF6601DDEC8}","{91624C6F-E67E-47DA-ADFE-9A5A1A89AAC3}",'{0D86E724-D3DB-5685-03CE-DDD6B981F39B}','{2408C0E0-E672-7FE5-414B-F78C9B9244E4}','{CC4F15B1-81C2-4F45-8D53-972F0C9C8103}'];
        $guids=[        "EchoConfigurator"                      => "{44CAAF86-E8E0-F417-825D-6BFFF044CBF5}",
                        "NetatmoWeatherConfig"                  => "{DCA5D76C-A6F8-4762-A6C3-2FF6601DDEC8}",
                        "HomeMatic RF Interface Configurator"   => "{91624C6F-E67E-47DA-ADFE-9A5A1A89AAC3}",
                        "SwitchBot Konfigurator"                => '{0D86E724-D3DB-5685-03CE-DDD6B981F39B}',
                        "MQTT Client Configurator"              => '{2408C0E0-E672-7FE5-414B-F78C9B9244E4}',
                        "MQTT Server Configurator"              => '{CC4F15B1-81C2-4F45-8D53-972F0C9C8103}',
                        "ShellyConfigurator"                    => '{1B79809A-2CB4-73E6-B94F-39BAE9E627DB}'
            ];        
        foreach ($guids as $name=>$guid)
            {
            $instances=$this->getInstances($guid);
            if (sizeof($instances)==0) 
                {
                $lib=@IPS_GetLibrary($guid)["Name"];
                if ($lib===false) $lib=@IPS_GetModule ($guid)["ModuleName"];
                if ($debug)                 // this output is annoying, since it is clear from design, only in debug mode
                    {
                    echo "   Warning, addNonDiscovery, no Configurators available for ";
                    if ($lib == false) echo "Library/Module $name ";
                    else echo "Library/Module $lib ";
                    echo " $guid.\n";
                    }
                }
            else
                {
                $input["ModuleID"]   = $guid;        // add Switchbot
                $instanceInfo=IPS_GetInstance($instances[0]);
                $input["ModuleName"] = $instanceInfo["ModuleInfo"]["ModuleName"];
                $discovery[]=$input;
                }
            }
        /*
        $input["ModuleID"]   = "{44CAAF86-E8E0-F417-825D-6BFFF044CBF5}";        // add EchoControl
        $input["ModuleName"] = "AmazonEchoConfigurator";
        $discovery[]=$input;
        $input["ModuleID"]   = "{DCA5D76C-A6F8-4762-A6C3-2FF6601DDEC8}";        // add NetatmoWeather
        $input["ModuleName"] = "NetatmoWeatherConfig";
        $discovery[]=$input;
        $input["ModuleID"]   = "{0D86E724-D3DB-5685-03CE-DDD6B981F39B}";        // add Switchbot
        $input["ModuleName"] = "Switchbot Konfigurator";
        $discovery[]=$input;
        $input["ModuleID"]   = "{91624C6F-E67E-47DA-ADFE-9A5A1A89AAC3}";
        $input["ModuleName"] = "HomeMatic RF Interface Configurator";
        $discovery[]=$input;
        $input["ModuleID"]   = "{2408C0E0-E672-7FE5-414B-F78C9B9244E4}";
        $input["ModuleName"] = "MQTT Client Konfigurator";
        $discovery[]=$input;
        $input["ModuleID"]   = "{CC4F15B1-81C2-4F45-8D53-972F0C9C8103}";
        $input["ModuleName"] = "MQTT Server Konfigurator";
        $discovery[]=$input;*/

        /* wenn keine Konfiguratoren verfügbar dann die GUIDs der Instanzen eingeben
        *
        *
        */
        $input["ModuleID"] =   "{56800073-A809-4513-9618-1C593EE1240C}";            // FS20EX Instanzen
        $input["ModuleName"] = "FS20EX Instanzen";  
        $discovery[]=$input;
        $input["ModuleID"] =   "{48FCFDC1-11A5-4309-BB0B-A0DB8042A969}";            // FS20EX Instanzen
        $input["ModuleName"] = "FS20 Instanzen";          
        $discovery[]=$input;
        $input["ModuleID"] =    "{A89F8DFA-A439-4BF1-B7CB-43D047208DDD}";           // FHT devices Instanzen, kein Konfigurator, kein Discovery, haendische Installation
        $input["ModuleName"] = "FHT Instanzen";
        $discovery[]=$input;     
        $input["ModuleID"] =    "{D26101C0-BE49-7655-87D3-D721064D4E40}";           // OperationCenter Cam Instanzen, kein Konfigurator, kein Discovery, haendische Installation
        $input["ModuleName"] = "CAM Instanzen";
        $discovery[]=$input; 
          
        /*    IPSHeat nur indirekt einbringen, als Parameter für Actuators       
        $input["ModuleID"] =    "{81F09287-FDDF-204E-98CB-30B27D106ECE}";           // IPSHeat Instanzen, kein Konfigurator, kein Discovery, haendische Installation
        $input["ModuleName"] = "IPSHeat Instanzen";
        $discovery[]=$input;     
        */

        return ($discovery);
        }

    /* ModuleHandling::getInstancesByType
     * Alle installierten Instanzen mit einem bestimmten Typ ausgeben
     * WERT	BESCHREIBUNG
     *  0	Kern
     *  1	I/O
     *  2	Splitter
     *  3	Geräte
     *  4	Konfigurator
     *  5	Discovery
     *  6	Visualisierung
     * es werden zuerst alle Instances mit dem selben Type ermittelt. Aus den Instance Parametern wird ein Subset aus OID,Name,ModulName, ModulID, ModuleType ermittelt
     * dann wird überprüft ob das Modul mit ModulID noch vorhanden ist
     * settings übergibt ein array[Library]=libraryname, wenn die ModulLibrary ungleich ist wird in der Ausgabe gefiltert
     * das Ergebnis sind alle Instances mit einem Type aus einer Library, wenn keine Library angegeben wurde ist das Ergebnis alle instances mit einem Type
     * $instances=$modulhandling->getInstancesByType(1,["Library"=>"Built-In"]);
     */
	public function getInstancesByType($type,$settings=false,$debug=false)
		{
        if ($settings===false) $settings=array();
        $configurator=array();
        if ($debug) echo "getInstancesByType mit Type $type aufgerufen :\n"; 
        $discovery2=IPS_GetInstanceListByModuleType($type);
        $result=array();
        foreach($discovery2 as $instance)
            {
            $result[$instance]["OID"]=$instance;
            $result[$instance]["Name"]=IPS_GetName($instance);
            $moduleinfo = IPS_GetInstance($instance)["ModuleInfo"];
            //print_r($moduleinfo);
            if ($debug>1) echo "   ".$instance."   ".str_pad(IPS_GetName($instance),42)."    ".$moduleinfo["ModuleName"]."\n";
            $result[$instance]["ModuleName"] = $moduleinfo["ModuleName"];
            $result[$instance]["ModuleID"]   = $moduleinfo["ModuleID"];
            $result[$instance]["ModuleType"] = $moduleinfo["ModuleType"];
            }
        $i=0;
        foreach ($result as $entry)
            {
            $getModule=@IPS_GetModule($entry["ModuleID"]);
            if ($getModule === false) echo "FEHLER: ".$entry["ModuleName"]." eingetragen, aber nicht mehr installiert. Gehe zum Store.\n";
            else
                {
                $libraryID=$getModule["LibraryID"];
                $libraryName=$this->getLibrary($libraryID);
                $filter=true;
                if ( (isset($settings["Library"])) && ($settings["Library"]!=$libraryName) ) $filter=false;
                elseif ( (isset($settings["Module"])) && ($settings["Module"]!=$entry["ModuleName"]) ) $filter=false;                
                if ($debug) echo "   ".$entry["OID"]."   ".str_pad($entry["Name"],52)."    ".str_pad($entry["ModuleName"],32)."    ".$libraryName."\n";    
                if ($filter) 
                    {
                    $configurator[$i]=$entry;
                    $configurator[$i]["Library"]=$libraryName;
                    }
                }
            $i++;
            }
        //print_r($configurator);
        return ($configurator);
		//return ($this->getInstancesByName("Discovery"));
		}

    /* Alle installierten Instanzen, die ein Schlüsselwort enthalten ausgeben
     *
     */
	public function getInstancesByName($search)
		{
        //echo "getInstancesByName aufgerufen :\n"; 
        $instances = $this->getInstances('');          // alle installierten Instanzen, sonst ist es etwas komplizierter da die Instanzen nur über die Libraries ermittelt werden können
        $result=array(); $configurator=array();
        foreach ($instances as $instance) 
            {
            $moduleinfo = IPS_GetInstance($instance)["ModuleInfo"];
            //print_r($moduleinfo);
            //echo "   ".$instance."   ".str_pad(IPS_GetName($instance),42)."    ".$moduleinfo["ModuleName"]."\n";
            $result[$instance]["OID"]=$instance;
            $result[$instance]["Name"]=IPS_GetName($instance);
            $result[$instance]["ModuleName"]=$moduleinfo["ModuleName"];
            $result[$instance]["ModuleID"]=$moduleinfo["ModuleID"];
            $result[$instance]["ModuleType"]=$moduleinfo["ModuleType"];
            }
        $sort=$this->ipsOps->intelliSort($result, "ModuleName");
        //print_r($result);
        $i=0;
        foreach ($result as $entry)
            {
            if (strpos($entry["ModuleName"],$search) !== false) 
                {
                $configurator[$i]=$entry;
                $getModule=@IPS_GetModule($entry["ModuleID"]);
                if ($getModule === false) echo "FEHLER: ".$entry["ModuleName"]." eingetragen, aber nicht mehr installiert. Gehe zum Store.\n";
                else
                    {
                    $libraryID=$getModule["LibraryID"];
                    $libraryName=$this->getLibrary($libraryID);
                    echo "   ".$entry["OID"]."   ".str_pad($entry["Name"],32)."    ".str_pad($entry["ModuleName"],32)."    ".$libraryName."\n";    
                    $configurator[$i]["Library"]=$libraryName;
                    }
                $i++;
                }
            }
        //print_r($sort);        
		return ($configurator);
		}


	/* Alle Funktionen die einem bestimmten Modul zugeordnet sind als print/echo ausgeben 
     */
	public function getFunctions($lookup="")
		{
		if ($lookup=="") $alleFunktionen = IPS_GetFunctionList(0);
		else
			{
			$alleFunktionen = array();
			$functions = IPS_GetFunctionList(0);
			foreach ($functions as $function)
				{
				$pos=strpos($function,"_");
				if ($pos) 
					{
					$funcName=substr($function,$pos+1);
					$funcModul=substr($function,0,$pos);
					if ($funcModul==$lookup) 
						{
						echo "   ".str_pad($funcModul,10)."   ".$funcName."   \n";
						$alleFunktionen[]=$function;
						}
					}
				}	
			}
		return ($alleFunktionen);
		}

	public function getFunctionAsArray($lookup="")
        {
        if ($lookup=="")
            {
            echo "Funktionlist, alle Module:\n";
            $instanceid = 0; //0 = Alle Funktionen, sonst Filter auf InstanzID
            }
        else
            {
            echo "Funktionlist, Module $lookup :\n";
            $instanceid = $lookup;
            }
        //Exportiert alle IP-Symcon Funktionen mit einer Parameterliste
        $fs = IPS_GetFunctionList($instanceid);
        asort($fs);
        $typestr = Array("boolean", "integer", "float", "string", "variant", "array");
        foreach($fs as $f) 
            {
            $f = IPS_GetFunction($f);
            echo sprintf("[%7s]", $typestr[$f['Result']['Type_']]) . " - ".$f['FunctionName']."(";
            $a = Array();
            foreach($f['Parameters'] as $p) 
                {
                if(isset($p['Enumeration']) && sizeof($p['Enumeration']) > 0) 
                    {
                    $b=Array();
                    foreach($p['Enumeration'] as $k => $v) 
                        {
                        $b[] = $k."=".$v;
                        }
                    $type = "integer/enum[".implode(", ", $b)."]";
                    } 
                else 
                    {
                    $type = $typestr[$p['Type_']];
                    }
                $a[]=$type." $".$p['Description'];
                }
            echo implode(", ", $a).");\n";
            }        
        return ($a);
        }
        
    /* Strukturen die nicht unbedingt jeson encoded sind von ihren {} Klammern befreien
     */	
	private function get_string_between($string, $start, $end)
		{
		$string = ' ' . $string;
		$ini = strpos($string, $start);
		if ($ini == 0) return '';
		$ini += strlen($start);
		$len = strpos($string, $end, $ini) - $ini;
		return substr($string, $ini, $len);
		}	

    /* Config einer Instanz oder einem array aus Instanzen auslesen und bestimmte Variablen der Konfiguration als array mitgeben
     * Filterfunktion für Konfiguration
     */
	public function selectConfiguration($id,$select=false)
		{
        $result=array();
		if (is_array($id)) 
			{
			echo "Bereits ein array.\n";
			$ida=$id;
			}
		else $ida[0]=$id;
		foreach ($ida as $id1)
			{
            $config=IPS_GetConfiguration($id1);     /* alle Instanzen durchgehen */
            $configStruct=json_decode($config);
            if ( ($select===false) or !(is_array($select)) ) $result[$id1]=$configStruct;
            else    /* select ist ein Array */
                {
                foreach ($select as $entry)
                    {
                    if (isset($configStruct->$entry)) $result[$id1][$entry]=$configStruct->$entry;
                    }
			    //echo ">>>>>> ".$id1."\n";
			    //print_r($select);
                }
			}
        return ($result);    
		} /* ende function */

    /* ModuleHandling::lookforkeyinarray
     * einen besonderen key finden, liese sich auch recursive anstellen
     * für das Untersuchen von ConfigurationForms
     */
    public function lookforkeyinarray($config,$key,$debug=false)
        {
        $actions=false;
        if ($debug) echo "lookforkeyinarray, debug requested:\n";
        if (is_array($config))
            {
            foreach ($config as $type => $item)
                {
                if ($debug) 
                    {
                    echo "    ".str_pad($type,23)." | ";
                    if (is_array($item)) echo sizeof($item);
                    echo "\n";  
                    }
                if ($type==$key) $actions=$item; 
                if (is_array($item)) foreach ($item as $index => $entry) 
                    {
                    if ($debug) 
                        {                    
                        echo "        ".str_pad($index,20)." | ";
                        if (is_array($entry)) echo sizeof($entry);
                        echo "\n"; 
                        }
                    if ($index==$key) $actions=$entry; 
                    if ($index=="de") ;                             // Schönheitskorrektur für mehr Übersichtlichkeit
                    elseif (is_array($entry)) foreach ($entry as $topic => $subentry)
                        {
                        if ($debug) 
                            {                         
                            echo "           ".str_pad($topic,17)." | ";
                            if (is_array($subentry)) echo sizeof($subentry);
                            echo "\n";   
                            }
                        if ($topic==$key) $actions=$subentry;
                        }  
                    }
                }
            }
        else echo "lookforkeyinarray, warning, no array provided.\n";
        return $actions;
        }

    // look for caption in actions, elements aso that has Values
    function lookforkeytypecaptioninarray($form,$look,$debug=false)
        {
        if ( (is_array($look)) && (is_array($form)) )
            {
            if ( (isset($look["key"])) && (isset($look["type"])) && (isset($look["caption"])) )  
                {             
                foreach ($form as $key => $item)
                    {
                    if ($debug) echo "   $key \n";
                    foreach ($item as $index => $entry)
                        {
                        if (isset($entry["type"])) $type=$entry["type"];
                        else $type="";
                        if (isset($entry["caption"])) $caption=$entry["caption"];
                        else $type="";            
                        if ($debug) echo "    ".str_pad($index,3).str_pad($type,20).str_pad($caption,40)."\n";
                        // wir finden key,type,caption  return key index
                        if ( ($look["key"]==$key) && ($look["type"]==$type) && ($look["caption"]==$caption) )
                            return ["key"=>$key,"index"=>$index];
                        }
                    }
                }
            }
        return false;
        }

    /* standardisierte Ausgabe der Daten von ConfigForm
     * typical script
            $config=json_decode(IPS_GetConfigurationForm(5333l),true);
            $actions = $modulhandling->lookforkeyinarray($config,"actions");         // actions->[0]->values oder actions->values
            $values  = $modulhandling->lookforkeyinarray($actions[0],"values",$debug); 
            $resultDevices=$modulhandling->findAllParentsConfigForm($values,$debug);
            $modulhandling->analyseConfigForm($resultDevices);
     * return Value ist eine Liste sortiert nach Namen
     * übernimmt resultDevices von findAllParents, spezifische Eintrage mitnehmen
     */
    public function analyseConfigForm($resultDevices,$nonshow=false)
        {
        $result=array();
        if ($nonshow=="array") $show=false;             // keinen text ausgeben, macht die Routine danach
        else $show=true;
        foreach ($resultDevices as $idx=>$device)         // mehrere Bridges, use of id, name, child
            {
            // additional information
            if (isset($device["ModelName"])) $modelName=$device["ModelName"];
            else $modelName="unknown";
            if (isset($device["Productname"])) { $productName=$device["Productname"]; }
            else $productName="unknown";
            if ($show) echo str_pad($device["name"],40)."   $modelName  $productName\n";
            foreach ($device["child"] as $idx=>$configurator)
                {
                if (isset($configurator["instanceID"])) $instanceId=$configurator["instanceID"];
                else $instanceId="unknown";
                if (isset($configurator["create"][0]["moduleID"])) $moduleID=$configurator["create"][0]["moduleID"];
                else $moduleID="unknown";
                $name=""; $type="unknown";
                if (isset($configurator["name"])) $name=$configurator["name"];
                if (isset($configurator["Type"])) $type=$configurator["Type"];
                if ($name=="") $name=$type;
                if ($show) echo "     ".str_pad($instanceId,12)."   ".str_pad($name,50)." $moduleID  \n";
                $result[$idx]["oid"]=$instanceId;
                $result[$idx]["name"]=$name;
                $result[$idx]["groupname"]=$device["name"];
                if ($productName!="unknown") $result[$idx]["productname"]=$productName;
                }
            }
        return $result;            
        }
    /* analyseConfigStructure -- depricated, copied from DeviceManagement
     * Values in der ConfigurationForms gefunden, jetzt analysieren, die ConfigurationForms ist mit parent als hierarchische Struktur aufgebaut
     * wahrscheinlich immer ähnliche Struktur, hierarchische Struktur flat aufgebaut als gleichwertige Eintraege mit laufender id
     * wenn parent dann ein child
     *  
     *  root   $id => [ id=> , name=>  ,   Productname=> , instanceId=>,  Type=> , ]   
     *     wenn ein root gefunden ist gleich nach passenden childs durchsuchen              
     *
     * name und Productname werden nur übernommen wenn ein Eintrag vorhanden ist, also nicht blank
     * sonst name=id, type=value[Type], 
     *
     * Reihenfolge umdrehen, die Childs erfassen und den Parent anzeigen
     *
     */
    public function analyseConfigStructure($values,$debug=false)
        {
        $result=array();
        if ($debug) echo "analyseConfigStructure \n";
        foreach ($values as $id => $value)
            {
            $itemId=$value["id"];
            if (isset($value["parent"])==false)     // nur root 
                {
                if ($debug) echo "$id   ID : $itemId  ";                                        // Ausgabe zB 0  ID : 1  Stehlampe     Hue white lamp
                if ( (isset($value["name"])) && ($value["name"] != "")  ) 
                    {
                    $name=$value["name"];
                    if ($debug) echo $value["name"]."     ";
                    //print_r($value);
                    }
                else $name=$id;
                /*
                if ( (isset($value["Productname"])) && ($value["Productname"] != "")  )             // Type wird entweder Productname Hue Motion Sensor oder Type device
                    {
                    $type=$value["Productname"];
                    if ($debug) echo $type."     ";
                    //print_r($value);
                    }
                elseif (isset($value["Type"])) $type=$value["Type"];
                */
                if ( (isset($value["instanceID"])) && ((int)$value["instanceID"]>0) ) 
                    {
                    if ($debug) echo "  OID:  ".$value["instanceID"]."     ";
                    //print_r($value);
                    }
                //if (isset($value["instanceID"])) echo "  OID:  ".$value["instanceID"];
                foreach ($values as $idx => $child)          // looking for childrens
                    {
                    if ( (isset($child["parent"])) && ($child["parent"]==$itemId) ) 
                        {
                        //print_r($child);
                        //if ($debug) echo "\n    $idx  ".$child["Type"]." ";
                        if ( (isset($child["instanceID"])) && ((int)$child["instanceID"]>0) ) 
                            {
                            if ($debug) echo "  OID:  ".$child["instanceID"]."     ";
                            $deviceOID=$child["instanceID"];
                            $result[$deviceOID]["instanceID"]=$deviceOID;              // geht sonst bei merge verloren
                            $result[$deviceOID]["name"]=$name;
                            //$result[$deviceOID]["Type"]=$type;
                            //$result[$deviceOID]["TypeChild"]=$child["Type"];
                            $found=$id;
                            //print_r($value);
                            }
                        }
                    }
                if ($debug) echo "\n";
                }
            }
        return($result);
        }

    /* vorausgesetzte Struktur   id, parent, [ ]  oder ID, parent, [  ], entscheidet welches nicht empty
     */
    public function findParentsConfigForm($values,$debug=false)
        {
        $result=array();
        if ($debug) echo "analyseConfigStructure, findParentsConfigForm \n";
        foreach ($values as $key => $value)
            {
            $itemId=false;
            if ((isset($value["id"])) && ($value["id"] != "")) $itemId=$value["id"];
            if ((isset($value["ID"]))  && ($value["ID"] != "")) $itemId=$value["ID"];
            if ($itemId)
                {
                if (isset($value["parent"])==false)     // nur root 
                    {
                    $result[$itemId]=$value;
                    }
                }
            else            // weder id noch ID vorhanden
                {
                echo "findParentsConfigForm, unknown structure: "; 
                print_R($value);
                break;
                }
            }
        return($result);
        }

    /* vorausgesetzte Struktur   id, parent, [ ]
     * find childs with parent itemId, store with its 
     */
    public function findChildsConfigForm($values,$itemId,$debug=false)
        {
        $result=array();
        $parents=$this->findParentsConfigForm($values);
        if ($debug) echo "analyseConfigStructure, findChildsConfigForm for parent $itemId : \n";
        foreach ($values as $key => $value)
            {
            if ((isset($value["parent"])) && ($value["parent"]==$itemId))     // nur root und parentId = itemId
                {
                $value["parent"]=$parents[$itemId];
                $id=false;
                if (isset($value["id"])) $id=$value["id"];
                if (isset($value["ID"])) $id=$value["ID"];
                if ($id) $result[$id]=$value;
                }
            }
        return($result);
        }

    /* vorausgesetzte Struktur :  id, parent, [ ]
     * wir strukturieren nach Child Items und ordnen den Parent zu 
     */
    public function findAllChildsConfigForm($values,$debug=false)
        {
        $result=array();
        $parents=$this->findParentsConfigForm($values);
        if ($debug) echo "analyseConfigStructure, findChildsConfigForm for all parents : \n";
        foreach ($values as $key => $value)
            {
            if (isset($value["parent"]))     // nur root 
                {
                $value["parent"]=$parents[$value["parent"]];
                $itemId=$value["id"];
                $result[$itemId]=$value;
                }
            }
        return($result);
        }


    /* vorausgesetzte Struktur :  id, parent, [ ]
     * wir strukturieren nach Parent Items und ordnen die Childs zu
     */
    public function findAllParentsConfigForm($values, $debug=false)
        {
        $result=array();
        if ($debug) echo "analyseConfigStructure, findAllParentsConfigForm, findChildsConfigForm for all parents : \n";
        $parents=$this->findParentsConfigForm($values,$debug);
        foreach ($parents as $key => $value)
            {
            $value["child"]=$this->findChildsConfigForm($values,$key);
            $result[$key]=$value;
            }
        return($result);
        }

	}           // ende class ModuleHandling


/******************************************************************
 *
 * Unique ID
 *  v3
 *  v4 
 *  v5
 *
 * The following class generates VALID RFC 4211 COMPLIANT Universally Unique IDentifiers (UUID) version 3, 4 and 5.
 * Version 3 and 5 UUIDs are named based. They require a namespace (another valid UUID) and a value (the name). Given the same namespace and name, the output is always the same.
 * Version 4 UUIDs are pseudo-random.
 * UUIDs generated below validates using OSSP UUID Tool, and output for named-based UUIDs are exactly the same. This is a pure PHP implementation.
 * Ausgabe als '%08s-%04s-%04x-%04x-%12s' : zB
 *
 ******************************************************************/

class UUID 
    {
    public static function v3($namespace, $name) 
        {
        if(!self::is_valid($namespace)) return false;

        // Get hexadecimal components of namespace
        $nhex = str_replace(array('-','{','}'), '', $namespace);

        // Binary Value
        $nstr = '';

        // Convert Namespace UUID to bits
        for($i = 0; $i < strlen($nhex); $i+=2) 
            {
            $nstr .= chr(hexdec($nhex[$i].$nhex[$i+1]));
            }

        // Calculate hash value
        $hash = md5($nstr . $name);

        return sprintf('%08s-%04s-%04x-%04x-%12s',

            // 32 bits for "time_low"
            substr($hash, 0, 8),

            // 16 bits for "time_mid"
            substr($hash, 8, 4),

            // 16 bits for "time_hi_and_version",
            // four most significant bits holds version number 3
            (hexdec(substr($hash, 12, 4)) & 0x0fff) | 0x3000,

            // 16 bits, 8 bits for "clk_seq_hi_res",
            // 8 bits for "clk_seq_low",
            // two most significant bits holds zero and one for variant DCE1.1
            (hexdec(substr($hash, 16, 4)) & 0x3fff) | 0x8000,

            // 48 bits for "node"
            substr($hash, 20, 12)
            );
        }

    public static function v4() 
        {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',

            // 32 bits for "time_low"
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),

            // 16 bits for "time_mid"
            mt_rand(0, 0xffff),

            // 16 bits for "time_hi_and_version",
            // four most significant bits holds version number 4
            mt_rand(0, 0x0fff) | 0x4000,

            // 16 bits, 8 bits for "clk_seq_hi_res",
            // 8 bits for "clk_seq_low",
            // two most significant bits holds zero and one for variant DCE1.1
            mt_rand(0, 0x3fff) | 0x8000,

            // 48 bits for "node"
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
        }

  public static function v5($namespace, $name) {
    if(!self::is_valid($namespace)) return false;

    // Get hexadecimal components of namespace
    $nhex = str_replace(array('-','{','}'), '', $namespace);

    // Binary Value
    $nstr = '';

    // Convert Namespace UUID to bits
    for($i = 0; $i < strlen($nhex); $i+=2) {
      $nstr .= chr(hexdec($nhex[$i].$nhex[$i+1]));
    }

    // Calculate hash value
    $hash = sha1($nstr . $name);

    return sprintf('%08s-%04s-%04x-%04x-%12s',

      // 32 bits for "time_low"
      substr($hash, 0, 8),

      // 16 bits for "time_mid"
      substr($hash, 8, 4),

      // 16 bits for "time_hi_and_version",
      // four most significant bits holds version number 5
      (hexdec(substr($hash, 12, 4)) & 0x0fff) | 0x5000,

      // 16 bits, 8 bits for "clk_seq_hi_res",
      // 8 bits for "clk_seq_low",
      // two most significant bits holds zero and one for variant DCE1.1
      (hexdec(substr($hash, 16, 4)) & 0x3fff) | 0x8000,

      // 48 bits for "node"
      substr($hash, 20, 12)
    );
  }

  public static function is_valid($uuid) {
    return preg_match('/^\{?[0-9a-f]{8}\-?[0-9a-f]{4}\-?[0-9a-f]{4}\-?'.
                      '[0-9a-f]{4}\-?[0-9a-f]{12}\}?$/i', $uuid) === 1;
  }
}

/******************************************************************

Alternativer Error Handler

******************************************************************/

function AD_ErrorHandler($fehlercode, $fehlertext, $fehlerdatei, $fehlerzeile)
    {
    $errorReporting=error_reporting();    
    echo "\n";
    //echo "AD_ErrorHandler($fehlercode, $fehlertext, $fehlerdatei, $fehlerzeile ... Error Reporting: ".($errorReporting & $fehlercode)." \n";
    if (!(error_reporting() & $fehlercode)) 
        {
        echo "AD_ErrorHandler, unprocessed error code : [$fehlercode] $fehlertext in $fehlerdatei:$fehlerzeile\n";
        // Dieser Fehlercode ist nicht in error_reporting enthalten
        return;
        }
    $noerror=false;
    switch ($fehlercode) 
        {
        case E_WARNING:
            echo "<b>AD_ErrorHandler, WARNING</b> [$fehlercode] $fehlertext in $fehlerdatei:$fehlerzeile<br />\n";
            if (strpos($fehlertext,"DUTY_CYCLE") !== false) $noerror=true;          // DUTY_CYCLE Fehler unterdrücken
            else
                {
                //echo "  Warning in Zeile $fehlerzeile in der Datei $fehlerdatei";
                //echo ", PHP " . PHP_VERSION . " (" . PHP_OS . ")<br />\n";
                //print_r($Vars); echo "\n";            
                }
            break;
        case E_USER_ERROR:
            echo "<b>AD_ErrorHandler, USER ERROR</b> [$fehlercode] $fehlertext in $fehlerdatei:$fehlerzeile<br />\n";
            //echo "  User Fehler in Zeile $fehlerzeile in der Datei $fehlerdatei";
            //echo ", PHP " . PHP_VERSION . " (" . PHP_OS . ")<br />\n";
            //echo "Abbruch...<br />\n";
            //exit(1);
            break;
        case E_USER_WARNING:
            echo "<b>AD_ErrorHandler, USER WARNING</b> [$fehlercode] $fehlertext in $fehlerdatei:$fehlerzeile<br />\n";
            break;
        case E_USER_NOTICE:
            echo "<b>AD_ErrorHandler, USER NOTICE</b> [$fehlercode] $fehlertext in $fehlerdatei:$fehlerzeile<br />\n";
            break;
        default:
            echo "AD_ErrorHandler, Unbekannter Fehlertyp: [$fehlercode] $fehlertext in $fehlerdatei:$fehlerzeile<br />\n";
            break;
        }
    if ($noerror==false)
        {
    	$moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
	    $AllgemeineDefId     = IPS_GetObjectIDByName('AllgemeineDefinitionen',$moduleManager->GetModuleCategoryID('data'));
        //echo "ScriptID ist ".$AllgemeineDefId."  ".IPS_GetName($AllgemeineDefId)."/".IPS_GetName(IPS_GetParent($AllgemeineDefId))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($AllgemeineDefId)))."\n";    
    
        if ($AllgemeineDefId===false)
            {
            restore_error_handler();
            return (true);
            //throw new ErrorException($fehlertext, 0, $fehlercode, $fehlerdatei, $fehlerzeile);
            }
        else
            {
            $ErrorHandlerAltID = CreateVariableByName($AllgemeineDefId, "ErrorHandler", 3);
            $ErrorHandler=GetValue($ErrorHandlerAltID);
            if (function_exists($ErrorHandler) == true)
                {
                echo "Nächsten Error Handler aufrufen basierend auf $ErrorHandlerAltID : $ErrorHandler  ";
                echo str_pad(sprintf('%b', $fehlercode),16,"0",STR_PAD_LEFT)." Mask $errorReporting : ".str_pad(sprintf('%b', $errorReporting),16,"0",STR_PAD_LEFT)."  ".str_pad(sprintf('%b', E_ALL),16,"0",STR_PAD_LEFT);
                echo "\n";
                /* function IPSLogger_PhpErrorHandler ($ErrType, $ErrMsg, $FileName, $LineNum, $Vars) */
                $fehler=$ErrorHandler($fehlercode, $fehlertext, $fehlerdatei, $fehlerzeile);
                }
            else return (true);
            }
        }    
    }



/******************************** DEPRCIATED **************************/


function createPortal($Path)
	{
		$categoryId_WebFront         = CreateCategoryPath($Path);
		$categoryId_WebFrontTemp     = CreateCategoryPath($Path.".Temperatur");
		$categoryId_WebFrontHumi     = CreateCategoryPath($Path.".Feuchtigkeit");
		$categoryId_WebFrontSwitch   = CreateCategoryPath($Path.".Schalter");

		IPSUtils_Include ("RemoteReadWrite_Configuration.inc.php","IPSLibrary::config::modules::RemoteReadWrite");

		//IPSUtils_Include ("EvaluateVariables.inc.php","IPSLibrary::app::modules::RemoteAccess");

		$Homematic = HomematicList();
		$FHT = FHTList();
		$FS20= FS20List();
	
		foreach ($Homematic as $Key)
			{
			/* alle Temperaturwerte ausgeben */
			if (isset($Key["COID"]["TEMPERATURE"])==true)
	   		{
      		$oid=(integer)$Key["COID"]["TEMPERATURE"]["OID"];
      		CreateLinkByDestination($Key["Name"], $oid,    $categoryId_WebFrontTemp,  10);
				//print_r($Key["COID"]["TEMPERATURE"]);
				//echo $Key["COID"]["TEMPERATURE"]["OID"]." ";
				//echo date("d.m h:i",IPS_GetVariable($oid)["VariableChanged"])." ";
				//echo $Key["Name"].".".$Key["COID"]["TEMPERATURE"]["Name"]." = ".GetValueFormatted($oid)."\n";
				}
			}

		foreach ($FHT as $Key)
			{
			/* alle Temperaturwerte ausgeben */
			if (isset($Key["COID"]["TemeratureVar"])==true)
		   	{
      		$oid=(integer)$Key["COID"]["TemeratureVar"]["OID"];
      		CreateLinkByDestination($Key["Name"], $oid,    $categoryId_WebFrontTemp,  10);
				}
			}

		foreach ($Homematic as $Key)
			{
			/* alle Feuchtigkeitswerte ausgeben */
			if (isset($Key["COID"]["HUMIDITY"])==true)
		   	{
	   	   $oid=(integer)$Key["COID"]["HUMIDITY"]["OID"];
      		CreateLinkByDestination($Key["Name"], $oid,    $categoryId_WebFrontHumi,  10);
				//$alleHumidityWerte.=str_pad($Key["Name"],30)." = ".GetValueFormatted($oid)."   (".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")\n";
				}
			}

   	$categoryId_WebFrontSwitchFS20   = CreateCategoryPath($Path.".Schalter.FS20");
		foreach ($FS20 as $Key)
			{
			/* alle Statuswerte ausgeben */
			if (isset($Key["COID"]["StatusVariable"])==true)
			   {
      		$oid=(integer)$Key["COID"]["StatusVariable"]["OID"];
      		CreateLinkByDestination($Key["Name"], $oid,    $categoryId_WebFrontSwitchFS20,  10);
				}
			}
   	$categoryId_WebFrontSwitchHM   = CreateCategoryPath($Path.".Schalter.Homematic");
		foreach ($Homematic as $Key)
			{
			/* alle Temperaturwerte ausgeben */
			if (isset($Key["COID"]["STATE"])==true)
	   		{
	      	$oid=(integer)$Key["COID"]["STATE"]["OID"];
      		CreateLinkByDestination($Key["Name"], $oid,    $categoryId_WebFrontSwitchHM,  10);
				}
			}
	}


    function getNiceFileSize($bytes, $binaryPrefix=true) {
        if ($binaryPrefix) {
            $unit=array('B','KiB','MiB','GiB','TiB','PiB');
            if ($bytes==0) return '0 ' . $unit[0];
            return @round($bytes/pow(1024,($i=floor(log($bytes,1024)))),2) .' '. (isset($unit[$i]) ? $unit[$i] : 'B');
        } else {
            $unit=array('B','KB','MB','GB','TB','PB');
            if ($bytes==0) return '0 ' . $unit[0];
            return @round($bytes/pow(1000,($i=floor(log($bytes,1000)))),2) .' '. (isset($unit[$i]) ? $unit[$i] : 'B');
        }
    }

    // Returns used memory (either in percent (without percent sign) or free and overall in bytes)
    
    function getServerMemoryUsage($getPercentage=true)
    {
        $memoryTotal = null;
        $memoryFree = null;

        if (stristr(PHP_OS, "win")) {
            // Get total physical memory (this is in bytes)
            $cmd = "wmic ComputerSystem get TotalPhysicalMemory";
            @exec($cmd, $outputTotalPhysicalMemory);

            // Get free physical memory (this is in kibibytes!)
            $cmd = "wmic OS get FreePhysicalMemory";
            @exec($cmd, $outputFreePhysicalMemory);

            if ($outputTotalPhysicalMemory && $outputFreePhysicalMemory) {
                // Find total value
                foreach ($outputTotalPhysicalMemory as $line) {
                    if ($line && preg_match("/^[0-9]+\$/", $line)) {
                        $memoryTotal = $line;
                        break;
                    }
                }

                // Find free value
                foreach ($outputFreePhysicalMemory as $line) {
                    if ($line && preg_match("/^[0-9]+\$/", $line)) {
                        $memoryFree = $line;
                        $memoryFree *= 1024;  // convert from kibibytes to bytes
                        break;
                    }
                }
            }
        }
        else
        {
            if (is_readable("/proc/meminfo"))
            {
                $stats = @file_get_contents("/proc/meminfo");

                if ($stats !== false) {
                    // Separate lines
                    $stats = str_replace(array("\r\n", "\n\r", "\r"), "\n", $stats);
                    $stats = explode("\n", $stats);

                    // Separate values and find correct lines for total and free mem
                    foreach ($stats as $statLine) {
                        $statLineData = explode(":", trim($statLine));

                        //
                        // Extract size (TODO: It seems that (at least) the two values for total and free memory have the unit "kB" always. Is this correct?
                        //

                        // Total memory
                        if (count($statLineData) == 2 && trim($statLineData[0]) == "MemTotal") {
                            $memoryTotal = trim($statLineData[1]);
                            $memoryTotal = explode(" ", $memoryTotal);
                            $memoryTotal = $memoryTotal[0];
                            $memoryTotal *= 1024;  // convert from kibibytes to bytes
                        }

                        // Free memory
                        if (count($statLineData) == 2 && trim($statLineData[0]) == "MemFree") {
                            $memoryFree = trim($statLineData[1]);
                            $memoryFree = explode(" ", $memoryFree);
                            $memoryFree = $memoryFree[0];
                            $memoryFree *= 1024;  // convert from kibibytes to bytes
                        }
                    }
                }
            }
        }

        if (is_null($memoryTotal) || is_null($memoryFree)) {
            return null;
        } else {
            if ($getPercentage) {
                return (100 - ($memoryFree * 100 / $memoryTotal));
            } else {
                return array(
                    "total" => $memoryTotal,
                    "free" => $memoryFree,
                );
            }
        }
    }
    




?>
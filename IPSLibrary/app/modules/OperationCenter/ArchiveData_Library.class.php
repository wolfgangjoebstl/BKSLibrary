<?php

/*
 * Archive Data class
 *
 *
 */

global $_IPS;   

/***************************************************************************************************************************
 *
 * versammelt Archive Operationen in einer Klasse
 * sehr mächtige Funktionen
 *
 * die Klasse kann bei der Erzeugung auf die Bearbeitung einer Variable eingeschränkt werden
 * abhängig davon wird eine Liste aller archivierten Variablen oder die Konfiguration eines Wertes ausgegeben
 * verwendet class statistics
 *  setConfiguration        Abgleich der Konfiguration
 *
 * dann kommen die archive operations, functions für die bearbeitung der Daten in den Archiven
 *
 *  __construct             alle oder ein Archive auswählen, in aggregationConfig speichern
 *  getConfig               aggregationConfig von AC_GetAggregationVariables ausgeben, für alle oder für eine
 *  getArchiveID            archiveID
 *  getSize                 aggregationConfig["RecordCount"]
 *  getStatus               in einer lesbaren Zeile den Status aus der Archive Config einer Variable ausgeben
 *
 *  getComponentValues      für alle oder einzelne Archive anzeigen wieviele Daten in einer Zeitspanne gelogged wurden
 *  quickStore
 *  showValues              ein oder mehrere Archive als echo ausgeben
 *  lookforValues           nach einem historischen Wert mit einem bestimmten Zeitstempel suchen
 *  getArchivedValues       die Daten eines Archivs holen, Zeitspanne oder alle, keine Restriktionen, inklusive manueller Aggregation
 *  manualDailyAggregate    tägliche Aggregation von geloggten Daten, aktuell Energiedaten
 *  manualDailyEvaluate
 *
 *  getValues               holt sich die Daten und analysiert sie, die generelle Funktion
 *  analyseValues           holt sich die Daten und analysiert sie, hier geht man bereits von einer geordneten Struktur aus
 *
 *  alignScaleValues
 *  addInfoValues
 *  configAggregated
 *  configStartEndTime
 *
 *  cleanupStoreValues      Daten entsprechend der Config analysieren und bereinigen
 *  processOnData
 *  calculateSplitOnData
 *  prepareSplit
 *  countperIntervalValues
 *  filterNewData
 *
 *  setConfigForAddValues   Konfiguration vereinheitlichen
 *  addValuesfromCsv
 *
 *
 *  
 *
 ***************************************************************************************************************************************/

class archiveOps
    {

    private $archiveID,$ipsOps;
    protected $aggregationConfig;  // die Konfiguration der Archive, entweder alle oder nur eine Variable
    private $oid;
    public $result;                 // das Array mit den Werten die verarbeitet werden
    public $warnings;               // noch ein array für andere Beobachtungen

    /* minimum init needed
     * wenn Defaultparameter Übergabe , construct liest die OIDs aller Datenwerte mit Archivfunktion in die aggregationConfig ein  
     */
    function __construct($oid=false)
        {
        $this->archiveID = IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
        $this->ipsOps = new ipsOps();

        $result = AC_GetAggregationVariables($this->archiveID,false);
        $this->aggregationConfig=array();
        $this->oid=false;
        if ($oid===false) $this->aggregationConfig=$result;
        else
            {
            $this->oid=$oid;
            foreach ($result as $entry)
                {
                if ($entry["VariableID"]==$oid) $this->aggregationConfig=$entry;    
                }
            }

        // Wertespeicher initialisieren 
        $this->result=array();
        // Beobachtungen Speicher initialisieren
        $this->warnings=array();
        }

    /* aggregationConfig von AC_GetAggregationVariables ausgeben, für alle oder für eine
     *
     */
    public function getConfig()
        {
        return($this->aggregationConfig);
        }

    /* archiveID zurückgeben
     *
     */
    public function getArchiveID()
        {
        return($this->archiveID);
        }

    /* 
     *
     */
    public function getSize()
        {
        return($this->aggregationConfig["RecordCount"]);
        }

    /* archiveOps, getStatus in einer lesbaren Zeile den Status aus der Archive Config einer oder aller Variablen ausgeben 
     *
     */
    public function getStatus($oid=false)
        {
        if ($oid===false)
            {
            $noExist=0;
            //print_R($this->aggregationConfig);
            if (isset($this->aggregationConfig["VariableID"]))
                {
                $result = "Anzahl: ".$this->aggregationConfig["RecordCount"]." Erster Wert: ".date("d.m.Y H:i:s",$this->aggregationConfig["FirstTime"])." Letzter Wert: ".date("d.m.Y H:i:s",$this->aggregationConfig["LastTime"])."\n";
                }
            else
                {            
                foreach ($this->aggregationConfig as $index => $config)
                    {
                    $oid = $config["VariableID"];
                    if (IPS_VariableExists($oid)) $name=IPS_GetName($oid);
                    else 
                        {
                        $name = "!does not exist";
                        $noExist++;
                        }
                    echo str_pad($index,6)."$oid $name \n";
                    }
                $index++;
                $result = "Archive: Insgesamt $index Einträge, davon haben $noExist Einträge keinen Objektnamen mehr.\n";                
                }
            return ($result);
            }
        else
            {
            foreach ($this->aggregationConfig as $entry)
                {
                if ($entry["VariableID"]==$oid) 
                    {
                    $entry;
                    $result = "Anzahl: ".str_pad($entry["RecordCount"],8," ", STR_PAD_LEFT)." Erster Wert: ".date("d.m.Y H:i:s",$entry["FirstTime"])." Letzter Wert: ".date("d.m.Y H:i:s",$entry["LastTime"]);
                    return ($result);                        
                    }
                }                
            }
        return (false);
        }

    /*************************************************************************************
    * archiveOps::getComponentValues
    * alle OIDs die im Array von Component angeführt sind ausgeben
    * das ist eine besonders hilfreiche Ausgabe, derzeit nur in send_status für die historischen Werte verwendet
    * wir suchen geloggte Werte in einem bestimmten Zeitintervall zur besseren Orientierung
    * component ist ein eindimensionales array mit den OIDs aller gemessenen Werte die über eine ArchiveID verfügen
    * endtime ist entweder die erste Minute des aktuellen Tages, oder die aktuelle Uhrzeit 
    *
    ************************************************************************************************/

    function getComponentValues($componentInput=false,$logs=true,$debug=false)
        {
        /* für component ein array aus Werten oder einen einzelnen Wert zulassen */
        if (is_array($componentInput)==false) 
            {
            $component=array();
            if ($componentInput===false) $component[]=$this->oid;
            else $component[]=$componentInput;
            }
        else $component=$componentInput;
        /* für logs false true oder einen Integer Wert zulassen, integer ist die Anzahl der Log werte die ausgegeben wird */
        if ($logs>1) 
            {
            $maxLogsperInterval=$logs;              // zumindest die geforderte Anzahl an Logwerten anzeigen
            }
        else 
            {
            $logs=10;
            $maxLogsperInterval=1;                  // ein Wert reicht aus, max wäre 10
            }

        $result="";
    	$jetzt=time();
        /* endtime ist entweder die erste Minute des aktuellen Tages, oder die aktuelle Uhrzeit 
	    $endtime=mktime(0,1,0,date("m", $jetzt), date("d", $jetzt), date("Y", $jetzt)); // letzter Tag 24:00
         */
        $endtime=$jetzt;
        if ($debug) echo "getComponentValues aufgerufen, endtime ist ".date("d.m.Y H:i:s",$endtime)."\n";  
	    $startday=$endtime-60*60*24*1; /* ein Tag */ 
	    $startweek=$endtime-60*60*24*7; /* 7 Tage, Woche */                    
  	    $startmonth=$endtime-60*60*24*30; /* 30 Tage, Monat */                    
  	    $startyear=$endtime-60*60*24*360; /* 360 Tage, Jahr */                    
        foreach ($component as $oid)
            {   /* Vorwerte ermitteln */
            $result .= "  ".str_pad(IPS_GetName(IPS_GetParent($oid))."/".IPS_GetName($oid),60)." (".$oid.")  ";
		    $werte = @AC_GetLoggedValues($this->archiveID, $oid, $startday, $endtime, 0);
            if ($werte !== false)             
                {
                $count=sizeof($werte); $scale="Day";
                if ($count<$maxLogsperInterval)
                    {
    		        $werte = @AC_GetLoggedValues($this->archiveID, $oid, $startweek, $endtime, 0);
                    $count=sizeof($werte); $scale="Week";
                    if ($count<$maxLogsperInterval)
                        {
    	        	    $werte = @AC_GetLoggedValues($this->archiveID, $oid, $startmonth, $endtime, 0);
                        $count=sizeof($werte); $scale="Month";
                        if ($count<$maxLogsperInterval)
                            {
        	        	    $werte = @AC_GetLoggedValues($this->archiveID, $oid, $startyear, $endtime, 0);
                            $count=sizeof($werte); $scale="Year";
                            }
                        }    
                    }
	    	    $result .= $count." logged per ".$scale;
                }
            else $result .= "no logs available";    

            if ($logs && ($werte !== false) )
                {
                $logCount=0;
        	    foreach($werte as $wert)
						{
                        //if (is_numeric($wert['Value'])==false) print_R($wert);
                        if (is_numeric($wert['Value'])) $result .= "\n     ".date("d.m.y H:i:s",$wert['TimeStamp'])."   ".number_format($wert['Value'], 2, ",", "" );
                        else echo "Fehler, dieser Wert ist keine Zahl : ".json_encode($wert)." \n";
                        if (($logCount++)>$logs) break;
						}
                }        
            $result .= "\n";
            }
        return ($result);    
        }

    /* speichern wie wenn die Daten ein Archive wären
     * verwendet             
     *      $oid = $config["OIdtoStore"];          
     *
     */
    function quickStore($data,$config=array(),$debug=false)
        {
        if ($debug) echo "Use archiveOps::quickstore to enter data.\n";
        foreach ($data as $oidIndex => $result)
            {
            if (isset($config["OIdtoStore"])) $oid = $config["OIdtoStore"];             // oid wird auch ausserhalb geändert

            if ($debug)
                {
                if (@IPS_getName($oidIndex)) echo "Datenspeicher $oidIndex (".IPS_getName($oidIndex).")\n";                // oid muss nicht immer einen Namen haben
                else echo "Datenspeicher $oidIndex \n"; 
                }
            foreach ($result as $function => $entries)    
                {
                if ($debug) echo "  $function   ";
                $f=0;
                if ($function==="Values")  $this->result[$oid][$function]=$data[$oidIndex][$function];
                else $this->result[$oid]["Values"]=$data[$oidIndex];       
                }
            }
        //$this->result=$data;                   // ist nur der Pointer   
        }


    /* archiveOps::showValues
     * es werden die Werte in $werte oder die internen Werte (wenn false) genommen
     * sind damit eigentlich zwei Routinen aber in einer gemeinsamen Funktion: wenn werte ein array ist dann erster Teil der Funktion, wenn werte false ist zweiter Teil der Funktion
     * noch keine Gemeinsamkeiten aktiviert.
     *
     * wenn werte false, hier sind die meisten Entwicklungen passiert:
     *  Verwendung von this->result, function ist immer values, sonst Fehlermeldung
     *  interne Werte result haben Struktur oid->values->[Value,TimeStamp] || [Avg,TimeStamp]
     *
     * Ausgabe, echo von historischen Werten, funktioniert für aggregated und geloggte Werte
     *
     *
     * Ausgabe von historischen Werte mit Berücksichtigung von Duration
     * Problem es fehlt der Nullwert bei geloggten Werten mit Zero Unterdrückung. Kein Problem wenn bei einem Kühlschrank der Verbrauch auf 4W zurückgeht. Aber 0 wird nicht geloggt.
     * Eigentlich ganz einfache Lösung ist es Duration mitzuberücksichtigen. Timestamp[n]+Duration[n] != Timestamp[n+1] bedeutet es gibt Nullwerte dazwischen, einfach als zusätzlichen Wert aufnehmen
     *
     * Config Parameter (mit statistics->setConfiguration bereinigt)
     *      ShowTable
     *          output          [realTable,all]  entweder doecho oder ausgabe als array mit allen Daten oder nur realTable
     *          doecho          [false,true] doecho
     *          align           [monthly,daily,hourly,minutely] den Zeitstempel auf Tages, Stunden, Minutenwerte runterrechnen um leichter Übereinstimmungen zu finden
     *          adjust          den Zeitstempel verschieben
     *          calculate       [delta]
     *          double          [mean,sum]  beim alignment, was passiert mit den doppelten Werten, default ist aufsummieren
     *
     *
     * es fehlt
     *      bei align gibt es noch nicht die Möglichkeit einen Abstand abzugeben, zB 30 Sekunden
     *
     */
    function showValues($werte=false,$configInput=array(),$debug=false)
        {
        $resultShow=array();           // Ausgabe von bereinigten Werten zur weiteren Bearbeitung
        $valuesAdd=array();
        $target=false; $pullwrite=false; $correct=0;    
        $statistics = new statistics();   
        $config = $statistics->setConfiguration($configInput);   
        $doecho=true; $returnRealTable=false;
        if (isset($config["ShowTable"]["output"]))
            {
            if ($config["ShowTable"]["output"]=="realTable") { $returnRealTable=true; $doecho=false;  }  
            if ($config["ShowTable"]["output"]=="all")       { $doecho=false; }  
            }
        if (isset($config["ShowTable"]["doecho"]))
            {
            if ($config["ShowTable"]["doecho"]==true) { $doecho=true;  }  
            }
            
        // einfache Routine
        //foreach ($werte as $wert) echo "   ".date ("d.m.Y H:i:s",$wert["TimeStamp"])."   ".$wert["Value"]."\n";     

        // schönere Routine für echo Tabelle mit einem Wert, mit Avg oder Value, kein Defaultwert als Parameter, es wird eine Tabelle übergeben    
        if (is_array($werte))
            {
            if (count($werte)>1000)
                {
                echo "more than 1000 lines to show, break.\n";
                return (false);
                }
            if ($debug) echo "showValues mit einem Array als Input aufgerufen:\n";
            $timeStamp2=false; $timeStamp1=false;
            foreach ($werte as $wert) 
                {
                if (isset($wert["Avg"]))                // aggregierte Werte
                    {
                    //print_R($wert);
                    $timeStamp=$wert["TimeStamp"];
                    $value=$wert["Avg"];
                    echo "   ".date("d.m.Y H:i:s",$timeStamp);
                    if (isset($wert["Value"])) echo "   Val ".str_pad($wert["Value"],20);
                    echo "   Avg ".str_pad($value,20)."  Min ".$wert["Min"]." ".date("d.m.Y H:i:s",$wert["MinTime"])."  Max ".$wert["Max"]." ".date("d.m.Y H:i:s",$wert["MaxTime"])."   \n";   
                    }
                else                                    // geloggte Werte
                    {
                    // Richtung bestimmen
                    $timeStamp=$wert["TimeStamp"];
                    $value=$wert["Value"];
                    if ($timeStamp1 !==false) 
                        {
                        if ($timeStamp<$timeStamp1)  $direction="down";
                        else $direction="up";            
                        $timeStamp1=$timeStamp;
                        echo "   ".date ("d.m.Y H:i:s",$timeStamp1)."   ".str_pad($value,20)."     \n";   
                        // Zwischenwerte 
                        if ( ($timeStamp2 !==false) && ($timeStamp1 != $timeStamp2) ) echo "   ".date("d.m.Y H:i:s",$timeStamp2)."   ".str_pad(0,20)."     (calculated)\n";
                        if ($direction=="up") $timeStamp2=$wert["TimeStamp"]+$wert["Duration"];
                        else $timeStamp2=$wert["TimeStamp"]-$wert["Duration"];
                        }
                    else echo "   ".date ("d.m.Y H:i:s",$timeStamp)."   ".str_pad($value,20)."     \n";
                    }
                }
            if (isset($wert["Value"])) echo "   $timeStamp2        \n";
            }

        $getValues=array();
        $moreValues=false;
        if ($config["AggregatedValue"] != "Avg") 
            {
            if (is_array($config["AggregatedValue"])) $getValues=$config["AggregatedValue"];
            else $getValues[]=$config["AggregatedValue"];
            $moreValues=true;
            }

        //Darstellung des Result Speicher aus dem archive, das sind dann mehrere oids, synchronisiseren des Zeitstempels und eventuell anpassen erforderlich
        $tabelle=array();
        $double=array();           // beim alignen gibt es mehrere Werte zum selben Zeitpunkt, was sollen wir machen        
        if ($werte===false)
            {
            if ($debug) echo "showValues mit den intern gespeicherten Daten als Input aufgerufen:\n";                
            // tabelle schreiben timestamp oid value
            $oids=array();                                                                                                  // Counter wieviele Messwerte
            foreach ($this->result as $oid => $result) 
                { 
                if ($debug)           
                    {
                    if (@IPS_getName($oid)) echo "Datenspeicher $oid (".IPS_getName($oid).")\n";                // oid muss nicht immer einen Namen haben
                    else echo "Datenspeicher $oid \n";
                    }
                if (isset($oids[$oid])) $oids[$oid]++;                      // Counter wieviele Messwerte erhöhen
                else $oids[$oid]=0;                                         // oder anlegen
                foreach ($result as $function => $entries)    
                    {
                    if ($debug) echo "  $function   ";
                    $f=0;
                    if ($function==="Values")                    // nur den Unterpunkt Values bearbeiten, Means, Info etc nicht
                        {
                        //print_r($entries);
                        if (is_countable($entries))
                            {
                            foreach ($entries as $index => $entry) 
                                {
                                if (isset($entry["TimeStamp"])==false) { echo "warning, unexpected format ".json_encode($entry)."\n"; }
                                $timestamp=$entry["TimeStamp"];
                                if  (isset($config["ShowTable"]))
                                    {
                                    if  (isset($config["ShowTable"]["align"]))    // nur bearbeiten wenn Parameter gesetzt, timestamp auf ganze Tage, Stunden, Minuten runden
                                        {
                                        if ($config["ShowTable"]["align"]=="monthly")  $timestamp = strtotime(date("1.m.Y",$timestamp));
                                        if ($config["ShowTable"]["align"]=="daily")  $timestamp = strtotime(date("d.m.Y",$timestamp));
                                        if ($config["ShowTable"]["align"]=="hourly")  $timestamp = strtotime(date("d.m.Y H:00",$timestamp));
                                        if ($config["ShowTable"]["align"]=="minutely")  $timestamp = strtotime(date("d.m.Y H:i",$timestamp));
                                        if ($config["ShowTable"]["align"]=="interval")
                                            {
                                            $interval=10*60;         // 5 Minuten
                                            if (isset($config["ShowTable"]["aligninterval"])) $interval=$config["ShowTable"]["aligninterval"];
                                            $time=(integer)($timestamp/$interval);    
                                            $timestamp=$time*$interval;
                                            }
                                        }
                                    if  (isset($config["ShowTable"]["adjust"]))    // nur bearbeiten wenn Parameter gesetzt, für eine bestimmte Zahlenreihe den Zeitstempel verschieben
                                        {     
                                        foreach ($config["ShowTable"]["adjust"] as $lookforName => $shiftTime)
                                            {
                                            if (IPS_GetName($oid)==$lookforName)             // Register nach Namen suchen, zB EnergyCounter auf echte Zeit bringen oder 
                                                {
                                                $timestamp = strtotime($shiftTime, strtotime(date("d.m.Y",$timestamp)));   // der Tageszeitstempel dient als Basis und wird mit shiftTime verschoben "+1 month"
                                                }
                                            }
                                        }
                                    if  (isset($config["ShowTable"]["calculate"]["delta"]))    // nur bearbeiten wenn Parameter gesetzt, Deltawerte berechnen
                                        {
                                        echo "Calculate delta with processOnData, not implemented here\n";
                                        }
                                    }
                                if (isset($tabelle[$timestamp][$oid])) 
                                    {
                                    //echo "Doppelter Wert: ".date("d.m.Y H:i",$entry["TimeStamp"])."\n"; 
                                   if (isset($config["ShowTable"]["doubles"]))
                                        { 
                                        if (isset($double[$timestamp][$oid]["Value"]))                                  // das dritte Mal jetzt
                                            {
                                            $double[$timestamp][$oid]["Value"][] = $entry["Value"];
                                            $double[$timestamp][$oid]["Count"]++;
                                            }
                                        else 
                                            {
                                            $double[$timestamp][$oid]["Value"][] = $tabelle[$timestamp][$oid]["Value"];             // neuer Wert
                                            $double[$timestamp][$oid]["Value"][] = $entry["Value"];
                                            $double[$timestamp][$oid]["Count"]=2;
                                            } 
                                        if ($config["ShowTable"]["doubles"]=="add") $entry["Value"] += $tabelle[$timestamp][$oid]["Value"];
                                        elseif ($config["ShowTable"]["doubles"]=="mean")
                                            {
                                            $addx=0;
                                            foreach ($double[$timestamp][$oid]["Value"] as $idx => $addix) $addx += $addix;
                                            $entry["Value"] = $addx/$double[$timestamp][$oid]["Count"];     
                                            }
                                        else $entry["Value"] += $tabelle[$timestamp][$oid]["Value"];
                                        }
                                    }
                                $tabelle[$timestamp][$oid]=$entry;              // Value/Timestamp ist der Originalwert, nicht die alignte Variante
                                $f++;
                                } 
                            }  
                        if ($debug) echo "count $f"; 
                        }
                    elseif ($debug) echo "warning, unexpected category, $function ";
                    if ($debug) echo "\n";
                    }
                }
            //echo "Tabelle hat ".count($tabelle)." Einträge.\n";   
            if (count($tabelle)) ksort($tabelle);                       // eine leere Tabelle muss man nicht sortieren
            ksort($oids);                

            //tabelle Ausgeben, zuerst die Spalten sortieren
            if ($doecho)
                {
                echo "Ausgabe der alignten Tabelle für die obigen Werte:\n";
                echo "   Timestamp                  ";
                foreach ($oids as $oid=>$count) 
                    {
                    echo $oid."         ";
                    }
                echo "\n";
                }

            /* Zeilenweise nach Datumsstempel abarbeiten und darstellen, Zeitstempel sind bereits aligned, fehlende Werte mit *** kennzeichnen
             * tabelle mit timestamp als index und dann oid als index, mögliche oids sind im array oids abgespeichert
             * für jede Zeile feststellen welche oids von den darzustellenden vorhanden sind, immer mit TimeStamp und Value gespeichert
             * erster Wert von oid der fehlt speichert oid in overwrite, mehrere fehlende Werte ist eine Fehlermeldung
             * dann ein Target für den fehlenden Wert suchen
             * 
             */ 
            $correct=0;
            $realtable=array(); $line=0; 
            //$line=count($tabelle)-1;
            foreach ($tabelle as $timeStamp => $entries)
                {
                if ($doecho) echo "   ".date ("d.m.Y H:i:s",$timeStamp)."        ";          
                $overwrite=false; $pullwrite=false;         // für Mechanismus welche Werte fehlen, geändert gehören oder ergänzt werden müssen
                foreach ($oids as $oid=>$count)             // für jede Zeile feststellen welche oids von den darzustellenden vorhanden sind
                    {
                    //echo $oid." ";
                    if (isset($entries[$oid])===false)      // wenn nicht vorhanden *** vergeben, aber TimeStamp nicht setzen, als target für Ersatzwerte markieren
                        {
                        $entries[$oid]=array();
                        $entries[$oid]["Value"]="***";
                        if ($overwrite===false) $overwrite=$oid;                    // overwrite,target geben das target an das überschrieben bzw. neu gesetzt werden muss
                        //else echo "Too many targets for overwrite.\n";
                        $target=$oid;           // für Eintrag in array add
                        }
                    }
                if ($overwrite)             // source für das target suchen
                    {
                    foreach ($oids as $oid=>$count) 
                        {
                        if (isset($entries[$oid]["TimeStamp"]))         // Value hat ja nur Value=*** bekommen, wird nicht gefunden als source for target
                            {
                            //print_R($entries[$oid]);
                            if ($pullwrite===false) 
                                {
                                $pullwrite=$oid;                            // Source gefunden, immer die erste gefundene nehmen
                                //else echo "Too many sources for target to overwrite.\n";
                                if (isset($entries[$oid]["Value"])) $targetValue=$entries[$oid]["Value"];
                                else $targetValue=$entries[$oid]["Avg"];
                                $targetTimeStamp = $entries[$oid]["TimeStamp"];
                                //adjust timestamp if appropriate
                                $adjustSource=false; $adjustTarget=false;
                                if (isset($config["ShowTable"]["adjust"]))         // nur wenn eine Datenreihe verschoben werden soll
                                    {                            
                                    foreach ($config["ShowTable"]["adjust"] as $lookforName => $shiftTime)
                                        {
                                        if (IPS_GetName($pullwrite)==$lookforName) $adjustSource=$shiftTime;         //entweder target oder source werden verschoben
                                        if (IPS_GetName($overwrite)==$lookforName) $adjustTarget=$shiftTime;
                                        }                        
                                    //echo "Abgleichen der Zeitstempel Source: $adjustSource und Target: $adjustTarget ";
                                    if ($adjustSource) $targetTimeStamp = strtotime($adjustSource, strtotime(date("d.m.Y",$entries[$oid]["TimeStamp"])));
                                    else $targetTimeStamp = strtotime(date("d.m.Y",$entries[$oid]["TimeStamp"]));
                                    //if ($adjustTarget) echo "Target cannot be adjusted. Change $shiftTime from + to - or vice versa.\n";
                                    }
                                }
                            $overwrite=false;                                       // sehr gut, gefunden
                            }
                        }
                    }
                if ($overwrite)                     // nicht gut wenn nicht gefunden
                    {
                    echo "Keine Quelle gefunden. Ziel loeschen.\n";
                    $overwrite=false;
                    }
                if ($pullwrite && $target)                      // source für das target gefunden, dort Werte hinzufügen, dazu correct einfach als Index hochzählen
                    {
                    // mit Source oder mit Delta
                    if ($debug>1) echo "Add Data Source \"$pullwrite\" to Target \"$target\" \n";
                    $valuesAdd[$target][$pullwrite][$correct]["Value"]=$targetValue;            // source nicht mehr relevant, sondern nur wo werden die Wert gespeichert
                    $valuesAdd[$target][$pullwrite][$correct]["TimeStamp"]=$targetTimeStamp;
                    $correct++;
                    }    
                // schlussendlich die Anzeige als tabelle
                ksort($entries);
                foreach ($entries as $oid =>$entry)
                    {
                    if (isset($entry["Value"]))   { $wert=nf($entry["Value"],"");  $wert2=$entry["Value"]; }
                    elseif (isset($entry["Avg"])) { $wert=nf($entry["Avg"],"");  $wert2=$entry["Avg"]; }
                    else { $wert="";  $wert2=""; }
                    if ($doecho) echo str_pad($wert,14);
                    if ( $moreValues && (isset($entry["Avg"])) ) 
                        {
                        foreach ($getValues as $valIndex) 
                            {
                            if ($valIndex=="Avg") $realtable[$line][$oid]=$entry[$valIndex]; 
                            else $realtable[$line][$oid.$valIndex]=$entry[$valIndex];   
                            }
                        }
                    else $realtable[$line][$oid]=$wert2;
                    }
                if ($doecho) echo "\n";
                $realtable[$line]["TimeStamp"]=$timeStamp;
                $line++;
                //$line--;
                }       // Zeile für Zeile ausgeben
            $resultShow["realtable"]=$realtable;                  // ausgabefertige version
            $resultShow["table"]=$tabelle;                  // das sind die bereinigten Werte, wahrscheinlich zu gross
            $resultShow["columns"]=$oids;
            $resultShow["add"]=$valuesAdd;
            $resultShow["double"]=$double;            
            }
        if ($returnRealTable) return ($resultShow["realtable"]);
        return ($resultShow);
        }

    /* nach einem historischen Wert mit einem bestimmten Zeitstempel suchen
     * die Werte am besten von showValues übernehmen, dann sind sie bereits bereinigt
     *
     */
    function lookforValues($werte=false,$lookTimeStamp,$debug=false)
        {
        $tabelle=array();           // Ausgabe der Ergebnisse aus dem Speicher
        if (is_array($werte))
            {
            foreach ($werte as $wert) 
                {
                if (isset($wert["TimeStamp"]))
                    {
                    //print_R($wert);
                    $timeStamp=$wert["TimeStamp"];
                    if ($lookTimeStamp===$timeStamp) return($wert);
                    }
                }
            }
        elseif ($werte===false)         //Darstellung des Result Speicher aus dem archive, das sind dann mehrere oids, synchronisiseren des Zeitstempels und eventuell anpassen erforderlich
            {
            // tabelle schreiben timestamp oid value
            $oids=array();
            if (is_countable($this->result))
                {
                foreach ($this->result as $oid => $result) 
                    {
                    //echo "Datenspeicher $oid ".IPS_getName($oid)."\n";            oid muss nicht immer einen Namen haben
                    echo "Datenspeicher $oid \n";
                    if (isset($oids[$oid])) $oids[$oid]++;
                    else $oids[$oid]=0;
                    foreach ($result as $function => $entries)    
                        {
                        if ($function=="Values")
                            {
                            //print_r($entries);
                            foreach ($entries as $index => $entry) 
                                {
                                $timestamp=$entry["TimeStamp"];
                                if ($lookTimeStamp===$timestamp) $tabelle[$oid]=$entry;
                                }   
                            }
                        }
                    }
                }
            }
        return ($tabelle);
        }

    /* archiveOps::getArchivedValues
     * aufgerufen von  getValues wenn Parameter Aggregated auf false steht
     * es gibt keine Funktion die Werte holt, also rund um AC_getLogged was machen
     * Zwischen Start und Endtime werden Werte aus dem Archiv getLogged geholt, es gibt keine 10.000er Begrenzung, allerdings wird der Speicher schnell knapp
     *
     * Es gibt eine manuelle Aggregation die sowohl die Summe als auch den Average und Max/Min berechnen kann. 
     * Die Funktion kann auch die Übergabe von einer 10.000 Tranche zur nächsten
     *    if ($config["manAggregate"]) $config["carryOver"] = $this->manualDailyAggregate($werteTotal,$werte,$config,$debug1);      // werteTotal ist ergebnis, werte ist Input, config 
     *    else {$this->manualDailyEvaluate($werteTotal,$werte,$config,$debug1); $werteTotal = array_merge($werteTotal,$werte); }
     *
     * es wird meansCalc verwendet um die Datenmengen vorab zu analysieren, Ergebnis Auswertung wird am Ende präsentiert
     *
     * config auch qualifizieren, aus der Config werden benötigt
     *      StartTime
     *      EndTime
     *      manAggregate    verwendet manualDailyAggregate
     *
     *
     *
     */
    public function getArchivedValues($oid,$configInput=array(),$debug=false)
        {
        //if ($debug) $debug=false;
        // Konfiguration vorbereiten
        $gaps=false;                        // wen nicht verwendet wird, zumindest definiert
        $remOID=false;  	                // anstelle lokaler Archive, die Archive von einem Remote Server abfragen
        $statistics = new statistics();        
        $config = $statistics->setConfiguration($configInput);          // Konfiguration qualifizieren
        // OID vom Archiv ermitteln
        if (is_numeric($oid)) $aggType = AC_GetAggregationType($this->archiveID, $oid);
        else
            {
            if ($debug) echo "getArchivedValues($oid, benötigt Analyse wo der Wert gespeichert ist und welche OID er hat.\n"; // String Variable, wahrscheinlich im Format Server::VariableName
            $result = explode("::",$oid);
            $size = sizeof($result);
            if ($size==2)
                {
                $Configuration=array();
                $remServer	  = RemoteAccessServerTable(2,$debug);
                if (isset($remServer[$result[0]])) $url=$remServer[$result[0]]["Url"];
                else return (false);
                $rpc = new JSONRPC($url);
                if ($debug) echo "Server $url : ".$rpc->IPS_GetName(0)." Search for Name at Program.IPSLibrary.data.core.IPSComponent.Counter-Auswertung\n";
                $prgID=$rpc->IPS_GetObjectIDByName("Program",0);
                $ipsID=$rpc->IPS_GetObjectIDByName("IPSLibrary",$prgID);
                $dataID=$rpc->IPS_GetObjectIDByName("data",$ipsID);
                $coreID=$rpc->IPS_GetObjectIDByName("core",$dataID);
                $compID=$rpc->IPS_GetObjectIDByName("IPSComponent",$coreID);
                $CounterAuswertungID=$rpc->IPS_GetObjectIDByName("Counter-Auswertung",$compID);
                $remOID=@$rpc->IPS_GetObjectIDByName($result[1],$CounterAuswertungID);
                if ($remOID===false) return(false);
                $archiveHandlerID = $rpc->IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
                $aggType = $rpc->AC_GetAggregationType($archiveHandlerID,$remOID);
                }
            else 
                {
                $prgID=IPS_GetObjectIDByName("Program",0);
                $ipsID=IPS_GetObjectIDByName("IPSLibrary",$prgID);
                $dataID=IPS_GetObjectIDByName("data",$ipsID);
                $coreID=IPS_GetObjectIDByName("core",$dataID);
                $compID=IPS_GetObjectIDByName("IPSComponent",$coreID);
                $CounterAuswertungID=IPS_GetObjectIDByName("Counter-Auswertung",$compID);
                $oid=@IPS_GetObjectIDByName($result[0],$CounterAuswertungID);
                if ($oid===false) return(false);
                $aggType = AC_GetAggregationType($this->archiveID, $oid);
                }
            }
        if ($debug) 
            {
            echo "getArchivedValues($oid,".json_encode($configInput)."...)\n";
            echo "manuelle Aggregation wird durchgeführt: ".json_encode($config["manAggregate"])."\n";
            echo "Aggregation Type des Archives ist ".($aggType?"Zähler":"Standard")."\n";
            }

        $werteTotal=array(); 
        //print_R($config);   
        $this->configStartEndTime($config);         // transforms config Start/Endtime to Unixtime

        /* Mittelwertberechnung von analyseValues verwenden und vorbereiten */
        $means=array();                                          // Speicherplatz im Ergebnis zur Verfügung stellen
        $config["Means"]["Full"]   = new meansCalc($means, "Full");       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
        $config["Means"]["Day"]    = new meansCalc($means, "Day",2000);                           // Ergebnis in means[Day]
        $maxminFull = $config["Means"]["Full"];
        $maxminDay = $config["Means"]["Day"];

        $config["carryOver"]=array();
        $config["counter"]=$aggType;                        // aufpassen Aggregation ist anders
        if ($config["maxDistance"]>0)                       // Eventuell Gapanalyse machen
            {
            if ($debug) echo "Do distance check for more than ".$config["maxDistance"]." hours before cleanup Data and store.\n";
            $gaps=array();    
            $config["Gaps"] = new gapsEval($gaps, "Hours",$config,$debug);       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
            }
        $starttime = $config["StartTime"]; $endtime = $config["EndTime"];
        $debug1=false;
        // als werte vom Archive einlesen und als werteTotal abspeichern, Umweg notwendig wegen manueller Aggregation
        do  {   // es könnten mehr als 10.000 Werte sein,   Abfrage generisch lassen
            if ($remOID) 
                {
                $werte = @$rpc->AC_GetLoggedValues($archiveHandlerID, $remOID, $starttime, $endtime, 0);
                }
            else $werte = @AC_GetLoggedValues($this->archiveID, $oid, $starttime, $endtime, 0);
            if ( ($werte !== false) && (count($werte)>0) )
                {
                //print_r($werte);
                //if ($debug) echo "AC_GetLoggedValues von ".date("d.m.Y H:i:s",$starttime)." bis ".date("d.m.Y H:i:s",$endtime)."\n";
                $firstTime = $werte[array_key_last($werte)]["TimeStamp"];
                $lastTime  = $werte[array_key_first($werte)]["TimeStamp"];
                if ($debug) echo "   Read batch from ".date("d.m.Y H:i:s",$firstTime)."  to  ".date("d.m.Y H:i:s",$lastTime)." with ".count($werte)." Values.\n";
                $endtime=$firstTime-1;                  // keine doppelten Werte, eine Sekunde abziehen 
                if ($config["manAggregate"]) $config["carryOver"] = $this->manualDailyAggregate($werteTotal,$werte,$config,$debug1);      // getArchivedValues, werteTotal ist ergebnis, werte ist Input, config 
                else 
                    {
                    $this->manualDailyEvaluate($werteTotal,$werte,$config,$debug1);      // werteTotal ist ergebnis, werte ist Input, config
                    $werteTotal = array_merge($werteTotal,$werte);
                    }
                }
            else 
                {
                if ($config["Warning"]) echo "Warning, retrieving Logging Data for $oid from ".$config["StartTime"]." to ".$config["EndTime"]." results to empty or fail.\n";
                $werte=array();
                }
            } while (count($werte)==10000);

        $maxminFull->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
        $maxminDay->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
        if ($debug) 
            {
            echo "Ergebnis getArchivedValues Count ".count($werteTotal)."\n";
            if (count($werteTotal)<20) 
                {
                foreach ($werteTotal as $index => $wert) echo "$index ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   ".$wert["Value"]."\n";
                }
            //print_r($means);
            $maxminFull->print();
            $maxminDay->print();
            if ($gaps) print_r($gaps);                  // werden sonst nicht weiter verwendet
            }
        if ($gaps) $this->warnings=$gaps;
        return($werteTotal);
        }

    /* archiveOps::getArchivedCounters
     * aufgerufen von  getValues wenn Parameter "DataType auf Counter steht
     * noch nicht implmentiert, fork von getArchivedValues
     * geht auch mit manAggregate=daily
     *
     * es gibt keine Funktion die Werte holt, also rund um AC_getLogged was machen
     * Zwischen Start und Endtime werden Werte aus dem Archiv getLogged geholt, es gibt keine 10.000er Begrenzung, allerdings wird der Speicher schnell knapp
     * es gibt eine manuelle Aggregation die sowohl die Summe als auch den Average und Max/Min berechnen kann. Die Funktion kann auch die Übergabe von einer 10.000 Tranche zurnächsten
     *
     * es wird meansCalc verwendet um die Datenmengen vorab zu analysieren, Ergebnis Auswertung wird am Ende präsentiert
     *
     * config auch qualifizieren, aus der Config werden benötigt
     *      StartTime
     *      EndTime
     *      manAggregate    verwendet manualDailyAggregate zum Aggregieren
     *
     *
     * Return Wert sind werteTotal, diese werden aus dem Input Werten erzeugt
     *
     */
    public function getArchivedCounters($oid,$configInput=array(),$debug=false)
        {
        //if ($debug) $debug=false;
        // Konfiguration vorbereiten
        $gaps=false;                        // wen nicht verwendet wird, zumindest definiert
        $remOID=false;  	                // anstelle lokaler Archive, die Archive von einem Remote Server abfragen
        $statistics = new statistics();        
        $config = $statistics->setConfiguration($configInput);          // Konfiguration qualifizieren
        // OID vom Archiv ermitteln
        if (is_numeric($oid)) $aggType = AC_GetAggregationType($this->archiveID, $oid);
        else
            {
            if ($debug) echo "getArchivedValues($oid, benötigt Analyse wo der Wert gespeichert ist und welche OID er hat.\n"; // String Variable, wahrscheinlich im Format Server::VariableName
            $result = explode("::",$oid);
            $size = sizeof($result);
            if ($size==2)
                {
                $Configuration=array();
                $remServer	  = RemoteAccessServerTable(2,$debug);
                if (isset($remServer[$result[0]])) $url=$remServer[$result[0]]["Url"];
                else return (false);
                $rpc = new JSONRPC($url);
                if ($debug) echo "Server $url : ".$rpc->IPS_GetName(0)." Search for Name at Program.IPSLibrary.data.core.IPSComponent.Counter-Auswertung\n";
                $prgID=$rpc->IPS_GetObjectIDByName("Program",0);
                $ipsID=$rpc->IPS_GetObjectIDByName("IPSLibrary",$prgID);
                $dataID=$rpc->IPS_GetObjectIDByName("data",$ipsID);
                $coreID=$rpc->IPS_GetObjectIDByName("core",$dataID);
                $compID=$rpc->IPS_GetObjectIDByName("IPSComponent",$coreID);
                $CounterAuswertungID=$rpc->IPS_GetObjectIDByName("Counter-Auswertung",$compID);
                $remOID=@$rpc->IPS_GetObjectIDByName($result[1],$CounterAuswertungID);
                if ($remOID===false) return(false);
                $archiveHandlerID = $rpc->IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
                $aggType = $rpc->AC_GetAggregationType($archiveHandlerID,$remOID);
                }
            else 
                {
                $prgID=IPS_GetObjectIDByName("Program",0);
                $ipsID=IPS_GetObjectIDByName("IPSLibrary",$prgID);
                $dataID=IPS_GetObjectIDByName("data",$ipsID);
                $coreID=IPS_GetObjectIDByName("core",$dataID);
                $compID=IPS_GetObjectIDByName("IPSComponent",$coreID);
                $CounterAuswertungID=IPS_GetObjectIDByName("Counter-Auswertung",$compID);
                $oid=@IPS_GetObjectIDByName($result[0],$CounterAuswertungID);
                if ($oid===false) return(false);
                $aggType = AC_GetAggregationType($this->archiveID, $oid);
                }
            }
        if ($debug) 
            {
            echo "getArchivedValues($oid,".json_encode($configInput)."...)\n";
            echo "manuelle Aggregation wird durchgeführt: ".json_encode($config["manAggregate"])."\n";
            echo "Aggregation Type des Archives ist ".($aggType?"Zähler":"Standard")."\n";
            }

        $werteTotal=array(); 
        //print_R($config);   
        $this->configStartEndTime($config);         // transforms config Start/Endtime to Unixtime

        /* Mittelwertberechnung von analyseValues verwenden und vorbereiten */
        $means=array();                                          // Speicherplatz im Ergebnis zur Verfügung stellen
        $config["Means"]["Full"]   = new meansCalc($means, "Full");       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
        $config["Means"]["Day"]    = new meansCalc($means, "Day",2000);                           // Ergebnis in means[Day]
        $maxminFull = $config["Means"]["Full"];
        $maxminDay = $config["Means"]["Day"];

        $config["carryOver"]=array();
        $config["counter"]=$aggType;                        // aufpassen Aggregation ist anders
        if ($config["maxDistance"]>0)                       // Eventuell Gapanalyse machen
            {
            if ($debug) echo "Do distance check for more than ".$config["maxDistance"]." hours before cleanup Data and store.\n";
            $gaps=array();    
            $config["Gaps"] = new gapsEval($gaps, "Hours",$config,$debug);       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
            }
        $starttime = $config["StartTime"]; $endtime = $config["EndTime"];
        $debug1=false;
        // als werte vom Archive einlesen und als werteTotal abspeichern, Umweg notwendig wegen manueller Aggregation
        do  {   // es könnten mehr als 10.000 Werte sein,   Abfrage generisch lassen, endtime wird upgedated
            if ($remOID) 
                {
                $werte = @$rpc->AC_GetLoggedValues($archiveHandlerID, $remOID, $starttime, $endtime, 0);
                }
            else $werte = @AC_GetLoggedValues($this->archiveID, $oid, $starttime, $endtime, 0);
            if ( ($werte !== false) && (count($werte)>0) )
                {
                //print_r($werte);
                //if ($debug) echo "AC_GetLoggedValues von ".date("d.m.Y H:i:s",$starttime)." bis ".date("d.m.Y H:i:s",$endtime)."\n";
                $firstTime = $werte[array_key_last($werte)]["TimeStamp"];
                $lastTime  = $werte[array_key_first($werte)]["TimeStamp"];
                if ($debug) echo "   Read batch from ".date("d.m.Y H:i:s",$firstTime)."  to  ".date("d.m.Y H:i:s",$lastTime)." with ".count($werte)." Values.\n";
                $endtime=$firstTime-1;                  // keine doppelten Werte, eine Sekunde abziehen 
                if ($config["manAggregate"]) $config["carryOver"] = $this->manualDailyAggregate($werteTotal,$werte,$config,$debug1);      // getArchivedCounters, werteTotal ist ergebnis, werte ist Input, config 
                else 
                    {
                    $this->manualDailyCounterEvaluate($werteTotal,$werte,$config,$debug);      // werteTotal ist ergebnis, werte ist Input, config
                    //$werteTotal = array_merge($werteTotal,$werte);
                    }
                }
            else 
                {
                if ($config["Warning"]) echo "Warning, retrieving Logging Data for $oid from ".$config["StartTime"]." to ".$config["EndTime"]." results to empty or fail.\n";
                $werte=array();
                }
            } while (count($werte)==10000);

        $maxminFull->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
        $maxminDay->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
        if ($debug) 
            {
            echo "Ergebnis getArchivedValues Count ".count($werteTotal)."\n";
            if (count($werteTotal)<20) 
                {
                foreach ($werteTotal as $index => $wert) echo "$index ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   ".$wert["Value"]."\n";
                }
            //print_r($means);
            $maxminFull->print();
            $maxminDay->print();
            if ($gaps) print_r($gaps);                  // werden sonst nicht weiter verwendet
            }
        if ($gaps) $this->warnings=$gaps;
        return($werteTotal);
        }

    /* archiveOps::getArchivedAggregates
     * es gibt keine Funktion die Werte holt, also rund um AC_getAggregated was machen
     *
     *  aus der Config werden benötigt
     *      StartTime
     *      EndTime
     *      Aggregate
     *
     * statt TimeStamp Value gibt es mehr Informationen
     *      [Duration] => 57554                             // Dauer bis zum nächsten Wert oder aktueller Uhrzeit
            [TimeStamp] => 1698098400
            [Avg] => 14,463310977517
            [MinTime] => 1698103676
            [Min] => 13,7
            [MaxTime] => 1698147028
            [Max] => 15,2
     *
     */
    public function getArchivedAggregates($oid,$configInput=array(),$debug=false)
        {
        $remOID=false;  	                // anstelle lokaler Archive, die Archive von einem Remote Server abfragen
        $statistics = new statistics();                
        $config = $statistics->setConfiguration($configInput);
        $aggreg=$this->configAggregated($config["Aggregated"]); 
        $this->configStartEndTime($config);         // transforms config Start/Endtime to Unixtime
        $werte   = @AC_GetAggregatedValues($this->archiveID, $oid, $aggreg, $config["StartTime"], $config["EndTime"], 0);             // 0 unlimited  
        if ($debug) 
            {
            echo "      getArchivedAggregates, read ".sizeof($werte)." values from $oid with agg type $aggreg. From ".$config["StartTime"]." to ".$config["EndTime"]."\n";
            if (sizeof($werte)<10) print_r($werte);
            }
        if (isset($config["manAggregate"])) 
            {
            if ($debug) echo "      addition manual aggregate needed : ".json_encode($config["manAggregate"])."\n";
            $werteAgg=$this->getArchivedData($werte,$config,$debug);
            return ($werteAgg);
            }
        return ($werte);
        }

    /* archiveOps::getArchivedData
     * aufgerufen von  getValues wenn Parameter Aggregated auf false steht
     * es gibt keine Funktion die Werte holt, also rund um AC_getLogged was machen
     * Zwischen Start und Endtime werden Werte aus dem Archiv getLogged geholt, es gibt keine 10.000er Begrenzung, allerdings wird der Speicher schnell knapp
     *
     * Es gibt eine manuelle Aggregation die sowohl die Summe als auch den Average und Max/Min berechnen kann. 
     * Die Funktion kann auch die Übergabe von einer 10.000 Tranche zur nächsten
     *    if ($config["manAggregate"]) $config["carryOver"] = $this->manualDailyAggregate($werteTotal,$werte,$config,$debug1);      // werteTotal ist ergebnis, werte ist Input, config 
     *    else {$this->manualDailyEvaluate($werteTotal,$werte,$config,$debug1); $werteTotal = array_merge($werteTotal,$werte); }
     *
     * es wird meansCalc verwendet um die Datenmengen vorab zu analysieren, Ergebnis Auswertung wird am Ende präsentiert
     *
     * config auch qualifizieren, aus der Config werden benötigt
     *      StartTime
     *      EndTime
     *      manAggregate    verwendet manualDailyAggregate
     *
     *
     *
     */
    public function getArchivedData($werte,$configInput=array(),$debug=false)
        {
        //if ($debug) $debug=false;
        // Konfiguration vorbereiten
        $gaps=false;                        // wen nicht verwendet wird, zumindest definiert
        $remOID=false;  	                // anstelle lokaler Archive, die Archive von einem Remote Server abfragen
        $statistics = new statistics();        
        $config = $statistics->setConfiguration($configInput);          // Konfiguration qualifizieren
        // OID vom Archiv ermitteln
        if ($debug) 
            {
            if ($debug>1) echo "   getArchivedData(Array,".json_encode($configInput)."...)\n";          
            else echo "   getArchivedData(Array, ...)\n";
            echo "      manuelle Aggregation wird durchgeführt: ".json_encode($config["manAggregate"])."\n";
            //echo "      input ".sizeof($werte)." Eintraege.\n";
            }

        $werteTotal=array(); 
        //print_R($config);   
        $this->configStartEndTime($config);         // transforms config Start/Endtime to Unixtime

        /* Mittelwertberechnung von analyseValues verwenden und vorbereiten */
        $means=array();                                          // Speicherplatz im Ergebnis zur Verfügung stellen
        $config["Means"]["Full"]   = new meansCalc($means, "Full");       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
        $config["Means"]["Day"]    = new meansCalc($means, "Day",2000);                           // Ergebnis in means[Day]
        $maxminFull = $config["Means"]["Full"];
        $maxminDay = $config["Means"]["Day"];

        $config["carryOver"]=array();
        $config["counter"]=0;                                   // aufpassen Aggregation ist anders
        if ($config["maxDistance"]>0)                       // Eventuell Gapanalyse machen
            {
            if ($debug) echo "Do distance check for more than ".$config["maxDistance"]." hours before cleanup Data and store.\n";
            $gaps=array();    
            $config["Gaps"] = new gapsEval($gaps, "Hours",$config,$debug);       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
            }
        $starttime = $config["StartTime"]; $endtime = $config["EndTime"];
        $debug1=$debug;          // manual Debug setup

        if ( ($werte !== false) && (count($werte)>0) )
            {
            //print_r($werte);
            //if ($debug) echo "AC_GetLoggedValues von ".date("d.m.Y H:i:s",$starttime)." bis ".date("d.m.Y H:i:s",$endtime)."\n";
            $firstTime = $werte[array_key_last($werte)]["TimeStamp"];
            $lastTime  = $werte[array_key_first($werte)]["TimeStamp"];
            if ($debug) echo "      Read batch from ".date("d.m.Y H:i:s",$firstTime)."  to  ".date("d.m.Y H:i:s",$lastTime)." with ".count($werte)." Values.\n";
            $endtime=$firstTime-1;                  // keine doppelten Werte, eine Sekunde abziehen 

            if ($config["manAggregate"]) $config["carryOver"] = $this->manualDailyAggregate($werteTotal,$werte,$config,$debug1);      // getArchivedData,werteTotal ist ergebnis, werte ist Input, config 
            else 
                {
                $this->manualDailyEvaluate($werteTotal,$werte,$config,$debug1);      // werteTotal ist ergebnis, werte ist Input, config
                $werteTotal = array_merge($werteTotal,$werte);
                }
            }
        else 
            {
            if ($config["Warning"]) echo "Warning, retrieving Logging Data from ".$config["StartTime"]." to ".$config["EndTime"]." results to empty or fail.\n";
            $werte=array();
            }

        $maxminFull->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
        $maxminDay->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
        if ($debug) 
            {
            echo "Ergebnis getArchivedValues Count ".count($werteTotal)."\n";
            if (count($werteTotal)<20) 
                {
                foreach ($werteTotal as $index => $wert) echo "$index ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   ".$wert["Value"]."\n";
                }
            //print_r($means);
            $maxminFull->print();
            $maxminDay->print();
            if ($gaps) print_r($gaps);                  // werden sonst nicht weiter verwendet
            }
        if ($gaps) $this->warnings=$gaps;
        return($werteTotal);
        }

    /* archiveOps::evalConfigmanAgg
     * manAggregate kann Zusatzparameter:  
     *      hourly,             manAggregate=0,increment=0
     *      4hours              manAggregate=40,increment=0
     *      daily               manAggregate=1,increment=0
     *      weekly              manAggregate=2,increment=1       
     *      monthly             manAggregate=3,increment=1
     * manAggregate kann auch Array:
     *
     *
     */
    private function evalConfigmanAgg(&$config,$debug=false)
        {
        if (isset(($config["manAggregate"]))===false) $config["manAggregate"]=true;
        $show=0; $format=0;
        if (is_array($config["manAggregate"]))
            {
            //$debug=true;
            if (isset($config["manAggregate"]["Show"])) $show=$config["manAggregate"]["Show"];
            if (isset($config["manAggregate"]["Format"])) $format=$config["manAggregate"]["Format"];
            if ($debug) print_R($config["manAggregate"]);
            switch (strtoupper($config["manAggregate"]["Aggregate"]))
                {
                case "HOURLY":
                    $manAggregate=0;
                    $increment=0;                       // unterschiedliche Funktionen bei der Integration der Werte, geeignet für 15 Minutenwerte     
                    break;
                case "4HOURS":
                    $manAggregate=40;
                    $increment=0;                       // unterschiedliche Funktionen bei der Integration der Werte, geeignet für 15 Minutenwerte     
                    break;
                case "DAILY":
                    $manAggregate=1;
                    $increment=0;                       // unterschiedliche Funktionen bei der Integration der Werte, 0 geeignet für 15 Minutenwerte     , 3 für temperaturwerte
                    break;
                case "WEEKLY";
                    $manAggregate=2;
                    $increment=1;                       
                    break;
                case "MONTHLY";
                    $manAggregate=3;         
                    $increment=1;
                    break; 
                default:
                    echo "Warning, do not understand : ".json_encode($config["manAggregate"])."  \n";
                    $manAggregate=1;
                    $increment=0; 
                    break;                    
                }
            }
        else
            {
            switch (strval($config["manAggregate"]))
                {
                case "0":
                case "hourly":
                    $manAggregate=0;
                    $increment=0;                       // unterschiedliche Funktionen bei der Integration der Werte, geeignet für 15 Minutenwerte     
                    break;
                case "4hours":
                    $manAggregate=40;
                    $increment=0;                       // unterschiedliche Funktionen bei der Integration der Werte, geeignet für 15 Minutenwerte     
                    break;
                case "1":
                case "daily":
                    $manAggregate=1;
                    $increment=0;                       // unterschiedliche Funktionen bei der Integration der Werte, geeignet für 15 Minutenwerte     
                    break;
                case "2":
                case "weekly";
                    $manAggregate=2;
                    $increment=1;                       
                    break;
                case "3":
                case "monthly";
                    $manAggregate=3;         
                    $increment=1;
                    break;                    
                case "4":
                case "yearly";
                    $manAggregate=4;         
                    $increment=1;
                    break;                
                default:
                    echo "Warning, do not understand \"".strval($config["manAggregate"])."\", expect hourly/daily/weekly/monthly.\n";
                    $manAggregate=1;
                    $increment=0; 
                    break;
                }
            if ($debug) echo "manAggregate is configured with ".$config["manAggregate"]." converted to internal modes :  manAggregate $manAggregate und increment $increment.\n";                
            }

        $result = [ "manAggregate" => $manAggregate, "increment" => $increment, "show" => $show, "format" => $format];
        return ($result);
        }

    private function setConfigmanAgg($config)
        {
        $manAggregate=0;
        $increment=0; 
        if (isset($config["manAggregate"])) $manAggregate=$config["manAggregate"];
        if (isset($config["increment"])) $increment=$config["increment"];
        return ([$manAggregate,$increment]);
        }

    private function setConfigmanAggShow($config)
        {
        $show=0; $format=0;
        if (isset($config["show"])) $show=$config["show"];
        if (isset($config["format"])) $format=$config["format"];
        return ([$show,$format]);
        }

    /* archiveOps::manualDailyAggregate
     * zum Check die Datenflut in verschiedenen Perioden zusammenzählen. Die Symcon Aggregate Funktionen sind dafür nicht so wirklich geeignet.
     * ich habe regelmaessige Werte und die will ich zusammenzählen, keinen Mittelwert. Das ist nicht so einfach mit Symcon hinzubekommen.
     * mit Increment kann ich die Methode des Aggregieren einstellen.
     * 
     * zusätzlich zum Daily Aggreagate gibt es auch wöchentliche oder monatliche Auswertungen 
     * das Ergebnis wird im Array result gespeichert, return ist etwas anderes, das Ergebnis
     * result wird wenn nicht leer einfach länger, zeitlich und nach Index wird einfach hinten dran angehängt, index = 0,1,2....n
     *
     * Die Funktion kann auch die Übergabe von einer 10.000 Tranche zur nächsten
     *    if ($config["manAggregate"]) $config["carryOver"] = $this->manualDailyAggregate($werteTotal,$werte,$config,$debug1);      // werteTotal ist ergebnis, werte ist Input, config 
     *    else {$this->manualDailyEvaluate($werteTotal,$werte,$config,$debug1); $werteTotal = array_merge($werteTotal,$werte); }
     *     
     * config Einstellungen
     *      manAggregate        hourly, 4hours, daily, weekly, monthly
     *                          array wäre auch möglich für detailliertere Aufgabenstellungen, tbd
     *      carryOver           Übertrag, wenn der halbe Tag noch nicht fertig wird die bisherige Summe als Teil der Konfiguration übergeben
     *      counter             Zähler oder Standard, zusätzliche Information ob die Werte steigen oder nur der Vorschub sind
     *      means.Full          pointer auf die class für die Mittelwertsberechnung
     *      means.Day           pointer auf die class
     *
     * unterschiedliche Arten der Berechnung des Aggregates, Increment = [0,1,2]
     *      0 gut geeignet für 15 Minuten Energiewerte, wird nur bei Daily verwendet
     *      1 für nicht so standardisiserte Werte, keine Berücksichtigung der aufgelaufenen Werte zwischen den Einzelwerten
     *      2 für Zählerwerte, Differenz ist die Aggregation
     *
     */
    public function manualDailyAggregate(&$result,$werte,$config,$debug=false)
        {
        //$debug=true;            // overwrite for failure analysis

        // Configuration config klären
        if (is_array($result)===false) return (false);                  // $result wird als array übergeben, damit kann man mehrere Ergebnisse zusammenfassen

        $configAgg = $this->evalConfigmanAgg($config); 
        [$show,$format]=$this->setConfigmanAggShow($configAgg);
        if ($debug===false) 
            {
            $debug=$show; 
            if ($show) echo "New Debug is $show. Format is $format \n";
            }    
        [$manAggregate,$increment]=$this->setConfigmanAgg($configAgg);
        if ($debug) echo "manualDailyAggregate aufgerufen mit ".json_encode($configAgg).". ($manAggregate,$increment) \n";

        // mit welchem Index hängen wir die Daten an die bestehenden dran
        if (count($result)==0) $index=0;              // Wir brauchen einen Index zum abspeichern der Werte, wenn leer beginnen wir mit 0
        else
            {
            // ersten und letzten Key rausfinden und den Zeitstempel dazu
            $lastkey     = array_key_last($result);
            $firstkey    = array_key_first($result);
            $pastTime    = $result[$lastkey]["TimeStamp"];
            $futureTime  = $result[$firstkey]["TimeStamp"];
            if ($debug) echo "   Input batch data from ".date("d.m.Y H:i:s",$pastTime)." ($lastkey)  to  ".date("d.m.Y H:i:s",$futureTime)." ($firstkey) with ".count($werte)." Values.\n";
            $index=$lastkey+1;
            }

        // Vorbereiten der Datenbearbeitung
        $initial=true; 
        $display=$debug;                                //$display=$debug;
        $zaehler=0; $gepldauer=0; $showAggCount=0;
        $prevdirection=false;                           // Richtungserkennung

        if (isset($config["carryOver"]["Value"])) $ergebnis=$config["carryOver"]["Value"];
        else $ergebnis=0;
        if (isset($config["carryOver"]["Max"])) { $max=$config["carryOver"]["Max"]; $maxTime=$config["carryOver"]["MaxTime"]; }
        else $max=false;
        if (isset($config["carryOver"]["Min"])) { $min=$config["carryOver"]["Min"]; $maxTime=$config["carryOver"]["MinTime"]; }
        else $min=false;
        if (isset($config["carryOver"]["countPeriode"])) $countPeriode=$config["carryOver"]["countPeriode"];
        else  $countPeriode=0;
 
        if (isset(($config["counter"]))===false) $aggType=0;
        else $aggType=$config["counter"];
        if ($aggType==1) $increment=2; 


        $maxmin=array();                                    // Speicherplatz zur Verfügung stellen
        if (isset($config["Means"]["Full"])) $maxminFull = $config["Means"]["Full"];
        else $maxminFull = new maxminCalc($maxmin,"Full");       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
        if (isset($config["Means"]["Day"])) $maxminDay = $config["Means"]["Day"];
        else $maxminDay = new maxminCalc($maxmin,"Day");
        if ($debug) echo "maxminFull : ".get_class($maxminFull)." , maxminDay : ".get_class($maxminDay)." , updateConfig is next.\n";
        $maxminFull->updateConfig($config);             // Fehlermeldung wenn maxminCalc verwendet wird
        $maxminDay->updateConfig($config);
        
        if (isset($config["Gaps"])) $gaps = $config["Gaps"];            // die class gapsEval
        else $gaps=false;

        if ($debug)
            {
            foreach ($werte as $index => $wert)
                {
                echo "$index ";
                print_R($wert);
                break;
                }
            }

        /* werte ist input und result ist output array
         * unterstützt $maxminFull,$maxminDay,$gaps (wenn configuriert)
         */
        foreach($werte as $id => $wert)            // die Werte analysieren und bearbeiten, Standardfunktionen verwenden
            {
            $maxminFull->addValue($wert);           // processes plain, Avg and Value, can bei maxmin or meansCalc
            $maxminDay->addValue($wert);
            if ($gaps) $gaps->addValue($wert);              // Gaps ermitteln
            
            //if ($debug && ($id>3)) break;

            if (isset($wert['Value']))
                {
                $aktwert=(float)$wert['Value'];
                }
            elseif (isset($wert['Avg']))
                {
                $aktwert=(float)$wert['Avg'];
                }
            $zeit=$wert['TimeStamp'];

            // für Übertrag
            $stunde=date("H", $zeit);
            $tag=date("Ymd", $zeit);                        // zum aggregieren brauchen wir die Änderungen des Tages/Woche, Monat
            $woche=date("YW", $zeit);
            $monat=date("Ym", $zeit);

            if ($initial)       // interne Vorbereitung
                {
                //print_r($wert);
                $initial=false;                 // initial nur einmal aufrufen
                $showAgg=false;                 // Anzeige des Ergebnisses nach Ende einer Periode
                if ($debug) 
                    {
                    echo "   Init, Mode Aggregate/Increment $manAggregate/$increment:\n";
                    echo "   Startzeitpunkt:".date("d.m.Y H:i:s", $wert['TimeStamp'])."\n";
                    $dailyStart = strtotime(date("d.m.Y", $wert['TimeStamp']));
                    $dailyDelay=($wert['TimeStamp']-$dailyStart)/60;
                    echo "   Tagesanfang ist allerdings $dailyDelay Minuten früher. berücksichtigen.\n";
                    echo "   Aktuelle Woche ist $woche\n";
                    }
                $interval=0;  
                $vorigestunde=$stunde;  
                $vorigertag=$tag;
                $vorigeWoche=$woche;
                $vorigeMonat=$monat;
                $disp_vorigertag=$tag;
                $vorigeZeit=$zeit;
                $direction="unknown";
                $neuwert=$aktwert; 
                $altwert2=$aktwert;             // bei Typ Zähler nur die kleinen Änderungen schreiben    
                $altzeit2=$zeit;    
                $count2=0;  
                // ergebnis und countPeriode wird übernommen  
                }
            else 
                {
                if ($vorigeZeit>$zeit) $direction="past";       // höherer Index ist in der Vergangheit
                else $direction="future";
                if ($prevdirection!=$direction) if ($debug) echo "Richtung erkannt : go to $direction \n";
                $prevdirection=$direction;
                }
            /* es hängt von der Richtung ab index 0 ist jetzt heute und index 1 ist jetzt-15min, wir fahren in die Vergangenheit (past), die zeit Werte werden kleiner
             * alter Tag fangt an, zB mit 31.1.1978 23:45 (index 31), hier ist der Wert von 1.2.1978 00:00 (index 30) bis 00:00 enthalten, das bedeutet:
             * wenn neuer Tag erkannt wurde mit dem alten Wert neu beginnen
             *
             * oder umgekehrt 1.1.1970 ist 0 und 15min später ist index 1, wir fahren aus der Vergangenheit in die Zukunft (future)
             * neuer Tag fangt an, zB mit 1.2.1978 00:00 (index 31), hier ist der Wert von 31.1.1978 23:45 (index 30) bis 00:00 enthalten, das bedeutet 
             * wenn neuer Tag erkannt wird mit 0 beginnen und alten Wert zum alten Tag dazuzählen
             *
             */
            $chgOfSpan=false;
            switch ($manAggregate)
                {
                case 0:         // hourly
                    if ($stunde!=$vorigestunde) $chgOfSpan=true;
                    break;
                case 1:
                    if ($tag!=$vorigertag) $chgOfSpan=true;
                    break;
                case 2:
                    if ($woche!=$vorigeWoche) $chgOfSpan=true;
                    break;
                case 3:
                    if ($monat!=$vorigeMonat) $chgOfSpan=true;
                    break;
                case 40:        // every 4 hours
                    if ($stunde!=$vorigestunde) 
                        {
                        $vorigestunde=$stunde;
                        //echo "Stunde voll \n";
                        $interval++;
                        if ($interval==4) $chgOfSpan=true;
                        }
                default:
                    break;
                }

            //if ( ( ($tag!=$vorigertag) && ($manAggregate==1) ) || ( ($woche!=$vorigeWoche) && ($manAggregate==2) ) || ( ($monat!=$vorigeMonat) && ($manAggregate==3) ) )     // Tages/Wochen/Monatswechsel, beim ersten Mal kommt man hier nicht vorbei
            if ($chgOfSpan)
                { 
                $showAgg=true;                      // Ergebnis anzeigen, es gibt einen Übertrag
                //echo "Wechsel Aggregate $manAggregate Mode $increment\n"; 
                //$altwert=$neuwert;
                switch ($increment)         // increment 0 und 1 verwendet für Standard Logging
                    {
                    case 1:                                                     // Standard Logging, Ergebnis wird übernommen
                        $ergebnisTag=$ergebnis;
                        $ergebnis=$aktwert;
                        $result[$index]["TimeStamp"]=$altzeit;
                        $result[$index]["Value"]=$ergebnisTag;      
                        $index++;                                          
                        break;
                    case 2:                 // Zähler Logging
                        $altwert=$neuwert;
                        if ($aktwert<$neuwert)
                            {
                            $ergebnis+=($neuwert-$aktwert);
                            }
                        else
                            {
                            //$ergebnis+=($altwert-$neuwert);
                            //$ergebnis=$aktwert;
                            }
                        $result[$index]["TimeStamp"]=$zeit;
                        $result[$index]["Value"]=($neuwert-$aktwert);
                        $index++;                      
                        $neuwert=$aktwert; 
                        break;
                    case 0:                         // Standard Logging, Statuswert, daher kompletten Bereich zusammenzählen
                    case 3:                         // Value ist der Avg                 
                        if ($direction=="past")
                            {
                            if (true)       // so wie increment 1, geändert damit mit log.Wien zusammenpasst
                                {
                                $ergebnisTag=$ergebnis;                         // geradlinig zählen, alle Werte vom selben Tag zusammenzählen, Zeitstempel ist der Beginn der jeweiligen Einheit
                                $ergebnis=$aktwert;
                                }
                            else            // bisherig
                                {
                                $ergebnisTag=$ergebnis-$altwert;                         // 23:45 vom neuen Tag braucht den 00:00 Wert vom Vortag, wenn wir in die Vergangheit zählen
                                $ergebnis=$altwert+$aktwert;
                                }
                            $result[$index]["TimeStamp"]=$altzeit;
                            $countPeriode--;
                            $count2=$countPeriode;          // eh nur zum anzeigen
                            if ($countPeriode!=0) $average=$ergebnisTag/$countPeriode;            // Fehler abfangen und lieber keinen Wert
                            else $average=0;
                            $countPeriode=2; 
                            if ($debug) echo "Periodenende erkannt, $stunde / $interval Summe Periode: $ergebnisTag Weiter mit : $ergebnis \n";
                            }
                        if ($direction=="future")
                            {
                            $ergebnisTag=$ergebnis+$aktwert;                         // 00:00 vom aktuellen tag waren bereits die Werte des Vortages, rauf wäre es umgekehrt
                            $ergebnis=0;
                            $result[$index]["TimeStamp"]=$zeit;
                            if ($format=="standard")  $result[$index]["TimeStamp"]=$zeit-12*60*60;           // in der Mitte  aber nur von Daily !!!                          
                            $countPeriode++;
                            $count2=$countPeriode;          // eh nur zum anzeigen
                            if ($countPeriode!=0) $average=$ergebnisTag/$countPeriode;
                            else $average=0;
                            $countPeriode=0; 
                            }
                        // Werte übernehmen
                        if ($increment==3) 
                            {
                            $result[$index]["Value"]=$average;
                            $result[$index]["Avg"]=$average;                    // muss auch da sein, dem nachgehen, Warning: Undefined array key "Avg" in C:\ProgramData\Symcon\scripts\IPSLibrary\AllgemeineDefinitionen.inc.php on line 8648
                            }
                        else 
                            {
                            $result[$index]["Value"]=$ergebnisTag;
                            $result[$index]["Avg"]=$average;
                            }
                        $result[$index]["Min"]=$min; $result[$index]["MinTime"]=$minTime; $min=false;
                        $result[$index]["Max"]=$max; $result[$index]["MaxTime"]=$maxTime; $max=false;
                        $index++;
                        break;
                    default:
                    }
                $interval=0;
                $vorigestunde=$stunde;                
                $vorigertag=$tag; 
                $vorigeWoche=$woche;
                $vorigeMonat=$monat;                    
                }
            else                // innerhalb eines Stunde/4Stunden/Tag/Woche/Monat
                {
                $showAgg=false;                    
                /* Übertrag von den vorigen Messwerten sind Ergebnis 
                 * aktwert ist der aktuelle Messwert, bereits oben erfasst, standard format ist float
                 * altzeit ist die aktuelle Zeit des Messwertes
                 *
                 * increment 0 und 2 für intervall daten und increment 1 für aggregierte Werte
                 * neu eingeführt, Bei Statuswert muessen alle Werte agreggiert werden 
                 */
                
                switch ($increment)
                    {
                    case 1:                                         // addiert die werte innerhalb einer Dauer
                        $ergebnis+=$aktwert;
                        $altwert=$aktwert; 
                        $altzeit=$wert['TimeStamp'];                //brauche den Zeitstempel vor der tagesänderung   
                        $count2++;
                        break;                 
                    case 2:                                         // Zähler Logging, es braucht keine Akkumulation
                        $count2++;
                        break;
                    case 0:                                     // Statuswert, daher kompletten Bereich zusammenzählen , für Tageswerte
                    case 3:
                        $ergebnis+=$aktwert;
                        if (($max===false) || ($max<$aktwert)) { $max=$aktwert; $maxTime=$wert['TimeStamp']; } 
                        if (($min===false) || ($min>$aktwert)) { $min=$aktwert; $minTime=$wert['TimeStamp']; } 
                        $altwert=$aktwert; 
                        $altzeit=$wert['TimeStamp'];            //brauche den Zeitstempel vor der tagesänderung
                        //$count2++;
                        $countPeriode++; 
                        break;
                    default:
                    }
                }

            $zaehler+=1;                        // jeden Wert zählen

            if ($display==true)         // Anzeige, optional zum besseren Verständnis
                {
                if ($gepldauer++<200)           // nur die ersten hundert Einträge ausgeben und dann nur mehr den Wechsel
                    {
                    if ($debug) 
                        {
                        echo "   ".date("W d.m.Y H:i:s", $wert['TimeStamp']) . " -> " . str_pad(number_format($aktwert, 3, ".", ""),17);
                        if ($aggType==0) echo " ergibt in Summe: " . str_pad(number_format($ergebnis, 3, ".", ""),17) . "   $countPeriode  $count2   " . PHP_EOL;
                        else 
                            {
                            if ($direction=="future") { $diff=($aktwert-$altwert2); $diffzeit=($zeit-$altzeit2); }
                            else {$diff=($altwert2-$aktwert); $diffzeit=($altzeit2-$zeit); }
                            echo "   $diff ($diffzeit)    $count2".PHP_EOL;
                            }
                        }
                    }
                /* Immer wenn Periode abgeschlossen hier anzeigen, es ist bereits der vorige index-1 Wert, da bereits weitergezählt wurde, Timestamp ist der letzte Zeitstempel vor dem Wechsel
                 */
                if ($showAgg && ($showAggCount++<20))
                    {
                    if ($debug && $showAgg) 
                        {
                        if (isset($result[$index-1]["Avg"])) echo "   ".date("W d.m.Y H:i:s", $result[$index-1]['TimeStamp']) . " ergibt in Summe: " . str_pad(number_format($result[$index-1]["Value"], 3, ".", ""),17)."   ".str_pad(number_format($result[$index-1]["Avg"], 3, ".", ""),17)."  $altwert  $neuwert  $count2". PHP_EOL;
                        else echo "   ".date("W d.m.Y H:i:s", $result[$index-1]['TimeStamp']) . " ergibt in Summe: " . str_pad(number_format($result[$index-1]["Value"], 3, ".", ""),17)."   ".str_pad("",17)."  $altwert  $neuwert  $count2". PHP_EOL;
                        }
                    }
                }
            if ($increment==2) { $altwert2=$aktwert; $altzeit2=$zeit; }          // damit die Differenz in Display noch berechnet werden kann
            }               // Ende foreach werte

        if ($debug)
            {
            echo "Ergebnis mdA [$manAggregate,$increment] : ";
            if (is_array($result))
                {
                echo sizeof($result)."\n"; 
                if (sizeof($result)>0) print_r($result[array_key_first($result)]); 
                }
            else echo $result."\n";
            }

        $carryover=array();
        $carryover["Value"] = $ergebnis;
        $carryover["countPeriode"] = $countPeriode;
        return($carryover);
        }

    /* Alternative zu manualDailyAggregate, wenns nix zum Aggregieren gibt dann zumindest die Grundsätzlichen Evaluierungen machen 
     *
     */
    public function manualDailyEvaluate(&$result,$werte,$config,$debug=false)
        {
        //if (isset(($config["carryOver"]))===false) $ergebnis=0;           // wird nicht verwendet
        //else $ergebnis=$config["carryOver"]["Value"];

        $maxmin=array();                                    // Speicherplatz zur Verfügung stellen
        if (isset($config["Means"]["Full"])) $maxminFull = $config["Means"]["Full"];
        else $maxminFull = new maxminCalc($maxmin,"Full");       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
        if (isset($config["Means"]["Day"])) $maxminDay = $config["Means"]["Day"];
        else $maxminDay = new maxminCalc($maxmin,"Day");
        $maxminFull->updateConfig($config,false);             // Fehlermeldung wenn maxminCalc verwendet wird, über array kommt meansCalc, true extended Debug
        $maxminDay->updateConfig($config);

        if (isset($config["Gaps"])) $gaps = $config["Gaps"];            // die class gapsEval
        else $gaps=false;

        foreach($werte as $wert)            // die Werte analysieren und bearbeiten, Standardfunktionen verwenden
            {
            $maxminFull->addValue($wert);
            $maxminDay->addValue($wert);
            if ($gaps) $gaps->addValue($wert);              // Gaps ermitteln
            }
        $carryover=array();
        //$carryover["Value"] = $ergebnis;
        return($carryover);       
        }


    /* Alternative zu manualDailyAggregate, wenns nix zum Aggregieren gibt dann zumindest die Grundsätzlichen Evaluierungen machen 
     * funktioniert für Counter um Intervalldaten zu generieren und zu evaluieren
     */
    public function manualDailyCounterEvaluate(&$result,$werte,$config,$debug=false)
        {
        //if (isset(($config["carryOver"]))===false) $ergebnis=0;           // wird nicht verwendet
        //else $ergebnis=$config["carryOver"]["Value"];
        if ($debug) echo "manualDailyCounterEvaluate \n";
        $maxmin=array();                                    // Speicherplatz zur Verfügung stellen
        if (isset($config["Means"]["Full"])) $maxminFull = $config["Means"]["Full"];
        else $maxminFull = new maxminCalc($maxmin,"Full");       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
        if (isset($config["Means"]["Day"])) $maxminDay = $config["Means"]["Day"];
        else $maxminDay = new maxminCalc($maxmin,"Day");
        $maxminFull->updateConfig($config,false);             // Fehlermeldung wenn maxminCalc verwendet wird, über array kommt meansCalc, true extended Debug
        $maxminDay->updateConfig($config);

        if (isset($config["Gaps"])) $gaps = $config["Gaps"];            // die class gapsEval
        else $gaps=false;

        $initial=true;
        // mit welchem Index hängen wir die Daten an die bestehenden dran
        if (count($result)==0) $index=0;              // Wir brauchen einen Index zum abspeichern der Werte, wenn leer beginnen wir mit 0
        else
            {
            // ersten und letzten Key rausfinden und den Zeitstempel dazu
            $lastkey     = array_key_last($result);
            $firstkey    = array_key_first($result);
            $pastTime    = $result[$lastkey]["TimeStamp"];
            $futureTime  = $result[$firstkey]["TimeStamp"];
            if ($debug) echo "   Input batch data from ".date("d.m.Y H:i:s",$pastTime)." ($lastkey)  to  ".date("d.m.Y H:i:s",$futureTime)." ($firstkey) with ".count($werte)." Values.\n";
            $index=$lastkey+1;
            }

        foreach($werte as $wert)            // die Werte analysieren und bearbeiten, Standardfunktionen verwenden
            {
            // Intervall bestimmen
            if ($initial)
                {
                $alterWert=$wert["Value"];    
                $initial=false;
                }
            else 
                {
                $result[$index]["Value"]= $alterWert-$wert["Value"];
                if ( ($alterWert>0) && (($wert["Value"]/$alterWert)>40) ) echo "  manualDailyCounterEvaluate, Warning, Change too Big at ".date("d.m.Y H:i:s",$wert["TimeStamp"])." ".$wert["Value"]."/".$alterWert." .\n";
                $result[$index]["TimeStamp"] = $wert["TimeStamp"];
                $alterWert=$wert["Value"]; 
                $maxminFull->addValue($result[$index]);
                $maxminDay->addValue($result[$index]);
                if ($gaps) $gaps->addValue($result[$index]);              // Gaps ermitteln
                //echo "$index ".date("d.m.Y H:i:s",$result[$index]["TimeStamp"])."   ".$result[$index]["Value"]."\n";
                $index++;
                }
            }
        $carryover=array();
        //$carryover["Value"] = $ergebnis;
        return($carryover);       
        }

    /* archiveOps::getValues
     *
     * Parallelfunktion für analyseValues, diese function ist schon etwas weiter entwickelt
     * Get/AnalyseValues,ArchiveOps, Abgrenzung klar, eine kann auch ohne Zeitangabe Werte verarbeiten
     *
     * kann bereits beide Formate, Logged [Value/TimeStamp/Duration] und aggregated [Avg/TimeStamp/Min/Max] , und kann auch ein Array [Value/TimeStamp] verarbeiten
     * abhängig von der Art der Daten wird
     *          ["DataType"]=="Array"       statt einer oid wird ein ganzes array übergeben, getArchivedxx wird nicht aufgerufen
     *          ["DataType"]=="Counter"     die Werte erhöhen sich kontinuierlich
     *
     *
     * zusätzlich wird ein Remote Server Format mit Server::Dateiname unterstützt.
     *
     * verwendete Klassen:
     *      maxminCalc
     *      eventLogEvaluate
     *      meansRollEvaluate
     *
     * Es können Konfigurationen anstelle des logs Parameter übergeben werden, Werden mit setConfiguration ermittelt und bearbeitet, Einstellmöglichkeiten siehe unten 
     *  
     * Es gibt einen Umweg über Werte, dieses array wird zuerst erstellt und erst wenn die Vorbereitung fertig gestellt sind in this->result[oid][Values][]werte umgeschrieben
     * das führt zu einem höheren Speicherverbrauch. lässt sich aber nicht einfach umstellen
     *
     * Werte mit Archive haben möglicherweise keinen 0 Wert sondern die Dauer gibt an wann der Wert nicht mehr da ist. Es wird 0 angenommen und der Wert ergänzt.
     * 
     * Folgende Funktionen werden durchlaufen
     *      Verarbeitung und Vorbereitung Konfiguration, Einlesen der Werte
     *      Schnelleinschätzung und Analyse der erhaltenen Werte, CleanUp und Vorverarbeitung
     *
     * Debug mit verschiedenen Levels, startet bei 0/false und geht weiter, 1 ist Ergebnis Datenanalyse, 2 ist mit Mehrwert
     *
     * Ausgabe von verschiedenen Zusatzfunktionen der Kurvenanalyse
     * Struktur von ResultShares, Index ist der Aktienindexname
     *      Values
     *      MeansRoll
     *          MeansRoll
     *              Month
     *              Week
     *
     *      Description
     *          Max
     *          Min
     *          Latest
     *          Latest-TimeStamp
     *          Interval
     *              Full
     *              Var
     *              Day
     *              Week
     *              Month
     *          Change
     *          Scale
     *          Result
     *          Means
     *          MeansVar []
     *          Trend
     *          StdDev
     *          StdDevRel
     *          StdDevPos
     *          StdDevNeg
     *          eventLog []
     *          ContNeg
     *          CountPos
     *          Count
     *      Info
     *          OID
     *          ID
     *          Name
     *          Stueck
     *          Kosten     
     *
     * Übergebene Parameter
     *
     *  oid                 ist eine OID,  
     *
     * Über die $logs kann eine Konfiguration mitgegeben werden, die Überprüfung der Konfig gehört zur Statistik Klasse
     *
     *  StartTime, EndTime
     *  maxLogsperInterval      1 bedeutet alle Werte bearbeiten
     *  DataType                Archive , Array, Counter
     *  Aggregated              true, hourly, daily, weekly, monthly  nutzt eingebaute Funktion von IP Symcon, liefert Array Min, Max, Avg und Timestamp/Duration dazu
     *  manAggregate            wenn Aggregated false werden die geloggten Werte ausgelesen und dann manuell Aggregiert, siehe getArchivedValues
     *  returnResult            wenn Wert ist DESCRIPTION dann nur den Index Description ausgeben
     *
     *        
     *       EventLog            true
     *       DataType            Archive, Aggregated, Logged
     *           Aggregated      true if dataType is Aggregated, werte false,0,1,2,
     *       manAggregate        Aggregate, 
     *                          Format
     *       KIfeature           none, besondere Auswertungen machen
     *       Split               Split, Änderungen der Skalierung zu einem bestimmten zeitpunkt
     *       OIdtoStore          eine ander OID verwenden als die echte OID
     *
     *       processondata       eigene Unterkonfigurationsgruppe
     *       cleanupdata         eigene Unterkonfigurationsgruppe
        * 
        *       returnResult
        *
        *       meansRoll            ein Wert, diese Anzahl werden als vorwerte für den rollierenden Mittelwert verwendet
        *
        *       suppresszero
        *       maxDistance
        *
        *       StartTime 
        *       EndTime
        *       LogChange
     *
     */
    function getValues($oid,$logs,$debug=false)
        {
        // Konfiguration vorbereiten
        $statistics = new statistics();
        $config = $statistics->setConfiguration($logs);                     // aus logs die config generieren, durch den generellen check gehen und abspeichern
        
        // Orientierung mit Debug
        if ($debug>1) 
            {
            echo "archiveOps::getValues(";
            if (is_array($oid)) echo "array,";
            elseif (is_numeric($oid)) echo "$oid (".IPS_GetName($oid)."),";
            else echo "$oid mit lookfor Name, config";                                          // braucht Zusatzinformation
            echo json_encode($config)."...  aufgerufen.\n";
            echo "   Memorysize from Start onwards: ".getNiceFileSize(memory_get_usage(true),false)."/".getNiceFileSize(memory_get_usage(false),false)."\n"; // 123 kb\n";
            //print_R($config);
            if ($debug>2) return false;
            }

        // Default Ergebnis festlegen 
        $result=array();

        $configMeans=$statistics->getConfigMeansRoll();
        $meansCustom=$configMeans["count"];          // selber die letzten Werte zusammenzählen, nicht nach Datum vergleichen
        $meansCustomName=$configMeans["name"];

        /****************************** Verarbeitung und Vorbereitung Konfiguration, Einlesen der Werte, quick Check ob Ergebnis vorhanden
         */
        if ($config["MemoryLimit"]) ini_set('memory_limit', '128M');                        // können grosse Dateien werden 
        $maxLogsperInterval = $config["maxLogsperInterval"];                // $maxLogsperInterval==1 bedeutet alle Werte bearbeiten

        // Wertebereich festlegen, Vorwerte einlesen, Fehler erkennen und bearbeiten 
        if  ($config["DataType"]=="Array")
            {
            if ($debug>1) $debug1=$debug-1; else $debug1=false;                
            $werte=$oid;
            $oid="Array";           // Ist in Result ein Key, praktischerweise umbenennen
            if (is_array($werte)===false) $werte=false;
            $werte = $this->getArchivedData($werte,$config,$debug1);   
            if ($werte===false) $werte=array();
            if (isset($werte["Description"])) print_R($werte["Description"]); 
            //echo "Ergebnis: "; print_r($werte[array_key_first($werte)]);                    
            }
        elseif  ($config["DataType"]==="Counter")     //logged Werte auslesen, Zählerstände in Vorschübe ändern
            {
            if ($debug>1) $debug1=true; else $debug1=false;
            //$werte = @AC_GetLoggedValues($this->archiveID, $oid, $config["StartTime"], $config["EndTime"], 0);          // kann nur 10000 Werte einlesen
            $werte = $this->getArchivedCounters($oid,$config,$debug1);                //hat keine Begrenzung, bedeutet aber doppelte Speicherung der Daten im memory, kann auch online Aggregierung
            if ($werte===false) $werte=array();
            if (isset($werte["Description"])) print_R($werte["Description"]);
            }
        elseif  ($config["Aggregated"]===false)     //logged Werte auslesen, eventuell manuell aggregieren
            {
            if ($debug>1) $debug1=true; else $debug1=false;
            //$werte = @AC_GetLoggedValues($this->archiveID, $oid, $config["StartTime"], $config["EndTime"], 0);          // kann nur 10000 Werte einlesen
            $werte = $this->getArchivedValues($oid,$config,$debug1);                //hat keine Begrenzung, bedeutet aber doppelte Speicherung der Daten im memory, kann auch online Aggregierung
            if ($werte===false) $werte=array();
            if (isset($werte["Description"])) print_R($werte["Description"]);
            }
        else                // aggregated Archiv auslesen
            {
            if ($debug>1) $debug1=true; else $debug1=false;
            $aggreg=$this->configAggregated($config["Aggregated"]);         // convert String in Config to integer
            //$werte   = @AC_GetAggregatedValues($this->archiveID, $oid, $aggreg, $config["StartTime"], $config["EndTime"], 0);             // 0 unlimited  
            $werte = $this->getArchivedAggregates($oid,$config,$debug1);                //hat keine Begrenzung, wie getArchivedValues nur mit Aggregates, beinhaltet Avg aber auch Min und Max und Time dazu
            $aggType = AC_GetAggregationType($this->archiveID, $oid);
            if ($debug>1) 
                {
                echo "    Aggregated is configured with ".$config["Aggregated"]." converted to parameter $aggreg. Aggregation Type ist ";
                if ($aggType==0) echo "Standard"; else echo "Counter";
                echo ".";
                echo " Range is ".date("d.m.Y H:i",$config["StartTime"])." (".$config["StartTime"].") to ";
                if ($config["EndTime"]==0) echo date("d.m.Y H:i",time());
                else echo date("d.m.Y H:i",$config["EndTime"])." (".$config["EndTime"].").";
                echo "\n";
                }
            }

        if ($werte === false)             
            {
            if ($debug) echo "    $oid (".IPS_GetName($oid).") Ergebnis : no logs available, Value has no history\n";  
            $werte=array();
            }
        else            
            {
            if ($debug>2) 
                {
                echo "    getValues, debug level extended: $debug\n";
                //print_r($werte);
                if (is_array($werte))
                    {
                    if  ($config["DataType"]=="Array") echo "    --> Historie:\n";
                    else echo "    --> Historie des Wertes $oid (".IPS_GetName($oid).") mit aktuellem Wert ".GetValue($oid)." Anzahl  ".count($werte)."  ".($config["Aggregated"]?"Aggregated":"Logged")."\n";
                    $this->showValues($werte);
                    print_r($werte);
                    echo "    <--\n";
                    }
                }
            elseif ($debug>1)  echo "    getValues, debug level normal\n";
            $count = count($werte);
            $duration=0; $span=0;                   //default Werte für ein leeeres Array
            if ($count==0) { if ($config["Warning"]) echo "     Warnung, ein leeres Array übergeben, keine Eintraege gefunden.\n"; }
            else
                {
                $firstTime = $werte[array_key_last($werte)]["TimeStamp"];
                $lastTime  = $werte[array_key_first($werte)]["TimeStamp"];
                if ($maxLogsperInterval==1) $maxLogsperInterval=count($werte);
                $duration = $lastTime - $firstTime;
                $span = $duration/$count;
                }
            if ($debug>1) 
                {
                echo "   --> Ergebnis Abfrage ";
                if ($config["Aggregated"]===false) echo " logged ";
                else                               echo " aggregated ";
                echo " Archiv (getValues): ";
                //print_R($werte[array_key_first($werte)]);
                //print_R(array_key_last($werte));
                }
            }
        $config["maxLogsperInterval"]=$maxLogsperInterval;              // Eintrag überschreiben
        //if (isset($config["Split"])) $debug=true; else $debug=false;

        /****************************** Schnelleinschätzung und Analyse der erhaltenen Werte, CleanUp und Vorverarbeitung 
         *  Reihenfolge
         *      countperIntervalValues
         *      CleanUp mit Preprocess wie zB calculateSplitOnData
         *      ProcessOnData
         *
         */
        $resultIntervals = $this->countperIntervalValues($werte,$debug);        // true Debug, Aufruf von getValues
        if ($resultIntervals===false) return (false);                            // spätestens hier abbrechen, eigentlich schon vorher wenn wir draufkommen dass es kein Array mit historischen Werten gibt
        //print_r($result);
        if ($resultIntervals["order"] == "newfirst") 
            {
            if ($debug>1) echo "   --> Reihenfolge, neuerster Wert zuerst, hat niedrigsten Index, andersrum sortieren.\n";
            krsort($werte);             // andersrum sortieren
            }
        $this->cleanupStoreValues($werte,$oid,$config,$debug);          // Werte von get Values bereinigen und in this->result[$oid][Values] abpeichern, config übernimmt maxLogsperInterval            
        $this->processOnData($oid,$config,$debug);                        // Werte bearbeiten 
        if ($debug>1) echo "Memorysize after calculateSplitOnData: ".getNiceFileSize(memory_get_usage(true),false)."/".getNiceFileSize(memory_get_usage(false),false)."\n"; // 123 kb\n";

        /******************************************* Vorbereitung Berechnung der beschreibenden Werte wie Trend, Mittelwert Analyse */
        /* maxminCalc macht Max Min und Means für den gesamten Zeitbereich */
        $maxmin=array();         // Speicherplatz zur Verfügung stellen
        $maxminFull   = new maxminCalc($maxmin);       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen

        // Event Log, events ist der lokale Speicher für die Ergebnisse 
        $events=array();
        if (isset($this->result[$oid]["Values"]))
            {
            $config["InputValues"]=$this->result[$oid]["Values"];              // <- etwas strange, hier versteckt alle Werte noch einmal zu übergeben
            //print_r($config);
            $eventLogAll = new eventLogEvaluate($events,"All",$config,$debug);             // events ist der Speicherplatz für die Ergebnisse der Berechnungen
            }

        /* Standardabweichung am Monatsmittelwert */
        $sdevSum=0; $sdevSumPos=0; $sdevSumNeg=0;

        /* rollierender Mittelwert, Defaultwerte bereits Teil der Config : TimeStampPos, CalcDirection */
        $meansRoll = new meansRollEvaluate($this->result[$oid]["Values"],$configMeans,($debug>4));                                     // rollierenden Mittelwert berechnen, benötigt das ganze Archiv, Array, false für keine Config, true für Debug
        /* Wertebereich bearbeiten */
        $lateStart=0; 
        $indexCount=0;                              // nur die Werte zählen für die es bereits einen gültigen Monatswert gibt
        $logCount=0;                                // alle Einträge zählen

        $konto=0; $geldwert=0; $depot=0;
        
        $mittelWertMonatZuletzt=false; $mittelWertWocheZuletzt=false;  
        $trendMonat=false;  $trendWoche=false; $trendTag=false;
        if (isset($this->result[$oid]["Values"]))           // gibts überhaupt Werte
            {
            $debugCount=12; $count = count($this->result[$oid]["Values"]);  $debugcheck=2;                    // die ersten 12 Werte anzeigen
            if ($debug>3) echo "Jetzt alle Werte einzeln durchgehen, einen Trend erkennen, Debug level $debug, zeige die ersten $debugCount Werte, Werte mit aufsteigenden Zeitstempel sortiert:\n";
            // Werte in this->result der Reihe nach durchgehen
            foreach ($this->result[$oid]["Values"] as $index => $entry)     // jetzt die Werte durchgehen, Werte sind mit aufsteigenden Zeitstempel sortiert
                {
                $logCount++;    
                $wertAktuell = $statistics->wert($entry);               // nur umrechnen, statistics ist die übergeordnete class

                $maxminFull->addValue($entry);
                $eventLogAll->addValueAsIndex($index);                  // Vorwert, Änderungs Analyse 
                if ($indexCount >= $lateStart)                          // nur brauchbar wenn in die Vergangenheit der Mittelwert berechnet wird oder es schon zu viele Werte sind
                    {
                    // Trendberechnung verwendet meansRollEvaluate, hat alle Werte als Array bereits übergeben bekommen
                    if ($meansCustom)               // wahrscheinlich eine Zahl
                        {
                        $mittelWertCustom = $meansRoll->meansValues($index, $meansCustom);                    // aus den nächsten oder vorigen Monatswerten einen Mittelwert berechnen, sollte auch für ein Intervall funktionieren
                        if ( (isset($mittelWertCustom["error"])) === false)
                            {
                            $this->result[$oid]["MeansRoll"][$meansCustomName][$index] = $mittelWertCustom;            // beide Werte mit Index abspeichern
                                
                            }
                        }
                    // Monatsmittelwerte auswerten mit meansRollEvaluate und erfassen mit meansValues, verwendet index und nicht Werte
                    $mittelWertMonat = $meansRoll->meansValues($index, "month");                    // aus den nächsten oder vorigen Monatswerten einen Mittelwert berechnen, sollte auch für ein Intervall funktionieren
                    if ( (isset($mittelWertMonat["error"])) === false)
                        {
                        $this->result[$oid]["MeansRoll"]["Month"][$index] = $mittelWertMonat;            // beide Werte mit Index abspeichern
                        $wertMonatMittel =  $statistics->wert($mittelWertMonat);                    // nur den Wert ohne TimeStamp extrahieren
                        /* Standardabweichung vom Monats Mittelwert */
                        $abw=($wertAktuell-$wertMonatMittel);
                        if ($abw>0) $sdevSumPos += ($abw*$abw);
                        else $sdevSumNeg += ($abw*$abw);
                        $sdevSum += ($abw*$abw);
                        $indexCount++;  
                        // Trendberechnung, Vergleich mit den Werten vor 20 Einträgen
                        if (isset($this->result[$oid]["MeansRoll"]["Month"][$index-20]))
                            {
                            /* Trendberechnung */
                            $wertMonatMittel2 =  $statistics->wert($this->result[$oid]["MeansRoll"]["Month"][$index-20]);                    // nur den Wert ohne TimeStamp extrahieren
                            if ($wertMonatMittel2!=0) $trendMonat = ($wertMonatMittel/$wertMonatMittel2-1);
                            $mittelWertMonatZuletzt = $mittelWertMonat;
                            }
                        }
                    elseif ($debug>1) echo "mittelWertMonat Berechnung mit Fehler bei Index $index :  ".$mittelWertMonat["error"]."\n";
                    // Wochenmittelwerte auswerten
                    $mittelWertWoche = $meansRoll->meansValues($index,"week");                    // aus den nächsten oder vorigen Wochenwerten einen Mittelwert berechnen
                    if ( (isset($mittelWertWoche["error"])) === false)                          // keinen Fehler in diesem Berechnungszyklus  erkannt
                        {                
                        $this->result[$oid]["MeansRoll"]["Week"][$index]  = $mittelWertWoche;       // es gibt jeden Tage einen Mittelwert der Woche
                        $wertWocheMittel =  $statistics->wert($mittelWertWoche);                    // nur den Wert ohne TimeStamp extrahieren
                        for ($gobackDays=0;$gobackDays<=5;$gobackDays++)
                            {
                            if (isset($this->result[$oid]["MeansRoll"]["Week"][$index-$gobackDays]))
                                {
                                /* Trendberechnung */
                                $wertWocheMittel2 =  $statistics->wert($this->result[$oid]["MeansRoll"]["Week"][$index-$gobackDays]);                    // nur den Wert ohne TimeStamp extrahieren
                                if ($wertWocheMittel2!=0) $trendWoche = ($wertWocheMittel/$wertWocheMittel2-1);
                                $mittelWertWocheZuletzt = $mittelWertWoche;
                                if ($debug>3) echo "search for Mittelwert before one week ".json_encode($this->result[$oid]["MeansRoll"]["Week"][$index-$gobackDays])."\n";
                                }
                            }
                        }
                    elseif ($debug>1) echo "mittelWert Woche Berechnung mit Fehler bei Index $index :  ".$mittelWertWoche["error"]."\n";
                    //$mittelWertTag = $meansRoll->meansValues($index,  1);                    // aus den nächsten 1 Werten einen Mittelwert berechnen, 1 liefert den aktuellen Wert
                    if ( ($logCount>($count-$debugCount)) && ($debug>$debugcheck) ) echo str_pad($logCount,6).date("d.m.Y H:i:s",$entry["TimeStamp"])."  $wertAktuell";
                    // Trend für aktuellen und letzten Tageswerte berechnen
                    if ( (isset($this->result[$oid]["Values"][($index-1)])) && ($config["DoCheck"]["isNumeric"]) )          // Auswertung mit Zahlen                    
                        {
                        // Wert und Vorwert nehmen, aus zeitlichem Abstand und der Wertdifferenz den trend ausrechnen
                        if ($config["Aggregated"]) 
                            {
                            $value1=$this->result[$oid]["Values"][$index]["Avg"];
                            $value2=$this->result[$oid]["Values"][($index-1)]["Avg"];
                            if ($value2==0) $trendTag=false;
                            else $trendTag=($value1/$value2-1)*100;
                            }
                        else                // Logging
                            {
                            $value1=$this->result[$oid]["Values"][$index]["Value"];                                     // aktueller Wert
                            $timestamp1=date("d.m.Y H:i:s",$this->result[$oid]["Values"][$index]["TimeStamp"]);
                            $value2=$this->result[$oid]["Values"][($index-1)]["Value"];                                 // voriger Wert
                            $timestamp2=date("d.m.Y H:i:s",$this->result[$oid]["Values"][($index-1)]["TimeStamp"]);
                            if ($value2==0) 
                                {
                                //echo "Warning, getValues, Division by 0. $value1/$value2 $timestamp1 vs $timestamp2\n";
                                $trendTag=false;
                                }
                            else $trendTag=($value1/$value2-1);
                            if ( ($logCount>($count-$debugCount)) && ($debug>$debugcheck)) echo "  Change    $value1 ($timestamp1) $value2 ($timestamp2)    ".nf($trendTag,"%");         // value2 ist der vorige Tag
                            }
                        }
                    if ( ($logCount>($count-$debugCount)) && ($debug>$debugcheck) ) echo "\n";

                    
                    /*----------------------------------------------------------------------------------*/
                    if (strtoupper($config["KIfeature"])=="SHARES")
                        {
                        /* KI Feature 
                        * fixe Stückzahlen bewertet die Aktien mit hohem Kurs stärker
                        * fester Kauf und Verkaufspreis erscheint gerecht
                        *
                        */
                        $stueck=100;
                        $budget=200;    // sonst false
                        //$budget=false;
                        $action=  "     ";
                        if ( (isset($mittelWertMonat["error"])) === false)      // es gibt bereits eiunen Monatsmittelwert, andernfalls sind die Datenmengen noch zu klein oder falsch
                            {
                            if ( ($wertAktuell>$wertMonatMittel) && ($wertAktuell>$wertWocheMittel) ) 
                                {
                                $action=  "sell ";
                                if ($budget) $stueck = $budget/$wertAktuell; 
                                if ($depot >= $stueck)
                                    {
                                    $depot -= $stueck;
                                    $konto += $stueck * $wertAktuell;                        
                                    }
                                } 
                            if ( ($wertAktuell<$wertMonatMittel) && ($wertAktuell<$wertWocheMittel) ) 
                                {
                                $action=  "buy  ";
                                if ($budget) $stueck = $budget/$wertAktuell; 
                                $depot += $stueck;
                                $konto -= $stueck * $wertAktuell;                        
                                } 
                            $geldwert = $depot * $wertAktuell;
                            if ($debug>1) 
                                {
                                echo str_pad($index,6).date("d.m.Y H:i:s",$entry["TimeStamp"])." Aktuell $action ".nf($wertAktuell,"€",8)." ".nf($wertWocheMittel,"€",8).nf($wertMonatMittel,"€",8)." bis ".date("d.m.Y H:i:s",$mittelWertMonat["startTime"]);
                                echo "                ".nf($depot,"",8)."    ".nf($geldwert,"€",12)."   $konto   \n";
                                }
                            }
                        }
                    else                // Ausgeabe der einfachen Trend für Woche und Monta, Berechnung erfolgt weiter oben
                        {
                        if ( ($debug>4) )           // debug Level sehr hoch ansetzen
                            {
                            echo str_pad($index,6).date("d.m.Y H:i:s",$entry["TimeStamp"])." Aktuell ".nf($wertAktuell,"€",8);
                            if ( (isset($mittelWertWoche["error"])) === false)                                                              // kein fehler
                                {
                                echo " Mittel Woche ".nf($wertWocheMittel,"€",8)." (".date("d.m.Y H:i:s",$mittelWertWoche["TimeStamp"]).") ";
                                if ($trendWoche) echo "   ".nf($trendWoche,"%")." ";
                                else echo "          ";
                                }
                            else echo "                                             ";
                            if ( (isset($mittelWertMonat["error"])) === false)                                                                  // kein fehler
                                {
                                echo "Monat ".nf($wertMonatMittel,"€",8)." ,berechnet bis ".date("d.m.Y H:i:s",$mittelWertMonat["startTime"]);
                                if ($trendMonat) echo "   ".nf($trendMonat,"%")." ";
                                echo "\n";
                                }
                            else echo "                                           \n";
                            }

                        }
                    }

                if (isset($entry["Max"]))
                    {
                    //echo str_pad($index,4).date("d.m.Y",$entry["TimeStamp"])." ".str_pad($entry["Max"],12)." ".date("H:i:s",$entry["MaxTime"])." ".str_pad($entry["Min"],12)." ".date("H:i:s",$entry["MinTime"])."\n";
                    }
                else 
                    {

                    }
                }            //--endeforeach values, Auswertung beginnen
            
            //echo "--endeforeach values, Auswertung beginnen.\n"
            $maxminFull->calculate();                   // Max Min Werte im Ergebnis Array maxmin abspeichern
            $maxminFull->youngest();
            //$maxminFull->print();
            //print_r($maxmin);
            $this->result[$oid]["Description"]["MaxMin"] = $maxmin["All"];              // All ist die Defaultgruppe für die Ausgabe
            $means=$maxmin["All"]["Means"]["Value"];

            $this->result[$oid]["Description"]["Intervals"]=$resultIntervals;               // von countperIntervalValues
            // Kompatibilität mit analyseValues
            $this->result[$oid]["Description"]["Max"]=$maxmin["All"]["Max"]["Value"]; 
            $this->result[$oid]["Description"]["Min"]=$maxmin["All"]["Min"]["Value"];       
            $this->result[$oid]["Description"]["Means"]=$means;
            $this->result[$oid]["Description"]["Change"]=$trendTag;  
            // Description.Interval  : Full, Var, Day, Week, Month   -> nur Month/Week/Day mit Trend übernehmen
            $this->result[$oid]["Description"]["Interval"]["Full"]["Min"]=$maxmin["All"]["Min"]["Value"];     
            $this->result[$oid]["Description"]["Interval"]["Full"]["Max"]=$maxmin["All"]["Max"]["Value"];     
            $this->result[$oid]["Description"]["Interval"]["Month"]["Trend"]=$trendMonat;                         
            $this->result[$oid]["Description"]["Interval"]["Week"]["Trend"]=$trendWoche;                         
            $this->result[$oid]["Description"]["Interval"]["Day"]["Trend"]=$trendTag;                         

            if (strtoupper($config["KIfeature"])=="SHARES")
                {
                $this->result[$oid]["Analytics"]["stueck"]=$stueck;
                $this->result[$oid]["Analytics"]["geldwert"]=$geldwert;
                $this->result[$oid]["Analytics"]["konto"]=$konto;
                }

            // Description.Trend  : Day, Week, Month    die letzten aktuellen Trends
            //print_R($trendTag);
            if (isset($this->result[$oid]["Description"]["Trend"])) print_R($this->result[$oid]["Description"]["Trend"]);
            else
                {
                $this->result[$oid]["Description"]["Trend"]["Day"]=$trendTag;
                $this->result[$oid]["Description"]["Trend"]["Week"]=$trendWoche;
                $this->result[$oid]["Description"]["Trend"]["Month"]=$trendMonat;
                if ($debug>2) echo "Zusammenfassung der berechneten Trends: Monat ".nf($trendMonat,"%")." Woche ".nf($trendWoche,"%")." Tag ".nf($trendTag,"%").".\n";
                }
                
            $this->result[$oid]["Description"]["MeansPeriode"]["Week"]=$mittelWertWocheZuletzt;
            $this->result[$oid]["Description"]["MeansPeriode"]["Month"]=$mittelWertMonatZuletzt;

            $this->result[$oid]["Description"]["Latest"]=$maxmin["All"]["Youngest"];

            /* Standardabweichung Ergebnis getValues abspeichern, es muss zumindest einen Monatsmittelwert geben, 
             * dann wird der Abstand zum Monatsmittelwert zum jeweiligen zeitpunkt getrennt für die positiven und negativen Abweichungen und gesamt ermittelt 
             * Die Standarabweichung ist der Wert dividiert durch die Anzahl der verwendeten Werte als Wurzel 
             * in Prozent wird der jeweilige Wert in Relation zum gesamten Mittelwert gezogen, das ist ein kennwert für die jeweilige Volatilität des wertes
             * Trendberechnung für aktuell und letzten jewils Tag, Woche und Monat. Sehr ungenau da nur in etwa die Anzahl der Werte nicht aber die Zeit berücksichtigt wird
             */
            if ( ($indexCount>0) && ($means<0) )
                {
                $sdev = sqrt($sdevSum/$indexCount);
                $sdevRelPos = sqrt($sdevSumPos/$indexCount)/$means*100;
                $sdevRelNeg = sqrt($sdevSumNeg/$indexCount)/$means*100;
                $this->result[$oid]["Description"]["StdDev"]=$sdev;
                $this->result[$oid]["Description"]["StdDevRel"]=$sdev/$means*100;
                $this->result[$oid]["Description"]["StdDevPos"]=$sdevRelPos;
                $this->result[$oid]["Description"]["StdDevNeg"]=$sdevRelNeg;
                if ($debug) 
                    {
                    echo "Mittelwert : ".nf($means)." Sdev ist ".number_format($sdev,2,",",".")."  und relativ ".number_format($this->result[$oid]["Description"]["StdDevRel"],2,",",".")."% \n";
                    echo "Aktuell ".nf($wertAktuell)." Max ".nf($maxmin["All"]["Max"]["Value"])." Min ".nf($maxmin["All"]["Min"]["Value"])." Trend Monat ".nf($trendMonat,"%")." Woche ".nf($trendWoche,"%")."\n";
                    }
                }
            elseif ($debug) echo "     Warnung, $oid, noch nicht ausreichend gültige Werte für die Mittelwert und Standardabweichungsberechnung verfügbar.\n";
            $this->result[$oid]["Description"]["eventLog"]=$events["All"]["eventLog"];            
            $this->result[$oid]["Description"]["Count"]=$logCount;                              // alle Werte, die für die Berechnung des Mittelwertes herangezogen wurden
            if ($debug && false)
                {
                //print_R($this->result[$oid]["Description"]["eventLog"]);
                foreach ($this->result[$oid]["Description"]["eventLog"] as $time => $event) echo date("d.m.Y H:i:s",$time)." ".$event["Event"]."\n";
                }
            //echo "\n Auswertung beendet.\n";
            }

        //return ($werte);
        //print_R($config);
        if (strtoupper($config["returnResult"])=="DESCRIPTION") 
            {
            if ($debug) echo "Result will be only Description.\n";
            return ($this->result[$oid]["Description"]);
            }
        else return ($this->result[$oid]);
        }

    /* archiveOps::analyseValues
     *
     * Analyse der letzen Werte im Archive. Hier geht man bereits von einer geordneten Struktur aus, es gelten die folgenden Einschränkungen
     *    - es werden für die OID nur Einzelwerte zugelassen, keine aggregierten Werte, TimeStamp ist optional 
     *    - Angabe Parameter oid und logs (Anzahl Werte) verpflichtend
     *    - die Zahl logs muss durch 2 dividierbar sein, sonst wird aufgerundet
     *    - logs + logs/2 muss kleiner 10.000 sein
     *    - Logs kann auch ein array sein ["StartTime"=>$StartTime,"EndTime"=>$EndTime] und eine Zeitspanne angeben
     *
     * Rückgabe ist ein Array mit den bereinigten Werten als Referenz, und den Ergebnissen der Auswertung
     *
     * Folgende Parameter werden analysiert:
     *      Maximalwert
     *      Minimalwert
     *      Mittelwert
     *      erster und zweiter Mittelwert 
     *
     * Mehrstufige Bearbeitung:
     *      Inputparameter bewerten
     *      Vorwerte einlesen und bereinigen, Ergebnis als neues Array in der class $result
     *
     * verwendete Klassen:
     *      meansCalc
     *      eventLogEvaluate
     *
     * Ergebnis
     *      Value
     *      MeansRoll
     *      Description
     *
     */

    function analyseValues($oid,$logs,$debug=false)
        {
        /* für logs false true oder einen Integer Wert zulassen, integer ist die Anzahl der Log werte die ausgegeben wird */
        //if ($debug) echo "--->analyseValues für $oid (".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)).") aufgerufen.\n";

        $statistics = new statistics();
        $config = $statistics->setConfiguration($logs);

        $logs      = $config["Logs"];
        $maxLogsperInterval = $config["maxLogsperInterval"];

        if ($debug) 
            {
            if ($config["StartTime"]) echo "archiveOps::analyseValues aufgerufen, für $oid (".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)).") aufgerufen, Werte von ".(date("d.m.Y H:i:s",$config["StartTime"]))." bis ".(date("d.m.Y H:i:s",$config["EndTime"]))."\n";
            elseif ($logs==0) echo "archiveOps::analyseValues aufgerufen, für $oid (".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)).") aufgerufen, alle vorhandenen Werte werden verarbeitet\n";
            else echo "archiveOps::analyseValues aufgerufen, für $oid (".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)).") aufgerufen, $maxLogsperInterval Werte werden verarbeitet\n";
            }

        /* Wertespeicher initialisieren */
        $this->result=array();
        
        /* Vorwerte einlesen, Fehler erkennen und bearbeiten */
        
        $werte = @AC_GetLoggedValues($this->archiveID, $oid, $config["StartTime"], $config["EndTime"], 0);
        if ($werte === false)             
            {
            if ($debug) echo "Ergebnis : no logs available\n";  
            $werte=array();
            }
        else            // $maxLogsperInterval==1 bedeutet alle Werte bearbeiten
            {
            if ($maxLogsperInterval==1) $maxLogsperInterval=count($werte);
            if (($debug) && (is_array($logs) === false) ) echo "      --> Ergebnis Abfrage Archiv (analyseValues) für logged Werte: ".count($werte)." Werte verfügbar. Erster Wert vom ".date("d.m.Y H:i:s",$werte[array_key_last($werte)]["TimeStamp"])."\n";
            //print_R($werte[array_key_first($werte)]);
            //print_R(array_key_last($werte));
            }

        $this->cleanupStoreValues($werte,$oid,$maxLogsperInterval,$debug);          // Werte für analyse bereinigen und in result[$oid][Values] abpeichern
        unset($werte);          //free memory
        $this->calculateSplitOnData($oid,$config,$debug);                             // true debug
        $check = $this->countperIntervalValues($this->result[$oid]["Values"],$debug);        // true Debug, Aufruf von analyseValues
        if ($check !== false)
            {
            /* Analyse Ergebnis aus den ausgewählten archivierten Werten */

            /* Mittelwertberechnung für Trendanalysen vorbereiten */
            $means=array();         // Speicherplatz zur Verfügung stellen
            $meansFull   = new meansCalc($means);       	                        // Full, ohne Parameter wird der ganze Datensatz (zwischen Start und Ende) genommen
            $meansVar   = new meansCalc($means, "Var",$logs);                       // Ergebnis in means[Var]
            $meansDay   = new meansCalc($means, "Day",2);                           // Ergebnis in means[Day]
            $meansWeek  = new meansCalc($means, "Week",10);
            $meansMonth = new meansCalc($means, "Month",40);
            //print_R($means);

            /* Event Log, events ist der lokale Speicher für die Ergebnisse */
            $events=array();
            $eventLogAll = new eventLogEvaluate($events,"All",$config,$debug);             // events ist der Speicherplatz für Berechnungen

            /* rollierender Mittelwert , es gibt nur Month und der fix mit 20 Werten */
            $meansRoll = new meansRollEvaluate($this->result[$oid]["Values"]);              // das Array mit den Werten, die Config und Debug       

            /* Wertebereich bearbeiten */
            $logCount=0; $logCount1=0; $logCount2=0;
            $summe=0; $summe1=0; $summe2=0; $sumTime1=0; $sumTime2=0; 
            //$summeDay1=0; $summeDay2=0; $summeWeek1=0; $summeWeek2=0; $summeMonth1=0; $summeMonth2=0;             // zu kompliziert
            $max=0; $min=0; $youngestTime=0; $youngestValue=0; $change=0;
            $scale=0; $oldestTime=0; 

            $previousOne=false; $countPos=0; $countPosMax=0; $countNeg=0; $countNegMax=0; $changeDir="";

            $displayCalcTable=false;
            if ($debug && $displayCalcTable) echo " # Stunde Datum Wert       Mittelwert       Rollierend          Mittel1       Mittel2\n";
            foreach($this->result[$oid]["Values"] as $index => $wert)
                {
                $eventLogAll->addValue($wert);                  /* Vorwert, änderungs Analyse */

                /* Skalierung auf 100 Ausgangswert, das heisst der älteste Wert hat 100 wenn man den Wert mit scale multipliziert */
                if ( ($wert['TimeStamp']<$oldestTime) || ($oldestTime==0) )
                    {
                    $oldestTime=$wert['TimeStamp'];
                    $scale=100/$wert['Value'];   
                    }

                /* Mittelwert Gesamt berechnen, das heisst alle Werte zusammenzählen und Anzahl der Werte festhalten */
                $summe += $wert['Value'];
                $logCount++;

                /* Trendanalyse mit 2 Mittelwerten, variable Länge in Logs, sonst 10=2*5 */
                if ($logCount<=$logs)
                    {
                    if ($logCount>($logs/2)) 
                        {
                        $summe2 += $wert['Value'];
                        $sumTime2 += $wert['TimeStamp'];
                        $logCount2++;
                        }
                    else 
                        {
                        $summe1 += $wert['Value'];
                        $sumTime1 += $wert['TimeStamp'];
                        $logCount1++;
                        }
                    }

                $meansFull->addValue($wert);                        // oder $wert['Value'] aber dann wird kein mittler Timestamp berechnet
                $meansVar->addValue($wert);
                $meansDay->addValue($wert);
                $meansWeek->addValue($wert);
                $meansMonth->addValue($wert);

                /* rollierender Mittelwert , dienen und die nächsten 5 Werte zusammenzählen */
                $sumRol=0; $countRol=0;
                for ($i=0;$i<5;$i++)
                    {
                    //echo " ".($index+$i);
                    if (isset($this->result[$oid]["Values"][$index+$i]["Value"]))
                        {
                        //echo "->".$this->result[$oid]["Values"][$index+$i]["Value"];
                        $sumRol += $this->result[$oid]["Values"][$index+$i]["Value"];
                        $countRol++;
                        }
                    }
                //echo "           $sumRol   $countRol ".($sumRol/$countRol)."\n"; 
                //echo "               $index\n";
                $this->result[$oid]["MeansRoll"]["Var"][$index]["Value"]=$sumRol/$countRol;
                $this->result[$oid]["MeansRoll"]["Var"][$index]["TimeStamp"]=$wert['TimeStamp'];

                $this->result[$oid]["MeansRoll"]["Month"][$index] = $meansRoll->meansValues($index, 20);

                /*                */
                //echo "   Vergleiche ".$wert['TimeStamp'].">$youngestTime $change Wert $index : ".$this->result[$oid]["Values"][$index]['Value']."  ";
                if ($wert['TimeStamp']>$youngestTime)
                    {
                    //echo " do ";
                    $youngestTime=$wert['TimeStamp'];
                    $youngestValue=$wert['Value'];   
                    if (isset($this->result[$oid]["Values"][$index+1]['Value'])) 
                        {
                        //echo "store";
                        $change=(($this->result[$oid]["Values"][$index]['Value']-$this->result[$oid]["Values"][$index+1]['Value'])/$this->result[$oid]["Values"][$index+1]['Value'])*100;
                        }
                    }
                //echo "\n";
                if ( ($wert['Value']>$max) || ($max==0) ) $max = $wert['Value'];
                if ( ($wert['Value']<$min) || ($min==0) ) $min = $wert['Value'];
                if ($debug && $displayCalcTable) 
                    {
                    echo "  ".str_pad($logCount,2)." ".date("H d.m",$wert['TimeStamp'])."  ".number_format($wert['Value'],2,",",".")."   ";
                    //echo str_pad(number_format($summe,2,",","."),18," ", STR_PAD_LEFT)."   ";
                    echo str_pad(number_format($summe/$logCount,2,",","."),18," ", STR_PAD_LEFT);
                    //echo str_pad(number_format($sumRol,2,",","."),18," ", STR_PAD_LEFT)."   $countRol";
                    echo str_pad(number_format($sumRol/$countRol,2,",","."),18," ", STR_PAD_LEFT);
                    echo str_pad(number_format($summe1/$logCount1,2,",","."),18," ", STR_PAD_LEFT);
                    if ($logCount2>0) echo str_pad(number_format($summe2/$logCount2,2,",","."),18," ", STR_PAD_LEFT);
                    else echo str_pad(" ",18);
                    echo "\n";
                    }
                }           // ende alle Werte durchgehen

            //if ($debug) print_r($this->result[$oid]["Description"]["MeansRoll"]); 
            $meansFull->calculate();     
            $meansVar->calculate();
            $meansDay->calculate();
            $meansWeek->calculate();
            $meansMonth->calculate();             

            //echo "Summe Var $logs $summe1 $summe2 \n";
            $this->result[$oid]["Description"]["Max"]=$max;
            $this->result[$oid]["Description"]["Min"]=$min;
            $this->result[$oid]["Description"]["Latest"]["Value"]=$youngestValue;
            $this->result[$oid]["Description"]["Latest"]["TimeStamp"]=$youngestTime;

            $meansMonth->extrapolate($youngestTime);
            //print_R($means["Result"]);     
            $this->result[$oid]["Description"]["Interval"]=$means["Result"];

            $this->result[$oid]["Description"]["Change"]=$change;
            $this->result[$oid]["Description"]["Scale"]=$scale;
            $this->result[$oid]["Description"]["Result"]=$scale*$youngestValue-100;
            if ($debug) echo "Ergebnis Wert seit der ersten Messung ist ".number_format($this->result[$oid]["Description"]["Result"],2,",",".")."% Ergebnis zu Max ist ".number_format($youngestValue/$max*100-100,2,",",".")."%.\n";
            $means=$summe/$logCount;
            $this->result[$oid]["Description"]["Means"]=$means;
            $means1=$summe1/$logCount1;
            $this->result[$oid]["Description"]["MeansVar"][0]["Value"]=$means1;
            $this->result[$oid]["Description"]["MeansVar"][0]["TimeStamp"]=$sumTime1/$logCount1;
            //echo "logCount2 $logCount2 \n";
            if ($debug) echo "Mittelwert ist ".number_format($means,2,",",".")." ".number_format($means1,2,",",".")." ";
            if ($logCount2>0) 
                {
                $means2=$summe2/$logCount2;
                $this->result[$oid]["Description"]["MeansVar"][1]["Value"]=$means2;
                $this->result[$oid]["Description"]["MeansVar"][1]["TimeStamp"]=$sumTime2/$logCount2;            
                $this->result[$oid]["Description"]["Trend"]=($means1/$means2-1)*100;
                if ($debug) echo "Mittelwert ist ".number_format($means2,2,",",".")." Trend ".number_format($this->result[$oid]["Description"]["Trend"],2,",",".")."% ";
                }
            if ($debug) echo "\n";

            /* Standardabweichung, noch einmal alle Werte durchgehen */
            $sdevSum=0; $sdevSumPos=0; $sdevSumNeg=0;
            foreach ($this->result[$oid]["Values"] as $wert)
                {
                $abw=($wert['Value']-$means);
                if ($abw>0) $sdevSumPos += ($abw*$abw);
                else $sdevSumNeg += ($abw*$abw);
                $sdevSum += ($abw*$abw);
                }
            $sdev = sqrt($sdevSum/$logCount);
            $sdevRelPos = sqrt($sdevSumPos/$logCount)/$means*100;
            $sdevRelNeg = sqrt($sdevSumNeg/$logCount)/$means*100;
            
            $this->result[$oid]["Description"]["StdDev"]=$sdev;
            $this->result[$oid]["Description"]["StdDevRel"]=$sdev/$means*100;
            $this->result[$oid]["Description"]["StdDevPos"]=$sdevRelPos;
            $this->result[$oid]["Description"]["StdDevNeg"]=$sdevRelNeg;
            if ($debug) echo "Sdev ist ".number_format($sdev,2,",",".")."  und relativ ".number_format($this->result[$oid]["Description"]["StdDevRel"],2,",",".")."% \n";

            //print_r($events);
            $this->result[$oid]["Description"]["eventLog"]=$events["All"]["eventLog"];

            /* Auswertung wie oft der tägliche Wechsel hintereinander nach plus oder minus schaut */
            $this->result[$oid]["Description"]["CountNeg"]=$events["All"]["countNegMax"];
            $this->result[$oid]["Description"]["CountPos"]=$events["All"]["countPosMax"]; 
            $this->result[$oid]["Description"]["Count"]=$logCount;                      // alle Werte die für die Berechnung des Mittelwertes herangezogen wurden
            return ($this->result[$oid]);    
            }
        else return(false);
        }

    /*
     *
     */

    function alignScaleValues()
        {
        $ergebnis=array();
        foreach ($this->result as $oid=>$werte)
            {
            //print_R($werte);
            echo "$oid    ";
            $ergebnis[$oid]=$werte;
            $erster=array_key_first($werte["Values"]);
            $letzter=array_key_last($werte["Values"]);
            echo "Datum Zeit erster Wert ($letzter): ".date("d.m.y H:i:s",$werte["Values"][$letzter]["TimeStamp"])."\n";
            }
        print_r($ergebnis[$oid]);

        }


    /* archiveOps, zusätzliches Infofeld speichern */

    public function addInfoValues($oid,$share)
        {
        $this->result[$oid]["Info"]=$share;
        }

    /* archiveOps, convert config aggregated to value 
     * uses decription for https://www.symcon.de/en/service/documentation/module-reference/core-instances/archive-control/ac-getaggregatedvalues/
     */
    private function configAggregated($aggregated)
        {
        if (is_numeric($aggregated)) $aggregated = strval($aggregated);         // 0 becomes "0"
        switch ($aggregated)
            {
            case "0":
            case "hourly":
            case "60min":
                $aggreg=0;
                break;
            case "1":
            case "daily":
                $aggreg=1;
                break;
            case "2":
            case "weekly":
                $aggreg=2;
                break;
            case "3":
            case "monthly":
                $aggreg=3;
                break;  
            case "4":
            case "yearly":
                $aggreg=4;
                break;                                    
            case "5":
            case "5min":
                $aggreg=5;
                break;                                    
            case "6":
            case "minute":
            case "minutly":
            case "1min":
            case "min":
                $aggreg=6;
                break;                                    
            case "8":
            case "15min":
                $aggreg=8;
                break;                                    
            default:
                echo "Warning, do not understand \"".strval($aggregated)."\", expect hourly/daily/weekly/monthly aso.\n";
                $aggreg=1;
                break;
            }
        return ($aggreg);
        }

    /* transform start/endtime to numeric unix time
     * change directly in config array
     */
    private function configStartEndTime(&$config,$debug=false)
        {
        $starttime=$config["StartTime"];
        if (is_numeric($starttime)===false) 
            {
            $starttime=strtotime($starttime);
            if ($debug) echo "Starttime is not 0 or a number. Converted from String : $starttime (".date("d.m.Y H:i:s",$starttime).")\n";
            $config["StartTime"]=$starttime;
            }        
        $endtime=$config["EndTime"];
        if (is_numeric($endtime)===false) 
            {
            $endtime=strtotime($endtime);
            if ($debug) echo "Endtime is not 0 or a number. Converted from String : $endtime (".date("d.m.Y H:i:s",$endtime).")\n";
            $config["EndTime"]=$endtime;
            }  
        return(true);
        }

    /* archiveOps::cleanupStoreValues, Werte bereinigen und in this->result[oid][Values] abpeichern 
     * das bedeutet this->result kann mehrere oids, die Originalwerte und die Auswertung übernehmen
     *
     *  Konfiguration
     *      Interpolate         Zeitstempel interpolieren
     *      Integrate
     *      deleteSourceOnError
     *      Aggregated          [Avg] statt [Value] verwenden, aggregierte Werte
     *      AggregatedValue     anderen Wert festlegen als Avg, default ist Avg
     *
     * Konfiguration in cleanupData:
     *
     * andere Konfiguration berücksichtigt:
     *  Split       löst preprocess aus
     *
     * nur die maxLogsperInterval Anzahl von Werten übernehmen, Wert steht in config
     * die Anzahl der übernommenen Werte wird zurück gemeldet
     *
     * es werden die Werte als Pointer übergeben, es werden alle Werte überprüft
     * Werte mit 0 oder nicht numerische Werte werden in dem als Original mit Pointer übergegebenen Array gelöscht
     * Wenn eine Lücke, jetzt größer 600 Stunden, erkannt wird, werden die Werte davor ignoriert, es werden keine weiteren Werte in result[Vales] abgespeichert
     *
     * Aggregierte Werte werden bearbeitet, wenn config[Aggregated] wird "Avg" genommen, sonst "Value"
     *
     * kann "Split" für Aktienkurse, wenn split in der config dann wird diese als erstes berechnet
     *
     */

    private function cleanupStoreValues(&$werte,&$oid,$configInput,$debug=false)
        {
        $deleteIndex=array(); $deleteReason=array();                                // zusätzlich auch den Grund mitgeben
        $statistics = new statistics();
        $config = $statistics->setConfiguration($configInput);                      // braucht man nicht wurde schon bereinigt
        if (isset($config["cleanupData"])) 
            {
            $configCleanUp=$statistics->configCleanUpData($config["cleanupData"]);
            if ($debug>1) echo "   cleanupStoreValues aufgerufen. Konfiguration cleanupData gesetzt : ".json_encode($configCleanUp)."\n";
            }        
        else
            {
            $configCleanUp=$statistics->configCleanUpData([]);
            if ($debug>1) echo "   cleanupStoreValues aufgerufen. Konfiguration cleanupData nicht gesetzt. Verwende Default Werte : ".json_encode($configCleanUp)."\n";
            }
        if (isset($configCleanUp["Range"])) $config["Range"]=$configCleanUp["Range"];
        else $config["Range"]=false; 
        $config["maxLogsperInterval"]  = $configCleanUp["maxLogsperInterval"];  // default 10000, es geht auch false hier
        $config["deleteSourceOnError"] = $configCleanUp["deleteSourceOnError"];
        if ($debug && (isset($config["Split"]))) echo "      Preprocess, call calculateSplitOnData, Configuration : ".json_encode($config["Split"])."\n";
        $split=$this->prepareSplit($config,$debug);
        $count = @count($werte);
        if ($count && $split)                 // zumindest jeweils ein Eintrag sonst bleibt false
            {
            //print_r($split);
            $i=0; $iMax=10;    
            for ($i=0;$i<$count;$i++)                   // die Werte einem nach dem anderen durchgehen
                {
                $index = $count-$i-1;
                $timestamp=$werte[$index]["TimeStamp"];
                foreach ($split as $date => $factor)
                    {
                    if ($date>$timestamp)  
                        {
                        if (isset($werte[$index]["Value"])) $werte[$index]["Value"] = $werte[$index]["Value"]/$factor;
                        else $werte[$index]["Avg"] = $werte[$index]["Avg"]/$factor;             // die anderen auch, fehlt noch 
                        }
                    }
                if ($debug>1) 
                    {
                    if ($i<$iMax) echo $index." ".date("d.m.Y H:i:s",$timestamp)." ".$werte[$index]["Value"]."\n";
                    //print_r($entry);
                    }
                }
            }        
        // config check, support configless mode when config is maxLogsperInterval
        $maxDistance=600; $doDistanceCheck=false;
        if (is_array($config)) 
            {
            $maxLogsperInterval       = $config["maxLogsperInterval"];
            $suppressZero             = $config["SuppressZero"];
            if (isset($config["manAggregate"])==false) $doDistanceCheck = $config["maxDistance"];
            $doInterpolate            = $config["Interpolate"];
            $doIntegrate              = $config["Integrate"];  
            $deleteSourceonError      = $config["deleteSourceOnError"];
            if (isset($config["OIdtoStore"])) $oid = $config["OIdtoStore"];             // oid wird auch ausserhalb geändert
            if (isset($config["Range"])==false) $config["Range"]=false;
            }
        else 
            {
            $maxLogsperInterval = $config;
            $config=array();
            $config["SuppressZero"]=true;
            $config["Range"]=false;
            $doInterpolate=false;
            $doIntegrate=false;
            $deleteSourceonError=false;
            $config=array();
            }
        if (isset($config["Aggregated"])===false) $config["Aggregated"]=false;
        if ($doDistanceCheck) $maxDistance=$doDistanceCheck;                            // value in hours

        // debug orientation
        if ($debug>1)
            {
            echo "   Es werden $maxLogsperInterval Werte kopiert. Konfig : ".json_encode($config)."\n";
            if ($config["Aggregated"]) echo "   --> Es handelt sich um aggregierte Werte, nicht viel machen. \n";
            //print_r($config);
            }
        
        if ($debug>1) echo"    Search for doubles based on TimeStamp, ignore false values:\n";     // dazu neues array result anlegen mit Index Timestamp
        $check=array();
        unset ($this->result[$oid]);                        //cleanup, alte Werte sollen nicht bestehen bleiben
        $i=0; $d=0; $displayMax=20; $debug2=($debug>1);
        if ($debug2) echo "Werte, insgesamt ".sizeof($werte).", durchgehen.\n";
        foreach ($werte as $indexArchive => $wert)
            {
            if ($config["Aggregated"]) 
                {
                //if ($i==0) print_r($wert);
                if (isset($config["AggregatedValue"]))
                    {
                    $wertUsed=$wert[$config["AggregatedValue"]];                // Timestamp egal
                    }
                else $wertUsed=$wert["Avg"];
                }
            else 
                {
                if (is_bool($wert["Value"])) 
                    {
                    $wertUsed=($wert["Value"]?1:0);   
                    }
                else $wertUsed=$wert["Value"];
                }
            if ($debug2>1)            // zusätzliches Debug on demand
                {
                if ($i==0) print_R($wert);
                if ($i<$displayMax)  echo str_pad($indexArchive,7)."  ".nf($wertUsed,"kWh")."   ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   \n";
                }
            if ( ((is_numeric($wertUsed)==false) && $config["DoCheck"]["isNumeric"]) || ( ($wertUsed==0) && $config["DoCheck"]["SuppressZero"] ) ) 
                {
                if ( ($d<$displayMax) && $debug2)
                    {
                    if (is_numeric($wertUsed)===false) echo str_pad($indexArchive,7)."  $wertUsed   ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   fehlerhafter Eintrag, kein numerischer Wert.\n";
                    else echo str_pad($indexArchive,7)."  $wertUsed   ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   fehlerhafter Eintrag, Wert is 0 und config[suppressZero] ist gesetzt.\n";
                    } 
                $deleteIndex[$indexArchive]=$wert["TimeStamp"];
                $deleteReason[$indexArchive]["TimeStamp"]=$wert["TimeStamp"];
                $deleteReason[$indexArchive]["ValueChecked"]=$wertUsed;
                $deleteReason[$indexArchive]["Reason"]="Zero or not numeric";
                $d++;    
                }               
            elseif (isset($check[$wert["TimeStamp"]]))
                {
                if ( ($d<$displayMax) && $debug2) echo str_pad($indexArchive,7)."  ".nf($wertUsed,"kWh")."   ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   doppelter Eintrag\n";
                $deleteIndex[$indexArchive]=$wert["TimeStamp"];
                $deleteReason[$indexArchive]["TimeStamp"]=$wert["TimeStamp"];
                $deleteReason[$indexArchive]["ValueChecked"]=$wertUsed;
                $deleteReason[$indexArchive]["Reason"]="Double";
                $d++;
                }
            else
                {
                if ($config["Range"])
                    {
                    if (( (isset($config["Range"]["max"])) && ($wertUsed>$config["Range"]["max"]) ) || ( (isset($config["Range"]["min"])) && ($wertUsed<$config["Range"]["min"]) ))
                        {
                        if ( ($d<$displayMax) && $debug2) echo str_pad($indexArchive,7)."  ".nf($wertUsed,"kWh")."   ".date("d.m.Y H:i:s",$wert["TimeStamp"])."   Eintrag ausserhalb der Grenzen\n";
                        $deleteIndex[$indexArchive]=$wert["TimeStamp"];
                        $deleteReason[$indexArchive]["TimeStamp"]=$wert["TimeStamp"];
                        $deleteReason[$indexArchive]["ValueChecked"]=$wertUsed;
                        $deleteReason[$indexArchive]["Reason"]="Range";                        
                        $d++;
                        }  
                    }
                $check[$wert["TimeStamp"]] = true;    
                $i++;
                }
            //if ( (is_float($wert["Value"])) && ($i<$displayMax)) echo "   Typ Float ok";
            //if ($i<$displayMax) echo "\n";
            }
        if ($doDistanceCheck)           // manueller istance Check, weil gerade praktisch, es reicht aber immer die Auswertung von Duration
            {
            if ($debug) echo "Do Distance check for less than $maxDistance hours.\n";
            ksort($check);
            $first=true;
            foreach ($check as $timeStamp => $status)
                {
                if ($first)                                     //den ersten Wert als referenz nehmen
                    { 
                    $first = false; 
                    $prevTimeStamp=$timeStamp;
                    }
                else
                    {
                    if ((($timeStamp-$prevTimeStamp)/60/60)>$maxDistance) { if ($debug) echo      "Gap from ".date("d.m.Y H:m:i",$prevTimeStamp)." to ".date("d.m.Y H:m:i",$timeStamp)."\n"; }
                    $prevTimeStamp=$timeStamp;
                    }
                }
            }

        if ($debug>1) 
            {
            echo "     --> Zusammenfassung gültig $i und ungültig $d Stück.\n";
            if ($d>0) 
                {
                echo "                Ungültig (marked for deletion) sind ".count($deleteIndex)." Einträge: ";
                //print_R($deleteIndex);
                foreach ($deleteIndex as $index => $value) 
                    {
                    //echo json_encode($value)."  ";
                    echo " $index=>".date("d.m.Y H:i:s",$value)."  ";
                    if (isset($werte[$index]["Value"])) echo $werte[$index]["Value"]." | ";
                    }
                echo "\n";          // alle in einer Zeile
                }
            }

        /* function, go
         * keine tests bei $config["Aggregated"]>0
         * wenn markiert für delete im deleteindex und $deleteSourceonError auch wirklich delete
         * in $this->result[$oid]["Values"] speichern
         */
        $onewarningonly=false;
        $logCount=0; $error=0; $ignore=false;
        $prevTime=false; $prevWert=false; $aktTime=false;
        $offset=0;
        foreach($werte as $index => $wert)              //können aggregierte und geloggte Werte
            {
            if (isset($wert["TimeStamp"])) 
                {
                $aktTime = $this->ipsOps->adjustTimeFormat($wert["TimeStamp"],"Ymd");         // true Debug
                $aktWert = $statistics->wert($statistics->addWert($wert,$offset));            // wert[value] wird um offset erhöht
                }
            if ($config["Aggregated"])                      // keine aufwendigen Überprüfungen, Aggregierte Werte sind per Default in Ordnung
                {
                $this->result[$oid]["Values"][]=$wert;
                $logCount++;
                }
            else                // logging Werte mit TimeStamp und Value, Werte müssen nicht unbedingt numerisch sein, diese Werte dann löschen, wenn konfiguriert auch 0 löschen
                {
                if ( (isset($deleteIndex[$index])) && ($deleteSourceonError) )
                    {
                    //if ($debug) print_R($wert);
                    if ($deleteSourceonError) unset ($werte[$index]);
                    $error++; 
                    }
                else            // gültiger Wert, numerisch, eventuell wenn so konfiguriert auch nicht 0, die anderen ignorieren
                    {
                    //print_R($wert);
                    if (isset($wert['Duration']))               // nur wenn es den Wert gibt überprüfen
                        {
                        $hours = ($wert['Duration']/60/60);
                        if ($hours>$maxDistance) 
                            {
                            if ($onewarningonly===false)
                                {
                                if ($debug) echo "   Warning, Gaps have reached maximum allowed value of $maxDistance hours.\n";
                                $onewarningonly=true;
                                }
                            if ($doDistanceCheck) $ignore=true;         // ein Gap gefunden und ab dann alles ignorieren
                            if ($debug) 
                                {
                                echo "        Fehler, Wert vom ".date("d.m.Y H:i:s",$wert['TimeStamp'])." bis ".date("d.m.Y H:i:s",$werte[($index-1)]['TimeStamp'])." mit ".number_format($hours,2,",",".")." Stunden, Parameter Duration, Abstand zu gross.\n";
                                //echo "                          ".date("d.m.Y H:i:s",$werte[($index-1)]['TimeStamp'])."   ".(($werte[($index)]['TimeStamp']-$werte[($index-1)]['TimeStamp'])/60/60)."\n";
                                }
                            }
                        }
                    if ($ignore===false)            // wenn alle Tests überstanden den Wert auch übernehmen, bildet automatisch prevWert und prevTime
                        {
                        if ($prevWert && $doIntegrate)          // es gibt einen ersten Wert, Integrate, es gibt einen Counter
                            {
                            if ($aktWert<$prevWert) 
                                {
                                $oldoffset = $offset;
                                $offset = $prevWert;           // beim Counter geht es immer wieder mit Null los
                                if ($debug) echo "Fehler, Wert vom ".date("d.m.Y H:i:s",$wert['TimeStamp'])." $aktWert<$prevWert increase offset to $offset .\n";
                                $aktWert = $statistics->wert($statistics->addWert($wert,$offset-$oldoffset));            // wert[value] wird um offset erhöht
                                }
                            if ($debug>2) echo  str_pad(date("d.m.Y H:i:s",$aktTime),12)."    ".str_pad($aktWert,10)."   ".($aktWert-$prevWert)."\n";                                
                            }
                        if ($prevTime && $doInterpolate)          // es gibt einen ersten Wert, jetzt den Abstand ermitteln, Wert ist Avg oder Value
                            {
                            $duration=($aktTime-$prevTime)/60/60;
                            $intervals=round($duration/24,0);
                            $intervalWert=($aktWert-$prevWert)/$intervals;
                            //echo "$duration Stunden. Wert ".date("d.m.Y H:i:s",$prevTime)." $prevWert   ".date("d.m.Y H:i:s",$aktTime)."   $aktWert  $intervals\n";
                            for ($i=1;$i<$intervals;$i++) 
                                {
                                $estValue["Value"]     = ($prevWert+$intervalWert*$i);
                                $estValue["TimeStamp"] = $prevTime+($i*24*60*60);
                                //echo "    ".date("d.m.Y H:i:s",$estValue["TimeStamp"])."    ".$estValue["Value"]."\n";
                                $this->result[$oid]["Values"][]=$estValue;          // hintereinander schreiben
                                }
                            }
                        $prevTime=$aktTime;
                        $prevWert=$aktWert;
                        $this->result[$oid]["Values"][]=$wert;          // hintereinander schreiben
                        $logCount++;
                        }
                    else $error++; 
                    }
                }
            if ( ($maxLogsperInterval) && ($logCount>$maxLogsperInterval) )
                {
                echo "cleanupStoreValues, max logs per Interval reached : $maxLogsperInterval .Break.\n";                    
                break;
                }
            }  
        if ($debug>1) 
            {
            echo "   --> cleanupStoreValues für $maxLogsperInterval Werte, ";
            echo "     $logCount Werte eingelesen.";
            if ($error) echo " $error Fehler.";
            echo "\n";
            }
        $result=array();
        $result["LogCount"]=$logCount;
        $result["delete"] = $deleteIndex;
        if (sizeof($deleteIndex)>0) 
            {
            if ($configCleanUp["provideReason"]) $this->result[$oid]["CleanUp"]["delete"]=$deleteReason;
            else $this->result[$oid]["CleanUp"]["delete"]=$deleteIndex;
            }
        return ($result);
        }


    /* archiveOps::processOnData
     * so wie calculateSplitOnData als Preprocess bevor die Daten gespeichert werden eine allgemeine Post Process Function auf Basis der gespeicherten Daten schaffen
     * Funktion arbeitet bereits auf Basis this->result.$oid.Values, alternative Funktion für on the fly Daten
     * zuerst Anzahl gespeicherter Daten feststellen, Go wenn >1
     * $configPoD wird gesetzt wenn $config["processOnData"] angefordert wurde, es gibt zur Auswahl folgende
     *  Funktionen:
     *      Delta
     *      Range [max,min]
     *
     */
    private function processOnData($oid,$config,$debug=false)
        {
        $debug2=false;
        // check ob genug Daten da sind 
        if ( (isset($this->result[$oid]["Values"])) && (is_countable($this->result[$oid]["Values"])) )
            {
            $count = @count($this->result[$oid]["Values"]);
            //if ($count<40) print_r($this->result[$oid]["Values"]);
            if (isset($config["processOnData"])) $configPoD=$config["processOnData"];
            else $configPoD=array();
            if ( (isset($configPoD["Range"]["max"])) && (isset($configPoD["Range"]["min"])) ) echo "We have active Range Check ".$configPoD["Range"]["max"]."<=>".$configPoD["Range"]["min"]."\n";

            if ($count===false) 
                {
                if ($debug) 
                    {
                    echo "processOnData, Fehler Array:";
                    print_r($this->result[$oid]["Values"]);
                    }
                }
            else        // mit den Daten in this->result arbeiten wenn ein ProcessOnData config Eintrag vorhanden ist
                {
                    if ($debug>1) 
                        {
                        //print_r($config);
                        echo "processOnData aufgerufen. Config ist ".json_encode($configPoD)."\n";
                        }
                    if (isset($configPoD["Delta"]))                    
                        {
                        $oldValue=false; $diff=false;
                        $d=0; $displayMax=10; 
                        foreach ($this->result[$oid]["Values"] as $index => $entry)
                            {
                            if ($oldValue !==false ) $diff=$entry["Value"]-$oldValue;
                            $oldValue=$entry["Value"];
                            $delete=false;
                            if ($diff !==false) 
                                {
                                // Range check, if active
                            if ((isset($configPoD["Range"])) && ($configPoD["Range"]))     // grösser max und kleiner min , damit 0 nicht dabei ist muss ein kleiner positiver Wert angegeben werden
                                    {
                                    if (( (isset($configPoD["Range"]["max"])) && ($diff>$configPoD["Range"]["max"]) ) || ( (isset($configPoD["Range"]["min"])) && ($diff<$configPoD["Range"]["min"]) ))
                                        {
                                        if ( ($d<$displayMax) && $debug2) echo str_pad($index,7)."  $diff (für ".$entry["Value"]."   ".date("d.m.Y H:i:s",$entry["TimeStamp"]).") Eintrag ausserhalb der Grenzen\n";
                                        //$deleteIndex[$index]=$entry["TimeStamp"];
                                        $delete=true;
                                        $d++;
                                        }  
                                    }
                                if ($delete===false) $this->result[$oid]["Values"][$index]["Value"]=$diff;           // wirklich Update der Variable
                                }
                            //echo date("d.m.y H:i:s",$entry["TimeStamp"])."   $oldValue => $diff \n";
                            }
                        }
                }
            }
        }

    /* archiveOps::calculateSplitOnData
        * eine Besonderheit von Aktien, es können Splits und Merges auftreten
        * Funktion arbeitet bereits auf Basis this->result, alternative Funktion für on the fly Daten
        *
        */
    private function calculateSplitOnData($oid,$config,$debug=false)
        {
        //$debug=true;
        // check ob genug Daten da sind 
        $count = @count($this->result[$oid]["Values"]);
        //if ($count<40) print_r($this->result[$oid]["Values"]);
        if ($count===false) 
            {
            if ($debug) 
                {
                echo "calculateSplitOnData, Fehler Array:";
                print_r($this->result[$oid]["Values"]);
                }
            }
        else        // mit den Daten in this->result arbeiten wenn ein Split index config Eintrag vorhanden ist
            {
            //if ($debug && (isset($config["Split"]))) echo "calculateSplitOnData, Configuration : ".json_encode($config["Split"])."\n";
            $split=$this->prepareSplit($config,$debug);
            if ($split)                 // zumindest ein Eintrag sonst bleibt false
                {
                //print_r($split);
                $i=0; $iMax=10;    
                for ($i=0;$i<$count;$i++)                   // die Werte einem nach dem anderen durchgehen
                    {
                    $index = $count-$i-1;
                    $timestamp=$this->result[$oid]["Values"][$index]["TimeStamp"];
                    foreach ($split as $date => $factor)
                        {
                        if ($date>$timestamp) $this->result[$oid]["Values"][$index]["Value"] = $this->result[$oid]["Values"][$index]["Value"]/$factor; 
                        }
                    if ($debug>1) 
                        {
                        if ($i<$iMax) echo $index." ".date("d.m.Y H:i:s",$timestamp)." ".$this->result[$oid]["Values"][$index]["Value"]."\n";
                        //print_r($entry);
                        }
                    }
                }
            else
                {
                if ($debug>1) 
                    {
                    echo "  --> calculateSplitOnData für $count Werte aufgerufen. kein Split in der Konfiguration.\n";
                    //print_R($config);
                    }                    
                }
            }
        }

    /* archiveOps, prepare Splits */

    private function prepareSplit($config,$debug=false)
        {
        //if ($debug && (isset($config["Split"]))) echo "prepareSplit ".json_encode($config["Split"])."\n";
        $split=array();
            if ( (isset($config["Split"])) && (is_array($config["Split"])) && (count($config["Split"])>0) )         // es gibt den Index, das Array und auch Eintraege für Splits 
                {
                $splitFound=false;
                if ($debug>1) 
                    {
                    echo "  --> prepareSplit aufgerufen : ".json_encode($config)."\n";
                    print_R($config["Split"]);
                    }
                foreach ($config["Split"] as $date => $entry)                
                    {
                    $datetime=strtotime($date);
                    if ($debug) 
                        {
                        echo "prepareSplit, ".date("d.m.Y H:i:s",$datetime)."   ".json_encode($entry)." ";
                        if ($datetime===false) echo "--> wrong datetime Format of \"$date\".";
                        echo "\n";
                        }
                    if ($datetime !== false)
                        {
                        if (isset($entry["Split"])) { $splitFound=true; $split[$datetime]=$entry["Split"]; }
                        else echo json_encode($config["Split"]);
                        }
                    }
                if ($splitFound)                 // zumindest ein Eintrag sonst bleibt false
                    {
                    ksort($split);                      //in aufsteigender Reihenfolge
                    }
                }
        if (sizeof($split)>0) 
            {
            if ($debug>1) echo "   --> prepareSplit, ".count($split)." Splits gefunden : ".json_encode($split)."\n";
            return ($split);
            }
        else 
            {
            if ($debug>1) echo "   --> prepareSplit, kein Split in der Konfiguration.\n";
            return (false);
            }       
        }

    /* archiveOps::countperIntervalValues
     * Anzahl Vorwerte die in einem Intervall vorhanden sind ermitteln 
     * es wird das Array als Pointer übergeben. Auswertung der Periode auf Größenordnung Tag, Woche, Monat, Jahr
     * werte können auch leer sein, wen zum Beispiel bei der vorigen Überprüfung alle Werte ausgeschieden wurden
     *
     */
    public function countperIntervalValues(&$werte,$debug=false)
        {        
        $result=array();
        $jetzt=time();
        /* endtime ist entweder die erste Minute des aktuellen Tages, oder die aktuelle Uhrzeit 
        $endtime=mktime(0,1,0,date("m", $jetzt), date("d", $jetzt), date("Y", $jetzt)); // letzter Tag 24:00
        */
        $endtime=$jetzt;
        //if ($debug) echo "countperIntervalValues aufgerufen.\n";  
        $startday=$endtime-60*60*24*1; /* ein Tag */ 
        $startweek=$endtime-60*60*24*7; /* 7 Tage, Woche */                    
        $startmonth=$endtime-60*60*24*30; /* 30 Tage, Monat */                    
        $startyear=$endtime-60*60*24*360; /* 360 Tage, Jahr */
        
        $logCount=0; 
        if ( (is_array($werte)) && (count($werte)>0) )              // ein Array mit mindestens einem EIntrag
            {
            if ($debug>1) echo "countperIntervalValues aufgerufen, es handelt sich um ein Array.\n";
            $erster=array_key_first($werte);
            $letzter=array_key_last($werte);
            $termin1 = $werte[$erster]['TimeStamp'];
            $termin2 = $werte[$letzter]['TimeStamp'];
            if ($termin2>$termin1) { $anfang = $termin1; $ende = $termin2; }
            else                   { $anfang = $termin2; $ende = $termin1; }    
            //print_r($werte[$erster]); print_r($werte[$letzter]);
            $count=sizeof($werte); $scale="indefinite";
            if     ($werte[$letzter]['TimeStamp']>=$startday) $scale="days";
            elseif ($werte[$letzter]['TimeStamp']>=$startweek) $scale="weeks";
            elseif ($werte[$letzter]['TimeStamp']>=$startmonth) $scale="months";
            elseif ($werte[$letzter]['TimeStamp']>=$startyear) $scale="years";
            $duration = abs($werte[$erster]['TimeStamp'] - $werte[$letzter]['TimeStamp']);
            if ($count>1) $span = $duration/($count-1);               // ein Anfangswert muss abgezogen werden
            else $span = $duration;
            $result["count"]=$count;
            $result["span"]=$span;
            //echo "countperIntervalValues, Span is ".nf($span,"s")."\n";
            if ($letzter == ($count-1)) $result["index"]="index";
            else $result["index"]="time";
            /* Archive speichert mit 0 den neuesten Wert, also erster 0, letzter count-1,
            */
            if ($letzter>$erster)
                {
                if ($termin2>$termin1)  $result["order"]="oldfirst";
                else                    $result["order"]="newfirst";
                }
            else  
                {
                if ($termin1>$termin2) $result["order"]="oldfirst";
                else                   $result["order"]="newfirst";
                }
            $result["anfang"] = $anfang; 
            $result["ende"]=$ende;
            if ($debug) 
                {
                //echo "   countperIntervalValues, Ergebnis ist $count Werte logged per $scale. ";
                //echo "Erster  : ".date("H:i:s d.m.Y",$werte[$erster]['TimeStamp'])."  ";
                //echo "Letzter : ".date("H:i:s d.m.Y",$werte[$letzter]['TimeStamp'])."  ";
                echo "$count Werte im Scale $scale verfügbar. Erster Werte am ".date("d.m.Y H:i:s",$anfang)." bis ".date("d.m.Y H:i:s",$ende)." Span durchschnittlich ".nf($span,"s")."\n";
                if ($debug>1) // egal ob aggregated oder logged Values, aber für Debug wichtig
                    {
                    if (isset($werte[$erster]['Value'])) echo "     Info, Timestamp Value mit Key: $erster : ".date("d.m.Y H:i:s",$termin1)." Wert ".$werte[$erster]['Value']." und $letzter : ".date("d.m.Y H:i:s",$termin2)." Wert ".$werte[$letzter]['Value']."\n";
                    else echo "     Info, Timestamp Value mit Key: $erster : ".date("d.m.Y H:i:s",$termin1)." Wert ".$werte[$erster]['Avg']." und $letzter : ".date("d.m.Y H:i:s",$termin2)." Wert ".$werte[$letzter]['Avg']."\n";
                    }
                //echo "\n";
                }
            return($result);
            }
        else return (false);
        }


    /* Werte vergleichen zwischen Array 1 und 2
     * wenn Timestamp eines Wertes in werte bereits in timeStampknown vorhanden ist nicht als neu identifizieren
     * array wert ist Input und wird mit array timeStampknown verglichen
     * array wert kann unterschiedlichen Namen für den timeStamp haben, dritter Parameter
     */

    function filterNewData($werte,$timeStampknown,$timeStamp="TimeStamp",$debug=false)
        {
        $inputAdd=array();
        $inputChg=array();
        $countAdd=0; $countChg=0;
        if (is_array($timeStamp))
            {
            $value=$timeStamp["Value"];
            $timeStamp=$timeStamp["TimeStamp"];
            }
        else $value="Value";
        if ($debug)
            {
            echo "filterNewData, vergleiche ".count($werte)." neue Daten mit ".count($timeStampknown)." vorhandenen Daten.\n";
            echo "Anzahl Einträge : ".count($werte)." First Key ".array_key_first($werte)." => ".date("d.m.Y H:i",array_key_first($werte))." Last Key ".array_key_last($werte)." => ".date("d.m.Y H:i",array_key_last($werte))."\n"; 
            $max=10; $count=0;
            }
        $count=0;
        /* $input=array(); $input["Add"]=array(); $input["Chg"]=array();
        return($input); */

        foreach ($werte as $wert) 
            {
            //if (($debug) && ($count++==0)) print_R($wert);
            if ((isset($wert[$value])) && (isset($wert[$timeStamp])))          // da kommt noch mehr
                {
                //echo ".";
                //$valueFloat=(float)$wert[$value];                 // umrechnen ?      
                $valueFloat=$wert[$value];
                if (isset($timeStampknown[$wert[$timeStamp]])) 
                    {
                    if ($valueFloat != $timeStampknown[$wert[$timeStamp]]) 
                        {
                        if ( ($debug) && ($countChg<10) )
                            {
                            echo "Wert mit Timestamp ".$wert[$timeStamp]." (".date("d.m.Y H:i",$wert[$timeStamp]).") hat einen Eintrag unterschiedlich zum Archive : ";
                            echo $wert[$value]." != ".$timeStampknown[$wert[$timeStamp]]."\n";
                            }
                        $inputChg[$countChg]["TimeStamp"] = $wert[$timeStamp];
                        $inputChg[$countChg]["Value"] = $valueFloat;
                        $countChg++;
                        }
                    }
                else
                    {
                    if ($valueFloat>0)
                        {
                        if ( ($debug) && ($countAdd<10) )
                            {
                            echo "Wert mit Timestamp ".$wert[$timeStamp]." (".date("d.m.Y H:i",$wert[$timeStamp]).") hat einen neuen Eintrag : ";
                            echo $wert[$value]."   ".(float)$wert[$value]."\n";
                            }
                        $inputAdd[$countAdd]["TimeStamp"] = $wert[$timeStamp];
                        $inputAdd[$countAdd]["Value"] = $valueFloat;
                        $countAdd++;
                        }
                    } 
                }
            else 
                {
                //echo "Warning, wrong Format [$value,$timeStamp] :".json_encode($wert); break;                 // das ist eigentlich normal wenn er die nicht findet
                }
            //if ($count++>$max) break;
            }
        $input=array();
        echo "Es wurde $countAdd neue Werte und $countChg geänderte Werte gefunden.\n";
        $input["Add"]=$inputAdd;
        $input["Chg"]=$inputChg;
        return($input);
        }

    /* ohne config funktionieren so komplexe Funktionen wie addValuesfromCsv nicht
     * in einen erwartbaren Ausgangszustand bringen
     *      Index
     *      Key
     *      Format
     *      result
     */
    function setConfigForAddValues($configInput)
        {
        //parse config file, done twice, also in  readFileCsv
        $config=array();
        configfileParser($configInput, $config, ["INDEX","Index","index" ],"Index" ,[]); 
        configfileParser($configInput, $config, ["KEY","Key","key" ],"Key" ,null); 
        configfileParser($configInput, $config, ["FORMAT","Format","format" ],"Format" ,null); 
        configfileParser($configInput, $config, ["RESULT","Result","result" ],"Result" ,"All");
        configfileParser($configInput, $config, ["TARGET","Target","target" ],"Target" ,null);          // Target durchlassen
        return ($config);
        }

    /* addValuesfromCsv
     *
     * add Values to archive oid from csv file
     * used for 15min and daily power values imported manually from Smart Meter Portals
     * Input is config, following format is expected here and at readFileCsv called in here
     *
     * ähnliche Funktion in AMIS class writeSmartMeterCsvInfoToHtml
     *
     * nur wenn debug false ist werden Werte in das Array geschrieben
     * verwendet 
     *      getArchivedValues
     *      readFileCsv  
     */

    function addValuesfromCsv($file,$oid,$configInput,$debug=true)
        {
        $input=false;
        $config=$this->setConfigForAddValues($configInput);           //parse config file, done twice, also in  readFileCsv

        $debug1=false;          // debug readFileCsv, false spart output
        //$debug1=$debug;
        if ($debug) 
            {
            echo "addValuesfromCsv, target für csv Werte ist OID : $oid. Werte aus dem Archiv auslesen. Config is ".json_encode($config)."\n";
            echo "Aggregation Status für diesen Wert : ".(AC_GetAggregationType($this->archiveID, $oid)?"Zähler":"Standard")."\n";            // bedingung ? erfüllt : nicht erfüllt; 
            if ($debug1>1) echo "Memorysize : ".getNiceFileSize(memory_get_usage(true),false)."/".getNiceFileSize(memory_get_usage(false),false)."\n"; // 123 kb\n";                        
            echo "Archivierte Werte bearbeiten:\n";
            }

        $werte = $this->getArchivedValues($oid,$config,$debug1);            // 2 für debug
        if ($debug) echo "Insgesamt ".count($werte)." Werte aus dem Archive ausgelesen.\n";
        $target=array();
        foreach ($werte as $wert) $target[$wert["TimeStamp"]]=$wert["Value"];
        //$this->showValues($werte,$config);

        $fileOps = new fileOps($file);             // Filenamen gleich mit übergeben, Datei bleibt in der Instanz hinterlegt
        //$index=[];                            // erste Zeile als Index übernehmen
        //$index=["Date","Time","Value"];         // Date und Time werden gemerged
        //if (isset($config$index=["DateTime","Value","Estimate","Dummy"];                                             // Spalten die nicht übernommen werden sollen sind mit Indexwert false
        //$index=["DateTime","Value","Estimate","Dummy"];
        $index=$config["Index"];
        $result=array();                                                        // Ergebnis
        if ($debug) echo "readFileCsv mit Config ".json_encode($config)." und Index ".json_encode($index)." aufgerufen.\n";       // readFileCsv(&$result, $key="", $index=array(), $filter=array(), $debug=false)
        $status = $fileOps->readFileCsv($result,$config,$index,[],$debug1);                  // Archive als Input, status liefert zu wenig Informationen
        if ($debug) echo "Insgesamt ".count($result)." Werte aus der Datei $file ausgelesen.\n";
        if ($debug1>1) echo "Memorysize : ".getNiceFileSize(memory_get_usage(true),false)."/".getNiceFileSize(memory_get_usage(false),false)."\n"; // 123 kb\n";                        

        if (is_array($config["Key"]))        // key extrahieren
            {
            if (isset($config["Key"]["Merge"])) $key=$config["Key"]["Merge"];
            else echo "Config Parameter \"Merge\" id mising. Check Config \"Key\".\n";
            }
        else $key=$config["Key"]; 
        if (isset($config["Target"]["Column"])) 
            {
            if ($debug) echo "Target found : ".$config["Target"]["Column"]."\n";
            $value=$config["Target"]["Column"];
            }
        else $value="Value";
        $keyconfig=array();;
        $keyconfig["TimeStamp"]=$key;
        $keyconfig["Value"]=$value;

        if (isset($config["Result"]["Column"]))
            {
            $ergebnisCol=$config["Result"]["Column"];
            $ergebnisData=array();    
            $line=0;
            if ($debug) echo "Konfiguration $key ".json_encode($ergebnisCol)."\n";
            foreach ($result as $entry) 
                {
                $time=$entry[$key];
                foreach ($ergebnisCol as $Col) 
                    {
                    if ( (isset($entry[$Col])) && ($entry[$Col]>0) )
                        {
                        if (isset($ergebnisData[$Col]["TimeFirst"])===false) $ergebnisData[$Col]["TimeFirst"]=$time;
                        $ergebnisData[$Col]["TimeLast"]=$time;
                        }
                    }
                if ( ($debug) && ($line++<10) )
                    {
                    echo $line."    ";
                    echo $time;
                    foreach ($ergebnisCol as $Col) echo "    ".$entry[$Col]; 
                    echo "\n";
                    }
                }
            //print_r($ergebnisData);
            if ($debug) foreach ($ergebnisData as $Col => $entry) echo $Col."    ".date("d.m.Y H:i",$entry["TimeFirst"])." bis ".date("d.m.Y H:i",$entry["TimeLast"])." \n";
            }

        $input = $this->filterNewData($result,$target,$keyconfig,$debug);
        
        //$this->showValues($write,$config);

        $countAdd = count($input["Add"]);
        if ($debug) echo "Add Logged Values: ".$countAdd."\n";
        $count=0;
        foreach ($input["Add"] as $entry)          // Anzahl neuer Werte schreiben vorerst limitieren
            {
            if ($count > ($countAdd-3001)) $writeInput[]=$entry;
            $count++;
            //if ($count++>999) break;
            }
        if ( ($debug==false) && ($count) ) 
            {
            //print_R($writeInput);
            //foreach ($writeInput as $row => $entry) echo $row."  ".date("d.m.Y H:i:s",$entry["TimeStamp"])."  ".nf($entry["Value"],"kWh")."\n";
            $status=false;
            $status=AC_AddLoggedValues ($this->archiveID, $oid, $writeInput);
            echo "Erfolgreich : $status . ".count($writeInput)." Werte hinzugefügt.\n";
            echo " Zeitraum von ".date("d.m.Y",$writeInput[array_key_first($writeInput)]["TimeStamp"])." bis ".date("d.m.Y",$writeInput[array_key_last($writeInput)]["TimeStamp"])." \n";
            AC_ReAggregateVariable($this->archiveID, $oid);
            }
        elseif ($debug) echo "Debug Mode oder count $count, no add to archive.\n";
        return ($input);            // as result, also useful in Debug Mode
        }



    }   // ende class archiveOps


/* Statistikfunktionen in einer Parent class zusammen gefasst
 *
 * wird von folgenden child classes verwendet
 *      meansCalc
 *      eventLogEvaluate
 *      meansRollEvaluate
 *      maxminCalc
 *
 * auch wenn von archiveOps nicht verwendet wird zumindes setConfiguration zum Abgleich der Config verwendet
 *
 *
 *  setConfiguration            Konfiguration eindeutig bearbeiten und formattieren
 *  wert                        aus Value,TimeStamp den Wert extrahieren
 *
 *
 *
 */

class statistics
    {

    protected $config;

    /* convert config cleanupData
     */
    public function configCleanUpData($configInput)
        {
        /* Wertebereich festlegen */
        $config = array();

        configfileParser($configInput, $config, ["range","RANGE","Range"],"Range",null);
        configfileParser($configInput, $config, ["maxLogsperInterval"],"maxLogsperInterval",10000);         // wird vor Aufruf cleanup angepasst auf Länge array
        configfileParser($configInput, $config, ["deleteSourceOnError"],"deleteSourceOnError",true);
        configfileParser($configInput, $config, ["provideReason"],"provideReason",false);
        return ($config);
        }

    /* convert config processOnData
     */
    public function configProcessOnData($configInput)
        {
        /* Wertebereich festlegen */
        $config = array();

        configfileParser($configInput, $config, ["range","RANGE","Range"],"Range",null);
        configfileParser($configInput, $config, ["delta","DELTA","Delta"],"Delta",null);         
        return ($config);
        }        

    /* convert config meansRoll
     */
    public function configMeansRoll($configInput)
        {
        /* Wertebereich festlegen */
        $config = array();

        configfileParser($configInput, $config, ["direction","DIRECTION","Direction"],"Direction","Backwards");                // backward, forward oder backintime, forthintime
        configfileParser($configInput, $config, ["timestamppos","TIMESTAMPPOS","TimeStampPos"],"TimeStampPos","Mid");                // backward, forward oder backintime, forthintime
        configfileParser($configInput, $config, ["count","Count","COUNT"],"count",false);         
        configfileParser($configInput, $config, ["name","Name","NAME"],"name","unknown");         
        return ($config);
        }        

    /* config ausgeben, Umsetzung auf erwartete Konfigurationen
     */
    public function getConfigMeansRoll()
        {
        $meansRollConfig=array(); 
        if ($this->config["meansRoll"])
            {
            $meansRollConfig=$this->config["meansRoll"];
            $meansRollConfig["CalcDirection"]=$this->config["meansRoll"]["Direction"];           // für dei Kompatibilität, neuester Wert hat einen Mittelwert
            }
        else
            {
            $meansRollConfig["count"]=false;
            $meansRollConfig["name"]="unknown";
            $meansRollConfig["TimeStampPos"]="Mid";
            $meansRollConfig["CalcDirection"]="Backward";           // neuester Wert hat einen Mittelwert
            }
        return($meansRollConfig);
        }

    /* einheitliche Konfiguration mit Variablen für die Nutzung in den Statistikfunktionen
        *       EventLog            true
        *       DataType            Archive, Aggregated, Logged
        *           Aggregated      value if dataType is Aggregated, false if it is Logged or Counter, werte false,0,1,2,
        *           AggregatedValue Avg, 
        *       manAggregate        [Aggregate=>dialy, Format=>standard
        *
        *       KIfeature           none, besondere Auswertungen machen
        *       Split               Split, Änderungen der Skalierung zu einem bestimmten zeitpunkt
        *       OIdtoStore          eine ander OID verwenden als die echte OID
        *
        *       processondata       eigene Unterkonfigurationsgruppe
        *       cleanupdata         eigene Unterkonfigurationsgruppe
        *       meansRoll           fasle oder eigene Unterkonfigurationsgruppe, diese Anzahl werden als vorwerte für den rollierenden Mittelwert verwendet
        * 
        *       returnResult
        *
        *       suppresszero
        *       maxDistance
        *       DoCheck             [suppresszero,maxDistance,isnumeric]
        *
        *       interpolate
        *       integrate
        *       deleteSourceOnError
        *
        *       StartTime 
        *       EndTime
        *       LogChange
        *
        *       Debug
        *       Warning             switch off Warning messages
        *
        *       Logs
        *       maxLogsperInterval    
        *
        */

    public function setConfiguration($logs,$debug=false)
        {

        /* Wertebereich festlegen */
        $config = array();

        if (is_array($logs)) { $logInput = $logs; $logs=0; }
        else $logInput=array();

        configfileParser($logInput, $config, ["MEMORY","Memory","memory" ],"MemoryLimit" ,false);       // if true increase memory limit

        // parse configuration, logInput ist der Input und config der angepasste Output
        configfileParser($logInput, $config, ["EVENTLOG","EventLog","eventLog" ],"EventLog" ,true); 
        configfileParser($logInput, $config, ["DataType","DATATYPE","datatype" ],"DataType" ,"Archive");

        if ($config["DataType"] == "Logged") $config["Aggregated"]=false;
        elseif ($config["DataType"] == "Counter") $config["Aggregated"]=false;
        else 
            {
            configfileParser($logInput, $config, ["Aggregated","AGGREGATED","aggregated" ],"Aggregated" ,false); 
            configfileParser($logInput, $config, ["AggregatedValue","AGGREGATEDVALUE","aggregatedvalue","aggregatedValue" ],"AggregatedValue" ,"Avg"); 
            }

        configFileParser($logInput, $config1, ["manAggregate","MANAGGREGATE","managgregate"],"manAggregate",false);         // false, anderer Wert default daily , array [aggregate=daily,format=>standard]
        if (is_array($config1["manAggregate"]))
            { 
            configFileParser($config1["manAggregate"], $config["manAggregate"], ["Aggregate","aggregate","AGGREGATE"],"Aggregate","daily");
            configFileParser($config1["manAggregate"], $config["manAggregate"], ["Format","format","FORMAT"],"Format","standard");
            configFileParser($config1["manAggregate"], $config["manAggregate"], ["Show","show","SHOW"],"Show",false);
            }
        else $config["manAggregate"] = $config1["manAggregate"];

        configfileParser($logInput, $config, ["KIFeature","KIFEATURE","kifeature","KIfeature" ],"KIfeature" ,"none");
        configfileParser($logInput, $config, ["Split","SPLIT","split"],"Split" ,null);
        configfileParser($logInput, $config, ["OIdtoStore","OIDTOSTORE","oidtostore"],"OIdtoStore",null);

        configfileParser($logInput, $config, ["processondata","PROCESSONDATA","ProcessOnData","processOnData"],"processOnData",null);           // sub Config
        configfileParser($logInput, $config, ["cleanupdata","CLEANUPDATA","CleanupData","CleanUpData","cleanupData"],"cleanupData",null);                         // sub Config
        configFileParser($logInput, $config, ["meansRoll","MEANSROLL","meansroll","MeansRoll"],"meansRoll",false);                                  // sub Config

        if (isset($config["cleanupData"])) $config["cleanupData"]=$this->configCleanUpData($config["cleanupData"]);
        if (isset($config["processOnData"])) $config["processOnData"]=$this->configProcessOnData($config["processOnData"]);
        if (isset($config["meansRoll"])) $config["meansRoll"]=$this->configMeansRoll($config["meansRoll"]);

        configFileParser($logInput, $config, ["returnResult","RETURNRESULT","returnresult","ReturnResult"],"returnResult",false);   // Description

        configfileParser($logInput, $config, ["SuppressZero","SUPPRESSZERO","suppresszero"],"SuppressZero" ,true);
        configFileParser($logInput, $config, ["maxDistance","MAXDISTANCE","maxdistance"],"maxDistance",false);         // default no check for gaps any longer, just warning
        
        configfileParser($logInput, $config2, ["doCheck","DOCHECK","docheck","DoCheck"],"DoCheck" ,false);
        if (is_array($config2["DoCheck"]))
            { 
            configFileParser($config2["DoCheck"], $config["DoCheck"], ["SuppressZero","SUPPRESSZERO","suppresszero"],"SuppressZero" ,true);
            configFileParser($config2["DoCheck"], $config["DoCheck"], ["maxDistance","MAXDISTANCE","maxdistance"],"maxDistance",false);
            configFileParser($config2["DoCheck"], $config["DoCheck"], ["isNumeric","ISNUMERIC","isnumeric"],"isNumeric",true);                      //default
            }
        else 
            {
            $config["DoCheck"]["SuppressZero"] = $config["SuppressZero"];               // kopieren
            $config["DoCheck"]["maxDistance"] = $config["maxDistance"];
            $config["DoCheck"]["isNumeric"] = true;
            }

        configFileParser($logInput, $config, ["interpolate","INTERPOLATE","Interpolate"],"Interpolate",false);                                          // Interpolate false, daily, 
        configFileParser($logInput, $config, ["integrate","INTEGRATE","Integrate"],"Integrate",false);                                          // Integrate false, check and correct integrate/counter values 
        configFileParser($logInput, $config, ["deleteSourceOnError","DELETESOURCEONERROR","deletesourceonerror"],"deleteSourceOnError",true);              // true in werte unset machen wenn fehler

        configfileParser($logInput, $config, ["STARTTIME","StartTime","startTime","starttime" ],"StartTime" ,0);
        configfileParser($logInput, $config, ["ENDTIME","EndTime","endTime","endtime" ],"EndTime" ,0);
        configfileParser($logInput, $config, ["LOGCHANGE","LogChange","logChange","logchange" ],"LogChange" ,["pos"=>5,"neg"=>5]);      // in Prozent auf den Vorwert

        configFileParser($logInput, $config, ["debug","DEBUG","Debug"],"Debug",[]);   // Selective Debugging
        configFileParser($logInput, $config, ["warning","WARNING","Warning"],"Warning",true);   // echo Warning messages

        configFileParser($logInput, $config, ["showtable","SHOWTABLE","Showtable","ShowTable"],"ShowTable",null);   // Darstellungsoptionen für showValues

        if ($logs>1) 
            {
            $logs=round($logs/2)*2;              // zumindest die geforderte Anzahl an Logwerten anzeigen
            $maxLogsperInterval = $logs+$logs/2;
            if ($debug) echo "    analyseValues für $oid (".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)).") aufgerufen, $maxLogsperInterval Werte werden verarbeitet\n";
            }
        else 
            {
            $logs=10;
            $maxLogsperInterval=1;                  // ein Wert reicht aus, max wäre 10
            if (($debug) && (is_array($logs) === false) ) echo "    analyseValues für $oid (".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)).") aufgerufen, alle vorhandenen Werte werden verarbeitet\n";
            }

        //print_r($config);
        $config["Logs"] = $logs;
        $config["maxLogsperInterval"] = $maxLogsperInterval;
        
        $this->config = $config;
        return($config);
        }

    /* meanscalc::updateConfig nachträgliche Konfiguration
     * wenn this->config nicht mehr false ist dann etwas unternehmen
     */
    function updateConfig($configInput=false, $extraDebug=false)
        {
        if ($extraDebug) 
            {
            echo "updateConfig  \n";                
            $this->extendedDebug=true;
            }
        $this->config=$this->setConfiguration($configInput);
        if ( ($this->config["Integrate"]) )
            {
            if ($this->extendedDebug) echo "meansCalc::updateConfig Integrate\n";
            $this->configDelta=true;
            }
        //print_r($this->config);
        }

    /* aus einem Value/Timestamp Paar den Value ausgeben
     */
    public function wert($input)
        {
        $value=false;
        if (isset($input["Avg"]))   $value = $input["Avg"];
        if (isset($input["Value"])) $value = $input["Value"]; 
        return($value);
        }

    /* aus einem Value/Timestamp Paar den Value ausgeben
     */
    public function date($input)
        {
        $value=false;
        if (isset($input["TimeStamp"]))   $value = $input["TimeStamp"];
        return(date("d.m.Y H:i:s",$value));
        }

    /* in einem Value/Timestamp Paar den Value updaten
     */
    public function updateWert(&$input,$value)
        {
        if (isset($input["Avg"]))   $input["Avg"]=$value;
        if (isset($input["Value"])) $input["Value"]=$value; 
        return($input);
        }

    /* in einem Value/Timestamp Paar den Value erhöhen
     */
    public function addWert(&$input,$value)
        {
        if ( (isset($input["Avg"]))   && (is_numeric($input["Avg"])) )   $input["Avg"]   +=$value;
        if ( (isset($input["Value"])) && (is_numeric($input["Value"])) ) $input["Value"] +=$value;             
        return($input);
        }

    }       // ende class statistics


   /* Berechnung von Mittelwerten, Summen und Max/Min, die Ausgaben und Berechnungsgrundlagen erfolgen in einen gemeinsamen Speicher
    * das Ergebnis ist ein externes array, es wird nur der Pointer übergeben
    * verarbeitet Werte mit Zeitstempel und Value, nicht aggregiert mit Avg oder Skalare ohne Zeitstempel
    *
    * beim Construct wird der Name unter dem die Berechnung gespeichert werden soll und die Anzahl der Werte die berücksichtigt werden soll gespeichert
    * wenn ich 11 Werte angebe wird auf 10 zurückgerundet
    * auch wenn in result bereits Werte gespeichert sind werden die Werte extra mit addValue übergeben
    * Ergebnis steht zB in result[full] wenn name full ist. Es können mehrere Mittelwert gleichzeitig berechnet werden
    *
    * für die Berechnung werden folgende Werte angelegt
    *      Count, Count1, Count2, CountFull
    *      Sum, Sum1, Sum2 
    * das bedeutet wir haben entweder zwei oder einen Mittelwert
    *
    * Sonderfall ist Full mit logs=false
    *
    *  __construct
    *  addValue         einen Wert übergeben
    *  checkMinMax
    *  calculate
    *  extrapolate
    *
    * extends statistic
    *       nutzt setConfiguration und addWert, updateWert, date, wert bzw. configCleanUpData, configProcessOnData
    *
    * Abgebrochen wird 
    *       wenn das übergebene array, also der Pointer, kein array ist
    *
    */

class meansCalc extends statistics
    {
    protected $extendedDebug;           // some extra output
    protected $name;
    protected $result;
    protected $sum,$sum1,$sum2,$sumTime1,$sumTime2,$count1,$count2;
    protected $configDelta;
    protected $previousValue, $previousTime;                                        // Mittelwerten aus der Differenz erstellen

    function __construct(&$result,$name="Full",$logs=false)
        {
        if (is_array($result)===false) return (false);
        $this->config=false;
        $this->configDelta = false;                       // false die Werte nehmen, true die Differenz zum Vorwert ausrechnen
        $this->extendedDebug = false;
        $this->previousValue=false; $this->previousTime=false;

        $this->sum=0; $this->sum1=0; $this->sum2=0;
        $this->sumTime1=0; $this->sumTime2=0;
        $this->count=0; $this->count1=0; $this->count2=0;
        
        $this->result=&$result;
        $this->result[$name]=array();
        $this->result[$name]["Sum"]=0;
        $this->result[$name]["Sum1"]=0;
        $this->result[$name]["Sum2"]=0;
        $this->result[$name]["Count1"]=0;
        $this->result[$name]["Count2"]=0;

        $this->result[$name]["Count"]=0;
        if ($logs) $logs=round($logs/2)*2;                             // zumindest die geforderte Anzahl an Logwerten anzeigen, Wert soll durch 2 dividierbar sein
        $this->result[$name]["CountFull"]=$logs;

        $this->result[$name]["First"]=false;
        $this->result[$name]["Last"]=false;

        $this->name=$name;
        return (true);
        }

    /* meansCalc::addValue
     * Übergabe wert[value] und wert[TimeStamp] oder wert
     * alle Werte die hier übergeben werden, werden in sum addiert
     * und an checkMinMax übergeben
     *
     * sum += value; count++; 
     *
     * Spezialfunktion mit logs bzw countFull
     * zählt nur bis CountFull/2 in Sum1 dann in Sum2
     *
     * Zwei Funktionen mit Value/TimeStamp oder ohne
     *
     */
    function addValue($wertInput)
        {
        if (is_array($this->result)===false) return (false);
        if ((isset($wertInput["Value"])===false) && (isset($wertInput["Avg"])))         // Funktion mit Avg/TimeStamp
            {
            $wertInput["Value"]=$wertInput["Avg"];
            }
        if (isset($wertInput["Value"]))         // Funktion mit Value/TimeStamp
            {
            if (is_numeric($wertInput["Value"])===false) return (false);                                // nicht numerische Werte lassen sich nicht addieren
            if ($this->configDelta)             // Delta aus den Vorwerten berechnen
                {
                if ($this->previousValue===false) 
                    {
                    //$value = $wertInput["Value"];                 // Alternative
                    $value=0;
                    }
                else $value = $wertInput["Value"]-$this->previousValue;
                $this->previousValue=$wertInput["Value"]; $this->previousTime=$wertInput["TimeStamp"];
                if ($this->extendedDebug) echo date("d.m.Y H:i:s",$wertInput["TimeStamp"])." ".nf($wertInput["Value"],"mm",12).nf($value,"mm",12)."\n"; 
                }
            else $value = $wertInput["Value"];  // kein Delta berechnen
            $wertInput["Value"]=$value;

            $this->sum += $value;
            $this->count++;
            if ($this->result[$this->name]["CountFull"])            // wenn 0/false alle Werte mitnehmen, keine Teilsummen bilden
                {
                if ($this->result[$this->name]["Count"]<$this->result[$this->name]["CountFull"])
                    {
                    if ($this->result[$this->name]["Count"]<($this->result[$this->name]["CountFull"]/2))
                        {
                        $this->sum1 += $value;
                        $this->sumTime1 += $wertInput["TimeStamp"];
                        $this->count1++;
                        }    
                    else 
                        {
                        $this->sum2 += $value;
                        $this->sumTime2 += $wertInput["TimeStamp"];
                        $this->count2++;                                
                        } 
                    $this->checkMinMax($wertInput);   
                    }
                }
            else            // wenn 0/false alle Werte mitnehmen, keine Teilsummen bilden
                {   
                $this->checkMinMax($wertInput);                 // Min/Max über den ganzen Bereich, übergibt Wert und Zeitstempel
                }

            }
        else                                    // alte Art der Berechnung, ohne Timestamp
            {
            $this->result[$this->name]["Sum"] += $wertInput;
            if ($this->result[$this->name]["CountFull"])            // wenn 0/false alle Werte mitnehmen, keine Teilsummen bilden
                {
                if ($this->result[$this->name]["Count"]<$this->result[$this->name]["CountFull"])
                    {
                    if ($this->result[$this->name]["Count"]<($this->result[$this->name]["CountFull"]/2))
                        {
                        $this->result[$this->name]["Sum1"] += $wertInput;
                        $this->result[$this->name]["Count1"]++;
                        }    
                    else 
                        {
                        $this->result[$this->name]["Sum2"] += $wertInput;
                        $this->result[$this->name]["Count2"]++;
                        }    
                    $this->checkMinMax($wertInput);             // Min/Max nur über den Bereich bis CountFull (logs)

                    }
                }
            else    
                {       
                $this->checkMinMax($wertInput);    // Min/Max über den ganzen Bereich
                }
            }
        $this->result[$this->name]["Count"]++; 
        $this->checkFirstLast($wertInput);               
        return (true);
        }

    /* check Min Max 
     * kommt mehrmals in der Abfrage vor, deshalb eine private function
     */

    private function checkMinMax($wertInput)
        {
        if (isset($wertInput["Value"]))
            {
            if (isset($this->result[$this->name]['Max']))  
                {
                if ($wertInput["Value"]>$this->result[$this->name]['Max'])  
                    {
                    $this->result[$this->name]['Max'] = $wertInput["Value"];
                    $this->result[$this->name]['MaxEntry']["Value"]     = $wertInput["Value"];
                    $this->result[$this->name]['MaxEntry']["TimeStamp"] = $wertInput["TimeStamp"];
                    }
                }
            else 
                {
                $this->result[$this->name]['Max'] = $wertInput["Value"];
                $this->result[$this->name]['MaxEntry']["Value"]     = $wertInput["Value"];
                $this->result[$this->name]['MaxEntry']["TimeStamp"] = $wertInput["TimeStamp"];
                }
            if (isset($this->result[$this->name]['Min']))  
                {
                if ($wertInput["Value"]<$this->result[$this->name]['Min'])  
                    {
                    $this->result[$this->name]['Min'] = $wertInput["Value"];
                    $this->result[$this->name]['MinEntry']["Value"]     = $wertInput["Value"];
                    $this->result[$this->name]['MinEntry']["TimeStamp"] = $wertInput["TimeStamp"];                    
                    }
                }
            else 
                {
                $this->result[$this->name]['Min'] = $wertInput["Value"];
                $this->result[$this->name]['MinEntry']["Value"]     = $wertInput["Value"];
                $this->result[$this->name]['MinEntry']["TimeStamp"] = $wertInput["TimeStamp"];                 
                }
            }
        elseif (is_array($wertInput))
            {
            echo "wrong";
            }
        else
            {
            if (isset($this->result[$this->name]['Max']))  
                {
                if ($wertInput>$this->result[$this->name]['Max'])  
                    {
                    $this->result[$this->name]['Max'] = $wertInput;
                    }
                }
            else 
                {
                $this->result[$this->name]['Max'] = $wertInput;
                }
            if (isset($this->result[$this->name]['Min']))  
                {
                if ($wertInput["Value"]<$this->result[$this->name]['Min'])  
                    {
                    $this->result[$this->name]['Min'] = $wertInput;
                    }
                }
            else 
                {
                $this->result[$this->name]['Min'] = $wertInput;
                }
            }
        }

    /* check First Last 
     * kommt mehrmals in der Abfrage vor, deshalb eine private function
     */

    private function checkFirstLast($wertInput)
        {
        if (isset($wertInput["TimeStamp"]))
            {
            if ($wertInput["TimeStamp"] == 0) echo "+";
            if ( ($this->result[$this->name]['First'] === false) || ($this->result[$this->name]['First']>$wertInput["TimeStamp"]) ) $this->result[$this->name]['First'] = $wertInput["TimeStamp"];
            if ( ($this->result[$this->name]['Last'] === false)  || ($this->result[$this->name]['Last'] <$wertInput["TimeStamp"]) ) $this->result[$this->name]['Last']  = $wertInput["TimeStamp"];
            }
        else echo ".";
        }

    /* für Mittelwert gut geeignet, wenn alles summiert ist am Ende dividieren */

    function calculate()
        {
        if (is_array($this->result)===false) return (false);                
        if ($this->sum>0)
            {
            $this->result[$this->name]["Sum"]=$this->sum;                    
            //echo "Berechne Mittelwert mit TimeStamp \"".$this->name."\":\n";
            if ($this->result[$this->name]["CountFull"])
                {
                if ($this->count1==0) return (false);
                else
                    {
                    $this->result["Result"][$this->name]["MeansVar"][1]["Value"]=$this->sum1/$this->count1;
                    $this->result["Result"][$this->name]["MeansVar"][1]["TimeStamp"]=$this->sumTime1/$this->count1;
                    if ($this->count2>0)
                        {
                        $this->result["Result"][$this->name]["MeansVar"][2]["Value"]=$this->sum2/$this->count2;
                        $this->result["Result"][$this->name]["MeansVar"][2]["TimeStamp"]=$this->sumTime2/$this->count2;
                        $this->result["Result"][$this->name]["Trend"]=(($this->sum1/$this->count1)/($this->sum2/$this->count2)-1)*100;                                            
                        }
                    }
                }
            elseif ($this->result[$this->name]["Count"])  
                {
                $this->result["Result"][$this->name]["Means"]=$this->sum/$this->result[$this->name]["Count"];
                $this->result["Result"][$this->name]["Count"]=$this->result[$this->name]["Count"];                                              // die Anzahl ist nicht bekannt
                }
            }
        else                    // alte Art der Berechnung
            {
            if ($this->result[$this->name]["CountFull"])
                {
                if ($this->result[$this->name]["Count1"]==0) return (false);
                else
                    {
                    $this->result["Result"][$this->name]["Means1"]=$this->result[$this->name]["Sum1"]/$this->result[$this->name]["Count1"];
                    if ($this->result[$this->name]["Count2"]>0)
                        {
                        $this->result["Result"][$this->name]["Means2"]=$this->result[$this->name]["Sum2"]/$this->result[$this->name]["Count2"];
                        $this->result["Result"][$this->name]["Trend"]=($this->result["Result"][$this->name]["Means1"]/$this->result["Result"][$this->name]["Means2"]-1)*100;                
                        }
                    }
                }
            elseif ($this->result[$this->name]["Count"])  
                {
                $this->result["Result"][$this->name]["Means"]=$this->result[$this->name]["Sum"]/$this->result[$this->name]["Count"];
                $this->result["Result"][$this->name]["Count"]=$this->result[$this->name]["Count"];                                              // die Anzahl ist nicht bekannt
                }
            }

        if ( (isset($this->result[$this->name]['Max'])) && (isset($this->result[$this->name]['Min'])) )
            {
            $this->result["Result"][$this->name]['Max'] = $this->result[$this->name]['Max'];
            $this->result["Result"][$this->name]['Min'] = $this->result[$this->name]['Min'];
            }

        if ( (isset($this->result[$this->name]['First'])) && (isset($this->result[$this->name]['Last'])) )
            {
            $this->result["Result"][$this->name]['First'] = $this->result[$this->name]['First'];
            $this->result["Result"][$this->name]['Last']  = $this->result[$this->name]['Last'];
            if ( (isset($this->result[$this->name]["Count"])) && ($this->result[$this->name]["Count"]>0) ) $span = ($this->result["Result"][$this->name]['Last']-$this->result["Result"][$this->name]['First'])/($this->result[$this->name]["Count"]);
            //echo "caculate aufgerufen. ".date("d.m.Y H:i:s",$this->result["Result"][$this->name]['First'])." bis ".date("d.m.Y H:i:s",$this->result["Result"][$this->name]['Last'])."\n";
            }

        return (true);
        }

    /* Mittelwert hat jetzt einen Zeitbereich 
        *
        */

    function extrapolate($youngestTime)
        {
        if ( ($this->count1==0) || ($this->count2==0) ) return (false);
        $duration =  $this->sumTime1/$this->count1-$this->sumTime2/$this->count2;
        $change   =  $this->sum1/$this->count1-$this->sum2/$this->count2;
        $duration2 = $youngestTime-$this->sumTime1/$this->count1;
        $change2 = $change/$duration*$duration2+($this->sum1/$this->count1);
        //echo "Extrapolate ".nf($duration/60/60/24,"Tage")." ".nf($duration2/60/60/24,"Tage")." $change $change2\n";
        $result = $this->result["Result"][$this->name]["MeansVar"];
        unset($this->result["Result"][$this->name]["MeansVar"]);
        $result[0]["Value"]=$change2;
        $result[0]["TimeStamp"]=$youngestTime;
        ksort($result);
        $this->result["Result"][$this->name]["MeansVar"]=$result;
        foreach ($this->result["Result"][$this->name]["MeansVar"] as $index => $entry)
            {
            //echo "$index ".date("d.m.Y H:i:s",$entry["TimeStamp"])." ".$entry["Value"]."\n";
            }
        return (true);
        }

    /* Ausgeben der Berechnungen in lesbarer Form 
        */            

    function print()
        {
        echo "meansCalc::print, result for ".$this->name.":\n";
        if (isset($this->result[$this->name]['MaxEntry']["Value"]))
            {
            echo "     Max Value  ".$this->result[$this->name]['MaxEntry']["Value"]." on ".date("d.m.Y H:i:s",$this->result[$this->name]['MaxEntry']["TimeStamp"])."\n";
            echo "     Min Value  ".$this->result[$this->name]['MinEntry']["Value"]." on ".date("d.m.Y H:i:s",$this->result[$this->name]['MinEntry']["TimeStamp"])."\n";
            if ($this->sum>0)
                {
                echo "Berechne Mittelwert mit TimeStamp \"".$this->name."\":\n";            
                echo "Summe $this->sum for $this->count Werte.  Mittelwert ".($this->sum/$this->count)."\n";
                }
            if ($this->result[$this->name]["CountFull"] != 0)      // 0 oder false
                {
                echo "Daten Intervall\":\n";            
                if ($this->count1>0) echo "1: Summe $this->sum1 for $this->count1 Werte.  Mittelwert ".($this->sum1/$this->count1)."\n";
                if ($this->count2>0) echo "2: Summe $this->sum2 for $this->count2 Werte.  Mittelwert ".($this->sum2/$this->count2)."\n";
                }
            }
        }

    }


   /*  Auswertung von Archive Einträgen, Ausgaben in einen gemeinsamen Speicher
    *  das Ergebnis ist ein externes array, es wird nur der pointer übergeben
    *  es gilt besondere Ereignisse herauszufiltern.
    *  Übergabe config als Parameter:
    *      EventLog                aktiv
    *      LogChange.neg/pos       in prozent vom Wert
    *      LogChange.time          Zeit die betrachtet werden soll
    *      InputValues              das ganze Array mit den Daten, dann wird der aktuelle Index übergeben
    *
    * Ergebnis ist in result, die Inputdaten werden entweder als Einzelwert oder index übergeben
    *
    *
    *  __construct
    *  addValue
    *  addValueAsIndex
    *
    *
    *
    */

class eventLogEvaluate extends statistics
    {
    
    protected $name;
    protected $previousOne,$countPos,$countNeg,$changeDir;
    protected $previousTime;                                            // um die Richtung feststellen zu können
    protected $previousMax,$previousMaxTime,$previousMin,$previousMinTime;
    protected $confEventLog, $confLogChangeNeg, $confLogChangePos, $confLogChangeTime;
    protected $doString;                                                 // Auswertungen für Strings, statt Zahlen
    protected $inputValues;
    protected $result;
    protected $first=false,$debug;
    protected $showmax=false;                           // ein paar Zeilen zum Debug anzeigen

    /* die wichtigsten Variablen initialisieren, Ergebnis der Berechnungen wird in ein vom Auftraggeber vorbereitetes array gespeichert
     *
     * Ergebnis speichern in result[name]
     *     legt zusätzliche Untergruppen an
     *                      eventLog
     *                      countPosMax
     *                      countNegMax
     */

    function __construct(&$result,$name="All",$config=false,$debug=false)
        {
        if (is_array($result)===false) return (false);
        $this->debug = $debug;
        if ($config["DoCheck"]["isNumeric"]==false) $this->doString=true;

        $this->result=&$result;
        /* Config vorbereiten */
        if ( (isset($config["EventLog"])) && ($config["EventLog"]==true) )  $this->confEventLog=true;          
        else $this->confEventLog=false;
        if ( (isset($config["LogChange"]["neg"])) && ($config["LogChange"]["neg"]>0) ) $this->confLogChangeNeg=$config["LogChange"]["neg"];
        else $this->confLogChangeNeg=false;
        if ( (isset($config["LogChange"]["pos"])) && ($config["LogChange"]["pos"]>0) ) $this->confLogChangePos=$config["LogChange"]["pos"];
        else $this->confLogChangePos=false;            
        if ( (isset($config["LogChange"]["time"])) && ($config["LogChange"]["time"]>0) ) 
            {
            $this->confLogChangeTime=$config["LogChange"]["time"];
            //echo "Logchange Time ".nf($this->confLogChangeTime,"s")."\n";
            }
        else $this->confLogChangeTime=false;            
        if ($this->debug) 
            {
            //print_r($config);
            //echo "Config für eventLogEvaluate : ".$this->confEventLog." . ".$this->confLogChangeNeg." . ".$this->confLogChangePos." . ".$this->confLogChangeTime."\n";
            }

        if ( (isset($config["InputValues"])) && (is_array($config["InputValues"])) )
            {
            $this->inputValues = &$config["InputValues"];
            //echo "Array mit Werten übergeben, ".sizeof($this->inputValues)." Einträge, verwende addValueAsIndex:\n";
            }

        /* init der für die Analyse benötigten Variablen, es müssen nicht alle Werte die für die Berechnung benötigt werden als Ergebnis zur Verfügung stehen */
        $this->previousOne=false; $this->previousTime=false;
        $this->countPos=0;
        $this->countNeg=0;
        $this->changeDir=0;
        $this->name=$name;
        $this->showmax=10;

        $this->result[$name]=array();
        $this->result[$name]["eventLog"]=array();
        $this->result[$name]["countPosMax"]=0;
        $this->result[$name]["countNegMax"]=0;
        return (true);
        }

    /* Übergabe wert[value] oder wert[avg] und wert[TimeStamp]
     * previousOne ist rückwärts oder vorwärts möglich, TimeStamp als PreviousTime mit betrachten
     *
     */
    function addValue($wert)
        {
        if (is_array($this->result)===false) return (false);
        if (is_array($wert)===false) return (false);
        if (isset($wert["Avg"])) $messwert = $wert['Avg'];  
        else $messwert = $wert['Value']; 

        if ($this->previousOne===false) 
            {
            $this->previousOne=$messwert;
            $this->previousTime=$wert['TimeStamp'];
            $delay=0;
            }
        else $delay = $this->previousTime-$wert['TimeStamp'];
        if ($delay>0) $changeValue=($this->previousOne/$messwert-1);
        else $changeValue=($messwert/$this->previousOne-1);
        if ( ($this->confEventLog) && ($changeValue<0) )            // von nun an geht es bergab 
            {
            if ($this->debug) echo "-";
            if ( ($this->confLogChangeNeg) && ($changeValue<(-$this->confLogChangeNeg)) )
                {
                //echo "Event: Kursänderung größer -2%: \n";
                //echo "!";
                //echo nf(($wert['Value']/$previousOne-1)*100,"%")." ";
                $this->result[$this->name]["eventLog"][$wert['TimeStamp']] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangeNeg."%"; 
                }
            $this->countNeg++;
            if ($this->changeDir=="pos")                  // das war ein Richtungswechsel
                {
                if ($this->countPos>$this->result[$this->name]["countPosMax"]) $this->result[$this->name]["countPosMax"]=$this->countPos;
                $this->countPos=0;
                }
            $this->changeDir="neg";
            }

        if ( ($this->confEventLog) && ($changeValue>0) )           // von nun an gehts bergauf
            {
            if ($this->debug) echo "+";
            if ( ($this->confLogChangePos) && ($changeValue>$this->confLogChangePos) )
                {
                //echo "Event: Kursänderung größer -2%: \n";
                //echo "!";
                //echo nf(($wert['Value']/$previousOne-1)*100,"%")." ";
                //$this->result[$this->name]["eventLog"][$wert['TimeStamp']]="Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangePos."%"; 
                $this->result[$this->name]["eventLog"][$wert['TimeStamp']]="Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangePos."% Wertänderung ".$this->previousOne." am ".date("d.m.Y H:i:s",$this->previousTime)." auf ".$messwert." ";
                }                
            $this->countPos++;
            if ($this->changeDir=="neg")                  // Richtungswechsel, Analyse des bisherigen Geschehens
                {
                if ($this->countNeg>$this->result[$this->name]["countNegMax"]) $this->result[$this->name]["countNegMax"]=$this->countNeg;
                $this->countNeg=0;
                }
            $this->changeDir="pos";
            }
        /* Update Letzter Wert für Differenzbetrachtung, entweder jeder Wert oder einen Zeitabstand in Sekunden
            * muss eine for Schleife werden
            */
        if ($this->confLogChangeTime)
            {
            $timegone =abs($this->previousTime-$wert['TimeStamp']);         // wann wurde der letzte Wert betrachtet, ein fixes Raster wird darüber gelegt
            if ($timegone>$this->confLogChangeTime)
                {
                //echo "."; 
                $this->previousOne=$messwert;                      // am Ende des Rasters wird der neue Referenzwert geschrieben, bis zum nächsten beginn muss die Differenz erkannt werden
                $this->previousTime=$wert['TimeStamp'];               
                }
            }   
        else            // jeder Wert wird betrachtet
            { 
            $this->previousOne=$messwert;  
            $this->previousTime=$wert['TimeStamp'];               
            }
        return (true);
        }


    /* eventLogEvaluate::addValueAsIndex
     * 
     * wenn ich in der Berechnung auch Vorwerte berücksichtigen muss, dann immer gleich das ganze Array übergeben, vereinfacht die Berechnungen zu einem Zeitpunkt 
     * benötigt den TimeStamp kann aber sowohl Value als auch Max/Min und Avg
     * Automatische Erkennung von Aggregated Werten wenn Avg vorhanden ist
     * bei zB Temperaturwerten muss man immer mit aggregierten Werten arbeiten, da sonst die Datenmenge schnell zu gross wird und die Änderungen zwischen den Messwerten zu klein
     *
     * Es wird ein Index auf das result array übergeben um den aktuellen Wert in Bearbeitung zu identifizieren
     * Messwert wird in previousOne/previousTime für den nächsten Durchlauf gespeichert, beim ersten Mal zusätzlich am Anfang, sonst am Ende der Funktion
     * durch die Veränderung des Timestamps
     * Ergebnis in result[name][eventLog][inputValues[index][TimeStamp]]
     *
     * Konfiguration
     *      confEventLog        $config["EventLog"], true für die Auswertung von Events
     *      confLogChangeTime   $config["LogChange"]["time"], erst nach Erreichen dieser Zeit die Aufzeichnung von Events beginnen
     *      InputValues         eigener Parameter, mit Pointer auf array, daten mit index und Avg oder Value, dieses array wird anstelle des Wertes oder result übergeben
     *
     * letztes, voriges Ergebnis in
     *
     * Prüfungen:
     *  Übergabe Werte als array
     */
    function addValueAsIndex($index)
        {
        // Art des Meswertes für die weitere Bearbeitung herausfinden 
        if (is_array($this->result)===false) return (false);
        if (is_array($this->inputValues)===false) return (false);           // zusätzliche Daten übergeben mit $config["InputValues"]
        if ($this->doString) return (false);                        // STring Analysen noch nicht definiert
        if ((is_int($index)) === false) echo $index." ";
        $aggregated=false;
        if (isset($this->inputValues[$index]["Avg"]))                       // wenn Daten als Avg kommen dann aggregated setzen
            {
            $aggregated=true;
            $messwert = $this->inputValues[$index]["Avg"];          // für previousOne
            }
        elseif (isset($this->inputValues[$index]["Value"])) $messwert = $this->inputValues[$index]["Value"];   // für previousOne 
        else return (false);
        if ($this->showmax) {$this->showmax--; if ($this->debug>1) echo "addValueAsIndex($index : $messwert ".date("d.m. H:i:s",$this->inputValues[$index]['TimeStamp'])."\n"; }

        // beim ersten Mal alles vorbereiten, Ergebnis ist delay, beim ersten Mal 0 sonst die zeitliche Differenz zum vorigen Wert und damit Info ob die Auswertung zeitlich nach vorne oder nach hinten geht 
        if ($this->previousOne===false)         // Wert von der ersten, später letzten Berechnung speichern , benötigt für Einzelwerte Analyse ohne zeitlicher Komponente
            {
            $this->previousOne=$messwert;
            $this->previousTime=$this->inputValues[$index]['TimeStamp'];
            $delay=0;
            if ($aggregated)                       // es gibt aggregierte Werte
                {         
                $this->previousMax     = $this->inputValues[$index]["Max"];
                $this->previousMaxTime = $this->inputValues[$index]["MaxTime"];
                $this->previousMin     = $this->inputValues[$index]["Min"];
                $this->previousMinTime = $this->inputValues[$index]["MinTime"];                               
                }
            else
                {
                $this->previousMax     = $messwert;  
                $this->previousMaxTime = $this->previousTime;                     
                $this->previousMin     = $messwert;   
                $this->previousMinTime = $this->previousTime;
                }
            }
        else $delay = $this->previousTime-$this->inputValues[$index]['TimeStamp'];          // delay wird zur Erkennung der Richtung der zeitlichen Veränderung identifiziert

        // nach all der Vorbereitung ermitteln wir eine Veränderung zum aktuellen Wert (messwert) in changeValue, zeitlich bereinigt 
        if ($delay>0) $changeValue=($this->previousOne/$messwert-1);
        elseif ($delay==0)
            {
            // Delay ist 0, erster Wert, höchster Index
            if ($this->debug>1) echo "Delay=0, Index ist $index, Date ".date("d.m.Y H:i:s",$this->inputValues[$index]['TimeStamp'])."\n";
            $changeValue=0;
            } 
        else
            {
            //echo $delay."\n";
            if ($this->previousOne != 0) $changeValue=($messwert/$this->previousOne-1);
            else $changeValue=0;
            }

        /* zusätzlich ein EventLog erstellen, 
         * event speichern wenn markante Veränderungen erfolgen, wir haben delay und changevalue zum letzten gemessenen Wert, 
         * wenn der Abstand zwischen den Werten sehr klein ist wird die Änderung auch nicht gross ausfallen
         */
        if ($this->confEventLog)                // EventLog eruieren
            {
            if ($this->confLogChangeTime)    // Eventlog für einen Zeitraum evaluieren
                {
                $span=0;
                if ($aggregated)
                    {
                    $messwertSpan        = $this->inputValues[$index+$span]["Avg"];
                    $messwertSpanTime    = $this->inputValues[$index+$span]["TimeStamp"];
                    $messwertSpanMax     = $this->inputValues[$index+$span]["Max"];
                    $messwertSpanMaxTime = $this->inputValues[$index+$span]["MaxTime"];
                    $messwertSpanMin     = $this->inputValues[$index+$span]["Min"];
                    $messwertSpanMinTime = $this->inputValues[$index+$span]["MinTime"];
                    $messwertMax=$messwertSpanMax;$messwertMin=$messwertSpanMin;$messwertMaxTime=$messwertSpanMaxTime;$messwertMinTime=$messwertSpanMinTime;
                    }
                else 
                    {
                    $messwertSpan        = $this->inputValues[$index+$span]["Value"];
                    $messwertSpanTime    = $this->inputValues[$index+$span]["TimeStamp"];
                    $messwertMax=$messwertSpan;$messwertMin=$messwertSpan;$messwertMaxTime=$messwertSpanTime;$messwertMinTime=$messwertSpanTime;
                    }
                $changePos=0; $changeNeg=0;
                /*
                $messwertSpan        = $this->previousOne;          // letzter Wert bevor aufgerufen
                $messwertSpanMax     = $this->previousMax;
                $messwertSpanMaxTime = $this->previousMaxTime;
                $messwertSpanMin     = $this->previousMin;
                $messwertSpanMinTime = $this->previousMinTime; */
                
                do                              // do-while besser als while, weil Werte der Abfrage möglicherweise nicht vorhanden
                    {
                    if ($aggregated)
                        {
                        if ($messwertSpanMax>$messwertMax) { $messwertMax = $messwertSpanMax; $messwertMaxTime = $messwertSpanMaxTime; }
                        if ($messwertSpanMin<$messwertMin) { $messwertMin = $messwertSpanMin; $messwertMinTime = $messwertSpanMinTime; }
                        }    
                    else
                        {
                        if ($messwertSpan>$messwertMax)    { $messwertMax = $messwertSpan; $messwertMaxTime = $messwertSpanTime; }
                        if ($messwertSpan<$messwertMin)    { $messwertMin = $messwertSpan; $messwertMinTime = $messwertSpanTime; }
                        }
                    $span++;                                                            // vom Index weiterzählen
                    if (isset($this->inputValues[$index+$span]["Avg"])) 
                        {
                        $messwertSpan        = $this->inputValues[$index+$span]["Avg"];
                        $messwertSpanMax     = $this->inputValues[$index+$span]["Max"];
                        $messwertSpanMaxTime = $this->inputValues[$index+$span]["MaxTime"];
                        $messwertSpanMin     = $this->inputValues[$index+$span]["Min"];
                        $messwertSpanMinTime = $this->inputValues[$index+$span]["MinTime"];
                        }  
                    elseif (isset($this->inputValues[$index+$span]["Value"])) 
                        {
                        $messwertSpan     = $this->inputValues[$index+$span]["Value"];
                        $messwertSpanTime = $this->inputValues[$index+$span]["TimeStamp"];
                        } 
                    else break;   
                    }
                while ((abs($this->inputValues[$index]['TimeStamp']-$this->inputValues[$index+$span]['TimeStamp']))<=$this->confLogChangeTime);
                //echo "($span)";
                if ( ( ($messwertMaxTime>$messwertMinTime) && ($delay>0) ) || ( ($messwertMaxTime<$messwertMinTime) && ($delay<0) ) ) $changeValue=($messwertMax/$messwertMin-1);
                else $changeValue=($messwertMin/$messwertMax-1);
                //echo nf($changeValue,"%");
                if ($this->first===false)
                    {
                    //$this->first=true;
                    }
                }                   // Ende confLogChangeTime

            $eventEntries = &$this->result[$this->name]["eventLog"];            // hier kommen die Events hin, anderer Pointer als die Datenreihe
            $keyprevious = array_key_last($eventEntries);                           // letzter Eintrag wenn Bezug darauf genommen werden soll
            $keyactual   = $this->inputValues[$index]['TimeStamp'];
            if ($changeValue<0)             // von nun an geht es bergab , changevalue in Prozent
                {
                //echo "-";
                if ( ($this->confLogChangeNeg) && ($changeValue<(-$this->confLogChangeNeg)) )
                    {
                        
                    //echo "Event: Kursänderung größer -2%: \n";
                    //echo "!";
                    //echo nf(($wert['Value']/$previousOne-1)*100,"%")." ";
                    /*if ($this->first===false)
                        {
                        $this->first=true;
                        echo date("d.m.Y H:i:s",$this->previousTime)."       ".$this->previousOne=$messwert."\n";
                        if ($aggregated) for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MaxTime'])."     ".$this->inputValues[$index+$span]["Max"]."     ".date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MinTime'])."     ".$this->inputValues[$index+$span]["Min"]."\n";
                        else             for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['TimeStamp'])."     ".$this->inputValues[$index+$span]["Value"]."\n";
                        }  */
                    $eventEntries[$keyactual]["Change"]    = $changeValue;
                    $eventEntries[$keyactual]["TimeStamp"] = $keyactual;
                    if ($this->confLogChangeTime) 
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".nf($this->confLogChangeNeg,"%").",  Wertänderung $messwertMax ".date("d.m. H:i:s",$messwertMaxTime)." / $messwertMin ".date("d.m. H:i:s",$messwertMinTime);
                        $eventEntries[$keyactual]["Max"]     = $messwertMax;
                        $eventEntries[$keyactual]["MaxTime"] = $messwertMaxTime;
                        $eventEntries[$keyactual]["Min"]     = $messwertMin;
                        $eventEntries[$keyactual]["MinTime"] = $messwertMinTime;
                        }
                    else 
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".nf($this->confLogChangeNeg,"%").", Wertänderung ".$this->previousOne." am ".date("d.m. H:i:s",$this->previousTime)." auf ".$messwert." vom ".date("d.m. H:i:s",$keyactual); 
                        }
                    }
                $this->countNeg++;
                if ($this->changeDir=="pos")                  // das war ein Richtungswechsel
                    {
                    if ($this->countPos>$this->result[$this->name]["countPosMax"]) $this->result[$this->name]["countPosMax"]=$this->countPos;
                    $this->countPos=0;
                    }
                $this->changeDir="neg";
                }

            if ($changeValue>0)            // von nun an gehts bergauf
                {
                //echo "+";
                if ( ($this->confLogChangePos) && ($changeValue>$this->confLogChangePos) )
                    {
                    //echo "Event: Kursänderung größer -2%: \n";
                    //echo "!";
                    //echo nf(($wert['Value']/$previousOne-1)*100,"%")." ";
                    //$this->result[$this->name]["eventLog"][$wert['TimeStamp']]="Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangePos."%"; 
                    /* if ($this->first===false)
                        {
                        $this->first=true;
                        echo date("d.m.Y H:i:s",$this->previousTime)."       ".$this->previousOne=$messwert."\n";
                        if ($aggregated) for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MaxTime'])."     ".$this->inputValues[$index+$span]["Max"]."     ".date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MinTime'])."     ".$this->inputValues[$index+$span]["Min"]."\n";
                        else             for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['TimeStamp'])."     ".$this->inputValues[$index+$span]["Value"]."\n";
                        } */
                    if ( (isset($this->result[$this->name]["eventLog"][$keyprevious]["Change"])) && ($changeValue > $this->result[$this->name]["eventLog"][$keyprevious]["Change"]) ) 
                        {
                        //echo "\n";
                        //unset($this->result[$this->name]["eventLog"][$keyprevious]);
                        }
                    //if ($changeValue > $this->result[$this->name]["eventLog"][$this->previousTime]["Change"]) ) unset($this->result[$this->name]["eventLog"][$this->previousTime]);
                    $event=&$this->result[$this->name]["eventLog"][$this->inputValues[$index]['TimeStamp']];
                    $eventEntries[$keyactual]["Change"]    = $changeValue;
                    $eventEntries[$keyactual]["TimeStamp"] = $keyactual;
                    if ($this->confLogChangeTime)
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".nf($this->confLogChangePos,"%").",  Wertänderung $messwertMax ".date("d.m. H:i:s",$messwertMaxTime)." / $messwertMin ".date("d.m. H:i:s",$messwertMinTime);
                        $eventEntries[$keyactual]["Max"]     = $messwertMax;
                        $eventEntries[$keyactual]["MaxTime"] = $messwertMaxTime;
                        $eventEntries[$keyactual]["Min"]     = $messwertMin;
                        $eventEntries[$keyactual]["MinTime"] = $messwertMinTime;
                        }
                    else                // Eintrag ins EventLog von eventLogEvaluate::addValueAsIndex
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".nf($this->confLogChangePos."%").", Wertänderung ".$this->previousOne." am ".date("d.m. H:i:s",$this->previousTime)." auf ".$messwert." vom ".date("d.m. H:i:s",$keyactual);
                        }
                    }                
                $this->countPos++;
                if ($this->changeDir=="neg")                  // Richtungswechsel, Analyse des bisherigen Geschehens
                    {
                    if ($this->countNeg>$this->result[$this->name]["countNegMax"]) $this->result[$this->name]["countNegMax"]=$this->countNeg;
                    $this->countNeg=0;
                    }
                $this->changeDir="pos";
                }

            /* Nachbearbeitung der Events, neues Event vorhanden, zumindest ein altes Event bereits angelegt */
            if ( (isset($eventEntries[$keyactual])) && (isset($eventEntries[$keyprevious])) )
                {
                if (abs($keyactual-$keyprevious)<=$this->confLogChangeTime)             // Abstand zwischen den Events zu kurz
                    {
                    if ( ($eventEntries[$keyactual]["Change"]<0) && ($eventEntries[$keyprevious]["Change"]<0) )
                        {
                        //if ( ( ($delay>0) &&  ($eventEntries[$keyactual]["Change"] < $eventEntries[$keyprevious]["Change"]) ) || ( ($delay<0) &&  ($eventEntries[$keyactual]["Change"] > $eventEntries[$keyprevious]["Change"]) ) )
                        if ( ($eventEntries[$keyactual]["Change"] < $eventEntries[$keyprevious]["Change"]) )
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]." delete: ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]."\n";
                            unset ($eventEntries[$keyprevious]);
                            }
                        else
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]." delete: ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]."\n";
                            unset ($eventEntries[$keyactual]);
                            }
                        }
                    elseif ( ($eventEntries[$keyactual]["Change"]>0) && ($eventEntries[$keyprevious]["Change"]>0) )
                        {
                        if ( ( ($delay>0) &&  ($eventEntries[$keyactual]["Change"] > $eventEntries[$keyprevious]["Change"]) ) || ( ($delay<0) &&  ($eventEntries[$keyactual]["Change"] > $eventEntries[$keyprevious]["Change"]) ) )
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]." delete: ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]."\n";
                            unset ($eventEntries[$keyprevious]);    
                            }
                        else
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]." delete: ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]."\n";
                            unset ($eventEntries[$keyactual]);
                            }
                        }
                    }
                //echo "Abstand war ".nf($keyprevious-$keyactual,"s")."\n";
                }
            }               // confEventLog true konfiguriert, Events bearbeiten

        $this->previousOne=$messwert;                      // am Ende des Rasters wird der neue Referenzwert geschrieben, bis zum nächsten beginn muss die Differenz erkannt werden
        $this->previousTime=$this->inputValues[$index]['TimeStamp'];
        return (true);
        }

    }


   /*  Auswertung von Archive Einträgen, Ausgaben in einen gemeinsamen Speicher
    *  das Ergebnis ist ein externes array, es wird nur der pointer übergeben
    *  es gilt besondere Ereignisse herauszufiltern, hier nur gaps von geloggten Daten mit vielen Einträgen, die eine Vorverarbeitung mit manueller Aggregation erfordern
    *  Übergabe config als Parameter:
    *      EventLog                aktiv
    *      LogChange.neg/pos       in prozent vom Wert
    *      LogChange.time          Zeit die betrachtet werden soll
    *      InputValues              das ganze Array mit den Daten, dann wird der aktuelle Index übergeben
    *
    * Ergebnis ist in result, die Inputdaten werden entweder als Einzelwert oder index übergeben
    *
    *
    *  __construct
    *  addValue                     abgeänderte und angepasste Routine
    *  addValueAsIndex
    *
    *
    *
    */

class gapsEval extends statistics
    {
    
    protected $name;
    protected $previousOne;
    protected $previousTime;                                            // um die Richtung und den zeitlichen Abstand feststellen zu können
    protected $maxdistance;

    protected $inputValues;
    protected $result;
    protected $first=false,$debug;

    /* die wichtigsten Variablen initialisieren, Ergebnis der Berechnungen wird in ein vom Auftraggeber vorbereitetes array gespeichert
     *
     * Ergebnis speichern in result[name]
     *     legt zusätzliche Untergruppen an
     *                      eventLog
     *                      countPosMax
     *                      countNegMax
     */

    function __construct(&$result,$name="All",$config=false,$debug=false)
        {
        if (is_array($result)===false) return (false);
        $this->debug = $debug;
        $this->result=&$result;             // ist sowieso ein pointer

        /* Config vorbereiten */
        if (isset($config["maxDistance"]))   $this->maxDistance=$config["maxDistance"];          
        else $this->maxDistance=false;

        $this->name=$name;

        /* init der für die Analyse benötigten Variablen, es müssen nicht alle Werte die für die Berechnung benötigt werden als Ergebnis zur Verfügung stehen */
        $this->previousOne=false; $this->previousTime=false;
        $this->result[$name]=array();
        return (true);
        }

    /* gapsEval::addValue
     * Übergabe wert[value] oder wert[avg] und wert[TimeStamp]
     * previousOne ist rückwärts oder vorwärts möglich, TimeStamp als PreviousTime mit betrachten
     *
     */
    function addValue($wert)
        {
        if (is_array($this->result)===false) return (false);
        if (is_array($wert)===false) return (false);
        if (isset($wert["Avg"])) $messwert = $wert['Avg'];  
        else $messwert = $wert['Value']; 

        if ($this->previousOne===false)             // Init der ersten Werten
            {
            $this->previousOne=$messwert;
            $this->previousTime=$wert['TimeStamp'];
            $delay=0;
            }
        else $delay = $this->previousTime-$wert['TimeStamp'];

        if ( $this->maxDistance && ((abs($delay)/60/60)>$this->maxDistance) )            // Abstand auf Stunden umrechnen
            {
            if ($this->debug) echo "Event Abstand von ".date("d.m.Y H:i:s",$wert['TimeStamp'])." bis ".date("d.m.Y H:i:s",$this->previousTime)." ist zu groß.\n";
            $this->result[$this->name][$wert['TimeStamp']]["Event"] = "Event Abstand von ".date("d.m.Y H:i:s",$wert['TimeStamp'])." bis ".date("d.m.Y H:i:s",$this->previousTime)." ist zu groß."; 
            $this->result[$this->name][$wert['TimeStamp']]["StartTime"] = $wert['TimeStamp']; 
            $this->result[$this->name][$wert['TimeStamp']]["EndTime"]   = $this->previousTime; 
            }

        $this->previousTime=$wert['TimeStamp'];            
        return (true);
        }


    /* gapsEval::addValueAsIndex
        * 
        * wenn ich Vorwerte auch berücksichtigen muss, dann das ganze Array übergeben 
        * benötigt den TimeStamp kann aber sowohl Value als auch Max/Min und Avg
        * Automatische Erkennung von Aggregated Werten wenn Avg vorhanden ist
        *
        * Messwert wird in previousOne/previousTime für den nächsten Durchlauf gespeichert, beim ersten Mal zusätzlich am Anfang, sonst am Ende der Funktion
        * durch die Veränderung des Timestamps
        * Ergebnis in result[name][eventLog][inputValues[index][TimeStamp]]
        *
        * Konfiguration
        *      confEventLog        true für die Auswertung
        *      confLogChangeTime   
        *
        * letztes, voriges Ergebnis in
        */

    function addValueAsIndex($index)
        {
        // Art des Meswertes für die weitere Bearbeitung herausfinden 
        if (is_array($this->result)===false) return (false);
        if (is_array($this->inputValues)===false) return (false);
        if ((is_int($index)) === false) echo $index." ";
        $aggregated=false;
        if (isset($this->inputValues[$index]["Avg"])) 
            {
            $aggregated=true;
            $messwert = $this->inputValues[$index]["Avg"];          // für previousOne
            }
        elseif (isset($this->inputValues[$index]["Value"])) $messwert = $this->inputValues[$index]["Value"];   // für previousOne 
        else return (false);

        // beim ersten Mal alles vorbereiten, Ergebnis ist delay, beim ersten Mal 0 sonst die zeitliche Differenz zum vorigen Wert und damit Info ob die Auswertung zeitlich nach vorne oder nach hinten geht 
        if ($this->previousOne===false)         // Wert von der ersten, später letzten Berechnung speichern , benötigt für Einzelwerte Analyse ohne zeitlicher Komponente
            {
            $this->previousOne=$messwert;
            $this->previousTime=$this->inputValues[$index]['TimeStamp'];
            $delay=0;
            if ($aggregated)                       // es gibt aggregierte Werte
                {         
                $this->previousMax     = $this->inputValues[$index]["Max"];
                $this->previousMaxTime = $this->inputValues[$index]["MaxTime"];
                $this->previousMin     = $this->inputValues[$index]["Min"];
                $this->previousMinTime = $this->inputValues[$index]["MinTime"];                               
                }
            else
                {
                $this->previousMax     = $messwert;  
                $this->previousMaxTime = $this->previousTime;                     
                $this->previousMin     = $messwert;   
                $this->previousMinTime = $this->previousTime;
                }
            }
        else $delay = $this->previousTime-$this->inputValues[$index]['TimeStamp'];

        // nach all der Vorbereitung ermitteln wir eine Veränderung in changeValue, zeitlich bereinigt 
        if ($delay>0) $changeValue=($this->previousOne/$messwert-1)*100;
        elseif ($delay==0)
            {
            // Delay ist 0, erster Wert, höchster Index
            if ($this->debug>1) echo "Delay=0, Index ist $index, Date ".date("d.m.Y H:i:s",$this->inputValues[$index]['TimeStamp'])."\n";
            $changeValue=0;
            } 
        else
            {
            //echo $delay."\n";
            if ($this->previousOne != 0) $changeValue=($messwert/$this->previousOne-1)*100;
            else $changeValue=0;
            }

        // zusätzlich ein EventLog erstellen, event soeichern wenn markante Veränderungen erfolgen
        if ($this->confEventLog)
            {
            if ($this->confLogChangeTime)    // Eventlog für einen Zeitraum evaluieren
                {
                $span=0;
                if ($aggregated)
                    {
                    $messwertSpan        = $this->inputValues[$index+$span]["Avg"];
                    $messwertSpanTime    = $this->inputValues[$index+$span]["TimeStamp"];
                    $messwertSpanMax     = $this->inputValues[$index+$span]["Max"];
                    $messwertSpanMaxTime = $this->inputValues[$index+$span]["MaxTime"];
                    $messwertSpanMin     = $this->inputValues[$index+$span]["Min"];
                    $messwertSpanMinTime = $this->inputValues[$index+$span]["MinTime"];
                    $messwertMax=$messwertSpanMax;$messwertMin=$messwertSpanMin;$messwertMaxTime=$messwertSpanMaxTime;$messwertMinTime=$messwertSpanMinTime;
                    }
                else 
                    {
                    $messwertSpan        = $this->inputValues[$index+$span]["Value"];
                    $messwertSpanTime    = $this->inputValues[$index+$span]["TimeStamp"];
                    $messwertMax=$messwertSpan;$messwertMin=$messwertSpan;$messwertMaxTime=$messwertSpanTime;$messwertMinTime=$messwertSpanTime;
                    }
                $changePos=0; $changeNeg=0;
                /*
                $messwertSpan        = $this->previousOne;          // letzter Wert bevor aufgerufen
                $messwertSpanMax     = $this->previousMax;
                $messwertSpanMaxTime = $this->previousMaxTime;
                $messwertSpanMin     = $this->previousMin;
                $messwertSpanMinTime = $this->previousMinTime; */
                
                do                              // do-while besser als while, weil Werte der Abfrage möglicherweise nicht vorhanden
                    {
                    if ($aggregated)
                        {
                        if ($messwertSpanMax>$messwertMax) { $messwertMax = $messwertSpanMax; $messwertMaxTime = $messwertSpanMaxTime; }
                        if ($messwertSpanMin<$messwertMin) { $messwertMin = $messwertSpanMin; $messwertMinTime = $messwertSpanMinTime; }
                        }    
                    else
                        {
                        if ($messwertSpan>$messwertMax)    { $messwertMax = $messwertSpan; $messwertMaxTime = $messwertSpanTime; }
                        if ($messwertSpan<$messwertMin)    { $messwertMin = $messwertSpan; $messwertMinTime = $messwertSpanTime; }
                        }
                    $span++;
                    if (isset($this->inputValues[$index+$span]["Avg"])) 
                        {
                        $messwertSpan        = $this->inputValues[$index+$span]["Avg"];
                        $messwertSpanMax     = $this->inputValues[$index+$span]["Max"];
                        $messwertSpanMaxTime = $this->inputValues[$index+$span]["MaxTime"];
                        $messwertSpanMin     = $this->inputValues[$index+$span]["Min"];
                        $messwertSpanMinTime = $this->inputValues[$index+$span]["MinTime"];
                        }  
                    elseif (isset($this->inputValues[$index+$span]["Value"])) 
                        {
                        $messwertSpan     = $this->inputValues[$index+$span]["Value"];
                        $messwertSpanTime = $this->inputValues[$index+$span]["TimeStamp"];
                        } 
                    else break;   
                    }
                while ((abs($this->inputValues[$index]['TimeStamp']-$this->inputValues[$index+$span]['TimeStamp']))<=$this->confLogChangeTime);
                //echo "($span)";
                if ( ( ($messwertMaxTime>$messwertMinTime) && ($delay>0) ) || ( ($messwertMaxTime<$messwertMinTime) && ($delay<0) ) ) $changeValue=($messwertMax/$messwertMin-1)*100;
                else $changeValue=($messwertMin/$messwertMax-1)*100;
                //echo nf($changeValue,"%");
                if ($this->first===false)
                    {
                    //$this->first=true;
                    }
                }                   // Ende confLogChangeTime

            $eventEntries = &$this->result[$this->name]["eventLog"];
            $keyprevious = array_key_last($eventEntries);   
            $keyactual   = $this->inputValues[$index]['TimeStamp'];
            if ($changeValue<0)             // von nun an geht es bergab , changevalue in Prozent
                {
                //echo "-";
                if ( ($this->confLogChangeNeg) && ($changeValue<(-$this->confLogChangeNeg)) )
                    {
                        
                    //echo "Event: Kursänderung größer -2%: \n";
                    //echo "!";
                    //echo nf(($wert['Value']/$previousOne-1)*100,"%")." ";
                    /*if ($this->first===false)
                        {
                        $this->first=true;
                        echo date("d.m.Y H:i:s",$this->previousTime)."       ".$this->previousOne=$messwert."\n";
                        if ($aggregated) for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MaxTime'])."     ".$this->inputValues[$index+$span]["Max"]."     ".date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MinTime'])."     ".$this->inputValues[$index+$span]["Min"]."\n";
                        else             for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['TimeStamp'])."     ".$this->inputValues[$index+$span]["Value"]."\n";
                        }  */
                    $eventEntries[$keyactual]["Change"]    = $changeValue;
                    $eventEntries[$keyactual]["TimeStamp"] = $keyactual;
                    if ($this->confLogChangeTime) 
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangeNeg."%,  Wertänderung $messwertMax ".date("H:i:s",$messwertMaxTime)." / $messwertMin ".date("H:i:s",$messwertMinTime);
                        $eventEntries[$keyactual]["Max"]     = $messwertMax;
                        $eventEntries[$keyactual]["MaxTime"] = $messwertMaxTime;
                        $eventEntries[$keyactual]["Min"]     = $messwertMin;
                        $eventEntries[$keyactual]["MinTime"] = $messwertMinTime;
                        }
                    else 
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangeNeg."%, Wertänderung ".$this->previousOne." um ".date("H:i:s",$this->previousTime)." auf ".$messwert." um ".date("H:i:s",$this->previousTime); 
                        }
                    }
                $this->countNeg++;
                if ($this->changeDir=="pos")                  // das war ein Richtungswechsel
                    {
                    if ($this->countPos>$this->result[$this->name]["countPosMax"]) $this->result[$this->name]["countPosMax"]=$this->countPos;
                    $this->countPos=0;
                    }
                $this->changeDir="neg";
                }

            if ($changeValue>0)            // von nun an gehts bergauf
                {
                //echo "+";
                if ( ($this->confLogChangePos) && ($changeValue>$this->confLogChangePos) )
                    {
                    //echo "Event: Kursänderung größer -2%: \n";
                    //echo "!";
                    //echo nf(($wert['Value']/$previousOne-1)*100,"%")." ";
                    //$this->result[$this->name]["eventLog"][$wert['TimeStamp']]="Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangePos."%"; 
                    /* if ($this->first===false)
                        {
                        $this->first=true;
                        echo date("d.m.Y H:i:s",$this->previousTime)."       ".$this->previousOne=$messwert."\n";
                        if ($aggregated) for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MaxTime'])."     ".$this->inputValues[$index+$span]["Max"]."     ".date("d.m.Y H:i:s",$this->inputValues[$index+$span]['MinTime'])."     ".$this->inputValues[$index+$span]["Min"]."\n";
                        else             for ($span=0;$span<10;$span++) echo date("d.m.Y H:i:s",$this->inputValues[$index+$span]['TimeStamp'])."     ".$this->inputValues[$index+$span]["Value"]."\n";
                        } */
                    if ( (isset($this->result[$this->name]["eventLog"][$keyprevious]["Change"])) && ($changeValue > $this->result[$this->name]["eventLog"][$keyprevious]["Change"]) ) 
                        {
                        //echo "\n";
                        //unset($this->result[$this->name]["eventLog"][$keyprevious]);
                        }
                    //if ($changeValue > $this->result[$this->name]["eventLog"][$this->previousTime]["Change"]) ) unset($this->result[$this->name]["eventLog"][$this->previousTime]);
                    $event=&$this->result[$this->name]["eventLog"][$this->inputValues[$index]['TimeStamp']];
                    $eventEntries[$keyactual]["Change"]    = $changeValue;
                    $eventEntries[$keyactual]["TimeStamp"] = $keyactual;
                    if ($this->confLogChangeTime)
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangePos."%,  Wertänderung $messwertMax ".date("H:i:s",$messwertMaxTime)." / $messwertMin ".date("H:i:s",$messwertMinTime);
                        $eventEntries[$keyactual]["Max"]     = $messwertMax;
                        $eventEntries[$keyactual]["MaxTime"] = $messwertMaxTime;
                        $eventEntries[$keyactual]["Min"]     = $messwertMin;
                        $eventEntries[$keyactual]["MinTime"] = $messwertMinTime;
                        }
                    else 
                        {
                        $eventEntries[$keyactual]["Event"] = "Event: Kursänderung ".nf($changeValue,"%").", größer als ".$this->confLogChangePos."%, Wertänderung ".$this->previousOne." um ".date("H:i:s",$this->previousTime)." auf ".$messwert." um ".date("H:i:s",$this->previousTime);
                        }
                    }                
                $this->countPos++;
                if ($this->changeDir=="neg")                  // Richtungswechsel, Analyse des bisherigen Geschehens
                    {
                    if ($this->countNeg>$this->result[$this->name]["countNegMax"]) $this->result[$this->name]["countNegMax"]=$this->countNeg;
                    $this->countNeg=0;
                    }
                $this->changeDir="pos";
                }

            /* Nachbearbeitung der Events, neues Event vorhanden, zumindest ein altes Event bereits angelegt */
            if ( (isset($eventEntries[$keyactual])) && (isset($eventEntries[$keyprevious])) )
                {
                if (abs($keyactual-$keyprevious)<=$this->confLogChangeTime)
                    {
                    if ( ($eventEntries[$keyactual]["Change"]<0) && ($eventEntries[$keyprevious]["Change"]<0) )
                        {
                        //if ( ( ($delay>0) &&  ($eventEntries[$keyactual]["Change"] < $eventEntries[$keyprevious]["Change"]) ) || ( ($delay<0) &&  ($eventEntries[$keyactual]["Change"] > $eventEntries[$keyprevious]["Change"]) ) )
                        if ( ($eventEntries[$keyactual]["Change"] < $eventEntries[$keyprevious]["Change"]) )
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]." delete: ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]."\n";
                            unset ($eventEntries[$keyprevious]);
                            }
                        else
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]." delete: ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]."\n";
                            unset ($eventEntries[$keyactual]);
                            }
                        }
                    elseif ( ($eventEntries[$keyactual]["Change"]>0) && ($eventEntries[$keyprevious]["Change"]>0) )
                        {
                        if ( ( ($delay>0) &&  ($eventEntries[$keyactual]["Change"] > $eventEntries[$keyprevious]["Change"]) ) || ( ($delay<0) &&  ($eventEntries[$keyactual]["Change"] > $eventEntries[$keyprevious]["Change"]) ) )
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]." delete: ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]."\n";
                            unset ($eventEntries[$keyprevious]);    
                            }
                        else
                            {
                            //echo "Two Events ".date("d.m.Y H:i:s",$keyprevious)."  ".$eventEntries[$keyprevious]["Change"]." delete: ".date("d.m.Y H:i:s",$keyactual)."  ".$eventEntries[$keyactual]["Change"]."\n";
                            unset ($eventEntries[$keyactual]);
                            }
                        }
                    }
                //echo "Abstand war ".nf($keyprevious-$keyactual,"s")."\n";
                }
            }               // confEventLog true konfiguriert, Events bearbeiten

        $this->previousOne=$messwert;                      // am Ende des Rasters wird der neue Referenzwert geschrieben, bis zum nächsten beginn muss die Differenz erkannt werden
        $this->previousTime=$this->inputValues[$index]['TimeStamp'];
        return (true);
        }

    }


/*  meansRollEvaluate, Auswertung von Archive Einträgen, Input ist ein externes array, es wird nur der pointer übergeben
    *  es gibt auch eine Konfiguration:
    *          TimeStampPos    Begin, Mid, End    Default is End
    *
    * vorhandene functions:
    *  __construct
    *  meansValues
    *
    *
    */

class meansRollEvaluate extends statistics
    {
        
        protected $name;
        protected $input,$config;
        protected $showmax;
        protected $debug;

        /* in der class input werden die Werte gespeichert, ist nur der pointer auf ein externes array 
         */

        function __construct(&$input,$config=false,$debug=false)
            {
            if (is_array($input)===false) return (false);
            $this->input=&$input;

            $this-> debug = $debug;
            //$this-> debug = true;
            /* Config vorbereiten */
            if ($config === false)
                {
                $this->config["TimeStampPos"]="End";
                $this->config["CalcDirection"]="Backward";
                }
            else $this->config=$config; 
            $this->showmax=0;           
            /* init der für die Analyse benötigten Variablen, es müssen nicht alle Werte die für die Berechnung benötigt werden als Ergebnis zur Verfügung stehen */

            return (true);
            }

        /* Übergabe index auf wert[value] oder wert[avg] und wert[TimeStamp] in input und ein count als Wert oder Identifier
         * wir brauchen einen timeStamp um den Wert einem Zeitpunkt zuordnen, sonst false
         *
         * previousOne ist rückwärts oder vorwärts möglich, TimeStamp mit betrachten
         * berechnet einen rollierenden Mittelwert mit countInput Werten
         *      day, week, month
         * count ist die maximale Anzahl an Werten die berücksichtigt wird, wir beginnen bei index und zählen nach oben
         * wenn duration gesetzt ist wird nach Ablauf der Zeit bereits mit der Berechnung abgebrochen
         *
         */
        function meansValues($index, $countInput)
            {
            // preparation of work
            $debug=$this->debug;
            if (is_array($this->input)===false) return (false);                                                 //kein Daten array bedeutet Abbruch
            if (isset($this->input[$index]["TimeStamp"])) $timeStamp = $this->input[$index]["TimeStamp"];       // aktueller TimeStamp entweder false oder mit einem Wert
            else $timeStamp = false; 
            if (is_numeric($countInput)===false)                        // countInput festlegen
                {
                switch (strtoupper($countInput))    
                    {
                    case "YEAR":
                        $count=400;                          // mehr Arbeitstage, Count, es wird nach duration abgebrochen
                        //$debug=false;
                        $duration=(366*24*60*60);         // es werden Zeitstempel verglichen, Kalendertage, Schalttage mitnehmen
                        break;
                    case "MONTH":
                        $count=40;                          // mehr Arbeitstage, Count, es wird nach duration abgebrochen
                        //$debug=false;
                        $duration=(30*24*60*60);         // es werden Zeitstempel verglichen, Kalendertage
                        break;
                    case "WEEK":
                        $count=10;                           // mehr Arbeitstage, Count, es wird nach duration abgebrochen
                        //$debug=false;
                        $duration=(7*24*60*60);         // es werden Zeitstempel verglichen
                        break;
                    case "DAY":
                        $count=10;                           // mehr Arbeitstage, Count, es wird nach duration abgebrochen
                        //$debug=false;
                        $duration=(24*60*60);         // es werden Zeitstempel verglichen
                        break;                         
                    case "4HOUR":
                        $count=10;                           // mehr Arbeitstage, Count, es wird nach duration abgebrochen
                        //$debug=false;
                        $duration=(4*60*60);         // es werden Zeitstempel verglichen
                        break;                         
                    case "HOUR":
                        $count=10;                           // mehr Arbeitstage, Count, es wird nach duration abgebrochen
                        //$debug=false;
                        $duration=(60*60);         // es werden Zeitstempel verglichen
                        break;                         
                    default:
                        break;
                    }
                }
            else                // nu die Werte zählen um den Mittelwert zu bekommen
                {
                $debug=false;
                $count=$countInput;
                $duration=false;                        // es wird nur gezählt
                }

            /* rollierender Mittelwert , diesen und die nächsten count Werte zusammenzählen 
             * Value/Avg und TimeStamp wird benötigt
             * startTime ist der erste Wert
             * wenn kein Wert da ist wird error hochgezählt
             *
             */
            $sumRol=0; $countRol=0; $sumTime=0; $aktTime=false; $value=false; $startTime = false; $endTime=false; $error=0;
            $prevTime=false; $prevValue=false;

            if ($this->config["CalcDirection"]=="Backward") 
                {
                //echo "wir zählen rückwärts.\n";
                $dir = -1;            // backward
                }
            else $dir = 1;                                                        // forward
            for ($i=0;$i<$count;$i++)           // count wird weiter oben berechnet
                {
                $nextIndex=($index+$dir*$i);  // nächster nach vor oder zurück
                if ($nextIndex<0) {  $error=1; $countRol=0; break;}                                                  
                if ($this->showmax) echo "\n ".str_pad("$index+$dir*$i=".$nextIndex,16)."  ".str_pad($countRol,5)."  ".str_pad($countInput,22)." ";

                // alten Wert kopieren, neuen Wert einlesen, falsche Werte ignorieren            
                if ($value) $prevValue=$value;
                if (isset($this->input[$nextIndex]["Value"])) $value = $this->input[$nextIndex]["Value"]; 
                elseif (isset($this->input[$nextIndex]["Avg"])) $value = $this->input[$nextIndex]["Avg"];
                else $value=false;

                // Zeitstempel ermitteln
                if (isset($this->input[$nextIndex]["TimeStamp"])) 
                    {
                    $prevTime=$aktTime;
                    $aktTime = $this->input[$nextIndex]["TimeStamp"];
                    $sumTime += $aktTime;
                    if ($this->showmax) echo date("d.m.Y H:i:s",$aktTime)."  ";
                    if  ($startTime===false)  $startTime=$aktTime;         // Startzeitpunt ermitteln
                    }
                if ($value)
                    {
                    if ($this->showmax) echo "->".$value;             // den Wert, entweder Value oder Avg
                    if (is_numeric($value)) $sumRol += $value;
                    $countRol++;
                    }
                else $error++;                  // kein Wert
                if ( ($duration) && ($aktTime) && ((abs($aktTime-$startTime))>$duration) )           // Abbruch wenn Zeit erreicht wurde
                    {
                    /* Interpolieren nur mehr optional
                    $dif=$value-$prevValue;
                    $dif=$dif-$dif/($aktTime-$prevTime)*$duration;
                    $sumRol=$sumRol-$dif;
                    if ($debug) echo "-> $duration excceed by ".($aktTime-$startTime-$duration)." seconds with Value $value. Last Value $prevValue. Last Time ".date("d.m.Y H:i:s",$prevTime)."  Total Sum Corrected by subtracting $dif.\n";
                    $aktTime=$startTime+$duration;   */
                    break;            // Dauer bereits überschritte es fehlen Werte
                    }
                }
            if ($countRol>0)
                {
                /* Mittelwertberechnung möglich */
                $ergebnis=array();
                $ergebnis["Value"] = $sumRol/$countRol;
                $midTime = $sumTime/$countRol;
                if (strtoupper($this->config["TimeStampPos"])=="MID")
                    {
                    $ergebnis["TimeStamp"]=$midTime;
                    }
                else $ergebnis["TimeStamp"]=$timeStamp;             //Wert der mit Index übergeben wurde
                $ergebnis["startTime"] = $startTime;                // startTime ist der erste Wert
                $ergebnis["endTime"]   = $aktTime;                  // aktTime nach countRol Werten oder duration , Wert für sumRol wurde eventuell interpoliert
                if ($this->showmax) echo "MIttelwert : ".$ergebnis["Value"]." um  ".date("d.m.Y H:i:s",$ergebnis["TimeStamp"])."  ".json_encode($ergebnis)."\n";             // den Wert, entweder Value oder Avg
                }
            if ($this->showmax) $this->showmax--;               // runterzählen bis null
            if ($error) $ergebnis["error"]=$error;
            return ($ergebnis);
            }

        }


/*  Auswertung von Archive Einträgen, Als speicher für das Ergebns wird ein externes array benutzt, es wird nur der pointer übergeben
    *  Immer überprüfen ob alles in Ordnung ist, damit nicht irgendwo ein Speicher überschrieben wird
    *  addValue kann alle drei Formate, nur den Wert, mit TimeStamp oder mit Max/Min Aggregated
    *  Ergebnis ist ein array mit Value/Timestamp. 
    *  Aktuell verwendet in GetValues. 
    *
    *  Berechnet folgende Werte:
    *      Max
    *      Min
    *      Means
    *
    *  Konfiguration:  aktuell keine
    *  Vorwerte:       verfügt über keien Vorwerte, wird immer mit aktuellem Wert aufgerufen
    *
    *  __construct
    *  addValue
    *  calculate
    *  youngest
    *  print
    *
    */

class maxminCalc extends statistics
    {
        
        protected $name;
        protected $result;
        protected $maxValue=false, $maxTime=false, $minValue=false, $minTime=false;                                 // Max/Min Berechnung
        protected $youngest=array();                                                                            // jüngster Wert, mit höchstem Zeitstempel
        protected $oldest=array();                                                                            // ältester Wert, mit niedrigstem Zeitstempel
        protected $sum=0, $sumTime=false, $count=0;                                                                                       // Mittelwert Berechnung
        protected $sum1=0,$sum2=0,$sumTime1=false,$sumTime2=false,$count1=0,$count2=0;                          //

        function __construct(&$result,$name="All",$config=false,$debug=false)
            {
            if (is_array($result)===false) return (false);
            $this->result=&$result;
            if (is_array($this->result)===false) return (false);
            if ($debug) echo "maxminCalc für $name aufgerufen.\n";
            $this->youngest["TimeStamp"] = 0;
            $this->youngest["Value"]     = 0;
            $this->oldest["TimeStamp"] = false;
            $this->oldest["Value"]     = 0;            
            $this->name=$name;
            return (true);
            }

        /* maxminCalc::addValue
         * Übergabe 
         *          wert
         *          wert[value] und wert[TimeStamp]
         *          wert[Max],wert[MaxTime],wert[Min],wert[MinTime].wert[Avg] und wert[TimeStamp]
         */
        function addValue($wertInput)
            {
            //echo ".";
            if (is_array($this->result)===false) return (false);
            if (is_array($wertInput)===false)                                        // Wert ist nur Wert, es gibt keinen Zeitstempel
                {
                $wert["Value"]=$wertInput;
                $wert["TimeStamp"]=false;
                }
            else $wert=$wertInput;
            if (isset($wert["Max"]))                                            // aggregated Archive Avg
                {
                if ( ($this->maxValue===false) || ($this->maxValue<$wert["Max"]) )
                    {
                    $this->maxValue = $wert["Max"]; 
                    $this->maxTime  = $wert["MaxTime"]; 
                    }
                if ( ($this->minValue===false) || ($this->minValue>$wert["Min"]) )
                    {
                    $this->minValue = $wert["Min"]; 
                    $this->minTime  = $wert["MinTime"]; 
                    }
                $this->sum     += $wert["Avg"];                                     // Mittelwert mit Einzelwerte Berechnung
                if ($this->sumTime===false) $this->sumTime = $wert["TimeStamp"];
                else $this->sumTime += $wert["TimeStamp"];

                // Alternative als Dreiecke und Flächen, Integral

                }
            else                                                                // logged Archive Value
                {
                if ( ($this->maxValue===false) || ($this->maxValue<$wert["Value"]) )
                    {
                    $this->maxValue = $wert["Value"]; 
                    $this->maxTime  = $wert["TimeStamp"]; 
                    }
                if ( ($this->minValue===false) || ($this->minValue>$wert["Value"]) )
                    {
                    $this->minValue = $wert["Value"]; 
                    $this->minTime  = $wert["TimeStamp"]; 
                    }
                if (is_numeric($wert["Value"])) $this->sum += $wert["Value"];                      
                if ($wert["TimeStamp"])
                    {
                    if ($this->sumTime===false) $this->sumTime = $wert["TimeStamp"];
                    else $this->sumTime += $wert["TimeStamp"];
                    }
                }

            if ($wert["TimeStamp"]>$this->youngest["TimeStamp"] )         // bei false nicht der Fall, für alle anderen passt es
                {
                $this->youngest["TimeStamp"] = $wert['TimeStamp'];
                if (isset($wert["Avg"]))    $this->youngest["Value"]     = $wert['Avg'];                // Aggregierte Werte auch behandeln
                else                        $this->youngest["Value"]     = $wert['Value'];   
                }

            if ( ($this->oldest["TimeStamp"]===false) || ($wert["TimeStamp"]<$this->oldest["TimeStamp"]) )         // bei false nicht der Fall, für alle anderen passt es
                {
                $this->oldest["TimeStamp"] = $wert['TimeStamp'];
                if (isset($wert["Avg"]))    $this->oldest["Value"]     = $wert['Avg'];                // Aggregierte Werte auch behandeln
                else                        $this->oldest["Value"]     = $wert['Value'];   
                }

            $this->count++;
            }

        function rating($wert)
            {
            $base  = $this->result[$this->name]["Max"]["Value"];       // steht für 0, bsp 22              Schlechteste Berwetung
            $high  = $this->result[$this->name]["Min"]["Value"];       // steht für 1, bsp 0.2             Bestwertung
            $means = $this->result[$this->name]["Means"]["Value"];        // steht für 0,5 , bsp 4
            $rateBase=$means-$base;                         // -18
            $rateHigh=$high-$means;                         // -3.8   negativ weil umgekehrt, grosse Werte nicht die Beste Bewertung haben
            $rate=$high-$base;
            if ($high>$base)                                    // gross ist eins und klein ist 0
                {
                if ($wert>=$means) $ergebnis = abs(($wert-$means)/$rateHigh/2)+0.5;
                else $ergebnis = 0.5-abs(($means-$wert)/$rateBase/2); 
                }
            else                                                // gross ist 0 und klein ist 1, Max-Min ist negativ
                {
                if ($wert<$means) $ergebnis = abs(($wert-$means)/$rateHigh/2)+0.5;                        // bsp 0.2    1..0 => 1..0.5
                else $ergebnis = 0.5-abs(($means-$wert)/$rateBase/2);             // rating ist >0.5              // bsp 22   1   4  0 
                }
            $ergebnis2 = abs(($wert-$base)/$rate);            // base ist 0 
            return($ergebnis);

            }


        /* für Mittelwert gut geeignet, wenn alles summiert ist am Ende dividieren 
         * für Max, Min nur das Array schreiben
         */

        function calculate()
            {
            $this->result[$this->name]["Max"]["Value"]     = $this->maxValue; 
            $this->result[$this->name]["Max"]["TimeStamp"] = $this->maxTime; 
            $this->result[$this->name]["Min"]["Value"]     = $this->minValue; 
            $this->result[$this->name]["Min"]["TimeStamp"] = $this->minTime;
            if ($this->sumTime)
                { 
                $this->result[$this->name]["Means"]["Value"]     = $this->sum/$this->count; 
                $this->result[$this->name]["Means"]["TimeStamp"] = $this->sumTime/$this->count;
                }
            else  $this->result[$this->name]["Means"]["Value"]     = $this->sum/$this->count;
            if ( ($this->oldest["TimeStamp"]) && (($this->count-1)>0) )
                {
                $this->result[$this->name]["Span"] = ($this->youngest["TimeStamp"]-$this->oldest["TimeStamp"])/($this->count-1);
                }
            return (true);
            }    

        function youngest()
            {
            $this->result[$this->name]["Youngest"] = $this->youngest; 
            }

        function oldest()
            {
            $this->result[$this->name]["Oldest"] = $this->oldest; 
            }

        function print()
            {
            echo "maxminCalc::print, result for ".$this->name.":\n";
            echo "     Max Value  ".$this->maxValue." on ".date("d.m.Y H:i:s",$this->maxTime)."\n";
            echo "     Min Value  ".$this->minValue." on ".date("d.m.Y H:i:s",$this->minTime)."\n";
            if ($this->sumTime) echo "     Means Value  ".$this->result[$this->name]["Means"]["Value"]." on ".date("d.m.Y H:i:s",$this->result[$this->name]["Means"]["TimeStamp"])."\n";
            else echo "     Means Value  ".$this->result[$this->name]["Means"]["Value"]."\n";
            }        

        }
      

?>
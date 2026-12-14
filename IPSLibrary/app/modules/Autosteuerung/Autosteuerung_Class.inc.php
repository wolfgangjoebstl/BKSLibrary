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

/*****************************************************************************************************
 *
 * Übersicht verwendete Klassen
 *   AutosteuerungHandler           class zum Anlegen der Konfigurationszeilen im config File
 *   AutosteuerungConfiguration,    abstract class als konfigurierbarer Eventhandler für:
 *          AutosteuerungConfigurationAlexa         class
 *          AutosteuerungConfigurationHandler       class
 *          AutosteuerungConfigurationFloorplan     class
 *          AutosteuerungConfigurationGeofency      class
 *          AutosteuerungConfigurationSetSwitches   class
 *   
 *      Notiz, Funktionsumfang nicht erweitert im Vergleich zur DetectMovement Library
 * 
 *   AutosteuerungOperator          class für Funktionen die zum Betrieb notwendig sind (zB Anwesenheitsberechnung) 
 *   Autosteuerung                  class für die Funktionen die für die Evaluierung der Befehle im Konfigfile notwendig sind. 
 *   AutosteuerungFunktionen,       abstract class für:
 *       AutosteuerungRegler                        class
 *              AutosteuerungReglerStatistics       class extends AutosteuerungRegler
 *       AutosteuerungAnwesenheitsSimulation        class
 *       AutosteuerungAlexa                         class
 *       AutoSteuerungStromheizung                  class für Funktionen rund um die Heizungssteuerung 
 *       AutosteuerungAlarmanlage                   class
 *       AutosteuerungMeasure                       class
 *   Calculations                   class used in AutosteuerungReglerStatistics
 *
 *   Implemented Functions, global  
 * 	    Anwesenheit                 function
 *      iTunesSteuerung
 *      GutenMorgenWecker
 *      Status, StatusParallel, StatusRGB
 *        SwitchFunction
 *      Ventilator2         Heatcontrol
 *      Measure
 *      Alexa               Unterstützung der Steuerung über Alexa 
 *      Ventilator, Ventilator1
 *      Parameter, parseParameter
 *
 * weiter classes
 *   AutosteuerungWebfront
 *
 * defineWebfrontLink
 *
 * Im Detail, das php script Autosteuerung_class ist eine Sammlung aus unterschiedlichen Klassen:
 *
 *    AutosteuerungHandler zum Anlegen der Konfigurationszeilen im config File
 *      Get_EventConfigurationAuto()
 *      Set_EventConfigurationAuto
 *      CreateEvent
 *      StoreEventConfiguration
 *      RegisterAutoEvent
 *      UnRegisterAutoEvent
 *
 *    AutosteuerungConfiguration, abstract class für:
 *       AutosteuerungConfigurationAlexa 
 *       AutosteuerungConfigurationHandler 
 *       AutosteuerungConfigurationFloorplan
 *
 *          mit folgenden abstract functions:
 *              Get_EventConfigurationAuto()
 *              Set_EventConfigurationAuto
 *              CreateEvent
 *              InitEventConfiguration()
 *              StoreEventConfiguration
 *              RegisterAutoEvent
 *              UnRegisterAutoEvent
 *              printAutoEvent
 *              getAutoEvent 
 * 
 *    AutosteuerungOperator für Funktionen die zum Betrieb notwendig sind (zB Anwesenheitsberechnung)
 *      getConfig
 *      Anwesend
 *      setLogicAnwesend
 *      getLogicAnwesend
 *      writeTopologyTable
 *      getGeofencyInformation
 *
 *    Autosteuerung class sind die Funktionen die für die Evaluierung der Befehle im Konfigfile notwendig sind.
 *       getFunctions
 *       isitdark(), isitlight(), isitsleep(), isitwakeup(), isitawake(), isithome(), isitmove(),isitalarm()
 *       isitheatday(),
 *       getDaylight, switchingTimes, timeright,
 *       setNewValue, setNewValueIfDif
 *       trimCommand
 *
 *       ParseCommand, parseName, parseParameter, parseValue,
 *
 *       EvaluateCommand, evalCom_IFDIF, evalCom_LEVEL, ControlSwitchLevel
 *
 *       ExecuteCommand, availableModuleDevice, switchObject, switch
 *
 *
 *    AutosteuerungFunktionen               Abstract Class für, liefert jeweils eigenes Logging, rechts vom Webfront dargestellt
 *       AutosteuerungRegler
 *       AutosteuerungAnwesenheitsSimulation
 *       AutosteuerungAlexa
 *       AutoSteuerungStromheizung für Funktionen rund um die Heizungssteuerung
 *       AutosteuerungAlarmanlage
 *
 *
 *
 *
 *
 *
 *
 *
 *
 *    
 *  
 **************************************************************************************************************/
 
 
/*****************************************************************************************************
 *
 * AutosteuerungHandler zum Anlegen der Konfigurationszeilen im config File
 *
 * werden mittlerweile groestenteils haendisch angelegt, es geht aber auch automatisch, zB für Standardvariablen
 *      __construct
 *      set_Configuration               Konfigurationsmanagement, function Autosteuerung_Setup in Autosteuerung_Configuration.inc.php
 *      get_Configuration               LogDirectory, HeatControl normalisiserte Parameter auslesen
 
 *      Get_EventConfigurationAuto
 *      Set_EventConfigurationAuto
 *      CreateEvent
 *      StoreEventConfiguration
 *      RegisterAutoEvent
 *      UnRegisterAutoEvent 
 *
 **************************************************************************************************************/ 

class AutosteuerungHandler 
	{

		private static $eventConfigurationAuto = array();
		private static $scriptID;

        protected $configuration;       // die Konfiguration

		/**
		 * @public
		 *
		 * Initialisierung des IPSMessageHandlers
		 *
		 */
		public function __construct($scriptID=false) 
            {
            if ($scriptID===false)
                {
                $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
                if (!isset($moduleManager)) 
                    {
                    IPSUtils_Include ('IPSModuleManager.class.php', 'IPSLibrary::install::IPSModuleManager');
                    $moduleManager = new IPSModuleManager('Autosteuerung',$repository);
                    }
                $CategoryIdApp      = $moduleManager->GetModuleCategoryID('app');
                $scriptID  = IPS_GetScriptIDByName('Autosteuerung', $CategoryIdApp);                    
                } 
            /* standardize configuration */       
            $this->configuration = $this->set_Configuration();
			self::$scriptID=$scriptID;
		    }

        /* AutosteuerungHandler::set_Configuration
         * bearbeitet Autosteuerung_Setup, wird von construct in configuration gespeichert
         *
         * Konfigurationsmanagement , Abstraktion mit set und get im AutosteuerungHandler 
         * behandelt das LogDirectory und HeatControl aus Autosteuerung_Setup
         *
         */

        private function set_Configuration()
            {
            $config=array();
            if ((function_exists("Autosteuerung_Setup"))===false) IPSUtils_Include ('Autosteuerung_Configuration.inc.php', 'IPSLibrary::config::modules::Autosteuerung');				
            if (function_exists("Autosteuerung_Setup")) $configInput = Autosteuerung_Setup();
            else $configInput=array();

            // vernünftiges Logdirectory aufsetzen , copy from configInput to config     
            configfileParser($configInput, $config, ["LogDirectory" ],"LogDirectory" ,"/Autosteuerung/");  
            $dosOps = new dosOps();
            $systemDir     = $dosOps->getWorkDirectory(); 
            if (strpos($config["LogDirectory"],"C:/Scripts/")===0) $config["LogDirectory"]=substr($config["LogDirectory"],10);      // Workaround für C:/Scripts"
            $config["LogDirectory"] = $dosOps->correctDirName($systemDir.$config["LogDirectory"]);

            configfileParser($configInput, $config, ["Weather","weather","Wetter","WEATHER","wetter","WETTER" ],"Weather" ,false);

            //configfileParser($configInput, $config, ["Heating", "OELHEIZUNG", "HEIZUNG", "HEATING", "heating", "heizung", "Heizung" ],"Heating" ,false);
            configfileParser($configInput, $configHeating, ["Heating", "OELHEIZUNG", "HEIZUNG", "HEATING", "heating", "heizung", "Heizung" ],"Heating" ,false);
            $config["Heating"]=($this->setHeatingConfig($configHeating)["Heating"]);

            configfileParser($configInput, $configProfiles, ["Profiles", "PROFILES", "PROFILE", "Profile" ],"Profiles" ,[]);
            $config["Profiles"]=$this->setProfilesConfig($configProfiles)["Profiles"];
            
            $configHeatControl=array();
            configfileParser($configInput, $configHeatControl, ["HeatControl" ],"HeatControl" ,array());  
            //print_R($configHeatControl);
            configfileParser($configHeatControl["HeatControl" ], $config["HeatControl" ], ["EVENT_IPSHEAT","SwitchName" ],"SwitchName" ,null);  
            configfileParser($configHeatControl["HeatControl" ], $config["HeatControl" ], ["Module" ],"Module" ,"IPSHeat");  
            configfileParser($configHeatControl["HeatControl" ], $config["HeatControl" ], ["Type" ],"Type" ,"Switch");  
            configfileParser($configHeatControl["HeatControl" ], $config["HeatControl" ], ["AutoFill","Autofill","autofill","AUTOFILL" ],"AutoFill" ,"Aus");          //Default bedeutet Heizung Aus nach einem Update, ReInstall
            configfileParser($configHeatControl["HeatControl" ], $config["HeatControl" ], ["setTemp","settemp","Settemp","SETTEMP","SetTemp" ],"setTemp" ,22);          //Default bedeutet Heizung Aus nach einem Update, ReInstall
            //print_r($config);

            configfileParser($configInput, $config, ["ElectricHeating",'Stromheizung',"Electricheating",'StromHeizung' ],"ElectricHeating" ,array());  

            configfileParser($configInput, $config, ["Illumination",'illumination',"Brightness",'ILLUMINATION' ],"Illumination" ,null);  

            $configFloorplan=array();
            configfileParser($configInput, $configFloorplan, ["FloorPlan","floorplan","FLOORPLAN" ],"FloorPlan" ,array());       // wenn keine Angaben fangen wir mit der Welt an 
            configfileParser($configFloorplan["FloorPlan"], $config["FloorPlan"], ["PlaceToStart","placetostart","PLACETOSTART" ],"PlaceToStart" ,"World");       // wenn keine Angaben fangen wir mit der Welt an 

            return ($config);
            }


        private function setHeatingConfig($configHeating,$debug=false)
            {
            if ($debug) echo "SetHeatingConfig   \n";
            $module="Heating";
            $config=array();
            if (isset($configHeating[$module]))          
                {  
                configfileParser($configHeating[$module], $config[$module], ["innen","innenID","INNEN","Innen","Indoor","IndoorTemp"],"innen",null);    
                configfileParser($configHeating[$module], $config[$module], ["innennames","INNENNAMES","InnenNames","Innennames","IndoorTempNames"],"innennames",null);  
                configfileParser($configHeating[$module], $config[$module], ["aussen","aussenID","AUSSEN","Aussen","Outdoor","OutdoorTemp"],"aussen",null);  
                configfileParser($configHeating[$module], $config[$module], ["kesseltemp","kesseltempID","KESSELTEMP","KesselTemp","Kesseltemp"],"kesseltemp",null);  
                configfileParser($configHeating[$module], $config[$module], ["vorlauf","vorlaufID","VORLAUF","Vorlauf"],"vorlauf",null);  
                configfileParser($configHeating[$module], $config[$module], ["ruecklauf","ruecklaufID","RUECKLAUF","Ruecklauf"],"ruecklauf",null);  
                configfileParser($configHeating[$module], $config[$module], ["pumpe","pumpeXID","PUMPE","Pumpe"],"pumpe",null);  
                configfileParser($configHeating[$module], $config[$module], ["brenner","brennerXID","Brenner","BRENNER"],"brenner",null);  
                configfileParser($configHeating[$module], $config[$module], ["energy","energyID","Energy","BrennerEnergie","ENERGY"],"energy",null);                  
                configfileParser($configHeating[$module], $config[$module], ["firestatus","firestatusID","Firestatus","FireStatus","FIRESTATUS"],"firestatus",null);  
                configfileParser($configHeating[$module], $config[$module], ["tanklevel","tanklevelID","Tanklevel","TankLevel","TANKLEVEL"],"tanklevel",null);  
                configfileParser($configHeating[$module], $config[$module], ["tanklpercm","tanklevelID","Tanklevel","TankLevel","TANKLEVEL"],"tanklpercm",null);  
                configfileParser($configHeating[$module], $config[$module], ["mininterval","Mininterval","MinInterval","MININTERVAL"],"mininterval",null);  
                }

            if (sizeof($config)==0) return [$module=>array()];
            if ($debug) print_r($config);
            return($config);
            }

        private function setProfilesConfig($configHeating,$debug=false)
            {
            if ($debug) echo "SetProfilesConfig   \n";
            $config=array();
            $module="Profiles";            
            if (isset($configHeating[$module]))          
                { 
                foreach ($configHeating[$module] as $index => $entry) 
                    {
                    $configprofile=array();
                    configfileParser($configHeating[$module][$index], $configprofile, ["referencetemp","REFERENCETEMP","Referencetemp","ReferenceTemp"],"referencetemp",null); 
                    configfileParser($configHeating[$module][$index], $configprofile, ["tempmax","TEMPMAX","Tempmax","TempMax"],"tempmax",null); 
                    configfileParser($configHeating[$module][$index], $configprofile, ["tempmin","TEMPMIN","Tempmin","TempMin"],"tempmin",null); 
                    configfileParser($configHeating[$module][$index], $configprofile, ["tempdrop","TEMPDROP","Tempdrop","TempDrop"],"tempdrop",null); 
                    $config[$module][$index]=$configprofile;  
                    }
                }

            if (sizeof($config)==0) return [$module=>array()];
            if ($debug) print_r($config);
            return($config);
            }



        /* AutosteuerungHandler::get_Configuration
         *
         */
        public function get_Configuration()
            {
            return ($this->configuration);
            }

		/* AutosteuerungHandler::Get_EventConfigurationAuto
		 *
		 * Liefert die aktuelle Auto Event Konfiguration
		 *
		 * @return string[] Event Konfiguration
		 */
		protected static function Get_EventConfigurationAuto() {
			if (self::$eventConfigurationAuto == null) {
				self::$eventConfigurationAuto = Autosteuerung_GetEventConfiguration();
			}
			return self::$eventConfigurationAuto;
		}
		
		/* AutosteuerungHandler::Set_EventConfigurationAuto
		 *
		 * Setzen der aktuellen Event Konfiguration
		 *
		 * @param string[] $configuration Neue Event Konfiguration
		 */
		protected static function Set_EventConfigurationAuto($configuration) {
		   self::$eventConfigurationAuto = $configuration;
		}
		
		/**
		 * AutosteuerungHandler::CreateEvent
		 *
		 * Erzeugt ein Event für eine übergebene Variable, das den IPSMessageHandler beim Auslösen
		 * aufruft.
		 *
		 * @param integer $variableId ID der auslösenden Variable
		 * @param string $eventType Type des Events (OnUpdate oder OnChange)
		 */
		function CreateEvent($variableId, $eventType, $scriptId)
			{
			switch ($eventType) {
				case 'OnChange':
					$triggerType = 1;
					break;
				case 'OnUpdate':
					$triggerType = 0;
					break;
				default:
					throw new Exception('Found unknown EventType '.$eventType);
			}
			$eventName = $eventType.'_'.$variableId;
			$eventId   = @IPS_GetObjectIDByIdent($eventName, $scriptId);
			if ($eventId === false) {
				$eventId = IPS_CreateEvent(0);
				IPS_SetName($eventId, $eventName);
				IPS_SetIdent($eventId, $eventName);
				IPS_SetEventTrigger($eventId, $triggerType, $variableId);
				IPS_SetParent($eventId, $scriptId);
				IPS_SetEventActive($eventId, true);
				IPSLogger_Dbg (__file__, 'Created IPSMessageHandler Event for Variable='.$variableId);
			}
		}

		/**
		 * @private
		 *
		 * Speichert die aktuelle Event Konfiguration
		 *
		 * @param string[] $configuration Konfigurations Array
		 */
		protected static function StoreEventConfiguration($configuration, $debug=false)
		   {
			// Build Configuration String
			$configString = '$eventConfiguration = array(';
			if ($debug) echo "StoreEventConfiguration, Configuration wird jetzt wieder gespeichert:\n";
			//print_r($configuration);

			foreach ($configuration as $variableId=>$params) 
				{
                if (!is_array($params) || count($params) % 3 !== 0) {       // Check if the parameters are valid (should be a multiple of 3)
                    throw new IPSMessageHandlerException(
                        "Invalid event parameters for variable $variableId",
                        E_USER_ERROR
                    );
                }                    
                $configString .= PHP_EOL.chr(9).chr(9).chr(9).$variableId.' => array(';
                for ($i=0; $i<count($params); $i=$i+3) 
                    {
                    if ($i>0) $configString .= PHP_EOL.chr(9).chr(9).chr(9).'               ';
                    $configString .= "'".$params[$i]."','".$params[$i+1]."','".$params[$i+2]."',";
                    }
                $configString .= '),';                
                if (IPS_ObjectExists($variableId)==false) 
                    {
                    if ($debug) echo "Objekt $variableId nicht angelegt. Parameter: ".json_encode($params).". Trotzdem in config übernehmen damit es nicht verloren geht ...\n";
                    $configString .= '        /* !!! UNKNOWN variableID  */';                    
                    }
                else
                    {
                    if ($debug) echo "   process ".$variableId."  (".IPS_GetName(IPS_GetParent($variableId))."/".IPS_GetName($variableId).")\n";
                    $configString .= '        /* '.IPS_GetName($variableId).'  '.IPS_GetName(IPS_GetParent($variableId)).'     */';
                    }
				}
			$configString .= PHP_EOL.chr(9).chr(9).chr(9).');'.PHP_EOL.PHP_EOL.chr(9).chr(9);
			//echo $configString;
			// Write to File
			$fileNameFull = IPS_GetKernelDir().'scripts/IPSLibrary/config/modules/Autosteuerung/Autosteuerung_Configuration.inc.php';
			if (!file_exists($fileNameFull)) {
				throw new IPSMessageHandlerException($fileNameFull.' could NOT be found!', E_USER_ERROR);
			}
			$fileContent = file_get_contents($fileNameFull, true);
			$pos1 = strpos($fileContent, '$eventConfiguration = array(');                   // Variable muss sich normalerweise auflösen lassen,bei AutosteuerungHandler immer fix
			$pos2 = strpos($fileContent, 'return $eventConfiguration;');

			if ($pos1 === false or $pos2 === false) {
				throw new IPSMessageHandlerException('EventConfiguration could NOT be found !!!', E_USER_ERROR);
			}
			$fileContentNew = substr($fileContent, 0, $pos1).$configString.substr($fileContent, $pos2);
			file_put_contents($fileNameFull, $fileContentNew);
			self::Set_EventConfigurationAuto($configuration);
			}
            
		/************************************************************************
		 *
		 * Events neu registrieren
		 * Parameter werden ueberschrieben, wenn sie vorher leer waren
		 * Parameter werden nicht ueberschrieben wenn sie aktuell leer sind 
		 *		
		 ********************************************************************************/	

		function registerAutoEvent($variableId, $eventType, $componentParams, $moduleParams, $debug=false)
			{
			$configuration = self::Get_EventConfigurationAuto();
            if ($debug) echo "register Autoevent für $variableId (".IPS_GetName($variableId)."/".IPS_GetName(IPS_GetParent($variableId)).")\n";
			//echo "---> war gespeichert.\n";

			if (array_key_exists($variableId, $configuration))
				{
                if ($debug) echo "  Variable mit ID : ".$variableId." : Event Type $eventType und Parameter, ComponentPars: ".$componentParams." ModulPars: ".$moduleParams." vorhanden.\n";
    			//print_r($configuration[$variableId]);
				$moduleParamsNew = explode(',', $moduleParams);
				$moduleClassNew  = $moduleParamsNew[0];

				$params = $configuration[$variableId];
				//echo "Bearbeite Variable with ID : ".$variableId." : ".count($params)." Parameter, ComponentPars: ".$componentParams." ModulPars: ".$moduleParams."\n";
				//print_r($params);
				$ct_par=count($params);
				if (($ct_par%3)>0)
				    {
					if ($debug) echo "Anzahl Parameter bei ID ".$variableId." : ".$ct_par." da sind ",($ct_par%3)." Parameter zuviel.\n";
					$ct_parN=$ct_par-($ct_par%3);
					for ($i=$ct_parN; $i<$ct_par; $i++)
						{
						unset($configuration[$variableId][$i]);
						}
                    }
                else
                    {
                    $ct_parN=$ct_par;
                    }
                for ($i=0; $i<$ct_parN; $i=$i+3)
                    {
                    $moduleParamsCfg = $params[$i+2];
                    $moduleParamsCfg = explode(',', $moduleParamsCfg);
                    $moduleClassCfg  = $moduleParamsCfg[0];
                    // Found Variable and Module --> Update Configuration
                    if ($moduleClassCfg=$moduleClassNew)
                        {
                        $found = true;
                        $configuration[$variableId][$i]   = $eventType;
                        $configuration[$variableId][$i+1] = $componentParams;
                        $configuration[$variableId][$i+2] = $moduleParams;
                        }
                    }
                }
            else
                {
                if ($debug) echo "Lege neue Variable mit ID : ".$variableId." : Event Type $eventType und Parameter, ComponentPars: ".$componentParams." ModulPars: ".$moduleParams." an.\n";
                //echo "Variable with ID ".$variableId. " not found\n";
                // Variable NOT found --> Create Configuration
                $configuration[$variableId][] = $eventType;
                $configuration[$variableId][] = $componentParams;
                $configuration[$variableId][] = $moduleParams;
                }
            //print_r($configuration);
            self::StoreEventConfiguration($configuration);
            self::CreateEvent($variableId, $eventType, self::$scriptID);
   		    }
		
		/************************************************************************
		 *
		 * einmal registrierte Events können auch gelöscht werden
		 * das Event muss auch später gelöscht werden 
		 *		
		 ********************************************************************************/	
			
		function UnRegisterAutoEvent($variableId)
			{
			$configuration = self::Get_EventConfigurationAuto();

			if (array_key_exists($variableId, $configuration))
				{
				unset($configuration[$variableId]);
				self::StoreEventConfiguration($configuration);
				//self::CreateEvent($variableId, $eventType, self::$scriptID);
				}
   		}			

	} /* ende class */

/*****************************************************************************************************
 *
 * Allgemeiner Handler (Abstract)  zum Anlegen der Konfigurationszeilen im config File und Verwaltung der konfigurierten Events auf Variablenveränderung
 * begrenzt auf 3 Parameter
 *
 *    AutosteuerungConfiguration, abstract class für:
 *       AutosteuerungConfigurationAlexa 
 *       AutosteuerungConfigurationHandler
 *       AutosteuerungConfigurationFloorplan            zum Zeichnen des Floorplans
 *       AutosteuerungConfigurationGeofency
 *       AutosteuerungConfigurationSetSwitches
 *
 *              Get_EventConfigurationAuto()
 *              Set_EventConfigurationAuto
 *              CreateEvent
 *              InitEventConfiguration()
 *              StoreEventConfiguration
 *              RegisterAutoEvent
 *              UnRegisterAutoEvent
 *              printAutoEvent
 *              getAutoEvent  
 *
 * im construct wird der Messagehandler uebergeben
 * mit registerAutoEvent das Create Event verwendet wird ein Event für den Messagehandler angelegt 
 * mit storeEventConfiguration wird das Config File wieder geschrieben
 *
 * Exkurs, Unterschied $this-> und self::
 * this referenziert auf die Instanz, bei static Variablen ist es die selbe Variable für alle Instanzen die mit self adressiert werden kann
 *
 * es wird eine Liste von Events angelegt und im Configfile abgelegt. Wenn das Event feuert wird Autosteuerung aufgerufen
 * in $this->eventConfigurationAuto wird die Konfiguration aus dem file eingelesen und in der class gespeichert, das array wird in der richtigen class angelegt
 * wenn noch keine Konfiguration im File vorhanden ist wird InitEventConfiguration aufgerufen
 * ein update der class config ohne speicherung im File erfolgt mit Set_EventConfigurationAuto 
 * das Speichern im File übernimmt StoreEventConfiguration
 *
 * Wenn es um Events geht die angelegt werden:
 * die Konfiguration ist auf die üblichen drei Parameter begrenzt und kann mit RegisterAutoEvent angelegt werden
 * wenn sich eine Variable verändert feuert das Event
 *
 * wenn es um eine allgemeine Konfigurationsverwaltung geht:
 * RegisterAutoEvent wird nicht verwendet, sondern eine andere neue Routine die das erstellen der Konfiguration übernimmt
 *
 **************************************************************************************************************/ 

abstract class AutosteuerungConfiguration 
	{

    protected $scriptID;        // ScriptID des Autosteuerung Handlers
    protected $debug;           // Debugging
    protected $eventConfigurationAuto;  // Konfiguration der Events 
    protected $identifier;     // Identifier der Konfiguration, zB eventConfiguration
    protected $functionName;   // Functionname der Konfiguration, zB Autosteuerung_GetEventConfiguration
    protected $filename;       // Filename der Konfiguration, zB Autosteuerung_Configuration.inc.php    
    
		/**
		 * @public
		 *
		 * Initialisierung des IPSMessageHandlers, übergibt optional script das bei CreateEvent verwendet wird, hier Autosteuerung
		 * wenn false wird kein Event erzeugt aber die Konfiguration erweitert
         *
		 */
		public function __construct($scriptID=false,$debug=false) {
			$this->scriptID=$scriptID;
            $this->debug=$debug;
		}

		/**
		 * @private
		 *
		 * Liefert die aktuelle Auto Event Konfiguration
		 *
		 * @return string[] Event Konfiguration
		 */
		protected function Get_EventConfigurationAuto() 
			{
			if ($this->eventConfigurationAuto == null) 
				{
				$func=$this->functionName;
				if (function_exists($func)===false)
					{
					echo ">>>>Fehler, Function ".$func."() nicht definiert im Configfile.\n";
					$this->InitEventConfiguration();
					$fatalerror=true;
					}
				$this->eventConfigurationAuto = $func();		/* >>>>>>>> change here */
				if ($this->debug) echo "Config Function heisst : ".$func."\n";	
				}
			return $this->eventConfigurationAuto;
			}
		
		/**
		 * @private
		 *
		 * Setzen der aktuellen Event Konfiguration
		 *
		 * @param string[] $configuration Neue Event Konfiguration
		 */
		protected function Set_EventConfigurationAuto($configuration) {
		   $this->eventConfigurationAuto = $configuration;
		}
		
		/**
		 * AutosteuerungConfiguration::CreateEvent
		 *
		 * Erzeugt ein Event für eine übergebene Variable, das den IPSMessageHandler beim Auslösen
		 * aufruft.
		 *
		 * @param integer $variableId ID der auslösenden Variable
		 * @param string $eventType Type des Events (OnUpdate oder OnChange)
		 */
		function CreateEvent($variableId, $eventType, $scriptId)
			{
			switch ($eventType) 
				{
				case 'OnChange':
					$triggerType = 1;
					break;
				case 'OnUpdate':
					$triggerType = 0;
					break;
				default:
					$triggerType = 99;
					if (is_numeric($variableId) ) throw new Exception('Found unknown EventType '.$eventType);
					break;
				}
			if ($triggerType<99)
				{	
				$eventName = $eventType.'_'.$variableId;
				$eventId   = @IPS_GetObjectIDByIdent($eventName, $scriptId);
				if ($eventId === false) 
					{
					$eventId = IPS_CreateEvent(0);
					IPS_SetName($eventId, $eventName);
					IPS_SetIdent($eventId, $eventName);
					IPS_SetEventTrigger($eventId, $triggerType, $variableId);
					IPS_SetParent($eventId, $scriptId);
					IPS_SetEventActive($eventId, true);
					IPSLogger_Dbg (__file__, 'Created IPSMessageHandler Event for Variable='.$variableId);
					}
				}
			}

		/**
		 * @private
		 *
		 * Speichert die aktuelle Event Konfiguration
		 *
		 * @param string[] $configuration Konfigurations Array
		 */
		protected function InitEventConfiguration()
			{
			// Build Configuration String
			$configString = chr(9).chr(9).'$'.$this->identifier.' = array('.PHP_EOL.PHP_EOL;
			$configString .= chr(9).chr(9).chr(9).');'.PHP_EOL;
			$configString .= chr(9).chr(9).'return $'.$this->identifier.';'.PHP_EOL;				
			$funcString=PHP_EOL.PHP_EOL.chr(9).'function '.$this->functionName.'() {'.PHP_EOL;
			$funcString.=$configString;
			$funcString.=chr(9).'}'.PHP_EOL.PHP_EOL;				

			// Write to File
			$fileNameFull = IPS_GetKernelDir().$this->filename;  /* >>>>>>>> change here */
			if (!file_exists($fileNameFull)) 
				{
				throw new IPSMessageHandlerException($fileNameFull.' could NOT be found!', E_USER_ERROR);
				}
			$fileContent = file_get_contents($fileNameFull, true);
			$pos3 = strpos($fileContent, '?>');
			if ($pos3 === false) {
				throw new IPSMessageHandlerException($fileNameFull.' is not a config file !!!', E_USER_ERROR);
			}
			echo " End of config file Marker ist auf Position ".$pos3."\n"; 
			$fileContentNew = substr($fileContent, 0, $pos3).$funcString.substr($fileContent, $pos3);
			//echo $fileContentNew;
			file_put_contents($fileNameFull, $fileContentNew);
						 
			}

		/**
		 * @private
		 *
		 * Speichert die aktuelle Event Konfiguration
         * die Speicherung erfolgt immer in Gruppen von drei Parametern
		 *
         * wenn der identifier keine Variable ist dann wird nur der Kommentar anders dargestellt
         *
		 * @param string[] $configuration Konfigurations Array
		 */
		protected function StoreEventConfiguration($configuration,$comment="")
		   {
			// Build Configuration String
			$configString = '$'.$this->identifier.' = array(';
            if ($comment != "") $configString .= PHP_EOL.chr(9).chr(9).chr(9).'/* This is the new comment area : '.$comment.' */';
			//echo "----> wird jetzt gespeichert:\n";
			//print_r($configuration);

			foreach ($configuration as $variableId=>$params) 
				{
				//echo "   process ".$variableId."  (".IPS_GetName(IPS_GetParent($variableId))."/".IPS_GetName($variableId).")\n";
				//print_r($params);
                // if (IPS_ObjectExists($variableId))
				if ( is_numeric((string)$variableId) )
					{
					$configString .= PHP_EOL.chr(9).chr(9).chr(9).$variableId.' => array(';
					for ($i=0; $i<sizeof($params); $i=$i+3) 
						{
						if ($i>0) $configString .= PHP_EOL.chr(9).chr(9).chr(9).'               ';
						$configString .= "'".$params[$i]."','".$params[$i+1]."','".$params[$i+2]."',";
						}
					$configString .= '),'.'        /* '.IPS_GetName($variableId).'  '.IPS_GetName(IPS_GetParent($variableId)).'     */';
					}
				else
					{
					$configString .= PHP_EOL.chr(9).chr(9).chr(9).'"'.$variableId.'" => array(';
					for ($i=0; $i<sizeof($params); $i=$i+3) 
						{
						if ($i>0) $configString .= PHP_EOL.chr(9).chr(9).chr(9).'               ';
						$configString .= "'".$params[$i]."','".$params[$i+1]."','".$params[$i+2]."',";
						}
					$configString .= '),'.'        ';
					}
				}
			$configString .= PHP_EOL.chr(9).chr(9).chr(9).');'.PHP_EOL.PHP_EOL.chr(9).chr(9);
			//echo $configString;
			// Write to File
			$fileNameFull = IPS_GetKernelDir().$this->filename;  /* >>>>>>>> change here */
			if (!file_exists($fileNameFull)) {
				throw new IPSMessageHandlerException($fileNameFull.' could NOT be found!', E_USER_ERROR);
			}
			$fileContent = file_get_contents($fileNameFull, true);
			$pos1 = strpos($fileContent, '$'.$this->identifier.' = array(');
			$pos2 = strpos($fileContent, 'return $'.$this->identifier.';');

			if ($pos1 === false or $pos2 === false) {
				throw new IPSMessageHandlerException($this->identifier.' could NOT be found !!!', E_USER_ERROR);
			}
			$fileContentNew = substr($fileContent, 0, $pos1).$configString.substr($fileContent, $pos2);
			file_put_contents($fileNameFull, $fileContentNew);
			$this->Set_EventConfigurationAuto($configuration);
			}
			
		/************************************************************************
		 *
		 * Events neu registrieren
		 * Parameter werden ueberschrieben, wenn sie vorher leer waren
		 * Parameter werden nicht ueberschrieben wenn sie aktuell leer sind 
         *
         * die Struktur im Config ist immer gleich
         *
		 *				$configuration[$variableId][$i]   = $eventType;             On_Update oder On_Change
		 *				$configuration[$variableId][$i+1] = $componentParams;       eine Liste von Parametern
		 *				$configuration[$variableId][$i+2] = $moduleParams;          eine weitere Liste von Parametern
		 *		
		 ********************************************************************************/	

		function registerAutoEvent($variableId, $eventType, $componentParams, $moduleParams)
			{
			$configuration = $this->Get_EventConfigurationAuto();
			//echo "---> war gespeichert.\n";
			//print_r($configuration);

			if (array_key_exists($variableId, $configuration))
				{
				$moduleParamsNew = explode(',', $moduleParams);
				$moduleClassNew  = $moduleParamsNew[0];

				$params = $configuration[$variableId];
				//echo "Bearbeite Variable with ID : ".$variableId." : ".count($params)." Parameter, ComponentPars: ".$componentParams." ModulPars: ".$moduleParams."\n";
				//print_r($params);
				$ct_par=sizeof($params);
				if (($ct_par%3)>0)
				   {
					echo "Anzahl Parameter bei ID ".$variableId." : ".$ct_par." da sind ",($ct_par%3)." Parameter zuviel.\n";
					$ct_parN=$ct_par-($ct_par%3);
					for ($i=$ct_parN; $i<$ct_par; $i++)
						{
						unset($configuration[$variableId][$i]);
						}
               }
            else
               {
               $ct_parN=$ct_par;
               }
				for ($i=0; $i<$ct_parN; $i=$i+3)
					{
					$moduleParamsCfg = $params[$i+2];
					$moduleParamsCfg = explode(',', $moduleParamsCfg);
					$moduleClassCfg  = $moduleParamsCfg[0];
					// Found Variable and Module --> Update Configuration
					if ($moduleClassCfg=$moduleClassNew)
						{
						$found = true;
						$configuration[$variableId][$i]   = $eventType;
						$configuration[$variableId][$i+1] = $componentParams;
						$configuration[$variableId][$i+2] = $moduleParams;
						}
					}
				}
			else
			   {
			   //echo "Lege neue Variable mit ID : ".$variableId." : ".count($params)." Parameter, ComponentPars: ".$componentParams." ModulPars: ".$moduleParams." an.\n";
				//echo "Variable with ID ".$variableId. " not found\n";
				// Variable NOT found --> Create Configuration
				$configuration[$variableId][] = $eventType;
				$configuration[$variableId][] = $componentParams;
				$configuration[$variableId][] = $moduleParams;
				}
				//print_r($configuration);
				$this->StoreEventConfiguration($configuration);
				if ($this->scriptID) $this->CreateEvent($variableId, $eventType, $this->scriptID);
   		}
		
		/************************************************************************
		 *
		 * einmal registrierte Events können auch gelöscht werden
		 * das Event muss auch später gelöscht werden 
		 *		
		 ********************************************************************************/	
			
		function UnRegisterAutoEvent($variableId)
			{
			$configuration = $this->Get_EventConfigurationAuto();

			if (array_key_exists($variableId, $configuration))
				{
				unset($configuration[$variableId]);
				$this->StoreEventConfiguration($configuration);
				//self::CreateEvent($variableId, $eventType, self::$scriptID);
				}
   		}			

		/**
		 *
		 * Druckt die aktuelle Auto Event Konfiguration von function Alexa_GetEventConfiguration
		 *
		 * @return string[] Event Konfiguration
		 */

		function PrintAutoEvent($debug=false) 
			{
            if ($debug) echo "PrintAutoEvent, Function Identifier ".$this->identifier."\n";
			$configuration = $this->Get_EventConfigurationAuto();
			//print_r($configuration);
			if (sizeof($configuration)==0 )
				{
				if ($debug) echo "  No configuration stored.\n";
				}
			else
				{
				$print=array();
				if ($debug) echo "  Configuration has ".sizeof($configuration)." entries.\n";
				foreach ($configuration as $id => $entry)
					{
                    /*    
                    //if ($debug) print_r($entry);
                    $entry2=str_replace("\n","",$entry[2]);
                    //if ($debug) echo "$id    $entry2 \n";                   // entry2 ist zu lange, ueberschüssige blanks weiterhin enthalten, daraus eine Standard Routine machen
                    $kommandotrim=array();
                    $kommandogruppe=explode(";",$entry2);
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
                    echo "Befehl $entry3 \n"; */
                    $ips = new ipsOps();
                    $command=$ips->trimCommand($entry[2]);
					$print[$id]["ID"]=$id;
                    if ((is_numeric($id))==false) $print[$id]["NAME"]="unknown OID";
					else $print[$id]["NAME"]=IPS_GetName($id)."/".IPS_GetName(IPS_GetParent($id))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($id)));
					$print[$id]["MODE"]=$entry[0];
					$print[$id]["FUNCTION"]=$entry[1];
					$print[$id]["COMMAND"]=$command;
					}
				/* sortieren */
                //print_r($print);
				unset($entry);
				foreach ($this->sortList("NAME",$print,"SORT_ASC") as $entry) echo "  ".$entry["ID"]." (".str_pad($entry["NAME"].")",50)." => (".$entry["MODE"]."|".$entry["FUNCTION"]."|".$entry["COMMAND"].",)\n";

				}
			return $configuration;
			}

    /************************************************************
     *
     * liste nach Kriterien/Ueberschriften sortieren
	 * $on ist der Key nach dessen Inhalt sortiert werden soll, $array ist das array mit den Werten
	 * $order kann SORT_ASC oder SORT_DESC sein
	 * Das sortierte $new_array wird als return wert ausgegeben, $sortable_array wird aus $array anhand des keys nachdem sortiert werden soll aufgebaut
	 * bei eindimensionalen arrays wird der Wert des Keys übernommen und nach diesem Wert sortiert
	 *
	 * das array ist multidemsional aufgebaut [ 0 => ["Index"=>"Wert", "Eintrag" => "leer"], 1 => ["Index"=>"String", "Eintrag" => "Voll"]]
	 * sortable_arry = [0 =>"Leer", "1" => "Voll"] wenn nach Eintrag sortiert werden soll
     *
     ****************************************************************************/

	private function sortList($on,$array=array(),$order="SORT_ASC")
		{
		$new_array = array();
		$sortable_array = array();
		if (count($array) > 0) 
			{
			foreach ($array as $k => $v) 
				{
				if (is_array($v)) 
					{
					foreach ($v as $k2 => $v2) 
						{
						if ($k2 == $on) 
							{
							$sortable_array[$k] = $v2;
							}
						}
					} 
				else 
					{
					$sortable_array[$k] = $v;
					}
				}
			switch ($order) 
				{
				case "SORT_ASC":
					asort($sortable_array);
					break;
				case "SORT_DESC":
					arsort($sortable_array);
					break;
				}
			foreach ($sortable_array as $k => $v) 
				{
				$new_array[$k] = $array[$k];
				}
			}
		return $new_array;
		}
			
		/**
		 *
		 * Gibt das aktuelle Auto Event aus
		 *
		 * @return string[] Event Konfiguration
		 */
		function getAutoEvent($ID=null) 
			{
			$configuration = $this->Get_EventConfigurationAuto();
			//print_r($configuration);
			if (sizeof($configuration)>0 )
				{
				//echo "Configuration has ".sizeof($configuration)." entries.\n";
				foreach ($configuration as $id => $entry)
					{
					//echo "  ".$id." => (".$entry[0].",".$entry[1].",".$entry[2].",)\n";
					}
				}
			if ($ID==null)
				{	
				return $configuration;
				}
			else
				{
				if ( isset($configuration[$ID]) ) return $configuration[$ID];
				else return (false);
				}	
			}			

	} /* ende class */

/* class extends abstract class
 */
class AutosteuerungConfigurationAlexa extends AutosteuerungConfiguration
	{
	
	protected $eventConfigurationAuto = array();
	protected $scriptID;
	protected $functionName="Alexa_GetEventConfiguration";
	protected $identifier="alexaConfiguration";
	protected $filename='scripts/IPSLibrary/config/modules/Autosteuerung/Autosteuerung_Configuration.inc.php';
	protected $debug=false;

	} 

/* class extends abstract class
 */
class AutosteuerungConfigurationHandler extends AutosteuerungConfiguration
	{
	
	protected $eventConfigurationAuto = array();
	protected $scriptID;
	protected $functionName="Autosteuerung_GetEventConfiguration";
	protected $identifier="eventConfiguration";
	protected $filename='scripts/IPSLibrary/config/modules/Autosteuerung/Autosteuerung_Configuration.inc.php';
	protected $debug=false;

	} 

/* die Konfiguration für die Anzeige von Stati der Hausautomatisierung auf einem svg Floorplan, als Ablöse für Anwesend
 *
 * beim ersten Aufruf gibt es jede Menge Fehlermeldungen aber es wird ein Config file am Ende des config Files angelegt
 * es wird Get_EventConfigurationAuto() aufgerufen. Wenn die function Floorplan_GetEventConfiguration noch nicht existiert wird InitEventConfiguration aufgerufen
 * die abstract class ist AutosteuerungConfiguration
 *
 * das sind Schwestermodule von detectmovement und evaluateHardware
 * die detectMovement Library ist umfangreicher und für die Behandlung von Events ausgelegt. bei Topology wurde dieses konzept aber ebenfalls ausgehebelt
 * es gibt aber parallelen, die abstract class ist der DetectHandler
 * Wenn die function GetEventConfiguration noch nicht existiert wird InitEventConfiguration aufgerufen
 *
 * enthält zusätzliche Funktionen für die Darstellung und Nutzung des Floorplans
 *
 * class extends abstract class
 *
 */ 
class AutosteuerungConfigurationFloorplan extends AutosteuerungConfiguration
	{
	
	protected $eventConfigurationAuto = array();
	protected $scriptID;
	protected $functionName="Floorplan_GetEventConfiguration";
	protected $identifier="floorplanConfiguration";
	protected $filename='scripts/IPSLibrary/config/modules/Autosteuerung/Autosteuerung_Configuration.inc.php';
	protected $debug=false;

    /* writePhpFile
     * erstellt ein File bewegungsstatus.php das anhand Floorplan_GetEventConfiguration() die Werte als json zurückgibt
     */
    public function writePhpFile()
        {
        // php file schreiben, rueckmeldung json
        $autodirectory=IPS_GetKernelDir()."user\\Autosteuerung\\";
        $fileOps = new fileOps($autodirectory."bewegungsstatus.php");
        //das php in User so schreiben wie die Konfiguration es erfordert
        $php  = '<?php'."\n";
        $php .= 'IPSUtils_Include ("Autosteuerung_Configuration.inc.php","IPSLibrary::config::modules::Autosteuerung");'."\n";
        //$php .= 'IPSUtils_Include ("Autosteuerung_Class.inc.php","IPSLibrary::app::modules::Autosteuerung");'."\n";
        $php .= '$result=array();'."\n";
        $php .= '$events = Floorplan_GetEventConfiguration();'."\n";
        $php .= 'foreach ($events as $oid => $event) {'."\n";
        $php .= '    $lastchange=round(((time()-IPS_GetVariable($oid)["VariableChanged"])/60),0);'."\n";
        $php .= '    $value=(GetValue($oid)?"true":"false");'."\n";
        $php .= '    if (($value=="false") && ($lastchange<60)) $percent=round((60-$lastchange)/60*100,0);'."\n";
        $php .= '    elseif (($value=="false") && ($lastchange>=60)) $percent=0;'."\n";
        $php .= '    else $percent=100;'."\n";
        $php .= '    $cmd=explode("->",$event[2]);'."\n";
        $php .= '    if ( (count($cmd)==2) && ($cmd[0]=="floorplan") ) $result[$cmd[1]]=$value;   }'."\n";
        $php .= 'echo json_encode($result);'."\n";
        $php .= '?>';
        $fileOps->writeFilePhp($php);              
        }

    /*
     * die selbe Routine wie writePhpFile aber zum Ausprobieren ob eh alles passt
     * der config Eintrag hat 3 Werte 0,1,2
     *          0   ROOM
     *          1   
     *          2   floorplan->raum
     */
    public function simuPhpFile()
        {
        $result=array();
        $events = Floorplan_GetEventConfiguration();
        foreach ($events as $oid => $event) {
            $lastchange=round(((time()-IPS_GetVariable($oid)["VariableChanged"])/60),0);
            $value=(GetValue($oid)?"true":"false");
            if (($value=="false") && ($lastchange<60)) $percent=round((60-$lastchange)/60*100,0);
            elseif (($value=="false") && ($lastchange>=60)) $percent=0;
            else $percent=100;
            $cmd=explode("->",$event[2]);
            if ( (count($cmd)==2) && ($cmd[0]=="floorplan") ) $result[$cmd[1]]=$value;   }
        return (json_encode($result));            
        }
    /*
     * ein script erstellen dass die ids entsprechend anpasst
     */
    public function writeScript()
        {
        $js = new jsSnippets();    
        $script = '<script>';
        $ready  = 'function updateRoomColors() {
                fetch("../user/Autosteuerung/bewegungsstatus.php")  // Pfad zur PHP-Datei
                .then(response => response.json())
                .then(data => {
                    document.getElementById("statusinfofloorplan").innerHTML = JSON.stringify(data);
                    // Räume entsprechend der Bewegungsdaten einfärben
                    Object.keys(data).forEach((key) => {   
                        if (data[key]=="true") color="red"; else color="lightgrey";
                        if (elem=document.getElementById(key)) elem.style.fill = color; 
                    });
                });
            }

            // Aktualisiere die Raumfarben alle 5 Sekunden
            setInterval(updateRoomColors, 5000);';
        $script .= $js->ready($ready);;    
        $script .= '</script>';
        return ($script);
        }

     public function loadFloorplan()
        {
        $dosOps = new dosOps();
        $configdirectory=IPS_GetKernelDir()."scripts\\IPSLibrary\\config\\modules\\Autosteuerung";
        $dir = $dosOps->readSourceDir($configdirectory,true);         // true echo Verzeichnis
        $found = $dosOps->readdirToArray($configdirectory,["filter"=>"*.svg"]);
        //print_r($found);
        if ($found && (sizeof($found)==1) ) 
            {
            echo "Grundriss gefunden \"".$found[0]."\"\n"; 
            $filesvg = $dosOps->readFileToString($configdirectory."\\".$found[0]);          // check ob eingelesenes svg den Grundanforderungen entspricht
            return ($filesvg);
            }
        return (false);
        }

    /*
     * das von InkScape erstellte svg File etwas anpassen
     * svg Attribute width und height auf 100% setzen 
     */
     public function modifyFloorplan($filesvg)
        {
        $floorplan=""; 
        $doc = new DOMDocument();           // die vorhandenen und von javascript bekannten Routinen verwenden
        $doc->loadXML($filesvg);

        // Beispiel: Ändere die Füllfarbe eines bestimmten <tagname>-Elements
        $elems = $doc->getElementsByTagName('svg');            // alle elemente heraussuchen
        //echo "Insgesamt ".count($elems)." gefunden.\n";
        if (count($elems)==1)
            {
            // Iteriere durch alle Elemente und ändere ein Attribut
            foreach ($elems as $elem) {
                $elem->setAttribute('width', '100%'); // Ändere die Füllfarbe auf Rot
                $elem->setAttribute('height', '100%'); // Ändere die Füllfarbe auf Rot
                }
  
            // Ausgabe: Geänderte SVG als String
            $floorplan = $doc->saveXML();            
            }
        return ($floorplan);
        }

	} 

/* die Konfiguration für die Anzeige von Geofency Informationen
 *
 *
 * class extends abstract class
 */ 
class AutosteuerungConfigurationGeofency extends AutosteuerungConfiguration
	{
	
	protected $eventConfigurationAuto = array();
	protected $scriptID;
	protected $functionName="Geofency_GetEventConfiguration";
	protected $identifier="geofencyConfiguration";
	protected $filename='scripts/IPSLibrary/config/modules/Autosteuerung/Autosteuerung_Configuration.inc.php';
	protected $debug=false;



	}

/* class extends abstract class
 */
class AutosteuerungConfigurationSetSwitches extends AutosteuerungConfiguration
    {
    
    protected $eventConfigurationAuto = array();
    protected $scriptID;
    protected $functionName="Autosteuerung_SetSwitches2";
    protected $identifier="setswitchesConfiguration";
    protected $filename='scripts/IPSLibrary/config/modules/Autosteuerung/Autosteuerung_Configuration.inc.php';
 	protected $debug=false;
   
    protected function Get_EventConfigurationAuto()           // neu übernehmen, mit Fehlerbehebung
        {
        if ($this->eventConfigurationAuto == null) 
            {
            $func=$this->functionName;
            if (function_exists($func)===false)
                {
                echo ">>>>Fehler, Function ".$func."() nicht definiert im Configfile.\n";
                $this->InitEventConfiguration();
                $fatalerror=true;
                $this->eventConfigurationAuto = array();
                }
            else $this->eventConfigurationAuto = $func();		/* >>>>>>>> change here */
            //echo "Config Function heisst : ".$func."\n";	
            }
        return $this->eventConfigurationAuto;
        }

    public function getNameOfClass()            // neu übernehmen
        {
        return static::class;
        }

    protected function InitEventConfiguration()               // neu übernehmen
        {
        $class = $this->getNameOfClass();
        // Build Configuration String
        $configString  = chr(9).chr(9).'$'.$this->identifier.' = array('.PHP_EOL.PHP_EOL;
        $configString .= chr(9).chr(9).chr(9).');'.PHP_EOL;
        $configString .= chr(9).chr(9).'return $'.$this->identifier.';'.PHP_EOL;	

        $commentString  = chr(9).'/* '.$class.'::'.$this->functionName.PHP_EOL;
        $commentString .= chr(9).' *'.PHP_EOL;
        $commentString .= chr(9).' */'.PHP_EOL;

        $funcString = $commentString.chr(9).'function '.$this->functionName.'() {'.PHP_EOL;
        $funcString.=$configString;
        $funcString.=chr(9).'}'.PHP_EOL.PHP_EOL;				

        // Write to File
        $fileNameFull = IPS_GetKernelDir().$this->filename;  /* >>>>>>>> change here */
        if (!file_exists($fileNameFull)) 
            {
            throw new IPSMessageHandlerException($fileNameFull.' could NOT be found!', E_USER_ERROR);
            }
        $fileContent = file_get_contents($fileNameFull, true);
        $pos3 = strpos($fileContent, '?>');
        if ($pos3 === false) {
            throw new IPSMessageHandlerException($fileNameFull.' is not a config file !!!', E_USER_ERROR);
        }
        //echo " End of config file Marker ist auf Position ".$pos3."\n"; 
        $fileContentNew = substr($fileContent, 0, $pos3).$funcString.substr($fileContent, $pos3);
        //echo $fileContentNew;
        file_put_contents($fileNameFull, $fileContentNew);
                        
        }

    /* Store array structure ohne Bezug auf Events
     */
    function StoreConfiguration($configuration)
        {
        $ipsOps=new ipsOps(); 
        $config = self::Get_EventConfigurationAuto();                   // anlegen, wenn noch nicht vorhanden

        // Build Configuration String
        $configString = '$'.$this->identifier.' = ';
        if (sizeof($configuration)>0)
            {
            $ipsOps->serializeArrayAsPhp($configuration, $configString, 0, 10, false);          // true mit Debug, ConfigString mit Zusatzinformationen anreichern, mit ident 10 anfangen
            }
        $configString .= PHP_EOL.chr(9).chr(9);                
        $fileNameFull = IPS_GetKernelDir().$this->filename;  /* >>>>>>>> change here */
        if (!file_exists($fileNameFull)) {
            throw new IPSMessageHandlerException($fileNameFull.' could NOT be found!', E_USER_ERROR);
        }
        $fileContent = file_get_contents($fileNameFull, true);
        $pos1 = strpos($fileContent, '$'.$this->identifier.' = array(');
        $pos2 = strpos($fileContent, 'return $'.$this->identifier.';');

        if ($pos1 === false or $pos2 === false) {
            throw new IPSMessageHandlerException($this->identifier.' could NOT be found !!!', E_USER_ERROR);
        }
        $fileContentNew = substr($fileContent, 0, $pos1).$configString.substr($fileContent, $pos2);
        //echo $fileContentNew;
        file_put_contents($fileNameFull, $fileContentNew);
        $this->Set_EventConfigurationAuto($configuration);
        }

    /* Comment is single line without end of line
     */
    function ChangeComment($comment="")
        {
        $ipsOps=new ipsOps(); 
        $class = $this->getNameOfClass();
        $fileNameFull = IPS_GetKernelDir().$this->filename;  /* >>>>>>>> change here */
        if (!file_exists($fileNameFull)) {
            throw new IPSMessageHandlerException($fileNameFull.' could NOT be found!', E_USER_ERROR);
        }
        $fileContent = file_get_contents($fileNameFull, true);
        $pos1 = strpos($fileContent, '$'.$this->identifier.' = array(');
        $pos2 = strpos($fileContent, 'return $'.$this->identifier.';');
        $pos3 = strpos($fileContent, 'function '.$this->functionName);
        $pos4 = strpos($fileContent, '/* ::'.$this->functionName);
        if ($pos4===false) $pos4 = strpos($fileContent, '/* '.$class.'::'.$this->functionName);
        $pos5 = strrpos(substr($fileContent,0,$pos4),"\n");
        //echo "Class: $class Positionen:  $pos1 : $pos2 : $pos3 : $pos4 : $pos5\n";            // PHP_EOL findet er nicht
        
        $commentString  = chr(9).'/* '.$class.'::'.$this->functionName." last changed on ".date("d.m.Y H:i:s").PHP_EOL;
        $commentString .= chr(9).' * '.$comment.PHP_EOL;
        $commentString .= chr(9).' */'.PHP_EOL.chr(9);

        if ($pos1 === false or $pos2 === false or $pos3 === false or $pos4 === false or $pos5 === false) {
            throw new IPSMessageHandlerException($this->identifier.' could NOT be found !!!', E_USER_ERROR);
        }
        $fileContentNew = substr($fileContent, 0, $pos5+1).$commentString.substr($fileContent, $pos3);
        //echo $fileContentNew;
        file_put_contents($fileNameFull, $fileContentNew);
        }


    } 


/*****************************************************************************************************
 *
 * Autosteuerung Operator
 *
 * Routinen für den Betrieb
 *      getConfig                   $this->logicAnwesend
 *      getConfigDelayed
 *      
 *      getMonitorModeConfig
 *      MonitorStatus
 *      getLogicMonitorConf
 *
 *      Zutritt
 *      readEntry
 *      loggingActivity
 *      analyseLoggingActivity
 *      Anwesend
 *      setLogicAnwesend
 *      getLogicAnwesend
 *      colorCodeAnwesenheit
 *
 *      writeTopologyTable
 *
 *      getGeofencyInformation
 *      setGeofencyAddressesToArchive
 *      linkGeofencyAddresses
 *
 *      showConfigFunction
 *
 * für die Ermittleung von Delayed Werten wird das Modul DetectMovement benötigt das die Werte in Ihrer Katorie unter Detect_Movement speichert
 *
 *
 *
 **************************************************************************************************************/

class AutosteuerungOperator 
	{
	
	private $logicAnwesend;			// die überarbeitete Konfiguration
	private $motionDetect_DataID;	// hier sind die verzoegerten Spiegelvariablen gespeichert 
    protected $categoryIdData,$categoryId_Available;
    protected $commandstructure=array();                // used as return for analysing config

	public function __construct($debug=false)
		{
		//IPSLogger_Dbg(__file__, 'Construct Class AutosteuerungOperator.');
        $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
		$moduleManagerAS = new IPSModuleManager('Autosteuerung',$repository);
        $this->categoryIdData       = $moduleManagerAS->GetModuleCategoryID('data');
		$this->categoryId_Available = CreateCategory('Available',   $this->categoryIdData, 200);

        /* Verzoegerte Motion Detection Variablen im Modul DetectMovement finden */
		$moduleManager = new IPSModuleManager('', '', sys_get_temp_dir(), true);
		$installedmodules=$moduleManager->GetInstalledModules();
		if (isset ($installedmodules["DetectMovement"]))
			{
			$moduleManagerDM = new IPSModuleManager('DetectMovement');     /*   <--- change here */
			$CategoryIdDataDM     = $moduleManagerDM->GetModuleCategoryID('data');
			$this->motionDetect_DataID=@IPS_GetObjectIDByName("Motion-Detect",$CategoryIdDataDM);
			}
				
		$this->setLogicAnwesend();              // Config auslesen und logicAnwesend abspeichern
		}

	/* AutosteuerungOperator::getConfig
     * Ausgabe der privaten Config Variable, das ist die Config aus dem include File in ein allgemeines Format gebracht 
     */
	public function getConfig()
		{
		return($this->logicAnwesend);
		}

    /* Delayed Einträge als indexierte Liste ausgeben
     */
	public function getConfigDelayed()
		{
        $delayed=array();
        foreach($this->getConfig() as $type => $operation)
            {
            foreach ($operation as $oid=>$topology) 
                {
                if (isset($topology["Delayed"])) $delayed[$topology["Delayed"]]=array();
                }    
            }            
		return($delayed);
		}

    /* AutosteuerungOperator::getMonitorModeConfig
     * rausfinden ob es die function gibt und einlesen
     *		$mode = array(
            'Rule'      => "active",
            'Mode'      => "update",                                // update,poll,event  lets define
			//'SwitchName' => "ArbeitszimmerMonitor",
            'Condition' => array(
                'OR' => array(
                    26326 => ["EQ" => true],
                    23462 => array("EQ" => "Gruen")  
                                        ),
                'AND' => array(
                                        ),
                            ),
                );
		return $mode;
     *
     */
	public function getMonitorModeConfig($debug=false)
        {
        $config=false;
        if (function_exists("Autosteuerung_MonitorMode"))
            {
            $config=array();
            $configInput=Autosteuerung_MonitorMode();
            if ($debug) echo "function Autosteuerung_MonitorMode existiert. Config : ".json_encode($configInput)."\n";
            configfileParser($configInput, $config, ["Rule","RULE","rule" ],"Rule" ,"active"); 
            configfileParser($configInput, $config, ["Mode","MODE","mode" ],"Mode" ,"poll"); 
            configfileParser($configInput, $config, ["Condition","CONDITION","condition" ],"Condition" ,[]); 
            configfileParser($configInput, $config, ["SwitchName","SWITCHNAME","switchName","Switchname","switchname" ],"SwitchName" ,null);            // wenns keinen gibt auch gut

            }
        return ($config);
        }

    /* AutosteuerungOperator::MonitorStatus
     *
     * Im Configfile gibt es eine Möglichkeit den gewünschten  Status des Monitors (Ein/Aus) aus einer OR und AND Verknüpfung von  Statuswerten zu ermitteln.
     * Überprüfung der Config mit getLogicMonitorConf
     * Das ist die schnellste Art Monitor Ein/Aus zu ermitteln. Wird im Autosteuerungs Handler alle 60 Sekunden aufgerufen.
     *
     *
     */
	public function MonitorStatus($debug=false)
        {
		$result=false;
		$config=$this->getLogicMonitorConf($debug);           // angepasste, standardisierte Konfiguration
		$operator="";
        if ($debug) echo "AutosteuerungOperator::MonitorStatus Berechnung nach Formel: ".json_encode($config)."\n";
		foreach($config as $type => $operation)
			{
            if ($debug) echo "   Operator $type :".json_encode($operation)."\n";
			if (strtoupper($type) == "OR")
				{
				$operator.="OR";
				foreach ($operation as $oid=>$formula)
					{
                    $name=IPS_GetName($oid);
                    if (is_array($formula)) 
                        {
                        foreach ($formula as $operator => $value)
                            {
                            $valueStored=GetValue($oid);
                            switch (strtoupper($operator))
                                {
                                case "EQ":
                                    if ($valueStored==$value)
                                        {
                                        //echo "Equal result true for $name with value ".($valueStored?"true":"false")."\n";
                                        if ($debug) echo "      Equal result true for $name with value ".GetValueIfFormatted($oid)."\n";
                                        $result=true;
                                        }
                                    else 
                                        {
                                        if ($debug) echo "      Equal result false for $name with value ".GetValueIfFormatted($oid)."\n";
                                        }
                                    break;
                                default:
                                    echo "AutosteuerungOperator::MonitorStatus kenne Befehl $operator nicht.\n";
                                    break;    
                                }
                            }
                        }
                    else
                        {   
                        $result = $result || GetValueBoolean($oid);
                        $operator.=" $name ($formula)";
					    //echo "Operation OR for OID : ".$oid." ".GetValue($oid)." Result : ".$result."\n";
                        }
					}
				}
			elseif (strtoupper($type) == "AND")
				{
				$operator.=" AND";				
				foreach ($operation as $oid=>$formula)
					{
                    $name=IPS_GetName($oid);
                    if (is_array($formula)) 
                        {

                        }
                    else
                        {
                        $result = $result && GetValue($oid);
                        $operator.=" $name ($formula)";
					    //echo "Operation AND for OID : ".$oid." ".GetValue($oid)." ".$result."\n";
                        }
					}
				}
			}
        if ($debug) echo "   AutosteuerungOperator: Sollstatus Monitor Auswertung: $operator = ".($result?"Ein":"Aus")."   ($result)\n";
		IPSLogger_Dbg(__file__, 'AutosteuerungOperator: Sollstatus Monitor Auswertung: '.$operator.'.= '.($result?"Ein":"Aus"));
		return ($result);				
        }

    /* AutosteuerungOperator::getLogicMonitorConf 
     * 
     * get Logic Monitor Configuration aus function Autosteuerung_MonitorMode
     * Analyse der entsprechenden Konfiguration in "Condition" und abspeichern der Config in einem class object
     * Folgende Operatoren werden unterstützt:
     *      OR
     *      AND
     * Switchname und Condition müssen mindestens vorhanden sein 
     * dient zur Entkopplung der Konfiguration von den internen Prozessen
     * keine automatische Delayed Funktion, Objekt muss dezidiert angegeben werden
     *
     */ 
	public function getLogicMonitorConf($debug=false)
		{
		IPSUtils_Include ("Autosteuerung_Configuration.inc.php","IPSLibrary::config::modules::Autosteuerung");
        $config=array();
        if (function_exists("Autosteuerung_MonitorMode"))
            {
            $configMonitor=Autosteuerung_MonitorMode();
            /* Vervollständigung der Konfiguration */            
            if ($debug) echo "MonitorMode Konfiguration analysieren:\n";
            if (isset($configMonitor["Condition"]) )
                {
                $configCondition=$configMonitor["Condition"];
                foreach($configCondition as $type => $operation)
                    {
                    switch (strtoupper($type))
                        {
                        case "OR":
                        case "AND":
                            if ($debug) echo "  Type $type erkannt, analysiere : ".json_encode($operation)."\n";
                            foreach ($operation as $index => $oid)
                                {
                                if (is_array($oid))             // array("x" => 1,"y" => 1,"ShortName" => "AZ")
                                    {
                                    //$name=IPS_GetName($index);
                                    if ($debug) echo " --> Index $index (".IPS_GetName($index)."/".IPS_GetName(IPS_GetParent($index))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($index))).").\n";
                                    //$config[$type][$index] = $oid;
                                    foreach ($oid as $pos => $entry) 
                                        {
                                        $config[$type][$index][$pos] = $entry;
                                        }
                                    }
                                else
                                    {               // wenn kein array definiert nix übernehmen
                                    if ($debug) 
                                        {
                                        echo " --> kein Array, Topology hinzufuegen.\n";
                                        echo " --> Index $oid (".IPS_GetName($oid)."/".IPS_GetName(IPS_GetParent($oid))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($oid))).").\n";	
                                        }
                                    }
                                }
                            unset($operation);
                            break;
                        default:
                            echo "  !! class AutosteuerungOperator construct, Index unbekannt, $type erkannt.\n";
                            $config[$type]=$operation;
                            break;
                        }
                    }
                }           // if condition exists
            }       //if function exists
        return ($config);
        }

    /* AutosteuerungOperator::Zutritt
     * verwendet strukturiert Informationen der Bewegungserfassung, Kontakte und Geofency Auswertungen
     *
     * Ermittung Zutritt und Auswertung Geofency, ähnlich wie Anwesend und MonitorStatus
     * Beispiel für Eintrag Konfiguration
      	function Autosteuerung_Zutritt() { $logic = array(
            'Condition' => array(   'OR' => array(   
                36912  => array("x" => 5,"y" => 1,"ShortName" => "AZ"),			// x,y,,"ShortName" => "AZ"
                                ),
                'AND' => array(    ),
							),              // Ende Condition
			"Config" =>	array(			), 
			"Geofency" =>	array(  "Home" => array (
                    "Wolfgang"  => array(   "Name" => "Wolfgang",   "OID"  => 1234,   ),          // Wolfgang @ Home
                    "Caudia"  => array(  "Name" => "Claudia",      "OID"  => 1234,   ),          // Claudia @ Home
                                ),                      // Home
                        ),           );
		return $logic;	}
     * Auswertung der OR Verknüpfungen Zutritt Informationen, der letzte Zutritt zählt, wann war zuletzt 1 für Türe offen    
     * AND Verknüpfung später hinzufügen
     *
     * Aktuelle Auswertung funktioniert so:
     * anhand Available feststellen ob Anwesend oder Abwesend, dann plausibilisieren
     * wenn Abwesend, letzte Ereignisse seit jetzt durchgehen, wann war das letzte Ereignis mit 1
     *          Home, Geofency hat angeschlagen
     *          Available, Bewegung erkannt
     *          Contact Türe wurde aufgemacht, was war 10 Minuten danach
     *
     * time ist nur Testweise um einen späteren Zeitpunkt zu testen
     */
    public function Zutritt($time=false,$debug=false)
        {
        $ipsOps = new ipsOps();
        $categoryId_Anwesenheit  = IPS_GetObjectIDByName("StatusAnwesenheit", $this->categoryId_Available);

        $config=array();
        if (function_exists("Autosteuerung_Zutritt"))
            {
            $configZutritt=Autosteuerung_Zutritt();
            configfileParser($configZutritt, $configParsed, ["Condition","CONDITION","condition" ],"Condition" ,null); 
            configfileParser($configParsed["Condition"], $configCondition, ["OR","Or","or" ],"OR" ,null); 
            configfileParser($configParsed["Condition"], $configCondition, ["AND","And","and" ],"AND" ,null); 
            $configParsed["Condition"]=$configCondition;
            configfileParser($configZutritt, $configParsed, ["Motion","MOTION","motion" ],"Motion" ,null); 
            configfileParser($configParsed["Motion"], $configMotion, ["OR","Or","or" ],"OR" ,null); 
            configfileParser($configParsed["Motion"], $configMotion, ["AND","And","and" ],"AND" ,null); 
            $configParsed["Motion"]=$configMotion;
            configfileParser($configZutritt, $configParsed, ["Available","AVAILABLE","available" ],"Available" ,null); 
            configfileParser($configParsed["Available"], $configAvailable, ["OR","Or","or" ],"OR" ,null); 
            configfileParser($configParsed["Available"], $configAvailable, ["AND","And","and" ],"AND" ,null); 
            $configParsed["Available"]=$configAvailable;
            configfileParser($configZutritt, $configParsed, ["Geofency","GEOFENCY","geofency" ],"Geofency" ,null); 
            //print_R($configParsed);

            // Direction

            // Alarm

            // Vervollständigung der Konfiguration 
            if (isset($configParsed["Condition"]) )
                {
                if ($debug) echo "Autosteuerung Zutritt Condition Konfiguration vorhanden, analysieren:\n";
                $configCondition=$configParsed["Condition"];
                //print_r($configCondition);
                $this->readEntry($config,$configCondition,"CONTACT");
                }
            if (isset($configParsed["Motion"]) )
                {
                if ($debug) echo "Autosteuerung Bewegung Condition Konfiguration vorhanden, analysieren:\n";
                $configMotion=$configParsed["Motion"];
                $this->readEntry($config,$configMotion,"MOTION");
                } 
            if (isset($configParsed["Available"]) )
                {
                if ($debug) echo "Autosteuerung Anwesend Condition Konfiguration vorhanden, analysieren:\n";
                $configAvailable=$configParsed["Available"];
                $this->readEntry($config,$configAvailable,"AVAILABLE");
                }                               
            if (isset($configParsed["Geofency"]) )
                {
                if ($debug) echo "Autosteuerung Zutritt Geofency Konfiguration vorhanden, analysieren:\n";
                $configGeofency=$configParsed["Geofency"];
                foreach($configGeofency as $type => $operation)
                    {
                    switch (strtoupper($type))
                        {
                        case "home":
                        case "Home":
                        case "HOME":              // nur OR, jeder Eintrag ist eine Zutrittsmöglichkeit
                        case IPS_GetName(0):
                            foreach ($operation as $index => $entry)
                                {
                                $config["HOME"][$entry["OID"]]=$entry;
                                if (isset($entry["Name"])===false) $config["HOME"][$entry["OID"]]["Name"]=$index;
                                }
                            break;
                        }
                    }
                } 
            if ($debug)             // Kontrolle der erstellten Konfiguration
                {
                echo "Erstellte Konfiguration :\n";               
                print_r($config);
                }
            // Umsetzung Konfiguration
            $archiveHandlerID=IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
            if ($time===false) $endtime=time();
            else $endtime=$time;
            //$starttime=mktime(date("h", $jetzt),date("i", $jetzt),date("s", $jetzt),date("m", $jetzt), date("d", $jetzt), date("Y", $jetzt));  // mktime(int $hour,int $minute,int $second, int $month, int $day, int $year): int|false
            //$starttime=mktime(0,0,0,date("m", $jetzt), date("d", $jetzt), date("Y", $jetzt));       // heute 00:00
            $starttime = $endtime-24*60*60*10;         // vor 10*24 Stunden
            $logging = $this->loggingActivity($config,$starttime,$endtime,$debug);
            /*$logging=array(); $id=0;
            foreach ($config as $type => $operation)
                {
                switch ($type)
                    {
                    case "OR":              // nur OR, jeder Eintrag ist eine Zutrittsmöglichkeit  
                    case "CONTACT":
                    case "MOTION":
                    case "AVAILABLE":
                    case "HOME":
                        //print_r($operation);  
                        foreach ($operation as $oid => $entry)
                            {
                            $logged = AC_GetLoggingStatus($archiveHandlerID,$oid);
                            $text  = "    ".$oid." ".str_pad("(".IPS_GetName($oid).")",30)."  ".(GetValue($oid)?"Offen":"Geschlossen")."   ";
                            $text .=  "(".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")   ".($logged?"Logged":"Static")."   ";
                            if ($logged)
                                {
                                //$starttime=0; $endtime=0;   // alles
                                $werte = AC_GetLoggedValues($archiveHandlerID, $oid, $starttime, $endtime, 0);
                                $text .= "Insgesamt ".sizeof($werte)."  Eintraege.";
                                //print_r($werte);
                                foreach ($werte as $index => $wert) 
                                    {
                                    //echo "   $index ".$wert["Value"]."   ".date("H:i:s",$wert["TimeStamp"])."\n";
                                    $logging[$id]=$wert;
                                    $logging[$id]["Oid"]=$oid;
                                    $logging[$id]["Type"]=$type;
                                    if ($entry["Name"]) $logging[$id]["Name"]=$entry["Name"];
                                    else $logging[$id]["Name"]="unknown";
                                    $id++;                                                                  // umgestellt auf id da gleiche Timestamps auftreten können
                                    }
                                // Geofency mitberücksichtigen
                                }
                            if ($debug) echo $text."\n";    
                            }
                        break;
                    }
                } */
            // Auswertung Logging, Ergebnis sollte sein: Wolfgang ist um 7:44 weggegangen, Wolfgang ist um 18:44 zurückgekommen
            if ($debug) echo "Auswertung Logging:\n";
            if (count($logging)==0) return (false);

            $status=array(); 
            //krsort($logging);           // von jetzt in die Vergangenheit
            $ipsOps->intellisort($logging,"TimeStamp",SORT_DESC);
            if ($debug>1) print_R($logging[0]);
            //print_R($this->logicAnwesend);
            //print_r($configAvailable);
            $anwesend=$this->Anwesend($configAvailable);            // aktuell keine Bewegung in der Wohnung, Anwesend kann mit unterschiedlichen Konfigurationen
            if ($debug) echo "Auswertung Anwesend:    ".($anwesend?"Ja":"Nein")."\n";
            $result = $this->analyseLoggingActivity($logging,$anwesend,$debug);                 // können sehr lang werden die Debug Ausgaben
            /*$summary=array(); $contacts=0;
            foreach ($logging as $id => $entry)               // zweidimensionales array, id ist ein Increment
                {
                if ($debug) echo "   ".str_pad($id,3)." ".$entry["TimeStamp"]." ".date("d.m H:i:s",$entry["TimeStamp"])."  ".str_pad($entry["Oid"],8);
                switch ($entry["Type"])
                    {
                    case "CONTACT":
                        if ($debug) echo str_pad($entry["Value"],7).str_pad("",16).str_pad($entry["Type"],12).str_pad($entry["Name"],30)." \n";
                        foreach ($status as $name => $statusentry)
                            {
                            if (isset($status[$name]["Contact"])==false)            // noch kein Eintrag
                                {
                                $status[$name]["Contact"]["TimeStamp"]=$entry["TimeStamp"];
                                $status[$name]["Contact"]["Value"]=$entry["Value"];     
                                }
                            }
                        if ($entry["Value"]==0)  
                            {
                            if (isset($summary["Contact"]["lastclosed"])===false)           // Türe zu
                                {
                                $summary["Contact"]["lastclosed"]=$entry["TimeStamp"];
                                if (isset($summary["Motion"]["lastaway"]))
                                    { 
                                    $delay=($summary["Motion"]["lastaway"]-$summary["Contact"]["lastclosed"]);
                                    if ($debug) echo "Erste Bewegung Aus nach letzter Tür zu : $delay seconds    $id \n";
                                    if ($delay>500) 
                                        {
                                        $ids=$id; $count=0; $scount=0;
                                        while ($logging[$ids]["TimeStamp"]<$summary["Motion"]["lastaway"])
                                            {
                                            $otherdelay=($logging[$ids]["TimeStamp"]-$summary["Contact"]["lastclosed"]);
                                            if ($logging[$ids]["Value"]) 
                                                {
                                                //echo "Letzte Bewegung An nach letzter Tür zu :  $otherdelay seconds    $ids \n";
                                                if (($logging[$ids]["TimeStamp"]-$summary["Contact"]["lastclosed"])>500) $count++;
                                                else $scount++;
                                                }
                                            $ids--;
                                            if ($ids==0) break;
                                            }                                                                                    
                                        if ($debug) echo "es gab noch $count neue Bewegungen zwischen ".($logging[$ids]["TimeStamp"])."<".$summary["Motion"]["lastaway"]."\n";
                                        if ($count>0) 
                                            {
                                            if ($anwesend==0) if ($debug) echo "even if there is no movement actually we are still there.\n";
                                            $anwesend=true;
                                            }
                                        }
                                    }
                                }
                            }
                        if ($entry["Value"]>0)  
                            {
                            if (isset($summary["Contact"]["lastopened"])===false) $summary["Contact"]["lastopened"]=$entry["TimeStamp"];
                            $contacts++;
                            if ($contacts>3) break;
                            }
                        break;
                    case "MOTION":
                    case "HOME":
                        if ($debug) echo str_pad("",8).str_pad($entry["Value"],7).str_pad("",8).str_pad($entry["Type"],12).str_pad($entry["Name"],30)." \n";
                        $name=$entry["Name"];
                        if (isset($status[$name])==false) 
                            {
                            $status[$name]["Geofency"]["TimeStamp"]=$entry["TimeStamp"];            // nach Namen sortieren
                            $status[$name]["Geofency"]["Value"]=GetValue($entry["Oid"]);
                            }
                        break;
                    case "AVAILABLE":           // nix ausgeben
                        if ($debug) echo str_pad("",16).str_pad($entry["Value"],7).str_pad($entry["Type"],12).str_pad($entry["Name"],30)." \n";
                        if ($entry["Value"]==0)  
                            {
                            if ($anwesend==0)       // wenn alle Bewegungsmelder away sind kann der last away ermittelt werden
                                {
                                if (isset($summary["Motion"]["lastaway"])===false) $summary["Motion"]["lastaway"]=$entry["TimeStamp"];
                                //if (isset($summary["Available"]["lastaway"])===false) $summary["Available"]["lastaway"]=$entry["TimeStamp"];
                                }
                            }
                        if ($entry["Value"]>0)  
                            {
                            if (isset($summary["Motion"]["lastthere"])===false) $summary["Motion"]["lastthere"]=$entry["TimeStamp"];
                            //if (isset($summary["Available"]["lastthere"])===false) $summary["Available"]["lastthere"]=$entry["TimeStamp"];
                            }
                        break;
                    }
                }*/
            $status=$result["Status"];    
            // Zusammenfassung Status
            if ($debug)
                {
                echo "Ergebnis Status :\n";
                print_R($status);
                foreach ($status as $name => $entry) 
                    {
                    echo "$name has ";
                    echo ($entry["Geofency"]["Value"]?"entered":"left");
                    echo " the building on ".date("H:i:s d.m.Y",$entry["Contact"]["TimeStamp"])." ";
                    echo " Information from Geofency was dated with ".date("H:i:s d.m.Y",$entry["Geofency"]["TimeStamp"])."  \n";
                    }
                }
            }
        else 
            {
            echo "Autosteuerung Zutritt Konfiguration NICHT vorhanden.:\n";
            return (false);
            }        
        $config["STATUS"]=$status;
        $config["SUMMARY"]=$result["Summary"];
        $config["PRESENCE"]=$result["Presence"];
        return($config);
        }

    /* immer dieselbe Struktur  OR, AND
     * gemeinam einlesen und bearbeiten
     */
    function readEntry(&$config,$configCondition,$state,$debug=false)
        {
        foreach($configCondition as $type => $operation)
            {
            switch (strtoupper($type))
                {
                case "OR":              // nur OR, jeder Eintrag ist eine Zutrittsmöglichkeit
                    if (is_array($operation)===false) break;
                    foreach ($operation as $index => $oid)
                        {
                        if (is_array($oid))             // array("x" => 1,"y" => 1,"ShortName" => "AZ")
                            {
                            //$name=IPS_GetName($index);
                            if ($debug) echo " --> Index $index (".IPS_GetName($index)."/".IPS_GetName(IPS_GetParent($index))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($index))).").\n";
                            //$config[$type][$index] = $oid;
                            foreach ($oid as $pos => $entry) 
                                {
                                $config[$state][$index][$pos] = $entry;
                                }
                            $oidEntry=$index;
                            }
                        else
                            {               // wenn kein array definiert nix übernehmen
                            $oidEntry=$oid;
                            if ($debug) 
                                {
                                echo " --> kein Array, Topology hinzufuegen.\n";
                                echo " --> Index $oid (".IPS_GetName($oid)."/".IPS_GetName(IPS_GetParent($oid))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($oid))).").\n";	
                                }
                            $config[$state][$oid]=array();
                            $config[$state][$oid]["OID"]=$oid;
                            }
                        if (is_array($oid) && (isset($oid["Name"])===true)) $config["OR"][$oidEntry]["Name"]=$oid["Name"];
                        else $config[$state][$oidEntry]["Name"]=IPS_GetName($oidEntry)."/".IPS_GetName(IPS_GetParent($oidEntry))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($oidEntry)));
                        }

                    break;
                case "AND":
                    break;
                default:
                    break;
                }
            }
        }

    /* AutosteuerungOperator::loggingActivity
     * 
     * log Activities according to Config
     */
    public function loggingActivity($config,$starttime,$endtime,$debug=false)
        {
        $archiveHandlerID=IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
        $logging=array(); $id=0;
        foreach ($config as $type => $operation)
            {
            switch ($type)
                {
                case "OR":              // nur OR, jeder Eintrag ist eine Zutrittsmöglichkeit  
                case "CONTACT":
                case "MOTION":
                case "AVAILABLE":
                case "HOME":
                    //print_r($operation);  
                    foreach ($operation as $oid => $entry)
                        {
                        $logged = AC_GetLoggingStatus($archiveHandlerID,$oid);
                        $text  = "    ".$oid." ".str_pad("(".IPS_GetName($oid).")",30)."  ".(GetValue($oid)?"Offen":"Geschlossen")."   ";
                        $text .=  "(".date("d.m H:i",IPS_GetVariable($oid)["VariableChanged"]).")   ".($logged?"Logged":"Static")."   ";
                        if ($logged)
                            {
                            //$starttime=0; $endtime=0;   // alles
                            $werte = AC_GetLoggedValues($archiveHandlerID, $oid, $starttime, $endtime, 0);
                            $text .= "Insgesamt ".sizeof($werte)."  Eintraege.";
                            //print_r($werte);
                            foreach ($werte as $index => $wert) 
                                {
                                //echo "   $index ".$wert["Value"]."   ".date("H:i:s",$wert["TimeStamp"])."\n";
                                $logging[$id]=$wert;
                                $logging[$id]["Oid"]=$oid;
                                $logging[$id]["Type"]=$type;
                                if ($entry["Name"]) $logging[$id]["Name"]=$entry["Name"];
                                else $logging[$id]["Name"]="unknown";
                                $id++;                                                                  // umgestellt auf id da gleiche Timestamps auftreten können
                                }
                            // Geofency mitberücksichtigen
                            }
                        if ($debug) echo $text."\n";    
                        }
                    break;
                }
            }

        return ($logging);
        }

    /* AutosteuerungOperator::analyseLoggingActivity
     * 
     * jetzt die Logging Ereignisse auswerten und zusammenfassen nach Typ (OR Verknüpfung)
     * Rückmeldung als Array, erzeugt status und summary und liefert als presence anwesend
     * im Debug Mode erfolgt eine Ausgabe der einzelnen Signale Contact, Motion und Available
     * Funktion:
     * der aktuelle Zustand wird mit anwesend übergeben, anwesend ist die Summer der aktuellen bewegungen, kann 0 oder 1 sein, bedeutet erst mal nix
     * das Logging wird nach CONTACT, MOTION/HOME, AVAILABLE analysiert, die Reihenfolge der Eintraege ist von jetzt in die Vergangenheit
     * sobald das erste Mal eine MOTION oder ein HOME Ereignis erkannt wird, wird es im status mit Wert und Timestamp gespeichert
     * sobald das erste Mal ein Contact Ereignis erkannt wird, wird für alle bereits angelegte MOTION/HOME noch ein CONTACT dazugeschrieben
     *      wenn der Contact 0 ist, also die Türe wieder zu und das Ereignis zum ersten Mal auftritt, wird ein summary lastclosed Eintrag mit Zeitstempel erstellt
     *      wenn der Contact 1 ist´, also die Türe noch offen und das Ereignis zumn ersten Mal auftritt, wird ein summay lastopened Eintrag mit Zeitstempel erstellt
     *      wenn Available zum ersten Mal 1 ist, also eine Bewegung erkannt wird und das Ereignis zum ersten Mal auftritt, wird ein summary lastthere Eintrag mit Zeitstempel erstellt
     *      wenn Available zum ersten Mal 0 ist und das bisherige anwesend (summe der bewegungen) auch 0 ist und das Ereignis zum ersten Mal auftritt, wird ein summary lastaway Eintrag mit Zeitstempel erstellt
     * das bedeutet wir haben alle Ereignisse erfasst wenn sie das erste Mal auftreten, wenn anwesend 1 ist wird kein lastaway erfasst
     *      anwesend wird NUR neu berechnet wenn anwesend 0 übergeben wird, die Türe das erste Mal als zu erkannt wird (CONTACT 0), und davor bereits einmal ein lastaway Ereignis eingetreten ist (alle Availables auf 0, und initiales anwesend auch auf 0)
     *      die Differenz zwischen erstem lastaway und erstem Tür zu wird berechnet, innerhalb von 500 Sekunden ignorieren wir das als Delay bius sich die Bewegungsmelder beruhigt haben
     *      wenn die Zeitdifferenz größer ist wird rückwärts also in die gegenwart vom Tür zu Ereignis beginnend analysiert, wen ein neuer bewegungsimpuls innerhalb 500 Sekunden hinzukommt wird er ignoriert, sonst  gezaehlt
     *      wen so ein Ereignis gefunden wurde, Zähler > 0, wird anwesend auf 1 gesetzt, also wir sind noch da. 
     *
     * Kurz zusammengefasst wir ermitteln nicht die vergangenheit, verbessern aber die aktuelle bewegungserkennung wenn obwohl aktuell keine Bewegung erkannt wurde aber
     * nach 500 Sekunden nach dem Türzu Ereignis immer noch neue Bewegungen dazukommen das anwesend 0 auf 1. Das ist alles.
     *
     * Die Aufzeiochnung Anwesend aoder nicht erfolgt durch das loggen der ANwesend Variable !
     */
    public function analyseLoggingActivity($logging,$anwesend,$debug=false)
        {
        $summary=array(); $contacts=0;
        $status=array();
        if ($debug) echo "analyseLoggingActivity aufgerufen für ".sizeof($logging)." Einträge.\n";
            foreach ($logging as $id => $entry)               // zweidimensionales array, id ist ein Increment
                {
                if ($debug>1) echo "   ".str_pad($id,3)." ".$entry["TimeStamp"]." ".date("d.m H:i:s",$entry["TimeStamp"])."  ".str_pad($entry["Oid"],8);
                switch ($entry["Type"])
                    {
                    case "CONTACT":
                        if ($debug>1) echo str_pad($entry["Value"],7).str_pad("",16).str_pad($entry["Type"],12).str_pad($entry["Name"],30)." \n";
                        foreach ($status as $name => $statusentry)
                            {
                            if (isset($status[$name]["Contact"])==false)            // noch kein Eintrag
                                {
                                $status[$name]["Contact"]["TimeStamp"]=$entry["TimeStamp"];
                                $status[$name]["Contact"]["Value"]=$entry["Value"];     
                                }
                            }
                        if ($entry["Value"]==0)  
                            {
                            if (isset($summary["Contact"]["lastclosed"])===false)           // Türe zu
                                {
                                $summary["Contact"]["lastclosed"]=$entry["TimeStamp"];
                                if (isset($summary["Motion"]["lastaway"]))
                                    { 
                                    $delay=($summary["Motion"]["lastaway"]-$summary["Contact"]["lastclosed"]);
                                    if ($debug) echo "Erste Bewegung Aus nach letzter Tür zu : $delay seconds    $id \n";
                                    if ($delay>500) 
                                        {
                                        $ids=$id; $count=0; $scount=0;
                                        while ($logging[$ids]["TimeStamp"]<$summary["Motion"]["lastaway"])
                                            {
                                            $otherdelay=($logging[$ids]["TimeStamp"]-$summary["Contact"]["lastclosed"]);
                                            if ($logging[$ids]["Value"]) 
                                                {
                                                //echo "Letzte Bewegung An nach letzter Tür zu :  $otherdelay seconds    $ids \n";
                                                if (($logging[$ids]["TimeStamp"]-$summary["Contact"]["lastclosed"])>500) $count++;
                                                else $scount++;
                                                }
                                            $ids--;
                                            if ($ids==0) break;
                                            }                                                                                    
                                        if ($debug) echo "es gab noch $count neue Bewegungen zwischen ".($logging[$ids]["TimeStamp"])."<".$summary["Motion"]["lastaway"]."\n";
                                        if ($count>0) 
                                            {
                                            if ($anwesend==0) if ($debug) echo "even if there is no movement actually we are still there.\n";
                                            $anwesend=true;
                                            }
                                        }
                                    }
                                }
                            }
                        if ($entry["Value"]>0)  
                            {
                            if (isset($summary["Contact"]["lastopened"])===false) $summary["Contact"]["lastopened"]=$entry["TimeStamp"];
                            $contacts++;
                            if ($contacts>3) break;
                            }
                        break;
                    case "MOTION":
                    case "HOME":
                        if ($debug>1) echo str_pad("",8).str_pad($entry["Value"],7).str_pad("",8).str_pad($entry["Type"],12).str_pad($entry["Name"],30)." \n";
                        $name=$entry["Name"];
                        if (isset($status[$name])==false) 
                            {
                            $status[$name]["Geofency"]["TimeStamp"]=$entry["TimeStamp"];            // nach Namen sortieren
                            $status[$name]["Geofency"]["Value"]=GetValue($entry["Oid"]);
                            }
                        break;
                    case "AVAILABLE":           // nix ausgeben
                        if ($debug>1) echo str_pad("",16).str_pad($entry["Value"],7).str_pad($entry["Type"],12).str_pad($entry["Name"],30)." \n";
                        if ($entry["Value"]==0)  
                            {
                            if ($anwesend==0)       // wenn alle Bewegungsmelder away sind kann der last away ermittelt werden
                                {
                                if (isset($summary["Motion"]["lastaway"])===false) $summary["Motion"]["lastaway"]=$entry["TimeStamp"];
                                //if (isset($summary["Available"]["lastaway"])===false) $summary["Available"]["lastaway"]=$entry["TimeStamp"];
                                }
                            }
                        if ($entry["Value"]>0)  
                            {
                            if (isset($summary["Motion"]["lastthere"])===false) $summary["Motion"]["lastthere"]=$entry["TimeStamp"];
                            //if (isset($summary["Available"]["lastthere"])===false) $summary["Available"]["lastthere"]=$entry["TimeStamp"];
                            }
                        break;
                    }
                }


        return (["Status"=>$status,"Summary"=>$summary,"Presence"=>$anwesend]);
        }


    /* AutosteuerungOperator::Anwesend
     *
     * Im Configfile gibt es eine Möglichkeit die Anwesenheit aus einer OR und AND Verknüpfung von  Statuswerten zu ermitteln.
     * Das ist die schnellste Art Anwesend oder Abwesend zu ermitteln. Wird im Autosteuerungs Handler alle 60 Sekunden aufgerufen.
     * Config Format
     *      OR      => array()
     *      AND     => array 
     *      Config  => array()
     */
	public function Anwesend($config=false)
		{
		$result=false;
        if ($config===false) $config = $this->logicAnwesend;
		if (isset($config["Config"]["Delayed"])) $delayed = $config["Config"]["Delayed"];
        else $delayed=false;
		$operator="";
		foreach($config as $type => $operation)
			{
			if ($type == "OR")
				{
				$operator.="OR";
				foreach ($operation as $oid=>$topology)
					{
					if ( (isset($topology["Delayed"])) && ($delayed) ) 
						{
						$result = $result || GetValueBoolean($topology["Delayed"]);
						$operator.=" ".IPS_GetName($topology["Delayed"])."(d)";
						}
					else 
						{
						$result = $result || GetValueBoolean($oid);
						$operator.=" ".IPS_GetName($oid);
						}
					//echo "Operation OR for OID : ".$oid." ".GetValue($oid)." Result : ".$result."\n";
					}
				}
			if ($type == "AND")
				{
				$operator.=" AND";				
				foreach ($operation as $oid=>$topology)
					{
					if ( (isset($topology["Delayed"])) && ($delayed) ) 
						{
						$result = $result && GetValue($topology["Delayed"]);
						$operator.=" ".IPS_GetName($topology["Delayed"])."(d)";
						}
					else 
						{
						$result = $result && GetValue($oid);
						$operator.=" ".IPS_GetName($oid);
						}
					//echo "Operation AND for OID : ".$oid." ".GetValue($oid)." ".$result."\n";
					}
				}
			}
		//IPSLogger_Dbg(__file__, 'AutosteuerungOperator, Anwesenheitsauswertung: '.$operator.'.= '.($result?"Ein":"Aus"));
		return ($result);				
		}


    /* AutosteuerungOperator::setLogicAnwesend   
     * 
     * die Configuration schreiben , get Funktion dazu passend siehe weiter unten
     * analyse der entsprechenden Konfiguration in Autosteuerung_Configuration.inc.php mit der Funktion Autosteuerung_Anwesend und abspeichern in einem class object
     * wird von construct aufgerufen 
     * Funktion Delayed ist Default false, kann man in der Config einschalten
     * AND/OR kann ein Array aus Werten enthalten oder eine Array aus weiteren Arrayzeilen mit der Topologieinformation für eine kleine Minitabelee
     * zu jeder Array Zeile noch den Delayed Wert hinzufügen, das ist der Wert der mit dem selben Namen in der Kategorie $this->motionDetect_DataID steht
     */ 
     
	public function setLogicAnwesend($debug=false)
		{
		IPSUtils_Include ("Autosteuerung_Configuration.inc.php","IPSLibrary::config::modules::Autosteuerung");
        $config=array();
        if (function_exists("Autosteuerung_Anwesend"))
            {
            $configAnwesend=Autosteuerung_Anwesend();
            if (isset($configAnwesend["Config"])==false) $configAnwesend["Config"]["Delayed"]=false;
            if (isset($configAnwesend["Config"]["Delayed"])==false) $configAnwesend["Config"]["Delayed"]=false;
            
            if ($debug) echo "Anwesend Konfiguration analysieren:\n";
            //print_r($configAnwesend);
            foreach($configAnwesend as $type => $operation)
                {
                switch (strtoupper($type))
                    {
                    case "OR":
                    case "AND":
                        if ($debug) echo "  Type $type erkannt:\n";
                        foreach ($operation as $index => $oid)
                            {
                            if (is_array($oid)) 
                                {
                                $name=IPS_GetName($index);
                                $oidEntry=$index;
                                $newPos="x";
                                foreach ($oid as $pos => $entry) 
                                    {
                                    if ($pos === "x") 
                                        {
                                        //echo "x erkannt : $pos mit $entry\n";
                                        $config[$type][$index][$pos] = $entry;
                                        }
                                    elseif ($pos === "y") 
                                        {
                                        //echo "y erkannt : $pos mit $entry\n";
                                        $config[$type][$index][$pos] = $entry;
                                        }
                                    elseif ( ($pos === 0) || ($pos === 1) )
                                        {
                                        if ($debug) echo "   0/1 erkannt : $pos wird zu $newPos mit $entry\n";
                                        $config[$type][$index][$newPos] = $entry;
                                        if ($newPos =="x") $newPos="y";
                                        }
                                    else 
                                        {
                                        if ($debug) echo "   alle anderen uebernehmen : $pos mit $entry\n";
                                        $config[$type][$index][$pos] = $entry;
                                        }	
                                    }
                                }
                            else
                                {  /* add default entry and remove old one */
                                //unset($configAnwesend[$type][$index]);
                                if ($debug) echo " --> kein Array, Topology hinzufuegen.\n";
                                $name=IPS_GetName($oid);
                                $oidEntry=$oid;
                                $config[$type][$oid]=["x" => 0,"y" => 0];
                                }
                            $DataID=@IPS_GetObjectIDByName($name,$this->motionDetect_DataID);							
                            if ($debug) echo " --> Index $oidEntry (".IPS_GetName($oidEntry)."/".IPS_GetName(IPS_GetParent($oidEntry))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($oidEntry)))."). Verzoegert : $DataID\n";							//$config[$type][$index] = $oid;
                            if ($DataID===false)
                                {
                                $parentName=IPS_GetName(IPS_GetParent($index));
                                $DataID=@IPS_GetObjectIDByName($parentName,$this->motionDetect_DataID);
                                if ($debug) echo "Suche Detect Movement zu $parentName/$name in ".$this->motionDetect_DataID." : $DataID  \n";
                                }
                            if ($DataID>0) $config[$type][$index]["Delayed"]=$DataID;           // Delayed Paraeter ermitteln und der in der class gespeicherten config hinzufügen   
                            }
                        unset($operation);
                        break;
                    case "CONFIG":                    
                        $config[$type]=$operation;
                        break;
                    default:
                        echo "  !! class AutosteuerungOperator construct, Index unbekannt, $type erkannt.\n";
                        $config[$type]=$operation;
                        break;
                    }
                    
                }
            }
		$this->logicAnwesend=$config;
        return ($config);
        }

    /* AutosteuerungOperator::getLogicAnwesend   
     *
     * das ist die passende Debug Funktion zu Anwesend()
     * hier ausgeben wie berechnet wurde. Könnte als Zusatzinfo in Autosteuerung Anwesenheitserkennung gemacht werden.
     *
     * Verarbeitet die Informationen aus function Autosteuerung_Anwesend
     *
     * zwei Ausgabemöglichkeiten, html oder als Array
     * es wird das Array logicAnwesend aus der Config durchgegangen und nach Index OR oder AND durchsucht, 
     * Eintrag wird nach oid=>topology ausgewertet
     *
     *
     */ 
	
    public function getLogicAnwesend($htmlOut=false,$dispMode=false,$debug=false)
		{
        if ($debug) echo "getLogicAnwesend aufgerufen. Ausgabe als ".($htmlOut?"Html":"Array").". Displaymode ".($dispMode?$dispMode:"false")."\n";
        $html='<table id="infoAnwesenheit">';                                 // style definition in writeTopologyTable
		$delayed = $this->logicAnwesend["Config"]["Delayed"];
		if ($debug&&false) 
            {
            echo "Eingabewerte erhalten:\n";
            print_r($this->logicAnwesend );
            }
        $result=false; $resultDelayed=false;                                // ie beiden Ergebniswerte für das AND/OR Ergebnis
		$operator="";
		$topologyStatus=array();	                                        // Rückgabewert wenn Array parallel ermitteln
		foreach($this->logicAnwesend as $type => $operation)
			{
			if ($type == "OR")              // entweder OR oder AND, gleiche Funktion
				{
				$operator.="OR(";
                $html.='<tr><td colspan="6">'."Operation OR</td></tr>";
                switch ($dispMode)
                    {
                    case 1:
                        $html.="<tr><td>Name</td><td>Bewegung Ist</td><td>Delayed</td><td>Letzte Änderung</td></tr>";
                        break;
                    default:
                        $html.="<tr><td>Name</td><td>OID</td><td>Bewegung Ist</td><td>Delayed</td><td>Summe<br>Status</td><td>Koordinaten</td></tr>";
                        break;
                    }
				//print_r($operation);
                $first=true;
				foreach ($operation as $oid=>$topology)                 // die OIDs durchgehen, dahinter kommt das Array mit der Topology, hier gibt es auch den Delayed Parameter für die andere Variable
					{
					$result1=GetValueBoolean($oid);                     // Status und wann geändert auslesen
					$statusChanged=IPS_GetVariable($oid)["VariableChanged"];

                    $result = $result || $result1;          // Anwesenheitsauswertung

					if (isset($topology["Delayed"])) 
                        {
                        $resultDelayed1 = GetValueBoolean($topology["Delayed"]);
                        $statusDelayedChanged=IPS_GetVariable($topology["Delayed"])["VariableChanged"];
                        }
					else 
                        {
                        $resultDelayed1 = false; 
                        $statusDelayedChanged = $statusChanged;
                        }
                    $statusDelay = round(($statusDelayedChanged - $statusChanged)/60);    
                    if ($statusDelay<0) $statusDelay=0;
					$resultDelayed = $resultDelayed || $resultDelayed1;

                   echo "Aktualität der Einträge : ".date("Ymd H:i:s",$statusChanged)." für $statusDelay Minuten, geändert ".date("Ymd H:i:s",$statusDelayedChanged)."\n";
					
                    if ($first) $first=false;
                    else $operator.=",";

					if ( (isset($topology["Delayed"])) && ($delayed) ) $operator.=" ".IPS_GetName($topology["Delayed"])."(d)";
					else $operator.=" ".IPS_GetName($oid);
					
					echo "Operation OR for OID : ".str_pad(IPS_GetName($oid)."/".IPS_GetName(IPS_GetParent($oid)),50)." (".$oid.") ".($result1?"Anwesend":"Abwesend")."  ".($resultDelayed1?"Anwesend":"Abwesend")." Result : ".($result+$resultDelayed)."   [".$topology["x"].",".$topology["y"]."]\n";
                    $html.="<tr><td>".IPS_GetName($oid);
                    switch ($dispMode)
                        {
                        case 1:
                            $html.="</td>".$this->colorCodeAnwesenheit($result1).$this->colorCodeAnwesenheit($resultDelayed1,$statusDelay);
                            $html.="</td><td>".date("d.m.Y H:i:s",$statusChanged);
                            break;
                        default:
                            $html.="</td><td>".$oid;
                            $html.="</td>".$this->colorCodeAnwesenheit($result1).$this->colorCodeAnwesenheit($resultDelayed1,$statusDelay);
                            $html.="<td>".($result+$resultDelayed);
                            $html.="</td><td>[".$topology["x"].",".$topology["y"]."]";
                            break;
                        }
                    $html.="</td></tr>";

					$topologyStatus[$topology["y"]][$topology["x"]]["Status"]=(integer)GetValueBoolean($oid);
					if (isset($topology["Delayed"])) $topologyStatus[$topology["y"]][$topology["x"]]["Status"]+=(integer)GetValueBoolean($topology["Delayed"]);
					if (isset($topology["ShortName"])) $topologyStatus[$topology["y"]][$topology["x"]]["ShortName"]=$topology["ShortName"];
					}
                $operator.=" ) "; 
				}
   
			if ($type == "AND")
				{
				$operator.=" AND(";				
                $html.='<tr><td colspan="6">'."Operation OR</td></tr>";
                $html.="<tr><td>Name</td><td>OID</td><td>Bewegung Ist</td><td>Delayed</td><td>Summe<br>Status</td><td>Koordinaten</td></tr>";
				
                $first=true;
                foreach ($operation as $oid=>$topology)
					{
					$result = $result && GetValue($oid);            // Anwesenheitsauswertung

                    if ($first) $first=false;
                    else $operator.=",";

					$operator.=" ".IPS_GetName($oid);
					echo "Operation AND for OID : ".IPS_GetName($oid)."/".IPS_GetName(IPS_GetParent($oid))." (".$oid.") ".(GetValue($oid)?"Anwesend":"Abwesend")." ".$result."   [".$topology["x"].",".$topology["y"]."]\n";
                    $html.="<tr><td>".IPS_GetName($oid)."</td><td>".$oid."</td>".$this->colorCodeAnwesenheit(GetValue($oid))."<td></td><td>".($result)."</td><td>[".$topology["x"].",".$topology["y"]."]</td></tr>";
					$topologyStatus[$topology["y"]][$topology["x"]]["Status"]=(integer)GetValueBoolean($oid);
					if (isset($topology["Delayed"])) $topologyStatus[$topology["y"]][$topology["x"]]["Status"]+=(integer)GetValueBoolean($topology["Delayed"]);
					if (isset($topology["ShortName"])) $topologyStatus[$topology["y"]][$topology["x"]]["ShortName"]=$topology["ShortName"];
					}
                $operator.=" ) "; 
				}
			}
		echo 'AutosteuerungOperator, Anwesenheitsauswertung: '.$operator.'.= '.($result?"Anwesenheit":"Abwesend")."\n";
        $html.="</table>";
        $html.='<table id="summAnwesenheit"><tr><td>'."Anwesenheitsauswertung:<br> $operator = ".($result?"Anwesenheit":"Abwesend")."</td></tr></table>";
        if ($htmlOut) return ($html);
		else return ($topologyStatus);
		}			

    private function colorCodeAnwesenheit($status,$statusDelay=0)
        {
        if ($status) 
            {
            if ($statusDelay>0) return ('<td class="colorGreen">Anwesend ('.$statusDelay.' Min)</td>');
            else return ('<td class="colorGreen">Anwesend</td>');
            }
        else return ('<td class="colorRed">Abwesend</td>');

        }


	/* AutosteuerungOperator::writeTopologyTable
     *
	 * die Topologischen Werte für die Anzeige des Status verwenden, derzeit Anzeige als simple Tabelle, gibt aber schon einen grundsätzlichen Überblick
	 * style für html wird hier definiert, max x für die Breite der Tabelle  wird automatisch definiert
	 * die Werte kommen von Input topology, da ist auch der Status drinnen, also ob Anwesend oder nicht (2,1,0)
     * darunter noch eine Tabelle als Legende zeichnen
     * und noch eine Tabelle mit getLogicAnwesend mit detaillierten Informationen
     *
	 */
	public function writeTopologyTable($topology)
		{
		ksort($topology);
		$html="";
		$html.="<style>";                               // arbeiten mit IDs, eine ID ist ein Feld das mit Java adressierbar ist, hier definieren wie es auszuschauen hat
		$html.="#anwesenheit { border-collapse: collapse; border: 1px solid #ddd;   }";
		$html.="#anwesenheit td, #anwesenheit th { border: 1px solid #ddd; text-align: center; height: 50px; width: 50px; }";
		$html.="#infoAnwesenheit { border-collapse: collapse; border: 1px solid #ddd; width:100%  }";
		$html.="#infoAnwesenheit td, #infoAnwesenheit th { border: 1px solid #ddd; text-align: center; }";
		$html.="#summAnwesenheit { border-collapse: collapse; border: 1px solid #af0; text-align: center; height: 200px; }";    
        $html.="td.colorRed {color:#a00000} td.colorGreen {color:#00a000}";     
		$html.="</style>";
		$html.="<table id=anwesenheit>";
		$maxx=1;
		foreach ($topology as $y => $line)	foreach ($line as $x => $status) {if ($x > $maxx) $maxx=$x; }           //max x für die Breite der Tabelle  wird automatisch definiert

		foreach ($topology as $y => $line)
			{
			$html.="<tr>";
			for ($i=1;$i<=$maxx;$i++)
				{
				$text=$i;
				if (isset($line[$i]["ShortName"])) $text=$line[$i]["ShortName"];
				if (isset($line[$i]["Status"])) 
					{
					if ($line[$i]["Status"]==2) $html.='<td bgcolor="00FF00"> '.$text.' </td>'; 
					elseif ($line[$i]["Status"]==1) $html.='<td bgcolor="00FFFF"> '.$text.' </td>';			
					else $html.='<td bgcolor="0000FF"> '.$text.' </td>';
					}
				else $html.='<td bgcolor="FFFFFF"> '.$text.' </td>';
				}
			$html.="</tr>";
			}
        $html.="</table><br>";
        $html.='<table><tr><td colspan="3">Legende</td></tr>';
        $html.='<tr><td bgcolor="0000FF">off</td><td bgcolor="00FFFF">delayed</td><td bgcolor="00FF00">active</td></tr>';
		$html.="</table><br>";
        $html.=$this->getLogicAnwesend(true,1);           // true html Output der netten Tabelle mit den Zuständen ist und delayed, alternative Darstellung mit Zeitpunkt letzter Bewegung 
        $html.="<br>zuletzt aktualisert am ".date("d.m.Y H:i:s");
		return ($html);
		}


    /* AutosteuerungOperator::getGeofencyInformation
     *
     * bearbeitet die Geofency Informationen wenn Geofency Hooks installiert wurden
     * alles soweit möglich automatisiert herausfinden
     * die geofency Adressen auch gleich mit Archivierung setzen damit grafische Auswertungen ebenfalls möglich sind.
     *
     *
     */
    function getGeofencyInformation($debug=false)
        {
        if ($debug) echo "getGeofencyInformation aufgerufen:\n";
        $geofencyAddresses=array();
	    $modulhandling = new ModuleHandling();		// true bedeutet mit Debug
    	//$modulhandling->printLibraries();
    	//$modulhandling->printModules('Misc Modules');

	    if ($debug>1) $modulhandling->printInstances('Geofency');
    	$Geofencies=$modulhandling->getInstances('Geofency');
        if (sizeof($Geofencies)>0)
            {
            if ($debug>1) echo "Anzahl Geofency Module Instanzen: ".sizeof($Geofencies)."\n";
            foreach ($Geofencies as $Geofency)
                {
                /*sollte nur ein Modul sein und unter dem Modul verschiedene Geräte */
                $devices=IPS_GetChildrenIDs($Geofency);
                if (sizeof($devices)>0) 
                    {
                    if ($debug>1) echo "Anzahl Geofency Devices: ".sizeof($devices)."\n";
                    foreach ($devices as $device)
                        {
                        if ($debug) echo "  Gerät $device (".IPS_GetName($device).").\n";
                        $childrens=IPS_GetChildrenIDs($device);
                        $foundAdresse=0;
                        foreach ($childrens as $children)
                            {
                            if (IPS_GetVariable($children)["VariableType"]==0)          // nach Boolean Variablen suchen, alle auflisten
                                {
                                $geofencyAddresses[$device][$foundAdresse]["OID"]=$children;
                                $geofencyAddresses[$device][$foundAdresse]["Name"]=IPS_GetName($children);
                                if ($debug) 
                                    {
                                    echo "    ".$foundAdresse." $children ".str_pad("(".IPS_GetName($children).")",30)."  ".(GetValue($children)?"Anwesend":"Abwesend")."   ";
                                    echo "(".date("d.m H:i",IPS_GetVariable($children)["VariableChanged"]).")\n";
                                    }
                                $foundAdresse++;
                                }
                            //echo "    ".$children." (".IPS_GetName($children).")  ".IPS_GetVariable($children)["VariableType"]."\n";
                            }
                        //echo "    ".$foundAdresse." (".IPS_GetName($foundAdresse).")  \n";
                        }
                    //print_r($devices);
            	    //if ($debug) echo "\n";
                    }
                }
            }
        if ($debug>1) print_r($geofencyAddresses);
        return ($geofencyAddresses);
        }

    /* aufgeteilt, die obige Routine getGeofencyInformation findet und diese Routine parameteriert die Archive
     */
    function setGeofencyAddressesToArchive($geofencies, $debug=false)
        {
        $archiveHandlerID=IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
        foreach ($geofencies as $geofency => $devices)
            {
            foreach ($devices as $device => $address)
                {
                if ($debug) echo "setGeofencyAddressesToArchive, Archive Handler setzen für Variable ".$address["OID"].":\n";
                AC_SetLoggingStatus($archiveHandlerID,$address["OID"],true);
                AC_SetAggregationType($archiveHandlerID,$address["OID"],0);      /* normaler Wwert */
                }
            }
        IPS_ApplyChanges($archiveHandlerID);
        return(true);
        }

    /* aufgeteilt, die obige Routine getGeofencyInformation findet und diese Routine parameteriert die Links in der Anwesenheitserkennung der Autosteuerung
     */
    function linkGeofencyAddresses($geofencies, $categoryId_Anwesenheit, $debug=false)
        {
        if (sizeof($geofencies)>0)
            {
            $order=100; 
            foreach ($geofencies as $device => $addresses)
                {
                if ($debug) echo "  Gerät $device (".IPS_GetName($device).").\n";   
                $categoryId  = CreateVariableByName($categoryId_Anwesenheit, IPS_GetName($device),0, "", "", $order);      // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                $order+=10;
                foreach ($addresses as $index => $entry)
                    {
                    if ($debug) echo "    $index ".str_pad("(".$entry["Name"].")",30)."  ".(GetValue($entry["OID"])?"Anwesend":"Abwesend")."\n";
                    CreateLinkByDestination($entry["Name"], $entry["OID"],    $categoryId, $index);
                    }
                }
            }
        return(true);
        }
    
    /* AutosteuerungOperator::showConfigFunction
     * simple find and write to register
     */
    public function writeConfigFunction($AutoSetSwitches)
        {
        $categoryId_Autosteuerung  = IPS_GetCategoryIDByName("Ansteuerung",$this->categoryIdData);  

        foreach ($AutoSetSwitches as $nameAuto => $configuration)
            {
            switch (strtoupper($configuration["TABNAME"]))
                {
                case "CONTROL":
                    //sprint_R($configuration);
                    $oid=IPS_GetObjectIDByName($configuration["NAME"],$categoryId_Autosteuerung);
                    $configId=IPS_GetObjectIDByName("configInfoId",$oid);
                    echo "CONTROL AuswertungID $oid , configInputID $configId \n";

                    echo "Autosteuerung HeatControl:\n";
                    $operate = new AutosteuerungOperator(); 
                    $result = $operate->showConfigFunction( ["PROGRAMM"=>'HeatControl'],["OUTPUT"=>"html"] );                     // Erweiterung um Filter, commandline Fehler etc. keine echo Ausgaben etc.

                    SetValue($configId,$result);
                    break;
                }
            }
        }

    /* AutosteuerungOperator::showConfigFunction
     * show configuration
     * filterInput is required, either as array or as value eg HeatControl
     *      array
     *          PROGRAMM =>
     *          OPTION   =>
     * htmlOutput
     *      array
     *          HTML
     *          OUTPUT
     *
     * HeatControl filtert auf Ventilator,HeatControl,Heizung immer einer für Alle
     *              den Befehl ausführen, mit simulate=true
     * Status
     * Measure
     *
     */
     public function showConfigFunction($filterInput,$htmlOutput=false,$debug=false)
        {
        $filteroption=false; $result=array();
        if (is_array($filterInput))
            {
            if (isset($filterInput["PROGRAMM"])) $filter=$filterInput["PROGRAMM"];
            if (isset($filterInput["OPTION"])) $filteroption=$filterInput["OPTION"];
            }
        else
            {
            $filter=$filterInput;               // HeatControl
            }
        if (is_array($htmlOutput) === false) 
            {
            $htmlConfig=array();
            $htmlConfig["HTML"]=$htmlOutput;
            $htmlConfig["OUTPUT"]="html";
            }
        else        // zweiter Parameter auch ein Array
            {
            $htmlConfig=$htmlOutput;            // Übergabe an showCommand
            if (isset($htmlConfig["OUTPUT"]))
                {
                if ($htmlConfig["OUTPUT"]=="Array") $htmlConfig["HTML"]=2;
                elseif ($htmlConfig["OUTPUT"]=="html") $htmlConfig["HTML"]=1;               // bei der Abfrage true wäre auch 2, false ist immer 0
                else $htmlConfig["HTML"]=false;
                }
            }
        if ($debug) echo "Autosteuerung showConfigFunction, Filter is $filter, Optionen $filteroption, Output is ".($htmlOutput?"html":"text").":\n";
        if ($debug && (is_array($filterInput)) ) echo "  Parameter Filter as array ".json_encode($filterInput)."\n";
        $text="";
        $html="";
        $html.="<style>";
        $html.="#autocommand { border-collapse: collapse; border: 1px solid #ddd;   }";
        //$html.="#anwesenheit td, #anwesenheit th { border: 1px solid #ddd; padding: 8px;  padding-right: 12px; padding-left: 12px; padding-top: 12px; padding-bottom: 12px;}";
        $html.="#autocommand td, #autocommand th { border: 1px solid #ddd; text-align: left; height: 50px; width: 50px; }";
        $html.="</style>";
        $html.="<table id=autocommand>";    
        $auto=new Autosteuerung(); 						/* um Auto Klasse auch in der Funktion verwenden zu können */
        $configuration = Autosteuerung_GetEventConfiguration();
        foreach ($configuration as $oid => $params) 
            {
            // Zusatzoptionen rausfiltern HeatControl+Bounce
            $wert=$params[1];
            if (strpos($wert,"+"))
                {   // es gibt einen Zusatzparameter beim Modul
                $wertparam=explode("+",$wert);
                $wert = $wertparam[0];
                $wertOpt=$wertparam[1];
                }
            else $wertOpt="";
            switch ($wert)    {
                case "Ventilator":
                case "HeatControl":
                case "Heizung":
                    if ( ($filter != "HeatControl") && ($filter != "Ventilator") && ($filter != "Heizung")) break;

                    //$this->showCommand($oid,$params);             // align both blocks, similar function
                    
                    // Darstellung Befehle
                    $encoding=$params;
                    $encoding[2]=str_replace(["\r","\n"],"",$encoding[2]);
                    $encoding[2]=preg_replace('/\s+/', ' ', $encoding[2]);
                    $html .= "<tr><td>$oid</td><td colspan=4>".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid))."</td></tr>"; 
                    $line = str_pad($oid,8).str_pad(IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)),70);
                    //$text .=  json_encode($encoding);
                    $line .=  "\n"; 
                    if ($debug) echo $line;
                    $text .= $line;
                    $commandlines=explode(";",$encoding[2]);
                    /*
                    $first=true;
                    foreach ($commandlines as $cmd)
                        {
                        $html .= "<tr>";  
                        if ($first)
                            {
                            $html .= "<td></td><td>".GetValueIfFormatted($oid)."</td>";
                            $text .=  str_pad(" ",8);
                            $text .=  str_pad(GetValueIfFormatted($oid),15);
                            $first=false;
                            }
                        else 
                            {
                            $html .= "<td></td><td></td>";
                            $text .=  str_pad(" ",22);
                            }
                        $html .= "<td>$cmd</td>";
                        $text .= trim($cmd)."\n";
                        } */         
                    // compile to learn more on function
                    $value=GetValue($oid); $simulate=true;
                    $oldValue=$auto->setNewValue($oid,$value);	        // neuen Wert setzen
                    $parges=$auto->ParseCommand($params,$value,$simulate);
                    //print_R($parges);
                    $command=array(); $entry=1;	$first=true;
                    foreach ($parges as $kom => $Kommando)      // weniger DEBUG
                        {
                        $command[$entry]["SWITCH"]=true;	  					/* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
                        $command[$entry]["STATUS"]=$value;					/* neuer Wert der den befehl ausgelöst hat */
                        $command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */	
                        $command[$entry]["SOURCEID"]=$oid;			/* Variable ID des Wertes */	
                            
                        foreach ($Kommando as $num => $befehl)
                            {
                            $auto->EvaluateCommand($befehl,$command[$entry],$simulate);
                            } 
                        $auto->ControlSwitchLevel($command[$entry],$simulate);	
                        $result=$auto->ExecuteCommand($command[$entry],$simulate,false);          // für Ventilator2
                        //if ($simulate) echo $result["COMMENT"]."\n";
                        if ($debug) echo str_pad("",8)."Ergebnis EvaluateCommand ".$entry." : ".json_encode($command[$entry])."\n";
                        $html .= "<tr>"; 
                        $index=$entry-1; 
                        if ($first)
                            {
                            $html .= "<td></td><td>".GetValueIfFormatted($oid)."</td>";
                            $text .=  str_pad(" ",8);
                            $text .=  str_pad(GetValueIfFormatted($oid),15);
                            $first=false;
                            }
                        else 
                            {
                            $html .= "<td></td><td></td>";
                            $text .=  str_pad(" ",22);
                            }
                        $html .= "<td>".$commandlines[$index]."</td>";
                        $text .= trim($commandlines[$index]);                    
                        if (isset($command[$entry]["SETPOINT"]))
                            {
                            $html .= "<td>".nf($command[$entry]["SETPOINT"],1)."°C</td>";
                            $text .= "          ".str_pad($command[$entry]["SETPOINT"]."°C",12);
                            if (isset($command[$entry]["VALUE"]))
                                {
                                $status=($command[$entry]["VALUE"]?"On":"Off");
                                $html .= "<td>$status</td>";
                                }
                            }
                        else $html .= "<td></td><td></td>";
                        $html .= "</tr>";
                        $text .= "\n";
                        if ($debug) echo "--\n";
                        $entry++;

                        }
                    break;
            case "Status":
                if ($filter != "Status") break;
                if ($filteroption)          // look for programm parameters              
                    {
                    $found=false;
                    if ($wertOpt != "")         // there are programm Parameters
                        {
                        foreach ($wertparam as $param)          // der erste ist Status
                            {
                            if ($param == $filteroption) $found=true;
                            }
                        }
                    if ($found===false) break;              // die restlichen Progammzeilen überspringen, wenn Option nicht gefunden
                    if ($debug) { print_r($wertparam); echo "\n"; }
                    }

                if ($htmlOutput) $html .= $this->showCommand($oid,$params,$htmlConfig, $debug);           // entweder oder, sonst lange Ausführungszeit
                else $text .= $this->showCommand($oid,$params,false, $debug);            
                break;                    
            case "Measure":
                if ($filter != "Measure") break;
                if ($filteroption)          // look for programm parameters              
                    {
                    $found=false;
                    if ($wertOpt != "")         // there are programm Parameters
                        {
                        foreach ($wertparam as $param)          // der erste ist Status
                            {
                            if ($param == $filteroption) $found=true;
                            }
                        }
                    if ($found===false) break;              // die restlichen Progammzeilen überspringen, wenn Option nicht gefunden
                    if ($debug)  { print_r($wertparam); echo "\n"; }
                    }

                if ($htmlConfig["HTML"]==2)             // array output
                    {
                    $result[]["html"]=$html;
                    $result[]=$this->showCommand($oid,$params,$htmlConfig, $debug);
                    if ($debug) $text .= $this->showCommand($oid,$params,false, $debug);            
                    }
                elseif ($htmlConfig["HTML"]==1)         // html only output
                    {
                    $html .= $this->showCommand($oid,$params,$htmlConfig, $debug);           // entweder oder, sonst lange Ausführungszeit
                    if ($debug) $text .= $this->showCommand($oid,$params,false, $debug);            
                    }
                else $text .= $this->showCommand($oid,$params,false, $debug);            
                break;
                }
            }
        if ($debug) echo $text; 
        $result[]["html"]="</table>";
        //echo $html;                           // übersichtliche Darstellung neben Control Logging
        if ($debug) echo "--\n"; 




        if ($htmlConfig["HTML"]==2) return ($result);
        elseif ($htmlConfig["HTML"]) 
            {
            $html .= '<tr><td style="text-align:right;line-height:1.5;" colspan=5">Ausgabe erstellt am '.date("d.m.Y H:i")."</td></tr></table>";
            return ($html);
            }
        else return ($text);
        }           // ende func


    /* showCommand
     * aktuelle Funktion aufgerufen von showConfigFunction
     * Übergabe htlmOutput
     *          HTML            true,false 
     *          OUTPUT          HTML,TEXT,ARRAY
     *          OPTION          StatusConfig,
    ´*          COMPILE 
     *
                case "Status":
                    if ($filter != "Status") break;
                    showCommand($oid,$params);            
                    break;
    */
    private function showCommand($oid,$params,$htmlOutput=false,$debug=false)         // AutosteuerungOperator::showConfigFunction
        {
        //if ($debug>1) echo "showCommand Status\n";          // auftrennen in display and simulate
        $auto=new Autosteuerung();

        echo "showCommand ";
        $html="";
        $option="unknown"; $compile=false;
        if (is_array($htmlOutput))
            {
            echo json_encode($htmlOutput);
            // zusaetzliche Befehle, wie inline Evaluierung hier übergeben
            if (isset($htmlOutput["HTML"])) $htmlInput=$htmlOutput["HTML"];
            if (isset($htmlOutput["OUTPUT"])) 
                {
                switch (strtoupper($htmlOutput["OUTPUT"]))
                    {
                    case "HTML":
                        $htmlInput=true;
                        break;
                    case "TEXT":
                        $htmlInput=false;
                        break;
                    default:
                        $htmlInput=strtoupper($htmlOutput["OUTPUT"]);
                        break;
                    }
                }
            if (isset($htmlOutput["OPTION"])) $option=$htmlOutput["OPTION"];
            if (isset($htmlOutput["COMPILE"])) $compile=$htmlOutput["COMPILE"];
            $htmlOutput=$htmlInput;
            }
        echo "  $htmlOutput \n";
        // if ($htmlOutput != false) $html=$htmlOutput; else $html="";              //braucht man glaub ich nicht mehr, return ist html

        // Zusatzoptionen rausfiltern HeatControl+Bounce, Status+Config
        $wert=$params[1];
        if (strpos($wert,"+"))
            {   // es gibt einen Zusatzparameter beim Modul
            $wertparam=explode("+",$wert);
            $wert = $wertparam[0];
            $wertOpt=$wertparam[1];         // kann auch der nächste oder übernächste sein
            }
        else $wertOpt="";  
        if ($wertOpt != "")         // there are programm Parameters
            {
            foreach ($wertparam as $param)          // der erste ist Status
                {
                if (strtoupper($param)=="CONFIG") $option="StatusConfig";
                }
            }
        if ($option=="unknown") $option=$wert;         

        // Darstellung Befehle
        $encoding=$params;
        $encoding[2]=str_replace(["\r","\n"],"",$encoding[2]);
        $encoding[2]=preg_replace('/\s+/', ' ', $encoding[2]);
        $html .= "<tr><td>$oid</td><td colspan=4>".IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid))."</td></tr>"; 
        $line = str_pad($oid,8).str_pad(IPS_GetName($oid).".".IPS_GetName(IPS_GetParent($oid)),70);
        //$text .=  json_encode($encoding);
        $line .=  "\n"; 
        $text = $line;              // erste Zeile

                $command=explode(";",$encoding[2]);
                $first=true; $line="";
                foreach ($command as $cmd)
                    {  
                    if ($first)
                        {
                        $line .= str_pad(" ",8);
                        $line .= str_pad(GetValueIfFormatted($oid),15);
                        $html .= "<tr><td></td><td>".GetValueIfFormatted($oid)."</td>";
                        $first=false;
                        }
                    else 
                        {
                        $line .= str_pad(" ",22);
                        $html .= "<tr><td></td><td></td>";
                        }
                    $line .= trim($cmd)."\n";
                    $html .= "<td>".trim($cmd)."</td><td>3</td><td>4</td></tr>";
                    //$html .= "<tr><td></td><td>1</td><td>2</td><td>3</td><td>4</td></tr>";
                    }         
                $text .= $line;
                echo "Optionally Process $option :\n";
                $value=GetValue($oid); $simulate=true; $variableID=$oid;
                switch ($option)
                    {
                    case "StatusConfig":
                        $wertOpt="";
                        if ($debug) echo "     Aufruf Config for Status(".json_encode($params).",$value,$variableID,true,$wertOpt,$debug);\n";        
                        $command = Status($params,$value,$variableID,$simulate,$wertOpt,false);          // recursive, ein zweites mal aber als Simulation aufgerufen
                        if (isset($command[1])) 
                            {
                            $command = $auto->evalInlineScript($command[1],$debug);
                            if (isset($command["Script"])) $auto->CreateEvent($variableID,"OnUpdate",$command["Script"]);

                            
                            print_R($command);
                            }
                        break;
                    }
                if ($compile)
                    {
                    // compile to learn more on function

                    $oldValue=$auto->setNewValue($oid,$value);	        // neuen Wert setzen, setNewStatus
                    $parges=$auto->ParseCommand($params,$value,$simulate);
                    //print_R($parges);
                    $command=array(); $entry=1;	
                    foreach ($parges as $kom => $Kommando)      // weniger DEBUG
                        {
                        $command[$entry]["SWITCH"]=true;	  					/* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
                        $command[$entry]["STATUS"]=$value;					/* neuer Wert der den befehl ausgelöst hat */
                        $command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */	
                        $command[$entry]["SOURCEID"]=$oid;			/* Variable ID des Wertes */	
                            
                        foreach ($Kommando as $num => $befehl)
                            {
                            $auto->EvaluateCommand($befehl,$command[$entry],$simulate);
                            } 

                        // für HeatControl
                        $auto->ControlSwitchLevel($command[$entry],$simulate);	            
                        
                        $result=$auto->ExecuteCommand($command[$entry],$simulate,false);          // für Ventilator2 ExecuteCommand($result,$simulate,$debug)
                        //if ($simulate) echo $result["COMMENT"]."\n";

                        // für Status
                        if (isset($result["COMMANDLINE"])) $command[$entry]["COMMANDLINE"]=$result["COMMANDLINE"];
                        if (isset($result["OID"])) $command[$entry]["OID"]=$result["OID"];

                        if ($debug)
                            {
                            echo "Ergebnis EvaluateCommand ".$entry." : ".json_encode($command[$entry])."\n";
                            echo "--\n";
                            }
                        
                        $entry++;

                        }
                    }       // endif false
        
        if ($htmlOutput=="ARRAY")
            {
            return (["html"=>$html,"text"=>$text,"result"=>$command]);
            }
        elseif ($htmlOutput===true) return ($html);
        else return ($text);
        }        

	} /* ende class */

	
/*****************************************************************************************************
 *
 * Autosteuerung
 * 
 * verschiedene Routinen verwenden unterschiedliche Configurationen
 *      Autosteuerung_Setup                     Standardkonfiguration, LogDirectory,HeatControl,FloorPlan
 *      Autosteuerung_GetEventConfiguration     die Events und die Actionen dazu
 *      Autosteuerung_GetScenes                 Szenen für die Anwesenheitssimulation
 *      Autosteuerung_SetSwitches               die tabs oder Funktionsblöcke im Webfront
 *      Autosteuerung_GetWebFrontConfiguration  die Struktur für die Tabs im Detail
 *      Autosteuerung_Anwesend                  welche Register für die Anwesenheit verwenden
 *      Autosteuerung_Zutritt
 *      Autosteuerung_MonitorMode
 *      Autosteuerung_Speak
 *      Autosteuerung_Silent
 *      Alexa_GetEventConfiguration
 *      Floorplan_GetEventConfiguration
 *
 *      construct   verwendet AutosteuerungHandler für die Configuration
 *
 * Routinen zur Evaluierung der Befehlsketten
 *
 *      getFunctions			welche AutosteuerungsFunktionen sind aktiviert
 *      isitdark, isitlight, isitsleep, isitwakeup, isitawake, isithome, isitmove, isitalarm, isitheatday	aktuellen Zustand feststellen und ausgeben
 *
 *      isitheatday             schaut nach ob ein Heiztag ist, das ist die Tabelle in Autosteuerung
 *
 *      getDaylight             gibt die Sonnenauf- und -untergangszeiten aus 
 *      switichingTimes         Auswertung der Angaben in den Szenen, Berechnung der Werte für sunrise und sunset 
 *      timeright               Auswertung der Angaben in den Szenen. Schauen ob auf ein oder aus geschaltet werden soll
 *
 *      statusAnwesenheitSimulation     Konfiguration der Anwesenheitsliste als text ausgeben
 *      getScenes               Liest die AWS/TIMER Konfiguration aus, filtert auf die AWS Events, oder Eingabe
 *      getScenesbyId
 *      getChancesById
 *
 *      setNewValue
 *      getOldValue
 *      setNewValueDim
 *      setNewValueIfDif               Vorwert und Änderung erfassen in data::modules::Autosteuerung::Ansteuerung
 *      setNewStatus, setNewStatusBounce            trigger status (boolean) erfassen in data::modules::Autosteuerung::Status 
 *
 *      trimCommand
 *
 *      ParseCommand
 *      parseName, parseParameter, parseValue
 *
 *      findSimilar
 *
 *      getIdByName
 *      switchByTypeModule
 *
 *      EvaluateCommand
 *      evalCondition
 *      evalCom_IFDIF, evalCom_LEVEL, 
 *      ControlSwitchLevel
 *
 *      ExecuteCommand, 
 *
 *      GetColor 
 *
 **************************************************************************************************************/


class Autosteuerung
	{
	var $sunrise=0;
	var $sunset=0;

	var $now=0;
	var $timeStop=0;
	var $timeStart=0;
	
	var $installedmodules;
	var $CategoryIdData, $CategoryIdApp;
	var $CategoryId_Ansteuerung, $CategoryId_Status, $CategoryId_Global;        // werden immer in Install generiert
	var $availableModules;							// eigentlich Liste aller GUIDs der Module, für check ob Parameter ein gültige Modul GID hat
    var $configuration;                     // die Konfiguration
    var $debug;                                             // centrally set Debug Mode

	var $log,$logHtml;										// logging class, called with this class
	
	var $CategoryId_Anwesenheit, $CategoryId_Alarm;	
	var $CategoryId_SchalterAnwesend, $CategoryId_SchalterAlarm;

    var $scriptId_Autosteuerung;

    var $AnwesenheitssimulationID;                             // für Anwesenheitssimulation, Category

	var $CategoryId_Stromheizung;
	var $CategoryId_Wochenplan;
	
	var $lightManager;
	var $switchCategoryId, $groupCategoryId , $prgCategoryId;

	var $heatManager;
	var $switchCategoryHeatId, $groupCategoryHeatId , $prgCategoryHeatId;
	
	var $DENONsteuerung;
	var $dataCategoryIdDenon, $configCategoryIdDenon;
	
	/***********************
	 * construct of Autosteuerung
	 * es wird innerhalb von data.modules.Autosteuerung die Kategorie Ansteuerung erstellt und dort pro 
	 * im Config File angelegter Applikation ein Eintrag erstellt. Derzeit unterstützt:
	 *
	 * Anwesenheitserkennung, Alarmanlage, Stromheizung
	 *
	 *************************************************************/
	
	public function __construct($debug=false)
		{
        $this->debug=$debug;
		// Sonnenauf.- u. Untergang berechnen
		$longitude = 16.36; //14.074881;
		$latitude = 48.21;  //48.028615;
		$timestamp = time();
		/*php >Funktion: par1: Zeitstempel des heutigen Tages
					  par2: Format des retourwertes, String, Timestamp, float SUNNFUNCS_RET_xxxxx
					  par3: north direction (for south use negative)
					  par4: west direction (for east use negative)
					  par5: zenith, see example
							$zenith=90+50/60; Sunrise/sunset
							$zenith=96; Civilian Twilight Start/end
							$zenith=102; Nautical Twilight Start/End
							$zenith=108; Astronomical Twilight start/End
					  par6: GMT offset  zB mit date("O")/100 oder date("Z")/3600 bestimmen
					  möglicherweise mit Sommerzeitberechnung addieren:  date("I") == 1 ist Sommerzeit
		*/
		$this->sunrise = date_sunrise($timestamp, SUNFUNCS_RET_TIMESTAMP, $latitude, $longitude, 90+50/60, date("O")/100);
		$this->sunset = date_sunset($timestamp, SUNFUNCS_RET_TIMESTAMP, $latitude, $longitude, 90+50/60, date("O")/100);

		$repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
		if (!isset($moduleManager)) 
			{
			IPSUtils_Include ('IPSModuleManager.class.php', 'IPSLibrary::install::IPSModuleManager');
			$moduleManager = new IPSModuleManager('Autosteuerung',$repository);
			}
		$this->installedModules 				= $moduleManager->GetInstalledModules();
		$this->CategoryIdData   				= $moduleManager->GetModuleCategoryID('data');
		$this->CategoryIdApp      				= $moduleManager->GetModuleCategoryID('app');
		$this->CategoryId_Ansteuerung			= IPS_GetCategoryIDByName("Ansteuerung", $this->CategoryIdData);
		$this->CategoryId_Status			    = IPS_GetCategoryIDByName("Status", $this->CategoryIdData);
		$this->CategoryId_Global			    = IPS_GetCategoryIDByName("Global", $this->CategoryIdData);

		$this->scriptId_Autosteuerung  = IPS_GetObjectIDByIdent('Autosteuerung', IPSUtil_ObjectIDByPath('Program.IPSLibrary.app.modules.Autosteuerung'));
        $this->configuration = $this->set_Configuration($debug);
	
        $ipsOps = new ipsOps();
        $NachrichtenID  = IPS_GetCategoryIDByName("Nachrichtenverlauf-Autosteuerung",$this->CategoryIdData);
        $NachrichtenInputID = IPS_GetVariableIDByName("Nachricht_Input",$NachrichtenID);
        $this->log = new Logging($this->configuration["LogDirectory"]."Autosteuerung.csv",$NachrichtenInputID,IPS_GetName(0).";Autosteuerung;");
        
        $NachrichtenAltID = $ipsOps->searchIDbyName("Nachrichtenverlauf-Wichtig",$this->CategoryIdData);
        $NachrichtenScriptID = $ipsOps->searchIDbyName("Nachricht",$this->CategoryIdApp);

        if ($NachrichtenScriptID)           // nicht 0 oder false
            {
			/* logging in einem File und in einem String am Webfront : $logfile,$nachrichteninput_Id,$prefix="", $html=false, $count=false   */
            $nachrichtenInputID = $ipsOps->searchIDbyName("Nachricht",$NachrichtenAltID);    
            $this->logHtml = new Logging("No-Output",$nachrichtenInputID,"", true);            // true für html            		
			}
		else echo "!!!!!FEHLER: Logging Funktion nicht gefunden.\n";
		
		/* speziell fuer Anwesenheitserkennung */
		$this->CategoryId_Anwesenheit			= @IPS_GetObjectIDByName("Anwesenheitserkennung",$this->CategoryId_Ansteuerung);
		if ($this->CategoryId_Anwesenheit === false)
			{ 
			$this->CategoryId_SchalterAnwesend	= false;
			}
		else
			{	
			$this->CategoryId_SchalterAnwesend	= IPS_GetObjectIDByName("SchalterAnwesend",$this->CategoryId_Anwesenheit);
			}
		$this->CategoryId_Alarm			= @IPS_GetObjectIDByName("Alarmanlage",$this->CategoryId_Ansteuerung);
		if ($this->CategoryId_Alarm === false)
			{
			$this->CategoryId_SchalterAlarm	= false;
			}
		else
			{	
			$this->CategoryId_SchalterAlarm	= IPS_GetObjectIDByName("SchalterAlarmanlage",$this->CategoryId_Alarm);
			}
       
        $this->AnwesenheitssimulationID = @IPS_GetObjectIDByName("Anwesenheitssimulation",$this->CategoryId_Ansteuerung);
			
		/* Modulliste erstellen */
		//echo "  g:(".memory_get_usage()." Byte).";
		$this->availableModules=array();
		foreach(IPS_GetModuleList() as $guid)
			{
			$instanzlist=IPS_GetInstanceListByModuleID($guid);
			if (sizeof($instanzlist)>0)
				{			
				$module = IPS_GetModule($guid);
				$name=$module['ModuleName'];
				$this->availableModules[$name] = $guid;
				}
			}
		//ksort($this->availableModules);
		//echo "  k:(".memory_get_usage()." Byte).";
				
		if ( isset($this->installedModules["Stromheizung"] ) )
			{
			//include_once(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Stromheizung\IPSHeat.inc.php");	
            IPSUtils_Include ("IPSHeat.inc.php","IPSLibrary::app::modules::Stromheizung");					
			/* speziell für Stromheizung */
			$this->CategoryId_Stromheizung			= @IPS_GetObjectIDByName("Stromheizung",$this->CategoryId_Ansteuerung);
			if ($this->CategoryId_Stromheizung === false)
				{
				$this->CategoryId_Wochenplan = false;			
				}
			else
				{	
				$wochenplan = IPS_GetObjectIDByName("Wochenplan-Stromheizung",$this->CategoryIdData);
				$this->CategoryId_Wochenplan	= IPS_GetObjectIDByName("Wochenplan",$wochenplan);			
				}
			$this->heatManager = new IPSHeat_Manager();
			
			$baseId = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.Stromheizung');
			$this->switchCategoryHeatId  = IPS_GetObjectIDByIdent('Switches', $baseId);
			$this->groupCategoryHeatId   = IPS_GetObjectIDByIdent('Groups', $baseId);
			$this->programCategoryHeatId = IPS_GetObjectIDByIdent('Programs', $baseId);			
			}	
								
		if ( isset($this->installedModules["IPSLight"] ) )
			{	
			//include_once(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\IPSLight\IPSLight.inc.php");
            IPSUtils_Include ("IPSLight.inc.php","IPSLibrary::app::modules::IPSLight");            						
			$this->lightManager = new IPSLight_Manager();
	
			$baseId = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.IPSLight');
			$this->switchCategoryId 	= IPS_GetObjectIDByIdent('Switches', $baseId);
			$this->groupCategoryId   	= IPS_GetObjectIDByIdent('Groups', $baseId);
			$this->prgCategoryId   		= IPS_GetObjectIDByIdent('Programs', $baseId);
			}
			
								
		if ( isset($this->installedModules["DENONsteuerung"] ) )
			{
			//Include_once(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\DENONsteuerung\DENONsteuerung.Library.inc.php");						
            IPSUtils_Include ("DENONsteuerung.Library.inc.php","IPSLibrary::app::modules::DENONsteuerung");
			$this->DENONsteuerung = new DENONsteuerung();	
			$this->dataCategoryIdDenon = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.DENONsteuerung');
			//$this->configCategoryIdDenon = IPSUtil_ObjectIDByPath('Program.IPSLibrary.data.modules.DENONsteuerung');
			}									
		}


    /* Autosteuerung::set_Configuration
     * Konfigurationsmanagement , Abstraktion mit set und get im AutosteuerungHandler 
     */
    private function set_Configuration($debug=false)
        {
        $autosteuerungHandler = new AutosteuerungHandler();         // nur zum Configuration einlesen anlegen
        $setup = $autosteuerungHandler->get_Configuration();
        if ($debug) { echo "AutosteuerungHandler->get_Configuration benutzt um Konfiguration zentral einzulesen\n"; print_r($setup); }
        return ($setup);
        }

    public function get_Configuration()
        {
        return ($this->configuration);
        }

    /* Autosteuerung::get_Autosteuerung_SetSwitches
     * einbetten der Konfiguration für das Webfront, welche Funktionen bekommen ein eigenes Tab 
     * 
     * This centralizes the default values, reduces repeated isset() checks, and gives all switch entries consistent keys. 
     * array_replace() only sets a default when the value has not been configured.
     */
    public function get_Autosteuerung_SetSwitches($module = false)
        {
        $autoSetSwitches=Autosteuerung_SetSwitches();
        
        foreach ($autoSetSwitches as $name => $configuration) {
            $autoSetSwitches[$name] = array_replace([
                'PROFIL'  => 'Null',
                'NAME'    => $name,
                'TABNAME' => $name,
            ], $configuration);
        }
        if ( ($module !== false) && (isset($autoSetSwitches[$module])) ) return ($autoSetSwitches[$module]);
        return($autoSetSwitches);
        }

	/* Autosteuerung::getFunctions
     * welche AutosteuerungsFunktionen sind aktiviert:
     * unter data.modules.Autosteuerung.Ansteuerung alle bekannten Variablen auswerten und den Status zurückmelden
     * Kategorie wird mittlerweile für unterschiedliche Aktivitäten verwendet, Vorsicht bei der Auswertung
     *
     * Bekannt sind derzeit
     *  GutenMorgenWecker, Anwesenheitserkennung, Alarmanlage, Stromheizung, Alexa
     *
     * wird dann von den einzelnen Routinen isitawake etc. ausgewertet
     *
     * Gibt für jede Kategorie der Autosteuerung, die in Ansteuerung eigentlich eine Integer Variable ist 
     * den aktuellen Wert mit den formattierten Werten Ein/Aus/Auto als Array aus 
     *      OID
     *      VALUE
     *      VALUE_F
     * wenn die Funktion bekannt ist, zusätzlich noch STATUS
     *
     */
	public function getFunctions($function="All",$debug=false)
		{
        if ($debug) echo "getFunctions  ".$this->CategoryId_Ansteuerung." \n";
		$children=array();
        $ipsOps = new ipsOps();
		//$childrenIDs=IPS_GetChildrenIDs($this->CategoryId_Ansteuerung);
        $childrenIDs=$ipsOps->getChildrenIDsOfType($this->CategoryId_Ansteuerung,OBJECTTYPE_VARIABLE);
        if ($debug>1) print_R($childrenIDs);
		foreach ($childrenIDs as $ID)
			{
            
			$children[IPS_GetName($ID)]["OID"]=$ID;
			$children[IPS_GetName($ID)]["VALUE"]=GetValue($ID);
			$children[IPS_GetName($ID)]["VALUE_F"]=GetValueIfFormatted($ID);
			if ($debug) echo "   ".$ID." (".IPS_GetName($ID).")\n";
			switch (IPS_GetName($ID))
				{
				case "GutenMorgenWecker":
					$weckerID=IPS_GetVariableIDByName("Wecker",$ID);
					//echo "Wecker OID : ".$weckerID."\n";
					$children[IPS_GetName($ID)]["STATUS"]=(integer)GetValue($weckerID);					
					break;
				case "Anwesenheitserkennung":
					$anwesendID=IPS_GetVariableIDByName("SchalterAnwesend",$ID);
					//echo "SchalterAnwesend OID : ".$anwesendID."\n";
					$children[IPS_GetName($ID)]["STATUS"]=(integer)GetValue($anwesendID);					
					$anwesend2ID=IPS_GetVariableIDByName("StatusAnwesend",$ID);
					//echo "SchalterAnwesend OID : ".$anwesendID."\n";
					$children[IPS_GetName($ID)]["STATUS2"]=(integer)GetValue($anwesend2ID);					
					break;					
				case "Alarmanlage":
					$alarmID=IPS_GetVariableIDByName("SchalterAlarmanlage",$ID);
					//echo "SchalterAlarmanlage OID : ".$alarmID."\n";
					$children[IPS_GetName($ID)]["STATUS"]=(integer)GetValue($alarmID);					
					break;					
				case "Stromheizung":
					/* es gibt keinen Schalter der unter dem Hauptschalter noch zusaetzlich verwendet wird, Hauptzschalter steht als VALUE und VALUE_F zur Verfügung */
					//$heatID=IPS_GetVariableIDByName("Stromheizung",$ID);
					//$children[IPS_GetName($ID)]["STATUS"]=(integer)GetValue($heatID);
					break;					
				case "Alexa":				
					/* es gibt keinen Schalter der unter dem Hauptschalter noch zusaetzlich verwendet wird */
					//$alexaID=IPS_GetVariableIDByName("Alexa",$ID);
					//$children[IPS_GetName($ID)]["STATUS"]=(integer)GetValue($alexaID);					
				default:
					break;	
				}
			}
		if ($function == "All") { return ($children); }
		else
			{  
			if ( isset($children[$function]) == false ) { $children[$function]["VALUE"]=false; } 
			return($children[$function]);
			}
		}	

	/* Autosteuerung::isitdark,isitlight,isitsleep,isitwakeup,isitawake
	 * Befehle für die Zeitperiodenerkennung
	 *
	 * dark/light abhängig vom Daylight
	 * sleep, wakeup, awake vom GutenMorgenWecker
     * home/move von Anwesenheitserkennung
	 * geplant Anwesend/Alarm von Erkennung
	 *
	 *****************************************************************/

	/* es ist dunkel draussen 
     */
	public function isitdark()
		{
		$acttime=time();
		if (($acttime>$this->sunset) || ($acttime<$this->sunrise))
			{
			return(true);
			}
		else
		   {
			return(false);
			}
		}

	/* es ist hell draussen 
     */
	public function isitlight()
		{
		$acttime=time();
		if (($acttime<$this->sunset) && ($acttime>$this->sunrise))
			{
			return(true);
			}
		else
		   	{
			return(false);
			}
		}

	/* GutenMorgenWecker steht auf Schlafen 
     */
	public function isitsleep()
		{
		$functions=self::getFunctions();
		if ( isset($functions["GutenMorgenWecker"]["STATUS"]) )
			{
			if ($functions["GutenMorgenWecker"]["STATUS"] == 0) { return(true); }
			else  { return(false); }
			}
		else
			{
			return (false);	/* default awake */	
			}	
		}

	/* GutenMorgenWecker steht auf Aufwachen 
     */
	public function isitwakeup()
		{
		$functions=self::getFunctions();
		if ( isset($functions["GutenMorgenWecker"]["STATUS"]) )
			{
			if ($functions["GutenMorgenWecker"]["STATUS"] == 1) { return(true); }
			else  { return(false); }
			}
		else
			{
			return (false);	/* default awake */	
			}	
		}

	/* GutenMorgenWecker steht auf Munter 
     */
	public function isitawake()
		{
		$functions=self::getFunctions();
		if ( isset($functions["GutenMorgenWecker"]["STATUS"]) )
			{
			if ($functions["GutenMorgenWecker"]["STATUS"] == 2) { return(true); }
			else  { return(false); }
			}
		else
			{
			return (true);	/* default awake */	
			}		
		}

	/* Anwesenheitserkennung steht auf zu Hause */

	public function isithome()
		{
		$functions=self::getFunctions();
		if ( isset($functions["Anwesenheitserkennung"]["STATUS"]) )
			{
			if ($functions["Anwesenheitserkennung"]["STATUS"] == 1) { return(true); }
			else  { return(false); }
			}
		else
			{
			return (true);	/* default away */	
			}		
		}

	/* Anwesenheitserkennung steht auf Bewegung */

	public function isitmove()
		{
		$functions=self::getFunctions();
		if ( isset($functions["Anwesenheitserkennung"]["STATUS2"]) )
			{
			if ($functions["Anwesenheitserkennung"]["STATUS2"] == 1) { return(true); }
			else  { return(false); }
			}
		else
			{
			return (true);	/* default moving */	
			}		
		}

	/* Alarmanlage eingeschaltet */

	public function isitalarm()
		{
		$functions=self::getFunctions();
		if ( isset($functions["Alarmanlage"]["STATUS"]) )
			{
			if ($functions["Alarmanlage"]["STATUS"] == 1) { return(true); }
			else  { return(false); }
			}
		else
			{
			return (true);	/* default away */	
			}		
		}
		
	/* laut Wochenplan wird heute geheizt ? 
     *
     * entweder auf getFunctions vertrauen und Status auswerten oder
     * selbst erfassen
     *
     */	
	public function isitheatday($debug=false)
		{
		$status=false;
		$functions=self::getFunctions();
		if ( isset($functions["Stromheizung"]["STATUS"]) )              // es gibt einen Untergeordneten Schalter zum Ein oder Ausschalten
			{
            if ($debug) echo "Autosteuerung::isitheatday, getFunctions stellt Status bereits zur Verfügung.\n";
			if ($functions["Stromheizung"]["STATUS"] == 0) { $status=true; }
			}
		elseif ( isset($functions["Stromheizung"]["VALUE_F"]) )              // Stromheizung mode Ein/Aus/Auto
            {
            if ($functions["Stromheizung"]["VALUE_F"]=="Auto")
                {
                /* der Status wurde nicht zentral ermittelt, selbst erfassen */
                $found=@IPS_GetObjectIDByName("Zeile1",IPS_GetParent($this->CategoryId_Wochenplan));			
                if ($found!== false) 
                    {
                    //$property=IPS_GetObject($found);
                    //if ( $property["ObjectType"]==6 ) $status=(integer)GetValue(IPS_GetLink($found)["TargetID"]);
                    $status=(integer)GetValue($found);
                    if ($debug) echo "Autosteuerung::isitheatday,Status Heiztag : ".($status?"JA":"NEIN")."  ($status)\n";
                    }				
                //print_r($childrenIDs);
                }
            elseif ($functions["Stromheizung"]["VALUE_F"]=="Ein") $status=true;
            }
		return ($status);		
		}		

	/* gibt die Sonnenauf- und -untergangszeiten aus 
     */
	public function getDaylight()
		{
		$result["Sunrise"]=$this->sunrise;
		$result["Sunset"]=$this->sunset;
		//echo "Sonnenauf/untergang ".date("H:i",$this->sunrise)." ".date("H:i",$this->sunset)." \n";
		$result["Text"]="Sonnenauf/untergang ".date("H:i",$this->sunrise)." ".date("H:i",$this->sunset);
		return $result;
		}

	/* Auswertung der Angaben in den Szenen, Berechnung der Werte für sunrise und sunset */

	public function switchingTimes($scene)
		{
		$switchingTimes = explode(",",$scene["ACTIVE_FROM_TO"]);
		$actualTimes=array(); $sindex=0;
		foreach ($switchingTimes as $switchingTime)
			{
			$actualTimes[$sindex] = explode("-",$switchingTime);
			if ($actualTimes[$sindex][0]=="sunset") {$actualTimes[$sindex][0]=date("H:i",$this->sunset);}
			if ($actualTimes[$sindex][0]=="sunrise") {$actualTimes[$sindex][0]=date("H:i",$this->sunrise);}		
			if ($actualTimes[$sindex][1]=="sunset") {$actualTimes[$sindex][1]=date("H:i",$this->sunset);}
			if ($actualTimes[$sindex][1]=="sunrise") {$actualTimes[$sindex][1]=date("H:i",$this->sunrise);}				
			$sindex++;	
			}
		return($actualTimes);
		}
		
	/* Auswertung der Angaben in den Szenen. Schauen ob auf ein oder aus geschaltet werden soll 
     * this->timeStop wird in switchAWS verwendet
     * 
     */		
		
	public function timeright($scene, $debug=false)
		{
		$actualTimes = self::switchingTimes($scene);
		if ($debug) echo "        timeright, Szene ".$scene["NAME"]."  Chance: ".$scene["EVENT_CHANCE"]."% ".json_encode($actualTimes)."\n";
		//print_r($actualTimes);
		$timeright=false;
		for ($sindex=0;($sindex <sizeof($actualTimes));$sindex++)
			{		
			$actualTimeStart = explode(":",$actualTimes[$sindex][0]);
			$actualTimeStartHour = $actualTimeStart[0];
			$actualTimeStartMinute = $actualTimeStart[1];
			$actualTimeStop = explode(":",$actualTimes[$sindex][1]);
			$actualTimeStopHour = $actualTimeStop[0];
			$actualTimeStopMinute = $actualTimeStop[1];
			if ($debug) echo "             >>Schaltzeiten:".$actualTimeStartHour.":".$actualTimeStartMinute." bis ".$actualTimeStopHour.":".$actualTimeStopMinute." analysieren\n";
			$timeStart = mktime($actualTimeStartHour,$actualTimeStartMinute);           // sind Zwischenwerte, nicht nach AUssen tragen
			$timeStop = mktime($actualTimeStopHour,$actualTimeStopMinute);
			$this->now = time();

			if ($timeStart > $timeStop)
				{
				if ($debug) echo "        stop is considered to be on the next day.\n";
				if (($this->now > $timeStart) || ($this->now < $timeStop))
					{				
                    if ($debug) echo "        *** aktuell im Schaltinterval.\n";
					$minutesRange = ($timeStop-$timeStart)/60+24*60;
					$actionTriggerMinutes = 5;
					$rndVal = rand(1,100);
					//echo "Zufallszahl:".$rndVal."\n";
					if ( ($rndVal < $scene["EVENT_CHANCE"]) || ($scene["EVENT_CHANCE"]==100)) 
                        { 
                        $timeright=true; 
                        $this->timeStop = $timeStop; 
                        if ($debug) echo "SWITCH in ".nf($timeStop-time()+24*60*60,"s")."\n";           // Zeit länger da nächster Tag
                        }
					}
				}

			if (($this->now > $timeStart) && ($this->now < $timeStop))
				{
                if ($debug) echo "        *** aktuell im Schaltinterval.    ";
				$minutesRange = ($timeStop-$timeStart)/60;
				$actionTriggerMinutes = 5;
				$rndVal = rand(1,100);
				//echo "Zufallszahl:".$rndVal."\n";
				if ( ($rndVal < $scene["EVENT_CHANCE"]) || ($scene["EVENT_CHANCE"]==100)) 
                    { 
                    $timeright=true;
                    $this->timeStop = $timeStop; 
                    if ($debug) echo "SWITCH in ".nf($timeStop-time(),"s")."\n";
                    }
                elseif ($debug) echo "\n"; 
				}
			}	
        $this->timeStart=$timeStart;            // warum eigentlich ???? wird nicht benötigt 
		return ($timeright);	
		}	

    /* Autosteuerung::getPowerLockSwitchId
     *
     * Bearbeitung der Action Buttons
     *
     *
     */
    private function getPowerLockSwitchId()
        {
        if ($this->CategoryId_Alarm)
            {
            $powerLock_ID=@IPS_GetObjectIdByName("LockBuilding",$this->CategoryId_Alarm);
            return($powerLock_ID);
            }
        else return (false);
        }

	/* Autosteuerung::get_ActionButton()
	 * Zusammenfassung aller ActionButtons in dieser Klasse
     *
     *   Struktur: $variableId->Modul/class->Funktion 
     *

     Beispiel:
     	$ActionButton  = $OperationCenter->get_ActionButton();
	    $ActionButton += $DeviceManager->get_ActionButton();
	    $ActionButton += $BackupCenter->get_ActionButton();
        $variableId=$_IPS['VARIABLE'];
        if (array_key_exists($variableId,$ActionButton))

	 *
	 */
	function get_ActionButton()
		{
        $actionButton=array();

		$actionButton[$this->getPowerLockSwitchId()]["BackupAutosteuerung"]["PowerLock"]=true;

		return($ActionButton);
		}

    /* Autosteuerung::statusMonitorSteuerung
     * Konfiguration der Anwesenheitsliste als text ausgeben
     *
     */
    public function statusMonitorSteuerung($debug=false)
        {
        $changesDetected=false;
        $operate=new AutosteuerungOperator();            
        $AutoSetSwitches = $this->get_Autosteuerung_SetSwitches("MonitorMode");
        if ($debug) echo "statusMonitorSteuerung mit Config ".json_encode($AutoSetSwitches)." \n";
        if (isset($AutoSetSwitches["NAME"])) 
            {
            $monitorId = @IPS_GetObjectIDByName($AutoSetSwitches["NAME"],$this->CategoryId_Ansteuerung);
            if ($monitorId) 
                {
                $SchalterMonitorID            = IPS_GetObjectIDByName("SchalterMonitor", $monitorId);
                $StatusMonitorID              = IPS_GetObjectIDByName("StatusMonitor",$monitorId);        
                $MonConfig=GetValue($monitorId);        // Status MonitorMode in Zahlen
                if ($debug) echo "modul MonitorMode Handling abarbeiten, Werte in Kategorie ".$this->CategoryId_Ansteuerung." Name : ".$AutoSetSwitches["NAME"].":  $monitorId hat Konfiguration ".GetValueIfFormatted($monitorId)."  \n";
                $monConfigFormat=GetValueIfFormatted($monitorId);            // Status MonitorMode formattiert
                if ($monConfigFormat=="Auto")
                    {
                    //echo "Monitor Handling auf Auto eingestellt. Wenn eine Config Angelegt wurde weiterarbeiten.\n";
                    $MonitorModeConfig=$operate->getMonitorModeConfig();
                    if ($MonitorModeConfig) 
                        {
                        //echo "function Autosteuerung_MonitorMode existiert. Config : ".json_encode($MonitorModeConfig)."\n";
                        if  (strtoupper($MonitorModeConfig["Rule"])=="ACTIVE")
                            {
                            //echo "Rule active, continue\n";
                            $state = $stateSwitch=$operate->MonitorStatus(true);
                            //echo "Ergebnis Monitoransteuerung : \"".($state?"Ein":"Aus")."\"   als Wert $state\n";
                            if ( (strtoupper($MonitorModeConfig["Mode"])=="UPDATE") && (function_exists("monitorUpdate")) )
                                {
                                if ($debug) echo "do Update command, send ctrl key to screen if Status Ein, call monitorUpdate. Status Monitor $StatusMonitorID auf ".($state?"Ein":"Aus"),"\n";
                                if ($state) monitorUpdate();
                                }                                
                            if  (isset($MonitorModeConfig["SwitchName"])) 
                                {
                                $nameSwitch=$MonitorModeConfig["SwitchName"];
                                $ergebnisTyp=$this->getIdByName($nameSwitch);                                
                                //echo "Autosteuerung Befehl MONITOR: Switch Befehl gesetzt auf ".$result["NAME"]."   ".json_encode($ergebnisTyp)."\n";    
                                SetValue($SchalterMonitorID,$state);            // Schalter mit dem Wert mitziehen, sonst macht es keinen Sinn
                                if ($state<>GetValue($StatusMonitorID))
                                    {
                                    echo "Änderung Status Monitor $StatusMonitorID auf ".($state?"Ein":"Aus")."\n";
                                    $this->log->LogMessage('Änderung Status Monitor auf '.($state?"Ein":"Aus"));
                                    $this->log->LogNachrichten('Änderung Status Monitor auf '.($state?"Ein":"Aus"));                    
                                    SetValue($StatusMonitorID,$state);              // sollte auch den Änderungsdienst zum Zuletzt Wert machen
                                    /* den Monitor ein oder ausschalten */
                                    $this->switchByTypeModule($ergebnisTyp,$state, false);         // true für Debug, den IPS_HeatSwitch ansteuern, egal ob Gruppe oder etwas anderes
                                    $changesDetected=true;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

    /* Autosteuerung::statusAnwesenheitSimulation
     * Konfiguration der Anwesenheitsliste als text ausgeben
     *
     */
    public function statusAnwesenheitSimulation($html=false)
        {
        $text=""; 
        if ($html) $cr="<br>";
        else $cr="\n"; 
    	$text .= "Eingestellte Anwesenheitssimulation:".$cr.$cr;
        $scenes=Autosteuerung_GetScenes();    
    	foreach($scenes as $scene)
	    	{
		    if (isset($scene["TYPE"]))
			    {
    			if ( strtoupper($scene["TYPE"]) == "AWS" )   /* nur die Events bearbeiten, die der Anwesenheitssimulation zugeordnet sind */
	    			{		
		    		$text .= "  Anwesenheitssimulation Szene : ".$scene["NAME"].$cr;
			    	}
    			else
	    			{		
		    		$text .= "  Timer Szene : ".$scene["NAME"].$cr;
			    	}
    			}
	    	$switch = $this->timeright($scene);	
		    $text .= "      Schaltet jetzt : ".($switch ? "Ja":"Nein").$cr;
    		/* Kennt nur zwei Zeiten, sollte auch für mehrere Zeiten getrennt durch , funktionieren, gerade from, ungerader Index to */	
	    	$actualTimes = $this->switchingTimes($scene);
		    //echo "Evaluierte Schaltzeiten:\n";	
    		//print_r($actualTimes);
	    	for ($sindex=0;($sindex <sizeof($actualTimes));$sindex++)
		    	{
			    //echo "   Schaltzeit ".$sindex."\n";
    			$actualTimeStart = explode(":",$actualTimes[$sindex][0]);
	    		$actualTimeStartHour = $actualTimeStart[0];
		    	$actualTimeStartMinute = $actualTimeStart[1];
			    $actualTimeStop = explode(":",$actualTimes[$sindex][1]);
    			$actualTimeStopHour = $actualTimeStop[0];
	    		$actualTimeStopMinute = $actualTimeStop[1];
		    	$text .= "      Schaltzeiten:".$actualTimeStartHour.":".$actualTimeStartMinute." bis ".$actualTimeStopHour.":".$actualTimeStopMinute."\n";
			    $timeStart = mktime($actualTimeStartHour,$actualTimeStartMinute);
    			$timeStop = mktime($actualTimeStopHour,$actualTimeStopMinute);
	    		}
		    $now = time();
    		//include(IPS_GetKernelDir()."scripts/IPSLibrary/app/modules/IPSLight/IPSLight.inc.php");
	    	if (isset($scene["EVENT_IPSLIGHT"]))
		    	{
			    $text .= "      Objekt : ".$scene["EVENT_IPSLIGHT"].$cr;
    			//IPSLight_SetGroupByName($scene["EVENT_IPSLIGHT_GRP"], false);
             	}
             else
                {
          		if (isset($scene["EVENT_IPSLIGHT_GRP"]))
          	   		{
	          		$text .= "      Objektgruppe : ".$scene["EVENT_IPSLIGHT_GRP"].$cr;
   	      	    	//IPSLight_SetGroupByName($scene["EVENT_IPSLIGHT_GRP"], false);
      	   		    }	
    			}
        	}
        return ($text);        
        }

    /*Autosteuerung::getScenes
     *
     * Liest die AWS/TIMER Konfiguration aus, filtert auf die AWS Events, oder Eingabe
     */
    public function getScenes($filter="AWS")
        {
        $result=array();
        $scenes=Autosteuerung_GetScenes();    
	    foreach($scenes as $scene)
		    {
    		if (isset($scene["TYPE"]))
	    		{
		    	if ( ($filter=="") || ($filter=="") || ( strtoupper($scene["TYPE"]) == $filter ) )   /* nur die Events bearbeiten, die der Anwesenheitssimulation zugeordnet sind */
			    	{		
        		    if (isset($scene["EVENT_IPSLIGHT"]))
		        	    {
           	      		$result[$scene["EVENT_IPSLIGHT"]]=$scene["EVENT_CHANCE"];
                     	}
                     else
                        {
              	    	if (isset($scene["EVENT_IPSLIGHT_GRP"]))
      	           	    	{
        	      		    $result[$scene["EVENT_IPSLIGHT_GRP"]]=$scene["EVENT_CHANCE"];
                  	   		}	
	    	        	}
                    }
                }
            }
        return($result);
        }

    public function getScenesById()
        {
        $result=array();
        $scenes=Autosteuerung_GetScenes();    
    	foreach($scenes as $Id => $scene)
	    	{
		    if (isset($scene["TYPE"]))
			    {
    			//if ( strtoupper($scene["TYPE"]) == "AWS" )   /* nur die Events bearbeiten, die der Anwesenheitssimulation zugeordnet sind */
	    			{		
            		if (isset($scene["EVENT_IPSLIGHT"]))
		            	{
       	      	    	$result[$Id]=$scene["EVENT_CHANCE"];
                 	    }
                     else
                        {
                  		if (isset($scene["EVENT_IPSLIGHT_GRP"]))
      	               		{
        	          		$result[$Id]=$scene["EVENT_CHANCE"];
              	   	    	}	
    		        	}
                    }
                }
            }
        return($result);
        }    

    public function getChancesById($Id)
        {
        $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
	    $moduleManager = new IPSModuleManager('OperationCenter',$repository);
    	$CategoryIdDataOC = $moduleManager->GetModuleCategoryID('data');
        $CategoryId_TimerSimulation    	= IPS_GetCategoryIDByName('TimerSimulation',$CategoryIdDataOC);
    
        $result=false;
        $scenes=Autosteuerung_GetScenes();    
    	if (isset($scenes[$Id]["TYPE"]))
			{
			//if ( strtoupper($scene["TYPE"]) == "AWS" )   /* nur die Events bearbeiten, die der Anwesenheitssimulation zugeordnet sind */
				{		
        		if (isset($scenes[$Id]["EVENT_IPSLIGHT"]))
		        	{
       	      		$result=$scenes[$Id]["EVENT_CHANCE"];
                 	}
                 else
                    {
              		if (isset($scenes[$Id]["EVENT_IPSLIGHT_GRP"]))
      	           		{
        	      		$result=$scenes[$Id]["EVENT_CHANCE"];
              	   		}	
		        	}
                }
            }
        return($result);
        }

	/* Autosteuerung::setNewValue
	 * Vorwert (Float) erfassen und in der Category Stromheizung speichern, 
     * eingesetzt bei Heizung um zB zu erkennen Temperatur gestiegen, gesunken, etc.
	 * wird bei jeder Änderung zB von Ventilator2 aufgerufen und der Wert wird in OLDSTATUS gespeichert
     * 
     * Übergabe variableID  OID
     *          value      neuer Wert
     *          category   Category in der die Werte zum Vergleichen gespeichert werden sollen
	 *
	 * wenn die variableID gültig ist erfolgt in der entsprechenden Kategorie data.modules.Autosteuerung.Ansteuerung.Stromheizung (default) ein Eintrag mit
	 * dem selben Variablennamen machen (plus Parentname) und daraus den Vorwert ableiten
	 *
	 */
	public function setNewValue($variableID,$value, $category=0)
		{
        if ($category === 0) $category=$this->CategoryId_Stromheizung;
		if ($category !== false)
			{
			if ( !(IPS_ObjectExists($variableID)) ) 
				{
				echo "Variable ID : ".$variableID." existiert nicht.\n";
				return($value);
				}
			else
				{	 
				//echo "Stromheizung Speicherort OID : ".$category." (".IPS_GetName(IPS_GetParent($category))."/".IPS_GetName($category).")  Variable OID : ".$variableID." (".IPS_GetName(IPS_GetParent($variableID))."/".IPS_GetName($variableID).")\n";
				$typ=IPS_GetVariable($variableID)["VariableType"];
                $profil=IPS_GetVariable($variableID)["VariableProfile"];
				// CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                $mirrorVariableID=CreateVariableByName($category,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID)), $typ, $profil);
				//echo "Spiegelvariable ist auf OID : ".$mirrorVariableID."   ".IPS_GetName($mirrorVariableID)."/".IPS_GetName(IPS_GetParent($mirrorVariableID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($mirrorVariableID)))."   alter Wert ist : ".GetValue($mirrorVariableID)."\n";
				$oldValue=GetValue($mirrorVariableID);
				SetValue($mirrorVariableID,$value);
				return($oldValue);
				}
			}
		else return ($value);	
		}


	public function getOldValue($variableID, $category=0,$debug=false)
		{
        if ($category === 0) $category=$this->CategoryId_Stromheizung;
		if ($category !== false)
			{
			if ( !(IPS_ObjectExists($variableID)) ) 
				{
				echo "Variable ID : ".$variableID." existiert nicht.\n";
				return(false);
				}
			else
				{	 
				if ($debug) echo "Stromheizung Speicherort OID : ".$category." (".IPS_GetName(IPS_GetParent($category))."/".IPS_GetName($category).")  Variable OID : ".$variableID." (".IPS_GetName(IPS_GetParent($variableID))."/".IPS_GetName($variableID).")\n";
				$typ=IPS_GetVariable($variableID)["VariableType"];
                $profil=IPS_GetVariable($variableID)["VariableProfile"];
                // CreateVariable ($Name, $Type ( 0 Boolean, 1 Integer 2 Float, 3 String) , $ParentId, $Position=0, $Profile="", $Action=null, $ValueDefault='', $Icon='') 
				// CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                $mirrorVariableID=CreateVariableByName($category,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID)), $typ, $profil);
				if ($debug) echo "Spiegelvariable ist auf OID : ".$mirrorVariableID."   ".IPS_GetName($mirrorVariableID)."/".IPS_GetName(IPS_GetParent($mirrorVariableID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($mirrorVariableID)))."   alter Wert ist : ".GetValue($mirrorVariableID)."\n";
				$oldValue=GetValue($mirrorVariableID);
				return($oldValue);
				}
			}
		else return ($value);	
		}

	/***************************************
	 * Autosteuerung::setNewValueDim
	 * Spezialfunktion für Ansteuerung des Dimmers, bei Angabe von Change herausfinden ob wir ADD oder SUB machen sollen
     * der alte Wert wird abgefragt und herausgefunden wie lange die Änderung zurücklag
     *      $variableID             die Stromheizung Variable zb Arbeitszimmerlampe#Level
     * 
     * Unterschiedliche Implementierung bei den Tastern:
     *     Homematic mit INSTALL_TEST , Update relativ langsam alle 1-2 Sekunden
     *     HomematicIP mit zb PRESS_LONG, Update 
	 *
     * Abspeicherung der Hilfsvariablen als sdritten Parameter angeben, sonst Program.IPSLibrary.data.modules.Autosteuerung.Ansteuerung.Stromheizung
     * Es wird für jeden Button angelegt, Name entsteht aus VariableName _ VariableName Parent
     *      Arbeitszimmerlampe#Level_Switches                       der alte Wert oldValue
     *      Arbeitszimmerlampe#Level_Switches_direction
     *      Arbeitszimmerlampe#Level_Switches_hitrate
     *
     * rausfinden wann der letze Richtungswechsel war, Richtungswechsel erfolgt immer wenn länger als 2 Sekunden her ist
     *
     * 
     * Werte bei 0 und 100 begrenzen
     *
	 ******************************************************************/

	public function setNewValueDim($variableID,$value, $category=0, $debug=false)
		{
        if ($category === 0) $category=$this->CategoryId_Stromheizung;
		if ($category !== false)
			{
			if ( !(IPS_ObjectExists($variableID)) ) 
				{
				echo "Variable ID : ".$variableID." existiert nicht.\n";
				return($value);
				}
			else
				{	 
				//echo "Stromheizung Speicherort OID : ".$category." (".IPS_GetName(IPS_GetParent($category))."/".IPS_GetName($category).")  Variable OID : ".$variableID." (".IPS_GetName(IPS_GetParent($variableID))."/".IPS_GetName($variableID).")\n";
				$varProps=IPS_GetVariable($variableID);
                $typ=$varProps["VariableType"];
                $profil=$varProps["VariableProfile"];
                //$noChange=time()-$varProps["VariableChanged"];
                //$noUpdate=time()-$varProps["VariableUpdated"];
				// CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                $mirrorVariableID       = CreateVariableByName($category,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID)), $typ, $profil);
                $directionAddVariableID = CreateVariableByName($category,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID))."_direction", 0);  // Boolean true ad false sub
                $hitRateVariableID      = CreateVariableByName($category,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID))."_hitrate", 0);  // Boolean true ad false sub
                $result=array();
				$result["oldValue"]=GetValue($mirrorVariableID);
				$varDir=IPS_GetVariable($directionAddVariableID);           // letzter Richtungswechsel war
                $noChange=time()-$varDir["VariableChanged"];
                $noUpdate=time()-$varDir["VariableUpdated"];
                $result["noChange"]=$noChange;
                $result["noUpdate"]=$noUpdate;
                $direction=GetValue($directionAddVariableID);
                $hitrate=GetValue($hitRateVariableID)+1;
				if ($debug) echo "Spiegelvariable ist auf OID : ".$mirrorVariableID."   ".IPS_GetName($mirrorVariableID)."/".IPS_GetName(IPS_GetParent($mirrorVariableID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($mirrorVariableID)))."   alter Wert ist : ".GetValue($mirrorVariableID)." Direction steht auf ".(GetValue($directionAddVariableID)?"ADD":"TRUE")." Nochange $noChange Sekunden. Hitrate $hitrate.\n";
                if ($noUpdate>2) 
                    {
                    $hitrate=0;
                    $direction=(!$direction);
                    }
                Setvalue($directionAddVariableID,$direction);                   // Update wird gemessen da sich Richtung ja nicht ändert
                Setvalue($hitRateVariableID,$hitrate);
                $result["hitRate"]=$hitrate;
                if ($direction) $newValue=$result["oldValue"]+$value;
                else $newValue=$result["oldValue"]-$value;
                $result["direction"]=$direction;
                if ($newValue>100) $newValue=100;
                if ($newValue<0) $newValue=0;
				SetValue($mirrorVariableID,$newValue);
                $result["newValue"]=$newValue;
				return($result);
				}
			}
		else return ($value);	
		}

	/* Autosteuerung::setNewValueIfDif
     *
	 * Vorwert erfassen und speichern wenn Änderung groesser $dif ist
	 *
	 * in der entsprechenden Kategorie data.modules.Autosteuerung.Ansteuerung.Stromheizung einen Eintrag mit
	 * dem selben Variablennamen machen (plus Parentname plus dif)  und daraus den Vorwert ableiten
	 *
	 ******************************************************************/

	public function setNewValueIfDif($variableID,$value,$dif,$debug=false)
		{
		if ($this->CategoryId_Stromheizung !== false)
			{
			if ( !(IPS_ObjectExists($variableID)) ) 
				{
				echo "Variable ID : ".$variableID." existiert nicht.\n";
				return($value);
				}
			else
				{	 
				if ($debug) echo "Stromheizung Speicherort OID : ".$this->CategoryId_Stromheizung." (".IPS_GetName(IPS_GetParent($this->CategoryId_Stromheizung))."/".IPS_GetName($this->CategoryId_Stromheizung).")  Variable OID : ".$variableID." (".IPS_GetName(IPS_GetParent($variableID))."/".IPS_GetName($variableID).")\n";
				$typ=IPS_GetVariable($variableID)["VariableType"];
                $profil=IPS_GetVariable($variableID)["VariableProfile"];
				// CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                $mirrorVariableID=CreateVariableByName($this->CategoryId_Stromheizung,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID))."_Dif", $typ, $profil);
				if ($debug) echo "Spiegelvariable ist auf OID : ".$mirrorVariableID."   ".IPS_GetName($mirrorVariableID)."/".IPS_GetName(IPS_GetParent($mirrorVariableID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($mirrorVariableID))).
						"   alter Wert ist : ".GetValue($mirrorVariableID)."\n";
				$oldValue=GetValue($mirrorVariableID);
				if (abs($oldValue-$value)>=$dif) SetValue($mirrorVariableID,$value);
				return($oldValue);
				}
			}
		else return ($value);	
		}

	/* Autosteuerung::setNewStatus
     *
	 * Vorwert (Boolean) des Triggers erfassen und in der Category data::modules::Autosteuerung::Status speichern, 
     * eingesetzt bei Status und StatusParallel um zB zu erkennen wie sich der Status des Triggers geändert hat on->off, off->on, just bounce, or only update on->on etc.
	 * wird bei jeder Änderung aufgerufen
     *
     * vergleiche auch Funktion setNewValue
	 *
	 * in der entsprechenden Kategorie data.modules.Autosteuerung.Status einen Eintrag mit
	 * dem selben Variablennamen machen (plus Parentname) und daraus den Vorwert ableiten
     *
     * bislang wurde nur abhängig vom aktuellen  Statuswert geschaltet    on:true, off:none
	 *
	 ******************************************************************/

	public function setNewStatus($variableID,$value, $category=0,$debug=false)
		{
        if ($category === 0) $category=$this->CategoryId_Status;            
		if ($category !== false)
			{
			if ( !(IPS_ObjectExists($variableID)) ) 
				{
				echo "Variable ID : ".$variableID." existiert nicht.\n";
				return($value);
				}
			else
				{
                if ($debug)
                    {	 
                    echo "      setNewStatus: Status Speicherort OID : ".$category." (";
                    echo IPS_GetName(IPS_GetParent($category))."/".IPS_GetName($category).")   ";
                    echo "Variable OID : ".$variableID." (".IPS_GetName(IPS_GetParent($variableID))."/".IPS_GetName($variableID).")\n";
                    }
				$typ=IPS_GetVariable($variableID)["VariableType"];
                $profil=IPS_GetVariable($variableID)["VariableProfile"];
				// CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                $mirrorVariableID=CreateVariableByName($category,IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID)), $typ, $profil);
				if ($debug) echo "      setNewStatus: Spiegelvariable ist auf OID : ".$mirrorVariableID."   ".IPS_GetName($mirrorVariableID)."/".IPS_GetName(IPS_GetParent($mirrorVariableID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($mirrorVariableID)))."   alter Wert ist : ".GetValue($mirrorVariableID)." neuer Wert ist : $value \n";
				$oldValue=GetValue($mirrorVariableID);
				if ($value != $oldValue) SetValue($mirrorVariableID,$value);
				return($oldValue);
				}
			}
		else return ($value);	
		}

	/* Autosteuerung::setNewStatusBounce
     *
	 * Ermittlung zeitlicher Abstand zur letzen Änderung, wenn groesser $bounce ist wird true rückgemeldet
     *
     * Änderungen nur abspeichern wenn zeitlich lang genug vom letztem Speicherdatum entfernt sind, Wert ist eigentlich völlig egal, es wird das Speicherdatum der Variable genommen
     * Routine wird nur bei Änderungen von 0 auf 1 oder von 1 auf 0 aufgerufen  Befehl   ON:true oder OFF:true
	 *
	 * in der entsprechenden Kategorie data.modules.Autosteuerung.Status einen Eintrag mit
	 * dem selben Variablennamen machen (plus Parentname plus dif)  und daraus den Zeitabstand zum letztem Schreiben ableiten
     *
     * Parameter:
     *  variable    die ID 
     *
     * Zusatzparameter:
	 *
	 ******************************************************************/

	public function setNewStatusBounce($variableID,$value,$dif,$update=false,$token=false,$category=0,$debug=false)
		{
        $bounce=false;      /* default Rückmeldewert ist kein Bounce */
        if ($token===false) $token=IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID));
        if ($category === 0) $category=$this->CategoryId_Status; 
		if ($category !== false)
			{
			if ( !(IPS_ObjectExists($variableID)) ) 
				{
				echo "Variable ID : ".$variableID." existiert nicht.\n";
				return($bounce);
				}
			else
				{	 
                if ($update) 
                    {   
                    if ($debug) echo "Bounce Speicherort OID : ".$category." (".IPS_GetName(IPS_GetParent($category))."/".IPS_GetName($category).")  Variable OID : ".$variableID." (".IPS_GetName(IPS_GetParent($variableID))."/".IPS_GetName($variableID).")\n";
                    $typ=IPS_GetVariable($variableID)["VariableType"];
                    $profil=IPS_GetVariable($variableID)["VariableProfile"];
    				// CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
                    $mirrorVariableID=CreateVariableByName($category,$token."_Dif", $typ, $profil);
                    $bounceVariableID=CreateVariableByName($category,$token."_Bounce", 0);      // Boolean bounce true oder false
                    $timeOfUpdateID=CreateVariableByName($category,$token."_TimeStamp", 1);      // Time since first call
                    if ($debug) echo "Spiegelvariable ist auf OID : ".$mirrorVariableID."   ".IPS_GetName($mirrorVariableID)."/".IPS_GetName(IPS_GetParent($mirrorVariableID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($mirrorVariableID))).
                            "   alter Wert ist : ".GetValue($mirrorVariableID)."\n";
                    if ($dif>10)
                        {
                        $timeSinceUpdate=exectime(GetValue($timeOfUpdateID),"ms");
                        if ($timeSinceUpdate>=$dif) SetValue($timeOfUpdateID,startexec("ms"));
                        else $bounce=true;
                        if ($debug) echo "Time since Update $timeSinceUpdate ms.\n";
                        }
                    else
                        {
                        $timeOfChange=IPS_GetVariable($mirrorVariableID)["VariableUpdated"];
                        $timeSinceChange=time()-$timeOfChange;
                        if ($timeSinceChange>=$dif) SetValue($mirrorVariableID,$value);
                        else $bounce=true;
                        if ($debug) echo "Time of change ".date("d.m.Y H:i:s", $timeOfChange)." Time since change $timeSinceChange Sekunden.\n";
                        }                    
                    //IPSLogger_Inf(__file__, 'Autosteuerung, setNewStatusBounce : time since Change is '.$timeSinceChange.' Bounce Status is '.($bounce?"Yes":"No") );	
                    SetValue($bounceVariableID,$bounce);				
                    }
                else
                    {       
                    /* seltsame Funktion, wird benötigt wenn mehrmals bounce in einem Befehl abgefragt wird. daher beim zweiten Mal nur mehr den  Status abfragen, statt nocheinmal evaluieren
                     */
                    $bounceVariableID=@IPS_GetVariableIDByName(IPS_GetName($variableID)."_".IPS_GetName(IPS_GetParent($variableID))."_Bounce", $category);
                    if ($bounceVariableID) $bounce=GetValue($bounceVariableID);				
                    }
				}
			}
		
        return ($bounce);	
		}

	/** Autosteuerung::trimCommand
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

    /** Autosteuerung::explode_ignoring_quotes
     *
     */
    function explode_ignoring_quotes(string $delimiter, string $input, string $quote = '"', string $escape = '\\'): array
        {
        $out = [];
        $buf = '';
        $inQuote = false;

        $len = strlen($input);
        $dlen = strlen($delimiter);

        for ($i = 0; $i < $len; $i++) {
            $ch = $input[$i];

            // Handle escaped quote: \" (or escaped escape \\)
            if ($ch === $escape && $i + 1 < $len) {
                $buf .= $ch . $input[$i + 1];
                $i++;
                continue;
            }

            // Toggle quoting
            if ($ch === $quote) {
                $inQuote = !$inQuote;
                $buf .= $ch;
                continue;
            }

            // If not in quotes and delimiter matches here -> split
            if (!$inQuote && $dlen > 0 && substr($input, $i, $dlen) === $delimiter) {
                $out[] = $buf;
                $buf = '';
                $i += $dlen - 1;
                continue;
            }

            $buf .= $ch;
            }

        $out[] = $buf;
        return $out;
        }


	/* Autosteuerung::ParseCommand
	 * hier wird der Befehl in die Einzelbefehle zerlegt, und Kurzbefehle in die Langform gebracht
	 * unterschiedliche Bearbeitung für Ventilator, Anwesenheit und alle anderen
	 *
	 * Es gibt folgende Befehle die extrahiert werden:
	 *  NAME, SPEAK, LOG, OFF, ON, OFF_MASK, ON_MASK, COND, DELAY
	 *  NAME, SETPOINT, THRESHOLD, MODE
	 *
	 * Kurzbefehle:
	 *  1 Parameter:   "NAME"
	 *  2 Parameter    "NAME" "STATUS"
	 *  3 Parameter:   "NAME" "STATUS" "DELAY"
	 *
	 * Es folgen der Reihe nach die Befehle, möglichst gleich für alle verschiedenen Varianten
	 *		ParseCommand()
	 * 	mehrmals EvaluateCommand() (in einem Config-String sind mehrere Kommandos (separiert durch ;), die aus einzelnen Befehlen (separiert durch ,)zusammengesetzt sind)
	 *      ExecuteCommand() mit switch() liefert als Ergebnis die Parameter für Dim und Delay.
	 *......Abarbeitung von Delay Befehl
	 *
     * als erstes in einzelne Befehlsketten zerlegen, getrennt mit ;
     *
	 */
	public function ParseCommand($params,$status=false,$simulate=false,$debug=false)
		{
		/************************** 
		 *
		 * keine Befehlsevaluierung, nur Festlegung des Rahmengerüsts und Vereinheitlichung der Abkürzer
         * danach kommt erst EvaluateCommand
		 *
		 * Abkürzer unterschiedlich behandeln für: Ventilator(HeatControl, Heizung), Anwesenheit und alle anderen 
		 * 
		 * Befehlsgruppe zerlegen zB von params : [0] OnChange [1] Status [2] name:Stiegenlicht,speak:Stiegenlicht
		 * aus [2] name:Stiegenlicht,speak:Stiegenlicht wird
		 *          [0] name:Stiegenlicht [1] speak:Stiegenlicht
		 *
		 * Kommandos getrennt mit ; Kommandos enthalten Befehle, damit können mehrere Befehle nacheinander abgearbeitet werden
		 * Befehle getrennt mit , und erweitert um Parameter mit :
		 * Parameter mit : enthalten Befehl:Parameter
		 *
		 * im uebergeordneten Element steht der Befehl der aber als Unterobjekt im array wiederholt wird, 
		 *
		 * Beispiele:   			
		 *   als String    		"OnUpdate","Status","WohnzimmerKugellampe,toggle"
		 *  nach parse:       	["SOURCE","OnUpdate",0],["NAME","WohnzimmerKugellampe"],["OFF","toggle"]
		 *  nach evaluate:		SWITCH":true,"STATUS":0,"SOURCE":"ONUPDATE","NAME":"WohnzimmerKugellampe","VALUE":false,"OFF":"TRUE"
		 *
		 *  als String		 		"OnUpdate","Status","if:WohnzimmerKugellampe,speak:Lampe ein;ifnot:WohnzimmerKugellampe,speak:Lampe aus"
		 *  nach parse:			1:["SOURCE","OnUpdate",1],["IF","WohnzimmerKugellampe"],["SPEAK","Wohnzimmer Kugel Lampe ein"],["ON","true"]2:[....]  
		 *   nach evaluate: 		1: {"SWITCH":false,"STATUS":1,"SOURCE":"ONUPDATE","COND":"WOHNZIMMERKUGELLAMPE","SPEAK":"Lampe ein","ON":"TRUE"},
		 *								2: {"SWITCH":true ,"STATUS":1,"SOURCE":"ONUPDATE","COND":"WOHNZIMMERKUGELLAMPE","SPEAK":"Lampe aus","ON":"TRUE"}}
		 *
		 *  als String
		 *
		 * aus params[0..2] wird dann params[2] zerlegt in commands[0..n] und jedes command in Befehl und Parameter, getrennt durch : 
		 * hintereinander abgespeichert in parges[Kommando][Eintrag][Befehl] und danach [Parameter] 
		 *
		 *
		 */
		$parges=array();
		//$this->log->LogMessage("ParseParameter.");
		$params2=$this->trimCommand($params[2]);
		//$commands = explode(';', $params2);
        $commands = $this->explode_ignoring_quotes(';',$params2,'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
        //print_r($commands);
		$Kommando=0;
		if ($debug) echo "   ParseCommand Gesamter Befehl : ".$params2."\n";
		foreach ($commands as $command)
			{
			$Kommando++;
			$command=trim($command);		// Leerzeichen am Anfang und Ende des Kommandos entfernen
			//$moduleParams2 = explode(',', $command);
            $moduleParams2 = $this->explode_ignoring_quotes(',',$command,'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
            //print_R($moduleParams2);     // escape character " erkannt
			$count=count($moduleParams2);
			$Eintrag=$count;
			$switch=false;		// marker wenn kein ON oder OFF Befehl gesetzt wurde
			if ($debug) echo "        Kommando ".$Kommando." : Anzahl ".$count." Parameter erkannt in \"".$command."\" \n";

			switch (strtoupper($params[1]))
				{
				case "VENTILATOR":
				case "HEATCONTROL":
				case "HEIZUNG": 
					//echo "Es geht um Ventilatoren \n"; 
					// Dieser Befehl muss erkannt werden "Ventilator,25,true,24,false"
					switch ($count)
						{
						case "10":
						case "9":
						case "8":
						case "7":
						case "6": 
						case "5": /* wenn Anzahl Parameter groesser 4 ist, gibt es keine Sonderlocken, einfach einlesen */
							$i=4;
							while ($i<count($moduleParams2))
								{
								//$params_more = explode(":",$moduleParams2[$i]);
                                $params_more = $this->explode_ignoring_quotes(':',$moduleParams2[$i],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
								if (count($params_more)>1)
									{
									$parges[$Kommando][$Eintrag]=self::parseParameter($params_more);
									$Eintrag--;
									}
								$i++;
								}					
						case "4":
							$i=3;
							//$params_more = explode(":",$moduleParams2[$i]);
                            $params_more = $this->explode_ignoring_quotes(':',$moduleParams2[$i],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
							if (count($params_more)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_more);
								$Eintrag--;						
								}
							else
								{
								$parges[$Kommando][$Eintrag][]="MODE";								
								$parges[$Kommando][$Eintrag][]=$params_more[0];
								$Eintrag--;								
								}
							$i--;								
						case "3":
							//$params_three = explode(":",$moduleParams2[2]);
                            $params_three = $this->explode_ignoring_quotes(':',$moduleParams2[2],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
							if (count($params_three)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_three);
								$Eintrag--;						
								}
							else
								{
								$parges[$Kommando][$Eintrag][]="THRESHOLD";								
								$parges[$Kommando][$Eintrag][]=$params_three[0];
								$Eintrag--;					
								}
						case "2":
							//$params_two = explode(":",$moduleParams2[1]);
                            $params_two = $this->explode_ignoring_quotes(':',$moduleParams2[1],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
							if (count($params_two)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_two);
								$Eintrag--;							
								}
							else
								{
								$parges[$Kommando][$Eintrag][]="SETPOINT";								
								$parges[$Kommando][$Eintrag][]=$params_two[0];
								$Eintrag--;								
								}
						case "1":			/* Name */
							//$params_one = explode(":",$moduleParams2[0]);
                            $params_one = $this->explode_ignoring_quotes(':',$moduleParams2[0],'"','\\');
							if (count($params_one)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_one);
								$Eintrag--;							
								}
							else
								{
								/* hier sollte eigentlich immer "Ventilator" stehen */
								$parges[$Kommando][$Eintrag][]="NAME";
								$parges[$Kommando][$Eintrag][]=$params_one[0];
								$Eintrag--;								
								}
							break;
						default:
							echo "Anzahl Parameter falsch in Param2: ".count($moduleParams2)."\n";
							break;
						}
					break; 
				case "ANWESENHEIT":
                case "ALEXA":
					/* es gibt noch Sonderformen der Befehlsdarstellung, diese vorverarbeiten und damit standardisieren
					 *
					 * "Schaltername"
					 * "Schaltername,true"   "Schaltername,false"
					 * "Schaltername,true,20"
					 * "name:Schaltername,On:true,Off:false,Delay:20"
					 *
                     * Aufpassen mit leeren Befehlen, damit hier nicht ein leerer Name erkannt wird
					 */
					switch ($count)
						{
						case "10":
						case "9":
						case "8":
						case "7":						
						case "6":
						case "5":
						case "4":
							$i=3;
							while ($i<count($moduleParams2))
								{
								//$params_more = explode(":",$moduleParams2[$i]);
                                $params_more = $this->explode_ignoring_quotes(':',$moduleParams2[$i],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
								if (count($params_more)>1)
									{
									$parges[$Kommando][$Eintrag]=self::parseParameter($params_more);
									$Eintrag--;
									}
								$i++;
								}
						case "3":
							//$params_three = explode(":",$moduleParams2[2]);
                            $params_three = $this->explode_ignoring_quotes(':',$moduleParams2[2],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
							if (count($params_three)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_three);
								$Eintrag--;						
								}
							else
								{
								/* wenn drei Parameter gibt der dritte vor wann wieder abgeschaltet werden soll */
								$parges[$Kommando][$Eintrag][]="DELAY";
								$parges[$Kommando][$Eintrag][]=(integer)$params_three[0];
								$Eintrag--;								
								}
						case "2":
							//$params_two = explode(":",$moduleParams2[1]);
                            $params_two = $this->explode_ignoring_quotes(':',$moduleParams2[1],'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
							if (count($params_two)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_two);
								$Eintrag--;							
								}
							else
								{
								/* wenn zwei Parameter, gibt der zweite vor auf welchen Wert gesetzt werden soll */
								if ($status==false)
									{
									$parges[$Kommando][$Eintrag][]="OFF";
									$parges[$Kommando][$Eintrag][]=$params_two[0];
									}
								else	
									{
									$parges[$Kommando][$Eintrag][]="ON";
									$parges[$Kommando][$Eintrag][]=$params_two[0];
									}
								$switch=true;	
								$Eintrag--;								
								}
						case "1":
							//$params_one = explode(":",$moduleParams2[0]);
                            $params_one = $this->explode_ignoring_quotes(':',$moduleParams2[0],'"','\\');
							if (count($params_one)>1)
								{
								$result=self::parseParameter($params_one);
                                $oid=$this->parseName($result[0]);
								//print_r($result);
                                if ($oid !== false)
                                    {
									$parges[$Kommando][$Eintrag][]="OID";
									$parges[$Kommando][$Eintrag][]=$oid;
									if ( (strtoupper($result[1]) == "ON") || (strtoupper($result[1]) == "TRUE") )
										{
										$parges[$Kommando][$count+1][]="ON";
										$parges[$Kommando][$count+1][]="TRUE";
										}
									if ( (strtoupper($result[1]) == "OFF") || (strtoupper($result[1]) == "FALSE") )
										{
										$parges[$Kommando][$count+1][]="OFF";
										$parges[$Kommando][$count+1][]="FALSE";
										}
									}
								else
									{		
									$parges[$Kommando][$Eintrag]=$result;
									}
								//echo "Anwesend   ".$this->CategoryId_SchalterAnwesend."   Alarm : ".$this->CategoryId_SchalterAlarm."\n"; 	
								//print_r($parges[$Kommando]);	
								$Eintrag--;							
								}
							else
								{
								/* nur ein Parameter, muss der Name des Schalters/Gruppe sein, wenn der Name nach trim leer ist, ueberspringen */
                                $name=trim($params_one[0]);
                                if ($name != "")
                                    {
                                    $oid=$this->parseName(strtoupper($name));
                                    if ($oid !== false)
                                        {
									    $parges[$Kommando][$Eintrag][]="OID";
									    $parges[$Kommando][$Eintrag][]=$oid;
                                        }
                                    else 
                                        {
    								    $parges[$Kommando][$Eintrag][]="NAME";
	    							    $parges[$Kommando][$Eintrag][]=$name;
                                        }
		    						$Eintrag--;								
                                    }
								}
							break;
						default:
							echo "Anzahl Parameter falsch in Param2: ".count($moduleParams2)."\n";
							break;
						}
					break;	
				default:		/* ------------- Standardbefehlssatz ------------------------- */
					/* es gibt noch Sonderformen der Befehlsdarstellung, diese vorverarbeiten und damit standardisieren
					 *
					 * "Schaltername"
					 * "Schaltername,true"   "Schaltername,false"
					 * "Schaltername,true,20"
					 * "name:Schaltername,On:true,Off:false,Delay:20"
					 *
					 */
					switch ($count)
						{
						case "10":
						case "9":
						case "8":
						case "7":						
						case "6":
						case "5":
						case "4":
							$i=3;
							while ($i<count($moduleParams2))
								{
								//$params_more = explode(":",$moduleParams2[$i]);
                                $params_more = $this->explode_ignoring_quotes(':',$moduleParams2[$i],'"','\\');
								if (count($params_more)>1)
									{
									$parges[$Kommando][$Eintrag]=self::parseParameter($params_more);
									$Eintrag--;
									}
								$i++;
								}
						case "3":
							//$params_three = explode(":",$moduleParams2[2]);
                            $params_three = $this->explode_ignoring_quotes(':',$moduleParams2[2],'"','\\');
							if (count($params_three)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_three);
								$Eintrag--;						
								}
							else
								{
								/* wenn drei Parameter gibt der dritte vor wann wieder abgeschaltet werden soll */
								$parges[$Kommando][$Eintrag][]="DELAY";
								$parges[$Kommando][$Eintrag][]=(integer)$params_three[0];
								$Eintrag--;								
								}
						case "2":
							//$params_two = explode(":",$moduleParams2[1]);
                            $params_two = $this->explode_ignoring_quotes(':',$moduleParams2[1],'"','\\');
							if (count($params_two)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_two);
								$Eintrag--;							
								}
							else
								{
								/* wenn zwei Parameter, gibt der zweite vor auf welchen Wert gesetzt werden soll */
								if ($status==false)
									{
									$parges[$Kommando][$Eintrag][]="OFF";
									$parges[$Kommando][$Eintrag][]=$params_two[0];
									}
								else	
									{
									$parges[$Kommando][$Eintrag][]="ON";
									$parges[$Kommando][$Eintrag][]=$params_two[0];
									}
								$switch=true;	
								$Eintrag--;								
								}
						case "1":
							//$params_one = explode(":",$moduleParams2[0]);
                            $params_one = $this->explode_ignoring_quotes(':',$moduleParams2[0],'"','\\');
							if (count($params_one)>1)
								{
								$parges[$Kommando][$Eintrag]=self::parseParameter($params_one);
								$Eintrag--;							
								}
							else
								{
								/* nur ein Parameter, muss der Name des Schalters/Gruppe sein */
								if ( strlen($params_one[0]) > 0 )
									{
									$parges[$Kommando][$Eintrag][]="NAME";
									$parges[$Kommando][$Eintrag][]=$params_one[0];
									$Eintrag--;
									}
								else
									{
									echo "                >>>Länge Name ist ".strlen($params_one[0])." Kommando ".$Kommando." wird nicht angelegt.\n";
									//print_r($parges);
									}																		
								}
							break;
						default:
							echo "Anzahl Parameter falsch in Param2: ".count($moduleParams2)."\n";
							break;
						}
					break;	
				}
			if ( isset ($parges[$Kommando]) )
				{
				foreach ($parges[$Kommando] as $command)
					{
					//echo $command[0]."   ";
					if ($command[0]=="ON") 				{ $switch=true; }	
					if ($command[0]=="OFF") 			{ $switch=true; }
					if ($command[0]=="ON#COLOR") 		{ $switch=true; }
					if ($command[0]=="OFF#COLOR") 		{ $switch=true; }
					if ($command[0]=="ON#LEVEL") 		{ $switch=true; }
					if ($command[0]=="OFF#LEVEL") 		{ $switch=true; }
					}								
				/* default Schaltbefehl einfügen einmal herausnehmen, es wird nur geschaltet wenn definitiv gefordert 
				if ($switch == false )
					{
					$count++;
					if ($status==false)
						{
						$parges[$Kommando][$count][]="OFF";
						$parges[$Kommando][$count][]="false";	// wird im nächsten Schritt umgewandelt, hier wird eine Eingabe simuliert
						}
					else	
						{
						$parges[$Kommando][$count][]="ON";
						$parges[$Kommando][$count][]="true";	// wird im nächsten Schritt umgewandelt, hier wird eine Eingabe simuliert
						}
					}	*/				
				$parges[$Kommando][0][]="SOURCE";		/* Die Quelle des Befehls dokumentieren */
				$parges[$Kommando][0][]=$params[0];		/* OnUpdate oder OnChange  */
				$parges[$Kommando][0][]=$status;			/* der aktuelle Wert des auslösenden Objektes, default false */
				ksort($parges[$Kommando]);
				}
			}		/* foreach alle Strichpunkt Befehle durchgehen. Leere Befehle werden uebersprungen */
			
		/* parges in richtige Reihenfolge bringen , NAME muss an den Anfang, es können auch Sortierinfos an den Anfang gepackt werden */
		if ($simulate && $debug) 
			{
			echo "       >>Ergebnisse : ".json_encode($parges)."\n\n";
			//print_r($parges);
			}			
		return($parges);
		}

	/* Autosteuerung::parseName
	 * Wenn der Name der IPSLight Variablen keine IPS Light Variable aber vielleicht ein vordefinierter Wert ist, die OID der bekannten Variable zurückmelden
	 */		
	private function parseName($name)
		{
        switch ($name)
            {
            case "ALARM":    
				$oid=$this->CategoryId_SchalterAlarm;
                break;
            case "ANWESEND":    
				$oid=$this->CategoryId_SchalterAnwesend;
                break;
            default:
                $oid=false;
                break;    
            }			
        return ($oid);
        }

	/* Autosteuerung::parseParameter
	 * ersten teil des Arrays als Befehl erkenn, auf Grossbuchtaben wandeln, und das ganze array nochmals darunter speichern
	 * Erweitert das übergebene Array.
	 * bei size 1 nix machen, bei size 2, 4 oder groesser nur den ersten parameter mit trim/strtoupper bearbeiten
	 * bei size 3 den ersten und zweiten parameter mit trim/strtoupper bearbeiten
     *
	 */
		
	private function parseParameter($params,$result=array())
		{
		$size=count($params);
        $i=0;
		//echo "parseParameter: parse $size params :\n"; 
        //print_r($params);
        if ($size==3)
            {
			$result[]=trim(strtoupper($params[$i++]));
			$result[]=trim(strtoupper($params[$i++]));
            $result[]=$params[$i++];
            }
		elseif ( $size > 1 )
			{
			while ($i < $size )
				{ 
				$result[]=trim(strtoupper($params[$i++]));
				if ($i < $size) $result[]=$params[$i++];
				}
			}
        //print_r($result);
		return($result);
		}

	/* Autosteuerung::parseValue
	 * Wert nicht bekannt, true, false und toggle wurden bereits ausselektiert, entweder ein farbezeichnung oder eine Zahl, 
	 * abhängig ob Level oder Color angegeben wurde handelt es sich wahrscheinlich um eine hex beziehungsweise dez Zahl 
	 *
	 */
	private function parseValue($input,$result=array())
		{
		$extcolor=false;
		if (isset ($result["NAME_EXT"]) == true)
			{
			if ( $result["NAME_EXT"] == "#COLOR" )
				{
				$extcolor=true;
				//$result=self::getColor($input);
				$result=$this->getColor($input);
				if ($result==false)
					{
					/* Color ist eine Hex Zahl */
					$value=hexdec($input);
					}
				else
					{
					//$value=($result["red"]*128+$result["green"])*128+$result["blue"];
					$value=($result["red"]*256+$result["green"])*256+$result["blue"];		// richtig multipliziert, shift 8 Bits
					}	
				//echo "Hexdec Umwandlung : ".$value."   ".dechex($value)."\n";
				}
			}	
		if ($extcolor == false)
			{
			$value=(integer)$input;
			}	
		return($value);
		}

	/* Autosteuerung::findSimilar
     *
     *
     */
	function findSimilar($befehl, $echos=false, $debug=false)
        {
        $modulhandling = new ModuleHandling();		// true bedeutet mit Debug, für EchoControl Loadspeaker Ausgabe verwendet
        $resultInt=0; $result=array();
        if ($echos===false) $echos=$modulhandling->getInstances('EchoRemote');
        if ($debug) echo "findSimilar, Befehl LOUDSPEAKER, check ob ".$befehl." im Amazon Echo Loudspeaker Array von ".json_encode($echos)." ist.\n";
        if (is_numeric($befehl)) 
            {
            $resultFloat=(float)$befehl;
            $resultInt=(integer)$resultFloat;   
            if ($debug) echo "Auswertung: es ist eine Zahl $resultFloat .\n";
            if ( ($resultInt) > 0) 
                {
                if ($debug) echo "Auswertung: es ist eine OID. Name: ".IPS_GetName($resultInt)."\n";
                }
            if (in_array($resultInt,$echos)) 
                {
                if ($debug) echo "      -> JA\n";
                $result["equal"][]=$resultInt;    
                }
            }
        else
            {
            if ($debug) 
                {
                echo "keine Zahl angegeben, es ist ein Name, korrektes Match möglich ?\n";
                echo "     es gibt folgende Echos:\n";
                }
            foreach ($echos as $echo) 
                {
                $echoName=IPS_GetName($echo);
                if ($debug) echo "        $echo ($echoName)\n";
                if ($befehl == $echoName)   
                    {
                    if ($debug) echo "                    --> tata, gefunden.\n";
                    $result["similar"][]=$echo;
                    }
                $pos = strstr($echoName,$befehl);
                if ($pos !== false) 
                    {
                    if ($debug) echo "      ähnlichen Eintrag gefunden, $befehl ist in $echoName auf Position $pos.\n";
                    $result["inbetween"][]=$echo;
                    }
                $pos = stristr($echoName,$befehl);
                if ($pos !== false) 
                    {
                    if ($debug) echo "      ähnlichen Eintrag gefunden, $befehl ist in $echoName auf Position $pos.\n";
                    $result["inBetWEEN"][]=$echo;
                    }
                }
            if ($debug) echo "\n";    
            }
        /* Auswertung */
        if ( (isset($result["equal"])) && (sizeof($result["equal"])==1) ) $result["result"]=$result["equal"][0];
        elseif ( (isset($result["similar"])) && (sizeof($result["similar"])==1) ) $result["result"]=$result["similar"][0];
        elseif ( (isset($result["inbetween"])) && (sizeof($result["inbetween"])==1) ) $result["result"]=$result["inbetween"][0];
        elseif ( (isset($result["inBetWEEN"])) && (sizeof($result["inBetWEEN"])==1) ) $result["result"]=$result["inBetWEEN"][0];
        else 
            {
            if ( ( (isset($result["inbetween"])) && (sizeof($result["inbetween"])>1) ) || ( (isset($result["inBetWEEN"])) && (sizeof($result["inBetWEEN"])==1) ) )
                {
                echo "gleiche Ergebnisse:";
                foreach ($result["inbetween"] as $echo) echo " \"".IPS_GetName($echo)."\" ";
                foreach ($result["inBetWEEN"] as $echo) echo " \"".IPS_GetName($echo)."\" ";
                }
            else
                {
                foreach ($echos as $echo) echo " \"".IPS_GetName($echo)."\" ";
                }
            $result["result"]=false;
            }

        return ($result);
        }

	/* Autosteuerung::getIdByName 
     *
     * überprüft IPSHeat, IPSLight auf den Namen und gibt ID, TYP und MODULE zurück 
     *
     * zuerst wird IPSHeat (Stromheizung) geprüft
     * wenn IPSLight installiert ist, der Wert vorhanden ist und nicht in IPSHEat vorkommt dann werden diese Eintraege ermittelt
     *
     * für den Namen rausfinden ob Switch, Group oder Program (in dieser Reihenfolge)
     *
     * rückgemeldet wird ID, TYP und MODULE oder ein leeres array
     *
     */
	function getIdByName($lightName)
		{
		$result=array();
		if ( isset($this->installedModules["Stromheizung"] ) )
			{
			$switchId = @$this->heatManager->GetSwitchIdByName($lightName);
			$groupId = @$this->heatManager->GetGroupIdByName($lightName);
			$programId = @$this->heatManager->GetProgramIdByName($lightName);
			//echo "IPSHeat Switch ".$switchId." Group ".$groupId." Program ".$programId."\n";
			if ($switchId)
				{
				$result["ID"]=$switchId;
				$result["TYP"]="Switch";
				$result["MODULE"]="IPSHeat";
				}
			elseif ($groupId)
				{	
				$result["ID"]=$groupId;
				$result["TYP"]="Group";
				$result["MODULE"]="IPSHeat";
				}
			elseif ($programId)
				{	
				$result["ID"]=$programId;
				$result["TYP"]="Program";
				$result["MODULE"]="IPSHeat";
				}
			}
		if ( (isset($this->installedModules["IPSLight"])) && (sizeof($result)==0))
			{
			$lightManager = new IPSLight_Manager();
			$switchId = @$lightManager->GetSwitchIdByName($lightName);
			$groupId = @$lightManager->GetGroupIdByName($lightName);
			$programId = @$lightManager->GetProgramIdByName($lightName);
			//echo "IPSLight Switch ".$switchId." Group ".$groupId." Program ".$programId."\n";
			if ($switchId)
				{
				$result["ID"]=$switchId;
				$result["TYP"]="Switch";
				$result["MODULE"]="IPSLight";
				}
			elseif ($groupId)
				{	
				$result["ID"]=$groupId;
				$result["TYP"]="Group";
				$result["MODULE"]="IPSLight";
				}
			elseif ($programId)
				{	
				$result["ID"]=$programId;
				$result["TYP"]="Program";
				$result["MODULE"]="IPSLight";
				}
			}
		if (sizeof($result)==0)
			{
			echo "Fehler getIdByName, Name of ID $lightName not found.\n"; 
			}
		$result["NAME"]=$lightName;
		return($result);	

		}

    /* Autosteuerung::switchByTypeModule
     * Schnelle Funktion um auf Basis des Ergebnis Typs einen Schalter oder eine Gruppe zu schalten
     * verwendet von statusMonitorSteuerung, WebfrontControl,
     */
    function switchByTypeModule($ergebnisTyp, $state, $debug=false)
        {
        if ($debug) echo "switchByTypeModule Type ".json_encode($ergebnisTyp)."\n";

        switch ($ergebnisTyp["TYP"])
            {
            case "Switch":
                if ($ergebnisTyp["MODULE"]=="IPSLight")
                    {
                    IPSLight_SetSwitchByName($ergebnisTyp["NAME"],$state);
                    }
                elseif ($ergebnisTyp["MODULE"]=="IPSHeat")
                    {
                    if ($debug) echo 'Aufruf IPSHeat_SetSwitchByName("'.$ergebnisTyp["NAME"].'",'.($state?"true":"false").").\n";								
                    IPSHeat_SetSwitchByName($ergebnisTyp["NAME"],$state); 
                    }
                else echo "Dont know Modul type ".$ergebnisTyp["MODULE"]."\n";
                break;
            case "Group":
                if ($ergebnisTyp["MODULE"]=="IPSLight")
                    {
                    IPSLight_SetGroupByName($ergebnisTyp["NAME"],$state);
                    }
                elseif ($ergebnisTyp["MODULE"]=="IPSHeat")
                    {
                    if ($debug) echo 'Aufruf IPSHeat_SetGroupByName("'.$ergebnisTyp["NAME"].'",'.($state?"true":"false").").\n";								
                    IPSHeat_SetGroupByName($ergebnisTyp["NAME"],$state); 
                    }
                else echo "Dont know Modul type ".$ergebnisTyp["MODULE"]."\n";            
                break;
            case "Program":
                break;
            default:
                break;
            }
        }


	/*********************************************************************************************************
	 * 
     * Autosteuerung::EvaluateCommand
     *
	 * Auch das Evaluieren kann gemeinsam erfolgen, es gibt nur kleine Unterschiede zwischen den Befehlen 
     * Vorher wurde ParseCommand aufgerufen, der versucht einen String mit Abkürzerne etc. in eine allgemein verständliche Form zu bringen
	 *
	 * beim Evaluieren wird auch der Wert bevor er geändert wird als VALUE, VALUE#LEVEL, VALUE#COLOR erfasst
	 *
	 * SOURCE, OID, NAME, 
     * MODULE, DEVICE, COMMAND
     * SPEAK, LOUDSPEAKER
     * LOG
	 * STATUS, ON#COLOR, ON#LEVEL, ON, OFF#COLOR, OFF#LEVEL, OFF,
	 * MODE, SETPPOINT, THRESHOLD, NOFROST 
	 * DELAY, DIM, DIM#LEVEL, DIM#TIME, 
	 * ENVELOPE, LEVEL, MONITOR, MUTE, IF, IFNOT
	 *
	 * IF: oder IFNOT:<parameter>     DARK, LIGHT, SLEEP, WAKEUP, AWAKE, HEATDAY, ON, OFF oder einen Variablenwert 
	 *			DARK,LIGHT sind vom Sonneauf/unteragng abhängig
	 *			SLEEP, WAKEUP, AWAKE sind vom GutenMorgenWecker abhängig
	 *			HEATDAY wird vom Stromheizung Kalendar festgelegt
	 *             Auswertung Befehl beeinflusst Parameter result.switch, der das Schalten und Sprechen aktiviert oder deaktiviert
	 *
	 * Befehl ON und OFF haben ähnliche Funktion, aber es ist keine IF Funktion sondern entscheidet wie die Variable geschaltet werden soll
	 *   Schaltbefehl Ausführung nur wenn bei "OnChange" die Triggervariable den  Status true (ON) oder false (OFF) hat, speak funktioniert weiterhin.
	 *   ON:true, nur ausführen wenn Trigger Variable den  Status true hat (nicht zu verwechseln mit der zu schaltenden Variable !!!) oder OnUpdate als Triggerfunktion
	 *            setzt result[ON] auf in diesem Fall true, es gibt auch false oder toggle
	 * 
	 * ON#LEVEL:50			zB Dimmer auf 50 stellen
	 * DELAY:Sekunden		nach Sekunden wird das entsprechende IPS-Light Objekt ausgeschaltet, oder der DIM#LEVEL erreicht
	 * DIM#LEVEL:0			DIM Zielwert, der in der Zeit von Delay erreicht wird, ON#LEVEL bestimmt den Ausgangswert
	 * 
	 *
	 *
	 * Es werden der Reihe nach die folgenden Befehle abgearbeitet
	 *		ParseCommand()
	 *		setzen von  STATUS (Wert vom Trigger) und SWITCH (true) auf Defaultwerte
	 *  	bei Stromheizung wird auch noch OLDSTATUS (alter Wert vom Trigger aus einer eigenen Spiegelvariable)
	 * 	mehrmals EvaluateCommand() (in einem Config-String sind mehrere Kommandos (separiert durch ;), die aus einzelnen Befehlen (separiert durch ,)zusammengesetzt sind)
	 *		ExecuteCommand() mit switch() liefert als Ergebnis die Parameter für Dim und Delay.
	 *		Abarbeitung von Delay Befehl
	 *
	 ************************************/

	public function EvaluateCommand($befehl,array &$result,$simulate=false,$debug=false)
		{
        $modulhandling = new ModuleHandling();		// true bedeutet mit Debug, für EchoControl Loadspeaker Ausgabe verwendet
		//$this->log->LogMessage("EvaluateCommand : ".json_encode($befehl));		
		if ($debug) echo "       EvaluateCommand: Befehl ".$befehl[0]." ".$befehl[1]." abarbeiten.\n";
		$Befehl0=trim(strtoupper($befehl[0]));	/* nur Grossbuchstaben, Leerzeichen am Anfang und Ende entfernen */
		$Befehl1=trim(strtoupper($befehl[1]));	/* nur Grossbuchstaben, Leerzeichen am Anfang und Ende entfernen */
		switch ($Befehl0)	/* nur Grossbuchstaben, Leerzeichen am Anfang und Ende entfernen */
			{
			case "SOURCE":
				$result[$Befehl0]=$Befehl1;
				break;
			case "OID":			/* wie switch name nur statt IPSLight die OID */
			case "MODULE":		/* Das IPSModule in dem das Device oder der Name zu finden ist */
			case "DEVICE":		// ein Geraet, wenn das Modul nicht bekannt ist 
			case "SPEAK":		// text der zum Sprechen ist
            case "LOG":         // der Text der ins Logfile kommt 
			case "COMMAND":	    // befehl für Module oder Device 
            case "DISPLAY":     // Display für eine Funktion, hier measure
            case "FUNCTION":    // Function für eine Funktion, hier measure
				$result[$Befehl0]=$befehl[1];
				break;
			case "LOUDSPEAKER":			/* wenn echocontrol installiert ist kann auch auf einem Amazon Gerät ausgegeben werden. macht nicht tts_play */
                /* Plausibilitätscheck gleich hier durchführen, wenn keine EchoControl installiert ist bei tts_play als default bleiben, zusaetzlich
                 * Umwandlung auf OID machgen. muss nicht später erfolgen. Gehtr gleich hier. 
                 */
                //print_r($befehl); 
                $loudspeaker=$this->findSimilar($befehl[1]);                
                if ($loudspeaker["result"]!==false) 
                    {
                    $result[$Befehl0]=$loudspeaker["result"];
                    if ( (isset($befehl[2])) && (strtoupper($befehl[2])=="FORCE") ) $result["FORCE"]=true;
                    }
                else 
                    {
                    echo "      -> Loudspeaker ".$befehl[1]." nicht vorhanden es gibt ";
                    }
				break;
			case "NAME":		/* Default IPSLight identifier, kann aber auch etwas anderes sein, wenn Module definiert ist */
				$result["NAME"]=$befehl[1];
				$ergebnis=$this->getIdByName($result["NAME"]);
				if (isset($ergebnis["ID"]))
					{
					if (isset($result["MODULE"])==false) $result["MODULE"]=$ergebnis["MODULE"];
					$switchId = $ergebnis["ID"];
					$result["VALUE"]=GetValue($switchId);					
					//echo "   Befehl NAME, Wert OID von ".$result["NAME"]." : ".$switchID." mit Wert wie bisher : ".$result["VALUE"]." \n";	
					}	
				break;
			case "STATUS":
                echo "    --> STATUS Befehl erkannt ....\n";
				$value_on=strtoupper($befehl[1]);
                switch ($value_on)
                    {
                    case "TRUE":
                        if ($result["STATUS"]) $result["ON"]="TRUE";
                        else $result["ON"]="FALSE"; 
                        break;
                    case "FALSE":	
                        if ($result["STATUS"]) $result["OFF"]="FALSE";              // ob ON oder oFF ist eigentlich egal
                        else $result["OFF"]="TRUE"; 
                        break;
                    default:
                        echo "new Status command. add some lines of code.\n";
                        break;
                    }
                print_r($result);
                break;	
			case "ON#COLOR":                    
			case "ON#LEVEL":
                // einschalten und gleichzeitig eine Farbe oder einen Level einstellen, geht nahtlos weiter mit dem Begfehl darunter
                //echo "    --> ".$Befehl0." Befehl erkannt ....\n"; $debug=true;
				$result["NAME_EXT"]=strtoupper(substr($befehl[0],strpos($befehl[0],"#"),10));                               // Gemeinschaftsbefehl, hier nur aus dem Befehl rausfinden ob #COLOR oder #LEVEL den Aufruf verursacht hat und NAME_EXT so setzen
				$name_ext="#".ucfirst(strtolower(strtoupper(substr($befehl[0],strpos($befehl[0],"#")+1,10))));              // Ein Color oder Level daraus machen und den Wert des Registers herausfinden
				$ergebnis=$this->getIdByName($result["NAME"].$name_ext);                                                    // und auswerten
				if (isset($ergebnis["ID"]))				
					{
					$switchId = $ergebnis["ID"];
					$result["VALUE".$result["NAME_EXT"]]=GetValue($switchId);					
					//echo "   Befehl ON#LEVEL, Wert OID von ".$result["NAME"].$name_ext." : ".$resultID." mit Wert bisher : ".$result["VALUE".$result["NAME_EXT"]]." \n";	
					}						

			case "ON":
                //echo "    --> ON Befehl erkannt ....\n";
				if ( ($result["STATUS"] !== false) || ($result["SOURCE"] == "ONUPDATE") )   
					{
					/* nimmt den Wert des auslösenden Ereignisses, ON Befehl wird nur abgearbeitet wenn Wert des Ereignis auf true steht oder als Auslöser update eingetragen wird (statt onchange) 
                     * ON:TRUE:MASK   der Befehl On hat noch zusätzliche parameter, der geläufigste ist TRUE. Kann aber auch FALSE, TOGGLE oder NONE sein. 
                     *                Für die Programmbearbeitung von IPLight gibt es auch noch START, NEXT, PREV, END
                     *                ein Spezialbefehl ist ON:TRUE:MASK:0x4356 ---> Funktion muss noch weiter untersucht werden
                     *                BOUNCE:2, mask within time interval, 12:01:34 erste Änderung von 0 auf 1 , dazwischen 1 auf 0, 12:01:35 zweite Änderung von 0 auf 1
                     */
					$value_on=strtoupper($befehl[1]);
                    //echo "    --> ON:$value_on Befehl erkannt ....\n";
					$i=2;
					while ($i<count($befehl))
						{
						if (strtoupper($befehl[$i])=="MASK")
							{
                            $i++;
							$mask_on=hexdec($befehl[$i]);
							//$notmask_on=~($mask_on)&0xFFFFFF;						
							$result["ON_MASK"]=$mask_on;
							}
                        elseif ( (strtoupper($befehl[$i])=="BOUNCE") || (strtoupper($befehl[$i])=="BOUNCES") )
                            {
                            if (strtoupper($befehl[$i])=="BOUNCES") 
                                {
                                $update=false;
                                $interval=0;
                                }
                            elseif (count($befehl)>2)           // zweiten Parameter einlesen 
                                {
                                $update=true;
                                $interval=$befehl[2];
                                }
                            else        // Default Paramter ist 4
                                {
                                $update=true;
                                $interval=4;
                                }                                
                            $bounce=$this->setNewStatusBounce($result["SOURCEID"],$result["STATUS"],$interval,$update);        // mit Update Bounce Status
                            echo "Befehl Bounce mit Parameter $interval gefunden. Ignore status change : ".($bounce?"Yes":"No")."\n";
                            if ($bounce) 
                                {
                                $result["SWITCH"]=false;
              					IPSLogger_Inf(__file__, 'Autosteuerung, setNewStatusBounce : Bounce erkannt, Befehl ON:'.$value_on.':BOUNCE:'.$interval);					
                                }
                            //print_r($result);    
                            }
						$i++;
						}
					switch ($value_on)
						{
						case "TRUE":
						case "FALSE":	
							$result["ON"]=$value_on;
							break;
                        case "ON":
                        	$result["ON"]="TRUE";
							break;
                        case "OFF":	
                        	$result["ON"]="FALSE";
							break;                            
						case "TOGGLE":
                            if ((isset($result["VALUE"]))==false) IPSLogger_Not(__file__, 'Autosteuerung, ON:TOGGLE erkannt ohne VALUE.'.json_encode($result));					
							if ($result["VALUE"] == false)
								{
								$result["ON"]="TRUE";
								}
							else
								{
								$result["ON"]="FALSE";
								}
							break;
						case "NONE":
							/* gleich wie wenn der Befehl gar nicht dort steht */
							break;							
                        case "START":
                        case "NEXT":
                        case "PREV":
                        case "END":
                            /* für die IPSLight/Heat Programmabarbeitung, bekannten Wert übernehmen */
                            $result["ON"]=$value_on;
                            break;
                        case "DAYLIGHT":
                            $daylevelID         = IPS_GetObjectIDByName("DayLevel",      $this->CategoryId_Global);              //  in %, direkt wert für Level
                            if ($daylevelID)
                                {
                                $level=GetValue($daylevelID);
                                if ($debug>1) 
                                    {
                                    echo "Aktueller Wert für Level : ".GetValueIfFormatted($daylevelID)."\n"; 
                                    //print_r($result);
                                    }                       
                                }
                            else $level=80;
                            $result["ON"]="TRUE";
                            $result["VALUE_ON"]=$level;                
                            break;
						default:
							$result["ON"]="TRUE";
							$result["VALUE_ON"]=self::parseValue($befehl[1],$result);
							break;
						}		
				    if ($debug>1) echo "   ON Befehl ".$result["SWITCH"]."   ".$result["ON"]."\n";
					}
                elseif ($debug>1) echo "     ON Befehl nicht ausgeführt. Status war ".$result["STATUS"]." Source war  ".$result["SOURCE"]."\n";
				break;
			case "OFF#COLOR":
			case "OFF#LEVEL":
				$result["NAME_EXT"]=strtoupper(substr($befehl[0],strpos("#",$befehl[0]),10));                           // Gemeinschaftsbefehl, hier nur aus dem Befehl rausfinden ob #COLOR oder #LEVEL den Aufruf verursacht hat und NAME_EXT so setzen
			case "OFF":
				if ( ($result["STATUS"] == false) || ($result["SOURCE"] == "ONUPDATE") )
					{			
					$value_off=strtoupper($befehl[1]);
					$i=2;
					while ($i<count($befehl))
						{
						if (strtoupper($befehl[$i])=="MASK")
							{
							$mask_off=hexdec($befehl[$i++]);
							//$notmask_off=~($mask_off)&0xFFFFFF;						
							$result["OFF_MASK"]=$mask_off;
							}
						$i++;
						}
					switch ($value_off)
						{
						case "TRUE":
						case "FALSE":	
							$result["OFF"]=$value_off;
							break;
                        case "ON":
                        	$result["OFF"]="TRUE";
							break;
                        case "OFF":	
                        	$result["OFF"]="FALSE";
							break;                            
						case "TOGGLE":
							if ($result["VALUE"] == false)
								{
								$result["OFF"]="TRUE";
								}
							else
								{
								$result["OFF"]="FALSE";
								}
							break;
						case "NONE":
							/* gleich wie wenn der Befehl gar nicht dort steht */
							break;
						default:
							/* Befehl nicht bekannt, wahrscheinlich eine Hex Zahl */
							$result["OFF"]="TRUE";
							$result["VALUE_OFF"]=self::parseValue($befehl[1],$result);					
							break;
						}
					}								
				break;
				
			case "MODE":
				$result["MODE"]=strtoupper($befehl[1]);
				break;				
			case "THRESHOLD":
				$result["THRESHOLD"]=(float)$befehl[1];
				break;
			case "SETPOINT":
				$command=$befehl[1];
				if ( is_numeric($command) )
					{
					/* unterschiedliche Varianten, Integer, Float, Hex, Farbbezeichnung gefordert */
					$result["SETPOINT"]=(float)$command;
					}
				else
					{
					/* es handelt sich voraussichtlich um einen Variablennamen oder einen Befehl in geschwungenen Klammern 
					 * Ersatzwert 19 wenn alles schief geht 
					 */
					$value=19; 
					if ( is_string($command) )
						{
						if ( (strpos($command,"{") !==false) and (strpos($command,"}") !==false) ) { echo "Subcommand to evaluate found.\n"; }
						//if (strpos($command,"#") === false) { $command.="#Level"; } 
						if (strpos($command,"#") === false) { $command.="#Temp"; }
						//echo "!!!! not numeric. Adapted Variablename (".$command."), can be Heat or Light. Check Heat first.\n";
						if ($this->heatManager != Null)
							{
							$switchID = $this->heatManager->GetSwitchIdByName($command);	
							if ($switchID === false) 
								{
								echo "      ".$command." ist kein IPSHeat Thermostat.\n";
								$switchID = $this->heatManager->GetGroupIdByName($command);
								if ($switchID===false) 
									{
									echo "auch keine Gruppe.\n";
									}
								else
									{
									$value=$this->heatManager->GetValue($switchID);
									echo "HeatManager: Variablename found as Group, OID=".$switchID." with value ".$value."\n";
									}	
								}
							else
								{
								$value=$this->heatManager->GetValue($switchID);
								echo "HeatManager: Variablename found as Switch, OID=".$switchID." with value ".$value."\n";
								}		
							}
						}
					$result["SETPOINT"]=$value;;
					}	
				break;
			case "NOFROST":
				$result["NOFROST"]=(float)$befehl[1];
				break;
			case "DELAY":
				$result["DELAY"]=(integer)$befehl[1];
				$result["DELAY#CHECK"]=false;
                break;            
			case "DELAY#CHECK":
				$result["DELAY"]=(integer)$befehl[1];
				$result["DELAY#CHECK"]=true;
				break;
			case "DIM":
			case "DIM#LEVEL":			
				$result["DIM"]=(integer)$befehl[1];
				$result["DIM#LEVEL"]=$result["DIM"];
				break;			
            case "DIM#CHG":         // ADD or SUB Dimlevel, toogle between add or subtract the value
                /* eigentlich gleiche Routine, egal ob ADD, CHG or SUB , interessant wäre der Wert Auto bei dem Tageszeitabhängig gesetzt wird */
                if ($debug) echo "DIM#CHG erkannt. Weiter mit Bearbeitung:\n";
				$result["DIM#CHG"]=(integer)$befehl[1];
				$result["NAME_EXT"]="#LEVEL";                                   // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
				$name_ext="#Level";
				$ergebnis=$this->getIdByName($result["NAME"].$name_ext);        // wenn vorhanden gibt Routine ID, TYP und MODULE zurück
				if (isset($ergebnis["ID"]))				
					{
					$result["ON"]="TRUE";
                    $setNewValueDim=$this->setNewValueDim($ergebnis["ID"],$result["DIM#CHG"]);      //array oldValue,noChange,noUpdate und direction 
					$result["VALUE_ON"]=$setNewValueDim["newValue"];	
                    if ($debug) echo "Autosteuerung Befehl DIM#CHG:".$result["DIM#CHG"].". Alter Wert: ".GetValue($ergebnis["ID"])." Neuer Wert ".$result["VALUE_ON"]."  ".json_encode($setNewValueDim)."\n"; 
					//IPSLogger_Inf(__file__, 'Autosteuerung Befehl DIM#CHG:'.$result["DIM#CHG"].'. Alter Wert: '.GetValue($ergebnis["ID"]).' Neuer Wert '.$result["VALUE_ON"]."  ".json_encode($setNewValueDim)."   ");					
					}					
                break;    
			case "DIM#ADD":			
				$result["DIM#ADD"]=(integer)$befehl[1];             // DIM#ADD wird nicht weiter verwendet,alle Berechnungen gleich hier duchführen
				$result["NAME_EXT"]="#LEVEL";                                           // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
				$name_ext="#Level";
				$ergebnis=$this->getIdByName($result["NAME"].$name_ext);
				if (isset($ergebnis["ID"]))				
					{
					$result["ON"]="TRUE";
					$result["VALUE_ON"]=GetValue($ergebnis["ID"])+$result["DIM#ADD"];	
					if ( $result["VALUE_ON"] > 100 ) { $result["VALUE_ON"]=100; }
					//IPSLogger_Inf(__file__, 'Autosteuerung Befehl DIM#ADD:'.$result["DIM#ADD"].'. Alter Wert: '.GetValue($ergebnis["ID"]).' Neuer Wert '.$result["VALUE_ON"]);					
					}					
				break;					
			case "DIM#SUB":			
				$result["DIM#SUB"]=(integer)$befehl[1];
				$result["NAME_EXT"]="#LEVEL";                                       // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
				$name_ext="#Level";
				$ergebnis=$this->getIdByName($result["NAME"].$name_ext);
				if (isset($ergebnis["ID"]))				
					{
					$result["ON"]="TRUE";
					$result["VALUE_ON"]=GetValue($ergebnis["ID"])-$result["DIM#SUB"];	
					if ( $result["VALUE_ON"] < 0 ) { $result["VALUE_ON"]=0; }
					//IPSLogger_Inf(__file__, 'Autosteuerung Befehl DIM#SUB:'.$result["DIM#SUB"].'. Alter Wert: '.$this->lightManager->GetValue($ergebnis["ID"]).' Neuer Wert '.$result["VALUE_ON"]);					
					}					
				break;					
			case "DIM#TIME":			
				$result["DIM#TIME"]=(integer)$befehl[1];
				break;				
			case "ENVELOPE":
				$result["ENVEL"]=(integer)$befehl[1];
				break;
			case "LEVEL":
				$this->evalCom_LEVEL($befehl,$result,$debug);      // erzeugt result[LEVEL], Befehl vergleichbar mit ON#LEVEL:95, aber ohne ON, OFF Auswertung
				break;
			case "MONITOR":
				$this->evalCom_MONITOR($befehl,$result);    // erzeugt result[MONITOR]
				break;
			case "MUTE":
				$this->evalCom_MUTE($befehl,$result);    // erzeugt result[MUTE]
				break;
			case "IFOR":
            case "ORIF":	
			case "IFAND":	/* überschreibt den Wert vom vorigen if wenn false, gleich wie mehrere if hintereinander */
            case "ANDIF":
			case "IF":     /* parges hat nur die Parameter übermittelt, hier die Auswertung machen. Es gibt zumindest light, dark und einen IPS Light Variablenname (wird zum Beispiel für die Heizungs Follow me Funktion verwendet) */
                $state=true;            // Rückgabewert, Input für evalcondition, wenn nicht zutrifft wird state zu false
                $if=trim(strtoupper($befehl[0]));
                if ($this->evalCondition($befehl,$result,$state,$debug)) ;                // gleich bekannte Befehle gemeinsam abarbeiten  dritter Parameter true normal, false invertiert, vierter Debug
                else
                    {	                                                    // wenn Befehle in evalCondition noch nicht bekannt hier weitermachen
                    $result["COND"]=$Befehl1;                             // Befehl1 wäre mit trim und strtoupper
                    switch ($result["COND"])
                        {
                        case "STATUS": 		/* andere Befehldarstellung IF:STATUS:EQ:parameter, funktioniert nicht mit NOTIF/IFNOT */
                            $comp=strtoupper($befehl[2]);
                            $val=(integer)$befehl[3];
                            switch ($comp)
                                {
                                case "EQ":
                                    if ($result["STATUS"] != $val)
                                        {
                                        $state=false;						
                                        IPSLogger_Dbg(__file__, 'Autosteuerung Befehl if:status:eq ungleich '.$val.'. Nicht Schalten, Triggervariable ist false ');
                                        }
                                    break;							
                                case "LT":
                                    if ( ($result["STATUS"] == $val) or ($result["STATUS"] > $val) ) 
                                        {
                                        $state=false;						
                                        IPSLogger_Dbg(__file__, 'Autosteuerung Befehl if:status:lt ungleich '.$val.'. Nicht Schalten, Triggervariable ist false ');
                                        }
                                    break;								
                                case "GT":
                                    if ( ($result["STATUS"] == $val) or ($result["STATUS"] < $val) ) 
                                        {
                                        $state=false;						
                                        IPSLogger_Dbg(__file__, 'Autosteuerung Befehl if:status:gt ungleich '.$val.'. Nicht Schalten, Triggervariable ist false ');
                                        }
                                    break;								
                                default:
                                    break;
                                }
                            break;
                        case "TURNON":
                        case "TURNOFF":
                        case "SETPERCENTAGE":
                        case "SETTARGETTEMPERATURE":
                            $gefunden=false;
                            if ($result["SOURCEID"]==$result["COND"]) $gefunden=true;
                            else
                                {
                                $reqpos=strpos($result["SOURCEID"],"REQUEST");
                                if ($reqpos !==false)
                                    {
                                    $compare=substr($result["SOURCEID"],0,$reqpos);
                                    //echo " REQUEST erkannt, noch einmal vergleichen mit \"".$compare."\"\n";
                                    if ($compare==$cond) $gefunden=true;
                                    }
                                }	
                            if ($gefunden==false)
                                {
                                $state=false;
                                IPSLogger_Dbg(__file__, 'Autosteuerung Befehl if:'.$result["COND"].' ');
                                }
                            break;
                        default:
                            if ($this->evalConditionExtended($befehl,$result,$state,$debug)) echo "erfolgreich\n";
                            break;
                        }       // ende switch cond
                    }           // ende else
                /* Berechnung von IF Ergebnis gesamt, Berücksichtigung vorheriges Ergebnis in $result["SWITCH"] */
                switch ($if)
                    {
                    case "IF":
                        $result["SWITCH"] = $state;     // keine Verknüpfung mit vorherigem Ergebnis
                        break;
                    case "IFOR":
                    case "ORIF":
                        $result["SWITCH"] = $result["SWITCH"] || $state;
                        break;
                    case "IFAND":
                    case "ANDIF":
                        $result["SWITCH"] = $result["SWITCH"] && $state; 
                        break;
                    default:
                        echo "Kenne Befehl $if nicht.\n";
                        break;
                    }                      		
                echo "   Ergebnis Evaluierung $Befehl0 $Befehl1:".($result["SWITCH"]?"true":"false")."\n";
				break;
			case "IFDIF":           /* bei Temperaturwerten ist das der Abstand, der zum alten Wert erreicht werden muss bevor der befehl ausgeführt wird */
				$dif=(float)($befehl[1]);
				$oldvalue=$this->setNewValueIfDif($result["SOURCEID"],$result["STATUS"],$dif);
				if ($debug) echo "IFDIF Befehl erkannt : aktuelle Temperatur : ".($result["STATUS"])."    ".$dif." alter ifdif Wert : ".$oldvalue."\n";
				if (abs($result["STATUS"]-$oldvalue)<$dif) $result["SWITCH"]=false;
				//print_r($result);
				break;	
			case "IFANDNOT":
			case "NOTIFAND":
            case "ANDNOTIF":
			case "IFORNOT":	
			case "NOTIFOR":            
			case "ORNOTIF":            
            case "NOTIF":
			case "IFNOT":     /* parges hat nur die Parameter übermittelt, hier die Auswertung machen. Es gibt zumindest light, dark und einen IPS Light Variablenname (wird zum Beispiel für die Heizungs Follow me Funktion verwendet) */
                $state=false;            // Rückgabewert
                $if=trim(strtoupper($befehl[0]));
                if ($this->evalCondition($befehl,$result,$state,$debug)) echo "erfolgreich\n";	            // Zusammenfassung der if Bearbeitung, verändert result, dritter Parameter true normal, false invertiert, vierter Debug ! 
                else
                    {
                    $result["COND"]=$Befehl1;                             // Befehl1 wäre mit trim und strtoupper
                    switch ($result["COND"])
                        {


                        default:
                            if ($this->evalConditionExtended($befehl,$result,$state,$debug)) echo "erfolgreich\n";
                            break;          // von default
                        }           // ende switch
                    }	        // ende else von eval condition
                /* Berechnung von IFNOT Ergebnis gesamt, Berücksichtigung vorheriges Ergebnis in $result["SWITCH"] , AND oder OR bezieht sich nicht auf das NOT, das NOT bezieht sich auf das IF */
                switch ($if)
                    {
                    case "NOTIF":
                    case "IFNOT":
                        $result["SWITCH"] = $state;     // keine Verknüpfung mit vorherigem Ergebnis
                        break;
                    case "IFORNOT":	
                    case "NOTIFOR":            
                    case "ORNOTIF":            
                        $result["SWITCH"] = $result["SWITCH"] || $state;
                        break;
                    case "IFANDNOT":
                    case "NOTIFAND":
                    case "ANDNOTIF":
                        $result["SWITCH"] = $result["SWITCH"] && $state; 
                        break;
                    default:
                        echo "Kenne Befehl $if nicht.\n";
                        break;
                    }                      		
                echo "   Ergebnis Evaluierung ".($result["SWITCH"]?"true":"false")."\n";
                break;
            default:
                echo "Function EvaluateCommand, Befehl unbekannt: \"".strtoupper($befehl[0])."\" ".$befehl[1]."   \n";
                break;				
            }  /* ende switch */

		return ($result);
		}	

    /***********************************
     * of Autosteuerung
     * IF Befehl wird mehrfach evaluiert, einmal bei IF und einmal bei IFNOT, in einer Routine soweit möglich zusammenfassen zu versuchen
     * wenn true rückgemeldet wird, ist der Befehl bearbeitet worden, sonst muss er noch weiter bearbeitet werden. 
     * es werden sowohl befehl,result und state als Zeiger übergeben und abgeändert. 
     *
     * state wird als Defaultwert übergeben, bei IF als true und bei IFNOT als false
     *
     * Befehl wird als einfaches index array übergeben. Die : sind bereits in ein array umgewandelt
     * Befehl[0]  ist IF, IFNOT, IFOR etc.
     * Befehl[1]  ON,OFF überprüft "STATUS" für die Entscheidung: 
     *                       IF:   state=true,  STATUS=false IF:ON =>  false  STATUS=true IF:ON  => true
     *                                          STATUS=false IF:OFF => true   STATUS=true IF:OFF => false
     *                       IFNOT:state=false, STATUS=false IF:ON =>  true   STATUS=true IF:ON  => false
     *                                          STATUS=false IF:OFF => false  STATUS=true IF:OFF => true
     *        LIGHT,DARK,SLEEP,AWAKE,WAKEUP,MOVE,HOME,ALARM,HEATDAY werden überprüft, wenn nicht zutrifft (false) wird state invertiert 
     *        oder ein Ausdruck oder sonst irgend etwas neues, !!!! wird noch nicht hier behandelt
     *        zusaetzlich gibt es :
     *            BOUNCE, BOUNCES   IF:BOUNCES:4 ruft setnewstatusBounce, wenn ein Bounce wird state auf false gesetzt
     * Befehl [2..n] werden in remain gesammelt
     *
     * result["COND"] ist Befehl[1]
     *
     */


	private function evalCondition(&$befehl,&$result,&$state,$debug=false)
		{
        $found=true;
        $if=trim(strtoupper($befehl[0]));
		$cond=trim(strtoupper($befehl[1]));
        $remain="";
        if (count($befehl)>2) foreach ($befehl as $index => $entry) if ($index>2) $remain .= $entry;
        if ($debug)
            {
		    echo "           evalCondition: allgemeine Funktion zur Evaluierung von Varianten des Befehls $if:$cond";
            if ($remain != "") echo " und es gibt weitere Zusatzbefehle: \"$remain\".";
            //IPSLogger_Inf(__file__, 'evalCondition: allgemeine Funktion zur Evaluierung von Varianten des Befehls "'.$if.':'.$cond.'".');
            }
        $result["COND"]=$cond;
        switch ($cond)
            {            
            case "BOUNCE":
            case "BOUNCES":
                if ($cond=="BOUNCES") 
                    {
                    $update=false;
                    $interval=0;
                    }
                elseif (count($befehl)>2)           // zweiten Parameter einlesen 
                    {
                    $update=true;
                    $interval=$befehl[2];
                    }
                else        // Default Paramter ist 4
                    {
                    $update=true;
                    $interval=4;
                    }
                $bounce=$this->setNewStatusBounce($result["SOURCEID"],$result["STATUS"],$interval, $update);
                if ($debug)
                    {
                    echo "\nBefehl Bounce mit Parameter $interval gefunden. Ignore status change : ".($bounce?"Yes":"No")."\n";
                    IPSLogger_Inf(__file__, 'Autosteuerung, evalCondition, setNewStatusBounce : Befehl IF:BOUNCE:'.$interval.' gefunden. Ignore status change : '.($bounce?"Yes":"No"));
                    }
                if ($bounce) 
                    {
                    $state=false;
                    //IPSLogger_Inf(__file__, 'Autosteuerung, evalCondition, setNewStatusBounce : Bounce erkannt, Befehl IF:BOUNCE:'.$interval.' with decision no switch.');					
                    }            
            case "ON":
            case "TRUE":
                if ($state)     // normal
                    {
                    /* nur Schalten wenn  Statusvariable true ist, OnUpdate wird ignoriert, da ist die Statusvariable immer gleich */
                    if ($result["STATUS"] == false)
                        {
                        $state=false;						
                        if ($debug) IPSLogger_Inf(__file__, 'Autosteuerung Befehl if: Nicht Schalten, Triggervariable ist false ');
                        }
                    }
                else            // NOT
                    {
                    /* nur Schalten wenn  Statusvariable false ist, OnUpdate wird ignoriert, da ist die Statusvariable immer gleich */
                    if ($result["STATUS"] !== false)
                        {
                        $state=false;						
                        if ($debug) IPSLogger_Inf(__file__, 'Autosteuerung Befehl if: Nicht Schalten, Triggervariable ist false ');
                        }                    								
                    }
                break;
            case "GT":
            case "LT":
            case "EQ":
            case "EQ20":        // innerhalb vonm 20% nach oben und unten
                if (isset($befehl[2])) 
                    {
                    $compare=$befehl[2];
                    if ($debug) echo ":$compare for STATUS  ".$result["STATUS"]." ";
                    if ($debug) echo "State Begin : ".($state?"true":"false")." ";
                     // IF State Ergebnis bleibt sonst wird es geändert
                    switch ($cond) 
                        {
                         case "GT":
                            if ( ($result["STATUS"]>$compare) == false ) $state=!$state;               
                            break;
                        case "LT":
                            if ( ($result["STATUS"]<$compare) == false ) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                            break;
                        case "EQ":
                            if ( ($result["STATUS"]==$compare) == false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                            break;
                        case "EQ20":
                            if ( ($result["STATUS"] < ($compare*1.2) ) && ($result["STATUS"] > ($compare*0.8) ) == false ) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                            break;
                        default:
                            echo "new comparision mode: $cond not executed ";
                            break;
                        }
                    if ($debug) echo "State End : ".($state?"true":"false")." ";
                    }
                break;
            case "OFF":
            case "FALSE":
                if ($state)     // normal
                    {
                    /* nur Schalten wenn  Statusvariable false ist, OnUpdate wird ignoriert, da ist die Statusvariable immer gleich */
                    if ($result["STATUS"] !== false)
                        {
                        $state=false;						
                        if ($debug) IPSLogger_Inf(__file__, 'Autosteuerung Befehl if: Nicht Schalten, Triggervariable ist true ');
                        }
                    }
                else            // NOT
                    {
                    /* nur Schalten wenn  Statusvariable true ist, OnUpdate wird ignoriert, da ist die Statusvariable immer gleich */
                    if ($result["STATUS"] == false)
                        {
                        $state=false;						
                        if ($debug) IPSLogger_Inf(__file__, 'Autosteuerung Befehl if: Nicht Schalten, Triggervariable ist false ');
                        }
                    }
                break;					
            case "LIGHT":		
                /* wenn es hell ist soll geschalten werden, der STATUS bleibt unverändert, Teil der Info bei ON oder OFF */		
                if (($this->isitlight())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert						
                break;	
            case "DARK":							
                if (($this->isitdark())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert						
                break;
            case "SLEEP":
                if (($this->isitsleep()) ==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;
            case "AWAKE":
                if (($this->isitawake()) ==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;
            case "WAKEUP":
                if (( $this->isitwakeup())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;
            case "MOVE":
                if (( $this->isitmove())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;
            case "HOME":
                if (( $this->isithome())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;
            case "ALARM":
                if (( $this->isitalarm())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;	
            case "HEATDAY":
                if (( $this->isitheatday())==false) $state=!$state;                // IF State Ergebnis bleibt sonst wird es geändert
                break;
            default:
                if ($debug) echo " --> keinen Parameter gefunden, normale Variante weitermachen.\n";
                $found=false;
                break;	
            } 
        if ($debug) echo " --> Ergebnis : ".($state?"true":"false")."\n";           
        return ($found);     // andere evaluierung des IF Befehls findet auch statt
		}

    /* Autosteuerung::evalConditionExtended
     *
     * Zusatz Evaluierungen von Conditions, Rückgabe über die ersten drei Variablen.
     * state auch updaten, wird für die IFAND etc Befehle verwendet
     * evaluiert wird ein = Zeichen 
     *
     */

	private function evalConditionExtended(&$befehl,&$result,&$state,$debug)
        {
        $found=true;
        $if=trim(strtoupper($befehl[0]));
		$cond=trim(strtoupper($befehl[1]));
        $remain="";         // wäre für Zusatzbefehle
        if ($debug)
            {
		    echo "evalConditionExtended: allgemeine Funktion zur Evaluierung von besonderen Varianten des Befehls $if:$cond ";
            if ($remain != "") echo " und es gibt weitere Zusatzbefehle: \"$remain\".\n";
            else echo "\n";
            IPSLogger_Inf(__file__, 'evalConditionExtended: allgemeine Funktion zur Evaluierung von besonderen Varianten des Befehls "'.$if.':'.$cond.'".');
            }
        /* weder light noch dark, wird ein IPSLight Variablenname sein. Wert ermitteln */
        $compare=explode("=",$befehl[1]);
        $sizeBefehl=sizeof($compare);
        $checkId=false;                                 // false wenn nix erkannt wurde
        $ergebnisTyp=$this->getIdByName($compare[0]);
        if ($debug) 
            {
            if ($sizeBefehl>1) echo "Vergleichsoperator = gefunden. vergleicht Wert von ".$compare[0]." mit ".$compare[1]." \n";    
            //print_r($compare);
            //print_r($ergebnisTyp);
            }
        if ($ergebnisTyp["MODULE"]=="IPSLight")
            {
            if ($debug) echo "Suche Name in IPSLight: \n";    
            $checkId = $this->lightManager->GetSwitchIdByName($compare[0]);		/* Light Manager ist context sensitive */
            if ($checkId == false)
                {
                $checkId = $this->lightManager->GetGroupIdByName($compare[0]);		/* Light Manager ist context sensitive */
                if ($checkId == false)
                    {
                    if ($sizeBefehl>1)
                        {
                        $checkId = $this->lightManager->GetProgramIdByName($compare[0]);		/* Light Manager ist context sensitive */
                        if ($checkId !== false)
                            {
                            if ($debug) echo "Vielleicht ein Program, dann ist ein Wertvergleich dabei, eingestellt auf ".$compare[1].".Vergleich mit ".GetValue($checkId)."  ".GetValueFormatted($checkId)."\n";
                            $statusCheck = ($compare[1]==GetValueFormatted($checkId));
                            IPSLogger_Inf(__file__, 'Autosteuerung IPSLight Befehl IF: Program '.$compare[0]."   ".$compare[1].". Vergleich mit ".GetValueFormatted($checkId)."   ergibt ".($statusCheck?"OK":"NOK"));
                            }
                        }
                    }
                else $statusCheck=$this->lightManager->GetValue($checkId);		// Wert von der Group	
                }
            else $statusCheck=$this->lightManager->GetValue($checkId);		// Wert vom Switch	
            }
        elseif ($ergebnisTyp["MODULE"]=="IPSHeat")
            {
            $checkId=$ergebnisTyp["ID"];
            switch ($ergebnisTyp["TYP"])
                {
                case "Switch":
                case "Group":
                    $statusCheck=$this->heatManager->GetValue($checkId);
                    break;
                case "Program":
                    if ($debug) echo "Es ist ein IPSHeat Program mit Wertvergleich, abgefragt auf ".$compare[1].". Vergleich mit ".GetValueFormatted($checkId)."  (".GetValue($checkId).")  \n";
                    if ($sizeBefehl>1)
                        {
                        $statusCheck = ($compare[1]==GetValueFormatted($checkId));
                        if ($debug) echo "Ergebnis ".($statusCheck?"Gleich":"Ungleich")."\n";
                        IPSLogger_Inf(__file__, 'Autosteuerung IPSHeat Befehl IF: Program '.$compare[0]."   ".$compare[1].".vergleich mit ".GetValueFormatted($checkId)."   ergibt ".($statusCheck?"OK":"NOK"));
                        }
                    break;
                default:
                    $checkId=false;
                    break;
                }
            }
        if ($checkId !== false)
            {
            if ( (strtoupper($befehl[0]) == "IFAND") || (strtoupper($befehl[0]) == "ANDIF") )
                {
                $result["SWITCH"]=$result["SWITCH"] && $statusCheck;
                $state=$state && $statusCheck;
                }
            else
                {	
                $result["SWITCH"]=$statusCheck;
                $state=$statusCheck;
                }
            if ($debug) 
                {
                echo "Auswertung IF:".$befehl[1]." Wert ist ".($statusCheck?"gleich":"ungleich")." VariableID ist ".$checkId." (".IPS_GetName(IPS_GetParent($checkId))."/".IPS_GetName($checkId).")\n";
                echo json_encode($result)."\n";	
                }
            }
        else  
            {
            echo "*****Fehler, Auswertung IF:".$befehl[1]." nicht bekannt, wird ignoriert.  $checkId  \n";	
            }            
        }       // ende function

    /******************
     *
     * Versuch den Parser übersichtlicher zu gstalten, es wird immer Befehl und result bearbeitet
     *
     **************************************/

	private function evalCom_IFDIF(&$befehl,&$result)
		{
		
		
		}

    /* Befehl MUTE
     * MUTE:status, den Wert der übergeben wird als wert für $result[MUTE] übernehmen
     * sonst den Wert schreiben, also MUTE:on
     */

   	private function evalCom_MUTE(&$befehl,&$result)
		{
        $result["MODULE"]="Internal";
        $mute=strtoupper($befehl[1]);
        if ($mute=="STATUS")
            {
            if ($result["STATUS"]==true)
                {
                $mute="ON";
                $result["MUTE"]=$mute;
                }
            else
                {
                $mute="OFF";
                $result["MUTE"]=$mute;
                }
            }
        else
            {
            $result["MUTE"]=$mute;
            }
        }

    /* Befehl MONITOR
     * MONITOR:status, den Wert der übergeben wird als wert für $result[MONITOR] übernehmen
     * sonst den Wert schreiben, also MONITOR:on
     */

   	private function evalCom_MONITOR(&$befehl,&$result)
		{
        $result["MODULE"]="Internal";
        $monitor=strtoupper($befehl[1]);
        if ($monitor=="STATUS")
            {
            if ($result["STATUS"]==true)
                {
                $result["MONITOR"]="ON";
                }
            else
                {
                $result["MONITOR"]="OFF";
                }
            }
        else
            {
            $result["MONITOR"]=$monitor;
            }
        }

    /* Autosteuerung::evalCom_LEVEL
     *
     * Befehl wurde bislang noch nicht für Autosteuerung verarbeitet, es geht um die Verarbeitung von Werten statt Statusinformationen
     * Bei Alexa kommen die Werte rein und müssen dann weitergegeben werden, es wird result[LEVEL] gesetzt
     * LEVEL:5 oder LEVEL:VALUE, 
     * es gibt noch keine Konvertierung
     */

	private function evalCom_LEVEL(&$befehl,&$result,$debug=false)
		{
		$Befehl1=trim(strtoupper($befehl[1]));
        if ($debug) echo "evalCom_LEVEL $Befehl1 \n";
		switch ($Befehl1)
			{
			case "VALUE":
				$result["LEVEL"]=(integer)$result["STATUS"];
				break;
            case "PPM":
                if ($debug) echo "    PPM, Es wird der Wert \"".$result["STATUS"]."\" von ".$result["SOURCEID"]." übergeben.\n";
                $value=$result["STATUS"];
                $result["NAME_EXT"]="#COLOR";                                   // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
                $result["ON"]="TRUE";                                           // sonst wird nichts gemacht
                if ($value<=1000) $color=$this->getColor("green");               // ppm Definition von Netatmo.CO2
                if ($value>1000) $color=$this->getColor("yellow");
                if ($value>1250) $color=$this->getColor("orange");
                if ($value>1300) $color=$this->getColor("red");
				$result["VALUE_ON"]=($color["red"]*256+$color["green"])*256+$color["blue"];
                $result["LEVEL"]=(integer)$result["STATUS"];
                break;
            case "BRIGHTNESS":
                if ($debug) echo "    BRIGHTNESS, Es wird der Wert \"".$result["STATUS"]."\" von ".$result["SOURCEID"]." übergeben.\n";  
                $value=$result["STATUS"];
                $result["NAME_EXT"]="#LEVEL";                                   // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
                $result["ON"]="TRUE";                                           // sonst wird nichts gemacht
                if ($value<=5) $level=2;
                if ($value>5) $level=5;
                if ($value>10) $level=15;
                if ($value>20) $level=40;
                if ($value>25) $level=100;
				$result["VALUE_ON"]=$level;
                $result["LEVEL"]=(integer)$result["STATUS"];
                break;         
            case "ILLUMINATION":
                if ($debug) echo "    ILLUMINATION, Es wird der Wert \"".$result["STATUS"]."\" von ".$result["SOURCEID"]." übergeben.\n";  
                $value=$result["STATUS"];
                $result["NAME_EXT"]="#LEVEL";                                   // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
                $result["ON"]="TRUE";                                           // sonst wird nichts gemacht
                if ($value<=4) $level=1;                    // beide Werte Messwert und Stellwert sind quadratisch, Anpassung überlegt
                if ($value>4) $level=2;
                if ($value>16) $level=4;
                if ($value>64) $level=7;
                if ($value>256) $level=13;
                if ($value>1024) $level=16;
                if ($value>2048) $level=32;
                if ($value>4096) $level=64;
                if ($value>8032) $level=100;
				$result["VALUE_ON"]=$level;
                $result["LEVEL"]=(integer)$result["STATUS"];
                break;  
            case "DAYLIGHT":
                $daylevelID         = IPS_GetObjectIDByName("DayLevel",      $this->CategoryId_Global);              //  in %, direkt wert für Level
                if ($daylevelID)
                    {
                    $level=GetValue($daylevelID);
                    if ($debug) 
                        {
                        echo "Aktueller Wert für Level : ".GetValueIfFormatted($daylevelID)."\n"; 
                        //print_r($result);
                        }                       
                    }
                else $level=80;
                $result["NAME_EXT"]="#LEVEL";                                   // NAME_EXT manuell setzen, muss nicht Teil von Befehl name:  sein
				$result["VALUE_ON"]=$level;                
                //$result["ON"]="TRUE";                                           // sonst wird nichts gemacht
                $result["LEVEL"]=(integer)$result["STATUS"];                
                break;
			default:
				$result["LEVEL"]=(integer)$befehl[1];
				break;
			}
		}

    /******************
     * Autosteuerung::evalWertOpt
     * mit dem Befehl Status oder Anwesenheit kann mit + noch ein Zusatzparameter mitgegeben werden. Diese als Control auswerten.
     * das können auch mehrere Parameter gleichzeitig sein, daher input als array oder umwandlung in ein Array mit einem Eintrag
     *      +note
     *      +log, +nolog                        log or no log thats the question
     *      +bounce, +bounces :n :token         ignore following commands
     *      +config                             no scripting, do inline
     *
     **************************************/

    function evalWertOpt(&$control, $wertOptInput, $variableID, $status, $debug=false)
        {
        $token=false;            
        if ($debug) echo "      evalWertOpt wurde aufgerufen mit Eingabewert ".json_encode($wertOptInput).".\n";
        $control["note"]=false;
        $control["log"]=false;
        $control["bounce"]=false; 
        $control["config"]=false; 
        if ((is_array($wertOptInput))===false)                      // Umwandlung Input in ein array, ein Wert ist ein Array mit einem Eintrag
            {
            if ($wertOptInput != "") $wertOptGo[]=$wertOptInput;
            else $wertOptGo=array();
            }
        else $wertOptGo=$wertOptInput;
        foreach ($wertOptGo as $wertOptEntry)
            {
            $wertOpt=trim(strtoupper($wertOptEntry));
            $wertOptArray=explode(":",$wertOpt);                    // eventuelle Parameter extrahieren
            switch ($wertOptArray[0])
                {
                case "CONFIG":
                    $control["config"]=true;                //inline scripte statt ontime evaluierung des Befehl, für dim chg
                    break;
                case "NOTE":
                    $control["note"]=true;
                    break;
                case "LOG":
                    $control["log"]=true;
                    echo "evalWertOpt Log true\n";
                    break;
                case "NOLOG":
                    $control["log"]=false;
                    break;
                case "BOUNCE":
                case "BOUNCES":
                    if ($wertOptArray[0]=="BOUNCES")                 {
                        $update=false;
                        $interval=0;
                        }
                    elseif (count($wertOptArray)>1)           // zweiten Parameter einlesen 
                        {
                        $update=true;
                        $interval=$wertOptArray[1];
                        //if ($debug) echo "Status+".$wertOptArray[0].":$interval erkannt.\n";
                        if (isset($wertOptArray[2])) $token=$wertOptArray[2];
                        }
                    else        // Default Paramter ist 4
                        {
                        $update=true;
                        $interval=4;
                        } 
                    //function setNewStatusBounce($variableID,$value,$dif,$update=false,$token=false,$category=0,$debug=false)    
                    echo "*********Aufruf Routine Status mit Zusatzparameter $wertOpt.\n";
                    $control["bounce"]=$this->setNewStatusBounce($variableID,$status,$interval,$update,$token,0,$debug);        // mit Update Bounce Status
                    IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') mit Zusatzparameter '.$wertOpt.' Bounce erkannt: '.($control["bounce"]?"Yes":"No"));
                    break;
                default:
                    break;
                }
            }
        }

	
		/**
		 * Autosteuerung::CreateEvent
         *
         * gibts in jeder class, über einen Parent vereinheitlichen
		 *
		 * Erzeugt ein Event für eine übergebene Variable, das den IPSMessageHandler beim Auslösen
		 * aufruft.
		 *
		 * @param integer $variableId ID der auslösenden Variable
		 * @param string $eventType Type des Events (OnUpdate oder OnChange)
		 */
		function CreateEvent($variableId, $eventType, $script, $debug=false)
			{
			switch ($eventType) 
				{
				case 'OnChange':
					$triggerType = 1;
					break;
				case 'OnUpdate':
					$triggerType = 0;
					break;
				default:
					$triggerType = 99;
					if (is_numeric($variableId) ) throw new Exception('Found unknown EventType '.$eventType);
					break;
				}
			if ($triggerType<99)
				{	
				$eventName = $eventType.'_'.$variableId;
				$eventId   = @IPS_GetObjectIDByIdent($eventName, $this->scriptId_Autosteuerung);
				if ($eventId === false) $eventId = IPS_CreateEvent(0);
                IPS_SetName($eventId, $eventName);
                IPS_SetIdent($eventId, $eventName);
                IPS_SetEventTrigger($eventId, $triggerType, $variableId);
                IPS_SetParent($eventId, $this->scriptId_Autosteuerung);
                IPS_SetEventScript($eventId,$script);
                IPS_SetEventActive($eventId, true);
                IPSLogger_Dbg (__file__, 'Created Autosteuerung Event for Variable='.$variableId);
                if ($debug) echo "Event ID $eventId ".IPS_GetName($eventId)." created or updated.\n";
				}
			}


    /* Autosteuerung::evalInlineScript
     * fast track, create inline scripts for fast processing
     *
     * Variante nur wenn : $command ["SOURCEID","OID","DIM#CHG","NAME","NAME_EXT"] vorhanden
     *              Parameter DIM#CHG übernehmen
     *              Alternativen mit ADD und SUB#CHG
     *          Baukastensystem, für mehr Uebersichtlichkeit
     * weitere Varianten mit $command ["SOURCEID","OID","NAME"] und ON vorhanden  
     *
     *mit nur einer Status Variable: Überschneidungen passieren
     *
     * 5 1,111 Sec - 1,679 Sec 71 json {"EventChain":"18655;1772569203.676:  18655;0.267:  18655;0.501:  18655;0.773:  18655;1.111","Value":71,"Starttime":1772569203.676092,"Duration":567.759,"StatusChain":"56;61;U;0.194: 66;U;0.789: 71;U;1.679","Direction":true,"Lastupdate":1772569204.787188}
     * 4 0,773 Sec - 1,476 Sec 76 json {"EventChain":"18655;1772569203.676:  18655;0.267:  18655;0.501:  18655;0.773","Value":76,"Starttime":1772569203.676092,"Duration":702.718,"StatusChain":"56;61;U;0.194: 76;U;1.475","Direction":true,"Lastupdate":1772569204.448656}
     * 3 0,501 Sec - 1,134 Sec 71 json {"EventChain":"18655;1772569203.676:  18655;0.267:  18655;0.501","Value":71,"Starttime":1772569203.676092,"Duration":633.017,"StatusChain":"56;61;U;0.194: 71;U;1.134","Direction":true,"Lastupdate":1772569204.1775}
     * 2 0,267 Sec - 0,789 Sec 66 json {"EventChain":"18655;1772569203.676:  18655;0.267","Value":66,"Starttime":1772569203.676092,"Duration":521.801,"StatusChain":"56;61;U;0.194: 66;U;0.789","Direction":true,"Lastupdate":1772569203.943056}
     * 1 0,000 Sec - 0,194 Sec 61 json {"EventChain":"18655;1772569203.676","Value":61,"Starttime":1772569203.676092,"Duration":193.718,"StatusChain":"56;61;U;0.194","Direction":true,"Lastupdate":1772569203.676092}
     *
     *         0.28    0.22  0.27   0,34   0.37   0.20
     *     0,00   0,28   0,50   0,77  1,11    1,48   1,68
     *  1  sxxxxs                                               56;61;U;0.194                                               init
     *  2         sxxxxxxxxxxxxxxs                              56;61;U;0.194: 66;U;0.789                                   add to 1                    
     *  3                sxxxxxxxxxxxxxs                        56;61;U;0.194:            71;U;1.134                        add to 1 with new value
     *  4                       sxxxxxxxxxxxxxs                 56;61;U;0.194:                        76;U;1.475
     *  5                             sxxxxxxxxxxxxxxs          56;61;U;0.194: 66;U;0.789:                        71;U;1.679  
     *    56-61-   66-    71-     76-   81-             
     *
     * mit Zwei Statusvariablen keine Überschneidungen, full scope possible:
     * from Second 2,549 Sec onwards RegisterAction writing gets slower
     *
            4,866 Sec - 5,378 Sec 100 json {"Value":100,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812: 75;U;4.085: 80;U;4.337: 85;U;4.628: 90;U;4.851: 95;U;5.137: 100;U;5.378","Duration":511.571,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319:  18655;3.576:  18655;3.838:  18655;4.097:  18655;4.355:  18655;4.615:  18655;4.866","Direction":true,"Lastupdate":1772573451.237242,"Starttime":1772573446.370826}
            4,615 Sec - 5,137 Sec 95 json {"Value":95,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812: 75;U;4.085: 80;U;4.337: 85;U;4.628: 90;U;4.851: 95;U;5.137","Duration":522.277,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319:  18655;3.576:  18655;3.838:  18655;4.097:  18655;4.355:  18655;4.615","Direction":true,"Lastupdate":1772573450.98576,"Starttime":1772573446.370826}
            4,355 Sec - 4,851 Sec 90 json {"Value":90,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812: 75;U;4.085: 80;U;4.337: 85;U;4.628: 90;U;4.851","Duration":496.409,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319:  18655;3.576:  18655;3.838:  18655;4.097:  18655;4.355","Direction":true,"Lastupdate":1772573450.725363,"Starttime":1772573446.370826}
            4,097 Sec - 4,628 Sec 85 json {"Value":85,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812: 75;U;4.085: 80;U;4.337: 85;U;4.628","Duration":531.17,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319:  18655;3.576:  18655;3.838:  18655;4.097","Direction":true,"Lastupdate":1772573450.468147,"Starttime":1772573446.370826}
            3,838 Sec - 4,336 Sec 80 json {"Value":80,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812: 75;U;4.085: 80;U;4.337","Duration":498.169,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319:  18655;3.576:  18655;3.838","Direction":true,"Lastupdate":1772573450.209184,"Starttime":1772573446.370826}
            3,576 Sec - 4,085 Sec 75 json {"Value":75,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812: 75;U;4.085","Duration":509.008,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319:  18655;3.576","Direction":true,"Lastupdate":1772573449.946537,"Starttime":1772573446.370826}
            3,319 Sec - 3,812 Sec 70 json {"Value":70,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56: 70;U;3.812","Duration":493.33,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072:  18655;3.319","Direction":true,"Lastupdate":1772573449.689472,"Starttime":1772573446.370826}
            3,072 Sec - 3,560 Sec 65 json {"Value":65,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313: 65;U;3.56","Duration":487.991,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823:  18655;3.072","Direction":true,"Lastupdate":1772573449.443139,"Starttime":1772573446.370826}
            2,823 Sec - 3,313 Sec 60 json {"Value":60,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057: 60;U;3.313","Duration":489.875,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549:  18655;2.823","Direction":true,"Lastupdate":1772573449.194172,"Starttime":1772573446.370826}
            2,549 Sec - 3,057 Sec 55 json {"Value":55,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778: 55;U;3.057","Duration":508.098,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401:  18655;2.549","Direction":true,"Lastupdate":1772573448.919739,"Starttime":1772573446.370826}
            2,401 Sec - 2,778 Sec 50 json {"Value":50,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287: 50;U;2.778","Duration":376.553,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049:  18655;2.401","Direction":true,"Lastupdate":1772573448.772009,"Starttime":1772573446.370826}
            2,049 Sec - 2,287 Sec 45 json {"Value":45,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036: 45;U;2.287","Duration":238.102,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801:  18655;2.049","Direction":true,"Lastupdate":1772573448.41973,"Starttime":1772573446.370826}
            1,801 Sec - 2,036 Sec 40 json {"Value":40,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765: 40;U;2.036","Duration":234.868,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535:  18655;1.801","Direction":true,"Lastupdate":1772573448.17161,"Starttime":1772573446.370826}
            1,535 Sec - 1,765 Sec 35 json {"Value":35,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515: 35;U;1.765","Duration":230.203,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285:  18655;1.535","Direction":true,"Lastupdate":1772573447.906103,"Starttime":1772573446.370826}
            1,285 Sec - 1,515 Sec 30 json {"Value":30,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27: 30;U;1.515","Duration":230.138,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02:  18655;1.285","Direction":true,"Lastupdate":1772573447.65542,"Starttime":1772573446.370826}
            1,020 Sec - 1,270 Sec 25 json {"Value":25,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017: 25;U;1.27","Duration":249.922,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765:  18655;1.02","Direction":true,"Lastupdate":1772573447.390745,"Starttime":1772573446.370826}
            0,765 Sec - 1,017 Sec 20 json {"Value":20,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744: 20;U;1.017","Duration":252.491,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514:  18655;0.765","Direction":true,"Lastupdate":1772573447.135711,"Starttime":1772573446.370826}
            0,514 Sec - 0,744 Sec 15 json {"Value":15,"StatusChain":"0;5;U;0.152: 10;U;0.492: 15;U;0.744","Duration":229.916,"EventChain":"18655;1772573446.371:  18655;0.251:  18655;0.514","Direction":true,"Lastupdate":1772573446.884842,"Starttime":1772573446.370826}
            0,251 Sec - 0,492 Sec 10 json {"Value":10,"StatusChain":"0;5;U;0.152: 10;U;0.492","Duration":241.161,"EventChain":"18655;1772573446.371:  18655;0.251","Direction":true,"Lastupdate":1772573446.621473,"Starttime":1772573446.370826}
            0,000 Sec - 0,152 Sec 5 json {"Value":5,"StatusChain":"0;5;U;0.152","Duration":151.899,"EventChain":"18655;1772573446.371","Direction":true,"Lastupdate":1772573446.370826,"Starttime":1772573446.370826}     
     *
     */
    public function evalInlineScript($command,$debug=false)
        {
        if ($debug) 
            {
            echo "      evalInlineScript wurde aufgerufen mit Eingabewert ".json_encode($command).".\n";
            echo "         Category Status Data : ".$this->CategoryId_Status."\n";
            }
        if ((isset($command["SOURCEID"])) && (isset($command["OID"]))  && (isset($command["NAME"])) && (isset($command["NAME_EXT"])) )
            {
            $dimchg=false; $dimadd=false; $dimsub=false;
            if (isset($command["DIM#CHG"])) 
                {
                $dimchg=true;
                $change=(int)$command["DIM#CHG"]; 
                }
            elseif (isset($command["DIM#ADD"])) 
                {
                $dimadd=true;
                $change=(int)$command["DIM#ADD"];
                }
            elseif (isset($command["DIM#SUB"])) 
                {
                $dimsub=true;
                $change=(int)$command["DIM#SUB"];
                }
            else return (false);
            if ($change<5)  $change=5;          // smaller values makes no sense
            if ($change>30) $change=30;         // bigger values makes no sense

            $nachrichtenVent=new AutosteuerungRegler();
            Include_once(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Stromheizung\IPSHeat.inc.php");
            if (strtoupper($command["NAME_EXT"]) == "#LEVEL") $command["NAME_EXT"]="#Level";
            $lightManager = new IPSHeat_Manager();
            $switchId = @$lightManager->GetSwitchIdByName($command["NAME"].$command["NAME_EXT"]); 
            if ($debug) echo "Value for change $change: IPSHeat Level Id (".$command["NAME"].$command["NAME_EXT"].") : $switchId  \n";

            $configname = @$lightManager->GetConfigNameById($switchId); 
            $componentParams     = @$lightManager->GetConfigById($switchId);  
            if ($debug) { echo "\nParameters:\n";  print_r($componentParams); }
            $component       = IPSComponent::CreateObjectByParams($componentParams);
            $levelId = $component->get_Ids("LEVEL");
            if ($debug) echo "\nLevel $levelId   \n";
                            
            $variableId=$command["SOURCEID"];
            $oid=$command["OID"];
            $timer = new timerOps();
            $timer->getAllEvents(0);         // als interne Variable abspeichern, 0 Filter auf Variablen als Trigger
            //$eventList = $timer->get_eventList();
            //$timer->write_eventList();
            echo "filter_eventlist for $variableId:\n";
            $timer->filter_eventlist(["TriggerVariableId"=>$variableId,],$debug);
            // set, create config
            $configId=CreateVariableByName($this->CategoryId_Status,IPS_GetName(IPS_GetParent($variableId))."Config",3);
            $config=json_decode(GetValue($configId),true);
            if (isset($config["Direction"])==false) $config["Direction"]=false;
            if (isset($config["Lastupdate"])==false) $config["Lastupdate"]=microtime(true);
            SetValue($configId,json_encode($config));

            $status1Id=CreateVariableByName($this->CategoryId_Status,IPS_GetName(IPS_GetParent($variableId))."Status1",3);
            $status2Id=CreateVariableByName($this->CategoryId_Status,IPS_GetName(IPS_GetParent($variableId))."Status2",3);

            if ($debug) echo "evalInline Script SourceId: $variableId SwitchID: $oid  ConfigId: $configId  StatusId: $status1Id $status2Id\n";

            // init EventChain if delay>2 seconds with starttíme or log each begintime based on starttime
            $script  = "";
            $script .= '$config=json_decode(GetValue('.$configId.'),true);'."\n";
            $script .= '$time=microtime(true);'."\n";
            $script .= 'if (($time - $config["Lastupdate"]) > 2) {'."\n";
            if ($dimchg) $script .= '   $config["Direction"] = !$config["Direction"];'."\n";        // Richtungswechsel vorsehen
            $script .= '$config["Starttime"] = $time;'."\n";
            $script .= '   $offset=$time; $doupdate=true;'."\n";                                    
            $script .= '   $config["EventChain"] = "'.$variableId.';".round($time,3);'."\n";
            $script .= '} else {'."\n";
            $script .= '   $doupdate=false;  $offset = $config["Starttime"];'."\n";
            $script .= '   if ($config["EventChain"]) $config["EventChain"] .= ":  '.$variableId.';".round($time - $offset,3);'."\n";
            $script .= '   else $config["EventChain"] = "'.$variableId.';".round($time - $offset,3);'."\n";
            $script .= '}'."\n";
            $script .= '$config["Lastupdate"]=$time;'."\n";
            $script .= 'SetValue('.$configId.',json_encode($config));'."\n";  

            // status update of register change, read value from register to init, then from status, calc newlevel, store in value and request action
            $script .= '$status1=json_decode(GetValue('.$status1Id.'),true);'."\n";
            $script .= 'if ($doupdate) $status1["Value"]=GetValue('.$levelId.');'."\n";
            $script .= '$value=$status1["Value"];'."\n";
            if ($dimchg) $script .= '$dir="D"; if ($config["Direction"]) { $newLevel = $value + '.$change.'; $dir="U"; } else $newLevel = $value - '.$change.';'."\n";
            if ($dimadd) $script .= '$newLevel = $value + '.$change.';$dir="A";'."\n";
            if ($dimsub) $script .= '$newLevel = $value - '.$change.';$dir="S";'."\n";
            $script .= 'if ($newLevel < 0) { $newLevel=0; } elseif ($newLevel > 100) { $newLevel=100; }'."\n";
            $script .= '$status1["Value"]=$newLevel;'."\n";
            $script .= 'SetValue('.$status1Id.',json_encode($status1));'."\n";  
            // StatusChain und Duration wird erst nach dem RequestAction Befehl upgedatet
            $script .= 'RequestAction('.$levelId.',$newLevel);'."\n";
            $script .= 'SetValue('.$oid.',$newLevel);'."\n";
            $script .= '$acttime=round(microtime(true)- $offset,3);'."\n";
            // StatusChain init, StatusCain Erweiterung und Statuschain ohne Init (?)
            $script .= '$status2=json_decode(GetValue('.$status2Id.'),true);'."\n";            
            $script .= 'if ($doupdate) { $status2["StatusChain"] = "$value;$newLevel;$dir;$acttime";  }'."\n";
            $script .= 'else { $status2["StatusChain"] = $status2["StatusChain"].": $newLevel;$dir;$acttime"; }'."\n";
            //$script .= 'elseif ($status["StatusChain"]) { $status["StatusChain"] = $status["StatusChain"].": $newLevel;$dir;$acttime"; }'."\n";
            //$script .= 'else { $status["StatusChain"] = "$newLevel;$dir;$acttime"; }'."\n";
            // zusaetzlich das Stromheizung Spiegelregister schreiben
            $script .= '$status2["Duration"]=round((microtime(true)-$time)*1000,3);'."\n";
            $script .= 'SetValue('.$status2Id.',json_encode($status2));'."\n";  
            $script .= $nachrichtenVent->logNachrichtenAsScript('json_encode(array_merge($status1,$status2,$config))'); 
            $command["Script"] = $script;
            return ($command);
            }
        if ((isset($command["SOURCEID"])) && (isset($command["OID"])) && (isset($command["NAME"])) )
            {
            $variableId=$command["SOURCEID"];
            $oid=$command["OID"];
            $timer = new timerOps();
            $timer->getAllEvents(0);         // als interne Variable abspeichern, 0 Filter auf Variablen als Trigger
            echo "filter_eventlist for $variableId:\n";
            $timer->filter_eventlist(["TriggerVariableId"=>$variableId],$debug);

            $configId=CreateVariableByName($this->CategoryId_Status,IPS_GetName(IPS_GetParent($variableId))."Config",3);
            $config=json_decode(GetValue($configId),true);
            //if (isset($config["Direction"])==false) $config["Direction"]=false;
            if (isset($config["Lastupdate"])==false) $config["Lastupdate"]=microtime(true);
            SetValue($configId,json_encode($config));

            echo "evalInline Switch Script SourceId: $variableId \n";

            $script  = "";
            $script .= '$config=json_decode(GetValue('.$configId.'),true);'."\n";
            $script .= '$time=microtime(true);'."\n";
            $script .= 'if (($time - $config["Lastupdate"]) > 2) {'."\n";
            //$script .= '   $config["Direction"] = !$config["Direction"];'."\n";
            $script .= '   $config["Starttime"] = $time;'."\n";
            $script .= '   $offset=$time; $doupdate=true;'."\n";                                    
            $script .= '   $config["EventChain"] = "'.$variableId.';".round($time,3);'."\n";
            $script .= '} else {'."\n";
            $script .= '   $doupdate=false;  $offset = $config["Starttime"];'."\n";
            $script .= '   if ($config["EventChain"]) $config["EventChain"] .= ":  '.$variableId.';".round($time - $offset,3);'."\n";
            $script .= '   else $config["EventChain"] = "'.$variableId.';".round($time - $offset,3);'."\n";
            $script .= '}'."\n";
            $script .= '$config["Lastupdate"]=$time;'."\n";
            $script .= 'SetValue('.$configId.',json_encode($config));'."\n";  

            $command["Script"] = $script;
            return ($command);

            }
        
        return (false);
        }

	/* Autosteuerung::ControlSwitchLevel
     *
	 * HeatControl, Stromheizung erfordert Regelfunktionen, die können entweder auf Switch oder Level gehen. 
	 * übernimmt result und benötigt daraus zumindestens:
     *      NAME
     *      MODE        COOL oder default HEAT, setzt $ControlModeHeat
     *      THRESHOLD   default 1, setzt $treshold
     *      NOFROST     default 6, setzt $nofrost
     *      SETPOINT    Sollwert $setTemp versucht $actTemp aus STATUS dort hin zu bringen, ohne diesen Wert keine regelfunktion
     *      STATUS      aktuelle Temperatur
     *      ON
     *      OFF
     *      VALUE
     *      SWITCH      die IF Funktion, if:heatday, wenn true wird nach Sollwert geheizt, sonst nur nach Nofrost Steuerung/Absicherung
     *
     *
	 *  Derzeit Switch implementiert.
     *
     *  Liefert Status der aktuellen Berechnungen und Überlegungen als Ergebnis in COMMENT, dieser String wird auch gelogged
     *  Name, aktuelle gemessene Temperatur, Sollwert, Nofrost Wert, Threshold (geht nach unten), IF:OFF/ON als Zustand von SWITCH, Vnow ON/OFF als Zustand von VALUE, 
     *  die Reglerfunktion zwischen |    |
     *  und das Ergebinis mit neuem SWITCH, und den Wert von result[OFF]=false oder result[ON]=true
	 *
	 *******************************************************/


	public function ControlSwitchLevel(array &$result,$simulate=false, $debug=false)
		{
		/* Defaultwerte bestimmen, festlegen */
		$ergebnis=""; $ergebnisText=""; $mode="";
        $comment=true;         // nur COMMENT setzen wenn dieser Schalter true ist, nicht alle Ausgaben im Log machen um die Übersichtlichkeit zu verbessern

        if (isset($result["NAME"]) ) { $ergebnis.=$result["NAME"]." ";   $ergebnisText.=$result["NAME"]." ";  }
        $ergebnisLang="ControlSwitchLevel ";
		$ControlModeHeat=true;	/* Regler fuer Heizen ist Default */
		$threshold=1;
		$nofrost=6;		
		if (isset($result["MODE"]) == true)
			{
 			if ($result["MODE"]=="COOL") 
                {
                $ControlModeHeat=false;
                $mode .= "Cool ";
                }
            else $mode .= "Heat ";
			}
		if (isset($result["THRESHOLD"]) == true)
			{
			$treshold=(float)$result["THRESHOLD"]; 
            $mode .= "+/- $treshold °C "; 
			}
		if (isset($result["NOFROST"]) == true)
			{
 			$nofrost=(float)$result["NOFROST"];
            $mode .= "Nofrost $nofrost °C ";
			}					
		if (isset($result["SETPOINT"]) == true)  
			{
			/* es wird wirklich eine Regelfunktion benötigt */
			$actTemp=(float)$result["STATUS"];	/* sicherheitshalber umwandeln, vielleicht doch einmal als string übernommen */
			$setTemp=(float)$result["SETPOINT"];
						
			//IPSLogger_Dbg(__file__, 'Function ControlSwitchLevel Aufruf mit Wert: '.json_encode($result));
			$ergebnis .= "T ".number_format($actTemp,2)." SP ".$setTemp." NF ".$nofrost." T ".$threshold." IF:".($result["SWITCH"]?"ON":"OFF")." Vnow:".($result["VALUE"]?"ON":"OFF");
            $ergebnisText .= ", aktuelle Temperatur ".number_format($actTemp,2);
			if (isset($result["ON"]) == true) $ergebnis .= " ON: ".$result["ON"];
			if (isset($result["OFF"]) == true) $ergebnis .= " OFF ".$result["OFF"];
			
			if ($result["SWITCH"]==true)  /* Es soll die Temperatur geregelt werden, if Bedingung wurde erfüllt */
				{
				if ($ControlModeHeat==true)
					{
					/************************************************* 
					 *
					 * Regler , Heizen nur wenn Temp unter Sollwert und die if Bedingungen erfüllt sind 
					 *
					 * Entscheidung ob eingeschaltet oder ausgeschaltet wird abhängig vom aktuellen Zustand
					 *
					 ******************/
					if ($result["VALUE"]==true)
						{
						if ($actTemp > $setTemp ) 
							{
							/* Ist Temperatur über Sollwert gestiegen und heizt noch, SWITCH ist true, es wird ausgeschaltet daher ist der Wert OFF false */
							$ergebnis .=" |H1:T>SP| ";
                            $ergebnisText .= "Heizung ausschalten, Temperatur größer als Solltemperatur $setTemp °C.";
                            $comment=true;                            
							$result["SWITCH"]=true;
							unset($result["ON"]);
							$result["OFF"]="FALSE";
            			    IPSLogger_Inf(__file__, $ergebnisLang." für ".$ergebnis."    ".json_encode($result));                    					
							}
						}
					else	
						{
						if ( $actTemp < ($setTemp-$treshold) ) 
							{
                            /* Ist Temperatur unter (Sollwert-Threshold) gefallen und es wird nicht geheizt, SWITCH ist true, es wird eingeschaltet daher ist der Wert ON true */
							$ergebnis .=" |H0:T<(SP-T)| ";
                            $ergebnisText .= "Heizung einschalten, Temperatur um $threshold °C kleiner als Solltemperatur $setTemp °C.";
                            $comment=true;                            							
							$result["SWITCH"]=true;
							unset($result["OFF"]);
							$result["ON"]="TRUE";
            			    IPSLogger_Inf(__file__, $ergebnisLang." für ".$ergebnis."    ".json_encode($result));                    					
							}
						else
							{
							/* Ist Temperatur über (Sollwert-Threshold) gestiegen und es wird nicht geheizt, SWITCH ist true, es wird ausgeschaltet daher ist der Wert OFF false 
                             * Sicherheitsfunktion, Ausschalten muss immer gemacht werden
                             */
							$ergebnis .=" |H0:T>=(SP-T)| ";							
							$result["SWITCH"]=true;
							unset($result["ON"]);
							$result["OFF"]="FALSE";
							}
						}
					}
				else
					{
					/************************************************* 
					 *
					 * Regler , Kühlen nur wenn Temp über Sollwert und die if Bedingungen erfüllt sind 
					 *
					 * Entscheidung ob eingeschaltet oder ausgeschaltet wird abhängig vom aktuellen Zustand
					 *
					 ******************/                        
					if ($result["VALUE"]==true)
						{
						if ($actTemp < $setTemp )
							{
                            /* Ist Temperatur unter Sollwert gefallen und es wird gekühlt, SWITCH ist true, es wird ausgeschaltet daher ist der Wert OFF false */
							$ergebnis .=" |C1:T<SP| ";								
							$result["SWITCH"]=true;
							unset($result["ON"]);
							$result["OFF"]="FALSE";
            			    IPSLogger_Inf(__file__, $ergebnisLang." für ".$ergebnis."    ".json_encode($result));                             
							}
						}
					else	
						{
						if ($actTemp > ($setTemp+$treshold) ) 
							{
                            /* Ist Temperatur über (Sollwert+Threshold) gestiegen und es wird nicht gekühlt, SWITCH ist true, es wird eingeschaltet daher ist der Wert ON true */
							$ergebnis .=" |C1:T>(SP+T)| ";							
							$result["SWITCH"]=true;
							unset($result["OFF"]);
							$result["ON"]="TRUE";
            			    IPSLogger_Inf(__file__, $ergebnisLang." für ".$ergebnis."    ".json_encode($result));                             
							}
						}
					}
				}	
			else	
				{
                /* keine Temperaturregelung aktiviert, zB durch Wochenprogramm, aber nofrost Funktion trotzdem machen 
                 * es muss auch sichergestellt werden das eventuell noch eingeschaltete Heizkörper ausgeschaltet werden 
                 */
				if ($ControlModeHeat==true)
					{                    
                    /* nur für Heizgeräte machen */
					if ($result["VALUE"]==true)
						{
						if ($actTemp >$nofrost ) 
							{
							/* Ist Temperatur über NOFROST gestiegen und heizt noch, SWITCH ist true, es wird ausgeschaltet daher ist der Wert OFF false */
							$ergebnis .=" |H1:T>NF| ";
                            $ergebnisText .= "Nofrost aktiv: Heizung ausschalten, Temperatur größer als Nofrost Temperatur $nofrost °C.";
                            $comment=true;
							$result["SWITCH"]=true;
							unset($result["ON"]);
							$result["OFF"]="FALSE";
            			    IPSLogger_Inf(__file__, $ergebnisLang." für ".$ergebnis."    ".json_encode($result));                    					
							}
						}
					else	
						{
						if ( $actTemp < ($nofrost-$treshold) ) 
							{
                            /* Ist Temperatur unter (NOFROST-Threshold) gefallen und es wird nicht geheizt, SWITCH ist true, es wird eingeschaltet daher ist der Wert ON true */
							$ergebnis .=" |H0:T<(NF-T)| ";							
                            $ergebnisText .= "Nofrost aktiv: Heizung einschalten, Temperatur um $threshold °C kleiner als Nofrost Temperatur $nofrost °C.";
                            $comment=true;
							$result["SWITCH"]=true;
							unset($result["OFF"]);
							$result["ON"]="TRUE";
            			    IPSLogger_Inf(__file__, $ergebnisLang." für ".$ergebnis."    ".json_encode($result));                    					
							}
						else
							{
							/* Ist Temperatur über (NOFROST-Threshold) gestiegen und es wird nicht geheizt, SWITCH ist true, es wird ausgeschaltet daher ist der Wert OFF false 
                             * Sicherheitsfunktion, Ausschalten muss immer gemacht werden
                             */
							$ergebnis .=" |H0:T>=(NF-T)| ";							
							$result["SWITCH"]=true;
							unset($result["ON"]);
							$result["OFF"]="FALSE";
							}
						} 
                    }                       
				else
					{
                    /* wenn es um Kühlen geht gibt es keine NOFROST Position */
					unset($result["OFF"]);
					unset($result["ON"]);
					}		
				}

			$ergebnis .= "  ==>> Ergebnis : ".($result["SWITCH"]?"ON":"OFF");	
			if (isset($result["ON"]) == true) $ergebnis .= " ON:".$result["ON"];
			if (isset($result["OFF"]) == true) $ergebnis .= " OFF:".$result["OFF"];	
			}
		else
			{
			if ($debug) echo "Keine Regelfunktion, Index SETPOINT nicht gesetzt.".json_encode($result)."\n";            // kommt öfter vor, kein fehler, daher unter Debug
            return ($result);
			}		
			
		//echo $ergebnis."\n";
		//$result["COMMENT"]=$ergebnis;	
        if ($comment) $result["COMMENT"]=$ergebnisLang.$mode.$ergebnisText." (".$ergebnis.")";
        else $result["COMMENT"]="";         // Länge größer 4 führt erst zu einer Anzeige 	
		return ($result);	
		}

	/* Autosteuerung::ExecuteCommand
	 * 
     * hier wird der Befehl umgesetzt. Abhängig von "MODULE" werden die Funktionen unterschiedlich umgesetzt
     * Folgende Module sind aktuell implementiert
     *  IPSLight, IPSHeat
     *  SamsungTV
     *  Selenium
     *  für die anderen Namen wird nachgeschaut ob das Modul installiert ist
     *      HarmonyHub
     *      SamsungTizen
     *      DenonAVRHTTP
     *
     * Implementierung IPSLight/IPSHeat
     *      Es wird entweder "OID" oder "NAME" für das TARGET übergeben
     *      für NAME wird MODULE, ID und TYP ermittelt
     *      Rückmeldung ist "COMMAND" mit einem passenden Befehl zum Rückgängig machen wenn Delay ausgewählt wurde
     *          und $ergebnis mit dem Resultat des Schaltbefehls, am Ende der Routine mit "COMMENT" übergeben
     *      Wenn Name gesetzt ist wird OID nachtraeglich ermittelt, verwendet für Sprachausgabe #Ziel#
	 *    benötigt IPSLight oder IPSHeat (Stromheizung), Schalten ist eine eigene Funktion - erfolgt abhängig von if Auswertung
	 *    geht aber auch mit einem OID Wert
	 *
	 * IPSLight funktioniert auch für Gruppen und Programme, bei Switch ist auch Level und Color möglich 
	 * Die Unterscheidung Switch, Group oder program wird automatisch getroffen (getIdbyName ermittelt Modul, Typ und OID)
	 * Als Ergebnis dieser Auswertung wird ein zusaetzlicher Parameter in result IPSLIGHT ermittelt:  None, Program, Group,  
     *
     * switchObject wird aufgerufen, Parameter sind result MODULE, IPSLIGHT und TYPE. COMMAND ist der Rückgängig Befehl
     *      MODULE ist IPSLIGHT oder IPSHEAT
     *      IPSLIGHT ist None, Switch, Group, Program
     *      TYPE ist None, Switch, Group oder #LEVEL, #COLOR etc.
     *
     *       SWITCH|GROUP mit SWITCH|GROUP oder #LEVEL etc. NONE ist nichts tun
	 *
	 * Value für Wert nach Delay ist hier falsch !!!! wird nicht übergeben sondern geraten
	 * false, Next oder Value ???? ist nicht richtig
     *
     * result wird nicht abgeändert sondern als Ergebnis übergeben
	 *
	 *******************************************************/

	public function ExecuteCommand($result,$simulate=false, $debug=false)
		{
        //$debug=true;
		if ($debug) echo "   Execute Command, Befehl nun abarbeiten und dann eventuell Sprachausgabe:\n";
		$ergebnis="";  // fuer Rückmeldung dieser Funktion als COMMENT
		$command="include(IPS_GetKernelDir().\"scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php\");\n";
        $commandline='';
		//IPSLogger_Inf(__file__, 'Function ExecuteCommand Aufruf mit Wert: '.json_encode($result));

		if (isset($result["MODULE"])==false) $result["MODULE"]="";	// damit Switch bei leeren Befehlen keinen Fehler macht 
		$this->log->LogMessage("ExecuteCommand;Module ".$result["MODULE"]."; ".json_encode($result));		

		/* hier wird zwischen IPS Modulen der alten Generation und direkt implementierten Modulen geschaltet.
		 * IPS Module der neuen Generation werden unter Default bearbeitet
         *  Internal    Monitor on/off, läuft am Ende weiter duch zu
         *  IPSHeat,IPSLight
         *  Selenium
         *  SamsungTV
         *  EchoRemote
         *  leer
         *  default mit weiteren Modulbezeichnungen
         *
		 */
		switch ($result["MODULE"])
			{
            case "Internal":
                /* Bearbeitung erfolgt nur wenn
                 *     es einen MonitorMode Tab mit einem Namen und der dazugehörigen  Statusvariable gibt
                 *     es eine Konfiguration in der Function Autosteuerung_MonitorMode gibt
                 *     dort der Switchname für den Monitor definiert ist und es diesen auch gibt
                 *     wenn die Konfiguration auf Aus oder Ein steht wird der Input aus der Autosteuerung ignoriert
                 *     wenn wir auf Auto stehen und es gibt eine Condition Config, dann leider auch
                 *     sonst natürlich
                 *
                 * wenn ich Monitor:status schreibe, komme ich hier heraus
                 * wenn ich name:Arbeitszimmer,status:on schreibe ist es eine normele IPSHeat Funktion
                 *
                 */
                
                $this->statusMonitorSteuerung();
                if (isset($result["NAME"]))
                    {
                    /* kein Break sondern einfach weiterlaufen lassen, Name Monitor gefunden */
                    }
                else break;

			/******
			 *
			 *  hier wird zuerst geschaltet, wir erwarten uns in result entweder OID oder NAME, wenn name auch eventuell NAME_EXT für Level und Color
			 *  wenn die OID angegeben wurde geht es sehr einfach, sonst
             *  wenn der NAME angegeben wurde rausfinden ob es ein SWITCH, GROUP oder PROGRAM ist
			 *  es wird die OID ebenfalls ermittelt
             *  dann switchObject aufrufen
             *
			 *****************/
			case "IPSHeat":     // Heat wird in switchObject anders behandeln als Light
			case "IPSLight":
				if (isset($result["OID"]) == true)
					{
					//IPSLogger_Dbg(__file__, 'OID '.$result["OID"]);
					$result["IPSLIGHT"]="None";
					$commandline ="SetValue(".$result["OID"].",#data#);";
                    $command .= "SetValue(".$result["OID"].",false);";
					$result["COMMAND"]=$command;
                    $result["COMMANDLINE"]=$commandline;
					//$ergebnis .= self::switchObject($result,$simulate);					
					$ergebnis .= $this->switchObject($result,$simulate);
					}
				elseif ( isset($result["NAME"])==true )
					{	/* wenn nicht die OID, dann ist der Name bekannt */
					if ( isset($result["NAME_EXT"])==true ) 
						{ 
						if ($result["NAME_EXT"]=="#COLOR") { $name=$result["NAME"]."#Color"; }
						if ($result["NAME_EXT"]=="#LEVEL") { $name=$result["NAME"]."#Level"; }
						}
					else 
						{
						$name=$result["NAME"];
						}
                	$ergebnisTyp=$this->getIdByName($result["NAME"]);
                    if (isset($ergebnisTyp["ID"]))
                        {   /* Der Name ist in IPSHeat oder IPSLight bekannt */
                        switch ($ergebnisTyp["TYP"])
                            {
                            case "Switch":
                                // debug Ausgabe nach der Befehlszusammenstellung
      					    	if (isset($result["NAME_EXT"])==true)           // wert für einen Schalter
		      				    	{
				      			    //IPSLogger_Dbg(__file__, 'Wert '.$name.' ist Wert für einen Schalter. ');
    						       	$result["TYPE"]=$result["NAME_EXT"];	
          							if ($result["MODULE"]=="IPSLight") 
										{
										$result["OID"] = $this->lightManager->GetSwitchIdByName($name);
			          					$value=GetValue($result["OID"]);
				    	      			if ($result["TYPE"]=="#COLOR") 	{	$command.='$lightManager->SetRGB('.$result["OID"].",".$value.");"; }	
					    		      	if ($result["TYPE"]=="#LEVEL") 	{	$command.='$lightManager->SetValue('.$result["OID"].",".$value.");"; }	
      					    			if ($result["TYPE"]=="None") 	{	$command.='SetValue('.$result["OID"].",".$value.");"; }		
										}
                                    else        // IPSHeat
										{
										$result["OID"] = $this->heatManager->GetSwitchIdByName($name);
			          					$value=GetValue($result["OID"]);
				    	      			if ($result["TYPE"]=="#COLOR") 	{	$command.='$heatManager->SetRGB('.$result["OID"].",".$value.");"; }	
					    		      	if ($result["TYPE"]=="#LEVEL") 	{	$command.='$heatManager->SetValue('.$result["OID"].",".$value.");"; }	            // SetValue schaltet wieder automatisch ein
      					    			if ($result["TYPE"]=="None") 	{	$command.='SetValue('.$result["OID"].",".$value.");"; }		
                                        //$command.="IPSHeat_SetSwitchByName(\"".$name."\", false);\n";                                                   // Am Ende ausschalten		
                                        $command.="IPSHeat_SetSwitchByName(\"".$result["NAME"]."\", false);\n";							                    // Am Ende ausschalten ohne Level oder Color
										}														
		      			    		$command.="IPSLogger_Dbg(__file__, 'Delay abgelaufen von ".$name."');";
                                    $commandline='SetValue('.$result["OID"].",#data#);";
                                    if ($debug) echo "       ExecuteCommand, Module ".$result["MODULE"]." Name ".$result["NAME"].$result["NAME_EXT"]." OID ".$ergebnisTyp["ID"]." Switch :  ".str_replace("\n","",$command)."\n";
	    	      					}
		    		      		else                                        // Schalter Ein/Aus
			    			      	{	 
      			    				//IPSLogger_Dbg(__file__, 'Wert '.$name.' ist ein Schalter. ');
          							if ($result["MODULE"]=="IPSLight") 
                                        {
                                        $command.="IPSLight_SetSwitchByName(\"".$name."\", false);\n";
                                        $result["OID"] = $this->lightManager->GetSwitchIdByName($name);
                                        }
                                    else 
                                        {
                                        $command.="IPSHeat_SetSwitchByName(\"".$name."\", false);\n";
                                        $result["OID"] = $this->heatManager->GetSwitchIdByName($name);
                                        $commandline='SetValue('.$result["OID"].",#data#);";
                                        if ($debug) echo "       ExecuteCommand, Module ".$result["MODULE"]." Name ".$result["NAME"]." OID ".$ergebnisTyp["ID"]." Switch :  ".str_replace("\n","",$command)."\n";
                                        }
                                    $result["TYPE"]="Switch";                                        					
    		       					}                            
					          	$result["IPSLIGHT"]="Switch";
		      		    	    $result["COMMAND"]=$command;
                                $result["COMMANDLINE"]=$commandline;
                                if ($debug) echo "      ->Hier wird ein IPSHEAT SWITCH geschaltet, Aufruf SwitchObject, erwartet sich ON: oder OFF:\n";
								$ergebnis .= $this->switchObject($result,$simulate,$debug);									
                                break;   
                           case "Group":
                                if (isset($result["NAME_EXT"])==true)       // Wert für eine Gruppe
		      				    	{
				      			    //IPSLogger_inf(__file__, 'Wert '.$name.' ist eine Gruppe mit Extension '.$result["NAME_EXT"].'. ');
    						       	$result["TYPE"]=$result["NAME_EXT"];	
          							if ($result["MODULE"]=="IPSLight") 
										{
										$result["OID"] = $this->lightManager->GetGroupIdByName($name);
			          					$value=GetValue($result["OID"]);
				    	      			//if ($result["IPSLIGHT"]=="#COLOR") 	{	$command.='$lightManager->SetRGB('.$result["OID"].",".$value.");"; }	
					    		      	//if ($result["IPSLIGHT"]=="#LEVEL") 	{	$command.='$lightManager->SetValue('.$result["OID"].",".$value.");"; }	
      					    			//if ($result["IPSLIGHT"]=="None") 	{	$command.='SetValue('.$result["OID"].",".$value.");"; }											
										}
                                    else 
										{
										$result["OID"] = $this->heatManager->GetGroupIdByName($name);
			          					$value=GetValue($result["OID"]);
				    	      			//if ($result["IPSLIGHT"]=="#COLOR") 	{	$command.='$heatManager->SetRGB('.$result["OID"].",".$value.");"; }	
					    		      	//if ($result["IPSLIGHT"]=="#LEVEL") 	{	$command.='$heatManager->SetValue('.$result["OID"].",".$value.");"; }	
      					    			//if ($result["IPSLIGHT"]=="None") 	{	$command.='SetValue('.$result["OID"].",".$value.");"; }											
										}														
		      			    		$command.="IPSLogger_Dbg(__file__, 'Delay abgelaufen von ".$name."');";
				      		    	$result["COMMAND"]=$command;                                      
                                    }
                                else                                        // Gruppe Ein/Aus
                                    {
			    		            //IPSLogger_Dbg(__file__, 'Wert '.$name.' ist eine Gruppe. ');
                                    if ($result["MODULE"]=="IPSLight") 
                                        {
                                        $command.="IPSLight_SetGroupByName(\"".$name."\", false);\n";
                                        $result["OID"] = $this->lightManager->GetGroupIdByName($name);
                                        }
                                    else 
                                        {
                                        $command.="IPSHeat_SetGroupByName(\"".$name."\", false);\n";
                                        $result["OID"] = $this->heatManager->GetGroupIdByName($name);                                					
                                        }
                                    $result["TYPE"]="Group";                                         
                                    }
                                $result["IPSLIGHT"]="Group";                                
                                $result["COMMAND"]=$command;
                                $ergebnis .= $this->switchObject($result,$simulate);
                                break;                            
                          case "Program":
	    				        //IPSLogger_Dbg(__file__, 'Wert '.$name.' ist ein Programm. ');
                          	    if ($debug) echo "Hier ist die IPSLight/Heat Programm-Abarbeitung. Ergebnistyp: \n"; print_r($ergebnisTyp);
                                if ($result["MODULE"]=="IPSLight") $result["OID"] = $this->lightManager->GetProgramIdByName($name);
                                else $result["OID"] = $this->heatManager->GetProgramIdByName($name);
				    			if (isset($result["ON"]))
					    			{
						    		switch (strtoupper($result["ON"]))
							    		{
								    	case "START":
                                           if ($ergebnisTyp["MODULE"]=="IPSHeat")
                                                {
   									    	    $command.="IPSHeat_SetProgramName(\"".$name."\",0);\n";
					    					    if ($simulate==false) IPSHeat_SetProgramName($name,0);	
                                                }
                                           else     
                                                {
   									    	    $command.="IPSLight_SetProgramName(\"".$name."\",0);\n";
					    					    if ($simulate==false) IPSLight_SetProgramName($name,0);	
                                                }
    											break;										
	    								case "NEXT":
                                           if ($ergebnisTyp["MODULE"]=="IPSHeat")
                                                { 
												echo "IPSHeat_SetProgramNextByName($name).\n";                                       
    	    									$command.="IPSHeat_SetProgramName(\"".$name."\",0);\n";
			    		    					if ($simulate==false) IPSHeat_SetProgramNextByName($name);
                                                }
                                           else     
                                                {
   									    	    $command.="IPSLight_SetProgramName(\"".$name."\",0);\n";
					    					    if ($simulate==false) IPSLight_SetProgramNextByName($name);	
                                                }
				    							break;
				    					case "END":
					    				case "PREV":
						    			default:
							    			break;
								    	}
                                    }    
	    					    $result["COMMAND"]=$command;
    		    				$result["IPSLIGHT"]="Program";									
	    						//print_r($result);
                                break;                                
                           default:
                                break;
                            }
                        }
                    else
                        {
						/* Name nicht bekannt */
						$result["IPSLIGHT"]="None";
                        }
                    if (isset($result["MONITOR"]))          // übernimmt auch den  STATUS Wert, aber benötigt werden für switchObject result["ON"] und ["OFF"]
                        {
                        $ergebnisFormatted=str_replace("\n","",$ergebnis);
    					IPSLogger_Inf(__file__, "Autosteuerung Befehl MONITOR : Ergebnis $ergebnisFormatted Result: ".json_encode($result));
                        echo "Monitor geschaltet: Ergebnis $ergebnisFormatted Result: ".json_encode($result).".\n";    
                        }
					} 
				else        // weder result OID oder NAME ist gesetzt, nichts tun
					{
					}
				break;
            case "Selenium":            // neuer Bereich um Webserver anzusprechen
                $this->moduleSelenium($result);
                break;
            case "Gartensteuerung":            // andere Module ansteuern, hier Giessanlage
                $this->moduleGartensteuerung($result);
                break;                
			case "SamsungTV":
                $this->moduleSamsungTV($result); 
				break;
            case "EchoRemote": 
                $this->moduleEchoRemote($result);             	
                break;
			case "":			
				/* kein Modul definiert, auch nicht Default Wert, sicherheitshalber nichts machen 
				 * ausser wenn OID gesetzt ist, das funktioniert immer. 
				 */
				if (isset($result["OID"]) == true)
					{
					IPSLogger_Dbg(__file__, 'OID '.$result["OID"]);
					$result["IPSLIGHT"]="None";
					$command.="SetValue(".$result["OID"].",false);";
					$result["COMMAND"]=$command;
					$ergebnis .= self::switchObject($result,$simulate);					
					}			
				break;	
			default:
				/* nachschauen ob das gesuchte Modul überhaupt installiert ist */
				echo "Fehler in class Autosteuerung ExecuteCommand, Module ".$result["MODULE"]." nicht bekannt. Referenziert im Befehl ".json_encode($result)."\n";
				$instanzID=$this->availableModuleDevice($result["MODULE"],$result["DEVICE"]);				
				if ($instanzID !== false)
					{
					echo "Geraet ".$result["DEVICE"]." mit ID ".$instanzID." bekannt. Befehl : ".$result["COMMAND"]."\n";
					$this->log->LogMessage("ExecuteCommand;Module ".$result["MODULE"].";Geraet ".$result["DEVICE"]." mit ID ".$instanzID." bekannt. Befehl : ".$result["COMMAND"]);					
					switch ($result["MODULE"])
						{
						case "DenonAVRHTTP": 
							if ($simulate==false) DAVRH_SendHTTPCommand($instanzID,$result["COMMAND"]);
							break;
						case "SamsungTizen":
							$this->log->LogMessage("ExecuteCommand;Module ".$result["MODULE"]."; ".$instanzID."  ".$result["COMMAND"]);	
							if ($simulate==false) SamsungTizen_SendKeys($instanzID,$result["COMMAND"]);
							break;
						case "HarmonyHub":	
							/* noch Geraetenamen Instanz ermitteln */
							$DENONconfig=$this->DENONsteuerung->Configuration();
							$name=false;
							foreach ($DENONconfig as $device)
								{
								if ( ($result["MODULE"]==$device["TYPE"]) && ($result["DEVICE"]==$device["INSTANZ"]) ) $name=$device["NAME"];
								}
							print_r($DENONconfig);
							if ($name !== false)
								{
								$Harmony = @IPS_GetCategoryIDByName($name, $this->dataCategoryIdDenon);
								if ($Harmony !== false)
									{
									echo "HarmonyHub Verzeichnis innerhalb data.DENONsteuerung : ".$name."  liegt auf ".$Harmony." (".IPS_GetName($Harmony).") \n";
									$Childrens=IPS_GetChildrenIDs($Harmony);
									foreach ($Childrens as $children)
										{
										if ( (IPS_GetObject($children)["ObjectType"]==1) && (IPS_GetObject($children)["ObjectName"]==$result["NAME"]) )
											{
											$Device=IPS_getName($children);
											echo "HarmonyHub Geraet Verzeichnis innerhalb data.DENONsteuerung.".$name." liegt auf ".$children." (".IPS_GetName($children).") \n";
											if ($simulate==false) LHD_Send($children, $result["COMMAND"]);
											}
										}
									}
								}
							break;								
						default:
							break;		
						}
					}	
				else												
					{
					echo "Geraet ".$result["DEVICE"]." oder Module ".$result["MODULE"]." nicht bekannt.\n"; 
					}
				break;
			}
   		//IPSLogger_Inf(__file__, 'Aufruf execute, Ergebnis ist "'.$ergebnis.'"');
					
		/***********************************************************
		 *
		 * und dann gesprochen
		 *
		 * vordefinierte zwischen Hashtags gekennzeichnete Texte werden ausgewertet
		 * #WERT#  #WERTBOOL#  #CHANGE#
		 * nur Event Trigger Variablen vom Typ Variable werden ausgewertet. Es wird das Standard oder das Custom Profil ausgewertet
		 *
		 *****************/

		if (isset($result["SPEAK"]) == true)
			{
			/* parse Sprachtext auf eingebettete Variablen und ersetze sie mit echten Werten */
			$start=0;
			do {	/* alle # Werte bearbeiten */
				//echo "Bearbeite Text ab Pos ".$start." :".substr($result["SPEAK"],$start)."\n";
				$pos=strpos(substr($result["SPEAK"],$start),"#");
				$len=strpos(substr($result["SPEAK"],$start+$pos+1),"#");
				if ( ( $pos !== false) && ( $len !== false) )
					{
					/* gültiger Wert zwischen zwei # Zeichen erkannt */
					$var=strtoupper(substr($result["SPEAK"],$start+$pos+1,$len));
					//echo "  eingebettete Variable ".$var." Pos : ".$pos." Len ".$len." erkannt. \n";
					$part1=substr($result["SPEAK"],0,$start+$pos);
					$part2=substr($result["SPEAK"],$start+$pos+$len+2);
					switch ($var)
						{
                        case "ZIEL":
                            $wert=$this->getSpeakWert($result["OID"],GetValue($result["OID"]));
                            break;
						case "WERT":
                            $wert=$this->getSpeakWert($result["SOURCEID"],$result["STATUS"]);
							break;
						case "WERTBOOL":
							if ( (IPS_GetVariable($result["SOURCEID"])["VariableType"])==2)
								{
								$temperatur=$result["STATUS"];
								$wert=floor($temperatur)." Komma ".floor(($temperatur-floor($temperatur))*10);
								}
							else $wert=($result["SOURCEID"]?"Aus":"Ein");
							break;
						case "":
							$wert=GetValueFormatted($result["SOURCEID"]);
							break;	
						case "CHANGE":
							//$wert="geändert";
                            $wert="geendert";
							if ( isset($result["OLDSTATUS"]) )
								{
								if ($result["STATUS"]>$result["OLDSTATUS"]) 
                                    {
                                    //$wert="erhöht";
                                    $wert="gestiegen";
                                    }
								if ($result["STATUS"]<$result["OLDSTATUS"]) $wert="gesenkt";
								}
							break;
						default:
							break;
						}
					$result["SPEAK"]=$part1.$wert.$part2;	
					$start+=$pos+strlen($wert);					
					//echo "   ".$var." Pos : ".$pos." Len ".$len."\n";
					}
				else $pos = false;	/* sicherheitshalber hier Ende festlegen wenn nur ein # erkannt wurde */	
				}  while ($pos !== false);
    		//IPSLogger_Inf(__file__, 'Aufruf execute '.json_encode($result));
			
			if ($result["SWITCH"]===true)			/* nicht nur die Schaltbefehle mit If Beeinflussen, auch die Sprachausgabe */
				{
				if ( ( (isset($result["FORCE"])) && ($result["FORCE"]==true) ) || 
                           ( ( (self::isitsleep() == false) || (self::getFunctions("SilentMode")["VALUE"] == 0) ) &&  (self::getFunctions("SilentMode")["VALUE"] != 1) ) )
					{
                    //print_r($result);
					if ( isset($result["LOUDSPEAKER"]) )
						{
						if ($debug) echo "   Es wird am Amazon Echo ".IPS_GetName($result["LOUDSPEAKER"])." gesprochen : ".$result["SPEAK"]."\n";
                       	IPSLogger_Inf(__file__, 'Es wird am Amazon Echo '.IPS_GetName($result["LOUDSPEAKER"]).' gesprochen : '.$result["SPEAK"]);
						if ($simulate==false) 
                            {
                            //EchoRemote_TextToSpeech($result["LOUDSPEAKER"], $result["SPEAK"]);
                            tts_play($result["LOUDSPEAKER"],$result["SPEAK"],'',2); //tts_play kann mehrere Lautsprecher
                            }
                        }																																																					
					else
                        { 
					    if ($debug) echo "  Es wird am Default Lautsprecher gesprochen : ".$result["SPEAK"]."\n"; 
                       	IPSLogger_Inf(__file__, 'Es wird am Default Lautsprecher gesprochen : '.$result["SPEAK"]);
                        if ($simulate==false) tts_play(1,$result["SPEAK"],'',2);
						}
					}	
				}
			}           // ende Speak
		$result["COMMENT"]=$ergebnis;			
		return ($result);							
		}

    /* neue Selenium Ansteuerung, als Teil von ExecuteCommand
     * result["NAME"]
     * result["DEVICE"]
     * result["COMMAND"]
     *
     * module:SamsungTizen,device:Wohnzimmer SamsungTizen,name:none,command:KEY_POWERON
     * module:HarmonyHub,device:Logitech Wohnzimmer Harmony,name:Samsung TV,command:PowerOn
     * module:Selenium,name:Iiyama,device:Wohnzimmer,comman:PowerOn
     */
    private function moduleSelenium(&$result)
        {
        if ( isset($this->installedModules["Guthabensteuerung"] ) )
            {
            echo "moduleSelenium aufgerufen mit ".$result["DEVICE"]." ".$result["NAME"]." ".$result["COMMAND"].":\n";
            IPSUtils_Include ("Guthabensteuerung_Library.class.php","IPSLibrary::app::modules::Guthabensteuerung");
            IPSUtils_Include ("Selenium_Library.class.php","IPSLibrary::app::modules::Guthabensteuerung");
            IPSUtils_Include ("Guthabensteuerung_Configuration.inc.php","IPSLibrary::config::modules::Guthabensteuerung");
            $guthabenHandler = new GuthabenHandler(true,true,true);         // Steuerung für parsetxtfile
            $seleniumHandler = new SeleniumHandler();           // Selenium Test Handler, false deaktiviere Ansteuerung von webdriver für Testzwecke vollstaendig
            $configSelenium = $guthabenHandler->getGuthabenConfiguration()["Selenium"];
            print_R($configSelenium);
            $seleniumOperations = new SeleniumOperations(); 

            switch (strtoupper($result["DEVICE"]))
                {
                case "IIYAMA":
                    $configTabs=array(
                        "Hosts" => array(
                                "IIYAMA"   =>  array (
                                    "URL" => "10.0.1.42",
                                    "CLASS"     => "SeleniumIiyama", 
                                    "CONFIG"    => array(                   // ohne Config wird zum Beispiel auch nicht die URL verfügbar sein
                                                "Power" => "On"             // oder Standby
                                                    ),                   
                                                ),
                                        ),
                                );
                    if (Strtoupper($result["COMMAND"])=="POWEROFF")  $configTabs["Hosts"]["IIYAMA"]["CONFIG"]["Power"] = "Off";     // anderen Wert überschreiben, Default is On
                    $seleniumOperations->automatedQuery(false,$configTabs["Hosts"],true);          // true debug, $webDriverName false for default
                    break;
                default:
                    break;
                }
            }
        }


    /* neue Gartensteuerung Ansteuerung, als Teil von ExecuteCommand
     * result["NAME"]               nicht verwendet
     * result["DEVICE"]             nicht verwendet
     * result["COMMAND"]            Start, Stopp, Weiter, Zurueck, Kreis1..Kreis6 etc.
     *
     * übernimmt die Funktionen von Webfront_Control
     *
     * module:SamsungTizen,device:Wohnzimmer SamsungTizen,name:none,command:KEY_POWERON
     * module:HarmonyHub,device:Logitech Wohnzimmer Harmony,name:Samsung TV,command:PowerOn
     * module:Selenium,name:Iiyama,device:Wohnzimmer,comman:PowerOn
     */
    private function moduleGartensteuerung(&$result)
        {
        if ( isset($this->installedModules["Gartensteuerung"] ) )
            {
            echo "module Gartensteuerung aufgerufen: ".$result["COMMAND"]."\n";
            //echo "module Gartensteuerung aufgerufen mit ".$result["DEVICE"]." ".$result["NAME"]." ".$result["COMMAND"].":\n";
            IPSUtils_Include ('Gartensteuerung_Configuration.inc.php', 'IPSLibrary::config::modules::Gartensteuerung');
            IPSUtils_Include ('Gartensteuerung_Library.class.ips.php', 'IPSLibrary::app::modules::Gartensteuerung');
            $gartensteuerung = new GartensteuerungControl();         // Steuerung 
            switch (strtoupper($result["COMMAND"]))
                {
                case "START":
                    echo "Start aufgerufen.\n";
                    $gartensteuerung->start();
                    break;
                }    
            /*
            $seleniumHandler = new SeleniumHandler();           // Selenium Test Handler, false deaktiviere Ansteuerung von webdriver für Testzwecke vollstaendig
            $configSelenium = $guthabenHandler->getGuthabenConfiguration()["Selenium"];
            print_R($configSelenium);
            $seleniumOperations = new SeleniumOperations(); 

            switch (strtoupper($result["DEVICE"]))
                {
                case "IIYAMA":
                    $configTabs=array(
                        "Hosts" => array(
                                "IIYAMA"   =>  array (
                                    "URL" => "10.0.1.42",
                                    "CLASS"     => "SeleniumIiyama", 
                                    "CONFIG"    => array(                   // ohne Config wird zum Beispiel auch nicht die URL verfügbar sein
                                                "Power" => "On"             // oder Standby
                                                    ),                   
                                                ),
                                        ),
                                );
                    if (Strtoupper($result["COMMAND"])=="POWEROFF")  $configTabs["Hosts"]["IIYAMA"]["CONFIG"]["Power"] = "Off";     // anderen Wert überschreiben, Default is On
                    $seleniumOperations->automatedQuery(false,$configTabs["Hosts"],true);          // true debug, $webDriverName false for default
                    break;
                default:
                    break;
                } */
            }
        }

    /* alte SamsungTV Ansteuerung, als Teil von ExecuteCommand
     */
    private function moduleSamsungTV(&$result)
        {
				/* Fernseher der alten Generation behandlen, hier gibt es kein Modul, mach ich direkt hier */
				$DENONconfig=$this->DENONsteuerung->Configuration($result["NAME"]);
				if ($DENONconfig !== false)
					{
					//print_r($DENONconfig);
					$instanzID=$this->availableModuleDevice("Client Socket",$result["DEVICE"]);
					if ($instanzID !== false)
						{
						echo "Geraet ".$result["DEVICE"]." mit ID ".$instanzID." bekannt. Befehl : ".$result["COMMAND"]."\n";
						if (isset($DENONconfig["IPADRESSE"])==true)
							{
							$ping = Sys_Ping($DENONconfig["IPADRESSE"], 1000);
							if ($ping ==false)
								{
							    echo "<FONT SIZE='+3' COLOR=red><br>FERNSEHER REAGIERT NICHT</FONT>\n";
								$this->log->LogMessage("ExecuteCommand; Samsung TV reagiert nicht auf sys_ping.");		
							    }
							else
								{
								$samsungstatus = IPS_GetInstance($instanzID);
								if ($samsungstatus['InstanceStatus']>102)
									{
								    CSCK_SetOpen($instanzID, true);
								    IPS_ApplyChanges($instanzID);
								    $samsungstatus = IPS_GetInstance($instanzID);
								    if ($samsungstatus['InstanceStatus']>102)
										{
								        echo "<FONT SIZE='+3' COLOR=red><br>FERNSEHER REAGIERT NICHT</FONT>";
										$this->log->LogMessage("ExecuteCommand; Samsung TV reagiert nicht auf Open Socket.");		
        								}
									else
										{
										if ($simulate==false)
											{
											$src = "10.0.0.145"; 			/* ip des IP Symcon, dummy Wert zur Wiedererkennung */
											$mac = "e4-e0-c5-25-66-27"; /* mac des IP Symcons, dummy Wert zur Wiedererkennung */	
											$remote = "Perl Samsung Remote";	/* Name der Fernbedienung, erscheint am Fernseher und muss quittiert werden */	
											$app="iphone..iapp.samsung";		/* tut so als wäre IPS ein iPhone */
											$tv = "UE55C6700"; 			// iphone.UE55C6700.iapp.samsung										
											$key=$result["COMMAND"];
																												
											CSCK_SetOpen($instanzID, true);
											$msg = chr(0x64).chr(0x00).chr(strlen(base64_encode($src))).chr(0x00).base64_encode($src).chr(strlen(base64_encode($mac))).chr(0x00).base64_encode($mac).chr(strlen(base64_encode($remote))).chr(0x00).base64_encode($remote);
											$pkt = chr(0x00).chr(strlen($app)).chr(0x00).$app.chr(strlen($msg)).chr(0x00).$msg;
											CSCK_SendText($instanzID,$pkt);
											$this->log->LogMessage("ExecuteCommand; Send Data to Samsung TV ".$instanzID.": ".$app." ".$src." ".$mac."  ".$remote.".");		

											$msg = chr(0x00).chr(0x00).chr(0x00).chr(strlen(base64_encode($key))).chr(0x00).base64_encode($key);
											$pkt = chr(0x00).chr(strlen($tv)).chr(0x00).$tv.chr(strlen($msg)).chr(0x00).$msg;
											CSCK_SendText($instanzID,$pkt);
											$this->log->LogMessage("ExecuteCommand; Send Data to Samsung TV ".$instanzID.": ".$tv." ".$key.".");		
	
											CSCK_SetOpen($instanzID, false);
											}										
										}	
									}								
								//print_r($samsungstatus);
								}		
							}	
						}
					else												
						{
						echo "Geraet ".$result["DEVICE"]." nicht bekannt.\n"; 
						}																					
					}
				else 
					{
					echo "Geraet ".$result["NAME"]." in DENONsteuerung Config nicht eingetragen.\n";
					$DENONconfig=$this->DENONsteuerung->Configuration();
					if ($DENONconfig !== false)
						{
						print_r($DENONconfig);
						}
					}            
        }

    /* beim Abarbeiten der Befehle wird manchmal auf ein Module verwiesen, hier abarbeiten
     * es wird die Variable $result als Link übergeben. Änderungen werden direkt drinnen gemacht.
     */
    private function moduleEchoRemote(&$result)
        {
        IPSUtils_Include ("EvaluateHardware_DeviceList.inc.php","IPSLibrary::config::modules::EvaluateHardware");              // umgeleitet auf das config Verzeichnis, wurde immer irrtuemlich auf Github gestellt
        $hardware = new Hardware();           // in Hardware_Library definiert, entsprechendes include machen
        $deviceListFiltered = $hardware->getDeviceListFiltered(deviceList(),["Type" => "EchoControl", "TYPEDEV" => "TYPE_LOUDSPEAKER"],false);     // true with Debug
        //echo "Ausgabe aller Geräte mit Type EchoControl und TYPEDEV TYPE_LOUDSPEAKER:\n";
        $echos = array();
        foreach ($deviceListFiltered as $name => $device) 
            {
            echo "   ".str_pad($name,35)."    ".$device["Instances"][0]["OID"]."\n";
            $echos[]=$device["Instances"][0]["OID"];
            }

        }


    private function getSpeakWert($oid, $value, $debug=false)   
        {
		$typObj=IPS_GetObject($oid)["ObjectType"];
		$formWert="";
		$text = "Speak Wert ".$value." von OID ".$oid." (".IPS_GetName($oid).") vom Typ ".$typObj."   (";
		//Objekt-Typ (0: Kategorie, 1: Instanz, 2: Variable, 3: Skript, 4: Ereignis, 5: Media, 6: Link)
		switch ($typObj)
			{
								case 0: $text .= "Kategorie"; break;
								case 1: $text .= "Instanz"; break;
								case 2: 
									$text .= "Variable->"; 
									$typWert=IPS_GetVariable($oid)["VariableType"];
									switch ($typWert)
										{
										case 0: $text .= "Boolean"; break;
										case 1: $text .= "Integer"; break;
										case 2: $text .= "Float"; break;
										case 3: $text .= "String"; break;
										default:  $text .= "unknown"; break;
										}
									$formWert=IPS_GetVariable($oid)["VariableProfile"].IPS_GetVariable($oid)["VariableCustomProfile"];										
									break;
								case 3: $text .= "Skript"; break;
								case 4: $text .= "Ereignis"; break;
								case 5: $text .= "Media"; break;
								case 6: $text .= "link"; break;
								default:  $text .= "unknown"; break;
			}
		if ($typObj==2)
								{
								/* Sprachausgabe einer Variable	*/
								if ($formWert == "") $text .= ")\n";	
								else $text .= "   Profil ".$formWert." , formatiert \"".GetValueFormatted($oid)."\")\n";
								if ($typWert==2)
									{
									/* vom Typ Float */
									$temperatur=$value;
									$wert=floor($temperatur)." Komma ".floor(($temperatur-floor($temperatur))*10);
									}
								else $wert=$value;
								switch ($formWert)
									{
									case "~Temperature":
									case "Temperatur":
										$wert.=" Grad";
										break;
									default: 
										$wert = GetValueFormatted($oid);
										break;
									}																				
								//echo "   ".$var." Pos : ".$pos." Len ".$len."\n";
								}
		else $wert="Achtung Fehler, Wert ist keine Variable";
        if ($debug) echo $text;    
        return ($wert);
        }

	private function availableModuleDevice($module,$device)
		{
		$instanzID=false;
		if (isset($this->availableModules[$module]) == true)
			{
			$gid=$this->availableModules[$module];
			echo "Module ".$module." mit GUID ".$gid." bekannt.\n";
			$instanzlist=(IPS_GetInstanceListByModuleID($gid));
			foreach ($instanzlist as $instanz)
				{
				if ($device==IPS_GetName($instanz)) $instanzID=$instanz;
				}
			if ($instanzID !== false)
				{
				//echo "Geraet ".$device." mit ID ".$instanzID." bekannt.\n";
				}
			else												
				{
				echo "Geraet ".$device." nicht bekannt.\n"; 
				}
			}
		else
			{
			echo "Module ".$module." nicht bekannt.\n";
			}		
		return $instanzID;
		}

	/* Autosteuerung::switchObject
     *
	 * hier wird geschaltet. Funktion funktioniert für Modul IPSLight und IPSHeat
     * wenn SWITCH true ist und zumindest ON oder OFF gesetzt sind dann gehts weiter:
	 * nutzt switchObjectNow und erstellt am Ende einen UNDO Befehl für DELAY aus dem Ergebnis
     *
	 * abhängig von IF Befehlsauswertung, also nur wenn SWITCH true ist
	 *
	 * Wenn ON oder OFF gesetzt ist:
	 *   ON/OFF auf false: Switch, Group oder Value auf false setzen
	 *   ON/OFF auf true:  Switch, Group oder Value auf true setzen
	 *
	 * benötigt wird innerhalb von result die keys "SWITCH", "ON", "OFF", "IPSLIGHT", "MODULE", "NAME", "OID", "VALUE_ON", "VALUE_OFF"
     *
     * switchObjectNow wird aufgerufen, Parameter sind result MODULE, IPSLIGHT und TYPE. COMMAND ist der Rückgängig Befehl
     *      MODULE ist IPSLIGHT oder IPSHEAT
     *      IPSLIGHT ist None, Switch, Group, Program
     *      TYPE ist None, Switch, Group oder #LEVEL, #COLOR etc.
     *
     *      SWITCH|GROUP mit SWITCH|GROUP oder #LEVEL etc. NONE ist nichts tun
	 *
	 *******************************************************/
	 
	private function switchObject(array &$result,$simulate=false,$debug=false)
		{
        if ($debug) echo "Autosteuerung::SwitchObject mit ".json_encode($result)." aufgerufen. \n";
		$ergebnis=""; $undo="";
		//IPSLogger_Inf(__file__, 'SwitchObject :  '.json_encode($result));	
		if ($result["SWITCH"]===true)
			{
			if (isset($result["ON"])==true)
				{
				$result["ON"]=strtoupper($result["ON"]);
				if ($result["ON"]=="FALSE")
					{
					if ($simulate==false)			/* Bei simulate nicht schalten */
						{
						$undo = $this->switchObjectNow($result,false);
						}
					else $ergebnis .= "Set Switch, Group or Value auf false.\n";
					}	
				if ($result["ON"]=="TRUE")
					{
					if ($simulate==false)			/* Bei simulate nicht schalten */
						{
						$undo = $this->switchObjectNow($result,true,$debug);											
						}
					else 
                        {
                        if (isset($result["NAME"])) $ergebnis .= "Set ".$result["NAME"]." (".$result["IPSLIGHT"].") Switch, Group or Value auf true und Level auf Wert (ON).\n";
                        else $ergebnis .= "Set ".$result["OID"]." (".$result["IPSLIGHT"].") Switch, Group or Value auf true und Level auf Wert (ON).\n";
                        }
					}
				}	
			if (isset($result["OFF"])==true)
				{
				$result["OFF"]=strtoupper($result["OFF"]);					
				if ($result["OFF"]=="FALSE")
					{
					if ($simulate==false)			/* Bei simulate nicht schalten */
						{	
						$undo = $this->switchObjectNow($result,false);                           
						}
					else $ergebnis .= "Set Switch, Group or Value auf false.\n";
					}
				if ($result["OFF"]=="TRUE")
					{
					if ($simulate==false)			/* Bei simulate nicht schalten */
						{
						$undo = $this->switchObjectNow($result,true);	
						}
					else $ergebnis .= "Set ".$result["NAME"]." Switch, Group or Value auf true und Level auf Wert (OFF).\n";	
					}
				}
			}
        if ($simulate) 
            {
            if ($debug) echo "SwitchObject Ergebnis : \"$ergebnis\" \n";
            }
		else 
			{
			$ergebnis.= "SwitchObject Undo with ".str_replace("\n","",$undo);
			if ($debug) echo "   Ergebnis (Simulate ".($simulate?"Yes":"No").($debug?",Debug":"")."): \"$ergebnis\"   \n";
			}
		$result["UNDO"]=$undo;			// auch wenn Simulate ist die DIM und DELAY Funktionen austesten
   		//IPSLogger_Inf(__file__, 'Switch Object '.json_encode($result));

		return($ergebnis);		
		}

	/* Autosteuerung::switchObjectNow
     *
     * Jetzt wirklich schalten, es muss das ganze result übergeben werden, und ob ein oder aus 
     * Parameter sind result MODULE, IPSLIGHT und TYPE. COMMAND ist der Rückgängig Befehl
     *      MODULE ist None,IPSLight oder default: IPSHeat
     *      IPSLIGHT ist None, Switch, Group, Program
     *      TYPE ist None, Switch, Group oder #LEVEL, #COLOR etc.
     *
     *      SWITCH|GROUP mit SWITCH|GROUP oder #LEVEL etc. NONE ist nichts tun	 
     *
     * Hue Groups sind ein Switch, nicht das gleiche wie IPSHeat Groups
     *
	 * benötigt werden innerhalb von result die keys "ON", "OFF", "IPSLIGHT", "MODULE", "NAME", "OID", "VALUE_ON", "VALUE_OFF"
     *
     *  IPSLIGHT==None          SetValue OID
     *  Rest abhängig vom MODULE
     *
	 * verwendet zum Beispiel IPSHeat_SetSwitchByName
     *
	 */
	
	private function switchObjectNow($result,$state,$debug=false)
		{
        //IPSLogger_Inf(__file__, 'switchObjectNow('.$result["NAME"].','.$state.')'."  Result: ".json_encode($result));	
        //echo "Autosteuerung::switchObjectNow mit ".json_encode($result)." und Status ".($state?"true":"false")." aufgerufen.\n";
		$undo=""; 
		//$value=0;		// wenn Variable undefined ist, liegt ein Fehler vor, doch noch so radikal debuggen
		if ( (isset($result["ON"])==true) && (isset($result["VALUE_ON"])==true) )  $value=$result["VALUE_ON"];
		if ( (isset($result["OFF"])==true) && (isset($result["VALUE_OFF"])==true) )   $value=$result["VALUE_OFF"];
		
        if ($result["IPSLIGHT"]=="None") 	
            {	
            SetValue($result["OID"],$state);
            $undo.="SetValue(".$result["OID"].",".($state?"false":"true").");"; 
            }
        elseif ($result["MODULE"]=="IPSLight")              // IPSLight, depricated
            {
            if ($result["IPSLIGHT"]=="Group") 	
                {
                if ($result["TYPE"]=="Group")                                    	
                    {                    	
                    IPSLight_SetGroupByName($result["NAME"],$state); 
                    $undo.='IPSLight_SetGroupByName("'.$result["NAME"].'",'.($state?"false":"true").");";
                    }
                if ($result["TYPE"]=="#LEVEL") 	
                    {
                    IPSLight_SetGroupByName($result["NAME"]."#Level",$value);                           // Routine bleibt gleich, passt sich an Namen an
                    $undo.='IPSLight_SetGroupByName("'.$result["NAME"].'#Level",'.$value.");";      
                    }                    
                if ($result["TYPE"]=="#COLOR") 	
                    {
                    IPSLight_SetGroupByName($result["NAME"]."#Color",$value);                           // Routine bleibt gleich, passt sich an Namen an
                    $undo.='IPSLight_SetGroupByName("'.$result["NAME"]."#Color".'",'.$value.");";
                    }                    
                }
            elseif ($result["IPSLIGHT"]=="Switch") 	
                {
                if ($result["TYPE"]=="Switch")                                    	
                    {
                    IPSLight_SetSwitchByName($result["NAME"],$state); 
                    $undo.='IPSLight_SetSwitchByName("'.$result["NAME"].'",'.($state?"false":"true").");";
                    }
                if ($result["TYPE"]=="#COLOR") 	
                    {
                    if ($State) $this->lightManager->SetRGB($result["OID"], $value);
                    else $undo.='$lightManager->SetRGB("'.$result["OID"].'",'.$value.");";	 
                    }
                if ($result["TYPE"]=="#LEVEL") 	
                    {	
                    if ($State) $this->lightManager->SetValue($result["OID"], $value);
                    else $undo.='$lightManager->SetValue("'.$result["OID"].'",'.$value.");"; 
                    }
                }						
            }
        else                // IPSHeat or default
            {
            echo "Autosteuerung::switchObjectNow (IPS_Heat) mit Status ".($state?"true":"false")." aufgerufen (".json_encode($result).").\n";
            if ($result["IPSLIGHT"]=="Group")  	
                {
                if ($result["TYPE"]=="Group")                                    	
                    {                     
                    //IPSLogger_Inf(__file__, 'IPSHeat_SetGroupByName('.$result["NAME"].','.$state.')');	
                    IPSHeat_SetGroupByName($result["NAME"],$state); 
                    $undo.='IPSHeat_SetGroupByName("'.$result["NAME"].'",'.($state?"false":"true").");";
                    }
                if ($result["TYPE"]=="#LEVEL") 	
                    {
                    //IPSLogger_Inf(__file__, 'IPSHeat_SetGroupByName('.$result["NAME"].'#Level,'.$value.')');
                    IPSHeat_SetGroupByName($result["NAME"]."#Level",$value);                           // Routine bleibt gleich, Funktion passt sich an Namen an
                    $undo.='IPSHeat_SetGroupByName("'.$result["NAME"]."#Level".'",'.$value.");";      
                    }                    
                if ($result["TYPE"]=="#COLOR") 	
                    {
                    //IPSLogger_Inf(__file__, 'IPSHeat_SetGroupByName('.$result["NAME"].'#Color,'.$value.')');
                    IPSHeat_SetGroupByName($result["NAME"]."#Color",$value);                           // Routine bleibt gleich, Funktion passt sich an Namen an
                    $undo.='IPSHeat_SetGroupByName("'.$result["NAME"]."#Color".'",'.$value.");";
                    }                 
                }
            elseif ($result["IPSLIGHT"]=="Switch")	
                {	
                if ($result["TYPE"]=="Switch")
                    {
                    if ($debug) echo '   Aufruf IPSHeat_SetSwitchByName("'.$result["NAME"].'",'.($state?"true":"false").");";								
                    IPSHeat_SetSwitchByName($result["NAME"],$state); 
                    $undo.='IPSHeat_SetSwitchByName("'.$result["NAME"].'",'.($state?"false":"true").");";				// wegen undo genau umgekehrt aufloesen
                    } 
                if ($result["TYPE"]=="#COLOR") 	
                    {	
                    if ($debug) echo '   Aufruf HeatManager SetRGB('.$result["OID"].','.$value.");";		
                    if ($state) $this->heatManager->SetRGB($result["OID"], $value); 
                    else $undo.='$heatManager->SetRGB("'.$result["OID"].'",'.$value.");";	 
                    }	
                if ($result["TYPE"]=="#LEVEL") 	
                    {
                    if ($debug) echo '   Aufruf HeatManager SetValue('.$result["OID"].','.$value."); State $state \n";	
                    if (isset($result["COMMAND"])) $undo .= $result["COMMAND"];	
                    if ($state) 
                        {
                        IPSHeat_SetSwitchByName($result["NAME"],$state);                    // zumindest einmal einschalten, wenn Level nicht mehr automatisch einschaltet
                        $this->heatManager->SetValue($result["OID"], $value); 
                        }
                    else $undo.='    $heatManager->SetValue("'.$result["OID"].'",'.$value.");";	 
                    }	
                }
            }
		return ($undo);
		}
		
	/* Autosteuerung::timerCommand
     * Zusammenfassung der Befehle, die nach der execute Funktion kommen 
     *
	 * Timer wird einmal aufgerufen um nach Ablauf wieder den vorigen Zustand herzustellen.
	 * Bei DIM Befehl anders, hier wird der unter DIM#LEVEL definierte Zustand während der Zeit DIM#DELAY versucht zu erreichen
	 * 
	 * Delay ist davon unabhängig und kann zusätzlich verwendet werden
	 * "DELAY":720,"DELAY#CHECK":true
     *
     * DELAY#CHECK ist eine Sonderfunktion, nach Ablauf der Zeit prüfen ob Bedingung noch gültig, wenn nicht mehr gültig, Switch und Timer ausschalten. 
     *
	 * nur machen wenn if condition erfüllt ist, andernfalls wird der Timer ueberschrieben
     * Erster Parameter ist der decompilierte Befehl:
     *      nur wenn SWITCH true
     *          Befehl DIM
     *          Befehl DELAY
     *          sonst nichts tun, return Ergebnis, Leerzeile wenn nix passiert ist
     */

	public function timerCommand($result,$simulate=false,$ipslogger='IPSLogger_Dbg',$debug=false)
		{
        //echo "Aufruf timerCommand mit :".json_encode($result)."\n";
        $ergebnis="";
		if ($result["SWITCH"]===true)
			{
			if (isset($result["DIM"])==true)
				{
                if ($debug) echo "Aufruf timerCommand für DIM mit :".json_encode($result)."\n";
				$ergebnis .= "Execute Command Dim mit Level : ".$result["DIM#LEVEL"]." und Time : ".$result["DIM#TIME"]." Ausgangswert : ".$result["VALUE_ON"]." für OID ".$result["OID"];
				$value=(integer)(($result["DIM#LEVEL"]-$result["VALUE_ON"])/10);
				$time=(integer)($result["DIM#TIME"]/10);
				$EreignisID = $this->getEventTimerID($result["NAME"]."_EVENT_DIM");

                if ($result["MODULE"]=="IPSHeat")
                    {
    				$befehl="include(IPS_GetKernelDir().\"scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php\");\n";
	    			$befehl.='$value=$heatManager->GetValue('.$result["OID"].')+'.$value.";\n";
		    		$befehl.='if ($value<=('.$result["DIM#LEVEL"].')) {'."\n";
			    	$befehl.='  $heatManager->SetValue('.$result["OID"].',$value); } '."\n".'else {'."\n";
				    $befehl.='  IPS_SetEventActive('.$EreignisID.',false);}'."\n";
				    $befehl.=$ipslogger.'(__file__, "Timer Switch Command Dim '.$result["NAME"].' mit aktuellem Wert : ".$value."   ");'."\n";
                    }
                else
                    {                    
    				$befehl="include(IPS_GetKernelDir().\"scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php\");\n";
	    			$befehl.='$value=$lightManager->GetValue('.$result["OID"].')+'.$value.";\n";
		    		$befehl.='if ($value<=('.$result["DIM#LEVEL"].')) {'."\n";
			    	$befehl.='  $lightManager->SetValue('.$result["OID"].',$value); } '."\n".'else {'."\n";
				    $befehl.='  IPS_SetEventActive('.$EreignisID.',false);}'."\n";
				    $befehl.=$ipslogger.'(__file__, "Timer Switch Command Dim '.$result["NAME"].' mit aktuellem Wert : ".$value."   ");'."\n";
                    }
                if ($debug) 
                    {
                    echo "===================\n".$befehl."\n===================\n";
				    echo "   Script für Timer für Register \"".$result["IPSLIGHT"]."\" : ".str_replace("\n","",$result["COMMAND"])."\n";
				    echo "   Script für Timer für Register \"".$result["IPSLIGHT"]."\" : ".str_replace("\n","",$befehl)."\n";
                    }
				/* Timer wird insgesamt 10 mal aufgerufen, d.h. increment ist Differenz aktueller Wert zu Zielwert. Zeit zwischen den Timeraufrufen ist delay durch 10 */		
				if ($simulate==false)
					{
					$this->setDimTimer($result["NAME"],$time,$befehl);
					}
				}
			if (isset($result["DELAY"])==true)
				{
				if ($result["DELAY"]>0)
					{
					if ( (isset($result["DELAY#CHECK"])) && ($result["DELAY#CHECK"]==true) )        // DELAY#CHECK ist oft gesetzt obwohl der Zustand false ist
						{
                        if ($result["UNDO"] != "")
                            {
                            echo "Aufruf timerCommand für DELAY#CHECK mit :".json_encode($result)."\n";
                            $EreignisID = $this->getEventTimerID($result["NAME"]."_EVENT_DIM");		// damit der richtige Timer deaktiviert wird				
                            $befehl="include(IPS_GetKernelDir().\"scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php\");\n";
                            $befehl.='if (GetValue('.$result["SOURCEID"].")==false) {\n";
                            $befehl.='  IPS_SetEventActive('.$EreignisID.',false);'."\n";
                            $befehl.='  '.$result["UNDO"]."\n";
                            $befehl.='  '.$ipslogger.'(__file__, "Timer Switch Command Delay '.$result["NAME"].' mit aktuellem Wert : false, wird ausgeschaltet "); }'."\n";
                            $befehl.='else '.$ipslogger.'(__file__, "Timer Switch Command Delay '.$result["NAME"].' mit aktuellem Wert : true, bedeutet retrigger ");'."\n";
                            $ergebnis .= "Execute Command Delay#Check , Script für Timer ".$result["NAME"]." für Register \"".$result["IPSLIGHT"]."\" : ".str_replace("\n","",$befehl);
                            echo $befehl;
                            //print_r($result);
                            if ($simulate==false)
                                {
                                $this->setDimTimer($result["NAME"],$result["DELAY"],$befehl);           // richtige Implementierung, alle Delay Sekunden nachschauen obs noch passt
                                IPSLogger_Dbg(__file__, "timerCommand für Timer ".$result["NAME"]." Funktion DELAY#CHECK mit gültigem Undo Befehl ".$result["UNDO"]." erkannt.");
                                //$this->setEventTimer($result["NAME"],$result["DELAY"],$result["COMMAND"]);        // nur ein einmaliger Timer aufruf
                                }
                            }
                        else 
                            {
                            echo "timerCommand für Timer ".$result["NAME"]." Funktion DELAY#CHECK mit ungültigem Undo Befehl erkannt.\n";
                            print_r($result);
                            IPSLogger_Dbg(__file__, "timerCommand für Timer ".$result["NAME"]." Funktion DELAY#CHECK mit ungültigem Undo Befehl erkannt.");   
                            }
						}
					else
						{
                        if ($debug) echo "Aufruf timerCommand für DELAY mit :".json_encode($result)."\n";
						$ergebnis .= "Execute Command Delay, Script für Timer ".$result["NAME"]." für Register \"".$result["IPSLIGHT"]."\" : ".str_replace("\n","",$result["COMMAND"]);
						//print_r($result);
						if ($simulate==false)
							{
							$this->setEventTimer($result["NAME"],$result["DELAY"],$result["COMMAND"]);
							}
						}
					}	
				}
			}
        if ($debug) echo "timerCommand: $ergebnis.\n";	
        return($ergebnis);
        }

    /**********************************************************
     * Vereinfachung der Timeransteuerung in der AWS 
     *
     * Funktion hier zusammengefasst. So angelegt dass es immer noch für ISPLight und IPSHEat Module funktioniert.
     *
     *************************************/    

    public function switchAWS($switch, $scene, $debug=false)
        {
        $status=false;
        // CreateVariable ($Name, $Type ( 0 Boolean, 1 Integer 2 Float, 3 String) , $ParentId, $Position=0, $Profile="", $Action=null, $ValueDefault='', $Icon='') 
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$statusID  = CreateVariableByName($this->AnwesenheitssimulationID,$scene["NAME"]."_Status", 1,"AusEin");            
		$counterID = CreateVariableByName($this->AnwesenheitssimulationID,$scene["NAME"]."_Counter",1,"");            		
		if ( strtoupper($scene["TYPE"]) == "AWS" )  $text="AWS für ";
        else $text="TIMER für ";
        if ($switch)
            {
            /* IPS_Light/Heat einschalten. timer schaltet selbsttaetig wieder aus */
			SetValue($statusID,true);            
			if (isset($scene["EVENT_IPSLIGHT"]))
				{
				$text.='IPSLight Switch '.$scene["EVENT_IPSLIGHT"].' einschalten. ';
				$this->log->LogMessage($text.json_encode($scene));
				IPSLight_SetSwitchByName($scene["EVENT_IPSLIGHT"], true);
				$command='include(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php");'."\n".'SetValue('.$statusID.',false);'."\n".'IPSLight_SetSwitchByName("'.$scene["EVENT_IPSLIGHT"].'", false);'."\n".'$log_Autosteuerung->LogMessage("Befehl Timer für IPSLight Schalter '.$scene["EVENT_IPSLIGHT"].' wurde abgeschlossen.");';
				}
			elseif (isset($scene["EVENT_IPSLIGHT_GRP"]))
                {
                $text.='IPSLight Group '.$scene["EVENT_IPSLIGHT_GRP"].' einschalten. ';
                $this->log->LogMessage($text.json_encode($scene));
                IPSLight_SetGroupByName($scene["EVENT_IPSLIGHT_GRP"], true);
                $command='include(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php");'."\n".'SetValue('.$statusID.',false);'."\n".'IPSLight_SetGroupByName("'.$scene["EVENT_IPSLIGHT_GRP"].'", false);'."\n".'$log_Autosteuerung->LogMessage("Befehl Timer für IPSLight Gruppe '.$scene["EVENT_IPSLIGHT_GRP"].' wurde abgeschlossen.");';
                }
			elseif (isset($scene["EVENT_IPSHEAT"]))
				{
				$text.='IPSHeat Switch '.$scene["EVENT_IPSHEAT"].' einschalten. ';
				$this->log->LogMessage($text.json_encode($scene));
				IPSHeat_SetSwitchByName($scene["EVENT_IPSHEAT"], true);
				$command='include(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php");'."\n".'SetValue('.$statusID.',false);'."\n".'IPSHeat_SetSwitchByName("'.$scene["EVENT_IPSHEAT"].'", false);'."\n".'$log_Autosteuerung->LogMessage("Befehl Timer für IPSHeat Schalter '.$scene["EVENT_IPSHEAT"].' wurde abgeschlossen.");';
				}
			elseif (isset($scene["EVENT_IPSHEAT_GRP"]))
                {
                $text.='IPSHeat Group '.$scene["EVENT_IPSHEAT_GRP"].' einschalten. ';
                $this->log->LogMessage($text.json_encode($scene));
                IPSHeat_SetGroupByName($scene["EVENT_IPSHEAT_GRP"], true);
                $command='include(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Autosteuerung\Autosteuerung_Switch.inc.php");'."\n".'SetValue('.$statusID.',false);'."\n".'IPSHeat_SetGroupByName("'.$scene["EVENT_IPSHEAT_GRP"].'", false);'."\n".'$log_Autosteuerung->LogMessage("Befehl Timer für IPSHeat Gruppe '.$scene["EVENT_IPSHEAT_GRP"].' wurde abgeschlossen.");';
                }

            $status=$this->getEventTimerStatus($scene["NAME"]."_EVENT");     // keine Textausgabe wenn Timer bereits gesetzt    
            echo "   getEventTimerStatus(".$scene["NAME"]."_EVENT) liefert Status : $status\n";
			if ($scene["EVENT_CHANCE"]==100)
				{
				//echo "feste Ablaufzeit, keine anderen Parameter notwendig.\n";
				$this->setEventTimer($scene["NAME"],$this->timeStop-$this->now,$command);
                $text.=' Timer gesetzt auf '.date("D d.m.Y H:i",($this->timeStop));
				}
			else
				{
				SetValue($counterID,$scene["EVENT_DURATION"]);
				$this->setEventTimer($scene["NAME"],$scene["EVENT_DURATION"]*60,$command);
                $text.=' Timer gesetzt auf '.date("D d.m.Y H:i",($this->now+$scene["EVENT_DURATION"]*60));
				}
			$this->log->LogMessage('Befehl aktiv, '.$text);
            }
        else
            { 
            /* IPS_Light/Heat ausschalten. */
			SetValue($statusID,false);                             
			if (isset($scene["EVENT_IPSLIGHT"]))
				{
				$text.='IPSLight Switch '.$scene["EVENT_IPSLIGHT"].' ausgeschaltet.';
				$this->log->LogMessage($text.json_encode($scene));
				IPSLight_SetSwitchByName($scene["EVENT_IPSLIGHT"], false);
				}
			elseif (isset($scene["EVENT_IPSLIGHT_GRP"]))
                {
                $text.='IPSLight Group '.$scene["EVENT_IPSLIGHT_GRP"].'ausgeschaltet.';								
                $log_Autosteuerung->LogMessage($text.json_encode($scene));								
                IPSLight_SetGroupByName($scene["EVENT_IPSLIGHT_GRP"], false);
                }
			elseif (isset($scene["EVENT_IPSHEAT"]))
				{
				$text.='IPSHeat Switch '.$scene["EVENT_IPSHEAT"].' ausgeschaltet.';
				$this->log->LogMessage($text.json_encode($scene));
				IPSHeat_SetSwitchByName($scene["EVENT_IPSHEAT"], false);
				}
			elseif (isset($scene["EVENT_IPSHEAT_GRP"]))
                {
                $text.='IPSHeat Group '.$scene["EVENT_IPSHEAT_GRP"].'ausgeschaltet.';								
                $log_Autosteuerung->LogMessage($text.json_encode($scene));								
                IPSLight_SetGroupByName($scene["EVENT_IPSHEAT_GRP"], false);
                }
			//SetValue($StatusAnwesendZuletztID,false);	
            }
        if ($status) return("");            // Logging reduzoeren, nicht alles aufzeichnen
        else return($text);
        }   

	/* einen Timer anlegen und setzen, ist für ein einmaliges Event */
    
    function setEventTimer($name,$delay,$command)
	    {
        $timerOps = new TimerOps();
        $timerOps->setEventTimer($name,$delay,$command,$this->CategoryIdApp);
    	/*
        $now = time();
    	$EreignisID = $this->getEventTimerID($name."_EVENT");
    	IPS_SetEventActive($EreignisID,true);
	    IPS_SetEventCyclic($EreignisID, 1, 0, 0, 0, 0,0);
    	// EreignisID, 0 kein Datumstyp:  tägliche Ausführung,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit 
	    // EreignisID, 1 einmalig,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit 
    	IPS_SetEventCyclicTimeBounds($EreignisID,$now+$delay,0);
	    IPS_SetEventCyclicDateBounds($EreignisID,$now+$delay,0);
    	IPS_SetEventScript($EreignisID,$command);*/
	    }

	/* einen zyklischen Timer anlegen und setzen, ist für ein einmaliges Event 
     */

	function setDimTimer($name,$delay,$command)
		{
        $timerOps = new TimerOps();
        $result = $timerOps->setDimTimer($name,$delay,$command,$this->CategoryIdApp);
        /*
  		$now = time();
		$EreignisID = $this->getEventTimerID($name."_EVENT_DIM");
   		IPS_SetEventActive($EreignisID,true);
   		IPS_SetEventCyclic($EreignisID, 0, 0, 0, 0, 1, $delay);
		// EreignisID, 0 kein Datumstyp:  tägliche Ausführung,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 1 Sekuendlich,  Anzahl Sekunden 
		// EreignisID, 0 kein Datumstyp:  tägliche Ausführung,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit 
		// EreignisID, 1 einmalig,0 keine Auswertung, 0 keine Auswertung, 0 keine Auswertung, 0 Einmalig IPS_SetEventCyclicTimeBounds für Zielzeit 
   		IPS_SetEventScript($EreignisID,$command);  */
		}

	/* für einen Timer Namen den aktuellen  Status zurückmelden 
     *
     */
    function getEventTimerStatus($name)
	    {
        $timerOps = new TimerOps();
        $result = $timerOps->getEventTimerStatus($name,$this->CategoryIdApp);	
        /*
    	$EreignisID = $this->getEventTimerID($name);
        //echo "Timer ID : ".$EreignisID."   (".IPS_GetName($EreignisID)."/".IPS_GetName(IPS_GetParent($EreignisID))."/".IPS_GetName(IPS_GetParent(IPS_GetParent($EreignisID))).")\n";
        $status=IPS_GetEvent($EreignisID);
        //print_r($status);
        //echo $status["EventActive"]."   ".date("Y-m-d H:i:s",$targetTime)."   ".$status["CyclicDateFrom"]["Day"].".".$status["CyclicDateFrom"]["Month"].".".$status["CyclicDateFrom"]["Year"]." ".$status["CyclicTimeFrom"]["Hour"].":".$status["CyclicTimeFrom"]["Minute"].":".$status["CyclicTimeFrom"]["Second"]."\n";
        $targetTime=strtotime($status["CyclicDateFrom"]["Day"].".".$status["CyclicDateFrom"]["Month"].".".$status["CyclicDateFrom"]["Year"]." ".$status["CyclicTimeFrom"]["Hour"]
            .":".$status["CyclicTimeFrom"]["Minute"].":".$status["CyclicTimeFrom"]["Second"]);
        if ( ($status["EventActive"]==true) && (time()<=$targetTime) ) $result=true;
        else $result=false;    */
        return($result);
        }

	/* für einen Timer Namen die ID zurückgeben, wenn die ID noch nocht bekannt ist den timer zumindest dem Namen nach anlegen */
    function getEventTimerID($name)
	    {
        $timerOps = new TimerOps();
        $EreignisID = $timerOps->getEventTimerID($name,$this->CategoryIdApp);	
        /*
	    $EreignisID = @IPS_GetEventIDByName($name,  $this->CategoryIdApp);
    	if ($EreignisID === false)
	    	{ //Event nicht gefunden > neu anlegen
		    $EreignisID = IPS_CreateEvent(1);
    		IPS_SetName($EreignisID,$name);
	    	IPS_SetParent($EreignisID, $this->CategoryIdApp);
		    }  */
		return($EreignisID);
		}

    /* Umsetzung von Farbennamen in den Hexcode */     

	public function GetColor($Colorname) 
		{
		$Colorname=strtolower($Colorname);
		$Colors  =  ARRAY( 
 
    //  Colors  as  they  are  defined  in  HTML  3.2 
            "black"=>array( "red"=>0x00,  "green"=>0x00,  "blue"=>0x00), 
            "maroon"=>array( "red"=>0x80,  "green"=>0x00,  "blue"=>0x00), 
            "green"=>array( "red"=>0x00,  "green"=>0x80,  "blue"=>0x00), 
            "olive"=>array( "red"=>0x80,  "green"=>0x80,  "blue"=>0x00), 
            "navy"=>array( "red"=>0x00,  "green"=>0x00,  "blue"=>0x80), 
            "purple"=>array( "red"=>0x80,  "green"=>0x00,  "blue"=>0x80), 
            "teal"=>array( "red"=>0x00,  "green"=>0x80,  "blue"=>0x80), 
            "gray"=>array( "red"=>0x80,  "green"=>0x80,  "blue"=>0x80), 
            "silver"=>array( "red"=>0xC0,  "green"=>0xC0,  "blue"=>0xC0), 
            "red"=>array( "red"=>0xFF,  "green"=>0x00,  "blue"=>0x00), 
            "lime"=>array( "red"=>0x00,  "green"=>0xFF,  "blue"=>0x00), 
            "yellow"=>array( "red"=>0xFF,  "green"=>0xFF,  "blue"=>0x00), 
            "blue"=>array( "red"=>0x00,  "green"=>0x00,  "blue"=>0xFF), 
            "fuchsia"=>array( "red"=>0xFF,  "green"=>0x00,  "blue"=>0xFF), 
            "aqua"=>array( "red"=>0x00,  "green"=>0xFF,  "blue"=>0xFF), 
            "white"=>array( "red"=>0xFF,  "green"=>0xFF,  "blue"=>0xFF), 
 
    //  Additional  colors  as  they  are  used  by  Netscape  and  IE 
            "aliceblue"=>array( "red"=>0xF0,  "green"=>0xF8,  "blue"=>0xFF), 
            "antiquewhite"=>array( "red"=>0xFA,  "green"=>0xEB,  "blue"=>0xD7), 
            "aquamarine"=>array( "red"=>0x7F,  "green"=>0xFF,  "blue"=>0xD4), 
            "azure"=>array( "red"=>0xF0,  "green"=>0xFF,  "blue"=>0xFF), 
            "beige"=>array( "red"=>0xF5,  "green"=>0xF5,  "blue"=>0xDC), 
            "blueviolet"=>array( "red"=>0x8A,  "green"=>0x2B,  "blue"=>0xE2), 
            "brown"=>array( "red"=>0xA5,  "green"=>0x2A,  "blue"=>0x2A), 
            "burlywood"=>array( "red"=>0xDE,  "green"=>0xB8,  "blue"=>0x87), 
            "cadetblue"=>array( "red"=>0x5F,  "green"=>0x9E,  "blue"=>0xA0), 
            "chartreuse"=>array( "red"=>0x7F,  "green"=>0xFF,  "blue"=>0x00), 
            "chocolate"=>array( "red"=>0xD2,  "green"=>0x69,  "blue"=>0x1E), 
            "coral"=>array( "red"=>0xFF,  "green"=>0x7F,  "blue"=>0x50), 
            "cornflowerblue"=>array( "red"=>0x64,  "green"=>0x95,  "blue"=>0xED), 
            "cornsilk"=>array( "red"=>0xFF,  "green"=>0xF8,  "blue"=>0xDC), 
            "crimson"=>array( "red"=>0xDC,  "green"=>0x14,  "blue"=>0x3C), 
            "darkblue"=>array( "red"=>0x00,  "green"=>0x00,  "blue"=>0x8B), 
            "darkcyan"=>array( "red"=>0x00,  "green"=>0x8B,  "blue"=>0x8B), 
            "darkgoldenrod"=>array( "red"=>0xB8,  "green"=>0x86,  "blue"=>0x0B), 
            "darkgray"=>array( "red"=>0xA9,  "green"=>0xA9,  "blue"=>0xA9), 
            "darkgreen"=>array( "red"=>0x00,  "green"=>0x64,  "blue"=>0x00), 
            "darkkhaki"=>array( "red"=>0xBD,  "green"=>0xB7,  "blue"=>0x6B), 
            "darkmagenta"=>array( "red"=>0x8B,  "green"=>0x00,  "blue"=>0x8B), 
            "darkolivegreen"=>array( "red"=>0x55,  "green"=>0x6B,  "blue"=>0x2F), 
            "darkorange"=>array( "red"=>0xFF,  "green"=>0x8C,  "blue"=>0x00), 
            "darkorchid"=>array( "red"=>0x99,  "green"=>0x32,  "blue"=>0xCC), 
            "darkred"=>array( "red"=>0x8B,  "green"=>0x00,  "blue"=>0x00), 
            "darksalmon"=>array( "red"=>0xE9,  "green"=>0x96,  "blue"=>0x7A), 
            "darkseagreen"=>array( "red"=>0x8F,  "green"=>0xBC,  "blue"=>0x8F), 
            "darkslateblue"=>array( "red"=>0x48,  "green"=>0x3D,  "blue"=>0x8B), 
            "darkslategray"=>array( "red"=>0x2F,  "green"=>0x4F,  "blue"=>0x4F), 
            "darkturquoise"=>array( "red"=>0x00,  "green"=>0xCE,  "blue"=>0xD1), 
            "darkviolet"=>array( "red"=>0x94,  "green"=>0x00,  "blue"=>0xD3), 
            "deeppink"=>array( "red"=>0xFF,  "green"=>0x14,  "blue"=>0x93), 
            "deepskyblue"=>array( "red"=>0x00,  "green"=>0xBF,  "blue"=>0xFF), 
            "dimgray"=>array( "red"=>0x69,  "green"=>0x69,  "blue"=>0x69), 
            "dodgerblue"=>array( "red"=>0x1E,  "green"=>0x90,  "blue"=>0xFF), 
            "firebrick"=>array( "red"=>0xB2,  "green"=>0x22,  "blue"=>0x22), 
            "floralwhite"=>array( "red"=>0xFF,  "green"=>0xFA,  "blue"=>0xF0), 
            "forestgreen"=>array( "red"=>0x22,  "green"=>0x8B,  "blue"=>0x22), 
            "gainsboro"=>array( "red"=>0xDC,  "green"=>0xDC,  "blue"=>0xDC), 
            "ghostwhite"=>array( "red"=>0xF8,  "green"=>0xF8,  "blue"=>0xFF), 
            "gold"=>array( "red"=>0xFF,  "green"=>0xD7,  "blue"=>0x00), 
            "goldenrod"=>array( "red"=>0xDA,  "green"=>0xA5,  "blue"=>0x20), 
            "greenyellow"=>array( "red"=>0xAD,  "green"=>0xFF,  "blue"=>0x2F), 
            "honeydew"=>array( "red"=>0xF0,  "green"=>0xFF,  "blue"=>0xF0), 
            "hotpink"=>array( "red"=>0xFF,  "green"=>0x69,  "blue"=>0xB4), 
            "indianred"=>array( "red"=>0xCD,  "green"=>0x5C,  "blue"=>0x5C), 
            "indigo"=>array( "red"=>0x4B,  "green"=>0x00,  "blue"=>0x82), 
            "ivory"=>array( "red"=>0xFF,  "green"=>0xFF,  "blue"=>0xF0), 
            "khaki"=>array( "red"=>0xF0,  "green"=>0xE6,  "blue"=>0x8C), 
            "lavender"=>array( "red"=>0xE6,  "green"=>0xE6,  "blue"=>0xFA), 
            "lavenderblush"=>array( "red"=>0xFF,  "green"=>0xF0,  "blue"=>0xF5), 
            "lawngreen"=>array( "red"=>0x7C,  "green"=>0xFC,  "blue"=>0x00), 
            "lemonchiffon"=>array( "red"=>0xFF,  "green"=>0xFA,  "blue"=>0xCD), 
            "lightblue"=>array( "red"=>0xAD,  "green"=>0xD8,  "blue"=>0xE6), 
            "lightcoral"=>array( "red"=>0xF0,  "green"=>0x80,  "blue"=>0x80), 
            "lightcyan"=>array( "red"=>0xE0,  "green"=>0xFF,  "blue"=>0xFF), 
            "lightgoldenrodyellow"=>array( "red"=>0xFA,  "green"=>0xFA,  "blue"=>0xD2), 
            "lightgreen"=>array( "red"=>0x90,  "green"=>0xEE,  "blue"=>0x90), 
            "lightgrey"=>array( "red"=>0xD3,  "green"=>0xD3,  "blue"=>0xD3), 
            "lightpink"=>array( "red"=>0xFF,  "green"=>0xB6,  "blue"=>0xC1), 
            "lightsalmon"=>array( "red"=>0xFF,  "green"=>0xA0,  "blue"=>0x7A), 
            "lightseagreen"=>array( "red"=>0x20,  "green"=>0xB2,  "blue"=>0xAA), 
            "lightskyblue"=>array( "red"=>0x87,  "green"=>0xCE,  "blue"=>0xFA), 
            "lightslategray"=>array( "red"=>0x77,  "green"=>0x88,  "blue"=>0x99), 
            "lightsteelblue"=>array( "red"=>0xB0,  "green"=>0xC4,  "blue"=>0xDE), 
            "lightyellow"=>array( "red"=>0xFF,  "green"=>0xFF,  "blue"=>0xE0), 
            "limegreen"=>array( "red"=>0x32,  "green"=>0xCD,  "blue"=>0x32), 
            "linen"=>array( "red"=>0xFA,  "green"=>0xF0,  "blue"=>0xE6), 
            "mediumaquamarine"=>array( "red"=>0x66,  "green"=>0xCD,  "blue"=>0xAA), 
            "mediumblue"=>array( "red"=>0x00,  "green"=>0x00,  "blue"=>0xCD), 
            "mediumorchid"=>array( "red"=>0xBA,  "green"=>0x55,  "blue"=>0xD3), 
            "mediumpurple"=>array( "red"=>0x93,  "green"=>0x70,  "blue"=>0xD0), 
            "mediumseagreen"=>array( "red"=>0x3C,  "green"=>0xB3,  "blue"=>0x71), 
            "mediumslateblue"=>array( "red"=>0x7B,  "green"=>0x68,  "blue"=>0xEE), 
            "mediumspringgreen"=>array( "red"=>0x00,  "green"=>0xFA,  "blue"=>0x9A), 
            "mediumturquoise"=>array( "red"=>0x48,  "green"=>0xD1,  "blue"=>0xCC), 
            "mediumvioletred"=>array( "red"=>0xC7,  "green"=>0x15,  "blue"=>0x85), 
            "midnightblue"=>array( "red"=>0x19,  "green"=>0x19,  "blue"=>0x70), 
            "mintcream"=>array( "red"=>0xF5,  "green"=>0xFF,  "blue"=>0xFA), 
            "mistyrose"=>array( "red"=>0xFF,  "green"=>0xE4,  "blue"=>0xE1), 
            "moccasin"=>array( "red"=>0xFF,  "green"=>0xE4,  "blue"=>0xB5), 
            "navajowhite"=>array( "red"=>0xFF,  "green"=>0xDE,  "blue"=>0xAD), 
            "oldlace"=>array( "red"=>0xFD,  "green"=>0xF5,  "blue"=>0xE6), 
            "olivedrab"=>array( "red"=>0x6B,  "green"=>0x8E,  "blue"=>0x23), 
            "orange"=>array( "red"=>0xFF,  "green"=>0xA5,  "blue"=>0x00), 
            "orangered"=>array( "red"=>0xFF,  "green"=>0x45,  "blue"=>0x00), 
            "orchid"=>array( "red"=>0xDA,  "green"=>0x70,  "blue"=>0xD6), 
            "palegoldenrod"=>array( "red"=>0xEE,  "green"=>0xE8,  "blue"=>0xAA), 
            "palegreen"=>array( "red"=>0x98,  "green"=>0xFB,  "blue"=>0x98), 
            "paleturquoise"=>array( "red"=>0xAF,  "green"=>0xEE,  "blue"=>0xEE), 
            "palevioletred"=>array( "red"=>0xDB,  "green"=>0x70,  "blue"=>0x93), 
            "papayawhip"=>array( "red"=>0xFF,  "green"=>0xEF,  "blue"=>0xD5), 
            "peachpuff"=>array( "red"=>0xFF,  "green"=>0xDA,  "blue"=>0xB9), 
            "peru"=>array( "red"=>0xCD,  "green"=>0x85,  "blue"=>0x3F), 
            "pink"=>array( "red"=>0xFF,  "green"=>0xC0,  "blue"=>0xCB), 
            "plum"=>array( "red"=>0xDD,  "green"=>0xA0,  "blue"=>0xDD), 
            "powderblue"=>array( "red"=>0xB0,  "green"=>0xE0,  "blue"=>0xE6), 
            "rosybrown"=>array( "red"=>0xBC,  "green"=>0x8F,  "blue"=>0x8F), 
            "royalblue"=>array( "red"=>0x41,  "green"=>0x69,  "blue"=>0xE1), 
            "saddlebrown"=>array( "red"=>0x8B,  "green"=>0x45,  "blue"=>0x13), 
            "salmon"=>array( "red"=>0xFA,  "green"=>0x80,  "blue"=>0x72), 
            "sandybrown"=>array( "red"=>0xF4,  "green"=>0xA4,  "blue"=>0x60), 
            "seagreen"=>array( "red"=>0x2E,  "green"=>0x8B,  "blue"=>0x57), 
            "seashell"=>array( "red"=>0xFF,  "green"=>0xF5,  "blue"=>0xEE), 
            "sienna"=>array( "red"=>0xA0,  "green"=>0x52,  "blue"=>0x2D), 
            "skyblue"=>array( "red"=>0x87,  "green"=>0xCE,  "blue"=>0xEB), 
            "slateblue"=>array( "red"=>0x6A,  "green"=>0x5A,  "blue"=>0xCD), 
            "slategray"=>array( "red"=>0x70,  "green"=>0x80,  "blue"=>0x90), 
            "snow"=>array( "red"=>0xFF,  "green"=>0xFA,  "blue"=>0xFA), 
            "springgreen"=>array( "red"=>0x00,  "green"=>0xFF,  "blue"=>0x7F), 
            "steelblue"=>array( "red"=>0x46,  "green"=>0x82,  "blue"=>0xB4), 
            "tan"=>array( "red"=>0xD2,  "green"=>0xB4,  "blue"=>0x8C), 
            "thistle"=>array( "red"=>0xD8,  "green"=>0xBF,  "blue"=>0xD8), 
            "tomato"=>array( "red"=>0xFF,  "green"=>0x63,  "blue"=>0x47), 
            "turquoise"=>array( "red"=>0x40,  "green"=>0xE0,  "blue"=>0xD0), 
            "violet"=>array( "red"=>0xEE,  "green"=>0x82,  "blue"=>0xEE), 
            "wheat"=>array( "red"=>0xF5,  "green"=>0xDE,  "blue"=>0xB3), 
            "whitesmoke"=>array( "red"=>0xF5,  "green"=>0xF5,  "blue"=>0xF5), 
            "yellowgreen"=>array( "red"=>0x9A,  "green"=>0xCD,  "blue"=>0x32)); 
 
        //  GetColor  returns  an  associative  array  with  the  red,  green  and  blue 
        //  values  of  the  desired  color 
 
		if ( isset( $Colors[$Colorname] ) == true ) {	return (  $Colors[$Colorname]); }
		else { return(false); } 
		}	
	

	} // Ende Klasse


/*****************************************************************************************************
 *
 * Funktionen innerhalb der Autosteuerung
 * die AbstractClass verwendet ihr eigenes Logging, InitMesagePuffer wird von der benutzenden Klasse bereitgestellt
 * verwendet von:
 *       AutosteuerungRegler
 *       AutosteuerungAnwesenheitsSimulation
 *       AutosteuerungAlexa
 *       AutoSteuerungStromheizung für Funktionen rund um die Heizungssteuerung 
 *       AutosteuerungAlarmanlage
 *
 * mit den Standard Funktionen, abstract
 *      set_Configuration
 *      get_Configuration
 *      Init
 *      InitLogMessage
 *      InitLogNachrichten
 *      InitMesagePuffer, abstract
 *      WriteLink, abstract
 *      LogMessage
 *      LogNachrichten
 *      PrintNachrichten
 *
 * abstract class definiert keine Variablen, muss in der jeweiligen class incusive construct passieren
 *
 **************************************************************************************************************/

abstract class AutosteuerungFunktionen
	{
	
	/********************************************************************
	 *
	 * Funktionen für Konstruktor, es gibt ein eigenes Logfile, Filename inklusive Pfad muss übergeben werden, Input Variable für Variablen-Log muss ebenfalls übergeben werden.
	 * wenn nicht, wird nicht gelogged. 
     *
	 * Funktion Init() macht zwar einiges aber im Endeffekt wird nur $this->scriptIdHeatControl bestimmt und sicherheitshalber zB  
     * und der Kategorie Pfad für Administartor Autosteuerung angelegt.
     *
     * Funktion InitLogMessage() legt ein Logfile an
     *
     * Funktion InitLogNachrichten(() ruft das Geraete spezifische InitMesagePuffer() auf
     *
	 ****************************************************************************/
	

    /* Konfigurationsmanagement , Abstraktion mit set und get im AutosteuerungHandler */

    protected function set_Configuration()
        {
        $autosteuerungHandler = new AutosteuerungHandler();         // nur zum Configuration einlesen anlegen
        $setup = $autosteuerungHandler->get_Configuration();
        //echo "Aufruf von ".get_class()."::set_Configuration().\n"; print_R($setup);
        return ($setup);
        }

    public function get_Configuration()
        {
        return ($this->configuration);
        }

    public function getConfig()
        {
        return ($this->config);
        }

	function Init()     //class AutosteuerungFunktionen
		{
		IPSUtils_Include ('IPSComponentLogger_Configuration.inc.php', 'IPSLibrary::config::core::IPSComponent');		
		$repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
		$moduleManager = new IPSModuleManager('Autosteuerung',$repository);
		$this->categoryIdApp  = $moduleManager->GetModuleCategoryID('app');
		$this->categoryIdData = $moduleManager->GetModuleCategoryID('data');
        $this->installedmodules=$moduleManager->GetInstalledModules();			
		$this->scriptIdHeatControl   = IPS_GetScriptIDByName('Autosteuerung_HeatControl', $this->categoryIdApp);
						
		$WFC10_Enabled        = $moduleManager->GetConfigValueDef('Enabled', 'WFC10',false);
		if ($WFC10_Enabled==true)
			{
			$WFC10_Path           = $moduleManager->GetConfigValue('Path', 'WFC10');
			}
		//echo "\nWebportal User.Autosteuerung Datenstruktur installieren in: ".$WFC10_Path." \n";
		$categoryId_WebFront         = CreateCategoryPath($WFC10_Path);		
		}	
		
	function InitLogMessage($debug=false)           //class AutosteuerungFunktionen
		{
		if ($debug) echo "Initialisierung ".get_class($this)." mit Logfile: ".$this->log_File." mit Meldungsspeicher: ".$this->script_Id." \n";
        $logging = new Logging();	
        $log_ConfigFile = $logging -> get_IPSComponentLoggerConfig();	
		//var_dump($this);
		if ($this->log_File=="No-Output")
			{
			if ($debug) 
                {
                echo "   kein Logfile anlegen.\n";
                print_R($log_ConfigFile);
                }
			}
		else
			{
			if (!file_exists($this->log_File))
				{
				/* Pfad aus dem Dateinamen herausrechnen. Wenn keiner definiert ist einen aus dem Configfile nehmen und sonst mit Default arbeiten */
				//echo "construct class Anwesenheitssimulation, File ".$this->logfile." existiert nicht. Mit Verzeichnis gemeinsam anlegen.\n";
				$FilePath = pathinfo($this->log_File, PATHINFO_DIRNAME);
				if ($debug) echo "Verzeichnis für Logfile : ".PATHINFO_DIRNAME.$FilePath."\n";				
				if ($FilePath==".") 
					{
					//echo "Es existiert kein Filepath, einen aus der config nehmen oder annehmen und hinzufügen\n";
					//print_r($log_ConfigFile);
					$FilePath=$log_ConfigFile["LogDirectories"]["AnwesenheitssimulationLog"];
					$this->log_File=$FilePath.$this->log_File;
					}
				if (!file_exists($FilePath)) 
					{
					if (!mkdir($FilePath, 0755, true)) {
						throw new Exception('Create Directory '.$destinationFilePath.' failed!');
						}
					}
				}
			/* nocheinmal probieren, jetzt sollte der Pfad definiert sein */	
			if (!file_exists($this->log_File))
				{											
				//echo "Create new file : ".$this->log_File." im Verzeichnis : ".$FilePath." \n";
				$handle3=fopen($this->log_File, "a");
				fwrite($handle3, date("d.m.y H:i:s").";Meldung\r\n");
 				fclose($handle3);
				//echo "construct class Anwesenheitssimulation, Filename angelegt. Verzeichnis für Logfile : ".$this->log_File."\n";
				}
			else
				{
				//echo "construct class Anwesenheitssimulation, Filename vorhanden. Verzeichnis für Logfile : ".$this->log_File."\n";
				}		
			}
		}																												

    /* verweist auf den jeweiligen InitMesagePuffer 
     */

	function InitLogNachrichten($type,$profile)
		{
		$this->InitMesagePuffer($type,$profile);                // momentan nur durchreichen 
		}
		
	abstract function InitMesagePuffer($type,$profile);
			
	abstract function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl); 	
		
	function LogMessage($message)
		{
		if ($this->log_File != "No-Output")
			{
			$handle3=fopen($this->log_File, "a");
			fwrite($handle3, date("d.m.y H:i:s").";".$message."\r\n");
			fclose($handle3);
			//echo $this->log_File."   ".$message."\n";
			}
		}

    /* kein Logging wenn nicht html und nachrichteninput_Id == Ohne
     */

	function LogNachrichten($message)
		{
        echo "LogNachrichten ".json_encode($this->config)." Nachricht \"$message\"";
        if ($this->config["HTMLOutput"])
            {
            echo "  Ausgabe als html\n";
            $sumTableID = $this->config["sumTableID"]; 
            if ($sumTableID===false) echo "LogNachrichten, Fehler  InputID $sumTableID nicht definiert.\n";
            else
                {
                if ($this->config["storeTableID"])
                    {
                    $table=GetValue($this->config["storeTableID"]);
                    if ($table=="") $messages=array();                      // empty at start, detect and clear array
                    else $messages = json_decode($table,true);
                    $latestTime=time();
                    foreach ($messages as $timeStamp => $entry) if ($timeStamp>$latestTime) $latestTime=$timeStamp; 
                    if (isset($messages[$latestTime])) $messages[($latestTime+1)]=$message;                                                 //nur eine Nachricht pro Sekunde, kleiner Workaround
                    else $messages[$latestTime]=$message;                                                 
                    krsort($messages);
                    if (count($messages)>50)
                        {
                        end( $messages );
                        $key = key( $messages );
                        unset ($messages[$key]);
                        }
                    SetValue($this->config["storeTableID"],json_encode($messages));
                    }    
                SetValue($sumTableID,$this->PrintNachrichten(true));
                }
            }   
        else
            {   
            echo "  Ausgabe als array of lines\n";         		
            if ($this->nachrichteninput_Id != "Ohne")
                {
                //print_r($this->zeile);
                for ($i=16; $i>1;$i--) 
                    { 
                    SetValue($this->zeile[$i],GetValue($this->zeile[$i-1])); 
                    //echo "Wert : ".$i."\n";
                    }
                SetValue($this->zeile[$i],date("d.m.y H:i:s")." : ".$message);
                }		
            }
		}
    
    function LogNachrichtenAsScript($inputScript)
        {
        if ( ($this->config["HTMLOutput"]) && ($this->config["storeTableID"]) )
            {
            $script  = '$messages = json_decode(GetValue('.$this->config["storeTableID"].'),true);'."\n";
            $script .= '$latestTime=time();'."\n";
            $script .= 'foreach ($messages as $timeStamp => $entry) if ($timeStamp>$latestTime) $latestTime=$timeStamp;'."\n";
            $script .= 'if (isset($messages[$latestTime])) $messages[($latestTime+1)]='.$inputScript.";\n";                                                 //nur eine Nachricht pro Sekunde, kleiner Workaround
            $script .= 'else $messages[$latestTime]='.$inputScript.";\n"; 
            $script .= 'SetValue('.$this->config["storeTableID"].',json_encode($messages));'."\n";
            return ($script);
            }
        else return (false);            // Config nicht definiert;
                
        }

    /* Ausgabe des Logspeichers 
     * es werden beide Varianten text und html berechnet, abhängig von inoput variable html wird entweder html oder text ausgegeben
     * $this->config["HTMLOutput"] && $this->config["storeTableID"] bestimmen die Art der Darstellung 
     *      wenn true, dann gibt es einen json speicher
     *      wenn false dann gibt es einen Zeilenspeicher
     */
	function PrintNachrichten($html=false,$debug=false)
		{
        if ($debug) echo "\nPrint Nachrichten:\n";
		$result=false;
        $PrintHtml="";
        $PrintHtml.='<style>';             
        $PrintHtml.='.messagy table,td {align:center;border:1px solid white;border-collapse:collapse;}';
        $PrintHtml.='.messagy table    {table-layout: fixed; width: 100%; }';
        $PrintHtml.='.messagy td:nth-child(1) { width: 30%; }';
        $PrintHtml.='.messagy td:nth-child(2) { width: 70%; }';
        $PrintHtml.='</style>';        
        $PrintHtml.='<table class="messagy">';
        if ($this->config["HTMLOutput"] && $this->config["storeTableID"])
            {
            if ($debug) echo "  Ausgabe erfolgt als html Tabelle, Nachchrichtenspeicher in ".$this->config["storeTableID"]."\n";
            $messageJson=GetValue($this->config["storeTableID"]);
            $messages = json_decode($messageJson,true);
            //IPSLogger_Inf(__file__, "Logging:PrintNachrichten ".$messageJson."   ".$this->log_File."   ".$this->zeile1);
            $PrintHtml .= '<tr><td>Date</td><td>Message</td></tr>';
            if (is_array($messages))
                {
                if (count($messages)>0) 
                    {
                    $result="";
                    foreach ($messages as $timeIndex => $message)
                        {
                        $pos1=strpos($message,'{');
                        if ($pos1===0) 
                            {
                            $starttime=0;
                            $data=json_decode($message,true);
                            if (isset($data["EventChain"]))                         // use EventChain for Beginning
                                {
                                $eventchain=explode(":",$data["EventChain"]);
                                //print_r($eventchain);
                                $duetime=0; $starttime=0;
                                foreach ($eventchain as $entry)
                                    {
                                    $entries = explode(";",$entry);
                                    //print_r($entries);
                                    if (isset($entries[1]))
                                        {
                                        $time=(float)$entries[1];
                                        if ($time>1000) $starttime=$time;
                                        else $duetime=$time;
                                        }
                                    }
                                //$starttime += $duetime;
                                $starttime = $duetime;                              // relative Zeit in milliseconds, sehr hilfreich
                                $ms = round(fmod($starttime, 1),3)+date("s",$starttime);
                                //$starttime=date("d.m.Y H:i:",$starttime).$ms;                                
                                $starttime="Act Sec: ".nf($ms,"mS");
                                }
                            if (false && (isset($data["Starttime"])) )                  // use Starttime for Beginning
                                {
                                $ms = round(fmod($data["Starttime"], 1),3)+date("s",$data["Starttime"]);
                                $starttime=date("d.m.Y H:i:",$data["Starttime"]).$ms;
                                }
                            if (isset($data["Value"])) $value=$data["Value"];
                            else $value="";
                            if (isset($data["Duration"])) $endtime="- ".nf($duetime+$data["Duration"]/1000,"mS");
                            else $endtime="";
                            $message = "$starttime $endtime $value json $message";          // proper fomatting is before
                            }
                        
                        $PrintHtml .= '<tr><td>'.date("d.m H:i:s",$timeIndex).'</td><td>'.$message.'</td></tr>';
                        $result    .= str_pad(date("d.m H:i:s",$timeIndex),15).$message."\n";
                        }
                    }
                }
            }  
		elseif ($this->nachrichteninput_Id != "Ohne")
		    {
            $result="";
            $count=sizeof($this->zeile);
            if ($count>1)
                {
                for ($i=1;$i<=$count;$i++)
                    {
                    $result    .= GetValue($this->zeile[$i])."\n";
                    //$PrintHtml .= '<tr><td>'.str_pad($i, 2 ,'0', STR_PAD_LEFT).'</td><td>'.GetValue($this->zeile[$i]).'</td></tr>';
                    $PrintHtml .= '<tr><td>'.GetValue($this->zeile[$i]).'</td></tr>';
                    }
                }
            else $result=GetValue($this->zeile1)."\n".GetValue($this->zeile2)."\n".GetValue($this->zeile3)."\n".GetValue($this->zeile4)."\n".GetValue($this->zeile5)."\n".GetValue($this->zeile6)."\n".GetValue($this->zeile7)."\n".GetValue($this->zeile8)."\n".GetValue($this->zeile9)."\n".GetValue($this->zeile10)."\n".GetValue($this->zeile11)."\n".GetValue($this->zeile12)."\n".GetValue($this->zeile13)."\n".GetValue($this->zeile14)."\n".GetValue($this->zeile15)."\n".GetValue($this->zeile16)."\n";
			}
        $PrintHtml.='</table>';        

		if ($html) return ($PrintHtml);
        else return $result;
		}

	/*function PrintNachrichten()
		{
		$result=false;
		if ($this->nachrichteninput_Id != "Ohne")
			{
			$result="";
			for ($i=1; $i<17;$i++) 
				{ 
				$result .= GetValue($this->zeile[$i])."\n"; 
				}		   
			//$result=GetValue($this->zeile1)."\n".GetValue($this->zeile2)."\n".GetValue($this->zeile3)."\n".GetValue($this->zeile4)."\n".GetValue($this->zeile5)."\n".GetValue($this->zeile6)."\n".GetValue($this->zeile7)."\n".GetValue($this->zeile8)."\n".GetValue($this->zeile9)."\n".GetValue($this->zeile10)."\n".GetValue($this->zeile11)."\n".GetValue($this->zeile12)."\n".GetValue($this->zeile13)."\n".GetValue($this->zeile14)."\n".GetValue($this->zeile15)."\n".GetValue($this->zeile16)."\n";
			}
		return $result;
		}*/

    /* AutosteuerungFunktionen::status
     */
	function status()
	   {
	   return true;
	   }		
						
	}

/*****************************************************************************************************
 *
 * Temperaturregelung in der Autosteuerung extends AutosteuerungFunktionen
 *          __construct         für neue Klasse
 *          InitHeating         für Installation, benötigt $categoryId_Autosteuerung 
 *          DoHeating           macht eigentlich den construct Teil, setzt aber ein erstmaliges InitHeating voraus, benötigt $categoryId_Autosteuerung
 * ähnliche Prozesse wie bei einer Datenbank, damit die Zugriffe funktionieren muss ich auch eine erstmalige Installation und ein regelmaessiges Verbinden berücksichtigen
 *
 * Routinen zur Temperaturregelung. Construktor wird nun üblicherweise ohne Parameter aufgerufen.
 * d.h. construct muss sich selbst helfen und Annahmen treffen:
 *
 * Default: kein Logging in einem File, Verzeichnis
 *
 *  __construct
 *  InitHeating             for Installation
 *  DoHeating               for Operation
 *
 *  tempToWeb
 *  kesselToWeb
 *
 *  WriteLink
 *  InitMesagePuffer
 *
 *  getConfiguration
 *  getConfigHeating
 *  checkHeatingMode            check config complete, delivers input for heatingmode, writes class variable innen
 *  checkHeatingOperationMode   check config complete
 *  getHeatingMode
 *
 *  heatingPower
 *  heatingTime
 *      calcHeatingPower
 *      calcFirePower
 *      calcWaterPower
 *  OutdoorTemp
 *      calcOutdoorTemp
 *  getConfig_xID
 *  createInnen
 *  createKessel
 *  createDummyToWeb
 *  getDummyInstanceByName
 *
 **************************************************************************************************************/


class AutosteuerungRegler extends AutosteuerungFunktionen
	{
    public $heatingPowerID,$heatingTimeID,$restartTimeHeatingID,$waterPowerID,$firePowerID;
    public $gasolineID;
    public $gasolineDailyID,$tanklevelDailyID,$energyDailyID;
    public $powerStatusID,$heatingStatus,$heatingfullStatus;
    
    public $stateEngineID,$stateTimerCounterID,$stateTimerStatusID,$stateTimerValueID;

    public $heatingPowerAdjustID,$kAdjustID;
    public $powerOnFunctionID,$powerOnTimerID,$powerOnTimerPlusMinusID;

    protected $categoryId_Autosteuerung=false,$categoryId_Heating=false;

	protected $log_File="Default";
	protected $script_Id="Default";
	protected $nachrichteninput_Id="Default";

	protected $installedmodules;
    protected $heatManager;

    protected $categoryIdData,$categoryIdApp;
	protected $zeile=array();
	protected $scriptIdHeatControl;	

    protected $configuration=array();                   // Configuration from Config File
    protected $configHeating=array();                     // Heating relevant part of Configurtion, set if there is data
    protected $config=array();                  // internal configuration

    protected $heatingMode=false;
    protected $innen=array();

    protected $htmlLogging=true;

    /* construct 
     * heatingMode needs innen, aussen, 
     */

	public function __construct($logfile="No-Output",$nachrichteninput_Id="Ohne")
		{
		//echo "Logfile Construct\n";
        $this->configuration = $this->set_Configuration();
        $this->configHeating = $this->configuration["Heating"];             // can be empty or false
		
        // installed modules
		$repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
		if (!isset($moduleManager)) 
			{
			IPSUtils_Include ('IPSModuleManager.class.php', 'IPSLibrary::install::IPSModuleManager');
			$moduleManager = new IPSModuleManager('Autosteuerung',$repository);
			}
		$this->installedModules 				= $moduleManager->GetInstalledModules();
		if ( isset($this->installedModules["Stromheizung"] ) )
			{
			include_once(IPS_GetKernelDir()."scripts\IPSLibrary\app\modules\Stromheizung\IPSHeat.inc.php");						
			$this->heatManager = new IPSHeat_Manager();
            }

        // Check, all or nothing for HeatingMode
        $this->heatingMode = $this->checkHeatingMode();

		/******************************* Init *********/
		$this->log_File=$logfile;
		$this->nachrichteninput_Id=$nachrichteninput_Id;			
		$this->Init();			/* Autosteuerung_HeatControl Script ID wird festgelegt in $this->scriptIdHeatControl */

		/******************************* File Logging *********/
		
		$this->InitLogMessage();		/* Filename festlegen für Logging in einem externem File */
		
		/******************************* Nachrichten Logging *********/
		
		$type=3;$profile=""; $this->zeile=array();
        $this->config["HTMLOutput"]=$this->htmlLogging;        
		$this->InitLogNachrichten($type,$profile);		/*  ruft das Geraete spezifische InitMesagePuffer() auf, logging in Objekten mit String und ohne Profil festlegen, keien Abstrkte Routine, auf jeden Fall programmieren */
		}

    /*
     */
    function InitHeating($categoryId_Autosteuerung=false)
        {
        if ($categoryId_Autosteuerung===false) $categoryId_Autosteuerung=$this->categoryId_Autosteuerung;
        if (IPS_ObjectExists($categoryId_Autosteuerung))
            {
            $this->categoryId_Autosteuerung=$categoryId_Autosteuerung;
            $scriptIdWebfrontControl   = IPS_GetScriptIDByName('WebfrontControl', $this->categoryIdApp);

            $ao =  new archOps();
            if ($this->getHeatingMode())
                {
                echo "Heating Mode active, add Categories and Variables.\n";
                $categoryId_Heating        = CreateCategory("Heating",$categoryId_Autosteuerung,10);

                $innenname=array();
                if (isset($this->configHeating["innennames"])) $innennames=$this->configHeating["innennames"];
                //$oid=$this->getDummyInstanceByName("Innen");
                $oid=$this->createDummyToWeb("Innen", $this->createInnen($innennames));
                echo "Temp Instance Innen is $oid.\n";
                $oid=$this->createDummyToWeb("Kessel", $this->createKessel());
                echo "Kessel Instance Innen is $oid.\n";

                $heatingTimeID              = CreateVariableByName($categoryId_Heating,"heatingTime",        1,"",null,0,null,0);                    // in Stunden
                $restartTimeHeatingID       = CreateVariableByName($categoryId_Heating,"restartTimeHeating",        1,"",null,0,null,0);                    // in Stunden

                $heatingPowerID             = CreateVariableByName($categoryId_Heating,"heatingPower",       2,"~Power",null,0,null,0);              // from Spreizung Vorlauf-Ruecklauf
                $waterPowerID               = CreateVariableByName($categoryId_Heating,"waterPower",         2,"~Power",null,0,null,0);                // 5 Stundenwert gemittelt aus der berichtigten Spreizung
                $firePowerID                = CreateVariableByName($categoryId_Heating,"firePower",          2,"~Power",null,0,null,0);                // 5 Stundenwert gemittelt aus der brennerperformance
                $gasolineID                 = CreateVariableByName($categoryId_Heating,"Gasoline",           2,"",null,0,null,0); 
                
                $gasolineDailyID            = CreateVariableByName($categoryId_Heating,"GasolineDaily",      2,"",null,0,null,0);   
                $tanklevelDailyID           = CreateVariableByName($categoryId_Heating,"TanklevelDaily",     2,"",null,0,null,0);   
                $energyDailyID              = CreateVariableByName($categoryId_Heating,"EnergyDaily",        2,"",null,0,null,0);                               

                $heatingStatus			    = CreateVariableByName($categoryId_Heating,"simpleStatusView",   3,'~HTMLBox');          
                $heatingfullStatus		    = CreateVariableByName($categoryId_Heating,"fullStatusView",     3,'~HTMLBox'); 
                $heatingStatistics			= CreateVariableByName($categoryId_Heating,"HeatingStatistics",  3,'~HTMLBox');         

                $stateEngineID              = CreateVariableByName($categoryId_Heating,"stateEngine",        3,"",null,0,null,"off");    
                $stateTimerCounterID        = CreateVariableByName($categoryId_Heating,"stateTimerCounter",  1,"",null,0,null,0);
                $stateTimerStatusID         = CreateVariableByName($categoryId_Heating,"stateStatus",        1,"",null,0,null,0); 
                $stateTimerValueID          = CreateVariableByName($categoryId_Heating,"stateTimerValue",    1,"",null,0,null,0);                
                $powerStatusID              = CreateVariableByName($categoryId_Heating,"powerStatus",        1,"",null,0,null,0);                                 

                $webOps = new webOps();
                $pname="SwitchHeatingOnDelay";
                $nameID=["Off","On","OnIn4Hours","5Hours","6Hours"];
                $webOps->createActionProfileByName($pname,$nameID,0);  // erst das Profil, dann die Variable, 0 ohne Selektor
                $powerOnFunctionID         = CreateVariableByName($categoryId_Heating, "PowerOn",   1 , $pname, "", 9000, $scriptIdWebfrontControl );   // Integer

                $pname="SwitchHeatingTimer";
                $nameID=["1Hour","2Hour","3Hour","4Hour","6Hour","8Hour","12Hour","24Hour"];
                $webOps->createActionProfileByName($pname,$nameID,0);  // erst das Profil, dann die Variable, 0 ohne Selektor
                $powerOnTimerID         = CreateVariableByName($categoryId_Heating, "PowerTimer",   1 , $pname, "", 9010, $scriptIdWebfrontControl );   // Integer

                $pname="SwitchTimerTimePlusMinus";
                $nameID=["Minus","Timer","Plus"];
                $webOps->createActionProfileByName($pname,$nameID,0);  // erst das Profil, dann die Variable, 0 ohne Selektor
                $powerOnTimerPlusMinusID      = CreateVariableByName($categoryId_Heating, "PowerTimerPlusMinus",   1 , $pname, "", 9010, $scriptIdWebfrontControl );   // Integer

                // not in use
                $heatingPowerAdjustID      = CreateVariableByName($categoryId_Heating,"heatingPowerAdjust", 2,"~Power",null,0,null,0);           // Anpassungen aufgrund von Messfehlern
                $kAdjustID                 = CreateVariableByName($categoryId_Heating,"kAdjust",            2,"",      null,0,null,0);           // Anpassungen aufgrund von Messfehlern

                // Archiving            
                $ao->setArchiving($heatingPowerID,true,false);  
                $ao->setArchiving($heatingPowerAdjustID,true,false);  
                $ao->setArchiving($waterPowerID,true,false);  
                $ao->setArchiving($firePowerID,true,false);  
                $ao->setArchiving($powerStatusID,true,false);           // wielang Pumpe und Brenner unter Strom, keine Brennleistung                
                $ao->setArchiving($gasolineID,true,true);               // Archiving as Counter

                $ao->setArchiving($gasolineDailyID,true,false);
                $ao->setArchiving($tanklevelDailyID,true,false);        
                $ao->setArchiving($energyDailyID,true,false);

                $this->categoryId_Heating = $categoryId_Heating;
                }
            }
        else
            {
            echo "Error, , InitHeating cannot Init. \n";
            return (false);    
            }
        }

    /* kleines construct
     *
     */
    function DoHeating($categoryId_Autosteuerung,$debug=false)
        {
        $this->categoryId_Autosteuerung=$categoryId_Autosteuerung;

        if ( $this->getHeatingMode() && IPS_ObjectExists($categoryId_Autosteuerung) )
            {
            $categoryId_Heating        = IPS_GetCategoryIDByName("Heating",$categoryId_Autosteuerung);
            
            $this->heatingTimeID            = IPS_GetVariableIDByName("heatingTime",$categoryId_Heating);                    // in Stunden
            $this->restartTimeHeatingID     = IPS_GetVariableIDByName("restartTimeHeating",$categoryId_Heating);

            $this->heatingPowerID           = IPS_GetVariableIDByName("heatingPower",$categoryId_Heating);
            $this->waterPowerID             = IPS_GetVariableIDByName("waterPower",$categoryId_Heating);                // 5 Stundenwert gemittelt aus der berichtigten Spreizung
            $this->firePowerID              = IPS_GetVariableIDByName("firePower",$categoryId_Heating);                // 5 Stundenwert gemittelt aus der brennerperformance
            $this->gasolineID               = IPS_GetVariableIDByName("Gasoline",$categoryId_Heating); 

            $this->gasolineDailyID          = IPS_GetVariableIDByName("GasolineDaily",$categoryId_Heating);             
            $this->tanklevelDailyID         = IPS_GetVariableIDByName("TanklevelDaily",$categoryId_Heating);             
            $this->energyDailyID            = IPS_GetVariableIDByName("EnergyDaily",$categoryId_Heating);             

            $this->heatingStatus			= IPS_GetVariableIDByName("simpleStatusView",$categoryId_Heating);          
            $this->heatingfullStatus		= IPS_GetVariableIDByName("fullStatusView",$categoryId_Heating);          
            $this->heatingStatistics		= IPS_GetVariableIDByName("HeatingStatistics",$categoryId_Heating); 

            $this->stateEngineID            = IPS_GetVariableIDByName("stateEngine",$categoryId_Heating);
            $this->stateTimerCounterID      = IPS_GetVariableIDByName("stateTimerCounter",$categoryId_Heating);
            $this->stateTimerStatusID       = IPS_GetVariableIDByName("stateStatus",$categoryId_Heating);
            $this->stateTimerValueID         = IPS_GetVariableIDByName("stateTimerValue",$categoryId_Heating);            
            $this->powerStatusID       = IPS_GetVariableIDByName("powerStatus",$categoryId_Heating);

            $this->powerOnFunctionID        = IPS_GetVariableIDByName("PowerOn",$categoryId_Heating);
            $this->powerOnTimerID            = IPS_GetVariableIDByName("PowerTimer",$categoryId_Heating);
            $this->powerOnTimerPlusMinusID   = IPS_GetVariableIDByName("PowerTimerPlusMinus",$categoryId_Heating);

            // in preparation
            $this->heatingPowerAdjustID      = IPS_GetVariableIDByName("heatingPowerAdjust",$categoryId_Heating);           // Anpassungen aufgrund von Messfehlern
            $this->kAdjustID                 = IPS_GetVariableIDByName("kAdjust",$categoryId_Heating);

            $this->categoryId_Heating        = $categoryId_Heating;
            if ($debug) echo "Heating Mode  $categoryId_Heating $heatingPowerID $stateEngineID \n";
            }
        }

    public function getGasolineID()
        {
        return ($this->gasolineID);
        }
   
    /* AutosteuerungRegler::doStateEngineControl
     * called every 30 minutes, does slow calcs and statistical data
     *
     * alle 30 Minuten aufgerufen, führt längere statistische auf historischen Daten beruhende Berechnungen durch
        stateEngineID           
        stateTimerCounterID     
        stateTimerStatusID      
        powerStatusID                   Pumpe und Brenner gemeinsam als Zahl
     *
     */
    public function doStateEngineControl($debug=false)
        {
        $archiveOps = new archiveOps();            
        $reglerConf = $this->getConfigHeating(); 

        $brenner = $reglerConf["brenner"];
        $xOID_Brenner = $this->getConfig_xID($brenner,$debug);

        $innennames=array();
        if (isset($this->configHeating["innennames"])) $innennames=$this->configHeating["innennames"];
        $configInnen=$this->createInnen($innennames);
        //$oid=$this->createDummyToWeb("Innen", $this->createInnen($innennames));

        foreach ($configInnen as $tempId => $data)
            {
            echo "Temp Innen ".str_pad($data["Name"],10)." : ".GetValueIfFormatted($tempId)."\n";
            $indoorID=$tempId;
            }

        $firestatusId=false;
        if (isset($reglerConf["firestatus"])) $firestatusId=$reglerConf["firestatus"];          
        if ($debug) echo "doStateEngineControl \n";
        $midnight=strtotime(date("d.m.Y 00:00"));
        $timeOfDay=time()-$midnight;
        if ($debug) echo date("d.m.Y H:i:s",$midnight)."   Time of Day : ".nf($timeOfDay,"s")."\n";
        $variable=IPS_GetVariable($this->stateTimerStatusID);
        $timeUpdated=$variable["VariableUpdated"];
        if ($timeUpdated>$midnight) 
            {
            if ($debug) echo "Mitternachtsabfrage bereits erledigt.\n";
            }
        else
            {
            if ($debug) echo "Mitternachtsabfrage durchführen. \n";
            // Oelverbrauch ermitteln  
            if ($firestatusId)          // Midnight
                {
                $powerGas = $this->calcFirePower($firestatusId,24,false);          // hours=integration time
                if ($debug>1) print_r($powerGas);
                $liters=GetValue($this->gasolineID)+$powerGas["Gasoline"]["24Hours"];
                SetValue($this->gasolineID,$liters);
                }  
            }          
        if ($firestatusId)
            {
            $heatinghours = $this->heatingTime();
            echo "Brenner Betrieb seit $heatinghours Stunden. 0 wenn aus.\n"; 
            $hours=5;               // to integrate
            if ($heatinghours<$hours) $hours=$heatinghours;                           
            $powerGas = $this->calcFirePower($firestatusId,$hours,false);          // hours=integration time
            if ($debug>1) print_r($powerGas);
            if (isset($powerGas["Gasoline"]["24Hours"]))
                {
                $liter24h=$powerGas["Gasoline"]["24Hours"];
                SetValue($this->gasolineDailyID,$liter24h);            
                echo "Liter 24hours :$liter24h   \n";
                }
            echo "Gasoline Liters consumption : ".GetValue($this->gasolineID)."\n";            
            }
        $categoryId_Global  = IPS_GetCategoryIDByName('Global',   $this->categoryIdData);     
        $outdoorID        = IPS_GetObjectIDByName("OutdoorTemp",$categoryId_Global);
        echo "Analyse Weather Data from ORF gespeichert in $outdoorID :\n";
        echo "Eigene Aussentemp Daten ".$this->configHeating["aussen"]." werden nicht beruecksichtigt:\n";
        // Get Historical Outdoor Temdata
        $days=6;                                // typisch dreimal Tau , damit ein guter Gebäudetemperaturwert herauskommt

        $config=array();
        $config["StartTime"]=time()-$days*24*60*60;                // kann Unixtime und string Time
        $config["Warning"]=false;
        $data=$archiveOps->getValues($outdoorID,$config);
        if (isset($data["Values"])) $values = $data["Values"];
        else $values=array();
        // historical and actual is stored in values

        $values = $this->interpolateHourly(array_merge($values,$this->prognoseWeatherData()));

        /*   gedämpfte Aussentemperatur wird on demand brechnet
        $varInfo = IPS_GetVariable($outdoorMeansID);
        $lastUpdate = $varInfo['VariableUpdated'];
        echo "Outdoor Temperature Means last Update : $lastUpdate ".date("d.m.Y H:i:s",$lastUpdate)."\n";           // lastupdate kann auch erste Installation sein
        */

        if ($debug) print_r($values);         // Historie + Prognose

        $restartTime=$this->examineDataOfHeating($values,$indoorID,$outdoorID);

        echo "Restart Time for Heating is ".date("d.m.Y H:i",$restartTime)."\n";
        SetValue($this->restartTimeHeatingID,$restartTime);

        //print_R($variable);
        SetValue($this->stateTimerStatusID,GetValue($this->stateTimerStatusID));            // Update every 30 Minutes, detection of Midnight uses this value
        }

    /* AutosteuerungRegler::processOnTimer
     *  called every minute, counts down until zero, 
     *  returns true if this has happened
     */
    public function processOnTimer()        // called every minute
        {
        $newDelay=GetValue($this->stateTimerCounterID);
        if ($newDelay>1)
            {
            $newDelay=$newDelay-1;
            SetValue($this->stateTimerCounterID,$newDelay);
            if ($newDelay==0) return (true);
            }
        else    
            {
            SetValue($this->stateTimerCounterID,0);  
            }
        return (false);
        }

    /* AutosteuerungRegler::processStateEngine
     * typically called every minute, uses semaphore to avoid double call
     * but can be called as often as possible, shall not be reliable on internal timings
     * needs valid configuration, otherwise return false
     *
     */ 
    public function processStateEngine($debug=false)
        {
        if ($this->getHeatingMode() === false) return (false);
        $targetVLT=40;
        $reglerConf = $this->getConfigHeating(); 
        //print_R($reglerConf);

        $auto = new Autosteuerung();
        $brenner = $reglerConf["brenner"];
        $xOID_Brenner = $this->getConfig_xID($brenner,$debug); 

        if (IPS_SemaphoreEnter("StateEngine", 1000))
            {            
            $state=GetValue($this->stateEngineID);
            switch ($state)
                {
               case "PendingOff":                      // check some parameters
                    $newDelay=GetValue($this->stateTimerCounterID);
                    if ($newDelay==0)
                        {    
                        SetValue($this->stateEngineID,"PowerOff");   
                        }
                    break;
                case "PowerOff":
                    $auto->switchByTypeModule($xOID_Brenner,false, false);                   // ausschalten
                    SetValue($this->powerStatusID,1);
                    SetValue($this->stateEngineID,"CoolingDown");
                    break;
                case "CoolingDown":             // Ruecklauftemperatur sinkt ab

                    break; 
                case "WarmStandBy":                 // waiting to repower
                    break;                    
                case "StandBy":                 // eine Woche, lastchange to Standby
                    break;
                case "SwitchedOff":                 // Pumpe wurde auch deaktiviert
                    break;                   
                case "PendingOn":                       // waits for Timer or other Blocking ones
                    $newDelay=GetValue($this->stateTimerCounterID);
                    if ($newDelay==0)
                        {    
                        SetValue($this->stateEngineID,"PowerOn");   
                        }
                    break;
                case "PowerOn":         // intermediateState, can be called directly
                    $auto->switchByTypeModule($xOID_Brenner,true, false);                   // einschalten
                    SetValue($this->powerStatusID,2);
                    SetValue($this->stateEngineID,"HeatingUp");
                    break;
                case "HeatingUp":
                    if (GetValue($reglerConf["vorlauf"])>$targetVLT) SetValue($this->stateEngineID,"Operation");
                    break;
                case "Operation":
                    break;
                default:
                    break;
                }
            IPS_SemaphoreLeave("StateEngine");
            return (true);
            }
        else
            {
            echo "StateEngine failed, wrong timing.\n";
            return (false);
            }
        }

    /* AutosteuerungRegler::setStateEngine
     * setStateEngine manages the interaction to state engine
     *      Auto        SetTimer if needed
     */
    public function setStateEngine($newstatus,$parameter=false)
        {
        if (IPS_SemaphoreEnter("StateEngine", 1000))
            {
            switch ($newstatus)
                {
                case "PowerOn":
                    SetValue($this->stateTimerCounterID, 0);
                    SetValue($this->stateEngineID,"PendingOn");
                    break;
                case "PowerOff":            // Sofort
                    SetValue($this->stateTimerCounterID, 0);
                    SetValue($this->stateEngineID,"PendingOff");
                    break;
                case "Auto":                // automatic evaluation of Timer Time in Minutes
                    $DelayTime=round((GetValue($this->restartTimeHeatingID)-time())/60,0);              // Minutes
                    if ($DelayTime>1) $DelayTime -=1;           // 1 Minute abziehen
                    if ($DelayTime<0) $DelayTime =0;            // kleiner = ist 0 für aus
                    SetValue($this->stateTimerCounterID, $DelayTime); 
                    SetValue($this->stateEngineID,"PendingOn");                                  
                    break;                
                case "PowerOnDelayed":
                    if (is_numeric($parameter)===false) $parameter=0;
                    $DelayTime=round($parameter/60,0);              // Minutes
                    if ($DelayTime>1) $DelayTime -=1;           // 1 Minute abziehen
                    if ($DelayTime<0) $DelayTime =0;            // kleiner = ist 0 für aus
                    SetValue($this->stateTimerCounterID, $DelayTime);
                    SetValue($this->stateEngineID,"PendingOn");
                    break;
                case "PowerOffDelayed":
                    if (is_numeric($parameter)===false) $parameter=0;
                    $DelayTime=round($parameter/60,0);              // Minutes
                    if ($DelayTime>1) $DelayTime -=1;           // 1 Minute abziehen
                    if ($DelayTime<0) $DelayTime =0;            // kleiner = ist 0 für aus
                    SetValue($this->stateTimerCounterID, $DelayTime);
                    SetValue($this->stateEngineID,"PendingOff");
                    break;
                default:
                    break;
                }
            IPS_SemaphoreLeave("StateEngine");
            return (true);
            }
        else
            {
            echo "StateEngine failed, wrong timing.\n";
            return (false);
            }
        }


    /* AutosteuerungRegler::getTimerSetPressed,getSwitchPressed
     * in WebfrontControl, called when Button is pressed, derives the right acctions and calls setStateEngine
     * setStateEngine manages the interaction to state engine
     *
     *      stateTimerValueID  timer Time in Seconds
     *
     * Schalter $nameID=["Off","On","Auto","OnTimer","OffTimer"];
     * Timer    $nameID=["1Hour","2Hour","3Hour","4Hour","6Hour","8Hour","12Hour","24Hour"];     
     */
     public function getTimerSetPressed($timer="unknown")
        {
        $timerID=$this->stateTimerValueID;
        $timertime=false;
        switch ($timer)
            {
            case "1Hour":
                $timertime=60*60;       // in seconds
                break;
            case "2Hour":
                $timertime=2*60*60;       // in seconds
                break;
            case "3Hour":
                $timertime=3*60*60;       // in seconds
                break;
            case "4Hour":
                $timertime=4*60*60;       // in seconds
                break;                    
            case "6Hour":
                $timertime=6*60*60;       // in seconds
                break;                    
            case "8Hour":
                $timertime=8*60*60;       // in seconds
                break;                    
            case "12Hour":
                $timertime=12*60*60;       // in seconds
                break;                    
            case "24Hour":
                $timertime=12*60*60;       // in seconds
                break; 
            case "Plus":
                $oldValue=GetValue($timerID);
                $timertime=$oldValue+60*60;
                break;
            case "Minus":
                $oldValue=GetValue($timerID);
                $timertime=$oldValue-60*60;
                if ($timertime<0) $timertime=0;
                break;   
            case "Timer":
                break;                                                    
            default:
                echo "Do not know setting \n";
                break;
            }
        if ($timertime) SetValue($timerID,$timertime);
        return($timertime);         // false or a value
        }

    public function getSwitchPressed($function)
        {
        switch ($function)
            {
            case "On":
                $this->setStateEngine("PowerOn");
                break;
            case "Off":
                $this->setStateEngine("PowerOff");
                break;
            case "Auto":
                $this->setStateEngine("Auto");
                break;                                    
            case "OnTimer":
                $timertime=GetValue($this->stateTimerValueID);
                $this->setStateEngine("PowerOnDelayed",$timertime);
                break;
            case "OffTimer":
                $timertime=GetValue($this->stateTimerValueID);
                $this->setStateEngine("PowerOffDelayed",$timertime);                
                break;
            default:
                break;
            }
        }

    /* 
     * Openweather auslesen, die OWD Instanzen finden
     * an den OWD Instanzen sind die Wetterdaten dran, lange Datenreihen, durchnumeriert
     * in ein array wandeln, vorerst nur die Temperatur, es gebe aber mehr, wie Sonne, Wolken, Regen, Wind
     */
    public function prognoseWeatherData($debug=false)
        {
        // OpenWeather in Startpage
        IPSUtils_Include ('Startpage_Configuration.inc.php', 'IPSLibrary::config::modules::Startpage');
        IPSUtils_Include ('Startpage_Include.inc.php', 'IPSLibrary::app::modules::Startpage');
        IPSUtils_Include ('Startpage_Library.class.php', 'IPSLibrary::app::modules::Startpage');
        $startpage = new StartpageHandler();
        $OWDs = $startpage->getOWDs();
        $result=array(); $daily=array();
        foreach ($OWDs as $OWD) 
            {
            $result[$OWD]=OpenWeatherData_UpdateHourlyForecast($OWD);
            $beginn=$startpage->findeVarSerie("Beginn",$OWD);
            $minimale=$startpage->findeVarSerie("minimale",$OWD);
            $maximale=$startpage->findeVarSerie("maximale",$OWD);
            $result[$OWD]["minimale"]=$minimale;
            //$result[$OWD]=OpenWeatherData_UpdateData($OWD);
            ksort($beginn);
            foreach ($beginn as $index => $value)
                {
					$day=date("d",$value["Wert"]);
					if (isset($daily[$day]))
						{
						if ($daily[$day]["minTemp"]>$minimale[$index]["Wert"]) $daily[$day]["minTemp"]=$minimale[$index]["Wert"];
						if ($daily[$day]["maxTemp"]<$maximale[$index]["Wert"]) $daily[$day]["maxTemp"]=$maximale[$index]["Wert"];				
						//$daily[$day]["CloudSum"]+=$clouds[$index]["Wert"];
						//$daily[$day]["Count"]++;
						//$daily[$day]["Rains"]+=$rains[$index]["Wert"];
						//if ($rains[$index]["Wert"] > 0) $daily[$day]["RainPeriode"]++;
						}
					else
						{
						$daily[$day]["Date"]=date("D d",$value["Wert"]);;
						$daily[$day]["minTemp"]=$minimale[$index]["Wert"];
						$daily[$day]["maxTemp"]=$maximale[$index]["Wert"];
						//$daily[$day]["CloudSum"]=$clouds[$index]["Wert"];
						//$daily[$day]["Count"]=1;
						//$daily[$day]["Rains"]=$rains[$index]["Wert"];
						//if ($rains[$index]["Wert"] > 0) $daily[$day]["RainPeriode"]=1;
						//else $daily[$day]["RainPeriode"]=0;
						}		
					if ($debug) 
                        {
                        echo "   ".$index;
                        //echo "  =>   ".str_pad($value["Name"],50);
                        //echo " = ";
                        echo "  ".date("D d H:i",$value["Wert"]);
                        echo "           ";
                        if ($minimale[$index]["Wert"] != $maximale[$index]["Wert"]) echo str_pad($minimale[$index]["Wert"]." bis ".$maximale[$index]["Wert"]." °C ",30);
                        else echo str_pad($minimale[$index]["Wert"]." °C ",30);
                        //echo "Bewölkung ".$clouds[$index]["Wert"]."%";
                        echo "\n";
                        }
                    $input = array();
                    $input["TimeStamp"]=$value["Wert"];
                    $input["Value"]=$minimale[$index]["Wert"];
                    $values[]=$input;	    	        //if ($value["Wert"]>$endTime) $endTime=$value["Wert"];                
                }
            }
        return($values);
        }


    /*
     * 
     */
    public function examineDataOfHeating($values,$indoor2ID,$outdoorID,$debug=false)
        {
        // setup parameters
        $displayData=true;
        // Gebäudeparameter Tau in Stunden (an dein Gebäude anpassen)            
        $tauStunden2 = 70.0;
        $tauSekunden2 = $tauStunden2 * 3600;

        // Zeitkonstante Tau in Stunden (Gebäude-Dämmung):
        // 12-18h = Leichtbau / Ungedämmt | 24h = Standard/Teilsaniert | 48h = Massiv/Gut gedämmt
        //$tauStunden = 24;
        $tauStunden = 12;
        $tauSekunden = $tauStunden * 3600;

        // Regelparameter
        $tempAktuell = GetValue($outdoorID);
        $simTemp=GetValue($indoor2ID); 
        $simTempTrigger=$simTemp-1; 
        $lowestTempAccepted=23;
        If ($simTempTrigger<$lowestTempAccepted) $simTempTrigger=$lowestTempAccepted;

        $simTimeTrigger=false;
        $simTime=time();                        // zeitpunkt bei dem die Heizung ein oder ausgeschaltet wurde

        // Zeitpunkt letzte Schaltänderung Regler selbst evaluieren
        $reglerConf = $this->getConfigHeating();
        $brenner = $reglerConf["brenner"];
        $xOID2 = $this->getConfig_xID($brenner,$debug);
        print_R($xOID2);         // entweder array oder eine normale OID

        if (is_array($xOID2)) $oid=$xOID2["ID"];
        else $oid=$xOID2;
        $variable=IPS_GetVariable($oid);
        //print_r($variable);
        $simTime=$variable["VariableChanged"];
        $heating=GetValue($oid);
        if ($displayData) echo "Brenner Betrieb : ".(GetValue($oid)?"Ein":"Aus")." seit ".date("d.m.Y H:i",$simTime)."\n";

        //$simTime=strtotime("5.10.2026 9:00");

        $displayTime=$simTime-24*60*60;         // 1 Tag vorher          
        if ($displayData) echo "Temperatur $tempAktuell Grad stored in $outdoorID , Indoor now is $simTemp Grad.\n"; 

        $first=true;
        if ($displayData) echo str_pad("Index",3)." ".str_pad("Date",20)."  ".str_pad("Outdoor",12)." Means Outoor Indoor\n";
        foreach ($values as $index=>$value)
            {
            $actTime=$value["TimeStamp"];
            if (($actTime>$displayTime) && ($displayData))  echo str_pad($index,3)."   ".date("d.m.Y H:i:s",$actTime)."   ".str_pad($value["Value"]." °C",15);
            if ($first)
                {
                $first=false;
                $tempGedaempft=$value["Value"];
                }
            else
                {
                $dt = $value["TimeStamp"] - $oldtime;
                // PT1-Filter Glättungskoeffizient Alpha: Alpha = 1 - e^(-dt / Tau)
                $alpha = 1 - exp(-$dt / $tauSekunden);
                // Formel: T_neu = T_alt + Alpha * (T_aktuell - T_alt)
                $tempGedaempft = $tempGedaempft + $alpha * ($value["Value"] - $tempGedaempft);
                if (($actTime>$displayTime) && ($displayData)) echo str_pad(round($tempGedaempft,2)." °C ",12);

                // starttime of Simulation is switch off date/time
                if ($actTime>$simTime)
                    {
                    if ($actTime>time())  
                        {
                        // anderes Tau für Gebäudedämmung, kann sich anpassen
                        $alpha2 = 1 - exp(-$dt / $tauSekunden2);
                        }
                    else $alpha2=0;

                    // Diskretisierter PT1-Schritt: T_neu = T_alt + (1 - e^(-dt / Tau)) * (T_aussen - T_alt)
                    $simTemp = $simTemp + $alpha2 * ($value["Value"] - $simTemp);           // Differenz aussen und gedämpfte Innentemperatur          
                    if ($displayData) echo str_pad(round($simTemp,2)." °C ",12);
                    if ( ($simTimeTrigger===false) && ($simTemp<$simTempTrigger) ) 
                        {
                        $simTimeTrigger=$actTime;
                        if ($displayData) echo " ************* ";    
                        }
                    }
                }
            if (($actTime>$displayTime) && ($displayData)) echo "\n";
            $oldtime=$value["TimeStamp"];
            $oldValue=$value["Value"];                
            }


        return ($simTimeTrigger);
        }


    /*
     * should be a SplitPanel with left and right, write temp data for one of the two sides
     * fetch all Kessel Temperatureregister and write config to display them on Webfront
     */
    public function kesselToWeb()
        {
        $config=array();
        $innen = $this->getDummyInstanceByName("Kessel");
        if ($this->checkHeatingMode())
            {
            $config[$innen]["NAME"]="Kessel";
            }
        return ($config);

        }

    /*
     * should be a SplitPanel with left and right, write temp data for one of the two sides
     * fetch all Temperatureregister and write config to display them on Webfront
     */
    public function tempToWeb()
        {
        $config=array();
        $innen = $this->getDummyInstanceByName("Innen");
        if ($this->checkHeatingMode())
            {
            $config[$innen]["NAME"]="Innen";    
            $config[$this->configHeating["aussen"]]["NAME"]="Aussen";                
            }
        return ($config);

        }

	function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl)
		{
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$this->zeile[$i] = CreateVariableByName($vid,"Zeile".$i,$type,$profile,"",$i*10,$scriptIdHeatControl);
		}

	function InitMesagePuffer($type=3,$profile="")              // AutosteuerungRegler
		{		
		if ($this->nachrichteninput_Id != "Ohne")
			{
			// bei etwas anderem als einem String stimmt der defaultwert nicht
			$vid=@IPS_GetObjectIDByName("ReglerAktionen",$this->nachrichteninput_Id);
			if ($vid===false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Regleraktionen InitMessagePuffer, keine Kategorie"ReglerAktionene in '.$this->nachrichteninput_Id);
				}
			}
		else
			{
			/* auch Wenn "Ohne" angegeben wird, wird gelogged, Verzeichnis wird dann selbst ermittelt */
			//echo "  Kategorien, Variablen und Links im Datenverzeichnis Autosteuerung : ".$this->categoryIdData."  (".IPS_GetName($this->categoryIdData).")\n";
			$this->nachrichteninput_Id=@IPS_GetObjectIDByName("ReglerAktionen-Stromheizung",$this->categoryIdData);
			$vid=@IPS_GetObjectIDByName("ReglerAktionen",$this->nachrichteninput_Id);
			if ($vid===false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung "Regleraktionen InitMessagePuffer, keine Kategorie ReglerAktionen in '.$this->nachrichteninput_Id);
				}
			}

      if ($vid)
            {
            if ($this->config["HTMLOutput"])
                {
                //echo "AutosteuerungAnwesenheitssimulation::InitMesagePuffer, Init Html Message buffer\n";
                $sumTableID = CreateVariable("MessageTable", 3,  $vid, 900 , '~HTMLBox',null,null,""); // obige Informationen als kleine Tabelle erstellen
                $storeTableID = CreateVariable("MessageStorage", 3,  $vid, 910 , '',null,null,""); // die Tabelle in einem größerem Umfeld speichern
                IPS_SetHidden($storeTableID,true);                    // Nachrichtenarray nicht anzeigen
                $this->config["storeTableID"]=$storeTableID;
                $this->config["sumTableID"]=$sumTableID;
                $this->config["nachrichteninput_Id"]=$vid;
                SetValue($sumTableID,$this->PrintNachrichten(true));            // true für htmlOutput
                }
            else
                {
				//EmptyCategory($vid);			
				for ($i=1; $i<17;$i++)	{ $this->WriteLink($i,$type,$vid,$profile,null); }                    
                }
            }            
		}

    public function getConfiguration()
        {
        return($this->configuration);    
        }

    public function getConfigHeating()
        {
        return($this->configHeating);    
        }

    /* AutosteuerungRegler::checkHeatingMode
     * checks at construct for error in config, returns false if there are problems
     * ask whenever needed for if ($this->getHeatingMode())
     * writes innen, provides result to register heatingMode
     * needs
     *      innen, aussen, kesseltemp, vorlauf, ruecklauf
     */    
    public function checkHeatingMode()
        {
        $error=false;
        if (isset( $this->configHeating["innen"]))
            {
            $this->innen=array();
            if (is_array($this->configHeating["innen"])) $this->innen=$this->configHeating["innen"];
            else $this->innen[0]=$this->configHeating["innen"];
            }
        else $error=true;
        if (isset( $this->configHeating["aussen"])===false) $error=true;
        if (isset( $this->configHeating["kesseltemp"])===false) $error=true; 
        if (isset( $this->configHeating["vorlauf"])===false) $error=true; 
        if (isset( $this->configHeating["ruecklauf"])===false) $error=true; 
        if ($error===false) return(true);            
        return (false);
        }

    /* AutosteuerungRegler::checkHeatingOperationMode
     * extended check
     */
    public function checkHeatingOperationMode()
        {
        $error=false;
        if ($this->getHeatingMode())
            {
            if (isset( $this->configHeating["pumpe"])===false) $error=true;         // xID
            if (isset( $this->configHeating["brenner"])===false) $error=true;           // xID
            if (isset( $this->configHeating["firestatus"])===false) $error=true;        // OID
            //if (isset( $this->configHeating["power"])===false) $error=true;             // xID   Power on or off
            //if (isset( $this->configHeating["powerswitch"])===false) $error=true;             // xID, request for Power on or off
            if ($error===false) return(true);  
            }          
        return (false);
        }

    public function getHeatingMode()
        {
        return($this->heatingMode);
        }

    /*
     * calcs from temperature difference the energy that was provided to the building
     * there might be measurement errors, they have to be adjusted.
     *
     */
    public function heatingPower($debug=false)
        {
        if ($this->heatingMode===false) 
            {
            if ($debug) echo "heatingPower, heatingMode off, config incomplete.\n";
            return (false);
            }
        $tVL=GetValueFloat($this->configHeating["vorlauf"]);
        $tRL=GetValueFloat($this->configHeating["ruecklauf"]);
        $leistungKW=$this->calcHeatingPower($tVL,$tRL,1.18);

        // defaults are important, when heating is off the temperature difference shall be 0 
        if ($tVL<30) 
            {
            echo "Leistung im Leerlauf, Werte zum thermischen Abgleich verwenden. $leistungKW kW  $tVL $tRL Unterschied.\n";
            if ($tRL<27) return (0);
            }

        return ($leistungKW);
        }

    /*
     * checks pumpe and brenner, id/xid from configuration
     *  evaluates last change from 0 to 1 
     *
     */
    public function heatingTime($debug=false)
        {
        $archiveOps = new archiveOps();  
        $config=array();
        $config["Warning"]=false;
        if (isset($this->configHeating["pumpe"]))           // no need actually
            {
            $pumpe = $this->configHeating["pumpe"];
            $xOID1 = $this->getConfig_xID($pumpe,$debug);
            //print_R($xOID1);         // entweder array oder eine normale OID
            }
        if (isset($this->configHeating["pumpe"])===false) return(false);
        
        $brenner = $this->configHeating["brenner"];
        $xOID2 = $this->getConfig_xID($brenner,$debug);
        //print_R($xOID2);         // entweder array oder eine normale OID

        if (is_array($xOID2)) $oid=$xOID2["ID"];
        else $oid=$xOID2;
        //echo "Brenner Betrieb : ".GetValue($oid)."\n";
        $variable=IPS_GetVariable($oid);
        //print_r($variable);
        $duration=time()-$variable["VariableChanged"];
        $heating=GetValue($oid);
        if ($debug) echo "Brenner Betrieb : ".($heating?"Ein":"Aus")." , unverändert seit ".nf($duration,"s")."\n";
        $heatinghours=(integer)($duration/3600);
        if ($heatinghours==0) $heatinghours=1;
        if ($heating) return ($heatinghours);
        else return (0);
        }

    /* in die andere Richtung, wie lange schon aus
     *
     */
    public function pauseTime($debug=false)
        {
        $brenner = $this->configHeating["brenner"];
        $xOID2 = $this->getConfig_xID($brenner,$debug);
        //print_R($xOID2);         // entweder array oder eine normale OID

        if (is_array($xOID2)) $oid=$xOID2["ID"];
        else $oid=$xOID2;
        //echo "Brenner Betrieb : ".GetValue($oid)."\n";
        $variable=IPS_GetVariable($oid);
        //print_r($variable);
        $duration=time()-$variable["VariableChanged"];
        $heating=GetValue($oid);
        $heatinghours=(integer)($duration/3600);
        if ($heatinghours==0) $heatinghours=1;
        if ($heating===false) return ($heatinghours);
        else return (0);
        }

    /* 
     * Waermemenge transportiert berechnen
     * Beruecksichtigung eines Korrekturfaktors
     * Korrekturfaktur kann mit k=false deaktiviert werden, gleich wie k=1
     */
    public function calcHeatingPower($tVL,$tRL,$k=1,$ut=20,$volumenstrom = 0.8)
        {
        // Angenommener Durchfluss der Heizkreispumpe in m³/h (z. B. 0.8 m³/h)
        // Besser: Auslesen aus smarter Pumpe oder Durchflusssensor
        //$volumenstrom = 0.8;

        // Spreizung berechnen
        if ($k===false) 
            {
            $deltaT = $tVL - $tRL;
            }
        else
            {
            // Spreizung berechnen mit Korrekturfaktor und Umgebungstemperatur des Sensor
            $deltaT = $tVL-$ut -($tRL-$ut)*$k;
            }
        if ($deltaT<0) $deltaT=0;               // keine negativen Werte

        // Wärmeleistung in kW berechnen: Q = V * 1.163 * deltaT
        $leistungKW = 0.0;
        if ($deltaT > 0) {
            $leistungKW = $volumenstrom * 1.163 * $deltaT;
            }
        // Hydraulische Diagnose für Heizkörperbetrieb
        $status = "Normal";

        if ($deltaT < 3.0 && $tVL > 40.0) {
            $status = "Warnung: Spreizung zu gering (<3K). Möglicher hydraulischer Kurzschluss oder Pumpe zu hoch eingestellt.";
        } elseif ($deltaT > 20.0) {
            $status = "Warnung: Spreizung sehr hoch (>20K). Geringer Durchfluss oder hoher Wärmebedarf (Aufheizphase).";
        } elseif ($tRL > 50.0) {
            $status = "Hinweis: Rücklauf hoch (>50°C). Bei Öl-Brennwert verringert sich der Kondensationsnutzungsgrad.";
            } 
        return ($leistungKW);
        }


    /* reads history of quantified Burner Firing electrical Power measured
     * used to calc Firepower and Gasoline consumption
     *
     */
   public function calcFirePower($statusID,$hours=5,$debug=false)
        {
        $fireOnTime=false; $onFire=false; $power=0;
        $maxpower=20; $delay=10; $literhour=2;          // 20 kW und 2 Liter pro Stunde
        $success=0; $retry=0;
        $archiveOps = new archiveOps();  
        $config=array();
        $config["Warning"]=false;            
        $config["StartTime"]=time()-($hours+3)*60*60;                // kann Unixtime und string Time
        $data=$archiveOps->getValues($statusID,$config);
        //print_R($data["Values"]);
        if ( (isset($data["Values"])) && (sizeof($data["Values"])>0) )
            {
            foreach ($data["Values"] as $entry)
                {
                //$duration=$entry["Duration"];
                $time=$entry["TimeStamp"];
                $value=$entry["Value"];
                
                if ($value>1) 
                        {
                        if ($onFire===false)
                            {
                            if ($debug>1) echo date("d.m.Y H:i:s",$entry["TimeStamp"]).str_pad("",10)."  $value  Fire On \n";
                            $onFire=true;
                            $fireOnTime=$entry["TimeStamp"];
                            }
                        elseif ($debug>1) echo date("d.m.Y H:i:s",$entry["TimeStamp"]).str_pad("",10)."  $value  \n";
                        }
                if ($value==1) 
                    {
                    $onFire=false;
                    $duration=time()-$time;
                    if ($debug) echo date("d.m.Y H:i:s",$entry["TimeStamp"])."  ".str_pad(nf($duration,"s"),10);
                    if ($fireOnTime) 
                        {
                        $firetime=$entry["TimeStamp"]-$fireOnTime;
                        if ($debug>1) echo "$value ";
                        //if ($debug) 
                            {
                            if ($firetime<=60)
                                {
                                if ($debug>1) echo " Retry/Fail ".nf($firetime,"s");
                                $retry++;
                                } 
                            else 
                                {
                                echo " Firetime ".nf($firetime,"s");
                                $success++;
                                }
                            }
                        if ( ($duration<($hours*60*60)) && ($firetime>60) ) $power += ($firetime-$delay);     
                        }
                    if ($debug) echo "\n";
                    }
                }
            if ($debug) echo "Firetime is ".nf($power,"s")." in $hours Hours. \n";
            $result["Firetime"]["Periode"]      = $power;
            $result["Firetime"]["24Hours"]      = $power/24*$hours;
            $result["Firetime"]["Percentage"]   = round($power/$hours/3600*100,1);
            $result["Gasoline"]["Periode"]      = round($power/3600*$literhour,1);
            $result["Gasoline"]["Hour"]         = round($power/3600/$hours*$literhour,1);
            $result["Gasoline"]["24Hours"]      = round($power/3600/$hours*24*$literhour,1);            
            $result["Energy"]["Periode"]        = round($power/3600*$maxpower,3);                     // in kWh
            $result["Energy"]["24Hours"]        = round($power/3600/$hours*24*$maxpower,3);                     // in kWh
            $result["Statistics"]["Fired"]      = $success;
            $result["Statistics"]["Failed"]     = $retry;
            return ($result);
            }
        else
            {
            $result["Firetime"]["Periode"]=0;
            $result["Gasoline"]["Periode"]=0;
            $result["Energy"]["Periode"]=0;    
            }
        }

    /* 
     * simple style , value of statusID shall be 1, last change shall be older than 1 Minute
     * 1 minute needed, if there is a problem and burner tries again
     * false as long minimum grace time is not expired
     * if there is kesseltemp too, add this as additional safety, must be higher than 60 degrees
     * called by statemachine every 60 secs when pending off state
     * when pending on this is also recommended without kesseltemp. 
     */ 
    public function calcFirePause($statusID,$kesseltempID=false)
        {
        $variable=IPS_GetVariable($statusID);           // read Status
        $duration=time()-$variable["VariableChanged"];
        $heating=GetValue($statusID);
        $pause=(integer)($duration/60);
        }


    public function calcWaterPower($heatingPowerID,$hours=5,$debug=false)
        {
        $archiveOps = new archiveOps();  
        $config=array();
        $config["Warning"]=false;   
        $config["StartTime"]=time()-($hours+3)*60*60;                // kann Unixtime und string Time
        $data=$archiveOps->getValues($heatingPowerID,$config);
        $config["ShowTable"]["doecho"]=true;
        $result = $archiveOps->showValues(false,$config);

        $power=0; $powerct=0; $hours=5;
        foreach ($data["Values"] as $entry)
            {
            $duration=time()-$entry["TimeStamp"];
            if ($duration<($hours*60*60)) 
                {
                $power += $entry["Value"];
                $powerct++;
                }
            }
        $powerWater=$power/$powerct;
        echo "Power Water $hours hours mean value: $powerWater \n";
        return ($powerWater);
        }

    public function OutdoorTemp($idAktuell,$idGedaempft,$tauStunden=24)
        {
        // Zeitkonstante Tau in Stunden (Gebäude-Dämmung):
        // 12-18h = Leichtbau / Ungedämmt | 24h = Standard/Teilsaniert | 48h = Massiv/Gut gedämmt
        //$tauStunden = 24;
        $tauSekunden = $tauStunden * 3600;

        // Ist-Werte abrufen
        $tempAktuell      = GetValueFloat($idAktuell);
        $tempGedaempftAlt = GetValueFloat($idGedaempft);

        // Zeitdifferenz seit der letzten Berechnung ermitteln
        $varInfo = IPS_GetVariable($idGedaempft);
        $lastUpdate = $varInfo['VariableUpdated'];
        $dt = time() - $lastUpdate;

        $this->calcOutdoorTemp($tempAktuell,$tempGedaempftAlt,$lastUpdate, $tauSekunden);
        }

    public function calcOutdoorTemp($tempAktuell,$tempGedaempftAlt,$lastUpdate, $tauSekunden)
        {
        // Erststart-Prüfung (falls Variable neu ist oder tagelang nicht aktualisiert wurde)
        if ($lastUpdate == 0 || $dt > (86400 * 2)) 
            {
            return($tempAktuell);
            }

        // PT1-Filter Glättungskoeffizient Alpha: Alpha = 1 - e^(-dt / Tau)
        $alpha = 1 - exp(-$dt / $tauSekunden);

        // Formel: T_neu = T_alt + Alpha * (T_aktuell - T_alt)
        $tempGedaempftNeu = $tempGedaempftAlt + $alpha * ($tempAktuell - $tempGedaempftAlt);

        return($tempGedaempftNeu);
        }


    /**
    * Returns interpolated hourly values.
    */
    public function interpolateHourly(array $data,$debug=false): array
        {
        $result = [];
        $index=0;
        for ($i = 0; $i < count($data) - 1; $i++) 
            {
            if ($debug>1) echo date("d.m.Y H:i",$data[$i]["TimeStamp"])."   ".$data[$i]["Value"]."   -->   ";
            //$t1 = strtotime($data[$i]['TimeStamp']);
            $t1 = $data[$i]['TimeStamp'];
            $v1 = $data[$i]['Value'];
            if ($debug>1) echo date("d.m.Y H:i",$data[$i+1]["TimeStamp"])."   ".$data[$i+1]["Value"]."\n";
            //$t2 = strtotime($data[$i + 1]['TimeStamp']);
            $t2 = $data[$i + 1]['TimeStamp'];
            $v2 = $data[$i + 1]['Value'];

            // first full hour after t1
            $hour = strtotime(date('Y-m-d H:00:00', $t1));

            if ($hour < $t1) {
                $hour += 3600;
            }

            while ($hour <= $t2) {

                $factor = ($hour - $t1) / ($t2 - $t1);

                $value = $v1 + ($v2 - $v1) * $factor;

                $newentry = [
                    //'TimeStamp' => date('Y-m-d H:00:00', $hour),
                    'TimeStamp' => $hour,
                    'Value' => round($value, 3)
                ];
                $timeok=true;
                if ((isset($result[$index-1])) && ($result[$index-1]["TimeStamp"]==$newentry["TimeStamp"])) $timeok=false;
                if ($timeok) 
                    {
                    $result[$index]=$newentry;
                    if ($debug) echo "    ".date("d.m.Y H:i:s",$newentry["TimeStamp"])."   ".$newentry["Value"]."\n";
                    $index++;
                    }
                $hour += 3600; 
            }
        }

        return $result;
    }

    /* getConfig_xID
     * immer gleiche Vereinheitlichung der Auswertung für OIDs, auch in IPSHeat
     * kann ein Integerwert oder ein String sein
     * wenn String kann es ein Wert aus IPSHeat sein
     *  wenn string
     *      ist IPSHeat installiert
     *      schauen ob Switch, Group oder Program, auflösen in ID, TYP, NAME, MODULE
     *  wenn Nummer
     *      check ob Variable oder Object return Nummer
     *  sonst false
     */
    public function getConfig_xID($configID,$debug=false)
        {
        $result=false;    
        if ((integer)$configID==0) 
            {
            if (isset($this->installedModules["Stromheizung"] ))
                {
                /* wenn sich der String als integer Zahl auflösen lässt, auch diese Zahl nehmen, Achtung bei Zahlen im String !!! */
                if ($debug) echo "   Alternative Erkennung der von \"$configID\", String als OID Wert angegeben, jetzt in Stromheizung/IPLights schauen ob vorhanden.\n";
                $result=array();
                $lightName=$configID;
                $switchId = @$this->heatManager->GetSwitchIdByName($lightName);
                $groupId = @$this->heatManager->GetGroupIdByName($lightName);
                $programId = @$this->heatManager->GetProgramIdByName($lightName);
                //echo "IPSHeat Switch ".$switchId." Group ".$groupId." Program ".$programId."\n";
                if ($switchId)
                    {
                    $result["ID"]=$switchId;
                    $result["TYP"]="Switch";
                    $result["NAME"]=$lightName;
                    $result["MODULE"]="IPSHeat";
                    }
                elseif ($groupId)
                    {	
                    $result["ID"]=$groupId;
                    $result["TYP"]="Group";
                    $result["NAME"]=$lightName;
                    $result["MODULE"]="IPSHeat";
                    }
                elseif ($programId)
                    {	
                    $result["ID"]=$programId;
                    $result["TYP"]="Program";
                    $result["NAME"]=$lightName;
                    $result["MODULE"]="IPSHeat";
                    }
                }
            }    
        else 
            {
            $result=(integer)$configID;
            if ($result !==false) 
                {
                if (@IPS_VariableExists($result)) return($result);
                if (@IPS_ObjectExists($result)) return($result);                     // die Switching Instanz
                return (false);                                             // vielleicht eine korrekte Evaluierung der Zahl, aber die Variable gibt es nicht 
                }		
            }
        return ($result);
        }  


    public function createInnen($innennames)
        {
        $config=array();
        $pos=10;
        foreach ($this->innen as $index=>$innen)
            {
            $name="Innen".$pos;
            if (isset($innennames[$index])) $name=$innennames[$index];
            $config[$innen]["Name"]=$innennames[$index];
            $config[$innen]["Pos"]=$pos;
            $pos += 10;
            }
        return($config);
        }

    /* AutosteuerungRegler::doInnenStatistics
     * aufgerufen von  doStatus
     */
    public function doInnenStatistics($debug=false)
        {
        $archiveOps = new archiveOps(); 
        $result=array();
            $config=array();
            $config["StartTime"]=time()-7*24*60*60;                // kann Unixtime und string Time, eine Woche zurück

            $innennames=array();
            if (isset($this->configHeating["innennames"])) $innennames=$this->configHeating["innennames"];
            $configInnen=$this->createInnen($innennames);
            //print_r($configInnen);
            //$oid=$this->createDummyToWeb("Innen", $this->createInnen($innennames));
            $first=true;
            foreach ($configInnen as $tempId => $tempdata)
                {
                $indoorID=$tempId;
                $data=$archiveOps->getValues($indoorID,$config);
                $starttime=$data["Description"]["Intervals"]["anfang"];
                $endtime=$data["Description"]["Intervals"]["ende"];
                if ($first)
                    {
                    if ($debug) echo "Evaluation of Data from ".date("d.m.Y H:i",$starttime)." to ".date("d.m.Y H:i",$endtime)."\n";
                    $first=false;
                    }
                $maxtemp=$data["Description"]["MaxMin"]["Max"]["Value"];
                $maxtime=$data["Description"]["MaxMin"]["Max"]["TimeStamp"];
                $mintemp=$data["Description"]["MaxMin"]["Min"]["Value"];
                $mintime=$data["Description"]["MaxMin"]["Min"]["TimeStamp"];
                $result[$tempId]["Name"]=$tempdata["Name"];
                $result[$tempId]["Value"]=GetValue($tempId);
                $result[$tempId]["Maxtemp"]["Value"]=$maxtemp;
                $result[$tempId]["Maxtemp"]["TimeStamp"]=$maxtime;
                $result[$tempId]["Mintemp"]["Value"]=$mintemp;
                $result[$tempId]["Mintemp"]["TimeStamp"]=$mintime;
                if ($debug)
                    {
                    echo "Temp Innen ".str_pad($tempdata["Name"],10)." : ".GetValueIfFormatted($tempId)."   ";
                    //echo "\n";                
                    echo "    Max   ".$maxtemp."°C at ".date("D d.m.Y H:i",$maxtime)."   ";
                    //echo "\n";
                    echo "    Min   ".$mintemp."°C at ".date("D d.m.Y H:i",$mintime)."\n";
                    }
                }
            
        return($result);
        }

    public function createKessel()
        {
        $config=array();
        $config[$this->configHeating["kesseltemp"]]["Name"]="Kessel";
        $config[$this->configHeating["kesseltemp"]]["Pos"]=10;
        $config[$this->configHeating["vorlauf"]]["Name"]="Vorlauf";
        $config[$this->configHeating["vorlauf"]]["Pos"]=20;
        $config[$this->configHeating["ruecklauf"]]["Name"]="Ruecklauf";
        $config[$this->configHeating["ruecklauf"]]["Pos"]=30;
        return($config);
        }
        
    /*
     *  links kann nicht direkt Innen sein, muss konvertiert werden
     */
    public function createDummyToWeb($name, $links,$debug=false)
        {
        $wfc = new WfcHandling();
        if ($debug) echo "createDummyToWeb($name \n"; 
        if ($this->categoryId_Heating)
            {
            $found=$this->getDummyInstanceByName($name);
            if ($found)     //checkInstance
                {
                $InnenId = $found;
                }
            else
                {       // createInstance {485D0419-BE97-4548-AA9C-C083EB82E61E}
                $InnenId = IPS_CreateInstance("{485D0419-BE97-4548-AA9C-C083EB82E61E}");
                IPS_SetParent($InnenId, $this->categoryId_Heating);
                IPS_SetName($InnenId, "Innen");
                }
            foreach ($links as $link=>$entry)
                {
                $pos=0;
                if (is_array($entry))
                    {
                    if (isset($entry["Name"])) $name=$entry["Name"];
                    if (isset($entry["Pos"])) $pos=$entry["Pos"];
                    }
                else $name=$entry;
                $wfc->createLinkByDestination($name, $link, $InnenId, $pos); 
                }
            return ($InnenId);
            }
        else 
            {
            echo "Error, createDummyToWeb, category not assigned : ".$this->categoryId_Heating."\n";
            return(false);
            }
        }

    public function getDummyInstanceByName($name)
        {
        $found=false;
        $ipsOps = new ipsOps();
        $childs=$ipsOps->getChildrenIDsOfType($this->categoryId_Heating,OBJECTTYPE_INSTANCE);            
        foreach ($childs as $child)
            {
            if (IPS_GetName($child)==$name) $found=$child;    
            }
        return($found);
        }


	}           // end of class
	

/*****************************************************************************************************
 *
 * extension for statistics, to get more overview of core functions
 *
 *
 */
class AutosteuerungReglerStatistics extends AutosteuerungRegler
    {

    /* Statistics, reports from available data
     *
     */

    public function __construct($debug=false)
        {
	    $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
		IPSUtils_Include ('IPSModuleManager.class.php', 'IPSLibrary::install::IPSModuleManager');
		$moduleManager = new IPSModuleManager('Autosteuerung',$repository);            
        $CategoryIdData     = $moduleManager->GetModuleCategoryID('data');
    	$categoryId_Autosteuerung  = IPS_GetCategoryIDByName("Ansteuerung", $CategoryIdData);            // Unterfunktionen wie Stromheizung, Anwesenheitsberechnung sind hier
        parent::__construct(); // Call the parent constructor  
        $this->DoHeating($categoryId_Autosteuerung,$debug);
        }


    /* AutosteuerungReglerStatistics::doStatus
     * Anzeige als html, nette Darstellung oder als Start eine Tabelle
     * Input aus der Config und doInnenStatistics
     * format of output
     *      style   Tile
     *      timer   true/false
     *      kessel  actual/means
     * Aufruf in Autosteuerung alle 60 Sekunden
     *      stateTimerValueID       Timer
     * Kesselkreislauf als gemittelte Werte oder aktuelle Werte
     */
    public function doStatus($format=false,$debug=false)
        {
        $style="Web";
        $timer=false;
        $kessel="means";
        if (is_array($format))
            {
            if ( (isset($format["style"])) && ($format["style"]=="Tile") ) $style="Tile"; 
            if ( (isset($format["timer"])) && ($format["timer"]=="show") ) $timer=true;  
            if ( (isset($format["kessel"])) && ($format["kessel"]=="actual") ) $kessel="actual";  
            }

        $reglerConf = $this->getConfigHeating(); 

        $display=0;
        $vl=$this->doValueStatistics($reglerConf["vorlauf"],4,$display);             // Mittelwert Integrationszeit 4 Stunden
        $rl=$this->doValueStatistics($reglerConf["ruecklauf"],4,$display);
        $ks=$this->doValueStatistics($reglerConf["kesseltemp"],4,$display);
        $spread=$vl["Means"]["Value"]-$rl["Means"]["Value"];
        if ($debug) echo "Betriebsmodus: Kesseltemp ".$ks["Means"]["Value"]." Vorlauftemp ".$vl["Means"]["Value"]." Ruecklauftemp ".$rl["Means"]["Value"]," Grad  Spreizung aktuell $spread Grad \n";


        $result=$this->doInnenStatistics();                 // ruft die Innentemperaturwerte der letzten Woche ab und schaut sich die statistische Auswertung an 

        $timertime=GetValue($this->stateTimerCounterID);
        $timeraction=date("D H:i",time()+$timertime*60);
        $tanklevel=false; $literpercm=false;
        if (isset($reglerConf["tanklevel"]))  $tanklevel  = GetValue($reglerConf["tanklevel"]);
        if (isset($reglerConf["tanklpercm"])) $literpercm = $reglerConf["tanklpercm"];

        if ($style=="Tile") $cellsdescriptor='<br>';                // weniger Zellen
        else $cellsdescriptor='</td><td>';

        $html  = "";
        $html .= "<table><tr>";
        $html .= "<td>StateEngine</td><td colspan=2>".GetValue($this->stateEngineID)."</td>";
        $html .= "</tr><tr>";
        $html .= "<td>Kesselkreislauf</td>";  
        if ($kessel=="actual")
            {      
            $html .= "<td>".GetValue($reglerConf["vorlauf"])."°C</td>";
            $html .= "<td>".GetValue($reglerConf["ruecklauf"])."°C</td>";
            $html .= "<td>".GetValue($reglerConf["kesseltemp"])."°C</td>";
            }
        else
            {
            $html .= "<td>".$ks["Means"]["Value"]."°C</td>";
            $html .= "<td>".$vl["Means"]["Value"]."°C</td>";
            $html .= "<td>".$rl["Means"]["Value"]."°C</td>";
            }
        foreach ($result as $entry)
            {
            $html .= "</tr><tr>";
            $html .= "<td>".$entry["Name"]."</td>";            
            $html .= "<td>".$entry["Value"]." °C</td>";
            $html .= "<td>Max ".$entry["Maxtemp"]["Value"]." °C".$cellsdescriptor.date("D H:i",$entry["Maxtemp"]["TimeStamp"])."</td>";
            $html .= "<td>Min ".$entry["Mintemp"]["Value"]." °C".$cellsdescriptor.date("D H:i",$entry["Mintemp"]["TimeStamp"])."</td>";            
            }
        if ($timer)
            {
            $html .= "</tr><tr>";  
            $html .= "<td>Timer</td><td>Set ".nf(GetValue($this->stateTimerValueID),"s")."</td><td>Actual ".$timertime." Min</td><td colspan=2> Action at ".$timeraction." Min</td>";  
            }
        if ($tanklevel)
            {
            $html .= "</tr><tr>";  
            $html .= "<td>Tank</td><td>Liter ".$tanklevel." Liter</td>";
            if ($literpercm) $html .= "<td>Tankfüllstand ".round($tanklevel/$literpercm,0)." cm</td>";              
            }                
        $html .= "</tr>";
        $html .= "</table>";
        return ($html);
        }

    /* AutosteuerungReglerStatistics::doStatistics
     * erzeugt ein array mit statistischen Auswertungen
     * kombiniert mit einem html Table
     * nutzt getConfigHeating,getGasolineID, archiveOps, Calculations
     *
     */
    public function doStatistics($format=false)
        {
        if ($format===true) $debug=true;
        $style="Web";        
        if (is_array($format))
            {
            if ( (isset($format["style"])) && ($format["style"]=="Tile") ) $style="Tile"; 
            if ( (isset($format["debug"])) ) $debug=$format["debug"];  
            }


        $ergebnis = array();

        // Tankanzeige etc.
        $reglerConf = $this->getConfigHeating();
        if ($debug>1)  { echo "Autosteuerung Regler Configuration:\n"; print_r($reglerConf); }
        $tanklevelId=$reglerConf["tanklevel"];
        $tanklevel = GetValue($tanklevelId);
        $ergebnis["Tanklevel"]["Raw"]=$tanklevel;
        if ($debug) echo "   Tanklevel ($tanklevelId)      : $tanklevel Liter (aktueller Messwert von Anzeige, ungefiltert)\n";
        $oelverbrauchID=$this->getGasolineID();
        $liters=GetValue($oelverbrauchID);
        $ergebnis["Gasoline"]["Total"]=$liters;
        if ($debug) echo "   Oelheizung aktuell verbraucht : $liters Liter (geschätzt von Brenner Laufzeit)\n";

        /* Tages und Wochenverbauch, tagesaktuell
        * Tageswerte in das Archiv, not counted
        * Auswertung in eine html Tabelle
        */

        $energyID = $energyID = $reglerConf["energy"];

        $archiveOps = new archiveOps(); 
        $config=array();
        $config["StartTime"]=time()-8*24*60*60;                // kann Unixtime und string Time, viele Energiewerte
        $energy=$archiveOps->getValues($energyID,$config);
        $gasoline=$archiveOps->getValues($oelverbrauchID,$config);
        $config["StartTime"]=time()-60*24*60*60;               // lange Historie für genaue Werte 
        $config["cleanupData"]["Range"]["max"]=6000; $config["cleanupData"]["Range"]["min"]=100;
        $resultAll = $archiveOps->getValues($tanklevelId,$config); 
        $result=$resultAll["Values"];
        $ca = new Calculations;
        $liter = $ca->damping($result,5*24);        // in Stunden
        $event = $ca->getEvent();
        // herausrechnen, aktueller Stand, Verbrauch pro Woche   //Gesamt/Monatsverbrauch direkt aus dem Tanklevel, Ungenauigkeit ca +/- 1cm  ca. 80l
        //print_r($liter);

        // Verbrauch 1 Woche und aktueller Wert
        $targettime=time()-7*24*60*60;
        if ($debug) echo "\n";

        // incoming energy parameters tank level estimated, gasoline calc, energy consumed
        [$actual,$start]=$ca->lasttime($liter,$targettime,$event);  
        $consumption =  round(abs($actual-$start),1); 
        if ($debug) echo "   Tanklevel,        Wert vor 1 Woche ist : ".round($start,0)." Aktuell : ".round($actual,0)."  Verbrauch : $consumption l \n";
        $ergebnis["Tanklevel"]["Actual"]=round($actual,0);
        $ergebnis["Tanklevel"]["Week"]=$consumption;

        [$actual,$start]=$ca->lasttime($gasoline["Values"],$targettime);  
        $consumption =  round(abs($actual-$start),1);  
        if ($debug) echo "   Ölverbrauch,      Wert vor 1 Woche ist : ".round($start,1)." Aktuell : ".round($actual,1)."  Verbrauch : $consumption l \n";
        $ergebnis["Gasoline"]["Week"]=$consumption;

        [$actual,$start]=$ca->lasttime($energy["Values"],$targettime);    
        $consumption =  round(abs($actual-$start),3);  
        if ($debug) echo "   Energieverbrauch, Wert vor 1 Woche ist : ".round($start,1)." Aktuell : ".round($actual,1)."  Verbrauch $consumption kWh \n";
        $ergebnis["Energy"]["Actual"]=round(GetValue($energyID),3);
        $ergebnis["Energy"]["Week"]=$consumption;

        // Verbrauch 1 Tag und aktueller Wert
        $targettime=time()-1*24*60*60;
        if ($debug) echo "\n";

        // incoming energy parameters tank level estimated, gasoline calc, energy consumed
        [$actual,$start]=$ca->lasttime($liter,$targettime,$event); 
        $consumption = round(abs($actual-$start),1) ;  
        if ($debug) echo "   Tanklevel,        Wert vor 1 Tag ist : ".round($start,0)." Aktuell : ".round($actual,0)."  Verbrauch : $consumption l \n";
        $ergebnis["Tanklevel"]["Day"]=$consumption;

        [$actual,$start]=$ca->lasttime($gasoline["Values"],$targettime);   
        $consumption = round(abs($actual-$start),1) ; 
        if ($debug) echo "   Ölverbrauch,      Wert vor 1 Tag ist : ".round($start,1)." Aktuell : ".round($actual,1)."  Verbrauch : $consumption l \n";
        $ergebnis["Gasoline"]["Day"]=$consumption;

        [$actual,$start]=$ca->lasttime($energy["Values"],$targettime); 
        $consumption = round(abs($actual-$start),3);    
        if ($debug) echo "   Energieverbrauch, Wert vor 1 Tag ist : ".round($start,1)." Aktuell : ".round($actual,1)."  Verbrauch : $consumption kWh \n";
        $ergebnis["Energy"]["Day"]=$consumption;

        $html  = "";
        $html .= "<table><tr>";
        $html .= "<td>Tanklevel</td><td>".$ergebnis["Tanklevel"]["Raw"]."/".$ergebnis["Tanklevel"]["Actual"]." l</td>";
        $html .= "<td>".$ergebnis["Tanklevel"]["Day"]." l</td>";
        $html .= "<td>".$ergebnis["Tanklevel"]["Week"]." l</td>";
        $html .= "</tr><tr>";
        $html .= "<td>Gasoline</td><td>".$ergebnis["Gasoline"]["Total"]." l</td>";
        $html .= "<td>".$ergebnis["Gasoline"]["Day"]." l</td>";
        $html .= "<td>".$ergebnis["Gasoline"]["Week"]." l</td>";
        $html .= "</tr><tr>";
        $html .= "<td>Energy</td><td>".$ergebnis["Energy"]["Actual"]." kWh</td>";
        $html .= "<td>".$ergebnis["Energy"]["Day"]." kWh</td>";
        $html .= "<td>".$ergebnis["Energy"]["Week"]." kWh</td>";
        $html .= "</tr>";
        $html .= "</table>";        
        $ergebnis["html"]=$html;

        return($ergebnis);
        }


    /* AutosteuerungReglerStatistics::doValueStatistics
     * liefert die statistische Auswertung der letzten Woche für eine Variable
     * Input: VariableID, IntegrationTime, Debug
     * Output: Array mit Name, Value, Max, Min
     */
    public function doValueStatistics($indoorID,$integrationTime=7*24,$debug=false)
        {
        $archiveOps = new archiveOps(); 
        $result=array();
        $config=array();
        $config["StartTime"]=time()-$integrationTime*60*60;                // kann Unixtime und string Time, eine Woche zurück

        $data=$archiveOps->getValues($indoorID,$config);
        $starttime=$data["Description"]["Intervals"]["anfang"];
        $endtime=$data["Description"]["Intervals"]["ende"];
        $maxtemp=$data["Description"]["MaxMin"]["Max"]["Value"];
        $maxtime=$data["Description"]["MaxMin"]["Max"]["TimeStamp"];
        $mintemp=$data["Description"]["MaxMin"]["Min"]["Value"];
        $mintime=$data["Description"]["MaxMin"]["Min"]["TimeStamp"];
        $meanstemp=round($data["Description"]["MaxMin"]["Means"]["Value"],1);
        $meanstime=$data["Description"]["MaxMin"]["Means"]["TimeStamp"];        
        if ($debug>1) print_r($data["Description"]);        
        $result["Name"]=IPS_GetName($indoorID);
        $result["Value"]=GetValue($indoorID);
        $result["Max"]["Value"]=$maxtemp;
        $result["Max"]["TimeStamp"]=$maxtime;
        $result["Min"]["Value"]=$mintemp;
        $result["Min"]["TimeStamp"]=$mintime;
        $result["Means"]["Value"]=$meanstemp;
        $result["Means"]["TimeStamp"]=$meanstime;
        if ($debug)
            {
            echo "Temp Innen ".str_pad($result["Name"],10)." : ".GetValueIfFormatted($indoorID)."   ";
            echo "    Max   ".$maxtemp."°C at ".date("D d.m.Y H:i",$maxtime)."   ";
            echo "    Min   ".$mintemp."°C at ".date("D d.m.Y H:i",$mintime)."   ";
            echo "    Means ".$meanstemp."°C at ".date("D d.m.Y H:i",$meanstime)."\n";
            }
        return($result);
        }


    /* AutosteuerungReglerStatistics::doEfficiency
     * schöner Zeitverlauf mit Tageswerten für hier default insgesamt 60 Tage, inludiert Prognosedaten
     * stellt dar
     *      OutdoorTemp     globaler Temperaturwert plus Prognosedaten
     *      Oelverbrauch    der integrierte Zählwert der Verbrauchten Ölmenge, zurückrechnen auf Tagesverbrauchswerte
     *      Heiztagtemp     gemittelter Wert der letzten drei Tage
     *      Effizienz       wieviele Liter Öl für eine Raumtempertur von 25 Grad
     *
     * Feature Request: tatsächliche Raumtemperatur nehmen
     */
    public function doEfficiency($days=60,$debug=false)
        {
        $html="";
        
        $html .= "<table>";                     // Darstellung als tabelle

        $archiveOps = new archiveOps();             
        $categoryId_Global  = IPS_GetCategoryIDByName('Global',   $this->categoryIdData);     
        $outdoorID        = IPS_GetObjectIDByName("OutdoorTemp",$categoryId_Global);

        // the last 60 or param days, to see change in temperature of Global OutdoorTemp + prognoseWeatherData as interpolated hourly values
        $start=time()-$days*24*60*60;
        $analyseConfig1=["StartTime"=>$start,"EndTime"=>time()];
        //$analyseConfig1["Aggregated"]="daily";
        $analyseConfig1["meansRoll"]["direction"]="Backward";                            // Messwertedarstellung 0 ist der älteste Wert, der nächste Wert ist schon teil des Mittelwertes
        $analyseConfig1["meansRoll"]["TimeStampPos"]="End";                                             // wenn nicht Mid, wird zum Zeitstempel, an dem berechnet wurde abgespeichert
        $resultAll = $archiveOps->getValues($outdoorID,$analyseConfig1,($debug)); 
        $result=$resultAll["Values"];                 // true mit Debug, aus dem Archiv geladene Datenserie nicht einschränken

        $categoryId_Autosteuerung  = IPS_GetCategoryIDByName("Ansteuerung", $this->categoryIdData);
        $ca = new Calculations;

        $ar = new AutosteuerungRegler();            // Heizungssteuerung, immer in der Loop
        $ar->DoHeating($categoryId_Autosteuerung); 
        $result = $ar->interpolateHourly(array_merge($result,$ar->prognoseWeatherData()));

        // die Stundenwerte werden täglich aggregiert, Wert in der Mitte

        $analyseConfig3=["StartTime"=>$start,"EndTime"=>time()];
        //$analyseConfig3["Aggregated"]="daily";            // da gibt es kein Average
        $analyseConfig3["DataType"]="Array";
        $analyseConfig3["manAggregate"]=["Aggregate" => "daily", "Format" => "standard"];         // falsches Format
        //$analyseConfig3["manAggregate"]="daily";
        $analyseConfig3["meansRoll"]["direction"]="Backward";                            // Messwertedarstellung 0 ist der älteste Wert, der nächste Wert ist schon teil des Mittelwertes
        $analyseConfig3["meansRoll"]["TimeStampPos"]="Mid";                                             // wenn nicht Mid, wird zum Zeitstempel, an dem berechnet wurde abgespeichert
        $resultday = $archiveOps->getValues($result,$analyseConfig3,($debug))["Values"];

        $oelverbrauchID=$ar->gasolineID;
        $gasoline=$archiveOps->getValues($oelverbrauchID,$analyseConfig1);
        //print_r($gasoline);
        $consumption=array(); $first=true;
        foreach ($gasoline["Values"] as $entry)
            {
            if ($first)
                {
                $first=false;
                $oldvalue=$entry["Value"];
                $valueday=$oldvalue;
                }
            else
                {
                $dateday=date("d.m.Y",$entry["TimeStamp"]-12*60*60);            // in die Mitte des vorigen Tages bringen
                $oldvalueday=$valueday;
                $valueday=$entry["Value"]-$oldvalue;
                if (($valueday/$oldvalueday)<2)
                    {
                    //echo "$dateday   ".str_pad(round($valueday,1),5)." ".str_pad(round($entry["Value"],1),12)."\n";
                    $consumption[$dateday]=$valueday;
                    }
                $oldvalue=$entry["Value"];
                }
            }

        //print_R($resultday);
        echo "Date             Outdoor(global) Gasoline Efficency\n";
        echo "                 3days day           day    l/°K           \n";

        $heatday=0; $heatsum=array(); $days=3; $first=true; $heatmean=false;
        foreach ($resultday as $entry)
            {
            $dateday=date("d.m.Y",$entry["TimeStamp"]);
            // calc 3 day average on the fly
            $heatsum[$heatday]=$entry["Avg"];
            $heatday++; 
            if ($heatday>=$days) 
                {
                $heatday=0;            // Pointer of 3 days
                if ($first) $first=false;
                }
            if ($first===false)
                {
                $heats=0;
                for ($i=0;($i<$days);$i++) $heats += $heatsum[$i];
                $heatmean = $heats/$days;
                }

            if (isset($consumption[$dateday])) 
                {
                $gasolinedaily=$consumption[$dateday];
                $heatdiff=25-$entry["Avg"];
                $efficiency=$gasolinedaily/$heatdiff;
                }
            else 
                { 
                $gasolinedaily=""; 
                $efficiency=0; 
                }
            // Date
            echo date("d.m.Y",$entry["TimeStamp"])."   ";
            // means outdoor temp
            if ($heatmean) $text=str_pad(round($heatmean,1),6);
            else $text = str_pad("",6); 
            echo $text;
            // otdoor temp   gasoline
            echo str_pad(round($entry["Avg"],1),12)."  ".str_pad($gasolinedaily,5)."  ";
            if ($efficiency==0) echo str_pad("",5);
            else echo str_pad(round($efficiency,1),5);
            echo " | Min ".str_pad(round($entry["Min"],1),5)."  ".date("d.m.Y H:i",$entry["MinTime"])." | Max ".str_pad(round($entry["Max"],1),5)."  ".date("d.m.Y H:i",$entry["MaxTime"])."\n";

            $html .= "<tr>";
            $html .= "<td>".date("d.m.Y",$entry["TimeStamp"])."</td><td>".$text."</td>";
            $html .= "<td>".round($entry["Avg"],1)."</td>";
            $html .= "<td>".$gasolinedaily."</td>";
            $html .= "<td>".round($efficiency,2)." l/°C</td>";
            $html .= "</tr>";
            }

        $html .= "</table>";        
        return ($html);
        }

    /* AutosteuerungReglerStatistics::doEfficiencyDetailled
     * schöner aber etwas detaillierterer Zeitverlauf mit Tageswerten für hier default insgesamt 6 Tage
     * stellt dar
     *      OutdoorTemp     gemessener Sensor Temperaturwert "aussen"
     *      Oelverbrauch    der integrierte Zählwert der Verbrauchten Ölmenge, zurückrechnen auf Tagesverbrauchswerte
     *      Heiztagtemp     gemittelter Wert der letzten drei Tage
     *      Effizienz       wieviele Liter Öl für eine Raumtempertur von 25 Grad
     *
     * Feature Request: tatsächliche Raumtemperatur nehmen
     */
    public function doEfficiencyDetailed($days=6,$debug=false)
        {
        $archiveOps = new archiveOps(); 
        $html="";
        $html .= "<table>";                     // Darstellung als tabelle

        if ($debug) echo "Get daily values of gasoline consumption:\n";
        $configHeating  = $this->getConfigHeating();
        $oelverbrauchID = $this->getGasolineID();

        $werte=array();
            $config=array();
            $config["StartTime"]=time()-$days*24*60*60;               

            $result=$archiveOps->getValues($oelverbrauchID,$config); 
            //print_R($result["Values"]);
            if ($debug) echo "Gasoline consumption:\n"; $first=true;
            foreach ($result["Values"] as $index => $entry)
                {
                $id=date("d.m",$entry["TimeStamp"]-2*60*60);
                if ($first)
                    {
                    $first=false;      
                    if ($debug) echo str_pad($id,10)."     ".str_pad("",10).str_pad(round($entry["Value"],1),10)." \n";
                    }
                else 
                    {
                    $newvalue=round($entry["Value"]-$oldvalue,1);
                    $werte[$id]["Gasoline"]=$newvalue;
                    if ($debug) echo str_pad($id,10)."     ".str_pad($newvalue,10).str_pad(round($entry["Value"],1),10)." \n";
                    }
                $oldvalue=$entry["Value"]; 
                }

            $config["manAggregate"]=["Aggregate" => "daily", "Format" => "standard"]; 
            $result=$archiveOps->getValues($configHeating["aussen"],$config); 
            //print_R($result["Values"]);
            if ($debug) echo "Outdoor Temperature, measured:\n";
            foreach ($result["Values"] as $index => $entry)
                {
                $id=date("d.m",$entry["TimeStamp"]);
                if ($debug) echo date("D d.m.Y H:i",$entry["TimeStamp"])."     ".str_pad(round($entry["Avg"],1),10)."  Min : ".date("H:i",$entry["MinTime"])."     ".str_pad(round($entry["Min"],1),10)."  Max: ".date("H:i",$entry["MaxTime"])."     ".str_pad(round($entry["Max"],1),10)."\n";
                $werte[$id]["Outdoor"]=round($entry["Avg"],1);
                }
            $result=$archiveOps->getValues($configHeating["vorlauf"],$config); 
            //print_R($result["Values"]);
            if ($debug) echo "Vorlauftemp:\n";
            foreach ($result["Values"] as $index => $entry)
                {
                $id=date("d.m",$entry["TimeStamp"]);
                if ($debug) echo date("D d.m.Y H:i",$entry["TimeStamp"])."     ".str_pad(round($entry["Avg"],1),10)."  Min : ".date("H:i",$entry["MinTime"])."     ".str_pad(round($entry["Min"],1),10)."  Max: ".date("H:i",$entry["MaxTime"])."     ".str_pad(round($entry["Max"],1),10)."\n";
                $werte[$id]["Vorlauf"]=round($entry["Avg"],1);
                }            

            $result=$archiveOps->getValues($configHeating["ruecklauf"],$config); 
            //print_R($result["Values"]);
            if ($debug) echo "Ruecklauftemp:\n";
            foreach ($result["Values"] as $index => $entry)
                {
                $id=date("d.m",$entry["TimeStamp"]);
                if ($debug) echo date("D d.m.Y H:i",$entry["TimeStamp"])."     ".str_pad(round($entry["Avg"],1),10)."  Min : ".date("H:i",$entry["MinTime"])."     ".str_pad(round($entry["Min"],1),10)."  Max: ".date("H:i",$entry["MaxTime"])."     ".str_pad(round($entry["Max"],1),10)."\n";
                $werte[$id]["Ruecklauf"]=round($entry["Avg"],1);
                if (isset($werte[$id]["Vorlauf"]))  $werte[$id]["Spreizung"]=$werte[$id]["Vorlauf"]-$werte[$id]["Ruecklauf"];
                }            

            $result=$archiveOps->getValues($configHeating["kesseltemp"],$config,true); 
            //print_R($result["Values"]);
            if ($debug) echo "Kesseltemp:\n";
            foreach ($result["Values"] as $index => $entry)
                {
                $id=date("d.m",$entry["TimeStamp"]);
                if ($debug) echo date("D d.m.Y H:i",$entry["TimeStamp"])."     ".str_pad(round($entry["Avg"],1),10)."  Min : ".date("H:i",$entry["MinTime"])."     ".str_pad(round($entry["Min"],1),10)."  Max: ".date("H:i",$entry["MaxTime"])."     ".str_pad(round($entry["Max"],1),10)."\n";
                $werte[$id]["Kessel"]=round($entry["Avg"],1);
                }            
            //echo " kesseltemp 15016  outdoor 49846  vl 53813 rl 32707   \n";
            echo "Tag   Aussen   \n";
            foreach ($werte as $id => $entry)
                {
                $html .= "<tr>";
                $html .= "<td>".$id."</td>";
                echo str_pad($id,10);
                if (isset($entry["Outdoor"])) 
                    {
                    echo str_pad($entry["Outdoor"],10); 
                    $html .= "<td>".$entry["Outdoor"]." °C</td>";
                    }
                else 
                    {
                    echo str_pad("",10);
                    $html .= "<td></td>";
                    }
                if (isset($entry["Kessel"])) 
                    {
                    echo str_pad($entry["Kessel"],10); 
                    $html .= "<td>".$entry["Kessel"]." °C</td>";
                    }
                else 
                    {
                    echo str_pad("",10);
                    $html .= "<td></td>";
                    }
                if (isset($entry["Vorlauf"])) 
                    {
                    echo str_pad($entry["Vorlauf"],10);
                    $html .= "<td>".$entry["Vorlauf"]." °C</td>"; 
                    }
                else 
                    {
                    echo str_pad("",10);
                    $html .= "<td></td>";
                    }
                if (isset($entry["Ruecklauf"])) 
                    {
                    echo str_pad($entry["Ruecklauf"],10);
                    $html .= "<td>".$entry["Ruecklauf"]." °C</td>"; 
                    }
                else 
                    {
                    echo str_pad("",10);                    
                    $html .= "<td></td>";
                    }
                if (isset($entry["Spreizung"])) 
                    {
                    echo str_pad($entry["Spreizung"],10);
                    $html .= "<td>".$entry["Spreizung"]." °K</td>"; 
                    }
                else 
                    {
                    echo str_pad("",10);
                    $html .= "<td></td>";
                    }
                if (isset($entry["Gasoline"])) 
                    {
                    echo str_pad($entry["Gasoline"],10); 
                    $html .= "<td>".$entry["Gasoline"]." l</td>";
                    }
                else 
                    {
                    echo str_pad("",10);
                    $html .= "<td></td>";
                    }
                if (isset($entry["Outdoor"]) && isset($entry["Gasoline"])) 
                    {
                    $efficiency = round(($entry["Gasoline"]/(25-$entry["Outdoor"])),2);
                    echo str_pad($efficiency." Liter/Grad",10);
                    $html .= "<td>".$efficiency." Liter/Grad</td>"; 
                    }
                else 
                    {
                    echo str_pad("",10);
                    $html .= "<td></td>";
                    }
                $html .= "</tr>";
                echo "\n"; 
                }


        $html .= "<table>";
        return($html);
        }




    }


/*****************************************************************************************************
 *
 * Anwesenheitssimulation in der Autosteuerung
 *
 * Routinen zur Anwesenheitssimulation
 *
 *      InitMesagePuffer
 *      WriteLink
 *      
 *      
 **************************************************************************************************************/


class AutosteuerungAnwesenheitssimulation extends AutosteuerungFunktionen
	{

	protected $log_File="Default";
	protected $script_Id="Default";
	protected $nachrichteninput_Id="Default";
	protected $installedmodules;
    protected $categoryIdData,$categoryIdApp;
	protected $zeile=array();
	protected $scriptIdHeatControl;	

    protected $configuration;                   // Configuration from Config File
    protected $config=array();                  // internal configuration

    protected $htmlLogging=true;

    /**************************/

	public function __construct($logfile="No-Output",$nachrichteninput_Id="Ohne")
		{
		//echo "Logfile Construct\n";
        $this->configuration = $this->set_Configuration();
		
		/******************************* Init *********/
		$this->log_File=$logfile;
		$this->nachrichteninput_Id=$nachrichteninput_Id;			
		$this->Init();      /* Autosteuerung_HeatControl Script ID wird festgelegt in $this->scriptIdHeatControl */

		/******************************* File Logging *********/
		$this->InitLogMessage();
		
		/******************************* Nachrichten Logging *********/
		$type=3;$profile=""; $this->zeile=array();
        $this->config["HTMLOutput"]=$this->htmlLogging;
		$this->InitLogNachrichten($type,$profile);      /*  ruft das Geraete spezifische InitMesagePuffer() auf */
		}

	function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl)
		{
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$this->zeile[$i] = CreateVariableByName($vid,"Zeile".$i,$type,$profile,"",$i*10,$scriptIdHeatControl);
		}

	function InitMesagePuffer($type=3,$profile="")                  // AutosteuerungAnwesenheitssimulation
		{
        //echo "AutosteuerungAnwesenheitssimulation::InitMesagePuffer\n";		
		if ($this->nachrichteninput_Id != "Ohne")
			{
			// bei etwas anderem als einem String stimmt der defaultwert nicht
			$vid=@IPS_GetObjectIDByName("Schaltbefehle",$this->nachrichteninput_Id);
			if ($vid===false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Anwesenheitssimulation InitMessagePuffer, keine Kategorie Schaltbefehle in '.$this->nachrichteninput_Id);
				}
			}
		else
			{
			/* auch Wenn "Ohne" angegeben wird, wird gelogged, Verzeichnis wird dann selbst ermittelt */
			//echo "  Kategorien, Variablen und Links im Datenverzeichnis Autosteuerung : ".$this->categoryIdData."  (".IPS_GetName($this->categoryIdData).")\n";
			$this->nachrichteninput_Id=@IPS_GetObjectIDByName("Schaltbefehle-Anwesenheitssimulation",$this->categoryIdData);
			$vid=@IPS_GetObjectIDByName("Schaltbefehle",$this->nachrichteninput_Id);
			if ($vid==false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Anwesenheitssimulation InitMessagePuffer, keine Kategorie Schaltbefehle in '.$this->nachrichteninput_Id);
				}
			}

        if ($vid)
            {
            if ($this->config["HTMLOutput"])
                {
                //echo "AutosteuerungAnwesenheitssimulation::InitMesagePuffer, Init Html Message buffer\n";
                $sumTableID = CreateVariable("MessageTable", 3,  $vid, 900 , '~HTMLBox',null,null,""); // obige Informationen als kleine Tabelle erstellen
                $storeTableID = CreateVariable("MessageStorage", 3,  $vid, 910 , '',null,null,""); // die Tabelle in einem größerem Umfeld speichern
                IPS_SetHidden($storeTableID,true);                    // Nachrichtenarray nicht anzeigen
                $this->config["storeTableID"]=$storeTableID;
                $this->config["sumTableID"]=$sumTableID;
                $this->config["nachrichteninput_Id"]=$vid;
                SetValue($sumTableID,$this->PrintNachrichten(true));            // true für htmlOutput
                }
            else
                {
				//EmptyCategory($vid);			
				for ($i=1; $i<17;$i++)	{ $this->WriteLink($i,$type,$vid,$profile,null); }                    
                }
            }
		}

	}

/*****************************************************************************************************
 *
 * Alexa in der Autosteuerung
 *
 * Routinen zur Darstellung der Alexa Funktionen von Amazon
 *
 * Achtung, beim kopieren von Defaultfunktionen auf folgende Punkte aufpassen:
 *    Links und Namen in Init MessagePugffer adaptieren
 *
 *
 **************************************************************************************************************/


class AutosteuerungAlexa extends AutosteuerungFunktionen
	{

	protected $log_File="Default";
	protected $script_Id="Default";
	protected $nachrichteninput_Id="Default";
	protected $installedmodules;
    protected $categoryIdData,$categoryIdApp;
	protected $zeile=array();
	protected $scriptIdHeatControl;	

    protected $configuration;                   // Configuration from Config File
    protected $config=array();                  // internal configuration

    protected $htmlLogging=true;
    
    /**************************/

	public function __construct($logfile="No-Output",$nachrichteninput_Id="Ohne")
		{
		//echo "Logfile Construct\n";
        $this->configuration = $this->set_Configuration();
		
		/******************************* Init *********/
		$this->log_File=$logfile;
		$this->nachrichteninput_Id=$nachrichteninput_Id;			
		$this->Init();      /* Autosteuerung_HeatControl Script ID wird festgelegt in $this->scriptIdHeatControl */

		/******************************* File Logging *********/
		$this->InitLogMessage();
		
		/******************************* Nachrichten Logging *********/
		$type=3;$profile=""; $this->zeile=array();
        $this->config["HTMLOutput"]=$this->htmlLogging;        
		$this->InitLogNachrichten($type,$profile);          /*  ruft das Geraete spezifische InitMesagePuffer() auf */
		}

	function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl)
		{
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$this->zeile[$i] = CreateVariableByName($vid,"Zeile".$i,$type,$profile,"",$i*10,$scriptIdHeatControl);
		}

	function InitMesagePuffer($type=3,$profile="")
		{		
		if ($this->nachrichteninput_Id != "Ohne")
			{
			// bei etwas anderem als einem String stimmt der defaultwert nicht
			$vid=@IPS_GetObjectIDByName("Nachrichten",$this->nachrichteninput_Id);	/* <<<<<<< change here */
			if ($vid===false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Anwesenheitssimulation InitMessagePuffer, keine Kategorie Schaltbefehle in '.$this->nachrichteninput_Id);
				}
			}
		else
			{
			/* auch Wenn "Ohne" angegeben wird, wird gelogged, Verzeichnis wird dann selbst ermittelt */
			//echo "  Kategorien, Variablen und Links im Datenverzeichnis Autosteuerung : ".$this->categoryIdData."  (".IPS_GetName($this->categoryIdData).")\n";
			$this->nachrichteninput_Id=@IPS_GetObjectIDByName("Nachrichten-Alexa",$this->categoryIdData);	/* <<<<<<< change here */
			$vid=@IPS_GetObjectIDByName("Nachrichten",$this->nachrichteninput_Id);							/* <<<<<<< change here */
			if ($vid==false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Anwesenheitssimulation InitMessagePuffer, keine Kategorie Schaltbefehle in '.$this->nachrichteninput_Id);
				}
			}
        if ($vid)
            {
            if ($this->config["HTMLOutput"])
                {
                //echo "AutosteuerungAnwesenheitssimulation::InitMesagePuffer, Init Html Message buffer\n";
                $sumTableID = CreateVariable("MessageTable", 3,  $vid, 900 , '~HTMLBox',null,null,""); // obige Informationen als kleine Tabelle erstellen
                $storeTableID = CreateVariable("MessageStorage", 3,  $vid, 910 , '',null,null,""); // die Tabelle in einem größerem Umfeld speichern
                IPS_SetHidden($storeTableID,true);                    // Nachrichtenarray nicht anzeigen
                $this->config["storeTableID"]=$storeTableID;
                $this->config["sumTableID"]=$sumTableID;
                $this->config["nachrichteninput_Id"]=$vid;
                SetValue($sumTableID,$this->PrintNachrichten(true));            // true für htmlOutput
                }
            else
                {
				//EmptyCategory($vid);			
				for ($i=1; $i<17;$i++)	{ $this->WriteLink($i,$type,$vid,$profile,null); }                    
                }
            }            
		}

	}
										
/*****************************************************************************************************
 *
 * Stromheizung in der Autosteuerung
 *
 * Routinen zur Stromheizungssteuerung aufgebaut auf die Standard Autosteuerungsklasse die kleine Nachrichtenspeicher aufbaut
 * zusaetzlich wird auch in Files gelogged. Hier werden beim Aufruf die Logging und Nachrichtenspeicher Default genutzt.
 * Default bedeutet ohne
 *
 * es werden statt Nachrichten ein Kalendar dargestellt
 * im construct muss Init() aufgerufen werden das eigentlich nur $this->scriptIdHeatControl bestimmt.
 * dann InitLogMessage() dass bei Defaultwert kein Logfile anlegt
 * dann InitLogNachrichten das InitMesagePuffer($type,$profile) aufruft.
 *
 *  __construct
 *  getStatus
 *  getCategoryIdTab
 *  WriteLink, CreateLink, UpdateLinks
 *  getWochenplanID, getZeile1ID, getAutoFillID, writeWochenplan
 *  InitMesagePuffer
 *  ShiftforNextDay
 *  setAutoFill
 *  getStatusfromProfile
 *  EvaluateAutoStatus
 *  feiertag
 *  SetupKalender
 *
 **************************************************************************************************************/


class AutosteuerungStromheizung extends AutosteuerungFunktionen
	{

	protected $log_File="Default";
	protected $script_Id="Default";
	protected $nachrichteninput_Id="Default";
	protected $installedmodules;
    protected $categoryIdData,$categoryIdApp;
	protected $zeile=array();
	protected $scriptIdHeatControl;
    protected $categoryIdTab;
	
    protected $configuration;                   // Configuration from Config File

    /**************************/

	public function __construct($logfile="No-Output",$nachrichteninput_Id="Ohne")
		{
		//echo "Logfile Construct\n";
        $debug=false;
        $this->configuration = $this->set_Configuration();
		
		/******************************* Init *********/
		$this->log_File=$logfile;
		$this->nachrichteninput_Id=$nachrichteninput_Id;			
		$this->Init();          //class AutosteuerungFunktionen, Autosteuerung_HeatControl Script ID wird festgelegt in $this->scriptIdHeatControl, Category Path entspechend config.ini angelegt 

		/******************************* File Logging *********/
		$this->InitLogMessage($debug);              // tut nix wenn $logfile="No-Output"
		
		/******************************* Nachrichten Logging *********/
		$this->zeile=array();		
		//$type=1;$profile="AusEin"; 		/* Umstellen auf Boolean und Standard Profil für bessere Darstellung Mobile Frontend*/
		$type=0;$profile="~Switch";
		$this->InitLogNachrichten($type,$profile);          	/*  nur durchreichen, ruft das Geraete spezifische InitMesagePuffer() in dieser class auf */

        $repository = 'https://raw.githubusercontent.com//wolfgangjoebstl/BKSLibrary/master/';
        if (!isset($moduleManager)) 
            {
            IPSUtils_Include ('IPSModuleManager.class.php', 'IPSLibrary::install::IPSModuleManager');
            $moduleManager = new IPSModuleManager('Autosteuerung',$repository);
            }
        $Mobile_Enabled        = $moduleManager->GetConfigValueDef('Enabled', 'Mobile',false);
        if ($Mobile_Enabled==true)
            {	
            $Mobile_Path        	 = $moduleManager->GetConfigValue('Path', 'Mobile');
            }
        $this->categoryIdTab         = CreateCategoryPath($Mobile_Path.".Stromheizung");

		}

    /* rausfinden wie AutosteuerungStromheizung konfiguriert wurde */

    function getStatus()
        {
        echo "Logfile ist hier abgelegt : ".$this->log_File."\n";    
        }

	function getCategoryIdTab()
		{	
		return($this->categoryIdTab);
		}

	/*************
	 *
	 * schreibt einen Link mit aktuellem Datum auf zeile1 bis zeile16
	 * $i		Zeilennummer (1-16)
	 * $type	Type Boolen, Integer, Float oder String
	 * $vid	parent in der die Zeile1 bis zeile16 angelegt werden
	 * $profile	wenn notwendig
	 * $sctriptIdHeatControl	ist das Action Script
	 *
	 *****************************************/

	function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl)
		{
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$this->zeile[$i] = CreateVariableByName($vid,"Zeile".$i,$type,$profile,"",$i*10,$scriptIdHeatControl);
		}

	function CreateLink($i,$sourceCategory,$linkCategory)
		{
		$this->zeile[$i] = @IPS_GetObjectIDByName("Zeile".$i,$sourceCategory);
		if ($this->zeile[$i]) CreateLinkByDestination(date("D d",time()+(($i-1)*24*60*60)), $this->zeile[$i], $linkCategory,  (($i*10)+100));		
		}

    /* unter linkCategory werden Links auf die einzelnen Zeilen des Wochenplans erstellt
     * der Name der Links ist aufsteigend beginnend mit dem aktuellen Tag
     */

	function UpdateLinks($linkCategory)
		{
		for ($i=1;$i<17;$i++)
			{
			if ($this->zeile[$i]) 
				{
				CreateLinkByDestination(date("D d",time()+(($i-1)*24*60*60)), $this->zeile[$i], $linkCategory, (($i*10)+100));
				}
			}		
		}

    /* sucht die Variable Wochenplan im Nachrichtenspeicher/Wochenplan*/    
		
	function getWochenplanID()
		{	
		return(@IPS_GetObjectIDByName("Wochenplan",$this->nachrichteninput_Id));
		}
	
	function getZeile1ID()
		{	
		return(@IPS_GetObjectIDByName("Zeile1",$this->nachrichteninput_Id));
		}

    function getAutoFillID()
		{	
		return(@IPS_GetObjectIDByName("AutoFill",$this->getWochenplanID()));
		}

	function writeWochenplan()
		{
        $wochenplanID=$this->getWochenplanID();	
		echo "Wochenplan ID : ".$wochenplanID."   ".IPS_GetName($wochenplanID)."\n";
        $childIDs=IPS_GetChildrenIDs($wochenplanID);
        foreach ($childIDs as $childID) 
            {
            if ( (IPS_GetObject($childID)["ObjectType"])==6)
                {
                $targetID=IPS_GetLink($childID)["TargetID"];
                echo "    ".$targetID."   ".IPS_GetName($childID);
                echo "   ".(GetValue($targetID)?"Ein":"Aus");
                echo "\n";
                }
            }
		}

	/************************
	 *
	 * wird mit construct automatisch aufgerufen. Ist in InitLogNachrichten($type,$profile) enthalten
	 * wenn construct mit Defaultwerten aufgerufen wird kommt die Kategorie Wochenplan-Stromheizung zur Anwendung
     * in construct ist es $type=0;$profile="~Switch";
	 *
	 ***********************************************/
	 
	function InitMesagePuffer($type=1,$profile="AusEin")
		{
		$fatalerror=false;
		if ($this->nachrichteninput_Id != "Ohne")
			{
			// CreateVariable ($Name, $Type, $ParentId, $Position=0, $Profile="", $Action=null, $ValueDefault='', $Icon='') 
			// bei etwas anderem als Integer stimmt der defaultwert nicht		
			}
		else
			{
			/* auch Wenn "Ohne" angegeben wird, wird gelogged, Verzeichnis wird dann selbst ermittelt, $this->nachrichteninput_Id umschreiben */
			//echo "  Kategorien, Variablen und Links im Datenverzeichnis Autosteuerung : ".$this->categoryIdData."  (".IPS_GetName($this->categoryIdData).")\n";
			$this->nachrichteninput_Id=@IPS_GetObjectIDByName("Wochenplan-Stromheizung",$this->categoryIdData);
			}		
		$vid=$this->getWochenplanID();	
		if ($vid==false) 
			{
			echo "Fatal Error, Object Wochenplan not found in Category Wochenplan-Stromheizung (".$this->nachrichteninput_Id."/".$CategoryIdData.") !!!!\n";                  // was ist passiert ? 
			$fatalerror=true;
			}
		else 
			{    
			//EmptyCategory($vid);
			$vid=IPS_GetParent($vid);	/* Wochenplan ist nur für die lokalen links auf die Heiztage Register */
			//echo "Init MessagePuffer in construct with Typ $type und Profil $profile in Kategorie $vid (".IPS_GetName($vid).")\n";			
			for ($i=1; $i<17;$i++)	
				{
				//echo $i."  "; 
				$this->WriteLink($i,$type,$vid,$profile,$this->scriptIdHeatControl); 		/* schreibt die Zeile Register */
				}
			}
		return($fatalerror);	
		}	

	/* nur den Wochenplan um eins weiterschieben. Variable ist der Inputwert für den letzten Eintrag
	 * die Links mit den aktuellen Datum werden in einer anderen Routine gemacht.
	 */	
	function ShiftforNextDay($message=0)
		{
		if ($this->nachrichteninput_Id != "Ohne")
			{
			if ($this->getWochenplanID() != false)
				{
				//print_r($this->zeile);
				for ($i=1; $i<16;$i++) 
					{ 
					SetValue($this->zeile[$i],GetValue($this->zeile[$i+1])); 
					//echo "Wert : ".$i."\n";
					}
				SetValue($this->zeile[$i],$message);
				}
			}		
		}

    /* für die Stromheizung den Autofill Defaultwert einstellen. Es gibt verschiedene Betriebsarten. Nach einem Restart sind die alle wieder auf aus ?
     * unter der Einstell Liste gibt es eine kurze Erklärung was gerade passiert. In Autosteuerung HeatControl ist die Funktion für das Webfront und den TTiomer, jeden Tag um 00:10
     *
     */

    function setAutoFill($value, $shift=true, $debug=false)
        {
        if ($debug) echo "      setAutoFill($value) aufgerufen:\n";
        if (is_numeric($value)) $value=(string)$value;
        $oid=$this->getAutoFillID();		// OID von Profilvariable für Autofill        
        $descrID=IPS_GetVariableIDByName("Beschreibung",$this->getWochenplanID());		// OID von Profilvariable für Autofill
        $text="";
        //echo "Einstellung Werte $oid ".GetValue($oid)."  ".GetValueFormatted($oid)."  --> neuer Wert : ".$value."\n";
        switch ($value)
            {
            case "Aus":
            case "0":
                $finalValue=0;
                $text="Nächster Tag immer AUS";
                break;
            case "Ein":
            case "1":
                $finalValue=1;
                $text="Nächster Tag immer EIN";
                break;
            case "Auto":
            case "2":
                $finalValue=2;
                $text="Nächster Tag gleich wie die Woche davor";
                break;
            case "Profil 1":
            case "3":
                $finalValue=3;
                $text="An allen Freitagen auf EIN";
                break;
            case "Profil 2":
            case "4":
                $finalValue=4;
                $text="An allen Freitagen und einen Tag davor auf EIN";
                break;
            case "Profil 3":
            case "5":
                $finalValue=5;
                $text="An allen Freitagen und zwei Tage davor auf EIN";
                break;
            case "Profil 4":
            case "6":
                $finalValue=6;
                $text="An allen Arbeitstagen auf EIN";
                break;
            default:
                $finalValue=0;
            }    
        if ($shift && (GetValue($oid) == $finalValue)) 
            {
            if ($debug) echo "     Gleiche Funktion noch einmal gedrueckt.\n";   
            $oidWP=IPS_GetVariableIDByName("AutoFill",$this->getWochenplanID());		// OID von Profilvariable für Autofill
            $valueNext=$this->getStatusfromProfile(GetValue($oidWP));                   
            $this->ShiftforNextDay($valueNext);                                     /* die Werte im Wochenplan durchschieben, neuer Wert ist der Parameter, die Links heissen aber immer noch gleich */
            $this->UpdateLinks($this->getWochenplanID());                   /* Update Links für Administrator Webfront */
            $this->UpdateLinks($this->categoryIdTab);		                            /* Upodate Links for Mobility Webfront */
            }
        if ($debug) echo "      Es wird $value / $finalValue und \"$text\" geschrieben.\n";   
        SetValue($oid,$finalValue);
        SetValue($descrID,$text);
        }

	/* Es gibt aus, Ein und Profil 2 bis 5
	 *
	 * Profil 2: nur Freitage, wenn zu Hause
	 * Profil 3: nur Freitage plus 1, wenn zu Hause plus 1 Tag Vorwärmzeit
	 * Profil 4  nur Freitage plus 2, wenn zu Hause plus 2 Tag Vorwärmzeit
	 * Profil 5 nur Arbeitstage
	 */
	function getStatusfromProfile($profile=0,$day=0)
		{
		$status=false;

		$result0=$this->EvaluateAutoStatus($day);                           // 0 ist +16, -16 ist 0
		$result1=$this->EvaluateAutoStatus($day+1);
		$result2=$this->EvaluateAutoStatus($day+2);

		switch ($profile)
			{
			case 0:     // Aus
				$status=false;
				break;
			case 1:     // Ein
				$status=true;
				break;
            case 2:     // Auto
                $status=GetValue($this->zeile[7]);           // Wert vor einer Woche
                break;
			case 3:     // Profil 1
				if ($result0["Arbeitstag"]=="Freitag") $status=true;
				else $status=false;
				break;
			case 4:     // Profil 2
				if ($result0["Arbeitstag"]=="Freitag") $status=true;
				elseif ($result1["Arbeitstag"]=="Freitag") $status=true;
				else $status=false;
				break;
			case 5:     // Profil 3
				if ($result0["Arbeitstag"]=="Freitag") $status=true;
				elseif ($result1["Arbeitstag"]=="Freitag") $status=true;
				elseif ($result2["Arbeitstag"]=="Freitag") $status=true;
				else $status=false;
				break;
			case 6:     // Profil 4
				if ($result0["Arbeitstag"]=="Arbeitstag") $status=true;
				else $status=false;
				break;
			default:
				echo "Profil $profile unbekannt.\n";
				break;
			}
		return ($status);
		}
	
	/* Unterstützung für Shift for next day
	 *
	 */		
	function EvaluateAutoStatus($time=0,$debug=false)
		{
		if ($debug) echo "    EvaluateAutoStatus mit Time $time:\n";
		$result=array();
		if ($time==0) $time=(time()+16*24*60*60);                               // 0 ist genau in 16 tage
		elseif ($time<15) $time=(time()+(16+$time)*24*60*60);                   // 1,2,3 ist in 17,18,19 Tagen, 16 ist in 16 Tagen
		$wochentag=date("D",$time);
		$feiertag=$this->feiertag($time,"W");		// gibt zurück Arbeitstag, Wochenende oder Name des Feiertages 
		if ($debug) echo "     ".date("D d.m.Y",$time)."    Wochentag: ".$wochentag."    Status: ".$feiertag."\n";
		switch ($wochentag)
			{
			case "Mon":
			case "Tue":
			case "Wed":
			case "Thu":
			case "Fri":
			case "Sat":
			case "Sun":
				$result["Wochentag"]=$wochentag;
			  	break;
			default:
				if ($debug) echo "FEHLER: Wochentag nicht bekannt ...\n";
				break;	
			}
		switch ($feiertag)
			{
			case "Arbeitstag":
				$result["Arbeitstag"]="Arbeitstag";
				$result["Feiertag"]="";
				break;
			case "Wochenende": 
				$result["Arbeitstag"]="Freitag";
				$result["Feiertag"]="";
				break;
			default:			// benannte Feiertage
				$result["Arbeitstag"]="Freitag";
				$result["Feiertag"]=$feiertag;
				break;
			}	
		return ($result);
		}
		
	/** 
	 * Ermittle Feiertage, Arbeitstage und Wochenenden von einem Datum 
	 * 
	 * @param $datum als String im Format Y-m-d oder als Timestamp
	 * @param string $bundesland<br>
	 *    B   = Burgenland<br>
	 *    K   = Kärnten<br>
	 *    NOE = Niederösterreich<br>
	 *    OOE = Oberösterreich<br>
	 *    S   = Salzburg<br>
	 *    ST  = Steiermark<br>
	 *    T   = Tirol<br>
	 *    V   = Vorarlberg<br>
	 *    W   = Wien
	 * @return 'Arbeitstag', 'Wochenende' oder Name des Feiertags als String
	 */ 
	function feiertag ($datum, $bundesland='')
		{ 
	    $bundesland = strtoupper($bundesland);
    	if (is_object($datum))
    		{
			//echo "Timestamp Object: ".$datum."\n";
        	$datum = date("Y-m-d", $datum);
    		}
		elseif (is_integer($datum))
			{
			//echo "Timestamp Integer: ".$datum."\n";	
			$datum = date("Y-m-d", $datum);
			}
    	$datum = explode("-", $datum); 
		//print_r($datum);
		$datum[1] = str_pad($datum[1], 2, "0", STR_PAD_LEFT); 
    	$datum[2] = str_pad($datum[2], 2, "0", STR_PAD_LEFT); 

	    if (!checkdate($datum[1], $datum[2], $datum[0])) return false; 

	    $datum_arr = getdate(mktime(0,0,0,$datum[1],$datum[2],$datum[0])); 

	    $easter_d = date("d", easter_date($datum[0])); 
    	$easter_m = date("m", easter_date($datum[0])); 

	    $status = 'Arbeitstag'; 
    	if ($datum_arr['wday'] == 0 || $datum_arr['wday'] == 6) $status = 'Wochenende'; 

	    if ($datum[1].$datum[2] == '0101')
    		{ 
        	return 'Neujahr'; 
   			}
	    elseif ($datum[1].$datum[2] == '0106')
    		{ 
        	return 'Heilige Drei Könige'; 
    		}
	    elseif ($datum[1].$datum[2] == '0319' && ($bundesland == 'K' || $bundesland == 'ST' || $bundesland == 'T' || $bundesland == 'V'))
    		{ 
	        return 'Josef'; 
    		} 
	    elseif ($datum[1].$datum[2] == $easter_m.$easter_d)
    		{ 
	        return 'Ostersonntag'; 
    		}
		elseif ($datum[1].$datum[2] == date("md",mktime(0,0,0,$easter_m,$easter_d+1,$datum[0])))
    		{ 
	        return 'Ostermontag'; 
    		}
	    elseif ($datum[1].$datum[2] == date("md",mktime(0,0,0,$easter_m,$easter_d+39,$datum[0])))
    		{ 
	        return 'Christi Himmelfahrt'; 
    		}
	    elseif ($datum[1].$datum[2] == date("md",mktime(0,0,0,$easter_m,$easter_d+49,$datum[0])))
    		{ 
	        return 'Pfingstsonntag'; 
    		}
	    elseif ($datum[1].$datum[2] == date("md",mktime(0,0,0,$easter_m,$easter_d+50,$datum[0])))
    		{ 
	        return 'Pfingstmontag'; 
    		}
	    elseif ($datum[1].$datum[2] == date("md",mktime(0,0,0,$easter_m,$easter_d+60,$datum[0])))
    		{ 
	        return 'Fronleichnam'; 
    		}
	    elseif ($datum[1].$datum[2] == '0501')
    		{ 
	        return 'Erster Mai'; 
    		}
	    elseif ($datum[1].$datum[2] == '0504' && $bundesland == 'OOE')
    		{ 
	        return 'Florian'; 
    		}
	    elseif ($datum[1].$datum[2] == '0815')
    		{ 
	        return 'Mariä Himmelfahrt'; 
    		}
	    elseif ($datum[1].$datum[2] == '0924' && $bundesland == 'S')
    		{ 
	        return 'Rupertitag'; 
    		}
	    elseif ($datum[1].$datum[2] == '1010' && $bundesland == 'K')
    		{ 
	        return 'Tag der Volksabstimmung'; 
    		}
	    elseif ($datum[1].$datum[2] == '1026')
    		{ 
	        return 'Nationalfeiertag'; 
    		}
	    elseif ($datum[1].$datum[2] == '1101')
    		{ 
	        return 'Allerheiligen'; 
    		}
	    elseif ($datum[1].$datum[2] == '1111' && $bundesland == 'B')
    		{ 
	        return 'Martini'; 
    		}
	    elseif ($datum[1].$datum[2] == '1115' && ($bundesland == 'NOE' || $bundesland == 'W'))
    		{ 
	        return 'Leopoldi'; 
    		}
	    elseif ($datum[1].$datum[2] == '1208')
    		{ 
	        return 'Mariä Empfängnis'; 
		    }
	    elseif ($datum[1].$datum[2] == '1224')
		    { 
        	return 'Heiliger Abend'; 
		    }	
	    elseif ($datum[1].$datum[2] == '1225')
    		{ 
	        return 'Christtag'; 
    		}
	    elseif ($datum[1].$datum[2] == '1226')
    		{ 
	        return 'Stefanitag'; 
    		}
		else
		    { 
        	return $status; 
		    } 
		}

		

	function SetupKalender($type=1,$profile="AusEin")
		{
		/* alles loeschen und neu aufbauen */
		$vid=$this->getWochenplanID();
		$pvid=IPS_GetParent($vid);
		EmptyCategory($vid);	
		EmptyCategory($pvid);	
		echo "Kategorien geloescht. Neu anlegen mit Typ ".$type." und Profil ".$profile."\n";
		$vid=CreateVariable("Wochenplan",3,$pvid, 0,'',null,'');				
		for ($i=1; $i<17;$i++)	
			{
			//echo $i."  ";
			/* Create Variable macht Probleme mit den Profilen. Besser createVariable2 oder gleich CreateVariableByName verwenden 
            function CreateVariable2($Name, $Type, $ParentId, $Position=0, $Profile="", $Action=null, $ValueDefault=null, $Icon='')
            function CreateVariableByName($parentID, $name, $type, $profile=false, $ident=false, $position=0, $action=false, $default=false)    */

			$this->zeile[$i] = CreateVariableByName($pvid,"Zeile".$i,$type, $profile,false,$i*10,$this->scriptIdHeatControl,0 );
			IPS_SetHidden($this->zeile[$i],true);
			$this->CreateLink($i,$pvid,$vid); 
			}
		//echo "\n";			
		}


	}       // ende class



/*****************************************************************************************************
 *
 * Alarmanlage in der Autosteuerung
 *
 * Routinen zur Darstellung der Alarmanlage Funktionen
 *
 * Achtung, beim kopieren von Defaultfunktionen auf folgende Punkte aufpassen:
 *    Links und Namen in Init MessagePugffer adaptieren
 *    Alexa hat etwas andere Struktuer Nachrichten statt Nachricht_Input, Nachrichten-Alexa statt Nachrichtenverlauf-xxxx
 *
 **************************************************************************************************************/


class AutosteuerungAlarmanlage extends AutosteuerungFunktionen
	{

	protected $log_File="Default";
	protected $script_Id="Default";
	protected $nachrichteninput_Id="Default";
	protected $installedmodules;
    protected $categoryIdData,$categoryIdApp;
	protected $zeile=array();

    protected $configuration;                   // Configuration from Config File
    protected $config=array();                  // internal configuration

    protected $htmlLogging=true;

    protected $debug;                       // additional Debug Function
    
    /**************************/

	public function __construct($logfile="No-Output",$nachrichteninput_Id="Ohne")
		{
		//echo "AutosteuerungAlarmanlage Logfile Construct\n";
        $this->configuration = $this->set_Configuration();
		$this->debug=false;

		/******************************* Init *********/
		$this->log_File=$logfile;
		$this->nachrichteninput_Id=$nachrichteninput_Id;			
		$this->Init();      /* Autosteuerung_HeatControl Script ID wird festgelegt in $this->scriptIdHeatControl */

		/******************************* File Logging *********/
		$this->InitLogMessage();
		
		/******************************* Nachrichten Logging *********/
		$type=3;$profile=""; $this->zeile=array();
        $this->config["HTMLOutput"]=$this->htmlLogging;        
		$this->InitLogNachrichten($type,$profile);          /*  ruft das Geraete spezifische InitMesagePuffer() auf */
		}

    function setDebug($debug)
        {
        $this->debug=$debug;    
        }

    /* AutosteuerungAlarmanlage::WriteLink
     * must copy and adapt, requested additional function from abstract
     */
	function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl)
		{
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$this->zeile[$i] = CreateVariableByName($vid,"Zeile".$i,$type,$profile,"",$i*10,$scriptIdHeatControl);
		}

    /* AutosteuerungAlarmanlage::InitMesagePuffer
     * must copy and adapt, requested additional function from abstract    
     * kümmert sich ums Logging
     */
	function InitMesagePuffer($type=3,$profile="")
		{	
        //echo "Installed Modules : ".json_encode($this->installedmodules)."\n";
		if ($this->nachrichteninput_Id != "Ohne")
			{
			// bei etwas anderem als einem String stimmt der defaultwert nicht
			$vid=@IPS_GetObjectIDByName("Nachrichten",$this->nachrichteninput_Id);	/* <<<<<<< change here */
			if ($vid===false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Alarmanalage InitMessagePuffer, keine Kategorie Sicherheit in '.$this->nachrichteninput_Id);
				}
			}
		else
			{
            if ($this->debug)
                {
                echo "   auch Wenn 'Ohne' angegeben wird, wird gelogged, Verzeichnis wird dann selbst ermittelt.\n";
                echo "  Kategorien, Variablen und Links im Datenverzeichnis Autosteuerung : ".$this->categoryIdData."  (".IPS_GetName($this->categoryIdData).")\n";
                echo "Nchrichten input Id ".$this->nachrichteninput_Id."   Vid $vid   \n";
                }
			$this->nachrichteninput_Id=@IPS_GetObjectIDByName("Nachrichtenverlauf-Sicherheit",$this->categoryIdData);	/* <<<<<<< change here */
			$vid=@IPS_GetObjectIDByName("Nachricht_Input",$this->nachrichteninput_Id);							/* <<<<<<< change here */
			if ($vid==false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Alarmanlage InitMessagePuffer, keine Kategorie Sicherheit in '.$this->nachrichteninput_Id);
				}
			}
        if ($vid)
            {
            if ($this->config["HTMLOutput"])
                {
                //echo "AutosteuerungAnwesenheitssimulation::InitMesagePuffer, Init Html Message buffer\n";
                $sumTableID = CreateVariable("MessageTable", 3,  $vid, 900 , '~HTMLBox',null,null,""); // obige Informationen als kleine Tabelle erstellen
                $storeTableID = CreateVariable("MessageStorage", 3,  $vid, 910 , '',null,null,""); // die Tabelle in einem größerem Umfeld speichern
                IPS_SetHidden($storeTableID,true);                    // Nachrichtenarray nicht anzeigen
                $this->config["storeTableID"]=$storeTableID;
                $this->config["sumTableID"]=$sumTableID;
                $this->config["nachrichteninput_Id"]=$vid;
                SetValue($sumTableID,$this->PrintNachrichten(true));            // true für htmlOutput
                }
            else
                {
				//EmptyCategory($vid);			
				for ($i=1; $i<17;$i++)	{ $this->WriteLink($i,$type,$vid,$profile,null); }                    
                }
            }            
		}

    /* AutosteuerungAlarmanlage::getPowerLockEnvironmentConfig
     * holt sich die Config wenn operationCenter installiert ist
     * benutzt getComponent 
     */
    public function getPowerLockEnvironmentConfig($debug=false)
        {
        $config=array();
        if (isset($this->installedmodules["OperationCenter"]))
            {
            $componentHandling = new ComponentHandling();
            $DeviceManager     = new DeviceManagement();

            if ($this->debug) echo "Geräte mit getComponent suchen, geht jetzt mit HardwareList und DeviceList.\n";
            IPSUtils_Include ("EvaluateHardware_Devicelist.inc.php","IPSLibrary::config::modules::EvaluateHardware");

            $deviceList = deviceList();            // Configuratoren sind als Function deklariert, ist in EvaluateHardware_Devicelist.inc.php

            // Aktuator
            $resultKey=$componentHandling->getComponent($deviceList,["TYPECHAN" => "TYPE_POWERLOCK","REGISTER" => "KEYSTATE"],"Install",$this->debug);                        // true für Debug, bei Devicelist brauche ich TYPECHAN und REGISTER, ohne Install werden nur die OIDs ausgegeben   
            $countPowerLock=(sizeof($resultKey));				

            // Status
            $resultState=$componentHandling->getComponent($deviceList,["TYPECHAN" => "TYPE_POWERLOCK","REGISTER" => "LOCKSTATE"],"Install",$this->debug);                        // true für Debug, bei Devicelist brauche ich TYPECHAN und REGISTER, ohne Install werden nur die OIDs ausgegeben   
            $countPowerLock+=(sizeof($resultState));				

            if ($countPowerLock>0)
                {
                if ($this->debug) echo "Es wird ein PowerLock von Homematic verwendet. Die Darstellung erfolgt unter Alarmanlage/Tab Sicherheit:\n";
                $config["Count"] = $countPowerLock;               // Summe State und Key Instances
                $config["State"] = $resultState;
                $config["Key"]   = $resultKey;                }
            }
        else echo "OperationCenter Module not available.\n";


        return ($config);
        }


    /* AutosteuerungAlarmanlage::setPowerLockProfiles
     * Homematic Türschlösser sind nicht vollständig in IP Symcon integriert
     * sind aber erstaunlich robust, aber wahrscheinlich unzuverlässig, weiter ausprobieren
     */
    public function setPowerLockProfiles($config,$debug=false)
        {
        if (isset($config["Count"]))
            {
            $resultKey=$config["Key"];
            $resulttext="Alle Tuerschloesser Aktuatoren ausgeben ($countPowerLock):\n";            
            $resulttext.=$DeviceManager->writeCheckStatus($resultKey);          
            if ($this->debug) echo $resulttext;
            //print_r($resultKey);
            foreach ($resultKey as $homematic=>$entry)
                {
                IPS_SetVariableCustomProfile($entry["COID"],"PowerLockBefehl");    
                }
            $resultState=$config["State"];
            $resulttext="Alle Tuerschloesser Stati ausgeben ($countPowerLock):\n";            
            $resulttext.=$DeviceManager->writeCheckStatus($resultState);          
            if ($this->debug) echo $resulttext;
            //print_r($resultState);
            foreach ($resultState as $homematic=>$entry)
                { 
                IPS_SetVariableCustomProfile($entry["COID"],"PowerLockStatus");    
                }
            }
        }

	}


/*****************************************************************************************************
 *
 * Measure in der Autosteuerung
 *
 * Routinen zur Darstellung der Measurement Funktionen
 *
 * Achtung, beim kopieren von Defaultfunktionen auf folgende Punkte aufpassen:
 *      Links und Namen in Init MessagePuffer adaptieren
 *      array zeile is depricated, needs too much variables, only html Output is allowed
 *      Different Logging arreas für different classes
 *          Wochenplan-Stromheizung                 AutosteuerungStromheizung           variable based
 *          Nachrichtenverlauf-Sicherheit           AutosteuerungAlarmanlage    html output
 *          Nachrichtenverlauf-Measurement          AutosteuerungMeasure        html output
 * Minimalmethoden:
 *    AutosteuerungFunktionen::InitMesagePuffer, AutosteuerungFunktionen::WriteLink
 *
 *
 **************************************************************************************************************/


class AutosteuerungMeasure extends AutosteuerungFunktionen
	{

	protected $log_File="Default";
	protected $script_Id="Default";
	protected $nachrichteninput_Id="Default";
	protected $installedmodules;
    protected $categoryIdData,$categoryIdApp,$categoryId_Ansteuerung;
	protected $zeile=array();

    protected $configuration;                   // Configuration from Config File
    protected $config=array();                  // internal configuration

    protected $htmlLogging=true;

    protected $debug;                       // additional Debug Function
    
    /**************************/

	public function __construct($logfile="No-Output",$nachrichteninput_Id="Ohne")
		{
		//echo "AutosteuerungMeasure Logfile Construct\n";
        $this->configuration = $this->set_Configuration();
		$this->debug=false;

		/******************************* Init *********/
		$this->log_File=$logfile;
		$this->nachrichteninput_Id=$nachrichteninput_Id;			
		$this->Init();      /* Autosteuerung_HeatControl Script ID wird festgelegt in $this->scriptIdHeatControl */

        $this->CategoryId_Ansteuerung			= IPS_GetCategoryIDByName("Ansteuerung", $this->categoryIdData);
        //echo "__construct AutosteuerungMeasure, CategoryID Data : ".$this->categoryIdData." CategoryId_Ansteuerung : ".$this->CategoryId_Ansteuerung."\n";           //no global needed

		/******************************* File Logging *********/
		$this->InitLogMessage();
		
		/******************************* Nachrichten Logging *********/
		$type=3;$profile=""; $this->zeile=array();
        $this->config["HTMLOutput"]=$this->htmlLogging;        
		$this->InitLogNachrichten($type,$profile);          /*  ruft das Geraete spezifische InitMesagePuffer() auf */
		}

    /* AutosteuerungMeasure::WriteLink
     * must copy and adapt, requested additional function from abstract
     */
	function WriteLink($i,$type,$vid,$profile,$scriptIdHeatControl)
		{
        // CreateVariableByName($parentID, $name, $type, $profile="", $ident="", $position=0, $action=0)
		$this->zeile[$i] = CreateVariableByName($vid,"Zeile".$i,$type,$profile,"",$i*10,$scriptIdHeatControl);
		}

    /* AutosteuerungMeasure::InitMesagePuffer
     * must copy and adapt, requested additional function from abstract    
     * kümmert sich ums Logging
     */
	function InitMesagePuffer($type=3,$profile="")
		{	
        //echo "Installed Modules : ".json_encode($this->installedmodules)."\n";
		if ($this->nachrichteninput_Id != "Ohne")
			{
			// bei etwas anderem als einem String stimmt der defaultwert nicht
			$vid=@IPS_GetObjectIDByName("Nachrichten",$this->nachrichteninput_Id);	/* <<<<<<< change here */
			if ($vid===false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Alarmanalage InitMessagePuffer, keine Kategorie Sicherheit in '.$this->nachrichteninput_Id);
				}
			}
		else
			{
            if ($this->debug)
                {
                echo "   auch Wenn 'Ohne' angegeben wird, wird gelogged, Verzeichnis wird dann selbst ermittelt.\n";
                echo "  Kategorien, Variablen und Links im Datenverzeichnis Autosteuerung : ".$this->categoryIdData."  (".IPS_GetName($this->categoryIdData).")\n";
                echo "Nchrichten input Id ".$this->nachrichteninput_Id."   Vid $vid   \n";
                }
			$this->nachrichteninput_Id=@IPS_GetObjectIDByName("Nachrichtenverlauf-Measurement",$this->categoryIdData);	/* <<<<<<< change here */
			$vid=@IPS_GetObjectIDByName("Nachricht_Input",$this->nachrichteninput_Id);							/* <<<<<<< change here */
			if ($vid==false) 
				{
				IPSLogger_Dbg (__file__, '*** Fehler: Autosteuerung Measurement InitMessagePuffer, keine Input Variable in '.$this->nachrichteninput_Id);
				}
			}
        if ($vid)
            {
            if ($this->config["HTMLOutput"])
                {
                //echo "AutosteuerungAnwesenheitssimulation::InitMesagePuffer, Init Html Message buffer\n";
                $sumTableID = CreateVariable("MessageTable", 3,  $vid, 900 , '~HTMLBox',null,null,""); // obige Informationen als kleine Tabelle erstellen
                $storeTableID = CreateVariable("MessageStorage", 3,  $vid, 910 , '',null,null,""); // die Tabelle in einem größerem Umfeld speichern
                IPS_SetHidden($storeTableID,true);                    // Nachrichtenarray nicht anzeigen
                $this->config["storeTableID"]=$storeTableID;
                $this->config["sumTableID"]=$sumTableID;
                $this->config["nachrichteninput_Id"]=$vid;
                SetValue($sumTableID,$this->PrintNachrichten(true));            // true für htmlOutput
                }
            else
                {
				//EmptyCategory($vid);			
				for ($i=1; $i<17;$i++)	{ $this->WriteLink($i,$type,$vid,$profile,null); }                    
                }
            }            
		}

    /* measureExecute
     * function for evaluting values, data for evaluation is stored
     * parameter support for different functions: FUNCTION, SWITCH
     * usecase : 
     *      output SWITCH to switch something of or on, lamp lighted when power>200 Watt
     *      speak a text on a device when some device has stopped consuming power,die Waschmaschie ist fertig
     *      log a text for later review
     *      measure operationtime, this is additionally to switch, works independently
     *              SWITCH true means the headlamp is on as long the server is running, consuming power
     *
     * what is evaluated, calculated, from the stored data:
     *          duration of time beeing active, only duration is stored as new data item
     *
     *
     */
    function measureExecute($variableID,$status,&$command,$debug=false)
        {
        //echo "measureExecute ".json_encode($command)."\n";
        if (isset($command["FUNCTION"])) $function=$command["FUNCTION"];        // Zusatzparameter
        else $function=false;
        if (isset($command["DISPLAY"]))      // Zusatzparameter, findet automatisch den richtigen Type Variable
            {
            $display=$command["DISPLAY"];       
            /*echo "   \"$display\" :  ";
            $displayID=false;
            $childs=IPS_GetChildrenIDs($this->CategoryId_Ansteuerung);
            foreach ($childs as $child)
                {
                echo IPS_GetName($child)."  ";
                if (IPS_GetName($child)==$display)
                    {
                    $objectinfo=IPS_GetObject($child);
                    if ($objectinfo["ObjectType"]==OBJECTTYPE_VARIABLE)
                        {
                        $displayID=$child;
                        break;
                        }
                    }
                }
            echo "\n";*/
            $displayID = @IPS_GetVariableIDByName($display,$this->CategoryId_Ansteuerung);
            echo "measureExecute found new link target: $display found in ".$this->CategoryId_Ansteuerung." here $displayID \n";    
            }        
        else $display="Measurement";        
        if (isset($command["LOG"])) echo "Logging expected with ".$command["LOG"]." if Switch shows green\n";
        if (isset($command["SWITCH"])) 
            {
            $switch=$command["SWITCH"];          // external evaluations i.e. IF:GT:40 , nur wenn größer 40 
            //if ($switch && (isset($command["LOG"])) ) $this->LogNachrichten($command["LOG"]." $status ");
            }
        else $switch=false; 

        $commandfunc=$this->analyseFunctionMeasure($function,$command);
        $command=array_merge($command,$commandfunc);
        
        /*
        $noOuter = preg_replace('/^"(.*)"$/s', '$1', $function);   // remove first/last "
        $inner   = stripcslashes($noOuter);                 // unescape \" -> ", \\ -> \, etc

        $optime=false;
        $savespace=true;
        $targetPercentage=50;
        $threshold=[1,30,100,300,1000];         // immer mit 1 anfangen, 0 werden nicht gespeichert
        $compare=3;     // over 100

        echo "measureExecute Function $inner Switch ".($switch?"true":"false")."\n";
        //parse function
        $auto=new Autosteuerung();          // just for explode
        $function = $auto->explode_ignoring_quotes(',',$inner,'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
        //print_R($function);
        foreach ($function as $entry)
            {
            $cmds = $auto->explode_ignoring_quotes(':',$entry,'"','\\');                
            switch (strtoupper($cmds[0]))
                {
                case "OPTIME":
                    echo "    OPTIME, measure Operationtime\n";
                    $optime=true;
                    break;
               case "THRESHOLD":
                    $noOuter = preg_replace('/^"(.*)"$/s', '$1', $cmds[1]);   // remove first/last "
                    $inner   = stripcslashes($noOuter);                 // unescape \" -> ", \\ -> \, etc               
                    $params = $auto->explode_ignoring_quotes(',',$inner,'"','\\');
                    if (is_array($params))
                        {
                        //print_r($threshold);
                        echo "    THRESHOLD, ".json_encode($params)." set Ranges for Status\n";
                        $threshold=$params;
                        //print_r($threshold);
                        }
                    break;
               case "COMPARE":
                    if (isset($cmds[1])) 
                        {
                        if (is_numeric($cmds[1])) 
                            {
                            $compare=$cmds[1];
                            echo "    COMPARE, $compare, set Value to compare Ranges results into Status\n";
                            }
                        }
                    break;
                case "ARCHIVE":
                    $savespace=false;
                    break;                    
                default:
                    echo "    ".json_encode($cmds)."  \n";
                    break;
                }
            }   */
        

        $archOps = new archOps();
        $displayID = @IPS_GetVariableIDByName($display,$this->CategoryId_Ansteuerung);             // Integer
        if ($displayID) echo "Variable Display happens at $displayID ".IPS_GetName($displayID)."\n";
        else echo "No variable Display happens in Autosteuerung Tab.\n";

        // all Variables are Stored under Category Measurement
        $measurementID = CreateCategoryByName($this->CategoryId_Ansteuerung,"Measurement");
        if ($debug) echo "measureExecute, create Measurement data area at $measurementID (".IPS_GetLocation($measurementID).") \n";
        $deviceNameId=CreateCategoryByName($measurementID,IPS_GetName(IPS_GetParent($variableID)));
        $variableLoggedId = CreateVariableByName($deviceNameId,"Wert_".IPS_GetName($variableID),2);             // Float
        if ($commandfunc["savespace"]) $archOps->setArchiving($variableLoggedId,0,0);
        else 
            {
            $archOps->setArchiving($variableLoggedId,1,0);
            $archOps->setArchiving($variableID,1,0);
    		// definition CreateLinkByDestination ($Name, $LinkChildId, $ParentId, $Position, $ident="") 
            if ($displayID) CreateLinkByDestination(IPS_GetName($variableID), $variableID, $displayID,10);            
            }
        $statusLoggedId = CreateVariableByName($deviceNameId,"Status_".IPS_GetName($variableID),1);             // integer
        $archOps->setArchiving($statusLoggedId,1,0);
        $activeLoggedId = CreateVariableByName($deviceNameId,"Active_".IPS_GetName($variableID),1);             // integer, seconds
        $archOps->setArchiving($activeLoggedId,1,0);
        $activeCountedId = CreateVariableByName($deviceNameId,"ActiveCounted_".IPS_GetName($variableID),1);             // integer, seconds, as counter
        $archOps->setArchiving($activeCountedId,1,1);            
        $starttimeId = CreateVariableByName($deviceNameId,"Starttime_".IPS_GetName($variableID),1);             // integer
        $stopptimeId = CreateVariableByName($deviceNameId,"Stopptime_".IPS_GetName($variableID),1);             // integer

        $changeLoggedId = CreateVariableByName($deviceNameId,"Change_".IPS_GetName($variableID),2);             // float
        if ($commandfunc["savespace"]) $archOps->setArchiving($changeLoggedId,0,0);
        else $archOps->setArchiving($changeLoggedId,1,0);

        echo "Measure as function of Autosteuerung called, Value for $variableID is $status , this Category is $deviceNameId (".IPS_GetLocation($deviceNameId).") \n";
        $oldValue=GetValue($variableLoggedId);
        $change=$status-$oldValue;
        if ($oldValue==0) $changePercent=$change;
        else $changePercent = $change/$oldValue*100;
        echo "Change change=new-old  $change=$status-$oldValue $changePercent\n";
        SetValue($changeLoggedId,$changePercent);
        SetValue($variableLoggedId,$status);

        /* optime, schreibt auf status der sich durch threshold ergibt auf statusLoggedId
         * wenn compare wird dieser status abgeglichen mit Wert aus compare
         */
        if ($commandfunc["optime"])     // statusLoggedId
            {
            $oldstatus=GetValue($statusLoggedId);
            $newstatus=sizeof($commandfunc["threshold"]);
            foreach ($commandfunc["threshold"] as $index=>$min)
                {
                echo "        $index $min ";
                if ($status<$min) { $newstatus=$index; break; }
                }
            echo "        $newstatus \n";
            SetValue($statusLoggedId,$newstatus);

            // Time over Threshold, Test 1,3,1 <= 3 Test 1,2,3,1 <= 3

            if ( ($newstatus >= $commandfunc["compare"]) && ($oldstatus < $commandfunc["compare"]) )              // raise, we need starttime
                {
                SetValue($starttimeId,time());
                if (GetValue($stopptimeId) !== false)                               // if we get stopptime before starttime, ignore
                    { 
                    $pausetime=GetValue($starttimeId)-GetValue($stopptimeId);
                    }
                if (isset($command["LOG"]))
                    {
                    $this->LogNachrichten($command["LOG"].", starttime, continue after Pause $pausetime");                
                    }
                }
            if ( ($newstatus < $commandfunc["compare"]) && ($oldstatus >= $commandfunc["compare"]) )              // down, we get stopptime
                {
                if (GetValue($starttimeId) !== false)                               // if we get stopptime before starttime, ignore
                    {
                    $duration=time()-GetValue($starttimeId);
                    SetValue($activeCountedId,GetValue($activeCountedId)+$duration);                    
                    if (GetValue($activeLoggedId)==$duration) $duration++;          // gleiche Messwerte werden sonst unterdrückt
                    SetValue($activeLoggedId,$duration); 
                    if (GetValue($stopptimeId) !== false)                               // if we get stopptime before starttime, ignore
                        { 
                        $pausetime=GetValue($starttimeId)-GetValue($stopptimeId);
                        }
                    SetValue($stopptimeId,time());
                    if (isset($command["LOG"]))
                        {
                        $this->LogNachrichten($command["LOG"].", stopptime, after Duration $duration");  
                        }                                            
                    }
                SetValue($starttimeId,false);
                }
            }
        elseif ($commandfunc["targetPercentage"])
            {
            if ($changePercent>$commandfunc["targetPercentage"]) 
                {
                echo "Change $changePercent Status plus\n";
                SetValue($statusLoggedId,2);
                }
            if ($changePercent<(-$commandfunc["targetPercentage"])) 
                {
                echo "Change $changePercent Status minus\n";
                SetValue($statusLoggedId,1);
                }
            }
        }

    function analyseFunctionMeasure($functionInput,$command)
        {
        echo "analyseFunctionMeasure :   $functionInput\n";
        if (isset($command["SWITCH"])) 
            {
            $switch=$command["SWITCH"];          // external evaluations i.e. IF:GT:40 , nur wenn größer 40 
            //if ($switch && (isset($command["LOG"])) ) $this->LogNachrichten($command["LOG"]." $status ");
            }
        else $switch=false;   

        $commandfunc=array();         
        $commandfunc["optime"]=false;
        $commandfunc["savespace"]=false;
        $commandfunc["targetPercentage"]=50;
        $commandfunc["threshold"]=[1,30,100,300,1000];
        $commandfunc["compare"]=3;

        //parse function
        $auto=new Autosteuerung();          // just for explode
        $noOuter = preg_replace('/^"(.*)"$/s', '$1', $functionInput);   // remove first/last "
        $inner   = stripcslashes($noOuter);                 // unescape \" -> ", \\ -> \, etc
        $function = $auto->explode_ignoring_quotes(',',$inner,'"','\\');         // Trennzeichen zwischen quotes ignorieren, \ ist das Escape Zeichen
        echo "measureExecute Function $inner Switch ".($switch?"true":"false")."\n";
        //print_R($function);
        foreach ($function as $entry)
            {
            $cmds = $auto->explode_ignoring_quotes(':',$entry,'"','\\');                
            switch (strtoupper($cmds[0]))
                {
                case "OPTIME":
                    echo "    OPTIME, measure Operationtime\n";
                    $commandfunc["optime"]=true;
                    break;
               case "THRESHOLD":
                    $noOuter = preg_replace('/^"(.*)"$/s', '$1', $cmds[1]);   // remove first/last "
                    $inner   = stripcslashes($noOuter);                 // unescape \" -> ", \\ -> \, etc               
                    $params = $auto->explode_ignoring_quotes(',',$inner,'"','\\');
                    if (is_array($params))
                        {
                        //print_r($threshold);
                        echo "    THRESHOLD, ".json_encode($params)." set Ranges for Status\n";
                        $commandfunc["threshold"]=$params;
                        //print_r($threshold);
                        }
                    break;
               case "COMPARE":
                    if (isset($cmds[1])) 
                        {
                        if (is_numeric($cmds[1])) 
                            {
                            $commandfunc["compare"]=$cmds[1];
                            echo "    COMPARE, ".$commandfunc["compare"].", set Value to compare Ranges results into Status\n";
                            }
                        }
                    break;
                case "ARCHIVE":
                    $commandfunc["savespace"]=false;
                    break;                    
                default:
                    echo "    ".json_encode($cmds)."  \n";
                    break;
                }
            }
        return ($commandfunc);
        }

    }


    /*****************************************************************************************************
    *
    */
    class Calculations
        {

        protected $events=array();

        public function __construct()
            {

            }

        /* Calculations::damping
        * data serie damp with tau in hours, gets more smooth but also delayed
        */
        public function damping($data, $tauStunden, $debug=false)
            {
            $temp=array();
            $index=0; $first=true;
            $tauSekunden = $tauStunden * 3600;
            $displayTime=time()-4*24*60*60; $displayData=false;

            foreach ($data as $index=>$value)         // gedaempften verlauf erzeugen
                {
                $actTime=$value["TimeStamp"];
                if (($actTime>$displayTime) && ($displayData))  echo str_pad($index,3)."   ".date("d.m.Y H:i:s",$actTime)."   ".str_pad($value["Value"]." °C",15);
                if ($first)
                    {
                    $first=false;
                    $tempGedaempft=$value["Value"];
                    $temp[$index]["Value"]=$tempGedaempft;
                    $temp[$index]["TimeStamp"]=$actTime;
                    }
                else
                    {
                    $dt = $value["TimeStamp"] - $oldtime;
                    $dv = $value["Value"] - $tempGedaempft;
                    if ($value["Value"]>0) $dvpct = round(abs($dv/$value["Value"]*100),0);
                    else $dvpct=100;
                    if ($dvpct>20) 
                        {
                        if ($debug) echo str_pad($index,3)."   ".date("d.m.Y H:i:s",$actTime)."   ".str_pad($value["Value"]." ",15)." -->  detected event $dt secs $dv $dvpct \n";
                        $tempGedaempft = $tempGedaempft + $dv; 
                        $dvregistered=$dv;
                        $dv=0;
                        $item=array();
                        $item["TimeStamp"]=$actTime; 
                        $item["Value"]=$dvregistered;
                        $item["Type"]="unexpected change";
                        $this->event[]=$item;
                        }                
                    // PT1-Filter Glättungskoeffizient Alpha: Alpha = 1 - e^(-dt / Tau)
                    $alpha = 1 - exp(-$dt / $tauSekunden);
                    // Formel: T_neu = T_alt + Alpha * (T_aktuell - T_alt)
                    $tempGedaempft = $tempGedaempft + $alpha * ($value["Value"] - $tempGedaempft);
                    if (($actTime>$displayTime) && ($displayData)) echo str_pad(round($tempGedaempft,2)."  ",12);
                    $temp[$index]["Value"]=$tempGedaempft;
                    $temp[$index]["TimeStamp"]=$actTime;
                    }
                if (($actTime>$displayTime) && ($displayData)) echo "\n";
                $oldtime=$value["TimeStamp"];
                $oldValue=$value["Value"];   
                $index++;             
                }
            return ($temp);
            }

        public function getEvent()
            {
            return ($this->event);
            }


        /* Calculations::lasttime
        * reads a time serie and looks for an approbriate value to find the difference of vaues between the given time span
        * one value a day adjustment, if the value is the same or the span becomes too short. expand the series slightly by prev value
        */
        function lasttime($liter,$targettime,$event=array(),$debug=false)
            {
            $first=true; $prev=false; $prevTime=false;
            $targettime=$targettime-60;  // 1 Minute vorher, damit die Werte auch wirklich in der Vergangenheit liegen  
            $startTime=0;       // 1.1.1970
            $start=false; $found=false; $actual=false;
            foreach ($liter as $entry)
                {
                if ($debug>1) echo "   ".str_pad($entry["Value"],10).str_pad(date("d.m.Y H:i",$entry["TimeStamp"]),20);
                if ($first)
                    {
                    //print_R($entry);
                    $first=false;
                    }
                if ($found)
                    {
                    $actual=$entry["Value"];
                    }
                else
                    {
                    if ($entry["TimeStamp"]>$targettime) 
                        {
                        $start=$entry["Value"];
                        $startTime=$entry["TimeStamp"];                    
                        //if ($debug) echo "found on ".date("d.m.Y H:i",$entry["TimeStamp"]);
                        if ($debug) echo "found, delay deviation ".nf($entry["TimeStamp"]-$targettime,"s");
                        $found=true;
                        if (($entry["TimeStamp"]-$targettime)>(4*60*60))
                            {
                            if ($debug) echo " bigger than 4 hours, do prev value";
                            $start=$prev; 
                            $startTime=$prevTime;
                            $actual=$entry["Value"];
                            }
                        if ( $debug && ($debug<2)) echo "\n";
                        }
                    $prev=$entry["Value"];
                    $prevTime=$entry["TimeStamp"];                
                    }
                if ($debug>1) echo "\n";
                }
            foreach ($event as $entry)
                {
                if ($entry["TimeStamp"]>$startTime) 
                    {
                    if ($debug) echo "Event found in periode ".json_encode($entry)."\n";
                    $start = $start + $entry["Value"];
                    }
                }            
            return ([$actual,$start]);
            }
        }


/********************************************************************************************
 *
 *	Implementierte Applikationen:
 *
 *	    Anwesenheit
 *      iTunesSteuerung
 *      GutenMorgenWecker
 *      Status
 *      StatusParallel
 *      Ventilator2 
 *      Measure
 *      Alexa
 *      
 *      SwitchFunction
 *
 *  Ventilator1, Ventilator, StatusRGB sollte nicht mehr in Verwendung sein
 *
 ***************************************************************************************************/



function Anwesenheit($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
	global $AnwesenheitssimulationID;

	IPSLogger_Inf(__file__, 'Aufruf Routine Anwesenheit mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
	$auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */
	//$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */
	$parges=$auto->ParseCommand($params,$status,$simulate);
	$command=array(); $entry=1;
	//print_r($parges);
	foreach ($parges as $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;		 /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, übernimmt den  Status beim Aufruf */
		$command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
		$switch=true; $delayValue=0; $speak="Status"; $switchOID=0; // fuer Kompatibilitaetszwecke
		
		IPSLogger_Dbg(__file__,"Aufruf mit ***** ".json_encode($Kommando));
		foreach ($Kommando as $befehl)
			{
			//echo "Bearbeite Befehl ".$befehl[0]."\n";
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					IPSLogger_Dbg(__file__,"COMMAND: ".$befehl[0]." ".json_encode($command[$entry]));
					break;
				}	
			} /* Ende foreach Befehl */
		$result=$auto->ExecuteCommand($command[$entry],$simulate);          // für Anwesenheit
		
		if (isset($result["DELAY"])==true)
			{
			if ($result["DELAY"]>0)
				{
				echo ">>>Ergebnis ExecuteCommand, DELAY.\n";			
				print_r($result);
				if ($simulate==false)
					{
					$auto->setEventTimer($result["NAME"],$result["DELAY"],$result["COMMAND"]);
					}
				}
			}
		$entry++;	
		} /* Ende foreach Kommando */	
	
	return($command);	
	}

/********************************************************************************************
 *
 *  iTunes und Mediabefehle 
 *
 *	Neben Standardfunktionen wie in  Status Spezialisierung auf die Mediensteuerung mit Sondergeräten wie 
 *	zB iTunes, Denon, Samsung, Logitech Harmony
 *
 *	Befehlsbeispiele:
 *   'OnUpdate','Media','Denon Arbeitszimmer,PwrOn;',			 Default Device ist Denon
 *
 *  komplizierte Algorithmen werden immer mit befehl:parameter eigegeben:
 *	 'OnUpdate','Media','Device:Denon Arbeitszimmer,Command:PwrOn;',
 * 
 *
 *
 **********************************************************************************************/

function iTunesSteuerung($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
	IPSLogger_Inf(__file__, 'Aufruf Routine MediaSteuerung mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
	//echo "  i:(".memory_get_usage()." Byte).";
	$auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */
	//echo "  a:(".memory_get_usage()." Byte).";
	$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */	
	$parges=$auto->ParseCommand($params,$status,$simulate);
	//echo "  p:(".memory_get_usage()." Byte).";
	/* nun sind jedem Parameter Befehle zugeordnet die nun abgearbeitet werden, Kommando fuer Kommando */
	$command=array(); $entry=1;	
	foreach ($parges as $kom => $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;	
		$command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
		foreach ($Kommando as $num => $befehl)
			{
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					//echo "  ".$entry.":(".memory_get_usage()." Byte).";
					break;
				}	
			} /* Ende foreach Befehl */
		$result=$auto->ExecuteCommand($command[$entry],$simulate);          // für iTunes
		//echo "  z:(".memory_get_usage()." Byte).";
		$entry++;			
		} /* Ende foreach Kommando */
	unset ($auto);	
	return($command);	
	}

/********************************************************************************************
 *
 *	GutenMorgenwecker
 *
 *	Sonderfunktion für Status, könnte eigentlich gleich sein, da die Abfrage ob der Wecker aktiv ist bereits in Autosteuerung erfolgt ist.
 *
 * 	in Autosteuerung, Autosteuerung_GetEventConfiguration() steht die Konfiguration. Aufgrund einer Variablenänderung
 *  oder einem Update der Ereignisvariable wird eine Applikation, wie diese oder eine Funktion aufgerufen.
 *	In der Applikation wird der letzte Parameter, die Kommandokette geparst und als Array gespeichert.
 * 	Die Kommandokette besteht aus mehreren Kommandos. Jedes Kommando wird dann noch Applikationsspezifisch ergänzt werden.
 *	Jedes Kommando besteht aus mehreren Befehlen.
 *
 *	Parse -> Evaluate -> Execute  
 *	  
 *
 *******************************************************************************************************/

function GutenMorgenWecker($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
	IPSLogger_Inf(__file__, 'Aufruf Routine GutenMorgenWecker mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);   // kommt nicht so oft vor, kann einen Level höher sein im Logfile
	$auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */
	//$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */	
	$parges=$auto->ParseCommand($params,$status,$simulate);
	/* nun sind jedem Parameter Befehle zugeordnet die nun abgearbeitet werden, Kommando fuer Kommando */
	$command=array(); $entry=1;	
	foreach ($parges as $kom => $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;	
		$command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
		foreach ($Kommando as $num => $befehl)
			{
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					break;
				}	
			} /* Ende foreach Befehl */
		$result=$auto->ExecuteCommand($command[$entry],$simulate);              // für Wecker
        $ergebnis=$auto->timerCommand($result,$simulate);
		$entry++;			
		} /* Ende foreach Kommando */
	return($command);	
	}

/********************************************************************************************
 *
 *  Statusbefehle
 *
 *  egal ob bei einer variablenänderung oder bei einem Update werden verschiedene Befehle die im Parameterfeld stehen abgearbeitet
 *  Aufruf mit Status($params,$status,$variableID,$simulate=false,$wertOptInput="",$debug=false)
 *      params, die Konfiguration, der Befehl
 *      status, Wert des Events mit dem diese Routine aufgerufen wurde
 *      variableID, die ID der Variable die den Wert Status hält
 *      simulate, true wenn nur zu SImulationzwecken der Compiler geprüft wird
 *      wertOptInput (neu), Zusatzparameter neben  Status, Zb Aufruf mit Status+Nolog oder Status+Nolog+Bounces
 *      debug, Zusatzinfos bei simulate oder wenn direkt aufgerufen wird
 *
 * 	in Autosteurung, Autosteuerung_GetEventConfiguration() steht die Konfiguration. Aufgrund einer Variablenänderung
 *  oder einem Update der Ereignisvariable wird eine Applikation, wie diese oder eine Funktion aufgerufen.
 *	In der Applikation wird der letzte Parameter, die Kommandokette geparst und als Array gespeichert.
 * 	Die Kommandokette besteht aus mehreren Kommandos. Jedes Kommando wird dann noch Applikationsspezifisch ergänzt werden.
 *	Jedes Kommando besteht aus mehreren Befehlen.
 *
 *	Optioning -> Parse -> Evaluate -> Execute 
 *
 *      Beispiel für Optioning setNewStatusBounce($variableID,$status,$interval,$update);
 *      ParseCommand($params,$status,$simulate)
 *      für jeden Befehl innerhalb eines Kommandos EvaluateCommand($befehl,$command[$entry],$simulate)
 *      für jedes Kommando $result=ExecuteCommand($command[$entry],$simulate) und timerCommand($result,$simulate);
 *
 *  IpsLight Name und optional ob ein, aus und am Ende noch ein delay kann ohne Spezialbefehle eingegeben werden
 *
 * zum Beispiel:  'OnUpdate','Status','WohnzimmerKugellampe,toggle',
 *                 siehe auch Beispiele weiter unten 
 *
 *  komplizierte Algorithmen werden immer mit befehl:parameter eingegeben
 *
 *  OID:12345        Definition des zu schaltenden objektes
 *  NAME:Wohnzimmer  Definition des zu schaltenden IPSLight Schalters, Gruppe oder Programms, wird automatisch der Reihe nach auf
 *                       	Vorhandensein überprüft
 * 								Wenn keine Angabe wird der Status des Objektes (OnUpdate/OnChange) für den neuen Schaltzustand verwendet
 *
 *  DELAY:TIME      ein  timer wird aktiviert, nach Ablauf von TIME (in Sekunden) wird der Schalter ausgeschaltet
 *  ENVELOPE:TIME   ein  Statuswert wird so verschliffen, das nur selten tatsächlich der Schalter aktiviert wird
 *                      immer bei Wert 1 wird der timer neu aktiviert, ein Ablaufen des Timers führt zum Ausschalten
 *  MONITOR:ON|OFF|STATUS  die custom function monitorOnOff wird aufgerufen
 *  MUTE:ON|OFF|STATUS
 *
 * Beschreibung Optioning:
 *      evalWertOpt         speichert Ergebnis in array control 
 *            +log
 *            +note
 *            +bounce
 *            +config           bedeutet ein php script wird direkt im Event gespeichert, es erfolgt keine Verarbeitung wenn das Event triggert
 *
 * Beschreibung Parse:
 *      ParseCommand
 *
 *
 *
 ************************************************************************************************/

function Status($params,$status,$variableID,$simulate=false,$wertOptInput="",$debug=false)
	{
	global $speak_config;

    if ($debug) echo "      Aufruf status+$wertOptInput, Debug Mode aktiv.\n";
    $control=array();           // hier sind die Zusatzelemente gespeichert

    $auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */

    $exectime=hrtime(true)/1000000;

    $auto->evalWertOpt($control, $wertOptInput, $variableID, $status, $debug);          // speichert in Parameter Variable Control

    
   /* bei einer Statusaenderung oder Aktualisierung einer Variable 																						*/
   /* array($params[0], $params[1],             $params[2],),                     										*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,false',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,true,20',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,on:true,off:false,timer#dawn-23:45',),       			*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,on:true,off:false,if:light',),       				*/

    /* alten Wert der Variable ermitteln um den Unterschied erkennen, gleich, groesser, kleiner 
     * neuen Wert gleichzeitig schreiben
     */
    $oldValue=$auto->setNewStatus($variableID,$status);	                    // Category ist der dritte Parameter, hier default 0
    $command=array(); 
    $entry=1;	

    if ($control["config"]) 
        {
        $simulate=true;
        $wertOpt="";
        if ($debug) echo "     Aufruf Config for Status(".json_encode($params).",$status,$variableID,true,$wertOpt,$debug);\n";        
        $command = Status($params,$status,$variableID,$simulate,$wertOpt,false);          // recursive, ein zweites mal aber als Simulation aufgerufen
        if (isset($command[1])) 
            {
            $command = $auto->evalInlineScript($command[1],$debug);
            if (isset($command["Script"])) $auto->CreateEvent($variableID,"OnUpdate",$command["Script"]);
            return ($command);              // inline script im Event
            }
        else return (false);
        }

    if ($control["bounce"]==false)   // bei einem Bounce die ganze Befehlsabarbeitung deaktivieren
        {
        if ($control["log"]) 
            {
            IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
            //$auto->log->LogNachrichten('Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
            }
        if ($control["note"]) 
            {
            if (is_bool($status))   $auto->logHtml->LogNachrichten('Status+Note: '.IPS_GetName($variableID).'/'.IPS_GetName(IPS_GetParent($variableID)).' ('.$variableID.') : '.$params[0].' und Status '.($status?"Ein":"Aus")); 
            else                    $auto->logHtml->LogNachrichten('Status+Note: '.IPS_GetName($variableID).'/'.IPS_GetName(IPS_GetParent($variableID)).' ('.$variableID.') : '.$params[0].' und Wert '.$status); 
            }
        //$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */
        
        $parges=$auto->ParseCommand($params,$status,$simulate);
        
        /* nun sind jedem Parameter Befehle zugeordnet die nun abgearbeitet werden, Kommando fuer Kommando */
        //print_r($parges);
        foreach ($parges as $kom => $Kommando)
            {
            $command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
            $command[$entry]["STATUS"]=$status;	
            $command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */        
            $command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
        
            foreach ($Kommando as $num => $befehl)
                {
                //echo "      |".$num." : Bearbeite Befehl ".$befehl[0]."\n";
                switch (strtoupper($befehl[0]))
                    {
                    default:
                        $auto->EvaluateCommand($befehl,$command[$entry],$simulate,$debug);
                        //if ($debug) echo "       Evaluate Befehl Ergebnis : ".json_encode($command[$entry])."\n";
                        break;
                    }	
                } /* Ende foreach Befehl */
            if ($debug) echo "      EvaluateCommand abgeschlossen, Aufruf Befehl ExecuteCommand mit : ".json_encode($command[$entry])."\n";            
            $result=$auto->ExecuteCommand($command[$entry],$simulate,$debug);   
                                                        // für Status
            if (isset($result["COMMANDLINE"])) $command[$entry]["COMMANDLINE"]=$result["COMMANDLINE"];
            if (isset($result["OID"])) $command[$entry]["OID"]=$result["OID"];
            
            $ergebnis=$auto->timerCommand($result,$simulate);
            //print_r($command[$entry]);
            $entry++;			
            } /* Ende foreach Kommando */
        unset ($auto);							/* Platz machen im Speicher */
        $exectime=round(hrtime(true)/1000000-$exectime,0);
        if ($control["log"]) IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') fertig. Ausführungszeit '.$exectime.' Millisekunden.');
        }
    else
        {           // bounce erkannt, Befehl ignorieren
        $command[$entry]["SWITCH"]=false;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
        $command[$entry]["STATUS"]=$status;	
        $command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */        
        $command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */
        $exectime=round(hrtime(true)/1000000-$exectime,0);
        if ($control["log"]) IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.$variableID.' wegen Bounce ignoriert. Ausführungszeit '.$exectime.' Millisekunden.');
        }		
	return($command);
	}

/*********************************************************************************************
 *  StatusParallel
 *
 *  testweise die einzelnen Befehle als eigene Threads aufrufen
 *
 *********************************************************************************************/

function StatusParallel($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
	global $speak_config;
	
	IPSLogger_Inf(__file__, 'Aufruf Routine StatusParallel mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
	$auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */

    /* alten Wert der Variable ermitteln um den Unterschied erkennen, gleich, groesser, kleiner 
	 * neuen Wert gleichzeitig schreiben
	 */
	$oldValue=$auto->setNewStatus($variableID,$status);	
	
    $lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */
	
	$parges=$auto->ParseCommand($params,$status,$simulate);
	//print_r($parges);
	$command=array(); $entry=1;	
	foreach ($parges as $kom => $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;	
		$command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */        
		$command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
	
		foreach ($Kommando as $num => $befehl)
			{
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					//echo "       Evaluate $befehl[0] : ".json_encode($command[$entry])."\n";
					break;
				}	
			} /* Ende foreach Befehl */
		if ($debug) echo "       Evaluate Befehl Ergebnis : ".json_encode($command[$entry])."\n\n";			
        /* für die beiden folgenden Befehle ein eigenes script starten, Übergabe wie bei Alexa */
        $request['REQUEST']=json_encode($command[$entry]);      // Übergabe von mehrstufigen Arrays nicht möglich, Übergabe daher serialisiert
        $request['MODULE']="Autosteuerung";
        //echo "Aufruf Execute mit RunScriptEx und script : ".$auto->scriptId_Autosteuerung."  ".json_encode($request)."\n";
        //print_r($request);
        IPS_RunScriptEx($auto->scriptId_Autosteuerung, $request);
		$entry++;			
		} /* Ende foreach Kommando */
	unset ($auto);							/* Platz machen im Speicher */		
	return($command);
	}

/*********************************************************************************************
 *  StatusRGB
 *
 *
 *********************************************************************************************/

function statusRGB($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
   /* allerlei Spielereien mit einer RGB Anzeige */

   /* bei einer Statusaenderung einer Variable 																						*/
   /* array($params[0], $params[1],             $params[2],),                     										*/
   /* array('OnChange','StatusRGB',   'ArbeitszimmerLampe',),       														*/
   /* array('OnChange','StatusRGB',   'ArbeitszimmerLampe,on:true,off:false,timer:dawn-23:45',),       			*/
   /* array('OnChange','StatusRGB',   'ArbeitszimmerLampe,on:true,off:false,if:xxxxxx',),       				*/

	IPSLogger_Inf(__file__, 'Aufruf Routine StatusRGB mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
	$auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */
	$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */
	$parges=$auto->ParseCommand($params,$status,$simulate);
	$command=array(); $entry=1;	

	if ($simulate==true) 
		{
		echo "***Simulationsergebnisse (parges):";
		print_r($parges);
		}

	foreach ($parges as $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;		 /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird auf true geschaltet */
		$command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	

		foreach ($Kommando as $befehl)
			{
			//echo "Bearbeite Befehl ".$befehl[0]."\n";
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					break;
				}	
			} /* Ende foreach Befehl */
		$result=$auto->ExecuteCommand($command[$entry],$simulate);          // für StatusRGB
        $ergebnis=$auto->timerCommand($result,$simulate);
		$entry++;			
		} /* Ende foreach Kommando */
		
	return $command;
	}

/*********************************************************************************************/

/*********************************************************************************************/

function SwitchFunction($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
	
	global $params2,$speak_config;
	
	/* Anlegen eines Schalters in der GUI der Autosteuerung, Bedienelemente können angegeben werden */
	$switchStatus=GetValue($_IPS['VARIABLE']);
	$moduleParams2 = explode(',', $params[2]);
	if ($switchStatus==0)
	   {
		IPSLight_SetSwitchByName($params[2],false);
	}
	if ($switchStatus==1)
	   {
		IPSLight_SetSwitchByName($params[2],true);
	  	}
	if ($speak_config["Parameter"][1]=="Debug")
		{
		tts_play(1,"Schalter ".$params[2]." manuell auf ".$switchStatus.".",'',2);
		}
	}

/********************************************************************************************
 *
 *  HeatControl, Heizung
 *
 * eigentlich die Status Applikation, kopiert damit möglicherweise andere Abläufe 
 * zusaetzlich eingebaut werden können, Ziel ist selbe Applikation für alles
 *
 * uebernimmt die Befehlsparameter, den neuen Wert der auslösenden Variable und deren ID
 * im Unterschied zu den anderen Applikationen wird auch der Vorwert ermittelt OLDSTATUS und gemeinsam mit SWITCH übergeben
 * SWITCH, STATUS, OLDSTATUS
 *
 * Hierarchie notwendig wie bei IPSLight, Haus, Zimmer, Gruppen von Zimmern
 *
 * neue Befehle:
 *  short:  xxxxxx => array('OnChange','Ventilator','Ventilator,25,true,24,false',),
 *  long:   xxxxxx => array('OnChange','Ventilator','name:Ventilator,control:25,threshold:1,exceed:true',)
 *
 * xxxxxx => array('OnChange','HeatControl','if:Arbeitszimmer,name:ArbeitszimmerHeizung,control:18,threshold:1,exceed:false',)
 *
 * Ablauf der Funktionen
 *      AutosteuerungRegler     nur für Logging ???
 *      Autosteuerung
 *          setNewValue         Werte wegspeichern und Änderung erfassen
 *          ParseCommand        Befehle herausarbeiten
 *          Befehle der Reihe nach abarbeiten, getrennt durch Strichpunkt
 *              EvaluateCommand         die einzelnen kommandos bearbeiten, getrennt durch Komma   
 *              ControlSwitchLevel 
 *              ExecuteCommand
 *              timerCommand
 *
 *************************************************************************************************/

function Ventilator2($params,$status,$variableID,$simulate=false,$wertOpt="")
	{
	global $speak_config;
	global $log_Autosteuerung;

    $debug=false;
	
   /* bei einer Statusaenderung oder Aktualisierung einer Variable 																						*/
   /* array($params[0], $params[1],             $params[2],),                     										*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,false',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,true,20',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,on:true,off:false,timer#dawn-23:45',),       			*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,on:true,off:false,if:light',),       				*/

	//print_r($params);
	$auto=new Autosteuerung(); 						/* um Auto Klasse auch in der Funktion verwenden zu können */
	$nachrichtenVent=new AutosteuerungRegler();			/* Nachrichten fuer Regler hier sammeln */

	/* alten Wert der Trigger Variable ermitteln um den Unterschied erkennen, gleich, groesser, kleiner 
	 * neuen Wert gleichzeitig schreiben
	 */
	$oldValue=$auto->setNewValue($variableID,$status);	
	if ($wertOpt=="") 
        {
        if ($debug) IPSLogger_Inf(__file__, 'Aufruf Routine Heatcontrol mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status.' der Variable '.$variableID.' alter Wert war : '.$oldValue);
        }
	
	//$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */
	
	$parges=$auto->ParseCommand($params,$status,$simulate);
	$command=array(); $entry=1;	
		
	/* nun sind jedem Parameter Befehle zugeordnet die nun abgearbeitet werden, Kommando fuer Kommando */
	//print_r($parges);
	foreach ($parges as $kom => $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  					/* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;					/* neuer Wert der den befehl ausgelöst hat */
		$command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */	
		$command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
			
		foreach ($Kommando as $num => $befehl)
			{
			//echo $kom."|".$num." : Bearbeite Befehl ".$befehl[0]."\n";
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					break;
				}	
			} /* Ende foreach Befehl */
		echo "Ergebnis EvaluateCommand ".$entry." : ".json_encode($command[$entry])."\n";

		$auto->ControlSwitchLevel($command[$entry],$simulate);	
		
        if (isset($command[$entry]["COMMENT"]))         // wenn keine Schaltbefehler getätigt werden keinen Logeintrag machen, wird dadurch übrsichtlicher
            {
            if ($simulate) echo $command[$entry]["COMMENT"]."\n";
            else 
                {
                $nachricht=str_replace(['"',"\n","\r"], "",$command[$entry]["COMMENT"]);
                $nachrichtenVent->LogNachrichten($nachricht);
                /*
                if (strlen($command[$entry]["COMMENT"])>4) $nachrichtenVent->LogNachrichten(substr($command[$entry]["COMMENT"],0,100));
                if (strlen($command[$entry]["COMMENT"])>104) $nachrichtenVent->LogNachrichten(substr($command[$entry]["COMMENT"],100));  */
                }
            }

		//$log_Autosteuerung->LogNachrichten('Variablenaenderung von '.$variableID.' ('.IPS_GetName($variableID).'/'.IPS_GetName(IPS_GetParent($variableID)).').'.$result);
					
		$result=$auto->ExecuteCommand($command[$entry],$simulate);          // für Ventilator2
		
		if ($simulate) echo $result["COMMENT"]."\n";
		//else $nachrichtenVent->LogNachrichten("Erg: ".$result["COMMENT"]);
        $ergebnis=$auto->timerCommand($result,$simulate);		
		//print_r($command[$entry]);	
		$entry++;			
		} /* Ende foreach Kommando */

    echo "Autosteuerung HeatControl:\n";
	$AutoSetSwitches = $auto->get_Autosteuerung_SetSwitches();      // sicherstellen dass PROFIL, NAME und TABNAME gesetzt sind
    $operate = new AutosteuerungOperator();
    $operate->writeConfigFunction($AutoSetSwitches);

	return($command);
	}

/********************************************************************************************
 *
 *  Measurement
 *
 * similar to Heating, but measures the amount of central heating 
 * same function as Status, this is benchmark anyway
 *
 * Usecase:  
 *      Betriebszeiten hochzählen
 *      Power 0 oder >30 erfassen, 
 *      Auswertungen machen, Logs schreiben, Sprache aussenden
 *      zB die Waschmaschine ist fertig
 *
 * Die Berechnung der Auslösung geht wie immer über eine normale Evaluierung, unterstützt wird zum Beispiel
 *          IF, ANDIF, ORIF, ANDIFNOT etc.  es gibt auch IFDIF das ist der Abstand zum vorigen alten Wert
 *          der Befehl ist schon in seine Komponenten aufgeteilt bevor EvaluateCommand aufgerufen wird
 *          SWITCH ist das Ergebnis der Vorab Evaluierung, FUNCTION wären die zusaetzlichen Funktionen
 *
 *  Befehle wie Status, Measure
 *
 *  egal ob bei einer variablenänderung oder bei einem Update werden verschiedene Befehle die im Parameterfeld stehen abgearbeitet
 *  Aufruf mit Status/Measure/xxx($params,$status,$variableID,$simulate=false,$wertOptInput="",$debug=false)
 *      params, die Konfiguration, der Befehl
 *      status, Wert des Events mit dem diese Routine aufgerufen wurde
 *      variableID, die ID der Variable die den Wert Status hält
 *      simulate, true wenn nur zu SImulationzwecken der Compiler geprüft wird
 *      wertOptInput (neu), Zusatzparameter neben  Status, Zb Aufruf mit Status+Nolog oder Status+Nolog+Bounces
 *      debug, Zusatzinfos bei simulate oder wenn direkt aufgerufen wird
 * 
 * 	in Autosteurung, Autosteuerung_GetEventConfiguration() steht die Konfiguration. Aufgrund einer Variablenänderung
 *  oder einem Update der Ereignisvariable wird eine Applikation, wie diese oder eine Funktion aufgerufen.
 *	In der Applikation wird der letzte Parameter, die Kommandokette geparst und als Array gespeichert.
 * 	Die Kommandokette besteht aus mehreren Kommandos. Jedes Kommando wird dann noch Applikationsspezifisch ergänzt werden.
 *	Jedes Kommando besteht aus mehreren Befehlen.
 *
 *	Optioning -> Status -> Parse -> Evaluate -> Function -> Execute -> Timer
 *
 *      evalWertOpt, die Optionen für die Ausführung auswerten, stehen in Config
 *            Beispiele für Optioning       
 *                  config -> evalinlinescript      ein script für die Eventbehandlung erstellen, statt hier die bearbeitung machen
 *                  bounce    setNewStatusBounce($variableID,$status,$interval,$update);
 *      setNewStatus
 *      ParseCommand($params,$status,$simulate), Aufteilung des Kommandos in Befehle
 *      für jeden Befehl innerhalb eines Kommandos EvaluateCommand($befehl,$command[$entry],$simulate)
 *      Function, zB diese
 *      für jedes Kommando $result=ExecuteCommand($command[$entry],$simulate) und timerCommand($result,$simulate);
 * ParseCommand zerlegt den Konfigstring in ein Array. Trennzeichen sind ; für die Befehlszeile, innerhalb einer Befehlszeiledann das Komma,
 *   abhängig davon wieviele Kommas die Befehlszeile trennen die Befehle aus der Befehlszeile interpretieren, 
 *   ein Befehl kann Untergruppen haben, Trennzeichen ist der :, der erste Teil des Befehls wird erkannt   zB IF
 *          IF:STATUS (	auch für "IFOR", "ORIF", "IFAND", "ANDIF") funktioniert nicht für NOTIF/IFNOT usw.
 *          IF:STATUS:GT:40	oder IF:STATUS>40		
 *
 * ExecuteCommand, das ist die Ausführung des langen arrays, danach kann auch noch ein Timer kommen: timerCommand
 * da drinnen könnte man auch module machen, wenn Module Smamsung oder Module Measure dann mache etwas, das ist dann aber anstelle von Execute Switch
 * wir brauchen es aber zusaetzlich, in Execute wird auch gesprochen aber nichts besonders geloggt
 * Sprachausgaben kann man dorthin leiten, loggging lassen wir mal hier
 *
 * Zwischenrechnung Ölverbrauch :  3000l in 7 Monaten sind rund 200 Tagen, das wären 15l am Tag, oder rund 0,5l/Stunde, Brennzeit 500 Sekunden 1ml/Sekunde
 * Zur Anzeige des Ölverbrauchs brauchen wir wieder einen Counter, andernfalls werden die Zeiten wie ein Temperaturwert behandelt
 * still in construction, but already quite effective
 *
 *************************************************************************************************/

function Measure($params,$status,$variableID,$simulate=false,$wertOptInput="",$debug=false)
	{
	global $categoryId_Autosteuerung,$params,$speak_config;

    if ($debug) echo "      Aufruf Measure+$wertOptInput, Debug Mode aktiv.\n";
    $control=array();           // hier sind die Zusatzelemente gespeichert

    $auto=new Autosteuerung(); /* um Auto Klasse auch in der Funktion verwenden zu können */
    $funcMeasure = new AutosteuerungMeasure();
    $exectime=hrtime(true)/1000000;

    $auto->evalWertOpt($control, $wertOptInput, $variableID, $status, $debug);

   /* bei einer Statusaenderung oder Aktualisierung einer Variable 																						*/
   /* array($params[0], $params[1],             $params[2],),                     										*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,false',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,true,20',),       														*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,on:true,off:false,timer#dawn-23:45',),       			*/
   /* array('OnChange','Status',   'ArbeitszimmerLampe,on:true,off:false,if:light',),       				*/

    /* alten Wert der Variable ermitteln um den Unterschied erkennen, gleich, groesser, kleiner 
     * neuen Wert gleichzeitig schreiben
     */
    $oldValue=$auto->setNewStatus($variableID,$status);	                    // Category ist der dritte Parameter, hier default 0
    $command=array(); 
    $entry=1;	

    if ($control["config"]) 
        {
        $simulate=true;
        $wertOpt="";
        if ($debug) echo "     Aufruf Config for Status(".json_encode($params).",$status,$variableID,true,$wertOpt,$debug);\n";        
        $command = Status($params,$status,$variableID,$simulate,$wertOpt,false);          // recursive, ein zweites mal aber als Simulation aufgerufen
        if (isset($command[1])) 
            {
            $command = $auto->evalInlineScript($command[1],$debug);
            if (isset($command["Script"])) $auto->CreateEvent($variableID,"OnUpdate",$command["Script"]);
            return ($command);              // inline script im Event
            }
        else return (false);
        }

    if ($control["bounce"]==false)   // bei einem Bounce die ganze Befehlsabarbeitung deaktivieren
        {
        if ($control["log"]) 
            {
            IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
            //$auto->log->LogNachrichten('Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
            }
        if ($control["note"]) 
            {
            if (is_bool($status))   $auto->logHtml->LogNachrichten('Status+Note: '.IPS_GetName($variableID).'/'.IPS_GetName(IPS_GetParent($variableID)).' ('.$variableID.') : '.$params[0].' und Status '.($status?"Ein":"Aus")); 
            else                    $auto->logHtml->LogNachrichten('Status+Note: '.IPS_GetName($variableID).'/'.IPS_GetName(IPS_GetParent($variableID)).' ('.$variableID.') : '.$params[0].' und Wert '.$status); 
            }
        //$lightManager = new IPSLight_Manager();  /* verwendet um OID von IPS Light Variablen herauszubekommen */
        
        $parges=$auto->ParseCommand($params,$status,$simulate);
        
        /* nun sind jedem Parameter Befehle zugeordnet die nun abgearbeitet werden, Kommando fuer Kommando */
        //print_r($parges);
        foreach ($parges as $kom => $Kommando)
            {
            $command[$entry]["SWITCH"]=true;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
            $command[$entry]["STATUS"]=$status;	
            $command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */        
            $command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */	
        
            foreach ($Kommando as $num => $befehl)
                {
                //echo "      |".$num." : Bearbeite Befehl ".$befehl[0]."\n";
                switch (strtoupper($befehl[0]))
                    {
                    default:
                        $auto->EvaluateCommand($befehl,$command[$entry],$simulate,$debug);
                        //if ($debug) echo "       Evaluate Befehl Ergebnis : ".json_encode($command[$entry])."\n";
                        break;
                    }	
                } /* Ende foreach Befehl */
            if ($debug) echo "        EvaluateCommand abgeschlossen, Aufruf Befehl ExecuteCommand mit : ".json_encode($command[$entry])."\n";  

            $funcMeasure->measureExecute($variableID,$status,$command[$entry]);

            $result=$auto->ExecuteCommand($command[$entry],$simulate,$debug);   
                                                        // für Status
            if (isset($result["COMMANDLINE"])) $command[$entry]["COMMANDLINE"]=$result["COMMANDLINE"];
            if (isset($result["OID"])) $command[$entry]["OID"]=$result["OID"];
            
            $ergebnis=$auto->timerCommand($result,$simulate);
            //print_r($command[$entry]);
            $entry++;			
            } /* Ende foreach Kommando */
        unset ($auto);							/* Platz machen im Speicher */
        $exectime=round(hrtime(true)/1000000-$exectime,0);
        if ($control["log"]) IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.IPS_GetName($variableID).'('.$variableID.') fertig. Ausführungszeit '.$exectime.' Millisekunden.');
        }
    else
        {           // bounce erkannt, Befehl ignorieren
        $command[$entry]["SWITCH"]=false;	  /* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
        $command[$entry]["STATUS"]=$status;	
        $command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */        
        $command[$entry]["SOURCEID"]=$variableID;			/* Variable ID des Wertes */
        $exectime=round(hrtime(true)/1000000-$exectime,0);
        if ($control["log"]) IPSLogger_Inf(__file__, 'Aufruf Routine Status von '.$variableID.' wegen Bounce ignoriert. Ausführungszeit '.$exectime.' Millisekunden.');
        }		
	return($command);
    }


/********************************************************************************************
 *
 *  Alexa
 *
 * passt nicht ganz dazu. Soll aber wie die Routinen Status die Befehle die von Alexa kommen abarbeiten.
 * Parameter Struktur ist etwas anders, statt der Variable ID wird ein Request Identifier der die Art der Anforderung beschreibt mitgeliefert.
 *
 *************************************************************************************************/

function Alexa($params,$status,$request,$simulate=false,$wertOpt="")
	{
    $debug=false;
	$auto=new Autosteuerung(); 						/* um Auto Klasse auch in der Funktion verwenden zu können */
	$parges=$auto->ParseCommand($params,$status,$simulate);
	$command=array(); $entry=1;	
		
	/* nun sind jedem Parameter Befehle zugeordnet die nun abgearbeitet werden, Kommando fuer Kommando */
	foreach ($parges as $kom => $Kommando)
		{
		$command[$entry]["SWITCH"]=true;	  				/* versteckter Befehl, wird in der Kommandozeile nicht verwendet, default bedeutet es wird geschaltet */
		$command[$entry]["STATUS"]=$status;					/* neuer Wert der den Befehl ausgelöst hat */
		//$command[$entry]["OLDSTATUS"]=$oldValue;			/* alter Wert, vor der Änderung */	
		$command[$entry]["SOURCEID"]=$request;				/* normalerweise Variable ID des Wertes, hier der von Alexa erkannte Befehl */	
			
		foreach ($Kommando as $num => $befehl)
			{
			//echo $kom."|".$num." : Bearbeite Befehl ".$befehl[0]."\n";
			switch (strtoupper($befehl[0]))
				{
				default:
					$auto->EvaluateCommand($befehl,$command[$entry],$simulate);
					break;
				}	
			} /* Ende foreach Befehl */
		echo "Ergebnis EvaluateCommand ".$entry." : ".json_encode($command[$entry])."\n";
		$auto->ControlSwitchLevel($command[$entry],$simulate,$debug);	
		
        if (isset($command[$entry]["COMMENT"]))         // wenn keine Schaltbefehle getätigt werden keinen Logeintrag machen, wird dadurch übersichtlicher
            {
            if ($simulate) echo "Bislang erhaltene Kommentare : ".$command[$entry]["COMMENT"]."\n";
            else 
                {
                if (strlen($command[$entry]["COMMENT"])>4) $nachrichtenVent->LogNachrichten("Com: ".substr($command[$entry]["COMMENT"],0,100));
                if (strlen($command[$entry]["COMMENT"])>104) $nachrichtenVent->LogNachrichten("Com: ".substr($command[$entry]["COMMENT"],100));
                }
            }

		$result=$auto->ExecuteCommand($command[$entry],$simulate);          // für Alexa
		
		if ($simulate) echo "Bislang erhaltene Kommentare : ".$result["COMMENT"]."\n";
        $ergebnis=$auto->timerCommand($result,$simulate);
		$entry++;			
		} /* Ende foreach Kommando */
	return($command);

	}
	
/********************************************************************************************
 *
 * alte Routine, schaltet eigentlich nur den Hauptschalter ein und aus, noch benötigt .....
 *
 *
 ************************************************************************************************/

function Ventilator1($params,$status,$variableID,$simulate=false)
	{
	global $categoryId_Autosteuerung,$params;
	
	$VentilatorsteuerungID = IPS_GetObjectIDByName("Ventilatorsteuerung",$categoryId_Autosteuerung);

   /* Funktion um Ventilatorsteuerung ein und aus zuschalten */
	$scriptId  = IPS_GetObjectIDByIdent('Autosteuerung', IPSUtil_ObjectIDByPath('Program.IPSLibrary.app.modules.Autosteuerung'));
   $eventName = 'OnChange_'.$_IPS['VARIABLE'];
	$eventId   = @IPS_GetObjectIDByIdent($eventName, $scriptId);
   If (GetValue($VentilatorsteuerungID)>0)
     	{
		if ($eventId === false)
			{
			$eventId = IPS_CreateEvent(0);
			IPS_SetName($eventId, $eventName);
			IPS_SetIdent($eventId, $eventName);
			IPS_SetEventTrigger($eventId, 1, $params[3]);
			IPS_SetParent($eventId, $scriptId);
			IPS_SetEventActive($eventId, true);
			IPSLogger_Dbg (__file__, 'Created IPSMessageHandler Event for Variable='.$params[3]);
			}
		else
			{
			echo "EventName uns ID: ".$eventName."  ".$eventId."\n";
			}
		}
	else
	   {
		IPS_SetEventActive($eventId, false);
	   }
   }

/********************************************************************************************
 *
 * Ventilatorroutine (alt) in stastus uebernehmen
 * diese Routine macht genau die Funktion die in BKS funktioniert
 *
 * in BKS für Deckenventilator so aufgesetzt, spricht auch die Temperatur:
 *  
 *	xxxxxx => array('OnChange','Ventilator','Ventilator,25,true,24,false',),        
 *
 *
 *
 *********************************************************************************************/

function Ventilator($params,$status,$variableID,$simulate=false)
	{
	global $categoryId_Autosteuerung,$speak_config;

	IPSLogger_Dbg(__file__, 'Aufruf Routine Ventilator mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status);
	echo 'Aufruf Routine Ventilator mit Befehlsgruppe : '.$params[0]." ".$params[1]." ".$params[2].' und Status '.$status."\n";
	
	$VentilatorsteuerungID = IPS_GetObjectIDByName("Ventilatorsteuerung",$categoryId_Autosteuerung);
  	$moduleParams2 = explode(',', $params[2]);

	echo "Es wird ".$moduleParams2[0]." geschaltet und der Status von ".$VentilatorsteuerungID." ist ".getValueFormatted($VentilatorsteuerungID).".\n";
	if (GetValue($VentilatorsteuerungID)==0)
	   	{
  		IPSLight_SetSwitchByName($moduleParams2[0],false);
	   	}
	if (GetValue($VentilatorsteuerungID)==1)
	   	{
  		IPSLight_SetSwitchByName($moduleParams2[0],true);
	   	}
	if (GetValue($VentilatorsteuerungID)==2)
	   	{
      	/* wenn Parameter ueberschritten etwas tun */
   		//$temperatur=GetValue($_IPS['VARIABLE']);
		$temperatur=$status;

		$TemperaturID = IPS_GetObjectIDByName("Temperatur",$VentilatorsteuerungID);	
		$TemperaturZuletztID = 	IPS_GetObjectIDByName("TemperaturZuletzt",$VentilatorsteuerungID);
		if (abs($temperatur - GetValue($TemperaturZuletztID)) > 0.9) 
			{
			SetValue($TemperaturZuletztID,$temperatur);
 			tts_play(1,'Temperatur im Wohnzimmer '.floor($temperatur)." Komma ".floor(($temperatur-floor($temperatur))*10)." Grad.",'',2);
			}
		SetValue($TemperaturID,$temperatur);

   		if ($speak_config["Parameter"][1]=="Debug")
  		   	{
  			tts_play(1,'Temperatur im Wohnzimmer '.floor($temperatur)." Komma ".floor(($temperatur-floor($temperatur))*10)." Grad.",'',2);
  			}

     	//print_r($moduleParams2);
     	if ($moduleParams2[2]=="true") {$switch_ein=true;} else {$switch_ein=false; }
  	  	if ($moduleParams2[4]=="true") {$switch_aus=true;} else {$switch_aus=false; }
  		$lightManager = new IPSLight_Manager();
		$switchID=$lightManager->GetSwitchIdByName($moduleParams2[0]);
		$status=$lightManager->GetValue($switchID);
     	if ($temperatur>$moduleParams2[1])
  	  	   	{
			if ($status==false)
			   	{
	     		IPSLight_SetSwitchByName($moduleParams2[0],$switch_ein);
		     	if ($speak_config["Parameter"][1]=="Debug")
	   	   			{
	     			tts_play(1,"Ventilator ein.",'',2);
		  			}
		  		}
	  		}
	  	if ($temperatur<$moduleParams2[3])
	  	   	{
			if ($status==true)
			   	{
		     	IPSLight_SetSwitchByName($moduleParams2[0],$switch_aus);
	   	  		if ($speak_config["Parameter"][1]=="Debug")
	  	   			{
	  				tts_play(1,"Ventilator aus.",'',2);
	  				}
	  			}
	    	}
		} /* ende if Auto */
	}

/*********************************************************************************************/

/*********************************************************************************************/

function Parameter($params,$status,$variableID,$simulate=false)
	{
	global $speak_config,$params;
	
	/* wenn Parameter ueberschritten etwas tun */
	$temperatur=GetValue($_IPS['VARIABLE']);
	if ($speak_config["Parameter"][1]=="Debug")
	   {
		tts_play(1,'Temperatur im Wohnzimmer '.floor($temperatur)." Komma ".floor(($temperatur-floor($temperatur))*10)." Grad.",'',2);
		}
	$moduleParams2 = explode(',', $params[2]);
	//print_r($moduleParams2);
	if ($moduleParams2[2]=="true") {$switch_ein=true;} else {$switch_ein=false; }
	if ($moduleParams2[4]=="true") {$switch_aus=true;} else {$switch_aus=false; }
	$lightManager = new IPSLight_Manager();
	$switchID=$lightManager->GetSwitchIdByName($moduleParams2[0]);
	$status=$lightManager->GetValue($switchID);
	if ($temperatur>$moduleParams2[1])
	   {
		if ($status==false)
		   {
	     	IPSLight_SetSwitchByName($moduleParams2[0],$switch_ein);
	     	if ($speak_config["Parameter"][1]=="Debug")
	  	   	{
	  			tts_play(1,"Ventilator ein.",'',2);
	  			}
	  		}
	  	}
  	if ($temperatur<$moduleParams2[3])
  	   {
		if ($status==true)
		   {
	     	IPSLight_SetSwitchByName($moduleParams2[0],$switch_aus);
	     	if ($speak_config["Parameter"][1]=="Debug")
	  	   	{
	  			tts_play(1,"Ventilator aus.",'',2);
				}
			}
	  	}
	}

/*********************************************************************************************/

function parseParameter($params,$result=array())
	{
	if (count($params)>1)
		{
		$result[$params[0]]=$params;
		}
	return($result);
	}

/* class Webfront support
 * wird in Autosteuerung_Installation verwendet
 *      arrangeWebfrontLinks
 *      mergeWebfrontLinks
 *      readWeatherInformation
 *          getDivTextByClass        
 *          htmlTableToArray            
 *
 */
class AutosteuerungWebfront
    {

    /* die Zusammenstellung der Wwebfrontlinks hat sich geändert, aus webfrontlinks und tabs eine gemeinsame Darstellung machen
     * die Tabs haben ein neues übersichtlicheres Format, aktuell nur bei Denon und Measurement
     * liest die Autosteuerung_GetWebFrontConfiguration ein
     *           array(IPSHEAT_WFCSPLITPANEL,   'AutoTPADetails_Links',   'AutoTPABetriebsstunden',   'Auswertung' ,null,0,70,0,0,'true'),	            // triggert auf Auswertung
     */
    function arrangeWebfrontLinks($webfront_links,$tabs,$user,$debug=false)
        {
        if ($debug)  
            {
            echo "\n";
            echo "arrangeWebfrontLinks,Webfront Konfiguration für Administrator User usw, geordnet nach data.OID  \n";
            }
        if ($debug>1) print_r($webfront_links);

        // zusaetzliche Parameter für die Gestaltung des Webfronts, praktisch anordnen nach dem Namen (parameter # 3)
        $wfc = Autosteuerung_GetWebFrontConfiguration()[$user];         // Zusatzparametrierung
        //print_R($wfc);
        foreach ($wfc as $index => $entries)
            {
            if (is_array($entries)==false) $entries[]=$entries;
            foreach ($entries as $entry)
                {
                if ($entry[0]==IPSHEAT_WFCSPLITPANEL)
                    {   
                    echo "$index      ".$entry[0]."\n";                  
                    //echo "$index      "; print_r($entry);
                    $data=array();
                    $data["type"]="SplitPane";
                    $data["vertical"]=$entry[5];
                    $data["width"]=$entry[6]; 
                    $data["icon"]=$entry[4];                
                    if ( (isset($entry[3])) && ($entry[3] != "") ) $webFrontConfiguration[$entry[3]]=$data;             // Trigger übernommen, Tabname
                    else $webFrontConfiguration[$index]=$data;
                    }
                }
            }


        foreach ($webfront_links as $OID => $webfront_link)
            {
            if ($debug>1) echo str_pad($OID,10);
            $tab = $webfront_link["TAB"];
            $auswertungID  = $webfront_link["OID_L"];
            $nachrichtenID = $webfront_link["OID_R"];
            if (isset($tabs[$tab])===false)     
                {
                if ($debug>1) echo "n/a";
                $tabs[$tab]=array();
                $tabs[$tab]["Auswertung"][$auswertungID]=array();
                $tabs[$tab]["Auswertung"][$auswertungID]["NAME"]=$webfront_link["NAME"];
                $tabs[$tab]["Auswertung"][$auswertungID]["ORDER"]=100;
                $tabs[$tab]["Nachrichten"][$nachrichtenID]=array();
                $tabs[$tab]["Nachrichten"][$nachrichtenID]["NAME"]=$webfront_link["NAME"];
                $tabs[$tab]["Nachrichten"][$nachrichtenID]["ORDER"]=100;        
                }
            else        // gibts schon, nicht mehr neu schreiben, kommt wahrscheinlich von Denon oder Measurement
                {
                if ($debug>1) echo "$tab gibts schon, nicht mehr neu schreiben :  \n";    
                //echo "   ";

                foreach ($tabs[$tab] as $index=>$entry) 
                    {
                    if ($debug>1) echo "$index ";
                    switch ($index)
                        {
                        case "Auswertung":
                            $numeric=false;
                            foreach ($entry as $subindex => $subentry)
                                {
                                if (is_numeric($subindex)) $numeric=true;
                                else
                                    {
                                    if (isset($webFrontConfiguration[$subindex])) $tabs[$tab][$index][$subindex]["@CONFIG"] = $webFrontConfiguration[$subindex];    
                                    }
                                }
                            if (($numeric==false) && (isset($webFrontConfiguration[$index])) ) $tabs[$tab][$index]["@CONFIG"] = $webFrontConfiguration[$index];
                            break;
                        case "Nachrichten":    
                            break;
                        }
                    }
                if ($debug>1) echo "\n";

                $auswertungID  = $webfront_link["OID_L"];
                if (isset($tabs[$tab]["Auswertung"])===false)
                    {
                    $tabs[$tab]["Auswertung"][$auswertungID]=array();
                    $tabs[$tab]["Auswertung"][$auswertungID]["NAME"]=$webfront_link["NAME"];
                    $tabs[$tab]["Auswertung"][$auswertungID]["ORDER"]=100; 
                    }
                if (isset($webFrontConfiguration[$tab])) $tabs[$tab]["@CONFIG"] = $webFrontConfiguration[$tab];
                }
            if ($debug>1)echo "\n";
            }
        if ($debug) echo "\nWebfront Tabs anlegen:\n";
        $webfront_OrigLinks=$webfront_links;
        $webfront_links=$tabs;

        $webFrontConfiguration = Autosteuerung_GetWebFrontConfiguration()[$user];         // Zusatzparametrierung
        foreach ($webfront_links as $Name => $webfront_group)
            {
            if ($debug) echo "    Subtab:    ".str_pad($Name,25)."  ";
            if (isset($webFrontConfiguration[$Name])) 
                {
                $wf=array();
                if (is_array($webFrontConfiguration[$Name])) $wf=$webFrontConfiguration[$Name];
                else $wf[]=$webFrontConfiguration[$Name];
                foreach ($wf as $index => $entry)
                    {
                    if (isset($webfront_links[$Name]["@CONFIG"])===false)
                        {
                        echo json_encode($webFrontConfiguration[$Name]);
                        $webfront_links[$Name]["CONFIG"]=$webFrontConfiguration[$Name];
                        break;      // take the first one
                        }
                    }
                }
            else 
                {
                echo "Index not known in webFrontConfiguration {";  // Betriebsstunden ???
                //print_R($webFrontConfiguration);    
                foreach ($webFrontConfiguration as $tname => $tentry) echo $tname.", ";
                echo "}\n";
                // es fehlt der Config Eintrag
                }
            if ($debug) echo "\n";
            }        
        return($webfront_links);
        }

    /* ersetzt diese Zeile
     * $webfront_links[$AutosteuerungID]=array_merge($webfront_links[$AutosteuerungID],defineWebfrontLink($AutoSetSwitch,$AutoSetSwitch["NAME"])); 
     */
    function mergeWebfrontLinks($links,$AutoSetSwitch,$default="Default")
        {
        $webfront_link=array();    
        $webfront_link["TAB"]="Autosteuerung";
        if (isset($AutoSetSwitch["OWNTAB"]))				/* es ist doch ein Tab konfiguriert, kann immer noch der selbe sein */
            {
            $webfront_link["TAB"]=$AutoSetSwitch["OWNTAB"];	/* Default Tab Name ueberschreiben */
            if (isset( $AutoSetSwitch["TABNAME"]))
                {
                $webfront_link["TABNAME"]=$AutoSetSwitch["TABNAME"];		/* und wenn gewuenscht auch noch einen speziellen namen dafür vergeben */
                }
            else $webfront_link["TABNAME"]=$default; 						
            }
        return (array_merge($links,$webfront_link));             
        }

    /* überkomplette Abfrage des aktuellen Wetters von der ORF Seite
     * schreibt die Daten der folgenden Urls nach c:/Scripts/download/
     *      https://wetter.orf.at/wien/prognose
     *      https://wetter.orf.at/wien/
     * liest sie zurück als String und sucht eine Tabelle, diese als datat array wandeln
     * config transports configuration options
     *      ReadToFile
     *      Stations            Array or one Station or null/false
     */
    function readWeatherInformation($config=false,$debug=false)
        {
        $readtofile=false;          // url direkt in den String speichern
        $stations=false;            // default line 4
        $configParsed=array();
        if (is_array($config))
            {
            configfileParser($config, $configParsed, ["ReadToFile","READTOFILE","readtofile" ],"ReadToFile" ,false); 
            configfileParser($config, $configParsed, ["Stations","STATIONS","stations" ],"Stations" ,false);
            if ($configParsed["ReadToFile"]) $readtofile=true;     
            if ($configParsed["Stations"]) 
                {
                if (is_array($configParsed["Stations"])) $stations=$configParsed["Stations"];
                else $stations[0]=$configParsed["Stations"];
                }
            }
        $delivered=array();
        if ($debug) echo "Wetterinformation von ORF abfragen:\n";
        $orfUrl="https://wetter.orf.at/wien/prognose";
        $curlOps = new curlOps();
        $dosOps = new dosOps();

        $dir="C:/Scripts/download/";
        if ($readtofile)
            {
            $curlOps->downloadFile($orfUrl, $dir); 

            $fileName="prognose";           // table class="prognoseTable"
            $prognose=$dosOps->readFileToString($dir.$fileName);
            }
        else
            {
            $prognose=@file_get_contents($orfUrl);
            if ($prognose===false) {
                IPSLogger_Dbg(__file__, 'ORF Detail Forcast is empty ...');
                echo 'ORF Detail Forcast is empty ...';
                return false;
                }                
            }
        $pos=mb_strpos($prognose,"prognoseTable");
        $pos1=mb_strpos(mb_substr($prognose,$pos-20,6000,"UTF-8"),"<table");
        $pos1=$pos-20+$pos1;
        $pos2=mb_strpos(mb_substr($prognose,$pos1,6000,"UTF-8"),"</table");
        $len=$pos2+8;
        //echo "Tabelle gefunden auf $pos1 $len \n";
        $tabelle=mb_substr($prognose,$pos1,$len,"UTF-8");
        //echo $tabelle."\n";
        $data = $this->htmlTableToArray($tabelle);
        //print_r($data);
        $range=""; $text=false;
        foreach ($data as $line => $col)
            {
            //print_r($col);
            foreach ($col as $index => $item)
                {
                if ($text)
                    {
                    if ($index==0) echo mb_str_pad($item,45);
                    else echo mb_str_pad($item,25);
                    }
                if (($index==1) && ($line==2)) $range.=$item;
                if (($index==1) && ($line==1)) $range.=$item."  ";
                }
            if ($text) echo "\n";
            }
        $range="Prognose heute : ".str_replace("ï¿œ","ö",$range);
        if ($debug) echo "   $range \n";
        
        $orfUrl="https://wetter.orf.at/wien/";
        if ($readtofile)
            {
            $curlOps->downloadFile($orfUrl, $dir);
            //$result=$dosOps->readdirToArray($dir); print_R($result);

            $fileName="wien";           // table class="prognoseTable"
            $wien=$dosOps->readFileToString($dir.$fileName);
            }
        else  
            {
            $wien=@file_get_contents($orfUrl);
            if ($wien===false) {
                IPSLogger_Dbg(__file__, 'ORF Wien Forcast is empty ...');
                echo 'ORF Wien Forcast is empty ...';
                return false;
                }                
            }    
        //echo $wien;
        $text = $this->getDivTextByClass($wien,"details");
        //echo $text;
        $result=explode("\n",$text);
        //print_R($result);
        foreach ($result as $line) 
            {
            if (trim($line)!="") echo "   ".trim($line)."\n";
            }

        // $text = $this->getDivTextByClass($wien,"stationData");  echo $text;            // Stammersdorf

        $pos=mb_strpos($wien,'class="stationsHeadline"');
        $text = mb_substr($wien,$pos,6000,"UTF-8");
        //echo "\nPosition $pos   \n";
        //echo $text;
        $data = $this->htmlTableToArray($text);
        //print_R($data);

        $range=""; $text=$debug;            // ausgabe wenn true
        $measured=array(); $station=false;
        foreach ($data as $line => $col)
            {
            //print_r($col);
            foreach ($col as $index => $item)
                {
                if ($index==0) $station=$item;
                if ($text)
                    {
                    echo "   ";
                    if ($index==0) echo mb_str_pad($item,45);                   // den Ort breiter machen
                    else echo mb_str_pad($item,25);                             // di eanderen Daten reichen schmäler
                    }
                // Line 4 ist Stammersdorf
                if ($index==1)
                    	{
                        $status=$item;
                        if ($line==4) $range.=$item."  ";              // heiter
                        }
                if ($index==2) 
                    {
                    if ($line==4) 
                        {
                        $range.=$item."  ";              // 24,2 °C Grad
                        $actual=$item;
                        }
                    if ($station) 
                        {
                        $measured[$station]["State"]=$status;
                        $measured[$station]["Temp"]=$item;
                        $station=false;
                        }
                    }
                }
            if ($text) echo "\n";
            }
        echo "   Aktuelles Wetter : $range  \n";
        print_r($measured);
        /* Entscheidungskriterien erwartete Höchsttemperatur, Regen oder bewölkt, aktuelle Version */ 

        if ($stations)
            {
            $temp=0; $tempct=0;
            foreach ($measured as $station => $item)
                {
                if (in_array($station, $stations)) 
                    {
                    echo "   $station :".json_encode($item)."\n";
                    $temp += $this->extractFloatingPoint($item["Temp"]);
                    $tempct++;
                    }
                }
            $tempactual=round($temp/$tempct,1);
            echo "Actual temperature ".$data["Actual"]."   berechnet ".$tempactual."\n";
            $delivered["Means"]=$tempactual;
            $delivered["Stations"]=$measured;
            $delivered["Actual"]=$tempactual;
            }
        else $delivered["Actual"]=$actual;
        return ($delivered);
        }


    function getDivTextByClass(string $html, string $className): string
        {
        libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'),
            LIBXML_NOERROR | LIBXML_NOWARNING
            );

        $xpath = new DOMXPath($dom);

        // XPath: div mit bestimmter Klasse
        $nodes = $xpath->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' {$className} ')]"
            );

        if ($nodes->length === 0) {
            return '';
            }

        // textContent entfernt automatisch alle HTML-Tags
        return trim($nodes->item(0)->textContent);
        }



    function htmlTableToArray(string $html): array
        {
        libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        // Wrap in a full HTML document for safer parsing
        $dom->loadHTML('<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $html);

        $xpath = new DOMXPath($dom);

        // Select first table; adjust if you need a specific one
        $table = $xpath->query('//table')->item(0);
        if (!$table) {
            return [];
            }

        $rows = [];
        foreach ($xpath->query('.//tr', $table) as $tr) {
            $cells = [];
            // Take both th and td
            foreach ($xpath->query('./th|./td', $tr) as $cell) {
                $cells[] = trim(preg_replace('/\s+/', ' ', $cell->textContent));
                }
            // Skip empty rows
            if (count($cells) > 0) {
                $rows[] = $cells;
                }
            }
        return $rows;
        }

    function extractFloatingPoint($string4)
        {
        // Entfernt alle Tausender-Punkte, falls vorhanden, und wandelt das Dezimalkomma in einen Punkt um
        // regex filtert nach Ziffern, Punkten und Kommas
        if (preg_match('/[0-9.,]+/', $string4, $matches)) {
            $rawNumber = $matches[0]; // Extrahiert "1.250,45"
            
            // Konvertierung in valides englisches Format (1250.45)
            if (strpos($rawNumber, ',') !== false && strpos($rawNumber, '.') !== false) {
                // Wenn beides existiert: Tausenderpunkt weg, Komma zu Punkt
                $cleanNumber = str_replace('.', '', $rawNumber);
                $cleanNumber = str_replace(',', '.', $cleanNumber);
            } else {
                // Wenn nur ein Komma existiert (z.B. "45,67")
                $cleanNumber = str_replace(',', '.', $rawNumber);
            }
            
            $float4 = (float)$cleanNumber;
            //echo "Fall 4 (Gefiltert): " . $float4 . "\n"; 
            // Ausgabe: 1250.45
            }
        return ($float4);
        }

    }

/********************************************************************************************
 *
 * Zuordnung webfrontLink in einer Zeile, erweitert Konfiguration in Autosteuerung_SetSwitches
 * wenn in AutosetSwitches OWNTAB konfiguriert ist wird ein eigener Subtab mit dem A´Namen angelegt. Sonst bleibt die Darstellung im Autosteuerung Tab untereinander angeordnet
 *
 *
 * es werden $webfront_link["TAB"] und $webfront_link["TABNAME"] beschrieben
 * es bleibt bei TAB Autosteurung wenn kein OWNTAB definiert ist.
 * bei OWNTAB wird TAB auf einen neuen eigenen TAB gesetzt und ein neuer Name dafür definiert, sonst wird der per Default übergebene verwednet
 *
 ***************************************************************************/


function defineWebfrontLink($AutoSetSwitch, $default="Default")
    {
    $webfront_link["TAB"]="Autosteuerung";
	if ( isset( $AutoSetSwitch["OWNTAB"] ) == true )				/* es ist doch ein Tab konfiguriert, kann immer noch der selbe sein */
	    {
		$webfront_link["TAB"]=$AutoSetSwitch["OWNTAB"];	/* Default Tab Name ueberschreiben */
		if ( isset( $AutoSetSwitch["TABNAME"] ) == true )
			{
			$webfront_link["TABNAME"]=$AutoSetSwitch["TABNAME"];		/* und wenn gewuenscht auch noch einen speziellen namen dafür vergeben */
			}
		else $webfront_link["TABNAME"]=$default; 						
		}
    return ($webfront_link);
    }






?>
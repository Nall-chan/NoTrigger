<?php

declare(strict_types=1);
/*
 * @addtogroup notrigger
 * @{
 *
 * @package       NoTrigger
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       2.84
 *
 */
eval('declare(strict_types=1);namespace NoTrigger {?>' . file_get_contents(__DIR__ . '/../libs/helper/SemaphoreHelper.php') . '}');
require_once __DIR__ . '/../libs/NoTriggerBase.php';

use NoTrigger\Attribute;
use NoTrigger\Property;
use NoTrigger\Status;
use NoTrigger\Timer;
use NoTrigger\Variables;

/**
 * TNoTriggerVar ist eine Klasse welche die Daten einer überwachten Variable enthält.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.84
 */
class TNoTriggerVar
{
    /**
     * IPS-ID der Variable.
     *
     * @var int
     */
    public int $VarId = 0;

    /**
     * True wenn Variable schon Alarm ausgelöst hat.
     *
     * @var bool
     */
    public bool $Alert = false;

    /**
     * Erzeugt ein neues Objekt aus TNoTriggerVar.
     *
     * @param int $VarId  IPS-ID der Variable.
     * @param int $Alert  Wert für Alert
     *
     * @return TNoTriggerVar Das erzeugte Objekt.
     */
    public function __construct(int $VarId, bool $Alert)
    {
        $this->VarId = $VarId;
        $this->Alert = $Alert;
    }
}

/**
 * TNoTriggerVarList ist eine Klasse welche die Daten aller überwachten Variablen enthält.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.84
 */
class TNoTriggerVarList
{
    /**
     * Array mit allen überwachten Variablen.
     *
     * @var TNoTriggerVar[]
     */
    public array $Items = [];

    /**
     * Liefert die Daten welche behalten werden müssen.
     */
    public function __sleep(): array
    {
        return ['Items'];
    }

    /**
     * Fügt einen Eintrag in $Items hinzu.
     *
     * @param TNoTriggerVar $NoTriggerVar Das hinzuzufügende Variablen-Objekt.
     */
    public function Add(TNoTriggerVar $NoTriggerVar): void
    {
        $this->Items[] = $NoTriggerVar;
    }

    /**
     * Löscht einen Eintrag aus $Items.
     *
     * @param int $Index Der Index des zu löschenden Items.
     */
    public function Remove(int $Index): void
    {
        unset($this->Items[$Index]);
    }

    /**
     * Liefert einen bestimmten Eintrag aus den Items.
     *
     * @param int $Index
     *
     * @return TNoTriggerVar
     */
    public function Get(int $Index): TNoTriggerVar
    {
        return $this->Items[$Index];
    }

    /**
     * Liefert den Index von dem Item mit der entsprechenden IPS-Variablen-ID.
     *
     * @param int $VarId Die zu suchende IPS-ID der Variable.
     *
     * @return false|int Index des gefundenen Eintrags.
     */
    public function IndexOfVarID(int $VarId): false|int
    {
        foreach ($this->Items as $Index => $NoTriggerVar) {
            if ($NoTriggerVar->VarId == $VarId) {
                return $Index;
            }
        }
        return false;
    }
}

/**
 * NoTrigger Klasse für die die Überwachung von mehreren Variablen auf fehlende Änderung/Aktualisierung.
 * Erweitert NoTriggerBase.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.84
 *
 * @property int $Alerts Anzahl der Alarme
 * @property int $ActiveVarID IPS-ID der Variable, welche aktuell den Timer steuert
 * @property TNoTriggerVarList $NoTriggerVarList Liste mit allen Variablen
 * @method bool lock(string $ident)
 * @method void unlock(string $ident)
 */
class NoTriggerGroup extends NoTriggerBase
{
    use \NoTrigger\Semaphore;

    /**
     * Interne Funktion des SDK. Registriert Eigenschaften und initialisiert den Laufzeitzustand.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(Property::Variables, json_encode([]));
        $this->RegisterAttributeInteger(Attribute::StartTime, 0);
        $this->Alerts = 0;
        $this->ActiveVarID = 0;
        $this->NoTriggerVarList = new TNoTriggerVarList();
    }

    /**
     * Interne Funktion des SDK. Verarbeitet Nachrichten (Kernel-Start, Variable aktualisiert oder gelöscht).
     *
     * @param int   $TimeStamp Zeitstempel der Nachricht.
     * @param int   $SenderID  ID des Senders (z. B. der überwachten Variable).
     * @param int   $Message   Nachrichten-ID (IPS_KERNELSTARTED, VM_UPDATE, VM_DELETE).
     * @param array $Data      Nachrichtendaten (bei VM_UPDATE: [Wert, geändert, alter Wert]).
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($this->IsReplicationStandby()) {
            if ($Message == IPS_KERNELSTARTED) {
                $this->UnregisterMessage(0, IPS_KERNELSTARTED);
                $this->ApplyChanges();
            }
            return;
        }
        switch ($Message) {
            case IPS_KERNELSTARTED:
                $this->GetAllTargets();
                // Die Neustart-Verzögerung wertet StartTimer für jede Variable einzeln anhand des Startzeitpunktes aus.
                $this->WriteAttributeInteger(Attribute::StartTime, $this->ReadPropertyInteger(Property::StartUp) == 0 ? 0 : time());
                if ($this->CheckConfig()) {
                    $this->StartTimer();
                }
                $this->UnregisterMessage(0, IPS_KERNELSTARTED);
                break;
            case VM_UPDATE:
                // prüfen ob in liste und auswerten wegen Ruhemeldung wenn Alarm war
                $this->lock('NoTriggerVarList');
                $TriggerVarList = $this->NoTriggerVarList;
                $Index = $TriggerVarList->IndexOfVarID($SenderID);
                if ($Index === false) {
                    $this->unlock('NoTriggerVarList');
                    return;
                }
                $NoTriggerVar = $TriggerVarList->Get($Index);
                if ($NoTriggerVar->Alert && (($Data[1] === true) || ($this->ReadPropertyInteger(Property::CheckMode) == 0))) {
                    $TriggerVarList->Items[$Index]->Alert = false;
                    $this->NoTriggerVarList = $TriggerVarList;
                    $this->Alerts--;
                    if ($this->Alerts == 0) { //war letzter Alarm dann ruhe senden und status setzen
                        $this->SetStateVar(false);
                        $this->DoAction($NoTriggerVar->VarId, false, true);
                    } else { // noch mehr in Alarm, also kein state setzen und...
                        if ($this->ReadPropertyBoolean(Property::MultipleAlert)) { //bei mehrfach auch ruhe sende
                            $this->DoAction($NoTriggerVar->VarId, false, true);
                        }
                    }
                }
                $this->unlock('NoTriggerVarList');
                // Var das die aktive Var für den Timer ? Dann Timer neu berechnen
                $ActiveVarID = $this->ActiveVarID;
                if ((($SenderID == $ActiveVarID) || ($ActiveVarID == 0)) && (($Data[1] === true) || ($this->ReadPropertyInteger(Property::CheckMode) == 0))) { //Update von Var welche gerade den Timer steuert
                    $this->StartTimer();         // neue Var für timer festlegen und timer starten
                }
                break;
            case VM_DELETE:
                $this->UnregisterVariableWatch($SenderID);
                // prüfen ob in liste und auswerten wegen Ruhemeldung wenn Alarm war
                $this->lock('NoTriggerVarList');
                $TriggerVarList = $this->NoTriggerVarList;
                $Index = $TriggerVarList->IndexOfVarID($SenderID);
                if ($Index === false) {
                    $this->unlock('NoTriggerVarList');
                    return;
                }
                $NoTriggerVar = $TriggerVarList->Get($Index);

                //und jetzt gleich prüfen ob vorher alarm und merken
                if ($NoTriggerVar->Alert) {
                    $this->Alerts--;
                    if ($this->Alerts == 0) { //war letzter Alarm dann ruhe senden uns status setzen
                        $this->SetStateVar(false);
                        $this->DoAction($NoTriggerVar->VarId, false, true);
                    } else { // noch mehr in Alarm, also kein state setzen und...
                        if ($this->ReadPropertyBoolean(Property::MultipleAlert)) { //bei mehrfach auch ruhe sende
                            $this->DoAction($NoTriggerVar->VarId, false, true);
                        }
                    }
                }
                $TriggerVarList->Remove($Index);
                $this->NoTriggerVarList = $TriggerVarList;
                $this->unlock('NoTriggerVarList');
                if (count($TriggerVarList->Items) == 0) {
                    $this->ActiveVarID = 0;
                    $this->SetStatus(Status::NoVariable);
                    $this->StopTimer();
                    return;
                }
                $ActiveVarID = $this->ActiveVarID;
                if (($SenderID == $ActiveVarID) || ($ActiveVarID == 0)) {
                    $this->StartTimer();         // neue Var für timer festlegen und timer starten
                }
                break;
        }
    }

    /**
     * Interne Funktion des SDK. Wendet die Konfiguration an, prüft sie und startet den Timer.
     */
    public function ApplyChanges(): void
    {
        $this->RegisterMessage($this->InstanceID, OM_CHILDADDED);
        $this->RegisterMessage($this->InstanceID, OM_CHILDREMOVED);
        parent::ApplyChanges();

        $this->MaintainVariable(Variables::State, 'STATE', VARIABLETYPE_BOOLEAN, '~Alert', 0, $this->ReadPropertyBoolean(Property::HasState));
        if (IPS_GetKernelRunlevel() != KR_READY) {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            return;
        }
        if ($this->ReadPropertyBoolean(Property::Active) && $this->IsReplicationStandby()) {
            // Der Master überwacht. Nur mit diesem Status ruft Symcon beim Hochstufen ApplyChanges auf.
            $this->StopTimer();
            $this->SetStatus(Status::Standby);
            return;
        }
        $this->GetAllTargets();
        if ($this->CheckConfig()) {
            $this->StartTimer();
        } else {
            $this->StopTimer();
        }
    }

    /**
     * Wird vom Timer aufgerufen (Intervallzeit abgelaufen): Löst den Alarm aus.
     * Ist öffentlich, weil der Timer die Funktion über das Modulpräfix aufruft, und nicht für Anwender gedacht.
     */
    public function TimerFire(): void
    {
        $this->StopTimer();
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        if ($this->ActiveVarID == 0) {
            // Keine Variable steuert den Timer: Es gibt keine auslösende Variable, daher alle Variablen regulär auswerten.
            $this->StartTimer();
            return;
        }
        if ($this->Alerts == 0) {
            $this->SetStateVar(true);
            $this->DoAction($this->ActiveVarID, true, false);
        } else {
            if ($this->ReadPropertyBoolean(Property::MultipleAlert)) {
                $this->DoAction($this->ActiveVarID, true, false);
            }
        }
        $this->lock('NoTriggerVarList');
        $this->Alerts++;
        $TriggerVarList = $this->NoTriggerVarList;
        foreach ($TriggerVarList->Items as $i => $IPSVars) {
            if ($IPSVars->VarId == $this->ActiveVarID) {
                $TriggerVarList->Items[$i]->Alert = true;
            }
        }
        $this->NoTriggerVarList = $TriggerVarList;
        $this->unlock('NoTriggerVarList');
        $this->StartTimer();
    }

    //################# PRIVATE

    /**
     * Prüft die Konfiguration.
     *
     * @return bool True bei OK
     */
    private function CheckConfig(): bool
    {
        $Result = true;
        if ($this->ReadPropertyBoolean(Property::Active)) {
            if ($this->ReadPropertyInteger(Property::Timer) < 1) {
                $this->SetStatus(Status::TimerTooSmall); //Error Timer is Zero
                $Result = false;
            }
            if (count($this->NoTriggerVarList->Items) == 0) {
                $this->SetStatus(Status::NoVariable); // kein Variablen in der Liste
                $Result = false;
            } else {
                if ($this->ReadPropertyBoolean(Property::HasState)) {
                    if ($this->NoTriggerVarList->IndexOfVarID($this->FindIDForIdent(Variables::State)) !== false) {
                        $this->SetStatus(Status::VariableIsSelf); //State ist in der Liste
                        $Result = false;
                    }
                }
            }
            if ($Result) {
                $this->SetStatus(IS_ACTIVE);
            }
        } else {
            $Result = false;
            $this->SetStatus(IS_INACTIVE);
        }
        return $Result;
    }

    /**
     * Wertet alle Variablen aus, löst fällige Alarme aus und startet den Timer bis zum nächsten Alarm.
     * Die Neustart-Verzögerung gilt je Variable, solange ihr letztes Lebenszeichen vor dem Start von Symcon liegt:
     * Bei 'Intervallzeit' zählt der Startzeitpunkt als Lebenszeichen, bei 'bis Aktualisierung' wird sie noch nicht überwacht.
     */
    private function StartTimer(): void
    {
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $this->ActiveVarID = 0;
        $StartUp = $this->ReadPropertyInteger(Property::StartUp);
        $StartTime = $this->ReadAttributeInteger(Attribute::StartTime);
        $Waiting = false; // mindestens eine Variable wartet noch auf ihr erstes Lebenszeichen nach dem Start
        $NowTime = time();
        $LastTime = $NowTime + 98765; //init wert damit lasttime immer größer als aktuelle zeit
        $this->lock('NoTriggerVarList');
        $TriggerVarList = $this->NoTriggerVarList;
        foreach ($TriggerVarList->Items as $i => $IPSVars) {
            if (!IPS_VariableExists($IPSVars->VarId)) {
                continue;
            }
            if ($IPSVars->Alert === true) {
                continue;
            }
            $TestTime = $this->GetLastTriggerTime($IPSVars->VarId);
            if ($TestTime < $StartTime) {
                if ($StartUp == 2) {
                    $Waiting = true;
                    continue;
                }
                if ($StartUp == 1) {
                    $TestTime = $StartTime;
                }
            }

            if (($TestTime + $this->ReadPropertyInteger(Property::Timer)) <= $NowTime) { //alarm da in vergangenheit
                $TriggerVarList->Items[$i]->Alert = true;

                if ($this->Alerts == 0) {
                    $this->SetStateVar(true);
                    $this->DoAction($IPSVars->VarId, true, false);
                } else {
                    if ($this->ReadPropertyBoolean(Property::MultipleAlert)) {
                        $this->DoAction($IPSVars->VarId, true, false);
                    }
                }
                $this->Alerts++;
            } else {
                if ($TestTime < $LastTime) {
                    $LastTime = $TestTime;
                    $this->ActiveVarID = $IPSVars->VarId;
                }
            }
        }
        $this->NoTriggerVarList = $TriggerVarList;
        $this->unlock('NoTriggerVarList');
        if ($this->Alerts == 0) {
            // STATE kann noch von einem Alarm vor dem Neustart gesetzt sein, die Alarmliste ist dann aber leer.
            $StateID = $this->ReadPropertyBoolean(Property::HasState) ? $this->FindIDForIdent(Variables::State) : 0;
            if (IPS_VariableExists($StateID) && GetValueBoolean($StateID)) {
                $this->SetStateVar(false);
            }
        }
        if ($this->ActiveVarID == 0) {
            if (!$Waiting) {
                $this->LogMessage($this->Translate('All alarms have fired. Monitoring paused.'), KL_NOTIFY);
            }
            $this->StopTimer();
        } else {
            $TargetTime = $LastTime + $this->ReadPropertyInteger(Property::Timer);
            $DiffTime = $TargetTime - $NowTime;
            $this->SetTimerInterval(Timer::NoTrigger, $DiffTime * 1000);
        }
    }

    /**
     * Stopt den Timer.
     */
    private function StopTimer(): void
    {
        $this->SetTimerInterval(Timer::NoTrigger, 0);
    }

    /**
     * Liest alle zu Überwachenden Variablen ein.
     */
    private function GetAllTargets(): void
    {
        $this->lock('NoTriggerVarList');
        $OldTriggerVarList = $this->NoTriggerVarList;
        foreach ($OldTriggerVarList->Items as $IPSVar) {
            $this->UnregisterVariableWatch($IPSVar->VarId);
        }
        $this->unlock('NoTriggerVarList');
        if (!$this->ReadPropertyBoolean(Property::Active)) {
            // Überwachung beendet: Liste und Alarmzähler zurücksetzen, sonst bliebe ein offener Alarm für immer bestehen.
            // Es wird nur die Statusvariable zurückgesetzt, aber keine Ruhemeldung (Aktionen) gesendet.
            $this->lock('NoTriggerVarList');
            $this->NoTriggerVarList = new TNoTriggerVarList();
            $this->unlock('NoTriggerVarList');
            if ($this->Alerts > 0) {
                $this->SetStateVar(false);
            }
            $this->Alerts = 0;
            $this->ActiveVarID = 0;
            return;
        }
        $this->lock('NoTriggerVarList');
        $NewVariables = json_decode($this->ReadPropertyString(Property::Variables), true);
        $NewTriggerVarList = new TNoTriggerVarList();
        foreach ($NewVariables as $NewVariable) {
            if (!IPS_ObjectExists($NewVariable['VariableID'])) {
                continue; // Variable wurde gelöscht, bleibt aber in der Konfiguration erhalten.
            }
            $Objekt = IPS_GetObject($NewVariable['VariableID']);
            if ($Objekt['ObjectType'] != OBJECTTYPE_VARIABLE) {
                continue;
            }
            $NewAlertState = false;
            //in der alten Liste prüfen ob hier noch ein Alarm war.
            $OldVariableIndex = $OldTriggerVarList->IndexOfVarID($NewVariable['VariableID']);
            if ($OldVariableIndex !== false) {
                $this->SendDebug('keepState (' . $OldVariableIndex . ')', $NewVariable['VariableID'], 0);
                $NewAlertState = $OldTriggerVarList->Get($OldVariableIndex)->Alert;
                $OldTriggerVarList->Remove($OldVariableIndex);
            }
            //zur Liste hinzufügen und Register auf Variable
            $NewTriggerVar = new TNoTriggerVar($NewVariable['VariableID'], $NewAlertState);
            $NewTriggerVarList->Add($NewTriggerVar);
            $this->RegisterVariableWatch($NewVariable['VariableID']);
        }
        $this->NoTriggerVarList = $NewTriggerVarList;
        $this->unlock('NoTriggerVarList');
        $this->SendDebug('removeStates', $OldTriggerVarList->Items, 0);
        foreach ($OldTriggerVarList->Items as $OldTriggerVar) {
            if ($OldTriggerVar->Alert) {
                $this->Alerts--;
                if ($this->Alerts == 0) { //war letzter Alarm dann ruhe senden uns status setzen
                    $this->SetStateVar(false);
                    $this->DoAction($OldTriggerVar->VarId, false, true);
                } else { // noch mehr in Alarm, also kein state setzen und...
                    if ($this->ReadPropertyBoolean(Property::MultipleAlert)) { //bei mehrfach auch ruhe sende
                        $this->DoAction($OldTriggerVar->VarId, false, true);
                    }
                }
            }
        }
    }
}

/* @} */

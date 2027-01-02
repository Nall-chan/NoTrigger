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

require_once __DIR__ . '/../libs/NoTriggerBase.php';

use NoTrigger\Property;
use NoTrigger\Status;
use NoTrigger\Timer;
use NoTrigger\Variables;

/**
 * NoTrigger Klasse für die die Überwachung einer Variable auf fehlende Änderung/Aktualisierung.
 * Erweitert NoTriggerBase.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.84
 *
 * @property bool $State Letzter Zustand
 * @property int $VarId ID der überwachten Variable
 */
class NoTriggerSingle extends NoTriggerBase
{
    /**
     * Interne Funktion des SDK. Registriert Eigenschaften und initialisiert den Laufzeitzustand.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(Property::VarID, 1);
        $this->State = false;
        $this->VarId = 0;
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
                switch ($this->ReadPropertyInteger(Property::StartUp)) {
                    case 0:
                        if ($this->CheckConfig()) {
                            $this->StartTimer();
                        }
                        break;
                    case 1:
                        if ($this->CheckConfig()) {
                            $this->SetTimerInterval(Timer::NoTrigger, $this->ReadPropertyInteger(Property::Timer) * 1000);
                        }
                        break;
                    case 2: // bis Aktualisierung: Überwachung registrieren, der Timer startet erst mit der nächsten Aktualisierung
                        $this->CheckConfig();
                        break;
                }
                $this->UnregisterMessage(0, IPS_KERNELSTARTED);
                break;
            case VM_UPDATE:
                if ($SenderID != $this->ReadPropertyInteger(Property::VarID)) {
                    break;
                }
                if ($this->ReadPropertyInteger(Property::CheckMode) == 1) {
                    if ($Data[1] === true) {
                        $this->StartTimer();
                    }
                } else {
                    $this->StartTimer();
                }
                break;
            case VM_DELETE:
                if ($SenderID != $this->ReadPropertyInteger(Property::VarID)) {
                    break;
                }
                // Die Konfiguration gehört dem Nutzer und bleibt unverändert, die Instanz geht in den Fehlerstatus.
                $this->UnregisterVariableWatch($SenderID);
                $this->VarId = 0;
                $this->StopTimer();
                $this->SetStatus(Status::VariableNotExists);
                break;
        }
    }

    /**
     * Interne Funktion des SDK. Wendet die Konfiguration an, prüft sie und startet den Timer.
     */
    public function ApplyChanges(): void
    {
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
        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->FireAlarm();
        }
    }

    //################# PRIVATE
    /**
     * Prüft die Konfiguration.
     *
     * @return bool True bei OK
     */
    private function CheckConfig(): bool
    {
        $this->UnregisterVariableWatch($this->VarId);
        $this->VarId = 0;
        $temp = true;
        if ($this->ReadPropertyBoolean(Property::Active) == true) {
            if ($this->ReadPropertyInteger(Property::Timer) < 1) {
                $this->SetStatus(Status::TimerTooSmall); //Error Timer is Zero
                $temp = false;
            }
            $VarID = $this->ReadPropertyInteger(Property::VarID);
            if ($VarID == 0) {
                $this->SetStatus(Status::NoVariable); //VarID is Zero
                $temp = false;
            } elseif (!IPS_VariableExists($VarID)) {
                $this->SetStatus(Status::VariableNotExists); //Variable existiert nicht (mehr)
                $temp = false;
            }
            if ($this->ReadPropertyBoolean(Property::HasState)) {
                if ($VarID == $this->FindIDForIdent(Variables::State)) {
                    $this->SetStatus(Status::VariableIsSelf); //VarID is Self
                    $temp = false;
                }
            }
            if ($temp) {
                $this->SetStatus(IS_ACTIVE);
                $this->RegisterVariableWatch($VarID);
                $this->VarId = $VarID;
            }
        } else {
            $this->SetStatus(IS_INACTIVE);
            $temp = false;
        }
        return $temp;
    }

    /**
     * Startet den Timer bis zum Alarm.
     */
    private function StartTimer(): void
    {
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }

        $NowTime = time();
        if (!IPS_VariableExists($this->ReadPropertyInteger(Property::VarID))) {
            // Konfiguration nicht verändern, Fehlerstatus setzen.
            $this->StopTimer();
            $this->SetStatus(Status::VariableNotExists);
            return;
        }
        $LastTime = $this->GetLastTriggerTime($this->ReadPropertyInteger(Property::VarID));
        $TargetTime = $LastTime + $this->ReadPropertyInteger(Property::Timer);
        $DiffTime = $TargetTime - $NowTime;
        if ($TargetTime <= $NowTime) {
            $this->FireAlarm();
        } else {
            $this->SetStateVar(false);
            if ($this->State) {
                $this->DoAction($this->ReadPropertyInteger(Property::VarID), false, $this->State);
                $this->State = false;
            }

            $this->SetTimerInterval(Timer::NoTrigger, $DiffTime * 1000);
        }
    }

    /**
     * Löst den Alarm aus (Statusvariable, Aktionen) und stellt den Timer für den nächsten Alarm ein.
     */
    private function FireAlarm(): void
    {
        $this->SetStateVar(true);
        $this->DoAction($this->ReadPropertyInteger(Property::VarID), true, $this->State);
        $this->State = true;
        if ($this->ReadPropertyBoolean(Property::MultipleAlert) == false) {
            $this->StopTimer();  // kein Mehrfachalarm -> Timer aus
        } else {
            // neuer Timer mit max. Zeit, ohne now zu berücksichtigen.
            $this->SetTimerInterval(Timer::NoTrigger, $this->ReadPropertyInteger(Property::Timer) * 1000);
        }
    }

    /**
     * Stopt den Timer.
     */
    private function StopTimer(): void
    {
        $this->SetTimerInterval(Timer::NoTrigger, 0);
    }
}

/* @} */

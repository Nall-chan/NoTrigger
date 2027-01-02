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

require_once __DIR__ . '/NoTriggerConstants.php';

use NoTrigger\Ident;
use NoTrigger\Property;
use NoTrigger\Timer;
use NoTrigger\Variables;

eval('declare(strict_types=1);namespace NoTrigger {?>' . file_get_contents(__DIR__ . '/helper/VariableHelper.php') . '}');
eval('declare(strict_types=1);namespace NoTrigger {?>' . file_get_contents(__DIR__ . '/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace NoTrigger {?>' . file_get_contents(__DIR__ . '/helper/DebugHelper.php') . '}');
eval('declare(strict_types=1);namespace NoTrigger {?>' . file_get_contents(__DIR__ . '/helper/ReplicationHelper.php') . '}');

/**
 * NoTrigger Basis-Klasse für die die Überwachung von Variablen auf fehlende Änderung/Aktualisierung.
 * Erweitert IPSModule.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.84
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 * @method int FindIDForIdent(string $Ident)
 */
class NoTriggerBase extends IPSModuleStrict
{
    use \NoTrigger\VariableHelper;
    use \NoTrigger\BufferHelper;
    use \NoTrigger\DebugHelper;
    use \NoTrigger\ReplicationStandby;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean(Property::Active, false);
        $this->RegisterPropertyBoolean(Property::MultipleAlert, false);
        $this->RegisterPropertyInteger(Property::Timer, 0);
        $this->RegisterPropertyBoolean(Property::HasState, true);
        $this->RegisterPropertyInteger(Property::StartUp, 0);
        $this->RegisterPropertyInteger(Property::CheckMode, 0);
        $this->RegisterPropertyString(Property::Actions, json_encode([]));

        $this->RegisterTimer(Timer::NoTrigger, 0, 'NT_TimerFire($_IPS["TARGET"]); ');
    }

    /**
     * Interne Funktion des SDK. Führt die Aktionen aus.
     *
     * @param string $Ident Ident der Aktion.
     * @param mixed  $Value Serialisierte Alarmdaten bei 'RunActions'.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case Ident::RunActions:
                $AlarmData = unserialize($Value, ['allowed_classes' => false]);
                if (!is_array($AlarmData)) {
                    echo $this->Translate('Invalid data.') . PHP_EOL;
                    return;
                }
                $this->RunActions($AlarmData);
                return;
        }
        echo $this->Translate('Invalid Ident.') . PHP_EOL;
    }

    /**
     * Interne Funktion des SDK. Überführt alte Konfigurationen.
     *
     * @param string $JSONData Alte Konfiguration als JSON.
     *
     * @return string Neue Konfiguration als JSON.
     */
    public function Migrate(string $JSONData): string
    {
        $Data = json_decode($JSONData);
        if (property_exists($Data->configuration, Property::ScriptID)) {
            $ScriptID = $Data->configuration->ScriptID;
            if (IPS_ScriptExists($ScriptID)) {
                $Action = [
                    'event'    => -1,
                    'condition'=> '[]',
                    'action'   => json_encode(
                        [
                            'actionID'  => '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}',
                            'parameters'=> [
                                'TARGET'     => $ScriptID,
                                'ENVIRONMENT'=> 'default',
                                'PARENT'     => 0
                            ]
                        ]
                    )
                ];
                $Data->configuration->Actions = json_encode([$Action]);
                $this->SendDebug('Migrate Action', $Action, 0);
                $this->LogMessage('Migrated Action:' . json_encode($Action), KL_MESSAGE);
            }
        }
        $Actions = [];
        if (property_exists($Data->configuration, Property::Actions)) {
            $Actions = json_decode($Data->configuration->Actions, true) ?? [];
        }
        foreach ($Actions as &$Action) {
            $Action['condition'] = $Action['condition'] ?? '[]';
        }
        unset($Action);
        $Data->configuration->Actions = json_encode($Actions);
        return json_encode($Data);
    }

    /**
     * Setzt die Status-Variable.
     *
     * @param bool $NewState Der neue Wert der Statusvariable
     */
    protected function SetStateVar(bool $NewState): void
    {
        if ($this->ReadPropertyBoolean(Property::HasState)) {
            if (!IPS_VariableExists($this->FindIDForIdent(Variables::State))) {
                $this->MaintainVariable(Variables::State, 'STATE', VARIABLETYPE_BOOLEAN, '~Alert', 0, true);
            }
            $this->SetValue(Variables::State, $NewState);
        }
    }

    /**
     * Desregistriert eine Überwachung einer Variable.
     *
     * @param int $VarId IPS-ID der Variable.
     */
    protected function UnregisterVariableWatch($VarId): void
    {
        if ($VarId == 0) {
            return;
        }

        $this->SendDebug('UnregisterVM', $VarId, 0);
        $this->UnregisterMessage($VarId, VM_DELETE);
        $this->UnregisterMessage($VarId, VM_UPDATE);
        $this->UnregisterReference($VarId);
    }

    /**
     * Registriert eine Überwachung einer Variable.
     *
     * @param int $VarId IPS-ID der Variable.
     */
    protected function RegisterVariableWatch(int $VarId): void
    {
        if ($VarId == 0) {
            return;
        }
        $this->SendDebug('RegisterVM', $VarId, 0);
        $this->RegisterMessage($VarId, VM_DELETE);
        $this->RegisterMessage($VarId, VM_UPDATE);
        $this->RegisterReference($VarId);
    }

    /**
     * Liefert den Zeitpunkt des letzten Lebenszeichens einer Variable passend zum Prüfmodus:
     * im Prüfmodus 'Auf Änderung' die letzte Wertänderung, sonst die letzte Aktualisierung.
     * Eine nie geänderte bzw. nie aktualisierte Variable liefert 0.
     *
     * @param int $VariableID IPS-ID der Variable.
     *
     * @return int Unix-Zeitstempel.
     */
    protected function GetLastTriggerTime(int $VariableID): int
    {
        $Variable = IPS_GetVariable($VariableID);
        return $Variable[$this->ReadPropertyInteger(Property::CheckMode) == 1 ? 'VariableChanged' : 'VariableUpdated'];
    }

    /**
     * Startet die Aktionen asynchron über ein Skript (RequestAction 'RunActions').
     *
     * @param int  $IPSVarID  ID der auslösenden Variable.
     * @param bool $NewState  Neuer Zustand (true = Alarm, false = Ruhe).
     * @param bool $OldState  Vorheriger Zustand.
     */
    protected function DoAction(int $IPSVarID, bool $NewState, bool $OldState): void
    {
        if ($this->IsReplicationStandby()) {
            return;
        }
        $AlarmData['VALUE'] = $NewState;
        $AlarmData['OLDVALUE'] = $OldState;
        $AlarmData['VARIABLE'] = $IPSVarID;
        $AlarmData['SENDER'] = 'NoTrigger';
        $AlarmData['PARENT'] = $this->InstanceID;
        $AlarmData['EVENT'] = $this->InstanceID;
        $this->SendDebug('DoAction', $AlarmData, 0);
        IPS_RunScriptText('IPS_RequestAction(' . $this->InstanceID . ',' . var_export(Ident::RunActions, true) . ',' . var_export(serialize($AlarmData), true) . ');');
    }

    /**
     * Führt die konfigurierten Aktionen aus, welche zum Ereignis und zur Bedingung passen.
     * Parameter der Aktion überschreiben dabei die Alarmdaten.
     *
     * @param array $AlarmData Alarmdaten (VALUE, OLDVALUE, VARIABLE, SENDER, PARENT, EVENT).
     */
    protected function RunActions(array $AlarmData): void
    {
        $Actions = json_decode($this->ReadPropertyString(Property::Actions), true);
        if (count($Actions) == 0) {
            return;
        }
        $RunActions = array_filter($Actions, function ($Action) use ($AlarmData)
        {
            if (!IPS_IsConditionPassing($Action['condition'])) {
                $this->SendDebug('Condition', 'Condition is blocking', 0);
                return false;
            }
            if ($Action['event'] == -1) {
                return true;
            }
            return (bool) $Action['event'] === $AlarmData['VALUE'];
        });
        $this->SendDebug('RunActions', $RunActions, 0);
        if (count($RunActions)) {
            $this->SendDebug('RunActions', $AlarmData, 0);
        }
        foreach ($RunActions as $Action) {
            $ActionData = json_decode($Action['action'], true);
            $ActionData['parameters'] = array_merge($AlarmData, $ActionData['parameters']);
            //$this->SendDebug('ActionData', $ActionData, 0);
            IPS_RunAction($ActionData['actionID'], $ActionData['parameters']);
        }
    }
}

/* @} */

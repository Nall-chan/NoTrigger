<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Funktionstests der Module mit den Symcon-Stubs.
 */
class FunctionTest extends TestCase
{
    private const SingleGUID = '{BACCE313-C8F2-4189-B128-74A6888DAD21}';
    private const GroupGUID = '{28198BA1-3563-4C85-81AE-8176B53589B8}';

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        parent::setUp();
    }

    /**
     * Single: Wird die überwachte Variable gelöscht, geht die Instanz in den Fehlerstatus
     * und die Konfiguration bleibt unverändert.
     */
    public function testSingleDeletedVariableSetsErrorStatus(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $InstanceID = IPS_CreateInstance(self::SingleGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 60);
        IPS_SetProperty($InstanceID, 'VarID', $VarID);
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_ACTIVE, IPS_GetInstance($InstanceID)['InstanceStatus']);

        IPS_DeleteVariable($VarID);
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_EBASE + 5, IPS_GetInstance($InstanceID)['InstanceStatus']);
        $this->assertSame($VarID, IPS_GetProperty($InstanceID, 'VarID'));
    }

    /**
     * Single: Variable ID 0 ist ein eigener Fehlerstatus.
     */
    public function testSingleNoVariable(): void
    {
        $InstanceID = IPS_CreateInstance(self::SingleGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 60);
        IPS_SetProperty($InstanceID, 'VarID', 0);
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_EBASE + 3, IPS_GetInstance($InstanceID)['InstanceStatus']);
    }

    /**
     * Group: Steht die eigene Statusvariable als erster Eintrag in der Liste, muss der Fehler erkannt werden.
     */
    public function testGroupStateVariableAtIndexZero(): void
    {
        $InstanceID = IPS_CreateInstance(self::GroupGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 60);
        IPS_SetProperty($InstanceID, 'HasState', true);
        IPS_ApplyChanges($InstanceID);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);
        $this->assertGreaterThan(0, $StateID);

        IPS_SetProperty($InstanceID, 'Variables', json_encode([['VariableID' => $StateID]]));
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_EBASE + 4, IPS_GetInstance($InstanceID)['InstanceStatus']);
    }

    /**
     * Group: Eine gelöschte Variable bleibt in der Konfiguration und führt nur ohne gültige Variable zum Fehler.
     */
    public function testGroupDeletedVariableStaysInConfiguration(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Variables = json_encode([['VariableID' => $VarID]]);
        $InstanceID = IPS_CreateInstance(self::GroupGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 60);
        IPS_SetProperty($InstanceID, 'Variables', $Variables);
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_ACTIVE, IPS_GetInstance($InstanceID)['InstanceStatus']);

        IPS_DeleteVariable($VarID);
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_EBASE + 3, IPS_GetInstance($InstanceID)['InstanceStatus']);
        $this->assertSame($Variables, IPS_GetProperty($InstanceID, 'Variables'));
    }

    /**
     * Group: Beim Deaktivieren wird ein offener Alarm zurückgesetzt.
     */
    public function testGroupDeactivateResetsAlert(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $InstanceID = IPS_CreateInstance(self::GroupGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 1);
        IPS_SetProperty($InstanceID, 'Variables', json_encode([['VariableID' => $VarID]]));
        IPS_ApplyChanges($InstanceID);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);

        // Die Variable wurde nie aktualisiert, der Alarm ist beim Start sofort offen.
        $this->assertTrue(GetValueBoolean($StateID));

        IPS_SetProperty($InstanceID, 'Active', false);
        IPS_ApplyChanges($InstanceID);
        $this->assertSame(IS_INACTIVE, IPS_GetInstance($InstanceID)['InstanceStatus']);
        $this->assertFalse(GetValueBoolean($StateID));
    }

    /**
     * Single, Prüfmodus 'Auf Änderung': Eine Aktualisierung ohne Wertänderung zählt bei ApplyChanges nicht als Lebenszeichen.
     */
    public function testSingleCheckModeChangeIgnoresUpdateWithoutChange(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarID, 1000, 10);
        $InstanceID = $this->createSingle($VarID, 1);
        $this->assertTrue(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
        $this->assertSame([[true, $VarID]], $this->getActions($InstanceID));
        $this->assertSame(0, $this->getTimerInterval($InstanceID));
    }

    /**
     * Single, Prüfmodus 'Auf Änderung': Liegt die letzte Änderung in der Intervallzeit, läuft der Timer ab der Änderung.
     */
    public function testSingleCheckModeChangeTimerFromLastChange(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarID, 100, 10);
        $InstanceID = $this->createSingle($VarID, 1);
        $this->assertFalse(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
        $this->assertSame([], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(200000, $this->getTimerInterval($InstanceID), 2000);
    }

    /**
     * Single, Prüfmodus 'Auf Aktualisierung': Verhalten bleibt unverändert, die letzte Aktualisierung zählt.
     */
    public function testSingleCheckModeUpdateUnchanged(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarID, 1000, 10);
        $InstanceID = $this->createSingle($VarID, 0);
        $this->assertFalse(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
        $this->assertSame([], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(290000, $this->getTimerInterval($InstanceID), 2000);
    }

    /**
     * Single, Prüfmodus 'Auf Änderung': Ein Alarm bleibt bei einer Aktualisierung ohne Änderung bestehen,
     * auch wenn danach die Konfiguration übernommen wird. Erst eine Änderung sendet die Ruhemeldung.
     */
    public function testSingleCheckModeChangeAlarmStaysUntilChange(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarID, 1000, 1000);
        $InstanceID = $this->createSingle($VarID, 1);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);
        $this->assertTrue(GetValueBoolean($StateID));

        // Aktualisierung ohne Änderung
        SetValue($VarID, 0);
        $Interface->MessageSink(time(), $VarID, VM_UPDATE, [0, false, 0]);
        $this->assertTrue(GetValueBoolean($StateID));
        IPS_ApplyChanges($InstanceID);
        $this->assertTrue(GetValueBoolean($StateID));
        foreach ($this->getActions($InstanceID) as $Action) {
            $this->assertTrue($Action[0], 'Es darf keine Ruhemeldung gesendet werden.');
        }

        // Aktualisierung mit Änderung
        SetValue($VarID, 5);
        $Interface->MessageSink(time(), $VarID, VM_UPDATE, [5, true, 0]);
        $this->assertFalse(GetValueBoolean($StateID));
        $Actions = $this->getActions($InstanceID);
        $this->assertSame([false, $VarID], end($Actions));
        $this->assertEqualsWithDelta(300000, $this->getTimerInterval($InstanceID), 2000);
    }

    /**
     * Group, Prüfmodus 'Auf Änderung': Variable A ist nur aktualisiert und geht in Alarm, der Timer läuft auf B.
     * Ändert sich B erneut, bleibt A im Alarm. Erst eine Änderung von A sendet die Ruhemeldung.
     */
    public function testGroupCheckModeChangeIgnoresUpdateWithoutChange(): void
    {
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $VarB = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarA, 1000, 10);
        $this->setVariableTimes($VarB, 10, 10);
        $InstanceID = $this->createGroup([$VarA, $VarB], 1, false);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);
        $this->assertTrue(GetValueBoolean($StateID));
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(290000, $this->getTimerInterval($InstanceID), 2000);

        // B ändert sich erneut: Timer wird neu berechnet, A bleibt im Alarm
        SetValue($VarB, 7);
        $Interface->MessageSink(time(), $VarB, VM_UPDATE, [7, true, 0]);
        $this->assertTrue(GetValueBoolean($StateID));
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(300000, $this->getTimerInterval($InstanceID), 2000);

        // A wird ohne Änderung aktualisiert: Alarm bleibt
        SetValue($VarA, 0);
        $Interface->MessageSink(time(), $VarA, VM_UPDATE, [0, false, 0]);
        $this->assertTrue(GetValueBoolean($StateID));
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));

        // A ändert sich: Ruhemeldung
        SetValue($VarA, 3);
        $Interface->MessageSink(time(), $VarA, VM_UPDATE, [3, true, 0]);
        $this->assertFalse(GetValueBoolean($StateID));
        $this->assertSame([[true, $VarA], [false, $VarA]], $this->getActions($InstanceID));
    }

    /**
     * Group, Prüfmodus 'Auf Änderung' mit Mehrfachauslösung: Je unveränderter Variable ein Alarm.
     */
    public function testGroupCheckModeChangeMultipleAlert(): void
    {
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $VarB = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarA, 1000, 10);
        $this->setVariableTimes($VarB, 1000, 10);
        $InstanceID = $this->createGroup([$VarA, $VarB], 1, true);
        $this->assertTrue(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
        $this->assertSame([[true, $VarA], [true, $VarB]], $this->getActions($InstanceID));
        $this->assertSame(0, $this->getTimerInterval($InstanceID));
    }

    /**
     * Group, Prüfmodus 'Auf Aktualisierung': Verhalten bleibt unverändert, die letzte Aktualisierung zählt.
     */
    public function testGroupCheckModeUpdateUnchanged(): void
    {
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarA, 1000, 10);
        $InstanceID = $this->createGroup([$VarA], 0, false);
        $this->assertFalse(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
        $this->assertSame([], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(290000, $this->getTimerInterval($InstanceID), 2000);
    }

    /**
     * Group, Neustart-Verzögerung 'Intervallzeit': Läuft die Verzögerung ohne Aktualisierung ab, gibt es keinen Alarm
     * ohne Variable und der Alarmzähler stimmt, sodass STATE nach den Ruhemeldungen wieder false wird.
     */
    public function testGroupStartUpIntervalCountsAlertsCorrectly(): void
    {
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $VarB = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarA, 10, 10);
        $this->setVariableTimes($VarB, 10, 10);
        $InstanceID = $this->createGroup([$VarA, $VarB], 0, false, 1);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);
        $this->assertFalse(GetValueBoolean($StateID));

        // Start von Symcon mit alten Zeitstempeln
        $this->setVariableTimes($VarA, 1000, 1000);
        $this->setVariableTimes($VarB, 1000, 1000);
        $Interface->MessageSink(time(), 0, IPS_KERNELSTARTED, []);
        $this->assertEqualsWithDelta(300000, $this->getTimerInterval($InstanceID), 2000);
        $this->assertFalse(GetValueBoolean($StateID));

        // Verzögerung läuft ohne Aktualisierung ab, beide Variablen sind in derselben Sekunde fällig
        $this->setStartTime($InstanceID, 300);
        $Interface->TimerFire();
        $this->assertTrue(GetValueBoolean($StateID));
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));

        SetValue($VarA, 1);
        $Interface->MessageSink(time(), $VarA, VM_UPDATE, [1, true, 0]);
        $this->assertTrue(GetValueBoolean($StateID));
        SetValue($VarB, 1);
        $Interface->MessageSink(time(), $VarB, VM_UPDATE, [1, true, 0]);
        $this->assertFalse(GetValueBoolean($StateID));
    }

    /**
     * Group, Neustart-Verzögerung 'Intervallzeit': Meldet sich A, behält B trotzdem seine volle Intervallzeit.
     */
    public function testGroupStartUpIntervalPerVariable(): void
    {
        [$InstanceID, $VarA, $VarB] = $this->startGroupWithOldVariables(1);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);

        SetValue($VarA, 1);
        $Interface->MessageSink(time(), $VarA, VM_UPDATE, [1, true, 0]);
        $this->assertFalse(GetValueBoolean($StateID));
        $this->assertSame([], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(300000, $this->getTimerInterval($InstanceID), 2000);

        // Auch das Übernehmen der Konfiguration beendet die Verzögerung nicht
        IPS_ApplyChanges($InstanceID);
        $this->assertSame([], $this->getActions($InstanceID));

        // Intervallzeit nach dem Start abgelaufen: Alarm nur für B
        $this->setStartTime($InstanceID, 301);
        IPS_ApplyChanges($InstanceID);
        $this->assertTrue(GetValueBoolean($StateID));
        $this->assertSame([[true, $VarB]], $this->getActions($InstanceID));
    }

    /**
     * Group, Neustart-Verzögerung 'bis Aktualisierung': Jede Variable wird erst nach ihrem eigenen Lebenszeichen überwacht.
     */
    public function testGroupStartUpUntilUpdatePerVariable(): void
    {
        [$InstanceID, $VarA, $VarB] = $this->startGroupWithOldVariables(2);
        $StateID = IPS_GetObjectIDByIdent('STATE', $InstanceID);
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);
        $this->assertSame(0, $this->getTimerInterval($InstanceID));

        SetValue($VarA, 1);
        $Interface->MessageSink(time(), $VarA, VM_UPDATE, [1, true, 0]);
        $this->assertFalse(GetValueBoolean($StateID));
        $this->assertSame([], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(300000, $this->getTimerInterval($InstanceID), 2000);

        // Intervallzeit abgelaufen: nur A geht in Alarm, B hat sich nie gemeldet
        $this->setStartTime($InstanceID, 600);
        $this->setVariableTimes($VarA, 300, 300);
        $Interface->TimerFire();
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));
        $this->assertSame(0, $this->getTimerInterval($InstanceID));

        // B meldet sich und wird ab jetzt überwacht
        SetValue($VarB, 1);
        $Interface->MessageSink(time(), $VarB, VM_UPDATE, [1, true, 0]);
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));
        $this->assertEqualsWithDelta(300000, $this->getTimerInterval($InstanceID), 2000);
    }

    /**
     * Group, Neustart-Verzögerung 'keine': Nach dem Start gehen alte Variablen sofort in Alarm.
     */
    public function testGroupStartUpNoneUnchanged(): void
    {
        [$InstanceID, $VarA] = $this->startGroupWithOldVariables(0);
        $this->assertTrue(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
        $this->assertSame([[true, $VarA]], $this->getActions($InstanceID));
    }

    /**
     * Group: Ein vor dem Neustart gesetztes STATE bleibt nicht stehen, wenn keine Variable im Alarm ist.
     */
    public function testGroupStateFromBeforeRestartIsReset(): void
    {
        foreach ([1, 2] as $StartUp) {
            [$InstanceID] = $this->startGroupWithOldVariables($StartUp, true);
            $this->assertFalse(GetValueBoolean(IPS_GetObjectIDByIdent('STATE', $InstanceID)));
            $this->assertSame([], $this->getActions($InstanceID));
        }
    }

    /**
     * Single: Fällt die Auswertung genau auf den Ablauf der Intervallzeit, wird der Alarm ausgelöst.
     */
    public function testSingleAlarmAtExactInterval(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarID, 300, 300);
        $InstanceID = $this->createSingle($VarID, 0);
        $this->assertSame([[true, $VarID]], $this->getActions($InstanceID));
    }

    /**
     * Ungültige Daten bei RequestAction erzeugen eine Meldung und keinen Absturz.
     */
    public function testRequestActionInvalidIdent(): void
    {
        $InstanceID = IPS_CreateInstance(self::SingleGUID);
        ob_start();
        @IPS_RequestAction($InstanceID, 'Unknown', '');
        $Output = ob_get_clean();
        $this->assertStringContainsString('Invalid Ident.', (string) $Output);
    }

    /**
     * Legt eine aktive Single-Instanz mit Intervallzeit 300 s an.
     *
     * @param int $VarID     Überwachte Variable.
     * @param int $CheckMode Prüfmodus (0 = Auf Aktualisierung, 1 = Auf Änderung).
     *
     * @return int Instanz-ID.
     */
    private function createSingle(int $VarID, int $CheckMode): int
    {
        $InstanceID = IPS_CreateInstance(self::SingleGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 300);
        IPS_SetProperty($InstanceID, 'CheckMode', $CheckMode);
        IPS_SetProperty($InstanceID, 'VarID', $VarID);
        IPS_ApplyChanges($InstanceID);
        return $InstanceID;
    }

    /**
     * Legt eine aktive Group-Instanz mit Intervallzeit 300 s an.
     *
     * @param int[] $VarIDs        Überwachte Variablen.
     * @param int   $CheckMode     Prüfmodus (0 = Auf Aktualisierung, 1 = Auf Änderung).
     * @param bool  $MultipleAlert Mehrfachauslösung.
     * @param int   $StartUp       Neustart-Verzögerung.
     *
     * @return int Instanz-ID.
     */
    private function createGroup(array $VarIDs, int $CheckMode, bool $MultipleAlert, int $StartUp = 0): int
    {
        $Variables = [];
        foreach ($VarIDs as $VarID) {
            $Variables[] = ['VariableID' => $VarID];
        }
        $InstanceID = IPS_CreateInstance(self::GroupGUID);
        IPS_SetProperty($InstanceID, 'Active', true);
        IPS_SetProperty($InstanceID, 'Timer', 300);
        IPS_SetProperty($InstanceID, 'CheckMode', $CheckMode);
        IPS_SetProperty($InstanceID, 'MultipleAlert', $MultipleAlert);
        IPS_SetProperty($InstanceID, 'StartUp', $StartUp);
        IPS_SetProperty($InstanceID, 'Variables', json_encode($Variables));
        IPS_ApplyChanges($InstanceID);
        return $InstanceID;
    }

    /**
     * Legt eine Group mit zwei Variablen an und stellt einen Start von Symcon mit alten Zeitstempeln nach.
     *
     * @param int  $StartUp  Neustart-Verzögerung.
     * @param bool $OldState Wert von STATE vor dem Start.
     *
     * @return array [Instanz-ID, Variable A, Variable B]
     */
    private function startGroupWithOldVariables(int $StartUp, bool $OldState = false): array
    {
        $VarA = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $VarB = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $this->setVariableTimes($VarA, 10, 10);
        $this->setVariableTimes($VarB, 10, 10);
        $InstanceID = $this->createGroup([$VarA, $VarB], 0, false, $StartUp);
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);
        (new ReflectionMethod($Interface, 'SetStateVar'))->invoke($Interface, $OldState);
        $this->setVariableTimes($VarA, 1000, 1000);
        $this->setVariableTimes($VarB, 1000, 1000);
        $Interface->MessageSink(time(), 0, IPS_KERNELSTARTED, []);
        return [$InstanceID, $VarA, $VarB];
    }

    /**
     * Verschiebt den gemerkten Startzeitpunkt von Symcon in die Vergangenheit.
     */
    private function setStartTime(int $InstanceID, int $SecondsAgo): void
    {
        $Interface = IPS\InstanceManager::getInstanceInterface($InstanceID);
        $Method = new ReflectionMethod($Interface, 'WriteAttributeInteger');
        $Method->invoke($Interface, 'StartTime', time() - $SecondsAgo);
    }

    /**
     * Setzt die Zeitstempel einer Variable in den Stubs.
     *
     * @param int $VarID      Variable.
     * @param int $ChangedAgo Sekunden seit der letzten Wertänderung.
     * @param int $UpdatedAgo Sekunden seit der letzten Aktualisierung.
     */
    private function setVariableTimes(int $VarID, int $ChangedAgo, int $UpdatedAgo): void
    {
        $Property = new ReflectionProperty(IPS\VariableManager::class, 'variables');
        $Variables = $Property->getValue();
        $Variables[$VarID]['VariableChanged'] = time() - $ChangedAgo;
        $Variables[$VarID]['VariableUpdated'] = time() - $UpdatedAgo;
        $Property->setValue(null, $Variables);
    }

    /**
     * Liefert das Intervall des Timers der Instanz in Millisekunden.
     */
    private function getTimerInterval(int $InstanceID): int
    {
        $Method = new ReflectionMethod(IPS\InstanceManager::getInstanceInterface($InstanceID), 'GetTimerInterval');
        return $Method->invoke(IPS\InstanceManager::getInstanceInterface($InstanceID), 'NoTrigger');
    }

    /**
     * Liefert die ausgelösten Alarm- und Ruhemeldungen der Instanz aus dem Debug.
     *
     * @return array Liste aus [VALUE, VARIABLE] in der Reihenfolge der Auslösung.
     */
    private function getActions(int $InstanceID): array
    {
        $Actions = [];
        $Value = null;
        foreach (IPS\DebugServer::getDebugMessages($InstanceID) as $Message) {
            if ($Message['Message'] == 'DoAction:VALUE') {
                $Value = ($Message['Data'] == 'TRUE');
            }
            if ($Message['Message'] == 'DoAction:VARIABLE') {
                $Actions[] = [$Value, (int) $Message['Data']];
            }
        }
        return $Actions;
    }
}

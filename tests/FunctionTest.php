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
}

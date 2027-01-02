<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Zustand der Replikation; die Test-Stubs kennen diese Funktionen nicht.
 */
class ReplicationState
{
    public static bool $Active = false;
    public static bool $Failover = false;
}

if (!function_exists('IPS_IsReplicationActive')) {
    function IPS_IsReplicationActive(): bool
    {
        return ReplicationState::$Active;
    }
    function IPS_GetReplicationMode(): int
    {
        return 1;
    }
    function IPS_IsReplicationFailoverActive(): bool
    {
        return ReplicationState::$Failover;
    }
}

/**
 * Auf dem Slave einer Replikation im StandBy wird nicht überwacht und keine Aktion ausgeführt.
 */
class ReplicationTest extends TestCase
{
    private const Standby = 106;

    protected function setUp(): void
    {
        $this->setReplication(false);
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        parent::setUp();
    }

    protected function tearDown(): void
    {
        $this->setReplication(false);
        parent::tearDown();
    }

    /** Eine überfällige Variable löst im StandBy nichts aus, auch nicht beim Start des Slaves; nach dem Hochstufen wird überwacht. */
    public function testStandbyPromoteDemote(): void
    {
        foreach (['{BACCE313-C8F2-4189-B128-74A6888DAD21}', '{28198BA1-3563-4C85-81AE-8176B53589B8}'] as $GUID) {
            $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER); // nie aktualisiert, also überfällig
            $Iid = IPS_CreateInstance($GUID);
            $Target = ($GUID === '{BACCE313-C8F2-4189-B128-74A6888DAD21}') ? ['VarID' => $VarID] : ['Variables' => json_encode([['VariableID' => $VarID]])];
            IPS_SetConfiguration($Iid, json_encode(['Active' => true, 'Timer' => 60, 'HasState' => true] + $Target));
            $State = IPS_GetObjectIDByIdent('STATE', $Iid);

            $this->setReplication(true);
            IPS_ApplyChanges($Iid);
            $this->assertSame(self::Standby, $this->instanceStatus($Iid));
            $this->sink($Iid, 0, IPS_KERNELSTARTED);
            $this->assertSame(self::Standby, $this->instanceStatus($Iid));
            $this->sink($Iid, $VarID, VM_UPDATE, [1, true, 0]);
            $this->assertFalse(GetValue($State));

            $this->setReplication(true, true);
            IPS_ApplyChanges($Iid);
            $this->assertSame(IS_ACTIVE, $this->instanceStatus($Iid));
            $this->assertTrue(GetValue($State));

            $this->setReplication(true);
            IPS_ApplyChanges($Iid);
            $this->assertSame(self::Standby, $this->instanceStatus($Iid));
        }
    }

    /** Eine nicht aktive Überwachung bleibt auch im StandBy inaktiv. */
    public function testInactiveStaysInactive(): void
    {
        $this->setReplication(true);
        $Iid = IPS_CreateInstance('{BACCE313-C8F2-4189-B128-74A6888DAD21}');
        IPS_ApplyChanges($Iid);
        $this->assertSame(IS_INACTIVE, $this->instanceStatus($Iid));
    }

    /** Aktionen laufen im StandBy nicht. */
    public function testActionsOnlyOutsideStandby(): void
    {
        $VarID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        $Iid = IPS_CreateInstance('{BACCE313-C8F2-4189-B128-74A6888DAD21}');
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $DoAction = new ReflectionMethod($Intf, 'DoAction');
        $this->setReplication(true);
        IPS_SetConfiguration($Iid, json_encode(['Actions' => 'kein JSON']));
        IPS_ApplyChanges($Iid);
        // Mit der ungültigen Liste bricht RunActions ab, sobald es überhaupt läuft.
        $DoAction->invoke($Intf, $VarID, true, false);
        $this->setReplication(false);
        $Level = ob_get_level();
        $Aborted = false;
        try {
            $DoAction->invoke($Intf, $VarID, true, false);
        } catch (TypeError) {
            $Aborted = true;
        }
        while (ob_get_level() > $Level) {
            ob_end_clean();
        }
        $this->assertTrue($Aborted);
    }

    private function setReplication(bool $Active, bool $Failover = false): void
    {
        ReplicationState::$Active = $Active;
        ReplicationState::$Failover = $Failover;
    }

    private function instanceStatus(int $Iid): int
    {
        return IPS_GetInstance($Iid)['InstanceStatus'];
    }

    private function sink(int $Iid, int $SenderID, int $Message, array $Data = []): void
    {
        IPS\InstanceManager::getInstanceInterface($Iid)->MessageSink(time(), $SenderID, $Message, $Data);
    }
}

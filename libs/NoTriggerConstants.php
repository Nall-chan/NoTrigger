<?php

declare(strict_types=1);

namespace NoTrigger;

/*
 * @addtogroup notrigger
 * @{
 *
 * @package       NoTrigger
 * @file          NoTriggerConstants.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2015-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       2.84
 *
 */

/**
 * Namen der Eigenschaften (Properties) der Instanzen.
 */
class Property
{
    public const Active = 'Active';
    public const MultipleAlert = 'MultipleAlert';
    public const Timer = 'Timer';
    public const HasState = 'HasState';
    public const StartUp = 'StartUp';
    public const CheckMode = 'CheckMode';
    public const Actions = 'Actions';
    public const VarID = 'VarID';
    public const Variables = 'Variables';
    public const ScriptID = 'ScriptID';
}

/**
 * Idents der Statusvariablen.
 */
class Variables
{
    public const State = 'STATE';
}

/**
 * Namen der Timer.
 */
class Timer
{
    public const NoTrigger = 'NoTrigger';
}

/**
 * Namen der Attribute.
 */
class Attribute
{
    public const StartTime = 'StartTime';
}

/**
 * Idents der Aktionen von RequestAction.
 */
class Ident
{
    public const RunActions = 'RunActions';
}

/**
 * Instanz-Status.
 */
class Status
{
    /** StandBy, die Konstante IS_STANDBY gibt es nicht in jeder Symcon-Version. */
    public const Standby = 106;
    public const TimerTooSmall = IS_EBASE + 2;
    public const NoVariable = IS_EBASE + 3;
    public const VariableIsSelf = IS_EBASE + 4;
    public const VariableNotExists = IS_EBASE + 5;
}

/* @} */

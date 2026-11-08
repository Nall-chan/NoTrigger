@.claude-rules/symcon-module-rules.md
@STATUS.md

# Diese Library: NoTrigger Library (Variablenüberwachung)

- Diese Library dient zur Überwachung von IPS-Variablen auf ausbleibende Aktualisierung oder Veränderung.  

## Dokumentationsaufbau dieser Library (Abweichung von `.claude-rules/readme-regeln.md`)

Single und Group sind fast identisch (gemeinsame Basisklasse `NoTriggerBase`). Damit die Texte nicht doppelt gepflegt werden und auseinanderlaufen:

- Die **Haupt-README** enthält zusätzlich zum Standardgerüst einen Abschnitt „Gemeinsame Einstellungen“ mit allem, was beide Module teilen: Properties `Active`, `MultipleAlert`, `Timer`, `HasState`, `StartUp`, `CheckMode`, `Actions` (Tabelle `Eigenschaft | Name | Typ | Standardwert | Beschreibung`), Statusvariable `STATE`, Aktionen samt PHP-Variablen (`VALUE`, `OLDVALUE`, `VARIABLE`, `SENDER`, `PARENT`, `EVENT`) und Statuscodes.
- Die **Modul-READMEs** (`NoTriggerSingle/README.md`, `NoTriggerGroup/README.md`) behalten das 10-Punkte-Gerüst der Regeln, enthalten aber nur das Modulspezifische (Beschreibung, eigene Properties `VarID` bzw. `Variables`, Alarmverhalten, Statuscodes nur des Moduls, Beispiel `IPS_SetProperty`/`IPS_ApplyChanges`). Gemeinsames wird per Link auf die Haupt-README verwiesen, nicht wiederholt.
- Änderungen an gemeinsamen Eigenschaften, Aktionen oder Statuscodes nur an der einen Stelle in der Haupt-README vornehmen.
- Alle übrigen Regeln (Format, Changelog, Screenshots, Alerts) gelten unverändert.

### Bilder in dieser Library

- `imgs/install.png` (Module Store) bleibt in der Haupt-README unter „3. Software-Installation“.
- `imgs/create.png` (Instanz hinzufügen, zeigt Group und Single) steht einmal in der Haupt-README bei den gemeinsamen Einstellungen und wird von den Modul-READMEs nur verlinkt.
- Konfigurationsbilder liegen im `imgs`-Ordner des jeweiligen Moduls: `NoTriggerSingle/imgs/config.png` (früher `conf1.png`) und `NoTriggerGroup/imgs/config.png` (früher `conf2.png`). In `imgs/` der Haupt-README bleiben nur `install.png` und `create.png`.

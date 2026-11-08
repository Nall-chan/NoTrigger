# Variablenüberwachung (Group) <!-- omit in toc -->  

Überwacht eine Liste von Variablen auf ausbleibende Aktualisierung oder Änderung.  

## Inhaltsverzeichnis <!-- omit in toc -->  

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Überwacht eine Liste von Variablen darauf, ob sie innerhalb der Intervallzeit aktualisiert wurden (`Auf Aktualisierung`) oder ihren Wert geändert haben (`Auf Änderung`).  
- Die Variablen sind ODER verknüpft: Es genügt, dass eine Variable innerhalb der Intervallzeit nicht aktualisiert bzw. geändert wurde, um einen Alarm zu erzeugen.  
- Im Umkehrschluss wird die Ruhemeldung erst ausgelöst, wenn alle überwachten Variablen innerhalb der Intervallzeit aktualisiert bzw. geändert wurden.  
- Die Statusvariable `STATE` ist `true` (Alarm), sobald eine Variable ausgelöst hat, und `false` (OK), wenn keine Variable mehr im Alarm ist.  
- Mit der Mehrfachauslösung werden die Aktionen für jede einzelne Variable ausgeführt.  

## 2. Voraussetzungen

- Symcon ab Version 8.1  

## 3. Software-Installation

Siehe [Software-Installation](../README.md#3-software-installation) der Library.  

## 4. Einrichten der Instanzen in Symcon

Das Anlegen der Instanz ist in [Instanz anlegen](../README.md#1-instanz-anlegen) beschrieben.  

![Konfiguration Group](imgs/config.png)  

Die Einstellungen `Aktiv`, `Prüfmodus`, `Intervallzeit`, `Statusvariable "STATE" verwenden`, `Mehrfachauslösung`, `Neustart-Verzögerung` und `Aktionen` sind für beide Module gleich und unter [Eigenschaften](../README.md#2-eigenschaften) beschrieben.  

**Eigenschaft dieses Moduls:**  

| Eigenschaft | Name      | Typ    | Standardwert | Beschreibung                                                                                                  |
| :---------- | :-------- | :----- | :----------- | :------------------------------------------------------------------------------------------------------------ |
| Variablen   | Variables | string | `[]`         | JSON-Liste der zu überwachenden Variablen, je Eintrag ein Objekt mit `VariableID`. Die Variable `STATE` ist nicht zulässig. |

**Mehrfachauslösung:**  
Ist die Mehrfachauslösung aktiv, werden die Aktionen für jede überwachte Variable beim Übergang von Ruhe zu Alarm und von Alarm zu Ruhe ausgeführt. Die Statusvariable `STATE` wird dabei erst mit der letzten Ruhemeldung `false`.  
Ist die Mehrfachauslösung nicht aktiv, werden nur beim ersten Alarm und bei der letzten Ruhemeldung die Aktionen ausgeführt.  

Beispiel:  

```php
IPS_SetProperty(12345, 'Active', true);
IPS_SetProperty(12345, 'Variables', json_encode([['VariableID' => 23456], ['VariableID' => 34567]]));
IPS_SetProperty(12345, 'Timer', 300);
IPS_ApplyChanges(12345);
```

**Statuscodes dieses Moduls:**  

| Code | Bedeutung                                                                          |
| :--- | :--------------------------------------------------------------------------------- |
| 203  | Die Liste der Variablen ist leer oder enthält keine vorhandene Variable.           |
| 204  | Die eigene Statusvariable `STATE` steht in der Liste der Variablen.                |

Die Codes 102, 104 und 202 sind in [Statuscodes](../README.md#5-statuscodes) beschrieben.  

> [!NOTE]
> Wird eine überwachte Variable gelöscht, bleibt sie in der Konfiguration erhalten, wird aber nicht mehr überwacht. Erst wenn keine vorhandene Variable mehr in der Liste steht, meldet die Instanz den Status 203.  

> [!NOTE]
> Wird die Instanz deaktiviert, werden offene Alarme zurückgesetzt und `STATE` wird `false`. Dabei werden keine Aktionen ausgeführt.  

## 5. Statusvariablen

| Name  | Ident | Typ     | Profil   | Beschreibung                                                                                  |
| :---- | :---- | :------ | :------- | :-------------------------------------------------------------------------------------------- |
| STATE | STATE | boolean | ~Alert   | `true` (Alarm), sobald mindestens eine Variable ausgelöst hat, `false` (OK), wenn keine mehr im Alarm ist. |

Die Variable wird nur angelegt, wenn `Statusvariable "STATE" verwenden` aktiv ist.  

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat nur die Statusvariable `STATE` und erscheint deshalb als einzelnes Element. Angezeigt wird der Zustand OK bzw. Alarm (Profil `~Alert`). Die Variable hat keine Aktion und kann nicht bedient werden.  

Kachel im Raster:  

![Kachel Instanz](imgs/tile_instance.png)  

Maximierte Kachel in der Darstellung `Liste`:  

![Kachel Liste](imgs/tile_list.png)  

### WebFront Visualisierung

Die Anzeige entspricht der Kachel Visualisierung.  

## 7. PHP-Befehlsreferenz

Das Modul stellt keine Funktionen für den Anwender bereit. Gesteuert wird es über die Konfiguration.  

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**  

Die Aktionen, die die Instanz bei Alarm und Ruhemeldung selbst ausführt, sind unter [Aktionen](../README.md#4-aktionen) beschrieben, einschließlich der Variablen im Array `$_IPS`. `VARIABLE` enthält bei der Gruppe die ID der Variable, die den Alarm bzw. die Ruhemeldung verursacht hat.  

## 9. Anhang

### 1. Changelog

Siehe [Changelog](../README.md#3-changelog) der Library.  

### 2. Spenden

Siehe [Spenden](../README.md#4-spenden) der Library.  

## 10. Lizenz

[Custom NC-SA](../LICENSE)  

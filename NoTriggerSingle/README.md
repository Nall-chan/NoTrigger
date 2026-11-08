# Variablenüberwachung (Single) <!-- omit in toc -->  

Überwacht eine einzelne Variable auf ausbleibende Aktualisierung oder Änderung.  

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

- Überwacht eine Variable darauf, ob sie innerhalb der Intervallzeit aktualisiert wurde (`Auf Aktualisierung`) oder ihren Wert geändert hat (`Auf Änderung`).  
- Setzt bei ausbleibender Aktualisierung bzw. Änderung die Statusvariable `STATE` auf Alarm und führt die konfigurierten Aktionen aus.  
- Meldet mit `STATE` = OK und den Aktionen `Bei Rücksetzen`, wenn die Variable wieder aktualisiert bzw. geändert wurde.  
- Mit der Mehrfachauslösung werden die Aktionen bei jedem weiteren Ablauf der Intervallzeit erneut ausgeführt, solange der Alarm besteht.  
- Wird die überwachte Variable gelöscht, bleibt die Konfiguration unverändert und die Instanz meldet einen Fehlerstatus.  

## 2. Voraussetzungen

- Symcon ab Version 8.1  

## 3. Software-Installation

Siehe [Software-Installation](../README.md#3-software-installation) der Library.  

## 4. Einrichten der Instanzen in Symcon

Das Anlegen der Instanz ist in [Instanz anlegen](../README.md#1-instanz-anlegen) beschrieben.  

![Konfiguration Single](imgs/config.png)  

Die Einstellungen `Aktiv`, `Prüfmodus`, `Intervallzeit`, `Statusvariable "STATE" verwenden`, `Mehrfachauslösung`, `Neustart-Verzögerung` und `Aktionen` sind für beide Module gleich und unter [Eigenschaften](../README.md#2-eigenschaften) beschrieben.  

**Eigenschaft dieses Moduls:**  

| Eigenschaft | Name  | Typ     | Standardwert | Beschreibung                                                         |
| :---------- | :---- | :------ | :----------- | :------------------------------------------------------------------- |
| Variable    | VarID | integer | 1            | ID der zu überwachenden Variable. Die Variable `STATE` ist nicht zulässig. |

**Mehrfachauslösung:**  
Normalerweise wird nur beim Übergang von Ruhe zu Alarm und von Alarm zu Ruhe die Statusvariable gesetzt und es werden alle Aktionen gestartet. Ist die Mehrfachauslösung aktiv, werden die Aktionen bei einem bestehenden Alarm nach jedem weiteren Ablauf der Intervallzeit erneut ausgelöst (Alarm/Alarm).  

Beispiel:  

```php
IPS_SetProperty(12345, 'Active', true);
IPS_SetProperty(12345, 'VarID', 23456);
IPS_SetProperty(12345, 'Timer', 300);
IPS_SetProperty(12345, 'CheckMode', 0);
IPS_ApplyChanges(12345);
```

**Statuscodes dieses Moduls:**  

| Code | Bedeutung                                                |
| :--- | :------------------------------------------------------- |
| 203  | Es wurde keine Variable ausgewählt.                      |
| 204  | Die Variable zeigt auf die eigene Statusvariable `STATE`. |
| 205  | Die ausgewählte Variable existiert nicht (mehr).         |

Die Codes 102, 104 und 202 sind in [Statuscodes](../README.md#5-statuscodes) beschrieben.  

> [!NOTE]
> Wird die überwachte Variable gelöscht, ändert die Instanz ihre Konfiguration nicht. Sie meldet den Status 205 und überwacht nicht mehr. Die Variable muss neu ausgewählt werden.  

## 5. Statusvariablen

| Name  | Ident | Typ     | Profil   | Beschreibung                                                                 |
| :---- | :---- | :------ | :------- | :--------------------------------------------------------------------------- |
| STATE | STATE | boolean | ~Alert   | `true` (Alarm), wenn die Überwachung ausgelöst hat, sonst `false` (OK).      |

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

Die Aktionen, die die Instanz bei Alarm und Ruhemeldung selbst ausführt, sind unter [Aktionen](../README.md#4-aktionen) beschrieben, einschließlich der Variablen im Array `$_IPS`.  

## 9. Anhang

### 1. Changelog

Siehe [Changelog](../README.md#3-changelog) der Library.  

### 2. Spenden

Siehe [Spenden](../README.md#4-spenden) der Library.  

## 10. Lizenz

[Custom NC-SA](../LICENSE)  

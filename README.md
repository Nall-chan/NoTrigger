[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FNoTrigger%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-notrigger-ueberwachen-von-ips-variablen-auf-ausbleibende-aktualisierung-oder-veraenderung/42474)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FNoTrigger%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#7-lizenz)
[![Check Style](https://github.com/Nall-chan/NoTrigger/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/NoTrigger/actions) [![Run Tests](https://github.com/Nall-chan/NoTrigger/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/NoTrigger/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#4-spenden)[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#4-spenden)  

# Variablenüberwachung (NoTrigger) <!-- omit in toc -->  

Überwachen von Symcon-Variablen auf ausbleibende Aktualisierung oder Veränderung.  

## Inhaltsverzeichnis <!-- omit in toc -->  

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltende Module](#4-enthaltende-module)
  - [Variablenüberwachung (Single)](#variablenüberwachung-single)
  - [Variablenüberwachung (Group)](#variablenüberwachung-group)
- [5. Gemeinsame Einstellungen](#5-gemeinsame-einstellungen)
  - [1. Instanz anlegen](#1-instanz-anlegen)
  - [2. Eigenschaften](#2-eigenschaften)
  - [3. Statusvariable STATE](#3-statusvariable-state)
  - [4. Aktionen](#4-aktionen)
  - [5. Statuscodes](#5-statuscodes)
- [6. Anhang](#6-anhang)
  - [1. Danksagung](#1-danksagung)
  - [2. GUID der Module](#2-guid-der-module)
  - [3. Changelog](#3-changelog)
  - [4. Spenden](#4-spenden)
- [7. Lizenz](#7-lizenz)

## 1. Funktionsumfang

Überwachen von Symcon-Variablen auf ausbleibende Aktualisierung oder Veränderung.  
Grundidee war festzustellen, ob bestimmte (Status-)Variablen regelmäßig aktualisiert werden, um dann bei Ausbleiben der Aktualisierung entsprechend reagieren zu können.  

Beispiele:  

- **Homematic-Rauchmelder:**  
  Alle paar (5?) Tage senden diese ihren Status an die CCU bzw. den LAN-Adapter. Sollte ein Melder dies nicht mehr tun, soll eine eMail versendet werden.  
- **EM1000 / CUL:**  
  Alle 5 Minuten werden die Datensätze von den Geräten gesendet. Passiert dies nicht mehr, soll die I/O-Instanz einmal geschlossen und neu geöffnet werden.  
- **Daten von einem Gerät im Netzwerk per Push oder Poll:**  
  Alle 10 Sekunden kommen Daten von einem beliebigen Netzwerkgerät herein. Im Fehlerfall soll ein Skript das Gerät per Telnet neu starten.  
- **eMail-Abfrage:**  
  Alle 5 Minuten soll Symcon eMails prüfen. Ändert sich der Zeitstempel der Variable 'Last message' 15 Minuten lang nicht, wird eine Meldung im WebFront ausgegeben.  
- **1-Wire / Modbus:**  
  Alle 10 Sekunden werden Werte gelesen. Ändert sich ein Sensorwert 60 Sekunden lang nicht, ist der Sensor entweder abgeklemmt oder defekt, dann soll eine eMail gesendet werden.  
- **Erinnerung Lüften:**  
  Einmal am Tag müssen drei Fenster zum Lüften geöffnet werden. Nach 36 Stunden wird eine Meldung erzeugt, dass noch nicht gelüftet wurde.  

Die Funktion besteht im Wesentlichen darin festzustellen, ob sich eine Variable ändert bzw. aktualisiert.  
Geschieht dies innerhalb der konfigurierten Intervallzeit, wird keine Aktion ausgelöst.  
Nach Ablauf der Intervallzeit wird, je nach Konfiguration, eine Statusvariable gesetzt und es werden die konfigurierten Aktionen ausgelöst.  
Über die Aktionen können dann weitere Maßnahmen erfolgen (Ablaufplan oder Skript starten, Benachrichtigung, eMail, Steckdose aus- und einschalten usw.).  

## 2. Voraussetzungen

- Symcon ab Version 8.1  

## 3. Software-Installation

Über den Module Store in Symcon das Modul 'Variablenüberwachung' hinzufügen.  

![Module-Store](imgs/install.png)  

## 4. Enthaltende Module

### [Variablenüberwachung (Single)](NoTriggerSingle/README.md)

Überwacht eine einzelne Variable auf ausbleibende Aktualisierung oder Änderung.  

### [Variablenüberwachung (Group)](NoTriggerGroup/README.md)

Überwacht eine Liste von Variablen. Die Variablen sind ODER verknüpft: Es genügt, dass eine Variable innerhalb der Intervallzeit nicht aktualisiert wurde, um einen Alarm zu erzeugen.  

## 5. Gemeinsame Einstellungen

Dieser Abschnitt gilt für beide Module. Was sich je Modul unterscheidet, steht in der jeweiligen Modul-Dokumentation.  

### 1. Instanz anlegen

Unter `Instanz hinzufügen` ist die Variablenüberwachung unter dem Hersteller 'Nall-chan' oder über den Schnellfilter zu finden.  
Es gibt die Typen Single und Group.  

![Instanz erstellen](imgs/create.png)  

Nach dem Anlegen ist die Instanz noch zu konfigurieren.  

### 2. Eigenschaften

| Eigenschaft                      | Name          | Typ     | Standardwert | Beschreibung                                                                                            |
| :------------------------------- | :------------ | :------ | :----------- | :------------------------------------------------------------------------------------------------------ |
| Aktiv                            | Active        | boolean | false        | Aktiviert bzw. deaktiviert die Überwachung.                                                             |
| Prüfmodus                        | CheckMode     | integer | 0            | `0` = Auf Aktualisierung, `1` = Auf Änderung.                                                           |
| Intervallzeit                    | Timer         | integer | 0            | Zeit in Sekunden bis zum Alarm, gültig sind 1 bis 599000000. Ein Wert kleiner 1 ergibt den Status 202.  |
| Statusvariable "STATE" verwenden | HasState      | boolean | true         | Legt die Statusvariable `STATE` an.                                                                     |
| Mehrfachauslösung                | MultipleAlert | boolean | false        | Wiederholt bei bestehendem Alarm die Aktionen (Single) bzw. führt sie für jede Variable aus (Group).      |
| Neustart-Verzögerung             | StartUp       | integer | 0            | `0` = keine, `1` = Intervallzeit, `2` = bis Aktualisierung.                                             |
| Aktionen                         | Actions       | string  | `[]`         | JSON-Liste der Aktionen. Wird am besten im Konfigurationsformular gepflegt.                             |

Zusätzlich hat jedes Modul eine eigene Eigenschaft für die Variable(n), siehe die Modul-Dokumentation.  

**Prüfmodus:**  
Legt fest, ob sich der Wert der Variable verändert haben muss (`Auf Änderung`) oder ob es reicht, dass die Variable aktualisiert wurde, auch wenn sich der Wert nicht geändert hat (`Auf Aktualisierung`).  
Bei `Auf Änderung` zählt immer der Zeitpunkt der letzten Wertänderung, auch beim Übernehmen der Konfiguration und nach einem Neustart von Symcon. Eine Variable, deren Wert sich noch nie geändert hat, löst sofort einen Alarm aus.  

**Intervallzeit:**  
Der Zeitraum, in dem sich die Variable entsprechend dem Prüfmodus geändert haben muss. Wird er überschritten, wird die Statusvariable `STATE` gesetzt und es werden die Aktionen ausgeführt.  

**Neustart-Verzögerung:**  
Grundsätzlich wird ein Alarm ausgelöst, wenn die letzte Änderung bzw. Aktualisierung der Variable länger her ist als die Intervallzeit. Das kann nach einem Neustart von Symcon zu falschen Meldungen führen.  

- `keine`: Für Geräte, die sich nur selten melden (z. B. einmal pro Woche oder Monat). Es ist sehr unwahrscheinlich, dass ein Neustart genau in den Zeitpunkt fällt, an dem sich die Variable ändern sollte. Eine Verzögerung wäre hier sogar ungünstig, weil dann vielleicht erst nach 10 statt nach 5 Tagen auffällt, dass ein Rauchmelder nicht mehr sendet.  
- `Intervallzeit`: Für Geräte, die Symcon mit einem internen Timer abfragt (z. B. 1-Wire oder Modbus). Symcon hat nach dem Start dann die Zeit einer Intervallzeit, die Daten zu lesen, bevor es zu einem Alarm kommt. Beispiel: Der Neustart dauert 30 Sekunden, der letzte Wert vor dem Neustart ist älter und die Intervallzeit beträgt 5 Sekunden. Ohne Verzögerung gäbe es sofort nach dem Start einen Alarm.  
- `bis Aktualisierung`: Für Geräte, bei denen unklar ist, wann sie nach einem Neustart wieder mit Symcon kommunizieren. Die Überwachung beginnt erst, wenn die Variable geändert bzw. aktualisiert wurde. Wird sie nach dem Neustart nie aktualisiert, wird auch nie ein Alarm erzeugt.  

Bei der Variablenüberwachung (Group) gilt die Verzögerung für jede Variable einzeln: Bei `Intervallzeit` hat jede Variable nach dem Start eine volle Intervallzeit, bei `bis Aktualisierung` wird jede Variable erst überwacht, wenn sie sich selbst gemeldet hat.  

### 3. Statusvariable STATE

Wenn aktiviert, legt die Instanz die boolesche Statusvariable `STATE` mit dem Profil `~Alert` an. `true` (Alarm) bedeutet, dass die Überwachung ausgelöst hat, `false` (OK) bedeutet Ruhe. Sie kann z. B. in der Visualisierung oder in einem Ablaufplan abgefragt werden.  

Die Variable `STATE` darf nicht selbst überwacht werden (Status 204).  

### 4. Aktionen

Im Bereich `Aktionen` werden die Aktionen hinterlegt, die bei einem Alarm oder einer Ruhemeldung ausgeführt werden sollen.  

- Je Aktion wird festgelegt, ob sie `Immer`, `Bei Auslösung` (Alarm) oder `Bei Rücksetzen` (Ruhe) ausgeführt wird.  
- Zusätzlich kann eine Bedingung angegeben werden, die das Ausführen der Aktion erlaubt oder verhindert.  
- Parameter, die in der Aktion selbst eingetragen sind, überschreiben die Werte, die das Modul übergibt (seit Version 2.82). So ersetzt z. B. ein eingetragenes `PARENT` den vom Modul übergebenen Wert.  

Bei der Aktion `Führe Automation aus` stehen im Ziel-Skript folgende Einträge im Array `$_IPS` zur Verfügung:  

| Index    | Typ     | Beschreibung                                                          |
| :------- | :------ | :-------------------------------------------------------------------- |
| VALUE    | boolean | Aktueller Zustand: `true` = Alarm, `false` = Ruhe.                    |
| OLDVALUE | boolean | Vorheriger Zustand.                                                   |
| VARIABLE | integer | ID der Variable, welche die Auslösung verursacht hat.                 |
| EVENT    | integer | Instanz-ID der auslösenden Variablenüberwachung.                      |
| PARENT   | integer | Instanz-ID der auslösenden Variablenüberwachung (veränderbar, s. o.). |
| SENDER   | string  | Fester Text `NoTrigger` (veränderbar, s. o.).                         |

Ein Skript sollte immer `VALUE` abfragen, damit zwischen Alarm und Ruhemeldung unterschieden werden kann, falls die Aktion bei `Immer` ausgeführt wird:  

```php
if ($_IPS['VALUE']) {
    // Alarm wurde ausgelöst
} else {
    // Ruhemeldung nach Alarm
}
```

### 5. Statuscodes

| Code | Bedeutung                |
| :--- | :----------------------- |
| 102  | Überwachung aktiv.       |
| 104  | Überwachung inaktiv.     |
| 202  | Intervallzeit kleiner 1. |

Weitere Codes (203 bis 205) unterscheiden sich je Modul, siehe die Modul-Dokumentation.  

## 6. Anhang

### 1. Danksagung

Idee von MCS-51 mit dem IPSLibrary-Modul IPS-Health, welches nie offiziell verbreitet wurde.  
Umsetzung von Nall-chan als natives IPS-Modul für IPS ab Version 3.1.  

### 2. GUID der Module

| Instanz                       | GUID                                   |
| :---------------------------- | :------------------------------------- |
| Variablenüberwachung (Single) | {BACCE313-C8F2-4189-B128-74A6888DAD21} |
| Variablenüberwachung (Group)  | {28198BA1-3563-4C85-81AE-8176B53589B8} |

### 3. Changelog  

**Version 2.84:**  

> [!IMPORTANT]
> Prüfmodus `Auf Änderung`: Nach dem Update können Instanzen sofort einen Alarm auslösen, wenn sich der Wert einer überwachten Variable länger als die Intervallzeit nicht geändert hat. Solche Alarme wurden bisher nicht erkannt, wenn die Variable zwischendurch ohne Wertänderung aktualisiert wurde.

**Geändertes Verhalten**  

- Variablenüberwachung (Group): Die Neustart-Verzögerung gilt jetzt für jede Variable einzeln. Bisher endete sie für alle Variablen, sobald sich nach einem Start von Symcon die erste Variable gemeldet hatte. Dadurch konnten Fehlalarme für Variablen entstehen, die sich noch nicht melden konnten.  

**Fehlerbehebungen**  

- Prüfmodus `Auf Änderung`: Beim Übernehmen der Konfiguration und nach einem Start von Symcon zählte auch eine Aktualisierung ohne Wertänderung als Lebenszeichen, bei der Variablenüberwachung (Group) zusätzlich bei jeder Neuberechnung des Timers. Der Alarm kam dadurch zu spät oder gar nicht. Jetzt zählt nur noch die letzte Wertänderung.  
- Variablenüberwachung (Group), Neustart-Verzögerung `Intervallzeit`: Wurde nach einem Start von Symcon innerhalb der Intervallzeit keine Variable aktualisiert, wurde ein Alarm ohne Variable ausgelöst (`VARIABLE` = 0) und die Statusvariable `STATE` ging danach nicht mehr auf `false`.  
- Variablenüberwachung (Group): War beim Beenden von Symcon ein Alarm offen, konnte die Statusvariable `STATE` nach dem Start auf `true` stehen bleiben, obwohl keine Variable mehr im Alarm war.  
- Fiel die Auswertung genau auf den Ablauf der Intervallzeit, wurde der Timer gestoppt und der Alarm blieb aus.  

**Version 2.83:**  

**Geändertes Verhalten**  

- Variablenüberwachung (Single): Wird die überwachte Variable gelöscht, bleibt die Konfiguration unverändert. Die Instanz zeigt den Status 205 `Variable existiert nicht.`, die Variable muss neu ausgewählt werden.  
- Variablenüberwachung (Group): Beim Deaktivieren der Instanz werden offene Alarme zurückgesetzt und die Statusvariable `STATE` auf `false` gesetzt. Es werden dabei keine Aktionen ausgeführt.  

**Fehlerbehebungen**  

- Variablenüberwachung (Group): Der Fehler `Eigene Status Variable in der Variablen Liste.` (Status 204) wurde nicht erkannt, wenn die Statusvariable der erste Eintrag der Liste war.  
- Neustart-Verzögerung `bis Aktualisierung`: Nach einem Start von Symcon wurde die überwachte Variable nicht registriert (Single) bzw. der Status nicht gesetzt (Group). Die Überwachung beginnt jetzt wie beschrieben mit der ersten Aktualisierung.  
- Fehlermeldungen bei ungültigen Aufrufen werden übersetzt ausgegeben.  

**Version 2.82:**  

- Parameter, die in einer Aktion eingetragen sind, überschreiben jetzt die vom Modul übergebenen Werte (z. B. `PARENT`, `SENDER`).  

**Version 2.81:**  

- Die Migration der Einstellungen wurde angepasst um Probleme bei mehrfacher Migration zu vermeiden.

**Version 2.80:**  

- Version setzt IPS 8.1 voraus.  
- Bedingungen können bei Aktionen ausgewählte werden, um Aktionen zu blockieren.  
- Migration wurde mehrfach ausgeführt.  
  
**Version 2.72:**  

- Timer wurden nicht zuverlässig angehalten, wenn Instanzen inaktiv geschaltet wurden.  
- Timer wurde gestartet, obwohl Instanz inaktiv war.  

**Version 2.70:**  

- IPS 6.1 als Voraussetzung.  
- Bei auslösen der Überwachungen können mehrere Aktionen gestartet werden.  
- Vorhandenes Alarm-Script wird automatisch in eine Aktion übertragen.  
- Gruppenüberwachung von Variablen benutzt jetzt eine Liste und keine Links.  
- Bei Gruppenüberwachung werden die Links automatisch in die Variablen-Liste überführt.  

**Version 2.61:**  

- Fehlermeldung beim IPS Shutdown.  

**Version 2.6:**  

- Schreibfehler korrigiert.  
- Fehlende Übersetzungen ergänzt.  

**Version 2.5:**  

- Release für IPS 5.1 und den Module-Store  

**Version 2.2:**  

- Fixes für IPS 5.0  

**Version 2.1:**  

- Fix: Timer in Create verschoben  

**Version 2.0:**  

- Erste Version für IPS 4.1  

**Version 1.1:**  

- Erstes öffentliches Release im Forum  

**Version 1.0.0.7:**  

- Erstes internes Release mit Gruppenüberwachung  

### 4. Spenden  
  
  Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

  PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

  Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

## 7. Lizenz  

[Custom NC-SA](LICENSE)  

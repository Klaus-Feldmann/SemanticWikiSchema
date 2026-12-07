# SWS 0.8.0-beta2 · Klassen verlinken und Tabellen filtern

## Aktualisieren

Das Composer-Upgradepaket verwendet die bereits installierte Version 0.8.0-beta als Ausgangspunkt. Die Schritte für Sicherung, Vorschau, Paketwechsel und Neustart stehen in der `INSTALLATION.md` des Pakets. Beta2 registriert `Feld:` auf Deutsch, `Field:` auf Englisch (7482) und den zugehörigen Diskussionsnamensraum (7483). Vor dem Update prüfen, ob diese Nummern in der Zielinstallation frei sind. Es gibt keine Datenbankmigration für die Tabellen.

## Ausgangstabelle und Zielseite

1. Im SWS-Schemaeditor von S11 bei **Klassenzuordnung** die Wiki-Link-Einstellungen öffnen. Unter **Zielseiten für Auswahlwerte in SWS-Tabellen** für **Dokumentation** den Titel `Feld:Dokumentation` eintragen. Die Einstellung zur Verlinkung von Werten muss aktiv sein.
2. Auf der Testseite eine Ausgangstabelle anlegen.

   ```wikitext
   {{#sws-table:Schema:11
   |columns=FK1,FK2,FQ1
   |heading=FK1=Klasse
   |meta=id,label
   |sort=name
   }}
   ```

3. Auf der normalen Wikiseite `Feld:Dokumentation` die Zieltabelle anlegen.

   ```wikitext
   {{#sws-table:Schema:11
   |columns=FK2,FQ1
   |filter=FK1=o8knsTPwDtpAEBD
   |meta=id,label
   |sort=name
   }}
   ```

4. In der Ausgangstabelle zwei Vorkommen von **Dokumentation** öffnen und das gemeinsame Ziel prüfen. Die Zielseite zeigt ausschließlich Entitäten, die diese Option im Feld FK1 gespeichert haben. Weitere Abschnitte einer Suche lassen sich über **Nächste Seite** abrufen.

## Optionen

- `columns` wählt die Schemafeldkennungen in der gewünschten Reihenfolge. Ohne diese Angabe erscheinen alle Schemafelder.
- `heading=Feldkennung=Überschrift` ist wiederholbar. Überschriften gelten je Aufruf.
- `filter=Feldkennung=Options-ID` setzt einen exakten Filter auf ein Auswahlfeld. Bei mehreren gespeicherten Werten genügt die passende Options-ID. Pro Aufruf ist ein solcher Filter möglich.
- `sort=name` sortiert nach der vom SWS-Index geführten Benennung. `sort=newest` ist die bisherige Standardreihenfolge.
- Die bisherigen `meta`-Optionen bleiben verfügbar. Solche Spalten werden vor den ausgewählten Schemafeldern angezeigt.
- Bei Feldkennungen mit Trennzeichen wie Komma oder Gleichheitszeichen können die betreffenden Zeichen in der Kennung mit Prozentkodierung angegeben werden.

Die Tabellen verwenden veröffentlichte und lesbare SWS-Daten. Die Zuordnung zum Ziel bleibt an der Options-ID bestehen, wenn sich die Benennung ändert. Eine unverlinkte Option bleibt als Text sichtbar. Gültige lokale Wikiseiten in anderen Namensräumen sind ebenfalls mögliche Ziele.

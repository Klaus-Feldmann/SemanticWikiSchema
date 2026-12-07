# SWS 0.8.0-beta · Erster Durchlauf für Tabellen

Dieses Update setzt SWS 0.7.0.4 voraus. Die Dateien unter `SemanticWikiSchema/` gehören in das bestehende Erweiterungsverzeichnis. Die Mindestversion aus dem Manifest ist MediaWiki 1.47.0-wmf.24. Die Tabellenfunktion benötigt keine Änderung an den Datenbanktabellen. PHP-Prozesse mit persistent geladenem Erweiterungscode müssen beim Austausch der Dateien neu gestartet werden.

## Prüfseite

Eine Wikiseite mit zwei Aufrufen anlegen.

```wikitext
{{#sws-table:Schema:11}}

{{#sws-table:Schema:11|meta=id,label,description,language,field-ids,value-languages}}
```

Der erste Aufruf zeigt die Schemafelder. Für den zweiten Aufruf lassen sich die Metadaten auch einzeln auswählen.

| Option | Anzeige |
|---|---|
| `id` | Entitäts-ID mit Link zur Trägerseite |
| `label` | Benennung der Entität |
| `description` | Beschreibung aus den Entitätsmetadaten |
| `language` | Hinterlegte Sprache der Entitätsmetadaten |
| `field-ids` | Feldkennungen neben den Spaltenüberschriften |
| `value-languages` | Sprachcodes an lokalisierten Texten und mehrsprachigen Feldwerten |

## Abnahme auf AufEinWort

- Spaltenreihenfolge und Werte mit realen S11-Entitäten abgleichen. Je einen Fall mit fehlendem Wert, mehreren Werten und zwei Entitäten auf derselben Trägerseite prüfen.
- Vor- und zurückblättern. Bei unverändertem Bestand darf es keine doppelten oder fehlenden Zeilen geben.
- Eine Feldbenennung oder einen Wert ändern und die Tabelle neu laden.
- An einer Seite mit eingeschränkten Leserechten prüfen, welche Zeilen ein zweites Konto sehen kann.
- Ein zweites lokales Schema einbinden. Textauswahl, Suche auf der aktuellen Browserseite, Tastaturnavigation, Zoom und Druck verwenden.

Die Einbindung verwendet eine native HTML-Tabelle mit dem MediaWiki-Stil `wikitable`. SWS lädt pro Abschnitt bis zu 20 Entitäten und löst beim Anzeigen keine externen Quellenabfragen aus. Der erste Durchlauf zeigt eigene gespeicherte Feldwerte. Die Einbindung von gespeicherten Quellenbindungen und die globale Sortierung nach beliebigen Feldern sind Folgeschritte.

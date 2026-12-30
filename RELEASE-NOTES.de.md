# 1.0.6

Die optionale Kurzbeschreibung aus WBB 1.0.2 ist Rückfallwert der SWS-Titelsuche, nach der bestehenden SWS- und nativen Kurzbeschreibung. Keine Entität erforderlich. WBB wird über dessen ResourceLoader-Merkmal erkannt; ohne WBB oder mit älterem WBB bleibt die bisherige Suche erhalten. Kein Datenbankupdate, keine Konfigurationsänderung, kein Rebuild und keine Neuindizierung von 1.0.5 aus erforderlich.

# 1.0.5

Datentabellen verwenden wie die Schemaansicht die Überschriften Entität und Seite. Entitätsbenennungen und IDs verlinken auf die Entität entsprechend der Betriebsart des Wikis; die optionale Spalte `meta=label,page` verlinkt direkt auf die zugehörige Wikiseite und unterstützt Suche, Filter und Sortierung über die gesamte Ergebnismenge. Bestehende Tabellen mit `meta=label` behalten ihre Spaltenauswahl und erhalten funktionierende Entitätslinks. Einordnungstabellen behalten direkte Seitenlinks. Von 1.0.4 aus sind weder Datenbankupdate noch Migration oder Rebuild erforderlich. [Upgrade](docs/operations/upgrade-1.0.5.de.md). Registriert außerdem die bisher fehlende Systemnachricht für Zielseiten von Auswahlwerten im Schemaeditor.


# 1.0.4

`CategoryReconciliation`: SWS bestätigt den Abschluss der nativen Kategoriezuordnung erst nach Abgleich der erwarteten Kategorien mit `categorylinks` auf der primären Datenbank. Bei Abweichung oder fehlendem nativen Update erfolgt höchstens ein zusätzlicher nativer Aktualisierungsversuch. Der Verarbeitungsstatus enthält die Abgleichsdaten. Keine eigene Kategorie-Datenbanktabelle. Nur beim Wechsel von 1.0.3 auf 1.0.4 sind keine Datenmigration und kein globaler Rebuild erforderlich. Das Upgrade von der bisherigen öffentlichen Version 1.0.0 erfordert hingegen Schema-Bereinigung, gegebenenfalls WBB-Migration und einen SWS-Rebuild. Siehe [Upgrade](docs/operations/upgrade-1.0.4.de.md). Der direkte Upgrade-Pfad wurde auf SQLite und MariaDB einschließlich Wiederholung geprüft. User AI 0.6.0 bietet die optionale Upgrade-Diagnose.

# 1.0.3

Koppelt die Wikidata-Anbindung in die eigenständig installierbare WikiBaseBridge aus. Schemabezogene Datenansichten, Eigenschaftsprüfung und Exporte bleiben bei SWS.

# SemanticWikiSchema 1.0.1

## 1.0.2

Entfernt die SMW-Anbindung, die alte Anmerkungsoption und den früheren Registrierungsjob samt Helfer. Enthält SchemaBaseBridge 1.0.0-alpha.3. Siehe [Upgrade](docs/operations/upgrade-1.0.2.md). Ältere Einträge dokumentieren nur den historischen Stand.


- Optionaler Hook `SWSGeneratedWikitext` nach dem Einfügen des erzeugten Parsoid-DOM-Fragments. Mit Class 0.3.0-alpha.2 werden Einordnungen unabhängig von der Ladereihenfolge erfasst.
- Keine zusätzlichen Abhängigkeiten, Datenbankschemaänderungen oder Datenmigration. Eigenständiger Betrieb bleibt möglich.
- Beide Ladereihenfolgen und eigenständiger Betrieb in isoliertem MediaWiki 1.47.0 getestet. Prüfung im Produktivwiki steht aus.

[Composer-Upgrade](docs/operations/upgrade-1.0.1.md)

# SemanticWikiSchema 1.0.0

- Die Knotenzusatz-Auswahl bietet nur geeignete Feldtypen an; unzulässige Zuordnungen werden auch beim Speichern abgefangen.
- Knotenzusatz als eigene Schemaeinstellung neben der Tabellenseite, sichtbar beim Öffnen des Schemaeditors. Auswahl anhand der technischen Feldkennung; „Keine Auswahl“ entfernt die Zuordnung.
- Die Benennung lässt sich über `MediaWiki:Sws-schema-node-name` ändern.
- Die vorhandene Schemaeigenschaft `nodeField` bleibt unverändert. Kein Datenbankumbau, keine neue Abhängigkeit.
- In der Produktionsumgebung AufEinWort (MediaWiki 1.47.0) installiert; Schemaeditor und Feldtypfilter durch den Betreiber sichtgeprüft. 3.870 automatisierte Frontend-Tests bestanden.

[Composer-Upgrade](docs/operations/upgrade-1.0.0.md)

# SemanticWikiSchema 0.10.0

- Optionaler Knotenzusatz für Class: je Schema ein ausgewähltes Feld der Hauptentität.
- Fallback mit `{{#sws-set-node:Sprachstufe}}` und unabhängigem `{{#sws-set:Sprachstufe=lat.-ahd.}}`. Leere Werte erzeugen keinen Zusatz.
- SWS bleibt ohne Class funktionsfähig. Keine neue Datenbanktabelle.
- Wikitext, Bilder und Relationsfelder werden in dieser ersten Fassung nicht als Knotenzusatz ausgegeben.
- Textfeld-Knotenzusätze berücksichtigen die Verlinkungsoptionen der Felddefinition (Wertverlinkung, Namensraum und Quellenziel).
- Die ausgelieferte Composer-Konfiguration bindet exakt 0.10.0 ein. Keine Änderungen am Datenbankschema gegenüber 0.10.0-beta.1.
- Gezielter Neuaufbau bei einem fehlenden Fallback-Selektor auf einer Seite mit Entität: `SemanticWikiSchema:RebuildData --page SEITENID`.

[Composer-Upgrade](docs/operations/upgrade-0.10.0.md)

# SemanticWikiSchema 0.9.0

- **Tabellenseiten.** Im Schemaeditor lässt sich eine Wikiseite mit einer gespeicherten `#sws-table`-Abfrage hinterlegen. Schema und Entitäten verlinken auf die Datentabelle. UserAI kann den Seitentitel mit `sws-get-schema` und die Tabelle mit `sws-read-table` abrufen.
- **Parsoid.** SWS ergänzt die für die Abschnittsverarbeitung benötigten Metadaten von erzeugtem Schema-Wikitext. Das behebt die Warnungen beim Neuaufbau unter Parsoid 0.24.2.
- **SchemaBaseBridge 0.21.4.** Wikidata-Abfragen für Felder und Lua-Module sind mit SchemaBaseBridge und UnlinkedWikibase möglich. WikibaseClient und Wikibase Repository sind dafür entbehrlich. Der Lua-Zugriff auf SWS-Einordnungen wurde für Module wie Kategoriestufen erweitert.

[Upgrade auf 0.9.0](docs/operations/upgrade-0.9.0.md) · [Wikidata einrichten](docs/operations/install/de/erweiterungen.md#wikidata-ohne-lokales-wikibase)

## SemanticWikiSchema 0.8.0

Diese Version wurde auf AufEinWort mit MediaWiki 1.47.0 und Parsoid geprüft. Sie setzt PHP 8.3 oder neuer voraus.

- **Seiteneinordnungen und Tabellen.** `#sws-set` erfasst Einordnungen im Wikitext. `#sws-value` liest Feldwerte und `#sws-table` gibt sie als filterbare Tabelle aus. Feldseiten machen Werte und die zugehörigen Seiten auffindbar.
- **Parsoid.** SWS führt die im Schema hinterlegten Wikitextprogramme aus. Ihr erzeugter Inhalt bleibt beim Speichern über VisualEditor außerhalb des Seitenquelltexts.
- **Wikidata.** Bei einem noch ausstehenden Titelabruf übernimmt ein SWS-Folgejob die Zuordnung in die Seiteneigenschaften. Auf AufEinWort wurde dies mit UnlinkedWikibase und dem AufEinWort-Registrierungshelfer bestätigt. Die Q-ID wurde auf derselben veröffentlichten Revision gespeichert.
- **Graph Explorer.** Die SWS-Übersicht verlinkt auf den Graph Explorer. Die Adresse lässt sich über `MediaWiki:Sws-graph-explorer-url` konfigurieren.

### Upgrade

Für Composer-Installationen das beigefügte Composer-Upgrade verwenden. Die Anleitung im Paket erläutert, wie das Archiv in die vorhandene Composer-Konfiguration eingebunden wird. AufEinWort hat die Kombination mit UserAI und MCP-Server 0.4.2 geprüft.

# Semantic WikiSchema 0.8.0-beta16

Die SWS-Übersicht enthält einen Link zum Graph Explorer. Die Adresse kann über `MediaWiki:Sws-graph-explorer-url` eingestellt werden. Der bisherige Bereich **Ontologiezuordnungen** heißt **RDF-Zuordnung**.

# Semantic WikiSchema 0.8.0-beta15

Die Kachel **Einordnung** erscheint in der Übersicht unter **Entitäten** und führt zu `Spezial:Einordnung`.

# Semantic WikiSchema 0.8.0-beta14

Unter **Spezial:Einordnung** lassen sich Datentypen je Einordnung festlegen. Der Typ bestimmt Darstellung, Sortierung und Linkziel. Die Seitenzahl führt zur Trefferliste. Bereits erfasste Einordnungen sind nach dem Datenbankupdate verfügbar.

# Semantic WikiSchema 0.7.0.4

Wikis können den Seitennamen ohne Namensraum als Vorgabe für Hauptentitäten mit leerer Benennung verwenden. Die Einstellung gilt für die Anzeige und die SWS-Namenssuche. Gespeicherte Benennungen haben Vorrang. Voreingestellt bleibt der vollständige Seitentitel.

[Installation](docs/operations/install/de/README.md) · [Upgrade und Einstellung](docs/operations/upgrade-0.7.0.4.md) · [English](RELEASE-NOTES.md)

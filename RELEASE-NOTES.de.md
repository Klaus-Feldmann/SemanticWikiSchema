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

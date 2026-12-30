# Semantic WikiSchema (SWS) 1.0.6

Mit Class 0.3.0-alpha.2 oder neuer werden Einordnungen aus schemaerzeugtem Wikitext unabhängig von der Ladereihenfolge erkannt. Beide Extensions bleiben eigenständig.

SWS ist ein eigenständiges System zur strukturierten Datenerfassung, Datenabfrage und Datendarstellung in MediaWiki. Die Zusammenarbeit mit Class und UAI erweitert den Funktionsumfang, ohne gegenseitige Abhängigkeiten zu erzeugen. SWS erfasst strukturierte Metadaten und Forschungsdaten getrennt vom Artikeltext. Ein Schema legt die Felder fest; Autoren bearbeiten die zugehörigen Entitäten unter dem Reiter **Daten**. Wiederverwendbare Definitionen und stabile Kennungen ermöglichen die gemeinsame Pflege und direkte Abfrage der Daten.

SWS bietet mehrsprachige Benennungen, Quellenbindungen zu Wikidata und lokaler Wikibase, Anmerkungen, Kategorien sowie Namensraumauswahl in Suchfeldern. Eigene Angaben lassen sich neben Quellenwerten verwalten. RDF-/JSON-Ausgaben und Graphdarstellung ergänzen die lokale Datenverwaltung bei entsprechender Einrichtung.

**[Funktionen, Einstellungen und Voraussetzungen](docs/README.md)** · **[Installation](docs/operations/install/de/README.md)** · **[English](README.md)**

Für die optionale KI-Anbindung steht [User AI (UAI)](docs/operations/install/de/erweiterungen.md#user-ai-uai) zur Verfügung. Entitäten lassen sich mit einem berechtigten MediaWiki-Konto direkt im Wiki bearbeiten.

Mit WBB 1.0.2 verwendet die Titelsuche auch ohne eigene Entität gespeicherte Wikidata-Kurzbeschreibungen als Rückfallwert. SWS- und native Kurzbeschreibungen behalten Vorrang.

## Optionale Erweiterungen

Am 28. Dezember 2026 auf AufEinWort erprobter Stand: SWS 1.0.5, WikiBaseBridge 1.0.0, User AI 0.6.6, Class 0.3.0, RefreshPageLinks 0.5.0 und ParserProbe 0.1.0-beta. Dies ist ein historischer Funktionsstand, keine verpflichtende Versionskopplung. Siehe die [Anwendungsbeispiele](docs/operations/install/de/erweiterungen.md). Am 30. Dezember wurden SWS 1.0.6 und WBB 1.0.2 gemeinsam produktiv erprobt.

## Wartung nach Schemaänderungen

Wird ein Feld nachträglich zum Pflichtfeld, prüft SWS die bereits gespeicherten
Entitäten bei der nächsten erfolgreichen Verarbeitung ihrer Wikiseiten. Ein
Neuladen im Browser übernimmt die zuletzt berechnete Wartungskategorie. Auch ein
erneutes Speichern ohne Inhaltsänderung ist kein verlässlicher Weg, diese
Verarbeitung auszulösen.

SWS stellt bei veröffentlichten Schemaänderungen Aktualisierungsjobs für die
Seiten mit Entitäten aus diesem Schema ein. Sind die Jobs erfolgreich
abgearbeitet und die Wartungskategorien aktuell, erübrigt sich ein manueller
Neuaufbau. Stehen die Kategorien danach noch auf dem alten Stand, etwa weil
die Jobs vor Einführung der Wartungskategorie liefen, führe im
MediaWiki-Hauptordner zunächst einen gezielten Neuaufbau aus. Ersetze
`12345` durch die numerische Seiten-ID der betroffenen Wikiseite.

```sh
php maintenance/run.php SemanticWikiSchema:RebuildData --page 12345
```

Ohne `--page` verarbeitet der Befehl den gesamten von SWS erfassten Bestand.
Eine Änderung an einem Schema mit vielen Vorlagen betrifft zunächst die
Vorlagenseiten mit den zugehörigen Entitäten. MediaWiki und weitere
Erweiterungen können für Seiten, die diese Vorlagen direkt oder indirekt
einbinden, Folgejobs einplanen. Bei weit verbreiteten Vorlagen kann das
einen großen Teil des Wikis betreffen.

Geprüfte Umgebung: MediaWiki 1.47.0 mit Parsoid. Zusätzliche Dienste und Erweiterungen sind je nach gewünschter Funktion erforderlich.

Softwaredesign: Klaus Feldmann / AufEinWort. Programmierung: ChatGPT/Sophos. [Mitwirkende](composer.json) · [Lizenz: GPL-2.0-or-later](COPYING).

[Composer-Upgrade 1.0.6](docs/operations/upgrade-1.0.6.de.md) · [Vorherige öffentliche Version 1.0.0](https://github.com/Klaus-Feldmann/SemanticWikiSchema/releases/tag/v1.0.0) · [Versionshinweise](RELEASE-NOTES.de.md)

Optional [WikiBaseBridge](https://github.com/Klaus-Feldmann/WikiBaseBridge).

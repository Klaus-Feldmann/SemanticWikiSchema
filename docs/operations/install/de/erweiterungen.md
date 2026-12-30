# Optionale Erweiterungen und Quellen

## Wikidata und Wikibase

Die getrennt installierbare WikiBaseBridge 1.0.0 (empfohlen) ruft Wikidata ohne UnlinkedWikibase, WikibaseClient oder lokales Wikibase ab. Ein lokales Wikibase bleibt optional. Scribunto ermöglicht `mw.wbb` und bei fehlendem WikibaseClient das kompatible `mw.wikibase`; auch `#property` und `#statements` werden von der Bridge bereitgestellt.

Die automatische Zuordnung erfolgt über den Seitentitel des konfigurierten Quellwikis (Standard `dewiki`, standardmäßig Hauptnamensraum). Bestätigte Objekte und Zuordnungen bleiben bei Verbindungsfehlern erhalten. Ausdrücklich zuordnen: `{{#sws-wikidata:Q2063917}}`; abweichender Quelltitel: `{{#sws-wikidata:|Quelltitel}}`; automatische Zuordnung deaktivieren: `{{#sws-wikidata:||0}}`. Eine überprüfte Q-ID ist auch dann verwendbar, wenn es zum Wikidata-Objekt keine Wikipedia-Seite oder Quellwiki-Verknüpfung gibt. Für die lokale Seite `Resource Description Framework (RDF)` kann beispielsweise `{{#sws-wikidata:|Resource Description Framework}}` oder die überprüfte ID `{{#sws-wikidata:Q54872}}` angegeben werden. Die lokale Seitenbenennung bleibt unabhängig; die Funktion verwendet WBB und benötigt keine SWS-Entität. Keine feste Q-ID in einem gemeinsamen Schema vieler Gegenstände setzen. Seit WBB alpha.4 / 1.0.0 veranlaßt die geänderte Zuordnung auch einen nativen Abgleich der Sekundärdaten. Fehler und gespeicherter Stand sind lesend diagnostizierbar.

SWS 1.0.2 erzeugt keine SMW-Annotationen mehr. Die eigenständige SWS-Syntax `[[Name::Wert]]` bleibt erhalten. Keine konkurrierenden Parser für diese Syntax gleichzeitig einsetzen.

## User AI (UAI)

[User AI (UAI)](https://www.mediawiki.org/wiki/Extension:User_AI) bindet KI-Assistenten an MediaWiki und SWS an und wird separat installiert. Die Verbindung läuft über UAI, Änderungen folgen dem Freigabeverfahren im Wiki. Für die Suche nach Kategorien werden die tatsächlichen Kategoriezuordnungen in MediaWiki zusammen mit den SWS-Entitätsfeldern ausgewertet. Das erfasst auch Kategorien, die durch eingebundene Vorlagen gesetzt werden.

Der frühere eigenständige MediaWiki-MCP-Adapter gehört zu älteren SWS-Versionen. UAI stellt seinen eigenen MCP-Connector bereit. SWS lässt sich auch eigenständig über die MediaWiki-Oberfläche nutzen.

[Englische Detailanleitung](../integrations.md) · [Installationsübersicht](README.md)

UAI 0.6.6 unterstützt vorhandene Installationen mit dem lesenden Bearbeiter-Werkzeug `sws-get-upgrade-status`. Vor Veränderungen an persistenten Daten die [versionsbezogene Upgrade-Anleitung](../../upgrade-1.0.5.de.md) beachten.

UAI 0.6.6 trennt Bearbeitungs- und Wartungsaufträge. Mit dem optionalen RefreshPageLinks 0.5.0 können Unterseiten oder direkte Kategorie-/Einordnungsmitglieder für einen freigegebenen Wartungsauftrag ausgewählt werden. Weder UAI noch RPL sind für SWS erforderlich; Wartung ersetzt keine SWS-Verarbeitung oder Migration.

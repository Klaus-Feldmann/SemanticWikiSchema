# Optionale Anbindungen

Für den Betreiber, nachdem die lokale Dateneingabe funktioniert.

## Graph Explorer

Die Browserdateien sind enthalten. Für den Graphen wird ein eigener SPARQL-Dienst benötigt; bestätigt ist Fuseki 5.3.0. Die [Graph-Anleitung mit Befehlen](../graph-explorer.md) beschreibt Dienst, LocalSettings und Apache getrennt. Der Beispieldienst heißt `/sws` und läuft auf Port 3331. Eine vorhandene SMW-SPARQL-Datenbank bleibt davon getrennt.

Die [Apache-Beispieldatei](../../../../publication/apache-sws.example.conf) muss in den vorhandenen VirtualHost übernommen und an Pfade sowie erlaubte Zugriffe angepasst werden. Sie ist kein vollständiger VirtualHost. Der direkte SPARQL-Proxy übernimmt nicht automatisch die Seitenrechte von MediaWiki.

`graph-explorer/config.js` muss zum API-Pfad und zur RDF-Basis des Wikis passen. Nach Einrichtung und Befüllung des Stores die Klassen und Instanzen auswählen und auf die Zeichenfläche übernehmen. Ein neuer Aufruf zeichnet nicht automatisch alle Entitäten.

## Wikidata ohne lokales Wikibase

Für Abfragen bei Wikidata genügen SchemaBaseBridge und UnlinkedWikibase. Wikibase Repository, WikibaseClient, WikibaseLexeme und EntitySchema brauchst du dafür nicht zu installieren. Ein Quellenfeld braucht eine zugeordnete Q-ID und eine passende P-ID. Eigene SWS-Werte und Benennungen haben Vorrang.

Für Lua-Abfragen zusätzlich Scribunto laden. SchemaBaseBridge stellt `mw.swsbase.wikidata` und bei fehlendem WikibaseClient die von `Modul:Wikidata` verwendeten `mw.wikibase`-Methoden bereit. [Lua-Referenz](../../../authoring/lua-api.md)

## Wikidata-Zuordnung

SchemaBaseBridge registriert die Zuordnung als Seiteneigenschaft `unlinkedwikibase_id`. Auf der Seite oder in einer eingebundenen Vorlage steht zum Beispiel:

```wikitext
{{#sws-wikidata:Q2063917}}
```

Ohne Q-ID sucht die Funktion den angegebenen oder aktuellen Titel in den Seitenlinks der deutschsprachigen Wikipedia. Standardmäßig ist diese automatische Suche auf den Hauptnamensraum beschränkt. Der Hintergrundabruf benötigt den Job-Runner.

Beim Wechsel von `AewiWikidataRegistrierung.php` den separaten `require_once` aus LocalSettings.php entfernen. `#aewiwikidata` bleibt ein Alias. Eigene Namensraumlisten können als `$wgSWSBaseBridgeWikidataAutoNamespaces` und `$wgSWSBaseBridgeWikidataExplicitNamespaces` gesetzt werden. Bestehende Listen mit den alten Namen werden weiterhin berücksichtigt.

## SMW und Lua

SMW separat installieren und konfigurieren. Der Attributname folgt der Feldbenennung in der Wiki-Inhaltssprache, ersatzweise der technischen Feldkennung, ohne automatischen Schema-ID-Präfix. Anmerkungen folgen derselben Benennung. Eine Änderung der maßgeblichen Benennung wirkt nach erneuter Verarbeitung auf den SMW-Namen; eine ausdrückliche Zuordnung hat Vorrang. Bestehende Attribute müssen geeignete Datentypen besitzen; zusätzliche Namensräume sind in SMW gesondert freizugeben. SWS kann auch ohne SMW Daten speichern und direkt abfragen.

Scribunto stellt die Lua-Abfragen `mw.sws` und `mw.swsbase` bereit.

## User AI (UAI)

[User AI (UAI)](https://www.mediawiki.org/wiki/Extension:User_AI) bindet KI-Assistenten an MediaWiki und SWS an und wird separat installiert. Die Verbindung läuft über UAI, Änderungen folgen dem Freigabeverfahren im Wiki. Für die Suche nach Kategorien werden die tatsächlichen Kategoriezuordnungen in MediaWiki zusammen mit den SWS-Entitätsfeldern ausgewertet. Das erfasst auch Kategorien, die durch eingebundene Vorlagen gesetzt werden.

Der frühere eigenständige MediaWiki-MCP-Adapter gehört zu älteren SWS-Versionen. UAI stellt seinen eigenen MCP-Connector bereit. SWS lässt sich auch eigenständig über die MediaWiki-Oberfläche nutzen.

[Englische Detailanleitung](../integrations.md) · [Installationsübersicht](README.md)

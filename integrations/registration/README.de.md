# Optionale Wikidata-Registrierung

SchemaBaseBridge registriert die Wikidata-Q-ID als Seiteneigenschaft `unlinkedwikibase_id`. SchemaBaseBridge nutzt diese Zuordnung für Wikidata-Quellenfelder. Voraussetzung ist UnlinkedWikibase. Eine bereits eingerichtete Seiten-/Quellenzuordnung kann ohne diesen Helfer verwendet werden. Wikidata und lokale Wikibase werden nicht verändert.

[Einrichtung in LocalSettings.php](../../docs/operations/install/de/erweiterungen.md#wikidata-zuordnung) · [English](README.md)

## Aufruf

```wikitext
{{#sws-wikidata:Q-ID|Wikipedia-Titel|automatisch (1/0)|Kategorie bei fehlendem Sitelink}}
```

Eine übergebene Q-ID wird geprüft. Ohne Q-ID und bei aktivierter Automatik erfolgt die Auflösung über den Sitelink der deutschsprachigen Wikipedia; ohne Titelangabe wird der aktuelle Seitentitel mit Namensraum verwendet. Ein ausdrücklich angegebener Wikipedia-Titel gilt für die Namensraumprüfung als ausdrücklicher Aufruf. Die Automatik ist keine allgemeine Identitätserkennung. Eine widersprüchliche zweite Q-ID im selben Parserlauf wird zurückgewiesen. UnlinkedWikibase-Jobs betreiben und die erlangte Zuordnung prüfen.

Die mitgelieferte [Minimalvorlage](Vorlage-SemanticWikiSchema-Wikidata.wikitext) kann als `Vorlage:SemanticWikiSchema/Wikidata` importiert werden. Auf der betreffenden Seite beispielsweise `{{SemanticWikiSchema/Wikidata|Q=Q2063917}}` aufrufen; alternativ die Parserfunktion direkt verwenden. Keine feste Personen-Q-ID in ein gemeinsames Personenschema für alle Seiten eintragen.

## Einstellungen

| Variable | Standard | Bedeutung |
|---|---|---|
| `$wgSWSBaseBridgeWikidataExplicitNamespaces` | `null` | Alle Namensräume außer virtuellen Namensräumen. Ein Array begrenzt die Auswahl. |
| `$wgSWSBaseBridgeWikidataAutoNamespaces` | `[ NS_MAIN ]` | Namensräume für die automatische Suche anhand des aktuellen Seitentitels. |

Weiterleitungen werden ausgelassen. `#aewiwikidata` bleibt ein Alias. Bei geladenem SMW kann die zusätzliche Annotation über die bestehende Variable `$wgAewiWikidataSmwProperty` gesteuert werden. Der Standard lautet `Wikidata-ID`, eine leere Zeichenfolge schaltet sie ab.

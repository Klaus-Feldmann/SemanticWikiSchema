# SWS 0.8.0-beta5 · Wechsel auf MediaWiki 1.47.0

Beta5 setzt die Mindestversion in SemanticWikiSchema und SchemaBaseBridge auf `>= 1.47.0`. Damit kann die offizielle MediaWiki-Version 1.47.0 beide Manifeste lesen. In Beta4 enthielten beide die Angabe `>= 1.47.0-wmf.24`, die der Versionsparser von MediaWiki 1.47.0 ablehnt.

## Reihenfolge

1. Im Wartungsfenster die MediaWiki- und SWS-Dateien vorbereiten. Das Composer-Paket für Beta5 vor dem ersten Start der neuen MediaWiki-Version mit den aktivierten SWS-Erweiterungen einspielen. Der Paketwechsel setzt eine bestehende Composer-Installation von SWS 0.8.0-beta4 voraus. Die Befehle stehen in `INSTALLATION.md`.
2. Das MediaWiki-Upgrade anhand der [offiziellen Upgrade-Anleitung](https://www.mediawiki.org/wiki/Manual:Upgrading) durchführen, einschließlich des MediaWiki-Datenbankupdates. Beta5 selbst ändert keine SWS-Datenbanktabellen.
3. Unter `Spezial:Version` MediaWiki 1.47.0, SemanticWikiSchema 0.8.0-beta5 und gegebenenfalls SchemaBaseBridge 0.21.1 prüfen. Eine vorhandene S11-Wertseite öffnen und Filter, Sortierung und Seitentitel mit dem bisherigen Stand vergleichen.

Lokal geprüft wurden die Registrierung beider Erweiterungen, der MediaWiki-Datenbankupdater und SWS-Tabellenabfragen auf MediaWiki 1.47.0 mit SQLite. Die Prüfung deckt weder den produktiven MediaWiki-Wechsel noch sämtliche Erweiterungen von AufEinWort ab.

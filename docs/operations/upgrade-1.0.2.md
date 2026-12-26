# SemanticWikiSchema 1.0.2 – Composer-Upgrade

Voraussetzungen: MediaWiki ab 1.47, PHP ab 8.3, bestehende Composer-Installation SWS 1.0.1. Enthalten ist SchemaBaseBridge 1.0.0-alpha.3 (unverändert). Class und UAI bleiben eigenständig. Von älteren Ständen zuerst die jeweiligen Upgrade-Anleitungen beachten.

SWS 1.0.2 entfernt die SMW-Anbindung und den alten Wikidata-Registrierungshelfer. Anmerkungen, eigene Einordnungen, RDF und gespeicherte Entitäts-/Quelldaten bleiben erhalten. Die alten SMW-/Wikibase-Tabellen werden nicht verändert. SWS verwendet weiterhin die eigene Syntax `[[Name::Wert]]`; dafür keine konkurrierenden Parser aktivieren.

## 1. Vor dem Composer-Update

Das äußere ZIP nach `/Users/Shared` entpacken und das innere ZIP dort belassen. Im MediaWiki-Hauptordner arbeiten. Datenbank, LocalSettings.php, composer.local.json und composer.lock sichern. Änderungen an Schemata während der Migration unterlassen, persistente PHP-Prozesse und automatische Jobrunner pausieren.

Falls noch Jobs des alten Typs `swsWikidataRegistrationRefresh` anstehen, diese mit dem alten SWS zunächst abarbeiten (`php maintenance/run.php runJobs --type swsWikidataRegistrationRefresh`). Bei AufEinWort ist der zugehörige Registrierungsdienst bereits außer Betrieb.

Die einmalige Schemamigration muss **mit dem alten SWS** erfolgen. Sie entfernt ausschließlich das nicht mehr unterstützte boolesche Attribut `propertyDefinitions.*.fieldNotes.annotate`. Feldanmerkungen, Inhalte, Datenwerte und Links bleiben erhalten. Betroffene aktuelle JSON-Seiten werden bei der Änderung neu formatiert; die alten Revisionen bleiben in der Versionsgeschichte.

Zunächst nur prüfen (Benutzernamen durch den eigenen vorhandenen, berechtigten MediaWiki-Benutzer ersetzen):

```sh
MW_INSTALL_PATH="$PWD" php maintenance/run.php /Users/Shared/SemanticWikiSchema-1.0.2-Composer-Upgrade/RemoveLegacyFieldNoteAnnotations.php --user Nikolaos
```

Wenn die Ausgabe betroffene Schemata nennt, nach Prüfung speichern:

```sh
MW_INSTALL_PATH="$PWD" php maintenance/run.php /Users/Shared/SemanticWikiSchema-1.0.2-Composer-Upgrade/RemoveLegacyFieldNoteAnnotations.php --user Nikolaos --apply
```

Den ersten Befehl wiederholen: Erwartet sind 0 Schemata und 0 obsolete flags. Bei einem Fehler nicht weiter installieren. Die Migration ist wiederholbar; sie erfordert keinen eigenen Gesamtrebuild.

## 2. Composer-Update

```sh
cp -p composer.local.json composer.local.vor-sws-1.0.2.json
cp -p composer.lock composer.lock.vor-sws-1.0.2
python3 /Users/Shared/SemanticWikiSchema-1.0.2-Composer-Upgrade/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.2.json
```

Erzeugte Konfiguration prüfen und übernehmen:

```sh
cp composer.local.sws-1.0.2.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Bei einer abweichenden MediaWiki-Version die tatsächliche Versionsnummer einsetzen. Beide Composer-Stände und die PHP-Ausgabe müssen 1.0.2 angeben. Falls noch in LocalSettings.php vorhanden, die alte SMW-Mapping-Konfiguration und eine Einbindung von `integrations/registration/AewiWikidataRegistrierung.php` entfernen. Den bisherigen Ladepfad der mitgelieferten SchemaBaseBridge belassen; keine zweite Kopie laden.

## 3. Gemeinsame Aktualisierung

```sh
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
php maintenance/run.php SemanticWikiSchema:RebuildData
```

Nur ein allgemeiner SWS-Rebuild nach der gesamten Bereinigung. Kein erzwungener Abruf aller Wikidata-Quellen. Danach PHP und Jobrunner neu starten, anstehende reguläre Jobs abschließen lassen. Keine alten Tabellen löschen.

## 4. Funktionstest

- Spezial:Version zeigt SWS 1.0.2 und SchemaBaseBridge 1.0.0-alpha.3 ohne SMW in der SWS-Beschreibung.
- Ein Schema im Schema-Editor öffnen: Feldanmerkungen bleiben verfügbar, die alte SMW-Option entfällt.
- Eine Seite mit einer durch SWS erzeugten Einordnung öffnen; Class soll sie unabhängig von der Ladereihenfolge anzeigen.
- Neo4j (oder eine andere Seite mit Wikidata-Infobox) und die Wikidata-Diagnose über UAI prüfen.
- Vorhandene SWS-Entitätsfelder, Anmerkungen und lokale Links bleiben unverändert.

UAI alpha.7 kann die vorhandene SWS-Diagnose weiter aufrufen; lediglich der darin angebotene frühere SMW-Nachweis entfällt. Alte UAI-Werkzeugbeschreibungen werden im separat vorgesehenen UAI-Durchgang angepasst.

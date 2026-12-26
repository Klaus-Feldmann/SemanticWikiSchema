# SemanticWikiSchema 1.0.3 / WikiBaseBridge 1.0.0-alpha.1

Upgrade von SWS 1.0.2 und der bisher mitgelieferten SchemaBaseBridge 1.0.0-alpha.3. MediaWiki ab 1.47, PHP ab 8.3. Die Bridge ist nun eine eigenständige Extension. SWS kann auch ohne WBB betrieben werden. Für ältere Versionen zuerst die vorherigen Upgrade-Anleitungen beachten.

## 1. Vorbereitung

Datenbank, LocalSettings.php, composer.local.json, composer.lock und die bisherigen Extension-Verzeichnisse sichern. Den SWS-Rebuild abschließen lassen. Keine gleichzeitigen Änderungen im Wiki während der Migration.

Mit der bisherigen Installation im MediaWiki-Hauptordner prüfen:

```sh
php maintenance/run.php showJobs --group
```

Falls Jobs des Typs `swsbaseWikidataRefresh` anstehen, diese noch mit der alten Bridge abarbeiten:

```sh
php maintenance/run.php runJobs --type swsbaseWikidataRefresh
```

Vor der Umstellung sicherstellen, dass keine Jobs dieses Typs mehr in Bearbeitung sind. Danach Webzugriffe und automatische Jobrunner bis nach dem Datenbankupdate pausieren.

## 2. Extensions installieren

WikiBaseBridge-1.0.0-alpha.1.zip in das MediaWiki-Verzeichnis extensions entpacken; der resultierende Pfad muss `extensions/WikiBaseBridge/extension.json` sein. Noch nicht laden.

Das äußere SWS-ZIP nach /Users/Shared entpacken, das innere ZIP dort belassen. Im MediaWiki-Hauptordner:

```sh
cp -p composer.local.json composer.local.vor-sws-1.0.3.json
cp -p composer.lock composer.lock.vor-sws-1.0.3
python3 /Users/Shared/SemanticWikiSchema-1.0.3-Composer-Upgrade/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.3.json
```

Erzeugte Konfiguration prüfen und übernehmen:

```sh
cp composer.local.sws-1.0.3.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Alle drei Versionsangaben müssen 1.0.3 ergeben. Bei abweichender MediaWiki-Version die tatsächliche Versionsnummer einsetzen. SWS enthält jetzt kein SchemaBaseBridge-Verzeichnis mehr.

## 3. LocalSettings.php umstellen

Die bisherige, auf SchemaBaseBridge bzw. das mitgelieferte Manifest verweisende Ladeanweisung entfernen. Stattdessen:

```php
wfLoadExtension( 'SemanticWikiSchema' );
wfLoadExtension( 'WikiBaseBridge' );
```

Die bestehende SWS-Anweisung nicht doppelt hinzufügen. Die Reihenfolge der beiden Extensions ist beliebig. Kein gleichzeitiges Laden von SchemaBaseBridge und WikiBaseBridge. UAI und Class bleiben unverändert.

Ausschließlich vorhandene Konfigurationsparameter der Bridge umbenennen; ihre Werte unverändert übernehmen:

| Bisher (nach $wgSWSBaseBridge) | Neu (nach $wgWikiBaseBridge) | Default |
|---|---|---|
| LocalSiteId | LocalSiteId | null |
| WikidataSourceSite | WikidataSourceSite | dewiki |
| WikidataAutoNamespaces | WikidataAutoNamespaces | null |
| WikidataExplicitNamespaces | WikidataExplicitNamespaces | null |
| WikidataRefreshInterval | WikidataRefreshInterval | 0 |
| WikidataMissingRefreshInterval | WikidataMissingRefreshInterval | 0 |
| WikidataRetryDelay | WikidataRetryDelay | 3600 |
| WikidataRefreshOnPageSave | WikidataRefreshOnPageSave | true |

Null bei den Namensräumen bedeutet automatisch Hauptnamensraum bzw. explizite Verknüpfungen auf Inhaltsseiten außerhalb besonderer Namensräume. Die Intervalle sind Sekunden; 0 deaktiviert die bedarfsbezogene erneute Prüfung, nicht die anfängliche Abfrage oder die Aktualisierung beim Speichern.

Eigene frühere Bridge-Systemnachrichten ggf. unter den neuen WBB-Namen anlegen. Bei AufEinWort wurden keine Seiten mit dem alten Systemnachrichtenpräfix gefunden.

## 4. Datenbankupdate

```sh
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
```

Der MediaWiki-Updater benennt vier Tabellen um: `swsbase_wikidata_{entity,sitelink,page,source}` in `wbb_wikidata_{entity,sitelink,page,source}`. Gespeicherte Objekte, Zuordnungen, Sitelinks, Abrufzustände und Zeitstempel bleiben erhalten. Bei gleichzeitig existierenden alten und neuen Tabellen bricht der Updater ab; dann nichts löschen, sondern den Bestand prüfen. Die Migration ist wiederholbar. Alte physische Spalten- und page_props-Kennungen bleiben bewusst erhalten, weil sie persistierte Daten (keine parallele Implementierung) repräsentieren.

Erst nach fehlerfreiem Update PHP-Prozesse und Jobrunner neu starten. **Kein erneutes SWS RebuildData und kein erzwungener Gesamtabruf von Wikidata erforderlich.** Die Datenstruktur der SWS-Entitäten wurde nicht geändert.

## 5. Funktionstest

- Spezial:Version: SWS 1.0.3 und WikiBaseBridge 1.0.0-alpha.1, kein SchemaBaseBridge.
- Neo4j: Infobox aus vorhandenen Quelldaten, Wikidata-Verweis und Sprachlinks.
- Ein Personenartikel mit Normdaten und Seitenbewertung.
- SWS-Datenreiter und Selektor für Wikidata-Eigenschaften.
- Class: erzeugte Einordnungen.
- Native API: `action=wbbwikidatastatus`, `action=wbbproperties`. SWS-spezifische Datenansicht weiterhin `action=swsbasedataview`.

UAI 0.6.0-alpha.7 bleibt funktionsfähig für allgemeine Werkzeuge. Die beiden bisher an SchemaBaseBridge gebundenen Werkzeuge für Datenansicht und Wikidata-Diagnose benötigen das gesonderte UAI-Update; sie stehen bis dahin nicht im aktuellen Werkzeugkatalog zur Verfügung.

Die Migration wurde mit einer lokalen MediaWiki-1.47-Installation und SQLite geprüft. MariaDB und PostgreSQL verwenden eigene SQL-Umbenennungspatches; deren Ausführung in diesen Datenbanksystemen ist noch zu prüfen. Keine Tabellen von SMW oder früherem Wikibase löschen.
